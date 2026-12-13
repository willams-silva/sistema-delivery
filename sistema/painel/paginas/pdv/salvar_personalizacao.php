<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
$empresa = (int) ($_SESSION['empresa'] ?? 0);
$operador = (int) ($_SESSION['id'] ?? 0);
if ($empresa < 1 || $operador < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit('Sessão inválida'); }
$stmt = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim' LIMIT 1");
$stmt->execute([$operador]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit('Operador não autorizado'); }
if ($user['nivel'] !== 'Administrador') {
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pdv' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para acessar o PDV'); }
}



$usuario=$operador;
$sessao=(string)($_SESSION['sessao_usuario']??'');
if (!$empresa || !$usuario) { http_response_code(403); exit('Sessão do operador expirada'); }
if ($sessao==='') $sessao=(string)$usuario;
$produto=(int)($_POST['produto']??0);
$extras=json_decode((string)($_POST['extras']??''),true);
if (!$produto || !is_array($extras) || count($extras)>100) exit('Seleção inválida');
$stmt=$pdo->prepare("SELECT p.*, c.nome AS categoria_nome FROM produtos p JOIN categorias c ON c.id=p.categoria AND c.empresa=p.empresa WHERE p.id=? AND p.empresa=? AND p.ativo='Sim' AND c.ativo='Sim' LIMIT 1");
$stmt->execute([$produto,$empresa]);
$p=$stmt->fetch(PDO::FETCH_ASSOC);
if (!$p || mb_stripos((string)$p['categoria_nome'],'tapioca')===false) exit('Tapioca indisponível');
if ($p['tem_estoque']==='Sim' && (float)$p['estoque']<1) exit('Estoque insuficiente');
$stmt=$pdo->prepare("SELECT id,nome,valor,tipo FROM adicionais_cat WHERE categoria=? AND empresa=? AND ativo='Sim'");
$stmt->execute([(int)$p['categoria'],$empresa]);
$catalogo=[];
foreach($stmt->fetchAll(PDO::FETCH_ASSOC) as $a) $catalogo[(int)$a['id']]=$a;
$base=($p['promocao']==='Sim' && (float)$p['val_promocional']>0)?(float)$p['val_promocional']:(float)$p['valor_venda'];
if($base<=0) exit('Preço inválido');
$total=$base;
$selecionados=[];
foreach($extras as $key=>$value){
 if(!ctype_digit((string)$key)||!isset($catalogo[(int)$key])||!is_numeric($value)) exit('Adicional inválido');
 $qtd=(int)$value;
 if($qtd<0||$qtd>20||(string)$qtd!==(string)$value) exit('Quantidade inválida');
 if(!$qtd) continue;
 $a=$catalogo[(int)$key];
 if(!in_array($a['tipo'],['adicional','proteina','opcional'],true)) exit('Tipo inválido');
 if($a['tipo']==='opcional' && $qtd!==1) exit('Opcional inválido');
 $valor=$a['tipo']==='opcional'?0:(float)$a['valor'];
 if($valor<0) exit('Preço de adicional inválido');
 $total+=$qtd*$valor;
 $selecionados[]=['id'=>(int)$key,'qtd'=>$qtd,'valor'=>$valor];
}
try {
// Aplicar limites somente à Rainha das Tapiocas.
$lojaCheck = $pdo->prepare("SELECT 1 FROM config WHERE empresa = ? AND url_site = 'rainhadastapiocas' LIMIT 1");
$lojaCheck->execute([$empresa]);
if ($lojaCheck->fetchColumn()) {
    $regrasCheck = $pdo->prepare("SELECT tipo, quantidade_minima, quantidade_maxima FROM categorias_grupos_regras WHERE empresa = ? AND categoria = ?");
    $regrasCheck->execute([$empresa, (int)$p['categoria']]);
    $contagem = ['adicional'=>0,'opcional'=>0,'proteina'=>0];
    foreach ($selecionados as $extra) {
        $contagem[$catalogo[$extra['id']]['tipo']] += $extra['qtd'];
    }
    $rotulos = ['adicional'=>'adicionais','opcional'=>'opcionais','proteina'=>'proteínas'];
    foreach ($regrasCheck->fetchAll(PDO::FETCH_ASSOC) as $regra) {
        $tipo = $regra['tipo'];
        if (!isset($contagem[$tipo])) continue;
        $min = (int)$regra['quantidade_minima'];
        $max = $regra['quantidade_maxima'] === null ? null : (int)$regra['quantidade_maxima'];
        if ($contagem[$tipo] < $min) exit('Selecione pelo menos '.$min.' '.$rotulos[$tipo].'.');
        if ($max !== null && $contagem[$tipo] > $max) exit('Selecione no máximo '.$max.' '.$rotulos[$tipo].'.');
    }
}
} catch (PDOException $e) { http_response_code(500); exit('Não foi possível validar os limites da categoria.'); }
$pedido=(int)($_SESSION['id_edicao']??0);
// Manter o mesmo identificador de mesa usado pelo fluxo normal do PDV.
// Sem mesa, o carrinho utiliza string vazia (nao zero).
$mesa=isset($_SESSION['id_ab_mesa']) && (int)$_SESSION['id_ab_mesa']>0 ? (string)(int)$_SESSION['id_ab_mesa'] : '';
$status=$p['preparado']!=='Não'?'Aguardando':'';
try{
 $pdo->beginTransaction();
 // No PDV, carrinho.sessao recebe o ID do operador (listar_vendas.php),
 // enquanto temp.sessao mantém a sessão do cliente usada para os adicionais.
 $stmt=$pdo->prepare("INSERT INTO carrinho (sessao,cliente,produto,quantidade,total_item,obs,pedido,data,mesa,nome_cliente,valor_unitario,status,hora,empresa) VALUES (?,0,?,1,?,'',?,curDate(),?,'',?,?,curTime(),?)");
 if (!$stmt->execute([(string)$usuario,$produto,$total,$pedido,$mesa,$total,$status,$empresa])) {
  throw new RuntimeException('Falha ao inserir produto no carrinho: '.implode(' ', $stmt->errorInfo()));
 }
 $idCarrinho=(int)$pdo->lastInsertId();
 if ($idCarrinho<=0) throw new RuntimeException('Carrinho não gerado');
 $stmt=$pdo->prepare("INSERT INTO temp (sessao,tabela,id_item,id_sabor,carrinho,data,categoria,quantidade,valor_item,empresa) VALUES (?,'adicionais',?,0,?,curDate(),'Sim',?,?,?)");
 foreach($selecionados as $a) {
  if (!$stmt->execute([$sessao,$a['id'],$idCarrinho,$a['qtd'],$a['valor'],$empresa])) {
   throw new RuntimeException('Falha ao registrar adicional: '.implode(' ', $stmt->errorInfo()));
  }
 }
 if($pedido){
  $stmt=$pdo->prepare("SELECT valor,total_pago FROM vendas WHERE id=? AND empresa=? FOR UPDATE");
  $stmt->execute([$pedido,$empresa]);$v=$stmt->fetch(PDO::FETCH_ASSOC);
  if(!$v) throw new Exception('Venda não encontrada');
  $novo=(float)$v['valor']+$total;$pago=max((float)$v['total_pago'],$novo);
  $stmt=$pdo->prepare("UPDATE vendas SET valor=?,total_pago=?,troco=? WHERE id=? AND empresa=?");
  $stmt->execute([$novo,$pago,max(0,$pago-$novo),$pedido,$empresa]);
 }
 $pdo->commit();
 echo 'Inserido com Sucesso';
}catch(Throwable $e){
 if($pdo->inTransaction()) $pdo->rollBack();
 error_log('[PDV personalizacao] empresa='.$empresa.' produto='.$produto.' erro='.$e->getMessage());
 http_response_code(500);echo 'Erro ao salvar personalização (PDV-500). Consulte o log PHP da Hostinger.';
}
