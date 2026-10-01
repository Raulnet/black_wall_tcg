<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Effect\PoolRest;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-167 — SFD, rangs 88 à 122** : chaque texte par la forme qu'il ouvre, jamais par un cas écrit
 * pour lui.
 */
final class SpiritforgedRanksEightyEightToOneTwentyTwoTest extends KernelTestCase
{
    private const RENATA = 'sfd-088-221';

    private const JAULL_FISH = 'sfd-103-221';

    private const CALLED_SHOT = 'sfd-122-221';

    private const ANCIENT_HENGE = 'sfd-117-221';

    private const JAX = 'sfd-119-221';

    /** `Mega-Mech` — un Mech sans texte, [7] et 8 [M] : Mighty (708). */
    private const MEGA_MECH = 'ogn-088-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** Jax, Unrelenting est entré par la task-165 : constaté, rien d'écrit. */
    public function test_jax_entered_before_this_task(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::JAX)->isExecutable, 'rule 383.3.b');
    }

    /** 377.2.b — « *Use my abilities only while I'm at a battlefield* » borne les DEUX activées. */
    public function test_renata_may_use_her_two_abilities_only_at_a_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::RENATA)->isExecutable);
        $activations = $this->compiler()->activations(self::RENATA, 'p0:renata');
        self::assertCount(2, $activations, 'rule 377.2.b : la condition n’est pas une capacité');

        $board = $this->board();
        $renata = new CardInstance('p0:renata', self::RENATA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($renata);

        foreach ($activations as $activation) {
            self::assertSame(ActivationRestriction::AtABattlefield, $activation->restriction, 'rule 377.2.b');
            self::assertFalse($activation->restriction->satisfiedBy($board, $renata, $activation->abilityIndex));
        }

        $board->player(0)->base->remove('p0:renata');
        $board->battlefieldAt(0)->units->add($renata);
        self::assertTrue($activations[1]->restriction?->satisfiedBy($board, $renata, 1), 'rule 377.2.b');
        self::assertSame(
            ExecutableEffect::GainPoint,
            $activations[1]->effect?->steps[0]->effect,
            'rule 194.1.c : un point GAGNÉ par une activée, pas un Score (469)',
        );
    }

    /** 356.4.a / 708 / 710 — [2] de moins par unité AMIE dont la Might COURANTE est 5 ou plus. */
    public function test_jaull_fish_costs_two_less_for_each_friendly_mighty_unit(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $jaull = new CardInstance('p0:jaull', self::JAULL_FISH, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($jaull);
        $board->player(0)->base->add(new CardInstance('p0:mech1', self::MEGA_MECH, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:small', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:mech', self::MEGA_MECH, 1, 1, ZoneId::Base));

        $printed = new CardCost(7, 2, ['body', 'body']);
        $one = $this->costs()->totalFor($board, 0, $printed, $jaull, playedFrom: ZoneId::Hand);
        self::assertSame(5, $one->energy, 'rule 708 : une Mighty amie, l’ennemie ne compte pas');

        $board->player(0)->base->add(new CardInstance('p0:mech2', self::MEGA_MECH, 0, 0, ZoneId::Base));
        $two = $this->costs()->totalFor($board, 0, $printed, $jaull, playedFrom: ZoneId::Hand);
        self::assertSame(3, $two->energy, 'rule 356.4.a : par unité');
        self::assertSame(2, $two->power, 'rule 356.4.a : la remise est en Énergie');
    }

    /** 413.1 / 416 / 108.2.a — deux cartes regardées, une PIOCHÉE, l'autre recyclée. */
    public function test_called_shot_draws_one_of_the_two_looked_at_and_recycles_the_other(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::CALLED_SHOT)->effect;
        self::assertNotNull($effect);
        $step = $effect->steps[0];
        self::assertSame(ExecutableEffect::Draw, $step->effect, 'rule 413.1');
        self::assertSame(PoolRest::Recycle, $step->fromPool?->rest, 'rule 416');
        self::assertFalse($step->fromPool->public, 'rule 108.2.a : « Look », pas « Reveal »');
        self::assertFalse($step->fromPool->optional, 'rule 413.1 : « Draw one », pas « you may »');

        $board = $this->board();
        $board->pushChainItem(new ChainItem('p0:shot', 0, ChainItemKind::Spell));
        $this->playCard()->resolveTopItem($board, $effect);
        $item = $board->topChainItem();
        self::assertNotNull($item);

        $looked = $this->candidates()->forStep($board, 0, $step, $item);
        self::assertCount(2, $looked, 'rule 436.1 : le dessus du Main Deck, deux cartes');
        $board->drainEvents();

        self::assertFalse($this->playCard()->takeFromPool($board, 0, $item, $effect, [], $looked[0]->instanceId));
        self::assertTrue($board->player(0)->hand->contains($looked[0]->instanceId), 'rule 413.1');
        self::assertContains(
            GameEvent::Draw,
            array_map(static fn ($event) => $event->event, $board->drainEvents()),
            'rule 413.1 : une PIOCHE, et elle crie',
        );
        $deck = $board->player(0)->mainDeck->cards();
        self::assertSame($looked[1]->instanceId, $deck[0]->instanceId, 'rule 416.1 : sous le deck');
    }

    /** 204.3.b / 429.2 — l'`[Add]` au montant choisi garde un refus NOMMÉ (écart au cadrage). */
    public function test_ancient_henge_keeps_a_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        self::assertSame('cost_gated:any_amount:add', $this->compiler()->compile(self::ANCIENT_HENGE)->detail);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-167', 'Alice', 'Bo', rngSeed: 167, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function costs(): CostResolver
    {
        $service = static::getContainer()->get(CostResolver::class);
        \assert($service instanceof CostResolver);

        return $service;
    }

    private function candidates(): PoolCandidates
    {
        $service = static::getContainer()->get(PoolCandidates::class);
        \assert($service instanceof PoolCandidates);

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

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::RENATA) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
