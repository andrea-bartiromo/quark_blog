<?php

namespace App\Services\EditorialAlerts;

use App\Models\Article;
use App\Models\AuditFindingStatus;
use App\Models\ConceptQuestion;
use App\Models\NotFoundHit;
use App\Services\ContentGraph\ConceptQuestionReadinessService;
use App\Services\InternalLinking\ScheduledLinkWarnings;
use App\Services\PublicPages\MediaFindingRepair;
use App\Services\PublicPages\NotFoundEvidence;
use App\Services\PublicPages\PublicLinkRepairService;

class EditorialAlertChecks
{
    private const MEDIA_LABELS = [
        'alt_text' => 'Testo alternativo', 'credit' => 'Credito', 'source' => 'Fonte',
        'source_url' => 'URL della fonte', 'license' => 'Licenza',
    ];

    public function __construct(
        private readonly ConceptQuestionReadinessService $questions,
        private readonly ScheduledLinkWarnings $links,
        private readonly MediaFindingRepair $media,
        private readonly NotFoundEvidence $notFound,
        private readonly PublicLinkRepairService $publicRepairs,
    ) {}

    public function question(ConceptQuestion $question): ?array
    {
        $findings = array_values(array_filter($this->questions->evaluate($question)['findings'],
            fn (array $finding) => $finding['code'] !== ConceptQuestionReadinessService::STATUS_NOT_APPROVED));
        if ($findings === []) {
            return null;
        }

        $target = $question->targetArticle;
        $url = route('admin.concepts.edit', $question->concept_id, false);
        $proof = [];
        foreach ($findings as $finding) {
            $field = match ($finding['code']) {
                ConceptQuestionReadinessService::ANSWER_MISSING => 'answer_summary',
                ConceptQuestionReadinessService::TARGET_MISSING,
                ConceptQuestionReadinessService::TARGET_NOT_PUBLISHED => 'target_article_id',
                default => null,
            };
            $proof[] = [
                'text' => $finding['message'].($finding['code'] === ConceptQuestionReadinessService::TARGET_NOT_PUBLISHED && $target
                    ? " Articolo #{$target->id} «{$target->title}»." : ''),
                'url' => $field ? $url.'#question-'.$question->id.'-'.$field : $url.'#status',
            ];
        }

        return [
            'title' => $question->question,
            'reason' => 'La domanda del Concept richiede una verifica prima dell’approvazione.',
            'proof' => $proof,
            'action' => 'Completa i campi indicati e verifica la domanda prima di approvarla.',
            'manual_url' => $proof[0]['url'],
            'changes' => [],
            'basis' => ['target' => $target?->id, 'status' => $target?->status, 'date' => $target?->published_at?->toIso8601String()],
        ];
    }

    public function scheduled(Article $article): ?array
    {
        $links = collect($this->links->findingsForArticle($article))->sortBy('slug')->values()->all();
        if ($links === []) {
            return null;
        }

        return [
            'title' => $article->title,
            'reason' => 'Il collegamento sarebbe visibile prima della sua destinazione.',
            'proof' => array_map(fn (array $link) => ['text' => '/articolo/'.$link['slug'].' · '.$link['message']], $links),
            'action' => 'Rivedi il collegamento nel corpo dell’articolo.',
            'manual_url' => route('admin.articles.edit', $article, false).'#body',
            'changes' => [],
            'basis' => array_map(fn (array $link) => array_diff_key($link, ['message' => true]), $links),
        ];
    }

    public function mediaRows(array $ids, bool $lock = false): array
    {
        $checks = [];
        foreach ($this->media->inspect($ids, $lock) as $id => $row) {
            $item = $row['media'];
            $articleId = $row['article_id'];
            $conflicts = array_intersect_key(self::MEDIA_LABELS, array_flip($row['conflicts']));
            $proof = [
                ['text' => 'File in Libreria Media · '.$item->disk_name],
                ['text' => match (true) {
                    count($row['article_ids']) > 1 => 'Lo stesso percorso è usato da più copertine.',
                    $articleId === null => 'Nessuna copertina associata allo stesso percorso.',
                    ! $row['same_file'] => 'Il file della copertina non è verificabile nella radice pubblica.',
                    default => "Stesso file della copertina di «{$row['article_title']}» (articolo #{$articleId}).",
                }],
            ];
            if (! $row['complete_after']) {
                $proof[] = ['text' => 'Manca un credito accompagnato da una fonte o da un URL documentato.'];
            }
            $changes = [];
            foreach ($row['changes'] as $field => $value) {
                $changes[] = [
                    'field' => self::MEDIA_LABELS[$field],
                    'before' => $row['current'][$field],
                    'after' => $value,
                    'origin' => "Copertina dell’articolo #{$articleId} · ".$this->media->sourceField($field),
                ];
            }
            foreach ($conflicts as $field => $label) {
                $proof[] = ['text' => "{$label} · Media «{$row['current'][$field]}», copertina «".$row['documented'][$this->media->sourceField($field)].'».'];
            }

            $checks[$id] = [
                'title' => $item->filename,
                'reason' => $conflicts === [] ? 'La scheda Media ha dati editoriali mancanti.' : 'L’attribuzione del Media e della copertina è discordante.',
                'proof' => $proof,
                'action' => $changes === [] ? 'Apri la scheda Media e verifica credito, fonte e licenza.' : 'Copia i valori documentati della copertina nei campi vuoti.',
                'manual_url' => route('admin.media', ['item' => $id, 'folder' => $item->media_folder_id], false).'#dettagli-'.$id,
                'changes' => $changes,
                'basis' => [$row['article_ids'], $row['current'], $row['documented'], $row['same_file'], $row['file_digest']],
                'values' => $row['changes'],
            ];
        }

        return $checks;
    }

    public function notFound(NotFoundHit $hit, ?array $row = null): ?array
    {
        if (AuditFindingStatus::where('finding_key', 'not_found|'.$hit->path_hash)->value('status') === AuditFindingStatus::STATUS_DISMISSED) {
            return null;
        }

        $row ??= $this->notFound->inspect($hit, $this->notFound->articleSourcesFor([$hit->path])[$hit->path] ?? []);
        if ($row['classification'] !== NotFoundEvidence::VERIFIED) {
            return null;
        }

        $plan = $this->publicRepairs->plan($hit, $row);
        $changes = $plan ? [[
            'field' => $plan['kind'] === 'redirect' ? 'Redirect HTTP 301' : 'Collegamento nel corpo',
            'before' => $plan['kind'] === 'redirect' ? $plan['path'].' (HTTP 404)' : $plan['before'],
            'after' => $plan['kind'] === 'redirect' ? $plan['target'] : $plan['after'],
            'origin' => $plan['proof'],
        ]] : [];
        unset($plan['body']);

        return [
            'title' => $hit->path,
            'reason' => 'Il Registro 404 ha verificato un impatto pubblico.',
            'proof' => [['text' => $row['proof']]],
            'action' => match ($plan['kind'] ?? null) {
                'redirect' => 'Ripristina un redirect diretto verso l’articolo verificato.',
                'link' => 'Sostituisci il collegamento con il percorso pubblico verificato.',
                default => 'Verifica il percorso e la prova nel Registro 404.',
            },
            'manual_url' => isset($row['source_article'])
                ? route('admin.articles.edit', $row['source_article'], false).'#body'
                : route('admin.public-health.not-found', ['hit' => $hit->id], false),
            'changes' => $changes,
            'basis' => [$row['source_article'], $row['target_article'] ?? null, $row['http_status'], $plan['fingerprint'] ?? null],
            'plan' => $plan,
        ];
    }
}
