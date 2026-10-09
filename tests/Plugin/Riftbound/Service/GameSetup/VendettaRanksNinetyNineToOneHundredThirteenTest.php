<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Chain\ChainItem;
use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Effect\CompiledEffect;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectNotedMightIs;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectAddress;
use App\Plugin\Riftbound\Game\Effect\EffectExecutor;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Effect\ReflexiveTriggerInstruction;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AlternatePlayCost;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundSeatOffer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-198 — VEN, rangs 99 à 113 : de `Tornado Warrior` à `Kennen, Storm of Shuriken`, le Trash comme
 * réserve.** Chaque texte par la règle qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du
 * PLATEAU (ce que l'exécution répond) — les textes qu'aucune liste ne joue y ont leur partie scénarisée.
 */
final class VendettaRanksNinetyNineToOneHundredThirteenTest extends KernelTestCase
{
    private const TORNADO_WARRIOR = 'ven-099-166';

    private const GUST_MONK = 'ven-101-166';

    private const SHADOWS_OF_THE_PAST = 'ven-103-166';

    private const MATRIARCH = 'ven-104-166';

    private const WIND_AND_GHOSTS = 'ven-106-166';

    private const DECREE_OF_DISCORD = 'ven-107-166';

    private const FORGOTTEN_RELIC = 'ven-108-166';

    private const MINAH = 'ven-111-166';

    private const ZED = 'ven-112-166';

    private const ZED_ALT = 'ven-112a-166';

    private const KENNEN = 'ven-113-166';

    private const KENNEN_ALT = 'ven-113a-166';

    private const LACERATE = 'ven-127-166';

    private const DEATH_FROM_BELOW = 'unl-186-219';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Acceptable Losses` — un sort [Action] à 1 Energy et aucun Power. */
    private const CHEAP_SPELL = 'ogn-179-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 108.2.a / 127.1 / 355.13 — « *Return up to 2 units from trashes to their owners' hands.* » : le Trash de
     * CHAQUE joueur, et chaque carte rentre chez son propriétaire.
     */
    public function test_shadows_of_the_past_returns_from_every_trash_to_each_owner(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::SHADOWS_OF_THE_PAST);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->effect);
        $requirement = $compiled->effect->steps[0]->requirement;
        self::assertSame(TargetZone::Trash, $requirement?->zone);
        self::assertTrue($requirement->everyOwner, 'rule 108.2.a : « from trashes »');
        self::assertSame(2, $requirement->maximum, 'rule 355.13 : « up to 2 »');

        $board = $this->board();
        $board->player(0)->trash->add(new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Trash));
        $board->player(1)->trash->add(new CardInstance('p1:u', self::VANILLA, 1, 1, ZoneId::Trash));
        $this->executor()->execute($board, 0, $compiled->effect, [0 => ['p0:u', 'p1:u']], sourceInstanceId: 'p0:spell');

        self::assertNotNull($board->player(0)->hand->find('p0:u'));
        self::assertNotNull($board->player(1)->hand->find('p1:u'), 'rule 127.1 : la main de son propriétaire');
    }

    /**
     * 383.3.b / 355.10.a / 428.1 — « *When you play me, if you paid the additional cost, banish a card from any
     * trash to give a unit [Assault 2] this turn.* » : le coût désigne une carte d'un Trash (cible), se paie
     * sans question, et le `then` ne suit que si la carte y est encore.
     */
    public function test_gust_monk_banishes_a_card_from_any_trash_to_grant_assault(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::GUST_MONK)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::GUST_MONK, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        $gateRank = $this->rankOf($effect, CostGatedInstruction::class);
        $gate = $effect->steps[$gateRank]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertTrue($gate->mandatory, 'rule 383.3.b : aucun « you may »');
        self::assertSame(ExecutableEffect::Banish, $gate->designates);
        self::assertSame(TargetZone::Trash, $effect->steps[$gateRank]->requirement?->zone);
        self::assertTrue($effect->steps[$gateRank]->requirement->everyOwner, 'rule 108.2.a : « any trash »');
        $unitRank = $gateRank === 0 ? 1 : 0;

        foreach ([true, false] as $stillThere) {
            $board = $this->board();
            $unit = new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::BattlefieldZone);
            $board->battlefields()[0]->units->add($unit);
            $board->player(1)->trash->add(new CardInstance('p1:t', self::VANILLA, 1, 1, ZoneId::Trash));

            if (!$stillThere) {
                $board->player(1)->trash->remove('p1:t');
            }

            $item = new ChainItem('p0:monk', 0, ChainItemKind::Ability, sourceAbilityIndex: 1, awaitsController: false);
            $board->pushChainItem($item);
            $this->executor()->execute($board, 0, $effect, [$unitRank => 'p0:u', $gateRank => 'p1:t'], sourceInstanceId: 'p0:monk');

            self::assertSame(
                $stillThere ? 2 : 0,
                $this->service(UnitMight::class)->keywordValueOf($board, $unit, MightKeyword::Assault),
                $stillThere ? 'rule 807 : [Assault 2]' : 'rule 359.3.e.6 : rien à bannir, rien d\'accordé',
            );
            self::assertSame($stillThere ? 1 : 0, $board->player(1)->banishment->count());
        }
    }

    /**
     * 442 / 206 / 420.3 — « *When I become [Empowered], you may choose a unit in your trash with Energy cost no
     * more than [3] and Power cost no more than [A]. Play it to your base, ignoring its cost.* » : la carte se
     * joue de la zone où elle a été désignée.
     */
    public function test_tail_cloaked_matriarch_plays_the_unit_it_chose_in_the_trash(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::MATRIARCH)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::MATRIARCH, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        self::assertSame(TargetZone::Trash, $effect->steps[0]->requirement?->zone, 'rule 355.9.a : « in your trash »');
        self::assertNotNull($effect->steps[0]->requirement->costBound, 'rule 206 : Energy et Power imprimés');
        self::assertSame(ExecutableEffect::Play, $effect->steps[1]->effect);
        self::assertSame(0, $effect->steps[1]->boundToStep, 'rule 355.15 : « play IT »');
    }

    /**
     * 829 / 479.3 — « *When I conquer, give a spell in your trash [Flow] equal to its cost this turn.* » : l'effet
     * vit sur la carte du Trash, et l'offre la joue pour son coût imprimé — puis la bannit (829.1.b).
     */
    public function test_kennen_grants_flow_to_a_spell_in_the_trash(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::KENNEN)->isExecutable);
        self::assertTrue($this->compiler()->compile(self::KENNEN_ALT)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::KENNEN, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        $instruction = $effect->steps[0]->effect;
        self::assertInstanceOf(ModifierInstruction::class, $instruction);
        self::assertSame(AlternateCostKeyword::Flow, $instruction->keyword);
        self::assertSame(TargetZone::Trash, $effect->steps[0]->requirement?->zone);

        $board = $this->board();
        $board->player(0)->setEnergy(3);
        $board->player(0)->trash->add(new CardInstance('p0:spell', self::CHEAP_SPELL, 0, 0, ZoneId::Trash));
        self::assertNull($this->flowPlayOf($board, 'p0:spell'), 'aucun [Flow] : rien à jouer du Trash');

        $this->executor()->execute($board, 0, $effect, [0 => 'p0:spell'], sourceInstanceId: 'p0:kennen');
        self::assertCount(1, $board->activeEffectsOn('p0:spell'));
        self::assertSame(AlternatePlayCost::Flow, $this->flowPlayOf($board, 'p0:spell'), 'rule 829.1.b');
    }

    /**
     * 710 / 359.3.e.14 — « *Choose a unit at a battlefield. If it has 3 [M] or less, banish it. Otherwise, return
     * it to its owner's hand.* » : la Might COURANTE de la cible choisit l'instruction, à la résolution.
     */
    public function test_wind_and_ghosts_branches_on_the_current_might(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::WIND_AND_GHOSTS);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($compiled->effect);

        foreach ([0 => true, 2 => false] as $bonus => $banished) {
            $board = $this->board();
            $board->battlefields()[0]->units->add(new CardInstance('p1:u', self::VANILLA, 1, 1, ZoneId::BattlefieldZone));

            if ($bonus > 0) {
                $board->addActiveEffect(new ActiveEffect(null, 'p1:u', EffectLayer::Arithmetic, ModifierOperation::Increase, $bonus, EffectDuration::ThisTurn));
            }

            $this->executor()->execute($board, 0, $compiled->effect, [0 => 'p1:u'], sourceInstanceId: 'p0:spell');

            self::assertSame($banished ? 1 : 0, $board->player(1)->banishment->count(), $banished ? '3 [M] : banni' : '5 [M] : rendu');
            self::assertSame($banished ? 0 : 1, $board->player(1)->hand->count());
        }
    }

    /**
     * 355.9.a / 442.2 / 391.2 — « *When you play me from face down, you may empower something here. Disempower it
     * at end of turn.* » : « something here » est un permanent de ce Battlefield.
     */
    public function test_tornado_warrior_empowers_a_permanent_here(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::TORNADO_WARRIOR)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::TORNADO_WARRIOR, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        $requirement = $effect->steps[0]->requirement;
        self::assertSame(['unit', 'gear'], $requirement?->cardTypeIds, 'rule 355.9.a : un permanent');
        self::assertTrue($requirement->atSourceLocation, 'rule 359.3.f.1 : « here »');
        self::assertSame(ExecutableEffect::Empower, $effect->steps[0]->effect);
    }

    /**
     * 423.1.a / 412.1 / 303.2.a — « *When I move to a battlefield, choose one — Each player discards 1. / Each
     * player draws 1.* » : chaque siège désigne sa carte dans SA main.
     */
    public function test_minah_swiftfoot_makes_each_player_choose_a_discard(): void
    {
        $this->skipWithoutArtifacts();

        $compiled = $this->compiler()->compile(self::MINAH);
        self::assertTrue($compiled->isExecutable);
        self::assertNotNull($this->compiler()->compileAbility(self::MINAH, 0)->mode, 'rule 355.3 : « choose one »');
        // 355.3 — le premier mode retenu (« *Each player discards 1* »).
        $compilation = $this->compiler()->compileAbility(self::MINAH, 0, AbilitySection::RulesText, ['mode:0' => 0]);
        $discards = array_values(array_filter(
            $compilation->effect->steps ?? [],
            static fn (EffectStep $step): bool => $step->effect === ExecutableEffect::Discard,
        ));
        self::assertCount(1, $discards);
        self::assertSame(TargetZone::Hand, $discards[0]->eachSeatDesignates?->zone, 'rule 422.1.a : sa propre main');
    }

    /**
     * 421.1 / 434 — « *Move me and a Shadow Clone you control to each other's locations.* » : l'échange de
     * `Tideturner`, la désignation écrite dans le second Move.
     */
    public function test_zed_exchanges_locations_with_a_shadow_clone(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::ZED)->isExecutable);
        self::assertTrue($this->compiler()->compile(self::ZED_ALT)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::ZED, AbilitySection::RulesText, 1))->effect;
        self::assertNotNull($effect);
        self::assertTrue($effect->steps[0]->exchangesWithSource, 'rule 420.1 : deux Moves, un échange');
        self::assertNotNull($effect->steps[0]->requirement, 'rule 355.9 : « a Shadow Clone you control »');
    }

    /**
     * 441.1 / 388.1 / 389.1 — « *[Burn 1]. When you burn a unit this way, do this: Give a friendly unit +[M]
     * equal to the burned card's Might this turn.* » : un Reflexive Trigger, posé seulement quand le Burn de
     * CETTE résolution a brûlé une unité, qui porte la Might imprimée de la carte.
     */
    public function test_forgotten_relic_reflects_on_the_burned_unit(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::FORGOTTEN_RELIC)->isExecutable);
        $effect = $this->compiler()->compileAt(new EffectAddress(self::FORGOTTEN_RELIC, AbilitySection::RulesText, 0))->effect;
        self::assertNotNull($effect);
        self::assertSame(ExecutableEffect::Burn, $effect->steps[0]->effect);
        self::assertInstanceOf(ReflexiveTriggerInstruction::class, $effect->steps[1]->effect);

        foreach ([self::VANILLA => true, self::CHEAP_SPELL => false] as $top => $reflects) {
            $board = $this->board();
            $board->player(0)->mainDeck->add(new CardInstance('p0:top', $top, 0, 0, ZoneId::MainDeck));
            $origin = new ChainItem('p0:relic', 0, ChainItemKind::Ability, sourceAbilityIndex: 0, awaitsController: false);
            $board->pushChainItem($origin);
            $this->executor()->execute($board, 0, $effect, [], sourceInstanceId: 'p0:relic');

            $top = $board->topChainItem();
            self::assertNotNull($top);
            self::assertSame($reflects, $top !== $origin, $reflects ? 'rule 388.1 : une branche Pending' : 'un sort brûlé : rien');

            if ($reflects) {
                self::assertSame(0, $top->reflexiveBranch);
                self::assertSame(3, $top->facts->count(EventFact::Might), 'rule 711 : la Might imprimée');
            }
        }
    }

    /**
     * Ce qui n'entre que par la règle relue : `Decree of Discord` était entrée avant la task ; `Lacerate`
     * (rang 127) entre par la même comparaison que `Wind and Ghosts` ; `Death from Below` lit la Might d'un
     * objet TUÉ (« *if it HAD* ») : depuis la task-203, sur la Might NOTÉE avant le Kill (`SubjectNotedMightIs`),
     * jamais sur la Might courante d'un objet parti.
     */
    public function test_the_comparison_reads_a_designated_object_only(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DECREE_OF_DISCORD)->isExecutable);
        self::assertTrue($this->compiler()->compile(self::LACERATE)->isExecutable);

        $death = $this->compiler()->compile(self::DEATH_FROM_BELOW)->effect;
        self::assertNotNull($death);
        $conditional = $death->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertInstanceOf(SubjectNotedMightIs::class, $conditional->condition);
    }

    private function flowPlayOf(Boardgame $board, string $instanceId): ?AlternatePlayCost
    {
        foreach ($this->service(RiftboundSeatOffer::class)->of($board, 0)['plays'] as $play) {
            if ($play->instanceId === $instanceId) {
                return $play->alternateCost;
            }
        }

        return null;
    }

    /** @param class-string $class */
    private function rankOf(CompiledEffect $effect, string $class): int
    {
        foreach ($effect->steps as $rank => $step) {
            if ($step->effect instanceof $class) {
                return $rank;
            }
        }

        self::fail('No step of ' . $class);
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-198', 'Alice', 'Bo', rngSeed: 198, firstPlayerIndex: 0);
        $board->markMulliganed(0);
        $board->markMulliganed(1);
        $board->setPhase(Phase::Main);
        $board->openMainPhase();
        $board->setBattlefields([
            new Battlefield(new CardInstance('bf:0', self::BATTLEFIELD, 0, 0, ZoneId::BattlefieldZone)),
            new Battlefield(new CardInstance('bf:1', self::BATTLEFIELD, 1, 1, ZoneId::BattlefieldZone)),
        ]);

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

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        self::bootKernel();
        $service = self::getContainer()->get($class);
        self::assertInstanceOf($class, $service);

        return $service;
    }

    private function skipWithoutArtifacts(): void
    {
        if ($this->service(RiftboundCardAstReader::class)->read(self::GUST_MONK) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
