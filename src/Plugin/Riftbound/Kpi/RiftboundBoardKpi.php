<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;

/**
 * The KPI that read the **board** rather than the hand: what the deck can put in front of a
 * Battlefield, and which Battlefield it will be.
 *
 * Every other family answers a question about resources — what is drawn, what can be paid
 * for, how fast. None of them touches the thing the game is actually won with. Points are
 * scored by **conquering or holding Battlefields** (rules 468-471), the Victory Score is 8
 * (485.3), and who controls a Battlefield is settled on summed **Might** (465.2.a-b). So
 * `CardRiftbound::$might` — printed on 630 cards of the corpus — was the last numeric field
 * of the entity that no KPI read, exactly the position `getConvertedCost()` was in before
 * the cost curve existed.
 *
 * Its own class rather than a ninth method on `RiftboundResourceKpi`: that one is at the
 * ceiling `.agent/conventions.md` sets, and the split axis of `Kpi/` has always been the
 * population sampled. These sample neither the hand nor the rune deck alone — two read the
 * units against what a turn can pay for, the third reads the Battlefield section, which
 * nothing had ever read at all.
 *
 * KPI 21 joined KPI 18 here rather than starting a family of its own because it samples the
 * *same* population — the deck's units — and exists to correct that KPI's own stated blind
 * spot: KPI 18 declares Might "the stat combat resolves on" while reading only the printed
 * value, and two keywords move it.
 */
final class RiftboundBoardKpi
{
    /**
     * A unit is **Mighty** while its Might is 5 or greater (rule 708), and *becomes* Mighty
     * the moment it crosses that line from below (709). Several corpus cards trigger on the
     * crossing rather than on the state — the Fiora legend channels a rune off it — which is
     * why `combatModifiers()` reports the crossings and not only the count already above it.
     */
    private const MIGHTY_THRESHOLD = 5;

    /**
     * The keywords that change how combat resolves, and nothing else. Each is a Passive
     * Ability keyword printed on units, and each is here because its own rule rewrites a step
     * of combat:
     *
     * - `assault` (807.1.c) — "+X Might while I am an attacker";
     * - `shield` (814.1.c) — "+X Might while I am a defender";
     * - `tank` (815.1.b) and `backline` (826.3) — force a unit to be assigned lethal damage
     *   first, respectively last;
     * - `deflect` (809.1.c) — taxes the opponent's spells and abilities that target the unit.
     *
     * `ganking` (810) and `mighty` are deliberately absent. The first alters *movement*, not
     * combat resolution; the second is not a keyword at all but a description of any unit at
     * 5+ Might (707), which is why it is derived here from the Might rather than looked up.
     */
    private const COMBAT_KEYWORDS = ['assault', 'shield', 'tank', 'backline', 'deflect'];

