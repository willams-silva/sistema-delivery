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
    $auth = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'categorias' LIMIT 1");
    $auth->execute([$operador, $empresa]);
    if (!$auth->fetchColumn()) { http_response_code(403); exit('Sem permissão'); }
}

$id_empresa=$empresa;
require_once("../../buscar_config.php");
if ($id_empresa <= 0 || (int)($_SESSION['id'] ?? 0) <= 0) { echo 'Sem Sessão da Empresa, refaça o Login!'; exit(); }
$nome = trim((string)($_POST['nome'] ?? ''));
$categoria = filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$editar_raw = $_POST['id_adc_editar'] ?? '';
if ($editar_raw !== '' && $editar_raw !== '0' && !filter_var($editar_raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])) exit('Item inválido.');
$id_editar = (int)$editar_raw;
$valor = str_replace(',', '.', trim((string)($_POST['valor'] ?? '0')));
$tipo = (string)($_POST['tipo'] ?? 'adicional');
if ($nome === '' || $categoria <= 0 || mb_strlen($nome)>50 || !preg_match('/^\d{1,9}(\.\d{1,2})?$/D', $valor)) { echo 'Confira nome, categoria e valor.'; exit(); }
$stmt = $pdo->prepare("SELECT nome,grupos_adicionais FROM categorias WHERE id = ? AND empresa = ? LIMIT 1");
$stmt->execute([$categoria, $id_empresa]);
$cat = $stmt->fetch(PDO::FETCH_ASSOC);
$nome_categoria = strtolower(trim((string)($cat['nome'] ?? '')));
if ($nome_categoria === '') { echo 'Categoria inválida.'; exit(); }
$permite_grupos = ($cat['grupos_adicionais'] ?? null) === null ? (($url_site ?? '') === 'rainhadastapiocas' && $nome_categoria === 'tapiocas salgadas') : $cat['grupos_adicionais'] === 'Sim';
if (!$permite_grupos && $tipo !== 'adicional') exit('Grupos de adicionais não habilitados nesta categoria.');
if (!in_array($tipo, ['adicional', 'opcional', 'proteina'], true)) { echo 'Tipo inválido.'; exit(); }
if ($tipo === 'opcional') $valor = '0';
// Na Rainha, TAPIOCAS SALGADAS pode ter o mesmo ingrediente em grupos distintos.
// Em todas as outras categorias, manter a regra anterior de nome único.
if ($permite_grupos) {
    $stmt = $pdo->prepare("SELECT id FROM adicionais_cat WHERE nome = ? AND categoria = ? AND empresa = ? AND tipo = ? AND id <> ? LIMIT 1");
    $stmt->execute([$nome, $categoria, $id_empresa, $tipo, $id_editar]);
} else {
    $stmt = $pdo->prepare("SELECT id FROM adicionais_cat WHERE nome = ? AND categoria = ? AND empresa = ? AND id <> ? LIMIT 1");
    $stmt->execute([$nome, $categoria, $id_empresa, $id_editar]);
}
if ($stmt->fetchColumn()) { echo 'Item já cadastrado nesta categoria.'; exit(); }
if ($id_editar > 0) {
    $check=$pdo->prepare("SELECT id FROM adicionais_cat WHERE id=? AND categoria=? AND empresa=?");
    $check->execute([$id_editar,$categoria,$id_empresa]);
    if (!$check->fetchColumn()) exit('Item não localizado nesta categoria.');
    $stmt = $pdo->prepare("UPDATE adicionais_cat SET nome = ?, valor = ?, tipo = ? WHERE id = ? AND categoria = ? AND empresa = ?");
    if (!$stmt->execute([$nome, $valor, $tipo, $id_editar, $categoria, $id_empresa])) exit('Não foi possível salvar o item.');
} else {
    $stmt = $pdo->prepare("INSERT INTO adicionais_cat (nome, valor, tipo, categoria, ativo, empresa) VALUES (?, ?, ?, ?, 'Sim', ?)");
    if (!$stmt->execute([$nome, $valor, $tipo, $categoria, $id_empresa])) exit('Não foi possível salvar o item.');
}
echo 'Salvo com Sucesso';
