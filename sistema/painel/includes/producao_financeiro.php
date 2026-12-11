<?php
/**
 * Prévia conservadora, não autoriza movimentação.
 * Chamador deve manter transação e validar empresa/canal/permissão.
 */
function avaliarFinanceiroResolucaoProducao(PDO $pdo,int $empresa,int $venda): array
{
 if(!$pdo->inTransaction()||$empresa<=0||$venda<=0)throw new InvalidArgumentException('Consulta financeira inválida.');
 $q=$pdo->prepare("SELECT id,status,pago,valor FROM vendas WHERE empresa=? AND id=? FOR UPDATE");
 $q->execute([$empresa,$venda]);$pedido=$q->fetch(PDO::FETCH_ASSOC);
 if(!$pedido)throw new RuntimeException('Venda não localizada.');
 $q=$pdo->prepare("SELECT id,status,valor_venda,valor_recebido,valor_pendente FROM estornos_vendas WHERE empresa=? AND venda_id=? FOR UPDATE");
 $q->execute([$empresa,$venda]);$eventos=$q->fetchAll(PDO::FETCH_ASSOC);
 $q=$pdo->prepare("SELECT id,pago FROM receber WHERE empresa=? AND venda_id=? FOR UPDATE");
 $q->execute([$empresa,$venda]);$parcelas=$q->fetchAll(PDO::FETCH_ASSOC);
 $alertas=[];
 if($pedido['status']!=='Cancelado')$alertas[]='Venda não cancelada.';
 if($parcelas)$alertas[]='Existem parcelas vinculadas que exigem conferência.';
 $concluidos=array_values(array_filter($eventos,function($e){return $e['status']==='Concluido';}));
 if(count($eventos)!==1||count($concluidos)!==1)$alertas[]='Exige exatamente um estorno concluído, sem outros eventos.';
 $total=0;
 $centavos=static function($v){if(!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D',(string)$v))throw new RuntimeException('Valor financeiro inválido.');$p=explode('.',(string)$v);return (int)$p[0]*100+(int)str_pad($p[1]??'',2,'0');};
 if(count($concluidos)===1){
  $e=$concluidos[0];
  $q=$pdo->prepare("SELECT id,valor_devolvido FROM estornos_vendas_recebimentos WHERE empresa=? AND estorno_id=? FOR UPDATE");
  $q->execute([$empresa,$e['id']]);$itens=$q->fetchAll(PDO::FETCH_ASSOC);
  foreach($itens as $i){$n=$centavos($i['valor_devolvido']);if($n<=0)$alertas[]='Devolução sem valor positivo.';$total+=$n;}
  if(!$itens||$total!==$centavos($e['valor_recebido'])||$total<=0)$alertas[]='Devoluções não correspondem ao valor recebido.';
  if($centavos($e['valor_venda'])!==$centavos($pedido['valor'])||$centavos($e['valor_recebido'])+$centavos($e['valor_pendente'])!==$centavos($e['valor_venda']))$alertas[]='Valores da venda e do estorno divergentes.';
 }
 return ['alertas'=>array_values(array_unique($alertas)),'total_devolvido_centavos'=>$total,'consistencia_preliminar'=>!$alertas,'autorizado'=>false,'somente_simulacao'=>true];
}
