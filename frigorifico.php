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
$bcOptions=[];
$st=$pdo->prepare("SELECT produto,tipo,nome FROM frigorifico_produtos_opcoes WHERE empresa=? AND ativo=1 ORDER BY ordem,id"); $st->execute([$id_empresa]); foreach($st->fetchAll(PDO::FETCH_ASSOC) as $o) $bcOptions[$o["produto"]][$o["tipo"]][]=$o["nome"];
if ($cat) {
$stmt=$pdo->prepare("SELECT p.*, COALESCE(fc.peso_minimo,0.500) AS bc_min, COALESCE(fc.incremento,0.500) AS bc_step, u.nome AS bc_unidade_nome,u.unidade AS bc_unidade_sigla FROM produtos p LEFT JOIN unidade_medida u ON u.id=p.unidade AND u.empresa=p.empresa LEFT JOIN frigorifico_produtos_config fc ON fc.produto=p.id AND fc.empresa=p.empresa AND fc.ativo=1 WHERE p.empresa=? AND p.categoria=? AND p.ativo='Sim' AND (p.tem_estoque='Não' OR p.estoque>0) ORDER BY p.nome");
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
 
.bc-meat-page{width:100%;max-width:1120px;box-sizing:border-box;padding:16px;margin:85px auto 30px}
.bc-meat-card[data-product]{box-sizing:border-box;grid-template-columns:minmax(0,38%) minmax(0,1fr);gap:26px;padding:22px;border-radius:24px;align-items:start;overflow:hidden}
.bc-meat-card[data-product]>img{border-radius:20px;width:100%;max-width:100%;aspect-ratio:4/5;object-fit:contain;background:#faf6f2}
.bc-meat-details h3{font-size:clamp(24px,3vw,36px);line-height:1.15}
.bc-meat-details p{overflow-wrap:anywhere}
.bc-price-tag{display:inline-block;background:#fff1dc;border-radius:12px;padding:9px 14px}
.bc-weight-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:end;margin:12px 0}
.bc-stepper{display:flex;align-items:center;gap:6px;min-width:0}
.bc-stepper button{flex:0 0 40px;height:40px;border:0;border-radius:14px;background:#a40808;color:white;font-size:24px;font-weight:700}
.bc-stepper input{min-width:0;width:100%;text-align:center;font-weight:700;padding:6px;appearance:textfield}
.bc-stepper input::-webkit-inner-spin-button{appearance:none}
.bc-stepper span{font-size:12px;font-weight:700}
.bc-weight-row .bc-meat-total{margin:0;background:#fff1dc;color:#450909;padding:10px 14px;font-size:13px}
.bc-weight-row .bc-estimate{display:block;font-size:23px}
.bc-meat-details select,.bc-meat-details textarea{box-sizing:border-box;max-width:100%;border-radius:12px}
.bc-meat-details .bc-add{border-radius:28px;margin-top:16px;padding:13px}
@media(max-width:700px){.bc-meat-card[data-product]{grid-template-columns:minmax(0,1fr);padding:14px;gap:14px}.bc-meat-card[data-product]>img{aspect-ratio:1;max-height:300px}.bc-weight-row{grid-template-columns:minmax(0,1fr)}}

.bc-meat-details h3,.bc-meat-details label{color:#161616}
.bc-price-tag,.bc-weight-row .bc-meat-total{background:#fce5e5;color:#161616}
.bc-meat-price,.bc-meat-details label i,.bc-weight-row .bc-meat-total i{color:#b50909}
.bc-meat-card[data-product]>img{background:#fff}
.bc-stepper button,.bc-meat-details .bc-add{background:#b50909!important;color:#fff}
.bc-stepper button:hover,.bc-meat-details .bc-add:hover{background:#850707!important}
.bc-meat-header{background:#151515}

.bc-meat-details h3{font-weight:850;color:#111;margin-bottom:4px}
.bc-meat-details>p{margin-bottom:10px;line-height:1.4}
.bc-price-tag{background:linear-gradient(180deg,#e50909,#a40808);padding:7px 14px;border-radius:12px}
.bc-price-tag .bc-meat-price{color:#fff;font-size:clamp(21px,2.5vw,30px)}
.bc-weight-row{grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:12px;align-items:end}
.bc-stepper button{border-radius:50%;background:linear-gradient(180deg,#e50909,#a40808)!important}
.bc-stepper input{border-radius:24px}
.bc-weight-row .bc-meat-total{background:#fce5e5;border-radius:12px}
.bc-meat-details label{font-size:14px;font-weight:700;margin-top:10px}
.bc-meat-details select{border-radius:22px;min-height:42px}
.bc-meat-details textarea{border-radius:12px;background:#fafafa}
.bc-meat-details .bc-add{background:linear-gradient(180deg,#e50909,#a40808)!important;border:0;border-radius:30px;min-height:48px}
.bc-meat-card[data-product]{border-radius:24px;border:1px solid #e4dada}
@media(max-width:700px){.bc-weight-row{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.bc-meat-options{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.bc-stepper button{flex-basis:32px;height:32px}.bc-stepper{gap:3px}.bc-weight-row .bc-meat-total{padding:8px}.bc-weight-row .bc-estimate{font-size:18px}}
@media(max-width:360px){.bc-weight-row,.bc-meat-options{grid-template-columns:1fr}}
.bc-purchase-row{display:flex;align-items:flex-end;gap:14px;margin-top:14px}.bc-purchase-row .bc-add{flex:1;width:auto;margin:0;min-width:0}.bc-pack{flex:0 0 145px}.bc-pack-step{display:flex;align-items:center;border:1px solid #d8caca;border-radius:24px;overflow:hidden;height:48px}.bc-pack-step button{border:0;background:#f5f5f5;color:#b50909;font-size:22px;font-weight:700;flex:0 0 36px;height:100%}.bc-pack-step input{min-width:0;width:100%;border:0!important;text-align:center;padding:4px;appearance:textfield}.bc-pack-step input::-webkit-inner-spin-button{appearance:none}@media(max-width:480px){.bc-pack{flex-basis:110px}.bc-pack-step button{flex-basis:28px}.bc-purchase-row{gap:8px}.bc-purchase-row .bc-add{font-size:13px}}
/* Cabeçalho compacto, padrão do cardápio online. */
.bc-meat-header{padding:8px 0!important;border-bottom:1px solid #e30613;display:block!important;box-shadow:0 3px 12px #0002}
.bc-meat-header-inner{max-width:1240px;margin:0 auto;padding:0 24px;min-height:56px;display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:center;gap:16px;box-sizing:border-box}
.bc-meat-brand{display:flex;align-items:center;gap:10px;min-width:0}
.bc-meat-brand img{width:48px;height:48px;object-fit:contain;flex-shrink:0}
.bc-meat-brand strong{font-size:18px;line-height:1.25;text-transform:uppercase;overflow-wrap:anywhere}
.bc-meat-header a{text-decoration:none!important;display:inline-flex;align-items:center;justify-content:center;gap:8px;font-size:13px;font-weight:700;min-height:44px;box-sizing:border-box}
.bc-meat-header .bc-meat-back{background:#191919;border:1px solid #e30613;border-radius:11px;padding:9px 12px;white-space:nowrap}
.bc-meat-header .bc-cart-link{display:inline-flex;justify-self:end;margin:0;border-radius:24px;padding:10px 14px;min-width:172px;background:#e30613}
.bc-meat-header .bc-cart-count{min-width:20px;height:20px;font-size:12px}
.bc-meat-page{margin-top:74px}
@media(max-width:767px){.bc-meat-header-inner{padding:0 10px;gap:8px;grid-template-columns:minmax(0,1fr) auto auto}.bc-meat-brand{gap:6px}.bc-meat-brand img{width:40px;height:40px}.bc-meat-brand strong{font-size:13px}.bc-meat-header .bc-meat-back{min-width:44px;padding:8px}.bc-meat-header .bc-cart-link{min-width:44px;padding:8px;border-radius:15px}.bc-meat-header .bc-meat-back span,.bc-meat-header .bc-cart-label{display:none}}
</style>
<header class="bc-meat-header"><div class="bc-meat-header-inner"><div class="bc-meat-brand"><img src="/media-delivery.php?tipo=logos&amp;arquivo=<?=rawurlencode((string)$logo_sistema)?>" alt=""><strong><?=bc_meat_escape($cat['nome'] ?? 'Catálogo')?></strong></div><a class="bc-meat-back" href="/site/atacadaodascarnes" aria-label="Voltar ao cardápio"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>Voltar ao cardápio</span></a><a class="bc-cart-link" href="/frigorifico.php?url=<?=rawurlencode((string)($_GET['url'] ?? ''))?>&amp;loja=atacadaodascarnes#bc-meat-cart" onclick="var cart=document.getElementById('bc-meat-cart');if(cart){event.preventDefault();cart.scrollIntoView({behavior:'smooth',block:'start'});}" aria-label="Meu carrinho"><i class="bi bi-bag"></i><span class="bc-cart-label">Meu carrinho</span><span class="bc-cart-count"><?=count($_SESSION['bc_meat_test_cart'][$id_empresa] ?? [])?></span></a></div></header>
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
<p class="bc-price-tag"><strong class="bc-meat-price">R$ <?=number_format($price,2,',','.')?> <?= $isKg ? '/ KG' : ($isUn ? '/ UN' : '') ?></strong></p>
<?php if ($isKg): ?>
<div class="bc-weight-row"><div><label><i class="bi bi-speedometer2"></i> Informe o peso desejado:</label><div class="bc-stepper"><button type="button" data-step="<?=bc_meat_escape(-$p['bc_step'])?>" aria-label="Diminuir peso">−</button><input class="bc-weight" type="number" min="<?=bc_meat_escape($p['bc_min'])?>" max="999" step="<?=bc_meat_escape($p['bc_step'])?>" value="<?=bc_meat_escape($p['bc_min'])?>" aria-label="Peso em quilogramas"><span>KG</span><button type="button" data-step="<?=bc_meat_escape($p['bc_step'])?>" aria-label="Aumentar peso">+</button></div></div><div class="bc-meat-total"><i class="bi bi-calculator"></i> Valor estimado: <strong class="bc-meat-price bc-estimate">R$ <?=number_format($price,2,',','.')?></strong></div></div>
<div class="bc-meat-options"><label><i class="bi bi-scissors"></i> Preferência de corte<select class="bc-cut"><option>Corte original</option><?php foreach(array_unique($bcOptions[$p['id']]['corte'] ?? []) as $o): if($o==='Corte original')continue; ?><option><?=bc_meat_escape($o)?></option><?php endforeach; ?></select></label>
<label><i class="bi bi-fire"></i> Preferência de preparo<select class="bc-prep"><option>Sem alteração</option><?php foreach(array_unique($bcOptions[$p['id']]['preparo'] ?? []) as $o): if($o==='Sem alteração')continue; ?><option><?=bc_meat_escape($o)?></option><?php endforeach; ?></select></label></div>
<?php elseif ($isUn): ?>
<label>Quantidade<input class="bc-weight" type="number" min="1" max="999" step="1" value="1"></label>
<?php else: ?>
<p class="bc-meat-note">Configure a unidade de medida deste produto como KG ou UN no painel administrativo.</p>
<?php endif; ?>
<label><i class="bi bi-chat-dots"></i> Observações (opcional)<textarea rows="2" maxlength="255" placeholder="Ex.: embalar separadamente"></textarea></label>
<?php if (!$isKg): ?><p class="bc-meat-total">Valor estimado: <strong class="bc-meat-price bc-estimate">R$ <?=number_format($price,2,',','.')?></strong></p><?php endif; ?>
<div class="bc-purchase-row"><?php if ($isKg): ?><div class="bc-pack"><label>Quantidade</label><div class="bc-pack-step"><button type="button" data-delta="-1" aria-label="Diminuir quantidade">−</button><input class="bc-pack-count" type="number" min="1" max="999" step="1" value="1" aria-label="Quantidade de porções"><button type="button" data-delta="1" aria-label="Aumentar quantidade">+</button></div></div><?php endif; ?><button type="button" class="btn bc-add" style="background:#e30613;color:white" <?=($isKg!==$isUn && $price>0)?'':'disabled'?>><i class="bi bi-cart3"></i> Adicionar ao carrinho de teste</button></div><p class="bc-result" role="status"></p></div>
</section>
<?php endforeach; ?>
<?php if (!$products): ?><p>Nenhum produto disponível nesta categoria.</p><?php endif; ?>
<section id="bc-meat-cart" class="bc-meat-card"><h3>Carrinho de teste</h3><?php $sum=0; foreach(($_SESSION['bc_meat_test_cart'][$id_empresa] ?? []) as $key=>$item): $sum+=$item['centavos']; ?><div class="bc-meat-cart-item"><?=bc_meat_escape($item['nome'])?> — <?=number_format($item['mil']/1000,$item['unidade']==='KG'?3:0,',','.')?> <?=bc_meat_escape($item['unidade'])?> — R$ <?=number_format($item['centavos']/100,2,',','.')?><br><small><?=bc_meat_escape(implode(' · ',array_filter([$item['corte'],$item['preparo'],$item['obs']])))?></small> <label>Alterar <?= $item['unidade']==='KG'?'peso (KG)':'quantidade (UN)' ?><input class="bc-edit-qty" type="number" min="<?=bc_meat_escape($item['min'] ?? ($item['unidade']==='KG'?0.5:1))?>" step="<?=bc_meat_escape($item['step'] ?? ($item['unidade']==='KG'?0.5:1))?>" max="999" value="<?=bc_meat_escape($item['mil']/1000)?>"></label><button type="button" class="btn btn-outline-danger bc-edit" data-item="<?=(int)$key?>">Atualizar quantidade</button> <button type="button" class="btn btn-outline-danger bc-remove" data-item="<?=(int)$key?>" aria-label="Remover item"><i class="bi bi-trash3"></i> Remover</button></div><?php endforeach; ?><strong>Total estimado: R$ <?=number_format($sum/100,2,',','.')?></strong></section></main><script>document.querySelectorAll(".bc-pack-count").forEach(function(f){function recalc(){f.closest(".bc-meat-card").querySelector(".bc-weight").dispatchEvent(new Event("input",{bubbles:true}));}f.addEventListener("input",recalc);f.parentElement.querySelectorAll("button").forEach(function(b){b.addEventListener("click",function(){f.value=Math.max(1,Math.min(999,(Number(f.value)||1)+Number(b.dataset.delta)));recalc();});});});</script><script>document.querySelectorAll(".bc-stepper button").forEach(function(b){b.addEventListener("click",function(){var f=b.parentElement.querySelector("input");f.value=Math.max(Number(f.min),Math.min(Number(f.max),Math.round(((Number(f.value)||Number(f.min))+Number(b.dataset.step))*1000)/1000));f.dispatchEvent(new Event("input",{bubbles:true}));});});</script>
<script>document.querySelectorAll('.bc-meat-card').forEach(function(card){var field=card.querySelector('.bc-weight');if(!field)return;function recalc(){card.querySelector('.bc-estimate').textContent=(Number(card.dataset.price)*Number(field.value)*Number(card.querySelector('.bc-pack-count')?.value||1)).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});}field.addEventListener('input',recalc);recalc();});</script>
<script>
document.querySelectorAll('.bc-add').forEach(function(btn){btn.addEventListener('click',async function(){var card=btn.closest('.bc-meat-card'),msg=card.querySelector('.bc-result');if(!card.querySelector('.bc-weight').reportValidity())return;var pack=card.querySelector('.bc-pack-count');if(pack&&!pack.reportValidity())return;if(Number(card.querySelector('.bc-weight').value)*Number(pack?.value||1)>999){msg.textContent='Peso total máximo: 999 KG.';return;}btn.disabled=true;try{var data=new URLSearchParams({csrf:<?=json_encode($_SESSION['bc_meat_csrf'])?>,produto:card.dataset.product,quantidade:(Number(card.querySelector('.bc-weight').value)*Number(card.querySelector('.bc-pack-count')?.value||1)).toFixed(3),porcoes:String(Number(card.querySelector('.bc-pack-count')?.value||1)),corte:card.querySelector('.bc-cut')?.value||'Corte original',preparo:card.querySelector('.bc-prep')?.value||'Sem alteração',obs:card.querySelector('textarea').value});var response=await fetch('/js/ajax/frigorifico-carrinho.php',{method:'POST',body:data});var result=await response.json();msg.textContent=result.message;if(response.ok)location.reload();}catch(e){msg.textContent='Não foi possível incluir o item.';}finally{btn.disabled=false;}});});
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
