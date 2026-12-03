<?php
session_start();
require_once __DIR__.'/../verificar.php';
require_once __DIR__.'/../../conexao.php';
$id_empresa=(int)($_SESSION['empresa_admin'] ?? 0);
$id_usuario=(int)($_SESSION['id'] ?? 0);
$id=filter_var($_GET['id'] ?? null,FILTER_VALIDATE_INT);
if (!$id_empresa || $id_empresa !== (int)($_SESSION['empresa'] ?? 0) || !$id_usuario || !$id || $id<1) { http_response_code(403); exit('Acesso não permitido.'); }
try {
 $q=$pdo->prepare("SELECT id,nivel FROM usuarios WHERE id=? AND empresa=?");
 $q->execute([$id_usuario,$id_empresa]); $u=$q->fetch(PDO::FETCH_ASSOC);
 if (!$u) { http_response_code(403); exit('Acesso não permitido.'); }
 if ($u['nivel']!=='Administrador') {
  $q=$pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id=up.permissao WHERE up.usuario=? AND a.chave='compras' LIMIT 1");
  $q->execute([$id_usuario]); if (!$q->fetchColumn()) { http_response_code(403); exit('Acesso não permitido.'); }
 }
 $q=$pdo->prepare("SELECT p.*,f.nome fornecedor_nome FROM compras_pedidos p LEFT JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=p.empresa WHERE p.id=? AND p.empresa=?");
 $q->execute([$id,$id_empresa]); $p=$q->fetch(PDO::FETCH_ASSOC);
 if (!$p) { http_response_code(404); exit('Pedido não encontrado.'); }
 $q=$pdo->prepare("SELECT i.*,pr.nome FROM compras_pedidos_itens i JOIN compras_pedidos p ON p.id=i.pedido LEFT JOIN produtos pr ON pr.id=i.produto AND pr.empresa=p.empresa WHERE p.id=? AND p.empresa=? ORDER BY i.id");
 $q->execute([$id,$id_empresa]); $itens=$q->fetchAll(PDO::FETCH_ASSOC);
 $q=$pdo->prepare("SELECT nome,cnpj,telefone,endereco,logo,logo_rel FROM config WHERE empresa=? LIMIT 1");
 $q->execute([$id_empresa]); $cfg=$q->fetch(PDO::FETCH_ASSOC);
 if (!$cfg) throw new RuntimeException('Configuração indisponível.');
} catch (Throwable $e) { http_response_code(500); exit('Não foi possível gerar o pedido.'); }
$nome_sistema=$cfg['nome']; $logo_sistema=$cfg['logo']; $logo_rel=$cfg['logo_rel'];
$esc=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$brl=static function($v){return 'R$ '.number_format((float)$v,2,',','.');};
$subtotal=0; foreach ($itens as $i) $subtotal+=(float)$i['quantidade']*(float)$i['valor_unitario'];
$subtotal=round($subtotal,2); $total=$subtotal+(float)$p['frete']-(float)$p['desconto'];
$logo_file = basename((string)$logo_sistema);
$report_logo = basename((string)($logo_rel ?? ''));
if ($report_logo !== '' && $report_logo !== 'sem-foto.png' && is_file(__DIR__ . '/../../img/' . $report_logo)) {
    $logo_file = $report_logo;
}
$logo_url = '';
 // Compor a logo sobre branco antes de enviar ao Dompdf, evitando artefatos de transparência.
 $logo_path = __DIR__ . '/../../img/' . $logo_file;
 if (is_file($logo_path) && is_readable($logo_path) && function_exists('imagecreatefromstring') && function_exists('imagecreatetruecolor')) {
     $bytes = @file_get_contents($logo_path);
     $info = $bytes !== false ? @getimagesizefromstring($bytes) : false;
     if ($info && $info[0] > 0 && $info[1] > 0 && $info[0] * $info[1] <= 16000000) {
         $source = @imagecreatefromstring($bytes);
         if ($source !== false) {
             $scale = min(1, 1000 / max($info[0], $info[1]));
             $w = max(1, (int) round($info[0] * $scale));
             $h = max(1, (int) round($info[1] * $scale));
             $canvas = imagecreatetruecolor($w, $h);
             if ($canvas !== false) {
                 imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
                 imagealphablending($canvas, true);
                 imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
                 // Remover apenas pixels quase pretos conectados às bordas externas.
                 // Preserva letras, traços escuros e detalhes internos da marca.
                 $white = imagecolorallocate($canvas, 255, 255, 255);
                 $queue = new SplQueue();
                 $visit = static function ($x, $y) use ($canvas, $w, $h, $white, $queue) {
                     if ($x < 0 || $y < 0 || $x >= $w || $y >= $h) { return; }
                     $rgb = imagecolorat($canvas, $x, $y);
                     $red = ($rgb >> 16) & 255;
                     $green = ($rgb >> 8) & 255;
                     $blue = $rgb & 255;
                     if (max($red, $green, $blue) > 75 || max($red, $green, $blue) - min($red, $green, $blue) > 32) { return; }
                     imagesetpixel($canvas, $x, $y, $white);
                     $queue->enqueue($y * $w + $x);
                 };
                 for ($x = 0; $x < $w; $x++) { $visit($x, 0); $visit($x, $h - 1); }
                 for ($y = 0; $y < $h; $y++) { $visit(0, $y); $visit($w - 1, $y); }
                 while (!$queue->isEmpty()) {
                     $p = $queue->dequeue();
                     $x = $p % $w;
                     $y = intdiv($p, $w);
                     $visit($x - 1, $y); $visit($x + 1, $y);
                     $visit($x, $y - 1); $visit($x, $y + 1);
                 }

                 // A marca circular da Rainha das Tapiocas deve sair sem os cantos quadrados.
                 if (stripos((string)$nome_sistema, 'Rainha das Tapiocas') !== false && abs($w - $h) <= max($w, $h) * 0.12) {
                     $cx = ($w - 1) / 2;
                     $cy = ($h - 1) / 2;
                     $radius = min($w, $h) * 0.495;
                     for ($yy = 0; $yy < $h; $yy++) {
                         for ($xx = 0; $xx < $w; $xx++) {
                             if (($xx - $cx) ** 2 + ($yy - $cy) ** 2 > $radius ** 2) {
                                 imagesetpixel($canvas, $xx, $yy, $white);
                             }
                         }
                     }
                 }
                 ob_start();
                 $ok = imagepng($canvas);
                 $png = ob_get_clean();
                 if ($ok && $png !== '') { $logo_url = 'data:image/png;base64,' . base64_encode($png); }
                 imagedestroy($canvas);
             }
             imagedestroy($source);
         }
     }
 }

