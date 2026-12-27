<div class="largo blocco" data-catalogo>
  <?= vista('briciole', ['passi' => [], 'ora' => 'Ricambi']) ?>
  <h1>Tutti i ricambi</h1>
  <form class="filtri" role="search" hidden>
    <p><label for="f-q">Cerca</label><input id="f-q" name="q" type="search" placeholder="Pezzo, misura o modello" autocomplete="off"></p>
    <p><label for="f-macchina">Macchina</label><select id="f-macchina" name="macchina"><option value="">Tutte le macchine</option><?php foreach (macchine() as $m) { ?><option value="<?= e($m['codice']) ?>"><?= e(tr($m['nome'])) ?></option><?php } ?></select></p>
    <p><label for="f-categoria">Lavorazione</label><select id="f-categoria" name="categoria"><option value="">Tutte le lavorazioni</option><?php foreach (categorie() as $c) { ?><option value="<?= e($c['codice']) ?>"><?= e(tr($c['nome'])) ?></option><?php } ?></select></p>
    <button type="reset" class="testo">Azzera filtri</button>
  </form>
  <p class="quanti" role="status"><?= count(articoli()) ?> articoli</p>
  <ul class="griglia"><?php foreach (articoli() as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul>
  <div class="vuoto" hidden><p><strong>Nessun ricambio trovato.</strong><br>Prova con meno parole, oppure <a href="<?= url('contatti') ?>">chiedi a noi</a>.</p></div>
</div>
