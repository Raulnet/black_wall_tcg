<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **479.3 — les capacités `[Exhaust]` EMPRUNTÉES** (task-149, schéma 1.60, ADR 0083) :
 * `Heimerdinger, Inventor` joue le texte d'un ami, et c'est LUI qui s'épuise.
 */
final class HeimerdingerBorrowedAbilitiesTest extends KernelTestCase
{
    private const HEIMERDINGER = 'ogn-111-298';

    /** `Lee Sin, Ascetic` — « *[Exhaust]: Buff me.* », son rang 1. */
    private const LEE_SIN = 'ogn-078-298';

    public function test_heimerdinger_is_offered_the_exhaust_ability_of_a_friend(): void
    {
        $board = $this->board();
        $borrowed = $this->borrowed($board);

        self::assertNotNull($borrowed, '479.3 — l’ami prête sa capacité [Exhaust]');
        self::assertSame('p0:heimer', $borrowed->instanceId, 'la SOURCE est Heimerdinger');
        self::assertSame(self::LEE_SIN, $borrowed->cardId, 'le TEXTE est celui de Lee Sin');
    }

    public function test_the_borrowed_ability_puts_an_item_that_names_its_text_and_resolves_on_the_borrower(): void
    {
        $board = $this->board();
        $borrowed = $this->borrowed($board);
        self::assertNotNull($borrowed);

        $this->activateAction()->activate(
            $board,
            0,
            'p0:heimer',
            $borrowed->abilityIndex,
            [$borrowed],
            self::LEE_SIN,
        );

        $heimer = $board->findCard('p0:heimer');
        self::assertNotNull($heimer);
        self::assertTrue($heimer->isExhausted(), '359.3.f.1 — « *me* » est Heimerdinger, et il paie');

        $item = $board->chain()->items()[0] ?? null;
        self::assertNotNull($item);
        self::assertSame(self::LEE_SIN, $item->borrowedCardId);
        self::assertSame(self::LEE_SIN, $item->effectAddress($board)?->cardId, '`#ladresse` — le texte emprunté');
    }

    public function test_the_offer_identifier_carries_the_borrowed_text(): void
    {
        $id = RiftboundTurnActions::activateActionId('p0:base-1:0', 1, self::LEE_SIN);

        self::assertSame('activate:p0:base-1:0:borrowed:ogn-078-298:1', $id);
        self::assertSame(
            ['instanceId' => 'p0:base-1:0', 'abilityIndex' => 1, 'borrowedCardId' => self::LEE_SIN, 'form' => null],
            RiftboundTurnActions::parseActivate($id),
        );
        self::assertSame(
            ['instanceId' => 'p0:base-1:0', 'abilityIndex' => 1, 'borrowedCardId' => null, 'form' => null],
            RiftboundTurnActions::parseActivate('activate:p0:base-1:0:1'),
        );
    }

    /** **Schéma 1.60** — la clef voyage, ABSENTE quand rien n'est emprunté, et une forme fausse LÈVE. */
    public function test_the_payload_round_trips_and_a_malformed_card_throws(): void
    {
        $item = new ChainItem('p0:heimer', 0, ChainItemKind::Ability, sourceAbilityIndex: 1, borrowedCardId: self::LEE_SIN);
        $payload = $item->jsonSerialize();

        self::assertSame(self::LEE_SIN, ChainItem::fromArray($payload)->borrowedCardId);

        $plain = (new ChainItem('p0:x', 0, ChainItemKind::Ability, sourceAbilityIndex: 0))->jsonSerialize();
        self::assertArrayNotHasKey('borrowedCardId', $plain);

        $payload['borrowedCardId'] = 7;
        $this->expectException(\UnexpectedValueException::class);
        ChainItem::fromArray($payload);
    }

    private function borrowed(Boardgame $board): ?RiftboundActivation
    {
        $activations = self::getContainer()->get(RiftboundActivations::class);
        \assert($activations instanceof RiftboundActivations);
        $base = self::getContainer()->get(RiftboundBaseView::class);
        \assert($base instanceof RiftboundBaseView);

        foreach ($activations->of($board, 0, $base->of($board, 0)) as $activation) {
            if ($activation->borrowed) {
                return $activation;
            }
        }

        return null;
    }

    private function activateAction(): RiftboundActivateAction
    {
        $action = self::getContainer()->get(RiftboundActivateAction::class);
        \assert($action instanceof RiftboundActivateAction);

        return $action;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-477-2', 'Alice', 'Bo', rngSeed: 149, firstPlayerIndex: 0);
        $board->player(0)->base->add(new CardInstance('p0:heimer', self::HEIMERDINGER, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:lee', self::LEE_SIN, 0, 0, ZoneId::Base));

        return $board;
    }
}
