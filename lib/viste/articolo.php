<?php
/* Scheda dell'articolo. L'impianto è uno solo; la parte centrale cambia con il modello di scheda (vedi modello_scheda):
   misure = si sceglie da un elenco, su-misura = si scrive o si seleziona, modelli = articoli gemelli, unico = nessuna scelta. */
$modello = modello_scheda($a);
$c = categoria($a['categorie'][0]);
$passi = ['negozio' => 'Shop'];
if ($c && $c['padre']) { $p = categoria($c['padre']); $passi[indirizzo_categoria($p)] = tr($p['nome']); }
if ($c) { $passi[indirizzo_categoria($c)] = tr($c['nome']); }
$gemelli = gruppo($a);
$simili = array_slice(array_diff_key(articoli_in($a['categorie'][0]), [$a['codice'] => 1], $gemelli), 0, 4, true);
$foto = $a['foto'][0] ?? null;
$metri = $a['unita'] === 'm²';
ob_start(); if ($a['dati']) { ?><section class="tecnici"><h2>Dati tecnici</h2><dl><?php foreach ($a['dati'] as $d) { ?><div><dt><?= e(tr($d['nome'])) ?></dt><dd><?= e(tr($d['valore'])) ?></dd></div><?php } ?></dl></section><?php } $dati = ob_get_clean();
?>
<div class="articolo <?= $modello ?>">
  <div class="fascia"><div class="largo">
    <?= vista('briciole', ['passi' => $passi, 'ora' => tr($a['nome'])]) ?>
    <h1><?= e(tr($a['nome'])) ?></h1>
    <p><?= e(tr($a['descrizione'])) ?></p>
  </div></div>
  <div class="scena">
    <div class="palco<?= count($a['foto']) > 1 ? ' con-miniature' : '' ?>">
      <div class="grande"><?= immagine($foto, tr($a['nome']), true) ?></div>
      <?php if (count($a['foto']) > 1) { ?><div class="miniature<?= count($a['foto']) > 3 ? ' tante' : '' ?>"><?php foreach ($a['foto'] as $i => $f) { ?><button type="button" aria-label="Foto <?= $i + 1 ?>"<?= $i ? '' : ' aria-current="true"' ?>><?= immagine($f, '') ?></button><?php } ?></div><?php } ?>
      <?php if ($modello === 'modelli') { ?><dl class="display"><div><dt><?= e(tr($a['gruppo']['etichetta'])) ?></dt><dd><?= e(tr($a['gruppo']['voce'])) ?></dd></div></dl>
      <?php } elseif ($modello !== 'unico') { ?><noscript><style>[data-display]{display:none!important}</style></noscript><dl class="display<?= count($a['opzioni']) > 1 ? ' piu' : '' ?>" data-display aria-live="polite"><?php foreach ($a['opzioni'] as $o) { ?><div><dt><?= e(tr($o['nome'])) ?></dt><dd class="manca">da scegliere</dd></div><?php } ?></dl><?php } ?>
    </div>
    <div class="pannello">
      <?php if ($modello === 'modelli') { ?><nav class="modelli-foto" aria-label="<?= e(tr($a['gruppo']['etichetta'])) ?>"><p><?= e(tr($a['gruppo']['etichetta'])) ?></p><?php foreach ($gemelli as $x) { ?><a href="<?= url(indirizzo_articolo($x)) ?>"<?= $x['codice'] === $a['codice'] ? ' aria-current="page"' : '' ?>><?= immagine($x['foto'][0] ?? null, '') ?><?= e(tr($x['gruppo']['voce'])) ?></a><?php } ?></nav>
      <?php } elseif ($gemelli) { ?><nav class="gemelli" aria-label="<?= e(tr($a['gruppo']['etichetta'])) ?>"><p><?= e(tr($a['gruppo']['etichetta'])) ?></p><?php foreach ($gemelli as $x) { ?><a href="<?= url(indirizzo_articolo($x)) ?>"<?= $x['codice'] === $a['codice'] ? ' aria-current="page"' : '' ?>><?= e(tr($x['gruppo']['voce'])) ?></a><?php } ?></nav>
      <?php } elseif ($modello === 'unico') { echo $dati; } ?>
      <form class="scelta" data-articolo="<?= e($a['codice']) ?>" data-nome="<?= e(tr($a['nome'])) ?>" data-foto="<?= e($foto['file'] ?? '') ?>" data-unita="<?= e($a['unita']) ?>" action="<?= url('richiedi-preventivo') ?>">
        <?php foreach ($a['opzioni'] as $o) { $id = 'o-' . $o['codice']; $attr = 'data-opzione="' . e(tr($o['nome'])) . '" data-misura="' . e($o['unita'] ?? '') . '"' . ($o['obbligatoria'] ? ' data-obbligatoria' : '') . ($o['separa'] ? ' data-separa' : '');
        if ($o['tipo'] === 'scelta') { $corte = max(array_map(fn($v) => mb_strlen(tr($v)), $o['voci'])) < 10; ?>
        <fieldset <?= $attr ?>><legend><?= e(tr($o['nome'])) ?><?php if ($o['multipla']) { ?> <small>anche più di uno</small><?php } ?></legend><div class="versioni<?= $corte ? ' corte' : '' ?>">
          <?php foreach ($o['voci'] as $v) { ?><label><input type="<?= $o['multipla'] ? 'checkbox' : 'radio' ?>" name="<?= e($id) ?>" value="<?= e(tr($v)) ?>"<?= $o['multipla'] ? '' : ' required' ?>><span><?= e(tr($v)) ?></span></label><?php } ?>
        </div><?php if ($o['altra']) { ?><p class="campo altra"><label for="<?= e($id) ?>-altra"><?= e(tr($o['altra'])) ?></label><input id="<?= e($id) ?>-altra" type="text" data-altra></p><?php } ?></fieldset>
        <?php } else { ?>
        <p class="campo" <?= $attr ?>><label for="<?= e($id) ?>"><?= e(tr($o['nome'])) ?><?= $o['unita'] && $o['tipo'] !== 'elenco' ? ' (' . e($o['unita']) . ')' : '' ?></label>
        <?php if ($o['tipo'] === 'elenco') { ?><select id="<?= e($id) ?>"<?= $o['obbligatoria'] ? ' required' : '' ?>><option value="">Seleziona</option><?php foreach ($o['voci'] as $v) { ?><option><?= e(tr($v)) ?></option><?php } ?></select>
        <?php } else { ?><input id="<?= e($id) ?>" type="<?= $o['tipo'] === 'numero' ? 'number' : 'text' ?>"<?= $o['tipo'] === 'numero' ? ' step="any" min="0.01" inputmode="decimal"' : '' ?><?= $o['obbligatoria'] ? ' required' : '' ?>><?php } ?></p>
        <?php } } ?>
        <div class="invio">
          <?php if ($a['opzioni']) { ?><p class="riepilogo" data-riepilogo aria-hidden="true">Scegli le misure</p><?php } ?>
          <div class="campo"><label for="quantita">Quantità (<?= e($a['unita']) ?>)</label><div class="passo"><button type="button" data-passo="-1" aria-label="Diminuisci la quantità">−</button><input id="quantita" name="quantita" type="number" min="<?= $metri ? '0.01' : '1' ?>" step="<?= $metri ? 'any' : '1' ?>" value="1" inputmode="<?= $metri ? 'decimal' : 'numeric' ?>" required><button type="button" data-passo="1" aria-label="Aumenta la quantità">+</button></div></div>
          <button class="bottone">Aggiungi al preventivo</button>
        </div>
      </form>
      <?php if ($a['condizioni']) { ?><ul class="condizioni"><?php foreach ($a['condizioni'] as $x) { ?><li><?= e(tr($x)) ?></li><?php } ?></ul><?php } ?>
      <?php if ($allegati = allegati($a)) { ?><section class="allegati"><h2>Documenti</h2><?php foreach ($allegati as $x) { ?><a href="<?= risorsa('allegati/' . rawurlencode($x['file'])) ?>" target="_blank"><b><?= e($x['tipo']) ?></b><span><?= e(tr($x['nome'])) ?> <small>(<?= e($x['peso']) ?>)</small></span></a><?php } ?></section><?php } ?>
      <p class="dubbio">Non sai se va bene per la tua macchina? Indica il modello nella richiesta: lo verifichiamo noi.</p>
    </div>
  </div>
  <?php if ($dati && $modello !== 'unico') { ?><div class="largo sotto-dati"><?= $dati ?></div><?php } ?>
  <?php if ($simili) { ?><div class="largo simili"><h2>Altri ricambi: <?= e(minuscola(tr($c['nome']))) ?></h2><ul class="griglia"><?php foreach ($simili as $x) { echo vista('scheda-articolo', ['a' => $x]); } ?></ul></div><?php } ?>
</div>
<?php if (Contesto::$base !== '') { $l = []; $n = 1; foreach (['' => 'Home'] + $passi + [indirizzo_articolo($a) => tr($a['nome'])] as $u => $nome) { $l[] = ['@type' => 'ListItem', 'position' => $n++, 'name' => $nome, 'item' => assoluto($u)]; } ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $l], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?php } ?>
