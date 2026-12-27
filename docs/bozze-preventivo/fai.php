<?php /* Aggiunge all'anteprima le bozze del preventivo, con tre articoli d'esempio se è vuoto: php docs/bozze-preventivo/fai.php CARTELLA */
require dirname(__DIR__, 2) . '/lib/base.php';
$dove = rtrim($argv[1], '/'); Contesto::$file = 'index.html'; Contesto::$radice = '../';
preg_match("/const CHIAVE = '([\\w-]+)'/", file_get_contents(dirname(__DIR__, 2) . '/assets/sito.js'), $m) || exit("Chiave non trovata\n");
$voce = fn($c, $s, $q, $n = '') => ['articolo' => $c, 'nome' => tr(articolo($c)['nome']), 'scelte' => $s, 'unita' => 'pezzi', 'foto' => articolo($c)['foto'][0]['file'], 'quantita' => $q, 'nota' => $n];
$esempio = json_encode([$voce('filiere-in-diamante', [['Diametro filiere in diamante', '0,15 mm']], 2), $voce('bobine-in-titanio', [['Diametro flange', '140 mm'], ['Diametro nucleo centrale', '72 mm'], ['Lunghezza della bobina', '100,5 mm']], 1), $voce('cesoia-vmc10', [], 4)], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
$prima = "<script>try{const k='{$m[1]}';if(!JSON.parse(localStorage.getItem(k)||'[]').length)localStorage.setItem(k,JSON.stringify($esempio))}catch{}</script>";
$barra = function (string $qui): string { $x = '<style>.proposte{position:fixed;left:50%;bottom:10px;transform:translateX(-50%);z-index:20;background:#1d2420;color:#fff;border-radius:30px;padding:3px 12px;display:flex;align-items:center;font-size:15px;white-space:nowrap}.proposte a{color:#fff;text-decoration:none;padding:7px 11px;border-radius:30px}.proposte a[aria-current]{background:#c29536;color:#1d1400;font-weight:600}</style><nav class="proposte" aria-label="Bozze del preventivo">Preventivo:'; foreach (['Attuale' => 'richiedi-preventivo', 'A' => 'preventivo-1', 'B' => 'preventivo-2', 'C' => 'preventivo-3'] as $l => $u) { $x .= '<a href="../' . $u . '/index.html"' . ($l === $qui ? ' aria-current="page"' : '') . '>' . $l . '</a>'; } return $x . '</nav></body>'; };
Contesto::$percorso = 'richiedi-preventivo';
$f = "$dove/richiedi-preventivo/index.html"; file_put_contents($f, str_replace(['</head>', '</body>'], [$prima . '</head>', $barra('Attuale')], file_get_contents($f)));
foreach ([1, 2, 3] as $tipo) {
    $contenuto = (static function (int $tipo) { ob_start(); require __DIR__ . '/preventivo.php'; return ob_get_clean(); })($tipo);
    @mkdir("$dove/preventivo-$tipo"); file_put_contents("$dove/preventivo-$tipo/index.html", str_replace(['</head>', '</body>'], [$prima . '</head>', $barra(chr(64 + $tipo))], vista('cornice', ['contenuto' => $contenuto, 'titolo' => "Bozza preventivo $tipo", 'descrizione' => '', 'vista' => 'preventivo', 'stato' => 200])));
}
