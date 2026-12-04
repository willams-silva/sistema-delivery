<?php
@session_start();
$empresa=(int)($_SESSION['empresa'] ?? 0);
if ($empresa<=0 || (int)($_SESSION['id'] ?? 0)<=0) exit('Sessão inválida. Faça login novamente.');
require_once("../../../conexao.php");
$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$posicao=filter_var($_POST['posicao'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>32767]]);
if (!$id || $posicao===false) exit('Informe uma posição inteira entre 0 e 32767.');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT id FROM categorias WHERE id=? AND empresa=? FOR UPDATE");
 $q->execute([$id,$empresa]);
 if (!$q->fetchColumn()) {
  $pdo->rollBack();
  exit('Categoria não localizada neste estabelecimento.');
 }
 $q=$pdo->prepare("UPDATE categorias SET posicao=? WHERE id=? AND empresa=?");
 if (!$q->execute([$posicao,$id,$empresa])) throw new RuntimeException('Falha na atualização.');
 $pdo->commit();
 echo 'Editado com Sucesso';
} catch (Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Falha ao ordenar categoria: '.$e->getMessage());
 echo 'Não foi possível alterar a posição da categoria.';
}
