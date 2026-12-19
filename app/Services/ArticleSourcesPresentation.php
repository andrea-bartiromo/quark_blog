<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;

/** Read-only reconciliation; stored body and source text are never rewritten. */
class ArticleSourcesPresentation
{
    public function __construct(
        private readonly ArticlePrimarySourcesParser $parser,
        private readonly ArticleManualSourcesDetector $detector,
    ) {}

    /**
     * @return array{items: array, has_manual_section: bool, body_link_urls: array}
     */
    public function resolve(?string $body, ?string $raw): array
    {
        $manual = $this->detector->hasManualSourcesSection($body);
        if (! $manual) {
            return [
                'items' => $this->parser->parseGrouped($raw) ?? $this->parser->parse($raw),
                'has_manual_section' => false,
                'body_link_urls' => [],
            ];
        }

        [$links, $texts] = $this->manualReferences((string) $body);
        $seen = array_fill_keys($links, true);
        $remaining = [];
        foreach ($this->parser->parse($raw) as $item) {
            if ($item['type'] === 'link') {
                if (isset($seen[$item['url']])) {
                    continue;
                }
                $seen[$item['url']] = true;
            } elseif (isset($texts[$this->textKey($item['text'])])) {
                continue;
            }
            $remaining[] = $item;
        }

        return ['items' => $remaining, 'has_manual_section' => true, 'body_link_urls' => $links];
    }

    /** @return array{array, array} */
    private function manualReferences(string $body): array
    {
        // Content after the legacy delimiter is escaped by the existing view:
        // HTML there must never be treated as an actual rendered source link.
        $mainBody = explode('---', $body, 2)[0];
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        try {
            if (! $document->loadHTML(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$mainBody.'</body></html>',
                LIBXML_NONET
            )) {
                return [[], []];
            }

            $nodes = (new DOMXPath($document))->query('//h1|//h2|//h3|//h4|//h5|//h6|//a|//p|//li|//blockquote');
            $sourceLevel = null;
            $links = [];
            $texts = [];
            foreach ($nodes ?: [] as $node) {
                if (! $node instanceof DOMElement || $this->isHidden($node)) {
                    continue;
                }
                $tag = strtolower($node->tagName);
                if (preg_match('/^h([1-6])$/', $tag, $match)) {
                    $level = (int) $match[1];
                    if ($this->detector->hasManualSourcesSection($document->saveHTML($node))) {
                        $sourceLevel = $level;
                    } elseif ($sourceLevel !== null && $level <= $sourceLevel) {
                        $sourceLevel = null;
                    }

                    continue;
                }
                if ($sourceLevel === null) {
                    continue;
                }
                $texts[$this->textKey($node->textContent)] = true;
                if ($tag === 'a') {
                    $href = trim($node->getAttribute('href'));
                    if (filter_var($href, FILTER_VALIDATE_URL)
                        && in_array(strtolower((string) parse_url($href, PHP_URL_SCHEME)), ['http', 'https'], true)) {
                        $links[$href] = true;
                    }
                }
            }

            return [array_keys($links), $texts];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private function textKey(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text);
    }

    private function isHidden(DOMElement $node): bool
    {
        for ($ancestor = $node; $ancestor instanceof DOMElement; $ancestor = $ancestor->parentNode) {
            if (in_array(strtolower($ancestor->tagName), ['script', 'style', 'template', 'noscript'], true)
                || $ancestor->hasAttribute('hidden')
                || strtolower($ancestor->getAttribute('aria-hidden')) === 'true'
                || preg_match('/(?:display\s*:\s*none|visibility\s*:\s*hidden)/i', $ancestor->getAttribute('style'))) {
                return true;
            }
        }

        return false;
    }
}
