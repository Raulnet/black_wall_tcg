<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Effect;

use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Action\Burn;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\Empower;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\LeaveChain;
use App\Plugin\Riftbound\Game\Action\PlaceInZone;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\Recall;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ReturnToHand;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\Stun;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\AffectedObjects;
use App\Plugin\Riftbound\Game\Effect\CardPlacement;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectMatches;
use App\Plugin\Riftbound\Game\Effect\Condition\PhaseIs;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\DerivedAmount;
use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\MightBound;
use App\Plugin\Riftbound\Game\Play\MightComparison;
use App\Plugin\Riftbound\Game\Play\PlayDestinations;
use App\Plugin\Riftbound\Game\Play\PlayerTarget;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetPlayerRole;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
/**
 * Ce que **l'exécution d'un effet** fait au plateau — règles 414 à 419, plus les deux règles qui
 * décident de ce qui n'arrive PAS (359.3.e.6 et 418.1.e).
 *
 * Quatre des six handlers sont **inatteignables depuis un sort du corpus** tant que la 355.8 n'a pas
 * de producteur (`EffectExecutor` `#cibles`), et ils sont testés quand même — c'est ici qu'ils
 * existent, et les tasks 05 et 06 construiront des `EffectStep` avec cible exactement comme ces
 * tests le font.
 */
use App\Tests\Plugin\Riftbound\Game\Effect\Condition\AlwaysAnswers;
use PHPUnit\Framework\TestCase;

