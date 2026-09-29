<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-162, T2** — `Twisted Fate, Gambler` (387 / 387.1.b / 388.1 / 424 / 416.1.b : « *When I
 * attack, reveal the top rune of your rune deck, then recycle it. Do one of the following based on
 * its domain* ») : la branche est un NOUVEL item Pending de la Chain (`ReflexiveTriggerInstruction`
 * `#une-branche-est-un-item`, schéma 1.68).
 */
final class TwistedFateReflexiveTriggerTest extends KernelTestCase
{
    private const TWISTED_FATE = 'ogn-200-298';

    /** `Shipyard Skulker`, 3 [M], sans texte. */
    private const UNIT = 'ogn-175-298';

    private const FURY_RUNE = 'ogn-007-298';

    private const MIND_RUNE = 'ogn-089-298';

    private const ORDER_RUNE = 'ogn-214-298';

    private const CALM_RUNE = 'ogn-042-298';

    public function test_the_attack_trigger_compiles_to_one_reflexive_step_with_three_branches(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::TWISTED_FATE, 0);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);
        self::assertCount(1, $compiled->effect->steps);
        $reflexive = $compiled->effect->steps[0]->effect;
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $reflexive);
        self::assertSame(['fury', 'mind', 'order'], array_column($reflexive->branches, 'domain'));

        // 355.9.b — « all OTHER enemy units here » : l'autre est l'unité désignée, pas la source.
        $each = $reflexive->branches[0]['steps'][1]->eachRequirement;
        self::assertSame(0, $each?->excludes?->ofStep);
    }

    public function test_a_mind_rune_puts_a_draw_on_the_chain_as_a_new_item(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::MIND_RUNE);
        $board->player(0)->mainDeck->add(new CardInstance('p0:card', self::UNIT, 0, 0, ZoneId::MainDeck));

        $this->action()->resolve($board);

        $item = $board->topChainItem();
        self::assertNotNull($item, 'rule 388.1 : un nouvel item');
        self::assertSame(1, $item->reflexiveBranch, 'rule 387.1.b : la branche [Mind]');
        self::assertTrue($item->isPending(), 'rule 388.1 : un Pending Item');
        self::assertSame(0, $item->controllerIndex, 'rule 191.4.a');
        self::assertCount(1, $board->chain()->items(), 'l’item qui a résolu est sorti, pas la branche');
        self::assertSame('p0:rune', $board->player(0)->runeDeck->cards()[0]->instanceId, 'rule 416.1.b : sous le Rune Deck');
        self::assertSame([], $board->player(0)->hand->cards(), 'rien n’est pioché avant la branche');

        $this->action()->pendingAbility($board);
        self::assertFalse($item->isPending(), 'rule 400.1 : finalisée sans rien demander');
        $this->action()->resolve($board);

        self::assertNotNull($board->player(0)->hand->find('p0:card'), 'rule 413 : Draw 1');
        self::assertTrue($board->chainIsEmpty());
    }

    public function test_an_order_rune_asks_for_the_stun_target_when_the_branch_is_finalized(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::ORDER_RUNE);
        $this->action()->resolve($board);
        $this->action()->pendingAbility($board);

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        self::assertSame(['p1:home', 'p1:a', 'p1:b'], array_keys($targets), 'rule 402.2 : « Stun an enemy unit »');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:b']['id'], $this->base($board));
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);

        self::assertTrue($board->findCard('p1:b')?->isStunned());
        self::assertFalse($board->findCard('p1:a')?->isStunned());
    }

    public function test_a_fury_rune_deals_two_to_one_enemy_here_and_one_to_the_others(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::FURY_RUNE);
        $this->action()->resolve($board);
        $this->action()->pendingAbility($board);

        $targets = array_column($this->action()->pendingTargets($board), null, 'instanceId');
        self::assertSame(['p1:a', 'p1:b'], array_keys($targets), 'rule 359.3.f.1 : « here »');
        $this->action()->chooseTarget($board, 0, (string) $targets['p1:a']['id'], $this->base($board));
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);

        self::assertSame(2, $board->findCard('p1:a')?->damage(), 'rule 355.9.b : 2, et pas 3');
        self::assertSame(1, $board->findCard('p1:b')?->damage());
        self::assertSame(0, $board->findCard('p1:home')?->damage(), 'pas ici');
    }

    public function test_a_rune_of_another_domain_puts_nothing(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::CALM_RUNE);
        $this->action()->resolve($board);

        self::assertTrue($board->chainIsEmpty(), 'rule 359.3.e.11 : aucune branche ne correspond');
        self::assertSame('p0:rune', $board->player(0)->runeDeck->cards()[0]->instanceId, 'rule 416.1.b');
    }

    public function test_the_branch_round_trips_and_is_absent_from_any_other_item(): void
    {
        $item = new ChainItem('p0:tf', 0, ChainItemKind::Ability, sourceAbilityIndex: 0, reflexiveBranch: 2);
        $payload = json_decode((string) json_encode($item), true);
        \assert(is_array($payload));

        self::assertSame(2, $payload['reflexiveBranch'] ?? null, 'schéma 1.68');
        self::assertSame(2, ChainItem::fromArray($payload)->reflexiveBranch);
        self::assertSame(2, $item->effectAddress($this->boardWith('p0:tf'))?->reflexiveBranch, 'rule 388.1 : l’adresse la porte');

        $plain = json_decode((string) json_encode(new ChainItem('p0:tf', 0, ChainItemKind::Ability, sourceAbilityIndex: 0)), true);
        \assert(is_array($plain));
        self::assertArrayNotHasKey('reflexiveBranch', $plain, 'ABSENTE, un payload 1.67 identique');
        self::assertNull(ChainItem::fromArray($plain)->reflexiveBranch, 'lecture EXACTE d’un 1.67');

        $this->expectException(\UnexpectedValueException::class);
        ChainItem::fromArray(['reflexiveBranch' => 'fury'] + $payload);
    }

    private function boardWith(string $instanceId): Boardgame
    {
        $board = Boardgame::newDuel('m-162-rt', 'Alice', 'Bo', rngSeed: 162);
        $board->player(0)->base->add(new CardInstance($instanceId, self::TWISTED_FATE, 0, 0, ZoneId::Base));

        return $board;
    }

    /** Twisted Fate attaque au Battlefield 0 ; son Attack Trigger est finalisé sur la Chain. */
    private function board(string $topRune): Boardgame
    {
        $board = Boardgame::newDuel('m-162-t2', 'Alice', 'Bo', rngSeed: 162, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::UNIT, 1, 1, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:tf', self::TWISTED_FATE, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:b', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:home', self::UNIT, 1, 1, ZoneId::Base));
        $board->player(0)->runeDeck->add(new CardInstance('p0:under', self::CALM_RUNE, 0, 0, ZoneId::RuneDeck));
        $board->player(0)->runeDeck->add(new CardInstance('p0:rune', $topRune, 0, 0, ZoneId::RuneDeck));
        $board->pushChainItem(new ChainItem('p0:tf', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));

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
        if ($this->service(RiftboundCardAstReader::class)->read(self::TWISTED_FATE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
