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
 $inicio=(string)($_GET['inicio']??'');$fim=(string)($_GET['fim']??'');
 $dataValida=static function($d){$dt=DateTimeImmutable::createFromFormat('!Y-m-d',$d);return $dt && $dt->format('Y-m-d')===$d;};
 if(($inicio!==''&&!$dataValida($inicio))||($fim!==''&&!$dataValida($fim))||($inicio!==''&&$fim!==''&&$inicio>$fim)){echo 'Período inválido.';return;}
 $where='c.empresa=?';$args=[$empresa];
 if(in_array($canal,['delivery','pdv'],true)){$where.=' AND c.origem_venda=?';$args[]=$canal;}
 if(in_array($situacao,['estorno','perda'],true)){$where.=' AND r.tipo=?';$args[]=$situacao;}
 elseif($situacao==='pendente')$where.=' AND r.tipo IS NULL';
 if($venda!==''){$where.=' AND c.referencia_venda=?';$args[]=$venda;}
 if($inicio!==''){$where.=' AND r.criado_em>=?';$args[]=$inicio.' 00:00:00';}
 if($fim!==''){$where.=' AND r.criado_em<DATE_ADD(?, INTERVAL 1 DAY)';$args[]=$fim;}
 $q=$pdo->prepare("SELECT c.origem_venda,c.referencia_venda,COUNT(*) AS insumos,SUM(c.custo_total) AS custo,r.tipo,r.motivo,r.usuario_id,r.criado_em FROM producao_consumos c LEFT JOIN producao_consumos_resolucoes r ON r.empresa=c.empresa AND r.origem_venda=c.origem_venda AND r.referencia_venda=c.referencia_venda WHERE ".$where." GROUP BY c.origem_venda,c.referencia_venda,r.tipo,r.motivo,r.usuario_id,r.criado_em ORDER BY r.criado_em DESC,c.referencia_venda DESC LIMIT 100");
 $q->execute($args);$linhas=$q->fetchAll(PDO::FETCH_ASSOC);
 $totais=['estorno'=>0.0,'perda'=>0.0,'pendente'=>0.0];
 foreach($linhas as $l)$totais[$l['tipo']??'pendente']+=(float)$l['custo'];

?>
<div class="card"><div class="card-body">
<h4>Consumos, estornos e perdas</h4>
<p class="text-muted">Consulta de até 100 registros, ordenados pela data da resolução e referência de venda. Operações de estoque ainda desativadas.</p>
<form method="get" action="index.php" class="row g-2 mb-3">
<input type="hidden" name="pagina" value="producao_resolucoes">
<div class="col-md-3"><label>Venda</label><input class="form-control" name="venda" maxlength="100" value="<?= $esc($venda) ?>"></div>
<div class="col-md-3"><label>Canal</label><select class="form-select" name="canal"><?php foreach([''=>'Todos','delivery'=>'Delivery','pdv'=>'PDV'] as $k=>$v): ?><option value="<?= $esc($k) ?>" <?= $canal===$k?'selected':'' ?>><?= $esc($v) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label>Situação</label><select class="form-select" name="situacao"><?php foreach([''=>'Todas','pendente'=>'Sem resolução','estorno'=>'Estorno','perda'=>'Perda'] as $k=>$v): ?><option value="<?= $esc($k) ?>" <?= $situacao===$k?'selected':'' ?>><?= $esc($v) ?></option><?php endforeach; ?></select></div>
<div class="col-md-3"><label>Resolução de</label><input type="date" name="inicio" class="form-control" value="<?= $esc($inicio) ?>"></div>
<div class="col-md-3"><label>Resolução até</label><input type="date" name="fim" class="form-control" value="<?= $esc($fim) ?>"></div>
<div class="col-md-3 align-self-end"><button class="btn btn-primary">Filtrar</button> <a class="btn btn-light" href="index.php?pagina=producao_resolucoes">Limpar</a></div>
</form>
<p class="text-muted">O período considera a data da resolução; consumos sem resolução não aparecem quando há filtro de data.</p>
<div class="row g-2 mb-3"><?php foreach(['estorno'=>'Estornos','perda'=>'Perdas','pendente'=>'Sem resolução'] as $k=>$v): ?><div class="col-md-4"><div class="border rounded p-3"><?= $esc($v) ?> (registros exibidos)<br><strong>R$ <?= number_format($totais[$k],2,',','.') ?></strong></div></div><?php endforeach; ?></div>
<button type="button" class="btn btn-outline-primary mb-2" id="bc-exportar-consumos">Exportar CSV exibido</button>
<div class="table-responsive"><table class="table table-bordered" id="bc-tabela-consumos">
<thead><tr><th>Canal</th><th>Venda</th><th>Insumos (registros)</th><th>Custo histórico</th><th>Resolução</th><th>Motivo</th><th>Responsável</th><th>Data</th></tr></thead><tbody>
<?php foreach($linhas as $l): ?>
<tr><td><?= $esc($l['origem_venda']) ?></td><td><?= $esc($l['referencia_venda']) ?></td><td><?= (int)$l['insumos'] ?></td><td>R$ <?= number_format((float)$l['custo'],2,',','.') ?></td><td><?= $esc($l['tipo']??'Sem resolução') ?></td><td><?= $esc($l['motivo']??'—') ?></td><td><?= $esc($l['usuario_id']??'—') ?></td><td><?= $esc($l['criado_em']??'—') ?></td></tr>
<?php endforeach; if(!$linhas): ?><tr><td colspan="8">Nenhum consumo registrado.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<script>
(function(){
 const b=document.getElementById('bc-exportar-consumos');
 if(!b)return;
 b.addEventListener('click',function(){
 const csv=Array.from(document.querySelectorAll('#bc-tabela-consumos tr')).map(tr=>Array.from(tr.cells).map(td=>{
 let v=td.textContent.trim();
 if(/^[=+@-]/.test(v))v="'"+v;
 return '"'+v.replace(/"/g,'""')+'"';
 }).join(';')).join('\r\n');
 const url=URL.createObjectURL(new Blob(['\uFEFF',csv],{type:'text/csv;charset=utf-8'}));
 const a=document.createElement('a');a.href=url;a.download='consumos-perdas.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
 });
})();
</script>
<?php
}catch(PDOException $e){error_log('Consulta de resoluções: '.$e->getMessage());echo '<div class="alert alert-warning">Não foi possível consultar os consumos.</div>';}
