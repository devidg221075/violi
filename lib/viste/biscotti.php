<?php /* Scelte sui cookie secondo le linee guida del Garante del 10 giugno 2021: X che rifiuta, comandi di pari peso, niente acceso in partenza. La logica è in sito.js */ ?>
<section class="biscotti" id="biscotti" aria-labelledby="b-titolo" tabindex="-1" hidden>
  <button type="button" class="chiudi" data-cookie="no" aria-label="Chiudi e continua senza accettare">✕</button>
  <h2 id="b-titolo">Le tue scelte sui cookie</h2>
  <p>Usiamo strumenti tecnici che servono al sito e, solo se accetti, la mappa di Google, che può usare cookie suoi. Se rifiuti o chiudi con la ✕ restano solo quelli tecnici. Puoi cambiare idea in fondo a ogni pagina. <a href="<?= url('cookie-policy') ?>">Cookie policy</a> e <a href="<?= url('privacy-policy') ?>">privacy policy</a>.</p>
  <div class="scelte-b" hidden>
    <label><input type="checkbox" checked disabled><span><strong>Tecnici</strong> Lista del preventivo, sicurezza e queste scelte. Sempre attivi.</span></label>
    <label><input type="checkbox" id="b-mappe"><span><strong>Mappa di Google</strong> Si carica da sola nella pagina Contatti.</span></label>
  </div>
  <div class="tasti-b"><button type="button" data-cookie="no">Rifiuta</button><button type="button" data-cookie="scegli" aria-expanded="false">Scegli</button><button type="button" data-cookie="salva" hidden>Salva le scelte</button><button type="button" data-cookie="si">Accetta</button></div>
</section>
