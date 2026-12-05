<?php
@session_start();
header('Content-Type: application/json; charset=utf-8');
function resposta($dados,$status=200){http_response_code($status);echo json_encode($dados);exit;}
$empresa=(int)($_SESSION['empresa']??0);
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$empresa || !(int)($_SESSION['id']??0) || !$id) resposta(['erro'=>'Sessão ou categoria inválida.'],403);
require_once("../../../conexao.php");
require_once("../../buscar_config.php");
$tipos=['adicional','opcional','proteina'];
try {
 $q=$pdo->prepare("SELECT nome,grupos_adicionais FROM categorias WHERE empresa=? AND id=?");
 $q->execute([$empresa,$id]);$cat=$q->fetch(PDO::FETCH_ASSOC);
 if(!$cat || !(($cat['grupos_adicionais']??null)==='Sim' || (($cat['grupos_adicionais']??null)===null && ($url_site??'')==='rainhadastapiocas' && strtolower(trim($cat['nome']))==='tapiocas salgadas'))) resposta(['erro'=>'Grupos não habilitados.'],403);
 if(($_POST['acao']??'')==='salvar'){
  if(!isset($_SESSION['bc_grupos_csrf']) || !hash_equals($_SESSION['bc_grupos_csrf'],(string)($_POST['token']??''))) resposta(['erro'=>'Token inválido. Reabra a tela.'],403);
  $dados=[];
  foreach($tipos as $tipo){
   $min=filter_var($_POST[$tipo.'_min']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>65535]]);
   $raw=$_POST[$tipo.'_max']??null;
   $max=$raw===''?null:filter_var($raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>65535]]);
   if($min===false || $max===false || ($max!==null && $max<$min)) resposta(['erro'=>'Confira os limites de '.$tipo.'.'],422);
   $dados[]=[$empresa,$id,$tipo,$min,$max];
  }
  $pdo->beginTransaction();
  $q=$pdo->prepare("INSERT INTO categorias_grupos_regras (empresa,categoria,tipo,quantidade_minima,quantidade_maxima) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE quantidade_minima=VALUES(quantidade_minima),quantidade_maxima=VALUES(quantidade_maxima)");
  foreach($dados as $d) $q->execute($d);
  $pdo->commit();
 }
 if(empty($_SESSION['bc_grupos_csrf'])) $_SESSION['bc_grupos_csrf']=bin2hex(random_bytes(32));
 $q=$pdo->prepare("SELECT tipo,quantidade_minima,quantidade_maxima FROM categorias_grupos_regras WHERE empresa=? AND categoria=?");
 $q->execute([$empresa,$id]);$regras=[];
 foreach($tipos as $tipo) $regras[$tipo]=['quantidade_minima'=>0,'quantidade_maxima'=>null];
 foreach($q->fetchAll(PDO::FETCH_ASSOC) as $r) $regras[$r['tipo']]=$r;
 resposta(['regras'=>$regras,'token'=>$_SESSION['bc_grupos_csrf']]);
} catch(Throwable $e){if($pdo->inTransaction()) $pdo->rollBack();resposta(['erro'=>'Não foi possível acessar as regras. Confira a migration.'],500);}
