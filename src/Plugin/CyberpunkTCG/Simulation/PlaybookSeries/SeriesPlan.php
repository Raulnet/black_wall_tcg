<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Simulation\Combos\CombosAsked;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyPlan;

/**
 * What the series of the playbook plays (cyberpunk E17/4.3): each tracked list against all of them, `mcts` on both sides,
 * in the eight variants. The budget and the two limits are the ones the service READ of `native_config.json`; the seeds per
 * matchup are asked by who launches it, and have no default. Its document is `document/study/playbook/README.md`.
 *
 * @phpstan-import-type Summary from SimulationCampaignRepository
 * @phpstan-import-type Play from BookPlays
 * @phpstan-import-type Search from CyberpunkSearchSettings
 */
final readonly class SeriesPlan
{
    /** What the book reads (`document/study/playbook/README.md#demande`); victories are always counted. */
    public const array SYNTHESIS = ['combos', 'starts', 'counters', 'rival_plays', 'units'];

    /** How many plays a campaign may name (`document/engine/combos.md#limite-nommes`). */
    public const int PLAYS = 200;

    /** As many games at once as the measure its duration is estimated from (`document/engine/search-budget.md#conditions`). */
    private const int THREADS = 8;

    /**
     * @param non-empty-list<string> $decks    the lists studied, each against all of them
     * @param int<1, max>            $seeds    against each opponent list
     * @param Search                 $search
     * @param int                    $limit    how many chains a campaign keeps, by seat, position and opponent signature
     * @param int                    $counters the same for the counters of one card
     */
    private function __construct(
        public array $decks,
        public int $seeds,
        public array $search,
        public int $limit,
        public int $counters,
    ) {
    }

    /**
     * @param array<string, mixed> $settings the settings the service says it read
     * @param list<string>         $decks
     *
     * @throws \InvalidArgumentException when it cannot be played
     */
    public static function of(array $settings, array $decks, int $seeds): self
    {
        $search = CyberpunkSearchSettings::of($settings, CyberpunkSearchSettings::CAMPAIGN)
            ?? throw new \InvalidArgumentException(
                '`search.campaignPlayouts` est null dans native_config.json : la recherche n\'a pas de budget.',
            );
        sort($decks);

        return new self(
            $decks ?: throw new \InvalidArgumentException('Aucune liste à étudier.'),
            $seeds >= 1 ? $seeds : throw new \InvalidArgumentException('Au moins une graine par matchup.'),
            $search,
            CombosAsked::limit($settings),
            CombosAsked::countersLimit($settings),
        );
    }

    /**
     * The scenario both passes are stored under: the name of a pool of decks, so another number of lists has another one.
     */
    public function scenario(): string
    {
        return self::scenarioOf(\count($this->decks));
    }

    /** The one of a series of that many lists: what the book is derived from, without asking the engine. */
    public static function scenarioOf(int $lists): string
    {
        return \sprintf('playbook-%d-lists', $lists);
    }

    /**
     * The campaigns of one list. Without plays, one. With plays, one for every {@see PLAYS} of them, each on its own seed:
     * the parts of a book are other games, which add up.
     *
     * @param list<Play>|null $plays the plays of the book the list has access to; `null` in the first pass
     *
     * @return list<SeriesCampaign> none when the list has access to no play
     */
    public function campaigns(string $deck, int $seed, ?array $plays = null): array
    {
        $configuration = [
            'format' => '1.0',
            'deck' => $deck,
            'opponents' => ['lists' => $this->decks],
            'behaviours' => ['deck' => 'mcts', 'opponent' => 'mcts'],
            'seeds' => $this->seeds,
            'variants' => StudyPlan::VARIANTS,
            'synthesis' => self::SYNTHESIS,
            'threads' => self::THREADS,
        ];
        if (null === $plays) {
            return [new SeriesCampaign($seed, $configuration)];
        }
        $parts = array_chunk($plays, self::PLAYS);

        return array_map(
            static fn (array $part, int $rank): SeriesCampaign
                => new SeriesCampaign($seed + $rank, $configuration + [NamedPlays::KEY => $part]),
            $parts,
            array_keys($parts),
        );
    }

    /**
     * Whether this stored campaign is that one, finished under the settings of the moment.
     *
     * @param Summary $stored
     */
    public function played(SeriesCampaign $campaign, array $stored): bool
    {
        // `==`, a base may store the keys in another order.
        return $this->sameGames($campaign, $stored)
            && $this->scenario() === $stored['scenario']
            && $campaign->configuration == $stored['configuration']
            && $this->limit === CombosAsked::limit($stored['settings'] ?? [])
            && $this->counters === CombosAsked::countersLimit($stored['settings'] ?? []);
    }

    /**
     * Whether a finished campaign already played games of this one, whatever it counted: a game comes from the seed, the
     * two lists, who plays them and their budget, and is never added twice (`document/engine/combos.md#additionner`).
     *
     * @param Summary $stored
     */
    public function sameGames(SeriesCampaign $campaign, array $stored): bool
    {
        $configuration = $stored['configuration'];

        return SimulationCampaignStatus::Finished === $stored['status']
            && $campaign->seed === (int) $stored['seed']
            && $campaign->configuration['deck'] === $configuration['deck']
            && $campaign->configuration['behaviours'] == $configuration['behaviours']
            && [] !== array_intersect($this->decks, $configuration['opponents']['lists'] ?? [])
            && $this->search === CyberpunkSearchSettings::of($stored['settings'] ?? [], CyberpunkSearchSettings::CAMPAIGN);
    }
}
