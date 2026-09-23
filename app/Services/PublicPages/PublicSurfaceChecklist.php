<?php

namespace App\Services\PublicPages;

/**
 * Checklist ripetibile per le superfici pubbliche prioritarie.
 *
 * Il servizio non esegue test browser né modifica dati: espone gli URL di
 * esempio realmente disponibili nell'ambiente e le verifiche da applicare
 * alle viewport desktop e mobile. Se manca un record pubblico dinamico,
 * l'URL resta null e la verifica viene dichiarata non eseguibile.
 */
class PublicSurfaceChecklist
{
    /**
     * @var list<string>
     */
    private const TARGET_KEYS = [
        'home',
        'notizie',
        'articolo',
        'percorsi_index',
        'percorso',
        'categoria',
        'ricerca',
        'autore',
        'metodologia',
    ];

    /**
     * @return list<array{
     *     key: string,
     *     label: string,
     *     route_name: string,
     *     kind: 'static'|'dynamic',
     *     sample_url: string|null,
     *     execution_status: 'ready'|'unavailable',
     *     checklist: array{
     *         desktop: list<string>,
     *         mobile: list<string>
     *     }
     * }>
     */
    public function pages(): array
    {
        $inventory = collect(app(PublicPageInventory::class)->pages())->keyBy('key');

        return array_map(function (string $key) use ($inventory): array {
            /** @var array{key: string, label: string, route_name: string, kind: 'static'|'dynamic', sample_url: string|null} $page */
            $page = $inventory->get($key);

            return [
                ...$page,
                'execution_status' => $page['sample_url'] === null ? 'unavailable' : 'ready',
                'checklist' => [
                    'desktop' => [
                        'Aprire l’URL a 1440px e verificare risposta 200.',
                        'Verificare landmark main, titolo della pagina e H1.',
                        'Percorrere i controlli con tastiera e verificare il focus visibile.',
                    ],
                    'mobile' => [
                        'Aprire l’URL a 390px senza zoom del browser.',
                        'Verificare assenza di overflow orizzontale e contenuto leggibile.',
                        'Verificare menu, ricerca e controlli principali con tastiera/touch.',
                    ],
                ],
            ];
        }, self::TARGET_KEYS);
    }
}
