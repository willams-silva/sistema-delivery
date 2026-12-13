<?php
@session_start();
require_once("../../../conexao.php");
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
$operador = (int) ($_SESSION['id'] ?? 0);
$id_empresa = (int) ($_SESSION['empresa'] ?? 0);
if ($operador < 1 || $id_empresa < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit('Sessão inválida'); }
$auth = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim'");
$auth->execute([$operador]);
$user = $auth->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $id_empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit('Operador não autorizado'); }
if ($user['nivel'] !== 'Administrador') {
    $auth = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'produtos' LIMIT 1");
    $auth->execute([$operador, $id_empresa]);
    if (!$auth->fetchColumn()) { http_response_code(403); exit('Sem permissão para gerenciar produtos'); }
}
require_once("../../buscar_config.php");
if($id_empresa == ""){
	echo 'Sem Sessão da Empresa, refaça o Login!';
	exit();
}
$tabela = 'produtos';

$id = $_POST['id'] ?? '';
if ($id !== '') {
    $id = filter_var($id, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
    if (!$id) { http_response_code(400); exit('Produto inválido'); }
    $own = $pdo->prepare("SELECT 1 FROM produtos WHERE id = ? AND empresa = ?");
    $own->execute([$id, $id_empresa]);
    if (!$own->fetchColumn()) { http_response_code(404); exit('Produto não encontrado'); }
}
$nome = $_POST['nome'];
$valor_compra = isset($_POST['valor_compra']) && $_POST['valor_compra'] !== '' ? str_replace(',', '.', $_POST['valor_compra']) : 0;
$valor_venda = isset($_POST['valor_venda']) && $_POST['valor_venda'] !== '' ? str_replace(',', '.', $_POST['valor_venda']) : 0;

$descricao = $_POST['descricao'];
$nivel_estoque = isset($_POST['nivel_estoque']) && $_POST['nivel_estoque'] !== '' ? $_POST['nivel_estoque'] : 0;
$tem_estoque = $_POST['tem_estoque'];
$promocao = @$_POST['promocao'];
$combo = @$_POST['combo'];
$preparado = @$_POST['preparado'];
$delivery = @$_POST['delivery'];
$categoria = isset($_POST['categoria']) && $_POST['categoria'] !== '' ? $_POST['categoria'] : 0;
$val_promocional = isset($_POST['val_promocional']) && $_POST['val_promocional'] !== '' ? str_replace(',', '.', $_POST['val_promocional']) : 0;
$unidade = isset($_POST['unidade']) && $_POST['unidade'] !== '' ? $_POST['unidade'] : 0;
$codigo = $_POST['codigo'];
$bc_meat = in_array(strtolower(trim((string)($url_site ?? $config['url_site'] ?? ''))), ['atacadaodascarnes','atacadao-das-carnes'], true);
$bc_weight = false;
$bc_options = null;
if ($bc_meat) {
    $own = $pdo->prepare("SELECT id FROM produtos WHERE id = ? AND empresa = ?");
    if ($id !== '') { $own->execute([(int)$id, $id_empresa]); if (!$own->fetchColumn()) { echo 'Produto inválido'; exit; } }
    $u = $pdo->prepare("SELECT unidade FROM unidade_medida WHERE id = ? AND empresa = ?");
    $u->execute([(int)$unidade, $id_empresa]);
    $bc_weight = strtoupper(trim((string)$u->fetchColumn())) === 'KG';
    if ($bc_weight && isset($_POST['bc_cortes'], $_POST['bc_preparos'])) {
        $bc_options = [];
        foreach (['corte'=>'bc_cortes','preparo'=>'bc_preparos'] as $tipo=>$campo) {
            if (!is_string($_POST[$campo]) || strlen($_POST[$campo]) > 12000) { echo 'Opções inválidas.'; exit; }
            $nomes = array_values(array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $_POST[$campo])), function($v){return $v !== ''; })));
            if (count($nomes)>50) { echo 'Máximo de 50 opções por tipo.'; exit; }
            foreach ($nomes as $ordem=>$nome_opcao) {
                if (mb_strlen($nome_opcao,'UTF-8')>100) { echo 'Cada opção deve ter até 100 caracteres.'; exit; }
                $bc_options[] = [$tipo,$nome_opcao,$ordem];
            }
        }
    }
    if ($bc_weight && isset($_POST['bc_peso_minimo'])) {
        $bc_vals = [];
        foreach (['bc_peso_minimo','bc_incremento','bc_tolerancia'] as $k) {
            $v = str_replace(',', '.', trim((string)($_POST[$k] ?? '')));
            $pattern = $k === 'bc_tolerancia' ? '/^\d{1,3}(\.\d{1,2})?$/' : '/^\d{1,8}(\.\d{1,3})?$/';
            if (!preg_match($pattern, $v) || ($k === 'bc_tolerancia' ? (float)$v > 100 : (float)$v <= 0)) { echo 'Configuração de peso inválida.'; exit; }
            $bc_vals[] = $v;
        }
    }
}


