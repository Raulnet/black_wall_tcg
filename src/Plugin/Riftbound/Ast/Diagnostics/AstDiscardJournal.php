<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast\Diagnostics;

/**
 * Records the clauses the grammar consumes **on purpose and without representing them**.
 *
 * These are the losses no other channel can see. A node that fails to build raises a
 * `DiagnosticNode`; a node that builds while leaving words behind keeps them in
 * `_unparsedContext`. But a parser that recognises a phrase, advances past it and stores
 * nothing produces an artifact that is structurally perfect and quietly narrower — or wider —
 * than the card. Nothing in the file says it happened, so nothing could report it.
 *
 * The canonical example is the bare `here` in `TargetPhraseParser`: a location qualifier
 * skipped as "a deliberate, long-standing simplification affecting many cards with no real
 * cost". That judgement may well be right. What was missing is the *evidence* — how many
 * cards, which ones — because "no real cost" was an assertion nobody could check.
 *
 * **A discard is not a bug.** Most entries here are deliberate simplifications, and the point
 * of the journal is not to shame them but to price them: a site that turns out to cover three
 * cards can stay forever, one that covers ninety is a modelling decision waiting to be taken.
 * That is why entries are grouped by *site* and carry a sample, rather than being a flat list
 * of incidents.
 *
 * Not injected as a service: the pipeline is hand-wired by `AstAssemblerFactory` precisely so
 * it runs with no container (see `GenerateCardAstCommand`), and every parser takes it as an
 * optional constructor argument defaulting to null. A parser built without one — every unit
 * test — simply records nothing.
 */
final class AstDiscardJournal
{
    private ?string $cardId = null;

    /**
     * @var array<string, array{
     *     site: string,
     *     reason: string,
     *     occurrences: int,
     *     cards: list<string>,
     *     samples: list<string>
     * }>
     */
    private array $sites = [];

    /**
     * Tags everything recorded from here on. Called by the generator before each card, which
     * is what lets a parser record a discard without knowing which card it is parsing —
     * generation is a single sequential loop, so the ambient card is unambiguous.
     */
    public function startCard(string $cardId): void
    {
        $this->cardId = $cardId;
    }

    /**
     * @param string $site   stable identifier of the discarding branch, `Class::what`. Stable
     *                       because it is the key a reader tracks between runs — renaming one
     *                       reads as a site disappearing and another appearing
     * @param string $reason why the branch consumes without representing, in one line
     * @param string $phrase the words actually dropped, for the sample
     */
    public function record(string $site, string $reason, string $phrase): void
    {
        $entry = $this->sites[$site] ?? [
            'site' => $site,
            'reason' => $reason,
            'occurrences' => 0,
            'cards' => [],
            'samples' => [],
        ];

        ++$entry['occurrences'];

        if ($this->cardId !== null && !in_array($this->cardId, $entry['cards'], true)) {
            $entry['cards'][] = $this->cardId;
        }

        // A handful of distinct phrasings is what tells a reader whether a site drops one
        // idiom or twenty; the full list would be noise at 90 cards.
        $phrase = trim($phrase);
        if ($phrase !== '' && count($entry['samples']) < 5 && !in_array($phrase, $entry['samples'], true)) {
            $entry['samples'][] = $phrase;
        }

        $this->sites[$site] = $entry;
    }

    /**
     * Sorted by how much each site costs, so the report leads with the one worth acting on.
     *
     * @return list<array{
     *     site: string,
     *     reason: string,
     *     occurrences: int,
     *     cardCount: int,
     *     cards: list<string>,
     *     samples: list<string>
     * }>
     */
    public function toArray(): array
    {
        $sites = $this->sites;
        uasort($sites, static fn (array $a, array $b): int => count($b['cards']) <=> count($a['cards']));

        $rows = [];
        foreach ($sites as $entry) {
            sort($entry['cards']);
            $rows[] = [
                'site' => $entry['site'],
                'reason' => $entry['reason'],
                'occurrences' => $entry['occurrences'],
                'cardCount' => count($entry['cards']),
                'cards' => $entry['cards'],
                'samples' => $entry['samples'],
            ];
        }

        return $rows;
    }
}
