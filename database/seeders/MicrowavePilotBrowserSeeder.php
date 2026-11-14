<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MicrowavePilotBrowserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Fixture consentita solo in testing con SQLite.');
        }

        $authorId = DB::table('users')
            ->where('email', 'browser-tests@example.test')
            ->value('id');

        if (! $authorId) {
            throw new RuntimeException('Eseguire prima BrowserTestSeeder.');
        }

        DB::table('articles')->updateOrInsert(
            ['id' => 32],
            [
                'user_id' => $authorId,
                'title' => 'Perché il microonde scalda il cibo?',
                'slug' => 'perche-il-microonde-scalda-il-cibo-2',
                'excerpt' => 'Fixture locale del pilot partecipativo.',
                'body' => '<h2>Cosa succede quando premiamo Start?</h2><p>Introduzione dimostrativa.</p><h2>Da dove arrivano le microonde.</h2><p>Il magnetron genera le microonde.</p>',
                'category' => 'intelligenza-artificiale',
                'status' => 'published',
                'featured' => false,
                'read_minutes' => 2,
                'views' => 0,
                'published_at' => now()->subDay(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
