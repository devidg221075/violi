<section class="apertura"><img src="<?= risorsa('foto/testata.webp') ?>" alt="" width="1500" height="1000" fetchpriority="high">
<div class="largo"><div class="cornice">
  <p>Ricambi originali Violi Macchine</p>
  <h1>Trova il ricambio giusto.</h1>
  <?= vista('cerca', ['id' => 'q', 'etichetta' => 'Nome del pezzo, misura o modello']) ?>
</div></div></section>
<section class="largo sezione">
  <div class="intesta"><h2>Scegli la lavorazione</h2><a href="<?= url('negozio') ?>">Tutti i <?= quanti(count(articoli())) ?></a></div>
  <ul class="lavorazioni"><?php foreach (sottocategorie() as $c) { ?>
    <li><a href="<?= url(indirizzo_categoria($c)) ?>" aria-label="<?= e(tr($c['nome'])) ?>"><?= immagine($c['foto'], '', true) ?></a><div><h3><?= e(tr($c['nome'])) ?></h3><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></li><?php } ?></ul></div></li>
  <?php } ?></ul>
</section>
<?php if ($scelti = in_evidenza()) { ?><section class="largo sezione">
  <div class="intesta"><h2>I ricambi più richiesti</h2></div>
  <ul class="vetrina"><?php foreach ($scelti as $x) { ?>
    <li><a href="<?= url(indirizzo_articolo($x['articolo'])) ?>"><span class="foto"><?= immagine($x['articolo']['foto'][0] ?? null, '') ?></span><span class="che"><strong><?= e($x['nome']) ?></strong><small><?= e($x['nota']) ?></small></span></a></li>
  <?php } ?></ul>
</section><?php } ?>
<section class="tre"><ol class="largo">
  <li><b>1</b><span><strong>Scegli il pezzo</strong>per nome, misura o categoria</span></li>
  <li><b>2</b><span><strong>Indica misura e quantità</strong>tra le opzioni disponibili</span></li>
  <li><b>3</b><span><strong>Chiedi il preventivo</strong>più articoli in una richiesta</span></li>
</ol></section>
