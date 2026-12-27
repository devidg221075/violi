<nav class="lavorazioni" aria-label="Lavorazioni"><a href="<?= url('ricambi') ?>"<?= $attiva === '' ? ' aria-current="page"' : '' ?>>Tutti</a>
<?php foreach (categorie() as $c) { if (articoli_in($c['codice'])) { ?><a href="<?= url('ricambi/' . $c['codice']) ?>"<?= $attiva === $c['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($c['nome'])) ?></a>
<?php } } ?></nav>
