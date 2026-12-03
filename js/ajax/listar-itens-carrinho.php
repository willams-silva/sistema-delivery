<?php 
@session_start();
require_once('../../sistema/conexao.php');
require_once __DIR__ . '/bc-loja-guard.php';

$id_empresa = (int)($_SESSION['empresa'] ?? 0);
if(!$id_empresa){
	echo 'Sem Sessão da Empresa, acesse novamente!';
	exit();
}
require_once("../../sistema/painel/buscar_config.php");

$sessao = @$_SESSION['sessao_usuario'];


$id_mesa = "";
if (@$_SESSION['id_ab_mesa'] != "") {
	$id_mesa = $_SESSION['id_ab_mesa'];
}

$nome_produto2 = '';
if ($id_mesa == "") {
	$query = $pdo->query("SELECT * FROM carrinho where sessao = '$sessao' and empresa = '$id_empresa' ");
} else {
	$query = $pdo->query("SELECT * FROM carrinho where mesa = '$id_mesa' and empresa = '$id_empresa'");
}

$id_edicao = "";
if (@$_SESSION['id_edicao'] != "") {
	$id_edicao = $_SESSION['id_edicao'];
}

if($id_edicao != ""){
	$query = $pdo->query("SELECT * FROM carrinho where pedido = '$id_edicao' and empresa = '$id_empresa'");
}


