<?php
//verificar se ele tem a permissão de estar nessa página
if (@$categorias == 'ocultar') {
	echo "<script>window.location='../index.php'</script>";
	exit();
}
$pag = 'categorias';
?>

<?php if (in_array(strtolower(trim((string)($url_site ?? $config['url_site'] ?? ''))), ['atacadaodascarnes','atacadao-das-carnes'], true)): ?>
<style>
html body #bc-category-heading,html body #bc-category-heading .card-body {background:#fff!important;border-color:#edcaca!important;color:#242424!important}
html body #bc-category-heading h2,html body #bc-category-heading h2 i {color:var(--ac-dark,#450909)!important}
html body #bc-category-heading .card-body>span {color:#595959!important}
html body #bc-category-toolbar {background:#fff!important;border-color:#edcaca!important}
html body #bc-category-toolbar a.btn.btn-primary {background:var(--ac-red,#b50909)!important;border-color:#b50909!important;color:#fff!important}
html body #bc-category-toolbar a.btn.btn-primary:hover {background:#850707!important;border-color:#850707!important;color:#fff!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .modal-content {background:#fff!important;color:#242424!important;border:1px solid #edcaca!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .modal-header {background:var(--ac-red,#b50909)!important;color:#fff!important;border-color:#850707!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .modal-header :is(h4,span,button) {color:#fff!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .modal-header .btn-close {filter:brightness(0) invert(1);opacity:1}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) :is(.modal-body,.modal-footer) {background:#fff!important;color:#242424!important;border-color:#edcaca!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) label {color:#450909!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) :is(.form-control,.form-select) {background-color:#fff!important;color:#242424!important;border-color:#cbbbbb!important;color-scheme:light}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .form-control::placeholder {color:#666!important;opacity:1}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) :is(.form-control,.form-select):focus {border-color:#b50909!important;box-shadow:0 0 0 .18rem rgba(181,9,9,.16)!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .form-control::file-selector-button {background:#fbe4e4!important;color:#450909!important;border-color:#edcaca!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .btn.btn-primary {background:var(--ac-red,#b50909)!important;color:#fff!important;border-color:#b50909!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais,#modalBordas) .btn.btn-primary:hover {background:#850707!important;border-color:#850707!important}
</style>
<?php endif; ?>

<div id="bc-category-heading" class="card mb-3" style="margin-top:16px;border:1px solid #e2e8f0;border-radius:14px"><div class="card-body d-flex align-items-center flex-wrap gap-3"><h2 class="mb-0" style="font-size:21px;font-weight:600;color:#4e2d20"><i class="fa-solid fa-layer-group me-2"></i>Gestão de Categorias</h2><span style="font-size:12px;color:#795038">Organize as categorias, produtos e opções do cardápio.</span></div></div>
<div id="bc-category-toolbar" class="breadcrumb-header justify-content-between ux-admin-register-toolbar">
	<div class="left-content mt-2">
		<a class="btn ripple btn-primary text-white" onclick="inserir()" type="button"><i class="fe fe-plus me-1"></i> Adicionar <?php echo ucfirst($pag); ?></a>


		<!-- EXCLUIR MULTIPLO -->
		<a class="btn btn-danger" href="#" onclick="deletarSel()" title="Excluir" id="btn-deletar" style="display:none"><i class="fe fe-trash-2"></i> Deletar</a>


	</div>
</div>



<div class="bs-example widget-shadow ux-admin-register-list" style="padding:15px" id="listar">

</div>


<input type="hidden" id="ids">


<!-- MODAL CATEGORIAS-->
<div class="modal fade ux-admin-register-modal" id="modalForm" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-6 needs-validation was-validated">
							<div class="form-group">
								<label>Categoria</label>
								<input type="text" class="form-control" id="nome" name="nome" placeholder="Categoria" required>
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label>Mais Sabores</label>
								<select class="form-select" id="mais_sabores" name="mais_sabores">
									<option value="Não">Não</option>
									<option value="Sim">Sim</option>
								</select>
							</div>
						</div>


						<div class="col-md-3">
							<div class="form-group">
								<label>Delivery</label>
								<select class="form-select" id="delivery" name="delivery">
									<option value="Sim">Sim</option>
									<option value="Não">Não</option>

								</select>
							</div>
						</div>


					</div>


					<div class="row">
						<div class="col-md-12">
							<div class="form-group">
								<label>Descrição</label>
								<input maxlength="255" type="text" class="form-control" id="descricao" name="descricao" placeholder="Pequena Descrição">
							</div>
						</div>



					</div>



					<div class="row">
						<div class="col-md-8">
							<div class="form-group">
								<label>Foto</label>
								<input class="form-control" type="file" name="foto" onChange="carregarImg();" id="foto">
							</div>
						</div>
						<div class="col-md-4">
							<div id="divImg">
								<img src="images/<?php echo $pag ?>/sem-foto.jpg" width="80px" id="target">
							</div>
						</div>

					</div>



					<div class="row"><div class="col-md-6"><div class="form-group"><label for="grupos_adicionais">Habilitar grupos de adicionais?</label><select class="form-select" name="grupos_adicionais" id="grupos_adicionais"><option value="Não">Não</option><option value="Sim">Sim</option></select></div></div></div>
