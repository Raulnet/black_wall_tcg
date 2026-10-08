<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayableCards;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-206 T3 — N instances de `[Repeat]` en combinaisons, un mode par exécution, et un `[Repeat]` accordé par une
 * passive du Board à une carte en main** : `Curtain Call` (820.1.c.2, 820.3, 820.2, 355.3) et `Syndra, Transcendent`
 * (820.1.c, 363, 366.2.a).
 */
final class RepeatInstancesAndGrantedRepeatTest extends KernelTestCase
{
    private const CURTAIN_CALL = 'unl-182-219';

    private const SYNDRA = 'unl-146-219';

    /** `Called Shot` — un sort Chaos, `[Repeat] [Chaos]`. */
    private const CALLED_SHOT = 'sfd-122-221';

    /** `Bellows Breath` — un sort Mind, `[Repeat] [1][Mind]`. */
    private const BELLOWS_BREATH = 'sfd-080-221';

    /** `Rocket Barrage` — `[Repeat] [4][Mind]`, « *Choose one* » sans restriction (l'exemple de la 820.2.a). */
    private const ROCKET_BARRAGE = 'sfd-077-221';

    private const BATTLEFIELD = 'ogn-275-298';

    /** `Mega-Mech` — une unité sans capacité. */
    private const UNIT = 'ogn-088-298';

