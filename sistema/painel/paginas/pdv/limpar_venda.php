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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pdv' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para acessar o PDV'); }
}



$usuario=$operador;
$mesa = isset($_SESSION['id_ab_mesa']) && (int)$_SESSION['id_ab_mesa'] > 0
    ? (string)(int)$_SESSION['id_ab_mesa'] : '';

if ($empresa <= 0 || $usuario <= 0) {
    http_response_code(403);
    exit('Sessão expirada. Faça login novamente.');
}
if ($mesa !== '') {
    http_response_code(400);
    exit('Esta ação só limpa vendas do balcão. Para mesas, utilize o fluxo da mesa.');
}
try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("SELECT id FROM carrinho WHERE sessao = ? AND empresa = ? AND pedido = 0 AND (mesa = '' OR mesa = '0' OR mesa IS NULL) FOR UPDATE");
    $stmt->execute([(string)$usuario, $empresa]);
    $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM temp WHERE empresa = ? AND carrinho IN ($placeholders) AND tabela = 'adicionais'");
        $stmt->execute(array_merge([$empresa], $ids));
        $stmt = $pdo->prepare("DELETE FROM carrinho WHERE sessao = ? AND empresa = ? AND pedido = 0 AND (mesa = '' OR mesa = '0' OR mesa IS NULL)");
        $stmt->execute([(string)$usuario, $empresa]);
    }
    $pdo->commit();
    echo 'Limpo com Sucesso';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[PDV limpar_venda] ' . $e->getMessage());
    http_response_code(500);
    echo 'Não foi possível limpar a comanda. Tente novamente.';
}
