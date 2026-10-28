<?php

namespace App\Services\Deploy;

use Illuminate\Support\Facades\DB;

class PreMigrationBackupVerifier
{
    /**
     * @return array{valid: bool, reason: string}
     */
    public function verify(string $releaseSha): array
    {
        if (! preg_match('/^[0-9a-f]{40}$/i', $releaseSha)) {
            return ['valid' => false, 'reason' => 'The release SHA must be exactly 40 hexadecimal characters.'];
        }

        $connection = (string) config('database.default');

        if (! in_array($connection, ['mysql', 'mariadb'], true)) {
            return ['valid' => false, 'reason' => 'Backup V2 verification requires a mysql or mariadb connection.'];
        }

        $identityHash = $this->currentIdentityHash($connection);

        if ($identityHash === null) {
            return ['valid' => false, 'reason' => 'The current database identity cannot be verified.'];
        }

        $directory = (string) config('backup.v2.directory');

        if ($directory === '' || ! is_dir($directory)) {
            return ['valid' => false, 'reason' => 'No Backup V2 directory is available for verification.'];
        }

        foreach (glob($directory.'/mariadb-'.$identityHash.'-*-pre-migration-*.sql') ?: [] as $artifact) {
            if ($this->isValidPreMigrationBackup($artifact, $identityHash, $releaseSha, $connection)) {
                return ['valid' => true, 'reason' => 'A valid pre-migration Backup V2 pair matches the candidate release SHA.'];
            }
        }

        return ['valid' => false, 'reason' => 'No valid pre-migration Backup V2 pair matches the candidate release SHA.'];
    }

    private function currentIdentityHash(string $connection): ?string
    {
        $db = DB::connection($connection)->getConfig();

        if (! is_array($db)) {
            return null;
        }

        foreach (['database', 'username'] as $required) {
            if (! is_string($db[$required] ?? null) || trim($db[$required]) === '') {
                return null;
            }
        }

        $socket = trim((string) ($db['unix_socket'] ?? ''));

        if ($socket === '') {
            foreach (['host', 'port'] as $required) {
                if (! is_string($db[$required] ?? null) || trim($db[$required]) === '') {
                    return null;
                }
            }
        }

        $identity = $connection.'|'.($socket !== '' ? 'socket:'.$socket : ($db['host'].'|'.$db['port'])).'|'.$db['database'];

        return substr(hash('sha256', $identity), 0, 16);
    }

    private function isValidPreMigrationBackup(string $artifact, string $identityHash, string $releaseSha, string $connection): bool
    {
        $metadataPath = $artifact.'.json';

        if (! is_file($artifact) || ! is_file($metadataPath)) {
            return false;
        }

        $metadata = json_decode((string) @file_get_contents($metadataPath), true);

        if (! is_array($metadata)
            || ! isset($metadata['mode'], $metadata['application_revision'], $metadata['database_identity'], $metadata['engine'], $metadata['sha256'], $metadata['size_bytes'], $metadata['validation'])
            || ! is_string($metadata['mode'])
            || ! is_string($metadata['application_revision'])
            || ! is_string($metadata['database_identity'])
            || ! is_string($metadata['engine'])
            || ! is_string($metadata['sha256'])
            || ! is_int($metadata['size_bytes'])
            || ! is_string($metadata['validation'])) {
            return false;
        }

        $size = @filesize($artifact);
        $hash = @hash_file('sha256', $artifact);

        return $metadata['mode'] === 'pre-migration'
            && $metadata['validation'] === 'basic-sql-validated'
            && $metadata['engine'] === $connection
            && hash_equals($identityHash, $metadata['database_identity'])
            && hash_equals(strtolower($releaseSha), strtolower($metadata['application_revision']))
            && is_int($size)
            && $size > 0
            && $size === $metadata['size_bytes']
            && is_string($hash)
            && hash_equals($metadata['sha256'], $hash);
    }
}
