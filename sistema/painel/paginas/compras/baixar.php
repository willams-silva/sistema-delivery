<?php
@session_start();
require_once __DIR__.'/../../../conexao.php';
require_once __DIR__.'/../../verificar.php';
$empresa = (int)($_SESSION['empresa_admin'] ?? 0);
$usuario = (int)($_SESSION['id'] ?? 0);
$id = filter_input(INPUT_POST,'id',FILTER_VALIDATE_INT);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$empresa || !$usuario || !$id || $id < 1) exit('Dados inválidos. Refaça o login.');
try {
    $pdo->beginTransaction();
    $q = $pdo->prepare("SELECT pago, forma_pgto FROM pagar WHERE id=? AND empresa=? AND tipo='Compra' FOR UPDATE");
    $q->execute([$id,$empresa]);
    $compra = $q->fetch(PDO::FETCH_ASSOC);
    if (!$compra) throw new RuntimeException('Compra não encontrada.');
    if ($compra['pago'] === 'Sim') throw new RuntimeException('Compra já baixada.');
    $q = $pdo->prepare("SELECT id FROM formas_pgto WHERE id=? AND empresa=?");
    $q->execute([$compra['forma_pgto'],$empresa]);
    if (!$q->fetchColumn()) throw new RuntimeException('Forma de pagamento inválida.');
    $q = $pdo->prepare("SELECT id FROM caixas WHERE operador=? AND empresa=? AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE");
    $q->execute([$usuario,$empresa]);
    $caixa = (int)$q->fetchColumn();
    if (!$caixa) throw new RuntimeException('Abra um caixa antes de baixar a compra.');
    $q = $pdo->prepare("UPDATE pagar SET pago='Sim', usuario_pgto=?, data_pgto=CURDATE(), hora=CURTIME(), caixa=? WHERE id=? AND empresa=? AND tipo='Compra' AND (pago IS NULL OR pago<>'Sim')");
    $q->execute([$usuario,$caixa,$id,$empresa]);
    if ($q->rowCount() !== 1) throw new RuntimeException('Baixa não confirmada.');
    $pdo->commit();
    echo 'Baixado com Sucesso';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Baixa compras: '.$e->getMessage());
    echo 'Não foi possível baixar a compra. Verifique o caixa, a forma de pagamento e o status.';
}
