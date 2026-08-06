<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Kpi;

use App\Core\Card\Legality\BannedCards;
use App\Core\Math\Hypergeometric;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundDeckComposition;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundRecursionProfiler;
use App\Plugin\Riftbound\Service\DeckBuild\RiftboundDomainIdentity;

/**
 * The KPI that read **permissions** rather than a pile: what the deck is allowed to do, and
 * when.
 *
 * Every other family answers a question of the form "what will I have drawn, and can I pay
 * for it". Both of these answer a question the rules pose before any card is drawn:
 *
 * - **When may I act?** `Action` (806) and `Reaction` (813) are the rulebook's *Permissive*
 *   keywords: they grant permission to play a card or activate an ability on **another
 *   player's turn**, and they alter no instruction whatsoever (806.3, 813.3). Every other KPI
 *   silently assumes a deck acts on its own turn only, so the entire interactive half of the
 *   game was outside the model.
 * - **What may I contain, and what do I always have?** The Champion Legend dictates the
 *   deck's **Domain Identity** (103.1.b), which is the permission every colour KPI operates
 *   inside without ever naming it, and it sits in the Legend Zone from setup to the end
 *   (174.2.b) carrying abilities of its own (174.6-174.8).
 *
 * The rulebook itself puts the two subjects in one sentence: 806.1.a and 813.1.a both list
 * "Cards, Rune Abilities, **Legend Abilities** or Permanent Abilities" as the places a
 * permissive keyword lives, and the Shen legend of the corpus is literally an `[Action]`
 * ability. That is the join, not a filing convenience.
 *
 * A family of its own rather than more methods on `RiftboundResourceKpi`: that class is at
 * the ceiling `.agent/conventions.md` sets, the same reason `RiftboundBoardKpi` was split
 * off. The remaining permissive keywords the corpus carries — Quick-Draw (819), Ambush
 * (822) — belong here when they are modelled.
 */
final class RiftboundPermissionKpi
{
    /**
     * The two Permissive keywords, in the order the rules nest them: Reaction "grants the
     * corresponding card or effect all abilities and permissions of Action" (813.1.b), so a
     * card carrying Reaction can do everything Action allows and more. They are counted apart
     * because the windows differ — Action reaches Showdowns (806.1.b), Reaction reaches any
     * Closed State (813.1.c) — but a card is only ever *one* open card.
     */
    private const ACTION = 'action';
    private const REACTION = 'reaction';

    public function __construct(
        private readonly Hypergeometric $hypergeometric,
        private readonly RiftboundRecursionProfiler $recursionProfiler,
        private readonly RiftboundCardAstReader $astReader,
        // The one implementation of "does 103.1.b let this card into this deck". KPI 22 used
        // to carry its own, and the two had already drifted: this one exempts the `colorless`
        // domain (163.1.a — a card the rules describe as having *none*), the copy here did
        // not. No corpus deck plays one of the 78 colorless cards in its main deck, so the
        // divergence was worth nothing today and a wrong answer the day one does.
        private readonly RiftboundDomainIdentity $domainIdentity,
    ) {
    }

