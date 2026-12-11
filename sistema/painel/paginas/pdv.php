<?php 
$_SESSION['sessao_usuario'] = $id_usuario;
$_SESSION['id_edicao'] = 0;
$pag = 'pdv';
if (empty($_SESSION['pdv_token_atual']) || !preg_match('/^[a-f0-9]{32}$/', (string)$_SESSION['pdv_token_atual'])) {
    $_SESSION['pdv_token_atual'] = bin2hex(random_bytes(16));
}
// Se o formulario for recarregado com um token de venda ja confirmada,
// preparar um identificador novo antes de exibir o PDV.
$chaveTokenAtual = (int)$id_empresa . ':' . (int)$id_usuario . ':' . $_SESSION['pdv_token_atual'];
if (isset($_SESSION['pdv_vendas_confirmadas'][$chaveTokenAtual])) {
    $_SESSION['pdv_token_atual'] = bin2hex(random_bytes(16));
}


$id_mesa = @$_POST['id_mesa'];

$query2 = $pdo->query("SELECT * FROM abertura_mesa where mesa = '$id_mesa' and status = 'Aberta' and empresa = '$id_empresa'");
$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
if(@count($res2) > 0){
	$id_ab_mesa = @$res2[0]['id'];
	$_SESSION['id_ab_mesa'] = $id_ab_mesa;
}else{
	$id_ab_mesa = "";
	$_SESSION['id_ab_mesa'] = "";
}

//buscar os dados da mesa
$query2 = $pdo->query("SELECT * FROM mesas where id = '$id_mesa' ");
$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
if(@count($res2) > 0){
	$nome_mesa = 'Mesa: ' . @$res2[0]['nome'];
	$_SESSION['nome_mesa'] = $nome_mesa;
}else{
	$nome_mesa = "";
	 $_SESSION['nome_mesa'] = '';
}


//verificar se ele tem a permissão de estar nessa página
if(@$vendas == 'ocultar' and $novo_pedido == 'ocultar' and $pedido_site == 'ocultar'){
	echo "<script>window.location='index.php'</script>";
	exit();
}

//verificar se o caixa está aberto
$query = $pdo->query("SELECT * from caixas where operador = '$id_usuario' and data_fechamento is null");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if($linhas > 0){
	
}else{
	//echo '<script>alert("Não possui caixa Aberto, abra o caixa!")</script>';
	if($abertura_caixa == 'Sim' and $nivel_usuario != 'Administrador'){
		//echo '<script>window.location="caixas"</script>';  
	}	
}


$data_atual = date('Y-m-d');

?>

<!-- PRELOADER (Bootstrap) -->
<div id="preloader-bs" class="position-fixed top-0 start-0 w-100 h-100 bg-white bg-opacity-90 d-flex align-items-center justify-content-center" style="z-index:9999;">
  <div class="text-center">
    <div class="spinner-border" role="status" aria-label="Carregando"></div>
    <div class="small text-muted mt-2">Carregando...</div>
  </div>
</div>

<script>
  function hidePreloaderBS(){ var el=document.getElementById('preloader-bs'); if(el){ el.style.opacity='0'; el.style.transition='opacity .25s ease'; setTimeout(()=>el.remove(), 250); } }
  window.addEventListener('load', hidePreloaderBS);
  setTimeout(hidePreloaderBS, 8000); // fallback
  window.PDVPreloaderBS = {
    show: ()=>{ if(!document.getElementById('preloader-bs')){ const d=document.createElement('div'); d.id='preloader-bs'; d.className='position-fixed top-0 start-0 w-100 h-100 bg-white bg-opacity-90 d-flex align-items-center justify-content-center'; d.style.zIndex='9999'; d.innerHTML='<div class="text-center"><div class="spinner-border" role="status" aria-label="Processando"></div><div class="small text-muted mt-2">Processando...</div></div>'; document.body.appendChild(d);} },
    hide: hidePreloaderBS
  };
</script>


