<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ContentCluster;

/**
 * Growth S2 — "Continua da qui": sceglie UNA sola prosecuzione editoriale
 * forte dopo la lettura di un articolo, o nessuna. Deliberatamente NON un
 * motore di recommendation generico: niente scoring, niente AI/embeddings,
 * niente personalizzazione, un solo candidato per chiamata.
 *
 * Gerarchia dei candidati, in ordine:
 * 1. il prossimo articolo pubblico dello stesso Percorso attivo (riusa
 *    ArticlePathNavigation — nessuna logica di ordering/cluster duplicata
 *    qui, la scelta del Percorso "primario" quando un articolo appartiene a
 *    più Percorsi è già lì, deterministica: is_primary, poi sort_order,
 *    nome, id);
 * 2. una prosecuzione editoriale esplicita in config/article-continuation.php,
 *    con una motivazione testuale;
 * 3. altrimenti, l'articolo più recente della stessa categoria PRINCIPALE
 *    (non le secondarie: un segnale più debole non merita di guidare
 *    l'unica prosecuzione mostrata al lettore).
 *
 * Nessun fallback editoriale generico (es. "featured più recente" senza
 * relazione con l'articolo corrente): un suggerimento scollegato dal tema
 * appena letto è peggio di nessun suggerimento. Restituire null è quindi
 * un esito normale e atteso, non un caso limite da coprire con un
 * ripiego debole.
 */
class ArticleContinuationService
{
    public function __construct(
        private readonly ArticlePathNavigation $pathNavigation
    ) {}

    /**
     * Sentinella per il parametro $pathNavigation: distingue "il chiamante
     * non ha passato nulla, calcolalo qui" da "il chiamante ha passato
     * esplicitamente null", perché null è anche il valore legittimo di
     * ArticlePathNavigation::forArticle() quando l'articolo non appartiene
     * a nessun Percorso attivo — un default `= null` sul parametro
     * renderebbe questi due casi indistinguibili, facendo ricalcolare (ed
     * eseguire una seconda volta) la stessa query ogni volta che la
     * risposta corretta era già "nessun Percorso" (bug trovato proprio
     * cablando questo servizio in ArticleController::show(): la query di
     * ArticlePathNavigation compariva due volte identica nel query log).
     */
    private const NOT_PROVIDED = '__not_provided__';

    /**
     * Contratto compatibile per i chiamanti esistenti: restituisce soltanto
     * l'articolo destinazione.
     *
     * @param  array{cluster:ContentCluster,current_index:int,total:int,previous:?Article,next:?Article,path_url:string}|null|string  $pathNavigation
     */
    public function forArticle(Article $article, $pathNavigation = self::NOT_PROVIDED): ?Article
    {
        return $this->resolveForArticle($article, $pathNavigation)['article'] ?? null;
    }

    /**
     * Risolve la prosecuzione e, soltanto per un'associazione editoriale
     * valida, la sua motivazione. Il controller passa qui la navigazione del
     * Percorso già calcolata, anche quando vale null, per non rieseguire la
     * stessa query.
     *
     * @param  array{cluster:ContentCluster,current_index:int,total:int,previous:?Article,next:?Article,path_url:string}|null|string  $pathNavigation
     * @return array{article:Article,reason:?string}|null
     */
    public function resolveForArticle(Article $article, $pathNavigation = self::NOT_PROVIDED): ?array
    {
        $navigation = $pathNavigation === self::NOT_PROVIDED
            ? $this->pathNavigation->forArticle($article)
            : $pathNavigation;

        if (is_array($navigation) && ($navigation['next'] ?? null) instanceof Article) {
            return [
                'article' => $navigation['next'],
                'reason' => null,
            ];
        }

        return $this->editorialContinuation($article, is_array($navigation) ? $navigation : null)
            ?? $this->categoryContinuation($article, is_array($navigation) ? $navigation : null);
    }

    /**
     * La configurazione è intenzionalmente piccola e fail-open: una riga
     * malformata, un target rimosso o non pubblico non interrompono né la
     * pagina né il fallback di categoria.
     *
     * @param  array{previous:?Article}|null  $navigation
     * @return array{article:Article,reason:string}|null
     */
    private function editorialContinuation(Article $article, ?array $navigation): ?array
    {
        $associations = config('article-continuation', []);

        if (! is_array($associations)) {
            return null;
        }

        $previousId = ($navigation['previous'] ?? null) instanceof Article
            ? $navigation['previous']->id
            : null;
        $candidates = [];

        foreach ($associations as $association) {
            if (! is_array($association)
                || ! isset($association['source_article_id'], $association['target_article_id'], $association['reason'])
                || ! is_int($association['source_article_id'])
                || ! is_int($association['target_article_id'])
                || ! is_string($association['reason'])) {
                continue;
            }

            $sourceId = $association['source_article_id'];
            $targetId = $association['target_article_id'];
            $reason = trim($association['reason']);

            if ($sourceId !== $article->id
                || $sourceId <= 0
                || $targetId <= 0
                || $targetId === $article->id
                || $targetId === $previousId
                || $reason === '') {
                continue;
            }

            $candidates[] = [
                'target_article_id' => $targetId,
                'reason' => $reason,
            ];
        }

        if ($candidates === []) {
            return null;
        }

        // Una sola query bounded per tutti i target strutturalmente validi
        // della sorgente. Article::published() resta il contratto pubblico
        // canonico e preserva l'ordine editoriale delle voci: dopo il fetch
        // si percorrono ancora nell'ordine dichiarato in configurazione.
        $publicTargets = Article::published()
            ->whereIn('id', array_values(array_unique(array_column($candidates, 'target_article_id'))))
            ->get()
            ->keyBy('id');

        foreach ($candidates as $candidate) {
            $target = $publicTargets->get($candidate['target_article_id']);

            if (! $target instanceof Article) {
                continue;
            }

            return [
                'article' => $target,
                'reason' => $candidate['reason'],
            ];
        }

        return null;
    }

    /**
     * @param  array{previous:?Article}|null  $navigation
     * @return array{article:Article,reason:null}|null
     */
    private function categoryContinuation(Article $article, ?array $navigation): ?array
    {
        // Se il Percorso ha già un "precedente" mostrato in pagina, non lo
        // si ripropone qui come se fosse una nuova scoperta: il lettore lo
        // ha appena visto nel blocco di navigazione del Percorso.
        $excludeIds = [$article->id];

        if (($navigation['previous'] ?? null) instanceof Article) {
            $excludeIds[] = $navigation['previous']->id;
        }

        $candidate = Article::published()
            ->where('category', $article->category)
            ->whereNotIn('id', $excludeIds)
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();

        return $candidate ? [
            'article' => $candidate,
            'reason' => null,
        ] : null;
    }
}
