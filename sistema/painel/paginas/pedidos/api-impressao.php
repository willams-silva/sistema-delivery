<?php
// API para agente Windows: HTTPS + token por empresa; sem sessao do navegador.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off') { http_response_code(403); echo json_encode(['erro'=>'HTTPS obrigatorio']); exit; }
require_once __DIR__ . '/../../../conexao.php';
$empresa=filter_var($_POST['empresa']??null,FILTER_VALIDATE_INT);
$token=$_POST['token']??'';
if (!$empresa || !is_string($token) || strlen($token)<32 || strlen($token)>256) { http_response_code(401); exit(json_encode(['erro'=>'Credenciais invalidas'])); }
$st=$pdo->prepare("SELECT token_hash FROM automacao_impressoras WHERE empresa=?");
$st->execute([$empresa]);
$hash=$st->fetchColumn();
if (!$hash || !hash_equals($hash,hash('sha256',$token))) { http_response_code(401); exit(json_encode(['erro'=>'Nao autorizado'])); }
$acao=$_POST['acao']??'proximo';
try {
 if ($acao==='confirmar' || $acao==='falhou') {
  $id=filter_var($_POST['venda_id']??null,FILTER_VALIDATE_INT);
  $reserva=$_POST['reserva']??'';
  if (!$id || !preg_match('/^[a-f0-9]{64}$/D',$reserva)) { http_response_code(422); exit(json_encode(['erro'=>'Reserva invalida'])); }
  $pdo->beginTransaction();
  $estado=$acao==='confirmar'?'impresso':'pendente';
  $q=$pdo->prepare("UPDATE automacao_impressao_jobs SET estado=?, impresso_em=IF(?='impresso',NOW(),NULL),reserva_token=NULL,reservado_ate=NULL WHERE empresa=? AND venda_id=? AND estado='reservado' AND reserva_token=?");
  $q->execute([$estado,$estado,$empresa,$id,$reserva]);
  $ok=$q->rowCount()===1;
  if ($ok && $acao==='confirmar') {
   $q=$pdo->prepare("UPDATE vendas SET impressao='Sim' WHERE empresa=? AND id=?");
   $q->execute([$empresa,$id]);
   $q=$pdo->prepare("UPDATE automacao_pedidos_estado SET imprimir_pendente=0,impresso_em=COALESCE(impresso_em,NOW()) WHERE empresa=? AND venda_id=?");
   $q->execute([$empresa,$id]);
  }
  $pdo->commit();
  echo json_encode(['ok'=>$ok]); exit;
 }
 if ($acao!=='proximo') { http_response_code(422); exit(json_encode(['erro'=>'Acao invalida'])); }
 // Adiciona apenas pedidos com aceite automatico e impressao habilitada.
 $q=$pdo->prepare("INSERT IGNORE INTO automacao_impressao_jobs (empresa,venda_id) SELECT e.empresa,e.venda_id FROM automacao_pedidos_estado e JOIN automacao_pedidos_config c ON c.empresa=e.empresa WHERE e.empresa=? AND e.imprimir_pendente=1 AND c.imprimir_ao_aceitar=1");
 $q->execute([$empresa]);
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT j.venda_id FROM automacao_impressao_jobs j JOIN vendas v ON v.id=j.venda_id AND v.empresa=j.empresa WHERE j.empresa=? AND (j.estado='pendente' OR (j.estado='reservado' AND j.reservado_ate<NOW())) AND v.status NOT IN ('Cancelado') AND COALESCE(v.impressao,'Não')<>'Sim' AND (v.pago='Sim' OR (v.tipo_pgto IS NOT NULL AND TRIM(v.tipo_pgto)<>'' AND LOWER(v.tipo_pgto) NOT LIKE '%pix%')) ORDER BY j.venda_id ASC LIMIT 1 FOR UPDATE");
 $q->execute([$empresa]);
 $id=$q->fetchColumn();
 if (!$id) { $pdo->commit(); echo json_encode(['ok'=>true,'pedido'=>null]); exit; }
 $reserva=bin2hex(random_bytes(32));
 $q=$pdo->prepare("UPDATE automacao_impressao_jobs SET estado='reservado',reserva_token=?,reservado_ate=DATE_ADD(NOW(), INTERVAL 3 MINUTE),tentativas=tentativas+1 WHERE empresa=? AND venda_id=?");
 $q->execute([$reserva,$empresa,$id]);
 $q=$pdo->prepare("SELECT id,pedido,nome_cliente,valor,data,hora,entrega,obs FROM vendas WHERE empresa=? AND id=?");
 $q->execute([$empresa,$id]);
 $v=$q->fetch(PDO::FETCH_ASSOC);
 $q=$pdo->prepare("SELECT id,nome_produto,quantidade,total_item,obs,sabores FROM carrinho WHERE pedido=? AND empresa=?");
 $q->execute([$id,$empresa]);
 $itens=$q->fetchAll(PDO::FETCH_ASSOC);
 $extras=$pdo->prepare("SELECT t.id_item,t.id_sabor,t.quantidade,t.valor_item,t.categoria FROM temp t WHERE t.empresa=? AND t.carrinho=? AND t.tabela='adicionais' ORDER BY t.id_sabor,t.id");
 $cat=$pdo->prepare("SELECT nome,tipo FROM adicionais_cat WHERE empresa=? AND id=? LIMIT 1");
 $geral=$pdo->prepare("SELECT nome FROM adicionais WHERE empresa=? AND id=? LIMIT 1");
 $sabor=$pdo->prepare("SELECT nome FROM produtos WHERE empresa=? AND id=? LIMIT 1");
 foreach ($itens as &$item) {
  $extras->execute([$empresa,$item['id']]);
  $item['adicionais']=[];
  foreach ($extras->fetchAll(PDO::FETCH_ASSOC) as $extra) {
   $catalogo=($extra['categoria']==='Sim' || (int)$item['sabores']>0)?$cat:$geral;
   $catalogo->execute([$empresa,$extra['id_item']]);
   $dados=$catalogo->fetch(PDO::FETCH_ASSOC) ?: [];
   $nomeSabor=null;
   if ((int)$extra['id_sabor']>0) {
    $sabor->execute([$empresa,$extra['id_sabor']]);
    $nomeSabor=$sabor->fetchColumn() ?: '#'.$extra['id_sabor'];
   }
   $item['adicionais'][]=['nome'=>$dados['nome']??('Adicional #'.$extra['id_item']),'tipo'=>$dados['tipo']??'adicional','sabor'=>$nomeSabor,'quantidade'=>$extra['quantidade'],'valor_item'=>$extra['valor_item']];
  }
 }
 unset($item);
 $pdo->commit();
 echo json_encode(['ok'=>true,'pedido'=>['venda'=>$v,'itens'=>$itens,'reserva'=>$reserva]],JSON_UNESCAPED_UNICODE);
} catch(Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('API impressao: '.$e->getMessage());
 http_response_code(500); echo json_encode(['erro'=>'Falha temporaria']);
}
