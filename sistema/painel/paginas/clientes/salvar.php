<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
if (empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit('Sessão inválida'); }
$id_empresa = (int) ($_SESSION['empresa'] ?? 0);
$id_usuario = (int) ($_SESSION['id'] ?? 0);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
require_once("../../../conexao.php");
require_once("../../buscar_config.php");
if($id_empresa <= 0 || $id_usuario <= 0){
    echo 'Sem Sessão da Empresa, refaça o Login!';
    exit();
}
$tabela = 'clientes';
$operador = $pdo->prepare("SELECT nivel FROM usuarios WHERE id = :id AND empresa = :empresa AND ativo = 'Sim' LIMIT 1");
$operador->execute([':id' => $id_usuario, ':empresa' => $id_empresa]);
$nivel_operador = $operador->fetchColumn();
if ($nivel_operador === false) {
    http_response_code(403);
    exit('Operador não autorizado');
}
if ($nivel_operador !== 'Administrador') {
    $permissao = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up INNER JOIN acessos a ON a.id = up.permissao WHERE up.usuario = :usuario AND a.empresa = :empresa AND a.chave = 'clientes' LIMIT 1");
    $permissao->execute([':usuario' => $id_usuario, ':empresa' => $id_empresa]);
    if (!$permissao->fetchColumn()) {
        http_response_code(403);
        exit('Sem permissão para gerenciar clientes');
    }
}

// Operador autenticado validado acima.


$nome = $_POST['nome'];
$email = $_POST['email'];
$telefone = $_POST['telefone'];
$endereco = $_POST['endereco'];
$data_nasc = $_POST['data_nasc'];
$cpf = $_POST['cpf'];
$numero = $_POST['numero'];
$bairro = $_POST['bairro'];
$cidade = $_POST['cidade'];
$estado = $_POST['estado'];
$cep = $_POST['cep'];
$id_raw = $_POST['id'] ?? '';
$id = $id_raw === '' ? 0 : filter_var($id_raw,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
if ($id === false) { http_response_code(400); exit('Registro inválido'); }
if ($id > 0) {
    $verificar = $pdo->prepare("SELECT 1 FROM clientes WHERE id = :id AND empresa = :empresa LIMIT 1");
    $verificar->execute([':id' => $id, ':empresa' => $id_empresa]);
    if (!$verificar->fetchColumn()) {
        http_response_code(404);
        exit('Cliente não encontrado');
    }
}
$complemento = $_POST['complemento'];


// Campos obrigatórios: validar também no servidor.
$nome = trim((string) $nome);
$telefone = trim((string) $telefone);
$cpf = trim((string) $cpf);
if ($nome === '') {
    echo 'Informe o nome do cliente!';
    exit();
}
$telefone_digitos = preg_replace('/\\D/', '', $telefone);
if (!in_array(strlen($telefone_digitos), [10, 11], true)) {
    echo 'Informe um telefone com DDD válido!';
    exit();
}
$cpf_digitos = preg_replace('/\\D/', '', $cpf);
if (strlen($cpf_digitos) !== 11) {
    echo 'Informe um CPF válido!';
    exit();
}
require_once("../../validar_cpf.php");


//validacao email
if($email != "") {
    $query = $pdo->prepare("SELECT id FROM clientes WHERE email = :email AND empresa = :empresa");
    $query->execute([':email' => $email, ':empresa' => $id_empresa]);
    $res = $query->fetchAll(PDO::FETCH_ASSOC);
    $id_reg = @$res[0]['id'];
    if(@count($res) > 0 and $id != $id_reg) {
        echo 'Email já Cadastrado!';
        exit();
    }
}


//validacao telefone
if($telefone != "") {
    $query = $pdo->prepare("SELECT id FROM clientes WHERE telefone = :telefone AND empresa = :empresa");
    $query->execute([':telefone' => $telefone, ':empresa' => $id_empresa]);
    $res = $query->fetchAll(PDO::FETCH_ASSOC);
    $id_reg = @$res[0]['id'];
    if(@count($res) > 0 and $id != $id_reg) {
        echo 'Telefone já Cadastrado!';
        exit();
    }
}

if($data_nasc == "") {
    $nasc = '';
} else {
    $data_obj = DateTimeImmutable::createFromFormat('!Y-m-d', $data_nasc);
    if (!$data_obj || $data_obj->format('Y-m-d') !== $data_nasc) {
        http_response_code(400);
        exit('Data de nascimento inválida');
    }
    $nasc = ' ,data_nasc = :data_nasc';

}

if($id === 0) {
    $query = $pdo->prepare("INSERT INTO $tabela SET nome = :nome, email = :email, telefone = :telefone, data_cad = curDate(), endereco = :endereco, cpf = :cpf $nasc, usuario = :usuario, numero = :numero, bairro = :bairro, cidade = :cidade, estado = :estado, cep = :cep, complemento = :complemento, empresa = :empresa ");

} else {


    $query = $pdo->prepare("UPDATE $tabela SET nome = :nome, email = :email, telefone = :telefone, endereco = :endereco, cpf = :cpf $nasc , numero = :numero, bairro = :bairro, cidade = :cidade, estado = :estado, cep = :cep, complemento = :complemento where id = :id and empresa = :empresa");
}


if ($nasc !== '') {
    $query->bindValue(':data_nasc', $data_nasc);
}
$query->bindValue(':empresa', $id_empresa, PDO::PARAM_INT);
if ($id === 0) {
    $query->bindValue(':usuario', $id_usuario, PDO::PARAM_INT);
} else {
    $query->bindValue(':id', $id, PDO::PARAM_INT);
}
$query->bindValue(":nome", "$nome");
$query->bindValue(":email", "$email");
$query->bindValue(":telefone", "$telefone");
$query->bindValue(":endereco", "$endereco");
$query->bindValue(":cpf", "$cpf");
$query->bindValue(":numero", "$numero");
$query->bindValue(":bairro", "$bairro");
$query->bindValue(":cidade", "$cidade");
$query->bindValue(":estado", "$estado");
$query->bindValue(":cep", "$cep");
$query->bindValue(":complemento", "$complemento");
if (!$query->execute()) exit('Não foi possível salvar o registro');

echo 'Salvo com Sucesso';


?>
