<?php
// Dedicated endpoint for the meat catalog. No stock movement before checkout.
session_start();
header('Content-Type: application/json; charset=utf-8');
function bc_meat_reply($code,$message){http_response_code($code);echo json_encode(['message'=>$message],JSON_UNESCAPED_UNICODE);exit;}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') bc_meat_reply(405,'Método inválido.');
if (($_SESSION['url_site'] ?? '') !== 'atacadaodascarnes') bc_meat_reply(403,'Loja inválida.');
require_once '../../sistema/conexao.php';
$company=(int)($_SESSION['empresa'] ?? 0);
$session=(string)($_SESSION['sessao_usuario'] ?? '');
if (!$company || !$session || !empty($_SESSION['id_edicao']) || !empty($_SESSION['nome_mesa']) || !empty($_SESSION['pedido_balcao'])) bc_meat_reply(403,'Sessão de delivery inválida.');
$stmt=$pdo->prepare("SELECT empresa FROM config WHERE url_site=? AND empresa=? LIMIT 1");
$stmt->execute(['atacadaodascarnes',$company]);
if (!$stmt->fetchColumn()) bc_meat_reply(403,'Empresa inválida.');
// Fail closed until checkout and stock semantics have been verified.
bc_meat_reply(409,'Carrinho por peso em validação.');
