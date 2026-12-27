/* Pannello: elenco del catalogo, modifica dell'articolo, articoli mancanti. Nessuna libreria. */
{
const $ = (s, d = document) => d.querySelector(s), $$ = (s, d = document) => [...d.querySelectorAll(s)];
const base = document.body.dataset.base, h = t => String(t ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const dice = t => { const a = $('.avviso'); a.textContent = t; a.hidden = false; clearTimeout(dice.t); dice.t = setTimeout(() => a.hidden = true, 3500); };
const manda = async (dove, dati) => {
  const file = dati instanceof FormData; let r, j;
  try { r = await fetch(`${base}/${dove}`, { method: 'POST', headers: { Accept: 'application/json', ...(file ? {} : { 'Content-Type': 'application/json' }) }, body: file ? dati : JSON.stringify(dati) }); j = await r.json(); } catch { throw new Error('Il server non risponde. Controlla la connessione e riprova.'); }
  if (!r.ok) throw new Error(j.errore || 'Qualcosa non ha funzionato. Riprova.');
  return j;
};

/* ---------- Elenco ---------- */
const elenco = $('.elenco[data-vista]');
if (elenco) {
  const righe = () => [...elenco.children], cerca = $('#cerca'), fc = $('#fc'), fd = $('#fd');
  const filtra = () => { const q = cerca.value.toLowerCase().split(/\s+/).filter(Boolean), c = fc.value ? fc.value.split(' ') : null; let n = 0; righe().forEach(r => { const d = r.dataset, si = q.every(p => d.t.includes(p)) && (!c || d.k.split(' ').some(k => c.includes(k))) && (!fd.checked || +d.d > 0); r.hidden = !si; n += si; }); $('#vuoto').hidden = n > 0; };
  [cerca, fc, fd].forEach(x => x.addEventListener('input', filtra)); filtra();
  elenco.addEventListener('change', async e => {
    const t = e.target; if (!('stato' in t.dataset)) return;
    const r = t.closest('li'); t.disabled = true;
    try { await manda('stato', { codice: r.dataset.c, visibile: t.checked }); const q = k => $(`[data-conta="${k}"]`), d = t.checked ? 1 : -1; q('').textContent = +q('').textContent + d; q('sospesi').textContent = +q('sospesi').textContent - d; t.nextElementSibling.textContent = t.checked ? 'Pubblicato' : 'Sospeso'; dice(t.checked ? 'Di nuovo sul sito' : 'Sospeso: non si vede più sul sito'); }
    catch (x) { t.checked = !t.checked; dice(x.message); }
    t.disabled = false;
  });
}

/* ---------- Ordine: frecce o trascinamento ----------
   La riga si muove subito, il server riceve un comando alla volta. Se dice di no, torna tutto com'era. */
$$('[data-ordine]').forEach(l => {
  const visibili = () => [...l.children].filter(x => !x.hidden); let coda = Promise.resolve(), salvati = [...l.children];
  const salva = r => {
    const v = [...l.children], i = v.indexOf(r), dopo = i > 0, vicino = v[dopo ? i - 1 : 1];
    coda = coda.then(async () => { try { await manda('sposta', { codice: r.dataset.c, vicino: vicino.dataset.c, dopo, categoria: l.dataset.ordine }); salvati = v; dice('Ordine salvato'); } catch (x) { l.append(...salvati); dice(x.message); } });
  };
  l.addEventListener('click', e => {
    const b = e.target.closest('.muovi button'); if (!b) return;
    const r = b.closest('li'), v = visibili(), giu = 'giu' in b.dataset, a = v[v.indexOf(r) + (giu ? 1 : -1)]; if (!a) return;
    a[giu ? 'after' : 'before'](r); b.focus(); salva(r);
  });
  l.addEventListener('pointerdown', e => {
    const p = e.target.closest('[data-presa]'); if (!p || e.button) return;
    e.preventDefault(); p.setPointerCapture(e.pointerId);
    const r = p.closest('li'), prima = [...l.children]; let y = e.clientY, giro;
    r.classList.add('preso');
    const passo = () => {
      if (y < 70) scrollBy(0, -9); else if (y > innerHeight - 70) scrollBy(0, 9);
      const v = visibili(), i = v.indexOf(r), su = v[i - 1], giu = v[i + 1], meta = x => { const q = x.getBoundingClientRect(); return q.top + q.height / 2; };
      // Si muovono le righe vicine: spostando quella presa il browser lascerebbe la presa
      if (su && y < meta(su)) r.after(su); else if (giu && y > meta(giu)) r.before(giu);
      giro = requestAnimationFrame(passo);
    };
    const muove = e => y = e.clientY, fine = e => {
      cancelAnimationFrame(giro); r.classList.remove('preso'); ['pointermove', 'pointerup', 'pointercancel'].forEach(k => p.removeEventListener(k, k === 'pointermove' ? muove : fine));
      if (e.type === 'pointercancel') l.append(...prima); else if (prima.indexOf(r) !== [...l.children].indexOf(r)) salva(r);
    };
    p.addEventListener('pointermove', muove); p.addEventListener('pointerup', fine); p.addEventListener('pointercancel', fine); passo();
  });
});
$$('[data-vai]').forEach(s => s.addEventListener('change', () => location.href = s.value));
$$('[data-esito]').forEach(s => { let era = s.value; s.addEventListener('change', async () => { try { await manda('esito', { nome: s.dataset.esito, esito: +s.value }); const c = $('[data-conta=mancanti]'); c.textContent = +c.textContent + (s.value === '0') - (era === '0'); era = s.value; s.closest('li').classList.toggle('fatto', era !== '0'); dice('Salvato'); } catch (x) { s.value = era; dice(x.message); } }); });
$$('[data-chiedi]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.chiedi)) e.preventDefault(); }));

/* ---------- Modifica dell'articolo ----------
   «a» è l'articolo com'è nel catalogo. Ogni campo dice con data-p dove scrive; i pulsanti con data-az che cosa fanno. */
if ($('#dati')) {
  const D = JSON.parse($('#dati').textContent), a = D.a, ed = $('#editor'); let modello = D.modello, versione = D.versione, sporco = false;
  a.allegati ||= [];
  const TIPI = { scelta: 'Pulsanti, si tocca la misura', elenco: 'Elenco a discesa', numero: 'Numero scritto dal cliente', testo: 'Testo scritto dal cliente' };
  const UNITA = [...new Set(['pezzi', 'set', 'm²', 'kg', a.unita])];
  const cambiato = () => { sporco = true; $('.salva span').textContent = 'Modifiche non salvate'; };
  const campo = (p, v, et) => `<input data-p="${p}" value="${h(v)}" aria-label="${h(et)}">`;
  const spunta = (p, v, t) => `<label class="inter"><input type="checkbox" role="switch" data-p="${p}"${v ? ' checked' : ''}>${t}</label>`;
  const via = (az, et) => `<button type="button" data-az="${az}" aria-label="${h(et)}">✕</button>`;
  const opzione = (o, i) => { const el = ['scelta', 'elenco'].includes(o.tipo); return `<div class="opz"><div class="campi"><label>Nome<input data-p="opzioni.${i}.nome.it" value="${h(o.nome.it)}"></label><label>Come si sceglie<select data-p="opzioni.${i}.tipo" data-rifai>${Object.entries(TIPI).map(([k, t]) => `<option value="${k}"${k === o.tipo ? ' selected' : ''}>${t}</option>`).join('')}</select></label></div>
${el ? `<div class="voci">${o.voci.map((v, j) => `<span>${h(v.it)}${via(`voce-via.${i}.${j}`, `Togli ${v.it}`)}</span>`).join('')}<input data-nuova="${i}" placeholder="Nuova misura" aria-label="Nuova misura, poi Invio"><button type="button" class="bt" data-az="voce.${i}">Aggiungi</button></div>` : `<label>Unità di misura<input data-p="opzioni.${i}.unita" value="${h(o.unita)}" placeholder="Per esempio: mm"></label>`}
${o.tipo === 'scelta' ? spunta(`opzioni.${i}.multipla`, o.multipla, 'Se ne può scegliere più di una') + spunta(`opzioni.${i}.separa`, o.separa, 'Quantità separata per ogni misura') + `<label>Risposta libera, facoltativa<input data-p="opzioni.${i}.altra.it" value="${h(o.altra?.it)}" placeholder="Per esempio: Altro diametro"></label>` : ''}
${spunta(`opzioni.${i}.obbligatoria`, o.obbligatoria, 'Obbligatoria')}<button type="button" class="bt" data-az="opzione-via.${i}">Togli questa scelta</button></div>`; };
  const disegna = () => {
    const att = document.activeElement, tiene = att?.dataset?.p ? `[data-p="${CSS.escape(att.dataset.p)}"]` : att?.dataset?.nuova ? `[data-nuova="${att.dataset.nuova}"]` : att?.dataset?.az ? `[data-az="${CSS.escape(att.dataset.az)}"]` : '', y = scrollY;
    ed.innerHTML = `<section class="sez${a.da_verificare.length ? ' att' : ''}"><h3>Da verificare con il cliente <small>si vede solo qui</small></h3>${a.da_verificare.map((v, i) => `<div class="riga-doc"><textarea data-p="da_verificare.${i}" rows="2" aria-label="Dubbio">${h(v)}</textarea><button type="button" class="bt" data-az="togli.da_verificare.${i}">Risolto</button></div>`).join('')}<button type="button" class="bt" data-az="dubbio">Aggiungi un dubbio</button></section>
<section class="sez"><h3>Nome e descrizione</h3><label>Nome<input data-p="nome.it" value="${h(a.nome.it)}" maxlength="200"></label><label>Descrizione<textarea data-p="descrizione.it" rows="5">${h(a.descrizione.it)}</textarea></label></section>
<section class="sez"><h3>Foto <small>la prima è quella principale</small></h3><div class="foto-l">${a.foto.map((f, i) => `<figure><img src="${h(D.foto + f.file)}" alt="Foto ${i + 1}"><div><button type="button" data-az="foto-prima.${i}" aria-label="Sposta prima la foto ${i + 1}"${i ? '' : ' disabled'}>←</button><button type="button" data-az="foto-dopo.${i}" aria-label="Sposta dopo la foto ${i + 1}"${i < a.foto.length - 1 ? '' : ' disabled'}>→</button>${via(`togli.foto.${i}`, `Togli la foto ${i + 1}`)}</div></figure>`).join('')}<button type="button" class="piu" data-az="carica.foto">Aggiungi foto</button></div></section>
<section class="sez"><h3>Dove si trova <small>può stare in più categorie</small></h3><div class="gruppi">${Object.entries(D.albero).map(([c, [n, s]]) => `<fieldset><legend>${h(n)}</legend>${[...(a.categorie.includes(c) || !Object.keys(s).length ? [[c, 'Direttamente qui']] : []), ...Object.entries(s)].map(([k, t]) => `<label><input type="checkbox" data-cat="${k}"${a.categorie.includes(k) ? ' checked' : ''}>${h(t)}</label>`).join('')}</fieldset>`).join('')}</div></section>
<section class="sez"><h3>Modello di scheda</h3><div class="scelte">${Object.entries(D.modelli).map(([k, [n, d]]) => `<label><input type="radio" name="modello" value="${k}"${k === modello ? ' checked' : ''}><strong>${n}</strong><small>${d}</small></label>`).join('')}</div></section>
<section class="sez"><h3>Misure e scelte</h3>${a.opzioni.map(opzione).join('')}<button type="button" class="bt" data-az="opzione">Aggiungi una scelta</button></section>
<section class="sez"><h3>Articoli gemelli <small>uguali, in un’altra misura o versione</small></h3>${a.gruppo ? `<div class="campi"><label>Gruppo<input data-p="gruppo.codice" list="gruppi" value="${h(a.gruppo.codice)}"></label><label>Che cosa cambia<input data-p="gruppo.etichetta.it" value="${h(a.gruppo.etichetta.it)}" placeholder="Per esempio: Versione"></label></div><datalist id="gruppi">${Object.entries(D.gruppi).map(([k, g]) => `<option value="${h(k)}">${h(g.n.join(', '))}</option>`).join('')}</datalist><label>In questo articolo<input data-p="gruppo.voce.it" value="${h(a.gruppo.voce.it)}" placeholder="Per esempio: 6 gole"></label><div class="tasti"><button type="button" class="bt" data-az="gruppo-via">Togli dal gruppo</button></div>` : '<button type="button" class="bt" data-az="gruppo">Collega ad articoli gemelli</button>'}</section>
<section class="sez"><h3>Dati tecnici</h3>${a.dati.map((d, i) => `<div class="coppia">${campo(`dati.${i}.nome.it`, d.nome.it, 'Nome del dato')}${campo(`dati.${i}.valore.it`, d.valore.it, 'Valore')}${via(`togli.dati.${i}`, `Togli ${d.nome.it}`)}</div>`).join('')}<button type="button" class="bt" data-az="dato">Aggiungi un dato</button></section>
<section class="sez"><h3>Documenti <small>PDF da scaricare nella scheda</small></h3>${a.allegati.map((d, i) => `<div class="riga-doc">${campo(`allegati.${i}.nome.it`, d.nome.it, 'Nome del documento')}<a class="bt" href="${h(D.doc + d.file)}" target="_blank" rel="noopener">Apri</a><button type="button" class="bt" data-az="togli.allegati.${i}">Togli</button></div>`).join('')}<button type="button" class="bt" data-az="carica.documento">Aggiungi un documento</button></section>
<section class="sez"><h3>Fornitura</h3><label>Si vende a<select data-p="unita">${UNITA.map(u => `<option${u === a.unita ? ' selected' : ''}>${h(u)}</option>`).join('')}</select></label><br>${a.condizioni.map((c, i) => `<div class="riga-doc">${campo(`condizioni.${i}.it`, c.it, 'Condizione')}<button type="button" class="bt" data-az="togli.condizioni.${i}">Togli</button></div>`).join('')}<button type="button" class="bt" data-az="condizione">Aggiungi una condizione</button></section>`;
    scrollTo({ top: y, behavior: 'instant' }); if (tiene) $(tiene, ed)?.focus({ preventScroll: true });
  };
  const scrivi = (p, v) => { const c = p.split('.'), u = c.pop(); let o = a; for (const k of c) o = o[k] ??= {}; o[u] = v; };
  document.addEventListener('input', e => {
    const t = e.target, p = t.dataset.p; if (!p) return;
    scrivi(p, t.type === 'checkbox' ? t.checked : t.value); cambiato();
    if (p === 'nome.it') $('#titolo').textContent = t.value;
    if ('rifai' in t.dataset) disegna();
  });
  document.addEventListener('change', e => {
    const t = e.target;
    if (t.dataset.cat) { a.categorie = t.checked ? [...a.categorie, t.dataset.cat] : a.categorie.filter(k => k !== t.dataset.cat); cambiato(); }
    else if (t.name === 'modello') { modello = t.value; if (modello === 'modelli' && !a.gruppo) AZ.gruppo(); if (['misure', 'su-misura'].includes(modello) && !a.opzioni.length) AZ.opzione(); cambiato(); disegna(); $(`[name=modello][value=${modello}]`).focus({ preventScroll: true }); }
    else if (t.id === 'evidenza') cambiato();
  });
  const scegli = foto => { const i = document.createElement('input'); i.type = 'file'; i.accept = foto ? 'image/jpeg,image/png,image/webp' : 'application/pdf'; i.multiple = foto; i.onchange = async () => { for (const f of i.files) { const d = new FormData(); d.append('file', f); dice(`Carico ${f.name}…`); try { a[foto ? 'foto' : 'allegati'].push(await manda(foto ? 'foto' : 'documento', d)); cambiato(); disegna(); dice('Caricato. Ricordati di salvare.'); } catch (x) { dice(x.message); } } }; i.click(); };
  const scambia = (l, i, j) => { [l[i], l[j]] = [l[j], l[i]]; };
  const AZ = {
    togli: (l, i) => a[l].splice(i, 1), dubbio: () => a.da_verificare.push(''), dato: () => a.dati.push({ nome: { it: '' }, valore: { it: '' } }), condizione: () => a.condizioni.push({ it: '' }),
    'foto-prima': i => scambia(a.foto, +i, i - 1), 'foto-dopo': i => scambia(a.foto, +i, +i + 1), carica: x => { scegli(x === 'foto'); return false; },
    opzione: () => a.opzioni.push({ codice: '', nome: { it: 'Misura' }, tipo: modello === 'su-misura' ? 'numero' : 'scelta', voci: [], multipla: false, separa: false, obbligatoria: true, altra: null, nota: null, unita: null }), 'opzione-via': i => a.opzioni.splice(i, 1),
    voce: i => { const c = $(`[data-nuova="${i}"]`), v = c.value.trim(); c.focus(); if (!v) return false; a.opzioni[i].voci.push({ it: v }); }, 'voce-via': (i, j) => a.opzioni[i].voci.splice(j, 1),
    gruppo: () => { a.gruppo = { codice: '', etichetta: { it: 'Versione' }, voce: { it: '' } }; }, 'gruppo-via': () => { a.gruppo = null; },
  };
  ed.addEventListener('click', e => { const b = e.target.closest('[data-az]'); if (!b) return; const [n, ...x] = b.dataset.az.split('.'); if (AZ[n](...x) === false) return; cambiato(); disegna(); });
  ed.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.dataset.nuova) { e.preventDefault(); AZ.voce(e.target.dataset.nuova) !== false && (cambiato(), disegna()); } });
  const pronto = () => ({ ...a, modello_scheda: modello }), errore = t => { const x = $('#errore'); x.textContent = t; x.hidden = !t; if (t) x.scrollIntoView({ block: 'center' }); };
  $('#salva').addEventListener('click', async e => {
    const b = e.target; b.disabled = true; sporco = false; $('.salva span').textContent = 'Salvo…';
    try { const r = await manda('salva', { codice: a.codice, versione, evidenza: $('#evidenza').checked, articolo: pronto() }); versione = r.versione; errore(''); if (!sporco) { Object.assign(a, r.articolo); a.allegati = r.articolo.allegati || []; modello = r.modello; disegna(); $('.salva span').textContent = 'Salvato: il sito è già aggiornato'; } }
    catch (x) { errore(x.message); cambiato(); }
    b.disabled = false;
  });
  $('#anteprima').addEventListener('click', () => { const f = document.createElement('form'); f.method = 'post'; f.target = '_blank'; f.action = `${base}/anteprima`; for (const [k, v] of [['codice', a.codice], ['articolo', JSON.stringify(pronto())]]) { const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.append(i); } document.body.append(f); f.submit(); f.remove(); });
  addEventListener('beforeunload', e => { if (sporco) e.preventDefault(); });
  disegna();
}
}
