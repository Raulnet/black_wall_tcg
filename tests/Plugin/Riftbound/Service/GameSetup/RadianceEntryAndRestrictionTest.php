<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\ReadyAll;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Decision\Replacement\AppliesOptionalEntryStatePolicy;
use App\Plugin\Riftbound\Game\Decision\Replacement\EntryStateView;
use App\Plugin\Riftbound\Game\Layers\PermissionRestrictions;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Replacement\ReplacementChoiceRequired;
use App\Plugin\Riftbound\Game\Replacement\ReplacementSite;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-210, T2 — les Replacements d'entrée et la restriction d'objet** : `Entrenched Boar` (369.3 / 371.2 :
 * « *You may have me enter ready. If you do, I can't move this turn.* »), `Hunker Down` (416 / 421.1 / 414 :
 * « *Ready a friendly unit. It can't move this turn. Draw 1.* ») et `Firebrand Raider` (369.3 / 363 / 315.1.b :
 * « *Other units enter ready.* », « *Units don't ready during the Awaken Phase.* »).
 */
final class RadianceEntryAndRestrictionTest extends KernelTestCase
{
    private const BOAR = 'rad-026-167';

    private const HUNKER_DOWN = 'rad-034-167';

    private const FIREBRAND = 'rad-019-167';

    /** `Shipyard Skulker` — une unité sans texte, [3]. */
    private const UNIT = 'ogn-175-298';

    public function test_the_three_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::BOAR, self::HUNKER_DOWN, self::FIREBRAND] as $cardId) {
            $compiled = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_the_boar_asks_at_its_entry_then_enters_ready_and_cannot_move(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->withBoar();

        try {
            $this->action()->play($board, 0, 'p0:boar', $this->base($board));
            self::fail('rule 371.2.a : la question est posée au site d’entrée');
        } catch (ReplacementChoiceRequired $required) {
            self::assertSame('p0:boar', $required->instanceId, 'clefée par l’instance qui entre');
            self::assertSame(ReplacementSite::BoardEntry, $required->site);
            self::assertSame(0, $required->seatIndex, 'rule 374');
        }

        $board = $this->withBoar();
        $board->replacementChoices()->decide('p0:boar', true);
        $this->action()->play($board, 0, 'p0:boar', $this->base($board));

        $boar = $board->player(0)->base->find('p0:boar');
        self::assertNotNull($boar);
        self::assertFalse($boar->isExhausted(), 'rule 369.3 : « enter ready »');
        self::assertTrue(
            $this->service(PermissionRestrictions::class)->forbiddenByEffect($board, 'p0:boar', RestrictedPermission::Move),
            '« If you do, I can’t move this turn »',
        );
    }

    public function test_a_declined_boar_enters_exhausted_and_free_to_move(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->withBoar();
        $board->replacementChoices()->decide('p0:boar', false);
        $this->action()->play($board, 0, 'p0:boar', $this->base($board));

        $boar = $board->player(0)->base->find('p0:boar');
        self::assertNotNull($boar);
        self::assertTrue($boar->isExhausted(), 'rule 359.2.c');
        self::assertFalse($this->service(PermissionRestrictions::class)->forbiddenByEffect($board, 'p0:boar', RestrictedPermission::Move));
        self::assertSame('accept', (new AppliesOptionalEntryStatePolicy())->choose(new EntryStateView(0, 'p0:boar', 'accept', 'decline')), 'l’aveu');
    }

    public function test_hunker_down_readies_restrains_and_draws(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Base);
        $unit->setExhausted(true);
        $board->player(0)->base->add($unit);
        $board->player(0)->mainDeck->add(new CardInstance('p0:draw', self::UNIT, 0, 0, ZoneId::MainDeck));
        $board->player(0)->hand->add(new CardInstance('p0:hunker', self::HUNKER_DOWN, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(1);
        $board->player(0)->addPower('calm', 1);

        $this->action()->play($board, 0, 'p0:hunker', $this->base($board));

        if ($board->chain()->oldestPending() !== null) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        $this->action()->resolve($board);

        self::assertFalse($unit->isExhausted(), 'rule 415');
        self::assertTrue($this->service(PermissionRestrictions::class)->forbiddenByEffect($board, 'p0:unit', RestrictedPermission::Move), 'rule 420.1 / 445');
        self::assertNotNull($board->player(0)->hand->find('p0:draw'), 'rule 413');
    }

    public function test_firebrand_readies_every_other_entering_unit_and_stops_the_awaken_readying(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:raider', self::FIREBRAND, 1, 1, ZoneId::Base));
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::UNIT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);

        $this->action()->play($board, 0, 'p0:unit', $this->base($board));

        $entered = $board->player(0)->base->find('p0:unit');
        self::assertNotNull($entered);
        self::assertFalse($entered->isExhausted(), 'rule 369.3 / 363 : « Other units », de tout contrôleur');

        $entered->setExhausted(true);
        $readied = $this->service(ReadyAll::class)->controlledBy($board, 0);
        self::assertNotContains('p0:unit', $readied, 'rule 315.1.b : « Units don’t ready during the Awaken Phase »');
        self::assertTrue($entered->isExhausted());
    }

    private function withBoar(): Boardgame
    {
        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:boar', self::BOAR, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(2);

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board, int $seat = 0): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, $seat)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-210-t2', 'Alice', 'Bo', rngSeed: 210, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BOAR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
