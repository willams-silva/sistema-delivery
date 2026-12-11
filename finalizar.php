<?php
@session_start();
require_once("cabecalho.php");
require_once("js/ajax/ApiConfig.php");

$sessao = @$_SESSION['sessao_usuario'];
$id_usuario = @$_SESSION['id'];

$sessao_pedido_balcao = @$_SESSION['pedido_balcao'];



if(empty($_SESSION['bc_consulta_csrf'])) $_SESSION['bc_consulta_csrf']=bin2hex(random_bytes(32));
$bc_consulta_ativo=false;
try {$bcq=$pdo->prepare("SELECT ativo FROM bc_frete_consulta_config WHERE empresa=?");$bcq->execute([(int)$id_empresa]);$bc_consulta_ativo=(int)$bcq->fetchColumn()===1;}catch(PDOException $e){}
$total_carrinho = 0;
$total_carrinhoF = 0;
$query = $pdo->query("SELECT * FROM carrinho where sessao = '$sessao' and empresa = '$id_empresa' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);


if ($total_reg == 0) {
  // Sem itens, devolve o cliente ao resumo com a mensagem de carrinho vazio.
  header('Location: carrinho?loja=' . rawurlencode($url_site));
  exit();
} else {
  for ($i = 0; $i < $total_reg; $i++) {
    foreach ($res[$i] as $key => $value) {
    }

    $id = $res[$i]['id'];
    $total_item = $res[$i]['total_item'];
    $produto = $res[$i]['produto'];
    $pedido = $res[$i]['pedido'];
    $quantidade_it = $res[$i]['quantidade'];

    $total_item = $total_item * $quantidade_it;

    $total_carrinho += $total_item;
    
  }
}

$total_carrinho += $taxa_extra;
$total_carrinhoF = number_format($total_carrinho, 2, ',', '.');

$esconder_opc_delivery = '';
$valor_entrega = '';
$clicar_sim = '#collapseTwo';
$numero_colapse = '4';

$taxa_entregaF = 0;
$taxa_entrega = 0;

$nome_cliente = "";
$tel_cliente = "";
$rua = "";
$numero = "";
$bairro = "";
$complemento = "";

$ocultar_retirar = '';
$ocultar_consumir = '';
$ocultar_delivery = '';

if($retirar_local == "Não"){
  $ocultar_retirar = 'none';
}

if($entrega_delivery == "Não"){
  $ocultar_delivery = 'none';
}

if($consumir_local == "Não"){
  $ocultar_consumir = 'none';
}


$visualizar_pagamento = '';
if($somente_pix_delivery == 'Sim'){
  $visualizar_pagamento = 'none';
}

?>
<style>
  .telefone_user::placeholder {
    font-size: 20px;
    color: #999;
  }

  #nome::placeholder {
    font-size: 20px;
    color: #888; /* opcional, muda a cor do placeholder */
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
</style>
<?php } ?>