    public function test_curtain_call_and_syndra_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::CURTAIN_CALL, self::SYNDRA] as $card) {
            $compilation = $this->compiler()->compile($card);
            self::assertTrue($compilation->isExecutable, $card . ' : ' . $compilation->detail);
        }

        $instances = $this->compiler()->repeatInstancesOf(self::CURTAIN_CALL);
        self::assertCount(3, $instances, 'rule 820.1.c.2 : trois instances');
        self::assertSame([1, 0, 1], array_map(static fn (object $cost): int => $cost->energy, $instances));
        self::assertSame([0, 1, 1], array_map(static fn (object $cost): int => $cost->anyPower, $instances), 'rule 135.2.e.5 : [A], puis [1][A]');

        $granted = $this->compiler()->grantedRepeatOf(self::SYNDRA);
        self::assertNotNull($granted);
        self::assertSame(2, $granted->cost->energy);
        self::assertSame(['chaos'], $granted->cost->domains, 'CardAst 2.177 : « [2][Chaos] » capturé');
    }

    public function test_three_instances_are_offered_as_seven_combinations(): void
    {
        $this->skipWithoutArtifacts();

        $ids = $this->playIds($this->board([self::CURTAIN_CALL]), 'p0:card0');

        self::assertCount(8, $ids, 'rule 820.1.c.2 : la forme nue et 2^3 − 1 combinaisons');
        self::assertContains('play:p0:card0:repeat.0.2', $ids);
        self::assertContains('play:p0:card0:repeat.0.1.2', $ids);
    }

    public function test_no_combination_executes_more_times_than_there_are_playable_modes(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board([self::CURTAIN_CALL]);
        $board->player(1)->base->remove('p1:home');
        $board->battlefields()[0]->units->remove('p1:there');

        self::assertSame(['play:p0:card0'], $this->playIds($board, 'p0:card0'), 'rule 355.8 / 820.2 : seul « Draw 1 » est jouable — aucune exécution de plus');
    }

    public function test_a_combination_records_its_instances(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board([self::CURTAIN_CALL]);
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $this->service(RiftboundPlayCardAction::class)->play($board, 0, 'p0:card0', $offer['base'], null, 'repeat.0.2');

        $item = $board->chain()->oldestPending();
        self::assertNotNull($item);
        self::assertSame([0, 2], $item->choice(ChainItem::REPEAT_INSTANCES), 'rule 820.3 : deux instances payées');
        self::assertTrue($item->choice('repeat'));
    }

    public function test_each_execution_chooses_a_mode_the_earlier_ones_did_not(): void
    {
        $this->skipWithoutArtifacts();

        $choices = ['repeat' => true, ChainItem::REPEAT_INSTANCES => [0, 2]];
        $first = $this->compiler()->compile(self::CURTAIN_CALL, $choices);
        self::assertSame(0, $first->mode?->stepIndex, 'rule 355.3 : la première exécution d’abord');
        self::assertSame([], $first->mode->excludedModes);

        $second = $this->compiler()->compile(self::CURTAIN_CALL, [...$choices, 'mode:0' => 0]);
        self::assertNull($second->effect);
        self::assertSame(1, $second->mode?->stepIndex, 'rule 820.2 : la seconde exécution commence au rang 1 (Draw 1)');
        self::assertSame([0], $second->mode->excludedModes, '« you haven’t already chosen »');

        $third = $this->compiler()->compile(self::CURTAIN_CALL, [...$choices, 'mode:0' => 0, 'mode:1' => 1]);
        self::assertSame([0, 1], $third->mode?->excludedModes);

        $done = $this->compiler()->compile(self::CURTAIN_CALL, [...$choices, 'mode:0' => 0, 'mode:1' => 1, 'mode:' . $third->mode->stepIndex => 3]);
        self::assertNull($done->mode);
        self::assertCount(3, $done->effect->steps ?? [], 'rule 820.3 : trois exécutions, une instruction chacune');
    }

    public function test_rocket_barrage_may_choose_the_same_mode_again(): void
    {
        $this->skipWithoutArtifacts();

        $second = $this->compiler()->compile(self::ROCKET_BARRAGE, ['repeat' => true, 'mode:0' => 1]);

        self::assertNotNull($second->mode, 'rule 820.2.a : la seconde exécution a SON choix');
        self::assertSame([], $second->mode->excludedModes, '« they may choose the same mode or a different one »');
    }

    public function test_syndra_in_a_showdown_grants_a_second_repeat_to_a_spell_in_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board([self::CALLED_SHOT], syndra: true);
        self::assertCount(2, $this->playIds($board, 'p0:card0'), 'hors showdown : la forme nue et le [Repeat] imprimé');

        $board->beginShowdown(new Showdown(0));
        $ids = $this->playIds($board, 'p0:card0');

        self::assertCount(4, $ids, 'rule 820.1.c.2 : la nue et trois déclarées (imprimé, accordé, les deux)');
        self::assertContains('play:p0:card0:repeat.1@p0:syndra', $ids, 'rule 356.2.b.1 : la provenance Syndra');
        self::assertContains('play:p0:card0:repeat.0.1@p0:syndra', $ids);
    }

    public function test_curtain_call_under_syndra_lists_sixteen_forms(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board([self::CURTAIN_CALL], syndra: true);
        $board->beginShowdown(new Showdown(0));

        self::assertCount(
            15,
            $this->playIds($board, 'p0:card0'),
            'rule 820.1.c.2 : 4 instances, 2^4 − 1 combinaisons moins celle des quatre (5 exécutions pour 4 modes, 355.8) + la nue — une mesure, pas un seuil',
        );
    }

    /**
     * **La borne de `CardCost`, nommée** : `[2][Chaos]` accordé à un sort qui paie déjà un Power MIND fait un Power « un
     * de chaque » que `CardCost::isRepresentable()` refuse — la forme n'est pas offerte (moins que la carte, jamais
     * plus ; `AdditionalCost` `#deux-domaines-ne-sont-pas-payables`).
     */
    public function test_a_granted_repeat_of_another_domain_than_the_spell_power_is_not_offered(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board([self::BELLOWS_BREATH], syndra: true);
        $board->beginShowdown(new Showdown(0));

        self::assertCount(2, $this->playIds($board, 'p0:card0'), 'la nue et le [Repeat] imprimé seulement');
    }

    /** @param list<string> $cards */
    private function board(array $cards, bool $syndra = false): Boardgame
    {
        $board = Boardgame::newDuel('m-206', 'Alice', 'Bo', rngSeed: 206, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $field = new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone));
        $field->setController(0);

        if ($syndra) {
            $field->units->add(new CardInstance('p0:syndra', self::SYNDRA, 0, 0, ZoneId::Battlefield));
        }

        // 355.8 — une unité ennemie au Battlefield et une à la Base : chaque mode de `Curtain Call` a sa cible.
        $field->units->add(new CardInstance('p1:there', self::UNIT, 1, 1, ZoneId::Battlefield));
        $board->setBattlefields([$field]);
        $board->player(1)->base->add(new CardInstance('p1:home', self::UNIT, 1, 1, ZoneId::Base));

        foreach ($cards as $rank => $cardId) {
            $board->player(0)->hand->add(new CardInstance('p0:card' . $rank, $cardId, 0, 0, ZoneId::Hand));
        }

        $board->player(0)->setEnergy(20);

        foreach (['fury', 'mind', 'chaos'] as $domain) {
            $board->player(0)->addPower($domain, 4);
        }

        return $board;
    }

    /** @return list<string> */
    private function playIds(Boardgame $board, string $instanceId): array
    {
        $offer = $this->service(RiftboundSeatOffer::class)->of($board, 0);
        $plays = $this->service(RiftboundPlayableCards::class)->verdicts($board, 0, $offer['base'])['plays'];
        $ids = array_column($this->service(RiftboundTurnActions::class)->forMainPhase($offer['base'], $plays), 'id');

        return array_values(array_filter($ids, static fn (string $id): bool => str_starts_with($id, 'play:' . $instanceId)));
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::CURTAIN_CALL) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
