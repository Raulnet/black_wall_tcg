<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\ScoreHolds;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\CostResolver;
use App\Plugin\Riftbound\Game\Play\PlayCard;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-166 — SFD, rangs 60 à 84** : chaque texte par la forme qu'il ouvre, jamais par un cas écrit
 * pour lui.
 */
final class SpiritforgedRanksSixtyToEightyFourTest extends KernelTestCase
{
    private const BUBBLE_BOT = 'sfd-062-221';

    private const FROSTCOAT_CUB = 'sfd-067-221';

    private const GEARHEAD = 'sfd-068-221';

    private const PICKPOCKET = 'sfd-074-221';

    private const TIANNA = 'sfd-060-221';

    private const RUMBLE = 'sfd-026-221';

    private const JAYCE = 'sfd-084-221';

    private const TEMPORAL_PORTAL = 'sfd-078-221';

    private const BARD = 'sfd-079-221';

    /** `Charm` — un sort à [1] et [1 Calm], sans `[Repeat]`. */
    private const CHARM = 'ogn-043-298';

    /** `Poro Snax` — un gear à [1] et [1 Calm]. */
    private const PORO_SNAX = 'sfd-046-221';

    /** `Mega-Mech` — un Mech sans texte, [7] et 8 [M]. */
    private const MEGA_MECH = 'ogn-088-298';

    /** `Doran's Ring` — un Equipment à [1] et +1 [M]. */
    private const RING = 'sfd-124-221';

    /** `B.F. Sword` — un Equipment à [4] et +3 [M]. */
    private const SWORD = 'sfd-161-221';

