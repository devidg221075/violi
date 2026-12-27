<section class="apertura"><div class="sfondo vivo"><img src="<?= risorsa('foto/testata.webp') ?>" alt="" width="1500" height="1000" fetchpriority="high"></div><div class="sfondo tre-d"><canvas data-logo="<?= risorsa('violi-logo-web.webp') ?>" aria-hidden="true"></canvas></div><div class="sfondo tre-d"><canvas aria-hidden="true"></canvas></div>
<div class="largo"><div class="cornice">
  <p>Ricambi originali Violi Macchine</p>
  <h1>Trova il ricambio giusto.</h1>
  <?= vista('cerca', ['id' => 'q', 'etichetta' => 'Nome del pezzo, misura o modello']) ?>
</div>
<div class="comandi" role="group" aria-label="Immagine in alto"><button type="button" aria-pressed="true">Foto</button><button type="button" aria-pressed="false">Macchina</button><button type="button" aria-pressed="false">Marchio</button><button type="button">Ferma</button></div>
</div></section>
<script src="<?= risorsa('apertura.js') ?>" defer></script>
<section class="largo sezione">
  <div class="intesta"><h2>Scegli la lavorazione</h2><a href="<?= url('negozio') ?>">Tutti i <?= quanti(count(articoli())) ?></a></div>
  <ul class="lavorazioni"><?php foreach (sottocategorie() as $c) { ?>
    <li><a href="<?= url(indirizzo_categoria($c)) ?>" aria-label="<?= e(tr($c['nome'])) ?>"><?= immagine($c['foto'], '', true) ?></a><div><h3><?= e(tr($c['nome'])) ?></h3><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></li><?php } ?></ul></div></li>
  <?php } ?></ul>
</section>
<?php if ($scelti = in_evidenza()) { ?><section class="largo sezione">
  <div class="intesta"><h2>I ricambi più richiesti</h2></div>
  <ul class="vetrina"><?php foreach ($scelti as $a) { ?>
    <li><a href="<?= url(indirizzo_articolo($a)) ?>"><span class="foto"><?= immagine($a['foto'][0] ?? null, '') ?></span><span class="che"><strong><?= e(tr($a['nome'])) ?></strong><small><?= e(in_breve($a)) ?></small></span></a></li>
  <?php } ?></ul>
</section><?php } ?>
<section class="tre"><ol class="largo">
  <li><b>1</b><span><strong>Scegli il pezzo</strong>per nome, misura o categoria</span></li>
  <li><b>2</b><span><strong>Indica misura e quantità</strong>tra le opzioni disponibili</span></li>
  <li><b>3</b><span><strong>Chiedi il preventivo</strong>più articoli in una richiesta</span></li>
</ol></section>
