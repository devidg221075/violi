<div class="largo blocco">
  <?= vista('briciole', ['passi' => [], 'ora' => 'Macchine']) ?>
  <h1>Scegli la tua macchina</h1>
  <?php foreach (categorie() as $c) {
      $gruppo = array_filter(macchine(), function ($m) use ($c) { return $m['categoria'] === $c['codice']; });
      if (!$gruppo) { continue; } ?>
  <h2 class="titoletto"><?= e(tr($c['nome'])) ?></h2>
  <ul class="griglia"><?php foreach ($gruppo as $m) { echo vista('scheda-macchina', ['m' => $m]); } ?></ul>
  <?php } ?>
</div>
