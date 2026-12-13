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
require_once("../../buscar_config.php");
$tabela='receber';
$id=filter_var($_POST['id-parcelar']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
$qtd_parcelas=filter_var($_POST['qtd-parcelar']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>2,'max_range'=>360]]);
$dias_frequencia=filter_var($_POST['frequencia']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>365]]);
if (!$id || !$qtd_parcelas || !$dias_frequencia) {http_response_code(400);exit('Dados de parcelamento inválidos.');}
$parcelas=[];
try {
 $pdo->beginTransaction();
 $q=$pdo->prepare("SELECT * FROM receber WHERE id=? AND empresa=? AND pago='Não' FOR UPDATE");
 $q->execute([$id,$empresa]);
 $conta=$q->fetch(PDO::FETCH_ASSOC);
 if (!$conta) throw new RuntimeException('Conta indisponível.');
 if ((int)($conta['venda_id']??0)>0 || ($conta['residuo']??'')==='Sim') throw new RuntimeException('Conta vinculada exige tratamento individual.');
 $q=$pdo->prepare("SELECT id FROM receber WHERE id_ref=? AND empresa=? LIMIT 1");
 $q->execute([$id,$empresa]);
 if ($q->fetchColumn()) throw new RuntimeException('Conta com dependências.');
 
 $centavos=(int)round((float)$conta['valor']*100);
 if ($centavos<$qtd_parcelas) throw new RuntimeException('Valor insuficiente para parcelar.');
 $base=intdiv($centavos,$qtd_parcelas);
 $resto=$centavos%$qtd_parcelas;
 $venc=new DateTimeImmutable($conta['vencimento']);
 $ins=$pdo->prepare("INSERT INTO receber (descricao,cliente,valor,usuario_lanc,vencimento,frequencia,forma_pgto,arquivo,referencia,id_ref,subtotal,empresa,data_lanc,pago) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,CURDATE(),'Não')");
 for ($i=1;$i<=$qtd_parcelas;$i++) {
   $novo_valor=number_format(($base+($i===$qtd_parcelas?$resto:0))/100,2,'.','');
   $meses=[30=>1,31=>1,90=>3,180=>6,360=>12,365=>12];
   $n=$i-1;
   if (isset($meses[$dias_frequencia])) {
     $mes=$venc->modify('first day of this month')->modify('+'.($n*$meses[$dias_frequencia]).' months');
     $novo_vencimento=$mes->setDate((int)$mes->format('Y'),(int)$mes->format('m'),min((int)$venc->format('d'),(int)$mes->format('t')))->format('Y-m-d');
   } else $novo_vencimento=$venc->modify('+'.($n*$dias_frequencia).' days')->format('Y-m-d');
   $ins->execute([$conta['descricao'].' - Parcela '.$i,(int)($conta['cliente']??0),$novo_valor,$operador,$novo_vencimento,$conta['frequencia'],$conta['forma_pgto'],$conta['arquivo'],$conta['referencia'],(int)($conta['id_ref']??0),$novo_valor,$empresa]);
   $parcelas[]=['id'=>$pdo->lastInsertId(),'valor'=>$novo_valor,'vencimento'=>$novo_vencimento];
 }
 $del=$pdo->prepare("DELETE FROM receber WHERE id=? AND empresa=? AND pago='Não'");
 $del->execute([$id,$empresa]);
 if ($del->rowCount()!==1) throw new RuntimeException('Conta original não removida.');
 $pdo->commit();
} catch(Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 http_response_code(409);exit('Não foi possível parcelar a conta.');
}
$descricao=$conta['descricao'];
$hash=$conta['hash']??'';
$referencia_agendamento='receber';
try {
 if ($hash!=='') require("../../apis/cancelar_agendamento.php");
 $q=$pdo->prepare("SELECT nome,telefone FROM clientes WHERE id=? AND empresa=?");
 $q->execute([(int)($conta['cliente']??0),$empresa]);
 $cli=$q->fetch(PDO::FETCH_ASSOC)?:[];
 $telefone_cliente=$cli['telefone']??'';
 $nome_cliente=$cli['nome']??'';
 $primeiroNome=explode(' ',$nome_cliente);
 $saudacao='Olá';
 foreach ($parcelas as $parcela) {
 $id_ult_registro=$parcela['id'];
 $novo_valor=$parcela['valor'];
 $novo_vencimento=$parcela['vencimento'];
 $valorF=number_format((float)$novo_valor,2,',','.');
 $novo_vencimentoF=implode('/',array_reverse(explode('-',$novo_vencimento)));
 $hash='';
if ($api_whatsapp != 'Não' and $telefone_cliente != '') {


		$telefone_envio = '55' . preg_replace('/[ ()-]+/', '', $telefone_cliente);

		############## AGENDAR MENSAGEM PARA RENOVAÇÃO ###########################
		$mensagem_whatsapp = '🔔_Lembrete Automático de Vencimento!_ %0A%0A';
		$mensagem_whatsapp .= $saudacao . ' *' . $primeiroNome[0] . '* tudo bem? 😀%0A%0A';
		$mensagem_whatsapp .= '_Queremos lembrar que você tem uma Conta Vencendo Hoje_ %0A%0A';
		$mensagem_whatsapp .= 'Empresa: *' . $nome_sistema . '* %0A';
		$mensagem_whatsapp .= 'Nome: *' . $nome_cliente . '* %0A';
		$mensagem_whatsapp .= 'Valor: *R$ ' . $valorF . '* %0A';
		$mensagem_whatsapp .= 'Data de Vencimento: *' . $novo_vencimentoF . '* %0A%0A';
		$mensagem_whatsapp .= '_Entre em contato conosco para acertar o pagamento!_ %0A%0A';


		if ($dados_pagamento != "") {
			$mensagem_whatsapp .= '*Dados para o Pagamento:* %0A';
			$mensagem_whatsapp .= $dados_pagamento;
		}

		$mensagem_whatsapp .= '%0A';
		$mensagem_whatsapp .= '🤖 _Esta é uma mensagem automática!_';

		$data_agd = $novo_vencimento . ' 09:00:00';
		require('../../apis/agendar.php');

		
 $q=$pdo->prepare("UPDATE receber SET hash=? WHERE id=? AND empresa=?");
 $q->execute([$hash,$id_ult_registro,$empresa]);
 }
 }
} catch(Throwable $e) { error_log('Falha no agendamento após parcelamento financeiro.'); }
echo 'Parcelado com Sucesso';
