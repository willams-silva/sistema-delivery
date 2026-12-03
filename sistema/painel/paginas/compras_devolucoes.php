<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaDev=(int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaDev || $empresaDev !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escDev=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$totaisDev=['Pendente'=>0,'Efetivada'=>0,'Cancelada'=>0];
$statusDev=is_string($_GET['status_dev']??null)?$_GET['status_dev']:'';
if (!isset($totaisDev[$statusDev])) $statusDev='';
$buscaDev=is_string($_GET['busca_dev']??null)?trim($_GET['busca_dev']):'';
if (!ctype_digit($buscaDev) || strlen($buscaDev)>18) $buscaDev='';
$dataDev=static function($v){if(!is_string($v))return ''; $d=DateTimeImmutable::createFromFormat('!Y-m-d',$v); return $d && $d->format('Y-m-d')===$v?$v:'';};
$inicioDev=$dataDev($_GET['inicio_dev']??null); $fimDev=$dataDev($_GET['fim_dev']??null);
$pgDev=max(1,(int)($_GET['pg_dev']??1));
try {
 $q=$pdo->prepare("SELECT status,COUNT(*) total FROM compras_devolucoes WHERE empresa=? GROUP BY status"); $q->execute([$empresaDev]); foreach($q->fetchAll(PDO::FETCH_ASSOC) as $v) $totaisDev[$v['status']]=(int)$v['total'];
 $base=" FROM compras_devolucoes d JOIN compras_recebimentos r ON r.id=d.recebimento AND r.empresa=d.empresa JOIN compras_pedidos p ON p.id=r.pedido AND p.empresa=d.empresa LEFT JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=p.empresa LEFT JOIN usuarios u ON u.id=d.solicitado_por AND u.empresa=d.empresa WHERE d.empresa=?";
 $args=[$empresaDev];
 if($statusDev!==''){$base.=" AND d.status=?";$args[]=$statusDev;}
 if($buscaDev!==''){$base.=" AND d.recebimento=?";$args[]=$buscaDev;}
 if($inicioDev!==''){$base.=" AND d.solicitado_em>=?";$args[]=$inicioDev.' 00:00:00';}
 if($fimDev!==''){$base.=" AND d.solicitado_em<=?";$args[]=$fimDev.' 23:59:59';}
 $q=$pdo->prepare("SELECT COUNT(*)".$base);$q->execute($args);$paginasDev=max(1,(int)ceil($q->fetchColumn()/20));$pgDev=min($pgDev,$paginasDev);$offsetDev=($pgDev-1)*20;
 $q=$pdo->prepare("SELECT d.*,r.pedido,f.nome fornecedor_nome,u.nome responsavel_nome".$base." ORDER BY d.id DESC LIMIT 20 OFFSET ".$offsetDev);$q->execute($args);$devolucoesDev=$q->fetchAll(PDO::FETCH_ASSOC);$itensDev=[];
 if($devolucoesDev){
 $idsDev=array_column($devolucoesDev,'id');$marksDev=implode(',',array_fill(0,count($idsDev),'?'));
 $q=$pdo->prepare("SELECT di.devolucao,di.quantidade,pi.unidade,pi.produto,pr.nome FROM compras_devolucoes_itens di JOIN compras_devolucoes d ON d.id=di.devolucao JOIN compras_recebimentos r ON r.id=d.recebimento AND r.empresa=d.empresa JOIN compras_recebimentos_itens ri ON ri.id=di.recebimento_item AND ri.recebimento=r.id JOIN compras_pedidos_itens pi ON pi.id=ri.pedido_item AND pi.pedido=r.pedido LEFT JOIN produtos pr ON pr.id=pi.produto AND pr.empresa=d.empresa WHERE d.empresa=? AND d.id IN ($marksDev) ORDER BY di.id");$q->execute(array_merge([$empresaDev],$idsDev));foreach($q->fetchAll(PDO::FETCH_ASSOC) as $v)$itensDev[$v['devolucao']][]=$v;
 }
} catch(Throwable $e){echo '<div class="alert alert-warning">Não foi possível consultar as devoluções. Verifique a estrutura do banco.</div>';return;}
$linkDev=static function($pg)use($statusDev,$buscaDev,$inicioDev,$fimDev){return 'index.php?'.http_build_query(['pagina'=>'compras_devolucoes','status_dev'=>$statusDev,'busca_dev'=>$buscaDev,'inicio_dev'=>$inicioDev,'fim_dev'=>$fimDev,'pg_dev'=>$pg]);};
?>
<div class="card mt-3"><div class="card-body"><h2 class="h4"><i class="fa-solid fa-rotate-left me-2"></i>Devoluções de Compra</h2><p class="mb-0">Acompanhe as devoluções vinculadas aos recebimentos.</p></div></div>
<div class="row g-3 mb-3"><?php foreach($totaisDev as $st=>$n){?><div class="col-12 col-sm-4"><div class="card h-100"><div class="card-body"><i class="fa-solid <?= $st==='Pendente'?'fa-clock':($st==='Efetivada'?'fa-circle-check':'fa-ban') ?> me-2"></i><?= $escDev($st) ?><div class="fs-3 fw-bold"><?= $n ?></div></div></div></div><?php } ?></div>
<div class="card"><div class="card-body"><form method="get" action="index.php" class="row g-2 mb-3"><input type="hidden" name="pagina" value="compras_devolucoes">
<div class="col-md-3"><label>Recebimento</label><input class="form-control" name="busca_dev" inputmode="numeric" value="<?= $escDev($buscaDev) ?>"></div>
<div class="col-md-3"><label>Status</label><select class="form-select" name="status_dev"><option value="">Todos</option><?php foreach($totaisDev as $st=>$n){?><option value="<?= $escDev($st) ?>" <?= $st===$statusDev?'selected':'' ?>><?= $escDev($st) ?></option><?php } ?></select></div>
<div class="col-md-3"><label>De</label><input type="date" class="form-control" name="inicio_dev" value="<?= $escDev($inicioDev) ?>"></div><div class="col-md-3"><label>Até</label><input type="date" class="form-control" name="fim_dev" value="<?= $escDev($fimDev) ?>"></div>
<div class="col-12"><button class="btn btn-primary"><i class="fa-solid fa-filter me-1"></i>Filtrar</button> <a class="btn btn-outline-secondary" href="index.php?pagina=compras_devolucoes">Limpar</a></div></form>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Devolução</th><th>Recebimento</th><th>Pedido</th><th>Fornecedor</th><th>Data</th><th>Status</th><th>Ações</th></tr></thead><tbody>
<?php foreach($devolucoesDev as $d){$idDev=(int)$d['id'];?><tr><td>#<?= $idDev ?></td><td>#<?= (int)$d['recebimento'] ?></td><td>#<?= (int)$d['pedido'] ?></td><td><?= $escDev($d['fornecedor_nome']??'—') ?></td><td><?= $escDev($d['solicitado_em']) ?></td><td><?= $escDev($d['status']) ?></td><td><button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="collapse" data-bs-target="#devDet<?= $idDev ?>"><i class="fa-solid fa-eye me-1"></i>Detalhes</button></td></tr>
<tr><td colspan="7" class="p-0 border-0"><div class="collapse" id="devDet<?= $idDev ?>"><div class="p-3"><div>Responsável: <?= $escDev($d['responsavel_nome']??('Usuário #'.$d['solicitado_por'])) ?></div><div>Documento: <?= $escDev($d['documento']?:'—') ?></div><div>Motivo: <?= $escDev($d['motivo']) ?></div><table class="table table-sm mt-2"><thead><tr><th>Produto</th><th>Quantidade</th></tr></thead><tbody><?php foreach($itensDev[$idDev]??[] as $i){?><tr><td><?= $escDev($i['nome']??('Produto #'.$i['produto'])) ?></td><td><?= $escDev($i['quantidade'].' '.$i['unidade']) ?></td></tr><?php } ?></tbody></table></div></div></td></tr><?php } if(!$devolucoesDev){?><tr><td colspan="7" class="text-center">Nenhuma devolução encontrada.</td></tr><?php } ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center"><?php if($pgDev>1){?><a class="btn btn-outline-primary btn-sm" href="<?= $escDev($linkDev($pgDev-1)) ?>">Anterior</a><?php }else{?><span></span><?php } ?><span>Página <?= $pgDev ?> de <?= $paginasDev ?></span><?php if($pgDev<$paginasDev){?><a class="btn btn-outline-primary btn-sm" href="<?= $escDev($linkDev($pgDev+1)) ?>">Próxima</a><?php }else{?><span></span><?php } ?></div></div></div>
