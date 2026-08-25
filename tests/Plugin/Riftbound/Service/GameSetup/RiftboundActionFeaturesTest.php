<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActionFeatures;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundHandView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Les six lectures, sur un vrai plateau** — et surtout : ce qui est ABSENT.
 *
 * `ActionFeature` `#absente` pose la règle (« *une lecture qui n'avait pas lieu d'être est absente,
 * jamais à zéro* ») et ce fichier la vérifie aux deux bouts, parce que les deux se comportent
 * pareil dans la somme et disent des choses opposées : un `0.0` posé partout ferait dire au journal
 * « on a regardé et il n'y avait rien », ce qui est faux, et une mesure qui compterait les lectures
 * faites se tromperait de la même façon.
 */
final class RiftboundActionFeaturesTest extends KernelTestCase
{
    private const BATTLEFIELD = 'ogn-283-298';
    private const UNIT = 'ogn-052-298';

    /**
     * **305 — un `pass` ne touche aucun objet, donc il n'a AUCUNE lecture.** C'est le cas qui
     * distingue « absente » de « zéro » le plus nettement : ce n'est pas une action dont toutes les
     * lectures valent zéro, c'est une action dont aucune lecture n'a de sens.
     */
    public function test_an_action_that_touches_no_object_carries_no_reading(): void
    {
        $features = $this->features()->forOffers($this->board(), 0, [
            ['id' => 'pass', 'type' => 'pass', 'rule' => '305'],
        ]);

        self::assertSame([], $features['pass']);
    }

