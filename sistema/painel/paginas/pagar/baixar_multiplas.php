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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pagar' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para acessar o módulo financeiro'); }
}




$usuario=$operador;
$id=filter_var($_POST['novo_id']??null,FILTER_VALIDATE_INT);
if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || !$id || $id<1 || !$empresa || !$usuario) { http_response_code(400); exit('Dados inválidos.'); }
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT id FROM pagar WHERE id=? AND empresa=? AND pago='Não' FOR UPDATE"); $q->execute([$id,$empresa]);
 if (!$q->fetchColumn()) throw new RuntimeException('Conta indisponível.');
 $q=$pdo->prepare("SELECT recebimento FROM compras_recebimentos_financeiro WHERE pagar_id=? AND empresa=?"); $q->execute([$id,$empresa]);
 if ($q->fetchColumn()) throw new RuntimeException('Conta de compra exige baixa individual.');
 $q=$pdo->prepare("SELECT id FROM caixas WHERE operador=? AND empresa=? AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE"); $q->execute([$usuario,$empresa]); $caixa=$q->fetchColumn();
 if (!$caixa) throw new RuntimeException('Abra um caixa antes da baixa.');
 $q=$pdo->prepare("UPDATE pagar SET data_pgto=CURDATE(),usuario_pgto=?,pago='Sim',caixa=?,hora=CURTIME() WHERE id=? AND empresa=? AND pago='Não'"); $q->execute([$usuario,$caixa,$id,$empresa]);
 if ($q->rowCount()!==1) throw new RuntimeException('Baixa não confirmada.');
 $pdo->commit(); echo 'Baixado com Sucesso';
} catch(Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack(); http_response_code(409); echo 'Não foi possível baixar a conta em massa.'; }