final class EffectExecutorTest extends TestCase
{
    /**
     * **730.1 — l'XP monte sur le siège NOMMÉ, et lui seul.**
     *
     * ```
     * 730.1.     To Gain XP, increase the value of XP marked on the Player.
     * 823.1.c.1. "When I Conquer or Hold, MY CONTROLLER gains X XP."
     * ```
     *
     * Le régime de `draw` : un effet qui nomme un joueur et **aucun objet**, donc rien à désigner
     * (355.8) et rien à ignorer si le plateau a bougé (`ExecutableEffect` `#gain-xp`). Le siège
     * reçu par `execute()` est celui du contrôleur de l'item qui résout.
     */
    public function test_gain_xp_raises_the_named_seat_and_leaves_the_other_at_zero(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 1, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainXp, 3),
        ]));

        self::assertSame(3, $game->player(1)->xp(), 'rule 730.1');
        self::assertSame(0, $game->player(0)->xp(), 'l’autre siège n’a rien gagné');
    }

    /**
     * **317.2.d — l'XP s'accumule et ne se perd pas.** Deux `[Hunt 2]` dans un tour font 4, là où
     * l'Expiration Step ne fait tomber que « *any unspent Energy and Power* » : l'XP n'y est pas
     * nommée, et c'est ce qui la distingue des deux autres ressources (729). Elle ne redescend
     * qu'en étant **dépensée** (730.2), ce qu'aucun handler n'écrit encore.
     */
    public function test_gain_xp_accumulates_across_resolutions(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainXp, 2),
        ]));
        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainXp, 2),
        ]));

        self::assertSame(4, $game->player(0)->xp(), 'rule 317.2.d : rien ne la retire');
    }

    /**
     * **194.1.c — le point monte sur le siège NOMMÉ, et lui seul.**
     *
     * ```
     * 194.1.c. [Players can gain points via] Spells, Triggered Abilities and Activated Abilities
     *          that instruct them to gain one or more points.
     * ```
     *
     * Le régime de `gain_xp` mot pour mot : un effet qui nomme un joueur et **aucun objet**, donc
     * rien à désigner (355.8). Ce que le compilateur a vérifié en amont est que le nœud dit bien
     * « le contrôleur » (`RiftboundEffectCompiler` `#qui-gagne-le-point`).
     */
    public function test_gain_point_raises_the_named_seat_and_leaves_the_other_at_zero(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 1, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainPoint, 1),
        ]));

        self::assertSame(1, $game->player(1)->points(), 'rule 194.1.c');
        self::assertSame(0, $game->player(0)->points(), 'l’autre siège n’a rien gagné');
    }

    /**
     * **194.2 — un point qui atteint le Victory Score ne finit RIEN, et le Cleanup suivant si.**
     *
     * ```
     * 194.2. A player wins the game if, IN A CLEANUP, they have points greater than or equal to
     *        the Victory Score and more points than any other player.
     * ```
     *
     * C’est le point qu’une tranche de handler doit prouver plutôt que promettre : la 194.1.c
     * **ajoute** un point, elle ne constate aucune victoire. Rien de neuf n’a été écrit pour ça —
     * `checkVictoryCondition()` (474) reste le seul juge et n’est appelé que par le Cleanup —, et ce
     * test existe pour qu’un handler ajouté demain ne se mette pas à finir la partie lui-même.
     */
    public function test_gaining_the_victory_score_wins_only_at_the_next_cleanup(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainPoint, 8),
        ]));

        self::assertSame(8, $game->player(0)->points(), 'le point est acquis');
        self::assertNull($game->winnerIndex(), 'rule 194.2 : aucune victoire hors d’un Cleanup');
        self::assertFalse($game->isGameOver(), 'la partie continue');

        $game->checkVictoryCondition();

        self::assertSame(0, $game->winnerIndex(), 'rule 474 : constatée au Cleanup');
    }

    /**
     * **425.1.a.2 — révéler ne DÉPLACE rien, et crie UNE fois pour les N cartes.**
     *
     * ```
     * 425.1.a.2. Cards remain in the zone they are being Revealed from.
     * 425.1.b.   Unless otherwise described, Revealed cards do nothing else beyond become
     *            temporarily known information to all players.
     * ```
     *
     * Deux réponses dans un seul test parce que c'est un seul fait : la 425.1.b dit que rien ne se
     * passe, donc la seule chose à vérifier est **ce qui ne bouge pas** — et le cri, qui est tout ce
     * que le handler produit (`GameEvent::Reveal` `#une-fois-pour-n-cartes`).
     *
     * Les participants sont dans l'ordre du **REGARD** — le dessus d'abord —, la lecture que
     * `RiftboundPredictChoice::topOf()` a posée pour la 437.1.
     */
    public function test_reveal_moves_nothing_and_shouts_once_for_the_n_cards(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $before = $game->player(0)->mainDeck->cards();
        $top = array_reverse(array_slice($before, -2));

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Reveal, 2),
        ]));

        self::assertCount(5, $game->player(0)->mainDeck->cards(), 'rule 425.1.a.2 : rien ne quitte la zone');
        self::assertSame($before, $game->player(0)->mainDeck->cards(), 'rule 425.1.b : et rien ne bouge dedans');

        $events = $game->drainEvents();
        self::assertCount(1, $events, 'rule 425.3 : UNE action, donc UN événement');
        self::assertSame(GameEvent::Reveal, $events[0]->event);
        self::assertSame(0, $events[0]->seatIndex);
        self::assertNull($events[0]->sourceInstanceId, 'un deck n’est pas un Game Object');
        self::assertSame(
            array_map(static fn ($card): string => $card->instanceId, $top),
            $events[0]->participantInstanceIds,
            'le dessus d’abord',
        );
    }

    /**
     * **Un deck VIDE ne crie pas** — un événement sans participant affirmerait qu'une révélation a
     * eu lieu là où rien n'a été présenté (425.1, « *presenting a card* »).
     */
    public function test_reveal_on_an_empty_deck_shouts_nothing(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Reveal, 2),
        ]));

        self::assertSame([], $game->drainEvents(), 'rien à présenter, rien à crier');
    }

    /**
     * <a id="recycler-le-reste"></a>
     * **417 / 425.4.a — « *Then recycle the rest* » : ce qui reste des N regardées part au FOND.**
     *
     * Deux branches, et ce qui les sépare est **une carte** : le pas porte N, et la seule chose qui
     * ait pu bouger entre le regard et ce rang est celle qu'on a prise (⚖️ n°3 de la task-99 — rien
     * n'est stocké, le compte se déduit).
     */
    public function test_recycling_the_rest_sends_every_looked_card_to_the_bottom(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 7);

        $before = $game->player(0)->mainDeck->cards();
        $looked = array_slice($before, -3);
        $bottom = $before[0];

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Recycle, 3),
        ]));

        $after = $game->player(0)->mainDeck->cards();
        self::assertCount(7, $after, 'rule 417.1 : rien ne quitte le deck');
        self::assertSame(
            $bottom->instanceId,
            $after[3]->instanceId,
            'les trois recyclées sont SOUS ce qui était au fond',
        );

        // 417.5 — « *in a random order* » : ce qui est tenu est l'ENSEMBLE, jamais l'ordre. Un test
        // qui figerait l'ordre affirmerait le contraire de la règle.
        $recycled = array_map(static fn ($card): string => $card->instanceId, array_slice($after, 0, 3));
        sort($recycled);
        $expected = array_map(static fn ($card): string => $card->instanceId, $looked);
        sort($expected);

        self::assertSame($expected, $recycled, 'ce sont bien les trois cartes regardées');
    }

    /**
     * **La carte PRISE ne se recycle pas**, et c'est le seul endroit où le compte le dit : `$chosen`
     * est ce que la réponse a posé au rang du recyclage (355.15), donc « le reste » vaut `N - 1`.
     */
    public function test_the_card_that_was_taken_is_not_among_the_rest(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $deck = $game->player(0)->mainDeck->cards();
        $taken = $deck[count($deck) - 1];
        $game->player(0)->mainDeck->remove($taken->instanceId);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Recycle, 3),
        ]), [0 => $taken->instanceId]);

        $after = $game->player(0)->mainDeck->cards();
        self::assertCount(4, $after);

        // DEUX cartes ont été recyclées, pas trois : la troisième a été prise. Ce qui le dit est
        // que le fond du deck porte deux cartes et non trois, et que celles d'avant ont remonté.
        $recycled = array_map(static fn ($card): string => $card->instanceId, array_slice($after, 0, 2));
        sort($recycled);

        self::assertSame([$deck[2]->instanceId, $deck[3]->instanceId], $recycled);
        self::assertSame($deck[0]->instanceId, $after[2]->instanceId, 'le fond d’avant a remonté de deux');
    }

    /**
     * <a id="une-main-revelee"></a>
     * **425.3.a — la MAIN d'un joueur désigné se présente en entier, et rien n'en bouge** (task-99).
     *
     * ```
     * 425.3.a. … When instructed to reveal their hand, that player reveals the cards currently in
     *          their hand.
     * ```
     *
     * Deux choses que ce test tient, et qui font toute la différence avec le Reveal voisin :
     *
     * - le siège dont la main est présentée est celui qui **accomplit** l'action (412.1), résolu
     *   depuis `actorStep` — pas le contrôleur de la résolution ;
     * - le pas ne porte **aucun nombre** : c'est ce qui le distingue de « *Reveal 2 cards from the
     *   top* » ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#deux-formes-un-nombre`).
     */
    public function test_a_designated_seats_whole_hand_is_revealed_and_nothing_moves(): void
    {
        $game = $this->board();
        $this->stock($game, 1, ZoneId::Hand, 3);

        $before = $game->player(1)->hand->cards();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(new DesignationInstruction(), requirement: new TargetRequirement(
                [],
                playerRole: TargetPlayerRole::Opponent,
            )),
            new EffectStep(ExecutableEffect::Reveal, actorStep: 0),
        ]), [0 => PlayerTarget::of(1)]);

        self::assertSame($before, $game->player(1)->hand->cards(), 'rule 425.1.a.2 : rien ne bouge');

        $events = $game->drainEvents();
        self::assertCount(1, $events, 'rule 425.3 : UNE action, donc UN événement');
        self::assertSame(GameEvent::Reveal, $events[0]->event);
        self::assertSame(1, $events[0]->seatIndex, 'rule 412.1 : le joueur DÉSIGNÉ révèle');
        self::assertSame(
            array_map(static fn ($card): string => $card->instanceId, $before),
            $events[0]->participantInstanceIds,
            'la main entière',
        );
    }

    /**
     * **Une main VIDE ne crie pas**, la stance du deck vide : rien n'a été présenté.
     */
    public function test_revealing_an_empty_hand_shouts_nothing(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(new DesignationInstruction(), requirement: new TargetRequirement(
                [],
                playerRole: TargetPlayerRole::Opponent,
            )),
            new EffectStep(ExecutableEffect::Reveal, actorStep: 0),
        ]), [0 => PlayerTarget::of(1)]);

        self::assertSame([], $game->drainEvents(), 'rien à présenter, rien à crier');
    }

    /**
     * **425.3.a — « *and they discard that card* » : la carte DÉSIGNÉE part, et c'est SON
     * propriétaire qui la défausse** (412.1).
     *
     * La seule forme de `discard` que la boucle exécute : l'autre s'arrête et se répond une carte à
     * la fois ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#designee-ou-choisie`).
     * Ce que le test regarde est **quelle** carte part — celle du rang lié, jamais la première de
     * la main.
     */
    public function test_a_card_designated_in_a_revealed_hand_is_discarded_by_its_owner(): void
    {
        $game = $this->board();
        $this->stock($game, 1, ZoneId::Hand, 3);

        $hand = $game->player(1)->hand->cards();
        $chosen = $hand[1];

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(new DesignationInstruction(), requirement: new TargetRequirement(
                [],
                playerRole: TargetPlayerRole::Opponent,
            )),
            new EffectStep(new DesignationInstruction(), requirement: new TargetRequirement(
                [],
                zone: TargetZone::Hand,
                zoneOwner: TargetController::Enemy,
            )),
            new EffectStep(ExecutableEffect::Discard, boundToStep: 1, actorStep: 0),
        ]), [0 => PlayerTarget::of(1), 1 => $chosen->instanceId]);

        self::assertCount(2, $game->player(1)->hand->cards(), 'une carte est partie');
        self::assertNull($game->player(1)->hand->find($chosen->instanceId), 'celle qui a été désignée');
        self::assertNotNull(
            $game->player($chosen->ownerIndex())->trash->find($chosen->instanceId),
            'rule 127.1 : au Trash de son propriétaire',
        );
    }

    /**
     * **441.1.a — le Burn crie UNE fois, APRÈS que les N cartes ont bougé** (task-79, tranche 2).
     *
     * ```
     * 441.1.a. "When you burn" abilities or other Triggered Abilities that trigger on burning are
     *          executed after burning has occurred.
     * ```
     *
     * La forme est celle du Reveal — un cri par **acte**, source `null`, cartes en participants
     * (`GameEvent::Burn` `#un-cri-par-acte`) — et le test regarde la zone au moment où l'événement
     * est lu : les cartes sont déjà au Trash, ce qui est exactement ce que la règle décrit.
     */
    public function test_burn_shouts_once_for_the_n_cards_after_they_have_moved(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $top = array_reverse(array_slice($game->player(0)->mainDeck->cards(), -2));

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Burn, 2),
        ]));

        self::assertCount(3, $game->player(0)->mainDeck->cards(), 'rule 441.1 : deux cartes ont quitté le deck');
        self::assertCount(2, $game->player(0)->trash->cards(), 'rule 441.1 : elles sont au Trash');

        $events = $game->drainEvents();
        self::assertCount(1, $events, 'rule 441.2 : UNE action, donc UN événement');
        self::assertSame(GameEvent::Burn, $events[0]->event);
        self::assertSame(0, $events[0]->seatIndex, 'le siège qui a brûlé');
        self::assertNull($events[0]->sourceInstanceId, 'un deck n’est pas un Game Object');
        self::assertSame(
            array_map(static fn ($card): string => $card->instanceId, $top),
            $events[0]->participantInstanceIds,
            'les cartes de CET acte, le dessus d’abord',
        );
        self::assertSame(ZoneId::Trash, $top[0]->zone(), 'rule 441.1.a : elles ont déjà bougé');
    }

    /**
     * **Un deck ET un trash vides ne crient rien**, la stance du Reveal sur un deck vide : un
     * événement sans participant affirmerait qu'un Burn a eu lieu là où rien n'a bougé.
     *
     * Ce que la 432.3 produit à la place est un Burn Out par carte manquante, dont le point est le
     * seul effet observable — et `burn_out` n'est l'événement de personne
     * (`GameEvent::Burn` `#burn-releve`).
     */
    public function test_burn_with_nothing_left_shouts_nothing_and_burns_out_instead(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Burn, 2),
        ]));

        self::assertSame([], $game->drainEvents(), 'rien n’a brûlé, donc rien n’est crié');
        self::assertSame(2, $game->player(1)->points(), 'rule 432.2.c : un point par Burn Out');
    }

    /** 414 / 414.4 — piocher est la Game Action, pas un pas de la Draw Phase. */
    public function test_draw_takes_cards_from_the_main_deck_of_the_named_seat(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);
        $this->stock($game, 1, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 1, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 3),
        ]));

        self::assertSame(0, $game->player(0)->hand->count(), 'l’autre siège n’a rien pioché');
        self::assertSame(3, $game->player(1)->hand->count(), 'rule 414.1');
        self::assertSame(2, $game->player(1)->mainDeck->count());
    }

    /**
     * **414.4 — un sort qui pioche plus que le deck ne porte déclenche un Burn Out.**
     *
     * C'est ce que `TurnDraw::forSeat()` a été généralisé pour faire : la 315.4.b n'était que le
     * cas de la Draw Phase. Sans ça, `Progress Day` (« Draw 4 ») piocherait deux cartes en fin de
     * partie et n'en dirait rien.
     */
    public function test_drawing_past_the_deck_burns_out_and_finishes_the_draw(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 2);
        $this->stock($game, 0, ZoneId::Trash, 6);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 4),
        ]));

        self::assertSame(4, $game->player(0)->hand->count(), 'rule 414.4.c : la pioche est finie');
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 432.2.a : le Trash a été recyclé');
        self::assertSame(1, $game->player(1)->points(), 'rule 432.2.c : le Burn Out donne un point à l’adversaire');
    }

    /** 431 / 431.4.b — « Players may also Channel runes when Game Effects direct them to do so ». */
    public function test_channel_moves_runes_from_the_rune_deck_to_the_base_readied(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 4);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Channel, 2),
        ]));

        self::assertSame(2, $game->player(0)->base->count());
        self::assertSame(2, $game->player(0)->runeDeck->count());

        foreach ($game->player(0)->base->cards() as $rune) {
            self::assertFalse($rune->isExhausted(), 'rule 431.2.a : channelées PRÊTES par défaut');
        }
    }

    /**
     * **431.2 — « *Channel 1 rune exhausted* » pose la rune ÉPUISÉE** (task-107).
     *
     * ```
     * 431.2. … may specify the conditions or circumstances under which those runes enter the board.
     *        Example: A spell reads "Channel 1 rune exhausted."
     * ```
     *
     * Le geste est le MÊME que celui de la tâche de tour (316.2) : une seule Game Action `Channel`,
     * dont l'état d'entrée est un paramètre — donc rien ne peut diverger entre les deux chemins.
     */
    public function test_channel_puts_the_runes_exhausted_when_the_card_stipulates_it(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 3);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Channel, 2, entersExhausted: true),
        ]));

        self::assertSame(2, $game->player(0)->base->count());

        foreach ($game->player(0)->base->cards() as $rune) {
            self::assertTrue($rune->isExhausted(), 'rule 431.2');
        }
    }

    /** 431.3 — « *If there aren't sufficient runes … channel as many as possible* », jamais une erreur. */
    public function test_channel_takes_as_many_runes_as_the_deck_holds(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Channel, 2, entersExhausted: true),
        ]));

        self::assertSame(1, $game->player(0)->base->count(), 'rule 431.3');
        self::assertSame(0, $game->player(0)->runeDeck->count());
    }

    /**
     * **412.1 / 127.1 — « *Its owner* channels 1 rune exhausted » : le PROPRIÉTAIRE channelle**
     * (task-107, `Retreat`).
     *
     * L'unité est contrôlée par le siège 0 et **appartient** au siège 1 : c'est le seul plateau où
     * les deux réponses diffèrent, donc le seul qui prouve que le pas lit bien le propriétaire. La
     * 127.1 en fait une propriété stable, donc la relire après un changement de zone reste exact.
     */
    public function test_channel_is_performed_by_the_owner_of_the_bound_target(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 2);
        $this->stock($game, 1, ZoneId::RuneDeck, 2);

        $borrowed = new CardInstance('p0:borrowed:0', 'ogn-175-298', 1, 0, ZoneId::Base);
        $game->player(0)->base->add($borrowed);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 0),
            new EffectStep(ExecutableEffect::Channel, 1, entersExhausted: true, ownerOfStep: 0),
        ]), [0 => 'p0:borrowed:0']);

        self::assertSame(1, $game->player(1)->base->count(), 'rule 412.1 : le propriétaire a channelé');
        self::assertSame(1, $game->player(1)->runeDeck->count());
        self::assertTrue($game->player(1)->base->cards()[0]->isExhausted(), 'rule 431.2');
        self::assertSame(2, $game->player(0)->runeDeck->count(), 'le contrôleur n’a rien channelé');
    }

    /**
     * 412.1 — une liaison morte retombe sur le CONTRÔLEUR, jamais sur une exception : une cible
     * absente laisse l'instruction reprendre son cas ordinaire (359.3.e.6).
     */
    public function test_an_unknown_bound_target_leaves_the_controller_channeling(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 2);
        $this->stock($game, 1, ZoneId::RuneDeck, 2);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Channel, 1, entersExhausted: true, ownerOfStep: 4),
        ]));

        self::assertSame(1, $game->player(0)->base->count(), 'rule 412.1 : le contrôleur par défaut');
        self::assertSame(0, $game->player(1)->base->count());
    }

    /**
     * **412.1 / 303.2.a — « *each player* channels 1 rune exhausted »** (task-107, `The Papertree`).
     *
     * ```
     * 303.2.a. … Turn Order is referenced to organize the sequence of actions, starting with the
     *          current Turn Player.
     * ```
     *
     * Chacun channelle de SON Rune Deck : c'est un pas exécuté une fois par siège, pas un pas qui
     * déplacerait deux runes d'un même deck.
     */
    public function test_each_player_channels_from_their_own_rune_deck(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::RuneDeck, 2);
        $this->stock($game, 1, ZoneId::RuneDeck, 2);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Channel, 1, entersExhausted: true, byEachSeat: true),
        ]));

        foreach ([0, 1] as $seat) {
            self::assertSame(1, $game->player($seat)->base->count(), 'rule 412.1');
            self::assertSame(1, $game->player($seat)->runeDeck->count(), 'rule 431.1 : son PROPRE deck');
            self::assertTrue($game->player($seat)->base->cards()[0]->isExhausted(), 'rule 431.2');
        }
    }

    /** 412.1 — « *up to ONE player* » : deux façons de nommer le responsable ne disent pas laquelle gagne. */
    public function test_a_step_cannot_name_two_responsible_players(): void
    {
        $this->expectException(\LogicException::class);

        new EffectStep(ExecutableEffect::Channel, 1, actorStep: 0, byEachSeat: true);
    }

    /** 359.3.d — les instructions s'exécutent dans l'ordre du texte, de haut en bas. */
    public function test_steps_run_in_the_order_of_the_rules_text(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 1);
        $this->stock($game, 0, ZoneId::RuneDeck, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Channel, 1),
        ]));

        self::assertSame(1, $game->player(0)->hand->count());
        self::assertSame(1, $game->player(0)->base->count());
    }

    /** 415 / 416 — marquer un Game Object du plateau comme dépensé, ou disponible. */
    public function test_exhaust_and_ready_flip_the_status_of_a_targeted_card(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Exhaust, null, $card->instanceId),
        ]));
        self::assertTrue($card->isExhausted(), 'rule 415.1');

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Ready, null, $card->instanceId),
        ]));
        self::assertFalse($card->isExhausted(), 'rule 416');
    }

    /**
     * **359.3.e.6 — une instruction qu'on ne peut pas suivre est IGNORÉE.**
     *
     * La différence qui compte avec le chemin discrétionnaire : la 164.2 **refuse** au joueur
     * d'épuiser une rune déjà épuisée (`RefusalCode::CardAlreadyExhausted`), un effet ne refuse
     * rien. Confondre les deux ferait planter une résolution parfaitement légale.
     */
    public function test_an_instruction_that_cannot_be_followed_is_ignored_and_does_not_throw(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->setExhausted(true);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Exhaust, null, $card->instanceId),
            new EffectStep(ExecutableEffect::Heal, null, $card->instanceId),
            new EffectStep(ExecutableEffect::Exhaust, null, 'une-carte-qui-n-existe-pas'),
        ]));

        self::assertTrue($card->isExhausted());
        self::assertSame(0, $card->damage());
    }

    /**
     * **359.3.e.2 / 359.3.e.5 — une cible qui a quitté le plateau n'est pas affectée.**
     *
     * L'exemple du règlement est `Void Seeker` : l'adversaire déplace l'unité en réaction, elle ne
     * subit aucun dégât, et le contrôleur pioche quand même. C'est la seconde moitié que ce test
     * mesure — l'instruction suivante s'exécute.
     */
    public function test_a_target_that_left_the_board_is_unaffected_and_the_rest_still_runs(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 1);
        $card = $this->onBoard($game, 0);
        $card->moveTo(ZoneId::Hand);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::DealDamage, 4, $card->instanceId),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]));

        self::assertSame(0, $card->damage(), 'rule 359.3.e.5');
        self::assertSame(1, $game->player(0)->hand->count(), 'rule 359.3.e.5 : la suite s’exécute');
    }

    /** 418.1.b / 418.1.c — les dégâts se marquent et s'accumulent, unité par unité. */
    public function test_damage_is_marked_and_accumulates(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::DealDamage, 2, $card->instanceId),
            new EffectStep(ExecutableEffect::DealDamage, 3, $card->instanceId),
        ]));

        self::assertSame(5, $card->damage());
    }

    /** 418.1.e / 418.1.e.1 — seuls les **Valid Damage** sont infligés : `Deal 0` n'inflige rien. */
    public function test_zero_damage_is_not_dealt_at_all(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::DealDamage, 0, $card->instanceId),
        ]));

        self::assertSame(0, $card->damage());
    }

    /** 419.1 — sans quantité, tous les dégâts partent ; avec, seulement ce qu'elle dit. */
    public function test_heal_clears_all_damage_without_an_amount_and_part_of_it_with_one(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->markDamage(5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Heal, 2, $card->instanceId),
        ]));
        self::assertSame(3, $card->damage());

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Heal, null, $card->instanceId),
        ]));
        self::assertSame(0, $card->damage(), 'rule 419.1');
    }

    /**
     * **124.1 — franchir la frontière Board/Non-Board efface les dégâts.**
     *
     * « *A Game Object that changes zones to or from a Non-Board Zone becomes a NEW object* »
     * (124) : ce n'est pas un nettoyage de confort, c'est que ce n'est plus la même chose. Une
     * unité qui va au Trash et revient revient intacte.
     */
    public function test_leaving_the_board_clears_marked_damage(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->markDamage(3);

        $card->moveTo(ZoneId::Trash);

        self::assertSame(0, $card->damage(), 'rule 124.1');
    }

    /** Board vers Board, en revanche, garde tout : une unité qui change de Location est la même. */
    public function test_moving_between_board_zones_keeps_the_damage(): void
    {
        $game = $this->board();
        $card = $this->onBoard($game, 0);
        $card->markDamage(3);

        $card->moveTo(ZoneId::Battlefield);

        self::assertSame(3, $card->damage());
    }

    /**
     * Un pas incohérent est du **code moteur** qui s'est trompé, pas un joueur qui a mal cliqué —
     * d'où une `LogicException` et non un refus de règle (`EffectStep` `#coherence`).
     */
    public function test_an_incoherent_step_is_a_programming_error(): void
    {
        $this->expectException(\LogicException::class);

        new EffectStep(ExecutableEffect::DealDamage, 2);
    }

    /**
     * <a id="la-borne-est-relue"></a>
     * **758.1 (task-101) — une cible qui sort de sa borne de Might entre le CHOIX et la RÉSOLUTION
     * fait « *mistarget* ».**
     *
     * ```
     * 758.1.     If a Game Object … otherwise becomes an illegal target for a spell or ability,
     *            after becoming its target and before it resolves, the spell or ability will
     *            mistarget on resolution.
     * 359.3.e.6. … the instruction is ignored.
     * ```
     *
     * **C'est le PREMIER occupant de la 758.1 de ce moteur** : les deux sources d'Untargetability
     * du corpus sont des passives que rien ne fait bouger entre les deux instants, une Might non.
     * Le test tient les deux sens sur le même plateau — la même unité, la même clause, un `+2 [M]`
     * de différence.
     */
    public function test_a_target_that_leaves_its_might_bound_is_mistargeted_on_resolution(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 2]);
        $game = $this->board();
        $victim = $this->onBoard($game, 1);

        $step = new EffectStep(
            ExecutableEffect::Kill,
            requirement: new TargetRequirement(
                ['unit'],
                mightBound: new MightBound(MightComparison::AtMost, constant: 3),
            ),
        );

        // 710 — renforcée à 4 après le choix (355.15), elle ne tient plus sous « 3 [M] or less ».
        $game->addActiveEffect(new ActiveEffect(
            null,
            $victim->instanceId,
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            2,
            EffectDuration::ThisTurn,
        ));

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([$step]),
            [0 => $victim->instanceId],
        );

        self::assertTrue($game->player(1)->base->contains($victim->instanceId), 'rule 758.1 / 359.3.e.6');
    }

    /** L'autre moitié : sans le renfort, la même clause tue (`#la-borne-est-relue`). */
    public function test_the_same_target_within_its_bound_is_still_killed(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 2]);
        $game = $this->board();
        $victim = $this->onBoard($game, 1);

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::Kill,
                requirement: new TargetRequirement(
                    ['unit'],
                    mightBound: new MightBound(MightComparison::AtMost, constant: 3),
                ),
            )]),
            [0 => $victim->instanceId],
        );

        self::assertTrue($game->player(1)->trash->contains($victim->instanceId), 'rule 429.2');
    }

    /**
     * **429.1.a.1 / 429.2 — l'Active Kill emmène la cible au Trash de son PROPRIÉTAIRE.**
     *
     * « *placed directly in the trash from its place of origin* » : pas un Move (429.2.b), donc la
     * carte quitte la Base sans passer par une zone intermédiaire. Le propriétaire et non le
     * contrôleur (127.1), distinction vide tant que rien ne change de contrôleur (189) et écrite
     * juste quand même.
     */
    public function test_an_active_kill_puts_the_target_in_its_owners_trash(): void
    {
        $game = $this->board();
        $victim = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, targetInstanceId: $victim->instanceId),
        ]));

        self::assertFalse($game->player(1)->base->contains($victim->instanceId), 'rule 429.1');
        self::assertTrue($game->player(1)->trash->contains($victim->instanceId), 'rule 429.2 / 127.1');
        self::assertSame(ZoneId::Trash, $victim->zone());
    }

    /**
     * **429.1.a.1.b / 808.1.d.2 — la mort est ANNONCÉE, et avant que la carte ne bouge.**
     *
     * « *it first has any such ability added to the chain as a Pending Item […] before completing
     * this Kill Instruction* ». Ce moteur émet un événement plutôt que de poser l'item — *quelle*
     * carte porte un Deathknell est une donnée du corpus, que `Game/` ne lit jamais (`Kill`
     * `#par-evenement`) — et l'événement porte la carte morte, ce que la 808.1.d.3 appelle prendre
     * note avant de la déplacer.
     *
     * **Sans cette annonce, un Deathknell tué par un sort ne partirait jamais**, en silence : la
     * carte serait au Trash, la capacité n'aurait pas d'événement à entendre, et rien ne planterait.
     */
    public function test_an_active_kill_announces_the_death_before_moving_the_card(): void
    {
        $game = $this->board();
        $victim = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, targetInstanceId: $victim->instanceId),
        ]));

        $events = $game->drainEvents();

        // 319.6 — puis la sortie du Board, APRÈS le déplacement (task-155).
        self::assertCount(2, $events);
        self::assertSame(GameEvent::PermanentKilled, $events[0]->event);
        self::assertSame(GameEvent::LeftBoard, $events[1]->event);
        self::assertSame($victim->instanceId, $events[0]->sourceInstanceId, 'rule 808.1.d.3');
        self::assertSame(1, $events[0]->seatIndex, 'le contrôleur de l’unité morte');
    }

    /**
     * **359.3.e.2 / 359.3.e.6** — une cible qui a quitté le plateau est **ignorée**, jamais une
     * erreur.
     *
     * Le cas est réel depuis que la 355.8 a un producteur : une Reaction jouée dans la fenêtre peut
     * emmener la cible ailleurs entre le choix (355.5) et la résolution. 429.2.a le dit de son
     * côté — ce n'est un Kill que si l'origine était une zone du Board.
     */
    public function test_an_active_kill_on_a_target_that_left_the_board_is_ignored(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, targetInstanceId: 'p1:gone:0'),
        ]));

        self::assertSame(0, $game->player(1)->trash->count());
        self::assertSame([], $game->drainEvents(), 'rien n’est mort, donc rien n’est annoncé');
    }

    /**
     * **428.1 / 428.2 — le Banish emmène la carte au Bannissement de son PROPRIÉTAIRE**, et ce
     * n'est ni un Kill ni une défausse.
     *
     * ```
     * 428.2.a. Banish is not a subset of Kill.
     * 428.2.b. Banish is not a subset of Discard.
     * ```
     *
     * Les deux assertions négatives sont le **cœur** du test et non de la prudence : la carte ne
     * passe pas par le Trash, donc un « *when a card arrives in your trash* » (`Endless Riches`)
     * ne voit rien, et aucun `permanent_killed` n'est crié, donc **aucun Deathknell ne part**. Un
     * `Kill` détourné vers `ZoneId::Banishment` aurait fait les deux fautes sans qu'un seul
     * assert positif ne bouge.
     */
    public function test_a_banish_instruction_puts_the_card_in_its_owners_banishment(): void
    {
        $game = $this->board();
        $victim = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Banish, targetInstanceId: $victim->instanceId),
        ]));

        self::assertFalse($game->player(1)->base->contains($victim->instanceId), 'rule 428.2');
        self::assertTrue($game->player(1)->banishment->contains($victim->instanceId), 'rule 428.1 / 108.6');
        self::assertFalse($game->player(1)->trash->contains($victim->instanceId), 'rule 428.2.a/b');
        self::assertSame(ZoneId::Banishment, $victim->zone());

        $events = $game->drainEvents();

        // 319.6 — puis la sortie du Board, APRÈS le déplacement (task-155).
        self::assertCount(2, $events);
        self::assertSame(GameEvent::Banish, $events[0]->event, 'rule 428 — et surtout PAS permanent_killed');
        self::assertSame(GameEvent::LeftBoard, $events[1]->event);
        self::assertSame($victim->instanceId, $events[0]->sourceInstanceId);
        self::assertSame(1, $events[0]->seatIndex, 'le contrôleur de la carte bannie');
    }

    /**
     * **428.1 — « *from ANY other zone* »** : ce que le Kill borne au Board, le Banish ne borne pas.
     *
     * L'unique écart de forme entre les deux Game Actions, et il a un occupant : « *Banish this* »
     * (`Arcane Shift`, sfd-200-221) vise une carte qui est sur la **Chain** au moment du pas. Le
     * test la met dans une zone hors Board — la main — parce que c'est la même question et qu'elle
     * s'écrit sans monter d'item.
     */
    public function test_a_banish_reaches_a_card_that_is_not_on_the_board(): void
    {
        $game = $this->board();
        $card = new CardInstance('p1:hidden:0', 'card-x', 1, 1, ZoneId::Hand);
        $game->player(1)->hand->add($card);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Banish, targetInstanceId: $card->instanceId),
        ]));

        self::assertFalse($game->player(1)->hand->contains($card->instanceId), 'rule 428.1');
        self::assertTrue($game->player(1)->banishment->contains($card->instanceId), 'rule 428.2');
    }

    /**
     * **359.3.e.6 — une carte introuvable est ignorée**, le jumeau exact du Kill sur une cible
     * partie.
     */
    public function test_a_banish_on_a_card_that_left_the_game_is_ignored(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Banish, targetInstanceId: 'p1:gone:0'),
        ]));

        self::assertSame(0, $game->player(1)->banishment->count());
        self::assertSame([], $game->drainEvents(), 'rien n\'est parti, donc rien n\'est annoncé');
    }

    /**
     * **427 — l'instruction pose un compteur sur sa cible, et le fait est crié.**
     *
     * Le handler de la tranche 3 de la task-23. Rien de plus n'est vérifié ici — la 427.1.c et
     * l'absence de cri sur une unité déjà buffée sont tenues par `BuffTest`, là où la Game Action
     * vit ; ce qui est éprouvé ici est le **branchement** : un `EffectStep` porte l'instruction et
     * l'exécuteur appelle le bon geste avec le bon siège.
     */
    public function test_a_buff_instruction_places_the_counter_and_announces_it(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Buff, targetInstanceId: $unit->instanceId),
        ]));

        self::assertTrue($unit->isBuffed(), 'rule 427.1.b');
        $events = $game->drainEvents();
        self::assertCount(1, $events);
        self::assertSame(GameEvent::UnitBuffed, $events[0]->event);
        // 427.2.a — le siège qui EXÉCUTE, et non le contrôleur de l'unité (qui est le 1 ici).
        self::assertSame(0, $events[0]->seatIndex);
    }

    /**
     * **424.1 — l'instruction rend Stunned l'unité DÉSIGNÉE**, et le cri porte le siège qui exécute.
     *
     * C'est le pendant exact du Buff ci-dessus, et c'est voulu : `stun` ne lit **jamais**
     * `$sourceInstanceId` — aucun nœud du corpus n'écrit `determiner: self` sous `role: self`
     * (mesuré : 0 sur 28, `ExecutableEffect` `#stun-ne-nomme-pas-sa-source`), donc le handler ne
     * reçoit même pas le paramètre (`EffectExecutor` `#stun-ne-lit-pas-la-source`). Ce qui est
     * éprouvé ici est le branchement — la 424.1.a.1 et l'absence de cri sur une unité déjà Stunned
     * sont tenues par `StunTest`.
     */
    public function test_a_stun_instruction_renders_the_designated_unit_stunned(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Stun, targetInstanceId: $unit->instanceId),
        ]));

        self::assertTrue($unit->isStunned(), 'rule 424.1');
        $events = $game->drainEvents();
        self::assertCount(1, $events);
        self::assertSame(GameEvent::UnitStunned, $events[0]->event);
        // 424.2.a — le siège qui EXÉCUTE, et non le contrôleur de l'unité (qui est le 1 ici).
        self::assertSame(0, $events[0]->seatIndex);
    }

    /**
     * **424.1.a.1 — l'événement suit la TRANSITION et pas l'instruction**, lu depuis l'exécuteur.
     *
     * `StunTest` le tient sur le geste ; ce test le tient sur le **chemin complet**, parce que c'est
     * là que le défaut se produirait : le booléen de `Stun::perform()` est ignoré par le handler
     * (une instruction qui ne change rien n'est pas un échec, 424.1.a.1 rendant la désignation
     * légale), donc rien d'autre que l'absence de cri ne distingue les deux résolutions. Un
     * émetteur inconditionnel readierait `Eclipse Herald` sur un Stun qui n'a rien fait — la règle
     * nomme elle-même la carte.
     */
    public function test_a_second_stun_on_the_same_unit_changes_nothing_and_announces_nothing(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 1);
        $step = new CompiledEffect([
            new EffectStep(ExecutableEffect::Stun, targetInstanceId: $unit->instanceId),
        ]);

        $this->executor()->execute($game, 0, $step);
        $game->drainEvents();

        $this->executor()->execute($game, 0, $step);

        self::assertTrue($unit->isStunned(), 'le statut est toujours là');
        self::assertSame([], $game->drainEvents(), 'rule 424.1.a.1 : « *will not trigger* »');
    }

    /**
     * **359.3.e.2 / 359.3.e.6** — une cible qui a quitté le plateau est ignorée, Stun compris.
     *
     * Deux règles disent la même chose ici : la 359.3.e.2 ignore ce qui n'est plus là, et la 424.1
     * borne le geste aux Units « *on the Board* » — donc poser le statut hors du Board serait poser
     * ce que `moveTo()` vient de retirer (124.1).
     */
    public function test_a_stun_on_a_target_that_left_the_board_is_ignored(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 1);
        $unit->moveTo(ZoneId::Trash);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Stun, targetInstanceId: $unit->instanceId),
        ]));

        self::assertFalse($unit->isStunned());
        self::assertSame([], $game->drainEvents(), 'rien n’a été stunné, donc rien n’est annoncé');
    }

    /**
     * **442 / 827.1.b.1 — l'instruction Empowere sa propre SOURCE**, celle qu'`execute()` porte.
     *
     * C'est le second handler à lire `$sourceInstanceId` après `attach()`, et le premier à le lire
     * **au lieu** d'une cible : le pas ne porte aucune `requirement` et `$chosen` y vaut `null`
     * (`EffectStep` `#la-quatrieme`). Ce qui est éprouvé ici est le branchement — la 442.1.c et
     * l'absence de cri sur un objet déjà Empowered sont tenues par `EmpowerTest`.
     */
    public function test_an_empower_instruction_renders_its_own_source_empowered(): void
    {
        $game = $this->board();
        $source = $this->onBoard($game, 1);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(ExecutableEffect::Empower, onSource: true)]),
            sourceInstanceId: $source->instanceId,
        );

        self::assertTrue($source->isEmpowered(), 'rule 442.1');
        $events = $game->drainEvents();
        self::assertCount(1, $events);
        self::assertSame(GameEvent::BecameEmpowered, $events[0]->event);
        // 442.3.a — le siège qui EXÉCUTE, et non le contrôleur de l'objet (qui est le 1 ici).
        self::assertSame(0, $events[0]->seatIndex);
    }

    /**
     * **442.2 / 359.3.e.2** — une source qui a quitté le plateau est ignorée.
     *
     * Deux règles disent la même chose ici et il vaut mieux les avoir lues toutes les deux : la
     * 359.3.e.2 ignore ce qui n'est plus là, et la 442.2 borne l'état aux objets « *on the board* »
     * — donc poser le statut hors du Board serait poser ce que `moveTo()` vient de retirer.
     *
     * Le cas n'est pas théorique : une capacité activée résout sur la Chain (376), donc son coût
     * est payé avant que sa source ne soit hors d'atteinte d'un sort adverse (`attach()`
     * `#deux-absences`).
     */
    public function test_an_empower_whose_source_left_the_board_is_ignored(): void
    {
        $game = $this->board();
        $source = $this->onBoard($game, 1);
        $source->moveTo(ZoneId::Trash);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(ExecutableEffect::Empower, onSource: true)]),
            sourceInstanceId: $source->instanceId,
        );

        self::assertFalse($source->isEmpowered());
        self::assertSame([], $game->drainEvents(), 'rien n’est devenu Empowered, donc rien n’est annoncé');
    }

    /**
     * **359.3.e.2 / 359.3.e.6** — une cible qui a quitté le plateau est ignorée, Buff compris.
     *
     * Le pendant exact du Kill ci-dessus, et pour la même raison : un compteur posé sur une carte
     * qui n'est plus là serait un compteur que la 705 vient d'emporter.
     */
    public function test_a_buff_on_a_target_that_left_the_board_is_ignored(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Buff, targetInstanceId: 'p1:gone:0'),
        ]));

        self::assertSame([], $game->drainEvents(), 'rien n’a été buffé, donc rien n’est annoncé');
    }

    /**
     * **423.1.a / 420.3 — une instruction qui fait choisir ARRÊTE la résolution**, et rend son rang.
     *
     * C'est la brique de la 420.3 que la tranche 7b pose, et le contrat tient en deux moitiés : ce
     * qui précède est **exécuté**, ce qui suit ne l'est pas encore. Sans la seconde, une défausse
     * suivie d'une pioche piocherait avant que le joueur ait choisi — l'ordre du texte (359.3.d)
     * serait perdu sans qu'une ligne ne plante.
     */
    public function test_a_hand_choice_stops_the_resolution_and_names_its_rank(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Discard, 1),
            new EffectStep(ExecutableEffect::Draw, 2),
        ]));

        self::assertSame(1, $suspendedAt, 'rule 423.1.a : le rang de l’instruction qui demande');
        self::assertSame(1, $game->player(0)->hand->count(), 'rule 359.3.d : le pas d’avant a eu lieu');
    }

    /**
     * **La reprise repart au rang SUIVANT**, et ne rejoue rien de ce qui précède.
     *
     * `$fromStep` est le seul argument que la suspension ajoute, et c'est celui sans lequel une
     * partie reprise depuis un snapshot doublerait tous les pas antérieurs à la question.
     */
    public function test_resuming_runs_only_what_follows_the_answered_rank(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Discard, 1),
            new EffectStep(ExecutableEffect::Draw, 2),
        ]));

        $again = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Discard, 1),
            new EffectStep(ExecutableEffect::Draw, 2),
        ]), fromStep: (int) $suspendedAt + 1);

        self::assertNull($again, 'plus rien ne demande : la résolution est allée au bout');
        self::assertSame(3, $game->player(0)->hand->count(), '1 + 2, et pas 1 + 1 + 2');
    }

    /**
     * **423.1 / 412.1 — « *Each player discards their hand* » : les DEUX mains partent, et aucune
     * question n'est posée** (task-127).
     *
     * ```
     * 423.1.   Discarding is the act of a player sending one or more cards from their hand to
     *          their Trash.
     * 423.1.a. The player who is performing the discard chooses which card(s) … to discard.
     * 303.2.a. … Turn Order is referenced to organize the sequence of actions.
     * ```
     *
     * C'est la TROISIÈME forme du `discard`, et la seconde que la boucle exécute : la 423.1.a donne
     * le choix *desquelles*, or « toutes » n'en laisse aucun — donc le pas ne suspend pas
     * ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep} `#la-main-entiere`).
     *
     * **Le siège n'est PAS le contrôleur**, et c'est ce que `byEachSeat` ajoute : la main du siège 1
     * part alors que la résolution appartient au siège 0.
     */
    public function test_each_player_discards_their_whole_hand_without_a_question(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::Hand, 2);
        $this->stock($game, 1, ZoneId::Hand, 3);

        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Discard, byEachSeat: true, discardsWholeHand: true),
        ]));

        self::assertNull($suspendedAt, '423.1.a : rien à choisir, donc rien à demander');
        self::assertSame(0, $game->player(0)->hand->count(), 'la main du contrôleur est vide');
        self::assertSame(0, $game->player(1)->hand->count(), '412.1 : celle de l’autre siège aussi');
        self::assertSame(2, $game->player(0)->trash->count());
        self::assertSame(3, $game->player(1)->trash->count(), '127.1 : au Trash de son propriétaire');
    }

    /**
     * **423.5 — « *Discard 2* » SUSPEND**, et la main entière ne change rien à ça.
     *
     * Le contre-exemple qui fixe le discriminant : le même effet, le même siège, **sans** le
     * drapeau — la boucle s'arrête au rang 0 et rien ne part, parce que la 423.1.a fait choisir.
     */
    public function test_a_counted_discard_still_suspends_even_by_each_seat(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::Hand, 2);

        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Discard, 2),
        ]));

        self::assertSame(0, $suspendedAt);
        self::assertSame(2, $game->player(0)->hand->count(), '423.1.a : personne n’a encore choisi');
    }

    /**
     * **425.1.a.2 — « *If it's a gear* » lit le DESSUS du Main Deck**, relu à cet instant
     * (task-127).
     *
     * ```
     * 425.1.a.2. [Revealing] does not cause the card to leave the zone it is in.
     * ```
     *
     * Un `reveal` n'inscrit rien dans la table de la 355.15 : ce que « elle » désigne est donc le
     * dessus du deck, et le conditionnel le **relit** ({@see \App\Plugin\Riftbound\Game\Effect\ConditionalInstruction}
     * `#le-sujet-est-le-dessus-du-deck`). Les deux branches sont éprouvées sur le même effet, seule
     * la carte du dessus changeant.
     */
    public function test_the_revealed_card_is_read_from_the_top_of_the_main_deck(): void
    {
        foreach ([['gear', 1, 0], ['unit', 0, 1]] as [$type, $drawn, $recycled]) {
            $game = $this->board();
            $top = new CardInstance('p0:top', 'declared:' . $type, 0, 0, ZoneId::MainDeck);
            $game->player(0)->mainDeck->add($top);

            $this->executor()->execute($game, 0, new CompiledEffect([
                    new EffectStep(new ConditionalInstruction(
                        new BoundObjectMatches(
                            new TargetRequirement(['gear']),
                            new BoardPopulation(new DeclaredCharacteristics(
                                typesByCardId: [$top->cardId => [$type]],
                            )),
                        ),
                        [new EffectStep(ExecutableEffect::Draw, 1)],
                        [new EffectStep(ExecutableEffect::Recycle, 1)],
                        subjectStep: 0,
                        subjectIsTopOfMainDeck: true,
                    )),
                ]));

            self::assertSame($drawn, $game->player(0)->hand->count(), sprintf('un %s', $type));
            self::assertSame($recycled, $game->player(0)->mainDeck->count(), '417 : recyclée au fond');
        }
    }

    /**
     * **La défausse elle-même n'est JAMAIS exécutée ici**, et le garde est bruyant.
     *
     * 423.1.a fait choisir au joueur ; un `perform()` atteint sur un pas de défausse choisirait à
     * sa place. Le cas n'est atteignable qu'en contournant `execute()`, donc c'est du code moteur
     * qui a perdu le fil — une `LogicException` et non un refus de règle.
     */
    public function test_the_discard_handler_is_never_performed_by_the_executor(): void
    {
        $game = $this->board();
        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Discard, 1),
        ]));

        self::assertSame(0, $suspendedAt);
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 423.1.a : personne n’a encore choisi');
    }

    /** Un effet compilé sans instruction n'est pas un effet — le compilateur rend `null`. */
    /**
     * **479.4 / 482.1** — exécuter un `modifier` n'écrit aucun nombre sur l'instance : il POSE un
     * effet actif sur le plateau, que le résolveur relira.
     *
     * C'est ce qui distingue cette instruction des sept autres (`EffectExecutor` `#modifier`) : un
     * `deal_damage` a fini son travail quand il rend la main, un `+2 [M] this turn` commence le
     * sien. La source est celle que l'appelant nomme — la carte du Chain Item —, et rien d'autre
     * dans cette classe ne la regarde.
     */
    public function test_a_modifier_puts_an_active_effect_on_the_board(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->increase(), 2, $unit->instanceId)]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertCount(1, $game->activeEffects());
        self::assertSame('p0:spell:0', $game->activeEffects()[0]->sourceInstanceId);
        self::assertSame($unit->instanceId, $game->activeEffects()[0]->targetInstanceId);
        self::assertSame(2, $game->activeEffects()[0]->amount);
        self::assertSame(0, $unit->damage(), 'rien n’a été écrit sur l’instance');
    }

    /**
     * **482.1.a / 482.3** — deux effets s'ajoutent dans l'ordre où ils ont commencé à s'appliquer,
     * et cet ordre EST le timestamp.
     *
     * Il ne trie rien tant qu'aucun effet ne lit la valeur qu'il modifie ; le tenir maintenant est
     * ce qui fera d'une limitation (479.4.b) un ajout et non une reprise.
     */
    public function test_two_modifiers_arrive_in_the_order_they_were_executed(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep($this->increase(), 1, $unit->instanceId),
            new EffectStep($this->increase(), 3, $unit->instanceId),
        ]));

        self::assertSame([1, 3], array_map(
            static fn (object $effect): int => $effect->amount,
            $game->activeEffects(),
        ));
    }

    /**
     * **359.3.e.2 / 359.3.e.6** — une cible qui a quitté le plateau ne reçoit aucun effet, et
     * l'instruction est **ignorée** plutôt que refusée.
     *
     * Poser l'effet quand même serait poser quelque chose que la 124.1 fait tomber au ménage
     * suivant, en le laissant croire appliqué entre-temps.
     */
    public function test_a_modifier_on_a_departed_target_is_ignored(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 0);
        $unit->moveTo(ZoneId::Trash);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep($this->increase(), 2, $unit->instanceId),
        ]));

        self::assertSame([], $game->activeEffects());
    }

    /**
     * **479.3** — la seconde couche passe par la MÊME ligne d'exécution, et c'est ce que ce test
     * tient : `EffectExecutor` recopie le mot-clef sans rien en décider (`#modifier`).
     *
     * L'assertion qui compte est la dernière : la couche et le mot-clef arrivent **ensemble** sur
     * l'effet posé. Un exécuteur qui aurait oublié l'un des deux aurait produit un effet que
     * `ActiveEffect` `#coherence` refuse — donc une résolution qui lève, ce qui est le bon échec,
     * mais pas celui qu'on veut découvrir en partie.
     */
    public function test_a_granted_keyword_puts_an_ability_layer_effect_on_the_board(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->grant(MightKeyword::Assault), 3, $unit->instanceId)]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertCount(1, $game->activeEffects());
        self::assertSame(EffectLayer::Ability, $game->activeEffects()[0]->layer);
        self::assertSame(ModifierOperation::GrantKeyword, $game->activeEffects()[0]->operation);
        self::assertSame(MightKeyword::Assault, $game->activeEffects()[0]->keyword);
        self::assertSame(3, $game->activeEffects()[0]->amount, '807.1.a — le X du mot-clef');
    }

    /**
     * **479.4.b — l'exemple du règlement, mot pour mot, et ce que le snapshot GARANTIT ensuite.**
     *
     * ```
     * 479.4.b. … Example: If an effect gives a unit "-4 [M] to a min of 1 this turn" choosing a unit
     *          with 2 [M], then the effect will generate -1 [M] this turn.
     * ```
     *
     * La seconde assertion est celle qui distingue un snapshot d'une relecture : l'unité gagne +2
     * **après coup**, et sa Might monte à 3 — 2 − 1 + 2 — au lieu de retomber à 1. Une limitation
     * recalculée à chaque lecture aurait fait regrandir la baisse jusqu'à -3 et rendu 1, ce que la
     * règle interdit en disant « *remembered at that limited level* ».
     */
    public function test_a_limited_decrease_is_snapshotted_at_the_time_of_its_application(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 2]);
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->limitedDecrease(), 4, $unit->instanceId)]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertSame(1, $game->activeEffects()[0]->amount, '479.4.b — -4 borné à 1 sur une Might de 2');
        self::assertSame(1, (new LayersResolver($printed))->of($game, $unit));

        // 479.4.e.1.a — une hausse posée APRÈS ne réveille pas la limitation : le montant est figé.
        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->increase(), 2, $unit->instanceId)]),
            sourceInstanceId: 'p0:spell:1',
        );

        self::assertSame(3, (new LayersResolver($printed))->of($game, $unit), '2 − 1 + 2, jamais 1');
    }

    /**
     * **⚖️ n°2 de la task-92 — une cible DÉJÀ au plancher reçoit un effet à `0`, pas rien.**
     *
     * Le fait a eu lieu : la carte a résolu sur cette unité. La 479.4.c écrit « *by 0 instead* »
     * pour le cas voisin, un effet à zéro n'entre dans aucune somme et expire comme les autres —
     * là où ne rien poser ferait qu'un « *give -2* » ne laisserait aucune trace.
     */
    public function test_a_target_already_at_the_floor_receives_an_effect_of_zero(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 1]);
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->limitedDecrease(), 2, $unit->instanceId)]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertCount(1, $game->activeEffects(), '479.4.b — l’effet est POSÉ');
        self::assertSame(0, $game->activeEffects()[0]->amount);
        self::assertSame(1, (new LayersResolver($printed))->of($game, $unit));
    }

    /**
     * **⚖️ n°3 de la task-92 — un `each` snapshotte UNE FOIS PAR UNITÉ**, chacune lue à sa propre
     * Might, sans qu'une ligne ne soit écrite pour lui : `eachOf()` appelle `apply()` par membre.
     *
     * « *-3 [M] to a minimum of 1* » sur deux unités à 2 et 5 rend -1 et -3 (`Thousand-Tailed
     * Watcher`, ogn-116-298, est la carte du corpus). Un snapshot commun n'aurait aucun sens de
     * règle : la limitation est celle de l'objet auquel l'effet s'applique.
     */
    public function test_an_each_snapshots_once_per_unit(): void
    {
        $printed = new DeclaredCharacteristics(['small' => 2, 'big' => 5]);
        $game = $this->board();
        $small = new CardInstance('p1:unit:0', 'small', 1, 1, ZoneId::Base);
        $big = new CardInstance('p1:unit:1', 'big', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($small);
        $game->player(1)->base->add($big);

        $this->executor(new DeclaredAffectedObjects([$small, $big]), $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                $this->limitedDecrease(),
                3,
                eachRequirement: new TargetRequirement(['unit']),
            )]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertSame(
            [1, 3],
            array_map(static fn ($effect): int => $effect->amount, $game->activeEffects()),
            '479.4.b — une borne par cible, jamais une pour l’ensemble',
        );
        self::assertSame(1, (new LayersResolver($printed))->of($game, $small));
        self::assertSame(2, (new LayersResolver($printed))->of($game, $big));
    }

    /**
     * **355.10.b — les cases qu'un ensemble borné à UN Battlefield laisse nommer : TOUS, contrôlés
     * ou non.**
     *
     * ```
     * 355.10.b. e.g., "Kill all units at a battlefield" TARGETS a battlefield, but not any units.
     * ```
     *
     * Le QUATRIÈME énumérateur derrière l'arrêt de la 451.1, et sa liste n'est ni celle du Move
     * (448.1, qui part d'une origine et l'exclut) ni celle du Play (355.2.a, qui se borne aux cases
     * du contrôleur) : `Firestorm` ne restreint rien, donc restreindre à sa place offrirait **moins**
     * que la carte. La Base n'y est pas — une carte qui dit « *battlefield* » n'en nomme aucune.
     */
    public function test_a_set_at_one_battlefield_may_name_every_battlefield(): void
    {
        $game = $this->board();
        $this->withBattlefields($game, 2);

        $destinations = $this->executor()->destinationsForStep(
            $game,
            new CompiledEffect([$this->sweepOneBattlefield()]),
            0,
            [],
            null,
        );

        self::assertSame(
            ['battlefield:0', 'battlefield:1'],
            array_map(static fn ($location): string => $location->id(), $destinations),
            '355.10.b — tous les Battlefields du Board, et aucune Base',
        );
    }

    /**
     * **355.10.b — et l'ensemble s'applique AU LIEU NOMMÉ, jamais au plateau entier.**
     *
     * C'est la moitié qui rend la 2.162 nécessaire : appliquer la lecture plurielle à `Firestorm`
     * aurait frappé les deux lieux, c'est-à-dire **plus** que la carte. Le geste passe par le MÊME
     * `eachOf()` que tous les autres ensembles ; le lieu ne fait que borner la population.
     */
    public function test_a_set_at_one_battlefield_applies_only_there(): void
    {
        $game = $this->board();
        $this->withBattlefields($game, 2);
        $here = new CardInstance('p1:unit:0', 'ogn-175-298', 1, 1, ZoneId::Battlefield);
        $there = new CardInstance('p1:unit:1', 'ogn-175-298', 1, 1, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($here);
        $game->battlefieldAt(1)->units->add($there);

        $this->executor(new DeclaredAffectedObjects([$here, $there]))->applyEachAtChosenLocation(
            $game,
            0,
            new CompiledEffect([$this->sweepOneBattlefield()]),
            0,
            null,
            PlayLocation::battlefield(1),
        );

        self::assertSame(0, $here->damage(), '355.10.b — l’autre lieu n’est pas touché');
        self::assertSame(3, $there->damage(), 'le lieu nommé, et lui seul');
    }

    /** 355.10.b — « *Deal 3 to all enemy units at a battlefield* » (`Firestorm`, ogs-002-024). */
    private function sweepOneBattlefield(): EffectStep
    {
        return new EffectStep(
            ExecutableEffect::DealDamage,
            3,
            eachRequirement: new TargetRequirement(['unit'], atBattlefield: true),
            choosesLocation: true,
        );
    }

    private function withBattlefields(Boardgame $game, int $count): void
    {
        $game->setBattlefields(array_map(
            static fn (int $index): Battlefield => new Battlefield(
                new CardInstance('bf:' . $index, 'a-battlefield', 0, 0, ZoneId::Battlefield),
            ),
            range(0, $count - 1),
        ));
    }

    /**
     * **433.1 — DOUBLER lit la Might COURANTE de l'objet modifié, et le `+X` est SNAPSHOTTÉ.**
     *
     * ```
     * 433.1.   Doubling is the act of increasing a numeric attribute by an amount equal to that
     *          attribute's current value.
     * 433.1.a. This creates an effect that modulates that attribute by that specific amount for the
     *          duration specified by the Game Effect …
     * ```
     *
     * `Vi, Hotheaded` (« *[2][Fury]: Double my Might this turn.* ») sur une Might de 3 pose un
     * `+3`, donc 6. La seconde moitié est celle qui distingue le snapshot d'une relecture — c'est
     * le test de la 479.4.b lu depuis l'autre bout : un `+1` posé APRÈS rend **7** et jamais 8. Un
     * `ActiveEffect` « ×2 » relu à chaque calcul aurait doublé le +1 avec le reste, c'est-à-dire
     * dit l'inverse de « *that specific amount* ».
     */
    public function test_doubling_reads_the_current_might_of_the_modified_object(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 3]);
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                $this->increase(),
                null,
                $unit->instanceId,
                derivedAmount: DerivedAmount::ofModifiedStat(DerivedStat::Might),
            )]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertSame(3, $game->activeEffects()[0]->amount, '433.1 — +3 sur une Might de 3');
        self::assertSame(
            EffectDuration::ThisTurn,
            $game->activeEffects()[0]->duration,
            '433.1.a — la durée est celle que la carte écrit, et elle tombe à la 317.2.c',
        );
        self::assertSame(6, (new LayersResolver($printed))->of($game, $unit));

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->increase(), 1, $unit->instanceId)]),
            sourceInstanceId: 'p0:spell:1',
        );

        self::assertSame(7, (new LayersResolver($printed))->of($game, $unit), '3 + 3 + 1, jamais 8');
    }

    /**
     * **433.1 — un `each` double CHAQUE unité de SA propre Might**, sans une ligne écrite pour lui.
     *
     * C'est l'écart que le ⚖️ n°1 de la task-119 rend observable : un montant dérivé ordinaire
     * (359.3.f.4) se lit **une fois par pas**, celui-ci **par cible**, parce que la 433.1 dit
     * « *that attribute's current value* » — la valeur de l'objet qu'on modifie. Deux unités à 2 et
     * 5 reçoivent donc +2 et +5, jamais +2 deux fois.
     */
    public function test_doubling_an_each_reads_every_unit_at_its_own_might(): void
    {
        $printed = new DeclaredCharacteristics(['small' => 2, 'big' => 5]);
        $game = $this->board();
        $small = new CardInstance('p1:unit:0', 'small', 1, 1, ZoneId::Base);
        $big = new CardInstance('p1:unit:1', 'big', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($small);
        $game->player(1)->base->add($big);

        $this->executor(new DeclaredAffectedObjects([$small, $big]), $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                $this->increase(),
                null,
                eachRequirement: new TargetRequirement(['unit']),
                derivedAmount: DerivedAmount::ofModifiedStat(DerivedStat::Might),
            )]),
            sourceInstanceId: 'p0:spell:0',
        );

        self::assertSame(
            [2, 5],
            array_map(static fn ($effect): int => $effect->amount, $game->activeEffects()),
            '433.1 — chaque unité est lue à SA Might',
        );
        self::assertSame(4, (new LayersResolver($printed))->of($game, $small));
        self::assertSame(10, (new LayersResolver($printed))->of($game, $big));
    }

    /**
     * **355.10.d — « *I get +2 [M] this turn* » POSE son effet, et ce test est DATÉ.**
     *
     * ```
     * 355.10.d. It is programmatically selected based on its characteristics rather than chosen by
     *           the spell or ability's controller.
     * ```
     *
     * Un `modifier` qui nomme sa source est lisible depuis la task-56 — 103 nœuds du corpus l'écrivent
     * — et `modify()` ne lisait que la cible **désignée** : aucune ne l'est pour un pas qui ne
     * demande rien, donc l'effet n'était jamais posé, **en silence**. Ni un refus, ni une erreur :
     * une capacité qui résout sans rien faire.
     *
     * **Trouvé par la MESURE et pas par un test** (task-119 T2) : 145 activations de `Vi, Hotheaded`
     * sur 30 parties, et zéro `activeEffect` de source Vi dans les snapshots. Le défaut est
     * ANTÉRIEUR au Double — celui-ci l'a seulement rendu comptable, en mettant un `onSource` sur le
     * chemin d'une paire CPU qui le joue 145 fois.
     */
    /**
     * **355.10.d — « *ready me* » et « *buff me* » agissent sur leur SOURCE** (task-151,
     * `EffectExecutor` `#ready-me-et-buff-me`). Les deux handlers lisaient la table des cibles seule,
     * donc un pas `onSource` résolvait sans rien faire — trouvé sur `Wildclaw Shaman` et vérifié sur
     * `Eclipse Herald` (« *ready me and give me +1 [M]* ») : le modificateur posait, pas le Ready.
     */
    public function test_ready_me_and_buff_me_act_on_their_own_source(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 0);
        $unit->setExhausted(true);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([
                new EffectStep(ExecutableEffect::Ready, onSource: true),
                new EffectStep(ExecutableEffect::Buff, onSource: true),
            ]),
            sourceInstanceId: $unit->instanceId,
        );

        self::assertFalse($unit->isExhausted(), 'rule 416 : « ready me »');
        self::assertTrue($unit->isBuffed(), 'rule 427 : « buff me »');
    }

    public function test_a_modifier_on_its_own_source_posts_its_effect(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 3]);
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep($this->increase(), 2, onSource: true)]),
            sourceInstanceId: $unit->instanceId,
        );

        self::assertCount(1, $game->activeEffects(), '355.10.d — « I get +2 [M] » pose un effet');
        self::assertSame($unit->instanceId, $game->activeEffects()[0]->targetInstanceId);
        self::assertSame(5, (new LayersResolver($printed))->of($game, $unit));
    }

    /** 433.1 — et le DOUBLE sur sa propre source, la forme de `Vi, Hotheaded` (unl-030-219). */
    public function test_doubling_its_own_source_reads_that_source(): void
    {
        $printed = new DeclaredCharacteristics(['ogn-175-298' => 4]);
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor(might: $printed)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                $this->increase(),
                null,
                onSource: true,
                derivedAmount: DerivedAmount::ofModifiedStat(DerivedStat::Might),
            )]),
            sourceInstanceId: $unit->instanceId,
        );

        self::assertSame(4, $game->activeEffects()[0]->amount, '433.1 — +4 sur une Might de 4');
        self::assertSame(8, (new LayersResolver($printed))->of($game, $unit));
    }

    /** 479.4.b — « *-X [M] this turn, to a minimum of 1* », la forme des seize nœuds du corpus. */
    private function limitedDecrease(): ModifierInstruction
    {
        return new ModifierInstruction(
            EffectLayer::Arithmetic,
            ModifierOperation::Decrease,
            EffectDuration::ThisTurn,
            minimum: 1,
        );
    }

    private function increase(): ModifierInstruction
    {
        return new ModifierInstruction(
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            EffectDuration::ThisTurn,
        );
    }

    private function grant(MightKeyword $keyword): ModifierInstruction
    {
        return new ModifierInstruction(
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            EffectDuration::ThisTurn,
            $keyword,
        );
    }

    public function test_an_empty_compiled_effect_is_refused(): void
    {
        $this->expectException(\LogicException::class);

        new CompiledEffect([]);
    }

    /**
     * **383.3.a.3 — la boucle S'ARRÊTE sur une porte de coût, et n'exécute rien de son `then`.**
     *
     * Le quatrième arrêt, et le seul dont la question n'énumère rien : ce que le pas demande est un
     * oui/non, donc la boucle rend son rang comme elle le fait pour une défausse, une prédiction et
     * une destination ({@see EffectExecutor} `#le-cout-sarrete-comme-les-autres`).
     */
    public function test_a_cost_gate_suspends_the_loop_and_runs_none_of_what_it_pays_for(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 2);

        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(new CostGatedInstruction(
                new ActivationCosts(new CardCost(1, 0)),
                [new EffectStep(ExecutableEffect::Draw, 1)],
            )),
        ]));

        self::assertSame(1, $suspendedAt, 'le rang de la porte, pas celui de ce qu\'elle paie');
        self::assertSame(1, $game->player(0)->hand->count(), "seule la pioche d'AVANT la porte a couru");
    }

    /**
     * **383.3.a.3 — payer exécute le `then` AU RANG de la porte**, et rien d'autre.
     *
     * C'est le pendant de `moveToChosenLocation()` pour ce quatrième arrêt : la réponse fait son
     * geste, et `resumeResolution()` repartira au rang **suivant** — donc ce que cette méthode
     * exécute est exactement ce que le coût débloque, jamais la suite du texte.
     */
    public function test_paying_a_cost_gate_runs_exactly_what_it_pays_for(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 4);

        $effect = new CompiledEffect([
            new EffectStep(new CostGatedInstruction(
                new ActivationCosts(new CardCost(1, 0)),
                [new EffectStep(ExecutableEffect::Draw, 2)],
            )),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);

        $this->executor()->payCostGate($game, 0, $effect, 0, [], null);

        self::assertSame(2, $game->player(0)->hand->count(), 'le `then` de la porte, et lui seul');
    }

    /**
     * **Un rang qui n'est PAS une porte de coût est du code moteur qui a perdu le fil.**
     *
     * Bruyant plutôt que poli, la stance des `match` qui lèvent : la réponse ne s'ouvre que sur un
     * arrêt posé par la boucle ci-dessus, donc y arriver autrement veut dire que deux lectures du
     * plateau ont divergé.
     */
    public function test_paying_a_step_that_is_not_a_cost_gate_is_a_programming_error(): void
    {
        $game = $this->board();

        $this->expectException(\LogicException::class);

        $this->executor()->payCostGate($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
        ]), 0, [], null);
    }

    /**
     * **383.3.a.3 — la boucle S'ARRÊTE aussi sur un « *you may* » NU** (task-83), au même endroit
     * et pour la même raison : ce que le pas demande est un oui/non.
     *
     * Ce qui le distingue de la porte de coût est qu'il n'y a **rien à payer** — le pas marqué EST
     * ce que la question offre ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep}
     * `#le-you-may-est-un-drapeau`).
     */
    public function test_a_bare_you_may_suspends_the_loop_without_running_itself(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 3);

        $suspendedAt = $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Draw, 2, optional: true),
        ]));

        self::assertSame(1, $suspendedAt, 'le rang du pas MARQUÉ');
        self::assertSame(1, $game->player(0)->hand->count(), "seul le pas d'AVANT a couru");
    }

    /**
     * **383.3.a.3 — accepter exécute le pas MARQUÉ, et lui seul.**
     *
     * Le pendant exact de `payCostGate()` sans le paiement : la réponse fait son geste, et
     * `resumeResolution()` repartira au rang **suivant**.
     */
    public function test_accepting_a_bare_you_may_runs_exactly_that_step(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 4);

        $effect = new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 2, optional: true),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);

        $this->executor()->performOptionalStep($game, 0, $effect, 0, [], null);

        self::assertSame(2, $game->player(0)->hand->count(), 'le pas marqué, et lui seul');
    }

    /**
     * **Un rang qui n'est PAS marqué est du code moteur qui a perdu le fil** — la stance de
     * `payCostGate()`, mot pour mot.
     */
    public function test_accepting_a_step_that_is_not_optional_is_a_programming_error(): void
    {
        $game = $this->board();

        $this->expectException(\LogicException::class);

        $this->executor()->performOptionalStep($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
        ]), 0, [], null);
    }

    private function executor(
        ?AffectedObjects $affected = null,
        // 479.4.b (task-92) — les Might IMPRIMÉES qu'un test déclare, quand il en pose une limitée.
        ?DeclaredCharacteristics $might = null,
    ): EffectExecutor {
        return new EffectExecutor(
            new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
            new Channel(),
            // 441 (task-79) — le Burn, qui porte lui-même son Burn Out (441.4).
            new Burn(new ZoneTransfer(), new BurnOut(new Recycle(new ZoneTransfer()))),
            new Kill(new ZoneTransfer()),
            new Buff(),
            new Attach(),
            new Empower(),
            new Stun(),
            // 426 (task-72) — le contre, huitième collaborateur : il retire un Chain Item et
            // en fait sortir la carte par le site unique de la 359.3.d.
            new Counter(new LeaveChain(), new PermissionRestrictions(new DeclaredCharacteristics())),
            // 430.1 (task-51) — le seul écrivain du Rune Pool, sans plateau partagé requis ici :
            // rien dans ce fichier n'exerce `ExecutableEffect::AddResource` en dehors du
            // compilateur, donc un `Cleanup` jetable suffit.
            new AddAbilities(new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer()))),
            // 124.1 / 421 (task-53) — le *bounce* et le Move d'EFFET. `StandardMove` est la MÊME
            // instance que le geste discrétionnaire de la 144 (`#la-meme-machinerie`).
            new ReturnToHand(new ZoneTransfer()),
            new StandardMove(
                new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer())),
                new KeywordsResolver(new DeclaredCharacteristics()),
                new PermissionRestrictions(new DeclaredCharacteristics()),
                new PermissionGrants(new DeclaredCharacteristics()),
            ),
            // 440 (task-55) — le geste qui PRODUIT un Game Object, seul de
            // ce constructeur à ne déplacer aucune carte.
            new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())),
            // 355.10.d (task-56) — sans corpus ici, donc DÉCLARÉ
            // (`DeclaredAffectedObjects` `#le-meme-aveu`).
            $affected ?? new DeclaredAffectedObjects(),
            new Ready(new PermissionRestrictions(new DeclaredCharacteristics())),
            // 355.2.a (task-88) — où une carte jouée PAR UN EFFET peut entrer.
            new PlayDestinations(new DeclaredCharacteristics(), self::playPermissions(new DeclaredCharacteristics())),
            // 479.4.b (task-92) — la Might COURANTE d'une cible, au moment d'appliquer
            // (`EffectExecutor` `#snapshot`). Sans corpus ici, donc DÉCLARÉE.
            new LayersResolver($might ?? new DeclaredCharacteristics()),
            // 428 (task-94) — le Bannissement, la seizième Game Action.
            new Banish(new ZoneTransfer()),
            // 423.1 (task-99) — la défausse, dix-septième collaborateur : la 425.3.a lui donne une
            // forme qui ne demande rien, celle d'une carte DÉSIGNÉE dans une main révélée.
            new Discard(new ZoneTransfer()),
            // 417 (task-99) — le recyclage, dix-huitième collaborateur : la 425.4.a donne à une
            // CARTE une façon de le demander (« *Then recycle the rest* »).
            new Recycle(new ZoneTransfer()),
            new PlaceInZone(new ZoneTransfer()),
            // 456-460 (task-130) — le Recall, vingtième collaborateur : la 189 lui donne une carte
            // qui le demande (« *Take control of it **and recall it*** »).
            new Recall(new ZoneTransfer()),
        );
    }

    /**
     * **359.3.f.1 — « *move an enemy unit to here* » envoie l'unité à la Location de la SOURCE**
     * (task-83 T2), lue au moment de l'exécution.
     */
    public function test_a_move_to_here_sends_the_unit_to_the_source_location(): void
    {
        $game = $this->board();

        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'ogn-266-298', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', 'ogn-266-298', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        $source = new CardInstance('p0:src', 'ogn-067-298', 0, 0, ZoneId::Battlefield);
        $game->battlefields()[1]->units->add($source);

        $moved = $this->onBoard($game, 1);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::Move,
                targetInstanceId: $moved->instanceId,
                derivesLocationFromSource: true,
            )]),
            [],
            0,
            $source->instanceId,
        );

        self::assertSame('battlefield:1', $game->locationOf($moved->instanceId), '359.3.f.1 — « ici »');
    }

    /**
     * **359.3.e.5 — une source qui n'est à aucun Battlefield fait laisser tomber l'instruction**,
     * `PlayLocation` ne sachant nommer que « la Base » sans dire de qui (355.2.a).
     */
    public function test_a_move_to_here_is_ignored_when_the_source_is_at_no_battlefield(): void
    {
        $game = $this->board();

        $source = $this->onBoard($game, 0);
        $moved = $this->onBoard($game, 1);

        $this->executor()->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::Move,
                targetInstanceId: $moved->instanceId,
                derivesLocationFromSource: true,
            )]),
            [],
            0,
            $source->instanceId,
        );

        self::assertSame('base:1', $game->locationOf($moved->instanceId), '359.3.e.5 — rien n’a bougé');
    }

    /**
     * **189 / 457 — « *Take control of it and recall it* » (`Possession`, ogn-203-298).**
     *
     * L'unité ennemie passe sous le contrôle du siège qui accomplit (412.1), puis le Recall la
     * renvoie à la Base de son contrôleur COURANT — donc à celle du preneur, et c'est l'ordre du
     * texte (359.3.d) qui le rend vrai plutôt qu'une lecture particulière.
     *
     * **Le propriétaire ne bouge pas** (127.1), **rien n'est crié** (aucun `GameEvent` ne nomme un
     * changement de contrôle) et **aucun `move_completed`** ne part : la 458 écrit que ce n'est pas
     * un Move.
     */
    public function test_taking_control_then_recalling_sends_the_unit_to_its_new_controllers_base(): void
    {
        $game = $this->board();

        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'ogn-266-298', 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', 'ogn-266-298', 1, 1, ZoneId::BattlefieldZone)),
        ]);

        $enemy = new CardInstance('p1:unit:0', 'ogn-175-298', 1, 1, ZoneId::BattlefieldZone);
        $game->battlefields()[0]->units->add($enemy);
        $game->drainEvents();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainControl, targetInstanceId: 'p1:unit:0'),
            new EffectStep(ExecutableEffect::Recall, targetInstanceId: 'p1:unit:0'),
        ]));

        self::assertSame(0, $enemy->controllerIndex(), 'rule 189');
        self::assertSame(1, $enemy->ownerIndex(), 'rule 127.1 : la propriété ne change jamais');
        self::assertSame(ZoneId::Base, $enemy->zone(), 'rule 457');
        self::assertSame(['p1:unit:0'], array_map(
            static fn (CardInstance $c): string => $c->instanceId,
            $game->player(0)->base->cards(),
        ), 'rule 457 : la Base du NOUVEAU contrôleur');
        self::assertSame([], $game->battlefields()[0]->units->cards(), 'rule 190.4.c');
        self::assertSame([], $game->drainEvents(), 'rules 189 et 458 : aucun fait n\'est crié');
    }

    /**
     * **412.1 — « *Choose a player. **They** gain control of this and recall it* »** (`Glowstone`,
     * ven-133-166).
     *
     * Le siège désigné devient le contrôleur, et la Base lue par le Recall est la SIENNE. L'état de
     * l'objet ne change pas (460) : un gear épuisé arrive épuisé.
     */
    public function test_a_designated_player_gains_control_of_the_source_and_recalls_it(): void
    {
        $game = $this->board();

        $gear = new CardInstance('p0:gear:0', 'ogn-175-298', 0, 0, ZoneId::Base, exhausted: true);
        $game->player(0)->base->add($gear);

        // 355.9.a — le joueur désigné au rang 0, figé dans la table de la 355.15.
        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainControl, onSource: true, actorStep: 0),
            new EffectStep(ExecutableEffect::Recall, onSource: true, actorStep: 0),
        ]), targets: [0 => PlayerTarget::of(1)], sourceInstanceId: 'p0:gear:0');

        self::assertSame(1, $gear->controllerIndex(), 'rules 189 et 412.1');
        self::assertSame(0, $gear->ownerIndex(), 'rule 127.1');
        self::assertSame(['p0:gear:0'], array_map(
            static fn (CardInstance $c): string => $c->instanceId,
            $game->player(1)->base->cards(),
        ), 'rule 457 : « *their* base »');
        self::assertTrue($gear->isExhausted(), 'rule 460 : un Recall ne change pas l\'état');
    }

    /**
     * **189 / 127.1 — rendre le contrôle, c'est le rendre au PROPRIÉTAIRE.**
     *
     * La 189 ne laisse aucune autre valeur : un « *Lose control of that unit* » ne nomme personne à
     * qui rendre, et il n'y a rien à nommer — d'où le refus de l'option B du ⚖️ n°1 (un champ
     * « contrôleur d'origine »), qui aurait redit ce qu'`ownerIndex()` dit déjà.
     */
    public function test_losing_control_returns_the_object_to_its_owner(): void
    {
        $game = $this->board();

        $taken = new CardInstance('p1:unit:0', 'ogn-175-298', 1, 0, ZoneId::Base);
        $game->player(0)->base->add($taken);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::LoseControl, targetInstanceId: 'p1:unit:0'),
        ]));

        self::assertSame(1, $taken->controllerIndex(), 'rules 189 et 127.1');
        self::assertSame([], $game->drainEvents());
    }

    /**
     * **127.1 — un objet PRIS puis tué va au Trash de son PROPRIÉTAIRE**, jamais à celui du preneur.
     *
     * C'est la conséquence que la 189 n'écrit pas et que la 429.2 écrit : le contrôle a changé, la
     * propriété non, et c'est elle que la mort lit.
     */
    public function test_a_taken_object_dies_into_its_owners_trash(): void
    {
        $game = $this->board();

        $enemy = new CardInstance('p1:unit:0', 'ogn-175-298', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($enemy);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainControl, targetInstanceId: 'p1:unit:0'),
            new EffectStep(ExecutableEffect::Kill, targetInstanceId: 'p1:unit:0'),
        ]));

        self::assertSame([], $game->player(0)->trash->cards(), 'rule 127.1');
        self::assertSame(['p1:unit:0'], array_map(
            static fn (CardInstance $c): string => $c->instanceId,
            $game->player(1)->trash->cards(),
        ), 'rule 429.2 : le Trash du propriétaire');
    }

    /**
     * **359.3.e.6 — un objet parti entre l'étape 2 et le rang est IGNORÉ**, des deux côtés du verbe.
     */
    public function test_a_control_change_whose_object_is_gone_is_ignored(): void
    {
        $game = $this->board();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::GainControl, targetInstanceId: 'p1:unit:absent'),
            new EffectStep(ExecutableEffect::LoseControl, targetInstanceId: 'p1:unit:absent'),
            new EffectStep(ExecutableEffect::Recall, targetInstanceId: 'p1:unit:absent'),
        ]));

        self::assertSame([], $game->drainEvents());
        self::assertSame([], $game->player(0)->base->cards());
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-effects', 'Alice', 'Bo', rngSeed: 11);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        return $game;
    }

    /**
     * **359.3.d — l'`else` d'un `conditional` s'exécute quand la condition ne tient pas.**
     *
     * Aucune carte du corpus n'atteint cette branche aujourd'hui — les sept `conditional` à `else`
     * sont refusés ailleurs —, et elle est écrite quand même : `ConditionalInstruction` la porte,
     * donc la laisser sans preuve la rendrait indistinguable d'un champ mort.
     *
     * Le prédicat est un faux dont la réponse est déclarée : ce test parle de la **structure** du
     * pas, pas de la 740.2.a, qui a son test à elle (`UnitIsAloneTest`).
     */
    public function test_a_conditional_takes_its_else_branch_when_the_predicate_fails(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(new ConditionalInstruction(
                new AlwaysAnswers(false),
                [new EffectStep(ExecutableEffect::Draw, 3)],
                [new EffectStep(ExecutableEffect::Draw, 1)],
            )),
        ]));

        self::assertSame(1, $game->player(0)->hand->count(), 'l’`else`, et lui seul');
    }

    /** Et la branche `then` quand elle tient — les deux moitiés d'un même pas. */
    public function test_a_conditional_takes_its_then_branch_when_the_predicate_holds(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(new ConditionalInstruction(
                new AlwaysAnswers(true),
                [new EffectStep(ExecutableEffect::Draw, 3)],
                [new EffectStep(ExecutableEffect::Draw, 1)],
            )),
        ]));

        self::assertSame(3, $game->player(0)->hand->count());
    }

    /**
     * **359.3.e.14.a** — une liaison MORTE ne fait rien, et ne lève rien.
     *
     * « *If the earlier linked instruction is ignored for any reason, the later linked instruction
     * will also be ignored.* » La table des cibles ne porte rien au rang lié, donc la branche vise
     * `null` et `#ignorees` s'applique — la même réponse qu'une cible partie du plateau (359.3.e.2).
     */
    public function test_a_dead_link_ignores_the_instruction_rather_than_failing(): void
    {
        $game = $this->board();
        $unit = $this->onBoard($game, 0);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(new ConditionalInstruction(
                new AlwaysAnswers(true),
                [new EffectStep(ExecutableEffect::Exhaust, boundToStep: 0)],
            )),
        ]));

        self::assertFalse($unit->isExhausted(), '359.3.e.6 — l’instruction est ignorée');
    }

    /**
     * **355.10.d — l'instruction s'applique à CHAQUE objet de l'ensemble** (`EffectExecutor`
     * `#chacun`).
     *
     * L'ensemble est **déclaré** ici : décider qu'une carte est une « unité » demande le corpus, que
     * `Game/` ne lit pas (§7.3), donc ce test parle de ce que l'exécuteur FAIT d'un ensemble et
     * jamais de la façon dont on le calcule ({@see DeclaredAffectedObjects} `#le-meme-aveu`).
     */
    public function test_an_each_applies_the_step_to_every_affected_object(): void
    {
        $game = $this->board();
        $first = $this->onBoard($game, 1);
        $second = new CardInstance('p1:unit:1', 'ogn-175-298', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($second);

        $this->executor(new DeclaredAffectedObjects([$first, $second]))->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, eachRequirement: new TargetRequirement(['unit'])),
        ]));

        self::assertTrue($game->player(1)->trash->contains($first->instanceId));
        self::assertTrue($game->player(1)->trash->contains($second->instanceId));
        self::assertSame(0, $game->player(1)->base->count(), '355.10.d — tous, pas un');
    }

    /**
     * **Un ensemble VIDE ne fait rien, sans erreur, et la résolution CONTINUE.**
     *
     * ```
     * 359.3.e. [Handling illegal and impossible instructions]
     * ```
     *
     * La 359.3.e décrit ce qui arrive à une instruction dont les **cibles** sont devenues invalides ;
     * un `each` n'en a aucune (355.10.d), donc rien n'y est « ignoré » — « *deal 1 to each enemy
     * unit* » sur un plateau sans unité ennemie fait exactement ce que le texte dit
     * ({@see AffectedObjects} `#vide`). Le pas suivant est ce qui rend la nuance observable : une
     * exception ou un arrêt le priverait de son exécution, et les deux se liraient comme « la carte
     * n'a rien fait ».
     */
    public function test_an_each_whose_set_is_empty_does_nothing_and_lets_the_resolution_continue(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, eachRequirement: new TargetRequirement(['unit'])),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]));

        self::assertSame(1, $game->player(0)->hand->count(), 'le pas suivant s’exécute');
    }

    /**
     * **L'ORDRE d'application est celui de l'ensemble**, et il est observable par les événements.
     *
     * Aucune règle n'impose d'ordre — la 355.10.d dit *quels* objets sont affectés et jamais dans
     * quel ordre —, donc c'est celui du plateau ({@see AffectedObjects} `#ordre`). Il est **tenu**
     * plutôt que laissé au hasard pour une raison de mesure : deux parties de même graine doivent
     * appliquer le même `each` dans le même ordre, sans quoi deux relevés cesseraient d'être
     * comparables.
     */
    public function test_an_each_applies_in_the_order_the_set_gives(): void
    {
        $game = $this->board();
        $first = $this->onBoard($game, 1);
        $second = new CardInstance('p1:unit:1', 'ogn-175-298', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($second);

        $this->executor(new DeclaredAffectedObjects([$second, $first]))->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, eachRequirement: new TargetRequirement(['unit'])),
        ]));

        self::assertSame(
            [$second->instanceId, $first->instanceId],
            array_map(
                static fn (object $e): ?string => $e->sourceInstanceId,
                array_values(array_filter(
                    $game->drainEvents(),
                    static fn (object $e): bool => $e->event === GameEvent::PermanentKilled,
                )),
            ),
            '808.1.d.3 — les morts sont annoncées dans l’ordre de l’ensemble',
        );
    }

    /**
     * **Un membre qui a QUITTÉ le plateau entre-temps est ignoré**, comme n'importe quelle cible.
     *
     * Le cas est réel et il est la raison pour laquelle l'ensemble est **matérialisé** avant d'être
     * appliqué : « *Kill all gear* » retire du plateau ce qu'il vient d'énumérer, donc une itération
     * paresseuse sauterait un objet sur deux. Chaque application revérifie de toute façon son objet
     * (`EffectExecutor` `#ignorees`), ce que ce test constate sur un membre qui n'a jamais été là.
     */
    public function test_an_each_ignores_a_member_that_is_no_longer_on_the_board(): void
    {
        $game = $this->board();
        $present = $this->onBoard($game, 1);
        $gone = new CardInstance('p1:gone:0', 'ogn-175-298', 1, 1, ZoneId::Base);

        $this->executor(new DeclaredAffectedObjects([$gone, $present]))->execute($game, 0, new CompiledEffect([
            new EffectStep(ExecutableEffect::Kill, eachRequirement: new TargetRequirement(['unit'])),
        ]));

        self::assertTrue($game->player(1)->trash->contains($present->instanceId));
        self::assertFalse($game->player(1)->trash->contains($gone->instanceId), '359.3.e.2 — ignoré');
    }

    /**
     * <a id="la-might-est-courante"></a>
     * **359.3.f.4 / 710 — « *deal damage equal to my Might* » lit la Might COURANTE de la source**,
     * pas l'imprimée.
     *
     * L'exemple que la règle donne elle-même (`Yasuo, Remorseful`, `Ezreal, Dashing`), et le test
     * pose exactement l'écart qui compte : la source imprime 3, un `+2 [M] this turn` (479.4) est
     * actif, et l'effet doit infliger **5**. Un montant chiffré à la compilation en aurait infligé
     * 3 sans qu'aucune ligne ne plante — la faute silencieuse que la 359.3.f.4 existe pour
     * empêcher.
     */
    public function test_a_derived_stat_reads_the_current_might_of_the_source(): void
    {
        $game = $this->board();
        $source = $this->onBoard($game, 0);
        $victim = $this->onBoard($game, 1);

        $might = new DeclaredCharacteristics([$source->cardId => 3]);
        $game->addActiveEffect(new ActiveEffect(
            $source->instanceId,
            $source->instanceId,
            EffectLayer::Arithmetic,
            ModifierOperation::Increase,
            2,
            EffectDuration::ThisTurn,
        ));

        $this->executor(might: $might)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::DealDamage,
                targetInstanceId: $victim->instanceId,
                derivedAmount: DerivedAmount::ofSourceStat(DerivedStat::Might),
            )]),
            [],
            0,
            $source->instanceId,
        );

        self::assertSame(5, $victim->damage(), '710 — 3 imprimés plus 2 de la couche Arithmetic');
    }

    /**
     * **359.3.f.2.a — une source introuvable fait IGNORER l'instruction**, jamais lever.
     *
     * « *will return "null" and all instructions related to it will be ignored* » : le pas suivant
     * s'exécute, ce qui est la seule façon d'observer la différence entre « ignoré » et « la
     * résolution s'est arrêtée ».
     */
    public function test_a_derived_stat_without_a_source_ignores_the_step(): void
    {
        $game = $this->board();
        $victim = $this->onBoard($game, 1);
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::DealDamage,
                targetInstanceId: $victim->instanceId,
                derivedAmount: DerivedAmount::ofSourceStat(DerivedStat::Might),
            ),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]));

        self::assertSame(0, $victim->damage(), '359.3.f.2.a — aucun dégât');
        self::assertSame(1, $game->player(0)->hand->count(), 'le pas suivant s’exécute');
    }

    /**
     * **359.3.f.4 — « *draw 1 for each of your Mighty units* » compte la population**, par le MÊME
     * énumérateur que les objets d'un `each` ({@see AffectedObjects} `#le-meme-evaluateur`).
     *
     * Le facteur est celui que la carte imprime — `Riven, Shattered` écrit 2, `Kadregrin` 1 —, donc
     * ce test le pose à 2 pour que le produit soit observable plutôt que confondu avec le compte.
     */
    public function test_a_counted_amount_multiplies_the_printed_factor_by_the_population(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 9);
        $first = $this->onBoard($game, 0);
        $second = new CardInstance('p0:unit:1', 'ogn-175-298', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($second);

        $this->executor(new DeclaredAffectedObjects([$first, $second]))->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Draw,
                derivedAmount: DerivedAmount::ofCount(2, new TargetRequirement(['unit'])),
            ),
        ]));

        self::assertSame(4, $game->player(0)->hand->count(), '2 × 2 unités');
    }

    /**
     * **Une population VIDE rend zéro, et le pas s'exécute quand même** — la stance d'un `each`
     * sans membre ({@see AffectedObjects} `#vide`) : « *draw 1 for each of your Mighty units* »
     * sans unité Mighty pioche zéro carte, ce que le texte dit.
     */
    public function test_a_counted_amount_on_an_empty_population_is_zero(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 5);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Draw,
                derivedAmount: DerivedAmount::ofCount(1, new TargetRequirement(['unit'])),
            ),
        ]));

        self::assertSame(0, $game->player(0)->hand->count(), 'zéro, sans erreur');
    }

    /**
     * <a id="le-montant-conditionnel"></a>
     * **359.3.e / 359.3.f.4 — « *Deal 2. If it's attacking, deal 4 instead.* »** (`Sudden Storm`) :
     * le nombre est choisi À L'EXÉCUTION, sur l'objet que la 355.15 a figé.
     *
     * Les deux réponses sont éprouvées sur le MÊME pas : c'est ce qui distingue une recette d'un
     * nombre, et le désaccord entre les deux est exactement ce que la carte imprime.
     */
    public function test_a_conditional_amount_reads_its_subject_at_execution(): void
    {
        foreach ([true, false] as $attacking) {
            $game = $this->board();
            $victim = $this->onBoard($game, 1);

            if ($attacking) {
                $victim->addStatusMarker(Showdown::ATTACKER);
            }

            $this->executor()->execute($game, 0, new CompiledEffect(
                [
                new EffectStep(
                    ExecutableEffect::DealDamage,
                    targetInstanceId: $victim->instanceId,
                    derivedAmount: DerivedAmount::ofCondition(
                        new SubjectHasState(TargetState::Attacker),
                        ifTrue: 4,
                        ifFalse: 2,
                        subjectStep: 0,
                    ),
                )],
            ), [0 => $victim->instanceId], 0, null);

            self::assertSame($attacking ? 4 : 2, $victim->damage(), '466.2.c.3 — la désignation décide');
        }
    }

    /**
     * **359.3.f.1 — « *If THIS is [Empowered]* »** (`Tools of Empire`) : le sujet est la SOURCE, que
     * l'exécuteur tient déjà, et jamais une cible.
     *
     * Le pas vise la victime et la condition parle d'ailleurs — c'est la seule façon d'éprouver que
     * les deux sujets ne se confondent pas ({@see DerivedAmount} `#le-sujet-dune-condition`).
     */
    public function test_a_conditional_amount_can_read_the_source_instead_of_a_target(): void
    {
        $game = $this->board();
        $source = $this->onBoard($game, 0);
        $victim = $this->onBoard($game, 1);
        $source->empower();

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::DealDamage,
                targetInstanceId: $victim->instanceId,
                derivedAmount: DerivedAmount::ofCondition(
                    new SubjectHasState(TargetState::Empowered),
                    ifTrue: 4,
                    ifFalse: 2,
                    readsSource: true,
                ),
            ),
        ]), [], 0, $source->instanceId);

        self::assertSame(4, $victim->damage(), '442.2 — c’est la source qui est Empowered');
    }

    /**
     * **359.3.e.14.a — un sujet absent rend la condition FAUSSE, et le pas s'exécute quand même.**
     *
     * C'est ce qui sépare un montant conditionnel des deux autres formes : une stat introuvable
     * fait IGNORER l'instruction (359.3.f.2.a), ici les deux nombres existent et la carte applique
     * celui qu'elle imprime d'abord ({@see SubjectHasState} `#un-sujet-absent-repond-non`).
     */
    public function test_a_conditional_amount_without_a_subject_takes_the_printed_number(): void
    {
        $game = $this->board();
        $victim = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::DealDamage,
                targetInstanceId: $victim->instanceId,
                derivedAmount: DerivedAmount::ofCondition(
                    new SubjectHasState(TargetState::Empowered),
                    ifTrue: 4,
                    ifFalse: 2,
                    subjectStep: 7,
                ),
            ),
        ]), [], 0, null);

        self::assertSame(2, $victim->damage(), '359.3.e.14.a — aucune liaison, donc le nombre imprimé');
    }

    /**
     * **355.10.d / 359.3.f.4 — une condition qui parle de la CIBLE se lit PAR cible**
     * ({@see EffectExecutor} `#lu-par-cible`).
     *
     * ⚠️ **Zéro occupant au corpus** : les cartes fusionnées désignent toutes une cible unique. La
     * branche est écrite parce que la grammaire sait l'écrire — un `determiner: each` porte un
     * `bindingId` comme n'importe quelle cible — et sans elle le sujet vaudrait `null` pour chaque
     * membre, c'est-à-dire « la condition est fausse » sans que rien ne le dise.
     */
    public function test_an_each_with_a_subject_condition_reads_it_once_per_member(): void
    {
        $game = $this->board();
        $stunned = $this->onBoard($game, 1);
        $healthy = new CardInstance('p1:unit:1', 'ogn-175-298', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($healthy);
        $stunned->stun();

        $this->executor(new DeclaredAffectedObjects([$stunned, $healthy]))->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::DealDamage,
                eachRequirement: new TargetRequirement(['unit']),
                derivedAmount: DerivedAmount::ofCondition(
                    new SubjectHasState(TargetState::Stunned),
                    ifTrue: 4,
                    ifFalse: 2,
                    subjectStep: 0,
                ),
            ),
        ]), [], 0, null);

        self::assertSame(4, $stunned->damage(), '424.1.a — celle-ci porte l’état');
        self::assertSame(2, $healthy->damage(), 'celle-là ne le porte pas');
    }

    /**
     * **Et une condition qui parle du PLATEAU se lit UNE fois par pas**, même sur un `each` — la
     * stance de la task-101 mot pour mot : la 359.3.f.4 dit « *the referencing instruction* », pas
     * « chaque objet affecté ».
     *
     * Les deux membres reçoivent donc le même nombre, ce qu'un test ne peut affirmer qu'en en
     * posant deux dont un seul porterait l'état si la condition avait été lue sur eux.
     */
    public function test_an_each_with_a_board_condition_reads_it_once_for_the_step(): void
    {
        $game = $this->board();
        $stunned = $this->onBoard($game, 1);
        $healthy = new CardInstance('p1:unit:1', 'ogn-175-298', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($healthy);
        $stunned->stun();

        $this->executor(new DeclaredAffectedObjects([$stunned, $healthy]))->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::DealDamage,
                eachRequirement: new TargetRequirement(['unit']),
                derivedAmount: DerivedAmount::ofCondition(
                    new PhaseIs(Phase::Beginning),
                    ifTrue: 4,
                    ifFalse: 2,
                ),
            ),
        ]), [], 0, null);

        self::assertSame(2, $stunned->damage(), '304 — la phase courante n’est pas la Beginning Phase');
        self::assertSame(2, $healthy->damage(), 'et elle ne l’est pas davantage pour le second membre');
    }

    /**
     * <a id="les-deux-might-dun-duel"></a>
     * **418 / 359.3.f.1 — « *They deal damage equal to their Mights to each other* » : A prend la
     * Might de B, B prend celle de A** (`Challenge`, ogn-128-298 — task-121).
     *
     * ```
     * 418.1.b. … mark the specified amount of Damage on the Unit.
     * 321.     A cleanup cannot occur during a Resolution.
     * 710.     Units on the board are evaluated according to their CURRENT Might.
     * ```
     *
     * **Les deux Might sont celles d'AVANT le duel, et rien n'a été écrit pour ça** (⚖️ n°1 de la
     * task-121, option A) : la 418.1.b **MARQUE** les dégâts sans toucher à la Might, et la 321
     * interdit un Cleanup pendant une résolution — donc B est encore sur le Board avec sa Might
     * entière quand il riposte. C'est ce que ce test mesure, et c'est la raison pour laquelle le
     * moteur n'a **pas** pré-lu les deux nombres : les figer aurait contredit la 359.3.f.4.
     *
     * L'écart qui compte est posé exprès — A vaut 3, B vaut 5 : si les deux coups lisaient le même
     * référent, les deux unités porteraient le même nombre.
     */
    public function test_a_duel_reads_each_might_before_the_first_blow(): void
    {
        $game = $this->board();
        $alice = $this->duelist($game, 0, 'card:a');
        $bob = $this->duelist($game, 1, 'card:b');

        $might = new DeclaredCharacteristics(['card:a' => 3, 'card:b' => 5]);

        $this->executor(might: $might)->execute($game, 0, new CompiledEffect([
            // Les deux désignations de l'étape 2 sont déjà figées (355.15) : ce test parle du duel,
            // pas du ciblage, donc elles arrivent par la table des cibles.
            new EffectStep(
                ExecutableEffect::DealDamage,
                boundToStep: 1,
                derivedAmount: DerivedAmount::ofBoundStat(0, DerivedStat::Might),
            ),
            new EffectStep(
                ExecutableEffect::DealDamage,
                boundToStep: 0,
                derivedAmount: DerivedAmount::ofBoundStat(1, DerivedStat::Might),
            ),
        ]), [0 => $alice->instanceId, 1 => $bob->instanceId], 0, null);

        self::assertSame(5, $alice->damage(), '418 — A prend la Might de B');
        self::assertSame(3, $bob->damage(), '418 — B prend celle de A, lue AVANT d’avoir été frappé');
    }

    /**
     * **359.3.f.2.a — un frappeur qui a quitté le Board fait IGNORER le coup**, jamais lever.
     *
     * « *will return "null" and all instructions related to it will be ignored* » : la cible ne
     * prend rien, et la résolution continue. C'est le même aveu que pour une source absente, sur un
     * référent LIÉ.
     */
    public function test_a_duel_whose_striker_is_gone_ignores_that_blow(): void
    {
        $game = $this->board();
        $victim = $this->duelist($game, 1, 'card:b');

        $this->executor(might: new DeclaredCharacteristics(['card:b' => 5]))->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::DealDamage,
                boundToStep: 1,
                derivedAmount: DerivedAmount::ofBoundStat(0, DerivedStat::Might),
            )]),
            // Le rang 0 ne rend aucune instance : la cible qu'il avait désignée n'est plus là.
            [1 => $victim->instanceId],
            0,
            null,
        );

        self::assertSame(0, $victim->damage(), 'rule 359.3.f.2.a');
    }

    /**
     * **355.10.d — « *We deal damage … to each other* » frappe la SOURCE de la capacité**
     * (`Carnivorous Snapvine`, ogn-149-298), et aucun choix n'y est jamais possible
     * ({@see ExecutableEffect} `#frapper-sa-propre-source`).
     *
     * C'est le second coup du duel de la Snapvine : l'autre moitié est la cible désignée, celle-ci
     * est celle qui parle. Le pas ne porte donc aucune cible — il porte `onSource`.
     */
    public function test_a_blow_aimed_at_its_own_source_marks_the_source(): void
    {
        $game = $this->board();
        $snapvine = $this->duelist($game, 0, 'card:a');
        $enemy = $this->duelist($game, 1, 'card:b');

        $this->executor(might: new DeclaredCharacteristics(['card:a' => 3, 'card:b' => 5]))->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::DealDamage,
                onSource: true,
                derivedAmount: DerivedAmount::ofBoundStat(1, DerivedStat::Might),
            )]),
            [1 => $enemy->instanceId],
            0,
            $snapvine->instanceId,
        );

        self::assertSame(5, $snapvine->damage(), 'rule 355.10.d — la source est frappée');
        self::assertSame(0, $enemy->damage(), 'et personne d’autre');
    }

    /**
     * **La Might d'un frappeur LIÉ est lue une fois par PAS, jamais par membre d'un `each`**
     * (359.3.f.4, {@see DerivedAmount} `#par-membre`).
     *
     * « *It deals damage equal to its Might to each enemy unit* » inflige le **même** nombre à tout
     * le monde : ce que la recette nomme est celui qui frappe, pas la victime. Lire par membre
     * aurait donné à chaque unité sa propre Might — c'est-à-dire un nombre que la carte n'écrit
     * nulle part.
     */
    public function test_a_bound_striker_deals_the_same_number_to_each_member(): void
    {
        $game = $this->board();
        $striker = $this->duelist($game, 0, 'card:a');
        $first = $this->duelist($game, 1, 'card:b');
        $second = new CardInstance('p1:unit:1', 'card:c', 1, 1, ZoneId::Base);
        $game->player(1)->base->add($second);

        $might = new DeclaredCharacteristics(['card:a' => 4, 'card:b' => 5, 'card:c' => 9]);

        $this->executor(new DeclaredAffectedObjects([$first, $second]), $might)->execute(
            $game,
            0,
            new CompiledEffect([new EffectStep(
                ExecutableEffect::DealDamage,
                eachRequirement: new TargetRequirement(['unit']),
                derivedAmount: DerivedAmount::ofBoundStat(1, DerivedStat::Might),
            )]),
            [1 => $striker->instanceId],
            0,
            null,
        );

        self::assertSame(4, $first->damage(), '359.3.f.4 — la Might du FRAPPEUR');
        self::assertSame(4, $second->damage(), 'la même pour le second membre, jamais la sienne');
    }

    /** Une unité de duel, dont la carte est NOMMÉE pour que sa Might se déclare séparément. */
    private function duelist(Boardgame $game, int $seat, string $cardId): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:duel:0', $seat), $cardId, $seat, $seat, ZoneId::Base);
        $game->player($seat)->base->add($card);

        return $card;
    }

    /**
     * <a id="une-carte-change-de-zone"></a>
     * **108.2 — le DESSUS et le DESSOUS du Main Deck sont deux insertions** (task-129).
     *
     * La destination est l'unique paramètre de ce handler, et c'est elle qui décide du bout : le
     * dessus est ce qu'une pioche prend (414.1), le dessous ce qu'un recyclage atteint (417.1).
     */
    public function test_a_placement_puts_the_card_on_the_named_end_of_the_main_deck(): void
    {
        foreach ([PlacementDestination::DeckTop, PlacementDestination::DeckBottom] as $end) {
            $game = $this->board();
            $this->stock($game, 0, ZoneId::MainDeck, 3);
            $card = new CardInstance('p0:hand:x', 'ogn-175-298', 0, 0, ZoneId::Hand);
            $game->player(0)->hand->add($card);

            $this->executor()->execute($game, 0, new CompiledEffect([
                new EffectStep(
                    ExecutableEffect::PlaceInZone,
                    targetInstanceId: 'p0:hand:x',
                    placement: new CardPlacement($end),
                ),
            ]));

            $deck = $game->player(0)->mainDeck->cards();
            self::assertCount(4, $deck, 'rule 124');
            self::assertSame([], $game->player(0)->hand->cards(), 'rule 108.7');
            self::assertSame(ZoneId::MainDeck, $card->zone());

            $position = $end === PlacementDestination::DeckTop ? 3 : 0;
            self::assertSame('p0:hand:x', $deck[$position]->instanceId, 'rule 108.2: ' . $end->value);
        }
    }

    /**
     * **355.9.a / 108.2.d — une carte DÉSIGNÉE au Trash repart en main.**
     *
     * C'est le geste des quatre « *return a … from your trash to your hand* », et il ne crie rien :
     * aucun événement de ce moteur ne nomme « une carte a changé de zone »
     * ({@see \App\Plugin\Riftbound\Game\Action\PlaceInZone} `#rien-nest-crie`).
     */
    public function test_a_placement_brings_a_designated_card_back_from_the_trash(): void
    {
        $game = $this->board();
        $card = new CardInstance('p0:trash:0', 'ogn-175-298', 0, 0, ZoneId::Trash);
        $game->player(0)->trash->add($card);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::PlaceInZone,
                targetInstanceId: 'p0:trash:0',
                placement: new CardPlacement(PlacementDestination::Hand),
            ),
        ]));

        self::assertSame([], $game->player(0)->trash->cards());
        self::assertSame(['p0:trash:0'], array_map(
            static fn (CardInstance $c): string => $c->instanceId,
            $game->player(0)->hand->cards(),
        ), 'rule 108.7');
        self::assertSame([], $game->drainEvents(), 'rule 124 : aucun cri ne nomme ce fait');
    }

    /**
     * **127.1 — la zone d'arrivée est celle du PROPRIÉTAIRE, jamais du contrôleur.**
     *
     * `Keeper's Verdict` prend une unité **ennemie** sur le Board et la fait poser par son
     * propriétaire sur SON Main Deck. Et la 186.1 s'applique au passage : un token qui atteint une
     * Non-Board Zone cesse d'exister, ce que le point de passage porte
     * ({@see \App\Plugin\Riftbound\Game\Action\ZoneTransfer}).
     */
    public function test_a_placement_sends_a_board_card_to_its_owners_deck(): void
    {
        $game = $this->board();
        $enemy = $this->onBoard($game, 1);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::PlaceInZone,
                targetInstanceId: $enemy->instanceId,
                placement: new CardPlacement(PlacementDestination::DeckTop),
            ),
        ]));

        self::assertSame([], $game->player(1)->base->cards(), 'rule 124');
        self::assertSame([], $game->player(0)->mainDeck->cards(), 'rule 127.1 : pas le deck du contrôleur');
        self::assertSame([$enemy->instanceId], array_map(
            static fn (CardInstance $c): string => $c->instanceId,
            $game->player(1)->mainDeck->cards(),
        ), 'rule 127.1');

        // 186.1 — un token y arrive puis cesse d'exister, et c'est le point de passage qui le porte.
        $token = new CardInstance('p1:token', 'ogn-175-298', 1, 1, ZoneId::Base, isToken: true);
        $game->player(1)->base->add($token);

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::PlaceInZone,
                targetInstanceId: 'p1:token',
                placement: new CardPlacement(PlacementDestination::DeckTop),
            ),
        ]));

        self::assertCount(1, $game->player(1)->mainDeck->cards(), 'rule 186.1 : le token n’y reste pas');
    }

    /**
     * **425.1.a.2 — « *put **it** in your trash* » lit le dessus du Main Deck.**
     *
     * Le pas ne porte aucune cible : la carte révélée n'a quitté aucune zone, donc « elle » se
     * relit là où le `reveal` l'a laissée ({@see CardPlacement} `#deux-facons-de-nommer-la-carte`).
     */
    public function test_a_placement_reads_the_revealed_card_from_the_top_of_the_deck(): void
    {
        $game = $this->board();
        $this->stock($game, 0, ZoneId::MainDeck, 3);
        $top = $game->player(0)->mainDeck->cards()[2];

        $this->executor()->execute($game, 0, new CompiledEffect([
            new EffectStep(
                ExecutableEffect::PlaceInZone,
                placement: new CardPlacement(PlacementDestination::Trash, fromTopOfMainDeck: true),
            ),
        ]));

        self::assertCount(2, $game->player(0)->mainDeck->cards(), 'rule 425.1.a.2');
        self::assertSame([$top->instanceId], array_map(
            static fn (CardInstance $c): string => $c->instanceId,
            $game->player(0)->trash->cards(),
        ), 'rule 108.2.d');
    }

    /** Une unité sur la Base d'un siège, la seule chose que ce moteur sache cibler. */
    private function onBoard(Boardgame $game, int $seat): CardInstance
    {
        $card = new CardInstance(sprintf('p%d:unit:0', $seat), 'ogn-175-298', $seat, $seat, ZoneId::Base);
        $game->player($seat)->base->add($card);

        return $card;
    }

    private function stock(Boardgame $game, int $seat, ZoneId $zone, int $count): void
    {
        $target = match ($zone) {
            ZoneId::MainDeck => $game->player($seat)->mainDeck,
            ZoneId::RuneDeck => $game->player($seat)->runeDeck,
            ZoneId::Trash => $game->player($seat)->trash,
            // 425.3.a (task-99) — la main d'un siège, pour la révélation et la carte qu'on y désigne.
            ZoneId::Hand => $game->player($seat)->hand,
            default => throw new \LogicException('zone non gérée par ce test'),
        };

        for ($i = 0; $i < $count; $i++) {
            $target->add(new CardInstance(
                sprintf('p%d:%s:%d', $seat, $zone->value, $i),
                'ogn-175-298',
                $seat,
                $seat,
                $zone,
            ));
        }
    }

    /**
     * 054.1 — le filtre que `PlayDestinations` pose depuis la task-132 ({@see \App\Plugin\Riftbound\Game\Play\PlayDestinations}
     * `#can-t-beats-can`). Il est monté ici comme le moteur le monte, à partir des mêmes
     * caractéristiques déclarées : aucun plateau de ce fichier ne porte de restriction, donc il
     * n'écarte rien — ce qu'il garantit est que les deux lectures restent les mêmes.
     */
    private static function playPermissions(PrintedCharacteristics $printed): PlayPermissions
    {
        return new PlayPermissions($printed, new PermissionGrants($printed), new PermissionRestrictions($printed));
    }

}
