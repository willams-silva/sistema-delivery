<?php
$pag = 'formas_pgto';

//verificar se ele tem a permissão de estar nessa página
if (@$formas_pgto == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}

?>

<style>
body .main-content:has(.bc-pagamentos),body .main-content:has(.bc-pagamentos)>.main-container{background:#f4f4f5!important;background-image:none!important}
.bc-pagamentos{display:flow-root;color:#18181b}.bc-pagamentos-top{display:flex;align-items:center;gap:20px;flex-wrap:wrap;background:white;border-radius:18px;padding:20px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-pagamentos-title{display:flex;align-items:flex-start;gap:14px;margin-right:auto}.bc-pagamentos-title>i{font-size:34px;color:#ea580c;line-height:34px}.bc-pagamentos-title h2{font-size:28px;line-height:34px;margin:0;color:#18181b;font-weight:750}.bc-pagamentos-title small{color:#52525b}.bc-pagamentos-top .bc-add{background:#18181b!important;color:white!important;border-radius:10px;padding:12px 18px}.bc-pagamentos-top input{border:1px solid #ea580c;border-radius:10px;padding:12px;background:white;color:#18181b;max-width:100%;width:300px}.bc-pagamentos #listar{background:white!important;border-radius:20px;padding:24px}.bc-pagamentos-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:24px}.bc-pagamento{border-radius:20px;overflow:hidden;box-shadow:0 8px 24px #00000012;background:white}.bc-pagamento-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;display:flex;align-items:center;gap:16px;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-pagamento-head i{background:#fff7ed;color:#c2410c;padding:16px;border-radius:14px;font-size:24px}.bc-pagamento-actions{display:flex;gap:8px;padding:20px;align-items:center}.bc-pagamento-actions .btn{border-radius:9px;min-width:38px;min-height:38px;display:inline-flex;align-items:center;justify-content:center}.bc-pagamento-actions input{accent-color:#ea580c;margin-left:auto}
body:has(.bc-pagamentos) #modalForm .modal-content,body:has(.bc-pagamentos) #modalForm .modal-body{background:white!important;color:#18181b!important;border-radius:16px}body:has(.bc-pagamentos) #modalForm .modal-content{overflow:hidden}body:has(.bc-pagamentos) #modalForm .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-pagamentos) #modalForm .modal-title{color:white!important}body:has(.bc-pagamentos) #modalForm .form-control{background:white!important;color:#18181b!important;border-radius:10px;min-height:42px}
.bc-pagamentos-top .bc-add,.bc-pagamentos-top #btn-deletar{box-sizing:border-box!important;width:260px;min-height:48px;padding:12px 14px!important;border-radius:10px!important;text-align:center;align-content:center;white-space:nowrap;font-size:14px;line-height:22px;margin:0!important}
@media(max-width:600px){.bc-pagamentos-top .bc-add,.bc-pagamentos-top #btn-deletar{width:100%}}
html body .bc-pagamentos .bc-pagamento-actions .btn{width:38px!important;height:38px!important;padding:0!important;border-radius:9px!important;border:1px solid currentColor!important;box-shadow:none!important;font-size:16px!important}
html body .bc-pagamentos .bc-pagamento-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}
html body .bc-pagamentos .bc-pagamento-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}
html body .bc-pagamentos .bc-pagamento-actions .btn i{color:inherit!important}
html body .bc-pagamentos .bc-pagamento-actions .btn-info-light:hover{background:#155e75!important;color:#fff!important}
html body .bc-pagamentos .bc-pagamento-actions .btn-danger-light:hover{background:#b91c1c!important;color:#fff!important}
.bc-pagamento-info{padding:16px 20px 0;color:#18181b}.bc-pagamentos-title{align-items:center}.bc-pagamentos #listar{color:#18181b}.bc-pagamento-actions input{appearance:auto;background:white!important}.bc-pagamentos-top{margin-top:0}html body .bc-pagamentos .bc-pagamentos-top{margin-top:24px!important}
html body .bc-pagamentos .bc-pagamentos-top .bc-add,html body .bc-pagamentos .bc-pagamentos-top #btn-deletar{width:auto!important;min-width:max-content;max-width:100%;min-height:48px;white-space:nowrap!important;overflow:visible!important;padding:12px 18px!important}
@media(max-width:600px){html body .bc-pagamentos .bc-pagamentos-top .bc-add,html body .bc-pagamentos .bc-pagamentos-top #btn-deletar{width:100%!important;min-width:0;white-space:normal!important}}
</style>
<div class="bc-pagamentos"><div class="bc-pagamentos-top"><div class="bc-pagamentos-title"><i class="fa fa-credit-card"></i><div><h2>Formas de Pagamento</h2><small>Gerencie os meios de pagamento cadastrados no sistema</small></div></div><button type="button" class="btn bc-add" onclick="inserir()"><i class="fa fa-credit-card"></i> <i class="fa fa-plus"></i> Cadastrar Forma de Pagamento</button><a class="btn btn-danger" id="btn-deletar" style="display:none" onclick="deletarSel()">Excluir selecionados</a><input id="bc-pagamento-search" placeholder="Buscar forma de pagamento..." aria-label="Buscar forma de pagamento" oninput="filtrarPagamentos()"></div><div id="listar"></div></div>
<script>function filtrarPagamentos(){var q=document.getElementById('bc-pagamento-search').value.toLocaleLowerCase();document.querySelectorAll('.bc-pagamento').forEach(function(c){c.hidden=!c.querySelector('.bc-pagamento-head').textContent.toLocaleLowerCase().includes(q);});}</script>
<input type="hidden" id="ids">

</div>


<!-- Modal Inserir-->
<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-7 needs-validation was-validated">
							<div class="form-group">
								<label>Nome</label>
								<input type="text" class="form-control" id="nome" name="nome" placeholder="Forma de Pagamento" required>
							</div>
						</div>
						<div class="col-md-5">
							<div class="form-group">
								<label>Taxa</label>
								<input type="number" class="form-control" id="taxa" name="taxa" placeholder="Taxa % se houver">
							</div>
						</div>
					</div>

					<input type="hidden" name="id" id="id">

					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>

				<div class="modal-footer">
					<button id="btn_salvar" type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i>
					</button>
					<button class="btn btn-primary" type="button" id="btn_carregando">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
					</button>
				</div>
			</form>


		</div>
	</div>
</div>



<script type="text/javascript">var pag = "<?= $pag ?>"</script>
<script src="js/ajax.js"></script>


<script type="text/javascript">

	function marcarTodos() {
		let checkbox = document.getElementById('input-todos');
		var usuario = $('#id_permissoes').val();

		if (checkbox.checked) {
			adicionarPermissoes(usuario);
		} else {
			limparPermissoes(usuario);
		}
	}
</script>