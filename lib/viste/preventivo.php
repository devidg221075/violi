<div class="largo blocco" data-preventivo data-ricambi="<?= url('ricambi') ?>">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Preventivo']) ?>
  <h1>Il tuo preventivo</h1>
  <noscript><p>Per comporre il preventivo serve JavaScript. Puoi scriverci a <a href="mailto:sales@violimacchine.it">sales@violimacchine.it</a>.</p></noscript>
  <div class="vuoto" hidden><p><strong>Non hai ancora scelto nessun articolo.</strong><br><a href="<?= url('ricambi') ?>">Guarda tutti i ricambi</a>.</p></div>
  <div class="due" hidden>
    <ul class="righe"></ul>
    <form class="richiesta">
      <h2>I tuoi dati</h2>
      <p class="campo"><label for="nome">Nome e cognome</label><input id="nome" autocomplete="name" required></p>
      <p class="campo"><label for="azienda">Azienda</label><input id="azienda" autocomplete="organization" required></p>
      <p class="campo"><label for="email">Email</label><input id="email" type="email" autocomplete="email" required></p>
      <p class="campo"><label for="telefono">Telefono</label><input id="telefono" type="tel" autocomplete="tel" required></p>
      <p class="campo"><label for="paese">Paese</label><input id="paese" autocomplete="country-name" value="Italia" required></p>
      <p class="campo"><label for="modello">Modello o matricola della macchina (facoltativo)</label><input id="modello" aria-describedby="modello-n"><small id="modello-n">Lo trovi sulla targhetta. Ci serve per verificare che i pezzi siano quelli giusti.</small></p>
      <p class="campo"><label for="messaggio">Messaggio (facoltativo)</label><textarea id="messaggio" rows="3"></textarea></p>
      <button class="bottone" disabled>Invia la richiesta</button>
      <p class="nota">Versione di prova: l’invio non è ancora attivo.</p>
    </form>
  </div>
</div>
