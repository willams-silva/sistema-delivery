<?php
$tabela = 'alertas_sas';
require_once("../../../conexao.php");
@session_start();
$id_usuario = @$_SESSION['id'];

$query = $pdo->query("SELECT * from $tabela order by id desc");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
echo '<div class="bc-alertas-grid">';
foreach ($res as $registro) {
$id = (int)$registro['id'];
$titulo = htmlspecialchars($registro['titulo'], ENT_QUOTES, 'UTF-8');
$tituloF = htmlspecialchars(rawurlencode($registro['titulo']), ENT_QUOTES, 'UTF-8');
$textoF = htmlspecialchars(rawurlencode($registro['texto']), ENT_QUOTES, 'UTF-8');
$dataF = htmlspecialchars(implode('/', array_reverse(explode('-', $registro['data']))), ENT_QUOTES, 'UTF-8');
$ativo = $registro['ativo'] === 'Sim';
$acao = $ativo ? 'Não' : 'Sim';
$icone = $ativo ? 'fa-check-square' : 'fa-square-o';
$status = $ativo ? 'Ativo' : 'Inativo';
$link = $ativo ? 'Desativar alerta' : 'Ativar alerta';
echo <<<HTML
<article class="bc-alerta"><div class="bc-alerta-head"><i class="fa fa-bell"></i><span>{$titulo}</span></div><div class="bc-alerta-meta"><i class="fa fa-calendar"></i> {$dataF} &nbsp; · &nbsp; {$status}</div><div class="bc-alerta-actions"><button type="button" class="btn btn-info-light" onclick="editar('{$id}','{$tituloF}','{$textoF}')" title="Editar alerta"><i class="fa fa-edit"></i></button><button type="button" class="btn btn-danger-light" onclick="excluir('{$id}')" title="Excluir alerta"><i class="fa fa-trash-can"></i></button><button type="button" class="btn btn-success-light" onclick="ativar('{$id}','{$acao}')" title="{$link}"><i class="fa {$icone}"></i></button></div></article>
HTML;
}
echo '</div><div id="mensagem-excluir"></div>';
if (!$linhas) echo '<div class="bc-alerta-empty"><i class="fa fa-bell"></i>Nenhum alerta cadastrado.</div>';
?>
<script>if(typeof filtrarAlertas==='function') filtrarAlertas();</script>
<script type="text/javascript">
	function editar(id, titulo, texto) {
		$('#mensagem').text('');
		$('#titulo_inserir').text('Editar Registro');

		$('#titulo').val(decodeURIComponent(titulo));
		$('#trumbowyg-editor').trumbowyg('html', decodeURIComponent(texto)); // Atualiza o conteúdo do editor
		
		$('#id').val(id);
		
		$('#modalForm').modal('show');
	}


	
	function limparCampos() {
		$('#id').val('');
		$('#titulo').val('');
		$('#trumbowyg-editor').trumbowyg('html', ''); // Limpa o conteúdo
		
		$('#ids').val('');
		$('#btn-deletar').hide();
	}




	
</script>


