<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;

/**
 * The two KPI that measure **what the deck supplies to itself**, read from the generated AST
 * instead of assumed: the cards it draws off its own cards, and the resources it adds to its
 * own Rune Pool.
 *
 * They are twins, and that is the boundary of this class. Every turn-based KPI runs on
 * `cardsSeen()` and `runesChannelled()`, and both of those lean on a **caller hypothesis** —
 * `extraDrawsByTurn` and `extraRunesByTurn`. These two KPI measure the part of those
 * hypotheses that is not one: a card either holds a draw effect or it does not, and the AST
 * says which.
 *
 * Neither feeds its parameter back automatically, and for the same reason: spreading a
 * potential over turns assumes the card is played the moment it is affordable, which is a
 * play decision and exactly the invented heuristic `docs/PROJECT_GUIDELINES.md` forbids.
 * They say what the deck *can* supply; the schedule stays the caller's to state.
 *
 * **Why they left `RiftboundResourceKpi`.** That class sat at the 9 public methods
 * `.agent/conventions.md` allows, and `src/Plugin/Riftbound/document/deck-analyse/limits.md`
 * had already written down what the next resource KPI would have to do: split the class
 * rather than add a method to it. KPI 27 is that next one, and taking KPI 13 along is what
 * makes the split mean something — the two answer the same question about two currencies,
 * and separating them would have been the arbitrary cut.
 */
final class RiftboundSupplyKpi
{
    public function __construct(
        private readonly RiftboundRecursionProfiler $recursionProfiler,
    ) {
    }

    /**
     * KPI 13 — how much extra draw the deck can supply **on its own**, derived from the AST
     * instead of assumed.
     *
     * Every turn-based KPI runs on `cardsSeen`, and that number leans on `extraDrawsByTurn` —
     * a caller hypothesis. This KPI measures the part of it that is not a hypothesis: a
     * `spell_effect` with no condition draws as soon as the card is played, so `Progress Day`'s
     * "Draw 4" is a property of the deck. Behind a trigger or an activation cost it is not,
     * and `conditionalCards` counts what was deliberately left out (109 of the corpus's 149
     * draw effects) so the ceiling is never read as the whole story.
     *
     * **It is a ceiling, not a schedule**, and it deliberately does not feed
     * `extraDrawsByTurn`. Spreading it over turns would require assuming each draw spell is
     * played the moment it becomes affordable — a play decision, i.e. exactly the invented
     * heuristic `docs/PROJECT_GUIDELINES.md` forbids. `affordableFromTurn` gives the caller
     * the earliest turn each spell *could* be paid for; what they do with it is their
     * hypothesis to state.
     *
     * Affordability alone is reported here, not the colour: whether the Domains follow is
     * `playability()`'s answer for that same card, and duplicating it would let the two drift.
     *
     * **`scaledCards` is the second thing left out, and it appeared with the AST.** "Draw 1 for
     * each battlefield you or allies control" is unconditional and still uncountable: the
     * number is board state, and in a Duel its floor is zero. Those draws used to be invisible
     * because the grammar dropped the qualifying clause and a guard skipped anything
     * half-parsed; once the corpus reached zero unparsed context that guard went inert and the
     * scaled draw was counted as a flat 1, which doubled `Right of Conquest`. It is now read
     * for what it is and counted here rather than in the ceiling.
     *
     * @return array{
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
     * }
     */
    public function drawPotential(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $ceiling = 0;
        $conditional = 0;
        $scaled = 0;
        $byCard = [];

        // Les mêmes piles que son jumeau `runePotential`, et pour la même raison : le Chosen
        // Champion est en Champion Zone dès la mise en place (103.2.a.1) et jouable de là
        // (108.3.d), le Champion Legend ne quitte jamais la sienne (174.2). Une carte qui
        // pioche depuis l'une ou l'autre pioche pour de bon.
        //
        // Ce balayage-ci ne lisait que le main deck, et l'écart avec `runePotential` — écrit
        // au même endroit, sur le même modèle — est resté invisible parce que la méthode qui
        // sert les trois piles existait dans cette classe **sans que ce KPI l'appelle**. Une
        // relecture du code y voyait la pile ; seule une mesure de l'effet l'a démentie
        // (`RiftboundNeverDrawnPilesTest`).
        foreach ($this->drawSources($composition, $window) as $originId => $entry) {
            $profile = $this->recursionProfiler->profile($entry['card']);

            if ($profile->conditionalDraw) {
                ++$conditional;
            }

            if ($profile->scaledDraw) {
                ++$scaled;
            }

            // A card whose only unconditional draw is a scaled one has a ceiling of zero and
            // still belongs to `scaledCards` above — hence the counter before this guard.
            if ($profile->unconditionalDraw <= 0) {
                continue;
            }

            $total = $profile->unconditionalDraw * $entry['quantity'];
            $ceiling += $total;

            $byCard[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'drawPerCopy' => $profile->unconditionalDraw,
                'total' => $total,
                'affordableFromTurn' => $this->affordableFromTurn($entry['card'], $window),
            ];
        }

        return [
            'ceiling' => $ceiling,
            'derivedFrom' => 'unconditional_spell_effects',
            'conditionalCards' => $conditional,
            'scaledCards' => $scaled,
            'byCard' => $byCard,
        ];
    }

