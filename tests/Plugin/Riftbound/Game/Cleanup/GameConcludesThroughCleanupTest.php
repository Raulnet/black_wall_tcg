<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Cleanup;

use App\Plugin\Riftbound\Game\Action\BurnOut;
use App\Plugin\Riftbound\Game\Action\Channel;
use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Action\ExpireTurn;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Action\Ready;
use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Action\Recycle;
use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Action\TurnDraw;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Cleanup\Cleanup;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Turn\RiftboundTurnEngine;
use App\Plugin\Riftbound\Game\ZoneId;
use PHPUnit\Framework\TestCase;

/**
 * **Une partie entière se conclut toujours** — la non-régression que la task-05 devait à son
 * déplacement du Victory Check.
 *
 * <a id="pourquoi"></a>
 * ## Pourquoi ce test existe, et pourquoi il n'existait pas avant
 *
 * La conclusion d'une partie n'a **pas** changé de comportement, elle a changé de siège :
 * `ScoreHolds` ne demande plus la victoire, `Cleanup::victoryCheck()` (323.1) la demande partout.
 * Un déplacement pareil se vérifie d'une seule façon utile — en jouant une partie jusqu'au bout —
 * et rien ne le faisait : les tests du moteur de tour sont unitaires, position par position, et le
 * plus long scénario rejouable de la famille couvre trois tours.
 *
 * **Le chemin est celui de toute partie de ce moteur, et il n'y en a qu'un.** Sans Combat, aucun
 * Battlefield ne change de mains, donc `ScoreHolds` n'accorde jamais rien et les points ont une
 * source unique : la 432.2.c, l'adversaire qui gagne un point à chaque Burn Out. 432.3.a décrit la
 * boucle comme le comportement attendu — « *this will result in them burning out repeatedly, giving
 * 1 point to an opponent each time, until an opponent passes the Victory Score and wins the game* »
 * — et c'est mot pour mot ce que ce test déroule.
 *
 * <a id="deux-chemins"></a>
 * ## Deux chemins de victoire, et ils n'ont pas le même timing
 *
 * | Règle | Quand | Écrit dans |
 * |---|---|---|
 * | 432.3.c.1 | **immédiatement**, sans attendre un Cleanup | `BurnOut::forPlayer()` |
 * | 474 / 194.2 | au Cleanup suivant | `Cleanup::victoryCheck()` |
 *
 * C'est l'exception que le ⚖️ de la task-05 demandait de chercher, et elle est réelle. Ce test la
 * prend par le bout observable : la partie se termine, et elle se termine **pendant** la Draw
 * Phase du tour qui a fait franchir le seuil, jamais un pas plus tard.
 *
 * Les decks sont minuscules pour que la boucle s'atteigne en quelques tours au lieu de trente-cinq.
 * Ce que ça change n'est pas la règle mais le temps du test — la 432.1 se déclenche sur « plus de
 * cartes que le Main Deck n'en a », que le deck en ait deux ou quarante.
 */
final class GameConcludesThroughCleanupTest extends TestCase
{
    /** Rule 487 — le Victory Score du Duel 1v1. */
    private const VICTORY_SCORE = 8;

    /**
     * Assez de tours pour huit Burn Out à un point chacun, et un plafond qui lève : une partie qui
     * n'atteint pas sa fin est le défaut que ce test cherche, pas une suite de tests qui pend.
     */
    private const MAX_TURNS = 60;

    /**
     * **432.2.c / 432.3.a / 474** — la partie s'épuise, et elle se termine.
     */
    public function test_a_game_left_to_itself_reaches_its_victory_score(): void
    {
        $game = $this->emptyingBoard();
        $engine = $this->engine();

        $turns = $this->playToTheEnd($game, $engine);

        self::assertTrue($game->isGameOver(), 'rule 472: une partie doit se terminer');
        self::assertNotNull($game->winnerIndex());
        self::assertSame(
            self::VICTORY_SCORE,
            $game->player((int) $game->winnerIndex())->points(),
            'rule 431.2.c: un point par Burn Out, et pas un de plus après la victoire',
        );
        self::assertLessThan(self::MAX_TURNS, $turns);
    }

    /**
     * **196 — « When a player wins the game, the game ends. »**
     *
     * Rien ne continue après : ni tâche imposée, ni siège attendu. C'est ce qui garantit qu'un
     * appelant en boucle (`RiftboundAdvanceSession`, `GameScenarioRunner`) s'arrête tout seul plutôt
     * que sur un compteur.
     */
    public function test_nothing_is_outstanding_once_the_game_is_over(): void
    {
        $game = $this->emptyingBoard();
        $engine = $this->engine();

        $this->playToTheEnd($game, $engine);

        self::assertNull($engine->outstanding($game), 'rule 196');
        self::assertNull($engine->awaitedSeat($game), 'rule 196');
    }

    /**
     * Déroule la partie jusqu'à sa fin, et rend le nombre de tours qu'elle a pris.
     *
     * Le siège attendu passe **toujours** (305), ce qui est la partie CPU contre CPU que la mesure
     * produit : `RiftboundAdvanceSession` ne joue aucune carte non plus (`#ne-joue-pas`), donc ce
     * déroulé est exactement celui d'une partie réelle sans humain.
     */
    private function playToTheEnd(Boardgame $game, RiftboundTurnEngine $engine): int
    {
        $turns = 0;

        while (!$game->isGameOver() && $turns < self::MAX_TURNS) {
            $turns = max($turns, $game->turnNumber());

            $task = $engine->outstanding($game);
            if ($task !== null) {
                $engine->perform($game, $task);

                continue;
            }

            $awaited = $engine->awaitedSeat($game);
            if ($awaited === null) {
                break;
            }

            $engine->pass($game, $awaited);
        }

        return $turns;
    }

    /**
     * Un plateau passé la 118, dont les deux Main Decks tiennent en deux cartes et dont les Rune
     * Decks sont vides.
     *
     * Deux cartes plutôt que zéro pour que les premiers tours piochent normalement : une partie qui
     * commencerait déjà en Burn Out ne prouverait pas que la boucle s'installe, seulement qu'elle
     * peut exister. Les Rune Decks vides sont la 431.3 — channeler moins que demandé est légal —
     * et ils évitent d'avoir à fabriquer trente runes dont ce test n'a que faire.
     */
    private function emptyingBoard(): Boardgame
    {
        $game = Boardgame::newDuel('m-conclude', 'Alice', 'Bo', rngSeed: 99, firstPlayerIndex: 0);
        $game->markMulliganed(0);
        $game->markMulliganed(1);

        foreach ($game->players() as $player) {
            for ($i = 0; $i < 2; $i++) {
                $player->mainDeck->add(new CardInstance(
                    sprintf('p%d:main:%d', $player->index, $i),
                    'a-card',
                    $player->index,
                    $player->index,
                    ZoneId::MainDeck,
                ));
            }
        }

        return $game;
    }

    private function engine(): RiftboundTurnEngine
    {
        // Aucun Might déclaré : ce test est sur la conclusion, pas sur les morts, et un plateau
        // sans unité n'en a aucune à peser (`UnitMight` `#null`).
        $cleanup = new Cleanup(new LayersResolver(new DeclaredCharacteristics()), new Kill(new ZoneTransfer()));

        return new RiftboundTurnEngine(
            new ReadyAll(new Ready(new PermissionRestrictions(new DeclaredCharacteristics()))),
            new ScoreHolds(),
            new Channel(),
            new TurnDraw(new Draw(), new BurnOut(new Recycle(new ZoneTransfer()))),
            new ExpireTurn($cleanup),
            $cleanup,
        );
    }
}
