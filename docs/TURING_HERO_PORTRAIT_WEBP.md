# Ritratto hero di Turing: WebP con fallback PNG

## Sorgente riconciliata

Il PNG ricevuto in ZIP è stato verificato localmente e corrisponde al file atteso:

| Elemento | Valore |
| --- | --- |
| Percorso | `public/assets/img/turing/portraits/alan-turing-portrait.png` |
| SHA-256 PNG | `e47314c17edb3227d95e6fafda4aa2ccc63e45c0dd204ca58f7e8ce2cd163d01` |
| Peso PNG | 2447599 byte |
| Dimensioni PNG | 1122 × 1402 px |
| Git blob SHA del PNG | `fcc801fc1394fa9490068ee73de4ef551af85a2d` |

Il Git blob SHA calcolato dal PNG nel ZIP coincide con il blob del PNG già presente nel repository. Il precedente allegato con SHA-256 `3ae842777ec18d71ea589a993df5b9067439025ab02a1e89c9a9c78dd4ada079` era un PNG diverso a livello di byte (RGBA anziché RGB), ma il confronto pixel-per-pixel ha dato errore assoluto zero e RMSE zero. Non è più usato come sorgente di riferimento.

## WebP generato

Il WebP è stato rigenerato dal PNG verificato, usando ImageMagick a qualità 82:

| Elemento | Valore |
| --- | --- |
| Percorso | `public/assets/img/turing/portraits/alan-turing-portrait.webp` |
| SHA-256 WebP | `6828ecc7c303cddb904e6d459e0f1402f50184e4c31c753d26e018c3f8b7d02f` |
| Peso WebP | 117264 byte |
| Dimensioni WebP | 1122 × 1402 px |
| Git blob SHA del WebP | `1cba1e28f9eddf767de4961d840ff467119c9228` |

Il WebP rigenerato è byte-identico al WebP già caricato nella branch: non è stato necessario sostituire il blob, perché la rigenerazione dalla sorgente corretta produce esattamente lo stesso file finale. Il PNG originale rimane invariato nel repository e come fallback nel markup.

Il ritratto è una **ricostruzione editoriale generata con IA per Kairus**, non una fotografia storica. Questa informazione è resa esplicita sia nel testo alternativo sia nella didascalia visibile.

Gli altri file pesanti non sono stati convertiti o modificati: richiedono una verifica autonoma dei rispettivi utilizzi.

## Installazione nelle radici pubbliche

Questa PR non esegue copie su server. Dopo il merge, l'operatore deve installare il nuovo asset in entrambe le radici quando il checkout Laravel e la document root sono separati:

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

Entrambi gli SHA-256 devono corrispondere al valore WebP riportato sopra. Verificare inoltre, in un browser, che il markup scelga WebP e che il PNG continui a comparire in un browser privo di supporto WebP.

## Rollback

Il rollback applicativo più sicuro è il revert del commit di questa PR: ripristina il markup che carica direttamente il PNG e rimuove la protezione del WebP.

Se il rollback deve essere manuale:

1. ripristinare in `resources/views/turing/partials/hero.blade.php` il caricamento diretto del PNG;
2. distribuire prima il template ripristinato;
3. soltanto dopo, rimuovere il WebP dalle due radici pubbliche;
4. lasciare invariato il PNG originale verificato.

Non eliminare il PNG durante il rollback: è il fallback e l'originale conservato.
