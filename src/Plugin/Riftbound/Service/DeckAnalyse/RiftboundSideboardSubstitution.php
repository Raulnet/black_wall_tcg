<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Exception\InvalidSideboardSubstitutionException;

/**
 * Applies a declared sideboard substitution to a deck composition, producing the deck as
 * it stands for games 2 and 3 of a match.
 *
 * **Why this exists at all.** A stored `DeckAnalyse` has always described the *game 1*
 * configuration and nothing else: `RiftboundDeckCompositionBuilder` reads `maindeck`,
 * `runes`, `legend` and `champion`, so a sideboard card was never drawn, never channelled
 * and never counted. Rule 486 makes 1v1 (Match) a Best of 3, first to two Game Wins, and
 * the sideboard is how the deck is adapted between those games — so the *majority* of a
 * match was being analysed as if it were game 1. This turns "games 2-3 are a different
 * deck" from a documented limitation into an analysable one.
 *
 * **Why a parameter rather than a derivation.** The Core Rules do not name the sideboard
 * (`RiftboundDeckListParser::UNGROUNDED_SECTIONS`) and nothing in them says which cards
 * come in against which opponent — that is a read on a matchup, which is exactly the kind
 * of judgement `docs/PROJECT_GUIDELINES.md` keeps out of a deterministic offline layer.
 * The caller states the swap; this class checks it is a swap the deck could make, and the
 * KPI answer about the deck that results. Same contract as `extraDrawsByTurn` and
 * `burnByTurn`.
 *
 * **Why it acts on the composition, before any KPI.** Sideboarding changes the deck, not
 * one measurement of it. Applied here, all 16 KPI see the post-sideboard deck, `parameters`
 * echoes the substitution that produced them, and no KPI needs to know the concept exists.
 *
 * **Scope: the main deck only.** No sideboard in the corpus holds a rune, and the rune
 * half of a hypothetical build is already reachable through the `runeSplit` parameter, so
 * a second mechanism for it would be a second way to say the same thing.
 */
final class RiftboundSideboardSubstitution
{
    /**
     * Cards leave before cards enter, so `out` is checked against the deck as listed and a
     * card can be swapped for more copies of itself without the counts interfering.
     *
     * The swapped-out copies are put back into the sideboard rather than discarded: that
     * is where they physically go between games, and it keeps a second substitution
     * applied on the result honest.
     *
     * @param array{in?: array<string, int>, out?: array<string, int>} $substitution
     *
     * @throws InvalidSideboardSubstitutionException
     */
    public function apply(
        RiftboundDeckComposition $composition,
        array $substitution,
    ): RiftboundDeckComposition {
        $out = $this->normalise($substitution['out'] ?? [], 'out');
        $in = $this->normalise($substitution['in'] ?? [], 'in');

        if ($out === [] && $in === []) {
            return $composition;
        }

        $main = $composition->mainCards;
        $sideboard = $composition->sideboardCards;

        foreach ($out as $originId => $copies) {
            $this->move($main, $sideboard, $originId, $copies, 'main deck');
        }

        foreach ($in as $originId => $copies) {
            $this->move($sideboard, $main, $originId, $copies, 'sideboard');
        }

        return new RiftboundDeckComposition(
            mainCards: $main,
            mainDeckSize: $composition->mainDeckSize - array_sum($out) + array_sum($in),
            runeSplit: $composition->runeSplit,
            runeDeckSize: $composition->runeDeckSize,
            championLegend: $composition->championLegend,
            // The Chosen Champion sits in its own zone (108.3.d), outside both piles: a
            // main-deck swap never changes who it is.
            chosenChampion: $composition->chosenChampion,
            sideboardCards: $sideboard,
            battlefields: $composition->battlefields,
            runeCards: $composition->runeCards,
        );
    }

    /**
     * Moves `$copies` of a card from one pile to the other, failing rather than clamping
     * when the source cannot supply them.
     *
     * @param array<string, array{card: CardRiftbound, quantity: int}> $from
     * @param array<string, array{card: CardRiftbound, quantity: int}> $to
     */
    private function move(array &$from, array &$to, string $originId, int $copies, string $source): void
    {
        $available = $from[$originId]['quantity'] ?? 0;
        if ($available < $copies) {
            throw new InvalidSideboardSubstitutionException(sprintf(
                'Cannot move %d cop%s of "%s": the %s holds %d.',
                $copies,
                $copies === 1 ? 'y' : 'ies',
                $originId,
                $source,
                $available,
            ));
        }

        $card = $from[$originId]['card'];

        $from[$originId]['quantity'] -= $copies;
        if ($from[$originId]['quantity'] === 0) {
            // Dropped rather than left at 0: a 0-copy line would show up in every payload
            // keyed by the main deck cards, as a card the deck does not hold.
            unset($from[$originId]);
        }

        $to[$originId] = [
            'card' => $to[$originId]['card'] ?? $card,
            'quantity' => ($to[$originId]['quantity'] ?? 0) + $copies,
        ];
    }

    /**
     * @param array<string, int> $copiesByOriginId
     *
     * @return array<string, int> the non-zero entries, keys cast to string
     *
     * @throws InvalidSideboardSubstitutionException
     */
    private function normalise(array $copiesByOriginId, string $side): array
    {
        $normalised = [];
        foreach ($copiesByOriginId as $originId => $copies) {
            $copies = (int) $copies;
            if ($copies < 0) {
                throw new InvalidSideboardSubstitutionException(sprintf(
                    'Cannot take %d copies of "%s" %s: a substitution moves cards, it does not invent them.',
                    $copies,
                    $originId,
                    $side,
                ));
            }

            if ($copies > 0) {
                $normalised[(string) $originId] = $copies;
            }
        }

        return $normalised;
    }
}
