<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\PendingTrigger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-223 — `[Disarm]`, écrit une fois par la 831** : « *When I attack, give an enemy unit here -X [M] this turn* »
 * (831.1.d) synthétisée sur l'Attacker (383.4.e), UNE capacité par unité sur la Disarm Value TOTALE (831.1.d.1), la
 * valeur sommée des accords (831.2 : deux `Clanging Sentry`, Disarm 2), et la caractéristique (831.3).
 */
final class RadianceDisarmKeywordTest extends KernelTestCase
{
    /** `Mysterious Chronomancer` — `[Disarm 2]`, 4 [M]. */
    private const CHRONOMANCER = 'rad-050-167';

    /** `Siren of the Shallows` — `[Disarm]` + `[Ganking]` ; le corpus la type `spell` (`#un-type-que-la-carte-dement`). */
    private const SIREN = 'rad-097-167';

    /** `Evelynn, In Control` — `[Disarm]` + « *When I hold, if you control a facedown card here, score 1 point* ». */
    private const EVELYNN = 'rad-109-167';

    /** `Clanging Sentry` — « *Your Mechs have [Disarm]* » (831.2). */
    private const SENTRY = 'rad-055-167';

    /** `Mega-Mech` — 8 [M], tag `Mech`, sans texte. */
    private const MECH = 'ogn-088-298';

