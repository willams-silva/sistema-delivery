<?php
@session_start();
require_once('../../sistema/conexao.php');

$id_empresa = @$_SESSION['empresa'];
if($id_empresa == ""){
    echo 'Sem Sessão da Empresa, acesse novamente!';
    exit();
}
require_once("../../sistema/painel/buscar_config.php");
 
// Atacadao: prevent legacy public checkout from charging estimated weights.
if (in_array(strtolower(trim((string)($url_site ?? $config['url_site'] ?? ''), '/')), ['atacadaodascarnes','atacadao-das-carnes'], true)
    && empty($_SESSION['pedido_balcao']) && empty($_SESSION['id_mesa']) && empty($_SESSION['nome_mesa'])) {
    http_response_code(409);
    exit('Checkout por peso em implantação. Nenhum pagamento deve ser realizado antes da confirmação da pesagem.');
}


require_once('../../js/ajax/ApiConfig.php');

// Validate delivery fee before exposing any payment instructions.
require_once __DIR__.'/frete_ruas_helper.php';
$entrega=(string)($_POST['entrega']??'');
if($entrega===''){http_response_code(422);exit('Selecione a modalidade de entrega.');}
$frete=bcFreteHibrido($pdo,(int)$id_empresa,$_POST,['modo'=>$entrega_distancia,'key'=>$chave_api_maps,'lat'=>$latitude_rest,'lng'=>$longitude_rest,'limite'=>$distancia_entrega_km,'km'=>$valor_km]);
if($frete===null)$frete=bcFreteConsultaAceita($pdo,(int)$id_empresa,$_POST);
$informado=str_replace(',','.',(string)($_POST['taxa_entrega']??''));
if($frete===null||($entrega==='Delivery'&&(!is_numeric($informado)||abs((float)$informado-$frete)>0.005))){http_response_code(422);exit('Confirme o valor da entrega antes de pagar.');}
$sessao=(string)($_SESSION['sessao_usuario']??'');
$q=$pdo->prepare("SELECT SUM(total_item*quantidade) FROM carrinho WHERE sessao=? AND empresa=? AND (pedido=0 OR pedido IS NULL)");
$q->execute([$sessao,$id_empresa]);$subtotal=$q->fetchColumn();
if($sessao===''||$subtotal===null||$subtotal===false){http_response_code(422);exit('Carrinho vazio.');}
$base=round((float)$subtotal+(float)$taxa_extra+$frete,2);
$valorInformado=(float)($_POST['valor']??0);
$desconto=$base-$valorInformado;
// Preserve existing coupon flow; only configured loyalty discount is allowed here.
if($valorInformado<=0||($desconto>0.005&&(!isset($valor_cupom_config)||abs($desconto-(float)$valor_cupom_config)>0.005))||$desconto < -0.005){http_response_code(422);exit('Total do pagamento inválido. Atualize o carrinho.');}
$valor=round($valorInformado,2);

// Prioriza o QR Code Pix fixo cadastrado nas configurações da empresa.
$arquivos_qrcode_pix = glob(__DIR__ . '/../../sistema/img/qrcode_pix_' . (int)$id_empresa . '.*');
if (!empty($arquivos_qrcode_pix) && is_file($arquivos_qrcode_pix[0])) {
    $arquivo_qrcode_pix = '/sistema/img/' . rawurlencode(basename($arquivos_qrcode_pix[0]));
    echo '<div style="display:flex;flex-direction:column;align-items:flex-start;gap:8px">';
    echo '<b>Escaneie o QR Code para pagar via Pix</b>';
    echo '<img src="' . htmlspecialchars($arquivo_qrcode_pix, ENT_QUOTES, 'UTF-8') . '?v=' . filemtime($arquivos_qrcode_pix[0]) . '" alt="QR Code Pix" style="display:block;width:220px;max-width:100%;height:auto">';
    if (!empty($dados_pagamento)) {
        echo '<b>Chave Pix: ' . htmlspecialchars($dados_pagamento, ENT_QUOTES, 'UTF-8') . '</b>';
    }
    echo '</div>';
    exit();
}

if ($dados_pagamento != "" || $api_merc == '') {
    echo '<b>Chave Pix</b><br>';
    echo '<b>' . htmlspecialchars($tipo_chave, ENT_QUOTES, 'UTF-8') . '</b> : ' . htmlspecialchars($dados_pagamento, ENT_QUOTES, 'UTF-8');
    exit();
}



$curl = curl_init();

$dados["transaction_amount"] = (float) $valor;
$dados["description"] = "Venda Delivery";
$dados["external_reference"] = "2";
$dados["payment_method_id"] = "pix";
$dados["notification_url"] = "https://google.com";
$dados["payer"]["email"] = "deliverye@hotmail.com";
$dados["payer"]["first_name"] = "Delivery";
$dados["payer"]["last_name"] = "Pagamento";

$dados["payer"]["identification"]["type"] = "CPF";
$dados["payer"]["identification"]["number"] = "34152426764";

$dados["payer"]["address"]["zip_code"] = "06233200";
$dados["payer"]["address"]["street_name"] = "Av. das Nações Unidas";
$dados["payer"]["address"]["street_number"] = "3003";
$dados["payer"]["address"]["neighborhood"] = "Bonfim";
$dados["payer"]["address"]["city"] = "Osasco";
$dados["payer"]["address"]["federal_unit"] = "SP";

curl_setopt_array(
    $curl,
    array(
        CURLOPT_URL => 'https://api.mercadopago.com/v1/payments',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($dados),
        CURLOPT_HTTPHEADER => array(
            'accept: application/json',
            'content-type: application/json',
            'X-Idempotency-Key: ' . date('Y-m-d-H:i:s-') . rand(0, 1500),
            'Authorization: Bearer ' . $access_token
        ),
    )
);
$response = curl_exec($curl);
$resultado = json_decode($response);

$id = $dados["external_reference"];
//var_dump($response);
curl_close($curl);
$codigo_pix = $resultado->point_of_interaction->transaction_data->qr_code;

$id_ref = $resultado->id;

echo "
<img style='display:block;' width='200px' id='base64image'
src='data:image/jpeg;base64, " . $resultado->point_of_interaction->transaction_data->qr_code_base64 . "'/>";
echo '
<a style="margin-left:15px" class="link-neutro" href="javascript:void(0)" onClick="copiar()"><i class="bi bi-clipboard text-primary"></i> <span ><small><small>Copiar Chave Pix <br><input type="text" id="chave_pix_copia" value="' . $codigo_pix . '" style="background: transparent; border:none; width:100px; opacity:0" readonly></small></small></span> </a>';

echo '<input type="hidden" id="codigo_pix" value="' . $id_ref . '">';
