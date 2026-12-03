<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaPed=(int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaPed || $empresaPed !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escPed=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
$brlPed=static function($v){return 'R$ '.number_format((float)$v,2,',','.');};
$adminPed=($_SESSION['nivel'] ?? '')==='Administrador';
$permissoesPed=[];
if (!$adminPed) {
 try {
  $q=$pdo->prepare("SELECT DISTINCT a.chave FROM usuarios_permissoes up JOIN acessos a ON a.id=up.permissao JOIN usuarios u ON u.id=up.usuario WHERE up.usuario=? AND u.empresa=? AND a.chave IN ('compras_ped_cancelar','compras_ped_receber')");
  $q->execute([(int)($_SESSION['id'] ?? 0),$empresaPed]); $permissoesPed=$q->fetchAll(PDO::FETCH_COLUMN);
 } catch (Throwable $e) { echo 'Não foi possível verificar as permissões.'; return; }
}
$podeCancelarPed=$adminPed || in_array('compras_ped_cancelar',$permissoesPed,true);
$podeReceberPed=$adminPed || in_array('compras_ped_receber',$permissoesPed,true);

if (empty($_SESSION['csrf_compras_ped'])) $_SESSION['csrf_compras_ped']=bin2hex(random_bytes(32));
$msgPed=''; $erroPed=false;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['cancelar_pedido'])) {
 try {
  if (!$podeCancelarPed || !hash_equals($_SESSION['csrf_compras_ped'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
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
// Quantidades em milésimos inteiros para evitar arredondamentos na validação.
$milesPed=static function($v){$v=str_replace(',','.',trim((string)$v)); if (!preg_match('/^[0-9]{1,12}(?:\.[0-9]{1,3})?$/D',$v)) throw new RuntimeException('Quantidade inválida.'); $a=explode('.',$v); return (int)$a[0]*1000+(int)str_pad($a[1] ?? '',3,'0');};
$decimalPed=static function($v){return intdiv($v,1000).'.'.str_pad((string)($v%1000),3,'0',STR_PAD_LEFT);};
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['receber_pedido']) && !isset($_POST['cancelar_pedido'])) {
 try {
  if (!$podeReceberPed || !hash_equals($_SESSION['csrf_compras_ped'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $pid=filter_var($_POST['pedido_id'] ?? null,FILTER_VALIDATE_INT); $uid=(int)($_SESSION['id'] ?? 0);
  $quantidades=$_POST['quantidades'] ?? null;
  $doc=is_string($_POST['documento'] ?? null)?trim($_POST['documento']):'';
  $obs=is_string($_POST['observacao'] ?? null)?trim($_POST['observacao']):'';
  if (!$pid || $pid<1 || !$uid || !is_array($quantidades) || count($quantidades)>100 || strlen($doc)>100 || strlen($obs)>4000) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT id FROM compras_pedidos WHERE id=? AND empresa=? AND status IN ('Emitido','Parcial') FOR UPDATE");
  $q->execute([$pid,$empresaPed]); if (!$q->fetchColumn()) throw new RuntimeException('Pedido indisponível.');
  $q=$pdo->prepare("SELECT i.id,i.quantidade,i.unidade,COALESCE((SELECT SUM(ri.quantidade) FROM compras_recebimentos_itens ri JOIN compras_recebimentos rr ON rr.id=ri.recebimento WHERE ri.pedido_item=i.id AND rr.pedido=i.pedido AND rr.empresa=?),0) recebido FROM compras_pedidos_itens i WHERE i.pedido=?");
  $q->execute([$empresaPed,$pid]); $linhas=$q->fetchAll(PDO::FETCH_ASSOC);
  $validos=[]; $novos=[]; $completo=true;
  foreach ($linhas as $i) {
   $iid=$i['id']; $validos[$iid]=true;
   $saldo=$milesPed($i['quantidade'])-$milesPed($i['recebido']);
   $raw=$quantidades[$iid] ?? ''; if (!is_string($raw)) throw new RuntimeException('Quantidade inválida.');
   $n=trim($raw)===''?0:$milesPed($raw);
   if ($n>$saldo || $saldo<0 || (strtoupper(trim($i['unidade']))==='UN' && $n%1000!==0)) throw new RuntimeException('Quantidade excedente ou unidade inválida.');
   if ($n>0) $novos[$iid]=$decimalPed($n);
   if ($saldo>$n) $completo=false;
  }
  foreach ($quantidades as $iid=>$v) if (!isset($validos[$iid])) throw new RuntimeException('Item inválido.');
  if (!$novos) throw new RuntimeException('Informe uma quantidade positiva.');
  $q=$pdo->prepare("INSERT INTO compras_recebimentos (pedido,empresa,recebido_por,documento,observacao) VALUES (?,?,?,?,?)");
  $q->execute([$pid,$empresaPed,$uid,$doc===''?null:$doc,$obs===''?null:$obs]); $rid=$pdo->lastInsertId();
  $q=$pdo->prepare("INSERT INTO compras_recebimentos_itens (recebimento,pedido_item,quantidade) VALUES (?,?,?)");
  // Recebimento, saldo e auditoria na mesma transação.
  $insItem=$q;
  $dados=$pdo->prepare("SELECT i.produto,i.valor_unitario FROM compras_pedidos_itens i WHERE i.id=? AND i.pedido=?");
  $lock=$pdo->prepare("SELECT estoque,valor_compra,tem_estoque FROM produtos WHERE id=? AND empresa=? FOR UPDATE");
  $update=$pdo->prepare("UPDATE produtos SET valor_compra=(COALESCE(estoque,0)*COALESCE(valor_compra,0)+CAST(? AS DECIMAL(15,3))*CAST(? AS DECIMAL(15,4)))/(COALESCE(estoque,0)+CAST(? AS DECIMAL(15,3))), estoque=COALESCE(estoque,0)+CAST(? AS DECIMAL(15,3)) WHERE id=? AND empresa=? AND tem_estoque='Sim'");
  $audit=$pdo->prepare("INSERT INTO compras_recebimentos_estoque (recebimento_item,empresa,produto,quantidade,estoque_anterior,estoque_posterior,custo_anterior,custo_posterior) VALUES (?,?,?,?,?,?,?,?)");
  $ordem=[];
  foreach ($novos as $iid=>$n) {
   $dados->execute([$iid,$pid]); $item=$dados->fetch(PDO::FETCH_ASSOC);
   if (!$item) throw new RuntimeException('Item inválido.');
   $ordem[]=['iid'=>$iid,'n'=>$n,'produto'=>$item['produto'],'valor'=>$item['valor_unitario']];
  }
  usort($ordem,static function($a,$b){return (int)$a['produto']<=>(int)$b['produto'];});
  foreach ($ordem as $item) {
   $n=$item['n']; $produto=$item['produto'];
   $lock->execute([$produto,$empresaPed]); $antes=$lock->fetch(PDO::FETCH_ASSOC);
   if (!$antes || $antes['tem_estoque']!=='Sim' || (float)$antes['estoque']<0 || (float)$antes['valor_compra']<0) throw new RuntimeException('Produto sem controle de estoque ou saldo inválido.');
   $insItem->execute([$rid,$item['iid'],$n]); $ri=$pdo->lastInsertId();
   $update->execute([$n,$item['valor'],$n,$n,$produto,$empresaPed]);
   if ($update->rowCount()!==1) throw new RuntimeException('Falha na atualização de estoque.');
   $lock->execute([$produto,$empresaPed]); $depois=$lock->fetch(PDO::FETCH_ASSOC);
   if (!$depois || abs((float)$depois['estoque']-((float)$antes['estoque']+(float)$n))>0.0000001) throw new RuntimeException('Precisão de estoque incompatível.');
   $audit->execute([$ri,$empresaPed,$produto,$n,$antes['estoque']??0,$depois['estoque'],$antes['valor_compra']??0,$depois['valor_compra']??0]);
  }
  // Rateio acumulado: diferença entre total proporcional antes e depois da entrega.
  $venc=is_string($_POST['vencimento_recebimento'] ?? null)?$_POST['vencimento_recebimento']:'';
  $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$venc);
  if (!$dt || $dt->format('Y-m-d')!==$venc) throw new RuntimeException('Informe o vencimento.');
  $q=$pdo->prepare("SELECT p.fornecedor, t.bruto, ROUND(t.bruto+p.frete-p.desconto,2) total FROM compras_pedidos p JOIN (SELECT pedido,SUM(quantidade*valor_unitario) bruto FROM compras_pedidos_itens WHERE pedido=? GROUP BY pedido) t ON t.pedido=p.id JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=p.empresa WHERE p.id=? AND p.empresa=?");
  $q->execute([$pid,$pid,$empresaPed]); $fin=$q->fetch(PDO::FETCH_ASSOC);
  if (!$fin || (float)$fin['total']<0 || ((float)$fin['bruto']<=0 && (float)$fin['total']>0)) throw new RuntimeException('Valor comercial inválido.');
  $q=$pdo->prepare("SELECT COALESCE(SUM(ri.quantidade*i.valor_unitario),0) acumulado,COALESCE(SUM(CASE WHEN rr.id=? THEN ri.quantidade*i.valor_unitario ELSE 0 END),0) atual FROM compras_recebimentos rr JOIN compras_recebimentos_itens ri ON ri.recebimento=rr.id JOIN compras_pedidos_itens i ON i.id=ri.pedido_item AND i.pedido=rr.pedido WHERE rr.pedido=? AND rr.empresa=?");
  $q->execute([$rid,$pid,$empresaPed]); $s=$q->fetch(PDO::FETCH_ASSOC);
  $q=$pdo->prepare("SELECT CASE WHEN CAST(? AS DECIMAL(30,7))=0 THEN 0 ELSE ROUND(CAST(? AS DECIMAL(30,7))*CAST(? AS DECIMAL(30,2))/NULLIF(CAST(? AS DECIMAL(30,7)),0),2)-ROUND((CAST(? AS DECIMAL(30,7))-CAST(? AS DECIMAL(30,7)))*CAST(? AS DECIMAL(30,2))/NULLIF(CAST(? AS DECIMAL(30,7)),0),2) END");
  $q->execute([$fin['bruto'],$s['acumulado'],$fin['total'],$fin['bruto'],$s['acumulado'],$s['atual'],$fin['total'],$fin['bruto']]); $valorFin=$q->fetchColumn();
  if ($valorFin===false || (float)$valorFin<0) throw new RuntimeException('Rateio inválido.');
  $pagarId=null;
  if ((float)$valorFin>0) {
   $descricao='Pedido de compra #'.$pid.' - Recebimento #'.$rid;
   $q=$pdo->prepare("INSERT INTO pagar (descricao,fornecedor,funcionario,valor,vencimento,data_lanc,forma_pgto,frequencia,obs,arquivo,foto,subtotal,usuario_lanc,pago,referencia,caixa,hora,empresa) VALUES (?,?,0,?,?,CURDATE(),0,0,?,'sem-foto.png','sem-foto.png',?,?,'Não','Conta',0,CURTIME(),?)");
   $q->execute([$descricao,$fin['fornecedor'],$valorFin,$venc,'Origem: recebimento de pedido de compra.',$valorFin,$uid,$empresaPed]); $pagarId=(int)$pdo->lastInsertId();
   require_once __DIR__.'/../includes/auditoria_financeira.php';
   registrarAuditoriaFinanceira($pdo,$empresaPed,'pagar',$pagarId,'CRIAR',$uid,null,['descricao'=>$descricao,'valor'=>$valorFin,'subtotal'=>$valorFin,'vencimento'=>$venc,'pago'=>'Não','forma_pgto'=>0,'frequencia'=>0]);
  }
  $q=$pdo->prepare("INSERT INTO compras_recebimentos_financeiro (recebimento,empresa,pagar_id,valor) VALUES (?,?,?,?)");
  $q->execute([$rid,$empresaPed,$pagarId,$valorFin]);
  $q=$pdo->prepare("UPDATE compras_pedidos SET status=? WHERE id=? AND empresa=?"); $q->execute([$completo?'Recebido':'Parcial',$pid,$empresaPed]);
  $pdo->commit(); $_SESSION['csrf_compras_ped']=bin2hex(random_bytes(32)); $msgPed='Recebimento #'.$rid.' registrado. Estoque atualizado e financeiro registrado.';
 } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $erroPed=true; $msgPed='Não foi possível registrar o recebimento. Confira as quantidades, unidades e saldo pendente.'; }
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
  $q=$pdo->prepare("SELECT i.*,pr.nome,COALESCE((SELECT SUM(ri.quantidade) FROM compras_recebimentos_itens ri JOIN compras_recebimentos rr ON rr.id=ri.recebimento WHERE ri.pedido_item=i.id AND rr.pedido=p.id AND rr.empresa=p.empresa),0) recebido FROM compras_pedidos_itens i JOIN compras_pedidos p ON p.id=i.pedido LEFT JOIN produtos pr ON pr.id=i.produto AND pr.empresa=p.empresa WHERE p.empresa=? AND p.id IN ($marks) ORDER BY i.id");
  $q->execute(array_merge([$empresaPed],$ids)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $i) $itensPed[$i['pedido']][]=$i;
 }
} catch (Throwable $e) { echo '<div class="alert alert-warning">Não foi possível consultar os pedidos de compra.</div>'; return; }
$historicoPed=[]; $historicoItensPed=[]; $erroHistoricoPed=false;
try {
 if ($pedidos) {
  $q=$pdo->prepare("SELECT r.*,u.nome responsavel_nome,f.recebimento vinculo_fin,f.valor valor_fin,f.pagar_id,pg.id conta_existente,pg.pago,pg.vencimento FROM compras_recebimentos r JOIN compras_pedidos p ON p.id=r.pedido AND p.empresa=r.empresa LEFT JOIN usuarios u ON u.id=r.recebido_por AND u.empresa=r.empresa LEFT JOIN compras_recebimentos_financeiro f ON f.recebimento=r.id AND f.empresa=r.empresa LEFT JOIN pagar pg ON pg.id=f.pagar_id AND pg.empresa=r.empresa WHERE r.empresa=? AND r.pedido IN ($marks) ORDER BY r.recebido_em DESC,r.id DESC");
  $q->execute(array_merge([$empresaPed],$ids)); foreach($q->fetchAll(PDO::FETCH_ASSOC) as $h) $historicoPed[$h['pedido']][]=$h;
  $q=$pdo->prepare("SELECT ri.recebimento,ri.quantidade,i.produto,i.unidade,i.valor_unitario,pr.nome,e.recebimento_item integrado,e.estoque_anterior,e.estoque_posterior FROM compras_recebimentos_itens ri JOIN compras_recebimentos r ON r.id=ri.recebimento JOIN compras_pedidos p ON p.id=r.pedido AND p.empresa=r.empresa JOIN compras_pedidos_itens i ON i.id=ri.pedido_item AND i.pedido=p.id LEFT JOIN produtos pr ON pr.id=i.produto AND pr.empresa=p.empresa LEFT JOIN compras_recebimentos_estoque e ON e.recebimento_item=ri.id AND e.empresa=p.empresa AND e.produto=i.produto WHERE p.empresa=? AND p.id IN ($marks) ORDER BY ri.id");
  $q->execute(array_merge([$empresaPed],$ids)); foreach($q->fetchAll(PDO::FETCH_ASSOC) as $h) $historicoItensPed[$h['recebimento']][]=$h;
 }
} catch(Throwable $e) { $erroHistoricoPed=true; }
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
<?php if ($podeCancelarPed && $p['status']==='Emitido') { ?><details class="mb-3"><summary class="btn btn-outline-danger btn-sm"><i class="fa-solid fa-ban me-1"></i>Cancelar pedido</summary><form method="post" action="index.php?pagina=compras_pedidos" class="border rounded p-3 mt-2" onsubmit="return confirm('Confirma o cancelamento definitivo deste pedido?')"><input type="hidden" name="cancelar_pedido" value="1"><input type="hidden" name="pedido_id" value="<?= $id ?>"><input type="hidden" name="csrf" value="<?= $escPed($_SESSION['csrf_compras_ped']) ?>"><label class="form-label">Justificativa obrigatória</label><textarea name="motivo_cancelamento" class="form-control mb-2" required maxlength="1000"></textarea><button class="btn btn-danger">Confirmar cancelamento</button></form></details><?php } ?>
<?php if ($podeReceberPed && in_array($p['status'],['Emitido','Parcial'],true)) { ?><details class="mb-3"><summary class="btn btn-outline-primary btn-sm"><i class="fa-solid fa-box-open me-1"></i>Registrar recebimento</summary><form method="post" action="index.php?pagina=compras_pedidos" class="border rounded p-3 mt-2" onsubmit="return confirm('Confirmar quantidades recebidas?')"><input type="hidden" name="receber_pedido" value="1"><input type="hidden" name="pedido_id" value="<?= $id ?>"><input type="hidden" name="csrf" value="<?= $escPed($_SESSION['csrf_compras_ped']) ?>"><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Produto</th><th>Pedido</th><th>Recebido</th><th>Pendente</th><th>Receber agora</th></tr></thead><tbody><?php foreach ($itensPed[$id] ?? [] as $i) { $saldo=$milesPed($i['quantidade'])-$milesPed($i['recebido']); ?><tr><td><?= $escPed($i['nome'] ?? ('Produto #'.$i['produto'])) ?></td><td><?= $escPed($i['quantidade'].' '.$i['unidade']) ?></td><td><?= $escPed($i['recebido']) ?></td><td><?= $escPed($decimalPed(max(0,$saldo))) ?></td><td><?php if ($saldo>0) { ?><input class="form-control" type="number" min="0" max="<?= $escPed($decimalPed($saldo)) ?>" step="<?= strtoupper(trim($i['unidade']))==='UN'?'1':'0.001' ?>" name="quantidades[<?= (int)$i['id'] ?>]" placeholder="0"><?php } else { ?>Completo<?php } ?></td></tr><?php } ?></tbody></table></div><label class="form-label">Vencimento da conta a pagar</label><input type="date" class="form-control mb-2" name="vencimento_recebimento" required><label class="form-label">Nota fiscal / documento</label><input class="form-control mb-2" name="documento" maxlength="100"><label class="form-label">Observação</label><textarea class="form-control mb-2" name="observacao" maxlength="1000"></textarea><div class="alert alert-info">A confirmação atualiza o estoque e gera uma conta a pagar proporcional à entrega, sem baixa automática.</div><button class="btn btn-primary">Confirmar recebimento</button></form></details><?php } ?>
<details class="border rounded p-3 mb-3"><summary class="fw-bold"><i class="fa-solid fa-clock-rotate-left me-2"></i>Histórico de recebimentos (<?= $erroHistoricoPed?'—':count($historicoPed[$id] ?? []) ?>)</summary>
<?php if ($erroHistoricoPed) { ?><div class="alert alert-warning mt-2">Não foi possível consultar o histórico.</div><?php } else { ?>
<?php foreach ($historicoPed[$id] ?? [] as $h) { ?><div class="border rounded p-3 mt-3">
<h6>Recebimento #<?= (int)$h['id'] ?> — <?= $escPed($h['recebido_em']) ?></h6>
<div>Responsável: <?= $escPed($h['responsavel_nome'] ?? ('Usuário #'.$h['recebido_por'])) ?></div>
<div>Documento: <?= $escPed($h['documento'] ?: 'Não informado') ?></div><div>Observação: <?= $escPed($h['observacao'] ?: '—') ?></div>
<div class="table-responsive mt-2"><table class="table table-sm"><thead><tr><th>Produto</th><th>Recebido</th><th>Valor unitário</th><th>Estoque</th></tr></thead><tbody>
<?php foreach ($historicoItensPed[$h['id']] ?? [] as $hi) { ?><tr><td><?= $escPed($hi['nome'] ?? ('Produto #'.$hi['produto'])) ?></td><td><?= $escPed($hi['quantidade'].' '.$hi['unidade']) ?></td><td>R$ <?= number_format((float)$hi['valor_unitario'],4,',','.') ?></td><td><?= $hi['integrado']!==null?$escPed($hi['estoque_anterior'].' → '.$hi['estoque_posterior']):'Sem registro de integração' ?></td></tr><?php } ?>
</tbody></table></div>
<div><strong>Financeiro:</strong> <?php if ($h['vinculo_fin']===null) { ?>Sem registro de integração<?php } elseif ($h['pagar_id']===null) { ?><?= $brlPed($h['valor_fin']) ?> — sem conta gerada<?php } elseif ($h['conta_existente']===null) { ?>Conta #<?= (int)$h['pagar_id'] ?> não localizada — verificar<?php } else { ?>Conta #<?= (int)$h['pagar_id'] ?> | <?= $brlPed($h['valor_fin']) ?> | <?= $h['pago']==='Sim'?'Pago':'Não pago' ?> | Vencimento: <?= $escPed($h['vencimento']) ?><?php } ?></div>
</div><?php } if (empty($historicoPed[$id])) { ?><p class="text-muted mt-2 mb-0">Nenhum recebimento registrado.</p><?php } } ?></details>
<h6>Itens do pedido</h6><table class="table table-sm"><thead><tr><th>Produto</th><th>Quantidade</th><th>Recebido</th><th>Pendente</th><th>Valor unitário</th><th>Total</th></tr></thead><tbody>
<?php foreach ($itensPed[$id] ?? [] as $i) { ?><tr><td><?= $escPed($i['nome'] ?? ('Produto #'.$i['produto'])) ?></td><td><?= $escPed($i['quantidade'].' '.$i['unidade']) ?></td><td><?= $escPed($i['recebido']) ?></td><td><?= $escPed($decimalPed(max(0,$milesPed($i['quantidade'])-$milesPed($i['recebido'])))) ?></td><td>R$ <?= number_format((float)$i['valor_unitario'],4,',','.') ?></td><td><?= $brlPed((float)$i['quantidade']*(float)$i['valor_unitario']) ?></td></tr><?php } ?>
</tbody></table><div>Subtotal: <?= $brlPed($p['subtotal']) ?> | Frete: <?= $brlPed($p['frete']) ?> | Desconto: <?= $brlPed($p['desconto']) ?></div><strong>Total: <?= $brlPed($total) ?></strong><div>Pagamento: <?= $escPed($p['condicao_pagamento'] ?: '—') ?> | Entrega: <?= $escPed($p['prazo_entrega_dias']===null?'—':$p['prazo_entrega_dias'].' dia(s)') ?></div></div></div></td></tr>
<?php } if (!$pedidos) { ?><tr><td colspan="7" class="text-center">Nenhum pedido encontrado.</td></tr><?php } ?></tbody></table></div>
<div class="d-flex justify-content-between align-items-center"><?php if ($paginaPed>1) { ?><a class="btn btn-outline-primary btn-sm" href="<?= $escPed($linkPed($paginaPed-1)) ?>">Anterior</a><?php } else { ?><span></span><?php } ?><span>Página <?= $paginaPed ?> de <?= $paginasPed ?></span><?php if ($paginaPed<$paginasPed) { ?><a class="btn btn-outline-primary btn-sm" href="<?= $escPed($linkPed($paginaPed+1)) ?>">Próxima</a><?php } else { ?><span></span><?php } ?></div>
</div></div>
