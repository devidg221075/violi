<?php
/* Richieste arrivate dal sito e risposte ai clienti. I file stanno in dati/richieste/, che da fuori non si legge. */

const ALLEGATI = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

function cartella_richieste(): string
{
    $d = dirname(__DIR__) . '/dati/richieste/';
    @mkdir($d, 0755, true);
    return $d;
}

function salva_richiesta(string $numero, string $tipo, array $dati, string $testo, array $righe, string $foto): void
{
    if ($foto !== '' && @file_put_contents(cartella_richieste() . "$numero-pezzo.jpg", $foto) === false) { throw new RuntimeException('cartella dati/richieste non scrivibile'); }
    sql('INSERT INTO violi_richieste (numero, tipo, nome, azienda, email, dati, nota, quando) VALUES (?, ?, ?, ?, ?, ?, "", ?)', [$numero, $tipo, $dati['nome'], $dati['azienda'], $dati['email'], j($dati + ['messaggio' => $testo, 'righe' => $righe]), time()]);
}

function richiesta(string $numero): array
{
    $r = sql('SELECT * FROM violi_richieste WHERE numero=?', [$numero])->fetch() ?: throw new Avviso('Questa richiesta non c’è più.');
    return ['dati' => json_decode($r['dati'], true)] + $r;
}

function richieste(string $stato = '', int $max = 300): array
{
    return array_map(fn($r) => ['dati' => json_decode($r['dati'], true)] + $r, sql('SELECT * FROM violi_richieste' . ($stato !== '' ? ' WHERE stato=?' : ' WHERE stato<>"spam"') . ' ORDER BY quando DESC, numero LIMIT ' . $max, $stato !== '' ? [$stato] : [])->fetchAll());
}

function quante_richieste(): array { return array_map('intval', sql('SELECT stato, COUNT(*) FROM violi_richieste GROUP BY stato')->fetchAll(PDO::FETCH_KEY_PAIR)) + array_fill_keys(array_keys(STATI), 0); }

function giorno(int $t): string
{
    $g = date('Y-m-d', $t);
    return ($g === date('Y-m-d') ? 'oggi' : ($g === date('Y-m-d', time() - 86400) ? 'ieri' : date(date('Y', $t) === date('Y') ? 'd/m' : 'd/m/Y', $t))) . ' alle ' . date('H:i', $t);
}

// Il nome per il saluto: chi manda solo la foto non lo lascia
function saluto(array $r): string { return $r['tipo'] === 'foto' ? '' : (explode(' ', $r['nome'])[0]); }

function risposte_pronte(array $r): array
{
    $n = saluto($r);
    $di = fn(string $con, string $senza) => $n !== '' ? "$n, $con" : $senza;
    $b = 'Buongiorno' . ($n !== '' ? " $n" : '') . ",\n";
    $m = $r['dati']['macchina'] !== '' ? " per la tua {$r['dati']['macchina']}" : '';
    return [
        ['Preventivo in allegato', $di('ecco il tuo preventivo.', 'Ecco il tuo preventivo.'), $b . "abbiamo controllato i pezzi$m. In allegato trovi il preventivo."],
        ['Mi serve un dato in più', $di('ci serve un dato.', 'Ci serve un dato.'), $b . 'per mandarti il pezzo giusto ci serve la matricola della macchina: la trovi sulla targhetta.'],
        ['Pezzo non disponibile', $di('un pezzo non è disponibile.', 'Il pezzo non è disponibile.'), $b . 'al momento uno dei pezzi non è disponibile. Ti chiamiamo per proporti un’alternativa.'],
        ['Risposta libera', $di('ti rispondiamo.', 'La nostra risposta.'), $b],
    ];
}

