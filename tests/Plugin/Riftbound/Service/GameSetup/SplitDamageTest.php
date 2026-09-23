<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Decision\Split\FirstLegalTargetSplitPolicy;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspendedResolution;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.14 — le SPLIT** (task-145, T3, ⚖️ n°4 option A, schéma 1.55, ADR 0078) :
 * `Volibear, Furious` — « *When I attack, deal 5 damage split among any number of enemy units
 * here.* »
 *
 * La désignation est un « *up to 5* » (355.14.c) figé à la finalisation (355.14.b) ; la
 * répartition est le DIXIÈME arrêt (`SuspensionStage::Split`), une cible à la fois, chacune ≥ 1
 * (355.14.g), la dernière prenant le reste.
 */
final class SplitDamageTest extends KernelTestCase
{
    private const VOLIBEAR = 'ogn-041-298';

    private const UNIT = 'ogn-002-298';

    public function test_volibear_designates_up_to_five_and_splits(): void
    {
        $this->skipWithoutArtifacts();

        $step = $this->effect()->steps[0];

        self::assertTrue($step->splitsItsAmount, '355.14.e');
        self::assertSame(5, $step->requirement?->maximum, '355.14.c — au plus le montant');
        self::assertSame(5, $step->amount);
    }

    public function test_a_single_target_takes_everything_without_a_question(): void
    {
        $this->skipWithoutArtifacts();

        [$game] = $this->resolving(1);

        self::assertNull($game->suspendedResolution(), '355.10.d.2 — une seule réponse');
        // 323.5 — les cinq dégâts l'ont tuée au Cleanup qui suit la résolution.
        self::assertSame(ZoneId::Trash, $game->findCard('p1:u0')?->zone(), 'les 5 dégâts sur la seule cible');
    }

    public function test_three_targets_are_split_one_at_a_time_and_the_last_takes_the_rest(): void
    {
        $this->skipWithoutArtifacts();

        [$game, $effect, $item] = $this->resolving(3);

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended);
        self::assertSame(SuspensionStage::Split, $suspended->stage, 'le DIXIÈME arrêt');
        self::assertSame(5, $suspended->remaining, 'le montant à répartir');
        self::assertSame(0, $suspended->seatIndex, 'le contrôleur de la capacité');

        $designations = [0 => ['p1:u0', 'p1:u1', 'p1:u2']];

        try {
            $this->playCard()->assignSplit($game, 0, $item, $effect, $designations, 'p1:u0', 4);
            self::fail('355.14.g — 4 laisserait moins de 1 à chacune des deux autres');
        } catch (TurnRuleViolationException $refusal) {
            self::assertSame('355.14.f', $refusal->rule);
        }

        $this->playCard()->assignSplit($game, 0, $item, $effect, $designations, 'p1:u1', 2);
        self::assertSame(3, $game->suspendedResolution()?->remaining);
        self::assertSame(0, $game->findCard('p1:u1')?->damage(), '340.1 — rien n’est infligé avant la fin');

        $this->playCard()->assignSplit($game, 0, $item, $effect, $designations, 'p1:u0', 1);

        self::assertTrue($game->suspendedResolution()?->isAnswered(), 'la dernière a pris le reste');
        self::assertSame(1, $game->findCard('p1:u0')?->damage());
        self::assertSame(2, $game->findCard('p1:u1')?->damage());
        self::assertSame(2, $game->findCard('p1:u2')?->damage(), 'le reste : 5 − 2 − 1');
    }

    public function test_the_cpu_admission_gives_one_to_each_and_the_rest_to_the_first(): void
    {
        $this->skipWithoutArtifacts();

        [$game] = $this->resolving(3);
        $action = $this->action();
        $policy = new FirstLegalTargetSplitPolicy();

        while (($view = $action->splitViewFor($game)) !== null) {
            $action->chooseSplit($game, 0, $policy->choose($view));
        }

        self::assertSame(3, $game->findCard('p1:u0')?->damage(), 'le reste à la première');
        self::assertSame(1, $game->findCard('p1:u1')?->damage());
        self::assertSame(1, $game->findCard('p1:u2')?->damage());
    }

    public function test_the_detail_serves_the_bounds_and_a_1_55_stage_reads_back(): void
    {
        $this->skipWithoutArtifacts();

        [$game] = $this->resolving(2);
        $detail = $this->action()->pendingSplitDetail($game);

        self::assertNotNull($detail);
        self::assertSame(5, $detail['remaining']);
        self::assertSame([1, 1], array_column($detail['candidates'], 'min'));
        self::assertSame([4, 4], array_column($detail['candidates'], 'max'), '5 − 1 pour l’autre');
        self::assertSame('split:0:p1:u0:4', $this->action()->pendingSplits($game)[3]['id']);

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended);
        $read = SuspendedResolution::fromArray(json_decode((string) json_encode($suspended), true));
        self::assertSame(SuspensionStage::Split, $read->stage);
    }

    /** @return array{0: Boardgame, 1: CompiledEffect, 2: ChainItem} */
    private function resolving(int $enemies): array
    {
        $game = Boardgame::newDuel('m-split', 'Alice', 'Bo', rngSeed: 145, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:voli', self::VOLIBEAR, 0, 0, ZoneId::Battlefield));

        $designated = [];
        for ($i = 0; $i < $enemies; $i++) {
            $game->battlefieldAt(0)->units->add(new CardInstance('p1:u' . $i, self::UNIT, 1, 1, ZoneId::Battlefield));
            $designated[] = 'p1:u' . $i;
        }

        $item = new ChainItem('p0:voli', 0, ChainItemKind::Ability, sourceAbilityIndex: 1);
        foreach ($designated as $ordinal => $instanceId) {
            $item->choose(
                $ordinal === 0 ? RiftboundTargetChoice::choiceKey(0) : RiftboundTargetChoice::ordinalKey(0, $ordinal),
                $instanceId,
            );
        }
        $game->pushChainItem($item);
        $effect = $this->effect();

        $this->playCard()->resolveTopItem($game, $effect, [0 => $designated]);

        return [$game, $effect, $item];
    }

    private function effect(): CompiledEffect
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        return $compiler->compileAbility(self::VOLIBEAR, 1)->effect
            ?? throw new \LogicException('Volibear ne compile pas.');
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::VOLIBEAR) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
