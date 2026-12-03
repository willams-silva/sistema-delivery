<?php
@session_start();
require_once("cabecalho.php");

// Ícone automático para os adicionais da categoria.
function iconeAdicionalPizza($nome) {
    $nome_normalizado = mb_strtolower(trim((string) $nome), 'UTF-8');
    $nome_normalizado = strtr($nome_normalizado, [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c'
    ]);


    if (strpos($nome_normalizado, 'cebola') !== false) return '🧅';
    if (strpos($nome_normalizado, 'cenoura') !== false) return '🥕';
    if (strpos($nome_normalizado, 'beterraba') !== false) return '🫜';
    if (strpos($nome_normalizado, 'uva passa') !== false || strpos($nome_normalizado, 'uva-passa') !== false) return '🍇';
    if (strpos($nome_normalizado, 'oregano') !== false) return '🌿';
    if (strpos($nome_normalizado, 'manteiga') !== false) return '🧈';
    if (strpos($nome_normalizado, 'camarao') !== false) return '🍤';
    if (strpos($nome_normalizado, 'frango') !== false) return '🍗';
    if (strpos($nome_normalizado, 'queijo coalho') !== false || strpos($nome_normalizado, 'queijo ralado') !== false || strpos($nome_normalizado, 'queijo') !== false) return '🧀';
        if (strpos($nome_normalizado, 'tomate') !== false) return '🍅';
    if (strpos($nome_normalizado, 'passas') !== false) return '🍇';
    if (strpos($nome_normalizado, 'cheddar') !== false || strpos($nome_normalizado, 'catupiry') !== false) return '🧀';
    if (strpos($nome_normalizado, 'barbecue') !== false || strpos($nome_normalizado, 'barbecure') !== false || strpos($nome_normalizado, 'barbecue') !== false) return '🍖';
    if (strpos($nome_normalizado, 'charque') !== false || strpos($nome_normalizado, 'carne de sol') !== false) return '🥩';
    if (strpos($nome_normalizado, 'atum') !== false) return '🐟';
    if (strpos($nome_normalizado, 'dueto') !== false || (strpos($nome_normalizado, 'milho') !== false && strpos($nome_normalizado, 'ervilha') !== false)) return '🌽';
if (strpos($nome_normalizado, 'mel') !== false) return '🍯';
    if (strpos($nome_normalizado, 'banana') !== false) return '🍌';
    if (strpos($nome_normalizado, 'farinha lactea') !== false) return '🥛';
    if (strpos($nome_normalizado, 'acucar') !== false) return '🧂';
    if (strpos($nome_normalizado, 'canela') !== false) return '🍂';
    if (strpos($nome_normalizado, 'chocolate') !== false) return '🍫';
    if (strpos($nome_normalizado, 'morango') !== false) return '🍓';
    if (strpos($nome_normalizado, 'coco') !== false) return '🥥';
    if (strpos($nome_normalizado, 'leite') !== false) return '🥛';
    if (strpos($nome_normalizado, 'doce') !== false) return '🍬';
    return '🥄';
}

$url = $_GET['url'];
$id_usuario = @$_SESSION['id'];
$pedido_balcao = @$_SESSION['pedido_balcao'];
// Formatando a data e hora para exibir apenas horas e minutos
$horario_aberturaF = date('H:i', strtotime($horario_abertura));
// Formatando a data e hora para exibir apenas horas e minutos
$horario_fechamentoF = date('H:i', strtotime($horario_fechamento));


if (@$_SESSION['sessao_usuario'] == "") {
	$sessao = date('Y-m-d-H:i:s-') . rand(0, 1500);
	$_SESSION['sessao_usuario'] = $sessao;
} else {
	$sessao = $_SESSION['sessao_usuario'];
}


$nome_mesa = @$_SESSION['nome_mesa'];
$id_mesa = @$_SESSION['id_mesa'];
$id_ab_mesa = @$_SESSION['id_ab_mesa'];

$texto_botao = 'Adicionar ao Carrinho';

if ($_SESSION['nome_mesa'] != '') {
	unset($_SESSION['pedido_balcao']);
}

if ($nome_mesa != "") {
	$texto_botao = 'Adicionar a Mesa';
}

$query = $pdo->query("SELECT * FROM categorias where url = '$url' and empresa = '$id_empresa' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if ($total_reg > 0) {
	$nome = $res[0]['nome'];
	$eh_tapiocas_doces = (strtolower(trim($nome)) === 'tapiocas doces');
	$eh_tapiocas_salgadas = ($url_site === 'rainhadastapiocas' && strtolower(trim($nome)) === 'tapiocas salgadas');
	$eh_tapiocas_com_adicionais_por_sabor = ($eh_tapiocas_doces || $eh_tapiocas_salgadas);

	// Nas telas pequenas, empilha a área do produto e os adicionais.
	// Regra emitida na própria página para evitar cache antigo do arquivo CSS.
	if ($eh_tapiocas_com_adicionais_por_sabor) {
		echo '<style>
            @media (min-width: 768px) {
                li.item-tapioca-doce {
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: stretch !important;
                }
                li.item-tapioca-doce > .row,
                li.item-tapioca-doce > .mt-2 {
                    width: 100% !important;
                    max-width: 100% !important;
                    flex: 0 0 auto !important;
                }
                li.item-tapioca-doce > .mt-2 {
                    margin-top: 8px !important;
                    padding-left: 0 !important;
                }
            }
			@media (max-width: 767px) {
				li.item-tapioca-doce {
					display: flex !important;
					flex-direction: column !important;
					align-items: stretch !important;
				}
				li.item-tapioca-doce > .row,
				li.item-tapioca-doce > .mt-2 {
					width: 100% !important;
					max-width: 100% !important;
					flex: 0 0 auto !important;
				}
				li.item-tapioca-doce > .mt-2 {
					margin-top: 12px !important;
					padding-left: 0 !important;
				}
			}
		</style>';
	}
	$descricao = $res[0]['descricao'];
	$id = $res[0]['id'];
	$_SESSION['bc_categoria_retorno'][(string)$id_empresa] = (int)$id;
	$mais_sabores = $res[0]['mais_sabores'];


	$pdo->query("DELETE FROM temp where carrinho = 0 and sessao = '$sessao' and empresa = '$id_empresa' ");


}






if (@$_SESSION['id_edicao'] != "") {
  $id_edicao = $_SESSION['id_edicao'];
}


