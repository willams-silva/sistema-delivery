<?php 
@session_start();
$id_usuario = @$_SESSION['id'];
$nome_usuario  = $_SESSION['nome'];

$tabela = 'dispositivos';

require_once("../../../conexao.php");
$id_empresa = 0;


$data_atual = date('Y-m-d');

$dataAtual = date("Y-m-d");
$query = $pdo->prepare("SELECT * FROM $tabela where status_api IS NOT NULL and (empresa is null or empresa = '$id_empresa')");
$query->execute();
$res = $query->fetchAll(PDO::FETCH_ASSOC);


if($res)
{

echo '<div class="bc-wa-grid">';


$i = 0;
foreach($res as $dispositivos)
{
$i++;
$id = $dispositivos['id'];
$appkey = $dispositivos['appkey'];

$status = $dispositivos['status'];
$status_api = $dispositivos['status_api'];

if($status_api == 'conectado'){
    $status_mostrar = '<span class="text-success">Conectado</span>';
}else{
    $status_mostrar = '<span class="text-danger">Desconectado</span>';
}

$telefone = $dispositivos['telefone'] ?? '';
$nucleo = $dispositivos['nucleo'] ?? '';

if($appkey == $token_whatsapp){
    $principal = '<small><span class="text-success">(Dispositivo Principal)</span></small>';
    $icone = 'fa-check-square';
    $titulo_link = '';
            $acao = 'Não';
            $classe_ativo = '';
    
}else{
    $principal = '';
    $icone = 'fa-square-o';
    $titulo_link = 'Tornar Principal';
    $acao = 'Sim';
    $classe_ativo = '#c4c4c4';
   
}



?>

<article class="bc-wa-card"><div class="bc-wa-head"><i class="bi bi-whatsapp"></i> Dispositivo <?= $i ?></div><div class="bc-wa-body"><p><strong>Telefone:</strong> <?= htmlspecialchars($telefone, ENT_QUOTES, 'UTF-8') ?></p><p><strong>Appkey:</strong> <?= htmlspecialchars(substr($appkey,0,7).'…'.substr($appkey,-4), ENT_QUOTES, 'UTF-8') ?></p><p><strong>Status:</strong> <?= $status_mostrar ?> <?= $principal ?></p><div class="bc-wa-actions">
            <big><a href="#" class="btn btn-danger-light btn-sm" onclick="excluirDisp('<?= $id; ?>')" title="Excluir"><i class="fa fa-trash-can"></i></a></big>

        <big>
            <a href="#" class="btn btn-info-light btn-sm" onclick="add('<?= $appkey; ?>')" title="Reconectar Dispositivo">
                <i class="fa fa-wifi"></i>
            </a>
        </big>


        <big><a class="btn btn-success-light btn-sm" href="#" onclick="ativar('<?= $id_empresa; ?>', '<?= $appkey; ?>')" title="<?= $titulo_link; ?>"><i class="fa <?= $icone; ?> "></i></a></big>


         <big><a class="btn btn-success-light btn-sm" href="#" onclick="testarApi()" title="Testar Api"><i class="bi bi-whatsapp "></i></a></big>

    </div></div></article>



<?php



}





echo '</div><div id="mensagem-excluir"></div>';



}else{

	echo '<div class="bc-wa-empty">Nenhum dispositivo cadastrado!</div>';

}

?>
<?php $bcTotal=count($res); $bcConnected=count(array_filter($res, function($item){return $item["status_api"] === "conectado";})); ?>
<script>$("#bc-wa-total").text(<?= $bcTotal ?>);$("#bc-wa-connected").text("<?= $bcConnected ?> / <?= $bcTotal ?>");$("#bc-wa-disconnected").text("<?= $bcTotal-$bcConnected ?> / <?= $bcTotal ?>");</script>
<script>

   function alterarStatus(status, id = '')
   {
        
        if (status !== 'bloqueado') 
        {
            $.ajax({
                url: 'paginas/' + pag + '/status.php', // Verifique se 'pag' está definido corretamente
                method: 'POST',
                data: { status: status, id: id }, // Enviar status e id como objeto
                dataType: 'text',
                success: function(mensagem) {
                    listar();
                    location.reload();
                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição:', error);
                }
            });
        } else {
            $.ajax({
                url: 'paginas/' + pag + '/excluir.php', // Verifique se 'pag' está definido corretamente
                method: 'POST',
                data: { id: id }, // Apenas enviar id para a exclusão
                dataType: 'text',
                success: function(mensagem) {
                    listar();
                    location.reload();

                },
                error: function(xhr, status, error) {
                    console.error('Erro na requisição:', error);
                }
            });
        }
    }




</script>


<script type="text/javascript">
    function testarApi() {
        var seletor_api = 'menuia';
        var token = "<?=$token_whatsapp?>";
        var instancia = "<?=$instancia_whatsapp?>";
        var telefone_sistema = "<?=$telefone_sistema?>";

        $.ajax({
            url: 'apis/teste_whatsapp.php',
            method: 'POST',
            data: {
                seletor_api,
                token,
                instancia,
                telefone_sistema
            },
            dataType: "html",

            success: function(result) {
                alertWarning(result)
            }
        });
    }
</script>




