<section class="apertura"><img src="<?= risorsa('foto/testata.webp') ?>" alt="" width="1500" height="1000" fetchpriority="high">
<div class="largo"><div class="cornice">
  <p>Ricambi originali Violi Macchine</p>
  <h1>Trova il <strong>ricambio giusto.</strong></h1>
  <form class="cerca" action="<?= url('ricambi') ?>" method="get" role="search">
    <label for="q">Nome del pezzo, misura o modello</label>
    <div><input id="q" name="q" type="search" placeholder="Per esempio: sfere, VM/C20" autocomplete="off"><button class="bottone">Cerca</button></div>
  </form>
</div></div></section>
<section class="largo blocco">
  <h2 class="centro">Ricambi per lavorazione</h2>
  <ul class="griglia sei"><?php $usate = []; foreach (categorie() as $c) {
      $suoi = articoli_in($c['codice']);
      if (!$suoi) { continue; }
      $foto = array_filter(array_map(function ($a) { return $a['foto'][0] ?? null; }, $suoi));
      $nuove = array_filter($foto, function ($f) use ($usate) { return !in_array($f['file'], $usate, true); });
      $f = reset($nuove) ?: (reset($foto) ?: null);
      $usate[] = $f['file'] ?? ''; ?>
    <li><a class="scheda" href="<?= url('ricambi/' . $c['codice']) ?>"><span class="foto"><?= immagine($f, '') ?></span><span class="sotto"><strong><?= e(tr($c['nome'])) ?></strong><small><?= count($suoi) === 1 ? '1 ricambio' : count($suoi) . ' ricambi' ?></small></span></a></li>
  <?php } ?></ul>
  <h2 class="titoletto">Dal catalogo</h2>
  <ul class="griglia"><?php foreach (articoli_in_vista(8, $usate) as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul>
  <p class="dopo"><a class="bottone" href="<?= url('ricambi') ?>">Guarda tutti i <?= count(articoli()) ?> ricambi</a></p>
</section>
<section class="fascia"><div class="largo blocco">
  <h2>Come funziona</h2>
  <ol class="passi">
    <li><strong>Scegli il pezzo</strong>Cercalo per nome, misura o lavorazione.</li>
    <li><strong>Indica misura e quantità</strong>Trovi già le versioni disponibili e i dati da indicare.</li>
    <li><strong>Chiedi il preventivo</strong>Metti insieme più articoli in una sola richiesta.</li>
  </ol>
</div></section>
<section class="largo blocco">
  <h2>Conosci la macchina ma non il pezzo?</h2>
  <ul class="elenco"><?php foreach (macchine() as $m) { ?><li><a class="freccia" href="<?= url('macchine/' . $m['codice']) ?>"><?= e(tr($m['nome'])) ?></a></li><?php } ?></ul>
</section>
