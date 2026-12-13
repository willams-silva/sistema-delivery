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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'produtos' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}
$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$quantidade=str_replace(',','.',trim((string)($_POST['quantidade_saida'] ?? '')));
$motivo=(string)($_POST['motivo_saida'] ?? '');
if (!$id || !preg_match('/^\d{1,9}(\.\d{1,6})?$/D',$quantidade) || (float)$quantidade<=0) exit('Produto ou quantidade inválida');
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT estoque FROM produtos WHERE id=? AND empresa=? FOR UPDATE");
 $q->execute([$id,$empresa]);
 $saldo=$q->fetch(PDO::FETCH_ASSOC);
 if (!$saldo) throw new RuntimeException('Produto não encontrado');
 if ((float)$saldo['estoque'] < (float)$quantidade) throw new RuntimeException('Estoque insuficiente');
 $q=$pdo->prepare("INSERT INTO saidas (produto,quantidade,motivo,usuario,data,empresa) VALUES (?,?,?,?,CURDATE(),?)");
 if (!$q->execute([$id,$quantidade,$motivo,$operador,$empresa])) throw new RuntimeException('Falha na movimentação');
 $q=$pdo->prepare("UPDATE produtos SET estoque=COALESCE(estoque,0) - ? WHERE id=? AND empresa=?");
 if (!$q->execute([$quantidade,$id,$empresa])) throw new RuntimeException('Falha no saldo');
 $pdo->commit();
 echo 'Salvo com Sucesso';
} catch (Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Movimentação de estoque: '.$e->getMessage());
 echo 'Não foi possível registrar a movimentação. Confira o produto e o saldo.';
}
