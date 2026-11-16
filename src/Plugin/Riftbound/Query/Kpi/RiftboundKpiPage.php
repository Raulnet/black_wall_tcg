<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query\Kpi;

use App\Core\Deck\Entity\DeckAnalyse;
use App\Core\Deck\Query\DeckAnalysisSummary;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckAnalyse;

/**
 * La page `/decks/{id}/analyse` — les vingt-sept KPI groupés par famille (`getdesign.md`
 * §12.7).
 *
 * Le seul point qui connaît les sept lectures, comme `RiftboundDeckAnalyse` est le seul point
 * qui connaît les sept familles de calcul. Rien n'est calculé ici : tout vient de la ligne
 * `DeckAnalyse` déjà stockée, ce qui garantit que la page affiche l'analyse **telle qu'elle a
 * été produite**, avec les paramètres qui l'ont produite.
 *
 * Trois choses n'appartiennent à aucune famille et sont donc assemblées ici :
 *
 * - **l'horizon**, parce que le KPI 12 borne les vingt-six autres et devient du chrome ;
 * - **les hypothèses d'appelant**, parce qu'elles valent pour toute la page ;
 * - **les tensions assumées**, parce qu'elles apparient deux KPI de familles différentes.
 */
final readonly class RiftboundKpiPage
{
    public function __construct(
        private RiftboundDrawKpiView $draw = new RiftboundDrawKpiView(),
        private RiftboundResourceKpiView $resources = new RiftboundResourceKpiView(),
        private RiftboundSupplyKpiView $supply = new RiftboundSupplyKpiView(),
        private RiftboundComboKpiView $combo = new RiftboundComboKpiView(),
        private RiftboundBoardKpiView $board = new RiftboundBoardKpiView(),
        private RiftboundPermissionKpiView $permission = new RiftboundPermissionKpiView(),
        private RiftboundUsageBoundView $bound = new RiftboundUsageBoundView(),
    ) {
    }

    /**
     * Cette page rend-elle l'analyse de ce jeu ? Seulement celle de Riftbound : elle lit les colonnes nommées que
     * `RiftboundDeckAnalyse` remplit, et l'analyse stockée d'un autre jeu y rendrait des familles vides. Un jeu qui
     * sait analyser un deck n'a pas pour autant d'écran d'analyse (one-piece E3/4.1, ADR 0204).
     */
    public function supports(?Game $game): bool
    {
        return $game?->getSlug() === RiftboundDeckAnalyse::GAME_SLUG;
    }

    /**
     * @return array{
     *     horizon: array{validThrough: int|null, exhaustion: int|null, mainDeckSize: int},
     *     parameters: list<array{key: string, value: string, live: bool}>,
     *     families: list<KpiFamily>,
     *     tensions: list<array{left: string, right: string, explanation: string}>,
     *     bound: list<array{name: string, copies: int, bound: string, unbounded: bool, note: string}>,
     *     total: int
     * }
     */
    public function build(DeckAnalyse $analysis): array
    {
        $summary = DeckAnalysisSummary::fromAnalysis($analysis);
        $exhaustion = $analysis->getDeckExhaustion();
        $validThrough = isset($exhaustion['validThroughTurn']) ? (int) $exhaustion['validThroughTurn'] : null;

        $families = [
            $this->family('draw', $this->draw->cards($analysis, $validThrough)),
            $this->family('resources', $this->resources->cards($analysis, $summary, $validThrough)),
            $this->family('supply', $this->supply->cards($analysis)),
            $this->family('combo', $this->combo->cards($analysis, $validThrough)),
            $this->family('board', $this->board->cards($analysis, $validThrough)),
            $this->family('permission', $this->permission->cards($analysis, $validThrough)),
            $this->family('bound', []),
        ];

        return [
            'horizon' => [
                'validThrough' => $validThrough,
                'exhaustion' => $exhaustion['exhaustionTurn'] ?? null,
                'mainDeckSize' => (int) ($exhaustion['mainDeckSize'] ?? 0),
            ],
            'parameters' => $this->parameters($analysis),
            'families' => $families,
            'tensions' => $this->tensions($analysis),
            'bound' => $this->bound->rows($analysis),
            // Le compte annoncé est celui de l'index, pas celui des cartes rendues : une
            // combo non déclarée ne retire pas un KPI du modèle.
            'total' => array_sum(array_map(
                static fn (string $key): int => RiftboundKpiCatalog::countIn($key),
                array_keys(RiftboundKpiCatalog::FAMILIES),
            )),
        ];
    }

    /**
     * @param list<KpiCard> $cards
     */
    private function family(string $key, array $cards): KpiFamily
    {
        $family = RiftboundKpiCatalog::FAMILIES[$key];

        return new KpiFamily($key, $family['name'], $family['population'], $family['document'], $cards);
    }

    /**
     * Les hypothèses d'appelant, affichées parce qu'elles sont les seules choses de cette page
     * qu'un lecteur peut faire varier.
     *
     * §12.7 : « les mêmes paramètres donnent les mêmes nombres, et les paramètres sont sous
     * les yeux » — c'est ce qui rend le déterminisme palpable plutôt que déclaratif.
     *
     * **`consistencyThreshold` est le seul marqué `live`.** C'est la seule hypothèse dont
     * §12.7 autorise qu'une valeur soit colorée, à condition que le seuil soit affiché à
     * côté : toutes les autres sont des faits du calcul, pas des seuils d'appréciation.
     *
     * @return list<array{key: string, value: string, live: bool}>
     */
    private function parameters(DeckAnalyse $analysis): array
    {
        $parameters = $analysis->getParameters();
        $shown = ['onThePlay', 'consistencyThreshold', 'extraDrawsByTurn', 'extraRunesByTurn',
            'openingHandSize', 'mulliganSize', 'runesPerTurn', 'mainDeckSize', 'runeDeckSize'];

        $rows = [];
        foreach ($shown as $key) {
            if (!array_key_exists($key, $parameters)) {
                continue;
            }

            $rows[] = [
                'key' => $key,
                'value' => $this->scalar($parameters[$key]),
                'live' => $key === 'consistencyThreshold',
            ];
        }

        return $rows;
    }

    /** Un paramètre en une chaîne courte — un tableau vide se lit `[]`, jamais « aucun ». */
    private function scalar(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return '['.implode(',', array_map(fn (mixed $item): string => $this->scalar($item), $value)).']';
        }

        return (string) $value;
    }

    /**
     * Les contradictions assumées, appariées.
     *
     * « Deux KPI se contredisent parfois, et c'est voulu. […] Réconcilier de force ferait
     * répondre faux à l'une des questions. » Un lecteur qui voit deux Might différents pour le
     * même deck conclut à un bug : les deux valeurs sont donc côte à côte, avec la phrase qui
     * dit pourquoi l'écart **est** l'information. Ne jamais les afficher loin l'une de l'autre
     * sans cette mention.
     *
     * @return list<array{left: string, right: string, explanation: string}>
     */
    private function tensions(DeckAnalyse $analysis): array
    {
        $tensions = [];

        $pressure = $analysis->getBoardPressure();
        $combat = $analysis->getCombatModifiers();
        if ($pressure !== [] && $combat !== []) {
            $tensions[] = [
                'left' => sprintf('#18 boardPressure — Might %d', (int) ($combat['printedMight'] ?? 0)),
                'right' => sprintf('#21 combatModifiers — Might %d en attaque', (int) ($combat['attackMight'] ?? 0)),
                'explanation' => "Le Might imprimé n'est pas celui qui se bat. Les réconcilier ferait répondre faux"
                    ." à l'une des deux questions — l'écart est l'information.",
            ];
        }

        $balance = $analysis->getDomainBalance()['byDomain'] ?? [];
        if ($balance !== []) {
            $tensions[] = [
                'left' => '#15 domainBalance — couleurs imprimées '.$this->shares($balance, 'printedCopies'),
                'right' => '#15 domainBalance — demande en Power '.$this->shares($balance, 'powerDemanded'),
                'explanation' => 'Les deux classements diffèrent parce qu\'ils lisent deux choses distinctes :'
                    .' ce qu\'un joueur appelle les couleurs du deck, et ce que le rune deck doit réellement payer.',
            ];
        }

        return $tensions;
    }

    /**
     * @param array<string, array<string, mixed>> $byDomain
     */
    private function shares(array $byDomain, string $field): string
    {
        $parts = [];
        foreach ($byDomain as $domain => $entry) {
            $parts[] = sprintf('%s %d', $domain, (int) ($entry[$field] ?? 0));
        }

        return implode(' / ', $parts);
    }
}
