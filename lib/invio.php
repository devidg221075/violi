<?php
/* Riceve preventivi e messaggi dai moduli e li spedisce per email.
   Destinatario e mittente stanno in dati/impostazioni.php, solo sul server: senza quel file i moduli restano spenti. */

function impostazioni(bool $rileggi = false): array
{
    static $i = null;
    $file = dirname(__DIR__) . '/dati/impostazioni.php';
    if ($rileggi) { $i = null; if (function_exists('opcache_invalidate')) { @opcache_invalidate($file, true); } }
    return $i ??= (is_file($file) ? (array) require $file : []) + ['destinatario' => '', 'copia' => '', 'mittente' => '', 'chiave' => '', 'db' => []];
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
    foreach (random_int(1, 20) === 1 ? (glob(sys_get_temp_dir() . '/violi-*') ?: []) : [] as $x) { if (preg_match('#/violi-(prova-)?[0-9a-f]{64}$#', $x) && @filemtime($x) < time() - 7300) { @unlink($x); } }   // anche le impronte del conteggio delle richieste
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
function righe_preventivo($arrivate, array &$foto = []): array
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
        if (!isset($foto[$a['codice']]) && count($foto) < 30 && ($f = foto_email($a)) !== '') { $foto[$a['codice']] = $f; }
        $righe[] = ['articolo' => $a['codice'], 'nome' => tr($a['nome']), 'indirizzo' => assoluto(indirizzo_articolo($a)), 'scelte' => $scelte, 'nota' => pulito($r['nota'] ?? '', 500), 'quantita' => rtrim(rtrim(number_format($q, 2, ',', ''), '0'), ','), 'unita' => $a['unita'], 'foto' => isset($foto[$a['codice']]) ? $a['codice'] . '@violi' : ''];
    }
    return $righe;
}

function spedisci(string $a, string $oggetto, string $html, string $rispondi = '', string $copia = '', array $foto = [], array $allegati = []): bool
{
    $mittente = filter_var(impostazioni()['mittente'], FILTER_VALIDATE_EMAIL) ?: impostazioni()['destinatario'];
    $testo = html_entity_decode(strip_tags(preg_replace(['#<(style|title).*?</\1>|<!--.*?-->|<a [^>]*border-radius.*?</a>#s', '#</(p|tr|h1|h2|div)>|<br>#', '#</t[dh]>#'], ['', "\n", ' '], $html)), ENT_QUOTES, 'UTF-8');
    $limite = 'violi-' . bin2hex(random_bytes(12));
    $capo = ['From' => mb_encode_mimeheader('Violi Macchine Ricambi', 'UTF-8') . " <$mittente>", 'MIME-Version' => '1.0', 'Content-Type' => "multipart/alternative; boundary=\"$limite\""];
    if ($rispondi !== '') { $capo['Reply-To'] = $rispondi; }
    if (filter_var($copia, FILTER_VALIDATE_EMAIL)) { $capo['Cc'] = $copia; }
    $parte = fn(string $tipo, string $t, string $altro = '') => "Content-Type: $tipo\r\nContent-Transfer-Encoding: base64\r\n$altro\r\n" . chunk_split(base64_encode($t));
    // Le immagini viaggiano dentro l'email: si vedono anche dove quelle da internet sono bloccate
    $insieme = "--r$limite\r\n" . $parte('text/html; charset=UTF-8', $html);
    foreach (['testata' => (string) @file_get_contents(dirname(__DIR__) . '/assets/email/testata.jpg')] + $foto as $k => $f) { $insieme .= "--r$limite\r\n" . $parte('image/jpeg', $f, "Content-ID: <$k@violi>\r\nContent-Disposition: inline; filename=\"$k.jpg\"\r\n"); }
    $corpo = "--$limite\r\n" . $parte('text/plain; charset=UTF-8', trim(preg_replace(["/[ \t]*\n[ \t]*/", "/\n{3,}/"], ["\n", "\n\n"], $testo))) . "--$limite\r\nContent-Type: multipart/related; type=\"text/html\"; boundary=\"r$limite\"\r\n\r\n$insieme--r$limite--\r\n";
    $corpo .= "--$limite--\r\n";
    if ($allegati) {   // ogni allegato: [nome, tipo, contenuto]
        $corpo = "--a$limite\r\nContent-Type: {$capo['Content-Type']}\r\n\r\n$corpo";
        foreach ($allegati as [$n, $tipo, $f]) { $corpo .= "--a$limite\r\n" . $parte($tipo, $f, 'Content-Disposition: attachment; filename="' . preg_replace('/[^\w. -]/u', '_', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $n) ?: 'allegato') . "\"; filename*=UTF-8''" . rawurlencode($n) . "\r\n"); }
        $corpo .= "--a$limite--\r\n";
        $capo['Content-Type'] = "multipart/mixed; boundary=\"a$limite\"";
    }
    return @mail($a, mb_encode_mimeheader($oggetto, 'UTF-8', 'B', "\r\n"), $corpo, $capo);
}

