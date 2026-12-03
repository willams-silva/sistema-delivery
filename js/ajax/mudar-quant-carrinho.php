<?php 
@session_start();
require_once('../../sistema/conexao.php');
require_once __DIR__ . '/bc-loja-guard.php';

$id = (int)($_POST['id'] ?? 0);
$id_empresa = (int)($_SESSION['empresa'] ?? 0);
$sessao = (string)($_SESSION['sessao_usuario'] ?? '');
if (!$id || !$id_empresa || !$sessao) { http_response_code(403); exit('Sessão inválida.'); }
$acao = $_POST['acao'];
$quantidade = $_POST['quantidade'];

if($acao == 'menos'){
  $quant = $quantidade - 1;
}else{
	$quant = $quantidade + 1;    
}





$query = $pdo->prepare('SELECT * FROM carrinho WHERE id=? AND empresa=? AND sessao=?');
$query->execute([$id,$id_empresa,$sessao]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if (!$res) { http_response_code(403); exit('Item indisponível nesta sessão.'); }
$total_item = @$res[0]['total_item'];
$quantidade = @$res[0]['quantidade'];
$produto = (int)$res[0]['produto'];
$quant = $quantidade + ($acao === 'menos' ? -1 : 1);
if (!in_array($acao,['menos','mais'],true) || $quant <= 0) exit('Quantidade inválida.');
if($total_item > 0 and $quantidade > 0){
	$valor_unit = $total_item / $quantidade;
}else{
	$valor_unit = 0;
}


$novo_valor = $quant * $valor_unit;

$query = $pdo->query("SELECT * FROM produtos where id = '$produto' and empresa = '$id_empresa'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$id_categoria = @$res[0]['categoria'];
$valor_produto = @$res[0]['valor_venda'];
$estoque = @$res[0]['estoque'];
$tem_estoque = @$res[0]['tem_estoque'];


//ver se possui a quantidade de produtos comprados
if($acao != 'menos' and $estoque <= 1 and $tem_estoque == 'Sim'){
	echo 'Quantidade em Estoque insuficiente, possui apenas '.$estoque.' Itens';
	exit();
}


//abater produto estoque
if($tem_estoque == 'Sim'){
	if($acao == 'menos'){
  $total_produtos = $estoque + 1;
}else{
	$total_produtos = $estoque - 1;
}


$pdo->query("UPDATE produtos SET estoque = '$total_produtos' where id = '$produto' and empresa = '$id_empresa'"); 
}



$pdo->query("UPDATE carrinho set quantidade = '$quant' WHERE id = '$id' AND empresa = '$id_empresa'"); 

$id_edicao = 0;
if (@$_SESSION['id_edicao'] != "") {
	$id_edicao = (int)$_SESSION['id_edicao'];

	//adicionar o total item na tabela de vendas
	$query = $pdo->query("SELECT * FROM vendas where id = '$id_edicao' and empresa = '$id_empresa'");
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	$valor_venda = @$res[0]['valor'];

	if($acao == 'menos'){
	  $total_venda = $valor_venda - $total_item;
	}else{
		$total_venda = $valor_venda + $total_item;    
	}
	
	$pdo->query("UPDATE vendas SET valor = '$total_venda' where id = '$id_edicao' and empresa = '$id_empresa'");
}

echo 'Alterado com Sucesso';

 ?>