<style>
/* Checkout: identidade visual acolhedora do cardápio, isolada desta página. */
body.checkout-cardapio { background:#fffaf5; color:#493425; }
.checkout-cardapio .main-container { max-width:1050px; margin:0 auto; padding:0 14px; }
.checkout-cardapio .navbar { background:#fffdf9 !important; border-bottom:1px solid #f0dfce; box-shadow:0 3px 16px rgba(94,53,25,.09) !important; }
.checkout-cardapio .navbar-brand { color:#753d1e; font-weight:750; display:flex; align-items:center; gap:12px; font-size:clamp(15px,2.5vw,20px); }
.checkout-cardapio .navbar-brand img { width:64px; max-height:58px; object-fit:contain; }
.checkout-cardapio .navbar-brand img.bc-checkout-logo-rainha{width:58px;height:58px;aspect-ratio:1;object-fit:contain;border-radius:50%!important;clip-path:circle(49% at 50% 50%)}
@media(max-width:767px){.checkout-cardapio .navbar-brand img.bc-checkout-logo-rainha{width:47px;height:47px}}
.checkout-cardapio #accordionExample { margin-top:90px !important; margin-bottom:215px !important; overflow:visible !important; height:auto !important; display:grid; gap:14px; }
.checkout-cardapio .accordion-item { border:1px solid #efddc9; border-radius:16px !important; overflow:hidden; background:#fff; box-shadow:0 4px 20px rgba(100,58,29,.055); }
.checkout-cardapio .accordion-button { padding:19px 22px; font-size:15px !important; font-weight:750; color:#75401f; background:#fff; box-shadow:none; }
.checkout-cardapio .accordion-button:not(.collapsed) { background:#fff2e4; color:#8d4a20; box-shadow:none; }
.checkout-cardapio .accordion-button:focus { box-shadow:0 0 0 2px #e5b88c; }
.checkout-cardapio .accordion-button::after { filter:sepia(1) saturate(1.5); }
.checkout-cardapio .accordion-body { padding:22px; }
.checkout-cardapio .list-group { padding-left:0; gap:9px; }
.checkout-cardapio .list-group-item { border:1px solid #eedfce; border-radius:12px !important; padding:16px; cursor:pointer; color:#553b2a; background:#fffdfb; }
.checkout-cardapio .list-group-item:hover { background:#fff2e5; }
.checkout-cardapio .form-check-input:checked { background-color:#a85b24; border-color:#a85b24; }
.checkout-cardapio .group .input { color:#50392b; border-bottom-color:#cbb29a; }
.checkout-cardapio .group .label { color:#87674d; }
.checkout-cardapio .group .input:focus { border-bottom-color:#a85b24; }
.checkout-cardapio .btn-success, .checkout-cardapio .btn-warning { background:#a85b24 !important; border-color:#a85b24 !important; color:#fff !important; border-radius:11px; font-weight:700; padding:11px 19px; }
.checkout-cardapio .btn-success:hover, .checkout-cardapio .btn-warning:hover { background:#87441b !important; }
.checkout-cardapio .btn-danger { background:#fff; border-color:#d8bba3; color:#7b4d2d; border-radius:11px; padding:11px 19px; }
.checkout-cardapio .total-finalizar {
  background:#fffdf9;
  border-top:1px solid #ead7c3;
  box-shadow:0 -5px 20px rgba(95,54,25,.08);
  padding:14px 16px calc(14px + env(safe-area-inset-bottom, 0px)) !important;
  box-sizing:border-box !important;
  left:0 !important;
  right:0 !important;
  width:100% !important;
  max-width:none !important;
  margin:0 !important;
}
.checkout-cardapio .total-finalizar .total-pedido {
  min-height:0 !important;
  height:auto !important;
}
.checkout-cardapio .total-finalizar .total-pedido > big {
  display:flex !important;
  justify-content:space-between !important;
  align-items:center !important;
  gap:8px !important;
  flex-wrap:nowrap !important;
  font-size:15px !important;
  line-height:1.4 !important;
}
.checkout-cardapio .total-finalizar .total-pedido > big > span { font-size:inherit !important; }
.checkout-cardapio .total-finalizar .total-pedido > big .direita {
  float:none !important;
  margin-left:auto !important;
  white-space:nowrap !important;
}
@media(max-width:380px) {
  .checkout-cardapio .total-finalizar .total-pedido > big { font-size:13px !important; }
}
.checkout-cardapio .total-pedido {
  box-sizing:border-box !important;
  width:min(100%,360px) !important;
  max-width:360px !important;
  margin-left:auto !important;
  margin-right:auto !important;
  background:#fff !important;
  border:1px solid #efddc9 !important;
  border-radius:12px !important;
  padding:12px 16px !important;
  color:#503827 !important;
}
.checkout-cardapio .total-pedido::after { content:"";display:block;clear:both; }
.checkout-cardapio .total-finalizar .abaixo {
  box-sizing:border-box !important;
  width:min(100%,360px) !important;
  max-width:360px !important;
  margin-left:auto !important;
  margin-right:auto !important;
}
.checkout-cardapio #botao_finalizar {
  box-sizing:border-box !important;
  display:inline-flex !important;
  justify-content:center !important;
  align-items:center !important;
  gap:10px;
  width:min(100%,360px) !important;
  max-width:360px !important;
  margin:0 auto !important;
  padding:13px 12px !important;
  border-radius:12px !important;
  font-size:clamp(14px,3.8vw,20px) !important;
  font-weight:750 !important;
  white-space:nowrap;
  text-align:center;
}
.checkout-cardapio .total-finalizar .abaixo { display:flex !important; justify-content:center !important; align-items:center !important; margin-top:18px !important; }
.checkout-cardapio #botao_finalizar i { font-size:1.1em; line-height:1; }
.checkout-cardapio #area-endereco button[title="Buscar Localização"] { background:#a85b24 !important; border-radius:9px; width:36px !important; height:36px !important; }
.checkout-cardapio #area-endereco button[title="Buscar Localização"] i { color:#fff !important; }
@media(max-width:767px) {
  .checkout-cardapio .main-container { padding:0 10px; }
  .checkout-cardapio #accordionExample { margin-top:77px !important; margin-bottom:240px !important; gap:10px; }
  .checkout-cardapio .accordion-body { padding:16px 13px; }
  .checkout-cardapio .accordion-button { padding:16px 13px; font-size:13px !important; }
  .checkout-cardapio .navbar-brand img { width:47px; }
  .checkout-cardapio .navbar-brand { gap:7px; }
  .checkout-cardapio #area-endereco .col-4 { width:55%; }
  .checkout-cardapio #area-endereco .col-7 { min-width:0; }
  .checkout-cardapio #area-endereco .group .input { max-width:100%; }
}
</style>

<style>
/* Retorno visivel ao carrinho durante o checkout, inclusive no celular. */
.checkout-cardapio .bc-voltar-carrinho{
  display:inline-flex;align-items:center;justify-content:center;gap:7px;
  min-height:44px;padding:9px 12px;border:1px solid #e8c9a9;
  border-radius:11px;background:#fff8ee;color:#82451f;
  font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap;
}
.checkout-cardapio .bc-voltar-carrinho:hover{background:#fff0dc;color:#753d1e}
.checkout-cardapio .bc-voltar-carrinho:focus-visible{outline:3px solid #a85b24;outline-offset:2px}
@media(max-width:575px){
  .checkout-cardapio .bc-voltar-carrinho{padding:9px;min-width:44px}
  .checkout-cardapio .bc-voltar-carrinho span{display:none}
}
</style>
<style>
/* Checkout mobile: leitura e preenchimento confortaveis sem alterar validacoes. */
.checkout-cardapio input:not([type="radio"]):not([type="checkbox"]):not([type="hidden"]),
.checkout-cardapio textarea,
.checkout-cardapio select{font-size:16px}
.checkout-cardapio input:focus-visible,
.checkout-cardapio textarea:focus-visible,
.checkout-cardapio select:focus-visible{outline:2px solid #a85b24;outline-offset:2px}
@media(max-width:767px){
 .checkout-cardapio .accordion-body{padding:16px!important}
 .checkout-cardapio .accordion-button{padding:16px!important;line-height:1.4}
 .checkout-cardapio #telefone,.checkout-cardapio #nome{
   max-width:100%!important;box-sizing:border-box!important;
 }
 .checkout-cardapio #area-endereco .row{row-gap:12px}
 .checkout-cardapio #area-endereco .group .input{max-width:100%!important}
 .checkout-cardapio .list-group-item{padding:13px!important}
}
</style>
<style>
/* Pagamento: cartoes visuais sem alterar names, onchange ou integracoes. */
.checkout-cardapio .bc-opcoes-pagamento{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0}
.checkout-cardapio .bc-opcoes-pagamento>.form-check{
 width:auto;max-width:none;min-width:0;margin:0;padding:0;
 border:1px solid #e9d4bd;border-radius:12px;background:#fffdf9;
 transition:background .15s,border-color .15s,box-shadow .15s;
}
.checkout-cardapio .bc-opcoes-pagamento>.form-check small{
 display:flex;align-items:center;justify-content:space-between;gap:8px;
 min-height:52px;padding:12px;font-size:14px;font-weight:700;color:#67472f;
 cursor:pointer;
}
.checkout-cardapio .bc-opcoes-pagamento .form-check-input{
 position:static;float:none;margin:0;flex-shrink:0;cursor:pointer;
}
.checkout-cardapio .bc-opcoes-pagamento>.form-check:has(input:checked){
 background:#fff0df;border-color:#a85b24;box-shadow:0 0 0 1px #a85b24;
}
.checkout-cardapio .bc-opcoes-pagamento>.form-check:focus-within{
 outline:2px solid #a85b24;outline-offset:2px;
}
@media(max-width:575px){
 .checkout-cardapio .bc-opcoes-pagamento{grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
 .checkout-cardapio .bc-opcoes-pagamento>.form-check small{min-height:54px;padding:11px}
}
</style>
<style>
.checkout-cardapio .bc-campo-pendente{
 border-bottom:2px solid #b13f28!important;
 box-shadow:0 2px 0 rgba(177,63,40,.12);
}
.checkout-cardapio .bc-campo-pendente:focus{
 outline:2px solid #b13f28!important;outline-offset:3px;
}
</style>
<style>
@media(min-width:768px){
.checkout-cardapio .main-container{width:100%;max-width:988px!important;margin-left:auto!important;margin-right:auto!important}
.checkout-cardapio #accordionExample{width:100%!important;max-width:960px!important;margin-left:auto!important;margin-right:auto!important;margin-bottom:250px!important}
.checkout-cardapio .total-finalizar{position:fixed!important;left:0!important;right:0!important;bottom:0!important;width:100%!important;height:auto!important;display:flex!important;flex-direction:column!important;align-items:center!important;gap:10px!important;padding:12px 20px!important;box-sizing:border-box!important}
.checkout-cardapio .total-finalizar .total-pedido,.checkout-cardapio .total-finalizar .abaixo{position:static!important;float:none!important;transform:none!important;inset:auto!important;width:min(100%,420px)!important;max-width:420px!important;margin:0 auto!important}
.checkout-cardapio .total-finalizar .total-pedido{min-height:0!important;height:auto!important}
.checkout-cardapio .total-finalizar .total-pedido > br{display:none}
.checkout-cardapio .total-finalizar .total-pedido > big{margin-top:6px}
.checkout-cardapio .total-finalizar .abaixo{margin-top:0!important;flex-direction:column!important}
.checkout-cardapio .total-finalizar #botao_finalizar{width:100%!important;max-width:420px!important}
}
</style>
<style id="bc-checkout-mobile-compact-total">
@media(max-width:767px){
.checkout-cardapio .total-finalizar{position:fixed!important;bottom:0!important;height:auto!important;min-height:0!important;display:flex!important;flex-direction:column!important;align-items:center!important;gap:8px!important;padding:8px 12px calc(8px + env(safe-area-inset-bottom,0px))!important}
.checkout-cardapio .total-finalizar .total-pedido,.checkout-cardapio .total-finalizar .abaixo{position:static!important;inset:auto!important;transform:none!important;float:none!important;margin:0 auto!important;width:min(100%,360px)!important;max-width:360px!important;height:auto!important;min-height:0!important}
.checkout-cardapio .total-finalizar .total-pedido{padding:12px 14px!important}
.checkout-cardapio .total-finalizar .total-pedido > br{display:none!important}
.checkout-cardapio .total-finalizar .total-pedido > big{margin:0!important;padding:0!important;min-height:0!important}
.checkout-cardapio .total-finalizar .total-pedido .previsao_entrega{line-height:1.4}
.checkout-cardapio .total-finalizar .abaixo{flex-direction:column!important}
.checkout-cardapio .total-finalizar #botao_finalizar{width:100%!important;min-height:48px}
.checkout-cardapio #accordionExample{margin-bottom:210px!important}
}
</style>
<style id="bc-checkout-phone-field">
.checkout-cardapio #collapseOne .bc-checkout-phone{display:flex;align-items:center;justify-content:center;gap:10px;width:min(100%,320px);margin:0 auto 16px;box-sizing:border-box}
.checkout-cardapio #collapseOne .bc-checkout-phone > i{font-size:20px;color:#914a29;flex-shrink:0}
.checkout-cardapio #collapseOne .bc-checkout-phone #telefone{display:block!important;position:static!important;flex:1 1 0;min-width:0!important;width:100%!important;height:54px!important;box-sizing:border-box!important;margin:0!important;padding:10px 12px!important;border:1px solid #cbb29a!important;border-radius:12px!important;background:#fff!important;text-align:center;font-size:20px!important;outline:none!important}
.checkout-cardapio #collapseOne .bc-checkout-phone #telefone:focus{border-color:#a85b24!important;box-shadow:0 0 0 2px rgba(168,91,36,.15)!important}
.checkout-cardapio #collapseOne .bc-checkout-phone #telefone.bc-campo-pendente{border-color:#b13f28!important}
@media(max-width:767px){.checkout-cardapio #collapseOne .bc-checkout-phone #telefone{font-size:18px!important;height:50px!important}}
</style>
<style id="bc-checkout-name-field">
.checkout-cardapio #collapseOne .bc-checkout-name{display:flex!important;align-items:center;justify-content:center;gap:10px;width:min(100%,320px)!important;margin:0 auto 16px!important;box-sizing:border-box}
.checkout-cardapio #collapseOne .bc-checkout-name > i{font-size:20px;color:#914a29;flex:0 0 20px;text-align:center}
.checkout-cardapio #collapseOne .bc-checkout-name #nome{display:block!important;position:static!important;flex:1 1 0;min-width:0!important;width:100%!important;height:54px!important;box-sizing:border-box!important;margin:0!important;padding:10px 12px!important;border:1px solid #cbb29a!important;border-radius:12px!important;background:#fff!important;text-align:center;font-size:20px!important;outline:none!important}
.checkout-cardapio #collapseOne .bc-checkout-name #nome:focus{border-color:#a85b24!important;box-shadow:0 0 0 2px rgba(168,91,36,.15)!important}
.checkout-cardapio #collapseOne .bc-checkout-name #nome.bc-campo-pendente{border-color:#b13f28!important}
@media(max-width:767px){.checkout-cardapio #collapseOne .bc-checkout-name #nome{font-size:18px!important;height:50px!important}}
</style>
<style id="bc-checkout-bairro-theme">.select2-container--default .select2-results__option--highlighted[aria-selected],.select2-container--default .select2-results__option--highlighted.select2-results__option--selectable{background:#914a29!important;color:#fff!important}.select2-dropdown{border-color:#d7b5a0!important}</style><script>document.body.classList.add("checkout-cardapio");</script>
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
      <a class="navbar-brand" href="site/<?php echo $url_site ?>">
        <img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_sistema) ?>" alt="" width="80px" class="d-inline-block align-text-top<?php echo $url_site === 'rainhadastapiocas' ? ' bc-checkout-logo-rainha' : '' ?>">
        FINALIZAR PEDIDO
      </a>

      <a href="carrinho?loja=<?php echo rawurlencode($url_site); ?>" class="bc-voltar-carrinho bc-unified-back" aria-label="Voltar ao resumo do carrinho"><i class="bi bi-arrow-left" aria-hidden="true"></i> <span>Voltar ao carrinho</span></a>

      <?php require_once("icone-carrinho.php") ?>

    </div>
  </nav>



  <div class="accordion" id="accordionExample"
    style="margin-top: 55px; margin-bottom: 130px; overflow: scroll; height:100%; scrollbar-width: thin; z-index: 100">
    <div class="accordion-item">
      <h2 class="accordion-header" id="headingOne">
        <button id="btn_ident" class="accordion-button" type="button" data-bs-toggle="collapse"
          data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne" style="font-size:14px">
          1 - IDENTIFICAÇÃO
        </button>
      </h2>
      <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne"
        data-bs-parent="#accordionExample">
        <div class="accordion-body" align="center">

         <div class="bc-checkout-phone">
          <i class="fas fa-phone" aria-hidden="true"></i>
          <input onkeyup="" type="tel" class="input telefone_user" name="telefone" id="telefone" required autocomplete="tel" inputmode="tel" value="" placeholder="(00) 00000-0000" aria-label="Telefone">
        </div>

          

          <div class="nome_user bc-checkout-name"><i class="fas fa-user" aria-hidden="true"></i><input onclick="" type="text" class="input" name="nome" id="nome" required autocomplete="name" value="" placeholder="Seu Nome" aria-label="Seu Nome"></div>
          


          <hr>
          <div><b>Finalizar seu Pedido?</b></div>
          <hr>
          <div class="row">
            <div class="col-6">
              <a href="site/<?php echo $url_site ?>" class="btn btn-danger botao_nao">NÃO</a>

            </div>

            <div class="col-6">

              <a class="btn btn-success botao_sim" onclick="dados(); buscarNome()">SIM</a>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="accordion-item <?php echo $esconder_opc_delivery ?>">
      <h2 class="accordion-header" id="headingTwo">
        <button id="colapse-2" class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
          data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo" style="font-size:14px">
          2 - MODO DE ENTREGA
        </button>
      </h2>



      <div id="collapseTwo" class="accordion-collapse collapse" aria-labelledby="headingTwo"
        data-bs-parent="#accordionExample">
        <div class="accordion-body">

          <ul class="list-group form-check">

           
            <li style="display:<?php echo $ocultar_retirar ?> !important" onclick="retirar()" class="list-group-item d-flex justify-content-between align-items-center">
              Retirar no Local
              <input onchange="retirar()" class="form-check-input" type="radio" name="radio_retirar" id="radio_retirar">
            </li>
          
            <li style="display:<?php echo $ocultar_consumir ?> !important" onclick="local()" class="list-group-item d-flex justify-content-between align-items-center">
              Consumir no Local
              <input onchange="local()" class="form-check-input" type="radio" name="radio_local" id="radio_local">
            </li>
         
            <li style="display:<?php echo $ocultar_delivery ?> !important" onclick="entrega()" class="list-group-item d-flex justify-content-between align-items-center">
              Entrega Delivery
              <input onchange="entrega()" class="form-check-input" type="radio" name="radio_entrega" id="radio_entrega">
            </li>
            

          </ul>

        </div>
      </div>






    </div>
    <div class="accordion-item <?php echo $esconder_opc_delivery ?>">
      <h2 class="accordion-header" id="headingThree">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
          data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree" id="colapse-3"
          style="font-size:14px">
          3 - ENDEREÇO OU UNIDADE DE RETIRADA
        </button>
      </h2>
      <div id="collapseThree" class="accordion-collapse collapse" aria-labelledby="headingThree"
        data-bs-parent="#accordionExample">
        <div class="accordion-body">

          <div id="area-retirada">
            <a href="" class="" data-bs-toggle="collapse" data-bs-target="#collapse4"
              style="text-decoration: none; color:#000">
              <div>
                <b> <span id="consumir-local">Endereço da nossa Loja </span></b><br>
                <?php echo $endereco_sistema ?>
                <i class="bi bi-check-lg"></i>
              </div>
            </a>
          </div>


          <div id="area-endereco">

            <?php // CEP obrigatório em qualquer modalidade de entrega Delivery. ?>
              <div class="row">
                <div class="col-4">
                  <div class="group">
                    <input type="text" class="input" name="cep" id="cep" required inputmode="numeric" maxlength="9" autocomplete="postal-code" onblur="if (<?= json_encode($entrega_distancia == 'Sim' && $chave_api_maps != '') ?>) calcularFreteDistancia()">
                    <span class="highlight"></span>
                    <span class="bar"></span>
                    <label class="label">CEP*</label>
                  </div>
                </div>


              </div>
            <?php // Fim do campo CEP. ?>

            <div class="row">
              <div class="col-7">
                <div class="group">
                  <input type="text" class="input" name="endereco" id="rua" required autocomplete="address-line1">

                  <span class="highlight"></span>
                  <span class="bar"></span>
                  <label class="label">Rua* </label>
                </div>
              </div>

              <div class="col-2" style="margin:0px; padding:0px; margin-top: 10px">
                <span><button style="width:30px; height:30px; background:  #3765d0; color:#FFF; border:none"
                    title="Buscar Localização" class="" onclick="localizacao()"> <i class="bi bi-geo-alt"
                      class="text-primary"></i></button></span>

              </div>

              <div class="col-3">
                <div class="group">
                  <input type="text" class="input" name="numero" id="numero" required inputmode="text">
                  <span class="highlight"></span>
                  <span class="bar"></span>
                  <label class="label">Número*</label>
                </div>
              </div>
            </div>


            <div class="row">
              <div class="col-5">
                <div class="group">
                  <input type="text" class="input" name="complemento" id="complemento" required autocomplete="address-line2">
                  <span class="highlight"></span>
                  <span class="bar"></span>
                  <label class="label">Complemento</label>
                </div>
              </div>

              <?php if ($entrega_distancia != "Sim" or $chave_api_maps == "") { ?>

         <div class="col-7" style="margin-top:3px">
  <div class="group">
    <select class="input" name="bairro" id="bairro" required style="background: transparent; border: none;" onchange="calcularFrete()">
      <option value="">Selecione um Bairro</option>
      <?php
      $query = $pdo->query("SELECT * FROM bairros where empresa = '$id_empresa' ORDER BY id asc");
      $res = $query->fetchAll(PDO::FETCH_ASSOC);
      $total_reg = @count($res);
      if ($total_reg > 0) {
        for ($i = 0; $i < $total_reg; $i++) {
          $valor = $res[$i]['valor'];
          $valorF = 'R$ ' . number_format($valor, 2, ',', '.');

          if ($res[$i]['nome'] == $bairro) {
            $classe_bairro = 'selected';
          } else {
            $classe_bairro = '';
          }

          echo '<option value="' . htmlspecialchars($res[$i]['nome'], ENT_QUOTES, 'UTF-8') . '" ' . $classe_bairro . '>' . htmlspecialchars($res[$i]['nome'], ENT_QUOTES, 'UTF-8') . '</option>';
        }
      } else {
        echo '<option value="">Cadastre um Bairro</option>';
      }
      ?>
    </select>
    <span class="highlight"></span>
    <span class="bar"></span>
  </div>
</div>



              <div class="col-12">
                <div class="group">
                  <input type="text" class="input" name="referencia" id="referencia" >
                  <span class="highlight"></span>
                  <span class="bar"></span>
                  <label class="label">Ponto de Referência</label>
                </div>
              </div>

              <?php } else { ?>
                <div class="col-7">
                  <div class="group">
                    <input type="text" class="input" name="bairro" id="bairro" required>
                    <span class="highlight"></span>
                    <span class="bar"></span>
                    <label class="label">Bairro*</label>
                  </div>
                </div>

                <div class="row">

                  <div class="col-12">
                    <div class="group">
                      <input type="text" class="input" name="cidade" id="cidade" autocomplete="address-level2">
                      <span class="highlight"></span>
                      <span class="bar"></span>
                      <label class="label">Cidade*</label>
                    </div>
                  </div>


                </div>


              <?php } ?>


              <?php if($bc_consulta_ativo){ ?>
<div id="bc-consulta-box" style="display:none;border:1px solid #d7b5a0;border-radius:12px;padding:14px;margin:12px 0;background:#fffaf5;color:#4e2d20">
<strong>Frete sob consulta</strong>
<p id="bc-consulta-status" role="status">Solicite o valor da entrega ao estabelecimento.</p>
<button type="button" id="bc-consulta-solicitar" style="background:#914a29;color:white;border:0;border-radius:8px;padding:10px 14px;width:100%"><i class="fa fa-calculator"></i> Solicitar valor da entrega</button>
<button type="button" id="bc-consulta-aceitar" style="display:none;background:#914a29;color:white;border:0;border-radius:8px;padding:10px;width:100%">Aceitar valor da entrega</button>
<button type="button" id="bc-consulta-cancelar" style="display:none;background:white;color:#914a29;border:1px solid #914a29;border-radius:8px;padding:8px;margin-top:8px;width:100%">Cancelar consulta</button>
</div>
<?php } ?>
<div align="center" class="avancar-pgto">



                <a id="colap-4" href="javascript:void(0)" class="btn btn-success btn-sm" data-bs-toggle="collapse"
                  data-bs-target="#collapse4">Avançar para Pagamento</a>

              </div>


            </div>

          </div>
        </div>
      </div>
    </div>
    <div class="accordion-item">
      <h2 class="accordion-header" id="heading4">
        <button id="collapse-4" class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
          data-bs-target="#collapse4" aria-expanded="false" aria-controls="collapse4">
          <?php echo $numero_colapse ?> - PAGAMENTO
        </button>
      </h2>
      <div id="collapse4" class="accordion-collapse collapse" aria-labelledby="heading4"
        data-bs-parent="#accordionExample">
        <div class="accordion-body">

          <div class="row bc-opcoes-pagamento" role="group" aria-label="Forma de pagamento" style="font-size:14px">

            <div class="col-3 form-check" style="display:<?php echo $visualizar_pagamento ?>">
              <small>Dinheiro
                <input onchange="dinheiro()" class="form-check-input" type="radio" name="racio_dinheiro"
                  id="radio_dinheiro">
              </small>
            </div>

            <div class="col-2 form-check">
              <small>Pix
                <input onchange="pix()" class="form-check-input" type="radio" name="radio_pix" id="radio_pix">
              </small>
            </div>


            <div class="col-3 form-check" style="display:<?php echo $visualizar_pagamento ?>">
              <small>Crédito
                <input onchange="credito()" class="form-check-input" type="radio" name="radio_credito"
                  id="radio_credito">
              </small>
            </div>

            <div class="col-3 form-check" style="display:<?php echo $visualizar_pagamento ?>">
              <small>Débito
                <input onchange="debito()" class="form-check-input" type="radio" name="radio_debito" id="radio_debito">
              </small>
            </div>

          </div>

          <?php if($sessao_pedido_balcao == 'BALCÃO' ){ ?>
          <div>
            <br>
            <select class="form-select form-select-sm" name="esta_pago" id="esta_pago" style="width:200px">
              <option value="Não">Não está Pago</option>
              <option value="Sim">Já está Pago</option>
            </select>
          </div>
        <?php } ?>

          <div id="pagar_pix" style="margin-top: 15px">
            <div id="listar_pix">

            </div>
          </div>


          <div id="pagar_dinheiro" style="margin-top: 15px">
            <b>Dinheiro na Entrega </b><br>
            <div class="row">
              <div class="col-5">
                <small>Precisa de Troco? </small>
              </div>
              <div class="col-7" style="margin-top: -13px">
                <div class="group">
                  <input type="text" class="input" name="troco" id="troco">
                  <span class="highlight"></span>
                  <span class="bar"></span>
                  <label class="label">Vou precisar de troco para</label>
                </div>
              </div>
            </div>

          </div>



          <div id="pagar_credito" style="margin-top: 15px">
            <b>Pagar com Cartão de Crédito </b><br>
            <small>O Pagamento será efetuado no ato da entrega com cartão de crédito</small>
          </div>

          <div id="pagar_debito" style="margin-top: 15px">
            <b>Pagar com Cartão de Débito </b><br>
            <small>O Pagamento será efetuado no ato da entrega com cartão de débito</small>
          </div>



        </div>



        <div class="row" style="margin:10px" id="div_cupom">
          <small><b>Tem Cupom?</b></small>
          <div class="col-md-2 col-9">
            <input class="form-control" type="text" name="cupom" id="cupom" placeholder="Código do Cupom">
          </div>
          <div class="col-md-1 col-3">
            <button onclick="cupom()" class="btn btn-primary" type="button" name="btn_cupom" id="btn_cupom"><i
                class="bi bi-search"></i></button>
          </div>
        </div>


        <div class="group mt-4 mx-4" id="area-obs">
          <input type="text" class="input" name="obs" id="obs" value="">
          <span class="highlight"></span>
          <span class="bar"></span>
          <label class="label">Observações do Pedido</label>
        </div>
      </div>



    </div>





  </div>


</div>


<input type="hidden" id="entrega" value="<?php echo $valor_entrega ?>">
<input type="hidden" id="pagamento">
<input type="hidden" id="taxa-entrega-input">
<input type="hidden" id="id_cliente">
<input type="hidden" id="valor-cupom">


<div class="total-finalizar">
  <div class="total-pedido" style="border: solid 1px #ababab; border-radius: 10px;">

   


    <span id="area-taxa">
      <span class="previsao_entrega">Taxa de Entrega: <span class="text-danger">R$ <span id="taxa-entrega"></span>
        </span></span>
      <span class="previsao_entrega mx-2">Previsão <?php echo $previsao_entrega ?> Minutos</span>

    </span>
    <br>


     <?php if($taxa_extra > 0){ ?>
    <span id="area-taxa">
      <span class="previsao_entrega"><?php echo $titulo_taxa ?>: <span class="text-danger">R$ <?php echo $taxa_extra ?> 
    </span>
    <br>
  <?php } ?>

      

    <div id="desconto_div" style="display:none; ">
      <span><b>Desconto do Cupom</b></span>
      <span class="direita"> <b>R$ <span id="total_cupom"></span></b></span>
    </div>
    <br>
    <big>
      <span><b>TOTAL À PAGAR</b></span>
      <span class="direita"> <b>R$ <span id="total-carrinho-finalizar"><?php echo $total_carrinhoF ?></span></b></span>
    </big>
  </div>


  <div class="d-grid gap-2 mt-4 abaixo">
    <a href='javascript:void(0)' id="botao_finalizar" onclick="finalizarPedido()" class="btn btn-warning btn-lg">Concluir Pedido <i class="fal fa-long-arrow-right" aria-hidden="true"></i></a>

    <div align="center" id="div_img" style="display:none"><img src="img/loading.gif" width="100%" height="40px"></div>
  </div>
</div>


</body>

</html>


<!-- jQery -->
<script src="js/jquery-3.4.1.min.js"></script>

<!-- Mascaras JS -->
<script type="text/javascript" src="js/mascaras.js"></script>

<!-- Ajax para funcionar Mascaras JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.11/jquery.mask.min.js"></script>


<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- SweetAlert JS -->
<script src="sistema/painel/js/sweetalert2.all.min.js"></script>
<script src="sistema/painel/js/sweetalert1.min.css"></script>
<script src="sistema/painel/js/alertas.js"></script>

<!-- Alertas -->
<script src="sistema/assets/plugins/sweet-alert/sweetalert.min.js"></script>
<script src="sistema/assets/plugins/sweet-alert/jquery.sweet-alert.js"></script>



<script>
  function copiar() {
    document.querySelector("#chave_pix_copia").select();
    document.querySelector("#chave_pix_copia").setSelectionRange(0, 99999); /* Para mobile */
    document.execCommand("copy");
    //$("#chave_pix_copia").hide();
    alertWarning('Chave Pix Copiada! Use a opção Copie e Cole para Pagar')
  }
</script>

<script type="text/javascript">
  function retirar() {
    document.getElementById('radio_retirar').checked = true;
    document.getElementById('radio_local').checked = false;
    document.getElementById('radio_entrega').checked = false;
    $('#colapse-3').click();
    $('#entrega').val('Retirar');
    $('#consumir-local').text('Endereço de Retirada');

    document.getElementById('area-retirada').style.display = "block";
    document.getElementById('area-endereco').style.display = "none";

    document.getElementById('area-taxa').style.display = "none";
    calcularFrete()
  }
</script>


<script type="text/javascript">
  $(document).ready(function() {

    var pedido_balcao = "<?= $sessao_pedido_balcao ?>";



    if (pedido_balcao != 'BALCÃO') {
      //recuperar variaveis de sesssao
      var nome_cl = localStorage.nome_cli_del;
      var tel_cl = localStorage.telefone_cli_del;
      $('#telefone').val(tel_cl);
      $('#nome').val(nome_cl);
    }


    var id_usuario = "";

    $('#telefone').focus();
    document.getElementById('area-endereco').style.display = "none";
    document.getElementById('area-obs').style.display = "none";
    document.getElementById('area-taxa').style.display = "none";

    document.getElementById('pagar_pix').style.display = "none";
    document.getElementById('pagar_debito').style.display = "none";
    document.getElementById('pagar_credito').style.display = "none";
    document.getElementById('pagar_dinheiro').style.display = "none";
  });



  function local() {
    document.getElementById('radio_retirar').checked = false;
    document.getElementById('radio_local').checked = true;
    document.getElementById('radio_entrega').checked = false;
    $('#colapse-3').click();
    $('#entrega').val('Consumir Local');
    $('#consumir-local').text('Endereço da nossa unidade');

    document.getElementById('area-retirada').style.display = "block";
    document.getElementById('area-endereco').style.display = "none";

    document.getElementById('area-taxa').style.display = "none";
    calcularFrete()
  }


  function entrega() {
    document.getElementById('radio_retirar').checked = false;
    document.getElementById('radio_local').checked = false;
    document.getElementById('radio_entrega').checked = true;
    $('#colapse-3').click();
    $('#entrega').val('Delivery');

    document.getElementById('area-retirada').style.display = "none";
    document.getElementById('area-endereco').style.display = "block";

    document.getElementById('area-taxa').style.display = "inline-block";

    var chave_api_maps = "<?= $chave_api_maps ?>";
    var entrega_distancia = "<?= $entrega_distancia ?>";

    if (chave_api_maps == "" || entrega_distancia != "Sim") {
      calcularFrete();
    } else {
      calcularFreteDistancia();
    }

    var access_token = "<?= $access_token ?>";
    if (access_token != "") {
      setTimeout(pix, 1000);
      document.getElementById('radio_pix').checked = true;
    }


  }
</script>


<script type="text/javascript">
  var bcPixRequest;
  function pix() {
    if(bcPixRequest)bcPixRequest.abort();
    $('#listar_pix').empty();
    if($('#entrega').val()==='Delivery' && !$('#taxa-entrega-input').val())return;

    var entrega = $('#entrega').val();

    var bairro = $('#bairro').val();
    if(bairro === "" && entrega == 'Delivery'){
      return;
    }


    var total_compra = "<?= $total_carrinho ?>";
    total_compra = total_compra.replace(",", ".");
    var taxa_entrega = $('#taxa-entrega-input').val();
    taxa_entrega = taxa_entrega.replace(",", ".");
    var cupom = $('#valor-cupom').val();

    var total_compra_semF = "<?= $total_carrinho ?>";
    var pedido_minimo = "<?= $pedido_minimo ?>";
    if (pedido_minimo > 0) {
      if (parseFloat(total_compra_semF) < parseFloat(pedido_minimo)) {
        alertWarning('Seu pedido precisar ser superior a R$' + pedido_minimo);
        $('#botao_finalizar').show();
        $('#div_img').hide();
        return;
      }
    }

    if (taxa_entrega == "") {
      taxa_entrega = 0;
    }

    if (cupom == "") {
      cupom = 0;
    }

    var total_compra_final = parseFloat(total_compra) + parseFloat(taxa_entrega) - parseFloat(cupom);

    var valor = total_compra_final.toFixed(2)

    bcPixRequest=$.ajax({
      url: 'js/ajax/pix.php',
      method: 'POST',
      data: {
        valor,entrega:entrega,taxa_entrega:taxa_entrega,bairro:$('#bairro').val(),rua:$('#rua').val(),numero:$('#numero').val(),cidade:$('#cidade').val(),cep:$('#cep').val()
      },
      dataType: "html",

      success: function(result) {
        $('#listar_pix').html(result);
      },error:function(xhr,status){if(status!=='abort')$('#listar_pix').text('Confirme o endereço e o valor da entrega antes de pagar.');}
    });

    document.getElementById('radio_credito').checked = false;
    document.getElementById('radio_debito').checked = false;
    document.getElementById('radio_dinheiro').checked = false;

    $('#pagamento').val('Pix');

    document.getElementById('pagar_pix').style.display = "block";
    document.getElementById('pagar_debito').style.display = "none";
    document.getElementById('pagar_credito').style.display = "none";
    document.getElementById('pagar_dinheiro').style.display = "none";
    document.getElementById('area-obs').style.display = "block";

    verficarpgto()
  }

  //VERIFICAR SE FOI PAGO NO PIX
  function verficarpgto() {

    var pgto = $('#pagamento').val();
    

    setInterval(function() {

        var pedidoauto = 'Sim';

        if(pgto == "Pix"){
          finalizarPedido(pedidoauto)
        }
        

      },
      90000);

  }

  function dinheiro() {

    document.getElementById('radio_credito').checked = false;
    document.getElementById('radio_debito').checked = false;
    document.getElementById('radio_pix').checked = false;

    $('#pagamento').val('Dinheiro');

    document.getElementById('pagar_pix').style.display = "none";
    document.getElementById('pagar_debito').style.display = "none";
    document.getElementById('pagar_credito').style.display = "none";
    document.getElementById('pagar_dinheiro').style.display = "block";
    document.getElementById('area-obs').style.display = "block";
  }

  function debito() {

    document.getElementById('radio_credito').checked = false;
    document.getElementById('radio_pix').checked = false;
    document.getElementById('radio_dinheiro').checked = false;

    $('#pagamento').val('Cartão de Débito');

    document.getElementById('pagar_pix').style.display = "none";
    document.getElementById('pagar_debito').style.display = "block";
    document.getElementById('pagar_credito').style.display = "none";
    document.getElementById('pagar_dinheiro').style.display = "none";
    document.getElementById('area-obs').style.display = "block";
  }


  function credito() {

    document.getElementById('radio_pix').checked = false;
    document.getElementById('radio_debito').checked = false;
    document.getElementById('radio_dinheiro').checked = false;

    $('#pagamento').val('Cartão de Crédito');

    document.getElementById('pagar_pix').style.display = "none";
    document.getElementById('pagar_debito').style.display = "none";
    document.getElementById('pagar_credito').style.display = "block";
    document.getElementById('pagar_dinheiro').style.display = "none";
    document.getElementById('area-obs').style.display = "block";
  }
</script>


<script type="text/javascript">
  // Mostra o campo com erro mesmo quando sua secao do checkout esta recolhida.
  function destacarCampoCheckout(seletor, secao) {
    var campo = document.querySelector(seletor);
    var painel = document.querySelector(secao);
    if (painel && !painel.classList.contains('show')) {
      if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
        bootstrap.Collapse.getOrCreateInstance(painel, {toggle:false}).show();
      } else {
        var acionador = document.querySelector('[data-bs-target="' + secao + '"]');
        if (acionador) acionador.click();
      }
    }
    if (!campo) return;
    campo.classList.add('bc-campo-pendente');
    var destacar = function() {
      campo.scrollIntoView({behavior:'smooth',block:'center'});
      try { campo.focus({preventScroll:true}); } catch(e) { campo.focus(); }
    };
    if (painel && !painel.classList.contains('show')) {
      painel.addEventListener('shown.bs.collapse', destacar, {once:true});
    } else {
      destacar();
    }
  }
  function limparDestaqueCheckout(evento) {
    if (evento.target.classList && evento.target.classList.contains('bc-campo-pendente')) {
      evento.target.classList.remove('bc-campo-pendente');
    }
    if (evento.target.matches && evento.target.matches('.bc-opcoes-pagamento input[type="radio"]')) {
      document.querySelectorAll('.bc-opcoes-pagamento .bc-campo-pendente').forEach(function(campo){
        campo.classList.remove('bc-campo-pendente');
      });
    }
  }
  document.addEventListener('input', limparDestaqueCheckout);
  document.addEventListener('change', limparDestaqueCheckout);
  var envioPedidoEmAndamento = false;
  function liberarEnvioPedido() {
    envioPedidoEmAndamento = false;
    $('#botao_finalizar').show().removeAttr('aria-busy').removeAttr('aria-disabled');
    $('#div_img').hide();
  }
  function finalizarPedido(pedidoauto) {
    if (envioPedidoEmAndamento) return;
    envioPedidoEmAndamento = true;
    $('#botao_finalizar').attr('aria-busy','true').attr('aria-disabled','true');



    $('#botao_finalizar').hide();
    $('#div_img').show();

    var pedido_balcao = "<?= $sessao_pedido_balcao ?>";

    var codigo_pix = $('#codigo_pix').val();

    var nome = $('#nome').val();
    var telefone = $('#telefone').val();
    var mesa = $('#mesa').val();
    var id_usuario = "";


    localStorage.setItem('nome_cli_del', nome);
    localStorage.setItem('telefone_cli_del', telefone);



    if(pedido_balcao == ""){

    if (telefone.length < 15) {
      alertWarning("Coloque o número de telefone completo");
      destacarCampoCheckout('#telefone', '#collapseOne');
      liberarEnvioPedido();
      return;
    }


    if (telefone == "") {
      alertWarning('Preencha seu Telefone');
      $('#telefone').focus();
      liberarEnvioPedido();
      return;
    }


    if (nome == "") {
      alertWarning('Preencha seu Nome');
      destacarCampoCheckout('#nome', '#collapseOne');
      liberarEnvioPedido();
      return;
    }

  }

    var modo = $('#radio_retirar').val();

    if (modo == "") {
      alertWarning('Escolha um modo de entrega');
      liberarEnvioPedido();
      return;
    }

    var nome_cliente = $('#nome').val();
    var tel_cliente = $('#telefone').val();
    var id_cliente = $('#id_cliente').val();


    var pagamento = $('#pagamento').val();
    var entrega = $('#entrega').val();
    var rua = $('#rua').val();
    var numero = $('#numero').val();
    var complemento = $('#complemento').val();
    var bairro = $('#bairro').val();
    var troco = $('#troco').val();
    var obs = $('#obs').val();
    var taxa_entrega = $('#taxa-entrega-input').val();
    var pedido_whatsapp = "<?= $api_whatsapp ?>";
    var cupom = $('#valor-cupom').val();
    var referencia = $('#referencia').val();

    var esta_pago = $('#esta_pago').val();



    var chave_api_maps = "<?= $chave_api_maps ?>";
    var entrega_distancia = "<?= $entrega_distancia ?>";

    var cep = ($('#cep').val() || '').replace(/\D/g, '');
    var cidade = $('#cidade').val() || '';

    if (entrega == "Delivery") {
      if (cep.length !== 8) {
        alertWarning("Preencha um CEP válido com 8 dígitos");
        destacarCampoCheckout('#cep', '#collapseThree');
        liberarEnvioPedido();
        return;
      }
    }



    if (entrega == "Delivery" && taxa_entrega == "") {
      alertWarning("Selecione um bairro válido para calcular a taxa de entrega.");
      liberarEnvioPedido();
      $('#colapse-').click();
      return;
    }



    if (cupom == "") {
      cupom = 0;
    }

    if (taxa_entrega == "") {
      taxa_entrega = 0;
    }

    var dataAtual = new Date();
    var horas = dataAtual.getHours();
    var minutos = dataAtual.getMinutes();
    var hora = horas + ':' + minutos;


    var total_compra = "<?= $total_carrinho ?>";
    var pedido_minimo = "<?= $pedido_minimo ?>";


    if (pedido_minimo > 0) {
      if (parseFloat(total_compra) < parseFloat(pedido_minimo)) {
        alertWarning('Seu pedido precisar ser superior a R$' + pedido_minimo);
        liberarEnvioPedido();
        return;
      }
    }

    if (entrega == "") {
      alertWarning('Selecione uma forma de entrega');
      $('#colapse-2').click();
      liberarEnvioPedido();
      return;
    }



    if (entrega == "Delivery" && rua == "") {
      alertWarning('Preencha o Campo Rua');
      destacarCampoCheckout('#rua', '#collapseThree');
      liberarEnvioPedido();

      return;
    }

    if (entrega == "Delivery" && numero == "") {
      alertWarning('Preencha o Campo Número');
      destacarCampoCheckout('#numero', '#collapseThree');
      liberarEnvioPedido();
      return;
    }

    if (entrega == "Delivery" && bairro == "") {
      alertWarning('Escolha um Bairro');
      destacarCampoCheckout('#bairro', '#collapseThree');
      liberarEnvioPedido();
      return;
    }


    if(
      !document.getElementById('radio_pix').checked &&
      !document.getElementById('radio_dinheiro').checked &&
      !document.getElementById('radio_credito').checked &&
      !document.getElementById('radio_debito').checked
    ){
      alertWarning('Selecione uma forma de pagamento');
      liberarEnvioPedido();
      destacarCampoCheckout('#radio_pix', '#collapse4');
      return;
    }
    if (pagamento == "") {
      alertWarning('Selecione uma forma de pagamento');
      liberarEnvioPedido();
      destacarCampoCheckout('#radio_pix', '#collapse4');
      return;
    }

    if (pagamento == "Dinheiro" && troco == "") {
      //alert('Digite o total a ser pago para o troco');
      // $('#botao_finalizar').show(); 
      //$('#div_img').hide();
      //return;
    }

    var total_compra_final = parseFloat(total_compra) + parseFloat(taxa_entrega) - parseFloat(cupom);

    var total_compra_finalF = total_compra_final.toFixed(2)

    if (pagamento == "Dinheiro" && troco < total_compra_final && troco != "") {
      alertWarning('Digite um valor maior que o total da compra!');
      liberarEnvioPedido();
      return;
    }


    var abrir_comprovante = "<?= $abrir_comprovante ?>";

    $.ajax({

      url: 'js/ajax/inserir-pedido.php',
      method: 'POST',
      data: {
        pagamento,
        entrega,
        rua,
        numero,
        bairro,
        complemento,
        troco,
        obs,
        nome_cliente,
        tel_cliente,
        id_cliente,
        mesa,
        cupom,
        codigo_pix,
        cep,
        cidade,
        taxa_entrega,
        esta_pago,
        referencia
      },
      dataType: "html",


      success: function(mensagem) {
        //alert(mensagem)


        if (mensagem == 'Pagamento nao realizado!!') {

          if (pedidoauto != 'Sim') {
            alertWarning('Realize o Pagamento antes de Prosseguir!!');
          }

          liberarEnvioPedido();
          return;
        }



        var msg = mensagem.split("*")




        $('#mensagem').text('');
        $('#mensagem').removeClass()

        if (msg.length < 3) {
          liberarEnvioPedido();
          alertWarning('Resposta inesperada do servidor. Confira se o pedido foi registrado antes de tentar novamente.');
          return;
        }
        var msg1 = msg[1].trim();
        var msg2 = msg[2].trim();
        var previsao = msg[0].trim();


        if (msg1 == "Pedido Finalizado") {


          if (pedido_balcao == 'BALCÃO') {
            window.close();
          } else {

            setTimeout(() => {
              if (pedidoauto != 'Sim') {
                //alert('Pedido Finalizado!');
                finalizado();

              }


              //chamar o comprovante 
              var id = msg2;
              if (abrir_comprovante != 'Não') {
                window.open("sistema/painel/rel/comprovante2_class.php?id=" + id + "&enviar=sim");
              }

             // função para codificar
              function encodeId(id){
                return btoa(id + '|hugo'); // pequena "salvação" pra evitar decode direto
              }

              var idCodificado = encodeId(id);

              setTimeout(() => {
                window.location = 'pedido/' + idCodificado;
              }, 2000);


            }, 500);

          }



        } else {

        }



        if (msg1 === "Pedido Finalizado" && pedido_whatsapp == 'manual') {
          let a = document.createElement('a');
          //a.target= '_blank';
          a.href = 'http://api.whatsapp.com/send?1=pt_BR&phone=<?= $tel_whats ?>&text= *Novo Pedido*  %0A%0A Hora: *' + hora + '* %0A Total: R$ *' + total_compra_finalF + '* %0A Entrega: *' + entrega + '* %0A Pagamento: *' + pagamento + '* %0A Cliente: *' + nome_cliente + '* %0A Previsão de Entrega: *' + previsao + '*';
          a.click();
        }



        if (msg1 !== "Pedido Finalizado") {
          liberarEnvioPedido();
          alertWarning('Não foi possível confirmar o pedido. Revise os dados e tente novamente.');
        }


      },
      error: function() {
        liberarEnvioPedido();
        alertWarning('Falha na conexão. Antes de tentar novamente, confira se o pedido já foi registrado.');
      }
    });



  }
</script>







<script type="text/javascript">
  $(function(){
    const box=$('#bc-consulta-box');if(!box.length)return;
    const status=$('#bc-consulta-status'), solicitar=$('#bc-consulta-solicitar'), cancelar=$('#bc-consulta-cancelar'), aceitar=$('#bc-consulta-aceitar');
    let timer=null, busy=false;
    function req(acao){return $.ajax({url:'js/ajax/frete_consulta.php',method:'POST',dataType:'json',data:{acao:acao,csrf:<?= json_encode($_SESSION['bc_consulta_csrf']) ?>,rua:$('#rua').val(),numero:$('#numero').val(),bairro:$('#bairro').val(),cidade:$('#cidade').val(),cep:$('#cep').val()}});}
    function render(r){
      if(r.status==='pendente'||r.status==='cotado'||r.status==='aceito'){
        if($('#entrega').val()==='Delivery')box.show();
        solicitar.hide();cancelar.show();aceitar.toggle(r.status==='cotado');
        status.text(r.status==='pendente'?'Aguardando resposta do estabelecimento (até 15 minutos).':'Frete informado: R$ '+Number(r.valor).toFixed(2).replace('.',',')+(r.status==='aceito'?' — aprovado.':' — confirme para continuar.'));
        if(!timer)timer=setInterval(check,5000);
      }else{clearInterval(timer);timer=null;solicitar.show();cancelar.hide();aceitar.hide();status.text(r.status==='expirado'?'Consulta expirada. Solicite novamente.':'Solicite o valor da entrega ao estabelecimento.');}
    }
    function check(){if(busy)return;busy=true;req('status').done(render).always(()=>busy=false);}
    solicitar.on('click',function(){if(busy)return;busy=true;solicitar.prop('disabled',true);req('solicitar').done(render).fail(x=>status.text(x.responseJSON?.erro||'Não foi possível solicitar o frete.')).always(()=>{busy=false;solicitar.prop('disabled',false);});});
    aceitar.on('click',function(){if(busy)return;busy=true;aceitar.prop('disabled',true);req('aceitar').done(function(r){render(r);calcularFrete();}).fail(x=>status.text(x.responseJSON?.erro||'Não foi possível aceitar.')).always(()=>{busy=false;aceitar.prop('disabled',false);});});
    cancelar.on('click',function(){if(busy)return;busy=true;req('cancelar').done(function(r){render(r);calcularFrete();}).fail(()=>status.text('Não foi possível cancelar.')).always(()=>busy=false);});
    check();
  });
  var bcFreteRequest;
  function calcularFrete() {
    if(bcFreteRequest) bcFreteRequest.abort();
    if(bcPixRequest)bcPixRequest.abort();
    $('#listar_pix').empty();
    $('#taxa-entrega-input').val('');
    bcFreteRequest=$.ajax({
      url:'js/ajax/calcular-frete.php',method:'POST',
      data:{bairro:$('#bairro').val(),rua:$('#rua').val(),numero:$('#numero').val(),cidade:$('#cidade').val(),cep:$('#cep').val(),total_compra:<?= json_encode($total_carrinho) ?>,entrega:$('#entrega').val()},
      success:function(result){$('#bc-consulta-box').hide();var split=result.split('-');$('#taxa-entrega').text(split[0]);$('#total-carrinho-finalizar').text(split[1]);$('#taxa-entrega-input').val(split[0].replace(/\./g,''));pix();},
      error:function(xhr,status){if(status!=='abort'){$('#taxa-entrega').text('—');$('#taxa-entrega-input').val('');if(xhr.status===422 && $('#entrega').val()==='Delivery') $('#bc-consulta-box').show();}}
    });
  }
  $(document).on('change','#rua,#numero,#bairro,#cidade,#cep',function(){if($('#entrega').val()==='Delivery') calcularFrete();});
</script>








<script type="text/javascript">
  function buscarNome() {

    var tel = $('#telefone').val();

    $.ajax({
      url: 'js/ajax/listar-nome.php',
      method: 'POST',
      data: {
        tel
      },
      dataType: "text",

      success: function(result) {

        var split = result.split("**");

        $('#rua').val(split[1]);
        $('#numero').val(split[2]);
        $('#bairro').val(split[3]).change();
        $('#complemento').val(split[4]);
        $('#taxa-entrega-input').val(split[5]);
        $('#taxa-entrega').text(split[6]);
        $('#id_cliente').text(split[7]);
        $('#cep').val(split[8]);
        $('#cidade').val(split[9]);
        $('#referencia').val(split[10]);
      }
    });
  }
</script>



<script type="text/javascript">
  function dados() {

    //buscarNome()

    $('#nome').show();

    var nome = $('#nome').val();
    var telefone = $('#telefone').val();
    var id_usuario = "";

     var pedido_balcao = "<?= $sessao_pedido_balcao ?>";

    if(pedido_balcao == ""){

      if (telefone.length < 15) {
        alertWarning("Coloque o número de telefone completo");
        return;
      }

      if (telefone == "") {
        alertWarning('Preencha seu Telefone');
        $('#telefone').focus();
        return;
      }


      if (nome == "") {
        alertWarning('Preencha seu Nome');
        $('#telefone').focus();
        return;
      }

    }

    $('#colapse-2').click();


  }




  function cupom() {
    var total_compra = "<?= $total_carrinho ?>";
    var taxa_entrega = $('#taxa-entrega-input').val();
    var telefone_cliente = $('#telefone').val();
    if (taxa_entrega == "") {
      taxa_entrega = 0;
    }
    var total_final = parseFloat(total_compra) + parseFloat(taxa_entrega);
    var codigo_cupom = $('#cupom').val();
    if (codigo_cupom == "") {
      alertWarning("Preencha o código do cupom");
      return;
    }

    $.ajax({
      url: 'js/ajax/cupom.php',
      method: 'POST',
      data: {
        total_final,
        codigo_cupom,
        telefone_cliente
      },
      dataType: "text",

      success: function(mensagem) {
        var split = mensagem.split('**')


        if (split[0].trim() == '0') {
          alertWarning('Código do Cupom Inválido');
        } else if (split[0].trim() == '1') {
          alertWarning('Este cupom está vencido!');
        } else if (split[0].trim() == '2') {
          alertWarning('Este cupom não é mais válido!');
        } else if (split[0].trim() == '3') {
          alertWarning('Este cupom só é válido para compras acima de R$' + split[1]);
        } else {

          $('#total-carrinho-finalizar').text(split[0]);
          $('#valor-cupom').val(split[1]);
          $('#div_cupom').hide();

          $('#desconto_div').show();
          $('#total_cupom').text(split[2]);


          alertWarning('Cupom Inserido!');
          pix();
        }

      },

    });
  }
</script>



<script>
  var restaurantCoords = {
    latitude: "<?= $latitude_rest ?>",
    longitude: "<?= $longitude_rest ?>"
  };


  var cepCampo = document.getElementById('cep');
  var cepConsulta = 0;
  var cepStatus = document.createElement('small');
  cepStatus.setAttribute('role', 'status');
  cepStatus.style.display = 'block';
  cepCampo.closest('.group').appendChild(cepStatus);
  cepCampo.addEventListener('input', function(event) {
    var cep = event.target.value.replace(/\D/g, '').slice(0, 8);
    event.target.value = cep.length > 5 ? cep.slice(0, 5) + '-' + cep.slice(5) : cep;
    cepConsulta++;
    cepStatus.textContent = '';
    if (cep.length === 8) fetchAddressData(cep);
  });

  function calcularFreteDistancia() { calcularFrete(); }

  function fetchAddressData(cep) {
    var consulta = ++cepConsulta;
    var rua = document.getElementById('rua');
    var bairro = document.getElementById('bairro');
    var cidade = document.getElementById('cidade');
    var anterior = [rua.value, bairro.value, cidade ? cidade.value : ''];
    var atual = function() {
      return consulta === cepConsulta && cepCampo.value.replace(/\D/g, '') === cep;
    };
    var normalizar = function(v) {
      return String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
    };
    cepStatus.textContent = 'Consultando CEP...';
    var controller = new AbortController();
    var timeout = setTimeout(function(){ controller.abort(); }, 8000);
    fetch('https://viacep.com.br/ws/' + cep + '/json/', {signal:controller.signal})
      .then(function(response) {
        if (!response.ok) throw new Error('CEP indisponível');
        return response.json();
      })
      .then(function(data) {
        if (!atual()) return;
        if (data.erro) {
          cepStatus.textContent = 'CEP não encontrado. Confira ou preencha o endereço manualmente.';
          return;
        }
        if (rua.value === anterior[0] && data.logradouro) rua.value = data.logradouro;
        if (cidade && cidade.value === anterior[2] && data.localidade) cidade.value = data.localidade;
        var bairroPendente = false;
        if (bairro.value === anterior[1]) {
          if (bairro.tagName === 'SELECT') {
            var opcao = Array.from(bairro.options).find(function(item) {
              return item.value && normalizar(item.value) === normalizar(data.bairro);
            });
            bairro.value = opcao ? opcao.value : '';
            bairroPendente = !opcao;
          } else if (data.bairro) {
            bairro.value = data.bairro;
          }
        }
        cepStatus.textContent = bairroPendente ? 'Selecione o bairro de entrega.' : (!data.logradouro ? 'Informe a rua e o número.' : 'Confira o endereço e informe o número.');
        if ($('#entrega').val() === 'Delivery') calcularFrete();
      })
      .catch(function() {
        if (atual()) cepStatus.textContent = 'Consulta indisponível. Preencha o endereço manualmente.';
      })
      .finally(function(){ clearTimeout(timeout); });
  }

  function calculateDistance(coord1, coord2) {
    var lat1 = toRadians(coord1.latitude);
    var lon1 = toRadians(coord1.longitude);
    var lat2 = toRadians(coord2.latitude);
    var lon2 = toRadians(coord2.longitude);

    var R = 6371; // Raio da Terra em quilômetros

    var dLat = lat2 - lat1;
    var dLon = lon2 - lon1;

    var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(lat1) * Math.cos(lat2) *
      Math.sin(dLon / 2) * Math.sin(dLon / 2);
    var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    var distance = R * c;
    return distance;
  }

  function toRadians(degrees) {
    return degrees * (Math.PI / 180);
  }

  function calculateDeliveryCost(distance) {
    var valor_km = "<?= $valor_km ?>";
    if (valor_km == "" || valor_km <= 0) {
      valor_km = 1;
    }
    var roundedDistance = Math.ceil(distance);

    //aqui entra a verificação solicitada
    /*
    if(roundedDistance <= 3){
      return 5;
    }else if (roundedDistance > 3 && roundedDistance <= 6){
      return 7;
    }else if (roundedDistance > 6 && roundedDistance <= 9){
      return 10;
    }
    */

    //abaixo calculo com base no valor das configurações;

    if(valor_km == "" || valor_km <= 0){
        valor_km = 1;
      }
      var roundedDistance = Math.ceil(distance);
      return roundedDistance * valor_km;

  }
</script>




<script src="http://maps.google.com/maps/api/js?sensor=false"></script>
<script>
  var x = document.getElementById("demo");

  function localizacao() {
    $("#rua").val('Carregando!!');

    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(showPosition, showError);
    } else {
      x.innerHTML = "Geolocalização não é suportada nesse browser.";
    }


  }

  function showPosition(position) {
    lat = position.coords.latitude;
    lon = position.coords.longitude;

    geo(lat, lon);
  }

  function showError(error) {
    switch (error.code) {
      case error.PERMISSION_DENIED:
        x.innerHTML = "Usuário rejeitou a solicitação de Geolocalização."
        break;
      case error.POSITION_UNAVAILABLE:
        x.innerHTML = "Localização indisponível."
        break;
      case error.TIMEOUT:
        x.innerHTML = "O tempo da requisição expirou."
        break;
      case error.UNKNOWN_ERROR:
        x.innerHTML = "Algum erro desconhecido aconteceu."
        break;
    }
  }
</script>



<script type="text/javascript">
  function geo(latitude, longitude) {
    $.getJSON('https://nominatim.openstreetmap.org/reverse?format=json&addressdetails=1&zoom=18&lat=' +
      encodeURIComponent(latitude) + '&lon=' + encodeURIComponent(longitude), function(res) {
      var endereco = res.address || {};
      var rua = endereco.road || endereco.pedestrian || endereco.residential || endereco.street || '';
      var numero = endereco.house_number || '';
      var cep = (endereco.postcode || '').replace(/\D/g, '').slice(0, 8);
      var bairro = endereco.suburb || endereco.neighbourhood || endereco.quarter || '';
      var cidade = endereco.city || endereco.town || endereco.village || endereco.municipality || '';

      if (rua) $('#rua').val(rua);
      // Número só é preenchido quando o mapa informa explicitamente.
      if (numero) $('#numero').val(numero);
      if (cidade) $('#cidade').val(cidade);
      if (cep.length === 8) {
        $('#cep').val(cep.slice(0, 5) + '-' + cep.slice(5));
      }
      var bairroInput = document.getElementById('bairro');
      if (bairroInput && bairro) {
        if (bairroInput.tagName === 'SELECT') {
          var opcao = Array.from(bairroInput.options).find(function(item) {
            return item.value.trim().toLocaleLowerCase('pt-BR') === bairro.trim().toLocaleLowerCase('pt-BR');
          });
          if (opcao) $(bairroInput).val(opcao.value).trigger('change');
        } else {
          $(bairroInput).val(bairro);
        }
      }
      if ("<?= $entrega_distancia ?>" === 'Sim' && "<?= $chave_api_maps ?>" !== '' && cep.length === 8) {
        calcularFreteDistancia();
      }
      if (!numero) $('#numero').focus();
    }).fail(function() {
      alertWarning('Não foi possível obter o endereço pela localização. Preencha manualmente.');
      $('#rua').val('');
    });
  };

</script>




<!-- Link para o CSS do Select2 -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>

<!-- Inicialização do Select2 -->
<script>
  $(document).ready(function() {
    $('#bairro').select2({
      placeholder: "Selecione um Bairro", // Placeholder
      allowClear: true, // Permite limpar a seleção
      width: '100%' // Para garantir que ocupe toda a largura disponível
    });
  });
</script>

<!-- CSS Customizado para o Select2 -->
<style>
  /* Remover borda extra do Select2 e adicionar borda inferior */
  .select2-container--default .select2-selection--single {
    border: none !important;
    border-bottom: 1px solid #000 !important; /* Linha simples abaixo do input */
    height: 38px !important; /* Ajusta a altura do campo */
  }

  /* Ajustar a altura do input para ficar alinhado */
  .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 38px !important; /* Ajuste a altura para ficar igual ao seu input */
    font-size: 17px !important; /* Ajuste o tamanho da fonte conforme necessário */
  }

  /* Estilo do dropdown do Select2 */
  .select2-container--default .select2-selection--single .select2-selection__arrow {
    top: 10px; /* Posiciona a seta corretamente */
  }

  /* Estilo do campo do select quando estiver em foco */
  .select2-container--default .select2-selection--single:focus {
    border-color: #000 !important; /* Caso precise adicionar um foco */
  }

  .select2-container--default .select2-selection--single {
  border-radius: 0 !important;
}

</style>