if(@$id_edicao == ""){
// VERFICAR SE ESTÁ ABERTO O ESTABELICMENTO

if ($nome_mesa == '' and $pedido_balcao == "") {



	// VERIFICAR SE DELIVERY ESTÁ PAUSADO
  if (@$pausar_delivery == "Sim") {

    echo "<script>
        window.onload = function() {
            Swal.fire({
                title: 'Delivery Pausado no momento',
                text: 'Estamos temporariamente sem receber pedidos. Tente novamente em instantes.',
                icon: 'warning',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'site/".$url_site."';
                }
            });
        };
    </script>";

    exit();
  }



  if ($status_estabelecimento == "Fechado") {

    echo "<script>
        window.onload = function() {
            Swal.fire({
                title: 'Delivery Fechado no momento',
                text: '$texto_fechamento',
                icon: 'info',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Ação a ser realizada após o clique no botão de confirmação
                    console.log('Botão OK clicado!');
                    // Você pode redirecionar para outra página, se necessário
                    window.location.href = 'site/".$url_site."';
                }
            });
        };
    </script>";



    //echo "<script>window.alert('$texto_fechamento')</script>";
    //echo "<script>window.location='index.php'</script>";
    exit();
  }


  $data = date('Y-m-d');
  //verificar se está aberto hoje
  $diasemana = array("Domingo", "Segunda-Feira", "Terça-Feira", "Quarta-Feira", "Quinta-Feira", "Sexta-Feira", "Sábado");
  $diasemana_numero = date('w', strtotime($data));
  $dia_procurado = $diasemana[$diasemana_numero];

  //percorrer os dias da semana que ele trabalha
  $query = $pdo->query("SELECT * FROM dias where dia = '$dia_procurado' and empresa = '$id_empresa'");
  $res = $query->fetchAll(PDO::FETCH_ASSOC);
  if (@count($res) > 0) {

    echo "<script>
        window.onload = function() {
            Swal.fire({
                title: 'Delivery Fechado no momento',
                text: 'Estamos Fechados! Não funcionamos Hoje!',
                icon: 'info',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Ação a ser realizada após o clique no botão de confirmação
                    console.log('Botão OK clicado!');
                    // Você pode redirecionar para outra página, se necessário
                    window.location.href = 'site/".$url_site."';
                }
            });
        };
    </script>";

    //echo "<script>window.alert('Estamos Fechados! Não funcionamos Hoje!')</script>";
    //echo "<script>window.location='index.php'</script>";
    exit();
  }


  $hora_atual = date('H:i:s');

  //nova verificação de horarios
  $start = strtotime(date('Y-m-d' . $horario_abertura));
  $end = strtotime(date('Y-m-d' . $horario_fechamento));
  $now = time();

  if ($start <= $now && $now <= $end) {
  } else {

    if ($end < $start) {

      if ($now > $start) {
      } else {
        if (
          $now < $end
        ) {
        } else {

          echo "<script>
        window.onload = function() {
            Swal.fire({
                title: 'Delivery Fechado no momento',
                text: '$texto_fechamento_horario $horario_aberturaF às $horario_fechamentoF',
                icon: 'info',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Ação a ser realizada após o clique no botão de confirmação
                    console.log('Botão OK clicado!');
                    // Você pode redirecionar para outra página, se necessário
                    window.location.href = 'site/".$url_site."';
                }
            });
        };
    </script>";

          //echo "<script>window.alert('$texto_fechamento_horario')</script>";
          //echo "<script>window.location='index.php'</script>";
          exit();
        }
      }
    } else {


      echo "<script>
        window.onload = function() {
            Swal.fire({
                title: 'Delivery Fechado no momento',
                text: '$texto_fechamento_horario $horario_aberturaF às $horario_fechamentoF',
                icon: 'info',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Ação a ser realizada após o clique no botão de confirmação
                    console.log('Botão OK clicado!');
                    // Você pode redirecionar para outra página, se necessário
                    window.location.href = 'site/".$url_site."';
                }
            });
        };
    </script>";



      //echo "<script>window.alert('$texto_fechamento_horario')</scripwindow.location=>";
      //echo "<script>window.location='index.php'</script>";
      exit();
    }
  }
}


}

