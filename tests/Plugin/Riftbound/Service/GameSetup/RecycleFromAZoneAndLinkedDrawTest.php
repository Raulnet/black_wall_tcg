<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **417 — recycler DEPUIS et VERS** (`Sigil of the Storm`, `Forge of the Future`, `Dr. Mundo,
 * Expert`) et **359.3.e.14 — « *Its controller draws 2* »** (`Hidden Blade`) : task-156, T3.
 */
final class RecycleFromAZoneAndLinkedDrawTest extends KernelTestCase
{
    /** « *When you conquer here, recycle one of your runes.* » */
    private const SIGIL = 'ogn-287-298';

    /** « *Kill this: Recycle up to 4 cards from trashes.* » */
    private const FORGE = 'ogn-212-298';

    /** « *At the start of your Beginning Phase, recycle 3 from your trash.* » */
    private const MUNDO = 'ogn-109-298';

    /** « *Kill a unit at a battlefield. Its controller draws 2.* » */
    private const HIDDEN_BLADE = 'ogn-213-298';

    private const RUNE = 'ogn-089-298';

    private const VANILLA = 'ogn-175-298';

    public function test_sigil_recycles_a_designated_friendly_rune_under_its_rune_deck(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->effectAt(self::SIGIL, 0);
        self::assertSame(ExecutableEffect::Recycle, $effect->steps[0]->effect);
        self::assertSame(['rune'], $effect->steps[0]->requirement?->cardTypeIds, 'rule 355.9.a.1');

        $board = $this->board();
        $board->player(0)->runeDeck->add(new CardInstance('p0:deck-rune', self::RUNE, 0, 0, ZoneId::RuneDeck));
        $rune = new CardInstance('p0:rune', self::RUNE, 0, 0, ZoneId::Base);
        $rune->setExhausted(true);
        $board->player(0)->base->add($rune);

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:rune']);

        self::assertNull($board->player(0)->base->find('p0:rune'), 'rule 417.1.b');
        self::assertSame('p0:rune', $board->player(0)->runeDeck->cards()[0]->instanceId, 'rule 417.1 : sous le deck');
        self::assertFalse($rune->isExhausted());
    }

    public function test_forge_designates_up_to_four_cards_of_every_trash_and_returns_each_to_its_owner(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->effectAt(self::FORGE, 1);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->everyOwner, 'rule 108.2 : « from trashes »');
        self::assertSame(4, $requirement->maximum, 'rule 355.13');

        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:t', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->player(1)->trash->add(new CardInstance('p1:t', self::VANILLA, 1, 1, ZoneId::Trash));

        $legal = array_column($this->targetView()->legalFor($board, 0, $requirement), 'instanceId');
        self::assertSame(['p0:t', 'p1:t'], $legal, 'rule 108.2.d : les deux Trash');

        $this->executor()->execute($board, 0, $effect, [0 => ['p0:t', 'p1:t']]);

        self::assertSame(0, $board->player(0)->trash->count() + $board->player(1)->trash->count());
        self::assertNotNull($board->player(0)->mainDeck->find('p0:t'), 'rule 417.1.c');
        self::assertNotNull($board->player(1)->mainDeck->find('p1:t'), 'rule 417.1.c : chez son propriétaire');
    }

    public function test_mundo_recycles_the_whole_trash_without_asking_when_it_holds_three_or_less(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->effectAt(self::MUNDO, 1);
        self::assertTrue($effect->steps[0]->recyclesFromTrash, 'rule 417.6');

        $board = $this->board();
        foreach (['a', 'b'] as $name) {
            $board->player(0)->trash->add(new CardInstance('p0:' . $name, self::VANILLA, 0, 0, ZoneId::Trash));
        }

        self::assertNull($this->executor()->execute($board, 0, $effect), 'rule 417.4 : rien à choisir');
        self::assertSame(0, $board->player(0)->trash->count());
        self::assertSame(6, $board->player(0)->mainDeck->count(), 'rule 417.1 : les deux sous les quatre');
    }

    public function test_mundo_asks_which_three_when_the_trash_holds_more(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->effectAt(self::MUNDO, 1);
        $board = $this->board();
        foreach (['a', 'b', 'c', 'd'] as $name) {
            $board->player(0)->trash->add(new CardInstance('p0:' . $name, self::VANILLA, 0, 0, ZoneId::Trash));
        }

        self::assertSame(0, $this->executor()->execute($board, 0, $effect), 'rule 417.6 : le contrôleur choisit');

        $board->suspendResolution(new SuspendedResolution('p0:mundo', 0, 0, 3, SuspensionStage::TrashChoice));
        foreach (['p0:a', 'p0:c', 'p0:d'] as $instanceId) {
            $this->playCard()->recycleFromTrash($board, 0, $instanceId);
        }

        self::assertTrue($board->suspendedResolution()?->isAnswered());
        self::assertSame(['p0:b'], array_map(static fn (CardInstance $card): string => $card->instanceId, $board->player(0)->trash->cards()));
    }

    public function test_hidden_blade_makes_the_controller_of_the_killed_unit_draw_two(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::HIDDEN_BLADE)->effect;
        self::assertNotNull($effect);
        self::assertSame(0, $effect->steps[1]->controllerOfStep, 'rule 359.3.e.14');

        $board = $this->board();
        $board->player(1)->base->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base));

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:unit']);

        self::assertNotNull($board->player(1)->trash->find('p1:unit'), 'rule 429.2');
        self::assertSame(2, $board->player(1)->hand->count(), 'rule 355.10.d : son contrôleur pioche');
        self::assertSame(0, $board->player(0)->hand->count());
    }

    public function test_hidden_blade_draws_nothing_when_the_kill_is_ignored(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::HIDDEN_BLADE)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        // 359.3.e.6 — la cible a quitté le Board avant la résolution.
        $board->player(1)->hand->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Hand));

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:unit']);

        self::assertSame(1, $board->player(1)->hand->count(), 'rule 359.3.e.14.a : la pioche liée est ignorée');
    }

    private function effectAt(string $cardId, int $abilityIndex): CompiledEffect
    {
        $compiled = $this->compiler()->compileAt(new EffectAddress($cardId, AbilitySection::RulesText, $abilityIndex, []));
        self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        self::assertNotNull($compiled->effect);

        return $compiled->effect;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-156-t3', 'Alice', 'Bo', rngSeed: 156, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();

        foreach ([0, 1] as $seat) {
            for ($i = 0; $i < 4; ++$i) {
                $board->player($seat)->mainDeck->add(new CardInstance(sprintf('p%d:deck%d', $seat, $i), self::VANILLA, $seat, $seat, ZoneId::MainDeck));
            }
        }

        return $board;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function targetView(): RiftboundTargetView
    {
        $service = static::getContainer()->get(RiftboundTargetView::class);
        \assert($service instanceof RiftboundTargetView);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SIGIL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
