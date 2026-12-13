<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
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

require_once("../../buscar_config.php");
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, refaça o Login!';
	exit();
}
$produto = filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$variacao = filter_var($_POST['variacao'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$id_editar = $_POST['id_item'] ?? '';
$valor = str_replace(',', '.', (string)($_POST['valor'] ?? ''));
if (!$produto || !$variacao || !is_numeric($valor) || ($id_editar !== '' && !filter_var($id_editar,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]))) exit('Dados inválidos');
$q = $pdo->prepare("SELECT vc.* FROM variacoes_cat vc JOIN categorias c ON c.id=vc.categoria JOIN produtos p ON p.categoria=c.id AND p.empresa=c.empresa WHERE vc.id=? AND p.id=? AND c.empresa=?");
$q->execute([$variacao,$produto,$empresa]);
$v=$q->fetch(PDO::FETCH_ASSOC);
if (!$v) exit('Variação ou produto inválido');
$sigla=str_replace(' ','',$v['sigla']);
if ($id_editar === '') {
    $q=$pdo->prepare("SELECT 1 FROM variacoes WHERE sigla=? AND produto=? AND empresa=?");
    $q->execute([$sigla,$produto,$empresa]);
    if ($q->fetchColumn()) exit('Valor Já Cadastrado para essa variação');
    $q=$pdo->prepare("INSERT INTO variacoes (nome,produto,sigla,valor,descricao,ativo,empresa) VALUES (?,?,?,?,?,'Sim',?)");
    $q->execute([$v['nome'],$produto,$sigla,$valor,$v['descricao'],$empresa]);
} else {
    $q=$pdo->prepare("SELECT 1 FROM variacoes WHERE id=? AND produto=? AND empresa=?");
    $q->execute([$id_editar,$produto,$empresa]);
    if (!$q->fetchColumn()) exit('Variação não encontrada');
    $q=$pdo->prepare("UPDATE variacoes SET nome=?,sigla=?,valor=?,descricao=? WHERE id=? AND produto=? AND empresa=?");
    $q->execute([$v['nome'],$sigla,$valor,$v['descricao'],$id_editar,$produto,$empresa]);
}
echo 'Salvo com Sucesso';
