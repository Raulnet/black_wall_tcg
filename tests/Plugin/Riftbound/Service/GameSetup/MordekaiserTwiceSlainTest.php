<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Replacement\KillsWeakestFriendlyUnitPolicy;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoices;
use App\Plugin\Riftbound\Game\Replacement\ReplacementQuestion;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundReplacementChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **371 / 371.1 / 371.2 / 204.3 — `Mordekaiser, Twice Slain`** (task-229, T2) : « *Once each turn, if I would die,
 * you may kill a friendly unit to heal me, exhaust me, and recall me instead.* » Un Replacement OPTIONNEL dont le coût
 * est le Kill d'une unité amie que son contrôleur choisit (⚖️ n°1 en A : jamais la source), une fois par tour.
 */
final class MordekaiserTwiceSlainTest extends KernelTestCase
{
    private const MORDEKAISER = 'rad-020-167';

    private const MORDEKAISER_ALT = 'rad-020a-167';

    /** `Recruit (DE)` — 1 Might, sans texte. */
    private const RECRUIT = 'ogn-271-298';

    /** `Shipyard Skulker` — 3 Might, sans texte. */
    private const SKULKER = 'ogn-175-298';

    /** `Honest Broker` — « *[Deathknell] — Play a Gold gear token exhausted.* » */
    private const BROKER = 'sfd-155-221';

    private const BATTLEFIELD = 'ogn-278-298';