// Nella ricevuta i testi di chi compila restano leggibili ma non diventano collegamenti: l'indirizzo lo scrive lui, e nessuno deve usarla per spedire altro
function senza_collegamenti(string $t): string
{
    return preg_replace(['#\b[a-z][a-z0-9+.-]*://|\bwww\.#iu', '/(?<=[\pL\pN_-])[.。．｡](?=[\pL\pN-]*\pL)/u', '/\s*[@＠]\s*/u'], ['', '. ', ' (at) '], $t);
}

// Foto del pezzo mandata dal cliente: viene ridisegnata, così restano solo i colori e non arrivano file camuffati né la posizione del telefono
function foto_ricevuta($v): string
{
    $f = is_string($v) && strncmp($v, 'data:image/jpeg;base64,', 23) === 0 ? (string) base64_decode(substr($v, 23), true) : '';
    $m = $f !== '' ? @getimagesizefromstring($f) : false;
    if (!$m || $m[2] !== IMAGETYPE_JPEG || $m[0] < 40 || $m[1] < 40 || max($m[0], $m[1]) > 2000 || !function_exists('imagecreatefromstring') || !($o = @imagecreatefromstring($f))) { return ''; }
    ob_start();
    imagejpeg($o, null, 85);
    return (string) ob_get_clean();
}

// Foto dell'articolo in JPG: Outlook non apre il WebP. Senza la libreria grafica l'email parte senza foto
function foto_email(array $a): string
{
    $file = dirname(__DIR__) . '/assets/foto/' . ($a['foto'][0]['file'] ?? '-');
    if (!function_exists('imagecreatefromwebp') || !is_file($file) || !($o = @imagecreatefromwebp($file))) { return ''; }
    [$l, $h] = [imagesx($o), imagesy($o)];
    $r = 128 / max($l, $h);
    $n = imagecreatetruecolor(128, 128);
    imagefill($n, 0, 0, imagecolorallocate($n, 255, 255, 255));
    imagecopyresampled($n, $o, (int) ((128 - $l * $r) / 2), (int) ((128 - $h * $r) / 2), 0, 0, (int) round($l * $r), (int) round($h * $r), $l, $h);
    ob_start();
    imagejpeg($n, null, 84);
    return (string) ob_get_clean();
}

function email_html(string $titolo, string $corpo, string $piede): string
{
    $caratteri = '';
    foreach ([300, 400, 600] as $peso) { $caratteri .= "@font-face{font-family:Titillium;font-weight:$peso;src:url(" . e(assoluto("assets/caratteri/titillium-$peso.woff2")) . ') format("woff2")}'; }
    return '<!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><title>' . e($titolo) . '</title><style>' . $caratteri . '@media(max-width:480px){.c{padding:26px 20px!important}h1{font-size:27px!important}}</style></head>'
        . '<body style="margin:0;background:#e6ece9"><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 10px"><!--[if mso]><table role="presentation" width="600"><tr><td><![endif]--><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:22px;overflow:hidden;font-family:Titillium,\'Titillium Web\',Arial,Helvetica,sans-serif">'
        . '<tr><td style="background:#045327"><img src="cid:testata@violi" alt="Violi Macchine" width="600" style="display:block;width:100%;height:auto;color:#fff;font-size:26px"></td></tr><tr><td class="c" style="padding:34px 40px"><h1 style="margin:0 0 10px;font-size:32px;line-height:1.2;font-weight:300;color:#045327;overflow-wrap:anywhere">' . e($titolo) . '</h1>' . $corpo
        . '</td></tr><tr><td class="c" style="padding:24px 40px;background-color:#045327;background-image:linear-gradient(100deg,#045327,#007f72);font-size:15px;line-height:1.6;color:#d6e5dc">' . $piede . '</td></tr></table><!--[if mso]></td></tr></table><![endif]--></td></tr></table></body></html>';
}

