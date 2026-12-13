<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
$empresa = (int) ($_SESSION['empresa'] ?? 0);
$operador = (int) ($_SESSION['id'] ?? 0);
if ($empresa < 1 || $operador < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit('Sessão inválida'); }
$stmt = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim' LIMIT 1");
$stmt->execute([$operador]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit('Operador não autorizado'); }
if ($user['nivel'] !== 'Administrador') {
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'categorias' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}

$id_empresa = $empresa;

$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id) exit('Categoria inválida.');
$query=$pdo->prepare("SELECT v.* FROM variacoes_cat v JOIN categorias c ON c.id=v.categoria AND c.empresa=v.empresa WHERE v.categoria=? AND v.empresa=? ORDER BY v.id DESC");
$query->execute([$id,$empresa]);
$res=$query->fetchAll(PDO::FETCH_ASSOC);
$total_reg=count($res);
if ($total_reg > 0) {

	echo <<<HTML
	<small>
	<table class="table table-hover table-bordered text-nowrap border-bottom dt-responsive">
	<thead> 
	<tr> 
	<th>Nome</th>	
	<th>Sigla</th> 	
	<th>Sabores</th> 		
	<th>Descrição</th> 		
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
		$descricao = $res[$i]['descricao'];
		$sabores = $res[$i]['sabores'];
        $h=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $js=static fn($v)=>htmlspecialchars(json_encode((string)$v,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_INVALID_UTF8_SUBSTITUTE),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $nomeJs=$js($nome); $siglaJs=$js($sigla); $descricaoJs=$js($descricao); $saboresJs=$js($sabores);
        $nome=$h($nome); $sigla=$h($sigla); $descricao=$h($descricao); $sabores=$h($sabores);



		echo <<<HTML
<tr class="">
<td>
{$nome}
</td>
<td>{$sigla}</td>
<td>{$sabores}</td>
<td>{$descricao}</td>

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


		<a class="btn btn-info-light btn-sm" href="#" onclick="editarVar('{$id}', {$nomeJs}, {$siglaJs}, {$descricaoJs}, {$saboresJs})" title="Editar Variações"><i class="fa fa-edit"></i></a>

		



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

<script>
	function editarVar(id, nome, sigla, descricao, sabores) {

		$('#id_var_editar').val(id);
		$('#nome_var').val(nome);
		$('#sigla').val(sigla);
		$('#descricao_var').val(descricao);
		$('#sabores').val(sabores);

		$('#btn_var').text('Editar');

	}
</script>