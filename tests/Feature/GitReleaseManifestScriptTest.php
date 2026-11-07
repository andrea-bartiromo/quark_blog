<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Prompt 017 (150-prompt deploy-hardening program):
 * scripts/git-release-manifest.sh produces a deterministic A/M/D manifest
 * (in the exact TSV format scripts/selective-deploy-backup.sh consumes)
 * between two commits, with no implicit rename collapsing.
 */
class GitReleaseManifestScriptTest extends TestCase
{
    private static ?bool $bashAvailable = null;

    private string $repo;

    private string $script;

    /** @var list<string> */
    private array $extraPaths = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureBashAvailable();

        $this->repo = storage_path('framework/testing/git-release-manifest-'.bin2hex(random_bytes(6)));
        $this->script = base_path('scripts/git-release-manifest.sh');

        File::ensureDirectoryExists($this->repo);
        $this->git(['init', '--quiet', '--initial-branch=main']);
        $this->git(['config', 'user.email', 'test@example.test']);
        $this->git(['config', 'user.name', 'Test']);
    }

    protected function tearDown(): void
    {
        if (isset($this->repo)) {
            File::deleteDirectory($this->repo);
        }

        foreach ($this->extraPaths as $path) {
            if (is_dir($path)) {
                File::deleteDirectory($path);
            } elseif (is_file($path)) {
                @unlink($path);
            }
        }

        parent::tearDown();
    }

    private function ensureBashAvailable(): void
    {
        if (self::$bashAvailable === null) {
            self::$bashAvailable = $this->probeBashCapability();
        }

        if (! self::$bashAvailable) {
            $this->markTestSkipped('No functional Bash shell is available in this environment.');
        }
    }

    private function probeBashCapability(): bool
    {
        try {
            $process = new Process(['bash', '-lc', 'printf ok']);
            $process->setTimeout(5);
            $process->run();

            return $process->isSuccessful() && trim($process->getOutput()) === 'ok';
        } catch (\Throwable) {
            return false;
        }
    }

    private function git(array $args): string
    {
        $process = new Process(['git', '-C', $this->repo, ...$args]);
        $process->mustRun();

        return trim($process->getOutput());
    }

    private function commit(string $message): string
    {
        $this->git(['add', '-A']);
        $this->git(['commit', '--quiet', '-m', $message]);

        return $this->git(['rev-parse', 'HEAD']);
    }

    private function runManifest(string $from, string $to): Process
    {
        $process = new Process([
            'bash', $this->script,
            '--from', $from,
            '--to', $to,
            '--repo', $this->repo,
        ]);
        $process->run();

        return $process;
    }

    public function test_generates_a_deterministic_manifest_for_added_modified_and_deleted_paths(): void
    {
        File::ensureDirectoryExists($this->repo.'/public/css');
        File::ensureDirectoryExists($this->repo.'/app');
        File::put($this->repo.'/app/Config.php', "old-config\n");
        File::put($this->repo.'/public/css/site.css', "old-css\n");
        $from = $this->commit('base');

        // Modified.
        File::put($this->repo.'/app/Config.php', "new-config\n");
        // Deleted.
        File::delete($this->repo.'/public/css/site.css');
        // Added.
        File::put($this->repo.'/public/css/new-feature.css', "new-feature\n");
        $to = $this->commit('release');

        $process = $this->runManifest($from, $to);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $lines = array_values(array_filter(explode("\n", trim($process->getOutput()))));
        sort($lines);

        $this->assertSame([
            "app\tapp/Config.php",
            "app\tpublic/css/new-feature.css",
            "app\tpublic/css/site.css",
            "public\tcss/new-feature.css",
            "public\tcss/site.css",
        ], $lines);
    }

    /**
     * Revisione Codex su PR #535: un percorso Git sotto public/ corrisponde,
     * dopo un deploy reale, a DUE copie fisiche — l'albero applicativo
     * (public_path(), scope "app" nel formato manifest consumato da
     * scripts/selective-deploy-backup.sh) e la radice realmente servita da
     * Apache (scope "public"). Emettere solo una delle due righe lascia
     * l'altra radice fuori da backup/rollback — esattamente la divergenza a
     * due alberi che questo strumento esiste per prevenire (vedi
     * SelectiveDeployBackupScriptTest::test_rollback_restores_public_premium_css_on_both_roots_and_the_revision_token_together).
     * Verificato qui in isolamento, per ciascuna delle tre classi A/M/D.
     */
    public function test_every_changed_path_under_public_produces_both_an_app_and_a_public_entry(): void
    {
        File::ensureDirectoryExists($this->repo.'/public/css');
        File::put($this->repo.'/public/css/modified.css', "old\n");
        File::put($this->repo.'/public/css/deleted.css', "old\n");
        $from = $this->commit('base');

        File::put($this->repo.'/public/css/modified.css', "new\n");
        File::delete($this->repo.'/public/css/deleted.css');
        File::put($this->repo.'/public/css/added.css', "new\n");
        $to = $this->commit('release');

        $process = $this->runManifest($from, $to);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $lines = array_values(array_filter(explode("\n", trim($process->getOutput()))));
        sort($lines);

        $this->assertSame([
            "app\tpublic/css/added.css",
            "app\tpublic/css/deleted.css",
            "app\tpublic/css/modified.css",
            "public\tcss/added.css",
            "public\tcss/deleted.css",
            "public\tcss/modified.css",
        ], $lines);
    }

    /**
     * Revisione Codex su PR #535: `--name-status` senza `-z` C-quota i
     * percorsi con byte non-ASCII o caratteri di controllo (es. un tab nel
     * nome), scrivendo quella grafia quotata — letteralmente, comprese le
     * virgolette — nel manifest. Il consumer (selective-deploy-backup.sh)
     * cercherebbe poi un percorso che non esiste mai su disco, quindi
     * backup/rollback lo saltano silenziosamente. `-z` emette record
     * NUL-delimitati senza alcuna quotatura.
     */
    public function test_a_filename_with_non_ascii_bytes_is_never_c_quoted_in_the_output(): void
    {
        File::ensureDirectoryExists($this->repo.'/public/css');
        File::put($this->repo.'/public/css/.gitkeep', '');
        $from = $this->commit('base');

        $oddName = "public/css/caff\xc3\xa8.css";
        File::put($this->repo.'/'.$oddName, "new\n");
        $to = $this->commit('release');

        $process = $this->runManifest($from, $to);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $output = $process->getOutput();

        $this->assertStringNotContainsString('"', $output, 'Git must never be allowed to C-quote a path into the manifest — the quoted spelling does not exist on disk.');
        $this->assertStringContainsString("app\tpublic/css/caff\xc3\xa8.css", $output);
        $this->assertStringContainsString("public\tcss/caff\xc3\xa8.css", $output);
    }

    public function test_a_pure_rename_is_never_collapsed_and_surfaces_both_the_old_and_the_new_path(): void
    {
        File::ensureDirectoryExists($this->repo.'/app');
        File::put($this->repo.'/app/OldName.php', str_repeat("identical content line\n", 20));
        $from = $this->commit('base');

        $this->git(['mv', 'app/OldName.php', 'app/NewName.php']);
        $to = $this->commit('rename');

        $process = $this->runManifest($from, $to);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $lines = array_values(array_filter(explode("\n", trim($process->getOutput()))));
        sort($lines);

        $this->assertSame([
            "app\tapp/NewName.php",
            "app\tapp/OldName.php",
        ], $lines, 'A rename must never be collapsed into a single line that silently drops the old path.');
    }

    public function test_a_type_change_is_refused_rather_than_guessed_at(): void
    {
        $this->ensureSymlinkSupported();

        File::ensureDirectoryExists($this->repo.'/app');
        File::put($this->repo.'/app/target.txt', "content\n");
        File::put($this->repo.'/app/link-or-file.php', "was a regular file\n");
        $from = $this->commit('base');

        File::delete($this->repo.'/app/link-or-file.php');
        symlink('target.txt', $this->repo.'/app/link-or-file.php');
        $to = $this->commit('type-change');

        $process = $this->runManifest($from, $to);

        $this->assertFalse($process->isSuccessful());
        $this->assertStringContainsString('non-deterministic change class', $process->getErrorOutput());
    }

    public function test_identical_shas_are_rejected(): void
    {
        File::ensureDirectoryExists($this->repo.'/app');
        File::put($this->repo.'/app/one.php', "x\n");
        $sha = $this->commit('base');

        $process = $this->runManifest($sha, $sha);

        $this->assertFalse($process->isSuccessful());
    }

    public function test_unknown_shas_are_rejected(): void
    {
        File::ensureDirectoryExists($this->repo.'/app');
        File::put($this->repo.'/app/one.php', "x\n");
        $this->commit('base');

        $process = $this->runManifest(str_repeat('a', 40), str_repeat('b', 40));

        $this->assertFalse($process->isSuccessful());
    }

    public function test_no_changes_between_the_two_shas_produces_an_empty_manifest(): void
    {
        File::ensureDirectoryExists($this->repo.'/app');
        File::put($this->repo.'/app/one.php', "x\n");
        $from = $this->commit('base');

        // Same tree as $from, distinct commit (different metadata only) —
        // the manifest must reflect the tree diff, not merely "different SHA".
        $this->git(['commit', '--quiet', '--allow-empty', '-m', 'no-op, identical tree']);
        $to = $this->git(['rev-parse', 'HEAD']);

        $process = $this->runManifest($from, $to);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $this->assertSame('', trim($process->getOutput()));
    }

    /**
     * Prompt 018 (150-prompt deploy-hardening program): the manifest this
     * script generates must actually compose with
     * scripts/selective-deploy-backup.sh's backup/rollback, not merely
     * look right in isolation. Simulates a real two-commit release: the
     * manifest is generated from the two SHAs, fed straight into a
     * backup, the "deploy" is applied (app root advances to the target
     * commit, the separately-served public root is synced by hand — the
     * same undocumented external step production relies on today), and a
     * rollback must restore both roots to the pre-release state using
     * only the generated manifest.
     */
    public function test_a_manifest_generated_between_two_commits_composes_with_backup_and_rollback(): void
    {
        $publicRoot = $this->repo.'-public-root';
        $backupRoot = $this->repo.'-backup-root';
        $manifestPath = $this->repo.'-manifest.tsv';
        $this->extraPaths = [$publicRoot, $backupRoot, $manifestPath];
        File::ensureDirectoryExists($publicRoot.'/css');
        File::ensureDirectoryExists($backupRoot);

        File::ensureDirectoryExists($this->repo.'/app');
        File::ensureDirectoryExists($this->repo.'/public/css');
        File::put($this->repo.'/app/Config.php', "old-config\n");
        File::put($this->repo.'/public/css/site.css', "old-css\n");
        File::put($publicRoot.'/css/site.css', "old-css\n");
        $from = $this->commit('base release');

        File::put($this->repo.'/app/Config.php', "new-config\n");
        File::put($this->repo.'/public/css/site.css', "new-css\n");
        File::put($this->repo.'/public/css/new-feature.css', "new-feature\n");
        $to = $this->commit('next release');

        $manifestProcess = $this->runManifest($from, $to);
        $this->assertTrue($manifestProcess->isSuccessful(), $manifestProcess->getErrorOutput());
        File::put($manifestPath, $manifestProcess->getOutput());

        // The backup must capture the pre-release state: put the working
        // tree back at $from (committing $to above already advanced it)
        // before snapshotting anything, exactly like a real deploy backs
        // up production BEFORE the new release lands.
        $this->git(['checkout', '--quiet', $from]);

        $backupScript = base_path('scripts/selective-deploy-backup.sh');
        $backupProcess = new Process([
            'bash', $backupScript, 'backup',
            '--manifest', $manifestPath,
            '--app-root', $this->repo,
            '--public-root', $publicRoot,
            '--backup-root', $backupRoot,
            '--previous-sha', $from,
            '--target-sha', $to,
        ]);
        $backupProcess->mustRun();
        $backupDir = trim($backupProcess->getOutput());

        // "Deploy": app root advances to the target commit (a real
        // checkout would do this); the separately-served public root is
        // synced by hand, exactly like the undocumented external step
        // production relies on today.
        $this->git(['checkout', '--quiet', $to]);
        File::put($publicRoot.'/css/site.css', "new-css\n");
        File::put($publicRoot.'/css/new-feature.css', "new-feature\n");

        $rollbackProcess = new Process([
            'bash', $backupScript, 'rollback',
            '--backup-dir', $backupDir,
            '--app-root', $this->repo,
            '--public-root', $publicRoot,
        ]);
        $rollbackProcess->mustRun();

        $this->assertSame("old-config\n", File::get($this->repo.'/app/Config.php'));
        $this->assertSame("old-css\n", File::get($publicRoot.'/css/site.css'));
        $this->assertFileDoesNotExist($publicRoot.'/css/new-feature.css', 'A file added by the release must be removed on rollback, not left behind.');
    }

    /**
     * This fixture mirrors the complete runtime classification of the
     * 07359096 -> 9a4f09e6 release. It deliberately includes docs/ and
     * tests/ changes because a release audit must see them, while the
     * executable TSV passed to selective-deploy-backup.sh must not contain
     * entries that the backup policy correctly rejects.
     */
    public function test_the_07359096_to_9a4f09e6_release_fixture_is_consumable_and_maps_all_three_roots(): void
    {
        foreach ([
            'app/Http/Controllers/Admin/SeasonalThemeController.php',
            'app/Http/Controllers/Admin/TrustKnowledgeStatementController.php',
            'app/Http/Middleware/PreventSeasonalThemePreviewCaching.php',
            'app/Models/SeasonalTheme.php',
            'app/Services/SeasonalThemeResolver.php',
            'app/Support/TrustKnowledgeSourcePresenter.php',
            'bootstrap/app.php',
            'database/migrations/2026_11_05_120000_create_seasonal_themes_table.php',
            'resources/views/admin/seasonal-themes/index.blade.php',
            'resources/views/admin/trust-knowledge/preview.blade.php',
            'resources/views/components/trust-knowledge-summary.blade.php',
            'resources/views/layouts/app.blade.php',
            'resources/views/layouts/partials/head.blade.php',
            'routes/web.php',
            'public/css/seasonal-theme-christmas.css',
            'docs/SEASONAL_THEMES.md',
            'docs/audits/2026-11-cwv-baseline.md',
            'docs/audits/2026-11-media-audit.md',
            'docs/audits/2026-11-review-gate.md',
            'docs/audits/2026-11-visual-inventory.md',
            'docs/audits/2026-12-readiness.md',
            'docs/audits/2026-12-trust-pilot-proposal.md',
            'tests/Feature/Admin/TrustKnowledgeStatementControllerTest.php',
            'tests/Feature/GrowthS2E2ECertificationTest.php',
            'tests/Feature/PublicPageQueryBudgetTest.php',
            'tests/Feature/ScheduledSeasonalThemeTest.php',
            'tests/Feature/SecondReadAnalyticsTest.php',
            'tests/Feature/TrustKnowledgeSummaryComponentTest.php',
            'tests/Unit/TrustKnowledgeSourcePresenterTest.php',
        ] as $path) {
            File::ensureDirectoryExists(dirname($this->repo.'/'.$path));
            File::put($this->repo.'/'.$path, "before\n");
        }
        $from = $this->commit('07359096 fixture');

        foreach ([
            'app/Http/Controllers/Admin/SeasonalThemeController.php',
            'app/Http/Controllers/Admin/TrustKnowledgeStatementController.php',
            'app/Http/Middleware/PreventSeasonalThemePreviewCaching.php',
            'app/Models/SeasonalTheme.php',
            'app/Services/SeasonalThemeResolver.php',
            'app/Support/TrustKnowledgeSourcePresenter.php',
            'bootstrap/app.php',
            'database/migrations/2026_11_05_120000_create_seasonal_themes_table.php',
            'resources/views/admin/seasonal-themes/index.blade.php',
            'resources/views/admin/trust-knowledge/preview.blade.php',
            'resources/views/components/trust-knowledge-summary.blade.php',
            'resources/views/layouts/app.blade.php',
            'resources/views/layouts/partials/head.blade.php',
            'routes/web.php',
            'public/css/seasonal-theme-christmas.css',
            'docs/SEASONAL_THEMES.md',
            'docs/audits/2026-11-cwv-baseline.md',
            'docs/audits/2026-11-media-audit.md',
            'docs/audits/2026-11-review-gate.md',
            'docs/audits/2026-11-visual-inventory.md',
            'docs/audits/2026-12-readiness.md',
            'docs/audits/2026-12-trust-pilot-proposal.md',
            'tests/Feature/Admin/TrustKnowledgeStatementControllerTest.php',
            'tests/Feature/GrowthS2E2ECertificationTest.php',
            'tests/Feature/PublicPageQueryBudgetTest.php',
            'tests/Feature/ScheduledSeasonalThemeTest.php',
            'tests/Feature/SecondReadAnalyticsTest.php',
            'tests/Feature/TrustKnowledgeSummaryComponentTest.php',
            'tests/Unit/TrustKnowledgeSourcePresenterTest.php',
        ] as $path) {
            File::put($this->repo.'/'.$path, "after\n");
        }
        $to = $this->commit('9a4f09e6 fixture');

        $process = $this->runManifest($from, $to);

        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $output = $process->getOutput();

        $this->assertStringContainsString("app\tapp/Services/SeasonalThemeResolver.php", $output);
        $this->assertStringContainsString("app\tpublic/css/seasonal-theme-christmas.css", $output);
        $this->assertStringContainsString("public\tcss/seasonal-theme-christmas.css", $output);
        $this->assertStringContainsString("# excluded\tdocs/SEASONAL_THEMES.md", $output);
        $this->assertStringContainsString("# excluded\ttests/Feature/ScheduledSeasonalThemeTest.php", $output);

        $manifestPath = $this->repo.'-release-manifest.tsv';
        $appRoot = $this->repo.'-app-root';
        $publicRoot = $this->repo.'-public-root';
        $backupRoot = $this->repo.'-backup-root';
        $this->extraPaths = [...$this->extraPaths, $manifestPath, $appRoot, $publicRoot, $backupRoot];

        File::ensureDirectoryExists($appRoot.'/public/css');
        File::ensureDirectoryExists($publicRoot.'/css');
        File::ensureDirectoryExists($publicRoot.'/assets/img');
        File::ensureDirectoryExists($backupRoot);
        File::put($appRoot.'/public/css/seasonal-theme-christmas.css', "old app css\n");
        File::put($publicRoot.'/css/seasonal-theme-christmas.css', "old served css\n");
        File::put($publicRoot.'/assets/img/uploaded-media.webp', "untracked media\n");
        File::put($manifestPath, $output);

        $backup = new Process([
            'bash', base_path('scripts/selective-deploy-backup.sh'), 'backup',
            '--manifest', $manifestPath,
            '--app-root', $appRoot,
            '--public-root', $publicRoot,
            '--backup-root', $backupRoot,
            '--previous-sha', $from,
            '--target-sha', $to,
        ]);
        $backup->mustRun();
        $backupDir = trim($backup->getOutput());

        $this->assertFileExists($backupDir.'/files/app/public/css/seasonal-theme-christmas.css');
        $this->assertFileExists($backupDir.'/files/public/css/seasonal-theme-christmas.css');
        $this->assertFileDoesNotExist($backupDir.'/files/app/docs/SEASONAL_THEMES.md');
        $this->assertFileDoesNotExist($backupDir.'/files/app/tests/Feature/ScheduledSeasonalThemeTest.php');

        File::put($appRoot.'/public/css/seasonal-theme-christmas.css', "target app css\n");
        File::put($publicRoot.'/css/seasonal-theme-christmas.css', "target served css\n");

        $rollback = new Process([
            'bash', base_path('scripts/selective-deploy-backup.sh'), 'rollback',
            '--backup-dir', $backupDir,
            '--app-root', $appRoot,
            '--public-root', $publicRoot,
        ]);
        $rollback->mustRun();

        $this->assertSame("old app css\n", File::get($appRoot.'/public/css/seasonal-theme-christmas.css'));
        $this->assertSame("old served css\n", File::get($publicRoot.'/css/seasonal-theme-christmas.css'));
        $this->assertSame(
            "untracked media\n",
            File::get($publicRoot.'/assets/img/uploaded-media.webp'),
            'The release manifest must never delete or overwrite untracked media outside its explicit entries.',
        );
    }

    public function test_all_consumer_forbidden_trees_and_environment_files_are_excluded_from_payload(): void
    {
        $excluded = [
            '.github/workflows/content-clusters-mariadb.yml',
            'vendor/package/file.php',
            'storage/runtime/file.txt',
            'docs/guide.md',
            'tests/ExampleTest.php',
            '.env',
            '.env.production',
            'nested/.env.local',
            'public/.env',
            'public/nested/.env.production',
        ];
        $templates = ['.env.example', '.env.production.example', 'public/.env.example'];
        foreach ([...$excluded, ...$templates, 'app/Runtime.php'] as $path) {
            File::ensureDirectoryExists(dirname($this->repo.'/'.$path));
            File::put($this->repo.'/'.$path, "before\n");
        }
        $from = $this->commit('base with forbidden trees');
        foreach ([...$excluded, ...$templates, 'app/Runtime.php'] as $path) {
            File::put($this->repo.'/'.$path, "after\n");
        }
        $to = $this->commit('changes to forbidden trees and runtime');
        $process = $this->runManifest($from, $to);
        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());
        $lines = explode("\n", trim($process->getOutput()));
        foreach ($excluded as $path) {
            $this->assertContains("# excluded\t".$path, $lines);
            $this->assertNotContains("app\t".$path, $lines);
            $this->assertNotContains("public\t".preg_replace('#^public/#', '', $path), $lines);
        }
        $this->assertContains("app\t.env.example", $lines);
        $this->assertContains("app\t.env.production.example", $lines);
        $this->assertContains("app\tpublic/.env.example", $lines);
        $this->assertContains("public\t.env.example", $lines);

        $publicRoot = $this->repo.'-public-root';
        $backupRoot = $this->repo.'-backup-root';
        $manifestPath = $this->repo.'-manifest.tsv';
        $this->extraPaths = [...$this->extraPaths, $publicRoot, $backupRoot, $manifestPath];
        File::ensureDirectoryExists($publicRoot);
        File::ensureDirectoryExists($backupRoot);
        File::put($manifestPath, $process->getOutput());
        $this->git(['checkout', '--quiet', $from]);
        $backup = new Process([
            'bash', base_path('scripts/selective-deploy-backup.sh'), 'backup',
            '--manifest', $manifestPath,
            '--app-root', $this->repo,
            '--public-root', $publicRoot,
            '--backup-root', $backupRoot,
            '--previous-sha', $from,
            '--target-sha', $to,
        ]);
        $backup->mustRun();
        $backupDir = trim($backup->getOutput());
        $this->assertFileExists($backupDir.'/.complete');
        $this->assertSame("before\n", File::get($backupDir.'/files/app/app/Runtime.php'));
        $this->assertDirectoryDoesNotExist($backupDir.'/files/app/.github');
        $this->assertFileDoesNotExist($backupDir.'/files/app/.env');
    }

    private function ensureSymlinkSupported(): void
    {
        $probeTarget = $this->repo.'/symlink-capability-probe-target';
        $probeLink = $this->repo.'/symlink-capability-probe-link';
        File::put($probeTarget, 'x');

        $supported = false;

        try {
            $supported = @symlink($probeTarget, $probeLink);
        } catch (\Throwable) {
            $supported = false;
        }

        if ($supported) {
            @unlink($probeLink);
        }
        @unlink($probeTarget);

        if (! $supported) {
            $this->markTestSkipped('symlink() is not permitted in this environment.');
        }
    }
}
