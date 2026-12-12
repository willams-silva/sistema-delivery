<?php
$tabela = 'recursos';
require_once("../../../conexao.php");

$query = $pdo->query("SELECT * from $tabela order by id desc");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
echo '<div class="bc-recursos-grid">';
foreach ($res as $registro) {
$id = (int)$registro['id'];
$nome = htmlspecialchars($registro['nome'], ENT_QUOTES, 'UTF-8');
$chave = htmlspecialchars($registro['chave'], ENT_QUOTES, 'UTF-8');
$jsNome = htmlspecialchars(json_encode($registro['nome'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
$jsChave = htmlspecialchars(json_encode($registro['chave'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8');
echo <<<HTML
<article class="bc-recurso"><div class="bc-recurso-head"><i class="fa fa-layer-group"></i><span>{$nome}</span></div><div class="bc-recurso-meta"><i class="fa fa-key"></i> {$chave}</div><div class="bc-recurso-actions"><button type="button" class="btn btn-info-light" onclick="editar({$id},{$jsNome},{$jsChave})" title="Editar recurso" aria-label="Editar recurso"><i class="fa fa-edit"></i></button><button type="button" class="btn btn-danger-light" onclick="excluir('{$id}')" title="Excluir recurso" aria-label="Excluir recurso"><i class="fa fa-trash-can"></i></button><input type="checkbox" id="seletor-{$id}" onchange="selecionar('{$id}')" aria-label="Selecionar recurso"></div></article>
HTML;
}
echo '</div><div id="mensagem-excluir"></div>';
if (!$linhas) echo '<p>Nenhum recurso cadastrado.</p>';
?>
<script>if(typeof filtrarRecursos==='function') filtrarRecursos();</script>
<script type="text/javascript">
	function editar(id, nome, chave) {
		$('#mensagem').text('');
		$('#titulo_inserir').text('Editar Registro');

		$('#id').val(id);
		$('#nome').val(nome);
		$('#chave').val(chave);
		

		$('#modalForm').modal('show');
	}



	function limparCampos() {
		$('#id').val('');
		$('#nome').val('');
		$('#chave').val('');
		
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