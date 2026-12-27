<section class="apertura"><div class="sfondo vivo"><img src="<?= risorsa('foto/testata.webp') ?>" alt="" width="1500" height="1000" fetchpriority="high"></div><div class="sfondo tre-d"><canvas data-logo="<?= risorsa('violi-logo-web.webp') ?>" aria-hidden="true"></canvas></div><div class="sfondo tre-d"><canvas aria-hidden="true"></canvas></div>
<div class="largo"><div class="cornice">
  <p>Ricambi originali Violi Macchine</p>
  <h1>Trova il ricambio giusto.</h1>
  <?= vista('cerca', ['id' => 'q', 'etichetta' => 'Nome del pezzo, misura o modello']) ?>
</div>
<div class="comandi" role="group" aria-label="Immagine in alto"><button type="button" aria-pressed="true">Foto</button><button type="button" aria-pressed="false">Macchina</button><button type="button" aria-pressed="false">Marchio</button><button type="button">Ferma</button></div>
</div></section>
<script src="<?= risorsa('apertura.js') ?>" defer></script>
<section class="largo sezione">
  <div class="intesta"><h2>Scegli la lavorazione</h2><a href="<?= url('negozio') ?>">Tutti i <?= quanti(count(articoli())) ?></a></div>
  <ul class="lavorazioni"><?php foreach (sottocategorie() as $c) { ?>
    <li><a href="<?= url(indirizzo_categoria($c)) ?>" aria-label="<?= e(tr($c['nome'])) ?>"><?= immagine($c['foto'], '', true) ?></a><div><h3><?= e(tr($c['nome'])) ?></h3><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></li><?php } ?></ul></div></li>
  <?php } ?></ul>
</section>
<?php if ($scelti = in_evidenza()) { ?><section class="largo sezione">
  <div class="intesta"><h2>Ricambi in evidenza</h2></div>
  <ul class="vetrina"><?php foreach ($scelti as $a) { ?>
    <li><a href="<?= url(indirizzo_articolo($a)) ?>"><span class="foto"><?= immagine($a['foto'][0] ?? null, '') ?></span><span class="che"><strong><?= e(tr($a['nome'])) ?></strong><small><?= e(in_breve($a)) ?></small></span></a></li>
  <?php } ?></ul>
</section><?php } ?>
<section class="largo sezione aiuto">
  <h2>Non sai come si chiama il pezzo?</h2>
  <p>Cercalo dalla macchina, oppure mandaci una foto e lo troviamo noi.</p>
  <div class="duo">
    <form data-vai action="<?= url('negozio') ?>"><h3>Parti dalla macchina</h3><p>Ti portiamo ai suoi ricambi.</p>
      <p class="campo"><label for="macchina">Macchina</label><select id="macchina"><?php foreach (sottocategorie() as $c) { if ($s = array_filter(sottocategorie($c['codice']), fn($x) => articoli_in($x['codice']))) { ?><optgroup label="<?= e(tr($c['nome'])) ?>"><?php foreach ($s as $x) { ?><option value="<?= url(indirizzo_categoria($x)) ?>"><?= e(tr($x['nome'])) ?></option><?php } ?></optgroup><?php } } ?></select></p>
      <button class="bottone">Mostra i ricambi</button><img src="<?= risorsa('foto/home/aiuto-trafila.webp') ?>" alt="" width="900" height="489" loading="lazy" decoding="async"></form>
    <form data-invia="foto"<?= invio_attivo() ? ' data-attivo' : '' ?>><h3>Mandaci una foto</h3><p>Ti rispondiamo per email con il nome del pezzo.</p>
      <label class="carica"><input type="file" accept="image/*" required data-foto><img alt="" hidden><strong>Scatta o scegli una foto</strong><span role="status">Meglio se si vede tutto il pezzo</span></label>
      <p class="campo"><label for="f-modello">Modello o matricola della macchina <small>facoltativo</small></label><input id="f-modello" name="modello"></p>
      <p class="campo"><label for="f-email">La tua email</label><input id="f-email" name="email" type="email" autocomplete="email" required></p>
      <p class="spunta"><input id="f-privacy" name="privacy" type="checkbox" required><label for="f-privacy">Ho preso visione dell’<a href="https://www.iubenda.com/privacy-policy/86091182/legal">Informativa</a> ai sensi dell’Art. 13 del GDPR, Regolamento UE 2016/679</label></p>
      <p class="sito" aria-hidden="true"><label for="f-sito">Non compilare</label><input id="f-sito" name="sito" tabindex="-1" autocomplete="off"></p>
      <p class="spunta umano"><input id="f-umano" type="checkbox" data-umano required><label for="f-umano">Sono una persona <span role="status"></span></label></p>
      <p class="esito" role="alert" hidden></p>
      <button class="bottone">Invia la foto</button>
      <?php if (!invio_attivo()) { ?><p class="nota">Versione di prova: l’invio non è ancora attivo.</p><?php } ?>
    </form>
  </div>
</section>
<?php if ($clienti = clienti()) { echo vista('mondo', ['clienti' => $clienti]); } ?>
