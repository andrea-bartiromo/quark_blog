<?php

namespace App\Console\Commands;

use App\Services\PublicPages\PublicSeoIntegrityAudit;
use Illuminate\Console\Command;

class PublicSeoIntegrityAuditReport extends Command
{
    protected $signature = 'pages:seo-integrity-audit
                            {--json : Restituisce il risultato in formato JSON}';

    protected $description = 'Audita canonical, robots.txt e sitemap pubbliche con severità P0/P1/P2. Sola lettura.';

    public function handle(PublicSeoIntegrityAudit $audit): int
    {
        $results = $audit->audit();

        if ($this->option('json')) {
            $this->line(json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        $this->table(
            ['Elemento', 'URL', 'Severità', 'Finding'],
            array_map(fn (array $result) => [
                $result['key'],
                $result['url'] ?? 'Non disponibile',
                $result['severity'] ?? '—',
                $result['findings'] === [] ? '—' : implode(' | ', $result['findings']),
            ], $results)
        );

        return self::SUCCESS;
    }
}
