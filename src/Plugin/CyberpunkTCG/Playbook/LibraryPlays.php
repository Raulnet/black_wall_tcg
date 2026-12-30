<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\CampaignCombos;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboCut;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboDefinition;
use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCombos;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisCounters;
use App\Plugin\CyberpunkTCG\Simulation\SynthesisRows;

/**
 * The plays of the library, gathered from one synthesis after the other (cyberpunk E17/3.1,
 * `document/playbook/README.md#derivee`): what each one is, never what it is worth.
 *
 * <a id="entrer"></a>
 * **A play enters when a campaign KEPT it**: a chain among its greatest values, or the start of one, or a counter of one
 * card. A chain written only because the campaign was named it ({@see \App\Plugin\CyberpunkTCG\Simulation\NamedPlays}) is
 * weighed by that campaign, and does not enter by it.
 *
 * Campaigns are given in the order they were stored: the first to have kept a play is the one it entered by.
 *
 * @phpstan-import-type Suite from ComboCut
 *
 * @phpstan-type Link array{from: int, to: int, form: string}
 * @phpstan-type Play array<string, mixed>
 */
final class LibraryPlays
{
    /** @var array<array-key, true> the campaigns given, by `id`, in their order */
    private array $campaigns = [];

    /** @var array<string, array{cards: list<string>, links: list<Link>}> what each play is, by its name */
    private array $plays = [];

    /** @var array<string, array<string, true>> by the name of a play, the campaigns that kept it */
    private array $kept = [];

    /** @var array<string, array<string, true>> by the name of a chain, the campaigns that wrote its row */
    private array $written = [];

    /** @var array<string, array<string, array<string, list<Link>>>> by start, by card, by text: the links it followed with */
    private array $branches = [];

    /** @var array<string, array<string, array{form: string, reduced: list<array{target: string}>}>> by play, what it took */
    private array $counters = [];

    /** @var array<string, true> the chains played in a campaign that counted the counters */
    private array $counted = [];

    /**
     * @param string               $campaign  its `id` in the library
     * @param array<string, mixed> $synthesis of chains
     */
    public function add(string $campaign, array $synthesis): void
    {
        $this->campaigns[$campaign] = true;
        foreach ($synthesis['opponents'] as $opponent) {
            foreach (CampaignCombos::POSITIONS as $position) {
                // A named play is written at a position no game was played at.
                if (0 === $opponent[$position]['games']) {
                    continue;
                }
                $combos = $opponent[$position]['combos'];
                foreach (SynthesisCombos::SEATS as $seat) {
                    $lines = $combos[$seat][SynthesisCounters::PART]['lines'] ?? null;
                    $chains = $combos[$seat][ComboDefinition::Chain->key()];
                    $this->chains($campaign, $chains, $combos['limit'], null !== $lines);
                    $this->alone($campaign, $lines ?? []);
                }
            }
        }
    }

    /** @return list<Play> in the order of their cards, then of their links */
    public function all(): array
    {
        $entered = array_intersect_key($this->plays, $this->kept);
        uasort($entered, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name($one, ['cards', 'links']),
            SynthesisRows::name($other, ['cards', 'links']),
        ));

