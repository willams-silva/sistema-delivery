<?php
header('Content-Type: application/json; charset=utf-8');
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit(json_encode(['erro'=>'Método não permitido'],JSON_UNESCAPED_UNICODE)); }
$empresa = (int) ($_SESSION['empresa'] ?? 0);
$operador = (int) ($_SESSION['id'] ?? 0);
if ($empresa < 1 || $operador < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit(json_encode(['erro'=>'Sessão inválida'],JSON_UNESCAPED_UNICODE)); }
$stmt = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim' LIMIT 1");
$stmt->execute([$operador]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit(json_encode(['erro'=>'Operador não autorizado'],JSON_UNESCAPED_UNICODE)); }
if ($user['nivel'] !== 'Administrador') {
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pdv' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit(json_encode(['erro'=>'Sem permissão para acessar o PDV'],JSON_UNESCAPED_UNICODE)); }
}



$usuario=$operador;
$produto = filter_input(INPUT_POST, 'produto', FILTER_VALIDATE_INT);
if (!$empresa || !$usuario) {
    http_response_code(401);
    echo json_encode(['erro' => 'Sessão expirada.']);
    exit;
}
if (!$produto || $produto < 1) {
    http_response_code(400);
    echo json_encode(['erro' => 'Produto inválido.']);
    exit;
}
$stmt = $pdo->prepare("SELECT p.id, p.nome, p.categoria, c.nome AS nome_categoria
    FROM produtos p JOIN categorias c ON c.id = p.categoria AND c.empresa = p.empresa
    WHERE p.id = ? AND p.empresa = ? AND p.ativo = 'Sim' AND c.ativo = 'Sim' LIMIT 1");
$stmt->execute([$produto, $empresa]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) {
    http_response_code(404);
    echo json_encode(['erro' => 'Produto indisponível.']);
    exit;
}
$nomeCategoria = mb_strtolower(trim((string)$p['nome_categoria']), 'UTF-8');
if (mb_strpos($nomeCategoria, 'tapioca') === false) {
    echo json_encode(['produto' => $p['id'], 'personalizavel' => false, 'itens' => []], JSON_UNESCAPED_UNICODE);
    exit;
}
$stmt = $pdo->prepare("SELECT id, nome, valor, tipo FROM adicionais_cat
    WHERE categoria = ? AND empresa = ? AND ativo = 'Sim' AND tipo IN ('adicional','proteina','opcional')
    ORDER BY tipo, nome");
$stmt->execute([(int)$p['categoria'], $empresa]);
$itens = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
    $itens[] = [
        'id' => (int)$item['id'],
        'nome' => (string)$item['nome'],
        'tipo' => (string)$item['tipo'],
        'valor' => $item['tipo'] === 'opcional' ? 0 : (float)$item['valor']
    ];
}
$regras = [];
$loja = $pdo->prepare("SELECT 1 FROM config WHERE empresa=? AND url_site='rainhadastapiocas' LIMIT 1");
$loja->execute([$empresa]);
if ($loja->fetchColumn()) {
    $stRegras = $pdo->prepare("SELECT tipo, quantidade_minima, quantidade_maxima FROM categorias_grupos_regras WHERE empresa=? AND categoria=?");
    $stRegras->execute([$empresa, (int)$p['categoria']]);
    foreach ($stRegras->fetchAll(PDO::FETCH_ASSOC) as $regra) {
        $regras[$regra['tipo']] = ['min'=>(int)$regra['quantidade_minima'],'max'=>$regra['quantidade_maxima']===null?null:(int)$regra['quantidade_maxima']];
    }
}
echo json_encode(['regras'=>$regras,'produto' => (int)$p['id'], 'personalizavel' => true, 'itens' => $itens], JSON_UNESCAPED_UNICODE);
