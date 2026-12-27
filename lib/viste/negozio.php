<div class="largo blocco">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Shop']) ?>
  <h1>Shop ricambi</h1>
  <div class="con-lato"><?= vista('albero', ['attiva' => '']) ?>
  <div data-catalogo>
    <form class="filtri" role="search" hidden><label for="f-q">Cerca nel catalogo</label><input id="f-q" name="q" type="search" placeholder="Pezzo, misura o modello" autocomplete="off"><button type="reset" class="testo">Azzera</button></form>
    <p class="quanti" role="status"><?= quanti(count(articoli())) ?></p>
    <?php foreach (array_values(sottocategorie()) as $i => $c) { ?><section class="reparto"><details<?= $i === 0 ? ' open' : '' ?>><summary><?= immagine($c['foto'], '', true) ?><div><h2><?= e(tr($c['nome'])) ?></h2><small><?= quanti(count(articoli_in($c['codice']))) ?></small></div><?= vista('icona', ['quale' => 'giu']) ?></summary><div class="dentro"><?= vista('reparto', ['c' => $c]) ?></div></details></section>
    <?php } ?>
    <div class="vuoto" hidden><p><strong>Nessun ricambio trovato.</strong><br>Prova con meno parole, oppure <a href="<?= url('contatti') ?>">chiedi a noi</a>.</p></div>
  </div></div>
</div>
