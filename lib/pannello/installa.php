<ol class="passi" aria-label="Installazione"><li aria-current="step">Database</li><li>Il tuo accesso</li></ol>
<?php if ($manca) { ?><div class="male" role="alert"><strong>Prima di continuare, sul server:</strong><ul class="dub"><?php foreach ($manca as $m) { ?><li><?= e($m) ?></li><?php } ?></ul></div><?php } ?>
<p class="male" id="errore" role="alert"<?= empty($errore) ? ' hidden' : '' ?>><?= e($errore ?? '') ?></p>
<form method="post" action="<?= link_p() ?>" id="installa"><input type="hidden" name="k" value="<?= e($k) ?>">
<div data-passo><h1>Collega il database</h1><p>Copia questi dati dal pannello del tuo hosting. Al resto pensa l’assistente.</p>
<label>Nome del database<input name="db" value="<?= e($_POST['db'] ?? '') ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required></label>
<label>Utente<input name="utente" value="<?= e($_POST['utente'] ?? '') ?>" autocomplete="off" autocapitalize="none" spellcheck="false" required></label>
<label>Password del database<input type="password" name="db_password" autocomplete="off"></label>
<details<?= ($_POST['server'] ?? 'localhost') !== 'localhost' ? ' open' : '' ?>><summary>Il server non è localhost?</summary><label>Server<input name="server" value="<?= e($_POST['server'] ?? 'localhost') ?>" autocapitalize="none" spellcheck="false"></label></details>
<button type="button" class="bt p" id="avanti" hidden>Collega e continua</button></div>
<div data-passo><h1>Il tuo accesso</h1><p>Serve per entrare nel pannello. A questa email arrivano anche le richieste del sito.</p>
<label>Il tuo nome<input name="nome" value="<?= e($_POST['nome'] ?? '') ?>" autocomplete="name" maxlength="120" required></label>
<label>Email<input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required></label>
<label>Scegli una password, almeno 10 caratteri<input type="password" name="password" autocomplete="new-password" minlength="10" maxlength="72" required></label>
<button class="bt p" id="fine">Installa ed entra</button><button type="button" class="bt" id="indietro" hidden>Torna al database</button></div></form>
<script src="<?= risorsa('installa.js') ?>" defer></script>
