<?php

$pag = 'caixas';

//verificar se ele tem a permissão de estar nessa página
if (@$caixas == 'ocultar') {
	echo "<script>window.location='../index.php'</script>";
	exit();
}

?>


<style>
.bc-caixas{display:flow-root;color:#18181b}.bc-caixas-top,.bc-caixas-list{background:#fff!important;border-radius:20px;padding:24px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-caixas-top{display:flex;align-items:center;gap:20px;flex-wrap:wrap}.bc-caixas-title{display:flex;align-items:center;gap:14px;margin-right:auto}.bc-caixas-title>i{font-size:34px;color:#ea580c}.bc-caixas-title h2{font-size:28px;font-weight:750;color:#18181b;margin:0}.bc-caixas-title small{color:#52525b}.bc-caixas .bc-add{background:#18181b!important;color:#fff!important;border-radius:10px;padding:12px 18px;min-height:48px;white-space:nowrap}.bc-caixas-filters{display:flex;align-items:end;gap:14px;flex-wrap:wrap;width:100%;margin:0}.bc-caixas-filters label{display:block;color:#52525b;margin-bottom:5px}.bc-caixas-filters .bc-operator{flex:1;min-width:200px}.bc-caixas .form-control,.bc-caixas .form-select,.bc-caixas .select2-selection{background:#fff!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important;min-height:48px}.bc-caixas .select2-selection__rendered{color:#18181b!important;line-height:46px!important}.bc-caixas .select2-selection__arrow{height:46px!important}.bc-caixas .bc-pdf{min-height:48px;border-radius:10px;padding:12px 18px}.bc-caixas #listar{color:#18181b!important;overflow-x:auto}.bc-caixas #tabela th{background:#18181b!important;color:white!important}.bc-caixas #tabela td{background:white!important;color:#18181b;border-color:#eee!important}.bc-caixas #tabela td.text-danger{color:#b91c1c!important}.bc-caixas #tabela td.verde{color:#15803d!important}.bc-caixas #tabela .btn{border-radius:9px!important;width:38px;height:38px;padding:8px!important}.bc-caixas #tabela .btn.ocultar{display:none!important}.bc-caixas #tabela .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-caixas #tabela .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-caixas #tabela .btn-success-light{background:#dcfce7!important;color:#166534!important}.bc-caixas #tabela .btn-dark-light{background:#f4f4f5!important;color:#18181b!important}.bc-caixas #tabela .btn{border:1px solid currentColor!important}.bc-caixas .dataTables_wrapper label,.bc-caixas .dataTables_info{color:#18181b!important}.bc-caixas .dataTables_wrapper input,.bc-caixas .dataTables_wrapper select{background:white!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:8px!important}
body:has(.bc-caixas) :is(#modalForm,#modalFechar,#modalSangria) :is(.modal-content,.modal-body,.modal-footer){background:#fff!important;color:#18181b!important}body:has(.bc-caixas) :is(#modalForm,#modalFechar,#modalSangria) .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-caixas) :is(#modalForm,#modalFechar,#modalSangria) .modal-title{color:white!important}body:has(.bc-caixas) :is(#modalForm,#modalFechar,#modalSangria) :is(.form-control,.form-select,.select2-selection){background:white!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important}body:has(.bc-caixas) :is(#modalForm,#modalFechar,#modalSangria) .input-group-text{border:0!important;background:#fff7ed!important;color:#c2410c!important}
@media(max-width:600px){.bc-caixas-top,.bc-caixas-list{padding:16px}.bc-caixas-filters>div,.bc-caixas .bc-add,.bc-caixas .bc-pdf{width:100%}}
</style>
<div class="bc-caixas">
<div class="bc-caixas-top"><div class="bc-caixas-title"><i class="fa fa-briefcase"></i><div><h2>Caixas</h2><small>Gerencie a abertura, fechamento e movimentação dos caixas</small></div></div><button onclick="inserir()" type="button" class="btn bc-add"><i class="fa fa-plus me-2"></i>Abrir Caixa</button>
<form class="bc-caixas-filters" action="rel/caixas_class.php" method="post" target="_blank">
<div><label for="data-inicial">Data inicial</label><input type="date" class="form-control" name="dataInicial" id="data-inicial" value="<?php echo date('Y-m-d') ?>" required onchange="buscar()"></div>
<div><label for="data-final">Data final</label><input type="date" class="form-control" name="dataFinal" id="data-final" value="<?php echo date('Y-m-d') ?>" required onchange="buscar()"></div>
<div class="bc-operator"><label for="status-busca">Operador</label><select class="form-select sel50"  name="operador" id="status-busca" style="width:100%" onchange="buscar()">
						<?php
				if ($nivel_usuario == 'Administrador' || $nivel_usuario == 'Gerente') {
					$query = $pdo->query("SELECT * FROM usuarios where nivel != 'Cliente' and acessar_painel != 'Não' and (empresa = 0 or empresa is null) order by id desc");
					echo '<option value="">Selecionar Operador</option>';
				} else {
					$query = $pdo->query("SELECT * FROM usuarios where id = '$id_usuario' and (empresa = 0 or empresa is null) ");
				}
				$res = $query->fetchAll(PDO::FETCH_ASSOC);
				for ($i = 0; $i < @count($res); $i++) {
					foreach ($res[$i] as $key => $value) {
					}
					?>
					<option value="<?php echo $res[$i]['id'] ?>"><?php echo $res[$i]['nome'] ?> </option>
				<?php } ?>
			</select></div>
<button type="submit" class="btn btn-danger bc-pdf"><i class="fa fa-file-pdf-o me-2"></i>Gerar PDF</button>
</form></div><div class="bc-caixas-list"><div id="listar"></div></div></div>
<input type="hidden" id="ids">


<!-- Modal -->
<div class="modal fade" id="modalForm" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
	aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" id="form-contas">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-5">
							<div class="form-group">
								<label>Operador</label>
								<select class="form-select sel5" aria-label="Default select example" name="operador" id="operador" style="width:100%" required>
									<?php
									if ($nivel_usuario == 'Administrador' || $nivel_usuario == 'Gerente') {
										$query = $pdo->query("SELECT * FROM usuarios where nivel != 'Cliente' and (empresa = 0 or empresa is null) order by id desc");
										echo '<option value="">Selecionar Operador</option>';
									} else {
										$query = $pdo->query("SELECT * FROM usuarios where id = '$id_usuario' and (empresa = 0 or empresa is null) ");
									}
									$res = $query->fetchAll(PDO::FETCH_ASSOC);
									for ($i = 0; $i < @count($res); $i++) {
										foreach ($res[$i] as $key => $value) {
										}
										?>
										<option value="<?php echo $res[$i]['id'] ?>" <?php if ($res[$i]['id'] == $id_usuario) { ?> selected <?php } ?>>
											<?php echo $res[$i]['nome'] ?> </option>
									<?php } ?>
								</select>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label>Valor Abertura</label>
								<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text">R$</span>
								</div>
								<input type="text" class="form-control" name="valor_abertura" id="valor_abertura" onKeyup="mascaraMoeda(this)" required>
								</div>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Data Abertura</label>
								<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text"><i class="fa-regular fa-calendar"></i></span>
								</div>
								<input type="date" class="form-control" name="data_abertura" id="data_abertura"
									value="<?php echo date('Y-m-d') ?>" required>
									</div>
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-10">
							<div class="form-group">
								<label>Observações</label>
								<input type="text" class="form-control" name="obs" id="obs" placeholder="Observações" value="">
							</div>
						</div>
						<div class="col-md-2" style="margin-top: 25px">
							<button type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i>
							</button>
							<button class="btn btn-primary" type="button" id="btn_carregando">
								<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
							</button>
						</div>
					</div>
					<br>
					<input type="hidden" name="id" id="id">
					<small>
						<div id="mensagem" align="center" class="mt-3"></div>
					</small>
				</div>
			</form>
		</div>
	</div>
</div>




<!-- Modal Fechamento-->
<div class="modal fade" id="modalFechar" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
	aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="tituloModalFechar"></span></h4>
				<button id="btn-fechar_fechamento" aria-label="Close" class="btn-close" data-bs-dismiss="modal"
					type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" id="form-fechamento">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-5">
							<label>Operador</label>
							<input type="text" class="form-control" name="nome_operador" id="nome_operador" readonly="">
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label>Valor Abertura</label>
								<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text">R$</span>
								</div>
								<input type="text" class="form-control" name="valor_abertura_fechar" id="valor_abertura_fechar"	readonly="">
								</div>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Valor Fechamento</label>
								<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text">R$</span>
								</div>
								<input type="text" class="form-control" name="total_caixa_fechar" id="total_caixa_fechar" onKeyup="mascaraMoeda(this)" required>
								</div>
							</div>
						</div>
					</div>
					<input type="hidden" name="id" id="id_fechar">
					<small>
						<div id="mensagem_fechar" align="center" class="mt-3"></div>
					</small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i></button>
				</div>
			</form>
		</div>
	</div>
</div>



<!-- Modal Sangria-->
<div class="modal fade" id="modalSangria" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel"
	aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="tituloModalSangria"></span></h4>
				<button id="btn-fechar_sangria" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" id="form-sangria">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-5">
							<label>Operador</label>
							<input type="text" class="form-control" name="nome_operador_sangria" id="nome_operador_sangria"
								readonly="">
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Valor Sangria</label>
								<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text">R$</span>
								</div>
								<input type="text" class="form-control" name="valor_sangria" id="valor_sangria" value="0,00" onKeyup="mascaraMoeda(this)" placeholder="0,00">
									</div>
							</div>
						</div>
						<div class="col-md-3" style="margin-top: 25px">
							<div class="form-group">
								<button type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i></button>
							</div>
						</div>
					</div>
					<input type="hidden" name="id" id="id_sangria">
					<small>
						<div id="mensagem_sangria" align="center" class="mt-3"></div>
					</small>
				</div>
			</form>
		</div>
	</div>
</div>



<script type="text/javascript">
	$(document).ready(function () {
		$('.sel5').select2({
			dropdownParent: $('#modalForm')
		});
	});

</script>



<script type="text/javascript">
	$(document).ready(function () {
		$('.sel3').select2({
			dropdownParent: $('#modalParcelar')
		});
	});
</script>


<script type="text/javascript">
	$(document).ready(function () {
		$('.sel4').select2({
			dropdownParent: $('#modalBaixar')
		});
	});
</script>

<script type="text/javascript">
	$(document).ready(function () {
		$('.sel50').select2({
			//dropdownParent: $('#modalBaixar')
		});
	});
</script>

<script type="text/javascript">
	function buscar() {
		var dataInicial = $("#data-inicial").val();
		var dataFinal = $("#data-final").val();
		var operador = $("#status-busca").val();
		listar(dataInicial, dataFinal, operador);
	}
</script>



<script type="text/javascript">
	$("#form-contas").submit(function () {
		event.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: 'paginas/' + pag + "/inserir.php",
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem').text('');
				$('#mensagem').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {
					$('#btn-fechar').click();
					buscar()
				} else {
					$('#mensagem').addClass('text-danger')
					$('#mensagem').text(mensagem)
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});
</script>



<script type="text/javascript">
	function excluir_conta(id) {
		$('#mensagem-excluir').text('Excluindo...')
		$.ajax({
			url: 'paginas/' + pag + "/excluir.php",
			method: 'POST',
			data: { id },
			dataType: "html",
			success: function (mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					buscar();
				} else {
					$('#mensagem-excluir').addClass('text-danger')
					$('#mensagem-excluir').text(mensagem)
				}
			}
		});
	}
</script>



<script type="text/javascript">

	$("#form-fechamento").submit(function () {
		event.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: 'paginas/' + pag + "/fechar.php",
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem_fechar').text('');
				$('#mensagem-excluir').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {
					$('#btn-fechar_fechamento').click();
					buscar()
				} else {
					$('#mensagem_fechar').addClass('text-danger')
					$('#mensagem-excluir').text(mensagem)
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});
</script>


<script type="text/javascript">
	$("#form-sangria").submit(function () {
		event.preventDefault();
		var formData = new FormData(this);
		$.ajax({
			url: 'paginas/' + pag + "/sangria.php",
			type: 'POST',
			data: formData,
			success: function (mensagem) {
				$('#mensagem_sangria').text('');
				$('#mensagem-excluir').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {
					$('#btn-fechar_sangria').click();
					buscar()
				} else {
					$('#mensagem_sangria').addClass('text-danger')
					$('#mensagem-excluir').text(mensagem)
				}
			},
			cache: false,
			contentType: false,
			processData: false,
		});
	});
</script>


<script type="text/javascript">var pag = "<?= $pag ?>"</script>
<script src="js/ajax.js"></script>
