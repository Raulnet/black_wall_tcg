<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Damage\BonusDamage;
use App\Plugin\Riftbound\Game\DeclaredTokenCharacteristics;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-228 T1 — la troisième source de Bonus Damage** (713 / 714 / 363 / 808.1.d.3) : `Ziggs, Short-Fused`,
 * « *Abilities of friendly gear deal 1 Bonus Damage* », lu sur la SOURCE de l'item qui résout le Deal
 * (`BonusDamageModifier` `#la-source-de-litem`) — un Bomb mort est un gear ami (⚖️ n°1, option A).
 */
final class RadianceZiggsBonusDamageTest extends KernelTestCase
{
    private const ZIGGS = 'rad-023-167';

    private const ZIGGS_ALT = 'rad-023a-167';

    private const BOMB = 'token:bomb:gear:none';

    private const VANILLA = 'ogn-175-298';

    /** Un sort quelconque — ce qui compte est qu'il soit dans la zone de la Chain pendant qu'il résout (328). */
    private const SPELL = 'ogn-089-298';

    private const FIELD_A = 'ogn-278-298';

    private const FIELD_B = 'ogn-275-298';

    public function test_both_printings_compile_with_the_third_source(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::ZIGGS, self::ZIGGS_ALT] as $cardId) {
            $compilation = $this->service(RiftboundEffectCompiler::class)->compile($cardId);
            self::assertTrue($compilation->isExecutable, $cardId . ' : ' . $compilation->detail);
        }
    }

    public function test_a_dead_friendly_bomb_deathknell_deals_three_with_ziggs_and_two_without(): void
    {
        $this->skipWithoutArtifacts();

        $without = $this->board();
        $this->deathknell($without, 'p0:bomb1');
        self::assertSame(2, $without->findCard('p1:vanilla')?->damage(), 'rule 187.12 : « Deal 2 »');

        $with = $this->board();
        $with->player(0)->base->add(new CardInstance('p0:ziggs', self::ZIGGS, 0, 0, ZoneId::Base));
        $this->deathknell($with, 'p0:bomb1');
        self::assertSame(
            3,
            $with->findCard('p1:vanilla')?->damage(),
            'rule 713 / 808.1.d.3 : le Deathknell d’un Bomb mort est la capacité d’un gear ami (⚖️ n°1)',
        );
    }

    public function test_a_friendly_spell_and_an_enemy_gear_ability_keep_their_printed_amount(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:ziggs', self::ZIGGS, 0, 0, ZoneId::Base));
        $board->chain()->zone->add(new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Chain));
        $board->noteCeasedToken($this->bomb('p1:bomb', 1));
        $board->noteCeasedToken($this->bomb('p0:bomb1', 0));
        $target = $board->findCard('p1:vanilla');
        self::assertNotNull($target);
        $bonus = $this->service(BonusDamage::class);

        self::assertSame(0, $bonus->forDeal($board, 0, 'p0:spell', $target), 'rule 713 : « Abilities », jamais un sort');
        self::assertSame(0, $bonus->forDeal($board, 1, 'p1:bomb', $target), 'rule 740.1.a : un gear ENNEMI');
        self::assertSame(1, $bonus->forDeal($board, 0, 'p0:bomb1', $target));
        self::assertSame(0, $bonus->forDeal($board, 0, null, $target), 'aucune source, aucune capacité');
    }

    public function test_a_dead_ziggs_adds_nothing_and_two_ziggs_add_two(): void
    {
        $this->skipWithoutArtifacts();

        $dead = $this->board();
        $dead->player(0)->trash->add(new CardInstance('p0:ziggs', self::ZIGGS, 0, 0, ZoneId::Trash));
        $this->deathknell($dead, 'p0:bomb1');
        self::assertSame(2, $dead->findCard('p1:vanilla')?->damage(), 'rule 363 : « as long as their source is on the board »');

        $two = $this->board();
        $two->player(0)->base->add(new CardInstance('p0:ziggs', self::ZIGGS, 0, 0, ZoneId::Base));
        $two->player(0)->base->add(new CardInstance('p0:ziggs2', self::ZIGGS_ALT, 0, 0, ZoneId::Base));
        $this->deathknell($two, 'p0:bomb1');
        self::assertSame(4, $two->findCard('p1:vanilla')?->damage(), 'rule 714 : « all instances are summed »');
    }

    /** Le `[Deathknell]` du Bomb (187.12), résolu depuis un jeton qui a cessé d'exister et noté à `battlefield:0`. */
    private function deathknell(Boardgame $board, string $bombId): void
    {
        $board->noteCeasedToken($this->bomb($bombId, 0));

        $effect = $this->service(RiftboundEffectCompiler::class)
            ->compileAt(new EffectAddress(self::BOMB, AbilitySection::RulesText, 1))->effect;
        self::assertInstanceOf(CompiledEffect::class, $effect);

        $this->service(EffectExecutor::class)->execute(
            $board,
            0,
            $effect,
            [0 => 'p1:vanilla'],
            sourceInstanceId: $bombId,
            facts: EventFacts::none()->with(EventFact::At, 'battlefield:0'),
        );
    }

    private function bomb(string $instanceId, int $seat): CardInstance
    {
        return new CardInstance(
            instanceId: $instanceId,
            cardId: self::BOMB,
            ownerIndex: $seat,
            controllerIndex: $seat,
            zone: ZoneId::Battlefield,
            isToken: true,
            declared: new DeclaredTokenCharacteristics(['gear'], null, ['bomb']),
        );
    }

    /** Battlefield 0 : tenu par le siège 1, une unité à lui (5 de Might ou plus : elle survit à 4). */
    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-228-t1', 'Alice', 'Bo', rngSeed: 228, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:a', self::FIELD_A, 1, 1, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:b', self::FIELD_B, 0, 0, ZoneId::BattlefieldZone)),
        ]);
        $board->battlefieldAt(0)->setController(1);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:vanilla', self::VANILLA, 1, 1, ZoneId::Battlefield));

        return $board;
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::BOMB) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
