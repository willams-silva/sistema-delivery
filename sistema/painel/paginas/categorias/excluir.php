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
$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id) exit('Categoria inválida.');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT id FROM categorias WHERE id=? AND empresa=? FOR UPDATE");
 $q->execute([$id,$empresa]);
 if (!$q->fetchColumn()) throw new RuntimeException('Categoria não localizada neste estabelecimento.');
 $q=$pdo->prepare("SELECT id FROM produtos WHERE categoria=? AND empresa=? LIMIT 1");
 $q->execute([$id,$empresa]);
 if ($q->fetchColumn()) throw new RuntimeException('Categoria possui produtos vinculados. Desative a categoria ou transfira os produtos antes de excluir.');
 $q=$pdo->prepare("DELETE FROM categorias WHERE id=? AND empresa=?");
 $q->execute([$id,$empresa]);
 if ($q->rowCount()!==1) throw new RuntimeException('Categoria não localizada.');
 $pdo->commit();
 // Preservar imagens para recuperação e evitar apagar arquivos compartilhados.
 echo 'Excluído com Sucesso';
} catch (PDOException $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Falha ao excluir categoria: '.$e->getMessage());
 echo 'Não foi possível excluir a categoria. Verifique os vínculos existentes.';
} catch (RuntimeException $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 echo $e->getMessage();
}
