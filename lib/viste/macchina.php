<div class="largo blocco">
  <?= vista('briciole', ['passi' => ['macchine' => 'Macchine'], 'ora' => tr($m['nome'])]) ?>
  <div class="intro">
    <div>
      <h1><?= e(tr($m['nome'])) ?></h1>
      <p class="guida"><?= e(tr($m['descrizione'])) ?></p>
      <?php if ($m['modelli']) { ?><p class="modelli"><span>Modelli:</span> <?php foreach ($m['modelli'] as $x) { ?><b><?= e($x) ?></b> <?php } ?></p><?php } ?>
      <?php if ($m['scheda']) { ?><p><a class="freccia" href="<?= e($m['scheda']) ?>">Scheda della macchina su violimacchine.it</a></p><?php } ?>
    </div>
    <?php if ($m['foto']) { ?><div class="foto"><?= immagine($m['foto'], tr($m['nome']), true) ?></div><?php } ?>
  </div>
  <h2 class="titoletto">Ricambi per questo tipo di macchina</h2>
  <p>Non sai se vanno bene per il tuo modello? Scrivilo nella richiesta di preventivo: lo verifichiamo noi.</p>
  <ul class="griglia"><?php foreach (articoli_di($m['codice']) as $a) { echo vista('scheda-articolo', ['a' => $a]); } ?></ul>
</div>
