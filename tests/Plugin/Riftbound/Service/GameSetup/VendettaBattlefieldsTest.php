<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCosts;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundDeflectCost;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-201 — les neuf Battlefields de VEN** : une capacité de lieu vaut pour ce qui est « *here* », pour
 * TOUT joueur sauf mention (190.6), et un lieu NON contrôlé est balayé pour ce qui ne nomme pas « *you* »
 * (`CostResolver` `#le-lieu-sans-controleur`).
 */
final class VendettaBattlefieldsTest extends KernelTestCase
{
    private const MYSTIC_VORTEX = 'ven-160-166';

    private const PILTOVAN_FORGE = 'ven-161-166';

    private const RISEN_ALTAR = 'ven-163-166';

    private const SANDSWEPT_TOMB = 'ven-164-166';

    private const STARGAZER = 'ven-098-166';

    private const HEISHO = 'ven-158-166';

    private const KINKOU_TEMPLE = 'ven-159-166';

    /** Une unité à `[Tank]` imprimé. */
    private const TANK = 'ogn-054-298';

    private const PROTECTIVE_SANDS = 'ven-162-166';

    private const THRESHOLD_OF_THE_GRAY = 'ven-166-166';

    /** Une unité à `[Deflect]` imprimé. */
    private const DEFLECT_UNIT = 'ogn-013-298';

    /** Une rune. */
    private const RUNE = 'ogn-126-298';

    /** Une carte à `[Reaction]` imprimé. */
    private const REACTION_CARD = 'ogn-033-298';

    /** Un sort à `[Flow]` (`alternate_play_cost`). */
    private const FLOW_SPELL = 'ven-003-166';

    /** `Blood Rush` — un sort. */
    private const SPELL = 'sfd-003-221';

    /** `Scrapheap` — un gear. */
    private const GEAR = 'ogn-182-298';

