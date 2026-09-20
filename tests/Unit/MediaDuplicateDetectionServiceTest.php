<?php

namespace Tests\Unit;

use App\Models\Media;
use App\Models\User;
use App\Services\MediaDuplicateDetectionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\UsesIsolatedPublicPath;
use Tests\TestCase;

/**
 * Cantiere 96 (programma "100 cantieri Kairus"). Nessun servizio esistente
 * calcola un hash di contenuto per i file della Libreria media —
 * MediaWebpAuditService e MediaLibraryHealthAudit riguardano formato,
 * presenza, alt/credito/peso, mai il contenuto byte-per-byte. Questi test
 * verificano solo l'individuazione dei duplicati e la disciplina di sola
 * lettura ("no auto-delete" richiesto esplicitamente dal cantiere).
 */
class MediaDuplicateDetectionServiceTest extends TestCase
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

    private function service(): MediaDuplicateDetectionService
    {
        return new MediaDuplicateDetectionService;
    }

    private function mediaDir(): string
    {
        return public_path('assets/img');
    }

    private function putFile(string $diskName, string $content): string
    {
        $path = $this->mediaDir().'/'.$diskName;
        @mkdir(dirname($path), 0775, true);
        file_put_contents($path, $content);

        return $path;
    }

    private function media(string $diskName, array $overrides = []): Media
    {
        $size = filesize($this->mediaDir().'/'.$diskName);

        return Media::create(array_merge([
            'user_id' => User::factory()->create()->id,
            'filename' => basename($diskName),
            'disk_name' => $diskName,
            'mime_type' => 'image/png',
            'size' => $size,
        ], $overrides));
    }

    public function test_two_files_with_identical_content_are_grouped_as_duplicates(): void
    {
        $this->putFile('foto-a.png', 'contenuto-identico');
        $this->putFile('foto-b.png', 'contenuto-identico');
        $this->media('foto-a.png');
        $this->media('foto-b.png');

        $result = $this->service()->detect();

        $this->assertCount(1, $result['duplicate_groups']);
        $this->assertSame(2, $result['duplicate_groups'][0]['file_count']);
        $this->assertSame(2, $result['duplicate_file_count']);
    }

    public function test_files_with_different_content_are_not_grouped(): void
    {
        // Stessa lunghezza in byte, contenuto diverso: verifica che il
        // raggruppamento avvenga per hash del contenuto, non per una
        // scorciatoia sulla dimensione (che qui coinciderebbe per errore).
        $this->putFile('foto-a.png', 'contenuto-uno-abc');
        $this->putFile('foto-b.png', 'contenuto-due-xyz');
        $this->media('foto-a.png');
        $this->media('foto-b.png');

        $result = $this->service()->detect();

        $this->assertSame([], $result['duplicate_groups']);
        $this->assertSame(0, $result['duplicate_file_count']);
    }

    public function test_a_group_of_three_identical_files_reports_correct_wasted_bytes(): void
    {
        $content = str_repeat('x', 500);
        $this->putFile('foto-a.png', $content);
        $this->putFile('foto-b.png', $content);
        $this->putFile('foto-c.png', $content);
        $this->media('foto-a.png');
        $this->media('foto-b.png');
        $this->media('foto-c.png');

        $result = $this->service()->detect();

        $this->assertCount(1, $result['duplicate_groups']);
        $this->assertSame(3, $result['duplicate_groups'][0]['file_count']);
        // 3 copie da 500 byte: 1000 byte recuperabili tenendone una sola.
        $this->assertSame(1000, $result['duplicate_groups'][0]['wasted_bytes']);
        $this->assertSame(1000, $result['wasted_bytes']);
    }

    public function test_a_missing_file_on_disk_is_excluded_without_crashing(): void
    {
        Media::create([
            'user_id' => User::factory()->create()->id,
            'filename' => 'fantasma.png',
            'disk_name' => 'fantasma.png',
            'mime_type' => 'image/png',
            'size' => 1000,
        ]);

        $result = $this->service()->detect();

        $this->assertSame(1, $result['analyzed']);
        $this->assertSame(1, $result['unreadable_count']);
        $this->assertSame([], $result['duplicate_groups']);
    }

    public function test_duplicate_groups_are_sorted_by_wasted_bytes_descending(): void
    {
        $small = str_repeat('a', 100);
        $large = str_repeat('b', 900);

        $this->putFile('small-1.png', $small);
        $this->putFile('small-2.png', $small);
        $this->putFile('large-1.png', $large);
        $this->putFile('large-2.png', $large);
        $this->media('small-1.png');
        $this->media('small-2.png');
        $this->media('large-1.png');
        $this->media('large-2.png');

        $result = $this->service()->detect();

        $this->assertCount(2, $result['duplicate_groups']);
        $this->assertSame(900, $result['duplicate_groups'][0]['wasted_bytes']);
        $this->assertSame(100, $result['duplicate_groups'][1]['wasted_bytes']);
    }

    public function test_the_service_never_writes_to_media_or_deletes_files(): void
    {
        $this->putFile('foto-a.png', 'contenuto-identico');
        $this->putFile('foto-b.png', 'contenuto-identico');
        $this->media('foto-a.png');
        $this->media('foto-b.png');

        $countBefore = Media::count();

        $this->service()->detect();

        $this->assertSame($countBefore, Media::count());
        $this->assertFileExists($this->mediaDir().'/foto-a.png');
        $this->assertFileExists($this->mediaDir().'/foto-b.png');
    }

    public function test_a_single_file_with_no_duplicates_produces_no_groups(): void
    {
        $this->putFile('unica.png', 'contenuto unico');
        $this->media('unica.png');

        $result = $this->service()->detect();

        $this->assertSame(1, $result['analyzed']);
        $this->assertSame([], $result['duplicate_groups']);
        $this->assertSame(0, $result['wasted_bytes']);
    }
}
