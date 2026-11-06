<?php

namespace App\Support;

/**
 * Prepara in modo sicuro i riferimenti URL presenti nel testo editoriale
 * dell'anteprima interna "Cosa sappiamo davvero".
 */
class TrustKnowledgeSourcePresenter
{
    private const URL_PATTERN = '~(https?://[^\s<>"\']+)~iu';

    /**
     * @param  array<int, string|null>  $texts
     * @return array<int, array{url: string, label: string}>
     */
    public static function sources(array $texts): array
    {
        $sources = [];

        foreach ($texts as $text) {
            if (! is_string($text) || $text === '') {
                continue;
            }

            preg_match_all(self::URL_PATTERN, $text, $matches);

            foreach ($matches[1] as $candidate) {
                $url = self::safeUrl($candidate);

                if ($url === null || isset($sources[$url])) {
                    continue;
                }

                $sources[$url] = [
                    'url' => $url,
                    'label' => 'Fonte esterna: '.self::host($url),
                ];
            }
        }

        return array_values($sources);
    }

    /**
     * Rende il testo editoriale escaped. Le sole URL già ammesse nella lista
     * fonti diventano rimandi locali, mai HTML o link arbitrari.
     *
     * @param  array<int, array{url: string, label: string}>  $sources
     */
    public static function prose(string $text, array $sources): string
    {
        $sourceNumbers = [];

        foreach ($sources as $index => $source) {
            $sourceNumbers[$source['url']] = $index + 1;
        }

        $parts = preg_split(self::URL_PATTERN, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        $html = '';

        foreach ($parts ?: [] as $part) {
            $url = self::safeUrl($part);

            if ($url !== null && isset($sourceNumbers[$url])) {
                $number = $sourceNumbers[$url];
                $punctuation = substr($part, strlen($url));
                $html .= '<a class="trust-knowledge-summary__reference" href="#trust-source-'.$number.'" aria-label="Vai alla fonte '.$number.'">['.$number.']</a>'.e($punctuation);

                continue;
            }

            $html .= e($part);
        }

        return nl2br($html, false);
    }

    private static function safeUrl(string $candidate): ?string
    {
        $url = rtrim($candidate, '.,;:!?)\\]}');

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || empty($parts['host'])) {
            return null;
        }

        return $url;
    }

    private static function host(string $url): string
    {
        return (string) parse_url($url, PHP_URL_HOST);
    }
}
