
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
</style>
<?php } ?>
<!-- BOTÃO DO CARRINHO -->
<?php $bc_cart_rainha = ($url_site ?? $_SESSION['url_site'] ?? '') === 'rainhadastapiocas'; ?>
<?php if ($bc_cart_rainha) { ?>
<style>
.bc-cart-rainha{width:auto!important;flex:0 0 auto!important;margin-right:0!important}
.bc-cart-rainha .header__info-cart{margin:0!important}
.bc-cart-rainha .header__info-cart button{display:flex!important;align-items:center!important;justify-content:center!important;gap:9px;background:#a85b24!important;color:#fff!important;border-radius:24px!important;width:auto!important;height:auto!important;min-height:44px!important;padding:10px 14px!important;white-space:nowrap;line-height:1.2!important}
.bc-cart-rainha .header__info-cart button i{display:inline-flex!important;align-items:center!important;justify-content:center!important;gap:8px;width:auto!important;height:auto!important;min-width:0!important;background:transparent!important;border:0!important;border-radius:0!important;padding:0!important;margin:0!important;position:static!important;line-height:1.2!important}
.bc-cart-rainha .header__info-cart button i img{width:19px!important;height:19px!important;display:block!important;filter:brightness(0) invert(1)}
.bc-cart-rainha #total-itens-carrinho{flex:0 0 auto!important;position:static!important;transform:none!important;inset:auto!important;margin:0!important;background:#fff!important;color:#a85b24!important;min-width:20px;height:20px;line-height:20px;border-radius:50%;text-align:center}
@media(min-width:768px){.bc-cart-rainha .header__info-cart button{min-width:172px!important}.bc-cart-rainha .header__info-cart button i::after{content:"Meu carrinho";display:block!important;font-size:14px;font-weight:600;font-style:normal;color:#fff;white-space:nowrap;margin:0!important}}
@media(max-width:767px){.bc-cart-rainha .header__info-cart button{gap:6px;padding:8px 10px!important;border-radius:15px!important;height:44px!important}.bc-cart-rainha #total-itens-carrinho{min-width:18px;height:18px;line-height:18px}}
 .bc-drawer-rainha{background:#fffaf5!important;color:#512c24!important;max-width:100vw;box-sizing:border-box}
.bc-drawer-rainha .tpcart__title{background:#fff0df!important;color:#82451f!important;border-bottom:1px solid #efddc9}
.bc-drawer-rainha .tpcart__close{color:#82451f!important}
.bc-drawer-rainha .tpcart__item{background:#fffdf9!important;border:1px solid #efddc9;border-radius:14px!important;padding:12px 44px 12px 12px!important;gap:10px;box-shadow:0 3px 10px rgba(100,58,29,.05)}
.bc-drawer-rainha .tpcart__img{flex:0 0 60px;width:60px;margin-right:0!important}
.bc-drawer-rainha .tpcart__img img{width:60px;height:60px;object-fit:cover;border-radius:10px}
.bc-drawer-rainha .tpcart__content{min-width:0;overflow-wrap:anywhere}
.bc-drawer-rainha .tpcart__content-title,.bc-drawer-rainha .quantity{color:#512c24!important}
.bc-drawer-rainha .tpcart__cart-price .text-success,.bc-drawer-rainha .heilight-price{color:#a85b24!important;font-weight:700}
.bc-drawer-rainha .tpcart__item .icon-x-circle{color:#a85b24!important;font-size:20px}
.bc-drawer-rainha .tpcart__checkout{background:#fffaf5!important}
.bc-drawer-rainha .tpcart__total-price{border-color:#efddc9!important;color:#512c24!important}
.bc-drawer-rainha .tpcheck-btn{background:#a85b24!important;color:#fff!important;border-radius:12px!important;min-height:48px;display:flex;align-items:center;justify-content:center}
.bc-drawer-rainha .tpcheck-btn:hover{background:#87441b!important}
@media(max-width:767px){.bc-drawer-rainha .tpcart__img{width:48px;flex-basis:48px}.bc-drawer-rainha .tpcart__img img{width:48px;height:48px}}
</style>
<?php } ?>
<div class="col-xl-3 mr-5<?php echo $bc_cart_rainha ? ' bc-cart-rainha' : ''; ?>">
  <div class="header__info d-flex align-items-center">
    <div class="header__info-cart tpcolor__oasis ml-10 tp-cart-toggle">
      <button type="button" aria-label="Meu carrinho"><i><img src="img/icon/cart-1.svg" alt=""></i>
        <span id="total-itens-carrinho"></span>
      </button>
    </div>
  </div>
</div>



<!-- header-cart-start -->
<div class="tpcartinfo tp-cart-info-area p-relative<?php echo $bc_cart_rainha ? ' bc-drawer-rainha' : ''; ?>">
  <button class="tpcart__close"><i class="icon-x"></i></button>
  <div class="tpcart">
    <h4 class="tpcart__title">CARRINHO</h4>
    <div class="tpcart__product" style="display:flex;flex-direction:column;max-height:80vh;">
      <div class="tpcart__product-list" style="flex:1;min-height:0;overflow-y:auto;">
        <ul id="listar-itens-carrinho-icone" style="margin:0;padding:0;list-style:none;">
          <!-- itens do carrinho aqui -->
        </ul>
      </div>
      <div class="tpcart__checkout">
        <div class="tpcart__total-price d-flex justify-content-between align-items-center">
          <span> Subtotal:</span>
          <span class="heilight-price">R$ <span id="total-carrinho-icone"></span></span>
        </div>
        <div class="tpcart__checkout-btn">
          <a class="tpcheck-btn link-neutro2" href="carrinho?loja=<?php echo rawurlencode($url_site); ?>">VER CARRINHO</a>
        </div>
      </div>
    </div>
  </div>
</div>



<!-- JS here -->

<script src="assets/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/nice-select.js"></script>
<script src="assets/js/main.js"></script>



<script type="text/javascript">
  $(document).ready(function() {
    listarCarrinhoIcone()
  });

  function listarCarrinhoIcone() {

    $.ajax({
      url: 'js/ajax/listar-itens-carrinho-icone.php',
      method: 'POST',
      data: {},
      dataType: "html",

      success: function(result) {
        //alert(result)
        $("#listar-itens-carrinho-icone").html(result);

      }
    });
  }
</script>