function email_titolo(string $t): string { return '<h2 style="margin:30px 0 12px;font-size:21px;font-weight:600;color:#045327">' . e($t) . '</h2>'; }

function email_testo(string $html): string { return '<p style="margin:0 0 14px;font-size:17px;line-height:1.55;color:#3c4440;overflow-wrap:anywhere">' . $html . '</p>'; }

function email_articoli(array $righe): string
{
    $h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
    $b = 'border-bottom:1px solid #dfe4e2;vertical-align:middle';
    foreach ($righe as $r) {
        $h .= '<tr><td width="76" style="padding:14px 0;' . $b . '">' . ($r['foto'] !== '' ? '<img src="cid:' . e($r['foto']) . '" width="64" height="64" alt="" style="display:block;border:1px solid #dfe4e2;border-radius:10px">' : '') . '</td><td style="padding:14px 10px;' . $b . ';overflow-wrap:anywhere"><div><a href="' . e($r['indirizzo']) . '" style="font-size:17px;font-weight:600;color:#1d2420;text-decoration:none">' . e($r['nome']) . '</a></div>';
        foreach ($r['scelte'] as [$k, $v]) { $h .= '<div style="font-size:15px;color:#59625d">' . e("$k: $v") . '</div>'; }
        if ($r['nota'] !== '') { $h .= '<div style="margin-top:4px;font-size:15px;color:#59625d">Nota: ' . e($r['nota']) . '</div>'; }
        $h .= '</td><td align="right" style="padding:14px 0;' . $b . ';font-size:17px;font-weight:600;color:#045327;white-space:nowrap">' . e($r['quantita'] . "\u{a0}" . ($r['quantita'] === '1' && $r['unita'] === 'pezzi' ? 'pezzo' : $r['unita'])) . '</td></tr>';
    }
    return $h . '</table>';
}

function email_dati(array $d): string
{
    $h = '<div style="padding:18px 20px;background-color:#eef5f1;background-image:linear-gradient(120deg,#e6f3ec,#fbf6e8);border-radius:16px;font-size:16px;line-height:1.6;color:#3c4440;overflow-wrap:anywhere"><strong style="font-size:19px;font-weight:600;color:#1d2420">' . e($d['nome']) . '</strong>';
    foreach (array_filter([implode(', ', array_filter([$d['azienda'], $d['paese']])), $d['email'] === $d['nome'] ? '' : $d['email'], $d['telefono']]) as $v) { $h .= '<br>' . e($v); }
    return $h . ($d['macchina'] !== '' ? '<br>Macchina: <strong style="font-weight:600;color:#1d2420">' . e($d['macchina']) . '</strong>' : '') . '</div>';
}

function email_passi(array $passi): string
{
    $colori = ['#045327;background-image:linear-gradient(135deg,#0b7a4b,#045327);color:#fff', '#007a68;background-image:linear-gradient(135deg,#0fa08f,#00695e);color:#fff', '#c29536;background-image:linear-gradient(135deg,#ecc56b,#c29536);color:#1d2420'];
    $h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
    foreach ($passi as $i => [$t, $x]) { $h .= '<tr><td width="54" style="padding:8px 0;vertical-align:top"><div style="width:38px;height:38px;line-height:38px;border-radius:50%;background-color:' . $colori[$i % 3] . ';text-align:center;font-size:17px;font-weight:600">' . ($i + 1) . '</div></td><td style="padding:8px 0;font-size:16px;line-height:1.45;color:#59625d"><strong style="font-weight:600;color:#1d2420">' . e($t) . '</strong><br>' . e($x) . '</td></tr>'; }
    return $h . '</table>';
}

