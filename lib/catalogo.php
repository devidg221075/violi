<?php
/*
 * Il catalogo: unico punto da cui le pagine leggono categorie e articoli.
 * dati/catalogo.json arriva con lo zip; le modifiche fatte dal pannello stanno nel database e in dati/pubblicato.json.
 */

// Il pannello, a ogni salvataggio, scrive una copia pronta in dati/pubblicato.json: il sito legge quella e non aspetta mai il database
function file_catalogo(): string
{
    $pronto = dirname(__DIR__) . '/dati/pubblicato.json';
    return is_file($pronto) ? $pronto : dirname(__DIR__) . '/dati/catalogo.json';
}

// Per quanto si conserva ogni tipo di dato: nome, durata proposta, scelte, unità. La stessa tabella guida pulizia, pannello e informativa
const TEMPI = [
    'richieste' => ['Richieste dei clienti', 24, [12, 24, 36, 60], 'mesi'],
    'spam' => ['Richieste segnate come spam', 30, [7, 30, 60, 90], 'giorni'],
    'percorsi' => ['Percorsi delle visite', 90, [30, 90, 180], 'giorni'],
    'totali' => ['Totali anonimi delle visite', 25, [13, 25, 37], 'mesi'],
    'cronologia' => ['Cronologia delle modifiche', 24, [6, 12, 24, 36], 'mesi'],
];

// Durate scelte dal pannello, oppure quelle proposte
function tempi(?array $scelti = null): array
{
    $scelti ??= catalogo()['tempi'] ?? [];
    return array_combine(array_keys(TEMPI), array_map(fn($k) => in_array($scelti[$k] ?? null, TEMPI[$k][2], true) ? $scelti[$k] : TEMPI[$k][1], array_keys(TEMPI)));
}

function catalogo(): array
{
    static $c = null;
    if ($c === null) {
        $c = json_decode((string) file_get_contents(file_catalogo()), true);
        if (!is_array($c)) {
            throw new RuntimeException('dati/catalogo.json non è leggibile: ' . json_last_error_msg());
        }
        foreach (['categorie', 'articoli'] as $k) {
            $c[$k] = array_column(array_filter($c[$k], function ($x) {
                return $x['visibile'];
            }), null, 'codice');
        }
    }
    return $c;
}

function categorie(): array
{
    return catalogo()['categorie'];
}

function articoli(): array
{
    return catalogo()['articoli'];
}

function categoria(string $codice): ?array
{
    return categorie()[$codice] ?? null;
}

function articolo(string $codice): ?array
{
    return articoli()[$codice] ?? null;
}

// Senza padre: le categorie principali
function sottocategorie(?string $padre = null): array
{
    return array_filter(categorie(), function ($c) use ($padre) {
        return $c['padre'] === $padre;
    });
}

// Gli articoli messi proprio in questa categoria, nell'ordine scelto dal pannello
function articoli_di(string $categoria): array
{
    return in_ordine(array_filter(articoli(), function ($a) use ($categoria) {
        return in_array($categoria, $a['categorie'], true);
    }), catalogo()['ordine'][$categoria] ?? []);
}

// Prima quelli dell'elenco, poi gli altri com'erano: un articolo nuovo finisce in fondo
function in_ordine(array $articoli, array $codici): array
{
    return array_replace(array_intersect_key(array_flip($codici), $articoli), $articoli);
}

// Gli articoli della categoria e delle sue sottocategorie, ognuno una volta sola
function articoli_in(string $categoria): array
{
    $tutti = articoli_di($categoria);
    foreach (sottocategorie($categoria) as $s) {
        $tutti += articoli_in($s['codice']);
    }
    return $tutti;
}

function indirizzo_categoria(array $c): string
{
    $pezzi = [$c['codice']];
    while ($c['padre'] !== null && ($c = categoria($c['padre']))) {
        array_unshift($pezzi, $c['codice']);
    }
    return 'categoria-prodotto/' . implode('/', $pezzi);
}

function indirizzo_articolo(array $a): string
{
    return 'prodotto/' . $a['codice'];
}

// Gli articoli uguali in un'altra misura o per un altro modello
function gruppo(array $a): array
{
    return !$a['gruppo'] ? [] : array_filter(articoli(), function ($x) use ($a) {
        return $x['gruppo'] && $x['gruppo']['codice'] === $a['gruppo']['codice'];
    });
}

