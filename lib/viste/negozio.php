<div class="largo blocco">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Shop']) ?>
  <h1>Shop ricambi</h1>
  <div class="con-lato"><?= vista('albero', ['attiva' => '']) ?>
  <div data-catalogo>
    <form class="filtri" role="search" hidden><label for="f-q">Cerca nel catalogo</label><input id="f-q" name="q" type="search" placeholder="Pezzo, misura o modello" autocomplete="off"><button type="reset" class="testo">Azzera</button></form>
    <p class="quanti" role="status"><?= quanti(count(articoli())) ?></p>
    <?php foreach (sottocategorie() as $c) { ?><section class="reparto"><h2><a href="<?= url(indirizzo_categoria($c)) ?>"><?= e(tr($c['nome'])) ?></a></h2><?= vista('reparto', ['c' => $c]) ?></section>
    <?php } ?>
    <div class="vuoto" hidden><p><strong>Nessun ricambio trovato.</strong><br>Prova con meno parole, oppure <a href="<?= url('contatti') ?>">chiedi a noi</a>.</p></div>
  </div></div>
</div>