function email_pulsante(string $testo, string $indirizzo, bool $pieno = false): string
{
    return '<a href="' . e($indirizzo) . '" style="display:inline-block;margin:0 8px 10px 0;padding:13px 24px;border-radius:30px;font-size:16px;font-weight:600;text-decoration:none;border:1px solid #045327;' . ($pieno ? 'background-color:#045327;background-image:linear-gradient(100deg,#045327,#007f72);color:#fff' : 'background-color:#fff;color:#045327') . '">' . e($testo) . '</a>';
}

// Risponde [stato HTTP, messaggio per chi ha compilato]
function ricevi(string $corpo): array
{
    $errore = 'Invio non riuscito. La tua richiesta è ancora qui: riprova tra poco o scrivi a sales@violimacchine.it.';
    if (!invio_attivo()) { return [503, $errore]; }
    $origine = parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST);
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0 || $origine !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) { return [403, $errore]; }
    $d = strlen($corpo) < 3000000 ? json_decode($corpo, true) : null;
    if (!is_array($d)) { return [400, $errore]; }
    if (pulito($d['sito'] ?? '', 10) !== '') { return [200, 'ok']; }   // campo nascosto: lo compilano solo i programmi
    $p = fn(string $k, int $max = 120) => pulito($d[$k] ?? '', $max);
    $email = $p('email', 200);
    $preventivo = ($d['tipo'] ?? '') === 'preventivo';
    $pezzo = ($d['tipo'] ?? '') === 'foto';   // «Non sai come si chiama il pezzo?»: bastano foto ed email
    $foto = $pezzo ? array_filter(['pezzo' => foto_ricevuta($d['foto'] ?? '')]) : [];
    if ($pezzo && !$foto) { return [422, 'La foto manca oppure non si apre. Scegline un’altra.']; }
    $righe = $preventivo ? righe_preventivo($d['righe'] ?? null, $foto) : [];
    $nome = $preventivo ? $p('nome') : trim($p('nome') . ' ' . $p('cognome'));
    $testo = pulito($d['messaggio'] ?? '', 5000, true);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || ($d['privacy'] ?? false) !== true || (!$pezzo && ($nome === '' || $p('azienda') === '' || $p('telefono', 40) === '' || ($preventivo ? !$righe : $testo === '')))) {
        return [422, 'Controlla i campi: manca qualcosa oppure l’email non è giusta.'];
    }
    if (preg_match_all('#https?://|www\.#i', $testo . implode(' ', array_column($righe, 'nota'))) > 2) { return [422, 'Ci sono troppi collegamenti nel testo: toglili e riprova.']; }
    if (!prova_valida($p('prova', 200), $p('risposta', 12)) || !prova_nuova($p('prova', 200))) { return [409, 'Il controllo antispam è scaduto. Spunta di nuovo «Sono una persona» e invia.']; }
    if (troppe_richieste($_SERVER['REMOTE_ADDR'] ?? '', 5, 600) || troppe_richieste('tutti', 60, 3600)) { return [429, 'Hai già inviato diverse richieste. Riprova tra dieci minuti o chiamaci.']; }
    $i = impostazioni();
    $numero = date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
    $dati = ['nome' => $pezzo ? $email : $nome, 'azienda' => $p('azienda'), 'paese' => $p('paese'), 'email' => $email, 'telefono' => $p('telefono', 40), 'macchina' => $p('modello', 200)];
    $quanti = count($righe) === 1 ? '1 articolo' : count($righe) . ' articoli';
    $oggetto = $preventivo ? "Preventivo $numero: {$dati['azienda']}, $quanti" : ($pezzo ? "Foto $numero: che pezzo è?" : "Messaggio $numero: {$dati['azienda']}");
    $quando = new DateTime('now', new DateTimeZone('Europe/Rome'));
    // Prima si salva nel pannello: se poi l'email non parte, la richiesta non va persa
    $salvata = false;
    try {
        require_once __DIR__ . '/pannello.php';
        if ($salvata = installato()) { salva_richiesta($numero, $preventivo ? 'preventivo' : ($pezzo ? 'foto' : 'messaggio'), $dati, $testo, $righe, $foto['pezzo'] ?? ''); togli_scadute(); }
    } catch (Throwable $e) { $salvata = false; error_log("Store Violi: richiesta $numero non salvata nel pannello: " . $e->getMessage()); }
    $corpo = email_testo("Numero $numero, " . $quando->format('d/m/Y') . ' alle ' . $quando->format('H:i') . '.') . email_dati($dati) . '<div style="height:20px"></div>'
        . ($salvata ? email_pulsante('Rispondi dal pannello', assoluto("pannello/richiesta/$numero"), true) : '') . email_pulsante($salvata ? 'Rispondi via email' : 'Rispondi', 'mailto:' . rawurlencode($email) . '?subject=' . rawurlencode($preventivo ? "Violi Macchine: preventivo $numero" : ($pezzo ? "Violi Macchine: il tuo pezzo, $numero" : "Violi Macchine: messaggio $numero")), !$salvata) . ($dati['telefono'] !== '' ? email_pulsante('Chiama', 'tel:' . preg_replace('/[^\d+]/', '', $dati['telefono'])) : '')
        . ($pezzo ? email_titolo('Il pezzo da riconoscere') . '<img src="cid:pezzo@violi" alt="Foto mandata dal cliente" width="520" style="display:block;width:100%;height:auto;border-radius:16px">' : '')
        . ($righe ? email_titolo(count($righe) === 1 ? '1 articolo richiesto' : "$quanti richiesti") . email_articoli($righe) : '') . ($testo !== '' ? email_titolo('Messaggio') . email_testo(nl2br(e($testo), false)) : '');
    if (!spedisci($i['destinatario'], $oggetto, email_html($pezzo ? 'Che pezzo è?' : ($preventivo ? 'Richiesta da ' : 'Messaggio da ') . $dati['azienda'], $corpo, 'Avviso interno: non va al cliente.'), $email, (string) $i['copia'], $foto)) {
        error_log("Store Violi: email non accettata dal server per la richiesta $numero");
        if (!$salvata) { return [502, $errore]; }
        sql('UPDATE violi_richieste SET avvisato=0 WHERE numero=?', [$numero]);
    }
    if ($preventivo) {
        foreach ($righe as &$r) { $r['nota'] = senza_collegamenti($r['nota']); foreach ($r['scelte'] as &$s) { $s[1] = senza_collegamenti($s[1]); } unset($s); }
        unset($r);
        $dati = ['email' => $email] + array_map('senza_collegamenti', $dati);
        $testo = senza_collegamenti($testo);
        $corpo = email_testo("Il tuo numero è <strong style=\"font-weight:600;color:#1d2420\">$numero</strong>. Tienilo a portata di mano se ci chiami.") . email_titolo('Che cosa ci hai chiesto') . email_articoli($righe) . email_titolo('I tuoi dati') . email_dati($dati)
            . ($testo !== '' ? email_titolo('Il tuo messaggio') . email_testo(nl2br(e($testo), false)) : '')
            . email_titolo('Che cosa succede adesso') . email_passi([['Controlliamo i pezzi', 'Misure e macchina, per mandarti quelli giusti.'], ['Ti mandiamo il preventivo', 'Se manca un dato, ti chiamiamo.'], ['Confermi', 'Basta rispondere alla nostra email.']]);
        spedisci($email, "Violi Macchine: abbiamo ricevuto la tua richiesta $numero", email_html("Grazie {$dati['nome']}, la richiesta è arrivata.", $corpo, '<strong style="color:#fff;font-weight:600">Violi Macchine S.r.l.</strong><br>Via XXV Aprile 86, Monte San Savino (Arezzo)<br>Telefono +39 0575 810487'), $i['destinatario'], '', $foto);
    }
    return [200, $numero];
}
