<?php $padre = $c['padre'] ? categoria($c['padre']) : null; $n = count(articoli_in($c['codice'])); ?>
<div class="largo blocco">
  <?= vista('briciole', ['passi' => ['negozio' => 'Shop'] + ($padre ? [indirizzo_categoria($padre) => tr($padre['nome'])] : []), 'ora' => tr($c['nome'])]) ?>
  <h1><?= e(tr($c['nome'])) ?></h1>
  <div class="con-lato"><?= vista('albero', ['attiva' => $c['codice']]) ?>
  <div>
    <?php if ($c['descrizione']) { ?><div class="macchina<?= $c['foto'] ? '' : ' senza' ?>"><?php if ($c['foto']) { ?><div class="foto"><?= immagine($c['foto'], '', true) ?></div><?php } ?><div><p><?= e(tr($c['descrizione'])) ?></p>
      <?php if ($c['modelli']) { ?><p class="modelli"><span>Modelli:</span> <?php foreach ($c['modelli'] as $x) { ?><b><?= e($x) ?></b> <?php } ?></p><?php } ?>
      <?php foreach ($c['schede'] as $s) { ?><p><a class="freccia" href="<?= e($s['url']) ?>"><?= e(tr($s['nome'])) ?> su violimacchine.it</a></p><?php } ?></div></div><?php } ?>
    <?php if ($n) { ?><p class="quanti"><?= quanti($n) ?></p><?php } ?>
    <?php if ($n || sottocategorie($c['codice'])) { echo vista('reparto', ['c' => $c]); } else { ?><div class="vuoto"><p><strong>Non ci sono ancora articoli in questa categoria.</strong><br>Il ricambio si può chiedere comunque: <a href="<?= url('contatti') ?>">scrivici o chiamaci</a>.</p></div><?php } ?>
  </div></div>
</div>
