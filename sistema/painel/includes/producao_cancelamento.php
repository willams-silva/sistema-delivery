<?php
require_once __DIR__.'/producao_estorno.php';

/**
 * Avaliação antes do cancelamento, dentro da transação do chamador.
 * Não cancela vendas, não grava resolução e não movimenta estoque.
 */
function avaliarCancelamentoProducao(PDO $pdo,int $empresa,string $origem,string $referencia): array
{
 if(!$pdo->inTransaction())throw new LogicException('Avaliação exige transação ativa.');
 $previa=simularEstornoProducao($pdo,$empresa,$origem,$referencia);
 $q=$pdo->prepare("SELECT status,entrega,tipo_pedido FROM vendas WHERE empresa=? AND id=? FOR UPDATE");
 $q->execute([$empresa,$referencia]);
 $v=$q->fetch(PDO::FETCH_ASSOC);
 if(!$v || ($origem==='pdv' ? $v['tipo_pedido']!=='Balcão' : (!in_array($v['entrega'],['Delivery','Retirar'],true)||$v['tipo_pedido']==='Balcão')))throw new RuntimeException('Venda inválida para o canal.');
 $previa=simularEstornoProducao($pdo,$empresa,$origem,$referencia);
 $q=$pdo->prepare("SELECT tipo FROM producao_consumos_resolucoes WHERE empresa=? AND origem_venda=? AND referencia_venda=?");
 $q->execute([$empresa,$origem,$referencia]);
 $resolucao=$q->fetchColumn();
 $status=$v['status'];
 $etapa='indeterminada';
 if(in_array($status,['Iniciado','Aceito'],true))$etapa='antes_preparo';
 elseif($status==='Preparando')$etapa='em_preparo';
 elseif(in_array($status,['Entrega','Em Rota','Finalizado','Entregue'],true))$etapa='apos_preparo';
 $orientacao='revisao_manual';
 if($resolucao!==false)$orientacao='ja_resolvido';
 elseif(!$previa['possui_consumo_registrado'])$orientacao='sem_consumo_registrado';
 elseif($etapa==='antes_preparo')$orientacao='verificar_retorno_fisico';
 elseif($etapa==='apos_preparo')$orientacao='avaliar_perda';
 return ['status_anterior'=>$status,'etapa'=>$etapa,'orientacao'=>$orientacao,'resolucao_existente'=>$resolucao===false?null:$resolucao,'insumos'=>$previa['insumos'],'movimentacao_automatica'=>false];
}