    /**
     * KPI 20 — what the deck can do on the **opponent's** turn.
     *
     * Nothing else in this analysis knows that a turn belongs to someone. `playability()`
     * asks whether a card can be paid for by turn T, the draw family asks whether it has been
     * seen — both answer for a player acting on their own turn, which is the only mode the
     * model had. Yet 146 cards of the corpus print a Permissive keyword, and a deck holding
     * none of them cannot answer a spell, ever, at any price.
     *
     * Three counts, and the split matters:
     *
     * - `reactionCopies` — copies printing `[Reaction]`: playable during Closed States on any
     *   player's turn (813.1.c.1), which is the widest permission in the game;
     * - `actionCopies` — copies printing `[Action]` and not Reaction: playable during
     *   Showdowns only (806.1.c.1). A narrower window, and one the opponent partly controls;
     * - `abilityOpenCopies` — copies whose *ability* is permissive rather than the card
     *   (806.1.a). **These are not interaction held in hand**: the permanent has to already be
     *   on the board and its cost still payable, so they are reported beside the others and
     *   never added into `openCopies`.
     *
     * **`payable` is an upper bound, and knowingly so.** It asks whether an open card is in
     * hand *and* its cost is within the runes channelled by turn T. But answering on the
     * opponent's turn means those runes must still be **ready** — a player who spent their own
     * turn casting has nothing left to answer with. Holding runes up is a decision, and this
     * layer never takes a decision (the same line `boardPressure()` draws when it refuses to
     * pick a board). So read `payable` as "the deck *could* have answered", not "it did".
     *
     * Colour is left out for the same reason `roleDensity()` leaves it out: this is a question
     * about a *set* of cards, and a set has no single Domain to test the rune split against.
     * `playability()` answers colour per card, and the two are meant to be read together.
     *
     * @return array{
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
     * }
     */
    public function interactionSpeed(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $open = $this->openCards($composition, $window);

        $copies = 0;
        $abilityCopies = 0;
        $costs = [];
        $byCard = [];

        foreach ($open['cards'] as $originId => $card) {
            $byCard[$originId] = $card;
            if ($card['scope'] === 'ability') {
                $abilityCopies += $card['copies'];

                continue;
            }

            $copies += $card['copies'];
            $costs[] = ['cost' => $card['cost'], 'copies' => $card['copies']];
        }

        return [
            'openCopies' => $copies,
            'openShare' => $window->round(
                $window->mainDeckSize > 0 ? $copies / $window->mainDeckSize : 0.0,
            ),
            'reactionCopies' => $open['reactionCopies'],
            'actionCopies' => $open['actionCopies'],
            'abilityOpenCopies' => $abilityCopies,
            'cheapestCost' => $costs === [] ? null : min(array_column($costs, 'cost')),
            'meanCost' => $window->round($this->meanCost($costs)),
            'astCoverage' => ['cards' => $open['cardsRead'], 'withAst' => $open['withAst']],
            'byCard' => $byCard,
            'byTurn' => $this->interactionByTurn($costs, $copies, $window),
        ];
    }

    /**
     * KPI 22 — the Champion Legend: the permission every other KPI works inside, and the one
     * game object that is never drawn for.
     *
     * The Legend was the last thing `RiftboundDeckComposition` carried that no KPI read. It
     * is not an oversight of scale — there is exactly one per deck — but of *kind*: it is
     * never shuffled in (174.2), never played (174.2.a), cannot be killed or moved (174.3,
     * 174.4), and stays in the Legend Zone for the whole game (174.2.b). Every family here
     * samples a pile, and the Legend is in no pile.
     *
     * Two readings, and they answer different questions.
     *
     * **The identity.** `identityDomains` are the Legend's Domains, and rule 103.1.b.1 makes
     * them the closed set every other card in the deck must abide by: a single-Domain card is
     * legal in the matching identity (103.1.b.3), a multi-Domain card only where the identity
     * contains *all* of its Domains (103.1.b.4), and the Rune Deck is bound by the same set
     * (103.3.a.1). KPI 4, 10 and 15 all measure colour against the rune split without ever
     * naming the ceiling that split is drawn from — this is that ceiling.
     *
     * `unusedDomains` is the reading with teeth: an identity Domain the Rune Deck stocks **no
     * runes of**. Every card demanding Power of it is then uncastable for the whole game, not
     * merely unlikely, and no probability in this analysis would show it — KPI 10 would report
     * a colour term of 0 card by card without ever saying they share one cause.
     *
     * `offIdentityCopies` counts main deck copies outside the identity. It should be zero, and
     * it is reported rather than enforced: this analyser applies no deck-construction rule
     * (see the sideboard note in `document/deck-analyse/README.md`), and 103.1.b.5 lets game
     * effects add cards irrespective of their Domains. A non-zero count is a fact about the
     * list, for the reader to judge.
     *
     * **The engine.** A Legend can carry passive, triggered and activated abilities (174.6 to
     * 174.8), and an activated one is a repeatable play available from the first turn its cost
     * is covered — the same guaranteed access the Chosen Champion has from the Champion Zone,
     * except the Legend never leaves. `engineFromTurn` is the earliest analysed turn any of
     * its activated abilities is payable; `openAbilities` counts those carrying a permissive
     * keyword, which is interaction the deck holds without drawing a card.
     *
     * **What it is not.** It reports the cost and the timing, never what the ability does —
     * that lives in the AST, and whether activating it is worth a turn is a decision. The
     * exhaust cost most Legend abilities carry limits them to once per turn; this KPI does not
     * model how often it is actually paid, for the same reason `extraDrawsByTurn` is an input.
     *
     * @return array{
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
     *         grantedKeywordIds: list<string>,
     *         modifiesMight: bool,
     *         availableFromTurn: int|null
     *     }>,
     *     engineFromTurn: int|null,
     *     openAbilities: int
     * }
     */
    public function legendProfile(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $legend = $composition->championLegend;
        $originId = $legend?->getOriginId();
        $domains = $legend === null ? [] : $window->domainIds($legend);
        $abilities = $this->legendAbilities($originId, $window);

        $activated = array_filter($abilities, static fn (array $a): bool => $a['availableFromTurn'] !== null);
        $open = array_filter($abilities, static fn (array $a): bool => $a['permissiveKeywordIds'] !== []);

        return [
            'originId' => $originId,
            'name' => $legend === null ? null : $window->cardName($legend, (string) $originId),
            'astAvailable' => $originId !== null && $this->astReader->read($originId) !== null,
            'identityDomains' => $domains,
            'championTags' => $legend === null ? [] : $this->recursionProfiler->profile($legend)->tagIds,
            'championTagMatch' => $this->championTagMatch($composition),
            'identity' => $this->identityConformity($composition, $window, $domains),
            'abilities' => $abilities,
            'engineFromTurn' => $activated === [] ? null : min(array_column($activated, 'availableFromTurn')),
            'openAbilities' => count($open),
        ];
    }

