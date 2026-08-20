<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundMoveView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **144 — quelles unités le moteur OFFRE au Standard Move, et laquelle il retient.**
 *
 * <a id="promis-puis-ecrit"></a>
 * ## Ce fichier était CITÉ avant d'exister
 *
 * `RiftboundPlayableCardsTest` renvoie à « `RiftboundMoveViewTest`, qui tient l'autre bout : ces
 * huit unités n'apparaissent dans aucune offre de Move » — et le fichier n'existait pas. Le renvoi
 * était juste sur le fond : la moitié « la carte est jouable » vivait bien là-bas, et la moitié
 * « son Move est retiré » vivait dans `GameSessionWithheldMoveTest`, sur `projection.legalActions`.
 * La sous-tranche 5.5 (2026-08-20) a retiré ce champ, l'assertion est descendue ici, et l'ancre
 * pendante a trouvé sa cible.
 *
 * <a id="le-couple"></a>
 * ## Deux unités et pas une, toujours
 *
 * `Traveling Merchant` (ogn-185-298, « *When I move, discard 1, then draw 1* ») et `Shipyard
 * Skulker` (ogn-175-298, aucune capacité) sont sur **le même plateau**, et l'essentiel du test est
 * leur différence : sans la seconde, « aucune unité ne bouge » et « cette unité-ci ne bouge pas » se
 * liraient pareil, et un défaut qui aurait supprimé le Standard Move pour tout le monde serait
 * passé (`.agent/moteur.md#grain-action`, cas 2).
 *
 * **Le refus reste éprouvé sur le chemin HTTP** : ne pas offrir n'interdit rien, et
 * `GameSessionWithheldMoveTest` poste le Move retenu pour lire son code nommé
 * (`listener_event_unemitted`). C'est la garde, celle-ci n'est que l'offre.
 */
final class RiftboundMoveViewTest extends KernelTestCase
{
    /** `Traveling Merchant` — sa capacité écoute `move_completed` (453), que rien ne crie. */
    private const WITHHELD_UNIT = 'ogn-185-298';

    /** `Shipyard Skulker` — aucune capacité : le témoin de `#le-couple`. */
    private const FREE_UNIT = 'ogn-175-298';

    /**
     * **Le cas 2 du grain d'action : une seule des deux unités est offerte au Move.**
     *
     * Les deux sont sur la même Base, prêtes, à la même Main Phase — la seule différence est ce que
     * leur artefact écoute. Un moteur qui aurait posé la retenue sur le siège ou sur la phase les
     * retiendrait toutes les deux, et c'est exactement ce que la seconde unité empêche de croire.
     */
    public function test_only_the_unit_whose_trigger_listens_for_its_own_move_is_withheld(): void
    {
        $this->skipWithoutArtifacts();

        $moves = $this->view()->of($this->boardWithBothUnits(), 0);

        self::assertSame(
            [self::FREE_UNIT],
            array_column($moves, 'cardId'),
            'rule 144 : celle qui écoute son propre Move n’est offerte à aucune destination',
        );
        self::assertSame(
            ['battlefield:0'],
            $moves[0]['destinations'],
            'rule 144.4 : et l’autre a bien la sienne, sinon on mesurerait un plateau vide',
        );
        self::assertSame('p0:'.self::FREE_UNIT.':0', $moves[0]['instanceId'], 'l’identifiant que l’action nommera');
    }

    /**
     * Les deux unités à la Base du siège 0, un Battlefield où aller, la Main Phase ouverte.
     *
     * Elles sont **prêtes** : la 144.2 fait payer le Move par un épuisement, donc une unité déjà
     * épuisée ressortirait avec zéro destination pour une raison juste et ferait mesurer la 144.2
     * au lieu de la retenue (`RiftboundMoveView` `#destinations`).
     */
    private function boardWithBothUnits(): Boardgame
    {
        $board = Boardgame::newDuel('m-move-view', 'Alice', 'Bo', rngSeed: 7);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ([self::WITHHELD_UNIT, self::FREE_UNIT] as $cardId) {
            $board->player(0)->base->add(
                new CardInstance(sprintf('p0:%s:0', $cardId), $cardId, 0, 0, ZoneId::Base),
            );
        }

        $board->setBattlefields([new Battlefield(
            new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield),
        )]);

        return $board;
    }

    private function view(): RiftboundMoveView
    {
        $service = static::getContainer()->get(RiftboundMoveView::class);
        \assert($service instanceof RiftboundMoveView);

        return $service;
    }

    /** Les artefacts CardAst sont gitignorés : sans eux, aucune retenue ne peut être constatée. */
    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::WITHHELD_UNIT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
