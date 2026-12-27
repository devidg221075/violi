<?php $n = count(articoli_di($m['codice'])); ?>
<li><a class="scheda" href="<?= url('macchine/' . $m['codice']) ?>">
  <span class="foto"><?= immagine(foto_macchina($m), '') ?></span>
  <span class="sotto"><strong><?= e(tr($m['nome'])) ?></strong><small><?= $n === 1 ? '1 ricambio' : $n . ' ricambi' ?></small></span>
</a></li>
