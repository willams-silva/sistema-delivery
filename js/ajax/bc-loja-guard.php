<?php
// Reject stale storefront requests before touching legacy shared-session data.
$bc_loja_request = $_SERVER['HTTP_X_BC_LOJA'] ?? '';
if ($bc_loja_request !== '') {
    $bc_loja_session = (string)($_SESSION['url_site'] ?? '');
    $bc_empresa_session = (int)($_SESSION['empresa'] ?? 0);
    if (!is_string($bc_loja_request) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $bc_loja_request) || $bc_loja_request !== $bc_loja_session || !$bc_empresa_session) {
        http_response_code(409);
        exit('A loja ativa mudou. Atualize esta página antes de continuar.');
    }
    $bc_guard_stmt = $pdo->prepare('SELECT 1 FROM config WHERE url_site=? AND empresa=? LIMIT 1');
    $bc_guard_stmt->execute([$bc_loja_request,$bc_empresa_session]);
    if (!$bc_guard_stmt->fetchColumn()) {
        http_response_code(403);
        exit('Loja inválida.');
    }
}
