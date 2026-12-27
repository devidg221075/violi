<?php
/* Riceve preventivi e messaggi dai moduli e li spedisce per email.
   Destinatario e mittente stanno in dati/impostazioni.php, solo sul server: senza quel file i moduli restano spenti. */

function impostazioni(): array
{
    static $i = null;
    $file = dirname(__DIR__) . '/dati/impostazioni.php';
    return $i ??= (is_file($file) ? (array) require $file : []) + ['destinatario' => '', 'copia' => '', 'mittente' => '', 'chiave' => ''];
}

function invio_attivo(): bool
{
    return Contesto::$base !== '' && filter_var(impostazioni()['destinatario'], FILTER_VALIDATE_EMAIL) !== false && strlen(impostazioni()['chiave']) >= 32;
}

// Una riga di testo pulita, oppure più righe per i messaggi
function pulito($v, int $max, bool $righe = false): string
{
    $v = is_scalar($v) ? mb_scrub((string) $v, 'UTF-8') : '';
    $v = $righe ? preg_replace('/[^\P{C}\n]/u', '', str_replace("\r\n", "\n", $v)) : preg_replace('/[\p{C}\s]+/u', ' ', $v);
    return mb_substr(trim((string) $v), 0, $max);
}

/* Controllo antispam senza servizi esterni né cookie: il sito dà un codice firmato, il browser fa un calcolo di una frazione di secondo
   quando si conferma «Sono una persona». Ogni codice vale una volta sola, non prima di 3 secondi e non dopo 2 ore. */
const DIFFICOLTA = 15;   // zeri iniziali richiesti: ogni unità in più raddoppia il calcolo

function nuova_prova(): string
{
    $t = time() . '.' . bin2hex(random_bytes(12));
    return $t . '.' . hash_hmac('sha256', $t, impostazioni()['chiave']);
}

function prova_valida(string $prova, string $risposta): bool
{
    $p = explode('.', $prova);
    if (count($p) !== 3 || !hash_equals(hash_hmac('sha256', "$p[0].$p[1]", impostazioni()['chiave']), $p[2]) || !preg_match('/^\d{1,12}$/', $risposta)) { return false; }
    $eta = time() - (int) $p[0];
    return $eta >= 3 && $eta <= 7200 && hexdec(substr(hash('sha256', "$prova.$risposta"), 0, 8)) >> (32 - DIFFICOLTA) === 0;
}

// Vero solo la prima volta
function prova_nuova(string $prova): bool
{
    $inizio = sys_get_temp_dir() . '/violi-prova-';
    foreach (random_int(1, 20) === 1 ? (glob($inizio . '*') ?: []) : [] as $x) { if (@filemtime($x) < time() - 7300) { @unlink($x); } }
    return ($f = @fopen($inizio . hash('sha256', $prova), 'x')) !== false && fclose($f);
}

// Al massimo $max richieste in $secondi: dallo stesso indirizzo di rete, oppure in tutto
function troppe_richieste(string $chi, int $max, int $secondi): bool
{
    $file = sys_get_temp_dir() . '/violi-' . hash_hmac('sha256', __DIR__ . $chi, impostazioni()['chiave']);
    $f = @fopen($file, 'c+');
    if (!$f || !flock($f, LOCK_EX)) { return false; }
    $ore = array_filter(array_map('intval', explode(',', (string) stream_get_contents($f))), fn($t) => $t > time() - $secondi);
    $troppe = count($ore) >= $max;
    if (!$troppe) { $ore[] = time(); }
    ftruncate($f, 0); rewind($f); fwrite($f, implode(',', $ore)); fclose($f);
    return $troppe;
}

