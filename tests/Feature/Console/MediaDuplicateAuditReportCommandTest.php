<?php

namespace Tests\Feature\Console;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesIsolatedPublicPath;
use Tests\TestCase;

/**
 * Cantiere 96 (programma "100 cantieri Kairus"): media:duplicate-audit è di
 * sola lettura — non è un gate di rilascio, nessuna cancellazione
 * automatica.
 */
class MediaDuplicateAuditReportCommandTest extends TestCase
{
    use RefreshDatabase;
    use UsesIsolatedPublicPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpIsolatedPublicPath();
    }

    protected function tearDown(): void
    {
        $this->tearDownIsolatedPublicPath();
        parent::tearDown();
    }

    private function putFile(string $diskName, string $content): void
    {
        $path = public_path('assets/img').'/'.$diskName;
        @mkdir(dirname($path), 0775, true);
        file_put_contents($path, $content);
    }

    private function media(string $diskName): Media
    {
        return Media::create([
            'user_id' => User::factory()->create()->id,
            'filename' => basename($diskName),
            'disk_name' => $diskName,
            'mime_type' => 'image/png',
            'size' => filesize(public_path('assets/img').'/'.$diskName),
        ]);
    }

    public function test_reports_no_duplicates_by_default(): void
    {
        $this->artisan('media:duplicate-audit')
            ->assertExitCode(0)
            ->expectsOutputToContain('Nessun duplicato rilevato');
    }

    public function test_fails_when_a_duplicate_group_exists(): void
    {
        $this->putFile('foto-a.png', 'stesso contenuto');
        $this->putFile('foto-b.png', 'stesso contenuto');
        $this->media('foto-a.png');
        $this->media('foto-b.png');

        $this->artisan('media:duplicate-audit')
            ->assertExitCode(1)
            ->expectsOutputToContain('nessuna cancellazione automatica');
    }

    public function test_json_output_is_produced_successfully(): void
    {
        $this->artisan('media:duplicate-audit', ['--json' => true])->assertExitCode(0);
    }

    /**
     * Finding Codex (P2, PR #639): quando nessun duplicato viene trovato
     * ma una parte dei file analizzati non era leggibile, il testo non
     * deve suonare come un audit completo — deve dire esplicitamente
     * quanti file sono stati esclusi dal confronto.
     */
    public function test_the_no_duplicates_message_surfaces_unreadable_files_instead_of_claiming_completeness(): void
    {
        Media::create([
            'user_id' => User::factory()->create()->id,
            'filename' => 'fantasma.png',
            'disk_name' => 'fantasma.png',
            'mime_type' => 'image/png',
            'size' => 1000,
        ]);

        $this->artisan('media:duplicate-audit')
            ->assertExitCode(0)
            ->expectsOutputToContain('1 file su 1 analizzati non sono stati leggibili')
            ->doesntExpectOutputToContain('Nessun duplicato rilevato su 1 file analizzati.');
    }
}
