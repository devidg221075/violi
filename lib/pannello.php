<?php
/* Il pannello di controllo: ingresso, catalogo, accessi. Le pagine sono in lib/pannello/.
   Il database tiene catalogo, storia e accessi; il sito legge solo la copia pronta scritta da pubblica(). */

const DURATA_ACCESSO = 43200;        // 12 ore
const DURATA_DISPOSITIVO = 7776000;  // 90 giorni senza codice via email
const STATI = ['nuova' => 'Da rispondere', 'risposta' => 'Risposta mandata', 'confermata' => 'Confermata', 'chiusa' => 'Chiusa', 'spam' => 'Spam'];
const TIPI_RICHIESTA = ['preventivo' => 'Preventivo', 'messaggio' => 'Messaggio', 'foto' => 'Foto del pezzo'];
const ESITI = ['Da chiedere al cliente', 'Ha cambiato nome', 'Non si usa più', 'Da aggiungere allo store'];
const MODELLI = ['misure' => ['A misure', 'Si sceglie da un elenco'], 'su-misura' => ['Su misura', 'Il cliente scrive o seleziona la misura'], 'modelli' => ['A modelli', 'Articoli gemelli, separati'], 'unico' => ['Pezzo unico', 'Nessuna scelta']];
const CAMPI = ['nome' => 'Nome', 'descrizione' => 'Descrizione', 'categorie' => 'Categorie', 'dati' => 'Dati tecnici', 'condizioni' => 'Condizioni', 'unita' => 'Unità', 'opzioni' => 'Misure e scelte', 'gruppo' => 'Articoli gemelli', 'foto' => 'Foto', 'visibile' => 'Pubblicato', 'da_verificare' => 'Da verificare', 'allegati' => 'Documenti', 'modello_scheda' => 'Modello di scheda'];

final class Avviso extends RuntimeException {}   // errore da mostrare a chi usa il pannello

require __DIR__ . '/richieste.php';
require __DIR__ . '/statistiche.php';

/* ---------- Database ---------- */

function collega(array $i): PDO
{
    [$server, $porta] = explode(':', ($i['server'] ?? '') ?: 'localhost') + [1 => ''];
    return new PDO("mysql:host=$server;" . ($porta !== '' ? 'port=' . (int) $porta . ';' : '') . "dbname={$i['nome']};charset=utf8mb4", $i['utente'] ?? '', $i['password'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_TIMEOUT => 6]);
}

function db(): PDO
{
    static $db = null;
    if ($db) { return $db; }
    $db = collega(impostazioni()['db']);
    try { $db->query('SELECT 1 FROM violi_visitatori LIMIT 1'); $pronto = true; } catch (PDOException) { $pronto = false; }
    foreach ($pronto ? [] : [
        'utenti (id INT AUTO_INCREMENT PRIMARY KEY, nome VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL DEFAULT "")',
        'sessioni (chiave CHAR(64) PRIMARY KEY, tipo VARCHAR(12) NOT NULL, utente INT NOT NULL, scade INT UNSIGNED NOT NULL, KEY (utente))',
        'codici (utente INT PRIMARY KEY, codice CHAR(64) NOT NULL, scade INT UNSIGNED NOT NULL, prove TINYINT NOT NULL DEFAULT 0)',
        'voci (tipo VARCHAR(10) NOT NULL, codice VARCHAR(190) NOT NULL, posizione INT NOT NULL, dati LONGTEXT NOT NULL, origine LONGTEXT NULL, versione INT NOT NULL DEFAULT 1, PRIMARY KEY (tipo, codice))',
        'valori (chiave VARCHAR(40) PRIMARY KEY, valore LONGTEXT NOT NULL)',
        'storia (id INT AUTO_INCREMENT PRIMARY KEY, codice VARCHAR(190) NOT NULL, dati LONGTEXT NOT NULL, chi VARCHAR(120) NOT NULL, quando INT UNSIGNED NOT NULL, KEY (codice))',
        'richieste (numero VARCHAR(20) PRIMARY KEY, tipo VARCHAR(12) NOT NULL, stato VARCHAR(12) NOT NULL DEFAULT "nuova", nome VARCHAR(200) NOT NULL, azienda VARCHAR(200) NOT NULL, email VARCHAR(200) NOT NULL, dati LONGTEXT NOT NULL, nota TEXT NOT NULL, avvisato TINYINT NOT NULL DEFAULT 1, quando INT UNSIGNED NOT NULL, KEY (stato, quando), KEY (quando))',
        'risposte (id INT AUTO_INCREMENT PRIMARY KEY, numero VARCHAR(20) NOT NULL, titolo VARCHAR(200) NOT NULL, testo TEXT NOT NULL, allegato VARCHAR(200) NOT NULL DEFAULT "", file VARCHAR(80) NOT NULL DEFAULT "", chi VARCHAR(120) NOT NULL, quando INT UNSIGNED NOT NULL, KEY (numero))',
        'conteggi (giorno DATE NOT NULL, tipo VARCHAR(10) NOT NULL, voce VARCHAR(190) NOT NULL, quanti INT UNSIGNED NOT NULL, PRIMARY KEY (giorno, tipo, voce), KEY (tipo, giorno))',
        'visitatori (giorno DATE NOT NULL, chi CHAR(32) NOT NULL, viste INT UNSIGNED NOT NULL, PRIMARY KEY (giorno, chi))',
    ] as $t) { $db->exec("CREATE TABLE IF NOT EXISTS violi_$t ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_bin"); }
    if (!$db->query('SELECT 1 FROM violi_voci LIMIT 1')->fetch()) { allinea([]); }
    return $db;
}

function sql(string $q, array $v = []): PDOStatement
{
    $s = db()->prepare($q);
    $s->execute($v);
    return $s;
}

function insieme(callable $f)
{
    $db = db();
    if ($db->inTransaction()) { return $f(); }
    $db->beginTransaction();
    try { $r = $f(); $db->commit(); return $r; } catch (Throwable $e) { $db->rollBack(); throw $e; }
}

function j($v): string { return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR); }

function valore(string $k, $se = null) { $v = sql('SELECT valore FROM violi_valori WHERE chiave=?', [$k])->fetchColumn(); return $v === false ? $se : json_decode($v, true); }

function scrivi_valore(string $k, $v): void { sql('REPLACE INTO violi_valori (chiave, valore) VALUES (?, ?)', [$k, j($v)]); }

/* ---------- Catalogo ---------- */

function voci(string $tipo): array
{
    $r = [];
    foreach (sql('SELECT codice, dati, origine, versione FROM violi_voci WHERE tipo=? ORDER BY posizione, codice', [$tipo]) as $x) {
        $r[$x['codice']] = ['dati' => json_decode($x['dati'], true), 'origine' => $x['origine'] === null ? null : json_decode($x['origine'], true), 'versione' => (int) $x['versione']];
    }
    return $r;
}

// Scrive la copia che legge il sito. Prima un file provvisorio, poi lo scambio: chi visita non trova mai un file a metà
function pubblica(): void
{
    $file = dirname(__DIR__) . '/dati/pubblicato.json';
    $c = ['formato' => 2, 'categorie' => array_values(array_column(voci('categoria'), 'dati')), 'articoli' => array_values(array_column(voci('articolo'), 'dati')), 'in_evidenza' => valore('in_evidenza', []), 'ordine' => valore('ordine', []), 'tempi' => tempi(valore('tempi', []))];
    if (@file_put_contents("$file.nuovo", j($c), LOCK_EX) === false || !@rename("$file.nuovo", $file)) { throw new Avviso('Il server non lascia scrivere nella cartella «dati»: il sito non si è aggiornato. Vanno cambiati i permessi della cartella.'); }
}