$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
$total_carrinho = 0;
if($total_reg > 0){
	for($i=0; $i < $total_reg; $i++){
		foreach ($res[$i] as $key => $value){}	

			$id = $res[$i]['id'];
		$total_item = $res[$i]['total_item'];
		$produto = $res[$i]['produto'];
		$quantidade = $res[$i]['quantidade'];
		$obs = $res[$i]['obs'];
		$item = $res[$i]['item'];
		$variacao = $res[$i]['variacao'];
		$nome_produto_tab = $res[$i]['nome_produto'];
		$sabores = $res[$i]['sabores'];
		$borda = $res[$i]['borda'];
		$categoria = $res[$i]['categoria'];
		$valor_unit = $res[$i]['valor_unitario'];

		if($valor_unit == ""){
			if($total_item > 0 and $quantidade > 0){
			$valor_unit = $total_item / $quantidade;
			}else{
				$valor_unit = 0;
			}	
		}
		
		
		$id_sabor = $res[$i]['id_sabor'];

		if($id_mesa == 0 || $id_mesa == ""){
			$total_item = $total_item * $quantidade;
		}
		

		$total_carrinho += $total_item;


		$total_itemF = number_format($total_item, 2, ',', '.');
		$valor_unitF = number_format($valor_unit, 2, ',', '.');
		$total_carrinhoF = number_format($total_carrinho, 2, ',', '.');


		$query2 = $pdo->query("SELECT * FROM variacoes where id = '$variacao'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		if(@count(@$res2) > 0){
			$sigla_variacao = '('.$res2[0]['sigla'].')';			
		}else{
			$sigla_variacao = '';
		}

		
		
		$query2 = $pdo->query("SELECT * FROM produtos where id = '$produto' and empresa = '$id_empresa'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		if (@count(@$res2) > 0) {
			$nome_produto = $res2[0]['nome'];
			$foto_produto = $res2[0]['foto'];
			$unidade = $res2[0]['unidade'];
		} else {
			$nome_produto = $nome_produto_tab;
			$foto_produto = "";
			$unidade = "";
		}



		$query3 = $pdo->query("SELECT * FROM unidade_medida where id = '$unidade' and empresa = '$id_empresa'");
			$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
			if(@count($res3) > 0){
				$nome_unidade = $res3[0]['nome'];
			}else{
				$nome_unidade = 'Sem Unidade';
			}


		// Resumo detalhado das TAPIOCAS DOCES e SALGADAS da Rainha das Tapiocas.
		$exibir_resumo_tapioca = false;
		$resumo_adicionais_tapioca = '';
		$resumo_opcionais_tapioca = '';
		$resumo_proteinas_tapioca = '';
		$resumo_preco_tapioca = '';
		if ($url_site === 'rainhadastapiocas' && (int)$categoria > 0) {
			$stmt_categoria = $pdo->prepare("SELECT nome FROM categorias WHERE id = ? AND empresa = ? LIMIT 1");
			$stmt_categoria->execute([(int)$categoria, $id_empresa]);
			$exibir_resumo_tapioca = (in_array(strtolower(trim((string)$stmt_categoria->fetchColumn())), ['tapiocas doces', 'tapiocas salgadas'], true));
		}
		if ($exibir_resumo_tapioca) {
			$stmt_extras = $pdo->prepare("SELECT t.id AS id_temp, t.quantidade, t.valor_item, t.id_sabor, a.nome, a.tipo, a.valor AS valor_cadastro, p.nome AS nome_sabor
				FROM temp t
				JOIN adicionais_cat a ON a.id = t.id_item AND a.empresa = ?
				LEFT JOIN produtos p ON p.id = t.id_sabor
				WHERE t.carrinho = ? AND t.tabela = 'adicionais' AND t.empresa = ? ORDER BY t.id_sabor, a.nome");
			$stmt_extras->execute([$id_empresa, (int)$id, $id_empresa]);
			$extras_tapioca = $stmt_extras->fetchAll(PDO::FETCH_ASSOC);
			$total_extras_unidade = 0.0;
			foreach ($extras_tapioca as $extra) {
				$qtd_extra = max(0, (int)$extra['quantidade']);
				$tipo_extra = (string)($extra['tipo'] ?? 'adicional');
				$preco_extra = $tipo_extra === 'opcional' ? 0 : (float)$extra['valor_item'];
				if ($preco_extra <= 0 && $tipo_extra !== 'opcional') $preco_extra = (float)$extra['valor_cadastro'];
				$subtotal_extra = $qtd_extra * $preco_extra;
				$total_extras_unidade += $subtotal_extra;
				$nome_extra = htmlspecialchars((string)$extra['nome'], ENT_QUOTES, 'UTF-8');
				$nome_sabor_extra = htmlspecialchars((string)$extra['nome_sabor'], ENT_QUOTES, 'UTF-8');
				$texto_sabor = $nome_sabor_extra !== '' ? '<small class="text-muted"> · ' . $nome_sabor_extra . '</small>' : '';
				$valor_extra_formatado = number_format($subtotal_extra * (float)$quantidade, 2, ',', '.');
				$id_extra = (int)$extra['id_temp'];
				$botao_remover_extra = '<button type="button" class="btn btn-link p-1 ms-2 text-danger"'
					. ' style="min-width:36px;min-height:36px"'
					. ' aria-label="Remover ' . $nome_extra . ' do pedido" title="Remover apenas este adicional"'
					. ' onclick="removerAdicionalResumo(' . $id_extra . ',' . (int)$id . ')"><i class="bi bi-trash3"></i></button>';
				$valor_extra_com_acao = '<span class="d-inline-flex align-items-center justify-content-end"><strong>R$ ' . $valor_extra_formatado . '</strong>' . $botao_remover_extra . '</span>';
				if ($tipo_extra === 'opcional') {
					$resumo_opcionais_tapioca .= '<div class="bc-linha-extra d-flex justify-content-between gap-2 py-1" style="font-size:13px"><span><i class="bi bi-dash-circle text-danger"></i> Sem ' . $nome_extra . $texto_sabor . '</span><span class="d-inline-flex align-items-center"><strong>Sem custo</strong>' . $botao_remover_extra . '</span></div>';
				} elseif ($tipo_extra === 'proteina') {
					$resumo_proteinas_tapioca .= '<div class="bc-linha-extra d-flex justify-content-between gap-2 py-1" style="font-size:13px"><span><i class="bi bi-plus-circle-fill text-success"></i> ' . $qtd_extra . 'x ' . $nome_extra . $texto_sabor . '</span>' . $valor_extra_com_acao . '</div>';
				} else {
					$resumo_adicionais_tapioca .= '<div class="bc-linha-extra d-flex justify-content-between gap-2 py-1" style="font-size:13px"><span><i class="bi bi-plus-circle-fill text-success"></i> ' . $qtd_extra . 'x ' . $nome_extra . $texto_sabor . '</span>' . $valor_extra_com_acao . '</div>';
				}
			}
			$valor_base_total = max(0, (float)$total_item - $total_extras_unidade * (float)$quantidade);
			$valor_base_formatado = number_format($valor_base_total, 2, ',', '.');
			$valor_extras_formatado = number_format($total_extras_unidade * (float)$quantidade, 2, ',', '.');
			$observacao_tapioca = trim((string)$obs);
			$resumo_observacao_tapioca = '';
			if ($observacao_tapioca !== '') {
				$resumo_observacao_tapioca = '<div class="mt-2 pt-2" style="border-top:1px solid #e9d5a7;font-size:13px">'
					. '<div style="font-weight:700;margin-bottom:4px"><i class="bi bi-chat-left-text"></i> Observação</div>'
					. '<div style="white-space:pre-wrap;overflow-wrap:anywhere;color:#555">' . htmlspecialchars($observacao_tapioca, ENT_QUOTES, 'UTF-8') . '</div></div>';
			}
			$resumo_preco_tapioca = '<div class="bc-resumo-tapioca mt-3 p-3" style="background:#fff8e8;border-radius:12px;border:1px solid #f5e4ba">'
				. '<div class="d-flex justify-content-between gap-2 pb-2" style="font-size:14px"><span>🫓 Tapioca (' . htmlspecialchars((string)$quantidade, ENT_QUOTES, 'UTF-8') . ' un.)</span><strong>R$ ' . $valor_base_formatado . '</strong></div>'
				. ($resumo_adicionais_tapioca !== '' ? '<div class="fw-bold mt-2">Adicionais</div>' . $resumo_adicionais_tapioca : '')
				. ($resumo_proteinas_tapioca !== '' ? '<div class="fw-bold mt-2">Proteínas</div>' . $resumo_proteinas_tapioca : '')
				. ($resumo_opcionais_tapioca !== '' ? '<div class="fw-bold mt-2">Retirar do preparo</div>' . $resumo_opcionais_tapioca : '')
				. $resumo_observacao_tapioca
				. '<div class="d-flex justify-content-between gap-2 pt-2 mt-2" style="border-top:1px solid #e9d5a7;font-size:13px"><span>Subtotal dos adicionais</span><strong>R$ ' . $valor_extras_formatado . '</strong></div>'
				. '</div>';
		}

		$ocultar_quantidades = '';
			$sigla_unidade = '';
			if($nome_unidade == 'Quilogramas' or $nome_unidade == 'Quilo' or $nome_unidade == 'Quilograma' or $nome_unidade == 'KG'){
				$sigla_unidade = ' (KG)';
				$ocultar_quantidades = 'ocultar';
			}

			if($nome_unidade == 'Metros' or $nome_unidade == 'Metro' or $nome_unidade == 'M' or $nome_unidade == 'm'){
				$sigla_unidade = ' (m)';
				$ocultar_quantidades = 'ocultar';
			}

			if ($exibir_resumo_tapioca) {
				$sigla_unidade = '';
				$ocultar_quantidades = '';
			}

			if($nome_unidade == 'Litro' or $nome_unidade == 'Litros' or $nome_unidade == 'L'){
				$sigla_unidade = ' (L)';
				$ocultar_quantidades = 'ocultar';
			}

			//tratamento separa string
			$qt = explode(".", $quantidade);
			if($qt[1] > 0){
				$quantidadeF = $quantidade;		
			}else{
				$quantidadeF = $qt[0];
			}


		if ($obs == '') {
			$classe_obs = 'text-warning';
		} else {
			$classe_obs = 'text-danger';
		}

		

		if($obs == ''){
			$classe_obs = 'text-warning';
		}else{
			$classe_obs = 'text-danger';
		}

		$classe_borda = 'ocultar';
		if($sabores > 0){			
			$nome_produto = $nome_produto_tab;
			$classe_borda = '';
		}


		$query8 =$pdo->query("SELECT * FROM bordas where id = '$borda'");
		$res8 = $query8->fetchAll(PDO::FETCH_ASSOC);
		$total_reg8 = @count($res8);
		if($total_reg8 > 0){
		$nome_borda = ' - '.$res8[0]['nome'];
		}else{
			$nome_borda = '';
		}


		$query2 = $pdo->query("SELECT * FROM temp where carrinho = '$id' and empresa = '$id_empresa' and tabela = 'Variação' order by id asc limit 1");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		$id_do_item = @$res2[0]['id_item'];

		$query2 = $pdo->query("SELECT * FROM itens_grade where id = '$id_do_item'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		if(@$res2[0]['texto'] != ""){
			$sigla_grade = '<small> ('.@$res2[0]['texto'].')</small>';
		}else{
			$sigla_grade = '';
		}


		if($id_mesa > 0){
			$ocultar_excluir = 'ocultar';
		}else{
			$ocultar_excluir = '';
		}
		





$foto_produto_url = '/media-delivery.php?tipo=produtos&amp;arquivo=' . rawurlencode((string)$foto_produto);
echo <<<HTML

		
		<li class="list-group-item mb-1" style="border:  solid 1px #ababab; border-radius: 10px; box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<img class="bc-cart-product-photo" src="{$foto_produto_url}" width="30px" alt="">		    	
		<span class="nome-produto"><b>{$nome_produto} {$sigla_variacao} {$sigla_grade}</b></span>
		<span class="{$classe_borda}" style="font-size:11px; color:#450703"><b> {$nome_borda}</b></span>

HTML;

$query2 = $pdo->query("SELECT * FROM temp where carrinho = '$id' and empresa = '$id_empresa' and tabela = 'ingredientes'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		$total_reg2 = @count($res2);
		if($total_reg2 > 0){

		for($i2=0; $i2 < $total_reg2; $i2++){
			foreach ($res2[$i2] as $key => $value){}
				$id_item = $res2[$i2]['id_item'];

			$query3 =$pdo->query("SELECT * FROM ingredientes where id = '$id_item'");
			$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
			$nome_ingrediente = 'Sem '.$res3[0]['nome'];
			if($i2 < ($total_reg2 - 1) ){
				$nome_ingrediente = $nome_ingrediente. ', ';
			}

echo '<span class="text-danger ingredientes">'.$nome_ingrediente.'</span>';

}
}


$query5 = $pdo->query("SELECT * FROM temp where carrinho = '$id' and empresa = '$id_empresa' and tabela = 'adicionais'");
		$res5 = $query5->fetchAll(PDO::FETCH_ASSOC);
		$total_reg5 = @count($res5);
		if($total_reg5 > 0){
			$classe_adc = $exibir_resumo_tapioca ? 'ocultar' : '';
		}else{
			$classe_adc = 'ocultar';
		}

$query5 = $pdo->query("SELECT * FROM temp where carrinho = '$id' and empresa = '$id_empresa' and tabela != 'adicionais'");
		$res5 = $query5->fetchAll(PDO::FETCH_ASSOC);
		$total_reg5 = @count($res5);
		if($total_reg5 > 0){
			$classe_grade = '';
		}else{
			$classe_grade = 'ocultar';
		}

echo <<<HTML


			
			<a href="javascript:void(0)" onclick="excluir('{$id}')" class="link-neutro {$ocultar_excluir}" title="Remover produto" aria-label="Remover produto"><i class="bi bi-trash3 direita" style="color:#a85b24;font-size:19px;"></i></a>

			<div id="popup-excluir{$id}" class="overlay-excluir" role="dialog" aria-modal="true" aria-labelledby="titulo-excluir-{$id}" style="position:fixed;inset:0;z-index:100005;background:rgba(53,33,20,.52);align-items:center;justify-content:center;padding:18px;">
				<div class="popup" style="position:relative;width:100%;max-width:390px;margin:auto;top:auto;left:auto;transform:none;background:#fffdf9;border:1px solid #efddc9;border-radius:20px;padding:28px 22px;box-shadow:0 18px 55px rgba(78,43,20,.18);text-align:center;color:#503827;">
					<button type="button" onclick="fecharExcluir('{$id}')" aria-label="Fechar aviso" style="position:absolute;right:14px;top:10px;border:0;background:transparent;color:#82451f;font-size:27px;line-height:1;cursor:pointer;">&times;</button>
					<div aria-hidden="true" style="width:58px;height:58px;margin:4px auto 16px;border-radius:50%;background:#fff2e4;color:#a85b24;display:flex;align-items:center;justify-content:center;font-size:27px;"><i class="bi bi-trash3"></i></div>
					<h3 id="titulo-excluir-{$id}" style="font-size:22px;font-weight:750;color:#753d1e;margin:0 0 10px;">Remover este produto?</h3>
					<p style="font-size:15px;color:#80634e;line-height:1.5;margin:0 0 22px;">O produto será retirado do seu carrinho.</p>
					<div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;">
						<button type="button" onclick="fecharExcluir('{$id}')" style="flex:1 1 125px;min-height:46px;border:1px solid #e8c9a9;border-radius:11px;background:#fff2e4;color:#82451f;font-weight:700;cursor:pointer;">Cancelar</button>
						<button type="button" onclick="excluirCarrinho('{$id}', '{$id_sabor}')" style="flex:1 1 125px;min-height:46px;border:1px solid #a85b24;border-radius:11px;background:#a85b24;color:#fff;font-weight:750;cursor:pointer;">Sim, remover</button>
					</div>
				</div>
			</div>	


			
			<div class="carrinho-qtd">

			<div class="itens-carrinho-qtd">
				<a title="Observações do item" class="link-neutro" href="javascript:void(0)" onclick="obs('{$nome_produto}', '{$obs}', '{$id}')"><i class="bi bi-chat-left-text {$classe_obs}"></i></a>
			</div>

			<div class="itens-carrinho-qtd-adc {$classe_adc}">
				<a title="Ver Adicionais" class="link-neutro" href="javascript:void(0)" onclick="adicionais('{$nome_produto}', '{$id}', '{$id_sabor}', '{$categoria}')"><i class="bi  bi-plus text-primary"></i><small><small>Adc</small></small></a>
			</div>

			<div class="itens-carrinho-qtd-adc {$classe_grade}">
				<a title="Ver Opcionais" class="link-neutro" href="javascript:void(0)" onclick="grades('{$nome_produto}', '{$id}', '{$produto}')"><i class="bi  bi-plus text-primary"></i><small><small>Opções</small></small></a>
			</div>

			<a href="javascript:void(0)" onclick="mudarQuant('{$id}', '{$quantidade}', 'menos')" class="link-neutro">
			<div class="menos-mais">
			-
			</div>
			</a>


			<div class="qtd-item-carrinho">
			<span id="quant"><span class="">{$quantidadeF} {$sigla_unidade} </span></span>
			</div>


			<a href="javascript:void(0)" onclick="mudarQuant('{$id}', '{$quantidade}', 'mais')" class="link-neutro">
			<div class="menos-mais">
			+
			</div>
			</a>


			<div class="valor-carrinho-it">
			<small><b>R$ {$total_itemF}</b></small>
			</div>

			</div>
			{$resumo_preco_tapioca}

			</li>

HTML;

		} 

	}else{
		// Mostra um estado vazio amigavel, sem redirecionamento inesperado.
		$link_cardapio = 'site/' . rawurlencode((string)$url_site);
		echo '<div class="bc-carrinho-vazio text-center" data-carrinho-vazio="1" role="status" style="padding:30px 18px!important;max-width:560px;width:100%;margin:0 auto">'
			. '<i class="bi bi-bag-x" aria-hidden="true" style="display:block;font-size:48px;color:#a85b24;margin-bottom:10px"></i>'
			. '<h2 style="font-size:21px;font-weight:750;color:#753d1e">Seu carrinho está vazio</h2>'
			. '<p style="color:#795a43;margin:12px 0 22px">' . ((strtolower(trim((string)($url_site ?? $_SESSION['url_site'] ?? ''), '/')) === 'atacadaodascarnes') ? 'Escolha um produto do catálogo para começar seu pedido.' : 'Escolha uma tapioca ou outro produto do cardápio para começar seu pedido.') . '</p>'
			. '<a class="btn btn-warning" href="' . htmlspecialchars($link_cardapio, ENT_QUOTES, 'UTF-8') . '" style="display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:46px"><i class="bi bi-arrow-left"></i> ' . ((strtolower(trim((string)($url_site ?? $_SESSION['url_site'] ?? ''), '/')) === 'atacadaodascarnes') ? 'Voltar ao catálogo' : 'Voltar ao cardápio') . '</a>'
			. '</div>';
	}


	?>

	<style>
/* Organiza nomes, valores e controles dos extras sem mudar o calculo. */
.bc-resumo-tapioca .bc-linha-extra{align-items:center;min-width:0}
.bc-resumo-tapioca .bc-linha-extra>span:first-child{flex:1 1 auto;min-width:0;overflow-wrap:anywhere;padding-right:8px}
.bc-resumo-tapioca .bc-linha-extra>span:last-child{flex:0 0 auto;gap:5px;font-variant-numeric:tabular-nums}
.bc-resumo-tapioca .bc-linha-extra button{display:inline-flex;align-items:center;justify-content:center;border-radius:9px}
.bc-resumo-tapioca .bc-linha-extra button:focus-visible{outline:2px solid #a85b24;outline-offset:2px}
@media(max-width:575px){
 .bc-resumo-tapioca{padding:12px!important}
 .bc-resumo-tapioca .bc-linha-extra{gap:6px!important}
 .bc-resumo-tapioca .bc-linha-extra>span:first-child{font-size:12px;line-height:1.4}
 .bc-resumo-tapioca .bc-linha-extra>span:last-child{font-size:12px}
 .bc-resumo-tapioca .bc-linha-extra button{margin-left:2px!important;min-width:40px!important;min-height:40px!important}
}
</style>

	<script type="text/javascript">
		$("#total-do-pedido").text("<?=$total_carrinhoF?>");
		var id_mesa = "<?=$id_mesa?>";

		

		// Impede cliques repetidos enquanto uma alteracao do item esta em andamento.
		var operacoesCarrinhoPendentes = {};
		function mudarQuant(id, quantidade, acao){
			if(id_mesa > 0){
				alert('Você não pode alterar a quantidade!');
				return;
			}
			if(operacoesCarrinhoPendentes[id])return;
			if(acao == 'menos' && Number(quantidade) <= 1){
				excluir(id);
				return;
			}
			operacoesCarrinhoPendentes[id] = true;
			$.ajax({
				url: 'js/ajax/mudar-quant-carrinho.php',
				method: 'POST',
				data: {id: id, quantidade: quantidade, acao: acao},
				dataType: 'text',
				success: function(mensagem){
					if(mensagem.trim() !== 'Alterado com Sucesso'){
						alert(mensagem || 'Não foi possível alterar a quantidade.');
					}
					listarCarrinho();
				},
				error: function(){
					alert('Falha de conexão ao alterar a quantidade. Tente novamente.');
				},
				complete: function(){
					delete operacoesCarrinhoPendentes[id];
				}
			});
		}

		function excluirCarrinho(id, id_sabor){
			if(id_mesa > 0){
				alert('Você não pode alterar a quantidade!');
				return;
			}
			if(operacoesCarrinhoPendentes[id])return;
			operacoesCarrinhoPendentes[id] = true;
			$.ajax({
				url: 'js/ajax/excluir-carrinho.php',
				method: 'POST',
				data: {id: id, id_sabor: id_sabor},
				dataType: 'text',
				success: function(mensagem){
					if(mensagem.trim() === 'Excluido com Sucesso'){
						fecharExcluir(id);
						listarCarrinho();
					}else{
						alert(mensagem || 'Não foi possível remover o produto.');
					}
				},
				error: function(){
					alert('Falha de conexão ao remover o produto. Tente novamente.');
				},
				complete: function(){
					delete operacoesCarrinhoPendentes[id];
				}
			});
		}

		function removerAdicionalResumo(idTemp, idCarrinho){
			if(id_mesa > 0){
				alert('Você não pode alterar os adicionais deste pedido.');
				return;
			}
			var chave = 'adicional-' + idTemp;
			if(operacoesCarrinhoPendentes[chave])return;
			// Evita remover um extra por toque acidental, sem excluir a tapioca.
			if(typeof Swal !== 'undefined' && typeof Swal.fire === 'function'){
				Swal.fire({
					title: 'Remover este adicional?',
					text: 'A tapioca e os demais adicionais serão mantidos.',
					icon: 'question',
					showCancelButton: true,
					confirmButtonText: 'Sim, remover',
					cancelButtonText: 'Cancelar',
					confirmButtonColor: '#a85b24',
					reverseButtons: true
				}).then(function(resultado){
					if(resultado.isConfirmed)executarRemocaoAdicionalResumo(idTemp,idCarrinho);
				});
			}else if(window.confirm('Remover apenas este adicional? A tapioca será mantida.')){
				executarRemocaoAdicionalResumo(idTemp,idCarrinho);
			}
		}

		function executarRemocaoAdicionalResumo(idTemp,idCarrinho){
			var chave = 'adicional-' + idTemp;
			if(operacoesCarrinhoPendentes[chave])return;
			operacoesCarrinhoPendentes[chave] = true;
			var botao = $('#listar-itens-carrinho button[onclick="removerAdicionalResumo(' + idTemp + ',' + idCarrinho + ')"]');
			botao.prop('disabled',true).attr('aria-busy','true');
			$.ajax({
				url: 'js/ajax/excluir-adicionais.php',
				method: 'POST',
				data: {id: idTemp, carrinho: idCarrinho},
				dataType: 'text',
				success: function(mensagem){
					if(mensagem.trim() === 'Excluido com Sucesso'){
						listarCarrinho();
					}else{
						alert(mensagem || 'Não foi possível remover o adicional.');
					}
				},
				error: function(){
					alert('Falha de conexão ao remover o adicional. Tente novamente.');
				},
				complete: function(){
					delete operacoesCarrinhoPendentes[chave];
					botao.prop('disabled',false).removeAttr('aria-busy');
				}
			});
		}

		function excluir(id){
			var popup = 'popup-excluir' + id;
			var elemento = document.getElementById(popup);
			if(!elemento)return;
			elemento.style.display = 'flex';
			var cancelar = elemento.querySelector('button[onclick*="fecharExcluir"]');
			if(cancelar)cancelar.focus();
		}

		function fecharExcluir(id){
			var popup = 'popup-excluir' + id;
			var elemento = document.getElementById(popup);
			if(elemento)elemento.style.display = 'none';
		}

		function obs(nome, obs, id){
			$('#obs').val('');
			$("#nome_item").text(nome)
			$("#obs").val(obs)
			$("#id_obs").val(id)
			 var myModal = new bootstrap.Modal(document.getElementById('modalObs'), {
        		//backdrop: 'static',
    		});
   			 myModal.show();

		}


		function adicionais(nome, id, id_sabor, cat){			
			$("#nome_item_adc").text(nome)			
			listarAdicionais(id, id_sabor, cat);

			var myModal = new bootstrap.Modal(document.getElementById('modalAdc'), {
        		//backdrop: 'static',
    		});
   			 myModal.show();			 

		}

		function listarAdicionais(id, id_sabor, cat){

			$.ajax({
         url: 'js/ajax/listar-adc-carrinho.php',
        method: 'POST',
        data: {id, id_sabor, cat},
        dataType: "html",

        success:function(result){
            $("#listar-adc-carrinho").html(result);
           
        }
    });

			

		}



		function grades(nome, id, produto){			
			$("#nome_item_grade").text(nome)			
			listarGrades(id, produto);

			var myModal = new bootstrap.Modal(document.getElementById('modalGrades'), {
        		//backdrop: 'static',
    		});
   			 myModal.show();			 

		}



		function listarGrades(id, produto){

			$.ajax({
         url: 'js/ajax/listar-grades-carrinho.php',
        method: 'POST',
        data: {id, produto},
        dataType: "html",

        success:function(result){
            $("#listar-grade-carrinho").html(result);
           
        }
    });

			

		}


	</script>