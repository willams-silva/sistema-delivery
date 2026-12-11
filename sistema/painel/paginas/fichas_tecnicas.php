<?php
@session_start();
require_once("verificar.php");
require_once("../conexao.php");
if (@$estoque == 'ocultar') { echo 'Acesso não autorizado.'; return; }
$empresaFicha=(int)($_SESSION['empresa_admin']??0);
if($empresaFicha<=0) $empresaFicha=(int)($_SESSION['empresa']??0);
if($empresaFicha<=0){echo 'Empresa não identificada.';return;}
$escFicha=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
if(empty($_SESSION['bc_ficha_token'])) $_SESSION['bc_ficha_token']=bin2hex(random_bytes(32));
$refFicha=(int)($_POST['produto_ficha']??$_GET['produto_ficha']??0);
$origemFicha=(string)($_POST['origem_ficha']??$_GET['origem_ficha']??'produto');
$consultasFicha=[
 'produto'=>"SELECT id,nome,valor_venda FROM produtos WHERE empresa=? ORDER BY nome",
 'adicional'=>"SELECT id,nome,valor AS valor_venda FROM adicionais WHERE empresa=? ORDER BY nome",
 'adicional_cat'=>"SELECT a.id,CONCAT(a.nome,' - ',c.nome,' (',a.tipo,')') AS nome,a.valor AS valor_venda FROM adicionais_cat a JOIN categorias c ON c.id=a.categoria AND c.empresa=a.empresa WHERE a.empresa=? ORDER BY a.nome,c.nome"
];
if(!isset($consultasFicha[$origemFicha])){$origemFicha='produto';$refFicha=0;}
try{
$lojaFicha=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
$lojaFicha->execute([$empresaFicha]);
$classificarFicha=(bool)$lojaFicha->fetchColumn() && $origemFicha==='produto';
$papeisFicha=['nao_classificado'=>'Não classificado','base'=>'Base','recheio'=>'Recheio'];
$q=$pdo->prepare($consultasFicha[$origemFicha]);$q->execute([$empresaFicha]);$prodFicha=$q->fetchAll(PDO::FETCH_ASSOC);
$selecionado=null;foreach($prodFicha as $p){if((int)$p['id']===$refFicha){$selecionado=$p;break;}}
if($selecionado && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['ficha_acao'])){
 if(!hash_equals($_SESSION['bc_ficha_token'],(string)($_POST['token_ficha']??''))) throw new RuntimeException('Sessão inválida.');
 $mid=(int)($_POST['materia_ficha']??0);
 if($_POST['ficha_acao']==='remover'){
 $q=$pdo->prepare("DELETE FROM producao_fichas_materias WHERE empresa=? AND origem=? AND referencia=? AND materia_prima=?");$q->execute([$empresaFicha,$origemFicha,$refFicha,$mid]);
 }elseif($_POST['ficha_acao']==='classificar' && $classificarFicha){
 $papel=(string)($_POST['papel_consumo']??'');
 if(!isset($papeisFicha[$papel])) throw new RuntimeException('Classificação inválida.');
 $q=$pdo->prepare("UPDATE producao_fichas_materias SET papel_consumo=? WHERE empresa=? AND origem=? AND referencia=? AND materia_prima=?");
 $q->execute([$papel,$empresaFicha,$origemFicha,$refFicha,$mid]);
 }elseif($_POST['ficha_acao']==='salvar'){
 $quant=str_replace(',','.',trim((string)($_POST['quant_ficha']??'')));
 if(!preg_match('/^\d{1,12}(\.\d{1,6})?$/D',$quant)||(float)$quant<=0) throw new RuntimeException('Quantidade inválida.');
 $q=$pdo->prepare("INSERT INTO producao_fichas_materias (empresa,origem,referencia,materia_prima,quantidade_base) SELECT empresa,?,?,id,? FROM producao_materias_primas WHERE empresa=? AND id=? AND ativo='Sim' ON DUPLICATE KEY UPDATE quantidade_base=VALUES(quantidade_base)");$validarMateria=$pdo->prepare("SELECT id FROM producao_materias_primas WHERE empresa=? AND id=? AND ativo='Sim'");
 $validarMateria->execute([$empresaFicha,$mid]);
 if(!$validarMateria->fetchColumn()) throw new RuntimeException('Insumo inválido ou inativo.');
 $q->execute([$origemFicha,$refFicha,$quant,$empresaFicha,$mid]);
 }
}
$q=$pdo->prepare("SELECT id,nome,unidade_base FROM producao_materias_primas WHERE empresa=? AND ativo='Sim' ORDER BY nome");$q->execute([$empresaFicha]);$materiasFicha=$q->fetchAll(PDO::FETCH_ASSOC);
$q=$pdo->prepare("SELECT f.materia_prima,f.quantidade_base,".($classificarFicha?"f.papel_consumo,":"")."m.nome,m.unidade_base,m.ativo,m.custo_compra,m.quantidade_base_por_compra FROM producao_fichas_materias f JOIN producao_materias_primas m ON m.empresa=f.empresa AND m.id=f.materia_prima WHERE f.empresa=? AND f.origem=? AND f.referencia=? ORDER BY m.nome");$q->execute([$empresaFicha,$origemFicha,$refFicha]);$itensFicha=$selecionado?$q->fetchAll(PDO::FETCH_ASSOC):[];
?>
<div class="card mb-3"><div class="card-body"><h4><i class="fa fa-clipboard-list me-2"></i>Fichas Técnicas</h4><p>Composição e custo dos insumos por unidade produzida.</p>
<form method="get" action="index.php" class="row g-2 mb-3"><input type="hidden" name="pagina" value="fichas_tecnicas"><div class="col-md-6"><label>Tipo de ficha</label><select name="origem_ficha" class="form-select"><?php foreach(['produto'=>'Produtos','adicional'=>'Adicionais gerais','adicional_cat'=>'Adicionais, proteínas e opcionais por categoria'] as $k=>$v): ?><option value="<?= $escFicha($k) ?>" <?= $origemFicha===$k?'selected':'' ?>><?= $escFicha($v) ?></option><?php endforeach; ?></select></div><div class="col-md-3 align-self-end"><button class="btn btn-primary">Carregar itens</button></div></form>
<form method="get" action="index.php" class="row g-2 mb-3"><input type="hidden" name="origem_ficha" value="<?= $escFicha($origemFicha) ?>"><input type="hidden" name="pagina" value="fichas_tecnicas"><div class="col-md-8"><label>Item</label><select class="form-select" name="produto_ficha" required><option value="">Selecione</option><?php foreach($prodFicha as $p): ?><option value="<?= (int)$p['id'] ?>" <?= (int)$p['id']===$refFicha?'selected':'' ?>><?= $escFicha($p['nome']) ?></option><?php endforeach; ?></select></div><div class="col-md-4 align-self-end"><button class="btn btn-primary">Abrir ficha</button></div></form>
<?php if($selecionado): ?>
<h5><?= $escFicha($selecionado['nome']) ?></h5>
<?php if (!$materiasFicha): ?><div class="alert alert-warning">Cadastre uma matéria-prima ativa antes de montar a ficha. <a href="index.php?pagina=insumos">Abrir Insumos</a></div><?php endif; ?>
<?php if (array_filter($itensFicha, static function($m){return $m['ativo']!=='Sim';})): ?><div class="alert alert-warning">Esta ficha contém insumos inativos. Revise antes de utilizar na produção.</div><?php endif; ?>
<p class="text-muted">Informe a quantidade de consumo de uma porção completa, na unidade indicada (g, ml ou un). Para tapiocas mistas, cadastre a massa no produto e as proteínas inclusas nas respectivas fichas de adicionais por categoria. Não duplique o mesmo consumo nas duas fichas.</p>
<form method="post" action="index.php?pagina=fichas_tecnicas" class="row g-2 mb-3"><input type="hidden" name="token_ficha" value="<?= $escFicha($_SESSION['bc_ficha_token']) ?>"><input type="hidden" name="origem_ficha" value="<?= $escFicha($origemFicha) ?>"><input type="hidden" name="produto_ficha" value="<?= $refFicha ?>"><div class="col-md-6"><label>Insumo</label><select name="materia_ficha" class="form-select" required><option value="">Selecione</option><?php foreach($materiasFicha as $m): ?><option value="<?= (int)$m['id'] ?>"><?= $escFicha($m['nome'].' ('.$m['unidade_base'].')') ?></option><?php endforeach; ?></select></div><div class="col-md-3"><label>Quantidade por porção</label><input type="number" step="0.000001" min="0.000001" name="quant_ficha" class="form-control" required></div><div class="col-md-3 align-self-end"><button name="ficha_acao" value="salvar" class="btn btn-primary">Adicionar / atualizar</button></div></form>
<div class="table-responsive"><table class="table table-bordered"><thead><tr><th>Insumo</th><th>Quantidade</th><th>Custo da porção</th><?php if($classificarFicha): ?><th>Classificação</th><?php endif; ?><th>Ações</th></tr></thead><tbody>
<?php $totalFicha=0;foreach($itensFicha as $m): $custo=(float)$m['quantidade_base']*(float)$m['custo_compra']/max(0.000001,(float)$m['quantidade_base_por_compra']);$totalFicha+=$custo; ?>
<tr><td><?= $escFicha($m['nome']) ?><?= $m['ativo']!=='Sim'?' (inativo)':'' ?></td><td><?= $escFicha($m['quantidade_base'].' '.$m['unidade_base']) ?></td><td>R$ <?= number_format($custo,2,',','.') ?></td><?php if($classificarFicha): ?><td><form method="post" action="index.php?pagina=fichas_tecnicas" class="d-flex gap-2"><input type="hidden" name="token_ficha" value="<?= $escFicha($_SESSION['bc_ficha_token']) ?>"><input type="hidden" name="origem_ficha" value="<?= $escFicha($origemFicha) ?>"><input type="hidden" name="produto_ficha" value="<?= $refFicha ?>"><input type="hidden" name="materia_ficha" value="<?= (int)$m['materia_prima'] ?>"><select name="papel_consumo" class="form-select form-select-sm" aria-label="Classificação do insumo"><?php foreach($papeisFicha as $k=>$v): ?><option value="<?= $escFicha($k) ?>" <?= $m['papel_consumo']===$k?'selected':'' ?>><?= $escFicha($v) ?></option><?php endforeach; ?></select><button class="btn btn-primary btn-sm" name="ficha_acao" value="classificar">Salvar</button></form></td><?php endif; ?><td><form method="post" action="index.php?pagina=fichas_tecnicas"><input type="hidden" name="token_ficha" value="<?= $escFicha($_SESSION['bc_ficha_token']) ?>"><input type="hidden" name="origem_ficha" value="<?= $escFicha($origemFicha) ?>"><input type="hidden" name="produto_ficha" value="<?= $refFicha ?>"><input type="hidden" name="materia_ficha" value="<?= (int)$m['materia_prima'] ?>"><button class="btn btn-danger-light btn-sm" name="ficha_acao" value="remover" title="Remover insumo"><i class="fa fa-trash"></i></button></form></td></tr>
<?php endforeach; if(!$itensFicha): ?><tr><td colspan="<?= $classificarFicha?5:4 ?>">Ficha sem insumos cadastrados.</td></tr><?php endif; ?></tbody></table></div>
<p><strong>Custo dos insumos cadastrados: R$ <?= number_format($totalFicha,2,',','.') ?></strong></p><p>Preço de venda: R$ <?= number_format((float)$selecionado['valor_venda'],2,',','.') ?></p><?php if($itensFicha): $precoFicha=(float)$selecionado['valor_venda']; ?><p>Resultado bruto sobre insumos: R$ <?= number_format($precoFicha-$totalFicha,2,',','.') ?><?php if($precoFicha>0): ?> | Margem sobre a venda: <?= number_format(($precoFicha-$totalFicha)/$precoFicha*100,2,',','.') ?>%<?php endif; ?></p><?php endif; ?><small>Estimativa baseada nos custos atuais dos insumos. Não inclui despesas indiretas nem movimenta estoque.</small>
<?php endif; ?></div></div>
<?php
}catch(RuntimeException $e){echo '<div class="alert alert-warning">Não foi possível processar a ficha. Confira os dados e tente novamente.</div>';}
catch(PDOException $e){error_log('Ficha técnica: '.$e->getMessage());echo '<div class="alert alert-warning">Não foi possível consultar a ficha técnica.</div>';}
?>
