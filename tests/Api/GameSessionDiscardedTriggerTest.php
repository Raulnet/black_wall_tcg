<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\Riftbound\Game\AwaitingKind;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * **Task-178, entrée 1 — la partie 303 REJOUÉE : `Flame Chompers` se déclenche quand on la
 * défausse** (383.2.c.1, 383.3.a, 383.3.b, 420.3).
 *
 * ```
 * 383.2.c.1. If a Game Object has a Triggered Ability that is active in a specific zone, it is
 *            evaluated and subsequently triggered if it enters that zone at the same time that its
 *            Trigger's condition is met.
 * ```
 *
 * La partie est celle que Raulnet a jouée (session 303 de la base de dev) : même graine, mêmes
 * listes (`Jinx Champion Deck Origin` contre `Garen Proving Grounds`), même identifiant de partie —
 * `riftbound:game:init` rend avec eux un état 0 identique à celui de la 303 au nom du siège près.
 * Le siège 0 rejoue SES décisions acceptées une à une par `POST /action`, les passes
 * `only_legal_action` étant prises par `advance` comme elles l'avaient été ; le siège 1 est le CPU
 * `deck_plan` qui les avait jouées.
 *
 * Jusqu'à la décision 20 de la 303 (`choice:0:p0:ogn-006-298:2`), la partie est la même ; ensuite,
 * la 303 ne posait rien. Ici l'attente `pay` s'ouvre, la rune Fury recyclée (164.2.b — ce que la 303
 * avait tenté à la décision 22) couvre le prix, et la carte entre au Board depuis le Trash.
 *
 * Les listes sont importées dans une transaction ANNULÉE (la base de test n'en porte aucune, la
 * précédente est `MeasuredSeedReplayTest`) : seul l'état 0 en sort, sérialisé dans la session.
 */
final class GameSessionDiscardedTriggerTest extends WebTestCase
{
    use ReplaysSession303;

    private const CHOMPERS = 'p0:ogn-006-298:2';

    private const FURY_RUNE = 'p0:ven-r01:0';

    public function test_the_discarded_flame_chompers_asks_for_its_base_cost_and_enters_the_board(): void
    {
        [$client, $sessionId] = $this->replayTheDiscard();

        $awaiting = $this->projection($client, $sessionId)['awaiting'];
        self::assertSame(AwaitingKind::Pay->value, $awaiting['kind'], '383.3.a — la question est posée');
        self::assertSame(0, $awaiting['seat']);
        self::assertSame(
            ['energy' => 0, 'power' => ['fury' => 1], 'answers' => ['decline']],
            $awaiting['detail'],
            '383.3.b — le prix est [Fury] et le pool ne le couvre pas encore',
        );
        self::assertSame(
            [],
            $this->trashCard($client, $sessionId)['gestures'] ?? null,
            'pas d’entrée « Jouer » tant que le pool ne couvre pas : une offre doit être vraie',
        );

        // 164.2.b — recycler la rune Fury ajoute [Fury] au pool : `pay` entre dans l'offre.
        $this->act($client, $sessionId, 'add:recycle:' . self::FURY_RUNE);
        $projection = $this->projection($client, $sessionId);
        self::assertSame(['pay', 'decline'], $projection['awaiting']['detail']['answers']);

        // E1-T3 — la carte du Trash porte l'entrée que le menu contextuel compose en
        // `basecost:pay:{instance}`, avec le PRIX servi (383.3.b).
        self::assertContains(
            ['kind' => 'basecost', 'rule' => '383.3.a', 'unavailable' => null, 'cost' => ['energy' => 0, 'power' => ['fury' => 1]]],
            $this->trashCard($client, $sessionId)['gestures'] ?? [],
        );

        $this->act($client, $sessionId, 'basecost:pay:' . self::CHOMPERS);

        for ($i = 0; $i < 20 && !$this->onTheBoard($client, $sessionId); $i++) {
            $this->advance($client, $sessionId);
        }

        self::assertTrue($this->onTheBoard($client, $sessionId), '419.3 — « play me » : elle entre au Board');
        self::assertNull($this->trashCard($client, $sessionId), 'et elle a quitté le Trash');
    }

    public function test_declining_leaves_the_card_in_the_trash(): void
    {
        [$client, $sessionId] = $this->replayTheDiscard();

        $this->act($client, $sessionId, 'basecost:decline:' . self::CHOMPERS);

        $projection = $this->projection($client, $sessionId);
        self::assertSame([], $projection['chain']['items'], '383.3.a.2 — elle n’a pas déclenché');
        self::assertNotNull($this->trashCard($client, $sessionId));
    }

    /**
     * Les décisions ACCEPTÉES du siège 0 de la 303, dans l'ordre, jusqu'à la défausse.
     *
     * @return array{KernelBrowser, int}
     */
    private function replayTheDiscard(): array
    {
        [$client, $sessionId] = $this->game('chompers');

        foreach ([
            AwaitingKind::Discretionary->value => [
                'add:exhaust:p0:ven-r01:0',
                'add:exhaust:p0:ven-r05:4',
                'play:p0:ogn-003-298:1:base',
            ],
            AwaitingKind::Choice->value => ['choice:0:' . self::CHOMPERS],
        ] as $kind => $actions) {
            $this->advanceUntilAwaiting($client, $sessionId, $kind);
            foreach ($actions as $action) {
                $this->act($client, $sessionId, $action);
            }
        }

        $this->advanceUntilAwaiting($client, $sessionId, AwaitingKind::Pay->value);

        return [$client, $sessionId];
    }

    /** @return array<string, mixed>|null */
    private function trashCard(KernelBrowser $client, int $sessionId): ?array
    {
        foreach ($this->projection($client, $sessionId)['seats'][0]['trash'] as $card) {
            if (($card['instanceId'] ?? null) === self::CHOMPERS) {
                return $card;
            }
        }

        return null;
    }

    private function onTheBoard(KernelBrowser $client, int $sessionId): bool
    {
        $permanents = $this->projection($client, $sessionId)['seats'][0]['permanents'];

        return in_array(self::CHOMPERS, array_column($permanents, 'instanceId'), true);
    }
}
