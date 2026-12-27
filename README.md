# Store ricambi Violi Macchine

Rifacimento di violistore.keyidea.it senza WordPress. PHP 8.3 o superiore, Apache con `mod_rewrite`; MySQL arriva con il pannello.

- **Prova sul computer:** `php -S localhost:8000 index.php`
- **Zip da caricare:** `php strumenti/pacchetto.php FILE.zip`. Si estrae nella cartella principale del dominio. Contiene solo ciò che serve al sito. Il `.htaccess` principale è escluso, perché l'hosting ci scrive la versione di PHP: per la prima installazione si aggiunge `--primo`.
- **Sito di prova:** `nuovoviolistore.keyidea.it`, escluso dai motori di ricerca (`SITO_DI_PROVA` in `lib/base.php`)
- **Anteprima in pagine ferme:** `php strumenti/esporta.php CARTELLA`

| Dove | Cosa |
|---|---|
| `index.php`, `lib/base.php` | Indirizzi, lingua, scelta della pagina |
| `lib/catalogo.php` | Unico punto da cui le pagine leggono il catalogo |
| `lib/viste/` | Le pagine |
| `lib/testi/it.php` | Testi dell'interfaccia per lingua |
| `lib/vecchi-indirizzi.php` | Indirizzi WordPress che non esistono più |
| `dati/catalogo.json` | Categorie e articoli |
| `assets/` | Stile, script, caratteri, foto |

## Catalogo

Riferimento: i 49 articoli di violistore, uno a uno, con le stesse categorie, le stesse opzioni e gli stessi indirizzi.

**Categoria:** `codice`, `nome`, `padre`, `descrizione`, `modelli`, `foto`, `schede` (rimandi a violimacchine.it), `visibile`.

**Articolo:**

- `codice`: è l'indirizzo della pagina e identifica l'articolo per sempre. **Non si cambia**: su questo si basano l'allineamento e i motori di ricerca.
- `categorie`: una o più.
- `dati`: tabella tecnica. `condizioni`: frasi mostrate prima della richiesta.
- `opzioni`: quello che il cliente sceglie. `tipo` è `scelta` (elenco a discesa), `elenco` (pulsanti), `numero` o `testo`; `multipla` ammette più voci, `separa` crea una riga di preventivo per ogni voce, `altra` aggiunge un campo libero.
- `gruppo`: collega articoli gemelli (per esempio le barre da 1,5 a 6 m) con pulsanti per passare dall'uno all'altro.
- `da_verificare`: dubbi da chiarire con il cliente. Non si vedono nel sito.

`/indice.js` (suggerimenti di ricerca) e `/sitemap.xml` si creano da soli dal catalogo.

## Lingue

Le lingue stanno in `LINGUE` (`lib/base.php`). Il selettore nel menù compare da solo quando ce n'è più di una.

## Allineamento (con il pannello)

Il database MySQL è il catalogo ufficiale. Lo zip porta `dati/catalogo.json`; il pannello lo confronta con il database e con l'ultima versione allineata, poi mostra articoli nuovi, modificati e in conflitto. Decide chi usa il pannello: niente si sovrascrive da solo. Il pannello esporta anche il catalogo nello stesso formato, così le modifiche successive partono da lì.
