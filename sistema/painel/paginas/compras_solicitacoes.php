<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaCompras = (int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaCompras || $empresaCompras !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
// Permissões adicionais não substituem a permissão de entrada no módulo Compras.
$adminSolic = ($_SESSION['nivel'] ?? '') === 'Administrador';
$permissoesSolic = [];
if (!$adminSolic) {
 try {
  $q = $pdo->prepare("SELECT DISTINCT a.chave FROM usuarios_permissoes up JOIN acessos a ON a.id=up.permissao JOIN usuarios u ON u.id=up.usuario WHERE up.usuario=? AND u.empresa=? AND a.chave IN ('compras_solic_criar','compras_solic_aprovar','compras_solic_cancelar','compras_cot_criar')");
  $q->execute([(int)($_SESSION['id'] ?? 0),$empresaCompras]);
  $permissoesSolic = $q->fetchAll(PDO::FETCH_COLUMN);
 } catch (Throwable $e) { echo 'Não foi possível verificar as permissões.'; return; }
}
$podeCriar = $adminSolic || in_array('compras_solic_criar',$permissoesSolic,true);
$podeAprovar = $adminSolic || in_array('compras_solic_aprovar',$permissoesSolic,true);
$podeCancelar = $adminSolic || in_array('compras_solic_cancelar',$permissoesSolic,true);
$podeGerarCot = $adminSolic || in_array('compras_cot_criar',$permissoesSolic,true);
$prioridades = ['Baixa','Normal','Alta','Urgente'];
if (empty($_SESSION['csrf_compras_solic'])) $_SESSION['csrf_compras_solic'] = bin2hex(random_bytes(32));
$mensagem = '';
$erro = false;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['nova_solicitacao'])) {
 try {
  if (!$podeCriar || !hash_equals($_SESSION['csrf_compras_solic'], (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Sessão expirada.');
  $usuario = (int)($_SESSION['id'] ?? 0);
  $prioridade = $_POST['prioridade'] ?? '';
  $obs = trim((string)($_POST['observacao'] ?? ''));
  $ids = $_POST['produto'] ?? [];
  $quantidades = $_POST['quantidade'] ?? [];
  $unidades = $_POST['unidade'] ?? [];
  if (!$usuario || !in_array($prioridade,$prioridades,true) || !is_array($ids) || !is_array($quantidades) || !is_array($unidades) || count($ids)<1 || count($ids)>100 || count($ids)!==count($quantidades) || count($ids)!==count($unidades) || strlen($obs)>4000) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q = $pdo->prepare("INSERT INTO compras_solicitacoes (empresa,solicitante,prioridade,observacao) VALUES (?,?,?,?)");
  $q->execute([$empresaCompras,$usuario,$prioridade,$obs]);
  $sol = $pdo->lastInsertId();
  $verifica = $pdo->prepare("SELECT id FROM produtos WHERE id=? AND empresa=? AND tem_estoque='Sim'");
  $insere = $pdo->prepare("INSERT INTO compras_solicitacoes_itens (solicitacao,produto,quantidade,unidade) VALUES (?,?,?,?)");
  $vistos = [];
  foreach ($ids as $i=>$id) {
   $id = filter_var($id,FILTER_VALIDATE_INT);
   $quant = str_replace(',','.',(string)($quantidades[$i] ?? ''));
   $un = $unidades[$i] ?? '';
   if (!$id || isset($vistos[$id]) || !preg_match('/^\\d{1,12}(\\.\\d{1,3})?$/D',$quant) || (float)$quant<=0 || !in_array($un,['UN','KG'],true) || ($un==='UN' && floor((float)$quant)!==(float)$quant)) throw new RuntimeException('Produto repetido ou quantidade inválida.');
   $verifica->execute([$id,$empresaCompras]);
   if (!$verifica->fetchColumn()) throw new RuntimeException('Produto indisponível.');
   $insere->execute([$sol,$id,$quant,$un]);
   $vistos[$id]=true;
  }
  $pdo->commit();
  $_SESSION['csrf_compras_solic'] = bin2hex(random_bytes(32));
  $mensagem = 'Solicitação cadastrada com sucesso.';
 } catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $erro=true;
  $mensagem='Não foi possível cadastrar. Confira produtos, unidades e quantidades.';
 }
}
$podeDecidir = $podeAprovar || $podeCancelar;
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['decidir_solicitacao']) && !isset($_POST['nova_solicitacao'])) {
 try {
  if (!$podeDecidir || !hash_equals($_SESSION['csrf_compras_solic'], (string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $usuario = (int)($_SESSION['id'] ?? 0);
  $solId = filter_var($_POST['solicitacao_id'] ?? null,FILTER_VALIDATE_INT);
  $decisao = $_POST['decisao'] ?? '';
  if ($decisao==='Cancelada' ? !$podeCancelar : !$podeAprovar) throw new RuntimeException('Acesso inválido.');
  $motivo = trim((string)($_POST['motivo'] ?? ''));
  if (!$usuario || !$solId || $solId<1 || !in_array($decisao,['Aprovada','Rejeitada','Cancelada'],true) || strlen($motivo)>1000 || ($decisao!=='Aprovada' && $motivo==='')) throw new RuntimeException('Dados inválidos.');
  $q = $pdo->prepare("UPDATE compras_solicitacoes SET status=?, decidido_por=?, decidido_em=NOW(), motivo_decisao=? WHERE id=? AND empresa=? AND status='Pendente'");
  $q->execute([$decisao,$usuario,$motivo,$solId,$empresaCompras]);
  if ($q->rowCount()!==1) throw new RuntimeException('Solicitação indisponível.');
  $_SESSION['csrf_compras_solic']=bin2hex(random_bytes(32));
  $mensagem='Decisão registrada com sucesso.';
 } catch (Throwable $e) {
  $erro=true;
  $mensagem='Não foi possível registrar a decisão. Confira o status e o motivo.';
 }
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['gerar_cotacao']) && !isset($_POST['nova_solicitacao']) && !isset($_POST['decidir_solicitacao'])) {
 try {
  if (!$podeGerarCot || !hash_equals($_SESSION['csrf_compras_solic'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $usuario=(int)($_SESSION['id'] ?? 0);
  $solId=filter_var($_POST['solicitacao_id'] ?? null,FILTER_VALIDATE_INT);
  if (!$usuario || !$solId || $solId<1) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT id FROM compras_solicitacoes WHERE id=? AND empresa=? AND status='Aprovada' FOR UPDATE");
  $q->execute([$solId,$empresaCompras]);
  if (!$q->fetchColumn()) throw new RuntimeException('Solicitação indisponível.');
  $q=$pdo->prepare("SELECT id FROM compras_cotacoes WHERE solicitacao=? AND empresa=?");
  $q->execute([$solId,$empresaCompras]);
  if ($q->fetchColumn()) throw new RuntimeException('Cotação existente.');
  $q=$pdo->prepare("INSERT INTO compras_cotacoes (empresa,solicitacao,criado_por) VALUES (?,?,?)");
  $q->execute([$empresaCompras,$solId,$usuario]);
  $pdo->commit();
  $_SESSION['csrf_compras_solic']=bin2hex(random_bytes(32));
  $mensagem='Cotação gerada com sucesso. Acesse Cotações de Fornecedores.';
 } catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $erro=true;
  $mensagem='Não foi possível gerar a cotação. Verifique se já existe uma cotação e se a migração foi executada.';
 }
}
$estados = ['Pendente','Aprovada','Rejeitada','Cancelada'];
$totais = array_fill_keys($estados,0);
try {
 $q = $pdo->prepare("SELECT id,nome FROM produtos WHERE empresa=? AND tem_estoque='Sim' ORDER BY nome");
 $q->execute([$empresaCompras]);
 $produtosSolic = $q->fetchAll(PDO::FETCH_ASSOC);
 $q = $pdo->prepare("SELECT status, COUNT(*) total FROM compras_solicitacoes WHERE empresa=? GROUP BY status");
 $q->execute([$empresaCompras]);
 foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $totais[$r['status']] = (int)$r['total'];
 $fStatus = (string)($_GET['status_solic'] ?? '');
 $fPrioridade = (string)($_GET['prioridade_solic'] ?? '');
 $fNumero = (string)($_GET['numero_solic'] ?? '');
 $fInicio = (string)($_GET['inicio_solic'] ?? '');
 $fFim = (string)($_GET['fim_solic'] ?? '');
 $where = ['empresa=?']; $params = [$empresaCompras];
 if (in_array($fStatus,$estados,true)) { $where[]='status=?'; $params[]=$fStatus; }
 if (in_array($fPrioridade,$prioridades,true)) { $where[]='prioridade=?'; $params[]=$fPrioridade; }
 if (ctype_digit($fNumero) && (int)$fNumero>0) { $where[]='id=?'; $params[]=$fNumero; }
 $dataValida = static function($d) { $v=DateTimeImmutable::createFromFormat('!Y-m-d',$d); return $v && $v->format('Y-m-d')===$d; };
 if ($dataValida($fInicio)) { $where[]='criado_em>=?'; $params[]=$fInicio.' 00:00:00'; }
 if ($dataValida($fFim)) { $where[]='criado_em<=?'; $params[]=$fFim.' 23:59:59'; }
 $cond = implode(' AND ',$where);
 $q=$pdo->prepare("SELECT COUNT(*) FROM compras_solicitacoes WHERE ".$cond);
 $q->execute($params); $totalFiltrado=(int)$q->fetchColumn();
 $totalPaginas=max(1,(int)ceil($totalFiltrado/20));
 $pagSolic=max(1,min($totalPaginas,(int)($_GET['pag_solic'] ?? 1)));
 $offset=($pagSolic-1)*20;
 $q = $pdo->prepare("SELECT id, prioridade, status, criado_em, observacao, decidido_por, decidido_em, motivo_decisao FROM compras_solicitacoes WHERE ".$cond." ORDER BY id DESC LIMIT 20 OFFSET ".$offset);
 $q->execute($params);
 $solicitacoes = $q->fetchAll(PDO::FETCH_ASSOC);
 $itensPorSolic = [];
 if ($solicitacoes) {
  $idsSolic = array_column($solicitacoes,'id');
  $marcas = implode(',',array_fill(0,count($idsSolic),'?'));
  $q = $pdo->prepare("SELECT i.solicitacao,i.produto,i.quantidade,i.unidade,p.nome FROM compras_solicitacoes_itens i JOIN compras_solicitacoes s ON s.id=i.solicitacao LEFT JOIN produtos p ON p.id=i.produto AND p.empresa=s.empresa WHERE s.empresa=? AND s.id IN ($marcas) ORDER BY i.id");
  $q->execute(array_merge([$empresaCompras],$idsSolic));
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $item) $itensPorSolic[$item['solicitacao']][]=$item;
 }
} catch (Throwable $e) { echo 'Não foi possível consultar as solicitações.'; return; }
$cotacoesPorSolic=[]; $cotacoesDisponiveis=true;
try {
 if ($solicitacoes) {
  $q=$pdo->prepare("SELECT id,solicitacao FROM compras_cotacoes WHERE empresa=? AND solicitacao IN ($marcas)");
  $q->execute(array_merge([$empresaCompras],$idsSolic));
  foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $cot) $cotacoesPorSolic[$cot['solicitacao']]=$cot['id'];
 }
} catch (Throwable $e) { $cotacoesDisponiveis=false; }
$esc = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<div class="card mt-3"><div class="card-body"><h2 class="h4"><i class="fa-solid fa-clipboard-list me-2"></i>Solicitações de Compra</h2><p class="mb-0">Acompanhe as solicitações do estabelecimento.</p></div></div>
<?php if ($mensagem) { ?><div class="alert alert-<?= $erro?'danger':'success' ?>"><?= $esc($mensagem) ?></div><?php } ?>
<?php if ($podeCriar) { ?>
<div class="card mb-3"><div class="card-body">
<button type="button" class="btn btn-primary" data-bs-toggle="collapse" data-bs-target="#novaSolicCompra"><i class="fa-solid fa-plus me-2"></i>Nova Solicitação</button>
<div class="collapse mt-3" id="novaSolicCompra">
<form method="post" action="index.php?pagina=compras_solicitacoes">
<input type="hidden" name="nova_solicitacao" value="1"><input type="hidden" name="csrf" value="<?= $esc($_SESSION['csrf_compras_solic']) ?>">
<div class="mb-3"><label>Prioridade</label><select class="form-select" name="prioridade"><?php foreach ($prioridades as $p) { ?><option <?= $p==='Normal'?'selected':'' ?>><?= $esc($p) ?></option><?php } ?></select></div>
<div id="itensSolicCompra"></div>
<template id="modeloSolicCompra"><div class="row g-2 mb-2 align-items-end">
<div class="col-md-6"><label>Produto</label><select name="produto[]" class="form-select" required><option value="">Selecione</option><?php foreach ($produtosSolic as $p) { ?><option value="<?= (int)$p['id'] ?>"><?= $esc($p['nome']) ?></option><?php } ?></select></div>
<div class="col-5 col-md-3"><label>Quantidade</label><input type="number" class="form-control" name="quantidade[]" min="0.001" step="0.001" required></div>
<div class="col-5 col-md-2"><label>Unidade</label><select name="unidade[]" class="form-select"><option>UN</option><option>KG</option></select></div>
<div class="col-2 col-md-1"><button type="button" class="btn btn-outline-danger" aria-label="Remover item" onclick="this.closest('.row').remove()"><i class="fa-solid fa-trash"></i></button></div>
</div></template>
<button type="button" class="btn btn-outline-primary mb-3" id="addItemSolicCompra">Adicionar produto</button>
<div class="mb-3"><label>Observações</label><textarea class="form-control" name="observacao" maxlength="1000"></textarea></div>
<button type="submit" class="btn btn-primary">Salvar solicitação</button>
</form></div></div></div>
<script>
(function(){const lista=document.getElementById('itensSolicCompra'), modelo=document.getElementById('modeloSolicCompra');const adicionar=()=>{if(lista.children.length<100)lista.appendChild(modelo.content.cloneNode(true));};document.getElementById('addItemSolicCompra').addEventListener('click',adicionar);adicionar();})();
</script>
<?php } ?>
<div class="row g-3 mb-3">
<?php foreach ($totais as $estado=>$total) { ?>
<div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div><?= $esc($estado) ?></div><strong class="fs-3"><?= $total ?></strong></div></div></div>
<?php } ?>
</div>
<div class="card mb-3"><div class="card-body">
<form method="get" action="index.php" class="row g-2 align-items-end">
<input type="hidden" name="pagina" value="compras_solicitacoes">
<div class="col-6 col-lg"><label>Número</label><input class="form-control" type="number" min="1" name="numero_solic" value="<?= $esc($fNumero) ?>"></div>
<div class="col-6 col-lg"><label>Status</label><select class="form-select" name="status_solic"><option value="">Todos</option><?php foreach ($estados as $e) { ?><option <?= $fStatus===$e?'selected':'' ?>><?= $esc($e) ?></option><?php } ?></select></div>
<div class="col-6 col-lg"><label>Prioridade</label><select class="form-select" name="prioridade_solic"><option value="">Todas</option><?php foreach ($prioridades as $p) { ?><option <?= $fPrioridade===$p?'selected':'' ?>><?= $esc($p) ?></option><?php } ?></select></div>
<div class="col-6 col-lg"><label>De</label><input type="date" class="form-control" name="inicio_solic" value="<?= $esc($fInicio) ?>"></div>
<div class="col-6 col-lg"><label>Até</label><input type="date" class="form-control" name="fim_solic" value="<?= $esc($fFim) ?>"></div>
<div class="col-auto"><button class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i>Filtrar</button> <a class="btn btn-outline-secondary" href="index.php?pagina=compras_solicitacoes">Limpar</a></div>
</form></div></div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Número</th><th>Data</th><th>Prioridade</th><th>Status</th><th>Observação</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($solicitacoes as $s) { ?>
<tr><td><?= $esc($s['id']) ?></td><td><?= $esc($s['criado_em']) ?></td><td><?= $esc($s['prioridade']) ?></td><td><?= $esc($s['status']) ?></td><td><?= $esc($s['observacao']) ?></td><td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#detSolic<?= (int)$s['id'] ?>" aria-expanded="false"><i class="fa-solid fa-eye me-1"></i>Detalhes</button></td></tr>
<tr><td colspan="6" class="p-0 border-0"><div class="collapse" id="detSolic<?= (int)$s['id'] ?>"><div class="p-3"><h6>Produtos solicitados</h6><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Produto</th><th>Quantidade</th><th>Unidade</th></tr></thead><tbody>
<?php foreach (($itensPorSolic[$s['id']] ?? []) as $item) { ?><tr><td><?= $esc($item['nome'] ?? ('Produto #'.$item['produto'].' indisponível')) ?></td><td><?= $esc(rtrim(rtrim(number_format((float)$item['quantidade'],3,',',''), '0'), ',')) ?></td><td><?= $esc($item['unidade']) ?></td></tr><?php } ?>
<?php if (empty($itensPorSolic[$s['id']])) { ?><tr><td colspan="3">Nenhum item encontrado.</td></tr><?php } ?>
</tbody></table></div>
<?php if ($s['decidido_em']) { ?><div class="mt-3"><strong>Decisão:</strong> <?= $esc($s['status']) ?> | <?= $esc($s['decidido_em']) ?> | Usuário #<?= (int)$s['decidido_por'] ?><p><?= $esc($s['motivo_decisao']) ?></p></div><?php } ?>
<?php if ($s['status']==='Aprovada' && $cotacoesDisponiveis) { ?>
<div class="mt-3">
<?php if (isset($cotacoesPorSolic[$s['id']])) { ?>
<a class="btn btn-outline-primary" href="index.php?pagina=compras_cotacoes"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Consultar cotação #<?= (int)$cotacoesPorSolic[$s['id']] ?></a>
<?php } elseif ($podeGerarCot) { ?>
<form method="post" action="index.php?pagina=compras_solicitacoes" onsubmit="return confirm('Gerar cotação para esta solicitação?')">
<input type="hidden" name="gerar_cotacao" value="1"><input type="hidden" name="solicitacao_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="csrf" value="<?= $esc($_SESSION['csrf_compras_solic']) ?>">
<button class="btn btn-primary"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Gerar Cotação</button></form>
<?php } ?></div><?php } ?>
<?php if ($podeDecidir && $s['status']==='Pendente') { ?>
<form class="mt-3" method="post" action="index.php?pagina=compras_solicitacoes" onsubmit="return confirm('Confirma a decisão?')">
<input type="hidden" name="decidir_solicitacao" value="1"><input type="hidden" name="solicitacao_id" value="<?= (int)$s['id'] ?>"><input type="hidden" name="csrf" value="<?= $esc($_SESSION['csrf_compras_solic']) ?>">
<label>Motivo (obrigatório para rejeitar ou cancelar)</label><textarea name="motivo" maxlength="1000" class="form-control mb-2"></textarea>
<div class="d-flex flex-wrap gap-2"><?php if ($podeAprovar) { ?><button class="btn btn-success" name="decisao" value="Aprovada"><i class="fa-solid fa-check me-1"></i>Aprovar</button><button class="btn btn-danger" name="decisao" value="Rejeitada"><i class="fa-solid fa-xmark me-1"></i>Rejeitar</button><?php } ?><?php if ($podeCancelar) { ?><button class="btn btn-outline-secondary" name="decisao" value="Cancelada">Cancelar solicitação</button><?php } ?></div>
</form><?php } ?>
</div></div></td></tr>
<?php } if (!$solicitacoes) { ?><tr><td colspan="6" class="text-center">Nenhuma solicitação cadastrada.</td></tr><?php } ?>
</tbody></table></div></div></div>

<?php
$linkSolic = static function($p) use ($fStatus,$fPrioridade,$fNumero,$fInicio,$fFim) { return 'index.php?'.http_build_query(['pagina'=>'compras_solicitacoes','status_solic'=>$fStatus,'prioridade_solic'=>$fPrioridade,'numero_solic'=>$fNumero,'inicio_solic'=>$fInicio,'fim_solic'=>$fFim,'pag_solic'=>$p]); };
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
<span><?= $totalFiltrado ?> solicitação(ões) | Página <?= $pagSolic ?> de <?= $totalPaginas ?></span>
<nav aria-label="Paginação de solicitações"><ul class="pagination mb-0">
<?php if ($pagSolic>1) { ?><li class="page-item"><a class="page-link" href="<?= $esc($linkSolic($pagSolic-1)) ?>" aria-label="Anterior"><i class="fa-solid fa-chevron-left"></i></a></li><?php } ?>
<?php for ($p=max(1,$pagSolic-2);$p<=min($totalPaginas,$pagSolic+2);$p++) { ?><li class="page-item <?= $p===$pagSolic?'active':'' ?>"><a class="page-link" href="<?= $esc($linkSolic($p)) ?>"><?= $p ?></a></li><?php } ?>
<?php if ($pagSolic<$totalPaginas) { ?><li class="page-item"><a class="page-link" href="<?= $esc($linkSolic($pagSolic+1)) ?>" aria-label="Próxima"><i class="fa-solid fa-chevron-right"></i></a></li><?php } ?>
</ul></nav></div>
