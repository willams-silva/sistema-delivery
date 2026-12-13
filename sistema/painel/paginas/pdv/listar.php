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
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'pdv' LIMIT 1");
    $stmt->execute([$operador, $empresa]);
    if (!$stmt->fetchColumn()) { http_response_code(403); exit('Sem permissão para acessar o PDV'); }
}



$id_empresa=$empresa;
require_once("../../buscar_config.php");
$tabela = 'produtos';


$id = @$_POST['p1'];
$busca = @$_POST['p2'];

$id_cat = @$_POST['p1'];

$id = trim((string)$id);
$busca = trim((string)$busca);
$nome_cat = 'Todos os produtos';
if ($id !== '') {
    $stmtCategoria = $pdo->prepare("SELECT nome FROM categorias WHERE id = :id AND empresa = :empresa LIMIT 1");
    $stmtCategoria->execute([':id' => $id, ':empresa' => $id_empresa]);
    $nome_cat = $stmtCategoria->fetchColumn() ?: 'Produtos';
}
$sql = "SELECT p.* FROM produtos p INNER JOIN categorias c ON c.id = p.categoria AND c.empresa = p.empresa WHERE p.empresa = :empresa AND p.ativo = 'Sim' AND c.ativo = 'Sim' AND (p.estoque > 0 OR p.tem_estoque = 'Não')";
$params = [':empresa' => $id_empresa];
if ($busca !== '') {
    $sql .= " AND (p.nome LIKE :busca OR p.codigo = :codigo)";
    $params[':busca'] = '%' . $busca . '%';
    $params[':codigo'] = $busca;
} elseif ($id !== '') {
    $sql .= " AND p.categoria = :categoria";
    $params[':categoria'] = $id;
}
$sql .= " ORDER BY p.nome ASC";
$query = $pdo->prepare($sql);
$query->execute($params);

