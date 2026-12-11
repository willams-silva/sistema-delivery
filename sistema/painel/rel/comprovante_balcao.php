<?php
@session_start();
$id_empresa = $_SESSION['empresa'];
include('../../conexao.php');
require_once("../buscar_config.php");
include('data_formatada.php');

$id = $_GET['id'];

//BUSCAR AS INFORMAÇÕES DO PEDIDO
$query = $pdo->query("SELECT * from vendas where id = '$id' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);

$id = $res[0]['id'];
$cliente = $res[0]['cliente'];
$valor = $res[0]['valor'];
$total_pago = $res[0]['total_pago'];
$troco = $res[0]['troco'];
$data = $res[0]['data'];
$hora = $res[0]['hora'];
$status = $res[0]['status'];
$pago = $res[0]['pago'];
$obs = $res[0]['obs'];
$taxa_entrega = $res[0]['taxa_entrega'];
$tipo_pgto = $res[0]['tipo_pgto'];
$usuario_baixa = $res[0]['usuario_baixa'];
$entrega = $res[0]['entrega'];
$mesa = $res[0]['mesa'];
$nome_cliente_ped = $res[0]['nome_cliente'];
$cupom = $res[0]['cupom'];
$n_pedido = $res[0]['pedido'];
$taxa_extra_pedido = $res[0]['taxa_extra_pedido'];

if($taxa_entrega > 0){
	$entrega = 'Delivery';
}

$cupomF = number_format($cupom, 2, ',', '.');
$valorF = number_format($valor, 2, ',', '.');
$total_pagoF = number_format($total_pago, 2, ',', '.');
$trocoF = number_format($troco, 2, ',', '.');
$taxa_entregaF = number_format($taxa_entrega, 2, ',', '.');
$taxa_extra_pedidoF = number_format($taxa_extra_pedido, 2, ',', '.');
$dataF = implode('/', array_reverse(explode('-', $data)));
//$horaF = date("H:i", strtotime($hora));	

$valor_dos_itens = $valor - $taxa_entrega + $cupom - $taxa_extra_pedido;
$valor_dos_itensF = number_format($valor_dos_itens, 2, ',', '.');

$hora_pedido = date('H:i', strtotime("+$previsao_entrega minutes", strtotime($hora)));
// Parcelas reais da venda: o PDV registra cada forma em receber.
$pagamentosComprovante = [];
try {
    $stPag = $pdo->prepare("SELECT f.nome AS forma, r.valor, r.pago FROM receber r LEFT JOIN formas_pgto f ON f.id=r.forma_pgto AND f.empresa=r.empresa WHERE r.venda_id=:venda AND r.empresa=:empresa AND r.referencia='Venda' AND r.tipo='Balcão' ORDER BY r.id ASC");
    $stPag->execute([':venda'=>(int)$id, ':empresa'=>(int)$id_empresa]);
    $pagamentosComprovante = $stPag->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // Comprovantes antigos continuam exibindo a forma gravada em vendas.
}


$query2 = $pdo->query("SELECT * FROM clientes where id = '$cliente'");
$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
$total_reg2 = @count($res2);
if ($total_reg2 > 0) {
	$nome_cliente = @$res2[0]['nome'] . ' Tel: ' . @$res2[0]['telefone'];
	$telefone_cliente = @$res2[0]['telefone'];
	$rua_cliente = @$res2[0]['endereco'];
	$numero_cliente = @$res2[0]['numero'];
	$complemento_cliente = @$res2[0]['complemento'];
	$referencia_cliente = @$res2[0]['referencia'];
	$bairro_cliente = @$res2[0]['bairro'];
	$cidade_cliente = @$res2[0]['cidade'];
} else {

	if ($mesa != '0' and $mesa != '') {
		$nome_cliente = 'Mesa: ' . $mesa;
	} else {
		$nome_cliente = $nome_cliente_ped;
	}

	if ($nome_cliente_ped != "") {
		$nome_cliente = $nome_cliente_ped;
	}

	$telefone_cliente = '';
	$rua_cliente = '';
	$numero_cliente = '';
	$complemento_cliente = '';
	$referencia_cliente = '';
	$bairro_cliente = '';
	$cidade_cliente = '';
}

if ($entrega == 'Retirar') {
	$entrega = 'Retirar no Local';
}

if ($entrega == 'Consumir Local') {
	$entrega = 'Consumir no Local';
}


?>

<script src="//cdnjs.cloudflare.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>

<?php if (@$impressao_automatica != 'Não') { ?>
	<script type="text/javascript">
		$(document).ready(function() {
			window.print();
			window.close();
		});
	</script>
<?php } ?>

<!-- CSS only -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.0-beta1/dist/css/bootstrap.min.css" rel="stylesheet"
	integrity="sha384-0evHe/X+R7YkIZDRvuzKMRqM+OrBnVFBL6DOitfPri4tjfHxaWutUpFmBp4vmVor" crossorigin="anonymous">

<style type="text/css">
	* {
		margin: 0px;

		/*Espaçamento da margem da esquerda e da Direita*/
		padding: 0px;
		background-color: #ffffff;


	}

	.text {
		&-center {
			text-align: center;
		}
	}

	.printer-ticket {
		display: table !important;
		width: 100%;

		/*largura do Campos que vai os textos*/
		max-width: 400px;
		font-weight: light;
		line-height: 1.3em;

		/*Espaçamento da margem da esquerda e da Direita*/
		padding: 0px;
		font-family: TimesNewRoman, Geneva, sans-serif;

		/*tamanho da Fonte do Texto*/
		font-size:
			<?php echo $fonte_comprovante ?>px;



	}

	.th {
		font-weight: inherit;
		/*Espaçamento entre as uma linha para outra*/
		padding: 5px;
		text-align: center;
		/*largura dos tracinhos entre as linhas*/
		border-bottom: 1px dashed #000000;
	}

	.itens {
		font-weight: inherit;
		/*Espaçamento entre as uma linha para outra*/
		padding: 5px;

	}

	.valores {
		font-weight: inherit;
		/*Espaçamento entre as uma linha para outra*/
		padding: 2px 5px;

	}


	.cor {
		color: #000000;
	}


	.title {
		font-size: 12px;
		text-transform: uppercase;
		font-weight: bold;
	}

	/*margem Superior entre as Linhas*/
	.margem-superior {
		padding-top: 5px;
	}


	}
