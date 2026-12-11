<?php
@session_start();
require_once("../conexao.php");
require_once("verificar.php");

$id_empresa = @$_SESSION['empresa'];
$_SESSION['entrar_empresa'] = 'Sim';

$query = $pdo->query("SELECT * from config where empresa = '$id_empresa'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if($total_reg == 0){

	// ✅ Mantive seu INSERT original e adicionei os NOVOS CAMPOS do ERP com defaults
	$pdo->query("INSERT INTO config SET 
		nome = '$nome_sistema',
		email = '$email_sistema',
		telefone = '$telefone_sistema',
		endereco = '$endereco_sistema',
		logo = '$logo_sistema',
		logo_rel = '$logo_rel',
		icone = '$icone_sistema',
		logo_painel = '$logo_painel',		
		ativo = 'Sim',
		multa_atraso = '0',
		juros_atraso = '0',
		marca_dagua = 'Sim',
		assinatura_recibo = 'Não',
		impressao_automatica = 'Não',
		entrar_automatico = 'Não',
		mostrar_preloader = 'Sim',
		ocultar_mobile = 'Não',

		api_whatsapp = '$api_whatsapp',
		token_whatsapp = '',
		instancia_whatsapp = '$instancia_whatsapp',
		dados_pagamento = '',
		alterar_acessos = 'Não',
		alterar_api_whatsapp = 'Não',

		tipo_rel = 'PDF',
		tipo_miniatura = 'Cores',
		previsao_entrega = '60',
		horario_abertura = '18:00',
		horario_fechamento = '00:00',
		status_estabelecimento = 'Aberto',
		tempo_atualizar = '30',
		dias_apagar = '30',
		fonte_comprovante = '11',

		banner_rotativo = 'Sim',
		mostrar_aberto = 'Sim',
		abrir_comprovante = 'Não',
		mensagem_auto = 'Sim',
		mostrar_acessos = 'Sim',
		abertura_caixa = 'Não',

		total_cartoes = '5',
		valor_cupom = '15',
		pedido_minimo = '0',
		taxa_extra = '0',
		titulo_taxa = '',
		retirar_local = 'Sim',
		consumir_local = 'Sim',
		entrega_delivery = 'Sim',
		delivery_monitor = 'Não',
		somente_pix_delivery = 'Não',
		impressao_cozinha = 'Não',
		pedidos_pdv_delivery = 'Não',

		access_token = '',
		public_key = '',
		chave_api_asaas = '',
		limitar_recursos = 'Sim',
		pagina_entrada = '',
		multi_empresas = 'Não',
		meta_descricao = '',

		url_site = '',
		dispositivos = '1',
		empresa = '$id_empresa'
	");

}


//trazer as configurações
require_once("buscar_config.php");


$data_atual = date('Y-m-d');
$mes_atual = Date('m');
$ano_atual = Date('Y');
$data_inicio_mes = $ano_atual . "-" . $mes_atual . "-01";
$data_inicio_ano = $ano_atual . "-01-01";

$data_ontem = date('Y-m-d', strtotime("-1 days", strtotime($data_atual)));
$data_amanha = date('Y-m-d', strtotime("+1 days", strtotime($data_atual)));


if ($mes_atual == '04' || $mes_atual == '06' || $mes_atual == '09' || $mes_atual == '11') {
	$data_final_mes = $ano_atual . '-' . $mes_atual . '-30';
} else if ($mes_atual == '02') {
	$bissexto = date('L', @mktime(0, 0, 0, 1, 1, $ano_atual));
	if ($bissexto == 1) {
		$data_final_mes = $ano_atual . '-' . $mes_atual . '-29';
	} else {
		$data_final_mes = $ano_atual . '-' . $mes_atual . '-28';
	}
} else {
	$data_final_mes = $ano_atual . '-' . $mes_atual . '-31';
}



$pag_inicial = 'home';
if (@$_SESSION['nivel'] != 'Administrador') {
	require_once("verificar_permissoes.php");
}

if($limitar_recursos == 'Sim'){
	require_once("verificar_permissoes_recursos.php");
}

if (@$_GET['pagina'] != "") {
	$pagina = @$_GET['pagina'];
} else {
	$pagina = $pag_inicial;
}



//verificar se já existe as unidades de medidas padrão
$query = $pdo->query("SELECT * from unidade_medida where (nome = 'Quilogramas' or nome = 'Quilograma' or nome = 'Quilo' or nome = 'KG') and empresa = '$id_empresa' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if($linhas == 0){
	$pdo->query("INSERT INTO unidade_medida SET nome = 'Quilogramas', unidade = 'KG', empresa = '$id_empresa' ");
}



$query = $pdo->query("SELECT * from unidade_medida where (nome = 'Litro' or nome = 'Litros' or nome = 'L') and empresa = '$id_empresa' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if($linhas == 0){
	$pdo->query("INSERT INTO unidade_medida SET nome = 'Litros', unidade = 'L', empresa = '$id_empresa' ");
}

$id_usuario = @$_SESSION['id'];
$query = $pdo->query("SELECT * from usuarios where id = '$id_usuario'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if ($linhas > 0) {
	$nome_usuario = $res[0]['nome'];
	$email_usuario = $res[0]['email'];
	$telefone_usuario = $res[0]['telefone'];
	$senha_usuario = $res[0]['senha'];
	$nivel_usuario = $res[0]['nivel'];
	$foto_usuario = $res[0]['foto'];
	$endereco_usuario = $res[0]['endereco'];
	$data_nasc_usuario = $res[0]['data_nasc'];
	$numero_usuario = $res[0]['numero'];
	$bairro_usuario = $res[0]['bairro'];
	$cidade_usuario = $res[0]['cidade'];
	$estado_usuario = $res[0]['estado'];
	$cep_usuario = $res[0]['cep'];
	$nivel_usuario = $res[0]['nivel'];
	$complemento_usuario = $res[0]['complemento'];
	$empresa_usuario = $res[0]['empresa'];
} else {
	echo '<script>window.location="../"</script>';
	exit();
}


//verificar caixa aberto
$query1 = $pdo->query("SELECT * from caixas where operador = '$id_usuario' and data_fechamento is null order by id desc limit 1");
$res1 = $query1->fetchAll(PDO::FETCH_ASSOC);
if (@count($res1) > 0) {
	$caixa_esta_aberto = 'Sim';
	$texto_caixa = '<span class="bc-caixa-status bc-caixa-aberto" title="Caixa aberto"><i class="fa-solid fa-circle-check"></i> ABERTO</span>';
} else {
	$caixa_esta_aberto = 'Não';
	$texto_caixa = '<span class="bc-caixa-status bc-caixa-fechado" title="Caixa fechado"><i class="fa-solid fa-circle-xmark"></i> FECHADO</span>';
}



//inserir permissao pausa delivery
$query = $pdo->query("SELECT * from acessos where chave = 'pausar_delivery' and empresa = '$id_empresa' ");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);
if($linhas == 0){
	$pdo->query("INSERT INTO acessos SET nome = 'Pausar Delivery', chave = 'pausar_delivery', grupo = 0, pagina = 'Não', empresa = '$id_empresa' ");
}