<input type="hidden" name="id" id="id">

					<br>
					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>

				<div class="modal-footer">
					<button type="submit" class="btn btn-primary" id="btn_salvar">Salvar<i class="fa fa-check ms-2"></i></button>
					<button class="btn btn-primary" type="button" id="btn_carregando" style="display: none">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
					</button>
				</div>
			</form>


		</div>
	</div>
</div>





<?php if (!in_array(strtolower(trim((string)($url_site ?? $config['url_site'] ?? ''))), ['atacadaodascarnes','atacadao-das-carnes'], true)): ?>
<style>
html body :is(#modalForm,#modalVariacoes,#modalAdicionais) .modal-content {border-radius:14px!important;overflow:hidden}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais) .modal-header {background:#543126!important;color:#fff!important;border-color:#543126!important;border-radius:13px 13px 0 0!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais) .modal-body {border-radius:0 0 13px 13px!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais) .modal-header :is(h4,span,button) {color:#fff!important}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais) .modal-header .btn-close {filter:brightness(0) invert(1);opacity:1}
html body :is(#modalForm,#modalVariacoes,#modalAdicionais) .form-control::placeholder {color:#88766a!important;opacity:1}
</style>
<?php endif; ?>
<!-- Modal Variações-->
<div class="modal fade" id="modalVariacoes" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_nome_var"></span> - Variações</h4>
				<button id="btn-fechar-var" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>

			<div class="modal-body">
				<form id="form-var">


					<div class="row">
						<div class="col-md-3">
							<div class="form-group">
								<label>Sigla</label>
								<input maxlength="5" type="text" class="form-control" id="sigla" name="sigla" placeholder="P / M / G">
							</div>
						</div>

						<div class="col-md-6">
							<div class="form-group">
								<label>Nome</label>
								<input maxlength="35" type="text" class="form-control" id="nome_var" name="nome" placeholder="Pequena / Média /Grande ..." required>
							</div>
						</div>

						<div class="col-md-3">
							<div class="form-group">
								<label>Máx Sabores</label>
								<input type="number" class="form-control" id="sabores" name="sabores" value="0" placeholder="1">
							</div>
						</div>


					</div>

					<div class="row">

						<div class="col-md-9">
							<div class="form-group">
								<label>Descrição</label>
								<input maxlength="50" type="text" class="form-control" id="descricao_var" name="descricao" placeholder="8 Fatias">
							</div>
						</div>

						<div class="col-md-3" style="margin-top: 25px">
							<button id="btn_var" type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i></button>

						</div>
					</div>

					<input type="hidden" id="id_var" name="id">
					<input type="hidden" id="id_var_editar" name="id_var_editar">

				</form>

				<br>
				<small>
					<div id="mensagem-var" align="center"></div>
				</small>


				<hr>
				<div id="listar-var"></div>
			</div>


		</div>
	</div>
</div>






<!-- Modal Adicionais-->
<div class="modal fade" id="modalAdicionais" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_nome_adc"></span> - Adicionais</h4>
				<button id="btn-fechar-adc" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>

			<div class="modal-body">
				<style>#modalAdicionais .bc-adc-fields .form-group{margin-bottom:0!important} #modalAdicionais .bc-adc-fields :is(.form-control,.form-select,#btn_editar_adc){height:48px!important;min-height:48px!important} #modalAdicionais .bc-adc-fields label{display:block;margin-bottom:6px} @media(max-width:767px){#modalAdicionais #btn_editar_adc{width:100%}}</style>
<form id="bc-regras-grupos" class="border rounded-3 p-3 mb-3" style="display:none">
<h5>Limites de seleção por grupo</h5>
<p class="small">Mínimo 0 = opcional. Máximo vazio = sem limite adicional. Regras específicas do produto continuam válidas.</p>
<div class="row g-2 mb-2 align-items-center"><div class="col-12 col-md-4"><strong>Adicionais</strong></div><div class="col-6 col-md-4"><label for="bc_adicional_min">Mínimo</label><input class="form-control" type="number" min="0" max="65535" required value="0" name="adicional_min" id="bc_adicional_min"></div><div class="col-6 col-md-4"><label for="bc_adicional_max">Máximo</label><input class="form-control" type="number" min="0" max="65535" placeholder="Sem limite" name="adicional_max" id="bc_adicional_max"></div></div>
<div class="row g-2 mb-2 align-items-center"><div class="col-12 col-md-4"><strong>Opcionais</strong></div><div class="col-6 col-md-4"><label for="bc_opcional_min">Mínimo</label><input class="form-control" type="number" min="0" max="65535" required value="0" name="opcional_min" id="bc_opcional_min"></div><div class="col-6 col-md-4"><label for="bc_opcional_max">Máximo</label><input class="form-control" type="number" min="0" max="65535" placeholder="Sem limite" name="opcional_max" id="bc_opcional_max"></div></div>
<div class="row g-2 mb-2 align-items-center"><div class="col-12 col-md-4"><strong>Proteínas</strong></div><div class="col-6 col-md-4"><label for="bc_proteina_min">Mínimo</label><input class="form-control" type="number" min="0" max="65535" required value="0" name="proteina_min" id="bc_proteina_min"></div><div class="col-6 col-md-4"><label for="bc_proteina_max">Máximo</label><input class="form-control" type="number" min="0" max="65535" placeholder="Sem limite" name="proteina_max" id="bc_proteina_max"></div></div>
<button class="btn btn-primary mt-2" type="submit" disabled>Salvar limites</button><div id="bc-regras-msg" role="status" class="mt-2"></div>
</form>
<form id="form-adc">

					<div class="row g-3 align-items-end bc-adc-fields">

						<div class="col-12 col-md">
							<div class="form-group">
								<label for="nome_adc">Nome</label>
<input maxlength="50" type="text" class="form-control" id="nome_adc" name="nome" placeholder="Nome" required>
							</div>
						</div>

						<div class="col-6 col-md-3">
							<div class="form-group">
								<label for="valor_adc">Valor</label>
<input maxlength="50" type="text" class="form-control" id="valor_adc" name="valor" placeholder="Valor" required>
							</div>
						</div>

						<div class="col-6 col-md-3" id="grupo-tipo-adc" style="display:none">
							<div class="form-group">
								<label for="tipo_adc">Tipo</label>
								<select class="form-select" name="tipo" id="tipo_adc">
									<option value="adicional">Adicional</option>
									<option value="opcional">Opcional</option>
									<option value="proteina">Proteína</option>
								</select>
							</div>
							</div><div class="col-12 col-md-auto">
<button id="btn_editar_adc" type="submit" class="btn btn-primary">Salvar</button>

						</div>
					</div>

					<input type="hidden" id="id_adc" name="id">
					<input type="hidden" id="id_adc_editar" name="id_adc_editar">

				</form>

				<br>
				<small>
					<div id="mensagem-adc" align="center"></div>
				</small>



				<div id="listar-adc"></div>
			</div>


		</div>
	</div>
</div>








<!-- Modal Bordas-->
<div class="modal fade" id="modalBordas" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_nome_bordas"></span> - Bordas</h4>
				<button id="btn-fechar-bordas" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>

			<div class="modal-body">
				<form id="form-bordas">



					<div class="row">

						<div class="col-md-5">
							<div class="form-group">
								<input maxlength="50" type="text" class="form-control" id="nome_bordas" name="nome" placeholder="Nome" required>
							</div>
						</div>

						<div class="col-md-4">
							<div class="form-group">
								<input maxlength="50" type="text" class="form-control" id="valor_bordas" name="valor" placeholder="Valor" required>
							</div>
						</div>

						<div class="col-md-3">
							<button id="btn_borda" type="submit" class="btn btn-primary">Salvar</button>

						</div>
					</div>

					<input type="hidden" id="id_bordas" name="id">
					<input type="hidden" id="id_borda_editar" name="id_borda_editar">

				</form>

				<br>
				<small>
					<div id="mensagem-bordas" align="center"></div>
				</small>



				<div id="listar-bordas"></div>
			</div>


		</div>
	</div>
</div>



<script type="text/javascript">
	var pag = "<?= $pag ?>"
	window.lojaRainhaTapiocas = <?= json_encode(($url_site ?? "") === "rainhadastapiocas") ?>;
</script>
<script src="js/ajax.js"></script>



<script type="text/javascript">
	function carregarImg() {
		var target = document.getElementById('target');
		var file = document.querySelector("#foto").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}



	function excluirVar(id) {
		var id_var = $('#id_var').val()
		$.ajax({
			url: 'paginas/' + pag + "/excluir-variacoes.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "text",

			success: function(mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					listarVariacoes(id_var);
				} else {
					$('#mensagem-excluir-var').addClass('text-danger')
					$('#mensagem-excluir-var').text(mensagem)
				}

			},

		});
	}


	function listarVariacoes(id) {
		$.ajax({
			url: 'paginas/' + pag + "/listar-variacoes.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "html",

			success: function(result) {
				$("#listar-var").html(result);
				$('#mensagem-excluir-var').text('');
			}
		});
	}


	$("#form-var").submit(function() {

		var id_var = $('#id_var').val()

		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: 'paginas/' + pag + "/inserir-variacoes.php",
			type: 'POST',
			data: formData,

			success: function(mensagem) {
				$('#mensagem-var').text('');
				$('#mensagem-var').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {

					//$('#btn-fechar-var').click();
					listarVariacoes(id_var);
					limparCamposVar();

				} else {

					$('#mensagem-var').addClass('text-danger')
					$('#mensagem-var').text(mensagem)
				}


			},

			cache: false,
			contentType: false,
			processData: false,

		});

	});
