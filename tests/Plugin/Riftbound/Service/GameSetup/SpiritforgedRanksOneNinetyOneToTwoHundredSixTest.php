<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Kill;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Chain\ChainItemStatus;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Damage\BonusDamage;
use App\Plugin\Riftbound\Game\Damage\DamagePrevention;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\DelayedInstruction;
use App\Plugin\Riftbound\Game\Effect\DesignationInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Trigger\EmittedEvent;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;
use App\Plugin\Riftbound\Game\Trigger\EventIdentity;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPlayCardAction;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-170 — SFD, rangs 191 à 206** (et le reliquat de la 167, `The Zero Drive` et `Sivir,
 * Ambitious`) : chaque texte par la forme qu'il ouvre, jamais par un cas écrit pour lui.
 */
final class SpiritforgedRanksOneNinetyOneToTwoHundredSixTest extends KernelTestCase
{
    private const RABADON = 'sfd-191-221';

    private const SHURELYA = 'sfd-192-221';

    private const GRANDMASTER = 'sfd-193-221';

    private const BLADE_DANCER = 'sfd-195-221';

    private const EMPEROR = 'sfd-197-221';

    private const ARISE = 'sfd-198-221';

    private const PRODIGAL = 'sfd-199-221';

    private const CHEM_BARONESS = 'sfd-201-221';

    private const COUNTER_STRIKE = 'sfd-194-221';

    private const RIPOSTE = 'sfd-206-221';

    private const ZERO_DRIVE = 'sfd-090-221';

    private const SIVIR = 'sfd-120-221';

    /** `Shipyard Skulker` — une unité sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /** 712 / 713 / 718.3 — « *Your spells and abilities deal 3 Bonus Damage* », sous attachement seulement. */
    public function test_rabadons_deathcrown_adds_three_bonus_damage_while_attached(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->effectTextIsHonoured(self::RABADON), 'rule 718.3 : son [Equip] est offert');

        $board = $this->board();
        $bearer = new CardInstance('p0:bearer', self::VANILLA, 0, 0, ZoneId::Base);
        $crown = new CardInstance('p0:crown', self::RABADON, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($bearer);
        $board->player(0)->base->add($crown);
        $enemy = new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($enemy);

        self::assertSame(0, $this->bonus()->forDeal($board, 0, null, $enemy), 'rule 136.2.b : détaché, la section dort');

        $crown->attachTo('p0:bearer');
        self::assertSame(3, $this->bonus()->forDeal($board, 0, null, $enemy), 'rule 713 : « your » spells and abilities');
        self::assertSame(0, $this->bonus()->forDeal($board, 1, null, $bearer), 'rule 740.1.a : pas ceux de l’adversaire');
    }

    /** 810 / 359.3.f.1 / 435.4 — « *Your units here have [Ganking]* » : la Location du porteur. */
    public function test_shurelyas_requiem_grants_ganking_to_your_units_at_the_bearers_location(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->effectTextIsHonoured(self::SHURELYA), 'rule 718.3 : son [Equip] est offert');

        $board = $this->board();
        $bearer = new CardInstance('p0:bearer', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $other = new CardInstance('p0:other', self::VANILLA, 0, 0, ZoneId::Battlefield);
        $requiem = new CardInstance('p0:requiem', self::SHURELYA, 0, 0, ZoneId::Battlefield);
        $home = new CardInstance('p0:home', self::VANILLA, 0, 0, ZoneId::Base);
        $enemy = new CardInstance('p1:there', self::VANILLA, 1, 1, ZoneId::Battlefield);
        foreach ([$bearer, $other, $requiem, $enemy] as $card) {
            $board->battlefieldAt(0)->units->add($card);
        }
        $board->player(0)->base->add($home);

        self::assertFalse($this->keywords()->has($board, $other, MoveKeyword::Ganking), 'rule 136.2.b : détaché, rien');

        $requiem->attachTo('p0:bearer');
        self::assertTrue($this->keywords()->has($board, $bearer, MoveKeyword::Ganking), 'rule 810 : le porteur est « here »');
        self::assertTrue($this->keywords()->has($board, $other, MoveKeyword::Ganking), 'rule 359.3.f.1 : « your units here »');
        self::assertFalse($this->keywords()->has($board, $home, MoveKeyword::Ganking), 'rule 141.1.a.1 : pas en Base');
        self::assertFalse($this->keywords()->has($board, $enemy, MoveKeyword::Ganking), 'rule 740.1.a : pas l’ennemie');
    }