    /**
     * KPI 27 — the resources the deck adds to its own Rune Pool, derived instead of assumed.
     *
     * The mirror of KPI 13, on the currency nothing measured. `runesChannelled()` is a flat
     * 2 per turn (315.3.b) capped by the rune deck, and **42 corpus cards add resources on top
     * of it** — `Seal of Focus` exhausts for a Calm rune, `Honeyfruit` for any colour, the Ornn
     * legend for one earmarked at gear. A deck holding nine of them read exactly like a deck
     * holding none, and every rune-gated answer of the analysis understated it: `playability`,
     * `runeEconomy`, `screwRisk`, and every `payable` of KPI 20, 23 and 26.
     *
     * **A repeatable source is a rate, and it is never summed with a one-shot.** An `activated`
     * ability paying with an exhaust readies every Awaken Phase, so it adds its resource *every
     * turn* the permanent stands; a spell adds once and is gone. `perTurnCeiling` and
     * `oneShotTotal` are therefore two numbers rather than one — adding them would produce a
     * quantity the game has no name for, the mistake `combatModifiers()` avoids around Tank.
     *
     * Three more separations, each one measured on the corpus rather than assumed:
     *
     * - **`guaranteedPerTurn`** — the share **of the ceiling** coming from a source no draw has
     *   to find: the Champion Legend never leaves its zone (174.2) and the Chosen Champion
     *   starts outside the deck (103.2.a.1). A restricted source is not counted here, because
     *   it is not in the ceiling either — `Fire Below the Mountain` is both guaranteed *and*
     *   earmarked, and `byCard` is where that reads (`section: legend, restricted: true`).
     * - **`restrictedPerTurn`** — Ornn's rune carries a `useRestriction`: it pays for gear and
     *   for nothing else. Counting it as free resource would overstate every curve it touches,
     *   so it is reported apart and left out of the ceiling. This is the `banish` lesson of
     *   KPI 23 on the resource axis.
     * - **`conditionalCards`** — "when I hold, add a rune" (`Blue Sentinel`) needs the board to
     *   cooperate first. Same line `drawPotential()` draws.
     *
     * `byDomain` matters because a Calm rune is not a Mind rune: KPI 4 and KPI 10 both reason
     * on colours, and a ceiling that lost the colour could not feed them. A rainbow source is
     * keyed `any` rather than spread over the domains, which would invent six sources from one.
     * It breaks down **`perTurnCeiling` alone**: adding the one-shots into the same map would
     * rebuild the sum those two fields exist to keep apart.
     *
     * **What it is not.** It counts what the deck *could* add if every source were in play and
     * paid for — not a schedule. Whether a Seal is down by turn 3 is a play decision, and this
     * KPI deliberately does not feed `extraRunesByTurn`.
     *
     * @return array{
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
     * }
     */
    public function runePotential(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $totals = array_fill_keys(['perTurn', 'oneShot', 'guaranteed', 'restricted', 'conditional'], 0);
        $byDomain = [];
        $byCard = [];
        $cardsRead = 0;
        $withAst = 0;

        foreach ($this->sourcedCards($composition, $window) as $section => $pile) {
            foreach ($pile as $originId => $entry) {
                ++$cardsRead;
                $profile = $this->recursionProfiler->profile($entry['card']);
                $withAst += $profile->astAvailable ? 1 : 0;

                if ($profile->resourceSources === []) {
                    continue;
                }

                $row = $this->resourceRow($profile->resourceSources, $entry['quantity']);
                $totals['conditional'] += $row['conditional'] ? 1 : 0;

                if (!$row['conditional']) {
                    $bucket = $row['repeatable'] ? 'perTurn' : 'oneShot';
                    if ($row['restricted']) {
                        $totals['restricted'] += $row['total'];
                    } else {
                        $totals[$bucket] += $row['total'];
                        $totals['guaranteed'] += $section !== 'main' && $row['repeatable'] ? $row['total'] : 0;

                        // The colours describe the **rate**, not the rate plus the one-shots:
                        // a map summing the two would be the very quantity `perTurnCeiling`
                        // and `oneShotTotal` are kept apart to avoid.
                        foreach ($row['repeatable'] ? $row['domains'] : [] as $domain) {
                            $byDomain[$domain] = ($byDomain[$domain] ?? 0) + $row['total'];
                        }
                    }
                }

                $byCard[(string) $originId] = [
                    'name' => $window->cardName($entry['card'], (string) $originId),
                    'section' => $section,
                    'copies' => $entry['quantity'],
                    'perCopy' => $row['perCopy'],
                    'repeatable' => $row['repeatable'],
                    'restricted' => $row['restricted'],
                    'conditional' => $row['conditional'],
                    'domains' => $row['domains'],
                    'affordableFromTurn' => $this->affordableFromTurn($entry['card'], $window),
                ];
            }
        }

        ksort($byDomain);

        return [
            'perTurnCeiling' => $totals['perTurn'],
            'oneShotTotal' => $totals['oneShot'],
            'guaranteedPerTurn' => $totals['guaranteed'],
            'restrictedPerTurn' => $totals['restricted'],
            'conditionalCards' => $totals['conditional'],
            'derivedFrom' => 'resource_effects',
            'byDomain' => $byDomain,
            'byCard' => $byCard,
            'astCoverage' => ['cards' => $cardsRead, 'withAst' => $withAst],
        ];
    }