    /** Le Gold gear token de SFD (187.5). */
    private const GOLD = 'sfd-t03';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** Frostcoat Cub et Bubble Bot sont entrés par la task-164 : constaté, rien d'écrit. */
    public function test_frostcoat_cub_and_bubble_bot_entered_before_this_task(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FROSTCOAT_CUB)->isExecutable, 'rule 356.4.f.1');
        self::assertTrue($this->compiler()->compile(self::BUBBLE_BOT)->isExecutable, 'rule 355.9.b');
    }

    /** 206 / 185.3.a.1 — « *a gear with Energy cost no more than [1]* » : l'imprimé, et un token vaut 0. */
    public function test_pickpocket_kills_a_gear_bounded_by_its_printed_cost_then_plays_a_gold(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:pickpocket', self::PICKPOCKET, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:ring', self::RING, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:sword', self::SWORD, 1, 1, ZoneId::Base));
        $gold = new CardInstance('p1:gold', self::GOLD, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($gold);

        $effect = $this->compiler()->compileAbility(self::PICKPOCKET, 0)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement, 'rule 355.12 : le coût désigne');
        self::assertSame(1, $requirement->costBound?->maxEnergy, 'rule 206');

        $legal = array_column($this->view()->legalFor($board, 0, $requirement, 'p0:pickpocket'), 'instanceId');
        sort($legal);
        self::assertSame(['p1:gold', 'p1:ring'], $legal, 'rule 185.3.a.1 : le token vaut 0 ; l’épée coûte 4');

        $board->pushChainItem(new ChainItem('p0:pickpocket', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));
        $this->playCard()->resolveTopItem($board, $effect, [0 => 'p1:ring']);
        self::assertNotNull($board->suspendedResolution(), 'rule 383.3.a.3 : « you may »');

        $this->playCard()->acceptResolutionCost($board, 0, $effect, [0 => 'p1:ring'], null);
        self::assertNull($board->player(1)->base->find('p1:ring'), 'rule 428');

        $golds = array_values(array_filter(
            $board->player(0)->base->cards(),
            static fn (CardInstance $card): bool => $card->isToken,
        ));
        self::assertCount(1, $golds, 'rule 187.5 : un Gold, pour le contrôleur');
        self::assertTrue($golds[0]->isExhausted(), 'rule 184.1');
    }

    /** 137.1 / 477.3.d — chaque Equipment attaché donne DEUX fois son Might Bonus imprimé. */
    public function test_gearhead_doubles_the_might_bonus_of_each_attached_equipment(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $gearhead = new CardInstance('p0:gearhead', self::GEARHEAD, 0, 0, ZoneId::Base);
        $other = new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($gearhead);
        $board->player(0)->base->add($other);
        $bare = $this->might()->of($board, $gearhead);
        self::assertNotNull($bare);

        foreach (['p0:ring' => self::RING, 'p0:sword' => self::SWORD] as $instanceId => $cardId) {
            $equipment = new CardInstance($instanceId, $cardId, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($equipment);
            $equipment->attachTo('p0:gearhead');
        }

        self::assertSame($bare + 2 * (1 + 3), $this->might()->of($board, $gearhead), 'rule 137.1 : le bonus IMPRIMÉ, doublé');

        $loose = new CardInstance('p0:loose', self::RING, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($loose);
        $loose->attachTo('p0:other');
        self::assertSame(3 + 1, $this->might()->of($board, $other), 'rule 718.4 : sans Gearhead, le bonus tel quel');
    }

    /** 468 / 471.1 / 383.4.d.2.c — le Hold a lieu et crie, le point n'est pas gagné tant que Tianna est à un lieu. */
    public function test_tianna_denies_the_point_of_a_score_but_not_the_score(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $tianna = new CardInstance('p1:tianna', self::TIANNA, 1, 1, ZoneId::Battlefield);
        $board->battlefieldAt(1)->units->add($tianna);
        $board->battlefieldAt(0)->setController(0);
        $board->drainEvents();

        $this->scoreHolds()->forTurnPlayer($board);
        self::assertSame(0, $board->player(0)->points(), 'rule 471.1 : aucun Gain');
        self::assertTrue($board->hasScoredThisTurn(0), 'rule 470 : le Battlefield est scoré');
        self::assertContains(GameEvent::Held, array_map(static fn ($event) => $event->event, $board->drainEvents()), 'rule 383.4.d.2.c');

        // 363 — « *While I'm at a battlefield* » : à la Base, plus rien n'est interdit.
        $board->battlefieldAt(1)->units->remove('p1:tianna');
        $board->player(1)->base->add($tianna);
        $board->battlefieldAt(1)->setController(0);
        $this->scoreHolds()->forTurnPlayer($board);
        self::assertSame(1, $board->player(0)->points(), 'rule 469.2');
    }

    /** 355.5 / 419.3 / 808.1.d.3 — le Mech se désigne au rang d'avant la porte, puis se joue remisé de la Might notée. */
    public function test_rumble_designates_the_mech_before_its_gate_and_plays_it_reduced(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::RUMBLE, 1)->effect;
        self::assertNotNull($effect, 'écart n°1 de la task-165 levé');
        self::assertCount(2, $effect->steps);
        self::assertSame(\App\Plugin\Riftbound\Game\Play\TargetZone::Trash, $effect->steps[0]->requirement?->zone, 'rule 355.9.a');

        $board = $this->board();
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:rumble', self::RUMBLE, 0, 0, ZoneId::Battlefield));
        $board->battlefieldAt(0)->units->add(new CardInstance('p0:fodder', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $board->player(0)->trash->add(new CardInstance('p0:mech', self::MEGA_MECH, 0, 0, ZoneId::Trash));
        $board->player(0)->trash->add(new CardInstance('p0:not-a-mech', self::VANILLA, 0, 0, ZoneId::Trash));
        self::assertSame(['p0:mech'], array_column($this->view()->legalFor($board, 0, $effect->steps[0]->requirement, 'p0:rumble'), 'instanceId'), 'rule 150.2 : un Mech');

        $board->player(0)->setEnergy(4);
        $board->pushChainItem(new ChainItem('p0:rumble', 0, ChainItemKind::Ability, sourceAbilityIndex: 1));
        $this->playCard()->resolveTopItem($board, $effect, [0 => 'p0:mech', 1 => 'p0:fodder']);
        $this->playCard()->acceptResolutionCost($board, 0, $effect, [0 => 'p0:mech', 1 => 'p0:fodder'], null);
        self::assertNotNull($board->player(0)->mainDeck->find('p0:fodder'), 'rule 416.1 : recyclée');
        self::assertSame(ZoneId::Chain, $board->findCard('p0:mech')?->zone(), 'rule 419.3 / 337.2 : joué depuis le Trash, il résout au pas suivant');
        self::assertSame(0, $board->player(0)->energy(), 'rule 356.4.a : [7] moins la Might notée (3)');
    }

    /** 205 / 356.1.b.2 / 390.4 — « *If you do* », puis une permission du tour : l'Énergie ignorée, la Power due, une fois. */
    public function test_jayce_kills_a_friendly_gear_then_opens_an_energy_waiver_for_the_turn(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::JAYCE, 0)->effect;
        self::assertNotNull($effect);

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:jayce', self::JAYCE, 0, 0, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:ring', self::RING, 0, 0, ZoneId::Base));
        $snax = new CardInstance('p0:snax', self::PORO_SNAX, 0, 0, ZoneId::Hand);
        $sword = new CardInstance('p0:sword', self::SWORD, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($snax);
        $board->player(0)->hand->add($sword);

        $board->pushChainItem(new ChainItem('p0:jayce', 0, ChainItemKind::Ability, sourceAbilityIndex: 0));
        $this->playCard()->resolveTopItem($board, $effect, [0 => 'p0:ring']);
        $this->playCard()->acceptResolutionCost($board, 0, $effect, [0 => 'p0:ring'], null);
        self::assertNull($board->player(0)->base->find('p0:ring'), 'rule 428');
        self::assertCount(1, $board->delayedAbilities(), 'rule 390.4 : la fenêtre du tour');

        $printed = $this->costs()->totalFor($board, 0, new \App\Plugin\Riftbound\Game\Play\CardCost(4, 0), $sword, playedFrom: ZoneId::Hand);
        self::assertSame(0, $printed->energy, 'rule 356.1.b.2 : [4] ≤ [7], l’Énergie ignorée');
        $snaxCost = $this->costs()->totalFor($board, 0, new \App\Plugin\Riftbound\Game\Play\CardCost(1, 1, ['calm']), $snax, playedFrom: ZoneId::Hand);
        self::assertSame([0, 1], [$snaxCost->energy, $snaxCost->power], 'rule 356.1.b.2 : la Power reste due');
        $fromTrash = $this->costs()->totalFor($board, 0, new \App\Plugin\Riftbound\Game\Play\CardCost(4, 0), $sword, playedFrom: ZoneId::Trash);
        self::assertSame(4, $fromTrash->energy, 'rule 419.1.a : « from hand »');

        $this->costs()->consumeDelayedDiscounts($board, 0, $sword, ZoneId::Hand);
        self::assertCount(0, $board->delayedAbilities(), 'rule 390.4 : « a gear », une fois');
    }

    /** 820.1.c / 206 / 390.4 — ⚖️ n°1 en A : le prochain sort reçoit un `[Repeat]` à son coût imprimé, une fois. */
    public function test_temporal_portal_gives_the_next_spell_a_repeat_equal_to_its_cost(): void
    {
        $this->skipWithoutArtifacts();

        $delayed = $this->compiler()->compileAbility(self::TEMPORAL_PORTAL, 0)->effect?->steps[0]->effect;
        self::assertInstanceOf(\App\Plugin\Riftbound\Game\Effect\DelayedInstruction::class, $delayed);
        self::assertTrue($delayed->grantsRepeatAtItsCost, 'rule 820.1.c');

        $board = $this->board();
        $charm = new CardInstance('p0:charm', self::CHARM, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($charm);
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Hand);
        $board->player(0)->hand->add($unit);
        $without = $this->costs()->grantedRepeatCost($board, 0, $charm);
        self::assertNull($without, 'sans la fenêtre, rien');

        $board->addDelayedAbility(
            0,
            new \App\Plugin\Riftbound\Game\Effect\EffectAddress(self::TEMPORAL_PORTAL, abilityIndex: 0),
            0,
            $delayed->window,
            $delayed->quantifier,
        );
        $granted = $this->costs()->grantedRepeatCost($board, 0, $charm);
        self::assertNotNull($granted);
        self::assertSame([1, 1], [$granted->energy, $granted->power], 'rule 206 : le coût IMPRIMÉ');
        self::assertNull($this->costs()->grantedRepeatCost($board, 0, $unit), 'rule 390.4 : « spell »');
        self::assertNull($this->costs()->grantedRepeatCost($board, 1, $charm), 'rule 740.1.a : « you »');

        $this->costs()->consumeDelayedDiscounts($board, 0, $charm, ZoneId::Hand);
        self::assertSame([], $board->delayedAbilities(), 'rule 390.4 : « the next spell »');
    }

    /** 103.1 / 414.4 — « *exhaust your legend* » se lit ; la destination « *an open battlefield* » garde son refus. */
    public function test_bard_reads_its_legend_cost_and_keeps_a_named_refusal_on_its_destination(): void
    {
        $this->skipWithoutArtifacts();

        $cost = $this->compiler()->cardAdditionalCostOf(self::BARD);
        self::assertNotNull($cost, 'rule 103.1 : « your legend » est LA légende');
        self::assertTrue($cost->optional, 'rule 356.2.b.1');
        self::assertSame(['legend'], $cost->costs->exhaust?->requirement->cardTypeIds, 'rule 414.4');
        self::assertSame('move:to:battlefield:filter:is_open', $this->compiler()->compile(self::BARD)->detail, 'écart nommé');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-166', 'Alice', 'Bo', rngSeed: 166, firstPlayerIndex: 0);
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

    private function scoreHolds(): ScoreHolds
    {
        $service = static::getContainer()->get(ScoreHolds::class);
        \assert($service instanceof ScoreHolds);

        return $service;
    }

    private function might(): UnitMight
    {
        $service = static::getContainer()->get(UnitMight::class);
        \assert($service instanceof UnitMight);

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

    private function view(): RiftboundTargetView
    {
        $service = static::getContainer()->get(RiftboundTargetView::class);
        \assert($service instanceof RiftboundTargetView);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::PICKPOCKET) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
