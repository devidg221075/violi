<section class="mondo"><div class="largo">
  <div class="testata"><h2>Violi Macchine nel mondo</h2><p>Più grande è la stella, più clienti ci sono.<?= clienti_di_prova() ? ' <small>Numeri di prova.</small>' : '' ?></p></div>
  <div class="tela"><canvas aria-hidden="true"></canvas><div class="nome" hidden></div></div>
  <ul><?php foreach ($clienti as $c) { ?><li><button type="button" aria-pressed="false" data-nome="<?= e(tr($c['paese'])) ?>" data-la="<?= (float) $c['lat'] ?>" data-lo="<?= (float) $c['lon'] ?>" data-q="<?= (int) $c['clienti'] ?>"><?= e(tr($c['paese'])) ?><span><?= (int) $c['clienti'] ?></span></button></li><?php } ?></ul>
</div></section>
<script src="<?= risorsa('mondo.js') ?>" defer></script>