function salva_articolo(string $codice, array $dati, string $chi, ?int $versione = null): int
{
    return insieme(function () use ($codice, $dati, $chi, $versione) {
        $x = sql('SELECT dati, versione FROM violi_voci WHERE tipo="articolo" AND codice=? FOR UPDATE', [$codice])->fetch();
        if (!$x) { throw new Avviso('Questo articolo non c’è più.'); }
        if ($versione !== null && $versione !== (int) $x['versione']) { throw new Avviso('Nel frattempo qualcun altro ha modificato questo articolo. Ricarica la pagina per vedere la sua versione.'); }
        if (json_decode($x['dati'], true) === $dati) { return (int) $x['versione']; }
        sql('INSERT INTO violi_storia (codice, dati, chi, quando) VALUES (?, ?, ?, ?)', [$codice, $x['dati'], $chi, time()]);
        sql('UPDATE violi_voci SET dati=?, versione=versione+1 WHERE tipo="articolo" AND codice=?', [j($dati), $codice]);
        pubblica();
        return (int) $x['versione'] + 1;
    });
}

// Riporta ciò che arriva dal modulo alla forma del catalogo: campi sconosciuti via, file solo se esistono, testi puliti
function articolo_pulito(array $n, array $prima): array
{
    $testo = function ($v, $era, int $max = 300, bool $righe = false) { $it = pulito(is_array($v) ? ($v['it'] ?? '') : $v, $max, $righe); return ['it' => $it] + array_filter(array_intersect_key(is_array($era) ? $era : [], LINGUE), 'is_string'); };
    $lista = fn($v) => is_array($v) ? array_slice(array_values(array_filter($v, 'is_array')), 0, 200) : [];
    $a = $prima;
    $a['nome'] = $testo($n['nome'] ?? '', $prima['nome'] ?? [], 200);
    if ($a['nome']['it'] === '') { throw new Avviso('Il nome non può restare vuoto.'); }
    $a['descrizione'] = $testo($n['descrizione'] ?? '', $prima['descrizione'] ?? [], 5000, true);
    $a['categorie'] = array_values(array_unique(array_filter(is_array($n['categorie'] ?? null) ? $n['categorie'] : [], fn($k) => is_string($k) && isset(voci_categoria()[$k]))));
    if (!$a['categorie']) { throw new Avviso('Scegli almeno una categoria, altrimenti l’articolo non si trova.'); }
    $a['dati'] = [];
    foreach ($lista($n['dati'] ?? null) as $d) { $x = ['nome' => $testo($d['nome'] ?? '', $d['nome'] ?? []), 'valore' => $testo($d['valore'] ?? '', $d['valore'] ?? [])]; if ($x['nome']['it'] !== '' && $x['valore']['it'] !== '') { $a['dati'][] = $x; } }
    $a['condizioni'] = [];
    foreach ($lista($n['condizioni'] ?? null) as $c) { if (($x = $testo($c, $c, 500))['it'] !== '') { $a['condizioni'][] = $x; } }
    $a['unita'] = pulito($n['unita'] ?? '', 20) ?: 'pezzi';
    $a['opzioni'] = [];
    $usati = [];
    foreach ($lista($n['opzioni'] ?? null) as $o) {
        $nome = $testo($o['nome'] ?? '', $o['nome'] ?? []);
        $tipo = in_array($o['tipo'] ?? '', ['scelta', 'elenco', 'numero', 'testo'], true) ? $o['tipo'] : 'scelta';
        $voci = [];
        foreach ($lista($o['voci'] ?? null) as $v) { if (($x = $testo($v, $v, 200))['it'] !== '') { $voci[] = $x; } }
        $elenco = in_array($tipo, ['scelta', 'elenco'], true);
        if ($nome['it'] === '') { throw new Avviso('Una delle misure non ha il nome.'); }
        if ($elenco && !$voci) { throw new Avviso("Aggiungi almeno una voce a «{$nome['it']}»."); }
        $k = $b = indirizzo_da(pulito($o['codice'] ?? '', 60) ?: $nome['it']);
        for ($i = 2; isset($usati[$k]); $i++) { $k = "$b-$i"; }
        $usati[$k] = 1;
        $altra = is_array($o['altra'] ?? null) ? $testo($o['altra'], $o['altra']) : null;
        $a['opzioni'][] = ['codice' => $k, 'nome' => $nome, 'tipo' => $tipo, 'voci' => $elenco ? $voci : [], 'multipla' => $tipo === 'scelta' && ($o['multipla'] ?? false) === true, 'separa' => $tipo === 'scelta' && ($o['separa'] ?? false) === true, 'obbligatoria' => ($o['obbligatoria'] ?? true) === true, 'altra' => $tipo === 'scelta' && $altra && $altra['it'] !== '' ? $altra : null, 'nota' => is_array($o['nota'] ?? null) ? $testo($o['nota'], $o['nota']) : null, 'unita' => pulito($o['unita'] ?? '', 20) ?: null];
    }
    $g = is_array($n['gruppo'] ?? null) ? $n['gruppo'] : null;
    $a['gruppo'] = $g && ($gc = indirizzo_da(pulito($g['codice'] ?? '', 80))) !== '' && pulito($g['voce']['it'] ?? '', 80) !== '' ? ['codice' => $gc, 'etichetta' => $testo($g['etichetta'] ?? 'Versione', $g['etichetta'] ?? []), 'voce' => $testo($g['voce'], $g['voce'])] : null;
    $a['foto'] = [];
    foreach ($lista($n['foto'] ?? null) as $f) {
        $p = (string) ($f['file'] ?? '');
        $m = preg_match('#^[\w-]+(/[\w.-]+)+$#', $p) && !str_contains($p, '..') ? @getimagesize(dirname(__DIR__) . '/assets/foto/' . $p) : false;
        if (!$m) { throw new Avviso('Una foto non si trova più sul server: toglila e aggiungila di nuovo.'); }
        $a['foto'][] = ['file' => $p, 'l' => $m[0], 'a' => $m[1]];
    }
    unset($a['allegati']);
    foreach ($lista($n['allegati'] ?? null) as $x) {
        $f = basename((string) ($x['file'] ?? ''));
        if (!preg_match('/^[\w-]+\.pdf$/', $f) || !is_file(dirname(__DIR__) . "/assets/allegati/$f")) { throw new Avviso('Un documento non si trova più sul server: toglilo e aggiungilo di nuovo.'); }
        $nome = $testo($x['nome'] ?? '', $x['nome'] ?? []);
        if ($nome['it'] === '') { throw new Avviso('Dai un nome a ogni documento.'); }
        $a['allegati'][] = ['nome' => $nome, 'file' => $f];
    }
    $a['visibile'] = ($n['visibile'] ?? false) === true;
    $a['da_verificare'] = array_values(array_filter(array_map(fn($v) => pulito($v, 1000), is_array($n['da_verificare'] ?? null) ? $n['da_verificare'] : []), 'strlen'));
    unset($a['modello_scheda']);
    if (isset(MODELLI[$n['modello_scheda'] ?? '']) && $n['modello_scheda'] !== modello_scheda($a)) { $a['modello_scheda'] = $n['modello_scheda']; }
    $m = modello_scheda($a);
    if ($m === 'modelli' && !$a['gruppo']) { throw new Avviso('Per la scheda «A modelli» indica di quale gruppo fa parte e la sua voce.'); }
    if (in_array($m, ['misure', 'su-misura'], true) && !$a['opzioni']) { throw new Avviso('Questo modello di scheda ha bisogno di almeno una misura.'); }
    return $a;
}

