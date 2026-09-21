<?php

namespace App\Console\Commands;

use App\Services\Deploy\MigrationPlanAudit;
use Illuminate\Console\Command;

/**
 * Cantiere 98 (programma "100 cantieri Kairus"). Anteprima di sola lettura
 * (dry-run) dell'SQL che le migrazioni in sospeso eseguirebbero, senza mai
 * eseguirlo davvero — stesso principio di sola lettura già applicato da
 * DeploySyncPlan (Missione 10) alla sincronizzazione degli asset statici.
 * Nessuno strumento di questo repository invocava finora `migrate
 * --pretend`: senza questo comando, l'unico modo per vedere l'SQL di un
 * rilascio prima di eseguirlo davvero era farlo girare per davvero.
 *
 * Solo informativo, come `deploy:verify-persistent-storage` e
 * `deploy:verify-database-backup`: un rilascio con migrazioni in sospeso
 * non è di per sé un errore (è la condizione normale prima di eseguire
 * `migrate --force`), ma l'operatore deve poter vedere l'SQL PRIMA di
 * lanciarlo, non solo esserne informato con un elenco di nomi di file.
 */
class DeployMigrationPlan extends Command
{
    protected $signature = 'deploy:migration-plan';

    protected $description = 'Anteprima di sola lettura (migrate --pretend) dell\'SQL che le migrazioni in sospeso eseguirebbero. Non esegue mai alcuna query reale.';

    public function handle(MigrationPlanAudit $audit): int
    {
        $report = $audit->report();

        if ($report['repository_missing']) {
            $this->warn('La tabella delle migrazioni ("migrations") non esiste ancora su questo database: calcolarne l\'anteprima con "migrate --pretend" la creerebbe per davvero (MigrateCommand::prepareDatabase() esegue "migrate:install" PRIMA di applicare --pretend, incondizionatamente). Per restare di sola lettura, questo comando si ferma qui senza invocare "migrate --pretend".');
            $this->line('Eseguire "php artisan migrate:install" esplicitamente, poi richiedere di nuovo questa anteprima.');

            return self::FAILURE;
        }

        if (! $report['pending']) {
            $this->info('Nessuna migrazione in sospeso.');

            return self::SUCCESS;
        }

        $this->warn('Migrazioni in sospeso: anteprima SQL (migrate --pretend — nessuna query eseguita davvero).');
        $this->line($report['output']);
        $this->newLine();

        // Cantiere 98, review Codex (P2): sotto --pretend anche le SELECT
        // restituiscono zero righe invece di eseguire davvero (vedi
        // Illuminate\Database\Connection::select(), che sotto pretending()
        // ritorna [] senza interrogare il database). Una migrazione che
        // decide quali INSERT/UPDATE eseguire in base a una lettura
        // precedente (pluck()/first()/get() — nel repository:
        // 2026_07_16_060219_add_unsubscribe_token_to_newsletter_table.php,
        // 2026_08_08_090000_create_article_slug_redirects_table.php) mostra
        // qui SOLO lo schema/DDL, MAI quell'SQL condizionale: questo limite
        // è intrinseco a --pretend stesso, non risolvibile senza eseguire
        // query reali (che vanificherebbe la garanzia di sola lettura di
        // questo comando) — va quindi reso visibile, non nascosto.
        $this->comment('Nota: sotto --pretend anche le query di lettura (SELECT) non vengono eseguite — se una migrazione in sospeso decide i propri INSERT/UPDATE in base al risultato di una lettura precedente, quell\'SQL condizionale NON compare in questa anteprima. Verificare a mano il contenuto delle migrazioni in sospeso in questi casi.');

        // Cantiere 98, review Codex (P2): --pretend (tramite DB::pretend())
        // intercetta SOLO le query instradate attraverso la connessione
        // database di Laravel. Una migrazione che scrive un file, effettua
        // una chiamata HTTP, mette in coda un job o usa PDO direttamente
        // eseguirebbe comunque quell'effetto per davvero — nessuna
        // migrazione di questo repository lo fa oggi (verificato), ma
        // rilevarlo in generale richiederebbe isolare/sandboxare
        // l'esecuzione delle migrazioni, il che va oltre lo scopo di
        // questo comando di sola anteprima SQL.
        // Cantiere 98, review Codex (P2): --pretend (tramite DB::pretend())
        // intercetta SOLO le query instradate attraverso la connessione
        // database di Laravel. Una migrazione che scrive un file, effettua
        // una chiamata HTTP, mette in coda un job o usa PDO direttamente
        // eseguirebbe comunque quell'effetto per davvero — nessuna
        // migrazione di questo repository lo fa oggi (verificato), ma
        // rilevarlo in generale richiederebbe isolare/sandboxare
        // l'esecuzione delle migrazioni, il che va oltre lo scopo di
        // questo comando di sola anteprima SQL.
        $this->comment('Nota: --pretend intercetta solo le query verso il database — un eventuale effetto collaterale non-database di una migrazione in sospeso (scrittura file, chiamata HTTP, job in coda, PDO diretto) verrebbe comunque eseguito per davvero da questa anteprima. Verificare a mano il codice delle migrazioni in sospeso prima di affidarsi ciecamente a questo output.');

        return self::FAILURE;
    }
}
