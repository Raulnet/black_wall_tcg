<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-161, T3** — `Kai'Sa, Evolutionary` (419.3 / 356.1.b.2 / 359.3 : « *When I conquer, you may
 * play a spell from your trash with Energy cost less than your points without paying its Energy cost.
 * Then recycle it.* »). Le sort est posé, la résolution extérieure PARQUE (ADR 0070), le sort suit son
 * Process of Play — ses cibles, le Power dû — puis résout, et la résolution reprend : le sort est
 * recyclé.
 */
final class KaisaPlaysASpellFromTheTrashTest extends KernelTestCase
{
    private const KAISA = 'ogn-112-298';

    /** `Hextech Ray` — 1 Energy, 1 [Fury] : « *Deal 3 to a unit at a battlefield.* » */
    private const RAY = 'ogn-009-298';

    /** `Falling Star` — 2 Energy : trop chère pour 2 points. */
    private const STAR = 'ogn-029-298';

    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_kaisa_compiles_and_bounds_the_spell_by_the_controllers_points(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::KAISA, 'ogn-112a-298'] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $requirement = $this->compiler()->compileAbility(self::KAISA, 1)->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->costBound?->energyBelowChooserPoints, 'rule 206 : « less than your points »');

        $board = $this->board(points: 2);
        $offered = array_map(
            static fn (array $card): string => (string) $card['instanceId'],
            $this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement),
        );
        self::assertSame(['p0:ray'], $offered, 'rule 206 : 1 < 2 ; 2 ne l’est pas');
    }

    public function test_the_spell_is_played_for_its_power_resolves_then_is_recycled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(points: 2);
        $board->pushChainItem(new ChainItem(
            'p0:kaisa',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:ray'],
            sourceAbilityIndex: 1,
        ));

        $this->action()->resolve($board);
        $accept = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, 'accept'),
        ));
        self::assertNotSame([], $accept, 'rule 383.3.a.3 : « you may »');
        $this->action()->decideResolutionCost($board, 0, $accept[0]);

        self::assertTrue($board->suspendedResolution()?->isParked(), 'rule 359.3 : la résolution extérieure attend le sort');
        self::assertSame('p0:ray', $board->chain()->oldestPending()?->instanceId, 'rule 419.3.b : le sort est Pending');

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        self::assertSame(['p0:kaisa', 'p1:unit'], array_keys($targets), 'rule 355.5 : l’étape 2 du sort, « a unit »');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:unit']['id'], $this->base($board));

        if ($this->stillPending($board)) {
            // 444 — un pool qui couvre paie sans question ; sinon le siège paie ici.
            $this->action()->pay($board, 0, $this->base($board));
        }

        self::assertNull($board->chain()->oldestPending(), 'rule 358 : le sort est finalisé');
        self::assertSame(0, $board->player(0)->powerAvailable('fury'), 'rule 356.1.b.2 : le Power reste dû');
        self::assertSame(0, $board->player(0)->energy(), 'rule 356.1.b.2 : l’Energy est ignorée');

        $this->action()->resolve($board);
        self::assertTrue($this->action()->resumableResolution($board), 'le sort est sorti : la résolution reprend');
        $this->action()->resumeResolution($board);

        self::assertTrue($board->player(1)->base->contains('p1:unit') === false, 'rule 417 : 3 dégâts ont été infligés');
        self::assertNull($board->suspendedResolution());
        self::assertTrue($board->chainIsEmpty(), 'la capacité de Kai’Sa a fini');
        self::assertNull($board->player(0)->trash->find('p0:ray'), 'rule 416 : « Then recycle it »');
        self::assertSame('p0:ray', $board->player(0)->mainDeck->cards()[0]->instanceId, 'rule 416.1.c : sous le deck');
    }

    public function test_an_unpayable_spell_is_not_played_and_is_still_recycled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(points: 2, fury: 0);
        $board->pushChainItem(new ChainItem(
            'p0:kaisa',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:ray'],
            sourceAbilityIndex: 1,
        ));

        $this->action()->resolve($board);
        $accept = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, 'accept'),
        ));

        if ($accept !== []) {
            $this->action()->decideResolutionCost($board, 0, $accept[0]);
        }

        while ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertNull($board->suspendedResolution(), 'rule 419.3.c : rien n’est joué, la résolution continue');
        self::assertTrue($board->chainIsEmpty());
        self::assertSame('p0:ray', $board->player(0)->mainDeck->cards()[0]->instanceId, 'rule 416 : « Then recycle it » — la carte nommée, restée au Trash');
    }

    private function stillPending(Boardgame $board): bool
    {
        return $board->chain()->oldestPending() !== null;
    }

    private function board(int $points, int $fury = 1): Boardgame
    {
        $board = Boardgame::newDuel('m-161-t3', 'Alice', 'Bo', rngSeed: 161, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $battlefield = new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone), controllerIndex: 0);
        $battlefield->units->add(new CardInstance('p0:kaisa', self::KAISA, 0, 0, ZoneId::Battlefield));
        $battlefield->units->add(new CardInstance('p1:unit', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$battlefield, new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone))]);
        $board->player(0)->trash->add(new CardInstance('p0:ray', self::RAY, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:star', self::STAR, 0, 0, ZoneId::Trash));
        $board->player(0)->mainDeck->add(new CardInstance('p0:deck', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->addPoints($points);

        if ($fury > 0) {
            $board->player(0)->addPower('fury', $fury);
        }

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::KAISA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
