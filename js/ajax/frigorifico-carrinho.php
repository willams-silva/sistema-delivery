<?php
// Dedicated endpoint for the meat catalog. No stock movement before checkout.
session_start();
header('Content-Type: application/json; charset=utf-8');
function bc_meat_reply($code,$message){http_response_code($code);echo json_encode(['message'=>$message],JSON_UNESCAPED_UNICODE);exit;}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') bc_meat_reply(405,'Método inválido.');
if (($_SESSION['url_site'] ?? '') !== 'atacadaodascarnes') bc_meat_reply(403,'Loja inválida.');
require_once '../../sistema/conexao.php';
$company=(int)($_SESSION['empresa'] ?? 0);
// O carrinho de teste usa a sessão PHP e o token CSRF próprios, não a sessão do checkout legado.
if (!$company || !empty($_SESSION['id_edicao']) || !empty($_SESSION['nome_mesa']) || !empty($_SESSION['pedido_balcao'])) bc_meat_reply(403,'Sessão de delivery inválida.');
$stmt=$pdo->prepare("SELECT empresa FROM config WHERE url_site=? AND empresa=? LIMIT 1");
$stmt->execute(['atacadaodascarnes',$company]);
if (!$stmt->fetchColumn()) bc_meat_reply(403,'Empresa inválida.');
// Store test selections separately from the legacy checkout until weight confirmation is integrated.
if (!hash_equals((string)($_SESSION['bc_meat_csrf'] ?? ''), (string)($_POST['csrf'] ?? '')) || empty($_SESSION['bc_meat_csrf'])) bc_meat_reply(403,'Atualize a página.');
$cart=&$_SESSION['bc_meat_test_cart'][$company];if(!is_array($cart))$cart=[];
$action=(string)($_POST['acao'] ?? 'adicionar');
if($action==='remover'){
  $key=(string)($_POST['item'] ?? '');
  if(!ctype_digit($key)||!isset($cart[(int)$key]))bc_meat_reply(404,'Item não encontrado.');
  unset($cart[(int)$key]);
  bc_meat_reply(200,'Item removido.');
}
$editKey=null;
if($action==='editar'){
  $key=(string)($_POST['item'] ?? '');
  if(!ctype_digit($key)||!isset($cart[(int)$key]))bc_meat_reply(404,'Item não encontrado.');
  $editKey=(int)$key;
}
if($action!=='adicionar' && $action!=='editar')bc_meat_reply(422,'Ação inválida.');
$id=$editKey===null?filter_var($_POST['produto'] ?? '', FILTER_VALIDATE_INT):(int)$cart[$editKey]['produto'];
$q=(string)($_POST['quantidade'] ?? '');
if (!$id || !preg_match('/^\d{1,3}(\.\d{1,3})?$/D',$q)) bc_meat_reply(422,'Quantidade inválida.');
$stmt=$pdo->prepare("SELECT p.*,u.nome AS unit_name,u.unidade AS unit_code FROM produtos p JOIN unidade_medida u ON u.id=p.unidade AND u.empresa=p.empresa WHERE p.id=? AND p.empresa=? AND p.ativo='Sim' AND (p.delivery IS NULL OR p.delivery<>'Não')");
$stmt->execute([$id,$company]);$p=$stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) bc_meat_reply(404,'Produto indisponível.');
$units=array_map(function($v){return mb_strtolower(trim((string)$v),'UTF-8');},[$p['unit_code'],$p['unit_name']]);
$kg=(bool)array_intersect($units,['kg','quilo','quilos','quilograma','quilogramas']);
$un=(bool)array_intersect($units,['un','und','unidade','unidades','un.']);
if ($kg===$un) bc_meat_reply(422,'Unidade inválida.');
$grams=(int)round((float)$q*1000);
$min=$kg?500:1000;$step=$min;
if($kg){$st=$pdo->prepare("SELECT peso_minimo,incremento FROM frigorifico_produtos_config WHERE empresa=? AND produto=? AND ativo=1");$st->execute([$company,$id]);if($cfg=$st->fetch(PDO::FETCH_ASSOC)){$min=max(1,(int)round($cfg['peso_minimo']*1000));$step=max(1,(int)round($cfg['incremento']*1000));}}
$packs=$kg?filter_var($editKey===null?($_POST['porcoes']??1):($cart[$editKey]['porcoes']??1),FILTER_VALIDATE_INT):1;
if(!$packs || $packs<1 || $packs>999 || $grams>999000 || $grams<$min*$packs || ($grams-$min*$packs)%($step*$packs)!==0) bc_meat_reply(422,'Quantidade fora do incremento permitido.');
$cut=$editKey===null?(string)($_POST['corte'] ?? 'Corte original'):($cart[$editKey]['corte'] ?: 'Corte original');$prep=$editKey===null?(string)($_POST['preparo'] ?? 'Sem alteração'):($cart[$editKey]['preparo'] ?: 'Sem alteração');
$allowed=['corte'=>['Corte original'],'preparo'=>['Sem alteração']];
if($kg){$st=$pdo->prepare("SELECT tipo,nome FROM frigorifico_produtos_opcoes WHERE empresa=? AND produto=? AND ativo=1");$st->execute([$company,$id]);foreach($st->fetchAll(PDO::FETCH_ASSOC) as $o)$allowed[$o['tipo']][]=$o['nome'];}
if (!in_array($cut,$allowed['corte'],true) || !in_array($prep,$allowed['preparo'],true)) bc_meat_reply(422,'Preferência inválida. Remova e adicione novamente o item se necessário.');
$obs=$editKey===null?trim((string)($_POST['obs'] ?? '')):(string)$cart[$editKey]['obs'];if(mb_strlen($obs)>255) bc_meat_reply(422,'Observação muito longa.');
$already=0;foreach($cart as $k=>$item){if($k!==$editKey && (int)$item['produto']===$id)$already+=$item['mil'];}
if($p['tem_estoque']==='Sim' && $already+$grams>(int)round((float)$p['estoque']*1000))bc_meat_reply(422,'Estoque insuficiente.');
$price=(float)$p['valor_venda'];if($p['promocao']==='Sim' && (float)$p['val_promocional']>0 && (float)$p['val_promocional']<$price)$price=(float)$p['val_promocional'];
if($price<=0)bc_meat_reply(422,'Preço inválido.');
$newItem=['produto'=>$id,'nome'=>$p['nome'],'mil'=>$grams,'porcoes'=>$packs,'min'=>$min*$packs/1000,'step'=>$step*$packs/1000,'unidade'=>$kg?'KG':'UN','centavos'=>(int)round(round($price*100)*$grams/1000),'corte'=>$kg?$cut:'','preparo'=>$kg?$prep:'','obs'=>$obs];
if($editKey!==null){$cart[$editKey]=$newItem;bc_meat_reply(200,'Quantidade atualizada.');}
$cart[]=$newItem;
bc_meat_reply(200,'Item incluído no carrinho de teste.');
