<?php
$pag = 'tarefas';

if (@$tarefas == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}


?>

<style>
.bc-tarefas{display:flow-root;color:#18181b}.bc-task-top,.bc-task-list{background:#fff!important;border-radius:20px;padding:24px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-task-top{display:flex;align-items:center;gap:16px;flex-wrap:wrap}.bc-task-title{display:flex;align-items:center;gap:14px;margin-right:auto}.bc-task-title>i{font-size:34px;color:#ea580c}.bc-task-title h2{font-size:28px;font-weight:750;margin:0;color:#18181b}.bc-task-title small{color:#52525b}.bc-task-add{background:#18181b!important;color:#fff!important;border:0!important;border-radius:10px!important;padding:15px 20px!important;white-space:normal}.bc-task-filters{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px}.bc-task-filters input,.bc-task-filters select{background:white!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important;height:46px!important;width:auto!important;max-width:100%}.bc-tarefas .select2-selection{background:white!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important;min-height:46px}.bc-tarefas .select2-selection__rendered{color:#18181b!important;line-height:44px!important}.bc-tarefas .select2-container{max-width:100%}.bc-tarefas .card-group{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:16px;margin:0!important}.bc-tarefas .card-group>.card{background:white!important;border:0!important;border-radius:18px!important;overflow:hidden;height:auto!important;margin:0!important;box-shadow:0 5px 18px #00000012}.bc-tarefas .card-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c!important;padding:15px!important}.bc-tarefas .card-corpo{background:white!important;padding:18px}.bc-tarefas .card-corpo h5{margin:0;font-size:28px;font-weight:750}.bc-tarefas .card-corpo span{background:transparent!important}.bc-task-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,280px),1fr));gap:20px}.bc-task-card{background:white;border-radius:18px;overflow:hidden;box-shadow:0 5px 20px #00000012}.bc-task-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;padding:22px;display:flex;align-items:center;gap:12px;font-weight:700;overflow-wrap:anywhere}.bc-task-head i{background:#fff7ed;color:#c2410c;padding:14px;border-radius:12px}.bc-task-info{padding:20px;line-height:1.9;color:#18181b}.bc-task-actions{display:flex;gap:8px;flex-wrap:wrap;padding:0 20px 20px}.bc-task-actions .btn:not(.ocultar){display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid currentColor!important;border-radius:10px!important;padding:0!important}.bc-task-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-task-actions .btn-primary-light{background:#fff7df!important;color:#854d0e!important}.bc-task-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-task-actions .btn-success-light{background:#dcfce7!important;color:#166534!important}.bc-task-actions .btn i{color:inherit!important}.bc-task-empty{padding:30px;text-align:center;color:#71717a}.bc-task-empty i{font-size:28px;color:#c2410c;display:block;margin-bottom:10px}
body:has(.bc-tarefas) :is(#modalForm,#modalDados) :is(.modal-content,.modal-body,.modal-footer){background:white!important;color:#18181b!important}body:has(.bc-tarefas) :is(#modalForm,#modalDados) .modal-content{border-radius:18px;overflow:hidden}body:has(.bc-tarefas) :is(#modalForm,#modalDados) .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-tarefas) :is(#modalForm,#modalDados) .modal-title{color:white!important}body:has(.bc-tarefas) #modalForm :is(.form-control,.form-select,.select2-selection){background:white!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important}body:has(.bc-tarefas) #modalForm :is(label,.select2-selection__rendered){color:#18181b!important}body:has(.bc-tarefas) #modalForm .form-control::placeholder{color:#71717a!important}body:has(.bc-tarefas) #modalDados td{background:white!important;color:#18181b!important;border:1px solid #e5e7eb!important}body:has(.bc-tarefas) #modalDados td:first-child{background:#fff7ed!important;color:#9a3412!important}

body:has(.bc-tarefas) .select2-dropdown{background:#fff!important;border:1px solid #dedede!important;border-radius:10px!important;box-shadow:0 6px 20px #0002;overflow:hidden;color:#18181b!important}
body:has(.bc-tarefas) .select2-search--dropdown{background:#fff!important;padding:8px!important}
body:has(.bc-tarefas) .select2-search__field{background:#fff!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:8px!important;outline:none}
body:has(.bc-tarefas) .select2-search__field:focus{border-color:#c2410c!important}
body:has(.bc-tarefas) .select2-results,body:has(.bc-tarefas) .select2-results__options,body:has(.bc-tarefas) .select2-results__option{background:#fff!important;color:#18181b!important}
body:has(.bc-tarefas) .select2-results__option[aria-selected=true],body:has(.bc-tarefas) .select2-results__option--selected{background:#fff1e6!important;color:#9a3412!important}
body:has(.bc-tarefas) .select2-results__option--highlighted,body:has(.bc-tarefas) .select2-results__option--highlighted[aria-selected=true]{background:#c2410c!important;color:#fff!important}
</style>
<div class="bc-tarefas"><div class="bc-task-top"><div class="bc-task-title"><i class="fa fa-calendar"></i><div><h2>Tarefas / Agenda</h2><small>Gerencie suas tarefas e compromissos</small></div></div><button type="button" class="btn bc-task-add" onclick="inserir()"><i class="fa fa-calendar"></i> + Cadastrar Tarefa</button></div>
<div class="justify-content-between">
	<form action="rel/pagar_class.php" target="_blank" method="POST">
		<div class="left-content mt-2">
			<div class="bc-task-filters">

			<div style="display: inline-block; margin-bottom: 10px">
				<input style="height:35px; width:49%; font-size: 13px;" type="date" class="form-control2" name="dataInicial"
					id="dataInicial" value="<?php echo $data_inicio_mes ?>" required onchange="buscar()">
				<input style="height:35px; width:49%; font-size: 13px" type="date" name="dataFinal" id="dataFinal"
					class="form-control2" value="<?php echo $data_final_mes ?>" required onchange="buscar()">
			</div>
			<div style="display: inline-block; margin-bottom: 10px">
					<span class="<?php echo @$lancar_tarefas ?>">
						<select class="form-select sel60 " aria-label="Default select example" name="usuario_selecionado"
							id="usuario_selecionado" style="width:350px;" onchange="buscar()">
							<?php
							if ($nivel_usuario == 'Administrador' || @$lancar_tarefas == '') {
								$query = $pdo->query("SELECT * FROM usuarios where empresa is null or empresa = 0 order by nome asc");
							} else {
								$query = $pdo->query("SELECT * FROM usuarios where id = '$id_usuario' ");
							}
							$res = $query->fetchAll(PDO::FETCH_ASSOC);
							for ($i = 0; $i < @count($res); $i++) {
								foreach ($res[$i] as $key => $value) {
								}
								?>
								<option value="<?php echo $res[$i]['id'] ?>" <?php if ($res[$i]['id'] == $id_usuario) { ?> selected <?php } ?>>
									<?php echo $res[$i]['nome'] ?>
								</option>
							<?php } ?>
						</select>
					</span>
					</div>


			</div><div class="card-group" style="margin-bottom: -30px">
				<div class="card text-center mb-5" style="width: 100%; margin-right: 10px; border-radius: 10px; height:90px">
					<a class="text-white" href="#" onclick="$('#tipo_data_filtro').val('Atrasadas'); buscar(); ">
						<div class="card-header bg-red">
							Tarefas Atrasadas
							<i class="fa fa-external-link pull-right"></i>
						</div>
						<div class="card-corpo">
							<p class="card-text" style="margin-top:-15px;">
							<h5><span class="text-danger" id="tarefas_atrasadas">0</span></h5>
							</p>
						</div>
					</a>
				</div>
				<div class="card text-center mb-5" style="width: 100%; margin-right: 10px; border-radius: 10px; height:90px">
					<a href="#" onclick="$('#tipo_data_filtro').val('Pendentes'); buscar(); ">
						<div class="card-header bg-orange">
							Tarefas Pendentes
							<i class="fa fa-external-link pull-right"></i>
						</div>
						<div class="card-corpo">
							<p class="card-text" style="margin-top:-15px;">
							<h5><span class="text-danger" id="tarefas_pendentes">0</span></h5>
							</p>
						</div>
					</a>
				</div>

				<div class="card text-center mb-5" style="width: 100%; margin-right: 10px; border-radius: 10px; height:90px">
					<a href="#" onclick=" $('#tipo_data_filtro').val('Hoje'); buscar();">
						<div class="card-header" style="background:rgb(0, 154, 201)">
							Tarefas Para Hoje
							<i class="fa fa-external-link pull-right"></i>
						</div>
						<div class="card-corpo">
							<p class="card-text" style="margin-top:-15px;">
							<h5><span style="color:rgb(0, 154, 201)" id="tarefas_hoje">0</span></h5>
							</p>
						</div>
					</a>
				</div>
				<div class="card text-center mb-5" style="width: 100%; margin-right: 10px; border-radius: 10px; height:90px">
					<a href="#" onclick="$('#tipo_data_filtro').val('Concluidas'); buscar();">
						<div class="card-header" style="background: rgb(0, 160, 67);">
							Tarefas Concluidas
							<i class="fa fa-external-link pull-right"></i>
						</div>
						<div class="card-corpo">
							<p class="card-text" style="margin-top:-15px;">
							<h5><span style="color:rgb(0, 160, 67)" class="verde" id="tarefas_concluidas">0</span></h5>
							</p>
						</div>
					</a>
				</div>
			</div>

		</div>
		<input type="hidden" name="tipo_data_filtro" id="tipo_data_filtro">
	</form>

</div>



<div class="bc-task-list" id="listar"></div></div>
<input type="hidden" id="ids">


<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form_tarefas">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-12 mb-2">
							<label>Título</label>
							<input maxlength="255" type="text" class="form-control" id="titulo" name="titulo"
								placeholder="Titulo da Tarefa" required>
						</div>
					</div>
					<div class="row">
						<div class="col-md-12 mb-2">
							<span class="<?php echo @$lancar_tarefas ?>">
								<label>Usuário</label>
								<select class="form-select sel61" aria-label="Default select example" name="usuario_tarefa"
									id="usuario_tarefa" style="width:100%;">
									<?php
									if ($nivel_usuario == 'Administrador' || @$lancar_tarefas == '') {
										$query = $pdo->query("SELECT * FROM usuarios where (empresa = 0 or empresa is null) order by nome asc");
									} else {
										$query = $pdo->query("SELECT * FROM usuarios where id = '$id_usuario' ");
									}
									$res = $query->fetchAll(PDO::FETCH_ASSOC);
									for ($i = 0; $i < @count($res); $i++) {
										foreach ($res[$i] as $key => $value) {
										}
										?>
										<option value="<?php echo $res[$i]['id'] ?>" <?php if ($res[$i]['id'] == $id_usuario) { ?> selected
											<?php } ?>>
											<?php echo $res[$i]['nome'] ?>
										</option>
									<?php } ?>
								</select>
							</span>
						</div>
					</div>
					<div class="row">
						<div class="col-md-6 mb-2">
							<label>Hora</label>
							<input type="time" class="form-control" id="hora" name="hora" placeholder="" required>
						</div>
						<div class="col-md-6 mb-2">
							<label>Data</label>
							<input type="date" class="form-control" id="data_tarefa" name="data" required=""
								value="<?php echo $data_atual ?>">
						</div>
					</div>
					<div class="row">
						<div class="col-md-6 mb-2">
							<label>Hora Alerta</label>
							<input type="time" class="form-control" id="hora_alerta" name="hora_alerta" placeholder="">
						</div>
						<div class="col-md-6 mb-2">
							<label>Prioridade</label>
							<select class="form-select" id="prioridade" name="prioridade">
								<option value="Baixa">Baixa</option>
								<option value="Média">Média</option>
								<option value="Alta">Alta</option>
							</select>
						</div>
					</div>
					<div class="row">
						<div class="col-md-12 mb-2">
							<label>Recorrência</label>
							<select class="form-select" id="recorrencia" name="recorrencia">
								<option value="0">Não Recorrente</option>
								<?php
								$query = $pdo->query("SELECT * from frequencias where empresa = 0 order by id asc");
								$res = $query->fetchAll(PDO::FETCH_ASSOC);
								$linhas = @count($res);
								if ($linhas > 0) {
									for ($i = 0; $i < $linhas; $i++) {
										echo '<option value="' . $res[$i]['dias'] . '">' . $res[$i]['frequencia'] . '</option>';
									}
								} else {
									echo '<option value="0">Cadastre uma Forma de Pagamento</option>';
								}
								?>
							</select>
						</div>
					</div>
					<div class="row">
						<div class="col-md-12 mb-2">
							<label>Descrição</label>
							<input maxlength="255" type="text" class="form-control" id="descricao" name="descricao"
								placeholder="Descrição da tarefa se Houver">
						</div>
					</div>
					<input type="hidden" class="form-control" id="id" name="id">
					<br>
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

<!-- Modal Dados -->
<div class="modal fade" id="modalDados" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_dados"></span></h4>
				<button id="btn-fechar-dados" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>

			<div class="modal-body">

				<div class="row">
					<div class="col-md-12">
						<div class="tile">
							<div class="table-responsive">
								<table id="" class="text-left table table-bordered">
									<tr>
										<td width="20%" class="bg-primary text-white">Usuário</td>
										<td><span id="usuario_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white">Usuário cad</td>
										<td><span id="usuario_lanc_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Data</td>
										<td><span id="data_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Hora</td>
										<td><span id="hora_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Status</td>
										<td><span id="status_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Hora Alerta</td>
										<td><span id="hora_mensagem_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Recorrência</td>
										<td><span id="recorrencia_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Prioridade</td>
										<td><span id="prioridade_dados"></span></td>
									</tr>
									<tr>
										<td class="bg-primary text-white w_150">Descricao</td>
										<td><span id="descricao_dados"></span></td>
									</tr>
								</table>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>



<input type="hidden" id="data_selecionada" value="<?php echo $data_atual ?>">
<input type="hidden" id="array_datas" value="">

<script type="text/javascript">
	$(document).ready(function () {
		$('.sel61').select2({
			dropdownParent: $('#modalForm')
		});
		$('.sel60').select2({
			//dropdownParent: $('#modalForm')
		});
		buscar()
	});
</script>

<script>
	$("#form_tarefas").submit(function () {
		event.preventDefault();
		var formData = new FormData(this);
		$('#btn_salvar').hide();
    $('#btn_carregando').show();
		$.ajax({
			url: 'paginas/' + pag + "/salvar.php",
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem').text('');
				$('#mensagem').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {
					alertsucesso(mensagem)
					$('#btn-fechar').click();
					buscar();
					$('#mensagem').text('')
				} else {
					$('#mensagem').addClass('text-danger')
					$('#mensagem').text(mensagem)
				}
				$('#btn_salvar').show();
            $('#btn_carregando').hide();
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});
</script>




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





<script type="text/javascript">
	function buscar() {
		var filtro = $('#tipo_data_filtro').val();
		var dataInicial = $('#dataInicial').val();
		var dataFinal = $('#dataFinal').val();
		var usuario_selecionado = $('#usuario_selecionado').val();
		listar(filtro, dataInicial, dataFinal, usuario_selecionado)
	}




</script>




<script type="text/javascript">
	// DAR FOCO EM UMA MODAL
	const modalForm = document.getElementById('modalForm')
	const title = document.getElementById('titulo')
	modalForm.addEventListener('shown.bs.modal', () => {
		title.focus()
	})
</script>


<script type="text/javascript">	var pag = "<?= $pag ?>"</script>
<script src="js/ajax.js"></script>