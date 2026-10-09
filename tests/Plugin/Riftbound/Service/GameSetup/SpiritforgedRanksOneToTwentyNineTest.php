<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\AdditionalCostWasPaid;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AdditionalCost;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-164 — SFD, rangs 1 à 29** : les dix textes de la première task du plan 27, chacun par la
 * forme qu'il ouvre et jamais par un cas écrit pour lui.
 */
final class SpiritforgedRanksOneToTwentyNineTest extends KernelTestCase
{
    private const AGAINST_THE_ODDS = 'sfd-001-221';

    private const BATTERING_RAM = 'sfd-012-221';

    private const NEEDLESSLY_LARGE_YORDLE = 'sfd-055-221';

    private const LUCIAN = 'sfd-028-221';

    private const ANGLE_SHOT = 'sfd-011-221';

    private const BLAST_CORPS_CADET = 'sfd-013-221';

    private const PIERCING_LIGHT = 'sfd-023-221';

    private const RELL = 'sfd-024-221';

    private const RUMBLE = 'sfd-026-221';

    private const REKSAI = 'sfd-029-221';

    private const VOID_HATCHLING = 'sfd-018-221';

    /** `B.F. Sword` — un Equipment. */
    private const EQUIPMENT = 'sfd-161-221';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 479.4 / 198.2 / 479.4.b — +2 par ennemi LÀ où est la cible, compté une fois puis retenu. */
    public function test_against_the_odds_counts_the_enemies_where_its_target_stands_and_remembers_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $mine = new CardInstance('p0:there', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($mine);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $before = $this->layers()->of($board, $mine);

        $effect = $this->compiler()->compile(self::AGAINST_THE_ODDS)->effect;
        self::assertNotNull($effect);
        self::assertSame('count:2x', $effect->steps[0]->derivedAmount?->describe());

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:there']);
        self::assertSame($before + 4, $this->layers()->of($board, $mine), 'rule 198.2 : deux ennemis là, pas le troisième');

        $board->battlefieldAt(0)->units->add(new CardInstance('p1:late', self::VANILLA, 1, 1, ZoneId::Battlefield));
        self::assertSame($before + 4, $this->layers()->of($board, $mine), 'rule 479.4.b : le nombre est retenu');
    }

    /** 807.1.b.2 — « *equal to my [Assault]* » : la valeur du mot-clef de la source. */
    public function test_lucian_deals_its_assault_value_to_an_enemy_unit_here(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $lucian = new CardInstance('p0:lucian', self::LUCIAN, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($lucian);
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::Battlefield));
        self::assertSame(1, $this->layers()->keywordValueOf($board, $lucian, \App\Plugin\Riftbound\Game\Layers\MightKeyword::Assault));

