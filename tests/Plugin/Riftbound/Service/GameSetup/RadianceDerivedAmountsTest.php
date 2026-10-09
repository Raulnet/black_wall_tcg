<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-211, T2 — les montants dérivés et les couches** : `High Note` (414.2 : « *–[M] this turn equal to the
 * number of exhausted units you control* »), `Improvised Projectile` (206 : « *Deal damage equal to its Energy cost* »),
 * `Piltovan Guidebot` (477.1.a.1 / 206 : « *have my base Might become equal to that card's Energy cost this turn* »,
 * la forme de `Lulu`) et `K'Sante, Dauntless` (432.1 / 814.2 : « *double the [Shield] of a unit you control here* »).
 */
final class RadianceDerivedAmountsTest extends KernelTestCase
{
    private const HIGH_NOTE = 'rad-048-167';

    private const PROJECTILE = 'rad-056-167';

    private const GUIDEBOT = 'rad-057-167';

    private const KSANTE = 'rad-045-167';

    private const LULU = 'rad-110-167';

    /** `Resplendent Rostrum` — un gear, dont l'Energy imprimée est le montant d'`Improvised Projectile`. */
    private const GEAR = 'rad-046-167';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    public function test_the_texts_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::HIGH_NOTE, self::PROJECTILE, self::GUIDEBOT, self::KSANTE, 'rad-045a-167', self::LULU] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    public function test_high_note_lowers_by_the_count_of_exhausted_friendly_units(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $target = new CardInstance('p1:target', self::UNIT, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(1)->units->add($target);

        foreach (['a', 'b', 'c'] as $i => $name) {
            $mine = new CardInstance('p0:' . $name, self::UNIT, 0, 0, ZoneId::Base);
            $mine->setExhausted($i < 2);
            $board->player(0)->base->add($mine);
        }

        $before = $this->might()->of($board, $target);
        $effect = $this->compiler()->compile(self::HIGH_NOTE)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p1:target']);

        self::assertSame(max(0, (int) $before - 2), $this->might()->of($board, $target), 'rule 414.2 : deux unités épuisées, -2');
    }

    public function test_improvised_projectile_deals_the_printed_energy_cost_of_the_chosen_gear(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($gear);
        $enemy = new CardInstance('p1:enemy', self::UNIT, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(1)->units->add($enemy);

        $effect = $this->compiler()->compile(self::PROJECTILE)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:gear', 1 => 'p1:enemy']);

        $cost = $this->printed()->printedCostOf($gear)->energy;
        self::assertGreaterThan(0, $cost);
        $dealt = $board->findCard('p1:enemy')?->damage() ?? ($board->player(1)->trash->contains('p1:enemy') ? $cost : 0);
        self::assertSame($cost, $dealt, 'rule 206 : le coût IMPRIMÉ du gear désigné');
    }

    public function test_the_guidebot_takes_the_energy_cost_of_the_card_just_played(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $guidebot = new CardInstance('p0:guidebot', self::GUIDEBOT, 0, 0, ZoneId::Base);
        $played = new CardInstance('p0:played', self::GEAR, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($guidebot);
        $board->player(0)->base->add($played);

        $effect = $this->compiler()->compileAbility(self::GUIDEBOT, 0)->effect;
        self::assertNotNull($effect);
        $identity = new EventIdentity(0, 'p0:played');
        $asked = $this->executor()->execute($board, 0, $effect, sourceInstanceId: 'p0:guidebot', identity: $identity);
        self::assertSame(0, $asked, 'rule 383.3.a.3 : « you may » se décide à la résolution');
        $this->executor()->performOptionalStep($board, 0, $effect, 0, [], 'p0:guidebot', $identity);

        self::assertSame(
            $this->printed()->printedCostOf($played)->energy,
            $this->might()->of($board, $guidebot),
            'rule 477.1.a.1 : la base POSÉE est le coût imprimé de la carte jouée (206)',
        );
    }

    public function test_ksante_doubles_the_summed_shield_of_a_unit_here(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $ksante = new CardInstance('p0:ksante', self::KSANTE, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($ksante);
        self::assertSame(1, $this->might()->keywordValueOf($board, $ksante, MightKeyword::Shield), 'rule 814.1.b.3 : [Shield] vaut 1');

        $effect = $this->compiler()->compileAbility(self::KSANTE, 1)->effect;
        self::assertNotNull($effect);
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:ksante'], sourceInstanceId: 'p0:ksante');

        self::assertSame(2, $this->might()->keywordValueOf($board, $ksante, MightKeyword::Shield), 'rule 432.1 : doublé, 1 + 1');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-211-t2', 'Alice', 'Bo', rngSeed: 211, firstPlayerIndex: 0);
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

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function might(): LayersResolver
    {
        return $this->service(LayersResolver::class);
    }

    private function printed(): RiftboundPrintedCharacteristics
    {
        return $this->service(RiftboundPrintedCharacteristics::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::HIGH_NOTE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
