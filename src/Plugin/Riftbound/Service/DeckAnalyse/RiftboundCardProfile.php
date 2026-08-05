<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

/**
 * What one card is and does, as far as the usage bound is concerned: its printed
 * identity (card types and tags, from the database) and its AST-derived behaviour
 * (keywords, and the trash recursion it enables).
 *
 * `$astAvailable` is carried explicitly rather than inferred from empty collections: a
 * card with no generated AST and a card with an AST holding no recursion look identical
 * otherwise, and only the first one is a gap in the data.
 */
final readonly class RiftboundCardProfile
{
    /**
     * `$keywordIds` is the flat union — every keyword the card's own AST mentions, wherever
     * it sits — and is what the usage bound reads. The two collections after it are the same
     * information **split by where the keyword applies**, which the flat list cannot express
     * and which two KPI need:
     *
     * - `$printedKeywords` — the keywords the card itself carries, i.e. its top-level
     *   `keyword` abilities, mapped to their value. The value is the `X` of the parametrized
     *   keywords ("Assault 2"), left at `null` when the card omits it — rules 807.1.b.3 and
     *   814.1.b.3 make an omitted X mean 1, and it is the reader's job to say so rather than
     *   this DTO's to invent a number the artifact does not hold.
     * - `$abilityKeywordIds` — permissive keywords carried by an *ability* rather than by the
     *   card (rules 806.1.a, 813.1.a list Legend and Permanent abilities beside cards). The
     *   distinction is not cosmetic: `[Reaction]` on a card is something playable from hand
     *   on the opponent's turn, `[Reaction]` on an activated ability needs the permanent to
     *   already be on the board.
     *
     * Neither collection holds a keyword the card *grants* to something else — granting Tank
     * is not having it, and that distinction is why they are three collections and not one.
     * The grants are `$grantedKeywords`, read from the same `grantedKeywordId` the artifact
     * has always carried; until 2026-08-05 nothing read it, and a deck whose whole combat
     * plan was granted rather than printed measured as having none
     * (`document/deck-analyse/limits.md#mots-cles-octroyes`).
     *
     * @param list<string>                  $cardTypeIds     printed card types (`unit`, `spell`, `gear`...)
     * @param list<string>                  $tagIds          slugified printed tags
     * @param list<string>                  $keywordIds      keywords found in the card's own AST
     * @param list<RiftboundTrashRecursion> $trashRecursions trash-to-hand returns this card enables
     * @param list<RiftboundTrashRecursion> $trashPlays      plays straight from the trash this card enables
     * @param int                           $unconditionalDraw cards drawn on resolution, no trigger, no cost
     * @param bool                          $conditionalDraw   the card also draws behind a trigger or a cost
     * @param array<string, int|null>       $printedKeywords   keyword id => printed value, `null` when omitted
     * @param list<string>                  $abilityKeywordIds permissive keywords carried by an ability
     * @param list<array{keywordId: string, amount: int|null, toSelf: bool}> $grantedKeywords
     *                                                         keywords this card hands out, and
     *                                                         whether it hands them to itself
     * @param list<array{direction: string, scope: string, permanent: bool, scaled: bool}> $mightModifiers
     *                                                         the Might this card moves on a
     *                                                         body — never how much, see
     *                                                         `roadmap.md#etape-8`
     * @param list<array{effectId: string, amount: int|null, conditional: bool}> $removal
     *                                                         effects that remove or neutralise an
     *                                                         enemy unit on the board
     * @param list<array{might: int|null, entersReady: bool, conditional: bool, tags: list<string>}> $tokens
     *                                                         units this card puts on the board
     *                                                         without them ever being drawn
     * @param int                           $counters          `counter` effects the card holds —
     *                                                         an answer to a spell, not to a body
     * @param bool                          $scaledDraw        an unconditional draw whose size is
     *                                                         board state, so uncountable here
     * @param list<array{points: int, kind: string, scope: string, battlefieldBound: bool, paid: bool}> $pointGains
     *                                                         points this card scores for its
     *                                                         controller, or for every player
     * @param int                           $winConditions     `win_game` effects — an end of the
     *                                                         game, never summed with points
     * @param array{added: int, replaced: int} $battlefieldTokens Battlefields this card puts on
     *                                                         the board, or swaps one for — a
     *                                                         place to stand, never a body
     * @param list<array{amount: int, resource: string, domain: string|null, repeatable: bool, restricted: bool, conditional: bool}> $resourceSources
     *                                                         Energy or Power this card adds to
     *                                                         the Rune Pool (166.1), never
     *                                                         channelled from the Rune Deck
     * @param list<array{tags: list<string>, keywordIds: list<string>}> $friendlyFilters
     *                                                         every filter this card points at
     *                                                         **its own side** while narrowing
     *                                                         on a tag or a keyword — what makes
     *                                                         it care about a subset of the deck
     */
    public function __construct(
        public string $originId,
        public array $cardTypeIds,
        public array $tagIds,
        public array $keywordIds,
        public array $trashRecursions,
        public array $trashPlays,
        public int $unconditionalDraw,
        public bool $conditionalDraw,
        public bool $astAvailable,
        public array $printedKeywords = [],
        public array $abilityKeywordIds = [],
        public array $grantedKeywords = [],
        public array $mightModifiers = [],
        public array $removal = [],
        public array $tokens = [],
        public int $counters = 0,
        public bool $scaledDraw = false,
        public array $pointGains = [],
        public int $winConditions = 0,
        public array $battlefieldTokens = ['added' => 0, 'replaced' => 0],
        public array $resourceSources = [],
        public array $friendlyFilters = [],
    ) {
    }

    /**
     * The tags and keywords this card asks of its own side, flattened and deduplicated.
     *
     * A card naming any of these is a **beneficiary** of this one — the same filter →
     * classification pairing that types the recursion in `maxUses`, applied to synergy rather
     * than to trash access. It is a *pairing*, not a score: nothing here says how much the
     * synergy is worth, because nothing in the rules supplies that scale.
     *
     * @return array{tags: list<string>, keywordIds: list<string>}
     */
    public function friendlyDemand(): array
    {
        $tags = [];
        $keywordIds = [];
        foreach ($this->friendlyFilters as $filter) {
            $tags = [...$tags, ...$filter['tags']];
            $keywordIds = [...$keywordIds, ...$filter['keywordIds']];
        }

        return [
            'tags' => array_values(array_unique($tags)),
            'keywordIds' => array_values(array_unique($keywordIds)),
        ];
    }

    /**
     * `true` quand la carte fabrique elle-même un jeton portant l'un des tags qu'elle réclame.
     *
     * **Le cas que l'oubli de cette méthode a produit** : `Zed, Without a Sound` demande des
     * `Shadow Clone` et le corpus n'en contient aucun — parce que ce sont des **jetons**
     * (règle 180 : des objets de jeu créés par des sorts et des capacités, jamais des cartes
     * de deck), et que c'est Zed qui les crée en conquérant. Lu sans cette question, le deck
     * paraissait porter une synergie orpheline ; il porte en réalité une carte qui se fournit
     * toute seule, ce qui est le contraire d'un défaut de construction.
     *
     * @param list<string> $demandedTags
     */
    public function suppliesOwnTokens(array $demandedTags): bool
    {
        foreach ($this->tokens as $token) {
            if (array_intersect($demandedTags, $token['tags'] ?? []) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Points one resolution scores for **this** player. A symmetric source (`The Arena's
     * Greatest` gives everyone a point) is left out: both players advance, so it moves the
     * clock without moving the race, and folding it in would read as an advantage.
     */
    public function scoredPoints(bool $offBattlefieldOnly = false): int
    {
        $points = 0;
        foreach ($this->pointGains as $gain) {
            if ($gain['scope'] !== 'self') {
                continue;
            }

            if ($offBattlefieldOnly && $gain['battlefieldBound']) {
                continue;
            }

            $points += $gain['points'];
        }

        return $points;
    }

    /**
     * The value of a printed parametrized keyword, `0` when the card does not carry it.
     *
     * An omitted `X` counts as 1 (rules 807.1.b.3 for Assault, 809.1.b.3 for Deflect,
     * 814.1.b.3 for Shield): the artifact stores the omission as `null`, and this is the one
     * place that turns it into the number the rules say it is.
     */
    public function keywordValue(string $keywordId): int
    {
        if (!array_key_exists($keywordId, $this->printedKeywords)) {
            return 0;
        }

        return $this->printedKeywords[$keywordId] ?? 1;
    }

    /**
     * The keywords this card hands out, deduplicated, optionally only those it hands to
     * something **other than itself**.
     *
     * The default includes self-grants because "which keywords does this card put into play"
     * is the whole question for a coverage count; `$toOthersOnly` answers the narrower one a
     * support reading needs, where a unit buffing itself is not a service to the deck.
     *
     * @return list<string>
     */
    public function grantedKeywordIds(bool $toOthersOnly = false): array
    {
        $ids = [];
        foreach ($this->grantedKeywords as $grant) {
            if ($toOthersOnly && $grant['toSelf']) {
                continue;
            }

            $ids[] = $grant['keywordId'];
        }

        return array_values(array_unique($ids));
    }

    /**
     * The largest amount this card grants of one keyword, `0` when it never grants it.
     *
     * An omitted X counts as 1, the same rules and the same reasoning as
     * `keywordValue()` — and the same single place to say it. The **largest** rather than the
     * sum: a card with two branches grants one of them per resolution, so summing would
     * describe a resolution that never happens.
     */
    public function grantedValue(string $keywordId): int
    {
        $value = 0;
        foreach ($this->grantedKeywords as $grant) {
            if ($grant['keywordId'] === $keywordId) {
                $value = max($value, $grant['amount'] ?? 1);
            }
        }

        return $value;
    }

    /**
     * Flow lets a spell be played once more, straight from the trash, and banishes it
     * afterwards (rule 829.1.b) — one extra execution per copy.
     */
    public function hasFlow(): bool
    {
        return in_array('flow', $this->keywordIds, true);
    }

    /**
     * The card brings *itself* back from the trash, and nothing banishes it afterwards —
     * `Immortal Phoenix`, `Undying Legion`, `Super Mega Death Rocket!`.
     *
     * This is the shape Flow deliberately is *not*: rule 829.1.b banishes the copy played
     * for its Flow cost, which is what makes Flow one extra execution rather than a cycle.
     * Without that terminator, the trash → play → trash loop repeats as often as the
     * trigger fires and the resources allow — neither of which a static count can bound.
     */
    public function replaysItselfFromTrash(): bool
    {
        foreach ([...$this->trashRecursions, ...$this->trashPlays] as $effect) {
            if ($effect->self) {
                return true;
            }
        }

        return false;
    }

    /**
     * A standing "you may play cards from your trash" permission (`Endless Riches`): no
     * filter, no count, so it lifts the ceiling off every card of the deck at once.
     */
    public function grantsBlanketTrashAccess(): bool
    {
        foreach ($this->trashPlays as $effect) {
            if ($effect->blanket) {
                return true;
            }
        }

        return false;
    }
}
