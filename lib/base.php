<?php
/* Funzioni comuni: lingua, collegamenti, testi e scelta della pagina. */

const LINGUE = ['it' => 'Italiano'];   // la prima è quella principale, senza prefisso; per l'inglese: 'en' => 'English' e lib/testi/en.php
const SITO_UFFICIALE = 'https://violimacchine.it/it';

require __DIR__ . '/catalogo.php';

final class Contesto
{
    public static $lingua = 'it';
    public static $radice = '';     // «../» ripetuto fino alla cartella del sito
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
    $u = Contesto::$radice . $lingua . ($percorso === '' ? '' : trim($percorso, '/') . '/') . Contesto::$file;
    return e(($u === '' ? './' : $u) . $domanda);
}

function risorsa(string $file): string
{
    $v = Contesto::$file === '' && preg_match('/\.(css|js)$/', $file) ? '?v=' . filemtime(dirname(__DIR__) . '/assets/' . $file) : '';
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

// Gli indirizzi dello store WordPress portano alle pagine nuove
function vecchio_indirizzo(string $percorso): ?string
{
    if (strpos($percorso, 'prodotto/') === 0) {
        foreach (articoli() as $a) {
            foreach ($a['origine'] as $o) {
                if ($o['indirizzo'] === $percorso) {
                    return 'ricambi/' . $a['codice'] . '/';
                }
            }
        }
        return 'ricambi/';
    }
    $vecchi = require __DIR__ . '/vecchi-indirizzi.php';
    if (isset($vecchi[$percorso])) {
        return $vecchi[$percorso];
    }
    if (strpos($percorso, 'categoria-prodotto/') === 0) {
        $c = explode('/', $percorso)[1];
        return categoria($c) ? 'ricambi/' . $c . '/' : 'ricambi/';
    }
    return null;
}

function pagina(string $percorso): array
{
    $pezzi = $percorso === '' ? [] : explode('/', $percorso);
    Contesto::$lingua = array_key_first(LINGUE);
    Contesto::$radice = str_repeat('../', count($pezzi));
    if ($pezzi && isset(LINGUE[$pezzi[0]]) && $pezzi[0] !== Contesto::$lingua) {
        Contesto::$lingua = array_shift($pezzi);
    }
    Contesto::$percorso = implode('/', $pezzi);

    $stato = 200;
    $dati = [];
    $semplici = ['' => 'home', 'macchine' => 'macchine', 'ricambi' => 'ricambi', 'preventivo' => 'preventivo', 'azienda' => 'azienda', 'contatti' => 'contatti'];
    if (count($pezzi) < 2 && isset($semplici[$pezzi[0] ?? ''])) {
        $vista = $semplici[$pezzi[0] ?? ''];
        $titolo = t('titolo_' . $vista);
        $descrizione = t('descrizione_' . $vista);
    } elseif (count($pezzi) === 2 && $pezzi[0] === 'macchine' && ($m = macchina($pezzi[1]))) {
        $vista = 'macchina';
        $dati = ['m' => $m];
        $titolo = t('ricambi_per') . ' ' . tr($m['nome']);
        $descrizione = tr($m['descrizione']);
    } elseif (count($pezzi) === 2 && $pezzi[0] === 'ricambi' && ($a = articolo($pezzi[1]))) {
        $vista = 'articolo';
        $dati = ['a' => $a];
        $titolo = tr($a['nome']);
        $descrizione = tr($a['descrizione']);
    } elseif (count($pezzi) === 2 && $pezzi[0] === 'ricambi' && ($c = categoria($pezzi[1])) && articoli_in($pezzi[1])) {
        $vista = 'ricambi';
        $dati = ['scelta' => $c];
        $titolo = t('ricambi') . ' ' . mb_strtolower(tr($c['nome']));
        $descrizione = $titolo . '. ' . t('descrizione_ricambi');
    } else {
        $stato = 404;
        $vista = 'non-trovata';
        $titolo = t('titolo_non_trovata');
        $descrizione = '';
    }
    $contenuto = vista($vista, $dati);
    return ['stato' => $stato, 'html' => vista('cornice', compact('contenuto', 'titolo', 'descrizione', 'vista', 'stato'))];
}