// Le righe del preventivo, rilette dal catalogo: nome, unità e opzioni non si prendono da ciò che arriva
function righe_preventivo($arrivate): array
{
    $righe = [];
    foreach (array_slice(is_array($arrivate) ? $arrivate : [], 0, 100) as $r) {
        $a = is_array($r) && is_string($r['articolo'] ?? null) ? articolo($r['articolo']) : null;
        $q = is_array($r) && is_numeric($r['quantita'] ?? null) ? round((float) $r['quantita'], 2) : 0;
        if (!$a || $q <= 0 || $q > 1000000) { return []; }
        $nomi = array_map(fn($o) => tr($o['nome']), $a['opzioni']);
        $scelte = [];
        foreach (is_array($r['scelte'] ?? null) ? $r['scelte'] : [] as $s) {
            if (is_array($s) && in_array($s[0] ?? null, $nomi, true) && ($v = pulito($s[1] ?? '', 200)) !== '') { $scelte[] = [$s[0], $v]; }
        }
        $righe[] = ['nome' => tr($a['nome']), 'indirizzo' => assoluto(indirizzo_articolo($a)), 'scelte' => $scelte, 'nota' => pulito($r['nota'] ?? '', 500), 'quantita' => rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ','), 'unita' => $a['unita']];
    }
    return $righe;
}

function spedisci(string $a, string $oggetto, string $html, string $rispondi = '', string $copia = ''): bool
{
    $mittente = filter_var(impostazioni()['mittente'], FILTER_VALIDATE_EMAIL) ?: impostazioni()['destinatario'];
    $testo = html_entity_decode(strip_tags(preg_replace(['#<style.*?</style>#s', '#</(p|tr|h1|h2)>|<br>#', '#</t[dh]>#'], ['', "\n", ' '], $html)), ENT_QUOTES, 'UTF-8');
    $limite = 'violi-' . bin2hex(random_bytes(12));
    $capo = ['From' => mb_encode_mimeheader('Violi Macchine Ricambi', 'UTF-8') . " <$mittente>", 'MIME-Version' => '1.0', 'Content-Type' => "multipart/alternative; boundary=\"$limite\""];
    if ($rispondi !== '') { $capo['Reply-To'] = $rispondi; }
    if (filter_var($copia, FILTER_VALIDATE_EMAIL)) { $capo['Cc'] = $copia; }
    $corpo = '';
    foreach (['plain' => trim(preg_replace("/[ \t]*\n\s*\n+/", "\n\n", $testo)), 'html' => $html] as $tipo => $t) {
        $corpo .= "--$limite\r\nContent-Type: text/$tipo; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($t));
    }
    return @mail($a, mb_encode_mimeheader($oggetto, 'UTF-8', 'B', "\r\n"), $corpo . "--$limite--\r\n", $capo);
}

function email_html(string $titolo, string $intro, array $dati, array $righe, bool $note = true): string
{
    $h = '<div style="font:16px/1.5 Arial,sans-serif;color:#26302b;max-width:640px"><h1 style="background:#045327;color:#fff;font-size:22px;font-weight:normal;margin:0;padding:18px 22px">' . e($titolo) . '</h1><p style="padding:0 22px">' . e($intro) . '</p>';
    if ($righe) {
        $h .= '<table style="border-collapse:collapse;width:100%">';
        foreach ($righe as $r) {
            $h .= '<tr><td style="border-top:1px solid #d5dcd8;padding:12px 22px;vertical-align:top"><a href="' . e($r['indirizzo']) . '" style="color:#045327;font-weight:bold">' . e($r['nome']) . '</a>';
            foreach ($r['scelte'] as [$k, $v]) { $h .= '<br>' . e("$k: $v"); }
            if ($note && $r['nota'] !== '') { $h .= '<br><em>Nota: ' . e($r['nota']) . '</em>'; }
            $h .= '</td><td style="border-top:1px solid #d5dcd8;padding:12px 22px;vertical-align:top;text-align:right;white-space:nowrap"><strong>' . e($r['quantita']) . '</strong> ' . e($r['unita']) . '</td></tr>';
        }
        $h .= '</table>';
    }
    if ($dati) {
        $h .= '<table style="border-collapse:collapse;width:100%;background:#eaf0ed;margin-top:18px">';
        foreach ($dati as $k => $v) { if ($v !== '') { $h .= '<tr><td style="padding:7px 22px;width:170px;vertical-align:top">' . e($k) . '</td><td style="padding:7px 22px"><strong>' . nl2br(e($v), false) . '</strong></td></tr>'; } }
        $h .= '</table>';
    }
    return $h . '</div>';
}

