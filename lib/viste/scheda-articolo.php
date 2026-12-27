<li data-codice="<?= e($a['codice']) ?>" data-parole="<?= e(parole($a)) ?>"><a class="scheda" href="<?= url(indirizzo_articolo($a)) ?>">
  <span class="foto"><?= immagine($a['foto'][0] ?? null, '') ?></span>
  <span class="sotto"><strong><?= e(tr($a['nome'])) ?></strong><small><?= e(in_breve($a)) ?></small></span>
</a></li>