function rispondi_cliente(array $d, array $io): void
{
    $r = richiesta(pulito($d['numero'] ?? '', 20));
    $testo = pulito($d['testo'] ?? '', 8000, true);
    $titolo = risposte_pronte($r)[(int) ($d['pronta'] ?? 3)][1] ?? risposte_pronte($r)[3][1];
    if (mb_strlen($testo) < 5) { throw new Avviso('Scrivi il messaggio per il cliente.'); }
    if (sql('SELECT 1 FROM violi_risposte WHERE numero=? AND testo=? AND quando>?', [$r['numero'], $testo, time() - 60])->fetch()) { return; }   // doppio clic
    $f = $_FILES['file'] ?? null;
    $nome = $file = '';
    $allegati = [];
    if ($f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE) {
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 10485760) { throw new Avviso('L’allegato è troppo pesante: massimo 10 MB, e il server ne accetta ' . ini_get('upload_max_filesize') . '. L’email non è partita.'); }
        $nome = pulito($f['name'], 150);
        $e = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        $c = (string) file_get_contents($f['tmp_name']);
        $inizio = ['pdf' => '%PDF-', 'jpg' => "\xFF\xD8\xFF", 'jpeg' => "\xFF\xD8\xFF", 'png' => "\x89PNG", 'docx' => 'PK', 'xlsx' => 'PK', 'doc' => "\xD0\xCF\x11\xE0", 'xls' => "\xD0\xCF\x11\xE0"][$e] ?? null;
        if ($inizio === null || !str_starts_with($c, $inizio)) { throw new Avviso('Si possono allegare PDF, foto, Word ed Excel. L’email non è partita.'); }
        $file = $r['numero'] . '-' . bin2hex(random_bytes(6)) . ".$e";
        if (@file_put_contents(cartella_richieste() . $file, $c) === false) { throw new Avviso('Il server non lascia scrivere nella cartella «dati/richieste». L’email non è partita.'); }
        $allegati[] = [$nome, ALLEGATI[$e], $c];
    }
    $foto = [];
    $righe = [];
    foreach ($r['dati']['righe'] as $x) {
        $k = $x['articolo'];
        if (!isset($foto[$k]) && count($foto) < 30 && ($a = articolo($k)) && ($p = foto_email($a)) !== '') { $foto[$k] = $p; }
        $righe[] = ['foto' => isset($foto[$k]) ? "$k@violi" : ''] + $x;
    }
    $corpo = email_testo(nl2br(e($testo), false)) . ($nome !== '' ? '<div style="margin:18px 0;padding:14px 18px;border-radius:14px;background:#eef5f1;font-size:16px;color:#1d2420"><strong style="color:#045327">In allegato</strong><br>' . e($nome) . '</div>' : '')
        . ($righe ? email_titolo('Che cosa ci hai chiesto') . email_articoli($righe) . '<div style="height:16px"></div>' : '') . email_testo('Per confermare o chiedere altro, rispondi a questa email.');
    $piede = '<strong style="color:#fff;font-weight:600">Violi Macchine S.r.l.</strong><br>Via XXV Aprile 86, Monte San Savino (Arezzo)<br>Telefono +39 0575 810487<br>Richiesta ' . e($r['numero']);
    if (!spedisci($r['email'], "Violi Macchine: la tua richiesta {$r['numero']}", email_html($titolo, $corpo, $piede), impostazioni()['destinatario'], '', $foto, $allegati)) {
        if ($file !== '') { @unlink(cartella_richieste() . $file); }
        throw new Avviso('L’email non è partita: il server non l’ha accettata. Riprova tra poco oppure scrivi al cliente dalla tua posta.');
    }
    sql('INSERT INTO violi_risposte (numero, titolo, testo, allegato, file, chi, quando) VALUES (?, ?, ?, ?, ?, ?, ?)', [$r['numero'], $titolo, $testo, $nome, $file, $io['nome'], time()]);
    sql('UPDATE violi_richieste SET stato="risposta" WHERE numero=? AND stato="nuova"', [$r['numero']]);
}

// Il momento prima del quale un dato è scaduto
function scade(string $cosa): int { return strtotime('-' . tempi(valore('tempi', []))[$cosa] . (TEMPI[$cosa][3] === 'mesi' ? ' months' : ' days')); }

