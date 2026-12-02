# Installazione su PHP/cPanel

1. Preparare una copia separata del sito e un database di collaudo; salvare il database e la configurazione operativa prima di un aggiornamento.
2. Usare PHP >= 8.1 con PDO MySQL, PDO SQLite, ZipArchive, SimpleXML/DOM e mbstring. GD abilita le miniature; senza GD restano disponibili gli originali. Il collaudo dell’importazione è stato eseguito sull’hosting con PHP 8.2.36.
3. Per una nuova installazione copiare `config/config.example.php` in `config/config.php` e configurare database, posta, URL e chiave Google Maps. Per un aggiornamento conservare il file operativo esistente. Seguire il flusso di installazione/account dell’applicazione.
4. Configurare `config/toknav-import.php`: percorso assoluto privato, esterno alla document root e non esposto da domini o alias. `core_hooks_verified` è già true per questo codice; portare `enabled` a true nell’ambiente da collaudare.
5. Per gli ZIP: upload_max_filesize=64M, post_max_size=70M, memory_limit=256M e max_execution_time=120. Le direttive applicative sono in .htaccess; verificarne i valori effettivi nell’hosting.
6. Caricare solo i file applicativi. Non caricare docs/, tests/, manifest o file di sviluppo nella document root. Non caricare campioni, credenziali o database in GitHub.
7. Verificare autenticazione, creazione/apertura/salvataggio progetto, importazione, galleria e isolamento degli account prima dell’attivazione pubblica. Provare anche un telefono fisico.

Il salvataggio dei progetti usa lo schema MySQL esistente; l’importatore non richiede nuove tabelle. L’archivio originale e le miniature sono privati e vanno inclusi nei backup. L’eliminazione di un progetto dal core non cancella automaticamente l’archivio: applicare una politica di conservazione adatta all’uso.

La sottocartella di prova usata per il collaudo dispone di un archivio progetti separato; i suoi adattamenti SQLite e le sue pagine diagnostiche non fanno parte di questa versione ufficiale. Nessuna credenziale dell’hosting è inclusa.
