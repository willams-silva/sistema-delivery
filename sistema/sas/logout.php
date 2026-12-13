<?php
session_start();
$_SESSION = [];
session_regenerate_id(true);
$_SESSION['msg'] = 'Deslogado com sucesso';
session_write_close();
?>
<script>
localStorage.removeItem('id_usu');
localStorage.removeItem('senha_usu');
localStorage.removeItem('pagina');
window.location.replace('../');
</script>
