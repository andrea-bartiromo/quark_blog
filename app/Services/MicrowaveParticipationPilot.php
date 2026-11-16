<?php

namespace App\Services;

use App\Models\Article;
use DOMDocument;
use DOMElement;
use DOMXPath;

class MicrowaveParticipationPilot
{
    public function isEnabledFor(Article $article): bool
    {
        return (bool) config('participation.microwave_pilot.enabled', false)
            && $article->id === (int) config('participation.microwave_pilot.article_id', 32);
    }

    /**
     * Inserisce il frammento solo davanti al primo h2 il cui testo coincide
     * con l'ancora editoriale. Il corpo dell'articolo resta immutato.
     */
    public function insertBeforeAnchor(string $html, string $fragment): string
    {
        if (trim($html) === '' || trim($fragment) === '') {
            return $html;
        }

        $document = $this->documentFor('<div id="kairus-pilot-root">'.$html.'</div>');

        if ($document === null) {
            return $html;
        }

        $xpath = new DOMXPath($document);
        $anchors = collect(config('participation.microwave_pilot.anchor_headings', []))
            ->filter(fn ($heading) => is_string($heading))
            ->map(fn (string $heading) => trim($heading))
            ->filter()
            ->all();

        foreach ($xpath->query('//h2') ?: [] as $heading) {
            if (! $heading instanceof DOMElement || ! in_array(trim($heading->textContent), $anchors, true)) {
                continue;
            }

            $fragmentDocument = $this->documentFor('<div id="kairus-pilot-fragment">'.$fragment.'</div>');
            $fragmentRoot = $fragmentDocument?->getElementById('kairus-pilot-fragment');

            if (! $fragmentRoot || ! $heading->parentNode) {
                return $html;
            }

            foreach (iterator_to_array($fragmentRoot->childNodes) as $node) {
                $heading->parentNode->insertBefore($document->importNode($node, true), $heading);
            }

            $root = $document->getElementById('kairus-pilot-root');

            return $root ? $this->innerHtml($root) : $html;
        }

        return $html;
    }

    private function documentFor(string $html): ?DOMDocument
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrors = libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="utf-8" ?>'.$html,
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        return $loaded ? $document : null;
    }

    private function innerHtml(DOMElement $element): string
    {
        $html = '';

        foreach ($element->childNodes as $child) {
            $html .= $element->ownerDocument?->saveHTML($child) ?? '';
        }

        return $html;
    }
}
