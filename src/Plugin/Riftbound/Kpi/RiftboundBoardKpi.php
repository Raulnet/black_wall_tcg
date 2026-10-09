<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardProfile;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;

/**
 * The KPI that read the **board** rather than the hand: what the deck can put in front of a
 * Battlefield, and which Battlefield it will be.
 *
 * Every other family answers a question about resources — what is drawn, what can be paid
 * for, how fast. None of them touches the thing the game is actually won with. Points are
 * scored by **conquering or holding Battlefields** (rules 470-473), the Victory Score is 8
 * (487.3), and who controls a Battlefield is settled on summed **Might** (467.2.a-b). So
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
 *
 * KPI 26 is the one that reads **all four sections at once** — main deck, Chosen Champion,
 * Champion Legend and Battlefields — and it belongs here for the same reason as the rest: it
 * measures the way the game ends. Every other KPI of this class assumes points come from
 * standing on a Battlefield; that one measures the cards that score without doing so, which
 * is the same question read from the other side.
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
     * 420.1.a), the same free play `comboProbabilities()` and `screwRisk()` already account
     * for. `guaranteedFromTurn` is the first analysed turn its cost is covered, or `null`
     * when the window never gets there.
     *
     * **What it is not.** Combat sums the Might of *all* units at a Battlefield (467.2.a), so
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
     * never enters a hand, which is why it stayed invisible — but rule 487.5 makes it a
     * genuine random draw all the same: **a player brings three Battlefields and one is
     * selected at random during setup**, the other two removed for the game (487.4.a). Two
     * end up in the Battlefield Zone in a Duel (487.4), one from each player.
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
     * **`inPlay` is a setup count, not a constant, and the main deck can change it.** Rule
     * 487.4 puts two Battlefields on the table in a Duel, which is what the parameter says —
     * but `Baron Nashor` adds the Baron Pit **token** to the board as it is played, and that
     * is a third one. Points are scored one per Battlefield held per turn (471.2), so a deck
     * that can add a Battlefield can score on a table the rules never set up; reading `inPlay`
     * as the whole answer would miss it entirely. `tokenBattlefields` counts those copies, and
     * `maxInPlay` is what the table can reach once they resolve.
     *
     * `replacementBattlefields` is the other half, and it moves no count: `Green Father` swaps
     * the Battlefield just scored for a Brush token. The *number* is unchanged, the ability on
     * the table is not — so a KPI announcing "the Battlefield this deck will play with" must
     * not read as certain when the deck can swap it mid-game. Six corpus cards between the two,
     * and no KPI saw either shape before.
     *
     * **Both are looked for in every section, not in the main deck.** `Green Father` is a
     * Champion Legend: it never leaves its zone (174.2), is never drawn, and acts all game.
     * A scan of the drawn pile alone answered `0` on a deck built around it — the same
     * wrong-population mistake `tokenPressure()` made with the Baron Pit, one layer up.
     * `guaranteedMaker` says the maker is one of those, because "one copy in forty" and
     * "always on the table" are not the same claim.
     *
     * @return array{
     *     provided: int,
     *     selected: int,
     *     inPlay: int,
     *     maxInPlay: int,
     *     tokenBattlefields: int,
     *     replacementBattlefields: int,
     *     guaranteedMaker: bool,
     *     certain: bool,
     *     astCoverage: array{cards: int, withAst: int},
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

        $makers = $this->battlefieldMakers($composition, $window);
        $inPlay = (int) $window->parameters['battlefieldsInPlay'];

        return [
            'provided' => $provided,
            // Rule 487.5: exactly one of the three reaches the table, whatever the count.
            'selected' => $provided > 0 ? 1 : 0,
            'inPlay' => $inPlay,
            // One added Battlefield, however many copies can add it: `Baron Nashor` adds the
            // Baron Pit "if it's not there already", so copies are redundancy, not a fourth
            // Battlefield. A card adding an unconditional one would need this reread.
            'maxInPlay' => $inPlay + ($makers['added'] > 0 ? 1 : 0),
            'tokenBattlefields' => $makers['added'],
            'replacementBattlefields' => $makers['replaced'],
            // True when a maker sits outside the drawn pile — a Legend or the Chosen Champion,
            // neither of which is ever drawn (174.2, 103.3.a.1). `Green Father` is exactly
            // that, and a count alone would read it as one copy among forty.
            'guaranteedMaker' => $makers['guaranteed'],
            'certain' => count($byCard) === 1 && $makers['replaced'] === 0,
            'astCoverage' => ['cards' => $makers['cardsRead'], 'withAst' => $makers['withAst']],
            'byCard' => $byCard,
        ];
    }

    /**
     * Main deck copies that add a Battlefield to the board, or replace one with a token.
     *
     * @return array{added: int, replaced: int, cardsRead: int, withAst: int}
     */
    private function battlefieldMakers(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $totals = ['added' => 0, 'replaced' => 0, 'guaranteed' => false, 'cardsRead' => 0, 'withAst' => 0];

        foreach ($this->sectionedCards($composition, $window) as $section => $pile) {
            foreach ($pile as $entry) {
                ++$totals['cardsRead'];
                $profile = $this->recursionProfiler->profile($entry['card']);
                $totals['withAst'] += $profile->astAvailable ? 1 : 0;

                $makes = false;
                foreach (['added', 'replaced'] as $kind) {
                    $makes = $makes || $profile->battlefieldTokens[$kind] > 0;
                    $totals[$kind] += $profile->battlefieldTokens[$kind] > 0 ? $entry['quantity'] : 0;
                }

                $totals['guaranteed'] = $totals['guaranteed'] || ($makes && $section !== 'main');
            }
        }

        return $totals;
    }

    /**
     * Every section that can hold a card doing something, keyed by section.
     *
     * Written once because reading only the main deck is the mistake this class has now made
     * twice: `Green Father` is a **Champion Legend** that swaps the Battlefield it just
     * scored, and a KPI scanning the drawn pile alone reports zero on the very card a deck is
     * built around. The Legend never leaves its zone (174.2) and the Chosen Champion starts
     * outside the deck (103.3.a.1) — neither is ever drawn, and both act all game.
     *
     * The main deck goes through `targetCards()` so a caller restricting the analysis to a few
     * cards still restricts this; the other sections hold one pile each and are read whole.
     *
     * @return array<string, array<string, array{card: CardRiftbound, quantity: int}>>
     */
    private function sectionedCards(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $piles = ['main' => $window->targetCards($composition), 'battlefield' => $composition->battlefields];

        foreach (['champion' => $composition->chosenChampion, 'legend' => $composition->championLegend] as $s => $c) {
            $piles[$s] = $c === null ? [] : [(string) $c->getOriginId() => ['card' => $c, 'quantity' => 1]];
        }

        return $piles;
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
     * **What it is not.** Every *Might* figure here is a printed characteristic. Assault and
     * Shield are also handed out by spells at instant speed (807.2, 814.2 both describe
     * summing granted instances), and the Might that results from one is board state, not
     * composition — the same line KPI 18 draws. Nothing granted is folded into `attackMight`
     * or `defenceMight`, and that has not changed.
     *
     * **What `grantingCopies` adds, and why it is not the same claim.** *How many copies of a
     * granter the deck contains* is composition, exactly as much as how many print the
     * keyword — the board-state argument rules out the effect, never the count. It is
     * therefore a separate field, never summed with the Might, which is the shape
     * `limits.md` settled on for `Empower` before anything was built for it.
     *
     * The reason it exists is a measurement: **89 corpus cards of 1 180 grant a keyword**, and
     * for Assault that is 25 against the 29 that print it. A deck whose entire combat plan is
     * granted — a Legend handing out `[Assault 2]` every turn, a unit paying to hand out
     * another — read as `assaultCopies: 0`, `mightyCopies: 0`, which is true of its printed
     * characteristics and false of the deck. Priced at zero for as long as nobody counted.
     *
     * **Its population is wider than the rest of this payload, on purpose.** Everything else
     * here is about units; a granter is as often a spell, and Tank is granted by 6 cards and
     * by none to itself. So it reads the whole main deck and carries its own `astCoverage`
     * rather than borrowing the units' one. What it does *not* read is the Legend, whose
     * grant has no draw variance at all — that one belongs to
     * [KPI 22](../document/deck-analyse/kpi-permission.md#kpi-22), beside the rest of what
     * the Legend guarantees.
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
     *     grantingCopies: array{
     *         copies: int,
     *         toOthers: int,
     *         byKeyword: array<string, array{copies: int, cards: int, toOthers: int}>,
     *         astCoverage: array{cards: int, withAst: int}
     *     },
     *     modifierCopies: array{
     *         copies: int,
     *         increaseCopies: int,
     *         decreaseCopies: int,
     *         permanentCopies: int,
     *         scaledCards: int,
     *         byScope: array{self: int, board: int, target: int},
     *         championCards: int,
     *         battlefieldCards: int,
     *         astCoverage: array{cards: int, withAst: int}
     *     },
     *     equipment: array{copies: int, cards: int, bonusTotal: int, byBonus: array<int, int>},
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
            'grantingCopies' => $this->grantingCopies($composition, $window),
            'modifierCopies' => $this->modifierCopies($composition, $window),
            'equipment' => $this->equipmentBonus($composition, $window),
            'astCoverage' => ['cards' => count($units), 'withAst' => $totals['withAst']],
            'byTurn' => $this->combatByTurn($units, $window),
        ];
    }

    /**
     * La quatrième famille de modificateurs de Might, et la seule **imprimée** : le Might Bonus
     * des Equipment (règle 137).
     *
     * Les trois autres facettes de ce KPI lisent du texte — deux mots-clefs (`assault`, `shield`),
     * des octrois, des nœuds `increase`/`decrease` de l'artefact. Celle-ci lit un nombre sur le
     * carton, comme le [KPI 18](../document/deck-analyse/kpi-board.md#kpi-18) lit `might` : la
     * 137.1 le met « *in their lower right corner, expressed as an operator plus an integer* », et
     * la 137.3 dit ce qu'il fait — il « *modulates the Might of the card to which the card that
     * has the Might Bonus is Attached* ».
     *
     * **Il ne s'additionne PAS au Might imprimé du 18, et c'est le point entier de cette facette.**
     * La 435.1.d module le **Top-Most Card**, donc un bonus se *porte* et ne se *pose* jamais : il
     * lui faut un corps. Un deck sans unité imprimée n'a rien à moduler — `Azir Emperor Of The
     * Sands Germany Rocklho` en est le cas extrême du corpus, `unitCopies` **1** pour
     * **16 exemplaires** d'Equipment totalisant **+19**. Les sommer aurait annoncé un total de
     * Might que ce deck ne peut atteindre qu'en fabriquant des tokens, ce que le
     * [KPI 24](../document/deck-analyse/kpi-board.md#kpi-24) compte ailleurs et à sa façon. Le KPI
     * **compte**, il n'estime pas — même doctrine que `grantingCopies` juste au-dessus.
     *
     * `byBonus` est la distribution et non une moyenne, pour la raison qui vaut partout ici : trois
     * `+1` et un `+3` ne se jouent pas comme six `+0` et un `+6`. Et `+0` y figure comme une
     * valeur (137.2 : « *can be +0* »), jamais comme une absence — `Eye of the Herald` n'est pas
     * une carte sans bonus, c'est une carte dont le bonus vaut zéro.
     *
     * La population est le **main deck**, comme le reste de ce KPI : c'est la seule qu'une pioche
     * interroge (`limits.md#decisions`).
     *
     * @return array{copies: int, cards: int, bonusTotal: int, byBonus: array<int, int>}
     */
    private function equipmentBonus(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $copies = 0;
        $cards = 0;
        $bonusTotal = 0;
        $byBonus = [];

        foreach ($window->targetCards($composition) as $entry) {
            $bonus = $entry['card']->getMightBonus();
            if ($bonus === null) {
                continue;
            }

            $quantity = $entry['quantity'];
            $copies += $quantity;
            ++$cards;
            $bonusTotal += $bonus * $quantity;
            $byBonus[$bonus] = ($byBonus[$bonus] ?? 0) + $quantity;
        }

        ksort($byBonus);

        return [
            'copies' => $copies,
            'cards' => $cards,
            'bonusTotal' => $bonusTotal,
            'byBonus' => $byBonus,
        ];
    }

    /**
     * The main-deck copies that hand a combat keyword to something, split by keyword and by
     * whether the target is the granter itself.
     *
     * `toSelf` is carried through because the two are different facts about a deck: a unit
     * that conditionally gives *itself* Assault is nearly a printed keyword with a clause,
     * while one that gives it to a chosen friend is a service the rest of the deck can use.
     * 59 of the corpus's 109 grants point at `self`, so collapsing them would let a wall of
     * self-buffs read as a support engine.
     *
     * Only `COMBAT_KEYWORDS` are counted, the same five this KPI reports on elsewhere —
     * `Flow` and `Accelerate` are also granted by corpus cards, but they are play permissions
     * and belong to whichever KPI reads those, not to a combat reading.
     *
     * @return array{
     *     copies: int,
     *     toOthers: int,
     *     byKeyword: array<string, array{copies: int, cards: int, toOthers: int}>,
     *     astCoverage: array{cards: int, withAst: int}
     * }
     */
    private function grantingCopies(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $cards = $window->targetCards($composition);
        $copies = 0;
        $toOthers = 0;
        $byKeyword = [];
        $withAst = 0;

        foreach ($cards as $entry) {
            $profile = $this->recursionProfiler->profile($entry['card']);
            $withAst += $profile->astAvailable ? 1 : 0;

            $granted = array_intersect($profile->grantedKeywordIds(), self::COMBAT_KEYWORDS);
            if ($granted === []) {
                continue;
            }

            $quantity = $entry['quantity'];
            $others = array_intersect($profile->grantedKeywordIds(true), self::COMBAT_KEYWORDS);

            $copies += $quantity;
            $toOthers += $others === [] ? 0 : $quantity;

            foreach ($granted as $keywordId) {
                $seen = $byKeyword[$keywordId] ?? ['copies' => 0, 'cards' => 0, 'toOthers' => 0];
                $byKeyword[$keywordId] = [
                    'copies' => $seen['copies'] + $quantity,
                    'cards' => $seen['cards'] + 1,
                    'toOthers' => $seen['toOthers']
                        + (in_array($keywordId, $others, true) ? $quantity : 0),
                ];
            }
        }

        ksort($byKeyword);

        return [
            'copies' => $copies,
            'toOthers' => $toOthers,
            'byKeyword' => $byKeyword,
            'astCoverage' => ['cards' => count($cards), 'withAst' => $withAst],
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
            'byTurn' => $this->inHandByTurn($answers['cards'], $copies, $window),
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
            // Deux champs qui disent ce que les autres ne peuvent pas dire, et jamais sommés
            // avec eux : les jetons dont seul le plateau connaît le Might (un Reflection
            // **copie** une unité), et les faiseurs qu'aucune main n'a à trouver — Legend et
            // Chosen Champion.
            'scaledTokens' => $totals['scaled'],
            'alwaysAvailableTokenCards' => $totals['alwaysAvailableCards'],
            'byMight' => $totals['byMight'],
            // Restated so the uplift below is readable without opening `boardPressure()`.
            'printedMight' => $printedMight,
            'mightUplift' => $window->round(
                $printedMight > 0 ? $totals['might'] / $printedMight : 0.0,
            ),
        ];
    }

    /**
     * KPI 26 — the points the deck scores **without conquering or holding**.
     *
     * The game is won at 8 Victory Score (rule 194.3) and points normally come from taking or
     * keeping a Battlefield (471.2) — which is what KPI 18 and 19 measure, and what every
     * other KPI of this class ultimately serves. But 22 corpus cards score a point *directly*,
     * and until this KPI nothing read them: the one route to victory that does not go through
     * a body standing on a Battlefield was invisible to an analysis of 25 KPI.
     *
     * **`offBattlefieldCopies` is the number to read.** A point behind "when I conquer"
     * (Tryndamere, Nasus, Swain) is a bonus on the normal route, not an alternative to it —
     * the Battlefield still has to be taken. A point behind an activated cost (`Renata Glasc`
     * pays 4 Energy, 4 Mind runes and exhausts), a Phase starting (`Bottled Constellation`
     * kills three friendlies at the start of the Main Phase) or a movement (`Yasuo` on his
     * third move of a turn) is scored on an empty board if the resources are there. The split
     * is `RiftboundRecursionProfiler::BATTLEFIELD_BOUND_EVENTS`, grounded in the Scoring
     * events of the rules rather than in a reading of the card.
     *
     * **Three populations, three kinds of certainty**, and mixing them into one count would
     * be the sign error this KPI is most exposed to:
     *
     * - the **main deck** copies are drawn for, so they carry the usual `inHand` / `payable`
     *   pair — `byTurn` is about those and nothing else;
     * - the **Chosen Champion** and the **Champion Legend** are never drawn (103.3.a.1,
     *   174.2): their points are `guaranteedPoints`, the same free access `boardPressure()`
     *   reports as `guaranteedMight`;
     * - a **Battlefield** is a one-in-three draw at setup (487.5), so its points are weighted
     *   by that probability — `battlefieldPoints` is an expectation, not a count. Reading a
     *   Battlefield's ability as always present overstates the deck by a factor of three,
     *   which is the whole reason KPI 19 exists.
     *
     * `symmetricCards` counts the sources that score for **every** player (`The Arena's
     * Greatest`): they are excluded from every total above, because a point both players get
     * moves the clock without moving the race — but a deck that shortens the game for both is
     * saying something, so the count is reported rather than dropped.
     *
     * **`paidCards` is the difference the ability kind hides.** `Power Nexus` scores "when you
     * hold here" in the same words as `Ahri, Alluring` — and first demands 4 Power, every time.
     * 4 of the corpus's 24 sources sit behind a payment, and a point that must be bought is not
     * the point a total of "1" suggests. What it costs is left to the card: a Power, three
     * friendly units killed and an exhaust are not summable into one number, and inventing a
     * currency to compare them is the mistake `combatModifiers()` avoids around Tank.
     *
     * `winConditionCards` is kept strictly apart: `The Grand Plaza` and `Gutter Palace` end
     * the game outright on a board condition rather than on Victory Score, and adding an
     * outright win into a point total would invent a currency — the same line
     * `combatModifiers()` draws around Tank and Backline.
     *
     * **What it is not.** It counts what one resolution scores, never how often the trigger
     * fires: `Renata Glasc` scores 1 point *per activation*, and how many activations a game
     * affords is a play decision this layer never takes. It also says nothing about the extra
     * turns of `Time Warp` — an extra turn is an extra chance to hold, which converts to
     * points only through a board state. And a point **denied** is out of scope: one corpus
     * card (`ven-053-166`) replaces the opponent's first scores with a draw, which the AST
     * models as a replacement of the event rather than as a `gain_point`, so no count here
     * sees it.
     *
     * @return array{
     *     victoryScore: int,
     *     scoringCards: int,
     *     scoringCopies: int,
     *     offBattlefieldCopies: int,
     *     scoringShare: float,
     *     guaranteedPoints: int,
     *     battlefieldPoints: float,
     *     symmetricCards: int,
     *     winConditionCards: int,
     *     paidCards: int,
     *     byKind: array<string, int>,
     *     bySection: array<string, int>,
     *     byCard: array<string, array{
     *         name: string,
     *         section: string,
     *         copies: int,
     *         points: int,
     *         kind: string,
     *         battlefieldBound: bool,
     *         paid: bool,
     *         scope: string,
     *         probability: float|null
     *     }>,
     *     astCoverage: array{cards: int, withAst: int},
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         affordableCopies: int,
     *         inHand: float,
     *         payable: float
     *     }>
     * }
     */
    public function pointScoring(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $sources = $this->scoringSources($composition, $window);

        $totals = array_fill_keys(['copies', 'offBattlefield', 'symmetric', 'wins', 'paid'], 0);
        $byKind = [];
        $bySection = [];
        $guaranteed = 0;
        $battlefieldPoints = 0.0;
        $drawn = [];

        foreach ($sources['byCard'] as $card) {
            $bySection[$card['section']] = ($bySection[$card['section']] ?? 0) + $card['copies'];
            $totals['wins'] += $card['winConditions'];

            if ($card['scope'] === 'symmetric') {
                ++$totals['symmetric'];

                continue;
            }

            $byKind[$card['kind']] = ($byKind[$card['kind']] ?? 0) + $card['copies'];
            $totals['paid'] += $card['paid'] ? 1 : 0;

            match ($card['section']) {
                'main' => $drawn[] = $card,
                'battlefield' => $battlefieldPoints += $card['points'] * ($card['probability'] ?? 0.0),
                default => $guaranteed += $card['points'],
            };
        }

        foreach ($drawn as $card) {
            $totals['copies'] += $card['copies'];
            $totals['offBattlefield'] += $card['battlefieldBound'] ? 0 : $card['copies'];
        }

        ksort($byKind);
        ksort($bySection);

        return [
            'victoryScore' => (int) $window->parameters['victoryScore'],
            'scoringCards' => count($sources['byCard']),
            'scoringCopies' => $totals['copies'],
            'offBattlefieldCopies' => $totals['offBattlefield'],
            'scoringShare' => $window->round(
                $window->mainDeckSize > 0 ? $totals['copies'] / $window->mainDeckSize : 0.0,
            ),
            'guaranteedPoints' => $guaranteed,
            'battlefieldPoints' => $window->round($battlefieldPoints),
            'symmetricCards' => $totals['symmetric'],
            'winConditionCards' => $totals['wins'],
            'paidCards' => $totals['paid'],
            'byKind' => $byKind,
            'bySection' => $bySection,
            'byCard' => array_map(
                static fn (array $card): array => [
                    'name' => $card['name'],
                    'section' => $card['section'],
                    'copies' => $card['copies'],
                    'points' => $card['points'],
                    'kind' => $card['kind'],
                    'battlefieldBound' => $card['battlefieldBound'],
                    'paid' => $card['paid'],
                    'scope' => $card['scope'],
                    'probability' => $card['probability'],
                ],
                $sources['byCard'],
            ),
            'astCoverage' => ['cards' => $sources['cardsRead'], 'withAst' => $sources['withAst']],
            'byTurn' => $this->inHandByTurn($drawn, $totals['copies'], $window),
        ];
    }

    /**
     * Every card of the deck that scores, whichever section it sits in — the only KPI here
     * that reads all four, because a point is worth the same wherever it comes from while the
     * *certainty* of reaching it is not.
     *
     * A card is kept when it scores for its controller, for every player, or when it wins the
     * game outright. `probability` is the setup weight of rule 487.5 for a Battlefield and
     * `null` everywhere else — `null` rather than `1.0` so a reader cannot mistake a certainty
     * for a computed probability.
     *
     * @return array{
     *     byCard: array<string, array{
     *         name: string, section: string, copies: int, points: int, kind: string,
     *         battlefieldBound: bool, scope: string, probability: float|null,
     *         winConditions: int, cost: int
     *     }>,
     *     cardsRead: int,
     *     withAst: int
     * }
     */
    private function scoringSources(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $battlefields = 0;
        foreach ($composition->battlefields as $entry) {
            $battlefields += $entry['quantity'];
        }

        $piles = $this->sectionedCards($composition, $window);

        $byCard = [];
        $cardsRead = 0;
        $withAst = 0;

        foreach ($piles as $section => $pile) {
            foreach ($pile as $originId => $entry) {
                ++$cardsRead;
                $profile = $this->recursionProfiler->profile($entry['card']);
                $withAst += $profile->astAvailable ? 1 : 0;

                if ($profile->pointGains === [] && $profile->winConditions === 0) {
                    continue;
                }

                $byCard[(string) $originId] = [
                    ...$this->scoringShape($profile),
                    'name' => $window->cardName($entry['card'], (string) $originId),
                    'section' => $section,
                    'copies' => $entry['quantity'],
                    'winConditions' => $profile->winConditions,
                    'cost' => $entry['card']->getConvertedCost(),
                    'probability' => $section === 'battlefield' && $battlefields > 0
                        ? $window->round($entry['quantity'] / $battlefields)
                        : null,
                ];
            }
        }

        return ['byCard' => $byCard, 'cardsRead' => $cardsRead, 'withAst' => $withAst];
    }

    /**
     * The scoring facts of one card, collapsed to one row: the points it scores per
     * resolution, the ability kind that scores them, and whether a Battlefield is required.
     *
     * A card carrying several point sources — `Draven, Audacious` has two, one of which scores
     * for an *opponent* and is dropped by the profiler — takes the most permissive reading of
     * each axis: any source reachable off a Battlefield makes the card an off-Battlefield one.
     * A win-condition-only card (`The Grand Plaza`) scores no point and says so with `0`.
     *
     * @return array{points: int, kind: string, battlefieldBound: bool, scope: string, paid: bool}
     */
    private function scoringShape(RiftboundCardProfile $profile): array
    {
        // A card whose every source is symmetric scores nothing *for this player*; the rest of
        // the row then describes those symmetric sources, since they are all it has.
        $scope = $profile->pointGains !== [] && $profile->scoredPoints() === 0 ? 'symmetric' : 'self';

        $kinds = [];
        $bound = null;
        $paid = null;
        foreach ($profile->pointGains as $gain) {
            if ($gain['scope'] !== $scope) {
                continue;
            }

            $kinds[] = $gain['kind'];
            // "All of them", not "any of them": `paid` must mean "this card never gives the
            // point away", the stronger claim. A card with one free source is not a paid one.
            $bound = ($bound ?? true) && $gain['battlefieldBound'];
            $paid = ($paid ?? true) && $gain['paid'];
        }

        return [
            'points' => $profile->scoredPoints(),
            'kind' => $kinds === [] ? 'win_condition' : implode('+', array_values(array_unique($kinds))),
            'battlefieldBound' => $bound ?? false,
            'scope' => $scope,
            'paid' => $paid ?? false,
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

        // Le **Chosen Champion** est une réponse comme une autre : il est en Champion Zone dès
        // la mise en place (103.3.a.1) et jouable de là (108.3.d), donc son removal existe sans
        // qu'aucune main ait à le trouver. Il était ignoré parce que ce balayage ne lisait que
        // le main deck — `Teemo, Strategist` et `Vex, Apathetic` en portent un, et les deux
        // sortaient à zéro. Fusionné par identifiant : quand la liste tient aussi des copies de
        // ce nom, la copie de Champion Zone en est **une de plus**, pas une carte de plus.
        $piles = $window->targetCards($composition);
        $champion = $composition->chosenChampion;
        $championOriginId = $champion?->getOriginId();
        if ($champion !== null && $championOriginId !== null && $championOriginId !== '') {
            $piles[$championOriginId] = [
                'card' => $champion,
                'quantity' => ($piles[$championOriginId]['quantity'] ?? 0) + 1,
            ];
        }

        foreach ($piles as $entry) {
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
     * The two questions no single payload answered — is one of these cards in hand by turn T,
     * and can that turn pay for it — over any set of main deck rows carrying a cost and a copy
     * count. Shared by KPI 23 and KPI 26 so the pair keeps meaning the same thing in both:
     * `payable` is the joint reading and `inHand` its ceiling, colour left to `playability()`.
     *
     * @param list<array{copies: int, cost: int, ...}> $cards
     *
     * @return array<int, array{
     *     runesInPlay: int, affordableCopies: int, inHand: float, payable: float
     * }>
     */
    private function inHandByTurn(array $cards, int $copies, RiftboundAnalysisWindow $window): array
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
            ['cards', 'copies', 'guaranteed', 'conditional', 'might', 'bodied', 'entersReady',
                'scaled', 'alwaysAvailableCards'],
            0,
        );
        $byMight = [];

        foreach ($this->tokenSources($composition, $window) as $source) {
            $tokens = $this->recursionProfiler->profile($source['card'])->tokens;
            if ($tokens === []) {
                continue;
            }

            $copies = $source['quantity'];
            ++$t['cards'];
            $t['alwaysAvailableCards'] += $source['alwaysAvailable'] ? 1 : 0;

            foreach ($tokens as $token) {
                $t['copies'] += $copies;
                $t[$token['conditional'] ? 'conditional' : 'guaranteed'] += $copies;
                $t['entersReady'] += $token['entersReady'] ? $copies : 0;

                if ($token['might'] === null) {
                    // Un jeton dont le Might n'est pas imprimé — un Reflection **copie** une
                    // unité, donc seul le plateau le connaît. Il était silencieusement ignoré,
                    // ce qui le rendait indistinguable de l'absence de jeton ; il est compté à
                    // part, jamais dans `might`, exactement comme le `scaledCards` du KPI 13.
                    ++$t['scaled'];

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
     * Les cartes qui peuvent poser un jeton, et si chacune doit être **tirée** pour le faire.
     *
     * Le main deck n'est pas la seule source, et c'est un vrai deck qui l'a montré :
     * `Leblanc Tempo Primer` bâtit son plan sur son Champion Legend `Deceiver`, qui fabrique un
     * jeton Reflection à chaque conquête, pendant que ce KPI répondait `tokenCards: 2` — les
     * deux faiseurs du main deck, et rien d'autre.
     *
     * Le Legend est en zone Legend dès la mise en place (174.2) et le Chosen Champion en
     * Champion Zone (103.3.a.1), jouable de là (108.3.d). Leur moteur est donc actif **sans
     * qu'aucune main ait à le trouver**, ce que `alwaysAvailableCards` publie à part : un
     * faiseur de jetons qu'on doit piocher et un qui est là d'office ne répondent pas à la même
     * question, et les additionner effacerait la différence.
     *
     * Un Legend ne devient pas pour autant un corps : il ne quitte jamais sa zone. C'est
     * pourquoi il entre ici, où l'on compte ce qu'une carte **fabrique**, et pas dans le
     * [KPI 18](kpi-board.md#kpi-18), où l'on compte ce qu'elle **est**.
     *
     * **Les sources sont fusionnées par identifiant**, et il le faut : le Chosen Champion est
     * souvent aussi au main deck (103.3.a.1 l'autorise expressément, « a deck could include
     * Volibear as its Chosen Champion and still include 2 more copies »). Sa copie de Champion
     * Zone est un **exemplaire de plus**, pas une carte de plus — les compter comme deux
     * cartes ferait dire à `tokenCards` un nombre de cartes que le deck ne contient pas.
     *
     * @return list<array{card: CardRiftbound, quantity: int, alwaysAvailable: bool}>
     */
    private function tokenSources(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $sources = [];
        foreach ($window->targetCards($composition) as $originId => $entry) {
            $sources[(string) $originId] = [
                'card' => $entry['card'],
                'quantity' => $entry['quantity'],
                'alwaysAvailable' => false,
            ];
        }

        foreach ([$composition->championLegend, $composition->chosenChampion] as $card) {
            $originId = $card?->getOriginId();
            if ($card === null || $originId === null || $originId === '') {
                continue;
            }

            $sources[$originId] = [
                'card' => $card,
                'quantity' => ($sources[$originId]['quantity'] ?? 0) + 1,
                'alwaysAvailable' => true,
            ];
        }

        return array_values($sources);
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
     * The main-deck copies that move Might on a body — the half of the mechanic that no
     * printed value carries ([`roadmap.md#etape-8`](../document/deck-analyse/roadmap.md#etape-8)).
     *
     * **The measurement that made this an étape**: 198 corpus cards of 1 180 modify Might
     * through the artifact's `increase` / `decrease` operation, and **32 decks of 33** carry
     * one. `Vex Spiderlings` was the case that showed it — `meanMight` 1,0 and
     * `attackUplift` 0,000 for a deck of 23 `Spiderling` growing each other on a battlefield
     * that gives +1 to everyone. The reading described its printed characteristics exactly,
     * and its plan not at all.
     *
     * **Copies, never an amount, and here that is more than a convention.** `condition` is
     * lost on **three** corpus cards — `Crimson Pigeons` reads « +2 Might **while I'm attacking
     * with another unit** » and the artifact writes a permanent unconditional +2, so the card
     * sits at +0 most of the time (`RiftboundMightModifierFidelityTest` holds the list). A count
     * survives that defect: the card modifies Might whichever way the condition is written. A
     * sum would inherit it whole, which is why
     * [étape 9](../document/deck-analyse/roadmap.md#etape-9) blocks nothing here and blocks
     * everything that would add these numbers up.
     *
     * The three scopes are reported apart because they are three different facts:
     *
     * - `self` — the card grows itself, close to a printed keyword with a clause;
     * - `board` — an anthem. `Trifarian War Camp` says « units **here** », so its reach is one
     *   battlefield and never the whole deck: this counts the copies, it does not apply them;
     * - `target` — one chosen body, the combat trick.
     *
     * `decreaseCopies` is split from `increaseCopies` because they point in opposite
     * directions — 12 of the corpus's 30 decreases name an `enemy` target, which is closer to
     * removal than to a buff — and `scaledCards` marks an amount that is not a constant, the
     * same admission `scaledTokens` makes: counted, never estimated.
     *
     * @return array{
     *     copies: int,
     *     increaseCopies: int,
     *     decreaseCopies: int,
     *     permanentCopies: int,
     *     scaledCards: int,
     *     byScope: array{self: int, board: int, target: int},
     *     championCards: int,
     *     battlefieldCards: int,
     *     astCoverage: array{cards: int, withAst: int}
     * }
     */
    private function modifierCopies(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $piles = $this->sectionedCards($composition, $window);
        $cards = $piles['main'];
        $totals = array_fill_keys(
            ['copies', 'increaseCopies', 'decreaseCopies', 'permanentCopies', 'scaledCards', 'withAst'],
            0,
        );
        $byScope = ['self' => 0, 'board' => 0, 'target' => 0];

        foreach ($cards as $entry) {
            $profile = $this->recursionProfiler->profile($entry['card']);
            $totals['withAst'] += $profile->astAvailable ? 1 : 0;

            $modifiers = $profile->mightModifiers;
            if ($modifiers === []) {
                continue;
            }

            $quantity = $entry['quantity'];
            $totals['copies'] += $quantity;

            // Une carte peut porter plusieurs nœuds : chaque facette est comptée une fois par
            // copie, jamais une fois par nœud — sinon un sort à deux branches vaudrait deux
            // cartes alors qu'une résolution n'en joue qu'une.
            $facets = ['increase' => false, 'decrease' => false, 'permanent' => false, 'scaled' => false];
            $scopes = [];
            foreach ($modifiers as $modifier) {
                $facets[$modifier['direction']] = true;
                $facets['permanent'] = $facets['permanent'] || $modifier['permanent'];
                $facets['scaled'] = $facets['scaled'] || $modifier['scaled'];
                $scopes[$modifier['scope']] = true;
            }

            $totals['increaseCopies'] += $facets['increase'] ? $quantity : 0;
            $totals['decreaseCopies'] += $facets['decrease'] ? $quantity : 0;
            $totals['permanentCopies'] += $facets['permanent'] ? $quantity : 0;
            $totals['scaledCards'] += $facets['scaled'] ? 1 : 0;

            foreach (array_keys($scopes) as $scope) {
                $byScope[$scope] += $quantity;
            }
        }

        return [
            'copies' => $totals['copies'],
            'increaseCopies' => $totals['increaseCopies'],
            'decreaseCopies' => $totals['decreaseCopies'],
            'permanentCopies' => $totals['permanentCopies'],
            'scaledCards' => $totals['scaledCards'],
            'byScope' => $byScope,
            'championCards' => $this->modifiersIn($piles['champion']),
            'battlefieldCards' => $this->modifiersIn($piles['battlefield']),
            'astCoverage' => ['cards' => count($cards), 'withAst' => $totals['withAst']],
        ];
    }

    /**
     * How many cards of one never-drawn pile move Might.
     *
     * Kept out of `copies` rather than added to it, which is the interdit
     * [étape 7](../document/deck-analyse/roadmap.md#etape-7-interdits) already wrote for
     * `guaranteedMight`: the Chosen Champion is not drawn at random and a Battlefield is one of
     * three picked at setup (487.5), so summing either with drawn copies would describe a deck
     * nobody plays. Excluding them outright would have been the *other* mistake — 9 corpus
     * decks put a Might modifier on their Champion and 6 on a Battlefield, and
     * `Vex Spiderlings` keeps its anthem there (`Trifarian War Camp`), which is exactly the
     * blind spot étape 7 was opened to close.
     *
     * @param list<array{card: Card, quantity: int}>|array<string, array{card: Card, quantity: int}> $pile
     */
    private function modifiersIn(array $pile): int
    {
        $cards = 0;
        foreach ($pile as $entry) {
            if ($this->recursionProfiler->profile($entry['card'])->mightModifiers !== []) {
                ++$cards;
            }
        }

        return $cards;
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
