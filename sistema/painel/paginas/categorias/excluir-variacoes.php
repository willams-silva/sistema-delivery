<?php
@session_start();
$empresa=(int)($_SESSION['empresa'] ?? 0);
if ($empresa<=0 || (int)($_SESSION['id'] ?? 0)<=0) exit('Sessão inválida.');
require_once("../../../conexao.php");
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
