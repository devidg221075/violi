# Stato dei lavori al 27 dicembre 2026

Le decisioni sono in `CLAUDE.md`, il funzionamento in `README.md`.

## Fatto

- Struttura in PHP senza WordPress, con i 49 articoli, le categorie, le opzioni e gli indirizzi di violistore.
- Barra in alto, menù, piè di pagina, Azienda e Contatti come violimacchine.it.
- Ricerca con suggerimenti, scheda articolo con opzioni, lista del preventivo.

## Home: scelta fatta

Categorie come foto con titolo e sottocategorie sopra, 8 ricambi in griglia, poi «Non sai come si chiama il pezzo?». Le bozze scartate restano nella storia Git, in `docs/proposte-home/`.

«Ricambi in evidenza» legge `in_evidenza` in `dati/catalogo.json`. L'elenco è provvisorio: si sceglierà dal pannello, che suggerirà gli articoli più richiesti e visitati.

«Non sai come si chiama il pezzo?»: a sinistra la macchina porta ai suoi ricambi (solo macchine con articoli), a destra si manda una foto con la propria email. La foto si rimpicciolisce nel browser (1600 px), il server la ridisegna (serve GD) e la spedisce al destinatario; niente viene salvato. Stesso controllo «Sono una persona» degli altri moduli.

## Documenti nelle schede

Campo facoltativo `allegati` di un articolo: `[{"nome": {"it": "Scheda tecnica"}, "file": "scheda.pdf"}]`, con i file in `assets/allegati/`. Compaiono sotto «Aggiungi al preventivo» con tipo e peso. I documenti li manda l'utente.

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

`lib/invio.php`, acceso solo se sul server c'è `dati/impostazioni.php` (modello: `dati/impostazioni.esempio.php`). Manda la richiesta al destinatario e, per i preventivi, un riepilogo al cliente. A pannello installato la richiesta si salva prima di spedire: se l'email non parte non va persa. Usa `mail()` di PHP: da provare sull'hosting.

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

## «Violi Macchine nel mondo» (`assets/mondo.js`)

Globo in fondo alla home, senza librerie. Compare solo se c'è `dati/clienti.json` con i numeri veri per Paese (formato in `clienti()`, `lib/catalogo.php`); si gestirà dal pannello. Senza, compare solo su nuovoviolistore.keyidea.it con i numeri inventati di `dati/clienti-prova.json` e la scritta «Numeri di prova».

## Pannello (`/pannello`, `lib/pannello.php`, `lib/pannello/`, `assets/pannello.*`)

Fatto: ingresso, accessi, catalogo (elenco, in evidenza, sospesi, mancanti, modifica a pagina intera, nuovo articolo, versioni precedenti), allineamento con il file.

- Si accende con `dati/impostazioni.php` sul server: destinatario, chiave e `db`. Le tabelle `violi_*` nascono da sole al primo accesso, con dentro `dati/catalogo.json`.
- Primo accesso: solo l'indirizzo del destinatario, da «Prima volta o password dimenticata». Poi si invitano gli altri.
- Il sito non legge mai il database: a ogni salvataggio il pannello scrive `dati/pubblicato.json`. La cartella `dati`, `assets/foto` e `assets/allegati` devono essere scrivibili.
- Allinea: per ogni campo confronta file dell'ultima volta, pannello e file nuovo. Chiede solo se sono cambiati tutti e due. Un articolo tolto dal file resta nel pannello.
- **Installazione guidata**: finché mancano database e chiave, `/pannello?k=…` apre l'assistente (dati del database, poi nome, email e password, senza codice via email). Il link lo stampa `strumenti/pacchetto.php`; nello zip c'è solo la sua impronta (`dati/installa.php`). Scrive da solo `dati/impostazioni.php`, poi si chiude per sempre. Senza link nessuno può installare al posto nostro.
- **Bacheca, richieste e risposte** (`lib/richieste.php`): stati Da rispondere, Risposta mandata, Confermata, Chiusa; appunti interni; risposte pronte; allegato fino a 10 MB. I file stanno in `dati/richieste/`.
- **Statistiche** (`lib/statistiche.php`): senza cookie; solo totali per giorno, con un'impronta giornaliera cancellata il giorno dopo. Consigliano gli articoli per la home. Da citare nell'informativa.
- **Impostazioni**: destinatario, copia, mittente ed email di prova; accessi, con il codice via email che si può spegnere; clienti nel mondo. **Categorie**: nome, descrizione, visibilità.
- **Nuovo articolo**: assistente in 5 passi, semplice o con varianti (misure da elenco, misura scritta, versione di un altro articolo).
- **Ordine degli articoli** (`/pannello/ordine`): per ogni categoria, con trascinamento o frecce. Sta nel valore `ordine` del database e in `pubblicato.json`; un articolo in due categorie ha un posto suo in ciascuna, uno nuovo va in fondo.
- Pannello installato e provato sul server di prova il 27 dicembre 2026: invio, email, risposta con allegato e modifica del catalogo funzionano. Per aggiornarlo: `php strumenti/pacchetto.php FILE.zip --aggiorna`.
- Prove: `strumenti/prove/pannello.py`, su una copia non installata con database vuoto.


