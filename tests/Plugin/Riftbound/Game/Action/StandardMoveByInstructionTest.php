<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Action;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\StandardMove;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Le Move PAR EFFET** (449) — où il peut envoyer, et ce qu'il déclenche en arrivant (task-73 T1).
 *
 * Le pendant de `StandardMoveTest` pour l'autre appelant de `complete()`, et ce fichier vérifie
 * exactement ce que la Base n'exerçait pas : `moveToBase()` était le seul client de
 * `byInstruction()` depuis la task-53, donc **aucun** test n'avait jamais vu ce que la 450, la 451
 * et la 452 font d'une destination Battlefield atteinte par un effet.
 */
final class StandardMoveByInstructionTest extends TestCase
{
    /**
     * **446.1 — « *from any space on the Board to another* », et rien de moins.**
     *
     * La liste d'un Move par effet n'est PAS celle de la 144.4 : depuis un Battlefield, elle porte
     * la Base **et l'autre Battlefield**, alors que le Standard Move exigerait `[Ganking]`
     * (144.4.c.1). La 810.1.c.1 ne parle que du Standard Move, donc l'unité n'a besoin d'aucun
     * mot-clef ici (`StandardMove` `#pas-la-144-4`).
     */
    public function test_an_effect_may_send_a_unit_from_one_battlefield_to_another_without_ganking(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBattlefield($game, 0, 0);

        $destinations = array_map(
            static fn (PlayLocation $l): string => $l->id(),
            $this->move()->destinationsByInstruction($game, $unit),
        );

        self::assertSame(['base', 'battlefield:1'], $destinations, 'rule 446.1');
        self::assertSame(
            ['base'],
            array_map(
                static fn (PlayLocation $l): string => $l->id(),
                $this->move()->destinations($game, 0, $unit),
            ),
            'rule 144.4.c.1 : le Standard Move, lui, n\'atteint l\'autre Battlefield qu\'avec [Ganking]',
        );
    }

    /** **446.1 — l'ORIGINE n'est jamais une destination** : « *to **another** space* ». */
    public function test_the_origin_is_never_offered(): void
    {
        $game = $this->board();

        $atBase = $this->unitAtBase($game, 0);
        self::assertSame(
            ['battlefield:0', 'battlefield:1'],
            array_map(
                static fn (PlayLocation $l): string => $l->id(),
                $this->move()->destinationsByInstruction($game, $atBase),
            ),
            'rule 446.1 : la Base d\'où elle vient est exclue',
        );
    }

    /**
     * **La question a TOUJOURS au moins deux réponses en Duel**, ce qui est ce qui rend la
     * 355.10.d.2 sans occupant ici (« une question à réponse unique ne se pose pas »).
     *
     * Écrit quand même, pour le jour où un `toZone.location.filter` (T2) ne laissera qu'une case.
     */
    public function test_a_duel_board_always_offers_at_least_two_destinations(): void
    {
        $game = $this->board();

        self::assertGreaterThanOrEqual(2, count($this->move()->destinationsByInstruction($game, $this->unitAtBase($game, 0))));
        self::assertGreaterThanOrEqual(2, count($this->move()->destinationsByInstruction($game, $this->unitAtBattlefield($game, 0, 1))));
    }

    /**
     * **450 — une unité amie posée sur un Battlefield adverse non contesté le CONTESTE**, et le
     * Move par effet l'obtient gratuitement : les deux appelants passent par `complete()`
     * (`StandardMove` `#la-meme-machinerie`).
     */
    public function test_arriving_by_an_effect_contests_the_destination(): void
    {
        $game = $this->board();
        $game->battlefieldAt(1)->setController(1);

        $unit = $this->unitAtBase($game, 0);
        self::assertTrue($this->move()->byInstruction($game, $unit, PlayLocation::battlefield(1)));

        self::assertTrue($game->battlefieldAt(1)->isContested(), 'rule 450');
        self::assertSame(0, $game->battlefieldAt(1)->contestedBy(), 'rule 464.2.c.1 : l\'index du siège');
    }

    /**
     * **451 / 452 — arriver là où l'adversaire garnisonne met le lieu en Showdown**, et le
     * constat est fait **à la résolution** plutôt qu'après un Cleanup de plus : `complete()` rend
     * le Cleanup Outstanding dans le même geste (453).
     */
    public function test_arriving_where_the_enemy_stands_stages_a_showdown(): void
    {
        $game = $this->board();
        $this->unitAtBattlefield($game, 1, 1);

        self::assertFalse($game->battlefieldAt(1)->showdownIsStaged(), 'rien avant le Move');

        $this->move()->byInstruction($game, $this->unitAtBase($game, 0), PlayLocation::battlefield(1));

        self::assertTrue($game->battlefieldAt(1)->showdownIsStaged(), 'rule 451');
    }

    /** **453 — le cri part, avec le CONTRÔLEUR de l'unité déplacée et son instance** (189). */
    public function test_a_move_by_instruction_still_shouts_move_completed(): void
    {
        $game = $this->board();
        $unit = $this->unitAtBase($game, 0);

        $this->move()->byInstruction($game, $unit, PlayLocation::battlefield(0));

        $events = array_values(array_filter(
            $game->pendingEvents(),
            static fn ($e): bool => $e->event === GameEvent::MoveCompleted,
        ));

        self::assertCount(1, $events, 'rule 453');
        self::assertSame($unit->instanceId, $events[0]->sourceInstanceId, 'rule 383.4.a : laquelle a bougé');
        self::assertSame(0, $events[0]->seatIndex, 'rule 189 : le contrôleur, pas l\'auteur de l\'effet');
    }

    /**
     * **446.1 — ce qui n'est sur aucune Location du Board n'a rien à déplacer.**
     *
     * Une liste vide, jamais une levée : l'appelant est une résolution, et la 359.3.e.5 laisse
     * simplement l'instruction tomber (`PlayCard` `#la-location-demandee`).
     */
    public function test_a_card_that_left_the_board_offers_no_destination_and_refuses_nothing(): void
    {
        $game = $this->board();
        $gone = new CardInstance('p0:gone', 'a-unit', 0, 0, ZoneId::Trash);

        self::assertSame([], $this->move()->destinationsByInstruction($game, $gone));
        self::assertFalse($this->move()->byInstruction($game, $gone, PlayLocation::base()));
    }

    private function move(): StandardMove
    {
        $printed = new DeclaredCharacteristics([], []);

        return new StandardMove(
            new Cleanup(new LayersResolver($printed), new Kill(new ZoneTransfer())),
            new KeywordsResolver($printed),
            new PermissionRestrictions($printed),
            new PermissionGrants($printed),
        );
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-move-instr', 'Alice', 'Bo', rngSeed: 7);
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

    private function unitAtBase(Boardgame $game, int $seat): CardInstance
    {
        $unit = new CardInstance(sprintf('p%d:unit', $seat), 'a-unit', $seat, $seat, ZoneId::Base);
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
