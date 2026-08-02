<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\DeckAnalyse;

use App\Core\Game\Entity\Classification;
use App\Plugin\Riftbound\Entity\CardRiftbound;

/**
 * Builds a `RiftboundCardProfile` from a card row plus its generated AST, and answers the
 * one question the usage bound needs: **can this recursion effect bring that card back?**
 *
 * Everything behavioural is read from the AST, never from the rules text. A trash-to-hand
 * return is the node shape `effectId: return` + `fromZone.zoneId: trash` +
 * `toZone.zoneId: hand`; the walk is recursive because such a node can sit anywhere —
 * bare, inside a `sequence`, or wrapped in an optional ("you may") effect.
 *
 * Known limitation: a card whose AST still holds unresolved nodes may hide a recursion
 * effect the walk cannot see. The bound is then under-counted for that card, never
 * over-counted — see `src/Plugin/Riftbound/document/deck-analyse/usage-bound.md`.
 */
final class RiftboundRecursionProfiler
{
    private const TRASH = 'trash';
    private const HAND = 'hand';

    /** See `collectRemoval()` for why `banish` and `counter` are not in this list. */
    private const REMOVAL_EFFECTS = ['kill', 'deal_damage', 'stun'];

    public function __construct(
        private readonly RiftboundCardAstReader $reader,
    ) {
    }

    public function profile(CardRiftbound $card): RiftboundCardProfile
    {
        $originId = $card->getOriginId() ?? '';
        $ast = $originId === '' ? null : $this->reader->read($originId);
        $abilities = $ast['abilities'] ?? null;

        return new RiftboundCardProfile(
            originId: $originId,
            cardTypeIds: $this->classificationIds($card, Classification::CATEGORY_CARD_TYPE),
            tagIds: $this->classificationIds($card, Classification::CATEGORY_TAG),
            keywordIds: is_array($abilities) ? $this->collectKeywordIds($abilities) : [],
            trashRecursions: is_array($abilities) ? $this->collectRecursions($abilities) : [],
            trashPlays: is_array($abilities) ? $this->collectTrashPlays($abilities) : [],
            unconditionalDraw: is_array($abilities) ? $this->collectUnconditionalDraw($abilities) : 0,
            conditionalDraw: is_array($abilities) && $this->hasConditionalDraw($abilities),
            astAvailable: $ast !== null,
            printedKeywords: is_array($abilities) ? $this->collectPrintedKeywords($abilities) : [],
            abilityKeywordIds: is_array($abilities) ? $this->collectAbilityKeywords($abilities) : [],
            removal: is_array($abilities) ? $this->collectRemoval($abilities) : [],
            tokens: is_array($abilities) ? $this->collectTokens($abilities) : [],
            counters: is_array($abilities) ? $this->countCounters($abilities) : 0,
        );
    }

    /**
     * `counter` effects — kept apart from `collectRemoval()` rather than added to it: they
     * answer a **spell on the chain**, not a body on a battlefield, and mixing the two would
     * make a removal count that no board reading could use. Every corpus card carrying one is
     * already an open card of `interactionSpeed()`, which is where it belongs.
     *
     * @param array<array-key, mixed> $abilities
     */
    private function countCounters(array $abilities): int
    {
        $counters = static fn (array $n): bool => ($n['effectId'] ?? null) === 'counter';

        return count($this->findNodes($abilities, $counters));
    }

