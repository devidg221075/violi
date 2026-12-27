<?php
$voci = ['' => 'Home', 'azienda-macchinari-orafi-recupero-metalli-preziosi-industrie' => 'Azienda', 'negozio' => 'Shop', 'contatti' => 'Contatti'];
$qui = Contesto::$percorso;
$attiva = in_array($vista, ['articolo', 'categoria'], true) ? 'negozio' : $qui;
?><!DOCTYPE html>
<html lang="<?= e(Contesto::$lingua) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($titolo) ?> | Violi Macchine</title>
<?php if ($descrizione) { ?><meta name="description" content="<?= e($descrizione) ?>">
<?php } if ($stato !== 200 || $vista === 'preventivo' || di_prova()) { ?><meta name="robots" content="noindex">
<?php } elseif (Contesto::$base !== '') { ?><link rel="canonical" href="<?= e(assoluto($qui)) ?>">
<?php } ?>
<meta name="theme-color" content="#045327">
<?php if (Contesto::$base !== '') { ?><link rel="icon" href="<?= e(Contesto::$base) ?>favicon.ico" sizes="32x32">
<?php } ?><link rel="icon" href="<?= risorsa('icone/icona.svg') ?>" type="image/svg+xml" sizes="any">
<link rel="apple-touch-icon" href="<?= risorsa('icone/icona-apple.png') ?>">
<link rel="manifest" href="<?= risorsa('icone/site.webmanifest') ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="Violi Macchine"><meta property="og:title" content="<?= e($titolo) ?>">
<?php if ($descrizione) { ?><meta property="og:description" content="<?= e($descrizione) ?>">
<?php } if (Contesto::$base !== '') { ?><meta property="og:url" content="<?= e(assoluto($qui)) ?>"><meta property="og:image" content="<?= e(assoluto('assets/icone/condivisione.png')) ?>"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<?php } ?>
<link rel="preload" href="<?= risorsa('caratteri/titillium-300.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= risorsa('caratteri/titillium-400.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= risorsa('caratteri/titillium-600.woff2') ?>" as="font" type="font/woff2" crossorigin>
<script>document.documentElement.className='js'</script>
<link rel="stylesheet" href="<?= risorsa('sito.css') ?>">
</head>
<body<?= ($vista ?? '') === 'articolo' ? ' class="vista-articolo"' : '' ?><?= $stato === 200 && (impostazioni()['db']['nome'] ?? '') !== '' ? ' data-visite' : '' ?> data-radice="<?= e(Contesto::$radice) ?>" data-file="<?= e(Contesto::$file) ?>">
<a class="salta" href="#contenuto">Vai al contenuto</a>
<div class="barra"><div class="largo">
  <a class="tel" href="tel:+390575810487"><?= vista('icona', ['quale' => 'telefono']) ?>(+39) 0575 810487</a>
  <a class="dove" href="https://www.google.com/maps/search/?api=1&amp;query=Violi+Macchine+Via+XXV+Aprile+86+Monte+San+Savino"><?= vista('icona', ['quale' => 'luogo']) ?>Via XXV Aprile, 86, 52048 Monte San Savino AR - ITALY</a>
  <div class="social"><span>Seguici su</span><?= vista('social') ?></div>
</div></div>
<header class="testa"><div class="largo">
  <a class="logo" href="<?= url() ?>"><img src="<?= risorsa('violi-logo-web.svg') ?>" alt="Violi Macchine, home" width="150" height="60"></a>
  <nav id="menu" aria-label="Menù principale">