    /**
     * 142.4.b / 355.9.b / 414.1 — une unité amie au repos à sa Base : la Might est lue, le camp est
     * lu **à zéro** (la lecture a eu lieu), et le Battlefield est **absent** — elle n'est à aucun.
     */
    public function test_a_friendly_unit_at_its_base_reads_might_camp_and_rest(): void
    {
        $board = $this->board();
        $unit = new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'move:p0:unit:0:battlefield:0', 'type' => 'move', 'rule' => '144', 'instanceId' => 'p0:unit:0'],
        ])['move:p0:unit:0:battlefield:0'];

        self::assertSame(4.0, $read[ActionFeature::Might->value]);
        self::assertSame(0.0, $read[ActionFeature::EnemyControlled->value], 'la lecture a eu lieu, et elle vaut 0');
        self::assertSame(0.0, $read[ActionFeature::Exhausted->value]);
        self::assertSame(0.0, $read[ActionFeature::InCombat->value]);
        self::assertArrayNotHasKey(
            ActionFeature::ContestedBattlefield->value,
            $read,
            '190.3.a.1 ne se pose pas à la Base : la clef est absente, pas à zéro',
        );
    }

    /**
     * **355.9.b — une unité d'en face se lit à 1**, et c'est la lecture qui manquait le plus
     * ({@see ActionFeature} `#l-amie-au-repos`) : `first_legal_target` prend la tête d'une liste où
     * la 141.1.a.1 met les deux camps, donc elle vise volontiers une amie.
     */
    public function test_an_enemy_unit_reads_the_other_camp(): void
    {
        $board = $this->boardWithBattlefield();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit:0', self::UNIT, 1, 1, ZoneId::Battlefield));

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'target:0:p1:unit:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p1:unit:0'],
        ])['target:0:p1:unit:0'];

        self::assertSame(1.0, $read[ActionFeature::EnemyControlled->value]);
    }

    /**
     * 190.3.a.1 / 414.1 / 464.2.c — une unité épuisée, désignée, à un Battlefield contesté : les
     * trois lectures que le Cleanup et le Combat font déjà.
     */
    public function test_a_designated_unit_at_a_contested_battlefield_reads_all_three(): void
    {
        $board = $this->boardWithBattlefield();
        $unit = new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Battlefield);
        $unit->setExhausted(true);
        $unit->addStatusMarker(Showdown::ATTACKER);
        $board->battlefieldAt(0)->units->add($unit);
        $board->battlefieldAt(0)->applyContested(0);

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'target:0:p0:unit:0', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'p0:unit:0'],
        ])['target:0:p0:unit:0'];

        self::assertSame(1.0, $read[ActionFeature::Exhausted->value]);
        self::assertSame(1.0, $read[ActionFeature::InCombat->value]);
        self::assertSame(1.0, $read[ActionFeature::ContestedBattlefield->value]);
    }

    /**
     * **La DESTINATION l'emporte sur la position actuelle**, et l'ordre compte : un `move:` vers un
     * Battlefield contesté se lit sur sa cible, sans quoi la feature décrirait le passé du coup.
     */
    public function test_a_move_reads_its_destination_and_not_where_the_unit_stands(): void
    {
        $board = $this->boardWithBattlefield(2);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:unit:0', self::UNIT, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->applyContested(1);

        $read = $this->features()->forOffers($board, 0, [
            [
                'id' => 'move:p0:unit:0:battlefield:1',
                'type' => 'move',
                'rule' => '144',
                'instanceId' => 'p0:unit:0',
                'destination' => 'battlefield:1',
            ],
        ])['move:p0:unit:0:battlefield:1'];

        self::assertSame(1.0, $read[ActionFeature::ContestedBattlefield->value]);
    }

    /**
     * **163.1 — le coût imprimé, lu du corpus**, et la seule des six qui ne vienne pas du plateau.
     * C'est aussi la seule dont une carte de **main** dispose, donc tout ce que la 422.1.a a pour
     * décider ({@see \App\Plugin\Riftbound\Game\Decision\Choice\BestScoreChoicePolicy}
     * `#l-aveu-du-genre`).
     */
    public function test_a_hand_card_reads_its_printed_energy(): void
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:hand:0', self::UNIT, 0, 0, ZoneId::Hand));

        $read = $this->features()->forOffers($board, 0, [
            ['id' => 'choice:0:p0:hand:0', 'type' => 'choice', 'rule' => '422.1.a', 'instanceId' => 'p0:hand:0'],
        ])['choice:0:p0:hand:0'];

        self::assertArrayHasKey(ActionFeature::EnergyCost->value, $read);
        self::assertGreaterThan(0.0, $read[ActionFeature::EnergyCost->value]);
    }

    /** Une instance que le plateau ne connaît pas ne se lit pas — pas de clef inventée. */
    public function test_an_unknown_instance_reads_nothing(): void
    {
        $features = $this->features()->forOffers($this->board(), 0, [
            ['id' => 'target:0:ghost', 'type' => 'target', 'rule' => '355.8', 'instanceId' => 'ghost'],
        ]);

        self::assertSame([], $features['target:0:ghost']);
    }

    private function features(): RiftboundActionFeatures
    {
        self::bootKernel();

        /** @var RiftboundHandView $hands */
        $hands = self::getContainer()->get(RiftboundHandView::class);

        // Une Might DÉCLARÉE plutôt que lue du corpus : ce test mesure ce que la feature RECOPIE,
        // pas ce que le résolveur calcule (`LayersResolverTest` tient l'autre moitié).
        return new RiftboundActionFeatures(
            new LayersResolver(new DeclaredCharacteristics([self::UNIT => 4], [])),
            $hands,
        );
    }

    private function board(): Boardgame
    {
        return Boardgame::newDuel('m-features', 'Alice', 'Bo', rngSeed: 31, firstPlayerIndex: 0);
    }

    private function boardWithBattlefield(int $count = 1): Boardgame
    {
        $board = $this->board();
        $battlefields = [];
        for ($index = 0; $index < $count; ++$index) {
            $battlefields[] = new Battlefield(
                new CardInstance('bf:' . $index, self::BATTLEFIELD, 0, 0, ZoneId::Battlefield),
            );
        }
        $board->setBattlefields($battlefields);

        return $board;
    }
}
