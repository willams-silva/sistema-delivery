<?php
$pag = 'frequencias';

//verificar se ele tem a permissão de estar nessa página
if (@$frequencias == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}
?>

<style>
body .main-content:has(.bc-frequencias),body .main-content:has(.bc-frequencias)>.main-container{background:#f4f4f5!important;background-image:none!important}
.bc-frequencias{display:flow-root;color:#18181b}.bc-frequencias-top{display:flex;align-items:center;gap:20px;flex-wrap:wrap;background:white;border-radius:18px;padding:20px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-frequencias-title{display:flex;align-items:flex-start;gap:14px;margin-right:auto}.bc-frequencias-title>i{font-size:34px;color:#ea580c;line-height:34px}.bc-frequencias-title h2{font-size:28px;line-height:34px;margin:0;color:#18181b;font-weight:750}.bc-frequencias-title small{color:#52525b}.bc-frequencias-top .bc-add{background:#18181b!important;color:white!important;border-radius:10px;padding:12px 18px}.bc-frequencias-top input{border:1px solid #ea580c;border-radius:10px;padding:12px;background:white;color:#18181b;max-width:100%;width:300px}.bc-frequencias #listar{background:white!important;border-radius:20px;padding:24px}.bc-frequencias-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:24px}.bc-frequencia{border-radius:20px;overflow:hidden;box-shadow:0 8px 24px #00000012;background:white}.bc-frequencia-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;display:flex;align-items:center;gap:16px;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-frequencia-head i{background:#fff7ed;color:#c2410c;padding:16px;border-radius:14px;font-size:24px}.bc-frequencia-actions{display:flex;gap:8px;padding:20px;align-items:center}.bc-frequencia-actions .btn{border-radius:9px;min-width:38px;min-height:38px;display:inline-flex;align-items:center;justify-content:center}.bc-frequencia-actions input{accent-color:#ea580c;margin-left:auto}
body:has(.bc-frequencias) #modalForm .modal-content,body:has(.bc-frequencias) #modalForm .modal-body{background:white!important;color:#18181b!important;border-radius:16px}body:has(.bc-frequencias) #modalForm .modal-content{overflow:hidden}body:has(.bc-frequencias) #modalForm .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-frequencias) #modalForm .modal-title{color:white!important}body:has(.bc-frequencias) #modalForm .form-control{background:white!important;color:#18181b!important;border-radius:10px;min-height:42px}
.bc-frequencias-top .bc-add,.bc-frequencias-top #btn-deletar{box-sizing:border-box!important;width:260px;min-height:48px;padding:12px 14px!important;border-radius:10px!important;text-align:center;align-content:center;white-space:nowrap;font-size:14px;line-height:22px;margin:0!important}
@media(max-width:600px){.bc-frequencias-top .bc-add,.bc-frequencias-top #btn-deletar{width:100%}}
html body .bc-frequencias .bc-frequencia-actions .btn{width:38px!important;height:38px!important;padding:0!important;border-radius:9px!important;border:1px solid currentColor!important;box-shadow:none!important;font-size:16px!important}
html body .bc-frequencias .bc-frequencia-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}
html body .bc-frequencias .bc-frequencia-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}
html body .bc-frequencias .bc-frequencia-actions .btn i{color:inherit!important}
html body .bc-frequencias .bc-frequencia-actions .btn-info-light:hover{background:#155e75!important;color:#fff!important}
html body .bc-frequencias .bc-frequencia-actions .btn-danger-light:hover{background:#b91c1c!important;color:#fff!important}
.bc-frequencia-info{padding:16px 20px 0;color:#18181b}.bc-frequencias-title{align-items:center}.bc-frequencias #listar{color:#18181b}.bc-frequencia-actions input{appearance:auto;background:white!important}.bc-frequencias-top{margin-top:0}html body .bc-frequencias .bc-frequencias-top{margin-top:24px!important}
html body .bc-frequencias .bc-frequencias-top .bc-add,html body .bc-frequencias .bc-frequencias-top #btn-deletar{width:auto!important;min-width:max-content;max-width:100%;min-height:48px;white-space:nowrap!important;overflow:visible!important;padding:12px 18px!important}
@media(max-width:600px){html body .bc-frequencias .bc-frequencias-top .bc-add,html body .bc-frequencias .bc-frequencias-top #btn-deletar{width:100%!important;min-width:0;white-space:normal!important}}
.bc-frequencias-title{align-items:center!important}.bc-frequencias-top .bc-add{flex-shrink:0}.bc-frequencias-top input{min-width:0}body:has(.bc-frequencias) #modalForm label{color:#18181b!important}</style>
<div class="bc-frequencias"><div class="bc-frequencias-top"><div class="bc-frequencias-title"><i class="fa fa-calendar"></i><div><h2>Frequências</h2><small>Gerencie as frequências cadastradas no sistema</small></div></div><button type="button" class="btn bc-add" onclick="inserir()"><i class="fa fa-calendar"></i> <i class="fa fa-plus"></i> Cadastrar Frequência</button><a class="btn btn-danger" id="btn-deletar" style="display:none" onclick="deletarSel()">Excluir selecionados</a><input id="bc-frequencia-search" placeholder="Buscar frequência..." aria-label="Buscar frequência" oninput="filtrarFrequencias()"></div><div id="listar"></div></div>
<script>function filtrarFrequencias(){var q=document.getElementById('bc-frequencia-search').value.toLocaleLowerCase();document.querySelectorAll('.bc-frequencia').forEach(function(c){c.hidden=!c.querySelector('.bc-frequencia-head').textContent.toLocaleLowerCase().includes(q);});}</script>
<input type="hidden" id="ids">

</div>

<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">


					<div class="row needs-validation was-validated">
						<div class="col-md-6 mb-2">
							<label>Frequência</label>
							<input type="text" class="form-control" id="frequencia" name="frequencia"
								placeholder="Diária, Mensal, etc" required>
						</div>

						<div class="col-md-3 mb-2">
							<label>Dias</label>
							<input type="number" class="form-control" id="dias" name="dias" placeholder="1, 30" required>
						</div>

						<div class="col-md-3" style="margin-top:25px">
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
<script>
function listar(p1,p2,p3,p4,p5,p6){ $.ajax({url:"paginas/frequencias/listar.php?layout=cards-v2",method:"POST",cache:false,data:{p1,p2,p3,p4,p5,p6},dataType:"html",success:function(result){$("#listar").html(result);$("#mensagem-excluir").text("");filtrarFrequencias();}}); }
</script>


<script>
	modalForm.addEventListener('shown.bs.modal', () => {
		frequencia.focus()
	})
</script>