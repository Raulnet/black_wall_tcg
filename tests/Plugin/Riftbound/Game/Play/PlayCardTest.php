<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\AddAbilities;
use App\Plugin\Riftbound\Game\Action\AddAbility;
use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Buff;
use App\Plugin\Riftbound\Game\Action\Burn;
use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Counter;
use App\Plugin\Riftbound\Game\Action\CreateToken;
use App\Plugin\Riftbound\Game\Action\Discard;
use App\Plugin\Riftbound\Game\Action\Disempower;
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
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainProcess;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Delayed\NoDelayedAbilities;
use App\Plugin\Riftbound\Game\Effect\CardPlacement;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\CreatedToken;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Effect\PoolRest;
use App\Plugin\Riftbound\Game\Effect\PoolSelection;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EntryState;
use App\Plugin\Riftbound\Game\Layers\FriendlyEntryState;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\ActivationPermission;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\BaseCostWaiver;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\EntryStateResolver;
use App\Plugin\Riftbound\Game\Play\LimitedPlay;
use App\Plugin\Riftbound\Game\Play\LimitedPlayCost;
use App\Plugin\Riftbound\Game\Play\LimitedPlayDestination;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayDestinations;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\TurnState;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Tests\Plugin\Riftbound\Game\Effect\DeclaredAffectedObjects;
/**
 * Le Process of Play (353) sur un plateau nu — les six étapes, et les quatre refus.
 *
 * **Ce que ce fichier tient et que le test HTTP ne peut pas tenir** : la 337.2, qui n'a pas de
 * trace observable de l'extérieur. Une unité résout *dès sa finalisation*, donc l'étape 2 de la
 * FEPR ne s'ouvre jamais, donc **personne ne reçoit Priority** — et c'est en regardant Priority
 * pendant le processus qu'on le prouve, pas en regardant l'état final, qui serait le même si une
 * fenêtre s'était ouverte et refermée.
 */
use PHPUnit\Framework\TestCase;

final class PlayCardTest extends TestCase
{
    private ?Cleanup $cleanup = null;

    /**
     * Rules 354 à 359 — le processus complet, dans l'ordre où le règlement le pose.
     */
    public function test_a_unit_leaves_the_hand_pays_and_enters_the_board_exhausted(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $item = $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertSame(TurnState::NeutralClosed, $game->turnState(), 'rule 354.1');
        self::assertTrue($item->isPending(), 'rule 354.2');
        self::assertSame('base', $item->choice('location'), 'rule 355.2');
        self::assertSame(0, $game->player(0)->hand->count(), 'rule 354 : la carte a quitté sa zone');
        self::assertNotNull($game->chain()->zone->find('p0:unit:0'), 'rule 328 : posée sur la Chain');

        $this->fillPool($game, 3);
        $card = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($card, 'rule 337.2 : une unité a fini de résoudre dans ce même pas');
        self::assertTrue($game->chainIsEmpty(), 'rules 337.2 / 340.1');
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 340.2');
        self::assertSame(ZoneId::Base, $card->zone(), 'rule 359.2.c');
        self::assertTrue($card->isExhausted(), 'rule 359.2.c : elle entre ÉPUISÉE');
        self::assertSame(4, $game->player(0)->base->count(), 'trois runes et l’unité');
        self::assertSame(0, $game->player(0)->energy(), 'rule 444.1');
    }

    /**
     * **337.2 — personne ne reçoit jamais Priority en jouant une unité.**
     *
     * C'est la mesure du verdict de découpe : la fenêtre d'opportunité est ce qui coupe un pas, et
     * il n'y en a pas ici. La 337.4 accorderait Priority au contrôleur du prochain item si l'étape
     * 2 s'ouvrait ; elle ne s'ouvre pas.
     */
    public function test_playing_a_unit_never_grants_priority_to_anyone(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        self::assertNull($game->priorityIndex(), 'rule 312.1.b : pendant la finalisation, personne');

        $this->fillPool($game, 3);
        $play->complete($game, 0, new CardCost(3, 0));

        // Chain vide + Main Phase : la 312.2.a rend Priority au Turn Player depuis la position,
        // ce qui n'est pas la même chose que l'avoir reçue par la 337.4.
        self::assertSame(0, $game->priorityIndex(), 'rule 312.2.a');
        self::assertSame(0, $game->chain()->passesInSequence(), 'rule 339.1 : personne n’a eu à passer');
    }

    /**
     * **430.2 — les capacités `[Add]` qui remplissent le Rune Pool ne posent rien sur la Chain.**
     *
     * La Chain porte un item : la carte jouée. Les trois runes activées pour la payer résolvent
     * immédiatement et hors Chain, et c'est la 430.2.b — les **sorts** qui ajoutent des ressources
     * — qui marque la frontière à ne pas franchir.
     *
     * **Elles sont activées ICI depuis la sous-tranche 5.1.3** et non plus dans `complete()`, qui
     * ne fait plus que retirer du pool (445.1) : c'est le joueur qui tape (445.2.c). Ce que le test
     * constate est inchangé, et c'est le point — le plateau ne sait pas dire par où une rune a été
     * activée.
     */
    public function test_the_add_abilities_that_pay_never_reach_the_chain(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertCount(1, $game->chain()->items(), 'rule 330.2');

        $this->fillPool($game, 3);
        $play->complete($game, 0, new CardCost(3, 0));

        self::assertSame([], $game->chain()->items());
        self::assertCount(
            3,
            array_filter($game->player(0)->base->cards(), static fn (CardInstance $c): bool => $c->isExhausted() && $c->cardId === 'fury-rune'),
            'rule 164.2.a : les trois runes ont bien payé',
        );
    }

