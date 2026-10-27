<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RuntimeLogRotationScriptTest extends TestCase
{
    private static ?bool $bashAvailable = null;

    private string $root;

    private string $appRoot;

    private string $externalLogDir;

    private string $lockFile;

    private string $script;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureBashAvailable();

        $this->root = storage_path('framework/testing/runtime-log-rotation-'.bin2hex(random_bytes(6)));
        $this->appRoot = $this->root.'/app';
        $this->externalLogDir = $this->root.'/external-logs';
        $this->lockFile = $this->root.'/locks/runtime-logs.lock';
        $this->script = base_path('scripts/rotate-runtime-logs.sh');

        File::ensureDirectoryExists($this->appRoot.'/storage/logs');
        File::ensureDirectoryExists($this->externalLogDir);
        File::ensureDirectoryExists(dirname($this->lockFile));
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            File::deleteDirectory($this->root);
        }

        parent::tearDown();
    }

    public function test_dry_run_reports_candidates_without_changing_files(): void
    {
        $scheduler = $this->externalLogDir.'/scheduler.log';
        $articleLog = $this->appRoot.'/storage/logs/articles-publish.log';

        File::put($scheduler, "scheduler\n");
        File::put($articleLog, "article\n");

        $process = $this->rotationProcess(dryRun: true);
        $process->mustRun();

        $this->assertStringContainsString('Would rotate:', $process->getOutput());
        $this->assertSame("scheduler\n", File::get($scheduler));
        $this->assertSame("article\n", File::get($articleLog));
        $this->assertSame([], glob($this->externalLogDir.'/*.gz'));
        $this->assertSame([], glob($this->appRoot.'/storage/logs/*.gz'));
    }

    public function test_rotation_preserves_active_modes_compresses_archives_and_prunes_expired_ones(): void
    {
        $scheduler = $this->externalLogDir.'/scheduler.log';
        $articleLog = $this->appRoot.'/storage/logs/articles-publish.log';
        $expired = $this->appRoot.'/storage/logs/old.log.20000101T000000Z.gz';
        $oldSourceLog = $this->appRoot.'/storage/logs/public-health-baseline.log';
        $unrelated = $this->appRoot.'/storage/logs/keep.txt';

        File::put($scheduler, "scheduler output\n");
        File::put($articleLog, "article output\n");
        chmod($articleLog, 0640);

        File::put($expired, gzencode("expired\n"));
        touch($expired, time() - (16 * 24 * 60 * 60));
        File::put($oldSourceLog, "old baseline\n");
        touch($oldSourceLog, time() - (16 * 24 * 60 * 60));
        File::put($unrelated, "keep\n");

        $process = $this->rotationProcess();
        $process->mustRun();

        $this->assertSame('', File::get($scheduler));
        $this->assertSame('', File::get($articleLog));
        $this->assertSame('640', substr(sprintf('%o', fileperms($articleLog)), -3));
        $this->assertFileDoesNotExist($expired);
        $this->assertSame("keep\n", File::get($unrelated));

        $schedulerArchives = glob($this->externalLogDir.'/scheduler.log.*.gz');
        $articleArchives = glob($this->appRoot.'/storage/logs/articles-publish.log.*.gz');
        $baselineArchives = glob($this->appRoot.'/storage/logs/public-health-baseline.log.*.gz');

        $this->assertCount(1, $schedulerArchives);
        $this->assertCount(1, $articleArchives);
        $this->assertCount(1, $baselineArchives);
        $this->assertSame("scheduler output\n", gzdecode(File::get($schedulerArchives[0])));
        $this->assertSame("article output\n", gzdecode(File::get($articleArchives[0])));
        $this->assertSame("old baseline\n", gzdecode(File::get($baselineArchives[0])));
        $this->assertStringContainsString('3 log(s) rotated, 1 archive(s) pruned', $process->getOutput());
    }

    public function test_invalid_retention_fails_without_touching_logs(): void
    {
        $scheduler = $this->externalLogDir.'/scheduler.log';
        File::put($scheduler, "scheduler\n");

        $process = $this->rotationProcess(keepDays: '0');
        $process->run();

        $this->assertFalse($process->isSuccessful());
        $this->assertSame("scheduler\n", File::get($scheduler));
        $this->assertSame([], glob($this->externalLogDir.'/*.gz'));
    }

    private function rotationProcess(string $keepDays = '14', bool $dryRun = false): Process
    {
        $command = [
            'bash',
            $this->script,
            '--app-root', $this->appRoot,
            '--external-log-dir', $this->externalLogDir,
            '--lock-file', $this->lockFile,
            '--keep-days', $keepDays,
        ];

        if ($dryRun) {
            $command[] = '--dry-run';
        }

        $process = new Process($command);
        $process->setTimeout(15);

        return $process;
    }

    private function ensureBashAvailable(): void
    {
        if (self::$bashAvailable === null) {
            try {
                $probe = new Process([
                    'bash',
                    '-lc',
                    'command -v flock >/dev/null && command -v gzip >/dev/null && command -v realpath >/dev/null',
                ]);
                $probe->setTimeout(5);
                $probe->run();

                self::$bashAvailable = $probe->isSuccessful();
            } catch (\Throwable) {
                self::$bashAvailable = false;
            }
        }

        if (! self::$bashAvailable) {
            $this->markTestSkipped(
                'Runtime log rotation is Linux production-shell tooling; no functional Bash environment is available.'
            );
        }
    }
}
