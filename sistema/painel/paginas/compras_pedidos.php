<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaPed=(int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaPed || $empresaPed !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escPed=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$brlPed=static function($v){return 'R$ '.number_format((float)$v,2,',','.');};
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
<div class="row g-3 mb-3"><?php foreach ($totaisPed as $st=>$n) { ?><div class="col-6 col-md-3"><div class="card h-100"><div class="card-body"><div><?= $escPed($st) ?></div><strong class="fs-3"><?= $n ?></strong></div></div></div><?php } ?></div>
<div class="card"><div class="card-body">
<form method="get" action="index.php" class="row g-2 mb-3"><input type="hidden" name="pagina" value="compras_pedidos">
<div class="col-md-5"><label>Buscar pedido, cotação ou fornecedor</label><input class="form-control" name="busca_ped" maxlength="100" value="<?= $escPed($buscaPed) ?>"></div>
<div class="col-md-4"><label>Status</label><select class="form-select" name="status_ped"><option value="">Todos</option><?php foreach ($totaisPed as $st=>$n) { ?><option value="<?= $escPed($st) ?>" <?= $st===$statusPed?'selected':'' ?>><?= $escPed($st) ?></option><?php } ?></select></div>
<div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Filtrar</button><a class="btn btn-outline-secondary" href="index.php?pagina=compras_pedidos">Limpar</a></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Pedido</th><th>Cotação</th><th>Fornecedor</th><th>Emissão</th><th>Total</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php foreach ($pedidos as $p) { $id=(int)$p['id']; $total=(float)$p['subtotal']+(float)$p['frete']-(float)$p['desconto']; ?>
<tr><td>#<?= $id ?></td><td>#<?= (int)$p['cotacao'] ?></td><td><?= $escPed($p['fornecedor_nome'] ?? ('Fornecedor #'.$p['fornecedor'])) ?></td><td><?= $escPed($p['criado_em']) ?></td><td><?= $brlPed($total) ?></td><td><?= $escPed($p['status']) ?></td><td><button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#pedidoDet<?= $id ?>"><i class="fa-solid fa-eye me-1"></i>Detalhes</button> <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="rel/compras_pedido_class.php?id=<?= $id ?>"><i class="fa-solid fa-file-pdf me-1"></i>PDF</a></td></tr>
<tr><td colspan="7" class="p-0 border-0"><div class="collapse" id="pedidoDet<?= $id ?>"><div class="p-3"><h6>Itens do pedido</h6><table class="table table-sm"><thead><tr><th>Produto</th><th>Quantidade</th><th>Valor unitário</th><th>Total</th></tr></thead><tbody>
<?php foreach ($itensPed[$id] ?? [] as $i) { ?><tr><td><?= $escPed($i['nome'] ?? ('Produto #'.$i['produto'])) ?></td><td><?= $escPed($i['quantidade'].' '.$i['unidade']) ?></td><td>R$ <?= number_format((float)$i['valor_unitario'],4,',','.') ?></td><td><?= $brlPed((float)$i['quantidade']*(float)$i['valor_unitario']) ?></td></tr><?php } ?>
</tbody></table><div>Subtotal: <?= $brlPed($p['subtotal']) ?> | Frete: <?= $brlPed($p['frete']) ?> | Desconto: <?= $brlPed($p['desconto']) ?></div><strong>Total: <?= $brlPed($total) ?></strong><div>Pagamento: <?= $escPed($p['condicao_pagamento'] ?: '—') ?> | Entrega: <?= $escPed($p['prazo_entrega_dias']===null?'—':$p['prazo_entrega_dias'].' dia(s)') ?></div></div></div></td></tr>
<?php } if (!$pedidos) { ?><tr><td colspan="7" class="text-center">Nenhum pedido encontrado.</td></tr><?php } ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center"><?php if ($paginaPed>1) { ?><a class="btn btn-outline-primary btn-sm" href="<?= $escPed($linkPed($paginaPed-1)) ?>">Anterior</a><?php } else { ?><span></span><?php } ?><span>Página <?= $paginaPed ?> de <?= $paginasPed ?></span><?php if ($paginaPed<$paginasPed) { ?><a class="btn btn-outline-primary btn-sm" href="<?= $escPed($linkPed($paginaPed+1)) ?>">Próxima</a><?php } else { ?><span></span><?php } ?></div>
</div></div>
