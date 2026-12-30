<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Combos\ComboLinks;

/**
 * The plays Raulnet set aside, for every deck or for some lists (cyberpunk E17/3.3, `document/playbook/README.md#ecarter`),
 * as {@see DiscardedPlaysFile} read them. A play is named as in the library, by its cards and all its links, and only it
 * is set aside: its continuations and its neighbours stay.
 *
 * @phpstan-import-type Play from LibraryPlays
 * @phpstan-import-type Link from LibraryPlays
 * @phpstan-import-type Discarded from DeckPlaybook
 *
 * @phpstan-type Entry array{cards: list<string>, links: list<Link>, lists: 'all'|list<string>, reason: string}
 */
final readonly class DiscardedPlays
{
    /** What `lists` says of a play set aside for every deck. */
    public const string EVERY_DECK = 'all';

    /** @param list<Entry> $entries in the order of the file */
    private function __construct(private array $entries)
    {
    }

    public static function none(): self
    {
        return new self([]);
    }

    /** @param list<Entry> $entries valid against their schema, their links in any order */
    public static function of(array $entries): self
    {
        return new self(array_map(
            static fn (array $entry): array => ['links' => ComboLinks::sorted(LibraryPlays::links($entry['links']))] + $entry,
            $entries,
        ));
    }

    /** @return list<Discarded> those set aside for this list and not for every deck */
    public function forList(string $list): array
    {
        $discarded = [];
        foreach ($this->entries as $entry) {
            if (self::EVERY_DECK !== $entry['lists'] && \in_array($list, $entry['lists'], true)) {
                $discarded[] = ['cards' => $entry['cards'], 'links' => $entry['links'], 'reason' => $entry['reason']];
            }
        }

        return $discarded;
    }

    /**
     * The plays of a library, those set aside for every deck in that state, with their reason.
     *
     * @param list<Play> $plays every one discovered
     *
     * @return list<Play>
     *
     * @throws \InvalidArgumentException some of the plays set aside, for every deck or not, are none of these: all of them named
     */
    public function applied(array $plays): array
    {
        $unknown = $this->unknown($plays);
        if ([] !== $unknown) {
            throw new \InvalidArgumentException(
                "Des plays écartés ne sont pas dans la bibliothèque :\n- ".implode("\n- ", $unknown),
            );
        }
        $reasons = $this->everywhere();
        foreach ($plays as $rank => $play) {
            $reason = $reasons[ComboLinks::name($play)] ?? null;
            if (null !== $reason) {
                $plays[$rank]['lifecycle'] = ['state' => 'discarded', 'reason' => $reason];
            }
        }

        return $plays;
    }

    /**
     * Whether a library was derived with these: the same plays set aside for every deck, for the same reasons.
     *
     * @param array<string, mixed> $library
     */
    public function areIn(array $library): bool
    {
        $reasons = [];
        foreach ($library['plays'] as $play) {
            if ('discarded' === $play['lifecycle']['state']) {
                $reasons[ComboLinks::name($play)] = $play['lifecycle']['reason'];
            }
        }

        // `==`, the file has its own order.
        return $reasons == $this->everywhere();
    }

    /** @return array<string, string> the reasons, by the name of a play set aside for every deck */
    private function everywhere(): array
    {
        $reasons = [];
        foreach ($this->entries as $entry) {
            if (self::EVERY_DECK === $entry['lists']) {
                $reasons[ComboLinks::name($entry)] = $entry['reason'];
            }
        }

        return $reasons;
    }

    /**
     * @param list<Play> $plays
     *
     * @return list<string> a line for each that is none of them, with the links these cards have there
     */
    private function unknown(array $plays): array
    {
        $names = $linked = [];
        foreach ($plays as $play) {
            $names[ComboLinks::name($play)] = true;
            $linked[implode(' → ', $play['cards'])][] = '`'.ComboLinks::of($play['links']).'`';
        }
        $unknown = [];
        foreach ($this->entries as $rank => $entry) {
            if (isset($names[ComboLinks::name($entry)])) {
                continue;
            }
            $cards = implode(' → ', $entry['cards']);
            $unknown[] = \sprintf(
                '`$.discarded[%d]`, « %s », lié `%s` : %s',
                $rank,
                $cards,
                ComboLinks::of($entry['links']),
                isset($linked[$cards])
                    ? 'ces cartes y sont liées autrement, '.implode(' ou ', $linked[$cards])
                    : 'aucun play n\'y a ces cartes, dans cet ordre',
            );
        }

        return $unknown;
    }
}
