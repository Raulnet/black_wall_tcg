<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Play\TargetExclusion;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetView;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * **355.9.b et 355.13 — « *another* » et « *up to N* »** (task-132).
 *
 * Les deux formes que cette tranche a écrites, éprouvées **sur le corpus** pour la compilation et
 * sur un plateau monté à la main pour ce que la contrainte admet. Les deux moitiés comptent :
 * ce que le compilateur LIT d'un artefact, et ce que la vue de ciblage en FAIT.
 *
 * <a id="pourquoi-le-corpus"></a>
 * **Les contraintes sont lues du corpus et jamais fabriquées**, la stance de
 * {@see RiftboundActivationNeedsATargetTest} : une contrainte écrite à la main dans un test
 * prouverait que `admits()` sait la lire, jamais que la grammaire l'écrit ainsi — et c'est la
 * seconde question qui a coûté un refus à `Piercing Light`.
 */
final class TwoShapesOfTargetingTest extends KernelTestCase
{
    /** « *give **another** friendly unit +1 [M]* » — l'exclusion de la SOURCE (740.1.a). */
    private const RIBBON_DANCER = 'sfd-038-221';

    /** « *give your **other** units +2 [M]* » — un `each` qui exclut la source. */
    private const UNDERTITAN = 'sfd-175-221';

    /** « *Give a unit +2 and **another** unit −2* » — l'exclusion d'un RANG (359.3.e.14). */
    private const DEFIANT_DANCE = 'sfd-196-221';

    /** « *Deal 6 to each of **up to two** units* » (355.13). */
    private const SINGULARITY = 'ogn-105-298';

    /** « *Deal 1 to **up to three** units **at the same location*** » (355.11). */
    private const BELLOWS_BREATH = 'sfd-080-221';

    /** « *Deal 2 to up to one enemy unit at a battlefield, then move a friendly unit* ». */
    private const SHURIKEN_FLIP = 'ven-140-166';

    /** « *… then deal 2 to up to one **other** unit* » — le trou de grammaire (`#un-other-sur-un-sort`). */
    private const PIERCING_LIGHT = 'sfd-023-221';

    /** Une Unit ordinaire du corpus, de quoi peupler un Board. */
    private const UNIT = 'ogn-052-298';

    /**
     * **355.9.b — la grammaire écrit « *another* » de deux façons, et le compilateur les lit.**
     *
     * Ribbon Dancer et Yuumi désignent (`a`), Undertitan décrit un ENSEMBLE (`each`) : les trois
     * portent la même exclusion de SOURCE, et c'est ce que ce test affirme — le champ vit sur la
     * contrainte, pas sur ce qu'on en fait.
     */
    public function test_another_friendly_unit_excludes_the_source(): void
    {
        $requirement = $this->firstRequirementOfAbility(self::RIBBON_DANCER);

        self::assertNotNull($requirement->excludes, 'rule 355.9.b : « another » est une exclusion');
        self::assertTrue($requirement->excludes->isSource(), 'rule 740.1.a : lue à l’envers, c’est la source');
        self::assertNull($requirement->maximum, 'une clause « a » désigne exactement un objet');
    }

    /** 355.10.d — un `each` qui exclut la source range sa contrainte dans `eachRequirement`. */
    public function test_an_each_that_excludes_the_source_is_read_as_a_population(): void
    {
        $steps = $this->compiler()->compileAbility(self::UNDERTITAN, 0)->effect->steps ?? [];

        self::assertNotSame([], $steps, 'rule 355.10.d : Undertitan compile depuis la task-132');
        self::assertNull($steps[0]->requirement, 'un `each` ne DÉSIGNE rien (355.10.d)');
        self::assertTrue(
            $steps[0]->eachRequirement?->excludes?->isSource() ?? false,
            'rule 740.1.a : « your OTHER units » est la population moins la source',
        );
    }

