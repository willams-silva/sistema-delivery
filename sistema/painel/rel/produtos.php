<?php
// Relatório de produtos: layout compatível com Dompdf e impressão A4.
$esc = static function ($valor) {
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
};
$produtos_ativos = 0;
$produtos_inativos = 0;
$estoque_baixo = 0;
$total_compra = 0;
$total_venda = 0;
$consulta = $pdo->prepare("SELECT p.*, c.nome AS nome_categoria FROM produtos p LEFT JOIN categorias c ON c.id = p.categoria WHERE p.empresa = :empresa ORDER BY p.nome ASC");
$consulta->execute([':empresa' => $id_empresa]);
$produtos = $consulta->fetchAll(PDO::FETCH_ASSOC);
$total_reg = count($produtos);
foreach ($produtos as $produto) {
    $ativo = ($produto['ativo'] ?? '') === 'Sim';
    if ($ativo) { $produtos_ativos++; } else { $produtos_inativos++; }
    $estoque = (float)($produto['estoque'] ?? 0);
    $nivel = (float)($produto['nivel_estoque'] ?? 0);
    if ($ativo && $estoque < $nivel) { $estoque_baixo++; }
    $total_compra += (float)($produto['valor_compra'] ?? 0) * $estoque;
    $total_venda += (float)($produto['valor_venda'] ?? 0) * $estoque;
}
$moeda = static function ($valor) { return 'R$ ' . number_format((float)$valor, 2, ',', '.'); };
$logo_file = basename((string)$logo_sistema);
$report_logo = basename((string)($logo_rel ?? ''));
if ($report_logo !== '' && $report_logo !== 'sem-foto.png' && is_file(__DIR__ . '/../../img/' . $report_logo)) {
    $logo_file = $report_logo;
}
$logo_url = rtrim((string)$url_sistema, '/') . '/sistema/img/' . rawurlencode($logo_file);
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

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<style>
@page { size: A4 portrait; margin: 18mm 12mm 17mm 12mm; }
* { box-sizing: border-box; }
body { margin: 0; font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #392820; }
.header { border-bottom: 2px solid #4e2d20; padding-bottom: 10px; margin-bottom: 14px; }
.header-table { width: 100%; border-collapse: collapse; }
.header-table td { vertical-align: middle; }
.logo-cell { width: 19%; text-align: center; background: #fff; }
.logo { max-width: 105px; max-height: 68px; background-color: #fff; width: auto; height: auto; }
.logo-circular { border-radius: 50%; overflow: hidden; }
.company-cell { width: 46%; padding: 0 10px; line-height: 1.6; overflow-wrap: break-word; }
.company-name { font-size: 11px; font-weight: bold; color: #4e2d20; }
.report-cell { width: 35%; text-align: right; line-height: 1.7; }
.report-title { font-size: 13px; font-weight: bold; color: #4e2d20; }
.report-date { font-size: 9px; color: #795e50; }
.report-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.report-table thead { display: table-header-group; }
.report-table th { background: #eee0d4; border-bottom: 1px solid #a78b79; padding: 8px 4px; font-size: 8px; color: #4e2d20; text-align: left; }
.report-table td { border-bottom: 1px solid #dfd2c8; padding: 7px 4px; vertical-align: top; overflow-wrap: break-word; word-wrap: break-word; }
.report-table tr { page-break-inside: avoid; }
.report-table tbody tr:nth-child(even) { background: #faf5ef; }
.barcode-code { font-size: 8px; word-wrap: break-word; }
.numeric { text-align: right !important; white-space: normal; }
.center { text-align: center !important; }
.inactive { color: #a78b79; }
.low { color: #b91c1c; font-weight: bold; }
.summary { margin-top: 16px; page-break-inside: avoid; }
.summary-title { font-size: 10px; font-weight: bold; margin-bottom: 7px; color: #4e2d20; }
.summary-table { width: 100%; border-collapse: collapse; }
.summary-table td { width: 25%; background: #faf5ef; padding: 8px 6px; border: 1px solid #dfd2c8; }
.summary-label { font-size: 7px; color: #795e50; }
.summary-value { font-size: 11px; font-weight: bold; padding-top: 4px; }
.footer { position: fixed; bottom: -11mm; left: 0; right: 0; border-top: 1px solid #cbb5a5; padding-top: 5px; color: #795e50; font-size: 7px; }
.watermark { position: fixed; top: 36%; left: 18%; width: 64%; opacity: 0.07; z-index: -1; }
.watermark-circular { border-radius: 50%; overflow: hidden; height: auto; }
</style>
</head>
<body>
<?php if (($marca_dagua ?? '') === 'Sim' && ($tipo_rel ?? '') !== 'HTML'): ?>
<img class="watermark<?php echo stripos((string)$nome_sistema, 'Rainha das Tapiocas') !== false ? ' logo-circular watermark-circular' : ''; ?>" src="<?php echo $esc($logo_url); ?>" alt="">
<?php endif; ?>
<div class="header">
<table class="header-table"><tr>
<td class="logo-cell"><img class="logo<?php echo stripos((string)$nome_sistema, 'Rainha das Tapiocas') !== false ? ' logo-circular' : ''; ?>" src="<?php echo $esc($logo_url); ?>" alt="Logo"></td>
<td class="company-cell">
<div class="company-name"><?php echo $esc(mb_strtoupper((string)$nome_sistema)); ?></div>
<?php if (!empty($cnpj_sistema)): ?><div><strong>CNPJ:</strong> <?php echo $esc($cnpj_sistema); ?></div><?php endif; ?>
<?php if (!empty($instagram_sistema)): ?><div><strong>Instagram:</strong> <?php echo $esc($instagram_sistema); ?></div><?php endif; ?>
<?php if (!empty($endereco_sistema)): ?><div><?php echo $esc($endereco_sistema); ?></div><?php endif; ?>
</td>
<td class="report-cell"><div class="report-title">RELATÓRIO DE PRODUTOS</div><div class="report-date"><?php echo $esc($data_hoje ?? date('d/m/Y')); ?></div></td>
</tr></table>
</div>
<table class="report-table">
<colgroup><col style="width:22%"><col style="width:15%"><col style="width:15%"><col style="width:12%"><col style="width:12%"><col style="width:8%"><col style="width:9%"><col style="width:7%"></colgroup>
<thead><tr><th>PRODUTO</th><th>CATEGORIA</th><th>CÓDIGO DE BARRAS</th><th class="numeric">VALOR COMPRA</th><th class="numeric">VALOR VENDA</th><th class="center">ESTOQUE</th><th class="center">NÍVEL MÍN.</th><th class="center">ATIVO</th></tr></thead>
<tbody>
<?php foreach ($produtos as $produto):
$ativo = ($produto['ativo'] ?? '') === 'Sim';
$baixo = $ativo && (float)($produto['estoque'] ?? 0) < (float)($produto['nivel_estoque'] ?? 0);
?>
<tr class="<?php echo $ativo ? '' : 'inactive'; ?>">
<td><?php echo $esc($produto['nome'] ?? ''); ?></td>
<td><?php echo $esc($produto['nome_categoria'] ?? ''); ?></td>
<td class="barcode-code"><?php echo $esc(trim((string)($produto['codigo'] ?? '')) !== '' ? $produto['codigo'] : 'Sem código'); ?></td>
<td class="numeric"><?php echo $moeda($produto['valor_compra'] ?? 0); ?></td>
<td class="numeric"><?php echo $moeda($produto['valor_venda'] ?? 0); ?></td>
<td class="center <?php echo $baixo ? 'low' : ''; ?>"><?php echo $esc($produto['estoque'] ?? 0); ?></td>
<td class="center"><?php echo $esc($produto['nivel_estoque'] ?? 0); ?></td>
<td class="center"><?php echo $ativo ? 'Sim' : 'Não'; ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$total_reg): ?><tr><td colspan="8" class="center">Nenhum produto cadastrado.</td></tr><?php endif; ?>
</tbody></table>
<div class="summary">
<div class="summary-title">RESUMO DO RELATÓRIO</div>
<table class="summary-table"><tr>
<td><div class="summary-label">PRODUTOS ATIVOS</div><div class="summary-value"><?php echo $produtos_ativos; ?></div></td>
<td><div class="summary-label">PRODUTOS INATIVOS</div><div class="summary-value"><?php echo $produtos_inativos; ?></div></td>
<td><div class="summary-label">ESTOQUE BAIXO</div><div class="summary-value"><?php echo $estoque_baixo; ?></div></td>
<td><div class="summary-label">TOTAL DE PRODUTOS</div><div class="summary-value"><?php echo $total_reg; ?></div></td>
</tr><tr>
<td colspan="2"><div class="summary-label">VALOR TOTAL DE CUSTO EM ESTOQUE</div><div class="summary-value"><?php echo $moeda($total_compra); ?></div></td>
<td colspan="2"><div class="summary-label">VALOR TOTAL DE VENDA EM ESTOQUE</div><div class="summary-value"><?php echo $moeda($total_venda); ?></div></td>
</tr></table>
</div>
<div class="footer"><?php echo $esc($nome_sistema); ?><?php if (!empty($telefone_sistema)): ?> · Telefone: <?php echo $esc($telefone_sistema); ?><?php endif; ?></div>
</body></html>