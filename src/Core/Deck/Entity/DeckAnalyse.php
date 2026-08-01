<?php

declare(strict_types=1);

namespace App\Core\Deck\Entity;

use App\Repository\DeckAnalyseRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * The current hypergeometric analysis of one deck: nine KPI payloads, the parameters they
 * were computed with, and when.
 *
 * One row per deck, overwritten at each recomputation — no history in this batch, hence
 * the `OneToOne`. The KPI live in JSON columns because their shape is owned by the game
 * plugin that produced them (`.agent/database.md`: JSON only when the format is too
 * variable for fixed columns); the Core stores and returns them without interpreting.
 *
 * Probabilities are always fractions in `[0, 1]`, never percentages. Cards are keyed by
 * `Card::getOriginId()` rather than by database id, so a payload stays readable and
 * survives a reimport of the corpus.
 */
#[ORM\Entity(repositoryClass: DeckAnalyseRepository::class)]
class DeckAnalyse
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'analyse')]
    #[ORM\JoinColumn(nullable: false, unique: true, onDelete: 'CASCADE')]
    private ?Deck $deck = null;

    /** When the analysis was produced — rewritten at every recomputation. */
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
     * Probability of holding at least one card of each group of a pair simultaneously,
     * turn by turn (inclusion-exclusion). A `guaranteed` group is one the game hands the
     * player for free — it is never drawn for.
     *
     * @var list<array{
     *     name: string,
     *     groupA: array{cards: list<string>, copies: int, guaranteed: bool},
     *     groupB: array{cards: list<string>, copies: int, guaranteed: bool},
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
     * `ceiling` counts only draw that resolves on play with no trigger and no cost.
     * `conditionalCards` counts the cards whose draw was deliberately *not* counted, so the
     * ceiling is never read as the deck's whole draw. It is a ceiling, not a schedule: it does
     * not feed `parameters.extraDrawsByTurn`, because spreading it over turns would assume
     * each spell is played the moment it is affordable — a play decision.
     *
     * @var array{
     *     ceiling: int,
     *     derivedFrom: string,
     *     conditionalCards: int,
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

    public function setComputedAt(\DateTimeImmutable $computedAt): static
    {
        $this->computedAt = $computedAt;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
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
}