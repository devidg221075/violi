/* Installazione guidata: un passo alla volta. Senza JavaScript i due passi si vedono insieme e funzionano lo stesso. */
{
const f = document.querySelector('#installa'), passi = [...f.querySelectorAll('[data-passo]')], segni = [...document.querySelectorAll('.passi li')], err = document.querySelector('#errore'), av = f.querySelector('#avanti');
const va = (n, fuoco = true) => { passi.forEach((p, i) => { p.hidden = i !== n; }); segni.forEach((s, i) => { s.toggleAttribute('data-fatto', i < n); i === n ? s.setAttribute('aria-current', 'step') : s.removeAttribute('aria-current'); }); if (fuoco) passi[n].querySelector('input').focus(); };
const dice = t => { err.textContent = t; err.hidden = !t; if (t) err.scrollIntoView({ block: 'nearest' }); };
const collega = async () => {
  if (![...passi[0].querySelectorAll('input')].every(i => i.reportValidity())) return;
  av.disabled = true; av.textContent = 'Provo il collegamento…'; dice('');
  try { const r = await fetch(f.action, { method: 'POST', headers: { Accept: 'application/json' }, body: new FormData(f) }), j = await r.json(); if (r.ok) va(1); else dice(j.errore); }
  catch { dice('Il server non ha risposto. Riprova.'); }
  av.disabled = false; av.textContent = 'Collega e continua';
};
av.hidden = f.querySelector('#indietro').hidden = false;
av.addEventListener('click', collega); f.querySelector('#indietro').addEventListener('click', () => { dice(''); va(0); });
passi[0].addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input')) { e.preventDefault(); collega(); } });
f.addEventListener('submit', () => { const b = f.querySelector('#fine'); b.disabled = true; b.textContent = 'Installo…'; });
addEventListener('pageshow', () => { const b = f.querySelector('#fine'); b.disabled = false; b.textContent = 'Installa ed entra'; });
va(0, false);
}
