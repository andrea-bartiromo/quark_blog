<?php

namespace App\Services\EditorialOperations;

/**
 * Cantiere 89 (programma "100 cantieri Kairus"): "Punteggio interno
 * spiegabile salute catalogo".
 *
 * EditorialOperationsDashboardService::snapshot() (Mission 09, esteso dal
 * Cantiere 86) già calcola `salute_operativa.open_problems_total` — la
 * somma di 15 termini sparsi in altrettante sezioni del catalogo. Un
 * editor doveva già aprire ogni sezione per capire QUALI problemi
 * componevano quel numero: questo servizio prende lo stesso identico
 * totale (mai un ricalcolo, mai una soglia o una regola di dominio
 * inventata qui) e lo traduce in un punteggio 0-100 con un elenco
 * "spiegabile" — una riga per ciascuno dei 15 termini, con la stessa
 * etichetta e lo stesso conteggio già presenti nello snapshot.
 *
 * Formula deliberatamente la più semplice possibile: punteggio = 100 -
 * problemi aperti (pavimento a 0). Nessun peso per categoria: pesare le
 * categorie in modo diverso richiederebbe un giudizio editoriale su quale
 * problema "conta di più", un giudizio che questo repository non ha mai
 * espresso altrove — e un punteggio pesato diversamente dal conteggio già
 * mostrato altrove (`open_problems_total`) potrebbe raccontare due storie
 * diverse per la stessa situazione, il contrario di "spiegabile".
 *
 * Sola lettura per costruzione: nessun metodo qui scrive sul database, e
 * nessuna query viene eseguita — tutto arriva già calcolato nello
 * snapshot passato dal chiamante.
 */
class CatalogHealthScoreService
{
    private const MAX_SCORE = 100;

    /**
     * Prende lo snapshot già calcolato da
     * EditorialOperationsDashboardService::snapshot() e lo riassume in un
     * punteggio con motivazione. Le 15 righe qui sotto rispecchiano
     * esattamente, una per una, i 15 termini sommati in
     * $openProblemsTotal dentro EditorialOperationsDashboardService::
     * snapshot() — se un cantiere futuro aggiunge un sedicesimo termine a
     * quella somma senza aggiungerlo anche qui, il test di
     * riconciliazione (somma della breakdown === open_problems_total)
     * fallisce rumorosamente invece di lasciare il punteggio silenziosamente
     * disallineato dal numero che l'editor vede altrove nella stessa pagina.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{score: int, max_score: int, open_problems_total: int, breakdown: list<array<string, mixed>>}
     */
    public function score(array $snapshot): array
    {
        $openProblemsTotal = $snapshot['salute_operativa']['open_problems_total'];
        $daPubblicare = collect($snapshot['da_pubblicare']);
        $percorsiOperativi = $snapshot['percorsi_operativi'];

        $breakdown = [
            $this->row('da_sistemare', 'Contenuto/attribuzione da sistemare', count($snapshot['da_sistemare'])),
            $this->row('contenuti_isolati', 'Articoli pubblicati senza Percorso', count($snapshot['contenuti_isolati'])),
            $this->row('contenuti_senza_concept', 'Articoli pubblicati senza Concept', count($snapshot['contenuti_senza_concept'])),
            $this->row('programmati_non_assegnati', 'Articoli programmati senza Percorso', count($snapshot['programmati_non_assegnati'])),
            $this->row('percorsi_readiness', 'Percorsi con problemi di readiness attuabili', $percorsiOperativi['actionable_readiness_count']),
            $this->row('percorsi_order_health', 'Percorsi con problemi di ordine editoriale attuabili', $percorsiOperativi['actionable_order_count']),
            $this->row('seo_violations', 'Violazioni qualità SEO', count($snapshot['seo']['violations'])),
            $this->row('pubblicazioni_in_ritardo', 'Pubblicazioni programmate in ritardo', $daPubblicare->where('overdue', true)->count()),
            $this->row('pubblicazioni_in_collisione', 'Pubblicazioni programmate allo stesso orario', $snapshot['pubblicazione_readiness']['collision_count']),
            $this->row('contenuti_da_aggiornare', 'Contenuti da aggiornare (verifica editoriale)', count($snapshot['contenuti_da_aggiornare'])),
            $this->row('percorsi_pillar_issues', 'Percorsi con pillar non coerente attuabile', $percorsiOperativi['actionable_pillar_count']),
            $this->row('percorsi_non_publishable_members', 'Percorsi con membri non pubblicabili', count($snapshot['percorsi_non_publishable_members'])),
            $this->row('content_graph_actionable', 'Voci attuabili del Content Graph', $snapshot['content_graph_actionable']['total']),
            $this->row('manutenzione_editoriale', 'Candidati in coda di manutenzione editoriale', $snapshot['manutenzione_editoriale']['pending_count']),
            $this->row('inbox_interna', 'Segnalazioni aperte nell\'inbox interna', $snapshot['inbox_interna']['pending_count']),
        ];

        return [
            'score' => max(0, self::MAX_SCORE - $openProblemsTotal),
            'max_score' => self::MAX_SCORE,
            'open_problems_total' => $openProblemsTotal,
            'breakdown' => $breakdown,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $key, string $label, int $count): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'count' => $count,
        ];
    }
}
