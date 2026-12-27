<h1>Pannello spento</h1>
<?php if (!empty($db)) { ?><p>Il database non risponde. Controlla nome, utente e password del database nel file <strong>dati/impostazioni.php</strong> sul server.</p>
<?php } else { ?><p>Per accenderlo servono, nel file <strong>dati/impostazioni.php</strong> sul server, l’indirizzo del destinatario, la chiave e i dati del database.</p><?php } ?>
<p>Il sito continua a funzionare.</p>
