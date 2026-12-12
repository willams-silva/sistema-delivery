<?php
$pag = 'videos';

//verificar se ele tem a permissão de estar nessa página
if (@$videos == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}
?>

<style>
.bc-video-top{display:flex;align-items:center;gap:20px;flex-wrap:wrap;background:#fff;border-radius:20px;padding:24px;margin:24px 0}.bc-video-title{display:flex;align-items:center;gap:14px;margin-right:auto;color:#18181b}.bc-video-title>i{font-size:34px;color:#ea580c}.bc-video-title h2{margin:0;font-size:28px;font-weight:750}.bc-video-title small{color:#52525b}.bc-video-top .bc-add{padding:16px 22px;border-radius:10px;background:#18181b;color:white;border:0;white-space:nowrap}.bc-video-search{border:1px solid #c2410c;border-radius:10px;padding:14px;background:white;color:#18181b;max-width:100%}.bc-video-list .custom-card,.bc-video-list .card-body{background:white!important;color:#18181b!important;border:0!important;border-radius:20px}.bc-video-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:24px}.bc-video-card{background:white;border-radius:20px;overflow:hidden;box-shadow:0 5px 20px #0002}.bc-video-card[hidden]{display:none!important}.bc-video-head{display:flex;align-items:center;gap:14px;background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-video-head i{padding:14px;background:#fff7ed;color:#c2410c;border-radius:12px}.bc-video-info{padding:20px;color:#18181b;overflow-wrap:anywhere}.bc-video-info input{width:80px;border:1px solid #ddd!important;border-radius:8px;padding:8px;background:white!important;color:#18181b!important}.bc-video-info a{color:#c2410c}.bc-video-actions{display:flex;gap:8px;padding:0 20px 20px}.bc-video-actions .btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid currentColor!important;border-radius:10px!important;padding:0!important}.bc-video-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-video-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-video-empty{text-align:center;padding:30px;color:#71717a}body:has(.bc-video-top) #modalForm .modal-content{background:white!important;color:#18181b!important;border-radius:20px;overflow:hidden}body:has(.bc-video-top) #modalForm .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-video-top) #modalForm :is(.modal-body,.modal-footer,.form-control){background:white!important;color:#18181b!important}body:has(.bc-video-top) #modalForm label{color:#18181b!important}
</style>
<div class="bc-video-top"><div class="bc-video-title"><i class="fa fa-video"></i><div><h2>Tutoriais do Sistema</h2><small>Gerencie os vídeos e tutoriais cadastrados</small></div></div><button type="button" class="bc-add" onclick="inserir()"><i class="fa fa-plus"></i> Cadastrar Vídeo</button><input type="search" class="bc-video-search" placeholder="Buscar tutorial..." aria-label="Buscar tutorial" oninput="bcVideoSearch()"></div>
<script>function bcVideoSearch(){var q=document.querySelector('.bc-video-search').value.toLowerCase();document.querySelectorAll('.bc-video-card').forEach(c=>c.hidden=!c.textContent.toLowerCase().includes(q))}</script>
<div class="row row-sm bc-video-list">
	<div class="col-lg-12">
		<div class="card custom-card">
			<div class="card-body" id="listar">

			</div>
		</div>
	</div>
</div>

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
						<div class="col-md-12 mb-2">
							<label>Título</label>
							<input type="text" class="form-control" id="titulo" name="titulo"
								placeholder="Descrição do Vídeo" required>
						</div>		


					</div>


					<div class="row needs-validation was-validated">
						<div class="col-md-12 mb-2">
							<label>Link Vídeo</label>
							<input type="text" class="form-control" id="link" name="link" placeholder="" required>
						</div>

					</div>


					<input type="hidden" class="form-control" id="id" name="id">

					<br>
					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>


				<div class="modal-footer">
					<button type="submit" id="btn_salvar" class="btn btn-primary" value="">Salvar<i
							class="fa fa-check ms-2"></i></button>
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


<script>
	modalForm.addEventListener('shown.bs.modal', () => {
		document.getElementById('titulo').focus()
	})
</script>

