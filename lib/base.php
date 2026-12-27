<?php
/* Funzioni comuni: lingua, collegamenti, testi e scelta della pagina. */

const LINGUE = ['it' => 'Italiano'];   // la prima è quella principale, senza prefisso; per l'inglese: 'en' => 'English' e lib/testi/en.php
const SITO_DI_PROVA = 'nuovoviolistore.keyidea.it';
const SITO_UFFICIALE = 'https://violimacchine.it/it';

require __DIR__ . '/catalogo.php';
require __DIR__ . '/invio.php';

final class Contesto
{
    public static $lingua = 'it';
    public static $base = '';       // cartella del sito, per esempio «/»; vuota quando si esporta l'anteprima
    public static $radice = '';     // inizio dei collegamenti: la cartella del sito, oppure «../» ripetuto
    public static $file = '';       // «index.html» quando si esporta l'anteprima
    public static $percorso = '';
}

function e($t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Testo dell'interfaccia; se manca nella lingua scelta si usa l'italiano
function t(string $chiave): string
{
    static $testi = [];
    foreach ([Contesto::$lingua, 'it'] as $l) {
        $testi[$l] = $testi[$l] ?? require __DIR__ . '/testi/' . $l . '.php';
        if (isset($testi[$l][$chiave])) {
            return $testi[$l][$chiave];
        }
    }
    return $chiave;
}

// Testo del catalogo: ['it' => '…', 'en' => '…']
function tr($campo): string
{
    return (string) (is_array($campo) ? (($campo[Contesto::$lingua] ?? '') ?: ($campo['it'] ?? '')) : $campo);
}

function url(string $percorso = '', string $domanda = ''): string
{
    $lingua = Contesto::$lingua === array_key_first(LINGUE) ? '' : Contesto::$lingua . '/';
    $u = trim($lingua . trim($percorso, '/'), '/');
    $u = Contesto::$radice . $u . (Contesto::$file !== '' ? ($u === '' ? '' : '/') . Contesto::$file : '');
    return e($u . $domanda);
}

// Il sito di prova non deve finire su Google al posto dello store vero
function di_prova(): bool
{
    return strncmp($_SERVER['HTTP_HOST'] ?? '', SITO_DI_PROVA, strlen(SITO_DI_PROVA)) === 0;
}

// Indirizzo completo, per i motori di ricerca
function assoluto(string $percorso): string
{
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . Contesto::$base . $percorso;
}

// L'indirizzo cambia quando cambia il file: chi torna sul sito vede subito stile e foto nuovi
function risorsa(string $file): string
{
    $v = Contesto::$file === '' && preg_match('/\.(css|js|webp|svg|png)$/', $file) ? '?v=' . @filemtime(dirname(__DIR__) . '/assets/' . $file) : '';
    return e(Contesto::$radice . 'assets/' . $file . $v);
}

function immagine(?array $foto, string $alt, bool $subito = false): string
{
    if (!$foto) {
        return '<span class="senza-foto">' . e(t('foto_in_arrivo')) . '</span>';
    }
    return '<img src="' . risorsa('foto/' . $foto['file']) . '" alt="' . e($alt) . '" width="' . (int) $foto['l'] . '" height="' . (int) $foto['a'] . '"' . ($subito ? '' : ' loading="lazy"') . ' decoding="async">';
}

function vista(string $nome, array $dati = []): string
{
    extract($dati, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/viste/' . $nome . '.php';
    return (string) ob_get_clean();
}

// Gli indirizzi sono gli stessi dello store WordPress: qui solo quelli che cambiano
function vecchio_indirizzo(string $percorso): ?string
{
    $vecchi = require __DIR__ . '/vecchi-indirizzi.php';
    return $vecchi[$percorso] ?? null;
}

const PAGINE = [
    '' => 'home',
    'negozio' => 'negozio',
    'richiedi-preventivo' => 'preventivo',
    'azienda-macchinari-orafi-recupero-metalli-preziosi-industrie' => 'azienda',
    'contatti' => 'contatti',
    'privacy-policy' => 'privacy',
    'cookie-policy' => 'cookie',
];

function indirizzi(): array
{
    return array_merge(array_keys(PAGINE), array_map('indirizzo_categoria', array_values(categorie())), array_map('indirizzo_articolo', array_values(articoli())));
}

function mappa_del_sito(): string
{
    $x = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (indirizzi() as $i) {
        if ($i !== 'richiedi-preventivo') {
            $x .= '<url><loc>' . e(assoluto($i)) . '</loc></url>';
        }
    }
    return $x . '</urlset>';
}

// $prova: un articolo non ancora salvato, per l'anteprima del pannello
function pagina(string $percorso, ?array $prova = null): array
{
    $pezzi = $percorso === '' ? [] : explode('/', $percorso);
    Contesto::$lingua = array_key_first(LINGUE);
    Contesto::$radice = Contesto::$base !== '' ? Contesto::$base : str_repeat('../', count($pezzi));
    if ($pezzi && isset(LINGUE[$pezzi[0]]) && $pezzi[0] !== Contesto::$lingua) {
        Contesto::$lingua = array_shift($pezzi);
    }
    Contesto::$percorso = $qui = implode('/', $pezzi);

    $stato = 200;
    $dati = [];
    if (isset(PAGINE[$qui])) {
        $vista = PAGINE[$qui];
        $titolo = t('titolo_' . $vista);
        $descrizione = t('descrizione_' . $vista);
    } elseif (count($pezzi) === 2 && $pezzi[0] === 'prodotto' && ($a = $prova ?? articolo($pezzi[1]))) {
        $vista = 'articolo';
        $dati = ['a' => $a];
        $titolo = tr($a['nome']);
        $descrizione = mb_strimwidth(tr($a['descrizione']), 0, 158, '…');
    } elseif ($pezzi && $pezzi[0] === 'categoria-prodotto' && ($c = categoria((string) end($pezzi))) && indirizzo_categoria($c) === $qui) {
        $vista = 'categoria';
        $dati = ['c' => $c];
        $titolo = t('ricambi') . ' ' . minuscola(tr($c['nome']));
        $descrizione = $titolo . '. ' . t('descrizione_categoria');
    } else {
        $stato = 404;
        $vista = 'non-trovata';
        $titolo = t('titolo_non_trovata');
        $descrizione = '';
    }
    $contenuto = vista($vista, $dati);
    return ['stato' => $stato, 'html' => vista('cornice', compact('contenuto', 'titolo', 'descrizione', 'vista', 'stato'))];
}

function minuscola(string $t): string
{
    return mb_strtolower(mb_substr($t, 0, 1)) . mb_substr($t, 1);
}
