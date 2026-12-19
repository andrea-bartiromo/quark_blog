<?php

namespace App\Services;

/**
 * Presentation-only: trasforma il testo libero di Article::primary_sources
 * in una lista di elementi da mostrare al lettore, senza mai reinterpretare
 * il contenuto come dato strutturato che non è. Non tocca né normalizza il
 * valore salvato — nessuna scrittura, nessuna migration, nessun cambiamento
 * al contratto di salvataggio (fuori scope di questo servizio).
 *
 * Riconosce come "link" solo una riga che, per intero, è un URL assoluto
 * http/https valido oppure un identificatore DOI: qualunque altra riga
 * (testo descrittivo, URL con schema non sicuro, testo misto a URL/DOI,
 * markup ostile) resta testo semplice — mai perso, mai promosso a link per
 * inferenza. Deliberatamente NON estrae un URL/DOI incorporato dentro una
 * riga di testo più lunga (es. "Fonte: https://...") — vedi
 * docs/TRUST_LAYER_PUBLIC_SOURCES_V1.md, sezione sulla sintesi con la PR
 * parallela #508: un'estrazione parziale via regex aumenta la superficie
 * di link fuorvianti costruiti ad arte per un guadagno minimo.
 */
class ArticlePrimarySourcesParser
{
    private const DOI_PATTERN = '~^(?:https?://(?:dx\.)?doi\.org/)?(10\.\d{4,9}/[-._;()/:A-Za-z0-9]+)$~';

    /**
     * @return array<int, array{type: string, text: string, url: ?string}>
     */
    public function parse(?string $raw): array
    {
        if (blank($raw)) {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];

        $items = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $items[] = $this->classify($line);
        }

        return $items;
    }

    /**
     * Interpret complete bibliographies separated by blank lines.
     * Return null when the field should use the existing line-by-line format.
     *
     * @return list<array{type: string, text: string, url: string, note: string, group: ?string, alternate: ?array}>|null
     */
    public function parseGrouped(?string $raw): ?array
    {
        $normalized = str_replace(["\r\n", "\r"], "\n", trim((string) $raw));
        $blocks = preg_split('/\n(?:\h*\n)+/', $normalized) ?: [];
        $group = null;
        $needsCitation = false;
        $citations = [];

        foreach ($blocks as $block) {
            $lines = $this->parse($block);
            if (count($lines) === 1 && $lines[0]['type'] === 'text'
                && preg_match('/^\p{Lu}[\p{Lu}\p{M}]+(?: +[\p{Lu}\p{M}]+)+$/u', $lines[0]['text'])) {
                if ($needsCitation) {
                    return null;
                }
                $group = $lines[0]['text'];
                $needsCitation = true;

                continue;
            }

            $types = array_column($lines, 'type');
            $alternate = null;
            if ($types === ['text', 'text', 'link', 'text', 'link']
                && strcasecmp($lines[3]['text'], 'Versione accessibile:') === 0) {
                $alternate = ['text' => rtrim($lines[3]['text'], ':'), 'url' => $lines[4]['url']];
            } elseif ($types !== ['text', 'text', 'link']) {
                return null;
            }

            $citations[] = [
                'type' => 'citation',
                'text' => $lines[0]['text'],
                'url' => $lines[2]['url'],
                'note' => $lines[1]['text'],
                'group' => $group,
                'alternate' => $alternate,
            ];
            $needsCitation = false;
        }

        return ! $needsCitation && count($citations) >= 2 ? $citations : null;
    }

    /**
     * @return array{type: string, text: string, url: ?string}
     */
    private function classify(string $line): array
    {
        // Il pattern DOI va verificato prima del controllo URL generico:
        // un https://dx.doi.org/... è già di per sé un URL assoluto valido,
        // ma qui va normalizzato a doi.org (senza "dx.") invece di essere
        // pubblicato con l'host legacy.
        if (preg_match(self::DOI_PATTERN, $line, $match) === 1) {
            $doi = rtrim($match[1], '.,;:)]');

            return ['type' => 'link', 'text' => $line, 'url' => 'https://doi.org/'.$doi];
        }

        if ($this->isSafeAbsoluteUrl($line)) {
            return ['type' => 'link', 'text' => $line, 'url' => $line];
        }

        return ['type' => 'text', 'text' => $line, 'url' => null];
    }

    private function isSafeAbsoluteUrl(string $value): bool
    {
        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
