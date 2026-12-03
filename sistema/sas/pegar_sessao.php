<?php
@session_start();
require_once __DIR__ . '/../conexao.php';
$uid = (int)($_SESSION['id'] ?? 0);
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$q = $pdo->prepare("SELECT id FROM usuarios WHERE id = ? AND empresa = 0 AND nivel = 'Administrador' AND ativo = 'Sim'");
$q->execute([$uid]);
if (!$q->fetchColumn() || !$id || $id < 1) { http_response_code(403); exit; }
$q = $pdo->prepare("SELECT id FROM empresas WHERE id = ?");
$q->execute([$id]);
if (!$q->fetchColumn()) { http_response_code(404); exit; }
$_SESSION['empresa_admin'] = $id;
$_SESSION['empresa'] = $id;
