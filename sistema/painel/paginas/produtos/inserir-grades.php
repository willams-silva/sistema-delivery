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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'produtos' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}

$id_empresa = $empresa;
require_once("../../buscar_config.php");
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, refaça o Login!';
	exit();
}

$tabela = 'grades';

$texto = $_POST['texto'];
$tipo_item = $_POST['tipo_item'];
$valor_item = $_POST['valor_item'];
$limite = $_POST['limite'];
$produto = $_POST['id'];
$nome_comprovante = $_POST['nome_comprovante'];
$adicional = $_POST['adicional'];
$id_grade_editar = $_POST['id_grade_editar'];
$valor_item = str_replace(',', '.', $valor_item);

$produto = filter_var($produto,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$q=$pdo->prepare("SELECT 1 FROM produtos WHERE id=? AND empresa=?");
$q->execute([$produto,$empresa]);
if (!$produto || !$q->fetchColumn()) exit('Produto inválido');
if ($id_grade_editar !== '') {
 $q=$pdo->prepare("SELECT 1 FROM grades WHERE id=? AND produto=? AND empresa=?");
 $q->execute([$id_grade_editar,$produto,$empresa]);
 if (!$q->fetchColumn()) exit('Grade inválida');
}
if($id_grade_editar == ""){
	$query = $pdo->prepare("INSERT INTO $tabela SET produto = :produto, tipo_item = :tipo_item, valor_item = :valor_item, texto = :texto, limite = :limite, ativo = 'Sim', nome_comprovante = :nome_comprovante, adicional = :adicional, empresa = :empresa ");
}else{
	$query = $pdo->prepare("UPDATE $tabela SET tipo_item = :tipo_item, valor_item = :valor_item, texto = :texto, limite = :limite, nome_comprovante = :nome_comprovante, adicional = :adicional WHERE id = :id AND produto = :produto AND empresa = :empresa");
}



$query->bindValue(":tipo_item", "$tipo_item");
$query->bindValue(":valor_item", "$valor_item");
$query->bindValue(":texto", "$texto");
$query->bindValue(":limite", "$limite");
$query->bindValue(":nome_comprovante", "$nome_comprovante");
$query->bindValue(':produto',$produto);
$query->bindValue(':empresa',$empresa);
$query->bindValue(':adicional',$adicional);
if ($id_grade_editar !== '') $query->bindValue(':id',$id_grade_editar);
$query->execute();

echo 'Salvo com Sucesso';