    /** 435 / 435.1.f / 718.1 — deux activées, la même attache, un état d'Attachement opposé. */
    public function test_grandmaster_at_arms_attaches_a_detached_then_an_attached_equipment(): void
    {
        $this->skipWithoutArtifacts();

        $activations = $this->compiler()->activations(self::GRANDMASTER, 'p0:legend');
        self::assertCount(2, $activations, 'rule 174.8 : deux activées de Legend');

        foreach ([TargetState::Detached, TargetState::Attached] as $index => $state) {
            $effect = $activations[$index]->effect;
            self::assertNotNull($effect);
            self::assertInstanceOf(DesignationInstruction::class, $effect->steps[0]->effect, 'rule 434.3 : l’unité est désignée');
            self::assertSame(ExecutableEffect::Attach, $effect->steps[1]->effect);
            self::assertSame($state, $effect->steps[1]->requirement?->state, 'rule 718.1');
            self::assertSame(0, $effect->steps[1]->attachesToStep);
        }

        $board = $this->board();
        $first = new CardInstance('p0:first', self::VANILLA, 0, 0, ZoneId::Base);
        $second = new CardInstance('p0:second', self::VANILLA, 0, 0, ZoneId::Base);
        $crown = new CardInstance('p0:crown', self::RABADON, 0, 0, ZoneId::Base);
        foreach ([$first, $second, $crown] as $card) {
            $board->player(0)->base->add($card);
        }

        $attach = $activations[0]->effect;
        self::assertNotNull($attach);
        $this->executor()->execute($board, 0, $attach, [0 => 'p0:first', 1 => 'p0:crown'], sourceInstanceId: 'p0:legend');
        self::assertSame('p0:first', $crown->attachedToInstanceId(), 'rule 434.1.a.1');

        $move = $activations[1]->effect;
        self::assertNotNull($move);
        $this->executor()->execute($board, 0, $move, [0 => 'p0:second', 1 => 'p0:crown'], sourceInstanceId: 'p0:legend');
        self::assertSame('p0:second', $crown->attachedToInstanceId(), 'rule 434.1.f : détachée du premier');
    }

