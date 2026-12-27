<?php /* Aggiunge all'anteprima le bozze della scheda: php strumenti/esporta.php CARTELLA && php docs/bozze-articolo/fai.php CARTELLA */
require dirname(__DIR__, 2) . '/lib/base.php';
$dove = rtrim($argv[1], '/'); Contesto::$file = 'index.html'; Contesto::$radice = '../../';
$esempi = ['filiere-in-diamante' => 'A misure', 'bobine-in-titanio' => 'Su misura', 'cesoia-vmc10' => 'A modelli', 'filtro-assoluto' => 'Pezzo unico'];
$barra = function (string $qui, string $art) use ($esempi): string {
    $x = '<style>.proposte{position:fixed;left:50%;top:0;transform:translateX(-50%);z-index:20;background:#1d2420;color:#fff;border-radius:0 0 14px 14px;padding:3px 10px;display:flex;flex-wrap:wrap;justify-content:center;align-items:center;font-size:15px;width:max-content;max-width:100%}.proposte a{color:#fff;text-decoration:none;padding:7px 10px;border-radius:30px}.proposte a[aria-current]{background:#c29536;color:#1d1400;font-weight:600}.proposte i{width:14px}</style><nav class="proposte" aria-label="Bozze della scheda">Scheda:';
    foreach (['Attuale' => 'prodotto', 'A' => 'scheda-1', 'B' => 'scheda-2', 'C' => 'scheda-3', 'D' => 'scheda-4'] as $l => $u) { $x .= '<a href="../../' . $u . '/' . $art . '/index.html"' . ((string) $l === $qui ? ' aria-current="page"' : '') . '>' . $l . '</a>'; }
    $x .= '<i></i>Esempio:'; $cart = $qui === 'Attuale' ? 'prodotto' : 'scheda-' . (ord($qui) - 64);
    foreach ($esempi as $c => $n) { $x .= '<a href="../../' . $cart . '/' . $c . '/index.html"' . ($c === $art ? ' aria-current="page"' : '') . '>' . $n . '</a>'; }
    return $x . '</nav></body>';
};
$tutti = in_array('--tutti', $argv, true) ? array_fill_keys(array_keys(articoli()), '') : $esempi;   // per le prove
foreach ($tutti as $c => $n) {
    $f = "$dove/prodotto/$c/index.html"; file_put_contents($f, str_replace('</body>', $barra('Attuale', $c), file_get_contents($f)));
    foreach ([1, 2, 3, 4] as $tipo) {
        $a = articolo($c); Contesto::$percorso = indirizzo_articolo($a);
        $contenuto = (static function (int $tipo, array $a) { ob_start(); require __DIR__ . '/articolo.php'; return ob_get_clean(); })($tipo, $a);
        @mkdir("$dove/scheda-$tipo/$c", 0777, true);
        file_put_contents("$dove/scheda-$tipo/$c/index.html", str_replace('</body>', $barra(chr(64 + $tipo), $c), vista('cornice', ['contenuto' => $contenuto, 'titolo' => "Bozza scheda $tipo", 'descrizione' => '', 'vista' => 'articolo', 'stato' => 200])));
    }
}
