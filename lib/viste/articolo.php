<?php $v = voci($a); $prima = categoria($a['categorie'][0] ?? ''); ?>
<div class="largo blocco">
  <?= vista('briciole', ['passi' => ['ricambi' => 'Ricambi'] + ($prima ? ['ricambi/' . $prima['codice'] => tr($prima['nome'])] : []), 'ora' => tr($a['nome'])]) ?>
  <div class="articolo">
    <div class="galleria">
      <div class="grande"><?= immagine($a['foto'][0] ?? null, tr($a['nome']), true) ?></div>
      <?php if (count($a['foto']) > 1) { ?><div class="miniature"><?php foreach ($a['foto'] as $i => $f) { ?><button type="button" aria-label="Foto <?= $i + 1 ?>"<?= $i ? '' : ' aria-current="true"' ?>><?= immagine($f, '') ?></button><?php } ?></div><?php } ?>
    </div>
    <div>
      <h1><?= e(tr($a['nome'])) ?></h1>
      <p class="guida"><?= e(tr($a['descrizione'])) ?></p>
      <?php if ($a['dati']) { ?><dl class="dati"><?php foreach ($a['dati'] as $d) { ?><div><dt><?= e(tr($d['nome'])) ?></dt><dd><?= e(tr($d['valore'])) ?></dd></div><?php } ?></dl><?php } ?>
      <form class="scelta" data-articolo="<?= e($a['codice']) ?>" data-nome="<?= e(tr($a['nome'])) ?>" data-foto="<?= e($a['foto'][0]['file'] ?? '') ?>" data-unita="<?= e($a['unita']) ?>" action="<?= url('preventivo') ?>">
        <?php if ($v) { ?>
        <fieldset><legend><?= e(tr($a['varianti']['etichetta'])) ?></legend><div class="versioni">
          <?php foreach ($v as $x) { ?><label><input type="radio" name="versione" value="<?= e($x['codice']) ?>" data-nome="<?= e(tr($x['nome'])) ?>" required><span><b><?= e(tr($x['nome'])) ?></b><?php foreach ($x['dati'] as $d) { ?><small><?= e(tr($d['nome'])) ?>: <?= e(tr($d['valore'])) ?></small><?php } ?></span></label><?php } ?>
        </div></fieldset>
        <?php } foreach ($a['parametri'] as $p) { $id = 'p-' . $p['codice']; if ($p['tipo'] === 'scelta') { ?>
        <fieldset data-parametro="<?= e(tr($p['nome'])) ?>"><legend><?= e(tr($p['nome'])) ?></legend><div class="versioni strette">
          <?php foreach ($p['opzioni'] as $o) { ?><label><input type="radio" name="<?= e($id) ?>" value="<?= e(tr($o)) ?>" required><span><b><?= e(tr($o)) ?></b></span></label><?php } ?>
        </div></fieldset>
        <?php } else { ?>
        <p class="campo" data-parametro="<?= e(tr($p['nome'])) ?>" data-misura="<?= e($p['unita'] ?? '') ?>"><label for="<?= e($id) ?>"><?= e(tr($p['nome'])) ?><?= isset($p['unita']) ? ' (' . e($p['unita']) . ')' : '' ?></label>
          <input id="<?= e($id) ?>" name="<?= e($id) ?>" type="<?= $p['tipo'] === 'numero' ? 'number' : 'text' ?>"<?php if ($p['tipo'] === 'numero') { ?> step="any" inputmode="decimal" min="<?= e($p['min'] ?? 0) ?>"<?= isset($p['max']) ? ' max="' . e($p['max']) . '"' : '' ?><?php } ?><?= $p['nota'] ? ' aria-describedby="' . e($id) . '-n"' : '' ?>>
          <?php if ($p['nota']) { ?><small id="<?= e($id) ?>-n"><?= e(tr($p['nota'])) ?></small><?php } ?></p>
        <?php } } ?>
        <?php if ($a['condizioni']) { ?><ul class="condizioni"><?php foreach ($a['condizioni'] as $c) { ?><li><?= e(tr($c)) ?></li><?php } ?></ul><?php } ?>
        <div class="invio"><p class="campo"><label for="quantita">Quantità (<?= e($a['unita']) ?>)</label><input id="quantita" name="quantita" type="number" min="1" step="<?= $a['unita'] === 'm²' ? 'any' : '1' ?>" value="1" inputmode="numeric" required></p>
        <button class="bottone">Aggiungi al preventivo</button></div>
      </form>
      <?php if (array_filter(array_map('macchina', $a['macchine']))) { ?><h2 class="titoletto">Usato su</h2>
      <ul><?php foreach ($a['macchine'] as $c) { if ($m = macchina($c)) { ?><li><a class="freccia" href="<?= url('macchine/' . $c) ?>"><?= e(tr($m['nome'])) ?></a></li><?php } } ?></ul><?php } ?>
      <p>Non sai se va bene per la tua macchina? Indica il modello nella richiesta: lo verifichiamo noi.</p>
    </div>
  </div>
</div>
