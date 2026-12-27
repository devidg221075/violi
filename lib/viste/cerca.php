<form class="cerca" action="<?= url('negozio') ?>" method="get" role="search">
  <label for="<?= $id ?>"><?= e($etichetta ?? 'Cerca un ricambio') ?></label>
  <div><input id="<?= $id ?>" name="q" type="search" placeholder="Per esempio: barre 3 m, VM/C20" autocomplete="off" aria-controls="<?= $id ?>-r"><button class="bottone">Cerca</button></div>
  <ul class="suggeriti" id="<?= $id ?>-r" hidden></ul>
</form>
