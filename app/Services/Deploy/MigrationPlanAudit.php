<?php

namespace App\Services\Deploy;

use Illuminate\Console\OutputStyle;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Cantiere 98 (programma "100 cantieri Kairus"). `migrate --pretend` non è
 * mai invocato in nessun punto di questo repository: oggi l'unico modo per
 * sapere quale SQL eseguirebbero le migrazioni in sospeso è farle girare
 * davvero (o leggere a mano i file in database/migrations). Questo servizio
 * è di sola lettura e non esegue MAI una query reale: `--pretend` calcola
 * l'SQL senza applicarlo.
 *
 * `--force` è necessario insieme a `--pretend`: `MigrateCommand` estende
 * `ConfirmableTrait`, che chiede conferma interattiva quando l'ambiente è
 * "production" — e la chiederebbe ANCHE sotto `--pretend`, bloccando
 * un'invocazione non interattiva (questo comando, `deploy.sh`). Qui
 * `--force` è sicuro esattamente perché `--pretend` garantisce comunque
 * zero esecuzione reale, qualunque sia il valore di `--force` (vedi
 * vendor/laravel/framework/src/Illuminate/Console/ConfirmableTrait.php e
 * .../Database/Migrations/Migrator.php, che sotto pretend si limita a
 * raccogliere le query tramite `DB::pretend()` invece di eseguirle).
 */
class MigrationPlanAudit
{
    public function __construct(private Migrator $migrator) {}

    /**
     * @return array{pending: bool, output: string, repository_missing: bool}
     */
    public function report(): array
    {
        // Trovato in review (Codex, P2), verificato leggendo
        // MigrateCommand::prepareDatabase(): quel metodo crea la tabella
        // "migrations" (CREATE TABLE reale, via 'migrate:install') PRIMA
        // di guardare l'opzione --pretend, se la tabella non esiste
        // ancora — quindi invocare 'migrate --pretend' su un database che
        // non l'ha mai avuta eseguirebbe comunque una scrittura reale,
        // contraddicendo la garanzia di sola lettura di questo servizio.
        // Migrator::repositoryExists() è invece un puro Schema::hasTable(),
        // sicuro da chiamare prima: se manca, ci si ferma qui.
        if (! $this->migrator->repositoryExists()) {
            return [
                'pending' => true,
                'output' => '',
                'repository_missing' => true,
            ];
        }

        $buffer = new BufferedOutput;

        // Passare un OutputStyle già costruito (invece di un BufferedOutput
        // "nudo") impedisce a MigrateCommand di risolverne uno proprio dal
        // container: `Illuminate\Console\Command::execute()` costruisce un
        // OutputStyle tramite il container SOLO quando l'output ricevuto
        // NON è già un'istanza di OutputStyle. Senza questo accorgimento,
        // se questo servizio viene invocato mentre è già in corso un altro
        // comando Artisan (es. `deploy:readiness-report`, o qualunque test
        // che passa da `$this->artisan()`), l'SQL di `migrate --pretend`
        // finirebbe scritto nell'OutputStyle del comando ESTERNO invece che
        // in questo buffer, lasciandolo vuoto e facendo apparire "in
        // sospeso" anche quando non c'è nulla da migrare.
        Artisan::call('migrate', ['--pretend' => true, '--force' => true], new OutputStyle(new ArrayInput([]), $buffer));
        $output = trim($buffer->fetch());

        return [
            'pending' => ! str_contains($output, 'Nothing to migrate'),
            'output' => $output,
            'repository_missing' => false,
        ];
    }
}
