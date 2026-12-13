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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pedidos' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}


$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$valor=str_replace(',','.',trim((string)($_POST['valor']??'')));
if (!$id || !preg_match('/^\d{1,9}(\.\d{1,2})?$/D',$valor)) exit('Desconto inválido');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT valor,total_pago,cupom,pago,status FROM vendas WHERE id=? AND empresa=? FOR UPDATE");
 $q->execute([$id,$empresa]);
 $v=$q->fetch(PDO::FETCH_ASSOC);
 if (!$v || $v['pago']==='Sim' || in_array($v['status'],['Cancelado','Finalizado'],true)) throw new RuntimeException('Pedido indisponível para desconto');
 $original=round((float)$v['valor']+(float)$v['cupom'],2);
 if ((float)$valor>$original) throw new RuntimeException('Desconto superior ao valor do pedido');
 $novo=round($original-(float)$valor,2);
 $total_pago=(float)$v['total_pago']>(float)$v['valor']?(float)$v['total_pago']:$novo;
 $troco=max(0,round($total_pago-$novo,2));
 $q=$pdo->prepare("UPDATE vendas SET cupom=?,valor=?,total_pago=?,troco=? WHERE id=? AND empresa=? AND pago<>'Sim'");
 if (!$q->execute([$valor,$novo,$total_pago,$troco,$id,$empresa])) throw new RuntimeException('Falha ao salvar');
 $pdo->commit();
 echo 'Baixado com Sucesso';
} catch(Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Desconto pedido: '.$e->getMessage());
 echo 'Não foi possível aplicar o desconto. Confira o valor e a situação do pedido.';
}
