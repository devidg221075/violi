<?php require_once __DIR__ . '/comune.php'; echo stile(), testata(); ?>
<style>
.duo{display:grid;grid-template-columns:350px minmax(0,1fr);gap:34px;align-items:start}.duo h2{font-size:27px;margin:0 0 14px}
.fis{border:1px solid var(--riga);border-radius:4px;overflow:hidden}.fis details+details{border-top:1px solid var(--riga)}.fis summary{display:grid;grid-template-columns:74px minmax(0,1fr) auto;gap:14px;align-items:center;min-height:58px;padding-right:14px;cursor:pointer;list-style:none;line-height:1.2;text-transform:uppercase;color:var(--oro-testo);font-size:16px}.fis summary::-webkit-details-marker{display:none}
.fis summary img{width:74px;height:58px;object-fit:cover}.fis summary::after{content:"";width:8px;height:8px;border:solid var(--verde);border-width:0 2px 2px 0;transform:rotate(45deg) translate(-2px,-2px)}.fis details[open]>summary{background:var(--verde);color:#fff}.fis details[open]>summary::after{border-color:#fff;transform:rotate(225deg)}.fis summary:hover{background:var(--grigio)}
.fis ul{background:var(--grigio);padding:8px 14px 10px 88px}.fis ul a{display:block;padding:5px 0;text-decoration:none;line-height:1.3}.fis ul a:hover{text-decoration:underline}
.duo .vetrina{grid-template-columns:repeat(3,minmax(0,1fr))}.duo .vetrina .foto{aspect-ratio:16/9}
@media(max-width:950px){.duo{grid-template-columns:1fr;gap:26px}}@media(max-width:700px){.duo .testo-sez{flex-wrap:wrap;gap:4px 16px}.duo .vetrina{grid-template-columns:1fr 1fr}}
</style>
<section class="largo sez"><div class="duo"><div><h2>Scegli la lavorazione</h2><div class="fis"><?php foreach (sottocategorie() as $i => $c) { ?><details name="lav"<?= $c['codice'] === 'per-tubo' ? ' open' : '' ?>><summary><?= immagine($c['foto'], '', true) ?><span><?= e(tr($c['nome'])) ?></span></summary><ul><?php foreach (sottocategorie($c['codice']) as $s) { ?><li><a href="<?= url(indirizzo_categoria($s)) ?>"><?= e(tr($s['nome'])) ?></a></li><?php } ?><li><a href="<?= url(indirizzo_categoria($c)) ?>"><strong>Vedi tutto</strong></a></li></ul></details><?php } ?></div></div>
<div><div class="testo-sez" style="margin-bottom:14px"><h2 style="margin:0">I ricambi più richiesti</h2><a href="<?= url('negozio') ?>">Tutti i 49 articoli</a></div><ul class="vetrina"><?= richiesti(9) ?></ul></div></div></section>
<?= passi() ?>
