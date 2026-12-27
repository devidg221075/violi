<div class="mappa"><button type="button" class="pillola" data-mappa="https://www.google.com/maps?q=Violi+Macchine,+Via+XXV+Aprile+86,+Monte+San+Savino&amp;output=embed">Mostra la mappa</button><small>La mappa è di Google: se la apri, Google riceve il tuo indirizzo di rete e può usare cookie suoi. <a href="<?= url('cookie-policy') ?>">Cookie policy</a></small></div>
<div class="fondo"><div class="largo blocco contatti">
  <div>
    <h1>Inviaci la tua richiesta</h1>
    <p>Compila questo modulo per richiedere informazioni o preventivi. Sarai ricontattato prima possibile. Ti preghiamo di compilare tutti i campi obbligatori.</p>
    <form class="modulo" data-invia="contatto"<?= invio_attivo() ? ' data-attivo' : '' ?>>
      <p class="campo"><label for="c-nome">Nome *</label><input id="c-nome" name="nome" autocomplete="given-name" required></p>
      <p class="campo"><label for="c-cognome">Cognome *</label><input id="c-cognome" name="cognome" autocomplete="family-name" required></p>
      <p class="campo intero"><label for="c-azienda">Azienda *</label><input id="c-azienda" name="azienda" autocomplete="organization" required></p>
      <p class="campo"><label for="c-email">E-mail aziendale *</label><input id="c-email" name="email" type="email" autocomplete="email" required></p>
      <p class="campo"><label for="c-email2">Conferma e-mail aziendale *</label><input id="c-email2" name="email2" type="email" autocomplete="off" required></p>
      <p class="campo intero"><label for="c-tel">Recapito telefonico *</label><input id="c-tel" name="telefono" type="tel" autocomplete="tel" required></p>
      <p class="campo intero"><label for="c-testo">Descrivi la tua richiesta *</label><textarea id="c-testo" name="messaggio" rows="6" required></textarea></p>
      <p class="intero spunta"><input id="c-privacy" name="privacy" type="checkbox" required><label for="c-privacy">Ho preso visione dell’Informativa ai sensi dell’Art. 13 del regolamento generale sulla protezione dei dati - GDPR Regolamento CE, Parlamento Europeo 27/04/2016 n° 679</label></p>
      <p class="intero nota">Leggi la nostra <a href="<?= url('privacy-policy') ?>" target="_blank">policy sulla privacy</a>.</p>
      <p class="sito" aria-hidden="true"><label for="c-sito">Non compilare</label><input id="c-sito" name="sito" tabindex="-1" autocomplete="off"></p>
      <p class="intero spunta umano"><input id="c-umano" type="checkbox" data-umano required><label for="c-umano">Sono una persona <span role="status"></span></label></p>
      <p class="esito intero" role="alert" hidden></p>
      <p class="intero"><button class="pillola oro" disabled>Invia richiesta</button></p>
      <?php if (!invio_attivo()) { ?><p class="intero nota">Versione di prova: l’invio non è ancora attivo.</p><?php } ?>
    </form>
  </div>
  <div>
    <h2>Come contattarci</h2>
    <ul class="recapiti">
      <li><?= vista('icona', ['quale' => 'azienda']) ?><div><h3>Dettagli</h3>Violi Macchine S.r.l.<br>P.IVA IT02200090518</div></li>
      <li><?= vista('icona', ['quale' => 'luogo']) ?><div><h3>Indirizzo</h3>Violi Macchine S.r.l.<br>Via XXV Aprile, 86<br>Monte San Savino (AR) ITALY</div></li>
      <li><?= vista('icona', ['quale' => 'telefono']) ?><div><h3>Info e supporto</h3><a href="tel:+390575810487">+39 0575 810487</a></div></li>
      <li><?= vista('icona', ['quale' => 'posta']) ?><div><h3>La nostra e-mail</h3><a href="mailto:sales@violimacchine.it">sales@violimacchine.it</a></div></li>
      <li><?= vista('icona', ['quale' => 'posta']) ?><div><h3>Contatti area India e GCC</h3>JTE DMCC<br>Mr. Tarun Thadeshwar<br><a href="tel:+917506010750">+91 7506010750</a><br><a href="mailto:tarun@jtedmcc.com">tarun@jtedmcc.com</a></div></li>
    </ul>
  </div>
</div></div>
