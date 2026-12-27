<!doctype html>
<html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?= e($titolo) ?> | Pannello Violi</title>
<link rel="icon" href="<?= risorsa('icone/icona.svg') ?>" type="image/svg+xml"><link rel="stylesheet" href="<?= risorsa('pannello.css') ?>"></head>
<?php if (!$io) { ?><body class="porta"><main><img src="<?= risorsa('violi-logo-web.svg') ?>" alt="Violi Macchine"><?= $contenuto ?></main><?php } else { ?>
<body data-base="<?= link_p() ?>"><div class="tutto"><aside class="fianco"><img src="<?= risorsa('violi-logo-web-bianco.svg') ?>" alt="Violi Macchine">
<nav aria-label="Pannello"><a href="<?= link_p() ?>"<?= $pagina !== 'accessi' ? ' class="qui"' : '' ?>>Catalogo</a><a href="<?= link_p('accessi') ?>"<?= $pagina === 'accessi' ? ' class="qui" aria-current="page"' : '' ?>>Accessi</a><a href="<?= e(Contesto::$base) ?>" target="_blank" rel="noopener">Vedi il sito</a><form method="post" action="<?= link_p('esci') ?>"><button>Esci</button></form></nav></aside>
<main><?= $contenuto ?></main></div><div class="avviso" role="status" hidden></div><script src="<?= risorsa('pannello.js') ?>" defer></script><?php } ?></body></html>
