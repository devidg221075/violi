# Stato dei lavori al 27 dicembre 2026

Le decisioni sono in `CLAUDE.md`, il funzionamento in `README.md`.

## Fatto

- Struttura in PHP senza WordPress, con i 49 articoli, le categorie, le opzioni e gli indirizzi di violistore.
- Barra in alto, menù, piè di pagina, Azienda e Contatti come violimacchine.it.
- Ricerca con suggerimenti, scheda articolo con opzioni, lista del preventivo.

## Da decidere adesso: la home

Le proposte stanno in `docs/proposte-home/`. Quella applicata è la A.

- **A**: 8 categorie con foto, la più vicina al sito ufficiale.
- **B**: si tocca una lavorazione e i ricambi compaiono sotto, con le misure già in vista. **Consigliata.**
- **C**: preventivo veloce, con misura e quantità scelte direttamente in home.

Per rivederle, dalla cartella del progetto:

```
php strumenti/esporta.php CARTELLA
php docs/proposte-home/fai.php CARTELLA
```

## Dopo, un passo alla volta

1. Presentazione dei prodotti in home, poi nello shop e nella scheda.
2. Percorso del preventivo e invio di preventivo e modulo contatti (oggi non attivi).
3. News ed eventi: decidere se rimandare al sito ufficiale o riportarle.
4. Cosa prendere da mechanicalparts: `docs/confronto-mechanicalparts.md`.
5. Pannello con MySQL e «Allinea».
6. Mappa 3D dei clienti nel mondo: servono i numeri per Paese.
7. Controlli e messa online: provare `.htaccess` su Apache e il codice su PHP 8.5; preparare lo zip senza foto inutilizzate.

## Da chiedere al cliente

- Le note `da_verificare` in `dati/catalogo.json`.
- Se pubblicare anche sullo store il contatto per India e GCC, presente sul sito ufficiale.

## Prove

Con Playwright installato e due server avviati (`php -S 127.0.0.1:8123 index.php` e, nella cartella dell'anteprima, `python3 -m http.server 8124`):
`node strumenti/prove/sito.js` e `node strumenti/prove/proposte.js`. Le schermate finiscono in `./s/`.