// Risponde [stato HTTP, messaggio per chi ha compilato]
function ricevi(string $corpo): array
{
    $errore = 'Invio non riuscito. La tua richiesta è ancora qui: riprova tra poco o scrivi a sales@violimacchine.it.';
    if (!invio_attivo()) { return [503, $errore]; }
    $origine = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0 || $origine !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) { return [403, $errore]; }
    $d = strlen($corpo) < 200000 ? json_decode($corpo, true) : null;
    if (!is_array($d)) { return [400, $errore]; }
    if (pulito($d['sito'] ?? '', 10) !== '') { return [200, 'ok']; }   // campo nascosto: lo compilano solo i programmi
    $p = fn(string $k, int $max = 120) => pulito($d[$k] ?? '', $max);
    $email = $p('email', 200);
    $preventivo = ($d['tipo'] ?? '') === 'preventivo';
    $righe = $preventivo ? righe_preventivo($d['righe'] ?? null) : [];
    $nome = $preventivo ? $p('nome') : trim($p('nome') . ' ' . $p('cognome'));
    $testo = pulito($d['messaggio'] ?? '', 5000, true);
    if ($nome === '' || $p('azienda') === '' || $p('telefono', 40) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || ($d['privacy'] ?? false) !== true || ($preventivo ? !$righe : $testo === '')) {
        return [422, 'Controlla i campi: manca qualcosa oppure l’email non è giusta.'];
    }
    if (preg_match_all('#https?://|www\.#i', $testo . implode(' ', array_column($righe, 'nota'))) > 2) { return [422, 'Ci sono troppi collegamenti nel testo: toglili e riprova.']; }
    if (!prova_valida($p('prova', 200), $p('risposta', 12)) || !prova_nuova($p('prova', 200))) { return [409, 'Il controllo antispam è scaduto. Spunta di nuovo «Sono una persona» e invia.']; }
    if (troppe_richieste($_SERVER['REMOTE_ADDR'] ?? '', 5, 600) || troppe_richieste('tutti', 60, 3600)) { return [429, 'Hai già inviato diverse richieste. Riprova tra dieci minuti o chiamaci.']; }
    $i = impostazioni();
    $numero = date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $dati = ['Nome' => $nome, 'Azienda' => $p('azienda'), 'Email' => $email, 'Telefono' => $p('telefono', 40), 'Paese' => $p('paese'), 'Macchina' => $p('modello', 200), 'Messaggio' => $testo];
    $quanti = count($righe) === 1 ? '1 articolo' : count($righe) . ' articoli';
    $titolo = $preventivo ? "Richiesta di preventivo $numero" : "Messaggio dal sito $numero";
    if (!spedisci($i['destinatario'], $preventivo ? "Preventivo $numero: {$dati['Azienda']}, $quanti" : "Messaggio $numero: {$dati['Azienda']}", email_html($titolo, 'Arrivata dallo store ricambi. Rispondendo a questa email scrivi direttamente al cliente.', $dati, $righe), $email, (string) $i['copia'])) {
        error_log("Store Violi: email non accettata dal server per la richiesta $numero");
        return [502, $errore];
    }
    if ($preventivo) {
        // La ricevuta va a un indirizzo scritto da chi compila: niente testi liberi, così nessuno può usarla per spedire altro
        foreach ($righe as &$r) { $r['scelte'] = array_values(array_filter($r['scelte'], fn($s) => !preg_match('#https?:|www\.|\pL\.\pL{2,}|@#iu', $s[1]))); }
        unset($r);
        spedisci($email, "Violi Macchine: abbiamo ricevuto la tua richiesta $numero", email_html("Richiesta $numero ricevuta", 'Grazie. Ti rispondiamo con prezzi e tempi. Ecco gli articoli che ci hai chiesto.', [], $righe, false), $i['destinatario']);
    }
    return [200, $numero];
}
