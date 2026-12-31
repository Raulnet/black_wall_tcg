<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation\PlaybookSeries;

use App\Core\Simulation\Repository\SimulationCampaignRepository;
use App\Core\Simulation\SimulationCampaignStatus;
use App\Plugin\CyberpunkTCG\Native\CyberpunkSearchSettings;
use App\Plugin\CyberpunkTCG\Simulation\Combos\CombosAsked;
use App\Plugin\CyberpunkTCG\Simulation\NamedPlays;
use App\Plugin\CyberpunkTCG\Simulation\SearchStudy\StudyPlan;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisAfter;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisGains;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisJourneys;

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

    /** The opening hand of the studied deck, which the second pass alone asks (`document/engine/synthesis.md#main`). */
    private const string OPENING_HAND = 'opening_hand';

    /** How many plays may force their line in a campaign (`document/engine/combos.md#limite-nommes`). */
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
     * The campaign of one list. With the plays of the book, it also asks the journeys, what follows their
     * BREAK, what a chain brings in and the opening hand (cyberpunk E18/4.3), and names every one of them: a journey read
     * with other names is another one (ADR 0967).
     *
     * The first pass asks none of these: its configuration is what {@see played()} recognises a stored campaign by.
     *
     * @param list<list<Play>>|null $pools the plays the list has access to, pool by pool; `null` in the first pass
     */
    public function campaign(string $deck, int $seed, ?array $pools = null): SeriesCampaign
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
        if (null !== $pools) {
            array_push(
                $configuration['synthesis'],
                SynthesisJourneys::PART,
                SynthesisAfter::PART,
                SynthesisGains::PART,
                self::OPENING_HAND,
            );
            $configuration += self::named($pools);
        }

        return new SeriesCampaign($seed, $configuration);
    }

    /**
     * The first pools force the line of their chains, up to {@see PLAYS}: a pool is never cut in two. From the first that
     * does not fit, and for a counter of one card, which has no line, the plays are named for the journeys alone.
     *
     * @param list<list<Play>> $pools
     *
     * @return array<string, non-empty-list<Play>>
     */
    private static function named(array $pools): array
    {
        $plays = $journeyPlays = [];
        $full = false;
        foreach ($pools as $pool) {
            $chains = $alone = [];
            foreach ($pool as $play) {
                if (\count($play['cards']) > 1) {
                    $chains[] = $play;
                } else {
                    $alone[] = $play;
                }
            }
            $full = $full || \count($plays) + \count($chains) > self::PLAYS;
            $plays = [...$plays, ...($full ? [] : $chains)];
            $journeyPlays = [...$journeyPlays, ...($full ? $pool : $alone)];
        }

        return array_filter([NamedPlays::KEY => $plays, NamedPlays::JOURNEY_KEY => $journeyPlays]);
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
