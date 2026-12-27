<div class="preventivo" data-preventivo>
  <div class="fascia"><div class="largo">
    <?= vista('briciole', ['passi' => [], 'ora' => 'Preventivo']) ?>
    <h1>Richiedi un preventivo</h1>
    <p>Controlla gli articoli e lasciaci i tuoi dati: ti rispondiamo con prezzi e tempi.</p>
  </div></div>
  <div class="largo corpo">
    <noscript><p>Per comporre il preventivo serve JavaScript. Puoi scriverci a <a href="mailto:sales@violimacchine.it">sales@violimacchine.it</a>.</p></noscript>
    <div class="vuoto" hidden><p><strong>Non hai ancora scelto nessun articolo.</strong><br><a href="<?= url('negozio') ?>">Guarda tutti i ricambi</a>.</p></div>
    <div class="inviata" tabindex="-1" hidden><h2>Richiesta inviata</h2><p>Il numero è <strong data-numero></strong>. Ti abbiamo mandato un riepilogo per email: se non lo vedi, guarda nella posta indesiderata.</p><p><a class="freccia" href="<?= url('negozio') ?>">Torna ai ricambi</a></p></div>
    <div class="due" hidden>
      <div><ul class="righe"></ul><p class="altri"><a class="freccia" href="<?= url('negozio') ?>">Aggiungi altri ricambi</a></p></div>
      <form class="richiesta" data-invia="preventivo"<?= invio_attivo() ? ' data-attivo' : '' ?>>
        <h2>I tuoi dati</h2>
        <p class="campo"><label for="nome">Nome e cognome</label><input id="nome" name="nome" autocomplete="name" required></p>
        <p class="campo"><label for="azienda">Azienda</label><input id="azienda" name="azienda" autocomplete="organization" required></p>
        <p class="campo"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required></p>
        <p class="campo"><label for="telefono">Telefono</label><input id="telefono" name="telefono" type="tel" autocomplete="tel" required></p>
        <p class="campo largo-tutto"><label for="paese">Paese</label><input id="paese" name="paese" autocomplete="country-name" value="Italia" required></p>
        <p class="campo largo-tutto"><label for="modello">Modello o matricola della macchina <small>facoltativo</small></label><input id="modello" name="modello" aria-describedby="modello-n"><small id="modello-n">Lo trovi sulla targhetta. Ci serve per verificare che i pezzi siano quelli giusti.</small></p>
        <p class="campo largo-tutto"><label for="messaggio">Messaggio <small>facoltativo</small></label><textarea id="messaggio" name="messaggio" rows="3"></textarea></p>
        <p class="largo-tutto spunta"><input id="privacy" name="privacy" type="checkbox" required><label for="privacy">Ho preso visione dell’<a href="https://www.iubenda.com/privacy-policy/86091182/legal">Informativa</a> ai sensi dell’Art. 13 del regolamento generale sulla protezione dei dati - GDPR Regolamento CE, Parlamento Europeo 27/04/2016 n° 679</label></p>
        <p class="sito" aria-hidden="true"><label for="sito">Non compilare</label><input id="sito" name="sito" tabindex="-1" autocomplete="off"></p>
        <p class="largo-tutto spunta umano"><input id="umano" type="checkbox" data-umano required><label for="umano">Sono una persona <span role="status"></span></label></p>
        <div class="manda"><p class="esito" role="alert" hidden></p><button class="bottone" disabled>Invia la richiesta</button><?php if (!invio_attivo()) { ?><p class="nota">Versione di prova: l’invio non è ancora attivo.</p><?php } ?></div>
      </form>
    </div>
  </div>
</div>
