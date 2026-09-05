<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service;

use App\Core\Contract\MechanicsBacklogInterface;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;

/**
 * **Ce que le moteur Riftbound ne sait pas encore faire, ordonné par ce que chaque chantier
 * débloquerait** — l'implémentation de {@see MechanicsBacklogInterface} pour ce plugin.
 *
 * <a id="trois-sources-un-tableau"></a>
 * ## Trois sources, un seul tableau
 *
 * | Source | Ce qu'elle range | `family` |
 * |---|---|---|
 * | les refus du compilateur | une famille × un détail — `unsupported_node:cost_gated` | la valeur de {@see EffectCompilationRefusal} |
 * | le vocabulaire des effets | un `effectId` du dictionnaire **sans handler**, avec ses nœuds au corpus | `effect_without_handler` |
 * | les événements sans émetteur | une entrée de {@see UnemittedEvent}, avec la règle qu'elle cite | `unemitted_event_producer` |
 *
 * Les trois se recouvrent volontairement : un effet sans handler **apparaît aussi** parmi les
 * refus, sous les familles dont le détail est clefé sur un effet. Ce sont trois **lectures** du
 * même corpus et non trois populations disjointes — les sommer n'aurait aucun sens, et le rapport
 * les rend en trois sections pour cette raison.
 *
 * <a id="un-seul-compteur"></a>
 * ## Un seul compteur, trois filtres
 *
 * Les trois sources ne diffèrent que par la **question posée à un refus** — « est-ce ce couple ? »,
 * « cite-t-il cet effet ? », « est-ce cet événement ? » — donc `countFor()` compte pour un filtre
 * quelconque et les trois sources s'en servent. Trois comptages écrits séparément auraient dû
 * rendre le même verdict à l'octet près sur `soleObstacle`, ce qui est exactement la seconde liste
 * que ce dépôt refuse partout (`RiftboundEffectsCoverageMeasure` `#jamais-deux-listes`).
 *
 * <a id="tete-du-detail"></a>
 * ## Comment un refus « cite un effet » — mesuré, jamais deviné
 *
 * Trois familles portent un détail clefé sur un identifiant d'effet, et le séparateur diffère :
 * `unsupported_effect` écrit `move:to:none`, `targeting_effect` écrit `kill:filter:statComparisons`
 * et `unsupported_field` écrit `deal_damage.source`. La **tête** du détail — ce qui précède le
 * premier `:` ou `.` — est donc l'identifiant, et il n'est retenu que s'il figure réellement dans
 * le dictionnaire. Un détail dont la tête n'est pas un effet connu n'est rattaché à personne
 * plutôt qu'à un effet approchant : c'est un aveu, pas un rattachement au jugé.
 *
 * <a id="cartes-sans-verdict"></a>
 * ## Une carte refusée peut n'avoir AUCUNE capacité refusée, et c'est compté ainsi
 *
 * Deux refus du grain carte ne viennent d'aucune capacité : `no_artifact` (rien à lire) et le
 * `malformed` d'une capacité qui n'est pas un tableau. Ces cartes entrent dans `first` — c'est ce
 * que la couverture publie — et n'entrent dans **aucun** `soleObstacle` : rien ne dit qu'un
 * chantier nommé les ferait entrer. Les y compter aurait gonflé un plafond sur un défaut de
 * données.
 *
 * @phpstan-import-type BacklogRow from MechanicsBacklogInterface
 */