if($promocao == 'Sim' and $val_promocional <= 0){
	echo 'Você precisa adicionar um valor Promocional ou desativar o campo Pormoção!';
	die;
}

$valor_venda = str_replace(',', '.', $valor_venda);

$nome_novo = strtolower( preg_replace("[^a-zA-Z0-9-]", "-", 
        strtr(@utf8_decode(trim($nome)), @utf8_decode("áàãâéêíóôõúüñçÁÀÃÂÉÊÍÓÔÕÚÜÑÇ"),
        "aaaaeeiooouuncAAAAEEIOOOUUNC-")) );
$url = preg_replace('/[ -]+/' , '-' , $nome_novo);
$url = str_replace('+', '-', $url);
$url = str_replace('/', '-', $url);
$url = str_replace('"', '-', $url);
$url = str_replace('%', '', $url);


if($categoria == 0 || $categoria == ""){
	echo 'Cadastre uma Categoria de Produtos para o Produto';
	exit();
}



$limite_mista_validacao = (int)($_POST['limite_proteinas_mista'] ?? 0);
$stmt_cat_validacao = $pdo->prepare("SELECT nome FROM categorias WHERE id = ? AND empresa = ? LIMIT 1");
$stmt_cat_validacao->execute([(int)$categoria, $id_empresa]);
$cat_nome = $stmt_cat_validacao->fetchColumn();
if ($cat_nome === false) { http_response_code(400); exit('Categoria inválida'); }
if ((int)$unidade !== 0) {
    $unit = $pdo->prepare("SELECT 1 FROM unidade_medida WHERE id = ? AND empresa = ?");
    $unit->execute([(int)$unidade, $id_empresa]);
    if (!$unit->fetchColumn()) { http_response_code(400); exit('Unidade inválida'); }
}
if (strtolower(trim((string)$cat_nome)) === 'tapiocas salgadas' && !in_array($limite_mista_validacao, [0, 2, 3], true)) {
    echo 'Selecione 2 ou 3 proteínas inclusas para a tapioca mista.';
    exit();
}

