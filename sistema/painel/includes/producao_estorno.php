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
