# Store ricambi Violi Macchine

Rifacimento di violistore.keyidea.it senza WordPress. PHP 8.3 o superiore, Apache con `mod_rewrite`; MySQL arriva con il pannello.

- **Prova sul computer:** `php -S localhost:8000 index.php`
- **Anteprima in pagine ferme:** `php strumenti/esporta.php CARTELLA`

| Dove | Cosa |
|---|---|
| `index.php`, `lib/base.php` | Indirizzi, lingua, scelta della pagina |
| `lib/catalogo.php` | Unico punto da cui le pagine leggono il catalogo |
| `lib/viste/` | Le pagine |
| `lib/testi/it.php` | Testi dell'interfaccia per lingua |
| `lib/vecchi-indirizzi.php` | Dagli indirizzi WordPress a quelli nuovi |
| `dati/catalogo.json` | Categorie, macchine e articoli |
| `assets/` | Stile, script, caratteri, foto |

## Catalogo

I 49 articoli WordPress sono diventati 29, con 11 macchine. Ogni articolo ha:

- `codice`: identifica l'articolo per sempre e fa da indirizzo. **Non si cambia**: su questo si basa l'allineamento.
- `varianti`: le versioni da scegliere (diametro, modello…), ognuna con il suo codice e i suoi dati.
- `parametri`: quello che il cliente deve indicare, di tipo `scelta`, `numero` (con minimo e massimo) o `testo`.
- `condizioni`: frasi mostrate prima della richiesta (coppia, set, quantità minima…).
- `macchine`: i tipi di macchina su cui si usa. È **facoltativo** e vale per la famiglia, non per il singolo modello: gli abbinamenti vengono dalle categorie dello store WordPress. Senza macchine l'articolo resta nel catalogo, nella ricerca e nelle lavorazioni.
- `origine`: gli articoli WordPress da cui viene, usati per i reindirizzamenti.
- `da_verificare`: dubbi da chiarire con il cliente. Non si vedono nel sito.

## Allineamento (con il pannello)

Il database MySQL è il catalogo ufficiale. Lo zip porta `dati/catalogo.json`; il pannello lo confronta con il database e con l'ultima versione allineata, poi mostra articoli nuovi, modificati e in conflitto. Decide chi usa il pannello: niente si sovrascrive da solo. Il pannello esporta anche il catalogo nello stesso formato, così le modifiche successive partono da lì.
