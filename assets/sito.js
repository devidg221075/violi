/* Catalogo, scelta dell'articolo e lista del preventivo. La lista resta nel browser di chi la compone, finché non la invia. */
{
const uno = (s, d = document) => d.querySelector(s), tutti = (s, d = document) => [...d.querySelectorAll(s)];
const CHIAVE = 'violi-preventivo-2';
let memoria = [];
const leggi = () => { try { const v = JSON.parse(localStorage.getItem(CHIAVE)); return Array.isArray(v) ? v : memoria; } catch { return memoria; } };
const salva = lista => { memoria = lista; try { localStorage.setItem(CHIAVE, JSON.stringify(lista)); } catch { /* resta solo in questa pagina */ } conta(); };
const conta = () => { const b = uno('[data-conta]'), n = leggi().length; b.hidden = !n; b.textContent = n; };
const crea = (tag, classe, testo) => { const x = document.createElement(tag); if (classe) x.className = classe; if (testo) x.textContent = testo; return x; };
// Maiuscole, accenti, spazi e barre non contano: «vmc20» trova «VM/C20»
const pulisci = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const compatta = t => pulisci(t).replace(/[^a-z0-9]/g, '');

// Un termine trova una scheda se ci sono tutte le sue parole, oppure se il modello è scritto attaccato
const cercatore = q => { const parole = pulisci(q).replace(/,(?=\d)/g, '.').split(/\s+/).filter(Boolean), intero = compatta(q); return s => !intero || parole.every(p => s.testo.includes(p)) || (/\d/.test(intero) && s.unito.includes(intero)); };
const cercabile = t => ({ testo: pulisci(t).replace(/,(?=\d)/g, '.'), unito: compatta(t) });

// Pulsanti che aprono e chiudono: menù, categorie, ricerca
const chiudi = b => { b.setAttribute('aria-expanded', 'false'); document.getElementById(b.dataset.apre).classList.remove('aperto'); };
for (const b of tutti('[data-apre]')) b.addEventListener('click', () => {
  const apri = b.getAttribute('aria-expanded') !== 'true', cosa = document.getElementById(b.dataset.apre);
  if (b.closest('.attrezzi')) tutti('.attrezzi [data-apre]').forEach(chiudi);
  b.setAttribute('aria-expanded', apri); cosa.classList.toggle('aperto', apri);
  if (apri) uno('input', cosa)?.focus();
});
addEventListener('keydown', e => { if (e.key === 'Escape') tutti('.testa [data-apre][aria-expanded=true]').forEach(b => { chiudi(b); b.focus(); }); });
addEventListener('click', e => { const b = uno('[data-apre=tendina]'); if (b && !e.target.closest('.con-tendina')) chiudi(b); });

// Suggerimenti mentre si scrive: l'elenco si scarica solo al primo uso
const { radice, file } = document.body.dataset;
const indirizzo = p => radice + p + (file ? '/' + file : '');
let indice;
const carica = () => indice ||= new Promise(si => { const s = crea('script'); s.src = radice + 'indice.js'; s.onload = () => si(INDICE.map(([u, nome, sotto, foto, parole]) => ({ u, nome, sotto, foto, ...cercabile(parole), titolo: pulisci(nome) }))); s.onerror = () => si([]); document.head.append(s); });
for (const f of tutti('.cerca')) {
  const q = f.elements.q, lista = uno('.suggeriti', f);
  q.addEventListener('focus', carica, { once: true });
  q.addEventListener('input', async () => {
    const v = q.value.trim(), voci = v.length < 2 ? [] : (await carica()).filter(cercatore(v));
    if (v !== q.value.trim()) return;
    const prima = pulisci(v), peso = x => (x.titolo.startsWith(prima) ? 0 : x.titolo.includes(prima) ? 1 : 2);
    voci.sort((x, y) => peso(x) - peso(y));
    lista.replaceChildren(...voci.slice(0, 6).map(x => { const li = crea('li'), a = crea('a'), t = crea('span', '', x.nome); a.href = indirizzo(x.u); if (x.foto) { const i = crea('img'); i.src = radice + 'assets/foto/' + x.foto; i.alt = ''; a.append(i); } t.append(crea('small', '', x.sotto)); a.append(t); li.append(a); return li; }));
    if (v.length > 1 && !voci.length) lista.append(crea('li', 'niente', 'Nessun ricambio trovato. Prova con meno parole.'));
    if (voci.length > 6) { const li = crea('li'), b = crea('button', 'testo', 'Vedi tutti i risultati (' + voci.length + ')'); li.append(b); lista.append(li); }
    lista.hidden = !lista.children.length;
  });
  f.addEventListener('keydown', e => {
    if (e.key === 'Escape') { lista.hidden = true; q.focus(); return; }
    const su = e.key === 'ArrowUp'; if (!su && e.key !== 'ArrowDown') return;
    const l = [q, ...tutti('a,button', lista)], i = l.indexOf(document.activeElement); if (i < 0) return;
    e.preventDefault(); l[(i + (su ? -1 : 1) + l.length) % l.length].focus();
  });
  f.addEventListener('focusout', e => { if (e.relatedTarget && !f.contains(e.relatedTarget)) lista.hidden = true; });
  addEventListener('click', e => { if (!f.contains(e.target)) lista.hidden = true; });
}

const catalogo = uno('[data-catalogo]');
if (catalogo) {
  const f = uno('.filtri', catalogo), visti = new Set(), fasce = tutti('.reparto details', catalogo);
  let prima = null;   // quali fasce erano aperte prima di cercare
  // Un articolo può stare in più categorie: quando si cerca compare una volta sola
  const schede = tutti('.griglia > li', catalogo).map(li => { const doppio = visti.has(li.dataset.codice); visti.add(li.dataset.codice); return { li, doppio, ...cercabile(li.dataset.parole) }; });
  const filtra = () => {
    const q = f.elements.q.value.trim(), va = cercatore(q); let n = 0;
    for (const s of schede) { const si = va(s) && !(q && s.doppio); s.li.hidden = !si; n += si && !s.doppio; }
    for (const g of tutti('.gruppo, .reparto', catalogo)) g.hidden = !!q && !uno('.griglia > li:not([hidden])', g);
    if (q) { prima ||= fasce.map(d => d.open); fasce.forEach(d => { d.open = true; }); }
    else if (prima) { fasce.forEach((d, i) => { d.open = prima[i]; }); prima = null; }
    uno('.quanti', catalogo).textContent = n === 1 ? '1 articolo' : n + ' articoli';
    uno('.vuoto', catalogo).hidden = n > 0;
    try { history.replaceState(null, '', location.pathname + (q ? '?q=' + encodeURIComponent(q) : '')); } catch { /* anteprima */ }
  };
  f.elements.q.value = new URLSearchParams(location.search).get('q') || '';
  f.hidden = false;
  f.addEventListener('input', filtra);
  f.addEventListener('submit', e => e.preventDefault());
  f.addEventListener('reset', () => setTimeout(filtra));
  filtra();
}

let senzaMappa = null;   // che cosa c'era prima della mappa, per poterla togliere senza ricaricare la pagina
const apriMappa = () => { const b = uno('[data-mappa]'); if (!b) return; senzaMappa = [...b.parentElement.childNodes]; const i = crea('iframe'); i.src = b.dataset.mappa; i.title = 'Mappa: Violi Macchine a Monte San Savino'; b.parentElement.replaceChildren(i); };
uno('[data-mappa]')?.addEventListener('click', apriMappa);

// Scelte sui cookie: valgono 6 mesi. VERSIONE cambia se arrivano altri servizi, così la domanda si rifà
{
  const VERSIONE = 1, SCELTE = 'violi-consensi', b = uno('#biscotti'), mappe = uno('#b-mappe'), dettagli = uno('.scelte-b', b), t = k => uno(`[data-cookie=${k}]:not(.chiudi)`, b); let da = null, scelta = null;
  try { const v = JSON.parse(localStorage.getItem(SCELTE)), limite = new Date(); limite.setMonth(limite.getMonth() - 6); if (v?.versione === VERSIONE && new Date(v.data) > limite) scelta = v; } catch {}
  const applica = () => { uno('[data-stato-cookie]').textContent = scelta ? (scelta.mappe ? ': mappa accettata' : ': solo tecnici') : ''; if (scelta?.mappe) apriMappa(); };
  const espandi = si => { dettagli.hidden = !si; t('scegli').hidden = si; t('salva').hidden = !si; t('scegli').setAttribute('aria-expanded', si); };
  const decidi = si => {
    scelta = { mappe: si, data: new Date().toISOString(), versione: VERSIONE };
    try { localStorage.setItem(SCELTE, JSON.stringify(scelta)); } catch { /* vale solo per questa pagina */ }
    b.hidden = true; if (!si && senzaMappa) { uno('.mappa').replaceChildren(...senzaMappa); senzaMappa = null; }
    applica(); da?.focus();
  };
  b.addEventListener('click', e => { const k = e.target.dataset.cookie; if (k === 'scegli') { espandi(true); mappe.focus(); } else if (k) decidi(k === 'si' || k === 'salva' && mappe.checked); });
  tutti('[data-scelte-cookie]').forEach(x => x.addEventListener('click', () => { da = x; mappe.checked = !!scelta?.mappe; espandi(true); b.hidden = false; b.focus(); }));
  applica(); if (!scelta) b.hidden = false;
}

for (const b of tutti('.miniature button')) b.addEventListener('click', () => {
  tutti('.miniature button').forEach(x => x.removeAttribute('aria-current')); b.setAttribute('aria-current', 'true');
  uno('.grande img').src = uno('img', b).src;
});

for (const scelta of tutti('.scelta')) {
  const opzioni = tutti('[data-opzione]', scelta).map(x => ({ nome: x.dataset.opzione, misura: x.dataset.misura, separa: 'separa' in x.dataset, obbligatoria: 'obbligatoria' in x.dataset, spunte: tutti('input[type=checkbox],input[type=radio]', x), altra: uno('[data-altra]', x), campo: uno('select,input[type=number],input[type=text]:not([data-altra])', x) }));
  const valori = o => o.campo ? (o.campo.value ? [o.campo.value.replace('.', ',') + (o.misura ? ' ' + o.misura : '')] : []) : [...o.spunte.filter(c => c.checked).map(c => c.value), ...(o.altra?.value.trim() ? ['altro: ' + o.altra.value.trim()] : [])];
  const controlla = () => { for (const o of opzioni) if (o.spunte[0]?.type === 'checkbox') o.spunte[0].setCustomValidity(o.obbligatoria && !valori(o).length ? 'Scegli almeno una voce.' : ''); };
  /* La misura scelta, in grande sotto la foto e nella barra del telefono */
  const display = uno('[data-display]'), riepilogo = uno('[data-riepilogo]', scelta);
  const mostra = () => {
    const v = opzioni.map(o => [o.nome, valori(o).join(', ')]);
    if (riepilogo) riepilogo.textContent = v.map(x => x[1]).filter(Boolean).join(', ') || 'Scegli le misure';
    if (!display) return;
    display.classList.toggle('piu', v.length > 1); display.hidden = false;
    display.replaceChildren(...v.map(([nome, x]) => { const d = crea('div'); d.append(crea('dt', '', nome), crea('dd', !x ? 'manca' : x.length > 14 ? 'lungo' : '', x || 'da scegliere')); return d; }));
  };
  scelta.addEventListener('input', () => { controlla(); mostra(); }); controlla(); mostra();
  for (const b of tutti('[data-passo]', scelta)) b.addEventListener('click', () => { const q = scelta.elements.quantita; q.value = Math.max(1, (Number(q.value) || 0) + Number(b.dataset.passo)); });
  scelta.addEventListener('submit', e => {
    e.preventDefault();
    const d = scelta.dataset, quantita = Number(scelta.elements.quantita.value) || 1, sep = opzioni.find(o => o.separa && valori(o).length > 1);
    const lista = leggi(), nuove = (sep ? valori(sep) : [null]).map(v => ({ articolo: d.articolo, nome: d.nome, scelte: opzioni.map(o => [o.nome, o === sep ? v : valori(o).join(', ')]).filter(x => x[1]), unita: d.unita, foto: d.foto, quantita, nota: '' }));
    for (const r of nuove) { const gia = lista.find(x => x.articolo === r.articolo && JSON.stringify(x.scelte) === JSON.stringify(r.scelte)); gia ? gia.quantita += quantita : lista.push(r); }
    salva(lista);
    const a = uno('.avviso'), link = crea('a', '', 'Vedi il preventivo');
    link.href = scelta.getAttribute('action'); a.replaceChildren(nuove.length > 1 ? 'Aggiunte ' + nuove.length + ' righe al preventivo.' : 'Aggiunto al preventivo.', link); a.hidden = false;
    clearTimeout(a.t); a.t = setTimeout(() => a.hidden = true, 6000);
  });
}

const prev = uno('[data-preventivo]');
if (prev) {
  const foto = uno('.logo img').getAttribute('src').replace(/violi-logo.*/, 'foto/');
  const mostra = () => {
    const lista = leggi();
    uno('.vuoto', prev).hidden = lista.length > 0; uno('.due', prev).hidden = !lista.length;
    uno('.righe', prev).replaceChildren(...lista.map((r, i) => {
      const li = crea('li'), img = crea('img'), testo = crea('div'), q = crea('div', 'campo');
      img.alt = ''; if (r.foto) img.src = foto + r.foto; else img.hidden = true;
      testo.append(crea('strong', '', r.nome));
      for (const [k, v] of r.scelte) testo.append(crea('div', 'dettaglio', k + ': ' + v.replace(/(\d) (?=\S+$)/, '$1\u00a0')));
      const nota = crea('input', 'nota-riga'); nota.placeholder = 'Nota per questo articolo'; nota.setAttribute('aria-label', 'Nota per ' + r.nome); nota.value = r.nota;
      nota.addEventListener('input', () => { const l = leggi(); l[i].nota = nota.value; salva(l); });
      const togli = crea('button', 'testo', 'Togli'); togli.type = 'button'; togli.setAttribute('aria-label', 'Togli ' + r.nome);
      togli.addEventListener('click', () => { salva(leggi().filter((_, j) => j !== i)); mostra(); });
      testo.append(nota, togli);
      const et = crea('label', '', 'Quantità (' + r.unita + ')'), n = crea('input'); n.id = 'q-' + i; et.htmlFor = n.id; n.type = 'number'; n.min = r.unita === 'm²' ? 0.01 : 1; n.step = r.unita === 'm²' ? 'any' : 1; n.value = r.quantita;
      n.addEventListener('change', () => { if (!n.checkValidity() || !n.value) { n.value = leggi()[i].quantita; return; } const l = leggi(); l[i].quantita = Number(n.value); salva(l); });
      const passo = crea('div', 'passo');
      for (const k of [-1, 0, 1]) {
        if (!k) { passo.append(n); continue; }
        const b = crea('button', '', k < 0 ? '−' : '+'); b.type = 'button'; b.setAttribute('aria-label', (k < 0 ? 'Meno ' : 'Più ') + r.nome);
        b.addEventListener('click', () => { n.value = Math.max(1, (Number(n.value) || 0) + k); n.dispatchEvent(new Event('change')); }); passo.append(b);
      }
      q.append(et, passo); li.append(img, testo, q); return li;
    }));
  };
  mostra();
}

// SHA-256, per il controllo antispam: funziona anche senza https, dove il browser non lo offre
const K = [], H0 = [];
for (let n = 2; K.length < 64; n++) { let primo = true; for (let i = 2; i * i <= n; i++) if (n % i === 0) primo = false; if (primo) { if (H0.length < 8) H0.push((Math.sqrt(n) % 1) * 2 ** 32 | 0); K.push((Math.cbrt(n) % 1) * 2 ** 32 | 0); } }
const primi32 = testo => {
  const b = [...testo].map(c => c.charCodeAt(0)), lungo = b.length; b.push(128); while (b.length % 64 !== 56) b.push(0);
  b.push(0, 0, 0, 0, 0, 0, lungo * 8 >> 8 & 255, lungo * 8 & 255);
  const h = H0.slice(), w = new Int32Array(64), g = (x, n) => x >>> n | x << 32 - n;
  for (let o = 0; o < b.length; o += 64) {
    for (let i = 0; i < 64; i++) w[i] = i < 16 ? b[o + i * 4] << 24 | b[o + i * 4 + 1] << 16 | b[o + i * 4 + 2] << 8 | b[o + i * 4 + 3] : w[i - 16] + (g(w[i - 15], 7) ^ g(w[i - 15], 18) ^ w[i - 15] >>> 3) + w[i - 7] + (g(w[i - 2], 17) ^ g(w[i - 2], 19) ^ w[i - 2] >>> 10) | 0;
    let [a, x, c, d, e, f, k, l] = h;
    for (let i = 0; i < 64; i++) { const t1 = l + (g(e, 6) ^ g(e, 11) ^ g(e, 25)) + (e & f ^ ~e & k) + K[i] + w[i] | 0, t2 = (g(a, 2) ^ g(a, 13) ^ g(a, 22)) + (a & x ^ a & c ^ x & c) | 0; l = k; k = f; f = e; e = d + t1 | 0; d = c; c = x; x = a; a = t1 + t2 | 0; }
    [a, x, c, d, e, f, k, l].forEach((v, i) => h[i] = h[i] + v | 0);
  }
  return h[0] >>> 0;
};
const attesa = ms => new Promise(ok => setTimeout(ok, ms));
const risolvi = async (prova, zeri) => { for (let n = 0; ; n++) { if (primi32(prova + '.' + n) >>> 32 - zeri === 0) return n; if (n % 1500 === 1499) await attesa(0); } };

// Home: dalla macchina ai suoi ricambi
uno('[data-vai]')?.addEventListener('submit', e => { e.preventDefault(); location.href = uno('select', e.target).value; });

// La foto si rimpicciolisce nel browser: parte in fretta anche dal telefono
const riduci = async f => {
  const i = new Image(); i.src = URL.createObjectURL(f);
  try { await i.decode(); const r = Math.min(1, 1600 / Math.max(i.naturalWidth, i.naturalHeight)), t = document.createElement('canvas'); t.width = Math.round(i.naturalWidth * r); t.height = Math.round(i.naturalHeight * r); const x = t.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, t.width, t.height); x.drawImage(i, 0, 0, t.width, t.height); return t.toDataURL('image/jpeg', .82); }
  finally { URL.revokeObjectURL(i.src); }
};

