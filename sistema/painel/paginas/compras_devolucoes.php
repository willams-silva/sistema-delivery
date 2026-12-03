<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaDev=(int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaDev || $empresaDev !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escDev=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$adminDev=($_SESSION['nivel']??'')==='Administrador';
if(empty($_SESSION['csrf_dev'])) $_SESSION['csrf_dev']=bin2hex(random_bytes(32));
$msgDev='';$falhaDev=false;
$ridDev=filter_var($_GET['recebimento_dev']??null,FILTER_VALIDATE_INT);
$milDev=static function($v){if(!is_string($v)||!preg_match('/^([0-9]{1,12})(?:[.,]([0-9]{1,3}))?$/D',$v,$m))throw new RuntimeException('Quantidade inválida.');return (int)$m[1]*1000+(int)str_pad($m[2]??'',3,'0');};
$decDev=static function($n){return intdiv($n,1000).'.'.str_pad((string)($n%1000),3,'0',STR_PAD_LEFT);};
$sqlItensDev="SELECT ri.id,ri.quantidade,pi.unidade,pi.produto,pr.nome,COALESCE((SELECT SUM(di.quantidade) FROM compras_devolucoes_itens di JOIN compras_devolucoes d ON d.id=di.devolucao WHERE di.recebimento_item=ri.id AND d.recebimento=r.id AND d.empresa=r.empresa AND d.status IN ('Pendente','Efetivada')),0) reservado FROM compras_recebimentos_itens ri JOIN compras_recebimentos r ON r.id=ri.recebimento JOIN compras_pedidos p ON p.id=r.pedido AND p.empresa=r.empresa JOIN compras_pedidos_itens pi ON pi.id=ri.pedido_item AND pi.pedido=p.id LEFT JOIN produtos pr ON pr.id=pi.produto AND pr.empresa=r.empresa WHERE r.id=? AND r.empresa=? ORDER BY ri.id";
if(($_SERVER['REQUEST_METHOD']??'')==='POST' && isset($_POST['nova_devolucao'])){
 try{
  if(!$adminDev || !hash_equals($_SESSION['csrf_dev'],(string)($_POST['csrf']??'')))throw new RuntimeException('Acesso inválido.');
  $ridDev=filter_var($_POST['recebimento']??null,FILTER_VALIDATE_INT);$uid=(int)($_SESSION['id']??0);
  $motivo=is_string($_POST['motivo']??null)?trim($_POST['motivo']):'';$doc=is_string($_POST['documento']??null)?trim($_POST['documento']):'';$qs=$_POST['quantidades']??null;
  if(!$ridDev||$ridDev<1||!$uid||$motivo===''||strlen($motivo)>4000||strlen($doc)>100||!is_array($qs)||count($qs)>100)throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT id FROM compras_recebimentos WHERE id=? AND empresa=? FOR UPDATE");$q->execute([$ridDev,$empresaDev]);if(!$q->fetchColumn())throw new RuntimeException('Recebimento indisponível.');
  $q=$pdo->prepare($sqlItensDev);$q->execute([$ridDev,$empresaDev]);$validos=[];$novos=[];
  foreach($q->fetchAll(PDO::FETCH_ASSOC) as $i){$iid=$i['id'];$validos[$iid]=true;$raw=$qs[$iid]??'';$n=$raw===''?0:$milDev($raw);$saldo=$milDev((string)$i['quantidade'])-$milDev((string)$i['reservado']);if($n>$saldo||$saldo<0||(strtoupper(trim($i['unidade']))==='UN'&&$n%1000!==0))throw new RuntimeException('Quantidade excedente ou unidade inválida.');if($n>0)$novos[$iid]=$decDev($n);}
  foreach($qs as $iid=>$v)if(!isset($validos[$iid]))throw new RuntimeException('Item inválido.');
  if(!$novos)throw new RuntimeException('Informe uma quantidade positiva.');
  $q=$pdo->prepare("INSERT INTO compras_devolucoes (empresa,recebimento,solicitado_por,motivo,documento) VALUES (?,?,?,?,?)");$q->execute([$empresaDev,$ridDev,$uid,$motivo,$doc===''?null:$doc]);$did=$pdo->lastInsertId();
  $q=$pdo->prepare("INSERT INTO compras_devolucoes_itens (devolucao,recebimento_item,quantidade) VALUES (?,?,?)");foreach($novos as $iid=>$n)$q->execute([$did,$iid,$n]);
  $pdo->commit();$_SESSION['csrf_dev']=bin2hex(random_bytes(32));$msgDev='Devolução #'.$did.' registrada como pendente.';$ridDev=null;
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$falhaDev=true;$msgDev='Não foi possível registrar a devolução. Confira os dados e quantidades disponíveis.';}
}
$opcoesDev=[];$selecionadosDev=[];
if($adminDev){try{
 $q=$pdo->prepare("SELECT r.id,r.pedido,r.recebido_em FROM compras_recebimentos r JOIN compras_pedidos p ON p.id=r.pedido AND p.empresa=r.empresa WHERE r.empresa=? ORDER BY r.id DESC LIMIT 100");$q->execute([$empresaDev]);$opcoesDev=$q->fetchAll(PDO::FETCH_ASSOC);
 if($ridDev>0){$q=$pdo->prepare($sqlItensDev);$q->execute([$ridDev,$empresaDev]);$selecionadosDev=$q->fetchAll(PDO::FETCH_ASSOC);}
}catch(Throwable $e){$falhaDev=true;$msgDev='Não foi possível consultar os recebimentos.';}}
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
<?php if($msgDev!==''){?><div class="alert alert-<?= $falhaDev?'danger':'success' ?>"><?= $escDev($msgDev) ?></div><?php } ?>
<?php if($adminDev){?><details class="card mb-3" <?= $ridDev?'open':'' ?>><summary class="card-header fw-bold"><i class="fa-solid fa-plus me-2"></i>Nova Devolução</summary><div class="card-body">
<form method="get" action="index.php" class="mb-3"><input type="hidden" name="pagina" value="compras_devolucoes"><label>Recebimento (últimos 100)</label><select name="recebimento_dev" class="form-select mb-2" required><option value="">Selecione</option><?php foreach($opcoesDev as $o){?><option value="<?= (int)$o['id'] ?>" <?= (int)$o['id']===$ridDev?'selected':'' ?>>#<?= (int)$o['id'] ?> — Pedido #<?= (int)$o['pedido'] ?> — <?= $escDev($o['recebido_em']) ?></option><?php } ?></select><button class="btn btn-outline-primary">Consultar produtos</button></form>
<?php if($selecionadosDev){?><form method="post" action="index.php?pagina=compras_devolucoes"><input type="hidden" name="nova_devolucao" value="1"><input type="hidden" name="recebimento" value="<?= (int)$ridDev ?>"><input type="hidden" name="csrf" value="<?= $escDev($_SESSION['csrf_dev']) ?>"><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Produto</th><th>Recebido</th><th>Reservado / devolvido</th><th>Disponível</th><th>Devolver</th></tr></thead><tbody><?php foreach($selecionadosDev as $i){$saldo=max(0,$milDev((string)$i['quantidade'])-$milDev((string)$i['reservado']));?><tr><td><?= $escDev($i['nome']??('Produto #'.$i['produto'])) ?></td><td><?= $escDev($i['quantidade'].' '.$i['unidade']) ?></td><td><?= $escDev($i['reservado']) ?></td><td><?= $escDev($decDev($saldo)) ?></td><td><?php if($saldo>0){?><input type="number" class="form-control" name="quantidades[<?= (int)$i['id'] ?>]" min="0" max="<?= $escDev($decDev($saldo)) ?>" step="<?= strtoupper(trim($i['unidade']))==='UN'?'1':'0.001' ?>" placeholder="0"><?php }else{?>Indisponível<?php } ?></td></tr><?php } ?></tbody></table></div><label>Documento</label><input class="form-control mb-2" name="documento" maxlength="100"><label>Justificativa</label><textarea class="form-control mb-2" name="motivo" required maxlength="1000"></textarea><p class="text-muted">A solicitação não movimenta estoque nem financeiro.</p><button class="btn btn-primary">Registrar solicitação</button></form><?php }elseif($ridDev){?><p>Nenhum item disponível para consulta.</p><?php } ?></div></details><?php } ?>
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
