<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Effect\Condition\OwnZoneIsEmpty;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivateAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **task-215 — RAD, rangs 158 à 166 : les huit battlefields** (numérotation RUP5). La 190.6.c lue trois fois — une
 * capacité qui NOMME chaque joueur est contrôlée par lui : `Rakelstake`, `Black Rose Sanctum` (« *For each player,
 * the first time …* », un rang compté par joueur), `Hunters' Circle` (la même forme sur une remise) et `Black Market`
 * (« *Each player may use this ability once on their turn* ») ; `Cosmic Vista` (108.5, une zone vide), `Firelights'
 * Hideout` (805, un `[Accelerate]` à la prochaine unité), `Packed Amphitheater` (133.7.a, le supertype Champion) et
 * `Ruined Monastery` (383.3.a, un « *may* » sur deux instructions).
 */
final class RadianceBattlefieldsTest extends KernelTestCase
{
    private const BLACK_MARKET = 'rad-158-167';
    private const BLACK_ROSE = 'rad-159-167';
    private const COSMIC_VISTA = 'rad-160-167';
    private const FIRELIGHTS = 'rad-162-167';
    private const HUNTERS_CIRCLE = 'rad-163-167';
    private const AMPHITHEATER = 'rad-164-167';
    private const RAKELSTAKE = 'rad-165-167';
    private const RUINED_MONASTERY = 'rad-166-167';

