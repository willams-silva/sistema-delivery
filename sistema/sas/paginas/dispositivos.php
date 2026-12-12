<?php 
$id_empresa = 0;
$pag = 'dispositivos';

if(@$dispositivos == 'ocultar')
{
    echo "<script>window.location='../index.php'</script>";
    exit();
}

require_once("../conexao.php");

$query = $pdo->prepare("SELECT * FROM dispositivos WHERE status_api IS NOT NULL and (empresa is null or empresa = '$id_empresa')");
$query->execute();
$res = $query->fetchAll(PDO::FETCH_ASSOC);

$total_dispositivos = @count($res);
$conectados = 0;
$desconectados = 0;

foreach($res as $dispositivo)
{
    if($dispositivo['status_api'] == 'conectado'){
        $conectados++;
    }else{
        $desconectados++;
    }
}



?>
 
<style>
.bc-wa-top{display:flex;align-items:center;gap:16px;flex-wrap:wrap;background:white;border-radius:20px;padding:24px;margin:24px 0;color:#18181b}.bc-wa-title{display:flex;align-items:center;gap:14px;margin-right:auto}.bc-wa-title>i{font-size:34px;color:#ea580c}.bc-wa-title h2{margin:0;font-size:28px;font-weight:750}.bc-wa-title small{color:#52525b}.bc-wa-top button{background:#18181b!important;color:white!important;border:0;border-radius:10px;padding:16px 22px}.bc-wa-stats,.bc-wa-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:20px}.bc-wa-stat,.bc-wa-card{background:white;color:#18181b;border-radius:20px;overflow:hidden;box-shadow:0 5px 20px #0001}.bc-wa-stat header,.bc-wa-head{background:#18181b;color:white;padding:16px 20px;border-bottom:2px solid #ea580c;display:flex;align-items:center;gap:12px;font-weight:700}.bc-wa-head{background:linear-gradient(120deg,#18181b 65%,#c2410c);padding:24px}.bc-wa-body{padding:20px;overflow-wrap:anywhere}.bc-wa-stat strong{display:block;text-align:center;padding:22px;font-size:28px}.bc-wa-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}.bc-wa-actions a{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid currentColor!important;border-radius:10px!important;padding:0!important}.bc-wa-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-wa-actions .btn-success-light{background:#d1fae5!important;color:#047857!important}.bc-wa-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-wa-list{background:white!important;border-radius:20px;padding:24px;margin-top:24px;color:#18181b}.bc-wa-empty{text-align:center;padding:24px;color:#52525b}#modaldispositivo .modal-content{background:white!important;color:#18181b!important;border-radius:20px;overflow:hidden}#modaldispositivo .modal-header{background:#18181b!important;color:white!important;border-bottom:2px solid #ea580c}#modaldispositivo :is(.modal-body,.modal-footer){background:white!important;color:#18181b!important}#modaldispositivo .modal-footer .btn{background:#c2410c!important;color:white!important;border:0;border-radius:10px}
</style><style id="bc-wa-theme">
.bc-wa-top{display:flex!important;align-items:center;gap:16px;flex-wrap:wrap;background:#fff!important;border-radius:20px;padding:24px;margin:24px 0;color:#18181b!important}.bc-wa-title{display:flex;align-items:center;gap:14px;margin-right:auto}.bc-wa-title>i{font-size:34px;color:#ea580c}.bc-wa-title h2{margin:0;color:#18181b!important;font-size:28px;font-weight:750}.bc-wa-title small{color:#52525b!important}.bc-wa-top button{background:#18181b!important;color:#fff!important;border:0;border-radius:10px;padding:16px 22px;white-space:normal}.bc-wa-stats,.bc-wa-grid{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:20px}.bc-wa-stat,.bc-wa-card{background:#fff!important;color:#18181b!important;border-radius:20px;overflow:hidden;box-shadow:0 5px 20px #0001}.bc-wa-stat header,.bc-wa-head{background:#18181b!important;color:#fff!important;padding:16px 20px;border-bottom:2px solid #ea580c;display:flex;align-items:center;gap:12px;font-weight:700}.bc-wa-head{background:linear-gradient(120deg,#18181b 65%,#c2410c)!important;padding:24px}.bc-wa-body{padding:20px;overflow-wrap:anywhere;color:#18181b!important}.bc-wa-body p,.bc-wa-body strong{color:#18181b!important}.bc-wa-stat strong{display:block;text-align:center;padding:22px;font-size:28px}.bc-wa-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}.bc-wa-actions a{display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border:1px solid currentColor!important;border-radius:10px!important;padding:0!important}.bc-wa-actions .btn-danger-light{background:#fee2e2!important;color:#b91c1c!important}.bc-wa-actions .btn-success-light{background:#d1fae5!important;color:#047857!important}.bc-wa-actions .btn-info-light{background:#e0f2fe!important;color:#155e75!important}.bc-wa-list{background:#fff!important;border-radius:20px;padding:24px;margin-top:24px;color:#18181b!important}.bc-wa-empty{text-align:center;padding:24px;color:#52525b!important}
</style>
<div class="bc-wa-top"><div class="bc-wa-title"><i class="bi bi-whatsapp"></i><div><h2>Conectar WhatsApp</h2><small>Gerencie os dispositivos e conexões do sistema</small></div></div><button type="button" onclick="add()"><i class="fa fa-plus"></i> Cadastrar Dispositivo</button></div>
<div class="bc-wa-stats"><div class="bc-wa-stat"><header>Total de Dispositivos</header><strong id="bc-wa-total"><?= $total_dispositivos ?></strong></div><div class="bc-wa-stat"><header>Conectados</header><strong id="bc-wa-connected" style="color:#047857"><?= $conectados ?> / <?= $total_dispositivos ?></strong></div><div class="bc-wa-stat"><header>Desconectados</header><strong id="bc-wa-disconnected" style="color:#b91c1c"><?= $desconectados ?> / <?= $total_dispositivos ?></strong></div></div>
<div class="bc-wa-list" id="listar"></div>
<input type="hidden" id="ids">

<div class="modal fade" id="modaldispositivo" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h4 class="modal-title" id="exampleModalLabel">Realize a Leitura do QRCode</h4>
                <button id="btn-fechar" aria-label="Close" class="btn-close" data-bs-dismiss="modal" type="button"><span
                        class="text-white" aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body text-center">
                <div id="qrCodeContainer" style="display: none;"></div>
                <div id="statusMessage" style="display: none;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Fechar</button>
            </div>
        </div>
    </div>
</div>


<script type="text/javascript">var pag = "<?=$pag?>"</script>
<script src="js/ajax.js"></script>

<script type="text/javascript">


var timeoutQrCode = null;
var usuarioFechouQRCode = false;

$('#modaldispositivo').on('hidden.bs.modal', function () {
    usuarioFechouQRCode = true;

    if(timeoutQrCode){
        clearTimeout(timeoutQrCode);
        timeoutQrCode = null;
    }
});


function add(appkey = '') {

    usuarioFechouQRCode = false;

    if(timeoutQrCode){
        clearTimeout(timeoutQrCode);
        timeoutQrCode = null;
    }

    var authkey = '<?= $instancia_whatsapp; ?>';

    if(authkey == 'v9t7zpp51nsSCMeqqJWfI4lj8iGG12tyMqW8PwvBH3CojiUaHMs' || authkey == ''){
        alertWarning('Insira nas configurações a sua Instancia / Authkey da Menuia!');
        return;
    }

    var total_dispositivos = '<?= $total_dispositivos; ?>';
    

    $('#qrCodeContainer').html('').hide();
    $('#statusMessage').html('Carregando QR Code, aguarde...').show();
    $('#modaldispositivo').modal('show');

    $.ajax({
        url: 'paginas/' + pag + '/appkey.php',
        method: 'POST',
        data: { appkey: appkey },
        dataType: 'json',
        success: function(resposta) {

            if (resposta.status == 200) {

                checar_conexao(resposta.appkey, function(status) {

                    if (usuarioFechouQRCode) {
                        return;
                    }

                    if (status == 501 || status == 404) {

                        $('#statusMessage').html('Aguardando leitura do QR Code...').show();

                        qrCode(resposta.appkey);

                        timeoutQrCode = setTimeout(function() {
                            if(!usuarioFechouQRCode && $('#modaldispositivo').hasClass('show')){
                                add(resposta.appkey);
                            }
                        }, 10000);

                    } else if (status == 200) {

                        var qrImage = $('<img>')
                            .attr('src', 'https://chatbot.menuia.com/uploads/connected.png')
                            .css('max-width', '100%');

                        $('#qrCodeContainer').html(qrImage).show();

                        $.ajax({
                            url: 'paginas/' + pag + '/atualizar.php',
                            method: 'POST',
                            data: { appkey: resposta.appkey },
                            dataType: 'json',
                            success: function(resultado) {

                                if (resultado.status == 200) {
                                    $('#statusMessage').html('Dispositivo Conectado!').show();

                                    setTimeout(function() {
                                        location.reload();
                                    }, 3000);

                                } else {
                                    $('#statusMessage').html('Dispositivo Conectado, porém não conseguiu salvar no banco de dados!').show();
                                }
                            },
                            error: function() {
                                $('#statusMessage').html('Erro ao salvar conexão no banco de dados.').show();
                            }
                        });
                    } else {
                        $('#statusMessage').html('Não foi possível verificar o dispositivo. Tente novamente.').show();
                    }
                });

            } else if(resposta.status == 404) {

                $('#statusMessage').html('Appkey inválida, gere um novo dispositivo!').show();

            } else {

                $('#statusMessage').html('Erro ao buscar appkey.').show();
            }
        },
        error: function() {
            $('#statusMessage').html('Erro na requisição AJAX.').show();
        }
    });
}


function checar_conexao(appkey, callback) {
    var authkey = '<?= $instancia_whatsapp; ?>';

    $.ajax({
        url: 'https://chatbot.menuia.com/api/developer',
        type: 'POST',
        data: {
            authkey: authkey,
            message: appkey,
            licence: 'hugocursos',
            checkDispositivo: 'true'
        },
        success: function(response) {
            $('#loadingIndicator').hide();

            if (response.status === 200) {

                $.ajax({
                    url: 'paginas/' + pag + '/atualizar_numero.php',
                    method: 'POST',
                    data: { 
                        appkey: appkey, 
                        dados: response.dados
                    },
                    dataType: 'json',
                    success: function(resultado) {
                        callback(200);
                    },
                    error: function() {
                        console.log('Ocorreu um erro interno ao tentar salvar o número no banco de dados');
                        callback(200);
                    }
                });

            } else if (response.status === 404 || response.status === 403) {

                callback(404);

            } else {

                callback(500);

            }
        },
        error: function(error) {
            callback(501);
        }
    });
}


function qrCode(appkey)
{
     var authkey = '<?= $instancia_whatsapp; ?>';
    $.ajax({
        url: 'https://chatbot.menuia.com/api/developer', //Gerando um QRCODE
        type: 'POST',
        data: {
            authkey: authkey,
            message: appkey,
            licence: 'hugocursos',
            conecteQR: 'true',
            webhook:  '<?= $url_sistema; ?>webhook/menuia.php'
        },
        success: function (response) 
        {
            if (response.status === 200) 
            {
                var qrCode = response.message.qr;
                var qrImage = $('<img>').attr('src', qrCode).css('max-width', '100%');
               $('#qrCodeContainer').html(qrImage).show();
            } 
            else 
            {
                console.log(response);
                $('#statusMessage').html('Erro ao carregar o QR code.').show();
            }
        },
        error: function (error) 
        {
            if(error.status === 403)
            {
                $('#loadingIndicator').hide();
                var qrImage = $('<img>').attr('src', 'https://chatbot.menuia.com/public/license.jpg').css('max-width', '70%');
                $('#qrCodeContainer').html(qrImage).show();
                $('#statusMessage').html('Sua licença se encontra ativa em outro dispositivo, faça upgrade ou entre contato com a Menuia para mais informações!').show();
                 return;
            }
            else
            {
                var falha = error.responseJSON.message ?? 'Ocorreu um erro desconhecido';
                $('#loadingIndicator').hide();
                $('#statusMessage').html(falha).show();
                
            }
           
        }
        });  
}
</script>



<script type="text/javascript">
    

// ALERT EXCLUIR #######################################
function excluirDisp(id) {
    const swalWithBootstrapButtons = Swal.mixin({
        customClass: {
            confirmButton: "btn btn-success", // Adiciona margem à direita do botão "Sim, Excluir!"
            cancelButton: "btn btn-danger me-1"
        },
        buttonsStyling: false
    });

    swalWithBootstrapButtons.fire({
        title: "Deseja Excluir?",
        text: "Você não conseguirá recuperá-lo novamente!",
        icon: "warning",
        showCancelButton: true,
        confirmButtonText: "Sim, Excluir!",
        cancelButtonText: "Não, Cancelar!",
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Realiza a requisição AJAX para excluir o item
            $.ajax({
                url: 'paginas/' + pag + "/excluir.php",
                method: 'POST',
                data: { id },
                dataType: "html",
                success: function (mensagem) {
                    if (mensagem.trim() == "Excluído com Sucesso") {
                        // Exibe mensagem de sucesso após a exclusão
                        swalWithBootstrapButtons.fire({
                            title: mensagem,
                            text: 'Fecharei em 1 segundo.',
                            icon: "success",
                            timer: 1000,
                            timerProgressBar: true,
                            confirmButtonText: 'OK',
                        });
                        location.reload();
                    } else {
                        // Exibe mensagem de erro se a requisição falhar
                        swalWithBootstrapButtons.fire({
                            title: "Opss!",
                            text: mensagem,
                            icon: "error",
                            confirmButtonText: 'OK',
                        });
                    }
                }
            });
        } else if (result.dismiss === Swal.DismissReason.cancel) {
            swalWithBootstrapButtons.fire({
                title: "Cancelado",
                text: "Fecharei em 1 segundo.",
                icon: "error",
                timer: 1000,
                timerProgressBar: true,
            });
        }
    });
}

</script>


<script type="text/javascript">


    function verificarStatusDispositivos(){
    $.ajax({
        url: 'paginas/' + pag + '/verificar_status.php',
        method: 'POST',
        dataType: 'html',
        success: function(){
            listar();
        }
    });
}

verificarStatusDispositivos();

setInterval(function(){
    verificarStatusDispositivos();
}, 60000);
</script>