?>
<style>
/* Identidade visual das telas de seleção de produtos, sem alterar lógica. */
body.selecao-cardapio { background:#fffaf5 !important; color:#503827; }
.selecao-cardapio .main-container { max-width:1360px; margin:0 auto; padding:0 14px; }
.selecao-cardapio .navbar { background:#fffdf9 !important; border-bottom:1px solid #efddc9; box-shadow:0 3px 16px rgba(94,53,25,.09) !important; }
.selecao-cardapio .navbar-brand { display:flex; align-items:center; gap:10px; color:#753d1e; font-weight:750; }
.selecao-cardapio .navbar-brand a { color:#a85b24; }
.selecao-cardapio .navbar-brand span { color:#753d1e; font-weight:750; }
.selecao-cardapio .list-group-item { border-color:#efddc9 !important; background:#fff !important; }
.selecao-cardapio .titulo-itens,.selecao-cardapio .titulo-itens-pizza,.selecao-cardapio .titulo-itens-2 { background:#fff2e4 !important; color:#82451f !important; padding:11px 15px !important; font-weight:750; border-radius:10px; }
.selecao-cardapio .list-group { border-radius:14px; }
.selecao-cardapio .list-group-item:first-child { border-radius:14px 14px 0 0; }
.selecao-cardapio .list-group-item:last-child { border-radius:0 0 14px 14px; }
.selecao-cardapio .btn-warning,.selecao-cardapio .btn-success,.selecao-cardapio .btn-primary { background:#a85b24 !important; border-color:#a85b24 !important; color:#fff !important; border-radius:11px; font-weight:750; }
.selecao-cardapio .btn-outline-success { color:#a85b24 !important; border-color:#a85b24 !important; border-radius:10px; }
.selecao-cardapio .btn-outline-success:hover, .selecao-cardapio .btn-outline-success:active, .selecao-cardapio .btn-outline-success:focus-visible { color:#fff !important; background:#a85b24 !important; border-color:#a85b24 !important; }
.selecao-cardapio .item-tapioca-doce > .mt-2 > .btn-outline-success { transition:background-color .18s ease,color .18s ease,border-color .18s ease; }
.selecao-cardapio .item-tapioca-doce > .mt-2 > .btn-outline-success:hover { color:#fff !important; background-color:#a85b24 !important; border-color:#a85b24 !important; }
button.btn.bora-sabor-extra {
 --bs-btn-color:#a85b24; --bs-btn-border-color:#a85b24;
 --bs-btn-hover-color:#fff; --bs-btn-hover-bg:#a85b24; --bs-btn-hover-border-color:#a85b24;
 --bs-btn-active-color:#fff; --bs-btn-active-bg:#a85b24; --bs-btn-active-border-color:#a85b24;
 --bs-btn-focus-shadow-rgb:168,91,36;
 color:#a85b24 !important; background:#fff !important; border-color:#a85b24 !important;
}
button.btn.bora-sabor-extra:hover, button.btn.bora-sabor-extra:active, button.btn.bora-sabor-extra:focus, button.btn.bora-sabor-extra:focus-visible {
 color:#fff !important; background:#a85b24 !important; border-color:#a85b24 !important;
 box-shadow:none !important;
}
button.btn.bora-sabor-extra:focus-visible { outline:2px solid #a85b24; outline-offset:3px; }
.selecao-cardapio .form-check-input:checked { background-color:#a85b24; border-color:#a85b24; }
.selecao-cardapio textarea,.selecao-cardapio .form-control { border:1px solid #ddc4ad; border-radius:11px; background:#fffdfb; color:#503827; }
.selecao-cardapio textarea:focus,.selecao-cardapio .form-control:focus { border-color:#a85b24; box-shadow:0 0 0 .2rem rgba(168,91,36,.12); }
.selecao-cardapio .area-pedidos { background:#fffdf9 !important; border-top:1px solid #efddc9; }
.selecao-cardapio .area-pedidos .btn,.selecao-cardapio .abaixo .btn { background:#a85b24 !important; border-color:#a85b24 !important; color:#fff !important; border-radius:12px; }
@media(max-width:767px) {
 .selecao-cardapio .main-container { padding:0 9px; }
 .selecao-cardapio .navbar-brand span { font-size:13px !important; }
 .selecao-cardapio .list-group-item { padding:12px !important; }
 .selecao-cardapio .titulo-itens,.selecao-cardapio .titulo-itens-pizza { padding:10px !important; }
}
</style>
<style>
.selecao-cardapio .bc-selecao-logo{width:48px;height:48px;flex:0 0 48px;object-fit:contain;border-radius:50%;clip-path:circle(49% at 50% 50%)}
.selecao-cardapio .navbar-brand:has(.bc-selecao-logo) span{margin-left:0!important}
@media(max-width:767px){.selecao-cardapio .bc-selecao-logo{width:32px;height:32px;flex-basis:32px}.selecao-cardapio .navbar-brand:has(.bc-selecao-logo){min-width:0;white-space:normal;gap:6px}.selecao-cardapio .navbar-brand:has(.bc-selecao-logo) span{font-size:11px!important}}
@media(min-width:768px){
.selecao-cardapio .main-container:has(.bc-selecao-logo){max-width:988px!important;width:100%}
.selecao-cardapio .navbar:has(.bc-selecao-logo)>.container-fluid{max-width:1240px;margin:auto;padding:0 24px}
.selecao-cardapio .main-container:has(.bc-selecao-logo)>ol{margin-top:90px!important}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .destaque-qtd{background:#fffdf9!important;border:1px solid #efddc9;border-radius:14px;padding:16px!important;box-shadow:0 3px 12px rgba(100,58,29,.06)!important;margin-top:16px}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .d-grid:has(>button[onclick="addCarrinho()"]){width:min(100%,420px)!important;max-width:420px;margin:20px auto 24px!important}
.selecao-cardapio .main-container:has(.bc-selecao-logo) button[onclick="addCarrinho()"]{width:100%;min-height:48px;font-size:18px!important}
}
</style>
<style>
@media(max-width:767px){
.selecao-cardapio .main-container:has(.bc-selecao-logo){width:100%;max-width:100%;padding:0 12px;box-sizing:border-box}
.selecao-cardapio .navbar:has(.bc-selecao-logo)>.container-fluid{display:flex;flex-wrap:nowrap;gap:8px;padding:4px 10px}
.selecao-cardapio .navbar-brand:has(.bc-selecao-logo){flex:1;min-width:0;margin-right:0}
.selecao-cardapio .main-container:has(.bc-selecao-logo)>ol{margin-top:76px!important;padding-left:0;min-width:0}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .list-group-item{min-width:0;overflow-wrap:anywhere}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .destaque-qtd{background:#fffdf9!important;border:1px solid #efddc9;border-radius:14px;padding:14px!important;box-shadow:0 3px 12px rgba(100,58,29,.06)!important;margin-top:14px}
.selecao-cardapio .main-container:has(.bc-selecao-logo) #obs{width:100%;min-height:80px;font-size:16px;box-sizing:border-box}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .d-grid:has(>button[onclick="addCarrinho()"]){width:100%!important;max-width:420px;margin:18px auto 24px!important}
.selecao-cardapio .main-container:has(.bc-selecao-logo) button[onclick="addCarrinho()"]{width:100%;min-height:48px;font-size:clamp(14px,4vw,18px)!important}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .row:has(img[src*="media-delivery.php?tipo=produtos"])>.col-2{flex:0 0 clamp(76px,26vw,120px)!important;width:clamp(76px,26vw,120px)!important}
.selecao-cardapio .main-container:has(.bc-selecao-logo) .row img[src*="media-delivery.php?tipo=produtos"]{width:100%!important;height:auto!important;aspect-ratio:1;object-fit:cover}
}
</style>
<script>document.body.classList.add('selecao-cardapio');</script>


<style id="bc-unified-checkout-header">
html body .bc-unified-header .navbar-brand,html body .bc-unified-header .navbar-brand > span{font-size:18px!important;font-weight:750!important;line-height:1.25!important;color:#753d1e!important}
html body .bc-unified-header .navbar-brand{display:flex!important;align-items:center!important;gap:10px!important;min-width:0;white-space:normal}
html body .bc-unified-header a.bc-unified-back{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:7px!important;min-height:44px;flex-shrink:0;padding:9px 12px!important;border:1px solid #e8c9a9!important;border-radius:11px!important;background:#fff8ee!important;color:#82451f!important;text-decoration:none!important;white-space:nowrap!important;font-size:13px!important;font-weight:700!important}
html body .bc-unified-header a.bc-unified-back > span{font-size:13px!important;font-weight:700!important;margin:0!important}
html body .bc-unified-header a.bc-unified-back > i{font-size:16px!important;line-height:1}
html body .bc-unified-header a.bc-unified-back:hover{background:#fff0dc!important}
@media(max-width:767px){html body .bc-unified-header .navbar-brand,html body .bc-unified-header .navbar-brand > span{font-size:13px!important}html body .bc-unified-header .navbar-brand{gap:6px!important}html body .bc-unified-header a.bc-unified-back{min-width:44px;padding:9px!important}html body .bc-unified-header a.bc-unified-back > span{display:none!important}}
</style>
<div class="main-container">

	<nav class="navbar bg-light fixed-top bc-unified-header" style="box-shadow: 0px 3px 5px rgba(0, 0, 0, 0.20);">
		<div class="container-fluid">
			<div class="navbar-brand">
				
				<?php if ($url_site === 'rainhadastapiocas') { ?><img class="bc-selecao-logo" src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_sistema) ?>" alt="Rainha das Tapiocas"><?php } ?>
				<span style="margin-left: 15px; font-size:14px"><?php echo mb_strtoupper($nome) ?>
					<?php echo @$_SESSION['nome_mesa'] ?><?php echo @$_SESSION['pedido_balcao'] ?></span>
			</div>
			<a class="bc-unified-back" href="site/<?php echo $url_site ?>" aria-label="Voltar ao cardápio"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Voltar ao cardápio</span></a>

			<?php require_once("icone-carrinho.php") ?>

		</div>
	</nav>


	<ol class="list-group " style="margin-top: 65px">

		<?php
		//VERIFICAR SE POSSUI VARIAÇÕES NA CATEGORIA
		$query = $pdo->query("SELECT * FROM variacoes_cat where categoria = '$id' order by id asc");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);
		$total_reg = @count($res);
		// Apenas a loja Rainha das Tapiocas, com um único tamanho na categoria doces.
		$tamanho_unico_automatico = ($url_site === 'rainhadastapiocas' && !empty($eh_tapiocas_com_adicionais_por_sabor) && $total_reg === 1);
		if ($tamanho_unico_automatico) {
			$id_tamanho_unico = (int) $res[0]['id'];
			$limite_sabores_tamanho_unico = (int) $res[0]['sabores'];
		}
		if ($total_reg > 0) {

			echo '<ul class="list-group form-check"' . ($tamanho_unico_automatico ? ' style="display:none"' : '') . '>';
			echo '<span class="titulo-itens-pizza"><span style="margin-left:20px">Escolha o tamanho</span></span>';
			for ($i = 0; $i < $total_reg; $i++) {
				$id_var = $res[$i]['id'];
				$nome_var = $res[$i]['nome'];
				$sigla_var = $res[$i]['sigla'];
				$descricao_var = $res[$i]['descricao'];
				$sabores_var = $res[$i]['sabores'];
		?>

				<li onclick="selecVar('<?php echo $sigla_var ?>', '<?php echo $id_var ?>')"
					class="list-group-item d-flex justify-content-between align-items-center">
					<small>(<?php echo $sigla_var ?>) <?php echo $nome_var ?> / <?php echo $descricao_var ?> / <small>Até
							<?php echo $sabores_var ?> Sabores</small></small>
					<input onchange="selecionarVar('<?php echo $sigla_var ?>', '<?php echo $id_var ?>')" class="form-check-input"
						type="radio" value="<?php echo $sigla_var ?>" name="variacoes" id="variacoes_<?php echo $sigla_var ?>">
				</li>




		<?php }
			echo '</ul>';
		} ?>




		<?php
		//VERIFICAR SE POSSUI VARIAÇÕES NA CATEGORIA
		$query = $pdo->query("SELECT * FROM bordas where categoria = '$id' and ativo = 'Sim' order by id asc");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);
		$total_reg = @count($res);
		if ($total_reg > 0) {
			echo '<ul class="list-group form-check" style="margin-bottom:15px">';
			echo '<span class="titulo-itens-pizza"><span style="margin-left:20px">Escolha a borda</span></span>';
		?>

			<li onclick="" class="list-group-item d-flex justify-content-between align-items-center">
				<small>Sem Borda + <span class="text-success">R$ 0</span></small>
				<input onchange="selecionarBorda('0')" class="form-check-input" type="radio" name="borda" id="borda_0" checked
					value="0">
			</li>

			<?php
			for ($i = 0; $i < $total_reg; $i++) {
				$id_bor = $res[$i]['id'];
				$nome_bor = $res[$i]['nome'];
				$valor_bor = $res[$i]['valor'];

			?>

				<li onclick="selectBorda('<?php echo $id_bor ?>')"
					class="list-group-item d-flex justify-content-between align-items-center">
					<small><?php echo $nome_bor ?> + <span class="text-success">R$ <?php echo $valor_bor ?></span></small>
					<input onchange="selecionarBorda('<?php echo $id_bor ?>')" class="form-check-input" type="radio" name="borda"
						id="borda_<?php echo $id_bor ?>" value="<?php echo $id_bor ?>">
				</li>



		<?php }
			echo '</ul>';
		} ?>

		<span class="titulo-itens-pizza"><span style="margin-left:20px">Escolha <span id="quant_sabores"> os </span> sabores</span></span>
		<?php
		// Ao abrir pela seção Ofertas da Semana, listar apenas sabores em promoção.
		// A navegação normal pela categoria continua mostrando todos os sabores ativos.
		$modo_ofertas_tapiocas = ($url_site === 'rainhadastapiocas'
			&& !empty($eh_tapiocas_com_adicionais_por_sabor)
			&& isset($_GET['oferta']) && (int)$_GET['oferta'] > 0);
		$sql_sabores = "SELECT * FROM produtos WHERE categoria = ? AND empresa = ? AND ativo = 'Sim' AND (tem_estoque = 'Não' OR estoque > 0)";
        // Produtos mistos têm seu próprio montador e não devem aparecer como sabores tradicionais.
        if (!empty($eh_tapiocas_salgadas)) {
            $sql_sabores .= " AND NOT EXISTS (SELECT 1 FROM tapiocas_mistas_config mc WHERE mc.produto_id = produtos.id AND mc.empresa = produtos.empresa)";
        }
		if ($modo_ofertas_tapiocas) $sql_sabores .= " AND promocao = 'Sim' AND val_promocional > 0";
		$query = $pdo->prepare($sql_sabores);
		$query->execute([(int)$id, $id_empresa]);
		$res = $query->fetchAll(PDO::FETCH_ASSOC);
		$total_reg = @count($res);
		if ($total_reg > 0) {
			for ($i = 0; $i < $total_reg; $i++) {
				foreach ($res[$i] as $key => $value) {
				}
				$id_produto = $res[$i]['id'];
				$foto = $res[$i]['foto'];
				$nome = $res[$i]['nome'];
				$descricao = $res[$i]['descricao'];
				$url = $res[$i]['url'];
				$estoque = $res[$i]['estoque'];
				$tem_estoque = $res[$i]['tem_estoque'];
				$valor = (float) $res[$i]['valor_venda'];
				$valor_promocional = (float) $res[$i]['val_promocional'];
				$promocao = $res[$i]['promocao'];
				$fator_promocao = 1;
				if ($promocao == 'Sim' && $valor_promocional > 0 && $valor > 0) {
					$fator_promocao = $valor_promocional / $valor;
				}
				$valorF = number_format(($promocao == 'Sim' && $valor_promocional > 0) ? $valor_promocional : $valor, 2, ',', '.');
				$valorOriginalF = number_format($valor, 2, ',', '.');
				$tem_promocao_valida = ($promocao == 'Sim' && $valor_promocional > 0 && $valor_promocional < $valor);

				if ($tem_estoque == 'Sim' and $estoque <= 0) {
					$mostrar = '';
					$url_produto = '#';
				} else {
					$mostrar = 'ocultar';
					$url_produto = 'produto-' . $url;
				}


				if ($promocao == 'Sim') {
					$mostrar_promo = '';
				} else {
					$mostrar_promo = 'ocultar';
				}




		?>


				<li class="list-group-item d-flex justify-content-between align-items-start <?php echo !empty($eh_tapiocas_com_adicionais_por_sabor) ? 'item-tapioca-doce' : ''; ?>">

					<img onclick="selectPizzas('<?php echo $id_produto ?>')" class="<?php echo $mostrar ?>" src="img/esgotado.png"
						width="65px" height="65px" style="position:absolute; right:0; top:0px">

					

					<div class="row" style="width:100%">
						<div class="col-10">

							<div class="me-auto">
								<div class="fw-bold titulo-item">
									<input class="form-check-input" type="checkbox" value="<?php echo $id_produto ?>"
										id="seletor-<?php echo $id_produto ?>" onchange="selecionar('<?php echo $id_produto ?>')"
										style="margin-top: 5px">
									<small onclick="selectPizzas('<?php echo $id_produto ?>')"> <?php echo $nome ?></small><?php if ($tem_promocao_valida) { ?> <span style="display:inline-block;vertical-align:middle;margin-left:6px;padding:3px 8px;border-radius:20px;background:#b45b20;color:#fff;font-size:10px;font-weight:700;line-height:1.2;white-space:nowrap">OFERTA</span><?php } ?>
								</div>

								<div onclick="selectPizzas('<?php echo $id_produto ?>')" class="subtitulo-item-menor" style="color:#450703">
									<?php echo $descricao ?></div>
								<span onclick="selectPizzas('<?php echo $id_produto ?>')" class="valor-item-maior">
									<?php
									$query2 = $pdo->query("SELECT * FROM variacoes where produto = '$id_produto' and ativo = 'Sim'");
									$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
									$total_reg2 = @count($res2);
									if ($total_reg2 > 0) {
										for ($i2 = 0; $i2 < $total_reg2; $i2++) {
											foreach ($res2[$i2] as $key => $value) {
											}
											$sigla = $res2[$i2]['sigla'];
											$valorvar_original = (float) $res2[$i2]['valor'];
											$valorvar = $valorvar_original;
											if ($fator_promocao < 1) {
												$valorvar = $valorvar_original * $fator_promocao;
											}
											$valorvarF = number_format($valorvar, 2, ',', '.');
											$valorvarOriginalF = number_format($valorvar_original, 2, ',', '.');

											echo '<span style="font-size:10px">(' . $sigla . ') ';
											if ($fator_promocao < 1) {
												echo '<del style="color:#888; font-weight:normal">R$ ' . $valorvarOriginalF . '</del> <strong style="color:#c62828">R$ ' . $valorvarF . '</strong>';
											} else {
												echo 'R$ ' . $valorvarF;
											}
											if ($i2 < $total_reg2 - 1) {
												echo ' / ';
											}
											echo '</span>';
										}
									} else {
										if ($tem_promocao_valida) {
											echo '<del style="color:#888; font-size:11px; font-weight:normal">R$ ' . $valorOriginalF . '</del> <strong style="color:#c62828">R$ ' . $valorF . '</strong>';
										} else {
											echo 'R$ ' . $valorF;
										}
					}
									?>

								</span>


							</div>

						</div>


						<div class="col-2" style="margin-top: 10px;" align="right">
							<img onclick="selectPizzas('<?php echo $id_produto ?>')" class=""
								src="/media-delivery.php?tipo=produtos&amp;arquivo=<?php echo rawurlencode($foto) ?>" width="60px" height="60px" style="border-radius:12px;object-fit:cover;">
						</div>



					</div>

					<?php if (!empty($eh_tapiocas_com_adicionais_por_sabor)) {
						$query_adc_sabor = $pdo->prepare("SELECT * FROM adicionais_cat WHERE categoria = ? AND ativo = 'Sim' AND empresa = ? ORDER BY nome ASC");
						$query_adc_sabor->execute([(int)$id, $id_empresa]);
						$adicionais_sabor = $query_adc_sabor->fetchAll(PDO::FETCH_ASSOC);
						$grupos_adc_sabor = ['adicional' => [], 'opcional' => [], 'proteina' => []];
						foreach ($adicionais_sabor as $adc_sabor) {
							$tipo_adc_sabor = !empty($eh_tapiocas_salgadas) ? ($adc_sabor['tipo'] ?? 'adicional') : 'adicional';
							if (!isset($grupos_adc_sabor[$tipo_adc_sabor])) $tipo_adc_sabor = 'adicional';
							$grupos_adc_sabor[$tipo_adc_sabor][] = $adc_sabor;
						}
						if (count($adicionais_sabor) > 0) { ?>
							<div class="mt-2" style="padding-left:8px" onclick="event.stopPropagation();">
								<?php foreach ($grupos_adc_sabor as $tipo_grupo => $itens_grupo) {
									if (!$itens_grupo) continue;
									$rotulo_grupo = ['adicional'=>'Adicionais', 'opcional'=>'Opcionais · retirar sem custo', 'proteina'=>'Proteínas'][$tipo_grupo];
									$chave_grupo = $tipo_grupo . '-' . (int)$id_produto; ?>
									<button type="button" class="btn btn-sm btn-outline-success bora-sabor-extra mb-1 me-1" onclick="toggleAdicionaisSabor('<?php echo $id_produto ?>','<?php echo $tipo_grupo ?>')">＋ <?php echo $rotulo_grupo ?></button>
									<div id="adicionais-sabor-<?php echo $chave_grupo ?>" style="display:none;margin-top:8px;padding:10px;background:#fff8e8;border-radius:8px;">
										<?php foreach ($itens_grupo as $adc_sabor) {
											$id_adc_sabor = (int)$adc_sabor['id'];
											$nome_adc_sabor = htmlspecialchars($adc_sabor['nome'], ENT_QUOTES, 'UTF-8');
											$valor_adc_sabor = number_format((float)$adc_sabor['valor'], 2, ',', '.'); ?>
											<div class="d-flex justify-content-between align-items-center gap-2" style="padding:6px 0;border-bottom:1px solid #eee;">
												<small><?php echo iconeAdicionalPizza($nome_adc_sabor) ?> <?php echo $nome_adc_sabor ?>
													<?php if ($tipo_grupo !== 'opcional') { ?><span class="text-success">(R$ <?php echo $valor_adc_sabor ?>)</span><?php } else { ?><span class="text-muted">(retirar · grátis)</span><?php } ?>
												</small>
												<?php if ($tipo_grupo === 'opcional') { ?>
													<label class="d-flex align-items-center gap-1" style="white-space:nowrap">
														<input type="checkbox" aria-label="Retirar <?php echo $nome_adc_sabor ?>" onchange="atualizarAdicionalSabor('<?php echo $id_adc_sabor ?>','<?php echo $id_produto ?>',this.checked?1:0)"> Retirar
													</label>
												<?php } else { ?>
													<div class="d-flex align-items-center">
														<button type="button" aria-label="Retirar uma unidade de <?php echo $nome_adc_sabor ?>" class="btn btn-sm" style="width:34px;height:34px;border:1.5px solid #dc3545;border-radius:10px;color:#dc3545;background:#fff;padding:0;font-size:23px" onclick="dimAdicionalSabor('<?php echo $id_adc_sabor ?>','<?php echo $id_produto ?>')">&minus;</button>
														<b id="qtd-adc-<?php echo $id_produto ?>-<?php echo $id_adc_sabor ?>" style="min-width:26px;text-align:center;margin:0 5px">0</b>
														<button type="button" aria-label="Adicionar uma unidade de <?php echo $nome_adc_sabor ?>" class="btn btn-sm" style="width:34px;height:34px;border:1.5px solid #198754;border-radius:10px;color:#fff;background:#198754;padding:0;font-size:23px" onclick="aumAdicionalSabor('<?php echo $id_adc_sabor ?>','<?php echo $id_produto ?>')">+</button>
													</div>
												<?php } ?>
											</div>
										<?php } ?>
									</div>
								<?php } ?>
							</div>
						<?php }
					} ?>

				</li>


		<?php }
		} ?>

        <?php
        // Mistas na mesma lista de sabores, antes das observacoes.
        if (!empty($eh_tapiocas_salgadas)) {
            require __DIR__ . '/tapiocas-mistas.php';
        }
        ?>

		<?php if (empty($eh_tapiocas_com_adicionais_por_sabor)) {
		$query = $pdo->query("SELECT * FROM adicionais_cat where categoria = '$id' and ativo = 'Sim'");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);
		$total_reg = @count($res);
		if ($total_reg > 0) { ?>

			<span class="titulo-itens-pizza"><span
					style="margin-left:20px">Escolha os Adicionais</span></span>;
			<div style="margin-top: -18px">
				<?php
				for ($i = 0; $i < $total_reg; $i++) {
					foreach ($res[$i] as $key => $value) {
					}
					$id_adc = $res[$i]['id'];
					$nome = $res[$i]['nome'];
					$valor = $res[$i]['valor'];
					$valorF = number_format($valor, 2, ',', '.');

				?>


					<li class="list-group-item d-flex  ">
						<span style="font-size: 12px"><?php echo iconeAdicionalPizza($nome) ?> <?php echo $nome ?> (R$ <?php echo $valorF ?>) </span>

						<span class="direita" style="font-size:14px">

							<span><button onclick="dim('<?php echo $id_adc ?>', '<?php echo $sessao ?>')"
									style="background:transparent; border:none"><i
										class="bi bi-dash-circle-fill text-danger"></i></button></span>
							<span> <b><input id="quantidade_item_<?php echo $id_adc ?>" value="0"
										style="background: transparent; border:none; width:20px; text-align: center"></b> </span>
							<span><button onclick="aum('<?php echo $id_adc ?>', '<?php echo $sessao ?>')"
									style="background:transparent; border:none"><i
										class="bi bi-plus-circle-fill text-success"></i></button></span>

						</span>

					</li>




			<?php }
			} ?>

			</div>
			<?php } ?>


			<div class="destaque-qtd">
				<b>OBSERVAÇÕES</b>
				<div class="form-group mt-3">
					<textarea maxlength="255" class="form-control" type="text" name="obs" id="obs" placeholder="Deseja adicionar alguma Observação?"></textarea>
				</div>
			</div>



			<input type="hidden" id="variacao_sel" value="<?php echo !empty($tamanho_unico_automatico) ? $id_tamanho_unico : ''; ?>">
			<input type="hidden" id="borda_sel">
			<input type="hidden" id="ids">
			<input type="hidden" id="quantidade_sabores" value="<?php echo !empty($tamanho_unico_automatico) ? $limite_sabores_tamanho_unico : ''; ?>">



			<div class="d-grid gap-2 col-8 mx-auto mt-4 mb-4">
				<button onclick="addCarrinho()" class="btn btn-warning btn-lg" style="display:inline-flex;align-items:center;justify-content:center;flex-wrap:nowrap;gap:10px;max-width:100%;font-size:clamp(14px, 3.8vw, 20px);white-space:nowrap;"><span><?php echo $texto_botao ?></span><i class="fal fa-long-arrow-right" style="flex-shrink:0;"></i></button>
			</div>

	</ol>


</div>

<style>
li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]){border:1px solid #efd5bb!important;border-radius:16px!important;margin-bottom:12px;padding:16px!important;background:#fffdf9;box-shadow:0 3px 12px #512c240b!important}
li.list-group-item:has(input[type=checkbox]:checked):has(img[src*="media-delivery.php?tipo=produtos"]){border-color:#a85b24!important;background:#fff3e5}
li.list-group-item .row:has(img[src*="media-delivery.php?tipo=produtos"]){display:flex;flex-wrap:nowrap;gap:12px;margin:0!important;width:100%!important}
li.list-group-item .row:has(img[src*="media-delivery.php?tipo=produtos"])>.col-10{flex:1;min-width:0;width:auto;padding:0}
li.list-group-item .row:has(img[src*="media-delivery.php?tipo=produtos"])>.col-2{flex:0 0 140px;width:140px;padding:0;margin-top:0!important}
li.list-group-item img[src*="media-delivery.php?tipo=produtos"]{width:140px!important;height:140px!important;max-width:100%;object-fit:cover!important;border-radius:12px!important;cursor:zoom-in}
li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]) .titulo-item,li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]) .titulo-item small{font-size:18px!important;color:#512c24;font-weight:700}
li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]) .subtitulo-item-menor{font-size:14px!important;line-height:1.5}
li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]) .valor-item-maior,li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]) .valor-item-maior span{font-size:17px!important;font-weight:700}
li.list-group-item .valor-item-maior del{font-size:13px!important}
.bora-photo-dialog{position:fixed!important;inset:0!important;margin:auto!important;width:max-content;height:max-content;overflow:auto;box-sizing:border-box;border:0;border-radius:18px;padding:12px;background:#fffaf3;max-width:94vw;max-height:90vh;color:#512c24}
.bora-photo-dialog::backdrop{background:#24140ecc}
.bora-photo-dialog img{display:block;margin:0 auto;max-height:calc(90dvh - 80px);max-width:85vw;max-height:72vh;object-fit:contain;border-radius:12px}
.bora-photo-dialog button{display:block;margin:8px 0 8px auto;border:0;background:#a85b24;color:white;border-radius:20px;padding:8px 16px}
@media(max-width:600px){li.list-group-item .row:has(img[src*="media-delivery.php?tipo=produtos"])>.col-2{flex-basis:100px;width:100px}li.list-group-item img[src*="media-delivery.php?tipo=produtos"]{width:100px!important;height:100px!important}li.list-group-item:has(img[src*="media-delivery.php?tipo=produtos"]){padding:12px!important}}
</style>

<?php if (strtolower(trim((string)($url_site ?? $_SESSION['url_site'] ?? ''), '/')) === 'atacadaodascarnes') { ?>
<script>document.documentElement.classList.add('bc-atacadao-selection');</script>
<style id="bc-atacadao-selection">
html.bc-atacadao-selection body{background:#f5f5f5!important;color:#0b0b0b!important}
html.bc-atacadao-selection body .navbar{background:#0b0b0b!important;border-bottom:3px solid #e30613!important}
html.bc-atacadao-selection body .bc-unified-header .navbar-brand,html.bc-atacadao-selection body .bc-unified-header .navbar-brand > span{color:#fff!important}
html.bc-atacadao-selection body .bc-unified-header a.bc-unified-back{background:#e30613!important;border-color:#e30613!important;color:#fff!important}
html.bc-atacadao-selection body .titulo-itens,html.bc-atacadao-selection body .titulo-itens-pizza,html.bc-atacadao-selection body .titulo-itens-2{background:#fce8ea!important;color:#9b111e!important}
html.bc-atacadao-selection body .list-group-item{background:#fff!important;border-color:#ddd!important}
html.bc-atacadao-selection body .list-group-item:has(input:checked){border-color:#e30613!important}
html.bc-atacadao-selection body .titulo-item,html.bc-atacadao-selection body .titulo-item small{color:#0b0b0b!important}
html.bc-atacadao-selection body .subtitulo-item-menor{color:#555!important}
html.bc-atacadao-selection body .form-check-input:checked{background-color:#e30613!important;border-color:#e30613!important}
html.bc-atacadao-selection body input[type=radio],html.bc-atacadao-selection body input[type=checkbox]{accent-color:#e30613}
html.bc-atacadao-selection body .btn-primary,html.bc-atacadao-selection body .btn-success,html.bc-atacadao-selection body .btn-warning,html.bc-atacadao-selection body .area-pedidos .btn,html.bc-atacadao-selection body .abaixo .btn,html.bc-atacadao-selection body .tpcheck-btn{background:#e30613!important;border-color:#e30613!important;color:#fff!important}
html.bc-atacadao-selection body .btn-outline-success{color:#9b111e!important;border-color:#e30613!important}
html.bc-atacadao-selection body .btn-outline-success:hover{background:#e30613!important;color:#fff!important}
html.bc-atacadao-selection body .area-pedidos,html.bc-atacadao-selection body .tpcartinfo{background:#fff!important;border-color:#ddd!important}
html.bc-atacadao-selection body .form-control,html.bc-atacadao-selection body textarea{background:#fff!important;border-color:#ddd!important;color:#0b0b0b!important}
html.bc-atacadao-selection body .header__info-cart button{position:relative!important;display:flex!important;align-items:center!important;justify-content:center!important;width:44px!important;height:44px!important;padding:0!important;background:#e30613!important;border:0!important;border-radius:12px!important}
html.bc-atacadao-selection body .header__info-cart button i{display:flex!important;align-items:center!important;justify-content:center!important;background:transparent!important;border:0!important;width:auto!important;height:auto!important;padding:0!important;margin:0!important;position:static!important}
html.bc-atacadao-selection body .header__info-cart button img{width:23px!important;height:23px!important;filter:brightness(0) invert(1)}
html.bc-atacadao-selection body #total-itens-carrinho{background:#fff!important;color:#9b111e!important;border-radius:50%!important}
html.bc-atacadao-selection body .titulo-item span[style*="#b45b20"]{background:#e30613!important}
</style>
<?php } ?>

<dialog class="bora-photo-dialog" id="bora-photo-dialog" aria-label="Foto do produto"><button type="button" aria-label="Fechar foto">Fechar ×</button><img alt="Foto ampliada do produto"></dialog>
<script>
(function(){
const d=document.getElementById('bora-photo-dialog');if(!d||!d.showModal)return;
const selector='li.list-group-item img[src*="media-delivery.php?tipo=produtos"]';
function open(e){const img=e.target.closest(selector);if(!img)return;e.preventDefault();e.stopImmediatePropagation();d.querySelector('img').src=img.currentSrc||img.src;d.showModal();}
document.addEventListener('click',open,true);
document.querySelectorAll(selector).forEach(img=>{img.tabIndex=0;img.setAttribute('role','button');img.setAttribute('aria-label','Ampliar foto do produto');img.title='Ampliar foto';});
document.addEventListener('keydown',e=>{if((e.key==='Enter'||e.key===' ')&&e.target.matches(selector))open(e);},true);
d.querySelector('button').addEventListener('click',()=>d.close());d.addEventListener('click',e=>{if(e.target===d)d.close();});
})();
</script>

</body>

</html>


<script type="text/javascript">
	var requisicoesAdicionaisSabor = [];
	function addCarrinho() {
        // O mesmo botao e campo de observacoes atendem mistas e tradicionais.
        var mistasSelecionadas = Array.from(document.querySelectorAll('[data-mista]')).filter(function(card){
            return !!card.querySelector('.mista-abrir:checked');
        });
        if (mistasSelecionadas.length) {
            if (mistasSelecionadas.length !== 1 || ($('#ids').val() || '').trim() !== '') {
                if (typeof mostrarAvisoSelecaoSabor === 'function')
                    mostrarAvisoSelecaoSabor('Escolha uma tapioca', 'Selecione somente uma tapioca mista ou uma tapioca tradicional por vez.');
                else alert('Selecione somente uma tapioca mista ou uma tapioca tradicional por vez.');
                return;
            }
            // Envio independente da inicializacao dos controles da Mista.
            // A selecao dos checkboxes funciona mesmo se o script visual
            // do fragmento PHP nao tiver sido executado pelo navegador.
            var cardMista = mistasSelecionadas[0];
            var limiteMista = Number(cardMista.dataset.limite);
            var inclusasMista = Array.from(cardMista.querySelectorAll('.proteina-inclusa:checked')).map(function(x){return Number(x.value);});
            var msgMista = cardMista.querySelector('.resultado-mista');
            if (!Number.isInteger(limiteMista) || limiteMista < 1 ||
                inclusasMista.length !== limiteMista ||
                new Set(inclusasMista).size !== limiteMista) {
                if (msgMista) msgMista.textContent = 'Escolha exatamente '+limiteMista+' proteínas inclusas.';
                var botaoInclusas = cardMista.querySelector('[data-abrir="inclusas"]');
                if (botaoInclusas) botaoInclusas.click();
                if (typeof Swal !== 'undefined' && Swal.fire) {
                    Swal.fire({icon:'warning',title:'Sabores inclusos',text:'Escolha exatamente '+limiteMista+' sabores inclusos para continuar.'});
                }
                return;
            }
            if (cardMista.dataset.enviando === '1') return;
            var extrasMista = {};
            cardMista.querySelectorAll('.extra-mista').forEach(function(x){
                var qtd = x.type === 'checkbox' ? (x.checked ? 1 : 0) : Number(x.value);
                if (Number.isInteger(qtd) && qtd > 0) extrasMista[x.dataset.id] = qtd;
            });
            cardMista.dataset.enviando = '1';
            if (msgMista) msgMista.textContent = 'Adicionando...';
            // Usar a origem HTTPS atual, nao o <base href> que pode apontar
            // para HTTP ou outro host e perder o cookie PHPSESSID.
            var endpointMista = new URL('js/ajax/add-carrinho-mista.php', document.baseURI);
            endpointMista.protocol = window.location.protocol;
            endpointMista.host = window.location.host;
            fetch(endpointMista.href,{
                method:'POST',
                credentials:'same-origin',
                headers:{'Content-Type':'application/x-www-form-urlencoded','X-BC-Loja':<?=json_encode($url_site, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT)?>},
                body:new URLSearchParams({
                    produto:cardMista.dataset.mista,
                    inclusas:JSON.stringify(inclusasMista),
                    extras:JSON.stringify(extrasMista),
                    obs:document.getElementById('obs')?.value || ''
                })
            }).then(function(r){return r.text();}).then(function(t){
                if (t.trim() === 'Inserido com Sucesso') {
                    // <base href> pode apontar para HTTP e descartar a
                    // sessao HTTPS ao abrir o resumo. Manter a origem atual.
                    var urlCarrinhoMista = new URL('carrinho?loja=<?php echo rawurlencode($url_site); ?>', document.baseURI);
                    urlCarrinhoMista.protocol = window.location.protocol;
                    urlCarrinhoMista.host = window.location.host;
                    window.location.assign(urlCarrinhoMista.href);
                } else {
                    if (msgMista) msgMista.textContent = t;
                    cardMista.dataset.enviando = '0';
                    if (typeof Swal !== 'undefined' && Swal.fire)
                        Swal.fire({icon:'error',title:'Não foi possível adicionar',text:t.slice(0,300)});
                }
            }).catch(function(){
                cardMista.dataset.enviando = '0';
                if (msgMista) msgMista.textContent = 'Falha de conexão. Tente novamente.';
                if (typeof Swal !== 'undefined' && Swal.fire)
                    Swal.fire({icon:'error',title:'Falha de conexão',text:'Não foi possível adicionar a Mista. Tente novamente.'});
            });
            return;
        }
		if (requisicoesAdicionaisSabor.length > 0) {
			var pendentes = requisicoesAdicionaisSabor.slice();
			requisicoesAdicionaisSabor = [];
			$.when.apply($, pendentes).always(function(){ addCarrinho(); });
			return;
		}
		var variacao = $('#variacao_sel').val();
		var borda = $('#borda_sel').val();
		var mesa = "<?= $id_ab_mesa ?>";

		if (variacao == "") {
			if (ehTapiocasDoces) mostrarAvisoSelecaoSabor('Selecione o tamanho', 'Escolha um tamanho para continuar.');
			else alert("Selecione um Tamanho");
			return;
		}

		var ids = $('#ids').val();
		if (ids == "") {
			if (ehTapiocasDoces) mostrarAvisoSelecaoSabor('Selecione uma tapioca', 'Escolha pelo menos um sabor antes de adicionar ao carrinho.');
			else alert("Selecione pelo menos um sabor de pizza!");
			return;
		}

		var obs = $('#obs').val();
		var quantidade_sabores = $('#quantidade_sabores').val();

		var id_prod = ids.split("-");

		if (id_prod.length - 1 > quantidade_sabores) {
			if (ehTapiocasDoces) mostrarAvisoSelecaoSabor('Limite de sabores', 'Você pode escolher até ' + quantidade_sabores + ' sabor(es).');
			else alert('Você pode escolher só até ' + quantidade_sabores + ' Sabores!');
			return;
		}

		$.ajax({
			url: 'js/ajax/add-carrinho-pizza.php',
			method: 'POST',
			data: {
				variacao,
				ids,
				obs,
				borda,
				mesa
			},
			dataType: "text",

			success: function(mensagem) {
				if (mensagem.trim() == "Inserido com Sucesso") {
					if (ehTapiocasDoces) {
						mostrarAvisoSelecaoSabor('Adicionado ao carrinho', 'Sua tapioca foi adicionada com sucesso!', function() { window.location = 'carrinho?loja=<?php echo rawurlencode($url_site); ?>'; });
					} else {
						alert(mensagem);
						window.location = 'carrinho?loja=<?php echo rawurlencode($url_site); ?>';
					}
				} else {
					if (ehTapiocasDoces) mostrarAvisoSelecaoSabor('Não foi possível adicionar', mensagem);
					else alert(mensagem);
				}

			},

		});
	}

	function selecionarVar(sigla, id) {
		$('#variacao_sel').val(id);

		$.ajax({
			url: 'js/ajax/buscar_variacoes.php',
			method: 'POST',
			data: {
				id
			},
			dataType: "text",

			success: function(mensagem) {
				$('#quant_sabores').text(" até " + mensagem);
				$('#quantidade_sabores').val(mensagem);
			},

		});

	}


	function selecionarBorda(id) {
		var id = $('#borda_' + id).val();
		$('#borda_sel').val(id);

	}


	function selecionar(id) {
		var ids = $('#ids').val();
		if ($('#seletor-' + id).is(":checked") == true) {
			if (ids.indexOf(id + '-') === -1) $('#ids').val(ids + id + '-');
		} else {
			$('#ids').val(ids.replace(id + '-', ''));
			if (typeof ehTapiocasDoces !== 'undefined' && ehTapiocasDoces) {
				$.post('js/ajax/adicionais.php', {id_sabor:id, limpar_sabor:1, ids:$('#ids').val()});
				$('[id^="adicionais-sabor-"][id$="-' + id + '"]').hide();
				$('#seletor-' + id).closest('li').find('input[type="checkbox"]').not('#seletor-' + id).prop('checked', false);
				$('[id^="qtd-adc-' + id + '-"]').text('0');
			}
		}
	}

	var ehTapiocasDoces = <?php echo !empty($eh_tapiocas_com_adicionais_por_sabor) ? 'true' : 'false'; ?>;
	// Ao entrar pela Oferta da Semana, pré-selecionar somente o sabor ofertado.
	// O cliente continua podendo personalizar normalmente antes de comprar.
	<?php if ($url_site === 'rainhadastapiocas' && !empty($eh_tapiocas_com_adicionais_por_sabor)) { ?>
	$(function() {
		var idOferta = <?php echo (int)($_GET['oferta'] ?? 0); ?>;
		if (idOferta > 0) {
			var $saborOferta = $('#seletor-' + idOferta);
			if ($saborOferta.length && !$saborOferta.prop('disabled')) {
				$saborOferta.prop('checked', true);
				selecionar(idOferta);
				var itemOferta = $saborOferta.closest('li')[0];
				if (itemOferta) itemOferta.scrollIntoView({behavior:'smooth',block:'center'});
			}
		}
	});
	<?php } ?>

	function mostrarAvisoSelecaoSabor(titulo, mensagem, aoFechar) {
		titulo = titulo || 'Selecione o sabor';
		mensagem = mensagem || 'Selecione este sabor primeiro para escolher os adicionais.';
		var anterior = document.getElementById('aviso-selecao-sabor');
		if (anterior) anterior.remove();
		var fundo = document.createElement('div');
		fundo.id = 'aviso-selecao-sabor';
		fundo.setAttribute('role', 'presentation');
		fundo.style.cssText = 'position:fixed;inset:0;background:rgba(53,33,20,.48);z-index:2147483647;display:flex;align-items:center;justify-content:center;padding:20px;';
		fundo.innerHTML = '<div role="alertdialog" aria-modal="true" aria-labelledby="titulo-aviso-sabor" aria-describedby="texto-aviso-sabor" style="position:relative;background:#fffdf9;border:1px solid #efddc9;border-radius:20px;padding:36px 24px 28px;width:100%;max-width:420px;text-align:center;box-shadow:0 18px 55px rgba(78,43,20,.18);font-family:inherit;">' +
		'<button type="button" data-fechar-aviso aria-label="Fechar" style="position:absolute;right:16px;top:10px;border:0;background:none;color:#82451f;font-size:30px;cursor:pointer;">&times;</button>' +
		'<div aria-hidden="true" style="color:#a85b24;font-size:48px;line-height:1;margin-bottom:22px;">&#128722;</div>' +
		'<h2 id="titulo-aviso-sabor" style="font-size:24px;color:#753d1e;font-weight:750;margin:0 0 14px;">Selecione o sabor</h2>' +
		'<p id="texto-aviso-sabor" style="font-size:16px;color:#80634e;line-height:1.6;margin:0 0 26px;">Selecione este sabor primeiro para escolher os adicionais.</p>' +
		'<button type="button" data-fechar-aviso style="border:0;border-radius:11px;background:#a85b24;color:#fff;font-weight:750;padding:12px 25px;cursor:pointer;">ENTENDI</button></div>';
		fundo.querySelector('#titulo-aviso-sabor').textContent = titulo;
		fundo.querySelector('#texto-aviso-sabor').textContent = mensagem;
		document.body.appendChild(fundo);
		var fechar = function () { fundo.remove(); document.removeEventListener('keydown', tecla); if (typeof aoFechar === 'function') aoFechar(); };
		var tecla = function (e) { if (e.key === 'Escape') fechar(); };
		fundo.addEventListener('click', function(e) { if (e.target === fundo || e.target.closest('[data-fechar-aviso]')) fechar(); });
		document.addEventListener('keydown', tecla);
		fundo.querySelector('[data-fechar-aviso]').focus();
	}
	function toggleAdicionaisSabor(id, grupo) {
		if (!$('#seletor-' + id).is(':checked')) {
			mostrarAvisoSelecaoSabor();
			return;
		}
		$('#adicionais-sabor-' + (grupo || 'adicional') + '-' + id).stop(true, true).slideToggle(150);
	}
	function atualizarAdicionalSabor(idAdicional, idSabor, quantidade) {
		if (!$('#seletor-' + idSabor).is(':checked')) {
			mostrarAvisoSelecaoSabor();
			return;
		}
		$('#qtd-adc-' + idSabor + '-' + idAdicional).text(quantidade);
		var requisicao = $.ajax({url:'js/ajax/adicionais.php', method:'POST', dataType:'text', data:{id:idAdicional, quantidade:quantidade, id_sabor:idSabor, ids:$('#ids').val()}});
		requisicoesAdicionaisSabor.push(requisicao);
	}
	function aumAdicionalSabor(idAdicional, idSabor) {
		var atual = parseInt($('#qtd-adc-' + idSabor + '-' + idAdicional).text(), 10) || 0;
		atualizarAdicionalSabor(idAdicional, idSabor, atual + 1);
	}
	function dimAdicionalSabor(idAdicional, idSabor) {
		var atual = parseInt($('#qtd-adc-' + idSabor + '-' + idAdicional).text(), 10) || 0;
		if (atual > 0) atualizarAdicionalSabor(idAdicional, idSabor, atual - 1);
	}



	function func_adicional(id) {

		var id = $('#adicional_' + id).val();

		if ($('#adicional_' + id).is(":checked") == true) {
			var acao = 'Sim';
		} else {
			var acao = 'Não';
		}

		adicionar(id, acao, 'Sim');


	}



	function adicionar(id, quantidade) {

		$.ajax({
			url: 'js/ajax/adicionais.php',
			method: 'POST',
			data: {
				id,
				quantidade
			},
			dataType: "text",

			success: function(mensagem) {

				if (mensagem.trim() == "Alterado com Sucesso") {

				}

			},

		});
	}


	function selecVar(sigla, id) {
		$('#variacoes_' + sigla).prop('checked', true);
		selecionarVar(sigla, id)
	}

	function selectBorda(id) {
		$('#borda_' + id).prop('checked', true);
		selecionarBorda(id)
	}

	function selectAdc(id) {

		if ($('#adicional_' + id).is(":checked") == true) {
			var acao = 'Não';
			$('#adicional_' + id).prop('checked', false);
		} else {
			var acao = 'Sim';
			$('#adicional_' + id).prop('checked', true);
		}

		adicionar(id, acao, 'Sim');

	}



	function selectPizzas(id) {

		if ($('#seletor-' + id).is(":checked") == true) {
			$('#seletor-' + id).prop('checked', false);
		} else {
			$('#seletor-' + id).prop('checked', true);
		}

		selecionar(id);

	}
</script>



<script type="text/javascript">
	function aum(id, cat) {
		var quant = $("#quantidade_item_" + id).val();
		var quantidade = parseFloat(quant) + 1;

		$("#quantidade_item_" + id).val(quantidade);
		adicionar(id, quantidade)

	}

	function dim(id, cat) {
		var quant = $("#quantidade_item_" + id).val();
		var quantidade = parseFloat(quant) - 1;

		if (quantidade == -1) {
			var quant = $("#quantidade_item_" + id).val('0');
			return;
		}

		$("#quantidade_item_" + id).val(quantidade);
		adicionar(id, quantidade)



	}
</script>