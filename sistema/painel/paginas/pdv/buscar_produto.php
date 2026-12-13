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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pdv' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para acessar o PDV'); }
}


$id_empresa=$empresa;
require_once("../../buscar_config.php");
$tabela = 'produtos';


$codigo = trim((string)($_POST['codigo'] ?? ''));
if ($codigo === '') exit('Código do Produto não encontrado!');

$query = $pdo->prepare("SELECT * FROM produtos WHERE codigo=? AND empresa=? AND ativo='Sim'");
$query->execute([$codigo,$empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if(@count($res) > 0){
	$id = $res[0]['id'];
	$nome = $res[0]['nome'];	
	$valor_venda = $res[0]['valor_venda'];	
	$estoque = $res[0]['estoque'];			
	$foto = $res[0]['foto'];
	$categoria = $res[0]['categoria'];
	$unidade = $res[0]['unidade'];

	$query3 = $pdo->query("SELECT * FROM unidade_medida where id = '$unidade'");
	$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
	if(@count($res3) > 0){
		$nome_unidade = $res3[0]['nome'];
	}else{
		$nome_unidade = 'Sem Unidade';
	}

	$sigla_unidade = ' Itens';
	$estoque_unit = '';
	if($nome_unidade == 'Quilogramas' or $nome_unidade == 'Quilo' or $nome_unidade == 'Quilograma' or $nome_unidade == 'KG'){
		$sigla_unidade = ' (KG)';
		$estoque_unit = 'Não';
	}

	if($nome_unidade == 'Metros' or $nome_unidade == 'Metro' or $nome_unidade == 'M' or $nome_unidade == 'm'){
		$sigla_unidade = ' (m)';
		$estoque_unit = 'Não';
	}

	if($nome_unidade == 'Litro' or $nome_unidade == 'Litros' or $nome_unidade == 'L'){
		$sigla_unidade = ' (L)';
		$estoque_unit = 'Não';
	}

	// Mesma regra da listagem do PDV: tapiocas são vendidas por unidade,
	// mesmo quando a unidade antiga do cadastro é Quilogramas.
	$stmtCategoria = $pdo->prepare("SELECT nome FROM categorias WHERE id = :categoria AND empresa = :empresa LIMIT 1");
	$stmtCategoria->execute([':categoria' => $categoria, ':empresa' => $id_empresa]);
	$nomeCategoria = trim((string)$stmtCategoria->fetchColumn());
	if (mb_stripos($nomeCategoria, 'TAPIOCA') !== false) {
		$nome_unidade = 'Unidade';
		$estoque_unit = 'Sim';
	}

	echo $id.','.$estoque_unit.','.$nome.','.$nome_unidade;
}else{
	echo 'Código do Produto não encontrado!';
}



?>