    /**
     * **359.3.e.14 — la seconde forme porte un RANG**, celui du pas qui a désigné la première
     * cible. C'est la grammaire de `Defiant Dance`, et c'est elle qui démontre que l'artefact SAIT
     * écrire la liaison (`#un-other-sur-un-sort`).
     */
    public function test_another_unit_after_a_first_one_excludes_that_rank(): void
    {
        $requirements = $this->compiler()->compile(self::DEFIANT_DANCE)->effect?->targetRequirements() ?? [];

        self::assertArrayHasKey(1, $requirements, 'rule 359.3.d : deux instructions, deux rangs');
        self::assertNull($requirements[0]->excludes, 'la PREMIÈRE cible n’exclut rien');
        self::assertSame(
            0,
            $requirements[1]->excludes?->ofStep,
            'rule 359.3.e.14 : « another » exclut l’objet désigné au rang 0',
        );
    }

    /**
     * <a id="un-other-sur-un-sort"></a>
     * **Un « *other* » écrit `role: self` sur un SORT désigne la cible SŒUR qui précède** (task-164).
     *
     * Un sort n'a aucune source sur le Board — sa carte attend dans la zone de la Chain (328) —,
     * donc « *other* » n'a pas la source pour référent : il n'en reste qu'un, l'objet que
     * l'instruction sœur vient de désigner (`OtherThanTheDesignatedShape` `#sur-un-sort`). La
     * grammaire a perdu la liaison que `Defiant Dance` écrit ; le compilateur la repose.
     */
    public function test_another_on_a_spell_excludes_the_sibling_target(): void
    {
        $requirements = $this->compiler()->compile(self::PIERCING_LIGHT)->effect?->targetRequirements() ?? [];

        self::assertArrayHasKey(1, $requirements, 'rule 359.3.d : deux instructions, deux rangs');
        self::assertSame(0, $requirements[1]->excludes?->ofStep, 'rule 355.9.b');
    }

    /**
     * **355.13 — « *up to N* » porte son maximum, et le corpus l'écrit en `quantity` constante.**
     */
    public function test_up_to_carries_its_maximum(): void
    {
        self::assertSame(2, $this->firstRequirementOfSpell(self::SINGULARITY)->maximum);
        self::assertSame(3, $this->firstRequirementOfSpell(self::BELLOWS_BREATH)->maximum);
        self::assertSame(1, $this->firstRequirementOfSpell(self::SHURIKEN_FLIP)->maximum);
    }

    /** 355.11 — et « *at the same location* » est une contrainte de GROUPE, lue avec le maximum. */
    public function test_the_same_location_clause_is_a_group_constraint(): void
    {
        self::assertTrue($this->firstRequirementOfSpell(self::BELLOWS_BREATH)->sameLocation);
        self::assertFalse(
            $this->firstRequirementOfSpell(self::SINGULARITY)->sameLocation,
            'rule 355.11 : Singularity ne borne aucun groupe',
        );
    }

    /**
     * **355.13, dernière phrase — un sort à « *up to* » est JOUABLE sans cible légale.**
     *
     * « *If they choose zero, the spell or ability can be played without any targets* » : la 355.8
     * ne s'applique donc pas à cette clause, et `Singularity` s'annonce sur un plateau vide.
     */
    public function test_an_up_to_spell_is_playable_on_an_empty_board(): void
    {
        self::bootKernel();

        /** @var \App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice $targets */
        $targets = self::getContainer()->get(\App\Plugin\Riftbound\Service\GameSetup\RiftboundTargetChoice::class);

        self::assertTrue(
            $targets->satisfiable($this->emptyBoard(), 0, self::SINGULARITY),
            'rule 355.13 : zéro cible est une réponse, donc la 355.8 ne refuse rien',
        );
    }

    /**
     * **355.9.b — la SOURCE n'est jamais offerte**, et l'autre moitié : tout le reste l'est.
     *
     * L'exclusion est résolue par l'appelant et passée à la vue, donc ce test la pose comme
     * `legalFor()` la pose — par `sourceInstanceId`.
     */
    public function test_the_excluded_source_is_never_a_candidate(): void
    {
        $board = $this->boardWithThreeFriendlyUnits();
        $requirement = new TargetRequirement(['unit'], excludes: TargetExclusion::source());

        $legal = $this->view()->legalFor($board, 0, $requirement, 'p0:a');

        self::assertSame(
            ['p0:b', 'p0:c'],
            array_map(static fn (array $c): string => (string) $c['instanceId'], $legal),
            'rule 740.1.a : les deux autres restent, la source part',
        );
    }