<?php foreach ($voci as $p => $nome) { $ora = ($attiva === $p ? ' class="attiva"' : '') . ($qui === $p ? ' aria-current="page"' : '');
    if ($p !== 'negozio') { ?>
    <a href="<?= url($p) ?>"<?= $ora ?>><?= e($nome) ?></a>
<?php } else { ?>
    <div class="con-tendina"><a href="<?= url($p) ?>"<?= $ora ?>>Shop</a><button type="button" data-apre="tendina" aria-expanded="false" aria-label="Categorie dello shop"><?= vista('icona', ['quale' => 'giu']) ?></button>
      <div id="tendina" class="tendina"><ul class="largo">
<?php foreach (sottocategorie() as $c) { ?>
        <li><a class="capo" href="<?= url(indirizzo_categoria($c)) ?>"><?= e(tr($c['nome'])) ?></a><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></li><?php } ?></ul></li>
<?php } ?>
      </ul></div></div>
<?php } } ?>
  </nav>
  <div class="attrezzi">
    <?php if (count(LINGUE) > 1) { ?><div class="lingue"><?php foreach (LINGUE as $l => $nome) { $u = Contesto::$radice . trim(($l === array_key_first(LINGUE) ? '' : $l . '/') . $qui, '/'); ?><a href="<?= e($u) ?>" lang="<?= e($l) ?>" aria-label="<?= e($nome) ?>"<?= $l === Contesto::$lingua ? ' aria-current="true"' : '' ?>><?= e(strtoupper($l)) ?></a><?php } ?></div><?php } // compare da solo quando c'è una seconda lingua ?>
    <button type="button" class="tondo" data-apre="cerca-alta" aria-expanded="false" aria-label="Cerca"><?= vista('icona', ['quale' => 'cerca']) ?></button>
    <a class="lista" href="<?= url('richiedi-preventivo') ?>">Preventivo <b data-conta hidden></b></a>
    <button type="button" class="tondo solo-piccolo" data-apre="menu" aria-expanded="false" aria-label="Menù"><?= vista('icona', ['quale' => 'menu']) ?></button>
  </div>
</div><div id="cerca-alta" class="cerca-alta"><div class="largo"><?= vista('cerca', ['id' => 'q-alta']) ?></div></div></header>
<main id="contenuto">
<?= $contenuto ?>
</main>
<footer class="piede"><div class="vetro"><img src="<?= risorsa('foto/azienda/sede-piede.webp') ?>" alt="" width="1600" height="982" loading="lazy"><div class="largo">
  <section><h2>Violi Macchine S.r.l.</h2>
    <p><strong>Indirizzo:</strong> Via XXV Aprile 86<br><strong>Località:</strong> Monte San Savino (Arezzo) – Italy<br><strong>Telefono:</strong> +39 0575 810487<br><strong>Cod. Fisc. e P.IVA:</strong> IT02200090518</p>
    <p>Protagonista nel settore orafo, industriale e del recupero metalli preziosi da oltre 30 anni, Violi Macchine nel corso del tempo ottiene la fiducia di molteplici realtà produttive.<br>Oggi l’azienda, continuando a promuovere il Made In Italy, è partner di industrie nazionali ed internazionali.</p></section>
  <section><h2>Contatti</h2>
    <p>Affidati ai professionisti Violi Macchine. La capacità di innovare senza perdere di vista le tecnologie tradizionali, caratterizzano da oltre 30 anni il nostro ed il vostro successo!</p>
    <div class="doppio"><p>Violi Macchine S.r.l.<br><span>Via XXV Aprile, 86<br>Monte San Savino (AR) ITALY</span><br><a href="https://www.google.com/maps/search/?api=1&amp;query=Violi+Macchine+Via+XXV+Aprile+86+Monte+San+Savino"><?= vista('icona', ['quale' => 'luogo']) ?>Trovaci sulla mappa</a><br><br>Info e supporto<br><a class="tenue" href="tel:+390575810487"><?= vista('icona', ['quale' => 'telefono']) ?>+39 0575 810487</a></p>
    <p>La nostra e-mail<br><a href="mailto:sales@violimacchine.it"><?= vista('icona', ['quale' => 'posta']) ?>sales@violimacchine.it</a></p></div></section>
</div></div>
<div class="fine"><div class="largo"><span><?php /* l'anno segue il calendario da solo */ echo date('Y') ?>© powered by Keyidea. All rights reserved.</span><nav aria-label="Informazioni"><a href="<?= url() ?>">Home</a><a href="<?= url('privacy-policy') ?>">Privacy Policy</a><a href="<?= url('cookie-policy') ?>">Cookie Policy</a><button type="button" data-scelte-cookie>Rivedi le tue scelte sui cookie<span data-stato-cookie></span></button><a href="<?= url('contatti') ?>">Contatti</a></nav></div></div>
</footer>
<?= vista('biscotti') ?>
<div class="avviso" role="status" aria-live="polite" hidden></div>
<script src="<?= risorsa('sito.js') ?>" defer></script>
</body>
</html>
