<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit(json_encode(['encontrado'=>false,'mensagem'=>'Método não permitido'],JSON_UNESCAPED_UNICODE)); }
$empresa = (int) ($_SESSION['empresa'] ?? 0);
$operador = (int) ($_SESSION['id'] ?? 0);
if ($empresa < 1 || $operador < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit(json_encode(['encontrado'=>false,'mensagem'=>'Sessão inválida'],JSON_UNESCAPED_UNICODE)); }
$stmt = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim' LIMIT 1");
$stmt->execute([$operador]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit(json_encode(['encontrado'=>false,'mensagem'=>'Operador não autorizado'],JSON_UNESCAPED_UNICODE)); }
if ($user['nivel'] !== 'Administrador') {
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pdv' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit(json_encode(['encontrado'=>false,'mensagem'=>'Sem permissão para acessar o PDV'],JSON_UNESCAPED_UNICODE)); }
}


$cpf = preg_replace('/\D+/', '', (string)($_POST['cpf'] ?? ''));
if (strlen($cpf) !== 11) {
    echo json_encode(['encontrado' => false, 'mensagem' => 'CPF inválido. Digite 11 números.']);
    exit;
}
try {
    // O cadastro pode conter CPF com ou sem pontuação.
    $stmt = $pdo->prepare("SELECT id, nome FROM clientes WHERE empresa = :empresa AND REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '') = :cpf LIMIT 1");
    $stmt->execute([':empresa' => $_SESSION['empresa'], ':cpf' => $cpf]);
    $cliente = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($cliente) {
        echo json_encode(['encontrado' => true, 'id' => (int)$cliente['id'], 'nome' => $cliente['nome']], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['encontrado' => false, 'mensagem' => 'CPF não cadastrado. Clique em + para cadastrar.'], JSON_UNESCAPED_UNICODE);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['encontrado' => false, 'mensagem' => 'Falha ao consultar cliente.']);
}
