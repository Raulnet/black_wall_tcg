<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\Riftbound\Game\AwaitingKind;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Task-178, entrée 2 — la partie 303 REJOUÉE : Gust se paie et se joue pendant un Showdown**
 * (164.2.a, 347.1, 430.3, 355.8).
 *
 * ```
 * 347.1.  [During a Showdown, the player with Focus may] Play a Card or Activated Ability that is
 *         legally timed.
 * 430.3.  Activated abilities that Add resources and have the Reaction tag can be activated at any
 *         time that spells or abilities require resources be paid.
 * ```
 *
 * Au rang 121 de la 303, le CPU monte `Daring Poro` sur le Battlefield 0 ; le Showdown s'ouvre et le
 * siège 0 reçoit le Focus avec `Gust` en main. La 303 refusait ses deux taps (« *is not a legal
 * action during a Showdown* ») puis `play:…:battlefield:0` — l'écran composait une destination pour
 * un sort. Ici le siège tape ses deux runes, joue Gust SANS destination, cible `Daring Poro`, et la
 * unité revient dans la main de son propriétaire.
 *
 * Le siège 0 rejoue les décisions ACCEPTÉES de la 303 jusqu'au rang 106, moins la branche que
 * Raulnet a reprise (rangs 49 à 69 : le snapshot 72 recopie le 26), et une seule de plus : la 303
 * ne posait pas la déclenchée de `Flame Chompers` défaussée (entrée 1), et la décliner rend l'état
 * que la 303 avait après sa décision 20.
 */
final class GameSessionShowdownGustTest extends WebTestCase
{
    use ReplaysSession303;

    private const GUST = 'p0:ogn-169-298:1';

    private const DARING_PORO = 'p1:ogn-210-298:1';

    public function test_the_focus_taps_two_runes_plays_gust_and_returns_daring_poro_to_its_owner(): void
    {
        [$client, $sessionId] = $this->replayUntilTheShowdown();

        $projection = $this->projection($client, $sessionId);
        self::assertContains(self::DARING_PORO, $this->unitsAt($projection, 0), 'rule 121 de la 303 : le CPU est monté');
        $handBefore = $projection['seats'][1]['handCount'];

        // 164.2.a / 430.3 — les deux taps que la 303 refusait, dans l'ordre de Raulnet.
        $this->act($client, $sessionId, 'add:exhaust:p0:ven-r05:4');
        $this->act($client, $sessionId, 'add:exhaust:p0:ven-r01:1');
        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame([AwaitingKind::Showdown->value, 0], [$awaiting['kind'], $awaiting['seat']], '430.2.a — le Focus ne passe pas');

        // 347.1 — le sort n'a pas de Location (355.2) : `play:{instance}`, puis sa cible (355.8).
        $this->act($client, $sessionId, 'play:' . self::GUST);
        self::assertSame(AwaitingKind::Target->value, $this->projection($client, $sessionId)['awaiting']['kind']);
        $this->act($client, $sessionId, 'target:0:' . self::DARING_PORO);

        for ($i = 0; $i < 20 && in_array(self::DARING_PORO, $this->unitsAt($this->projection($client, $sessionId), 0), true); $i++) {
            $this->advance($client, $sessionId);
        }

        $projection = $this->projection($client, $sessionId);
        self::assertNotContains(self::DARING_PORO, $this->unitsAt($projection, 0), 'Gust l’a renvoyée');
        self::assertSame($handBefore + 1, $projection['seats'][1]['handCount'], '« to its owner’s hand »');
    }

    /**
     * **Le moteur reste strict** : un sort n'a pas de Location, donc `play:…:battlefield:0` n'est
     * pas offert — c'est l'écran qui le compose juste (`drag.js` `#un-sort-na-pas-de-case`).
     */
    public function test_a_spell_played_to_a_battlefield_is_still_refused(): void
    {
        [$client, $sessionId] = $this->replayUntilTheShowdown();

        $client->jsonRequest('POST', sprintf('/api/sessions/%d/action', $sessionId), [
            'seq' => $this->projection($client, $sessionId)['seq'],
            'actionId' => 'play:' . self::GUST . ':battlefield:0',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    /**
     * Les décisions ACCEPTÉES du siège 0 de la 303, dans l'ordre, jusqu'au Showdown du rang 123.
     *
     * @return array{KernelBrowser, int}
     */
    private function replayUntilTheShowdown(): array
    {
        [$client, $sessionId] = $this->game('gust');

        $discretionary = AwaitingKind::Discretionary->value;
        foreach ([
            [$discretionary, 'add:exhaust:p0:ven-r01:0'],
            [$discretionary, 'add:exhaust:p0:ven-r05:4'],
            [$discretionary, 'play:p0:ogn-003-298:1:base'],
            [AwaitingKind::Choice->value, 'choice:0:p0:ogn-006-298:2'],
            // Entrée 1 — la déclenchée de `Flame Chompers` que la 303 ne posait pas : la décliner.
            [AwaitingKind::Pay->value, 'basecost:decline:p0:ogn-006-298:2'],
            [$discretionary, 'add:recycle:p0:ven-r01:0'],
            [$discretionary, 'add:takeback:p0:ven-r01:0'],
            [$discretionary, 'pass'],
            // Rangs 49 à 69 : une branche que Raulnet a reprise (le snapshot 72 recopie le 26,
            // `rolled_back_from`) — la partie jouée ensuite est celle des rangs 95 et suivants.
            [$discretionary, 'move:p0:ogn-003-298:1:battlefield:0'],
            [AwaitingKind::Showdown->value, 'showdown:pass_focus'],
            // 423.4 (task-225, RUP5) — « *When you conquer here, discard 1, then draw 1* » (`Zaun Warrens`) : la
            // défausse est une instruction de RÉSOLUTION et non plus un coût de base, donc la fenêtre de Reactions
            // passe AVANT la question que la 303 posait à la finalisation.
            [AwaitingKind::Reaction->value, 'chain:pass_priority'],
            [AwaitingKind::Choice->value, 'choice:0:p0:ogn-008-298:1'],
            [$discretionary, 'pass'],
        ] as [$kind, $action]) {
            $this->advanceUntilAwaiting($client, $sessionId, $kind);
            $this->act($client, $sessionId, $action);
        }

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Showdown->value);

        return [$client, $sessionId];
    }

    /**
     * @param array<string, mixed> $projection
     *
     * @return list<string>
     */
    private function unitsAt(array $projection, int $battlefield): array
    {
        /** @var list<array{instanceId?: string}> $units */
        $units = $projection['battlefields'][$battlefield]['units'] ?? [];

        return array_values(array_filter(array_column($units, 'instanceId'), 'is_string'));
    }
}
