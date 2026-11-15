<?php

declare(strict_types=1);

namespace App\Core\Deck\Entity;

use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One analysis of one deck: twenty-three KPI payloads, the composition they were computed
 * on, the parameters and the algorithm version that produced them, and when. Most payloads
 * are hypergeometric; `maxUses` is a bound, `runeEconomy` a pair of thresholds and
 * `legendProfile` a set of permissions, each of which says so on its own column.
 *
 * **A deck holds a history of these, not one.** It used to be a `OneToOne` overwritten at
 * every run, which made two things impossible: keeping the game 1 and the post-sideboard
 * analyses of the same deck side by side, and telling whether a number moved because the
 * deck changed or because the algorithm did. `$version`, `$algorithmVersion` and `$cards`
 * are the three answers to that, and they are only useful together — a version number with
 * no snapshot of what it described is a label on an empty box.
 *
 * The KPI live in JSON columns because their shape is owned by the game plugin that produced
 * them (`.agent/database.md`: JSON only when the format is too variable for fixed columns);
 * the Core stores and returns them without interpreting.
 *
 * Probabilities are always fractions in `[0, 1]`, never percentages. Cards are keyed by
 * `Card::getOriginId()` rather than by database id, so a payload stays readable and
 * survives a reimport of the corpus.
 */
