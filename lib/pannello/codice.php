<h1>Scrivi il codice</h1><p>È un dispositivo nuovo: ti abbiamo mandato un’email con 6 cifre. Vale 10 minuti.</p>
<?php if (!empty($errore)) { ?><p class="male" role="alert"><?= e($errore) ?></p><?php } ?>
<form method="post" action="<?= link_p('codice') ?>"><label>Codice<input class="codice" name="codice" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label><button class="bt p">Entra</button></form>
<p><br><a href="<?= link_p('entra') ?>">Torna indietro e chiedi un altro codice</a></p>