    /** `Shipyard Skulker` — une unité sans texte. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 356.3 / 308.1 / 190.6.b — un surcoût de `[A]` pour tout joueur, pendant un Showdown À ce lieu, contrôlé ou non. */
    public function test_mystic_vortex_taxes_reaction_cards_during_a_showdown_there_for_any_player(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::MYSTIC_VORTEX)->isExecutable, 'rule 356.3 : la passive se lit');

        $board = $this->board(self::MYSTIC_VORTEX);
        $reaction = new CardInstance('p1:reaction', self::REACTION_CARD, 1, 1, ZoneId::Hand);
        $plain = new CardInstance('p1:plain', self::VANILLA, 1, 1, ZoneId::Hand);
        $cost = fn (CardInstance $card, ZoneId $from = ZoneId::Hand): int => $this->costs()
            ->totalFor($board, 1, new CardCost(1, 0), $card, playedFrom: $from)->anyPower;

        self::assertSame(0, $cost($reaction), 'rule 308.1 : hors d’un Showdown, rien');

        $board->beginShowdown(new Showdown(1));
        self::assertSame(0, $cost($reaction), 'rule 190.6 : « here » — un Showdown ailleurs ne compte pas');

        $board->endShowdown();
        $board->beginShowdown(new Showdown(0));
        self::assertSame(1, $cost($reaction), 'rule 190.6.b : lieu non contrôlé, « cards » vaut pour tout joueur');
        self::assertSame(0, $cost($plain), 'rule 356.3 : « cards with [Reaction] » seulement');
        self::assertSame(1, $cost($plain, ZoneId::FacedownZone), 'rule 811.6 : une carte jouée face cachée a [Reaction]');

        $board->battlefieldAt(0)->setController(0);
        self::assertSame(1, $cost($reaction), 'rule 190.6.a : contrôlé par l’adversaire, le surcoût me touche aussi');
    }

    /** 420.1.a / 829.1.b / 356.4.e — « *Spells with [Flow] you play from your trash* », et pas depuis la main. */
    public function test_stargazer_discounts_only_flow_spells_played_from_the_trash(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::STARGAZER)->isExecutable, 'rule 419.1.a : l’origine est écrite (CardAst 2.176)');

        $board = $this->board(self::BATTLEFIELD);
        $board->player(0)->base->add(new CardInstance('p0:stargazer', self::STARGAZER, 0, 0, ZoneId::Base));
        $flow = new CardInstance('p0:flow', self::FLOW_SPELL, 0, 0, ZoneId::Trash);
        $spell = new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Trash);
        $cost = fn (CardInstance $card, ZoneId $from, int $seat = 0): int => $this->costs()
            ->totalFor($board, $seat, new CardCost(4, 0), $card, playedFrom: $from)->energy;

        self::assertSame(2, $cost($flow, ZoneId::Trash), 'rule 356.4.b : [2] de moins depuis le Trash');
        self::assertSame(4, $cost($flow, ZoneId::Hand), 'rule 419.1.a : depuis la main, aucune remise');
        self::assertSame(4, $cost($spell, ZoneId::Trash), 'rule 829 : « with [Flow] »');
        self::assertSame(4, $cost(new CardInstance('p1:flow', self::FLOW_SPELL, 1, 1, ZoneId::Trash), ZoneId::Trash, 1), 'rule 740.1.a : « you play »');
        self::assertSame(1, $this->costs()->totalFor($board, 0, new CardCost(2, 0), $flow, playedFrom: ZoneId::Trash)->energy, 'rule 356.4.e : « to a minimum of [1] »');
    }

    /** 355.9 / 359.3.f.4 — « *Each spell that chooses one or more units here that are friendly to it* ». */
    public function test_sandswept_tomb_discounts_a_spell_that_chose_a_friendly_unit_there(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::SANDSWEPT_TOMB)->isExecutable, 'rule 355.9 : la passive se lit');

        $board = $this->board(self::SANDSWEPT_TOMB);
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::BattlefieldZone));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:here', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));
        $board->player(0)->base->add(new CardInstance('p0:base', self::VANILLA, 0, 0, ZoneId::Base));
        $spell = new CardInstance('p0:spell', self::SPELL, 0, 0, ZoneId::Chain);
        $board->chain()->zone->add($spell);
        $cost = fn (?string $chosen): int => $this->costs()->totalFor(
            $board,
            0,
            new CardCost(1, 1, ['fury']),
            $spell,
            $chosen === null ? null : new ChainItem('p0:spell', 0, ChainItemKind::Spell, ChainItemStatus::Pending, [ChainItem::TARGET_CHOICE_PREFIX . ':0' => $chosen]),
        )->power;

        self::assertSame(1, $cost(null), 'rule 357 : sans item, rien de choisi, aucune remise');
        self::assertSame(0, $cost('p0:here'), 'rule 356.4 : une unité amie ici choisie — [A] de moins');
        self::assertSame(1, $cost('p1:here'), 'rule 359.3.f.4 : « friendly to it »');
        self::assertSame(1, $cost('p0:base'), 'rule 190.6 : « here »');
    }

    /** 206.1 / 420.4.b — la première capacité activée d'un gear ami du tour, tant que le lieu est contrôlé. */
    public function test_piltovan_forge_discounts_the_first_friendly_gear_activation_each_turn(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::PILTOVAN_FORGE)->isExecutable, 'rule 206.1 : la passive se lit');

        $board = $this->board(self::PILTOVAN_FORGE);
        $gear = new CardInstance('p0:gear', self::GEAR, 0, 0, ZoneId::Base);
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($gear);
        $board->player(0)->base->add($unit);
        $cost = fn (CardInstance $source): int => $this->costs()
            ->totalForAbility($board, 0, new ActivationCosts(new CardCost(2, 0)), $source)->energy;

        self::assertSame(2, $cost($gear), 'rule 190.6.d : « while you control this battlefield »');

        $board->battlefieldAt(0)->setController(0);
        self::assertSame(1, $cost($gear), 'rule 206.1 : [1] de moins');
        self::assertSame(2, $cost($unit), 'rule 206.1 : « gear » seulement');
        self::assertSame(2, $this->costs()->totalFor($board, 0, new CardCost(2, 0), $gear, playedFrom: ZoneId::Hand)->energy, 'rule 356.4.a : jouer un gear n’est pas une activation');

        $board->emit(new EmittedEvent(GameEvent::AbilityActivated, 0, 'p0:unit'));
        self::assertSame(1, $cost($gear), 'rule 206.1 : une activation d’unité ne consomme pas le rang');

        $board->emit(new EmittedEvent(GameEvent::AbilityActivated, 0, 'p0:gear'));
        self::assertSame(2, $cost($gear), 'rule 419.4.b : la seconde du tour paie plein tarif');
    }

    /** 827.1.c.3 / 356.4 — « *[Empower] costs of your units here cost [1] or [A] less* ». */
    public function test_risen_altar_discounts_the_empower_cost_of_friendly_units_there(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::RISEN_ALTAR)->isExecutable, 'rule 827.1.c.3 : la passive se lit');

        $board = $this->board(self::RISEN_ALTAR);
        $board->battlefieldAt(0)->setController(0);
        $here = new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::BattlefieldZone);
        $base = new CardInstance('p0:base', self::VANILLA, 0, 0, ZoneId::Base);
        $board->battlefieldAt(0)->units->add($here);
        $board->player(0)->base->add($base);
        $either = fn (CardInstance $source, bool $empower): int => $this->costs()
            ->totalForAbility($board, 0, new ActivationCosts(new CardCost(2, 0)), $source, empower: $empower)->eitherDiscount;

        self::assertSame(1, $either($here, true), 'rule 356.4 : « [1] or [A] less », tranché au paiement');
        self::assertSame(0, $either($here, false), 'rule 827.1.c.3 : l’[Empower] seulement');
        self::assertSame(0, $either($base, true), 'rule 190.6 : « here »');
    }

    /** 466.1 / 430.1 / 190.6.c — « *When combat starts here, the attacker and defender each [Add] [1]* ». */
    public function test_threshold_of_the_gray_adds_one_energy_to_each_player_when_combat_starts_there(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::THRESHOLD_OF_THE_GRAY)->isExecutable, 'rule 429.1 : chacun [Add]');

        $board = $this->board(self::THRESHOLD_OF_THE_GRAY);
        $board->battlefieldAt(0)->setController(1);
        $board->emit(new EmittedEvent(GameEvent::CombatOpened, 0, 'bf:1', []));
        self::assertNotContains(self::THRESHOLD_OF_THE_GRAY, $this->heard($board), 'rule 190.6 : « here » — un Combat ailleurs ne compte pas');

        $board->emit(new EmittedEvent(GameEvent::CombatOpened, 0, 'bf:0', []));
        self::assertContains(self::THRESHOLD_OF_THE_GRAY, $this->heard($board), 'rule 464.1 : le Combat s’ouvre ici');

        $effect = $this->compiler()->compileAbility(self::THRESHOLD_OF_THE_GRAY, 0)->effect;
        self::assertNotNull($effect);
        $board->pushChainItem(new ChainItem('bf:0', 1, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
        $this->service(PlayCard::class)->resolveTopItem($board, $effect);

        self::assertSame([1, 1], [$board->player(0)->energy(), $board->player(1)->energy()], 'rule 429.1 : un [1] dans chaque Rune Pool');
    }

    /** 383.4.c / 359.3.d / 383.3.a.3 — la porte de coût ne se pose que si la condition tient. */
    public function test_protective_sands_asks_to_pay_one_only_while_its_controller_has_four_runes_or_fewer(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::PROTECTIVE_SANDS)->isExecutable, 'rule 359.3.d : la porte gardée se lit');

        $effect = $this->compiler()->compileAbility(self::PROTECTIVE_SANDS, 0)->effect;
        self::assertNotNull($effect);

        foreach ([[4, true], [5, false]] as [$runes, $asks]) {
            $board = $this->board(self::PROTECTIVE_SANDS);
            $board->battlefieldAt(0)->setController(0);

            for ($i = 0; $i < $runes; ++$i) {
                $board->player(0)->base->add(new CardInstance('p0:rune' . $i, self::RUNE, 0, 0, ZoneId::Base));
            }

            $board->pushChainItem(new ChainItem('bf:0', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, sourceAbilityIndex: 0));
            $this->service(PlayCard::class)->resolveTopItem($board, $effect);

            self::assertSame($asks, $board->suspendedResolution() !== null, sprintf('rule 359.3.d : %d runes', $runes));
        }
    }

    /** 809.1.c / 190.6 — « *Players ignore [Deflect] while paying for spells and abilities choosing something here* ». */
    public function test_heisho_lets_every_player_ignore_deflect_on_objects_there(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::HEISHO)->isExecutable, 'rule 809.1.c : la passive se lit');

        $board = $this->board(self::HEISHO);
        $here = new CardInstance('p1:here', self::DEFLECT_UNIT, 1, 1, ZoneId::BattlefieldZone);
        $there = new CardInstance('p1:there', self::DEFLECT_UNIT, 1, 1, ZoneId::BattlefieldZone);
        $board->battlefieldAt(0)->units->add($here);
        $board->battlefieldAt(1)->units->add($there);
        $deflect = $this->service(RiftboundDeflectCost::class);

        self::assertSame(0, $deflect->valueOf($board, 0, $here), 'rule 809.1.c : ici, [Deflect] est ignoré');
        self::assertGreaterThan(0, $deflect->valueOf($board, 0, $there), 'rule 190.6 : « here » seulement');
    }

    /** 815 / 479.3.a / 190.6 — « *Units here with [Tank] have +1 [M]* » : entrée avec la 187 (`FriendlyGrant` `#avec-ce-mot-clef`), constatée. */
    public function test_kinkou_temple_strengthens_the_tank_units_there_on_both_sides(): void
    {
        $this->skipWithoutArtifacts();
        self::assertTrue($this->compiler()->compile(self::KINKOU_TEMPLE)->isExecutable, 'rule 815 : la passive se lit');

        $board = $this->board(self::KINKOU_TEMPLE);
        foreach (['p0:tank' => [0, 0], 'p1:tank' => [1, 0], 'p0:plain' => [0, 0], 'p0:away' => [0, 1]] as $id => [$seat, $at]) {
            $board->battlefieldAt($at)->units->add(new CardInstance($id, $id === 'p0:plain' ? self::VANILLA : self::TANK, $seat, $seat, ZoneId::BattlefieldZone));
        }

        $layers = $this->service(LayersResolver::class);
        $might = fn (string $id): ?int => $layers->of($board, $board->findCard($id) ?? throw new \LogicException());
        $away = $might('p0:away');
        self::assertNotNull($away);
        self::assertSame($away + 1, $might('p0:tank'), 'rule 477.2.a : +1 [M] à une unité à [Tank] ici');
        self::assertSame($away + 1, $might('p1:tank'), 'rule 190.6 : des deux côtés');
        self::assertSame(3, $might('p0:plain'), 'rule 815 : sans [Tank], rien');
    }

    /** @return list<string> */
    private function heard(Boardgame $board): array
    {
        return array_column($this->service(RiftboundTriggerDetector::class)->detect($board), 'cardId');
    }

    private function board(string $battlefield): Boardgame
    {
        $board = Boardgame::newDuel('m-201', 'Alice', 'Bo', rngSeed: 201, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', $battlefield, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function costs(): CostResolver
    {
        return $this->service(CostResolver::class);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::MYSTIC_VORTEX) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