final readonly class RiftboundMechanicsBacklog implements MechanicsBacklogInterface
{
    private const SLUG = 'riftbound';

    /**
     * Les familles dont le détail commence par un identifiant d'effet — voir `#tete-du-detail`.
     * Une famille ajoutée au vocabulaire n'entre ici que si son détail est réellement clefé ainsi.
     */
    private const EFFECT_KEYED = [
        'unsupported_effect',
        'targeting_effect',
        'unsupported_field',
    ];

    public function __construct(
        private RiftboundEffectsCoverageMeasure $measure,
        // Le compte de nœuds par effet se lit sur l'ARTEFACT et non sur un refus (voir
        // `effectRows()`), donc ce service ouvre les mêmes fichiers que le compilateur.
        private RiftboundCardAstReader $ast,
    ) {
    }

    public function supports(Game $game): bool
    {
        return $game->getSlug() === self::SLUG;
    }

    /**
     * @return list<BacklogRow>
     */
    public function backlog(Game $game): array
    {
        $cards = $this->measure->corpus();

        if ($cards === []) {
            return [];
        }

        $measure = $this->measure->measure($cards);
        $names = $this->namesOf($cards);
        $refusedPairs = $this->refusedPairsPerCard($cards, $measure);

        $rows = [
            ...$this->refusalRows($measure, $names, $refusedPairs),
            ...$this->effectRows($cards, $measure, $names, $refusedPairs),
            ...$this->eventRows($measure, $names, $refusedPairs),
        ];

        // ⚖️ n°3 de la task-77 : le tri est le PLAFOND décroissant, puis le premier refus. Ce sont
        // deux mesures, jamais une priorité — trier sur autre chose serait une opinion.
        usort($rows, static fn (array $a, array $b): int => [$b['cards']['soleObstacle'], $b['cards']['first']]
            <=> [$a['cards']['soleObstacle'], $a['cards']['first']]);

        return $rows;
    }

    /**
     * Les couples (famille, détail) refusés de CHAQUE carte refusée, au grain de la capacité.
     *
     * Une carte jouable n'a pas d'entrée : elle n'a aucun obstacle, donc aucun chantier ne la
     * débloque. Une carte refusée sans capacité refusée en a une, **vide** — voir
     * `#cartes-sans-verdict`.
     *
     * @param list<array<string, mixed>> $cards
     * @param array<string, mixed>       $measure
     *
     * @return array<string, list<string>> identifiant de carte => couples `famille|détail`
     */
    private function refusedPairsPerCard(array $cards, array $measure): array
    {
        /** @var array<string, list<string>> $refusedCards */
        $refusedCards = $measure['refusedCards'];

        $refused = [];
        foreach ($refusedCards as $ids) {
            foreach ($ids as $cardId) {
                $refused[$cardId] = [];
            }
        }

        foreach ($this->measure->abilityVerdicts($cards) as $cardId => $verdicts) {
            if (!array_key_exists($cardId, $refused)) {
                continue;
            }

            foreach ($verdicts as $verdict) {
                if ($verdict['refusal'] !== null) {
                    $refused[$cardId][] = $verdict['refusal'] . '|' . $verdict['detail'];
                }
            }
        }

        return $refused;
    }

    /**
     * Les trois comptes et les deux listes, pour un filtre quelconque sur un couple — voir
     * `#un-seul-compteur`.
     *
     * @param array<string, list<string>>  $refusedPairs
     * @param array<string, string>        $names
     * @param callable(string, string):bool $matches
     *
     * @return array{
     *     cards: array{first: int, soleObstacle: int, shared: int},
     *     soleObstacleCards: list<array{id: string, name: string}>,
     *     sharedCards: list<array{id: string, name: string}>
     * }
     */
    private function countFor(int $first, array $refusedPairs, array $names, callable $matches): array
    {
        $sole = [];
        $shared = [];

        foreach ($refusedPairs as $cardId => $pairs) {
            if ($pairs === []) {
                continue;
            }

            $hit = 0;
            foreach ($pairs as $pair) {
                [$family, $detail] = explode('|', $pair, 2);
                if ($matches($family, $detail)) {
                    ++$hit;
                }
            }

            if ($hit === 0) {
                continue;
            }

            $entry = ['id' => $cardId, 'name' => $names[$cardId] ?? $cardId];

            if ($hit === count($pairs)) {
                $sole[] = $entry;

                continue;
            }

            $shared[] = $entry;
        }

        return [
            'cards' => ['first' => $first, 'soleObstacle' => count($sole), 'shared' => count($shared)],
            'soleObstacleCards' => $sole,
            'sharedCards' => $shared,
        ];
    }

    /**
     * Source 1 — une ligne par couple (famille, détail) que le compilateur a réellement rendu.
     *
     * `first` est repris **tel quel** de la mesure de couverture, donc cette colonne est
     * comparable ligne à ligne avec `riftbound:effects:coverage`.
     *
     * @param array<string, mixed>        $measure
     * @param array<string, string>       $names
     * @param array<string, list<string>> $refusedPairs
     *
     * @return list<BacklogRow>
     */
    private function refusalRows(array $measure, array $names, array $refusedPairs): array
    {
        /** @var array<string, array<string, int>> $refusals */
        $refusals = $measure['refusals'];

        $rows = [];
        foreach ($refusals as $family => $details) {
            foreach ($details as $detail => $first) {
                $rows[] = [
                    'mechanic' => $family . ':' . $detail,
                    'family' => $family,
                    'detail' => (string) $detail,
                    // Une famille de refus ne cite aucune règle : c'est le NOM de ce que le
                    // compilateur ne sait pas lire, pas une clause du règlement.
                    'rule' => null,
                    ...$this->countFor(
                        $first,
                        $refusedPairs,
                        $names,
                        static fn (string $f, string $d): bool => $f === $family && $d === (string) $detail,
                    ),
                ];
            }
        }

        return $rows;
    }

    /**
     * Source 2 — un effet du vocabulaire fermé **sans handler**, avec le nombre de nœuds que le
     * corpus en porte.
     *
     * Le compte de nœuds est lu sur les **artefacts** et pas sur les refus : un effet peut être
     * écrit vingt fois dans le corpus et n'apparaître dans aucun refus parce qu'une autre forme
     * de sa carte lève d'abord. C'est la mesure qui distingue « personne ne l'écrit » de « il est
     * partout et masqué ».
     *
     * @param list<array<string, mixed>>  $cards
     * @param array<string, mixed>        $measure
     * @param array<string, string>       $names
     * @param array<string, list<string>> $refusedPairs
     *
     * @return list<BacklogRow>
     */
    private function effectRows(array $cards, array $measure, array $names, array $refusedPairs): array
    {
        /** @var array<string, array<string, int>> $refusals */
        $refusals = $measure['refusals'];
        $nodes = $this->effectNodeCounts($cards);

        $rows = [];
        foreach ($this->measure->dictionaryIds() as $effectId) {
            if (ExecutableEffect::handlerFor($effectId) !== null) {
                continue;
            }

            $matches = fn (string $family, string $detail): bool => in_array($family, self::EFFECT_KEYED, true)
                && $this->headOf($detail) === $effectId;

            $first = 0;
            foreach ($refusals as $family => $details) {
                foreach ($details as $detail => $count) {
                    if ($matches($family, (string) $detail)) {
                        $first += $count;
                    }
                }
            }

            $rows[] = [
                'mechanic' => 'effect:' . $effectId,
                'family' => 'effect_without_handler',
                'detail' => sprintf('%d nœuds au corpus', $nodes[$effectId] ?? 0),
                'rule' => null,
                ...$this->countFor($first, $refusedPairs, $names, $matches),
            ];
        }

        return $rows;
    }

    /**
     * Source 3 — un événement que le corpus écoute et que `GameEvent` ne crie pas.
     *
     * C'est la seule des trois sources dont les lignes citent une **règle** : la table fermée la
     * porte pour chaque entrée, à côté de son producteur.
     *
     * @param array<string, mixed>        $measure
     * @param array<string, string>       $names
     * @param array<string, list<string>> $refusedPairs
     *
     * @return list<BacklogRow>
     */
    private function eventRows(array $measure, array $names, array $refusedPairs): array
    {
        /** @var array<string, array<string, int>> $refusals */
        $refusals = $measure['refusals'];
        $family = EffectCompilationRefusal::UnemittedEvent->value;

        $rows = [];
        foreach (UnemittedEvent::cases() as $event) {
            $rows[] = [
                'mechanic' => 'event:' . $event->value,
                'family' => 'unemitted_event_producer',
                'detail' => $event->producer()->value,
                'rule' => $event->rule(),
                ...$this->countFor(
                    $refusals[$family][$event->value] ?? 0,
                    $refusedPairs,
                    $names,
                    static fn (string $f, string $d): bool => $f === $family && $d === $event->value,
                ),
            ];
        }

        return $rows;
    }

    /**
     * Combien de nœuds `effect` de chaque identifiant le corpus porte, artefacts compris — un
     * balayage récursif, parce qu'un effet peut être niché sous un mode, une séquence ou une
     * capacité déclenchée.
     *
     * @param list<array<string, mixed>> $cards
     *
     * @return array<string, int>
     */
    private function effectNodeCounts(array $cards): array
    {
        $counts = [];

        foreach ($cards as $card) {
            $artifact = $this->ast->read((string) ($card['id'] ?? ''));
            $this->countEffectNodes($artifact, $counts);
        }

        return $counts;
    }

    /**
     * @param array<string, int> $counts
     */
    private function countEffectNodes(mixed $node, array &$counts): void
    {
        if (!is_array($node)) {
            return;
        }

        if (isset($node['effectId']) && is_string($node['effectId'])) {
            $counts[$node['effectId']] = ($counts[$node['effectId']] ?? 0) + 1;
        }

        foreach ($node as $child) {
            $this->countEffectNodes($child, $counts);
        }
    }

    /**
     * La tête d'un détail — ce qui précède le premier `:` ou `.`. Voir `#tete-du-detail`.
     */
    private function headOf(string $detail): string
    {
        return preg_split('/[:.]/', $detail, 2)[0] ?? $detail;
    }

    /**
     * @param list<array<string, mixed>> $cards
     *
     * @return array<string, string>
     */
    private function namesOf(array $cards): array
    {
        $names = [];
        foreach ($cards as $card) {
            $id = (string) ($card['id'] ?? '');
            $names[$id] = (string) ($card['name'] ?? $id);
        }

        return $names;
    }
}
