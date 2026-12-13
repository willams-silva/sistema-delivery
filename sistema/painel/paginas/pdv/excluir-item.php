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
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($empresa <= 0 || $usuario <= 0) {
    http_response_code(403);
    exit('Sessão expirada');
}
if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Item inválido');
}

try {
    $pdo->beginTransaction();
    // Excluir somente itens da comanda atual do operador.
    $stmt = $pdo->prepare("SELECT id FROM carrinho WHERE id = ? AND sessao = ? AND empresa = ? AND pedido = 0 AND (mesa = ? OR (? = '' AND (mesa = '0' OR mesa IS NULL))) FOR UPDATE");
    $stmt->execute([$id, (string)$usuario, $empresa, $mesa, $mesa]);
    if (!$stmt->fetchColumn()) {
        $pdo->rollBack();
        http_response_code(404);
        exit('Item não encontrado nesta comanda');
    }

    // Evitar adicionais órfãos depois de remover o produto.
    $stmt = $pdo->prepare("DELETE FROM temp WHERE carrinho = ? AND empresa = ? AND tabela = 'adicionais'");
    $stmt->execute([$id, $empresa]);

    $stmt = $pdo->prepare("DELETE FROM carrinho WHERE id = ? AND sessao = ? AND empresa = ? AND pedido = 0 AND (mesa = ? OR (? = '' AND (mesa = '0' OR mesa IS NULL)))");
    $stmt->execute([$id, (string)$usuario, $empresa, $mesa, $mesa]);
    if ($stmt->rowCount() !== 1) {
        throw new RuntimeException('Falha ao remover item da comanda');
    }
    $pdo->commit();
    echo 'Excluído com Sucesso';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[PDV excluir-item] ' . $e->getMessage());
    http_response_code(500);
    echo 'Não foi possível remover o item.';
}
