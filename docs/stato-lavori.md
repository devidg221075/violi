# Stato dei lavori al 27 dicembre 2026

Le decisioni sono in `CLAUDE.md`, il funzionamento in `README.md`.

## Fatto

- Struttura in PHP senza WordPress, con i 49 articoli, le categorie, le opzioni e gli indirizzi di violistore.
- Barra in alto, menù, piè di pagina, Azienda e Contatti come violimacchine.it.
- Ricerca con suggerimenti, scheda articolo con opzioni, lista del preventivo.

## Home: scelta fatta

Categorie come foto con titolo e sottocategorie sopra, 8 ricambi in griglia, tre passi in una fascia bassa. Le bozze scartate restano nella storia Git, in `docs/proposte-home/`.

«I ricambi più richiesti» legge `in_evidenza` in `dati/catalogo.json`. L'elenco è **provvisorio, scelto a mano**: non ci sono ancora dati di visite o richieste. Prima della messa online va confermato dal cliente, oppure va cambiato il titolo. Il pannello lo ordinerà da solo, con possibilità di fissare gli articoli.

## Shop: scelta fatta

Ogni lavorazione è una fascia con foto che si apre e si chiude, la prima già aperta; la ricerca apre tutte quelle con risultati. I 49 articoli restano separati, le categorie vuote mostrano lo 0.

## Scheda articolo: scelta fatta

Titolo e descrizione in bianco sulla fascia verde, foto grande, misura scelta nel riquadro verde, barra fissa in basso solo su telefono e tablet. Provata con i motori di Chrome, Safari e Firefox (`strumenti/prove/`).

Modelli per tipo, oggi ricavati dai dati (poi campo `modello_scheda`, modificabile dal pannello):

| Modello | Articoli | Quando | Dati che l'assistente chiederà |
|---|---|---|---|
| A misure | 15 | si sceglie da un elenco | nome, foto, descrizione, elenco delle misure, una o più scelte, misura fuori elenco |
| Su misura | 8 | il cliente scrive o seleziona una misura | come sopra, più campi da compilare e unità |
| A modelli | 17 | articoli gemelli, separati | nome, foto, modello o misura, articoli collegati |
| Pezzo unico | 9 | nessuna scelta | nome, foto, descrizione, dati tecnici |

Per tutti: categorie, unità, condizioni di fornitura.

## Da decidere adesso: la pagina del preventivo

Bozze in `docs/bozze-preventivo/`: A due colonne, B in tre passi, C foglio. Si vedono con `php docs/bozze-preventivo/fai.php CARTELLA` dopo l’esportazione.

## Dopo, un passo alla volta

2. Percorso del preventivo e invio di preventivo e modulo contatti (oggi non attivi). Proposta: al posto dei tre passi in home, «Non sai come si chiama il pezzo?», che guida da lavorazione e macchina ai ricambi, o alla richiesta con modello e foto.
3. News ed eventi: decidere se rimandare al sito ufficiale o riportarle.
4. Cosa prendere da mechanicalparts: `docs/confronto-mechanicalparts.md`.
5. Pannello con MySQL e «Allinea».
6. Mappa 3D dei clienti nel mondo: servono i numeri per Paese.
7. Controlli e messa online: provare il codice su PHP 8.5; togliere `SITO_DI_PROVA` o aggiornarlo. `.htaccess` e zip sono già provati su Apache con PHP 8.3.

## Da chiedere al cliente

- Le note `da_verificare` in `dati/catalogo.json`.
- Se pubblicare anche sullo store il contatto per India e GCC, presente sul sito ufficiale.

## Foto

18 foto ripulite su fondo bianco (ritaglio, dominante e luce; il pezzo non è ridisegnato). Le originali restano nella storia Git (commit `f999266`). Da rifare: vetri di quarzo, disco in lamiera forata, spugna. Tubo campionatore e spazzola in pelle hanno originali da 250 px: meglio averne di più grandi.

## Prove

Con Playwright installato e il server avviato (`php -S 127.0.0.1:8123 index.php`): `node strumenti/prove/sito.js`. Le schermate finiscono in `./s/`.
Per l'anteprima a pagine ferme: `php strumenti/esporta.php CARTELLA`.
