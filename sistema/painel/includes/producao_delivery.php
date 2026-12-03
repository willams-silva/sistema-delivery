<?php
/**
 * Leitura diagnóstica, sem baixa de estoque.
 * Quantidades de adicionais são retornadas separadamente até confirmar sua semântica.
 * Não utilizar diretamente como entrada do motor de consumo.
 */
function lerItensDeliveryProducao(PDO $pdo,int $empresa,int $venda): array
{
 if($empresa<=0||$venda<=0)throw new InvalidArgumentException('Pedido inválido.');
 $q=$pdo->prepare("SELECT id,status,pago,tipo_pgto,entrega,tipo_pedido FROM vendas WHERE empresa=? AND id=?");
 $q->execute([$empresa,$venda]);$pedido=$q->fetch(PDO::FETCH_ASSOC);
 if(!$pedido||!in_array($pedido['entrega'],['Delivery','Retirar'],true)||$pedido['tipo_pedido']==='Balcão')throw new RuntimeException('Pedido de delivery não localizado.');
 $q=$pdo->prepare("SELECT c.id,c.produto,c.quantidade,c.sabores,c.categoria,c.borda FROM carrinho c WHERE c.empresa=? AND c.pedido=? ORDER BY c.id");
 $q->execute([$empresa,$venda]);$itens=$q->fetchAll(PDO::FETCH_ASSOC);
 $extras=$pdo->prepare("SELECT t.id,t.id_item,t.quantidade,t.tabela,t.grade,t.tipagem,t.categoria,t.id_sabor FROM temp t INNER JOIN carrinho c ON c.id=t.carrinho WHERE c.empresa=? AND c.pedido=? AND c.id=? AND t.empresa=c.empresa ORDER BY t.id");
 foreach($itens as &$item){
  $extras->execute([$empresa,$venda,$item['id']]);$item['selecoes']=$extras->fetchAll(PDO::FETCH_ASSOC);
  foreach($item['selecoes'] as &$selecao){
   if($selecao['tabela']==='adicionais')$selecao['origem_ficha']=$selecao['categoria']==='Sim'?'adicional_cat':'adicional';
  }
  unset($selecao);
 }
 unset($item);
 return ['pedido'=>$pedido,'itens'=>$itens];
}
