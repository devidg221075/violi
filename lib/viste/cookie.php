<?php /* Elenco di tutto ciò che si salva nel browser: va aggiornato insieme al codice */
$righe = [
    ['violi-preventivo-2', 'Violi Macchine', 'Memoria del browser', 'Tiene gli articoli che metti nel preventivo, anche se chiudi la pagina. Non ci arriva finché non invii la richiesta.', 'Finché non svuoti la lista o cancelli i dati del browser'],
    ['violi-consensi', 'Violi Macchine', 'Memoria del browser', 'Ricorda le tue scelte sui cookie, così non te le chiediamo ogni volta.', '6 mesi, poi te lo richiediamo'],
    ['bn_challenge_session', 'BitNinja, per conto di Violi Macchine', 'Cookie', 'Protegge il sito dagli attacchi. Compare solo quando il sistema di sicurezza controlla un accesso.', 'Circa un’ora'],
    ['violi_accesso, violi_dispositivo, violi_dopo, violiPannello', 'Violi Macchine', 'Cookie e memoria del browser', 'Servono solo a chi lavora nel pannello di controllo. I visitatori non li ricevono.', 'Fino all’uscita o alla scadenza dell’accesso'],
]; ?>
<div class="largo blocco testo-legale">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Cookie policy']) ?>
  <h1>Cookie policy</h1>
  <p class="nota">Aggiornata il 27 dicembre 2026.</p>
  <p>I cookie sono piccoli file che un sito salva nel tuo browser; la memoria del browser funziona in modo simile. Li dividiamo in due gruppi: <strong>tecnici</strong>, che servono a far funzionare il sito e non chiedono il consenso, e <strong>di terze parti</strong>, che partono solo se li accetti. Non usiamo cookie di profilazione né pubblicitari.</p>
  <p><button type="button" class="pillola" data-scelte-cookie>Rivedi le tue scelte sui cookie</button></p>
  <h2>Tecnici, sempre attivi</h2>
  <div class="schede-cookie"><?php foreach ($righe as [$n, $chi, $tipo, $a, $quanto]) { ?>
    <section><h3><?= e($n) ?></h3><p><?= e($a) ?></p><dl><dt>Di chi</dt><dd><?= e($chi) ?></dd><dt>Tipo</dt><dd><?= e($tipo) ?></dd><dt>Durata</dt><dd><?= e($quanto) ?></dd></dl></section>
  <?php } ?></div>
  <h2>Di terze parti, solo se li accetti</h2>
  <div class="schede-cookie"><section><h3>Google Maps</h3><p>Mostra la mappa nella pagina Contatti. Quando si carica, Google può salvare e leggere cookie suoi e riceve il tuo indirizzo di rete.</p><dl><dt>Di chi</dt><dd>Google Ireland Limited e Google LLC</dd><dt>Tipo</dt><dd>Cookie di terza parte</dd><dt>Durata</dt><dd>Decisa da Google: <a href="https://policies.google.com/technologies/cookies?hl=it">elenco dei cookie di Google</a></dd></dl></section></div>
  <h2>Statistiche senza cookie</h2>
  <p>Contiamo le visite da soli e solo in totale, senza salvare niente nel tuo browser. Come funziona è spiegato nella <a href="<?= url('privacy-policy') ?>">privacy policy</a>.</p>
  <h2>Come cambiare idea</h2>
  <p>Con «Rivedi le tue scelte sui cookie», qui sopra e in fondo a ogni pagina. Puoi anche cancellare o bloccare i cookie dalle impostazioni del browser: se blocchi quelli tecnici, la lista del preventivo potrebbe non restare salvata.</p>
</div>
