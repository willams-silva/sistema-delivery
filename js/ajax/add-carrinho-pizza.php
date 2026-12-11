<?php 
@session_start();
require_once('../../sistema/conexao.php');

$id_empresa = @$_SESSION['empresa'];
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, acesse novamente!';
	exit();
}
require_once("../../sistema/painel/buscar_config.php");

$ids = $_POST['ids'];
$variacao = $_POST['variacao'];
$obs = $_POST['obs'];
$borda = $_POST['borda'];
$mesa = $_POST['mesa'];

if(@$_SESSION['sessao_usuario'] == ""){
	$sessao = date('Y-m-d-H:i:s-').rand(0, 1500);
	$_SESSION['sessao_usuario'] = $sessao;
}else{
	$sessao = $_SESSION['sessao_usuario'];
}

$status = '';
if($mesa != ""){
    $status = 'Aguardando';
}

$ids = trim((string)$ids, "- \t\r\n");
$separar = explode("-", $ids);
$total_ids = count($separar);
$id_empresa = (int)$id_empresa;
if ($total_ids < 1 || $total_ids > 100) exit('Sabores inválidos');
foreach ($separar as $saborId) {
    if (!ctype_digit((string)$saborId) || (int)$saborId <= 0) exit('Sabor inválido');
}
$validarSabor = $pdo->prepare("SELECT id FROM produtos WHERE id=? AND empresa=?");
foreach ($separar as $saborId) {
    $validarSabor->execute([(int)$saborId,$id_empresa]);
    if (!$validarSabor->fetchColumn()) exit('Sabor indisponível nesta loja');
}

$quantidade_sabores = $total_ids;

$nome_produto = '';
$valor_produto = array();
$valor_produto_media = 0;
$primeiro_id_produto = $separar[0];
for($i=0; $i<$total_ids; $i++){
		$id = $separar[$i];

		$query = $pdo->query("SELECT * FROM produtos where id = '$id'");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);		
		$nome_p = $res[0]['nome'];
		$categoria = $res[0]['categoria'];
		$preparado = $res[0]['preparado'];
		$valor_base_produto = (float) $res[0]['valor_venda'];
		$valor_promocional_produto = (float) $res[0]['val_promocional'];
		$promocao_produto = $res[0]['promocao'];


		if($preparado != 'Não'){
		    $status = 'Aguardando';
		}


		if($i>0){
			$nome_p = str_replace('Pizza', '', $nome_p);
			$nome_p = str_replace('pizza', '', $nome_p);
			$nome_p = str_replace('de', '', $nome_p);
		}
		
		$nome_produto .= $nome_p.' / ';

		$query = $pdo->query("SELECT * FROM variacoes_cat where id = '$variacao'");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);			
		$sigla = $res[0]['sigla'];		
		


		$query = $pdo->query("SELECT * FROM variacoes where produto = '$id' and sigla = '$sigla'");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);
		if(@count($res) > 0){	
			$valor_p = (float) $res[0]['valor'];
			if ($promocao_produto == 'Sim' && $valor_promocional_produto > 0 && $valor_base_produto > 0) {
				$valor_p = $valor_p * ($valor_promocional_produto / $valor_base_produto);
			}
			$id_variacao = $res[0]['id'];			
		}else{
			// Algumas tapiocas têm preço direto no produto e não possuem
			// registro correspondente em variacoes. Não zerar o preço base.
			$valor_p = $valor_base_produto;
			if ($promocao_produto == 'Sim' && $valor_promocional_produto > 0) {
				$valor_p = $valor_promocional_produto;
			}
			$id_variacao = "";
		}

		$valor_produto_media += $valor_p;

		array_push($valor_produto, $valor_p);



}

$nome_produto = substr($nome_produto, 0, -2);	

$valor_produto_media = $valor_produto_media / $total_ids;

if($mais_sabores == 'Média'){
	$valor_produto_final = $valor_produto_media;
}else{
	$valor_produto_final = max($valor_produto);
}


