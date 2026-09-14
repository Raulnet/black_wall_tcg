<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Decision\Showdown\ShowdownActionKind;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use App\Plugin\Riftbound\Service\GameSetup\ShowdownViewFactory;
use PHPUnit\Framework\TestCase;

/**
 * **Ce que la fabrique LIT du plateau, et qu'aucune politique n'a le droit de lire elle-même**
 * ({@see ShowdownViewFactory} `#il-lit-le-plateau`, [ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
 *
 * <a id="pourquoi-un-test"></a>
 * **Il existe parce que `first_showdown_play` ne lit pas ces trois entiers** : un champ que la
 * seule politique de la tranche ignore attendrait son premier lecteur pour se voir faux. Le ⚖️ n°1
 * de la task-115 les demande — une vue de Showdown porte le lieu et ses garnisons —, donc ils sont
 * **vérifiés** plutôt que promis.
 */
final class ShowdownViewFactoryTest extends TestCase
{
    private const UNIT = 'ogn-049-298';

    /**
     * 335 / 190.3.a.1 — le lieu du Showdown, et une garnison par camp.
     *
     * Le siège interrogé est le **1**, donc `friendlyUnits` compte les siennes : lire les deux
     * comptes dans l'autre sens rendrait « je suis en supériorité » pour « je suis débordé ».
     */
    public function test_it_reads_the_battlefield_of_the_showdown_and_both_garrisons(): void
    {
        $board = $this->boardWithAShowdownAt(1, friendly: 2, enemy: 3);

        $view = (new ShowdownViewFactory())->build($board, 1, [
            ['id' => RiftboundTurnActions::PASS_FOCUS, 'type' => 'showdown', 'rule' => '347.2'],
            ['id' => 'play:p1:x:0', 'type' => 'showdown', 'rule' => '347.1'],
            ['id' => 'activate:p1:y:0', 'type' => 'showdown', 'rule' => '347.1'],
        ]);

        self::assertSame(1, $view->seatIndex);
        self::assertSame(1, $view->battlefieldIndex, 'rule 335 — le lieu que le Showdown nomme');
        self::assertSame(2, $view->friendlyUnits, 'les unités du siège INTERROGÉ');
        self::assertSame(3, $view->enemyUnits, 'celles de tous les autres sièges, additionnées');

        // `#kindOf` — les trois genres sont classés par les parseurs de `RiftboundTurnActions`, dans
        // l'ordre exact où `RiftboundShowdownAction::perform()` les exécute.
        self::assertSame(
            [ShowdownActionKind::Pass, ShowdownActionKind::Play, ShowdownActionKind::Activate],
            array_map(static fn ($offered) => $offered->kind, $view->actions),
        );
    }

    /**
     * **Sans Showdown ouvert, elle LÈVE** plutôt que de rendre un lieu par défaut : un `-1` ferait
     * décider une politique sur une case qui n'existe pas, et l'attente `showdown` (308.1.a) ne
     * s'ouvre jamais sans Showdown.
     */
    public function test_it_raises_when_no_showdown_is_open(): void
    {
        $board = Boardgame::newDuel('m-view-factory', 'Seat zero', 'Seat one', rngSeed: 115);
        $board->setBattlefields([
            new Battlefield($this->instance(0, self::UNIT, 200)),
            new Battlefield($this->instance(1, self::UNIT, 201)),
        ]);

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 347');

        (new ShowdownViewFactory())->build($board, 1, []);
    }

    private function boardWithAShowdownAt(int $index, int $friendly, int $enemy): Boardgame
    {
        $board = Boardgame::newDuel('m-view-factory', 'Seat zero', 'Seat one', rngSeed: 115);
        $board->setBattlefields([
            new Battlefield($this->instance(0, self::UNIT, 200)),
            new Battlefield($this->instance(1, self::UNIT, 201)),
        ]);

        for ($copy = 0; $copy < $friendly; $copy++) {
            $board->battlefieldAt($index)->units->add($this->instance(1, self::UNIT, 300 + $copy));
        }
        for ($copy = 0; $copy < $enemy; $copy++) {
            $board->battlefieldAt($index)->units->add($this->instance(0, self::UNIT, 400 + $copy));
        }

        $board->beginShowdown(new Showdown($index));

        return $board;
    }

    private function instance(int $seat, string $cardId, int $copy): CardInstance
    {
        return new CardInstance(
            sprintf('p%d:%s:%d', $seat, $cardId, $copy),
            $cardId,
            $seat,
            $seat,
            ZoneId::Battlefield,
        );
    }
}
