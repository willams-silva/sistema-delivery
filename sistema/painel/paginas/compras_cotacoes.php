<?php
if (($_SESSION['nivel'] ?? '') !== 'Administrador' && ($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaCot = (int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaCot || $empresaCot !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$escCot = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$totaisCot = ['Aberta'=>0,'Encerrada'=>0,'Cancelada'=>0];
try {
 $q=$pdo->prepare("SELECT c.status,COUNT(*) total FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.empresa=? GROUP BY c.status");
 $q->execute([$empresaCot]);
 foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $totaisCot[$r['status']]=(int)$r['total'];
 $q=$pdo->prepare("SELECT c.id,c.solicitacao,c.status,c.criado_em,c.prazo_resposta,c.observacao,(SELECT COUNT(*) FROM compras_cotacoes_propostas p WHERE p.cotacao=c.id) fornecedores FROM compras_cotacoes c JOIN compras_solicitacoes s ON s.id=c.solicitacao AND s.empresa=c.empresa WHERE c.empresa=? ORDER BY c.id DESC LIMIT 100");
 $q->execute([$empresaCot]); $cotacoes=$q->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { echo '<div class="alert alert-warning">Não foi possível consultar as cotações. Verifique se a migração compras_cotacoes.sql foi executada.</div>'; return; }
?>
<div class="card mt-3"><div class="card-body"><h2 class="h4"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Cotações de Fornecedores</h2><p class="mb-0">Acompanhe as cotações do estabelecimento.</p></div></div>
<div class="row g-3 mb-3">
<?php foreach ($totaisCot as $status=>$total) { ?>
<div class="col-12 col-md-4"><div class="card h-100"><div class="card-body"><div><?= $escCot($status) ?></div><strong class="fs-3"><?= $total ?></strong></div></div></div>
<?php } ?>
</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Cotação</th><th>Solicitação</th><th>Data</th><th>Prazo de resposta</th><th>Fornecedores</th><th>Status</th></tr></thead><tbody>
<?php foreach ($cotacoes as $c) { ?>
<tr><td><?= $escCot($c['id']) ?></td><td><?= $escCot($c['solicitacao']) ?></td><td><?= $escCot($c['criado_em']) ?></td><td><?= $escCot($c['prazo_resposta'] ?? '—') ?></td><td><?= (int)$c['fornecedores'] ?></td><td><?= $escCot($c['status']) ?></td></tr>
<?php } if (!$cotacoes) { ?><tr><td colspan="6" class="text-center">Nenhuma cotação cadastrada.</td></tr><?php } ?>
</tbody></table></div></div></div>