</script>







<script type="text/javascript">
	$("#form-adc").submit(function() {

		var id_adc = $('#id_adc').val()

		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: 'paginas/' + pag + "/inserir-adicionais.php",
			type: 'POST',
			data: formData,

			success: function(mensagem) {
				$('#mensagem-adc').text('');
				$('#mensagem-adc').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {

					//$('#btn-fechar-var').click();
					listarAdicionais(id_adc);
					limparCamposAdc();

				} else {

					$('#mensagem-adc').addClass('text-danger')
					$('#mensagem-adc').text(mensagem)
				}


			},

			cache: false,
			contentType: false,
			processData: false,

		});

	});
</script>


<script type="text/javascript">
	function limparCamposAdc() {

		$('#nome_adc').val('');
        $('#id_adc_editar').val('');
        $('#btn_editar_adc').text('Salvar');
		$('#valor_adc').val('');
		$('#tipo_adc').val('adicional').trigger('change');

	}

	function limparCamposVar() {

		$('#nome_var').val('');
		$('#sigla').val('');
		$('#descricao_var').val('');
		$('#sabores').val('');
		$('#id_var_editar').val('');
		$('#btn_var').text('Salvar');

	}





	function bcCarregarRegras(id, habilitado){
 var form=$('#bc-regras-grupos');
 form.hide().find('button').prop('disabled',true);
 form.removeData('token').data('categoria',String(id));
 if(!habilitado)return;
 form.show();$('#bc-regras-msg').text('Carregando...');
 $.post('paginas/categorias/regras-grupos.php',{id:id},null,'json').done(function(r){
 if(String($('#id_adc').val())!==String(id)||form.data('categoria')!==String(id))return;
 Object.keys(r.regras).forEach(function(t){$('#bc_'+t+'_min').val(r.regras[t].quantidade_minima);$('#bc_'+t+'_max').val(r.regras[t].quantidade_maxima===null?'':r.regras[t].quantidade_maxima);});
 form.data('token',r.token).find('button').prop('disabled',false);$('#bc-regras-msg').text('');
 }).fail(function(x){if(form.data('categoria')===String(id))$('#bc-regras-msg').text(x.responseJSON?.erro||'Erro ao carregar regras.');});
}
$('#bc-regras-grupos').on('submit',function(e){
 e.preventDefault();var form=$(this),id=form.data('categoria');
 if(!form.data('token')||String($('#id_adc').val())!==id)return;
 var dados=form.serializeArray();dados.push({name:'id',value:id},{name:'acao',value:'salvar'},{name:'token',value:form.data('token')});
 form.find('button').prop('disabled',true);
 $.post('paginas/categorias/regras-grupos.php',dados,null,'json').done(function(){if(form.data('categoria')===id)$('#bc-regras-msg').text('Limites salvos com sucesso.');}).fail(function(x){if(form.data('categoria')===id)$('#bc-regras-msg').text(x.responseJSON?.erro||'Erro ao salvar regras.');}).always(function(){if(form.data('categoria')===id)form.find('button').prop('disabled',false);});
});
function listarAdicionais(id) {
        $('#bc-regras-grupos').hide().removeData('token').find('button').prop('disabled',true);
		$('#grupo-tipo-adc').toggle(window.categoriaSalgadaRainha === true);
		$.ajax({
			url: 'paginas/' + pag + "/listar-adicionais.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "html",

			success: function(result) {
				$("#listar-adc").html(result);
                var grupos = $('#listar-adc [data-grupos-adicionais]').attr('data-grupos-adicionais');
                window.categoriaSalgadaRainha = grupos === 'Sim';
                bcCarregarRegras(id, window.categoriaSalgadaRainha);
                $('#grupo-tipo-adc').toggle(window.categoriaSalgadaRainha);
                if (!window.categoriaSalgadaRainha) $('#tipo_adc').val('adicional').trigger('change');
				$('#mensagem-excluir-adc').text('');
			}
		});
	}





	function excluirAdc(id) {
		var id_adc = $('#id_adc').val()
		$.ajax({
			url: 'paginas/' + pag + "/excluir-adicionais.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "text",

			success: function(mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					listarAdicionais(id_adc);
				} else {
					$('#mensagem-excluir-adc').addClass('text-danger')
					$('#mensagem-excluir-adc').text(mensagem)
				}

			},

		});
	}




	function ativarAdc(id, acao) {
		var id_adc = $('#id_adc').val()
		$.ajax({
			url: 'paginas/' + pag + "/mudar-status-adc.php",
			method: 'POST',
			data: {
				id,
				acao
			},
			dataType: "text",

			success: function(mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarAdicionais(id_adc);
				} else {
					$('#mensagem-excluir-adc').addClass('text-danger')
					$('#mensagem-excluir-adc').text(mensagem)
				}

			},

		});
	}
