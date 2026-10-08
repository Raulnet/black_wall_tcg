<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Action\Banish;
use App\Plugin\Riftbound\Game\Action\Empower;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Chain\AbilitySection;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Combat\Showdown;
use App\Plugin\Riftbound\Game\Effect\Condition\ItIsYourTurn;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\PoolRest;
use App\Plugin\Riftbound\Game\Layers\ActiveEffect;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\KeywordsResolver;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PermissionGrants;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\ActivationRestriction;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundActivations;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundBaseView;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTriggerDetector;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **Task-200 — VEN, rangs 134 à 156 : de `Kayle, Justified` à `Lightning Rush`, les Legends et les Signatures.**
 * Chaque texte par la règle qu'il ouvre, à l'étage de la COMPILATION (la carte entre) et à celui du PLATEAU
 * (ce que l'exécution répond) — les textes qu'aucune liste ne joue y ont leur partie scénarisée.
 */
final class VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest extends KernelTestCase
{
    private const KAYLE = 'ven-134-166';

    private const KAYLE_SIGNATURE = 'ven-185-166';

    private const DEFENDER_OF_TOMORROW = 'ven-149-166';

    private const MASTER_OF_SHADOWS = 'ven-143-166';

    private const ROGUE_ASSASSIN = 'ven-139-166';

    private const DOMINUS = 'ven-142-166';

    private const LIGHTNING_RUSH = 'ven-156-166';

    private const REBUTTAL = 'ven-152-166';

    private const CURATOR_OF_THE_SANDS = 'ven-145-166';

    private const SHADY_SPECTACLES = 'ven-137-166';

    /** `Shipyard Skulker` — une unité Chaos sans texte, 3 [M]. */
    private const VANILLA = 'ogn-175-298';

    /** `Bandle Tree` — un Battlefield dont le texte ne touche à rien ici. */
    private const BATTLEFIELD = 'ogn-278-298';

    /**
     * 441.1.c.1 / 827.1.c.1 / 364.3.a — « *[Empower] [3]. I can be [Empowered] up to three times. I have +2 [M] for
     * each time I'm [Empowered]. While I'm [Empowered] three times, I have [Deflect 3] and [Ganking].* » : un COMPTE
     * d'Empower borné par la permission, une Might comptée et deux mots-clefs au troisième.
     */
    public function test_kayle_can_be_empowered_up_to_three_times(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([self::KAYLE, self::KAYLE_SIGNATURE] as $cardId) {
            self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
        }

        $activation = $this->compiler()->activations(self::KAYLE, 'p0:kayle')[0] ?? null;
        self::assertNotNull($activation);
        self::assertSame(ActivationRestriction::NotEmpowered, $activation->restriction);

        $board = $this->board();
        $kayle = new CardInstance('p0:kayle', self::KAYLE, 0, 0, ZoneId::Base);
        $other = new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Base);
        $board->player(0)->base->add($kayle);
        $board->player(0)->base->add($other);

        $grants = $this->service(PermissionGrants::class);
        self::assertSame(3, $grants->empowermentBound($board, $kayle), 'rule 441.1.c.1 : « up to three times »');
        self::assertSame(1, $grants->empowermentBound($board, $other), 'rule 441.1.b : sans permission');

        $empower = $this->service(Empower::class);
        $might = $this->service(UnitMight::class);
        $layers = $this->service(LayersResolver::class);
        $keywords = $this->service(KeywordsResolver::class);
        $bounded = $activation->withEmpowerBound(3);

        foreach ([1 => 5, 2 => 7, 3 => 9] as $times => $expected) {
            self::assertTrue($bounded->restrictionIsMet($board, $kayle), 'rule 827.1.c.1 sous la permission');
            self::assertTrue($empower->perform($board, 0, $kayle));
            self::assertSame($times, $kayle->empowermentCount());
            self::assertSame($expected, $might->of($board, $kayle), 'rule 441.1.c.1 : +2 [M] par Empower');
            self::assertSame($times === 3 ? 3 : 0, $layers->deflectValueOf($board, $kayle), 'rule 809 : au troisième');
            self::assertSame($times === 3, $keywords->has($board, $kayle, MoveKeyword::Ganking), 'rule 811 : au troisième');
        }

        self::assertFalse($bounded->restrictionIsMet($board, $kayle), 'la borne atteinte');
        self::assertFalse($empower->perform($board, 0, $kayle), 'rule 441.1.c : rien de plus');
        self::assertSame(3, $kayle->empowermentCount());

        // 441.1.b — sans la permission, un second Empower ne fait rien.
        self::assertTrue($empower->perform($board, 0, $other));
        self::assertFalse($empower->perform($board, 0, $other));

        // 442.1 — Disempower retire le STATUT entier ; schéma 1.88 — le compte se relit.
        $payload = $kayle->jsonSerialize();
        self::assertSame(3, $payload['empowerments'] ?? null);
        self::assertSame(3, CardInstance::fromArray($payload)->empowermentCount());
        self::assertArrayNotHasKey('empowerments', $other->jsonSerialize(), 'une fois : la clef d’avant suffit');
        self::assertTrue($kayle->disempower());
        self::assertSame(0, $kayle->empowermentCount());
        self::assertSame(3, $might->of($board, $kayle));
    }

    /**
     * 828.1.b.1 / 828.1.c / 827 — « *[Empower] [2][A][A]. [1], [E]: Ready a gear. [Empowered][>] [1], [E]: Ready 2
     * gear.* » : la seconde activée n'existe que sur une source Empowered — adressée par le rang de sa Dependent
     * Ability, jamais offerte ni grisée autrement.
     */
    public function test_defender_of_tomorrow_gains_an_activated_ability_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DEFENDER_OF_TOMORROW)->isExecutable);
        $printed = array_map(
            static fn ($activation): int => $activation->abilityIndex,
            $this->compiler()->activations(self::DEFENDER_OF_TOMORROW, 'p0:def'),
        );
        self::assertSame([0, 1], $printed, 'l’activée sous l’enveloppe n’est pas une capacité imprimée');

        $empowered = $this->compiler()->empoweredActivations(self::DEFENDER_OF_TOMORROW, 'p0:def');
        self::assertCount(1, $empowered);
        self::assertSame(2, $empowered[0]->abilityIndex, 'le rang de la Dependent Ability');
        $step = $empowered[0]->effect->steps[0] ?? null;
        self::assertSame(ExecutableEffect::Ready, $step?->effect);
        self::assertSame(['gear'], $step->requirement?->cardTypeIds);
        self::assertSame(2, $step->requirement->maximum, '« Ready 2 gear »');

        $addressed = array_map(
            static fn ($activation): int => $activation->abilityIndex,
            $this->compiler()->addressedActivations(self::DEFENDER_OF_TOMORROW, 'p0:def'),
        );
        self::assertContains(2, $addressed, 'un item de Chain la retrouve par son adresse');
    }

    /**
     * 127.1 / 427 / 441 — « *When you banish a card you own, empower me.* » : le PROPRIÉTAIRE de la carte bannie est
     * le contrôleur de la source ; la propriété survit au Bannissement.
     */
    public function test_master_of_shadows_listens_to_a_banished_card_its_controller_owns(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::MASTER_OF_SHADOWS)->isExecutable);
        $activation = $this->compiler()->activations(self::MASTER_OF_SHADOWS, 'p0:master')[0] ?? null;
        self::assertNotNull($activation);
        self::assertTrue($activation->isAction, 'rule 806 : [Action]');

        foreach ([0 => 1, 1 => 0] as $owner => $expected) {
            $board = $this->board();
            $board->player(0)->legendZone->add(new CardInstance('p0:master', self::MASTER_OF_SHADOWS, 0, 0, ZoneId::LegendZone));
            $card = new CardInstance('p' . $owner . ':dead', self::VANILLA, $owner, 0, ZoneId::Trash);
            $board->player($owner)->trash->add($card);
            $board->drainEvents();

            $this->service(Banish::class)->byInstruction($board, $card);
            $fired = array_values(array_filter(
                $this->service(RiftboundTriggerDetector::class)->detect($board),
                static fn (array $trigger): bool => $trigger['event'] === GameEvent::Banish->value,
            ));

            self::assertCount($expected, $fired, 'rule 127.1 : une carte du siège ' . $owner);
        }
    }

    /**
     * 304 / 308.1 / 455 / 828 — « *[Action][>] [E]: If it's your turn, move a friendly unit in a showdown to base and
     * if I'm [Empowered], ready it.* » : la cible se désigne à l'étape des choix, gardée par le Turn Player.
     */
    public function test_rogue_assassin_moves_a_friendly_unit_in_a_showdown_on_its_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::ROGUE_ASSASSIN)->isExecutable);
        $activation = $this->compiler()->activations(self::ROGUE_ASSASSIN, 'p0:rogue')[1] ?? null;
        self::assertNotNull($activation);
        self::assertTrue($activation->isAction);
        $steps = $activation->effect->steps ?? [];
        self::assertSame(ExecutableEffect::Move, $steps[0]->effect);
        self::assertTrue($steps[0]->requirement?->inShowdown, 'rule 308.1 : « in a showdown »');
        self::assertInstanceOf(ItIsYourTurn::class, $steps[0]->activeWhile);
        self::assertInstanceOf(ItIsYourTurn::class, $steps[1]->activeWhile);

        $predicate = new ItIsYourTurn();
        $board = $this->board();
        self::assertTrue($predicate->isSatisfiedBy($board, 0, null), 'rule 304');
        self::assertFalse($predicate->isSatisfiedBy($board, 1, null));

        // 308.1 / 344.1 — une unité au Battlefield du Showdown, et seulement là.
        $here = new CardInstance('p0:here', self::VANILLA, 0, 0, ZoneId::BattlefieldZone);
        $base = new CardInstance('p0:base', self::VANILLA, 0, 0, ZoneId::Base);
        $board->battlefieldAt(0)->units->add($here);
        $board->player(0)->base->add($base);
        self::assertFalse($steps[0]->requirement->admitsCombat($board, $here), 'aucun Showdown');
        $board->beginShowdown(new Showdown(0));
        self::assertTrue($steps[0]->requirement->admitsCombat($board, $here));
        self::assertFalse($steps[0]->requirement->admitsCombat($board, $base));
    }

    /**
     * 828.1.c — l'offre ne propose l'activée sous `[Empowered]` que sur une source Empowered, payable.
     */
    public function test_defender_of_tomorrow_offers_the_empowered_ability_only_while_empowered(): void
    {
        $this->skipWithoutArtifacts();

        foreach ([false, true] as $empowered) {
            $board = $this->board();
            $defender = new CardInstance('p0:def', self::DEFENDER_OF_TOMORROW, 0, 0, ZoneId::LegendZone);
            $board->player(0)->legendZone->add($defender);
            $board->player(0)->setEnergy(1);
            // 402.3 — deux gear à readier, pour que les deux capacités aient de quoi désigner.
            $board->player(0)->base->add(new CardInstance('p0:g1', self::SHADY_SPECTACLES, 0, 0, ZoneId::Base));
            $board->player(0)->base->add(new CardInstance('p0:g2', self::SHADY_SPECTACLES, 0, 0, ZoneId::Base));

            if ($empowered) {
                $defender->empower();
            }

            $offered = array_map(static fn ($a): int => $a->abilityIndex, $this->offered($board));
            self::assertSame($empowered, in_array(2, $offered, true), 'rule 828.1.c');
            self::assertContains(1, $offered, 'la capacité imprimée, toujours');
        }
    }

    /**
     * 432.1 / 477.2.a — « *This turn, double a unit's Might and give it "[A][A]: Ready me."* » : l'activée accordée
     * est offerte à l'unité qu'un effet actif désigne, empruntée au texte du sort et relue dans la liste `granted`.
     */
    public function test_dominus_grants_an_activated_ability_for_the_turn(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::DOMINUS)->isExecutable);
        $granted = $this->compiler()->grantedByEffectActivations(self::DOMINUS, 'p0:u');
        self::assertCount(1, $granted);
        self::assertSame(AbilitySection::Granted, $granted[0]->section);
        $rank = $granted[0]->abilityIndex;

        $ready = $this->compiler()->compileAbility(self::DOMINUS, $rank, AbilitySection::Granted);
        self::assertTrue($ready->isExecutable);
        self::assertSame(ExecutableEffect::Ready, $ready->effect?->steps[0]->effect);

        foreach ([false, true] as $grantedThisTurn) {
            $board = $this->board();
            $unit = new CardInstance('p0:u', self::VANILLA, 0, 0, ZoneId::Base);
            $board->player(0)->base->add($unit);
            $board->player(0)->addPower('fury', 2);

            if ($grantedThisTurn) {
                $board->addActiveEffect(new ActiveEffect(
                    null,
                    'p0:u',
                    EffectLayer::Ability,
                    ModifierOperation::GrantAbility,
                    0,
                    EffectDuration::ThisTurn,
                    grantedCardId: self::DOMINUS,
                    grantedIndex: $rank,
                ));
            }

            $borrowed = array_values(array_filter(
                $this->offered($board),
                static fn ($a): bool => $a->borrowed && $a->cardId === self::DOMINUS,
            ));
            self::assertCount($grantedThisTurn ? 1 : 0, $borrowed, 'rule 477.2.a');

            if ($grantedThisTurn) {
                self::assertSame('p0:u', $borrowed[0]->instanceId, 'la source est l’unité qui la reçoit');
                self::assertSame(AbilitySection::Granted, $borrowed[0]->section);
            }
        }
    }

    /**
     * 424 / 413.1 / 124 — « *Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw
     * it. Put the rest into your trash.* » : un lot sans filtre de type, le reste au Trash.
     */
    public function test_lightning_rush_draws_one_of_three_and_trashes_the_rest(): void
    {
        $this->skipWithoutArtifacts();

        self::assertTrue($this->compiler()->compile(self::LIGHTNING_RUSH)->isExecutable);
        $step = $this->compiler()->compile(self::LIGHTNING_RUSH)->effect?->steps[0];
        self::assertSame(ExecutableEffect::Draw, $step?->effect);
        self::assertSame(3, $step->fromPool?->size);
        self::assertTrue($step->fromPool->optional, '« You may choose »');
        self::assertSame([], $step->fromPool->cardTypeIds, '« a card » : toute carte du lot');
        self::assertSame(PoolRest::Trash, $step->fromPool->rest);
    }

    /**
     * 206 / 383.3.a.3 / 751 / 425 — « *Choose a spell with Energy cost no more than [4]. You may pay [A]. If you do,
     * gain control of it and you may make new choices for it. Otherwise, counter it.* » : la borne imprimée est
     * relevée, et décliner la porte exécute la branche « Otherwise ».
     */
    public function test_rebuttal_counters_unless_its_controller_pays(): void
    {
        $this->skipWithoutArtifacts();

        $compilation = $this->compiler()->compile(self::REBUTTAL);
        self::assertTrue($compilation->isExecutable);
        $steps = $compilation->effect->steps ?? [];
        self::assertSame(4, $steps[0]->requirement?->costBound?->maxEnergy, 'rule 206 : « no more than [4] »');
        $gate = $steps[1]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertCount(2, $gate->then, 'gain control, new choices');
        self::assertCount(1, $gate->otherwise, 'counter it');
        self::assertSame(ExecutableEffect::Counter, $gate->otherwise[0]->effect);
    }

    /**
     * Ce qui reste dehors, par son nom : `Curator of the Sands` (le sujet « *a unit, gear, or activated ability with
     * Energy cost [7] or more* » n'est pas relevé, 206.1) et `Shady Spectacles` (un choix POSÉ à l'attache).
     */
    public function test_what_stays_out_keeps_its_name(): void
    {
        $this->skipWithoutArtifacts();

        $curator = $this->compiler()->compile(self::CURATOR_OF_THE_SANDS);
        self::assertFalse($curator->isExecutable);
        self::assertSame('filter:none', $curator->detail);

        $spectacles = $this->compiler()->compile(self::SHADY_SPECTACLES);
        self::assertFalse($spectacles->isExecutable);
        self::assertSame('static:choose', $spectacles->detail);
    }

    /** @return list<\App\Plugin\Riftbound\Service\GameSetup\RiftboundActivation> */
    private function offered(Boardgame $board): array
    {
        return $this->service(RiftboundActivations::class)->of($board, 0, $this->service(RiftboundBaseView::class)->of($board, 0));
    }

    private function board(): Boardgame
    {
        $board = Boardgame::newDuel('m-200', 'Alice', 'Bo', rngSeed: 200, firstPlayerIndex: 0);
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
        if ($this->service(RiftboundCardAstReader::class)->read(self::KAYLE) === null) {
            self::markTestSkipped('Artefacts CardAst absents — `php bin/console riftbound:ast:generate` d’abord.');
        }
    }
}
