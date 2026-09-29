<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Attach;
use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCostComponent;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\LimitedPlayCost;
use App\Plugin\Riftbound\Game\Play\PlayPermissions;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\TurnLedger;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivationCostChoice;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPaymentAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-165 — SFD, rangs 36 à 59** : chaque texte par la forme qu'il ouvre, jamais par un cas écrit
 * pour lui.
 */
final class SpiritforgedRanksThirtySixToFiftyNineTest extends KernelTestCase
{
    private const LONELY_PORO = 'sfd-036-221';

    private const UNSUNG_HERO = 'sfd-167-221';

    private const LEGION_QUARTERMASTER = 'sfd-044-221';

    private const RUMBLE = 'sfd-026-221';

    private const ROYAL_ENTOURAGE = 'sfd-039-221';

    private const NOT_SO_FAST = 'sfd-045-221';

    private const APHELIOS = 'sfd-049-221';

    private const AZIR = 'sfd-050-221';

    private const JAX = 'sfd-054-221';

    private const SVELLSONGUR = 'sfd-059-221';

    /** `Blind Monk` — une légende. */
    private const LEGEND = 'ogn-257-298';

    /** `B.F. Sword` — un Equipment, donc un gear. */
    private const EQUIPMENT = 'sfd-161-221';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 808.1.d.3 / 740.2.a — la solitude est NOTÉE à la mort, et la condition lit la note. */
    public function test_lonely_poro_draws_only_if_it_died_alone(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $poro = new CardInstance('p0:poro', self::LONELY_PORO, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($poro);
        $board->player(0)->base->add(new CardInstance('p0:elsewhere', self::VANILLA, 0, 0, ZoneId::Base));
        $board->battlefieldAt(0)->units->add(new CardInstance('p1:enemy', self::VANILLA, 1, 1, ZoneId::Battlefield));

        $alone = $this->announcedDeath($board, $poro);
        self::assertTrue($alone->flag(EventFact::Alone), 'rule 740.2.a : l’ennemi et l’unité à la Base ne comptent pas');
        self::assertSame(2, $alone->count(EventFact::Might), 'rule 710');

        $effect = $this->compiler()->compileAbility(self::LONELY_PORO, 0)->effect;
        self::assertNotNull($effect);

        $this->executor()->execute($board, 0, $effect, facts: $alone, sourceInstanceId: 'p0:poro');
        self::assertSame(1, $board->player(0)->hand->count(), 'rule 808.1.d.3 : la note dit « seul »');

        $board->battlefieldAt(0)->units->add(new CardInstance('p0:friend', self::VANILLA, 0, 0, ZoneId::Battlefield));
        $crowded = $this->announcedDeath($board, $poro);
        self::assertNull($crowded->flag(EventFact::Alone));

        $this->executor()->execute($board, 0, $effect, facts: $crowded, sourceInstanceId: 'p0:poro');
        self::assertSame(1, $board->player(0)->hand->count(), 'rule 740.2.a : une autre unité amie là');
    }

    /** 808.1.d.3 / 707 / 710 — « *If I was [Mighty]* » : la Might COURANTE notée, pas l'imprimée. */
    public function test_unsung_hero_reads_the_might_it_had_when_it_died(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $hero = new CardInstance('p0:hero', self::UNSUNG_HERO, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($hero);
        $effect = $this->compiler()->compileAbility(self::UNSUNG_HERO, 0)->effect;
        self::assertNotNull($effect);

        $this->executor()->execute($board, 0, $effect, facts: $this->announcedDeath($board, $hero), sourceInstanceId: 'p0:hero');
        self::assertSame(0, $board->player(0)->hand->count(), 'rule 707 : 2 [M] n’est pas Mighty');

        $mighty = EventFacts::none()->with(EventFact::Might, 5);
        $this->executor()->execute($board, 0, $effect, facts: $mighty, sourceInstanceId: 'p0:hero');
        self::assertSame(2, $board->player(0)->hand->count(), 'rule 708 : 5 ou plus');
    }

    /** 356.2.a.1 / 203.3 / 124 — un coût OBLIGATOIRE qui renvoie un gear ami à la main de son propriétaire. */
    public function test_legion_quartermaster_returns_a_friendly_gear_to_enter(): void
    {
        $this->skipWithoutArtifacts();

        $cost = $this->compiler()->cardAdditionalCostOf(self::LEGION_QUARTERMASTER);
        self::assertNotNull($cost);
        self::assertFalse($cost->optional, 'rule 356.2.a.1');
        self::assertSame(ActivationCostComponent::Return, $cost->costs->componentDueAt(1));
        self::assertSame(['return:1'], $cost->costs->paidWith());

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:qm', self::LEGION_QUARTERMASTER, 0, 0, ZoneId::Hand));
        $board->player(0)->setEnergy(3);
        $board->player(1)->base->add(new CardInstance('p1:sword', self::EQUIPMENT, 1, 1, ZoneId::Base));
        self::assertFalse($this->isOffered($board, 'p0:qm'), 'rule 203.3 : aucun gear AMI');

        $board->player(0)->base->add(new CardInstance('p0:sword', self::EQUIPMENT, 0, 0, ZoneId::Base));
        self::assertTrue($this->isOffered($board, 'p0:qm'));

        $this->action()->play($board, 0, 'p0:qm', $this->base($board), 'base');
        $outstanding = $this->costChoice()->outstanding($board);
        self::assertNotNull($outstanding, 'rule 357.2');
        self::assertSame(['p0:sword'], array_column($outstanding['actions'], 'instanceId'));

        $this->action()->chooseDiscard($board, 0, $outstanding['actions'][0]['id']);
        self::assertNotNull($board->player(0)->hand->find('p0:sword'), 'rule 124 : dans la main de son propriétaire');

        $this->payment()->completeActivationCost($board);
        self::assertNotNull($board->player(0)->base->find('p0:qm'), 'rule 359.2.c');
    }

    /** 808.1.d.3 — la Might de l'unité recyclée se note ; le Mech à jouer DANS le `then` reste refusé. */
    public function test_rumble_descends_to_its_second_designation(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::RUMBLE);
        self::assertFalse($compilation->isExecutable);
        self::assertSame('cost_gated:resolution:then:play', $compilation->detail, 'écart nommé');
    }

    /** 355.9.a.4 / 414 / 415 — « *ready or exhaust a legend* » : les DEUX modes visent n'importe quelle légende. */
    public function test_royal_entourage_readies_or_exhausts_any_legend(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:legend', self::LEGEND, 0, 0, ZoneId::LegendZone));
        $theirs = new CardInstance('p1:legend', self::LEGEND, 1, 1, ZoneId::LegendZone);
        $board->player(1)->legendZone->add($theirs);

        foreach ([0 => false, 1 => true] as $mode => $exhausted) {
            $effect = $this->compiler()->compileAbility(self::ROYAL_ENTOURAGE, 0, choices: ['mode:0' => $mode])->effect;
            self::assertNotNull($effect, 'mode ' . $mode);
            $requirement = $effect->steps[0]->requirement;
            self::assertNotNull($requirement, 'rule 355.10.a : la Legend Zone est publique, la légende est ciblée');
            self::assertSame(
                ['p0:legend', 'p1:legend'],
                array_column($this->view()->legalFor($board, 0, $requirement), 'instanceId'),
                'rule 355.9.a.4 : la sienne ou celle d’en face',
            );

            $theirs->setExhausted(!$exhausted);
            $this->executor()->execute($board, 0, $effect, [0 => 'p1:legend']);
            self::assertSame($exhausted, $theirs->isExhausted(), $exhausted ? 'rule 414' : 'rule 415');
        }
    }

    /** 425 / 355.9.a.2 / 383.4.b.3 — un sort OU une capacité ennemi qui a choisi un objet ami. */
    public function test_not_so_fast_counters_an_enemy_spell_or_ability_that_chose_a_friendly_object(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->base->add(new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:unit', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(1)->base->add(new CardInstance('p1:source', self::VANILLA, 1, 1, ZoneId::Base));
        $this->onChain($board, 'p1:spell-mine', ChainItemKind::Spell, 'p0:unit');
        $this->onChain($board, 'p1:spell-theirs', ChainItemKind::Spell, 'p1:unit');
        $this->onChain($board, 'p1:source', ChainItemKind::Ability, 'p0:unit');

        $effect = $this->compiler()->compile(self::NOT_SO_FAST)->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->includesAbilities, 'rule 355.9.a.2');
        self::assertSame(
            ['p1:spell-mine', 'p1:source'],
            array_column($this->view()->legalFor($board, 0, $requirement, 'p0:nsf'), 'instanceId'),
            'rule 383.4.b.3 : seuls ceux qui ont CHOISI un objet ami',
        );

        $this->executor()->execute($board, 0, $effect, [0 => 'p1:source'], sourceInstanceId: 'p0:nsf');
        self::assertCount(2, $board->chain()->items(), 'rule 425.1.a : la capacité quitte la Chain');
        self::assertNotNull($board->player(1)->base->find('p1:source'), 'rule 425.1.a.1 : sa source ne bouge pas');
    }

    /** 434 / 818.2.a — « *When you attach an Equipment to me* » : le porteur entend le fait `attach`. */
    public function test_aphelios_hears_an_equipment_attached_to_it_and_nothing_else(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $aphelios = new CardInstance('p0:aphelios', self::APHELIOS, 0, 0, ZoneId::Base);
        $other = new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Base);
        $sword = new CardInstance('p0:sword', self::EQUIPMENT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($aphelios);
        $board->player(0)->base->add($other);
        $board->player(0)->base->add($sword);
        $board->drainEvents();

        $this->attach()->perform($board, 0, $sword, $other);
        $none = $this->detector()->detect($board);
        self::assertCount(0, $none, 'rule 383.4.a : pas « to me »');

        $this->attach()->perform($board, 0, $sword, $aphelios);
        $fired = $this->detector()->detect($board);
        self::assertCount(1, $fired, 'rule 434 / 818.2.a');
        self::assertSame(self::APHELIOS, $fired[0]['cardId']);

        $modes = $this->compiler()->compileAbility(self::APHELIOS, 0)->mode;
        self::assertNotNull($modes, 'rule 355.3 : trois branches, une par tour');
    }

    /** 420.1 / 377.2.b / 818.3 — l'échange, puis un de SES Equipment, une fois par tour. */
    public function test_azir_swaps_takes_one_of_its_equipment_and_is_used_once_per_turn(): void
    {
        $this->skipWithoutArtifacts();

        $steps = $this->compiler()->compileAbility(self::AZIR, 0)->effect->steps ?? [];
        self::assertCount(2, $steps);
        self::assertTrue($steps[0]->exchangesWithSource, 'rule 420.1 : deux Moves');
        self::assertSame(0, $steps[1]->requirement?->attachedToStep, 'rule 818.3 : un de SES Equipment');
        self::assertSame(1, $steps[1]->requirement->maximum, 'rule 355.13 : « you may »');
        self::assertTrue($steps[1]->attachesChosen, 'rule 434 : à moi');

        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($unit);
        $sword = new CardInstance('p0:sword', self::EQUIPMENT, 0, 0, ZoneId::Battlefield);
        $board->battlefieldAt(0)->units->add($sword);
        $sword->attachTo('p0:unit');
        $board->player(0)->base->add(new CardInstance('p0:loose', self::EQUIPMENT, 0, 0, ZoneId::Base));
        self::assertSame(
            ['p0:sword'],
            array_column($this->view()->legalFor($board, 0, $steps[1]->requirement, chosen: [0 => 'p0:unit']), 'instanceId'),
            'rule 718 : attaché à l’unité choisie',
        );

        $azir = new CardInstance('p0:azir', self::AZIR, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($azir);
        self::assertTrue(ActivationRestriction::OncePerTurn->satisfiedBy($board, $azir, 0));
        $board->turnLedger()->recordAbilityUse('p0:azir', 0);
        self::assertFalse(ActivationRestriction::OncePerTurn->satisfiedBy($board, $azir, 0), 'rule 377.2.b');

        $read = TurnLedger::fromArray(json_decode((string) json_encode($board->turnLedger()), true));
        self::assertTrue($read->abilityUsed('p0:azir', 0), 'schéma 1.69');
        $board->turnLedger()->clear();
        self::assertTrue(ActivationRestriction::OncePerTurn->satisfiedBy($board, $azir, 0), 'le tour suivant');
    }

    /** 819 / 366.2.a — `[Quick-Draw]` accordé aux Equipment EN MAIN : `[Reaction]` et l'attache à la pose. */
    public function test_jax_grants_quick_draw_to_equipment_in_hand(): void
    {
        $this->skipWithoutArtifacts();

        $board = $this->board();
        $board->player(0)->hand->add(new CardInstance('p0:in-hand', self::EQUIPMENT, 0, 0, ZoneId::Hand));
        $board->player(0)->hand->add(new CardInstance('p0:unit-in-hand', self::VANILLA, 0, 0, ZoneId::Hand));
        self::assertFalse($this->permissions()->grantsQuickDraw($board, 0, 'p0:in-hand'), 'sans Jax, rien');

        $board->player(0)->base->add(new CardInstance('p0:jax', self::JAX, 0, 0, ZoneId::Base));
        self::assertTrue($this->permissions()->grantsQuickDraw($board, 0, 'p0:in-hand'), 'rule 819.1.b');
        self::assertFalse($this->permissions()->grantsQuickDraw($board, 0, 'p0:unit-in-hand'), 'rule 133.8.a : un Equipment');
        self::assertFalse($this->permissions()->grantsQuickDraw($board, 1, 'p0:in-hand'), 'rule 740.1.a : SA main');

        $played = new CardInstance('p0:played', self::EQUIPMENT, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($played);
        $board->drainEvents();
        $board->emit(new EmittedEvent(GameEvent::CardPlayed, 0, 'p0:played', playedFrom: ZoneId::Hand));
        self::assertSame([self::EQUIPMENT], array_column($this->detector()->detect($board), 'cardId'), 'rule 819.1.d');
    }

    /** ⚖️ n°2, option B — la copie du texte du porteur garde un refus nommé (écart écrit). */
    public function test_svellsongur_keeps_its_named_refusal(): void
    {
        $this->skipWithoutArtifacts();

        self::assertSame('copy_text:effect_text', $this->compiler()->compile(self::SVELLSONGUR)->detail);
    }

    /** 808.1.d.3 — la Might notée voyage sur l'item et devient la remise du jeu en résolution. */
    public function test_a_noted_might_travels_on_the_item_and_becomes_the_reduction(): void
    {
        $item = new ChainItem('p0:rumble', 0, ChainItemKind::Ability, sourceAbilityIndex: 1);
        $item->recordNotedMight(0, 4);
        $read = ChainItem::fromArray(json_decode((string) json_encode($item), true));
        self::assertSame(4, $read->notedMight(0), 'schéma 1.69');
        self::assertNull($read->notedMight(1));

        $terms = new LimitedPlayCost(reductionNotedAt: 0);
        self::assertSame(4, $terms->withNotedMight($read->notedMight(0))->reduction, 'rule 356.4.a');
        self::assertSame(0, $terms->withNotedMight(null)->reduction, 'rule 359.3.e.6 : rien de noté');
        self::assertSame(0, $terms->withNotedMight(-2)->reduction, 'rule 356.4 : un montant');
    }

    private function onChain(Boardgame $board, string $instanceId, ChainItemKind $kind, string $chose): void
    {
        if ($kind === ChainItemKind::Spell) {
            $board->chain()->zone->add(new CardInstance($instanceId, self::NOT_SO_FAST, 1, 1, ZoneId::Chain));
        }

        $item = new ChainItem(
            $instanceId,
            1,
            $kind,
            choices: [ChainItem::TARGET_CHOICE_PREFIX . ':0' => $chose],
            sourceAbilityIndex: $kind === ChainItemKind::Ability ? 0 : null,
            origin: $kind === ChainItemKind::Spell ? ZoneId::Hand : null,
        );
        $item->finalize();
        $board->pushChainItem($item);
    }

    private function announcedDeath(Boardgame $board, CardInstance $card): EventFacts
    {
        $board->drainEvents();
        $this->kill()->announce($board, $card);

        foreach ($board->drainEvents() as $event) {
            if ($event->event === GameEvent::PermanentKilled) {
                return $event->facts;
            }
        }

        self::fail('rule 808.1.d.2 : la mort est annoncée');
    }

    private function isOffered(Boardgame $board, string $instanceId): bool
    {
        foreach ($this->seatOffer()->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return true;
            }
        }

        return false;
    }

    /** @return array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} */
    private function base(Boardgame $board): array
    {
        /** @var array{runes: list<array<string, mixed>>, floating: list<array<string, mixed>>, adds: list<array<string, mixed>>} $base */
        $base = $this->seatOffer()->of($board, 0)['base'];

        return $base;
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-165', 'Alice', 'Bo', rngSeed: 165, firstPlayerIndex: 0);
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

    private function attach(): Attach
    {
        $service = static::getContainer()->get(Attach::class);
        \assert($service instanceof Attach);

        return $service;
    }

    private function detector(): RiftboundTriggerDetector
    {
        $service = static::getContainer()->get(RiftboundTriggerDetector::class);
        \assert($service instanceof RiftboundTriggerDetector);

        return $service;
    }

    private function permissions(): PlayPermissions
    {
        $service = static::getContainer()->get(PlayPermissions::class);
        \assert($service instanceof PlayPermissions);

        return $service;
    }

    private function kill(): Kill
    {
        $service = static::getContainer()->get(Kill::class);
        \assert($service instanceof Kill);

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

    private function action(): RiftboundPlayCardAction
    {
        $service = static::getContainer()->get(RiftboundPlayCardAction::class);
        \assert($service instanceof RiftboundPlayCardAction);

        return $service;
    }

    private function costChoice(): RiftboundActivationCostChoice
    {
        $service = static::getContainer()->get(RiftboundActivationCostChoice::class);
        \assert($service instanceof RiftboundActivationCostChoice);

        return $service;
    }

    private function payment(): RiftboundPaymentAction
    {
        $service = static::getContainer()->get(RiftboundPaymentAction::class);
        \assert($service instanceof RiftboundPaymentAction);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        $reader = static::getContainer()->get(RiftboundCardAstReader::class);
        \assert($reader instanceof RiftboundCardAstReader);

        if ($reader->read(self::LONELY_PORO) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