// Il modello di scheda: quello scelto nell'articolo (campo modello_scheda, dal pannello) o quello ricavato dai suoi dati.
function modello_scheda(array $a): string
{
    $tipi = array_column($a['opzioni'], 'tipo');
    return $a['modello_scheda'] ?? match (true) {
        (bool) array_intersect($tipi, ['numero', 'elenco', 'testo']) => 'su-misura',
        $tipi !== [] => 'misure',
        (bool) $a['gruppo'] => 'modelli',
        default => 'unico',
    };
}

// I ricambi mostrati in home, nell'ordine scelto. Chi non esiste più o è nascosto salta da solo.
function in_evidenza(int $quanti = 8): array
{
    return array_slice(array_filter(array_map('articolo', catalogo()['in_evidenza'] ?? [])), 0, $quanti);
}

function quanti(int $n): string
{
    return $n === 1 ? '1 articolo' : $n . ' articoli';
}

// La riga sotto il nome: che cosa si può scegliere, oppure il primo dato utile
function in_breve(array $a): string
{
    foreach ($a['opzioni'] as $o) {
        $n = count($o['voci']);
        if ($n > 3) {
            return $n . ' ' . ($o['codice'] === 'diametro' ? 'diametri' : 'modelli') . ' a scelta';
        }
        if ($n) {
            return implode(' · ', array_map('tr', $o['voci']));
        }
        return tr($o['nome']) . ' su misura';
    }
    return $a['dati'] ? tr($a['dati'][0]['nome']) . ': ' . tr($a['dati'][0]['valore']) : '';
}

// Le parole con cui si trova un articolo: nome, misure, modelli e categorie
function parole(array $a): string
{
    $p = [tr($a['nome']), tr($a['descrizione'])];
    foreach ($a['dati'] as $d) {
        $p[] = tr($d['nome']) . ' ' . tr($d['valore']);
    }
    foreach ($a['opzioni'] as $o) {
        $p[] = tr($o['nome']);
        if (count($o['voci']) < 20) {
            $p[] = implode(' ', array_map('tr', $o['voci']));
        }
    }
    foreach ($a['categorie'] as $c) {
        for ($x = categoria($c); $x; $x = $x['padre'] ? categoria($x['padre']) : null) {
            $p[] = tr($x['nome']);
        }
    }
    return implode(' ', $p);
}

// L'elenco leggero che serve ai suggerimenti della ricerca, scaricato solo quando qualcuno inizia a cercare
function indice(): string
{
    $righe = [];
    foreach (articoli() as $a) {
        $c = categoria($a['categorie'][0]);
        $righe[] = [indirizzo_articolo($a), tr($a['nome']), $c ? tr($c['nome']) : '', $a['foto'][0]['file'] ?? '', parole($a)];
    }
    foreach (categorie() as $c) {
        $righe[] = [indirizzo_categoria($c), tr($c['nome']), 'Categoria, ' . quanti(count(articoli_in($c['codice']))), $c['foto']['file'] ?? '', tr($c['nome']) . ' ' . implode(' ', $c['modelli'])];
    }
    return 'window.INDICE=' . json_encode($righe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';';
}

// Documenti da scaricare, facoltativi: "allegati": [{"nome": {"it": "Scheda tecnica"}, "file": "scheda.pdf"}], con i file in assets/allegati/
function allegati(array $a): array
{
    $r = [];
    foreach ($a['allegati'] ?? [] as $x) {
        $file = dirname(__DIR__) . '/assets/allegati/' . basename($x['file']);
        if (!is_file($file)) { continue; }
        $k = max(1, (int) round(filesize($file) / 1024));
        $r[] = ['file' => basename($file), 'nome' => $x['nome'], 'tipo' => strtoupper(pathinfo($file, PATHINFO_EXTENSION)), 'peso' => $k < 1000 ? "$k KB" : number_format($k / 1024, 1, ',', '') . ' MB'];
    }
    return $r;
}

// Clienti per Paese, per il globo in home: dati/clienti.json, [{"paese": {"it": "Italia"}, "lat": 42.8, "lon": 12.5, "clienti": 10}]. Senza numeri veri il file non c'è: il globo compare solo sul sito di prova, con i numeri inventati di dati/clienti-prova.json
function clienti(): array
{
    $file = dirname(__DIR__) . '/dati/' . (clienti_di_prova() ? 'clienti-prova.json' : 'clienti.json');
    $c = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $c = array_filter(is_array($c) ? $c : [], fn($x) => ($x['clienti'] ?? 0) > 0);
    usort($c, fn($a, $b) => $b['clienti'] <=> $a['clienti']);
    return $c;
}

function clienti_di_prova(): bool
{
    return di_prova() && !is_file(dirname(__DIR__) . '/dati/clienti.json');
}
