<?php

namespace Tests\Feature\Deploy;

use App\Services\Deploy\PreMigrationBackupVerifier;
use Tests\TestCase;

class PreMigrationBackupVerifierTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/pre-migration-backup-'.bin2hex(random_bytes(4)));
        config(['backup.v2.directory' => $this->directory]);
        config(['database.default' => 'mariadb']);
        config(['database.connections.mariadb.host' => '127.0.0.1']);
        config(['database.connections.mariadb.port' => '3306']);
        config(['database.connections.mariadb.database' => 'kairus_test']);
        config(['database.connections.mariadb.username' => 'kairus']);
        config(['database.connections.mariadb.unix_socket' => '']);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory.'/*') ?: [] as $path) {
            @unlink($path);
        }
        @rmdir($this->directory);

        parent::tearDown();
    }

    public function test_fails_closed_when_no_backup_exists(): void
    {
        $this->assertFalse($this->verify(str_repeat('a', 40))['valid']);
    }

    public function test_rejects_a_periodic_backup(): void
    {
        $this->writePair('periodic', str_repeat('a', 40));

        $this->assertFalse($this->verify(str_repeat('a', 40))['valid']);
    }

    public function test_rejects_a_pre_migration_backup_for_a_different_sha(): void
    {
        $this->writePair('pre-migration', str_repeat('b', 40));

        $this->assertFalse($this->verify(str_repeat('a', 40))['valid']);
    }

    public function test_rejects_incoherent_metadata_or_checksum(): void
    {
        $artifact = $this->writePair('pre-migration', str_repeat('a', 40));
        $metadataPath = $artifact.'.json';
        $metadata = json_decode((string) file_get_contents($metadataPath), true);
        $metadata['sha256'] = str_repeat('0', 64);
        file_put_contents($metadataPath, json_encode($metadata, JSON_THROW_ON_ERROR));

        $this->assertFalse($this->verify(str_repeat('a', 40))['valid']);
    }

    public function test_accepts_a_valid_pre_migration_backup_for_the_exact_candidate_sha(): void
    {
        $this->writePair('pre-migration', str_repeat('a', 40));

        $this->assertTrue($this->verify(str_repeat('a', 40))['valid']);
    }

    private function verify(string $sha): array
    {
        return app(PreMigrationBackupVerifier::class)->verify($sha);
    }

    private function writePair(string $mode, string $releaseSha): string
    {
        mkdir($this->directory, 0700, true);
        $artifact = $this->directory.'/mariadb-'.$this->identityHash().'-20261028T000000Z-'.$mode.'-fixture.sql';
        file_put_contents($artifact, "-- MariaDB dump\nCREATE TABLE example (id INT);\n");
        file_put_contents($artifact.'.json', json_encode([
            'created_at_utc' => now('UTC')->toIso8601String(),
            'engine' => 'mariadb',
            'database_identity' => $this->identityHash(),
            'mode' => $mode,
            'application_revision' => $releaseSha,
            'sha256' => hash_file('sha256', $artifact),
            'size_bytes' => filesize($artifact),
            'validation' => 'basic-sql-validated',
        ], JSON_THROW_ON_ERROR));

        return $artifact;
    }

    private function identityHash(): string
    {
        return substr(hash('sha256', 'mariadb|127.0.0.1|3306|kairus_test'), 0, 16);
    }
}
