<?php
@session_start();
$empresa=(int)($_SESSION['empresa'] ?? 0);
if ($empresa<=0 || (int)($_SESSION['id'] ?? 0)<=0) exit('Sessão inválida. Faça login novamente.');
require_once("../../../conexao.php");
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
