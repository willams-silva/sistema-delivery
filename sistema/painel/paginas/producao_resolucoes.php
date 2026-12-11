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
 $u=$pdo->prepare("SELECT id FROM usuarios WHERE id=? AND empresa=? AND nivel='Administrador'");
 $u->execute([(int)($_SESSION['id']??0),$empresa]);
 $adminResolucao=(bool)$u->fetchColumn();
 if(empty($_SESSION['bc_resolucao_token']))$_SESSION['bc_resolucao_token']=bin2hex(random_bytes(32));
 $mensagemResolucao='';
 if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bc_simular'])){
  if(!$adminResolucao || !hash_equals($_SESSION['bc_resolucao_token'],(string)($_POST['token_resolucao']??''))){
   $mensagemResolucao='Operação não autorizada.';
  }else{
   $tipo=(string)($_POST['tipo_resolucao']??'');
   $origem=(string)($_POST['origem_resolucao']??'');
   $ref=(string)($_POST['venda_resolucao']??'');
   $motivo=trim((string)($_POST['motivo_resolucao']??''));
   $confirmacaoFisica=($_POST['retorno_fisico']??'')==='1';
   if(!in_array($tipo,['estorno','perda'],true)||!in_array($origem,['delivery','pdv'],true)||!preg_match('/^[0-9]{1,18}$/D',$ref)||$motivo===''||strlen($motivo)>255){
    $mensagemResolucao='Dados da resolução inválidos.';
   }else{
    $r=$pdo->prepare("SELECT tipo FROM producao_consumos_resolucoes WHERE empresa=? AND origem_venda=? AND referencia_venda=?");
    $r->execute([$empresa,$origem,$ref]);
    if($r->fetchColumn()!==false){$mensagemResolucao='Venda já resolvida.';}
    else{
     require_once __DIR__.'/../includes/producao_estorno.php';
     $previa=simularEstornoProducao($pdo,$empresa,$origem,$ref);
     $mensagemResolucao='Venda sem consumo registrado.';
     if($previa['possui_consumo_registrado']){
      require_once __DIR__.'/../includes/producao_financeiro.php';
      require_once __DIR__.'/../includes/producao_cancelamento.php';
      try{
       $pdo->beginTransaction();
       $avaliacao=avaliarCancelamentoProducao($pdo,$empresa,$origem,$ref);
       $financeiro=avaliarFinanceiroResolucaoProducao($pdo,$empresa,(int)$ref);
       $pdo->rollBack();
       $mensagemResolucao='Simulação: '.count($avaliacao['insumos']).' insumo(s). ';
       $mensagemResolucao.=$financeiro['consistencia_preliminar']?'Estorno financeiro preliminarmente consistente. ':('Pendências financeiras: '.implode(' | ',$financeiro['alertas']).' ');
       $mensagemResolucao.=$tipo==='estorno'?($confirmacaoFisica?'Retorno físico declarado para simulação. ':'Retorno físico não confirmado; estorno definitivo bloqueado. '):'Perda simulada sem devolução de insumos. ';
       $mensagemResolucao.='Responsável pela simulação: #'.(int)($_SESSION['id']??0).'. Nenhuma liberação definitiva ou alteração gravada.';
      }catch(Throwable $e){
       if($pdo->inTransaction())$pdo->rollBack();
       error_log('Simulação financeira de insumos: '.$e->getMessage());
       $mensagemResolucao='Não foi possível validar a situação financeira. Nenhuma alteração autorizada.';
      }
     }
    }
   }
  }
 }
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
<p class="text-muted">A resolução de insumos não devolve pagamentos. Confira a conciliação financeira separadamente.</p>
<?php if($mensagemResolucao!==''): ?><div class="alert alert-info"><?= $esc($mensagemResolucao) ?></div><?php endif; ?>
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
<button type="button" class="btn btn-outline-primary mb-2" id="bc-imprimir-consumos">Imprimir / Salvar PDF</button>
<button type="button" class="btn btn-outline-primary mb-2" id="bc-exportar-consumos">Exportar CSV exibido</button>
<div class="alert alert-info">Modo de homologação: as ações abaixo apenas simulam a resolução. Nenhum estoque será alterado.</div>
<div class="table-responsive"><table class="table table-bordered" id="bc-tabela-consumos">
<thead><tr><th>Canal</th><th>Venda</th><th>Insumos (registros)</th><th>Custo histórico</th><th>Resolução</th><th>Motivo</th><th>Responsável</th><th>Data</th><th>Financeiro</th><th class="bc-acao-resolucao">Ações</th></tr></thead><tbody>
<?php foreach($linhas as $l): ?>
<tr><td><?= $esc($l['origem_venda']) ?></td><td><?= $esc($l['referencia_venda']) ?></td><td><?= (int)$l['insumos'] ?></td><td>R$ <?= number_format((float)$l['custo'],2,',','.') ?></td><td><?= $esc($l['tipo']??'Sem resolução') ?></td><td><?= $esc($l['motivo']??'—') ?></td><td><?= $esc($l['usuario_id']??'—') ?></td><td><?= $esc($l['criado_em']??'—') ?></td><td><?php if(preg_match('/^[0-9]{1,18}$/D',(string)$l['referencia_venda'])): ?><a href="paginas/vendas/visualizar_estornos.php?venda_id=<?= $esc($l['referencia_venda']) ?>" target="_blank" rel="noopener">Consultar estornos</a><?php else: ?>Revisão manual<?php endif; ?></td><td class="bc-acao-resolucao"><?php if($adminResolucao && !$l['tipo'] && in_array($l['origem_venda'],['delivery','pdv'],true)): ?><button type="button" class="btn btn-sm btn-outline-success bc-simular-resolucao" data-tipo="estorno" data-origem="<?= $esc($l['origem_venda']) ?>" data-venda="<?= $esc($l['referencia_venda']) ?>">Estorno</button> <button type="button" class="btn btn-sm btn-outline-danger bc-simular-resolucao" data-tipo="perda" data-origem="<?= $esc($l['origem_venda']) ?>" data-venda="<?= $esc($l['referencia_venda']) ?>">Perda</button><?php else: ?>—<?php endif; ?></td></tr>
<?php endforeach; if(!$linhas): ?><tr><td colspan="10">Nenhum consumo registrado.</td></tr><?php endif; ?>
</tbody></table></div></div></div>
<script>
(function(){
 document.querySelectorAll('.bc-simular-resolucao').forEach(function(btn){
 btn.addEventListener('click',function(){
 const tipo=btn.dataset.tipo;
 const motivo=window.prompt('Simulação de '+tipo+' da venda '+btn.dataset.venda+'. Informe o motivo (obrigatório, até 255 caracteres):');
 if(motivo===null)return;
 if(!motivo.trim()||motivo.trim().length>255){alert('Informe um motivo válido.');return;}
 const efeito=tipo==='estorno'?'devolver os insumos originalmente consumidos':'registrar perda sem devolver insumos';
 if(!window.confirm('Simular '+efeito+'? Nenhuma alteração será gravada.'))return;
 const retornoFisico=tipo==='estorno' && window.confirm('Todos os insumos históricos podem retornar fisicamente ao estoque em condições seguras? Esta declaração é apenas para homologação.');
 const form=document.createElement('form');form.method='POST';form.action=location.href;
 const campos={retorno_fisico:retornoFisico?'1':'0',bc_simular:'1',token_resolucao:<?= json_encode($_SESSION['bc_resolucao_token']) ?>,tipo_resolucao:tipo,origem_resolucao:btn.dataset.origem,venda_resolucao:btn.dataset.venda,motivo_resolucao:motivo.trim()};
 Object.entries(campos).forEach(([k,v])=>{const el=document.createElement('input');el.type='hidden';el.name=k;el.value=v;form.appendChild(el);});
 document.body.appendChild(form);form.submit();
 });
 });
 const imprimir=document.getElementById('bc-imprimir-consumos');
 if(imprimir)imprimir.addEventListener('click',function(){
 const w=window.open('','_blank');
 if(!w){alert('Permita pop-ups para imprimir o relatório.');return;}
 const d=w.document;
 d.title='Rainha das Tapiocas - Consumos e Perdas';
 const style=d.createElement('style');
 style.textContent='@page{size:A4 landscape;margin:12mm}body{font:12px Arial,sans-serif;color:#222}h1{color:#70482e;font-size:22px}table{width:100%;border-collapse:collapse;table-layout:auto}th,td{border:1px solid #bbb;padding:6px;overflow-wrap:anywhere}th{background:#eee}thead{display:table-header-group}tr{break-inside:avoid}p{margin:8px 0}';
 d.head.appendChild(style);
 function add(tag,value){const el=d.createElement(tag);el.textContent=value;d.body.appendChild(el);}
 add('h1','Rainha das Tapiocas');
 add('h2','Relatório de Consumos, Estornos e Perdas');
 const filtros=new URLSearchParams(location.search);
 add('p','Venda: '+(filtros.get('venda')||'Todas')+' | Canal: '+(filtros.get('canal')||'Todos')+' | Situação: '+(filtros.get('situacao')||'Todas'));
 add('p','Data da resolução: '+(filtros.get('inicio')||'Sem início')+' até '+(filtros.get('fim')||'Sem fim'));
 add('p','Emitido em: '+new Date().toLocaleString('pt-BR')+' | Até 100 registros exibidos.');
 add('p',<?= json_encode('Estornos: R$ '.number_format($totais['estorno'],2,',','.').' | Perdas: R$ '.number_format($totais['perda'],2,',','.').' | Sem resolução: R$ '.number_format($totais['pendente'],2,',','.'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>);
 const tabela=document.getElementById('bc-tabela-consumos');
 if(tabela){const copia=d.importNode(tabela,true);copia.querySelectorAll('.bc-acao-resolucao').forEach(el=>el.remove());d.body.appendChild(copia);}
 w.focus();w.print();
 });
 const b=document.getElementById('bc-exportar-consumos');
 if(!b)return;
 b.addEventListener('click',function(){
 const csv=Array.from(document.querySelectorAll('#bc-tabela-consumos tr')).map(tr=>Array.from(tr.cells).filter(td=>!td.classList.contains("bc-acao-resolucao")).map(td=>{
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
}catch(Exception $e){error_log('Consulta de resoluções: '.$e->getMessage());echo '<div class="alert alert-warning">Não foi possível consultar os consumos.</div>';}
