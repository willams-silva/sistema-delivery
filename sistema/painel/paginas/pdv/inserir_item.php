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
$id_usuario=$operador;
require_once('../../buscar_config.php');
$tabela = 'itens_venda';




$quantidade = trim((string)($_POST['quantidade'] ?? ''));
$quantidade = str_replace(',', '.', $quantidade);
$id_produto=filter_var($_POST['id_produto']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id_produto || !preg_match('/^\d{1,9}(\.\d{1,3})?$/D',$quantidade) || (float)$quantidade<=0) exit('Produto ou quantidade inválida');

$query=$pdo->prepare("SELECT * FROM produtos WHERE id=? AND empresa=? AND ativo='Sim'");
$query->execute([$id_produto,$empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if (!$res) exit('Produto indisponível');
$estoque = $res[0]['estoque'];
$valor = $res[0]['valor_venda'];
$tem_estoque = $res[0]['tem_estoque'];
$unidade = $res[0]['unidade'];

$promocao = $res[0]['promocao'];
	$valor_promocao = $res[0]['val_promocional'];

	
	if($promocao == 'Sim' and $valor_promocao > 0){
		$valor = $valor_promocao;
	}

$query3 = $pdo->query("SELECT * FROM unidade_medida where id = '$unidade'");
	$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
	if(@count($res3) > 0){
		$nome_unidade = $res3[0]['nome'];
	}else{
		$nome_unidade = 'Sem Unidade';
	}


if($valor <= 0){
	echo 'O valor do produto tem que ser maior que zero';
	exit();
}

if($quantidade > $estoque and $tem_estoque == 'Sim'){
	echo 'A quantidade de produtos não pode ser maior que a quantidade em estoque, por enquanto você tem '.$estoque.' itens deste produto no estoque!';
	exit();
}

$total = $quantidade * $valor;

echo 'Inserido com Sucesso*'.$quantidade.'*'.$total.'*'.$valor.'*'.$id_produto;




?>
