<h1>Scegli la password</h1><p>Se <strong><?= e($email) ?></strong> ha un accesso, il codice è appena partito. Guarda anche nella posta indesiderata.</p>
<?php if (!empty($errore)) { ?><p class="male" role="alert"><?= e($errore) ?></p><?php } ?>
<form method="post" action="<?= link_p('nuova-password') ?>"><input type="hidden" name="email" value="<?= e($email) ?>"><label>Codice<input class="codice" name="codice" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label><label>Nuova password, almeno 10 caratteri<input type="password" name="password" autocomplete="new-password" minlength="10" required></label><button class="bt p">Salva ed entra</button></form>
<p><br><a href="<?= link_p('password') ?>">Chiedi un altro codice</a></p>
