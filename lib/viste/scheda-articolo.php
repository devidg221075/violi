<?php $v = voci($a); ?>
<li data-macchine="<?= e(implode(' ', $a['macchine'])) ?>" data-categorie="<?= e(implode(' ', $a['categorie'])) ?>" data-parole="<?= e(parole($a)) ?>"><a class="scheda" href="<?= url('ricambi/' . $a['codice']) ?>">
  <span class="foto"><?= immagine($a['foto'][0] ?? null, '') ?></span>
  <span class="sotto"><strong><?= e(tr($a['nome'])) ?></strong><small><?= $v ? count($v) . ' versioni: ' . e(implode(', ', array_map(function ($x) { return tr($x['nome']); }, $v))) : ($a['parametri'] ? 'Su misura' : e(tr($a['dati'][0]['valore'] ?? ''))) ?></small></span>
</a></li>
