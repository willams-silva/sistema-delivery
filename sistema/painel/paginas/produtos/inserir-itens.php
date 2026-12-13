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
$id_empresa=$empresa;
require_once("../../buscar_config.php");
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, refaça o Login!';
	exit();
}

$tabela = 'itens_grade';

$texto = @$_POST['texto'];
$produto = $_POST['id_item_produto'];
$valor = $_POST['valor'];
$limite = $_POST['limite'];
$grade = $_POST['id'];
$id_item_editar = $_POST['id_item_editar'];

$q=$pdo->prepare("SELECT adicional FROM grades WHERE id=? AND produto=? AND empresa=?");
$q->execute([$grade,$produto,$empresa]);
$modo=$q->fetchColumn();
if ($modo===false) exit('Grade ou produto inválido');
$valor = str_replace(',', '.', $valor);

$adicional = @$_POST['adicional'];
$e_adicional = $modo;

if($e_adicional == 'Sim' and $adicional == ""){
	echo 'Selecione um adicional!';
	exit();
}

if($e_adicional != 'Sim' and $texto == ""){
	echo 'Digite o Texto do Item!';
	exit();
}


if($adicional == ""){
	$adicional = 0;
}


if($e_adicional == 'Sim'){
	$query = $pdo->prepare("SELECT * FROM adicionais WHERE id=? AND empresa=?");
    $query->execute([$adicional,$empresa]);
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	if (!$res) exit('Adicional inválido');
	$texto = $res[0]['nome'];

}



$valor = str_replace(',', '.', $valor);

if ($e_adicional !== 'Sim') $adicional=0;
if ($id_item_editar !== '') {
 $q=$pdo->prepare("SELECT 1 FROM itens_grade WHERE id=? AND grade=? AND produto=? AND empresa=?");
 $q->execute([$id_item_editar,$grade,$produto,$empresa]);
 if (!$q->fetchColumn()) exit('Item inválido');
}
if($id_item_editar == ""){
$query = $pdo->prepare("INSERT INTO $tabela SET produto = :produto, grade = :grade, valor = :valor, texto = :texto, limite = :limite, ativo = 'Sim', adicional = :adicional, empresa = :empresa ");
}else{
	$query = $pdo->prepare("UPDATE $tabela SET valor = :valor, texto = :texto, limite = :limite, adicional = :adicional WHERE id=:id AND grade=:grade AND produto=:produto AND empresa=:empresa");
}

$query->bindValue(":valor", "$valor");
$query->bindValue(":texto", "$texto");
$query->bindValue(":limite", "$limite");
$query->bindValue(':produto',$produto);
$query->bindValue(':grade',$grade);
$query->bindValue(':empresa',$empresa);
$query->bindValue(':adicional',$adicional);
if ($id_item_editar !== '') $query->bindValue(':id',$id_item_editar);
if (!$query->execute()) exit('Falha ao salvar');

echo 'Salvo com Sucesso';