<aside class="lato"><button type="button" class="apri-albero" data-apre="albero" aria-expanded="false">Categorie<?= vista('icona', ['quale' => 'giu']) ?></button>
<nav id="albero" class="albero" aria-label="Categorie"><a class="tutti" href="<?= url('negozio') ?>"<?= $attiva === '' ? ' aria-current="page"' : '' ?>>Tutti i ricambi <small><?= count(articoli()) ?></small></a><ul>
<?php /* Aperto solo il ramo in cui ci si trova; gli altri si aprono con la freccia */
foreach (sottocategorie() as $c) {
    $figlie = sottocategorie($c['codice']);
    $aperta = $attiva === $c['codice'] || isset($figlie[$attiva]);
    $n = count(articoli_in($c['codice'])); ?>
  <li class="ramo<?= $aperta ? ' aperto' : '' ?><?= $n ? '' : ' senza-articoli' ?>"><div><a class="capo" href="<?= url(indirizzo_categoria($c)) ?>"<?= $attiva === $c['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($c['nome'])) ?> <?php if ($n) { ?><small><?= $n ?></small><?php } ?></a><?php if ($figlie) { ?><button type="button" data-ramo aria-expanded="<?= $aperta ? 'true' : 'false' ?>" aria-label="Sottocategorie: <?= e(tr($c['nome'])) ?>"><?= vista('icona', ['quale' => 'giu']) ?></button><?php } ?></div>
  <ul><?php foreach ($figlie as $s) { $m = count(articoli_di($s['codice'])); ?><li<?= $m ? '' : ' class="senza-articoli"' ?>><a href="<?= url(indirizzo_categoria($s)) ?>"<?= $attiva === $s['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($s['nome'])) ?> <?php if ($m) { ?><small><?= $m ?></small><?php } ?></a></li><?php } ?></ul></li>
<?php } ?>
</ul></nav></aside>