<link rel="stylesheet" type="text/css" href="css/pdv.css?v=20261121-marrom2">
<style>
.pdv-product-code{font-size:12px;color:#475569;margin:5px 0;overflow-wrap:anywhere;font-weight:600}

.pdv-aviso-atualizacao{padding:12px;margin:8px 0;background:#fff5e8;border:1px solid #b99378;border-radius:10px;color:#512c24;font-weight:700}
.pdv-aviso-atualizacao button{margin-left:8px;border:0;border-radius:7px;background:#512c24;color:#fff;padding:8px 12px;cursor:pointer}
.pdv-limpar-popup{border-radius:18px!important;padding:22px!important}
.pdv-limpar-popup .swal2-title{color:#512c24!important;font-weight:800!important}
.pdv-limpar-popup .swal2-actions{gap:10px!important}
.pdv-limpar-popup .swal2-confirm,.pdv-limpar-popup .swal2-cancel{border-radius:9px!important;padding:12px 18px!important;min-height:44px;font-weight:700!important}
.pdv-limpar-conteudo{color:#512c24}
.pdv-limpar-conteudo p{margin-bottom:12px}
.pdv-limpar-conteudo strong{display:block;background:#fffaf3;border:1px solid #e1c6ae;border-radius:10px;padding:10px}
@media(max-width:500px){.pdv-limpar-popup .swal2-actions{flex-direction:column-reverse;width:100%}.pdv-limpar-popup .swal2-confirm,.pdv-limpar-popup .swal2-cancel{width:100%;margin:0!important}}
.pdv-resumo-comanda{margin-top:12px;padding:13px 14px;background:#fffaf3;border:1px solid #d7bba5;border-radius:12px;color:#512c24}
.pdv-resumo-mesa{font-size:12px;font-weight:700;margin-bottom:8px}
.pdv-resumo-linha{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pdv-resumo-itens,.pdv-resumo-total{display:flex;flex-direction:column;gap:3px;min-width:0}
.pdv-resumo-itens>span,.pdv-resumo-total>span{font-size:12px;font-weight:700;color:#6b5046}
.pdv-resumo-itens strong{font-size:15px;color:#512c24}
.pdv-resumo-itens small{font-size:11px;font-weight:600}
.pdv-resumo-total{margin-left:auto;text-align:right}
.pdv-resumo-total strong{font-size:23px;line-height:1.15;color:#512c24;font-weight:900;white-space:nowrap}
.pdv-aviso-fechamento-popup{border-radius:16px!important;border:1px solid #d4b49b!important}
.pdv-aviso-fechamento-popup .swal2-title{color:#512c24!important}
.pdv-aviso-fechamento-popup .swal2-html-container{color:#4d3a32!important;line-height:1.55}
.pdv-status-fechamento{display:flex;align-items:center;gap:9px;padding:11px 13px;border-radius:10px;font-size:13px;font-weight:750;margin-top:14px;line-height:1.4}
.pdv-status-fechamento i{font-size:17px;flex-shrink:0}
.pdv-status-atencao{background:#fff3e6;border:1px solid #c99b6b;color:#663c21}
.pdv-status-pronto{background:#eaf6e9;border:1px solid #6b9b68;color:#205d2c}
.pdv-valores-rapidos{margin-top:9px}
.pdv-valores-rotulo{display:block;color:#512c24;font-size:12px;font-weight:700;margin-bottom:6px}
.pdv-valores-botoes{display:flex;flex-wrap:wrap;gap:6px}
.pdv-valores-botoes button{background:#fffaf3;color:#512c24;border:1px solid #b99378;border-radius:8px;padding:8px 10px;min-height:38px;font-size:12px;font-weight:800;cursor:pointer}
.pdv-valores-botoes button.pdv-valor-selecionado{background:#512c24!important;color:#fff!important;border-color:#512c24!important;box-shadow:0 0 0 2px #d9b99e}
.pdv-valores-botoes button.pdv-valor-limpar{background:#f4e9e0;border-style:dashed}
.pdv-valores-botoes button:hover,.pdv-valores-botoes button:focus-visible{background:#512c24;color:#fff;outline:2px solid #b87542;outline-offset:1px}
.pdv-resumo-recebido{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:10px;padding-top:10px;border-top:1px solid #e1c6ae;font-size:13px;font-weight:700;color:#512c24}
.pdv-resumo-recebido strong{font-size:17px;white-space:nowrap}
.pdv-resumo-faltante{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:10px;padding:10px 12px;background:#fff1e5;border:1px solid #b65d32;border-radius:9px;color:#7d2d13;font-size:13px;font-weight:800}
.pdv-resumo-faltante strong{font-size:17px;white-space:nowrap}
.pdv-resumo-troco{display:flex;justify-content:space-between;gap:10px;margin-top:10px;padding-top:9px;border-top:1px solid #e1c6ae;font-size:13px;font-weight:700}
.pdv-resumo-troco strong{font-size:16px}
@media(max-width:480px){.pdv-resumo-comanda{padding:11px}.pdv-resumo-total strong{font-size:21px}.pdv-resumo-linha{gap:8px}}
.pdv-comanda-vazia{min-height:158px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;text-align:center;padding:20px 16px;color:#512c24;background:#fffaf3;border:1px dashed #b99378;border-radius:12px;margin:4px 0}
.pdv-comanda-vazia-icone{display:inline-flex;align-items:center;justify-content:center;width:46px;height:46px;border-radius:50%;background:#f0e0d2;color:#512c24;font-size:20px}
.pdv-comanda-vazia strong{font-size:16px;font-weight:800}
.pdv-comanda-vazia>span:last-child{font-size:13px;max-width:300px;line-height:1.45;color:#66534b}
.pdv-comanda-lista{width:100%;max-height:280px;overflow-y:auto;overflow-x:hidden;scrollbar-width:thin;scrollbar-gutter:stable;padding:4px 12px 8px 0;box-sizing:border-box}
.pdv-comanda-item{padding:10px 0 14px;border-bottom:1px solid #e6d8cd;margin:0!important;min-width:0}
.pdv-comanda-item:last-child{border-bottom:0}
.pdv-comanda-detalhes{min-width:0;padding-right:44px!important;overflow-wrap:anywhere}
.pdv-remover-area{position:absolute;top:0;right:2px;z-index:1}
.pdv-comanda-controles{min-width:0;max-width:100%}
.pdv-total-item{margin-left:0!important;white-space:normal!important;overflow-wrap:anywhere}
@media(max-width:600px){.pdv-comanda-lista{max-height:300px;padding-right:10px}.pdv-comanda-detalhes{padding-right:40px!important}.pdv-comanda-controles{gap:7px}}
.pdv-remover-item{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid #b99378;border-radius:9px;background:#fffaf3;color:#7d1107;cursor:pointer;font-size:16px}
.pdv-remover-item:hover,.pdv-remover-item:focus-visible{background:#f7e3da;color:#512c24;outline:2px solid #b87542;outline-offset:1px}
.pdv-remover-item:disabled{opacity:.5;cursor:wait}
.pdv-exclusao-popup{border-radius:18px!important;padding:22px!important}
.pdv-exclusao-popup .swal2-title{color:#512c24!important;font-weight:800!important}
.pdv-exclusao-popup .swal2-actions{gap:10px!important}
.pdv-exclusao-popup .swal2-confirm,.pdv-exclusao-popup .swal2-cancel{border-radius:9px!important;padding:12px 18px!important;font-weight:700!important;min-height:44px}
.pdv-exclusao-conteudo{color:#512c24;text-align:center}
.pdv-exclusao-produto{background:#fffaf3;border:1px solid #e1c6ae;border-radius:12px;padding:13px;font-size:17px;font-weight:800;overflow-wrap:anywhere}
.pdv-exclusao-conteudo p{margin:12px 0 0;color:#5e4c45}
@media(max-width:500px){.pdv-exclusao-popup .swal2-actions{flex-direction:column-reverse;width:100%}.pdv-exclusao-popup .swal2-confirm,.pdv-exclusao-popup .swal2-cancel{width:100%;margin:0!important}}
.pdv-comanda-controles{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-top:7px;font-size:13px;color:#512c24!important}
.pdv-quantidade-grupo{display:inline-flex;align-items:center;border:1px solid #b99378;border-radius:9px;overflow:hidden;background:#fffaf3}
.pdv-quantidade-grupo.ocultar{display:none!important}
.pdv-quantidade-grupo.pdv-quantidade-carregando{position:relative;cursor:wait}
.pdv-quantidade-grupo.pdv-quantidade-carregando::after{content:"";position:absolute;left:50%;top:50%;width:17px;height:17px;margin:-9px 0 0 -9px;border:3px solid #d8bca8;border-top-color:#512c24;border-radius:50%;animation:pdv-quantidade-giro .65s linear infinite;pointer-events:none}
.pdv-quantidade-grupo.pdv-quantidade-carregando .pdv-quantidade-input{color:transparent!important}
@keyframes pdv-quantidade-giro{to{transform:rotate(360deg)}}
@media(prefers-reduced-motion:reduce){.pdv-quantidade-grupo.pdv-quantidade-carregando::after{animation:none;border-top-color:#512c24}}

.pdv-quantidade-btn{display:inline-flex;align-items:center;justify-content:center;width:38px;height:40px;min-width:38px;background:#512c24;color:#fff;border:0;cursor:pointer;font-size:14px;transition:background .15s}
.pdv-quantidade-btn:disabled{opacity:.55!important;cursor:wait!important;background:#826359!important}
.pdv-quantidade-input:disabled{opacity:.7!important;cursor:wait!important}
.pdv-quantidade-btn:hover,.pdv-quantidade-btn:focus-visible{background:#351b17;color:#fff}
.pdv-quantidade-btn:focus-visible,.pdv-quantidade-input:focus-visible{outline:2px solid #b87542;outline-offset:-2px}
.pdv-quantidade-input{width:48px!important;height:40px!important;min-height:40px!important;padding:3px!important;text-align:center!important;border:0!important;border-radius:0!important;background:#fffdf9!important;color:#512c24!important;font-size:16px!important;font-weight:800!important}
.pdv-quantidade-unidade{font-size:12px;font-weight:600;white-space:nowrap}
.pdv-total-item{margin-left:auto;white-space:nowrap;font-size:13px;color:#512c24}
.pdv-total-item strong{font-size:14px}
@media(max-width:767px){.pdv-quantidade-btn{width:44px;min-width:44px;height:44px}.pdv-quantidade-input{height:44px!important;min-height:44px!important}}
.pdv-estoque-popup{border-radius:18px!important;padding:22px 22px 26px!important;max-width:480px!important}
.pdv-estoque-popup .swal2-title{color:#512c24!important;font-size:25px!important;line-height:1.2!important}
.pdv-estoque-popup .swal2-html-container{margin:16px 0 0!important;overflow:visible!important}
.pdv-estoque-produto{font-size:19px;font-weight:800;color:#512c24;margin-bottom:16px;overflow-wrap:anywhere}
.pdv-estoque-valores{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-bottom:16px}
.pdv-estoque-valor{background:#fff8ee;border:1px solid #d6b69a;border-radius:12px;padding:13px 8px;display:flex;flex-direction:column;gap:5px}
.pdv-estoque-valor span{color:#694537;font-size:14px;font-weight:700}
.pdv-estoque-valor strong{color:#512c24;font-size:28px;line-height:1.1}
.pdv-estoque-alerta p,.pdv-estoque-erro{color:#65483b;font-size:15px;line-height:1.5;margin:0}
.pdv-estoque-popup .swal2-confirm{background:#512c24!important;color:#fff!important;min-height:44px;padding:10px 30px!important;border-radius:8px!important;font-weight:700}
@media(max-width:480px){.pdv-estoque-popup{width:calc(100% - 28px)!important;padding:16px!important}.pdv-estoque-popup .swal2-title{font-size:22px!important}.pdv-estoque-valor strong{font-size:24px}}

</style>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style id="bc-mobile-stage4">
@media(max-width:1023px){
html body .pdv_body .pdv-container{display:flex!important;flex-direction:column!important;gap:16px!important;padding:0!important;min-width:0}
html body .pdv_body :is(.products-section,.cart-section){width:100%!important;max-width:100%!important;min-width:0;position:static!important}
html body .pdv_body :is(.products-section,.cart-section)>div{min-width:0}
html body .pdv_body .products-section>div:first-child,html body .pdv_body .cart-section>div{padding:12px!important}
html body .pdv_body .search-container input{width:100%;min-height:44px;font-size:16px!important}
html body .pdv_body .category-pill{flex:0 0 auto;min-height:64px}
html body .pdv_body #listar{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:10px!important}
html body .pdv_body #listar .product-card{min-width:0;max-width:100%;overflow-wrap:break-word}
html body .pdv_body #listar .product-card img{max-width:100%;object-fit:contain}
html body .pdv_body #form_venda .grid{gap:10px!important;grid-template-columns:repeat(2,minmax(0,1fr))!important}
html body .pdv_body #form_venda .grid>div{min-width:0}
html body .pdv_body #form_venda :is(input:not([type=hidden]):not([type=checkbox]),select){width:100%;min-width:0;min-height:44px;font-size:16px!important}
html body .pdv_body #form_venda .col-md-10{flex:1;min-width:0}
html body .pdv_body #form_venda .col-md-2{flex:0 0 44px}
html body .pdv_body #form_venda .select2-container{width:100%!important;max-width:100%}
html body .pdv_body .pdv-valores-botoes{display:flex;flex-wrap:wrap;gap:6px}
html body .pdv_body .pdv-valores-botoes button{min-height:44px;flex:1 1 100px}
html body .pdv_body :is(.btn-finalize,.btn-cancel,.btn-search){min-height:44px;white-space:normal}
html body .pdv_body .pdv-comanda-lista{max-height:380px;overflow-y:auto}
html body :is(#modalCliente,#modalPdvExtras,#modalQuantidade,#modalGrade,#modalSabores,#modalVerGrade) .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body :is(#modalCliente,#modalPdvExtras,#modalQuantidade,#modalGrade,#modalSabores,#modalVerGrade) .modal-body{padding:12px!important;overflow-wrap:break-word}
html body :is(#modalCliente,#modalPdvExtras,#modalQuantidade,#modalGrade,#modalSabores,#modalVerGrade) :is(.form-control,.form-select,.btn){min-height:44px;max-width:100%}
}
@media(max-width:767px){
html body .pdv_body #listar{grid-template-columns:repeat(2,minmax(0,1fr))!important}
html body .pdv_body #form_venda>.flex.mt-6{flex-wrap:wrap}
html body .pdv_body #form_venda>.flex.mt-6 :is(.btn-finalize,.btn-cancel){flex:1 1 100%}
html body .pdv_body .bc-pdv-mobile-nav{display:flex!important;gap:8px;flex-wrap:wrap;margin:10px 0}
html body .pdv_body .bc-pdv-mobile-nav a{flex:1;min-height:44px;display:flex;align-items:center;justify-content:center;border:1px solid #d7c5b7;border-radius:9px;color:#63351e;background:#fff;text-decoration:none}
html body .pdv_body :is(#bc-pdv-produtos,#bc-pdv-comanda){scroll-margin-top:100px}
}
</style>
<div class="pdv_body">
<nav class="bc-pdv-mobile-nav" style="display:none" aria-label="Atalhos do PDV"><a href="#bc-pdv-produtos">Produtos</a><a href="#bc-pdv-comanda">Comanda e pagamento</a></nav>
 <!-- Main Content -->
  <main class="">
    <div class="flex flex-col lg:flex-row gap-6 pdv-container bg-white">
      <!-- Produtos Section -->
      <div id="bc-pdv-produtos" class="w-full lg:w-2/3 products-section">
        <!-- Barra de Busca e Categorias -->
        <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
          <div class="search-container mb-4">
            <i class="fas fa-search search-icon"></i>
            <input style="font-weight: normal" type="text" autocomplete="off" placeholder="Buscar por nome ou código / bipar produto..." class="form-input" name="txt_buscar" id="txt_buscar">
           
          </div>
          
          <div class="flex overflow-x-auto pb-2 gap-3">
           
          	
		<?php 
		$query = $pdo->query("SELECT * from categorias where ativo = 'Sim' and empresa = '$id_empresa' order by nome asc");
		$res = $query->fetchAll(PDO::FETCH_ASSOC);
		$linhas = @count($res);
		if($linhas > 0){
			for($i=0; $i<$linhas; $i++){
				$id = $res[$i]['id'];
				$nome = $res[$i]['nome'];	
				$foto = $res[$i]['foto'];	
				$ativo = $res[$i]['ativo'];
				$icone = $res[$i]['foto'];
				$mais_sabores = $res[$i]['mais_sabores'];

				$nomeF = mb_strimwidth($nome, 0, 20, "..."); 
				
		//totalizar produtos
				$query2 = $pdo->query("SELECT * from produtos where categoria = '$id' and ativo = 'Sim' and (estoque > 0 or tem_estoque = 'Não') and empresa = '$id_empresa'  ");
				$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
				$produtos = @count($res2);

				if($produtos > 0){
					?>
	            <button type="button" onclick="listar('<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?>')" class="category-pill flex flex-col items-center px-3 py-2 rounded-xl bg-white text-secondary text-sm font-medium whitespace-nowrap shadow-sm">
				  <div class="w-12 h-12 rounded-full bg-neutral-100 flex items-center justify-center mb-1 overflow-hidden">
				    <img src="/media-delivery.php?tipo=categorias&amp;arquivo=<?php echo rawurlencode($foto) ?>" class="w-full h-full object-cover rounded-full">
				  </div>
				  <span class="text-dark"><small><?php echo $nomeF ?></small></span>
				</button>


        <?php } } } ?>

          
          </div>
        </div>
        
        <!-- Grid de Produtos -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4 bg-white" id="listar">


         
          
          
         
        </div>
      </div>
      
      <!-- Carrinho Section -->
      <div id="bc-pdv-comanda" class="w-full lg:w-1/3 cart-section">
        <div class="bg-white rounded-xl shadow-sm p-4">
                   <!-- Lista de Itens no Carrinho -->
         <div id="listar_vendas" style="margin-top: -10px"></div>
         <?php if(!($id_ab_mesa > 0)){ ?>
         <div id="pdv-status-fechamento" class="pdv-status-fechamento" role="status" aria-live="polite">
           <i id="pdv-status-icone" class="fas fa-info-circle" aria-hidden="true"></i>
           <span id="pdv-status-texto">Selecione os produtos e a forma de pagamento.</span>
         </div>
         <?php } ?>
          
          
          <form id="form_venda" novalidate>     

          <?php if($id_ab_mesa == ""){ ?>    
          <!-- Cliente e Pagamento -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-dark mb-1">Cliente</label>
            <div class="flex gap-2">
              
              <div class="col-md-10" style="padding:0">
              <div id="listar_clientes">
										
			  </div>
			  </div>
            	
            	<div class="col-md-2" style="">
              <button type="button" class="btn-search bg-success" data-bs-toggle="modal" data-bs-target="#modalCliente">
                <i class="fas fa-plus"></i>
              </button>
          </div>
            </div>
          </div>
          
         <div class="grid grid-cols-2 gap-4 mb-4">
            <div>
            	<div class="flex items-center justify-between">
 <label class="block text-sm font-medium text-dark mb-1">Forma de Pagamento</label>

  <a href="#" onclick="chamarPix(); return false;" title="Gerar QR Code Pix">
    <i class="fas fa-qrcode text-primary" style="font-size:18px;"></i>
  </a>
</div>
            
            <select class="form-select" id="saida" name="saida" required="" onchange="chamarPix(); atualizarPagamentoPdv()">
              <option value="">Forma de Pgto</option>
              						<?php if($token_mp != ""){ ?>
											<option value="pix_mp">Pix QRCode</option>
										<?php } ?>
												<?php 
												$query = $pdo->query("SELECT * FROM formas_pgto where empresa = '$id_empresa' order by id asc");
												$res = $query->fetchAll(PDO::FETCH_ASSOC);
												for($i=0; $i < @count($res); $i++){
													foreach ($res[$i] as $key => $value){}

														?>	
													<option value="<?php echo $res[$i]['nome'] ?>"><?php echo $res[$i]['nome'] ?></option>

												<?php } ?>
            </select>
          </div>  


          <div>
              <label class="block text-sm font-medium text-dark mb-1">Data de Pagamento</label>
            <input type="date" class="form-control" id="data2" name="data2" value="<?php echo $data_atual; ?>">
            </div> 


          </div>    
       

           <div class="grid grid-cols-2 gap-4 mb-4">            
            <div>
              <label class="block text-sm font-medium text-dark mb-1">Valor Pago</label>
              <input type="text" class="form-control" id="valor_pago" name="valor_pago" value="0" oninput="atualizarPagamentoPdv()" readonly="">
              <div id="pdv-valores-rapidos" class="pdv-valores-rapidos" style="display:none" role="group" aria-label="Valores rápidos de dinheiro recebido">
                <span class="pdv-valores-rotulo">Recebido em dinheiro</span>
                <div class="pdv-valores-botoes">
                  <button type="button" data-valor-pdv="exato" aria-pressed="false" onclick="definirValorRapidoPdv('exato')">Alt+1 · Valor exato</button>
                  <button type="button" data-valor-pdv="20" aria-pressed="false" onclick="definirValorRapidoPdv(20)">R$ 20 · Alt+2</button>
                  <button type="button" data-valor-pdv="50" aria-pressed="false" onclick="definirValorRapidoPdv(50)">R$ 50 · Alt+3</button>
                  <button type="button" data-valor-pdv="100" aria-pressed="false" onclick="definirValorRapidoPdv(100)">R$ 100 · Alt+4</button>
                  <button type="button" class="pdv-valor-limpar" onclick="limparValorRecebidoPdv()" aria-label="Limpar valor recebido"><i class="fa fa-eraser" aria-hidden="true"></i> Limpar · Alt+L</button>
                </div>
              </div>
            </div>

             <div>
            	<label class="block text-sm font-medium text-dark mb-1">Desconto <a id="desc_reais" class="desconto_link_ativo" href="#" onclick="tipoDesc('reais')">R$</a> / <a id="desc_p" class="desconto_link_inativo" href="#" onclick="tipoDesc('%')">%</a></label>
             
              <input type="number" class="form-control" id="desconto" name="desconto" placeholder="R$" onkeyup="listarVendas()">
            </div>
          </div>
         
          
          <div class="grid grid-cols-2 gap-4 mb-4">          
            
             <div>
              <label class="block text-sm font-medium text-dark mb-1">Frete</label>
              <input type="text" class="form-control" name="frete" id="frete" placeholder="Valor Frete"  onkeyup="listarVendas()">
            </div>

            <div>
              <label class="block text-sm font-medium text-dark mb-1">Troco</label>
              <input type="text" class="form-control" id="troco_resultado" placeholder="R$ 0,00" readonly aria-label="Troco calculado">
              <input type="hidden" id="troco" name="troco" value="0">
            </div>


          </div>


           <div class="grid grid-cols-2 gap-4 mb-4">  
           	 <div>
           <label class="block text-sm font-medium text-dark mb-1">Pedido Delivery?</label>        
           		 <select class="form-select" id="entrega" name="entrega">
	              <option value="">Não</option>	
	              <option value="Delivery">Delivery</option>	
	               <option value="Consumir Local">Consumir no Local</option>	
	               <option value="Retirar">Retirar no Local</option>												
            </select>
             </div>

           </div>
          
        


          <div class="mb-3">
            <label class="d-flex align-items-center gap-2" style="cursor:pointer;color:#512c24">
              <input type="checkbox" id="pdv_dividir_pagamento" name="pdv_dividir_pagamento" value="1" onchange="atualizarPagamentoPdv()">
              <strong>Dividir pagamento em duas formas</strong>
            </label>
            <small class="text-muted">Marque para informar a primeira parte e escolher como pagar o restante.</small>
          </div>

          <div id="div_pgto2">
									<span><b>Total Restante: <span class="text-danger">R$ <span id="total_restante"></span></span></b></span>
								

									<div class="grid grid-cols-2 gap-4 mb-4">

									<div>						
										<label class="block text-sm font-medium text-dark mb-1">Data Pagamento 2</label> 
										<input type="date" class="form-control" id="data_restante" name="data_restante" value="<?php echo $data_atual ?>">
										
									</div>

									<div>					
											<label class="block text-sm font-medium text-dark mb-1">Pgto Restante</label>
											<select class="form-select" name="forma_pgto2" id="forma_pgto2"> 
												<option value="">Forma de Pgto</option>
												<?php 
												$query = $pdo->query("SELECT * FROM formas_pgto where empresa = '$id_empresa' order by id asc");
												$res = $query->fetchAll(PDO::FETCH_ASSOC);
												for($i=0; $i < @count($res); $i++){
													foreach ($res[$i] as $key => $value){}

														?>	
													<option value="<?php echo $res[$i]['nome'] ?>"><?php echo $res[$i]['nome'] ?></option>

												<?php } ?>

											</select>
									</div>

								</div>

								</div>

			<?php } ?>
          
          <div class="flex gap-3 mt-6">

          	<?php if($id_ab_mesa == ""){ ?>
            <button type="button" class="btn-cancel flex-1" onclick="limparVenda()">
              <i class="fas fa-times mr-2"></i> Limpar Venda
            </button>
        <?php } ?>

            <?php if($id_ab_mesa > 0){ ?>
            	<a href="#" onclick="window.close()" class="btn-finalize flex-1">
              <i class="fas fa-check mr-2"></i> Adiconar a Mesa
            </a>
            <?php }else{ ?>
            	<button id="btn_venda" type="submit" class="btn-finalize flex-1">
              <i class="fas fa-check mr-2"></i> Finalizar Venda
            </button>
            <?php } ?>
            
            <img id="img_loading" src="../img/loading.gif" width="40px" style="display:none">
          </div>




							<input type="hidden" name="cliente" id="cliente_input">
                            <input type="hidden" name="pdv_token" id="pdv_token" value="<?php echo htmlspecialchars($_SESSION['pdv_token_atual'], ENT_QUOTES, 'UTF-8') ?>">

							<input type="hidden" name="tipo_desconto" id="tipo_desconto" value="reais">

							<input type="hidden" name="subtotal_venda" id="subtotal_venda">

							<input type="hidden" name="valor_restante" id="valor_restante">



      </form>


        </div>
      </div>
    </div>
  </main>

 </div>





<!-- Modal Cliente -->
<div class="modal fade" id="modalCliente" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Adicionar Cliente</h4>
				<button id="btn-fechar-cliente" aria-label="Close" class="btn-close" data-bs-toggle="modal" data-bs-target="#modalForm" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<style>
/* Campos obrigatórios do cadastro de clientes no PDV */
#modalCliente #form-cliente #nome:invalid,
#modalCliente #form-cliente #telefone:invalid,
#modalCliente #form-cliente #cpf:invalid {
    border: 1px solid #ff4d5a !important;
}
#modalCliente #form-cliente #nome:invalid:focus,
#modalCliente #form-cliente #telefone:invalid:focus,
#modalCliente #form-cliente #cpf:invalid:focus {
    box-shadow: 0 0 0 .15rem rgba(255,77,90,.14) !important;
}
</style>
<form id="form-cliente">
			<div class="modal-body">
				

					<div class="row">
						<div class="col-md-6 mb-2 col-6 needs-validation was-validated">
							<label>Nome <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<input type="text" class="form-control" id="nome" name="nome" placeholder="Nome" required>
						</div>

						<div class="col-md-3 col-6">
							<label>Telefone <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<input type="text" class="form-control" id="telefone" name="telefone" placeholder="(00) 00000-0000" required maxlength="15" inputmode="tel">
						</div>

						<div class="col-md-3 mb-2">
							<label>Nascimento</label>
							<input type="date" class="form-control" id="data_nasc" name="data_nasc" placeholder="">
						</div>


					</div>


					<div class="row">

						<div class="col-md-3 mb-2 col-6">
							<label>CPF <span class="text-danger" style="font-size: 9px">(Obrigatório)</span></label>
							<input type="text" class="form-control" id="cpf" name="cpf" placeholder="000.000.000-00" required maxlength="14" inputmode="numeric">
						</div>

						<div class="col-md-6">
							<label>Email</label>
							<input type="email" class="form-control" id="email" name="email" placeholder="Email">
						</div>

						<div class="col-md-3 mb-2">
							<label>CEP</label>
							<input type="text" class="form-control" id="cep" name="cep" placeholder="CEP"
								onblur="pesquisacep(this.value);">
						</div>


					</div>
					<div class="row">



						<div class="col-md-7 mb-2">
							<label>Rua</label>
							<input type="text" class="form-control" id="endereco" name="endereco" placeholder="Rua">
						</div>

						<div class="col-md-2 mb-2">
							<label>Número</label>
							<input type="text" class="form-control" id="numero" name="numero" placeholder="Número">
						</div>

						<div class="col-md-3 mb-2">
							<label>Complemento</label>
							<input type="text" class="form-control" id="complemento" name="complemento" placeholder="AP 100">
						</div>


					</div>



					<div class="row">

						<div class="col-md-4 mb-2">
							<label>Bairro</label>
							<input type="text" class="form-control" id="bairro" name="bairro" placeholder="Bairro">
						</div>

						<div class="col-md-5 mb-2">
							<label>Cidade</label>
							<input type="text" class="form-control" id="cidade" name="cidade" placeholder="Cidade">
						</div>

						<div class="col-md-3 mb-2">
							<label>Estado</label>
							<select class="form-select" id="estado" name="estado">
								<option value="">Selecionar</option>
								<option value="AC">Acre</option>
								<option value="AL">Alagoas</option>
								<option value="AP">Amapá</option>
								<option value="AM">Amazonas</option>
								<option value="BA">Bahia</option>
								<option value="CE">Ceará</option>
								<option value="DF">Distrito Federal</option>
								<option value="ES">Espírito Santo</option>
								<option value="GO">Goiás</option>
								<option value="MA">Maranhão</option>
								<option value="MT">Mato Grosso</option>
								<option value="MS">Mato Grosso do Sul</option>
								<option value="MG">Minas Gerais</option>
								<option value="PA">Pará</option>
								<option value="PB">Paraíba</option>
								<option value="PR">Paraná</option>
								<option value="PE">Pernambuco</option>
								<option value="PI">Piauí</option>
								<option value="RJ">Rio de Janeiro</option>
								<option value="RN">Rio Grande do Norte</option>
								<option value="RS">Rio Grande do Sul</option>
								<option value="RO">Rondônia</option>
								<option value="RR">Roraima</option>
								<option value="SC">Santa Catarina</option>
								<option value="SP">São Paulo</option>
								<option value="SE">Sergipe</option>
								<option value="TO">Tocantins</option>
								<option value="EX">Estrangeiro</option>
							</select>
						</div>


					</div>


					<input type="hidden" class="form-control" id="id" name="id">					

				<br>
				<small><div id="mensagem_cliente" align="center"></div></small>
			</div>
			<div class="modal-footer">       
				<button type="submit" id="btn_salvar_cliente" class="btn btn-primary">Salvar</button>
			</div>
			</form>
		</div>
	</div>
</div>








<style>
/* Contraste exclusivo da janela de adicionais do PDV, inclusive no tema escuro. */
#modalPdvExtras .modal-content { background:#fff8ee !important; color:#432b22 !important; border:1px solid #ead9c7 !important; }
#modalPdvExtras .modal-header { background:#512c24 !important; color:#fff8ee !important; border-bottom:1px solid #b87542 !important; }
#modalPdvExtras .modal-header .modal-title,
#modalPdvExtras .modal-header #pdvExtrasNome { color:#fff8ee !important; }
#modalPdvExtras .modal-body { background:#fff8ee !important; color:#432b22 !important; }
#modalPdvExtras .modal-body .text-muted { color:#765d50 !important; }
#modalPdvExtras #pdvExtrasItens > div { color:#432b22 !important; border-color:#ead9c7 !important; }
#modalPdvExtras #pdvExtrasItens > div > div { color:#432b22 !important; font-weight:600; line-height:1.45; }
#modalPdvExtras .pdv-extra-qtd { background:#fff !important; color:#432b22 !important; border:1px solid #bba18f !important; }
#modalPdvExtras .pdv-extra-qtd:focus { border-color:#b87542 !important; box-shadow:0 0 0 .18rem rgba(184,117,66,.18) !important; }
#modalPdvExtras .modal-footer { background:#fff8ee !important; border-top:1px solid #ead9c7 !important; }
#modalPdvExtras #pdvExtrasSalvar { background:#512c24 !important; border-color:#512c24 !important; color:#fff !important; }
#modalPdvExtras #pdvExtrasSalvar:hover { background:#351b17 !important; }
#modalPdvExtras #pdvExtrasSem { color:#512c24 !important; border-color:#b87542 !important; }
#modalPdvExtras #pdvExtrasSem:hover { background:#ead9c7 !important; }
</style>
<!-- Personalização de tapiocas no PDV -->
<div class="modal fade" id="modalPdvExtras" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header bg-primary text-white"><h5 class="modal-title">Personalizar: <span id="pdvExtrasNome"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button></div>
  <div class="modal-body"><p class="small text-muted">Selecione os adicionais e as proteínas extras. Opcionais não têm custo.</p><div id="pdvExtrasItens"></div><div id="pdvExtrasErro" class="alert alert-danger mt-3" role="alert" style="display:none"></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" id="pdvExtrasSem">Sem adicionais</button><button type="button" class="btn btn-primary" id="pdvExtrasSalvar" onclick="return window.pdvSalvarExtrasClique ? window.pdvSalvarExtrasClique(event, this) : (alert('Não foi possível inicializar os adicionais. Atualize a página.'), false)">Adicionar à comanda</button></div>
 </div></div>
</div>

<!-- Modal Quantidade -->
<div class="modal fade" id="modalQuantidade" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Quantidade: <span id="nome_do_prod"></span></h4>
				<button id="btn-fechar-quant" aria-label="Close" class="btn-close" data-bs-toggle="modal" data-bs-target="#modalForm" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			
			<div class="modal-body">
				
				<div class="row">
						<div class="col-md-8 mb-2">							
								<label>Quantidade em <span id="uni_do_prod"></span></label>
								<input type="text" class="form-control" id="quantidade_prod" placeholder="0.5" onkeyup="mascara_decimal('quantidade_prod')">							
						</div>

						<div class="col-md-4" style="margin-top: 22px">							
								<a onclick="addVenda('', '', '', '')" href="#"  class="btn btn-primary">Adicionar</a>					
						</div>

						<input type="hidden" id="id_do_p">

						
					</div>

			
			</div>		
			
		</div>
	</div>
</div>






<!-- Modal Grade -->
<div class="modal fade" id="modalGrade" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_do_produto_grade"></span></h4>
				<button id="btn-fechar-grade" aria-label="Close" class="btn-close" data-bs-toggle="modal" data-bs-target="#modalForm" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			
			<div class="modal-body">
				
			<div id="listar_grades">
				
			</div>
			
			</div>		
			
		</div>
	</div>
</div>





<!-- Modal Sabores -->
<div class="modal fade" id="modalSabores" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel"><span id="nome_do_produto_sabores"></span></h4>
				<button id="btn-fechar-sabores" aria-label="Close" class="btn-close" data-bs-toggle="modal" data-bs-target="#modalForm" type="button"><span class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			
			<div class="modal-body">
				
			<div id="listar_sabores">
				
			</div>
			
			</div>		
			
		</div>
	</div>
</div>





<!-- Modal Ver Grades -->
<div class="modal fade" id="modalVerGrade" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Opções do Item</h4>
				<button id="btn-fechar-ver_grades" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			
			<div class="modal-body">
				
			<div id="listar_itens_grades">
				
			</div>
			
			</div>		
			
		</div>
	</div>
</div>




		<script type="text/javascript">var pag = "<?=$pag?>"</script>
		<script src="js/ajax.js"></script>

		<script type="text/javascript">
			$(document).ready(function() {

				setTimeout(function() {
			        $('#txt_buscar').focus();
			    }, 100);

				if ($(window).width() > 768) {
				    $('#btn_ocultar_menu').click();
				}

				$('#div_pgto2').hide();
			listarVendas()		

				$('.sel2').select2({
					dropdownParent: $('#modalForm')
				});

				$(document).on('select2:open', () => {
					document.querySelector('.select2-search__field').focus();
				});
				listarClientes();
			});
		</script>

		<script type="text/javascript">	
			

			let envioEmAndamento = false;

function prepararNovaVendaPdv() {
    // Invalidar respostas AJAX antigas antes de limpar a interface.
    // Uma resposta iniciada durante a venda nao pode restaurar itens/valores antigos.
    if (typeof pdvListaVersao !== 'undefined') pdvListaVersao++;
    if (typeof pdvListaRequisicao !== 'undefined' && pdvListaRequisicao && pdvListaRequisicao.readyState !== 4) {
        pdvListaRequisicao.abort();
    }
    // Executado em TODA venda concluida, impressa ou nao.
    // A busca da venda anterior nao deve filtrar os produtos da proxima.
    $('#txt_buscar').val('');
    $('#desconto, #frete').val('');
    $('#troco').val('0');
    $('#tipo_desconto').val('reais');
    $('#cliente').val('0').trigger('change');
    $('#cliente_input').val('0');
    $('#data2').val('<?=$data_atual?>');
    $('#saida, #entrega, #forma_pgto2').val('');
    $('#pdv_dividir_pagamento').prop('checked', false);
    $('#valor_pago').data('pdv-dinheiro', false).prop('readonly', true).val('');
    $('#troco_resultado').val('R$ 0,00');
    $('#valor_restante').val('0');
    $('#total_restante').text('0.00');
    $('#div_pgto2').hide();
    // O subtotal da venda anterior permanece no campo oculto ate o retorno do AJAX.
    // Zerar antes de atualizar a interface impede que "Valor Pago" volte ao total antigo.
    $('#subtotal_venda').val('0');
    $('#listar_vendas').html('<div class="pdv-comanda-vazia" role="status"><strong>Preparando nova venda...</strong><span>Atualizando a comanda.</span></div>');
    $('#btn_venda, #btn_limpar').hide();
    atualizarPagamentoPdv();
}
function focarNovaVendaPdv() {
    var busca = $('#txt_buscar');
    if (busca.length) busca.trigger('focus');
}
// Atalho explicito para devolver o foco ao leitor de codigo de barras,
// sem capturar teclas digitadas em campos de pagamento ou modais.
$(document).off('keydown.pdvBusca').on('keydown.pdvBusca', function(event) {
    if (!event.altKey || event.ctrlKey || event.metaKey || event.repeat) return;
    if (String(event.key || '').toLowerCase() !== 'b') return;
    if ($('.modal.show:visible, .swal2-container:visible').length) return;
    event.preventDefault();
    var busca = $('#txt_buscar');
    if (busca.length) {
        busca.trigger('focus');
        busca.trigger('select');
    }
});
function confirmarVendaConcluidaPdv(idVenda, impressaoAutomatica) {
    var id = String(idVenda || '').trim();
    var comprovante = /^\d+$/.test(id) ? 'rel/comprovante_balcao.php?id=' + encodeURIComponent(id) : '';
    if (typeof Swal === 'undefined' || typeof Swal.fire !== 'function') {
        if (!impressaoAutomatica) alertSucesso('Venda efetuada com sucesso!');
        return;
    }
    Swal.fire({
        icon: 'success',
        title: 'Venda finalizada!',
        text: 'Venda ' + (comprovante ? '#' + id + ' ' : '') + 'registrada com sucesso. Você pode imprimir o comprovante ou iniciar outra venda.',
        showCancelButton: !!comprovante,
        confirmButtonText: 'Nova venda',
        cancelButtonText: 'Imprimir comprovante',
        confirmButtonColor: '#512c24',
        cancelButtonColor: '#80503d',
        reverseButtons: true,
        allowOutsideClick: false,
        customClass: {popup: 'pdv-aviso-fechamento-popup'}
    }).then(function(resultado) {
        if (resultado.dismiss === Swal.DismissReason.cancel && comprovante) {
            // O modal ja foi fechado pelo SweetAlert. Nao reabri-lo apos imprimir.
            window.open(comprovante, '_blank');
            // Revalidar a comanda ao solicitar a impressao. Nunca apagar
            // produtos pendentes de outra venda apenas por imprimir.
            listarVendas();
            focarNovaVendaPdv();
        } else if (resultado.isConfirmed) {
            listarVendas();
            focarNovaVendaPdv();
        }
    });
}
function avisoFechamentoPdv(mensagem, seletor) {
    if (typeof Swal !== 'undefined' && typeof Swal.fire === 'function') {
        Swal.fire({
            icon: 'warning',
            title: 'Confira o fechamento',
            text: mensagem,
            confirmButtonText: 'Entendi',
            confirmButtonColor: '#512c24',
            customClass: {popup: 'pdv-aviso-fechamento-popup'}
        }).then(function() {
            if (seletor && $(seletor).length) $(seletor).trigger('focus');
        });
    } else {
        alert(mensagem);
        if (seletor && $(seletor).length) $(seletor).trigger('focus');
    }
}
$("#form_venda").submit(function (event) {
	event.preventDefault();

    var totalPdv = Number($('#subtotal_venda').val())||0;
    var pagoPdv = Number(String($('#valor_pago').val()).replace(',','.'))||0;
    var divididoPdv = $('#pdv_dividir_pagamento').is(':checked');
    var dinheiroPdv = ['dinheiro','espécie','especie'].includes(String($('#saida').val()||'').trim().toLowerCase());
    if(totalPdv<=0){avisoFechamentoPdv('Adicione produtos antes de finalizar.', '#txt_buscar');return;}
    if(!$('#saida').val()){avisoFechamentoPdv('Selecione a forma de pagamento.', '#saida');return;}
    if(divididoPdv){
      if(pagoPdv<=0 || pagoPdv>=totalPdv){avisoFechamentoPdv('Informe uma primeira parte maior que zero e menor que o total.', '#valor_pago');return;}
      if(!$('#forma_pgto2').val()){avisoFechamentoPdv('Selecione a segunda forma de pagamento.', '#forma_pgto2');return;}
    }else if(dinheiroPdv && pagoPdv+0.001<totalPdv){
      avisoFechamentoPdv('Valor recebido insuficiente. Para pagar com duas formas, marque Dividir pagamento.', '#valor_pago');return;
    }
    if (envioEmAndamento) return; // impede múltiplos envios

	envioEmAndamento = true;

	// Força o blur nos inputs de quantidade
	$("[id^='input_quant_']").each(function () {
		$(this).trigger('blur');
	});

	// Aguarda 200ms e executa o restante do envio
	setTimeout(() => {
		$("#btn_venda").hide();
		$("#btn_limpar").hide();
		$("#img_loading").show();

		var data = $("#data2").val();
        // A selecao visivel e a fonte de verdade: Consumidor Final sempre usa ID 0.
        var modoCliente = $('#cliente').val();
        if (modoCliente === '0') $('#cliente_input').val('0');
        var cliente = String($("#cliente_input").val() || '').trim();
		if (modoCliente === 'cpf' && (!/^\\d+$/.test(cliente) || Number(cliente) <= 0)) {
			avisoFechamentoPdv('Busque e identifique o cliente pelo CPF antes de finalizar, ou escolha Consumidor Final.', '#cliente');
			$('#img_loading').hide(); $('#btn_venda').show(); $('#btn_limpar').show(); envioEmAndamento = false;
			return;
		}
		var data_atual = "<?=$data_atual?>";

		if (data > data_atual && cliente == "") {
			avisoFechamentoPdv('Você precisa selecionar um cliente para essa venda!', '#cliente');
			$("#img_loading").hide();
			$("#btn_venda").show();
			envioEmAndamento = false;
			return;
		}

		// Mesmo token durante tentativas da mesma venda; o servidor evita duplicacao.
        var formData = new FormData($("#form_venda")[0]);

		$.ajax({
			url: 'paginas/' + pag + "/salvar.php",
			type: 'POST',
			data: formData,
			success: function (mensagem, textStatus, xhr) {				
				var msg = mensagem.split("-");

				$('#mensagem').text('');
				$('#mensagem').removeClass();

				if (msg[0].trim() == "Salvo com Sucesso") {
                    // Usar o mesmo token emitido pelo servidor, nunca criar
                    // outro apenas no navegador apos uma venda concluida.
                    var proximoToken = xhr.getResponseHeader('X-PDV-Novo-Token');
                    if (/^[a-f0-9]{32}$/.test(String(proximoToken || ''))) {
                        $('#pdv_token').val(proximoToken);
                    } else {
                        // Compatibilidade com respostas antigas: evitar reutilizar
                        // silenciosamente um token ja consumido.
                        $('#pdv_token').val('');
                    }
					$("#img_loading").hide();

                    prepararNovaVendaPdv();
                    // A consulta apos a confirmacao traz a comanda atual do servidor.
                    listar();
                    listarVendas();

					var imp_auto = "<?=$impressao_automatica?>";

                    // Neste fluxo a impressao e uma escolha explicita da operadora.
                    // Nao abrir o comprovante antes do clique em "Imprimir comprovante".
                    $('#div_pgto2').hide();
                    confirmarVendaConcluidaPdv(msg[1], false);
				} else {
					alertWarning(msg[0]);
					$("#btn_venda").show();
					$("#img_loading").hide();
					$("#btn_limpar").show();
				}

                // A lista de itens e a unica responsavel por exibir os botoes.
                // Nao reexibir Finalizar/Limpar apos a venda quando a comanda esta vazia.
                if (msg[0].trim() !== "Salvo com Sucesso") {
                    $("#btn_venda, #btn_limpar").show();
                }
				envioEmAndamento = false;
			},

            error: function(xhr, status) {
                var falhaConexao = xhr.status === 0 || status === 'timeout';
                var mensagem = String(xhr.responseText || '').replace(/<[^>]*>/g, ' ').trim();
                if (falhaConexao) {
                    // O servidor pode ter gravado a venda antes da conexao cair.
                    // Preservar carrinho e token: repetir com o mesmo token e seguro.
                    mensagem = 'Conexão interrompida. A venda pode ter sido registrada. Confira o Caixa ou Vendas antes de tentar novamente. Não atualize a página: o carrinho e a identificação desta tentativa foram preservados.';
                } else if (!mensagem) {
                    mensagem = 'Não foi possível confirmar a venda. Confira o Caixa ou Vendas antes de tentar novamente.';
                }
                // O servidor pode fornecer um novo token quando detecta
                // uma venda antiga ja confirmada e novos itens pendentes.
                // Nao reenviar automaticamente: exigir nova confirmacao humana.
                var tokenRecuperado = xhr.getResponseHeader('X-PDV-Novo-Token');
                if (xhr.status === 409 && /^[a-f0-9]{32}$/.test(String(tokenRecuperado || ''))) {
                    $('#pdv_token').val(tokenRecuperado);
                    listarVendas();
                }
                console.error('[PDV finalizar venda]', xhr.status, status, xhr.responseText);
                if (typeof alertWarning === 'function') alertWarning(mensagem);
                else alert(mensagem);
            },
            complete: function() {
                $('#img_loading').hide();
                $('#btn_venda').show();
                $('#btn_limpar').show();
                envioEmAndamento = false;
            },
			cache: false,
			contentType: false,
			processData: false,
		});
	}, 500); // Espera 200ms
});





            // Evita uma requisicao por tecla ao digitar e processa
            // imediatamente o Enter enviado pela maioria dos leitores.
            var pdvBuscaTemporizador = null;
            $(document).off('input.pdvBuscaCodigo', '#txt_buscar')
                .on('input.pdvBuscaCodigo', '#txt_buscar', function() {
                    clearTimeout(pdvBuscaTemporizador);
                    // Invalidar imediatamente resultados de codigos anteriores,
                    // sem esperar o debounce da digitacao.
                    ++pdvBuscaVersao;
                    if (pdvBuscaRequisicao && pdvBuscaRequisicao.readyState !== 4) {
                        pdvBuscaRequisicao.abort();
                    }
                    pdvLeituraEmAndamento = false;
                    pdvBuscaTemporizador = setTimeout(function() { buscar(); }, 180);
                });
            var pdvUltimaLeitura = {codigo:'', instante:0};
            var pdvLeituraEmAndamento = false;
            var pdvBuscaRequisicao = null;
            var pdvBuscaVersao = 0;
            $(document).off('keydown.pdvBuscaCodigo', '#txt_buscar')
                .on('keydown.pdvBuscaCodigo', '#txt_buscar', function(event) {
                    if (event.key !== 'Enter') return;
                    event.preventDefault();
                    clearTimeout(pdvBuscaTemporizador);
                    var codigoLido = String($('#txt_buscar').val() || '').trim();
                    if (!codigoLido) { buscar(); return; }
                    // Nao iniciar uma nova leitura enquanto o operador decide
                    // adicionais, quantidades ou confirma uma janela.
                    if ($('.modal.show:visible, .swal2-container:visible').length) return;
                    // Evita Enter repetido e dois eventos simultaneos do leitor.
                    // A mesma etiqueta pode ser lida novamente apos 800 ms.
                    var agoraLeitura = Date.now();
                    if (pdvLeituraEmAndamento ||
                        (pdvUltimaLeitura.codigo === codigoLido && agoraLeitura - pdvUltimaLeitura.instante < 800)) return;
                    pdvUltimaLeitura = {codigo:codigoLido, instante:agoraLeitura};
                    pdvLeituraEmAndamento = true;
                    // A inclusao automatica so ocorre com um unico codigo exato.
                    // A abertura normal de adicionais/grades continua obrigatoria.
                    var versaoLeitura = ++pdvBuscaVersao;
                    if (pdvBuscaRequisicao && pdvBuscaRequisicao.readyState !== 4) {
                        pdvBuscaRequisicao.abort();
                    }
                    pdvBuscaRequisicao = $.ajax({
                        url: 'paginas/' + pag + '/listar.php',
                        method: 'POST',
                        data: {p1:'', p2:codigoLido},
                        dataType: 'html'
                    }).done(function(html) {
                        if (versaoLeitura !== pdvBuscaVersao ||
                            String($('#txt_buscar').val() || '').trim() !== codigoLido) return;
                        $('#listar').html(html);
                        var correspondencias = $('#listar .product-card').filter(function() {
                            return String($(this).attr('data-codigo') || '').trim() === codigoLido;
                        });
                        if (correspondencias.length === 1 && !$('.modal.show:visible, .swal2-container:visible').length) {
                            // Reutiliza o clique original: nunca pula a escolha de adicionais.
                            correspondencias.eq(0).closest('a').trigger('click');
                            $('#txt_buscar').val('');
                        }
                    }).fail(function(xhr, status) {
                        if (status === 'abort' || versaoLeitura !== pdvBuscaVersao) return;
                        pdvUltimaLeitura = {codigo:'', instante:0};
                        if (typeof alertWarning === 'function') alertWarning('Não foi possível consultar o código. Tente novamente.');
                    }).always(function() {
                        if (versaoLeitura === pdvBuscaVersao) pdvLeituraEmAndamento = false;
                    });
                });
			function buscar(){
                var busca = String($('#txt_buscar').val() || '');
                var versao = ++pdvBuscaVersao;
                if (pdvBuscaRequisicao && pdvBuscaRequisicao.readyState !== 4) {
                    pdvBuscaRequisicao.abort();
                }
                pdvLeituraEmAndamento = false;
                pdvBuscaRequisicao = $.ajax({
                    url: 'paginas/' + pag + '/listar.php',
                    method: 'POST',
                    data: {p1:'', p2:busca},
                    dataType: 'html'
                }).done(function(html) {
                    if (versao !== pdvBuscaVersao || String($('#txt_buscar').val() || '') !== busca) return;
                    $('#listar').html(html);
                }).fail(function(xhr, status) {
                    if (status !== 'abort' && versao === pdvBuscaVersao &&
                        typeof alertWarning === 'function') alertWarning('Falha ao pesquisar produtos.');
                });
			}

			

            // Somente a consulta mais recente pode atualizar a comanda.
            // Evita que respostas antigas sobrescrevam quantidades e totais novos.
            var pdvListaRequisicao = null;
            var pdvListaVersao = 0;
            function listarVendas(){
                var desconto = $("#desconto").val();
                var frete = $("#frete").val();
                var troco = $("#troco").val();
                var tipo_desconto = $("#tipo_desconto").val();
                var versao = ++pdvListaVersao;
                if (pdvListaRequisicao && pdvListaRequisicao.readyState !== 4) {
                    pdvListaRequisicao.abort();
                }
                pdvListaRequisicao = $.ajax({
                    url: 'paginas/' + pag + "/listar_vendas.php",
                    method: 'POST',
                    data: {desconto, troco, tipo_desconto, frete},
                    dataType: 'html'
                }).done(function(result) {
                    if (versao !== pdvListaVersao) return;
                    $('#pdv-aviso-atualizacao').remove();
                    $("#listar_vendas").html(result);
                    if (typeof atualizarPagamentoPdv === 'function') atualizarPagamentoPdv();
                }).fail(function(xhr, status) {
                    if (status === 'abort' || versao !== pdvListaVersao) return;
                    // Falha ao atualizar nao significa que a venda falhou.
                    // Manter a comanda protegida ate confirmar os itens atuais no servidor.
                    $('#btn_venda, #btn_limpar').hide();
                    var aviso = 'Não foi possível confirmar os itens atuais da comanda. A venda anterior pode ter sido concluída normalmente. <button type="button" onclick="listarVendas()">Atualizar comanda</button>';
                    if ($('#pdv-aviso-atualizacao').length) $('#pdv-aviso-atualizacao').html(aviso).show();
                    else {
                        $('#listar_vendas').before('<div id="pdv-aviso-atualizacao" class="pdv-aviso-atualizacao" role="alert">' + aviso + '</div>');
                    }
                    if ($('#listar_vendas .pdv-comanda-vazia').length && $('#listar_vendas').text().indexOf('Preparando nova venda') !== -1) {
                        $('#listar_vendas').html('<div class="pdv-comanda-vazia" role="status"><strong>Aguardando atualização</strong><span>Use o botão Atualizar comanda para carregar os itens atuais.</span></div>');
                    }
                });
                FormaPg();
            }

            var pdvLimpandoVenda = false;
            function limparVenda() {
                if (pdvLimpandoVenda || typeof envioEmAndamento !== 'undefined' && envioEmAndamento) return;
                Swal.fire({
                    title: 'Limpar toda a comanda?',
                    html: '<div class="pdv-limpar-conteudo"><p>Todos os produtos e adicionais desta venda serão removidos.</p><strong>Esta ação não pode ser desfeita.</strong></div>',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: '<i class="fa fa-trash" aria-hidden="true"></i> Sim, limpar comanda',
                    cancelButtonText: 'Manter comanda',
                    confirmButtonColor: '#512c24',
                    cancelButtonColor: '#6b7280',
                    focusCancel: true,
                    reverseButtons: true,
                    customClass: {popup: 'pdv-limpar-popup'}
                }).then(function(resposta) {
                    if (!resposta.isConfirmed || pdvLimpandoVenda) return;
                    pdvLimpandoVenda = true;
                    $('#btn_limpar').prop('disabled', true);
                    $.ajax({
                        url: 'paginas/' + pag + '/limpar_venda.php',
                        method: 'POST',
                        dataType: 'html'
                    }).done(function(mensagem) {
                        if (String(mensagem).trim() !== 'Limpo com Sucesso') {
                            Swal.fire({title: 'Não foi possível limpar', text: String(mensagem), icon: 'error', confirmButtonColor: '#512c24'});
                            return;
                        }
                        $("#cliente").val('0').change();
                        $("#quantidade").val('1');
                        $("#desconto").val('');
                        $("#troco").val('0');
                        $("#troco_resultado").val('R$ 0,00');
                        $("#valor_pago").removeData('pdv-dinheiro');
                        $("#frete").val('');
                        $("#data").val('<?=$data_atual?>');
                        $("#cliente_input").val('0');
                        $('#div_pgto2').hide();
                        if (typeof limparCampos === 'function') limparCampos();
                        listarVendas();
                        Swal.fire({title: 'Comanda limpa', icon: 'success', timer: 1100, showConfirmButton: false, customClass: {popup: 'pdv-limpar-popup'}});
                    }).fail(function() {
                        Swal.fire({title: 'Falha ao limpar', text: 'Confira a comanda antes de tentar novamente. Nenhum campo foi redefinido automaticamente.', icon: 'error', confirmButtonColor: '#512c24'});
                        listarVendas();
                    }).always(function() {
                        pdvLimpandoVenda = false;
                        $('#btn_limpar').prop('disabled', false);
                    });
                });
            }

		</script>

		<script type="text/javascript">
	// Validação exclusiva do cadastro de clientes no PDV.
	(function () {
		const form = document.getElementById('form-cliente');
		const phone = form.querySelector('#telefone');
		const cpf = form.querySelector('#cpf');
		const digits = value => value.replace(/\D/g, '');
		function validCPF(value) {
			const n = digits(value);
			if (n.length !== 11 || /^(\d)\1{10}$/.test(n)) return false;
			for (let t = 9; t < 11; t++) {
				let sum = 0;
				for (let i = 0; i < t; i++) sum += Number(n[i]) * (t + 1 - i);
				if (Number(n[t]) !== ((sum * 10) % 11) % 10) return false;
			}
			return true;
		}
		phone.addEventListener('input', function () {
			const n = digits(this.value).slice(0, 11);
			const split = n.length > 10 ? 7 : 6;
			this.value = n.length > split + 2 ? '(' + n.slice(0,2) + ') ' + n.slice(2,split+2) + '-' + n.slice(split+2)
				: n.length > 2 ? '(' + n.slice(0,2) + ') ' + n.slice(2) : n;
			this.setCustomValidity('');
		});
		cpf.addEventListener('input', function () {
			const n = digits(this.value).slice(0,11);
			this.value = n.slice(0,3) + (n.length > 3 ? '.' + n.slice(3,6) : '') + (n.length > 6 ? '.' + n.slice(6,9) : '') + (n.length > 9 ? '-' + n.slice(9) : '');
			this.setCustomValidity('');
		});
		form.addEventListener('submit', function (event) {
			const n = digits(phone.value);
			phone.setCustomValidity(n.length === 10 || n.length === 11 ? '' : 'Informe telefone com DDD válido.');
			cpf.setCustomValidity(validCPF(cpf.value) ? '' : 'Informe um CPF válido.');
			if (!form.checkValidity()) {
				event.preventDefault();
				event.stopImmediatePropagation();
				form.reportValidity();
			}
		}, true);
	})();
	$("#form-cliente").submit(function () { 

    $('#mensagem_cliente').text('Salvando!!');
    $('#btn_salvar_cliente').hide();

    event.preventDefault();
    var formData = new FormData(this);
    var nova_pag = 'clientes';

    $.ajax({
        url: 'paginas/' + nova_pag + "/salvar.php",
        type: 'POST',
        data: formData,

        success: function (mensagem) {
            $('#mensagem_cliente').text('');
            $('#mensagem_cliente').removeClass()
            if (mensagem.trim() == "Salvo com Sucesso") {

                $('#btn-fechar-cliente').click();
                listar();
                listarClientes(); 


            } else {

                $('#mensagem_cliente').addClass('text-danger')
                $('#mensagem_cliente').text(mensagem)
            }

             $('#btn_salvar_cliente').show();

        },

        cache: false,
        contentType: false,
        processData: false,

    });

});


	function listarClientes(valor){
	$.ajax({
        url: 'paginas/' + pag + "/listar_clientes.php",
        method: 'POST',
        data: {valor},
        dataType: "html",

        success:function(result){
            $("#listar_clientes").html(result);           
        }
    });
}


function tipoDesc(p){
	$('#desc_reais').removeClass()
	$('#desc_p').removeClass()

	if(p == '%'){
		$('#desconto').attr('placeholder', '%');
		$('#desc_reais').addClass('desconto_link_inativo')
		$('#desc_p').addClass('desconto_link_ativo')
	}else{
		$('#desconto').attr('placeholder', 'R$');
		$('#desc_reais').addClass('desconto_link_ativo')
		$('#desc_p').addClass('desconto_link_inativo')
	}

	 $("#tipo_desconto").val(p);
	 listarVendas();  
}



// Atalhos de caixa: Alt+1 (exato), Alt+2 (20), Alt+3 (50), Alt+4 (100), Alt+L (limpar).
// Alt evita conflito com o leitor de codigo de barras e com a digitacao normal.
$(document).off('keydown.pdvValoresRapidos').on('keydown.pdvValoresRapidos', function(event) {
    if (!event.altKey || event.ctrlKey || event.metaKey || event.repeat) return;
    if ($('.modal.show:visible, .swal2-container:visible').length) return;
    var atalhos = {'1':'exato', '2':20, '3':50, '4':100};
    var tecla = String(event.key || '').toLowerCase();
    if (!Object.prototype.hasOwnProperty.call(atalhos, tecla) && tecla !== 'l') return;
    var forma = String($('#saida').val() || '').trim().toLowerCase();
    if (!['dinheiro', 'espécie', 'especie'].includes(forma) || $('#pdv_dividir_pagamento').is(':checked')) return;
    if (!$('#pdv-valores-rapidos').is(':visible')) return;
    event.preventDefault();
    if (tecla === 'l') limparValorRecebidoPdv();
    else definirValorRapidoPdv(atalhos[tecla]);
});
function definirValorRapidoPdv(valor) {
    var forma = String($('#saida').val() || '').trim().toLowerCase();
    var dinheiro = ['dinheiro', 'espécie', 'especie'].includes(forma);
    if (!dinheiro || $('#pdv_dividir_pagamento').is(':checked')) return;
    var total = Number($('#subtotal_venda').val()) || 0;
    if (total <= 0) return;
    var recebido = valor === 'exato' ? total : Number(valor);
    if (!Number.isFinite(recebido) || recebido <= 0) return;
    $('#valor_pago').data('pdv-dinheiro', true).val(recebido.toFixed(2)).trigger('input');
}
function limparValorRecebidoPdv() {
    var forma = String($('#saida').val() || '').trim().toLowerCase();
    if (!['dinheiro', 'espécie', 'especie'].includes(forma) || $('#pdv_dividir_pagamento').is(':checked')) return;
    $('#valor_pago').data('pdv-dinheiro', true).val('').trigger('input').trigger('focus');
}
function destacarAtalhoPdv() {
    var forma = String($('#saida').val() || '').trim().toLowerCase();
    var ativo = ['dinheiro', 'espécie', 'especie'].includes(forma) && !$('#pdv_dividir_pagamento').is(':checked');
    var valor = Number(String($('#valor_pago').val() || '').replace(',', '.'));
    var texto = String($('#valor_pago').val() || '').trim();
    var total = Number($('#subtotal_venda').val()) || 0;
    $('#pdv-valores-rapidos button').each(function() {
        var botao = $(this);
        var tipo = botao.attr('data-valor-pdv');
        var esperado = tipo === 'exato' ? total : Number(tipo);
        var selecionado = ativo && texto !== '' && tipo && Number.isFinite(valor) && Math.abs(valor - esperado) < 0.005;
        botao.toggleClass('pdv-valor-selecionado', !!selecionado).attr('aria-pressed', selecionado ? 'true' : 'false');
    });
}
function atualizarStatusFechamentoPdv() {
    var painel = $('#pdv-status-fechamento');
    if (!painel.length) return;
    var total = Number($('#subtotal_venda').val()) || 0;
    var forma = String($('#saida').val() || '').trim();
    var dinheiro = ['dinheiro', 'espécie', 'especie'].includes(forma.toLowerCase());
    var dividido = $('#pdv_dividir_pagamento').is(':checked');
    var pago = Number(String($('#valor_pago').val() || '').replace(',', '.')) || 0;
    var texto = '';
    var classe = 'pdv-status-atencao';
    if (total <= 0) texto = 'Adicione produtos à comanda para finalizar.';
    else if (!forma) texto = 'Selecione a forma de pagamento para finalizar.';
    else if (dividido && (pago <= 0 || pago >= total || !$('#forma_pgto2').val())) texto = 'Confira o valor da primeira parte e a segunda forma de pagamento.';
    else if (dinheiro && !dividido && pago + 0.001 < total) texto = 'Pagamento em dinheiro: falta receber o valor total.';
    else { texto = 'Pagamento pronto para finalizar a venda.'; classe = 'pdv-status-pronto'; }
    painel.removeClass('pdv-status-atencao pdv-status-pronto').addClass(classe);
    $('#pdv-status-texto').text(texto);
    $('#pdv-status-icone').attr('class', classe === 'pdv-status-pronto' ? 'fas fa-check-circle' : 'fas fa-info-circle');
}
$(document).off('change.pdvStatus', '#forma_pgto2, #pdv_dividir_pagamento').on('change.pdvStatus', '#forma_pgto2, #pdv_dividir_pagamento', atualizarStatusFechamentoPdv);
function atualizarPagamentoPdv(){
    var forma = ($('#saida').val() || '').trim().toLowerCase();
    var dinheiro = forma === 'dinheiro' || forma === 'espécie' || forma === 'especie';
    var total = parseFloat($('#subtotal_venda').val()) || 0;
    var campo = $('#valor_pago');
    var pago = parseFloat(String(campo.val()).replace(',', '.')) || 0;
    var dividido = $('#pdv_dividir_pagamento').is(':checked');
    $('#pdv-valores-rapidos').toggle(dinheiro && !dividido && total > 0);
    if (dinheiro || dividido) {
        campo.prop('readonly', false).attr('placeholder', dividido ? 'Valor da primeira parte' : 'Valor recebido em dinheiro');
        // Não sobrescrever o dinheiro digitado quando o carrinho for atualizado.
        if (!campo.data('pdv-dinheiro')) {
            campo.val('');
            pago = 0;
            campo.data('pdv-dinheiro', true);
        }
        $('#troco').val(dinheiro && !dividido && pago > 0 ? pago.toFixed(2) : '0');
        $('#troco_resultado').val('R$ ' + (dinheiro && !dividido ? Math.max(0, pago - total) : 0).toFixed(2).replace('.', ','));
    } else {
        // Sem forma de pagamento selecionada, nao exibir o total antigo como valor pago.
        // Para cartao/Pix selecionado, preencher com o total da comanda atual.
        campo.data('pdv-dinheiro', false).prop('readonly', true).val(forma && total > 0 ? total.toFixed(2) : '');
        $('#troco').val('0');
        $('#troco_resultado').val('R$ 0,00');
    }
    // Atualizar tambem o resumo da comanda, sem depender de nova consulta AJAX.
    var trocoCalculado = dinheiro && !dividido ? Math.max(0, pago - total) : 0;
    var mostrarTroco = dinheiro && !dividido && pago > 0;
    var formatarMoedaPdv = function(valor) {
        return 'R$ ' + Number(valor || 0).toLocaleString('pt-BR', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    };
    $('#pdv-resumo-recebido-valor').text(formatarMoedaPdv(pago));
    $('#pdv-resumo-recebido').toggle(mostrarTroco);
    $('#pdv-resumo-troco-valor').text(formatarMoedaPdv(trocoCalculado));
    $('#pdv-resumo-troco').toggle(mostrarTroco && pago + 0.001 >= total);
    // Aviso visual, sem alterar a validacao de pagamento ja existente.
    var valorFaltante = Math.max(0, total - pago);
    var mostrarFaltante = dinheiro && !dividido && pago > 0 && valorFaltante > 0.001;
    $('#pdv-resumo-faltante-valor').text(formatarMoedaPdv(valorFaltante));
    $('#pdv-resumo-faltante').toggle(mostrarFaltante);
    destacarAtalhoPdv();
    atualizarStatusFechamentoPdv();
    // A tela de troco so faz sentido para dinheiro.
    $('#troco_resultado').prop('readonly', true);
    $('#troco_resultado').closest('div').toggle(dinheiro && !dividido);
    FormaPg();
}
// Captura mudancas por teclado, mouse ou componentes que atualizam o select.
// A delegacao permanece ativa mesmo quando a interface e redesenhada.
$(document).off('change.pdvPagamento', '#saida').on('change.pdvPagamento', '#saida', function(){
    atualizarPagamentoPdv();
});
function FormaPg(){
	var valor_pago = $('#valor_pago').val();
	var subtotal_venda = $('#subtotal_venda').val();

    var dividido = $('#pdv_dividir_pagamento').is(':checked');
    $('#div_pgto2').toggle(dividido);

	if(valor_pago == ""){
		valor_pago = 0;
	}

	if(subtotal_venda == ""){
		subtotal_venda = 0;
	}

	var total_restante = dividido ? Math.max(0, (parseFloat(subtotal_venda)||0) - (parseFloat(valor_pago)||0)) : 0;
	$('#total_restante').text(total_restante.toFixed(2));
	$('#valor_restante').val(total_restante);
}
		</script>






<script>
    
    function limpa_formulário_cep() {
            //Limpa valores do formulário de cep.
            document.getElementById('endereco').value=("");
            document.getElementById('bairro').value=("");
            document.getElementById('cidade').value=("");
            document.getElementById('estado').value=("");
            //document.getElementById('ibge').value=("");
    }

    function meu_callback(conteudo) {
        if (!("erro" in conteudo)) {
            //Atualiza os campos com os valores.
            document.getElementById('endereco').value=(conteudo.logradouro);
            document.getElementById('bairro').value=(conteudo.bairro);
            document.getElementById('cidade').value=(conteudo.localidade);
            document.getElementById('estado').value=(conteudo.uf);
            //document.getElementById('ibge').value=(conteudo.ibge);
        } //end if.
        else {
            //CEP não Encontrado.
            limpa_formulário_cep();
            alertWarning("CEP não encontrado.");
        }
    }
        
    function pesquisacep(valor) {

        //Nova variável "cep" somente com dígitos.
        var cep = valor.replace(/\D/g, '');

        //Verifica se campo cep possui valor informado.
        if (cep != "") {

            //Expressão regular para validar o CEP.
            var validacep = /^[0-9]{8}$/;

            //Valida o formato do CEP.
            if(validacep.test(cep)) {

                //Preenche os campos com "..." enquanto consulta webservice.
                document.getElementById('endereco').value="...";
                document.getElementById('bairro').value="...";
                document.getElementById('cidade').value="...";
                document.getElementById('estado').value="...";
                //document.getElementById('ibge').value="...";

                //Cria um elemento javascript.
                var script = document.createElement('script');

                //Sincroniza com o callback.
                script.src = 'https://viacep.com.br/ws/'+ cep + '/json/?callback=meu_callback';

                //Insere script no documento e carrega o conteúdo.
                document.body.appendChild(script);

            } //end if.
            else {
                //cep é inválido.
                limpa_formulário_cep();
                alertWarning("Formato de CEP inválido.");
            }
        } //end if.
        else {
            //cep sem valor, limpa formulário.
            limpa_formulário_cep();
        }
    };

    </script>





<!-- Tailwind CSS -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            primary: {
              DEFAULT: '#0F4C81',
              dark: '#0A3A62',
              light: '#1A6DB3'
            },
            secondary: {
              DEFAULT: '#1E293B',
              dark: '#0F172A',
              light: '#334155'
            },
            accent: {
              DEFAULT: '#38BDF8',
              dark: '#0284C7',
              light: '#7DD3FC'
            },
            success: {
              DEFAULT: '#10B981',
              dark: '#059669',
              light: '#34D399'
            },
            warning: {
              DEFAULT: '#F59E0B',
              dark: '#D97706',
              light: '#FBBF24'
            },
            danger: {
              DEFAULT: '#EF4444',
              dark: '#DC2626',
              light: '#F87171'
            },
            neutral: {
              50: '#F8FAFC',
              100: '#F1F5F9',
              200: '#E2E8F0',
              300: '#CBD5E1',
              400: '#94A3B8',
              500: '#64748B',
              600: '#475569',
              700: '#334155',
              800: '#1E293B',
              900: '#0F172A',
            }
          },
          fontFamily: {
            sans: ['Inter', 'sans-serif'],
          },
          boxShadow: {
            'card': '0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06)',
            'card-hover': '0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05)',
          }
        }
      }
    }
  </script>


<script>
(function(){
 var produtoAtual=null, modal=null, carrinhoEdicao=null, regrasExtras={};
 var rotulosExtras={adicional:'Adicionais',opcional:'Opcionais',proteina:'Proteínas'};
 function totaisExtras(){
   var totais={adicional:0,opcional:0,proteina:0};
   $('#pdvExtrasItens .pdv-extra-qtd').each(function(){var tipo=this.dataset.tipo;if(tipo in totais)totais[tipo]+=Math.max(0,Number(this.value)||0);});
   return totais;
 }
 function atualizarLimites(){
   var totais=totaisExtras(), resumo=$('#pdvExtrasLimites').empty();
   Object.keys(regrasExtras).forEach(function(tipo){
     var regra=regrasExtras[tipo],total=totais[tipo]||0;
     $('<div class="small text-muted"></div>').text((rotulosExtras[tipo]||tipo)+': '+total+' selecionados · mínimo '+regra.min+(regra.max===null?' · sem limite de grupo':' · máximo '+regra.max)).appendTo(resumo);
   });
   $('#pdvExtrasItens .pdv-extra-qtd').each(function(){
     var regra=regrasExtras[this.dataset.tipo], base=this.dataset.tipo==='opcional'?1:20;
     var max=regra&&regra.max!==null?Math.min(base,Math.max(0,regra.max-(totais[this.dataset.tipo]||0)+(Number(this.value)||0))):base;
     this.max=String(max);
   });
   $('#pdvExtrasSem').prop('disabled',Object.keys(regrasExtras).some(function(t){return regrasExtras[t].min>0;}));
 }
 function prepararLimites(r){
   regrasExtras=r.regras||{};
   $('#pdvExtrasLimites').remove();
   $('<div id="pdvExtrasLimites" class="mb-2"></div>').insertBefore('#pdvExtrasItens');
 }
 $(document).on('input change','#pdvExtrasItens .pdv-extra-qtd',atualizarLimites);
 window.editarAdicionaisPdv=function(id){
   carrinhoEdicao=null;
   if(typeof $!=='function' || typeof $.ajax!=='function'){
     alert('Não foi possível inicializar a edição de adicionais. Recarregue o PDV.');
     return false;
   }
   $.ajax({url:'paginas/'+pag+'/editar_personalizacao.php',type:'POST',dataType:'json',data:{carrinho:id,modo:'consultar'},
     success:function(r){
       if(r.erro){alert(r.erro);return;}
       carrinhoEdicao=id;
       $('#pdvExtrasErro').hide().text('');
       $('#pdvExtrasNome').text(r.nome);
       prepararLimites(r);
       var area=$('#pdvExtrasItens').empty();
       (r.itens||[]).forEach(function(item){
         var linha=$('<div class="d-flex align-items-center justify-content-between border-bottom py-2 gap-2"></div>');
         var texto=$('<div></div>').text(item.nome+' ('+item.tipo+') — R$ '+Number(item.valor).toFixed(2).replace('.',','));
         var campo=$('<input type="number" class="form-control pdv-extra-qtd" style="width:85px" min="0" max="20" step="1">').attr('data-id',item.id).attr('data-tipo',item.tipo);
         if(item.tipo==='opcional')campo.attr('max','1');
         campo.val((r.selecionados||{})[item.id]||0);
         linha.append(texto,campo);area.append(linha);
       });
       atualizarLimites();
       $('#pdvExtrasSem').hide();
       $('#pdvExtrasSalvar').text('Salvar alterações');
       bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPdvExtras')).show();
     },error:function(xhr){
       var mensagem=(xhr.responseJSON&&xhr.responseJSON.erro)||'Não foi possível carregar os adicionais deste item.';
       alert(mensagem+' (HTTP '+xhr.status+')');
       console.error('[PDV editar adicionais]',xhr.status,xhr.responseText);
     }
   });
   return false;
 };
 $('#modalPdvExtras').on('hidden.bs.modal',function(){
   carrinhoEdicao=null;$('#pdvExtrasSem').show();$('#pdvExtrasSalvar').text('Adicionar à comanda');
 });
 function aviso(m){ if(typeof alertWarning==='function') alertWarning(m); else alert(m); }
 function abrirNormal(){
   if(!produtoAtual) return;
   if(Object.values(regrasExtras).some(function(v){return v.min>0;})){erroExtras('Selecione os adicionais obrigatórios.');return;}
   var p=produtoAtual;
   bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPdvExtras')).hide();
   window.pdvExtrasIgnorar=true;
   try { addVenda(p.id,p.estoque,p.nome,p.unidade,p.grade); } finally {window.pdvExtrasIgnorar=false;}
 }
 window.abrirPdvExtras=function(id,nome,estoque,unidade,grade){
   carrinhoEdicao=null;
   $('#pdvExtrasSem').show();$('#pdvExtrasSalvar').text('Adicionar à comanda');
   produtoAtual={id:id,nome:nome,estoque:estoque,unidade:unidade,grade:grade};
   $.ajax({url:'paginas/'+pag+'/listar_personalizacoes.php',type:'POST',dataType:'json',data:{produto:id},success:function(r){
     if(!r || !r.personalizavel || ((!r.itens || !r.itens.length) && !Object.values(r.regras||{}).some(function(v){return v.min>0;}))){regrasExtras={};abrirNormal();return;}
     $('#pdvExtrasErro').hide().text('');
   $('#pdvExtrasNome').text(nome);
     prepararLimites(r);
     var area=$('#pdvExtrasItens').empty();
     r.itens.forEach(function(item){
       var linha=$('<div class="d-flex align-items-center justify-content-between border-bottom py-2 gap-2"></div>');
       var texto=$('<div></div>').text(item.nome+' ('+item.tipo+') — R$ '+Number(item.valor).toFixed(2).replace('.',','));
       var campo=$('<input type="number" class="form-control pdv-extra-qtd" style="width:85px" min="0" max="20" step="1" value="0">').attr('data-id',item.id).attr('data-tipo',item.tipo);
       if(item.tipo==='opcional')campo.attr('max','1');
       linha.append(texto,campo);area.append(linha);
     });
     atualizarLimites();
     bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPdvExtras')).show();
   },error:function(){aviso('Não foi possível carregar os adicionais.');}});
 };
 $(document).off('click.pdvExtrasSem', '#pdvExtrasSem').on('click.pdvExtrasSem', '#pdvExtrasSem', abrirNormal);
 function erroExtras(m){
   var texto=String(m||'Erro desconhecido ao adicionar a tapioca.').replace(/<[^>]*>/g,' ').trim();
   $('#pdvExtrasErro').text(texto).show();
   console.error('[Bora Comanda PDV] Personalização:',texto);
 }
 window.pdvSalvarExtrasClique=function(e,botaoClicado){
   if(e) e.preventDefault();
   $('#pdvExtrasErro').hide().text('');
   var botao=$(botaoClicado||'#pdvExtrasSalvar');
   if(botao.prop('disabled')) return false;
   if(!carrinhoEdicao && !produtoAtual){erroExtras('Produto não selecionado.');return false;}
   $('#pdvExtrasErro').hide().text('');
   var extras={},valido=true;
   $('#pdvExtrasItens .pdv-extra-qtd').each(function(){
     var n=Number(this.value),max=Number($(this).attr('max')||20);
     if(this.value===''||!Number.isInteger(n)||n<0||n>max){valido=false;return;}
     if(n>0)extras[String($(this).attr('data-id'))]=n;
   });
   if(!valido){erroExtras('Confira as quantidades dos adicionais.');return false;}
   var totais=totaisExtras();
   var invalido=Object.keys(regrasExtras).find(function(t){var r=regrasExtras[t],n=totais[t]||0;return n<r.min||(r.max!==null&&n>r.max);});
   if(invalido){erroExtras('Confira os limites de '+rotulosExtras[invalido]+'.');return false;}
   botao.prop('disabled',true).text('Adicionando...');
   $('#pdvExtrasErro').hide();
   var editando=!!carrinhoEdicao;
   $.ajax({url:'paginas/'+pag+'/'+(editando?'editar_personalizacao.php':'salvar_personalizacao.php'),type:'POST',dataType:'text',timeout:15000,
     data:editando?{carrinho:carrinhoEdicao,modo:'salvar',extras:JSON.stringify(extras)}:{produto:produtoAtual.id,extras:JSON.stringify(extras)},
     success:function(r){
       var sucesso=editando?(function(){try{return JSON.parse(r).ok===true;}catch(e){return false;}})():String(r).trim()==='Inserido com Sucesso';
       if(sucesso){
         bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPdvExtras')).hide();
         listarVendas();limparCampos();
         // Apos salvar os adicionais, aguardar o modal terminar de fechar
         // antes de devolver o foco ao leitor. Nao interromper outras janelas.
         $('#modalPdvExtras').one('hidden.bs.modal.pdvFocoLeitor', function() {
           if (!$('.modal.show:visible, .swal2-container:visible').length) {
             $('#txt_buscar').val('').trigger('focus');
           }
         });
       }else erroExtras(r||'O servidor não confirmou a gravação do produto.');
     },
     error:function(xhr,status){
       var resposta=String(xhr.responseText||'').replace(/<[^>]*>/g,' ').trim();
       erroExtras('Falha ao salvar (HTTP '+xhr.status+'): '+(resposta||status||'Sem resposta do servidor'));
     },
     complete:function(){botao.prop('disabled',false).text(carrinhoEdicao?'Salvar alterações':'Adicionar à comanda');}
   });
   return false;
 };
})();
</script>

  <script type="text/javascript">
  // A leitura por Enter e tratada exclusivamente por keydown.pdvBuscaCodigo.
  // Nao registrar outro listener aqui: dois handlers geravam inclusoes duplicadas.
  </script>


  <script type="text/javascript">
  	$(document).ready(function() {
    $('#quantidade_prod').on('keyup', function(event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            addVenda('', '', '', '');

            var audio = new Audio('../../img/barCode.wav');
				         audio.addEventListener('canplaythrough', function() {
				          audio.play();
				        });

				         //limparCampos();
        }
    });
});
  </script>



  <script type="text/javascript">
  	function alertCodigo(){
        $('body').removeClass('timer-alert');
        Swal.fire({
            title: 'Produto não Encontrado!',
            text: 'Código do produto não Cadastrado',
            icon: "error",
            timer: 1500,
            customClass: {
            container: 'swal-whatsapp-container'
        }
        })?.then(
            function () {
            },
            // lidando com a rejeição da promessa
            function (dismiss) {
                if (dismiss === 'timer') {
                    console.log('Eu estava fechado pelo cronômetro')
                }
            }
        )
    }
  </script>




<script type="text/javascript">
	function addVenda(id_produto, estoque, produto, unidade, tem_grade){
				if (id_produto && tem_grade !== 'Sim' && !window.pdvExtrasIgnorar) {
					abrirPdvExtras(id_produto, produto, estoque, unidade, tem_grade);
					return;
				}


				if(tem_grade == 'Sim'){
					gradeProduto(id_produto, estoque, produto, unidade);
					return;
				}

				if(id_produto == ""){
					var id_produto = $('#id_do_p').val();
					var quantidade = $('#quantidade_prod').val();
					$('#btn-fechar-quant').click();
					$('#quantidade_prod').val('');
				}else{
					var quantidade = 1;
					$('#id_do_p').val(id_produto);
				}
				
				$('#nome_do_prod').text(produto);
				$('#uni_do_prod').text(unidade);

				if(estoque == 'Não'){
					setTimeout(function() {						
					$('#quantidade_prod').val('');
			        $('#quantidade_prod').focus();

			    }, 500);
					$('#modalQuantidade').modal('show');

					return;
				}


				if(quantidade <= 0){
					alertWarning('A quantidade deve ser maior que zero')
					return;
				}
				
				$.ajax({
					url: 'paginas/' + pag + "/inserir_item.php",
					method: 'POST',
					data: {quantidade, id_produto},
					dataType: "html",

					success:function(mensagem){
						var msg = mensagem.split('*');
						var qtd = msg[1];
						var tot = msg[2];
						var vlr_prd = msg[3];
						var id_pdr = msg[4];

						if (msg[0].trim() == "Inserido com Sucesso") {  

							//chamar add carrinho
							inserido();
							addCarrinhoDireto(qtd, id_pdr, tot, vlr_prd);
							
							

							setTimeout(function() {
						       listarVendas();
						       limparCampos();
						       buscar();
						    }, 1000);

						}else{
							alertWarning(mensagem)
						}
					}
				});


				
			}
</script>


  <script type="text/javascript">
  	function gradeProduto(id_produto, estoque, produto, unidade){
  		$('#nome_do_produto_grade').text('Grade: '+produto);  	
    	    	
    	$('#modalGrade').modal('show');
    	listarGrades(id_produto);
  	}

  	function listarGrades(id){
  		$.ajax({
        url: 'paginas/' + pag + "/listar_grades.php",
        method: 'POST',
        data: {id},
        dataType: "html",

        success:function(result){
            $("#listar_grades").html(result);
            
        }
    });
  	}
  </script>



<script type="text/javascript">
    function addCarrinhoDireto(quantidade, produto, total_item, valor_produto) {

       
        var obs = "";
        var tem_var = "";
        var mesa = "<?= $id_ab_mesa ?>";        

        if (total_item <= 0 && valor_produto <= 0) {
            alert("O valor do Pedido é zero, selecione as opções!");
            return;
        }

        if (valor_produto <= 0 && tem_var == 'Sim') {
            alert("Selecione a Variação do Item");
            return;
        }



        $.ajax({
            url: '../../js/ajax/add-carrinho.php',
            method: 'POST',
            data: {
                quantidade,
                total_item,
                produto,
                obs,
                valor_produto,
                mesa
            },
            dataType: "text",

            success: function(mensagem) {
                if (mensagem.trim() == "Inserido com Sucesso") {

                    $('#btn-fechar-grade').click();
                    listarVendas();
                    // So devolver o foco ao leitor quando nao houver
                    // janela de adicionais, grade ou quantidade aberta.
                    // Evita capturar codigos dentro de um modal ativo.
                    setTimeout(function() {
                        if (!$('.modal.show:visible, .swal2-container:visible').length) {
                            $('#txt_buscar').val('').trigger('focus');
                        }
                    }, 250);
                } else {
                    alertWarning(mensagem)
                }

            },

        });
    }
</script>

 

<script type="text/javascript">
	function pizza(id, nome){
		$('#nome_do_produto_sabores').text('Categoria: '+nome);  	
    	    	
    	$('#modalSabores').modal('show');
    	listarSabores(id);
	}


	function listarSabores(id){
  		$.ajax({
        url: 'paginas/' + pag + "/listar_sabores.php",
        method: 'POST',
        data: {id},
        dataType: "html",

        success:function(result){
            $("#listar_sabores").html(result);
            
        }
    });
  	}


  	function listarItensGrades(id){
  		$.ajax({
        url: 'paginas/' + pag + "/listar_itens_grades.php",
        method: 'POST',
        data: {id},
        dataType: "html",

        success:function(result){
            $("#listar_itens_grades").html(result);
            
        }
    });
  	}
</script>





<script>
var intervaloPix = null;
var verificandoPix = false;

function chamarPix() {

    var forma_pgto = $('#saida').val();

    if(forma_pgto !== 'pix_mp'){
        //$('#saida').val("");
        return;
    }

    var valor = $('#subtotal_venda').val();

    valor = String(valor)
	    .replace('R$', '')
	    .replace(/\s/g, '')
	    .replace(',', '.'); // só troca vírgula por ponto

	valor = parseFloat(valor) || 0;

    if(valor <= 0){
        Swal.fire({
            title: 'Atenção',
            text: 'Valor da venda inválido para gerar o Pix.',
            icon: 'warning'
        });

        $('#saida').val("");
        return;
    }

    if(intervaloPix){
        clearInterval(intervaloPix);
        intervaloPix = null;
    }

	    Swal.fire({
	        title: 'Gerando Pix...',
	        text: 'Aguarde enquanto geramos o QR Code',
	        allowOutsideClick: false,
	        allowEscapeKey: false,
	        didOpen: () => {
	            Swal.showLoading();
	        }
	    });

	    $.ajax({
	        url: 'paginas/' + pag + '/pix.php',
	        method: 'POST',
	        data: {
	            valor: valor.toFixed(2)
	        },
	        dataType: 'html',

	        success: function(retorno) {

	            Swal.fire({
	    title: 'Pagamento via Pix',
	    html: retorno,
	    width: 460,

	    showConfirmButton: true,
	    confirmButtonText: 'Fechar Janela',

	    showDenyButton: true,
	    denyButtonText: 'Verificar Pagamento',

	    allowOutsideClick: false,
	    allowEscapeKey: false,
	    allowEnterKey: false,

	    customClass: {
	        confirmButton: 'btn btn-success mx-1',
	        denyButton: 'btn btn-primary mx-1'
	    },
	    buttonsStyling: false,

	    preDeny: () => {
	        $('#status_pix').html('<span style="color:#0d6efd;">Verificando pagamento...</span>');
	        verificarPgto(false);
	        return false;
	    },

	    didOpen: () => {
	        verificarPgto(false);

	        intervaloPix = setInterval(function(){
	            verificarPgto(true);
	        }, 10000);
	    },

	    willClose: () => {
	        if(intervaloPix){
	            clearInterval(intervaloPix);
	            intervaloPix = null;
	        }

	        $('#saida').val('');
	    }

	});

        },

        error: function() {
            Swal.fire({
                title: 'Erro',
                text: 'Erro ao gerar o QR Code Pix.',
                icon: 'error'
            });
        }
    });
}
</script>


<script>
function copiar(){
    var copyText = document.getElementById("chave_pix_copia");
    copyText.select();
    copyText.setSelectionRange(0, 99999);

    document.execCommand("copy");

    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Código Pix copiado!',
        showConfirmButton: false,
        timer: 1500
    });
}
</script>


<script>
function verificarPgto(automatico = false){

    if(verificandoPix){
        return;
    }

    var codigo_pix = $('#codigo_pix').val();

    if(codigo_pix == ''){
        $('#status_pix').html('<span style="color:red;">Código do pagamento não encontrado.</span>');
        return;
    }

    verificandoPix = true;

    $.ajax({
        url: 'paginas/' + pag + '/verificar_pgto.php',
        method: 'POST',
        data: {
            codigo_pix: codigo_pix
        },
        dataType: 'json',

        success: function(res){

            if(res.status == 'approved'){

                if(intervaloPix){
                    clearInterval(intervaloPix);
                    intervaloPix = null;
                }

                $('#status_pix').html('<span style="color:green; font-weight:bold;">Pagamento aprovado!</span>');

                Swal.fire({
                    title: 'Pagamento aprovado!',
                    text: 'Finalizando venda...',
                    icon: 'success',
                    timer: 1800,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then(() => {
                    $('#btn_venda').trigger('click');
                });

            }else if(res.status == 'pending'){

                $('#status_pix').html('<span style="color:#d97706;">Aguardando pagamento...</span>');

                if(!automatico){
                    $('#status_pix').html('<span style="color:#d97706;">Pagamento ainda não identificado.</span>');
                }

            }else{

                $('#status_pix').html('<span style="color:#666;">Status: '+ res.mensagem +'</span>');

            }
        },

        error: function(){
            $('#status_pix').html('<span style="color:red;">Erro ao verificar pagamento.</span>');
        },

        complete: function(){
            verificandoPix = false;
        }
    });
}
</script>