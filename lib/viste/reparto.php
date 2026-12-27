<?php /* Una categoria con i suoi articoli, divisi per sottocategoria */ $sue = articoli_di($c['codice']); $figlie = sottocategorie($c['codice']); $piene = array_filter($figlie, function ($s) { return articoli_di($s['codice']); });
if ($sue) { ?><ul class="griglia"><?php foreach ($sue as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul><?php }
foreach ($figlie as $s) { $n = articoli_di($s['codice']); ?>
<section class="gruppo"><h3><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></h3>
<?php if ($n) { ?><ul class="griglia"><?php foreach ($n as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul><?php } else { ?><p class="senza">Nessun articolo in catalogo. <a href="<?= url('contatti') ?>">Chiedici il ricambio</a>.</p><?php } ?></section>
<?php } ?>
