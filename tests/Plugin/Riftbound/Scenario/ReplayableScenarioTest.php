<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Scenario;

use App\Core\Deck\Entity\Deck;
use App\Core\Deck\Entity\DeckCard;
use App\Core\Game\Entity\Domain;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Decision\Mulligan\DeclaredMulliganPolicy;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepHandPolicy;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **The replayable scenario test** — `seed + decks + an ordered list of intents` in, `the suite of
 * step identifiers + the final state` out, over the dry-run path the simulator uses.
 *
 * `.agent/roadmap.md` asked for it in one line and named what it buys: *"c'est le test qui attrape
 * une position sautée, et rien ne le fait aujourd'hui — les tests du moteur sont unitaires,
 * position par position."* A unit test per position proves each position works and cannot prove
 * the turn visits them; only a whole run compared against a hand-written list can.
 *
 * Two families of assertion, and they answer different questions:
 *
 * | | |
 * |---|---|
 * | **completeness** | the run took *these* steps, in *this* order — the hand-written list |
 * | **determinism** | the same triplet run twice gave the same steps and the same state |
 *
 * The second is §76's Event/Command Replay reduced to the property that makes it true: if a game
 * is a pure function of `seed + decks + decisions`, replaying it is re-running it, and no journal
 * of random draws has to exist (README arbitrage, `Boardgame::randomizerFor()` —
 * `GameScenarioRunner` says why that is what makes this test writable at all).
 *
 * **Adding a scenario is adding one static method and one line of the provider.** That is the
 * design constraint, not a convenience: slices 02 to 06 each land their own scenario in the commit
 * that lands their steps, and a family that cost a hundred-line test method per scenario would
 * stop being fed by the second one.
 *
 * **The step lists are written by hand and the final states are not derived either.** Deriving an
 * expected sequence from `TurnPosition::sequence()` — the very list the engine walks — would make
 * this test agree with itself, which is the trap `RiftboundTurnEngineTest` names. The two
 * Battlefield identifiers in each expectation are the one exception and they are *measured*: rule
 * 487.5 selects at random, so nothing can hand-derive them, and their job here is the job of
 * `resources/deck-baseline/` — to move visibly if the selection ever drifts.
 */
final class ReplayableScenarioTest extends TestCase
{
    /** Rule 116 — four cards, from a Main Deck of 39. */
    private const MAIN_DECK_SIZE = 39;

    /** L'unité blessée des deux scénarios du Cleanup — un `cardId` d'aucun deck, voir `wound()`. */
    private const WOUNDED = 'a-wounded-unit';

    /** L'unité porteuse des scénarios d'attache (718), Might imprimé 3. */
    private const EQUIPPED = 'an-equipped-unit';

    /** L'Equipment qu'on lui attache (150.2), Might Bonus +3 et aucune Might à lui (150.4). */
    private const GEAR = 'an-equipment';

    /** 363 / 740.1.a — « *Other friendly units have +2 [M]* », Might imprimé 3 (task-43). */
    private const COMMANDER = 'a-commanding-unit';

    /** L'unité que le siège 1 tient déjà au Battlefield 0 — voir `#unite-posee`. */
    private const DEFENDER = 'a-defending-unit';

