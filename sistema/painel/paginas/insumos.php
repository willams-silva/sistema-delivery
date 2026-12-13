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
$bcEmpresa = (int)($_SESSION['empresa'] ?? 0);
$bcOperador = (int)($_SESSION['id'] ?? 0);
if ($bcEmpresa <= 0 || $bcOperador <= 0 || empty($_SESSION['aut_token_SaL1P'])) { echo 'Sessão inválida.'; return; }
$bcAuth=$pdo->prepare("SELECT nivel FROM usuarios WHERE id=? AND empresa=? AND ativo='Sim'");
$bcAuth->execute([$bcOperador,$bcEmpresa]);
$bcNivel=$bcAuth->fetchColumn();
if ($bcNivel===false) { echo 'Operador não autorizado.'; return; }
if ($bcNivel!=='Administrador') {
 $bcAuth=$pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id=up.permissao WHERE up.usuario=? AND a.empresa=? AND a.chave='estoque' LIMIT 1");
 $bcAuth->execute([$bcOperador,$bcEmpresa]);
 if (!$bcAuth->fetchColumn()) { echo 'Sem permissão.'; return; }
}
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
<style>
#mp-list.mp-cards table,#mp-list.mp-cards tbody{display:block}
#mp-list.mp-cards thead{display:none}
#mp-list.mp-cards tbody{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,250px),1fr));gap:14px}
#mp-list.mp-cards tr[data-mp]{display:flex;flex-direction:column;border:1px solid #d9cbbd;border-radius:12px;padding:16px;background:var(--bs-body-bg,#fff)}
#mp-list.mp-cards tr[data-mp] td{display:block;border:0;padding:5px 0;background:transparent}
#mp-list.mp-cards tr[data-mp] td:first-child{font-weight:700;text-align:center;font-size:16px}
#mp-list.mp-cards tr[data-mp] td:nth-child(n+2):nth-child(-n+7)::before{content:attr(data-label) ': ';font-weight:600}
#mp-list tr[hidden]{display:none!important}
#mp-list.mp-cards td:last-child{border-top:1px solid #ded4ca;margin-top:8px}
#mp-list td:last-child form{margin-top:6px}
#mp-cards,#mp-table{background:#fffaf5!important;color:#4e2d20!important;border:1px solid #cbb8a6!important;border-radius:8px;box-shadow:none!important}
#mp-cards.active,#mp-table.active,#mp-cards.active:hover,#mp-table.active:hover{background:#914a29!important;color:#fff!important;border-color:#914a29!important}
#mp-cards:not(.active):hover,#mp-table:not(.active):hover{background:#f1e4d7!important;color:#4e2d20!important}
#mp-cards i,#mp-table i{color:inherit!important}
</style>
<div class="mp-controls d-flex flex-wrap align-items-center gap-2 mb-3">
<span>Visualização:</span><button type="button" id="mp-cards" class="btn btn-outline-secondary active" aria-pressed="true"><i class="fa fa-th-large"></i> Cartões</button><button type="button" id="mp-table" class="btn btn-outline-secondary" aria-pressed="false"><i class="fa fa-list"></i> Tabela</button>
<label class="ms-2">Exibir <select id="mp-size" class="form-select d-inline-block w-auto"><option>10</option><option>25</option><option>50</option></select></label>
<input id="mp-search" class="form-control ms-auto" style="max-width:260px" placeholder="Buscar insumo..." aria-label="Buscar insumo">
</div>

