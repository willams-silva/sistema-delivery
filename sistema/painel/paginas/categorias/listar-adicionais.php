<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../../conexao.php';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit('Método não permitido'); }
$empresa = (int) ($_SESSION['empresa'] ?? 0);
$operador = (int) ($_SESSION['id'] ?? 0);
if ($empresa < 1 || $operador < 1 || empty($_SESSION['aut_token_SaL1P'])) { http_response_code(403); exit('Sessão inválida'); }
$auth = $pdo->prepare("SELECT empresa, nivel FROM usuarios WHERE id = ? AND ativo = 'Sim'");
$auth->execute([$operador]);
$user = $auth->fetch(PDO::FETCH_ASSOC);
if (!$user || ((int)$user['empresa'] !== $empresa && !((int)$user['empresa'] === 0 && $user['nivel'] === 'Administrador'))) { http_response_code(403); exit('Operador não autorizado'); }
if ($user['nivel'] !== 'Administrador') {
    $auth = $pdo->prepare("SELECT 1 FROM usuarios_permissoes up JOIN acessos a ON a.id = up.permissao WHERE up.usuario = ? AND a.empresa = ? AND a.chave = 'categorias' LIMIT 1");
    $auth->execute([$operador, $empresa]);
    if (!$auth->fetchColumn()) { http_response_code(403); exit('Sem permissão'); }
}

$id_empresa=$empresa;
require_once("../../buscar_config.php");
$empresa=(int)($_SESSION['empresa'] ?? 0);
$id=filter_var($_POST['id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
if (!$id || $empresa<=0 || (int)($_SESSION['id'] ?? 0)<=0) exit('Sessão ou categoria inválida.');
$q=$pdo->prepare("SELECT nome,grupos_adicionais FROM categorias WHERE id=? AND empresa=?");
$q->execute([$id,$empresa]);
$cat=$q->fetch(PDO::FETCH_ASSOC);
if (!$cat) exit('Categoria não localizada.');
$grupos=$cat['grupos_adicionais'] ?? ((($url_site ?? '')==='rainhadastapiocas' && strtolower(trim($cat['nome']))==='tapiocas salgadas')?'Sim':'Não');
echo '<span hidden data-grupos-adicionais="'.($grupos==='Sim'?'Sim':'Não').'"></span>';
$query=$pdo->prepare("SELECT * FROM adicionais_cat WHERE categoria=? AND empresa=? ORDER BY id DESC");
$query->execute([$id,$empresa]);
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if ($total_reg > 0) {

	echo <<<HTML
	<small>
	<div class="table-responsive"><table class="table table-hover table-bordered text-nowrap border-bottom dt-responsive">
	<thead> 
	<tr> 
	<th>Nome</th>
	<th>Tipo</th>
	<th>Valor</th>
	<th>Ações</th>
	</tr> 
	</thead> 
	<tbody>	
HTML;

	for ($i = 0; $i < $total_reg; $i++) {
		foreach ($res[$i] as $key => $value) {
		}
		$id = $res[$i]['id'];
		$nome = $res[$i]['nome'];
		$valor = $res[$i]['valor'];
        $valorF = 'R$ '.number_format((float)$valor,2,',','.');
		$tipo = $res[$i]['tipo'] ?? 'adicional';
		$tipoF = ['adicional' => 'Adicional', 'opcional' => 'Opcional', 'proteina' => 'Proteína'][$tipo] ?? 'Tipo desconhecido';
		$parametrosEditar = htmlspecialchars(json_encode([(int)$id, $nome, (string)$valor, $tipo], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
		$ativo = $res[$i]['ativo'];
        $nome=htmlspecialchars((string)$nome,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');



		if ($ativo == 'Sim') {
			$icone = 'fa-check-square';
			$titulo_link = 'Desativar Item';
			$acao = 'Não';
			$classe_linha = '';
		} else {
			$icone = 'fa-square-o';
			$titulo_link = 'Ativar Item';
			$acao = 'Sim';
			$classe_linha = '#c4c4c4';
		}



		echo <<<HTML
<tr>
<td style="color:{$classe_linha}">{$nome}</td>
<td>{$tipoF}</td>
<td style="color:{$classe_linha}">{$valorF}</td>
<td>
	


<div class="dropdown" style="display: inline-block;">                      
	<a href="#" aria-expanded="false" aria-haspopup="true" data-bs-toggle="dropdown" class="dropdown btn btn-danger-light btn-sm"><i class="fe fe-trash-2 text-danger"></i> 
	</a>
		<div class="dropdown-menu tx-13">
			<div class="dropdown-item-text botao_excluir_listar">
			<p>Confirmar Exclusão? <a href="#" onclick="excluirAdc('{$id}')"><span class="botao_excluir_listar_sim">Sim</span></a></p>
			</div>
		</div>
</div>


		<a class="btn btn-success-light btn-sm" href="#" onclick="ativarAdc('{$id}', '{$acao}')" title="{$titulo_link}"><i class="fa {$icone}"></i></a>

		<a class="btn btn-info-light btn-sm" href="#" onclick="editarAdc(...JSON.parse(this.dataset.dados))" data-dados='{$parametrosEditar}' title="Editar item" aria-label="Editar item"><i class="fa fa-edit"></i></a>

</td>
</tr>
HTML;
	}

	echo <<<HTML
	</tbody>
	</table></div>
	<div class="text-center" id="mensagem-excluir-ing"></div>
	</small>
HTML;
} else {
	echo '<small>Nenhum adicional, opcional ou proteína cadastrado.</small>';
}
