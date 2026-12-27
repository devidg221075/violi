<?php /* Testi, foto e ordine del sito ufficiale: pagina da tenere uguale all'originale */ $parti = [
    ['Chi è Violi Macchine', 'azienda', ['Grazie all’esperienza trentennale nella progettazione e produzione di macchine per il settore orafo, Violi nel corso del tempo ottiene la fiducia di molteplici realtà nel settore industriale e del recupero metalli preziosi.', 'Oggi l’azienda, facendo un lavoro di costante ricerca e sviluppo dei propri prodotti, è partner di importanti aziende nazionali ed internazionali.']],
    ['Progettazione', 'progettazione', ['Ricerca e sviluppo di nuove tecnologie sono i principi cardine dell’azienda. Il punto di partenza è l’esigenza del cliente; si cerca sempre partendo dalle tecnologie standard, di implementare processi di produzione affinché risultino più efficienti.']],
    ['Ricerca', 'ricerca', ['La fase del progetto, totalmente gestita dai nostri ingegneri, è uno dei valori aggiunti delle tecnologie Violi. Il design dei nostri prodotti è armonia tra semplicità d’uso, tecnologie all’avanguardia ed alte prestazioni di lavoro.']],
    ['Innovazione', 'innovazione', ['La capacità di fornire macchinari innovativi senza perdere di vista i sistemi tradizionali è caratteristica principale delle nostre tecnologie. Il know how acquisito in oltre 30 anni d’esperienza permette di innovare i nostri macchinari mantenendo la tradizione.']],
    ['Una missione di qualità', 'missione-qualita', ['Violi si impegna da oltre 30 anni a fornire prodotti totalmente Made In Italy.', 'Tutte le fasi di ricerca, progettuali e produttive si concentrano infatti nella nostra sede di Monte San Savino.']],
    ['Diamo forma alle tue esigenze', 'diamo-forma-alle-tue-esigenze', ['Violi, attenta alle esigenze del mercato, si dedica da sempre ad un modo di progettare, produrre e distribuire, che consiste nel dialogo diretto tra produttore e cliente.', 'Ogni macchinario può essere progettato e costruito secondo specifiche richieste. La sinergia tra cliente e Violi permette di produrre tecnologie all’avanguardia ed altamente performanti.']],
]; ?>
<section class="apertura"><div class="sfondo vivo"><img src="<?= risorsa('foto/sede-violi.webp') ?>" alt="" width="1600" height="1066" fetchpriority="high"></div><div class="sfondo tre-d"><canvas data-logo="<?= risorsa('violi-logo-web.webp') ?>" aria-hidden="true"></canvas></div><div class="sfondo tre-d"><canvas aria-hidden="true"></canvas></div>
<div class="largo"><div class="cornice">
  <p>Benvenuti in Violi Macchine</p>
  <h1>Da oltre <strong>30 anni</strong> tecnologie<br>Made in Italy <strong>nel mondo</strong><span>.</span></h1>
  <a class="pillola" href="<?= SITO_UFFICIALE ?>/prodotti">Scopri di più</a>
</div>
<div class="comandi" role="group" aria-label="Immagine in alto"><button type="button" aria-pressed="true">Foto</button><button type="button" aria-pressed="false">Macchina</button><button type="button" aria-pressed="false">Marchio</button><button type="button">Ferma</button></div>
</div></section>
<script src="<?= risorsa('apertura.js') ?>" defer></script>
<?php foreach ($parti as [$t, $foto, $testo]) { ?>
<section class="parte"><div class="largo"><div><h2><?= e($t) ?></h2><?php foreach ($testo as $x) { ?><p><?= e($x) ?></p><?php } ?></div><img src="<?= risorsa('foto/azienda/' . $foto . '.webp') ?>" alt="" width="570" height="660" loading="lazy"></div></section>
<?php } ?>