    /**
     * Effects that take an enemy unit off the board, or stop it doing its job.
     *
     * **The set is three effect ids, and each exclusion was measured rather than assumed.**
     *
     * - `kill`, `deal_damage` and `stun` are in: each acts on a unit standing at a
     *   battlefield, which is where the game is decided.
     * - `banish` is **out**, although it looks like the strongest removal of the four. Of the
     *   13 corpus cards whose banish targets something not explicitly friendly, only *one*
     *   removes an enemy body (`Wind and Ghosts`); the rest banish themselves (`Time Warp`),
     *   dig through their own deck (`Wild Claw`) or clear their own trash (`Cursed
     *   Sarcophagus`). Counting it would have been a false positive on twelve cards out of
     *   thirteen — the kind of structurally-valid, semantically-wrong result
     *   `src/Plugin/Riftbound/CLAUDE.md` warns about.
     * - `counter` is out too, for the opposite reason: it is a real answer, but to a *spell*
     *   rather than to a body, and every card carrying it is already an open card of
     *   `interactionSpeed()`. It is reported there, not here.
     *
     * A target explicitly filtered on `controller: friendly` is dropped: `Bottled
     * Constellation` kills three friendly units as a **cost**, and paying a cost is not
     * answering an opponent.
     *
     * `conditional` mirrors `drawPotential()`'s split, for the same reason: an effect inside
     * a `spell_effect` with no condition resolves as soon as the card is played, anything
     * behind a trigger or an activation cost may never resolve at all.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{effectId: string, amount: int|null, conditional: bool}>
     */
    private function collectRemoval(array $abilities): array
    {
        $removal = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $conditional = ($ability['kind'] ?? null) !== 'spell_effect' || !empty($ability['condition']);
            foreach ($this->findNodes($ability, $this->isEnemyRemoval(...)) as $node) {
                $amount = $node['amount']['amount'] ?? null;
                $removal[] = [
                    'effectId' => (string) $node['effectId'],
                    'amount' => is_int($amount) ? $amount : null,
                    'conditional' => $conditional,
                ];
            }
        }

