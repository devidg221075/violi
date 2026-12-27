<?php
$c = categoria($a['categorie'][0]);
$passi = ['negozio' => 'Shop'];
if ($c && $c['padre']) { $p = categoria($c['padre']); $passi[indirizzo_categoria($p)] = tr($p['nome']); }
if ($c) { $passi[indirizzo_categoria($c)] = tr($c['nome']); }
$simili = array_slice(array_diff_key(articoli_in($a['categorie'][0]), [$a['codice'] => 1], gruppo($a)), 0, 4, true);
?>
<div class="largo blocco">
  <?= vista('briciole', ['passi' => $passi, 'ora' => tr($a['nome'])]) ?>
  <div class="articolo">
    <div class="galleria">
      <div class="grande"><?= immagine($a['foto'][0] ?? null, tr($a['nome']), true) ?></div>
      <?php if (count($a['foto']) > 1) { ?><div class="miniature"><?php foreach ($a['foto'] as $i => $f) { ?><button type="button" aria-label="Foto <?= $i + 1 ?>"<?= $i ? '' : ' aria-current="true"' ?>><?= immagine($f, '') ?></button><?php } ?></div><?php } ?>
    </div>
    <div>
      <h1><?= e(tr($a['nome'])) ?></h1>
      <?php if ($g = gruppo($a)) { ?><div class="versioni gemelli"><span class="etichetta"><?= e(tr($a['gruppo']['etichetta'])) ?></span><?php foreach ($g as $x) { ?><a href="<?= url(indirizzo_articolo($x)) ?>"<?= $x['codice'] === $a['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($x['gruppo']['voce'])) ?></a><?php } ?></div><?php } ?>
      <form class="scelta" data-articolo="<?= e($a['codice']) ?>" data-nome="<?= e(tr($a['nome'])) ?>" data-foto="<?= e($a['foto'][0]['file'] ?? '') ?>" data-unita="<?= e($a['unita']) ?>" action="<?= url('richiedi-preventivo') ?>">
        <?php foreach ($a['opzioni'] as $o) { $id = 'o-' . $o['codice']; $attr = 'data-opzione="' . e(tr($o['nome'])) . '" data-misura="' . e($o['unita'] ?? '') . '"' . ($o['obbligatoria'] ? ' data-obbligatoria' : '') . ($o['separa'] ? ' data-separa' : '');
        if ($o['tipo'] === 'scelta') { ?>
        <fieldset <?= $attr ?>><legend><?= e(tr($o['nome'])) ?><?php if ($o['multipla']) { ?> <small>anche più di uno</small><?php } ?></legend><div class="versioni">
          <?php foreach ($o['voci'] as $v) { ?><label><input type="<?= $o['multipla'] ? 'checkbox' : 'radio' ?>" name="<?= e($id) ?>" value="<?= e(tr($v)) ?>"<?= $o['multipla'] ? '' : ' required' ?>><span><?= e(tr($v)) ?></span></label><?php } ?>
        </div><?php if ($o['altra']) { ?><p class="campo altra"><label for="<?= e($id) ?>-altra"><?= e(tr($o['altra'])) ?></label><input id="<?= e($id) ?>-altra" type="text" data-altra></p><?php } ?></fieldset>
        <?php } else { ?>
        <p class="campo" <?= $attr ?>><label for="<?= e($id) ?>"><?= e(tr($o['nome'])) ?><?= $o['unita'] && $o['tipo'] !== 'elenco' ? ' (' . e($o['unita']) . ')' : '' ?></label>
        <?php if ($o['tipo'] === 'elenco') { ?><select id="<?= e($id) ?>"<?= $o['obbligatoria'] ? ' required' : '' ?>><option value="">Seleziona</option><?php foreach ($o['voci'] as $v) { ?><option><?= e(tr($v)) ?></option><?php } ?></select>
        <?php } else { ?><input id="<?= e($id) ?>" type="<?= $o['tipo'] === 'numero' ? 'number' : 'text' ?>"<?= $o['tipo'] === 'numero' ? ' step="any" min="0.01" inputmode="decimal"' : '' ?><?= $o['obbligatoria'] ? ' required' : '' ?>><?php } ?></p>
        <?php } } ?>
        <div class="invio"><p class="campo"><label for="quantita">Quantità (<?= e($a['unita']) ?>)</label><input id="quantita" name="quantita" type="number" min="<?= $a['unita'] === 'm²' ? '0.01' : '1' ?>" step="<?= $a['unita'] === 'm²' ? 'any' : '1' ?>" value="1" inputmode="numeric" required></p>
        <button class="bottone">Aggiungi al preventivo</button></div>
      </form>
      <?php if ($a['condizioni']) { ?><ul class="condizioni"><?php foreach ($a['condizioni'] as $x) { ?><li><?= e(tr($x)) ?></li><?php } ?></ul><?php } ?>
      <h2 class="titoletto">Descrizione</h2>
      <p><?= e(tr($a['descrizione'])) ?></p>
      <?php if ($a['dati']) { ?><h2 class="titoletto">Dati tecnici</h2><dl class="dati"><?php foreach ($a['dati'] as $d) { ?><div><dt><?= e(tr($d['nome'])) ?></dt><dd><?= e(tr($d['valore'])) ?></dd></div><?php } ?></dl><?php } ?>
      <p>Non sai se va bene per la tua macchina? Indica il modello nella richiesta: lo verifichiamo noi.</p>
    </div>
  </div>
  <?php if ($simili) { ?><h2 class="titoletto">Altri ricambi: <?= e(minuscola(tr($c['nome']))) ?></h2><ul class="griglia"><?php foreach ($simili as $x) { echo vista('scheda-articolo', ['a' => $x]); } ?></ul><?php } ?>
</div>
<?php if (Contesto::$base !== '') { $l = []; $n = 1; foreach (['' => 'Home'] + $passi + [indirizzo_articolo($a) => tr($a['nome'])] as $u => $nome) { $l[] = ['@type' => 'ListItem', 'position' => $n++, 'name' => $nome, 'item' => assoluto($u)]; } ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $l], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php } ?>
