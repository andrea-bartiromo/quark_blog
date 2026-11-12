# Pilot partecipativo: “Secondo te cosa succede?”

## Scopo e limiti

Pilot locale e facoltativo per l’articolo #32, “Perché il microonde scalda il cibo?”. Non è un motore di quiz e non aggiunge tabelle, migrazioni, tracking, cookie, localStorage, chiamate di rete, punteggi, classifiche, account o notifiche.

Il pilot è **disattivato per default**. Quando è disattivato non monta CSS, JavaScript, markup o spazio nella pagina articolo.

## Attivazione locale

In un ambiente locale isolato, senza modificare produzione:

~~~powershell
$env:KAIRUS_MICROWAVE_PARTICIPATION_ENABLED = 'true'
php artisan serve
~~~

Aprire l’articolo #32 nel browser locale. L’attivazione è limitata dal servizio a `article_id = 32`; il flag da solo non abilita altri articoli.

Per disattivarlo, chiudere il terminale o:

~~~powershell
Remove-Item Env:KAIRUS_MICROWAVE_PARTICIPATION_ENABLED -ErrorAction SilentlyContinue
~~~

## Inserimento nel corpo

Il corpo salvato non è modificato. Per il solo articolo abilitato il servizio cerca il primo `<h2>` il cui testo coincide **esattamente** con una delle due varianti approvate:

> Da dove arrivano le microonde

> Da dove arrivano le microonde.

Gli attributi HTML del titolo non influiscono sul confronto. Non è usato alcun fuzzy matching generico. Il frammento viene inserito immediatamente prima di quel titolo. Non usa offset in byte né sostituzioni globali. Se l’articolo cambia e l’ancora non esiste più, il pilot non viene reso: la lettura rimane integra, ma la posizione va rivista prima di un rilascio.

## Accessibilità e degrado

- controlli radio nativi in `fieldset`/`legend`;
- conferma disabilitata fino a una selezione;
- messaggio testuale di coincidenza/non coincidenza, non soltanto colore;
- feedback con `aria-live`, senza navigazione automatica;
- salta/continua portano al punto di ripresa e gli assegnano il focus;
- preferenza per movimento ridotto rispettata: JavaScript usa `behavior: 'auto'` invece di `smooth` quando la preferenza è attiva;
- senza JavaScript tutte e tre le domande restano leggibili, con `details` nativi per risposta, spiegazione e fonte;
- un errore nello script non impedisce la lettura dell’articolo.

## Verifica locale richiesta

~~~powershell
php artisan test --filter=MicrowaveParticipationPilotTest
.\vendor\bin\pint --test `
  app\Services\MicrowaveParticipationPilot.php `
  app\Http\Controllers\ArticleController.php `
  tests\Feature\MicrowaveParticipationPilotTest.php
git diff --check origin/main...HEAD
~~~

Verifiche manuali ancora richieste, da registrare prima della review:

1. pilot spento: HTML dell’articolo invariato;
2. pilot acceso: solo #32, davanti all’ancora semantica;
3. viewport 390 px e desktop: introduzione, una domanda, feedback, conclusione;
4. Tab, radio, invio/spazio, focus di skip/chiusura e riavvio, inclusa la preferenza di movimento ridotto;
5. assenza di scelta, scelta corretta e non corretta;
6. pagina con JavaScript disabilitato;
7. assenza di richiesta di rete aggiuntiva e persistenza browser;
8. zoom 200%.

Test aggiunti ma **non ancora eseguiti** in questo ambiente: variante dell’heading effettivo con punto, attributi HTML e accenti; lettere A/B/C della risposta corretta; configurazione `anchor_headings` con valori non stringa ignorati. Gli screenshot e le verifiche manuali restano mancanti.

### Diagnosi warning

La validazione precedente ha rilevato tre warning `file_get_contents`; non sono classificati come innocui o risolti. Per mostrare percorso e stack completi nella prossima esecuzione locale:

~~~powershell
php artisan test --filter=MicrowaveParticipationPilotTest --display-warnings 2>&1 |
  Tee-Object -FilePath .\microwave-pilot-warnings.log
~~~

Conservare l'output nel report della PR e diagnosticare il file indicato prima di valutare l'esito come pulito.

## Rollback del solo pilot

Impostare il flag a `false` o rimuoverlo dalla configurazione della release. Poiché il body e il database non sono toccati, il rollback elimina il markup del pilot senza riclassificare dati editoriali. Un rollback del codice resta ordinario e non richiede migrazioni.

## Non incluso

Non sono verificate qui copertura screen reader, prestazioni misurate, né screenshots reali: richiedono la prova manuale locale. CI completa resta non validata per il blocco billing/spesa; nessuna Action è stata avviata o ripetuta.

## Revisione dopo la prova del lettore — 12 novembre 2026

Sul commit `74f58227b5d88d42f746ed89cca270e991d23726`, la validazione
Windows con vendor autonoma ha superato 7 test / 21 assertion, Pint sui
4 file e i controlli diff, senza warning riportati e con checkout pulito.
Il precedente errore di risoluzione delle classi dipendeva dalla junction
vendor che caricava App e Tests da un altro checkout.

La prova del componente isolato ha confermato i tre feedback B/C/A e la
chiusura. Il lettore ha segnalato un pulsante inizialmente invisibile
(variabili del tema assenti nella pagina dimostrativa), una ripresa della
lettura impercettibile e un aspetto troppo generico.

Questo follow-up:

- aggiunge valori di riserva per colori, bordi, font e raggi, conservando
  la precedenza ai token Kairus quando presenti;
- introduce un piccolo SVG decorativo inline e l'apertura “Il timer suona.
  Ma il centro è davvero caldo?”, senza asset esterni o animazioni;
- distingue meglio opzioni, selezione e spiegazioni;
- mantiene il link nativo al punto di ripresa; con JavaScript, focalizza
  l'h2 successivo quando presente, altrimenti il marcatore stesso;
- mostra “Riprendi da qui: dentro il forno.” per rendere percepibile il
  passaggio anche quando lo scorrimento è minimo;
- legge la preferenza di movimento ridotto al momento del clic;
- mantiene il reset di domande e feedback e nasconde la nota al riavvio.

Verifiche di questo follow-up: sintassi JavaScript controllata con Node.
PHP/Pint non disponibili nell'ambiente di modifica; devono essere
rieseguiti localmente sul nuovo commit. Il tentativo di prova automatica
Chromium è stato bloccato dall'ambiente prima dell'apertura del browser:
non costituisce una verifica visuale o funzionale superata.

Da verificare sul nuovo commit: flusso B/C/A, reset, skip e CTA con focus
sul titolo, preferenza movimento ridotto, desktop/390 px, zoom 200%,
tastiera, fallback senza JavaScript e integrazione nel tema reale.
La pagina dimostrativa isolata non sostituisce l'articolo completo.
CI completa ancora non validata. Nessun merge o deploy.
