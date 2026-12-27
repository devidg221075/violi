<?php /* Bozze dello shop: $tipo 1 griglia fitta, 2 lavorazioni da aprire, 3 elenco a righe. Ogni articolo resta separato, con il suo nome. */
$piene = array_filter(sottocategorie(), fn($c) => articoli_in($c['codice']));
$vuote = array_diff_key(sottocategorie(), $piene);
$nomi = fn(array $cc) => implode(', ', array_map(fn($c) => '<a href="' . url(indirizzo_categoria($c)) . '">' . e(tr($c['nome'])) . '</a> (0)', $cc));
$gruppi = function (array $c) use ($nomi) {
    $figlie = sottocategorie($c['codice']);
    $con = array_filter($figlie, fn($s) => articoli_di($s['codice']));
    if ($sue = articoli_di($c['codice'])) { ?><ul class="griglia"><?php foreach ($sue as $x) { echo vista('scheda-articolo', ['a' => $x]); } ?></ul><?php }
    foreach ($con as $s) { ?><section class="gruppo"><h3><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></h3><ul class="griglia"><?php foreach (articoli_di($s['codice']) as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul></section><?php }
    if ($senza = array_diff_key($figlie, $con)) { ?><p class="altre">Senza articoli in catalogo: <?= $nomi($senza) ?></p><?php }
}; ?>
<style>
.altre{margin:18px 0 0;font-size:16px}.reparto+.reparto{margin-top:38px}.gruppo{margin-top:20px}.dentro>.griglia{margin-top:16px}.gruppo h3{margin-bottom:10px}
.b1 .con-lato .griglia{grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.b1 .foto{aspect-ratio:16/11}.b1 .sotto{padding:10px 12px 12px;text-align:left}.b1 .sotto strong{font-size:17px}.b1 .sotto small{margin-top:3px}
.b2 .reparto{border:1px solid var(--riga);border-radius:4px;overflow:hidden}.b2 .reparto+.reparto{margin-top:12px}.b2 summary{display:grid;grid-template-columns:150px minmax(0,1fr) auto;gap:20px;align-items:center;cursor:pointer;list-style:none;background:var(--grigio);padding-right:20px}.b2 summary::-webkit-details-marker{display:none}.b2 summary:hover{background:#eaf3ed}.b2 summary img{width:150px;height:84px;object-fit:cover}.b2 summary h2{font-size:21px;margin:0;border:0;padding:0}.b2 summary small{display:block;font-size:15px;line-height:1.35}.b2 summary .icona{font-size:24px;color:var(--verde);transition:transform .15s}.b2 details[open] summary .icona{transform:rotate(180deg)}.b2 .dentro{padding:2px 18px 20px}
.b2 .con-lato .griglia{gap:14px}.b2 .foto{aspect-ratio:16/11}.b2 .sotto{padding:10px 12px 12px;text-align:left}.b2 .sotto strong{font-size:17px}
.b3 .con-lato .griglia{grid-template-columns:1fr 1fr;gap:8px 14px}.b3 .scheda{flex-direction:row;align-items:center;background:#fff}.b3 .foto{flex:0 0 84px;height:76px;aspect-ratio:auto}.b3 .foto img{inset:7px;width:calc(100% - 14px);height:calc(100% - 14px)}.b3 .sotto{text-align:left;padding:8px 12px}.b3 .sotto strong{font-size:17px}.b3 .sotto small{margin-top:2px}
@media(max-width:950px){.b1 .con-lato .griglia{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){.b1 .con-lato .griglia{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.b3 .con-lato .griglia{grid-template-columns:1fr}.b2 summary{grid-template-columns:88px minmax(0,1fr) auto;gap:12px;padding-right:12px}.b2 summary img{width:88px;height:76px}.b2 summary h2{font-size:17px}.b2 .dentro{padding:0 10px 14px}}
</style>
<div class="b<?= $tipo ?>"><div class="largo blocco">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Shop']) ?>
  <h1>Shop ricambi</h1>
  <div class="con-lato"><?= vista('albero', ['attiva' => '']) ?>
  <div data-catalogo>
    <form class="filtri" role="search" hidden><label for="f-q">Cerca nel catalogo</label><input id="f-q" name="q" type="search" placeholder="Pezzo, misura o modello" autocomplete="off"><button type="reset" class="testo">Azzera</button></form>
    <p class="quanti" role="status"><?= quanti(count(articoli())) ?></p>
    <?php $primo = true; foreach ($tipo === 2 ? sottocategorie() : $piene as $c) { if ($tipo === 2) { ?><section class="reparto"><details<?= $primo ? ' open' : '' ?>><summary><?= immagine($c['foto'], '', true) ?><span><h2><?= e(tr($c['nome'])) ?></h2><small><?= quanti(count(articoli_in($c['codice']))) ?></small></span><?= vista('icona', ['quale' => 'giu']) ?></summary><div class="dentro"><?php if (isset($vuote[$c['codice']])) { ?><p class="altre">Nessun articolo in catalogo. <a href="<?= url('contatti') ?>">Chiedici il ricambio</a>.</p><?php } else { $gruppi($c); } ?></div></details></section><?php } else { ?><section class="reparto"><h2><a href="<?= url(indirizzo_categoria($c)) ?>"><?= e(tr($c['nome'])) ?></a></h2><?php $gruppi($c); ?></section><?php } $primo = false; }
    if ($vuote && $tipo !== 2) { ?><p class="altre">Senza articoli in catalogo: <?= $nomi($vuote) ?>. <a href="<?= url('contatti') ?>">Chiedici il ricambio</a></p><?php } ?>
    <div class="vuoto" hidden><p><strong>Nessun ricambio trovato.</strong><br>Prova con meno parole, oppure <a href="<?= url('contatti') ?>">chiedi a noi</a>.</p></div>
  </div></div>
</div></div>
<?php if ($tipo === 2) { ?><script>{const f=document.querySelector('.filtri'),d=[...document.querySelectorAll('.b2 details')];let prima=null;const v=()=>{const q=f.elements.q.value.trim();if(q&&!prima)prima=d.map(x=>x.open);if(q)d.forEach(x=>x.open=true);else if(prima){d.forEach((x,i)=>x.open=prima[i]);prima=null}};f.addEventListener('input',v);f.addEventListener('reset',()=>setTimeout(v));addEventListener('load',v)}</script><?php } ?>
