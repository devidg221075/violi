<?php
/* Store Violi Macchine: riceve l'indirizzo richiesto e mostra la pagina giusta. Le pagine sono in lib/viste/. */

require __DIR__ . '/lib/base.php';

$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$indirizzo = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (PHP_SAPI === 'cli-server') {
    // Prova sul computer con «php -S localhost:8000 index.php»
    $base = '';
    if (preg_match('#^/assets/#', $indirizzo) && is_file(__DIR__ . $indirizzo)) {
        return false;
    }
}
$percorso = trim(rawurldecode(substr($indirizzo, strlen($base))), '/');

$nuovo = vecchio_indirizzo($percorso);
if ($nuovo !== null) {
    header('Location: ' . $base . '/' . $nuovo, true, 301);
    exit;
}
if ($percorso !== '' && substr($indirizzo, -1) !== '/') {
    // Gli indirizzi finiscono sempre con «/»: così i collegamenti relativi funzionano
    $domanda = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $pulito = implode('/', array_map('rawurlencode', explode('/', $percorso)));
    header('Location: ' . $base . '/' . $pulito . '/' . ($domanda !== '' ? '?' . $domanda : ''), true, 301);
    exit;
}

$pagina = pagina($percorso);
http_response_code($pagina['stato']);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
echo $pagina['html'];
