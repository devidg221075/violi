/* Catalogo, scelta dell'articolo e lista del preventivo. La lista resta nel browser di chi la compone, finché non la invia. */
{
const uno = (s, d = document) => d.querySelector(s), tutti = (s, d = document) => [...d.querySelectorAll(s)];
const CHIAVE = 'violi-preventivo';
let memoria = [];
const leggi = () => { try { const v = JSON.parse(localStorage.getItem(CHIAVE)); return Array.isArray(v) ? v : memoria; } catch { return memoria; } };
const salva = lista => { memoria = lista; try { localStorage.setItem(CHIAVE, JSON.stringify(lista)); } catch { /* resta solo in questa pagina */ } conta(); };
const conta = () => { const b = uno('[data-conta]'), n = leggi().length; b.hidden = !n; b.textContent = n; };
const crea = (tag, classe, testo) => { const x = document.createElement(tag); if (classe) x.className = classe; if (testo) x.textContent = testo; return x; };
// Maiuscole, accenti, spazi e barre non contano: «vmc20» trova «VM/C20»
const pulisci = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const compatta = t => pulisci(t).replace(/[^a-z0-9]/g, '');

const catalogo = uno('[data-catalogo]');
if (catalogo) {
  const f = uno('.filtri', catalogo), schede = tutti('.griglia > li', catalogo).map(li => ({ li, testo: pulisci(li.dataset.parole), unito: compatta(li.dataset.parole), macchine: li.dataset.macchine.split(' '), categorie: li.dataset.categorie.split(' ') }));
  const campi = ['q', 'macchina', 'categoria'];
  const filtra = () => {
    const [q, macchina, categoria] = campi.map(c => f.elements[c].value.trim());
    const parole = pulisci(q).split(/\s+/).filter(Boolean), intero = compatta(q);
    let n = 0;
    for (const s of schede) {
      const si = (!macchina || s.macchine.includes(macchina)) && (!categoria || s.categorie.includes(categoria)) && (!intero || parole.every(p => s.testo.includes(p)) || (/\d/.test(intero) && s.unito.includes(intero)));
      s.li.hidden = !si; n += si;
    }
    uno('.quanti', catalogo).textContent = n === 1 ? '1 articolo' : n + ' articoli';
    uno('.vuoto', catalogo).hidden = n > 0;
    const p = new URLSearchParams(campi.filter(c => f.elements[c].value).map(c => [c, f.elements[c].value]));
    try { history.replaceState(null, '', location.pathname + (p.size ? '?' + p : '')); } catch { /* anteprima */ }
  };
  const p = new URLSearchParams(location.search);
  campi.forEach(c => { if (p.has(c)) f.elements[c].value = p.get(c); });
  f.hidden = false;
  f.addEventListener('input', filtra);
  f.addEventListener('submit', e => e.preventDefault());
  f.addEventListener('reset', () => setTimeout(filtra));
  filtra();
}

for (const b of tutti('.miniature button')) b.addEventListener('click', () => {
  tutti('.miniature button').forEach(x => x.removeAttribute('aria-current')); b.setAttribute('aria-current', 'true');
  uno('.grande img').src = uno('img', b).src;
});

const scelta = uno('.scelta');
scelta?.addEventListener('submit', e => {
  e.preventDefault();
  const d = scelta.dataset, v = uno('[name=versione]:checked', scelta), quantita = Number(scelta.elements.quantita.value) || 1;
  const scelte = tutti('[data-parametro]', scelta).map(x => { const c = uno('input:checked', x) || uno('input:not([type=radio])', x); return c?.value ? [x.dataset.parametro, c.value.replace('.', x.dataset.misura ? ',' : '.') + (x.dataset.misura ? ' ' + x.dataset.misura : '')] : null; }).filter(Boolean);
  const riga = { articolo: d.articolo, versione: v?.value || '', nome: d.nome, nomeVersione: v?.dataset.nome || '', scelte, unita: d.unita, foto: d.foto, quantita, nota: '' };
  const uguale = r => r.articolo === riga.articolo && r.versione === riga.versione && JSON.stringify(r.scelte) === JSON.stringify(scelte);
  const lista = leggi(), gia = lista.find(uguale);
  gia ? gia.quantita += quantita : lista.push(riga);
  salva(lista);
  const a = uno('.avviso'), link = crea('a', '', 'Vedi il preventivo');
  link.href = scelta.getAttribute('action'); a.replaceChildren('Aggiunto al preventivo.', link); a.hidden = false;
  clearTimeout(a.t); a.t = setTimeout(() => a.hidden = true, 6000);
});

const prev = uno('[data-preventivo]');
if (prev) {
  const foto = uno('.logo img').getAttribute('src').replace(/violi-logo.*/, 'foto/');
  const mostra = () => {
    const lista = leggi();
    uno('.vuoto', prev).hidden = lista.length > 0; uno('.due', prev).hidden = !lista.length;
    uno('.righe', prev).replaceChildren(...lista.map((r, i) => {
      const li = crea('li'), img = crea('img'), testo = crea('div'), q = crea('p', 'campo');
      img.alt = ''; if (r.foto) img.src = foto + r.foto; else img.hidden = true;
      testo.append(crea('strong', '', r.nome));
      if (r.nomeVersione) testo.append(crea('div', '', r.nomeVersione));
      for (const [k, v] of r.scelte) testo.append(crea('div', '', k + ': ' + v));
      const nota = crea('input', 'nota-riga'); nota.placeholder = 'Nota per questo articolo'; nota.setAttribute('aria-label', 'Nota per ' + r.nome); nota.value = r.nota;
      nota.addEventListener('input', () => { const l = leggi(); l[i].nota = nota.value; salva(l); });
      const togli = crea('button', 'testo', 'Togli'); togli.type = 'button'; togli.setAttribute('aria-label', 'Togli ' + r.nome);
      togli.addEventListener('click', () => { salva(leggi().filter((_, j) => j !== i)); mostra(); });
      testo.append(nota, togli);
      const et = crea('label', '', 'Quantità (' + r.unita + ')'), n = crea('input'); n.id = 'q-' + i; et.htmlFor = n.id; n.type = 'number'; n.min = r.unita === 'm²' ? 0.01 : 1; n.step = r.unita === 'm²' ? 'any' : 1; n.value = r.quantita;
      n.addEventListener('change', () => { if (!n.checkValidity() || !n.value) { n.value = leggi()[i].quantita; return; } const l = leggi(); l[i].quantita = Number(n.value); salva(l); });
      q.append(et, n); li.append(img, testo, q); return li;
    }));
  };
  mostra();
  uno('.richiesta', prev).addEventListener('submit', e => e.preventDefault());
}
conta();
addEventListener('storage', conta);
}