</script>







<script type="text/javascript">
	$("#form-bordas").submit(function() {

		var id_bordas = $('#id_bordas').val()

		event.preventDefault();
		var formData = new FormData(this);

		$.ajax({
			url: 'paginas/' + pag + "/inserir-bordas.php",
			type: 'POST',
			data: formData,

			success: function(mensagem) {
				$('#mensagem-bordas').text('');
				$('#mensagem-bordas').removeClass()
				if (mensagem.trim() == "Salvo com Sucesso") {

					//$('#btn-fechar-var').click();
					listarBordas(id_bordas);
					limparCamposBordas();

				} else {

					$('#mensagem-bordas').addClass('text-danger')
					$('#mensagem-bordas').text(mensagem)
				}


			},

			cache: false,
			contentType: false,
			processData: false,

		});

	});
</script>


<script type="text/javascript">
	function limparCamposBordas() {

		$('#nome_bordas').val('');
		$('#valor_bordas').val('');


		$('#id_borda_editar').val('');
		$('#btn_borda').text('Salvar');


	}


	function listarBordas(id) {
		$.ajax({
			url: 'paginas/' + pag + "/listar-bordas.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "html",

			success: function(result) {
				$("#listar-bordas").html(result);
				$('#mensagem-excluir-bordas').text('');
			}
		});
	}





	function excluirBordas(id) {
		var id_bordas = $('#id_bordas').val()
		$.ajax({
			url: 'paginas/' + pag + "/excluir-bordas.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "text",

			success: function(mensagem) {
				if (mensagem.trim() == "Excluído com Sucesso") {
					listarBordas(id_bordas);
				} else {
					$('#mensagem-excluir-bordas').addClass('text-danger')
					$('#mensagem-excluir-bordas').text(mensagem)
				}

			},

		});
	}




	function ativarBordas(id, acao) {
		var id_bordas = $('#id_bordas').val()
		$.ajax({
			url: 'paginas/' + pag + "/mudar-status-bordas.php",
			method: 'POST',
			data: {
				id,
				acao
			},
			dataType: "text",

			success: function(mensagem) {
				if (mensagem.trim() == "Alterado com Sucesso") {
					listarBordas(id_bordas);
				} else {
					$('#mensagem-excluir-bordas').addClass('text-danger')
					$('#mensagem-excluir-bordas').text(mensagem)
				}

			},

		});
	}



	// Opcionais são retiradas gratuitas: o painel não permite atribuir cobrança.
	$('#tipo_adc').on('change', function () {
		var retirar = $(this).val() === 'opcional';
		if (retirar) $('#valor_adc').val('0,00');
		$('#valor_adc').prop('readonly', retirar);
	});

	function editarAdc(id, nome, valor, tipo) {
		$('#nome_adc').val(nome);
		$('#valor_adc').val(valor);
		$('#tipo_adc').val(tipo || 'adicional').trigger('change');
		$('#id_adc_editar').val(id);

		$('#btn_editar_adc').text('Editar');

	}
</script>