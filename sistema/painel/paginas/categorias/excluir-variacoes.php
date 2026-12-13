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

$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id) exit('Variação inválida.');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT v.categoria FROM variacoes_cat v JOIN categorias c ON c.id=v.categoria AND c.empresa=v.empresa WHERE v.id=? AND v.empresa=? FOR UPDATE");
 $q->execute([$id,$empresa]);
 $categoria=$q->fetchColumn();
 if ($categoria===false) throw new RuntimeException('Variação não localizada neste estabelecimento.');
 // Bloqueio conservador enquanto os vínculos individuais não forem auditados.
 $q=$pdo->prepare("SELECT id FROM produtos WHERE empresa=? AND categoria=? LIMIT 1");
 $q->execute([$empresa,$categoria]);
 if ($q->fetchColumn()) throw new RuntimeException('A categoria possui produtos vinculados. A exclusão da variação está bloqueada para preservar suas configurações.');
 $q=$pdo->prepare("DELETE FROM variacoes_cat WHERE id=? AND empresa=? AND categoria=?");
 $q->execute([$id,$empresa,$categoria]);
 if ($q->rowCount()!==1) throw new RuntimeException('Variação não localizada.');
 $pdo->commit();
 echo 'Excluído com Sucesso';
} catch (PDOException $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Falha ao excluir variacao: '.$e->getMessage());
 echo 'Não foi possível excluir a variação.';
} catch (RuntimeException $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 echo $e->getMessage();
}
