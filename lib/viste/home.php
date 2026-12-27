<section class="apertura"><img src="<?= risorsa('foto/testata.webp') ?>" alt="" width="1500" height="1000" fetchpriority="high">
<div class="largo"><div class="cornice">
  <p>Ricambi originali Violi Macchine</p>
  <h1>Trova il ricambio giusto.</h1>
  <?= vista('cerca', ['id' => 'q', 'etichetta' => 'Nome del pezzo, misura o modello']) ?>
</div></div><svg class="onda" viewBox="0 0 160 46" aria-hidden="true"><path d="M0 46C40 46 46 0 80 0s40 46 80 46z" fill="#fff"/><path d="m74 26 6 6 6-6" fill="none" stroke="#1d2420" stroke-width="3"/></svg></section>
<section class="largo blocco">
  <p class="occhiello">Shop ricambi</p>
  <h2 class="centro">Scegli la lavorazione</h2>
  <ul class="griglia categorie"><?php foreach (sottocategorie() as $c) { ?>
    <li><a href="<?= url(indirizzo_categoria($c)) ?>"><?= immagine($c['foto'], '') ?><strong><?= e(tr($c['nome'])) ?></strong></a><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></li><?php } ?></ul></li>
  <?php } ?></ul>
</section>
<section class="fascia"><div class="largo blocco">
  <p class="occhiello sinistra">Come funziona</p>
  <h2>Dal pezzo al preventivo in tre passi</h2>
  <ol class="passi">
    <li><strong>Scegli il pezzo</strong>Cercalo per nome, misura o categoria.</li>
    <li><strong>Indica misura e quantità</strong>Trovi già le opzioni disponibili da selezionare.</li>
    <li><strong>Chiedi il preventivo</strong>Metti insieme più articoli in una sola richiesta.</li>
  </ol>
</div></section>
