<?php
@session_start();
require_once("verificar.php");
require_once("../conexao.php");

//verificar se ele tem a permissão de estar nessa página
if (@$estoque == 'ocultar') {
    echo "<script>window.location='../index.php'</script>";
    exit();
}

$pag = 'estoque';
//verificar se ele tem a permissão de estar nessa página
if (@$estoque == 'ocultar') {
    echo "<script>window.location='../index.php'</script>";
    exit();
}

?>
<?php
$bcEmpresa = (int)($_SESSION['empresa_admin'] ?? 0);
if ($bcEmpresa <= 0) $bcEmpresa = (int)($_SESSION['empresa'] ?? 0);
$bcEsc = static function($v){return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');};
?>
<div class="card mb-3"><div class="card-body">
<h4><i class="fa fa-boxes-stacked me-2"></i>Insumos de produção</h4>
<p>Produtos vinculados às fichas técnicas e respectivas conversões de unidade.</p>
<?php
if ($bcEmpresa > 0):
try {
    if (empty($_SESSION['bc_insumo_csrf'])) $_SESSION['bc_insumo_csrf']=bin2hex(random_bytes(32));
    if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bc_insumo_salvar'])) {
        $bcId=(int)($_POST['bc_produto'] ?? 0);
        $bcUn=(string)($_POST['bc_unidade'] ?? '');
        $bcF=str_replace(',','.',(string)($_POST['bc_fator'] ?? ''));
        if (!hash_equals($_SESSION['bc_insumo_csrf'],(string)($_POST['bc_token'] ?? '')) || !in_array($bcUn,['g','ml','un'],true) || !is_numeric($bcF) || (float)$bcF<0.000001 || (float)$bcF>999999999999) {
            echo '<div class="alert alert-warning">Confira os dados do insumo.</div>';
        } else {
            $bcCheck=$pdo->prepare("SELECT id FROM produtos WHERE empresa=? AND id=?");
            $bcCheck->execute([$bcEmpresa,$bcId]);
            if (!$bcCheck->fetchColumn()) echo '<div class="alert alert-warning">Produto inválido.</div>';
            else {
                $bcSave=$pdo->prepare("INSERT INTO producao_insumos (empresa,produto,unidade_base,quantidade_base_por_unidade) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE quantidade_base_por_unidade=IF(unidade_base=VALUES(unidade_base),VALUES(quantidade_base_por_unidade),quantidade_base_por_unidade)");
                $bcSave->execute([$bcEmpresa,$bcId,$bcUn,$bcF]);
                echo '<div class="alert alert-info">Vínculo processado. Confira a unidade e o fator na tabela. A unidade de consumo de um vínculo existente não é alterada.</div>';
            }
        }
    }
    $bcQ = $pdo->prepare("SELECT p.id,p.nome,p.valor_compra,p.estoque,i.unidade_base,i.quantidade_base_por_unidade FROM produtos p LEFT JOIN producao_insumos i ON i.empresa=p.empresa AND i.produto=p.id WHERE p.empresa=? ORDER BY p.nome");
    $bcQ->execute([$bcEmpresa]);
    $bcItens=$bcQ->fetchAll(PDO::FETCH_ASSOC);
?>
<?php
try {
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bc_materia_status'])) {
 if(hash_equals($_SESSION['bc_insumo_csrf'],(string)($_POST['bc_token']??''))){
 $q=$pdo->prepare("UPDATE producao_materias_primas SET ativo=IF(ativo='Sim','Não','Sim') WHERE empresa=? AND id=?");$q->execute([$bcEmpresa,(int)($_POST['mp_id']??0)]);
 }
}
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bc_materia_salvar'])) {
 $nome=trim((string)($_POST['mp_nome']??'')); $compra=trim((string)($_POST['mp_compra']??'')); $un=(string)($_POST['mp_un']??'');
 $nums=[]; foreach(['fator','custo','saldo','minimo'] as $k){$v=str_replace(',','.',trim((string)($_POST['mp_'.$k]??''))); $nums[$k]=preg_match('/^\d{1,12}(\.\d{1,6})?$/D',$v)?$v:null;}
 if (!hash_equals($_SESSION['bc_insumo_csrf'],(string)($_POST['bc_token']??'')) || $nome==='' || strlen($nome)>150 || $compra==='' || strlen($compra)>30 || !in_array($un,['g','ml','un'],true) || in_array(null,$nums,true) || (float)$nums['fator']<=0) {
 echo '<div class="alert alert-warning">Confira os campos do novo insumo.</div>';
 } else {
 $mpId=(int)($_POST['mp_id']??0);
 if($mpId>0){
 $q=$pdo->prepare("UPDATE producao_materias_primas SET nome=?,unidade_compra=?,quantidade_base_por_compra=?,custo_compra=?,estoque_minimo_base=? WHERE empresa=? AND id=? AND unidade_base=?");
 try{$q->execute([$nome,$compra,$nums['fator'],$nums['custo'],$nums['minimo'],$bcEmpresa,$mpId,$un]);echo '<div class="alert alert-info">Confira os dados atualizados na listagem.</div>';}catch(PDOException $e){if($e->getCode()==='23000') echo '<div class="alert alert-warning">Nome já cadastrado.</div>';else throw $e;}
 }else{
 $q=$pdo->prepare("INSERT INTO producao_materias_primas (empresa,nome,unidade_compra,unidade_base,quantidade_base_por_compra,custo_compra,estoque_base,estoque_minimo_base) VALUES (?,?,?,?,?,?,?,?)");
 try {$q->execute([$bcEmpresa,$nome,$compra,$un,$nums['fator'],$nums['custo'],$nums['saldo'],$nums['minimo']]); echo '<div class="alert alert-success">Insumo cadastrado.</div>';} catch(PDOException $e){if($e->getCode()==='23000') echo '<div class="alert alert-warning">Já existe um insumo com esse nome.</div>'; else throw $e;}
 }
 }
}
$q=$pdo->prepare("SELECT * FROM producao_materias_primas WHERE empresa=? ORDER BY nome");$q->execute([$bcEmpresa]);$materias=$q->fetchAll(PDO::FETCH_ASSOC);
?>
<details class="mb-3"><summary class="btn btn-primary"><i class="fa fa-plus me-2"></i>Novo Insumo</summary>
<form method="post" action="index.php?pagina=insumos" class="row g-3 mt-2">
<input type="hidden" name="bc_token" value="<?= $bcEsc($_SESSION['bc_insumo_csrf']) ?>">
<div class="col-md-6"><label>Nome</label><input class="form-control" name="mp_nome" maxlength="150" required></div>
<div class="col-md-3"><label>Unidade de compra (kg, pacote, litro)</label><input class="form-control" name="mp_compra" maxlength="30" required></div>
<div class="col-md-3"><label>Unidade de consumo</label><select class="form-select" name="mp_un"><option value="g">Grama</option><option value="ml">Mililitro</option><option value="un">Unidade</option></select></div>
<?php foreach(['fator'=>'Quantidade de consumo por compra','custo'=>'Custo da compra (R$)','saldo'=>'Estoque inicial na unidade de consumo','minimo'=>'Estoque mínimo na unidade de consumo'] as $k=>$label): ?>
<div class="col-md-3"><label><?= $bcEsc($label) ?></label><input class="form-control" name="mp_<?= $k ?>" type="number" step="0.000001" min="<?= $k==='fator'?'0.000001':'0' ?>" value="<?= $k==='fator'?'1000':'0' ?>" required></div>
<?php endforeach; ?>
<div class="col-12"><small>Exemplo: 1 kg = 1000 g; estoque de 2 kg = 2000 g.</small></div>
<div class="col-12"><button class="btn btn-primary" name="bc_materia_salvar" value="1">Salvar insumo</button></div>
</form></details>
<h5>Matérias-primas cadastradas</h5>
<div class="table-responsive mb-4"><table class="table table-bordered"><thead><tr><th>Nome</th><th>Compra</th><th>Custo de aquisição</th><th>Custo unitário</th><th>Estoque</th><th>Mínimo</th><th>Ativo</th><th>Ações</th></tr></thead><tbody>
<?php foreach($materias as $mp): ?><tr><td><?= $bcEsc($mp['nome']) ?></td><td><?= $bcEsc($mp['unidade_compra']) ?> (<?= $bcEsc($mp['quantidade_base_por_compra']) ?> <?= $bcEsc($mp['unidade_base']) ?>)</td><td>R$ <?= number_format((float)$mp['custo_compra'],2,',','.') ?></td><td>R$ <?= number_format((float)$mp['custo_compra']/max(0.000001,(float)$mp['quantidade_base_por_compra']),6,',','.') ?></td><td><?= $bcEsc($mp['estoque_base']) ?> <?= $bcEsc($mp['unidade_base']) ?></td><td><?= $bcEsc($mp['estoque_minimo_base']) ?></td><td><?= $bcEsc($mp['ativo']) ?></td><td><details><summary class="btn btn-info-light btn-sm"><i class="fa fa-edit"></i> Editar</summary><form method="post" action="index.php?pagina=insumos"><input type="hidden" name="bc_token" value="<?= $bcEsc($_SESSION['bc_insumo_csrf']) ?>"><input type="hidden" name="mp_id" value="<?= (int)$mp['id'] ?>"><input type="hidden" name="mp_un" value="<?= $bcEsc($mp['unidade_base']) ?>"><input type="hidden" name="mp_saldo" value="0"><?php foreach(['nome'=>'Nome','compra'=>'Unidade de compra','fator'=>'Quantidade por compra','custo'=>'Custo','minimo'=>'Estoque mínimo'] as $k=>$label): $field=['nome'=>'nome','compra'=>'unidade_compra','fator'=>'quantidade_base_por_compra','custo'=>'custo_compra','minimo'=>'estoque_minimo_base'][$k]; ?><label><?= $bcEsc($label) ?></label><input class="form-control" name="mp_<?= $k ?>" value="<?= $bcEsc($mp[$field]) ?>" required><?php endforeach; ?><button class="btn btn-primary btn-sm" name="bc_materia_salvar" value="1">Salvar</button></form></details><form method="post" action="index.php?pagina=insumos"><input type="hidden" name="bc_token" value="<?= $bcEsc($_SESSION['bc_insumo_csrf']) ?>"><input type="hidden" name="mp_id" value="<?= (int)$mp['id'] ?>"><button class="btn btn-sm btn-outline-secondary" name="bc_materia_status" value="1"><?= $mp['ativo']==='Sim'?'Desativar':'Ativar' ?></button></form></td></tr><?php endforeach; ?>
<?php if(!$materias): ?><tr><td colspan="8">Nenhuma matéria-prima cadastrada.</td></tr><?php endif; ?>
</tbody></table></div>
<?php } catch(PDOException $e){error_log('Materias primas: '.$e->getMessage());echo '<div class="alert alert-warning">Não foi possível acessar o cadastro de matérias-primas.</div>';} ?>
<h5>Vínculos com produtos existentes</h5>
<details class="mb-3"><summary class="btn btn-primary"><i class="fa fa-plus me-2"></i>Vincular ou editar insumo</summary>
<form method="post" action="index.php?pagina=insumos" class="row g-3 mt-2">
<input type="hidden" name="bc_token" value="<?= $bcEsc($_SESSION['bc_insumo_csrf']) ?>">
<div class="col-md-5"><label>Produto existente</label><select class="form-select" name="bc_produto" required><option value="">Selecione</option><?php foreach($bcItens as $bcItem): ?><option value="<?= (int)$bcItem['id'] ?>"><?= $bcEsc($bcItem['nome']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label>Unidade de consumo</label><select name="bc_unidade" class="form-select" required><option value="g">Grama (g)</option><option value="ml">Mililitro (ml)</option><option value="un">Unidade (un)</option></select></div>
<div class="col-md-4"><label>Quantidade por unidade de estoque</label><input class="form-control" type="number" name="bc_fator" min="0.000001" step="0.000001" required placeholder="1000"></div>
<div class="col-12"><small>Exemplo: 1 kg = 1000 g. O custo vem do cadastro do produto. Vincule apenas matérias-primas já configuradas para não serem vendidas.</small></div>
<div class="col-12"><button class="btn btn-primary" name="bc_insumo_salvar" value="1">Salvar vínculo</button></div>
</form></details>
<?php if (!array_filter($bcItens, static function($item){return !empty($item['unidade_base']);})): ?>
<p class="text-muted">Nenhum insumo vinculado. Utilize o botão acima.</p>
<?php endif; ?>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Insumo</th><th>Unidade de consumo</th><th>Quantidade por unidade de estoque</th><th>Custo de aquisição</th><th>Custo por unidade de consumo</th></tr></thead><tbody>
<?php foreach($bcItens as $bcItem): if (!$bcItem['unidade_base']) continue; ?>
<tr><td><?= $bcEsc($bcItem['nome']) ?></td><td><?= $bcEsc($bcItem['unidade_base']) ?></td><td><?= $bcEsc($bcItem['quantidade_base_por_unidade']) ?></td><td>R$ <?= number_format((float)$bcItem['valor_compra'],2,',','.') ?></td><td>R$ <?= number_format((float)$bcItem['valor_compra']/max(0.000001,(float)$bcItem['quantidade_base_por_unidade']),6,',','.') ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php
} catch (PDOException $bcError) { error_log('Insumos: '.$bcError->getMessage()); echo '<div class="alert alert-warning">Não foi possível consultar os insumos de produção.</div>'; }
else: echo '<div class="alert alert-warning">Empresa não identificada. Selecione a empresa novamente.</div>';
endif;
?>
</div></div>
