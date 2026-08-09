<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;

/**
 * The resolved analysis assumptions, and the handful of readings every KPI family derives
 * from them.
 *
 * It exists so the four KPI classes share **one** definition of "how many cards are seen by
 * turn T" instead of four copies that could drift apart. Every turn-based KPI goes through
 * `cardsSeen()` and `runesChannelled()`, so a single parameter override moves all of them
 * consistently — that consistency was implicit while everything lived in one class, and
 * this object is what keeps it true now that it does not.
 *
 * The raw `$parameters` stay reachable because each KPI reads its own keys from them
 * (`floodThreshold`, `combos`, `roles`…) and hoisting all of those here would make this
 * class know about every KPI, which is exactly what the split is meant to avoid.
 *
 * Rules behind the numbers, all from `document/RiftboundCoreRules_en_EN.md`: opening hand
 * of 4 (116), 1 draw per turn (413.2.a), 2 runes channelled per turn (315.3.b) plus one on
 * turn 1 for the player on the draw (485.7), rune deck of exactly 12 (103.3.a).
 */
final readonly class RiftboundAnalysisWindow
{
    /**
     * @param array<string, mixed> $parameters the effective assumptions, defaults already applied
     * @param list<int>            $turns      sorted, so "the first turn reaching X" is the earliest
     * @param array<string, int>   $runeSplit  domain origin id => runes of that colour
     */
    public function __construct(
        public array $parameters,
        public array $turns,
        public int $mainDeckSize,
        public int $runeDeckSize,
        public int $openingHandSize,
        public array $runeSplit,
    ) {
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public static function fromParameters(array $parameters): self
    {
        return new self(
            parameters: $parameters,
            turns: array_values(array_map('intval', $parameters['turns'])),
            mainDeckSize: (int) $parameters['mainDeckSize'],
            runeDeckSize: (int) $parameters['runeDeckSize'],
            openingHandSize: (int) $parameters['openingHandSize'],
            runeSplit: $parameters['runeSplit'],
        );
    }

    /**
     * Cards seen by the end of turn `$turn`: the opening hand plus one draw per turn. In
     * Duel both players draw on their first turn — only the extra rune of rule 485.7
     * separates them — so this does not depend on who plays first.
     *
     * `extraDrawsByTurn` adds the cards a deck draws off its own cards, as a cumulative
     * count per turn (`[3 => 2, 6 => 5]` means two extra cards seen by turn 3, five by
     * turn 6). It is a caller input rather than something derived from the deck: the corpus
     * draw effects are overwhelmingly conditional ("when I win a combat, draw 1"), so how
     * many of them actually resolve is a strategic assumption, and guessing one here would
     * be exactly the invented heuristic `docs/PROJECT_GUIDELINES.md` forbids.
     *
     * Every KPI but the opening hand goes through this method — nothing before turn 1 can
     * be drawn into, which is why KPI 1 does not call it.
     */
    public function cardsSeen(int $turn): int
    {
        $seen = $this->openingHandSize + $turn * $this->parameters['drawsPerTurn'];

        return $seen + (int) ($this->parameters['extraDrawsByTurn'][$turn] ?? 0);
    }

    /**
     * Cards burned off the top of the Main Deck by the end of turn `$turn` (rule 440).
     *
     * A caller input for the same reason as `extraDrawsByTurn`: most Burn effects of the
     * corpus are conditional or optional ("when I move, you may…", "when you hold here"), so
     * how many fire by turn 3 is a strategic assumption. Left empty it means "no burn",
     * never "some sensible default amount of burn".
     */
    public function cardsBurned(int $turn): int
    {
        return max(0, (int) ($this->parameters['burnByTurn'][$turn] ?? 0));
    }

    /**
     * The resources turn `$turn` can spend: the runes channelled by then, plus whatever the
     * caller says the deck **adds** to its Rune Pool that turn.
     *
     * Channelling is 2 per turn (315.3.b), one more on turn 1 for the player on the draw
     * (485.7), and capped by the rune deck — 315.3.b.1 channels "as many as possible" when
     * fewer than 2 remain.
     *
     * **The cap belongs to channelling alone.** A card that says "[Add] a Power" never touches
     * the Rune Deck: rule 166.1 puts it straight into the Rune Pool, and 168 makes every "Add"
     * ability that mechanism. So added resources sit *on top of* the cap rather than under it,
     * and a deck can spend more than 12 in a turn.
     */
    public function runesChannelled(int $turn): int
    {
        return $this->channelledFromDeck($turn) + $this->resourcesAdded($turn);
    }

    /**
     * Ce que le **channelling seul** a sorti du Rune Deck à la fin du tour `$turn`, plafonné par
     * la taille de la pile.
     *
     * Extrait de `runesChannelled()` parce qu'un second lecteur en a besoin sans les ressources
     * ajoutées : le [KPI 12](../document/deck-analyse/kpi-draw.md#kpi-12) situe l'horizon des
     * runes, c'est-à-dire le tour où cette pile-ci finit de se vider. Une carte qui ajoute une
     * ressource ne repousse pas cet horizon — elle ne touche pas au Rune Deck (166.1, 168) — donc
     * le lire sur `runesChannelled()` le repousserait à tort.
     */
    public function channelledFromDeck(int $turn): int
    {
        $channelled = $turn * (int) $this->parameters['runesPerTurn'];
        if (!$this->parameters['onThePlay']) {
            $channelled += (int) $this->parameters['extraRuneOnTheDraw'];
        }

        return min($channelled, $this->runeDeckSize);
    }

    /**
     * Resources the deck adds to its Rune Pool **on** turn `$turn` — the twin of
     * `extraDrawsByTurn`, and a caller input for exactly the same reason: `Seal of Focus`
     * exhausts for a Calm rune every turn it is in play, but *whether it is in play by turn 3*
     * is a play decision, and deriving one here would be the invented heuristic
     * `docs/PROJECT_GUIDELINES.md` forbids. `runePotential()` (KPI 27) measures what the deck
     * could supply; turning that into a schedule stays the caller's call.
     *
     * **It is a rate, not a cumulation, and that is where it differs from `extraDrawsByTurn`.**
     * Cards seen accumulate; the Rune Pool does not — rule 167 empties it at the start of each
     * Main Phase and at the end of each turn, and 167.1 loses whatever was unspent. So
     * `[3 => 2]` means "two extra resources available **on** turn 3", not "two more from turn 3
     * onwards". A steady Seal is written `[2 => 1, 3 => 1, 4 => 1, …]`, deliberately: a deck
     * that stops holding its Seal stops adding, and a cumulative reading could not say so.
     */
    public function resourcesAdded(int $turn): int
    {
        return max(0, (int) ($this->parameters['extraRunesByTurn'][$turn] ?? 0));
    }

    /**
     * Every distinct main deck card, or only the requested ones when `targetCards` lists
     * origin ids. Cards outside the main deck are never targeted: they start the game out of
     * the drawable pile (rules 103.1, 103.2.a), so a draw probability on them would be
     * meaningless.
     *
     * @return array<string, array{card: CardRiftbound, quantity: int}>
     */
    public function targetCards(RiftboundDeckComposition $composition): array
    {
        $wanted = $this->parameters['targetCards'];
        if ($wanted === []) {
            return $composition->mainCards;
        }

        return array_intersect_key($composition->mainCards, array_flip($wanted));
    }

    /**
     * Runes of the rune deck carrying any of those Domains. A card whose Domain the deck
     * does not run gets 0, and every colour probability on it collapses to 0 — which is the
     * honest answer, not a gap.
     *
     * @param list<string> $domains
     */
    public function runesInDomains(array $domains): int
    {
        $runes = 0;
        foreach ($domains as $domain) {
            $runes += (int) ($this->runeSplit[$domain] ?? 0);
        }

        return $runes;
    }

    /**
     * A named set of main deck cards, with the copies it holds. `guaranteed` marks the set
     * holding the Chosen Champion: that copy starts in the Champion Zone and is playable
     * from there all game (rules 108.3.d, 419.1.a), so it never has to be drawn. Its main
     * deck copies are still counted — a second copy is a normal draw — but the group is
     * available whatever the hand holds.
     *
     * Shared by the combo pairs and the role density, which is why it lives here rather than
     * in either of them.
     *
     * @param list<string> $originIds
     *
     * @return array{cards: list<string>, copies: int, guaranteed: bool}
     */
    public function group(RiftboundDeckComposition $composition, array $originIds): array
    {
        // Les deux cartes qu'on ne tire jamais : le Chosen Champion en Champion Zone
        // (108.3.d) et le **Champion Legend** en zone Legend dès la mise en place. Le second a
        // été oublié jusqu'à ce que `Teemo Turbo Tempo` arrive : son Legend `Swift Scout` est
        // lui-même un payoff `[Hidden]`, et la combo tombait — 0 copie, pas garanti, groupe
        // vide — alors qu'elle décrit le cœur du deck. Un Legend dans un groupe est disponible
        // de bout en bout, sans qu'aucune main ait à le trouver.
        $alwaysAvailable = array_filter([
            $composition->chosenChampion?->getOriginId(),
            $composition->championLegend?->getOriginId(),
        ]);

        $cards = [];
        $copies = 0;
        $guaranteed = false;
        foreach ($originIds as $originId) {
            if (in_array($originId, $alwaysAvailable, true)) {
                $guaranteed = true;
            }

            if (!isset($composition->mainCards[$originId])) {
                continue;
            }

            $cards[] = $originId;
            $copies += $composition->mainCards[$originId]['quantity'];
        }

        return ['cards' => $cards, 'copies' => $copies, 'guaranteed' => $guaranteed];
    }

    /**
     * The two card readings every payload needs to key or describe itself. They sit here
     * rather than in a class of their own because six lines of accessor do not earn one, and
     * every KPI family would have to depend on it.
     *
     * @return list<string>
     */
    public function domainIds(CardRiftbound $card): array
    {
        $domains = [];
        foreach ($card->getDomains() as $domain) {
            $originId = $domain->getOriginId();
            if ($originId !== null) {
                $domains[] = $originId;
            }
        }

        return $domains;
    }

    public function cardName(CardRiftbound $card, string $originId): string
    {
        return $card->getName() ?? $originId;
    }

    /** Six decimals keeps the JSON stable across runs without losing anything readable. */
    public function round(float $probability): float
    {
        return round($probability, 6);
    }
}