    /** `Altar to Unity` — un Battlefield sans passive continue. */
    private const PLAIN = 'ogn-275-298';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Ahri, Alluring` — une unité au supertype Champion (133.7.a). */
    private const CHAMPION = 'ogn-066-298';

    /** Un sort de la main (`Shipyard Skulker` n'en est pas un). */
    private const SPELL = 'ogn-114-298';

    public function test_the_nine_printings_compile(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::BLACK_MARKET, self::BLACK_ROSE, self::COSMIC_VISTA, self::FIRELIGHTS, self::HUNTERS_CIRCLE,
            self::AMPHITHEATER, 'rad-184-167', self::RAKELSTAKE, self::RUINED_MONASTERY] as $cardId) {
            $compiled = $this->compiler()->compile($cardId);
            self::assertTrue($compiled->isExecutable, $cardId . ' : ' . $compiled->detail);
        }
    }

    /** 190.6.c / 383.1 — « *For each player, the first time they play a unit or gear here each turn, they [Predict]* ». */
    public function test_rakelstake_predicts_for_each_player_once_a_turn_even_uncontrolled(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::RAKELSTAKE);
        self::assertNull($board->battlefieldAt(0)->controllerIndex(), 'un lieu sans contrôleur');

        $this->play($board, 1, 'p1:first', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 190.6.c : la capacité nomme le joueur, même sans contrôleur');
        self::assertSame(1, $board->chain()->items()[0]->controllerIndex, 'rule 190.6.c : « they »');

        $board = $this->board(self::RAKELSTAKE);
        $this->play($board, 1, 'p1:away', 'battlefield:1');
        self::assertSame(0, $this->chainSize($board), 'rule 359.3.f.1 : « here »');
        $this->play($board, 1, 'p1:first', 'battlefield:0');
        $this->play($board, 1, 'p1:second', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 383.1 : la première fois de CE joueur ce tour');
        $this->play($board, 0, 'p0:first', 'battlefield:0');
        self::assertSame(2, $this->chainSize($board), 'rule 383.1 : le rang se compte par joueur');
        self::assertSame(0, $board->chain()->items()[1]->controllerIndex);
    }

    /** 190.6.c / 383.1 / 187.1 — « *the first time each turn a non-token unit they control dies here, they play a Recruit* ». */
    public function test_black_rose_sanctum_gives_the_dying_units_controller_a_recruit_once_a_turn(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::BLACK_ROSE);
        $board->battlefieldAt(0)->setController(0);

        $this->dies($board, 1, 'p1:token', 'battlefield:0', token: true);
        self::assertSame(0, $this->chainSize($board), 'rule 185.1 : « non-token »');
        $this->dies($board, 1, 'p1:away', 'battlefield:1');
        self::assertSame(0, $this->chainSize($board), 'rule 359.3.f.1 : « here »');

        $this->dies($board, 1, 'p1:first', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 383.1 : la première mort ici d’une unité de CE joueur');
        self::assertSame(1, $board->chain()->items()[0]->controllerIndex, 'rule 190.6.c : le contrôleur de l’unité morte');
        $this->dies($board, 1, 'p1:second', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 383.1 : une fois par tour et par joueur');

        $before = count($board->player(1)->base->cards());
        $this->action()->pendingAbility($board);
        $this->action()->resolve($board);
        self::assertCount($before + 1, $board->player(1)->base->cards(), 'rule 187.1 : « to their base »');
        self::assertCount(0, $board->player(0)->base->cards(), 'le contrôleur du lieu ne reçoit rien');

        $this->dies($board, 0, 'p0:first', 'battlefield:0');
        self::assertSame(1, $this->chainSize($board), 'rule 383.1 : l’autre joueur a sa propre première fois');
    }

    /** 108.5 / 194.1.c — « *When you hold here, if your Rune Deck is empty, you score 1 point* ». */
    public function test_cosmic_vista_scores_only_with_an_empty_rune_deck(): void
    {
        $this->skipWithoutArtifacts();

        $empty = new OwnZoneIsEmpty(ZoneId::RuneDeck);
        self::assertSame('rune_deck_empty', $empty->label());
        self::assertSame('108.5', $empty->rule());

        $effect = $this->compiler()->compileAbility(self::COSMIC_VISTA, 0)->effect;
        self::assertNotNull($effect);

        $board = $this->board(self::COSMIC_VISTA);
        $board->player(0)->runeDeck->add(new CardInstance('p0:rune', 'ogn-126-298', 0, 0, ZoneId::RuneDeck));
        self::assertFalse($empty->isSatisfiedBy($board, 0, null));
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0');
        self::assertSame(0, $board->player(0)->points(), 'une rune reste : rien');

        $board = $this->board(self::COSMIC_VISTA);
        self::assertTrue($empty->isSatisfiedBy($board, 0, null));
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0');
        self::assertSame(1, $board->player(0)->points(), 'rule 194.1.c : « you score 1 point »');
    }

    /** 805 / 391.4 — « *the next unit you play this turn has [Accelerate]* » : offert, puis consommé. */
    public function test_firelights_hideout_grants_accelerate_to_the_next_unit_only(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::FIRELIGHTS, 0)->effect;
        self::assertNotNull($effect);
        $board = $this->board(self::FIRELIGHTS);
        $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'bf:0');
        self::assertCount(1, $board->delayedAbilities(), 'rule 391.4 : une passive retardée');

        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Hand);
        $spell = new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($unit);
        $board->player(0)->hand->add($spell);

        self::assertTrue($this->costs()->grantsDelayedAccelerate($board, 0, $unit), 'rule 805.1.b : le coût s’ouvre');
        self::assertFalse($this->costs()->grantsDelayedAccelerate($board, 0, $spell), 'rule 805.1.a : une unité');
        self::assertFalse($this->costs()->grantsDelayedAccelerate($board, 1, $unit), '« you »');

        $this->costs()->consumeDelayedDiscounts($board, 0, $unit, ZoneId::Hand);
        self::assertSame([], $board->delayedAbilities(), '« the NEXT unit » : consommée par la première');
        self::assertFalse($this->costs()->grantsDelayedAccelerate($board, 0, $unit));
    }

    /** 133.7.a / 479.3 — « *Champion units here have +1 [M]* », des deux côtés. */
    public function test_packed_amphitheater_strengthens_champion_units_here_only(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::AMPHITHEATER);
        foreach (['p0:champ' => [self::CHAMPION, 0, 0], 'p1:champ' => [self::CHAMPION, 1, 0], 'p0:plain' => [self::VANILLA, 0, 0], 'p0:away' => [self::CHAMPION, 0, 1]] as $id => [$cardId, $seat, $at]) {
            $board->battlefieldAt($at)->units->add(new CardInstance($id, $cardId, $seat, $seat, ZoneId::Battlefield));
        }

        $layers = $this->service(LayersResolver::class);
        $might = fn (string $id): ?int => $layers->of($board, $board->findCard($id) ?? throw new \LogicException());
        $away = $might('p0:away');
        self::assertNotNull($away);
        self::assertSame($away + 1, $might('p0:champ'), 'rule 133.7.a : une unité Champion ici');
        self::assertSame($away + 1, $might('p1:champ'), 'rule 190.6 : des deux côtés');
        self::assertSame(3, $might('p0:plain'), 'rule 133.7.a : sans le supertype, rien');
    }

    /** 383.3.a / 423.1.a — « *you may discard 1 and channel 1 rune exhausted* » : un oui, une défausse, le channel. */
    public function test_ruined_monastery_discards_then_channels_on_a_yes(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::RUINED_MONASTERY);
        $board->battlefieldAt(0)->setController(0);
        $board->player(0)->hand->add(new CardInstance('p0:fodder', self::VANILLA, 0, 0, ZoneId::Hand));
        $board->player(0)->runeDeck->add(new CardInstance('p0:rune', 'ogn-126-298', 0, 0, ZoneId::RuneDeck));

        $board->emit(new EmittedEvent(GameEvent::Conquered, 0, 'bf:0'));
        $this->detector()->detect($board);
        self::assertSame(1, $this->chainSize($board));
        self::assertSame('chain:await_optional_cost', $this->action()->pendingAbility($board)?->actionId);
        $this->action()->payOptionalBaseCost($board, 0, new ActivationCosts(new CardCost(0, 0)));
        self::assertSame('chain:await_base_cost', $this->action()->pendingAbility($board)?->actionId, 'rule 423.1.a : la défausse');
        $choice = array_column($this->action()->pendingChoices($board), 'id')[0];
        $this->action()->chooseDiscard($board, 0, $choice);
        $this->action()->resolve($board);

        self::assertNotNull($board->player(0)->trash->find('p0:fodder'), 'rule 423 : « discard 1 »');
        $rune = $board->player(0)->base->find('p0:rune');
        self::assertNotNull($rune, 'rule 431 : « channel 1 rune »');
        self::assertTrue($rune->isExhausted(), 'rule 431.2 : « exhausted »');
    }

    /** 190.6.c / 377.2.b — « *Each player may use this ability once on their turn (even if they don't control …)* ». */
    public function test_black_market_is_offered_to_the_turn_player_once_whoever_controls_it(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::BLACK_MARKET, firstPlayer: 1);
        $board->battlefieldAt(0)->setController(0);
        $board->player(1)->addPower('fury', 2);
        $board->player(0)->addPower('fury', 2);
        $board->player(1)->mainDeck->add(new CardInstance('p1:top', self::VANILLA, 1, 1, ZoneId::MainDeck));

        self::assertSame([], $this->offered($board, 0), 'rule 304 : « on THEIR turn » — pas celui du contrôleur');
        $offered = $this->offered($board, 1);
        self::assertCount(1, $offered, 'rule 190.6.c : « even if they don’t control this battlefield »');

        $this->service(RiftboundActivateAction::class)->activate($board, 1, 'bf:0', $offered[0]->abilityIndex, $offered);
        self::assertSame(1, $board->chain()->items()[0]->controllerIndex, 'rule 190.6.c : celui qui l’utilise la contrôle');
        $this->action()->resolve($board);
        self::assertNotNull($board->player(1)->hand->find('p1:top'), '« Draw 1 »');

        $board->player(1)->addPower('fury', 2);
        self::assertSame([], $this->offered($board, 1), 'rule 377.2.b : « once »');
    }

    /** 190.6.c / 356.4.a / 304 — « *For each player, the first unit or gear they play here on their turn costs [1] less* ». */
    public function test_hunters_circle_discounts_the_first_play_here_of_the_turn_player(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board(self::HUNTERS_CIRCLE);
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($unit);
        $cost = fn (int $seat, ?string $location): int => $this->costs()->totalFor(
            $board,
            $seat,
            new CardCost(3, 0),
            $unit,
            $location === null ? null : new ChainItem('p0:unit', $seat, ChainItemKind::Permanent, ChainItemStatus::Pending, ['location' => $location]),
        )->energy;

        self::assertSame(3, $cost(0, null), 'rule 355.2 : sans item, aucune Location choisie — aucune remise');
        self::assertSame(2, $cost(0, 'battlefield:0'), 'rule 356.4.a : joué ici, sur son tour, la première fois');
        self::assertSame(3, $cost(0, 'battlefield:1'), 'rule 359.3.f.1 : « here »');
        self::assertSame(3, $cost(1, 'battlefield:0'), 'rule 304 : « on their turn »');

        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:earlier', facts: EventFacts::none()->with(EventFact::At, 'battlefield:0')));
        self::assertSame(3, $cost(0, 'battlefield:0'), 'rule 420.4.b : « the first » — déjà un jeu ici ce tour');
    }

    /** @return list<\App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation> */
    private function offered(Boardgame $board, int $seat): array
    {
        return array_values(array_filter(
            $this->service(RiftboundActivations::class)->of($board, $seat, $this->service(RiftboundBaseView::class)->of($board, $seat)),
            static fn ($activation): bool => $activation->cardId === self::BLACK_MARKET,
        ));
    }

    private function play(Boardgame $board, int $seat, string $instanceId, string $at): void
    {
        $board->battlefieldAt((int) substr($at, -1))->units->add(new CardInstance($instanceId, self::VANILLA, $seat, $seat, ZoneId::Battlefield));
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, $seat, $instanceId, facts: EventFacts::none()->with(EventFact::At, $at)));
        $this->detector()->detect($board);
    }

    private function dies(Boardgame $board, int $seat, string $instanceId, string $at, bool $token = false): void
    {
        $board->player($seat)->trash->add(new CardInstance($instanceId, self::VANILLA, $seat, $seat, ZoneId::Trash, isToken: $token));
        $board->emit(new EmittedEvent(GameEvent::PermanentKilled, $seat, $instanceId, facts: EventFacts::none()->with(EventFact::At, $at)));
        $this->detector()->detect($board);
    }

    /** @phpstan-impure — la Chain change entre deux appels. */
    private function chainSize(Boardgame $board): int
    {
        return count($board->chain()->items());
    }

    private function board(string $battlefield, int $firstPlayer = 0): Boardgame
    {
        $board = Boardgame::newDuel('m-215', 'Alice', 'Bo', rngSeed: 215, firstPlayerIndex: $firstPlayer);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::BattlefieldZone)),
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::RAKELSTAKE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