    public function test_both_printings_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::MORDEKAISER, self::MORDEKAISER_ALT] as $cardId) {
            $compiled = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        }
    }

    public function test_a_lethal_death_asks_and_offers_one_accept_per_friendly_unit_never_mordekaiser(): void
    {
        [$board, $mordekaiser] = $this->board();
        $recruit = $this->unit($board, 'p0:recruit', self::RECRUIT, 0);
        $skulker = $this->unit($board, 'p0:skulker', self::SKULKER, 0);
        $this->unit($board, 'p1:enemy', self::SKULKER, 1);

        $required = $this->required($board, $mordekaiser);
        self::assertSame(0, $required->seatIndex, 'rule 374 : le contrôleur de la source');
        self::assertTrue($required->cost?->killsAFriendlyUnit, 'rule 204.3 : « kill a friendly unit to »');

        $choice = $this->service(RiftboundReplacementChoice::class);
        self::assertTrue($choice->pose($board, $required, null, null), 'rule 371.2.a : la question est posée');
        $ids = array_column($choice->outstanding($board)['actions'] ?? [], 'id');

        self::assertContains(RiftboundReplacementChoice::acceptKillingActionId($mordekaiser->instanceId, $recruit->instanceId), $ids);
        self::assertContains(RiftboundReplacementChoice::acceptKillingActionId($mordekaiser->instanceId, $skulker->instanceId), $ids);
        self::assertNotContains(RiftboundReplacementChoice::acceptKillingActionId($mordekaiser->instanceId, $mordekaiser->instanceId), $ids, '⚖️ n°1 : jamais la source');
        self::assertNotContains(RiftboundReplacementChoice::acceptKillingActionId($mordekaiser->instanceId, 'p1:enemy'), $ids, 'rule 740.1.a : amie');
        self::assertNotContains(RiftboundReplacementChoice::acceptActionId($mordekaiser->instanceId), $ids, 'aucun « accept » sans unité nommée');
        self::assertContains(RiftboundReplacementChoice::declineActionId($mordekaiser->instanceId), $ids, 'rule 371.2.a : décliner, toujours');
    }

    public function test_accepting_kills_the_chosen_recruit_then_heals_exhausts_and_recalls_mordekaiser(): void
    {
        [$board, $mordekaiser] = $this->board();
        $recruit = $this->unit($board, 'p0:recruit', self::RECRUIT, 0);
        $mordekaiser->markDamage(9);

        $choice = $this->service(RiftboundReplacementChoice::class);
        $choice->pose($board, $this->required($board, $mordekaiser), null, null);
        $choice->answer($board, 0, RiftboundReplacementChoice::acceptKillingActionId($mordekaiser->instanceId, $recruit->instanceId));

        self::assertFalse($this->kill()->byInstruction($board, $mordekaiser), 'rule 370.1.c : remplacée');
        self::assertTrue($board->player(0)->trash->contains($recruit->instanceId), 'rule 429 : le Recruit payé');
        self::assertNotNull($board->player(0)->base->find($mordekaiser->instanceId), 'rule 457 : « recall me »');
        self::assertTrue($mordekaiser->isExhausted(), 'rule 415 : « exhaust me »');
        self::assertSame(0, $mordekaiser->damage(), 'rule 419.1 : « heal me »');
        self::assertSame(1, $board->turnLedger()->abilityUses($mordekaiser->instanceId, 2), 'rule 371.1 : un usage inscrit');
    }

    public function test_applied_once_a_second_death_this_turn_is_not_replaced_and_the_next_turn_asks_again(): void
    {
        [$board, $mordekaiser] = $this->board();
        $recruit = $this->unit($board, 'p0:recruit', self::RECRUIT, 0);
        $this->unit($board, 'p0:skulker', self::SKULKER, 0);
        $board->replacementChoices()->decide($mordekaiser->instanceId, ['applies' => true, 'kills' => $recruit->instanceId]);
        $this->kill()->byInstruction($board, $mordekaiser);

        $board->player(0)->base->remove($mordekaiser->instanceId);
        $board->battlefieldAt(0)->units->add($mordekaiser);
        self::assertFalse($this->kill()->isReplaced($board, $mordekaiser), 'rule 371.1 : plus ce tour-ci');

        $board->turnLedger()->clear();
        $this->required($board, $mordekaiser);
    }

    public function test_declining_lets_mordekaiser_die_and_records_nothing(): void
    {
        [$board, $mordekaiser] = $this->board();
        $recruit = $this->unit($board, 'p0:recruit', self::RECRUIT, 0);
        $board->replacementChoices()->decide($mordekaiser->instanceId, false);

        $this->kill()->byInstruction($board, $mordekaiser);

        self::assertTrue($board->player(0)->trash->contains($mordekaiser->instanceId), 'rule 371.2 : décliné');
        self::assertFalse($board->player(0)->trash->contains($recruit->instanceId));
        self::assertSame(0, $board->turnLedger()->abilityUses($mordekaiser->instanceId, 2), 'rule 371.2.b : pas appliqué ce tour');
    }

    public function test_without_another_friendly_unit_nothing_is_asked_and_mordekaiser_dies(): void
    {
        [$board, $mordekaiser] = $this->board();
        $this->unit($board, 'p1:enemy', self::SKULKER, 1);

        $choice = $this->service(RiftboundReplacementChoice::class);
        self::assertFalse($choice->pose($board, $this->required($board, $mordekaiser), null, null), 'une offre doit être vraie');
        self::assertFalse($board->replacementChoices()->consume($mordekaiser->instanceId), 'décliné, faute d’unité à tuer');
    }

    public function test_the_deathknell_of_the_unit_killed_to_pay_goes_off(): void
    {
        [$board, $mordekaiser] = $this->board();
        $broker = $this->unit($board, 'p0:broker', self::BROKER, 0);
        $board->drainEvents();
        $board->replacementChoices()->decide($mordekaiser->instanceId, ['applies' => true, 'kills' => $broker->instanceId]);

        $this->kill()->byInstruction($board, $mordekaiser);

        $killed = array_values(array_filter(
            $board->pendingEvents(),
            static fn ($event): bool => $event->event === GameEvent::PermanentKilled,
        ));
        self::assertCount(1, $killed, 'rule 370.2 : la mort payée est un autre événement, et elle crie');
        self::assertSame($broker->instanceId, $killed[0]->sourceInstanceId, 'rule 808.1.d.2 : son Deathknell part');
    }

    public function test_the_named_unit_survives_a_snapshot_and_an_unknown_decision_shape_is_refused(): void
    {
        $choices = new ReplacementChoices();
        $choices->ask(new ReplacementQuestion('p0:mordekaiser', 0, null, null));
        $choices->answer(['applies' => true, 'kills' => 'p0:recruit']);

        /** @var array<string, mixed> $json */
        $json = json_decode((string) json_encode($choices), true);
        self::assertSame(['applies' => true, 'kills' => 'p0:recruit'], ReplacementChoices::fromArray($json, 2)->consume('p0:mordekaiser'), 'schéma 1.105');

        $this->expectException(\UnexpectedValueException::class);
        ReplacementChoices::fromArray(['decisions' => ['p0:mordekaiser' => ['kills' => 'p0:recruit']]], 2);
    }

    public function test_the_cpu_policy_kills_the_weakest_friendly_unit_and_declines_without_one(): void
    {
        [$board, $mordekaiser] = $this->board();
        $this->unit($board, 'p0:skulker', self::SKULKER, 0);
        $recruit = $this->unit($board, 'p0:recruit', self::RECRUIT, 0);

        $choice = $this->service(RiftboundReplacementChoice::class);
        $choice->pose($board, $this->required($board, $mordekaiser), null, null);
        $view = $choice->killingView($board);
        self::assertNotNull($view);

        self::assertSame(
            RiftboundReplacementChoice::acceptKillingActionId($mordekaiser->instanceId, $recruit->instanceId),
            (new KillsWeakestFriendlyUnitPolicy())->choose($view),
            '⚖️ n°4 en B : la plus faible Might',
        );
    }

    /** @return array{Boardgame, CardInstance} */
    private function board(): array
    {
        $this->skipWithoutArtifacts();

        $board = Boardgame::newDuel('m-229', 'Alice', 'Bo', rngSeed: 229, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return [$board, $this->unit($board, 'p0:mordekaiser', self::MORDEKAISER, 0)];
    }

    private function unit(Boardgame $board, string $instanceId, string $cardId, int $seat): CardInstance
    {
        $unit = new CardInstance($instanceId, $cardId, $seat, $seat, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($unit);

        return $unit;
    }

    private function required(Boardgame $board, CardInstance $mordekaiser): ReplacementChoiceRequired
    {
        try {
            $this->kill()->byInstruction($board, $mordekaiser);
        } catch (ReplacementChoiceRequired $required) {
            self::assertSame($mordekaiser->instanceId, $required->instanceId);

            return $required;
        }

        self::fail('rule 371.2.a : le moteur ne répond jamais à la place du joueur');
    }

    private function kill(): Kill
    {
        return $this->service(Kill::class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = static::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::MORDEKAISER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
