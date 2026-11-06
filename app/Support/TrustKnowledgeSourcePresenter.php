<?php

namespace App\Support;

class TrustKnowledgeSourcePresenter
{
    /**
     * @return array<int, array{url: string, label: string}>
     */
    public static function sources(array $texts): array
    {
        $sources = [];

        foreach ($texts as $text) {
            preg_match_all('~https?://[^\s<>"\']+~iu', (string) $text, $matches);

            foreach ($matches[0] as $candidate) {
                $url = rtrim($candidate, '.,;:!?)]}');

                if (! self::isSafeUrl($url) || isset($sources[$url])) {
                    continue;
                }

                $host = parse_url($url, PHP_URL_HOST);
                $sources[$url] = [
                    'url' => $url,
                    'label' => 'Fonte esterna: '.$host,
                ];
            }
        }

        return array_values($sources);
    }

    /**
     * Produces escaped prose with local links to the separately rendered,
     * validated sources. It never accepts HTML from editorial fields.
     *
     * @param  array<int, array{url: string, label: string}>  $sources
     */
    public static function prose(string $text, array $sources): string
    {
        $indexByUrl = [];

        foreach ($sources as $index => $source) {
            $indexByUrl[$source['url']] = $index + 1;
        }

        $escaped = e($text);
        $escaped = preg_replace_callback(
            '~https?://[^\s&lt;&quot;]+~iu',
            static function (array $match) use ($indexByUrl): string {
                $url = html_entity_decode(rtrim($match[0], '.,;:!?)]}'), ENT_QUOTES, 'UTF-8');
                $number = $indexByUrl[$url] ?? null;

                return $number === null
                    ? e($match[0])
                    : '<a class="trust-knowledge-summary__reference" href="#trust-source-'.$number.'" aria-label="Vai alla fonte '.$number.'">['.$number.']</a>';
            },
            $escaped
        );

        return nl2br($escaped);
    }

    private static function isSafeUrl(string $url): bool
    {
        $parts = parse_url($url);

        return is_array($parts)
            && in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            && ! empty($parts['host']);
    }
}