    /**
     * KPI 25 — the copies the deck is not allowed to play.
     *
     * `Card::$banned` was the last column of the `cards` table no KPI read, and it is the one
     * field of that table **no importer writes**: the card source carries no legality
     * information, so it is entered by hand and survives the reimports that overwrite
     * everything else (`.agent/database.md`). A field maintained by hand and read by nothing
     * is a field that silently rots.
     *
     * It belongs with the Domain Identity rather than beside a probability, because it
     * answers the same question: **what may this deck contain.** 103.1.b.1 gives one half —
     * the Domains — and the banlist gives the other.
     *
     * **Reported, never enforced**, exactly like `offIdentityCopies`. This analyser applies no
     * construction rule; refusing to analyse a deck holding a banned card would answer a
     * different question from the one asked, and a deck played privately is a legitimate
     * thing to want numbers about.
     *
     * Every section is counted, not only the main deck: a banned card in the sideboard is
     * just as illegal in a sanctioned game, and the substitution machinery would happily move
     * it into the main deck.
     *
     * **The banlist arrives, it is not fetched.** `$banned` names which list answered — a
     * `card_legality` format, or the `Card::$banned` flag that names none (103.2.e makes the
     * format part of the question). The KPI stays a pure function of what it is handed: the
     * caller owns the database, this owns the counting, and a KPI that queried would be a KPI
     * whose result depended on the wiring rather than on the deck.
     *
     * `format` therefore stops being permanently `null` without ever being invented: it is
     * null exactly when the answer came from the flag, and `source` says which of the two it
     * was — so "0 banned copies" can no longer be read as "checked against a real banlist"
     * when no banlist was entered.
     *
     * @return array{
     *     legal: bool,
     *     format: string|null,
     *     source: string,
     *     bannedCopies: int,
     *     bannedCards: array<string, array{name: string, copies: int, sections: list<string>}>,
     *     bySection: array<string, int>
     * }
     */
    public function legality(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        BannedCards $banned,
    ): array {
        $bannedCards = [];
        $bySection = [];
        $copies = 0;

        foreach ($this->sections($composition) as $section => $pile) {
            $bySection[$section] = 0;
            foreach ($pile as $originId => $entry) {
                if (!$banned->isBanned($entry['card'])) {
                    continue;
                }

                $originId = (string) $originId;
                $quantity = $entry['quantity'];
                $copies += $quantity;
                $bySection[$section] += $quantity;

                $seen = $bannedCards[$originId] ?? [
                    'name' => $window->cardName($entry['card'], $originId),
                    'copies' => 0,
                    'sections' => [],
                ];
                $seen['copies'] += $quantity;
                $seen['sections'][] = $section;
                $bannedCards[$originId] = $seen;
            }
        }

        ksort($bannedCards);

        return [
            'legal' => $copies === 0,
            // Null when the answer came from the flag, which names no format and never could.
            // A reader must handle the absence rather than be handed a plausible name for it.
            'format' => $banned->format,
            'source' => $banned->source,
            'bannedCopies' => $copies,
            'bannedCards' => $bannedCards,
            'bySection' => $bySection,
        ];
    }

