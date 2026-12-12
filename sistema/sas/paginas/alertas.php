<?php
$pag = 'alertas';

if (@$alertas == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}

?>

<style>
body .main-content:has(.bc-alertas),body .main-content:has(.bc-alertas)>.main-container{background:#f4f4f5!important;background-image:none!important}
.bc-alertas{display:flow-root;color:#18181b}.bc-alertas-top{display:flex;align-items:center;gap:20px;flex-wrap:wrap;background:white;border-radius:18px;padding:20px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-alertas-title{display:flex;align-items:flex-start;gap:14px;margin-right:auto}.bc-alertas-title>i{font-size:34px;color:#ea580c;line-height:34px}.bc-alertas-title h2{font-size:28px;line-height:34px;margin:0;color:#18181b;font-weight:750}.bc-alertas-title small{color:#52525b}.bc-alertas-top .bc-add{background:#18181b!important;color:white!important;border-radius:10px;padding:12px 18px}.bc-alertas-top input{border:1px solid #ea580c;border-radius:10px;padding:12px;background:white;color:#18181b;max-width:100%;width:300px}.bc-alertas #listar{background:white!important;border-radius:20px;padding:24px}.bc-alertas-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:24px}.bc-alerta{border-radius:20px;overflow:hidden;box-shadow:0 8px 24px #00000012;background:white}.bc-alerta-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;display:flex;align-items:center;gap:16px;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-alerta-head i{background:#fff7ed;color:#c2410c;padding:16px;border-radius:14px;font-size:24px}.bc-alerta-actions{display:flex;gap:8px;padding:20px;align-items:center}.bc-alerta-actions .btn{border-radius:9px;min-width:38px;min-height:38px;display:inline-flex;align-items:center;justify-content:center}.bc-alerta-actions input{accent-color:#ea580c;margin-left:auto}
body:has(.bc-alertas) #modalForm .modal-content,body:has(.bc-alertas) #modalForm .modal-body{background:white!important;color:#18181b!important;border-radius:16px}body:has(.bc-alertas) #modalForm .modal-content{overflow:hidden}body:has(.bc-alertas) #modalForm .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-alertas) #modalForm .modal-title{color:white!important}body:has(.bc-alertas) #modalForm .form-control{background:white!important;color:#18181b!important;border-radius:10px;min-height:42px}
.bc-alertas-top .bc-add,.bc-alertas-top #btn-deletar{box-sizing:border-box!important;width:210px;min-height:48px;padding:12px 14px!important;border-radius:10px!important;text-align:center;align-content:center;white-space:nowrap;font-size:14px;line-height:22px;margin:0!important}
@media(max-width:600px){.bc-alertas-top .bc-add,.bc-alertas-top #btn-deletar{width:100%}}
html body .bc-alertas .bc-alerta-actions .btn{width:38px!important;height:38px!important;padding:0!important;border-radius:9px!important;border:1px solid currentColor!important;box-shadow:none!important;font-size:16px!important}
html body .bc-alertas .bc-alerta-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}
html body .bc-alertas .bc-alerta-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}
html body .bc-alertas .bc-alerta-actions .btn i{color:inherit!important}
html body .bc-alertas .bc-alerta-actions .btn-info-light:hover{background:#155e75!important;color:#fff!important}
html body .bc-alertas .bc-alerta-actions .btn-danger-light:hover{background:#b91c1c!important;color:#fff!important}
.bc-alerta-meta{padding:18px 20px 0;color:#18181b}.bc-alerta-empty{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;border-radius:18px;text-align:center;padding:40px}.bc-alerta-empty i{display:block;font-size:32px;margin-bottom:12px}.bc-alerta-actions .btn-success-light{background:#dcfce7!important;color:#047857!important}body:has(.bc-alertas) #modalForm label{color:#18181b!important}body:has(.bc-alertas) #modalForm .modal-footer,body:has(.bc-alertas) #modalForm .trumbowyg-box,body:has(.bc-alertas) #modalForm .trumbowyg-editor{background:white!important;color:#18181b!important}</style>
<div class="bc-alertas"><div class="bc-alertas-top"><div class="bc-alertas-title"><i class="fa fa-bell"></i><div><h2>Alertas e Comunicados</h2><small>Gerencie os alertas e comunicados do sistema</small></div></div><button type="button" class="btn bc-add" onclick="inserir()"><i class="fa fa-bell"></i> <i class="fa fa-plus"></i> Cadastrar Alerta</button><input id="bc-alerta-search" placeholder="Buscar alerta..." aria-label="Buscar alerta" oninput="filtrarAlertas()"></div><div id="listar"></div></div>
<script>function filtrarAlertas(){var q=document.getElementById('bc-alerta-search').value.toLocaleLowerCase();document.querySelectorAll('.bc-alerta').forEach(function(c){c.hidden=!c.textContent.toLocaleLowerCase().includes(q);});}</script>
<input type="hidden" id="ids">

<!-- Modal  -->
<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">
					<div class="row needs-validation was-validated">
						<div class="col-md-12 mb-2">
							<label>Título <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<input maxlength="100" type="text" class="form-control" id="titulo" name="titulo" placeholder="Digite o Nome" required>
						
					</div>
					<div class="row">
					<div class="col-md-12 mb-2">
							<label>Texto <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<div class="input-group mb-3">								
								 
                        <textarea class="form-control" id="trumbowyg-editor" name="texto" style="font-weight: normal !important">
                        </textarea>
							</div>
						</div>
						
						
					</div>
					


					<input type="hidden" class="form-control" id="id" name="id">
					<br>
					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>
				<div class="modal-footer">
					<button id="btn_salvar" type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i></button>
					<button class="btn btn-primary" type="button" id="btn_carregando">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
					</button>
				</div>
			</form>
		</div>
	</div>
</div>


</div>

<script type="text/javascript">var pag = "<?= $pag ?>"</script>
	<script src="js/ajax.js"></script>




<script type="text/javascript">
	$(document).ready(function () {

		$('#trumbowyg-editor').trumbowyg({
			lang: 'pt_br',
			btns: [
				['viewHTML'],
				['undo', 'redo'], // Only supported in Blink browsers
				['formatting'],
				['strong', 'em', 'del'],
				['link'],
				['justifyLeft', 'justifyCenter', 'justifyRight', 'justifyFull'],
				['unorderedList', 'orderedList'],
				['horizontalRule'],
				['removeformat'],
				['fullscreen'],
				['emoji'],
				['foreColor', 'backColor'],
				['fontfamily'],
				['fontsize'],
				['removeformat']
			],
			autogrow: true
		});

		
	});
</script>

<style>
  /* Deixa o texto inicial do editor SEM negrito */
  .trumbowyg-box .trumbowyg-editor,
  .trumbowyg-box .trumbowyg-editor p,
  .trumbowyg-box .trumbowyg-editor span {
    font-weight: 400 !important; /* 400 = normal */
  }
</style>