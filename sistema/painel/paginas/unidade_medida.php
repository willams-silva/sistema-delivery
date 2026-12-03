<?php 
$pag = 'unidade_medida';

//verificar se ele tem a permissão de estar nessa página
if(@$categorias == 'ocultar'){
    echo "<script>window.location='../index.php'</script>";
    exit();
}

$bc_unit_company = $pdo->prepare("SELECT 1 FROM config WHERE empresa = ? AND LOWER(TRIM(url_site)) IN ('atacadaodascarnes','atacadao-das-carnes') LIMIT 1");
$bc_unit_company->execute([(int)($id_empresa ?? $_SESSION['empresa'] ?? 0)]);
$bc_unit_meat = (bool)$bc_unit_company->fetchColumn() || in_array(strtolower(trim((string)($url_site ?? $config['url_site'] ?? ''))), ['atacadaodascarnes','atacadao-das-carnes'], true);
 ?>
<?php if ($bc_unit_meat): ?>
<style>
html body #bc-unit-meat .card,html body #bc-unit-meat .card-body{background:#fff!important;color:#171717!important;border-color:#e4dada!important}
html body #bc-unit-meat h2,html body #bc-unit-meat h2+span,html body #bc-unit-meat #listar label,html body #bc-unit-meat #listar .dataTables_info,html body #bc-unit-meat #bc-unit-list-view{color:#171717!important}
html body #bc-unit-meat h2 i{color:#b50909!important}
html body #bc-unit-meat .btn-primary,html body #bc-unit-meat #bc-unit-list-view button[aria-pressed=true],html body #bc-unit-meat #listar #tabela_wrapper .dataTables_paginate .page-item.active .page-link,html body #bc-unit-meat #listar #tabela_wrapper .dataTables_paginate a.paginate_button.current{background:#b50909!important;border-color:#b50909!important;color:#fff!important}
html body #bc-unit-meat #listar #bc-unit-list-view button:not([aria-pressed=true]),html body #bc-unit-meat #listar #tabela_wrapper .dataTables_paginate .page-link{color:#8b0909!important;border-color:#e4dada!important}
html body #bc-unit-meat #listar #tabela_wrapper .dataTables_paginate .page-item.active .page-link{color:#fff!important}
html body #bc-unit-meat #listar #tabela tbody tr,html body #bc-unit-meat #listar #tabela tbody td{--bs-table-color:#171717!important;--bs-table-bg:#fff!important;color:#171717!important;background:#fff!important;border-color:#e4dada!important}
html body #bc-unit-meat #listar #tabela thead th{background:#171717!important;color:#fff!important}
html body #bc-unit-meat #listar input,html body #bc-unit-meat #listar select,html body #bc-unit-meat #modalForm input{background:#fff!important;color:#171717!important;border-color:#d8caca!important}
html body #bc-unit-meat #modalForm .modal-content,html body #bc-unit-meat #modalForm .modal-body{background:#fff!important;color:#171717!important}
html body #bc-unit-meat #modalForm label{color:#171717!important}
html body #bc-unit-meat #modalForm .modal-header{background:#171717!important;color:#fff!important}
html body #bc-unit-meat #listar .dropdown-menu,html body #bc-unit-meat #listar .dropdown-item-text{background:#fff!important;color:#171717!important}
html body #bc-unit-meat #listar #bc-unit-list-view button[aria-pressed=true]{background:#b50909!important;color:#fff!important;border-color:#b50909!important}
html body #bc-unit-meat #listar #tabela tbody tr:not(.child)>td:not(:last-child){color:#171717!important;-webkit-text-fill-color:#171717!important;opacity:1!important}
html body #bc-unit-meat #listar #tabela tbody tr:not(.child){background:#fff!important;color:#171717!important}
html body #bc-unit-meat #listar #tabela_wrapper,html body #bc-unit-meat #listar #tabela_wrapper label{color:#171717!important;background:transparent!important}
html body #bc-unit-meat .left-content>a.btn-primary{background:#b50909!important;background-image:none!important;color:#fff!important}
</style>
<?php endif; ?>
<div id="<?= $bc_unit_meat ? 'bc-unit-meat' : 'bc-unit-default' ?>">

<div class="card mb-3" style="margin-top:16px;border:1px solid #e2e8f0;border-radius:14px"><div class="card-body d-flex align-items-center flex-wrap gap-3"><h2 class="mb-0" style="font-size:21px;font-weight:600;color:#4e2d20"><i class="fa-solid fa-ruler me-2"></i>Gestão de Unidades de Medida</h2><span style="font-size:12px;color:#795038">Cadastre e gerencie as unidades utilizadas nos produtos.</span></div></div>
<div class="justify-content-between">
 	<div class="left-content mt-2 mb-3">
 <a class="btn ripple btn-primary text-white" onclick="inserir()" type="button"><i class="fe fe-plus me-2"></i> Unidade de Medida</a>



<div class="dropdown" style="display: inline-block;">                      
                        <a href="#" aria-expanded="false" aria-haspopup="true" data-bs-toggle="dropdown" class="btn btn-danger dropdown" id="btn-deletar" style="display:none"><i class="fe fe-trash-2"></i> Deletar</a>
                        <div  class="dropdown-menu tx-13">
                        <div style="width: 240px; padding:15px 5px 0 10px;" class="dropdown-item-text">
                        <p>Excluir Selecionados? <a href="#" onclick="deletarSel()"><span class="text-danger">Sim</span></a></p>
                        </div>
                        </div>
                        </div>

</div>


</div>


<div class="row row-sm">
<div class="col-lg-12">
<div class="card custom-card">
<div class="card-body" id="listar">

</div>
</div>
</div>
</div>


<input type="hidden" id="ids">

<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				 <button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
			<div class="modal-body">
				

					<div class="row">
						<div class="col-md-5 mb-2">							
								<label>Nome</label>
								<input type="text" class="form-control" id="nome" name="nome" placeholder="Nome" required>							
						</div>					
						
						
						<div class="col-md-4 mb-2">							
								<label>Unidade</label>
								<input type="text" class="form-control" id="unidade" name="unidade" placeholder="Unidade" required>							
						</div>

						<div class="col-md-3" style="margin-top: 25px;">
							<button id="btn_salvar" type="submit" class="btn btn-primary">Salvar</button>
						
						</div>					
						
					</div>										


					<input type="hidden" class="form-control" id="id" name="id">					

				<br>
				<small><div id="mensagem" align="center"></div></small>
			</div>
		
			</form>
		</div>
	</div>
</div>







</div>
<script type="text/javascript">var pag = "<?=$pag?>"</script>
<script src="js/ajax.js"></script>



