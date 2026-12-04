<?php
@session_start();
$id_empresa=(int)($_SESSION['empresa'] ?? 0);
if ($id_empresa<=0 || (int)($_SESSION['id'] ?? 0)<=0) exit('Sessão inválida. Faça login novamente.');
require_once("../../../conexao.php");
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
