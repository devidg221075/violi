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
- Idee da valutare al passo del pannello: assistente che guida l'inserimento di un articolo, modelli di prodotto da completare.
- I dati dubbi degli articoli non si inventano: si tolgono dalla pagina e si scrivono in `da_verificare`.
- L'abbinamento ricambio-macchina è facoltativo e vale per tipo di macchina: i dati per modello potrebbero non esserci. Mai scrivere «compatibile»; il cliente può indicare modello o matricola nella richiesta.
- È uno store di **ricambi**: home, menù e percorsi partono dai ricambi; le pagine macchina restano come guida secondaria.
