<?php
/*
 * Il catalogo: unico punto da cui le pagine leggono macchine, categorie e articoli.
 * Oggi legge dati/catalogo.json; con il pannello leggerà il database, senza cambiare le pagine.
 */

function catalogo(): array
{
    static $c = null;
    if ($c === null) {
        $c = json_decode((string) file_get_contents(dirname(__DIR__) . '/dati/catalogo.json'), true);
        if (!is_array($c)) {
            throw new RuntimeException('dati/catalogo.json non è leggibile: ' . json_last_error_msg());
        }
        foreach (['categorie', 'macchine', 'articoli'] as $k) {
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

function macchine(): array
{
    return catalogo()['macchine'];
}

function articoli(): array
{
    return catalogo()['articoli'];
}

function macchina(string $codice): ?array
{
    return macchine()[$codice] ?? null;
}

function articolo(string $codice): ?array
{
    return articoli()[$codice] ?? null;
}

function articoli_di(string $macchina): array
{
    return array_filter(articoli(), function ($a) use ($macchina) {
        return in_array($macchina, $a['macchine'], true);
    });
}

function voci(array $a): array
{
    return array_filter($a['varianti']['voci'] ?? [], function ($v) {
        return $v['visibile'];
    });
}

// La foto della macchina; se manca, quella del suo primo ricambio
function foto_macchina(array $m): ?array
{
    if ($m['foto']) {
        return $m['foto'];
    }
    foreach (articoli_di($m['codice']) as $a) {
        if ($a['foto']) {
            return $a['foto'][0];
        }
    }
    return null;
}

// Le parole con cui si trova un articolo: nome, misure, modelli e macchine
function parole(array $a): string
{
    $p = [tr($a['nome']), tr($a['descrizione'])];
    foreach (voci($a) as $v) {
        $p[] = tr($v['nome']) . ' ' . implode(' ', $v['modelli']);
    }
    foreach ($a['dati'] as $d) {
        $p[] = tr($d['valore']);
    }
    foreach ($a['macchine'] as $c) {
        if ($m = macchina($c)) {
            $p[] = tr($m['nome']) . ' ' . implode(' ', $m['modelli']);
        }
    }
    foreach ($a['origine'] as $o) {
        $p[] = $o['nome'];
    }
    return implode(' ', $p);
}
