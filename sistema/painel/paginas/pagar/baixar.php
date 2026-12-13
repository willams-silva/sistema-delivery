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
require_once("../../buscar_config.php");
require_once __DIR__ . '/../../includes/auditoria_financeira.php';
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, refaça o Login!';
	exit();
}
$tabela = 'pagar';

$id_usuario = $_SESSION['id'];

$id = $_POST['id-baixar'];
$data_atual = date('Y-m-d');
$dia = date('d');
$mes = date('m');
$ano = date('Y');

$valor = $_POST['valor-baixar'];
$valor = str_replace(',', '.', $valor);


$multa = $_POST['valor-multa'];
$multa = str_replace(',', '.', $multa);

$desconto = $_POST['valor-desconto'];
$desconto = str_replace(',', '.', $desconto);

$juros = $_POST['valor-juros'];
$juros = str_replace(',', '.', $juros);

$valor = $_POST['valor-baixar'];
$valor = str_replace(',', '.', $valor);
$valor_padrao = $valor;

$subtotal = $_POST['subtotal'];
$subtotal = str_replace(',', '.', $subtotal);

$saida = $_POST['saida-baixar'];
$data_baixar = $_POST['data-baixar'];

if ($juros == "") {
	$juros = 0;
}

if ($multa == "") {
	$multa = 0;
}

if ($desconto == "") {
	$desconto = 0;
}