    /** 377.2.b / 420.4.b — « *Use only if you've played an Equipment this turn* » : la finalisation compte. */
    public function test_emperor_of_the_sands_is_used_only_after_an_equipment_was_played(): void
    {
        $this->skipWithoutArtifacts();

        $activation = $this->compiler()->activations(self::EMPEROR, 'p0:legend')[0];
        self::assertSame(ActivationRestriction::TurnHistory, $activation->restriction, 'rule 383.1.b');

        $board = $this->board();
        $legend = new CardInstance('p0:legend', self::EMPEROR, 0, 0, ZoneId::LegendZone);
        $board->player(0)->legendZone->add($legend);
        $crown = new CardInstance('p0:crown', self::RABADON, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($crown);
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:unit'));
        self::assertFalse($activation->restrictionIsMet($board, $legend), 'rule 419.4.b : une unité n’est pas un Equipment');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 1, 'p0:crown'));
        self::assertFalse($activation->restrictionIsMet($board, $legend), '« you’ve played » : le siège du fait');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::CardFinalized, 0, 'p0:crown'));
        self::assertTrue($activation->restrictionIsMet($board, $legend), 'rule 419.4.b');
    }

    /** 440 / 359.3.f.4 / 355.10.d — un token par Equipment contrôlé, puis deux d'entre eux préparés. */
    public function test_arise_plays_a_sand_soldier_per_equipment_then_readies_two_of_them(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::ARISE)->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::CreateObject, $effect->steps[0]->effect);
        self::assertNotNull($effect->steps[0]->derivedAmount, 'rule 359.3.f.4 : le compte se lit à l’exécution');
        self::assertSame([0, 2], [$effect->steps[1]->boundToStep, $effect->steps[1]->atMostOfBound], '« two of them »');

        $board = $this->board();
        foreach (['p0:a', 'p0:b', 'p0:c'] as $id) {
            $board->player(0)->base->add(new CardInstance($id, self::RABADON, 0, 0, ZoneId::Base));
        }
        $board->player(1)->base->add(new CardInstance('p1:eq', self::RABADON, 1, 1, ZoneId::Base));

        self::assertSame(0, $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:arise'), 'rule 439.2.b.1 : la case est une question');
        $this->executor()->createTokenAtChosenLocation($board, 0, $effect, 0, PlayLocation::base());

        $soldiers = array_values(array_filter($board->player(0)->base->cards(), static fn (CardInstance $card): bool => $card->isToken));
        self::assertCount(3, $soldiers, 'rule 439 : un par Equipment que tu contrôles, pas celui d’en face');

        $this->executor()->execute($board, 0, $effect, [0 => array_map(static fn (CardInstance $card): string => $card->instanceId, $soldiers)], fromStep: 1, sourceInstanceId: 'p0:arise');
        $ready = array_filter($soldiers, static fn (CardInstance $card): bool => !$card->isExhausted());
        self::assertCount(2, $ready, '« ready two of them »');
    }

    /** 355.6 / 377.2.b — deux ciblages d'unités ou de gear ennemis, par des sorts ou des capacités d'unités. */
    public function test_prodigal_explorer_counts_two_enemy_choices_by_spells_or_unit_abilities(): void
    {
        $this->skipWithoutArtifacts();

        $activation = $this->compiler()->activations(self::PRODIGAL, 'p0:legend')[0];
        self::assertTrue($activation->isReaction, 'rule 813');

        $board = $this->board();
        $legend = new CardInstance('p0:legend', self::PRODIGAL, 0, 0, ZoneId::LegendZone);
        $board->player(0)->legendZone->add($legend);
        $board->player(1)->base->add(new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Base));
        $board->player(0)->base->add(new CardInstance('p0:a', self::VANILLA, 0, 0, ZoneId::Base));
        $spell = EventFacts::none()->with(EventFact::CauseKind, ChainItemKind::Spell->value);
        $gear = EventFacts::none()->with(EventFact::CauseKind, ChainItemKind::Ability->value);

        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 0, 'p1:a', facts: $spell));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 0, 'p0:a', facts: $spell));
        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 0, 'p1:a', facts: $gear));
        self::assertFalse($activation->restrictionIsMet($board, $legend), 'une amie ne compte pas ; une capacité de gear non plus');

        $board->turnLedger()->append(new EmittedEvent(GameEvent::Chosen, 0, 'p1:a', facts: $gear->with(EventFact::CauseUnit, true)));
        self::assertTrue($activation->restrictionIsMet($board, $legend), 'rule 355.6 : deux ciblages, la même unité deux fois');
    }

    /** 363 / 430 / 194.3.a — « *your Gold [Add] an additional [1]* » près du Victory Score. */
    public function test_chem_baroness_makes_your_gold_add_one_more_energy_near_victory(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::CHEM_BARONESS)->isExecutable, 'rule 103 : « you or an ally » en Duel');

        $gold = $this->service(RiftboundTokenIdentity::class)->cardIdFor('Gold', ['gear'], null);
        self::assertNotNull($gold);
        $add = $this->compiler()->activations($gold, 'p0:gold')[0]->effect;
        self::assertNotNull($add);

        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:legend', self::CHEM_BARONESS, 0, 0, ZoneId::LegendZone));
        $board->player(0)->base->add(new CardInstance('p0:gold', $gold, 0, 0, ZoneId::Base, isToken: true));

        $this->executor()->execute($board, 0, $add, [], sourceInstanceId: 'p0:gold');
        self::assertSame(0, $board->player(0)->energy(), 'rule 194.3.a : loin du Victory Score');

        $board->player(0)->addPoints($board->victoryScore - 3);
        $this->executor()->execute($board, 0, $add, [], sourceInstanceId: 'p0:gold');
        self::assertSame(1, $board->player(0)->energy(), '« an additional [1] »');
    }

    /** 383.4.b / 383.3.b / 356.7 — « *you may exhaust me and pay [A] to ready it* » : un seul coût de base. */
    public function test_blade_dancer_hears_a_friendly_choice_and_asks_for_both_costs(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::BLADE_DANCER)->isExecutable);
        $listeners = $this->compiler()->listeners(self::BLADE_DANCER);
        self::assertSame([GameEvent::Chosen], $listeners[0]->allEvents(), 'rule 383.4.b');

        $board = $this->board();
        $board->player(0)->legendZone->add(new CardInstance('p0:legend', self::BLADE_DANCER, 0, 0, ZoneId::LegendZone));
        $friend = new CardInstance('p0:friend', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($friend);
        $board->player(1)->base->add(new CardInstance('p1:foe', self::VANILLA, 1, 1, ZoneId::Base));

        $board->emit(new EmittedEvent(GameEvent::Chosen, 0, 'p1:foe'));
        self::assertSame([], array_column($this->detector()->detect($board), 'cardId'), 'une unité ennemie');

        $board->emit(new EmittedEvent(GameEvent::Chosen, 0, 'p0:friend'));
        self::assertSame([self::BLADE_DANCER], array_column($this->detector()->detect($board), 'cardId'), '« a friendly unit »');
    }

    /** 426 / 206 / 359.3.e.14 — « *Counter that spell and give that unit +[M] equal to that spell's Energy cost* ». */
    public function test_riposte_counters_the_spell_and_gives_its_energy_cost_as_might(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::RIPOSTE)->effect;
        self::assertNotNull($effect);
        self::assertSame([1, 0], [$effect->steps[2]->boundToStep, $effect->steps[3]->boundToStep], 'rule 359.3.e.14 : chaque pronom son type');

        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $board->chain()->zone->add(new CardInstance('p1:strike', self::COUNTER_STRIKE, 1, 1, ZoneId::Chain));
        $item = new ChainItem('p1:strike', 1, ChainItemKind::Spell, origin: ZoneId::Hand);
        $item->finalize();
        $board->pushChainItem($item);

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:unit', 1 => 'p1:strike'], sourceInstanceId: 'p0:riposte');

        self::assertCount(0, $board->chain()->items(), 'rule 425 : le sort quitte la Chain');
        self::assertTrue($board->player(1)->trash->contains('p1:strike'), 'rule 425.1.a');
        self::assertSame(3 + 2, $this->might()->of($board, $unit), 'rule 206 : son coût d’Énergie IMPRIMÉ, 2');
    }

    /** 438.1.b.1.b / 438.1.b.2 / 438.4 / 438.5.b — le prochain dégât, prévenu en entier, une seule fois. */
    public function test_counter_strike_prevents_the_next_damage_this_turn_and_only_that_one(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compile(self::COUNTER_STRIKE)->effect;
        self::assertNotNull($effect);
        $delayed = $effect->steps[1]->effect;
        self::assertInstanceOf(DelayedInstruction::class, $delayed);
        self::assertSame(DamagePrevention::ALL, $delayed->preventsNextDamage, 'rule 437.1.b.1.b : « prevent it » est All');

        $board = $this->board();
        $unit = new CardInstance('p0:unit', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($unit);
        $hand = $board->player(0)->hand->count();
        $this->executor()->execute($board, 0, $effect, [0 => 'p0:unit'], sourceInstanceId: 'p0:strike');

        self::assertCount(1, $board->delayedAbilities(), 'rule 437.7 : un Replacement retardé');
        self::assertSame($hand + 1, $board->player(0)->hand->count(), 'Draw 1');
        self::assertSame(DamagePrevention::ALL, $this->prevention()->valueOn($board, $unit), 'rule 437.5.b : aucune quantité n’est létale');

        self::assertSame(0, $this->prevention()->passing($board, $unit, 5, true), 'rule 437.4 : rien n’est infligé');
        self::assertSame(0, $this->prevention()->valueOn($board, $unit), 'rule 437.1.b.2 : « the next time », consommé');
        self::assertSame(2, $this->prevention()->passing($board, $unit, 2, false), 'le dégât suivant passe');
    }

    /** 428.3 / 396 / 398 / 136.2.d — la mort du porteur le bannit AVEC le gear, que l'activée rejoue sans coût. */
    public function test_the_zero_drive_banishes_its_bearer_with_it_then_plays_it_for_free(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->effectTextIsHonoured(self::ZERO_DRIVE), 'rule 718.3');
        $deathknell = $this->compiler()->compileAbility(self::ZERO_DRIVE, 0, AbilitySection::EffectText)->effect;
        self::assertNotNull($deathknell);
        self::assertTrue($deathknell->steps[0]->onEventObject, 'rule 136.2.d : « me » est le porteur, l’objet de sa mort');

        $activation = $this->compiler()->activations(self::ZERO_DRIVE, 'p0:drive')[1];
        self::assertSame([ActivationCost::Banish], $activation->nonStandardCosts(), 'rule 427 : « Banish this »');
        self::assertTrue($activation->effect?->steps[0]->play?->eachBanishedWithTheSource, 'rule 427.3');

        $board = $this->board();
        $bearer = new CardInstance('p0:bearer', self::VANILLA, 0, 0, ZoneId::Base);
        $drive = new CardInstance('p0:drive', self::ZERO_DRIVE, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($bearer);
        $board->player(0)->base->add($drive);
        $drive->attachTo('p0:bearer');
        $board->drainEvents();
        $this->service(Kill::class)->byInstruction($board, $bearer);
        self::assertSame([self::ZERO_DRIVE], array_column($this->detector()->detect($board), 'cardId'), 'rule 808.1.d.2 : le Deathknell appendu part');
        while ($board->popChainItem() !== null) {
        }
        $stranger = new CardInstance('p0:stranger', self::VANILLA, 0, 0, ZoneId::Banishment);
        $board->player(0)->banishment->add($stranger);
        $stranger->markBanishedBy('p0:another-drive');

        $this->executor()->execute($board, 0, $deathknell, [], sourceInstanceId: 'p0:drive', identity: new EventIdentity(0, 'p0:bearer'));
        self::assertTrue($board->player(0)->banishment->contains('p0:bearer'), 'rule 808.1.c : « Banish me »');
        self::assertSame('p0:drive', $bearer->banishedBy(), 'rule 427.3 / 395 : banni AVEC ce gear');
        self::assertEquals('p0:drive', CardInstance::fromArray(json_decode((string) json_encode($bearer), true))->banishedBy(), 'schéma 1.74');

        $board->player(0)->base->remove('p0:drive');
        $board->player(0)->banishment->add(new CardInstance('p0:drive', self::ZERO_DRIVE, 0, 0, ZoneId::Banishment));
        $board->pushChainItem(new ChainItem('p0:drive', 0, ChainItemKind::Ability, ChainItemStatus::Finalized, [], sourceAbilityIndex: 1));
        $this->action()->resolve($board);

        self::assertSame('base:0', $board->locationOf('p0:bearer'), 'rule 419.3 / 356.1.b.1 : joué, ses coûts ignorés');
        self::assertTrue($board->player(0)->banishment->contains('p0:stranger'), 'rule 427.3.a : pas banni avec CET objet');
    }

    /** 467.2.c.4 / 383.2.a.1 — « *deal that much* » : l'excédent noté au Conquer, la condition relevée. */
    public function test_sivir_deals_the_excess_damage_she_noted_after_an_attack(): void
    {
        $this->skipWithoutArtifacts();

        $effect = $this->compiler()->compileAbility(self::SIVIR, 1)->effect;
        self::assertNotNull($effect);
        $step = $effect->steps[0];
        self::assertSame('fact:excess_damage', $step->derivedAmount?->describe(), 'rule 465.2.c.4 : « that much »');
        self::assertNotNull($step->requirement, 'rule 383.2.a.1 : la cible se choisit à la mise sur la Chain');

        $board = $this->board();
        $enemy = new CardInstance('p1:a', self::VANILLA, 1, 1, ZoneId::Base);
        $board->player(1)->base->add($enemy);
        $facts = EventFacts::none()->with(EventFact::ExcessDamage, 6)->with(EventFact::AfterAttack, true);

        self::assertTrue($step->isOptional(), 'rule 383.3.a.3 : « you may »');
        self::assertSame(0, $this->executor()->execute($board, 0, $effect, [0 => 'p1:a'], sourceInstanceId: 'p0:sivir', facts: $facts), 'la question du « may »');

        // Le « oui » rejoue le même pas sans sa question : la Deal lit le nombre noté.
        $accepted = new CompiledEffect([new EffectStep(ExecutableEffect::DealDamage, requirement: $step->requirement, derivedAmount: $step->derivedAmount)]);
        $this->executor()->execute($board, 0, $accepted, [0 => 'p1:a'], sourceInstanceId: 'p0:sivir', facts: $facts);
        self::assertSame(6, $enemy->damage(), 'rule 465.2.c.4 : l’excédent noté');
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-170', 'Alice', 'Bo', rngSeed: 170, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

        for ($i = 0; $i < 5; ++$i) {
            $board->player(0)->mainDeck->add(new CardInstance('p0:deck' . $i, self::VANILLA, 0, 0, ZoneId::MainDeck));
        }

        return $board;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return $this->service(RiftboundEffectCompiler::class);
    }

    private function executor(): EffectExecutor
    {
        return $this->service(EffectExecutor::class);
    }

    private function detector(): RiftboundTriggerDetector
    {
        return $this->service(RiftboundTriggerDetector::class);
    }

    private function prevention(): DamagePrevention
    {
        return $this->service(DamagePrevention::class);
    }

    private function might(): UnitMight
    {
        return $this->service(UnitMight::class);
    }

    private function action(): RiftboundPlayCardAction
    {
        return $this->service(RiftboundPlayCardAction::class);
    }

    private function bonus(): BonusDamage
    {
        return $this->service(BonusDamage::class);
    }

    private function keywords(): KeywordsResolver
    {
        return $this->service(KeywordsResolver::class);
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
        $reader = $this->service(RiftboundCardAstReader::class);

        if ($reader->read(self::GRANDMASTER) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
