<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Service\GameSetup\AnswerVerb;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundReplacementChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le vocabulaire fermé de `awaiting.detail.answers` (task-172, `AnswerVerb` `#le-contrat`).
 *
 * Chaque identifiant est composé par le **constructeur du moteur** qui l'offre, jamais retapé : un
 * verbe que ce test reconnaîtrait sur une chaîne écrite à la main pourrait ne jamais être servi.
 */
final class AnswerVerbTest extends TestCase
{
    /** @return iterable<string, array{string, AnswerVerb}> */
    public static function offeredAnswers(): iterable
    {
        yield '437.1.a / 412.1 / 355.13 — predict keep' => [RiftboundChoiceActions::keepActionId(2), AnswerVerb::Keep];
        yield '355.13 — target done' => [RiftboundTargetActions::doneId(1), AnswerVerb::Done];
        yield '383.3.a — basecost pay' => [RiftboundTurnActions::payBaseCostActionId('p0:legend:0'), AnswerVerb::Pay];
        yield '383.3.a.2 — basecost decline' => [RiftboundTurnActions::declineBaseCostActionId('p0:legend:0'), AnswerVerb::Decline];
        yield '383.3.a.3 — rescost accept' => [RiftboundResolutionCost::acceptActionId('p0:main-3:0'), AnswerVerb::Accept];
        yield '359.3.e.6 — rescost decline' => [RiftboundResolutionCost::declineActionId('p0:main-3:0'), AnswerVerb::Decline];
        yield '204.3.a — rescost amount' => [RiftboundResolutionCost::amountActionId('p0:main-3:0', 3), AnswerVerb::Amount];
        yield '371.2.a — replace accept' => [RiftboundReplacementChoice::acceptActionId('p1:unit'), AnswerVerb::Accept];
        yield '371.2.a — replace decline' => [RiftboundReplacementChoice::declineActionId('p1:unit'), AnswerVerb::Decline];
    }

    #[DataProvider('offeredAnswers')]
    public function test_every_objectless_answer_the_engine_offers_has_its_verb(string $actionId, AnswerVerb $verb): void
    {
        self::assertSame($verb, AnswerVerb::of($actionId));
    }

    /** @return iterable<string, array{string}> */
    public static function designations(): iterable
    {
        yield '355.8 — une cible' => [RiftboundTargetActions::actionId(0, 'p1:unit')];
        yield '423.1.a — une carte' => [RiftboundChoiceActions::actionId(0, 'p0:main-2:0')];
        yield '355.9.a — un joueur, énuméré par le detail' => ['target:0:player:1'];
        yield '355.3 — un mode, énuméré par le detail' => ['mode:0:1'];
        yield '451.1 — une case, énumérée par le detail' => ['location:0:battlefield:1'];
        yield '355.14.e — une part, énumérée par le detail' => ['split:0:p1:unit:2'];
        yield '445.2.c — un tap' => ['add:exhaust:p0:rune-1:0'];
        yield '445.2.a — une reprise' => ['unplay:p0:main-3:0'];
        // 753 (task-226, RUP5) — tout se refait : « garder » n'est plus une réponse de cible.
        yield '753 — target keep, plus offert' => ['target:0:keep'];
        yield 'un préfixe nu' => [RiftboundResolutionCost::RESOLUTION_COST . ':accept:'];
    }

    #[DataProvider('designations')]
    public function test_an_answer_that_designates_or_is_enumerated_has_no_verb(string $actionId): void
    {
        self::assertNull(AnswerVerb::of($actionId));
    }

    public function test_the_verbs_come_in_offer_order_once_each_and_an_amount_is_a_range(): void
    {
        $offer = [
            ['id' => 'add:exhaust:p0:rune-1:0'],
            ['id' => RiftboundResolutionCost::amountActionId('p0:src', 1)],
            ['id' => RiftboundResolutionCost::amountActionId('p0:src', 2)],
            ['id' => RiftboundResolutionCost::amountActionId('p0:src', 3)],
            ['id' => RiftboundResolutionCost::declineActionId('p0:src')],
        ];

        self::assertSame(
            ['answers' => ['amount', 'decline'], 'amount' => ['min' => 1, 'max' => 3]],
            AnswerVerb::project($offer),
            '204.3.a — un montant n’est pas une liste : UN verbe et une borne',
        );
    }

    public function test_an_offer_without_objectless_answer_projects_nothing_and_never_an_empty_list(): void
    {
        self::assertSame([], AnswerVerb::project([
            ['id' => RiftboundTargetActions::actionId(0, 'p1:a')],
            ['id' => RiftboundTargetActions::actionId(0, 'p1:b')],
        ]));
        self::assertSame([], AnswerVerb::project([]));
    }

    public function test_decline_alone_is_served_when_accept_is_not_offered(): void
    {
        // `replace:accept:` n'est offert que si le pool couvre (371.2.a) — une offre doit être vraie.
        self::assertSame(
            ['answers' => ['decline']],
            AnswerVerb::project([['id' => RiftboundReplacementChoice::declineActionId('p1:unit')]]),
        );
    }
}
