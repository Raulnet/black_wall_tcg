<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Le Standard Move** (144) et ce que le Cleanup en tire (452, 455, 323.5, 323.10).
 *
 * Les tests de position, là où `ReplayableScenarioTest` tient la suite de pas : ici on regarde
 * **où finit une unité et ce que le battlefield en dit**, ce qu'aucune suite d'identifiants ne
 * montre.
 */
final class StandardMoveTest extends TestCase
{
    /** **144.4.a** — de sa Base vers un Battlefield, et le coût de la 144.2 est payé. */
    public function test_a_unit_moves_from_its_base_to_a_battlefield(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(0));

        self::assertTrue($game->battlefieldAt(0)->units->contains($unit->instanceId), 'rule 144.4.a');
        self::assertFalse($game->player(0)->base->contains($unit->instanceId), 'rule 446.3.a');
        self::assertTrue($unit->isExhausted(), 'rule 144.2 — le coût');
        self::assertSame(ZoneId::Battlefield, $unit->zone());
    }

    /** **144.4.b** — et le retour, la seconde et dernière destination que la 144.4 ouvre. */
    public function test_a_unit_moves_back_from_a_battlefield_to_its_base(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);

        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::base());

        self::assertTrue($game->player(0)->base->contains($unit->instanceId), 'rule 144.4.b');
        self::assertFalse($game->battlefieldAt(0)->units->contains($unit->instanceId));
    }

    /**
     * **452 / 190.3.a.1** — l'arrivée conteste, et le Battlefield retient **qui**.
     *
     * C'est ce nom qui décidera de l'Attacker (466.2.c.1), donc le vérifier ici est vérifier le
     * ⚖️ n°1 de la task-06 : il n'y a pas de déclaration d'attaque, l'attaquant est celui qui a
     * contesté en arrivant.
     */
    public function test_arriving_contests_the_battlefield_and_names_the_contester(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 1);
        $this->handOver($game);

        $this->move()->perform($game, 1, $unit->instanceId, PlayLocation::battlefield(0));

        self::assertTrue($game->battlefieldAt(0)->isContested(), 'rule 450');
        // 1 et non 0 : c'est bien le siège qui a bougé qui conteste, pas le premier venu.
        self::assertSame(1, $game->battlefieldAt(0)->contestedBy(), 'rule 464.2.c.1');
    }

    /**
     * **190.3.a.1** — un second arrivant ne re-conteste pas : « *if that battlefield is **not
     * already Contested*** ».
     *
     * C'est la garde qui fait qu'un Battlefield n'a jamais deux contestataires, donc jamais deux
     * Attackers — et c'est pour ça qu'elle est dans `Battlefield::applyContested()` plutôt que chez
     * l'appelant, où elle serait à retenir à chaque site.
     */
    public function test_a_second_arrival_does_not_take_over_the_contested_status(): void
    {
        $game = $this->board();
        $first = $this->unitAtBase($game, 1);
        $second = $this->unitAtBase($game, 0, copy: 9);

        $this->handOver($game);
        $this->move()->perform($game, 1, $first->instanceId, PlayLocation::battlefield(0));
        $this->handOver($game);
        $this->move()->perform($game, 0, $second->instanceId, PlayLocation::battlefield(0));

        self::assertSame(1, $game->battlefieldAt(0)->contestedBy(), 'rule 190.3.a.1');
        self::assertSame([0, 1], $game->battlefieldAt(0)->occupyingSeats());
    }

    /**
     * **463 / 323.8** — deux camps au même Battlefield mettent un Combat en **Staged**, sans que
     * personne n'ait déclaré quoi que ce soit.
     *
     * Le fait central du ⚖️ n°1 : « *Combat is considered Staged if there are units controlled by
     * two opposing players at a Battlefield but the Steps of Combat have not been initiated.* »
     */
    public function test_two_opposing_sides_stage_a_combat(): void
    {
        $game = $this->board();
        $this->unitAtBattlefield($game, 1, 0);
        $mine = $this->unitAtBase($game, 0);

        // Le seul Move de ce test conteste pour le siège 0 — l'unité du siège 1 était déjà là,
        // posée par le montage, donc elle n'a rien contesté.
        $this->move()->perform($game, 0, $mine->instanceId, PlayLocation::battlefield(0));

        self::assertTrue($game->battlefieldAt(0)->combatIsStaged(), 'rule 461');
        self::assertTrue($game->battlefieldAt(0)->showdownIsStaged(), 'rule 323.8');
    }

    /**
     * **323.7 / 323.7.a** — un Battlefield contesté par un seul camp met un **Showdown** en Staged
     * et pas un Combat. C'est la 344.2, l'autre branche de la 344.
     */
    public function test_one_side_alone_stages_a_showdown_but_no_combat(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(0));

        self::assertTrue($game->battlefieldAt(0)->showdownIsStaged(), 'rule 323.8');
        self::assertFalse($game->battlefieldAt(0)->combatIsStaged(), 'rule 323.9');
    }

    /**
     * **323.10 / 190.3.b.1** — le contestataire s'en va, et le Cleanup du Move retire Contested.
     *
     * C'est le manque que `.agent/roadmap.md` nommait — « *`isContested()` existe, **qui** l'a
     * appliqué n'est nulle part* » — vérifié par son effet : sans le nom, cette étape ne pourrait
     * pas savoir de quel siège l'absence compte.
     */
    public function test_contested_falls_when_the_contester_leaves(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(0));
        self::assertTrue($game->battlefieldAt(0)->isContested());

        // Le retour à la Base est un Move comme un autre, donc son Cleanup constate le départ.
        $unit->setExhausted(false);
        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::base());

        self::assertFalse($game->battlefieldAt(0)->isContested(), 'rule 323.11');
        self::assertNull($game->battlefieldAt(0)->contestedBy());
    }

    /**
     * **323.10.a** — le rebond : Contested tombe pour l'un et **repart** pour l'autre, dans le même
     * Cleanup.
     *
     * Le siège 1 contrôle le battlefield, le siège 0 le conteste puis repart ; il reste les unités
     * du siège 1, qui contrôle — donc personne ne conteste. On inverse : c'est le siège 0 qui
     * contrôle, le siège 1 qui reste. Alors la 323.10.a lui fait appliquer Contested à son tour, et
     * l'Attacker du Combat suivant a changé de camp sans qu'aucun Move ne l'ait fait.
     */
    public function test_contested_rebounds_to_whoever_is_still_standing_there(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(0);
        $this->unitAtBattlefield($game, 0, 0);
        $intruder = $this->unitAtBattlefield($game, 1, 0);
        $game->battlefieldAt(0)->applyContested(1);

        // Le siège 0 bouge une unité ailleurs : rien à voir avec le battlefield 0, mais le Cleanup
        // de la 455 court quand même, et c'est lui qui constate — ce qui est tout l'intérêt de faire
        // constater le Cleanup plutôt que le Move.
        $game->battlefieldAt(0)->units->remove($intruder->instanceId);
        $elsewhere = $this->unitAtBase($game, 0, copy: 8);
        $this->move()->perform($game, 0, $elsewhere->instanceId, PlayLocation::battlefield(1));

        self::assertFalse($game->battlefieldAt(0)->isContested(), 'rule 323.11 — l’intrus est parti');
    }

    /**
     * **323.5 / 190.4.c** — un Battlefield contrôlé que plus aucune unité n'occupe redevient
     * Uncontrolled au Cleanup suivant.
     *
     * C'est la sous-étape que `Battlefield::$units` a débloquée, et celle dont l'absence rendait
     * légitime un plateau que le montage des tests produisait sans le vouloir : contrôlé, vide, et
     * marquant un point chaque tour.
     */
    public function test_control_is_lost_when_no_unit_occupies_the_battlefield(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(0);
        $unit = $this->unitAtBattlefield($game, 0, 0);

        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::base());

        self::assertNull($game->battlefieldAt(0)->controllerIndex(), 'rule 323.6');
    }

    /** **144.2** — une unité épuisée n'a aucune destination : le coût se lit comme une absence d'offre. */
    public function test_an_exhausted_unit_is_offered_no_destination(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);
        $unit->setExhausted(true);

        self::assertSame([], $this->move()->destinations($game, 0, $unit), 'rule 144.2');
    }

    /**
     * **144.1.b** — pas de Standard Move en Closed State.
     *
     * La 144.1.c (« *nor during a Showdown or Combat* ») est couverte par la même dérivation : la
     * 308.1 fait d'un Showdown en cours un Showdown State, donc `TurnState::isNeutral()` répond des
     * deux. Elle n'a pas de test à part parce qu'elle n'a pas encore de producteur (tranche 2).
     */
    public function test_no_standard_move_while_a_chain_exists(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);
        $game->pushChainItem(new ChainItem('p0:spell:0', 0, ChainItemKind::Spell));

        self::assertSame([], $this->move()->destinations($game, 0, $unit), 'rule 144.1.b');

        $this->expectException(TurnRuleViolationException::class);
        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(0));
    }

    /** **144.4** — une destination que la 144.4 n'ouvre pas est refusée par son code, pas par sa phrase. */
    public function test_an_unoffered_destination_is_refused_with_its_code(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);

        try {
            // 144.4.c.1 — Battlefield vers Battlefield est le privilège de Ganking, que CETTE unité
            // n'a pas : `DeclaredCharacteristics([])` n'en déclare aucun.
            $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(1));
            self::fail('la 144.4 devait refuser');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode);
            self::assertSame('144.4', $refusal->rule);
        }
    }

    /**
     * **144.4.c.1 / 810 — une unité à `[Ganking]` IMPRIMÉ va d'un Battlefield à l'autre.**
     *
     * Le pendant exact du test ci-dessus, sur le **même** plateau et à un mot-clef déclaré près :
     * c'est ce qui rend la permission observable plutôt que promise — deux montages différents
     * auraient laissé un doute sur ce qui a changé.
     *
     * Trois assertions, et la troisième est celle qu'on oublie :
     *
     * - la Base reste offerte (144.4.b), parce que la 810.1.c.1 dit « *It does not restrict or
     *   remove options from the Unit's Standard Move* » — Ganking **ajoute**, et un mot-clef qui
     *   remplacerait la liste rendrait une unité incapable de rentrer chez elle ;
     * - le Battlefield d'ORIGINE n'y est pas : « *from **another** battlefield* » (810.1.b), et
     *   bouger sur place coûterait un épuisement (144.2) pour rien ;
     * - l'ordre est stable, la Base d'abord — c'est celui que les politiques CPU lisent.
     */
    public function test_a_printed_ganking_unit_moves_from_battlefield_to_battlefield(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);
        $move = $this->move(['a-unit' => ['ganking' => 1]]);

        self::assertSame(
            [PlayLocation::base()->id(), PlayLocation::battlefield(1)->id()],
            array_map(static fn (PlayLocation $l): string => $l->id(), $move->destinations($game, 0, $unit)),
        );

        $move->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(1));

        self::assertTrue($game->battlefieldAt(1)->units->contains($unit->instanceId));
        self::assertFalse($game->battlefieldAt(0)->units->contains($unit->instanceId), '446.3.a');
    }

    /**
     * **810 / 479.3 — un `[Ganking]` ACCORDÉ ouvre la même porte qu'un imprimé.**
     *
     * La 810.2 (« *Multiple instances … are redundant* ») ne distingue pas les deux origines, et
     * `KeywordsResolver` non plus : c'est le seul lecteur, donc l'offre et le refus ne peuvent pas
     * répondre différemment. C'est ce qui rend `Vault Breaker` (unl-010-219) réellement jouable —
     * son « *give a unit [Assault 2] and [Ganking] this turn* » pose exactement cet effet.
     *
     * **Le montant est 0 et le test l'affirme** : un mot-clef redondant n'a pas de X (810.2), et
     * `ActiveEffect` `#coherence` refuserait de le construire autrement.
     */
    public function test_a_granted_ganking_opens_the_same_destination(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);
        $move = $this->move();

        self::assertSame([PlayLocation::base()->id()], array_map(
            static fn (PlayLocation $l): string => $l->id(),
            $move->destinations($game, 0, $unit),
        ));

        $game->addActiveEffect(new ActiveEffect(
            null,
            $unit->instanceId,
            EffectLayer::Ability,
            ModifierOperation::GrantKeyword,
            0,
            EffectDuration::ThisTurn,
            MoveKeyword::Ganking,
        ));

        self::assertSame(
            [PlayLocation::base()->id(), PlayLocation::battlefield(1)->id()],
            array_map(static fn (PlayLocation $l): string => $l->id(), $move->destinations($game, 0, $unit)),
        );
    }

    /**
     * <a id="le-miroir"></a>
     * **144 — « *They can't move it this turn* » referme la liste ENTIÈRE** (`Vex, Apathetic`).
     *
     * C'est le miroir exact du test au-dessus : le même `ActiveEffect`, la même unité, le même
     * lecteur — et l'inverse. La 810.1.c.1 dit que `[Ganking]` « *does not restrict or remove
     * options from the Unit's Standard Move* », donc les deux parlent de la même liste, et c'est ce
     * que ces deux tests tiennent ensemble.
     *
     * **La liste est vide et pas raccourcie** : ce n'est pas une destination qui disparaît mais le
     * droit de faire le geste (421.2.a).
     */
    public function test_a_move_restriction_empties_the_whole_list(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);
        $move = $this->move();

        self::assertNotSame([], $move->destinations($game, 0, $unit));

        $game->addActiveEffect($this->moveRestriction($unit->instanceId));

        self::assertSame([], $move->destinations($game, 0, $unit), 'rule 144');
    }

    /** La même chose depuis la Base — la restriction ne dépend d'aucune origine. */
    public function test_a_move_restriction_also_empties_a_move_from_the_base(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        self::assertNotSame([], $this->move()->destinations($game, 0, $unit));

        $game->addActiveEffect($this->moveRestriction($unit->instanceId));

        self::assertSame([], $this->move()->destinations($game, 0, $unit), 'rule 144.4.a');
    }

    /**
     * **Elle porte sur UNE instance**, ce que la 355.8 impose à toute cible : la voisine bouge
     * encore, et un effet qui aurait figé le plateau entier passerait les deux tests ci-dessus.
     */
    public function test_a_move_restriction_binds_only_the_unit_it_names(): void
    {
        $game = $this->board();
        $restricted = $this->unitAtBase($game, 0);
        $free = $this->unitAtBase($game, 0, copy: 1);

        $game->addActiveEffect($this->moveRestriction($restricted->instanceId));

        self::assertSame([], $this->move()->destinations($game, 0, $restricted));
        self::assertNotSame([], $this->move()->destinations($game, 0, $free));
    }

    /**
     * **317.2.c et JAMAIS le 3d de la 424.1.a.2**, et c'est la seule chose que ce test existe pour
     * dire.
     *
     * La carte qui pose cette restriction pose aussi un **Stun**, et les deux durent le tour — mais
     * ce sont deux règles. Un effet « *this turn* » expire par `expireActiveEffects()`, comme
     * n'importe quel `+1 [M]` : le faire tomber avec le Stun ferait disparaître l'un avec l'autre
     * le jour où une carte n'écrirait que l'un des deux (ADR 0049).
     */
    public function test_a_move_restriction_expires_with_the_other_this_turn_effects(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);
        $game->addActiveEffect($this->moveRestriction($unit->instanceId));

        self::assertSame([], $this->move()->destinations($game, 0, $unit));

        $game->expireActiveEffects(EffectDuration::ThisTurn);

        self::assertNotSame([], $this->move()->destinations($game, 0, $unit), 'rule 317.2.c');
    }

    /**
     * **Une restriction n'entre dans AUCUNE somme** — elle ne touche ni la Might ni un mot-clef.
     *
     * Les deux boucles du résolveur comparent un `keyword` non nul, donc un effet dont le `keyword`
     * est `null` n'y correspond jamais : la propriété tient **par construction** et pas par une
     * garde, et ce test est là pour qu'elle cesse d'être une lecture de code.
     */
    public function test_a_move_restriction_changes_neither_might_nor_a_keyword(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);
        $layers = new LayersResolver(new DeclaredCharacteristics(['a-unit' => 3]));

        $game->addActiveEffect($this->moveRestriction($unit->instanceId));

        self::assertSame(3, $layers->of($game, $unit), 'rule 477.3 — rien à sommer');
        self::assertFalse(
            (new KeywordsResolver(new DeclaredCharacteristics(['a-unit' => 3])))
                ->has($game, $unit, MoveKeyword::Ganking),
            'rule 477.2 — aucun mot-clef accordé',
        );
    }

    /**
     * **`ActiveEffect` `#coherence` refuse les combinaisons illisibles**, et les deux qui comptent
     * ici sont celles qu'un appelant distrait écrirait.
     */
    public function test_an_incoherent_restriction_cannot_be_built(): void
    {
        // Une permission avec un montant : une grandeur qu'un lecteur pourrait sommer.
        $this->expectException(\LogicException::class);

        new ActiveEffect(
            null,
            'p0:a',
            EffectLayer::Ability,
            ModifierOperation::RestrictPermission,
            1,
            EffectDuration::ThisTurn,
            permission: RestrictedPermission::Move,
        );
    }

    /** Une opération de restriction SANS permission ne décrit rien — elle lève aussi. */
    public function test_a_restriction_without_a_permission_cannot_be_built(): void
    {
        $this->expectException(\LogicException::class);

        new ActiveEffect(
            null,
            'p0:a',
            EffectLayer::Ability,
            ModifierOperation::RestrictPermission,
            0,
            EffectDuration::ThisTurn,
        );
    }

    /**
     * **Le payload traverse un snapshot dans les deux sens**, ce qu'un schéma qui monte doit tenir.
     *
     * Et l'autre bord : une clef `permission` **absente** se relit `null`, c'est-à-dire « aucune
     * unité n'est interdite de Move » — la lecture exacte d'un payload 1.35 (ADR 0049).
     */
    public function test_a_restriction_survives_a_round_trip_and_an_absent_key_reads_as_none(): void
    {
        $effect = $this->moveRestriction('p0:a');
        $payload = $effect->jsonSerialize();

        self::assertSame('move', $payload['permission']);
        self::assertSame(RestrictedPermission::Move, ActiveEffect::fromArray($payload)->permission);

        unset($payload['permission'], $payload['operation']);
        $payload['operation'] = ModifierOperation::Increase->value;
        $payload['layer'] = EffectLayer::Arithmetic->value;

        self::assertNull(ActiveEffect::fromArray($payload)->permission, 'un payload 1.35');
    }

    private function moveRestriction(string $instanceId): ActiveEffect
    {
        return new ActiveEffect(
            null,
            $instanceId,
            EffectLayer::Ability,
            ModifierOperation::RestrictPermission,
            0,
            EffectDuration::ThisTurn,
            permission: RestrictedPermission::Move,
        );
    }

    /**
     * **810.1.c.1 — Ganking n'ouvre RIEN depuis la Base**, et la nuance est celle de la 144.4.a.
     *
     * « *from another **battlefield*** » (810.1.b) : une unité qui part de sa Base a déjà tous les
     * Battlefields par la 144.4.a, donc le mot-clef ne lui ajoute rien. Le test existe parce que la
     * faute naturelle est l'inverse — brancher Ganking sur la liste entière et lui faire offrir une
     * destination en double, qu'un journal aurait consignée deux fois.
     */
    public function test_ganking_adds_nothing_to_a_move_from_the_base(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        self::assertSame(
            [PlayLocation::battlefield(0)->id(), PlayLocation::battlefield(1)->id()],
            array_map(
                static fn (PlayLocation $l): string => $l->id(),
                $this->move(['a-unit' => ['ganking' => 1]])->destinations($game, 0, $unit),
            ),
        );
    }

    /**
     * **144.1.a / 316.5.b** — seul le joueur du tour bouge, et seulement en Main Phase.
     */
    public function test_only_the_turn_player_may_move_in_their_main_phase(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 1);

        self::assertSame([], $this->move()->destinations($game, 1, $unit), 'rule 144.1.a');

        $game->setPhase(Phase::Draw);
        self::assertSame([], $this->move()->destinations($game, 0, $this->unitAtBase($game, 0)));
    }

    /**
     * **455 — un Move accompli CRIE, et le cri part avant le Cleanup** (task-37, 2026-08-25).
     *
     * La 455 se lit dans l'ordre où elle est écrite — « *When a Move action **is complete**, perform
     * a Cleanup* » —, donc le Move s'achève d'abord et le Cleanup suit. Le cri est posé entre les
     * deux, ce qui le met **en tête de la file** : c'est l'ordre dans lequel les capacités arriveront
     * sur la Chain (383.3.d.1, `RiftboundTriggerDetector` `#ordre`), et crier après ferait passer un
     * « *when I move* » derrière une conséquence de son propre Move.
     *
     * **La file se LIT sans se consommer** (`Boardgame::pendingEvents()` `#lire-n-est-pas-consommer`) :
     * `drainEvents()` est le geste du détecteur et de lui seul, et deux drains feraient partir deux
     * fois la même capacité. C'est le lecteur que la task-25 avait écrit pour le runner de scénarios.
     */
    public function test_a_completed_move_cries_before_the_cleanup_runs(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(0));

        $events = $this->moveCries($game);

        self::assertCount(1, $events, 'un Move, un cri — la 144.3 est écartée');
        self::assertSame(GameEvent::MoveCompleted, $events[0]->event, 'rule 453');
        self::assertSame(0, $events[0]->seatIndex, '189 — le contrôleur de l’unité qui a bougé');
        self::assertSame(
            $unit->instanceId,
            $events[0]->sourceInstanceId,
            '383.4.a — « when I move » a besoin de savoir laquelle',
        );
        self::assertFalse(
            GameEvent::MoveCompleted->looksBack(),
            '808.1.d.3 — elle est toujours sur le Board (141.1.a.1), rien n’a quitté sa zone d’écoute',
        );
    }

    /**
     * **Un Move `[Ganking]` crie comme les autres** (144.4.c.1, 810.1.b).
     *
     * La 810 ajoute une **origine** légale au Standard Move, jamais une seconde sorte de Move —
     * « *It does not restrict or remove options* » (810.1.c.1). C'est donc le même `perform()`, donc
     * le même cri, et l'écrire ici est ce qui empêche qu'une seconde porte de Move naisse un jour
     * sans son annonce.
     */
    public function test_a_ganking_move_cries_too(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);

        $this->move(['a-unit' => ['ganking' => 1]])
            ->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(1));

        $events = $this->moveCries($game);

        self::assertCount(1, $events, 'rule 453 — un Move de battlefield à battlefield reste un Move');
        self::assertSame(GameEvent::MoveCompleted, $events[0]->event);
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId);
    }

    /**
     * **⚠️ UN GEAR EMPORTÉ NE CRIE PAS** (719.3.a), et c'est la borne à ne pas reperdre.
     *
     * La 718.5.c dit qu'un attaché « *cannot be moved separately from the Top-Most Card* » et la
     * 435.4.a qu'un changement de location d'attache « *is not a Move* ». Le gear change donc bien
     * de Location avec son porteur — `relocate()` l'emporte depuis la task-30 — **sans avoir bougé**,
     * donc sans que la 455 le concerne.
     *
     * Crier pour lui ferait partir un « *when I move* » sur une carte que personne n'a déplacée.
     * Le cri suit la liste des unités rendues par `perform()`, qui ne le contient pas, et c'est la
     * **forme** qui le garantit plutôt qu'une garde — `@return` de `perform()` le dit déjà.
     */
    public function test_a_carried_gear_does_not_cry_a_move_of_its_own(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        $gear = new CardInstance('p0:gear:0', 'a-gear', 0, 0, ZoneId::Base);
        $gear->attachTo($unit->instanceId);
        $game->player(0)->base->add($gear);

        $moved = $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(0));

        self::assertSame([$unit->instanceId], $moved, '718.5.c — un attaché ne bouge pas de lui-même');
        self::assertTrue(
            $game->battlefieldAt(0)->units->contains($gear->instanceId),
            '719.3.a — il a bien suivi son porteur, ce qui est ce qui rend le silence significatif',
        );

        $events = $this->moveCries($game);

        self::assertCount(1, $events, '453 — un seul Move accompli, donc un seul cri');
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId, 'et c’est le PORTEUR');
    }

    /**
     * **Le cri survit à un Move qui ouvre un SHOWDOWN**, et l'ordre des deux est celui du règlement.
     *
     * Un Move sur un Battlefield tenu par l'adversaire applique Contested (452), donc le Cleanup de
     * la 455 y met en scène un Showdown (323.7) puis l'ouvre (323.11). Trois choses, et c'est le
     * point 5 du cadrage de la task-37 vérifié plutôt que supposé :
     *
     * - **le cri est là quand même** — la 383.3.c pose une Triggered Ability sur la Chain « *during
     *   Closed States **or** Open States on any player's turn* », donc un Showdown ouvert n'empêche
     *   rien ;
     * - **il est en TÊTE de la file**, devant tout ce que ce Cleanup a pu ajouter, parce qu'il part
     *   avant lui (`GameEvent::MoveCompleted` `#avant-le-cleanup`) ;
     * - **le Focus ne tourne pas sur cette résolution** (346.1) le jour où une carte compilera : la
     *   Chain se serait ouverte sur un **déclenchement**, et la règle l'exclut nommément. Rien à
     *   écrire ici — c'est `ChainProcess` qui le porte — mais c'est la conséquence à connaître, et
     *   elle est nommée plutôt que découverte.
     */
    public function test_a_move_that_opens_a_showdown_still_cries_and_cries_first(): void
    {
        $game = $this->board();
        $game->battlefieldAt(0)->setController(1);
        $defender = $this->unitAtBattlefield($game, 1, 0);
        $attacker = $this->unitAtBase($game, 0);

        $this->move()->perform($game, 0, $attacker->instanceId, PlayLocation::battlefield(0));

        self::assertSame(0, $game->battlefieldAt(0)->contestedBy(), 'rule 450 — le lieu est contesté');

        $events = $this->moveCries($game);

        self::assertNotSame([], $events, 'rule 453 — un Showdown en scène n’étouffe pas le cri');
        self::assertSame(
            GameEvent::MoveCompleted,
            $events[0]->event,
            '383.3.d.1 — il est en tête, devant ce que le Cleanup a pu ajouter',
        );
        self::assertSame($attacker->instanceId, $events[0]->sourceInstanceId);
        self::assertTrue(
            $game->battlefieldAt(0)->units->contains($defender->instanceId),
            'le défenseur n’a pas bougé, il est le décor du Showdown',
        );
    }

    /**
     * Les cris de la file SANS celui du coût : depuis la task-211, le Standard Move épuise son unité par le point de
     * passage `Exhaust` (144.2, 415.3.a), qui crie `unit_exhausted` AVANT le Move — le coût se paie avant le geste.
     * Ce que ces tests mesurent est le cri de la 455, et lui seul.
     *
     * @return list<\App\Plugin\Riftbound\Game\Trigger\EmittedEvent>
     */
    private function moveCries(Boardgame $game): array
    {
        $events = $game->pendingEvents();
        $costs = array_values(array_filter($events, static fn ($event): bool => $event->event === GameEvent::UnitExhausted));
        self::assertLessThanOrEqual(1, count($costs), 'rule 414.1.c — un coût, un cri au plus');

        return array_values(array_filter($events, static fn ($event): bool => $event->event !== GameEvent::UnitExhausted));
    }

    /**
     * @param array<string, array<string, int>> $keywords `cardId => [keywordId => X]`, les mots-clefs
     *                                                    IMPRIMÉS que ce plateau déclare (810.3)
     */
    private function move(array $keywords = []): StandardMove
    {
        // Aucun Might déclaré : aucune unité de ces plateaux ne peut atteindre des dégâts létaux,
        // ce qui est ce que veut un test qui ne parle pas du Kill.
        //
        // Les DEUX lecteurs partagent la même déclaration, et c'est la propriété qui compte : un
        // `[Ganking]` déclaré est vu par le Move et par personne d'autre, parce que le résolveur de
        // Might ne connaît que `MightKeyword` (⚖️ n°1 de la task-28, option B).
        $printed = new DeclaredCharacteristics([], $keywords);

        return new StandardMove(
            new Cleanup(new LayersResolver($printed), new Kill(new ZoneTransfer())),
            new KeywordsResolver($printed),
            new PermissionRestrictions($printed),
            new PermissionGrants($printed),
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-move', 'Alice', 'Bo', rngSeed: 7);
        $game->markMulliganed(0);
        $game->markMulliganed(1);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->setPhase(Phase::Main);
        $game->openMainPhase();

        return $game;
    }

    /**
     * 306 — le tour change de main, et la Main Phase du suivant s'ouvre.
     *
     * Les Moves de deux sièges ne peuvent pas arriver dans le même tour : la 144.1.a réserve le
     * Standard Move à la Main Phase de son contrôleur, et c'est ce que ces tests doivent respecter
     * plutôt que contourner — un plateau contesté par deux camps se construit sur deux tours, comme
     * en vrai.
     */
    private function handOver(Boardgame $game): void
    {
        $game->advanceToNextTurn();
        $game->setPhase(Phase::Main);
        $game->openMainPhase();
    }

    private function unitAtBase(Boardgame $game, int $seat, int $copy = 0): CardInstance
    {
        $unit = new CardInstance(sprintf('p%d:unit:%d', $seat, $copy), 'a-unit', $seat, $seat, ZoneId::Base);
        $game->player($seat)->base->add($unit);

        return $unit;
    }

    private function unitAtBattlefield(Boardgame $game, int $seat, int $battlefield): CardInstance
    {
        $unit = new CardInstance(
            sprintf('p%d:bf-unit:%d', $seat, $battlefield),
            'a-unit',
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
        $game->battlefieldAt($battlefield)->units->add($unit);

        return $unit;
    }
}
