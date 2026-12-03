<?php
@session_start();
require_once("../../../conexao.php");
$empresa=(int)($_SESSION['empresa']??0); $usuario=(int)($_SESSION['id']??0);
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
