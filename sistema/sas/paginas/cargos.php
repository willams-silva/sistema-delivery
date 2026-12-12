<?php
$pag = 'cargos';

if (@$pag == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}

?>

<style>
body .main-content:has(.bc-cargos),body .main-content:has(.bc-cargos)>.main-container{background:#f4f4f5!important;background-image:none!important}
.bc-cargos{display:flow-root;color:#18181b}.bc-cargos-top{display:flex;align-items:center;gap:20px;flex-wrap:wrap;background:white;border-radius:18px;padding:20px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-cargos-title{display:flex;align-items:flex-start;gap:14px;margin-right:auto}.bc-cargos-title>i{font-size:34px;color:#ea580c;line-height:34px}.bc-cargos-title h2{font-size:28px;line-height:34px;margin:0;color:#18181b;font-weight:750}.bc-cargos-title small{color:#52525b}.bc-cargos-top .bc-add{background:#18181b!important;color:white!important;border-radius:10px;padding:12px 18px}.bc-cargos-top input{border:1px solid #ea580c;border-radius:10px;padding:12px;background:white;color:#18181b;max-width:100%;width:300px}.bc-cargos #listar{background:white!important;border-radius:20px;padding:24px}.bc-cargos-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:24px}.bc-cargo{border-radius:20px;overflow:hidden;box-shadow:0 8px 24px #00000012;background:white}.bc-cargo-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;display:flex;align-items:center;gap:16px;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-cargo-head i{background:#fff7ed;color:#c2410c;padding:16px;border-radius:14px;font-size:24px}.bc-cargo-actions{display:flex;gap:8px;padding:20px;align-items:center}.bc-cargo-actions .btn{border-radius:9px;min-width:38px;min-height:38px;display:inline-flex;align-items:center;justify-content:center}.bc-cargo-actions input{accent-color:#ea580c;margin-left:auto}
body:has(.bc-cargos) #modalForm .modal-content,body:has(.bc-cargos) #modalForm .modal-body{background:white!important;color:#18181b!important;border-radius:16px}body:has(.bc-cargos) #modalForm .modal-content{overflow:hidden}body:has(.bc-cargos) #modalForm .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-cargos) #modalForm .modal-title{color:white!important}body:has(.bc-cargos) #modalForm .form-control{background:white!important;color:#18181b!important;border-radius:10px;min-height:42px}
.bc-cargos-top .bc-add,.bc-cargos-top #btn-deletar{box-sizing:border-box!important;width:210px;min-height:48px;padding:12px 14px!important;border-radius:10px!important;text-align:center;align-content:center;white-space:nowrap;font-size:14px;line-height:22px;margin:0!important}
@media(max-width:600px){.bc-cargos-top .bc-add,.bc-cargos-top #btn-deletar{width:100%}}
html body .bc-cargos .bc-cargo-actions .btn{width:38px!important;height:38px!important;padding:0!important;border-radius:9px!important;border:1px solid currentColor!important;box-shadow:none!important;font-size:16px!important}
html body .bc-cargos .bc-cargo-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}
html body .bc-cargos .bc-cargo-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}
html body .bc-cargos .bc-cargo-actions .btn i{color:inherit!important}
html body .bc-cargos .bc-cargo-actions .btn-info-light:hover{background:#155e75!important;color:#fff!important}
html body .bc-cargos .bc-cargo-actions .btn-danger-light:hover{background:#b91c1c!important;color:#fff!important}
</style>
<div class="bc-cargos"><div class="bc-cargos-top"><div class="bc-cargos-title"><i class="fa fa-id-card"></i><div><h2>Cargos</h2><small>Gerencie os cargos cadastrados no sistema</small></div></div><button type="button" class="btn bc-add" onclick="inserir()"><i class="fa fa-id-card"></i> <i class="fa fa-plus"></i> Cadastrar Cargo</button><a class="btn btn-danger" id="btn-deletar" style="display:none" onclick="deletarSel()">Excluir selecionados</a><input id="bc-cargo-search" placeholder="Buscar cargo..." aria-label="Buscar cargo" oninput="filtrarCargos()"></div><div id="listar"></div></div>
<script>function filtrarCargos(){var q=document.getElementById('bc-cargo-search').value.toLocaleLowerCase();document.querySelectorAll('.bc-cargo').forEach(function(c){c.hidden=!c.querySelector('.bc-cargo-head').textContent.toLocaleLowerCase().includes(q);});}</script>
<input type="hidden" id="ids">

<!-- MODAL PRINCIPAL -->
<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">
					<div class="row" style="margin-top: 20px">
						<div class="col-md-8 mb-2 needs-validation was-validated">
							<input type="text" class="form-control" id="nome" name="nome" placeholder="Digite o Cargo" required>
						</div>
						<div class="col-md-4">
							<button id="btn_salvar" type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i>
							</button>
							<button class="btn btn-primary" type="button" id="btn_carregando">
								<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
							</button>
						</div>
					</div>
					<input type="hidden" class="form-control" id="id" name="id">
					<br>
					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>
			</form>
		</div>
	</div>
</div>





<script type="text/javascript">var pag = "<?= $pag ?>"</script>
<script src="js/ajax.js"></script>

