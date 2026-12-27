<?php
/* Bozza: tre modi per aiutare chi non sa il nome del pezzo. Uso: php docs/bozze/aiuto.php ANTEPRIMA/index.html > ANTEPRIMA/bozze/aiuto.html */
require __DIR__ . '/../../lib/base.php';
Contesto::$file = 'index.html';
$lav = sottocategorie();
$chip = function (string $tipo) use ($lav) {
    foreach ($lav as $c) { ?><button type="button" data-l="<?= e($c['codice']) ?>" aria-pressed="false"><?= $tipo === 'foto' ? immagine($c['foto'], '') : '' ?><span><?= e(tr($c['nome'])) ?></span></button><?php }
};
$pezzi = function () { foreach (articoli() as $a) {
    $c = $a['categorie']; foreach ($a['categorie'] as $k) { $p = categoria($k)['padre'] ?? null; if ($p) { $c[] = $p; } } ?>
<li data-c="<?= e(implode(' ', array_unique($c))) ?>"><a href="<?= url(indirizzo_articolo($a)) ?>"><span class="foto"><?= immagine($a['foto'][0] ?? null, '') ?></span><strong><?= e(tr($a['nome'])) ?></strong></a></li>
<?php } };
ob_start(); ?>
<style>
.prova{position:fixed;z-index:50;left:50%;bottom:14px;transform:translateX(-50%);display:flex;gap:6px;padding:6px;border-radius:30px;background:#1d2420;white-space:nowrap}.prova button{border:0;border-radius:24px;padding:9px 16px;min-height:44px;font:600 15px Titillium,sans-serif;color:#fff;background:none;cursor:pointer}.prova button[aria-pressed=true]{background:#fff;color:#045327}
.aiuto{scroll-margin-top:90px;padding-block:56px 64px}.aiuto h2{margin-bottom:6px}.aiuto h2+p{margin:0 0 26px;font-size:19px;max-width:60ch}.aiuto button{font:inherit;cursor:pointer}.aiuto h3{margin:30px 0 14px;font-size:20px;font-weight:600}
.pezzi{display:grid;grid-template-columns:repeat(auto-fill,minmax(168px,1fr));gap:16px}.pezzi a{display:block;height:100%;border-radius:14px;overflow:hidden;background:#fff;color:var(--scuro);text-decoration:none}.pezzi a:hover strong{text-decoration:underline}.pezzi strong{display:block;padding:10px 14px 16px;font-weight:600;font-size:16px;line-height:1.3}
.nulla{margin:22px 0 0}
.a1{color:#fff;background:linear-gradient(115deg,#033f1d,#045327 45%,#007f72)}.a1 h2,.a1 h3,.a1 a:not(.pezzi a){color:#fff}.a1 .lav{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.a1 .lav button{position:relative;border:0;padding:0;border-radius:14px;overflow:hidden;min-height:118px;color:#fff;background:#022c14;text-align:left}.a1 .lav img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.62}.a1 .lav span{position:absolute;inset:auto 0 0;padding:30px 14px 11px;font-weight:600;line-height:1.2;background:linear-gradient(#0000,#022c14e8)}.a1 .lav [aria-pressed=true]{outline:4px solid #e3b95a}.a1 .mac{display:flex;flex-wrap:wrap;gap:10px}.a1 .mac button{border:1px solid #ffffffa8;border-radius:28px;padding:11px 20px;min-height:46px;color:#fff;background:none}.a1 .mac [aria-pressed=true]{background:#fff;color:#045327;font-weight:600}
.a2{background:linear-gradient(180deg,#eef5f1,#fbf8ef)}.a2 .fil{display:flex;flex-wrap:wrap;gap:9px;margin-bottom:22px}.a2 .fil button{border:1px solid var(--verde);border-radius:28px;padding:9px 18px;min-height:44px;color:var(--verde);background:#fff}.a2 .fil [aria-pressed=true]{background:var(--verde);color:#fff}.a2 .altri{margin-top:24px;border:0;border-radius:28px;padding:13px 26px;font-weight:600;color:#fff;background:var(--verde)}
.a3 .duo{display:grid;grid-template-columns:1fr 1.15fr;border-radius:22px;overflow:hidden}.a3 .duo>*{padding:36px}.a3 .sx{background:#eef5f1}.a3 .dx{color:#fff;background:linear-gradient(115deg,#045327,#007f72)}.a3 .duo h3{margin:0 0 6px;font-size:23px;font-weight:400;color:var(--verde)}.a3 .dx h3{color:#fff}.a3 .duo p{margin:0 0 18px}.a3 label{display:block;font-weight:600;margin-bottom:16px}.a3 select,.a3 input,.a3 textarea{margin-top:6px;font-weight:400}.a3 .carica{display:grid;place-items:center;text-align:center;gap:4px;border:2px dashed #ffffff9c;border-radius:14px;padding:24px 16px;cursor:pointer}.a3 .carica b{font-size:18px}.a3 .carica span{font-weight:400}.a3 .carica:focus-within{outline:3px solid #e3b95a}.a3 .carica input{position:absolute;opacity:0;width:1px;height:1px;min-height:0;padding:0}.a3 .oro{border:0;border-radius:28px;padding:14px 28px;font-weight:600;color:#1d2420;background:#e3b95a}
@media(max-width:800px){.a1 .lav{grid-template-columns:1fr 1fr;gap:10px}.a1 .lav button{min-height:104px}.a3 .duo{grid-template-columns:1fr}.a3 .duo>*{padding:26px 20px}.pezzi{grid-template-columns:1fr 1fr;gap:12px}.aiuto{padding-block:40px 48px}.prova button{padding:9px 12px}}
</style>
<section class="aiuto a1" id="v1"><div class="largo"><h2>Non sai come si chiama il pezzo?</h2><p>Dicci dove lavora e ti mostriamo quali possono essere.</p>
<div class="lav" role="group" aria-label="Lavorazione"><?php $chip('foto') ?></div>
<div class="poi" hidden><h3>Su quale macchina?</h3><div class="mac"><?php foreach ($lav as $c) { foreach (sottocategorie($c['codice']) as $s) { ?><button type="button" data-p="<?= e($c['codice']) ?>" data-m="<?= e($s['codice']) ?>" aria-pressed="false"><?= e(tr($s['nome'])) ?></button><?php } } ?></div></div>
<div class="esiti" hidden><h3 aria-live="polite"></h3><ul class="pezzi"><?php $pezzi() ?></ul><p class="nulla">Non lo riconosci? <a href="<?= url('contatti') ?>">Descrivilo o mandaci una foto</a>.</p></div></div></section>
<section class="aiuto a2" id="v2" hidden><div class="largo"><h2>Non sai come si chiama il pezzo?</h2><p>Riconoscilo dalla foto. Se vuoi, scegli prima la lavorazione.</p>
<div class="fil" role="group" aria-label="Lavorazione"><button type="button" data-l="" aria-pressed="true"><span>Tutte</span></button><?php $chip('') ?></div>
<ul class="pezzi"><?php $pezzi() ?></ul><button type="button" class="altri"></button><p class="nulla">Non lo riconosci? <a href="<?= url('contatti') ?>">Descrivilo o mandaci una foto</a>.</p></div></section>
<section class="aiuto a3" id="v3" hidden><div class="largo"><h2>Non sai come si chiama il pezzo?</h2><p>Cercalo dalla macchina, oppure mandaci una foto e lo troviamo noi.</p>
<div class="duo"><form class="sx"><h3>Parti dalla macchina</h3><p>Ti portiamo ai suoi ricambi.</p><label>Macchina<select><?php foreach ($lav as $c) { ?><optgroup label="<?= e(tr($c['nome'])) ?>"><?php foreach (sottocategorie($c['codice']) as $s) { ?><option value="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></option><?php } ?></optgroup><?php } ?></select></label><button class="bottone">Mostra i ricambi</button></form>
<form class="dx"><h3>Mandaci una foto</h3><p>Ti rispondiamo con il nome del pezzo e il preventivo.</p><label class="carica"><b>Scatta o scegli una foto</b><span>JPG o PNG</span><input type="file" accept="image/*"></label><label>Modello o matricola, se lo sai<input></label><label>La tua email<input type="email" autocomplete="email"></label><button type="button" class="oro">Invia la foto</button></form></div></div></section>
<div class="prova" role="group" aria-label="Varianti"><button data-v="1">1. Domande</button><button data-v="2">2. Dalle foto</button><button data-v="3">3. Manda la foto</button></div>
<script>(()=>{const $=(s,d=document)=>d.querySelector(s),$$=(s,d=document)=>[...d.querySelectorAll(s)],premi=(l,b)=>l.forEach(x=>x.setAttribute('aria-pressed',x===b));
const v=n=>{[1,2,3].forEach(i=>$('#v'+i).hidden=i!=n);premi($$('.prova button'),$(`.prova [data-v="${n}"]`))};$$('.prova button').forEach(b=>b.onclick=()=>{v(b.dataset.v);$('#v'+b.dataset.v).scrollIntoView({block:'start'})});
const A=$('#v1'),mostra=c=>{let n=0;$$('.pezzi li',A).forEach(l=>{l.hidden=!l.dataset.c.split(' ').includes(c);n+=!l.hidden});$('.esiti',A).hidden=false;$('.esiti h3',A).textContent=n?(n==1?'Può essere questo':'Può essere uno di questi '+n):'Qui non abbiamo ancora ricambi in elenco'};
$$('.lav button',A).forEach(b=>b.onclick=()=>{premi($$('.lav button',A),b);const m=$$('.mac button',A);m.forEach(x=>x.hidden=x.dataset.p!=b.dataset.l);premi(m);const q=m.filter(x=>!x.hidden);$('.poi',A).hidden=q.length<2;mostra(b.dataset.l)});$$('.mac button',A).forEach(b=>b.onclick=()=>{premi($$('.mac button',A),b);mostra(b.dataset.m)});
const B=$('#v2');let cat='',tutti=false;const giro=()=>{const l=$$('.pezzi li',B),s=l.filter(x=>!cat||x.dataset.c.split(' ').includes(cat)),max=matchMedia('(max-width:800px)').matches?8:12;l.forEach(x=>x.hidden=true);s.slice(0,tutti?99:max).forEach(x=>x.hidden=false);const a=$('.altri',B);a.hidden=tutti||s.length<=max;a.textContent='Mostra tutti i '+s.length};
$$('.fil button',B).forEach(b=>b.onclick=()=>{premi($$('.fil button',B),b);cat=b.dataset.l;tutti=false;giro()});$('.altri',B).onclick=()=>{tutti=true;giro()};giro();
$('.sx').onsubmit=e=>{e.preventDefault();location.href=$('.sx select').value};$('.carica input').onchange=e=>{const f=e.target.files[0];if(f)$('.carica b').textContent=f.name};v(+location.hash.slice(1)||1)})()</script>
<?php $pezzo = ob_get_clean();
$h = file_get_contents($argv[1]);
$h = preg_replace('#<section class="tre">.*?</section>#s', '', $h, 1, $n);
if (!$n) { fwrite(STDERR, "Fascia dei tre passi non trovata\n"); exit(1); }
$h = preg_replace('#<head>#', '<head><base href="../">', $h, 1);
echo preg_replace_callback('#</main>#', fn() => $pezzo . '</main>', $h, 1);
