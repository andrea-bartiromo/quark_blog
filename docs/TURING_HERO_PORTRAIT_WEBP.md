# Ritratto hero di Turing: WebP con fallback PNG

> **Stato della sorgente:** il WebP attualmente nella branch è stato generato da un allegato ricevuto nella conversazione. Il suo SHA-256 (`3ae842777ec18d71ea589a993df5b9067439025ab02a1e89c9a9c78dd4ada079`) e il suo peso (3285454 byte) **non coincidono** con il PNG verificato nell'ambiente di produzione (2447599 byte, SHA-256 `e47314c17edb3227d95e6fafda4aa2ccc63e45c0dd204ca58f7e8ce2cd163d01`). Fino alla riconciliazione, questo WebP non deve essere considerato la conversione dell'originale di produzione e non deve essere distribuito.

## Contenuto della modifica

Il ritratto hero di Turing usa un elemento `picture`: i browser che supportano WebP ricevono `alan-turing-portrait.webp`; il PNG presente nel repository rimane nel markup come fallback.

- PNG da usare come riferimento definitivo: `public/assets/img/turing/portraits/alan-turing-portrait.png`, da verificare contro il file di produzione prima della distribuzione.
- Input non riconciliato usato per il WebP corrente: SHA-256 `3ae842777ec18d71ea589a993df5b9067439025ab02a1e89c9a9c78dd4ada079`, 3285454 byte.
- PNG verificato in produzione, dichiarato dall'operatore: SHA-256 `e47314c17edb3227d95e6fafda4aa2ccc63e45c0dd204ca58f7e8ce2cd163d01`, 2447599 byte.
- WebP attualmente in PR: `public/assets/img/turing/portraits/alan-turing-portrait.webp`, SHA-256 `6828ecc7c303cddb904e6d459e0f1402f50184e4c31c753d26e018c3f8b7d02f`, 1122 × 1402 px, 117264 byte.

Il ritratto è una **ricostruzione editoriale generata con IA per Kairus**, non una fotografia storica. Questa informazione è resa esplicita sia nel testo alternativo sia nella didascalia visibile.

Gli altri file pesanti non sono stati convertiti o modificati: richiedono una verifica autonoma dei rispettivi utilizzi.

## Riconciliazione obbligatoria prima della distribuzione

1. ottenere il PNG con SHA-256 `e47314c17edb3227d95e6fafda4aa2ccc63e45c0dd204ca58f7e8ce2cd163d01` come allegato **file** o in un archivio ZIP, non come immagine incollata o ricodificata;
2. confrontarne hash, peso e dimensioni localmente;
3. rigenerare il WebP da quel file;
4. aggiornare SHA, peso, test e PR;
5. solo allora eseguire le verifiche nel layout e considerare l'asset distribuibile.

## Installazione nelle radici pubbliche

Questa PR non esegue copie su server. Dopo la riconciliazione e il merge, l'operatore deve installare il nuovo asset in entrambe le radici quando il checkout Laravel e la document root sono separati:

| Destinazione | File da installare |
| --- | --- |
| `~/kairus_app/public/assets/img/turing/portraits/` | `alan-turing-portrait.webp` |
| `~/public_html/assets/img/turing/portraits/` | `alan-turing-portrait.webp` |

Il PNG esistente deve rimanere in entrambe le directory come fallback. La modalità esatta di rilascio deve usare il processo di deploy approvato; se è richiesta una copia esplicita, copiarla dal checkout già rilasciato e non da una macchina locale.

Verifica post-installazione, da eseguire dall'operatore nell'ambiente di destinazione:

```bash
sha256sum ~/kairus_app/public/assets/img/turing/portraits/alan-turing-portrait.webp
sha256sum ~/public_html/assets/img/turing/portraits/alan-turing-portrait.webp
file ~/kairus_app/public/assets/img/turing/portraits/alan-turing-portrait.webp
```

Il valore atteso del WebP deve essere aggiornato dopo la riconciliazione. Verificare inoltre, in un browser, che il markup scelga WebP e che il PNG continui a comparire in un browser privo di supporto WebP.

## Rollback

Il rollback applicativo più sicuro è il revert del commit di questa PR: ripristina il markup che carica direttamente il PNG e rimuove la protezione del WebP.

Se il rollback deve essere manuale:

1. ripristinare in `resources/views/turing/partials/hero.blade.php` il caricamento diretto del PNG;
2. distribuire prima il template ripristinato;
3. soltanto dopo, rimuovere il WebP dalle due radici pubbliche;
4. lasciare invariato il PNG di produzione verificato.

Non eliminare il PNG durante il rollback: è il fallback.