// Identificar se a categoria usa adicionais individuais por sabor.
$query_categoria = $pdo->prepare("SELECT nome FROM categorias WHERE id = ? AND empresa = ? LIMIT 1");
$query_categoria->execute([(int)$categoria, $id_empresa]);
$dados_categoria = $query_categoria->fetch(PDO::FETCH_ASSOC);
$eh_tapiocas_doces = $dados_categoria && strtolower(trim($dados_categoria['nome'])) === 'tapiocas doces';
$eh_tapiocas_salgadas = ($url_site === 'rainhadastapiocas' && $dados_categoria && strtolower(trim($dados_categoria['nome'])) === 'tapiocas salgadas');
$eh_tapiocas_com_adicionais_por_sabor = ($eh_tapiocas_doces || $eh_tapiocas_salgadas);

// Rainha: limites por sabor nas categorias com grupos configurados.
if ($eh_tapiocas_salgadas || (($url_site ?? '') === 'rainhadastapiocas' && $eh_tapiocas_doces)) {
    try {
        $stmt = $pdo->prepare("SELECT tipo, quantidade_minima, quantidade_maxima FROM categorias_grupos_regras WHERE empresa = ? AND categoria = ?");
        $stmt->execute([$id_empresa, (int)$categoria]);
        $regras = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $produtoCheck = $pdo->prepare("SELECT id FROM produtos WHERE id = ? AND empresa = ? AND categoria = ? AND ativo = 'Sim'");
        $extrasCheck = $pdo->prepare("SELECT t.quantidade, a.tipo, a.id AS adicional_id FROM temp t LEFT JOIN adicionais_cat a ON a.id = t.id_item AND a.empresa = t.empresa AND a.categoria = ? AND a.ativo = 'Sim' WHERE t.empresa = ? AND t.sessao = ? AND t.carrinho = 0 AND t.tabela = 'adicionais' AND t.id_sabor = ?");
        if (count(array_unique(array_map('intval', $separar))) !== count($separar)) exit('Sabores duplicados');
        foreach ($separar as $saborId) {
            $produtoCheck->execute([(int)$saborId, $id_empresa, (int)$categoria]);
            if (!$produtoCheck->fetchColumn()) exit('Sabor inválido para esta categoria');
            $extrasCheck->execute([(int)$categoria, $id_empresa, $sessao, (int)$saborId]);
            $contagem = ['adicional'=>0, 'opcional'=>0, 'proteina'=>0];
            foreach ($extrasCheck->fetchAll(PDO::FETCH_ASSOC) as $extra) {
                $tipo = $extra['tipo'];
                $qtd = (int)$extra['quantidade'];
                if (!$extra['adicional_id'] || !isset($contagem[$tipo]) || $qtd <= 0 || ($tipo === 'opcional' && $qtd !== 1)) exit('Adicional inválido para este sabor');
                $contagem[$tipo] += $qtd;
            }
            $rotulos = ['adicional'=>'adicionais', 'opcional'=>'opcionais', 'proteina'=>'proteínas'];
            foreach ($regras as $regra) {
                $tipo = $regra['tipo'];
                if (!isset($contagem[$tipo])) continue;
                $min = (int)$regra['quantidade_minima'];
                $max = $regra['quantidade_maxima'] === null ? null : (int)$regra['quantidade_maxima'];
                if ($contagem[$tipo] < $min) exit('Selecione pelo menos '.$min.' '.$rotulos[$tipo].' por sabor.');
                if ($max !== null && $contagem[$tipo] > $max) exit('Selecione no máximo '.$max.' '.$rotulos[$tipo].' por sabor.');
            }
        }
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Não foi possível validar os limites da categoria.');
    }
}

