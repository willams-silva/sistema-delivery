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
$mesa=isset($_SESSION['id_ab_mesa']) && (int)$_SESSION['id_ab_mesa']>0 ? (string)(int)$_SESSION['id_ab_mesa'] : '';
$id=filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
if($empresa<=0||$usuario<=0){http_response_code(403);exit('Sessão expirada');}
if(!$id||$id<=0){http_response_code(400);exit('Item inválido');}
try {
 $pdo->beginTransaction();
 $stmt=$pdo->prepare("SELECT c.id,c.produto,c.quantidade,c.total_item,p.estoque,p.tem_estoque,p.nome AS nome_produto FROM carrinho c INNER JOIN produtos p ON p.id=c.produto AND p.empresa=c.empresa WHERE c.id=? AND c.sessao=? AND c.empresa=? AND c.pedido=0 AND c.mesa=? FOR UPDATE");
 $stmt->execute([$id,(string)$usuario,$empresa,$mesa]);
 $item=$stmt->fetch(PDO::FETCH_ASSOC);
 if(!$item){$pdo->rollBack();http_response_code(404);exit('Item não encontrado nesta comanda');}
 $atual=(float)$item['quantidade'];
 if($atual<=0)throw new RuntimeException('Quantidade atual inválida');

 $entrada=trim((string)($_POST['quantidade']??''));
 if(!preg_match('/^[0-9]+(?:[.,][0-9]{1,3})?$/D',$entrada)){
  $pdo->rollBack();http_response_code(400);exit('Informe uma quantidade válida maior que zero');
 }
 $nova=(float)str_replace(',','.',$entrada);
 if($nova<=0){
  $pdo->rollBack();http_response_code(400);exit('Para remover o item, use o botão de excluir');
 }
 if($item['tem_estoque']==='Sim' && $nova>(float)$item['estoque']){
  $pdo->rollBack();
  $nome=trim((string)$item['nome_produto']);
  $disponivel=rtrim(rtrim(number_format(max(0,(float)$item['estoque']),3,',','.'), '0'), ',');
  $solicitado=rtrim(rtrim(number_format($nova,3,',','.'), '0'), ',');
  http_response_code(409);
  exit('Estoque insuficiente para '.$nome.'. Disponível: '.$disponivel.'; solicitado: '.$solicitado.'. Ajuste a quantidade. Os demais itens da comanda foram preservados.');
 }
 $unitario=(float)$item['total_item']/$atual;
 $stmt=$pdo->prepare("UPDATE carrinho SET quantidade=?,total_item=? WHERE id=? AND empresa=?");
 $stmt->execute([$nova,round($unitario*$nova,2),$id,$empresa]);

 $pdo->commit();
 echo 'Excluído com Sucesso';
} catch(Throwable $e) {
 if($pdo->inTransaction())$pdo->rollBack();
 error_log('[PDV quantidade] '.$e->getMessage());
 http_response_code(500);
 echo 'Não foi possível alterar a quantidade.';
}
