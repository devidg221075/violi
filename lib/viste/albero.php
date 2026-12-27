<aside class="lato"><button type="button" class="apri-albero" data-apre="albero" aria-expanded="false">Categorie<?= vista('icona', ['quale' => 'giu']) ?></button>
<nav id="albero" class="albero" aria-label="Categorie"><a class="tutti" href="<?= url('negozio') ?>"<?= $attiva === '' ? ' aria-current="page"' : '' ?>>Tutti i ricambi <small><?= count(articoli()) ?></small></a><ul>
<?php foreach (sottocategorie() as $c) { ?>
  <li><a class="capo" href="<?= url(indirizzo_categoria($c)) ?>"<?= $attiva === $c['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($c['nome'])) ?> <small><?= count(articoli_in($c['codice'])) ?></small></a><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"<?= $attiva === $s['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($s['nome'])) ?> <small><?= count(articoli_di($s['codice'])) ?></small></a></li><?php } ?></ul></li>
<?php } ?>
</ul></nav></aside>
