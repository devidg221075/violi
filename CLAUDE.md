# Istruzioni per Claude

## Domande all'utente

- Fai **una sola domanda alla volta** e aspetta la risposta prima della successiva.
- Proponi sempre le risposte da selezionare, con lo strumento `AskUserQuestion`: scelta singola (radio) quando le opzioni si escludono, scelta multipla (checkbox) quando possono stare insieme.
- Metti per prima la risposta consigliata e indicala come tale.
- Non chiudere un messaggio con un elenco di domande aperte.

## Decisioni dell'utente (27 dicembre 2026)

- Rifacimento di https://violistore.keyidea.it **senza WordPress**, il più leggero possibile.
- La grafica resta in linea con https://violimacchine.it; la struttura si può ripensare.
- Si procede **un passo alla volta**: struttura e scheletro, grafica, logica, pannello di controllo.
- Il pannello sarà simile a quello del sito Keyidea: preventivi, richieste, statistiche, impostazioni, più la gestione dettagliata del catalogo, usata sia dall'utente sia dal cliente.
- Le modifiche al catalogo caricate con i file si devono poter allineare dal pannello, senza rifare né perdere quelle fatte lì.
- Contenuti: ricambi più pagine guida per macchina, con rimando a violimacchine.it. Solo italiano per ora, ma pronto per altre lingue.
- **PHP 8.3 come minimo**, codice pronto anche per 8.5, e **MySQL**.
- Priorità: grafica il più possibile allineata al sito ufficiale, velocità, scelta semplice di prodotto e parametri, pannello facile.
- Il sito si carica con file zip: password e dati del server non vanno mai nello zip né su GitHub (il repository è pubblico).
- **A ogni passo mostra le anteprime** di ciò che cambia; lo **zip si consegna solo alla fine** del giro di lavoro o quando lo chiede l'utente (`php strumenti/pacchetto.php`) da caricare su https://nuovoviolistore.keyidea.it/. Lo zip non contiene il `.htaccess` principale, altrimenti si perde la versione di PHP scelta (8.5): se cambia, va detto a parte.
- **Modelli di scheda per tipo di articolo** (a misure, su misura, a modelli, pezzo unico): proposti in base ai dati e selezionabili dal pannello. Quando si crea un articolo, un assistente chiede i dati previsti dal suo modello, partendo da quelli che ci sono oggi.
- **Lettura corretta ovunque: importantissimo.** Ogni pagina va provata su telefono, tablet, computer e schermi grandi, e con i motori di Chrome, Safari e Firefox. Dire sempre cosa non si è potuto provare.
- La scheda articolo deve essere pulita, moderna e giovane, non solo riordinata.
- I dati dubbi degli articoli non si inventano: si tolgono dalla pagina e si scrivono in `da_verificare`.
- L'abbinamento ricambio-macchina è facoltativo e vale per tipo di macchina: i dati per modello potrebbero non esserci. Mai scrivere «compatibile»; il cliente può indicare modello o matricola nella richiesta.
- È uno store di **ricambi**: home, menù e percorsi partono dai ricambi; le pagine macchina restano come guida secondaria.
- **I prodotti di riferimento sono i 49 di violistore**, uno a uno. Categorie, opzioni e indirizzi restano identici a quelli dello store.
- **Gli articoli non si uniscono e non si rinominano**: anche quelli uguali in misure diverse restano separati, con il nome dato dal cliente. Un articolo in due categorie ha una pagina sola, raggiunta da entrambe; i nomi delle categorie restano.
- Da mechanicalparts.it non si importa nulla (codici, prezzi, opzioni, prodotti) senza il suo benestare: il confronto è in `docs/confronto-mechanicalparts.md`.
- Barra in alto, menù e piè di pagina come violimacchine.it. L'anno del copyright si aggiorna da solo.
- **Pagine istituzionali (Azienda, Contatti, eventuali News) identiche all'originale**: non si rielaborano. Unica eccezione, chiesta dall'utente: la testata di Azienda alterna foto della sede, macchina 3D e marchio 3D come in home, alla stessa altezza.
- Cambi di struttura o grafica di home, prodotti e preventivo: prima 2 o 3 varianti da valutare, un passo alla volta, partendo dalla home.
- **«Violi Macchine nel mondo»**: globo in fondo alla home, con stelle proporzionate ai clienti per Paese. Sul sito definitivo solo con numeri veri; quelli inventati si vedono nell'anteprima e, per scelta dell'utente, sul sito di prova con la scritta «Numeri di prova».
- **Invio**: destinatario e copia si sceglieranno dal pannello; durante le prove le richieste arrivano solo all'utente. **Il controllo che ci sia una persona è obbligatorio** su ogni modulo, senza servizi esterni.
- **Il marchio Violi non si ridisegna mai**: ovunque, anche nelle stilizzazioni e nel 3D, si usano i tracciati e i colori di `assets/violi-logo-web.svg` (o della versione bianca), senza riquadro dietro perché il fondo è trasparente.
- **In cima alla home** si alternano foto, macchina 3D e marchio 3D.
- **Email**: testata con la trafila stilizzata. Alle richieste si potrà rispondere dal pannello.
- **I prezzi non ci sono e non ci saranno mai**, né nello store né nel pannello né nelle email: il preventivo si manda come file allegato.
- **Prima si finisce il sito pubblico, poi il pannello**: quando il sito è finito, avvisare l'utente e cominciare il pannello insieme.
- **Privacy e cookie, alla fine dei lavori**: banner e informative in linea con il GDPR e con le regole europee in vigore al momento, partendo da quelli di violimacchine.it (iubenda), che il cliente ha già accettato, e aggiungendo i dati che lo store raccoglie.
- **Fatti il 27 dicembre 2026**: banner e informative propri dello store. Ogni nuova raccolta di dati o servizio esterno va scritto lì nello stesso giro di lavoro.
- **Niente News** nello store. Da mechanicalparts per ora non si porta nulla; nel pannello si evidenziano gli articoli che mancano rispetto a quel sito.
- **Ricambi in evidenza** scelti dal pannello, con suggerimenti dalle statistiche. Le schede possono avere documenti allegati.
- **Pannello**: un accesso per persona con gli stessi permessi, password più codice via email da un dispositivo nuovo. Si comincia dal catalogo.
- **Installazione guidata**: nome del database, utente e password e basta, senza codice via email; stessa grafica del pannello. Insieme allo zip va dato in chat il link di installazione stampato da `strumenti/pacchetto.php`, mai scritto nel repository.
- Nel pannello: richieste con il loro stato, catalogo, statistiche di visita, impostazioni, e un assistente per creare articoli semplici o con varianti.
- Stato dei lavori e prossimi passi: `docs/stato-lavori.md`.
