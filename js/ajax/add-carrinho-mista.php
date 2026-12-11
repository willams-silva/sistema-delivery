<?php
@session_start();
require_once('../../sistema/conexao.php');
require_once __DIR__ . '/bc-loja-guard.php';
$id_empresa = (int)($_SESSION['empresa'] ?? 0);
if (!$id_empresa || empty($_SESSION['url_site'])) {
    http_response_code(403);
    exit('Sessão expirada. Atualize a página.');
}
// Conferir a loja da sessão contra o banco; não confiar no ID da empresa
// recebido do navegador nem aceitar outra loja por engano.
$stmt_loja = $pdo->prepare('SELECT empresa FROM config WHERE url_site = ? AND empresa = ? LIMIT 1');
$stmt_loja->execute([(string)$_SESSION['url_site'], $id_empresa]);
if (!$stmt_loja->fetchColumn()) { http_response_code(403); exit('Loja inválida'); }
require_once('../../sistema/painel/buscar_config.php');
if (($url_site ?? '') !== 'rainhadastapiocas') { http_response_code(403); exit('Loja inválida'); }
// O cardápio tradicional aceita a sessão da loja sem exigir que
// sessao_usuario já tenha sido criada. Criar apenas quando ausente,
// mantendo a mesma chave durante as próximas operações do carrinho.
if (empty($_SESSION['sessao_usuario'])) {
    $_SESSION['sessao_usuario'] = bin2hex(random_bytes(16));
}
$produto_id = (int)($_POST['produto'] ?? 0);
$inclusas = json_decode($_POST['inclusas'] ?? '', true);
$extras = json_decode($_POST['extras'] ?? '', true);
if (!is_array($inclusas) || !is_array($extras) || !$produto_id || count($extras)>100) exit('Seleção inválida');
$stmt = $pdo->prepare("SELECT p.*, m.limite_proteinas FROM produtos p JOIN categorias c ON c.id = p.categoria AND c.empresa = p.empresa JOIN tapiocas_mistas_config m ON m.produto_id = p.id AND m.empresa = p.empresa WHERE p.id = ? AND p.empresa = ? AND LOWER(TRIM(c.nome)) = 'tapiocas salgadas' AND p.ativo = 'Sim' AND (p.tem_estoque = 'Não' OR p.estoque > 0) LIMIT 1");
$stmt->execute([$produto_id, $id_empresa]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) exit('Tapioca indisponível');
$limite = (int)$p['limite_proteinas'];
$ids = array_map('intval', $inclusas);
if (!in_array($limite,[2,3],true) || count($ids)!==$limite || count(array_unique($ids))!==$limite || min($ids)<=0) exit('Escolha exatamente '.$limite.' proteínas diferentes.');
$stmt = $pdo->prepare("SELECT id, nome, valor, tipo FROM adicionais_cat WHERE categoria = ? AND empresa = ? AND ativo = 'Sim'");
$stmt->execute([(int)$p['categoria'], $id_empresa]);
$catalogo = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $a) $catalogo[(int)$a['id']]=$a;
$nomes_inclusas=[];
foreach ($ids as $id) {
    if (!isset($catalogo[$id]) || $catalogo[$id]['tipo'] !== 'proteina') exit('Proteína inclusa inválida');
    $nomes_inclusas[]=$catalogo[$id]['nome'];
}
$total = ($p['promocao']==='Sim' && (float)$p['val_promocional']>0) ? (float)$p['val_promocional'] : (float)$p['valor_venda'];
$extras_validados=[];
foreach ($extras as $key=>$value) {
    if (!ctype_digit((string)$key) || !isset($catalogo[(int)$key]) || !is_numeric($value)) exit('Adicional inválido');
    $qtd=(int)$value;
    if ($qtd<0 || $qtd>20 || (string)$qtd !== (string)$value) exit('Quantidade inválida');
    if ($qtd===0) continue;
    $a=$catalogo[(int)$key];
    if (!in_array($a['tipo'],['proteina','adicional','opcional'],true)) exit('Tipo inválido');
    if ($a['tipo']==='opcional' && $qtd!==1) exit('Opcional inválido');
    $valor=$a['tipo']==='opcional'?0:(float)$a['valor'];
    $total += $qtd*$valor;
    $extras_validados[]=['id'=>(int)$key,'quantidade'=>$qtd,'valor'=>$valor];
}
// Limites da categoria: somente extras, sem contar proteínas inclusas.
$contagem = ['adicional'=>0, 'opcional'=>0, 'proteina'=>0];
foreach ($extras_validados as $extra) {
    $contagem[$catalogo[$extra['id']]['tipo']] += $extra['quantidade'];
}
try {
    $stmt = $pdo->prepare("SELECT tipo, quantidade_minima, quantidade_maxima FROM categorias_grupos_regras WHERE empresa = ? AND categoria = ?");
    $stmt->execute([$id_empresa, (int)$p['categoria']]);
    $rotulos = ['adicional'=>'adicionais', 'opcional'=>'opcionais', 'proteina'=>'proteínas extras'];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $regra) {
        $tipo = $regra['tipo'];
        if (!isset($contagem[$tipo])) continue;
        $min = (int)$regra['quantidade_minima'];
        $max = $regra['quantidade_maxima'] === null ? null : (int)$regra['quantidade_maxima'];
        if ($contagem[$tipo] < $min) exit('Selecione pelo menos '.$min.' '.$rotulos[$tipo].'.');
        if ($max !== null && $contagem[$tipo] > $max) exit('Selecione no máximo '.$max.' '.$rotulos[$tipo].'.');
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit('Não foi possível validar os limites da categoria.');
}
$obs=trim((string)($_POST['obs'] ?? ''));
$obs=mb_substr($obs,0,180,'UTF-8');
$nome_produto=$p['nome'].' (Inclusas: '.implode(', ', $nomes_inclusas).')';
// Limite de tamanho do campo legado; informação integral também vai para obs.
$obs_final='Inclusas: '.implode(', ', $nomes_inclusas).($obs!==''?' | '.$obs:'');
$obs_final=mb_substr($obs_final,0,255,'UTF-8');
$nome_produto=mb_substr($nome_produto,0,255,'UTF-8');
$status=$p['preparado']!=='Não'?'Aguardando':'';
// Descartar referência de edição inexistente ou de outra loja.
$bcEdicao = (int)($_SESSION['id_edicao'] ?? 0);
if ($bcEdicao > 0) {
    $bcVenda = $pdo->prepare("SELECT id FROM vendas WHERE id=? AND empresa=?");
    $bcVenda->execute([$bcEdicao,(int)$id_empresa]);
    if (!$bcVenda->fetchColumn()) unset($_SESSION['id_edicao']);
} else {
    unset($_SESSION['id_edicao']);
}
$pedido=(int)($_SESSION['id_edicao'] ?? 0);
$mesa=(int)($_SESSION['id_ab_mesa'] ?? 0);
if ($mesa) $status='Aguardando';
try {
 $pdo->beginTransaction();
 $stmt=$pdo->prepare("INSERT INTO carrinho (sessao, cliente, produto, quantidade, total_item, obs, pedido, id_sabor, data, variacao, mesa, nome_cliente, sabores, nome_produto, borda, categoria, status, hora, empresa) VALUES (?,0,?,1,?,?,?,0,curDate(),0,?,'',?,?,0,?,?,curTime(),?)");
 $stmt->execute([$_SESSION['sessao_usuario'],$produto_id,$total,$obs_final,$pedido,$mesa,$limite,$nome_produto,(int)$p['categoria'],$status,$id_empresa]);
 $carrinho=(int)$pdo->lastInsertId();
 $stmt=$pdo->prepare("INSERT INTO temp (sessao,tabela,id_item,id_sabor,carrinho,data,categoria,quantidade,valor_item,empresa) VALUES (?,'adicionais',?,0,?,curDate(),'Sim',?,?,?)");
 foreach ($extras_validados as $a) $stmt->execute([$_SESSION['sessao_usuario'],$a['id'],$carrinho,$a['quantidade'],$a['valor'],$id_empresa]);
 if ($pedido) {
    $stmt=$pdo->prepare('SELECT valor, total_pago FROM vendas WHERE id = ? AND empresa = ? FOR UPDATE');
    $stmt->execute([$pedido,$id_empresa]);
    $v=$stmt->fetch(PDO::FETCH_ASSOC);
    if (!$v) throw new Exception('Venda não encontrada');
    $valor=(float)$v['valor']+$total;
    $pago=max((float)$v['total_pago'],$valor);
    $stmt=$pdo->prepare('UPDATE vendas SET valor = ?, total_pago = ?, troco = ? WHERE id = ? AND empresa = ?');
    $stmt->execute([$valor,$pago,max(0,$pago-$valor),$pedido,$id_empresa]);
 }
 $pdo->commit();
 echo 'Inserido com Sucesso';
} catch (Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 http_response_code(500); echo 'Não foi possível adicionar a tapioca. Tente novamente.';
}
