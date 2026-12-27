<section class="apertura"><img src="<?= risorsa('foto/testata.webp') ?>" alt="" width="1500" height="1000" fetchpriority="high">
<div class="largo"><div class="cornice">
  <p>Ricambi originali Violi Macchine</p>
  <h1>Trova il ricambio per la <strong>tua macchina.</strong></h1>
  <form class="cerca" action="<?= url('ricambi') ?>" method="get" role="search">
    <label for="q">Nome del pezzo o modello della macchina</label>
    <div><input id="q" name="q" type="search" placeholder="Per esempio: sfere, VM/C20" autocomplete="off"><button class="bottone">Cerca</button></div>
  </form>
</div></div></section>
<section class="largo blocco">
  <h2 class="centro">Che macchina hai?</h2>
  <p class="centro guida">Scegli la tua: vedi solo i ricambi compatibili.</p>
  <ul class="griglia"><?php foreach (macchine() as $m) { echo vista('scheda-macchina', ['m' => $m]); } ?>
    <li><a class="scheda tutte" href="<?= url('ricambi') ?>"><strong>Non la trovi?</strong><span>Guarda tutti i ricambi</span></a></li></ul>
</section>
<section class="fascia"><div class="largo blocco">
  <h2>Come funziona</h2>
  <ol class="passi">
    <li><strong>Scegli il pezzo</strong>Parti dalla macchina, dalla lavorazione o dalla ricerca.</li>
    <li><strong>Indica misura e quantità</strong>Trovi già le versioni disponibili e i dati da indicare.</li>
    <li><strong>Chiedi il preventivo</strong>Metti insieme più articoli in una sola richiesta.</li>
  </ol>
</div></section>
