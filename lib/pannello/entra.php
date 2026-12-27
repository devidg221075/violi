<h1>Entra</h1>
<?php if (!empty($errore)) { ?><p class="male" role="alert"><?= e($errore) ?></p><?php } ?>
<form method="post" action="<?= link_p('entra') ?>"><label>Email<input type="email" name="email" autocomplete="username" required></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="bt p">Entra</button></form>
<p><br><a href="<?= link_p('password') ?>">Prima volta o password dimenticata</a></p>
