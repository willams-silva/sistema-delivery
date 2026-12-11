<?php
@session_start();
require_once("verificar.php");
require_once("../conexao.php");
if (!isset($estoque) || $estoque==='ocultar') { echo 'Acesso não autorizado.'; return; }
$empresa=(int)($_SESSION['empresa_admin']??0);
if($empresa<=0)$empresa=(int)($_SESSION['empresa']??0);
if($empresa<=0)return;
$esc=static function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
try{
 $q=$pdo->prepare("SELECT empresa FROM config WHERE empresa=? AND url_site='rainhadastapiocas'");
 $q->execute([$empresa]);
 if(!$q->fetchColumn()){echo 'Consulta indisponível para este estabelecimento.';return;}
 $canal=(string)($_GET['canal']??'');
 $situacao=(string)($_GET['situacao']??'');
 $venda=trim((string)($_GET['venda']??''));
 $where='c.empresa=?';$args=[$empresa];
 if(in_array($canal,['delivery','pdv'],true)){$where.=' AND c.origem_venda=?';$args[]=$canal;}
 if(in_array($situacao,['estorno','perda'],true)){$where.=' AND r.tipo=?';$args[]=$situacao;}
 elseif($situacao==='pendente')$where.=' AND r.tipo IS NULL';
 if($venda!==''){$where.=' AND c.referencia_venda=?';$args[]=$venda;}
 $q=$pdo->prepare("SELECT c.origem_venda,c.referencia_venda,COUNT(*) AS insumos,SUM(c.custo_total) AS custo,r.tipo,r.motivo,r.usuario_id,r.criado_em FROM producao_consumos c LEFT JOIN producao_consumos_resolucoes r ON r.empresa=c.empresa AND r.origem_venda=c.origem_venda AND r.referencia_venda=c.referencia_venda WHERE ".$where." GROUP BY c.origem_venda,c.referencia_venda,r.tipo,r.motivo,r.usuario_id,r.criado_em ORDER BY c.referencia_venda DESC LIMIT 100");
 $q->execute($args);$linhas=$q->fetchAll(PDO::FETCH_ASSOC);
?>
<div class="card"><div class="card-body">
<h4>Consumos, estornos e perdas</h4>
<p class="text-muted">Consulta dos últimos 100 registros por referência de venda. Operações de estoque ainda desativadas.</p>
<form method="get" action="index.php" class="row g-2 mb-3">
<input type="hidden" name="pagina" value="producao_resolucoes">
<div class="col-md-3"><label>Venda</label><input class="form-control" name="venda" maxlength="100" value="<?= $esc($venda) ?>"></div>
<div class="col-md-3"><label>Canal</label><select class="form-select" name="canal"><?php foreach([''=>'Todos','delivery'=>'Delivery','pdv'=>'PDV'] as $k=>$v): ?><option value="<?= $esc($k) ?>" <?= $canal===$k?'selected':'' ?>><?= $esc($v) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label>Situação</label><select class="form-select" name="situacao"><?php foreach([''=>'Todas','pendente'=>'Sem resolução','estorno'=>'Estorno','perda'=>'Perda'] as $k=>$v): ?><option value="<?= $esc($k) ?>" <?= $situacao===$k?'selected':'' ?>><?= $esc($v) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3 align-self-end"><button class="btn btn-primary">Filtrar</button> <a class="btn btn-light" href="index.php?pagina=producao_resolucoes">Limpar</a></div>
</form>
<div class="table-responsive"><table class="table table-bordered">
<thead><tr><th>Canal</th><th>Venda</th><th>Insumos (registros)</th><th>Custo histórico</th><th>Resolução</th><th>Motivo</th><th>Responsável</th><th>Data</th></tr></thead><tbody>
<?php foreach($linhas as $l): ?>
<tr><td><?= $esc($l['origem_venda']) ?></td><td><?= $esc($l['referencia_venda']) ?></td><td><?= (int)$l['insumos'] ?></td><td>R$ <?= number_format((float)$l['custo'],2,',','.') ?></td><td><?= $esc($l['tipo']??'Sem resolução') ?></td><td><?= $esc($l['motivo']??'—') ?></td><td><?= $esc($l['usuario_id']??'—') ?></td><td><?= $esc($l['criado_em']??'—') ?></td></tr>
<?php endforeach; if(!$linhas): ?><tr><td colspan="8">Nenhum consumo registrado.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<?php
}catch(PDOException $e){error_log('Consulta de resoluções: '.$e->getMessage());echo '<div class="alert alert-warning">Não foi possível consultar os consumos.</div>';}
