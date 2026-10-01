<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-168 — SFD, rangs 129 à 154** : chaque texte par la forme qu'il ouvre, jamais par un cas écrit
 * pour lui.
 */
final class SpiritforgedRanksOneTwentyNineToOneFiftyFourTest extends KernelTestCase
{
    private const BEAST_BELOW = 'sfd-132-221';

    private const STAR_CROSSED = 'unl-128-219';

    private const FIZZ = 'sfd-140-221';

    private const SWITCHEROO = 'sfd-145-221';

    private const GUARDS = 'sfd-154-221';

    /** `Hextech Ray` — 1 Energy, 1 [Fury] : « *Deal 3 to a unit at a battlefield.* » */
    private const RAY = 'ogn-009-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Mega-Mech` — une unité sans texte, 8 [M]. */
    private const MEGA_MECH = 'ogn-088-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 056 / 056.2 — chaque unité retourne dans la main de SON propriétaire (`their owners' hands`). */
    public function test_beast_below_returns_each_unit_to_its_own_owners_hand(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::BEAST_BELOW, self::STAR_CROSSED] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $effect = $this->compiler()->compileAbility(self::BEAST_BELOW, 0)->effect;
        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps, 'rule 355.8 : deux cibles');

        $board = $this->board();
        $friend = new CardInstance('p0:friend', self::VANILLA, 0, 0, ZoneId::Base);
        $enemy = new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(0)->base->add($friend);
        $board->player(1)->base->add($enemy);

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:friend', 1 => 'p1:enemy'], sourceInstanceId: 'p0:beast');

        self::assertTrue($board->player(0)->hand->contains('p0:friend'), 'rule 056.2 : la main de son propriétaire');
        self::assertTrue($board->player(1)->hand->contains('p1:enemy'), 'rule 056.2 : l’unité ennemie revient chez SON propriétaire');
        self::assertFalse($board->player(0)->hand->contains('p1:enemy'));
    }

    /** 433.1.b — la différence va en Increase à la plus basse et en Decrease à la plus haute. */
    public function test_switcheroo_swaps_the_might_of_two_units_at_one_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SWITCHEROO)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->sameLocation, 'rule 355.11 : « at the same battlefield »');
        self::assertSame(2, $requirement->maximum, 'rule 355.14 : deux unités');

        $board = $this->board();
        $small = new CardInstance('p0:small', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $big = new CardInstance('p1:big', self::MEGA_MECH, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($small);
        $board->battlefieldAt(0)->units->add($big);

        $this->executor()->execute($board, 0, $effect, [0 => ['p0:small', 'p1:big']], sourceInstanceId: 'p0:switch');

        self::assertSame(8, $this->might()->of($board, $small), 'rule 433.1.b : +5 à la plus basse');
        self::assertSame(3, $this->might()->of($board, $big), 'rule 433.1.b : −5 à la plus haute');
    }

    /** 433.1.c — deux Might égales : l'échange ne pose rien. */
    public function test_switcheroo_between_equal_mights_has_no_effect(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::SWITCHEROO)->effect;
        self::assertNotNull($effect);
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:a', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $before = count($board->activeEffects());

        $this->executor()->execute($board, 0, $effect, [0 => ['p0:a', 'p1:b']], sourceInstanceId: 'p0:switch');

        self::assertCount($before, $board->activeEffects(), 'rule 433.1.c');
    }

    /** 359.3.e.14 / 415 — « *ready it* » désigne le token que CETTE résolution vient de créer. */
    public function test_guards_readies_the_token_it_created_when_the_order_is_paid(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->addPower('order', 1);
        $board->chain()->zone->add(new CardInstance('p0:guards', self::GUARDS, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:guards', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));

        $this->action()->resolve($board);
        $token = $this->onlyToken($board);
        self::assertTrue($token->isExhausted(), 'rule 187.3 : un token unité entre épuisé');

        $accept = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, 'accept'),
        ));
        self::assertNotSame([], $accept, 'rule 383.3.a.3 : « You may pay [Y] »');
        $this->action()->decideResolutionCost($board, 0, $accept[0]);

        self::assertFalse($token->isExhausted(), 'rule 415 : le token créé est redressé');
        self::assertSame(0, $board->player(0)->powerAvailable('order'), 'rule 204.3.b : le [Y] est payé');
    }

    /** 359.3.e.6 — décliner laisse le token épuisé. */
    public function test_guards_leaves_the_token_exhausted_when_declined(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->addPower('order', 1);
        $board->chain()->zone->add(new CardInstance('p0:guards', self::GUARDS, 0, 0, ZoneId::Chain));
        $board->pushChainItem(new ChainItem('p0:guards', 0, ChainItemKind::Spell, ChainItemStatus::Finalized, [], origin: ZoneId::Hand));

        $this->action()->resolve($board);
        $decline = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => !str_contains($id, 'accept'),
        ));
        self::assertNotSame([], $decline);
        $this->action()->decideResolutionCost($board, 0, $decline[0]);

        self::assertTrue($this->onlyToken($board)->isExhausted(), 'rule 359.3.e.6');
    }

    /** 390.3.a / 419.3 — le sort JOUÉ depuis le Trash est recyclé après sa résolution. */
    public function test_fizz_recycles_the_spell_it_played(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FIZZ)->isExecutable, 'rule 390.3.a');

        $board = $this->fizzBoard();
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 0, $this->answer($board, true));

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:unit']['id'], $this->base($board));

        if ($board->chain()->oldestPending() !== null) {
            $this->action()->pay($board, 0, $this->base($board));
        }

        $this->action()->resolve($board);
        while ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertTrue($board->chainIsEmpty());
        self::assertNull($board->player(0)->trash->find('p0:ray'), 'rule 390.3.a : recyclé au lieu de rester au Trash');
        self::assertSame('p0:ray', $board->player(0)->mainDeck->cards()[0]->instanceId, 'rule 416.1.c : sous le deck');
    }

    /** 359.3.e.14.a — décliné, rien n'est joué : « *after you play it* » ne recycle rien. */
    public function test_fizz_recycles_nothing_when_nothing_is_played(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->fizzBoard();
        $this->action()->resolve($board);
        $this->action()->decideResolutionCost($board, 0, $this->answer($board, false));

        while ($this->action()->resumableResolution($board)) {
            $this->action()->resumeResolution($board);
        }

        self::assertTrue($board->chainIsEmpty());
        self::assertNotNull($board->player(0)->trash->find('p0:ray'), 'rule 359.3.e.14.a : le sort reste au Trash');
    }

    private function fizzBoard(): Boardgame
    {
        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(0)->base->add(new CardInstance('p0:fizz', self::FIZZ, 0, 0, ZoneId::Base));
        $board->player(0)->trash->add(new CardInstance('p0:ray', self::RAY, 0, 0, ZoneId::Trash));
        $board->player(0)->addPower('fury', 1);
        $board->pushChainItem(new ChainItem(
            'p0:fizz',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:ray'],
            sourceAbilityIndex: 0,
        ));

        return $board;
    }

    private function answer(Boardgame $board, bool $accept): string
    {
        $ids = array_values(array_filter(
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            static fn (string $id): bool => str_contains($id, 'accept') === $accept,
        ));
        self::assertNotSame([], $ids, 'rule 383.3.a.3 : « you may »');

        return (string) $ids[0];
    }

    private function onlyToken(Boardgame $board): CardInstance
    {
        $tokens = array_values(array_filter($board->player(0)->base->cards(), static fn (CardInstance $card): bool => $card->isToken));
        self::assertCount(1, $tokens, 'rule 439.2 : un token créé');

        return $tokens[0];
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-168', 'Alice', 'Bo', rngSeed: 168, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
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

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function might(): UnitMight
    {
        return $this->service(UnitMight::class);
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
        $reader = $this->service(RiftboundCardAstReader::class);

        if ($reader->read(self::FIZZ) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
