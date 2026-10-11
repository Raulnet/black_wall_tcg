<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Action\Hide;
use App\Plugin\Riftbound\Game\Action\ZoneTransfer;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\RunePoolPayment;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-227, T3 — « *one of them* », le sujet d'un déclencheur de GROUPE** (`Demacian Standard` rad-156-167) :
 * « *When one or more friendly units attack here, give one of them +2 [M] this turn* » part UNE fois par acte
 * (383.4.e.2.a), et la désignation s'offre parmi les unités du lot (⚖️ n°3 en A).
 */
final class RadianceGroupTriggerAndControlTest extends KernelTestCase
{
    private const STANDARD = 'rad-156-167';

    private const VANILLA = 'ogn-175-298';

    private const EXTRACTOR = 'rad-052-167';

    private const BUSHWHACK = 'rad-108-167';

    /** Une carte que la main porte, cachée à la main (811.1.b) — l'arbitre est la Game Action, jamais l'offre. */
    private const A_CARD = 'a-hidden';

    public function test_demacian_standard_compiles_with_its_two_triggers(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::STANDARD);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);

        $listeners = $this->compiler()->listeners(self::STANDARD);
        $attack = array_values(array_filter($listeners, static fn ($listener): bool => $listener->events === [GameEvent::GainsAttackerDesignation]));
        self::assertCount(1, $attack);
        self::assertTrue($attack[0]->group, '383.4.e.2.a — « one or more »');
        self::assertTrue($this->compiler()->compileAbility(self::STANDARD, 2)->isExecutable, '« When you hold here, you may return this »');
    }

    /** **Le second déclencheur** — « *When you hold here, you may return this to its owner's hand* » — part et se lit. */
    public function test_holding_here_triggers_the_optional_return(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->setController(0);
        $board->emit(new EmittedEvent(GameEvent::Held, 0, 'bf:a', ['p0:a'], EventFacts::none()->with(EventFact::At, 'battlefield:0')));
        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);

        self::assertSame([['p0:standard', 2]], array_map(static fn (array $p): array => [$p['instanceId'], $p['abilityIndex']], $placed), '« When you hold here »');
    }

    /** **Un lot de deux** : une question à deux candidates, +2 sur l'une seule. */
    public function test_a_lot_of_two_asks_one_question_between_its_two_units(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $act = $board->newAct();
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:a', facts: self::here(), act: $act));
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:b', facts: self::here(), act: $act));

        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertSame(['p0:standard'], array_column($placed, 'instanceId'), '383.4.e.2.a — une fois pour le lot');

        $items = $board->chain()->items();
        $item = end($items);
        self::assertNotFalse($item);
        self::assertSame(['p0:a', 'p0:b'], $item->identity->objects());
        /** @var array<string, mixed> $payload */
        $payload = $item->jsonSerialize();
        self::assertSame(['p0:a', 'p0:b'], $payload['eventLot'] ?? null, 'schéma 1.103');

        $this->action()->pendingAbility($board);
        $targets = $this->action()->pendingTargets($board);
        self::assertSame(['p0:a', 'p0:b'], array_column($targets, 'instanceId'), 'les unités du lot, et elles seules');

        $this->action()->chooseTarget($board, 0, (string) $targets[1]['id'], $this->base($board));
        $this->resolveAll($board);

        self::assertSame(3, $this->might($board, 'p0:a'));
        self::assertSame(5, $this->might($board, 'p0:b'), '+2 [M] sur l’une seule');
    }

    /** **Un lot d'une** unité : la désignation est prise d'office (355.10.d.2). */
    public function test_a_lot_of_one_is_taken_without_asking(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:a', facts: self::here(), act: $board->newAct()));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->action()->pendingAbility($board);

        self::assertSame([], $this->action()->pendingTargets($board), '355.10.d.2 — une seule candidate');
        $this->resolveAll($board);
        self::assertSame(5, $this->might($board, 'p0:a'));
        self::assertSame(3, $this->might($board, 'p0:b'), 'l’unité hors du lot n’en est pas');
    }

    /** **Deux arrivées successives** : deux actes, deux départs, chacun sur SON unité. */
    public function test_two_successive_arrivals_fire_twice_each_on_its_own_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:a', facts: self::here(), act: $board->newAct()));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->resolveAll($board);

        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:b', facts: self::here(), act: $board->newAct()));
        $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->action()->pendingAbility($board);
        self::assertSame([], $this->action()->pendingTargets($board), '⚖️ n°3 — l’unité arrivée avant n’est pas du second lot');
        $this->resolveAll($board);

        self::assertSame(5, $this->might($board, 'p0:a'));
        self::assertSame(5, $this->might($board, 'p0:b'));
    }

    /** **Jamais deux fois par unité dans un même lot** — et un lot d'un objet n'est pas un lot. */
    public function test_a_unit_counts_once_in_its_lot(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $act = $board->newAct();
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:a', facts: self::here(), act: $act));
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:a', facts: self::here(), act: $act));

        self::assertCount(1, $this->service(RiftboundTriggerDetector::class)->detect($board));
        $items = $board->chain()->items();
        $item = end($items);
        self::assertNotFalse($item);
        self::assertSame(['p0:a'], $item->identity->objects());
        self::assertArrayNotHasKey('eventLot', $item->jsonSerialize());

        $trigger = new PendingTrigger('p0:standard', 0, 1, AbilitySection::RulesText, 'gains_attacker_designation', identity: new EventIdentity(0, 'p0:a', ['p0:a', 'p0:b']));
        self::assertEquals($trigger, PendingTrigger::fromArray(json_decode((string) json_encode($trigger), true)), 'schéma 1.103 — relu');
    }

    public function test_resource_extractor_and_bushwhack_trap_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::EXTRACTOR, self::BUSHWHACK] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->refusal?->value . ' ' . $compiled->detail);
        }
    }

    /**
     * **190.4.a — « *if you control this battlefield* »** : la case du gear, contrôlée par son contrôleur, et le jeton
     * Gold (187.5) entre épuisé ; contrôlée par l'adversaire, ou le gear à sa Base, rien.
     */
    public function test_resource_extractor_plays_an_exhausted_gold_only_when_its_battlefield_is_controlled(): void
    {
        $this->skipWithoutArtifacts();

        $controlled = $this->extractorBoard(controller: 0, atBase: false);
        self::assertCount(1, $this->endTheTurn($controlled), '190.4.a — la case est à lui');
        $gold = array_values(array_filter($controlled->player(0)->base->cards(), static fn (CardInstance $card): bool => $card->isToken));
        self::assertCount(1, $gold, '187.5 — un Gold gear token');
        self::assertTrue($gold[0]->isExhausted(), '« exhausted »');

        $theirs = $this->extractorBoard(controller: 1, atBase: false);
        $this->endTheTurn($theirs);
        self::assertSame([], array_values(array_filter($theirs->player(0)->base->cards(), static fn (CardInstance $card): bool => $card->isToken)), '190.4.a — la case est à l’adversaire');

        $atBase = $this->extractorBoard(controller: 0, atBase: true);
        $this->endTheTurn($atBase);
        self::assertSame(['p0:extractor'], array_column(array_map(static fn (CardInstance $card): array => ['id' => $card->instanceId], $atBase->player(0)->base->cards()), 'id'), 'à sa Base, aucun « this battlefield »');
    }

    /**
     * **107.3.b.1 / 811.1.b — « *While you control this battlefield, that player may hide an additional card here* »** :
     * une seconde carte se cache sous `Bushwhack Trap` contrôlé, et elle est refusée sinon.
     */
    public function test_bushwhack_trap_lets_a_second_card_hide_here_only_while_controlled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->hideBoard();
        $grants = new PermissionGrants($this->service(PrintedCharacteristics::class));
        self::assertSame(2, $grants->maximumOccupancy($board, 0), '107.3.b.1 — une de plus');

        $hide = new Hide(new ZoneTransfer(), new RunePoolPayment(), $grants);
        $hide->perform($board, 0, 'p0:hand:0', 0, new CardCost(0, 0, [], 1));
        $hide->perform($board, 0, 'p0:hand:1', 0, new CardCost(0, 0, [], 1));
        self::assertSame(2, $board->battlefieldAt(0)->facedownZone->count(), '811.1.b — deux cartes cachées ici');

        $lost = $this->hideBoard();
        $lost->battlefieldAt(0)->units->find('p0:trap')?->setController(1);
        self::assertSame(1, $grants->maximumOccupancy($lost, 0), '190.4.a — le gear n’est plus à celui qui tient la case');
        $hide->perform($lost, 0, 'p0:hand:0', 0, new CardCost(0, 0, [], 1));

        try {
            $hide->perform($lost, 0, 'p0:hand:1', 0, new CardCost(0, 0, [], 1));
            self::fail('107.3.b — une seule carte cachée');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('107.3.b', $refusal->rule);
        }
    }

    private function extractorBoard(int $controller, bool $atBase): Boardgame
    {
        $board = Boardgame::newDuel('m-227-extractor', 'Alice', 'Bo', rngSeed: 227, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone), $controller),
            new Battlefield(new CardInstance('bf:b', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p' . $controller . ':holder', self::VANILLA, $controller, $controller, ZoneId::Battlefield));
        $extractor = new CardInstance('p0:extractor', self::EXTRACTOR, 0, 0, $atBase ? ZoneId::Base : ZoneId::Battlefield);
        $atBase ? $board->player(0)->base->add($extractor) : $board->battlefieldAt(0)->units->add($extractor);

        return $board;
    }

    /** @return list<array<string, mixed>> */
    private function endTheTurn(Boardgame $board): array
    {
        $board->emit(new EmittedEvent(GameEvent::EndingStepStarted, 0));
        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);
        $this->resolveAll($board);

        return $placed;
    }

    private function hideBoard(): Boardgame
    {
        $board = Boardgame::newDuel('m-227-bushwhack', 'Alice', 'Bo', rngSeed: 227, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone), 0),
            new Battlefield(new CardInstance('bf:b', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone), 1),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:holder', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:trap', self::BUSHWHACK, 0, 0, ZoneId::Battlefield));

        foreach ([0, 1] as $copy) {
            $board->player(0)->hand->add(new CardInstance('p0:hand:' . $copy, self::A_CARD, 0, 0, ZoneId::Hand));
            $board->player(0)->addPower('fury');
        }

        return $board;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-227-standard', 'Alice', 'Bo', rngSeed: 227);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', 'a-battlefield', 1, 1, ZoneId::BattlefieldZone), 1),
            new Battlefield(new CardInstance('bf:b', 'a-battlefield', 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:standard', self::STANDARD, 0, 0, ZoneId::Battlefield));
        foreach (['p0:a', 'p0:b'] as $instanceId) {
            // 466.2.c.3 — la désignation que le fait crie est posée, comme le Cleanup la pose (`#elle-crie-la-transition`).
            $unit = new CardInstance($instanceId, self::VANILLA, 0, 0, ZoneId::Battlefield);
            $unit->addStatusMarker(Showdown::ATTACKER);
            $board->battlefieldAt(0)->units->add($unit);
        }

        return $board;
    }

    /** 359.3.f.1 — le Battlefield du Combat, que le Cleanup note sur le cri. */
    private static function here(): EventFacts
    {
        return EventFacts::none()->with(EventFact::At, 'battlefield:0');
    }

    private function might(Boardgame $board, string $instanceId): int
    {
        return (int) $this->service(LayersResolver::class)->of($board, $board->findCard($instanceId) ?? self::fail($instanceId));
    }

    private function resolveAll(Boardgame $board): void
    {
        while (!$board->chainIsEmpty()) {
            if ($this->action()->pendingAbility($board) === null) {
                $this->action()->resolve($board);
            }
        }
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::STANDARD) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
