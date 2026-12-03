<?php
session_start();
require_once __DIR__ . '/../../../conexao.php';
require_once __DIR__ . '/../../verificar.php';
$empresa = (int)($_SESSION['empresa_admin'] ?? 0);
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$empresa || !$id) { http_response_code(400); exit('Compra inválida'); }
try {
    $pdo->beginTransaction();
    $q = $pdo->prepare("SELECT produto, quantidade, pago FROM pagar WHERE id = ? AND empresa = ? AND tipo = 'Compra' FOR UPDATE");
    $q->execute([$id,$empresa]);
    $compra = $q->fetch(PDO::FETCH_ASSOC);
    if (!$compra || $compra['pago'] === 'Sim') throw new RuntimeException('Compra inexistente ou já paga; utilize o estorno.');
    if ((float)$compra['quantidade'] <= 0) throw new RuntimeException('Quantidade inválida.');
    $q = $pdo->prepare("UPDATE produtos SET estoque = estoque - ? WHERE id = ? AND empresa = ? AND estoque >= ?");
    $q->execute([$compra['quantidade'],$compra['produto'],$empresa,$compra['quantidade']]);
    if ($q->rowCount() !== 1) throw new RuntimeException('Estoque insuficiente para reverter a compra.');
    $q = $pdo->prepare("DELETE FROM pagar WHERE id = ? AND empresa = ? AND tipo = 'Compra'");
    $q->execute([$id,$empresa]);
    $pdo->commit();
    echo 'Excluído com Sucesso';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo 'Não foi possível excluir a compra. Verifique o pagamento e o estoque.';
}
