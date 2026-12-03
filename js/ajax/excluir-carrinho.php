<?php 
@session_start();
require_once('../../sistema/conexao.php');
require_once __DIR__ . '/bc-loja-guard.php';

$id = (int)($_POST['id'] ?? 0);
$id_empresa = (int)($_SESSION['empresa'] ?? 0);
$id_sabor = 0;
$sessao = @$_SESSION['sessao_usuario'];

if (!$id || !$id_empresa || !$sessao) { http_response_code(403); exit('Sessão inválida.'); }
$query = $pdo->prepare('SELECT * FROM carrinho WHERE id=? AND empresa=? AND sessao=?');
$query->execute([$id,$id_empresa,$sessao]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if (!$res) { http_response_code(403); exit('Item indisponível nesta sessão.'); }
$id_sabor = (int)($res[0]['id_sabor'] ?? 0);
$produto = (int)$res[0]['produto'];
$id_edicao_validado = (int)($_SESSION['id_edicao'] ?? 0);
if ($id_edicao_validado && (int)$res[0]['pedido'] !== $id_edicao_validado) { http_response_code(403); exit('Pedido inválido.'); }
$quantidade = $res[0]['quantidade'];
$total_item = $res[0]['total_item'];


$query = $pdo->query("SELECT * FROM produtos where id = '$produto' and empresa = '$id_empresa' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$estoque = @$res[0]['estoque'];
$tem_estoque = @$res[0]['tem_estoque'];

$pdo->query("DELETE FROM carrinho WHERE id = '$id' AND empresa = '$id_empresa'");
$pdo->query("DELETE from temp where carrinho = '$id' and empresa = '$id_empresa'");



if($id_sabor > 0){
$pdo->query("DELETE FROM carrinho where sessao = '$sessao' and empresa = '$id_empresa' and (item = '$id_sabor' or id_sabor = '$id_sabor')");
}


$id_edicao = 0;
if (@$_SESSION['id_edicao'] != "") {
	$id_edicao = $id_edicao_validado;

	//adicionar o total item na tabela de vendas
	$query = $pdo->query("SELECT * FROM vendas where id = '$id_edicao' and empresa = '$id_empresa'");
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	$valor_venda = @$res[0]['valor'];
	$total_pago = @$res[0]['total_pago'];

	$total_venda = $valor_venda - ($total_item * $quantidade);

	if($total_pago > $valor_venda){
		$troco = $total_pago - $total_venda;		
	}else{
		$troco = 0;
		$total_pago = $total_venda;
	}

	
	$pdo->query("UPDATE vendas SET valor = '$total_venda', total_pago = '$total_pago', troco = '$troco' where id = '$id_edicao' and empresa = '$id_empresa'");
	
	}

echo 'Excluido com Sucesso';

 ?>