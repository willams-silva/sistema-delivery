<?php 
@session_start();
require_once('../../sistema/conexao.php');
require_once __DIR__ . '/bc-loja-guard.php';

$id_empresa = @$_SESSION['empresa'];
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, acesse novamente!';
	exit();
}
require_once("../../sistema/painel/buscar_config.php");

$produto = (int)($_POST['produto'] ?? 0);
$id_empresa = (int)$id_empresa;
//$telefone = $_POST['telefone'];
//$nome = $_POST['nome'];
$quantidade = filter_var(@$_POST['quantidade'], @FILTER_SANITIZE_STRING);
$total_item = filter_var(@$_POST['total_item'], @FILTER_SANITIZE_STRING);
$obs = filter_var(@$_POST['obs'], @FILTER_SANITIZE_STRING);
$sessao = @$_SESSION['sessao_usuario'];
$valor_produto = @$_POST['valor_produto'];
$mesa = (int)($_POST['mesa'] ?? 0);
if (!$produto || !is_numeric($quantidade) || $quantidade <= 0 || !is_numeric($total_item) || $total_item < 0 || ($valor_produto !== '' && $valor_produto !== null && !is_numeric($valor_produto))) exit('Dados inválidos');

$query = $pdo->query("SELECT * FROM produtos where id = '$produto' and empresa = '$id_empresa'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if (!$res) { http_response_code(403); exit('Produto indisponível nesta loja.'); }
$id_categoria = $res[0]['categoria'];
$estoque = $res[0]['estoque'];
$tem_estoque = $res[0]['tem_estoque'];
$valor_venda = $res[0]['valor_venda'];
$preparado = $res[0]['preparado'];

$status = '';
if($preparado != 'Não'){
    $status = 'Aguardando';
}

if($valor_produto == ""){
	$valor_produto = $valor_venda;
}

//ver se possui a quantidade de produtos comprados
if($quantidade > $estoque and $tem_estoque == 'Sim'){
	echo 'Quantidade em Estoque insuficiente, possui apenas '.$estoque.' Itens';
	exit();
}


// Descartar referência de edição inexistente ou de outra loja.
$bcEdicao = (int)($_SESSION['id_edicao'] ?? 0);
if ($bcEdicao > 0) {
    $bcVenda = $pdo->prepare("SELECT id FROM vendas WHERE id=? AND empresa=?");
    $bcVenda->execute([$bcEdicao,(int)$id_empresa]);
    if (!$bcVenda->fetchColumn()) unset($_SESSION['id_edicao']);
} else {
    unset($_SESSION['id_edicao']);
}
$id_edicao = 0;
if (@$_SESSION['id_edicao'] != "") {
	$id_edicao = (int)$_SESSION['id_edicao'];

	//adicionar o total item na tabela de vendas
	$query = $pdo->query("SELECT * FROM vendas where id = '$id_edicao' and empresa = '$id_empresa'");
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	if (!$res) { http_response_code(403); exit('Venda inválida nesta loja.'); }
	$valor_venda = @$res[0]['valor'];
	$total_pago = @$res[0]['total_pago'];

	$total_venda = $valor_venda + ($total_item * $quantidade);

	if($total_pago > $valor_venda){
		$troco = $total_pago - $total_venda;		
	}else{
		$troco = 0;
		$total_pago = $total_venda;
	}

	
	$pdo->query("UPDATE vendas SET valor = '$total_venda', total_pago = '$total_pago', troco = '$troco' where id = '$id_edicao' and empresa = '$id_empresa'");
}

if($mesa > 0){
	$total_item = $total_item * $quantidade;
}

$query = $pdo->prepare("INSERT INTO carrinho SET sessao = '$sessao', cliente = '0', produto = '$produto', quantidade = '$quantidade', total_item = '$total_item', obs = :obs, pedido = '$id_edicao', data = curDate(), mesa = '$mesa', nome_cliente = '', valor_unitario = '$valor_produto', status = '$status', hora = curTime(), empresa = '$id_empresa' ");
$query->bindValue(":obs", "$obs");
$query->execute();
$id_carrinho = $pdo->lastInsertId();
echo 'Inserido com Sucesso';


//limpar os ingredientes e adicionais
$pdo->query("UPDATE temp SET carrinho = '$id_carrinho' where sessao = '$sessao' and carrinho = '0' and empresa = '$id_empresa'"); 

