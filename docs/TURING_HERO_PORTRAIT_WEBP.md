# Ritratto hero di Turing: WebP con fallback PNG

## Contenuto della modifica

Il ritratto hero di Turing usa un elemento `picture`: i browser che supportano WebP ricevono `alan-turing-portrait.webp`; il PNG originale rimane nel repository e nel markup come fallback.

- PNG di origine: `public/assets/img/turing/portraits/alan-turing-portrait.png`
- SHA-256 del PNG verificato: `3ae842777ec18d71ea589a993df5b9067439025ab02a1e89c9a9c78dd4ada079`
- WebP generato: `public/assets/img/turing/portraits/alan-turing-portrait.webp`
- SHA-256 del WebP: `6828ecc7c303cddb904e6d459e0f1402f50184e4c31c753d26e018c3f8b7d02f`
- Dimensioni di entrambi: 1122 × 1402 px
- WebP: 117264 byte; il PNG originale non viene modificato né cancellato.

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
4. lasciare invariato il PNG originale.

Non eliminare il PNG durante il rollback: è il fallback e l'originale conservato.