    /** The two of `COMBAT_KEYWORDS` that add Might, and the combat role each applies in. */
    private const ASSAULT = 'assault';
    private const SHIELD = 'shield';

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly RiftboundRecursionProfiler $recursionProfiler,
    ) {
    }

    /**
     * KPI 18 — the Might the deck can field, and what it costs in runes.
     *
     * Three readings, and only the first two discriminate:
     *
     * - **`reachableMight`** — the highest Might among the units turn T can pay for. A
     *   threshold on the joint (cost, Might) distribution, so it turns on the *tail*: a deck
     *   whose big bodies sit behind its rune curve reaches a low ceiling for several turns
     *   whatever its average says. Same shape as `runeEconomy()`'s `reachableCost`, and for
     *   the same reason — the first version of that KPI collapsed into a mean and had to be
     *   redone (`kpi-resources.md#kpi-16`).
     * - **`bestRatio`** — the most Might per rune available that turn. Efficiency rather than
     *   size: a 3-Might unit for 2 runes beats a 5-Might one for 5 when the turn is short.
     * - **`expectedMightInHand`** — descriptive, the linear expectation `Σ might × k × d / N`.
     *   It is `meanMight × cardsSeen` and therefore adds nothing the mean does not already
     *   say; it is kept beside the thresholds for the same reason the cost curve keeps its
     *   histogram beside its expectation, and labelled here so it is not mistaken for a
     *   discriminator.
     *
     * A unit is identified by **printing a Might**, not by a classification lookup: Might is
     * the stat combat resolves on, so a card carrying one can stand at a Battlefield whatever
     * else it is called.
     *
     * `guaranteedMight` is the Chosen Champion's, reported apart because that copy is not
     * drawn for — it sits in the Champion Zone and is playable straight from there (108.3.d,
     * 419.1.a), the same free play `comboProbabilities()` and `screwRisk()` already account
     * for. `guaranteedFromTurn` is the first analysed turn its cost is covered, or `null`
     * when the window never gets there.
     *
     * **What it is not.** Combat sums the Might of *all* units at a Battlefield (465.2.a), so
     * a real board is a subset chosen under a budget — a decision, which this layer never
     * takes. Every number here is about single cards. It also says nothing about whether a
     * Battlefield is worth contesting, which is board state, not deck composition.
     *
     * @return array{
     *     unitCopies: int,
     *     totalMight: int,
     *     meanMight: float,
     *     mightPerRune: float,
     *     byMight: array<int, int>,
     *     guaranteedMight: int|null,
     *     guaranteedFromTurn: int|null,
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         reachableMight: int,
     *         bestRatio: float,
     *         expectedMightInHand: float
     *     }>
     * }
     */
    public function boardPressure(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $units = $this->units($composition, $window);

        $copies = 0;
        $might = 0;
        $runes = 0;
        $byMight = [];

        foreach ($units as $unit) {
            $copies += $unit['copies'];
            $might += $unit['might'] * $unit['copies'];
            $runes += $unit['cost'] * $unit['copies'];
            $byMight[$unit['might']] = ($byMight[$unit['might']] ?? 0) + $unit['copies'];
        }

        ksort($byMight);

        $champion = $composition->chosenChampion;

        return [
            'unitCopies' => $copies,
            'totalMight' => $might,
            'meanMight' => $window->round($copies > 0 ? $might / $copies : 0.0),
            'mightPerRune' => $window->round($runes > 0 ? $might / $runes : 0.0),
            'byMight' => $byMight,
            'guaranteedMight' => $champion?->getMight(),
            'guaranteedFromTurn' => $this->firstTurnAffording($champion, $window),
            'byTurn' => $this->pressureByTurn($units, $might, $window),
        ];
    }

    /**
     * KPI 19 — which Battlefield the deck will actually play with.
     *
     * The last section of a deck list no analysis had ever read. It is not a drawn pile and
     * never enters a hand, which is why it stayed invisible — but rule 485.5 makes it a
     * genuine random draw all the same: **a player brings three Battlefields and one is
     * selected at random during setup**, the other two removed for the game (485.4.a). Two
     * end up in the Battlefield Zone in a Duel (485.4), one from each player.
     *
     * So a Battlefield's ability is not a property of the deck, it is a **one-in-three**
     * property. Several in the corpus are recurring engines — "when you hold here, draw 1",
     * "when you hold here, each player channels 1 rune exhausted" — and reading one of those
     * as always present would overstate the deck by a factor of three. This KPI is what makes
     * the weight explicit rather than assumed.
     *
     * It reports the weights and nothing else: what a Battlefield *does* lives in its rules
     * text, and whether it is held is board state, not composition. That is the same line
     * `extraDrawsByTurn` draws.
     *
     * `certain` is true when the section holds one distinct card whatever its copy count —
     * the deck has removed the variance itself, and its Battlefield ability can be reasoned
     * on as a given.
     *
     * @return array{
     *     provided: int,
     *     selected: int,
     *     inPlay: int,
     *     certain: bool,
     *     byCard: array<string, array{name: string, copies: int, probability: float}>
     * }
     */
    public function battlefieldSelection(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $provided = 0;
        foreach ($composition->battlefields as $entry) {
            $provided += $entry['quantity'];
        }

        $byCard = [];
        foreach ($composition->battlefields as $originId => $entry) {
            $byCard[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'probability' => $window->round($provided > 0 ? $entry['quantity'] / $provided : 0.0),
            ];
        }

        return [
            'provided' => $provided,
            // Rule 485.5: exactly one of the three reaches the table, whatever the count.
            'selected' => $provided > 0 ? 1 : 0,
            'inPlay' => (int) $window->parameters['battlefieldsInPlay'],
            'certain' => count($byCard) === 1,
            'byCard' => $byCard,
        ];
    }

    /**
     * KPI 21 — the printed Might is not the Might that fights.
     *
     * KPI 18 sums `card_riftbound.might` and says combat resolves on it. That is the
     * *neutral* reading, and two keywords make it wrong in both directions: Assault X is
     * "+X Might while I am an attacker" (807.1.c) and Shield X is "+X Might while I am a
     * defender" (814.1.c). A deck whose units carry them fields more Might than KPI 18
     * credits it with — every turn it attacks, or every turn it defends, but never both,
     * which is why the two are reported apart rather than added into one number.
     *
     * `attackUplift` and `defenceUplift` are the size of that correction as a share:
     * `attackMight / printedMight − 1`. They are the only honest way to read KPI 18 alongside
     * this one, and a deck at 0.00 on both is one for which KPI 18 was already exact.
     *
     * **The Mighty crossings are the reason this is not a footnote.** A unit is Mighty at
     * 5+ Might (708) and *becomes* Mighty the moment it crosses from below (709), and corpus
     * cards trigger on the crossing — the Fiora legend channels a rune off it. So a unit at
     * 4 Might with Assault 1 is a Mighty unit on the turns it attacks, and no printed value
     * says so. `becomesMightyAttacking` counts exactly those copies: printed under the
     * threshold, over it once the keyword applies.
     *
     * The three keywords that do not touch Might are reported as counts in `byKeyword`, never
     * folded into it: Tank (815.1.b) and Backline (826.3) reorder damage assignment, Deflect
     * (809.1.c) taxes the opponent for targeting. They change who dies, not how much Might is
     * on the table, and summing them into a Might figure would invent a currency.
     *
     * **What it is not.** Everything here is a printed characteristic. Assault and Shield are
     * also handed out by spells at instant speed (807.2, 814.2 both describe summing granted
     * instances) and that is board state, not composition — the same line KPI 18 draws. And
     * as there, the numbers are about single cards, never a chosen board.
     *
     * `astCoverage` is the honest gap marker: a unit whose AST was never generated reads as
     * carrying no keyword, which under-counts and never over-counts.
     *
     * @return array{
     *     unitCopies: int,
     *     printedMight: int,
     *     assaultCopies: int,
     *     shieldCopies: int,
     *     attackMight: int,
     *     defenceMight: int,
     *     attackUplift: float,
     *     defenceUplift: float,
     *     mightyCopies: int,
     *     becomesMightyAttacking: int,
     *     becomesMightyDefending: int,
     *     byKeyword: array<string, array{copies: int, cards: int, value: int}>,
     *     astCoverage: array{cards: int, withAst: int},
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         reachableMight: int,
     *         reachableAttackMight: int,
     *         uplift: int
     *     }>
     * }
     */
    public function combatModifiers(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $units = array_map($this->withCombatKeywords(...), $this->units($composition, $window));

        $totals = $this->combatTotals($units);
        $printed = $totals['printedMight'];

        return [
            'unitCopies' => $totals['unitCopies'],
            'printedMight' => $printed,
            'assaultCopies' => $totals['assaultCopies'],
            'shieldCopies' => $totals['shieldCopies'],
            'attackMight' => $printed + $totals['assaultMight'],
            'defenceMight' => $printed + $totals['shieldMight'],
            'attackUplift' => $window->round($printed > 0 ? $totals['assaultMight'] / $printed : 0.0),
            'defenceUplift' => $window->round($printed > 0 ? $totals['shieldMight'] / $printed : 0.0),
            'mightyCopies' => $totals['mightyCopies'],
            'becomesMightyAttacking' => $totals['becomesMightyAttacking'],
            'becomesMightyDefending' => $totals['becomesMightyDefending'],
            'byKeyword' => $totals['byKeyword'],
            'astCoverage' => ['cards' => count($units), 'withAst' => $totals['withAst']],
            'byTurn' => $this->combatByTurn($units, $window),
        ];
    }

    /**
     * One unit row, plus what its AST says about how it fights.
     *
     * @param array{might: int, cost: int, copies: int, card: CardRiftbound} $unit
     *
     * @return array{
     *     might: int, cost: int, copies: int, assault: int, shield: int,
     *     keywords: array<string, int>, astAvailable: bool
     * }
     */
    private function withCombatKeywords(array $unit): array
    {
        $profile = $this->recursionProfiler->profile($unit['card']);

        $keywords = [];
        foreach (self::COMBAT_KEYWORDS as $keywordId) {
            $value = $profile->keywordValue($keywordId);
            if ($value > 0) {
                $keywords[$keywordId] = $value;
            }
        }

        return [
            'might' => $unit['might'],
            'cost' => $unit['cost'],
            'copies' => $unit['copies'],
            'assault' => $profile->keywordValue(self::ASSAULT),
            'shield' => $profile->keywordValue(self::SHIELD),
            'keywords' => $keywords,
            'astAvailable' => $profile->astAvailable,
        ];
    }

    /**
     * @param list<array{
     *     might: int, cost: int, copies: int, assault: int, shield: int,
     *     keywords: array<string, int>, astAvailable: bool
     * }> $units
     *
     * @return array{
     *     unitCopies: int, printedMight: int, assaultMight: int, shieldMight: int,
     *     assaultCopies: int, shieldCopies: int, mightyCopies: int,
     *     becomesMightyAttacking: int, becomesMightyDefending: int, withAst: int,
     *     byKeyword: array<string, array{copies: int, cards: int, value: int}>
     * }
     */
    private function combatTotals(array $units): array
    {
        $t = array_fill_keys([
            'unitCopies', 'printedMight', 'assaultMight', 'shieldMight', 'assaultCopies',
            'shieldCopies', 'mightyCopies', 'becomesMightyAttacking', 'becomesMightyDefending',
            'withAst',
        ], 0);
        $byKeyword = [];

        foreach ($units as $unit) {
            $copies = $unit['copies'];
            $t['unitCopies'] += $copies;
            $t['printedMight'] += $unit['might'] * $copies;
            $t['assaultMight'] += $unit['assault'] * $copies;
            $t['shieldMight'] += $unit['shield'] * $copies;
            $t['assaultCopies'] += $unit['assault'] > 0 ? $copies : 0;
            $t['shieldCopies'] += $unit['shield'] > 0 ? $copies : 0;
            $t['withAst'] += $unit['astAvailable'] ? 1 : 0;

            // Rule 709: only a unit printed *below* the threshold can become Mighty.
            $mighty = $unit['might'] >= self::MIGHTY_THRESHOLD;
            $t['mightyCopies'] += $mighty ? $copies : 0;
            $crossings = [self::ASSAULT => 'becomesMightyAttacking', self::SHIELD => 'becomesMightyDefending'];
            foreach ($crossings as $kw => $key) {
                $crosses = !$mighty && $unit['might'] + $unit[$kw] >= self::MIGHTY_THRESHOLD;
                $t[$key] += $crosses ? $copies : 0;
            }

            foreach ($unit['keywords'] as $keywordId => $value) {
                $seen = $byKeyword[$keywordId] ?? ['copies' => 0, 'cards' => 0, 'value' => 0];
                $byKeyword[$keywordId] = [
                    'copies' => $seen['copies'] + $copies,
                    'cards' => $seen['cards'] + 1,
                    'value' => $seen['value'] + $value * $copies,
                ];
            }
        }

        ksort($byKeyword);

        return [...$t, 'byKeyword' => $byKeyword];
    }

    /**
     * The same threshold KPI 18 reports, read once neutrally and once as an attacker — so the
     * turn where Assault buys a real reach is visible rather than inferred.
     *
     * @param list<array{
     *     might: int, cost: int, copies: int, assault: int, shield: int,
     *     keywords: array<string, int>, astAvailable: bool
     * }> $units
     *
     * @return array<int, array{
     *     runesInPlay: int, reachableMight: int, reachableAttackMight: int, uplift: int
     * }>
     */
    private function combatByTurn(array $units, RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $runesInPlay = $window->runesChannelled($turn);
            $printed = 0;
            $attacking = 0;

            foreach ($units as $unit) {
                if ($unit['cost'] > $runesInPlay) {
                    continue;
                }

                $printed = max($printed, $unit['might']);
                $attacking = max($attacking, $unit['might'] + $unit['assault']);
            }

            $byTurn[$turn] = [
                'runesInPlay' => $runesInPlay,
                'reachableMight' => $printed,
                'reachableAttackMight' => $attacking,
                'uplift' => $attacking - $printed,
            ];
        }

        return $byTurn;
    }

    /**
     * KPI 23 — what the deck can take *off* the opponent's board.
     *
     * The third side of a triangle whose other two already existed: `boardPressure()` says
     * what the deck can put in front of a battlefield, `interactionSpeed()` says when it may
     * act, and nothing said **what it can actually do**. A deck with no answer loses every
     * battlefield the opponent commits to first, whatever its own Might curve says.
     *
     * The set is three effects — `kill`, `deal_damage`, `stun` — and both exclusions were
     * measured rather than assumed; `RiftboundRecursionProfiler::collectRemoval()` carries
     * the numbers. `banish` looks like the strongest removal in the game and is a false
     * friend: twelve of the thirteen corpus cards carrying it banish themselves, dig their
     * own deck or clear their own trash. `counter` is a genuine answer to a *spell* rather
     * than to a body, and every card carrying one is already an open card of KPI 20 — it is
     * reported here as `counterCopies` purely as a pointer across.
     *
     * **`unconditional` is the number to read.** It counts copies whose removal resolves as
     * soon as the card is played — a `spell_effect` with no condition, the same discriminator
     * `drawPotential()` uses. The rest sit behind a trigger ("when I conquer, kill a gear") or
     * an activation cost, and how many of those fire by turn 3 is a strategic assumption this
     * layer never makes.
     *
     * `byTurn` crosses the two questions no single payload answered: is an answer in hand,
     * and can this turn pay for it. As in KPI 20, `payable` is the pair and `inHand` the
     * ceiling; colour is left to `playability()`, a set of cards having no single Domain.
     *
     * **Known imprecision, and its size.** A handful of `kill` nodes name the card itself
     * rather than an enemy — `Zhonya's Hourglass` kills itself to save a friendly unit — and
     * nothing in the artifact separates that from `Solari Chief` killing a bound enemy
     * target. The count is therefore an upper bound, by at most a few cards on the corpus.
     *
     * @return array{
     *     removalCopies: int,
     *     unconditionalCopies: int,
     *     conditionalCopies: int,
     *     removalShare: float,
     *     counterCopies: int,
     *     byEffect: array<string, array{copies: int, cards: int}>,
     *     astCoverage: array{cards: int, withAst: int},
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         affordableCopies: int,
     *         inHand: float,
     *         payable: float
     *     }>
     * }
     */
    public function removalDensity(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $answers = $this->answers($composition, $window);

        $copies = 0;
        $unconditional = 0;
        $byEffect = [];
        foreach ($answers['cards'] as $card) {
            $copies += $card['copies'];
            $unconditional += $card['unconditional'] ? $card['copies'] : 0;

            foreach ($card['effects'] as $effectId) {
                $seen = $byEffect[$effectId] ?? ['copies' => 0, 'cards' => 0];
                $byEffect[$effectId] = [
                    'copies' => $seen['copies'] + $card['copies'],
                    'cards' => $seen['cards'] + 1,
                ];
            }
        }

        ksort($byEffect);

        return [
            'removalCopies' => $copies,
            'unconditionalCopies' => $unconditional,
            'conditionalCopies' => $copies - $unconditional,
            'removalShare' => $window->round(
                $window->mainDeckSize > 0 ? $copies / $window->mainDeckSize : 0.0,
            ),
            'counterCopies' => $answers['counterCopies'],
            'byEffect' => $byEffect,
            'astCoverage' => ['cards' => $answers['cardsRead'], 'withAst' => $answers['withAst']],
            'byTurn' => $this->removalByTurn($answers['cards'], $copies, $window),
        ];
    }

    /**
     * KPI 24 — the bodies that are never drawn.
     *
     * `boardPressure()` sums the Might of main deck *cards*, which is every body the deck has
     * — except the ones it makes. A token is in no pile, so no hypergeometric law reaches it
     * and the whole draw family is blind to it by construction; 92 corpus cards create one.
     * A deck whose engine makes a 1-Might unit every turn reads as having none of them.
     *
     * The reading that matters is **`guaranteedTokens`**: tokens created by a `spell_effect`
     * with no condition, i.e. by playing the card and nothing more. Everything else is
     * `conditionalTokens` and is reported beside it rather than added in, because a token
     * behind "when I conquer" is a token that may never exist — the same line
     * `drawPotential()` and `removalDensity()` draw.
     *
     * `tokenMight` sums only the tokens that print one: 39 of the 94 in the corpus are gear
     * or have no body, and defaulting them to 0 would drag down an average they do not belong
     * in. `entersReadyTokens` is kept apart because a token entering ready can hold a
     * battlefield the turn it appears, which is a tempo difference no Might figure shows.
     *
     * **What it is not.** It counts what one copy of one card creates when it resolves once.
     * Repeatable engines — the Viktor legend makes a Recruit every turn its ability is paid —
     * are bounded by turns and payments, which is a decision, not a composition. Read this
     * beside `legendProfile()`'s `engineFromTurn` rather than instead of it.
     *
     * @return array{
     *     tokenCards: int,
     *     tokenCopies: int,
     *     guaranteedTokens: int,
     *     conditionalTokens: int,
     *     tokenMight: int,
     *     bodiedTokens: int,
     *     entersReadyTokens: int,
     *     byMight: array<int, int>,
     *     printedMight: int,
     *     mightUplift: float
     * }
     */
    public function tokenPressure(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $printedMight = 0;
        foreach ($this->units($composition, $window) as $unit) {
            $printedMight += $unit['might'] * $unit['copies'];
        }

        $totals = $this->tokenTotals($composition, $window);

        return [
            'tokenCards' => $totals['cards'],
            'tokenCopies' => $totals['copies'],
            'guaranteedTokens' => $totals['guaranteed'],
            'conditionalTokens' => $totals['conditional'],
            'tokenMight' => $totals['might'],
            'bodiedTokens' => $totals['bodied'],
            'entersReadyTokens' => $totals['entersReady'],
            'byMight' => $totals['byMight'],
            // Restated so the uplift below is readable without opening `boardPressure()`.
            'printedMight' => $printedMight,
            'mightUplift' => $window->round(
                $printedMight > 0 ? $totals['might'] / $printedMight : 0.0,
            ),
        ];
    }

    /**
     * Main deck cards carrying at least one enemy-facing removal effect.
     *
     * @return array{
     *     cards: list<array{copies: int, cost: int, effects: list<string>, unconditional: bool}>,
     *     counterCopies: int,
     *     cardsRead: int,
     *     withAst: int
     * }
     */
    private function answers(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $cards = [];
        $counterCopies = 0;
        $cardsRead = 0;
        $withAst = 0;

        foreach ($window->targetCards($composition) as $entry) {
            ++$cardsRead;
            $profile = $this->recursionProfiler->profile($entry['card']);
            $withAst += $profile->astAvailable ? 1 : 0;
            $counterCopies += $profile->counters > 0 ? $entry['quantity'] : 0;

            if ($profile->removal === []) {
                continue;
            }

            $effects = [];
            $unconditional = false;
            foreach ($profile->removal as $effect) {
                $effects[] = $effect['effectId'];
                $unconditional = $unconditional || !$effect['conditional'];
            }

            $cards[] = [
                'copies' => $entry['quantity'],
                'cost' => $entry['card']->getConvertedCost(),
                'effects' => array_values(array_unique($effects)),
                'unconditional' => $unconditional,
            ];
        }

        return [
            'cards' => $cards,
            'counterCopies' => $counterCopies,
            'cardsRead' => $cardsRead,
            'withAst' => $withAst,
        ];
    }

    /**
     * @param list<array{copies: int, cost: int, effects: list<string>, unconditional: bool}> $cards
     *
     * @return array<int, array{
     *     runesInPlay: int, affordableCopies: int, inHand: float, payable: float
     * }>
     */
    private function removalByTurn(array $cards, int $copies, RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $runesInPlay = $window->runesChannelled($turn);
            $seen = $window->cardsSeen($turn);

            $affordable = 0;
            foreach ($cards as $card) {
                $affordable += $card['cost'] <= $runesInPlay ? $card['copies'] : 0;
            }

            $byTurn[$turn] = [
                'runesInPlay' => $runesInPlay,
                'affordableCopies' => $affordable,
                'inHand' => $window->round(
                    $this->hypergeometric->atLeastOne($window->mainDeckSize, $copies, $seen),
                ),
                'payable' => $window->round(
                    $this->hypergeometric->atLeastOne($window->mainDeckSize, $affordable, $seen),
                ),
            ];
        }

        return $byTurn;
    }

    /**
     * @return array{
     *     cards: int, copies: int, guaranteed: int, conditional: int, might: int,
     *     bodied: int, entersReady: int, byMight: array<int, int>
     * }
     */
    private function tokenTotals(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $t = array_fill_keys(
            ['cards', 'copies', 'guaranteed', 'conditional', 'might', 'bodied', 'entersReady'],
            0,
        );
        $byMight = [];

        foreach ($window->targetCards($composition) as $entry) {
            $tokens = $this->recursionProfiler->profile($entry['card'])->tokens;
            if ($tokens === []) {
                continue;
            }

            $copies = $entry['quantity'];
            ++$t['cards'];

            foreach ($tokens as $token) {
                $t['copies'] += $copies;
                $t[$token['conditional'] ? 'conditional' : 'guaranteed'] += $copies;
                $t['entersReady'] += $token['entersReady'] ? $copies : 0;

                if ($token['might'] === null) {
                    continue;
                }

                $t['bodied'] += $copies;
                $t['might'] += $token['might'] * $copies;
                $byMight[$token['might']] = ($byMight[$token['might']] ?? 0) + $copies;
            }
        }

        ksort($byMight);

        return [...$t, 'byMight' => $byMight];
    }

    /**
     * Main deck cards printing a Might, with the runes each demands. The card travels with
     * the row because KPI 21 has to reach its AST; KPI 18 never looks at it.
     *
     * @return list<array{might: int, cost: int, copies: int, card: CardRiftbound}>
     */
    private function units(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $units = [];
        foreach ($window->targetCards($composition) as $entry) {
            $might = $entry['card']->getMight();
            if ($might === null) {
                continue;
            }

            $units[] = [
                'might' => $might,
                'cost' => $entry['card']->getConvertedCost(),
                'copies' => $entry['quantity'],
                'card' => $entry['card'],
            ];
        }

        return $units;
    }

    /**
     * @param list<array{might: int, cost: int, copies: int, card: CardRiftbound}> $units
     *
     * @return array<int, array{
     *     runesInPlay: int,
     *     reachableMight: int,
     *     bestRatio: float,
     *     expectedMightInHand: float
     * }>
     */
    private function pressureByTurn(array $units, int $totalMight, RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $runesInPlay = $window->runesChannelled($turn);
            $reachable = 0;
            $ratio = 0.0;

            foreach ($units as $unit) {
                if ($unit['cost'] > $runesInPlay) {
                    continue;
                }

                $reachable = max($reachable, $unit['might']);
                // A 0-cost unit is free Might, so its ratio is its Might rather than a
                // division by zero — the ranking it produces is the honest one.
                $ratio = max($ratio, $unit['cost'] > 0 ? $unit['might'] / $unit['cost'] : (float) $unit['might']);
            }

            $seen = min($window->cardsSeen($turn), $window->mainDeckSize);

            $byTurn[$turn] = [
                'runesInPlay' => $runesInPlay,
                'reachableMight' => $reachable,
                'bestRatio' => $window->round($ratio),
                'expectedMightInHand' => $window->round(
                    $window->mainDeckSize > 0 ? $totalMight * $seen / $window->mainDeckSize : 0.0,
                ),
            ];
        }

        return $byTurn;
    }

    /**
     * First analysed turn whose runes cover that card, or `null` when the window never does.
     */
    private function firstTurnAffording(?CardRiftbound $card, RiftboundAnalysisWindow $window): ?int
    {
        if ($card === null) {
            return null;
        }

        foreach ($window->turns as $turn) {
            if ($card->getConvertedCost() <= $window->runesChannelled($turn)) {
                return $turn;
            }
        }

        return null;
    }
}
