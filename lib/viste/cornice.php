<?php
$voci = ['' => 'Home', 'ricambi' => 'Ricambi', 'macchine' => 'Macchine', 'azienda' => 'Azienda', 'contatti' => 'Contatti'];
$qui = explode('/', Contesto::$percorso)[0];
?><!DOCTYPE html>
<html lang="<?= e(Contesto::$lingua) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($titolo) ?> | Violi Macchine</title>
<?php if ($descrizione) { ?><meta name="description" content="<?= e($descrizione) ?>">
<?php } if ($stato !== 200 || $vista === 'preventivo') { ?><meta name="robots" content="noindex">
<?php } ?>
<meta name="theme-color" content="#045327">
<link rel="preload" href="<?= risorsa('caratteri/titillium-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= risorsa('sito.css') ?>">
</head>
<body>
<a class="salta" href="#contenuto">Vai al contenuto</a>
<div class="barra"><div class="largo">
  <a href="tel:+390575810487">+39 0575 810487</a>
  <span>Via XXV Aprile, 86, 52048 Monte San Savino (AR)</span>
  <a class="ufficiale" href="<?= SITO_UFFICIALE ?>">violimacchine.it</a>
</div></div>
<header class="testa"><div class="largo">
  <a class="logo" href="<?= url() ?>"><img src="<?= risorsa('violi-logo-web.svg') ?>" alt="Violi Macchine, home" width="150" height="60"></a>
  <nav aria-label="Menù principale">
<?php foreach ($voci as $p => $nome) { ?>
    <a href="<?= url($p) ?>"<?= $qui === $p ? ' aria-current="page"' : '' ?>><?= e($nome) ?></a>
<?php } ?>
  </nav>
  <a class="lista" href="<?= url('preventivo') ?>">Preventivo <b data-conta hidden></b></a>
</div></header>
<main id="contenuto">
<?= $contenuto ?>
</main>
<footer class="piede"><div class="largo">
  <div><img src="<?= risorsa('violi-logo-web-bianco.svg') ?>" alt="Violi Macchine" width="150" height="60" loading="lazy"></div>
  <address><strong>Violi Macchine S.r.l.</strong><br>Via XXV Aprile, 86<br>52048 Monte San Savino (AR), Italia<br>P.IVA IT02200090518</address>
  <p><strong>Contatti</strong><br><a href="tel:+390575810487">+39 0575 810487</a><br><a href="mailto:sales@violimacchine.it">sales@violimacchine.it</a></p>
  <p><strong>Informazioni</strong><br><a href="<?= SITO_UFFICIALE ?>">Macchine e impianti</a><br><a href="https://www.iubenda.com/privacy-policy/86091182/legal">Privacy policy</a><br><a href="https://www.iubenda.com/privacy-policy/86091182/cookie-policy">Cookie policy</a></p>
</div></footer>
<div class="avviso" role="status" aria-live="polite" hidden></div>
<script src="<?= risorsa('sito.js') ?>" defer></script>
</body>
</html>
