/* Pannello: richieste e risposte, impostazioni, assistente per il nuovo articolo. Nessuna libreria. */
{
const $ = (s, d = document) => d.querySelector(s), $$ = (s, d = document) => [...d.querySelectorAll(s)];
try { localStorage.violiPannello = 1; } catch {}   // le visite di chi lavora al sito non si contano

/* I moduli partono senza lasciare la pagina: se qualcosa non va, quello che è scritto resta */
$$('form[data-invia]').forEach(f => f.addEventListener('submit', async e => {
  e.preventDefault();
  const b = e.submitter || $('button:not([type=button])', f), err = $('[data-errore]', f), t = b.textContent, d = new FormData(f), no = x => { err.textContent = x; err.hidden = false; err.scrollIntoView({ block: 'center' }); };
  const g = d.get('file'); if (g?.size > 10485760) { no('L’allegato supera i 10 MB: scegline uno più leggero.'); return; }
  if (g && !g.size) d.delete('file');
  if (b.name) d.append(b.name, b.value);
  err.hidden = true; b.disabled = true; b.textContent = 'Un momento…';
  try { const r = await fetch(f.action, { method: 'POST', headers: { Accept: 'application/json' }, body: d }), j = await r.json(); if (r.ok) { location.href = j.vai; return; } no(j.errore); }
  catch { no('Il server non risponde. Quello che hai scritto è ancora qui: riprova tra poco.'); }
  b.disabled = false; b.textContent = t;
}));

/* Richieste */
const cr = $('#cerca-r');
cr?.addEventListener('input', () => { const q = cr.value.toLowerCase().split(/\s+/).filter(Boolean); let n = 0; $$('.rich li').forEach(r => { r.hidden = !q.every(p => r.dataset.t.includes(p)); n += !r.hidden; }); $('#vuoto-r').hidden = n > 0; $('.rich').hidden = !n; });
const ri = $('#rispondi');
if (ri) {
  const P = JSON.parse($('#pronte').textContent), { pronta, testo, file } = ri.elements, po = $('#posta'), al = $('.file', po); let messo = testo.value;
  const mostra = () => { $('h3', po).textContent = P[pronta.value][1]; $('[data-testo]', po).textContent = testo.value; const x = file.files[0]; al.hidden = !x; if (x) { $('b', al).textContent = x.name.split('.').pop().toUpperCase().slice(0, 4); $('span', al).textContent = x.name; } };
  pronta.addEventListener('change', () => { if (testo.value === messo || confirm('Sostituire il messaggio che hai scritto?')) testo.value = messo = P[pronta.value][2]; mostra(); });
  testo.addEventListener('input', mostra); file.addEventListener('change', mostra); mostra();
}

/* Clienti nel mondo */
const pa = $('#paesi');
if (pa) { $('#piu-paese').addEventListener('click', () => { pa.append($('#riga-cl').content.cloneNode(true)); $('.riga-cl:last-child select', pa).focus(); }); pa.addEventListener('click', e => { if ('via' in e.target.dataset) { e.target.closest('.riga-cl').remove(); $('#piu-paese').focus(); } }); }

/* Assistente per il nuovo articolo */
const n = $('#nuovo');
if (n) {
  const E = n.elements, passi = $$('[data-passo]', n), segni = $$('.passi li', n), err = $('[data-errore]', n), ava = $('#ava'), ind = $('#ind'), crea = $('#crea'); let qui = 0;
  const vale = i => i !== 2 || E.tipo.value === 'varianti';
  const voci = () => [...new Set(E.misure.value.split('\n').map(x => x.trim()).filter(Boolean))];
  const aggiorna = () => {
    const v = E.tipo.value === 'varianti', m = v ? E.modello.value : '';
    $$('div[data-se]', n).forEach(x => { x.hidden = !v; }); $$('[data-per]', n).forEach(x => { x.hidden = !x.dataset.per.split(' ').includes(m); });
    [...E.modello].forEach(x => { x.required = v; }); E.misure.required = m === 'misure'; E.scelta.required = ['misure', 'su-misura'].includes(m); E.gemello.required = E.voce.required = m === 'modelli';
    const solo = m === 'modelli' && !!E.gemello.value && !E.gemello.selectedOptions[0].dataset.g; $('#voce-altro').hidden = !solo; E.voce_altro.required = solo;
    $('#viste-m').replaceChildren(...voci().map(x => { const s = document.createElement('span'); s.textContent = x; return s; }));
    segni[2].hidden = !v;
  };
  const va = (i, fuoco = true) => {
    qui = i; passi.forEach((p, k) => { p.hidden = k !== i; }); segni.forEach((s, k) => { s.toggleAttribute('data-fatto', k < i); k === i ? s.setAttribute('aria-current', 'step') : s.removeAttribute('aria-current'); });
    ind.hidden = i === 0; ava.hidden = i === passi.length - 1; crea.hidden = !ava.hidden; err.hidden = true;
    if (i === passi.length - 1) {
      const m = E.tipo.value === 'varianti' ? E.modello.value : '', r = [['Nome', E.nome.value], ['Categoria', E.categoria.selectedOptions[0].textContent], ['Tipo', !m ? 'Prodotto semplice' : m === 'misure' ? `${E.scelta.value}: ${voci().join(', ')}` : m === 'su-misura' ? `${E.scelta.value}, scritta dal cliente${E.unita.value ? ' in ' + E.unita.value : ''}` : `Versione «${E.voce.value}» di ${E.gemello.selectedOptions[0].textContent}`], ['Foto', $$('#foto-n figure').length || 'Nessuna, per ora']];
      $('#riepilogo').replaceChildren(...r.map(([a, b]) => { const d = document.createElement('div'), x = document.createElement('dt'), y = document.createElement('dd'); x.textContent = a; y.textContent = b; d.append(x, y); return d; }));
    }
    if (fuoco) { scrollTo({ top: 0, behavior: 'instant' }); (passi[i].querySelector('input:checked') || [...passi[i].querySelectorAll('input,select,textarea,button')].find(x => x.offsetParent) || crea).focus({ preventScroll: true }); }
  };
  const avanti = () => { const campi = [...passi[qui].querySelectorAll('input,select,textarea')]; if (!campi.every(c => c.reportValidity())) return; if (qui === 2 && E.modello.value === 'misure' && !voci().length) { E.misure.value = ''; E.misure.reportValidity(); return; } let i = qui + 1; if (!vale(i)) i++; va(i); };
  ava.addEventListener('click', avanti); ind.addEventListener('click', () => { let i = qui - 1; if (!vale(i)) i--; va(i); });
  n.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('input') && qui < passi.length - 1) { e.preventDefault(); avanti(); } });
  n.addEventListener('input', aggiorna); n.addEventListener('change', aggiorna);
  $('#piu-foto').addEventListener('click', () => { const i = document.createElement('input'); i.type = 'file'; i.multiple = true; i.accept = 'image/jpeg,image/png,image/webp'; i.onchange = async () => { const p = $('#piu-foto'); ava.disabled = true; for (const f of i.files) { p.textContent = 'Carico…'; const d = new FormData(); d.append('file', f); try { const r = await fetch(`${document.body.dataset.base}/foto`, { method: 'POST', headers: { Accept: 'application/json' }, body: d }), j = await r.json(); if (!r.ok) throw new Error(j.errore); const g = document.createElement('figure'), im = new Image(), h = document.createElement('input'), v = document.createElement('div'), b = document.createElement('button'); im.src = n.dataset.foto + j.file; im.alt = ''; h.type = 'hidden'; h.name = 'foto[]'; h.value = j.file; b.type = 'button'; b.textContent = '✕'; b.setAttribute('aria-label', 'Togli questa foto'); b.onclick = () => { g.remove(); p.focus(); }; v.append(b); g.append(im, h, v); p.before(g); err.hidden = true; } catch (x) { err.textContent = x instanceof TypeError ? 'Il server non risponde. Riprova.' : x.message; err.hidden = false; } } p.textContent = 'Aggiungi foto'; ava.disabled = false; }; i.click(); });
  $('.passi', n).hidden = false; aggiorna(); va(0, false);
}
}
