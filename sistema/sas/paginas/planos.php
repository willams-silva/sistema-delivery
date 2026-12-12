<?php
$pag = 'planos';

if (@$planos == 'ocultar') {
	echo "<script>window.location='index'</script>";
	exit();
}
?>

<style>
.bc-planos{display:flow-root;color:#18181b}.bc-planos-top,.bc-planos #listar{background:#fff!important;border-radius:20px;padding:24px;margin:24px 0;box-shadow:0 4px 18px #00000009}.bc-planos-top{display:flex;align-items:center;gap:16px;flex-wrap:wrap}.bc-planos-title{display:flex;align-items:center;gap:14px;margin-right:auto}.bc-planos-title>i{font-size:34px;color:#ea580c}.bc-planos-title h2{font-size:28px;font-weight:750;margin:0;color:#18181b}.bc-planos-title small{color:#52525b}.bc-planos-top .btn{min-height:48px;border-radius:10px;padding:12px 18px;white-space:normal}.bc-planos-top .bc-add{background:#18181b!important;color:white!important}.bc-planos-top input{border:1px solid #ea580c;border-radius:10px;padding:12px;background:white;color:#18181b;width:300px;max-width:100%}.bc-planos-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,270px),1fr));gap:24px}.bc-plano{border-radius:20px;overflow:hidden;background:white;box-shadow:0 8px 24px #00000012}.bc-plano-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);color:white;display:flex;align-items:center;gap:16px;padding:24px;font-weight:700}.bc-plano-head i{background:#fff7ed;color:#c2410c;padding:16px;border-radius:14px;font-size:24px}.bc-plano-info{padding:20px;color:#18181b;line-height:1.8}.bc-plano-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap;padding:0 20px 20px}.bc-plano-actions .btn{display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;padding:0!important;border-radius:9px!important;border:1px solid currentColor!important}.bc-plano-actions .btn i{color:inherit!important}.bc-plano-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-plano-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-plano-actions .btn-info{background:#e0f2fe!important;color:#0369a1!important}.bc-plano-actions .btn-secondary{background:#f4f4f5!important;color:#52525b!important}.bc-plano-actions .btn-success-light{background:#dcfce7!important;color:#166534!important}.bc-plano-actions input{margin-left:auto;accent-color:#ea580c;appearance:auto!important;background:white!important}.bc-plano[hidden]{display:none!important}
body:has(.bc-planos) :is(#modalForm,#modalItem,#modalRec) :is(.modal-content,.modal-body,.modal-footer){background:white!important;color:#18181b!important}body:has(.bc-planos) :is(#modalForm,#modalItem,#modalRec) .modal-content{border-radius:18px;overflow:hidden}body:has(.bc-planos) :is(#modalForm,#modalItem,#modalRec) .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}body:has(.bc-planos) :is(#modalForm,#modalItem,#modalRec) .modal-title{color:white!important}body:has(.bc-planos) :is(#modalForm,#modalItem,#modalRec) :is(.form-control,.form-select){background:white!important;color:#18181b!important;border:1px solid #ddd!important;border-radius:10px!important;min-height:42px}body:has(.bc-planos) #modalForm .input-group-text{border:0!important;border-radius:10px!important;background:#fff7ed!important;color:#c2410c!important;margin-right:5px}
 
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table{width:100%;background:#fff!important;color:#18181b!important;border-collapse:separate;border-spacing:0;table-layout:auto;border:1px solid #e5e7eb!important;border-radius:12px;overflow:hidden}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table thead th{background:#18181b!important;color:#fff!important;border:0!important;border-bottom:2px solid #ea580c!important;padding:12px!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table tbody tr,html body:has(.bc-planos) :is(#modalItem,#modalRec) .table tbody td{background:#fff!important;color:#18181b!important;box-shadow:none!important;border:0!important;border-bottom:1px solid #e5e7eb!important;padding:10px 12px!important;vertical-align:middle;white-space:normal!important;overflow-wrap:anywhere}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table tbody tr:nth-child(even) td{background:#fafafa!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table :is(th,td):last-child{width:84px;text-align:center}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table .btn-danger-light{display:inline-flex;align-items:center;justify-content:center;width:38px!important;height:38px!important;padding:0!important;border:1px solid #b91c1c!important;border-radius:9px!important;background:#fee2e2!important;color:#b91c1c!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table .btn-danger-light i{color:inherit!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .table .btn-danger-light:hover{background:#b91c1c!important;color:white!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .form-control::placeholder{color:#71717a!important;opacity:1}
html body:has(.bc-planos) :is(#modalItem,#modalRec) label{color:#18181b!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .modal-body>.row{align-items:end}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .modal-body>.row>div:last-child{margin-top:0!important;margin-bottom:.5rem}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .modal-body>.row .btn-primary{min-height:42px;border-radius:10px!important;background:#c2410c!important;color:white!important;border:0!important}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .modal-dialog{max-width:600px}
html body:has(.bc-planos) :is(#modalItem,#modalRec) .modal-content{max-height:calc(100dvh - 32px);overflow:auto!important}
</style>
<div class="bc-planos"><div class="bc-planos-top"><div class="bc-planos-title"><i class="fa fa-list-alt"></i><div><h2>Planos e Assinaturas</h2><small>Gerencie os planos e recursos disponíveis para as empresas</small></div></div><button type="button" class="btn bc-add" onclick="inserir()"><i class="fa fa-list-alt"></i> <i class="fa fa-plus"></i> Cadastrar Plano</button><a class="btn btn-danger" id="btn-deletar" style="display:none" onclick="deletarSel()">Excluir selecionados</a><input id="bc-plano-search" placeholder="Buscar plano..." oninput="filtrarPlanos()"></div><div id="listar"></div></div>
<script>function filtrarPlanos(){var q=document.getElementById('bc-plano-search').value.toLocaleLowerCase();document.querySelectorAll('.bc-plano').forEach(function(c){c.hidden=!c.querySelector('.bc-plano-head').textContent.toLocaleLowerCase().includes(q);});}new MutationObserver(filtrarPlanos).observe(document.getElementById('listar'),{childList:true});</script>
<input type="hidden" id="ids">


<!-- MODAL CADASTRAR -->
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


					<div class="row needs-validation was-validated">
						<div class="col-md-12 mb-2 col-6">
							<label>Nome</label>
							<input type="text" class="form-control" id="nome" name="nome" placeholder="Nome do Acesso" required>
						</div>

						
					</div>

					<div class="row needs-validation was-validated">
						<div class="col-md-6 col-6">
							<label>Digite o valor</label>
							<div class="input-group mb-3">
								<div class="input-group-prepend">
									<span class="input-group-text">R$</span>
								</div>
								<input type="text" id="valor" name="valor" class="form-control" placeholder="R$ 0,00"
									oninput="mascaraMoeda(this)">
							</div>
						</div>


						<div class="col-md-6 mb-2 col-6">
							<label>Quantidade Dispositivos</label>
							<input type="text" class="form-control" id="dispositivos" name="dispositivos" placeholder="Dispositvos para Whatsapp" >
						</div>

					</div>


					<div class="row needs-validation was-validated">
						<div class="col-md-6 mb-2 col-6">
							<label>Quantidade Clientes</label>
							<input type="text" class="form-control" id="clientes" name="clientes" placeholder="Limitar em" >
						</div>

						<div class="col-md-6 mb-2 col-6">
							<label>Quantidade Usuários</label>
							<input type="text" class="form-control" id="usuarios" name="usuarios" placeholder="Limitar em" >
						</div>

					
					</div>


					</div>

					<div class="modal-footer">
					<button id="btn_salvar" type="submit" class="btn btn-primary">Salvar <i class="fa-solid fa-check"></i>
					</button>
					<button class="btn btn-primary" type="button" id="btn_carregando">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
					</button>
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






<!-- MODAL Item -->
<div class="modal fade" id="modalItem" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_item"></span></h4>
				<button id="btn-fechar-item" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form_item">
				<div class="modal-body">


					<div class="row needs-validation was-validated">
						<div class="col-md-8 mb-2">
							<label>Característica</label>
							<input type="text" class="form-control" id="nome_item" name="nome" placeholder="Característica Item" required>
						</div>

						<div class="col-md-4" style="margin-top: 25px">
							<button type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>

					<hr>

					<div id="listar_itens"></div>

					</div>		


					<input type="hidden" class="form-control" id="id_item" name="id">

					<br>
					<small>
						<div id="mensagem" align="center"></div>
					</small>
				</div>

			</form>
		</div>
	</div>
</div>





<!-- MODAL Recursos -->
<div class="modal fade" id="modalRec" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="titulo_rec"></span></h4>
				<button id="btn-fechar-rec" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form_rec">
				<div class="modal-body">


					<div class="row needs-validation was-validated">
						<div class="col-md-8 mb-2">
							<label>Recurso</label>
							<select class="form-select" name="recurso" id="recurso">
								<?php
								$query = $pdo->query("SELECT * from recursos order by id asc");
								$res = $query->fetchAll(PDO::FETCH_ASSOC);
								$linhas = @count($res);
								if ($linhas > 0) {
									for ($i = 0; $i < $linhas; $i++) { ?>
										<option value="<?php echo $res[$i]['id'] ?>"><?php echo $res[$i]['nome'] ?></option>
									<?php }
								} ?>
							</select>
						</div>

						<div class="col-md-4" style="margin-top: 25px">
							<button type="submit" class="btn btn-primary">Salvar</button>
						</div>
					</div>

					<hr>

					<div id="listar_recursos"></div>

					</div>		


					<input type="hidden" class="form-control" id="id_rec" name="id">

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


<script type="text/javascript">
	
$("#form_item").submit(function (event) {

    event.preventDefault();
    var formData = new FormData(this);    
    $.ajax({
        url: 'paginas/' + pag + "/salvar_itens.php",
        type: 'POST',
        data: formData,
        success: function (mensagem) {            
            if (mensagem.trim() == "Salvo com Sucesso") {
                $('#nome_item').val('');                
                listarItens();                
            } else {
                alertErro(mensagem)
            }            
        },
        cache: false,
        contentType: false,
        processData: false,
    });
});


function listarItens() {

	var id = $('#id_item').val();     
    $.ajax({
        url: 'paginas/' + pag + "/listar_itens.php",
        method: 'POST',
        data: { id },
        dataType: "html",

        success: function (result) {
            $("#listar_itens").html(result);           
        }
    });
}




$("#form_rec").submit(function (event) {

    event.preventDefault();
    var formData = new FormData(this);    
    $.ajax({
        url: 'paginas/' + pag + "/salvar_rec.php",
        type: 'POST',
        data: formData,
        success: function (mensagem) {            
            if (mensagem.trim() == "Salvo com Sucesso") {
                
                listarRecursos();                
            } else {
                alertErro(mensagem)
            }            
        },
        cache: false,
        contentType: false,
        processData: false,
    });
});


function listarRecursos() {

	var id = $('#id_rec').val();     
    $.ajax({
        url: 'paginas/' + pag + "/listar_recursos.php",
        method: 'POST',
        data: { id },
        dataType: "html",

        success: function (result) {
            $("#listar_recursos").html(result);           
        }
    });
}
</script>