<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\EachSeatKeepsInstruction;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundChoiceActions;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-162, T1** — `Divine Judgment` (412.1 / 355.10.e / 417 : « *Each player chooses 2 units,
 * 2 gear, 2 runes, and 2 cards in their hands. Recycle the rest.* ») et `Cataclysmic Duel`
 * (« *Each player chooses a unit they control. Kill the rest.* »), la même forme à une population
 * (`EachSeatKeepsInstruction` `#garder-le-reste`).
 */
final class DivineJudgmentAndCataclysmicDuelTest extends KernelTestCase
{
    private const DIVINE_JUDGMENT = 'ogn-244-298';

    private const CATACLYSMIC_DUEL = 'ven-090-166';

    /** `Shipyard Skulker`, une unité sans texte. */
    private const UNIT = 'ogn-175-298';

    /** `B.F. Sword`, un gear. */
    private const GEAR = 'sfd-161-221';

    /** `Mind Rune`. */
    private const RUNE = 'ogn-089-298';

    public function test_both_texts_compile_to_one_step_each_seat_keeps(): void
    {
        $this->skipWithoutArtifacts();

        $judgment = $this->compiler()->compile(self::DIVINE_JUDGMENT);
        self::assertTrue($judgment->isExecutable, (string) $judgment->detail);
        self::assertNotNull($judgment->effect);
        self::assertCount(1, $judgment->effect->steps);
        $keeps = $judgment->effect->steps[0]->effect;
        self::assertInstanceOf(EachSeatKeepsInstruction::class, $keeps);
        self::assertSame(ExecutableEffect::Recycle, $keeps->rest, 'rule 417');
        self::assertSame([2, 2, 2, 2], array_column($keeps->populations, 'count'));

        $duel = $this->compiler()->compile(self::CATACLYSMIC_DUEL);
        self::assertTrue($duel->isExecutable, (string) $duel->detail);
        $kept = $duel->effect?->steps[0]->effect;
        self::assertInstanceOf(EachSeatKeepsInstruction::class, $kept);
        self::assertSame(ExecutableEffect::Kill, $kept->rest, 'rule 429');
        self::assertSame([1], array_column($kept->populations, 'count'));
    }

    public function test_divine_judgment_keeps_two_of_each_and_recycles_the_rest(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:judgment', self::DIVINE_JUDGMENT, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(7);
        $board->player(0)->addPower('order', 2);

        foreach (['a', 'b', 'c'] as $suffix) {
            $board->player(0)->base->add(new CardInstance('p0:u' . $suffix, self::UNIT, 0, 0, ZoneId::Base));
            $board->player(0)->hand->add(new CardInstance('p0:h' . $suffix, self::UNIT, 0, 0, ZoneId::Hand));
        }

        $board->player(0)->base->add(new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:ua', self::UNIT, 1, 1, ZoneId::Base));

        foreach (['a', 'b', 'c'] as $suffix) {
            $board->player(1)->base->add(new CardInstance('p1:r' . $suffix, self::RUNE, 1, 1, ZoneId::Base));
        }

        $this->action()->play($board, 0, 'p0:judgment', $this->base($board));
        $this->action()->resolve($board);

        // 303.2.a — le Turn Player d'abord ; ses unités (3 pour 2) posent la question, son gear seul non.
        self::assertSame(SuspensionStage::EachSeatChoice, $board->suspendedResolution()?->stage);
        self::assertSame(0, $board->suspendedResolution()->seatIndex);
        self::assertSame(2, $board->suspendedResolution()->remaining);
        self::assertSame(
            [RiftboundChoiceActions::actionId(0, 'p0:ua'), RiftboundChoiceActions::actionId(0, 'p0:ub'), RiftboundChoiceActions::actionId(0, 'p0:uc')],
            array_column($this->action()->pendingChoices($board), 'id'),
            'rule 412.1 : les unités du siège qui choisit',
        );

        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:ua'));
        self::assertSame(
            [RiftboundChoiceActions::actionId(0, 'p0:ub'), RiftboundChoiceActions::actionId(0, 'p0:uc')],
            array_column($this->action()->pendingChoices($board), 'id'),
            'un objet gardé n’est plus offert',
        );
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:uc'));

        // 108.7 — puis sa main (3 pour 2), privée.
        self::assertSame(0, $this->awaited($board));
        self::assertFalse($this->action()->activationCostIsPublic($board), 'rule 108.7 : une main se choisit en privé');
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:ha'));
        $this->action()->chooseDiscard($board, 0, RiftboundChoiceActions::actionId(0, 'p0:hb'));

        // Le siège 1 : une unité (gardée d'office), trois runes pour deux.
        self::assertSame(1, $this->awaited($board));
        self::assertTrue($this->action()->activationCostIsPublic($board), 'rule 107.1.d');
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:ra'));
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:rb'));
        $this->action()->resumeResolution($board);

        self::assertNull($board->suspendedResolution());
        self::assertSame('base:0', $board->locationOf('p0:ua'));
        self::assertSame('base:0', $board->locationOf('p0:uc'));
        self::assertSame('base:0', $board->locationOf('p0:gear'), 'rule 359.3.e.11 : moins de 2, tout est gardé');
        self::assertSame('base:1', $board->locationOf('p1:ua'));
        self::assertNotNull($board->player(0)->mainDeck->find('p0:ub'), 'rule 417.1.a : au Main Deck');
        self::assertNotNull($board->player(0)->mainDeck->find('p0:hc'), 'rule 417 : la main aussi');
        self::assertNotNull($board->player(0)->hand->find('p0:ha'));
        self::assertNotNull($board->player(1)->runeDeck->find('p1:rc'), 'rule 417.1.b : au Rune Deck');
        self::assertSame('base:1', $board->locationOf('p1:ra'));
    }

    public function test_cataclysmic_duel_kills_every_unit_nobody_kept(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:duel', self::CATACLYSMIC_DUEL, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(8);
        $board->player(0)->addPower('body', 3);
        $board->player(0)->base->add(new CardInstance('p0:a', self::UNIT, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:a', self::UNIT, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:b', self::UNIT, 1, 1, ZoneId::Base));

        $this->action()->play($board, 0, 'p0:duel', $this->base($board));
        $this->action()->resolve($board);

        self::assertSame(1, $this->awaited($board), 'rule 359.3.e.11 : une seule unité, gardée sans question');
        $this->action()->chooseDiscard($board, 1, RiftboundChoiceActions::actionId(0, 'p1:b'));
        $this->action()->resumeResolution($board);

        self::assertSame('base:0', $board->locationOf('p0:a'));
        self::assertSame('base:1', $board->locationOf('p1:b'));
        self::assertTrue($board->player(1)->trash->contains('p1:a'), 'rule 429');
    }

    private function awaited(Boardgame $board): ?int
    {
        return $board->suspendedResolution()?->seatIndex;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->service(RiftboundSeatOffer::class)->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-162-t1', 'Alice', 'Bo', rngSeed: 162, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::DIVINE_JUDGMENT) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
