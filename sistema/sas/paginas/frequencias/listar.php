<?php
$tabela = 'frequencias';
require_once("../../../conexao.php");

$query = $pdo->query("SELECT * from $tabela where empresa is null or empresa = 0 order by id desc");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
echo '<div class="bc-frequencias-grid">';
foreach ($res as $item) {
$id = (int)$item['id'];
$nome = htmlspecialchars($item['frequencia'], ENT_QUOTES, 'UTF-8');
$taxa = $item['dias'] ?? 0;
$taxa = $taxa === '' ? 0 : $taxa;
$taxaHtml = htmlspecialchars((string)$taxa, ENT_QUOTES, 'UTF-8');
$args = htmlspecialchars(json_encode($item['frequencia'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
$taxaJs = htmlspecialchars(json_encode($taxa), ENT_QUOTES, 'UTF-8');
echo <<<HTML
<article class="bc-frequencia"><div class="bc-frequencia-head"><i class="fa fa-calendar"></i><span>{$nome}</span></div><div class="bc-frequencia-info">Dias: <strong>{$taxaHtml}</strong></div><div class="bc-frequencia-actions"><button type="button" class="btn btn-info-light" onclick="editar({$id},{$args},{$taxaJs})" title="Editar" aria-label="Editar"><i class="fa fa-edit"></i></button><button type="button" class="btn btn-danger-light" onclick="excluir('{$id}')" title="Excluir" aria-label="Excluir"><i class="fa fa-trash-can"></i></button><input type="checkbox" id="seletor-{$id}" onchange="selecionar('{$id}')" aria-label="Selecionar frequência"></div></article>
HTML;
}
echo '</div><div id="mensagem-excluir"></div>';
if (!$linhas) echo '<small>Nenhum registro encontrado!</small>';
?>
<script>if(typeof filtrarFrequencias==='function') filtrarFrequencias();</script>
<script type="text/javascript">
	function editar(id, frequencia, dias) {
		$('#mensagem').text('');
		$('#titulo_inserir').text('Editar Registro');

		$('#id').val(id);
		$('#frequencia').val(frequencia);
		$('#dias').val(dias);

		$('#modalForm').modal('show');
	}




	function limparCampos() {
		$('#id').val('');
		$('#dias').val('');
		$('#frequencia').val('');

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
</script>