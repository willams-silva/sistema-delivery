<?php
// Internal persistence helper. Not a public checkout endpoint.
function bcFrigorificoPersistirItens(PDO $pdo, int $empresa, int $venda, array $itens): void {
    if (!$pdo->inTransaction() || $empresa <= 0 || $venda <= 0 || !$itens) {
        throw new RuntimeException('Transação ou pedido inválido.');
    }
    $q=$pdo->prepare("SELECT id FROM vendas WHERE id=? AND empresa=? AND status='Aguardando pesagem' AND pago='Não' FOR UPDATE");
    $q->execute([$venda,$empresa]);
    if (!$q->fetchColumn()) throw new RuntimeException('Pedido não elegível para pesagem.');
    $check=$pdo->prepare("SELECT produto,quantidade,total_item FROM carrinho WHERE id=? AND empresa=? AND pedido=? FOR UPDATE");
    $insert=$pdo->prepare("INSERT INTO frigorifico_pedidos_itens (empresa,venda_id,carrinho_id,produto,unidade,quantidade_solicitada,valor_unitario,valor_estimado,corte,preparo,observacao,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,'Pendente')");
    foreach ($itens as $item) {
        $id=(int)$item['carrinho_id'];
        $check->execute([$id,$empresa,$venda]);
        $row=$check->fetch(PDO::FETCH_ASSOC);
        if (!$row || (int)$row['produto'] !== (int)$item['produto']) throw new RuntimeException('Item não pertence ao pedido.');
        $mil=(int)round((float)$row['quantidade']*1000);
        $unit=$item['unidade'];
        $price=(float)$row['total_item'];
        if (!in_array($unit,['KG','UN'],true) || $mil<=0 || $price<=0 || ($unit==='UN' && $mil%1000!==0)) throw new RuntimeException('Quantidade ou preço inválido.');
        $insert->execute([$empresa,$venda,$id,(int)$row['produto'],$unit,$mil/1000,$price,round($price*$mil/1000,2),$item['corte']??null,$item['preparo']??null,$item['obs']??null]);
    }
}
