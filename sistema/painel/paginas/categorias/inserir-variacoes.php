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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'categorias' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}

$id_empresa = $empresa;

require_once("../../buscar_config.php");
$produto=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$editar=$_POST['id_var_editar'] ?? '';
$nome=trim((string)($_POST['nome'] ?? ''));
$sigla=str_replace(' ','',trim((string)($_POST['sigla'] ?? '')));
$descricao=trim((string)($_POST['descricao'] ?? ''));
$sabores=filter_var($_POST['sabores'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>32767]]);
if (!$produto || $nome==='' || mb_strlen($nome)>35 || mb_strlen($sigla)>5 || mb_strlen($descricao)>50 || $sabores===false) exit('Confira os campos da variação. Informe uma quantidade inteira de sabores válida.');
if ($editar!=='' && !filter_var($editar,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]])) exit('Variação inválida.');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT id FROM categorias WHERE id=? AND empresa=? FOR UPDATE");
 $q->execute([$produto,$id_empresa]);
 if (!$q->fetchColumn()) throw new RuntimeException('Categoria não localizada neste estabelecimento.');
 if ($editar==='') {
  $q=$pdo->prepare("INSERT INTO variacoes_cat SET nome=?,categoria=?,sigla=?,descricao=?,sabores=?,empresa=?");
  $params=[$nome,$produto,$sigla,$descricao,$sabores,$id_empresa];
 } else {
  $q=$pdo->prepare("SELECT id FROM variacoes_cat WHERE id=? AND categoria=? AND empresa=? FOR UPDATE");
  $q->execute([(int)$editar,$produto,$id_empresa]);
  if (!$q->fetchColumn()) throw new RuntimeException('Variação não localizada nesta categoria.');
  $q=$pdo->prepare("UPDATE variacoes_cat SET nome=?,sigla=?,descricao=?,sabores=? WHERE id=? AND categoria=? AND empresa=?");
  $params=[$nome,$sigla,$descricao,$sabores,(int)$editar,$produto,$id_empresa];
 }
 if (!$q->execute($params)) throw new RuntimeException('Não foi possível salvar a variação.');
 $pdo->commit();
 echo 'Salvo com Sucesso';
} catch (PDOException $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Falha ao salvar variacao: '.$e->getMessage());
 echo 'Não foi possível salvar a variação.';
} catch (RuntimeException $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 echo $e->getMessage();
}
