<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaPed=(int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaPed || $empresaPed !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escPed=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$brlPed=static function($v){return 'R$ '.number_format((float)$v,2,',','.');};
$adminPed=($_SESSION['nivel'] ?? '')==='Administrador';
if (empty($_SESSION['csrf_compras_ped'])) $_SESSION['csrf_compras_ped']=bin2hex(random_bytes(32));
$msgPed=''; $erroPed=false;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['cancelar_pedido'])) {
 try {
  if (!$adminPed || !hash_equals($_SESSION['csrf_compras_ped'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $pid=filter_var($_POST['pedido_id'] ?? null,FILTER_VALIDATE_INT);
  $uid=(int)($_SESSION['id'] ?? 0);
  $motivo=is_string($_POST['motivo_cancelamento'] ?? null)?trim($_POST['motivo_cancelamento']):'';
  if (!$pid || $pid<1 || !$uid || $motivo==='' || strlen($motivo)>4000) throw new RuntimeException('Dados inválidos.');
  $q=$pdo->prepare("UPDATE compras_pedidos SET status='Cancelado',cancelado_por=?,cancelado_em=NOW(),motivo_cancelamento=? WHERE id=? AND empresa=? AND status='Emitido'");
  $q->execute([$uid,$motivo,$pid,$empresaPed]);
  if ($q->rowCount()!==1) throw new RuntimeException('Pedido indisponível.');
  $_SESSION['csrf_compras_ped']=bin2hex(random_bytes(32)); $msgPed='Pedido cancelado com sucesso.';
 } catch (Throwable $e) { $erroPed=true; $msgPed='Não foi possível cancelar o pedido. Confira o status, a justificativa e a migração de cancelamento.'; }
}
$totaisPed=['Emitido'=>0,'Parcial'=>0,'Recebido'=>0,'Cancelado'=>0];
$statusPed=is_string($_GET['status_ped'] ?? null)?$_GET['status_ped']:'';
if (!isset($totaisPed[$statusPed])) $statusPed='';
$buscaPed=is_string($_GET['busca_ped'] ?? null)?trim(substr($_GET['busca_ped'],0,100)):'';
$paginaPed=max(1,(int)($_GET['pg_ped'] ?? 1));
try {
 $q=$pdo->prepare("SELECT status,COUNT(*) total FROM compras_pedidos WHERE empresa=? GROUP BY status");
 $q->execute([$empresaPed]); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $totaisPed[$r['status']]=(int)$r['total'];
 $base=" FROM compras_pedidos p LEFT JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=p.empresa WHERE p.empresa=?";
 $args=[$empresaPed];
 if ($statusPed!=='') { $base.=" AND p.status=?"; $args[]=$statusPed; }
 if ($buscaPed!=='') { $base.=" AND (CAST(p.id AS CHAR)=? OR CAST(p.cotacao AS CHAR)=? OR f.nome LIKE ?)"; array_push($args,$buscaPed,$buscaPed,'%'.$buscaPed.'%'); }
 $q=$pdo->prepare("SELECT COUNT(*)".$base); $q->execute($args);
 $paginasPed=max(1,(int)ceil($q->fetchColumn()/20)); $paginaPed=min($paginaPed,$paginasPed); $offset=($paginaPed-1)*20;
 $q=$pdo->prepare("SELECT p.*,f.nome fornecedor_nome,COALESCE((SELECT ROUND(SUM(i.quantidade*i.valor_unitario),2) FROM compras_pedidos_itens i WHERE i.pedido=p.id),0) subtotal".$base." ORDER BY p.id DESC LIMIT 20 OFFSET ".$offset);
 $q->execute($args); $pedidos=$q->fetchAll(PDO::FETCH_ASSOC); $itensPed=[];
 if ($pedidos) {
  $ids=array_column($pedidos,'id'); $marks=implode(',',array_fill(0,count($ids),'?'));
  $q=$pdo->prepare("SELECT i.*,pr.nome FROM compras_pedidos_itens i JOIN compras_pedidos p ON p.id=i.pedido LEFT JOIN produtos pr ON pr.id=i.produto AND pr.empresa=p.empresa WHERE p.empresa=? AND p.id IN ($marks) ORDER BY i.id");
  $q->execute(array_merge([$empresaPed],$ids)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $i) $itensPed[$i['pedido']][]=$i;
 }
} catch (Throwable $e) { echo '<div class="alert alert-warning">Não foi possível consultar os pedidos de compra.</div>'; return; }
$linkPed=static function($pg) use ($statusPed,$buscaPed){return 'index.php?'.http_build_query(['pagina'=>'compras_pedidos','status_ped'=>$statusPed,'busca_ped'=>$buscaPed,'pg_ped'=>$pg]);};
?>
<div class="card mt-3"><div class="card-body"><h2 class="h4"><i class="fa-solid fa-file-invoice me-2"></i>Pedidos de Compra</h2><p class="mb-0">Acompanhe os pedidos emitidos pelo estabelecimento.</p></div></div>
<?php if ($msgPed!=='') { ?><div class="alert alert-<?= $erroPed?'danger':'success' ?>"><?= $escPed($msgPed) ?></div><?php } ?>
<div class="row g-3 mb-3"><?php foreach ($totaisPed as $st=>$n) { ?><div class="col-6 col-md-3"><div class="card h-100"><div class="card-body"><div><?= $escPed($st) ?></div><strong class="fs-3"><?= $n ?></strong></div></div></div><?php } ?></div>
<div class="card"><div class="card-body">
<form method="get" action="index.php" class="row g-2 mb-3"><input type="hidden" name="pagina" value="compras_pedidos">
<div class="col-md-5"><label>Buscar pedido, cotação ou fornecedor</label><input class="form-control" name="busca_ped" maxlength="100" value="<?= $escPed($buscaPed) ?>"></div>
<div class="col-md-4"><label>Status</label><select class="form-select" name="status_ped"><option value="">Todos</option><?php foreach ($totaisPed as $st=>$n) { ?><option value="<?= $escPed($st) ?>" <?= $st===$statusPed?'selected':'' ?>><?= $escPed($st) ?></option><?php } ?></select></div>
<div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Filtrar</button><a class="btn btn-outline-secondary" href="index.php?pagina=compras_pedidos">Limpar</a></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Pedido</th><th>Cotação</th><th>Fornecedor</th><th>Emissão</th><th>Total</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($pedidos as $p) { $id=(int)$p['id']; $total=(float)$p['subtotal']+(float)$p['frete']-(float)$p['desconto']; ?>
<tr><td>#<?= $id ?></td><td>#<?= (int)$p['cotacao'] ?></td><td><?= $escPed($p['fornecedor_nome'] ?? ('Fornecedor #'.$p['fornecedor'])) ?></td><td><?= $escPed($p['criado_em']) ?></td><td><?= $brlPed($total) ?></td><td><?= $escPed($p['status']) ?></td><td><button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#pedidoDet<?= $id ?>"><i class="fa-solid fa-eye me-1"></i>Detalhes</button> <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="rel/compras_pedido_class.php?id=<?= $id ?>"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a></td></tr>
<tr><td colspan="7" class="p-0 border-0"><div class="collapse" id="pedidoDet<?= $id ?>"><div class="p-3"><?php if ($p['status']==='Cancelado') { ?><div class="alert alert-warning"><strong>Pedido cancelado</strong><div>Responsável #<?= (int)($p['cancelado_por'] ?? 0) ?> — <?= $escPed($p['cancelado_em'] ?? '—') ?></div><div>Motivo: <?= $escPed($p['motivo_cancelamento'] ?? 'Não informado') ?></div></div><?php } ?>
<?php if ($adminPed && $p['status']==='Emitido') { ?><details class="mb-3"><summary class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-ban me-1"></i>Cancelar pedido</summary><form method="post" action="index.php?pagina=compras_pedidos" class="border rounded p-3 mt-2" onsubmit="return confirm('Confirma o cancelamento definitivo deste pedido?')"><input type="hidden" name="cancelar_pedido" value="1"><input type="hidden" name="pedido_id" value="<?= $id ?>"><input type="hidden" name="csrf" value="<?= $escPed($_SESSION['csrf_compras_ped']) ?>"><label class="form-label">Justificativa obrigatória</label><textarea name="motivo_cancelamento" class="form-control mb-2" required maxlength="1000"></textarea><button class="btn btn-danger">Confirmar cancelamento</button></form></details><?php } ?>
<h6>Itens do pedido</h6><table class="table table-sm"><thead><tr><th>Produto</th><th>Quantidade</th><th>Valor unitário</th><th>Total</th></tr></thead><tbody>
<?php foreach ($itensPed[$id] ?? [] as $i) { ?><tr><td><?= $escPed($i['nome'] ?? ('Produto #'.$i['produto'])) ?></td><td><?= $escPed($i['quantidade'].' '.$i['unidade']) ?></td><td>R$ <?= number_format((float)$i['valor_unitario'],4,',','.') ?></td><td><?= $brlPed((float)$i['quantidade']*(float)$i['valor_unitario']) ?></td></tr><?php } ?>
</tbody></table><div>Subtotal: <?= $brlPed($p['subtotal']) ?> | Frete: <?= $brlPed($p['frete']) ?> | Desconto: <?= $brlPed($p['desconto']) ?></div><strong>Total: <?= $brlPed($total) ?></strong><div>Pagamento: <?= $escPed($p['condicao_pagamento'] ?: '—') ?> | Entrega: <?= $escPed($p['prazo_entrega_dias']===null?'—':$p['prazo_entrega_dias'].' dia(s)') ?></div></div></div></td></tr>
<?php } if (!$pedidos) { ?><tr><td colspan="7" class="text-center">Nenhum pedido encontrado.</td></tr><?php } ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center"><?php if ($paginaPed>1) { ?><a class="btn btn-outline-primary btn-sm" href="<?= $escPed($linkPed($paginaPed-1)) ?>">Anterior</a><?php } else { ?><span></span><?php } ?><span>Página <?= $paginaPed ?> de <?= $paginasPed ?></span><?php if ($paginaPed<$paginasPed) { ?><a class="btn btn-outline-primary btn-sm" href="<?= $escPed($linkPed($paginaPed+1)) ?>">Próxima</a><?php } else { ?><span></span><?php } ?></div>
</div></div>
