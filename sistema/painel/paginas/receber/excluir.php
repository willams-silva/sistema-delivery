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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'receber' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para acessar o módulo financeiro'); }
}




$id_empresa=$empresa;
$id_usuario=$operador;
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
if (!$id) { http_response_code(400); exit('Conta inválida.'); }
require_once('../../../conexao.php');
require_once('../../buscar_config.php');
require_once __DIR__.'/../../includes/auditoria_financeira.php';
try {
    $pdo->beginTransaction();
    $busca = $pdo->prepare('SELECT * FROM receber WHERE id=:id AND empresa=:empresa FOR UPDATE');
    $busca->execute([':id'=>$id, ':empresa'=>$id_empresa]);
    $conta = $busca->fetch(PDO::FETCH_ASSOC);
    if (!$conta) { $pdo->rollBack(); http_response_code(404); exit('Conta não encontrada neste estabelecimento.'); }
    // Lançamentos ligados a vendas só podem ser tratados pelo estorno da venda.
    // Excluir uma parcela pendente isoladamente deixaria a venda inconsistente.
    if ((int)($conta['venda_id'] ?? 0) > 0) {
        throw new RuntimeException('Parcela vinculada a uma venda: utilize o cancelamento conciliado da venda.');
    }
    // Não permitir apagar lançamentos com movimentação financeira ou dependências.
    // O estorno deve recompor o saldo antes de qualquer exclusão.
    if (($conta['pago'] ?? '') === 'Sim' || ($conta['residuo'] ?? '') === 'Sim') {
        throw new RuntimeException('Conta recebida: estorno necessário antes da exclusão.');
    }
    $dependentes = $pdo->prepare("SELECT COUNT(*) FROM receber WHERE empresa=:empresa AND id_ref=:id");
    $dependentes->execute([':empresa'=>$id_empresa, ':id'=>$id]);
    if ((int)$dependentes->fetchColumn() > 0) {
        throw new RuntimeException('Conta com parcelas ou recebimentos vinculados.');
    }
    $exclui = $pdo->prepare('DELETE FROM receber WHERE id=:id AND empresa=:empresa');
    $exclui->execute([':id'=>$id, ':empresa'=>$id_empresa]);
    if ($exclui->rowCount() !== 1) throw new RuntimeException('Exclusão não confirmada.');
    registrarAuditoriaFinanceira($pdo, $id_empresa, 'receber', $id, 'EXCLUIR', $id_usuario, $conta, null);
    // Exclui somente agendamentos pendentes vinculados a esta empresa e conta.
    $limpa = $pdo->prepare("DELETE FROM whatsapp_agendamentos WHERE empresa=:empresa AND referencia='receber' AND id_ref=:id AND status='Pendente'");
    $limpa->execute([':empresa'=>$id_empresa, ':id'=>$id]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('Excluir conta a receber: '.$e->getMessage());
    http_response_code(409); exit('Não é possível excluir esta conta enquanto houver recebimentos ou parcelas vinculadas.');
}
// Anexos podem ser compartilhados entre parcelas recorrentes; não removê-los sem verificar referências.
echo 'Excluído com Sucesso';
