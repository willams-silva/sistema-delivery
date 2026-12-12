<?php
$tabela = 'videos';
require_once("../../../conexao.php");

$query = $pdo->query("SELECT * from $tabela order by ordem asc, id desc");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if ($linhas > 0) {
	echo <<<HTML
<div class="bc-video-grid">
HTML;
} else {
	echo '<div class="bc-video-empty">Nenhum tutorial cadastrado!</div>';
}

for ($i = 0; $i < $linhas; $i++) {
	$id = $res[$i]['id'];
	$titulo = $res[$i]['titulo'];
	$link = $res[$i]['link'];
	$ordem = $res[$i]['ordem'];

	$tituloHtml = htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8');
	$linkHtml = htmlspecialchars($link, ENT_QUOTES, 'UTF-8');
	$linkSeguro = preg_match('~^https?://~i', $link) ? $linkHtml : '';
	$linkExibicao = $linkSeguro ? '<a href="'.$linkSeguro.'" target="_blank" rel="noopener noreferrer">'.$linkHtml.'</a>' : $linkHtml;
	$editarJs = htmlspecialchars('editar('.json_encode((string)$id).','.json_encode($titulo).','.json_encode($link).')', ENT_QUOTES, 'UTF-8');
	echo <<<HTML
<article class="bc-video-card"><div class="bc-video-head"><i class="fa fa-video"></i><span>{$tituloHtml}</span></div><div class="bc-video-info"><label for="ordem_{$id}">Posição</label> <input type="number" name="ordem" id="ordem_{$id}" value="{$ordem}" onblur="editarOrdem('{$id}')"><p style="margin-top:12px">Link: {$linkExibicao}</p></div><div class="bc-video-actions"><big><a class="btn btn-info-light btn-sm" href="#" onclick="{$editarJs}" title="Editar Dados"><i class="fa fa-edit "></i></a></big>

<big><a href="#" class="btn btn-danger-light btn-sm" onclick="excluir('{$id}')" title="Excluir"><i class="fa fa-trash-can text-danger"></i></a></big>


</div></article>
HTML;
}


if ($linhas > 0) echo "</div>";
echo '<div id="mensagem-excluir"></div>';
?>



<script>if(typeof bcVideoSearch==="function")bcVideoSearch();</script>

<script type="text/javascript">
	function editar(id, titulo, link) {
		$('#mensagem').text('');
		$('#titulo_inserir').text('Editar Registro');

		$('#id').val(id);
		$('#titulo').val(titulo);
		$('#link').val(link);

		$('#modalForm').modal('show');
	}




	function limparCampos() {
		$('#id').val('');
		$('#titulo').val('');
		$('#link').val('');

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

<script type="text/javascript">
	function editarOrdem(id){
		var posicao = $('#ordem_'+id).val();
		 $.ajax({
        url: 'paginas/' + pag + "/editar_posicao.php",
        method: 'POST',
        data: { id, posicao },
        dataType: "html",

        success: function (result) {
            listar();
        }
    });
	}
</script>