// Invio di preventivo, contatti e foto: se qualcosa va storto non si perde ciò che è stato scritto
for (const m of tutti('[data-invia]')) {
  const tasto = uno('button:not([type])', m), esito = uno('.esito', m), c = m.elements, scritta = tasto.textContent, attivo = 'attivo' in m.dataset;
  tasto.disabled = !attivo;
  // Il codice si chiede quando si comincia a compilare; il calcolo parte confermando «Sono una persona»
  const umano = uno('[data-umano]', m), stato = uno('.umano span', m); let codice, soluzione;
  const chiedi = () => codice ??= fetch(radice + 'invia', { cache: 'no-store' }).then(r => r.json()).then(r => ({ ...r, ora: Date.now() }));
  const azzera = () => { codice = soluzione = undefined; umano.checked = false; stato.textContent = ''; };
  const verifica = () => soluzione ??= chiedi().then(async c => { const risposta = await risolvi(c.prova, c.zeri); await attesa(c.ora + 4000 - Date.now()); return { prova: c.prova, risposta: String(risposta) }; });
  if (attivo) {
    m.addEventListener('focusin', () => chiedi().catch(() => { codice = undefined; }), { once: true });
    umano.addEventListener('change', () => { if (!umano.checked) { stato.textContent = ''; return; } stato.textContent = '(controllo in corso…)'; verifica().then(() => { if (umano.checked) stato.textContent = '(verificato)'; }, () => { azzera(); stato.textContent = '(collegamento non riuscito, riprova)'; }); });
  }
  const file = uno('[data-foto]', m); let scatto = '';
  if (file) {
    const vedi = uno('.carica img', m), testo = uno('.carica strong', m), nota = uno('.carica span', m), prima = [testo.textContent, nota.textContent];
    const mostra = (foto, a, b) => { scatto = foto; vedi.hidden = !foto; if (foto) vedi.src = foto; testo.textContent = a; nota.textContent = b; };
    m.addEventListener('reset', () => mostra('', ...prima));
    file.addEventListener('change', async () => { const f = file.files[0]; if (!f) return mostra('', ...prima); try { mostra(await riduci(f), 'Cambia foto', 'Foto pronta'); } catch { file.value = ''; mostra('', prima[0], 'Questa foto non si apre: scegline un’altra'); } });
  }
  if (c.email2) { const uguali = () => c.email2.setCustomValidity(c.email2.value && c.email2.value.trim() !== c.email.value.trim() ? 'Le due email non sono uguali.' : ''); c.email.addEventListener('input', uguali); c.email2.addEventListener('input', uguali); }
  m.addEventListener('submit', async e => {
    e.preventDefault(); if (!attivo || tasto.disabled) return;
    const dati = Object.fromEntries(new FormData(m)); dati.privacy = c.privacy.checked; dati.tipo = m.dataset.invia; if (prev) dati.righe = leggi(); if (file) dati.foto = scatto;
    tasto.disabled = true; tasto.textContent = 'Invio in corso…'; esito.hidden = true;
    let r; try { Object.assign(dati, await verifica()); r = await (await fetch(radice + 'invia', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(dati) })).json(); if (!r.ok && !r.campi) azzera(); } catch { azzera(); r = { ok: false, testo: 'Collegamento non riuscito. La tua richiesta è ancora qui: riprova tra poco.' }; }
    tasto.disabled = false; tasto.textContent = scritta;
    if (!r.ok) { esito.className = esito.className.replace(' bene', ''); esito.textContent = r.testo; esito.hidden = false; return; }
    m.reset(); azzera();
    if (!prev) { esito.classList.add('bene'); esito.textContent = (file ? 'Foto inviata, numero ' : 'Messaggio inviato, numero ') + r.testo + '. Ti ricontattiamo prima possibile.'; esito.hidden = false; return; }
    salva([]); uno('.due', prev).hidden = true;
    const fatto = uno('.inviata', prev); uno('[data-numero]', prev).textContent = r.testo; fatto.hidden = false; fatto.focus({ preventScroll: true }); scrollTo({ top: 0, behavior: 'instant' });
  });
}
conta();
addEventListener('storage', conta);
}
/* Colonna delle categorie: ogni ramo si apre e si chiude da solo */
document.querySelectorAll('[data-ramo]').forEach(b=>b.addEventListener('click',()=>b.setAttribute('aria-expanded',String(b.closest('.ramo').classList.toggle('aperto')))));
/* Statistiche: una riga anonima per pagina aperta, senza cookie. Chi usa il pannello non viene contato */
if (document.body.dataset.visite !== undefined) addEventListener('load', () => { let io; try { io = localStorage.violiPannello; } catch {} if (io || navigator.webdriver) return; const u = new URL(location.href); navigator.sendBeacon(document.body.dataset.radice + 'visita', JSON.stringify({ p: u.pathname, da: document.referrer, q: u.searchParams.get('q') || '' })); });
