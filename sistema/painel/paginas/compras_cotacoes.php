<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaCot = (int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaCot || $empresaCot !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escCot = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$adminCot = ($_SESSION['nivel'] ?? '') === 'Administrador';
$permissoesCot=[];
if (!$adminCot) {
 try {
  $q=$pdo->prepare("SELECT DISTINCT a.chave FROM usuarios_permissoes up JOIN acessos a ON a.id=up.permissao JOIN usuarios u ON u.id=up.usuario WHERE up.usuario=? AND u.empresa=? AND a.chave IN ('compras_cot_fornecedores','compras_cot_propostas','compras_cot_decidir','compras_ped_emitir')");
  $q->execute([(int)($_SESSION['id'] ?? 0),$empresaCot]); $permissoesCot=$q->fetchAll(PDO::FETCH_COLUMN);
 } catch (Throwable $e) { echo 'Não foi possível verificar as permissões.'; return; }
}
$podeVincularCot=$adminCot || in_array('compras_cot_fornecedores',$permissoesCot,true);
$podePropostaCot=$adminCot || in_array('compras_cot_propostas',$permissoesCot,true);
$podeDecidirCot=$adminCot || in_array('compras_cot_decidir',$permissoesCot,true);
$podeEmitirPed=$adminCot || in_array('compras_ped_emitir',$permissoesCot,true);

if (empty($_SESSION['csrf_compras_cot'])) $_SESSION['csrf_compras_cot']=bin2hex(random_bytes(32));
$msgCot=''; $erroCot=false;
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['vincular_fornecedores'])) {
 try {
  if (!$podeVincularCot || !hash_equals($_SESSION['csrf_compras_cot'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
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
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['salvar_proposta']) && !isset($_POST['vincular_fornecedores'])) {
 try {
  if (!$podePropostaCot || !hash_equals($_SESSION['csrf_compras_cot'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $pid=filter_var($_POST['proposta_id'] ?? null,FILTER_VALIDATE_INT);
  $precos=$_POST['preco'] ?? [];
  if (!$pid || !is_array($precos)) throw new RuntimeException('Dados inválidos.');
  $decimal=static function($v,$casas) {
   if (!is_scalar($v)) throw new RuntimeException('Valor inválido.');
   $v=str_replace(',','.',trim((string)$v));
   if (!preg_match('/^[0-9]{1,10}(?:\\.[0-9]{1,'.$casas.'})?$/D',$v)) throw new RuntimeException('Valor inválido.');
   return $v;
  };
  $frete=$decimal($_POST['frete'] ?? '0',2); $desconto=$decimal($_POST['desconto'] ?? '0',2);
  $prazo=filter_var($_POST['prazo'] ?? '',FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>3650]]);
  $validade=(string)($_POST['validade'] ?? '');
  $condicao=trim((string)($_POST['condicao'] ?? '')); $obs=trim((string)($_POST['obs'] ?? ''));
  if ($prazo===false || strlen($condicao)>255 || strlen($obs)>4000 || ($validade!=='' && (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/D',$validade) || !checkdate((int)substr($validade,5,2),(int)substr($validade,8,2),(int)substr($validade,0,4))))) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT c.solicitacao FROM compras_cotacoes_propostas p JOIN compras_cotacoes c ON c.id=p.cotacao JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=c.empresa WHERE p.id=? AND c.empresa=? AND c.status='Aberta' AND s.status='Aprovada' AND p.status IN ('Pendente','Recebida') FOR UPDATE");
  $q->execute([$pid,$empresaCot]); $sid=$q->fetchColumn();
  if (!$sid) throw new RuntimeException('Proposta indisponível.');
  $q=$pdo->prepare("SELECT id,quantidade FROM compras_solicitacoes_itens WHERE solicitacao=?");
  $q->execute([$sid]); $itens=$q->fetchAll(PDO::FETCH_ASSOC);
  if (!$itens || count($itens)!==count($precos)) throw new RuntimeException('Itens inválidos.');
  $ins=$pdo->prepare("INSERT INTO compras_cotacoes_itens (proposta,solicitacao_item,valor_unitario) VALUES (?,?,?) ON DUPLICATE KEY UPDATE valor_unitario=VALUES(valor_unitario)");
  foreach ($itens as $item) { $valor=$decimal($precos[$item['id']] ?? '',4); $ins->execute([$pid,$item['id'],$valor]); }
  $q=$pdo->prepare("SELECT ROUND(SUM(i.valor_unitario*s.quantidade),2)+CAST(? AS DECIMAL(15,2))-CAST(? AS DECIMAL(15,2)) FROM compras_cotacoes_itens i JOIN compras_solicitacoes_itens s ON s.id=i.solicitacao_item WHERE i.proposta=? AND s.solicitacao=?");
  $q->execute([$frete,$desconto,$pid,$sid]); if ((float)$q->fetchColumn()<0) throw new RuntimeException('Desconto superior ao total.');
  $q=$pdo->prepare("UPDATE compras_cotacoes_propostas SET frete=?,desconto=?,prazo_entrega_dias=?,condicao_pagamento=?,validade=?,observacao=?,status='Recebida',recebido_em=NOW() WHERE id=?");
  $q->execute([$frete,$desconto,$prazo,$condicao,$validade?:null,$obs,$pid]);
  $pdo->commit(); $_SESSION['csrf_compras_cot']=bin2hex(random_bytes(32)); $msgCot='Proposta salva com sucesso.';
 } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $erroCot=true; $msgCot='Não foi possível salvar a proposta. Confira os valores, prazo e itens.'; }
}
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['selecionar_proposta']) && !isset($_POST['vincular_fornecedores']) && !isset($_POST['salvar_proposta'])) {
 try {
  if (!$podeDecidirCot || !hash_equals($_SESSION['csrf_compras_cot'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $pid=filter_var($_POST['proposta_id'] ?? null,FILTER_VALIDATE_INT);
  $cid=filter_var($_POST['cotacao_id'] ?? null,FILTER_VALIDATE_INT);
  $uid=(int)($_SESSION['id'] ?? 0);
  $motivo=trim((string)($_POST['motivo_decisao'] ?? ''));
  if (!$pid || !$cid || !$uid || $motivo==='' || strlen($motivo)>1000) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT c.solicitacao FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.id=? AND c.empresa=? AND c.status='Aberta' AND s.status='Aprovada' FOR UPDATE");
  $q->execute([$cid,$empresaCot]); $sid=$q->fetchColumn();
  if (!$sid) throw new RuntimeException('Cotação indisponível.');
  $q=$pdo->prepare("SELECT p.id FROM compras_cotacoes_propostas p JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=? WHERE p.id=? AND p.cotacao=? AND p.status='Recebida' AND (p.validade IS NULL OR p.validade>=?) FOR UPDATE");
  $q->execute([$empresaCot,$pid,$cid,date('Y-m-d')]);
  if (!$q->fetchColumn()) throw new RuntimeException('Proposta indisponível.');
  $q=$pdo->prepare("SELECT COUNT(*) total,COUNT(i.id) preenchidos FROM compras_solicitacoes_itens s LEFT JOIN compras_cotacoes_itens i ON i.solicitacao_item=s.id AND i.proposta=? WHERE s.solicitacao=?");
  $q->execute([$pid,$sid]); $cont=$q->fetch(PDO::FETCH_ASSOC);
  if (!(int)$cont['total'] || (int)$cont['total']!==(int)$cont['preenchidos']) throw new RuntimeException('Proposta incompleta.');
  $q=$pdo->prepare("UPDATE compras_cotacoes_propostas SET status=CASE WHEN id=? THEN 'Selecionada' ELSE 'Descartada' END WHERE cotacao=?");
  $q->execute([$pid,$cid]);
  $q=$pdo->prepare("UPDATE compras_cotacoes SET status='Encerrada',decidido_por=?,decidido_em=NOW(),motivo_decisao=? WHERE id=? AND empresa=? AND status='Aberta'");
  $q->execute([$uid,$motivo,$cid,$empresaCot]);
  if ($q->rowCount()!==1) throw new RuntimeException('Cotação indisponível.');
  $pdo->commit(); $_SESSION['csrf_compras_cot']=bin2hex(random_bytes(32)); $msgCot='Fornecedor selecionado e cotação encerrada.';
 } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $erroCot=true; $msgCot='Não foi possível encerrar a cotação. Confira a proposta, a justificativa e a migração de decisão.'; }
}
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['gerar_pedido']) && !isset($_POST['vincular_fornecedores']) && !isset($_POST['salvar_proposta']) && !isset($_POST['selecionar_proposta'])) {
 try {
  if (!$podeEmitirPed || !hash_equals($_SESSION['csrf_compras_cot'],(string)($_POST['csrf'] ?? ''))) throw new RuntimeException('Acesso inválido.');
  $cid=filter_var($_POST['cotacao_id'] ?? null,FILTER_VALIDATE_INT);
  $uid=(int)($_SESSION['id'] ?? 0);
  if (!$cid || $cid<1 || !$uid) throw new RuntimeException('Dados inválidos.');
  $pdo->beginTransaction();
  $q=$pdo->prepare("SELECT c.solicitacao FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.id=? AND c.empresa=? AND c.status='Encerrada' AND s.status='Aprovada' FOR UPDATE");
  $q->execute([$cid,$empresaCot]); $sid=$q->fetchColumn();
  if (!$sid) throw new RuntimeException('Cotação indisponível.');
  $q=$pdo->prepare("SELECT id FROM compras_pedidos WHERE cotacao=? AND empresa=?");
  $q->execute([$cid,$empresaCot]);
  if ($q->fetchColumn()) throw new RuntimeException('Pedido já emitido.');
  $q=$pdo->prepare("SELECT p.* FROM compras_cotacoes_propostas p JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=? WHERE p.cotacao=? AND p.status='Selecionada' FOR UPDATE");
  $q->execute([$empresaCot,$cid]); $vencedoras=$q->fetchAll(PDO::FETCH_ASSOC);
  if (count($vencedoras)!==1) throw new RuntimeException('Proposta vencedora inválida.');
  $p=$vencedoras[0];
  $q=$pdo->prepare("SELECT s.produto,s.quantidade,s.unidade,i.valor_unitario,pr.id produto_valido FROM compras_solicitacoes_itens s LEFT JOIN compras_cotacoes_itens i ON i.solicitacao_item=s.id AND i.proposta=? LEFT JOIN produtos pr ON pr.id=s.produto AND pr.empresa=? WHERE s.solicitacao=?");
  $q->execute([$p['id'],$empresaCot,$sid]); $itens=$q->fetchAll(PDO::FETCH_ASSOC);
  if (!$itens) throw new RuntimeException('Pedido sem itens.');
  foreach ($itens as $i) { if ($i['valor_unitario']===null || !$i['produto_valido'] || (float)$i['quantidade']<=0 || (float)$i['valor_unitario']<0) throw new RuntimeException('Item inválido.'); }
  $q=$pdo->prepare("INSERT INTO compras_pedidos (empresa,cotacao,proposta,fornecedor,criado_por,frete,desconto,condicao_pagamento,prazo_entrega_dias) VALUES (?,?,?,?,?,?,?,?,?)");
  $q->execute([$empresaCot,$cid,$p['id'],$p['fornecedor'],$uid,$p['frete'],$p['desconto'],$p['condicao_pagamento'],$p['prazo_entrega_dias']]);
  $pedido=$pdo->lastInsertId();
  $q=$pdo->prepare("INSERT INTO compras_pedidos_itens (pedido,produto,quantidade,unidade,valor_unitario) VALUES (?,?,?,?,?)");
  foreach ($itens as $i) $q->execute([$pedido,$i['produto'],$i['quantidade'],$i['unidade'],$i['valor_unitario']]);
  $pdo->commit(); $_SESSION['csrf_compras_cot']=bin2hex(random_bytes(32)); $msgCot='Pedido de compra #'.$pedido.' emitido com sucesso.';
 } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); $erroCot=true; $msgCot='Não foi possível gerar o pedido. Confira a cotação, os itens e se já existe um pedido emitido.'; }
}
$totaisCot = ['Aberta'=>0,'Encerrada'=>0,'Cancelada'=>0];
try {
 $q=$pdo->prepare("SELECT c.status,COUNT(*) total FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.empresa=? GROUP BY c.status");
 $q->execute([$empresaCot]);
 foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $totaisCot[$r['status']]=(int)$r['total'];
 $q=$pdo->prepare("SELECT c.*,(SELECT COUNT(*) FROM compras_cotacoes_propostas p WHERE p.cotacao=c.id) fornecedores FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.empresa=? ORDER BY c.id DESC LIMIT 100");
 $q->execute([$empresaCot]); $cotacoes=$q->fetchAll(PDO::FETCH_ASSOC);
 $fornecedoresCot=[]; $propostasCot=[];
 if ($podeVincularCot) { $q=$pdo->prepare('SELECT id,nome FROM fornecedores WHERE empresa=? ORDER BY nome'); $q->execute([$empresaCot]); $fornecedoresCot=$q->fetchAll(PDO::FETCH_ASSOC); }
 if ($cotacoes) { $idsCot=array_column($cotacoes,'id'); $marks=implode(',',array_fill(0,count($idsCot),'?')); $q=$pdo->prepare("SELECT p.*,f.nome FROM compras_cotacoes_propostas p JOIN compras_cotacoes c ON c.id=p.cotacao LEFT JOIN fornecedores f ON f.id=p.fornecedor AND f.empresa=c.empresa WHERE c.empresa=? AND c.id IN ($marks) ORDER BY f.nome,p.id"); $q->execute(array_merge([$empresaCot],$idsCot)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $p) $propostasCot[$p['cotacao']][]=$p; }
 $itensCot=[]; $precosCot=[]; $pedidosCot=[];
 if ($cotacoes) {
  $q=$pdo->prepare("SELECT id,cotacao,status FROM compras_pedidos WHERE empresa=? AND cotacao IN ($marks)");
  $q->execute(array_merge([$empresaCot],$idsCot)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $ped) $pedidosCot[$ped['cotacao']]=$ped;
  $q=$pdo->prepare("SELECT c.id cotacao,i.id,i.produto,i.quantidade,i.unidade,pr.nome FROM compras_cotacoes c JOIN compras_solicitacoes_itens i ON i.solicitacao=c.solicitacao LEFT JOIN produtos pr ON pr.id=i.produto AND pr.empresa=c.empresa WHERE c.empresa=? AND c.id IN ($marks) ORDER BY i.id");
  $q->execute(array_merge([$empresaCot],$idsCot)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $i) $itensCot[$i['cotacao']][]=$i;
  $q=$pdo->prepare("SELECT i.proposta,i.solicitacao_item,i.valor_unitario FROM compras_cotacoes_itens i JOIN compras_cotacoes_propostas p ON p.id=i.proposta JOIN compras_cotacoes c ON c.id=p.cotacao JOIN compras_solicitacoes_itens s ON s.id=i.solicitacao_item AND s.solicitacao=c.solicitacao WHERE c.empresa=? AND c.id IN ($marks)");
  $q->execute(array_merge([$empresaCot],$idsCot)); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $i) $precosCot[$i['proposta']][$i['solicitacao_item']]=$i['valor_unitario'];
 }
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
<?php if ($c['status']==='Encerrada' && !empty($c['decidido_em'])) { ?><div class="alert alert-success"><strong>Cotação encerrada</strong><div>Responsável #<?= (int)$c['decidido_por'] ?> — <?= $escCot($c['decidido_em']) ?></div><div>Justificativa: <?= $escCot($c['motivo_decisao']) ?></div></div><?php } ?>
<?php if ($c['status']==='Encerrada') { $pedidoExistente=$pedidosCot[$c['id']] ?? null; ?>
<div class="border rounded p-3 mb-3"><h6>Pedido de compra</h6>
<?php if ($pedidoExistente) { ?><strong>Pedido #<?= $escCot($pedidoExistente['id']) ?></strong> — <?= $escCot($pedidoExistente['status']) ?>
<?php } elseif ($podeEmitirPed) { ?><form method="post" action="index.php?pagina=compras_cotacoes" onsubmit="return confirm('Emitir pedido de compra para o fornecedor selecionado?')">
<input type="hidden" name="gerar_pedido" value="1"><input type="hidden" name="cotacao_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="csrf" value="<?= $escCot($_SESSION['csrf_compras_cot']) ?>"><button class="btn btn-primary"><i class="fa-solid fa-file-invoice me-1"></i>Gerar Pedido de Compra</button></form><?php } else { ?><span class="text-muted">Aguardando emissão do pedido.</span><?php } ?></div><?php } ?>
<h6>Fornecedores vinculados</h6>
<?php $vinculados=$propostasCot[$c['id']] ?? []; $idsVinculados=array_map('intval',array_column($vinculados,'fornecedor')); ?>
<?php
$listaComparar=$itensCot[$c['id']] ?? [];
$comparar=[];
$hojeCot=date('Y-m-d');
foreach ($vinculados as $prop) {
 if (!in_array($prop['status'],['Recebida','Selecionada','Descartada'],true) || $prop['nome']===null || !$listaComparar) continue;
 $val=$precosCot[$prop['id']] ?? [];
 $sub=0; $completa=true;
 foreach ($listaComparar as $item) {
  if (!isset($val[$item['id']])) { $completa=false; break; }
  $sub+=(float)$item['quantidade']*(float)$val[$item['id']];
 }
 if (!$completa) continue;
 $prop['subtotal']=round($sub,2);
 $prop['total_centavos']=(int)round(($prop['subtotal']+(float)$prop['frete']-(float)$prop['desconto'])*100);
 $prop['vencida']=!empty($prop['validade']) && $prop['validade']<$hojeCot;
 $comparar[]=$prop;
}
usort($comparar,static function($a,$b){ return ((int)$a['vencida'] <=> (int)$b['vencida']) ?: ($a['total_centavos'] <=> $b['total_centavos']); });
$validas=array_values(array_filter($comparar,static function($p){return !$p['vencida'];}));
$menor=$validas ? $validas[0]['total_centavos'] : null;
$maior=$validas ? $validas[count($validas)-1]['total_centavos'] : null;
$brlCot=static function($v){return 'R$ '.number_format($v,2,',','.');};
?>
<div class="border rounded p-3 my-3">
<h6><i class="fa-solid fa-scale-balanced me-2"></i>Comparativo de propostas</h6>
<?php if (!$comparar) { ?><p class="text-muted mb-0">Aguardando propostas completas para comparação.</p><?php } else { ?>
<div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Fornecedor</th><th>Subtotal</th><th>Frete</th><th>Desconto</th><th>Total</th><th>Entrega</th><th>Pagamento</th><th>Validade</th></tr></thead><tbody>
<?php foreach ($comparar as $prop) { $melhor=!$prop['vencida'] && $prop['total_centavos']===$menor; ?>
<tr><td><?= $escCot($prop['nome']) ?> <?php if ($prop['status']==='Selecionada') { ?><span class="badge bg-success">Selecionada</span><?php } ?><?php if ($melhor) { ?><span class="badge bg-success">Menor custo</span><?php } ?><?php if ($prop['vencida']) { ?><span class="badge bg-warning text-dark">Vencida</span><?php } ?></td><td><?= $brlCot($prop['subtotal']) ?></td><td><?= $brlCot((float)$prop['frete']) ?></td><td><?= $brlCot((float)$prop['desconto']) ?></td><td><strong><?= $brlCot($prop['total_centavos']/100) ?></strong></td><td><?= $prop['prazo_entrega_dias']===null?'—':((int)$prop['prazo_entrega_dias'].' dia(s)') ?></td><td><?= $escCot($prop['condicao_pagamento'] ?: '—') ?></td><td><?= $escCot($prop['validade'] ?: 'Não informada') ?></td></tr>
<?php } ?></tbody></table></div>
<?php if (count($validas)>=2) { ?><p class="mb-1"><strong>Economia potencial frente à proposta válida mais cara:</strong> <?= $brlCot(($maior-$menor)/100) ?><?php if ($maior>0) { ?> (<?= number_format(100*($maior-$menor)/$maior,2,',','.') ?>%)<?php } ?></p><?php } ?>
<?php if ($podeDecidirCot && $c['status']==='Aberta' && $validas) { ?>
<form method="post" action="index.php?pagina=compras_cotacoes" class="border rounded p-3 my-3" onsubmit="return confirm('Confirma a escolha e o encerramento da cotação?')">
<input type="hidden" name="selecionar_proposta" value="1"><input type="hidden" name="cotacao_id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="csrf" value="<?= $escCot($_SESSION['csrf_compras_cot']) ?>">
<label class="form-label">Fornecedor vencedor</label><select name="proposta_id" class="form-select mb-2" required><option value="">Selecione</option><?php foreach ($validas as $prop) { if ($prop['status']!=='Recebida') continue; ?><option value="<?= (int)$prop['id'] ?>"><?= $escCot($prop['nome']) ?> — <?= $brlCot($prop['total_centavos']/100) ?></option><?php } ?></select>
<label class="form-label">Justificativa da escolha</label><textarea name="motivo_decisao" class="form-control mb-2" required maxlength="1000"></textarea><button class="btn btn-success">Selecionar fornecedor e encerrar cotação</button></form><?php } ?>
<?php if (!$validas) { ?><p class="text-warning">Nenhuma proposta dentro da validade.</p><?php } ?>
<details><summary>Comparar preços unitários por produto</summary><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Produto</th><th>Quantidade</th><?php foreach ($comparar as $prop) { ?><th><?= $escCot($prop['nome']) ?></th><?php } ?></tr></thead><tbody>
<?php foreach ($listaComparar as $item) { ?><tr><td><?= $escCot($item['nome'] ?? ('Produto #'.$item['produto'])) ?></td><td><?= $escCot($item['quantidade'].' '.$item['unidade']) ?></td><?php foreach ($comparar as $prop) { ?><td>R$ <?= number_format((float)$precosCot[$prop['id']][$item['id']],4,',','.') ?></td><?php } ?></tr><?php } ?>
</tbody></table></div></details>
<?php } ?>
</div>
<?php foreach ($vinculados as $p) { ?><div class="d-flex justify-content-between border-bottom py-2"><span><?= $escCot($p['nome'] ?? ('Fornecedor #'.$p['fornecedor'].' indisponível')) ?></span><span><?= $escCot($p['status']) ?></span></div>
<?php $lista=$itensCot[$c['id']] ?? []; $valores=$precosCot[$p['id']] ?? []; $subtotal=0; foreach ($lista as $i) $subtotal+=(float)$i['quantidade']*(float)($valores[$i['id']] ?? 0); ?>
<?php if ($p['status']!=='Pendente') { ?><p>Total: R$ <?= number_format(round($subtotal,2)+(float)$p['frete']-(float)$p['desconto'],2,',','.') ?></p><?php } ?>
<?php if ($podePropostaCot && $c['status']==='Aberta' && $p['nome']!==null && in_array($p['status'],['Pendente','Recebida'],true) && $lista) { ?>
<details class="mb-3"><summary class="btn btn-outline-primary btn-sm">Registrar / editar proposta</summary>
<form class="border rounded p-3 mt-2" method="post" action="index.php?pagina=compras_cotacoes">
<input type="hidden" name="salvar_proposta" value="1"><input type="hidden" name="proposta_id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="csrf" value="<?= $escCot($_SESSION['csrf_compras_cot']) ?>">
<?php foreach ($lista as $i) { ?><label class="form-label"><?= $escCot($i['nome'] ?? ('Produto #'.$i['produto'])) ?> — <?= $escCot($i['quantidade'].' '.$i['unidade']) ?> (R$ unitário)</label><input class="form-control mb-2" type="number" min="0" max="9999999999.9999" step="0.0001" required name="preco[<?= (int)$i['id'] ?>]" value="<?= $escCot($valores[$i['id']] ?? '') ?>"><?php } ?>
<div class="row g-2">
<?php foreach (['frete'=>'Frete (R$)','desconto'=>'Desconto (R$)'] as $k=>$label) { ?><div class="col-md-6"><label><?= $label ?></label><input class="form-control" type="number" min="0" step="0.01" required name="<?= $k ?>" value="<?= $escCot($p[$k]) ?>"></div><?php } ?>
<div class="col-md-6"><label>Prazo de entrega (dias)</label><input class="form-control" type="number" min="0" max="3650" required name="prazo" value="<?= $escCot($p['prazo_entrega_dias'] ?? '') ?>"></div>
<div class="col-md-6"><label>Validade</label><input class="form-control" type="date" name="validade" value="<?= $escCot($p['validade']) ?>"></div>
<div class="col-12"><label>Condição de pagamento</label><input class="form-control" name="condicao" maxlength="255" value="<?= $escCot($p['condicao_pagamento']) ?>"></div>
<div class="col-12"><label>Observação</label><textarea class="form-control" name="obs" maxlength="4000"><?= $escCot($p['observacao']) ?></textarea></div>
</div><button class="btn btn-primary mt-3">Salvar proposta</button></form></details><?php } ?>
<?php } ?>
<?php if (!$vinculados) { ?><p>Nenhum fornecedor vinculado.</p><?php } ?>
<?php if ($podeVincularCot && $c['status']==='Aberta') { ?>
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