    /**
     * Every pile of the deck, keyed by section id — the same six the composition snapshot
     * uses, so a banned copy is reported under the section a reader will look for it in.
     *
     * @return array<string, array<string, array{card: \App\Plugin\Riftbound\Entity\CardRiftbound, quantity: int}>>
     */
    private function sections(RiftboundDeckComposition $composition): array
    {
        $single = static function (?object $card): array {
            $originId = $card?->getOriginId();

            return $originId === null || $originId === '' ? [] : [$originId => ['card' => $card, 'quantity' => 1]];
        };

        return [
            'legend' => $single($composition->championLegend),
            'champion' => $single($composition->chosenChampion),
            'main' => $composition->mainCards,
            'rune' => $composition->runeCards,
            'battlefield' => $composition->battlefields,
            'sideboard' => $composition->sideboardCards,
        ];
    }

    /**
     * Main deck cards carrying a Permissive keyword, keyed by origin id.
     *
     * A card printing the keyword is `scope: card` — it is playable from hand on the
     * opponent's turn. A card whose *ability* carries it is `scope: ability`, and is kept
     * apart everywhere downstream. When a card is both, the card-level permission wins: it is
     * the stronger claim, and counting it twice would inflate the deck's answer count.
     *
     * @return array{
     *     cards: array<string, array{name: string, copies: int, cost: int, keywords: list<string>, scope: string}>,
     *     reactionCopies: int,
     *     actionCopies: int,
     *     withAst: int,
     *     cardsRead: int
     * }
     */
    private function openCards(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
    ): array {
        $cards = [];
        $reactionCopies = 0;
        $actionCopies = 0;
        $withAst = 0;
        $total = 0;

        foreach ($window->targetCards($composition) as $originId => $entry) {
            ++$total;
            $profile = $this->recursionProfiler->profile($entry['card']);
            $withAst += $profile->astAvailable ? 1 : 0;

            $printed = $this->permissiveKeywords(array_keys($profile->printedKeywords));
            $granted = $this->permissiveKeywords($profile->abilityKeywordIds);
            if ($printed === [] && $granted === []) {
                continue;
            }

            $scope = $printed === [] ? 'ability' : 'card';
            $keywords = $printed === [] ? $granted : $printed;

            if ($scope === 'card') {
                // Rule 813.1.b: Reaction includes Action's permissions, so a card carrying
                // both is a Reaction card, never one of each.
                $reaction = in_array(self::REACTION, $keywords, true);
                $reactionCopies += $reaction ? $entry['quantity'] : 0;
                $actionCopies += $reaction ? 0 : $entry['quantity'];
            }

            $cards[$originId] = [
                'name' => $window->cardName($entry['card'], (string) $originId),
                'copies' => $entry['quantity'],
                'cost' => $entry['card']->getConvertedCost(),
                'keywords' => $keywords,
                'scope' => $scope,
            ];
        }

        return [
            'cards' => $cards,
            'reactionCopies' => $reactionCopies,
            'actionCopies' => $actionCopies,
            'withAst' => $withAst,
            'cardsRead' => $total,
        ];
    }

    /**
     * @param list<string> $keywordIds
     *
     * @return list<string>
     */
    private function permissiveKeywords(array $keywordIds): array
    {
        return array_values(array_intersect($keywordIds, [self::ACTION, self::REACTION]));
    }

    /**
     * P(at least one open card in hand) by turn, and the same restricted to the ones the
     * turn's runes cover. Both are draws from the main deck alone, so they are an
     * `atLeastOne` over a group — the same shape as `roleDensity()`.
     *
     * @param list<array{cost: int, copies: int}> $costs
     *
     * @return array<int, array{
     *     runesChannelled: int, affordableCopies: int, inHand: float, payable: float
     * }>
     */
    private function interactionByTurn(array $costs, int $openCopies, RiftboundAnalysisWindow $window): array
    {
        $byTurn = [];
        foreach ($window->turns as $turn) {
            $channelled = $window->runesChannelled($turn);
            $seen = $window->cardsSeen($turn);

            $affordable = 0;
            foreach ($costs as $card) {
                $affordable += $card['cost'] <= $channelled ? $card['copies'] : 0;
            }

            $byTurn[$turn] = [
                'runesChannelled' => $channelled,
                'affordableCopies' => $affordable,
                'inHand' => $window->round(
                    $this->hypergeometric->atLeastOne($window->mainDeckSize, $openCopies, $seen),
                ),
                'payable' => $window->round(
                    $this->hypergeometric->atLeastOne($window->mainDeckSize, $affordable, $seen),
                ),
            ];
        }

        return $byTurn;
    }

