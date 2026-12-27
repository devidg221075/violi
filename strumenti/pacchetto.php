<?php
/* Prepara lo zip da caricare sul sito, con i soli file che servono: php strumenti/pacchetto.php FILE.zip [--primo] [--link=CODICE] [--aggiorna]
 * Con --aggiorna manca l'installazione guidata: per i siti dove il pannello è già installato.
 * L'hosting scrive nel .htaccess principale la versione di PHP scelta: per questo lo zip normale non lo contiene.
 * Con --primo c'è anche lui: solo per la prima installazione, poi si reimposta PHP dal pannello dell'hosting. */
require dirname(__DIR__) . '/lib/base.php';
$zip = $argv[1] ?? '';
if ($zip === '') {
    exit("Indica il nome dello zip da creare.\n");
}
if (is_file(dirname(__DIR__) . '/dati/pubblicato.json')) { exit("C'è dati/pubblicato.json, delle prove del pannello: toglilo prima.\n"); }
$radice = dirname(__DIR__);
Contesto::$base = '/';
$usati = [];
$testi = [indice(), (string) file_get_contents("$radice/assets/sito.js")];
foreach (indirizzi() as $p) {
    $r = pagina($p);
    if ($r['stato'] !== 200) { exit("Errore nella pagina $p\n"); }
    $testi[] = $r['html'];
}
foreach ($testi as $t) {
    preg_match_all('#assets/([\w./-]+\.\w+)#', $t, $x);
    $usati = array_merge($usati, $x[1]);
}
foreach (articoli() as $a) { foreach ($a['foto'] as $f) { $usati[] = 'foto/' . $f['file']; } }
foreach (glob("$radice/assets/caratteri/*") as $c) { $usati[] = 'caratteri/' . basename($c); }
foreach (glob("$radice/assets/icone/*") as $i) { $usati[] = 'icone/' . basename($i); }
$file = array_map(fn($f) => 'assets/' . $f, array_unique($usati));
if (in_array('--primo', $argv, true)) { $file[] = '.htaccess'; }
array_push($file, 'index.php', 'favicon.ico', 'dati/.htaccess', 'dati/catalogo.json', 'dati/mancanti.json', 'dati/clienti-prova.json', 'assets/pannello.css', 'assets/pannello.js', 'assets/installa.js', 'assets/gestione.js', 'assets/mondo.js', 'assets/violi-logo-web-bianco.svg', 'dati/impostazioni.esempio.php', 'lib/.htaccess', 'assets/email/testata.jpg', 'assets/caratteri/.htaccess');
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$radice/lib", FilesystemIterator::SKIP_DOTS)) as $f) {
    if ($f->getExtension() === 'php') { $file[] = substr($f->getPathname(), strlen($radice) + 1); }
}
@unlink($zip);
$z = new ZipArchive();
if ($z->open($zip, ZipArchive::CREATE) !== true) { exit("Non riesco a creare $zip\n"); }
if (is_file("$radice/dati/clienti.json")) { $file[] = 'dati/clienti.json'; }
sort($file);
foreach (array_unique($file) as $f) {
    if (!is_file("$radice/$f")) { exit("Manca il file $f\n"); }
    $z->addFile("$radice/$f", $f);
}
// Il link segreto dell'installazione guidata: nello zip c'è solo la sua impronta. A pannello installato non serve più
if (!in_array('--aggiorna', $argv, true)) {
    $k = preg_match('/--link=([0-9a-f]{32})/', implode(' ', $argv), $m) ? $m[1] : bin2hex(random_bytes(16));   // --link=… tiene buono il link già dato
    $z->addFromString('dati/installa.php', "<?php return '" . hash('sha256', $k) . "';\n");
    echo 'Installazione: https://', SITO_DI_PROVA, "/pannello?k=$k\n";
}
$z->close();
echo count(array_unique($file)), ' file, ', round(filesize($zip) / 1048576, 1), " MB\n";
