<?php

namespace Tests\Feature;

use Tests\TestCase;

class TuringHeroPortraitTest extends TestCase
{
    public function test_hero_prefers_webp_preserves_png_fallback_and_discloses_ai_reconstruction(): void
    {
        $view = (string) file_get_contents(resource_path('views/turing/partials/hero.blade.php'));

        $this->assertStringContainsString('alan-turing-portrait.webp', $view);
        $this->assertStringContainsString('type="image/webp"', $view);
        $this->assertStringContainsString('alan-turing-portrait.png', $view);
        $this->assertStringContainsString('Ricostruzione editoriale generata con IA', $view);
        $this->assertStringContainsString('non è una fotografia storica', $view);

        $this->assertFileExists(public_path('assets/img/turing/portraits/alan-turing-portrait.png'));
        $this->assertFileExists(public_path('assets/img/turing/portraits/alan-turing-portrait.webp'));
        $this->assertSame(
            'e47314c17edb3227d95e6fafda4aa2ccc63e45c0dd204ca58f7e8ce2cd163d01',
            hash_file('sha256', public_path('assets/img/turing/portraits/alan-turing-portrait.png'))
        );
        $this->assertSame(
            '6828ecc7c303cddb904e6d459e0f1402f50184e4c31c753d26e018c3f8b7d02f',
            hash_file('sha256', public_path('assets/img/turing/portraits/alan-turing-portrait.webp'))
        );

        $webpSize = getimagesize(public_path('assets/img/turing/portraits/alan-turing-portrait.webp'));

        $this->assertSame(1122, $webpSize[0]);
        $this->assertSame(1402, $webpSize[1]);
        $this->assertContains(
            'turing/portraits/alan-turing-portrait.png',
            config('media.protected_disk_names')
        );
        $this->assertContains(
            'turing/portraits/alan-turing-portrait.webp',
            config('media.protected_disk_names')
        );
    }
}