    /**
     * @param list<array{cost: int, copies: int}> $costs
     */
    private function meanCost(array $costs): float
    {
        $copies = array_sum(array_column($costs, 'copies'));
        if ($copies === 0) {
            return 0.0;
        }

        $total = 0;
        foreach ($costs as $card) {
            $total += $card['cost'] * $card['copies'];
        }

        return $total / $copies;
    }

    /**
     * How much of the deck sits inside the Legend's Domain Identity.
     *
     * A card with no Domain at all is inside every identity — it demands no colour, which is
     * the same reading `domainBalance()` gives its `colourlessCopies`. A multi-Domain card
     * needs *all* of its Domains covered (103.1.b.4), which is why the test is a subset test
     * and not an intersection.
     *
     * @param list<string> $identityDomains
     *
     * @return array{
     *     runeDeckSize: int,
     *     runesInIdentity: int,
     *     unusedDomains: list<string>,
     *     mainCopies: int,
     *     offIdentityCopies: int,
     *     offIdentityCards: array<string, string>
     * }
     */
    private function identityConformity(
        RiftboundDeckComposition $composition,
        RiftboundAnalysisWindow $window,
        array $identityDomains,
    ): array {
        // The window's split, not the composition's: `runeSplit` is an overridable parameter,
        // and the whole point of overriding it is to ask what a different build would look
        // like. Reading the composition here would answer about the deck on disk instead.
        $unused = [];
        foreach ($identityDomains as $domain) {
            if (($window->runeSplit[$domain] ?? 0) === 0) {
                $unused[] = $domain;
            }
        }

        $mainCopies = 0;
        $offCopies = 0;
        $offCards = [];
        foreach ($composition->mainCards as $originId => $entry) {
            $mainCopies += $entry['quantity'];
            if ($this->domainIdentity->allows($entry['card'], $identityDomains)) {
                continue;
            }

            $offCopies += $entry['quantity'];
            $offCards[$originId] = $window->cardName($entry['card'], (string) $originId);
        }

        return [
            'runeDeckSize' => $window->runeDeckSize,
            'runesInIdentity' => $window->runesInDomains($identityDomains),
            'unusedDomains' => $unused,
            'mainCopies' => $mainCopies,
            'offIdentityCopies' => $offCopies,
            'offIdentityCards' => $offCards,
        ];
    }

    /**
     * Rule 103.2.a.2: the Chosen Champion must be a champion unit whose champion tag matches
     * one on the Legend. `null` when either side is missing — an unknown answer, not a false
     * one.
     */
    private function championTagMatch(RiftboundDeckComposition $composition): ?bool
    {
        $legend = $composition->championLegend;
        $champion = $composition->chosenChampion;
        if ($legend === null || $champion === null) {
            return null;
        }

        $legendTags = $this->recursionProfiler->profile($legend)->tagIds;
        $championTags = $this->recursionProfiler->profile($champion)->tagIds;

        return array_intersect($legendTags, $championTags) !== [];
    }