## Bozze da valutare (`docs/bozze/`)
- **Pannello**, risposta a una richiesta: contatti del cliente in alto, articoli chiesti, risposte pronte, messaggio e preventivo in allegato (file preparato con il programma del cliente, salvato con la richiesta), con l’email dal vivo di lato. Niente prezzi.

## Privacy e cookie: cosa c'è su violimacchine.it (letto il 27 dicembre 2026)

- Banner iubenda (sito 3590393, informativa 86091182): accetta, rifiuta, personalizza, elenco delle finalità, chiusura = rifiuto, consenso valido 180 giorni, pulsante per cambiare idea in basso a destra. Blocca Google Tag Manager; il modulo usa Google reCAPTCHA.
- L'informativa elenca «Strumenti di Tracciamento; Dati di utilizzo» e il modulo di contatto, ma tra i dati raccolti non nomina nome, azienda, email, telefono e macchina. Per lo store vanno aggiunti, dal conto iubenda del cliente e con il suo consulente.
- Lo store ha informative e banner propri, senza iubenda e senza servizi esterni.

### Fatto nello store

- Fonti lette il 27 dicembre 2026: linee guida del Garante del 10 giugno 2021 (doc. web 9677876), ancora quelle pubblicate dal Garante, e linee guida EDPB 2/2023. La riforma europea (Digital Omnibus) non è legge: ricontrollare quando lo diventa.
- Pagine `privacy-policy` e `cookie-policy` (`lib/viste/privacy.php`, `cookie.php`). Se cambia ciò che il sito raccoglie o salva nel browser, vanno aggiornate insieme al codice, data compresa.
- Banner `lib/viste/biscotti.php`, logica in `sito.js`: serve solo per la mappa di Google. Se arrivano altri servizi si aggiunge la voce e si aumenta `VERSIONE`, così la domanda si rifà. Scelta valida 6 mesi, salvata solo nel browser.
- **Durate** (Impostazioni > Privacy e dati, tabella `TEMPI` in `lib/catalogo.php`): richieste 24 mesi, spam 30 giorni, percorsi 90 giorni, totali 25 mesi, cronologia degli articoli 24 mesi. Salvando si aggiorna anche l'informativa. La pulizia (`togli_scadute()`) parte alla prima visita del giorno, a ogni richiesta e aprendo la bacheca. Le email vanno cancellate a mano dalla casella. La legge non fissa un numero: i 24 mesi li deve confermare il cliente.
- Le richieste si possono segnare come **spam**: escono dall'elenco e dalle statistiche.
- **Percorsi**: solo totali al giorno «da una pagina a un'altra», mai per persona, così non serve il consenso.
- Statistiche: l'impronta giornaliera usa l'indirizzo di rete senza l'ultima parte.
- Da confermare con Violi e il suo consulente: testi, durata, eventuale responsabile della protezione dei dati, nomine dei fornitori (chi cura il sito, hosting, posta, BitNinja).

## Dopo, un passo alla volta

Prima si finisce il sito pubblico; il pannello si comincia dopo, insieme all'utente e avvisandolo.

Sito pubblico:
1. Globo dei clienti: fatto, mancano i numeri veri per Paese.
2. Documenti da inserire nelle schede, quando arrivano.
3. Zip, prova sul server (invio vero, PHP 8.5) e su telefoni veri.

Poi: pannello con MySQL e «Allinea». Alla fine: privacy e cookie, controlli e messa online (togliere o aggiornare `SITO_DI_PROVA`).

Pannello, richieste già fatte:
- Un accesso per persona, tutti con gli stessi permessi. Password, più codice via email da un dispositivo nuovo. Si comincia dal catalogo.
- Catalogo molto dettagliato: modifiche, spostamenti, foto, parametri, documenti, stato pubblicato o sospeso.
- Vista di confronto: articoli pubblicati, sospesi e **mancanti rispetto a mechanicalparts**, ben evidenziati, per capire con il cliente se hanno cambiato nome o non si usano più. Partenza: i 23 di `docs/confronto-mechanicalparts.md`.
- Ricambi in evidenza scelti a mano, con suggerimenti dalle statistiche (più richiesti, più visitati).
- Preventivo allegato alla risposta; i prezzi non si gestiscono.

## Da chiedere al cliente

- Le note `da_verificare` in `dati/catalogo.json`.
- Se pubblicare anche sullo store il contatto per India e GCC, presente sul sito ufficiale.

## Foto

18 foto ripulite su fondo bianco (ritaglio, dominante e luce; il pezzo non è ridisegnato). Le originali restano nella storia Git (commit `f999266`). Da rifare: vetri di quarzo, disco in lamiera forata, spugna. Tubo campionatore e spazzola in pelle hanno originali da 250 px: meglio averne di più grandi.

## Prove

Con Playwright installato e il server avviato (`php -S 127.0.0.1:8123 index.php`): `node strumenti/prove/sito.js` e `node strumenti/prove/cookie.js http://127.0.0.1:8123/`. Le schermate finiscono in `./s/`.
Per l'anteprima a pagine ferme: `php strumenti/esporta.php CARTELLA`.
