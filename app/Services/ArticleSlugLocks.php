<?php

namespace App\Services;

use Illuminate\Database\Connection;

class ArticleSlugLocks
{
    /**
     * Le rinomine e le riparazioni condividono una riga di lock anche quando
     * lo slug è libero in entrambe le tabelle. L'upsert la blocca fino al
     * commit della transazione chiamante.
     */
    public function acquire(Connection $connection, string ...$slugs): void
    {
        $slugs = array_unique($slugs);
        sort($slugs, SORT_STRING);

        foreach ($slugs as $slug) {
            $connection->table('article_slug_locks')->upsert([['slug' => $slug]], ['slug'], ['slug']);
        }
    }
}
