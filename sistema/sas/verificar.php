<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../conexao.php';

$id = (int) ($_SESSION['id'] ?? 0);
$usuario_sas = false;
if ($id > 0 && !empty($_SESSION['aut_token_SaL1P'])) {
    $stmt_sas = $pdo->prepare("SELECT id, empresa, ativo, nivel FROM usuarios WHERE id = :id LIMIT 1");
    $stmt_sas->execute(['id' => $id]);
    $usuario_sas = $stmt_sas->fetch(PDO::FETCH_ASSOC);
}
if (!$usuario_sas || (int) $usuario_sas['empresa'] !== 0 || $usuario_sas['ativo'] !== 'Sim') {
    http_response_code(403);
    echo '<script>window.location.replace("../login")</script>';
    exit;
}
$_SESSION['nivel'] = $usuario_sas['nivel'];
