<?php
/* Visite del sito, senza cookie. Si tengono solo i totali del giorno, anche per i passaggi da una pagina all'altra: per non contare due volte la stessa persona serve un'impronta
   che cambia ogni giorno e si cancella il giorno dopo. */

// L'indirizzo di rete senza l'ultima parte: come chiede il Garante, l'impronta può essere di più persone
function rete(string $ip): string
{
    $b = (string) @inet_pton($ip);
    return strlen($b) === 4 ? substr($b, 0, 3) : substr(str_starts_with($b, str_repeat("\0", 10) . "\xff\xff") ? substr($b, 12, 3) : $b, 0, 6);
}

function conta_visita(string $corpo): void
{
    date_default_timezone_set('Europe/Rome');
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !installato() || $ua === '' || preg_match('/bot|crawl|spider|slurp|headless|preview|monitor|curl|python/i', $ua)) { return; }
    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if (parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST) !== $host) { return; }
    $d = json_decode($corpo, true);
    $qui = fn($u) => is_string($u) && in_array($u = trim(rawurldecode(substr($u, strlen(Contesto::$base) - 1)), '/'), indirizzi(), true) ? $u : null;
    $p = is_array($d) ? $qui($d['p'] ?? null) : null;
    if ($p === null) { return; }
    $da = is_string($d['da'] ?? null) ? $d['da'] : '';
    try {
        $oggi = date('Y-m-d');
        $piu = fn(string $tipo, string $voce) => sql('INSERT INTO violi_conteggi (giorno, tipo, voce, quanti) VALUES (?, ?, ?, 1) ON DUPLICATE KEY UPDATE quanti=quanti+1', [$oggi, $tipo, mb_substr($voce, 0, 190)]);
        $chi = substr(firma("$oggi|" . bin2hex(rete($_SERVER['REMOTE_ADDR'] ?? '')) . "|$ua"), 0, 32);
        $nuovo = sql('INSERT INTO violi_visitatori (giorno, chi, viste) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE viste=viste+1', [$oggi, $chi])->rowCount() === 1;
        if (!$nuovo && (int) sql('SELECT viste FROM violi_visitatori WHERE giorno=? AND chi=?', [$oggi, $chi])->fetchColumn() > 300) { return; }   // non è una persona
        $piu('pagina', $p);
        $prima = strtolower((string) parse_url($da, PHP_URL_HOST)) === $host ? $qui((string) parse_url($da, PHP_URL_PATH)) : null;
        if ($prima !== null && $prima !== $p) { $piu('passo', "$prima>$p"); }
        if ($nuovo) {
            if (sql('DELETE FROM violi_visitatori WHERE giorno<?', [$oggi])->rowCount()) { togli_scadute(); }
            $piu('persone', '');
            $piu('con', preg_match('/ipad|tablet|android(?!.*mobile)/i', $ua) ? 'Tablet' : (preg_match('/mobi|iphone/i', $ua) ? 'Telefono' : 'Computer'));
            $da = strtolower((string) parse_url($da, PHP_URL_HOST));
            $piu('da', $da === '' || $da === $host || !preg_match('/^[a-z0-9.-]+$/', $da) ? 'Indirizzo diretto' : preg_replace('/^(www|m|l|lm)\./', '', $da));
        }
        $q = mb_strtolower(pulito($d['q'] ?? '', 60));
        if ($p === 'negozio' && $q !== '' && !preg_match('/@|\d{6}/', $q)) { $piu('cerca', $q); }   // niente email né numeri di telefono
    } catch (Throwable $e) { error_log('Statistiche Violi: ' . $e->getMessage()); }
}

