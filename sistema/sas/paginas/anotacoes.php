<?php
require_once("verificar.php");
$pag = 'anotacoes';

//verificar se ele tem a permissão de estar nessa página
if (@$anotacoes == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}

?>

<style>
.bc-note-top{display:flex;align-items:center;gap:16px;flex-wrap:wrap;background:#fff;border-radius:20px;padding:24px;margin:24px 0}.bc-note-title{display:flex;align-items:center;gap:14px;margin-right:auto;color:#18181b}.bc-note-title i{font-size:34px;color:#ea580c}.bc-note-title h2{margin:0;font-size:28px;font-weight:750}.bc-note-title small{color:#52525b}.bc-note-top nav{margin:0!important}.bc-note-top .nav-tabs{border:0;gap:8px}.bc-note-top .nav-link{background:#fff!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important;padding:14px!important}.bc-note-top .nav-link.active,#nav-profile-tab{background:#18181b!important;color:white!important}.bc-note-search{border:1px solid #c2410c;border-radius:10px;padding:14px;max-width:100%;color:#18181b;background:white}.bc-note-content .custom-card,.bc-note-content .card-body,.bc-note-content #nav-profile{background:#fff!important;color:#18181b!important;border-radius:20px;border:0!important}.bc-note-content #nav-profile{padding:24px}.bc-note-content :is(.form-control,.form-select){background:#fff!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important}.bc-note-content label{color:#18181b!important}.bc-note-content .ql-toolbar,.bc-note-content .ql-container{background:white!important;color:#18181b!important}.bc-note-content .ql-editor.ql-blank:before{color:#71717a!important}.bc-note-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:20px}.bc-note-card{background:white;border-radius:20px;overflow:hidden;box-shadow:0 5px 20px #00000012}.bc-note-head{display:flex;align-items:center;gap:14px;background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-note-head i{padding:14px;background:#fff7ed;color:#c2410c;border-radius:12px}.bc-note-info{padding:20px;color:#18181b;line-height:1.9}.bc-note-actions{display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:0 20px 20px}.bc-note-actions .btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid currentColor!important;border-radius:10px!important;padding:0!important}.bc-note-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-note-actions .btn-warning-light{background:#fff7df!important;color:#854d0e!important}.bc-note-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-note-actions .btn-dark-light{background:#f4f4f5!important;color:#3f3f46!important}.bc-note-actions i{color:inherit!important}.bc-note-empty{text-align:center;padding:30px;color:#71717a}.bc-note-empty i{display:block;font-size:28px;color:#c2410c;margin-bottom:10px}body:has(.bc-note-top) #modalDados :is(.modal-content,.modal-body){background:white!important;color:#18181b!important;border-radius:18px}body:has(.bc-note-top) #modalDados .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-note-top) #modalDados td{background:white!important;color:#18181b!important;border:1px solid #ddd!important}body:has(.bc-note-top) #modalDados td.bg-primary{background:#fff7ed!important;color:#9a3412!important}body:has(.bc-note-top) #modalDados h5.bg-primary{background:#18181b!important;color:white!important}
</style>
<div class="bc-note-top"><div class="bc-note-title"><i class="fa fa-sticky-note"></i><div><h2>Anotações</h2><small>Gerencie suas anotações no sistema</small></div></div>
	<nav style="margin-bottom: 20px">
		<div class="nav nav-tabs" id="nav-tab" role="tablist">
			<button class="nav-link active" id="nav-home-tab" data-bs-toggle="tab" data-bs-target="#nav-home" type="button"
				role="tab" aria-controls="nav-home" aria-selected="true">Listar Anotações</button>
			<button onclick="limparCampos()" class="nav-link" id="nav-profile-tab" data-bs-toggle="tab"
				data-bs-target="#nav-profile" type="button" role="tab" aria-controls="nav-profile" aria-selected="false">
				<i class="fa fa-plus "></i>
				Cadastrar Anotação</button>
		</div>
	</nav><input class="bc-note-search" type="search" placeholder="Buscar anotação..." aria-label="Buscar anotação" oninput="filtrarAnotacoes()">
</div>

<div class="tab-content bc-note-content" id="nav-tabContent">
	<div class="tab-pane fade show active" id="nav-home" role="tabpanel" aria-labelledby="nav-home-tab">
		<div class="row row-sm">
			<div class="col-lg-12">
				<div class="card custom-card">
					<div class="card-body" id="listar">
					</div>
				</div>
			</div>
		</div>
	</div>
	<div class="tab-pane fade" id="nav-profile" role="tabpanel" aria-labelledby="nav-profile-tab">
		<form id="form">
			<div>
				<div class="row">
					<div class="col-md-3 mb-2">
						<label>Título</label>
						<input type="text" class="form-control" id="titulo" name="titulo" placeholder="Título" required>
					</div>
					<div class="col-md-2">
						<div class="form-group">
							<label>Mostrar no Dashboard</label>
							<select class="form-select" name="mostrar_home" id="mostrar_home">
								<option value="Não">Não</option>
								<option value="Sim ">Sim </option>
							</select>
						</div>
					</div>
					<div class="col-md-2">
						<div class="form-group">
							<label>Privado?</label>
							<select class="form-select" name="privado" id="privado">
								<option value="Não">Não</option>
								<option value="Sim">Sim</option>
							</select>
						</div>
					</div>
					<div class="col-md-1 mb-2" style="margin-top: 26px">
						<button id="btn_salvar" type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i>
						</button>
						<button class="btn btn-primary" type="button" id="btn_carregando">
							<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
						</button>
						<small>
							<div id="mensagem" align="center"></div>
						</small>
					</div>
				</div>
				<div class="row">
					<div class="col-md-8 mb-2">
						<label>Texto</label>
						<div id="editor" style="width: 100%; height: 200px"></div>
						<textarea id="hiddenTextarea" name="msg" style="display:none"></textarea>
					</div>
				</div>
				<input type="hidden" class="form-control" id="id" name="id">
			</div>
		</form>
	</div>
</div>


<!-- Modal Dados -->
<div class="modal fade" id="modalDados" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="titulo_dados"></h4>
				<button id="btn-fechar-dados" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<small>
					<div class="row">
						<div class="col-md-12">
							<div class="tile">
								<div class="table-responsive">
									<table id="" class="text-left table table-bordered">
										<tr>
											<td width="20%" class="bg-primary text-white">Data</td>
											<td><span id="data_dados"></span></td>
										</tr>
										<tr>
											<td class="bg-primary text-white">Usuário</td>
											<td><span id="usuario_dados"></span></td>
										</tr>
										<tr>
											<td class="bg-primary text-white">Mostrar na Home</td>
											<td><span id="mostrar_dados"></span></td>
										</tr>
										<tr>
											<td class="bg-primary text-white">Privado</td>
											<td><span id="privado_dados"></span></td>
										</tr>
									</table>
								</div>
							</div>
						</div>
						<div class="col-md-12">
							<div class="tile">
								<div class="table-responsive">
									<table id="" class="text-left table table-bordered">
										<tr>
											<h5 class="bg-primary text-white" align="center" style="padding: 2px">Mensagem:</h5>
											<td><span id="mensagem_dados"></span></td>
										</tr>
									</table>
								</div>
							</div>
						</div>
					</div>
				</small>
				<div id="listar_servicos" style="margin-top: 15px"></div>
			</div>
		</div>
	</div>
</div>


  <!-- Include stylesheet -->
  <link href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css" rel="stylesheet" />

  <!-- Include the Quill library -->
  <script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>

<script>
	// Inicializando o Quill
var quill = new Quill('#editor', {
    theme: 'snow',
		placeholder: 'Digite seu texto aqui...',
    modules: {
        toolbar: [
            [{ 'header': [1, 2, 3, 4, 5, 6, false] }],
						[{ 'font': [] }],
            ['bold', 'italic', 'underline', 'strike'],
            [{ 'list': 'ordered' }, { 'list': 'bullet' }],
            [{ 'color': [] }, { 'background': [] }],
            [{ 'align': [] }],
        ]
    }
});


// Sincronizando o conteúdo do Quill com o textarea oculto
quill.on('text-change', function () {
    var content = quill.root.innerHTML; // Obtendo o conteúdo HTML
    document.getElementById('hiddenTextarea').value = content; // Atualizando o textarea
});
</script>


<script type="text/javascript">
	var pag = "<?= $pag ?>"
</script>
<script src="js/ajax.js"></script>