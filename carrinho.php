<?php
@session_start();
require_once("cabecalho.php");
$bc_voltar_url = 'site/' . rawurlencode($url_site);
$bc_voltar_label = (strtolower(trim((string)($url_site ?? $_SESSION['url_site'] ?? ''), '/')) === 'atacadaodascarnes') ? 'Voltar ao catálogo' : 'Voltar ao cardápio';
$bc_categoria_id = (int)($_SESSION['bc_categoria_retorno'][(string)$id_empresa] ?? 0);
if ($bc_categoria_id > 0) {
  $bc_cat_query = $pdo->prepare("SELECT url, mais_sabores FROM categorias WHERE id = ? AND empresa = ? AND ativo = 'Sim' LIMIT 1");
  $bc_cat_query->execute([$bc_categoria_id, $id_empresa]);
  $bc_cat = $bc_cat_query->fetch(PDO::FETCH_ASSOC);
  if ($bc_cat && !empty($bc_cat['url'])) {
    $bc_voltar_url = ($bc_cat['mais_sabores'] === 'Sim' ? 'categoria-sabores-' : 'categoria-') . rawurlencode($bc_cat['url']) . '?loja=' . rawurlencode($url_site);
    $bc_voltar_label = 'Voltar à categoria';
  }
}


$sessao = @$_SESSION['sessao_usuario'];
$nome_mesa = @$_SESSION['nome_mesa'];
$pedido_balcao = @$_SESSION['pedido_balcao'];
$pedido_balcao = @$_SESSION['pedido_balcao'];
// Formatando a data e hora para exibir apenas horas e minutos
$horario_aberturaF = date('H:i', strtotime($horario_abertura));
// Formatando a data e hora para exibir apenas horas e minutos
$horario_fechamentoF = date('H:i', strtotime($horario_fechamento));


if (@$_SESSION['nome_mesa'] != '') {
  unset($pedido_balcao);
}


$id_edicao = 0;
if (@$_SESSION['id_edicao'] != "") {
  $id_edicao = $_SESSION['id_edicao'];
}