$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if($linhas > 0){
	for($i=0; $i<$linhas; $i++){
	$id = $res[$i]['id'];
	$nome = $res[$i]['nome'];	
	$valor_venda = $res[$i]['valor_venda'];	
	$estoque = $res[$i]['estoque'];			
	$foto = $res[$i]['foto'];
	$codigo_produto = trim((string)($res[$i]['codigo'] ?? ''));
	$codigo_barras = trim((string)($res[$i]['codigo'] ?? ''));
	$codigo_barras_html = htmlspecialchars($codigo_barras, ENT_QUOTES, 'UTF-8');
	// Usar EAN somente em refrigerantes e água mineral com dígito verificador válido.
	$cat_barra = $pdo->prepare("SELECT nome FROM categorias WHERE id = :id AND empresa = :empresa LIMIT 1");
	$cat_barra->execute([':id' => $res[$i]['categoria'], ':empresa' => $id_empresa]);
	$nome_categoria_barra = mb_strtolower(trim((string)$cat_barra->fetchColumn()), 'UTF-8');
	$eh_bebida_ean = mb_strpos($nome_categoria_barra, 'refrigerante') !== false || mb_strpos($nome_categoria_barra, 'água mineral') !== false || mb_strpos($nome_categoria_barra, 'agua mineral') !== false;
	$formato_barra = 'CODE128';
	if ($eh_bebida_ean && preg_match('/^(?:[0-9]{8}|[0-9]{13})$/D', $codigo_barras)) {
		$digitos = str_split($codigo_barras);
		$soma = 0;
		for ($j = count($digitos) - 2, $peso = 3; $j >= 0; $j--, $peso = ($peso === 3 ? 1 : 3)) {
			$soma += (int)$digitos[$j] * $peso;
		}
		if (((10 - ($soma % 10)) % 10) === (int)end($digitos)) {
			$formato_barra = strlen($codigo_barras) === 8 ? 'EAN8' : 'EAN13';
		}
	}
	$codigo_barras_bloco = $codigo_barras !== '' ? '<div class="pdv-barcode-box"><svg class="pdv-barcode" width="100" height="30" viewBox="0 0 100 30" data-barcode="' . $codigo_barras_html . '" data-format="' . $formato_barra . '" aria-label="Código de barras ' . $codigo_barras_html . '"></svg><span class="pdv-barcode-number">' . $codigo_barras_html . '</span></div>' : '';

	$categoria = $res[$i]['categoria'];
	$unidade = $res[$i]['unidade'];
	$promocao = $res[$i]['promocao'];
	$valor_promocao = $res[$i]['val_promocional'];

	
	if($promocao == 'Sim' and $valor_promocao > 0){
		$valor_venda = $valor_promocao;
	}
	
	$tem_estoque = $res[$i]['tem_estoque'];
		
	$valor_vendaF = @number_format($valor_venda, 2, ',', '.'); 
	$nomeF = mb_strimwidth($nome, 0, 80, "..."); 

	if($estoque <= 0){
		$ocultar_card = 'ocultar';
	}else{
		$ocultar_card = '';
	}

	$query2 = $pdo->prepare("SELECT * FROM categorias WHERE id=? AND empresa=? ");
$query2->execute([$categoria,$empresa]);
	$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
	$cat_ativo = $res2[0]['ativo'];	

	$possui_estoque = '';
	if($tem_estoque == 'Não'){
		$possui_estoque = 'ocultar';
	}
	// Aviso visual para a operadora, sem bloquear a venda nem alterar estoque.
	// Limite apenas para produtos controlados e vendidos em unidades.
	$aviso_estoque = '';
	if ($tem_estoque === 'Sim' && is_numeric($estoque) && (float)$estoque > 0 && (float)$estoque <= 5) {
		$aviso_estoque = '<span class="pdv-low-stock-badge" title="Confira a disponibilidade antes de vender">Estoque baixo</span>';
	}


	//tratamento separa string
	$est = @explode(".", $estoque);
	if(@$est[1] > 0){
		$estoqueF = $estoque;		
	}else{
		$estoqueF = $est[0];
	}


	$query3 = $pdo->query("SELECT * FROM unidade_medida where id = '$unidade'");
	$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
	if(@count($res3) > 0){
		$nome_unidade = $res3[0]['nome'];
	}else{
		$nome_unidade = 'Sem Unidade';
	}

	$sigla_unidade = ' Itens';
	$estoque_unit = '';
	if($nome_unidade == 'Quilogramas' or $nome_unidade == 'Quilo' or $nome_unidade == 'Quilograma' or $nome_unidade == 'KG'){
		$sigla_unidade = ' (KG)';
		$estoque_unit = 'Não';
	}

	if($nome_unidade == 'Metros' or $nome_unidade == 'Metro' or $nome_unidade == 'M' or $nome_unidade == 'm'){
		$sigla_unidade = ' (m)';
		$estoque_unit = 'Não';
	}

	if($nome_unidade == 'Litro' or $nome_unidade == 'Litros' or $nome_unidade == 'L'){
		$sigla_unidade = ' (L)';
		$estoque_unit = 'Não';
	}

	// Tapiocas são vendidas por unidade no PDV, mesmo quando a unidade
	// cadastrada anteriormente foi KG. Não altera outras categorias.
	$nome_categoria_produto = trim((string)($res2[0]['nome'] ?? ''));
	if (mb_stripos($nome_categoria_produto, 'TAPIOCA') !== false) {
		$nome_unidade = 'Unidade';
		$sigla_unidade = ' Un.';
		$estoque_unit = 'Sim';
	}

	if($cat_ativo == 'Sim'){


		//verificar se o produto tem grade
					$query3 = $pdo->prepare("SELECT * FROM grades WHERE produto=? AND empresa=?  and ativo = 'Sim'");
$query3->execute([$id,$empresa]);
					$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
					$total_adc = @count($res3);
					if ($total_adc > 0) {
						$tem_grade = 'Sim';
					} else {
						$tem_grade = 'Não';
					}
	
echo <<<HTML


		 <!-- Produto 1 -->
		 <a href="#" onclick="addVenda('{$id}', '{$estoque_unit}', '{$nome}', '{$nome_unidade}', '$tem_grade')">	
			  <div class="product-card" data-id="{$id}" data-codigo="{$codigo_barras_html}" data-price="" data-stock="15">
			    <div class="card-image">
			      <img src="images/produtos/{$foto}" alt="{$nome}" class="w-full h-20 object-contain mx-auto">
			    </div>
			    <div class="card-content">
			      <h3 class="card-title">{$nomeF}</h3>
			      {$codigo_barras_bloco}
			      <p class="card-price">R$ {$valor_vendaF}</p>
			      <p class="card-stock " style="min-height:20px; display:flex; align-items:center; gap:6px; flex-wrap:wrap;"><span class="$possui_estoque">Estoque: ({$estoqueF}) {$sigla_unidade}</span>{$aviso_estoque}</p>
			      <button class="add-to-cart">
			        <i class="fas fa-plus text-xs"></i>
			      </button>
			    </div>
			  </div>
			</a>



HTML;
}
}
}else{
	echo '<p>Nenhum Produto Encontrado!</p>';
}
?>


<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script type="text/javascript">
	$(document).ready( function () {
		if (typeof JsBarcode === 'function') {
			document.querySelectorAll('#listar .pdv-barcode[data-barcode]').forEach(function(svg) {
				try {
					JsBarcode(svg, svg.getAttribute('data-barcode'), {format:svg.getAttribute('data-format') || 'CODE128', displayValue:false, height:30, width:1.1, margin:0});
				} catch(e) { svg.style.display = 'none'; }
			});
		}

		
	//campo buscar
	$('#nome_categoria').text('<?=$nome_cat?>')

	var busca = $('#txt_buscar').val();
	var id_cat = '<?=$id_cat?>';

	if(id_cat != ""){
		$('#txt_buscar').val('');
	}

	if(busca != ""){
		$('#area_cat').hide();
	}else{
		$('#area_cat').show();
	}

	});

	function produto(id, nome, valor, codigo){

		$('#mensagem').text('');
    	$('#titulo_inserir').text('Venda: '+nome);
    	
    	$('#id').val(id);     	
    	$('#quantidade').val('1');
    	$('#codigo').val(codigo);


    	
    	$('#modalForm').modal('show');
    	listarVendas();
	}

	function limparCampos(){
		setTimeout(function() {
					$('#txt_buscar').val('');
			        $('#txt_buscar').focus();

			    }, 100);


	}
</script>