function voci_categoria(): array { static $c = null; return $c ??= array_map(fn($x) => $x['dati'], voci('categoria')); }

function indirizzo_da(string $t): string
{
    $t = strtr(mb_strtolower($t), ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', '²' => '2', 'ø' => 'o']);
    return trim(substr(preg_replace('/[^a-z0-9_]+/', '-', $t), 0, 120), '-');
}

// Semplice (pezzo unico) o con varianti: misure da scegliere, misura scritta dal cliente, versione di un articolo che c'è già
function nuovo_articolo(array $p, string $chi): string
{
    $modello = ($p['tipo'] ?? '') === 'semplice' ? 'unico' : ($p['modello'] ?? '');
    if (!isset(MODELLI[$modello])) { throw new Avviso('Scegli il tipo di articolo.'); }
    $scelta = pulito($p['scelta'] ?? '', 100) ?: 'Misura';
    $foto = array_map(fn($f) => ['file' => is_string($f) ? $f : ''], is_array($p['foto'] ?? null) ? $p['foto'] : []);
    $n = ['nome' => pulito($p['nome'] ?? '', 200), 'descrizione' => $p['descrizione'] ?? '', 'categorie' => [$p['categoria'] ?? ''], 'unita' => $p['unita_vendita'] ?? 'pezzi', 'foto' => $foto, 'visibile' => ($p['pubblica'] ?? '') === '1'];
    if ($modello === 'misure') { $n['opzioni'] = [['nome' => $scelta, 'tipo' => 'scelta', 'multipla' => ($p['multipla'] ?? '') === '1', 'separa' => ($p['multipla'] ?? '') === '1', 'voci' => array_map(fn($v) => ['it' => $v], array_values(array_unique(explode("\n", pulito($p['misure'] ?? '', 5000, true)))))]]; }
    if ($modello === 'su-misura') { $n['opzioni'] = [['nome' => $scelta, 'tipo' => 'numero', 'unita' => pulito($p['unita'] ?? '', 20)]]; }
    $codice = $b = indirizzo_da($n['nome']);
    if ($codice === '') { throw new Avviso('Il nome deve contenere lettere o numeri.'); }
    return insieme(function () use ($p, $n, $modello, $codice, $b, $chi) {
        $tutti = voci('articolo');
        for ($i = 2; isset($tutti[$codice]); $i++) { $codice = "$b-$i"; }
        if ($modello === 'modelli') {
            $g = $tutti[$p['gemello'] ?? '']['dati'] ?? throw new Avviso('Scegli l’articolo di cui è una versione.');
            if (pulito($p['voce'] ?? '', 80) === '') { throw new Avviso('Scrivi che cosa cambia in questa versione.'); }
            if (!$g['gruppo']) {
                if (($v = pulito($p['voce_altro'] ?? '', 80)) === '') { throw new Avviso("Scrivi anche come si distingue «{$g['nome']['it']}»."); }
                $g['gruppo'] = ['codice' => $g['codice'], 'etichetta' => ['it' => 'Versione'], 'voce' => ['it' => $v]];
                salva_articolo($g['codice'], $g, $chi);
            }
            $n['gruppo'] = ['voce' => ['it' => pulito($p['voce'], 80)]] + $g['gruppo'];
        }
        $a = articolo_pulito($n, ['id' => null, 'codice' => $codice, 'nome' => []]);
        sql('INSERT INTO violi_voci (tipo, codice, posizione, dati) SELECT "articolo", ?, COALESCE(MAX(posizione), 0) + 1, ? FROM violi_voci WHERE tipo="articolo"', [$codice, j($a)]);
        pubblica();
        return $codice;
    });
}

// Tutti gli articoli di una categoria, anche i sospesi, come li ordina il sito
function della_categoria(string $c): array
{
    $l = array_filter(array_map(fn($x) => $x['dati'], voci('articolo')), fn($a) => in_array($c, $a['categorie'], true));
    return in_ordine($l, valore('ordine', [])[$c] ?? []);
}

// Sposta un articolo subito prima o dopo un altro: dentro una categoria o, senza categoria, tra quelli in evidenza
function sposta(string $codice, string $vicino, bool $dopo, string $categoria): void
{
    insieme(function () use ($codice, $vicino, $dopo, $categoria) {
        sql('SELECT chiave FROM violi_valori WHERE chiave IN ("in_evidenza", "ordine") FOR UPDATE')->fetchAll();   // due persone insieme: una alla volta
        $l = $categoria === '' ? valore('in_evidenza', []) : array_keys(della_categoria($categoria));
        if ($codice === $vicino || !in_array($codice, $l, true) || !in_array($vicino, $l, true)) { throw new Avviso('L’ordine è cambiato: ricarica la pagina.'); }
        $l = array_values(array_diff($l, [$codice]));
        array_splice($l, array_search($vicino, $l, true) + ($dopo ? 1 : 0), 0, [$codice]);
        if ($categoria === '') { scrivi_valore('in_evidenza', $l); } else { scrivi_valore('ordine', [$categoria => $l] + valore('ordine', [])); }
        pubblica();
    });
}

/* ---------- Allineamento con il catalogo arrivato con lo zip ----------
   Per ogni campo si confrontano tre versioni: il file dell'ultima volta (origine), il pannello e il file nuovo.
   Cambiato solo nel file: si prende. Cambiato solo nel pannello: resta. Cambiato in tutti e due: decide chi usa il pannello. */

function file_nuovo(): bool { return valore('file') !== hash_file('sha256', dirname(__DIR__) . '/dati/catalogo.json'); }

function confronto(): array
{
    $file = json_decode((string) file_get_contents(dirname(__DIR__) . '/dati/catalogo.json'), true, 512, JSON_THROW_ON_ERROR);
    $r = ['nuovi' => [], 'presi' => [], 'conflitti' => [], 'scrivi' => []];
    foreach (['categoria' => $file['categorie'], 'articolo' => $file['articoli']] as $tipo => $l) {
        $qui = voci($tipo);
        foreach ($l as $i => $f) {
            $k = $f['codice'];
            if (!isset($qui[$k])) { $r['nuovi'][] = [$tipo, $f['nome']['it']]; $r['scrivi'][] = [$tipo, $k, $f, $f, $i]; continue; }
            [$mio, $era] = [$qui[$k]['dati'], $qui[$k]['origine']];
            foreach (array_unique(array_merge(array_keys($f), array_keys($mio))) as $c) {
                [$a, $b, $o] = [$mio[$c] ?? null, $f[$c] ?? null, $era[$c] ?? null];
                if ($a == $b || ($era !== null && $b == $o)) { continue; }
                if ($era !== null && $a == $o) { $mio[$c] = $b; $r['presi'][] = [$mio['nome']['it'], $c]; } else { $r['conflitti']["$tipo/$k/$c"] = ['nome' => $mio['nome']['it'], 'campo' => $c, 'mio' => $a, 'file' => $b]; }
            }
            $r['scrivi'][] = [$tipo, $k, $mio, $f, null];
        }
    }
    [$a, $b, $o] = [valore('in_evidenza'), $file['in_evidenza'] ?? [], valore('evidenza_file')];
    $r['evidenza'] = $a === null || $a === $o ? $b : $a;
    $r['evidenza_file'] = $b;
    return $r;
}

function allinea(array $scelte, string $chi = 'Allineamento'): void
{
    $impronta = hash_file('sha256', dirname(__DIR__) . '/dati/catalogo.json');
    insieme(function () use ($scelte, $chi, $impronta) {
        $c = confronto();
        $prima = voci('articolo');
        foreach ($c['scrivi'] as [$tipo, $k, $dati, $file, $posto]) {
            foreach ($c['conflitti'] as $id => $x) {
                if (!str_starts_with($id, "$tipo/$k/")) { continue; }
                if (!in_array($scelte[$id] ?? '', ['mio', 'file'], true)) { throw new Avviso('Manca una scelta: indica quale versione tenere per ogni differenza.'); }
                if ($scelte[$id] === 'file') { if ($x['file'] === null) { unset($dati[$x['campo']]); } else { $dati[$x['campo']] = $x['file']; } }
            }
            if ($posto !== null) { sql('INSERT INTO violi_voci (tipo, codice, posizione, dati, origine) VALUES (?, ?, ?, ?, ?)', [$tipo, $k, $prima ? 100000 + $posto : $posto, j($dati), j($file)]); continue; }
            if ($tipo === 'articolo' && $prima[$k]['dati'] != $dati) { sql('INSERT INTO violi_storia (codice, dati, chi, quando) VALUES (?, ?, ?, ?)', [$k, j($prima[$k]['dati']), $chi, time()]); }
            sql('UPDATE violi_voci SET versione=versione+IF(dati=?, 0, 1), dati=?, origine=? WHERE tipo=? AND codice=?', [j($dati), j($dati), j($file), $tipo, $k]);
        }
        scrivi_valore('in_evidenza', $c['evidenza']);
        scrivi_valore('evidenza_file', $c['evidenza_file']);
        scrivi_valore('file', $impronta);
        if ($prima) { pubblica(); }
    });
}

/* ---------- File caricati ---------- */

function carica_foto(array $f): array
{
    if (($f['error'] ?? 4) !== UPLOAD_ERR_OK) { throw new Avviso('La foto non è arrivata: forse è troppo pesante. Il limite del server è ' . ini_get('upload_max_filesize') . '.'); }
    $m = @getimagesize($f['tmp_name']);
    if (!$m || !in_array($m[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) { throw new Avviso('Serve una foto JPG, PNG o WebP.'); }
    if ($m[0] * $m[1] > 40000000) { throw new Avviso('La foto è troppo grande: massimo 40 milioni di pixel.'); }
    @ini_set('memory_limit', '512M');
    if (!function_exists('imagewebp') || !($o = @imagecreatefromstring((string) file_get_contents($f['tmp_name'])))) { throw new Avviso('Questa foto non si apre.'); }
    $giro = $m[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? [3 => 180, 6 => -90, 8 => 90][(@exif_read_data($f['tmp_name']) ?: [])['Orientation'] ?? 1] ?? 0 : 0;
    if ($giro) { $o = imagerotate($o, $giro, 0); }
    [$l, $h] = [imagesx($o), imagesy($o)];
    $r = min(1, 1400 / max($l, $h));
    $n = imagecreatetruecolor($a = max(1, (int) round($l * $r)), $b = max(1, (int) round($h * $r)));
    imagefill($n, 0, 0, imagecolorallocate($n, 255, 255, 255));
    imagecopyresampled($n, $o, 0, 0, 0, 0, $a, $b, $l, $h);
    $file = 'caricate/' . bin2hex(random_bytes(8)) . '.webp';
    $dove = dirname(__DIR__) . '/assets/foto/';
    @mkdir($dove . 'caricate', 0755, true);
    if (!@imagewebp($n, $dove . $file, 84)) { throw new Avviso('Il server non lascia scrivere nella cartella «assets/foto».'); }
    return ['file' => $file, 'l' => $a, 'a' => $b];
}

function carica_documento(array $f): array
{
    if (($f['error'] ?? 4) !== UPLOAD_ERR_OK) { throw new Avviso('Il documento non è arrivato: forse è troppo pesante. Il limite del server è ' . ini_get('upload_max_filesize') . '.'); }
    if (file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') { throw new Avviso('Serve un documento PDF.'); }
    $nome = pulito(pathinfo((string) $f['name'], PATHINFO_FILENAME), 100) ?: 'Documento';
    $file = (str_replace('_', '-', indirizzo_da($nome)) ?: 'documento') . '-' . bin2hex(random_bytes(3)) . '.pdf';
    $dove = dirname(__DIR__) . '/assets/allegati/';
    @mkdir($dove, 0755, true);
    if (!@move_uploaded_file($f['tmp_name'], $dove . $file)) { throw new Avviso('Il server non lascia scrivere nella cartella «assets/allegati».'); }
    return ['file' => $file, 'nome' => ['it' => $nome]];
}

/* ---------- Ingresso ---------- */

function firma(string $t): string { return hash_hmac('sha256', $t, impostazioni()['chiave']); }

function biscotto(string $nome, string $valore, int $durata): void
{
    $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    setcookie($nome, $valore, ['expires' => $durata ? time() + $durata : 1, 'path' => Contesto::$base . 'pannello', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
}

function apri_sessione(string $tipo, int $utente, int $durata): void
{
    $k = bin2hex(random_bytes(32));
    sql('DELETE FROM violi_sessioni WHERE scade<?', [time()]);
    sql('INSERT INTO violi_sessioni (chiave, tipo, utente, scade) VALUES (?, ?, ?, ?)', [firma($k), $tipo, $utente, time() + $durata]);
    biscotto($tipo === 'dispositivo' ? 'violi_dispositivo' : 'violi_accesso', $k, $durata);
}

function sessione(string $biscotto = 'violi_accesso'): ?array
{
    $k = $_COOKIE[$biscotto] ?? '';
    return is_string($k) && $k !== '' ? (sql('SELECT s.tipo, s.chiave, u.* FROM violi_sessioni s JOIN violi_utenti u ON u.id=s.utente WHERE s.chiave=? AND s.scade>?', [firma($k), time()])->fetch() ?: null) : null;
}

function chiudi_sessione(): void
{
    if ($s = sessione()) { sql('DELETE FROM violi_sessioni WHERE chiave=?', [$s['chiave']]); }
    biscotto('violi_accesso', '', 0);
}

function manda_codice(array $u): void
{
    $c = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    sql('REPLACE INTO violi_codici (utente, codice, scade, prove) VALUES (?, ?, ?, 0)', [$u['id'], firma("{$u['id']}.$c"), time() + 600]);
    $corpo = email_testo('Scrivilo nella pagina di ingresso del pannello. Vale 10 minuti.') . '<div style="margin:20px 0;padding:18px;border-radius:16px;background:#eef5f1;text-align:center;font-size:38px;letter-spacing:.25em;color:#045327">' . $c . '</div>' . email_testo('Se non sei stato tu, ignora questa email: senza il codice non entra nessuno.');
    if (!spedisci($u['email'], "Codice $c per il pannello Violi", email_html('Il tuo codice', $corpo, 'Pannello dello store ricambi Violi Macchine'))) { throw new Avviso('Il codice non è partito: il server non ha accettato l’email.'); }
}

function codice_giusto(int $utente, string $c): bool
{
    if (sql('UPDATE violi_codici SET prove=prove+1 WHERE utente=? AND scade>? AND prove<5', [$utente, time()])->rowCount() !== 1) { return false; }
    if (!hash_equals((string) sql('SELECT codice FROM violi_codici WHERE utente=?', [$utente])->fetchColumn(), firma($utente . '.' . preg_replace('/\D/', '', $c)))) { return false; }
    return sql('DELETE FROM violi_codici WHERE utente=?', [$utente])->rowCount() === 1;   // vale una volta sola
}

function utente_da(string $email): ?array { return sql('SELECT * FROM violi_utenti WHERE email=?', [mb_strtolower($email)])->fetch() ?: null; }

// Ingresso, codice, prima volta e password dimenticata. Risponde [pagina, dati]
function ingresso(string $dove): array
{
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $t = fn(string $k, int $m = 200) => pulito($_POST[$k] ?? '', $m);
    $s = sessione();
    try {
        if ($post && (troppe_richieste('pannello' . ($_SERVER['REMOTE_ADDR'] ?? ''), 20, 900) || ($t('email') !== '' && troppe_richieste('pannello' . mb_strtolower($t('email')), 10, 900)))) { throw new Avviso('Troppi tentativi. Riprova tra un quarto d’ora.'); }
        if ($dove === 'entra' && $post) {
            $u = utente_da($t('email'));
            $giusta = password_verify((string) (is_string($_POST['password'] ?? null) ? $_POST['password'] : ''), $u && $u['password'] !== '' ? $u['password'] : '$2y$12$gGK.AjUwWfIE6J7TVSon7OkQaJQpnkBHg9VB6WgGxC6HgE..RxMZa');
            if (!$u || !$giusta || $u['password'] === '') { throw new Avviso('Email o password non giuste.'); }
            if (!valore('codice', true) || (sessione('violi_dispositivo')['id'] ?? 0) === $u['id']) { apri_sessione('dentro', $u['id'], DURATA_ACCESSO); vai(''); }
            manda_codice($u);
            apri_sessione('attesa', $u['id'], 900);
            vai('codice');
        }
        if ($dove === 'codice') {
            if (!$s || $s['tipo'] !== 'attesa') { vai('entra'); }
            if ($post) {
                if (!codice_giusto($s['id'], $t('codice', 20))) { throw new Avviso('Codice sbagliato o scaduto. Dopo 5 errori devi chiederne un altro.'); }
                chiudi_sessione();
                apri_sessione('dentro', $s['id'], DURATA_ACCESSO);
                apri_sessione('dispositivo', $s['id'], DURATA_DISPOSITIVO);
                vai('');
            }
        }
        if ($dove === 'password' && $post) {
            $email = mb_strtolower($t('email'));
            $u = utente_da($email);
            // Il primo accesso è solo per chi riceve le richieste del sito: il suo indirizzo è già sul server
            if (!$u && $email === mb_strtolower(impostazioni()['destinatario']) && !sql('SELECT 1 FROM violi_utenti LIMIT 1')->fetch()) { sql('INSERT INTO violi_utenti (nome, email) VALUES (?, ?)', ['Amministratore', $email]); $u = utente_da($email); }
            if ($u) { manda_codice($u); }
            return ['nuova-password', ['email' => $email]];   // la risposta è uguale anche se l'indirizzo non c'è
        }
        if ($dove === 'nuova-password') {
            if (!$post) { vai('password'); }
            $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $dati = ['email' => mb_strtolower($t('email')), 'errore' => ''];
            if (mb_strlen($pw) < 10 || strlen($pw) > 72) { return ['nuova-password', ['errore' => 'La password deve avere almeno 10 caratteri.'] + $dati]; }
            $u = utente_da($t('email'));
            if (!$u || !codice_giusto($u['id'], $t('codice', 20))) { return ['nuova-password', ['errore' => 'Codice sbagliato o scaduto. Dopo 5 errori devi chiederne un altro.'] + $dati]; }
            sql('UPDATE violi_utenti SET password=? WHERE id=?', [password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]), $u['id']]);
            sql('DELETE FROM violi_sessioni WHERE utente=?', [$u['id']]);   // chi era dentro con la vecchia password esce
            apri_sessione('dentro', $u['id'], DURATA_ACCESSO);
            apri_sessione('dispositivo', $u['id'], DURATA_DISPOSITIVO);
            vai('');
        }
    } catch (Avviso $e) { return [in_array($dove, ['entra', 'codice', 'password'], true) ? $dove : 'entra', ['errore' => $e->getMessage()]]; }
    return [in_array($dove, ['entra', 'codice', 'password'], true) ? $dove : 'entra', []];
}

/* ---------- Installazione guidata ----------
   Si apre solo col link segreto preparato insieme allo zip (dati/installa.php ne tiene l'impronta) e solo finché il pannello non è installato:
   senza, chi arrivasse per primo potrebbe collegare il sito a un database suo. */

function installato(): bool
{
    $i = impostazioni();
    return strlen($i['chiave']) >= 32 && filter_var($i['destinatario'], FILTER_VALIDATE_EMAIL) && ($i['db']['nome'] ?? '') !== '';
}

function prova_database(array $d): array
{
    $i = ['server' => pulito($d['server'] ?? '', 190) ?: 'localhost', 'nome' => pulito($d['nome'] ?? '', 64), 'utente' => pulito($d['utente'] ?? '', 80), 'password' => is_string($d['password'] ?? null) ? $d['password'] : ''];
    if ($i['nome'] === '' || $i['utente'] === '') { throw new Avviso('Scrivi il nome del database e l’utente.'); }
    if (!preg_match('/^[\w.-]+(:\d{1,5})?$/', $i['server']) || !preg_match('/^[\w$-]+$/', $i['nome'])) { throw new Avviso('Controlla server e nome del database: ci sono caratteri che non vanno, per esempio spazi.'); }
    if (!extension_loaded('pdo_mysql')) { throw new Avviso('Su questo server manca l’estensione PHP «pdo_mysql»: si attiva dal pannello dell’hosting.'); }
    try {
        $db = collega($i);
        $db->exec('CREATE TABLE IF NOT EXISTS violi_prova (id INT) ENGINE=InnoDB');
        $db->exec('DROP TABLE violi_prova');
    } catch (PDOException $e) {
        throw new Avviso(match ((int) ($e->errorInfo[1] ?? $e->getCode())) {
            1045, 1698 => 'Utente o password del database non giusti.',
            1049 => 'Il database «' . $i['nome'] . '» non esiste. Spesso l’hosting aggiunge un prefisso al nome: copialo per intero.',
            1044 => 'Questo utente non può usare il database «' . $i['nome'] . '». Controlla il nome, oppure assegna l’utente al database dal pannello dell’hosting.',
            1142 => 'Questo utente non può creare tabelle. Dagli tutti i permessi sul database.',
            2002, 2003, 2005 => 'Il server «' . $i['server'] . '» non risponde. Di solito è localhost; se non va, copia quello indicato dall’hosting.',
            default => 'Il database non accetta il collegamento (errore ' . (int) ($e->errorInfo[1] ?? 0) . ').',
        });
    }
    return $i;
}

function scrivi_impostazioni(array $n): bool
{
    $f = dirname(__DIR__) . '/dati/impostazioni.php';
    return @file_put_contents("$f.nuovo", "<?php\n/* Scritto dal pannello. Non condividere questo file. */\nreturn " . var_export($n, true) . ";\n", LOCK_EX) !== false && @chmod("$f.nuovo", 0600) && @rename("$f.nuovo", $f);
}

function installazione(bool $post, bool $json): never
{
    $file = dirname(__DIR__) . '/dati/installa.php';
    $k = $_POST['k'] ?? $_GET['k'] ?? '';
    if (!is_string($k) || $k === '' || !is_file($file) || !hash_equals((string) require $file, hash('sha256', $k))) {
        if ($json) { rispondi(['errore' => 'Il link di installazione non è valido.'], 403); }
        http_response_code(503);
        mostra('spento', [], 'Pannello da installare');
    }
    $radice = dirname(__DIR__);
    $manca = array_keys(array_filter(['PHP: manca l’estensione pdo_mysql' => !extension_loaded('pdo_mysql'), 'PHP: manca l’estensione gd con WebP' => !function_exists('imagewebp'), 'La cartella «dati» non è scrivibile' => !is_writable("$radice/dati"), 'La cartella «assets» non è scrivibile' => !is_writable("$radice/assets"), 'La cartella «assets/foto» non è scrivibile' => !is_writable("$radice/assets/foto")]));
    $dati = ['k' => $k, 'manca' => $manca, 'email' => pulito($_POST['email'] ?? '', 190) ?: impostazioni()['destinatario']];
    if (!$post) { mostra('installa', $dati, 'Installazione'); }
    try {
        $i = prova_database(['server' => $_POST['server'] ?? '', 'nome' => $_POST['db'] ?? '', 'utente' => $_POST['utente'] ?? '', 'password' => $_POST['db_password'] ?? '']);
        if ($json) { rispondi(['ok' => true]); }
        $nome = pulito($_POST['nome'] ?? '', 120);
        $email = mb_strtolower(pulito($_POST['email'] ?? '', 190));
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new Avviso('Scrivi il tuo nome e un’email giusta.'); }
        if (mb_strlen($pw) < 10 || strlen($pw) > 72) { throw new Avviso('La tua password deve avere almeno 10 caratteri.'); }
        $dove = "$radice/dati/impostazioni.php";
        $prima = is_file($dove) ? (string) file_get_contents($dove) : null;
        $v = impostazioni();
        $n = ['destinatario' => filter_var($v['destinatario'], FILTER_VALIDATE_EMAIL) ?: $email, 'copia' => $v['copia'], 'mittente' => $v['mittente'], 'chiave' => strlen($v['chiave']) >= 32 ? $v['chiave'] : bin2hex(random_bytes(24)), 'db' => $i];
        if (!scrivi_impostazioni($n)) { throw new Avviso('Il server non lascia scrivere nella cartella «dati»: dalle i permessi di scrittura (755 o 775) e riprova.'); }
        try {
            impostazioni(true);
            db();
            sql('INSERT INTO violi_utenti (nome, email, password) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nome=VALUES(nome), password=VALUES(password)', [$nome, $email, password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12])]);
            $u = utente_da($email);
            sql('DELETE FROM violi_sessioni WHERE utente=?', [$u['id']]);
            apri_sessione('dentro', $u['id'], DURATA_ACCESSO);
            apri_sessione('dispositivo', $u['id'], DURATA_DISPOSITIVO);
        } catch (Throwable $e) {   // niente installazioni a metà: si torna com'era e si può riprovare
            if ($prima === null) { @unlink($dove); } else { file_put_contents($dove, $prima, LOCK_EX); }
            impostazioni(true);
            throw $e;
        }
        @unlink($file);
        $posta = spedisci($n['destinatario'], 'Il pannello Violi è pronto', email_html('Il pannello è pronto', email_testo('L’installazione è finita. Se leggi questa email, anche la posta del sito funziona.') . email_pulsante('Apri il pannello', assoluto('pannello'), true), 'Pannello dello store ricambi Violi Macchine'));
        vai('?installato=' . ($posta ? 'si' : 'senza-posta'));
    } catch (Avviso $e) {
        if ($json) { rispondi(['errore' => $e->getMessage()], 422); }
        mostra('installa', ['errore' => $e->getMessage()] + $dati, 'Installazione');
    } catch (Throwable $e) {
        error_log('Pannello Violi: ' . $e->getMessage());
        if ($json) { rispondi(['errore' => 'Qualcosa non ha funzionato. Riprova.'], 500); }
        mostra('installa', ['errore' => 'L’installazione non è riuscita e ho rimesso tutto com’era. Riprova; se succede ancora, mandami questa schermata.'] + $dati, 'Installazione');
    }
}

/* ---------- Pagine e comandi ---------- */

function vai(string $dove): never
{
    $u = Contesto::$base . 'pannello' . ($dove === '' || $dove[0] === '?' ? $dove : "/$dove");
    if (str_starts_with($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) { rispondi(['vai' => $u]); }   // i moduli mandati dal pannello senza ricaricare la pagina
    header('Location: ' . $u, true, 303);
    exit;
}

function link_p(string $dove = ''): string { return e(Contesto::$base . 'pannello' . ($dove !== '' ? "/$dove" : '')); }

function rispondi(array $r, int $stato = 200): never { http_response_code($stato); header('Content-Type: application/json; charset=utf-8'); exit(j($r)); }

function mostra(string $pagina, array $dati = [], string $titolo = 'Pannello', ?array $io = null): never
{
    header('Content-Type: text/html; charset=utf-8');
    $contenuto = vista("../pannello/$pagina", $dati + ['io' => $io, 'pagina' => $pagina]);
    exit(vista('../pannello/cornice', compact('contenuto', 'titolo', 'io', 'pagina')));
}

function pannello(string $dove): void
{
    date_default_timezone_set('Europe/Rome');
    Contesto::$radice = Contesto::$base;
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' blob: data:; object-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    header('Referrer-Policy: same-origin');
    $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    $json = str_starts_with($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    // Un altro sito non può mandare comandi al posto di chi è entrato
    if ($post && parse_url($_SERVER['HTTP_ORIGIN'] ?? '', PHP_URL_HOST) !== parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) { http_response_code(403); exit('Richiesta non valida.'); }
    if (!installato()) { installazione($post, $json); }
    try { db(); } catch (Throwable $e) { error_log('Pannello Violi: ' . $e->getMessage()); http_response_code(503); mostra('spento', ['db' => true], 'Database non raggiungibile'); }
    $io = sessione();
    if (!$io || $io['tipo'] !== 'dentro') {
        if ($json) { rispondi(['errore' => 'Il tuo accesso è scaduto. Entra di nuovo in un’altra scheda, poi torna qui e riprova: le modifiche sono ancora in questa pagina.'], 401); }
        if (!$post && preg_match('#^richiesta/[\w-]+$#', $dove)) { biscotto('violi_dopo', $dove, 1800); }   // il pulsante dell'email porta alla richiesta anche dopo l'ingresso
        if (!$post && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {   // chi arriva da un'email non porta con sé il cookie: una ricarica dalla nostra pagina lo rimanda
            exit('<!doctype html><meta charset="utf-8"><meta http-equiv="refresh" content="0"><title>Pannello Violi</title>');
        }
        [$pagina, $dati] = ingresso($dove);
        mostra($pagina, $dati, 'Entra');
    }
    if (!$post && isset($_COOKIE['violi_dopo'])) { biscotto('violi_dopo', '', 0); if ($dove === '' && preg_match('#^richiesta/[\w-]+$#', (string) $_COOKIE['violi_dopo'])) { vai($_COOKIE['violi_dopo']); } }
    try {
        if ($post) { comando($dove, $io); }
        pagina_pannello($dove, $io);
    } catch (Avviso $e) {
        if ($json) { rispondi(['errore' => $e->getMessage()], 422); }
        mostra('avviso', ['errore' => $e->getMessage()], 'Da sistemare', $io);
    } catch (Throwable $e) {
        error_log('Pannello Violi: ' . $e);
        if ($json) { rispondi(['errore' => 'Qualcosa non ha funzionato e non ho salvato. Riprova tra poco.'], 500); }
        http_response_code(500);
        mostra('avviso', ['errore' => 'Qualcosa non ha funzionato. Riprova tra poco.'], 'Errore', $io);
    }
}

function comando(string $dove, array $io): void
{
    $d = str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') ? json_decode((string) file_get_contents('php://input', false, null, 0, 2000001), true) : $_POST;
    $d = is_array($d) ? $d : [];
    if (!$d && !$_FILES && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 1000000) { throw new Avviso('Il file è troppo pesante per questo server, che ne accetta al massimo ' . ini_get('post_max_size') . '. Non ho mandato né salvato niente.'); }
    $t = fn(string $k, int $m = 200) => pulito($d[$k] ?? '', $m);
    $articolo = fn(string $k) => json_decode(sql('SELECT dati FROM violi_voci WHERE tipo="articolo" AND codice=?', [$k])->fetchColumn() ?: throw new Avviso('Questo articolo non c’è più.'), true);
    switch ($dove) {
        case 'esci': chiudi_sessione(); vai('entra');
        case 'salva':
            $a = articolo_pulito(is_array($d['articolo'] ?? null) ? $d['articolo'] : [], $articolo($t('codice')));
            $v = insieme(function () use ($a, $d, $io) {
                $e = valore('in_evidenza', []);
                $n = ($d['evidenza'] ?? false) === true ? (in_array($a['codice'], $e, true) ? $e : [...$e, $a['codice']]) : array_values(array_diff($e, [$a['codice']]));
                if ($n !== $e) { scrivi_valore('in_evidenza', $n); }
                $v = salva_articolo($a['codice'], $a, $io['nome'], (int) ($d['versione'] ?? 0));
                if ($n !== $e) { pubblica(); }
                return $v;
            });
            rispondi(['versione' => $v, 'articolo' => $a, 'modello' => modello_scheda($a)]);
        case 'stato':
            $a = $articolo($t('codice'));
            $a['visibile'] = ($d['visibile'] ?? false) === true;
            salva_articolo($a['codice'], $a, $io['nome']);
            rispondi(['visibile' => $a['visibile']]);
        case 'sposta': sposta($t('codice'), $t('vicino'), ($d['dopo'] ?? false) === true, $t('categoria')); rispondi(['ok' => true]);
        case 'esito':
            $e = valore('esiti', []);
            $e[$t('nome')] = isset(ESITI[(int) ($d['esito'] ?? -1)]) ? (int) $d['esito'] : throw new Avviso('Scelta non valida.');
            scrivi_valore('esiti', $e);
            rispondi(['ok' => true]);
        case 'foto': rispondi(carica_foto($_FILES['file'] ?? []));
        case 'documento': rispondi(carica_documento($_FILES['file'] ?? []));
        case 'anteprima':
            $a = articolo_pulito(json_decode((string) ($_POST['articolo'] ?? ''), true) ?: [], $articolo($t('codice')));
            header_remove('Content-Security-Policy');
            header('Content-Type: text/html; charset=utf-8');
            exit(pagina('prodotto/' . $a['codice'], $a)['html']);
        case 'ripristina':
            $x = sql('SELECT codice, dati FROM violi_storia WHERE id=?', [(int) ($d['id'] ?? 0)])->fetch() ?: throw new Avviso('Questa versione non c’è più.');
            $era = json_decode($x['dati'], true);
            salva_articolo($x['codice'], articolo_pulito($era, $era), $io['nome']);
            vai('articolo/' . $x['codice'] . '?ripristinato');
        case 'nuovo': vai('articolo/' . nuovo_articolo($d, $io['nome']) . '?nuovo');
        case 'rispondi': rispondi_cliente($d, $io); vai('richiesta/' . $t('numero') . '?mandata');
        case 'richiesta':
            $r = richiesta($t('numero'));
            if ($t('azione') === 'cancella') { cancella_richiesta($r['numero']); vai('richieste?cancellata'); }
            $s = isset(STATI[$t('stato')]) ? $t('stato') : $r['stato'];
            if ($s !== 'spam') { unset($r['dati']['spam']); } else { $r['dati']['spam'] ??= time(); }   // i giorni dello spam partono da qui
            sql('UPDATE violi_richieste SET stato=?, nota=?, dati=? WHERE numero=?', [$s, pulito($d['nota'] ?? '', 3000, true), j($r['dati']), $r['numero']]);
            vai("richiesta/{$r['numero']}?salvata");
        case 'evidenza':
            $a = $articolo($t('codice'));
            insieme(function () use ($a) { $e = valore('in_evidenza', []); if (!in_array($a['codice'], $e, true)) { array_unshift($e, $a['codice']); scrivi_valore('in_evidenza', $e); pubblica(); } });
            vai('statistiche?messo');
        case 'impostazioni':
            $n = ['destinatario' => mb_strtolower($t('destinatario')), 'copia' => mb_strtolower($t('copia')), 'mittente' => mb_strtolower($t('mittente'))];
            foreach ($n as $k => $v) { if (($v !== '' || $k === 'destinatario') && !filter_var($v, FILTER_VALIDATE_EMAIL)) { throw new Avviso("Controlla l’indirizzo «{$v}»: non sembra giusto."); } }
            if (!scrivi_impostazioni($n + impostazioni())) { throw new Avviso('Il server non lascia scrivere nella cartella «dati».'); }
            impostazioni(true);
            if ($t('prova') === '') { vai('impostazioni?salvate'); }
            $ok = spedisci($n['destinatario'], 'Prova dal pannello Violi', email_html('Funziona', email_testo('Se leggi questa email, le richieste del sito arrivano qui.'), 'Email di prova'), '', $n['copia']);
            vai('impostazioni?' . ($ok ? 'spedita' : 'non-spedita'));
        case 'privacy':
            $n = array_map('intval', array_filter((array) ($d['tempi'] ?? []), 'is_scalar'));
            foreach (TEMPI as $k => $x) { if (!in_array($n[$k] ?? 0, $x[2], true)) { throw new Avviso('Scegli una durata dall’elenco per «' . $x[0] . '».'); } }
            scrivi_valore('tempi', array_intersect_key($n, TEMPI));
            togli_scadute();
            pubblica();
            vai('privacy?salvato');
        case 'clienti': salva_clienti($d); vai('clienti?salvati');
        case 'categorie':
            insieme(function () use ($d) {
                foreach (voci('categoria') as $k => $x) {
                    $c = $x['dati'];
                    $n = is_array($d['c'][$k] ?? null) ? $d['c'][$k] : null;
                    if (!$n) { continue; }
                    if (($nome = pulito($n['nome'] ?? '', 120)) === '') { throw new Avviso('Il nome di una categoria non può restare vuoto.'); }
                    $c['nome']['it'] = $nome;
                    if (isset($c['descrizione']) || pulito($n['descrizione'] ?? '', 500) !== '') { $c['descrizione'] = ['it' => pulito($n['descrizione'] ?? '', 500)] + (is_array($c['descrizione'] ?? null) ? $c['descrizione'] : []); }
                    $c['visibile'] = ($n['visibile'] ?? '') === '1';
                    if ($c != $x['dati']) { sql('UPDATE violi_voci SET dati=?, versione=versione+1 WHERE tipo="categoria" AND codice=?', [j($c), $k]); }
                }
                pubblica();
            });
            vai('categorie?salvate');
        case 'allinea': allinea(is_array($d['scelta'] ?? null) ? $d['scelta'] : [], $io['nome']); vai('catalogo?allineato');
        case 'accessi':
            if ($t('azione') === 'codice') { scrivi_valore('codice', $t('codice') === '1'); vai('accessi?salvato'); }
            if ($t('azione') === 'togli') {
                $id = (int) ($d['id'] ?? 0);
                if ($id === (int) $io['id']) { throw new Avviso('Non puoi togliere il tuo stesso accesso.'); }
                foreach (['violi_sessioni' => 'utente', 'violi_codici' => 'utente', 'violi_utenti' => 'id'] as $tab => $c) { sql("DELETE FROM $tab WHERE $c=?", [$id]); }
                vai('accessi');
            }
            $email = mb_strtolower($t('email', 190));
            if ($t('nome', 120) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new Avviso('Servono il nome e un’email giusta.'); }
            if (utente_da($email)) { throw new Avviso('Questa persona ha già un accesso.'); }
            sql('INSERT INTO violi_utenti (nome, email) VALUES (?, ?)', [$t('nome', 120), $email]);
            $ok = spedisci($email, 'Il tuo accesso al pannello Violi', email_html('Benvenuto nel pannello', email_testo(e($io['nome']) . ' ti ha dato accesso al pannello dello store ricambi. Per entrare scegli una password: ti chiederemo questo indirizzo e un codice.') . email_pulsante('Scegli la password', assoluto('pannello/password'), true), 'Pannello dello store ricambi Violi Macchine'));
            vai('accessi?' . ($ok ? 'invitato' : 'non-spedita'));
    }
    throw new Avviso('Comando sconosciuto.');
}

function pagina_pannello(string $dove, array $io): never
{
    if ($dove === '') { togli_scadute(); mostra('bacheca', [], 'Bacheca', $io); }
    if ($dove === 'richieste') { mostra('richieste', ['richieste' => richieste(isset(STATI[$_GET['stato'] ?? '']) ? $_GET['stato'] : '')], 'Richieste', $io); }
    if (preg_match('#^richiesta/([\w-]+)$#', $dove, $m)) { mostra('richiesta', ['r' => richiesta($m[1]), 'risposte' => sql('SELECT * FROM violi_risposte WHERE numero=? ORDER BY id', [$m[1]])->fetchAll()], "Richiesta {$m[1]}", $io); }
    if (preg_match('#^foto-richiesta/([\w-]+)$#', $dove, $m)) { consegna(richiesta($m[1])['numero'] . '-pezzo.jpg', 'pezzo.jpg', 'image/jpeg'); }
    if (preg_match('#^scarica/(\d+)$#', $dove, $m) && ($x = sql('SELECT allegato, file FROM violi_risposte WHERE id=? AND file<>""', [$m[1]])->fetch())) { consegna($x['file'], $x['allegato'], ''); }
    if ($dove === 'statistiche') { mostra('statistiche', statistiche((int) ($_GET['giorni'] ?? 30)), 'Statistiche', $io); }
    if ($dove === 'impostazioni') { mostra('impostazioni', ['i' => impostazioni()], 'Impostazioni', $io); }
    if ($dove === 'privacy') { mostra('privacy', ['ci_sono' => conservati(), 'tempi' => tempi(valore('tempi', []))], 'Privacy e dati', $io); }
    if ($dove === 'clienti') { $f = dirname(__DIR__) . '/dati/clienti.json'; mostra('clienti', ['clienti' => is_file($f) ? json_decode((string) file_get_contents($f), true) : [], 'paesi' => array_keys(require __DIR__ . '/paesi.php')], 'Clienti nel mondo', $io); }
    if ($dove === 'categorie') { mostra('categorie', [], 'Categorie', $io); }
    if ($dove === 'catalogo' || $dove === 'evidenza' || $dove === 'sospesi') {
        mostra('catalogo', ['vista' => $dove === 'catalogo' ? '' : $dove, 'articoli' => array_column(voci('articolo'), 'dati', null), 'evidenza' => valore('in_evidenza', []), 'mancanti' => mancanti(), 'nuovo' => file_nuovo()], 'Catalogo', $io);
    }
    if (preg_match('#^ordine(?:/([\w-]+))?$#', $dove, $m)) {
        $q = array_count_values(array_merge([], ...array_map(fn($x) => $x['dati']['categorie'], array_values(voci('articolo')))));
        $scelte = [];
        foreach (albero() as $k => [$n, $s]) { foreach ([$k => $n] + $s as $c => $x) { if (($q[$c] ?? 0) > 1) { $scelte[$n][$c] = [$x, $q[$c]]; } } }
        $codici = array_merge([], ...array_map('array_keys', array_values($scelte)));
        $cat = in_array($m[1] ?? '', $codici, true) ? $m[1] : ($codici[0] ?? '');
        mostra('ordine', ['vista' => 'ordine', 'cat' => $cat, 'categorie' => $scelte, 'lista' => della_categoria($cat), 'mancanti' => mancanti()], 'Ordine degli articoli', $io);
    }
    if ($dove === 'mancanti') { mostra('mancanti', ['articoli' => voci('articolo'), 'mancanti' => mancanti()], 'Articoli mancanti', $io); }
    if ($dove === 'nuovo') { mostra('nuovo', ['articoli' => voci('articolo')], 'Nuovo articolo', $io); }
    if ($dove === 'accessi') { mostra('accessi', ['utenti' => sql('SELECT id, nome, email, password<>"" AS entrato FROM violi_utenti ORDER BY nome')->fetchAll(), 'codice' => valore('codice', true)], 'Accessi', $io); }
    if ($dove === 'allinea') { if (!file_nuovo()) { vai('catalogo'); } mostra('allinea', confronto(), 'Allinea', $io); }
    if (str_starts_with($dove, 'articolo/')) {
        $k = substr($dove, 9);
        $x = voci('articolo')[$k] ?? null;
        if ($x) { mostra('articolo', ['a' => $x['dati'], 'versione' => $x['versione'], 'evidenza' => in_array($k, valore('in_evidenza', []), true), 'storia' => sql('SELECT id, chi, quando FROM violi_storia WHERE codice=? ORDER BY id DESC LIMIT 10', [$k])->fetchAll(), 'tutti' => voci('articolo')], tr($x['dati']['nome']), $io); }
    }
    if (in_array($dove, ['entra', 'codice', 'password', 'nuova-password'], true)) { vai(''); }
    http_response_code(404);
    mostra('avviso', ['errore' => 'Questa pagina del pannello non esiste.'], 'Non trovata', $io);
}

function leggibile($v): string
{
    if (is_bool($v)) { return $v ? 'Sì' : 'No'; }
    if (!is_array($v)) { return (string) $v === '' ? 'Vuoto' : (string) $v; }
    if (isset($v['it'])) { return (string) $v['it']; }
    if (isset($v['file'])) { return basename((string) $v['file']); }
    if (isset($v['nome'], $v['valore'])) { return leggibile($v['nome']) . ': ' . leggibile($v['valore']); }
    if (isset($v['nome'], $v['voci'])) { return leggibile($v['nome']) . ' (' . ($v['voci'] ? implode(', ', array_map('leggibile', $v['voci'])) : 'scritto dal cliente') . ')'; }
    if (isset($v['voce'])) { return leggibile($v['voce']); }
    return $v ? implode("\n", array_map('leggibile', $v)) : 'Vuoto';
}

function mancanti(): array
{
    $e = valore('esiti', []);
    return array_map(fn($m) => $m + ['esito' => $e[$m['nome']] ?? 0], json_decode((string) file_get_contents(dirname(__DIR__) . '/dati/mancanti.json'), true) ?: []);
}

// Categorie raccolte per lavorazione: [codice => [nome, [codice => nome]]]
function albero(): array
{
    $r = [];
    foreach (voci_categoria() as $k => $c) { if (!$c['padre']) { $r[$k] = [tr($c['nome']), []]; } }
    foreach (voci_categoria() as $k => $c) { if ($c['padre'] && isset($r[$c['padre']])) { $r[$c['padre']][1][$k] = tr($c['nome']); } }
    return $r;
}