function statistiche(int $giorni): array
{
    $giorni = in_array($giorni, [7, 30, 90, 365], true) ? $giorni : 30;
    $dal = date('Y-m-d', strtotime('-' . ($giorni - 1) . ' days'));
    $prima = date('Y-m-d', strtotime('-' . (2 * $giorni - 1) . ' days'));
    $somma = fn(string $tipo, string $a, string $b) => (int) sql('SELECT COALESCE(SUM(quanti), 0) FROM violi_conteggi WHERE tipo=? AND giorno>=? AND giorno<?', [$tipo, $a, $b])->fetchColumn();
    $domani = date('Y-m-d', strtotime('+1 day'));
    $rich = fn(string $a, string $b) => (int) sql('SELECT COUNT(*) FROM violi_richieste WHERE stato<>"spam" AND quando>=? AND quando<?', [strtotime($a), strtotime($b)])->fetchColumn();
    $primi = fn(string $tipo, int $n = 10) => array_map('intval', sql("SELECT voce, SUM(quanti) q FROM violi_conteggi WHERE tipo=? AND giorno>=? GROUP BY voce ORDER BY q DESC, voce LIMIT $n", [$tipo, $dal])->fetchAll(PDO::FETCH_KEY_PAIR));
    // Il grafico: un giorno per barra fino a un mese, poi settimane, poi mesi
    $per = sql('SELECT giorno, quanti FROM violi_conteggi WHERE tipo="persone" AND giorno>=?', [$dal])->fetchAll(PDO::FETCH_KEY_PAIR);
    $serie = [];
    for ($i = 0; $i < $giorni; $i++) {
        $t = strtotime("$dal +$i days");
        [$k, $n] = $giorni <= 30 ? [date('Y-m-d', $t), date('d/m', $t)] : ($giorni === 90 ? [intdiv($i, 7), date('d/m', $t)] : [date('Y-m', $t), ['gen', 'feb', 'mar', 'apr', 'mag', 'giu', 'lug', 'ago', 'set', 'ott', 'nov', 'dic'][date('n', $t) - 1] . date(' y', $t)]);
        $serie[$k] ??= ['n' => ($giorni === 90 ? 'dal ' : '') . $n, 'q' => 0];
        $serie[$k]['q'] += (int) ($per[date('Y-m-d', $t)] ?? 0);
    }
    $articoli = array_map(fn($x) => $x['dati'], voci('articolo'));
    $pagine = $primi('pagina', 500);
    $visti = [];
    foreach ($pagine as $p => $q) { if (str_starts_with((string) $p, 'prodotto/') && isset($articoli[$k = substr($p, 9)])) { $visti[$k] = $q; } }
    $chiesti = [];
    foreach (sql('SELECT dati FROM violi_richieste WHERE stato<>"spam" AND quando>=?', [strtotime($dal)]) as $r) { foreach (array_unique(array_column(json_decode($r['dati'], true)['righe'], 'articolo')) as $k) { if (isset($articoli[$k])) { $chiesti[$k] = ($chiesti[$k] ?? 0) + 1; } } }
    arsort($chiesti);
    // Suggeriti per la home: una richiesta pesa come cinque visite
    $punti = [];
    foreach ($visti + $chiesti as $k => $_) { if ($articoli[$k]['visibile'] && !in_array($k, valore('in_evidenza', []), true)) { $punti[$k] = ($visti[$k] ?? 0) + 5 * ($chiesti[$k] ?? 0); } }
    arsort($punti);
    return ['giorni' => $giorni, 'articoli' => $articoli, 'serie' => array_values($serie), 'visti' => array_slice($visti, 0, 10, true), 'chiesti' => array_slice($chiesti, 0, 10, true), 'suggeriti' => array_slice($punti, 0, 5, true),
        'numeri' => ['Visitatori' => [$somma('persone', $dal, $domani), $somma('persone', $prima, $dal)], 'Pagine viste' => [$somma('pagina', $dal, $domani), $somma('pagina', $prima, $dal)], 'Richieste' => [$rich($dal, $domani), $rich($prima, $dal)]],
        'cerca' => $primi('cerca'), 'passi' => $primi('passo'), 'da' => $primi('da', 8), 'con' => $primi('con')];
}
