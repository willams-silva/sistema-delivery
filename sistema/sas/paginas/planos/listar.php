<?php
$tabela = 'planos';
require_once("../../../conexao.php");

$query = $pdo->query("SELECT * from $tabela order by id desc");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if ($linhas > 0) {
	echo <<<HTML
<div class="bc-planos-grid">	
HTML;


	for ($i = 0; $i < $linhas; $i++) {
		$id = $res[$i]['id'];
		$nome = $res[$i]['nome'];
		$valor = $res[$i]['valor'];
		$ativo = $res[$i]['ativo'];
		$clientes = $res[$i]['clientes'];
		$usuarios = $res[$i]['usuarios'];
		$dispositivos = $res[$i]['dispositivos'];

		if($clientes == 0){
			$clientes = "";
		}

		if($usuarios == 0){
			$usuarios = "";
		}
		
		$valorF = @number_format($valor, 2, ',', '.');


		if ($ativo == 'Sim') {
			$icone = 'fa-check-square';
			$titulo_link = 'Desativar Plano';
			$acao = 'Não';
			$classe_ativo = '';
		} else {
			$icone = 'fa-square-o';
			$titulo_link = 'Ativar Plano';
			$acao = 'Sim';
			$classe_ativo = '#c4c4c4';
		}

		echo <<<HTML
<article class="bc-plano"><div class="bc-plano-head"><i class="fa fa-list-alt"></i><span>{$nome}</span></div><div class="bc-plano-info"><strong>R$ {$valorF}</strong><br>Limite de clientes: {$clientes}<br>Limite de usuários: {$usuarios}<br>Limite de dispositivos: {$dispositivos}<br>Status: {$ativo}</div><div class="bc-plano-actions">
<big><a class="btn btn-info-light btn-sm" href="#" onclick="editar('{$id}','{$nome}','{$valorF}','{$clientes}','{$usuarios}','{$dispositivos}')" title="Editar Dados"><i class="fa fa-edit "></i></a></big>

		<big><a href="#" class="btn btn-danger-light btn-sm" onclick="excluir('{$id}')" title="Excluir"><i class="fa fa-trash-can text-danger"></i></a></big>

		<big><a href="#" class="btn btn-info btn-sm" onclick="itens('{$id}', '{$nome}')" title="Características do Plano"><i class="fa fa-plus "></i></a></big>

		<big><a href="#" class="btn btn-secondary btn-sm" onclick="recursos('{$id}', '{$nome}')" title="Recursos do Plano"><i class="fa fa-plus-square-o "></i></a></big>

		<a class="btn btn-success-light btn-sm" href="#" onclick="ativar('{$id}', '{$acao}')" title="{$titulo_link}"><i class="fa {$icone} "></i></a>
<input type="checkbox" id="seletor-{$id}" onchange="selecionar('{$id}')" aria-label="Selecionar plano"></div></article>
HTML;
	}

	echo <<<HTML
</div><div id="mensagem-excluir"></div>
HTML;
} else {
	echo 'Nenhum Registro Encontrado!';
}

?>





<script type="text/javascript">
	function editar(id, nome, valor, clientes, usuarios, dispositivos) {
		$('#mensagem').text('');
		$('#titulo_inserir').text('Editar Registro');

		$('#id').val(id);
		$('#nome').val(nome);
		$('#valor').val(valor);
		$('#clientes').val(clientes);
		$('#usuarios').val(usuarios);
		$('#dispositivos').val(dispositivos);
		

		$('#modalForm').modal('show');
	}



	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#valor').val('');
		$('#clientes').val('');
		$('#usuarios').val('');
		$('#dispositivos').val('');
		
		$('#ids').val('');
		$('#btn-deletar').hide();
	}

	function selecionar(id) {

		var ids = $('#ids').val();

		if ($('#seletor-' + id).is(":checked") == true) {
			var novo_id = ids + id + '-';
			$('#ids').val(novo_id);
		} else {
			var retirar = ids.replace(id + '-', '');
			$('#ids').val(retirar);
		}

		var ids_final = $('#ids').val();
		if (ids_final == "") {
			$('#btn-deletar').hide();
		} else {
			$('#btn-deletar').show();
		}
	}



		// ALERT EXCLUIR #######################################
		function deletarSel(id) {
		const swalWithBootstrapButtons = Swal.mixin({
			customClass: {
				confirmButton: "btn btn-success", // Adiciona margem à direita do botão "Sim, Excluir!"
				cancelButton: "btn btn-danger me-1"
			},
			buttonsStyling: false
		});
		swalWithBootstrapButtons.fire({
			title: "Deseja Excluir?",
			text: "Você não conseguirá recuperá-lo novamente!",
			icon: "warning",
			showCancelButton: true,
			confirmButtonText: "Sim, Excluir!",
			cancelButtonText: "Não, Cancelar!",
			reverseButtons: true
		}).then((result) => {
			if (result.isConfirmed) {
				// Realiza a requisição AJAX para excluir o item
				var ids = $('#ids').val();
				var id = ids.split("-");
				for (i = 0; i < id.length - 1; i++) {
					excluirMultiplos(id[i]);
				}
				setTimeout(() => {
					// Ação de exclusão aqui
					Swal.fire({
						title: 'Excluido com Sucesso!',
						text: 'Fecharei em 1 segundo.',
						icon: "success",
						timer: 1000
					})
					listar();
				}, 1000);
				limparCampos();
			} else if (result.dismiss === Swal.DismissReason.cancel) {
				swalWithBootstrapButtons.fire({
					title: "Cancelado",
					text: "Fecharei em 1 segundo.",
					icon: "error",
					timer: 1000,
					timerProgressBar: true,
				});
			}
		});
	}



	function itens(id, nome) {		
		$('#titulo_item').text(nome);
		$('#id_item').val(id);		
		listarItens();	
		$('#modalItem').modal('show');
	}

	function recursos(id, nome) {		
		$('#titulo_rec').text(nome);
		$('#id_rec').val(id);		
		listarRecursos();	
		$('#modalRec').modal('show');
	}
</script>