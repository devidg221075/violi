<?php /* Informativa (artt. 13 GDPR e 122 Codice privacy). Deve dire quello che il sito fa davvero: se cambia il codice, si aggiorna qui e si cambia la data */
$tempi = tempi(); ?>
<div class="largo blocco testo-legale">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Privacy policy']) ?>
  <h1>Privacy policy</h1>
  <p class="nota">Aggiornata il 27 dicembre 2026. Vale per lo store dei ricambi Violi Macchine.</p>
  <h2>In breve</h2>
  <ul>
    <li>Usiamo i dati che scrivi nei moduli solo per risponderti e prepararti il preventivo.</li>
    <li>Non facciamo pubblicità, non creiamo profili e non vendiamo i tuoi dati.</li>
    <li>Il sito non usa cookie di profilazione. La mappa di Google si carica solo se lo vuoi tu.</li>
    <li>Puoi chiederci quando vuoi di vedere, correggere o cancellare i tuoi dati.</li>
  </ul>
  <h2>Chi tratta i tuoi dati</h2>
  <p>Il titolare del trattamento è <strong>Violi Macchine S.r.l.</strong>, Via XXV Aprile 86, 52048 Monte San Savino (AR), P.IVA IT02200090518.<br>Email: <a href="mailto:marketing@violimacchine.it">marketing@violimacchine.it</a>. Telefono: <a href="tel:+390575810487">+39 0575 810487</a>.</p>
  <h2>Quali dati, perché e per quanto tempo</h2>
  <h3>Preventivi, messaggi e foto</h3>
  <p>Raccogliamo quello che scrivi nel modulo: nome e cognome, azienda, Paese, email, telefono, macchina o matricola se la indichi, articoli scelti, messaggio e foto del pezzo. Dalla foto togliamo i dati nascosti, come il luogo dello scatto. Conserviamo anche le nostre risposte e il preventivo allegato.</p>
  <dl>
    <dt>Perché</dt><dd>Rispondere alla tua richiesta e preparare il preventivo.</dd>
    <dt>Base giuridica</dt><dd>Passi chiesti da te prima di un contratto (art. 6.1.b GDPR). Se scrivi per conto di un’azienda, il nostro legittimo interesse a rispondere all’azienda per cui lavori (art. 6.1.f).</dd>
    <dt>Per quanto</dt><dd><?= $tempi['richieste'] ?> mesi dalla richiesta. Il sito li cancella da solo; le email che contengono la richiesta seguono lo stesso termine. Ciò che riconosciamo come spam si cancella dopo <?= $tempi['spam'] ?> giorni. Se nasce un ordine, i documenti contabili si tengono 10 anni come chiede la legge (art. 6.1.c).</dd>
    <dt>È obbligatorio?</dt><dd>I campi segnati con l’asterisco sì: senza non possiamo risponderti. Gli altri li scegli tu.</dd>
  </dl>
  <h3>Sicurezza del sito e dei moduli</h3>
  <p>Per tenere lontani spam e attacchi usiamo l’indirizzo di rete (IP), i dati tecnici del browser e il controllo «Sono una persona», che è un calcolo fatto dal tuo browser senza servizi esterni.</p>
  <dl>
    <dt>Base giuridica</dt><dd>Legittimo interesse a proteggere il sito e chi lo usa (art. 6.1.f).</dd>
    <dt>Per quanto</dt><dd>Il conteggio delle richieste inviate usa un’impronta cifrata dell’indirizzo, che il sito elimina dopo poche ore. I registri tecnici del server restano per il tempo previsto dal fornitore che lo ospita, salvo indagini su abusi.</dd>
  </dl>
  <h3>Statistiche di visita</h3>
  <p>Contiamo quante persone aprono le pagine, da quale sito arrivano, con quale tipo di dispositivo, che cosa cercano nel catalogo e da quale pagina passano a quale altra. Lo facciamo noi, senza cookie e senza servizi esterni, e teniamo solo i totali del giorno. Per non contare due volte la stessa persona usiamo un’impronta cifrata, ricavata dal browser e dall’indirizzo di rete accorciato: più persone possono avere la stessa, cambia ogni giorno e non permette di seguirti da un giorno all’altro.</p>
  <dl>
    <dt>Base giuridica</dt><dd>Legittimo interesse a capire quali ricambi servono e a migliorare il sito (art. 6.1.f).</dd>
    <dt>Per quanto</dt><dd>L’impronta si cancella con la prima visita del giorno dopo. I totali non riguardano una persona precisa: quelli dei passaggi tra le pagine si cancellano dopo <?= $tempi['percorsi'] ?> giorni, gli altri dopo <?= $tempi['totali'] ?> mesi.</dd>
  </dl>
  <h3>Mappa di Google</h3>
  <p>Nella pagina Contatti la mappa si carica solo se la apri o se la accetti. In quel momento Google riceve il tuo indirizzo di rete e i dati del browser e può usare i suoi cookie, secondo la <a href="https://policies.google.com/privacy?hl=it">sua informativa</a>.</p>
  <dl>
    <dt>Base giuridica</dt><dd>Il tuo consenso (art. 6.1.a GDPR e art. 122 del Codice privacy), che puoi ritirare quando vuoi: <button type="button" class="come-link" data-scelte-cookie>rivedi le tue scelte sui cookie</button>.</dd>
  </dl>
  <h2>Chi può vedere i dati</h2>
  <p>Il personale di Violi Macchine che si occupa delle richieste e i fornitori che lavorano per noi: chi realizza e cura il sito, chi ospita il sito e la posta, chi lo protegge dagli attacchi (BitNinja). Trattano i dati solo secondo le nostre istruzioni; l’elenco aggiornato si può chiedere al titolare. Le autorità, se la legge lo impone. I dati non si diffondono.</p>
  <h2>Dati fuori dall’Unione europea</h2>
  <p>La mappa può comportare un trasferimento verso Google LLC negli Stati Uniti, coperto dalla decisione di adeguatezza della Commissione europea sul Data Privacy Framework. Se un altro fornitore dovesse trattare dati fuori dallo Spazio economico europeo, lo farà solo con le garanzie degli articoli 44 e seguenti del GDPR.</p>
  <h2>I tuoi diritti</h2>
  <p>Puoi chiederci di accedere ai tuoi dati, correggerli, cancellarli, limitarne l’uso o riceverli in un formato leggibile da un computer, e ritirare un consenso senza effetti su quanto fatto prima. Scrivi a <a href="mailto:marketing@violimacchine.it">marketing@violimacchine.it</a>: è gratis e rispondiamo entro un mese.</p>
  <p class="risalto"><strong>Diritto di opposizione.</strong> Puoi opporti in qualsiasi momento, per motivi legati alla tua situazione, ai trattamenti basati sul legittimo interesse: sicurezza, statistiche e contatti con la tua azienda.</p>
  <p>Se pensi che i tuoi dati non siano trattati bene puoi fare reclamo al <a href="https://www.garanteprivacy.it/">Garante per la protezione dei dati personali</a> o all’autorità del Paese in cui vivi o lavori.</p>
  <h2>Altre informazioni</h2>
  <p>Non prendiamo decisioni automatizzate che ti riguardano. Se questa pagina cambia in modo importante, aggiorniamo la data in alto e, quando serve, ti richiediamo il consenso. Per cookie e memoria del browser c’è la <a href="<?= url('cookie-policy') ?>">cookie policy</a>.</p>
</div>