    /**
     * Rules 315-317 for one whole turn, then 317.3 handing over and the next turn running as far
     * as the rules can take it without asking anyone.
     *
     * A scenario ends at the first question it does not answer, so a single `pass` reaches the
     * *second* turn's Main Phase — and that is the point: the handover, the change of Turn Player
     * and 487.7's extra Rune for the seat going second are all inside the same run.
     */
    private static function aFullFirstTurn(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [['seat' => 0, 'action' => RiftboundTurnEngine::PASS]],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
            ],
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 2, channelled: true),
                    // Rule 487.7: three runes, once, for the seat going second.
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
        );
    }

    /**
     * Rule 306 twice — the Turn Player changes at the end of a turn, and changes back.
     *
     * It is the scenario that would catch a handover which alternated once and then stuck, and the
     * one that holds 487.7 to "their **first** Channel Phase": seat 0 channels two again on turn 3.
     */
    private static function twoFullTurns(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 6, mainDeck: 33, runeDeck: 8, base: 4, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
        );
    }

    /**
     * Rule 115 — turn order comes out of the seed, not out of the seat index.
     *
     * Seed 7 gives the first turn to seat 1, so every step of turn 1 names seat 1 and the extra
     * Rune of 487.7 goes to seat 0. Nothing else about the scenario changes, which is what makes
     * it worth its place: a run that quietly assumed "seat 0 opens" passes every other scenario
     * in this family.
     */
    private static function theSecondSeatLeadsOff(): GameScenario
    {
        return new GameScenario(
            seed: 7,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [['seat' => 1, 'action' => RiftboundTurnEngine::PASS]],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 1),
                'T1 s1 [main] pass',
                'T1 s1 [ending/ending_step] ending:effects',
                'T1 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 0),
            ],
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 0,
                firstPlayer: 1,
                battlefields: ['field-0-0', 'field-1-0'],
                seats: [
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 2, channelled: true),
                ],
            ),
        );
    }

    /**
     * Rule 117 into rule 417.5 — a two-card Mulligan consumes randomness of its own, and the turn
     * that follows must not notice.
     *
     * The expectation is **the same final facts as `aFullFirstTurn`**, deliberately: 417.1 puts the
     * set-aside cards back at the bottom of the Main Deck and 117.2 draws back up to four, so no
     * count anywhere moves. What does move is the payload — the card order — which is exactly why
     * `ScenarioRun` carries both and why the determinism assertion cannot rest on the facts alone.
     */
    private static function afterATwoCardMulligan(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: static fn (): array => [
                0 => new DeclaredMulliganPolicy([0, 1]),
                1 => new KeepHandPolicy(),
            ],
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: $first->expectedFacts,
        );
    }

    /**
     * **Rule 353 — la première carte jouée d'une partie de ce moteur.**
     *
     * Il faut trois tours pour y arriver et c'est le sujet : une unité vanilla du corpus coûte au
     * moins 3 Energy, une rune en produit une (164.2.a), et un tour en channelle deux (315.3.b).
     * Le scénario passe donc les deux premiers tours, et le troisième joue.
     *
     * Ce qu'il verrouille, et qu'aucun test unitaire ne peut dire : **jouer une unité est UN pas**.
     * La 337.2 la fait résoudre dès sa finalisation, donc aucune fenêtre de Reaction ne s'ouvre et
     * aucun pas ne se glisse entre le paiement et l'arrivée sur le plateau. Une liste de pas qui en
     * porterait deux serait le signe qu'on a implémenté la fenêtre que le règlement n'ouvre pas.
     *
     * L'identifiant d'instance est **mesuré**, comme les deux Battlefields : le rang de la copie
     * jouée sort du mélange de la 114, donc rien ne le dérive à la main, et son rôle est de bouger
     * visiblement si le mélange dérive.
     */
    private static function aUnitPlayedOnTheThirdTurn(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'play', 'energy' => 3],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7:base',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // Une carte de moins en main, une de plus à la Base — et QUATRE cartes
                    // épuisées : les trois runes qui ont payé (164.2.a) et l'unité elle-même,
                    // qui entre épuisée (359.2.c).
                    0 => self::seat(hand: 5, mainDeck: 33, runeDeck: 8, base: 5, exhausted: 4, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
        );
    }

    /**
     * **420.1.a / 108.3.d — le Chosen Champion se joue depuis SA zone**, et c'est le même
     * processus.
     *
     * ```
     * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion
     *          zone.
     * ```
     *
     * Le jumeau de {@see self::aUnitPlayedOnTheThirdTurn()} à un mot près — l'intent déclare son
     * origine (`GameScenarioRunner` `#origine-declaree`) — et c'est cette **ressemblance** qui est
     * le résultat : la suite de pas est la même, la carte entre épuisée à la Location déclarée
     * (359.2.c), et rien du Process of Play ne change parce que la zone d'origine change.
     *
     * La seule différence dans l'état final est celle qu'on attend : la main n'a **pas** perdu de
     * carte (6 au lieu de 5), parce que la carte jouée venait d'ailleurs.
     */
    private static function theChosenChampionPlayedFromItsZone(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'play', 'energy' => 3, 'from' => 'champion_zone'],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:champion-0:0:base',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // La main est INTACTE — six cartes — là où le scénario jumeau en perd une : la
                    // carte jouée venait de la Champion Zone (108.3.b), qui est vide désormais.
                    // Quatre cartes épuisées comme là-bas : les trois runes et le champion lui-même.
                    0 => self::seat(hand: 6, mainDeck: 33, runeDeck: 8, base: 5, exhausted: 4, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
        );
    }

    /**
     * **445.2.a → 358.5 — une carte posée puis REPRISE, et la main comme si de rien n'était.**
     *
     * ```
     * 445.2.a. If the instruction to Pay resources is part of paying costs for a card or ability,
     *          choosing not to pay those resources will cause the act of playing the card or
     *          ability to be undone.
     * ```
     *
     * Deux pas et un aller-retour : `pose` met la carte sur la Chain sans rien payer (354, l'item
     * reste Pending), `unplay` la reprend. Ce que ce scénario tient et qu'aucun test unitaire ne
     * peut tenir, c'est **l'état final** — il est celui d'une main qui n'a rien fait : six cartes,
     * trois runes prêtes, Chain vide. Le seul écart avec un tour où le siège aurait passé est
     * l'absence de la fin de tour, puisque la Main Phase attend toujours ce siège.
     *
     * **Aucune rune n'est tapée**, et c'est ce qui rend le scénario lisible : `exhausted: 0` dit que
     * rien n'a été dépensé ni rendu. Le retour des runes est éprouvé là où il vit
     * (`RiftboundPaymentActionTest`), la couche session étant la seule à savoir ce qu'une carte
     * ajoute.
     */
    /**
     * **377 / 402.1 → 407 — une capacité activée pose son item, ouvre la fenêtre, et NE DÉPLACE
     * RIEN.**
     *
     * <a id="scenario-activation"></a>
     * C'est le seul scénario de cette famille dont la carte du geste **ne bouge pas d'une zone**, et
     * c'est ce qu'il éprouve : l'unité posée au tour 3 est encore à la Base au tour 5, la Chain a
     * porté un item de plus, et **rien n'est allé au Trash** (407.5, à l'inverse d'un sort que la
     * 359.3.d y envoie).
     *
     * **Il éprouve aussi ce que la Chain fait autour**, et c'est ce qu'un test unitaire ne voit pas :
     * la 407.4 ouvre la même fenêtre qu'un sort, donc les **deux** sièges passent Priority avant que
     * l'item ne résolve, et la suite des pas le montre — trois pas là où une unité n'en demande
     * qu'un (337.2). Une activation traitée comme un permanent aurait sauté ces deux passes, et
     * seule une suite de pas déclarée le dit.
     *
     * La source, le rang et le coût sont **déclarés** — voir `GameScenarioRunner`
     * `#activation-declaree` pour la raison, qui est celle de `#cout-declare`.
     */
    private static function anAbilityIsActivatedAndResolves(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // T3 — l'unité arrive sur le Board : sans elle, la 380 n'aurait aucune source.
                ['seat' => 0, 'action' => 'play', 'energy' => 3],
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // T5 — et elle active sa capacité #0, qui ne coûte rien de plus.
                ['seat' => 0, 'action' => 'activate', 'instance' => 'p0:main-0:7', 'ability' => 0],
                // 407.4 — la fenêtre s'ouvre comme celle d'un sort, et les deux sièges la ferment.
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 1, 'action' => ChainProcess::PASS_PRIORITY],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7:base',
                'T3 s0 [main] pass',
                'T3 s0 [ending/ending_step] ending:effects',
                'T3 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(4, 1),
                'T4 s1 [main] pass',
                'T4 s1 [ending/ending_step] ending:effects',
                'T4 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(5, 0),
                'T5 s0 [main] activate:p0:main-0:7:0',
                // 407.4 / 327 — la fenêtre, et ses deux passes. C'est ici qu'une activation se
                // distingue d'un permanent, qui n'en aurait ouvert aucune (337.2).
                'T5 s0 [main] chain:pass_priority',
                'T5 s1 [main] chain:pass_priority',
                'T5 s0 [main] chain:resolve_ability',
            ],
            expectedFacts: self::facts(
                turn: 5,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // 377.3.a.1 — l'unité est TOUJOURS à la Base (7 cartes contre 5 en face, et
                    // c'est elle l'écart), et le Trash est VIDE : une capacité qui résout ne
                    // déplace aucune carte, à l'inverse d'un sort que la 359.3.d y envoie.
                    //
                    // **Aucune carte épuisée**, et c'est la 416.3.a plutôt qu'un oubli : les trois
                    // runes qui ont payé au tour 3 et l'unité qui est entrée épuisée (359.2.c) se
                    // sont toutes redressées à l'Awakening du tour 5.
                    0 => self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 7, channelled: true),
                    1 => self::seat(hand: 6, mainDeck: 33, runeDeck: 7, base: 5, channelled: true),
                ],
            ),
        );
    }

    /**
     * **357.2 / 415 — un coût `exhaust:self` est payé par la SOURCE, et il la borne au tour.**
     *
     * <a id="scenario-exhaust"></a>
     * Le jumeau du scénario ci-dessus, à un coût près, et c'est le coût qui est le sujet : l'unité
     * activée est **épuisée** à l'état final là où elle ne l'était pas sans lui. C'est ce que la
     * 415.5 fait dire au symbole (« *Exhaust me* ») et ce que la 377 borne — « *repeatable effects
     * **with a cost*** », le coût étant ce qui empêche de recommencer avant l'Awakening (416.1).
     *
     * **Ce qu'un test unitaire ne montre pas et qu'un scénario montre** : l'unité activée au tour 5
     * est celle qui a été **jouée** au tour 3 et **redressée** au tour 5 par la 416.3.a. La suite
     * des pas porte donc les deux moitiés du cycle, ce qui est précisément ce que cette famille
     * existe pour attraper (`GameScenarioRunner` `#activation-declaree`).
     */
    private static function anAbilityIsPaidByExhaustingItsSource(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'play', 'energy' => 3],
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // T5 — la même activation qu'au scénario voisin, mais payée par un `exhaust:self`.
                [
                    'seat' => 0,
                    'action' => 'activate',
                    'instance' => 'p0:main-0:7',
                    'ability' => 0,
                    'pays' => ['exhaust'],
                ],
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 1, 'action' => ChainProcess::PASS_PRIORITY],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7:base',
                'T3 s0 [main] pass',
                'T3 s0 [ending/ending_step] ending:effects',
                'T3 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(4, 1),
                'T4 s1 [main] pass',
                'T4 s1 [ending/ending_step] ending:effects',
                'T4 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(5, 0),
                'T5 s0 [main] activate:p0:main-0:7:0',
                'T5 s0 [main] chain:pass_priority',
                'T5 s1 [main] chain:pass_priority',
                'T5 s0 [main] chain:resolve_ability',
            ],
            expectedFacts: self::facts(
                turn: 5,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // **UNE carte épuisée**, et c'est tout l'écart avec le scénario voisin, qui en
                    // compte zéro : la source a payé son propre coût (415.5). Tout le reste est
                    // identique — même main, même Base, même Trash vide (377.3.a.1).
                    0 => self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 7, exhausted: 1, channelled: true),
                    1 => self::seat(hand: 6, mainDeck: 33, runeDeck: 7, base: 5, channelled: true),
                ],
            ),
        );
    }

    private static function aPosedCardIsWithdrawn(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'pose'],
                ['seat' => 0, 'action' => 'unplay'],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7:base',
                'T3 s0 [main] unplay:p0:main-0:7',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // La main a SIX cartes, comme avant la pose : c'est la 358.5 constatée depuis
                    // l'état plutôt que depuis l'appel. QUATRE cartes à la Base contre cinq dans le
                    // scénario jumeau — ce sont les quatre runes channelées, et l'unité n'est jamais
                    // arrivée. Aucune épuisée : rien n'a été tapé, donc rien n'a été rendu non plus.
                    0 => self::seat(hand: 6, mainDeck: 33, runeDeck: 8, base: 4, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
        );
    }

    /**
     * **420.1.a — une carte reprise revient DANS SA ZONE**, et pas dans la main.
     *
     * Le jumeau du scénario ci-dessus, avec l'origine déclarée à `champion_zone` : la Champion Zone
     * est de nouveau occupée et la main n'a pas gagné de carte. C'est ce que `ChainItem::$origin`
     * (schéma 1.14, sous-tranche 5.1.4) a été écrit pour rendre possible — la 108.3.c interdit d'y
     * revenir « *by normal means* », et défaire un Process of Play n'en est pas un.
     *
     * Sans ce champ, la carte serait rentrée dans la main : un Chosen Champion se retrouverait
     * jouable au main deck, et rien n'aurait planté.
     */
    private static function aPosedChampionIsWithdrawnToItsZone(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'pose', 'from' => 'champion_zone'],
                ['seat' => 0, 'action' => 'unplay'],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:champion-0:0:base',
                'T3 s0 [main] unplay:p0:champion-0:0',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // Six cartes en main comme dans le scénario jumeau — mais pour la raison
                    // inverse : là-bas la carte y est rentrée, ici elle n'en est jamais sortie.
                    0 => self::seat(hand: 6, mainDeck: 33, runeDeck: 8, base: 4, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
        );
    }

    /**
     * **338.1.a / 359.3.c — a Reaction played inside the window, and the window that opens on top.**
     *
     * The scenario of the task-12 slice, and the only test in this repository that walks the whole
     * FEPR loop twice over without a database. It is worth its length because no unit test can see
     * what it sees: each of the two windows is *two* passes, and the pass counter of 339.1 has to
     * restart when the Reaction lands — otherwise the first spell would resolve while nobody had
     * answered the second.
     *
     * ```
     * 338.1.a.7 Playing a Card or Activated Ability will create one or more Pending Items.
     *           Return to Step 1: Finalize.
     * 339.1     If all players have passed Priority in sequence WITHOUT ADDING ANY ITEMS to the
     *           Chain, proceed to Step 4: Resolve.
     * ```
     *
     * Three things the step list locks that nothing else does:
     *
     * | | |
     * |---|---|
     * | the counter restarts | five passes in total, not three — `Chain::push()` zeroes it |
     * | resolution is LIFO | seat 1's Reaction resolves BEFORE seat 0's spell (340.1) |
     * | the window reopens | 340.4 gives Priority back to the controller of the item underneath |
     *
     * **Seat 1 answers on seat 0's turn**, which is the point of `[Reaction]` (813.1.c.1) and the
     * first time this engine does it: every other scenario in this family only ever asks the Turn
     * Player. It is also why seat 1 can pay at all — its three runes were channelled on turn 2 and
     * nothing has exhausted them since, the Awaken Phase readying only the Turn Player's cards.
     */
    private static function aReactionAnsweredInTheWindow(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'spell', 'energy' => 2],
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                // 813.1.c.1 — on the opponent's turn, in a Closed State.
                ['seat' => 1, 'action' => 'spell', 'energy' => 2],
                ['seat' => 1, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 1, 'action' => ChainProcess::PASS_PRIORITY],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                // 359.3 — the spell lingers: this step arrives NOWHERE, unlike a unit's.
                'T3 s0 [main] play:p0:main-0:7',
                'T3 s0 [main] chain:pass_priority',
                // 338.1.a — the second item, and 338.1.a.7 sends the process back to step 1.
                'T3 s1 [main] play:p1:main-1:30',
                'T3 s1 [main] chain:pass_priority',
                'T3 s0 [main] chain:pass_priority',
                // 340.1 — LIFO: the Reaction resolves first, and it is seat 1's.
                'T3 s1 [main] chain:resolve',
                // 340.4 — Priority goes back to the controller of the item underneath.
                'T3 s0 [main] chain:pass_priority',
                'T3 s1 [main] chain:pass_priority',
                'T3 s0 [main] chain:resolve',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // 359.3.d — the spell reached the Trash of its OWNER, and the Base did not
                    // grow: a spell never becomes a Game Object, which is the whole difference
                    // with `aUnitPlayedOnTheThirdTurn` right above.
                    0 => self::seat(hand: 5, mainDeck: 33, runeDeck: 8, base: 4, exhausted: 2, trash: 1, channelled: true),
                    1 => self::seat(hand: 4, mainDeck: 34, runeDeck: 9, base: 3, exhausted: 2, trash: 1, channelled: true),
                ],
            ),
        );
    }

    /**
     * Rule 118 — nothing of a turn exists until the Setup Process is finished.
     *
     * No Mulligan policy means nobody was asked, setup stops at 116, and a scenario run over that
     * board takes **no steps at all**. An empty expected list is a weak-looking assertion and a
     * strong one: it is the only scenario that would fail if the engine ever readied a board that
     * had not finished being dealt.
     */
    /**
     * **429.1.a.1 — un sort ORDONNE une mort**, et la carte visée va directement au Trash.
     *
     * <a id="kill-actif"></a>
     * ## Le pendant du Kill passif, et ce qu'il ajoute
     *
     * `aLethallyDamagedUnitDiesAtTheFirstCleanup` éprouve l'autre moitié de la 429.1.a : une unité
     * à Lethal Damage que le ménage emporte (429.1.a.2). Celui-ci éprouve la première — une **Kill
     * Instruction** venue d'un texte de carte — et les deux passent désormais par le **même** objet
     * (`Kill` `#deux-appelants`), ce que ce scénario garde vrai : s'ils divergeaient, l'un des deux
     * cesserait de mettre la carte au Trash du propriétaire, ou d'annoncer la mort avant.
     *
     * La cible est **déclarée** parce que ce chemin n'a pas de base de données
     * (`GameScenarioRunner` `#kill-declare`), au même titre que le Might et l'Energy. Ce qu'il ne
     * peut pas montrer — le Deathknell qui entend l'annonce — appartient à `GameSessionTargetTest`.
     *
     * **La victime est une unité de seat 1 posée à sa Base**, et le sort est joué par seat 0 sur
     * son propre tour : c'est le montage le plus court qui rende la 429.2 (« *the trash of the
     * owning player* ») observable, puisque le Trash qui grandit n'est pas celui du lanceur.
     */
    private static function aSpellKillsAUnitOutright(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // 429.6 — « Kill [one or more permanents] » : la cible est déclarée ici parce que
                // l'artefact ne peut pas l'être (`#kill-actif`).
                ['seat' => 0, 'action' => 'spell', 'energy' => 2, 'kills' => 'victim'],
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 1, 'action' => ChainProcess::PASS_PRIORITY],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7',
                'T3 s0 [main] chain:pass_priority',
                'T3 s1 [main] chain:pass_priority',
                // 340.1 puis 429.1.a.1 : la résolution exécute la Kill Instruction.
                'T3 s0 [main] chain:resolve',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // 359.3.d — le sort lui-même finit au Trash de son propriétaire.
                    0 => self::seat(hand: 5, mainDeck: 33, runeDeck: 8, base: 4, exhausted: 2, trash: 1, channelled: true),
                    // 429.2 / 127.1 — et la victime au sien, en QUITTANT la Base : c'est la seule
                    // ligne qui distingue un Kill d'un effet qui n'aurait rien fait.
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, exhausted: 0, trash: 1, channelled: true),
                ],
            ),
            board: static function (Boardgame $game): void {
                // Ce que le moteur ne sait pas encore produire de lui-même : une unité adverse
                // déjà en place, que le sort viendra tuer.
                $game->player(1)->base->add(
                    new CardInstance('victim', 'a-doomed-unit', 1, 1, ZoneId::Base),
                );
            },
        );
    }

    /**
     * **740.2.a — « *alone* » est VRAI, et le second `+1` d'`En Garde` s'applique.**
     *
     * ```
     * 740.2.a. A unit is **alone** when there are no other friendly units at the same location.
     * 359.3.d. … execute the game effect of the spell, from top to bottom of the rules text.
     * ```
     *
     * <a id="les-deux-branches"></a>
     * ## Il se lit avec son jumeau, et c'est le couple qui prouve quelque chose
     *
     * `En Garde` (ogn-046-298) lit « *Give a friendly unit +1 [M] this turn, then an additional +1
     * [M] this turn if it is the only unit you control there* ». Un seul scénario ne dirait rien :
     * une Might à 5 sur une base de 3 se lit aussi bien « le `conditional` a été pris » que « les
     * deux `+1` ont été appliqués sans jamais rien évaluer ». C'est
     * {@see self::anAccompaniedUnitDoesNotGetTheConditionalBonus()} qui rend la différence
     * observable — **même graine, même sort, même cible, une unité amie de plus à la Base** — et la
     * Might y vaut **4**.
     *
     * **Le sort est déclaré et non lu** (`GameScenarioRunner` `#grant-declare`) : cette famille court
     * sans base de données. Ce qu'elle éprouve est ce qu'aucun test unitaire ne voit — la condition
     * évaluée **au rang**, pendant une vraie résolution, sur un plateau qu'un vrai tour a construit,
     * et la Might que le `LayersResolver` recalcule à la lecture.
     *
     * **La cible est à la BASE et non à un Battlefield**, ce qui est délibéré : la 740.2.a dit « *at
     * the same location* », et la 141.1.a.1 fait de la Base une Location. L'artefact, lui, écrit
     * `zone: battlefield` pour « *there* » — donc ce scénario tient la lecture que
     * `UnitIsAlone` `#la-location-et-pas-le-battlefield` a retenue, celle de la règle.
     */
    private static function aLoneUnitGetsTheConditionalBonus(): GameScenario
    {
        return self::aConditionalBonusScenario(alone: true, expectedMight: 5);
    }

    /**
     * **740.2.a — « *alone* » est FAUX, et le second `+1` ne s'applique pas** (`#les-deux-branches`).
     *
     * Le montage ne diffère du précédent que d'**une carte** : une seconde unité amie, posée à la
     * même Base. Les deux scénarios jouent la même graine, le même sort, sur la même cible, et
     * l'écart de Might — **5** contre **4** — est tout entier celui de la condition.
     *
     * **Les deux unités portent une Might déclarée**, et ce n'est pas de la décoration : ce moteur
     * ne sait qu'un objet est une Unit que par `UnitMight::of()`, donc une compagne non déclarée
     * n'en serait pas une et la cible **paraîtrait seule** (`UnitIsAlone` `#un-aveu-qui-fait-agir`).
     * C'est la discipline de fixture que la task-38 a payée, appliquée avant d'être oubliée.
     */
    private static function anAccompaniedUnitDoesNotGetTheConditionalBonus(): GameScenario
    {
        return self::aConditionalBonusScenario(alone: false, expectedMight: 4);
    }

    /**
     * Le montage commun des deux branches — voir `#les-deux-branches` pour ce qu'il éprouve.
     */
    private static function aConditionalBonusScenario(bool $alone, int $expectedMight): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // 355.15 — la cible est déclarée là où un artefact la ferait choisir.
                ['seat' => 0, 'action' => 'spell', 'energy' => 2, 'grants' => 'p0:lone:0'],
                ['seat' => 0, 'action' => ChainProcess::PASS_PRIORITY],
                ['seat' => 1, 'action' => ChainProcess::PASS_PRIORITY],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7',
                'T3 s0 [main] chain:pass_priority',
                'T3 s1 [main] chain:pass_priority',
                // 340.1 puis 359.3.d : le `modifier`, puis le `conditional` qui décide du second.
                'T3 s0 [main] chain:resolve',
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(
                        hand: 5,
                        mainDeck: 33,
                        runeDeck: 8,
                        // Les quatre runes, l'unité ciblée, et la compagne quand il y en a une.
                        base: $alone ? 5 : 6,
                        exhausted: 2,
                        trash: 1,
                        channelled: true,
                    ),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 479.4 — un effet quand la condition est fausse, DEUX quand elle est vraie.
                activeEffects: $alone ? 2 : 1,
                // ⚠️ 709 — et le franchissement de 5 arrive AVEC la seconde branche, ce que ni le
                // cadrage ni l'écriture n'avaient prévu : 3 + 1 + 1 = 5, donc la cible « *is
                // Mighty* » et `became_mighty` part au Cleanup suivant (task-25). C'est un fait de
                // plus que le couple rend visible — la branche fausse s'arrête à 4 et ne crie rien.
                becameMighty: $alone ? 1 : 0,
                // 142.4.b — la ligne qui distingue les deux scénarios. La compagne, elle, garde son
                // imprimée : le sort n'a visé qu'une cible (355.13 exclue).
                might: $alone
                    ? ['p0:lone:0' => $expectedMight]
                    : ['p0:lone:0' => $expectedMight, 'p0:lone:1' => 3],
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game) use ($alone): void {
                $game->player(0)->base->add(
                    new CardInstance('p0:lone:0', self::WOUNDED, 0, 0, ZoneId::Base),
                );

                if ($alone) {
                    return;
                }

                // 740.2.a — « *other friendly units at the same location* » : une seule suffit.
                $game->player(0)->base->add(
                    new CardInstance('p0:lone:1', self::WOUNDED, 0, 0, ZoneId::Base),
                );
            },
        );
    }

    private static function nothingRunsBeforeRule118(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: static fn (): array => [],
            intents: [],
            expectedSteps: [],
            expectedFacts: self::facts(
                turn: 1,
                turnPlayer: 0,
                firstPlayer: 0,
                phase: 'awaken',
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(mulliganed: false),
                    1 => self::seat(mulliganed: false),
                ],
            ),
        );
    }

    /**
     * **319.2 into 323.4 — le Cleanup tue au premier changement de Phase, à l'intérieur d'un vrai
     * tour.**
     *
     * Le scénario de la task-05, et il porte ce qu'aucun test unitaire du Cleanup ne peut porter :
     * que la routine est **insérée** dans la marche du tour. `CleanupTest` prouve que la 323 tue ;
     * celui-ci prouve qu'elle court, et qu'elle court tôt — l'unité meurt en sortant de l'Awaken
     * Phase, pas à la fin du tour.
     *
     * **Aucun pas de plus, et c'est le second point.** Un Cleanup qui constate quelque chose fait
     * partie du pas qui l'a provoqué : la liste des pas est **exactement** celle d'`aFullFirstTurn`.
     * Un Cleanup qui apparaîtrait ici comme un pas serait la fenêtre d'opportunité que la 320 dit
     * qu'il n'ouvre pas (`docs/tasks/task-02`, le critère de découpe).
     *
     * L'unité est **posée** plutôt que jouée (`GameScenario::$board`) : rien n'inflige de dégâts en
     * partie réelle tant que la 355.8 n'a pas de producteur, donc un plateau à Lethal Damage n'est
     * atteignable d'aucune façon que ce chemin puisse suivre.
     */
    private static function aLethallyDamagedUnitDiesAtTheFirstCleanup(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // La Base est celle d'`aFullFirstTurn` — deux runes channelées — et le Trash
                    // porte l'unité que le Cleanup y a mise (429.2).
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 2, trash: 1, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
            ),
            might: [self::WOUNDED => 1],
            board: static function (Boardgame $game): void {
                self::wound($game, damage: 1);
            },
        );
    }

    /**
     * **142.4.b et 317.2.b — ce qui n'est pas mortel survit au tour, et en sort soigné.**
     *
     * Le pendant du scénario ci-dessus, et il tient les deux moitiés que le premier ne peut pas
     * tenir seul : des dégâts **en dessous** du Might ne tuent pas (l'unité est toujours à la Base),
     * et l'Ending Special Cleanup les efface (317.2.b, la sous-étape 3c) — ce que le fait `damage`
     * est le seul à pouvoir dire, un compte de zone ne distinguant pas « soigné » de « jamais
     * blessé ».
     *
     * C'est aussi le seul endroit du dépôt où la 3c est observable de bout en bout : `CleanupTest`
     * l'appelle directement, ici elle arrive parce qu'un tour s'est terminé.
     */
    private static function asubLethalWoundIsHealedAtTheEndOfTheTurn(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // Trois cartes à la Base : les deux runes et l'unité, toujours vivante — et
                    // `damage: 0`, qui est le soin de la 3c et non l'absence de blessure.
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 3, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 475-482 — aucune couche ne s'applique ici : la Might courante est l'imprimée, et
                // le fait est déclaré parce que l'unité survit à la Base (une morte n'y figure pas).
                might: ['p0:wounded:0' => 3],
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game): void {
                self::wound($game, damage: 2);
            },
        );
    }

    /**
     * **317.2.c (3d) — un `+2 [M] this turn` EXPIRE à la fin du tour, et pas avant.**
     *
     * ```
     * 710.     Units on the board are evaluated according to their current Might. Example: A unit
     *          with a base Might of 3 is targeted by a spell that reads "A unit gets +3 [M] this
     *          turn." … When that effect expires at the end of the turn, it will no longer be
     *          Mighty.
     * 317.2.c. Insert "3d. All 'this turn' effects expire simultaneously."
     * ```
     *
     * Le scénario de la tranche 2 de la task-23, et il tient les deux moitiés d'une même
     * numérotation sur un seul plateau — **une unité à 3 Might imprimés, 4 dégâts marqués, sous un
     * `+2 [M] this turn`** :
     *
     * | Sous-étape de l'Ending Special Cleanup | Ce qu'elle voit | Effet |
     * |---|---|---|
     * | 3b (323.4) | Might **5**, 4 dégâts | 4 < 5 : la 142.4.b n'est pas atteinte, l'unité vit |
     * | 3c (317.2.b) | 4 dégâts | effacés (419.1) |
     * | **3d** (317.2.c) | l'effet | il expire, la Might redescend à **3** |
     *
     * **Sans la couche, cette unité serait morte** — 4 dégâts contre 3 Might imprimés est
     * exactement le montage de `aLethallyDamagedUnitDiesAtTheFirstCleanup`, un point de dégât plus
     * loin. C'est ce qui rend les trois faits finaux une démonstration plutôt qu'une trace : la Base
     * du siège 0 porte **trois** cartes (les deux runes et l'unité), `damage: 0`, et la Might
     * **est revenue à 3** alors que le `1` de `activeEffects` posé au départ est retombé à `0`.
     *
     * **Le seul ordre qui la tuerait est 3d avant 3b**, et la numérotation du règlement l'exclut.
     * La 322 ne rattrape rien non plus : le 3c a effacé les dégâts avant que l'effet ne tombe, donc
     * l'itération suivante voit une unité intacte. C'est le pendant exact de
     * `asubLethalWoundIsHealedAtTheEndOfTheTurn`, une insertion plus loin.
     *
     * **L'effet est posé par `board:` et non joué**, comme la blessure du scénario voisin : cette
     * famille court **sans base de données** (`GameScenarioRunner` `#cout-declare`), donc elle ne
     * peut lire aucun artefact — les cinq sorts que la tranche ouvre sont éprouvés là où le corpus
     * existe (`RiftboundPlayableCardsTest`, `RiftboundEffectCompilerTest`). Ce que ce scénario
     * éprouve est le **ménage**, qu'aucun test unitaire ne voit passer dans un vrai tour.
     */
    private static function aThisTurnBonusExpiresAtTheEndOfTheTurn(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 3, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 317.2.c — il était 1 au départ, et la 3d l'a vidé.
                activeEffects: 0,
                // 475-482 — la Might imprimée, retrouvée : la couche est tombée avec l'effet.
                might: ['p0:wounded:0' => 3],
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game): void {
                // 4 dégâts contre 3 imprimés : létal SANS l'effet, survivable avec.
                self::wound($game, damage: 4);
                $game->addActiveEffect(new ActiveEffect(
                    null,
                    'p0:wounded:0',
                    EffectLayer::Arithmetic,
                    ModifierOperation::Increase,
                    2,
                    EffectDuration::ThisTurn,
                ));
            },
        );
    }

    /**
     * **La MÊME chose sur une durée `permanent`** — elle ne tombe pas, et la 3d n'y touche pas.
     *
     * Sans elle, « la 3d vide la liste » se lirait aussi bien que « la 3d expire ce qui a été
     * déclaré `this turn` », et les deux sont vraies du scénario ci-dessus. Ici l'effet survit au
     * tour, donc `activeEffects` vaut **1** et la Might reste à **5** au deuxième tour.
     */
    private static function aPermanentBonusOutlivesTheTurn(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 3, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                activeEffects: 1,
                might: ['p0:wounded:0' => 5],
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game): void {
                self::wound($game, damage: 4);
                $game->addActiveEffect(new ActiveEffect(
                    null,
                    'p0:wounded:0',
                    EffectLayer::Arithmetic,
                    ModifierOperation::Increase,
                    2,
                    EffectDuration::Permanent,
                ));
            },
        );
    }

    /**
     * **479.3 / 317.2.c — un MOT-CLEF accordé « ce tour » tombe à la 3d comme un `+2`.**
     *
     * ```
     * 479.3.b. Effects that use the words "give", "have", or "has" to describe keywords and
     *          abilities are Ability-Altering Effects.
     * 317.2.c. Insert "3d. All "this turn" effects expire simultaneously."
     * ```
     *
     * Le scénario de la tranche 4 de la task-23, et il tient la seule chose qu'aucun test unitaire
     * ne voit : la 3d expire par **durée** et jamais par couche. Un ménage qui aurait filtré sur
     * `EffectLayer::Arithmetic` — la seule couche qui existait quand il a été écrit — laisserait un
     * `[Assault 3]` accordé au tour 1 s'appliquer pour le reste de la partie, sans erreur et sans
     * trace. `activeEffects` vaut donc **1 au départ et 0 à l'arrivée**, exactement comme son voisin
     * arithmétique.
     *
     * **La Might ne bouge NI avant NI après**, et c'est ce qui rend le scénario lisible : un
     * mot-clef de Might ne vaut rien sans sa désignation (807.1.d.1), et le Cleanup en est le seul
     * écrivain (323.2) — sur un plateau sans Combat, l'unité vaut ses 3 imprimés des deux côtés du
     * tour. Ce qui se mesure ici est donc l'**expiration** et rien d'autre ; ce que la désignation
     * ajoute est tenu par `LayersResolverTest`, qui n'a pas besoin d'un tour pour la poser.
     *
     * **L'effet est posé par `board:` et non joué**, comme ses deux voisins : cette famille court
     * sans base de données (`GameScenarioRunner` `#cout-declare`), donc `Cleave` (ogn-004-298) — la
     * seule carte du corpus qui accorde un mot-clef applicable — est éprouvée là où le corpus
     * existe (`RiftboundPlayableCardsTest`, `RiftboundEffectCompilerTest`).
     */
    private static function aGrantedKeywordExpiresAtTheEndOfTheTurn(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 3, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 317.2.c — il était 1 au départ, et la 3d ne regarde pas la couche.
                activeEffects: 0,
                // 807.1.d.1 — sans désignation, l'imprimée : le mot-clef n'ajoute rien ici.
                might: ['p0:wounded:0' => 3],
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game): void {
                self::wound($game, damage: 1);
                $game->addActiveEffect(new ActiveEffect(
                    null,
                    'p0:wounded:0',
                    EffectLayer::Ability,
                    ModifierOperation::GrantKeyword,
                    3,
                    EffectDuration::ThisTurn,
                    MightKeyword::Assault,
                ));
            },
        );
    }

    /**
     * **427 / 703 / 705 — un compteur de BUFF, posé une fois, qui ne tombe PAS à la fin du tour.**
     *
     * ```
     * 427.1.b.1. If the unit already has a Buff Counter on it, it does not get another one.
     * 703.       Each Buff individually contributes +1 Might to a Unit.
     * 705.       If a Unit leaves play, remove all Buffs from it.
     * 317.2.c.   Insert "3d. All "this turn" effects expire simultaneously."
     * ```
     *
     * Le scénario de la tranche 3 de la task-23, et il est le **contraire** de son voisin
     * `aThisTurnBonusExpiresAtTheEndOfTheTurn` sur le seul plateau qui les distingue — une unité à
     * 3 Might imprimés et **3 dégâts** marqués :
     *
     * | Sous-étape de l'Ending Special Cleanup | Ce qu'elle voit | Effet |
     * |---|---|---|
     * | 3b (323.4) | Might **4** (3 + le Buff), 3 dégâts | 3 < 4 : la 142.4.b n'est pas atteinte, l'unité vit |
     * | 3c (317.2.b) | 3 dégâts | effacés (419.1) |
     * | **3d** (317.2.c) | la liste des effets actifs | **elle est vide** : un compteur n'en est pas un |
     *
     * **La Might reste à 4 au tour suivant**, et c'est tout ce que ce scénario dit — mais aucun
     * autre ne peut le dire : la 317.2.c ne regarde que `Boardgame::$activeEffects`, et confondre
     * un Buff avec un `ActiveEffect` l'aurait fait expirer en fin de tour sans qu'une ligne ne
     * plante. `activeEffects` vaut donc **0 au départ comme à l'arrivée**, là où le scénario voisin
     * en pose 1 pour le voir tomber.
     *
     * **La seconde pose ne fait rien** (427.1.b.1) et le plateau le montre par ce qu'il ne montre
     * pas : la Might est à 4, pas à 5. C'est la moitié « couche » de la 427.1.c ; l'autre — le
     * déclenchement qui ne part pas — est tenue par `BuffTest`.
     *
     * **Le compteur est posé par `board:` et non par un sort joué**, comme la blessure du scénario
     * voisin : cette famille court **sans base de données** (`GameScenarioRunner` `#cout-declare`),
     * donc elle ne peut lire aucun artefact — et le corpus ne compile de toute façon aucune
     * instruction `buff` aujourd'hui (`.agent/mesures.md#buff-sans-carte`). Ce que ce scénario
     * éprouve est le **ménage**, qu'aucun test unitaire ne voit passer dans un vrai tour.
     */
    private static function aBuffCounterOutlivesTheTurn(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 3, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 317.2.c — il valait 0 au départ : un compteur n'est PAS un effet actif.
                activeEffects: 0,
                // 703 — 3 imprimés + 1, et la 3d n'y a pas touché.
                might: ['p0:wounded:0' => 4],
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game): void {
                // 3 dégâts contre 3 imprimés : létal SANS le compteur, survivable avec.
                self::wound($game, damage: 3);
                $unit = $game->findCard('p0:wounded:0');
                \assert($unit instanceof CardInstance);
                (new Buff())->place($game, 0, $unit);
                // 427.1.b.1 — la seconde ne pose rien, et la Might attendue le dit.
                (new Buff())->place($game, 0, $unit);
            },
        );
    }

    /**
     * **702.2.b / 703 / 323.4 — le compteur DÉPENSÉ, et l'unité que son absence tue.**
     *
     * ```
     * 702.2.b.   Spending a Buff removes a single Buff counter from a Unit.
     * 702.2.b.1. A buff cannot be spent from a Unit that does not have a buff.
     * 703.       Each Buff individually contributes +1 Might to a Unit.
     * 142.4.b.   … Lethal Damage …
     * ```
     *
     * Le scénario de la task-26, et il est le **contraire exact** de son voisin
     * `aBuffCounterOutlivesTheTurn` **sur le même plateau, à un geste près** — 3 Might imprimés,
     * 3 dégâts marqués, un compteur posé. Là-bas la 3b (323.4) voit une Might de 4 et l'unité
     * survit ; ici le compteur a été dépensé avant la marche, donc la 3b voit 3 contre 3 dégâts et
     * la 142.4.b est atteinte : l'unité **meurt**, et le Trash le dit.
     *
     * | | `aBuffCounterOutlivesTheTurn` | ce scénario |
     * |---|---|---|
     * | ce que `board:` fait | pose, pose | pose, **dépense**, dépense |
     * | Might à la 3b | 4 | **3** |
     * | issue | vivante, `might` = 4 | **au Trash**, `base` 3 → 2 |
     *
     * **C'est la seule façon qu'un scénario ait de voir un compteur DISPARAÎTRE.** Un plateau
     * d'arrivée sans compteur ne distingue pas « il a été dépensé » de « il n'y en a jamais eu » —
     * et `might` ne peut rien en dire ici puisque l'unité n'est plus là pour porter une valeur. Ce
     * qui les sépare est le **cri** : `buffSpent` vaut **1**, ce qui affirme les deux moitiés de la
     * 702.2.b d'un seul nombre — le premier geste a retiré le compteur, et le second n'a rien
     * retiré du tout (702.2.b.1, `GameEvent::BuffSpent` `#pas-si-nu`). Un `2` dirait qu'un compteur
     * unique a été dépensé deux fois, un `0` que rien ne s'est passé.
     *
     * **Le geste est posé par `board:` et non exécuté par un sort**, comme celui de son voisin et
     * pour une raison de plus : `spend_buff` n'est **pas** une `ExecutableEffect` (sa règle n'est
     * pas une Game Action 4xx et la 704.1 lui refuse une cible, `Buff` `#hors-effectexecutor`),
     * donc aucune résolution de ce moteur ne peut l'atteindre — le premier appelant sera le coût de
     * la 357.2. Ce que ce scénario éprouve est donc le **ménage** qui suit, qu'aucun test unitaire
     * ne voit passer dans un vrai tour.
     */
    private static function aSpentBuffStopsHoldingTheUnitAlive(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // 323.4 / 429.2 — la Base a perdu l'unité, et le Trash l'a reçue. Le montage
                    // est celui du voisin buffé, qui garde ses trois cartes.
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 2, trash: 1, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 317.2.c — un compteur n'est pas un effet actif, l'en retirer un ne le devient pas.
                activeEffects: 0,
                // L'unité est au Trash : la 711 y lit l'imprimée, et le fait ne balaie que les Bases.
                might: [],
                // 702.2.b — UN cri pour DEUX appels : le second n'avait plus rien à retirer.
                buffSpent: 1,
            ),
            might: [self::WOUNDED => 3],
            board: static function (Boardgame $game): void {
                // Le plateau du voisin, au geste près : létal SANS le compteur.
                self::wound($game, damage: 3);
                $unit = $game->findCard('p0:wounded:0');
                \assert($unit instanceof CardInstance);
                (new Buff())->place($game, 0, $unit);
                (new Buff())->spend($game, 0, $unit);
                // 702.2.b.1 — la seconde ne retire rien, et `buffSpent: 1` le dit.
                (new Buff())->spend($game, 0, $unit);
            },
        );
    }

    /**
     * **144 / 452 / 348.2 / 471.1 — l'unité jouée marche sur un Battlefield, et le CONQUIERT.**
     *
     * Le scénario de la task-06 de bout en bout, et il produit ce qu'aucun autre n'a jamais
     * produit : **un point qui ne vient pas d'un Burn Out**. La chaîne complète tient en cinq pas
     * après le Move, et chacun est une règle différente — c'est ce qui rend la suite d'identifiants
     * lisible comme une démonstration plutôt que comme une trace :
     *
     * | Pas | Ce qui se passe | Règle |
     * |---|---|---|
     * | `move:…` | l'unité change de Location, et conteste en arrivant | 144, 452 |
     * | `combat:open` | le Cleanup a mis un Showdown en Staged, il s'ouvre | 323.7, 323.11 |
     * | `showdown:pass_focus` ×2 | les deux sièges passent une fois de suite | 347.2 |
     * | `combat:close` | un seul camp reste : il établit le contrôle, donc il Conquiert | 348.2.a.1 |
     *
     * **Ce n'est PAS un Combat**, et c'est le point le plus instructif : le siège 1 n'a aucune unité
     * là-bas, donc la 323.8 n'a que la moitié de sa condition et c'est un **Non-Combat Showdown**
     * (344.2) qui s'ouvre. Un Combat suivrait les trois Steps de la 465 ; celui-ci se ferme par la
     * 348.2 et va droit au contrôle.
     *
     * **`combat:open` porte le Focus au contestataire** (345), donc c'est le siège 0 qui passe en
     * premier bien que la fenêtre soit dans son propre tour — et le siège 1 ensuite, ce que
     * l'étiquette `s1` du troisième pas rend visible.
     *
     * Le scénario de la task-06, et il commence là où le précédent s'arrête : une unité entre sur le
     * plateau **épuisée** (359.2.c), or épuiser est le coût du Standard Move (144.2). Elle ne peut
     * donc pas bouger le tour où on la joue, ni le suivant qui est celui d'en face — il faut
     * attendre l'Awaken Phase du tour 5 (416.2) pour qu'elle soit prête. Ce délai n'est pas une
     * longueur du test, c'est la règle : **jouer et bouger sont deux tours**, et rien d'autre ne le
     * dit.
     *
     * Ce qu'il verrouille et qu'aucun test unitaire ne peut voir :
     *
     * - **un Move est UN pas**, comme la 448.3 l'exige — aucune fenêtre entre le départ et
     *   l'arrivée, et le Cleanup de la 455 est dedans plutôt qu'après ;
     * - **le Cleanup du Move constate**, et les faits finaux le montrent sans qu'un pas le dise :
     *   le Battlefield 0 porte une unité et il est `contestedBy: 0` (452). Aucun `combatStaged` :
     *   le siège 1 n'a rien là-bas, donc la 323.8 n'a que la moitié de sa condition — c'est le
     *   Showdown de la 344.2 qui est en Staged, pas un Combat.
     */
    private static function aUnitWalksOntoABattlefield(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'play', 'energy' => 3],
                // Le tour 3 continue après la carte jouée : la Main Phase n'est pas finie.
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // L'unité est NOMMÉE, et c'est ce chemin qui l'a exigé : sans base de données, rien
                // ne dit qu'une carte de la Base est une unité, et le premier jet a fait marcher une
                // rune (`GameScenarioRunner::standardMove()` `#unite-nommee`).
                ['seat' => 0, 'action' => 'move', 'unit' => 'p0:main-0:7', 'location' => 'battlefield:0'],
                // 347.2 — le Move a ouvert un Showdown tout seul (323.7 puis 323.11), et il faut
                // que les DEUX sièges passent une fois de suite pour qu'il se ferme (347.2.a).
                ['seat' => 0, 'action' => RiftboundTurnActions::PASS_FOCUS],
                ['seat' => 1, 'action' => RiftboundTurnActions::PASS_FOCUS],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7:base',
                'T3 s0 [main] pass',
                'T3 s0 [ending/ending_step] ending:effects',
                'T3 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(4, 1),
                'T4 s1 [main] pass',
                'T4 s1 [ending/ending_step] ending:effects',
                'T4 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(5, 0),
                'T5 s0 [main] move:p0:main-0:7:battlefield:0',
                'T5 s0 [main] combat:open',
                'T5 s0 [main] showdown:pass_focus',
                'T5 s1 [main] showdown:pass_focus',
                'T5 s0 [main] combat:close',
            ],
            expectedFacts: self::facts(
                turn: 5,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // **`base: 6` et non 7** : l'unité a quitté la Base, elle est *à* un
                    // Battlefield — c'est la 1.12 rendue visible par un compte, la Location étant
                    // désormais une vraie zone.
                    //
                    // **`exhausted: 0` alors que le Move vient d'épuiser l'unité** (144.2), et ce
                    // n'est pas une contradiction : ce fait compte les cartes de la BASE, et
                    // l'unité épuisée n'y est plus. Les trois runes qui avaient payé au tour 3 ont
                    // été redressées par l'Awaken du tour 5 (416.2).
                    // **`points: 1` — le premier point de ce moteur qui ne vienne pas d'un Burn
                    // Out.** 471.1, gagné en établissant le contrôle d'un Battlefield qu'une seule
                    // unité occupe. C'est la seconde source de points que la task-06 devait ouvrir.
                    0 => self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 6, points: 1, channelled: true),
                    1 => self::seat(hand: 6, mainDeck: 33, runeDeck: 7, base: 5, channelled: true),
                ],
                // 468.5.a — Contested est **retiré** en établissant le contrôle : le Showdown est
                // allé jusqu'au bout, donc le statut temporaire a fini son office.
                units: [0 => 1],
                controlledBy: [0 => 0],
            ),
        );
    }

    /**
     * **822.1.b / 355.2.b — une unité `[Ambush]` est jouée là où ses camarades sont déjà.**
     *
     * ```
     * 822.1.b. …"I may be played to a battlefield where you control Units."
     * 355.2.b. Some Game Effects may grant players permission to play Units to locations that are
     *          not normally Valid. Such locations become Valid for the purposes of Playing the Unit.
     * ```
     *
     * <a id="ambush-derive"></a>
     * ## Il reprend `aUnitWalksOntoABattlefield` à un booléen près
     *
     * Même graine, mêmes decks, mêmes intents jusqu'au tour 5 : au tour 7, une seconde unité est
     * jouée **directement** au Battlefield 0. C'est mot pour mot ce que
     * `aSecondUnitIsPlayedStraightToTheConqueredBattlefield` fait déjà — et par une **autre règle**,
     * ce qui est tout l'intérêt de les avoir côte à côte :
     *
     * | Scénario | La Location est valide parce que… |
     * |---|---|
     * | `…StraightToTheConqueredBattlefield` | le siège **contrôle** le Battlefield (355.2.a), gagné par le Conquer du tour 5 |
     * | celui-ci | le siège y a des **unités** (822.1.b), ce qui est vrai depuis le Move du tour 5 |
     *
     * Les deux produisent le **même pas** (`play:…:battlefield:0`) et le même plateau final : c'est
     * la permission qui diffère, pas la destination, et c'est exactement ce que la 355.2.b décrit.
     *
     * **Ce que ce scénario a de plus que son voisin** : il resterait vert si le Conquer échouait,
     * puisqu'il ne dépend pas du contrôle. Ce qu'il a de moins : il ne prouve pas la 822.3, dont
     * l'intervalle (entre l'annonce et la finalisation) n'existe pas ici — la famille tape ses runes
     * dans le même pas. Cette moitié-là est tenue par `PlayCardTest`, sur un plateau monté à la main.
     */
    private static function anAmbushUnitIsPlayedWhereItsFriendsStand(): GameScenario
    {
        $conquest = self::aUnitWalksOntoABattlefield();

        return new GameScenario(
            seed: $conquest->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ...$conquest->intents,
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // 822.1.b — la Location que la garnison du tour 5 ouvre, et non le contrôle : le
                // scénario le déclare comme il déclare un coût (`GameScenarioRunner` `#cout-declare`).
                [
                    'seat' => 0,
                    'action' => 'play',
                    'energy' => 3,
                    'location' => 'battlefield:0',
                    'ambushes' => true,
                ],
            ],
            expectedSteps: [
                ...$conquest->expectedSteps,
                'T5 s0 [main] pass',
                'T5 s0 [ending/ending_step] ending:effects',
                'T5 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(6, 1),
                'T6 s1 [main] pass',
                'T6 s1 [ending/ending_step] ending:effects',
                'T6 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(7, 0),
                'T7 s0 [main] play:p0:main-0:8:battlefield:0',
            ],
            expectedFacts: self::facts(
                turn: 7,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 6, mainDeck: 31, runeDeck: 4, base: 8, exhausted: 3, points: 2, channelled: true),
                    1 => self::seat(hand: 7, mainDeck: 32, runeDeck: 5, base: 7, channelled: true),
                ],
                units: [0 => 2],
                controlledBy: [0 => 0],
            ),
        );
    }

    /**
     * **144.4.c.1 / 810 — une unité à `[Ganking]` va d'un Battlefield à l'AUTRE.**
     *
     * ```
     * 144.4.c.1. Units with Ganking may use their Standard Move to Move from Battlefield to
     *            Battlefield.
     * 810.1.b.   It is functionally short for "I may move to a battlefield from another battlefield
     *            with a standard move."
     * ```
     *
     * <a id="ganking-derive"></a>
     * ## Il reprend `aUnitWalksOntoABattlefield` à un mot-clef près, et c'est le sujet
     *
     * Même graine, mêmes decks, mêmes intents jusqu'au tour 5 : seul `keywords` change. Le
     * déplacement du tour 7 est donc **exactement** celui que le scénario d'origine ne pouvait pas
     * faire — `StandardMoveTest::test_an_unoffered_destination_is_refused_with_its_code` en tient
     * l'autre moitié, sur le même montage et avec le code de refus de la 144.4. Deux scénarios qui
     * auraient différé par leur plateau n'auraient rien prouvé de la permission.
     *
     * Ce qu'il verrouille et qu'aucun test unitaire ne voit :
     *
     * - **le mot-clef survit au tour**, parce qu'il est IMPRIMÉ : le Move a lieu au tour 7, deux
     *   tours après la pose, et la 317.2.c n'a rien à en retirer (une couche 0 n'expire pas) ;
     * - **le Cleanup du départ constate la perte de contrôle** : la 190.4.c retire au siège 0 le
     *   Battlefield 0 qu'aucune unité n'occupe plus (323.5), et les faits finaux le montrent par
     *   `controlledBy: [1 => 0]` — le contrôle a **changé de Battlefield**, il n'a pas disparu ;
     * - **le point du tour 7 est un Hold et non un Conquer** : la 471.2 se paie au Beginning Phase,
     *   donc AVANT le Move de la Main Phase, sur un Battlefield encore tenu. Un moteur qui
     *   déplacerait d'abord ne le donnerait pas, et c'est l'ordre du tour qui décide.
     */
    private static function aGankingUnitWalksFromBattlefieldToBattlefield(): GameScenario
    {
        $conquest = self::aUnitWalksOntoABattlefield();

        return new GameScenario(
            seed: $conquest->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ...$conquest->intents,
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // 144.4.c.1 — la destination que Ganking ajoute, et la seule que ce scénario
                // exerce : l'unité est AU Battlefield 0 depuis le tour 5.
                ['seat' => 0, 'action' => 'move', 'unit' => 'p0:main-0:7', 'location' => 'battlefield:1'],
                // 452 → 323.7 → 323.11 — l'arrivée conteste, donc un Showdown s'ouvre, comme au
                // tour 5. Rien de Ganking n'y change quoi que ce soit : la 810.1.c.1 n'ajoute
                // qu'une Destination, jamais un régime de Move.
                ['seat' => 0, 'action' => RiftboundTurnActions::PASS_FOCUS],
                ['seat' => 1, 'action' => RiftboundTurnActions::PASS_FOCUS],
            ],
            expectedSteps: [
                ...$conquest->expectedSteps,
                'T5 s0 [main] pass',
                'T5 s0 [ending/ending_step] ending:effects',
                'T5 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(6, 1),
                'T6 s1 [main] pass',
                'T6 s1 [ending/ending_step] ending:effects',
                'T6 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(7, 0),
                'T7 s0 [main] move:p0:main-0:7:battlefield:1',
                'T7 s0 [main] combat:open',
                'T7 s0 [main] showdown:pass_focus',
                'T7 s1 [main] showdown:pass_focus',
                'T7 s0 [main] combat:close',
            ],
            expectedFacts: self::facts(
                turn: 7,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 7, mainDeck: 31, runeDeck: 4, base: 8, points: 3, channelled: true),
                    1 => self::seat(hand: 7, mainDeck: 32, runeDeck: 5, base: 7, channelled: true),
                ],
                units: [1 => 1],
                controlledBy: [1 => 0],
            ),
            // 810.3 / 810.2 — le mot-clef est déclaré comme une caractéristique IMPRIMÉE, à côté
            // d'un Might, et sa valeur ne veut rien dire : seule la présence de la clef est lue
            // (`DeclaredCharacteristics::hasKeyword()`).
            keywords: ['main-0' => ['ganking' => 1]],
        );
    }

    /**
     * **355.2.a — une seconde unité est jouée DIRECTEMENT au Battlefield conquis.**
     *
     * <a id="pourquoi-apres-un-conquer"></a>
     * ## Il faut conquérir avant de pouvoir y jouer, et c'est le sujet
     *
     * La 355.2.a n'accorde un Battlefield comme Location que « *the controller **controls*** », et
     * le contrôle ne s'obtient que par un Conquer (471.1) ou un Hold (471.2). Ce scénario reprend
     * donc `aUnitWalksOntoABattlefield` mot pour mot jusqu'au tour 5 — la marche, le Showdown, le
     * point — puis va deux tours plus loin pour faire ce que la marche vient de rendre possible.
     *
     * **Ce que ça oppose, et qu'aucun test unitaire ne peut opposer** : au tour 3 la même unité
     * n'avait qu'une Location, la Base, et son pas s'écrit `play:…:base` ; au tour 7 elle en a deux
     * et le pas s'écrit `play:…:battlefield:0`. Les deux identifiants sont dans la même liste
     * attendue, à quatre tours d'écart, ce qui rend le gain de la tranche lisible d'un coup d'œil.
     *
     * **`units: [0 => 2]`** est l'assertion qui compte : la seconde unité est arrivée *à* la
     * Location, pas à la Base, et elle n'y est pas passée en chemin (359.2.c). Le contrôle tient
     * (190.4.a), et le Battlefield n'est pas Contested — la 190.3.a.1 exempte celui qu'on contrôle
     * déjà.
     */
    private static function aSecondUnitIsPlayedStraightToTheConqueredBattlefield(): GameScenario
    {
        $conquest = self::aUnitWalksOntoABattlefield();

        return new GameScenario(
            seed: $conquest->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ...$conquest->intents,
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                // 355.2.a — la Location que le Conquer du tour 5 vient d'ouvrir.
                ['seat' => 0, 'action' => 'play', 'energy' => 3, 'location' => 'battlefield:0'],
            ],
            expectedSteps: [
                ...$conquest->expectedSteps,
                'T5 s0 [main] pass',
                'T5 s0 [ending/ending_step] ending:effects',
                'T5 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(6, 1),
                'T6 s1 [main] pass',
                'T6 s1 [ending/ending_step] ending:effects',
                'T6 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(7, 0),
                'T7 s0 [main] play:p0:main-0:8:battlefield:0',
            ],
            expectedFacts: self::facts(
                turn: 7,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // **`points: 2` et non 1** : le Conquer du tour 5 (471.1), puis un **Hold** au
                    // Beginning Phase du tour 7 (471.2) — le tour 6 étant celui d'en face, il n'y
                    // en a qu'un seul entre les deux. C'est ce qui rend le Conquer payant plutôt
                    // que ponctuel, et ce qui donne son sens à jouer une seconde unité ici.
                    //
                    // **`base: 8` et `exhausted: 3`** : les deux unités sont *au* Battlefield et
                    // n'y figurent pas ; ce qui reste à la Base est huit runes, dont les trois qui
                    // viennent de payer (164.2.a).
                    0 => self::seat(hand: 6, mainDeck: 31, runeDeck: 4, base: 8, exhausted: 3, points: 2, channelled: true),
                    1 => self::seat(hand: 7, mainDeck: 32, runeDeck: 5, base: 7, channelled: true),
                ],
                units: [0 => 2],
                controlledBy: [0 => 0],
            ),
        );
    }

    /**
     * **465-468 — le même Move, mais la place est DÉFENDUE : c'est un Combat.**
     *
     * <a id="pourquoi-un-combat"></a>
     * ## Une unité de plus, et la 323.8 change tout
     *
     * `aUnitWalksOntoABattlefield` ouvre un **Non-Combat Showdown** (344.2) : le siège 1 n'a rien
     * là-bas, donc la 323.8 n'a que la moitié de sa condition. Posez une unité adverse au même
     * Battlefield et la même intention produit une suite de pas complètement différente — les trois
     * Steps de la 465, l'assignation des dégâts, les morts, puis le Conquer.
     *
     * C'est ce que cette famille attrape et qu'aucun test unitaire ne voit : `CombatProcessTest`
     * prouve que chaque Step fait son travail, celui-ci prouve **où ils s'insèrent dans un tour**,
     * et que le Cleanup d'un Move (455) suffit à les déclencher sans que personne ne les demande.
     *
     * <a id="unite-posee"></a>
     * **L'unité adverse est POSÉE et non jouée** (`GameScenario::$board`), pour la raison exacte qui
     * fait poser l'unité blessée du scénario du Cleanup : l'amener par la 353 puis la 144 coûterait
     * quatre tours de plus et n'éprouverait rien que les scénarios précédents n'éprouvent déjà. Ce
     * qui est en jeu ici commence au Move du siège 0.
     *
     * **Les deux Might sont déclarés**, comme partout sur ce chemin (`GameScenarioRunner`
     * `#cout-declare`) : un Might vient du corpus, et ce chemin n'a pas de base de données. Ils sont
     * **égaux** exprès — la 467.2.c.4 verse tout le reliquat sur la dernière cible, donc deux unités
     * isolées s'entretuent quel que soit l'écart, et un écart laisserait croire qu'il décide.
     */
    private static function aDefendedBattlefieldIsFoughtOver(): GameScenario
    {
        $walk = self::aUnitWalksOntoABattlefield();

        return new GameScenario(
            seed: $walk->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'play', 'energy' => 3],
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 0, 'action' => 'move', 'unit' => 'p0:main-0:7', 'location' => 'battlefield:0'],
                ['seat' => 0, 'action' => RiftboundTurnActions::PASS_FOCUS],
                ['seat' => 1, 'action' => RiftboundTurnActions::PASS_FOCUS],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
                'T3 s0 [main] play:p0:main-0:7:base',
                'T3 s0 [main] pass',
                'T3 s0 [ending/ending_step] ending:effects',
                'T3 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(4, 1),
                'T4 s1 [main] pass',
                'T4 s1 [ending/ending_step] ending:effects',
                'T4 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(5, 0),
                'T5 s0 [main] move:p0:main-0:7:battlefield:0',
                // 323.8 puis 323.12 — deux camps présents, donc un **Combat** Staged et non un
                // Showdown : c'est la seule ligne qui distingue cette suite de celle du scénario
                // précédent, et tout ce qui suit en découle.
                'T5 s0 [main] combat:open',
                'T5 s0 [main] showdown:pass_focus',
                'T5 s1 [main] showdown:pass_focus',
                // 467 et 468 — les deux Steps que la 347.2.a débloque. Ce ne sont **pas** des
                // fenêtres (467.1, 468.2 en font des Tasks), donc personne n'y est attendu et le
                // scénario n'a rien à déclarer entre les deux.
                'T5 s0 [main] combat:damage',
                'T5 s0 [main] combat:resolve',
            ],
            expectedFacts: self::facts(
                turn: 5,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    0 => self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 6, trash: 1, channelled: true),
                    1 => self::seat(hand: 6, mainDeck: 33, runeDeck: 7, base: 5, points: 2, trash: 1, channelled: true),
                ],
                units: [0 => 0],
                controlledBy: [0 => null],
            ),
            might: [self::DEFENDER => 2, 'main-0' => 2],
            board: static function (Boardgame $game): void {
                $defender = new CardInstance('p1:defender:0', self::DEFENDER, 1, 1, ZoneId::Battlefield);
                $game->battlefieldAt(0)->units->add($defender);
                // 190.4 — le siège 1 le **contrôle** déjà, et sans cette ligne le plateau serait
                // illégal : une unité seule à un Battlefield qu'elle ne contrôle pas devient
                // Contested (190.3.a), donc un Showdown s'ouvrirait dès le premier Cleanup et le
                // scénario parlerait d'autre chose. Le poser contrôlé est ce qui rend le Move du
                // tour 5 la PREMIÈRE chose qui arrive à ce Battlefield.
                $game->battlefieldAt(0)->setController(1);
            },
        );
    }

    /**
     * **807 — le MÊME Combat, et l'attaquant porte `[Assault 2]` : l'issue s'inverse.**
     *
     * <a id="assault"></a>
     * C'est le premier scénario de cette famille dont un **mot-clef** décide de qui meurt, et il
     * est écrit comme un couple avec {@see self::aShieldedDefenderSurvivesTheSameCombat()} : les
     * deux montent le même plateau, changent une seule déclaration, et obtiennent deux fins
     * opposées.
     *
     * Le calcul, à la carte près (467.2, 142.4.b) :
     *
     * | | Might imprimée | courante | dégâts reçus | issue |
     * |---|---|---|---|---|
     * | attaquant `main-0` | 2 | **4** (`[Assault 2]`, 807.1.b) | 3 | survit — 3 < 4 |
     * | défenseur | 3 | 3 | **4** | meurt — 4 ≥ 3 |
     *
     * **Sans le mot-clef, tout s'inverse** : l'attaquant frapperait à 2 (le défenseur à 3 survit)
     * et mourrait des 3 qu'il reçoit. C'est exactement le plateau
     * d'`aDefendedBattlefieldIsFoughtOver` avec un Might de défenseur porté à 3, et la seule chose
     * qui change entre les deux scénarios est ce que le résolveur applique.
     *
     * **Il faut lire le bonus DEUX fois pour que ce soit juste**, et c'est ce qui rend le scénario
     * intéressant : une fois dans `totalMight()` (ce que l'attaquant inflige) et une fois dans
     * `assign()` (ce qu'il faut pour le tuer, 467.2.c.3). Un résolveur branché d'un seul côté
     * rendrait un attaquant qui frappe fort et meurt quand même.
     */
    private static function anAssaultingAttackerKillsWhatItCouldNot(): GameScenario
    {
        return self::aCombatDecidedByAKeyword(
            defenderMight: 3,
            keywords: ['main-0' => ['assault' => 2]],
            survivors: 1,
            // 468.5 — le siège 0 reste seul au Battlefield, donc il établit le contrôle et
            // **Conquiert** (468.5.d) : un point, et la garnison qui le gardera au tour suivant. Les
            // deux points du siège 1 sont ses Hold des tours 2 et 4 (471.2), acquis avant le Combat.
            attackerSeat: self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 6, points: 1, channelled: true),
            defenderSeat: self::seat(
                hand: 6,
                mainDeck: 33,
                runeDeck: 7,
                base: 5,
                trash: 1,
                points: 2,
                channelled: true,
            ),
            controlledBy: 0,
        );
    }

    /**
     * **814 — le miroir, et il se lit dans l'autre sens : le défenseur SURVIT.**
     *
     * | | Might imprimée | courante | dégâts reçus | issue |
     * |---|---|---|---|---|
     * | attaquant `main-0` | 2 | 2 | **4** | meurt — 4 ≥ 2 |
     * | défenseur | 2 | **4** (`[Shield 2]`, 814.1.b) | 2 | survit — 2 < 4 |
     *
     * **Sans le mot-clef, les deux mourraient** — c'est `aDefendedBattlefieldIsFoughtOver` mot pour
     * mot, dont les deux Might égaux font que « deux unités isolées s'entretuent quel que soit
     * l'écart » (467.2.c.4). Le Shield est ce qui casse cette symétrie, et le Battlefield reste au
     * siège 1 : **aucun Conquer**, donc aucun point pour personne.
     */
    private static function aShieldedDefenderSurvivesTheSameCombat(): GameScenario
    {
        return self::aCombatDecidedByAKeyword(
            defenderMight: 2,
            keywords: [self::DEFENDER => ['shield' => 2]],
            survivors: 1,
            attackerSeat: self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 6, trash: 1, channelled: true),
            defenderSeat: self::seat(hand: 6, mainDeck: 33, runeDeck: 7, base: 5, points: 2, channelled: true),
            // 468.5 — le siège 1 est celui qui reste, et il contrôlait déjà : **aucun Conquer**,
            // donc le siège 0 finit à zéro point là où l'Assault lui en donnait un.
            controlledBy: 1,
        );
    }

    /**
     * Le montage commun des deux scénarios ci-dessus — **le même plateau, une déclaration de
     * différence**.
     *
     * Il reprend `aDefendedBattlefieldIsFoughtOver` sans le recopier : mêmes intentions, mêmes pas,
     * même graine, même unité adverse posée à la main (`#unite-posee`). Ce qui varie est la Might
     * déclarée du défenseur, la table de mots-clefs, et ce que le Combat laisse derrière lui — donc
     * exactement ce que le résolveur de couches décide.
     *
     * @param array<string, array<string, int>> $keywords
     * @param array<string, mixed>              $attackerSeat
     * @param array<string, mixed>              $defenderSeat
     */
    private static function aCombatDecidedByAKeyword(
        int $defenderMight,
        array $keywords,
        int $survivors,
        array $attackerSeat,
        array $defenderSeat,
        ?int $controlledBy,
        int $becameMighty = 0,
    ): GameScenario {
        $fought = self::aDefendedBattlefieldIsFoughtOver();

        return new GameScenario(
            seed: $fought->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $fought->intents,
            expectedSteps: $fought->expectedSteps,
            expectedFacts: self::facts(
                turn: 5,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [0 => $attackerSeat, 1 => $defenderSeat],
                units: [0 => $survivors],
                controlledBy: [0 => $controlledBy],
                becameMighty: $becameMighty,
            ),
            might: [self::DEFENDER => $defenderMight, 'main-0' => 2],
            keywords: $keywords,
            board: $fought->board,
        );
    }

    /**
     * **709 — une unité franchit 5 en étant DÉSIGNÉE, et le scénario le voit.**
     *
     * <a id="pourquoi-par-le-combat"></a>
     * ## Le seul franchissement qu'un scénario puisse produire PENDANT sa marche
     *
     * `GameScenario::$board` s'applique **avant** le premier pas, donc une unité qu'il porterait
     * déjà à 5 serait lue à 5 par le premier Cleanup : une **première observation**, qui par la 709
     * ne crie pas (`Cleanup::observeMight()` `#la-premiere-ne-crie-pas`). Et rien d'autre ne fait
     * monter une Might sur ce chemin — un `modifier` viendrait d'une carte, donc du corpus, que ce
     * runner ne lit pas (`GameScenarioRunner` `#cout-declare`).
     *
     * Reste la désignation, et elle est parfaite pour ça : la 323.2 la pose **au milieu** d'un
     * Cleanup, à sa deuxième sous-étape, et `observeMight()` la lit à la dernière. C'est donc la
     * transition la plus serrée que ce moteur produise, et un scénario la déroule ici de bout en
     * bout — Move, Contested, Showdown, Combat, désignation, cri.
     *
     * <a id="assault-3-et-pas-2"></a>
     * ## `[Assault 3]` et non `[Assault 2]`, pour une raison qui n'est pas le franchissement
     *
     * L'attaquant imprime 2 de Might, donc `[Assault 2]` le porte à **4** — sous le seuil — et
     * `[Assault 3]` à 5. Le Combat, lui, se décide à l'identique dans les deux cas : 4 comme 5
     * dépassent les 3 du défenseur, et 3 ne suffit ni contre 4 ni contre 5. **Tous les autres faits
     * sont donc ceux du scénario voisin, ligne pour ligne** — mêmes pas, mêmes sièges, même
     * Conquer — et le seul écart est le cri. C'est ce qui rend ce scénario lisible : ce qu'il ajoute
     * est isolé par construction, pas par une lecture attentive.
     */
    private static function anAttackerCrossesFiveMightWhenDesignated(): GameScenario
    {
        return self::aCombatDecidedByAKeyword(
            defenderMight: 3,
            keywords: ['main-0' => ['assault' => 3]],
            survivors: 1,
            attackerSeat: self::seat(hand: 6, mainDeck: 32, runeDeck: 6, base: 6, points: 1, channelled: true),
            defenderSeat: self::seat(
                hand: 6,
                mainDeck: 33,
                runeDeck: 7,
                base: 5,
                trash: 1,
                points: 2,
                channelled: true,
            ),
            controlledBy: 0,
            // Une seule fois : la désignation tombe à la fin du Combat (468.7.a) et la Might
            // redescend à 2, ce qu'aucun événement ne dit — la 709 ne parle que des montées.
            becameMighty: 1,
        );
    }

    /**
     * Une unité blessée à la Base du siège 0, que rien de ce moteur ne sait produire.
     *
     * Son `cardId` n'est d'aucun deck : ce qu'un scénario du Cleanup éprouve est la 323, pas la
     * résolution du corpus, et une carte inventée rend le Might déclaré lisible à côté d'elle.
     */
    /**
     * **718 / 719 — une unité du siège 0 avec un Equipment ATTACHÉ, à sa Base.**
     *
     * Deux cartes inventées comme `wound()` en invente une, et pour la raison qu'elle donne : ce
     * qu'un scénario d'attache éprouve est la 137/719, pas la résolution du corpus. La 435.2.a
     * réserve l'Attach aux Game Effects et le handler n'arrive qu'à la tranche 2 — ce plateau est
     * donc **le seul moyen** d'observer les conséquences de l'attache avant que le geste existe,
     * exactement ce que `GameScenario::$board` est fait pour porter.
     *
     * Le lien est écrit dans le sens de la 718.5.d — porté par l'**attaché** —, et les deux cartes
     * sont posées à la même Location, ce que la 719.3 exige.
     */
    private static function equipped(Boardgame $game, int $damage = 0): void
    {
        $unit = new CardInstance('p0:equipped:0', self::EQUIPPED, 0, 0, ZoneId::Base);
        $unit->markDamage($damage);
        $game->player(0)->base->add($unit);

        $gear = new CardInstance('p0:gear:0', self::GEAR, 0, 0, ZoneId::Base);
        $gear->attachTo('p0:equipped:0');
        $game->player(0)->base->add($gear);
    }

    /**
     * **363 / 740.1.a — un commandant et une alliée à la MÊME Base du siège 0.**
     *
     * Deux cartes inventées comme `wound()` en invente une, et pour la raison qu'elle donne : ce
     * qu'un scénario de passive éprouve est la 363, pas la résolution du corpus. La seule carte du
     * corpus qui porte la forme est un Legend qu'aucune main ne tient (`Garen, Commander`), donc
     * ce plateau est **le seul moyen** d'observer une passive amie sur une partie déroulée — ce
     * que `GameScenario::$board` est fait pour porter.
     *
     * Les deux sont posées à la **même Location** (141.1.a.1) parce que `mightFactsOf()` ne balaie
     * que les Bases : un commandant au Battlefield rendrait le fait illisible plutôt que faux.
     */
    private static function commandedAlly(Boardgame $game, int $allyDamage = 0, int $commanderDamage = 0): void
    {
        $ally = new CardInstance('p0:ally:0', self::WOUNDED, 0, 0, ZoneId::Base);
        $ally->markDamage($allyDamage);
        $game->player(0)->base->add($ally);

        $commander = new CardInstance('p0:commander:0', self::COMMANDER, 0, 0, ZoneId::Base);
        $commander->markDamage($commanderDamage);
        $game->player(0)->base->add($commander);
    }

    /**
     * **363 — une passive AMIE monte la Might d'une autre carte, et rien n'est stocké.**
     *
     * ```
     * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
     * 740.1.a. A "friendly" object is an object controlled by the same player.
     * ```
     *
     * <a id="la-sixieme-source-sur-une-partie"></a>
     * ## Il se lit contre `anAttachedMightBonusRaisesTheMight`, et c'est tout son intérêt
     *
     * Même montage à un mot près : une unité à **3** imprimés, **4** dégâts marqués, et de quoi la
     * porter à 5. Ce qui change est **d'où vient le bonus** — là un gear qui lui est attaché
     * (137.3), ici une carte que rien ne relie à elle sinon d'être amie et au même endroit. C'est
     * la première fois qu'une partie déroulée voit une Might dépendre d'une **autre** carte.
     *
     * **`activeEffects: 0` est l'assertion qui compte** : un accord continu se relit à chaque
     * calcul et n'est jamais posé (`ContinuousGrant` `#derive-jamais-stocke`), donc rangé en
     * `ActiveEffect` il serait tombé à la 317.2.c au tour 2 — et l'unité serait morte au Cleanup
     * suivant, ce que le scénario ci-dessous fait arriver pour de bon.
     *
     * **La survie est la seconde moitié de la démonstration** : 4 dégâts sur 3 imprimés sont létaux
     * (142.4.b), et la 3b ne la tue pas — donc le résolveur a bien lu la passive **avant** que le
     * Cleanup ne compare. Les dégâts sont ensuite effacés par la 3c (317.2.b), d'où `damage: 0`.
     *
     * **Le commandant reste à son imprimée** (355.9 : « *Other* ») : sa carte ne se renforce pas
     * elle-même, et un résolveur qui l'aurait inclus l'aurait fait lire 5.
     */
    private static function aFriendlyPassiveRaisesAnAlly(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // `base: 4` — les deux runes du montage, plus l'alliée et son commandant.
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 4, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 475-482 — aucun effet stocké, et la Might monte quand même.
                activeEffects: 0,
                might: ['p0:ally:0' => 5, 'p0:commander:0' => 3],
            ),
            might: [self::WOUNDED => 3, self::COMMANDER => 3],
            friendlyGrants: [self::COMMANDER => [
                new FriendlyGrant(
                    new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2),
                    unitsOnly: false,
                    excludesSource: true,
                    atSourceLocation: false,
                ),
            ]],
            board: static function (Boardgame $game): void {
                // 4 dégâts contre 3 imprimés : létal SANS la passive, survivable avec.
                self::commandedAlly($game, allyDamage: 4);
            },
        );
    }

    /**
     * **363 — le commandant meurt, sa passive tombe, et l'alliée meurt au MÊME ménage.**
     *
     * <a id="le-point-fixe-de-la-322-le-voit"></a>
     * ## C'est le point fixe de la 322 qui rend ce scénario possible
     *
     * ```
     * 322. If a cleanup causes any changes … another cleanup becomes Outstanding.
     * 363. Passive Abilities apply as long as their source is on the board.
     * ```
     *
     * Le premier passage tue le commandant (5 dégâts sur 3 imprimés) ; à ce moment l'alliée est
     * encore à 5 et survit à ses 4 dégâts. Le passage **suivant** la relit à 3 — la source a quitté
     * le Board — et la 323.4 la tue à son tour. Les deux morts sont donc dans le même Cleanup, à
     * deux passes d'écart, et `trash: 2` est ce qui le dit.
     *
     * **Aucune ligne n'a été écrite pour ça**, et c'est ce que le scénario constate : la passive
     * n'est nulle part sur le plateau, donc rien n'a à la retirer. C'est le ⚖️ n°1 de la task-30
     * (`#derive-jamais-stocke`) vérifié par une partie — rangée en `ActiveEffect`, elle aurait
     * survécu à la mort de sa source et l'alliée serait restée debout.
     */
    private static function aDeadCommanderTakesItsPassiveWithIt(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // `base: 2` — les deux runes seules ; `trash: 2` — les deux unités, mortes au
                    // même Cleanup et à deux passes d'écart (`#le-point-fixe-de-la-322-le-voit`).
                    0 => self::seat(
                        hand: 5,
                        mainDeck: 34,
                        runeDeck: 10,
                        base: 2,
                        trash: 2,
                        damage: 0,
                        channelled: true,
                    ),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                activeEffects: 0,
                // Les deux sont parties : la table est vide, ce qui est la moitié qu'un compte de
                // zone ne dit pas — une unité à Might inchangée y figurerait encore.
                might: [],
            ),
            might: [self::WOUNDED => 3, self::COMMANDER => 3],
            friendlyGrants: [self::COMMANDER => [
                new FriendlyGrant(
                    new ContinuousGrant(EffectLayer::Arithmetic, ModifierOperation::Increase, null, 2),
                    unitsOnly: false,
                    excludesSource: true,
                    atSourceLocation: false,
                ),
            ]],
            board: static function (Boardgame $game): void {
                // 5 dégâts sur le commandant : sa propre passive ne le renforce pas (355.9), donc
                // il meurt à la première passe. L'alliée, elle, ne meurt qu'à la seconde.
                self::commandedAlly($game, allyDamage: 4, commanderDamage: 5);
            },
        );
    }

    private static function wound(Boardgame $game, int $damage): void
    {
        $card = new CardInstance('p0:wounded:0', self::WOUNDED, 0, 0, ZoneId::Base);
        $card->markDamage($damage);
        $game->player(0)->base->add($card);
    }

    /**
     * **137.3 / 718.4 — un Might Bonus attaché fait monter la Might, et il ne tombe PAS au tour
     * suivant.**
     *
     * ```
     * 137.3.a. The Might Bonus is applied while Attached and stops applying as soon as the card
     *          with the Might Bonus is no longer Attached.
     * 718.4.   While in this state, the card's Might Bonus modulates the Top-Most Card's Might.
     * ```
     *
     * <a id="pas-une-duree"></a>
     * ## Il se lit contre `aThisTurnBonusExpiresAtTheEndOfTheTurn`, et c'est tout son intérêt
     *
     * Même montage à un mot près : une unité à **3** imprimés, **4** dégâts marqués, et de quoi la
     * porter à 6. Le scénario du `this turn` la voit revenir à 3 au tour 2 (317.2.c a vidé la
     * liste) ; celui-ci la garde à **6**, parce qu'un Might Bonus n'est pas un effet à durée mais
     * une conséquence de l'attache — la 137.3.a le fait cesser « *as soon as the card … is no
     * longer Attached* » et jamais à la 3d. C'est le ⚖️ n°1 de la task-30 vérifié par une
     * partie plutôt que par un test unitaire : rangé en `ActiveEffect`, ce bonus serait tombé ici.
     *
     * La survie de l'unité est la seconde moitié de la démonstration : 4 dégâts sur 3 imprimés sont
     * létaux (142.4.b), et la 3b ne la tue pas — donc le résolveur a bien lu le gear **avant** que
     * le Cleanup ne compare. Les dégâts sont ensuite effacés par la 3c (317.2.b), d'où `damage: 0`.
     */
    private static function anAttachedMightBonusRaisesTheMight(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // `base: 4` — les deux runes du montage, plus l'unité et son gear.
                    0 => self::seat(hand: 5, mainDeck: 34, runeDeck: 10, base: 4, damage: 0, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 475-482 — aucun effet stocké, et la Might monte quand même : c'est exactement ce
                // que le ⚖️ n°1 achète (`LayersResolver` `#might-bonus`).
                activeEffects: 0,
                // 3 imprimés + 3 de Might Bonus. Le gear n'y figure pas : il n'a pas de Might
                // (150.4), donc `UnitMight::of()` rend `null` et `mightFactsOf()` l'écarte.
                might: ['p0:equipped:0' => 6],
                attachedTo: ['p0:gear:0' => 'p0:equipped:0'],
            ),
            might: [self::EQUIPPED => 3],
            mightBonus: [self::GEAR => 3],
            board: static function (Boardgame $game): void {
                // 4 dégâts contre 3 imprimés : létal SANS le gear, survivable avec.
                self::equipped($game, damage: 4);
            },
        );
    }

    /**
     * **719.5 — l'unité meurt, le gear se DÉTACHE et reste où il est.**
     *
     * ```
     * 719.5. When a Top-Most Card changes zones from a board zone to a non-board zone, all Attached
     *        cards Detach from it, remaining in their current zones.
     * ```
     *
     * <a id="reste-ou-il-est"></a>
     * ## Deux faits, et il en faut deux — un seul se lirait de travers
     *
     * `attachedTo` devient **vide** (le lien est coupé) et `base` vaut **3** au lieu de 4 : l'unité
     * est partie au Trash, le gear est resté. Un détachement qui aurait « rangé » le gear ailleurs
     * — au Trash avec son porteur, ou à une autre zone — donnerait la même table d'attaches et un
     * compte différent, donc c'est le compte qui porte la moitié « *remaining in their current
     * zones* » de la règle.
     *
     * **6 dégâts et non 4**, pour que le Kill ait lieu *malgré* le bonus : la 142.4.b compare la
     * Might COURANTE (6), donc une unité équipée demande plus de dégâts pour mourir. Le scénario
     * ci-dessus tient l'autre bout de la même comparaison.
     *
     * **Le détachement a lieu au CLEANUP** (`Cleanup` `#detaches`) et pas dans `moveTo()`, parce
     * que la moitié qui porte sur les *autres* objets a besoin du plateau (§7.3). Ce
     * scénario est ce qui le vérifie de bout en bout : rien dans la mort de l'unité ne dit au gear
     * qu'il doit se détacher, c'est le ménage qui le constate.
     */
    private static function aDeadTopMostLeavesItsGearDetached(): GameScenario
    {
        $first = self::aFullFirstTurn();

        return new GameScenario(
            seed: $first->seed,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: $first->intents,
            expectedSteps: $first->expectedSteps,
            expectedFacts: self::facts(
                turn: 2,
                turnPlayer: 1,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // `base: 3` — les deux runes et le GEAR, qui n'a pas bougé (719.5) ; `trash: 1`
                    // — l'unité, tuée par la 323.4.
                    0 => self::seat(
                        hand: 5,
                        mainDeck: 34,
                        runeDeck: 10,
                        base: 3,
                        trash: 1,
                        damage: 0,
                        channelled: true,
                    ),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                activeEffects: 0,
                // L'unité n'est plus là ; le gear n'a pas de Might. La table est donc vide, et
                // c'est `attachedTo` qui porte le fait.
                might: [],
                // 719.5 — le lien est coupé.
                attachedTo: [],
            ),
            might: [self::EQUIPPED => 3],
            mightBonus: [self::GEAR => 3],
            board: static function (Boardgame $game): void {
                // 6 dégâts contre 6 de Might courante : létal MALGRÉ le gear (142.4.b).
                self::equipped($game, damage: 6);
            },
        );
    }

    /**
     * **719.3.a — un Standard Move emporte le gear attaché.**
     *
     * ```
     * 719.3.   A Top-Most Card and all cards Attached to it are at the same location.
     * 719.3.a. When the Top-Most Card changes locations, all Attached cards change locations.
     * 718.5.c. Attached cards cannot be moved separately from the Top-Most Card.
     * ```
     *
     * <a id="le-gear-suit"></a>
     * ## `units: [0 => 2]` est le fait, et il dit deux choses d'un coup
     *
     * Deux cartes sont **à** ce Battlefield pour un seul Move : l'unité et son gear. C'est la 719.3
     * rendue visible par un compte — la même façon dont la 1.12 s'est rendue visible —, et c'est
     * aussi ce qui distingue un gear **porté** d'un gear laissé derrière : `base` tombe de 4 à 2,
     * donc les deux cartes ont quitté la Base ensemble.
     *
     * **Le pas rendu ne nomme QUE l'unité** (`move:p0:equipped:0:battlefield:0`), et c'est écrit :
     * la 718.5.c dit qu'un attaché « *cannot be moved separately* », donc il n'a pas fait de Move —
     * il a changé de Location. L'inscrire dans le retour de `perform()` ferait crier
     * `move_completed` pour lui (455) et déclencherait une capacité que personne n'a bougée
     * (`StandardMove::perform()`).
     *
     * Le reste de la suite est celui d'`aUnitWalksOntoABattlefield` : le Move conteste (452), le
     * Cleanup met un Showdown en Staged (323.7, 323.11), les deux sieges passent le Focus (347.2.a)
     * et le contrôle s'établit — donc un point (348.2.a.1, 471.1). Il n'est pas rejoué pour
     * lui-même, il est ce qui rend le Move réel plutôt que simulé.
     */
    private static function aMoveCarriesTheAttachedGear(): GameScenario
    {
        return new GameScenario(
            seed: 42,
            decks: self::decks(),
            mulligans: self::keepBoth(),
            intents: [
                // L'unité est posée par le montage, donc elle est PRÊTE dès le premier tour — un
                // Move n'a pas à attendre l'Awaken de la 416.2 comme dans
                // `aUnitWalksOntoABattlefield`, où l'unité entre épuisée (359.2.c).
                ['seat' => 0, 'action' => 'move', 'unit' => 'p0:equipped:0', 'location' => 'battlefield:0'],
                ['seat' => 0, 'action' => RiftboundTurnActions::PASS_FOCUS],
                ['seat' => 1, 'action' => RiftboundTurnActions::PASS_FOCUS],
                ['seat' => 0, 'action' => RiftboundTurnEngine::PASS],
                ['seat' => 1, 'action' => RiftboundTurnEngine::PASS],
            ],
            expectedSteps: [
                ...self::forcedStepsOfATurn(1, 0),
                'T1 s0 [main] move:p0:equipped:0:battlefield:0',
                'T1 s0 [main] combat:open',
                'T1 s0 [main] showdown:pass_focus',
                'T1 s1 [main] showdown:pass_focus',
                'T1 s0 [main] combat:close',
                'T1 s0 [main] pass',
                'T1 s0 [ending/ending_step] ending:effects',
                'T1 s0 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(2, 1),
                'T2 s1 [main] pass',
                'T2 s1 [ending/ending_step] ending:effects',
                'T2 s1 [ending/expiration_step] ending:expiration',
                ...self::forcedStepsOfATurn(3, 0),
            ],
            expectedFacts: self::facts(
                turn: 3,
                turnPlayer: 0,
                firstPlayer: 0,
                battlefields: ['field-0-2', 'field-1-1'],
                seats: [
                    // `points: 2` et non 1, et les deux points ne viennent pas de la même règle :
                    // le Conquer du tour 1 (348.2.a.1, 471.1), puis le **Hold** du Scoring Step du
                    // tour 3 (471.2) — le siège contrôle toujours le Battlefield, donc il marque
                    // de nouveau. `aUnitWalksOntoABattlefield` n'en montre qu'un parce qu'il
                    // s'arrête juste après `combat:close`, avant tout Scoring Step suivant.
                    //
                    // **`base: 4`** : les deux runes du montage plus les deux channelées du tour 3
                    // — l'unité et son gear sont partis au Battlefield ensemble.
                    0 => self::seat(hand: 6, mainDeck: 33, runeDeck: 8, base: 4, points: 2, channelled: true),
                    1 => self::seat(hand: 5, mainDeck: 34, runeDeck: 9, base: 3, channelled: true),
                ],
                // 719.3.a — DEUX cartes à ce Battlefield pour un seul Move (`#le-gear-suit`).
                units: [0 => 2],
                controlledBy: [0 => 0],
                // Le lien a survécu au déplacement : Base et Battlefield sont deux zones du Board,
                // donc la condition de `CardInstance::moveTo()` (`#detache`) ne se déclenche pas.
                attachedTo: ['p0:gear:0' => 'p0:equipped:0'],
            ),
            might: [self::EQUIPPED => 3],
            mightBonus: [self::GEAR => 3],
            board: static function (Boardgame $game): void {
                self::equipped($game);
            },
        );
    }

    /**
     * The family. A slice adds its scenario here and nowhere else.
     *
     * @return iterable<string, array{GameScenario}>
     */
    public static function scenarios(): iterable
    {
        yield 'a full first turn, both seats keeping' => [self::aFullFirstTurn()];
        yield 'two full turns, and the Turn Player back where it started' => [self::twoFullTurns()];
        yield 'the seed gives the first turn to seat 1' => [self::theSecondSeatLeadsOff()];
        yield 'a two-card Mulligan changes the cards and not the turn' => [self::afterATwoCardMulligan()];
        yield 'a unit is played on the third turn' => [self::aUnitPlayedOnTheThirdTurn()];
        yield 'the Chosen Champion is played from its zone' => [self::theChosenChampionPlayedFromItsZone()];
        yield 'a posed card is withdrawn back to the hand' => [self::aPosedCardIsWithdrawn()];
        yield 'a posed champion is withdrawn back to its zone' => [self::aPosedChampionIsWithdrawnToItsZone()];
        yield 'a reaction is answered inside the window' => [self::aReactionAnsweredInTheWindow()];
        yield 'an activated ability posts its own item and resolves' => [
            self::anAbilityIsActivatedAndResolves(),
        ];
        yield 'an activated ability is paid by exhausting its source' => [
            self::anAbilityIsPaidByExhaustingItsSource(),
        ];
        yield 'a lethally damaged unit dies at the first cleanup' => [
            self::aLethallyDamagedUnitDiesAtTheFirstCleanup(),
        ];
        yield 'a sub-lethal wound is healed at the end of the turn' => [
            self::asubLethalWoundIsHealedAtTheEndOfTheTurn(),
        ];
        yield 'an attached Might Bonus raises the Might and outlives the turn' => [
            self::anAttachedMightBonusRaisesTheMight(),
        ];
        yield 'a dead Top-Most leaves its gear on the board, detached' => [
            self::aDeadTopMostLeavesItsGearDetached(),
        ];
        yield 'a Standard Move carries the attached gear' => [self::aMoveCarriesTheAttachedGear()];
        yield 'a friendly passive raises an ally that would have died' => [
            self::aFriendlyPassiveRaisesAnAlly(),
        ];
        yield 'a dead commander takes its passive with it' => [
            self::aDeadCommanderTakesItsPassiveWithIt(),
        ];
        yield 'a this-turn bonus expires at the end of the turn' => [
            self::aThisTurnBonusExpiresAtTheEndOfTheTurn(),
        ];
        yield 'a permanent bonus outlives the turn' => [self::aPermanentBonusOutlivesTheTurn()];
        yield 'a buff counter outlives the turn' => [self::aBuffCounterOutlivesTheTurn()];
        yield 'a spent buff stops holding the unit alive' => [self::aSpentBuffStopsHoldingTheUnitAlive()];
        yield 'a granted keyword expires at the end of the turn' => [self::aGrantedKeywordExpiresAtTheEndOfTheTurn()];
        yield 'a lone unit gets the conditional bonus' => [self::aLoneUnitGetsTheConditionalBonus()];
        yield 'an accompanied unit does not' => [self::anAccompaniedUnitDoesNotGetTheConditionalBonus()];
        yield 'a unit walks onto a battlefield and conquers it' => [self::aUnitWalksOntoABattlefield()];
        yield 'a ganking unit walks from one battlefield to another' => [
            self::aGankingUnitWalksFromBattlefieldToBattlefield(),
        ];
        yield 'an ambush unit is played where its friends already stand' => [
            self::anAmbushUnitIsPlayedWhereItsFriendsStand(),
        ];
        yield 'a second unit is played straight to the conquered battlefield' => [
            self::aSecondUnitIsPlayedStraightToTheConqueredBattlefield(),
        ];
        yield 'a defended battlefield is fought over' => [self::aDefendedBattlefieldIsFoughtOver()];
        yield 'an attacker with Assault kills what it could not' => [
            self::anAssaultingAttackerKillsWhatItCouldNot(),
        ];
        yield 'a defender with Shield survives the same combat' => [
            self::aShieldedDefenderSurvivesTheSameCombat(),
        ];
        yield 'an attacker crosses five Might when it is designated' => [
            self::anAttackerCrossesFiveMightWhenDesignated(),
        ];
        yield 'a spell kills a unit outright' => [self::aSpellKillsAUnitOutright()];
        yield 'nothing runs before rule 118' => [self::nothingRunsBeforeRule118()];
    }

    /** Completeness: the run took these steps, in this order, and stopped in this state. */
    #[DataProvider('scenarios')]
    public function test_a_scenario_walks_the_steps_it_declares(GameScenario $scenario): void
    {
        $run = (new GameScenarioRunner())->run($scenario);

        self::assertSame($scenario->expectedSteps, $run->steps);

        foreach ($scenario->expectedFacts as $key => $expected) {
            self::assertSame($expected, $run->facts[$key] ?? null, $key);
        }
    }

    /**
     * Determinism: the same triplet, run twice, from freshly built decks and policies.
     *
     * The digest is asserted first because it names the field that moved; the payload second
     * because it is the only one of the two that can say nothing moved at all.
     */
    #[DataProvider('scenarios')]
    public function test_a_scenario_replays_identically(GameScenario $scenario): void
    {
        $runner = new GameScenarioRunner();

        $first = $runner->run($scenario);
        $second = $runner->run($scenario);

        self::assertSame($first->steps, $second->steps, 'the same decisions must produce the same steps');
        self::assertSame($first->facts, $second->facts);
        self::assertSame($first->payload, $second->payload, 'rule 115 to 317, byte for byte');
    }

    /**
     * The six tasks of a turn that nobody is asked about, up to and including the one that opens
     * the Main Phase — rules 315.1.b, 315.2.a.1, 315.2.b.2, 315.3.b, 315.4.b and 316.3, in that
     * order.
     *
     * Written out once because every scenario walks them and none of them is what a scenario is
     * about; the parts a scenario *is* about — its decisions, its handovers — stay literal in the
     * scenario itself. This is a shorthand for a hand-written list, not a derivation: it names the
     * six tasks rather than asking the engine which they are.
     *
     * @return list<string>
     */
    private static function forcedStepsOfATurn(int $turn, int $seat): array
    {
        return [
            sprintf('T%d s%d [awaken] awaken:ready', $turn, $seat),
            sprintf('T%d s%d [beginning/beginning_step] beginning:effects', $turn, $seat),
            sprintf('T%d s%d [beginning/scoring_step] beginning:hold', $turn, $seat),
            sprintf('T%d s%d [channel] channel:runes', $turn, $seat),
            sprintf('T%d s%d [draw] draw:card', $turn, $seat),
            // 316.2/316.3 — la Main Phase doit vider les Rune Pools avant d'attendre quiconque,
            // ce qui en fait la sixième tâche imposée d'un tour et non la cinquième.
            sprintf('T%d s%d [main] main:rune_pool', $turn, $seat),
        ];
    }

    /**
     * @param list<string>                     $battlefields the selected Battlefield of seat 0, then of seat 1
     * @param array<int, array<string, mixed>> $seats
     * @param array<int, int|null>             $contestedBy  452 — position du Battlefield => siège qui conteste
     * @param array<int, int>                  $units        141.1.a.1 — position => combien d'unités y sont
     * @param array<int, bool>                 $combatStaged 463 — position => deux camps y sont-ils
     * @param array<int, int|null>             $controlledBy 190.2 — position => siège qui contrôle
     * @param array<string, int>               $might        475-482 — instance => Might courante
     *
     * @param array<int, string>          $battlefields
     * @param array<int, array<string, mixed>> $seats
     * @param array<int, int|null>        $contestedBy
     * @param array<int, int>             $units
     * @param array<int, bool>            $combatStaged
     * @param array<int, int|null>        $controlledBy
     * @param array<string, int>          $might
     * @param array<string, string>       $attachedTo
     *
     * @return array<string, mixed>
     */
    private static function facts(
        int $turn,
        int $turnPlayer,
        int $firstPlayer,
        array $battlefields,
        array $seats,
        string $phase = 'main',
        ?string $step = null,
        // 452 / 463 — l'état de position d'un Battlefield, par position et dans l'ordre du
        // plateau. `null` partout est ce que la 170.11.b donne à un plateau que personne n'a
        // encore approché, donc le défaut est aussi l'attente de tous les scénarios d'avant.
        array $contestedBy = [],
        array $units = [],
        array $combatStaged = [],
        // 190.2.b — `null` partout par défaut : un Battlefield n'appartient à personne tant qu'un
        // Conquer (471.1) ou un Hold (471.2) ne l'a pas donné, et jusqu'à la task-06 aucun des deux
        // ne pouvait se produire.
        array $controlledBy = [],
        // 475-482 — combien d'effets s'appliquent encore, et la Might courante des unités de Base.
        // Zéro et vide par défaut : rien n'en posait avant la tranche 2 de la task-23, et aucune
        // unité de Base n'a de Might déclaré dans les scénarios qui n'en parlent pas.
        int $activeEffects = 0,
        array $might = [],
        // 709 — combien de Might ont franchi 5 vers le haut pendant la marche. Zéro par défaut, ce
        // qui est exact de tous les scénarios écrits avant la task-25 : le seul producteur du corpus
        // qui fasse franchir le seuil à ce chemin est un `[Assault X]` activé par sa désignation, et
        // aucun scénario n'en pose une sur une unité assez grosse.
        int $becameMighty = 0,
        // 702.2.b — combien de compteurs de Buff ont été dépensés pendant la marche. Zéro par
        // défaut, ce qui est exact de tous les scénarios écrits avant la task-26 : `Buff::spend()`
        // n'existait pas, et aucun handler d'effet ne l'appelle encore (`Buff`
        // `#hors-effectexecutor`), donc seul un scénario qui le pose lui-même peut en compter.
        int $buffSpent = 0,
        // 718 / 719 — les liens d'attache du Board, `attaché => Top-Most`. Vide par défaut, ce qui
        // est exact de tous les scénarios écrits avant la task-30 : `CardInstance::attachTo()`
        // n'avait aucun appelant, donc aucun plateau ne pouvait porter d'attache. Seuls les liens
        // RÉELS y figurent — un détachement se lit par la disparition d'une clef, et le fait que le
        // gear soit RESTÉ (719.5) par le compte de `base` qui ne bouge pas.
        array $attachedTo = [],
    ): array {
        return [
            'turn' => $turn,
            'turnPlayer' => $turnPlayer,
            'firstPlayer' => $firstPlayer,
            'phase' => $phase,
            'step' => $step,
            'gameOver' => false,
            'winner' => null,
            // Rule 170.11.b: a Battlefield belongs to nobody until it is Held or Conquered, and
            // 471.2 grants a Hold only over a Battlefield the Turn Player already Controls.
            'battlefields' => array_map(
                static fn (int $position, string $card): array => [
                    'card' => $card,
                    'controller' => $controlledBy[$position] ?? null,
                    'contestedBy' => $contestedBy[$position] ?? null,
                    'units' => $units[$position] ?? 0,
                    'combatStaged' => $combatStaged[$position] ?? false,
                ],
                array_keys($battlefields),
                $battlefields,
            ),
            'activeEffects' => $activeEffects,
            'might' => $might,
            'becameMighty' => $becameMighty,
            'buffSpent' => $buffSpent,
            'attachedTo' => $attachedTo,
            'seats' => $seats,
        ];
    }

    /**
     * A seat as rule 116 leaves it, with only what the scenario's turns changed named.
     *
     * The defaults are the Setup Process's own result — four in hand, thirty-five in the Main
     * Deck, twelve runes, nothing in play — so a scenario's expectation reads as *what this run
     * did*, and a value nobody names is a value nobody expected to move.
     *
     * @return array<string, mixed>
     */
    private static function seat(
        int $hand = 4,
        int $mainDeck = self::MAIN_DECK_SIZE - 4,
        int $runeDeck = 12,
        int $base = 0,
        int $exhausted = 0,
        int $trash = 0,
        int $points = 0,
        bool $mulliganed = true,
        bool $channelled = false,
        int $damage = 0,
    ): array {
        return [
            'points' => $points,
            'hand' => $hand,
            'mainDeck' => $mainDeck,
            'runeDeck' => $runeDeck,
            'base' => $base,
            'exhausted' => $exhausted,
            'trash' => $trash,
            // 418.1.b — les dégâts marqués sur la Base, sommés. Zéro partout sauf quand un
            // scénario en pose (`GameScenario::$board`) : rien n'en inflige en partie réelle tant
            // que la 355.8 n'a pas de producteur.
            'damage' => $damage,
            // Rule 317.2.d empties every Rune Pool at the end of a turn, and 316.3 again on the
            // way into a Main Phase, so a run that stops at either finds them empty.
            'energy' => 0,
            'power' => [],
            'mulliganed' => $mulliganed,
            'channelled' => $channelled,
        ];
    }

    /** @return \Closure(): array<int, KeepHandPolicy> */
    private static function keepBoth(): \Closure
    {
        return static fn (): array => [0 => new KeepHandPolicy(), 1 => new KeepHandPolicy()];
    }

    /** @return \Closure(): array{Deck, Deck} */
    private static function decks(): \Closure
    {
        return static fn (): array => [self::buildDeck(0), self::buildDeck(1)];
    }

    /**
     * The shape every list in `Resources/Decks/*.txt` has: a Legend, a Chosen Champion, three
     * Battlefields, twelve runes and a main deck — **the same fixture as
     * `RiftboundGameSetupTest::buildDeck()`**, on purpose.
     *
     * It is copied rather than shared because this slice writes tests and does not restructure the
     * ones that pass; extracting it would edit two green test classes to save thirty lines. Should
     * a third caller want it, that is the moment it becomes a fixture of its own.
     */
    private static function buildDeck(int $suffix): Deck
    {
        $deck = (new Deck())
            ->setName("Scenario deck {$suffix}")
            ->setGame((new Game())->setSlug('riftbound'))
        ;

        self::add($deck, 'main', self::MAIN_DECK_SIZE, "main-{$suffix}");
        self::add($deck, 'rune', 6, "rune-fury-{$suffix}", 'fury');
        self::add($deck, 'rune', 6, "rune-calm-{$suffix}", 'calm');

        for ($i = 0; $i < 3; $i++) {
            self::add($deck, 'battlefield', 1, "field-{$suffix}-{$i}");
        }

        self::add($deck, 'legend', 1, "legend-{$suffix}");
        self::add($deck, 'champion', 1, "champion-{$suffix}");

        return $deck;
    }

    private static function add(
        Deck $deck,
        string $section,
        int $quantity,
        string $originId,
        ?string $domain = null,
    ): void {
        $card = (new CardRiftbound())->setName($originId);
        $card->setOriginId($originId);
        if ($domain !== null) {
            $card->addDomain((new Domain())->setOriginId($domain)->setName(ucfirst($domain)));
        }

        $deck->addDeckCard(
            (new DeckCard())->setCard($card)->setQuantity($quantity)->setSection($section),
        );
    }
}
