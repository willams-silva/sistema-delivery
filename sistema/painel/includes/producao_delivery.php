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
 $sabores=$pdo->prepare("SELECT s.posicao,s.produto,p.nome FROM producao_venda_sabores s INNER JOIN produtos p ON p.id=s.produto AND p.empresa=s.empresa WHERE s.empresa=? AND s.carrinho=? ORDER BY s.posicao");
 $ficha=$pdo->prepare("SELECT f.materia_prima,m.nome,m.unidade_base,f.quantidade_base,m.custo_compra,m.quantidade_base_por_compra FROM producao_fichas_materias f INNER JOIN producao_materias_primas m ON m.id=f.materia_prima AND m.empresa=f.empresa WHERE f.empresa=? AND f.origem=? AND f.referencia=? ORDER BY f.materia_prima");
 foreach($itens as &$item){
  $sabores->execute([$empresa,$item['id']]);$item['composicao']=$sabores->fetchAll(PDO::FETCH_ASSOC);
  $item['composicao_completa']=count($item['composicao'])===max(1,(int)$item['sabores']);
  if(!$item['composicao']&&(int)$item['sabores']<=1){
   $item['composicao']=[['posicao'=>1,'produto'=>$item['produto']]];
   $item['composicao_completa']=true;
  }
  foreach($item['composicao'] as &$sabor){
   $ficha->execute([$empresa,'produto',$sabor['produto']]);
   $sabor['ficha_tecnica']=$ficha->fetchAll(PDO::FETCH_ASSOC);
  }
  unset($sabor);
  $extras->execute([$empresa,$venda,$item['id']]);$item['selecoes']=$extras->fetchAll(PDO::FETCH_ASSOC);
  foreach($item['selecoes'] as &$selecao){
   if($selecao['tabela']==='adicionais'){
    $selecao['origem_ficha']=$selecao['categoria']==='Sim'?'adicional_cat':'adicional';
    $ficha->execute([$empresa,$selecao['origem_ficha'],$selecao['id_item']]);
    $selecao['ficha_tecnica']=$ficha->fetchAll(PDO::FETCH_ASSOC);
   }
  }
  unset($selecao);
 }
 unset($item);
 return ['pedido'=>$pedido,'itens'=>$itens];
}