<div id="mp-list" class="table-responsive mb-4 mp-cards"><table class="table table-bordered"><thead><tr><th>Nome</th><th>Compra</th><th>Custo de aquisição</th><th>Custo unitário</th><th>Estoque</th><th>Mínimo</th><th>Ativo</th><th>Ações</th></tr></thead><tbody>
<?php foreach($materias as $mp): ?><tr data-mp><td><?= $bcEsc($mp['nome']) ?></td><td><?= $bcEsc($mp['unidade_compra']) ?> (<?= $bcEsc($mp['quantidade_base_por_compra']) ?> <?= $bcEsc($mp['unidade_base']) ?>)</td><td>R$ <?= number_format((float)$mp['custo_compra'],2,',','.') ?></td><td>R$ <?= number_format((float)$mp['custo_compra']/max(0.000001,(float)$mp['quantidade_base_por_compra']),6,',','.') ?></td><td><?= $bcEsc($mp['estoque_base']) ?> <?= $bcEsc($mp['unidade_base']) ?></td><td><?= $bcEsc($mp['estoque_minimo_base']) ?></td><td><?= $bcEsc($mp['ativo']) ?></td><td><details><summary class="btn btn-info-light btn-sm"><i class="fa fa-edit"></i> Editar</summary><form method="post" action="index.php?pagina=insumos"><input type="hidden" name="bc_token" value="<?= $bcEsc($_SESSION['bc_insumo_csrf']) ?>"><input type="hidden" name="mp_id" value="<?= (int)$mp['id'] ?>"><input type="hidden" name="mp_un" value="<?= $bcEsc($mp['unidade_base']) ?>"><input type="hidden" name="mp_saldo" value="0"><?php foreach(['nome'=>'Nome','compra'=>'Unidade de compra','fator'=>'Quantidade por compra','custo'=>'Custo','minimo'=>'Estoque mínimo'] as $k=>$label): $field=['nome'=>'nome','compra'=>'unidade_compra','fator'=>'quantidade_base_por_compra','custo'=>'custo_compra','minimo'=>'estoque_minimo_base'][$k]; ?><label><?= $bcEsc($label) ?></label><input class="form-control" name="mp_<?= $k ?>" value="<?= $bcEsc($mp[$field]) ?>" required><?php endforeach; ?><button class="btn btn-primary btn-sm" name="bc_materia_salvar" value="1">Salvar</button></form></details><form method="post" action="index.php?pagina=insumos"><input type="hidden" name="bc_token" value="<?= $bcEsc($_SESSION['bc_insumo_csrf']) ?>"><input type="hidden" name="mp_id" value="<?= (int)$mp['id'] ?>"><button class="btn btn-sm btn-outline-secondary" name="bc_materia_status" value="1"><i class="fa <?= $mp['ativo']==='Sim'?'fa-toggle-on':'fa-toggle-off' ?>"></i> <?= $mp['ativo']==='Sim'?'Desativar':'Ativar' ?></button></form></td></tr><?php endforeach; ?>
<?php if(!$materias): ?><tr><td colspan="8">Nenhuma matéria-prima cadastrada.</td></tr><?php endif; ?>
</tbody></table></div>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><small id="mp-count" aria-live="polite"></small><div class="d-flex gap-2 align-items-center"><button type="button" id="mp-prev" class="btn btn-outline-secondary btn-sm">Anterior</button><span id="mp-page"></span><button type="button" id="mp-next" class="btn btn-outline-secondary btn-sm">Próximo</button></div></div>
<script>
(function(){
const list=document.getElementById('mp-list'), cards=document.getElementById('mp-cards'), table=document.getElementById('mp-table'), search=document.getElementById('mp-search'), size=document.getElementById('mp-size'), prev=document.getElementById('mp-prev'), next=document.getElementById('mp-next');
if(!list||!cards||!table||!search||!size||!prev||!next)return;
const rows=Array.from(list.querySelectorAll('tr[data-mp]')), labels=Array.from(list.querySelectorAll('thead th')).map(x=>x.textContent);
rows.forEach(r=>Array.from(r.cells).forEach((cell,i)=>cell.dataset.label=labels[i]));
const norm=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();
let page=1;
function draw(){const q=norm(search.value.trim()), filtered=rows.filter(r=>norm(Array.from(r.cells).slice(0,7).map(c=>c.textContent).join(' ')).includes(q)), n=Number(size.value), pages=Math.max(1,Math.ceil(filtered.length/n));page=Math.min(page,pages);const shown=new Set(filtered.slice((page-1)*n,page*n));rows.forEach(r=>r.hidden=!shown.has(r));document.getElementById('mp-count').textContent=filtered.length?'Mostrando '+((page-1)*n+1)+' a '+Math.min(page*n,filtered.length)+' de '+filtered.length+' registros':'Nenhum registro encontrado';document.getElementById('mp-page').textContent=page+' / '+pages;prev.disabled=page===1;next.disabled=page===pages;}
function view(v){list.classList.toggle('mp-cards',v);cards.classList.toggle('active',v);table.classList.toggle('active',!v);cards.setAttribute('aria-pressed',String(v));table.setAttribute('aria-pressed',String(!v));}
cards.addEventListener('click',()=>view(true));table.addEventListener('click',()=>view(false));search.addEventListener('input',()=>{page=1;draw();});size.addEventListener('change',()=>{page=1;draw();});prev.addEventListener('click',()=>{page--;draw();});next.addEventListener('click',()=>{page++;draw();});draw();
})();
</script>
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
