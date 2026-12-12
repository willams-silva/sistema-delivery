<?php
require_once("verificar.php");
$pag = 'chamados';


?>

<style>
.bc-ticket-top{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#fff;border-radius:20px;padding:24px;margin:24px 0}.bc-ticket-title{display:flex;align-items:center;gap:14px;margin-right:auto;color:#18181b}.bc-ticket-title>i{font-size:34px;color:#ea580c}.bc-ticket-title h2{margin:0;font-size:28px;font-weight:750}.bc-ticket-title small{color:#52525b}.bc-ticket-top button{padding:14px 20px;border-radius:10px;border:1px solid #ddd;background:white;color:#18181b}.bc-ticket-top button.active{background:#18181b;color:white}.bc-ticket-search{border:1px solid #c2410c;border-radius:10px;padding:14px;max-width:100%;background:white;color:#18181b}.bc-ticket-list .custom-card,.bc-ticket-list .card-body{background:white!important;color:#18181b!important;border:0!important;border-radius:20px}.bc-ticket-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:20px}.bc-ticket-card{background:white;border-radius:20px;overflow:hidden;box-shadow:0 5px 20px #0002}.bc-ticket-card[hidden]{display:none!important}.bc-ticket-head{display:flex;align-items:center;gap:14px;background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;padding:24px;font-weight:700;overflow-wrap:anywhere}.bc-ticket-head i{padding:14px;background:#fff7ed;color:#c2410c;border-radius:12px}.bc-ticket-info{padding:20px;color:#18181b;line-height:1.9;overflow-wrap:anywhere}.bc-ticket-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:0 20px 20px}.bc-ticket-actions .btn{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid currentColor!important;border-radius:10px!important;padding:0!important}.bc-ticket-actions .btn-info{background:#e0f2fe!important;color:#155e75!important}.bc-ticket-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-ticket-actions .btn-success-light{background:#dcfce7!important;color:#166534!important}.bc-ticket-actions .btn-dark-light{background:#f4f4f5!important;color:#3f3f46!important}.bc-ticket-actions .ocultar{display:none!important}.bc-ticket-empty{text-align:center;padding:30px;color:#71717a}.bc-ticket-empty i{display:block;font-size:28px;color:#c2410c;margin-bottom:10px}body:has(.bc-ticket-top) :is(#modalResposta,#modalArquivos) :is(.modal-content,.modal-body){background:white!important;color:#18181b!important;border-radius:18px}body:has(.bc-ticket-top) :is(#modalResposta,#modalArquivos) .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-ticket-top) :is(#modalResposta,#modalArquivos) :is(.form-control,.form-select,td,th){background:white!important;color:#18181b!important;border-color:#ddd!important}body:has(.bc-ticket-top) :is(#modalResposta,#modalArquivos) label{color:#18181b!important}
</style>
<div class="bc-ticket-top"><div class="bc-ticket-title"><i class="fa fa-headset"></i><div><h2>Chamados</h2><small>Gerencie os chamados de suporte das empresas</small></div></div>
<button type="button" class="active" onclick="bcTicketStatus(this,'')"><i class="fa fa-folder-open"></i> Abertos</button><button type="button" onclick="bcTicketStatus(this,'Fechado')"><i class="fa fa-check-circle"></i> Fechados</button><input class="bc-ticket-search" type="search" placeholder="Buscar chamado..." aria-label="Buscar chamado" oninput="bcTicketSearch()"></div>
<script>function bcTicketStatus(btn,status){document.querySelectorAll('.bc-ticket-top button').forEach(b=>b.classList.toggle('active',b===btn));listar(status)}function bcTicketSearch(){var q=(document.querySelector('.bc-ticket-search').value||'').toLowerCase();document.querySelectorAll('.bc-ticket-card').forEach(c=>c.hidden=!c.textContent.toLowerCase().includes(q))}</script>

	<div class="tab-pane fade show active bc-ticket-list" id="nav-home" role="tabpanel" aria-labelledby="nav-home-tab">
		<div class="row row-sm">
			<div class="col-lg-12">
				<div class="card custom-card">
					<div class="card-body" id="listar">
					</div>
				</div>
			</div>
		</div>
	</div>
	





<!-- Modal Resposta -->
<div class="modal fade" id="modalResposta" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="empresa_resposta"></h4>
				<button id="btn-fechar-resposta" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				
				<form id="form_resp">
					
					<b><span id="titulo_resposta"></span></b><br>						
					
					<span id="empresa_texto" style="font-weight: normal"></span>
					<br>

					<div class="row">
					<div class="col-md-10 mb-2">
						
							<input type="text" class="form-control" id="texto_resposta" name="texto_resposta"
								placeholder="Escreva a Resposta" required>						
					</div>

						<div class="col-md-2" >
							<button id="btn_salvar_resp" type="submit" class="btn btn-primary">Salvar<i class="fa fa-check ms-2"></i>
							</button>
							<button class="btn btn-primary" type="button" id="btn_carregando_resp">
								<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
							</button>
						</div>

				</div>

				


				<input type="hidden" class="form-control" id="id_resposta" name="id">
				</form>

				<div id="listar_respostas" style="margin-top: 15px"></div>
				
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
			<form id="form-arquivos_sas" method="post">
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
	var pag = "<?= $pag ?>"
</script>
<script src="js/ajax.js"></script>


<script type="text/javascript">
	$(document).ready(function () {
    $('#btn_carregando_resp').hide();
    
});

</script>



<script type="text/javascript">
	
$("#form_resp").submit(function (event) {

    event.preventDefault();
    var formData = new FormData(this);
    $('#btn_salvar_resp').hide();
    $('#btn_carregando_resp').show();
    $.ajax({
        url: 'paginas/' + pag + "/resposta.php",
        type: 'POST',
        data: formData,
        success: function (mensagem) {
            $('#mensagem').text('');
            $('#mensagem').removeClass()
            if (mensagem.trim() == "Salvo com Sucesso") {
                $('#btn-fechar-resposta').click();
                sucesso();
                listar();
                $('#mensagem').text('')
            } else {
                alertErro(mensagem)
                $('#mensagem').addClass('text-danger')
                $('#mensagem').text(mensagem)
            }
            $('#btn_salvar_resp').show();
            $('#btn_carregando_resp').hide();
        },
        cache: false,
        contentType: false,
        processData: false,
    });
});




	function listarRespostas() {

		var id = $('#id_resposta').val();

		$.ajax({
			url: 'paginas/' + pag + "/listar_respostas.php",
			method: 'POST',
			data: {
				id
			},
			dataType: "html",

			success: function(result) {
				$("#listar_respostas").html(result);
			}
		});
	}

</script>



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

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}




    $("#form-arquivos_sas").submit(function(event) {
        event.preventDefault();
        var formData = new FormData(this);

        $('#btn_inserir').hide();
    $('#btn_carregando_inserir').show();

        $.ajax({
            url: '../painel/paginas/' + pag + "/arquivos.php",
            type: 'POST',
            data: formData,

            success: function(mensagem) {
                $('#mensagem-arquivo').text('');
                $('#mensagem-arquivo').removeClass()
                if (mensagem.trim() == "Inserido com Sucesso") {
                    //$('#btn-fechar-arquivos').click();
                    $('#nome-arq').val('');
                    $('#arquivo_conta').val('');
                    $('#target-arquivos').attr('src', 'images/arquivos/sem-foto.png');
                    listarArquivos();
                } else {
                    $('#mensagem-arquivo').addClass('text-danger')
                    $('#mensagem-arquivo').text(mensagem)
                }
                $('#btn_inserir').show();
                $('#btn_carregando_inserir').hide();
            },
            cache: false,
            contentType: false,
            processData: false,
        });
    });


    function listarArquivos() {
        var id = $('#id-arquivo').val();
        $.ajax({
            url: '../painel/paginas/' + pag + "/listar-arquivos.php",
            method: 'POST',
            data: {
                id
            },
            dataType: "text",
            success: function(result) {
                $("#listar-arquivos").html(result);
            }
        });
    }
</script>