        return array_map($this->play(...), array_keys($entered), array_values($entered));
    }

    /**
     * @param array{suites: list<array<string, mixed>>, starts?: list<array<string, mixed>>, ...} $chains
     * @param bool $counted whether the campaign counted the counters
     */
    private function chains(string $campaign, array $chains, int $limit, bool $counted): void
    {
        foreach ($chains['suites'] as $row) {
            $name = ComboLinks::name($row);
            $this->plays[$name] ??= ['cards' => $row['cards'], 'links' => $row['links']];
            $this->written[$name][$campaign] = true;
            if (0 === $row['games']) {
                continue;
            }
            $this->follows(ComboLinks::start($row), $row['cards'][\count($row['cards']) - 1], ComboLinks::ofLast($row));
            if ($counted) {
                $this->counted[$name] = true;
            }
            foreach ($row[SynthesisCounters::PART] ?? [] as $mark) {
                $this->took($name, $mark);
            }
        }
        /** @var list<Suite> $unnamed */
        $unnamed = array_map(static fn (array $row): array => array_diff_key($row, ['named' => 0]), $chains['suites']);
        foreach (ComboCut::of($unnamed, $limit) as $row) {
            $this->kept[ComboLinks::name($row)][$campaign] = true;
        }
        foreach ($chains['starts'] ?? [] as $start) {
            foreach ($start['followed'] as $branch) {
                $this->follows($start, $branch['card'], $branch['links']);
            }
        }
    }

    /**
     * The counters of one card: the play is the card, whatever it did.
     *
     * @param list<array<string, mixed>> $lines
     */
    private function alone(string $campaign, array $lines): void
    {
        foreach ($lines as $line) {
            $play = ['cards' => [$line['card']], 'links' => []];
            $name = ComboLinks::name($play);
            $this->plays[$name] = $play;
            $this->kept[$name][$campaign] = $this->written[$name][$campaign] = true;
            $this->took($name, $line);
        }
    }

    /**
     * @param array<string, mixed> $start its cards and its links
     * @param list<Link>           $links those of the card that follows
     */
    private function follows(array $start, string $card, array $links): void
    {
        $this->branches[ComboLinks::name($start)][$card][ComboLinks::of($links)] = $links;
    }

    /** @param array<string, mixed> $row a mark or a line: its form, and what it reduced */
    private function took(string $name, array $row): void
    {
        $targets = array_column($row['reduced'], 'target');
        $this->counters[$name][implode(' ', [$row['form'], ...$targets])] = [
            'form' => $row['form'],
            'reduced' => array_map(static fn (string $target): array => ['target' => $target], $targets),
        ];
    }

    /**
     * @param array{cards: list<string>, links: list<Link>} $of
     *
     * @return Play its keys in the order of `document/playbook/README.md#porte`
     */
    private function play(string $name, array $of): array
    {
        $alone = 1 === \count($of['cards']);
        $start = ComboLinks::start($of);
        $branches = $alone ? [] : $this->branches[ComboLinks::name($start)];
        $card = $of['cards'][\count($of['cards']) - 1];
        $drifts = array_map(strval(...), array_keys(array_diff_key($branches, [$card => 0])));
        sort($drifts, \SORT_STRING);
        $others = self::otherLinks($branches[$card] ?? [], ComboLinks::ofLast($of));
        $counters = self::sorted($this->counters[$name] ?? []);
        $categories = [...$alone ? [] : ['chain'], ...[] === $counters ? [] : ['counter']];

        return [
            'cards' => $of['cards'],
            'links' => self::links($of['links']),
            'start' => $start['cards'],
            'drifts' => $drifts,
            ...[] === $others ? [] : ['otherLinks' => $others],
            // Unmarked where nothing counted the counters: it does not say it is not one.
            ...['chain'] === $categories && !isset($this->counted[$name]) ? [] : ['categories' => $categories],
            ...[] === $counters ? [] : ['counters' => $counters],
            'lifecycle' => ['state' => 'discovered'],
            'provenance' => [
                'enteredBy' => $this->ordered($this->kept[$name])[0],
                'weighedBy' => $this->ordered($this->written[$name]),
            ],
            'conditions' => null,
            'abandonWhen' => null,
            'afterBreak' => null,
        ];
    }

    /**
     * A campaign may be given again, among the others, by one of the same games that counted more.
     *
     * @param array<string, true> $campaigns
     *
     * @return non-empty-list<string>
     */
    private function ordered(array $campaigns): array
    {
        $ordered = array_map(strval(...), array_keys(array_intersect_key($this->campaigns, $campaigns)));

        return $ordered ?: throw new \LogicException('A play comes from a campaign that was given.');
    }

    /**
     * @param array<string, list<Link>> $followed every way the last card of a play followed its start, the play's included
     * @param list<Link>                $links    those of the play that touch this card
     *
     * @return list<list<Link>> the other ways
     */
    private static function otherLinks(array $followed, array $links): array
    {
        $others = array_values(array_diff_key($followed, [ComboLinks::of($links) => 0]));
        usort($others, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name(['links' => $one], ['links']),
            SynthesisRows::name(['links' => $other], ['links']),
        ));

        return array_map(self::links(...), $others);
    }

    /**
     * A base may give the keys of a link in another order.
     *
     * @param list<Link> $links
     *
     * @return list<Link>
     */
    private static function links(array $links): array
    {
        return array_map(
            static fn (array $link): array => ['from' => $link['from'], 'to' => $link['to'], 'form' => $link['form']],
            $links,
        );
    }

    /**
     * @param array<string, array{form: string, reduced: list<array{target: string}>}> $counters
     *
     * @return list<array{form: string, targets: list<string>}> in the order of a synthesis
     */
    private static function sorted(array $counters): array
    {
        usort($counters, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name($one, ['form', 'reduced']),
            SynthesisRows::name($other, ['form', 'reduced']),
        ));

        return array_map(static fn (array $counter): array => [
            'form' => $counter['form'],
            'targets' => array_column($counter['reduced'], 'target'),
        ], $counters);
    }
}
