<?php
/**
 * Motor de consumo. Invocar apenas no servidor, dentro da transação da venda.
 * $itens: [['origem'=>'produto|adicional|adicional_cat','referencia'=>ID,'quantidade'=>'2.000000']].
 * A quantidade deve incluir multiplicadores de porção e adicionais.
 * Usar identificador estável da venda, não o status. Não chamar em pedidos cancelados.
 * Não confirma nem desfaz a transação: o chamador deve fazer rollback em qualquer exceção.
 */
function registrarConsumoProducao(PDO $pdo,int $empresa,string $origemVenda,string $referenciaVenda,array $itens): bool
{
 if(!$pdo->inTransaction())throw new LogicException('Consumo exige transação ativa.');
 if($empresa<=0||!in_array($origemVenda,['delivery','pdv','venda_direta','mesa'],true)||!preg_match('/^[A-Za-z0-9:_-]{1,100}$/D',$referenciaVenda)||!$itens)throw new InvalidArgumentException('Evento de consumo inválido.');
 $consultas=['produto'=>'produtos','adicional'=>'adicionais','adicional_cat'=>'adicionais_cat'];
 foreach($itens as $item){
  $origem=$item['origem']??'';$ref=filter_var($item['referencia']??null,FILTER_VALIDATE_INT);$n=(string)($item['quantidade']??'');
  if(!isset($consultas[$origem])||!$ref||$ref<1||!preg_match('/^\d{1,9}(\.\d{1,6})?$/D',$n)||(float)$n<=0)throw new InvalidArgumentException('Item de consumo inválido.');
  $q=$pdo->prepare('SELECT id FROM '.$consultas[$origem].' WHERE empresa=? AND id=?');$q->execute([$empresa,$ref]);if(!$q->fetchColumn())throw new RuntimeException('Item não pertence ao estabelecimento.');
  $f=$pdo->prepare('SELECT COUNT(*) FROM producao_fichas_materias WHERE empresa=? AND origem=? AND referencia=?');
  $f->execute([$empresa,$origem,$ref]);
  if(!(int)$f->fetchColumn())throw new RuntimeException('Item sem ficha técnica: '.$origem.' #'.$ref);
 }
 try{
  $q=$pdo->prepare('INSERT INTO producao_consumos_eventos (empresa,origem_venda,referencia_venda) VALUES (?,?,?)');
  $q->execute([$empresa,$origemVenda,$referenciaVenda]);
 }catch(PDOException $e){if((int)($e->errorInfo[1]??0)===1062)return false;throw $e;}
 // Agregação decimal no banco, sem arredondamento intermediário em PHP.
 $partes=[];$args=[];
 foreach($itens as $item){
  $partes[]='SELECT materia_prima,quantidade_base*CAST(? AS DECIMAL(18,6)) quantidade FROM producao_fichas_materias WHERE empresa=? AND origem=? AND referencia=?';
  array_push($args,(string)$item['quantidade'],$empresa,$item['origem'],(int)$item['referencia']);
 }
 $q=$pdo->prepare('SELECT materia_prima,ROUND(SUM(quantidade),6) quantidade FROM ('.implode(' UNION ALL ',$partes).') receitas GROUP BY materia_prima ORDER BY materia_prima');
 $q->execute($args);$consumos=$q->fetchAll(PDO::FETCH_ASSOC);
 if(!$consumos)throw new RuntimeException('Nenhum consumo calculado.');
 $lock=$pdo->prepare('SELECT estoque_base,custo_compra,quantidade_base_por_compra,ativo FROM producao_materias_primas WHERE empresa=? AND id=? FOR UPDATE');
 $calc=$pdo->prepare('SELECT ROUND(CAST(? AS DECIMAL(18,6))/CAST(? AS DECIMAL(18,6)),12) unitario,ROUND(CAST(? AS DECIMAL(18,6))*CAST(? AS DECIMAL(18,6))/CAST(? AS DECIMAL(18,6)),6) total,CAST(? AS DECIMAL(18,6))-CAST(? AS DECIMAL(18,6)) saldo');
 $upd=$pdo->prepare('UPDATE producao_materias_primas SET estoque_base=? WHERE empresa=? AND id=?');
 $ins=$pdo->prepare('INSERT INTO producao_consumos (empresa,origem_venda,referencia_venda,materia_prima,quantidade_base,custo_unitario_base,custo_total,estoque_anterior,estoque_posterior) VALUES (?,?,?,?,?,?,?,?,?)');
 foreach($consumos as $c){
  $id=(int)$c['materia_prima'];$n=$c['quantidade'];
  $lock->execute([$empresa,$id]);$m=$lock->fetch(PDO::FETCH_ASSOC);
  if(!$m||$m['ativo']!=='Sim'||(float)$n<=0||(float)$n>=1e12||(float)$m['quantidade_base_por_compra']<=0||(float)$m['custo_compra']<0)throw new RuntimeException('Ficha técnica ou custo inválido.');
  $calc->execute([$m['custo_compra'],$m['quantidade_base_por_compra'],$n,$m['custo_compra'],$m['quantidade_base_por_compra'],$m['estoque_base'],$n]);$d=$calc->fetch(PDO::FETCH_ASSOC);
  // Bloqueia saldo insuficiente; política deve ser validada antes de ativar nos canais.
  if((float)$d['saldo']<0)throw new RuntimeException('Estoque de insumo insuficiente: #'.$id);
  $upd->execute([$d['saldo'],$empresa,$id]);
  $ins->execute([$empresa,$origemVenda,$referenciaVenda,$id,$n,$d['unitario'],$d['total'],$m['estoque_base'],$d['saldo']]);
 }
 return true;
}
