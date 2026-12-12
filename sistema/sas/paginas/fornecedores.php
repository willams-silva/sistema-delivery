<?php
$pag = 'fornecedores';

//verificar se ele tem a permissão de estar nessa página
if (@$fornecedores == 'ocultar') {
	echo "<script>window.location='index.php'</script>";
	exit();
}
?>
<style>
html body .main-content:has(.bc-supplier-top),html body .main-content:has(.bc-supplier-top) .main-container{background:#F4F4F5!important}
.bc-supplier-top{display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;background:white!important;border-radius:20px;padding:20px;margin:24px 0!important;color:#18181B}
.bc-supplier-title{display:flex;align-items:center;gap:14px;flex:1}.bc-supplier-title>i{font-size:34px;color:#EA580C}.bc-supplier-title h2{font-size:28px;font-weight:750;margin:0;color:#18181B}.bc-supplier-title small{color:#52525B}
.bc-supplier-top .bc-supplier-create{background:#18181B!important;color:white!important;border-color:#18181B!important;border-radius:10px;padding:12px 16px}
#bc-supplier-search{border:1px solid #EA580C;border-radius:10px;padding:12px 14px;background:white;color:#18181B;width:min(100%,300px)}
html body .card:has(#bc-supplier-grid),html body #listar:has(#bc-supplier-grid){background:white!important;border:0!important;border-radius:20px!important;color:#18181B!important}
#bc-supplier-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:22px}
.bc-supplier-tile{display:flex;flex-direction:column;min-width:0;background:white;border-radius:20px;overflow:hidden;box-shadow:0 8px 24px #0002;color:#18181B}
.bc-supplier-head{display:flex;align-items:center;gap:14px;padding:18px;background:linear-gradient(125deg,#18181B 65%,#C2410C);color:white}.bc-supplier-head .bc-supplier-avatar{width:62px!important;height:62px!important;object-fit:contain;background:white;border-radius:12px!important;display:grid;place-items:center;color:#C2410C;font-size:28px}.bc-supplier-head strong{overflow-wrap:anywhere;color:white}
.bc-supplier-body{padding:18px;flex:1;display:flex;flex-direction:column;gap:12px}.bc-supplier-details{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;font-weight:500}.bc-supplier-details>div{min-width:0;overflow-wrap:anywhere}.bc-supplier-email{display:flex;align-items:center;gap:5px}.bc-supplier-email span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.bc-supplier-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:auto}.bc-supplier-actions a{min-width:34px;min-height:34px;display:inline-flex;align-items:center;justify-content:center}.bc-supplier-tile[hidden]{display:none!important}#bc-supplier-count{margin-top:18px;color:#52525B}
@media(max-width:1200px){#bc-supplier-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:700px){#bc-supplier-grid{grid-template-columns:1fr}.bc-supplier-details{grid-template-columns:1fr}}
</style><style id="bc-supplier-form-theme">
html body .bc-supplier-container,html body .bc-supplier-container #listar{background:#fff!important;border:0!important;border-radius:20px!important;color:#18181b!important}
html body :is(#modalDados,#modalArquivos) .modal-content{background:#fff!important;color:#18181b!important;border:0!important;border-radius:20px!important;overflow:hidden}html body :is(#modalDados,#modalArquivos) .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c!important}html body :is(#modalDados,#modalArquivos) .modal-body{background:white!important;color:#18181b!important}html body #modalDados td{background:white!important;color:#18181b!important;border-color:#e4e4e7!important}html body #modalDados td:first-child{background:#fff4e8!important;font-weight:600}html body #modalArquivos label{color:#18181b!important}html body #modalArquivos .form-control{background:white!important;color:#18181b!important;border-radius:10px!important}html body #modalArquivos #target-arquivos{border-radius:14px!important}

html body #modalForm .modal-content{background:#fff!important;color:#18181b!important;border:0!important;border-radius:20px!important;overflow:hidden}
html body #modalForm .modal-header{background:#18181b!important;color:#fff!important;border-bottom:2px solid #ea580c!important;padding:18px 22px}
html body #modalForm .modal-title{color:#fff!important}
html body #modalForm .modal-body,html body #modalForm .modal-footer{background:#fff!important;color:#18181b!important}
html body #modalForm .modal-body{padding:24px!important}
html body #modalForm label{color:#27272a!important;font-weight:600;margin-bottom:8px}
html body #modalForm .form-control,html body #modalForm .form-select{background-color:#fff!important;color:#18181b!important;border:1px solid #d4d4d8;border-radius:10px!important;min-height:42px;color-scheme:light}
html body #modalForm .form-control::placeholder{color:#71717a!important}
html body #modalForm .form-control:focus,html body #modalForm .form-select:focus{border-color:#ea580c!important;box-shadow:0 0 0 3px #ea580c22!important}
html body #modalForm .input-group{display:flex;align-items:stretch;gap:8px;flex-wrap:nowrap}
html body #modalForm .input-group-prepend{display:flex;margin:0!important}
html body #modalForm .input-group-text{background:#fff4e8!important;color:#c2410c!important;border:1px solid #fed7aa!important;border-radius:10px!important;min-width:42px;justify-content:center}
html body #modalForm .input-group>.form-control{margin:0!important;min-width:0}
html body #modalForm .modal-footer{border-color:#e4e4e7!important}
html body #modalForm .modal-footer .btn-primary{background:#c2410c!important;border-color:#c2410c!important;color:white!important;border-radius:10px!important}
html body #modalForm #target{border-radius:14px!important;object-fit:contain;max-width:100%}
html body #modalForm .btn-close{filter:brightness(0) invert(1)}
</style><style id="bc-supplier-header-alignment">
html body .main-content.app-content:has(.bc-supplier-top),html body .main-content.app-content:has(.bc-supplier-top)>.main-container,html body .main-content.app-content:has(.bc-supplier-top)>.main-container>.container-fluid{background:#F4F4F5!important;background-image:none!important}
html body .main-content:has(.bc-supplier-top) .container-fluid{display:flow-root;background:#F4F4F5!important;background-image:none!important}
html body .bc-supplier-title{align-items:flex-start!important}
html body .bc-supplier-title>i{display:flex;align-items:center;justify-content:center;min-width:38px;height:34px;line-height:1;margin-top:0}
html body .bc-supplier-title h2{line-height:34px;margin:0}
</style>
<div class="breadcrumb-header bc-supplier-top"><div class="bc-supplier-title"><i class="fa fa-truck"></i><div><h2>Fornecedores</h2><small>Gerencie os fornecedores cadastrados no sistema</small></div></div><button type="button" class="btn bc-supplier-create" onclick="inserir()"><i class="fa fa-truck me-1"></i><i class="fa fa-plus me-1"></i> Cadastrar Fornecedor</button><input id="bc-supplier-search" placeholder="Buscar fornecedor..." aria-label="Buscar fornecedor"><a class="btn btn-danger" href="#" onclick="deletarSel()" id="btn-deletar" style="display:none">Deletar</a></div>
<div class="row row-sm">
	<div class="col-lg-12">
		<div class="card custom-card bc-supplier-container">
			<div class="card-body" id="listar">

			</div>
		</div>
	</div>
</div>


<input type="hidden" id="ids">

<!-- Modal Principal -->
<div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-xl">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_inserir"></span></h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form">
				<div class="modal-body">
					<div class="row needs-validation was-validated">
						<div class="col-md-6 mb-2 ">
							<label>Nome <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<input type="text" class="form-control" id="nome" name="nome" placeholder="Digite o Nome" required>
						</div>
						<div class="col-md-6 mb-2">
							<label>Email <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text"><i class="fa-regular fa-envelope"></i></span>
								</div>
								<input type="email" class="form-control" name="email" id="email" required
									placeholder="exemplo@gmail.com">
							</div>
						</div>
					</div>
					<div class="row">
					<div class="col-md-3 mb-2 ">
							<label>Telefone <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
								</div>
								<input type="text" class="form-control" name="telefone" id="telefone" onkeyup="verificarTelefone('telefone', this.value)" placeholder="(00) 00000-0000">
							</div>
						</div>
						<div class="col-md-4 mb-2 col-10">
							<label>CNPJ</label>
							<input type="text" class="form-control" id="cnpj" name="cnpj" placeholder="CNPJ">
						</div>
						<div class="col-md-1 col-2" style="margin-top: 28px; margin-left: -10px">
							<a title="Buscar CNPJ" class="btn btn-primary" href="#" onclick="buscarCNPJ()" class="btn btn-primary"> <i
									class="bi bi-search"></i> </a>
						</div>
						<div class="col-md-4 mb-2">
							<label>Tipo de Chave</label>
							<select class="form-select" id="tipo_chave" name="tipo_chave">
								<option value="">Selecionar Chave</option>
								<option value="Telefone">Telefone</option>
								<option value="CPF">CPF</option>
								<option value="Aleatória">Aleatória</option>
								<option value="CNPJ">CNPJ</option>
								<option value="E-mail">E-mail</option>
							</select>
						</div>
					</div>
					<div class="row">
						<div class="col-md-9 col-6">
							<label>Pix</label>
							<input type="text" class="form-control" id="pix" name="pix" placeholder="Chavew Pix">
						</div>
						<div class="col-md-3 mb-2 col-6">
							<label>CEP</label>
							<input type="text" class="form-control" id="cep" name="cep" placeholder="CEP"
								onblur="pesquisacep(this.value);">
						</div>
					</div>
					<div class="row">
						<div class="col-md-7 mb-2">
							<label>Rua</label>
							<input type="text" class="form-control" id="endereco" name="endereco" placeholder="Ex. Rua Central">
						</div>
						<div class="col-md-2 mb-2">
							<label>Número</label>
							<input type="text" class="form-control" id="numero" name="numero" placeholder="1580">
						</div>
						<div class="col-md-3 mb-2">
							<label>Complemento</label>
							<input type="text" class="form-control" id="complemento" name="complemento" placeholder="Bloco B AP 104">
						</div>
					</div>
					<div class="row">
						<div class="col-md-4 mb-2">
							<label>Bairro</label>
							<input type="text" class="form-control" id="bairro" name="bairro" placeholder="Bairro">
						</div>
						<div class="col-md-4 mb-2">
							<label>Cidade</label>
							<input type="text" class="form-control" id="cidade" name="cidade" placeholder="Cidade">
						</div>
						<div class="col-md-4 mb-2">
							<label>Estado</label>
							<select class="form-select" id="estado" name="estado">
								<option value="">Selecionar</option>
								<option value="AC">Acre</option>
								<option value="AL">Alagoas</option>
								<option value="AP">Amapá</option>
								<option value="AM">Amazonas</option>
								<option value="BA">Bahia</option>
								<option value="CE">Ceará</option>
								<option value="DF">Distrito Federal</option>
								<option value="ES">Espírito Santo</option>
								<option value="GO">Goiás</option>
								<option value="MA">Maranhão</option>
								<option value="MT">Mato Grosso</option>
								<option value="MS">Mato Grosso do Sul</option>
								<option value="MG">Minas Gerais</option>
								<option value="PA">Pará</option>
								<option value="PB">Paraíba</option>
								<option value="PR">Paraná</option>
								<option value="PE">Pernambuco</option>
								<option value="PI">Piauí</option>
								<option value="RJ">Rio de Janeiro</option>
								<option value="RN">Rio Grande do Norte</option>
								<option value="RS">Rio Grande do Sul</option>
								<option value="RO">Rondônia</option>
								<option value="RR">Roraima</option>
								<option value="SC">Santa Catarina</option>
								<option value="SP">São Paulo</option>
								<option value="SE">Sergipe</option>
								<option value="TO">Tocantins</option>
								<option value="EX">Estrangeiro</option>
							</select>
						</div>
					</div>
					<input type="hidden" class="form-control" id="id" name="id">
					<br>
					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>
				<div class="modal-footer">
					<button type="submit" id="btn_salvar" class="btn btn-primary">Salvar<i
							class="fa-solid fa-check ms-2"></i>
						</button>
						<button class="btn btn-primary" type="button" id="btn_carregando" style="display: none;">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Salvando...
					</button>
				</div>
			</form>
		</div>
	</div>
</div>





<!-- Modal Dados -->
<div class="modal fade" id="modalDados" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_dados"></span></h4>
				<button id="btn-fechar-dados" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<div class="col-md-12">
					<div class="tile">
						<div class="table-responsive">
							<table id="" class="text-left table table-bordered">
								<tr>
									<td class="bg-primary text-white">Telefone</td>
									<td><span id="telefone_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white">Email</td>
									<td><span id="email_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Chave Pix</td>
									<td><span id="pix_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Data Cadastro</td>
									<td><span id="data_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">CNPJ</td>
									<td><span id="cnpj_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">CEP</td>
									<td><span id="cep_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Endereço</td>
									<td><span id="endereco_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Número</td>
									<td><span id="numero_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Complemento</td>
									<td><span id="complemento_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Bairro</td>
									<td><span id="bairro_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Cidade</td>
									<td><span id="cidade_dados"></span></td>
								</tr>
								<tr>
									<td class="bg-primary text-white w_150">Estado</td>
									<td><span id="estado_dados"></span></td>
								</tr>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- Modal Arquivos -->
<div class="modal fade" id="modalArquivos" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="tituloModal">Gestão de Arquivos - <span id="nome-arquivo"> </span></h4>
				<button id="btn-fechar-arquivos" aria-label="Close" class="btn-close" data-bs-dismiss="modal"
					type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-arquivos" method="post">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-8">
							<div class="form-group">
								<label>Arquivo</label>
								<input class="form-control" type="file" name="arquivo_conta" onChange="carregarImgArquivos();"
									id="arquivo_conta">
							</div>
						</div>
						<div class="col-md-4">
							<div id="divImgArquivos">
								<img src="images/arquivos/sem-foto.png" width="60px" id="target-arquivos">
							</div>
						</div>
					</div>
					<div class="row">
						<div class="col-md-8">
							<input type="text" class="form-control" name="nome-arq" id="nome-arq" placeholder="Nome do Arquivo * "
								required>
						</div>
						<div class="col-md-4">
							<button id="btn_inserir" type="submit" class="btn btn-primary">Inserir <i class="fa-solid fa-check ms-2"></i></button>
							<button class="btn btn-primary" type="button" id="btn_carregando_inserir" style="display: none">
								<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Inserindo...
							</button>
						</div>
					</div>
					<hr>
					<small>
						<div id="listar-arquivos"></div>
					</small>
					<br>
					<small>
						<div align="center" id="mensagem-arquivo"></div>
					</small>
					<input type="hidden" class="form-control" name="id-arquivo" id="id-arquivo">
				</div>
			</form>
		</div>
	</div>



</div>


	<script type="text/javascript">
		function carregarImgArquivos() {
			var target = document.getElementById('target-arquivos');
			var file = document.querySelector("#arquivo_conta").files[0];

			var arquivo = file['name'];
			resultado = arquivo.split(".", 2);

			if (resultado[1] === 'pdf') {
				$('#target-arquivos').attr('src', "images/pdf.png");
				return;
			}

			if (resultado[1] === 'rar' || resultado[1] === 'zip') {
				$('#target-arquivos').attr('src', "images/rar.png");
				return;
			}

			if (resultado[1] === 'doc' || resultado[1] === 'docx' || resultado[1] === 'txt') {
				$('#target-arquivos').attr('src', "images/word.png");
				return;
			}


			if (resultado[1] === 'xlsx' || resultado[1] === 'xlsm' || resultado[1] === 'xls') {
				$('#target-arquivos').attr('src', "images/excel.png");
				return;
			}


			if (resultado[1] === 'xml') {
				$('#target-arquivos').attr('src', "images/xml.png");
				return;
			}



			var reader = new FileReader();

			reader.onloadend = function () {
				target.src = reader.result;
			};

			if (file) {
				reader.readAsDataURL(file);

			} else {
				target.src = "";
			}
		}
	</script>




	<script>
		function buscarCNPJ() {

			var cnpj = $('#cnpj').val().replace(/\D/g, ''); // Remover tudo que não for número
			if (cnpj.length === 14) { // Verifica se o CNPJ tem 14 dígitos
				$.ajax({
					url: 'https://www.receitaws.com.br/v1/cnpj/' + cnpj,
					type: 'GET',
					dataType: 'jsonp', // A API retorna um JSONP para evitar CORS
					success: function (dados) {
						if (dados.status === "ERROR") {
							alert("CNPJ inválido ou não encontrado!");
						} else {
							$('#nome').val(dados.nome);
							//$('#atividade_principal').html("Atividade Principal: " + dados.atividade_principal[0].text);
							$('#cep').val(dados.cep);
							$('#telefone').val(dados.telefone);
							$('#email').val(dados.email);
							$('#endereco').val(dados.logradouro);
							$('#bairro').val(dados.bairro);
							$('#numero').val(dados.numero);
							$('#cidade').val(dados.municipio);
							$('#complemento').val(dados.complemento);
							$('#estado').val(dados.uf);
						}
					},
					error: function () {
						alert("Erro ao buscar os dados do CNPJ.");
					}
				});
			} else {
				alert("Por favor, insira um CNPJ válido com 14 dígitos.");
			}
		}
	</script>

	<script type="text/javascript">var pag = "<?= $pag ?>"</script>
	<script src="js/ajax.js"></script>