// Cancella ciò che ha superato la durata scritta nell'informativa. Parte alla prima visita del giorno, quando arriva una richiesta e quando si apre la bacheca
function togli_scadute(): void
{
    $via = sql('SELECT numero FROM violi_richieste WHERE quando<?', [scade('richieste')])->fetchAll(PDO::FETCH_COLUMN);
    foreach (sql('SELECT numero, dati, quando FROM violi_richieste WHERE stato="spam"') as $r) { if ((json_decode($r['dati'], true)['spam'] ?? $r['quando']) < scade('spam')) { $via[] = $r['numero']; } }
    foreach (array_unique($via) as $n) { cancella_richiesta($n); }
    sql('DELETE FROM violi_conteggi WHERE tipo="passo" AND giorno<?', [date('Y-m-d', scade('percorsi'))]);
    sql('DELETE FROM violi_conteggi WHERE giorno<?', [date('Y-m-d', scade('totali'))]);
    sql('DELETE FROM violi_storia WHERE quando<?', [scade('cronologia')]);
}

// Che cosa c'è adesso per ogni tipo di dato: [quanti, dal giorno]
function conservati(): array
{
    $c = fn(string $q, bool $giorno = false) => [(int) ($r = sql($q)->fetch(PDO::FETCH_NUM))[0], $r[1] ? date('d/m/Y', $giorno ? strtotime($r[1]) : (int) $r[1]) : ''];
    return ['richieste' => $c('SELECT COUNT(*), MIN(quando) FROM violi_richieste WHERE stato<>"spam"'), 'spam' => $c('SELECT COUNT(*), MIN(quando) FROM violi_richieste WHERE stato="spam"'),
        'percorsi' => $c('SELECT COALESCE(SUM(quanti), 0), MIN(giorno) FROM violi_conteggi WHERE tipo="passo"', true), 'totali' => $c('SELECT COUNT(DISTINCT giorno), MIN(giorno) FROM violi_conteggi WHERE tipo<>"passo"', true),
        'cronologia' => $c('SELECT COUNT(*), MIN(quando) FROM violi_storia')];
}

function cancella_richiesta(string $numero): void
{
    foreach (glob(cartella_richieste() . $numero . '-*') ?: [] as $f) { @unlink($f); }
    foreach (['risposte', 'richieste'] as $t) { sql("DELETE FROM violi_$t WHERE numero=?", [$numero]); }
}

function consegna(string $file, string $nome, string $tipo): never
{
    $f = cartella_richieste() . basename($file);
    if (!is_file($f)) { throw new Avviso('Il file non c’è più sul server.'); }
    header('Content-Type: ' . ($tipo ?: 'application/octet-stream'));
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: ' . ($tipo ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^\w. -]/', '_', $nome) . "\"; filename*=UTF-8''" . rawurlencode($nome));
    header('Content-Length: ' . filesize($f));
    readfile($f);
    exit;
}

// Il globo in home: Paese e numero di clienti, con le coordinate prese da lib/paesi.php
function salva_clienti(array $d): void
{
    $paesi = require __DIR__ . '/paesi.php';
    $r = [];
    foreach (is_array($d['paese'] ?? null) ? $d['paese'] : [] as $i => $p) {
        $q = (int) ($d['quanti'][$i] ?? 0);
        if (is_string($p) && isset($paesi[$p]) && $q > 0) { $r[$p] = ['paese' => ['it' => $p], 'lat' => $paesi[$p][0], 'lon' => $paesi[$p][1], 'clienti' => min($q, 100000)]; }
    }
    $f = dirname(__DIR__) . '/dati/clienti.json';
    if (!$r) { @unlink($f); return; }
    if (@file_put_contents("$f.nuovo", j(array_values($r)), LOCK_EX) === false || !@rename("$f.nuovo", $f)) { throw new Avviso('Il server non lascia scrivere nella cartella «dati».'); }
}
