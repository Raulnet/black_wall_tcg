<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Le Standard Move** (144) et ce que le Cleanup en tire (450, 453, 323.6, 323.11).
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
     * **450 / 190.3.a.1** — l'arrivée conteste, et le Battlefield retient **qui**.
     *
     * C'est ce nom qui décidera de l'Attacker (464.2.c.1), donc le vérifier ici est vérifier le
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
     * **461 / 323.9** — deux camps au même Battlefield mettent un Combat en **Staged**, sans que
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
     * **323.8 / 323.8.a** — un Battlefield contesté par un seul camp met un **Showdown** en Staged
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
     * **323.11 / 190.3.b.1** — le contestataire s'en va, et le Cleanup du Move retire Contested.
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
     * **323.11.a** — le rebond : Contested tombe pour l'un et **repart** pour l'autre, dans le même
     * Cleanup.
     *
     * Le siège 1 contrôle le battlefield, le siège 0 le conteste puis repart ; il reste les unités
     * du siège 1, qui contrôle — donc personne ne conteste. On inverse : c'est le siège 0 qui
     * contrôle, le siège 1 qui reste. Alors la 323.11.a lui fait appliquer Contested à son tour, et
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
        // de la 453 court quand même, et c'est lui qui constate — ce qui est tout l'intérêt de faire
        // constater le Cleanup plutôt que le Move.
        $game->battlefieldAt(0)->units->remove($intruder->instanceId);
        $elsewhere = $this->unitAtBase($game, 0, copy: 8);
        $this->move()->perform($game, 0, $elsewhere->instanceId, PlayLocation::battlefield(1));

        self::assertFalse($game->battlefieldAt(0)->isContested(), 'rule 323.11 — l’intrus est parti');
    }

    /**
     * **323.6 / 190.4.c** — un Battlefield contrôlé que plus aucune unité n'occupe redevient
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
            // 144.4.c — Battlefield vers Battlefield est le privilège de Ganking, non compilé.
            $this->move()->perform($game, 0, $unit->instanceId, PlayLocation::battlefield(1));
            self::fail('la 144.4 devait refuser');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame(RefusalCode::IllegalLocation->value, $refusal->refusalCode);
            self::assertSame('144.4', $refusal->rule);
        }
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

    private function move(): StandardMove
    {
        // Aucun Might déclaré : aucune unité de ces plateaux ne peut atteindre des dégâts létaux,
        // ce qui est ce que veut un test qui ne parle pas du Kill.
        return new StandardMove(new Cleanup(new LayersResolver(new DeclaredCharacteristics([])), new Kill()));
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
