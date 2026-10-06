<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\AwaitingKind;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Task-188, T0 — la partie 303 rejouée sur un corpus où ses runes sont RÉIMPRIMÉES**
 * (132.1, 132.3 ; `RiftboundDeckCardResolver#une-impression-par-nom`).
 *
 * ```
 * 132.1.  Each card has a name that identifies it uniquely.
 * 132.3.  Cards that are printed in different languages but represent the same card are considered
 *         to have the same name for the purposes of deckbuilding and gameplay.
 * ```
 *
 * Radiance réimprime les runes de base sous les codes de Vendetta (`RAD-R05` après `VEN-R05`).
 * Avant T0, `riftbound:decks:import` départageait deux impressions sans numéro de collection par
 * leur identifiant, et `rad-r05` passait devant `ven-r05` : le deck importé recevait une autre
 * impression, et les actions de la 303 (`add:exhaust:p0:ven-r05:4`) ne désignaient plus rien. Le
 * Set le plus ANCIEN départage désormais : la 303 se rejoue à l'identique, réimpression ou non.
 */
final class GameSessionReprintedRuneTest extends WebTestCase
{
    use ReplaysSession303;

    public function test_the_session_303_replays_with_its_vendetta_runes_when_radiance_reprints_them(): void
    {
        [$client, $sessionId] = $this->game('reprint');

        $discretionary = AwaitingKind::Discretionary->value;
        foreach ([
            [$discretionary, 'add:exhaust:p0:ven-r01:0'],
            [$discretionary, 'add:exhaust:p0:ven-r05:4'],
            [$discretionary, 'play:p0:ogn-003-298:1:base'],
        ] as [$kind, $action]) {
            $this->advanceUntilAwaiting($client, $sessionId, $kind);
            $this->act($client, $sessionId, $action);
        }

        $client->request('GET', sprintf('/api/sessions/%d/state', $sessionId));
        self::assertStringNotContainsString('rad-r0', (string) $client->getResponse()->getContent());
    }

    /** Radiance's printings of the two runes the 303 plays, under the codes Vendetta gave them. */
    private function reprint(Game $game): void
    {
        $entityManager = $this->entityManager();
        $set = (new CardSet())->setName('Radiance')->setOriginId('RAD')->setGame($game);
        $entityManager->persist($set);

        foreach (['Fury Rune' => 'r01', 'Chaos Rune' => 'r05'] as $name => $code) {
            $entityManager->persist((new CardRiftbound())
                ->setPublicCode('RAD-' . strtoupper($code))
                ->setRarity('common')
                ->setName($name)
                ->setOriginId('rad-' . $code)
                ->setGame($game)
                ->setCardSet($set));
        }
        $entityManager->flush();
    }
}