    /**
     * The Legend's abilities, with the runes each asks for.
     *
     * The cost is `max(energy, power)` for the reason `CardRiftbound::getConvertedCost()`
     * lays out at length: Energy exhausts a rune (164.2.a) and Power recycles one (164.2.b),
     * and the same rune can do both, so the two halves are not added. `availableFromTurn` is
     * only computed for activated abilities — a triggered or passive one has no cost the
     * player chooses to pay, so "from which turn" is not a question about it.
     *
     * @return list<array{
     *     kind: string,
     *     energy: int,
     *     power: int,
     *     cost: int,
     *     exhausts: bool,
     *     permissiveKeywordIds: list<string>,
     *     grantedKeywordIds: list<string>,
     *     modifiesMight: bool,
     *     availableFromTurn: int|null
     * }>
     */
    private function legendAbilities(?string $originId, RiftboundAnalysisWindow $window): array
    {
        $ast = $originId === null ? null : $this->astReader->read($originId);
        $abilities = $ast['abilities'] ?? null;
        if (!is_array($abilities)) {
            return [];
        }

        $read = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability)) {
                continue;
            }

            $cost = $this->abilityCost($ability['costs'] ?? []);
            $kind = is_string($ability['kind'] ?? null) ? $ability['kind'] : 'unknown';
            $runes = max($cost['energy'], $cost['power']);

            $read[] = [
                'kind' => $kind,
                'energy' => $cost['energy'],
                'power' => $cost['power'],
                'cost' => $runes,
                'exhausts' => $cost['exhausts'],
                'permissiveKeywordIds' => $this->stringList($ability['permissiveKeywordIds'] ?? []),
                'grantedKeywordIds' => $this->grantedKeywordIds($ability),
                'modifiesMight' => $this->modifiesMight($ability),
                'availableFromTurn' => $kind === 'activated' ? $this->firstTurnAffording($runes, $window) : null,
            ];
        }

        return $read;
    }

    /**
     * The keywords one Legend ability hands out.
     *
     * **This does not cross the line the section below draws.** Saying *which keyword* an
     * ability grants is reading the artifact's `grantedKeywordId`, the same kind of fact as
     * its cost and its timing. Saying whether activating it is worth a turn would be a
     * decision, and that is still not here.
     *
     * It earns its place because a Legend's grant is the one instance of the mechanic with
     * **no draw variance at all**: it is in play from turn 1 of every game, in every deck
     * running that Legend. `RiftboundBoardKpi::grantingCopies()` counts the main deck, which
     * by construction cannot see it — a Legend is not a card of the deck it constrains.
     *
     * @param array<array-key, mixed> $ability
     *
     * @return list<string>
     */
    private function grantedKeywordIds(array $ability): array
    {
        $ids = [];
        array_walk_recursive(
            $ability,
            static function ($value, $key) use (&$ids): void {
                if ($key === 'grantedKeywordId' && is_string($value)) {
                    $ids[] = $value;
                }
            },
        );

        return array_values(array_unique($ids));
    }

    /**
     * Whether this Legend ability moves Might on a body — a flag, never a number.
     *
     * Same boundary as `grantedKeywordIds()`, and the same reason to be here rather than in
     * [KPI 21](kpi-board.md#kpi-21): `modifierCopies` counts the main deck, and 12 corpus
     * Legends modify Might from a zone the deck is never drawn from (174.2.b).
     *
     * A flag and not a count because a Legend is one card: "how many copies" has one answer,
     * and it is 1. A flag and not an amount for the reason
     * [étape 9](../document/deck-analyse/roadmap.md#etape-9) exists — `condition` is `null` on
     * every Might modifier of the corpus, so the number would carry a defect the flag does not.
     *
     * @param array<array-key, mixed> $ability
     */
    private function modifiesMight(array $ability): bool
    {
        $found = false;
        foreach ($this->findMightModifiers($ability) as $_) {
            $found = true;
            break;
        }

        return $found;
    }

    /**
     * @param array<array-key, mixed> $node
     *
     * @return iterable<array<array-key, mixed>>
     */
    private function findMightModifiers(array $node): iterable
    {
        if (in_array($node['operation'] ?? null, ['increase', 'decrease'], true)
            && ($node['attribute'] ?? null) === 'might') {
            yield $node;
        }

        foreach ($node as $child) {
            if (is_array($child)) {
                yield from $this->findMightModifiers($child);
            }
        }
    }

    /**
     * @param mixed $costs
     *
     * @return array{energy: int, power: int, exhausts: bool}
     */
    private function abilityCost($costs): array
    {
        $energy = 0;
        $power = 0;
        $exhausts = false;

        foreach (is_array($costs) ? $costs : [] as $cost) {
            if (!is_array($cost)) {
                continue;
            }

            if (($cost['kind'] ?? null) === 'exhaust') {
                $exhausts = true;

                continue;
            }

            $amount = is_int($cost['amount'] ?? null) ? $cost['amount'] : 0;
            match ($cost['resource'] ?? null) {
                'energy' => $energy += $amount,
                'power' => $power += $amount,
                default => null,
            };
        }

        return ['energy' => $energy, 'power' => $power, 'exhausts' => $exhausts];
    }

    private function firstTurnAffording(int $cost, RiftboundAnalysisWindow $window): ?int
    {
        foreach ($window->turns as $turn) {
            if ($cost <= $window->runesChannelled($turn)) {
                return $turn;
            }
        }

        return null;
    }

    /**
     * @param mixed $values
     *
     * @return list<string>
     */
    private function stringList($values): array
    {
        return array_values(array_filter(is_array($values) ? $values : [], 'is_string'));
    }
}
