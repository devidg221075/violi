<?php $scelta = $scelta ?? null; $lista = $scelta ? articoli_in($scelta['codice']) : articoli(); ?>
<div class="largo blocco"<?= $scelta ? '' : ' data-catalogo' ?>>
  <?= vista('briciole', $scelta ? ['passi' => ['ricambi' => 'Ricambi'], 'ora' => tr($scelta['nome'])] : ['passi' => [], 'ora' => 'Ricambi']) ?>
  <h1><?= $scelta ? 'Ricambi ' . e(mb_strtolower(tr($scelta['nome']))) : 'Tutti i ricambi' ?></h1>
  <?= vista('lavorazioni', ['attiva' => $scelta['codice'] ?? '']) ?>
  <?php if (!$scelta) { ?><form class="filtri" role="search" hidden>
    <p><label for="f-q">Cerca</label><input id="f-q" name="q" type="search" placeholder="Pezzo, misura o modello" autocomplete="off"></p>
    <p><label for="f-macchina">Tipo di macchina</label><select id="f-macchina" name="macchina"><option value="">Tutti i tipi</option><?php foreach (macchine() as $m) { ?><option value="<?= e($m['codice']) ?>"><?= e(tr($m['nome'])) ?></option><?php } ?></select></p>
    <button type="reset" class="testo">Azzera filtri</button>
  </form><?php } ?>
  <p class="quanti" role="status"><?= count($lista) === 1 ? '1 articolo' : count($lista) . ' articoli' ?></p>
  <ul class="griglia"><?php foreach ($lista as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul>
  <div class="vuoto" hidden><p><strong>Nessun ricambio trovato.</strong><br>Prova con meno parole, oppure <a href="<?= url('contatti') ?>">chiedi a noi</a>.</p></div>
</div>
