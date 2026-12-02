# Importazione TokNav / T Survey

Fornire uno ZIP dell’intera cartella progetto, dopo aver chiuso il progetto in tSurvey. Il parser seleziona il database dal file PSF; non unisce SDA secondari e non importa i punti eliminati. Lo schema SDA verificato è la versione 16.

L’anteprima mostra il sistema coordinate, i conteggi distinti e nome/codice/Est/Nord/quota/orari/stato GNSS. Origine, tipo, coordinate fonte, osservazioni, precisioni, epoche, configurazioni e RAW/RW5 originali restano conservati. EPSG e riferimento altimetrico non sono assegnati automaticamente.

Le fotografie JPEG/PNG/WebP valide sono mostrate nella galleria del progetto, con i riferimenti ImageTable verificati verso Gis/Images. Sono distinti punti attivi, punti eliminati e foto senza collegamento. Formati/collegamenti non verificati restano nell’archivio e nel verbale. Le immagini BLOB nello SDA sono conservate, senza conversione automatica. Miniature fino a 480 pixel se GD è presente; originali sempre invariati.

L’accesso richiede l’account proprietario, un’importazione completata e un progetto ancora esistente collegato all’archivio. I token di analisi scadono dopo 30 minuti. Le richieste di creazione ripetute non duplicano il progetto.

## Prove locali

Usare un campione esterno al repository e directory di risultato nuove. I test seguenti sono verifiche del campione CampoSAnna: richiedono 13 punti attivi (4 progetto + 9 GNSS), 2 esclusi e 3 fotografie. Non contengono il file utente.

```text
php tests/test-import.php /percorso/CampoSAnna.zip /tmp/controlli-import-nuovi
php tests/test-photos.php /percorso/CampoSAnna.zip /tmp/controlli-foto-nuovi
node tests/test-photo-gallery-ui.mjs /tmp/controlli-foto-nuovi/result.json
```

Ripetere il test fotografico con GD abilitato e senza GD per verificare entrambi i comportamenti. Il collaudo reale sull’hosting ha verificato anteprima/importazione, mappa e salvataggio, galleria, filtri, apertura e download integri. Il ramo MySQL è stato provato con sole tabelle temporanee isolate. La prova su telefono fisico resta da eseguire.

## Pulsanti Progetti

Il selettore dei progetti occupa la riga intera. Sotto sono allineati Apri, Nuovo ed Elimina; gli identificativi e le azioni restano quelli del core ufficiale. L’eliminazione continua a richiedere la conferma prevista dall’applicazione.

## Comandi nel menu

Usare Progetto → Importa progetto TokNav / T Survey oppure Progetto → Fotografie TokNav. I due comandi non sono duplicati nel pannello laterale. Le fotografie si riferiscono al progetto TokNav attualmente aperto; per un progetto privo di archivio viene mostrata l’indicazione di aprirne uno importato.

## Attributi punto e produzione

Il clic su un marker apre il pannello a sinistra anche per i progetti precedenti. Le coordinate attuali UTM ETRS89 sono separate dai valori originali TokNav. I dati GNSS sono mostrati solo quando presenti. Le foto sono filtrate sui collegamenti attivi al source_id del punto; nessuna foto viene assegnata in base alla sola vicinanza o al nome.

Pubblicata la versione 0.7 sul sito cPanel: CampoSAnna importato nel database ufficiale e riaperto con 13 punti e 3 fotografie. La prova su telefono fisico resta da eseguire.

Verifica della scheda: eseguire prima il test importazione, che scrive project.json nella directory privata dei risultati, poi `node tests/test-point-details.mjs /percorso/risultati/project.json`.
