<h1>Scegli la password</h1><p>Scrivi la tua email: ti mandiamo un codice per sceglierla.</p>
<?php if (!empty($errore)) { ?><p class="male" role="alert"><?= e($errore) ?></p><?php } ?>
<form method="post" action="<?= link_p('password') ?>"><label>Email<input type="email" name="email" autocomplete="username" required></label><button class="bt p">Manda il codice</button></form>
<p><br><a href="<?= link_p('entra') ?>">Torna all’ingresso</a></p>
