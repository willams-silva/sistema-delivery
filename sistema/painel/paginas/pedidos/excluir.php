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


$usuario=$operador;
$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (($_SERVER['REQUEST_METHOD'] ?? '')!=='POST') {http_response_code(405);exit('Método inválido.');}
if (!$empresa || !$usuario || !$id) {http_response_code(403);exit('Sessão ou pedido inválido.');}
try {
    $pdo->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
    $pdo->beginTransaction();
    $st=$pdo->prepare('SELECT id,status,pago,caixa FROM vendas WHERE id=:id AND empresa=:empresa FOR UPDATE');
    $st->execute([':id'=>$id,':empresa'=>$empresa]);
    $venda=$st->fetch(PDO::FETCH_ASSOC);
    if (!$venda) throw new RuntimeException('Pedido não encontrado nesta empresa.');
    if ($venda['status']==='Cancelado') throw new RuntimeException('Este pedido já foi cancelado.');
    $loja=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
    $loja->execute([$empresa]);
    if($loja->fetchColumn()){
        require_once __DIR__.'/../../includes/producao_cancelamento.php';
        $avaliacao=avaliarCancelamentoProducao($pdo,(int)$empresa,'delivery',(string)$id);
        if(!empty($avaliacao['insumos'])){
            $orientacoes=[
                'verificar_retorno_fisico'=>'Verifique se os insumos podem retornar fisicamente ao estoque.',
                'avaliar_perda'=>'Avalie o registro de perda dos insumos.',
                'ja_resolvido'=>'O consumo já possui resolução.',
                'revisao_manual'=>'A produção exige avaliação manual dos insumos.'
            ];
            throw new RuntimeException(($orientacoes[$avaliacao['orientacao']]??'Consumo requer revisão administrativa.').' Cancelamento financeiro continua obrigatório. Nenhum estoque alterado.');
        }
    }
    // Excluir pedido sem conciliar recebimentos deixa receita órfã e permite
    // devoluções repetidas de estoque e pontos de fidelidade.
    throw new RuntimeException('Exclusão temporariamente bloqueada: pedido com fluxo financeiro requer cancelamento e estorno conciliados.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(409);
    echo $e->getMessage();
}
