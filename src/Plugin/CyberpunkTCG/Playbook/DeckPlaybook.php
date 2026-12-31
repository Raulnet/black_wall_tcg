<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Core\Simulation\Entity\SimulationCampaign;
use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\Combos\DeckAccess;
use App\Plugin\CyberpunkTCG\Simulation\CyberpunkCampaignLists;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRivalPlays;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * The playbook of a deck list, derived whole from the library of the plays and from its campaigns (cyberpunk E17/3.2,
 * `document/playbook/README.md#playbook-derive`): the plays it has access to, what each weighs by signature faced and by
 * position, what each of their starts became, the game plans when its campaigns counted the journeys
 * ({@see DeckPlans}), and the opening hand when they counted it ({@see DeckHands}). It writes no file.
 *
 * The same library and the same campaigns in the same order give the same playbook, to the byte.
 *
 * @phpstan-import-type Node from StartWeight
 *
 * @phpstan-type Discarded array{cards: list<string>, links: list<array{from: int, to: int, form: string}>, reason: string}
 */
final readonly class DeckPlaybook
{
    public function __construct(private CyberpunkCampaignLists $lists, private DeckAccess $access)
    {
    }

    /**
     * @param string                    $list      the name of a file of `Resources/Decks/`, without its extension
     * @param array<string, mixed>      $library   {@see PlayLibrary::of()}
     * @param iterable<IndexedCampaign> $campaigns every one the library cites, in the order they were stored; each is
     *                                             let go, and {@see CampaignChoice} says which ones this list reads
     * @param list<Discarded>           $discarded the plays set aside for this list alone
     *
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException a campaign that may not enter, that does not add up, or that is missing; a discarded
     *                                   play this list has not
     */
    public function of(string $list, array $library, iterable $campaigns, array $discarded = []): array
    {
        $deck = $this->lists->read($list);
        $matchups = $this->matchups($list, array_column($library['campaigns'], 'id'), $campaigns);
        $plays = $this->plays($library, $deck['list']);
        $aside = self::aside($discarded, $plays, $list);
        $plays = array_diff_key($plays, $aside);
        [$weighed, $lines] = self::weighed($plays, $matchups);
        $plans = DeckPlans::of($matchups, array_column($library['campaigns'], 'id'));
        $content = [
            'deck' => [
                'list' => $list,
                'signature' => $deck['signature'],
                'legends' => $this->access->legends($deck['list']),
            ],
            'library' => $library['fingerprint'],
            'points' => $matchups->points(),
            'matchups' => $matchups->played(),
            'plays' => $weighed,
            'starts' => self::starts($plays, $lines, $matchups, null !== $plans),
            'discarded' => array_values($aside),
        ] + (null === $plans ? [] : ['plans' => $plans]);
        $hands = DeckHands::of(
            $matchups,
            array_column($library['campaigns'], 'id'),
            $this->access->main($deck['list']),
            $content,
        );
        $content += null === $hands ? [] : ['hands' => $hands];
        $playbook = ['format' => PlaybookFormat::of($content), 'fingerprint' => ''] + $content;
        $playbook['fingerprint'] = self::fingerprint($playbook);
        foreach (PlaybookGuard::violations($playbook, $library) as $path => $violation) {
            throw new \LogicException(\sprintf('Le playbook dérivé ne tient pas son contrat, %s : %s.', $path, $violation));
        }

        return $playbook;
    }

    /**
     * Why this campaign weighs nothing, `null` when it does: what keeps it out of the library, or a reply it did not
     * count, which would read as a rival who played nothing.
     */
    public static function refusal(SimulationCampaign $campaign): ?string
    {
        return LibraryCampaign::refusal($campaign)
            ?? (SynthesisRivalPlays::isAsked($campaign->getConfiguration()) ? null : \sprintf(
                'La campagne %d (%s, graine %d) ne pèse aucun play : elle n\'a pas compté le contre (`%s`).',
                (int) $campaign->getId(),
                $campaign->getConfiguration()['deck'],
                $campaign->getSeed(),
                SynthesisRivalPlays::PART,
            ));
    }

    /** @param array<string, mixed> $playbook its `fingerprint` does not count */
    public static function fingerprint(array $playbook): string
    {
        return hash('sha256', json_encode(array_diff_key($playbook, ['fingerprint' => 0]), LibraryCampaign::COMPACT));
    }

    /**
     * The playbook as its file holds it: one matchup, one play, one start, one plan, one card of a hand a line, so
     * that a diff shows what moves.
     *
     * @param array<string, mixed> $playbook
     */
    public static function text(array $playbook): string
    {
        $keys = [];
        foreach ($playbook as $key => $value) {
            $rows = match (true) {
                'plans' === $key => DeckPlans::text($value),
                'hands' === $key => DeckHands::text($value),
                \in_array($key, ['matchups', 'plays', 'starts', 'discarded'], true) && [] !== $value
                    => "[\n".implode(",\n", array_map(self::line(...), $value))."\n  ]",
                default => json_encode($value, LibraryCampaign::COMPACT),
            };
            $keys[] = \sprintf('  "%s": %s', $key, $rows);
        }

        return "{\n".implode(",\n", $keys)."\n}\n";
    }

    /** @param array<string, mixed> $row */
    private static function line(array $row): string
    {
        return '    '.json_encode($row, LibraryCampaign::COMPACT);
    }

    /**
     * @param list<string>              $cited     the campaigns of the library, by `id`
     * @param iterable<IndexedCampaign> $campaigns
     */
    private function matchups(string $list, array $cited, iterable $campaigns): DeckMatchups
    {
        $played = $found = [];
        foreach ($campaigns as $indexed) {
            $refusal = self::refusal($indexed->campaign);
            if (null !== $refusal) {
                throw new \InvalidArgumentException($refusal.LibraryCampaign::WAY_OUT);
            }
            $campaign = PlayedCampaign::of($indexed->campaign);
            if (!\in_array($campaign->id, $cited, true)) {
                throw new \InvalidArgumentException(
                    \sprintf('La bibliothèque ne cite pas la campagne `%s`.', $campaign->id),
                );
            }
            $played[] = $campaign;
            $studied = $this->lists->deck($indexed->campaign->getConfiguration())['signature'];
            foreach (DeckMatchup::in($list, $indexed, $studied) as $matchup) {
                $found[] = [$campaign, $matchup];
            }
        }
        $missing = array_diff($cited, array_column($played, 'id'));
        if ([] !== $missing) {
            throw new \InvalidArgumentException(\sprintf(
                'La bibliothèque cite des campagnes qui ne sont pas données : `%s`.',
                implode('`, `', $missing),
            ));
        }
        $choice = new CampaignChoice($played);
        $matchups = new DeckMatchups();
        foreach ($found as [$campaign, $matchup]) {
            if ($choice->enters($list, $campaign)) {
                $matchups->add($matchup);
            }
        }
        if ([] === $matchups->signatures()) {
            throw new \InvalidArgumentException(\sprintf('Aucune campagne de la bibliothèque n\'a joué `%s`.', $list));
        }

        return $matchups;
    }

    /**
     * @param array<string, mixed> $library
     *
     * @return array<string, Node> by name, the plays of the library the list has every card of, but the discarded ones
     */
    private function plays(array $library, string $text): array
    {
        $cards = array_values(array_merge(...array_column($library['plays'], 'cards')));
        $missing = array_fill_keys($this->access->missing($cards, $text), true);
        $plays = [];
        foreach ($library['plays'] as $play) {
            if ('discovered' === $play['lifecycle']['state'] && [] === array_intersect_key(array_flip($play['cards']), $missing)) {
                $plays[ComboLinks::name($play)] = ['cards' => $play['cards'], 'links' => LibraryPlays::links($play['links'])];
            }
        }

        return $plays;
    }

    /**
     * @param list<Discarded>     $discarded
     * @param array<string, Node> $plays
     *
     * @return array<string, Discarded> by name, in the order of the library
     */
    private static function aside(array $discarded, array $plays, string $list): array
    {
        $reasons = [];
        foreach ($discarded as $play) {
            $reasons[ComboLinks::name($play)] = $play['reason'];
        }
        $strangers = array_diff_key($reasons, $plays);
        if ([] !== $strangers) {
            throw new \InvalidArgumentException(\sprintf(
                'Des plays écartés ne sont pas de ceux auxquels `%s` a accès : `%s`.',
                $list,
                implode('`, `', array_keys($strangers)),
            ));
        }
        $aside = [];
        foreach (array_intersect_key($plays, $reasons) as $name => $play) {
            $aside[$name] = $play + ['reason' => $reasons[$name]];
        }

        return $aside;
    }

    /**
     * @param array<string, Node> $plays
     *
     * @return array{list<array<string, mixed>>, array<string, Node>} the plays and their weights, then the line of each
     *     start that has one, by `matchup position start`
     */
    private static function weighed(array $plays, DeckMatchups $matchups): array
    {
        $rows = $best = $lines = [];
        foreach ($plays as $name => $play) {
            $alone = 1 === \count($play['cards']);
            $row = $play + ['matchups' => []];
            foreach ($matchups->signatures() as $signature) {
                $answers = ['signature' => $signature];
                foreach (CampaignCombos::POSITIONS as $position) {
                    $campaigns = $matchups->at($signature, $position);
                    $answer = $alone ? PlayWeight::alone($play['cards'][0], $campaigns) : PlayWeight::chain($name, $campaigns);
                    $answers[$position] = $answer;
                    // A play nobody played is no line.
                    if ($alone || 0 === ($answer['games'] ?? 0)) {
                        continue;
                    }
                    $rank = [-$answer['value']['total'], \count($play['cards']), ...SynthesisRows::name($play, ['cards', 'links'])];
                    for ($node = $play; [] !== $node['cards']; $node = ComboLinks::start($node)) {
                        $at = implode(' ', [$signature, $position, ComboLinks::name($node)]);
                        if (!isset($best[$at]) || SynthesisRows::compare($rank, $best[$at]) < 0) {
                            [$best[$at], $lines[$at]] = [$rank, $play];
                        }
                    }
                }
                $row['matchups'][] = $answers;
            }
            $rows[] = $row;
        }

        return [$rows, $lines];
    }

    /**
     * @param array<string, Node> $plays
     * @param array<string, Node> $lines
     * @param bool                $held  whether the DRIFTs the line always came after are written, as beside `plans`
     *
     * @return list<array<string, mixed>>
     */
    private static function starts(array $plays, array $lines, DeckMatchups $matchups, bool $held): array
    {
        return array_map(static function (array $start) use ($lines, $matchups, $held): array {
            $rows = [];
            foreach ($matchups->signatures() as $signature) {
                $answers = ['signature' => $signature];
                foreach (CampaignCombos::POSITIONS as $position) {
                    $line = $lines[implode(' ', [$signature, $position, ComboLinks::name($start)])] ?? null;
                    $answers[$position] = StartWeight::of($start, $line, $matchups->at($signature, $position), $held);
                }
                $rows[] = $answers;
            }

            return $start + ['matchups' => $rows];
        }, self::startsOf($plays));
    }

    /**
     * @param array<array-key, Node> $plays
     *
     * @return list<Node> every play without its last cards, once each, in the order of the library
     */
    public static function startsOf(array $plays): array
    {
        $starts = [];
        foreach ($plays as $play) {
            for ($start = ComboLinks::start($play); [] !== $start['cards']; $start = ComboLinks::start($start)) {
                $starts[ComboLinks::name($start)] = $start;
            }
        }
        uasort($starts, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name($one, ['cards', 'links']),
            SynthesisRows::name($other, ['cards', 'links']),
        ));

        /** @var list<Node> */
        return array_values($starts);
    }
}