if($id_edicao == ""){
// VERFICAR SE ESTÁ ABERTO O ESTABELICMENTO

if ($nome_mesa == '' and $pedido_balcao == "") {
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
                    window.location.href = 'index';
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
                    window.location.href = 'index';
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
                    window.location.href = 'index';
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
                    window.location.href = 'index';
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

<style type="text/css">
  body {
    background: #f2f2f2;
  }
</style>
<?php if (strtolower(trim((string)($url_site ?? $_SESSION['url_site'] ?? ''), '/')) === 'atacadaodascarnes') { ?>
<script>document.documentElement.classList.add('bc-atacadao-cart');</script>
<style id="bc-atacadao-cart-theme">
html.bc-atacadao-cart body{background:#f5f5f5!important;color:#111!important}
html.bc-atacadao-cart body .navbar{background:#0b0b0b!important;border-bottom:3px solid #e30613!important}
html.bc-atacadao-cart body .navbar-brand,html.bc-atacadao-cart body .navbar-brand span{color:#fff!important}
html.bc-atacadao-cart body .bc-unified-header a.bc-unified-back,html.bc-atacadao-cart body .bc-voltar-carrinho,html.bc-atacadao-cart body .btn-warning,html.bc-atacadao-cart body .btn-success,html.bc-atacadao-cart body .tpcheck-btn{background:#e30613!important;border-color:#e30613!important;color:#fff!important}
html.bc-atacadao-cart body #listar-itens-carrinho > *,html.bc-atacadao-cart body .list-group-item,html.bc-atacadao-cart body .accordion-item,html.bc-atacadao-cart body .total-pedido,html.bc-atacadao-cart body .area-pedidos,html.bc-atacadao-cart body .total-finalizar{background:#fff!important;border-color:#ddd!important}
html.bc-atacadao-cart body .nome-produto,html.bc-atacadao-cart body .bc-carrinho-vazio h2,html.bc-atacadao-cart body .popup h3{color:#111!important}
html.bc-atacadao-cart body .bc-carrinho-vazio p,html.bc-atacadao-cart body .popup p{color:#555!important}
html.bc-atacadao-cart body .bc-carrinho-vazio i.bi-bag-x,html.bc-atacadao-cart body .valor-carrinho-it,html.bc-atacadao-cart body .bi-trash3,html.bc-atacadao-cart body .heilight-price{color:#e30613!important}
html.bc-atacadao-cart body .carrinho-qtd,html.bc-atacadao-cart body .accordion-button:not(.collapsed){background:#fce8ea!important;color:#9b111e!important}
html.bc-atacadao-cart body .menos-mais,html.bc-atacadao-cart body button[onclick^="excluirCarrinho"],html.bc-atacadao-cart body #bc-consulta-solicitar,html.bc-atacadao-cart body #bc-consulta-aceitar{background:#e30613!important;border-color:#e30613!important;color:#fff!important}
html.bc-atacadao-cart body .popup{background:#fff!important;border-color:#ddd!important;color:#111!important}
html.bc-atacadao-cart body .popup button[onclick^="fecharExcluir"]{color:#9b111e!important;border-color:#ddd!important}
html.bc-atacadao-cart body .accordion-button,html.bc-atacadao-cart body .group .label{color:#111!important}
html.bc-atacadao-cart body input:focus,html.bc-atacadao-cart body select:focus{border-color:#e30613!important}
html.bc-atacadao-cart body .form-check-input:checked{background-color:#e30613!important;border-color:#e30613!important}
html.bc-atacadao-cart body .select2-results__option--highlighted{background:#e30613!important;color:#fff!important}
html.bc-atacadao-cart body .tpcartinfo,html.bc-atacadao-cart body .tpcart__checkout,html.bc-atacadao-cart body .tpcart__item{background:#fff!important;color:#111!important;border-color:#ddd!important}
html.bc-atacadao-cart body .tpcart__title{background:#0b0b0b!important;color:#fff!important}
html.bc-atacadao-cart body .tpcart__content-title,html.bc-atacadao-cart body .tpcart__total-price{color:#111!important}
html.bc-atacadao-cart body:has(#listar-itens-carrinho [data-carrinho-vazio="1"]) .area-pedidos{display:none!important}

/* Atacadao: override shared cart header and AJAX empty-state button. */
html.bc-atacadao-cart body .main-container .navbar.bc-unified-header .navbar-brand,
html.bc-atacadao-cart body .main-container .navbar.bc-unified-header .navbar-brand > span,
html.bc-atacadao-cart body .bc-unified-header .navbar-brand > span{color:#fff!important}
html.bc-atacadao-cart body #listar-itens-carrinho .bc-carrinho-vazio a.btn.btn-warning,
html.bc-atacadao-cart body #listar-itens-carrinho .bc-carrinho-vazio a.btn.btn-warning:visited{background:#e30613!important;background-image:none!important;border-color:#e30613!important;color:#fff!important}
html.bc-atacadao-cart body #listar-itens-carrinho .bc-carrinho-vazio a.btn.btn-warning:hover,
html.bc-atacadao-cart body #listar-itens-carrinho .bc-carrinho-vazio a.btn.btn-warning:focus,
html.bc-atacadao-cart body #listar-itens-carrinho .bc-carrinho-vazio a.btn.btn-warning:active{background:#9b111e!important;background-image:none!important;border-color:#9b111e!important;color:#fff!important}
html.bc-atacadao-cart body #listar-itens-carrinho .bc-carrinho-vazio a.btn.btn-warning i{color:#fff!important}
</style>
<?php } ?>


<style>
/* Resumo do carrinho no mesmo padrão do checkout. */
body { background:#fffaf5 !important; color:#493425; }
.main-container { max-width:1360px; margin:0 auto; padding:0 14px; }
.main-container .navbar { background:#fffdf9 !important; border-bottom:1px solid #efddc9; box-shadow:0 3px 16px rgba(94,53,25,.09) !important; }
.main-container .navbar .container-fluid { max-width:1360px; margin:auto; }
.main-container .navbar-brand { display:flex; align-items:center; gap:12px; color:#753d1e; font-weight:750; }
.main-container .navbar-brand a { color:#a85b24; }
.main-container .navbar-brand .bc-resumo-logo{width:48px;height:48px;flex:0 0 48px;object-fit:contain;border-radius:50%;clip-path:circle(49% at 50% 50%)}
@media(max-width:767px){.main-container .navbar-brand .bc-resumo-logo{width:32px;height:32px;flex-basis:32px}.main-container .navbar-brand:has(.bc-resumo-logo){min-width:0;white-space:normal}.main-container .navbar-brand:has(.bc-resumo-logo) span{font-size:11px!important}}
.main-container .navbar-brand span { font-size:18px !important; margin-left:0 !important; }
.main-container .btn-warning,.area-pedidos .btn-warning { background:#a85b24 !important; border:1px solid #a85b24 !important; color:#fff !important; font-weight:750; border-radius:11px; padding:10px 17px; }
.main-container .btn-warning:hover,.area-pedidos .btn-warning:hover { background:#87441b !important; }
#listar-itens-carrinho { margin-top:92px !important; margin-bottom:190px !important; padding:0; overflow:visible !important; height:auto !important; display:flex; flex-direction:column; gap:14px; }
#listar-itens-carrinho > li,#listar-itens-carrinho > .list-group-item,#listar-itens-carrinho > div { background:#fff !important; border:1px solid #efddc9 !important; border-radius:16px !important; box-shadow:0 5px 20px rgba(100,58,29,.065) !important; padding:16px !important; }
#listar-itens-carrinho .list-group-item { border-color:#efddc9 !important; }
#listar-itens-carrinho .bg-light,#listar-itens-carrinho .bg-secondary { background:#fff2e4 !important; }
#listar-itens-carrinho button { border-radius:9px; }
#listar-itens-carrinho .btn-warning { background:#a85b24 !important; color:#fff !important; }
#listar-itens-carrinho img { max-width:100%; object-fit:cover; }
.area-pedidos { background:#fffdf9 !important; border-top:1px solid #efddc9 !important; box-shadow:0 -5px 20px rgba(95,54,25,.08); padding:12px max(14px,calc((100vw - 1360px)/2 + 14px)) !important; }
.area-pedidos .total-pedido { background:#fff !important; border:1px solid #efddc9 !important; border-radius:12px !important; padding:12px 16px !important; color:#503827; }
/* Subtotal e ação final usam exatamente a mesma largura e centro. */
.area-pedidos .total-pedido,
.area-pedidos .abaixo {
  box-sizing:border-box !important;
  width:min(100%, 360px) !important;
  max-width:360px !important;
  margin-left:auto !important;
  margin-right:auto !important;
}
.area-pedidos .total-pedido::after { content:""; display:block; clear:both; }
.area-pedidos .abaixo {
  margin-top:18px !important;
  display:flex !important;
  justify-content:center !important;
  align-items:stretch !important;
}
.area-pedidos .abaixo > .btn-lg {
  box-sizing:border-box !important;
  display:inline-flex !important;
  align-items:center !important;
  justify-content:center !important;
  flex-wrap:nowrap !important;
  gap:10px;
  width:100% !important;
  min-width:0 !important;
  max-width:100% !important;
  margin:0 !important;
  padding:13px 12px !important;
  font-size:clamp(14px, 3.8vw, 20px) !important;
  white-space:nowrap;
  text-align:center;
}
.area-pedidos .abaixo > .btn-lg i { flex-shrink:0; }
@media(max-width:767px) {
 .main-container { padding:0 10px; }
 .main-container .navbar-brand { gap:6px; }
 .main-container .navbar-brand span { font-size:13px !important; }
 .main-container .btn-warning { font-size:12px; padding:8px 10px; }
 #listar-itens-carrinho { margin-top:78px !important; margin-bottom:175px !important; gap:10px; }
 #listar-itens-carrinho > li,#listar-itens-carrinho > .list-group-item,#listar-itens-carrinho > div { padding:12px !important; }
 .area-pedidos { padding:10px !important; }
}
@media(min-width:768px){
#listar-itens-carrinho{width:min(100%,960px)!important;margin-left:auto!important;margin-right:auto!important}
#listar-itens-carrinho .bc-cart-product-photo{width:64px!important;height:64px!important;border-radius:12px;vertical-align:middle;margin-right:10px}
#listar-itens-carrinho .nome-produto{font-size:18px;color:#512c24}
#listar-itens-carrinho .carrinho-qtd{background:#fff2e4!important;border-radius:12px;padding:10px!important;margin-top:12px}
#listar-itens-carrinho .menos-mais{background:#a85b24!important;color:#fff!important;border-radius:8px;min-width:34px;text-align:center}
#listar-itens-carrinho .qtd-item-carrinho{background:#fff!important;border-radius:8px}
#listar-itens-carrinho .valor-carrinho-it{color:#a85b24!important;background:transparent!important}
.area-pedidos{position:fixed!important;left:0!important;right:0!important;bottom:0!important;width:100%!important;height:auto!important;display:flex!important;flex-direction:column!important;align-items:center!important;gap:10px!important;padding:12px 20px!important;box-sizing:border-box!important}
.area-pedidos .total-pedido,.area-pedidos .abaixo{position:static!important;float:none!important;transform:none!important;inset:auto!important;width:min(100%,420px)!important;max-width:420px!important;margin:0 auto!important}
.area-pedidos .abaixo{margin-top:0!important}
}
/* Acessibilidade e toque no resumo do pedido. */
#listar-itens-carrinho button,
#listar-itens-carrinho .btn,
.area-pedidos .abaixo .btn-lg{
  min-height:44px;
  touch-action:manipulation;
}
#listar-itens-carrinho button:focus-visible,
#listar-itens-carrinho a:focus-visible,
.area-pedidos a:focus-visible,
.main-container .navbar a:focus-visible{
  outline:3px solid #a85b24;
  outline-offset:3px;
}
#listar-itens-carrinho .tpproduct__price,
#listar-itens-carrinho .preco,
#listar-itens-carrinho .valor{
  font-variant-numeric:tabular-nums;
}
.area-pedidos #total-do-pedido{font-variant-numeric:tabular-nums}
@media(max-width:767px){
  #listar-itens-carrinho{overflow-wrap:anywhere}
  #listar-itens-carrinho .btn{white-space:normal}
  .area-pedidos{padding-bottom:calc(10px + env(safe-area-inset-bottom,0px))!important}
}
</style>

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
        
        <?php if ($url_site === 'rainhadastapiocas') { ?>
          <img class="bc-resumo-logo" src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_sistema) ?>" alt="Rainha das Tapiocas">
        <?php } ?>
        <span style="margin-left: 15px; font-size:14px">RESUMO DO PEDIDO <?php echo $nome_mesa ?> <?php echo @$_SESSION['pedido_balcao'] ?></span>

      </div>

      <a class="bc-unified-back" href="<?php echo htmlspecialchars($bc_voltar_url, ENT_QUOTES, 'UTF-8'); ?>" aria-label="<?php echo $bc_voltar_label; ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span><?php echo $bc_voltar_label; ?></span></a>

      <a class="" href="site/<?php echo $url_site ?>">
        <div class="">
          <button type="button" class="btn btn-warning btn-sm">Comprar Mais?</button>
        </div>
      </a>


    </div>
  </nav>



  <ol class="list-group" style="margin-top: 65px; margin-bottom: 95px; overflow: scroll; height:100%; scrollbar-width: thin;"
    id="listar-itens-carrinho">
  </ol>


</div>


<div class="area-pedidos">
  <div class="total-pedido" style="border: solid 1px #ababab; border-radius: 10px;">
    <big>
      <span><b>SUB TOTAL</b></span>
      <span class="direita"> <b>R$ <span id="total-do-pedido"></span></b></span>
    </big>
  </div>


  <div class="d-grid gap-2 mt-4 abaixo">

    <?php if($id_edicao > 0){ ?>
          <a href='' onclick="window.close()" class="btn btn-warning btn-lg">Finalizar Edição <i class="fal fa-long-arrow-right"></i></a>
    <?php }else{ ?>

      <?php if ($nome_mesa == "") { ?>
        <a href='finalizar?loja=<?php echo rawurlencode($url_site); ?>' class="btn btn-warning btn-lg">Finalizar Pedido <i class="fal fa-long-arrow-right"></i></a>
      <?php } else { ?>
        
      <?php } ?>


  <?php } ?>
  </div>
</div>


</body>

</html>





<!-- Modal -->
<div class="modal fade" id="modalObs" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel"><span id="nome_item"></span></h5>
        <button type="button" id="btn-fechar-obs" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="form-obs">
        <div class="modal-body">
          <div class="destaque-qtd">
            <b>OBSERVAÇÕES</b>
            <div class="form-group mt-3">
              <textarea maxlength="255" class="form-control" type="text" name="obs" id="obs" placeholder="Deseja adicionar alguma Observação?"></textarea>
            </div>
          </div>

          <input type="hidden" name="id" id="id_obs">
          <br><small>
            <div id="mensagem-obs" align="center"></div>
          </small>
        </div>
        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Salvar</button>
        </div>
      </form>
    </div>
  </div>
</div>




<!-- Modal -->
<div class="modal fade" id="modalAdc" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel"><span id="nome_item_adc"></span></h5>
        <button type="button" id="btn-fechar-adc" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div id="listar-adc-carrinho">

        </div>

      </div>
    </div>
  </div>
</div>


<!-- Modal -->
<div class="modal fade" id="modalGrades" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="exampleModalLabel"><span id="nome_item_grade"></span></h5>
        <button type="button" id="btn-fechar-grade" class="btn-close" data-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        <div id="listar-grade-carrinho">

        </div>

      </div>
    </div>
  </div>
</div>


<script type="text/javascript">
  $(document).ready(function() {
    listarCarrinho()
  });

  function listarCarrinho() {

    $.ajax({
      url: 'js/ajax/listar-itens-carrinho.php',
      method: 'POST',
      data: {},
      dataType: "html",

      success: function(result) {

        $("#listar-itens-carrinho").html(result);
        // Nao oferecer finalizacao enquanto nao houver produtos no carrinho.
        var vazio = $("#listar-itens-carrinho [data-carrinho-vazio='1']").length > 0;
        $(".area-pedidos .abaixo a[href^='finalizar']").toggle(!vazio);
        $(".area-pedidos .total-pedido").toggle(!vazio);

      }
    });
  }
</script>


<script type="text/javascript">
  $("#form-obs").submit(function() {

    event.preventDefault();
    var formData = new FormData(this);

    $.ajax({
      url: 'js/ajax/editar-obs-carrinho.php',
      type: 'POST',
      data: formData,

      success: function(mensagem) {
        $('#mensagem-obs').text('');
        $('#mensagem-obs').removeClass()
        if (mensagem.trim() == "Salvo com Sucesso") {
          $('#btn-fechar-obs').click();
          listarCarrinho();

        } else {

          $('#mensagem-obs').addClass('text-danger')
          $('#mensagem-obs').text(mensagem)
        }


      },

      cache: false,
      contentType: false,
      processData: false,

    });

  });
</script>