    /**
     * **355.13 — un objet déjà retenu à CE rang n'est plus offert**, et le premier POSE la
     * Location du groupe (355.11).
     */
    public function test_a_designated_object_leaves_the_offer_and_the_group_binds_the_rest(): void
    {
        $board = $this->boardWithUnitsAtTwoLocations();
        $requirement = new TargetRequirement(['unit'], maximum: 3, sameLocation: true);

        $first = $this->view()->legalFor($board, 0, $requirement);
        self::assertSame(
            ['p0:base', 'p0:bf0-a', 'p0:bf0-b'],
            array_map(static fn (array $c): string => (string) $c['instanceId'], $first),
            'rule 355.13 : rien n’est encore désigné, donc tout le Board est offert',
        );

        $second = $this->view()->legalFor($board, 0, $requirement, designated: ['p0:bf0-a']);
        self::assertSame(
            ['p0:bf0-b'],
            array_map(static fn (array $c): string => (string) $c['instanceId'], $second),
            'rule 355.11 : la première a posé le Battlefield 0, et elle-même n’est plus offerte',
        );
    }

    /** 355.13 — sans contrainte de groupe, seule la désignation faite disparaît. */
    public function test_without_a_group_only_the_designated_object_leaves(): void
    {
        $board = $this->boardWithUnitsAtTwoLocations();
        $requirement = new TargetRequirement(['unit'], maximum: 2);

        $legal = $this->view()->legalFor($board, 0, $requirement, designated: ['p0:bf0-a']);

        self::assertSame(
            ['p0:base', 'p0:bf0-b'],
            array_map(static fn (array $c): string => (string) $c['instanceId'], $legal),
        );
    }

    /** 355.13 — « *up to* » ne se lit pas sur une clause à cible unique, et le constructeur le dit. */
    public function test_a_group_without_a_maximum_is_refused_by_the_constraint_itself(): void
    {
        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage('Rule 355.11');

        new TargetRequirement(['unit'], sameLocation: true);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        self::bootKernel();

        /** @var RiftboundEffectCompiler $compiler */
        $compiler = self::getContainer()->get(RiftboundEffectCompiler::class);

        return $compiler;
    }

    private function view(): RiftboundTargetView
    {
        self::bootKernel();

        /** @var RiftboundTargetView $view */
        $view = self::getContainer()->get(RiftboundTargetView::class);

        return $view;
    }

    private function firstRequirementOfSpell(string $cardId): TargetRequirement
    {
        $requirements = $this->compiler()->compile($cardId)->effect?->targetRequirements() ?? [];

        self::assertNotSame([], $requirements, sprintf('%s devait compiler une cible', $cardId));

        return reset($requirements);
    }

    private function firstRequirementOfAbility(string $cardId): TargetRequirement
    {
        $requirements = $this->compiler()->compileAbility($cardId, 0)->effect?->targetRequirements() ?? [];

        self::assertNotSame([], $requirements, sprintf('%s devait compiler une cible', $cardId));

        return reset($requirements);
    }

    private function emptyBoard(): Boardgame
    {
        return Boardgame::newDuel('m-132', 'Alice', 'Bo', rngSeed: 132, firstPlayerIndex: 0);
    }

    private function boardWithThreeFriendlyUnits(): Boardgame
    {
        $board = $this->emptyBoard();

        foreach (['a', 'b', 'c'] as $suffix) {
            $board->player(0)->base->add(new CardInstance('p0:' . $suffix, self::UNIT, 0, 0, ZoneId::Base));
        }

        return $board;
    }

    /** Une unité à la Base et deux au Battlefield 0 — de quoi éprouver la 355.11. */
    private function boardWithUnitsAtTwoLocations(): Boardgame
    {
        $board = $this->emptyBoard();
        $board->player(0)->base->add(new CardInstance('p0:base', self::UNIT, 0, 0, ZoneId::Base));

        $battlefield = new Battlefield(new CardInstance('bf:0', self::UNIT, 0, 0, ZoneId::Battlefield));
        $battlefield->units->add(new CardInstance('p0:bf0-a', self::UNIT, 0, 0, ZoneId::Battlefield));
        $battlefield->units->add(new CardInstance('p0:bf0-b', self::UNIT, 0, 0, ZoneId::Battlefield));

        $board->setBattlefields([$battlefield]);

        return $board;
    }
}