ob_start();
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><style>
@page{size:A4 portrait;margin:16mm 13mm}body{font-family:DejaVu Sans,sans-serif;font-size:10px;color:#292929}table{width:100%;border-collapse:collapse}td,th{padding:7px;vertical-align:top}th{background:#eee;text-align:left}thead{display:table-header-group}tr{page-break-inside:avoid}.items td{border-bottom:1px solid #ddd}.right{text-align:right}.header{border-bottom:2px solid #444;margin-bottom:16px}.logo{max-width:105px;max-height:70px}.total{font-size:14px;font-weight:bold}.muted{color:#555}.cancelado{color:#a00;font-weight:bold;font-size:18px}
</style></head><body>
<table class="header"><tr><td style="width:20%"><?php if ($logo_url!=='') { ?><img class="logo" src="<?= $esc($logo_url) ?>"><?php } ?></td><td><strong><?= $esc($cfg['nome']) ?></strong><br>CNPJ: <?= $esc($cfg['cnpj']) ?><br><?= $esc($cfg['endereco']) ?><br><?= $esc($cfg['telefone']) ?></td><td class="right"><strong> PEDIDO DE COMPRA #<?= $esc($p['id']) ?></strong><br>Cotação #<?= $esc($p['cotacao']) ?><br>Emissão: <?= $esc(date('d/m/Y H:i',strtotime($p['criado_em']))) ?><br>Status: <?= $esc($p['status']) ?></td></tr></table>
<?php if ($p['status']==='Cancelado') { ?><p class="cancelado">PEDIDO CANCELADO</p><?php } ?>
<p><strong>Fornecedor:</strong> <?= $esc($p['fornecedor_nome'] ?? ('Fornecedor #'.$p['fornecedor'])) ?></p>
<table class="items"><thead><tr><th>Produto</th><th>Quantidade</th><th class="right">Valor unitário</th><th class="right">Total</th></tr></thead><tbody>
<?php foreach ($itens as $i) { ?><tr><td><?= $esc($i['nome'] ?? ('Produto #'.$i['produto'])) ?></td><td><?= $esc($i['quantidade'].' '.$i['unidade']) ?></td><td class="right">R$ <?= number_format((float)$i['valor_unitario'],4,',','.') ?></td><td class="right"><?= $brl((float)$i['quantidade']*(float)$i['valor_unitario']) ?></td></tr><?php } ?>
</tbody></table>
<table style="margin-top:12px"><tr><td style="width:55%"></td><td>Subtotal</td><td class="right"><?= $brl($subtotal) ?></td></tr><tr><td></td><td>Frete</td><td class="right"><?= $brl($p['frete']) ?></td></tr><tr><td></td><td>Desconto</td><td class="right"><?= $brl($p['desconto']) ?></td></tr><tr class="total"><td></td><td>Total</td><td class="right"><?= $brl($total) ?></td></tr></table>
<p><strong>Condição de pagamento:</strong> <?= $esc($p['condicao_pagamento'] ?: 'Não informada') ?><br><strong>Prazo de entrega:</strong> <?= $esc($p['prazo_entrega_dias']===null?'Não informado':$p['prazo_entrega_dias'].' dia(s)') ?></p>
<p class="muted">Pedido comercial — não substitui documento fiscal.</p></body></html>
<?php
$html=ob_get_clean();
require_once __DIR__.'/../dompdf/autoload.inc.php';
$options=new \Dompdf\Options(); $options->set('isRemoteEnabled',false);
$pdf=new \Dompdf\Dompdf($options); $pdf->setPaper('A4','portrait'); $pdf->loadHtml($html,'UTF-8'); $pdf->render();
$pdf->stream('pedido-compra-'.$id.'.pdf',['Attachment'=>false]);
