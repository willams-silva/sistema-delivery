<?php
@session_start();
$empresa=(int)($_SESSION['empresa'] ?? 0);
if ($empresa<=0 || (int)($_SESSION['id'] ?? 0)<=0) exit('Sessão inválida. Faça login novamente.');
require_once("../../../conexao.php");
$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$acao=$_POST['acao'] ?? '';
if (!$id || !in_array($acao,['Sim','Não'],true)) exit('Categoria ou status inválido.');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT id FROM categorias WHERE id=? AND empresa=? FOR UPDATE");
 $q->execute([$id,$empresa]);
 if (!$q->fetchColumn()) {
  $pdo->rollBack();
  exit('Categoria não localizada neste estabelecimento.');
 }
 $q=$pdo->prepare("UPDATE categorias SET ativo=? WHERE id=? AND empresa=?");
 if (!$q->execute([$acao,$id,$empresa])) throw new RuntimeException('Falha na atualização.');
 $pdo->commit();
 echo 'Alterado com Sucesso';
} catch (Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Falha ao alterar status de categoria: '.$e->getMessage());
 echo 'Não foi possível alterar o status da categoria.';
}
