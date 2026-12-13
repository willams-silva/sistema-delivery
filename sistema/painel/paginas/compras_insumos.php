<?php
if (($_SESSION['nivel']??'')!=='Administrador' || ($compras??'ocultar')==='ocultar'){echo 'Acesso restrito ao administrador.';return;}
$empMP=(int)($_SESSION['empresa_admin']??0);$uidMP=(int)($_SESSION['id']??0);
if(!$empMP||!$uidMP||$empMP!==(int)($_SESSION['empresa']??0)){echo 'Selecione o estabelecimento.';return;}
if (empty($_SESSION['aut_token_SaL1P'])) { echo 'Sessão inválida.'; return; }
$authMP=$pdo->prepare("SELECT 1 FROM usuarios WHERE id=? AND empresa=? AND ativo='Sim' AND nivel='Administrador'");
$authMP->execute([$uidMP,$empMP]);
if (!$authMP->fetchColumn()) { echo 'Operador não autorizado.'; return; }
$escMP=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
if(empty($_SESSION['mp_receber_token']))$_SESSION['mp_receber_token']=bin2hex(random_bytes(32));
$msgMP='';$errMP=false;
try{
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['mp_receber'])){
try{
$key=(string)($_POST['token_mp']??'');
if(!hash_equals($_SESSION['mp_receber_token'],$key))throw new RuntimeException('Operação inválida ou já processada.');
$id=(int)($_POST['materia']??0);$forn=(int)($_POST['fornecedor']??0);
$n=str_replace(',','.',trim((string)($_POST['quantidade']??'')));$v=str_replace(',','.',trim((string)($_POST['valor']??'')));
$doc=trim((string)($_POST['documento']??''));
if(!preg_match('/^\d{1,9}(\.\d{1,6})?$/D',$n)||!preg_match('/^\d{1,9}(\.\d{1,2})?$/D',$v)||(float)$n<=0||(float)$v<=0||strlen($doc)>100)throw new RuntimeException('Confira quantidade, valor e documento.');
$venc=(string)($_POST['vencimento_mp']??'');
$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$venc);
if(!$dt||$dt->format('Y-m-d')!==$venc)throw new RuntimeException('Vencimento inválido.');
$pdo->beginTransaction();
$q=$pdo->prepare("SELECT id FROM fornecedores WHERE id=? AND empresa=?");$q->execute([$forn,$empMP]);if(!$q->fetchColumn())throw new RuntimeException('Fornecedor inválido.');
$q=$pdo->prepare("SELECT * FROM producao_materias_primas WHERE id=? AND empresa=? AND ativo='Sim' FOR UPDATE");$q->execute([$id,$empMP]);$m=$q->fetch(PDO::FETCH_ASSOC);
if(!$m||(float)$m['quantidade_base_por_compra']<=0||(float)$m['estoque_base']<0||(float)$m['custo_compra']<0)throw new RuntimeException('Insumo ou saldo inválido.');
$q=$pdo->prepare("SELECT ROUND(CAST(? AS DECIMAL(18,6))*CAST(? AS DECIMAL(18,6)),6)");$q->execute([$n,$m['quantidade_base_por_compra']]);$base=$q->fetchColumn();
if((float)$base<=0||(float)$base>=1e12)throw new RuntimeException('Quantidade convertida inválida.');
$q=$pdo->prepare("UPDATE producao_materias_primas SET custo_compra=ROUND((estoque_base*custo_compra+CAST(? AS DECIMAL(18,2))*quantidade_base_por_compra)/(estoque_base+CAST(? AS DECIMAL(18,6))),6), estoque_base=estoque_base+CAST(? AS DECIMAL(18,6)) WHERE id=? AND empresa=?");
$q->execute([$v,$base,$base,$id,$empMP]);
$q=$pdo->prepare("SELECT estoque_base,custo_compra FROM producao_materias_primas WHERE id=? AND empresa=?");$q->execute([$id,$empMP]);$d=$q->fetch(PDO::FETCH_ASSOC);
$q=$pdo->prepare("INSERT INTO producao_recebimentos_insumos (empresa,materia_prima,fornecedor,usuario,chave_operacao,quantidade_compra,fator_conversao,quantidade_base,valor_total,estoque_anterior,estoque_posterior,custo_anterior,custo_posterior,documento) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
$q->execute([$empMP,$id,$forn,$uidMP,$key,$n,$m['quantidade_base_por_compra'],$base,$v,$m['estoque_base'],$d['estoque_base'],$m['custo_compra'],$d['custo_compra'],$doc]);
$ridMP=(int)$pdo->lastInsertId();
$descMP='Compra de insumo #'.$ridMP;
$q=$pdo->prepare("INSERT INTO pagar (descricao,fornecedor,funcionario,valor,vencimento,data_lanc,forma_pgto,frequencia,obs,arquivo,foto,subtotal,usuario_lanc,pago,referencia,caixa,hora,empresa) VALUES (?,?,0,?,?,CURDATE(),0,0,?,'sem-foto.png','sem-foto.png',?,?,'Não','Conta',0,CURTIME(),?)");
$q->execute([$descMP,$forn,$v,$venc,'Origem: recebimento de insumo #'.$ridMP,$v,$uidMP,$empMP]);
$pagarMP=(int)$pdo->lastInsertId();
require_once __DIR__.'/../includes/auditoria_financeira.php';
registrarAuditoriaFinanceira($pdo,$empMP,'pagar',$pagarMP,'CRIAR',$uidMP,null,['descricao'=>$descMP,'valor'=>$v,'subtotal'=>$v,'vencimento'=>$venc,'pago'=>'Não','forma_pgto'=>0,'frequencia'=>0]);
$q=$pdo->prepare("UPDATE producao_recebimentos_insumos SET pagar_id=? WHERE id=? AND empresa=? AND pagar_id IS NULL");
$q->execute([$pagarMP,$ridMP,$empMP]);if($q->rowCount()!==1)throw new RuntimeException('Falha no vínculo financeiro.');
$pdo->commit();$_SESSION['mp_receber_token']=bin2hex(random_bytes(32));$msgMP='Recebimento registrado. Estoque, custo médio e conta a pagar atualizados.';
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log('Recebimento insumo: '.$e->getMessage());$msgMP='Não foi possível registrar o recebimento. Confira os dados e se a operação já foi realizada.';$errMP=true;}
}
$q=$pdo->prepare("SELECT id,nome,unidade_compra,unidade_base,quantidade_base_por_compra FROM producao_materias_primas WHERE empresa=? AND ativo='Sim' ORDER BY nome");$q->execute([$empMP]);$ms=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare("SELECT id,nome FROM fornecedores WHERE empresa=? ORDER BY nome");$q->execute([$empMP]);$fs=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare("SELECT r.*,m.nome,m.unidade_base,f.nome fornecedor_nome,pg.id conta_existente,pg.pago,pg.vencimento FROM producao_recebimentos_insumos r JOIN producao_materias_primas m ON m.id=r.materia_prima AND m.empresa=r.empresa LEFT JOIN fornecedores f ON f.id=r.fornecedor AND f.empresa=r.empresa LEFT JOIN pagar pg ON pg.id=r.pagar_id AND pg.empresa=r.empresa WHERE r.empresa=? ORDER BY r.id DESC LIMIT 50");$q->execute([$empMP]);$hs=$q->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="card"><div class="card-body"><h4><i class="fa fa-box-open me-2"></i>Compras de Insumos</h4><p>Recebimento direto de matérias-primas. Cada recebimento gera uma conta a pagar pendente.</p>
<?php if($msgMP): ?><div class="alert alert-<?= $errMP?'danger':'success' ?>"><?= $escMP($msgMP) ?></div><?php endif; ?>
<form method="post" action="index.php?pagina=compras_insumos" class="row g-3" onsubmit="return confirm('Confirmar entrada de insumo no estoque?')">
<input type="hidden" name="token_mp" value="<?= $escMP($_SESSION['mp_receber_token']) ?>">
<div class="col-md-6"><label>Insumo</label><select class="form-select" name="materia" required><option value="">Selecione</option><?php foreach($ms as $m): ?><option value="<?= (int)$m['id'] ?>"><?= $escMP($m['nome'].' — '.$m['unidade_compra'].' ('.$m['quantidade_base_por_compra'].' '.$m['unidade_base'].')') ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label>Fornecedor</label><select class="form-select" name="fornecedor" required><option value="">Selecione</option><?php foreach($fs as $f): ?><option value="<?= (int)$f['id'] ?>"><?= $escMP($f['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label>Quantidade na unidade de compra</label><input type="number" name="quantidade" class="form-control" min="0.000001" step="0.000001" required></div>
<div class="col-md-4"><label>Valor total (R$)</label><input type="number" name="valor" class="form-control" min="0.01" step="0.01" required></div>
<div class="col-md-4"><label>Documento / nota fiscal</label><input name="documento" class="form-control" maxlength="100"></div>
<div class="col-md-4"><label>Vencimento da conta a pagar</label><input type="date" name="vencimento_mp" class="form-control" value="<?= date('Y-m-d') ?>" required></div><div class="col-12"><button class="btn btn-primary" name="mp_receber" value="1" style="background:#914a29;border-color:#914a29;color:white">Registrar recebimento</button></div></form>
<hr><h5>Últimos 50 recebimentos</h5><div class="table-responsive"><table class="table"><thead><tr><th>Data</th><th>Insumo</th><th>Fornecedor</th><th>Entrada</th><th>Valor</th><th>Saldo anterior / posterior</th><th>Financeiro</th></tr></thead><tbody><?php foreach($hs as $h): ?><tr><td><?= $escMP($h['criado_em']) ?></td><td><?= $escMP($h['nome']) ?></td><td><?= $escMP($h['fornecedor_nome']) ?></td><td><?= $escMP($h['quantidade_base'].' '.$h['unidade_base']) ?></td><td>R$ <?= number_format((float)$h['valor_total'],2,',','.') ?></td><td><?= $escMP($h['estoque_anterior'].' → '.$h['estoque_posterior']) ?></td><td><?php if($h['pagar_id']===null): ?>Sem lançamento<?php elseif($h['conta_existente']===null): ?>Conta não localizada<?php else: ?>#<?= (int)$h['pagar_id'] ?> — <?= $h['pago']==='Sim'?'Pago':'Pendente' ?> — <?= $escMP($h['vencimento']) ?><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div></div>
<?php }catch(Throwable $e){error_log('Compras insumos: '.$e->getMessage());echo '<div class="alert alert-warning">Não foi possível carregar compras de insumos.</div>';} ?>
