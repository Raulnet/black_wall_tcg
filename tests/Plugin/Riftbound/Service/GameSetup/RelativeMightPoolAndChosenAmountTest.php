<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PoolCandidates;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\SuspensionStage;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundResolutionCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetActions;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-158, T3** — un lot regardé dont la prise est bornée par la Might d'un objet tué plus une
 * marge (`Baited Hook`, 427 / 431.1.c / 711 / 356.1.b.1), et « *Pay any amount of [A] to deal that
 * much* » (`Bullet Time`, 204.3.b / 444.2, ⚖️ n°1 en A).
 */
final class RelativeMightPoolAndChosenAmountTest extends KernelTestCase
{
    use ServedAnswers;

    private const BAITED_HOOK = 'ogn-242-298';

    private const BULLET_TIME = 'ogn-268-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    private const BATTLEFIELD = 'ogn-278-298';

    /** 711 — le tué est au Trash, le lot au Main Deck : deux Might imprimées, et la marge de 1. */
    public function test_baited_hook_takes_only_a_unit_up_to_one_more_than_the_killed_one(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compileAbility(self::BAITED_HOOK, 0);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $steps = $compiled->effect->steps ?? [];
        self::assertSame(ExecutableEffect::Kill, $steps[0]->effect, 'rule 428 : « Kill a friendly unit »');
        $take = $steps[1];
        self::assertSame(ExecutableEffect::Play, $take->effect);
        self::assertTrue($take->play?->fromBanishment, 'rule 427 : banie, puis jouée');
        self::assertSame(5, $take->fromPool?->size, 'rule 431.1.c : les 5 du dessus');
        self::assertSame(0, $take->fromPool->mightBound?->ofStep, 'rule 359.3.e.14 : « the killed unit »');
        self::assertSame(1, $take->fromPool->mightBound->offset, '« up to 1 more »');

        $game = Boardgame::newDuel('m-158-t3', 'Alice', 'Bo', rngSeed: 158, firstPlayerIndex: 0);
        $game->player(0)->trash->add(new CardInstance('p0:killed', 'a-two', 0, 0, ZoneId::Trash));
        foreach (['a-three', 'a-four', 'a-two'] as $i => $cardId) {
            $game->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, $cardId, 0, 0, ZoneId::MainDeck));
        }
        $item = new ChainItem('p0:hook:0', 0, ChainItemKind::Ability, choices: [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:killed'], sourceAbilityIndex: 0);
        $candidates = (new PoolCandidates(new DeclaredCharacteristics(
            ['a-two' => 2, 'a-three' => 3, 'a-four' => 4],
            typesByCardId: ['a-two' => ['unit'], 'a-three' => ['unit'], 'a-four' => ['unit']],
        )))->forStep($game, 0, $take, $item);

        self::assertSame(
            ['p0:deck2', 'p0:deck0'],
            array_map(static fn (CardInstance $card): string => $card->instanceId, $candidates),
            'rule 355.9 : 3 et 2 [M] passent sous 2 + 1, pas 4',
        );
    }

    /** 204.3.b — X choisi parmi ce que le pool couvre, payé, et « that much » à chaque ennemi LÀ. */
    public function test_bullet_time_deals_the_amount_paid_to_every_enemy_at_the_chosen_battlefield(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::BULLET_TIME);
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        $gate = $compiled->effect?->steps[1]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertTrue($gate->chosenAmount, 'rule 204.3.b');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:mine', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(1)->units->add(new CardInstance('p1:away', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $this->action()->play($board, 0, 'p0:bt', $this->base($board));
        $this->action()->chooseTarget($board, 0, RiftboundTargetActions::actionId(0, 'bf:0'), $this->base($board));
        $this->action()->resolve($board);

        self::assertSame(SuspensionStage::ResolutionCost, $board->suspendedResolution()?->stage);
        self::assertSame(
            [
                RiftboundResolutionCost::amountActionId('p0:bt', 1),
                RiftboundResolutionCost::amountActionId('p0:bt', 2),
                RiftboundResolutionCost::amountActionId('p0:bt', 3),
                RiftboundResolutionCost::declineActionId('p0:bt'),
            ],
            array_column($this->action()->pendingResolutionCosts($board), 'id'),
            'rule 444.1 : jusqu’à ce que le pool couvre, et le refus de payer (444.2)',
        );

        self::assertSame(
            ['answers' => ['amount', 'decline'], 'amount' => ['min' => 1, 'max' => 3]],
            $this->servedAnswers($board, 0),
            'task-172 — rule 204.3.b : un montant est une borne, pas trois verbes',
        );

        $this->action()->decideResolutionCost($board, 0, RiftboundResolutionCost::amountActionId('p0:bt', 2));
        $this->action()->resumeResolution($board);

        self::assertSame(2, $board->findCard('p1:there')?->damage(), 'rule 204.3.b : « deal that much »');
        self::assertSame(0, $board->findCard('p0:mine')?->damage(), '« enemy units »');
        self::assertSame(0, $board->findCard('p1:away')?->damage(), '« at a battlefield » — celui qui est désigné');
        self::assertSame(1, $board->player(0)->powerPool()['chaos'] ?? 0, 'rule 444.1 : 2 payés sur 3');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-158-t3b', 'Alice', 'Bo', rngSeed: 158, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::Battlefield)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::Battlefield)),
        ]);
        $board->player(0)->hand->add(new CardInstance('p0:bt', self::BULLET_TIME, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(1);
        $board->player(0)->addPower('chaos', 3);

        return $board;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function seatOffer(): RiftboundSeatOffer
    {
        $service = static::getContainer()->get(RiftboundSeatOffer::class);
        \assert($service instanceof RiftboundSeatOffer);

        return $service;
    }

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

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

        if ($reader->read(self::BAITED_HOOK) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