        return $removal;
    }

    /**
     * @param array<array-key, mixed> $node
     */
    private function isEnemyRemoval(array $node): bool
    {
        if (!in_array($node['effectId'] ?? null, self::REMOVAL_EFFECTS, true)) {
            return false;
        }

        $target = $node['target'] ?? null;
        if (!is_array($target)) {
            // No structured target — `Thwonk!` stuns "an attacking unit" and the phrase sits
            // in `_unparsedContext`. The effect is still removal; only its scope is unknown.
            return true;
        }

        return (($target['filter'] ?? [])['controller'] ?? null) !== 'friendly';
    }

    /**
     * Units this card puts on the board without them ever having been drawn.
     *
     * A token is a body the whole draw family is blind to by construction: it is in no pile,
     * so no hypergeometric law reaches it, and `boardPressure()` sums the Might of main deck
     * *cards*. A deck whose engine makes three 1-Might tokens a turn reads as having none of
     * them.
     *
     * `might` stays `null` when the artifact carries none — 39 of the 94 corpus tokens are
     * gear or have no printed body — rather than being defaulted to 0, which would let a
     * gear token dilute an average Might it has no business being in.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{might: int|null, entersReady: bool, conditional: bool}>
     */
    private function collectTokens(array $abilities): array
    {
        $tokens = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $conditional = ($ability['kind'] ?? null) !== 'spell_effect' || !empty($ability['condition']);
            $this->walkTokens($ability, $conditional, 1, $tokens);
        }

        return $tokens;
    }

    /**
     * Walks for token creations while carrying the **repeat multiplier**.
     *
     * "Play TWO 1 [Might] Tentacle unit tokens" is one `create_token` node wrapped in a
     * `repeat` with `times: 2` — so a plain node scan counts one body where the card makes
     * two. 16 corpus cards are shaped that way (`times` of 2 or 3), and `tokenPressure`
     * (KPI 24) under-counted every one of them.
     *
     * Only a **constant** `times` multiplies. A dynamic one ("for each Equipment you
     * control") is a board-state count that no static reading can bound, so it contributes
     * its single node and nothing more — the same floor-not-ceiling stance
     * `collectUnconditionalDraw()` takes.
     *
     * @param mixed                                                                   $node
     * @param list<array{might: int|null, entersReady: bool, conditional: bool}>       $tokens
     */
    private function walkTokens($node, bool $conditional, int $multiplier, array &$tokens): void
    {
        if (!is_array($node)) {
            return;
        }

        if (array_is_list($node)) {
            foreach ($node as $child) {
                $this->walkTokens($child, $conditional, $multiplier, $tokens);
            }

            return;
        }

        if (($node['kind'] ?? null) === 'repeat') {
            $times = $node['times'] ?? null;
            $amount = is_array($times) && ($times['kind'] ?? null) === 'constant' ? ($times['amount'] ?? null) : null;
            if (is_int($amount) && $amount > 0) {
                $multiplier *= $amount;
            }
        }

        if (($node['kind'] ?? null) === 'create_token') {
            $token = $node['token'] ?? [];
            $might = is_array($token) ? ($token['might'] ?? null) : null;
            $entry = [
                'might' => is_int($might) ? $might : null,
                'entersReady' => (bool) (is_array($token) ? ($token['entersReady'] ?? false) : false),
                'conditional' => $conditional,
            ];

            for ($i = 0; $i < $multiplier; ++$i) {
                $tokens[] = $entry;
            }
        }

        foreach ($node as $child) {
            $this->walkTokens($child, $conditional, $multiplier, $tokens);
        }
    }

    /**
     * The keywords the card **itself** carries, mapped to their printed value.
     *
     * Only the top-level abilities are read, and only those of kind `keyword`. That is the
     * whole discriminator, and it is a narrow one on purpose: `keywordId` also appears on
     * `additional_cost` and `alternate_play_cost` nodes (Accelerate, Repeat, Flow), which are
     * costs the card may be played *for*, not abilities it has on the board. Anything nested
     * deeper is inside an effect, where a keyword is being granted, required or checked
     * rather than owned.
     *
     * The value is stored raw — `null` when the card prints the keyword without an X. Turning
     * that into the 1 of rules 807.1.b.3 / 809.1.b.3 / 814.1.b.3 is
     * `RiftboundCardProfile::keywordValue()`'s job, in one place rather than at every reader.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return array<string, int|null>
     */
    private function collectPrintedKeywords(array $abilities): array
    {
        $keywords = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'keyword') {
                continue;
            }

            $keywordId = $ability['keywordId'] ?? null;
            if (!is_string($keywordId)) {
                continue;
            }

            $value = $ability['value'] ?? null;
            $keywords[$keywordId] = is_int($value) ? $value : null;
        }

        return $keywords;
    }

    /**
     * Permissive keywords carried by an ability rather than by the card (rules 806.1.a,
     * 813.1.a). Collected wherever they sit, because an ability can be nested inside another.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<string>
     */
    private function collectAbilityKeywords(array $abilities): array
    {
        $carries = static fn (array $node): bool => isset($node['permissiveKeywordIds']);

        $ids = [];
        foreach ($this->findNodes($abilities, $carries) as $found) {
            foreach ((array) $found['permissiveKeywordIds'] as $keywordId) {
                if (is_string($keywordId)) {
                    $ids[] = $keywordId;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Cards this card draws **unconditionally** when played — the only draw a static analysis
     * can count.
     *
     * The discriminator is the ability kind, not the effect: a `spell_effect` with no
     * `condition` resolves its draw as soon as the card is played, so `Progress Day`'s
     * "Draw 4" is a fact about the deck. A `triggered` ability ("when I win a combat, draw 1")
     * or an `activated` one ("spend 3 XP, exhaust: draw 1") only draws if something happens
     * or if the player pays and chooses to — how many of those resolve by turn 3 is a
     * strategic assumption, and guessing one here would be the invented heuristic
     * `docs/PROJECT_GUIDELINES.md` forbids.
     *
     * Measured on the corpus: 40 of the 149 draw effects are unconditional in this sense.
     * The other 109 are reported as `conditionalDraw` so the caller sees what was *not*
     * counted rather than reading the ceiling as the whole story.
     *
     * @param array<array-key, mixed> $abilities
     */
    private function collectUnconditionalDraw(array $abilities): int
    {
        $total = 0;
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'spell_effect') {
                continue;
            }

            if (!empty($ability['condition'])) {
                continue;
            }

            $total += $this->drawAmount($ability);
        }

        return $total;
    }

    /**
     * Whether the card holds a draw this analysis deliberately does not count — anything
     * behind a trigger, an activation cost or a condition.
     *
     * @param array<array-key, mixed> $abilities
     */
    private function hasConditionalDraw(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $unconditional = ($ability['kind'] ?? null) === 'spell_effect' && empty($ability['condition']);
            if (!$unconditional && $this->drawAmount($ability) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cards drawn by one resolution of this ability. A `draw` node with no explicit amount
     * means one card, which is how the corpus writes the bare "Draw." form.
     *
     * @param array<array-key, mixed> $node
     */
    private function drawAmount(array $node): int
    {
        $total = 0;
        foreach ($this->findNodes($node, static fn (array $n): bool => ($n['effectId'] ?? null) === 'draw') as $draw) {
            // A draw whose own clause was only partly parsed is NOT something a static
            // reading may call unconditional. Three corpus cards sit in a `spell_effect`
            // with no `condition` field — so this method used to count them at face value —
            // while the words that qualify them were dropped into `_unparsedContext`:
            //
            //   "Draw 1, then draw 1 FOR EACH BATTLEFIELD YOU OR ALLIES CONTROL"
            //       (Right of Conquest) — the second draw is scaled, not a flat 1
            //   "...draw ANY YOU DID NOT PLAY THIS WAY"   (Void Rush)
            //   "Draw ONE and recycle the other"          (Called Shot)
            //
            // Skipping them keeps `drawPotential` (KPI 13) the **floor** it documents itself
            // as being. Counting them made it lie upwards, which is the one direction that
            // payload must never lie: a caller reads it as "at least this much".
            //
            // Per node, not per card: Right of Conquest's first "Draw 1" is genuinely
            // unconditional and still counts.
            if (($draw['_unparsedContext'] ?? []) !== []) {
                continue;
            }

            $amount = $draw['amount'] ?? null;
            $total += is_array($amount) && ($amount['kind'] ?? null) === 'constant'
                ? max(1, (int) ($amount['amount'] ?? 1))
                : 1;
        }

        return $total;
    }

    /**
     * A `self` recursion only ever brings back its own card. Otherwise every non-empty
     * facet of the filter must be satisfied, and an empty facet means "no restriction on
     * that axis" — the AST writes `[]`, not `null`, when a filter does not narrow.
     */
    public function matches(
        RiftboundTrashRecursion $recursion,
        RiftboundCardProfile $target,
        string $enablerOriginId,
    ): bool {
        if ($recursion->self) {
            return $target->originId === $enablerOriginId;
        }

        return $this->satisfies($recursion->cardTypeIds, $target->cardTypeIds)
            && $this->satisfies($recursion->tagIds, $target->tagIds)
            && $this->satisfies($recursion->keywordIds, $target->keywordIds);
    }

    /**
     * @param list<string> $required
     * @param list<string> $owned
     */
    private function satisfies(array $required, array $owned): bool
    {
        return $required === [] || array_intersect($required, $owned) !== [];
    }

    /**
     * @return list<string>
     */
    private function classificationIds(CardRiftbound $card, string $category): array
    {
        $ids = [];
        foreach ($card->getClassifications() as $classification) {
            if ($classification->getCategory() !== $category) {
                continue;
            }

            $originId = $classification->getOriginId();
            if ($originId !== null) {
                $ids[] = $this->slug($originId);
            }
        }

        return $ids;
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return list<string>
     */
    private function collectKeywordIds(array $node): array
    {
        $ids = [];
        array_walk_recursive($node, static function ($value, $key) use (&$ids): void {
            if ($key === 'keywordId' && is_string($value)) {
                $ids[] = $value;
            }
        });

        // `permissiveKeywordIds` holds lists, which `array_walk_recursive` flattens into
        // values with a numeric key, so they are collected in a second, explicit pass.
        foreach ($this->findNodes($node, static fn (array $n): bool => isset($n['permissiveKeywordIds'])) as $found) {
            foreach ((array) $found['permissiveKeywordIds'] as $keywordId) {
                if (is_string($keywordId)) {
                    $ids[] = $keywordId;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return list<RiftboundTrashRecursion>
     */
    private function collectRecursions(array $node): array
    {
        return $this->collect($node, $this->isTrashToHandReturn(...), RiftboundTrashRecursion::KIND_RETURN);
    }

    /**
     * "Play a card from your trash" — the same extra execution as a trash-to-hand return,
     * reached without passing through the hand.
     *
     * @param array<array-key, mixed> $node
     *
     * @return list<RiftboundTrashRecursion>
     */
    private function collectTrashPlays(array $node): array
    {
        return $this->collect($node, $this->isTrashPlay(...), RiftboundTrashRecursion::KIND_PLAY);
    }

    /**
     * @param array<array-key, mixed>                 $node
     * @param callable(array<array-key, mixed>): bool $predicate
     *
     * @return list<RiftboundTrashRecursion>
     */
    private function collect(array $node, callable $predicate, string $kind): array
    {
        $found = [];
        foreach ($this->findNodes($node, $predicate) as $effect) {
            $target = is_array($effect['target'] ?? null) ? $effect['target'] : [];
            $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
            $determiner = $target['determiner'] ?? null;

            $found[] = new RiftboundTrashRecursion(
                self: $determiner === 'self',
                cardTypeIds: $this->stringList($filter['cardTypeIds'] ?? []),
                tagIds: array_map($this->slug(...), $this->stringList($filter['tags'] ?? [])),
                keywordIds: $this->stringList($filter['hasKeywordIds'] ?? []),
                returnsPerPlay: $this->returnsPerPlay($target),
                kind: $kind,
                blanket: $determiner === 'each',
            );
        }

        return $found;
    }

    /**
     * @param array<array-key, mixed> $node
     */
    private function isTrashToHandReturn(array $node): bool
    {
        $from = $node['fromZone'] ?? null;
        $to = $node['toZone'] ?? null;

        return ($node['effectId'] ?? null) === 'return'
            && is_array($from) && ($from['zoneId'] ?? null) === self::TRASH
            && is_array($to) && ($to['zoneId'] ?? null) === self::HAND;
    }

    /**
     * No `toZone` to check: playing a card takes it out of the trash by definition, and the
     * zone it ends up in depends on its type (rule 108.2) rather than on the effect.
     *
     * @param array<array-key, mixed> $node
     */
    private function isTrashPlay(array $node): bool
    {
        $from = $node['fromZone'] ?? null;

        return ($node['effectId'] ?? null) === 'play'
            && is_array($from) && ($from['zoneId'] ?? null) === self::TRASH;
    }

    /**
     * "Return up to two cards" brings back two of them; the bound assumes both are the
     * card being measured, which is what makes it an upper bound.
     *
     * @param array<array-key, mixed> $target
     */
    private function returnsPerPlay(array $target): int
    {
        $quantity = $target['quantity'] ?? null;
        if (is_array($quantity) && ($quantity['kind'] ?? null) === 'constant' && isset($quantity['amount'])) {
            return max(1, (int) $quantity['amount']);
        }

        return 1;
    }

    /**
     * Depth-first walk yielding every associative node matching the predicate.
     *
     * @param array<array-key, mixed>          $node
     * @param callable(array<array-key, mixed>): bool $predicate
     *
     * @return list<array<array-key, mixed>>
     */
    private function findNodes(array $node, callable $predicate): array
    {
        $found = [];
        if ($predicate($node)) {
            $found[] = $node;
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                $found = array_merge($found, $this->findNodes($child, $predicate));
            }
        }

        return $found;
    }

    /**
     * @param mixed $values
     *
     * @return list<string>
     */
    private function stringList($values): array
    {
        return is_array($values) ? array_values(array_filter($values, 'is_string')) : [];
    }

    /** Same rule as `RiftboundCardImporter`: the AST writes tag labels, the base slugs. */
    private function slug(string $value): string
    {
        $slug = strtolower(trim($value));

        return trim(preg_replace('/[^a-z0-9]+/', '_', $slug) ?? $slug, '_');
    }
}
