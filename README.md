# Phillo GeoCAD

Versione PHP/cPanel 0.7, aggiornata il 2 dicembre 2026. La base è la copia ufficiale di geocad.rilievogps.it acquisita da cPanel e verificata con due download indipendenti; sono integrate l’importazione TokNav/T Survey, la galleria fotografica e la disposizione Apri / Nuovo / Elimina su una riga.

Il codice storico HTML/Node/Python è recuperabile dalla cronologia Git precedente all’allineamento cPanel. Il caricamento su GitHub non installa questa versione sul sito pubblico.

## Funzioni TokNav

- ZIP della cartella completa → analisi PSF/SDA/RAW/RW5 → anteprima → nuovo progetto nell’account.
- Punti progetto e misure GNSS distinti in modo persistente, con provenienza e dati originali per elaborazioni future.
- Galleria privata con miniature, apertura/scaricamento degli originali e riferimenti ai punti; i punti eliminati non sono ripristinati.
- Sistema di riferimento e quota non reinterpretati automaticamente. Linee/poligoni proprietari conservati nello ZIP senza conversioni non verificate.

## Installazione

Richiede hosting PHP con MySQL e le estensioni indicate in [docs/INSTALLAZIONE.md](docs/INSTALLAZIONE.md). I file applicativi sono nella radice; gli originali dei rilievi, le foto, il database e le credenziali operative sono esclusi dal repository. La configurazione dell’importatore è consegnata disabilitata.

L’archivio privato deve essere esterno alla document root. Non sostituire la configurazione reale di un sito esistente con gli esempi.

## Verifica

La versione 0.7 è pubblicata su https://geocad.rilievogps.it/. Verificati in produzione importazione e riapertura di un progetto, scheda punto e galleria. Prima e dopo il caricamento sono stati confrontati gli hash dei sorgenti. Per le prove locali usare un campione ZIP esterno al repository e seguire [docs/TOKNAV.md](docs/TOKNAV.md). I campioni utente non sono pubblicati.

## Vercel

Questa versione è destinata al server PHP/cPanel. `vercel.json` disabilita le pubblicazioni automatiche da Git per evitare che la sostituzione del vecchio codice avvii un rilascio sul precedente progetto Vercel. Il sito Vercel già pubblicato non viene rimosso. [Configurazione ufficiale](https://vercel.com/docs/project-configuration/git-configuration).

Importazione TokNav e fotografie sono disponibili esclusivamente nel menu a scomparsa Progetto; il pannello laterale mantiene nome/salvataggio, selettore e Apri / Nuovo / Elimina.

Cliccando un punto sulla mappa si apre la scheda Attributi punto a sinistra: nome, codice, coordinate attuali e originali, quote, date, dati GNSS e fotografie associate. Le bozze della produzione sono separate dall’area di prova.