    /** `Shipyard Skulker` — 3 [M], sans texte. */
    private const VANILLA = 'ogn-175-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_the_disarm_cards_compile_and_the_keyword_writes_its_ability(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::CHRONOMANCER, self::SIREN, self::EVELYNN, 'rad-109a-167', 'rad-sp3-005', self::SENTRY] as $cardId) {
            $compilation = $this->compiler()->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
        }

        $step = $this->compiler()->compileKeywordAbility(TriggeredKeyword::Disarm, self::CHRONOMANCER)->effect?->steps[0];
        self::assertNotNull($step);
        self::assertEquals(
            new ModifierInstruction(EffectLayer::Arithmetic, ModifierOperation::Decrease, EffectDuration::ThisTurn),
            $step->effect,
            'rule 831.1.d : « -X [M] this turn » (479.4.a, 478.4), sans limitation (479.4.b)',
        );
        self::assertSame(['unit'], $step->requirement?->cardTypeIds);
        self::assertSame(TargetController::Enemy, $step->requirement->controller, '« an enemy unit »');
        self::assertTrue($step->requirement->atSourceLocation, 'rule 359.3.f.1 : « here »');
        self::assertNull($step->amount, 'rule 359.3.f.2 : le X est relu à l’exécution');
        self::assertSame(TriggeredKeyword::Disarm, $step->derivedAmount?->keywordValue);

        self::assertSame('831', TriggeredKeyword::Disarm->rule());
        self::assertTrue(TriggeredKeyword::Disarm->synthesizesItsAbility());
        self::assertTrue(TriggeredKeyword::Disarm->carriesAmount(), 'rule 831.1.c');
        self::assertTrue(GrantableKeywords::carriesAValue(TriggeredKeyword::Disarm), 'rule 831.2 : les accords se somment');
        self::assertFalse(GrantableKeywords::carriesAValue(TriggeredKeyword::Hunt), 'aucune règle ne somme un [Hunt] accordé');
        self::assertFalse(GrantableKeywords::carriesAValue(TriggeredKeyword::Vision));
    }

    public function test_gaining_the_attacker_designation_triggers_once_per_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add($this->unit('p0:chrono', self::CHRONOMANCER));
        $board->battlefieldAt(0)->units->add($this->unit('p0:plain', self::VANILLA));
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:chrono'));
        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:plain'));

        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);

        self::assertSame(['p0:chrono'], array_column($placed, 'instanceId'), 'rule 831.1.b / 383.4.e : « When I attack »');
        self::assertSame(0, $placed[0]['seatIndex'], 'rule 383.4.d.2.b');
        self::assertNull($placed[0]['abilityIndex'], 'rule 831.1.d : aucune capacité dans l’artefact');
        $items = $board->chain()->items();
        $item = end($items);
        self::assertNotFalse($item);
        self::assertSame(TriggeredKeyword::Disarm, $item->sourceKeyword);
        self::assertSame('disarm', $item->jsonSerialize()['sourceKeyword'], 'schéma 1.101');

        $trigger = new PendingTrigger('p0:chrono', 0, null, AbilitySection::RulesText, 'gains_attacker_designation', keyword: TriggeredKeyword::Disarm);
        self::assertEquals($trigger, PendingTrigger::fromArray(json_decode((string) json_encode($trigger), true)));
    }

    public function test_the_total_disarm_value_is_given_to_an_enemy_unit_here_this_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add($this->unit('p0:chrono', self::CHRONOMANCER));
        $board->battlefieldAt(1)->units->add($this->unit('p1:far', self::VANILLA, 1));
        self::assertSame(2, $this->layers()->disarmValueOf($board, $board->findCard('p0:chrono') ?? self::fail()), 'rule 831.1.c');

        $step = $this->disarm(self::CHRONOMANCER)->steps[0];
        self::assertNotNull($step->requirement);
        self::assertSame(
            ['p1:vanilla'],
            array_column($this->service(RiftboundTargetView::class)->legalFor($board, 0, $step->requirement, 'p0:chrono'), 'instanceId'),
            'rule 831.1.d : « an enemy unit HERE » — ni l’amie, ni l’ennemie d’ailleurs',
        );

        $this->executor()->execute($board, 0, $this->disarm(self::CHRONOMANCER), [0 => 'p1:vanilla'], sourceInstanceId: 'p0:chrono');

        self::assertSame(1, $this->layers()->of($board, $board->findCard('p1:vanilla') ?? self::fail()), 'rule 479.4.a : 3 - 2');
        $effects = $board->activeEffectsOn('p1:vanilla');
        self::assertCount(1, $effects);
        self::assertSame(EffectDuration::ThisTurn, $effects[0]->duration, 'rule 478.4 : « this turn »');

        $siren = $this->board();
        $siren->battlefieldAt(0)->units->add($this->unit('p0:siren', self::SIREN));
        self::assertSame(1, $this->layers()->disarmValueOf($siren, $siren->findCard('p0:siren') ?? self::fail()), 'rule 831.1.c.3 : X omis = 1');
    }

    public function test_without_an_enemy_unit_here_the_instruction_is_ignored(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(1)->units->add($this->unit('p0:chrono', self::CHRONOMANCER));
        $step = $this->disarm(self::CHRONOMANCER)->steps[0];
        self::assertNotNull($step->requirement);

        self::assertSame([], $this->service(RiftboundTargetView::class)->legalFor($board, 0, $step->requirement, 'p0:chrono'), 'rule 359.3.e.6');
        $this->executor()->execute($board, 0, $this->disarm(self::CHRONOMANCER), [], sourceInstanceId: 'p0:chrono');
        self::assertSame([], $board->activeEffectsOn('p1:vanilla'), 'rule 359.3.e.6 : Ignorée, jamais refusée');
    }

    /** 831.2 — l'exemple de la règle : deux `Clanging Sentry`, un Mech a Disarm 2, et ne part qu'une fois (831.1.d.1). */
    public function test_two_clanging_sentries_give_a_mech_disarm_two_and_one_trigger(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add($this->unit('p0:sentry1', self::SENTRY, zone: ZoneId::Base));
        $board->battlefieldAt(0)->units->add($this->unit('p0:mech', self::MECH));
        $board->battlefieldAt(0)->units->add($this->unit('p1:mech', self::MECH, 1));
        $mech = $board->findCard('p0:mech') ?? self::fail();

        self::assertSame(1, $this->layers()->disarmValueOf($board, $mech), 'rule 831.2 : un accord, X omis = 1');
        self::assertTrue($this->service(KeywordsResolver::class)->has($board, $mech, TriggeredKeyword::Disarm), 'rule 831.3');
        self::assertFalse($this->service(KeywordsResolver::class)->has($board, $board->findCard('p1:mech') ?? self::fail(), TriggeredKeyword::Disarm), 'rule 740.1.a : « Your Mechs »');

        $board->player(0)->base->add($this->unit('p0:sentry2', self::SENTRY, zone: ZoneId::Base));
        self::assertSame(2, $this->layers()->disarmValueOf($board, $mech), 'rule 831.2 : « both of them will have Disarm 2 »');
        self::assertSame(0, $this->layers()->disarmValueOf($board, $board->findCard('p0:sentry1') ?? self::fail()), 'le corpus ne tague pas Clanging Sentry `Mech`');

        $board->emit(new EmittedEvent(GameEvent::GainsAttackerDesignation, 0, 'p0:mech'));
        $placed = $this->service(RiftboundTriggerDetector::class)->detect($board);
        self::assertSame(['p0:mech'], array_column($placed, 'instanceId'), 'rule 831.1.d.1 : « it will only trigger once using the total »');

        $this->executor()->execute($board, 0, $this->disarm(self::MECH), [0 => 'p1:vanilla'], sourceInstanceId: 'p0:mech');
        self::assertSame(1, $this->layers()->of($board, $board->findCard('p1:vanilla') ?? self::fail()), 'rule 831.1.d : 3 - 2');
    }

    /** 359.3.f.1 — « *if you control a facedown card HERE* » : la Facedown Zone du Battlefield d'Evelynn, et elle seule. */
    public function test_evelynn_scores_only_with_a_facedown_card_at_her_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $held = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress(self::EVELYNN, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($held);

        $elsewhere = $this->board();
        $elsewhere->battlefieldAt(1)->setController(0);
        $elsewhere->battlefieldAt(1)->units->add($this->unit('p0:eve', self::EVELYNN));
        $elsewhere->battlefieldAt(0)->setController(0);
        $elsewhere->battlefieldAt(0)->facedownZone->add(new CardInstance('p0:hidden', self::VANILLA, 0, 0, ZoneId::FacedownZone));
        $this->executor()->execute($elsewhere, 0, $held, [], sourceInstanceId: 'p0:eve');
        self::assertSame(0, $elsewhere->player(0)->points(), 'rule 359.3.f.1 : une carte cachée AILLEURS ne compte pas');

        $here = $this->board();
        $here->battlefieldAt(1)->setController(0);
        $here->battlefieldAt(1)->units->add($this->unit('p0:eve', self::EVELYNN));
        $here->battlefieldAt(1)->facedownZone->add(new CardInstance('p0:hidden', self::VANILLA, 0, 0, ZoneId::FacedownZone));
        $this->executor()->execute($here, 0, $held, [], sourceInstanceId: 'p0:eve');
        self::assertSame(1, $here->player(0)->points(), 'rule 107.3.c : « score 1 point »');
    }

    private function disarm(string $cardId): CompiledEffect
    {
        $effect = $this->compiler()->compileKeywordAbility(TriggeredKeyword::Disarm, $cardId)->effect;
        self::assertNotNull($effect);

        return $effect;
    }

    private function unit(string $instanceId, string $cardId, int $seat = 0, ZoneId $zone = ZoneId::Battlefield): CardInstance
    {
        return new CardInstance($instanceId, $cardId, $seat, $seat, $zone);
    }

    /** Battlefield 0 : tenu par le siège 1, une unité à lui (3 [M]). Battlefield 1 : ouvert. */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-223', 'Alice', 'Bo', rngSeed: 223, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(0)->units->add($this->unit('p1:vanilla', self::VANILLA, 1));

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function layers(): LayersResolver
    {
        return $this->service(LayersResolver::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::CHRONOMANCER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
