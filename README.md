# Giusti Riccardo

[giustiriccardo.it](https://giustiriccardo.it) è il portfolio letterario di Giusti Riccardo. Raccoglie libri, storie e fotografie dell’autore.

Il sito è sviluppato con Vue, PHP e MySQL.

Per abilitare i link di acquisto su un database esistente, eseguire una volta `database/upgrade-book-purchase-url.sql` prima di aggiornare l’API. Le nuove installazioni includono già la colonna in `database/schema.sql`.

## Libri multilingua

Su un database esistente, eseguire una volta `database/upgrade-book-languages.sql` prima di aggiornare l’API. Lo schema per le nuove installazioni include già le colonne. I libri esistenti mantengono il proprio indirizzo e ricevono l’italiano come lingua principale, modificabile nell’editor.

Per riunire più edizioni, aprire il libro da mantenere, scegliere **Aggiungi lingua** e usare **Copia da un libro** per importare i contenuti principali di un’altra scheda. Salvare, verificare la variante e nascondere la scheda duplicata. La copia è indipendente e non modifica il libro di origine.

Categoria, ordine e visibilità sono comuni. Ogni lingua ha titolo, sinossi, copertina, link di acquisto e capitoli propri. Il selettore conserva la lingua nell’indirizzo della scheda e dei capitoli, ad esempio `#/book/1?lang=en`.
