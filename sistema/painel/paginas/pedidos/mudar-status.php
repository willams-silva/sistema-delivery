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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pedidos' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}

$id_empresa=$empresa;
require_once("../../buscar_config.php");
$tabela = 'vendas';

@session_start();
$id_usuario = @$_SESSION['id'];

$id = filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$acao = $_POST['acao'] ?? '';
if (!$id || !in_array($acao,['Aceito','Preparando','Entrega','Finalizado'],true)) { http_response_code(400); exit('Pedido ou status inválido.'); }
$telefone = @$_POST['telefone'];
$total = @$_POST['total'];
$pagamento = @$_POST['pagamento'];
$texto = @$_POST['texto'];



$query = $pdo->prepare("SELECT * FROM vendas WHERE id=? AND empresa=?");
$query->execute([$id,$id_empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if (!$total_reg) { http_response_code(404); exit('Pedido não localizado.'); }
if ($total_reg > 0) {
	$valor = $res[0]['valor'];
	$entrega = $res[0]['entrega'];
	$cliente = $res[0]['cliente'];
	$forma_pgto = $res[0]['tipo_pgto'];
	$pago = $res[0]['pago'];
}

if($acao == 'Finalizado'){
	if($pago !== 'Sim'){
		echo 'O pedido ainda está pendente de pagamento, dê a baixa no pagamento antes!';
		exit();
	}
}


//verificar caixa aberto
$query1 = $pdo->prepare("SELECT * FROM caixas WHERE operador=? AND empresa=? AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1");
$query1->execute([(int)$id_usuario,$id_empresa]);
$res1 = $query1->fetchAll(PDO::FETCH_ASSOC);
if (@count($res1) > 0) {
	$id_caixa = @$res1[0]['id'];
} else {
	$id_caixa = 0;
}

$query2 = $pdo->prepare("SELECT * FROM formas_pgto WHERE nome=? AND empresa=?");
$query2->execute([$pagamento,$id_empresa]);
$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
if (@count($res2) > 0) {
	$id_tipo_pgto = $res2[0]['id'];
}



if ($acao == 'Finalizado') {
	$st=$pdo->prepare("UPDATE vendas SET status=?, usuario_baixa=? WHERE id=? AND empresa=? AND pago='Sim'");
$st->execute([$acao,(int)$id_usuario,$id,$id_empresa]);




	
} else {
	$st=$pdo->prepare("UPDATE vendas SET status=? WHERE id=? AND empresa=?");
$st->execute([$acao,$id,$id_empresa]);
    // Registra o momento do aceite manual para o segundo temporizador.
    if ($acao === 'Aceito') {
        try {
            $registro = $pdo->prepare("INSERT INTO automacao_pedidos_estado (empresa,venda_id,aceito_em,imprimir_pendente) VALUES (?,?,NOW(),0) ON DUPLICATE KEY UPDATE aceito_em=VALUES(aceito_em)");
            $registro->execute(array((int)$id_empresa, (int)$id));
        } catch (PDOException $e) {
            // Compatibilidade enquanto a migracao SQL ainda nao foi aplicada.
            error_log('Automacao pedidos: ' . $e->getMessage());
        }
    }
}

$telefone = '55' . preg_replace('/[ ()-]+/', '', $telefone);

if ($api_whatsapp != 'Não' and $acao == 'Entrega') {
	$mensagem = '*----------ATENÇÃO----------* %0A%0A';

	$mensagem .= $texto . '%0A';
	$mensagem .= '*Total:* R$ ' . $total . '%0A';
	$mensagem .= '*Pagamento:* ' . $pagamento . '%0A';
	$data_mensagem = date('Y-m-d H:i:s');
	$telefone_envio = $telefone;
	require ("../../../../js/ajax/api_texto.php");
}


if ($api_whatsapp != 'Não' and $acao == 'Aceito') {
	$mensagem = '*----------ATENÇÃO----------* %0A%0A';

	$mensagem .= 'Seu Pedido foi aceito, em breve iremos preparar!! %0A';
	$mensagem .= '*Total:* R$ ' . $total . '%0A';
	$mensagem .= '*Pagamento:* ' . $pagamento . '%0A';
	$data_mensagem = date('Y-m-d H:i:s');
	$telefone_envio = $telefone;
	require ("../../../../js/ajax/api_texto.php");

	if($delivery_monitor == 'Sim'){
		//atualizar status dos campos do carrinho
		$st=$pdo->prepare("UPDATE carrinho SET status='Aguardando' WHERE pedido=? AND empresa=?");
$st->execute([$id,$id_empresa]);
	}
}


if ($api_whatsapp != 'Não' and $acao == 'Preparando') {
	$mensagem = '*----------ATENÇÃO----------* %0A%0A';

	$mensagem .= 'Seu Pedido entrou em preparo!!';	
	$data_mensagem = date('Y-m-d H:i:s');
	$telefone_envio = $telefone;
	require ("../../../../js/ajax/api_texto.php");
}


echo 'Alterado com Sucesso***';




?>