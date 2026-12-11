<?php
/**
 * Leitura diagnóstica, sem baixa de estoque.
 * Quantidades de adicionais são retornadas separadamente até confirmar sua semântica.
 * Não utilizar diretamente como entrada do motor de consumo.
 */
function lerItensDeliveryProducao(PDO $pdo,int $empresa,int $venda,bool $balcao=false): array
{
 if($empresa<=0||$venda<=0)throw new InvalidArgumentException('Pedido inválido.');
 $q=$pdo->prepare("SELECT id,status,pago,tipo_pgto,entrega,tipo_pedido FROM vendas WHERE empresa=? AND id=?");
 $q->execute([$empresa,$venda]);$pedido=$q->fetch(PDO::FETCH_ASSOC);
 if(!$pedido||($balcao ? $pedido['tipo_pedido']!=='Balcão' : (!in_array($pedido['entrega'],['Delivery','Retirar'],true)||$pedido['tipo_pedido']==='Balcão')))throw new RuntimeException('Pedido não localizado no canal informado.');
 $q=$pdo->prepare("SELECT c.id,c.produto,c.quantidade,c.sabores,c.categoria,c.borda FROM carrinho c WHERE c.empresa=? AND c.pedido=? ORDER BY c.id");
 $q->execute([$empresa,$venda]);$itens=$q->fetchAll(PDO::FETCH_ASSOC);
 $extras=$pdo->prepare("SELECT t.id,t.id_item,t.quantidade,t.tabela,t.grade,t.tipagem,t.categoria,t.id_sabor FROM temp t INNER JOIN carrinho c ON c.id=t.carrinho WHERE c.empresa=? AND c.pedido=? AND c.id=? AND t.empresa=c.empresa ORDER BY t.id");
 $sabores=$pdo->prepare("SELECT s.posicao,s.produto,p.nome FROM producao_venda_sabores s INNER JOIN produtos p ON p.id=s.produto AND p.empresa=s.empresa WHERE s.empresa=? AND s.carrinho=? ORDER BY s.posicao");
 $loja=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
 $loja->execute([$empresa]);$rainha=(bool)$loja->fetchColumn();
 $ficha=$pdo->prepare("SELECT f.materia_prima,".($rainha?"f.papel_consumo,":"")."m.nome,m.unidade_base,m.ativo,f.quantidade_base,m.custo_compra,m.quantidade_base_por_compra FROM producao_fichas_materias f INNER JOIN producao_materias_primas m ON m.id=f.materia_prima AND m.empresa=f.empresa WHERE f.empresa=? AND f.origem=? AND f.referencia=? ORDER BY f.materia_prima");
 $proteinas=$pdo->prepare("SELECT v.adicional_cat,v.quantidade,a.nome,a.tipo FROM producao_venda_proteinas v LEFT JOIN adicionais_cat a ON a.id=v.adicional_cat AND a.empresa=v.empresa WHERE v.empresa=? AND v.carrinho=? ORDER BY v.adicional_cat");
 foreach($itens as &$item){
  $proteinas->execute([$empresa,$item['id']]);$item['proteinas_inclusas']=$proteinas->fetchAll(PDO::FETCH_ASSOC);
  foreach($item['proteinas_inclusas'] as &$proteina){
   $ficha->execute([$empresa,'adicional_cat',$proteina['adicional_cat']]);
   $proteina['ficha_tecnica']=$ficha->fetchAll(PDO::FETCH_ASSOC);
  }
  unset($proteina);
  $sabores->execute([$empresa,$item['id']]);$item['composicao']=$sabores->fetchAll(PDO::FETCH_ASSOC);
  $item['composicao_completa']=count($item['composicao'])===max(1,(int)$item['sabores']);
  if(!$item['composicao']&&(int)$item['sabores']<=1){
   $item['composicao']=[['posicao'=>1,'produto'=>$item['produto']]];
   $item['composicao_completa']=true;
  }
  if($item['proteinas_inclusas']){
   $item['composicao_completa']=!$item['composicao'] && in_array((int)$item['sabores'],[2,3],true) && count($item['proteinas_inclusas'])===(int)$item['sabores'];
   $item['composicao']=[['posicao'=>1,'produto'=>$item['produto']]];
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
 return ['pedido'=>$pedido,'itens'=>$itens,'rainha'=>$rainha];
}

/**
 * Simulação de consumo, sem gravação. A divisão igualitária é provisória.
 * Seleções não interpretadas impedem considerar a simulação pronta para baixa.
 */
function simularConsumoDelivery(PDO $pdo,int $empresa,int $venda): array
{
 return simularConsumoPedidoProducao($pdo,$empresa,$venda,false);
}

function simularConsumoPDV(PDO $pdo,int $empresa,int $venda): array
{
 $loja=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
 $loja->execute([$empresa]);
 if(!$loja->fetchColumn())throw new RuntimeException('Simulação PDV indisponível para esta empresa.');
 return simularConsumoPedidoProducao($pdo,$empresa,$venda,true);
}

function simularConsumoPedidoProducao(PDO $pdo,int $empresa,int $venda,bool $balcao): array
{
 $dados=lerItensDeliveryProducao($pdo,$empresa,$venda,$balcao);
 $totais=[];$alertas=$balcao?['PDV: composição e persistência das personalizações pendentes de homologação.']:[];
 $acumular=function(array $ficha,float $multiplicador) use (&$totais,&$alertas){
  foreach($ficha as $f){
   $id=(int)$f['materia_prima'];
   if($f['ativo']!=='Sim')$alertas[]="Insumo #$id inativo na ficha.";
   if((float)$f['custo_compra']<0 || (float)$f['quantidade_base']<=0)throw new RuntimeException('Custo ou quantidade de insumo inválido.');
   if(!isset($totais[$id]))$totais[$id]=['materia_prima'=>$id,'nome'=>$f['nome'],'unidade_base'=>$f['unidade_base'],'quantidade_base'=>0.0,'custo_total'=>0.0];
   $n=(float)$f['quantidade_base']*$multiplicador;
   $totais[$id]['quantidade_base']+=$n;
   if((float)$f['quantidade_base_por_compra']<=0)throw new RuntimeException('Conversão de insumo inválida.');
   $totais[$id]['custo_total']+=$n*(float)$f['custo_compra']/(float)$f['quantidade_base_por_compra'];
  }
 };
 $tipo=$pdo->prepare("SELECT tipo FROM adicionais_cat WHERE empresa=? AND id=?");
 foreach($dados['itens'] as $item){
  $id=(int)$item['id'];$n=(float)$item['quantidade'];
  if(!$item['composicao_completa']||$n<=0){$alertas[]="Item #$id: composição ou quantidade inválida.";continue;}
  $divisor=count($item['composicao']);
  $mistaRainha=$dados['rainha'] && !empty($item['proteinas_inclusas']);
  if($item['proteinas_inclusas'])$alertas[]="Item #$id: porções de proteínas inclusas pendentes de homologação.";
  if($mistaRainha){
   $baseValida=true;
   foreach($item['composicao'] as $s){
    if(!$s['ficha_tecnica'])$baseValida=false;
    foreach($s['ficha_tecnica'] as $f)if(($f['papel_consumo']??'')!=='base')$baseValida=false;
   }
   if(!$baseValida){$alertas[]="Item #$id: ficha da mista deve conter somente a base classificada.";continue;}
  }
  if($dados['rainha'] && $divisor>1){
   require_once __DIR__.'/producao_proporcoes.php';
   try{
    $fichas=array_column($item['composicao'],'ficha_tecnica');
    $calculado=calcularProporcoesTapiocaRainha($fichas,$n);
    $metadados=[];
    foreach($fichas as $ficha)foreach($ficha as $f)$metadados[(int)$f['materia_prima']]=$f;
    foreach($calculado as $linha){
     $f=$metadados[$linha['materia_prima']];
     $f['quantidade_base']=$linha['quantidade_base'];
     if($f['quantidade_base']>0)$acumular([$f],1.0);
    }
   }catch(InvalidArgumentException|RuntimeException $e){
    $alertas[]="Item #$id: ".$e->getMessage();
   }
  }else{
  if($divisor>1)$alertas[]="Item #$id: proporção igualitária provisória.";
  foreach($item['composicao'] as $s){
   if(!$s['ficha_tecnica'])$alertas[]="Item #$id: sabor/produto #".$s['produto']." sem ficha.";
   $acumular($s['ficha_tecnica'],$n/$divisor);
  }
  }
  foreach($item['proteinas_inclusas'] as $p){
   $q=(float)$p['quantidade'];
   if($p['tipo']!=='proteina'||$q<=0){$alertas[]="Item #$id: proteína inclusa inválida.";continue;}
   if(!$p['ficha_tecnica'])$alertas[]="Item #$id: proteína inclusa #".$p['adicional_cat']." sem ficha.";
   if($mistaRainha && $q!==1.0){$alertas[]="Item #$id: quantidade de proteína inclusa diferente de uma seleção; revisar.";continue;}
   $acumular($p['ficha_tecnica'],$n*$q/($mistaRainha?count($item['proteinas_inclusas']):1));
  }
  if((int)$item['borda']>0)$alertas[]="Item #$id: borda não interpretada.";
  $selecoesVistas=[];
  foreach($item['selecoes'] as $s){
   if($dados['rainha']){
    $sabor=(int)($s['id_sabor']??0);
    if($sabor>0){
     $produtos=array_map('intval',array_column($item['composicao'],'produto'));
     if(!in_array($sabor,$produtos,true)){
      $alertas[]="Item #$id: vínculo do adicional com sabor não confirmado; revisar.";
      continue;
     }
    }
    $chave=json_encode([$s['tabela'],$s['categoria'],$s['id_item'],$s['grade'],$s['tipagem'],$sabor]);
    if(isset($selecoesVistas[$chave])){
     $alertas[]="Item #$id: seleções repetidas; confirmar se representam porções distintas.";
    }
    $selecoesVistas[$chave]=true;
   }
   $alertas[]="Item #$id: multiplicador de adicionais pendente de homologação.";
   if($s['tabela']!=='adicionais'){$alertas[]="Item #$id: seleção ".$s['tabela']." não interpretada.";continue;}
   if($s['origem_ficha']==='adicional_cat'){
    $tipo->execute([$empresa,$s['id_item']]);$t=$tipo->fetchColumn();
    if(!in_array($t,['adicional','proteina','opcional'],true)){$alertas[]="Item #$id: adicional de tipo ".($t?:'desconhecido')." pendente de regra.";continue;}
   }
   if(!$s['ficha_tecnica'])$alertas[]="Item #$id: adicional #".$s['id_item']." sem ficha.";
   $q=(float)$s['quantidade'];
   if($q<=0){$alertas[]="Item #$id: quantidade de adicional inválida.";continue;}
   $acumular($s['ficha_tecnica'],$n*$q);
  }
 }
 if(!$dados['itens'])$alertas[]='Pedido sem itens.';
 foreach($totais as &$t){$t['quantidade_base']=round($t['quantidade_base'],6);$t['custo_total']=round($t['custo_total'],6);}
 unset($t);
 return ['insumos'=>array_values($totais),'alertas'=>array_values(array_unique($alertas)),'custo_total_estimado'=>round(array_sum(array_column($totais,'custo_total')),2),'estimativa_sem_alertas'=>!$alertas,'somente_simulacao'=>true];
}


/**
 * Adaptador de baixa delivery. Ainda não chamado pelo fluxo de pedidos.
 * A ativação deve vir de configuração confiável do servidor, nunca do cliente.
 * O chamador deve controlar a transação e desfazer em qualquer exceção.
 * Composições e extras ainda não homologados são recusados.
 */
function registrarConsumoDelivery(PDO $pdo,int $empresa,int $venda,bool $ativado=false): bool
{
 if(!$ativado)return false;
 if(!$pdo->inTransaction())throw new LogicException('Baixa delivery exige transação ativa.');
 $loja=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
 $loja->execute([$empresa]);
 if(!$loja->fetchColumn())return false;
 $lock=$pdo->prepare("SELECT status,pago,tipo_pgto FROM vendas WHERE empresa=? AND id=? FOR UPDATE");
 $lock->execute([$empresa,$venda]);$pedido=$lock->fetch(PDO::FETCH_ASSOC);
 if(!$pedido||!in_array($pedido['status'],['Aceito','Preparando'],true))throw new RuntimeException('Pedido não liberado para consumo.');
 $pgto=trim((string)$pedido['tipo_pgto']);
 if($pedido['pago']!=='Sim'&&($pgto===''||stripos($pgto,'pix')!==false))throw new RuntimeException('Pagamento pendente.');
 $dados=lerItensDeliveryProducao($pdo,$empresa,$venda);
 $itens=[];
 foreach($dados['itens'] as $item){
  if(!$item['composicao_completa']||count($item['composicao'])!==1||(int)$item['sabores']>1||$item['proteinas_inclusas']||$item['selecoes']||(int)$item['borda']>0)throw new RuntimeException('Composição ainda não homologada para baixa automática.');
  $n=(string)$item['quantidade'];
  $itens[]=['origem'=>'produto','referencia'=>(int)$item['composicao'][0]['produto'],'quantidade'=>$n];
 }
 require_once __DIR__.'/producao_consumo.php';
 return registrarConsumoProducao($pdo,$empresa,'delivery',(string)$venda,$itens);
}
