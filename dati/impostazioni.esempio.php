<?php
/* Di norma lo scrive l'installazione guidata del pannello. A mano: copiare in impostazioni.php, solo sul server: non va su GitHub né nello zip. Senza, moduli e pannello restano spenti. */
return [
    'destinatario' => '',   // chi riceve preventivi e messaggi
    'copia' => '',          // un secondo indirizzo, facoltativo
    'mittente' => '',       // indirizzo che spedisce, dello stesso dominio del sito; se manca si usa il destinatario
    'chiave' => '',         // almeno 32 caratteri a caso, per il controllo antispam e il pannello
    'db' => ['server' => 'localhost', 'nome' => '', 'utente' => '', 'password' => ''],   // MySQL, per il pannello
];
