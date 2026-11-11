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

        $document = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $loaded = $document->loadHTML(
            '<?xml encoding="utf-8" ?><div id="kairus-pilot-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();

        if (! $loaded) {
            return $html;
        }

        $xpath = new DOMXPath($document);
        $anchor = trim((string) config('participation.microwave_pilot.anchor_heading', ''));

        foreach ($xpath->query('//h2') ?: [] as $heading) {
            if (! $heading instanceof DOMElement || trim($heading->textContent) !== $anchor) {
                continue;
            }

            $holder = $document->createDocumentFragment();
            if (! $holder->appendXML($fragment)) {
                return $html;
            }

            $heading->parentNode?->insertBefore($holder, $heading);

            $root = $document->getElementById('kairus-pilot-root');

            return $root ? $this->innerHtml($root) : $html;
        }

        return $html;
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