</style>



<div class="printer-ticket">
	<div align="center">
		<td>
			<img style="margin: 12px; margin-left: 50px;" id="imag" src="<?php echo $url_sistema ?>sistema/img/<?php echo $logo_sistema ?>"
				width="110px">
		</td>
	</div>

	<div class="th">
		<?php echo $endereco_sistema ?> <br />
		<small>Contato: <?php echo $telefone_sistema ?>
			<?php if ($cnpj_sistema != "") {
				echo ' / CNPJ ' . @$cnpj_sistema;
			} ?>
		</small>
	</div>



	<div class="th">
		<?php if ($mesa != "" && $mesa != "0") {
			echo '<b>Mesa: ' . $mesa . ' </b> / ';
		} ?>
		Cliente <?php echo $nome_cliente ?>
		<br>
		Pedido: <b><?php echo $n_pedido ?></b> - Data: <?php echo $dataF ?> Hora: <?php echo $hora ?>
	</div>

	<div class="th title">Comprovante de Venda</div>

	<div class="th">CUPOM NÃO FISCAL</div>

	<?php

	$nome_produto2 = '';
	$res = $pdo->query("SELECT * from carrinho where pedido = '$id' order by id asc");
	$dados = $res->fetchAll(PDO::FETCH_ASSOC);
	$linhas = count($dados);

	$sub_tot = 0;
	for ($i = 0; $i < count($dados); $i++) {
		foreach ($dados[$i] as $key => $value) {
		}
		$id_carrinho = $dados[$i]['id'];
		$id_produto = $dados[$i]['produto'];
		$quantidade = $dados[$i]['quantidade'];
		$total_item = $dados[$i]['total_item'];
		$obs_item = $dados[$i]['obs'];
		$item = $dados[$i]['item'];
		$variacao = $dados[$i]['variacao'];
		$nome_produto_tab = $dados[$i]['nome_produto'];
		$sabores = $dados[$i]['sabores'];
		$borda = $dados[$i]['borda'];
		$categoria = $dados[$i]['categoria'];


		//tratamento separa string
	$qt = explode(".", $quantidade);
	if(isset($qt[1]) && (float)$qt[1] > 0){
		$quantidadeF = $quantidade;		
	}else{
		$quantidadeF = $qt[0];
	}

		$total_item = $total_item;


		$query2 = $pdo->query("SELECT * FROM variacoes where id = '$variacao'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		if (@count(@$res2) > 0) {
			$sigla_variacao = '(' . $res2[0]['sigla'] . ')';
		} else {
			$sigla_variacao = '';
		}

		$query2 = $pdo->query("SELECT * FROM temp where carrinho = '$id_carrinho' and tabela = 'Variação' order by id asc limit 1");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		$id_do_item = @$res2[0]['id_item'];

		$query2 = $pdo->query("SELECT * FROM itens_grade where id = '$id_do_item'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		if (@$res2[0]['texto'] != "") {
			$sigla_grade = @$res2[0]['texto'];
		} else {
			$sigla_grade = '';
		}

		$query2 = $pdo->query("SELECT * FROM produtos where id = '$id_produto'");
		$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
		if (@count(@$res2) > 0) {
			$nome_produto = $res2[0]['nome'];
			$foto_produto = $res2[0]['foto'];
			$unidade = $res2[0]['unidade'];

			$ocultar_quantidades = '';
	$sigla_unidade = '';

	$query3 = $pdo->query("SELECT * FROM unidade_medida where id = '$unidade'");
	$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
	if(@count($res3) > 0){
		$nome_unidade = $res3[0]['nome'];
	}else{
		$nome_unidade = 'Sem Unidade';
	}

	
	if($nome_unidade == 'Quilogramas' or $nome_unidade == 'Quilo' or $nome_unidade == 'Quilograma' or $nome_unidade == 'KG'){
		$sigla_unidade = ' (KG)';
		$ocultar_quantidades = 'ocultar';
	}

	if($nome_unidade == 'Metros' or $nome_unidade == 'Metro' or $nome_unidade == 'M' or $nome_unidade == 'm'){
		$sigla_unidade = ' (m)';
		$ocultar_quantidades = 'ocultar';
	}

	if($nome_unidade == 'Litro' or $nome_unidade == 'Litros' or $nome_unidade == 'L'){
		$sigla_unidade = ' (L)';
		$ocultar_quantidades = 'ocultar';
	}

		} else {
			$nome_produto = $nome_produto_tab;
			$foto_produto = "";
		}


        $ehTapioca = false;
        // A coluna carrinho.categoria pode estar vazia ou ter outro significado.
        // Priorizar a categoria real do produto.
        $stCat = $pdo->prepare("SELECT cat.nome FROM produtos p JOIN categorias cat ON cat.id=p.categoria AND cat.empresa=p.empresa WHERE p.id=? AND p.empresa=? LIMIT 1");
        $stCat->execute([(int)$id_produto,(int)$id_empresa]);
        $nomeCategoriaProduto = (string)$stCat->fetchColumn();
        if ($nomeCategoriaProduto === '' && $categoria) {
            $stCat = $pdo->prepare("SELECT nome FROM categorias WHERE id=? AND empresa=? LIMIT 1");
            $stCat->execute([(int)$categoria,(int)$id_empresa]);
            $nomeCategoriaProduto = (string)$stCat->fetchColumn();
        }
        $ehTapioca = mb_stripos($nomeCategoriaProduto,'tapioca') !== false;
        if ($ehTapioca) $sigla_unidade = ' (Un.)';
        $tabela_ad = 'adicionais';
        if ($sabores > 0) {
            $nome_produto = $nome_produto_tab;
            $tabela_ad = 'adicionais_cat';
        }
        // PDV guarda adicionais de tapioca em temp com tabela='adicionais',
        // mas seus IDs pertencem ao catalogo adicionais_cat.
        if ($ehTapioca) $tabela_ad = 'adicionais_cat';
        $stExtras = $pdo->prepare("SELECT t.id_item,t.quantidade,t.valor_item,a.nome FROM temp t LEFT JOIN adicionais_cat a ON a.id=t.id_item AND a.empresa=t.empresa WHERE t.carrinho=? AND t.empresa=? AND t.tabela='adicionais' ORDER BY t.id");
        $stExtras->execute([(int)$id_carrinho,(int)$id_empresa]);
        $extrasComprovante = $ehTapioca ? $stExtras->fetchAll(PDO::FETCH_ASSOC) : [];
        $totalExtrasUnidade = 0;
        foreach ($extrasComprovante as $extra) $totalExtrasUnidade += (float)$extra['quantidade'] * (float)$extra['valor_item'];
        $quantidadeNumerica = max(0.0001,(float)$quantidade);
        $precoBaseUnidade = max(0,round((float)$total_item/$quantidadeNumerica-$totalExtrasUnidade,2));


		$nome_borda = '';
		if ($borda != "") {
			$query8 = $pdo->query("SELECT * FROM bordas where id = '$borda'");
			$res8 = $query8->fetchAll(PDO::FETCH_ASSOC);
			$total_reg8 = @count($res8);
			if ($total_reg8 > 0) {
				$nome_borda = $res8[0]['nome'];
			} else {
				$nome_borda = 'Sem Borda';
			}
		}





	?>

		<div class="row itens">

			<div align="left" class="col-9"> <?php echo $quantidadeF ?> <?php echo $sigla_unidade ?> - <?php echo $nome_produto ?>
				<?php echo $sigla_variacao ?> <?php echo $sigla_grade ?>

			</div>

			<div align="right" class="col-3">
				R$ <?php
                        $valorLinha = $ehTapioca ? $precoBaseUnidade * (float)$quantidade : (float)$total_item;
						$total_itemF = number_format($valorLinha, 2, ',', '.');
						// $total = number_format( $cp1 , 2, ',', '.');
						echo $total_itemF;
						?>
			</div>



			<?php

			if ($sabores > 1) {
				echo '<span style="margin-left: 15px"><small><b>Atenção: </b>' . $sabores . ' Sabores</small></span><br>';
			}

			if ($nome_borda != '') {
				echo '<span style="margin-left: 15px"><small><b>Borda: </b>' . $nome_borda . '</small></span><br>';
			}


            if ($ehTapioca) {
                $st = $pdo->prepare("SELECT t.id_item,t.id_sabor,t.quantidade,t.valor_item,a.nome,a.tipo,p.nome AS sabor_nome FROM temp t LEFT JOIN adicionais_cat a ON a.id=t.id_item AND a.empresa=t.empresa LEFT JOIN produtos p ON p.id=t.id_sabor AND p.empresa=t.empresa WHERE t.carrinho=? AND t.empresa=? AND t.tabela='adicionais' ORDER BY t.id_sabor,t.id");
                $st->execute([(int)$id_carrinho,(int)$id_empresa]);
                $grupos = [];
                $nomesSabores = [];
                foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $extra) {
                    $sabor = (int)$extra['id_sabor'];
                    $nomesSabores[$sabor] = $extra['sabor_nome'] ?: '#'.$sabor;
                    $tipo = $extra['tipo'] ?: 'adicional';
                    $nome = $extra['nome'];
                    if (!$nome) {
                        $alt = $pdo->prepare("SELECT nome FROM adicionais WHERE id=? AND empresa=? LIMIT 1");
                        $alt->execute([$extra['id_item'],(int)$id_empresa]);
                        $nome = $alt->fetchColumn() ?: 'Adicional #'.$extra['id_item'];
                    }
                    $q = (float)$extra['quantidade'];
                    $valor = $q * (float)$extra['valor_item'] * (float)$quantidade;
                    $grupos[$sabor][$tipo][] = '('.$q.' por un.) '.$nome.' — R$ '.number_format($valor,2,',','.');
                }
                $rotulos = ['adicional'=>'Adicionais','opcional'=>'Opcionais','proteina'=>'Proteínas'];
                foreach ($grupos as $sabor=>$tipos) {
                    echo '<div style="margin-left:15px"><small>';
                    if ($sabor>0) echo '<b>Sabor: '.htmlspecialchars($nomesSabores[$sabor],ENT_QUOTES,'UTF-8').'</b><br>';
                    foreach ($tipos as $tipo=>$itens) {
                        echo '<b>'.htmlspecialchars($rotulos[$tipo] ?? 'Adicionais',ENT_QUOTES,'UTF-8').':</b><br>';
                        foreach ($itens as $linha) echo htmlspecialchars($linha,ENT_QUOTES,'UTF-8').'<br>';
                    }
                    echo '</small></div>';
                }
            } else {
			$query2 = $pdo->prepare("SELECT * FROM temp WHERE carrinho=? AND empresa=? AND tabela='adicionais' ORDER BY id ASC");
            $query2->execute([(int)$id_carrinho,(int)$id_empresa]);
			$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
			$total_reg2 = @count($res2);
			if ($total_reg2 > 0) {
				if ($total_reg2 > 1) {
					$texto_adicional = '(' . $total_reg2 . ') Tipos de Adicionais';
				} else {
					$texto_adicional = '(' . $total_reg2 . ') Tipo de Adicional';
				}
			?>

				<div align="left" style="margin-left: 15px">
					<small><b><?php echo $texto_adicional ?> : </b>
						<?php
						for ($i2 = 0; $i2 < $total_reg2; $i2++) {
							foreach ($res2[$i2] as $key => $value) {
							}
							$id_temp = $res2[$i2]['id'];
							$id_item = $res2[$i2]['id_item'];
							$quantidade_temp = $res2[$i2]['quantidade'];

							$query3 = $pdo->prepare("SELECT nome FROM {$tabela_ad} WHERE id=? AND empresa=? LIMIT 1");
                            $query3->execute([(int)$id_item,(int)$id_empresa]);
                            $nome_adc = trim((string)$query3->fetchColumn());
                            if ($nome_adc === '' && $tabela_ad === 'adicionais_cat') {
                                // Vendas antigas podem ter adicionais do catalogo geral.
                                $stAlternativo = $pdo->prepare("SELECT nome FROM adicionais WHERE id=? AND empresa=? LIMIT 1");
                                $stAlternativo->execute([(int)$id_item,(int)$id_empresa]);
                                $nome_adc = trim((string)$stAlternativo->fetchColumn());
                            }
                            if ($nome_adc === '' && $tabela_ad === 'adicionais') {
                                $stAlternativo = $pdo->prepare("SELECT nome FROM adicionais_cat WHERE id=? AND empresa=? LIMIT 1");
                                $stAlternativo->execute([(int)$id_item,(int)$id_empresa]);
                                $nome_adc = trim((string)$stAlternativo->fetchColumn());
                            }
                            if ($nome_adc === '') $nome_adc = 'Adicional #' . (int)$id_item;
							$precoAdicional = (float)($res2[$i2]['valor_item'] ?? 0) * (float)$quantidade_temp;
                            echo '(' . $quantidade_temp . ') ' . htmlspecialchars($nome_adc, ENT_QUOTES, 'UTF-8') . ' — R$ ' . number_format($precoAdicional,2,',','.');
							if ($i2 < ($total_reg2 - 1)) {
								echo ', ';
							}
						}
						?>
					</small>
				</div>

			<?php } ?>
            <?php } ?>







			<?php

			//percorrer as grades do produto
			$query20 = $pdo->query("SELECT * FROM grades where produto = '$id_produto' and tipo_item != 'Variação' order by posicao asc");
			$res20 = $query20->fetchAll(PDO::FETCH_ASSOC);
			$total_reg20 = @count($res20);
			if ($total_reg20 > 0) {
				for ($i20 = 0; $i20 < $total_reg20; $i20++) {
					$id_da_grade = $res20[$i20]['id'];
					$nome_da_grade = $res20[$i20]['nome_comprovante'];
					$tipo_item_grade = $res20[$i20]['tipo_item'];


					//buscar os itens selecionados pela grade
					$query2 = $pdo->query("SELECT * FROM temp where carrinho = '$id_carrinho' and grade = '$id_da_grade'");
					$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
					$total_reg2 = @count($res2);
					if ($total_reg2 > 0) {
						echo '<div>';
						echo '<b><small>' . $nome_da_grade . '</small></b>';;

						for ($i2 = 0; $i2 < $total_reg2; $i2++) {
							foreach ($res2[$i2] as $key => $value) {
							}
							$id_temp = $res2[$i2]['id'];
							$id_item = $res2[$i2]['id_item'];
							$tabela_item = $res2[$i2]['tabela'];
							$tipagem_item = $res2[$i2]['tipagem'];
							$grade_item = $res2[$i2]['grade'];

							if ($tipo_item_grade == 'Múltiplo') {
								$quant_item = '(' . $res2[$i2]['quantidade'] . ')';
							} else {
								$quant_item = '';
							}				



							$query3 = $pdo->query("SELECT * FROM itens_grade where id = '$id_item' order by posicao asc");
							$res3 = $query3->fetchAll(PDO::FETCH_ASSOC);
							$total_reg3 = @count($res3);
							$nome_item = isset($res3[0]['texto']) ? (string)$res3[0]['texto'] : '';
                            if ($nome_item === '') continue;
							if ($i2 < ($total_reg2 - 1)) {
								$nome_item .= ', ';
							}
							echo ' <i><small>' . $quant_item . $nome_item . '</i></small>';
						}

						echo '<br>';
						echo '</div>';
					}
				}
			}
			?>


			

		</div>


	<?php } ?>

	<div class="th" style="margin-bottom: 7px"></div>


	<?php if ($entrega == "Delivery") { ?>
		<div class="row valores">
			<div class="col-6">Total</div>
			<div class="col-6" align="right">R$ <?php echo @$valor_dos_itensF ?></div>
		</div>
	<?php } ?>

	<?php if ($taxa_entrega > 0) { ?>
		<div class="row valores">
			<div class="col-6">Frete</div>
			<div class="col-6" align="right">R$ <?php echo @$taxa_entregaF ?></div>
		</div>
	<?php } ?>


	<?php if ($taxa_extra_pedido > 0) { ?>
		<div class="row valores">
			<div class="col-6"><?php echo $titulo_taxa ?></div>
			<div class="col-6" align="right">R$ <?php echo @$taxa_extra_pedidoF ?></div>
		</div>
	<?php } ?>

	<?php if ($cupom > 0) { ?>
		<div class="row valores">
			<div class="col-6">Desconto</div>
			<div class="col-6" align="right">R$ <?php echo @$cupomF ?></div>
		</div>
	<?php } ?>

	<div class="row valores">
		<div class="col-6">SubTotal</div>
		<div class="col-6" align="right">R$ <b><?php echo @$valorF ?></b></div>
	</div>


	</tr>


	<?php if ($total_pago != $valor and $tipo_pgto == 'Dinheiro' and $troco > 0) { ?>
		<div class="row valores">
			<div class="col-6">Valor Recebido</div>
			<div class="col-6" align="right">R$ <?php echo @$total_pagoF ?></div>
		</div>
	<?php } ?>

	<?php if ($troco > 0) { ?>
		<div class="row valores">
			<div class="col-6">Troco</div>
			<div class="col-6" align="right">R$ <?php echo @$trocoF ?></div>
		</div>
	<?php } ?>

	<div class="th" style="margin-bottom: 7px"></div>

    <div class="row valores">
        <div class="col-6"><?php echo count($pagamentosComprovante) > 1 ? 'Pagamentos' : 'Forma de Pagamento' ?></div>
        <div class="col-6" align="right"><?php echo count($pagamentosComprovante) > 1 ? 'Dividido' : htmlspecialchars((string)$tipo_pgto, ENT_QUOTES, 'UTF-8') ?></div>
    </div>
	<?php if (count($pagamentosComprovante) > 0) { ?>
        <?php foreach ($pagamentosComprovante as $parcela) { ?>
        <div class="row valores">
            <div class="col-7"><?php echo htmlspecialchars((string)($parcela['forma'] ?: $tipo_pgto), ENT_QUOTES, 'UTF-8') ?><?php echo $parcela['pago'] === 'Não' ? ' (Pendente)' : '' ?></div>
            <div class="col-5" align="right">R$ <?php echo number_format((float)$parcela['valor'],2,',','.') ?></div>
        </div>
        <?php } ?>
    <?php } ?>

	<div class="row valores">
		<div class="col-6">Forma de Entrega</div>
		<div class="col-6" align="right"><?php echo @$entrega ?></div>
	</div>


	<div class="row valores">
		<div class="col-6">Está Pago</div>
		<div class="col-6" align="right"><b><?php echo @$pago ?></b></div>
	</div>

	<div class="th" style="margin-bottom: 10px"></div>


	<?php if ($entrega == "Delivery") { ?>
		<div class="valores" align="center">
			<b>Endereço para Entrega</b>
			<br>
			<?php echo $rua_cliente ?>, <?php echo $numero_cliente ?> <?php echo $complemento_cliente ?>
			<?php echo $bairro_cliente ?> <?php echo $cidade_cliente ?>
			<br>
			Ponto de Referencia: <b><?php echo $referencia_cliente ?></b>
		</div>
		<div class="th" style="margin-bottom: 10px"></div>
	<?php } ?>


	<?php if ($obs != "") { ?>
		<div class="valores" align="center">
			<b>Observações do Pedido</b>
			<br>
			<?php echo $obs ?>
		</div>
		<div class="th" style="margin-bottom: 10px"></div>
	<?php } ?>