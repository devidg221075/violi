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

if ($percorso === 'pannello' || strncmp($percorso, 'pannello/', 9) === 0) {
    require __DIR__ . '/lib/pannello.php';
    pannello(substr($percorso, 9));
    exit;
}
if ($percorso === 'visita') {   // conteggio delle visite: parte dopo che la pagina è già aperta e non la rallenta
    require __DIR__ . '/lib/pannello.php';
    conta_visita((string) file_get_contents('php://input', false, null, 0, 2000));
    http_response_code(204);
    exit;
}
if ($percorso === 'invia' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && invio_attivo()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode(['prova' => nuova_prova(), 'zeri' => DIFFICOLTA]));
}
if ($percorso === 'invia' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    [$stato, $testo] = ricevi((string) file_get_contents('php://input', false, null, 0, 3000001));
    http_response_code($stato);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode(['ok' => $stato === 200, 'campi' => $stato === 422, 'testo' => $testo], JSON_UNESCAPED_UNICODE));
}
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