        $effect = $this->compiler()->compileAbility(self::LUCIAN, 1)->effect;
        self::assertNotNull($effect);
        self::assertSame('keyword_value:assault', $effect->steps[0]->derivedAmount?->describe());

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:here'], sourceInstanceId: 'p0:lucian');
        self::assertSame(1, $board->battlefieldAt(0)->units->find('p1:here')?->damage(), 'rule 807.1.b.3 : [Assault] vaut 1');
    }

    /** 356.4 / 420.4.b / 356.4.e — une remise par carte FINALISÉE ce tour, à un minimum de 1. */
    public function test_battering_ram_costs_one_less_per_card_finalized_this_turn_to_a_minimum_of_one(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:ram', self::BATTERING_RAM, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(12);
        self::assertSame(5, $this->offeredEnergy($board, 'p0:ram'));

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:x'));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:y'));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 1, 'p1:z'));
        self::assertSame(3, $this->offeredEnergy($board, 'p0:ram'), 'rule 740.1.a : les cartes de CE joueur');

        for ($i = 0; $i < 6; ++$i) {
            $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:more' . $i));
        }

        self::assertSame(1, $this->offeredEnergy($board, 'p0:ram'), 'rule 356.4.e');
    }

    /** L'événement compté est un paramètre : `Needlessly Large Yordle` (task-165) compte des Holds. */
    public function test_the_counted_event_is_a_parameter(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::NEEDLESSLY_LARGE_YORDLE)->isExecutable);
    }

    /** 383.2.a.1 / 356.4.f.1 — « *if you paid the additional cost* » est dans la Condition, pas dans l'effet. */
    public function test_blast_corps_cadet_listens_only_when_the_additional_cost_was_paid(): void
    {
        $this->skipWithoutArtifacts();

        $listeners = $this->compiler()->listeners(self::BLAST_CORPS_CADET);
        self::assertCount(1, $listeners);
        self::assertInstanceOf(AdditionalCostWasPaid::class, $listeners[0]->condition, 'rule 383.2.a.1');

        $step = $this->compiler()->compileAbility(self::BLAST_CORPS_CADET, 1)->effect?->steps[0];
        self::assertSame(ExecutableEffect::DealDamage, $step?->effect);
        self::assertTrue($step->requirement?->atBattlefield, 'rule 355.10.b : la cible se choisit à la mise sur la Chain');
    }

    /** 355.9.b / 355.13 / 820.2.a — « *other* » exclut la cible sœur, dans SA moitié du [Repeat]. */
    public function test_piercing_light_excludes_its_first_target_within_each_execution(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::PIERCING_LIGHT)->effect;
        self::assertNotNull($effect);
        self::assertSame(0, $effect->steps[1]->requirement?->excludes?->ofStep, 'rule 355.9.b');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->player(1)->base->add(new CardInstance('p1:b', self::VANILLA, 1, 1, ZoneId::Base));
        $second = $this->view()->legalFor($board, 0, $effect->steps[1]->requirement, chosen: [0 => 'p1:a']);
        self::assertSame(['p1:b'], array_column($second, 'instanceId'), 'rule 355.9.b : pas deux fois la même');

        $repeated = $this->compiler()->compile(self::PIERCING_LIGHT, ['repeat' => true])->effect;
        self::assertNotNull($repeated);
        self::assertCount(4, $repeated->steps);
        self::assertSame(2, $repeated->steps[3]->requirement?->excludes?->ofStep, 'rule 820.2.a');
    }

    /** 740.1 / 355.16 / 435 / 436 — un contrôleur commun, puis attacher OU détacher. */
    public function test_angle_shot_links_a_unit_and_an_equipment_of_the_same_controller(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:sword', self::EQUIPMENT, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $compilation = $this->compiler()->compile(self::ANGLE_SHOT);
        self::assertTrue($compilation->isExecutable);
        self::assertNull($compilation->effect, 'rule 355.3 : le mode se choisit d’abord');

        $attach = $this->compiler()->compile(self::ANGLE_SHOT, ['mode:0' => 0])->effect;
        self::assertNotNull($attach);
        $requirements = $attach->targetRequirements();
        self::assertSame(
            ['p0:unit'],
            array_column($this->view()->legalFor($board, 0, $requirements[0]), 'instanceId'),
            'rule 355.16 : l’unité adverse n’a aucun Equipment de son contrôleur',
        );
        self::assertSame(
            ['p0:sword'],
            array_column($this->view()->legalFor($board, 0, $requirements[1], chosen: [0 => 'p0:unit']), 'instanceId'),
        );

        $this->executor()->execute($board, 0, $attach, [0 => 'p0:unit', 1 => 'p0:sword']);
        self::assertSame('p0:unit', $board->findCard('p0:sword')?->attachedToInstanceId(), 'rule 435');
        self::assertSame(1, $board->player(0)->hand->count(), 'Draw 1');

        $detach = $this->compiler()->compile(self::ANGLE_SHOT, ['mode:0' => 1])->effect;
        self::assertNotNull($detach);
        $this->executor()->execute($board, 0, $detach, [0 => 'p0:unit', 1 => 'p0:sword']);
        self::assertNull($board->findCard('p0:sword')->attachedToInstanceId(), 'rule 436');
    }

    /** 420.1.a / 420.3 / 435 — « *you may play an Equipment … and attach it to me* ». */
    public function test_rell_plays_an_equipment_from_the_hand_and_attaches_it_to_itself(): void
    {
        $this->skipWithoutArtifacts();

        $steps = $this->compiler()->compileAbility(self::RELL, 1)->effect->steps ?? [];
        self::assertCount(2, $steps);
        self::assertSame(ExecutableEffect::Play, $steps[0]->effect);
        self::assertTrue($steps[0]->isOptional(), 'rule 383.3.a');
        self::assertSame(TargetZone::Hand, $steps[0]->requirement?->zone, 'rule 420.1.a : la main par défaut');
        self::assertSame(ExecutableEffect::Attach, $steps[1]->effect);
        self::assertSame(0, $steps[1]->boundToStep, 'rule 435 : la carte jouée');
        self::assertTrue($steps[1]->attachesChosen, 'rule 435 : à la source');
    }

    /** 417 / 383.3.b — le recyclage d'une unité du Board se lit ; la task-165 lit la remise NOTÉE (808.1.d.3). */
    public function test_rumble_enters_once_its_second_designation_is_hoisted(): void
    {
        $this->skipWithoutArtifacts();

        // Task-166 — la seconde désignation est hissée au rang d'avant la porte
        // (`RiftboundEffectCompiler` `#la-seconde-designation`) : la carte entre.
        self::assertTrue($this->compiler()->compile(self::RUMBLE)->isExecutable, 'task-166');
    }

    /** 805 / 420.1.a — `[Accelerate]` offert hors de la main seulement, tant que Rek'Sai est là. */
    public function test_reksai_grants_accelerate_to_units_played_from_anywhere_but_the_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->setEnergy(12);
        $board->player(0)->addPower('fury', 3);
        $board->player(0)->hand->add(new CardInstance('p0:hand', self::LUCIAN, 0, 0, ZoneId::Hand));
        $board->player(0)->championZone->add(new CardInstance('p0:champion', self::LUCIAN, 0, 0, ZoneId::ChampionZone));

        self::assertSame([], $this->declared($board, 'p0:champion'), 'sans Rek’Sai, rien');

        $board->player(0)->base->add(new CardInstance('p0:reksai', self::REKSAI, 0, 0, ZoneId::Base));
        self::assertSame([AdditionalCost::Accelerate], $this->declared($board, 'p0:champion'), 'rule 805');
        self::assertSame([], $this->declared($board, 'p0:hand'), 'rule 420.1.a : pas depuis la main');
    }

    /**
     * ⚖️ n°1 — le Replacement d'un `reveal` gardait son refus nommé ; la task-189 l'a levé par le passage
     * obligé des révélations (`VoidHatchlingLookBeforeRevealTest`).
     */
    public function test_void_hatchling_compiles_since_task_189(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::VOID_HATCHLING)->isExecutable);
    }

    /** @return list<AdditionalCost> */
    private function declared(Boardgame $board, string $instanceId): array
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return $play->additionalCosts;
            }
        }

        return [];
    }

    private function offeredEnergy(Boardgame $board, string $instanceId): ?int
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return $play->cost->energy;
            }
        }

        return null;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-164', 'Alice', 'Bo', rngSeed: 164, firstPlayerIndex: 0);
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

    private function layers(): LayersResolver
    {
        $service = static::getContainer()->get(LayersResolver::class);
        \assert($service instanceof LayersResolver);

        return $service;
    }

    private function executor(): EffectExecutor
    {
        $service = static::getContainer()->get(EffectExecutor::class);
        \assert($service instanceof EffectExecutor);

        return $service;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $service = static::getContainer()->get(RiftboundEffectCompiler::class);
        \assert($service instanceof RiftboundEffectCompiler);

        return $service;
    }

    private function view(): RiftboundTargetView
    {
        $service = static::getContainer()->get(RiftboundTargetView::class);
        \assert($service instanceof RiftboundTargetView);

        return $service;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::AGAINST_THE_ODDS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
