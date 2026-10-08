<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\FormProvenance;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\RefusalCode;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-206 T1 — la provenance d'une forme du geste de jeu** (356.2.b.1, 356.1.a, schéma 1.92) : elle s'écrit
 * dans l'identifiant `play:`, se stocke sur l'item, et `PlayCard::begin()` la vérifie à l'étape 2 — elle disparaît
 * avec l'objet du Board qui l'offrait.
 */
final class FormProvenanceTest extends KernelTestCase
{
    /** `Mega-Mech` — une unité sans capacité. */
    private const UNIT = 'ogn-088-298';

    /** `Dragon Roost` — un Battlefield, ici seulement un objet du Board qui porte une instance. */
    private const BATTLEFIELD = 'ven-157-166';

    public function test_a_provenance_reads_back_from_its_id(): void
    {
        self::assertTrue(FormProvenance::fromId('turn')->isTheTurn());
        self::assertSame('p1:bf-0:0', FormProvenance::fromId('p1:bf-0:0')->id());
        self::assertSame(['p1:bf-0:0', 'turn'], FormProvenance::idsOf([FormProvenance::turn(), FormProvenance::board('p1:bf-0:0')]));
    }

    public function test_an_unreadable_provenance_is_refused(): void
    {
        foreach ([3, '', 'a@b'] as $id) {
            try {
                FormProvenance::fromId($id);
                self::fail('rule 356.2.b.1 : « ' . var_export($id, true) . ' » ne nomme aucune provenance');
            } catch (\UnexpectedValueException|\InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
    }

    public function test_an_item_without_provenance_writes_no_key_and_a_191_payload_reads_back_empty(): void
    {
        $item = new ChainItem('p0:unit', 0, ChainItemKind::Permanent);

        self::assertArrayNotHasKey('provenances', $item->jsonSerialize(), 'schéma 1.92 : ABSENTE pour la carte jouée');
        self::assertSame([], ChainItem::fromArray($item->jsonSerialize())->provenances, 'un payload 1.91 se relit EXACT');
    }

    public function test_an_item_provenance_round_trips(): void
    {
        $item = new ChainItem('p0:unit', 0, ChainItemKind::Permanent, provenances: [FormProvenance::board('p1:bf-0:0'), FormProvenance::turn()]);
        $payload = $item->jsonSerialize();

        self::assertSame(['p1:bf-0:0', 'turn'], $payload['provenances'] ?? null);
        self::assertSame(['p1:bf-0:0', 'turn'], FormProvenance::idsOf(ChainItem::fromArray($payload)->provenances));

        $payload['provenances'] = ['turn', 7];
        $this->expectException(\UnexpectedValueException::class);
        ChainItem::fromArray($payload);
    }

    public function test_the_play_id_writes_the_provenance_after_its_separator(): void
    {
        self::assertSame('play:p0:main-1:0:base', RiftboundTurnActions::playActionId('p0:main-1:0', 'base'), 'une forme imprimée : inchangé');
        $id = RiftboundTurnActions::playActionId('p0:main-1:0', 'battlefield:1', 'accelerate', [FormProvenance::board('p1:bf-1:0')]);
        self::assertSame('play:p0:main-1:0:battlefield:1:accelerate@p1:bf-1:0', $id);
        self::assertSame(
            ['instanceId' => 'p0:main-1:0', 'destination' => 'battlefield:1', 'additionalCost' => 'accelerate', 'provenances' => ['p1:bf-1:0']],
            RiftboundTurnActions::parsePlay($id),
        );
        self::assertSame(['turn'], RiftboundTurnActions::parsePlay('play:p0:main-1:0@turn')['provenances'] ?? null);
        self::assertNull(RiftboundTurnActions::parsePlay('play:p0:main-1:0@'), 'une provenance vide ne nomme rien');
    }

    public function test_begin_records_the_provenance_the_offer_carried(): void
    {
        $board = $this->board();

        $item = $this->playCard()->begin(
            $board,
            0,
            'p0:unit',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            provenances: [FormProvenance::board('p1:roost')],
            offeredProvenances: [FormProvenance::board('p1:roost')],
        );

        self::assertSame(['p1:roost'], FormProvenance::idsOf($item->provenances), 'rule 355.15 : figée sur l’item');
    }

    public function test_begin_refuses_a_provenance_the_offer_did_not_carry(): void
    {
        $board = $this->board();

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $board,
            0,
            'p0:unit',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            provenances: [FormProvenance::turn()],
            offeredProvenances: [],
        ));

        self::assertSame('356.2.b.1', $refusal->rule);
        self::assertSame(RefusalCode::AdditionalCostNotOffered->value, $refusal->refusalCode);
        self::assertNotNull($board->player(0)->hand->find('p0:unit'), 'rule 354 : la carte n’a pas quitté sa zone');
    }

    public function test_a_form_disappears_with_the_board_object_that_offered_it(): void
    {
        $board = $this->board();
        $board->player(1)->trash->add(new CardInstance('p1:gone', self::BATTLEFIELD, 1, 1, ZoneId::Trash));

        $refusal = $this->refusalOf(fn () => $this->playCard()->begin(
            $board,
            0,
            'p0:unit',
            ChainItemKind::Permanent,
            PlayLocation::base(),
            provenances: [FormProvenance::board('p1:gone')],
            offeredProvenances: [FormProvenance::board('p1:gone')],
        ));

        self::assertSame('356.2.b.1', $refusal->rule, 'rule 366.1 : une passive hors du Board ne spécifie rien');
        self::assertTrue($board->chainIsEmpty());
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-206', 'Alice', 'Bo', rngSeed: 206);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('p1:roost', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Hand));

        return $board;
    }

    private function refusalOf(callable $act): TurnRuleViolationException
    {
        try {
            $act();
        } catch (TurnRuleViolationException $refusal) {
            return $refusal;
        }

        self::fail('Un refus était attendu.');
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }
}
