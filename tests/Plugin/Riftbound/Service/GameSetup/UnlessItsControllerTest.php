<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\TurnRuleViolationException;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **« *… UNLESS its controller …* » — la porte INVERSÉE** (task-145, T2, ⚖️ n°2 option A).
 *
 * ```
 * 383.3.a.3. … the decision … is made on resolution.
 * 189.       Control is the association between a Game Object and the player who has the ability
 *            to … make decisions for it.
 * ```
 *
 * La question va au CONTRÔLEUR de l'objet visé, accepter paie son prix et SAUTE l'instruction,
 * décliner la laisse s'exécuter — `RiftboundEffectCompiler` `#un-unless`, `PlayCard`
 * `#la-question-a-lautre-siege`.
 */
final class UnlessItsControllerTest extends KernelTestCase
{
    use ServedAnswers;

    private const SHAKEDOWN = 'ogn-033-298';

    private const HARD_BARGAIN = 'sfd-136-221';

    /** Une unité du corpus, qui encaisse ce que `Shakedown` inflige. */
    private const UNIT = 'ogn-002-298';

    public function test_shakedown_asks_the_enemy_and_a_decline_deals_six(): void
    {
        $this->skipWithoutArtifacts();

        [$game, $effect] = $this->shakedownResolving();

        $suspended = $game->suspendedResolution();
        self::assertNotNull($suspended, '383.3.a.3 — la résolution s’arrête');
        self::assertSame(SuspensionStage::ResolutionCost, $suspended->stage, 'le MÊME arrêt, aucun de plus');
        self::assertSame(1, $suspended->seatIndex, '189 — le contrôleur de l’unité visée');

        try {
            $this->playCard()->declineResolutionCost($game, 0, $effect, [0 => 'p1:unit']);
            self::fail('le contrôleur de la résolution ne répond pas à la place du payeur');
        } catch (TurnRuleViolationException) {
        }

        $this->playCard()->declineResolutionCost($game, 1, $effect, [0 => 'p1:unit']);

        self::assertSame(6, $game->findCard('p1:unit')?->damage(), 'décliner : l’instruction est SUBIE');
    }

    public function test_shakedown_accepted_makes_the_caster_draw_two_and_skips_the_damage(): void
    {
        $this->skipWithoutArtifacts();

        [$game, $effect] = $this->shakedownResolving();
        $before = $game->player(0)->hand->count();

        $this->playCard()->acceptResolutionCost($game, 1, $effect, [0 => 'p1:unit'], null);

        self::assertSame($before + 2, $game->player(0)->hand->count(), '« *has YOU draw 2* » — le contrôleur pioche');
        self::assertSame(0, $game->findCard('p1:unit')?->damage(), 'accepter : l’instruction est SAUTÉE');
    }

    public function test_hard_bargain_carries_its_target_at_the_gate_and_asks_two_energy(): void
    {
        $this->skipWithoutArtifacts();

        $step = $this->effectOf(self::HARD_BARGAIN)->steps[0];
        $gate = $step->effect;

        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertTrue($gate->punitive);
        self::assertSame(0, $gate->payerStep, '355.5 — le sort visé est désigné au rang de la porte');
        self::assertSame(2, $gate->cost?->resources->energy, '444.1 — « *pays [2]* »');
        self::assertTrue($step->requirement?->onChain, '355.9.a.2 — un sort sur la Chain');
    }

    public function test_hard_bargain_paid_keeps_the_spell_and_declined_counters_it(): void
    {
        $this->skipWithoutArtifacts();

        foreach (['accept' => true, 'decline' => false] as $answer => $pays) {
            $game = $this->board();
            $target = new ChainItem('p1:spell', 1, ChainItemKind::Spell);
            // 337.1 — seul un item FINALIZED se contre (425).
            $target->finalize();
            $game->pushChainItem($target);
            $game->chain()->zone->add(new CardInstance('p1:spell', self::SHAKEDOWN, 1, 1, ZoneId::Chain));
            $game->pushChainItem(new ChainItem('p0:bargain', 0, ChainItemKind::Spell));
            $game->chain()->zone->add(new CardInstance('p0:bargain', self::HARD_BARGAIN, 0, 0, ZoneId::Chain));
            $game->player(1)->setEnergy(2);
            $effect = $this->effectOf(self::HARD_BARGAIN);

            $this->playCard()->resolveTopItem($game, $effect, [0 => 'p1:spell']);
            self::assertSame(1, $game->suspendedResolution()?->seatIndex, $answer . ' — le contrôleur du sort visé');
            // task-172 — la question est posée au siège qui n'a PAS joué la carte, et ses deux verbes
            // lui sont servis (`plateau.md#unless-a-lautre-siege`) : 2 Energy couvrent « *pays [2]* ».
            self::assertSame(['answers' => ['accept', 'decline']], $this->servedAnswers($game, 1));

            if ($pays) {
                $this->playCard()->acceptResolutionCost($game, 1, $effect, [0 => 'p1:spell'], null);
                self::assertSame(0, $game->player(1)->energy(), '444.1 — payé du pool du payeur');
                self::assertNotNull($game->chain()->zone->find('p1:spell'), 'le sort reste sur la Chain');
            } else {
                $this->playCard()->declineResolutionCost($game, 1, $effect, [0 => 'p1:spell']);
                self::assertNull($game->chain()->zone->find('p1:spell'), '425 — contré');
            }
        }
    }

    /** @return array{0: Boardgame, 1: CompiledEffect} */
    private function shakedownResolving(): array
    {
        $game = $this->board();
        $game->battlefieldAt(0)->units->add(new CardInstance('p1:unit', self::UNIT, 1, 1, ZoneId::Battlefield));

        for ($i = 0; $i < 3; $i++) {
            $game->player(0)->mainDeck->add(new CardInstance('p0:deck:' . $i, self::UNIT, 0, 0, ZoneId::MainDeck));
        }

        $game->pushChainItem(new ChainItem('p0:shake', 0, ChainItemKind::Spell));
        $game->chain()->zone->add(new CardInstance('p0:shake', self::SHAKEDOWN, 0, 0, ZoneId::Chain));
        $effect = $this->effectOf(self::SHAKEDOWN);

        $this->playCard()->resolveTopItem($game, $effect, [0 => 'p1:unit']);

        return [$game, $effect];
    }

    private function board(): Boardgame
    {
        $game = Boardgame::newDuel('m-unless', 'Alice', 'Bo', rngSeed: 145, firstPlayerIndex: 0);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 1, 1, ZoneId::Battlefield)),
        ]);

        return $game;
    }

    private function effectOf(string $cardId): CompiledEffect
    {
        $compiler = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($compiler instanceof RiftboundEffectCompiler);

        return $compiler->compile($cardId)->effect ?? throw new \LogicException($cardId . ' ne compile pas.');
    }

    private function playCard(): PlayCard
    {
        $service = static::getContainer()->get(PlayCard::class);
        \assert($service instanceof PlayCard);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::SHAKEDOWN) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
