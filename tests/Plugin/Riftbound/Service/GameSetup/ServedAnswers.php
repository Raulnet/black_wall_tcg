<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\AwaitingKind;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundApplySessionAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;

/**
 * `awaiting.detail.answers` tel que la projection le pose (task-172) — lu par le **même** site que
 * `POST /action` valide, `RiftboundApplySessionAction::answers()` `#les-reponses-sans-objet`, sur
 * l'offre du siège attendu. Un trait et non une classe de base : les tests qui l'emploient ont déjà
 * leur parent (`KernelTestCase`).
 */
trait ServedAnswers
{
    /**
     * @return array{}|array{answers: non-empty-list<string>, amount?: array{min: int, max: int}}
     */
    private function servedAnswers(Boardgame $board, int $seat, AwaitingKind $kind = AwaitingKind::Choice): array
    {
        $router = static::getContainer()->get(RiftboundApplySessionAction::class);
        \assert($router instanceof RiftboundApplySessionAction);
        $offers = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($offers instanceof RiftboundSeatOffer);

        return $router->answers($board, $seat, $offers->of($board, $seat), $kind);
    }
}