    /**
     * **420.1.a — on ne joue que ce qu'on a dans l'UNE des deux zones d'origine.**
     *
     * Le code garde son nom et sa valeur (`not_in_hand`, un vocabulaire fermé que la table
     * `REFUSALS` d'`api.js` miroite), et c'est la **règle citée** qui bouge : la 354 dit d'où on
     * déplace la carte, la 420.1.a dit d'où on a le droit de la jouer, et c'est celle-ci qui
     * refuse.
     */
    public function test_a_card_that_is_in_neither_origin_is_refused(): void
    {
        $game = $this->board(runes: 3);

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:nowhere:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
        ));

        self::assertSame(RefusalCode::NotInHand->value, $refusal->refusalCode);
        self::assertSame('419.1.a', $refusal->rule);
    }

    /**
     * **420.1.a / 108.3.d — le Chosen Champion se joue depuis SA zone**, et l'item le dit.
     *
     * ```
     * 108.3.d. The Chosen Champion can be played from here as normal, following the rules of
     *          Playing a Card.
     * ```
     *
     * Rien du reste du Process of Play ne change — c'est le point de la sous-tranche : la carte va
     * sur la Chain (354), l'item est Pending (354.2), elle entre épuisée à la Location choisie
     * (359.2.c). Seule la zone qu'on vide diffère, et l'item la porte pour la reprise (358.5).
     */
    public function test_the_chosen_champion_is_played_from_its_own_zone(): void
    {
        $game = $this->board(runes: 3, hand: 0);
        $game->player(0)->championZone->add(
            new CardInstance('p0:champ:0', 'a-champion', 0, 0, ZoneId::ChampionZone),
        );

        $play = $this->playCard();
        $item = $play->begin($game, 0, 'p0:champ:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertSame(ZoneId::ChampionZone, $item->origin, 'rule 419.1.a : d’où elle est partie');
        self::assertSame(0, $game->player(0)->championZone->count(), 'rule 354 : elle a quitté sa zone');
        self::assertNotNull($game->chain()->zone->find('p0:champ:0'), 'rule 328');

        $this->fillPool($game, 3);
        $card = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($card);
        self::assertSame(ZoneId::Base, $card->zone(), 'rule 359.2.c : le même processus, à la lettre');
        self::assertTrue($card->isExhausted(), 'rule 359.2.c');
    }

    /**
     * **829.1.b — la TROISIÈME origine, et elle est CONDITIONNELLE.**
     *
     * ```
     * 420.1.a.  By default, a player can only Play cards from their hand or their Chosen Champion
     *           zone.
     * 829.1.b.  "You may play this from your trash for its flow cost. Then banish it."
     * ```
     *
     * Deux assertions, et la seconde est celle qui garde la zone sûre : la carte part bien du Trash
     * quand l'appelant l'ouvre, et l'item porte `alternateCost` — le champ dont dépendra sa sortie
     * de Chain, l'origine ne suffisant pas (trois familles jouent depuis le Trash, une seule
     * bannit).
     */
    public function test_a_flow_spell_is_played_from_the_trash_and_the_item_says_so(): void
    {
        $game = $this->board(runes: 3, hand: 0);
        $game->player(0)->trash->add(
            new CardInstance('p0:flow:0', 'a-flow-spell', 0, 0, ZoneId::Trash),
        );

        $item = $this->playCard()->begin(
            $game,
            0,
            'p0:flow:0',
            ChainItemKind::Spell,
            PlayLocation::base(),
            alternateCost: AlternatePlayCost::Flow,
            fromTrash: true,
        );

        self::assertSame(ZoneId::Trash, $item->origin, 'rule 419.1.a : d’où elle est partie');
        self::assertSame(AlternatePlayCost::Flow, $item->alternateCost, 'rule 829.1.c.1');
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 354 : elle a quitté sa zone');
        self::assertNotNull($game->chain()->zone->find('p0:flow:0'), 'rule 328');
    }

    /**
     * **420.1.a — et sans cette permission, la même carte est refusée par son PROPRE code.**
     *
     * `not_playable_from_trash` et non `not_in_hand`, parce que les deux ne demandent pas le même
     * travail : « *elle n'est nulle part où tu peux jouer* » est définitif, « *elle est au Trash* »
     * s'ouvre dès qu'un `[Flow]` ou un effet le permet ({@see RefusalCode} `#pas-le-meme-refus`).
     */
    public function test_a_trash_card_is_refused_when_nothing_opens_that_zone(): void
    {
        $game = $this->board(runes: 3, hand: 0);
        $game->player(0)->trash->add(
            new CardInstance('p0:flow:0', 'a-flow-spell', 0, 0, ZoneId::Trash),
        );

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:flow:0',
            ChainItemKind::Spell,
            PlayLocation::base(),
        ));

        self::assertSame(RefusalCode::NotPlayableFromTrash->value, $refusal->refusalCode);
        self::assertSame('419.1.a', $refusal->rule);
        self::assertSame(1, $game->player(0)->trash->count(), 'et elle n’a pas bougé');
    }

    /**
     * **829.1.b.1 — un sort joué pour son Flow est BANNI en quittant la Chain, pas mis au Trash.**
     *
     * ```
     * 359.3.d.   Place the card in the Trash of the owning player.
     * 829.1.b.1. ... it is banished instead.
     * ```
     *
     * C'est le remplacement retardé, posé au **seul** site où un sort résolu quitte la Chain
     * ({@see PlayCard} `#la-sortie`). Sans lui la carte retournerait au Trash, c'est-à-dire à la
     * zone d'où on venait de la jouer : elle serait rejouable à chaque tour, indéfiniment.
     */
    public function test_a_spell_played_for_its_flow_is_banished_when_it_leaves_the_chain(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $game->pushChainItem(new ChainItem(
            'p0:flow:0',
            0,
            ChainItemKind::Spell,
            origin: ZoneId::Trash,
            alternateCost: AlternatePlayCost::Flow,
        ));
        $game->chain()->zone->add(new CardInstance('p0:flow:0', 'a-flow-spell', 0, 0, ZoneId::Chain));

        $card = $this->playCard()->resolveTopItem($game, null);

        self::assertNotNull($card);
        self::assertSame(ZoneId::Banishment, $card->zone(), 'rule 829.1.b.1');
        self::assertNotNull($game->player(0)->banishment->find('p0:flow:0'));
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 359.3.d est REMPLACÉE');
    }

    /**
     * **359.3.d — et sans coût alternatif, le même site met la carte au Trash.**
     *
     * L'autre moitié du remplacement, et elle vaut d'être tenue : les 16 rejeux d'effet du corpus
     * jouent depuis le Trash **sans** bannir, donc lire `origin: trash` pour décider aurait envoyé
     * au Bannissement des cartes que rien n'y envoie.
     */
    public function test_a_spell_played_from_the_trash_without_flow_goes_back_to_the_trash(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Spell, origin: ZoneId::Trash));
        $game->chain()->zone->add(new CardInstance('p0:spell:0', 'a-spell', 0, 0, ZoneId::Chain));

        $card = $this->playCard()->resolveTopItem($game, null);

        self::assertNotNull($card);
        self::assertSame(ZoneId::Trash, $card->zone(), 'rule 359.3.d');
        self::assertSame(0, $game->player(0)->banishment->count());
    }

    /**
     * **358.5 — une REPRISE rend la carte au TRASH, avec ses runes.**
     *
     * Le défaut que cette task devait corriger en même temps : `originZone()` était **binaire** —
     * tout ce qui n'était pas la Champion Zone revenait en MAIN —, donc reprendre un sort joué
     * depuis le Trash l'aurait fait apparaître en main. Une carte de plus, sans une erreur.
     *
     * Et ce n'est **pas** la 829.1.b.1 : la 445.2.a défait un acte de jeu sur un item **Pending**,
     * donc la carte n'a jamais quitté la Chain « *after becoming a Finalized Chain Item* ».
     */
    public function test_withdrawing_a_flow_spell_returns_it_to_the_trash(): void
    {
        $game = $this->board(runes: 2, hand: 0);
        $game->player(0)->trash->add(
            new CardInstance('p0:flow:0', 'a-flow-spell', 0, 0, ZoneId::Trash),
        );

        $play = $this->playCard();
        $play->begin(
            $game,
            0,
            'p0:flow:0',
            ChainItemKind::Spell,
            PlayLocation::base(),
            alternateCost: AlternatePlayCost::Flow,
            fromTrash: true,
        );

        $withdrawn = $play->withdraw($game, 0, 'p0:flow:0');

        self::assertSame(ZoneId::Trash, $withdrawn->origin, 'rule 419.1.a : d’où elle venait');
        self::assertNotNull($game->player(0)->trash->find('p0:flow:0'));
        self::assertSame(ZoneId::Trash, $withdrawn->card->zone());
        self::assertSame(0, $game->player(0)->hand->count(), 'et surtout PAS dans la main');
        self::assertSame(0, $game->player(0)->banishment->count(), 'rule 829.1.b.1 ne s’applique pas');
    }

    /** 420.1.a — et une carte de la MAIN porte l'autre origine, jamais `null`. */
    public function test_a_card_played_from_hand_records_that_origin(): void
    {
        $game = $this->board(runes: 3);

        $item = $this->playCard()->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        self::assertSame(ZoneId::Hand, $item->origin);
    }

    /**
     * Rule 338.1.a.2 — en Closed State, seule une carte avec `[Reaction]` peut être jouée.
     *
     * Le second appel arrive alors que le premier item est encore Pending, c'est-à-dire exactement
     * la situation qu'un paiement en attente crée sur le chemin HTTP.
     */
    public function test_a_second_card_is_refused_while_the_state_is_closed(): void
    {
        $game = $this->board(runes: 3, hand: 2);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $refusal = $this->refusalOf(fn () => $play->begin(
            $game,
            0,
            'p0:unit:1',
            ChainItemKind::Permanent,
            PlayLocation::base(),
        ));

        self::assertSame(RefusalCode::NotAReaction->value, $refusal->refusalCode);
        self::assertSame('338.1.a.2', $refusal->rule);

        // …et une carte qui PORTE le keyword passe, ce qui est le sens de l'exception.
        $play->begin($game, 0, 'p0:unit:1', ChainItemKind::Permanent, PlayLocation::base(), isReaction: true);
        self::assertCount(2, $game->chain()->items());
    }

    /** Rule 355.2.a — un Battlefield que le siège ne contrôle pas n'est pas une Location valide. */
    public function test_a_battlefield_nobody_controls_is_not_a_legal_location(): void
    {
        $game = $this->board(runes: 3);

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::battlefield(0),
        ));

        self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode);
        self::assertSame('355.2.a', $refusal->rule);
        self::assertTrue($game->chainIsEmpty(), 'rule 358.5 : rien n’a bougé sur un refus');
    }

    /**
     * **Rule 355.2.a — l'autre moitié : un Battlefield que le siège CONTRÔLE est une Location
     * valide, et l'unité y entre pour de bon.**
     *
     * C'est le pendant positif du test au-dessus, et il n'était pas écrivable avant : le contrôle
     * d'un Battlefield ne s'obtient que par un Conquer (471.1) ou un Hold (471.2), donc jusqu'à la
     * task-06 le cas légal de la 355.2.a n'existait que sur le papier.
     *
     * **La garnison n'est pas décorative** : la 190.4.c retire le contrôle d'un Battlefield qu'aucune
     * Unit n'occupe, et `complete()` fait tourner un Cleanup (319.4) *avant* que la carte n'entre.
     * Sans elle, le siège perdrait le contrôle pendant son propre geste — c'est exactement le piège
     * que la task-06 avait nommé pour les fixtures.
     */
    public function test_a_battlefield_this_seat_controls_is_a_legal_location(): void
    {
        $game = $this->board(runes: 3);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->setController(0);
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:0', 'a-unit', 0, 0, ZoneId::Battlefield),
        );

        $play = $this->playCard();
        $item = $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::battlefield(0));

        self::assertSame('battlefield:0', $item->choice('location'), 'rule 355.2 : figé à l’étape 2');

        $this->fillPool($game, 3);
        $card = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($card);
        self::assertSame(ZoneId::Battlefield, $card->zone(), 'rule 141.1.a.1 : l’autre Location');
        self::assertTrue(
            $game->battlefieldAt(0)->units->contains('p0:unit:0'),
            'rule 359.2.c : elle entre LÀ où l’étape 2 l’a dit',
        );
        self::assertFalse(
            $game->player(0)->base->contains('p0:unit:0'),
            'et nulle part ailleurs — la Base n’est plus un défaut',
        );
        self::assertTrue($card->isExhausted(), 'rule 359.2.c : épuisée, comme à la Base');
        self::assertFalse(
            $game->battlefieldAt(0)->isContested(),
            'rule 190.3.a.1 : on ne conteste pas un Battlefield qu’on contrôle déjà',
        );
        self::assertSame(0, $game->battlefieldAt(0)->controllerIndex(), 'rule 190.4.a : le contrôle tient');
    }

    /**
     * **Rule 359.2.d — un Gear non-Unit entre PRÊT, et c'est l'autre alinéa de la même règle.**
     *
     * ```
     * 149.1.   Gear enter play Ready.
     * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
     * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
     * ```
     *
     * **Le test qui compte est la comparaison**, pas la valeur : le même `complete()`, sur le même
     * plateau, à un booléen près, fait entrer une unité épuisée et un gear prêt. C'est ce que la
     * 337.2 met dans une seule phrase (« *a Unit, Gear, or an ability that Adds* ») et que la 359.2
     * sépare en deux alinéas — donc un `ChainItemKind` commun et une propriété de la carte, exactement
     * ce que `ChainItemKind` `#permanent` avait annoncé pour la task-03.
     *
     * **La conséquence pratique n'est pas cosmétique** : son `[Equip]` (818.1.b) se paie en
     * l'épuisant, donc un Gear qui entrerait épuisé ne pourrait jamais équiper le tour où on le pose.
     */
    public function test_a_non_unit_gear_enters_ready_where_a_unit_enters_exhausted(): void
    {
        // Six runes : trois pour le gear, trois pour le témoin — le pool se vide en payant (445.1)
        // et une rune épuisée ne se retape pas (416.1).
        $game = $this->board(runes: 6);
        $game->player(0)->hand->add(new CardInstance('p0:gear:0', 'a-gear', 0, 0, ZoneId::Hand));

        // Les six runes sont tapées d'un coup : le pool porte 6 Energy et les deux poses y puisent
        // 3 chacune (445.1). Les taper en deux fois retomberait sur les mêmes runes, déjà épuisées.
        $this->fillPool($game, 6);

        $play = $this->playCard();
        $play->begin(
            $game,
            0,
            'p0:gear:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            isNonUnitGear: true,
        );
        $gear = $play->complete($game, 0, new CardCost(3, 0), isNonUnitGear: true);

        self::assertNotNull($gear);
        self::assertSame(ZoneId::Base, $gear->zone(), 'rule 359.2.d : à la Base du joueur');
        self::assertFalse($gear->isExhausted(), 'rule 149.1 / 359.2.d : il entre PRÊT');

        // Le témoin, sur le même plateau et par le même appel : sans lui, « il entre prêt » se
        // lirait aussi bien « ce moteur n'épuise plus rien ».
        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        $unit = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($unit);
        self::assertTrue($unit->isExhausted(), 'rule 359.2.c : une unité, elle, entre épuisée');
        self::assertFalse($gear->isExhausted(), 'et le gear est toujours prêt — 149.1 ne dépend de rien');
    }

    /**
     * **Rule 149.2 — un Gear ne se joue QU'À la Base, même à un Battlefield qu'on contrôle.**
     *
     * ```
     * 149.2. Gear can only be played to a player's Base unless an effect specifies otherwise.
     * ```
     *
     * **Le montage est celui du test de la 355.2.a positive**, et c'est tout l'intérêt : ce siège
     * contrôle bel et bien ce Battlefield, donc la 355.2.a l'accepterait. Deux refus qui portent le
     * même code (`IllegalLocation`) et deux règles différentes — le `rule` dit QUI refuse, et sans ce
     * garde-là un Gear entrerait à une Location que la 149.2 lui interdit *parce que* l'autre règle
     * est satisfaite.
     *
     * C'est le troisième garde de `assertLocation()` `#deux-gardes` : l'offre n'énumère que la Base
     * pour un Gear (`RiftboundPlayableCards` `#le-gear-a-change-de-cote`), donc il n'est atteignable
     * que par qui contourne la liste.
     */
    public function test_a_gear_cannot_be_played_to_a_battlefield_even_a_controlled_one(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->hand->add(new CardInstance('p0:gear:0', 'a-gear', 0, 0, ZoneId::Hand));
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->setController(0);
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:0', 'a-unit', 0, 0, ZoneId::Battlefield),
        );

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:gear:0',
            ChainItemKind::Permanent,
            PlayLocation::battlefield(0),
            isNonUnitGear: true,
        ));

        self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode);
        self::assertSame('149.2', $refusal->rule, 'la 149.2 refuse, et pas la 355.2.a qui accepterait');
        self::assertTrue($game->chainIsEmpty(), 'rule 358.5 : rien n’a bougé sur un refus');
        self::assertTrue($game->player(0)->hand->contains('p0:gear:0'), 'la carte est restée en main');
    }

    /**
     * Rule 358.2 — un Rune Pool qui ne couvre pas le coût est refusé **avant** d'y toucher
     * (`PlayCard` `#avant`).
     *
     * L'assertion qui compte est la dernière : les 2 Energy tapées sont encore là. Ce moteur ne sait
     * pas défaire un paiement à moitié fait, donc il vérifie d'abord — et depuis la sous-tranche
     * 5.1.3 il n'a même plus de rune à activer, seulement un pool à ne pas entamer (445.1).
     */
    public function test_a_pool_that_does_not_cover_the_cost_leaves_the_board_untouched(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();
        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        $this->fillPool($game, 2);

        $refusal = $this->refusalOf(fn () => $play->complete($game, 0, new CardCost(3, 0)));

        self::assertSame(RefusalCode::CostNotPayable->value, $refusal->refusalCode);
        self::assertSame('358.2', $refusal->rule);
        self::assertSame(2, $game->player(0)->energy(), 'rule 444.1 : le pool n’a pas été entamé');
        self::assertCount(2, array_filter(
            $game->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->isExhausted(),
        ), 'et aucune TROISIÈME rune n’a été épuisée par le refus');
    }

    /**
     * <a id="419-4-a"></a>
     * **420.4.a — un PERMANENT crie à sa pose, parce qu'il résout à sa finalisation** (337.2).
     *
     * ```
     * 420.4.a. Any such triggered abilities trigger when the act of playing the card has been
     *          completed by THE RESOLUTION of the card.
     * 337.2.   If, after finalizing the Chain Item, that item is a Unit, Gear, or an ability that
     *          Adds resources, it resolves immediately.
     * ```
     *
     * Les deux règles se rencontrent ici : « la résolution » et « la pose » sont le **même** instant
     * pour un permanent, donc le cri n'a pas bougé pour lui — ce que la task-72 a **mesuré** plutôt
     * que promis, la remesure CPU contre CPU ne bougeant d'aucune graine.
     *
     * Il porte les trois choses que le détecteur compare : le fait, le siège, et **la carte**. Sans
     * la troisième, « when you play me » et « when you play a card » seraient le même déclenchement.
     */
    public function test_playing_a_permanent_emits_what_it_played_and_for_whom(): void
    {
        $game = $this->board(runes: 3);

        $this->playCard()->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $events = $game->drainEvents();
        self::assertCount(1, $events);
        self::assertSame(GameEvent::CardPlayed, $events[0]->event);
        self::assertSame(0, $events[0]->seatIndex);
        self::assertSame('p0:unit:0', $events[0]->sourceInstanceId, 'rule 383.4.a : à QUOI c’est arrivé');
    }

    /**
     * **420.4.a — un SORT ne crie RIEN à sa pose**, et c'est ce qui rend la 426.1.b gratuite.
     *
     * ```
     * 420.4.a.1. If a game effect prevents the resolution of the card—for example, because the card
     *            was countered—abilities that trigger on playing cards will not trigger.
     * 426.1.b.   A card that is Countered is not considered to have been played for abilities that
     *            trigger on cards being played.
     * ```
     *
     * La preuve est **négative et suffisante** : un sort contré n'atteint jamais la résolution, donc
     * si rien ne part à la pose, rien ne part du tout. C'est l'écart que la task-72 a corrigé — le
     * commentaire d'origine revendiquait l'inverse (« *un sort contré aura bel et bien été joué* »),
     * et la 420.4.a.1 dit exactement le contraire.
     */
    public function test_playing_a_spell_emits_nothing_until_it_resolves(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->hand->add(new CardInstance('p0:spell:0', 'a-spell', 0, 0, ZoneId::Hand));
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:spell:0', ChainItemKind::Spell, PlayLocation::base());

        $atPlay = $game->drainEvents();
        self::assertSame([], $atPlay, 'rule 419.4.a : rien n’est encore « joué »');

        $game->topChainItem()?->finalize();
        $play->resolveTopItem($game, null);

        $events = $game->drainEvents();
        self::assertCount(1, $events, 'rule 419.4.a : « completed by the resolution »');
        self::assertSame(GameEvent::CardPlayed, $events[0]->event);
        self::assertSame('p0:spell:0', $events[0]->sourceInstanceId);
    }

    /**
     * **337.2 — « *that item* resolves immediately », et pas le plus récent.**
     *
     * <a id="au-dessus"></a>
     * Le cas qui l'a rendu observable : la 445 arrête le pas entre `begin()` et `complete()` quand
     * plusieurs paiements couvrent le coût, et un déclenchement détecté pendant cette pause se pose
     * **au-dessus** de la carte qui attend encore. `resolve()` (340.1, LIFO) aurait alors retiré la
     * capacité en croyant retirer l'unité — sans qu'une seule ligne ne plante, l'unité arrivant
     * quand même sur le plateau et la capacité disparaissant en silence.
     *
     * Le test le prouve en construisant exactement cette Chain à la main.
     */
    public function test_a_unit_resolves_itself_even_with_a_triggered_ability_stacked_on_top(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        // 383.3 — la capacité détectée pendant que la carte attend son paiement.
        $ability = new ChainItem('p0:autre', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $game->pushChainItem($ability);

        $this->fillPool($game, 3);
        $card = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($card);
        self::assertSame(ZoneId::Base, $card->zone(), 'rule 359.2.c : l’unité est bien entrée');
        self::assertSame(
            [$ability],
            $game->chain()->items(),
            'rule 337.2 : c’est l’UNITÉ qui a quitté la Chain, pas la capacité posée au-dessus',
        );
    }

    /**
     * **383.3 / 401 — une capacité résout sans qu'aucune carte ne bouge.**
     *
     * `resolveTopItem()` rend `null` : sa source est restée là où elle était, et rien n'est parti
     * au Trash. Un appelant qui attendrait une carte irait la chercher là où elle n'est pas.
     */
    public function test_resolving_a_triggered_ability_moves_no_card_at_all(): void
    {
        $game = $this->board(runes: 3);
        $item = new ChainItem('p0:unit:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 1);
        $game->pushChainItem($item);

        // 420.1.a — une capacité n'a aucune origine parce qu'aucune carte n'a quitté de zone
        // (`ChainItem` `#origin`) : `null` est une information, pas une absence.
        self::assertNull($item->origin, 'rule 400 : la source ne bouge pas, donc elle ne vient de nulle part');

        $card = $this->playCard()->resolveTopItem($game, null);

        self::assertNull($card, 'rule 383.3 : la source ne change pas de zone');
        self::assertTrue($game->chainIsEmpty(), 'rule 340.1');
        self::assertSame(0, $game->player(0)->trash->count(), 'rule 359.3.d ne s’applique pas à une capacité');
        self::assertSame(1, $game->player(0)->hand->count(), 'la carte source n’a pas bougé non plus');
    }

    /**
     * **420.3 / 423.1.a — la première résolution de ce moteur qui s'ARRÊTE pour demander.**
     *
     * Le cycle complet en trois temps, et c'est le contrat de la tranche 7b :
     *
     * 1. `resolveTopItem()` exécute ce qui précède, **suspend** sur l'instruction de défausse, et
     *    laisse l'item sur la Chain — rien n'est parti au Trash, l'état reste Closed ;
     * 2. `discard()` désigne une carte, une seule, et le compte descend (423.5) ;
     * 3. `resumeResolution()` rejoue **la suite** et la résolution s'achève.
     *
     * L'assertion qui compte est la dernière : la pioche du rang 2 a lieu **une** fois. Un moteur
     * qui reprendrait au rang de la question la reposerait, un moteur qui reprendrait au rang zéro
     * repiocherait la première.
     */
    public function test_a_resolution_stops_for_a_discard_then_resumes_where_it_left_off(): void
    {
        $game = $this->board(runes: 0, hand: 2);
        $this->stockDeck($game, 4);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(ExecutableEffect::Draw, 1),
            new EffectStep(ExecutableEffect::Discard, 1),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);

        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect), 'la résolution ne va pas au bout');

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended, 'rule 422.1.a : le plateau porte la question');
        self::assertSame('p0:spell:0', $suspended->instanceId);
        self::assertSame(1, $suspended->stepIndex, 'le rang de l’instruction qui demande');
        self::assertSame(1, $suspended->remaining, 'rule 422.5 : « Discard 1 »');
        self::assertFalse($game->chainIsEmpty(), 'rule 336 : l’item est toujours là, l’état reste Closed');
        self::assertSame(3, $game->player(0)->hand->count(), '2 en main + la pioche du rang 0');

        $play->discard($game, 0, 'p0:unit:0');

        self::assertSame(1, $game->player(0)->trash->count(), 'rule 422.1 : elle est au Trash');
        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'plus rien à désigner');

        $play->resumeResolution($game, $effect);

        self::assertNull($game->suspendedResolution(), 'la résolution est finie');
        self::assertTrue($game->chainIsEmpty(), 'rule 340.1 : l’item a quitté la Chain');
        self::assertSame(3, $game->player(0)->hand->count(), '3 - 1 défaussée + 1 piochée au rang 2');
    }

    /**
     * **423.4 — une main vide n'arrête RIEN**, et l'instruction est simplement ignorée.
     *
     * « *If instructed to discard more cards than they have in their hand, further discard
     * instructions are ignored.* » La conséquence pratique est celle dont tout le reste dépend :
     * une attente `choice` a **toujours** au moins une candidate, parce qu'une main vide ne suspend
     * pas. Sans ce bornage, la partie s'arrêterait sur une question sans réponse.
     */
    public function test_an_empty_hand_ignores_the_discard_and_the_resolution_runs_on(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $this->playCard()->resolveTopItem($game, new CompiledEffect([
            new EffectStep(ExecutableEffect::Discard, 2),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]));

        self::assertNull($game->suspendedResolution(), 'rule 422.4 : rien à demander');
        self::assertTrue($game->chainIsEmpty(), 'la résolution est allée jusqu’au bout');
        self::assertSame(1, $game->player(0)->hand->count(), 'la pioche du rang suivant a eu lieu');
    }

    /**
     * **423.4 / 423.5 — « Discard 2 » avec une seule carte en main ne demande qu'UNE fois.**
     *
     * Le bornage est fait au moment où la question se pose et pas en la reposant : le compte dû est
     * `min(X, taille de la main)`. Le vérifier ici est ce qui garde vraie l'invariant du poseur de
     * question, et c'est aussi la seule façon de lire la 423.4 sans compter les cartes deux fois.
     */
    public function test_a_discard_of_two_with_one_card_in_hand_asks_once(): void
    {
        $game = $this->board(runes: 0, hand: 1);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $this->playCard()->resolveTopItem($game, new CompiledEffect([
            new EffectStep(ExecutableEffect::Discard, 2),
        ]));

        self::assertSame(1, $game->suspendedResolution()?->remaining, 'rule 422.4 : autant que possible');
    }

    /**
     * **423.1.a — c'est le contrôleur de l'item qui choisit, et personne d'autre.**
     *
     * « *The player who is **performing the action*** ». Le contrôle est doublé côté session, et il
     * est ici parce qu'une liste peut être contournée là où une règle ne le peut pas.
     */
    public function test_only_the_controller_of_the_resolving_item_may_discard(): void
    {
        $game = $this->board(runes: 0, hand: 1);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));
        $this->playCard()->resolveTopItem($game, new CompiledEffect([
            new EffectStep(ExecutableEffect::Discard, 1),
        ]));

        $refusal = $this->refusalOf(fn () => $this->playCard()->discard($game, 1, 'p0:unit:0'));

        self::assertSame('422.1.a', $refusal->rule);
        self::assertSame(RefusalCode::NotYourSeat->value, $refusal->refusalCode);
    }

    /** 423.1.a — répondre quand rien n'attend est un refus, pas un no-op. */
    public function test_discarding_with_no_suspended_resolution_is_refused(): void
    {
        $game = $this->board(runes: 0, hand: 1);

        $refusal = $this->refusalOf(fn () => $this->playCard()->discard($game, 0, 'p0:unit:0'));

        self::assertSame('422.1.a', $refusal->rule);
        self::assertSame(RefusalCode::NobodyIsAwaited->value, $refusal->refusalCode);
    }

    /** Le Main Deck d'où les pioches de ces tests viennent. */
    /**
     * **437.1 — le cycle d'une PRÉDICTION, en trois temps comme celui d'une défausse.**
     *
     * ```
     * 437.1.   … looking at a single card from the top of the Main Deck and choosing whether or
     *          not to Recycle it.
     * 417.1.   … takes one or more cards from a specific zone and then puts it on the bottom of
     *          the corresponding deck.
     * ```
     *
     * Ce que ce test mesure et que celui de la 423.1.a ne peut pas : la carte recyclée part au
     * **FOND** du deck, donc le dessus se referme tout seul et la question suivante porte sur la
     * carte d'en dessous — c'est ce qui permet de ne rien stocker
     * (`RiftboundPredictChoice` `#rien-nest-stocke`).
     */
    public function test_a_resolution_stops_for_a_predict_then_recycles_to_the_bottom(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(ExecutableEffect::Predict, 2),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);

        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect), 'la résolution ne va pas au bout');

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended, 'rule 436.1 : le plateau porte la question');
        self::assertSame(0, $suspended->stepIndex);
        self::assertSame(2, $suspended->remaining, 'rule 436.3.a : « Predict 2 »');
        self::assertSame(
            SuspensionStage::Predict,
            $suspended->stage,
            'schéma 1.31 : c’est l’arrêt qui dit de QUELLE zone la question parle',
        );

        // Le dessus est la DERNIÈRE carte de la zone (`Draw::fromMainDeck()`).
        $play->recyclePredicted($game, 0, 'p0:deck:3');

        self::assertSame(4, $game->player(0)->mainDeck->count(), 'rule 416 : elle reste dans le deck');
        self::assertSame(
            'p0:deck:3',
            $game->player(0)->mainDeck->cards()[0]->instanceId,
            'rule 416.1 : au FOND, donc le dessus s’est refermé',
        );
        self::assertSame(1, $game->suspendedResolution()?->remaining, 'rule 422.5, lue pour la 436');

        // 437.1.a — « *any number of them* » : le reste est gardé, et la question se referme.
        $play->keepPredicted($game, 0);

        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'rule 436.1.a');

        $play->resumeResolution($game, $effect);

        self::assertNull($game->suspendedResolution(), 'la résolution est finie');
        self::assertSame(1, $game->player(0)->hand->count(), 'la pioche du rang 1 a lieu UNE fois');
    }

    /**
     * <a id="regarder-puis-prendre"></a>
     * **425.4.a / 383.3.a.3 / 437.1 — « *look at the top N, you may reveal one from among them and
     * draw it, then recycle the rest* », de bout en bout** (task-99 T2).
     *
     * Le chemin ENTIER en deux pas et **deux arrêts déjà écrits**, sans qu'aucun champ de
     * `Boardgame` ne bouge (⚖️ n°2 et n°3, options A) :
     *
     * 1. la résolution s'arrête sur le « you may » (`ResolutionCost`, la 383.3.a.3) ;
     * 2. **accepter n'exécute rien** : ça REMPLACE l'arrêt par celui de la 437.1, au même rang —
     *    ce qui a été décidé est *oui*, ce qui reste est *laquelle* ;
     * 3. désigner révèle (425.1.a.1) puis pioche (414.1) ;
     * 4. la reprise recycle le RESTE, un de moins parce qu'une carte est partie.
     */
    public function test_accepting_a_look_and_take_asks_which_card_then_draws_it(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 5);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Reveal,
                3,
                optional: true,
                amongRequirement: new TargetRequirement(['unit']),
            ),
            new EffectStep(ExecutableEffect::Recycle, 3),
        ]);

        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect), 'la résolution ne va pas au bout');
        self::assertSame(
            SuspensionStage::ResolutionCost,
            $game->suspendedResolution()?->stage,
            'rule 383.3.a.3 : le « you may » se décide EN résolution',
        );

        // 383.3.a.3 — accepter, sans coût : ce n'est pas un paiement, c'est un *oui*.
        $play->acceptResolutionCost($game, 0, $effect, [], null);

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Predict, $suspended->stage, 'rule 436.1 : LAQUELLE ?');
        self::assertSame(0, $suspended->stepIndex, 'le MÊME rang : rien n’a été exécuté');
        self::assertSame(1, $suspended->remaining, 'une carte, une fois');

        // Le dessus est la DERNIÈRE carte de la zone.
        $taken = $play->takeRevealed($game, 0, 'p0:deck:3');

        self::assertSame('p0:deck:3', $taken->instanceId);
        self::assertSame(1, $game->player(0)->hand->count(), 'rule 413.1 : elle est en MAIN');
        self::assertTrue($game->suspendedResolution()?->isAnswered());

        $play->resumeResolution($game, $effect, [1 => $taken->instanceId]);

        self::assertNull($game->suspendedResolution(), 'la résolution est finie');
        self::assertSame(4, $game->player(0)->mainDeck->count(), 'une carte est partie en main');
        self::assertSame(
            ['p0:deck:0', 'p0:deck:1'],
            [
                $game->player(0)->mainDeck->cards()[2]->instanceId,
                $game->player(0)->mainDeck->cards()[3]->instanceId,
            ],
            'DEUX cartes recyclées et non trois : « le reste » en compte une de moins',
        );
    }

    /**
     * <a id="tuer-puis-debloquer"></a>
     * **355.12 / 383.3.a.3 / 429 — « *you may kill a gear. If you do, buff me* », de bout en bout**
     * (task-117 T1, `Adaptatron` ogn-056-298).
     *
     * La cible a été choisie à l'étape 2 avec les autres (355.12) : elle vit dans la table figée que
     * la résolution reçoit, au RANG de la porte. Ce qui reste est le seul oui/non de la 383.3.a.3,
     * et **accepter tue puis exécute le `then`** — dans cet ordre, parce que « *If you do* » n'est
     * vrai qu'une fois le coût payé.
     */
    public function test_accepting_a_designating_cost_kills_the_chosen_object_then_runs_the_then(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $gear = new CardInstance('p1:gear:0', 'a-gear', 1, 1, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($gear);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(
                new CostGatedInstruction(null, [new EffectStep(ExecutableEffect::Draw, 1)], ExecutableEffect::Kill),
                requirement: new TargetRequirement(['gear']),
            ),
        ]);

        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect, [0 => 'p1:gear:0']), 'la résolution s’arrête');
        self::assertSame(
            SuspensionStage::ResolutionCost,
            $game->suspendedResolution()?->stage,
            'rule 383.3.a.3 : seul le oui/non reste à décider',
        );

        // 355.12 — aucun coût n'est servi : l'objet est une CIBLE, pas un paiement du Rune Pool.
        $play->acceptResolutionCost($game, 0, $effect, [0 => 'p1:gear:0'], null);

        self::assertSame(
            ZoneId::Trash,
            $game->findCard('p1:gear:0')?->zone(),
            'rule 428.1.a.1 : le gear désigné est mort',
        );
        self::assertSame(1, $game->player(0)->hand->count(), 'rule 383.3.a.3 : le `then` a suivi');
        self::assertTrue($game->suspendedResolution()?->isAnswered());
    }

    /**
     * <a id="le-composite-paie-ses-deux-colonnes"></a>
     * **356.7 / 357.2 — accepter un coût COMPOSÉ paie ses DEUX colonnes** (task-126, `Mistfall`
     * ogn-152-298 : « *you may pay [Body] and exhaust this to ready it* »).
     *
     * ```
     * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
     * 357.1. In total, pay the combined Energy cost (if any) and Power cost (if any).
     * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
     * ```
     *
     * Le Power sort du Rune Pool (445.1), la SOURCE s'épuise (415.4), et le `then` s'exécute — dans
     * cet ordre, parce que « *If you do* » n'est vrai qu'une fois le coût payé.
     */
    public function test_accepting_a_composite_cost_pays_the_pool_and_exhausts_the_source(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->player(0)->addPower('body');
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);
        $game->pushChainItem(new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $cost = new ActivationCosts(new CardCost(0, 1, ['body']), [ActivationCost::Exhaust]);
        $effect = new CompiledEffect([
            new EffectStep(new CostGatedInstruction($cost, [new EffectStep(ExecutableEffect::Draw, 1)])),
        ]);

        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect, []), 'la résolution s’arrête');
        self::assertSame(SuspensionStage::ResolutionCost, $game->suspendedResolution()?->stage);

        $play->acceptResolutionCost($game, 0, $effect, [], $cost);

        self::assertSame([], array_filter($game->player(0)->powerPool()), 'rule 444.1 : le Power est parti');
        self::assertTrue($source->isExhausted(), 'rule 414.4 : la source a payé avec elle-même');
        self::assertSame(1, $game->player(0)->hand->count(), 'rule 383.3.a.3 : le `then` a suivi');
    }

    /**
     * **415.4 — une source DÉJÀ épuisée ne peut pas payer une seconde fois**, donc le geste est
     * refusé par la RÈGLE même si l'offre le portait (`assertNonStandardCostsPayable()`).
     */
    public function test_a_composite_cost_is_refused_when_the_source_is_already_exhausted(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->player(0)->addPower('body');
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $source->setExhausted(true);
        $game->player(0)->base->add($source);
        $game->pushChainItem(new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $cost = new ActivationCosts(new CardCost(0, 1, ['body']), [ActivationCost::Exhaust]);
        $effect = new CompiledEffect([
            new EffectStep(new CostGatedInstruction($cost, [new EffectStep(ExecutableEffect::Draw, 1)])),
        ]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect, []);

        $this->expectException(TurnRuleViolationException::class);
        $play->acceptResolutionCost($game, 0, $effect, [], $cost);
    }

    /**
     * **135.2.e.5 / 163.2.b — QUATRE `[A]` se paient de N'IMPORTE QUELLE couleur** (task-126,
     * `Power Nexus` sfd-214-221).
     *
     * `CardCost::coveredBy()` est le lecteur unique de cette arithmétique : la part qui nomme un
     * domaine se sert d'abord, et le `anyPower` prend ce qui reste **sans regarder laquelle**.
     * Trois Power ne couvrent pas quatre `[A]`, et le refus vient de la règle.
     */
    public function test_four_any_power_are_paid_from_any_colour_and_refused_when_short(): void
    {
        $cost = new ActivationCosts(new CardCost(0, 0, [], 4));
        $effect = new CompiledEffect([
            new EffectStep(new CostGatedInstruction($cost, [new EffectStep(ExecutableEffect::Draw, 1)])),
        ]);

        $short = $this->nexusBoard(3);
        $play = $this->playCard();
        $play->resolveTopItem($short, $effect, []);

        try {
            $play->acceptResolutionCost($short, 0, $effect, [], $cost);
            self::fail('rule 358.2 : trois Power ne couvrent pas quatre [A]');
        } catch (TurnRuleViolationException) {
            self::assertSame(3, array_sum($short->player(0)->powerPool()), 'rien n’a été dépensé');
        }

        $enough = $this->nexusBoard(4);
        $play->resolveTopItem($enough, $effect, []);
        $play->acceptResolutionCost($enough, 0, $effect, [], $cost);

        self::assertSame(0, array_sum($enough->player(0)->powerPool()), 'rule 444.1 : les quatre sont partis');
        self::assertSame(1, $enough->player(0)->hand->count(), 'rule 383.3.a.3 : le `then` a suivi');
    }

    /**
     * Un plateau à `$power` Power répartis sur trois colonnes — deux domaines de la 163.2.a et
     * l'universel de la 163.2.b —, pour que « n'importe quelle couleur » soit vraiment éprouvé.
     */
    private function nexusBoard(int $power): Boardgame
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);

        foreach (array_slice(['fury', 'body', AddAbility::UNIVERSAL_POWER, 'mind'], 0, $power) as $column) {
            $game->player(0)->addPower((string) $column);
        }

        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $game->pushChainItem(new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        return $game;
    }

    /**
     * **355.12 / 456 — une composante qui DÉSIGNE et une part de ressources, sur le même pas**
     * (task-126, `Emperor's Dais` sfd-207-221).
     *
     * L'Energy quitte le Rune Pool, l'unité désignée rentre en main de son propriétaire, puis le
     * `then` s'exécute. **Le nœud que la grammaire nomme `recall` est un `Return`** — voir
     * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#deux-familles-et-un-nom-qui-ment`.
     */
    public function test_accepting_a_composite_cost_that_designates_pays_then_returns_the_object(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->player(0)->setEnergy(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:unit:0', 'a-unit', 0, 0, ZoneId::Battlefield));
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $game->pushChainItem(new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $cost = new ActivationCosts(new CardCost(1, 0));
        $effect = new CompiledEffect([
            new EffectStep(
                new CostGatedInstruction($cost, [new EffectStep(ExecutableEffect::Draw, 1)], ExecutableEffect::Return),
                requirement: new TargetRequirement(['unit']),
            ),
        ]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect, [0 => 'p0:unit:0']);
        $play->acceptResolutionCost($game, 0, $effect, [0 => 'p0:unit:0'], $cost);

        self::assertSame(0, $game->player(0)->energy(), 'rule 444.1 : l’Energy est partie');
        self::assertSame(
            ZoneId::Hand,
            $game->findCard('p0:unit:0')?->zone(),
            'rule 454 : l’unité désignée est rentrée en main',
        );
        // Le `then` a tiré une carte, et l'unité retournée en est une seconde.
        self::assertSame(2, $game->player(0)->hand->count(), 'rule 383.3.a.3 : le `then` a suivi');
    }

    /**
     * **359.3.e.6 — décliner ne tue rien et ne débloque rien**, et la carte finit quand même de
     * résoudre : c'est ce qui sépare cet arrêt du coût de BASE, dont le refus retire la capacité
     * (383.3.a.2).
     */
    public function test_declining_a_designating_cost_kills_nothing_and_skips_the_then(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(new CardInstance('p1:gear:0', 'a-gear', 1, 1, ZoneId::Battlefield));
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(
                new CostGatedInstruction(null, [new EffectStep(ExecutableEffect::Draw, 1)], ExecutableEffect::Kill),
                requirement: new TargetRequirement(['gear']),
            ),
        ]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect, [0 => 'p1:gear:0']);
        $play->declineResolutionCost($game, 0);
        $play->resumeResolution($game, $effect, [0 => 'p1:gear:0']);

        self::assertTrue($game->findCard('p1:gear:0')?->zone()->isOnBoard(), 'rien n’est mort');
        self::assertSame(0, $game->player(0)->hand->count(), 'rule 359.3.e.6 : le pas est ignoré');
        self::assertNull($game->suspendedResolution(), 'la résolution est finie');
    }

    /**
     * **359.3.e.5 / 359.3.e.6 — une cible partie entre l'étape 2 et ce rang rend l'instruction
     * IGNORÉE** : accepter ne tue rien et ne débloque rien, ce qui est exactement ce que décliner
     * aurait fait. Le coût n'a pas pu être payé, donc « *If you do* » est faux.
     */
    public function test_accepting_a_designating_cost_whose_target_left_the_board_does_nothing(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(
                new CostGatedInstruction(null, [new EffectStep(ExecutableEffect::Draw, 1)], ExecutableEffect::Kill),
                requirement: new TargetRequirement(['gear']),
            ),
        ]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect, [0 => 'p1:gear:gone']);
        $play->acceptResolutionCost($game, 0, $effect, [0 => 'p1:gear:gone'], null);

        self::assertSame(0, $game->player(0)->hand->count(), 'rule 359.3.e.6 : rien n’a été débloqué');
    }

    /**
     * **Décliner recycle TOUT ce qu'on a regardé** : « *Then recycle the rest* » est une phrase de
     * plus et non la suite du « you may » — la 359.3.e.6 ne saute que l'instruction déclinée.
     */
    public function test_declining_a_look_and_take_recycles_everything_that_was_looked_at(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 5);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Reveal,
                3,
                optional: true,
                amongRequirement: new TargetRequirement(['unit']),
            ),
            new EffectStep(ExecutableEffect::Recycle, 3),
        ]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect);
        $play->declineResolutionCost($game, 0);
        $play->resumeResolution($game, $effect);

        self::assertSame(0, $game->player(0)->hand->count(), 'rien n’a été pioché');
        self::assertSame(5, $game->player(0)->mainDeck->count(), 'rule 416.1 : tout reste au deck');
        self::assertSame(
            'p0:deck:0',
            $game->player(0)->mainDeck->cards()[3]->instanceId,
            'TROIS cartes sont passées dessous : le fond d’avant est remonté de trois',
        );
    }

    /**
     * **437.1 / 337.1 — seul le contrôleur de l'item qui résout prédit**, la garde de `discard()`
     * doublée pour la seconde zone privée : une liste peut être contournée, une règle non.
     */
    public function test_only_the_controller_of_the_resolving_item_may_predict(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 2);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $play = $this->playCard();
        $play->resolveTopItem($game, new CompiledEffect([new EffectStep(ExecutableEffect::Predict, 1)]));

        $refusal = $this->refusalOf(fn () => $play->recyclePredicted($game, 1, 'p0:deck:1'));
        self::assertSame('436.1', $refusal->rule);
        self::assertSame(RefusalCode::NotYourSeat->value, $refusal->refusalCode);

        $refusal = $this->refusalOf(fn () => $play->keepPredicted($game, 1));
        self::assertSame('436.1', $refusal->rule);
    }

    /**
     * <a id="accepter-puis-nommer-la-case"></a>
     * **383.3.a.3 / 451.1 — « *you may move an enemy unit here … to a different battlefield* », de
     * bout en bout** (task-125 T1, `Imposing Challenger` unl-105-219).
     *
     * Le pas pose DEUX questions au même rang, l'une après l'autre (⚖️ n°1, option A) : le oui/non
     * d'abord ({@see SuspensionStage::ResolutionCost}), puis la case
     * ({@see SuspensionStage::Location}) — le geste que la task-88 a écrit pour un `play`, repris
     * pour un Move. Ce que le test tient en plus est la BORNE : « *a different battlefield* »
     * retire la Base de ce que la 448.1 offre, donc l'offre ne porte que des Battlefields.
     */
    public function test_accepting_an_optional_move_then_asks_which_battlefield(): void
    {
        $game = $this->boardWithTwoBattlefields();
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p1:garrison:0', 'a-unit', 1, 1, ZoneId::Battlefield),
        );
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->optionalMoveStep()]);
        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect, [0 => 'p1:garrison:0']));
        self::assertSame(
            SuspensionStage::ResolutionCost,
            $game->suspendedResolution()?->stage,
            'rule 383.3.a.3 : le oui/non EN PREMIER',
        );

        $play->acceptResolutionCost($game, 0, $effect, [0 => 'p1:garrison:0'], null);

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Location, $suspended->stage, 'rule 449.1 : OÙ ?');
        self::assertSame(0, $suspended->stepIndex, 'le MÊME rang : rien n’a bougé');
        self::assertNotNull(
            $game->battlefieldAt(0)->units->find('p1:garrison:0'),
            'rien n’est déplacé tant qu’on demande',
        );

        // 355.10.b — la carte borne les réponses : la Base n'en est pas une.
        $offered = array_map(
            static fn (PlayLocation $l): string => $l->id(),
            $this->effectsOf($play)->destinationsForStep($game, $effect, 0, [0 => 'p1:garrison:0'], 'p0:spell:0', 0),
        );
        self::assertSame(['battlefield:1'], $offered, '« *a different battlefield* » : ni la Base ni l’origine');

        $play->moveToLocation($game, 0, $effect, [0 => 'p1:garrison:0'], PlayLocation::battlefield(1));

        self::assertNotNull($game->battlefieldAt(1)->units->find('p1:garrison:0'), '446.1 — elle a bougé');
        self::assertSame(0, $game->battlefieldAt(0)->units->count());
    }

    /**
     * **359.3.e.6 — décliner saute le pas, et la case n'est JAMAIS demandée** (task-125 T1).
     *
     * C'est ce qui distingue cet arrêt de celui d'un coût de base : décliner ne retire rien
     * (383.3.a.2) et la résolution finit son texte — ici il n'y a rien après, donc le témoin est
     * qu'aucune question ne s'ouvre et que l'unité n'a pas bougé.
     */
    public function test_declining_an_optional_move_never_asks_for_a_location(): void
    {
        $game = $this->boardWithTwoBattlefields();
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p1:garrison:0', 'a-unit', 1, 1, ZoneId::Battlefield),
        );
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->optionalMoveStep()]);
        $play = $this->playCard();

        $play->resolveTopItem($game, $effect, [0 => 'p1:garrison:0']);
        $play->declineResolutionCost($game, 0);

        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'rule 359.3.e.6');

        $play->resumeResolution($game, $effect, [0 => 'p1:garrison:0']);

        self::assertNull($game->suspendedResolution(), 'aucune case n’a été demandée');
        self::assertNotNull($game->battlefieldAt(0)->units->find('p1:garrison:0'), 'elle n’a pas bougé');
    }

    /**
     * **359.3.f.1 — « *move an enemy unit to that battlefield* » ne demande RIEN** (task-125 T1,
     * `Irresistible Faefolk` unl-112-219).
     *
     * ⚖️ n°2, option A : la destination est une LECTURE et jamais une question. « Le lieu où la
     * source vient d'arriver » et « la Location de la source » sont le même lieu lu au même
     * instant, donc accepter EXÉCUTE — un seul arrêt, pas deux.
     */
    public function test_a_derived_destination_moves_without_asking(): void
    {
        $game = $this->boardWithTwoBattlefields();
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p1:garrison:0', 'a-unit', 1, 1, ZoneId::Battlefield),
        );
        // La source est arrivée au SECOND Battlefield : c'est « *that battlefield* ».
        $game->battlefieldAt(1)->units->add(
            new CardInstance('p0:spell:0', 'a-unit', 0, 0, ZoneId::Battlefield),
        );
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Move,
                requirement: new TargetRequirement(['unit'], TargetController::Enemy),
                optional: true,
                derivesLocationFromSource: true,
            ),
        ]);
        $play = $this->playCard();

        $play->resolveTopItem($game, $effect, [0 => 'p1:garrison:0']);
        $play->acceptResolutionCost($game, 0, $effect, [0 => 'p1:garrison:0'], null);

        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'aucune seconde question');
        self::assertNotNull(
            $game->battlefieldAt(1)->units->find('p1:garrison:0'),
            '359.3.f.1 — elle rejoint le lieu de la source',
        );
    }

    /**
     * **466.2.c — « *When you defend at a battlefield, you may move me there* »** (task-125 T1,
     * `Loyal Pup` sfd-126-221).
     *
     * La TROISIÈME destination dérivée, et la seule que ni la source ni la cible ne portent : elle
     * se relit du Showdown COURANT ({@see EffectExecutor} `#la-ou-lon-defend`), encore ouvert quand
     * la déclenchée résout.
     */
    public function test_moving_there_reads_the_open_showdown(): void
    {
        $game = $this->boardWithTwoBattlefields();
        $game->player(0)->base->add(new CardInstance('p0:pup:0', 'a-unit', 0, 0, ZoneId::Base));
        $game->beginShowdown(new Showdown(battlefieldIndex: 1, step: null, attackerIndex: 1, defenderIndex: 0));
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Move,
                targetInstanceId: 'p0:pup:0',
                optional: true,
                movesToDefendedBattlefield: true,
            ),
        ]);
        $play = $this->playCard();

        $play->resolveTopItem($game, $effect, []);
        $play->acceptResolutionCost($game, 0, $effect, [], null);

        self::assertNotNull(
            $game->battlefieldAt(1)->units->find('p0:pup:0'),
            '464.2.c — elle arrive là où l’on défend',
        );
        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'aucune case n’a été demandée');
    }

    /**
     * **359.3.e.6 — plus aucun Showdown, donc plus de « *there* »** : l'instruction est ignorée
     * plutôt que de choisir un lieu à la place de la carte.
     */
    public function test_moving_there_without_a_showdown_is_ignored(): void
    {
        $game = $this->boardWithTwoBattlefields();
        $game->player(0)->base->add(new CardInstance('p0:pup:0', 'a-unit', 0, 0, ZoneId::Base));
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Move,
                targetInstanceId: 'p0:pup:0',
                optional: true,
                movesToDefendedBattlefield: true,
            ),
        ]);
        $play = $this->playCard();

        $play->resolveTopItem($game, $effect, []);
        $play->acceptResolutionCost($game, 0, $effect, [], null);

        self::assertNotNull($game->player(0)->base->find('p0:pup:0'), '359.3.e.6 — elle n’a pas bougé');
    }

    /** 448.1 — deux cases visables, ce qu'un Move par effet demande pour poser une question. */
    private function boardWithTwoBattlefields(): Boardgame
    {
        $game = $this->board(runes: 0, hand: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);

        return $game;
    }

    /** 383.3.a.3 / 451.1 / 355.10.b — la forme d'`Imposing Challenger`, sans son plafond de Might. */
    private function optionalMoveStep(): EffectStep
    {
        return new EffectStep(
            ExecutableEffect::Move,
            requirement: new TargetRequirement(['unit'], TargetController::Enemy),
            choosesLocation: true,
            optional: true,
            destinationIsBattlefield: true,
        );
    }

    /**
     * **425 / 420.3 — « *Reveal the top 2. You may play one. Then recycle the rest.* »**, le geste
     * entier sur UN rang (task-136).
     *
     * Le lot est PUBLIC (425.1), donc les deux cartes sont présentées avant que la question se
     * pose ; la carte désignée est jouée par le Process of Play (420.3) et l'autre part au fond du
     * deck (417).
     */
    public function test_a_revealed_pool_asks_which_card_then_plays_it(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->poolStep(PoolRest::Recycle)]);
        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect), 'la résolution s’arrête au lot');

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Predict, $suspended->stage, 'rule 436.1 : LAQUELLE ?');
        self::assertSame(0, $suspended->stepIndex, 'le MÊME rang : rien n’a été exécuté');
        self::assertSame(1, $suspended->remaining, 'rule 355.13 : une carte, une fois');

        // 425.1 — présentées « *to all players* » avant la question, et pas après.
        self::assertSame(
            [['p0:deck:3', 'p0:deck:2']],
            array_map(
                static fn (EmittedEvent $event): array => $event->participantInstanceIds,
                array_values(array_filter(
                    $game->pendingEvents(),
                    static fn (EmittedEvent $event): bool => $event->event === GameEvent::Reveal,
                )),
            ),
            'rule 424.1 : les DEUX cartes du lot, le dessus d’abord',
        );

        $item = $game->topChainItem();
        self::assertNotNull($item);
        self::assertFalse($play->takeFromPool($game, 0, $item, $effect, [], 'p0:deck:3'));

        self::assertTrue($game->player(0)->base->contains('p0:deck:3'), 'rule 419.3 : elle est JOUÉE');
        self::assertSame(3, $game->player(0)->mainDeck->count(), 'une carte est sortie du deck');
        self::assertSame(
            'p0:deck:2',
            $game->player(0)->mainDeck->cards()[0]->instanceId,
            'rule 416 : « le reste » est au FOND, et c’est UNE carte et non deux',
        );
    }

    /**
     * <a id="promising-future"></a>
     * **437.1 / 420.3 / 303.2.a — « *Each player looks at the top N, chooses one, then recycles the
     * rest. Starting with the next player, each player plays those cards, ignoring Energy costs.* »**
     * (`Promising Future`, task-150, ⚖️ n°1 option A).
     *
     * Deux questions au MÊME rang — le Turn Player d'abord, puis l'autre siège, chacun sur SON deck —,
     * puis deux jeux au rang suivant, en partant du joueur SUIVANT : le siège 1 pose sa carte avant
     * le siège 0. L'Energy est ignorée (356.1.b.1), le Power reste dû et chacun le paie de SON pool.
     */
    public function test_each_player_keeps_a_card_then_plays_it_starting_with_the_next_player(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        for ($i = 0; $i < 4; $i++) {
            $game->player(1)->mainDeck->add(new CardInstance(sprintf('p1:deck:%d', $i), 'a-unit', 1, 1, ZoneId::MainDeck));
        }
        $game->player(0)->addPower('fury');
        $game->player(1)->addPower('fury');
        $this->pushResolvingAbility($game);

        $limited = new LimitedPlay(new LimitedPlayCost(BaseCostWaiver::Energy), byOwner: true, fromPool: true);
        $effect = new CompiledEffect([
            new EffectStep(
                ExecutableEffect::Play,
                play: $limited,
                byEachSeat: true,
                fromPool: new PoolSelection(2, false, false, PoolRest::Recycle, holdsForLater: true),
            ),
            new EffectStep(ExecutableEffect::Play, boundToStep: 0, play: $limited, byEachSeat: true, startsWithNextPlayer: true),
        ]);
        $play = $this->playCard();

        self::assertNull($play->resolveTopItem($game, $effect));
        self::assertSame(0, $game->suspendedResolution()?->seatIndex, '303.2.a — le Turn Player regarde d’abord');

        $item = $game->topChainItem();
        self::assertNotNull($item);
        self::assertTrue($play->takeFromPool($game, 0, $item, $effect, [], 'p0:deck:2'), 'la question passe à l’autre siège');
        self::assertSame(1, $game->suspendedResolution()->seatIndex, 'le même rang, l’autre siège, SON deck');
        self::assertSame('p0:deck:2', $game->player(0)->mainDeck->cards()[3]->instanceId, 'la carte gardée reste au dessus');
        self::assertSame('p0:deck:3', $game->player(0)->mainDeck->cards()[0]->instanceId, '416 — le reste au fond');

        self::assertFalse($play->takeFromPool($game, 1, $item, $effect, [], 'p1:deck:3'));
        $play->resumeResolution($game, $effect);

        self::assertTrue($game->player(0)->base->contains('p0:deck:2'), '419.3 — le siège 0 a joué SA carte');
        self::assertTrue($game->player(1)->base->contains('p1:deck:3'), '419.3 — le siège 1 a joué SA carte');
        self::assertSame(0, $game->player(0)->powerAvailable('fury'), '356.1.b.1 — l’Energy est ignorée, le Power est payé');
        self::assertSame(0, $game->player(1)->powerAvailable('fury'));
        self::assertSame(
            ['p1:deck:3', 'p0:deck:2'],
            array_values(array_map(
                static fn (EmittedEvent $event): ?string => $event->sourceInstanceId,
                array_filter($game->pendingEvents(), static fn (EmittedEvent $event): bool => $event->event === GameEvent::CardPlayed),
            )),
            '« *Starting with the next player* » — le siège 1 joue avant le contrôleur',
        );
    }

    /**
     * **355.13 / 437.1.a — « aucune » est une réponse**, et tout le lot est alors recyclé.
     */
    public function test_taking_nothing_from_a_pool_recycles_all_of_it(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->poolStep(PoolRest::Recycle)]);
        $play = $this->playCard();
        $play->resolveTopItem($game, $effect);

        $item = $game->topChainItem();
        self::assertNotNull($item);
        self::assertFalse($play->takeFromPool($game, 0, $item, $effect, [], null));

        self::assertSame(4, $game->player(0)->mainDeck->count(), 'rien n’a quitté le deck');
        // 417.5 — deux cartes recyclées ensemble partent au fond dans un ordre ALÉATOIRE, donc ce
        // qui se mesure est l'ensemble et jamais la suite.
        self::assertEqualsCanonicalizing(
            ['p0:deck:3', 'p0:deck:2'],
            [
                $game->player(0)->mainDeck->cards()[0]->instanceId,
                $game->player(0)->mainDeck->cards()[1]->instanceId,
            ],
            'rule 416 : LES DEUX sont au fond',
        );
        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'la question est refermée');
    }

    /**
     * **414.1 — « *Draw any you did not play this way* »** (`Void Rush`, sfd-188-221) : le reste
     * n'est pas recyclé, il est PIOCHÉ.
     */
    public function test_a_pool_whose_rest_is_drawn_puts_it_in_hand(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->poolStep(PoolRest::Draw)]);
        $play = $this->playCard();
        $play->resolveTopItem($game, $effect);

        $item = $game->topChainItem();
        self::assertNotNull($item);
        $play->takeFromPool($game, 0, $item, $effect, [], 'p0:deck:3');

        self::assertTrue($game->player(0)->base->contains('p0:deck:3'), 'rule 419.3 : celle-là est jouée');
        self::assertTrue($game->player(0)->hand->contains('p0:deck:2'), 'rule 413.1 : l’autre est PIOCHÉE');
        self::assertSame(2, $game->player(0)->mainDeck->count());
    }

    /**
     * **124 / 108.2.a — « *Look at the top 3. Put 1 into your hand and recycle the rest.* »**
     * (`Stacked Deck`, ogn-183-298) : un regard PRIVÉ, aucune révélation, et rien à décliner.
     */
    public function test_a_looked_at_pool_reveals_nothing_and_puts_the_card_in_hand(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 5);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([new EffectStep(
            ExecutableEffect::PlaceInZone,
            placement: new CardPlacement(PlacementDestination::Hand),
            fromPool: new PoolSelection(3, false, false, PoolRest::Recycle),
        )]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect);

        self::assertSame([], array_values(array_filter(
            $game->pendingEvents(),
            static fn (EmittedEvent $event): bool => $event->event === GameEvent::Reveal,
        )), 'rule 108.2.a : REGARDER ne présente rien');

        $item = $game->topChainItem();
        self::assertNotNull($item);
        $play->takeFromPool($game, 0, $item, $effect, [], 'p0:deck:3');

        self::assertTrue($game->player(0)->hand->contains('p0:deck:3'), 'rule 124 : elle est en MAIN');
        self::assertSame(4, $game->player(0)->mainDeck->count());
        self::assertEqualsCanonicalizing(
            ['p0:deck:4', 'p0:deck:2'],
            [
                $game->player(0)->mainDeck->cards()[0]->instanceId,
                $game->player(0)->mainDeck->cards()[1]->instanceId,
            ],
            'rule 416 : les DEUX autres cartes du lot, et pas une quatrième',
        );
    }

    /**
     * **359.3.f.1 — « *you may play it here* »** (`Rek'Sai`) : la case est celle de la SOURCE, donc
     * aucune question de Location ne se pose.
     */
    public function test_a_pool_play_here_lands_at_the_source_location(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 3);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->setController(0);
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p0:reksai', 'a-unit', 0, 0, ZoneId::Battlefield),
        );
        $source = new ChainItem('p0:reksai', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $source->finalize();
        $game->pushChainItem($source);

        $effect = new CompiledEffect([new EffectStep(
            ExecutableEffect::Play,
            play: new LimitedPlay(
                new LimitedPlayCost(BaseCostWaiver::All),
                LimitedPlayDestination::SourceLocation,
                fromPool: true,
            ),
            fromPool: new PoolSelection(2, true, true, PoolRest::Recycle),
        )]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect);

        $item = $game->topChainItem();
        self::assertNotNull($item);
        self::assertFalse(
            $play->takeFromPool($game, 0, $item, $effect, [], 'p0:deck:2'),
            'rule 355.10.d.2 : une seule case, donc aucune question',
        );

        self::assertTrue(
            $game->battlefieldAt(0)->units->contains('p0:deck:2'),
            'rule 359.3.f.1 : elle entre LÀ où la source se trouve',
        );
    }

    /**
     * **124 / 355.13 — « aucune » est REFUSÉE quand l'instruction n'est pas un « you may ».**
     *
     * `Stacked Deck` écrit « *Put 1 into your hand* » : l'offre ne porte aucun `keep`, et la garde
     * double la liste — une liste peut être contournée, une règle non.
     */
    public function test_taking_nothing_is_refused_when_the_pool_is_not_optional(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 4);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([new EffectStep(
            ExecutableEffect::PlaceInZone,
            placement: new CardPlacement(PlacementDestination::Hand),
            fromPool: new PoolSelection(2, false, false, PoolRest::Recycle),
        )]);

        $play = $this->playCard();
        $play->resolveTopItem($game, $effect);

        $item = $game->topChainItem();
        self::assertNotNull($item);

        $this->expectException(TurnRuleViolationException::class);
        $play->takeFromPool($game, 0, $item, $effect, [], null);
    }

    /**
     * **337.2 / 359.3 — un SORT du lot n'est pas offert**, et le moteur offre moins que la carte.
     */
    public function test_a_spell_in_the_pool_is_never_a_candidate(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $game->player(0)->mainDeck->add(new CardInstance('p0:deck:0', 'a-unit', 0, 0, ZoneId::MainDeck));
        $game->player(0)->mainDeck->add(new CardInstance('p0:deck:1', 'a-spell', 0, 0, ZoneId::MainDeck));
        $game->player(0)->mainDeck->add(new CardInstance('p0:deck:2', 'a-spell', 0, 0, ZoneId::MainDeck));

        $candidates = new PoolCandidates($this->playedCards());
        $step = $this->poolStep(PoolRest::Recycle);

        self::assertSame(
            [],
            $candidates->forStep($game, 0, $step),
            'rule 359.3 : un sort *lingers*, donc il n’est pas offert',
        );

        // 420.3.c — « *nothing happens and resolution continues* », et « *the rest* » reste dû.
        $this->pushResolvingAbility($game);
        $play = $this->playCard();
        $play->resolveTopItem($game, new CompiledEffect([$step]));

        self::assertNull($game->suspendedResolution(), 'aucune question ne s’ouvre');
        self::assertEqualsCanonicalizing(
            ['p0:deck:2', 'p0:deck:1'],
            [
                $game->player(0)->mainDeck->cards()[0]->instanceId,
                $game->player(0)->mainDeck->cards()[1]->instanceId,
            ],
            'rule 416 : le lot ENTIER est recyclé quand même',
        );
    }

    /**
     * 425 / 420.3 — un pas qui désigne dans un lot de DEUX cartes révélées, joué sans payer
     * (356.1.b) : ce que ces scénarios mesurent est la question et le geste, jamais le prix.
     */
    private function poolStep(PoolRest $rest): EffectStep
    {
        return new EffectStep(
            ExecutableEffect::Play,
            play: new LimitedPlay(new LimitedPlayCost(BaseCostWaiver::All), fromPool: true),
            fromPool: new PoolSelection(2, true, true, $rest),
        );
    }

    /**
     * L'exécuteur que ce `PlayCard` porte — le **lecteur unique** des destinations
     * ({@see EffectExecutor} `#ou-ce-pas-peut-envoyer`), interrogé ici pour vérifier ce que l'offre
     * porte sans en écrire une seconde.
     */
    private function effectsOf(PlayCard $play): EffectExecutor
    {
        $effects = (new \ReflectionProperty(PlayCard::class, 'effects'))->getValue($play);

        self::assertInstanceOf(EffectExecutor::class, $effects);

        return $effects;
    }

    private function stockDeck(Boardgame $game, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $game->player(0)->mainDeck->add(
                new CardInstance(sprintf('p0:deck:%d', $i), 'a-unit', 0, 0, ZoneId::MainDeck),
            );
        }
    }

    /**
     * **164.2.a / 445.2.c — le test tape ses runes**, ce que `complete()` faisait à sa place jusqu'à
     * la sous-tranche 5.1.3 de la task-19.
     *
     * Le chemin est celui d'un joueur (`AddAbilities`), sur la **même** instance de `Cleanup` que
     * `playCard()` : la garde de la 322.1 vit sur l'objet (`Cleanup::$running`), donc deux instances
     * feraient tourner deux boucles imbriquées.
     */
    private function fillPool(Boardgame $game, int $count, int $seatIndex = 0): void
    {
        $adds = new AddAbilities($this->cleanup());

        foreach ($game->player($seatIndex)->base->cards() as $card) {
            if ($count === 0) {
                break;
            }

            // 164.2.a — seules les runes se tapent ; une unité posée à la Base n'en est pas une, et
            // le test qui pose une source de passive à la Base la trouverait sinon en premier.
            if (!str_contains($card->instanceId, ':rune:')) {
                continue;
            }

            $adds->exhaust($game, $seatIndex, $card->instanceId, AddAbility::ruleGrantedRuneEnergy());
            --$count;
        }
    }

    private function refusalOf(callable $act): TurnRuleViolationException
    {
        try {
            $act();
        } catch (TurnRuleViolationException $refusal) {
            return $refusal;
        }

        self::fail('This was expected to be refused by a rule.');
    }

    /**
     * <a id="jouer-par-effet"></a>
     * **420.3 + 356.1.b.2 — « *Play a unit from your trash, ignoring its Energy cost* ».**
     *
     * `The Harrowing` (ogn-198-298) au corpus, et son rappel dit le reste : « *(You must still pay
     * its Power cost.)* ». Trois faits en un pas, et chacun est une règle distincte — la carte
     * quitte le Trash (420.1.a, la troisième origine), le prix est celui de la 356.1 et pas de
     * l'imprimé, et l'unité entre **épuisée** à la Base (359.2.c) parce que la 337.2 la fait
     * résoudre dès sa finalisation.
     */
    public function test_an_effect_plays_a_unit_from_the_trash_ignoring_its_energy_cost(): void
    {
        $game = $this->board(runes: 1, hand: 0);
        $game->player(0)->trash->add(new CardInstance('p0:dead:0', 'a-unit', 0, 0, ZoneId::Trash));
        $game->player(0)->addPower('fury');
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->playStep(BaseCostWaiver::Energy)]);

        $this->playCard()->resolveTopItem($game, $effect, [0 => 'p0:dead:0']);

        self::assertSame(0, $game->player(0)->trash->count(), '419.1.a — elle a quitté le Trash');
        self::assertNull($game->suspendedResolution(), 'une seule case : rien à demander');

        $entered = $game->player(0)->base->find('p0:dead:0');
        self::assertNotNull($entered, '355.2.a — elle entre à la Base');
        self::assertTrue($entered->isExhausted(), '359.2.c — une unité entre épuisée');
        self::assertSame(0, $game->player(0)->energy(), '356.1.b.2 — aucune Energy n’était due');
        self::assertSame([], array_filter($game->player(0)->powerPool()), '357.1 — le Power, lui, est payé');
    }

    /**
     * **358.2 / 420.3.c — un pool qui ne couvre pas ne joue RIEN, et la résolution continue.**
     *
     * Le refus est un **silence** et jamais une exception : lever ici ferait échouer le geste du
     * siège qui résout un texte qu'il n'a pas écrit ({@see PlayCard} `#le-paiement`). Le témoin est
     * l'instruction suivante, qui doit s'exécuter quand même.
     */
    public function test_a_play_the_pool_cannot_pay_leaves_the_card_in_the_trash(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 2);
        $game->player(0)->trash->add(new CardInstance('p0:dead:0', 'a-unit', 0, 0, ZoneId::Trash));
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            $this->playStep(BaseCostWaiver::Energy),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);

        $this->playCard()->resolveTopItem($game, $effect, [0 => 'p0:dead:0']);

        self::assertSame(1, $game->player(0)->trash->count(), '358.2 — rien n’a bougé');
        self::assertSame(1, $game->player(0)->hand->count(), '419.3.c — « *resolution continues* »');
    }

    /**
     * **355.2.a — deux cases, donc une QUESTION** : l'arrêt de la 451.1 avec un second énumérateur.
     *
     * C'est le ⚖️ n°2 (option A) : le contrôleur nomme la Location, la réponse fait le geste, et
     * `resumeResolution()` repart au rang suivant. Le même `SuspensionStage::Location` que la
     * task-73 a écrit, donc le navigateur, la politique CPU et le journal n'ont rien appris de neuf.
     */
    public function test_two_locations_ask_the_controller_before_the_card_enters(): void
    {
        $game = $this->boardWithAGarrison();
        // 190.4 — le contrôle est un état que le Cleanup pose ; le scénario le déclare, comme les
        // tests d'Ambush juste au-dessus.
        $game->battlefieldAt(0)->setController(0);
        $game->player(0)->trash->add(new CardInstance('p0:dead:0', 'a-unit', 0, 0, ZoneId::Trash));
        $game->player(0)->addPower('fury');
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([$this->playStep(BaseCostWaiver::Energy)]);
        $play = $this->playCard();

        $play->resolveTopItem($game, $effect, [0 => 'p0:dead:0']);

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended, '449.1 — le plateau porte la question');
        self::assertTrue($suspended->stage->asksForALocation());
        self::assertSame(1, $game->player(0)->trash->count(), 'rien n’est joué tant qu’on demande');

        $play->moveToLocation($game, 0, $effect, [0 => 'p0:dead:0'], PlayLocation::battlefield(0));

        self::assertNotNull(
            $game->battlefieldAt(0)->units->find('p0:dead:0'),
            '355.2.a — elle entre à la case nommée',
        );
        self::assertSame(0, $game->player(0)->trash->count());
    }

    /**
     * <a id="un-token-ici"></a>
     * **359.3.f.1 / 440.2.c — « *play a 1 [M] Recruit token **here*** » : la case de la SOURCE.**
     *
     * `Faithful Manufactor` (ogn-211-298) et les cinq autres nœuds `here` du corpus. Rien n'est
     * demandé — c'est le ⚖️ n°1 (option A) : la carte a écrit où, donc la 355.10.d.2 n'a même pas à
     * se poser, et l'exécution relit la Location de la source **au moment du pas** (`EffectExecutor`
     * `#ici-est-la-case`).
     */
    public function test_a_token_created_here_lands_at_the_source_location(): void
    {
        $game = $this->boardWithAGarrison();
        // La source de la capacité EST l'unité en garnison : « here » n'a de référent que là.
        $item = new ChainItem('p0:garrison:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $item->finalize();
        $game->pushChainItem($item);

        $effect = new CompiledEffect([$this->createTokenStep(fromSource: true)]);

        $this->playCard()->resolveTopItem($game, $effect, []);

        self::assertNull($game->suspendedResolution(), '359.3.f.1 — aucune question');
        self::assertSame(2, $game->battlefieldAt(0)->units->count(), '439.2.c — la garnison plus le token');
        self::assertSame(3, $game->player(0)->base->count(), 'les trois runes seules : rien à la Base');
    }

    /**
     * **359.3.e.6 — une source qui n'est à aucun Battlefield fait IGNORER l'instruction.**
     *
     * L'autre moitié du ⚖️ n°1, et la seule lecture sûre : `PlayLocation` ne sait nommer que « la
     * Base » sans dire DE QUI (355.2.a), donc y poser d'office appliquerait PLUS que la carte. Une
     * source morte entre le déclenchement et la résolution (808.1.d) y tombe pareil.
     */
    public function test_a_token_created_here_by_a_source_off_the_board_is_ignored(): void
    {
        $game = $this->boardWithAGarrison();
        // `p0:spell:0` n'est à aucune Location du Board — la 448.1 n'a rien à lire.
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([
            $this->createTokenStep(fromSource: true),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);
        $this->stockDeck($game, 2);

        $this->playCard()->resolveTopItem($game, $effect, []);

        self::assertSame(1, $game->battlefieldAt(0)->units->count(), 'la garnison seule');
        self::assertSame(3, $game->player(0)->base->count(), 'les trois runes, et rien de plus');
        self::assertSame(2, $game->player(0)->hand->count(), '359.3.e.6 — la suite s’exécute');
    }

    /**
     * **355.10.d.2 — une seule case ne se demande PAS**, et c'est ici qu'elle a son occupant.
     *
     * Un contrôleur sans Battlefield contrôlé n'a que sa Base (355.2.a), donc les quatre tokens de
     * `Recruit the Vanguard` (ogs-015-024) sont posés sans qu'aucune question ne s'ouvre. C'est ce
     * qui distingue ce geste d'un Move, dont la question a toujours deux réponses en Duel.
     */
    public function test_four_tokens_with_no_controlled_battlefield_land_at_base_without_a_question(): void
    {
        $game = $this->boardWithAGarrison();
        $this->pushResolvingAbility($game);

        // 135.2.b — un `repeat` de quatre est QUATRE instructions (task-82), donc quatre pas.
        $effect = new CompiledEffect(array_fill(0, 4, $this->createTokenStep(fromSource: false)));

        $this->playCard()->resolveTopItem($game, $effect, []);

        self::assertNull($game->suspendedResolution(), '355.10.d.2 — rien à demander');
        self::assertSame(7, $game->player(0)->base->count(), 'trois runes plus quatre Recruit');
        self::assertTrue($game->chainIsEmpty(), '340.1 — la résolution est allée au bout');
    }

    /**
     * **440.2.b.1 / ⚖️ n°3 — N tokens sont N QUESTIONS, une par pas déroulé.**
     *
     * « *You may play them to different locations* » (`Vanguard Armory`, sfd-168-221) est la lettre
     * de la règle, et elle est **gratuite** : la task-82 déroule un `repeat` en N pas à la
     * compilation, donc chacun repasse par l'arrêt avec son propre rang et sa propre réponse.
     *
     * Le témoin est que les deux réponses **ne sont pas la même case** — le premier token va au
     * Battlefield, le second à la Base — ce qu'une question unique pour les deux n'aurait pas pu
     * exprimer.
     */
    public function test_each_created_token_asks_for_its_own_location(): void
    {
        $game = $this->boardWithAGarrison();
        $game->battlefieldAt(0)->setController(0);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect(array_fill(0, 2, $this->createTokenStep(fromSource: false)));
        $play = $this->playCard();

        $play->resolveTopItem($game, $effect, []);

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended, '439.2.b.1 — le plateau porte la question');
        self::assertTrue($suspended->stage->asksForALocation());
        self::assertSame(0, $suspended->stepIndex, 'le rang du PREMIER token');

        $play->moveToLocation($game, 0, $effect, [], PlayLocation::battlefield(0));
        self::assertSame(2, $game->battlefieldAt(0)->units->count(), 'la garnison plus le token');

        $play->resumeResolution($game, $effect, []);

        $second = $game->suspendedResolution();
        self::assertNotNull($second, 'le SECOND token pose sa propre question');
        self::assertSame(1, $second->stepIndex);

        $play->moveToLocation($game, 0, $effect, [], PlayLocation::base());
        self::assertSame(4, $game->player(0)->base->count(), 'trois runes plus un Recruit');

        $play->resumeResolution($game, $effect, []);
        self::assertNull($game->suspendedResolution(), 'plus rien à demander');
        self::assertTrue($game->chainIsEmpty());
    }

    /** 440.3 — un Recruit 1 [M], la forme des huit nœuds à destination choisie du corpus. */
    private function createTokenStep(bool $fromSource): EffectStep
    {
        return new EffectStep(
            ExecutableEffect::CreateObject,
            token: new CreatedToken('a-token', entersReady: false),
            choosesLocation: !$fromSource,
            derivesLocationFromSource: $fromSource,
        );
    }

    /**
     * **420.3.c — « *If there are no eligible cards to Play … nothing happens* ».**
     *
     * Ici la carte désignée a quitté sa zone entre la finalisation et ce rang, ce que la 340.1 rend
     * possible en théorie et qu'un scénario monte à la main : le silence est la réponse, jamais une
     * exception.
     */
    public function test_a_play_with_no_card_left_does_nothing_and_the_resolution_continues(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $this->stockDeck($game, 2);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        $effect = new CompiledEffect([
            $this->playStep(BaseCostWaiver::All),
            new EffectStep(ExecutableEffect::Draw, 1),
        ]);

        $this->playCard()->resolveTopItem($game, $effect, []);

        self::assertSame(1, $game->player(0)->hand->count(), '419.3.c — la résolution continue');
        self::assertTrue($game->chainIsEmpty(), '340.1 — et elle va jusqu’au bout');
    }

    /**
     * <a id="bannir-puis-rejouer"></a>
     * **428 + 420.3 + 412.1 — « *Banish a unit, then ITS OWNER plays it to the same location* ».**
     *
     * `Temporal Breach` (ven-066-166), et c'est le scénario le plus dense de ce fichier parce que
     * les trois faits qu'il vérifie viennent de trois règles qui ne se recouvrent pas :
     *
     * - la carte passe par le **Bannissement** (428.2) et non par le Trash (428.2.a/b), donc la
     *   QUATRIÈME origine de `PlayCard::fromOrigin()` est ouverte par le pas lié ;
     * - le siège qui joue est le **PROPRIÉTAIRE** (412.1), ici l'adversaire du contrôleur de la
     *   résolution — l'unité rentre donc sous SON contrôle (359.2) ;
     * - la case est celle d'**avant** le Banish (448.1), lue sur l'instance parce que la 124 a fait
     *   de la carte un nouvel objet.
     */
    public function test_a_banished_unit_is_replayed_by_its_owner_to_the_same_location(): void
    {
        $game = $this->boardWithAGarrison();
        $game->battlefieldAt(0)->setController(1);
        $victim = new CardInstance('p1:unit:0', 'a-unit', 1, 1, ZoneId::Battlefield);
        $game->battlefieldAt(0)->units->add($victim);
        $this->pushResolvingAbility($game);

        $effect = new CompiledEffect([
            new EffectStep(ExecutableEffect::Banish, targetInstanceId: 'p1:unit:0'),
            $this->replayStep(),
        ]);

        $this->playCard()->resolveTopItem($game, $effect, [0 => 'p1:unit:0']);

        self::assertSame(0, $game->player(1)->banishment->count(), '419.1.a — elle a quitté le Bannissement');
        self::assertSame(0, $game->player(1)->trash->count(), '427.2.a — un Banish n’est pas un Kill');
        self::assertNull($game->suspendedResolution(), '446.1 — une seule case, donc aucune question');

        $entered = $game->battlefieldAt(0)->units->find('p1:unit:0');
        self::assertNotNull($entered, '446.1 — « *to the same location* »');
        self::assertSame(1, $entered->controllerIndex(), '411.1 / 359.2 — son PROPRIÉTAIRE l’a jouée');
        self::assertTrue($entered->isExhausted(), '359.2.c');
        self::assertSame(0, $game->player(0)->energy(), '356.1.b.1 — « *ignoring its cost* »');
    }

    /**
     * **428.1 — « *Banish this* » atteint une carte qui est sur la CHAIN, et la 359.3.d n’a plus
     * rien à trasher** (⚖️ n°2 de la task-94, option A).
     *
     * `Arcane Shift` (sfd-200-221) finit par bannir son propre carton. Le sort a bien RÉSOLU — ce
     * qui change est la zone où il finit : `LeaveChain::perform()` rend `null` au lieu de lever, et
     * ce `null` est un fait (`LeaveChain` `#deja-partie`).
     */
    public function test_a_spell_that_banishes_itself_leaves_no_card_for_the_chain_exit(): void
    {
        $game = $this->board(runes: 0, hand: 0);
        $card = new CardInstance('p0:spell:0', 'a-spell', 0, 0, ZoneId::Chain);
        $game->chain()->zone->add($card);
        $item = new ChainItem('p0:spell:0', 0, ChainItemKind::Spell);
        $item->finalize();
        $game->pushChainItem($item);

        $effect = new CompiledEffect([
            new EffectStep(ExecutableEffect::Banish, onSource: true),
        ]);

        $left = $this->playCard()->resolveTopItem($game, $effect, []);

        self::assertNull($left, '427.2 — la carte était déjà partie quand la 359.3.d est arrivée');
        self::assertTrue($game->chainIsEmpty(), '340.1 — la résolution est allée jusqu’au bout');
        self::assertSame(1, $game->player(0)->banishment->count(), '427.1 — depuis la Chain');
        self::assertSame(0, $game->player(0)->trash->count(), '427.2.b — et jamais au Trash');
    }

    /** 428 + 420.3 — le pas qui rejoue la carte que le rang 0 vient de bannir (412.1, 448.1). */
    private function replayStep(): EffectStep
    {
        return new EffectStep(
            ExecutableEffect::Play,
            boundToStep: 0,
            play: new LimitedPlay(
                new LimitedPlayCost(BaseCostWaiver::All),
                LimitedPlayDestination::BoundOrigin,
                fromBanishment: true,
                byOwner: true,
            ),
        );
    }

    /**
     * 329.3 / 340.1 — l'item qui RÉSOUT, c'est-à-dire un item **finalisé**.
     *
     * Le détail compte pour un `play` niché et pour lui seul : `PlayCard::complete()` finit de
     * jouer `oldestPending()` (337.1), donc un item extérieur laissé Pending par un scénario
     * capterait le paiement de la carte nichée. Aucune partie réelle ne peut être dans cet état —
     * la 340.1 ne résout qu'un item finalisé.
     */
    private function pushResolvingAbility(Boardgame $game): void
    {
        $item = new ChainItem('p0:spell:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        $item->finalize();
        $game->pushChainItem($item);
    }

    /** 420.3 — un pas qui joue une carte du Trash désignée par la 355.9.a. */
    private function playStep(BaseCostWaiver $waiver): EffectStep
    {
        return new EffectStep(
            ExecutableEffect::Play,
            requirement: new TargetRequirement(['unit'], zone: TargetZone::Trash),
            play: new LimitedPlay(new LimitedPlayCost($waiver)),
        );
    }

    private function playCard(): PlayCard
    {
        return new PlayCard(
            new ChainProcess(),
            $this->cleanup(),
            new EffectExecutor(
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
                // 430.1 (task-51) — la même instance de `Cleanup` que `playCard()` et `fillPool()`,
                // la stance de `AddAbilities` `#menage`.
                new AddAbilities($this->cleanup()),
                // 124.1 / 421 (task-53) — le *bounce* et le Move d'EFFET. `StandardMove` est
                // la MÊME instance que le geste discrétionnaire de la 144, ce que le ⚖️ n°1
                // impose (`StandardMove` `#la-meme-machinerie`).
                new ReturnToHand(new ZoneTransfer()),
                new StandardMove(
                    $this->cleanup(),
                    new KeywordsResolver(new DeclaredCharacteristics()),
                    new PermissionRestrictions(new DeclaredCharacteristics()),
                    new PermissionGrants(new DeclaredCharacteristics()),
                ),
                // 440 (task-55) — le geste qui PRODUIT un Game Object, seul de
                // ce constructeur à ne déplacer aucune carte.
                new CreateToken(new EntryStateResolver(new DeclaredCharacteristics(), new NoDelayedAbilities())),
                // 355.10.d (task-56) — aucun `each` ici : l'ensemble est DÉCLARÉ vide
                // (`DeclaredAffectedObjects` `#vide-par-defaut`).
                new DeclaredAffectedObjects(),
                new Ready(new PermissionRestrictions(new DeclaredCharacteristics())),
                // 355.2.a (task-88) — où une carte jouée PAR UN EFFET peut entrer.
                new PlayDestinations($this->playedCards(), self::playPermissions($this->playedCards())),
                // 479.4.b (task-92) — la Might COURANTE d'une cible, lue sur les imprimés DÉCLARÉS.
                new LayersResolver($this->playedCards()),
                // 428 (task-94) — le Bannissement, la seizième Game Action.
                new Banish(new ZoneTransfer()),
                // 423.1 (task-99) — la défausse, dix-septième collaborateur : la 425.3.a lui donne une
                // forme qui ne demande rien, celle d'une carte DÉSIGNÉE dans une main révélée.
                new Discard(new ZoneTransfer()),
                // 417 (task-99) — le recyclage, dix-huitième collaborateur : la 425.4.a donne à une
                // CARTE une façon de le demander (« *Then recycle the rest* »).
                new Recycle(new ZoneTransfer()),
                new PlaceInZone(new ZoneTransfer()),
                // 456-460 (task-130) — le Recall, que la 189 fait demander par une carte.
                new Recall(new ZoneTransfer()),
            ),
            // 359.3.d / 426.1.a.1 — le site unique de la sortie de Chain (`LeaveChain`).
            new LeaveChain(),
            new Discard(new ZoneTransfer()),
            new AmbushPermission(),
            // 355.2.b (task-93) — les Locations qu'une PASSIVE rend valides. Rien n'est DÉCLARÉ
            // ici, donc aucune ne l'est : ce plateau offre *moins* que la carte, jamais plus.
            new PlayPermissions(
                new DeclaredCharacteristics(),
                new PermissionGrants(new DeclaredCharacteristics()),
                new PermissionRestrictions(new DeclaredCharacteristics()),
            ),
            // 357.2 (task-29, tranche 2) — les deux gestes qu'un coût non standard emprunte.
            new Kill(new ZoneTransfer()),
            new Buff(),
            // 356 (task-59) — l'étape 3 en entier. Rien n'est DÉCLARÉ ici, donc le résolveur ne
            // trouve aucun modificateur et rend l'imprimé plus les coûts additionnels : le Total
            // Cost que ce chemin calculait déjà (`CostResolver` `#un-seul-site`).
            new CostResolver(new DeclaredCharacteristics(), new DeclaredAffectedObjects(), new NoDelayedAbilities(), new LayersResolver(new DeclaredCharacteristics())),
            // 417 / 437.1 (task-61) — le geste d'une prédiction, jamais atteint ici : aucun
            // scénario ne suspend sur un `predict`.
            new Recycle(new ZoneTransfer()),
            // 414.1 (task-99) — la pioche d'une carte NOMMÉE, celle qu'un « *reveal one from among
            // them and draw it* » vient de désigner (425.4.a).
            new Draw(),
            // 359.2.c/d (task-85) — ce que le JEU écrit de l'état d'entrée. Trois définitions le
            // déclarent, `a-unit` et `a-gear` n'en portent aucune : le défaut de la règle, son
            // remplacement par la carte et son remplacement par une passive amie se lisent donc
            // sur le même plateau, par le même appel.
            new EntryStateResolver(new DeclaredCharacteristics(
                mightByCardId: ['a-unit' => 3, 'eager-unit' => 2],
                entryStatesByCardId: [
                    // « *I enter ready* » — Eager Drakehound (sfd-006-221) au corpus.
                    'eager-unit' => new EntryState(entersReady: true),
                    // « *This enters exhausted* » — Iron Ballista (ogn-017-298) au corpus.
                    'stubborn-gear' => new EntryState(entersReady: false),
                ],
                entryStateGrantsByCardId: [
                    // « *Other friendly units enter ready* » — Magma Wurm (ogn-011-298) au corpus.
                    'wurm' => [new FriendlyEntryState(
                        entersReady: true,
                        unitsOnly: true,
                        tokensOnly: false,
                        excludesSource: true,
                    )],
                ],
            ), new NoDelayedAbilities()),
            // 355.2.a / 356 (task-88) — où une carte jouée PAR UN EFFET peut entrer, et ce
            // qu'elle coûte imprimé. Les deux lectures viennent du corpus, donc le scénario les
            // DÉCLARE : sans classification, `isPermanent()` répondrait `false` partout et la
            // 420.3.c ferait « nothing happens » sur tous les tests.
            new PlayDestinations($this->playedCards(), self::playPermissions($this->playedCards())),
            // 443 (task-102) — le statut Empowered qu'un coût non standard retire.
            new Disempower(),
            // 445.1 (task-134) — l'arithmétique du paiement, extraite pour la partager avec la Game
            // Action Hide (422.2), qui paie du même pool sans être un acte de jeu (811.1.c.1).
            new RunePoolPayment(),
            // 425 / 437.1 (task-136) — la population d'un lot regardé, et le geste d'un « *Put 1
            // into your hand* » (124). La première lit le corpus DÉCLARÉ, comme `PlayDestinations`
            // juste au-dessus : sans classification, un `play` n'offrirait aucune candidate.
            new PoolCandidates($this->playedCards()),
            new PlaceInZone(new ZoneTransfer()),
        );
    }

    /**
     * 150 / 356 — ce que le corpus dirait des cartes que ces scénarios jouent par effet.
     */
    private function playedCards(): DeclaredCharacteristics
    {
        return new DeclaredCharacteristics(
            typesByCardId: [
                'a-unit' => ['unit'],
                'eager-unit' => ['unit'],
                'a-gear' => ['gear'],
                'stubborn-gear' => ['gear'],
                'a-spell' => ['spell'],
            ],
            printedCostsByCardId: [
                // 356.1.b.2 — « *ignoring its Energy cost. (You must still pay its Power cost.)* »
                // se lit sur une carte qui demande les DEUX.
                'a-unit' => new CardCost(5, 1, ['fury']),
                'a-gear' => new CardCost(2, 0),
            ],
        );
    }

    /**
     * Une seule instance de `Cleanup` par test : `AddAbilities` `#menage` en rend un Outstanding, et
     * la garde de la 322.1 vit sur l'objet (`Cleanup::$running`).
     */
    private function cleanup(): Cleanup
    {
        return $this->cleanup ??= new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer()));
    }

    /** Un plateau à sa Main Phase ouverte, avec `$runes` runes prêtes et `$hand` unités en main. */
    /**
     * **445.2.a → 358.5 — la reprise rend la carte à la MAIN et vide la Chain.**
     *
     * ```
     * 358.5. If any of the above checks fail, the actions taken in this process are undone and the
     *        action is cancelled.
     * ```
     *
     * C'est `begin()` lu à l'envers, et le test le vérifie champ pour champ : la carte est de
     * nouveau en main, la zone de la Chain est vide (328), l'item n'est plus là (330), et l'état
     * est repassé Neutral Open (310.1) — ce dernier point étant ce qui rend la reprise *utile*, le
     * joueur récupérant sa Main Phase.
     */
    public function test_withdrawing_a_pending_card_returns_it_to_the_hand(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        self::assertSame(0, $game->player(0)->hand->count(), 'rule 354 : elle a quitté la main');

        $withdrawn = $play->withdraw($game, 0, 'p0:unit:0');

        self::assertSame(ZoneId::Hand, $withdrawn->origin, 'rule 419.1.a : d’où elle venait');
        self::assertSame([], $withdrawn->undone, 'rien n’était posé au-dessus');
        self::assertNotNull($game->player(0)->hand->find('p0:unit:0'), 'rule 358.5 : elle est rentrée');
        self::assertSame(ZoneId::Hand, $withdrawn->card->zone());
        self::assertNull($game->chain()->zone->find('p0:unit:0'), 'rule 328 : plus rien sur la Chain');
        self::assertTrue($game->chainIsEmpty(), 'rule 330 : la Chain n’existe plus');
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 310.1');
    }

    /**
     * **420.1.a — une carte venue de la Champion Zone y RETOURNE**, et c'est tout l'intérêt d'avoir
     * inscrit l'origine sur l'item (sous-tranche 5.1.4).
     *
     * La 108.3.c ne s'y oppose pas : « *cannot be returned to this zone by normal means* » vise les
     * moyens ordinaires, et défaire un Process of Play n'en est pas un. La rendre à la main aurait
     * fait entrer un Chosen Champion dans un deck qu'il ne quitte jamais.
     */
    public function test_withdrawing_a_champion_returns_it_to_its_own_zone(): void
    {
        $game = $this->board(runes: 3, hand: 0);
        $game->player(0)->championZone->add(
            new CardInstance('p0:champ:0', 'a-champion', 0, 0, ZoneId::ChampionZone),
        );

        $play = $this->playCard();
        $play->begin($game, 0, 'p0:champ:0', ChainItemKind::Permanent, PlayLocation::base());

        $withdrawn = $play->withdraw($game, 0, 'p0:champ:0');

        self::assertSame(ZoneId::ChampionZone, $withdrawn->origin);
        self::assertNotNull($game->player(0)->championZone->find('p0:champ:0'), 'rule 108.3.c.1');
        self::assertSame(0, $game->player(0)->hand->count(), 'et surtout PAS dans la main');
    }

    /**
     * **358.5 — un item FINALIZED n'a plus rien à défaire**, et le refus le dit.
     *
     * Le Process of Play est allé à son terme (329.3), donc « défaire l'acte de le jouer » ne
     * désigne plus rien. Le code est unique pour les trois façons de se tromper (`RefusalCode`
     * `#codes` : le code dit ce qui n'allait pas, la règle dit qui a refusé).
     */
    public function test_a_finalized_item_cannot_be_withdrawn(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Spell, PlayLocation::base());
        $this->fillPool($game, 3);
        $play->complete($game, 0, new CardCost(3, 0));

        $refusal = $this->refusalOf(fn () => $play->withdraw($game, 0, 'p0:unit:0'));

        self::assertSame(RefusalCode::NothingToWithdraw->value, $refusal->refusalCode);
        self::assertSame('358.5', $refusal->rule);
    }

    /**
     * **337.1 — la carte d'en face ne se reprend pas**, et c'est le même code : de CE siège, il n'y
     * a rien à défaire.
     *
     * Inatteignable par l'offre (elle ne porte l'action que pour le contrôleur de l'item), donc ce
     * refus n'existe que pour qui contournerait la liste — et il doit alors être exact.
     */
    public function test_another_seat_cannot_withdraw_this_card(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $refusal = $this->refusalOf(fn () => $play->withdraw($game, 1, 'p0:unit:0'));

        self::assertSame(RefusalCode::NothingToWithdraw->value, $refusal->refusalCode);
        self::assertNull($game->player(0)->hand->find('p0:unit:0'), 'et le plateau n’a pas bougé');
    }

    /**
     * **358.5 — ce qui est posé AU-DESSUS part avec la carte** (`PlayCard` `#au-dessus`).
     *
     * Le cas est atteignable en partie réelle : une carte posée à pool vide reste Pending, et le
     * déclenchement que sa propre pose a produit (420.1) se pose **au-dessus** d'elle au pas
     * suivant. Reprendre la carte en laissant la capacité ferait piocher pour un sort repris, donc
     * une pioche infinie à qui repose et reprend ; la refuser ferait une impasse sur une carte
     * devenue impayable. La 358.5 lue à la lettre donne la troisième issue, et c'est celle-ci.
     */
    public function test_a_triggered_ability_stacked_on_top_is_undone_with_the_card(): void
    {
        $game = $this->board(runes: 3);
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        // 383.3 — le détecteur poserait exactement cet item : une capacité dont la source est une
        // carte du plateau, née de la pose qu'on est en train de défaire.
        $game->pushChainItem(new ChainItem('p0:legend:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 1));

        $withdrawn = $play->withdraw($game, 0, 'p0:unit:0');

        self::assertTrue($game->chainIsEmpty(), 'rule 358.5 : les deux items sont partis');
        self::assertSame(
            [['p0:legend:0', 1]],
            array_map(
                static fn (ChainItem $item): array => [$item->instanceId, $item->sourceAbilityIndex],
                $withdrawn->undone,
            ),
            'le journal doit pouvoir nommer ce qui a été défait en plus',
        );
    }

    /**
     * **822.1.b / 355.2.b — une unité `[Ambush]` entre à un Battlefield qu'elle ne contrôle PAS.**
     *
     * C'est la permission que la 355.2.b décrit (« *Such locations become Valid* ») : sans le
     * mot-clef, la même pose au même endroit est refusée par la 355.2.a, et ce test tient les deux
     * moitiés sur le même plateau — l'appel qui passe et celui qui refuse ne diffèrent que par le
     * booléen.
     */
    public function test_an_ambush_unit_enters_a_battlefield_it_does_not_control(): void
    {
        $game = $this->boardWithAGarrison();

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::battlefield(0),
        ));

        self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode, 'rule 355.2.a');

        $item = $this->playCard()->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::battlefield(0),
            ambushes: true,
        );

        self::assertSame('battlefield:0', $item->choice('location'), 'rule 822.1.b');
    }

    /**
     * **822.3 — la garnison part entre l'annonce et la finalisation, et la pose est REFUSÉE.**
     *
     * ```
     * 822.3. If there are no units at the location chosen before Finalization completes for any
     *        reason, then it is no longer a valid location by Ambush's reasoning.
     * ```
     *
     * L'intervalle est réel et il est nommé : entre `begin()` (355.2, l'étape 2) et `complete()`
     * (358) il y a le Total Cost (356) et le paiement (357, 445), c'est-à-dire des pas pendant
     * lesquels un joueur tape ses runes. Le test vide le Battlefield **là**, ce qu'aucun autre
     * montage ne peut faire.
     *
     * **Le refus arrive AVANT le paiement**, et l'assertion sur le Rune Pool est ce qui le tient :
     * `#avant` interdit de défaire un paiement à moitié fait, donc dépenser puis refuser serait le
     * défaut exact que cette classe évite partout ailleurs.
     */
    public function test_ambush_is_refused_when_the_garrison_leaves_before_finalization(): void
    {
        $game = $this->boardWithAGarrison();
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::battlefield(0), ambushes: true);
        $this->fillPool($game, 3);

        // 822.3 « *for any reason* » — ici un simple retrait, qui vaut un Kill, un Recall ou la
        // 323.4 d'un Cleanup : la règle regarde l'ÉTAT et jamais la cause.
        $game->battlefieldAt(0)->units->remove('p0:garrison:0');

        $refusal = $this->refusalOf(
            fn () => $play->complete($game, 0, new CardCost(3, 0), ambushes: true),
        );

        self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode);
        self::assertSame('822.3', $refusal->rule);
        self::assertSame(3, $game->player(0)->energy(), 'rule 358.2 — rien n’a été payé');
    }

    /**
     * **822.3.a — « *Other effects and permissions may still enable this Unit* »**, donc un
     * Battlefield **conquis** entre-temps finalise sans encombre.
     *
     * La 355.2.a est redemandée avant la 822.3, et c'est ce que la 822.3.a impose : ce n'est pas
     * « cette Location est morte » mais « *Ambush* ne la donne plus ». Le test est le jumeau du
     * précédent à une ligne près — le contrôle établi pendant l'intervalle — et il montre que le
     * refus porte bien sur la **permission** et non sur la destination.
     */
    public function test_a_battlefield_taken_in_the_meantime_finalizes_anyway(): void
    {
        $game = $this->boardWithAGarrison();
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::battlefield(0), ambushes: true);
        $this->fillPool($game, 3);

        $game->battlefieldAt(0)->units->remove('p0:garrison:0');
        $game->battlefieldAt(0)->setController(0);

        $card = $play->complete($game, 0, new CardCost(3, 0), ambushes: true);

        self::assertNotNull($card, 'rule 822.3.a');
        self::assertTrue($game->battlefieldAt(0)->units->contains('p0:unit:0'), 'rule 359.2.c');
    }

    /**
     * **822.3 ne concerne PAS une pose à la Base**, et ce test est né d'un défaut que seule la
     * mesure a trouvé (2026-08-25).
     *
     * La 822.3 ne parle que d'une Location « *valid by **Ambush's reasoning*** » ; la Base est
     * valide par la 355.2.a, inconditionnellement, et une unité qui porte le mot-clef ne lui
     * emprunte rien en rentrant chez elle. Le premier jet vérifiait la garnison quand même, donc
     * **toute** unité Ambush posée à sa Base était refusée.
     *
     * **Aucun test ne pouvait le voir, et c'est la leçon** : les trois écrits pour la 822.1.b posent
     * tous à un Battlefield, puisque c'est là que la permission se distingue. La première partie
     * CPU vs CPU d'un deck à `[Ambush]` s'est arrêtée à la première pose — la politique prend la
     * première Location offerte, et la Base est première (`RiftboundPlayableCard` `#locations`).
     */
    public function test_ambush_does_not_second_guess_a_play_to_the_base(): void
    {
        $game = $this->boardWithAGarrison();
        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base(), ambushes: true);
        $this->fillPool($game, 3);

        // La garnison s'en va : la 822.3 s'y intéresserait si la Location venait d'Ambush.
        $game->battlefieldAt(0)->units->remove('p0:garrison:0');

        $card = $play->complete($game, 0, new CardCost(3, 0), ambushes: true);

        self::assertNotNull($card, 'rule 355.2.a — la Base ne doit rien à Ambush');
        self::assertSame(ZoneId::Base, $card->zone());
    }

    /**
     * Un plateau à un Battlefield que le siège 0 **ne contrôle pas** mais où il a une unité — le
     * montage exact de la 822.1.b, et le seul où la permission se distingue de la 355.2.a.
     */
    /**
     * **402.1 — activer pose un item et NE DÉPLACE RIEN** (377.3.a.1).
     *
     * C'est la différence tenue par la forme entre les deux portes du Process of Play : `begin()`
     * retire la carte de sa zone (354), `activate()` laisse la source exactement où elle est. Le
     * test regarde les deux moitiés — l'item existe, et la Base n'a pas bougé d'une carte.
     */
    public function test_activating_puts_an_item_on_the_chain_and_moves_nothing(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $before = $game->player(0)->base->count();

        $item = $this->playCard()->activate($game, 0, 'p0:src:0', 1);

        self::assertSame(ChainItemKind::Ability, $item->kind);
        self::assertSame(1, $item->sourceAbilityIndex, 'rule 377.1 : laquelle des capacités');
        self::assertNull($item->origin, 'rule 377.3.a.1 : aucune zone quittée');
        self::assertTrue($item->isPending(), 'rule 401.1');
        self::assertSame($before, $game->player(0)->base->count(), 'la source n’a pas bougé');
        self::assertNotNull($game->player(0)->base->find('p0:src:0'));
        self::assertNull($game->chain()->zone->find('p0:src:0'), 'rule 401.1 : aucun carton sur la Chain');
        self::assertSame(TurnState::NeutralClosed, $game->turnState(), 'rule 377.3.a.1');
    }

    /**
     * **377.2.b / 827.1.c.1 — la condition d'USAGE refuse l'activation** (task-41, tranche 2).
     *
     * La 827.1.c.1 déplie « *[Empower] [Cost]* » en « *[Cost]: Empower this. **Play only if not
     * Empowered.*** », donc la seconde phrase est une borne de l'activation et non de son effet :
     * sans elle, un joueur paierait son coût pour un geste que la 442.1.b rend silencieux.
     *
     * **Deux gardes et non une** (`PlayCard` `#un-seul-predicat`) : l'offre a déjà écarté ce geste
     * (`RiftboundActivations` `#restriction`), donc ce refus n'est atteignable qu'en contournant la
     * liste — et il cite alors la règle du **mot-clef**, pas la 377.2.b qui dit seulement qu'une
     * condition doit être vraie sans dire laquelle.
     */
    public function test_a_use_restriction_that_is_false_refuses_the_activation(): void
    {
        $game = $this->board(runes: 3);
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);
        $source->empower();

        try {
            $this->playCard()->activate($game, 0, 'p0:src:0', 0, null, ActivationRestriction::NotEmpowered);
            self::fail('rule 827.1.c.1 : une source déjà Empowered ne peut pas activer son `[Empower]`');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('827.1.c.1', $refusal->rule);
            self::assertSame(RefusalCode::CardAlreadyEmpowered->value, $refusal->refusalCode);
        }

        self::assertTrue($game->chain()->isEmpty(), 'rule 358.5 : rien n’a été posé');
    }

    /**
     * **Et elle n'en refuse AUCUNE tant que la condition tient** — l'autre bord, qui compte autant.
     *
     * Sans lui, un garde qui refuserait **toujours** passerait le test ci-dessus : c'est la stance
     * des deux branches d'`UnitIsAlone` et de toutes les vacuités de ce dossier.
     */
    public function test_a_use_restriction_that_holds_lets_the_activation_through(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));

        $item = $this->playCard()->activate($game, 0, 'p0:src:0', 0, null, ActivationRestriction::NotEmpowered);

        self::assertTrue($item->isPending(), 'rule 401.1 : la condition est vraie, l’item est posé');
    }

    /**
     * **337.1 — une capacité ACTIVÉE attend son contrôleur**, là où une DÉCLENCHÉE ne l'attend pas.
     *
     * C'est la seule chose que le schéma 1.21 ajoute, et c'est celle qui empêche le moteur de
     * finaliser gratuitement une activation qu'on n'a pas payée : `engineStepIsOutstanding()` sonde
     * exactement `awaitsItsController() === false` pour la 337.3 (`ChainItem` `#capacite-attendue`).
     */
    public function test_an_activated_item_awaits_its_controller_where_a_triggered_one_does_not(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));

        $activated = $this->playCard()->activate($game, 0, 'p0:src:0', 0);
        self::assertTrue($activated->awaitsItsController(), 'rule 401.1 : il la déclare, il la paie');

        $triggered = new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0);
        self::assertFalse($triggered->awaitsItsController(), 'rule 383.3 : le moteur la finalise');
    }

    /**
     * **380 — la source doit être sur le Board de ce siège**, et la main n'en est pas (108.7).
     */
    public function test_activating_a_card_that_is_not_on_the_board_is_refused(): void
    {
        $game = $this->board(runes: 3);

        $this->expectException(TurnRuleViolationException::class);
        $this->expectExceptionMessageMatches('/Rule 380/');

        // `p0:unit:0` est en MAIN — `board()` l'y met — donc la 380 la refuse.
        $this->playCard()->activate($game, 0, 'p0:unit:0', 0);
    }

    /**
     * **145.2 / 151.2 — « *and not during a Showdown* »**, la borne que la 381 seule ne pose pas.
     *
     * Un Showdown **Open** est un Open State (310), donc la 381 le laisserait passer : c'est
     * exactement pourquoi les deux autres règles sont lues, et pourquoi le refus a son propre code
     * (`RefusalCode::NotDuringShowdown` `#pourquoi-un-code-de-plus`).
     */
    public function test_activating_during_a_showdown_is_refused(): void
    {
        $game = $this->boardWithAGarrison();
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $game->beginShowdown(new Showdown(battlefieldIndex: 0, step: null, attackerIndex: 0, defenderIndex: 1));

        self::assertTrue($game->chainIsEmpty(), 'le Showdown est OPEN : la 381 seule laisserait passer');

        try {
            $this->playCard()->activate($game, 0, 'p0:src:0', 0);
            self::fail('rules 145.2/151.2 : une activation pendant un Showdown doit être refusée');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::NotDuringShowdown->value, $refusal->refusalCode);
            self::assertSame('145.2', $refusal->rule);
        }
    }

    /** **381 — « *on the Controlling Player's Turn* »**. */
    public function test_activating_on_another_seats_turn_is_refused(): void
    {
        $game = $this->board(runes: 3);
        $game->player(1)->base->add(new CardInstance('p1:src:0', 'a-source', 0, 0, ZoneId::Base));

        try {
            $this->playCard()->activate($game, 1, 'p1:src:0', 0);
            self::fail('rule 381 : ce n’est pas le tour de ce siège');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::NotYourSeat->value, $refusal->refusalCode);
            self::assertSame('381', $refusal->rule);
        }
    }

    /**
     * **813.1.c.2 — une `[Reaction]` s'active pendant un Closed State, sur le tour de n'importe qui.**
     *
     * Le montage réunit les TROIS refus d'un coup : ce n'est pas son tour, une Chain existe, et il
     * n'y a pas de Showdown. Une capacité nue y tombe trois fois ; celle qui porte la 813 traverse.
     */
    public function test_a_reaction_ability_activates_during_a_closed_state_on_any_turn(): void
    {
        $game = $this->board(runes: 3);
        $game->player(1)->base->add(new CardInstance('p1:src:0', 'a-source', 0, 1, ZoneId::Base));
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Spell));

        self::assertFalse($game->chainIsEmpty(), 'rule 310.2 : la Chain fait un Closed State');
        self::assertNotSame(1, $game->turnPlayerIndex(), 'rule 381 : ce n’est pas son tour');

        $item = $this->playCard()->activate($game, 1, 'p1:src:0', 0, ActivationPermission::Reaction);

        self::assertSame('p1:src:0', $item->instanceId);
        self::assertSame(0, $item->sourceAbilityIndex, 'rule 401.1 : l’item désigne la capacité');
    }

    /**
     * **338.1.a.2 — une `[Action]` NUE ne s'active PAS sur une Chain**, et c'est ce qu'un booléen
     * aurait laissé passer (`ActivationPermission` `#pas-un-booleen`).
     *
     * La 806 n'ouvre qu'un Showdown ; le Closed State reste à la Reaction, donc le refus dit mot
     * pour mot ce qui manque — `not_a_reaction`.
     */
    public function test_an_action_only_ability_is_refused_while_a_chain_exists(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Spell));

        try {
            $this->playCard()->activate($game, 0, 'p0:src:0', 0, ActivationPermission::Action);
            self::fail('rule 338.1.a.2 : un Closed State est réservé à [Reaction]');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::NotAReaction->value, $refusal->refusalCode);
            self::assertSame('381', $refusal->rule);
        }
    }

    /**
     * **806.1.c.2 — une `[Action]` s'active pendant un Showdown, sur le tour de n'importe qui**,
     * là où une capacité nue y est refusée par la 145.2/151.2 (le test juste au-dessus).
     */
    public function test_an_action_ability_activates_during_a_showdown_on_any_turn(): void
    {
        $game = $this->boardWithAGarrison();
        $game->player(1)->base->add(new CardInstance('p1:src:0', 'a-source', 0, 1, ZoneId::Base));
        $game->beginShowdown(new Showdown(battlefieldIndex: 0, step: null, attackerIndex: 0, defenderIndex: 1));

        self::assertNotSame(1, $game->turnPlayerIndex(), 'rule 806.1.b : « *even when it is not …* »');

        $item = $this->playCard()->activate($game, 1, 'p1:src:0', 0, ActivationPermission::Action);

        self::assertSame('p1:src:0', $item->instanceId);
    }

    /**
     * **806.2 / 813.2 — une permission AJOUTE une fenêtre, elle n'en retire aucune.**
     *
     * « *inclusive of all other timings and options available to the ability as written … or **by
     * default*** » : une `[Action]` reste donc activable en Main Phase, où la 381 suffisait déjà.
     * C'est ce qui fait que la vérification est un aiguillage et non un court-circuit — et c'est
     * aussi ce qui permet à `RiftboundActivateAction` de passer TOUJOURS la permission de la
     * capacité, sans savoir de quelle fenêtre l'appel vient.
     */
    public function test_a_permission_keeps_the_default_window_open(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));

        $item = $this->playCard()->activate($game, 0, 'p0:src:0', 0, ActivationPermission::Action);

        self::assertSame('p0:src:0', $item->instanceId, 'rule 381 : la fenêtre par défaut tient');
    }

    /**
     * **407.1-406.4 — payer FINALISE et ouvre la fenêtre**, sans résoudre.
     *
     * `ChainItemKind::Ability` répond `false` à `resolvesOnFinalize()` : la 337.2 n'y fait
     * d'exception que pour un `[Add]` (401.2), qui ne passe pas par la Chain du tout (430.2). Une
     * capacité activée *lingers* donc comme un sort, et la 407.4 donne la parole à l'adversaire —
     * ce que le test lit sur Priority.
     */
    public function test_paying_an_activation_finalizes_it_and_opens_the_window(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);
        $resolved = $play->complete($game, 0, new CardCost(0, 0));

        self::assertNull($resolved, 'rule 406.2 : elle devient Finalized, elle ne résout pas');
        self::assertFalse($game->chainIsEmpty(), 'rule 406.4 : l’item attend la fenêtre');
        self::assertNull($game->chain()->oldestPending(), 'rule 406.1 : plus rien de Pending');
        self::assertSame(0, $game->priorityIndex(), 'rule 337.4 : le contrôleur du prochain item');
    }

    /**
     * **405.2 → 358.5 — une activation se REPREND, et elle ne rend aucune carte** (⚖️ n°2).
     *
     * La 445.2.a rend le même droit qu'à une carte : renoncer défait l'acte. Ce qui diffère est ce
     * qu'il y a à défaire — rien n'a quitté de zone (377.3.a.1), donc la 358.5 n'a qu'un item à
     * retirer, et la source est là avant comme après (`PlayCard` `#rien-a-rendre`).
     */
    public function test_an_activation_can_be_withdrawn_and_returns_no_card(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $before = $game->player(0)->base->count();

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);

        $withdrawn = $play->withdraw($game, 0, 'p0:src:0');

        self::assertSame('p0:src:0', $withdrawn->card->instanceId, 'la SOURCE, qui n’a pas bougé');
        self::assertSame(ZoneId::Base, $withdrawn->origin, 'elle est toujours à la Base');
        self::assertSame($before, $game->player(0)->base->count(), 'rule 377.3.a.1 : rien à rendre');
        self::assertTrue($game->chainIsEmpty(), 'rule 358.5 : l’item est parti');
        self::assertSame(TurnState::NeutralOpen, $game->turnState(), 'rule 310.1 : la Main Phase revient');
    }

    /**
     * **383.3 — une capacité DÉCLENCHÉE ne se reprend toujours pas**, et c'est la borne du ⚖️ n°2.
     *
     * Personne ne l'a jouée, donc il n'y a aucun acte de jeu à défaire. La garde lit
     * `awaitsController` et non plus le `kind` (`PlayCard` `#reprise-activation`), ce qui est
     * exactement ce que ce test distingue du précédent.
     */
    public function test_a_triggered_ability_still_cannot_be_withdrawn(): void
    {
        $game = $this->board(runes: 3);
        $game->player(0)->base->add(new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base));
        $game->pushChainItem(new ChainItem('p0:src:0', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));

        try {
            $this->playCard()->withdraw($game, 0, 'p0:src:0');
            self::fail('rule 383.3 : personne ne l’a jouée, il n’y a rien à défaire');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::NothingToWithdraw->value, $refusal->refusalCode);
        }
    }

    /**
     * **357.2 / 415 — un coût `exhaust:self` est PAYÉ, et la source en porte la marque.**
     *
     * C'est la seconde famille de la 356.7 et le premier geste de ce moteur qui paie autre chose
     * que du Rune Pool. La 415.5 en fait le sens du symbole — « *the Exhaust symbol represents the
     * cost "Exhaust this" or "Exhaust me"* » — donc c'est bien la SOURCE qui est marquée, et jamais
     * une carte qu'on aurait choisie.
     */
    public function test_an_exhaust_cost_marks_the_source(): void
    {
        $game = $this->board(runes: 3);
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);
        $play->complete($game, 0, new CardCost(0, 0), nonStandardCosts: [ActivationCost::Exhaust]);

        self::assertTrue($source->isExhausted(), 'rule 414.5 : « *Exhaust me* »');
        self::assertNotNull($game->player(0)->base->find('p0:src:0'), 'elle reste sur le Board');
        self::assertNull($game->chain()->oldestPending(), 'rule 406.2 : l’item est finalisé');
    }

    /**
     * **415.4 — une source DÉJÀ épuisée ne peut pas payer**, et le refus arrive avant toute mutation.
     *
     * « *When Exhausting is listed as a Cost, then the Action must be able to be completed for the
     * cost to be paid.* » C'est ce qui borne la répétabilité que la 377 annonce (« *repeatable
     * effects with a cost* ») : le coût est ce qui empêche d'activer deux fois dans le même tour,
     * puisque la 416.1 ne redresse qu'à l'Awakening.
     */
    public function test_an_already_exhausted_source_cannot_pay_an_exhaust_cost(): void
    {
        $game = $this->board(runes: 3);
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $source->setExhausted(true);
        $game->player(0)->base->add($source);

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);

        try {
            $play->complete($game, 0, new CardCost(0, 0), nonStandardCosts: [ActivationCost::Exhaust]);
            self::fail('rule 414.4 : le coût ne peut pas être complété');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::CostNotPayable->value, $refusal->refusalCode);
            self::assertSame('414.4', $refusal->rule);
        }

        self::assertNotNull($game->chain()->oldestPending(), 'rien n’a été finalisé');
    }

    /**
     * **429.1.a.1 — « *Kill this* » tue la source pour payer sa propre capacité**, et elle part au
     * Trash.
     *
     * `Poro Snax` (sfd-046-221) est la carte du corpus qui l'écrit : « *[1][Calm], Exhaust, Kill
     * this: Draw 1* ». Les deux coûts se paient dans l'ordre du texte et aucun ne gêne l'autre —
     * c'est ce que `ActivationCosts` `#in-any-order` dit, vérifié ici plutôt que promis.
     */
    public function test_a_kill_cost_sends_the_source_to_the_trash(): void
    {
        $game = $this->board(runes: 3);
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);
        $play->complete(
            $game,
            0,
            new CardCost(0, 0),
            nonStandardCosts: [ActivationCost::Exhaust, ActivationCost::Kill],
        );

        self::assertNull($game->player(0)->base->find('p0:src:0'), 'rule 428.2 : elle a quitté la Base');
        self::assertNotNull($game->player(0)->trash->find('p0:src:0'), 'rule 428.2 : au Trash de son propriétaire');
        self::assertNull($game->chain()->oldestPending(), 'rule 406.2 : la capacité est finalisée quand même');
    }

    /**
     * **702.2.b.1 — un compteur qu'on n'a pas ne se dépense pas**, et c'est le second coût dont la
     * règle nomme l'échec.
     *
     * C'est aussi le **premier appelant** de `Buff::spend()`, écrit par la task-26 et sans usage
     * jusqu'ici — sa propre note annonçait « *son premier appelant sera le COÛT de la 357.2* ».
     */
    public function test_a_spend_buff_cost_needs_a_counter(): void
    {
        $game = $this->board(runes: 3);
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);

        try {
            $play->complete($game, 0, new CardCost(0, 0), nonStandardCosts: [ActivationCost::SpendBuff]);
            self::fail('rule 702.2.b.1 : aucun compteur à dépenser');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::CostNotPayable->value, $refusal->refusalCode);
            self::assertSame('702.2.b.1', $refusal->rule);
        }
    }

    /**
     * **358.2 / `#deux-familles` — les DEUX familles sont vérifiées avant qu'une seule soit payée.**
     *
     * C'est `#avant` appliqué à la 356.7, et le seul état intermédiaire illégal que cette classe
     * refuse de produire : épuiser la source puis découvrir qu'elle n'a pas de compteur la
     * laisserait épuisée **pour rien**. Le test le constate sur la source elle-même, ce qu'aucune
     * assertion sur le refus ne dirait.
     */
    public function test_no_cost_is_paid_when_one_of_them_cannot_be(): void
    {
        $game = $this->board(runes: 3);
        $source = new CardInstance('p0:src:0', 'a-source', 0, 0, ZoneId::Base);
        $game->player(0)->base->add($source);

        $play = $this->playCard();
        $play->activate($game, 0, 'p0:src:0', 0);

        try {
            // Le premier est payable, le second non : rien ne doit être payé.
            $play->complete(
                $game,
                0,
                new CardCost(0, 0),
                nonStandardCosts: [ActivationCost::Exhaust, ActivationCost::SpendBuff],
            );
            self::fail('rule 702.2.b.1');
        } catch (TurnRuleViolationException) {
            // attendu
        }

        self::assertFalse($source->isExhausted(), 'rule 358.2 : aucun coût n’a été payé');
    }

    /**
     * **805.1.b / 359.2.d — une unité ACCÉLÉRÉE entre PRÊTE là où la même entre épuisée.**
     *
     * ```
     * 805.1.b. As you play me, you may pay [1][C] as an additional cost. If you do, I enter ready.
     * ```
     *
     * **Le témoin est la MÊME carte, sur le MÊME plateau, par le MÊME appel** — deux exemplaires
     * d'une unité identique, l'un déclaré et l'autre nu. Sans lui, « elle entre prête » se lirait
     * aussi bien « ce moteur n'épuise plus rien », le défaut que le test du Gear (149.1) évite déjà
     * de la même façon.
     *
     * **Ce que la 805.6 interdit et que ce test constate par un seul appel** : elle entre prête, et
     * jamais « épuisée puis redressée » — un seul `setExhausted()` dans `enterTheBoard()`, donc
     * aucun `unit_readied` à crier (`AdditionalCost` `#jamais-un-ready`).
     */
    public function test_an_accelerated_unit_enters_ready_where_the_bare_form_enters_exhausted(): void
    {
        // Le pool porte exactement les DEUX poses : 3 Energy et 2 Power Fury. L'accélérée en prend
        // 2 + 1 (805.1.b), la nue 1 + 1 — donc le second appel ne peut réussir que parce que le
        // premier a payé le surcoût, ce qu'un pool trop large aurait laissé passer sans le dire.
        $game = $this->board(runes: 6, hand: 2);
        $this->fillPool($game, 3);

        $adds = new AddAbilities($this->cleanup());
        $adds->recycle($game, 0, 'p0:rune:3', 'fury');
        $adds->recycle($game, 0, 'p0:rune:4', 'fury');

        $printed = new CardCost(1, 0, ['fury']);
        $play = $this->playCard();

        $play->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            declaredCosts: [AdditionalCost::Accelerate],
            offeredCosts: [AdditionalCost::Accelerate],
        );
        $accelerated = $play->complete($game, 0, $printed);

        self::assertNotNull($accelerated);
        self::assertSame(ZoneId::Base, $accelerated->zone(), 'rule 355.2.a : à sa Base');
        self::assertFalse($accelerated->isExhausted(), 'rule 805.1.a : elle entre PRÊTE');
        self::assertSame(1, $game->player(0)->energy(), 'rule 357.1 : 2 des 3 Energy sont parties');

        $play->begin($game, 0, 'p0:unit:1', ChainItemKind::Permanent, PlayLocation::base());
        $bare = $play->complete($game, 0, $printed);

        self::assertNotNull($bare);
        self::assertTrue($bare->isExhausted(), 'rule 359.2.c : la forme nue, elle, entre épuisée');
        self::assertFalse($accelerated->isExhausted(), 'et la première est toujours prête');
    }

    /**
     * **356 — le Total Cost est l'imprimé PLUS ce qui a été déclaré**, et c'est lui que la 357 lit.
     *
     * ```
     * 356.2.b. Optional additional costs are chosen by the player playing the card …
     * 357.1.   In total, pay the combined Energy cost (if any) and Power cost (if any).
     * ```
     *
     * Le pool porte **exactement le coût imprimé**, donc il couvrirait la forme nue et ne couvre
     * pas la forme déclarée. C'est la seule façon de prouver que l'addition a lieu : un pool plus
     * large ferait passer les deux formes, et un pool plus étroit refuserait les deux.
     *
     * Le refus est celui de la 358.2, inchangé — un coût additionnel n'ouvre pas un second motif,
     * il change le **nombre** que la 357 compare.
     */
    public function test_the_declared_cost_enters_the_total_and_a_pool_that_covered_the_print_no_longer_covers(): void
    {
        $game = $this->board(runes: 3);
        $this->fillPool($game, 1);
        (new AddAbilities($this->cleanup()))->recycle($game, 0, 'p0:rune:1', 'fury');

        $play = $this->playCard();
        $play->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            declaredCosts: [AdditionalCost::Accelerate],
            offeredCosts: [AdditionalCost::Accelerate],
        );

        $refusal = $this->refusalOf(
            fn () => $play->complete($game, 0, new CardCost(1, 0, ['fury'])),
        );

        self::assertSame(RefusalCode::CostNotPayable->value, $refusal->refusalCode);
        self::assertSame('358.2', $refusal->rule);
        self::assertSame(1, $game->player(0)->energy(), 'rule 444.1 : le pool n’a pas été entamé');
        self::assertSame(1, $game->player(0)->powerAvailable('fury'), 'et le Power non plus');
    }

    /**
     * **356.2.b / 805.1.b — un coût déclaré que l'OFFRE ne portait pas est refusé.**
     *
     * C'est la garde de qui contourne la liste, et elle est **posée avant** le retrait de la carte
     * de sa zone : la 358.5 défait ce qui a été fait, et le plus sûr est qu'il n'y ait rien à
     * défaire. Sans elle, `play:{id}:base:accelerate` sur un sort — ou sur une unité qui ne porte
     * pas le mot-clef — ferait entrer une carte prête pour un surcoût qu'aucune règle n'autorise à
     * payer, ce qui est exactement le mensonge que `#grain-action` refuse.
     *
     * Le `rule` cité est celui du **coût déclaré**, pas de la déclaration : c'est `[Accelerate]` qui
     * n'était pas là, et le lecteur d'un refus doit tomber sur la règle qui décide.
     */
    public function test_a_declared_cost_the_offer_did_not_carry_is_refused(): void
    {
        $game = $this->board(runes: 3);

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $game,
            0,
            'p0:unit:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            declaredCosts: [AdditionalCost::Accelerate],
            offeredCosts: [],
        ));

        self::assertSame(RefusalCode::AdditionalCostNotOffered->value, $refusal->refusalCode);
        self::assertSame('805.1.a', $refusal->rule);
        self::assertNotNull(
            $game->player(0)->hand->find('p0:unit:0'),
            'rule 354 : la carte n’a même pas quitté sa zone',
        );
        self::assertTrue($game->chainIsEmpty(), 'rule 330 : et aucune Chain n’a été ouverte');
    }

    /**
     * **809.1.c / 356.2.a.2 — le surcoût de `[Deflect]` s'ajoute au Total Cost, en Power de
     * n'importe quel domaine.**
     *
     * ```
     * 356.2.a.2. The cost imposed by the Deflect keyword is a Mandatory Additional Cost.
     * 809.1.c.1. The Power used to pay this cost may always be of any Domain.
     * ```
     *
     * **Le témoin est le domaine et non le compte** : le sort n'a aucun coût imprimé, et le seul
     * Power du plateau est **Calm**. Un surcoût rangé dans `CardCost::$power` aurait demandé le
     * domaine de la carte (164.2.b.1) et refusé cette rune ; il est payé, donc c'est bien la
     * 809.1.c.1 qui s'applique et pas la règle générale.
     *
     * **Et l'Energy n'est pas touchée**, ce qui est l'autre moitié : la 809.1.c dit « *an amount of
     * **Power*** », donc un moteur qui aurait pris le plus disponible aurait été vert sur un
     * plateau ordinaire.
     */
    public function test_the_deflect_surcharge_is_added_to_the_total_and_paid_by_any_domain(): void
    {
        $game = $this->board(runes: 3);
        $this->fillPool($game, 1);
        (new AddAbilities($this->cleanup()))->recycle($game, 0, 'p0:rune:1', 'calm');

        $play = $this->playCard();
        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $entered = $play->complete($game, 0, new CardCost(0, 0), deflectSurcharge: 1);

        self::assertNotNull($entered);
        self::assertSame(
            0,
            $game->player(0)->powerAvailable('calm'),
            'rule 809.1.c.1 : un Power Calm a payé le surcoût d’un sort sans domaine',
        );
        self::assertSame(1, $game->player(0)->energy(), 'rule 809.1.c : le surcoût est du POWER');
    }

    /**
     * **358.2 — un surcoût que le pool ne couvre pas refuse la pose, et n'entame rien.**
     *
     * C'est le motif de la 358.2 inchangé, comme pour `[Accelerate]` : un coût additionnel n'ouvre
     * pas un second code de refus, il change le **nombre** que la 357 compare. Ce qui distingue ce
     * test du sien est le montage — le pool couvre l'imprimé **et n'a aucun Power du tout**, donc
     * seul le surcoût manque.
     *
     * **Ce refus ne doit jamais être atteint en partie réelle**, et c'est la moitié qui compte : le
     * ⚖️ n°2 (option A) fait que `RiftboundTargetView` **n'offre pas** une cible trop chère
     * (`DeflectBudget` `#pourquoi`). La garde reste écrite pour qui contourne la liste, exactement
     * comme `assertLegal` reste derrière une offre plus juste (`#lannulation-suit-la-ressource`).
     */
    public function test_a_deflect_surcharge_the_pool_cannot_pay_refuses_the_play(): void
    {
        $game = $this->board(runes: 3);
        $this->fillPool($game, 1);

        $play = $this->playCard();
        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());

        $refusal = $this->refusalOf(
            fn () => $play->complete($game, 0, new CardCost(1, 0), deflectSurcharge: 1),
        );

        self::assertSame(RefusalCode::CostNotPayable->value, $refusal->refusalCode);
        self::assertSame('358.2', $refusal->rule);
        self::assertSame(1, $game->player(0)->energy(), 'rule 444.1 : le pool n’a pas été entamé');
    }

    private function boardWithAGarrison(): Boardgame
    {
        $game = $this->board(runes: 3);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(
            new CardInstance('p0:garrison:0', 'a-unit', 0, 0, ZoneId::Battlefield),
        );

        return $game;
    }

    /**
     * **359.2.c remplacée par le TEXTE de la carte** — « *I enter ready* », la troisième source de
     * l'état d'entrée (task-85, {@see EntryState} `#trois-sources`).
     *
     * ```
     * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
     * ```
     *
     * **Le témoin est sur le MÊME plateau et passe par le même appel**, comme pour le Gear (149.1)
     * et pour `[Accelerate]` (805.6) : sans lui, « elle entre prête » se lirait aussi bien « ce
     * moteur n'épuise plus rien ». Ce que ce test-ci ajoute aux deux autres est que **personne n'a
     * rien payé et que la carte n'est pas un Gear** — l'état vient de son seul texte.
     */
    public function test_a_unit_whose_text_says_so_enters_ready_where_the_default_enters_exhausted(): void
    {
        $game = $this->board(runes: 6);
        $game->player(0)->hand->add(new CardInstance('p0:eager:0', 'eager-unit', 0, 0, ZoneId::Hand));
        $this->fillPool($game, 6);

        $play = $this->playCard();
        $play->begin($game, 0, 'p0:eager:0', ChainItemKind::Permanent, PlayLocation::base());
        $eager = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($eager);
        self::assertFalse($eager->isExhausted(), 'rule 359.2.c remplacée : son texte la fait entrer PRÊTE');

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        $bare = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($bare);
        self::assertTrue($bare->isExhausted(), 'rule 359.2.c : une unité sans ce texte entre épuisée');
        self::assertFalse($eager->isExhausted(), 'et la première est toujours prête');
    }

    /**
     * **359.2.d remplacée dans l'AUTRE SENS** — « *This enters exhausted* », un Gear.
     *
     * ```
     * 359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
     * ```
     *
     * C'est la moitié que le champ `entersReady` existe pour porter : un booléen à une seule
     * valeur utile aurait été une présence, et la 359.2.d serait restée le seul défaut qu'une carte
     * ne peut pas contredire. `Iron Ballista` et `Scryer's Bloom` le contredisent au corpus.
     */
    public function test_a_gear_whose_text_says_so_enters_exhausted_where_the_default_enters_ready(): void
    {
        $game = $this->board(runes: 6);
        $game->player(0)->hand->add(new CardInstance('p0:ballista:0', 'stubborn-gear', 0, 0, ZoneId::Hand));
        $game->player(0)->hand->add(new CardInstance('p0:gear:0', 'a-gear', 0, 0, ZoneId::Hand));
        $this->fillPool($game, 6);

        $play = $this->playCard();
        $play->begin(
            $game,
            0,
            'p0:ballista:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            isNonUnitGear: true,
        );
        $ballista = $play->complete($game, 0, new CardCost(3, 0), isNonUnitGear: true);

        self::assertNotNull($ballista);
        self::assertTrue($ballista->isExhausted(), 'rule 359.2.d remplacée : son texte le fait entrer ÉPUISÉ');

        $play->begin($game, 0, 'p0:gear:0', ChainItemKind::Permanent, PlayLocation::base(), isNonUnitGear: true);
        $bare = $play->complete($game, 0, new CardCost(3, 0), isNonUnitGear: true);

        self::assertNotNull($bare);
        self::assertFalse($bare->isExhausted(), 'rule 359.2.d : un gear sans ce texte entre prêt');
    }

    /**
     * **370.2 / 478 — deux sources qui se contredisent sur une même entrée sont NOMMÉES, jamais
     * tranchées** ({@see \App\Plugin\Riftbound\Game\Play\PlayCard} `#un-seul-etat`).
     *
     * Aucune carte du corpus ne produit ce cas — mesuré à la task-85 : les trois Gear qui écrivent
     * « *enters exhausted* » ne portent pas `[Accelerate]`, qui ne s'imprime que sur des unités.
     * Le plateau est donc monté à la main, et c'est justement ce que le test vaut : le jour où une
     * carte l'écrira, l'ordre du contrôleur (478) devra être écrit au lieu d'être supposé.
     */
    /**
     * **363 / 740.1.a — « *Other friendly units enter ready* »** (`Magma Wurm`, task-85 T2) : une
     * passive AMIE décide de l'entrée d'une AUTRE carte, relue au moment où celle-ci arrive.
     *
     * ```
     * 363.     Passive Abilities apply as long as their source is on the board.
     * 740.1.a. A "friendly" object is an object controlled by the same player.
     * ```
     *
     * **Le témoin est le MÊME plateau AVANT la source**, ce qui est la seule façon de prouver que
     * c'est bien la passive qui décide : la première unité entre épuisée (359.2.c), on pose le Wurm,
     * et la seconde entre prête sans qu'une ligne de la carte n'ait changé.
     */
    public function test_a_friendly_passive_makes_a_later_unit_enter_ready(): void
    {
        $game = $this->board(runes: 9, hand: 2);
        $game->player(0)->hand->add(new CardInstance('p0:wurm:0', 'wurm', 0, 0, ZoneId::Hand));
        $this->fillPool($game, 9);

        $play = $this->playCard();

        $play->begin($game, 0, 'p0:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        $before = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($before);
        self::assertTrue($before->isExhausted(), 'rule 359.2.c : sans la passive, elle entre épuisée');

        $play->begin($game, 0, 'p0:wurm:0', ChainItemKind::Permanent, PlayLocation::base());
        $wurm = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($wurm);
        self::assertTrue($wurm->isExhausted(), '« *Other* » : la source est hors de sa propre passive');

        $play->begin($game, 0, 'p0:unit:1', ChainItemKind::Permanent, PlayLocation::base());
        $after = $play->complete($game, 0, new CardCost(3, 0));

        self::assertNotNull($after);
        self::assertFalse($after->isExhausted(), 'rule 363 : la passive amie la fait entrer PRÊTE');
    }

    /**
     * **740.1.a — une passive amie ne traverse pas la table**, et le balayage seul le garantit :
     * il ne visite que les objets du contrôleur de la carte qui entre.
     */
    public function test_a_friendly_passive_does_not_reach_the_other_seat(): void
    {
        $game = $this->board(runes: 6);
        $game->player(0)->base->add(new CardInstance('p0:wurm:0', 'wurm', 0, 0, ZoneId::Base));
        $game->player(1)->hand->add(new CardInstance('p1:unit:0', 'a-unit', 1, 1, ZoneId::Hand));

        for ($i = 0; $i < 6; ++$i) {
            $game->player(1)->base->add(new CardInstance(sprintf('p1:rune:%d', $i), 'fury-rune', 1, 1, ZoneId::Base));
        }

        $this->fillPool($game, 6, seatIndex: 1);

        $play = $this->playCard();
        $play->begin($game, 1, 'p1:unit:0', ChainItemKind::Permanent, PlayLocation::base());
        $enemy = $play->complete($game, 1, new CardCost(3, 0));

        self::assertNotNull($enemy);
        self::assertTrue($enemy->isExhausted(), 'rule 740.1.a : la passive du siège 0 ne la vise pas');
    }

    public function test_a_declared_cost_that_contradicts_the_printed_entry_state_is_refused(): void
    {
        // Le montage du témoin de `[Accelerate]` mot pour mot : 3 Energy au pool et une rune Fury
        // recyclée, de quoi payer le surcoût de la 805.1.b.
        $game = $this->board(runes: 6);
        $game->player(0)->hand->add(new CardInstance('p0:ballista:0', 'stubborn-gear', 0, 0, ZoneId::Hand));
        $this->fillPool($game, 3);

        $adds = new AddAbilities($this->cleanup());
        $adds->recycle($game, 0, 'p0:rune:3', 'fury');
        $adds->recycle($game, 0, 'p0:rune:4', 'fury');

        $play = $this->playCard();
        $play->begin(
            $game,
            0,
            'p0:ballista:0',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            declaredCosts: [AdditionalCost::Accelerate],
            offeredCosts: [AdditionalCost::Accelerate],
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageMatches('/370\.2/');

        $play->complete($game, 0, new CardCost(1, 0, ['fury']));
    }

    private function board(int $runes, int $hand = 1): Boardgame
    {
        $game = Boardgame::newDuel('m-play', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        for ($i = 0; $i < $hand; $i++) {
            $game->player(0)->hand->add(
                new CardInstance(sprintf('p0:unit:%d', $i), 'a-unit', 0, 0, ZoneId::Hand),
            );
        }
        for ($i = 0; $i < $runes; $i++) {
            $game->player(0)->base->add(
                new CardInstance(sprintf('p0:rune:%d', $i), 'fury-rune', 0, 0, ZoneId::Base),
            );
        }

        return $game;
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