#[ORM\Entity(repositoryClass: DeckAnalyseRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_deck_analyse_version', columns: ['deck_id', 'version'])]
class DeckAnalyse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'analyses')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Deck $deck = null;

    /**
     * Sequence number **within one deck**, starting at 1 — not a global id, and not a
     * timestamp: `computedAt` already orders in time, and two analyses of the same deck are
     * compared by version because that is the axis a reader thinks in.
     *
     * A unique constraint on `(deck_id, version)` guards it. The next value is read as
     * `max + 1`, which races under concurrent writes — the constraint then makes the second
     * writer fail loudly rather than silently reuse a number, which is the right trade for a
     * local offline tool.
     */
    #[ORM\Column]
    private int $version = 1;

    /**
     * The version of the plugin algorithm that produced the payloads, verbatim from
     * `DeckAnalyseInterface::algorithmVersion()`.
     *
     * It is what separates "this deck changed" from "the code changed" when two versions
     * disagree. The Core stores the string and never parses it: ordering and meaning belong
     * to the plugin that issued it.
     */
    #[ORM\Column(length: 32)]
    private ?string $algorithmVersion = null;

    /**
     * The composition the KPI were computed on: section id => card origin id => copies.
     *
     * A deliberate duplicate of `DeckCard`, because a `Deck` is mutable and a stored analysis
     * is not — without it, an old version becomes a set of numbers describing a deck that no
     * longer exists. It is also the only record that a given analysis was run on a
     * **post-substitution** deck: the game-2 configuration exists nowhere else in the
     * database.
     *
     * Produced by the plugin rather than derived here: the Core could group `DeckCard` by
     * section without knowing any game concept, but it would write down the deck *on disk*
     * rather than the deck *analysed*, and those differ exactly when the snapshot matters.
     *
     * @var array<string, array<string, int>>
     */
    #[ORM\Column]
    private array $cards = [];

    /** When this version was produced. */
    #[ORM\Column]
    private ?\DateTimeImmutable $computedAt = null;

    /**
     * The merged parameter set the KPI were computed with: opening hand size, mulligan
     * size, analysed turns, play/draw, main deck size, rune split, thresholds. Stored so
     * a payload can always be read back with the assumptions that produced it.
     *
     * @var array<string, mixed>
     */
    #[ORM\Column]
    private array $parameters = [];

    /**
     * The KPI of a game that does not write the named columns below: KPI identifier => payload.
     *
     * Opaque to the Core like every other payload, and keyed by identifiers the plugin owns. The
     * named columns are Riftbound's KPI; a second game writes here only and leaves them at `[]`,
     * while Riftbound leaves this one at `{}` (ADR 0205).
     *
     * @var array<string, array<mixed>>
     */
    #[ORM\Column(options: ['default' => '{}'])]
    private array $payloads = [];

    /**
     * `Deck::$revision` at the moment of the run — which state of the deck was measured.
     *
     * Not in `$parameters`, deliberately: that column holds the analyser's own assumptions
     * and is overwritten from its result on every run, while a revision is not an assumption
     * of the maths but the identity of the input.
     *
     * Null on every analysis produced before decks had revisions. It reads as "undated",
     * which is the honest answer — inventing a number there would make a stale analysis
     * look fresh, the one failure §6.1 exists to prevent.
     */
    #[ORM\Column(nullable: true)]
    private ?int $deckRevision = null;

    /**
     * Probability of holding at least one copy in the opening hand.
     *
     * @var array<string, array{name: string, copies: int, probability: float}> keyed by card origin id
     */
    #[ORM\Column]
    private array $openingHandProbabilities = [];

    /**
     * Same probability, cumulated turn by turn (opening hand plus the draws so far).
     *
     * `byTurn` is the `≥1` reading, `atLeastByTurn` the deeper tail (`≥2`, `≥3`… up to the
     * copies run, empty for a singleton), and `medianTurn` / `thresholdTurn` the same curve
     * read in turns instead of probabilities — `null` when the analysed window never gets
     * there.
     *
     * @var array<string, array{
     *     name: string,
     *     copies: int,
     *     byTurn: array<int, float>,
     *     atLeastByTurn: array<int, array<int, float>>,
     *     medianTurn: int|null,
     *     thresholdTurn: int|null
     * }> keyed by card origin id
     */
    #[ORM\Column]
    private array $cumulativeDrawProbabilityByTurn = [];

    /**
     * Probability before and after a mulligan of 0, 1 or 2 cards, and the delta between
     * them (in fractions, so `0.07` means +7 points).
     *
     * @var array<string, array{
     *     name: string,
     *     copies: int,
     *     probability: float,
     *     after: array<int, float>,
     *     gain: array<int, float>
     * }> keyed by card origin id
     */
    #[ORM\Column]
    private array $mulliganGain = [];

    /**
     * Per rune colour: how many runes of it the rune deck holds, the highest demand the
     * main deck places on that colour, and the probability of having channelled at least
     * `k` of them on each turn.
     *
     * @var array<string, array{
     *     runes: int,
     *     maxDemand: int,
     *     byTurn: array<int, array{channelled: int, atLeast: array<int, float>}>
     * }> keyed by domain origin id
     */
    #[ORM\Column]
    private array $runeConsistencyByTurn = [];

    /**
     * Inverse calculation: the minimum number of copies needed to reach the consistency
     * threshold on each turn, and how many copies each analysed card is missing.
     *
     * @var array{
     *     threshold: float,
     *     maxCopies: int,
     *     byTurn: array<int, array{cardsSeen: int, requiredCopies: int|null, probability: float|null}>,
     *     byCard: array<string, array{name: string, copies: int, missingCopies: array<int, int|null>}>
     * }
     */
    #[ORM\Column]
    private array $redundancyThresholds = [];

    /**
     * Probability of holding at least one card of **every** group of a combo simultaneously,
     * turn by turn (inclusion-exclusion over the subsets of groups). Any number of groups:
     * a pair is the two-group case. The groups are disjoint — the analyser makes them so,
     * by declaration order. A `guaranteed` group is one the game hands the player for free
     * (the Chosen Champion in its zone) — it is never drawn for.
     *
     * @var list<array{
     *     name: string,
     *     groups: list<array{cards: list<string>, copies: int, guaranteed: bool}>,
     *     byTurn: array<int, float>
     * }>
     */
    #[ORM\Column]
    private array $comboProbabilities = [];

    /**
     * Probability of holding strictly more than `threshold` copies of the same card —
     * the copies past that point being dead cards.
     *
     * @var array<string, array{
     *     name: string,
     *     copies: int,
     *     threshold: int,
     *     byTurn: array<int, float>
     * }> keyed by card origin id
     */
    #[ORM\Column]
    private array $floodRisk = [];

    /**
     * Per turn: the resources available, and the probability of holding no card at all
     * that they can pay for — once counting the hand alone, once counting the plays the
     * game guarantees outside the hand.
     *
     * `playableCopies` is an expectation rather than a count, and `championProbability` a
     * probability rather than a flag: which cards are payable depends on the Domains
     * actually channelled, so both are averaged over the rune splits that turn can produce.
     *
     * @var array<int, array{
     *     resources: int,
     *     cardsSeen: int,
     *     playableCopies: float,
     *     championProbability: float,
     *     probability: float,
     *     probabilityWithChampion: float
     * }> keyed by turn number
     */
    #[ORM\Column]
    private array $screwRisk = [];

    /**
     * Per functional role: how many copies carry it, and the probability of holding at
     * least one of them on each turn.
     *
     * @var array<string, array{copies: int, byTurn: array<int, float>}> keyed by role id
     */
    #[ORM\Column]
    private array $roleDensity = [];

    /**
     * The join of "do I hold it" and "can I pay for it": per card and per turn, the
     * probability that both are true.
     *
     * `inHand` is drawn from the main deck and `colour` from the rune deck — two separate
     * piles (rule 103.3), so their product is exact rather than an approximation.
     * `affordable` is not a probability at all: the number of runes channelled is fixed by
     * the rules, so a card below its total cost is simply out of reach that turn.
     *
     * @var array<string, array{
     *     name: string,
     *     copies: int,
     *     energy: int,
     *     power: int,
     *     domains: list<string>,
     *     runesInDomain: int,
     *     byTurn: array<int, array{
     *         runesChannelled: int,
     *         affordable: bool,
     *         inHand: float,
     *         colour: float,
     *         probability: float
     *     }>
     * }> keyed by card origin id
     */
    #[ORM\Column]
    private array $playability = [];

    /**
     * The mulligan decision (rule 117), on the half of it that is derivable: does the
     * four-card opening hand hold at least one card its turn-1 runes can pay for, and what
     * does swapping 1 or 2 cards buy.
     *
     * `criterion` names what was measured on purpose. A hand can satisfy it and still be
     * unkeepable in practice — "is there a threat" needs a notion of functional role the
     * printed classifications do not carry — so the field says which question was answered
     * rather than letting the number pass for a verdict on the hand.
     *
     * @var array{
     *     criterion: string,
     *     openingHandSize: int,
     *     mulliganSize: int,
     *     resources: int,
     *     playableCopies: float,
     *     keepable: float,
     *     championProbability: float,
     *     keepableWithChampion: float,
     *     afterMulligan: array<int, float>,
     *     gain: array<int, float>
     * }|array{}
     */
    #[ORM\Column]
    private array $openingHandKeep = [];

    /**
     * How much of the drawable pile is left turn by turn, and **the turn past which the other
     * payloads stop describing this deck**.
     *
     * Every other KPI here samples a population of `mainDeckSize` that is assumed to still
     * exist. Once `cardsSeen` reaches it the pile is gone, rule 431.2 recycles the trash into
     * it — a different, randomised population — and hands an opponent a point (431.2.c). Past
     * that turn the other numbers are not approximate, they are about a pile that no longer
     * exists, and nothing else in this entity says so: the maths quietly saturate at 1.0 and
     * read like a very consistent deck.
     *
     * `validThroughTurn` is therefore the bound to trust the rest of this row through.
     * `exhaustionTurn` is `null` when the analysed window never gets there — the ordinary
     * case, since the default parameters see 10 cards out of 39.
     *
     * @var array{
     *     mainDeckSize: int,
     *     exhaustionTurn: int|null,
     *     validThroughTurn: int,
     *     byTurn: array<int, array{cardsSeen: int, remaining: int, exhausted: bool}>
     * }|array{}
     */
    #[ORM\Column]
    private array $deckExhaustion = [];

    /**
     * How much extra draw the deck supplies on its own, **derived** from the generated AST
     * rather than assumed — the part of `extraDrawsByTurn` that is not a caller hypothesis.
     *
     * `ceiling` counts only draw that resolves on play with no trigger and no cost. Two
     * counters say what was deliberately left out of it, so it is never read as the deck's
     * whole draw: `conditionalCards` for the draws behind a trigger or an activation cost, and
     * `scaledCards` for the unconditional ones whose *size* is board state ("draw 1 for each
     * battlefield you or allies control", whose floor in a Duel is zero). It is a ceiling, not
     * a schedule: it does not feed `parameters.extraDrawsByTurn`, because spreading it over
     * turns would assume each spell is played the moment it is affordable — a play decision.
     *
     * @var array{
     *     ceiling: int,
     *     derivedFrom: string,
     *     conditionalCards: int,
     *     scaledCards: int,
     *     byCard: array<string, array{
     *         name: string,
     *         copies: int,
     *         drawPerCopy: int,
     *         total: int,
     *         affordableFromTurn: int|null
     *     }>
     * }|array{}
     */
    #[ORM\Column]
    private array $drawPotential = [];

    /**
     * The cost curve — the deck profile's long-promised "courbe de mana" — and what it means
     * for the hand actually held.
     *
     * `byCost` is descriptive: copies per converted cost, plus the `mean` that says "fast" or
     * "top-heavy" in one glance. `expectedInHandByTurn` is the probabilistic half, and the one
     * no other payload carries: the screw risk answers *whether* the hand is blank, this
     * answers **what kind of hand** it is. Buckets are the printed costs, never an invented
     * cheap/mid/expensive banding.
     *
     * @var array{
     *     mean: float,
     *     byCost: array<int, int>,
     *     expectedInHandByTurn: array<int, array<int, float>>
     * }|array{}
     */
    #[ORM\Column]
    private array $costCurve = [];

    /**
     * The deck's dominant colours, read as **demand against supply**: what the main deck asks
     * for, what the rune deck provides, and the gap.
     *
     * "Dominant" has two answers and they disagree. `printedCopies` is what a player calls the
     * deck's colours; `powerDemanded` is what the rune deck must actually answer for, counting
     * only cards that require Power — a 0-Power card demands no colour even though it prints
     * one. Both are kept because on real decks they rank differently.
     *
     * `gap` is `supplyShare − demandShare`, negative when a Domain is under-served. A
     * diagnostic, not a prescription: the rune deck holds exactly 12 cards, so shares cannot
     * be matched finely and a small gap is normal.
     *
     * `colourlessCopies` counts copies carrying **no Domain**, and is normally 0: every
     * colourless card in the game is a Battlefield, a token or a marker, none of which is ever
     * drawn. It is not "cards demanding no Power" — that reading is `zeroPowerCopies` in
     * `powerBalance`, and conflating the two put most of a deck in a "colorless" segment of
     * the colour bar.
     *
     * @var array{
     *     colourlessCopies: int,
     *     byDomain: array<string, array{
     *         printedCopies: int,
     *         powerDemanded: int,
     *         demandShare: float,
     *         runes: int,
     *         supplyShare: float,
     *         gap: float
     *     }>
     * }|array{}
     */
    #[ORM\Column]
    private array $domainBalance = [];

    /**
     * The deck's **speed**: how far up its own cost curve it can reach turn by turn, and how
     * much of the hand is stranded above that reach.
     *
     * Deliberately not a 0-to-1 score, although that is the shape the design docs asked for:
     * no rule supplies a scale on which 0.7 would mean anything. The unit the rules supply is
     * the turn, so the answer is a turn — `curveClearedTurn`, the first one where no card of
     * the deck is individually out of reach. `null` means it never happens inside the window,
     * which is itself the answer for a top-heavy deck.
     *
     * It reads the **tail** of the curve, not its mean: `curveClearedTurn` turns on the most
     * expensive card, and `strandedCopies` on everything above the current budget. Two decks
     * of identical average cost separate here as soon as one runs a top end.
     *
     * `beyondRuneDeck` counts the copies costing more than the whole 12-card rune deck: those
     * are not slow, they are unpayable from runes in any game, and only a cost reduction can
     * ever cast them. It is what separates "never inside the window" from "never at all".
     *
     * Stranded means "cannot be paid for on its own this turn", never "would not have been
     * played": choosing what to cast under a budget is a decision, and this layer takes none.
     * Domains are ignored too — that is `playability`'s question.
     *
     * @var array{
     *     curveClearedTurn: int|null,
     *     maxCost: int,
     *     beyondRuneDeck: int,
     *     byTurn: array<int, array{
     *         runesInPlay: int,
     *         reachableCost: int|null,
     *         strandedCopies: float,
     *         strandedShare: float
     *     }>
     * }|array{}
     */
    #[ORM\Column]
    private array $runeEconomy = [];

    /**
     * Energy against Power: not how much the deck costs, but **in which of the two currencies**
     * it asks to be paid.
     *
     * They are not interchangeable. Energy exhausts a rune, which readies again next turn —
     * rent. Power recycles it to the bottom of the Rune Deck — capital, and the board shrinks
     * by that much until it is channelled back. Every other payload reads the two as one
     * number; this is the only place the distinction is the answer.
     *
     * `attritionPressure` compares the two rates the rules fix: the card drawn each turn asks
     * on average for `powerDemanded / deckSize` runes to be recycled, and 2 runes are
     * channelled back each turn. Above 1, casting everything drawn shrinks the board faster
     * than it refills; near 0, the deck never recycles and its runes end up idle.
     *
     * `recoveryTurns` is the tail rather than the rate: after the deck's single heaviest Power
     * cost, how many turns of channelling it takes to restore the board.
     *
     * Distinct from `domainBalance`, which splits the same Power total by colour: that one
     * asks *which* runes, this one asks *how fast they are lost*.
     *
     * @var array{
     *     energyDemanded: int,
     *     powerDemanded: int,
     *     powerShare: float,
     *     zeroPowerCopies: int,
     *     byPower: array<int, int>,
     *     heaviestRecycle: int,
     *     recoveryTurns: int,
     *     runeDeckTurnover: float,
     *     sustainablePerTurn: int,
     *     attritionPressure: float
     * }|array{}
     */
    #[ORM\Column]
    private array $powerBalance = [];

    /**
     * What the deck can put in front of a Battlefield: the Might it fields, and what that
     * costs in runes.
     *
     * Points are scored by conquering or holding Battlefields, and who controls one is
     * settled on summed Might — so this is the only payload that touches the stat the game is
     * won with. `reachableMight` and `bestRatio` are thresholds and turn on the tail of the
     * (cost, Might) distribution; `expectedMightInHand` is descriptive and says no more than
     * the mean, kept beside them and labelled rather than mistaken for a discriminator.
     *
     * `guaranteedMight` is the Chosen Champion's, apart because that copy is never drawn for.
     *
     * Every number is about single cards: a real board is a subset chosen under a budget,
     * which is a decision this layer never takes.
     *
     * @var array{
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
     * }|array{}
     */
    #[ORM\Column]
    private array $boardPressure = [];

    /**
     * Which Battlefield the deck will actually play with.
     *
     * A player brings three and **one is selected at random** at setup, the other two removed
     * for the game. So a Battlefield's ability is not a property of the deck but a
     * one-in-three property — and several in the corpus are recurring engines ("when you hold
     * here, draw 1"), which reading as always present would overstate threefold.
     *
     * Weights only: what a Battlefield does lives in its rules text, and whether it is held
     * is board state rather than composition. `certain` is true when the section holds a
     * single distinct card — the deck removed the variance itself.
     *
     * `inPlay` is what the setup puts on the table (485.4), and the **main deck can change
     * it**: `Baron Nashor` adds the Baron Pit token to the board as it is played, a third
     * Battlefield to score on (`tokenBattlefields`, `maxInPlay`). `Green Father` swaps the
     * Battlefield just scored for a Brush token instead, which moves no count but makes the
     * selection something other than certain (`replacementBattlefields`).
     *
     * @var array{
     *     provided: int,
     *     selected: int,
     *     inPlay: int,
     *     maxInPlay: int,
     *     tokenBattlefields: int,
     *     replacementBattlefields: int,
     *     certain: bool,
     *     astCoverage: array{cards: int, withAst: int},
     *     byCard: array<string, array{name: string, copies: int, probability: float}>
     * }|array{}
     */
    #[ORM\Column]
    private array $battlefieldSelection = [];

    /**
     * What the deck can do on the **opponent's** turn.
     *
     * Every other payload answers for a player acting on their own turn — that was the only
     * mode the model had, while a deck holding no Permissive keyword cannot answer a spell at
     * any price. `reactionCopies` is the widest permission (any Closed State on any turn),
     * `actionCopies` the narrower one (Showdowns only), and `abilityOpenCopies` is kept apart
     * because an ability's permission needs its permanent on the board first.
     *
     * `payable` is an **upper bound**: answering on the opponent's turn also needs the runes
     * to still be ready, and holding them up is a decision this layer never takes.
     *
     * @var array{
     *     openCopies: int,
     *     openShare: float,
     *     reactionCopies: int,
     *     actionCopies: int,
     *     abilityOpenCopies: int,
     *     cheapestCost: int|null,
     *     meanCost: float,
     *     astCoverage: array{cards: int, withAst: int},
     *     byCard: array<string, array{
     *         name: string,
     *         copies: int,
     *         cost: int,
     *         keywords: list<string>,
     *         scope: string
     *     }>,
     *     byTurn: array<int, array{
     *         runesChannelled: int,
     *         affordableCopies: int,
     *         inHand: float,
     *         payable: float
     *     }>
     * }|array{}
     */
    #[ORM\Column]
    private array $interactionSpeed = [];

    /**
     * The correction `boardPressure` needs: the printed Might is not the Might that fights.
     *
     * Assault adds X while a unit attacks, Shield adds X while it defends — so the same deck
     * fields three different totals depending on the role, and the neutral one is the only
     * one KPI 18 reports. `attackUplift` and `defenceUplift` are the size of the gap as a
     * share of the printed total; a deck at 0.00 on both is one KPI 18 already described
     * exactly.
     *
     * `becomesMightyAttacking` is the reading with consequences: a unit printed under 5 Might
     * that crosses it once the keyword applies *becomes* Mighty, an event corpus cards trigger
     * on. The keywords that reorder damage or tax targeting are counted in `byKeyword` and
     * never folded into a Might figure.
     *
     * @var array{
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
     * }|array{}
     */
    #[ORM\Column]
    private array $combatModifiers = [];

    /**
     * The Champion Legend: the permission the whole deck is built inside, and the one game
     * object that is never drawn for.
     *
     * Its Domains are the deck's **Domain Identity** — the closed set every other card must
     * abide by, and the ceiling the rune split of the colour payloads is drawn from without
     * ever naming it. `unusedDomains` is the reading with teeth: an identity Domain the rune
     * deck stocks none of makes every card demanding that colour uncastable for the whole
     * game, a single cause no per-card probability would attribute.
     *
     * `offIdentityCopies` is reported, never enforced: this layer applies no
     * deck-construction rule, and game effects can legitimately add cards outside the
     * identity.
     *
     * The engine half is the Legend's own abilities: an activated one is repeatable from the
     * first turn its cost is covered, the same guaranteed access the Chosen Champion has
     * except the Legend never leaves its zone.
     *
     * @var array{
     *     originId: string|null,
     *     name: string|null,
     *     astAvailable: bool,
     *     identityDomains: list<string>,
     *     championTags: list<string>,
     *     championTagMatch: bool|null,
     *     identity: array{
     *         runeDeckSize: int,
     *         runesInIdentity: int,
     *         unusedDomains: list<string>,
     *         mainCopies: int,
     *         offIdentityCopies: int,
     *         offIdentityCards: array<string, string>
     *     },
     *     abilities: list<array{
     *         kind: string,
     *         energy: int,
     *         power: int,
     *         cost: int,
     *         exhausts: bool,
     *         permissiveKeywordIds: list<string>,
     *         availableFromTurn: int|null
     *     }>,
     *     engineFromTurn: int|null,
     *     openAbilities: int
     * }|array{}
     */
    #[ORM\Column]
    private array $legendProfile = [];

    /**
     * What the deck can take *off* the opponent's board.
     *
     * The third side of a triangle: `boardPressure` says what the deck puts in front of a
     * Battlefield, `interactionSpeed` says when it may act, and nothing said what it could
     * actually do. A deck with no answer concedes every Battlefield the opponent commits to
     * first, whatever its own Might curve looks like.
     *
     * `unconditionalCopies` is the number to read — removal that resolves on playing the
     * card. The rest sits behind a trigger or an activation cost and may never fire.
     * `counterCopies` points at `interactionSpeed`: countering answers a spell, not a body,
     * so it is not counted as removal here.
     *
     * @var array{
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
     * }|array{}
     */
    #[ORM\Column]
    private array $removalDensity = [];

    /**
     * The bodies that are never drawn.
     *
     * `boardPressure` sums the Might of main deck *cards* — every body the deck has, except
     * the ones it makes. A token sits in no pile, so no hypergeometric law reaches it and the
     * whole draw family is blind to it by construction.
     *
     * `guaranteedTokens` are those created by playing the card and nothing more;
     * `tokenMight` counts only the tokens that print a body, gear tokens being left out of an
     * average they do not belong in. `mightUplift` is the share `boardPressure` understates.
     *
     * @var array{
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
     * }|array{}
     */
    #[ORM\Column]
    private array $tokenPressure = [];

    /**
     * The copies the deck is not allowed to play.
     *
     * `Card::$banned` is the one column of `cards` no importer writes — the card source
     * carries no legality information, so it is entered by hand and survives the reimports
     * that overwrite everything else. A hand-maintained field read by nothing is a field that
     * rots, and this is what reads it.
     *
     * **Reported, never enforced**, like the identity conformity of `legendProfile`: this
     * layer applies no construction rule, and a deck played privately is a legitimate thing
     * to want numbers about. Every section is counted, the sideboard included.
     *
     * `format` is always `null`: a boolean cannot name the format it bans in, and saying so
     * is more honest than inventing one.
     *
     * @var array{
     *     legal: bool,
     *     format: string|null,
     *     bannedCopies: int,
     *     bannedCards: array<string, array{name: string, copies: int, sections: list<string>}>,
     *     bySection: array<string, int>
     * }|array{}
     */
    #[ORM\Column]
    private array $legality = [];

    /**
     * KPI 26 — the points the deck scores without conquering or holding a Battlefield.
     *
     * The game ends on Victory Score (rule 194.3) and points normally come from taking or
     * keeping a Battlefield (469.2), which every other board KPI assumes. This one reads the
     * cards that score directly, and separates the two things that look alike:
     * `offBattlefieldCopies` counts the sources reachable without contesting anything (an
     * activated cost, a Phase starting, a unit moving), while a point behind "when I conquer"
     * is a bonus on the normal route and is not counted there.
     *
     * The three populations are kept apart because their certainty is not the same: main deck
     * copies are drawn for (`byTurn`), the Chosen Champion and the Legend are always available
     * (`guaranteedPoints`), and a Battlefield is a one-in-three setup draw of rule 485.5
     * (`battlefieldPoints`, an expectation).
     *
     * `symmetricCards` are the sources that score for **every** player, excluded from the
     * totals and reported apart; `winConditionCards` end the game outright on a board
     * condition and are never summed into a point total.
     *
     * @var array{
     *     victoryScore: int,
     *     scoringCards: int,
     *     scoringCopies: int,
     *     offBattlefieldCopies: int,
     *     scoringShare: float,
     *     guaranteedPoints: int,
     *     battlefieldPoints: float,
     *     symmetricCards: int,
     *     winConditionCards: int,
     *     byKind: array<string, int>,
     *     bySection: array<string, int>,
     *     byCard: array<string, array{
     *         name: string,
     *         section: string,
     *         copies: int,
     *         points: int,
     *         kind: string,
     *         battlefieldBound: bool,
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
     * }|array{}
     */
    #[ORM\Column]
    private array $pointScoring = [];

    /**
     * KPI 27 — the resources the deck adds to its own Rune Pool, derived from the AST.
     *
     * The rune twin of `drawPotential`, on the currency nothing measured: channelling is a flat
     * 2 per turn (rule 315.3.b) while 42 corpus cards **add** Energy or Power on top of it
     * (166.1, 168). A deck holding nine `Seal of Focus` read exactly like one holding none.
     *
     * `perTurnCeiling` and `oneShotTotal` are two numbers on purpose: an activated ability
     * paying with an exhaust readies every turn, a spell adds once, and summing a rate with a
     * total would name a quantity the game does not have. `restrictedPerTurn` is kept out of
     * both — the Ornn legend adds a Power that only pays for gear — and `guaranteedPerTurn` is
     * the share coming from the Legend or the Chosen Champion, which no draw has to find.
     *
     * @var array{
     *     perTurnCeiling: int,
     *     oneShotTotal: int,
     *     guaranteedPerTurn: int,
     *     restrictedPerTurn: int,
     *     conditionalCards: int,
     *     derivedFrom: string,
     *     byDomain: array<string, int>,
     *     byCard: array<string, array{
     *         name: string,
     *         section: string,
     *         copies: int,
     *         perCopy: int,
     *         repeatable: bool,
     *         restricted: bool,
     *         conditional: bool,
     *         domains: list<string>,
     *         affordableFromTurn: int|null
     *     }>,
     *     astCoverage: array{cards: int, withAst: int}
     * }|array{}
     */
    #[ORM\Column]
    private array $runePotential = [];

    /**
     * How many times a card can be *executed*, as opposed to how likely it is to be
     * *drawn* — a card returned from the trash is played again without being drawn again.
     *
     * **This is a bound, not a probability**, and an optimistic one: it assumes every
     * enabler is drawn, paid and resolved. It lives on its own column, away from the ten
     * hypergeometric payloads, so the two are never averaged or compared by mistake.
     *
     * `maxUses` is **`null` when there is no bound at all** — a card that brings itself back
     * from the trash with nothing to banish it (`selfLooping`), or any card in a deck
     * holding a blanket "play cards from your trash" permission. Null means unbounded, not
     * "not computed": the alternative would be a made-up ceiling.
     *
     * @var array<string, array{
     *     name: string,
     *     copies: int,
     *     selfReplayable: bool,
     *     selfLooping: bool,
     *     astAvailable: bool,
     *     recursionUses: int,
     *     trashPlayUses: int,
     *     maxUses: int|null,
     *     enablers: list<array{
     *         card: string,
     *         name: string,
     *         copies: int,
     *         returns: int,
     *         kind: string,
     *         guaranteed: bool
     *     }>
     * }> keyed by card origin id
     */
    #[ORM\Column]
    private array $maxUses = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDeck(): ?Deck
    {
        return $this->deck;
    }

    public function setDeck(Deck $deck): static
    {
        $this->deck = $deck;

        return $this;
    }

    public function getComputedAt(): ?\DateTimeImmutable
    {
        return $this->computedAt;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function setVersion(int $version): static
    {
        $this->version = $version;

        return $this;
    }

    public function getAlgorithmVersion(): ?string
    {
        return $this->algorithmVersion;
    }

    public function setAlgorithmVersion(string $algorithmVersion): static
    {
        $this->algorithmVersion = $algorithmVersion;

        return $this;
    }

    /**
     * @return array<string, array<string, int>>
     */
    public function getCards(): array
    {
        return $this->cards;
    }

    /**
     * @param array<string, array<string, int>> $cards
     */
    public function setCards(array $cards): static
    {
        $this->cards = $cards;

        return $this;
    }

    public function setComputedAt(\DateTimeImmutable $computedAt): static
    {
        $this->computedAt = $computedAt;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDeckRevision(): ?int
    {
        return $this->deckRevision;
    }

    public function setDeckRevision(?int $deckRevision): static
    {
        $this->deckRevision = $deckRevision;

        return $this;
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function setParameters(array $parameters): static
    {
        $this->parameters = $parameters;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOpeningHandProbabilities(): array
    {
        return $this->openingHandProbabilities;
    }

    /**
     * @param array<string, mixed> $openingHandProbabilities
     */
    public function setOpeningHandProbabilities(array $openingHandProbabilities): static
    {
        $this->openingHandProbabilities = $openingHandProbabilities;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCumulativeDrawProbabilityByTurn(): array
    {
        return $this->cumulativeDrawProbabilityByTurn;
    }

    /**
     * @param array<string, mixed> $cumulativeDrawProbabilityByTurn
     */
    public function setCumulativeDrawProbabilityByTurn(array $cumulativeDrawProbabilityByTurn): static
    {
        $this->cumulativeDrawProbabilityByTurn = $cumulativeDrawProbabilityByTurn;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMulliganGain(): array
    {
        return $this->mulliganGain;
    }

    /**
     * @param array<string, mixed> $mulliganGain
     */
    public function setMulliganGain(array $mulliganGain): static
    {
        $this->mulliganGain = $mulliganGain;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRuneConsistencyByTurn(): array
    {
        return $this->runeConsistencyByTurn;
    }

    /**
     * @param array<string, mixed> $runeConsistencyByTurn
     */
    public function setRuneConsistencyByTurn(array $runeConsistencyByTurn): static
    {
        $this->runeConsistencyByTurn = $runeConsistencyByTurn;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRedundancyThresholds(): array
    {
        return $this->redundancyThresholds;
    }

    /**
     * @param array<string, mixed> $redundancyThresholds
     */
    public function setRedundancyThresholds(array $redundancyThresholds): static
    {
        $this->redundancyThresholds = $redundancyThresholds;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getComboProbabilities(): array
    {
        return $this->comboProbabilities;
    }

    /**
     * @param array<string, mixed> $comboProbabilities
     */
    public function setComboProbabilities(array $comboProbabilities): static
    {
        $this->comboProbabilities = $comboProbabilities;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getFloodRisk(): array
    {
        return $this->floodRisk;
    }

    /**
     * @param array<string, mixed> $floodRisk
     */
    public function setFloodRisk(array $floodRisk): static
    {
        $this->floodRisk = $floodRisk;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getScrewRisk(): array
    {
        return $this->screwRisk;
    }

    /**
     * @param array<string, mixed> $screwRisk
     */
    public function setScrewRisk(array $screwRisk): static
    {
        $this->screwRisk = $screwRisk;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRoleDensity(): array
    {
        return $this->roleDensity;
    }

    /**
     * @param array<string, mixed> $roleDensity
     */
    public function setRoleDensity(array $roleDensity): static
    {
        $this->roleDensity = $roleDensity;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPlayability(): array
    {
        return $this->playability;
    }

    /**
     * @param array<string, mixed> $playability
     */
    public function setPlayability(array $playability): static
    {
        $this->playability = $playability;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOpeningHandKeep(): array
    {
        return $this->openingHandKeep;
    }

    /**
     * @param array<string, mixed> $openingHandKeep
     */
    public function setOpeningHandKeep(array $openingHandKeep): static
    {
        $this->openingHandKeep = $openingHandKeep;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDeckExhaustion(): array
    {
        return $this->deckExhaustion;
    }

    /**
     * @param array<string, mixed> $deckExhaustion
     */
    public function setDeckExhaustion(array $deckExhaustion): static
    {
        $this->deckExhaustion = $deckExhaustion;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDrawPotential(): array
    {
        return $this->drawPotential;
    }

    /**
     * @param array<string, mixed> $drawPotential
     */
    public function setDrawPotential(array $drawPotential): static
    {
        $this->drawPotential = $drawPotential;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDomainBalance(): array
    {
        return $this->domainBalance;
    }

    /**
     * @param array<string, mixed> $domainBalance
     */
    public function setDomainBalance(array $domainBalance): static
    {
        $this->domainBalance = $domainBalance;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRuneEconomy(): array
    {
        return $this->runeEconomy;
    }

    /**
     * @param array<string, mixed> $runeEconomy
     */
    public function setRuneEconomy(array $runeEconomy): static
    {
        $this->runeEconomy = $runeEconomy;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPowerBalance(): array
    {
        return $this->powerBalance;
    }

    /**
     * @param array<string, mixed> $powerBalance
     */
    public function setPowerBalance(array $powerBalance): static
    {
        $this->powerBalance = $powerBalance;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getBoardPressure(): array
    {
        return $this->boardPressure;
    }

    /**
     * @param array<string, mixed> $boardPressure
     */
    public function setBoardPressure(array $boardPressure): static
    {
        $this->boardPressure = $boardPressure;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getBattlefieldSelection(): array
    {
        return $this->battlefieldSelection;
    }

    /**
     * @param array<string, mixed> $battlefieldSelection
     */
    public function setBattlefieldSelection(array $battlefieldSelection): static
    {
        $this->battlefieldSelection = $battlefieldSelection;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCostCurve(): array
    {
        return $this->costCurve;
    }

    /**
     * @param array<string, mixed> $costCurve
     */
    public function setCostCurve(array $costCurve): static
    {
        $this->costCurve = $costCurve;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getInteractionSpeed(): array
    {
        return $this->interactionSpeed;
    }

    /**
     * @param array<string, mixed> $interactionSpeed
     */
    public function setInteractionSpeed(array $interactionSpeed): static
    {
        $this->interactionSpeed = $interactionSpeed;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getCombatModifiers(): array
    {
        return $this->combatModifiers;
    }

    /**
     * @param array<string, mixed> $combatModifiers
     */
    public function setCombatModifiers(array $combatModifiers): static
    {
        $this->combatModifiers = $combatModifiers;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLegendProfile(): array
    {
        return $this->legendProfile;
    }

    /**
     * @param array<string, mixed> $legendProfile
     */
    public function setLegendProfile(array $legendProfile): static
    {
        $this->legendProfile = $legendProfile;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRemovalDensity(): array
    {
        return $this->removalDensity;
    }

    /**
     * @param array<string, mixed> $removalDensity
     */
    public function setRemovalDensity(array $removalDensity): static
    {
        $this->removalDensity = $removalDensity;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getTokenPressure(): array
    {
        return $this->tokenPressure;
    }

    /**
     * @param array<string, mixed> $tokenPressure
     */
    public function setTokenPressure(array $tokenPressure): static
    {
        $this->tokenPressure = $tokenPressure;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLegality(): array
    {
        return $this->legality;
    }

    /**
     * @param array<string, mixed> $legality
     */
    public function setLegality(array $legality): static
    {
        $this->legality = $legality;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getPointScoring(): array
    {
        return $this->pointScoring;
    }

    /**
     * @param array<string, mixed> $pointScoring
     */
    public function setPointScoring(array $pointScoring): static
    {
        $this->pointScoring = $pointScoring;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getRunePotential(): array
    {
        return $this->runePotential;
    }

    /**
     * @param array<string, mixed> $runePotential
     */
    public function setRunePotential(array $runePotential): static
    {
        $this->runePotential = $runePotential;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getMaxUses(): array
    {
        return $this->maxUses;
    }

    /**
     * @param array<string, mixed> $maxUses
     */
    public function setMaxUses(array $maxUses): static
    {
        $this->maxUses = $maxUses;

        return $this;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function getPayloads(): array
    {
        return $this->payloads;
    }

    /**
     * @param array<string, array<mixed>> $payloads
     */
    public function setPayloads(array $payloads): static
    {
        $this->payloads = $payloads;

        return $this;
    }
}
