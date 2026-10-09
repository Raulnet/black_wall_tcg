<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-210, T3 — le Split situé, le choix de zone, les runes, le « *instead* » d'une autre sorte** : `Scorched
 * Earth` (355.14 / 355.11.b : « *Deal 5 damage split among units at a single battlefield.* »), `Rally for War`
 * (355.5 / 170.11.a / 187.1 : « *Choose an occupied enemy battlefield. Play three 1 [M] Recruit unit tokens there.* »),
 * `Coalesced Energy` (417.1.b / 431.2 : « *recycle all your runes, then channel 4 runes exhausted.* ») et `Iridescent
 * Avian` (427.1.b.1 : « *[Buff] a unit. If it's already buffed, give it +2 [M] this turn instead.* »).
 */
final class RadianceSplitZoneAndRunesTest extends KernelTestCase
{
    private const SCORCHED_EARTH = 'rad-006-167';

    private const RALLY = 'rad-007-167';

    private const COALESCED = 'rad-016-167';

    private const AVIAN = 'rad-027-167';

    /** `Shipyard Skulker` — une unité sans texte, [3], 3 Might. */
    private const UNIT = 'ogn-175-298';

    private const RUNE = 'ogn-126-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    public function test_the_four_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::SCORCHED_EARTH, self::RALLY, self::COALESCED, self::AVIAN] as $cardId) {
            $compiled = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_scorched_earth_designates_up_to_five_units_sharing_one_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->service(RiftboundEffectCompiler::class)->compile(self::SCORCHED_EARTH)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertSame(5, $requirement->maximum, 'rule 355.14.c : au plus le montant');
        self::assertTrue($requirement->sameLocation, 'rule 355.11.b : « at a single battlefield »');
        self::assertTrue($effect->steps[0]->splitsItsAmount, 'rule 355.14.e');
    }

    public function test_rally_for_war_offers_only_an_occupied_enemy_battlefield_and_plays_three_recruits_there(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:there', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->setController(1);
        $board->player(0)->hand->add(new CardInstance('p0:rally', self::RALLY, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $board->player(0)->addPower('fury', 1);

        $this->action()->play($board, 0, 'p0:rally', $this->base($board));
        $targets = array_column($this->action()->pendingTargets($board), 'instanceId');

        if ($targets !== []) {
            self::assertSame(['bf:1'], $targets, 'rule 170.11.a / 188 : occupé ET contrôlé par un adversaire');
            $this->action()->chooseTarget($board, 0, (string) $this->action()->pendingTargets($board)[0]['id'], $this->base($board));
        }

        if ($board->chain()->oldestPending() !== null) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        $this->action()->resolve($board);

        $recruits = array_filter(
            $board->battlefieldAt(1)->units->cards(),
            static fn (CardInstance $card): bool => $card->isToken && $card->controllerIndex() === 0,
        );
        self::assertCount(3, $recruits, 'rule 187.1 : trois Recruit, « there »');
        self::assertCount(0, $board->battlefieldAt(0)->units->cards());
    }

    public function test_rally_for_war_is_not_offered_without_an_occupied_enemy_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:mine', self::UNIT, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->setController(0);
        $board->battlefieldAt(1)->setController(1);
        $board->player(0)->hand->add(new CardInstance('p0:rally', self::RALLY, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $board->player(0)->addPower('fury', 1);

        $plays = array_column($this->service(RiftboundSeatOffer::class)->of($board, 0)['plays'], 'instanceId');
        self::assertNotContains('p0:rally', $plays, 'rule 355.8 : bf:1 est à l’adversaire mais vide, bf:0 est occupé mais à moi');
    }

    public function test_coalesced_energy_recycles_every_rune_then_channels_four_exhausted(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:coalesced', self::COALESCED, 0, 0, ZoneId::Base));

        foreach (['a', 'b'] as $id) {
            $board->player(0)->base->add(new CardInstance('p0:rune-' . $id, self::RUNE, 0, 0, ZoneId::Base));
        }

        foreach (['c', 'd', 'e', 'f', 'g'] as $id) {
            $board->player(0)->runeDeck->add(new CardInstance('p0:deck-' . $id, self::RUNE, 0, 0, ZoneId::RuneDeck));
        }

        $effect = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress(self::COALESCED, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, sourceInstanceId: 'p0:coalesced');

        $onBoard = array_values(array_filter(
            $board->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->cardId === self::RUNE,
        ));
        self::assertCount(4, $onBoard, 'rule 417.1.b puis 431 : deux recyclées, quatre channelées');
        self::assertNull($board->player(0)->base->find('p0:rune-a'), 'rule 417.1.b');

        foreach ($onBoard as $rune) {
            self::assertTrue($rune->isExhausted(), 'rule 431.2 : « exhausted »');
        }

        self::assertCount(3, $board->player(0)->runeDeck->cards(), '7 - 4');
    }

    public function test_iridescent_avian_buffs_or_gives_two_might_instead(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress(self::AVIAN, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        $might = $this->service(LayersResolver::class);

        $board = $this->board();
        $plain = new CardInstance('p0:plain', self::UNIT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($plain);
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'p0:plain'], sourceInstanceId: 'p0:plain');
        self::assertTrue($plain->isBuffed(), 'rule 427.1.b');
        self::assertSame(4, $might->of($board, $plain), '3 + le buff');

        $board = $this->board();
        $buffed = new CardInstance('p0:buffed', self::UNIT, 0, 0, ZoneId::Base);
        $buffed->placeBuff();
        $board->player(0)->base->add($buffed);
        $this->service(EffectExecutor::class)->execute($board, 0, $effect, [0 => 'p0:buffed'], sourceInstanceId: 'p0:buffed');
        self::assertSame(1, $buffed->buffCount(), 'rule 427.1.b.1 : pas de second buff');
        self::assertSame(6, $might->of($board, $buffed), '3 + 1 + « +2 [M] this turn instead »');
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-210-t3', 'Alice', 'Bo', rngSeed: 210, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::RALLY) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
