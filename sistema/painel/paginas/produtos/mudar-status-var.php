<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
$empresa = (int) ($_SESSION['empresa'] ?? 0);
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
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) { http_response_code(400); exit('Variação inválida'); }
$stmt = $pdo->prepare("SELECT 1 FROM variacoes v JOIN produtos p ON p.id = v.produto AND p.empresa = v.empresa WHERE v.id = ? AND v.empresa = ?");
$stmt->execute([$id, $empresa]);
if (!$stmt->fetchColumn()) { http_response_code(404); exit('Variação não encontrada'); }
$acao = $_POST['acao'] ?? '';
if (!in_array($acao, ['Sim','Não'], true)) { http_response_code(400); exit('Status inválido'); }
$stmt = $pdo->prepare("UPDATE variacoes SET ativo = ? WHERE id = ? AND empresa = ?");
$stmt->execute([$acao, $id, $empresa]);
echo 'Alterado com Sucesso';
