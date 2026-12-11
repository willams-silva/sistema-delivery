<?php
/**
 * Prévia somente leitura. Não autoriza devolução física de insumos.
 * O estorno definitivo exige evento único e confirmação operacional.
 */
function simularEstornoProducao(PDO $pdo,int $empresa,string $origemVenda,string $referenciaVenda): array
{
 if($empresa<=0 || !in_array($origemVenda,['delivery','pdv'],true) ||
    !preg_match('/^[0-9]{1,18}$/D',$referenciaVenda))throw new InvalidArgumentException('Venda inválida.');
 $loja=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
 $loja->execute([$empresa]);
 if(!$loja->fetchColumn())throw new RuntimeException('Estorno indisponível para esta empresa.');
 $q=$pdo->prepare("SELECT materia_prima,SUM(quantidade_base) AS quantidade_base,SUM(custo_total) AS custo_historico FROM producao_consumos WHERE empresa=? AND origem_venda=? AND referencia_venda=? GROUP BY materia_prima ORDER BY materia_prima");
 $q->execute([$empresa,$origemVenda,$referenciaVenda]);
 $itens=$q->fetchAll(PDO::FETCH_ASSOC);
 return ['insumos'=>$itens,'possui_consumo_registrado'=>!empty($itens),'somente_simulacao'=>true,'estorno_autorizado'=>false];
}

/**
 * Resolução integral, exclusivamente por chamada administrativa autorizada.
 * O chamador deve verificar permissão, cancelamento e retorno físico dos insumos,
 * controlar a transação e efetuar rollback em qualquer exceção.
 * Desativado por padrão; não conectado ao fluxo de cancelamento.
 */
function resolverConsumoProducao(PDO $pdo,int $empresa,string $origemVenda,string $referenciaVenda,string $tipo,string $motivo,int $usuario,bool $ativado=false,bool $retornoFisicoConfirmado=false): bool
{
 if(!$ativado)return false;
 if(!$pdo->inTransaction())throw new LogicException('Resolução exige transação ativa.');
 $motivo=trim($motivo);
 if(!in_array($tipo,['estorno','perda'],true)||$usuario<=0||$motivo===''||strlen($motivo)>255)throw new InvalidArgumentException('Resolução inválida.');
 $previa=simularEstornoProducao($pdo,$empresa,$origemVenda,$referenciaVenda);
 $admin=$pdo->prepare("SELECT id FROM usuarios WHERE id=? AND empresa=? AND nivel='Administrador'");
 $admin->execute([$usuario,$empresa]);
 if(!$admin->fetchColumn())throw new RuntimeException('Administrador não autorizado.');
 $venda=$pdo->prepare("SELECT status,entrega,tipo_pedido,pago FROM vendas WHERE empresa=? AND id=? FOR UPDATE");
 $venda->execute([$empresa,$referenciaVenda]);
 $pedido=$venda->fetch(PDO::FETCH_ASSOC);
 if(!$pedido || ($origemVenda==='pdv' ? $pedido['tipo_pedido']!=='Balcão' : (!in_array($pedido['entrega'],['Delivery','Retirar'],true)||$pedido['tipo_pedido']==='Balcão')))throw new RuntimeException('Venda não localizada no canal informado.');
 if(!in_array($pedido['status'],['Cancelado','Cancelada'],true))throw new RuntimeException('A venda precisa estar cancelada.');
 // Política conservadora: não presumir quitação a partir de um único registro.
 $fin=$pdo->prepare("SELECT id,status FROM estornos_vendas WHERE empresa=? AND venda_id=? FOR UPDATE");
 $fin->execute([$empresa,$referenciaVenda]);
 $estornos=$fin->fetchAll(PDO::FETCH_ASSOC);
 $receber=$pdo->prepare("SELECT id,pago FROM receber WHERE empresa=? AND venda_id=? FOR UPDATE");
 $receber->execute([$empresa,$referenciaVenda]);
 $parcelas=$receber->fetchAll(PDO::FETCH_ASSOC);
 if($pedido['pago']!=='Não'||$parcelas||$estornos){
  throw new RuntimeException('Resolução definitiva bloqueada: vínculos financeiros exigem conciliação validada antes da liberação dos insumos.');
 }
 if($tipo==='estorno'&&!$retornoFisicoConfirmado)throw new RuntimeException('Confirme o retorno físico dos insumos antes do estorno.');
 $q=$pdo->prepare("SELECT referencia_venda FROM producao_consumos_eventos WHERE empresa=? AND origem_venda=? AND referencia_venda=? FOR UPDATE");
 $q->execute([$empresa,$origemVenda,$referenciaVenda]);
 if($q->fetchColumn()===false)return false;
 $previa=simularEstornoProducao($pdo,$empresa,$origemVenda,$referenciaVenda);
 if(!$previa['possui_consumo_registrado'])throw new RuntimeException('Evento sem consumo registrado.');
 try{
  $q=$pdo->prepare("INSERT INTO producao_consumos_resolucoes (empresa,origem_venda,referencia_venda,tipo,motivo,usuario_id) VALUES (?,?,?,?,?,?)");
  $q->execute([$empresa,$origemVenda,$referenciaVenda,$tipo,$motivo,$usuario]);
 }catch(PDOException $e){if((int)($e->errorInfo[1]??0)===1062)return false;throw $e;}
 if($tipo==='perda')return true;
 $lock=$pdo->prepare("SELECT id FROM producao_materias_primas WHERE empresa=? AND id=? FOR UPDATE");
 $upd=$pdo->prepare("UPDATE producao_materias_primas SET estoque_base=estoque_base+CAST(? AS DECIMAL(18,6)) WHERE empresa=? AND id=?");
 foreach($previa['insumos'] as $item){
  $id=(int)$item['materia_prima'];$n=(string)$item['quantidade_base'];
  if(!preg_match('/^\d{1,12}(\.\d{1,6})?$/D',$n)||(float)$n<=0)throw new RuntimeException('Quantidade histórica inválida.');
  $lock->execute([$empresa,$id]);
  if(!$lock->fetchColumn())throw new RuntimeException('Insumo histórico não localizado.');
  $upd->execute([$n,$empresa,$id]);
 }
 return true;
}