//validar nome
$query = $pdo->prepare("SELECT * FROM produtos WHERE nome = ? AND empresa = ?");
$query->execute([$nome, $id_empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if(@count($res) > 0 and $id != $res[0]['id']){
	echo 'Produto já Cadastrado, escolha outro nome!!';
	exit();
}

//validar codigo
if($codigo != ""){
	$query = $pdo->prepare("SELECT * FROM produtos WHERE codigo = ? AND empresa = ?");
    $query->execute([$codigo, $id_empresa]);
	$res = $query->fetchAll(PDO::FETCH_ASSOC);
	if(@count($res) > 0 and $id != $res[0]['id']){
		echo 'Código já Cadastrado, escolha outro!!';
		exit();
	}
}



//validar troca da foto
$query = $pdo->prepare("SELECT * FROM produtos WHERE id = ? AND empresa = ?");
$query->execute([(int)$id, $id_empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if($total_reg > 0){
	$foto = $res[0]['foto'];
}else{
	$foto = 'sem-foto.jpg';
}


// Upload seguro: manter a imagem anterior se a nova falhar.
if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
    if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($_FILES['foto']['tmp_name'])) {
        echo 'Falha ao receber a imagem. Tente novamente.';
        exit();
    }
    $imagem_temp = $_FILES['foto']['tmp_name'];
    $extensoes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
    $info_imagem = @getimagesize($imagem_temp);
    if (!in_array($ext, $extensoes, true) || !$info_imagem || !in_array($info_imagem['mime'] ?? '', ['image/jpeg','image/png','image/gif','image/webp'], true) || $info_imagem[0] > 6000 || $info_imagem[1] > 6000 || $_FILES['foto']['size'] > 10 * 1024 * 1024) {
        echo 'Imagem inválida. Use JPG, PNG, GIF ou WEBP de até 6000 x 6000 pixels e 10 MB.';
        exit();
    }
    $pasta_imagens = dirname(__DIR__, 5) . '/upload_delivery/produtos/';
    if (!is_dir($pasta_imagens) || !is_writable($pasta_imagens)) {
        echo 'Pasta de imagens indisponível para gravação. Verifique a hospedagem.';
        exit();
    }
    $novo_nome = date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($imagem_temp, $pasta_imagens . $novo_nome)) {
        echo 'Não foi possível salvar a imagem no servidor.';
        exit();
    }
    // Não apagar a imagem anterior: pode ser necessária para recuperação.
    $foto = $novo_nome;
}


if($categoria == ""){
	$categoria = 0;
}

if($valor_compra == ""){
	$valor_compra = 0;
}

if($valor_venda == ""){
	$valor_venda = 0;
}

if($nivel_estoque == ""){
	$nivel_estoque = 0;
}

if($val_promocional == ""){
	$val_promocional = 0;
}


if($id == ""){
	$query = $pdo->prepare("INSERT INTO $tabela SET nome = :nome, categoria = :categoria, valor_compra = :valor_compra, valor_venda = :valor_venda, descricao = :descricao, foto = :foto, nivel_estoque = :nivel_estoque, tem_estoque = :tem_estoque, ativo = 'Sim', url = :url, promocao = :promocao, combo = :combo, preparado = :preparado, delivery = :delivery, val_promocional = :val_promocional, unidade = :unidade, empresa = :id_empresa, codigo = :codigo ");
}else{
	$query = $pdo->prepare("UPDATE $tabela SET nome = :nome, categoria = :categoria, valor_compra = :valor_compra, valor_venda = :valor_venda, descricao = :descricao, foto = :foto, nivel_estoque = :nivel_estoque, tem_estoque = :tem_estoque, url = :url, promocao = :promocao, combo = :combo, preparado = :preparado, delivery = :delivery, val_promocional = :val_promocional, unidade = :unidade, codigo = :codigo WHERE id = :id AND empresa = :id_empresa");
}

foreach (['categoria','foto','nivel_estoque','tem_estoque','url','promocao','combo','preparado','delivery','id_empresa'] as $campo) {
    $query->bindValue(':'.$campo, $campo);
}
if ($id !== '') $query->bindValue(':id', $id, PDO::PARAM_INT);
$query->bindValue(":nome", "$nome");
$query->bindValue(":valor_venda", "$valor_venda");
$query->bindValue(":valor_compra", "$valor_compra");
$query->bindValue(":descricao", "$descricao");
$query->bindValue(":val_promocional", "$val_promocional");
$query->bindValue(":unidade", "$unidade");
$query->bindValue(":codigo", "$codigo");
if ($bc_meat) $pdo->beginTransaction();
try {
$query->execute();
$bc_saved_id = $id !== '' ? (int)$id : (int)$pdo->lastInsertId();
if ($bc_meat && $bc_weight && isset($bc_vals)) {
    $st = $pdo->prepare("INSERT INTO frigorifico_produtos_config (empresa, produto, peso_minimo, incremento, tolerancia_percentual) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE peso_minimo=VALUES(peso_minimo), incremento=VALUES(incremento), tolerancia_percentual=VALUES(tolerancia_percentual), ativo=1");
    $st->execute(array_merge([$id_empresa, $bc_saved_id], $bc_vals));
}
if ($bc_meat && $bc_weight && $bc_options !== null) {
    $st = $pdo->prepare("UPDATE frigorifico_produtos_opcoes SET ativo=0 WHERE empresa=? AND produto=?");
    $st->execute([$id_empresa,$bc_saved_id]);
    $st = $pdo->prepare("INSERT INTO frigorifico_produtos_opcoes (empresa,produto,tipo,nome,ordem,ativo) VALUES (?,?,?,?,?,1) ON DUPLICATE KEY UPDATE ordem=VALUES(ordem),ativo=1");
    foreach ($bc_options as $op) $st->execute(array_merge([$id_empresa,$bc_saved_id],$op));
}
if ($bc_meat) $pdo->commit();
} catch (Throwable $e) {
    if ($bc_meat && $pdo->inTransaction()) $pdo->rollBack();
    error_log($e->getMessage()); echo 'Não foi possível salvar o produto.'; exit;
}

// Configuração por produto; não interfere nas demais categorias.
$limite_mista = (int)($_POST['limite_proteinas_mista'] ?? 0);
$stmt_categoria_mista = $pdo->prepare("SELECT nome FROM categorias WHERE id = ? AND empresa = ? LIMIT 1");
$stmt_categoria_mista->execute([(int)$categoria, $id_empresa]);
$nome_categoria_mista = strtolower(trim((string)$stmt_categoria_mista->fetchColumn()));
if ($nome_categoria_mista === 'tapiocas salgadas' && in_array($limite_mista, [2, 3], true)) {
    $id_config_mista = $bc_saved_id;
    $stmt_mista = $pdo->prepare("INSERT INTO tapiocas_mistas_config (produto_id, empresa, limite_proteinas) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE empresa = VALUES(empresa), limite_proteinas = VALUES(limite_proteinas)");
    $stmt_mista->execute([$id_config_mista, $id_empresa, $limite_mista]);
} elseif ($id !== '') {
    $stmt_mista = $pdo->prepare("DELETE FROM tapiocas_mistas_config WHERE produto_id = ? AND empresa = ?");
    $stmt_mista->execute([(int)$id, $id_empresa]);
}
echo 'Salvo com Sucesso';

?>