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
