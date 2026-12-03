<?php
@session_start();
if (($_GET['loja'] ?? $_SESSION['url_site'] ?? '') !== 'atacadaodascarnes') { http_response_code(403); exit('Catálogo indisponível.'); }
require_once 'cabecalho.php';
if ($url_site !== 'atacadaodascarnes' || empty($id_empresa)) { exit('Loja indisponível.'); }
if(empty($_SESSION['bc_meat_csrf'])) $_SESSION['bc_meat_csrf']=bin2hex(random_bytes(32));
function bc_meat_escape($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
$stmt=$pdo->prepare("SELECT id,nome FROM categorias WHERE empresa=? AND url=? LIMIT 1");
$stmt->execute([$id_empresa, (string)($_GET['url'] ?? '')]);
$cat=$stmt->fetch(PDO::FETCH_ASSOC);
$products=[];
if ($cat) {
$stmt=$pdo->prepare("SELECT p.*, u.nome AS bc_unidade_nome,u.unidade AS bc_unidade_sigla FROM produtos p LEFT JOIN unidade_medida u ON u.id=p.unidade AND u.empresa=p.empresa WHERE p.empresa=? AND p.categoria=? AND p.ativo='Sim' AND (p.tem_estoque='Não' OR p.estoque>0) ORDER BY p.nome");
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
 
.bc-meat-page{max-width:1200px}
.bc-meat-card[data-product]{display:grid;grid-template-columns:minmax(0, 40%) minmax(0, 1fr);gap:24px;padding:24px;box-shadow:0 4px 18px #4509090c}
.bc-meat-card[data-product]>img{float:none;width:100%;height:auto;aspect-ratio:1;object-fit:cover;margin:0;border-radius:16px}
.bc-meat-details{min-width:0;color:#242424}
.bc-meat-details h3{font-size:30px;font-weight:800;color:#450909;margin:0 0 8px}
.bc-meat-details select,.bc-meat-details textarea,.bc-meat-details input{background:#fff;color:#242424;border-color:#d8caca;min-height:44px}
.bc-meat-details label{color:#450909}
.bc-meat-details .bc-add{width:100%;min-height:48px;border-radius:12px;font-weight:700;background:#b50909!important}
.bc-meat-options{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.bc-meat-total{background:#fbe4e4;padding:14px;border-radius:12px;margin:16px 0}
.bc-meat-header{background:#450909;justify-content:center}
.bc-meat-header .bc-cart-link{margin-left:auto;border-radius:30px;background:#b50909;white-space:nowrap}
.bc-meat-header .bc-cart-count{background:#fff;color:#450909;border-radius:50%;display:inline-flex;min-width:24px;height:24px;align-items:center;justify-content:center}
#bc-meat-cart{scroll-margin-top:90px}
@media(max-width:700px){.bc-meat-card[data-product]{grid-template-columns:1fr;padding:14px;gap:14px}.bc-meat-card[data-product]>img{max-height:320px;object-fit:contain}.bc-meat-options{grid-template-columns:1fr}.bc-meat-header .bc-cart-link{display:none}}
</style>
<header class="bc-meat-header"><a href="/site/atacadaodascarnes" aria-label="Voltar">←</a><strong><?=bc_meat_escape($cat['nome'] ?? 'Catálogo')?></strong><a class="bc-cart-link" href="#bc-meat-cart"><i class="bi bi-bag"></i> Meu carrinho <span class="bc-cart-count"><?=count($_SESSION['bc_meat_test_cart'][$id_empresa] ?? [])?></span></a></header>
<main class="bc-meat-page">
<p class="bc-meat-note">Carrinho de teste: valores estimados, sem cobrança ou baixa de estoque.</p>
<?php foreach($products as $p): if (($p['delivery'] ?? '') === 'Não') continue;
$units=array_map(function($v){return mb_strtolower(trim((string)$v),'UTF-8');},[$p['bc_unidade_sigla'],$p['bc_unidade_nome']]);
$isKg=(bool)array_intersect($units,['kg','quilo','quilos','quilograma','quilogramas']);
$isUn=(bool)array_intersect($units,['un','und','unidade','unidades','un.']);
$price=(float)$p['valor_venda']; if ($p['promocao']==='Sim' && (float)$p['val_promocional']>0 && (float)$p['val_promocional']<$price) $price=(float)$p['val_promocional'];
?>
<section class="bc-meat-card" data-product="<?= (int)$p['id'] ?>" data-price="<?=bc_meat_escape($price)?>">
<img src="/media-delivery.php?tipo=produtos&amp;arquivo=<?=rawurlencode($p['foto'])?>" alt="">
<div class="bc-meat-details"><h3><?=bc_meat_escape($p['nome'])?></h3><p><?=bc_meat_escape($p['descricao'])?></p>
<p>Preço: <strong class="bc-meat-price">R$ <?=number_format($price,2,',','.')?> <?= $isKg ? '/ KG' : ($isUn ? '/ UN' : '') ?></strong></p>
<?php if ($isKg): ?>
<label>Escolha o peso (KG)<select class="bc-weight"><option value="0.5">500 g</option><option value="1" selected>1 KG</option><option value="1.5">1,5 KG</option><option value="2">2 KG</option><option value="3">3 KG</option></select></label>
<div class="bc-meat-options"><label>Preferência de corte<select class="bc-cut"><option>Corte original</option><option>Bifes</option><option>Cubos</option><option>Tiras</option></select></label>
<label>Preferência de preparo<select class="bc-prep"><option>Sem alteração</option><option>Retirar excesso de gordura</option></select></label></div>
<?php elseif ($isUn): ?>
<label>Quantidade<input class="bc-weight" type="number" min="1" max="999" step="1" value="1"></label>
<?php else: ?>
<p class="bc-meat-note">Configure a unidade de medida deste produto como KG ou UN no painel administrativo.</p>
<?php endif; ?>
<label>Observações (opcional)<textarea rows="2" maxlength="255" placeholder="Ex.: embalar separadamente"></textarea></label>
<p class="bc-meat-total">Valor estimado: <strong class="bc-meat-price bc-estimate">R$ <?=number_format($price,2,',','.')?></strong></p>
<button type="button" class="btn bc-add" style="background:#e30613;color:white" <?=($isKg!==$isUn && $price>0)?'':'disabled'?>>Adicionar ao carrinho de teste</button><p class="bc-result" role="status"></p></div>
</section>
<?php endforeach; ?>
<?php if (!$products): ?><p>Nenhum produto disponível nesta categoria.</p><?php endif; ?>
<section id="bc-meat-cart" class="bc-meat-card"><h3>Carrinho de teste</h3><?php $sum=0; foreach(($_SESSION['bc_meat_test_cart'][$id_empresa] ?? []) as $key=>$item): $sum+=$item['centavos']; ?><div class="bc-meat-cart-item"><?=bc_meat_escape($item['nome'])?> — <?=number_format($item['mil']/1000,$item['unidade']==='KG'?3:0,',','.')?> <?=bc_meat_escape($item['unidade'])?> — R$ <?=number_format($item['centavos']/100,2,',','.')?><br><small><?=bc_meat_escape(implode(' · ',array_filter([$item['corte'],$item['preparo'],$item['obs']])))?></small> <label>Alterar <?= $item['unidade']==='KG'?'peso (KG)':'quantidade (UN)' ?><input class="bc-edit-qty" type="number" min="<?= $item['unidade']==='KG'?'0.5':'1' ?>" step="<?= $item['unidade']==='KG'?'0.5':'1' ?>" max="999" value="<?=bc_meat_escape($item['mil']/1000)?>"></label><button type="button" class="btn btn-outline-danger bc-edit" data-item="<?=(int)$key?>">Atualizar quantidade</button> <button type="button" class="btn btn-outline-danger bc-remove" data-item="<?=(int)$key?>" aria-label="Remover item"><i class="bi bi-trash3"></i> Remover</button></div><?php endforeach; ?><strong>Total estimado: R$ <?=number_format($sum/100,2,',','.')?></strong></section></main>
<script>document.querySelectorAll('.bc-meat-card').forEach(function(card){var field=card.querySelector('.bc-weight');if(!field)return;field.addEventListener('input',function(){card.querySelector('.bc-estimate').textContent=(Number(card.dataset.price)*Number(this.value)).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});});});</script>
<script>
document.querySelectorAll('.bc-add').forEach(function(btn){btn.addEventListener('click',async function(){var card=btn.closest('.bc-meat-card'),msg=card.querySelector('.bc-result');btn.disabled=true;try{var data=new URLSearchParams({csrf:<?=json_encode($_SESSION['bc_meat_csrf'])?>,produto:card.dataset.product,quantidade:card.querySelector('.bc-weight').value,corte:card.querySelector('.bc-cut')?.value||'Corte original',preparo:card.querySelector('.bc-prep')?.value||'Sem alteração',obs:card.querySelector('textarea').value});var response=await fetch('/js/ajax/frigorifico-carrinho.php',{method:'POST',body:data});var result=await response.json();msg.textContent=result.message;if(response.ok)location.reload();}catch(e){msg.textContent='Não foi possível incluir o item.';}finally{btn.disabled=false;}});});
</script><script>
document.querySelectorAll('.bc-remove').forEach(function(btn){btn.addEventListener('click',async function(){
if(!confirm('Remover este produto do carrinho?'))return;
btn.disabled=true;
try{var response=await fetch('/js/ajax/frigorifico-carrinho.php',{method:'POST',body:new URLSearchParams({acao:'remover',item:btn.dataset.item,csrf:<?=json_encode($_SESSION['bc_meat_csrf'])?>})});var result=await response.json();if(response.ok)location.reload();else alert(result.message);}catch(e){alert('Não foi possível remover o item.');}finally{btn.disabled=false;}
});});
</script><script>
document.querySelectorAll('.bc-edit').forEach(function(btn){btn.addEventListener('click',async function(){
var field=btn.parentElement.querySelector('.bc-edit-qty');if(!field.reportValidity())return;
btn.disabled=true;
try{var response=await fetch('/js/ajax/frigorifico-carrinho.php',{method:'POST',body:new URLSearchParams({acao:'editar',item:btn.dataset.item,quantidade:field.value,csrf:<?=json_encode($_SESSION['bc_meat_csrf'])?>})});var result=await response.json();if(response.ok)location.reload();else alert(result.message);}catch(e){alert('Não foi possível atualizar a quantidade.');}finally{btn.disabled=false;}
});});
</script></body></html>
