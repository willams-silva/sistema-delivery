<?php
@session_start();
require_once('../../sistema/conexao.php');
require_once __DIR__ . '/bc-loja-guard.php';
$id=(int)($_POST['id']??0);
$empresa=(int)($_SESSION['empresa']??0);
$sessao=(string)($_SESSION['sessao_usuario']??'');
$acao=$_POST['acao']??'';
if (!$id || !$empresa || $sessao==='') { http_response_code(403); exit('Sessão inválida.'); }
if (!in_array($acao,['mais','menos'],true)) exit('Ação inválida.');
$delta=$acao==='mais'?1:-1;
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();
    $st=$pdo->prepare("SELECT * FROM carrinho WHERE id=? AND empresa=? AND sessao=? FOR UPDATE");
    $st->execute([$id,$empresa,$sessao]);
    $item=$st->fetch(PDO::FETCH_ASSOC);
    if (!$item) throw new DomainException('Item indisponível nesta sessão.');
    $quant=(float)$item['quantidade']+$delta;
    if ($quant<=0) throw new DomainException('Quantidade inválida.');
    $st=$pdo->prepare("SELECT estoque,tem_estoque FROM produtos WHERE id=? AND empresa=? FOR UPDATE");
    $st->execute([(int)$item['produto'],$empresa]);
    $produto=$st->fetch(PDO::FETCH_ASSOC);
    if (!$produto) throw new DomainException('Produto indisponível.');
    if ($produto['tem_estoque']==='Sim') {
        $saldo=(float)$produto['estoque']-$delta;
        if ($saldo<0) throw new DomainException('Quantidade em estoque insuficiente.');
        $st=$pdo->prepare("UPDATE produtos SET estoque=? WHERE id=? AND empresa=?");
        $st->execute([$saldo,(int)$item['produto'],$empresa]);
    }
    // No carrinho online total_item representa o preço por unidade.
    $st=$pdo->prepare("UPDATE carrinho SET quantidade=? WHERE id=? AND empresa=? AND sessao=?");
    $st->execute([$quant,$id,$empresa,$sessao]);
    $pedido=(int)($_SESSION['id_edicao']??0);
    if ($pedido && (int)$item['pedido']===$pedido) {
        $st=$pdo->prepare("UPDATE vendas SET valor=valor+? WHERE id=? AND empresa=?");
        $st->execute([round($delta*(float)$item['total_item'],2),$pedido,$empresa]);
    }
    $pdo->commit();
    echo 'Alterado com Sucesso';
} catch (DomainException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo $e->getMessage();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Alteração de quantidade: '.$e->getMessage());
    http_response_code(500);
    echo 'Não foi possível alterar a quantidade.';
}
