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
 * **144 — quelles unités le moteur OFFRE au Standard Move.**
 *
 * <a id="plus-de-retenue"></a>
 * ## Il n'en retient plus AUCUNE depuis le 2026-08-25 (task-37)
 *
 * Le titre disait « *et laquelle il retient* ». `move_completed` (455) a son émetteur
 * (`GameEvent::MoveCompleted` `#le-cas-2`), donc le **cas 2** de `EventProducer` `#grain` n'a plus
 * d'exemple : `RiftboundMoveView` ne consulte plus le compilateur du tout, et
 * `RiftboundMoveAction::assertMovable()` a disparu avec `RefusalCode::ListenerEventUnemitted`.
 *
 * **Ce fichier garde son couple et retourne son assertion** : les deux unités sont offertes. C'est
 * la seule forme qui distingue « la retenue est levée » de « le Move est cassé pour tout le
 * monde », et c'est pour ça que le montage n'a pas bougé d'une ligne.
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
 * passé (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, cas 2).
 *
 * **Le couple sert toujours, et il sert plus qu'avant** : il mesurait un écart entre les deux
 * unités, il mesure désormais leur **égalité**. Une retenue qui reviendrait — par le compilateur,
 * par une garde ailleurs — se lirait immédiatement, ce qu'une assertion sur une seule unité ne
 * dirait pas.
 *
 * **La phrase qui suivait est morte avec son site** : « *le refus reste éprouvé sur le chemin HTTP,
 * `GameSessionWithheldMoveTest` poste le Move retenu pour lire son code nommé
 * (`listener_event_unemitted`)* ». Il n'y a plus de code à lire ; ce fichier d'API est devenu celui
 * du Move **accompli** et de ce qu'il crie.
 */
final class RiftboundMoveViewTest extends KernelTestCase
{
    /**
     * `Traveling Merchant` — sa capacité écoute `move_completed` (455), **que ce moteur crie depuis
     * le 2026-08-25**. Le nom de la constante est gardé pour ce qu'il raconte : c'est la carte dont
     * le Move était retenu, et c'est celle qui bouge maintenant.
     */
    private const WITHHELD_UNIT = 'ogn-185-298';

    /** `Shipyard Skulker` — aucune capacité : le témoin de `#le-couple`. */
    private const FREE_UNIT = 'ogn-175-298';

    /**
     * **Le cas 2 est levé : les DEUX unités sont offertes au Move** (task-37, 2026-08-25).
     *
     * Ce test s'appelait `test_only_the_unit_whose_trigger_listens_for_its_own_move_is_withheld` et
     * disait ceci :
     *
     * > **Le cas 2 du grain d'action : une seule des deux unités est offerte au Move.** Les deux
     * > sont sur la même Base, prêtes, à la même Main Phase — la seule différence est ce que leur
     * > artefact écoute. Un moteur qui aurait posé la retenue sur le siège ou sur la phase les
     * > retiendrait toutes les deux, et c'est exactement ce que la seconde unité empêche de croire.
     *
     * Le montage n'a pas bougé d'une ligne et l'assertion s'est **retournée** : `move_completed` est
     * crié (455), donc rien ne retient plus rien. L'ordre de la liste est celui de la Base
     * (`RiftboundMoveView` `#unite-seulement`), donc le marchand vient en premier — c'est cet ordre
     * qui décide de « la première unité offerte » du côté des politiques CPU
     * (`FirstPlayThenFirstMovePolicy` `#aveu`), et le vérifier ici est ce qui rend cette phrase
     * mesurable ailleurs.
     */
    public function test_both_units_are_offered_now_that_the_move_is_cried(): void
    {
        $this->skipWithoutArtifacts();

        $moves = $this->view()->of($this->boardWithBothUnits(), 0);

        self::assertSame(
            [self::WITHHELD_UNIT, self::FREE_UNIT],
            array_column($moves, 'cardId'),
            'rule 144 : plus aucune unité n’est retenue, et l’ordre est celui de la Base',
        );
        foreach ($moves as $move) {
            self::assertSame(
                ['battlefield:0'],
                $move['destinations'],
                'rule 144.4 : chacune a la sienne, sinon on mesurerait un plateau vide',
            );
        }
        self::assertSame(
            'p0:'.self::WITHHELD_UNIT.':0',
            $moves[0]['instanceId'],
            'l’identifiant que l’action nommera — celui de la carte de la partie 95',
        );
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
