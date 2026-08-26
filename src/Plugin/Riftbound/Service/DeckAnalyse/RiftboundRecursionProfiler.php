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

    /**
     * The events that only happen **at a Battlefield**, and therefore make a point scored
     * behind them a bonus on the normal route rather than an alternative to it.
     *
     * `conquered` and `held` are the two the rules call Scoring events (469.2, and the
     * `SCORING` type of `Resources/Knowledge/EventDictionary.json`); the two combat outcomes
     * are here because a combat only ever takes place at a Battlefield, so a point behind one
     * still requires committing a board there. Everything else — a Phase starting, a unit
     * moving, an ability being activated — is reachable without contesting anything, which is
     * the whole distinction `pointScoring()` (KPI 26) exists to draw.
     */
    private const BATTLEFIELD_BOUND_EVENTS = ['conquered', 'held', 'combat_won', 'combat_lost'];

    /** Scoring effects: a point (194.3, 469.2) and an outright win, never summed together. */
    private const POINT_EFFECT = 'gain_point';
    private const WIN_EFFECT = 'win_game';

    /**
     * Effects that put Energy or Power in the controller's **Rune Pool** (rules 166.1, 168).
     *
     * `channel` is deliberately out. It takes a rune **from the Rune Deck** (315.3.b, 430) and
     * therefore spends the same 12-card pile the analysis already models, where `add_resource`
     * creates a resource on top of it. Counting both as "extra runes" would double-count a
     * channel that merely happens earlier, which is a tempo effect this static layer does not
     * read.
     */
    private const RESOURCE_EFFECT = 'add_resource';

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
            scaledDraw: is_array($abilities) && $this->hasScaledDraw($abilities),
            astAvailable: $ast !== null,
            printedKeywords: is_array($abilities) ? $this->collectPrintedKeywords($abilities) : [],
            abilityKeywordIds: is_array($abilities) ? $this->collectAbilityKeywords($abilities) : [],
            grantedKeywords: is_array($abilities) ? $this->collectGrantedKeywords($abilities) : [],
            mightModifiers: is_array($abilities) ? $this->collectMightModifiers($abilities) : [],
            removal: is_array($abilities) ? $this->collectRemoval($abilities) : [],
            tokens: is_array($abilities) ? $this->collectTokens($abilities) : [],
            counters: is_array($abilities) ? $this->countCounters($abilities) : 0,
            pointGains: is_array($abilities) ? $this->collectPointGains($abilities) : [],
            winConditions: is_array($abilities) ? $this->countWinConditions($abilities) : 0,
            battlefieldTokens: is_array($abilities)
                ? $this->collectBattlefieldTokens($abilities)
                : ['added' => 0, 'replaced' => 0],
            resourceSources: is_array($abilities) ? $this->collectResourceSources($abilities) : [],
            friendlyFilters: is_array($abilities) ? $this->collectFriendlyFilters($abilities) : [],
        );
    }

    /**
     * Every filter this card points at **its own side** while narrowing on a tag or a keyword.
     *
     * This is the generalisation `roadmap.md#etape-3` asks for: the recursion filters of
     * `maxUses` already pair an enabler with its beneficiaries, and *any* filter naming a tag
     * or a keyword pairs the same way. `Mech Buddy` reading `tags: ["Mech"]` on a friendly
     * target is saying, in the closed vocabulary of the AST, "the Mechs of your deck are what
     * I am for".
     *
     * Three restrictions, each of which removes something that is **not** a synergy:
     *
     * 1. **`controller: "enemy"` is dropped.** "Kill an enemy Mech" is a targeting restriction
     *    on the opponent's board, not a statement about this deck. It is the single largest
     *    source of false pairs — `cardTypeIds` + `controller` account for 875 and 527 of the
     *    corpus filters, and almost all of them point across the table.
     * 2. **A filter narrowing only on `cardTypeIds` is dropped.** "A friendly unit" names half
     *    the deck: it pairs with everything, so it distinguishes nothing. Only `tags` and
     *    `hasKeywordIds` name a *subset a deck is built around*.
     * 3. **Nothing is inferred from the rules text**, here as everywhere: an unparsed clause
     *    yields no filter and therefore no synergy, which under-reports and never invents.
     *
     * Measured on the corpus: **62 cards of 1 180** carry such a filter, over the tags
     * `Equipment` (22), `Mech` (14), `Poro` (9), `Bird`/`Cat`/`Dog` (8 each), `Teemo`,
     * `Dragon`, `Sand Soldier`, `Gold`, `Shadow Clone`, `Ivern`, and the keywords `hidden`
     * (10), `temporary` (7), `tank` (1). That it is 62 and not 600 is itself the finding: the
     * tribal axis is narrow in this game.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{tags: list<string>, keywordIds: list<string>}>
     */
    private function collectFriendlyFilters(array $abilities): array
    {
        $filters = [];
        $this->walkFriendlyFilters($abilities, $filters);

        return $filters;
    }

    /**
     * @param array<array-key, mixed>                                     $node
     * @param list<array{tags: list<string>, keywordIds: list<string>}>&   $filters
     */
    private function walkFriendlyFilters(array $node, array &$filters): void
    {
        foreach ($node as $key => $value) {
            if (!is_array($value)) {
                continue;
            }

            if ($key === 'filter') {
                $filter = $this->friendlyFilter($value);
                if ($filter !== null) {
                    $filters[] = $filter;
                }
            }

            $this->walkFriendlyFilters($value, $filters);
        }
    }

    /**
     * @param array<array-key, mixed> $filter
     *
     * @return array{tags: list<string>, keywordIds: list<string>}|null
     */
    private function friendlyFilter(array $filter): ?array
    {
        if (($filter['controller'] ?? null) === 'enemy') {
            return null;
        }

        $tags = array_map($this->slug(...), $this->stringList($filter['tags'] ?? []));
        $keywordIds = $this->stringList($filter['hasKeywordIds'] ?? []);

        return $tags === [] && $keywordIds === []
            ? null
            : ['tags' => $tags, 'keywordIds' => $keywordIds];
    }

    /**
     * The resources this card adds to its controller's Rune Pool, and under what conditions.
     *
     * Three flags, and each one exists because the corpus writes a card that would otherwise
     * be read as something it is not:
     *
     * - **`repeatable`** — an `activated` ability whose cost includes an exhaust. Permanents
     *   ready every Awaken Phase, so `Seal of Focus` adds a Calm rune *every turn* it stands,
     *   where a spell adds once. A rate and a total are not the same number and must not meet.
     * - **`restricted`** — the ability carries a `useRestriction`: the Ornn legend adds a Power
     *   that pays for **gear and nothing else**. Reading it as free resource would overstate
     *   every curve it touches.
     * - **`conditional`** — the resource sits behind a trigger ("when I hold, add a rune"), so
     *   the board has to cooperate first. Same discriminator as `collectUnconditionalDraw()`.
     *
     * The domain is carried as written, `null` for a rainbow source. Spreading a rainbow over
     * the six domains would invent six sources from one.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{amount: int, resource: string, domain: string|null, repeatable: bool, restricted: bool, conditional: bool}>
     */
    private function collectResourceSources(array $abilities): array
    {
        $sources = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $this->walkResourceSources($ability, $ability, $sources);
        }

        return $sources;
    }

    /**
     * A `static` ability can carry an `activated` one inside its modifier — `Honeyfruit` gains
     * a second, larger resource ability at 6 XP — so the ability that *owns* the effect is
     * tracked separately from the top-level one as the walk descends.
     *
     * @param mixed                   $node
     * @param array<array-key, mixed> $owner the nearest enclosing ability
     * @param list<array{amount: int, resource: string, domain: string|null, repeatable: bool, restricted: bool, conditional: bool}> $sources
     */
    private function walkResourceSources($node, array $owner, array &$sources): void
    {
        if (!is_array($node)) {
            return;
        }

        if (array_is_list($node)) {
            foreach ($node as $child) {
                $this->walkResourceSources($child, $owner, $sources);
            }

            return;
        }

        if (isset($node['kind']) && in_array($node['kind'], ['activated', 'triggered', 'spell_effect'], true)) {
            $owner = $node;
        }

        if (($node['effectId'] ?? null) === self::RESOURCE_EFFECT) {
            $amount = $node['amount'] ?? null;
            $resource = $node['resource'] ?? null;
            $domain = $node['domain'] ?? null;

            $sources[] = [
                'amount' => is_array($amount) && ($amount['kind'] ?? null) === 'constant'
                    ? max(1, (int) ($amount['amount'] ?? 1))
                    : 1,
                'resource' => is_string($resource) ? $resource : 'power',
                'domain' => is_string($domain) ? $domain : null,
                'repeatable' => ($owner['kind'] ?? null) === 'activated' && $this->exhausts($owner),
                'restricted' => $this->restrictsAddedResource($owner),
                'conditional' => ($owner['kind'] ?? null) === 'triggered',
            ];
        }

        foreach ($node as $child) {
            $this->walkResourceSources($child, $owner, $sources);
        }
    }

    /**
     * Whether the resource this ability adds may only pay for certain things.
     *
     * **The corpus writes that restriction two ways, and reading only one is how three cards
     * passed for free resource.** The same `Lux, Crownguard` says "Use only to play spells" on
     * one printing and "Spend this Energy only to play spells" on another; the grammar parses
     * the first into a `useRestriction` on the ability and the second into a
     * `restrict_permission` modifier standing beside the effect. Same card, same sentence, two
     * shapes — 7 corpus cards use the first, 6 the second, and the second half was invisible.
     *
     * @param array<array-key, mixed> $ability
     */
    private function restrictsAddedResource(array $ability): bool
    {
        if (isset($ability['useRestriction'])) {
            return true;
        }

        $restricts = static fn (array $n): bool => ($n['permissionId'] ?? null) === 'spend_added_resource';

        return $this->findNodes($ability, $restricts) !== [];
    }

    /**
     * Whether an activated ability pays with an exhaust — what makes it once per turn rather
     * than as often as the resources allow.
     *
     * @param array<array-key, mixed> $ability
     */
    private function exhausts(array $ability): bool
    {
        foreach ((array) ($ability['costs'] ?? []) as $cost) {
            if (is_array($cost) && ($cost['kind'] ?? null) === 'exhaust') {
                return true;
            }
        }

        return false;
    }

    /**
     * The points this card scores, and for whom.
     *
     * **`source` is the whole difficulty, and ignoring it would have counted a drawback as an
     * upside** — the same false friend `collectRemoval()` found in `banish`. A `gain_point`
     * node names the player who scores, and the corpus writes three different answers:
     *
     * - `controller` (or no `source` at all, the implicit form of an activated ability) —
     *   the point is mine, and it is counted;
     * - `event_param` / `each_player` — `The Arena's Greatest` gives a point to *every*
     *   player at the start of their first Beginning Phase. It is counted as `symmetric`,
     *   because a point both players get is not an advantage, and dropping it silently would
     *   hide a Battlefield that changes the clock for both;
     * - anything else — `Draven, Audacious` lets a **chosen opponent** score when he dies in
     *   combat. Counting that as scoring would be a straight sign error.
     *
     * `battlefieldBound` says whether the point still requires conquering, holding or winning
     * a combat; see `BATTLEFIELD_BOUND_EVENTS`. `kind` is the ability kind, because an
     * `activated` point is bought with resources and can repeat, while a `triggered` one waits
     * for the game to produce its event.
     *
     * **`paid` is the distinction the ability kind misses.** `Power Nexus` scores "when you
     * hold here" exactly like `Ahri, Alluring` does — except it first demands 4 Power, every
     * single time, and the AST says so with a `cost_gated` node wrapping the effect. Reported
     * as one point each, the two read as the same card. 4 of the corpus's 24 point sources are
     * behind a payment (`Power Nexus`, `Bottled Constellation` killing three friendlies, and
     * the two printings of `Renata Glasc`), and a KPI that sums points must not present a
     * bought point as a free one.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{points: int, kind: string, scope: string, battlefieldBound: bool, paid: bool}>
     */
    private function collectPointGains(array $abilities): array
    {
        $gains = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $bound = $this->isBattlefieldBound($ability);
            $kind = (string) ($ability['kind'] ?? 'unknown');
            // An activated ability *is* its cost (rule 108.1): paying is how it happens at all.
            $this->walkPointGains($ability, $bound, $kind, $kind === 'activated', $gains);
        }

        return $gains;
    }

    /**
     * Walks for `gain_point` nodes while carrying whether a cost stands between the trigger and
     * the point — a `cost_gated` node anywhere above it.
     *
     * @param mixed                                                                              $node
     * @param list<array{points: int, kind: string, scope: string, battlefieldBound: bool, paid: bool}> $gains
     */
    private function walkPointGains($node, bool $bound, string $kind, bool $paid, array &$gains): void
    {
        if (!is_array($node)) {
            return;
        }

        if (array_is_list($node)) {
            foreach ($node as $child) {
                $this->walkPointGains($child, $bound, $kind, $paid, $gains);
            }

            return;
        }

        $paid = $paid || ($node['kind'] ?? null) === 'cost_gated';

        if (($node['effectId'] ?? null) === self::POINT_EFFECT) {
            $scope = $this->scoringScope($node);
            if ($scope !== null) {
                $amount = $node['amount'] ?? null;
                $gains[] = [
                    'points' => is_array($amount) && ($amount['kind'] ?? null) === 'constant'
                        ? max(1, (int) ($amount['amount'] ?? 1))
                        : 1,
                    'kind' => $kind,
                    'scope' => $scope,
                    'battlefieldBound' => $bound,
                    'paid' => $paid,
                ];
            }
        }

        foreach ($node as $child) {
            $this->walkPointGains($child, $bound, $kind, $paid, $gains);
        }
    }

    /**
     * `self` when the controller scores, `symmetric` when every player does, `null` when
     * somebody else does — the last one is dropped rather than counted.
     *
     * @param array<array-key, mixed> $node
     */
    private function scoringScope(array $node): ?string
    {
        $source = $node['source'] ?? null;
        if (!is_array($source)) {
            // An activated ability's "Score 1 point" names nobody: the player paying the cost
            // is the one who scores (rule 108.1 — you activate your own abilities).
            return 'self';
        }

        return match ($source['role'] ?? null) {
            'controller', 'self' => 'self',
            'each_player', 'event_param' => 'symmetric',
            default => null,
        };
    }

    /**
     * Whether the ability's trigger only fires at a Battlefield. An ability with no trigger at
     * all — activated, static — is not bound by construction: nothing has to be contested for
     * its cost to be paid.
     *
     * @param array<array-key, mixed> $ability
     */
    private function isBattlefieldBound(array $ability): bool
    {
        $carriesEvents = static fn (array $n): bool => isset($n['events']) && is_array($n['events']);

        foreach ($this->findNodes($ability, $carriesEvents) as $node) {
            foreach ($node['events'] as $event) {
                if (is_string($event) && in_array($event, self::BATTLEFIELD_BOUND_EVENTS, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * `win_game` effects — counted, never added to the points. Winning outright is not eight
     * points quickly, it is a different end of the game (rule 194.3 ends it on Victory Score,
     * these end it on a board condition), and summing the two would invent a currency.
     *
     * @param array<array-key, mixed> $abilities
     */
    private function countWinConditions(array $abilities): int
    {
        $wins = static fn (array $n): bool => ($n['effectId'] ?? null) === self::WIN_EFFECT;

        $count = 0;
        foreach ($this->findNodes($abilities, $wins) as $node) {
            if ($this->scoringScope($node) === 'self') {
                ++$count;
            }
        }

        return $count;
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
     * **A Battlefield token is not a body and is excluded here.** `Baron Nashor` adds the
     * Baron Pit to the board: that is a *place to stand*, not something standing, and counting
     * it among the bodies would inflate a board-pressure correction with a card that adds none.
     * It is collected by `collectBattlefieldTokens()` instead, which is what
     * `battlefieldSelection()` (KPI 19) reads — the KPI about how many Battlefields there are.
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

        if (($node['kind'] ?? null) === 'create_token' && !$this->isBattlefieldToken($node)) {
            $token = $node['token'] ?? [];
            $might = is_array($token) ? ($token['might'] ?? null) : null;
            $entry = [
                'might' => is_int($might) ? $might : null,
                'entersReady' => (bool) (is_array($token) ? ($token['entersReady'] ?? false) : false),
                'conditional' => $conditional,
                // Les tags du jeton, et ils ne sont pas décoratifs : un payoff qui réclame un
                // tag que **ses propres jetons** portent n'a pas besoin que le deck en tienne
                // (`RiftboundComboKpi::tribalCombos()`). Sans eux, `Zed, Without a Sound` —
                // qui fabrique ses Shadow Clones — passait pour une synergie orpheline.
                'tags' => is_array($token)
                    ? array_map($this->slug(...), $this->stringList($token['tags'] ?? []))
                    : [],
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
     * The Battlefields this card puts on the board, or swaps one for.
     *
     * Six corpus cards do it, and no KPI saw either of them: three printings of `Baron Nashor`
     * **add** the Baron Pit if it is not already there, three of `Green Father` **replace** the
     * Battlefield just scored with a Brush token. Both matter to `battlefieldSelection()` and
     * for different reasons — a Duel puts two Battlefields in play (485.4) and points are
     * scored one per Battlefield held per turn (469.2), so an added one is an extra point every
     * turn it is kept, while a replaced one changes which ability is on the table without
     * changing the count.
     *
     * `added` is the only one that moves a number; `replaced` is reported so that a KPI
     * announcing "the Battlefield this deck will play with" is not read as certain when the
     * deck can swap it mid-game.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return array{added: int, replaced: int}
     */
    private function collectBattlefieldTokens(array $abilities): array
    {
        $creates = fn (array $n): bool => ($n['kind'] ?? null) === 'create_token'
            && $this->isBattlefieldToken($n);

        $replaces = static fn (array $n): bool => ($n['effectId'] ?? null) === 'replace'
            && in_array('battlefield', (array) (($n['replacement'] ?? [])['cardTypeIds'] ?? []), true);

        return [
            'added' => count($this->findNodes($abilities, $creates)),
            'replaced' => count($this->findNodes($abilities, $replaces)),
        ];
    }

    /**
     * @param array<array-key, mixed> $node a `create_token` node
     */
    private function isBattlefieldToken(array $node): bool
    {
        $token = $node['token'] ?? null;

        return is_array($token) && in_array('battlefield', (array) ($token['cardTypeIds'] ?? []), true);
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
     * The keywords this card hands to **something else** — the mirror of
     * `collectPrintedKeywords()`, and the half of the mechanic no reader had.
     *
     * The discriminator is the node, not the ability: a grant sits under
     * `operation: "grant_keyword"` wherever the effect lives — a Legend's activated ability,
     * a spell's resolution, a unit's trigger — so this walks rather than reading the top
     * level. `grantedKeywordId` is the artifact's own field; nothing is inferred from text.
     *
     * **`toSelf` is not a detail.** 59 of the 109 grants in the corpus point at `self`: a unit
     * conditionally giving *itself* Assault is nearly a printed keyword, while one giving it
     * to a chosen friend is a deck-wide effect. Folding the two together would let a wall of
     * self-buffs read as a support engine, so the split is carried and the readers decide.
     *
     * The value is stored **raw**, `null` included, for the same reason
     * `collectPrintedKeywords()` does: an omitted X means 1 under rules 807.1.b.3 /
     * 809.1.b.3 / 814.1.b.3, and `RiftboundCardProfile::grantedValue()` is the one place that
     * says so. 84 of the 109 grants carry no amount at all, most of them keywords that take
     * no X (Tank, Ganking) — inventing a 1 here would make those look parametrized.
     *
     * Measured on the corpus: **89 cards of 1 180** grant at least one keyword. For Assault
     * that is 25 cards against 29 printing it, so the printed-only reading saw a little over
     * half the mechanic. See `document/deck-analyse/limits.md#mots-cles-octroyes`.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{keywordId: string, amount: int|null, toSelf: bool}>
     */
    private function collectGrantedKeywords(array $abilities): array
    {
        $grants = static fn (array $node): bool => ($node['operation'] ?? null) === 'grant_keyword';

        $granted = [];
        foreach ($this->findNodes($abilities, $grants) as $node) {
            $keywordId = $node['grantedKeywordId'] ?? null;
            if (!is_string($keywordId)) {
                continue;
            }

            $amount = $node['amount'] ?? null;
            $constant = is_array($amount) && ($amount['kind'] ?? null) === 'constant'
                ? $amount['amount'] ?? null
                : null;

            $granted[] = [
                'keywordId' => $keywordId,
                'amount' => is_int($constant) ? $constant : null,
                'toSelf' => (($node['target'] ?? [])['determiner'] ?? null) === 'self',
            ];
        }

        return $granted;
    }

    /**
     * The Might this card moves on **something else than its own printed value** — the
     * `increase` / `decrease` operations of the artifact, which no reader had either
     * ([`roadmap.md#etape-8`](../../document/deck-analyse/roadmap.md#etape-8)).
     *
     * **Nothing here is an amount, and that is the whole design.** Three corpus cards carry a
     * Might modifier whose artifact promises more than the card gives — `Crimson Pigeons` reads
     * « +2 Might **while I'm attacking with another unit** » and the artifact writes a permanent
     * unconditional +2 (`RiftboundMightModifierFidelityTest` holds the complete list). A count
     * of copies survives that: "this card modifies Might" is true whichever way the condition is
     * written, where a sum would inherit the defect whole. So the direction, the scope and the
     * shape of the amount are carried, and the number never is.
     *
     * `scaled` marks an amount that is **not a constant**: `Spiderling` multiplies 1 by the
     * count of its namesakes, and no static reading can turn that into a number. Same
     * admission as `scaledTokens` and `scaledCards` elsewhere — counted, never estimated.
     *
     * @param array<array-key, mixed> $abilities
     *
     * @return list<array{direction: string, scope: string, permanent: bool, scaled: bool}>
     */
    private function collectMightModifiers(array $abilities): array
    {
        $modifies = static fn (array $node): bool => in_array($node['operation'] ?? null, ['increase', 'decrease'], true)
            && ($node['attribute'] ?? null) === 'might';

        $modifiers = [];
        foreach ($this->findNodes($abilities, $modifies) as $node) {
            $target = $node['target'] ?? [];
            $amount = $node['amount'] ?? null;

            $modifiers[] = [
                'direction' => (string) $node['operation'],
                'scope' => $this->modifierScope(is_array($target) ? $target : []),
                'permanent' => (($node['duration'] ?? [])['kind'] ?? null) === 'permanent',
                'scaled' => !is_array($amount) || ($amount['kind'] ?? null) !== 'constant',
            ];
        }

        return $modifiers;
    }

    /**
     * Which of the three scopes a Might modifier's target names — `self`, `board`, `target`.
     *
     * `each` is an anthem, `self` is the card growing **itself**, anything else names one
     * chosen body. The three do not read alike and must not be collapsed.
     *
     * <a id="determiner-self-ment"></a>
     * **`determiner: 'self'` NE SUFFIT PAS À DIRE « la carte elle-même », et ce lecteur l'a cru
     * pendant tout le chantier** (corrigé le 2026-08-26, task-34). C'est la forme que
     * `TargetNodeFactory::forReference()` écrit sur **toute** référence — un nœud à six clefs dont
     * le `determiner` vaut `self` quel que soit ce qu'il désigne, parce qu'une référence ne se
     * quantifie pas : « *give **it** +1* » et « *I get +1* » y sont identiques au byte près, et
     * seul `reference.role` les sépare.
     *
     * **Le discriminant est donc le RÔLE, jamais le determiner** — un vocabulaire fermé de 23
     * valeurs (`CardAst.schema.json`, `ReferenceNode.role`) dont **une seule** désigne la source
     * de la capacité. La lecture est celle de la FORME de l'artefact, jamais un nom de carte :
     *
     * - `role: self` → la carte se grandit elle-même (`Spiderling`, `Sett, Brawler`) ;
     * - **aucune référence** → « *I get +1* » sans anaphore. **Cette forme n'existe pas au
     *   corpus** — mesuré : les 116 modificateurs à `determiner: 'self'` portent tous une
     *   référence. Elle est acceptée quand même parce que c'est le determiner qui parle alors, et
     *   un test sur fixture la tient ;
     * - **tout autre rôle** → un AUTRE objet, donc `target`. `target_binding` est « *that unit* »
     *   (14 nœuds), `event_param` « *l'unité que l'événement désigne* » (1 nœud).
     *
     * **⚖️ n°1 de la task-34 (option A, Raulnet) : un `event_param` compte en `target`.** « *When
     * you ready a friendly unit, give **it** +1* » (`Pirate's Haven`) ne vise ni la carte ni un
     * corps désigné par le joueur — c'est l'objet de l'événement. La quatrième portée que ça
     * appellerait serait un champ de plus dans un payload que `resources/deck-baseline/` distribue,
     * pour **une** carte ; ce qu'un lecteur y perd est nommé dans
     * [`limits.md#determiner-self`](../../document/deck-analyse/limits.md#determiner-self).
     *
     * @param array<array-key, mixed> $target a TargetNode-shaped array
     */
    private function modifierScope(array $target): string
    {
        $determiner = $target['determiner'] ?? null;

        if ($determiner === 'each') {
            return 'board';
        }

        if ($determiner !== 'self') {
            return 'target';
        }

        $reference = $target['reference'] ?? null;

        if (!is_array($reference)) {
            return 'self';
        }

        return ($reference['role'] ?? null) === 'self' ? 'self' : 'target';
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
     * **That reason does not cover every exclusion this test makes, and one card proves it.**
     * The argument above is about whether the *card gets played*; a Champion Legend is in its
     * zone from Setup and never leaves it (174.2), so nothing about it is a play decision.
     * `Loose Cannon` — "At start of your Beginning Phase, draw 1 if you have one or fewer cards
     * in your hand" — is the only one of the corpus's 9 Legend draws whose trigger is a phase
     * start rather than a contingency (`combat_won`, `held`, `card_played`, `conquered`) or a
     * payment. It fires every single turn, on its own.
     *
     * It is still rightly excluded, for a reason worth writing down because it is *not* the one
     * above: its condition reads `hand_size`, and this layer does not model hand size. It models
     * `cardsSeen` — and `costCurve`'s `expectedInHandByTurn` sums exactly to that number, i.e.
     * the static hand is every card ever seen and nothing ever leaves it. Hand size would be
     * seen − played − discarded, and the play rate is the decision this layer refuses to invent.
     *
     * The consequence is a real gap, not a hypothetical: a Legend drawing on a phase start with
     * **no** condition would be excluded by this same `spell_effect` test, and there the
     * exclusion would be wrong — nothing would be assumed, it would simply draw every turn. The
     * corpus holds no such card today (`Dusk Rose Lab` and `Mushroom Pouch` are the only other
     * phase-triggered draws, and both are gated). See
     * `document/deck-analyse/limits.md#pioche-de-phase`.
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
            // The *presence* of a draw node, not its size: "when you conquer here, draw 1 for
            // each other battlefield" is a draw this analysis leaves out, and a size of `null`
            // must not make it vanish from the count of what was left out.
            if (!$unconditional && $this->drawNodes($ability) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Cards drawn by one resolution of this ability, counting only the draws whose size is
     * **fixed**. A scaled one contributes nothing here and is reported by
     * `hasScaledDraw()` instead.
     *
     * @param array<array-key, mixed> $node
     */
    private function drawAmount(array $node): int
    {
        $total = 0;
        foreach ($this->drawNodes($node) as $draw) {
            $total += $this->drawNodeAmount($draw) ?? 0;
        }

        return $total;
    }

    /**
     * How many cards one `draw` node draws, or `null` when that number is **board state**.
     *
     * Three corpus cards used to be skipped wholesale by a `_unparsedContext !== []` guard
     * here, because the words qualifying their draw had been dropped by the grammar. That
     * guard went inert when the corpus reached zero unparsed context (`docs/CARDAST.md`), and
     * its disappearance is exactly the kind of silent change a richer AST causes: the clauses
     * came back, the counting rule that handled them did not exist, and `Right of Conquest`
     * jumped from 2 to 4 cards of draw potential on the strength of a scaled draw counted as
     * a flat 1.
     *
     * So the amount is read rather than assumed:
     *
     * - a **constant** amount is that number — "Draw 2";
     * - a **computed** one is `null`: "draw 1 for each battlefield you or allies control"
     *   (Right of Conquest) draws as many cards as the board allows, and in a Duel that
     *   floor is zero, not one;
     * - **no** amount but a target picking a fixed quantity out of a pool is that quantity —
     *   "Look at the top 2 cards, draw one" (Called Shot) draws one;
     * - **no** amount and a pool-wide determiner is `null` too: "draw any you did not play
     *   this way" (Void Rush) draws between zero and two;
     * - **no** amount and no pool is the bare "Draw." form, worth one card.
     *
     * @param array<array-key, mixed> $draw
     */
    private function drawNodeAmount(array $draw): ?int
    {
        $amount = $draw['amount'] ?? null;
        if (is_array($amount)) {
            return ($amount['kind'] ?? null) === 'constant' ? max(1, (int) ($amount['amount'] ?? 1)) : null;
        }

        $target = $draw['target'] ?? null;
        if (!is_array($target)) {
            return 1;
        }

        $quantity = $target['quantity'] ?? null;
        if (is_array($quantity) && ($quantity['kind'] ?? null) === 'constant') {
            return max(1, (int) ($quantity['amount'] ?? 1));
        }

        // `each` over a revealed pool, `all`, "any you did not play" — a count only the board
        // knows. `self` and a bare target are the single card the clause names.
        return in_array($target['determiner'] ?? null, ['each', 'all', 'any'], true) ? null : 1;
    }

    /**
     * Whether an unconditional ability holds a draw whose size `drawPotential()` could not
     * count. Reported so the ceiling is read as "plus an unknown amount" rather than as a
     * total — the same stance `conditionalDraw` takes about the draws behind a trigger.
     *
     * @param array<array-key, mixed> $abilities
     */
    private function hasScaledDraw(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'spell_effect') {
                continue;
            }

            if (!empty($ability['condition'])) {
                continue;
            }

            foreach ($this->drawNodes($ability) as $draw) {
                if ($this->drawNodeAmount($draw) === null) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return list<array<array-key, mixed>>
     */
    private function drawNodes(array $node): array
    {
        return $this->findNodes($node, static fn (array $n): bool => ($n['effectId'] ?? null) === 'draw');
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
