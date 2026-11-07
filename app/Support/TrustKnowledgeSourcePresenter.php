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
     * Una sezione è considerata bibliografica solo se "Fonti" è una
     * intestazione autonoma di riga (anche Markdown) e occupa il resto del
     * campo. Così una citazione discorsiva che contiene la parola "fonti"
     * non viene mai rimossa dalla presentazione.
     */
    private const SOURCES_SECTION_PATTERN = '~^[\t ]*(?:#{1,6}[\t ]*)?fonti(?:[\t ]+(?:e|ed)[\t ]+(?:riferimenti|bibliografia))?[\t ]*:?[\t ]*\R(?<references>.*)\z~imus';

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
     * Separa una bibliografia chiaramente strutturata dal corpo della
     * risposta senza modificare il valore salvato. La separazione avviene
     * soltanto se il blocco contiene almeno una URL http/https sicura:
     * altrimenti il testo resta interamente visibile nel suo campo.
     *
     * @return array{body: string, source_section: string|null}
     */
    public static function splitRecognizedSourcesSection(string $text): array
    {
        if (! preg_match(self::SOURCES_SECTION_PATTERN, $text, $matches, PREG_OFFSET_CAPTURE)) {
            return ['body' => $text, 'source_section' => null];
        }

        $sourceSection = $matches['references'][0];

        if (self::sources([$sourceSection]) === []) {
            return ['body' => $text, 'source_section' => null];
        }

        $headingOffset = $matches[0][1];

        return [
            'body' => rtrim(substr($text, 0, $headingOffset)),
            'source_section' => trim($sourceSection),
        ];
    }

    /**
     * Ricava un'etichetta editoriale per ogni URL da una bibliografia
     * strutturata. L'etichetta resta una stringa da escaped rendering:
     * l'eventuale markup nei campi non diventa mai HTML.
     *
     * @param  iterable<int, string>  $sourceSections
     * @return array<string, string>
     */
    public static function labelsFromStructuredSources(iterable $sourceSections): array
    {
        $labels = [];

        foreach ($sourceSections as $sourceSection) {
            foreach (preg_split('/\\R/u', $sourceSection) ?: [] as $line) {
                preg_match_all(self::URL_PATTERN, $line, $matches);

                foreach ($matches[1] as $candidate) {
                    $url = self::safeUrl($candidate);

                    if ($url === null || isset($labels[$url])) {
                        continue;
                    }

                    $position = strpos($line, $candidate);
                    $label = $position === false ? '' : rtrim(substr($line, 0, $position), ' \\t—–-:;');

                    if ($label !== '') {
                        $labels[$url] = $label;
                    }
                }
            }
        }

        return $labels;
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
