<?php
if (($compras ?? 'ocultar') === 'ocultar') { echo 'Acesso não permitido.'; return; }
$empresaCompras = (int)($_SESSION['empresa_admin'] ?? 0);
if (!$empresaCompras || $empresaCompras !== (int)($_SESSION['empresa'] ?? 0)) { echo 'Selecione novamente o estabelecimento.'; return; }
$estados = ['Pendente','Aprovada','Rejeitada','Cancelada'];
$totais = array_fill_keys($estados,0);
try {
 $q = $pdo->prepare("SELECT status, COUNT(*) total FROM compras_solicitacoes WHERE empresa=? GROUP BY status");
 $q->execute([$empresaCompras]);
 foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $totais[$r['status']] = (int)$r['total'];
 $q = $pdo->prepare("SELECT id, prioridade, status, criado_em, observacao FROM compras_solicitacoes WHERE empresa=? ORDER BY id DESC LIMIT 100");
 $q->execute([$empresaCompras]);
 $solicitacoes = $q->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { echo 'Não foi possível consultar as solicitações.'; return; }
$esc = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
?>
<div class="card mt-3"><div class="card-body"><h2 class="h4"><i class="fa-solid fa-clipboard-list me-2"></i>Solicitações de Compra</h2><p class="mb-0">Acompanhe as solicitações do estabelecimento.</p></div></div>
<div class="row g-3 mb-3">
<?php foreach ($totais as $estado=>$total) { ?>
<div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div><?= $esc($estado) ?></div><strong class="fs-3"><?= $total ?></strong></div></div></div>
<?php } ?>
</div>
<div class="card"><div class="card-body"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Número</th><th>Data</th><th>Prioridade</th><th>Status</th><th>Observação</th></tr></thead><tbody>
<?php foreach ($solicitacoes as $s) { ?>
<tr><td><?= $esc($s['id']) ?></td><td><?= $esc($s['criado_em']) ?></td><td><?= $esc($s['prioridade']) ?></td><td><?= $esc($s['status']) ?></td><td><?= $esc($s['observacao']) ?></td></tr>
<?php } if (!$solicitacoes) { ?><tr><td colspan="5" class="text-center">Nenhuma solicitação cadastrada.</td></tr><?php } ?>
</tbody></table></div></div></div>
