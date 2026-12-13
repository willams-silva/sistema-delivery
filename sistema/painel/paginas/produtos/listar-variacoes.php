<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
$empresa = $id_empresa = (int) ($_SESSION['empresa'] ?? 0);
$operador = (int) ($_SESSION['id'] ?? 0);
if ($empresa < 1 || $operador < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit('Sessão inválida'); }
$auth = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim'");
$auth->execute([$operador]);
$user = $auth->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit('Operador não autorizado'); }
if ($user['nivel'] !== 'Administrador') {
    $auth = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'produtos' LIMIT 1");
    $auth->execute([$operador, $empresa]);
    if (!$auth->fetchColumn()) { http_response_code(403); exit('Sem permissão'); }
}

$tabela = 'variacoes';

$id = $_POST['id'];

$query = $pdo->prepare("SELECT v.* FROM variacoes v JOIN produtos p ON p.id=v.produto AND p.empresa=v.empresa WHERE v.produto=? AND v.empresa=? ORDER BY v.id DESC");
$query->execute([(int)$id,$empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if ($total_reg > 0) {

	echo <<<HTML
	<small>
	<table class="table table-hover table-bordered text-nowrap border-bottom dt-responsive">
	<thead> 
	<tr> 
	<th>Nome</th>	
	<th>Sigla</th> 	
	<th>Valor</th> 		
	<th>Ações</th>
	</tr> 
	</thead> 
	<tbody>	
HTML;

	for ($i = 0; $i < $total_reg; $i++) {
		foreach ($res[$i] as $key => $value) {
		}
		$id = $res[$i]['id'];
		$nome = $res[$i]['nome'];
		$sigla = $res[$i]['sigla'];
		$valor = $res[$i]['valor'];
		$ativo = $res[$i]['ativo'];
		$produto = $res[$i]['produto'];

		$valorF = number_format($valor, 2, ',', '.');

		$query2 = $pdo->prepare("SELECT * FROM produtos WHERE id=? AND empresa=?");
    $query2->execute([$produto,$empresa]);
	$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
	$categoria_p = $res2[0]['categoria'];

	$query2 = $pdo->prepare("SELECT vc.* FROM variacoes_cat vc JOIN categorias c ON c.id=vc.categoria WHERE vc.categoria=? AND vc.sigla=? AND c.empresa=? ORDER BY vc.id ASC");
    $query2->execute([$categoria_p,$sigla,$empresa]);
	$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
	$id_variacoes_cat = $res2[0]['id'] ?? '';


		if ($ativo == 'Sim') {
			$icone = 'fa-check-square';
			$titulo_link = 'Desativar Item';
			$acao = 'Não';
			$classe_linha = '';
		} else {
			$icone = 'fa-square-o';
			$titulo_link = 'Ativar Item';
			$acao = 'Sim';
			$classe_linha = '#c4c4c4';
		}



		echo <<<HTML
<tr>
<td style="color:{$classe_linha}">{$nome}</td>
<td style="color:{$classe_linha}">{$sigla}</td>
<td style="color:{$classe_linha}">R$ {$valorF}</td>

<td>


<div class="dropdown" style="display: inline-block;">                      
	<a href="#" aria-expanded="false" aria-haspopup="true" data-bs-toggle="dropdown" class="dropdown btn btn-danger-light btn-sm"><i class="fe fe-trash-2 text-danger"></i> 
	</a>
		<div  class="dropdown-menu tx-13">
			<div class="dropdown-item-text botao_excluir_listar">
			<p>Confirmar Exclusão? <a href="#" onclick="excluirVar('{$id}')"><span class="botao_excluir_listar_sim">Sim</span></a></p>
			</div>
		</div>
</div>


		<a class="btn btn-success-light btn-sm" href="#" onclick="ativarVar('{$id}', '{$acao}')" title="{$titulo_link}"><i class="fa {$icone}"></i></a>


<a class="btn btn-info btn-sm" href="#" onclick="editarVa('{$id}', '{$id_variacoes_cat}', '{$valor}', '{$nome}')" title="Editar Variação"><i class="fa fa-edit"></i></a>


</td>
</tr>
HTML;
	}

	echo <<<HTML
	</tbody>
	<small><div align="center" id="mensagem-excluir-var"></div></small>
	</table>
	</small>
HTML;
} else {
	echo '<small>Não possui nenhuma variação cadastrada!</small>';
}

?>

<script type="text/javascript">
		function editarVa(id, sigla, valor, nome) {

		$('#valor_var').val(valor);
		$('#variacao').val(sigla).change();		
		$('#id_it_var').val(id);

		$('#btn_grade').text('Editar');

	}
</script>