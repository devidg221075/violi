<?php
/* Scrive il sito come pagine ferme, per mostrarlo in anteprima: php strumenti/esporta.php CARTELLA */
require dirname(__DIR__) . '/lib/base.php';
$dove = rtrim($argv[1] ?? '', '/');
if ($dove === '') {
    exit("Indica la cartella in cui scrivere l'anteprima.\n");
}
Contesto::$file = 'index.html';
// Nell'anteprima i moduli non si inviano: la ricerca della home passa la parola alla pagina dei ricambi in un altro modo
const PONTE = '<script>{const c=document.querySelector(".cerca"),k="anteprima-cerca";c?.addEventListener("submit",e=>{e.preventDefault();try{sessionStorage.setItem(k,c.elements.q.value)}catch{}location.href=c.getAttribute("action")});addEventListener("DOMContentLoaded",()=>{const q=document.querySelector("#f-q");try{const v=sessionStorage.getItem(k);if(q&&v){q.value=v;q.dispatchEvent(new Event("input",{bubbles:true}));sessionStorage.removeItem(k)}}catch{}})}</script>';
$pagine = ['', 'macchine', 'ricambi', 'preventivo', 'azienda', 'contatti'];
foreach (macchine() as $m) { $pagine[] = 'macchine/' . $m['codice']; }
foreach (categorie() as $c) { if (articoli_in($c['codice'])) { $pagine[] = 'ricambi/' . $c['codice']; } }
foreach (articoli() as $a) { $pagine[] = 'ricambi/' . $a['codice']; }
$foto = [];
foreach ($pagine as $p) {
    $r = pagina($p);
    if ($r['stato'] !== 200) { exit("Errore nella pagina $p\n"); }
    @mkdir("$dove/$p", 0777, true);
    file_put_contents("$dove/" . ($p === '' ? '' : "$p/") . 'index.html', str_replace('</body>', PONTE . '</body>', $r['html']));
    preg_match_all('#assets/([\w./-]+)#', $r['html'], $x);
    $foto = array_merge($foto, $x[1]);
}
foreach (glob(dirname(__DIR__) . '/assets/caratteri/*.woff2') as $c) { $foto[] = 'caratteri/' . basename($c); }
foreach (array_unique($foto) as $f) {
    @mkdir(dirname("$dove/assets/$f"), 0777, true);
    copy(dirname(__DIR__) . "/assets/$f", "$dove/assets/$f");
}
echo count($pagine), " pagine, ", count(array_unique($foto)), " file\n";
