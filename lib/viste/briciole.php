<nav class="briciole" aria-label="Percorso"><a href="<?= url() ?>">Home</a>
<?php foreach ($passi as $p => $nome) { ?> / <a href="<?= url($p) ?>"><?= e($nome) ?></a><?php } ?> / <span aria-current="page"><?= e($ora) ?></span></nav>
