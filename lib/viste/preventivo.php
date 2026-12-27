<div class="preventivo" data-preventivo>
  <div class="fascia"><div class="largo">
    <?= vista('briciole', ['passi' => [], 'ora' => 'Preventivo']) ?>
    <h1>Richiedi un preventivo</h1>
    <p>Controlla gli articoli e lasciaci i tuoi dati: ti rispondiamo con prezzi e tempi.</p>
  </div></div>
  <div class="largo corpo">
    <noscript><p>Per comporre il preventivo serve JavaScript. Puoi scriverci a <a href="mailto:sales@violimacchine.it">sales@violimacchine.it</a>.</p></noscript>
    <div class="vuoto" hidden><p><strong>Non hai ancora scelto nessun articolo.</strong><br><a href="<?= url('negozio') ?>">Guarda tutti i ricambi</a>.</p></div>
    <div class="due" hidden>
      <div><ul class="righe"></ul><p class="altri"><a class="freccia" href="<?= url('negozio') ?>">Aggiungi altri ricambi</a></p></div>
      <form class="richiesta">
        <h2>I tuoi dati</h2>
        <p class="campo"><label for="nome">Nome e cognome</label><input id="nome" autocomplete="name" required></p>
        <p class="campo"><label for="azienda">Azienda</label><input id="azienda" autocomplete="organization" required></p>
        <p class="campo"><label for="email">Email</label><input id="email" type="email" autocomplete="email" required></p>
        <p class="campo"><label for="telefono">Telefono</label><input id="telefono" type="tel" autocomplete="tel" required></p>
        <p class="campo largo-tutto"><label for="paese">Paese</label><input id="paese" autocomplete="country-name" value="Italia" required></p>
        <p class="campo largo-tutto"><label for="modello">Modello o matricola della macchina <small>facoltativo</small></label><input id="modello" aria-describedby="modello-n"><small id="modello-n">Lo trovi sulla targhetta. Ci serve per verificare che i pezzi siano quelli giusti.</small></p>
        <p class="campo largo-tutto"><label for="messaggio">Messaggio <small>facoltativo</small></label><textarea id="messaggio" rows="3"></textarea></p>
        <div class="manda"><button class="bottone" disabled>Invia la richiesta</button><p class="nota">Versione di prova: l’invio non è ancora attivo.</p></div>
      </form>
    </div>
  </div>
</div>
