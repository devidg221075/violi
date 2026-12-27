<?php
/* Store Violi Macchine: riceve l'indirizzo richiesto e mostra la pagina giusta. Le pagine sono in lib/viste/. */

if (PHP_VERSION_ID < 80300 || !extension_loaded('mbstring')) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Serve PHP 8.3 o superiore con mbstring. Qui è attivo PHP ' . PHP_VERSION . '.');
}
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

Contesto::$base = $base . '/';

$nuovo = vecchio_indirizzo($percorso);
if ($nuovo === null && $percorso !== '' && substr($indirizzo, -1) === '/') {
    $nuovo = implode('/', array_map('rawurlencode', explode('/', $percorso)));   // un solo indirizzo per pagina, senza «/» finale
}
if ($nuovo !== null) {
    $domanda = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . $base . '/' . $nuovo . ($domanda !== '' ? '?' . $domanda : ''), true, 301);
    exit;
}
if ($percorso === 'indice.js') {
    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    exit(indice());
}
if ($percorso === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    exit(mappa_del_sito());
}

$pagina = pagina($percorso);
http_response_code($pagina['stato']);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
echo $pagina['html'];