// INSERIR FREQUÊNCIAS PADRÃO
$query = $pdo->query("SELECT * FROM frequencias WHERE empresa = '$id_empresa'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);

if($linhas == 0){

	$pdo->query("INSERT INTO frequencias SET frequencia = 'Nenhuma', dias = '0', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO frequencias SET frequencia = 'Diária', dias = '1', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO frequencias SET frequencia = 'Semanal', dias = '7', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO frequencias SET frequencia = 'Mensal', dias = '30', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO frequencias SET frequencia = 'Trimestral', dias = '90', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO frequencias SET frequencia = 'Semestral', dias = '180', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO frequencias SET frequencia = 'Anual', dias = '365', empresa = '$id_empresa'");

}


// INSERIR CARGOS PADRÃO
$query = $pdo->query("SELECT * FROM cargos WHERE empresa = '$id_empresa'");
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$linhas = @count($res);

if($linhas == 0){

	$pdo->query("INSERT INTO cargos SET nome = 'Administrador', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Gerente', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Recepcionista', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Atendente', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Faxineiro', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Garçom', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Entregador', empresa = '$id_empresa'");
	$pdo->query("INSERT INTO cargos SET nome = 'Balconista', empresa = '$id_empresa'");

}




?>
<!DOCTYPE HTML>
<html lang="pt-BR" dir="ltr">

<meta http-equiv="content-type" content="text/html;charset=UTF-8" />


<head>




	<meta charset="UTF-8">
	<meta name='viewport' content='width=device-width, initial-scale=1.0'>
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="Description" content="Sistema para Delivery Interativo, sistemas para delivery, delivery interativo, sistemas Hugo Vasconcelos, sistemas hugocursos, sistemas hugo">
	<meta name="Author" content="Hugo Vasconcelos do Portal HugoCursos">
	<meta name="Keywords" content="sistema para delivery, sistemas hugo vasconcelos, sistemas hugo, portal hugocursos" />

	<title><?php echo $nome_sistema ?></title>

	<link rel="icon" href="../img/<?php echo $icone_sistema ?>" type="image/x-icon" />
	<link href="../assets/css/icons.css" rel="stylesheet">
	<link id="style" href="../assets/plugins/bootstrap/css/bootstrap.min.css" rel="stylesheet" />
	<link href="../assets/css/style.css" rel="stylesheet">
	<link href="../assets/css/style-dark.css" rel="stylesheet">
	<link href="../assets/css/style-transparent.css" rel="stylesheet">
	<link href="../assets/css/skin-modes.css" rel="stylesheet" />
	<link href="../assets/css/animate.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
	<link href="../assets/css/custom.css" rel="stylesheet" />
	<link href="css/painel-ux.css?v=20261117-17" rel="stylesheet" />
	<?php // Tema visual exclusivo, baseado no slug da empresa autenticada. ?>
	<?php if (strtolower(trim((string)($config['url_site'] ?? ''))) === 'rainhadastapiocas'): ?>
	<link href="css/tema-rainha-tapiocas.css?v=20261124-22" rel="stylesheet" />
	<?php endif; ?>
	<script src="js/jquery-1.11.1.min.js"></script>
	<script src="js/modernizr.custom.js"></script>


	<!-- fontawesome-->
	<link rel="stylesheet" type="text/css" href="../fontawesome/css/all.min.css">

	<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
	<!-- SweetAlert2 JS -->
	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>


<style id="bc-finance-menu-clean">
/* Apenas submenu Financeiro: remove os marcadores circulares herdados do tema. */
.bc-finance-menu .slide-item::before,
.bc-finance-menu .slide-item::after,
.bc-finance-menu > li::before,
.bc-finance-menu > li::after { content:none !important; display:none !important; }
.bc-finance-menu .slide-item { display:flex; align-items:center; gap:8px; padding-left:14px !important; }
.bc-finance-menu .slide-item > i.fa { width:18px; flex:0 0 18px; text-align:center; margin-right:0 !important; }
</style>

<style id="pedidos-locais-menu-icons">
/* Submenus de Pedidos Locais: icones distintos sem marcadores de lista */
.slide-menu .pedidos-locais-link { display: flex !important; align-items: center; gap: 10px; }
.slide-menu .pedidos-locais-link::before, .slide-menu .pedidos-locais-link::after { content: none !important; display: none !important; }
.slide-menu .pedidos-locais-link i { flex: 0 0 17px; width: 17px; text-align: center; font-size: 14px; }
.slide-menu li:has(> .pedidos-locais-link)::before { content: none !important; display: none !important; }
</style>

<style id="bc-catalog-menu-icons">
html body .slide-menu .bc-catalog-link{display:flex!important;align-items:center;gap:10px;padding-left:24px!important;white-space:normal}
html body .slide-menu .bc-catalog-link::before,html body .slide-menu .bc-catalog-link::after,html body .slide-menu li:has(> .bc-catalog-link)::before,html body .slide-menu li:has(> .bc-catalog-link)::after{content:none!important;display:none!important}
html body .slide-menu li:has(> .bc-catalog-link){list-style:none!important}
html body .slide-menu .bc-catalog-link > i{flex:0 0 17px;width:17px;text-align:center;font-size:14px;margin-right:0!important}
</style>
<style id="bc-config-menu-icons">
/* Configurações: remove marcadores do tema, mantendo os ícones. */
.slide-menu .bc-config-link { display:flex !important; align-items:center; gap:10px; }
.slide-menu .bc-config-link::before,
.slide-menu .bc-config-link::after,
.slide-menu li:has(> .bc-config-link)::before,
.slide-menu li:has(> .bc-config-link)::after { content:none !important; display:none !important; }
.slide-menu .bc-config-link > i { flex:0 0 17px; width:17px; text-align:center; font-size:14px; margin-right:0 !important; }
</style>

<style id="bc-pessoas-menu-icons">
/* Pessoas: remove os pontos do tema e alinha os icones dos submenus */
.slide-menu .bc-pessoas-link { display: flex !important; align-items: center; gap: 10px; }
.slide-menu .bc-pessoas-link::before,
.slide-menu .bc-pessoas-link::after { content: none !important; display: none !important; }
.slide-menu .bc-pessoas-link > i { flex: 0 0 17px; width: 17px; text-align: center; font-size: 14px; }
.slide-menu li:has(> .bc-pessoas-link)::before { content: none !important; display: none !important; }
</style>

<style id="bc-local-count-style">
.bc-local-count { margin-left:auto; order:3; background:#8b5cf6; color:white; font-size:11px; font-weight:700; line-height:19px; min-width:20px; text-align:center; padding:0 5px; border-radius:12px; }
.bc-local-count[hidden] { display:none !important; }
</style>

<style id="bc-caixa-status-style">
.app-sidebar .bc-caixa-status {
  display:inline-flex;align-items:center;gap:4px;
  padding:3px 7px;border-radius:12px;
  color:#fff!important;font-size:10px;font-weight:600;line-height:1;
  vertical-align:middle;white-space:nowrap;margin-left:5px;
}
.app-sidebar .bc-caixa-aberto {background:#10b981!important;}
.app-sidebar .bc-caixa-fechado {background:#ef4444!important;}
.app-sidebar .bc-caixa-status i {font-size:9px;}
</style>
<style>
.app-sidebar .main-sidebar-header .desktop-logo,.app-sidebar .main-sidebar-header .desktop-dark{width:auto!important;max-width:min(260px,90%)!important;height:65px!important;max-height:65px!important;object-fit:contain!important}
.app-sidebar .main-sidebar-header .header-logo{max-width:100%}
</style>
<style>
.app-sidebar .main-sidebar-header, .app-sidebar .main-sidebar-header .header-logo {border-color:#4d2b22!important;box-shadow:none!important}
.app-sidebar .main-sidebar-header::before,.app-sidebar .main-sidebar-header::after{border-color:#4d2b22!important}
</style>
<style>
body .app-sidebar .main-sidebar-header,body .app-sidebar .main-sidebar-header.active,body .app-sidebar .main-sidebar-header .header-logo{border:0!important;outline:0!important;box-shadow:none!important}
body .app-sidebar .main-sidebar-header::before,body .app-sidebar .main-sidebar-header::after{border:0!important;box-shadow:none!important}
</style>
<style id="bc-admin-mobile-shell">
@media (max-width:1023px){
html body .main-header.side-header .main-container{display:flex;align-items:center;justify-content:space-between;gap:8px;padding-inline:12px!important;min-width:0}
html body .main-header.side-header .main-header-left{display:flex;align-items:center;gap:8px;min-width:0;flex:1 1 auto}
html body .main-header.side-header .responsive-logo{position:static!important;transform:none!important;margin:0!important;min-width:0;flex:0 1 auto;order:2}
html body .main-header.side-header .responsive-logo .header-logo{margin:0!important;position:static!important}
html body .main-header.side-header .responsive-logo img{width:auto!important;max-width:clamp(76px,24vw,150px)!important;height:auto!important;max-height:40px!important;margin:0!important;object-fit:contain}
html body .main-header.side-header .app-sidebar__toggle{order:1;flex:0 0 44px;margin:0!important;position:relative!important}
html body .main-header.side-header .app-sidebar__toggle a{min-width:44px;min-height:44px;line-height:44px;text-align:center}
html body .main-header.side-header .main-header-right{min-width:0;flex:0 1 auto;margin:0!important}
html body .main-header.side-header .header-icons{gap:2px;align-items:center;flex-wrap:nowrap}
html body .main-header.side-header .header-icons>li:first-child[style*="opacity: 0"]{display:none!important}
html body .main-header.side-header .header-icons>li>a{min-height:44px;display:flex;align-items:center;justify-content:center}
html body .main-header.side-header .dropdown-menu{max-width:calc(100vw - 24px);overflow-wrap:anywhere}
html body .app-sidebar .side-menu__item{min-height:44px;align-items:center;padding-block:10px}
html body .app-sidebar .side-menu__label{white-space:normal;line-height:1.35;overflow-wrap:anywhere}
html body .app-sidebar .slide-item{min-height:40px;line-height:1.4;white-space:normal;padding-block:9px}
html body .app-sidebar .main-sidebar-header .header-logo img{max-width:90%!important;object-fit:contain}
html body .main-content.app-content>.main-container{min-width:0;padding-inline:12px!important}
html body .main-footer{white-space:normal;overflow-wrap:anywhere;text-align:center}
}
@media (max-width:767px){
html body .main-header.side-header .main-container{padding-inline:8px!important;gap:4px}
html body .main-header.side-header .main-header-left{gap:4px}
html body .main-header.side-header .responsive-logo img{max-width:clamp(64px,23vw,110px)!important;max-height:34px!important}
html body .main-content.app-content>.main-container{padding-inline:10px!important}
}
@media (max-width:1023px){
html body .main-header.side-header .main-header-left{display:grid!important;grid-template-columns:44px minmax(0,1fr);align-items:center;column-gap:8px}
html body .main-header.side-header .main-header-left .app-sidebar__toggle{grid-column:1;grid-row:1;position:relative!important;inset:auto!important;transform:none!important;width:44px!important;height:44px!important;flex:none!important;z-index:2}
html body .main-header.side-header .app-sidebar__toggle a{position:relative!important;inset:auto!important;transform:none!important;margin:0!important;width:44px!important;text-align:center}
html body .main-header.side-header .main-header-left .responsive-logo{grid-column:2;grid-row:1;justify-self:start;position:relative!important;inset:auto!important;transform:none!important;width:auto!important;max-width:100%;padding:0!important}
html body .main-header.side-header .responsive-logo .header-logo{position:relative!important;inset:auto!important;transform:none!important;padding:0!important}
html body .main-header.side-header .responsive-logo img{position:static!important;transform:none!important}
html body .main-header.side-header .main-header-left .logo-horizontal{display:none!important}
}
@media (max-width:1023px){
html body .main-header.side-header .main-header-left{position:relative!important;display:flex!important;flex-direction:row!important;align-items:center!important;justify-content:flex-start!important;padding:0!important;margin:0!important;gap:6px!important}
html body .main-header.side-header .main-header-left .app-sidebar__toggle{position:relative!important;left:auto!important;right:auto!important;top:auto!important;bottom:auto!important;order:0!important;flex:0 0 40px!important;width:40px!important;min-width:40px!important;margin:0!important;padding:0!important}
html body .main-header.side-header .app-sidebar__toggle .header-icon{position:static!important;margin:0!important;transform:none!important}
html body .main-header.side-header .main-header-left .responsive-logo.logo_painel{position:relative!important;left:auto!important;right:auto!important;top:auto!important;bottom:auto!important;order:1!important;flex:0 1 auto!important;margin:0!important;padding:0!important;transform:none!important}
html body .main-header.side-header .responsive-logo.logo_painel .header-logo{display:flex!important;align-items:center!important;position:static!important;margin:0!important;transform:none!important}
html body .main-header.side-header .responsive-logo.logo_painel img{margin:0!important;position:static!important;transform:none!important;max-width:90px!important}
html body .main-header.side-header .main-header-center{display:none!important}
html body .app-sidebar .side-menu__item{display:flex!important;align-items:center!important;gap:10px!important;padding-inline:14px!important}
html body .app-sidebar .side-menu__item>i:first-child{flex:0 0 22px!important;width:22px!important;margin:0!important;text-align:center}
html body .app-sidebar .side-menu__item>.side-menu__label{flex:1 1 auto!important;width:auto!important;max-width:none!important;min-width:0!important;margin:0!important;white-space:normal!important;word-break:normal!important;overflow-wrap:normal!important;font-size:14px!important;line-height:1.35!important}
html body .app-sidebar .side-menu__item>.angle{position:static!important;flex:0 0 12px!important;margin:0!important}
html body .app-sidebar .bc-caixa-status{display:inline-flex!important;white-space:nowrap!important;margin-left:4px!important;font-size:9px!important}
}
</style>
<?php if (in_array($pagina, ['pedidos','pedidos_esteiras','pedidos_mesa','pedidos_bar','pedidos_outros','novo_pedido','mesas'], true)) { ?>
<style id="bc-mobile-order-operations">
@media(max-width:1023px){
html body :is(.bc-orders-heading,.bc-esteira-heading,.bc-local-heading,.bc-table-orders-heading) .card-body{padding:14px!important;gap:8px!important}
html body :is(.bc-orders-heading,.bc-esteira-heading,.bc-local-heading,.bc-table-orders-heading) h2{font-size:19px!important;line-height:1.3}
html body .ux-orders-statusbar{padding:12px!important;gap:8px!important}
html body .ux-orders-filters{display:flex!important;flex-wrap:wrap!important;align-items:center;justify-content:flex-start!important;gap:6px}
html body .ux-orders-filters :is(.btn,select){min-height:44px;max-width:100%}
html body #bc-orders-search{max-width:100%!important;width:100%!important;margin-inline:0!important}
html body #bc-orders-search input{min-height:44px;width:100%}
html body .bc-orders-view-toolbar{flex-wrap:wrap!important;gap:8px!important}
html body :is(.bc-orders-view-btn,.bc-mesas-view-btn){min-height:44px}
html body .bc-orders-automation :is(input,select,button){min-height:44px;max-width:100%}
html body #listar.bc-pedidos-cartoes .ux-orders-table>tbody>tr{min-width:0;padding:12px!important}
html body #listar.bc-pedidos-cartoes .ux-orders-table>tbody>tr>td:last-child .btn{min-width:44px!important;min-height:44px!important}
html body .ux-orders-scroll-region{max-width:100%}
html body .esteira-indicadores{gap:8px!important}
html body .esteira-indicadores>div{min-width:0;padding:10px!important}
html body .esteira-quadro{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
html body .esteira-coluna{min-width:0;padding:10px!important}
html body .esteira-coluna .esteira-cartao{min-width:0;overflow-wrap:break-word}
html body .esteira-cartao .btn,html body #bc-kanban .btn{min-height:44px;max-width:100%;white-space:normal}
html body .esteira-barra{gap:8px!important}
html body #bc-fila-painel{min-width:0;padding:12px!important}
html body :is(#bc-fila-toggle,#bc-kanban-toggle,#bc-fila-atualizar){min-height:44px;white-space:normal}
html body #bc-kanban>div{min-width:0}
html body #bc-kanban .bc-kanban-col{padding:10px!important}
html body #bc-kanban .bc-kanban-items>.widget>div{max-height:none!important}
html body .bc-mesa-lista{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:10px!important}
html body .bc-mesa-lista>.mesa-card{min-width:0!important;width:100%!important;max-width:100%!important;margin:0!important}
html body .bc-mesa-lista .mesa-card .btn,html body .bc-mesa-card .btn{min-height:44px;max-width:100%;white-space:normal}
html body .bc-mesas-controls{gap:8px!important}
html body .bc-mesas-controls #bc-mesas-filtro{min-height:44px;max-width:100%!important}
html body .bc-mesas-controls label.ms-auto{margin-left:0!important}
html body .bc-mesa-card{min-width:0;overflow-wrap:break-word}
html body .bc-mesa-card:hover{transform:none!important;box-shadow:none!important}
html body .modal .modal-dialog{max-width:calc(100% - 24px)!important;margin-inline:auto!important}
html body .modal .modal-content{min-width:0}
html body .modal .modal-header{gap:8px}
html body .modal .modal-title{white-space:normal;overflow-wrap:break-word;min-width:0}
html body .modal .modal-body :is(input:not([type=checkbox]):not([type=radio]):not([type=hidden]),select,textarea){max-width:100%;min-height:42px}
html body .modal .modal-body .select2-container{max-width:100%!important}
html body .modal .modal-footer .btn{min-height:44px;white-space:normal}
html body .modal .table-responsive{max-width:100%;overflow-x:auto}
}
@media(max-width:767px){
html body #listar.bc-pedidos-cartoes .ux-orders-table>tbody{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
html body #listar.bc-pedidos-cartoes .ux-orders-table>tbody>tr>td{gap:6px!important}
html body #listar.bc-pedidos-cartoes .ux-orders-table>tbody>tr>td:not(:last-child)::before{flex-basis:76px!important}
html body .esteira-quadro{grid-template-columns:minmax(0,1fr)!important}
html body .esteira-indicadores{grid-template-columns:repeat(2,minmax(0,1fr))!important}
html body .esteira-indicadores>div:last-child{grid-column:1/-1}
html body #bc-kanban>div{width:100%!important;flex:0 0 100%!important}
html body .bc-mesa-lista{grid-template-columns:minmax(0,1fr)!important}
html body .bc-mesas-controls .bc-mesas-view-options{width:100%}
html body .bc-mesas-controls .bc-mesas-view-btn{flex:1}
html body .bc-mesas-cards{--bs-gutter-x:8px;--bs-gutter-y:8px}
html body .bc-mesas-cards .bc-mesa-card{padding:10px!important}
html body .modal .modal-body{padding:12px!important}
}
</style>
<?php } ?>
<?php if (in_array($pagina, ['clientes','usuarios','funcionarios','fornecedores','cargos','bairros','grupo_acessos','acessos'], true)) { ?>
<style id="bc-mobile-people">
@media(max-width:1023px){
html body .breadcrumb-header{flex-wrap:wrap!important;gap:10px!important}
html body .breadcrumb-header .left-content{min-width:0;max-width:100%;display:flex;flex-wrap:wrap;gap:8px}
html body .breadcrumb-header :is(.btn,.form-control,.form-select){min-height:44px;max-width:100%}
html body #listar{min-width:0;max-width:100%;padding:12px!important}
html body #listar [id$="-list-view"]{gap:6px!important}
html body #listar [id$="-list-view"] button{min-height:44px}
html body #listar :is(.dataTables_filter,.dataTables_length){float:none!important;text-align:left!important;max-width:100%}
html body #listar .dataTables_filter label{display:flex;align-items:center;gap:6px;flex-wrap:wrap;width:100%}
html body #listar .dataTables_filter input{flex:1 1 140px;width:auto!important;min-width:0;max-width:100%;min-height:44px;margin:0!important;font-size:16px}
html body #listar .dataTables_length select{min-height:40px}
html body #listar :is(.dataTables_wrapper,.table-responsive){min-width:0;max-width:100%}
html body #listar:not([class*="-cards"]){overflow-x:auto}
html body #listar :is(#tabela,#bc-grupos-tabela) tbody td:last-child :is(a,button).btn{min-width:44px;min-height:44px}
html body #listar :is(.page-link,a.paginate_button){min-height:44px;min-width:44px}
html body #listar .dataTables_paginate ul.pagination{flex-wrap:wrap;justify-content:center}
html body .modal .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body .modal .modal-content{min-width:0}
html body .modal .modal-body{padding:12px!important;overflow-wrap:break-word}
html body .modal .modal-title{min-width:0;white-space:normal}
html body .modal :is(.form-control,.form-select){min-height:44px;max-width:100%;font-size:16px}
html body .modal .select2-container{max-width:100%!important}
html body .modal .modal-footer{flex-wrap:wrap;gap:6px}
html body .modal .modal-footer .btn{min-height:44px}
html body .modal .table-responsive{max-width:100%;overflow-x:auto}
html body .modal :is(.form-check,.form-switch){min-height:32px}
html body .modal .form-check-label{white-space:normal;overflow-wrap:break-word}
}
@media(max-width:767px){
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody tr:not(.child){padding:12px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody td{overflow-wrap:anywhere}
html body #listar [id$="-list-view"]>span{flex:0 0 100%}
html body #listar [id$="-list-view"] button{flex:1 1 0}
html body .modal .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
}
</style>
<?php } ?>
<?php if (in_array($pagina, ['produtos','categorias','adicionais','unidade_medida','estoque','insumos','fichas_tecnicas','producao_resolucoes','entradas','saidas'], true)) { ?>
<style id="bc-mobile-catalog">
@media(max-width:1023px){
html body .breadcrumb-header{flex-wrap:wrap!important;gap:10px!important}
html body .breadcrumb-header .left-content{min-width:0;max-width:100%;display:flex;flex-wrap:wrap;gap:8px}
html body .breadcrumb-header :is(.btn,.form-control,.form-select){min-height:44px;max-width:100%}
html body #listar{min-width:0;max-width:100%;padding:12px!important}
html body #listar [id$="-list-view"]{gap:6px!important}
html body #listar [id$="-list-view"] button{min-height:44px}
html body #listar :is(.dataTables_filter,.dataTables_length){float:none!important;text-align:left!important;max-width:100%}
html body #listar .dataTables_filter label{display:flex;align-items:center;gap:6px;flex-wrap:wrap;width:100%}
html body #listar .dataTables_filter input{flex:1 1 140px;width:auto!important;min-width:0;max-width:100%;min-height:44px;margin:0!important;font-size:16px}
html body #listar .dataTables_length select{min-height:40px}
html body #listar :is(.dataTables_wrapper,.table-responsive){min-width:0;max-width:100%}
html body #listar:not([class*="-cards"]){overflow-x:auto}
html body #listar :is(#tabela,#bc-grupos-tabela) tbody td:last-child :is(a,button).btn{min-width:44px;min-height:44px}
html body #listar :is(.page-link,a.paginate_button){min-height:44px;min-width:44px}
html body #listar .dataTables_paginate ul.pagination{flex-wrap:wrap;justify-content:center}
html body .modal .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body .modal .modal-content{min-width:0}
html body .modal .modal-body{padding:12px!important;overflow-wrap:break-word}
html body .modal .modal-title{min-width:0;white-space:normal}
html body .modal :is(.form-control,.form-select){min-height:44px;max-width:100%;font-size:16px}
html body .modal .select2-container{max-width:100%!important}
html body .modal .modal-footer{flex-wrap:wrap;gap:6px}
html body .modal .modal-footer .btn{min-height:44px}
html body .modal .table-responsive{max-width:100%;overflow-x:auto}
html body .modal :is(.form-check,.form-switch){min-height:32px}
html body .modal .form-check-label{white-space:normal;overflow-wrap:break-word}
}
@media(max-width:767px){
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody tr:not(.child){padding:12px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody td{overflow-wrap:anywhere}
html body #listar [id$="-list-view"]>span{flex:0 0 100%}
html body #listar [id$="-list-view"] button{flex:1 1 0}
html body .modal .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
}
@media(max-width:1023px){
html body .ux-products-view-toolbar .ux-view-btn{min-height:44px}
html body .ux-product-grid{grid-template-columns:repeat(3,minmax(0,1fr))!important;gap:10px!important}
html body .ux-product-card{min-width:0}
html body .ux-product-card-actions :is(a,button).btn{min-width:44px;min-height:44px;display:inline-flex;align-items:center;justify-content:center}
html body .ux-card-pagination button{min-width:44px;min-height:44px}
html body .ux-catalog-toolbar .select2-container{max-width:100%!important}
html body #listar.ux-products-cards-mode{overflow-x:visible}
html body .modal .modal-body :is(img,canvas){max-width:100%;object-fit:contain}
}
@media(max-width:767px){
html body .ux-product-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}
html body .ux-product-card-body{padding:10px!important}
html body .ux-product-card-photo{height:115px!important}
html body .ux-product-card-name{white-space:normal!important;overflow-wrap:anywhere}
html body .ux-product-card-actions{gap:5px!important}
html body .ux-products-view-toolbar>span{flex:0 0 100%}
html body .ux-products-view-toolbar .ux-view-btn{flex:1 1 0}
}
@media(max-width:359px){html body .ux-product-grid{grid-template-columns:minmax(0,1fr)!important}}
</style>
<?php } ?>
<?php if (in_array($pagina, ['visao_financeira','conciliacao_financeira','auditoria_financeira','gestao_caixas','pagar','receber','formas_pgto','frequencias','vendas','lista_pedidos_mesas','compras','comissoes'], true)) { ?>
<style id="bc-mobile-finance">
@media(max-width:1023px){
html body .breadcrumb-header{flex-wrap:wrap!important;gap:10px!important}
html body .breadcrumb-header .left-content{min-width:0;max-width:100%;display:flex;flex-wrap:wrap;gap:8px}
html body .breadcrumb-header :is(.btn,.form-control,.form-select){min-height:44px;max-width:100%}
html body #listar{min-width:0;max-width:100%;padding:12px!important}
html body #listar [id$="-list-view"]{gap:6px!important}
html body #listar [id$="-list-view"] button{min-height:44px}
html body #listar :is(.dataTables_filter,.dataTables_length){float:none!important;text-align:left!important;max-width:100%}
html body #listar .dataTables_filter label{display:flex;align-items:center;gap:6px;flex-wrap:wrap;width:100%}
html body #listar .dataTables_filter input{flex:1 1 140px;width:auto!important;min-width:0;max-width:100%;min-height:44px;margin:0!important;font-size:16px}
html body #listar .dataTables_length select{min-height:40px}
html body #listar :is(.dataTables_wrapper,.table-responsive){min-width:0;max-width:100%}
html body #listar:not([class*="-cards"]){overflow-x:auto}
html body #listar :is(#tabela,#bc-grupos-tabela) tbody td:last-child :is(a,button).btn{min-width:44px;min-height:44px}
html body #listar :is(.page-link,a.paginate_button){min-height:44px;min-width:44px}
html body #listar .dataTables_paginate ul.pagination{flex-wrap:wrap;justify-content:center}
html body .modal .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body .modal .modal-content{min-width:0}
html body .modal .modal-body{padding:12px!important;overflow-wrap:break-word}
html body .modal .modal-title{min-width:0;white-space:normal}
html body .modal :is(.form-control,.form-select){min-height:44px;max-width:100%;font-size:16px}
html body .modal .select2-container{max-width:100%!important}
html body .modal .modal-footer{flex-wrap:wrap;gap:6px}
html body .modal .modal-footer .btn{min-height:44px}
html body .modal .table-responsive{max-width:100%;overflow-x:auto}
html body .modal :is(.form-check,.form-switch){min-height:32px}
html body .modal .form-check-label{white-space:normal;overflow-wrap:break-word}
}
@media(max-width:767px){
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody tr:not(.child){padding:12px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody td{overflow-wrap:anywhere}
html body #listar [id$="-list-view"]>span{flex:0 0 100%}
html body #listar [id$="-list-view"] button{flex:1 1 0}
html body .modal .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
}
@media(max-width:1023px){
html body :is(.bc-financeiro,.bc-conc,.bc-audit-wrap,.bc-gc,.ux-finance-page,.ux-vendas,.ux-tableorders,.bc-purchases-toolbar,.bc-commission-page){min-width:0;max-width:100%}
html body :is(.bc-financeiro,.bc-conc,.bc-audit-wrap) :is(.bc-card,.bc-conc-card,.bc-audit-card){min-width:0;padding:12px!important}
html body :is(.bc-financeiro,.bc-conc,.bc-audit-wrap,.ux-finance-page,.ux-vendas,.ux-tableorders,.bc-purchases-toolbar,.bc-commission-page) :is(.form-control,.form-select,.btn){min-height:44px;max-width:100%}
html body :is(.bc-conc-filter,.bc-audit-filter){display:flex!important;flex-wrap:wrap;gap:10px!important;align-items:end}
html body :is(.bc-conc-filter,.bc-audit-filter)>*{min-width:0;max-width:100%}
html body .bc-conc-tabs{display:flex!important;flex-wrap:wrap;gap:6px}
html body .bc-conc-tabs :is(a,button){min-height:44px;white-space:normal}
html body :is(.bc-conc-table,.bc-audit-table,.bc-financeiro .table-responsive,.bc-gc .table-responsive){max-width:100%;overflow-x:auto}
html body .bc-financeiro .bc-chart{max-width:100%;overflow-x:auto}
html body :is(.bc-card,.bc-conc-card) strong{overflow-wrap:anywhere}
html body .bc-audit-details details{max-width:320px;white-space:normal;overflow-wrap:anywhere}
html body .bc-audit-details summary{min-height:44px;cursor:pointer}
html body .bc-audit-pages{flex-wrap:wrap;gap:6px}
html body :is(.ux-finance-page,.ux-vendas,.ux-tableorders,.bc-purchases-toolbar,.bc-commission-page) .select2-container{max-width:100%!important}
html body :is(.ux-finance-page,.ux-vendas,.ux-tableorders,.bc-purchases-toolbar,.bc-commission-page) .btn-group{flex-wrap:wrap;max-width:100%}
html body :is(.ux-finance-page,.ux-vendas,.ux-tableorders,.bc-purchases-toolbar,.bc-commission-page) .btn-group .btn{white-space:normal}
}
@media(max-width:767px){
html body .bc-conc-grid{grid-template-columns:minmax(0,1fr)!important}
html body :is(.bc-conc-filter,.bc-audit-filter)>div{flex:1 1 100%}
html body :is(.bc-conc-filter,.bc-audit-filter) :is(input:not([type=hidden]),select){max-width:100%;width:100%}
html body .bc-financeiro .bc-card strong,html body .bc-conc-card strong{font-size:clamp(18px,5vw,24px)!important}
html body :is(.ux-finance-page,.ux-vendas,.ux-tableorders,.bc-purchases-toolbar,.bc-commission-page) .row>div[class*="col-md-"]{width:100%;max-width:100%}
}
</style>
<?php } ?>
<style id="bc-mobile-reports">
@media(max-width:1023px){
html body .ux-report-modal .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body .ux-report-modal .modal-content{min-width:0}
html body .ux-report-modal .modal-header{gap:8px;background:#914a29!important;color:#fff!important}
html body .ux-report-modal .modal-title{font-size:18px;white-space:normal;overflow-wrap:break-word;min-width:0}
html body .ux-report-modal .modal-body{padding:14px!important}
html body .ux-report-modal .modal-body .row{row-gap:12px}
html body .ux-report-modal :is(.form-control,.form-select){min-height:44px;width:100%;min-width:0;max-width:100%;font-size:16px;color-scheme:light}
html body .ux-report-modal .modal-footer{gap:8px;flex-wrap:wrap}
html body .ux-report-modal .modal-footer .btn{min-height:44px;white-space:normal}
}
@media(max-width:767px){
html body .ux-report-modal .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
html body .ux-report-modal .modal-footer .btn{flex:1 1 100%;margin:0!important}
}
</style>
<?php if (in_array($pagina, ['chamados','tutoriais','tarefas','anotacoes','mensalidades','minhas_comissoes'], true)) { ?>
<style id="bc-mobile-support">
@media(max-width:1023px){
html body .breadcrumb-header{flex-wrap:wrap!important;gap:10px!important}
html body .breadcrumb-header .left-content{min-width:0;max-width:100%;display:flex;flex-wrap:wrap;gap:8px}
html body .breadcrumb-header :is(.btn,.form-control,.form-select){min-height:44px;max-width:100%}
html body #listar{min-width:0;max-width:100%;padding:12px!important}
html body #listar [id$="-list-view"]{gap:6px!important}
html body #listar [id$="-list-view"] button{min-height:44px}
html body #listar :is(.dataTables_filter,.dataTables_length){float:none!important;text-align:left!important;max-width:100%}
html body #listar .dataTables_filter label{display:flex;align-items:center;gap:6px;flex-wrap:wrap;width:100%}
html body #listar .dataTables_filter input{flex:1 1 140px;width:auto!important;min-width:0;max-width:100%;min-height:44px;margin:0!important;font-size:16px}
html body #listar .dataTables_length select{min-height:40px}
html body #listar :is(.dataTables_wrapper,.table-responsive){min-width:0;max-width:100%}
html body #listar:not([class*="-cards"]){overflow-x:auto}
html body #listar :is(#tabela,#bc-grupos-tabela) tbody td:last-child :is(a,button).btn{min-width:44px;min-height:44px}
html body #listar :is(.page-link,a.paginate_button){min-height:44px;min-width:44px}
html body #listar .dataTables_paginate ul.pagination{flex-wrap:wrap;justify-content:center}
html body .modal .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body .modal .modal-content{min-width:0}
html body .modal .modal-body{padding:12px!important;overflow-wrap:break-word}
html body .modal .modal-title{min-width:0;white-space:normal}
html body .modal :is(.form-control,.form-select){min-height:44px;max-width:100%;font-size:16px}
html body .modal .select2-container{max-width:100%!important}
html body .modal .modal-footer{flex-wrap:wrap;gap:6px}
html body .modal .modal-footer .btn{min-height:44px}
html body .modal .table-responsive{max-width:100%;overflow-x:auto}
html body .modal :is(.form-check,.form-switch){min-height:32px}
html body .modal .form-check-label{white-space:normal;overflow-wrap:break-word}
}
@media(max-width:767px){
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody tr:not(.child){padding:12px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody td{overflow-wrap:anywhere}
html body #listar [id$="-list-view"]>span{flex:0 0 100%}
html body #listar [id$="-list-view"] button{flex:1 1 0}
html body .modal .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
}
@media(max-width:1023px){
html body :is(.bc-ticket-page,.bc-ticket-content,.bc-note-page,.bc-note-content,.bc-agenda,.bc-subscription-page,.bc-mycommission-page){min-width:0;max-width:100%}
html body :is(.bc-ticket-page,.bc-note-page) .nav{flex-wrap:wrap;gap:6px}
html body :is(.bc-ticket-page,.bc-note-page) .nav-link{min-height:44px;white-space:normal}
html body :is(.bc-ticket-content,.bc-note-content,.bc-agenda,.bc-mycommission-page) :is(.form-control,.form-select,.btn){min-height:44px;max-width:100%}
html body .bc-ticket-content :is(.ql-toolbar,.ql-container){max-width:100%;width:100%}
html body .bc-ticket-content .ql-toolbar{display:flex;flex-wrap:wrap;gap:4px}
html body .bc-ticket-content .ql-editor{min-height:150px;overflow-wrap:anywhere}
html body .bc-note-content :is(.nicEdit-panelContain,.nicEdit-main){max-width:100%!important;box-sizing:border-box}
html body .bc-note-content .nicEdit-main{min-height:150px;overflow-wrap:anywhere}
html body .bc-agenda #container{max-width:100%;min-width:0}
html body .bc-agenda #calendar,html body .bc-agenda #weekdays{gap:3px}
html body .bc-agenda .day{min-width:0;height:40px}
html body .bc-agenda #header :is(button,a){min-height:44px;min-width:44px}
html body #listar .bc-agenda-task-grid{min-width:0;max-width:100%}
html body #listar .bc-agenda-task-grid .btn{min-height:44px}
html body .bc-mycommission-page .bc-mycommission-filter{display:flex;flex-wrap:wrap;gap:6px;max-width:100%}
html body .video-modal .modal-dialog{width:calc(100% - 20px)!important;max-width:calc(100% - 20px)!important}
html body .video-modal #videoFrame{width:100%;max-width:100%;border:0}
}
@media(max-width:767px){
html body .bc-agenda-layout{grid-template-columns:minmax(0,1fr)!important}
html body #listar .bc-agenda-task-grid{grid-template-columns:minmax(0,1fr)!important}
html body .bc-agenda-summary .card-group{grid-template-columns:minmax(0,1fr)!important}
html body :is(.bc-ticket-content,.bc-note-content,.bc-mycommission-page) .row>div[class*="col-md-"]{width:100%;max-width:100%}
html body .video-modal #videoFrame{height:auto!important;aspect-ratio:16/9}
}
</style>
<?php } ?>
<style id="bc-mobile-settings">
@media(max-width:1023px){
html body :is(#modalConfig,#modalPerfil) .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body :is(#modalConfig,#modalPerfil) .modal-header{background:#914a29!important;color:#fff!important}
html body :is(#modalConfig,#modalPerfil) .modal-body{padding:14px!important}
html body :is(#modalConfig,#modalPerfil) .modal-body .row{row-gap:12px;margin-bottom:12px}
html body :is(#modalConfig,#modalPerfil) .modal-body .row>div{min-width:0}
html body :is(#modalConfig,#modalPerfil) :is(.form-control,.form-select){min-height:44px;max-width:100%;font-size:16px;color-scheme:light}
html body :is(#modalConfig,#modalPerfil) .select2-container{max-width:100%!important}
html body :is(#modalConfig,#modalPerfil) .modal-body img{max-width:100%;object-fit:contain}
html body #modalConfig :is(.dropdown-menu,.dropdown-item-text){max-width:calc(100vw - 48px)!important;white-space:normal;overflow-wrap:anywhere}
html body :is(#modalConfig,#modalPerfil) .modal-footer .btn{min-height:44px}
html body :is(#modalConfig,#modalPerfil) label{white-space:normal;overflow-wrap:anywhere}
}
@media(max-width:767px){
html body :is(#modalConfig,#modalPerfil) .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
html body :is(#modalConfig,#modalPerfil) .modal-footer .btn{flex:1 1 auto}
}
</style>
<?php if ($pagina === 'dias') { ?>
<style id="bc-mobile-closed-days">
@media(max-width:1023px){
html body .breadcrumb-header{flex-wrap:wrap;gap:10px}
html body .breadcrumb-header .btn,html body :is(#bc-excecoes-form,#bc-horario-form,#bc-previsao-form) .btn,html body #bc-agenda-atualizar{min-height:44px}
html body :is(#bc-excecoes-form,#bc-horario-form,#bc-previsao-form) .form-control,html body #bc-agenda-inicio{min-height:44px;font-size:16px;max-width:100%}
html body .card-body{min-width:0}
html body .table-responsive,html body #listar{max-width:100%;overflow-x:auto}
html body #modalForm .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body #modalForm :is(.form-select,.btn){min-height:44px}
}
@media(max-width:767px){
html body :is(#bc-excecoes-form,#bc-horario-form,#bc-previsao-form) >div[class*="col-md-"]{width:100%;max-width:100%}
html body #modalForm .row>div[class*="col-md-"]{width:100%;max-width:100%}
html body #modalForm #btn_salvar{width:100%}
}
</style>
<?php } ?>
<?php if (in_array($pagina, ['marketing','cupons','grupos_disparos','dispositivos'], true)) { ?>
<style id="bc-mobile-marketing">
@media(max-width:1023px){
html body .breadcrumb-header{flex-wrap:wrap!important;gap:10px!important}
html body .breadcrumb-header .left-content{min-width:0;max-width:100%;display:flex;flex-wrap:wrap;gap:8px}
html body .breadcrumb-header :is(.btn,.form-control,.form-select){min-height:44px;max-width:100%}
html body #listar{min-width:0;max-width:100%;padding:12px!important}
html body #listar [id$="-list-view"]{gap:6px!important}
html body #listar [id$="-list-view"] button{min-height:44px}
html body #listar :is(.dataTables_filter,.dataTables_length){float:none!important;text-align:left!important;max-width:100%}
html body #listar .dataTables_filter label{display:flex;align-items:center;gap:6px;flex-wrap:wrap;width:100%}
html body #listar .dataTables_filter input{flex:1 1 140px;width:auto!important;min-width:0;max-width:100%;min-height:44px;margin:0!important;font-size:16px}
html body #listar .dataTables_length select{min-height:40px}
html body #listar :is(.dataTables_wrapper,.table-responsive){min-width:0;max-width:100%}
html body #listar:not([class*="-cards"]){overflow-x:auto}
html body #listar :is(#tabela,#bc-grupos-tabela) tbody td:last-child :is(a,button).btn{min-width:44px;min-height:44px}
html body #listar :is(.page-link,a.paginate_button){min-height:44px;min-width:44px}
html body #listar .dataTables_paginate ul.pagination{flex-wrap:wrap;justify-content:center}
html body .modal .modal-dialog{max-width:calc(100% - 20px)!important;margin-inline:auto!important}
html body .modal .modal-content{min-width:0}
html body .modal .modal-body{padding:12px!important;overflow-wrap:break-word}
html body .modal .modal-title{min-width:0;white-space:normal}
html body .modal :is(.form-control,.form-select){min-height:44px;max-width:100%;font-size:16px}
html body .modal .select2-container{max-width:100%!important}
html body .modal .modal-footer{flex-wrap:wrap;gap:6px}
html body .modal .modal-footer .btn{min-height:44px}
html body .modal .table-responsive{max-width:100%;overflow-x:auto}
html body .modal :is(.form-check,.form-switch){min-height:32px}
html body .modal .form-check-label{white-space:normal;overflow-wrap:break-word}
}
@media(max-width:767px){
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody{grid-template-columns:minmax(0,1fr)!important;gap:10px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody tr:not(.child){padding:12px!important}
html body #listar[class*="-cards"] :is(#tabela,#bc-grupos-tabela) tbody td{overflow-wrap:anywhere}
html body #listar [id$="-list-view"]>span{flex:0 0 100%}
html body #listar [id$="-list-view"] button{flex:1 1 0}
html body .modal .modal-body .row>div[class*="col-md-"]{width:100%;max-width:100%}
}
@media(max-width:1023px){
html body #listar table{max-width:100%}
html body #listar .dropdown-menu{max-width:calc(100vw - 48px);white-space:normal}
html body #listar img,html body .modal-body img{max-width:100%;object-fit:contain}
html body .modal-body textarea{max-width:100%;min-width:0}
html body #listar th.esc{padding-left:12px!important}
html body #listar .progress{max-width:100%}
}
</style>
<?php } ?>
<style id="bc-header-counter-alignment">
html body .main-header .main-header-message > a.new.nav-link:has(> .header-badge){position:relative!important;display:inline-flex!important;align-items:center!important;justify-content:center!important;min-width:40px;min-height:44px;padding:8px 12px!important;box-sizing:border-box}
html body .main-header .main-header-message > a.new.nav-link:has(> .header-badge) > small{display:flex;align-items:center;justify-content:center;line-height:1}
html body .main-header .main-header-message > a.new.nav-link > .header-badge{position:absolute!important;top:2px!important;right:1px!important;left:auto!important;bottom:auto!important;transform:none!important;margin:0!important;display:inline-flex!important;align-items:center;justify-content:center;min-width:19px;height:19px;padding:0 4px!important;border:1px solid #4e2d20;border-radius:12px!important;color:#fff!important;font-size:11px!important;line-height:1!important;box-sizing:border-box;z-index:1}
@media(max-width:767px){html body .main-header .main-header-message > a.new.nav-link:has(> .header-badge){min-width:34px;padding:8px!important}html body .main-header .main-header-message > a.new.nav-link > .header-badge{right:0!important;top:2px!important;min-width:17px;height:17px;font-size:10px!important}}
</style>
<?php if (in_array(strtolower(trim((string)($config['url_site'] ?? ''))), ['atacadaodascarnes','atacadao-das-carnes'], true)): ?>
<style id="tema-atacadao-carnes">
:root { --primary-color:#b50909; --primary-rgb:181,9,9; --ac-red:#b50909; --ac-dark:#450909; }
html body .app-sidebar,html body .main-sidebar-header,html body .app-sidebar .main-sidemenu,html body .app-sidebar .side-menu,html body .app-sidebar .sidebar-scroll,html body .app-sidebar .ps-content,html body .app-sidebar .slide-menu {background:#151515!important;background-image:none!important}
html body .app-sidebar .side-menu__item,html body .app-sidebar .side-menu__label,html body .app-sidebar .side-menu__icon,html body .app-sidebar .slide-item {color:#fff!important}
html body .app-sidebar .side-menu__item:hover,html body .app-sidebar .side-menu__item.active,html body .app-sidebar .slide-item.active {background:#b50909!important;border-radius:9px}
html body .main-header.side-header,html body .main-header .main-container,html body .main-footer {background:#350b0b!important;color:#fff!important;border-color:#450909!important}
html body .main-header .ocultar_mobile,html body .main-header .ocultar_mobile > div,html body .main-header .nav-link,html body .main-header .nav-link > i,html body .main-header .header-icon,html body .main-header .header-icon-svgs,html body .main-header .app-sidebar__toggle i,html body .main-header #btn_ocultar_menu {color:#fff!important}
html body .main-header .header-icon-svgs * {stroke:currentColor!important}
html body .btn-primary,html body .bg-primary,html body .page-item.active .page-link {background:#b50909!important;border-color:#b50909!important;color:#fff!important}
html body .btn-primary:hover {background:#850707!important;border-color:#850707!important}
html body .btn-outline-primary,html body .btn-outline-secondary {color:#a40808!important;border-color:#a40808!important;background:#fff!important}
html body .form-control:focus,html body .form-select:focus {border-color:#b50909!important;box-shadow:0 0 0 .18rem rgba(181,9,9,.16)!important}
html body .bc-dashboard-mobile {color:#242424!important}
html body .bc-dashboard-mobile .ux-home-intro {background:linear-gradient(115deg,#fbe4e4,#fff 80%)!important;border:1px solid #edcaca!important;color:#242424!important;border-radius:18px!important}
html body .bc-dashboard-mobile .ux-home-intro h1,html body .bc-dashboard-mobile .ux-home-intro h2,html body .bc-dashboard-mobile .ux-home-intro p {color:#242424!important}
html body .bc-dashboard-mobile .ux-home-eyebrow {color:#a40808!important}
html body .bc-dashboard-mobile .ux-shortcut {background:#fff!important;color:#a40808!important;border:1px solid #b50909!important}
html body .bc-dashboard-mobile .card {background:#fff!important;color:#242424!important;border:1px solid #eadada!important;border-radius:14px!important}
html body .bc-dashboard-mobile .card .text-muted,html body .bc-dashboard-mobile > .text-muted {color:#595959!important}
html body .bc-dashboard-mobile .row[aria-label="Resumo financeiro do período"] .card,html body .bc-dashboard-mobile .row[aria-label="Estornos e recebimento líquido"] .card {background:linear-gradient(125deg,#450909,#850707 85%,#b50909)!important;color:#fff!important;border:0!important;box-shadow:0 4px 12px #45090920!important;min-height:125px}
html body .bc-dashboard-mobile .row[aria-label="Resumo financeiro do período"] .card > div,html body .bc-dashboard-mobile .row[aria-label="Estornos e recebimento líquido"] .card > div {color:#fff!important;opacity:1!important}
html body .bc-dashboard-mobile .row[aria-label="Resumo financeiro do período"] .fs-5,html body .bc-dashboard-mobile .row[aria-label="Estornos e recebimento líquido"] .fs-5 {font-size:1.7rem!important}
html body .bc-dashboard-filter label,html body .bc-dashboard-filter .text-muted {color:#333!important}
html body .bc-dashboard-filter .form-control,html body .bc-dashboard-filter .form-select {background-color:#fff!important;color:#242424!important;border-color:#caa!important;color-scheme:light}
html body .bc-dashboard-mobile .table th,html body .bc-dashboard-mobile .table td {background:#fff!important;color:#242424!important;border-color:#eadada!important}
html body .bc-dashboard-mobile .table thead th {background:#fbe4e4!important;color:#750909!important}
</style>
<?php endif; ?>

</head>

<body class="ltr main-body app sidebar-mini">

	<?php if ($mostrar_preloader === 'Sim') { ?>
		<!-- GLOBAL-LOADER -->
		<div id="global-loader">
			<img src="../img/loader.gif" class="loader-img loader loader_mobile" alt="">
		</div>
		<!-- /GLOBAL-LOADER -->
	<?php } ?>

	<!-- Page -->
	<div class="page">

		<div>
			<!-- APP-HEADER1 -->
			<div class="main-header side-header sticky nav nav-item">
				<div class=" main-container container-fluid">
					<div class="main-header-left ">



						<div class="responsive-logo logo_painel">
							<a href="index.php" class="header-logo">
								<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" class="mobile-logo logo-1" alt="logo" style="width:90px !important">
										<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" class="mobile-logo dark-logo-1" alt="logo" style="width:90px !important">
							</a>
						</div>


						<div class="app-sidebar__toggle" data-bs-toggle="sidebar">
							<a id="btn_ocultar_menu" aria-label="Abrir menu lateral" class="open-toggle" href="javascript:void(0);"><i class="header-icon fe fe-align-left"></i></a>
							<a class="close-toggle" aria-label="Fechar menu lateral" href="javascript:void(0);"><i class="header-icon fe fe-x"></i></a>
						</div>
						<div class="logo-horizontal">
							<a href="index.php" class="header-logo">
								<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" class="mobile-logo logo-1" alt="logo">
								<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" class="mobile-logo dark-logo-1" alt="logo">
							</a>
						</div>
						<div class="main-header-center ms-4 d-sm-none d-md-none d-lg-block form-group">

						</div>
					</div>

					<!-- Adiiconar data -->
					<div class="ocultar_mobile ocultar_tablet">
						<?php
						$hora = date('H');

						$diaMes = date('d');
						$diaSemana = date('w');
						$mes = date('n') - 1;
						$ano = date('Y');

						$nomesDiasDaSemana = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];

						$nomeDosMeses = ['Janeiro', 'Fevereiro', 'março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];

						$dataFormatada = $nomesDiasDaSemana[$diaSemana] . ', ' . $diaMes . ' de ' . $nomeDosMeses[$mes] . ' de ' . $ano;

						if ($hora < 12 && $hora >= 6)
							$saudacao = "Bom Dia";

						if ($hora >= 12 && $hora < 18)
							$saudacao = "Boa Tarde";

						if ($hora >= 18 && $hora <= 23)
							$saudacao = "Boa Noite";
						if ($hora < 6 && $hora >= 0)
							$saudacao = "Boa madrugada";

						$primeiroNome = substr($nome_usuario, 0, strpos($nome_usuario, ' '));


						?>
						<div style="font-size: 15px; color: #253858">
							<?php echo $saudacao . ' <b>' . $primeiroNome ?>
						</div>

					</div>

					<!-- Fim da data -->
					<div class="main-header-right">

						<div class="mb-0 navbar navbar-expand-lg navbar-nav-right responsive-navbar navbar-dark p-0">
							<div class="" id="navbarSupportedContent-4">
								<ul class="nav nav-item header-icons navbar-nav-right ms-auto">

									<li class="dropdown nav-item" style="opacity: 0">
										------------
									</li>


									<?php
										$hvDeliveryPainelStatusTxt_9xK = 'ABERTO';
										$hvDeliveryPainelStatusCor_9xK = '#10b981';
										$hvDeliveryPainelStatusIcone_9xK = 'fa-circle-check';

										if (@$pausar_delivery == 'Sim') {

											$hvDeliveryPainelStatusTxt_9xK = 'PAUSADO';
											$hvDeliveryPainelStatusCor_9xK = '#f59e0b';
											$hvDeliveryPainelStatusIcone_9xK = 'fa-circle-pause';

										} else if (@$status_estabelecimento == 'Fechado') {

											$hvDeliveryPainelStatusTxt_9xK = 'FECHADO';
											$hvDeliveryPainelStatusCor_9xK = '#ef4444';
											$hvDeliveryPainelStatusIcone_9xK = 'fa-circle-xmark';

										} else {

											$hvDeliveryPainelData_9xK = date('Y-m-d');
											$hvDeliveryPainelDias_9xK = array("Domingo", "Segunda-Feira", "Terça-Feira", "Quarta-Feira", "Quinta-Feira", "Sexta-Feira", "Sábado");
											$hvDeliveryPainelDiaNum_9xK = date('w', strtotime($hvDeliveryPainelData_9xK));
											$hvDeliveryPainelDiaAtual_9xK = $hvDeliveryPainelDias_9xK[$hvDeliveryPainelDiaNum_9xK];

											$hvDeliveryPainelQueryDia_9xK = $pdo->query("SELECT * FROM dias WHERE dia = '$hvDeliveryPainelDiaAtual_9xK' and empresa = '$id_empresa'");
											$hvDeliveryPainelResDia_9xK = $hvDeliveryPainelQueryDia_9xK->fetchAll(PDO::FETCH_ASSOC);

											if (@count($hvDeliveryPainelResDia_9xK) > 0) {

												$hvDeliveryPainelStatusTxt_9xK = 'FECHADO';
												$hvDeliveryPainelStatusCor_9xK = '#ef4444';
												$hvDeliveryPainelStatusIcone_9xK = 'fa-circle-xmark';

											} else {

												$hvDeliveryPainelStart_9xK = strtotime(date('Y-m-d') . ' ' . $horario_abertura);
												$hvDeliveryPainelEnd_9xK = strtotime(date('Y-m-d') . ' ' . $horario_fechamento);
												$hvDeliveryPainelNow_9xK = time();

												$hvDeliveryPainelAbertoAgora_9xK = false;

												if ($hvDeliveryPainelEnd_9xK < $hvDeliveryPainelStart_9xK) {
													if ($hvDeliveryPainelNow_9xK > $hvDeliveryPainelStart_9xK || $hvDeliveryPainelNow_9xK < $hvDeliveryPainelEnd_9xK) {
														$hvDeliveryPainelAbertoAgora_9xK = true;
													}
												} else {
													if ($hvDeliveryPainelStart_9xK <= $hvDeliveryPainelNow_9xK && $hvDeliveryPainelNow_9xK <= $hvDeliveryPainelEnd_9xK) {
														$hvDeliveryPainelAbertoAgora_9xK = true;
													}
												}

												if (!$hvDeliveryPainelAbertoAgora_9xK) {
													$hvDeliveryPainelStatusTxt_9xK = 'FECHADO';
													$hvDeliveryPainelStatusCor_9xK = '#ef4444';
													$hvDeliveryPainelStatusIcone_9xK = 'fa-circle-xmark';
												}
											}
										}
										?>


										<li class="dropdown nav-item ocultar_mobile" style="margin-right:6px;">
											<a href="pedidos" class="nav-link" title="Status do Delivery" style="padding:0;">
												<span style="
													background: <?php echo $hvDeliveryPainelStatusCor_9xK ?>;
													color:#fff;
													font-size:10px;
													font-weight:600;
													padding:3px 7px;
													border-radius:12px;
													display:inline-flex;
													align-items:center;
													gap:3px;
													line-height:1;
												">
													<i class="fa-solid <?php echo $hvDeliveryPainelStatusIcone_9xK ?>" style="font-size:9px;"></i>
													<?php echo $hvDeliveryPainelStatusTxt_9xK ?>
												</span>
											</a>
										</li>



									<li class="dropdown nav-item ocultar_mobile">
										<a class="new nav-link theme-layout nav-link-bg layout-setting">
											<span class="dark-layout"><svg xmlns="http://www.w3.org/2000/svg" class="header-icon-svgs"
													width="24" height="24" viewBox="0 0 24 24">
													<path
														d="M20.742 13.045a8.088 8.088 0 0 1-2.077.271c-2.135 0-4.14-.83-5.646-2.336a8.025 8.025 0 0 1-2.064-7.723A1 1 0 0 0 9.73 2.034a10.014 10.014 0 0 0-4.489 2.582c-3.898 3.898-3.898 10.243 0 14.143a9.937 9.937 0 0 0 7.072 2.93 9.93 9.93 0 0 0 7.07-2.929 10.007 10.007 0 0 0 2.583-4.491 1.001 1.001 0 0 0-1.224-1.224zm-2.772 4.301a7.947 7.947 0 0 1-5.656 2.343 7.953 7.953 0 0 1-5.658-2.344c-3.118-3.119-3.118-8.195 0-11.314a7.923 7.923 0 0 1 2.06-1.483 10.027 10.027 0 0 0 2.89 7.848 9.972 9.972 0 0 0 7.848 2.891 8.036 8.036 0 0 1-1.484 2.059z" />
												</svg></span>
											<span class="light-layout"><svg xmlns="http://www.w3.org/2000/svg" class="header-icon-svgs"
													width="24" height="24" viewBox="0 0 24 24">
													<path
														d="M6.993 12c0 2.761 2.246 5.007 5.007 5.007s5.007-2.246 5.007-5.007S14.761 6.993 12 6.993 6.993 9.239 6.993 12zM12 8.993c1.658 0 3.007 1.349 3.007 3.007S13.658 15.007 12 15.007 8.993 13.658 8.993 12 10.342 8.993 12 8.993zM10.998 19h2v3h-2zm0-17h2v3h-2zm-9 9h3v2h-3zm17 0h3v2h-3zM4.219 18.363l2.12-2.122 1.415 1.414-2.12 2.122zM16.24 6.344l2.122-2.122 1.414 1.414-2.122 2.122zM6.342 7.759 4.22 5.637l1.415-1.414 2.12 2.122zm13.434 10.605-1.414 1.414-2.122-2.122 1.414-1.414z" />
												</svg></span>
										</a>
									</li>




									<li class="dropdown nav-item  main-header-message <?php echo $pedidos ?>">
										<?php
										$query = $pdo->query("SELECT * FROM vendas where data = CurDate() and status = 'Iniciado'  and empresa = '$id_empresa' ");
										$res = $query->fetchAll(PDO::FETCH_ASSOC);
										$total_reg = @count($res);
										if ($total_reg > 1) {
											$texto_pedidos = $total_reg . ' Novo Pedidos!';
										} else if ($total_reg == 1) {
											$texto_pedidos = $total_reg . ' Novo Pedido!';
										} else {
											$texto_pedidos = 'Nenhum Pedidos!';
										}
										?>



										<a class="new nav-link" data-bs-toggle="dropdown" href="javascript:void(0);">
											<small><i class="fa fa-cutlery" style="color:#253858;"></i></small>
											<span class="badge  header-badge" style="background: #FFA200"
												id="total-dos-pedidos"><?php echo $total_reg ?></span>
										</a>



										<div class="dropdown-menu">
											<div class="menu-header-content text-start border-bottom">
												<div class="d-flex">
													<h6 class="dropdown-title mb-1 tx-15 font-weight-semibold"><?php echo $texto_pedidos ?></h6>

												</div>

											</div>
											<div class="main-message-list chat-scroll">

												<?php
												$query = $pdo->query("SELECT * FROM vendas where data = CurDate() and status = 'Iniciado'  and empresa = '$id_empresa' order by id desc limit 6");
												$res = $query->fetchAll(PDO::FETCH_ASSOC);
												$total_reg = @count($res);
												for ($i = 0; $i < $total_reg; $i++) {
													foreach ($res[$i] as $key => $value) {
													}
													$id = $res[$i]['id'];
													$cliente = $res[$i]['cliente'];
													$valor = $res[$i]['valor'];
													$valorF = number_format($valor, 2, ',', '.');
													$entrega = $res[$i]['entrega'];

													$query2 = $pdo->query("SELECT * FROM clientes where id = '$cliente'");
													$res2 = $query2->fetchAll(PDO::FETCH_ASSOC);
													$total_reg2 = @count($res2);
													if ($total_reg2 > 0) {
														$nome_cliente = $res2[0]['nome'];
													} else {
														$nome_cliente = 'Nenhum!';
													}
												?>

													<a href="pedidos" class="dropdown-item d-flex border-bottom">
														<div class="wd-90p">
															<div class="d-flex">
																<span><b>Pedido (<?php echo $id ?>)</b>/ <span style="color:green !important">Valor:
																		<?php echo $valorF ?></span></span>
															</div>
															<span style="font-size: 13px"><b>Cliente:</b> <?php echo $nome_cliente ?></span><br>
															<span style="font-size: 11px; color: blue;"><?php echo $entrega ?></span>
														</div>
													</a>

												<?php } ?>


											</div>
											<div class="text-center dropdown-footer">
												<a class="btn btn-primary btn-sm btn-block text-center" href="pedidos">Ir para os Pedidos</a>
											</div>
										</div>
									</li>





									<li class="dropdown nav-item  main-header-message <?php echo $receber ?>">

										<?php

										$query = $pdo->query("SELECT * from receber where vencimento < curDate() and pago != 'Sim'  and empresa = '$id_empresa' order by id asc");

										$res = $query->fetchAll(PDO::FETCH_ASSOC);
										$linhas = @count($res);
										?>

										<a class="new nav-link" data-bs-toggle="dropdown" href="javascript:void(0);">
											<small><i class="fa fa-dollar" style="color:#253858;"></i></small>
											<span class="badge  header-badge" style="background:green"><?php echo $linhas ?></span>
										</a>



										<div class="dropdown-menu">
											<div class="menu-header-content text-start border-bottom">
												<div class="d-flex">
													<h6 class="dropdown-title mb-1 tx-15 font-weight-semibold">Contas a Receber</h6>

												</div>
												<p class="dropdown-title-text subtext mb-0 op-6 pb-0 tx-12 "><?php echo $linhas ?> Contas
													Vencidas!</p>
											</div>

											<div class="main-message-list Notification-scroll">

												<?php

												$query = $pdo->query("SELECT * from receber where vencimento < curDate() and pago != 'Sim' and empresa = '$id_empresa' order by id asc");

												$res = $query->fetchAll(PDO::FETCH_ASSOC);
												$linhas = @count($res);
												for ($i = 0; $i < $linhas; $i++) {
													$valor = $res[$i]['valor'];
													$vencimento = $res[$i]['vencimento'];
													$valorF = @number_format($valor, 2, ',', '.');
													$vencimentoF = implode('/', array_reverse(@explode('-', $vencimento)));
												?>

													<a href="receber" class="dropdown-item d-flex border-bottom">

														<div class="wd-90p">
															<div class="d-flex">
																<h5 class="mb-0 name" style="color:green">R$ <?php echo $valorF ?></h5>
															</div>
															<p class="mb-0 desc"><?php echo $res[$i]['descricao'] ?> </p>
															<p class="time mb-0 text-start float-start ms-2"><?php echo $vencimentoF ?> </p>
														</div>
													</a>

												<?php } ?>


											</div>
											<div class="text-center dropdown-footer">
												<a class="btn btn-primary btn-sm btn-block text-center" href="receber">Ver Todas</a>
											</div>
										</div>
									</li>





									<li class="dropdown nav-item  main-header-message <?php echo $pagar ?>">
										<?php
										$query = $pdo->query("SELECT * from pagar where vencimento < curDate() and pago != 'Sim' and empresa = '$id_empresa' order by id asc");

										$res = $query->fetchAll(PDO::FETCH_ASSOC);
										$linhas = @count($res);
										?>


										<a class="new nav-link" data-bs-toggle="dropdown" href="javascript:void(0);">
											<small><i class="fa fa-dollar" style="color:#253858;"></i></small>
											<span class="badge  header-badge" style="background:red"><?php echo $linhas ?></span>
										</a>



										<div class="dropdown-menu">
											<div class="menu-header-content text-start border-bottom">
												<div class="d-flex">
													<h6 class="dropdown-title mb-1 tx-15 font-weight-semibold">Contas a Pagar</h6>

												</div>
												<p class="dropdown-title-text subtext mb-0 op-6 pb-0 tx-12 "><?php echo $linhas ?> Contas
													Vencidas!</p>
											</div>

											<div class="main-message-list Not-scroll">

												<?php

												$query = $pdo->query("SELECT * from pagar where vencimento < curDate() and pago != 'Sim' and empresa = '$id_empresa' order by id asc");

												$res = $query->fetchAll(PDO::FETCH_ASSOC);
												$linhas = @count($res);
												for ($i = 0; $i < $linhas; $i++) {
													$valor = $res[$i]['valor'];
													$valorF = @number_format($valor, 2, ',', '.');
													$vencimento = $res[$i]['vencimento'];
													$vencimentoF = implode('/', array_reverse(@explode('-', $vencimento)));
												?>

													<a href="pagar" class="dropdown-item d-flex border-bottom">

														<div class="wd-90p">
															<div class="d-flex">
																<h5 class="mb-0 name" style="color:red">R$ <?php echo $valorF ?></h5>
															</div>
															<p class="mb-0 desc"><?php echo $res[$i]['descricao'] ?> </p>
															<p class="time mb-0 text-start float-start ms-2"><?php echo $vencimentoF ?> </p>
														</div>
													</a>

												<?php } ?>


											</div>
											<div class="text-center dropdown-footer">
												<a class="btn btn-primary btn-sm btn-block text-center" href="pagar">Ver Todas</a>
											</div>
										</div>
									</li>



									<li class="nav-item full-screen fullscreen-button">
										<a class="new nav-link full-screen-link" href="javascript:void(0);"><svg
												xmlns="http://www.w3.org/2000/svg" class="header-icon-svgs" width="24" height="24"
												viewBox="0 0 24 24">
												<path d="M5 5h5V3H3v7h2zm5 14H5v-5H3v7h7zm11-5h-2v5h-5v2h7zm-2-4h2V3h-7v2h5z" />
											</svg></a>
									</li>

									<li class="dropdown main-profile-menu nav nav-item nav-link ps-lg-2">
										<a class="new nav-link profile-user d-flex" href="#" data-bs-toggle="dropdown"><img
												src="images/perfil/<?php echo $foto_usuario ?>"></a>
										<div class="dropdown-menu">
											<div class="menu-header-content p-3 border-bottom">
												<div class="d-flex wd-100p">
													<div class="main-img-user"><img src="images/perfil/<?php echo $foto_usuario ?>"></div>
													<div class="ms-3 my-auto">
														<h6 class="tx-15 font-weight-semibold mb-0"><?php echo $nome_usuario ?></h6><span
															class="dropdown-title-text subtext op-6  tx-12"><?php echo $nivel_usuario ?></span>
													</div>
												</div>
											</div>
											<a class="dropdown-item" href="" data-bs-target="#modalPerfil" data-bs-toggle="modal"><i
													class="fa fa-user"></i>Perfil</a>
											<span class="<?php echo $configuracoes ?>"><a class="dropdown-item " href=""
													data-bs-target="#modalConfig" data-bs-toggle="modal"><i class="fa fa-cogs "></i>
													Configurações</a>
											</span>


											<?php if($empresa_usuario == "" || $empresa_usuario == 0){ ?>
											<span ><a class="dropdown-item " href="../sas/"
													><i class="fa fa-hand-o-left "></i>
													Painel SAAS</a>
											</span>
										<?php } ?>

											<a class="dropdown-item" href="logout.php"><i class="fa fa-arrow-left"></i> Sair</a>
										</div>
									</li>
								</ul>
							</div>
						</div>

					</div>
				</div>
			</div> <!-- /APP-HEADER -->

			<!--APP-SIDEBAR-->
			<div class="sticky" style="z-index: 1000 !important">
				<aside class="app-sidebar">
					<div class="main-sidebar-header active">
						<a class="header-logo active" href="index.php">
							<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" class="main-logo  desktop-logo" alt="logo" >
							<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" class="main-logo  desktop-dark" alt="logo" >
							<img src="../img/<?php echo $icone_sistema ?>" class="main-logo  mobile-logo" alt="logo">
							<img src="../img/<?php echo $icone_sistema ?>" class="main-logo  mobile-dark" alt="logo">
						</a>
					</div>
					<div class="main-sidemenu">
						<div class="slide-left disabled" id="slide-left"><svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191"
								width="24" height="24" viewBox="0 0 24 24">
								<path d="M13.293 6.293 7.586 12l5.707 5.707 1.414-1.414L10.414 12l4.293-4.293z" />
							</svg></div>
						<ul class="side-menu">

							<li class="slide <?php echo @$home ?>">
								<a class="side-menu__item" href="index">
									<i class="fa fa-home text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Dashboard</span></a>
							</li>



							<li class="slide <?php echo @$pedidos ?>">
								<a class="side-menu__item" href="pedidos">
									<i class="fa fa-motorcycle text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Pedidos</span></a>
							</li>

							<li class="slide <?php echo @$pedidos_esteiras ?>">
								<a class="side-menu__item" href="pedidos_esteiras">
									<i class="fa fa-tasks text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Pedidos Esteira</span></a>
							</li>


							<li class="slide <?php echo @$menu_pedidos_locais ?> ">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);">
									<i class="fa fa-table text-white mt-1"></i>
									<span class="side-menu__label" style="margin-left: 15px">Pedidos Locais</span><i
										class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu">

									<li class="<?php echo @$pedidos_mesa ?>"><a class="slide-item pedidos-locais-link" href="pedidos_mesa"><span class="bc-local-count" id="bc-local-cozinha" aria-label="Pedidos ativos" hidden></span><i class="fa-solid fa-utensils" aria-hidden="true"></i><span>Pedidos Cozinha</span></a></li>

									<li class="<?php echo @$pedidos_bar ?>"><a class="slide-item pedidos-locais-link" href="pedidos_bar"><span class="bc-local-count" id="bc-local-bar" aria-label="Pedidos ativos" hidden></span><i class="fa-solid fa-martini-glass" aria-hidden="true"></i><span>Pedidos Bar</span></a></li>

									<li class="<?php echo @$pedidos_outros ?>"><a class="slide-item pedidos-locais-link" href="pedidos_outros"><span class="bc-local-count" id="bc-local-outro" aria-label="Pedidos ativos" hidden></span><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>Outros Locais</span></a></li>
									

								</ul>
							</li>

							

							<li class="slide <?php echo @$novo_pedido ?> <?php echo $recursos_pedidos_na_mesa ?>">
								<a class="side-menu__item" href="novo_pedido">
									<i class="fa-brands fa-palfed text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Pedido Mesas</span></a>
							</li>
							<li class="slide <?php echo @$mesas ?>"><a class="side-menu__item" href="mesas"><i class="fa-solid fa-table-cells text-white mt-1"></i><span class="side-menu__label" style="margin-left: 15px">Mesas</span></a></li>




							<li class="slide <?php echo @$pedido_site ?> <?php echo $recursos_pdv_balcao ?>">								
								<a class="side-menu__item" href="pdv">
									<i class="fa-solid fa-cart-plus text-white mt-1"></i>
									<span class="side-menu__label" style="margin-left: 15px">PDV</span>
								</a>
							</li>




							<li class="slide <?php echo @$caixas ?>">
								<a class="side-menu__item" href="caixas">
									<i class="fa fa-briefcase text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Caixas <?php echo $texto_caixa ?></span></a>
							</li>


							<li class="slide <?php echo @$menu_pessoas ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);">
									<i class="fa-solid fa-users text-white mt-1"></i>
									<span class="side-menu__label" style="margin-left: 15px">Pessoas</span><i
										class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu">

									<li class="<?php echo @$clientes ?>"><a class="slide-item bc-pessoas-link" href="clientes"><i class="fa-solid fa-address-card" aria-hidden="true"></i><span>Clientes</span></a></li>
									<li class="<?php echo @$usuarios ?>"><a class="slide-item bc-pessoas-link" href="usuarios"><i class="fa-solid fa-user-shield" aria-hidden="true"></i><span>Usuários</span></a></li>
									<li class="<?php echo @$funcionarios ?>"><a class="slide-item bc-pessoas-link" href="funcionarios"><i class="fa-solid fa-user-gear" aria-hidden="true"></i><span>Funcionários</span></a>
									</li>
									<li class="<?php echo @$fornecedores ?>"><a class="slide-item bc-pessoas-link" href="fornecedores"><i class="fa-solid fa-truck-field" aria-hidden="true"></i><span>Fornecedores</span></a>
									</li>
									<li class="<?php echo @$cargos ?>"><a class="slide-item bc-pessoas-link" href="cargos"><i class="fa-solid fa-id-badge" aria-hidden="true"></i><span>Cargos</span></a></li>

								</ul>
							</li>



							<!-- Configurações: rotas originais preservadas -->
							<li class="slide <?php echo @$menu_cadastros ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);"><i class="fa-solid fa-gear text-white mt-1"></i><span class="side-menu__label" style="margin-left: 15px">Configurações</span><i class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu">
									<li class="<?php echo @$bairros ?>"><a class="slide-item bc-config-link" href="bairros"><i class="fa-solid fa-map-location-dot me-2"></i>Bairros / Locais</a></li>
									<li class="<?php echo @$dias ?>"><a class="slide-item bc-config-link" href="dias"><i class="fa-solid fa-calendar-xmark me-2"></i>Dias Fechados</a></li>
									<?php if ($mostrar_acessos == 'Sim') { ?>
									<li class="<?php echo @$grupo_acessos ?>"><a class="slide-item bc-config-link" href="grupo_acessos"><i class="fa-solid fa-users-gear me-2"></i>Grupos de Acessos</a></li>
									<li class="<?php echo @$acessos ?>"><a class="slide-item bc-config-link" href="acessos"><i class="fa-solid fa-shield-halved me-2"></i>Acessos</a></li>
									<?php } ?>
								</ul>
							</li>
							<li class="slide <?php echo @$banner_rotativo ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);"><i class="fa-solid fa-book-open text-white mt-1"></i><span class="side-menu__label" style="margin-left: 15px">Cardápio Online</span><i class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu">
									<li class="<?php echo @$banner_rotativo ?>"><a class="slide-item bc-catalog-link" href="banner_rotativo"><i class="fa-solid fa-images me-2"></i>Banner Rotativo</a></li>
								</ul>
							</li>

							<li class="slide <?php echo @$menu_produtos ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);">
									<i class="fa fa-cutlery text-white mt-1"></i>
									<span class="side-menu__label" style="margin-left: 15px">Produtos</span><i
										class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu">
									<li class="<?php echo @$categorias ?>"><a class="slide-item bc-catalog-link" href="categorias"><i class="fa-solid fa-layer-group me-2"></i> Categorias</a></li>
									<li class="<?php echo @$produtos ?>"><a class="slide-item bc-catalog-link" href="produtos"><i class="fa-solid fa-box me-2"></i> Produtos</a></li>
									<li class="<?php echo @$adicionais ?>"><a class="slide-item bc-catalog-link" href="adicionais"><i class="fa-solid fa-circle-plus me-2"></i>Adicionais</a></li>
									<li class="<?php echo @$unidade_medida ?>"><a class="slide-item bc-catalog-link" href="unidade_medida"><i class="fa-solid fa-ruler me-2"></i>Unidades de Medida</a></li>

									</ul>
                            </li>
                            <?php if (($estoque ?? '') !== 'ocultar' || ($entradas ?? '') !== 'ocultar' || ($saidas ?? '') !== 'ocultar'): ?>
                            <li class="slide">
                                <a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);"><i class="fa-solid fa-warehouse text-white mt-1"></i><span class="side-menu__label" style="margin-left: 15px">Estoque</span><i class="angle fe fe-chevron-right"></i></a>
                                <ul class="slide-menu">
                                    <li class="<?php echo @$estoque ?>"><a class="slide-item bc-catalog-link" href="estoque"><i class="fa-solid fa-boxes-stacked me-2"></i> Visão Geral</a></li>
                                    <li class="<?php echo @$estoque ?>"><a class="slide-item bc-catalog-link" href="index.php?pagina=insumos"><i class="fa-solid fa-boxes-stacked me-2"></i> Insumos</a></li>
                                    <li class="<?php echo @$estoque ?>"><a class="slide-item bc-catalog-link" href="index.php?pagina=fichas_tecnicas"><i class="fa-solid fa-clipboard-list me-2"></i> Fichas Técnicas</a></li>
                                    <?php if (strtolower(trim((string)($config['url_site'] ?? ''))) === 'rainhadastapiocas'): ?>
                                    <li class="<?php echo @$estoque ?>"><a class="slide-item bc-catalog-link" href="index.php?pagina=producao_resolucoes"><i class="fa-solid fa-clipboard-list me-2"></i> Consumos e Perdas</a></li>
                                    <?php endif; ?>
									<li class="<?php echo @$entradas ?>"><a class="slide-item bc-catalog-link" href="entradas"><i class="fa-solid fa-arrow-right-to-bracket me-2"></i> Entradas</a></li>
									<li class="<?php echo @$saidas ?>"><a class="slide-item bc-catalog-link" href="saidas"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Saídas</a></li>
                                </ul>
                            </li>
                            <?php endif; ?>




							<!-- Compras: modulo independente, permissao e rota originais -->
							<li class="slide <?php echo @$compras ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);"><i class="fa-solid fa-basket-shopping text-white mt-1"></i><span class="side-menu__label" style="margin-left: 15px">Compras</span><i class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu bc-finance-menu">
									<li><a class="slide-item" href="compras"><i class="fa-solid fa-cart-shopping me-2"></i>Compras Realizadas</a></li>
									<li><a class="slide-item" href="index.php?pagina=compras_solicitacoes"><i class="fa-solid fa-clipboard-list me-2"></i>Solicitações de Compra</a></li>
									<li><a class="slide-item" href="index.php?pagina=compras_cotacoes"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Cotações de Fornecedores</a></li>
									<li><a class="slide-item" href="index.php?pagina=compras_pedidos"><i class="fa-solid fa-file-invoice me-2"></i>Pedidos de Compra</a></li>
<li><a class="slide-item" href="index.php?pagina=compras_insumos"><i class="fa-solid fa-box-open me-2"></i>Compras de Insumos</a></li>
<li><a class="slide-item" href="index.php?pagina=compras_devolucoes"><i class="fa-solid fa-rotate-left me-2"></i>Devoluções</a></li>
								</ul>
							</li>

							<li class="slide <?php echo @$menu_financeiro ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);">
									<i class="fa fa-dollar text-white mt-1"></i>
									<span class="side-menu__label" style="margin-left: 15px">Financeiro</span><i
										class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu bc-finance-menu">

									<li><a class="slide-item" href="index.php?pagina=visao_financeira"><i class="fa fa-line-chart me-1"></i> Visão Financeira</a></li>
									<!-- Auditoria Financeira: publicação 2026-11-19 -->
									<li><a class="slide-item" href="index.php?pagina=conciliacao_financeira"><i class="fa fa-check-square-o me-1"></i> Conciliação Financeira</a></li>
									<li><a class="slide-item" href="index.php?pagina=auditoria_financeira"><i class="fa fa-history me-1"></i> Auditoria Financeira</a></li>
									<li><a class="slide-item" href="index.php?pagina=gestao_caixas"><i class="fa fa-briefcase me-1"></i> Gestão de Caixas</a></li>
									<li class="<?php echo @$pagar ?> "><a class="slide-item" href="pagar"><i class="fa fa-file-text-o me-1" aria-hidden="true"></i> Contas a Pagar</a></li>

									<li class="<?php echo @$receber ?> "><a class="slide-item" href="receber"><i class="fa fa-money me-1" aria-hidden="true"></i> Contas a Receber</a></li>
									<li class="<?php echo @$formas_pgto ?>"><a class="slide-item" href="formas_pgto"><i class="fa-solid fa-credit-card me-2"></i>Formas de Pagamento</a></li>
									<li class="<?php echo @$frequencias ?>"><a class="slide-item" href="frequencias"><i class="fa-solid fa-repeat me-2"></i>Frequências</a></li>

									<li class="<?php echo @$vendas ?> "><a class="slide-item" href="vendas"><i class="fa fa-shopping-cart me-1" aria-hidden="true"></i> Vendas / Pedidos</a></li>


									<li class="<?php echo @$lista_pedidos_mesas ?> "><a class="slide-item" href="lista_pedidos_mesas"><i class="fa fa-list-alt me-1" aria-hidden="true"></i> Lista Pedidos Mesas</a></li>


									<li class="<?php echo @$comissoes ?> "><a class="slide-item" href="comissoes"><i class="fa fa-percent me-1" aria-hidden="true"></i> Lista de Comissões</a></li>

								</ul>
							</li>

							<li class="slide <?php echo @$relatorios ?>">
								<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);">
									<i class="fa fa-file-pdf text-white mt-1"></i>
									<span class="side-menu__label" style="margin-left: 15px">Relatórios</span><i
										class="angle fe fe-chevron-right"></i></a>
								<ul class="slide-menu">

									<li class="<?php echo @$rel_produtos ?>"><a target="_blank" class="slide-item"
											href="rel/produtos_class.php"> Rel Produtos</a></li>

									<li class="<?php echo @$rel_vendas ?>"><a class="slide-item" href=""
											data-bs-toggle="modal" data-bs-target="#RelVen"> Rel Vendas/Pedidos</a></li>


									<li class="<?php echo @$rel_financeiro ?>"><a class="slide-item" href=""
											data-bs-toggle="modal" data-bs-target="#modalRelFin"> Rel Financeiro</a></li>

									<li class="<?php echo @$rel_lucro ?>"><a class="slide-item" href=""
											data-bs-toggle="modal" data-bs-target="#modalRelLucro"> Rel Lucro</a></li>


									<li class="<?php echo @$rel_sintetico_despesas ?>"><a target="_blank"
											class="slide-item" href="" data-bs-toggle="modal" data-bs-target="#modalRelSinDesp"> Rel Sintético
											Desp</a>
									</li>

									<li class="<?php echo @$rel_sintetico_receber ?>"><a target="_blank"
											class="slide-item" href="" data-bs-toggle="modal" data-bs-target="#modalRelSinRec"> Rel Sintético
											Recb</a>
									</li>


									<li class="<?php echo @$rel_balanco ?>"><a class="slide-item"
											href="rel/balanco_anual_class.php" target="_blank"> Rel Balanço Anual</a></li>



								</ul>
							</li>


							<?php if($multi_empresas == 'Sim'){ ?>
							<li class="slide <?php echo @$mensalidades ?>">
								<a class="side-menu__item" href="mensalidades">
									<i class="fa fa-money text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Mensalidades Sistema</span></a>
							</li>



							<li class="slide">
								<a class="side-menu__item <?php echo @$chamados ?>" href="chamados">
									<i class="fa fa-phone-square text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Abertura Chamados</span></a>
							</li>


							<li class="slide">
								<a class="side-menu__item" href="tutoriais">
									<i class="fa fa-video text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Tutoriais</span></a>
							</li>

						<?php } ?>



							<li class="slide <?php echo @$tarefas ?>">
								<a class="side-menu__item" href="tarefas">
									<i class="fa fa-calendar text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Tarefas / Agenda</span></a>
							</li>

							<li class="slide <?php echo @$anotacoes ?>">
								<a class="side-menu__item" href="anotacoes">
									<i class="fa fa-file-signature text-white"></i>
									<span class="side-menu__label" style="margin-left: 15px">Anotações</span></a>
							</li>



										<li class="slide <?php echo @$minhas_comissoes ?>" >
									<a class="side-menu__item" href="minhas_comissoes">
										<i class="fa fa-usd text-white"></i>
										<span class="side-menu__label" style="margin-left: 15px">Minhas Comissões</span></a>
								</li>

								


										<li class="slide <?php echo @$marketing ?> <?php echo @$cupons ?> <?php echo @$grupos_disparos ?>">
											<a class="side-menu__item" data-bs-toggle="slide" href="javascript:void(0);"><i class="fa-solid fa-bullhorn text-white mt-1"></i><span class="side-menu__label" style="margin-left: 15px">Marketing</span><i class="angle fe fe-chevron-right"></i></a>
											<ul class="slide-menu">
												<li class="<?php echo @$marketing ?> <?php echo $recursos_marketing_whats ?>"><a class="slide-item bc-config-link" href="marketing"><i class="fa-solid fa-comment-dots me-2"></i>Disparos</a></li>
												<li class="<?php echo @$cupons ?>"><a class="slide-item bc-config-link" href="cupons"><i class="fa-solid fa-ticket me-2"></i>Cupons de Desconto</a></li>
												<li class="<?php echo @$grupos_disparos ?>"><a class="slide-item bc-config-link" href="grupos_disparos"><i class="fa-solid fa-layer-group me-2"></i>Grupos de Disparo</a></li>
											</ul>
										</li>

								<?php if($api_whatsapp == 'menuia'){ ?>
								<li class="slide <?php echo @$dispositivos ?>" >
									<a class="side-menu__item" href="dispositivos">
										<i class="fa fa-phone text-white"></i>
										<span class="side-menu__label" style="margin-left: 15px">Dispositivos</span></a>
								</li>
							<?php } ?>


						</ul>
						<div class="slide-right" id="slide-right"><svg xmlns="http://www.w3.org/2000/svg" fill="#7b8191" width="24"
								height="24" viewBox="0 0 24 24">
								<path d="M10.707 17.707 16.414 12l-5.707-5.707-1.414 1.414L13.586 12l-4.293 4.293z" />
							</svg></div>
					</div>
				</aside>
			</div> <!--/APP-SIDEBAR-->
		</div>

		<!-- MAIN-CONTENT -->
		<div class="main-content app-content">

			<!-- container -->
			<div class="main-container container-fluid ">

				<?php
				//Classe para ocultar mobile
				if ($ocultar_mobile == 'Sim') { ?>
					<style type="text/css">
						@media only screen and (max-width: 700px) {
							.ocultar_mobile_app {
								display: none;
							}
						}
					</style>
				<?php } ?>


				<?php
				echo "<script>localStorage.setItem('pagina', '$pagina')</script>";
				require_once('paginas/' . $pagina . '.php');
				?>


			</div>
			<!-- Container closed -->
		</div>
		<!-- MAIN-CONTENT CLOSED -->




		<!--######################## RODAPÉ ###########################-->
		<div class="main-footer">
			<div class="container-fluid pt-0 ht-100p">
				Copyright © <?php echo date('Y'); ?> <strong>Bora Comanda</strong> — Seu pedido, mais fácil! Todos os direitos reservados.
			</div>
		</div>
		<!--######################## FIM RODAPÉ ###########################-->

	</div>
	<!-- End Page -->

	<!-- BUYNOW-MODAL -->



	<a href="#top" id="back-to-top"><i class="las la-arrow-up"></i></a>


	<!-- GRAFICOS -->
	<script src="../assets/plugins/chart.js/Chart.bundle.min.js"></script>
	<script src="../assets/js/apexcharts.js"></script>

	<!--INTERNAL  INDEX JS -->
	<script src="../assets/js/index.js"></script>



	<script src="../assets/plugins/jquery/jquery.min.js"></script>
	<script src="../assets/plugins/bootstrap/js/popper.min.js"></script>
	<script src="../assets/plugins/bootstrap/js/bootstrap.min.js"></script>
	<script src="../assets/plugins/moment/moment.js"></script>
	<script src="../assets/plugins/perfect-scrollbar/perfect-scrollbar.min.js"></script>
	<script src="../assets/plugins/perfect-scrollbar/p-scroll.js"></script>
	<script src="../assets/js/eva-icons.min.js"></script>
	<script src="../assets/plugins/side-menu/sidemenu.js"></script>
	<script src="../assets/js/sticky.js"></script>
	<script src="../assets/plugins/sidebar/sidebar.js"></script>
	<script src="../assets/plugins/sidebar/sidebar-custom.js"></script>


	<!-- INTERNAL DATA TABLES -->
	<script src="../assets/plugins/datatable/js/jquery.dataTables.min.js"></script>
	<script src="../assets/plugins/datatable/js/dataTables.bootstrap5.js"></script>
	<script src="../assets/plugins/datatable/js/dataTables.buttons.min.js"></script>
	<script src="../assets/plugins/datatable/js/buttons.bootstrap5.min.js"></script>
	<script src="../assets/plugins/datatable/js/jszip.min.js"></script>
	<script src="../assets/plugins/datatable/pdfmake/pdfmake.min.js"></script>
	<script src="../assets/plugins/datatable/pdfmake/vfs_fonts.js"></script>
	<script src="../assets/plugins/datatable/js/buttons.html5.min.js"></script>
	<script src="../assets/plugins/datatable/js/buttons.print.min.js"></script>
	<script src="../assets/plugins/datatable/js/buttons.colVis.min.js"></script>
	<script src="../assets/plugins/datatable/dataTables.responsive.min.js"></script>
	<script src="../assets/plugins/datatable/responsive.bootstrap5.min.js"></script>


	<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>


	<!-- POPOVER JS -->
	<script src="../assets/js/popover.js"></script>

	<script src="../assets/js/themecolor.js"></script>
	<script src="../assets/js/custom.js"></script>

	<!--INTERNAL  INDEX JS -->
	<script src="../assets/js/index.js"></script>





<?php if(empty($_SESSION['bc_frete_csrf'])) $_SESSION['bc_frete_csrf']=bin2hex(random_bytes(32)); ?>
<div id="bc-frete-alert" style="display:none;position:fixed;bottom:20px;right:16px;max-width:calc(100vw - 32px);z-index:1040;background:#fffaf5;border:1px solid #d7b5a0;border-radius:12px;padding:12px;box-shadow:0 4px 16px #0002;color:#4e2d20">
<a href="bairros" style="color:#914a29;font-weight:600"><i class="fa-solid fa-bell"></i> Frete sob consulta <span id="bc-frete-count"></span></a>
<button type="button" id="bc-frete-sound" aria-label="Ativar som de consultas" style="border:0;background:transparent;color:#914a29;margin-left:8px"><i class="fa-solid fa-volume-xmark"></i></button>
</div>
<script>
(function(){
const box=document.getElementById('bc-frete-alert'),count=document.getElementById('bc-frete-count'),sound=document.getElementById('bc-frete-sound');
let seen=new Set(),audio=null,busy=false,enabled=false;
sound.addEventListener('click',async function(){
try{if(!audio)audio=new (window.AudioContext||window.webkitAudioContext)();await audio.resume();enabled=!enabled;sound.innerHTML=enabled?'<i class="fa-solid fa-volume-high"></i>':'<i class="fa-solid fa-volume-xmark"></i>';sound.setAttribute('aria-label',enabled?'Silenciar consultas':'Ativar som de consultas');if(enabled)beep();}catch(e){}
});
function beep(){if(!enabled||!audio||audio.state!=='running')return;const o=audio.createOscillator(),g=audio.createGain();o.frequency.value=740;g.gain.value=.12;o.connect(g);g.connect(audio.destination);o.start();g.gain.exponentialRampToValueAtTime(.001,audio.currentTime+.45);o.stop(audio.currentTime+.5);}
async function poll(){if(busy)return;busy=true;try{
const res=await fetch('paginas/bairros/frete_consulta.php',{method:'POST',body:new URLSearchParams({acao:'alertas',csrf:<?= json_encode($_SESSION['bc_frete_csrf']) ?>})});
if(!res.ok){box.style.display='none';return;}
const data=await res.json(),ids=(data.ids||[]).map(String);if(ids.some(id=>!seen.has(id)))beep();seen=new Set(ids);count.textContent='('+ids.length+')';box.style.display='block';
}catch(e){}finally{busy=false;}}
poll();setInterval(poll,10000);
})();
</script>
</body>

</html>


<!-- Modal Perfil -->
<div class="modal fade" id="modalPerfil" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title">Alterar Dados</h4>
				<button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>

			<form id="form-perfil">
				<div class="modal-body">


					<div class="row">
						<div class="col-md-6 mb-3">
							<label>Nome</label>
							<input type="text" class="form-control" id="nome_perfil" name="nome" placeholder="Seu Nome"
								value="<?php echo @$nome_usuario ?>" required>
						</div>



						<div class="col-md-3 mb-3">
							<label>Telefone</label>
							<input type="text" class="form-control" id="telefone_perfil" name="telefone" placeholder="Seu Telefone"
								value="<?php echo @$telefone_usuario ?>" required>
						</div>

						<div class="col-md-3 mb-2">
							<label>Nascimento</label>
							<input type="date" class="form-control" id="data_nasc_perfil" name="data_nasc" placeholder=""
								value="<?php echo @$data_nasc_usuario ?>">
						</div>
					</div>


					<div class="row">

						<div class="col-md-6 mb-3">
							<label>Email</label>
							<input type="email" class="form-control" id="email_perfil" name="email" placeholder="Seu Nome"
								value="<?php echo @$email_usuario ?>" required>
						</div>


						<div class="col-md-3 mb-3">
							<label>Senha</label>
							<input type="password" class="form-control" id="senha_perfil" name="senha" placeholder="Senha"
								value="<?php echo @$senha_usuario ?>" required>
						</div>

						<div class="col-md-3 mb-3">
							<label>Confirmar Senha</label>
							<input type="password" class="form-control" id="conf_senha_perfil" name="conf_senha"
								placeholder="Confirmar Senha" value="" required>
						</div>


					</div>


					<div class="row">

						<div class="col-md-3 mb-2">
							<label>CEP</label>
							<input type="text" class="form-control" id="cep_perfil" name="cep" placeholder="CEP"
								onblur="pesquisacepperfil(this.value);" value="<?php echo @$cep_usuario ?>">
						</div>

						<div class="col-md-7 mb-2">
							<label>Rua</label>
							<input type="text" class="form-control" id="endereco_perfil" name="endereco" placeholder="Rua"
								value="<?php echo @$endereco_usuario ?>">
						</div>

						<div class="col-md-2 mb-2">
							<label>Número</label>
							<input type="text" class="form-control" id="numero_perfil" name="numero" placeholder="Número"
								value="<?php echo @$numero_usuario ?>">
						</div>
					</div>

					<div class="row">

						<div class="col-md-4 mb-2">
							<label>Complemento</label>
							<input type="text" class="form-control" id="complemento_perfil" name="complemento" placeholder="Bloco A AP 150" value="<?php echo @$complemento_usuario ?>">
						</div>

						<div class="col-md-4 mb-2">
							<label>Bairro</label>
							<input type="text" class="form-control" id="bairro_perfil" name="bairro" placeholder="Bairro"
								value="<?php echo @$bairro_usuario ?>">
						</div>

						<div class="col-md-4 mb-2">
							<label>Cidade</label>
							<input type="text" class="form-control" id="cidade_perfil" name="cidade" placeholder="Cidade"
								value="<?php echo @$cidade_usuario ?>">
						</div>



					</div>


					<div class="row">

						<div class="col-md-4 mb-2">
							<label>Estado</label>
							<select class="form-select" id="estado_perfil" name="estado" value="<?php echo @$estado_usuario ?>">
								<option value="">Selecionar</option>
								<option value="AC" <?php if ($estado_usuario == 'AC') { ?> selected <?php } ?>>Acre</option>
								<option value="AL" <?php if ($estado_usuario == 'AL') { ?> selected <?php } ?>>Alagoas</option>
								<option value="AP" <?php if ($estado_usuario == 'AP') { ?> selected <?php } ?>>Amapá</option>
								<option value="AM" <?php if ($estado_usuario == 'AM') { ?> selected <?php } ?>>Amazonas</option>
								<option value="BA" <?php if ($estado_usuario == 'BA') { ?> selected <?php } ?>>Bahia</option>
								<option value="CE" <?php if ($estado_usuario == 'CE') { ?> selected <?php } ?>>Ceará</option>
								<option value="DF" <?php if ($estado_usuario == 'DF') { ?> selected <?php } ?>>Distrito Federal</option>
								<option value="ES" <?php if ($estado_usuario == 'ES') { ?> selected <?php } ?>>Espírito Santo</option>
								<option value="GO" <?php if ($estado_usuario == 'MA') { ?> selected <?php } ?>>Goiás</option>
								<option value="MA" <?php if ($estado_usuario == 'AL') { ?> selected <?php } ?>>Maranhão</option>
								<option value="MT" <?php if ($estado_usuario == 'MT') { ?> selected <?php } ?>>Mato Grosso</option>
								<option value="MS" <?php if ($estado_usuario == 'MS') { ?> selected <?php } ?>>Mato Grosso do Sul</option>
								<option value="MG" <?php if ($estado_usuario == 'MG') { ?> selected <?php } ?>>Minas Gerais</option>
								<option value="PA" <?php if ($estado_usuario == 'PA') { ?> selected <?php } ?>>Pará</option>
								<option value="PB" <?php if ($estado_usuario == 'PB') { ?> selected <?php } ?>>Paraíba</option>
								<option value="PR" <?php if ($estado_usuario == 'PR') { ?> selected <?php } ?>>Paraná</option>
								<option value="PE" <?php if ($estado_usuario == 'PE') { ?> selected <?php } ?>>Pernambuco</option>
								<option value="PI" <?php if ($estado_usuario == 'PI') { ?> selected <?php } ?>>Piauí</option>
								<option value="RJ" <?php if ($estado_usuario == 'RJ') { ?> selected <?php } ?>>Rio de Janeiro</option>
								<option value="RN" <?php if ($estado_usuario == 'RN') { ?> selected <?php } ?>>Rio Grande do Norte
								</option>
								<option value="RS" <?php if ($estado_usuario == 'RS') { ?> selected <?php } ?>>Rio Grande do Sul</option>
								<option value="RO" <?php if ($estado_usuario == 'RO') { ?> selected <?php } ?>>Rondônia</option>
								<option value="RR" <?php if ($estado_usuario == 'RR') { ?> selected <?php } ?>>Roraima</option>
								<option value="SC" <?php if ($estado_usuario == 'SC') { ?> selected <?php } ?>>Santa Catarina</option>
								<option value="SP" <?php if ($estado_usuario == 'SP') { ?> selected <?php } ?>>São Paulo</option>
								<option value="SE" <?php if ($estado_usuario == 'SE') { ?> selected <?php } ?>>Sergipe</option>
								<option value="TO" <?php if ($estado_usuario == 'TO') { ?> selected <?php } ?>>Tocantins</option>
								<option value="EX" <?php if ($estado_usuario == 'EX') { ?> selected <?php } ?>>Estrangeiro</option>
							</select>
						</div>


						<div class="col-md-5 mb-3">
							<label>Foto</label>
							<input type="file" class="form-control" id="foto_perfil" name="foto" value="<?php echo @$foto_usuario ?>"
								onchange="carregarImgPerfil()">
						</div>

						<div class="col-md-3 mb-3">
							<img src="images/perfil/<?php echo $foto_usuario ?>" width="80px" id="target-usu">

						</div>


					</div>


					<input type="hidden" name="id_usuario" value="<?php echo @$id_usuario ?>">


					<br>
					<small>
						<div id="msg-perfil" align="center"></div>
					</small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary" id="btn_salvar_perfil">Salvar<i class="fa fa-check ms-2"></i></button>
					<button class="btn btn-primary" type="button" id="btn_carregando_peril" style="display: none">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
					</button>
				</div>
			</form>
		</div>
	</div>
</div>






<!-- Modal Config -->
<div class="modal fade" id="modalConfig" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-xl" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title">Alterar Configurações</h4>
				<button id="btn-fechar-config" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form id="form-config">
				<div class="modal-body">


					<div class="row mb-3">
						<div class="col-md-4">
							<label>Nome da Empresa</label>
							<input type="text" class="form-control" id="nome_sistema" name="nome_sistema"
								placeholder="Delivery Interativo" value="<?php echo @$nome_sistema ?>" required>
						</div>

						<div class="col-md-4">
							<label>Email Sistema</label>
							<input type="email" class="form-control" id="email_sistema" name="email_sistema"
								placeholder="Email do Sistema" value="<?php echo @$email_sistema ?>">
						</div>


						<div class="col-md-2">
							<label>Telefone Sistema</label>
							<input type="text" class="form-control" id="telefone_sistema" name="telefone_sistema"
								placeholder="Telefone do Sistema" value="<?php echo @$telefone_sistema ?>" required>
						</div>

						<div class="col-md-2">
							<label>Telefone Fixo</label>
							<input type="text" class="form-control" id="telefone_fixo" name="telefone_fixo"
								placeholder="Telefone Fixo" value="<?php echo @$telefone_fixo ?>">
						</div>

					</div>

					<div class="row">
						<div class="col-md-2">
							<label>CNPJ Sistema</label>
							<input type="text" class="form-control" id="cnpj_sistema" name="cnpj_sistema" placeholder="CNPJ"
								value="<?php echo @$cnpj_sistema ?>">
						</div>

						<div class="col-md-4">
							<label>Instagram</label>
							<input type="text" class="form-control" id="instagram_sistema" name="instagram_sistema"
								placeholder="Link do Instagram" value="<?php echo @$instagram_sistema ?>">
						</div>

						<div class="col-md-2">
							<label>Tipo Chave Pix</label>
							<select class="form-select" name="tipo_chave">
								<option value="CNPJ" <?php if (@$tipo_chave == 'CNPJ') { ?> selected <?php } ?>>CNPJ</option>
								<option value="CPF" <?php if (@$tipo_chave == 'CPF') { ?> selected <?php } ?>>CPF</option>
								<option value="Código" <?php if (@$tipo_chave == 'Código') { ?> selected <?php } ?>>Código</option>
								<option value="Telefone" <?php if (@$tipo_chave == 'Telefone') { ?> selected <?php } ?>>Telefone</option>
								<option value="Email" <?php if (@$tipo_chave == 'Email') { ?> selected <?php } ?>>Email</option>
							</select>
						</div>

						<div class="col-md-4">
							<label>Chave Pix</label>
							<input type="text" class="form-control" id="dados_pagamento" name="dados_pagamento"
								placeholder="Chave Pix" value="<?php echo @$dados_pagamento ?>">
						</div>

					</div>


					<div class="row mb-3">
						<div class="col-md-8">
							<label>Endereço <small>(Rua Número Bairro e Cidade)</small></label>
							<input type="text" class="form-control" id="endereco_sistema" name="endereco_sistema"
								placeholder="Rua X..." value="<?php echo @$endereco_sistema ?>">
						</div>

						<div class="col-md-2">
							<label>Multa Atraso Conta</label>
							<input type="text" class="form-control" id="multa_atraso" name="multa_atraso" placeholder="Valor em R$"
								value="<?php echo @$multa_atraso ?>">
						</div>

						<div class="col-md-2">
							<label>Júros Atraso Dia Conta</label>
							<input type="text" class="form-control" id="juros_atraso" name="juros_atraso" placeholder="Valor em %"
								value="<?php echo @$juros_atraso ?>">
						</div>




					</div>

					<div class="row">
						<div class="col-md-2">
							<label>Tipo Relatório</label>
							<select class="form-select" name="tipo_rel">
								<option value="PDF" <?php if (@$tipo_rel == 'PDF') { ?> selected <?php } ?>>PDF</option>
								<option value="HTML" <?php if (@$tipo_rel == 'HTML') { ?> selected <?php } ?>>HTML</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Previsão Entrega <small>Minutos</small></label>
							<input type="number" class="form-control" id="previsao_entrega" name="previsao_entrega"
								placeholder="Previsão Minutos" value="<?php echo @$previsao_entrega ?>" required>
						</div>

						<div class="col-md-2">
							<label>Abertura</label>
							<input type="time" name="horario_abertura" class="form-control" value="<?php echo @$horario_abertura ?>">
						</div>

						<div class="col-md-2">
							<label>Fechamento</label>
							<input type="time" name="horario_fechamento" class="form-control"
								value="<?php echo @$horario_fechamento ?>">
						</div>

						<div class="col-md-2">
							<label>Dias Limpar Banco</label>
							<input type="number" name="dias_apagar" id="dias_apagar" class="form-control"
								value="<?php echo @$dias_apagar ?>" placeholder="Dias">
						</div>

						<div class="col-md-2">
							<label>Mensagem Automática</label>
							<select class="form-select" name="mensagem_auto">
								<option <?php if (@$mensagem_auto == 'Sim') { ?> selected <?php } ?> value="Sim">Sim
								</option>
								<option <?php if (@$mensagem_auto == 'Não') { ?> selected <?php } ?> value="Não">Não
								</option>
							</select>
						</div>



					</div>

					<div class="row">

						<div class="col-md-2">
							<label>Mostrar Aberto</label>
							<select class="form-select" name="mostrar_aberto">
								<option value="Sim" <?php if (@$mostrar_aberto == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if (@$mostrar_aberto == 'Não') { ?> selected <?php } ?>>Não</option>

							</select>
						</div>

						<div class="col-md-10">
							<label>Texto Fechamento <small>Fora do Horário</small></label>
							<textarea maxlength="2000" name="texto_fechamento_horario" class="form-control" rows="5"
								placeholder="Texto que vai aparecer quando o cliente tentar fazer pedido fora do horário de funcionamento"><?php echo htmlspecialchars((string) (@$texto_fechamento_horario ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></textarea>
							<small class="text-muted">Até 2.000 caracteres. Para salvar textos maiores, a coluna do banco precisa ser do tipo TEXT.</small>
						</div>
					</div>

					<div class="row">

						<div class="col-md-2">
							<label>Estabelecimento</label>
							<select class="form-select" name="status_estabelecimento">
								<option value="Aberto" <?php if (@$status_estabelecimento == 'Aberto') { ?> selected <?php } ?>>Aberto
								</option>
								<option value="Fechado" <?php if (@$status_estabelecimento == 'Fechado') { ?> selected <?php } ?>>Fechado
								</option>
							</select>
						</div>


						<div class="col-md-10">
							<label>Texto Fechamento <small>(Imprevisto)</small></label>
							<input maxlength="255" type="text" name="texto_fechamento" class="form-control"
								value="<?php echo @$texto_fechamento ?>"
								placeholder="Caso marque a opção de Estabelecimento Fechado, coloque aqui o texto que deseja aparecer">
						</div>



					</div>

					<div class="row">


						<div class="col-md-2">
							<label>Fonte Comprovante</label>
							<input type="number" name="fonte_comprovante" id="fonte_comprovante" class="form-control"
								value="<?php echo @$fonte_comprovante ?>" placeholder="Tamanho Letra">
						</div>

						<div class="col-md-2">
							<label>Banner Rotativo</label>
							<select class="form-select" name="banner_rotativo">
								<option value="Sim" <?php if (@$banner_rotativo == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if (@$banner_rotativo == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Pedido Mínimo</label>
							<input type="text" name="pedido_minimo" id="pedido_minimo" class="form-control"
								value="<?php echo @$pedido_minimo ?>" placeholder="Valor Mínimo">
						</div>

						<div class="col-md-2">
							<label>Assinatura Recibo</label>
							<select name="assinatura_recibo" class="form-select">
								<option value="Sim" <?php if ($assinatura_recibo == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if ($assinatura_recibo == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>


						<div class="col-md-2">
							<label>Entrar Automáticamente</label>
							<select name="entrar_automatico" class="form-select">
								<option value="Sim" <?php if ($entrar_automatico == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if ($entrar_automatico == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Mostrar PreLoader</label>
							<select name="mostrar_preloader" class="form-select">
								<option value="Sim" <?php if ($mostrar_preloader == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if ($mostrar_preloader == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>



					</div>

					<div class="row">

						<div class="col-md-2">
							<label>Tipo de Frete</label>
							<select class="form-select" name="entrega_distancia">
								<option value="Sim" <?php if (@$entrega_distancia == 'Sim') { ?> selected <?php } ?>>Por Distância
								</option>
								<option value="Não" <?php if (@$entrega_distancia == 'Não') { ?> selected <?php } ?>>Local / Bairro
								</option>

							</select>
						</div>

						<div class="col-md-4">
							<label>Chave Api Maps</label>
							<input type="text" name="chave_api_maps" id="chave_api_maps" class="form-control"
								value="<?php echo @$chave_api_maps ?>" placeholder="Api Google Maps">
						</div>


						<div class="col-md-3">
							<label>Latitude Restaurante</label>
							<input type="text" name="latitude_rest" id="latitude_rest" class="form-control"
								value="<?php echo @$latitude_rest ?>" placeholder="Coordenadas Latitude">
						</div>


						<div class="col-md-3">
							<label>Longitude Restaurante</label>
							<input type="text" name="longitude_rest" id="longitude_rest" class="form-control"
								value="<?php echo @$longitude_rest ?>" placeholder="Coordenadas Longitude">
						</div>


					</div>

					<div class="row">
						<div class="col-md-3">
							<label>Distancia Máxima Entrega KM</label>
							<input type="number" name="distancia_entrega_km" id="distancia_entrega_km" class="form-control"
								value="<?php echo @$distancia_entrega_km ?>" placeholder="Entregar até x KM">
						</div>

						<div class="col-md-2">
							<label>Valor por KM</label>
							<input type="number" name="valor_km" id="valor_km" class="form-control" value="<?php echo @$valor_km ?>"
								placeholder="Valor cobrado por KM">
						</div>

						<div class="col-md-2">
							<label>Marca D'agua Rel</label>
							<select name="marca_dagua" class="form-select">
								<option value="Sim" <?php if ($marca_dagua == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if ($marca_dagua == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-3">
							<label>Impressão Automática</label>
							<select class="form-select" name="impressao_automatica">
								<option value="Site" <?php if (@$impressao_automatica == 'Site') { ?> selected <?php } ?>>Site (Pedidos)
								</option>
								<option value="Sim" <?php if (@$impressao_automatica == 'Sim') { ?> selected <?php } ?>>Sim
								</option>

								<option value="Não" <?php if (@$impressao_automatica == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Abert Obrigatória Caxa</label>
							<select name="abertura_caixa" class="form-select">
								<option value="Sim" <?php if ($abertura_caixa == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if ($abertura_caixa == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>


					</div>



					<div class="row mb-3">

						<div class="col-md-2" style="margin-top: -7px">
							<label>
								<div class="icones_mobile" class="dropdown" style="display: inline-block; ">
									<a title="Clique para ver as opções das apis" href="#" aria-expanded="false" aria-haspopup="true"
										data-bs-toggle="dropdown" class="dropdown"><i class="fa fa-info-circle text-primary"></i> </a>
									<div class="dropdown-menu tx-13" style="width:500px">
										<div class="dropdown-item-text" style="width:500px; background: #d3ffd6; box-shadow: rgba(0, 0, 0, 0.35) 0px 5px 15px;">
											<p>Integrei ao projeto 3 serviços de apis, estes serviços sáo terceirizados e tem custo adicional
												para utilização, segue abaixo site e contato dos 3. <br><br>

												<b>1 - (Menuia)</b> Diego (81)98976-9960 <br>
												<a href="https://chatbot.menuia.com/" target="_blank">https://chatbot.menuia.com/ </a>
												<br><br>

												<b>2 - (WordMensagens)</b> Bruno (44) 99986-3238 <br>
												<a href="http://wordmensagens.com.br/sistema/index.php"
													target="_blank">http://wordmensagens.com.br/sistema/index.php </a>
												<br><br>

												<b>3 - (NewTek)</b> Nando Silva (21) 99998-8666 <br>
												<a href="https://webapp.newteksoft.com.br/" target="_blank">https://webapp.newteksoft.com.br/
												</a>
												<br><br>

												<b>4 - (Evolution)</b> <br>
												<a href="" target="_blank">Aplicação da Evolution
												</a>
												<br><br>

											</p>

										</div>
									</div>
								</div>

								Api Whatsapp <a href="#" onclick="testarApi()" title="Testar disparo Api"><i
										class="fa-brands fa-whatsapp text-verde"></i></a>
							</label>
							<select onchange="habilitarUrl()" name="api_whatsapp" id="api_whatsapp" class="form-select">
								<option value="Não" <?php if ($api_whatsapp == 'Não') { ?> selected <?php } ?>>Não</option>

								<option value="evolution" <?php if ($api_whatsapp == 'evolution') { ?> selected <?php } ?>>Evolution</option>


								<option value="menuia" <?php if ($api_whatsapp == 'menuia') { ?> selected <?php } ?>>Menuia</option>
								<option value="wm" <?php if ($api_whatsapp == 'wm') { ?> selected <?php } ?>>WordMensagens</option>
								<option value="newtek" <?php if ($api_whatsapp == 'newtek') { ?> selected <?php } ?>>NewTek</option>
								<option value="manual" <?php if ($api_whatsapp == 'manual') { ?> selected <?php } ?>>Envio Manual</option>


							</select>
						</div>


						<div class="col-md-3">
							<label>Token Whatsapp (appkey)</label>
							<input type="text" class="form-control" id="token_whatsapp" name="token_whatsapp"
								placeholder="Token ou App Key" value="<?php echo @$token_whatsapp ?>">
						</div>


						<div class="col-md-4">
							<label>Instância Whatsapp (authKey)</label>
							<input type="text" class="form-control" id="instancia_whatsapp" name="instancia_whatsapp"
								placeholder="Instância ou authKey" value="<?php echo @$instancia_whatsapp ?>">
						</div>

						<div id="url_da_evo" class="col-md-3">
							<label>Url da Evolution</label>
							<input type="text" class="form-control" id="url_evolution" name="url_evolution"
								placeholder="Url da Evolution" value="<?php echo @$url_evolution ?>">
						</div>


					</div>






					<div class="row">




						<div class="col-md-3">
							<label>Cobrar Mais Sabores</label>
							<select name="mais_sabores" class="form-select">
								<option value="Média" <?php if ($mais_sabores == 'Média') { ?> selected <?php } ?>>Média dos Valores
								</option>
								<option value="Maior Valor" <?php if ($mais_sabores == 'Maior Valor') { ?> selected <?php } ?>>Maior Valor
								</option>
							</select>
						</div>


						<div class="col-md-2">
							<label>Abrir Comprovante</label>
							<select name="abrir_comprovante" class="form-select">
								<option value="Sim" <?php if ($abrir_comprovante == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if ($abrir_comprovante == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Taxa Couvert R$</label>
							<input type="number" name="couvert" id="couvert" class="form-control" value="<?php echo @$couvert ?>"
								placeholder="Couvert se Houver">
						</div>

						<div class="col-md-3">
							<label>Atualizar Pedidos</label>
							<input type="number" name="tempo_atualizar" class="form-control" value="<?php echo @$tempo_atualizar ?>"
								placeholder="Tempo Segundos">
						</div>

						<div class="col-md-2">
							<label>Comissão Garcon %</label>
							<input type="number" name="comissao_garcon" id="comissao_garcon" class="form-control"
								value="<?php echo @$comissao_garcon ?>" placeholder="Comissão do Garçon">
						</div>



					</div>

					<div class="row">
						<div class="col-md-2">
							<label>Mostrar Acessos</label>
							<select class="form-select" name="mostrar_acessos">
								<option value="Sim" <?php if (@$mostrar_acessos == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if (@$mostrar_acessos == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-5">
							<label>API Mercado Pago (Apenas Acess Token)</label>
							<input type="text" class="form-control" id="api_merc" name="api_merc" placeholder="Access Token MP"
								value="<?php echo @$api_merc ?>" <?php if ($nivel_usuario == 'Administrador') {
																									} else { ?> readonly <?php } ?>>
						</div>

						<div class="col-md-2">
							<label>Dias Retorno</label>
							<input type="number" class="form-control" id="dias_retorno" name="dias_retorno" placeholder="Mensagem retorno cliente"
								value="<?php echo @$dias_retorno ?>">
						</div>

						<div class="col-md-3">
							<label>Link Mensagem Retorno</label>
							<input type="text" class="form-control" id="link_retorno" name="link_retorno" placeholder="Link na mensagem de retorno cliente"
								value="<?php echo @$link_retorno ?>" >
						</div>
					</div>

					<div class="row">
						<div class="col-md-12">
							<label>Mensagem Retorno Cliente <small>(Já virá no inicio um texto Olá (nome cliente), )</small></label>
							<input type="text" class="form-control" id="mensagem_retorno" name="mensagem_retorno" placeholder="Texto mensagem de retorno cliente"
								value="<?php echo @$mensagem_retorno ?>" >
						</div>
					</div>

					<div class="row">
						<div class="col-md-2">
							<label>Total Cartões Troca</label>
							<input type="number" name="total_cartoes" id="total_cartoes" class="form-control"
								value="<?php echo @$total_cartoes_config ?>" placeholder="Cartões para o cupom">
						</div>

						<div class="col-md-2">
							<label>Valor Cupom Troca</label>
							<input type="number" name="valor_cupom" id="valor_cupom" class="form-control"
								value="<?php echo @$valor_cupom_config ?>" placeholder="Valor do cupom">
						</div>


						<div class="col-md-2">
							<label>Taxa Extra R$</label>
							<input type="text" name="taxa_extra" id="taxa_extra" class="form-control"
								value="<?php echo @$taxa_extra ?>" placeholder="Valor da Taxa se Houver">
						</div>


						<div class="col-md-3">
							<label>Descrição Taxa</label>
							<input type="text" maxlength="100" name="titulo_taxa" id="titulo_taxa" class="form-control"
								value="<?php echo @$titulo_taxa ?>" placeholder="Ex: Embalagem, etc">
						</div>

						<div class="col-md-3">
							<label>Pedidos Delivery Monitor Cozinha </label>
							<select class="form-select" name="delivery_monitor">
								<option value="Não" <?php if (@$delivery_monitor == 'Não') { ?> selected <?php } ?>>Não</option>
								<option value="Sim" <?php if (@$delivery_monitor == 'Sim') { ?> selected <?php } ?>>Sim</option>
								
							</select>
						</div>

					</div>



					<div class="row">
						<div class="col-md-2">
							<label>Entrega Delivery</label>
							<select class="form-select" name="entrega_delivery">
								<option value="Sim" <?php if (@$entrega_delivery == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if (@$entrega_delivery == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Retirar Local</label>
							<select class="form-select" name="retirar_local">
								<option value="Sim" <?php if (@$retirar_local == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if (@$retirar_local == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>

						<div class="col-md-2">
							<label>Consumir Local</label>
							<select class="form-select" name="consumir_local">
								<option value="Sim" <?php if (@$consumir_local == 'Sim') { ?> selected <?php } ?>>Sim</option>
								<option value="Não" <?php if (@$consumir_local == 'Não') { ?> selected <?php } ?>>Não</option>
							</select>
						</div>


						<div class="col-md-3">
							<label>Somente Pix no Delivery </label>
							<select class="form-select" name="somente_pix_delivery">
								<option value="Não" <?php if (@$somente_pix_delivery == 'Não') { ?> selected <?php } ?>>Não</option>
								<option value="Sim" <?php if (@$somente_pix_delivery == 'Sim') { ?> selected <?php } ?>>Sim</option>
								
							</select>
						</div>


						<div class="col-md-3">
							<label>Impressão Automática Cozinha </label>
							<select class="form-select" name="impressao_cozinha">
								<option value="Não" <?php if (@$impressao_cozinha == 'Não') { ?> selected <?php } ?>>Não</option>
								<option value="Sim" <?php if (@$impressao_cozinha == 'Sim') { ?> selected <?php } ?>>Sim</option>
								
							</select>
						</div>

					</div>



					<div class="row mb-3">
						<div class="col-md-3">
							<label>Pedidos do PDV na tela Delivery
								<div class="icones_mobile" class="dropdown" style="display: inline-block; ">
									<a title="Clique para ver as opções das apis" href="#" aria-expanded="false" aria-haspopup="true"
										data-bs-toggle="dropdown" class="dropdown"><i class="fa fa-info-circle text-primary"></i> </a>
									<div class="dropdown-menu tx-13" style="width:500px">
										<div class="dropdown-item-text" style="width:500px; background: #d3ffd6; box-shadow: rgba(0, 0, 0, 0.35) 0px 5px 15px;">
											<p>
												Se marcado como Sim, Quando uma venda for efetuada no PDV ela será recuperada em Pedidos e em Pedidos Esteira, onde geralmente só recuperamos os pedidos que vem do site delivery
											</p>

										</div>
									</div>
								</div>
							</label>
							<select class="form-select" name="pedidos_pdv_delivery">
								<option value="Não" <?php if (@$pedidos_pdv_delivery == 'Não') { ?> selected <?php } ?>>Não</option>
								<option value="Sim" <?php if (@$pedidos_pdv_delivery == 'Sim') { ?> selected <?php } ?>>Sim</option>
								
							</select>
						</div>



						<div class="col-md-5 mb-2  needs-validation was-validated">
							<label>Url Site <small><a target="_blank" href="<?php echo $url_sistema ?>site/<?php echo $url_site ?>" style="color:blue"><?php echo $url_sistema ?>site/<?php echo $url_site ?></a></small></label>
							<div class="input-group mb-3">								
								<div style="display: flex; align-items: center;">
								    <input type="text" value="<?php echo $url_sistema ?>site/" readonly
								        style="background: #eee; border: 1px solid #ccc; padding: 6px; width: 300px;">
								    <input type="text" class="form-control" name="url_site" id="url_site"
								        placeholder="empresa1, loja1, etc"
								        style="flex: 1; border-left: none;" value="<?php echo $url_site ?>">
								</div>
							</div>
						</div>


					</div>


					<br>



					<hr>

					<div class="row mb-3">
						<div class="col-md-5">
							<label>QR Code Pix fixo (PNG, JPG ou WEBP)</label>
							<input class="form-control" type="file" name="qrcode-pix" id="qrcode-pix" accept="image/png,image/jpeg,image/webp">
							<small class="text-muted">Envie a imagem do QR Code Pix da sua empresa. Ela será exibida quando o cliente escolher Pix.</small>
						</div>
						<div class="col-md-3">
							<?php
							$arquivos_qrcode_pix = glob(__DIR__ . '/../img/qrcode_pix_' . (int)$id_empresa . '.*');
							if (!empty($arquivos_qrcode_pix)) {
								$preview_qrcode_pix = '../img/' . basename($arquivos_qrcode_pix[0]);
								echo '<img src="' . htmlspecialchars($preview_qrcode_pix, ENT_QUOTES, 'UTF-8') . '?v=' . filemtime($arquivos_qrcode_pix[0]) . '" style="max-width:140px;max-height:140px;object-fit:contain" alt="QR Code Pix cadastrado">';
							} else {
								echo '<small class="text-muted">Nenhum QR Code cadastrado.</small>';
							}
							?>
						</div>
					</div>

					<div class="row mb-3">
						<div class="col-md-4">
							<div class="form-group">
								<label>Logo (*PNG)<small>(Logo Escura)</small></label>
								<input class="form-control" type="file" name="foto-logo" onChange="carregarImgLogo();" id="foto-logo">
							</div>
						</div>
						<div class="col-md-2">
							<div id="divImg">
								<img src="../img/<?php echo $logo_sistema ?>" width="80px" id="target-logo">
							</div>
						</div>


						<div class="col-md-4">
							<div class="form-group">
								<label>Ícone (*Png)</label>
								<input class="form-control" type="file" name="foto-icone" onChange="carregarImgIcone();"
									id="foto-icone">
							</div>
						</div>
						<div class="col-md-2">
							<div id="divImg">
								<img src="../img/<?php echo $icone_sistema ?>" width="50px" id="target-icone">
							</div>
						</div>


					</div>




					<div class="row mb-3">
						<div class="col-md-4">
							<div class="form-group">
								<label>Logo Relatório (*Jpg)</label>
								<input class="form-control" type="file" name="foto-logo-rel" onChange="carregarImgLogoRel();"
									id="foto-logo-rel">
							</div>
						</div>
						<div class="col-md-2">
							<div id="divImg">
								<img src="../img/<?php echo @$logo_rel ?>" width="80px" id="target-logo-rel">
							</div>
						</div>




						<div class="col-md-4">
							<div class="form-group">
								<label>Logo Painél(*PNG)<small>(Logo Clara)</small></label>
								<input class="form-control" type="file" name="foto-painel" onChange="carregarImgPainel();"
									id="foto-painel">
							</div>
						</div>
						<div class="col-md-2">
							<div id="divImg">
								<img src="/media-delivery.php?tipo=logos&amp;arquivo=<?php echo rawurlencode($logo_painel) ?>&amp;v=<?php echo (int)(@filemtime(dirname(__DIR__,3)."/upload_delivery/logos/".basename($logo_painel)) ?: @filemtime(__DIR__."/../img/".basename($logo_painel))) ?>" width="80px" id="target-painel">
							</div>
						</div>


						<div class="col-md-4">
							<div class="form-group">
								<label>Assinatura (*Jpg)</label>
								<input class="form-control" type="file" name="assinatura_rel" onChange="carregarImgAssinatura();"
									id="assinatura_rel">
							</div>
						</div>
						<div class="col-md-2">
							<div id="divImg">
								<img src="../img/assinatura.jpg" width="80px" id="target-assinatura">
							</div>
						</div>



					</div>


					<br>
					<small>
						<div id="msg-config" align="center"></div>
					</small>
				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary" id="btn_salvar_config">Salvar<i class="fa fa-check ms-2"></i></button>
					<button class="btn btn-primary" type="button" id="btn_carregando_config" style="display: none">
						<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Carregando...
					</button>
				</div>
			</form>
		</div>
	</div>
</div>







<!-- Modal Rel Financeiro -->
<div class="modal fade ux-report-modal" id="modalRelFin" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Relatório Financeiro
					<smdll>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Fin', 'Fin')">
							<span style="color:#fff" id="tudo-Fin">Tudo</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_atual ?>', 'hoje-Fin', 'Fin')">
							<span style="color:blue" id="hoje-Fin">Hoje</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_mes ?>', 'mes-Fin', 'Fin')">
							<span style="color:#fff" id="mes-Fin">Mês</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_ano ?>', 'ano-Fin', 'Fin')">
							<span style="color:#fff" id="ano-Fin">Ano</span>
						</a>
						)
					</smdll>
				</h4>
				<button id="btn-fechar-config" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="POST" action="rel/financeiro_class.php" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-4">
							<label>Data Inicial</label>
							<input type="date" name="dataInicial" id="dataInicialRel-Fin" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-4">
							<label>Data Final</label>
							<input type="date" name="dataFinal" id="dataFinalRel-Fin" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-4">
							<label>Filtro Data</label>
							<select name="filtro_data" class="form-select">
								<option value="data_lanc">Data de Lançamento</option>
								<option value="vencimento">Data de Vencimento</option>
								<option value="data_pgto">Data de Pagamento</option>
							</select>
						</div>
					</div>


					<div class="row">
						<div class="col-md-4">
							<label>Entradas / Saídas</label>
							<select name="filtro_tipo" class="form-select">
								<option value="receber">Entradas / Ganhos</option>
								<option value="pagar">Saídas / Despesas</option>
							</select>
						</div>

						<div class="col-md-4">
							<label>Tipo Lançamento</label>
							<select name="filtro_lancamento" class="form-select">
								<option value="">Tudo</option>
								<option value="Conta">Ganhos / Despesas</option>
								<option value="Delivery">Delivery</option>
								<option value="Venda">Vendas</option>
								<option value="Balcão">Venda Balcão</option>
								<option value="Mesas">Venda Mesas</option>
								<option value="Comissão">Comissões</option>

							</select>
						</div>
						<div class="col-md-4">
							<label>Pendentes / Pago</label>
							<select name="filtro_pendentes" class="form-select">
								<option value="">Tudo</option>
								<option value="Não">Pendentes</option>
								<option value="Sim">Pago</option>
							</select>
						</div>
					</div>



				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar<i class="fa fa-check ms-2"></i></button>
				</div>
			</form>
		</div>
	</div>
</div>





<!-- Modal Rel Sintético Despesas -->
<div class="modal fade ux-report-modal" id="modalRelSinDesp" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Relatório Sintético Contas a Pagar
					<smdll>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Sim-Des', 'Sim-Des')">
							<span style="color:#fff" id="tudo-Sim-Des">Tudo</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_atual ?>', 'hoje-Sim-Des', 'Sim-Des')">
							<span style="color:red" id="hoje-Sim-Des">Hoje</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_mes ?>', 'mes-Sim-Des', 'Sim-Des')">
							<span style="color:#fff" id="mes-Sim-Des">Mês</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_ano ?>', 'ano-Sim-Des', 'Sim-Des')">
							<span style="color:#fff" id="ano-Sim-Des">Ano</span>
						</a>
						)
					</smdll>
				</h4>
				<button id="btn-fechar-config" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="POST" action="rel/sintetico_class.php" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-4">
							<label>Data Inicial</label>
							<input type="date" name="dataInicial" id="dataInicialRel-Sim-Des" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-4">
							<label>Data Final</label>
							<input type="date" name="dataFinal" id="dataFinalRel-Sim-Des" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-4">
							<label>Filtro Data</label>
							<select name="filtro_data" class="form-select">
								<option value="data_lanc">Data de Lançamento</option>
								<option value="vencimento">Data de Vencimento</option>
								<option value="data_pgto">Data de Pagamento</option>
							</select>
						</div>
					</div>


					<div class="row">


						<div class="col-md-4">
							<label>Tipo Filtro Contas</label>
							<select name="filtro_lancamento" class="form-select">
								<option value="fornecedor">Fornecedores</option>
								<option value="funcionario">Funcionário</option>

							</select>
						</div>
						<div class="col-md-4">
							<label>Pendentes / Pago</label>
							<select name="filtro_pendentes" class="form-select">
								<option value="">Tudo</option>
								<option value="Não">Pendentes</option>
								<option value="Sim">Pago</option>
							</select>
						</div>
					</div>



				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar<i class="fa fa-check ms-2"></i></button>
				</div>
			</form>
		</div>
	</div>
</div>








<!-- Modal Rel Sintético Recebimentos -->
<div class="modal fade ux-report-modal" id="modalRelSinRec" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Relatório Sintético Recebimentos
					<smdll>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Sim-Rec', 'Sim-Rec')">
							<span style="color:#fff" id="tudo-Sim-Rec">Tudo</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_atual ?>', 'hoje-Sim-Rec', 'Sim-Rec')">
							<span style="color:red" id="hoje-Sim-Rec">Hoje</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_mes ?>', 'mes-Sim-Rec', 'Sim-Rec')">
							<span style="color:#fff" id="mes-Sim-Rec">Mês</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_ano ?>', 'ano-Sim-Rec', 'Sim-Rec')">
							<span style="color:#fff" id="ano-Sim-Rec">Ano</span>
						</a>
						)
					</smdll>
				</h4>
				<button id="btn-fechar-config" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="POST" action="rel/sintetico_recebimentos_class.php" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-4">
							<label>Data Inicial</label>
							<input type="date" name="dataInicial" id="dataInicialRel-Sim-Rec" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-4">
							<label>Data Final</label>
							<input type="date" name="dataFinal" id="dataFinalRel-Sim-Rec" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-4">
							<label>Filtro Data</label>
							<select name="filtro_data" class="form-select">
								<option value="data_lanc">Data de Lançamento</option>
								<option value="vencimento">Data de Vencimento</option>
								<option value="data_pgto">Data de Pagamento</option>
							</select>
						</div>
					</div>


					<div class="row">


						<div class="col-md-4">
							<label>Tipo Filtro Contas</label>
							<select name="filtro_lancamento" class="form-select">
								<option value="cliente">Clientes</option>

							</select>
						</div>
						<div class="col-md-4">
							<label>Pendentes / Pago</label>
							<select name="filtro_pendentes" class="form-select">
								<option value="">Tudo</option>
								<option value="Não">Pendentes</option>
								<option value="Sim">Pago</option>
							</select>
						</div>
					</div>



				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar<i class="fa fa-check ms-2"></i></button>
				</div>
			</form>
		</div>
	</div>
</div>


<!-- Modal Rel Lucro -->
<div class="modal fade ux-report-modal" id="modalRelLucro" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog ">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Relatório de Lucro
					<small>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Luc', 'Luc')">
							<span style="color:#fff" id="tudo-Luc">Tudo</span>
						</a> /
						<a href="#" style="color:blue" onclick="datas('<?php echo $data_atual ?>', 'hoje-Luc', 'Luc')">
							<span id="hoje-Luc">Hoje</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_mes ?>', 'mes-Luc', 'Luc')">
							<span style="color:#fff" id="mes-Luc">Mês</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_ano ?>', 'ano-Luc', 'Luc')">
							<span style="color:#fff" id="ano-Luc">Ano</span>
						</a>
						)</small>
				</h4>
				<button id="btn-fechar-rel" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="POST" action="rel/lucro_class.php" target="_blank">
				<div class="modal-body">
					<div class="row">
						<div class="col-md-6 col-6">
							<label>Data Inicial</label>
							<input type="date" name="dataInicial" id="dataInicialRel-Luc" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>

						<div class="col-md-6 col-6">
							<label>Data Final</label>
							<input type="date" name="dataFinal" id="dataFinalRel-Luc" class="form-control"
								value="<?php echo $data_atual ?>">
						</div>


					</div>


				</div>
				<div class="modal-footer">
					<button type="submit" class="btn btn-primary">Gerar<i class="fa fa-check ms-2"></i></button>
				</div>
			</form>
		</div>
	</div>
</div>




<!-- Modal Rel Vendas -->
<div class="modal fade ux-report-modal" id="RelVen" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<div class="modal-header bg-primary text-white">
				<h4 class="modal-title" id="exampleModalLabel">Relatório de Vendas
					<smdll>(
						<a href="#" onclick="datas('1980-01-01', 'tudo-Ven', 'Ven')">
							<span style="color:#fff" id="tudo-Ven">Tudo</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_atual ?>', 'hoje-Ven', 'Ven')">
							<span style="color:blue" id="hoje-Ven">Hoje</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_mes ?>', 'mes-Ven', 'Ven')">
							<span style="color:#fff" id="mes-Ven">Mês</span>
						</a> /
						<a href="#" onclick="datas('<?php echo $data_inicio_ano ?>', 'ano-Ven', 'Ven')">
							<span style="color:#fff" id="ano-Ven">Ano</span>
						</a>
						)
					</smdll>
				</h4>
				<button id="btn-fechar-config" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
						class="text-white" aria-hidden="true">&times;</span></button>
			</div>
			<form method="post" action="rel/rel_vendas_class.php" target="_blank">
				<div class="modal-body">

					<div class="row">
						<div class="col-md-3">
							<div class="form-group">
								<label>Data Inicial</label>
								<input type="date" class="form-control" name="dataInicial" id="dataInicialRel-Ven"
									value="<?php echo $data_atual ?>" required>
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label>Data Final</label>
								<input type="date" class="form-control" name="dataFinal" id="dataFinalRel-Ven"
									value="<?php echo $data_atual ?>" required>
							</div>
						</div>


						<div class="col-md-3">
							<div class="form-group">
								<label>Hora Inicial</label>
								<input type="time" class="form-control" name="horaInicial" id=""
									value="" >
							</div>
						</div>
						<div class="col-md-3">
							<div class="form-group">
								<label>Hora Final</label>
								<input type="time" class="form-control" name="horaFinal" id=""
									value="" >
							</div>
						</div>



					</div>



					<div class="row">
						<div class="col-md-4">
							<div class="form-group">
								<label>Tipo</label>
								<select class="form-select" name="tipo" style="width:100%;">
									<option value="">Todas</option>
									<option value="Delivery">Delivery</option>
									<option value="Balcão">Balcão</option>
									<option value="Mesa">Mesa</option>
								</select>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Status</label>
								<select class="form-select" name="status" style="width:100%;">
									<option value="">Todas</option>
									<option value="Finalizado">Finalizadas</option>
									<option value="Cancelado">Canceladas</option>

								</select>
							</div>
						</div>
						<div class="col-md-4">
							<div class="form-group">
								<label>Forma PGTO</label>
								<select class="form-select" name="forma_pgto" style="width:100%;">
									<option value="">Todas</option>
									<option value="Dinheiro">Dinheiro</option>
									<option value="Pix">Pix</option>
									<option value="Cartão de Crédito">Cartão de Crédito</option>
									<option value="Cartão de Débito">Cartão de Débito</option>
								</select>
							</div>
						</div>



					</div>

					<input type="hidden" name="impressao" id="impressao">


				</div>

				<div class="modal-footer">
					<button onclick="$('#impressao').val('');" type="submit" class="btn btn-success">Gerar PDF<i class="fa fa-file-pdf-o ms-2"></i></button>

					<button onclick="$('#impressao').val('Sim');" type="submit" class="btn btn-primary">Impressora Térmica<i class="fa fa-print ms-2"></i></button>
				</div>
			</form>

		</div>
	</div>
</div>




<!-- SweetAlert JS -->
<script src="js/sweetalert2.all.min.js"></script>
<script src="js/sweetalert1.min.css"></script>
<script src="js/alertas.js"></script>

<!-- Alertas -->
<script src="../assets/plugins/sweet-alert/sweetalert.min.js"></script>
<script src="../assets/plugins/sweet-alert/jquery.sweet-alert.js"></script>


<!-- Mascaras JS -->
<script type="text/javascript" src="js/mascaras.js"></script>

<!-- Ajax para funcionar Mascaras JS -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.11/jquery.mask.min.js"></script>



<!-- CHAMAR O FORMULÁRIO DOS PEDIDOS DO BALCÃO -->
<script>
	function enviarFormulario() {
		var caixa_aberto = "<?= $caixa_esta_aberto ?>";
		var obrigatorio_caixa = "<?= $abertura_caixa ?>";
		var nivel_usuario = "<?= $nivel_usuario ?>";
		if(caixa_aberto != 'Sim' && obrigatorio_caixa == 'Sim' && nivel_usuario != 'Administrador'){
			alert("Não possui caixa Aberto, abra o caixa!");
			window.location="caixas";
			return;
		}
		document.getElementById("meuFormulario").submit();
	}
</script>

<script type="text/javascript">
	$(document).ready(function() {


		$('.sel2').select2({
			dropdownParent: $('#modalPerfil')
		});

		$('.sel3').select2({
			dropdownParent: $('#modalForm')
		});

		$('.sel30').select2({
			dropdownParent: $('#modalForm')
		});

		$('.sel31').select2({
			dropdownParent: $('#modalForm')
		});

		$('.sel32').select2({
			dropdownParent: $('#modalForm')
		});

		$('.sel33').select2({
			dropdownParent: $('#modalForm')
		});

		$('.sel34').select2({
			dropdownParent: $('#modalForm')
		});

		$('.sel35').select2({
			//dropdownParent: $('#modalForm')
		});

		$('#cep_perfil').mask('00000-000');



	});
</script>

<script type="text/javascript">
	const modalForm = document.getElementById('modalForm')
	const nome = document.getElementById('nome')

	modalForm.addEventListener('shown.bs.modal', () => {
		nome.focus()
	})
</script>


<script type="text/javascript">
	function carregarImgPerfil() {
		var target = document.getElementById('target-usu');
		var file = document.querySelector("#foto_perfil").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}
</script>





<script type="text/javascript">
	$("#form-perfil").submit(function() {

		event.preventDefault();
		var formData = new FormData(this);

		$('#btn_salvar_perfil').hide();
		$('#btn_carregando_perfil').show();

		$.ajax({
			url: "editar-perfil.php",
			type: 'POST',
			data: formData,

			success: function(mensagem) {
				$('#msg-perfil').text('');
				$('#msg-perfil').removeClass()
				if (mensagem.trim() == "Editado com Sucesso") {
					sucesso();
					$('#btn-fechar-perfil').click();
					location.reload();


				} else {

					$('#msg-perfil').addClass('text-danger')
					$('#msg-perfil').text(mensagem)
				}

				$('#btn_salvar_perfil').show();
				$('#btn_carregando_perfil').hide();


			},

			cache: false,
			contentType: false,
			processData: false,

		});

	});
</script>






<script type="text/javascript">
	$("#form-config").submit(function() {

		event.preventDefault();
		var formData = new FormData(this);

		$('#btn_salvar_config').hide();
		$('#btn_carregando_config').show();

		$.ajax({
			url: "editar-config.php",
			type: 'POST',
			data: formData,

			success: function(mensagem) {
				$('#msg-config').text('');
				$('#msg-config').removeClass()
				if (mensagem.trim() == "Editado com Sucesso") {
					sucesso();
					$('#btn-fechar-config').click();
					location.reload();


				} else {

					$('#msg-config').addClass('text-danger')
					$('#msg-config').text(mensagem)
				}

				$('#btn_salvar_config').show();
				$('#btn_carregando_config').hide();


			},

			cache: false,
			contentType: false,
			processData: false,

		});

	});
</script>





<script type="text/javascript">
	function carregarImgLogo() {
		var target = document.getElementById('target-logo');
		var file = document.querySelector("#foto-logo").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}
</script>





<script type="text/javascript">
	function carregarImgLogoRel() {
		var target = document.getElementById('target-logo-rel');
		var file = document.querySelector("#foto-logo-rel").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}
</script>





<script type="text/javascript">
	function carregarImgIcone() {
		var target = document.getElementById('target-icone');
		var file = document.querySelector("#foto-icone").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}
</script>



<script type="text/javascript">
	function carregarImgAssinatura() {
		var target = document.getElementById('target-assinatura');
		var file = document.querySelector("#assinatura_rel").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}
</script>


<script type="text/javascript">
	function carregarImgPainel() {
		var target = document.getElementById('target-painel');
		var file = document.querySelector("#foto-painel").files[0];

		var reader = new FileReader();

		reader.onloadend = function() {
			target.src = reader.result;
		};

		if (file) {
			reader.readAsDataURL(file);

		} else {
			target.src = "";
		}
	}
</script>



<script type="text/javascript">
	function testarApi() {
		var seletor_api = $('#api_whatsapp').val();
		var token = $('#token_whatsapp').val();
		var instancia = $('#instancia_whatsapp').val();
		var telefone_sistema = $('#telefone_sistema').val();
		var url_evolution = $('#url_evolution').val();

		$.ajax({
			url: 'apis/teste_whatsapp.php',
			method: 'POST',
			data: {
				seletor_api,
				token,
				instancia,
				telefone_sistema,
				url_evolution
			},
			dataType: "html",

			success: function(result) {
				//alert(result)

				Swal.fire({
					text: result,
					icon: "success",
					target: document.getElementById('modalConfig')
				});
			}
		});
	}
</script>



<script>
	function limpa_formulário_cep_perfil() {
		//Limpa valores do formulário de cep.
		document.getElementById('endereco_perfil').value = ("");
		document.getElementById('bairro_perfil').value = ("");
		document.getElementById('cidade_perfil').value = ("");
		document.getElementById('estado_perfil').value = ("");
		//document.getElementById('ibge').value=("");
	}

	function meu_callback_perfil(conteudo) {
		if (!("erro" in conteudo)) {
			//Atualiza os campos com os valores.
			document.getElementById('endereco_perfil').value = (conteudo.logradouro);
			document.getElementById('bairro_perfil').value = (conteudo.bairro);
			document.getElementById('cidade_perfil').value = (conteudo.localidade);
			document.getElementById('estado_perfil').value = (conteudo.uf);
			//document.getElementById('ibge').value=(conteudo.ibge);
		} //end if.
		else {
			//CEP não Encontrado.
			limpa_formulário_cep_perfil();
			alert("CEP não encontrado.");
		}
	}

	function pesquisacepperfil(valor) {

		//Nova variável "cep" somente com dígitos.
		var cep = valor.replace(/\D/g, '');

		//Verifica se campo cep possui valor informado.
		if (cep != "") {

			//Expressão regular para validar o CEP.
			var validacep = /^[0-9]{8}$/;

			//Valida o formato do CEP.
			if (validacep.test(cep)) {

				//Preenche os campos com "..." enquanto consulta webservice.
				document.getElementById('endereco_perfil').value = "...";
				document.getElementById('bairro_perfil').value = "...";
				document.getElementById('cidade_perfil').value = "...";
				document.getElementById('estado_perfil').value = "...";
				//document.getElementById('ibge').value="...";

				//Cria um elemento javascript.
				var script = document.createElement('script');

				//Sincroniza com o callback.
				script.src = 'https://viacep.com.br/ws/' + cep + '/json/?callback=meu_callback_perfil';

				//Insere script no documento e carrega o conteúdo.
				document.body.appendChild(script);

			} //end if.
			else {
				//cep é inválido.
				limpa_formulário_cep_perfil();
				alert("Formato de CEP inválido.");
			}
		} //end if.
		else {
			//cep sem valor, limpa formulário.
			limpa_formulário_cep_perfil();
		}
	};
</script>



<script type="text/javascript">
	function datas(data, id, campo) {

		var data_atual = "<?= $data_atual ?>";
		var separarData = data_atual.split("-");
		var mes = separarData[1];
		var ano = separarData[0];

		var separarId = id.split("-");

		if (separarId[0] == 'tudo') {
			data_atual = '2100-12-31';
		}

		if (separarId[0] == 'ano') {
			data_atual = ano + '-12-31';
		}

		if (separarId[0] == 'mes') {
			if (mes == 4 || mes == 6 || mes == 9 || mes == 11) {
				data_atual = ano + '-' + mes + '-30';
			} else if (mes == 2) {
				data_atual = ano + '-' + mes + '-28';
			} else {
				data_atual = ano + '-' + mes + '-31';
			}

		}

		$('#dataInicialRel-' + campo).val(data);
		$('#dataFinalRel-' + campo).val(data_atual);

		document.getElementById('hoje-' + campo).style.color = "#fff";
		document.getElementById('mes-' + campo).style.color = "#fff";
		document.getElementById(id).style.color = "blue";
		document.getElementById('tudo-' + campo).style.color = "#fff";
		document.getElementById('ano-' + campo).style.color = "#fff";
		document.getElementById(id).style.color = "blue";
	}
</script>


<style>
  #url_da_evo {
    display: none;
  }
</style>


<script>
function habilitarUrl() {
    var api = document.getElementById("api_whatsapp").value;
    var divUrl = document.getElementById("url_da_evo");

    if (api === "evolution") {
        divUrl.style.display = "block";
    } else {
        divUrl.style.display = "none";
    }
}

// Executa ao carregar a página
document.addEventListener("DOMContentLoaded", function() {
    habilitarUrl();
});
</script>

<script id="bc-local-count-script">
(function(){
  var setores = {Cozinha:'cozinha',Bar:'bar',Outro:'outro'};
  var emAndamento = false;
  var limitesPadrao = {cozinha:20,bar:5,outro:15};
  var limites = Object.assign({},limitesPadrao);
  try {
    var salvo = JSON.parse(localStorage.getItem('bc-tempos-setores') || '{}');
    Object.keys(limites).forEach(function(k){var v=Number(salvo[k]);if(Number.isInteger(v)&&v>=1&&v<=180)limites[k]=v;});
  } catch(e) {}
  var ultimoVisto = {};
  var somAtivado = false;
  var audioContexto = null;
  function tocarAviso(){
    if (!somAtivado) return;
    try {
      var Ctx = window.AudioContext || window.webkitAudioContext;
      if (!Ctx) return;
      audioContexto = audioContexto || new Ctx();
      if (audioContexto.state === 'suspended') audioContexto.resume();
      var oscilador = audioContexto.createOscillator();
      var volume = audioContexto.createGain();
      oscilador.type = 'sine'; oscilador.frequency.value = 880;
      volume.gain.setValueAtTime(0.0001,audioContexto.currentTime);
      volume.gain.exponentialRampToValueAtTime(0.08,audioContexto.currentTime+0.02);
      volume.gain.exponentialRampToValueAtTime(0.0001,audioContexto.currentTime+0.25);
      oscilador.connect(volume); volume.connect(audioContexto.destination);
      oscilador.start(); oscilador.stop(audioContexto.currentTime+0.26);
    } catch(e) {}
  }
  function atualizarContadores(){
    if (document.hidden || emAndamento) return;
    emAndamento = true;
    fetch('paginas/pedidos_locais_contadores.php?'+new URLSearchParams({tempo_cozinha:limites.cozinha,tempo_bar:limites.bar,tempo_outro:limites.outro}).toString(), {credentials:'same-origin',cache:'no-store'})
      .then(function(res){ if (!res.ok) throw new Error('Consulta indisponível'); return res.json(); })
      .then(function(data){
        if (!data.setores) return;
        Object.keys(setores).forEach(function(setor){
          var el = document.getElementById('bc-local-'+setores[setor]);
          if (!el) return;
          var n = Number((data.setores[setor] || {}).total || 0);
          el.textContent = String(n);
          el.hidden = n === 0;
          var dados = data.setores[setor] || {};
          var atrasados = Number(dados.atrasados || 0);
          el.title = n+' itens ativos em '+setor+(atrasados ? ' • '+atrasados+' atrasados (>'+limites[setores[setor]]+' min)' : '');
          el.style.backgroundColor = atrasados ? '#dc3545' : '#8b5cf6';
          var novoId = Number(dados.ultimo_aguardando || 0);
          if (Object.prototype.hasOwnProperty.call(ultimoVisto,setor) && novoId > ultimoVisto[setor]) tocarAviso();
          ultimoVisto[setor] = Math.max(ultimoVisto[setor] || 0,novoId);
        });
      })
      .catch(function(){ /* preserva menu quando a consulta falha */ })
      .finally(function(){ emAndamento = false; });
  }
  document.addEventListener('DOMContentLoaded',function(){
    var controle = document.createElement('button');
    controle.type='button';
    controle.className='btn btn-sm btn-outline-secondary';
    controle.style.cssText='margin:8px 12px;font-size:11px;';
    controle.textContent='🔕 Ativar som dos pedidos';
    controle.title='Clique para habilitar ou desabilitar alertas sonoros neste navegador';
    controle.addEventListener('click',function(){
      somAtivado=!somAtivado;
      controle.textContent=somAtivado?'🔔 Silenciar pedidos':'🔕 Ativar som dos pedidos';
      if(somAtivado) tocarAviso();
    });
    var menu = document.querySelector('.pedidos-locais-link');
    if(menu && menu.parentElement && menu.parentElement.parentElement) menu.parentElement.parentElement.appendChild(controle);
    var configurar=document.createElement('button');
    configurar.type='button';configurar.className='btn btn-sm btn-outline-secondary';
    configurar.style.cssText='margin:4px 12px;font-size:11px;display:block;';
    configurar.textContent='⚙ Tempos por setor';
    configurar.addEventListener('click',function(){
      var novos={};
      for(var k of Object.keys(limites)){
        var nome={cozinha:'Cozinha',bar:'Bar',outro:'Outros Locais'}[k];
        var resposta=prompt('Tempo limite de '+nome+' (1 a 180 minutos):',String(limites[k]));
        if(resposta===null)return;
        var valor=Number(resposta);
        if(!Number.isInteger(valor)||valor<1||valor>180){alert('Informe um numero inteiro entre 1 e 180.');return;}
        novos[k]=valor;
      }
      limites=novos;
      try{localStorage.setItem('bc-tempos-setores',JSON.stringify(limites));}catch(e){}
      atualizarContadores();
    });
    if(menu && menu.parentElement && menu.parentElement.parentElement) menu.parentElement.parentElement.appendChild(configurar);
    atualizarContadores();
    setInterval(atualizarContadores,15000);
    document.addEventListener('visibilitychange',function(){ if(!document.hidden) atualizarContadores(); });
  });
})();
</script>
