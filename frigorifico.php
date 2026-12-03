<?php
@session_start();
if (($_SESSION['url_site'] ?? '') !== 'atacadaodascarnes') { http_response_code(403); exit('Catálogo indisponível.'); }
require_once 'cabecalho.php';
if ($url_site !== 'atacadaodascarnes' || empty($id_empresa)) { exit('Loja indisponível.'); }
function bc_meat_escape($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$stmt=$pdo->prepare("SELECT id,nome FROM categorias WHERE empresa=? AND url=? LIMIT 1");
$stmt->execute([$id_empresa, (string)($_GET['url'] ?? '')]);
$cat=$stmt->fetch(PDO::FETCH_ASSOC);
$products=[];
if ($cat) {
$stmt=$pdo->prepare("SELECT p.*, u.nome AS bc_unidade_nome FROM produtos p LEFT JOIN unidade_medida u ON u.id=p.unidade AND u.empresa=p.empresa WHERE p.empresa=? AND p.categoria=? AND p.ativo='Sim' AND (p.tem_estoque='Não' OR p.estoque>0) ORDER BY p.nome");
$stmt->execute([$id_empresa,$cat['id']]);
$products=$stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<style>
.bc-meat-page{max-width:900px;margin:85px auto 30px;padding:16px;color:#111}
.bc-meat-header{position:fixed;top:0;left:0;right:0;z-index:1000;background:#0b0b0b;color:white;border-bottom:3px solid #e30613;padding:16px;display:flex;align-items:center;gap:16px}
.bc-meat-header a{color:white;background:#e30613;padding:9px 15px;border-radius:10px}
.bc-meat-card{background:white;border:1px solid #ddd;border-radius:16px;padding:16px;margin:16px 0}
.bc-meat-card img{width:100px;height:100px;object-fit:cover;border-radius:12px;float:right;margin-left:12px}
.bc-meat-card label{display:block;font-weight:600;margin-top:12px}
.bc-meat-card select,.bc-meat-card textarea,.bc-meat-card input{width:100%;border:1px solid #ccc;border-radius:8px;padding:10px}
.bc-meat-price{color:#e30613;font-weight:800;font-size:20px}
.bc-meat-note{background:#fce8ea;color:#9b111e;padding:12px;border-radius:10px}
</style>
<header class="bc-meat-header"><a href="/site/atacadaodascarnes" aria-label="Voltar">←</a><strong><?=bc_meat_escape($cat['nome'] ?? 'Catálogo')?></strong></header>
<main class="bc-meat-page">
<p class="bc-meat-note">Prévia de seleção de carnes. Venda por peso e envio ao carrinho serão habilitados após a configuração dos produtos e validação do pagamento.</p>
<?php foreach($products as $p): if (($p['delivery'] ?? '') === 'Não') continue;
$unit=mb_strtolower(trim((string)($p['bc_unidade_nome'] ?? '')), 'UTF-8');
$isKg=in_array($unit,['kg','quilo','quilos','quilograma','quilogramas'],true);
$isUn=in_array($unit,['un','und','unidade','unidades','un.'],true);
$price=(float)$p['valor_venda']; if ($p['promocao']==='Sim' && (float)$p['val_promocional']>0 && (float)$p['val_promocional']<$price) $price=(float)$p['val_promocional'];
?>
<section class="bc-meat-card" data-price="<?=bc_meat_escape($price)?>">
<img src="/media-delivery.php?tipo=produtos&amp;arquivo=<?=rawurlencode($p['foto'])?>" alt="">
<h3><?=bc_meat_escape($p['nome'])?></h3><p><?=bc_meat_escape($p['descricao'])?></p>
<p>Preço cadastrado: <strong class="bc-meat-price">R$ <?=number_format($price,2,',','.')?> <?= $isKg ? '/ KG' : ($isUn ? '/ UN' : '') ?></strong></p>
<?php if ($isKg): ?>
<label>Simular peso (KG)<select class="bc-weight"><option value="0.5">500 g</option><option value="1" selected>1 KG</option><option value="1.5">1,5 KG</option><option value="2">2 KG</option><option value="3">3 KG</option></select></label>
<label>Preferência de corte<select><option>Corte original</option><option>Bifes</option><option>Cubos</option><option>Tiras</option></select></label>
<label>Preferência de preparo<select><option>Sem alteração</option><option>Retirar excesso de gordura</option></select></label>
<?php elseif ($isUn): ?>
<label>Quantidade<input class="bc-weight" type="number" min="1" max="999" step="1" value="1"></label>
<?php else: ?>
<p class="bc-meat-note">Configure a unidade de medida deste produto como KG ou UN no painel administrativo.</p>
<?php endif; ?>
<label>Observações<textarea rows="2" maxlength="255"></textarea></label>
<p>Valor estimado: <strong class="bc-meat-price bc-estimate">R$ <?=number_format($price,2,',','.')?></strong></p>
<button type="button" class="btn btn-secondary" disabled>Adicionar ao carrinho (em configuração)</button>
</section>
<?php endforeach; ?>
<?php if (!$products): ?><p>Nenhum produto disponível nesta categoria.</p><?php endif; ?>
</main>
<script>document.querySelectorAll('.bc-meat-card').forEach(function(card){var field=card.querySelector('.bc-weight');if(!field)return;field.addEventListener('input',function(){card.querySelector('.bc-estimate').textContent=(Number(card.dataset.price)*Number(this.value)).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});});});</script>
</body></html>
