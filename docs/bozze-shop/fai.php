<?php /* Aggiunge all'anteprima le bozze dello shop: php strumenti/esporta.php CARTELLA && php docs/bozze-shop/fai.php CARTELLA */
require dirname(__DIR__, 2) . '/lib/base.php';
$dove = rtrim($argv[1], '/'); Contesto::$file = 'index.html'; Contesto::$radice = '../'; Contesto::$percorso = 'negozio';
preg_match("#const PONTE = '(.*?)';#s", file_get_contents(dirname(__DIR__, 2) . '/strumenti/esporta.php'), $m);
$barra = function (string $qui): string {
    $x = '<style>.proposte{position:fixed;left:50%;bottom:16px;transform:translateX(-50%);z-index:20;background:#1d2420;color:#fff;border-radius:30px;padding:6px 8px 6px 18px;display:flex;align-items:center;font-size:15px;white-space:nowrap;box-shadow:0 8px 24px #0006}.proposte a{color:#fff;text-decoration:none;padding:9px 15px;border-radius:30px}.proposte a[aria-current]{background:#c29536;color:#1d1400;font-weight:600}</style><nav class="proposte" aria-label="Bozze dello shop">Shop:';
    foreach (['Attuale' => 'negozio', '1' => 'shop-1', '2' => 'shop-2', '3' => 'shop-3'] as $l => $u) { $x .= '<a href="../' . $u . '/index.html"' . ((string) $l === $qui ? ' aria-current="page"' : '') . '>' . $l . '</a>'; }
    return $x . '</nav></body>';
};
$f = "$dove/negozio/index.html"; file_put_contents($f, str_replace('</body>', $barra('Attuale'), file_get_contents($f)));
foreach ([1, 2, 3] as $tipo) {
    $contenuto = (static function (int $tipo) { ob_start(); require __DIR__ . '/shop.php'; return ob_get_clean(); })($tipo);
    $dati = ['contenuto' => $contenuto, 'titolo' => "Bozza shop $tipo", 'descrizione' => '', 'vista' => 'negozio', 'stato' => 200];
    @mkdir("$dove/shop-$tipo"); file_put_contents("$dove/shop-$tipo/index.html", str_replace('</body>', $m[1] . $barra((string) $tipo), vista('cornice', $dati)));
}