// Somar somente os adicionais vinculados aos sabores selecionados.
// Nas demais categorias, manter o comportamento antigo (id_sabor = 0).
$total_adicionais = 0;
if ($eh_tapiocas_com_adicionais_por_sabor) {
    $placeholders = implode(',', array_fill(0, count($separar), '?'));
    $sql_adc = "SELECT id_item, quantidade, valor_item FROM temp
                WHERE carrinho = '0' AND sessao = ? AND tabela = 'adicionais'
                AND empresa = ? AND id_sabor IN ($placeholders)";
    $params_adc = array_merge([$sessao, $id_empresa], array_map('intval', $separar));
} else {
    $sql_adc = "SELECT id_item, quantidade, valor_item FROM temp
                WHERE carrinho = '0' AND sessao = ? AND tabela = 'adicionais'
                AND empresa = ? AND id_sabor = 0";
    $params_adc = [$sessao, $id_empresa];
}
$stmt_adc = $pdo->prepare($sql_adc);
$stmt_adc->execute($params_adc);
$adicionais_selecionados = $stmt_adc->fetchAll(PDO::FETCH_ASSOC);
foreach ($adicionais_selecionados as $adc) {
    $valor_unitario_adc = (float)$adc['valor_item'];
    if ($valor_unitario_adc <= 0) {
        $stmt_valor = $pdo->prepare("SELECT valor, tipo FROM adicionais_cat WHERE id = ? AND empresa = ? LIMIT 1");
        $stmt_valor->execute([(int)$adc['id_item'], $id_empresa]);
        $cadastro_adc = $stmt_valor->fetch(PDO::FETCH_ASSOC);
        // Retirar ingredientes não pode gerar cobrança, mesmo com preço legado.
        $valor_unitario_adc = ($cadastro_adc && ($cadastro_adc['tipo'] ?? '') !== 'opcional')
            ? (float)$cadastro_adc['valor'] : 0.0;
    }
    $total_adicionais += $valor_unitario_adc * (int)$adc['quantidade'];
}
$valor_produto_final += $total_adicionais;

//pegar o valor da borda
$query =$pdo->query("SELECT * FROM bordas where id = '$borda'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if($total_reg > 0){
$valor_borda = $res[0]['valor'];
}else{
	$valor_borda = 0;
}
$valor_produto_final += $valor_borda;


// Descartar referência de edição inexistente ou de outra loja.
$bcEdicao = (int)($_SESSION['id_edicao'] ?? 0);
if ($bcEdicao > 0) {
    $bcVenda = $pdo->prepare("SELECT id FROM vendas WHERE id=? AND empresa=?");
    $bcVenda->execute([$bcEdicao,(int)$id_empresa]);
    if (!$bcVenda->fetchColumn()) unset($_SESSION['id_edicao']);
} else {
    unset($_SESSION['id_edicao']);
}
$id_edicao = 0;
if (@$_SESSION['id_edicao'] != "") {
	$id_edicao = (int)$_SESSION['id_edicao'];

	//adicionar o total item na tabela de vendas
	$query = $pdo->query("SELECT * FROM vendas where id = '$id_edicao' AND empresa = '$id_empresa'");
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	if (!$res) exit('Venda inválida nesta loja.');
	$valor_venda = @$res[0]['valor'];

	$total_pago = @$res[0]['total_pago'];

	$total_venda = $valor_venda + ($valor_produto_final);

	if($total_pago > $valor_venda){
		$troco = $total_pago - $total_venda;		
	}else{
		$troco = 0;
		$total_pago = $total_venda;
	}

	
	$pdo->query("UPDATE vendas SET valor = '$total_venda', total_pago = '$total_pago', troco = '$troco' where id = '$id_edicao' AND empresa = '$id_empresa'");
}

$query = $pdo->prepare("INSERT INTO carrinho SET sessao = '$sessao', cliente = '0', produto = '$primeiro_id_produto', quantidade = '1', total_item = '$valor_produto_final', obs = :obs, pedido = '$id_edicao', id_sabor = '0', data = curDate(), variacao = '$id_variacao', mesa = '$mesa', nome_cliente = '', sabores = '$quantidade_sabores', nome_produto = '$nome_produto', borda = '$borda', categoria = '$categoria', status = '$status', hora = curTime(), empresa = '$id_empresa' ");
$query->bindValue(":obs", "$obs");
$query->execute();
$id_carrinho = $pdo->lastInsertId();
//limpar os ingredientes e adicionais
if ($eh_tapiocas_com_adicionais_por_sabor) {
    $placeholders_temp = implode(',', array_fill(0, count($separar), '?'));
    $stmt_temp = $pdo->prepare("UPDATE temp SET carrinho = ? WHERE sessao = ? AND carrinho = '0' AND empresa = ? AND (tabela != 'adicionais' OR id_sabor IN ($placeholders_temp))");
    $stmt_temp->execute(array_merge([$id_carrinho, $sessao, $id_empresa], array_map('intval', $separar)));
} else {
    $stmt_temp = $pdo->prepare("UPDATE temp SET carrinho = ? WHERE sessao = ? AND carrinho = '0' AND empresa = ?");
    $stmt_temp->execute([$id_carrinho, $sessao, $id_empresa]);
}
echo 'Inserido com Sucesso';
