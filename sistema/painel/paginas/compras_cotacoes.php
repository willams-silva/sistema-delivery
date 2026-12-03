<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaCot = (int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaCot || $empresaCot !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escCot = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$adminCot = ($_SESSION['nivel'] ?? '') === 'Administrador';
if (empty($_SESSION['csrf_compras_cot'])) $_SESSION['csrf_compras_cot']=bin2hex(random_bytes(32));
$msgCot=''; $erroCot=false;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['vincular_fornecedores'])) {
 try {
  if (!$adminCot || !hash_equals($_SESSION['csrf_compras_cot'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $idCot=filter_var($_POST['cotacao_id'] ?? null,FILTER_VALIDATE_INT);
  $ids=$_POST['fornecedores'] ?? [];
  if (!$idCot || $idCot<1 || !is_array($ids) || count($ids)<1 || count($ids)>100) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT c.id FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.id=? AND c.empresa=? AND c.status='Aberta' AND s.status='Aprovada' FOR UPDATE");
  $q->execute([$idCot,$empresaCot]);
  if (!$q->fetchColumn()) throw new RuntimeException('Cotação indisponível.');
  $ver=$pdo->prepare("SELECT id FROM fornecedores WHERE id=? AND empresa=?");
  $existe=$pdo->prepare("SELECT id FROM compras_cotacoes_propostas WHERE cotacao=? AND fornecedor=?");
  $ins=$pdo->prepare("INSERT INTO compras_cotacoes_propostas (cotacao,fornecedor) VALUES (?,?)");
  $novos=0;
  foreach ($ids as $id) {
   $id=filter_var($id,FILTER_VALIDATE_INT);
   if (!$id || $id<1) throw new RuntimeException('Fornecedor inválido.');
   $ver->execute([$id,$empresaCot]);
   if (!$ver->fetchColumn()) throw new RuntimeException('Fornecedor indisponível.');
   $existe->execute([$idCot,$id]);
   if (!$existe->fetchColumn()) { $ins->execute([$idCot,$id]); $novos++; }
  }
  $pdo->commit();
  $_SESSION['csrf_compras_cot']=bin2hex(random_bytes(32));
  $msgCot=$novos.' fornecedor(es) vinculado(s).';
 } catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  $erroCot=true; $msgCot='Não foi possível vincular os fornecedores. Confira a cotação e os fornecedores selecionados.';
 }
}
$totaisCot = ['Aberta'=>0,'Encerrada'=>0,'Cancelada'=>0];
try {
 $q=$pdo->prepare("SELECT c.status,COUNT(*) total FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.empresa=? GROUP BY c.status");
 $q->execute([$empresaCot]);
 foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $totaisCot[$r['status']]=(int)$r['total'];
 $q=$pdo->prepare("SELECT c.id,c.solicitacao,c.status,c.criado_em,c.prazo_resposta,c.observacao,(SELECT COUNT(*) FROM compras_cotacoes_propostas p WHERE p.cotacao=c.id) fornecedores FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.empresa=? ORDER BY c.id DESC LIMIT 100");
 $q->execute([$empresaCot]); $cotacoes=$q->fetchAll(PDO::FETCH_ASSOC);
 $fornecedoresCot=[]; $propostasCot=[];
 if ($adminCot) { $q=$pdo->prepare('SELECT id,nome FROM fornecedores WHERE empresa=? ORDER BY nome'); $q->execute([$empresaCot]); $fornecedoresCot=$q->fetchAll(PDO::FETCH_ASSOC); }
 if ($cotacoes) { $idsCot=array_column($cotacoes,'id'); $marks=implode(',',array_fill(0,count($idsCot),'?')); $q=$pdo->prepare("SELECT p.id,p.cotacao,p.fornecedor,p.status,f.nome FROM compras_cotacoes_propostas p JOIN compras_cotacoes c ON c.id=p.cotacao LEFT JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=c.empresa WHERE c.empresa=? AND c.id IN ($marks) ORDER BY f.nome,p.id"); $q->execute(array_merge([$empresaCot],$idsCot)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $p) $propostasCot[$p['cotacao']][]=$p; }
} catch (Throwable $e) { echo '<div class="alert alert-warning">Não foi possível consultar as cotações. Verifique se a migração compras_cotacoes.sql foi executada.</div>'; return; }
?>
<div class="card mt-3"><div class="card-body"><h2 class="h4"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Cotações de Fornecedores</h2><p class="mb-0">Acompanhe as cotações do estabelecimento.</p></div></div>
<?php if ($msgCot!=='') { ?><div class="alert alert-<?= $erroCot?'danger':'success' ?>"><?= $escCot($msgCot) ?></div><?php } ?>
<div class="row g-3 mb-3">
<?php foreach ($totaisCot as $status=>$total) { ?>
<div class="col-12 col-md-4"><div class="card h-100"><div class="card-body"><div><?= $escCot($status) ?></div><strong class="fs-3"><?= $total ?></strong></div></div></div>
<?php } ?>
</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Cotação</th><th>Solicitação</th><th>Data</th><th>Prazo de resposta</th><th>Fornecedores</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($cotacoes as $c) { ?>
<tr><td><?= $escCot($c['id']) ?></td><td><?= $escCot($c['solicitacao']) ?></td><td><?= $escCot($c['criado_em']) ?></td><td><?= $escCot($c['prazo_resposta'] ?? '—') ?></td><td><?= (int)$c['fornecedores'] ?></td><td><?= $escCot($c['status']) ?></td><td><button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#cotDet<?= (int)$c['id'] ?>"><i class="fa-solid fa-eye me-1"></i>Detalhes</button></td></tr>
<tr><td colspan="7" class="p-0 border-0"><div class="collapse" id="cotDet<?= (int)$c['id'] ?>"><div class="p-3">
<h6>Fornecedores vinculados</h6>
<?php $vinculados=$propostasCot[$c['id']] ?? []; $idsVinculados=array_map('intval',array_column($vinculados,'fornecedor')); ?>
<?php foreach ($vinculados as $p) { ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= $escCot($p['nome'] ?? ('Fornecedor #'.$p['fornecedor'].' indisponível')) ?></span><span><?= $escCot($p['status']) ?></span></div><?php } ?>
<?php if (!$vinculados) { ?><p>Nenhum fornecedor vinculado.</p><?php } ?>
<?php if ($adminCot && $c['status']==='Aberta') { ?>
<form method="post" action="index.php?pagina=compras_cotacoes" class="mt-3">
<input type="hidden" name="vincular_fornecedores" value="1"><input type="hidden" name="cotacao_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="csrf" value="<?= $escCot($_SESSION['csrf_compras_cot']) ?>">
<h6>Adicionar fornecedores</h6>
<?php $disponiveis=0; foreach ($fornecedoresCot as $f) { if (in_array((int)$f['id'],$idsVinculados,true)) continue; $disponiveis++; ?>
<div class="form-check"><input class="form-check-input" type="checkbox" name="fornecedores[]" value="<?= (int)$f['id'] ?>" id="cot<?= (int)$c['id'] ?>f<?= (int)$f['id'] ?>"><label class="form-check-label" for="cot<?= (int)$c['id'] ?>f<?= (int)$f['id'] ?>"><?= $escCot($f['nome']) ?></label></div>
<?php } if ($disponiveis) { ?><button class="btn btn-primary mt-2"><i class="fa-solid fa-plus me-1"></i>Vincular selecionados</button><?php } else { ?><p class="text-muted">Nenhum fornecedor disponível para vincular.</p><?php } ?>
</form><?php } ?>
</div></div></td></tr>
<?php } if (!$cotacoes) { ?><tr><td colspan="7" class="text-center">Nenhuma cotação cadastrada.</td></tr><?php } ?>
</tbody></table></div></div></div>
