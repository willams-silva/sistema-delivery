<?php
session_start();
require_once __DIR__ . '/../../../conexao.php';
require_once __DIR__ . '/../../verificar.php';
$empresa = (int)($_SESSION['empresa_admin'] ?? 0);
$usuario = (int)($_SESSION['id'] ?? 0);
$id = (int)($_POST['id'] ?? 0);
$produto = (int)($_POST['produto'] ?? 0);
$valor = str_replace(',', '.', $_POST['valor'] ?? '');
$quantidade = str_replace(',', '.', $_POST['quantidade'] ?? '');
$venc = $_POST['data_venc'] ?? '';
$pgto = $_POST['data_pgto'] ?? '';
$pessoa = (int)($_POST['pessoa'] ?? 0);
$forma = (int)($_POST['saida'] ?? 0);
$obs = $_POST['obs'] ?? '';
if (!$empresa || !$usuario || !$produto || !is_numeric($valor) || !is_numeric($quantidade) || $valor < 0 || $quantidade <= 0 || !$venc) exit('Dados da compra inválidos.');
$novoArquivo = null;
try {
    $pdo->beginTransaction();
    $anterior = null;
    if ($id) {
        $q = $pdo->prepare("SELECT * FROM pagar WHERE id=? AND empresa=? AND tipo='Compra' FOR UPDATE");
        $q->execute([$id,$empresa]);
        $anterior = $q->fetch(PDO::FETCH_ASSOC);
        if (!$anterior || $anterior['pago'] === 'Sim') throw new RuntimeException('Compra inexistente ou já paga.');
    }
    $q = $pdo->prepare("SELECT nome, estoque FROM produtos WHERE id=? AND empresa=? FOR UPDATE");
    $q->execute([$produto,$empresa]);
    $item = $q->fetch(PDO::FETCH_ASSOC);
    if (!$item) throw new RuntimeException('Produto inválido.');
    if ($pessoa) {
        $q = $pdo->prepare("SELECT id FROM fornecedores WHERE id=? AND empresa=?");
        $q->execute([$pessoa,$empresa]);
        if (!$q->fetchColumn()) throw new RuntimeException('Fornecedor inválido.');
    }
    $foto = $anterior['foto'] ?? 'sem-foto.jpg';
    if (!empty($_FILES['foto']['name'])) {
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext,['png','jpg','jpeg','gif','pdf','rar','zip'],true) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Arquivo inválido.');
        $foto = bin2hex(random_bytes(16)).'.'.$ext;
        $novoArquivo = __DIR__.'/../../images/contas/'.$foto;
        if (!move_uploaded_file($_FILES['foto']['tmp_name'],$novoArquivo)) throw new RuntimeException('Falha ao anexar arquivo.');
    }
    $delta = (float)$quantidade;
    if ($anterior) {
        if ((int)$anterior['produto'] === $produto) {
            $delta -= (float)$anterior['quantidade'];
        } else {
            $q = $pdo->prepare("UPDATE produtos SET estoque=estoque-? WHERE id=? AND empresa=? AND estoque>=?");
            $q->execute([$anterior['quantidade'],$anterior['produto'],$empresa,$anterior['quantidade']]);
            if ($q->rowCount() !== 1) throw new RuntimeException('Estoque anterior insuficiente.');
        }
    }
    if ((float)$item['estoque'] + $delta < 0) throw new RuntimeException('Estoque insuficiente.');
    $q = $pdo->prepare("UPDATE produtos SET estoque=estoque+?, valor_compra=? WHERE id=? AND empresa=?");
    $q->execute([$delta,$valor/$quantidade,$produto,$empresa]);
    $descricao = 'Compra - ('.$quantidade.') '.$item['nome'];
    $pago = $pgto !== '' ? 'Sim' : 'Não';
    $usuarioPgto = $pgto !== '' ? $usuario : 0;
    $q = $pdo->prepare("SELECT id FROM caixas WHERE operador=? AND empresa=? AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1");
    $q->execute([$usuario,$empresa]);
    $caixa = (int)$q->fetchColumn();
    if ($id) {
        $q = $pdo->prepare("UPDATE pagar SET descricao=?, valor=?, subtotal=?, vencimento=?, data_pgto=?, foto=?, arquivo=?, pessoa=?, produto=?, quantidade=?, forma_pgto=?, obs=?, pago=?, usuario_pgto=? WHERE id=? AND empresa=? AND tipo='Compra'");
        $q->execute([$descricao,$valor,$valor,$venc,$pgto ?: null,$foto,$foto,$pessoa,$produto,$quantidade,$forma,$obs,$pago,$usuarioPgto,$id,$empresa]);
    } else {
        $q = $pdo->prepare("INSERT INTO pagar (descricao,tipo,valor,data_lanc,vencimento,data_pgto,usuario_lanc,usuario_pgto,foto,arquivo,pessoa,pago,produto,quantidade,forma_pgto,obs,referencia,caixa,subtotal,empresa) VALUES (?,'Compra',?,CURDATE(),?,?,?,?,?,?,?,?,?,?,?,?,?,'Compra',?,?,?)");
        $q->execute([$descricao,$valor,$venc,$pgto ?: null,$usuario,$usuarioPgto,$foto,$foto,$pessoa,$pago,$produto,$quantidade,$forma,$obs,$caixa,$valor,$empresa]);
    }
    $pdo->commit();
    echo 'Salvo com Sucesso';
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($novoArquivo && is_file($novoArquivo)) @unlink($novoArquivo);
    error_log('Compras: '.$e->getMessage());
    echo 'Não foi possível salvar a compra. Verifique os dados, pagamento e estoque.';
}
