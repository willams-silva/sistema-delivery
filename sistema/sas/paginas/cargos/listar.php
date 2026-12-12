<?php
$tabela = 'cargos';
require_once("../../../conexao.php");


$query = $pdo->query("SELECT * from $tabela where empresa is null or empresa = 0 order by id desc");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
echo '<div class="bc-cargos-grid">';
foreach ($res as $cargo) {
$id = (int)$cargo['id'];
$nome = htmlspecialchars($cargo['nome'], ENT_QUOTES, 'UTF-8');
$jsNome = htmlspecialchars(json_encode($cargo['nome'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
echo <<<HTML
<article class="bc-cargo"><div class="bc-cargo-head"><i class="fa fa-id-card"></i><span>{$nome}</span></div><div class="bc-cargo-actions"><button type="button" class="btn btn-info-light" onclick="editar({$id},{$jsNome})" title="Editar Cargo" aria-label="Editar Cargo"><i class="fa fa-edit"></i></button><button type="button" class="btn btn-danger-light" onclick="excluir('{$id}')" title="Excluir Cargo" aria-label="Excluir Cargo"><i class="fa fa-trash-can"></i></button><input type="checkbox" id="seletor-{$id}" onchange="selecionar('{$id}')" aria-label="Selecionar cargo"></div></article>
HTML;
}
echo '</div><div id="mensagem-excluir"></div>';
if (!$linhas) echo '<small>Nenhum Registro Encontrado!</small>';
?>
<script>if(typeof filtrarCargos==='function') filtrarCargos();</script>
<script type="text/javascript">
	function editar(id, nome) {
		$('#mensagem').text('');
		$('#titulo_inserir').text('Editar Registro');

		$('#id').val(id);
		$('#nome').val(nome);

		$('#modalForm').modal('show');
	}



	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');


		$('#ids').val('');
		$('#btn-deletar').hide();
	}
</script>


<script>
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
</script>