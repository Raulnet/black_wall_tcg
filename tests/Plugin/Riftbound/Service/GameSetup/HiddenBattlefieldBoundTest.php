<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-175 — 811.1.d.3 / 811.1.d.2 : ce qu'une carte jouée depuis sa face cachée fait naître ou vise
 * est borné au Battlefield où elle était cachée.** `Sprite Call` (ogn-094-298, « *Play a ready 3 [M]
 * Sprite unit token with [Temporary].* ») joué depuis Hidden ne demande plus « Base ou lieu ».
 */
final class HiddenBattlefieldBoundTest extends KernelTestCase
{
    private const SPRITE_CALL = 'ogn-094-298';

    /** `Shipyard Skulker`, une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_a_token_of_a_hidden_spell_is_played_at_its_battlefield_without_a_question(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(ZoneId::FacedownZone);
        $this->action()->resolve($board);

        self::assertNull($board->suspendedResolution(), 'rule 811.1.d.3 : la case n’est pas une question');
        self::assertCount(1, $board->battlefieldAt(1)->units->cards(), 'rule 811.1.d.3 : au Battlefield où la carte était cachée');
        self::assertCount(0, $board->player(0)->base->cards());
    }

    public function test_the_same_spell_from_the_hand_still_asks(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(ZoneId::Hand);
        $this->action()->resolve($board);

        self::assertNotSame([], $this->action()->pendingLocations($board), 'rule 355.2.a : la Base ou un Battlefield contrôlé');
    }

    /**
     * **811.1.d.2 — « *a play effect of a hidden permanent* »** : la déclenchée de pose porte le lieu, et
     * elle seule — une capacité d'un AUTRE objet partie du même `card_played` n'est pas bornée.
     */
    public function test_only_the_play_effect_of_the_hidden_permanent_is_bounded(): void
    {
        $facts = EventFacts::none()->with(EventFact::HiddenAt, 'battlefield:1');
        $own = new ChainItem('p0:fae', 0, ChainItemKind::Ability, facts: $facts, identity: new EventIdentity(0, 'p0:fae'));
        $other = new ChainItem('p1:watcher', 1, ChainItemKind::Ability, facts: $facts, identity: new EventIdentity(0, 'p0:fae'));

        self::assertSame('battlefield:1', $own->hiddenAt());
        self::assertNull($other->hiddenAt());
        self::assertFalse(EventFact::HiddenAt->accepts('base:0'), 'une carte ne se cache qu’à un Battlefield');
        self::assertSame('battlefield:1', ChainItem::fromArray(json_decode((string) json_encode($own), true))->hiddenAt(), 'schéma 1.70');
    }

    private function board(ZoneId $origin): Boardgame
    {
        $board = Boardgame::newDuel('m-175-hidden', 'Alice', 'Bo', rngSeed: 175, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0),
        ]);

        $board->chain()->zone->add(new CardInstance('p0:call', self::SPRITE_CALL, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem(
            'p0:call',
            0,
            ChainItemKind::Spell,
            ChainItemStatus::Finalized,
            ['location' => $origin === ZoneId::FacedownZone ? 'battlefield:1' : 'base'],
            origin: $origin,
        ));

        return $board;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SPRITE_CALL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
