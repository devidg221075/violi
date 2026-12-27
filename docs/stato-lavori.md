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

## Pagina del preventivo: scelta fatta

Due colonne: articoli con quantità e nota a sinistra, dati a destra. 

## Invio di preventivo e contatti

`lib/invio.php`, acceso solo se sul server c'è `dati/impostazioni.php` (modello: `dati/impostazioni.esempio.php`). Manda la richiesta al destinatario e, per i preventivi, un riepilogo al cliente. Le richieste non si salvano sul server: lo farà il pannello. Usa `mail()` di PHP: da provare sull'hosting.

Antispam senza servizi esterni né cookie: «Sono una persona» fa partire un piccolo calcolo su un codice firmato e usabile una volta; poi campo nascosto, 5 richieste in 10 minuti per indirizzo, 60 all'ora in tutto, al massimo 2 collegamenti nel testo. Un robot che usa un vero browser potrebbe passare: se succede, si aggiunge una domanda con le foto.

## Email (`lib/invio.php`)

- Testata scelta: **trafila a passaggi multipli stilizzata** (`assets/email/testata.jpg`, generatore in `docs/bozze/email.py`). La stessa grafica servirà alla risposta dal pannello.
- Il cliente riceve articoli, scelte, note, i suoi dati e il messaggio. I testi scritti da chi compila non diventano collegamenti (`senza_collegamenti`), perché la ricevuta va a un indirizzo scritto da lui.
- Testata e foto degli articoli viaggiano dentro l'email in JPG. Le foto richiedono la libreria grafica di PHP (GD) con WebP: senza, l'email parte senza foto.
- Da provare: Gmail, Outlook, Apple Mail e consegna vera dal server.

## Fascia in cima alla home (`assets/apertura.js`)

- Foto, macchina 3D e marchio 3D si alternano (6 secondi la foto, 11 le altre), con pulsanti per scegliere e fermare. Tutto disegnato dal codice, senza librerie: circa 9 KB compressi, caricati dopo la foto.
- Resta ferma se chi guarda ha chiesto meno movimento, mentre scrive nella ricerca o se la fascia non è in vista. Senza 3D resta la foto e i pulsanti spariscono.
- Da provare: Firefox su un computer vero, fluidità su telefoni economici.

## Bozze da valutare (`docs/bozze/`)

- **Home, «Non sai come si chiama il pezzo?»** (`aiuto.php`): domande guidate, riconoscimento dalle foto, oppure macchina più invio di una foto. La terza richiede l’invio di allegati, da aggiungere a `lib/invio.php` con privacy e controllo «Sono una persona».
- **Pannello**, risposta a una richiesta: contatti del cliente in alto, articoli chiesti, risposte pronte, messaggio e preventivo in allegato (file preparato con il programma del cliente, salvato con la richiesta), con l’email dal vivo di lato. Niente prezzi.

## Privacy e cookie: cosa c'è su violimacchine.it (letto il 27 dicembre 2026)

- Banner iubenda (sito 3590393, informativa 86091182): accetta, rifiuta, personalizza, elenco delle finalità, chiusura = rifiuto, consenso valido 180 giorni, pulsante per cambiare idea in basso a destra. Blocca Google Tag Manager; il modulo usa Google reCAPTCHA.
- L'informativa elenca «Strumenti di Tracciamento; Dati di utilizzo» e il modulo di contatto, ma tra i dati raccolti non nomina nome, azienda, email, telefono e macchina. Per lo store vanno aggiunti, dal conto iubenda del cliente e con il suo consulente.
- Lo store oggi non usa statistiche, cookie di terzi o caratteri da Google; salva nel browser solo la lista del preventivo. La mappa di Google si carica solo a richiesta. Le statistiche del pannello decideranno se serve il consenso.

## Dopo, un passo alla volta

Prima si finisce il sito pubblico; il pannello si comincia dopo, insieme all'utente e avvisandolo.

Sito pubblico:
1. Home: al posto dei tre passi, «Non sai come si chiama il pezzo?», che guida da lavorazione e macchina ai ricambi, o alla richiesta con modello e foto.
2. News ed eventi: decidere se rimandare al sito ufficiale o riportarle.
3. Cosa prendere da mechanicalparts: `docs/confronto-mechanicalparts.md`.
4. Mappa 3D dei clienti nel mondo: servono i numeri per Paese.
5. Zip, prova sul server (invio vero, PHP 8.5) e su telefoni veri.

Poi: pannello con MySQL e «Allinea». Alla fine: privacy e cookie, controlli e messa online (togliere o aggiornare `SITO_DI_PROVA`).

## Da chiedere al cliente

- Le note `da_verificare` in `dati/catalogo.json`.
- Se pubblicare anche sullo store il contatto per India e GCC, presente sul sito ufficiale.

## Foto

18 foto ripulite su fondo bianco (ritaglio, dominante e luce; il pezzo non è ridisegnato). Le originali restano nella storia Git (commit `f999266`). Da rifare: vetri di quarzo, disco in lamiera forata, spugna. Tubo campionatore e spazzola in pelle hanno originali da 250 px: meglio averne di più grandi.

## Prove

Con Playwright installato e il server avviato (`php -S 127.0.0.1:8123 index.php`): `node strumenti/prove/sito.js`. Le schermate finiscono in `./s/`.
Per l'anteprima a pagine ferme: `php strumenti/esporta.php CARTELLA`.
