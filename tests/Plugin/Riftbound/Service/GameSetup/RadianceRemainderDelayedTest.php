<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Draw;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\GrantedAbilityIndex;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-218 — le reliquat de RAD (1/3), groupe 2 : les retardées sur la prochaine unité jouée** (numérotation RUP5).
 * `Last Caress` (355.2.b / 391.4 / 811.1.d.1 — un droit de Location à la prochaine unité, face cachée comprise, puis
 * « *When you play it, [Buff] it* ») et `Boy Who Shattered Time` (356.4 / 391.2 / 479.3.a — une remise retardée
 * posée par une ACTIVÉE, puis « *Kill me at end of turn* » accordée à l'unité jouée).
 */
final class RadianceRemainderDelayedTest extends KernelTestCase
{
    private const LAST_CARESS = 'rad-154-167';
    private const BOY = 'rad-139-167';
    private const BOY_ALT = 'rad-168-167';
    private const TRANSPOSITIONIST = 'rad-115-167';
    private const ZERO_POINT = 'rad-069-167';

    /** `Vanguard Sergeant` — 4 [M], sans texte. */
    private const SERGEANT = 'ogn-219-298';

    /** `Playful Phantom` — 5 [M], sans texte. */
    private const PHANTOM = 'ogn-049-298';

    /** `Altar to Unity` — un Battlefield sans passive continue. */
    private const PLAIN = 'ogn-275-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    public function test_the_printings_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::LAST_CARESS, self::BOY, self::BOY_ALT, self::TRANSPOSITIONIST, self::ZERO_POINT] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }

        foreach ([self::BOY, self::BOY_ALT] as $cardId) {
            $ability = $this->compiler()->compileAbility($cardId, 1);
            self::assertTrue($ability->isExecutable, $cardId . ' : ' . $ability->detail);
        }
    }

    /** 355.2.b / 391.4 — « *can be played to any battlefield* », puis « *When you play it, [Buff] it* ». */
    public function test_last_caress_opens_every_battlefield_to_the_next_unit_then_buffs_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:second', self::VANILLA, 0, 0, ZoneId::Hand));
        $unit = $board->findCard('p0:unit') ?? throw new \LogicException();

        $permissions = $this->service(PlayPermissions::class);
        self::assertSame([], $permissions->locationsFor($board, 0, self::VANILLA, $unit), 'rule 355.2.a : aucun Battlefield contrôlé');

        $this->cast($board);
        self::assertCount(2, $board->delayedAbilities(), 'rule 391.4 + 391.2 : la permission et le déclencheur');
        self::assertSame(
            ['battlefield:0', 'battlefield:1'],
            array_map(static fn (PlayLocation $l): string => $l->id(), $permissions->locationsFor($board, 0, self::VANILLA, $unit)),
            'rule 355.2.b : chaque Battlefield',
        );
        self::assertSame([], $permissions->locationsFor($board, 1, self::VANILLA, $unit), '« you »');

        $board->player(0)->setEnergy(9);
        $this->action()->play($board, 0, 'p0:unit', $this->base($board), 'battlefield:1');
        $this->detector()->detect($board);
        $this->resolveAll($board);

        self::assertTrue($board->battlefields()[1]->units->contains('p0:unit'), 'rule 355.2.b : jouée là');
        self::assertTrue($unit->isBuffed(), 'rule 427 : « When you play it, [Buff] it »');
        self::assertSame([], $board->delayedAbilities(), '« the NEXT unit » : les deux entrées consommées');

        $second = $board->findCard('p0:second') ?? throw new \LogicException();
        self::assertSame([], $permissions->locationsFor($board, 0, self::VANILLA, $second), 'consommée par la première');
    }

    /** 811.1.d.1 levée — « *(even from face down)* » : la carte cachée n'est plus bornée à son lieu. */
    public function test_last_caress_lifts_the_facedown_location(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $hidden = new CardInstance('p0:hidden', self::VANILLA, 0, 0, ZoneId::FacedownZone);
        $permissions = $this->service(PlayPermissions::class);
        self::assertFalse($permissions->liftsFacedownLocation($board, 0, $hidden), 'rule 811.1.d.1 : forcée');

        $this->cast($board);
        self::assertTrue($permissions->liftsFacedownLocation($board, 0, $hidden), '« even from face down »');
        self::assertFalse($permissions->liftsFacedownLocation($board, 1, $hidden), '« you »');
    }

    /** 356.4 / 391.4 — « *Reduce the cost of the next unit you play this turn by [2][A]* », une fois. */
    public function test_boy_reduces_the_next_unit_and_grants_it_a_death_at_end_of_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Hand));
        $unit = $board->findCard('p0:unit') ?? throw new \LogicException();
        $printed = $this->service(PrintedCharacteristics::class)->printedCostOf($unit);
        $before = $this->costs()->totalFor($board, 0, $printed, $unit);

        $effect = $this->compiler()->compileAbility(self::BOY, 1)->effect ?? throw new \LogicException();
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:boy');
        self::assertCount(2, $board->delayedAbilities(), 'rule 391.4 + 391.2 : la remise et l’accord');

        $after = $this->costs()->totalFor($board, 0, $printed, $unit);
        self::assertSame(max(0, $before->energy - 2), $after->energy, 'rule 356.4 : [2] de moins');

        $board->player(0)->setEnergy(9);
        $board->player(0)->addPower('chaos', 3);
        $this->action()->play($board, 0, 'p0:unit', $this->base($board), 'base');
        $this->detector()->detect($board);
        $this->resolveAll($board);

        self::assertSame([], $board->delayedAbilities(), '« the next unit » : consommées');
        $grants = array_values(array_filter(
            $board->activeEffectsOn('p0:unit'),
            static fn ($e): bool => $e->operation === ModifierOperation::GrantAbility,
        ));
        self::assertCount(1, $grants, 'rule 479.3.a : « give it "Kill me at end of turn." »');
        self::assertSame(GrantedAbilityIndex::ofDelayedStep(1, 1, 0), $grants[0]->grantedIndex);

        $board->emit(new EmittedEvent(GameEvent::EndingStepStarted, 0));
        $this->detector()->detect($board);
        $this->resolveAll($board);
        self::assertSame(ZoneId::Trash, $unit->zone(), 'rule 317.1 : « Kill me at end of turn »');
    }

    /** 711 / 808.1.d.3 — « *You may play a unit with less Might than that unit HAD* » : la Might notée au départ. */
    public function test_transpositionist_bounds_the_hand_by_the_might_the_returned_unit_had(): void
    {
        $this->skipWithoutArtifacts();

        $requirement = $this->compiler()->compileAbility(self::TRANSPOSITIONIST, 0)->effect?->steps[1]->requirement;
        self::assertSame('less_than:noted:0', $requirement?->mightBound?->describe(), 'rule 711 : la quatrième forme');

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:transpo', self::TRANSPOSITIONIST, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:sergeant', self::SERGEANT, 0, 0, ZoneId::Base));
        foreach (['p0:small' => self::VANILLA, 'p0:big' => self::PHANTOM, 'p0:equal' => self::SERGEANT] as $id => $cardId) {
            $board->player(0)->hand->add(new CardInstance($id, $cardId, 0, 0, ZoneId::Hand));
        }
        $board->pushChainItem(new ChainItem(
            'p0:transpo',
            0,
            ChainItemKind::Ability,
            ChainItemStatus::Finalized,
            [ChainItem::TARGET_CHOICE_PREFIX . ':0' => 'p0:sergeant'],
            sourceAbilityIndex: 0,
        ));

        $this->action()->resolve($board);
        self::assertTrue($board->player(0)->hand->contains('p0:sergeant'), 'rule 420 : rendue à la main');
        self::assertSame(4, $board->topChainItem()?->notedMight(0), 'rule 808.1.d.3 : la Might notée avant le départ');

        $offered = array_map(
            static fn (array $card): string => (string) $card['instanceId'],
            $this->service(RiftboundTargetView::class)->legalFor($board, 0, $requirement),
        );
        sort($offered);
        self::assertSame(['p0:small'], $offered, 'rule 711 : 3 < 4 ; 4 et 5 ne le sont pas');
    }

    /**
     * 414.1 / 383.2.a.1 / 194.1.c — « *When you draw 1 or more cards with 9 or more other cards in your hand, discard
     * your hand, kill this, and choose an opponent. They score 1 point.* » : une fois par ACTE, la main comptée hors
     * de l'acte.
     */
    public function test_zero_point_inflection_fires_once_per_act_and_scores_for_the_opponent(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->zeroPointBoard(hand: 8);
        (new Draw())->fromMainDeck($board, $board->player(0), 2);
        $this->detector()->detect($board);
        self::assertSame([], $board->chain()->items(), 'rule 383.2.a.1 : 10 en main, 8 autres — moins de 9');

        $board = $this->zeroPointBoard(hand: 9);
        (new Draw())->fromMainDeck($board, $board->player(0), 2);
        $this->detector()->detect($board);
        self::assertCount(1, $board->chain()->items(), 'rule 414.1 : un acte de deux cartes, UN départ');

        $points = $board->player(1)->points();
        $this->resolveAll($board);
        self::assertSame([], $board->player(0)->hand->cards(), '« discard your hand »');
        self::assertSame(ZoneId::Trash, $board->findCard('p0:zpi')?->zone(), '« kill this »');
        self::assertSame($points + 1, $board->player(1)->points(), 'rule 194.1.c : l’adversaire choisi marque');
    }

    /** Schéma 1.98 — `act_size` sur le DERNIER cri d'un acte, et lui seul ; la relecture LÈVE sur 0. */
    public function test_the_last_cry_of_an_act_carries_its_size(): void
    {
        $board = $this->board();
        for ($i = 0; $i < 3; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:d' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }
        (new Draw())->fromMainDeck($board, $board->player(0), 2);

        $draws = array_values(array_filter(
            $board->pendingEvents(),
            static fn (EmittedEvent $e): bool => $e->event === GameEvent::Draw,
        ));
        self::assertCount(2, $draws, 'rule 414.1 : un cri par carte');
        self::assertNull($draws[0]->facts->count(EventFact::ActSize));
        self::assertSame(2, $draws[1]->facts->count(EventFact::ActSize), 'rule 414.1 : la taille de l’acte');
        self::assertEquals($draws[1], EmittedEvent::fromArray($draws[1]->jsonSerialize()), 'schéma 1.98');

        $this->expectException(\Throwable::class);
        EventFacts::fromArray(['act_size' => 0]);
    }

    private function zeroPointBoard(int $hand): Boardgame
    {
        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:zpi', self::ZERO_POINT, 0, 0, ZoneId::Base));
        for ($i = 0; $i < $hand; ++$i) {
            $board->player(0)->hand->add(new CardInstance('p0:h' . $i, self::VANILLA, 0, 0, ZoneId::Hand));
        }
        for ($i = 0; $i < 4; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:d' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function cast(Boardgame $board): void
    {
        $effect = $this->compiler()->compile(self::LAST_CARESS)->effect ?? throw new \LogicException();
        $this->executor()->execute($board, 0, $effect, []);
    }

    private function resolveAll(Boardgame $board): void
    {
        for ($i = 0; $i < 10 && $board->chain()->items() !== []; ++$i) {
            $this->action()->pendingAbility($board);
            $this->action()->resolve($board);
            $this->detector()->detect($board);
        }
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
        $board = Boardgame::newDuel('m-218', 'Alice', 'Bo', rngSeed: 218, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::PLAIN, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::PLAIN, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function costs(): CostResolver
    {
        return $this->service(CostResolver::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::LAST_CARESS) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
