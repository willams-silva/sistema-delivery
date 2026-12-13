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




$id_empresa=$empresa;
$id_usuario=$operador;
$id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if(!$id){http_response_code(400);exit('Conta inválida.');}
require_once('../../../conexao.php');
require_once('../../buscar_config.php');
require_once __DIR__ . '/../../includes/auditoria_financeira.php';
try{
 $pdo->beginTransaction();
 $st=$pdo->prepare('SELECT id,arquivo,hash,descricao,valor,vencimento,data_pgto,forma_pgto,pago,subtotal,frequencia FROM pagar WHERE id=:id AND empresa=:empresa FOR UPDATE');
 $st->execute([':id'=>$id,':empresa'=>$id_empresa]);$conta=$st->fetch(PDO::FETCH_ASSOC);
 if(!$conta){$pdo->rollBack();http_response_code(404);exit('Conta não encontrada neste estabelecimento.');}
$vinculoCompra=$pdo->prepare("SELECT recebimento FROM compras_recebimentos_financeiro WHERE pagar_id=? AND empresa=? LIMIT 1");
$vinculoCompra->execute([(int)$id,(int)$id_empresa]);
if ($vinculoCompra->fetchColumn()) { $pdo->rollBack(); http_response_code(409); exit('Conta vinculada a recebimento de compra. Utilize o fluxo de compras para correções.'); }
 $st=$pdo->prepare('DELETE FROM pagar WHERE id=:id AND empresa=:empresa');
 $st->execute([':id'=>$id,':empresa'=>$id_empresa]);
 if($st->rowCount()!==1)throw new RuntimeException('Exclusão não confirmada.');
 registrarAuditoriaFinanceira($pdo,$id_empresa,'pagar',(int)$id,'EXCLUIR',$id_usuario,$conta,null);
 $pdo->commit();
}catch(Throwable $e){
 if($pdo->inTransaction())$pdo->rollBack();
 error_log('Excluir conta a pagar: '.$e->getMessage());
 http_response_code(500);exit('Não foi possível excluir a conta.');
}
// A limpeza de anexos e notificações acontece somente após exclusão confirmada.
$foto=(string)($conta['arquivo']??'');
if($foto!==''&&$foto!=='sem-foto.png'&&basename($foto)===$foto){
 $diretorio=realpath('../../images/contas');
 if($diretorio!==false){
  $arquivo=$diretorio.DIRECTORY_SEPARATOR.$foto;
  if(is_file($arquivo)&&!is_link($arquivo))@unlink($arquivo);
 }
}
$hash=(string)($conta['hash']??'');
$referencia_agendamento='pagar';
if($hash!==''){
 try{require('../../apis/cancelar_agendamento.php');}
 catch(Throwable $e){error_log('Cancelar agendamento de conta excluída: '.$e->getMessage());}
}
echo 'Excluído com Sucesso';
?>