// Impede baixa de contas de outra empresa, identificadores inválidos e baixas repetidas.
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método inválido.'); }
if (!ctype_digit((string)$id) || (int)$id < 1 || !ctype_digit((string)$id_empresa) || (int)$id_empresa < 1 || !ctype_digit((string)$id_usuario) || (int)$id_usuario < 1) {
 http_response_code(400); exit('Conta ou sessão inválida.');
}
try {
$pdo->beginTransaction();
$consultaConta = $pdo->prepare("SELECT * FROM pagar WHERE id = :id AND empresa = :empresa LIMIT 1 FOR UPDATE");
$consultaConta->execute([':id' => (int)$id, ':empresa' => (int)$id_empresa]);
$res = $consultaConta->fetchAll(PDO::FETCH_ASSOC);
if (!$res) { throw new RuntimeException('Conta não encontrada neste estabelecimento.'); }
if (($res[0]['pago'] ?? '') === 'Sim') { throw new RuntimeException('Esta conta já foi baixada.'); }

$vinculo=$pdo->prepare("SELECT valor FROM compras_recebimentos_financeiro WHERE pagar_id=? AND empresa=?");
$vinculo->execute([(int)$id,(int)$id_empresa]); $valorVinculado=$vinculo->fetchColumn();
if ($valorVinculado!==false && (!is_numeric($valor) || round((float)$valor,2)!==round((float)$valorVinculado,2) || round((float)$res[0]['valor'],2)!==round((float)$valorVinculado,2) || (int)$res[0]['frequencia']!==0)) throw new RuntimeException('Conta de compra exige baixa integral do principal e sem recorrência.');
$auditoriaAntes = array_intersect_key($res[0], array_flip(['descricao','valor','vencimento','data_pgto','forma_pgto','pago','subtotal','frequencia']));
$descricao = $res[0]['descricao'];
$fornecedor = $res[0]['fornecedor'];
$funcionario = $res[0]['funcionario'];
$valor_antigo = $res[0]['valor'];
$data_lanc = $res[0]['data_lanc'];
$data_venc = $res[0]['vencimento'];
$data_pgto = $res[0]['data_pgto'];
$usuario_lanc = $res[0]['usuario_lanc'];
$usuario_pgto = $res[0]['usuario_pgto'];
$frequencia = $res[0]['frequencia'];
$saida_antiga = $res[0]['forma_pgto'];
$arquivo = $res[0]['arquivo'];
$pago = $res[0]['pago'];
$referencia = $res[0]['referencia'];
$hash = $res[0]['hash'];
$vencimento = $res[0]['vencimento'];

$referencia_agendamento = 'pagar';
// Cancela pendências mesmo quando o hash legado está vazio.
require("../../apis/cancelar_agendamento.php");

if ($fornecedor == "") {
	$fornecedor = 0;
}

if ($funcionario == "") {
	$funcionario = 0;
}

if ($usuario_pgto == "") {
	$usuario_pgto = 0;
}


// Valores financeiros devem ser coerentes com a conta e com o total calculado no servidor.
foreach (['valor'=>$valor,'juros'=>$juros,'multa'=>$multa,'desconto'=>$desconto,'subtotal'=>$subtotal] as $campo=>$numero) {
 if (!is_numeric($numero) || !is_finite((float)$numero) || (float)$numero < 0) {
  throw new RuntimeException('Valor inválido no campo '.$campo.'.');
 }
}
$valor=round((float)$valor,2);
$juros=round((float)$juros,2);
$multa=round((float)$multa,2);
$desconto=round((float)$desconto,2);
$subtotal=round((float)$subtotal,2);
$valor_antigo=round((float)$valor_antigo,2);
$totalCalculado=round($valor+$juros+$multa-$desconto,2);
if ($totalCalculado<=0 || abs($subtotal-$totalCalculado)>0.009) {
 throw new RuntimeException('Total do pagamento divergente. Recalcule os valores.');
}
if ($desconto>$valor+$juros+$multa) {
 throw new RuntimeException('Desconto maior que o valor do pagamento.');
}
if (!preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',(string)$data_baixar) || !($dataObj=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$data_baixar)) || $dataObj->format('Y-m-d')!==$data_baixar) {
 throw new RuntimeException('Data do pagamento inválida.');
}
if ($valor > $valor_antigo) {
	throw new RuntimeException('O valor a ser pago não pode ser superior ao valor da conta! O valor da conta é de R$ ' . $valor_antigo);
}

if ($valor <= 0) {
	throw new RuntimeException('O valor precisa ser maior que 0.');
}



// Vincula a baixa somente a um caixa aberto desta empresa.
$consultaCaixa=$pdo->prepare("SELECT id FROM caixas WHERE operador=:usuario AND empresa=:empresa AND data_fechamento IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE");
$consultaCaixa->execute([':usuario'=>(int)$id_usuario,':empresa'=>(int)$id_empresa]);
$id_caixa=(int)($consultaCaixa->fetchColumn() ?: 0);
$formaSt=$pdo->prepare("SELECT id FROM formas_pgto WHERE id=:id AND empresa=:empresa LIMIT 1");
$formaSt->execute([':id'=>$saida,':empresa'=>(int)$id_empresa]);
if (!$formaSt->fetchColumn()) throw new RuntimeException('Forma de pagamento inválida para esta empresa.');
if (!$id_caixa) throw new RuntimeException('Abra um caixa antes de registrar a baixa.');
if ($valor == $valor_antigo) {

	$baixa=$pdo->prepare("UPDATE pagar SET forma_pgto=:forma, usuario_pgto=:usuario, pago='Sim', subtotal=:subtotal, juros=:juros, multa=:multa, desconto=:desconto, data_pgto=:data, caixa=:caixa, hora=CURTIME() WHERE id=:id AND empresa=:empresa AND pago <> 'Sim'");
    $baixa->execute([':forma'=>$saida,':usuario'=>(int)$id_usuario,':subtotal'=>$subtotal,':juros'=>$juros,':multa'=>$multa,':desconto'=>$desconto,':data'=>$data_baixar,':caixa'=>$id_caixa,':id'=>(int)$id,':empresa'=>(int)$id_empresa]);
    if ($baixa->rowCount() !== 1) throw new RuntimeException('Baixa não confirmada.');

	//CRIAR A PRÓXIMA CONTA A PAGAR
	$dias_frequencia = $frequencia;

	// Soma meses sem saltar para o mês seguinte em datas como 31/01.
	$mesesRecorrencia = [30=>1,31=>1,90=>3,180=>6,360=>12,365=>12];
	$dataBase = DateTimeImmutable::createFromFormat('!Y-m-d', (string)$data_venc);
	if (!$dataBase || $dataBase->format('Y-m-d') !== $data_venc) {
		throw new RuntimeException('Vencimento da conta inválido para recorrência.');
	}
	if (isset($mesesRecorrencia[(int)$dias_frequencia])) {
		$primeiroDia = $dataBase->modify('first day of this month')->modify('+'.$mesesRecorrencia[(int)$dias_frequencia].' months');
		$diaDestino = min((int)$dataBase->format('d'), (int)$primeiroDia->format('t'));
		$nova_data_vencimento = $primeiroDia->setDate((int)$primeiroDia->format('Y'),(int)$primeiroDia->format('m'),$diaDestino)->format('Y-m-d');
	} else {
		$nova_data_vencimento = $dataBase->modify('+'.(int)$dias_frequencia.' days')->format('Y-m-d');
	}

	if ((int)$dias_frequencia > 0) {
		// O registro de origem está bloqueado por FOR UPDATE durante toda a transação.
		// id_ref identifica a origem desta recorrência, sem confundir com resíduos pagos.
		$verificaProxima = $pdo->prepare("SELECT id FROM pagar WHERE empresa = :empresa AND id_ref = :origem AND vencimento = :vencimento AND (residuo IS NULL OR residuo <> 'Sim') LIMIT 1");
		$verificaProxima->execute([':empresa'=>(int)$id_empresa, ':origem'=>(int)$id, ':vencimento'=>$nova_data_vencimento]);
		if ($verificaProxima->fetchColumn()) {
			throw new RuntimeException('Já existe uma recorrência gerada para este vencimento.');
		}
		$insereProxima = $pdo->prepare("INSERT INTO pagar (id_ref, descricao, fornecedor, funcionario, valor, data_lanc, vencimento, frequencia, forma_pgto, arquivo, pago, referencia, usuario_lanc, caixa, hora, empresa) VALUES (:origem, :descricao, :fornecedor, :funcionario, :valor, curDate(), :vencimento, :frequencia, :forma, :arquivo, 'Não', :referencia, :usuario, :caixa, curTime(), :empresa)");
		$insereProxima->execute([':origem'=>(int)$id, ':descricao'=>$descricao, ':fornecedor'=>$fornecedor, ':funcionario'=>$funcionario, ':valor'=>$valor_antigo, ':vencimento'=>$nova_data_vencimento, ':frequencia'=>$frequencia, ':forma'=>$saida_antiga, ':arquivo'=>$arquivo, ':referencia'=>$referencia, ':usuario'=>(int)$id_usuario, ':caixa'=>(int)$id_caixa, ':empresa'=>(int)$id_empresa]);
		$id_ult_registro = $pdo->lastInsertId();

		if ($api_whatsapp != 'Não' and $telefone_sistema != '') {

			$valorF = @number_format($valor, 2, ',', '.');

			$telefone_envio = '55' . preg_replace('/[ ()-]+/', '', $telefone_sistema);

			$mensagem_whatsapp = '*Lembrete Automático de Vencimento!* 🤖 %0A%0A';

			$mensagem_whatsapp .= '*' . $nome_sistema . '*%0A';
			$mensagem_whatsapp .= '_Queremos lembrar que sua Conta Vencendo Hoje_ %0A';
			$mensagem_whatsapp .= '*Descrição:* ' . $descricao . ' %0A';
			$mensagem_whatsapp .= '*Valor:* ' . $valorF . ' %0A';

			$data_agd = $nova_data_vencimento . ' 08:00:00';
			$ultimo_id = (int)$id_ult_registro;
			require('../../apis/agendar.php');

			$pdo->query("UPDATE $tabela SET hash = '$hash' where id = '$id_ult_registro'");
		}
	}
} else {

	$descricao = '(Resíduo) ' . $descricao;
	//PEGAR RESIDUOS DA CONTA
	$total_resid = 0;
	$query = $pdo->query("SELECT * FROM $tabela WHERE id_ref = '$id' and residuo = 'Sim'");
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	if (@count($res) > 0) {

		for ($i = 0; $i < @count($res); $i++) {
			foreach ($res[$i] as $key => $value) {
			}
			$valor_resid = $res[$i]['valor'];
			$total_resid += $valor_resid;
		}
	}

	$valor_antigo = round($valor_antigo - $valor, 2);
 if ($valor_antigo <= 0) { throw new RuntimeException('Saldo residual inválido. Confira o valor da baixa.'); }

	$parcial=$pdo->prepare("INSERT INTO pagar (id_ref,referencia,valor,data_pgto,vencimento,data_lanc,descricao,usuario_lanc,usuario_pgto,fornecedor,funcionario,forma_pgto,frequencia,arquivo,subtotal,pago,multa,juros,desconto,residuo,caixa,hora,empresa) VALUES (:origem,:referencia,:valor,:data,CURDATE(),CURDATE(),:descricao,:usuario,:usuario,:fornecedor,:funcionario,:forma,:frequencia,:arquivo,:subtotal,'Sim',:multa,:juros,:desconto,'Sim',:caixa,CURTIME(),:empresa)");
    $parcial->execute([':origem'=>(int)$id,':referencia'=>$referencia,':valor'=>$valor,':data'=>$data_baixar,':descricao'=>$descricao,':usuario'=>(int)$id_usuario,':fornecedor'=>$fornecedor,':funcionario'=>$funcionario,':forma'=>$saida,':frequencia'=>$frequencia,':arquivo'=>$arquivo,':subtotal'=>$subtotal,':multa'=>$multa,':juros'=>$juros,':desconto'=>$desconto,':caixa'=>$id_caixa,':empresa'=>(int)$id_empresa]);



	$restante=$pdo->prepare("UPDATE pagar SET forma_pgto=:forma, usuario_pgto=:usuario, valor=:restante, data_pgto=:data WHERE id=:id AND empresa=:empresa AND pago <> 'Sim'");
    $restante->execute([':forma'=>$saida,':usuario'=>(int)$id_usuario,':restante'=>$valor_antigo,':data'=>$data_baixar,':id'=>(int)$id,':empresa'=>(int)$id_empresa]);
    if ($restante->rowCount() !== 1) throw new RuntimeException('Saldo residual não atualizado.');


	if ($api_whatsapp != 'Não' and $telefone_sistema != '') {

		$valorF = @number_format($valor_antigo, 2, ',', '.');

		$telefone_envio = '55' . preg_replace('/[ ()-]+/', '', $telefone_sistema);

		$mensagem_whatsapp = '*Lembrete Automático de Vencimento!* 🤖 %0A%0A';

		$mensagem_whatsapp .= '*' . $nome_sistema . '*%0A';
		$mensagem_whatsapp .= '_Queremos lembrar que sua Conta Vencendo Hoje_ %0A';
		$mensagem_whatsapp .= '*Descrição:* ' . $descricao . ' %0A';
		$mensagem_whatsapp .= '*Valor:* ' . $valorF . ' %0A';

		$data_agd = $vencimento . ' 08:00:00';
		$ultimo_id = (int)$id;
		require('../../apis/agendar.php');

		$pdo->query("UPDATE $tabela SET hash = '$hash' where id = '$id' AND empresa = '$id_empresa' AND pago <> 'Sim'");
	}
}

$buscaAuditoria = $pdo->prepare("SELECT descricao,valor,vencimento,data_pgto,forma_pgto,pago,subtotal,frequencia FROM pagar WHERE id=:id AND empresa=:empresa");
$buscaAuditoria->execute([':id'=>(int)$id,':empresa'=>(int)$id_empresa]);
$auditoriaDepois = $buscaAuditoria->fetch(PDO::FETCH_ASSOC);
if (!$auditoriaDepois) throw new RuntimeException('Conta não localizada após a baixa.');
registrarAuditoriaFinanceira($pdo,(int)$id_empresa,'pagar',(int)$id,'BAIXAR',(int)$id_usuario,$auditoriaAntes,$auditoriaDepois);
$pdo->commit();
echo 'Baixado com Sucesso';
} catch (Throwable $e) {
 if ($pdo->inTransaction()) $pdo->rollBack();
 error_log('Baixa de conta a pagar: '.$e->getMessage());
 http_response_code($e instanceof RuntimeException ? 409 : 500);
 echo $e instanceof RuntimeException ? $e->getMessage() : 'Não foi possível baixar a conta.';
}
