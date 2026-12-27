<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\SearchStudy;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;

/**
 * What the study of the search plays on this machine (cyberpunk E15/5.1, ADR 0922): one campaign per studied list and
 * per {@see StudyScenario}, on one campaign seed, with the budget and the volume the service READ of
 * `native_config.json`. Its document is `document/study/search/README.md`.
 *
 * <a id="volume"></a>
 * **The volume is a number of games per pair of lists**: a multiple of eight, each seed playing the eight variants, or
 * fewer than eight, the first variants of a single seed. The service refuses anything else.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 */
final readonly class StudyPlan
{
    public const int SEED = 11;

    /** What the synthesis counts: everything, a campaign that searches costs its games and never its counts. */
    private const array SYNTHESIS = ['actions', 'measures', 'opening_hand', 'variants', 'values', 'combos'];

    /** As many games at once as the measure of the budget plays (`document/engine/search-budget.md#conditions`). */
    private const int THREADS = 8;

    /** The eight variants (ADR 0900), each position beside the other so that two games already compare them. */
    private const array VARIANTS = [
        ['deckHand' => 'keep', 'opponentHand' => 'keep', 'first' => 'deck'],
        ['deckHand' => 'keep', 'opponentHand' => 'keep', 'first' => 'opponent'],
        ['deckHand' => 'mulligan', 'opponentHand' => 'mulligan', 'first' => 'deck'],
        ['deckHand' => 'mulligan', 'opponentHand' => 'mulligan', 'first' => 'opponent'],
        ['deckHand' => 'mulligan', 'opponentHand' => 'keep', 'first' => 'deck'],
        ['deckHand' => 'mulligan', 'opponentHand' => 'keep', 'first' => 'opponent'],
        ['deckHand' => 'keep', 'opponentHand' => 'mulligan', 'first' => 'deck'],
        ['deckHand' => 'keep', 'opponentHand' => 'mulligan', 'first' => 'opponent'],
    ];

    /** @param non-empty-list<string> $decks the lists studied, each against all of them */
    private function __construct(
        public array $decks,
        public int $gamesPerPair,
        public int $playouts,
        public float $exploration,
    ) {
    }

    /**
     * @param array<string, mixed> $settings the settings the service says it read
     * @param list<string> $decks
     *
     * @throws \InvalidArgumentException when they do not say how to play it
     */
    public static function of(array $settings, array $decks): self
    {
        $games = $settings['searchStudy']['gamesPerPair'] ?? throw new \InvalidArgumentException(
            'Le service ne dit pas `searchStudy.gamesPerPair` : son image est plus vieille que l\'étude, '
            .'`make cyberpunk-rust-build` puis `docker compose up -d engine`.',
        );
        $search = CyberpunkSearchSettings::of($settings, CyberpunkSearchSettings::CAMPAIGN)
            ?? throw new \InvalidArgumentException(
                '`search.campaignPlayouts` est null dans native_config.json : la recherche n\'a pas de budget.',
            );
        sort($decks);

        return new self(
            $decks ?: throw new \InvalidArgumentException('Aucune liste à étudier.'),
            $games,
            $search['playouts'],
            $search['exploration'],
        );
    }

    /**
     * @param list<string>|null $opponents every list of the study when omitted
     *
     * @return array<string, mixed> the configuration of a campaign
     */
    public function configuration(StudyScenario $scenario, string $deck, ?array $opponents = null): array
    {
        $variants = \count(self::VARIANTS);

        return [
            'format' => '1.0',
            'deck' => $deck,
            'opponents' => ['lists' => $opponents ?? $this->decks],
            'behaviours' => $scenario->behaviours(),
            'seeds' => max(1, intdiv($this->gamesPerPair, $variants)),
            'variants' => \array_slice(self::VARIANTS, 0, min($this->gamesPerPair, $variants)),
            'synthesis' => self::SYNTHESIS,
            'threads' => self::THREADS,
        ];
    }

    /**
     * The scenario of a stored campaign when it is one of this study, at this volume and this budget, whichever of its
     * lists it plays against; `null` otherwise.
     *
     * @param Summary $campaign
     */
    public function scenarioOf(array $campaign): ?StudyScenario
    {
        $scenario = StudyScenario::tryFrom($campaign['scenario'] ?? '');
        $deck = $campaign['configuration']['deck'] ?? null;
        $opponents = $campaign['configuration']['opponents']['lists'] ?? null;
        if (null === $scenario || !\in_array($deck, $this->decks, true) || !\is_array($opponents) || !array_is_list($opponents)) {
            return null;
        }
        $budget = CyberpunkSearchSettings::of($campaign['settings'] ?? [], CyberpunkSearchSettings::CAMPAIGN);

        // `==`, a base may store the keys in another order.
        return self::SEED === (int) $campaign['seed']
            && [] === array_diff($opponents, $this->decks)
            && $this->configuration($scenario, $deck, $opponents) == $campaign['configuration']
            && ['playouts' => $this->playouts, 'exploration' => $this->exploration] === $budget
                ? $scenario
                : null;
    }

    /** The games of the whole study, its three scenarios together. */
    public function games(): int
    {
        return \count(StudyScenario::cases()) * \count($this->decks) ** 2 * $this->gamesPerPair;
    }
}