    /**
     * One card's resource sources collapsed to a row. A card carrying several takes the most
     * permissive reading of each axis — `Honeyfruit` gains a second, larger ability at 6 XP,
     * and a deck holding it can reach both.
     *
     * @param list<array{amount: int, resource: string, domain: string|null, repeatable: bool, restricted: bool, conditional: bool}> $sources
     *
     * @return array{perCopy: int, total: int, repeatable: bool, restricted: bool, conditional: bool, domains: list<string>}
     */
    private function resourceRow(array $sources, int $copies): array
    {
        $perCopy = 0;
        $repeatable = false;
        $restricted = true;
        $conditional = true;
        $domains = [];

        foreach ($sources as $source) {
            $perCopy = max($perCopy, $source['amount']);
            $repeatable = $repeatable || $source['repeatable'];
            // "All of them", so `restricted` means the card never yields a free resource, and
            // `conditional` that it never yields one without the board's help.
            $restricted = $restricted && $source['restricted'];
            $conditional = $conditional && $source['conditional'];
            $domains[] = $source['domain'] ?? 'any';
        }

        return [
            'perCopy' => $perCopy,
            'total' => $perCopy * $copies,
            'repeatable' => $repeatable,
            'restricted' => $restricted,
            'conditional' => $conditional,
            'domains' => array_values(array_unique($domains)),
        ];
    }


    /**
     * Les cartes susceptibles de piocher, main deck **et** piles jamais tirées, aplaties par
     * identifiant.
     *
     * `sourcedCards()` rend des sections parce que `runePotential` en a besoin — d'où vient une
     * ressource change ce qu'elle vaut. Ici la section n'apporte rien : une pioche est une
     * pioche. La copie de Champion Zone s'ajoute donc aux copies du main deck du même nom
     * plutôt que de compter comme une carte de plus (103.2.a.1 autorise expressément les deux).
     *
     * @return array<string, array{card: CardRiftbound, quantity: int}>
     */
    private function drawSources(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $sources = [];
        foreach ($this->sourcedCards($composition, $window) as $pile) {
            foreach ($pile as $originId => $entry) {
                $sources[(string) $originId] = [
                    'card' => $entry['card'],
                    'quantity' => ($sources[(string) $originId]['quantity'] ?? 0) + $entry['quantity'],
                ];
            }
        }

        return $sources;
    }

    /**
     * The sections a resource source can sit in. The Champion Legend is the reason this is not
     * `targetCards()` alone: Ornn adds a resource from a zone no draw ever reaches.
     *
     * @return array<string, array<string, array{card: CardRiftbound, quantity: int}>>
     */
    private function sourcedCards(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $piles = ['main' => $window->targetCards($composition)];

        foreach (['champion' => $composition->chosenChampion, 'legend' => $composition->championLegend] as $s => $c) {
            $piles[$s] = $c === null ? [] : [(string) $c->getOriginId() => ['card' => $c, 'quantity' => 1]];
        }

        return $piles;
    }

    /**
     * Earliest analysed turn whose channelled runes cover the card's total cost, or `null`
     * when the window never does. Deterministic — the number of runes channelled is fixed by
     * the rules (315.3.b), so this is a fact rather than a probability.
     */
    private function affordableFromTurn(CardRiftbound $card, RiftboundAnalysisWindow $window): ?int
    {
        foreach ($window->turns as $turn) {
            if ($card->getConvertedCost() <= $window->runesChannelled($turn)) {
                return $turn;
            }
        }

        return null;
    }
}
