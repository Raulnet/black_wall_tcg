<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\DerivedStat;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\MightComparison;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Service\GameSetup\DamageSource;
use App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape;
use App\Plugin\Riftbound\Service\GameSetup\UnreadableDerivedAmount;
use PHPUnit\Framework\TestCase;

/**
 * **359.3.f.4 / 478 — la FORME d'un montant dérivé** (task-101, tranche 2).
 *
 * ```
 * 359.3.f.4. Some references are to information that is dependent on the game state at the time the
 *            instruction is being executed… This information is checked on execution of the
 *            referencing instruction.
 * 478.       The layers are applied repeatedly until all effects operating on objects have been
 *            applied once and no changes have been processed.
 * ```
 *
 * <a id="ce-quil-tient"></a>
 * Ce fichier tient la GRAMMAIRE — ce que le lecteur accepte et sous quel NOM il refuse le reste.
 * Ce que la recette **fait** au plateau est éprouvé ailleurs, chez `EffectExecutorTest`
 * `#la-might-est-courante` (la Might courante, le compte, la source absente) et chez
 * `RiftboundLayersResolverTest` (le montant d'une passive, relu à chaque passe du point fixe).
 *
 * <a id="le-drapeau-est-une-regle"></a>
 * **Le drapeau `$allowsMight` porte une décision de RÈGLE**, et c'est le seul point de ce lecteur
 * qui ne soit pas une lecture de forme : une population de RÉSOLUTION se lit une fois, hors de
 * toute couche ; une population de PASSIVE est relue à chaque passe de la 478, donc y lire une
 * Might relancerait le point fixe sur lui-même.
 */
final class RiftboundDerivedAmountTest extends TestCase
{
    /**
     * **359.3.f.1 / 710 — « *deal damage equal to my Might* »** (`Yasuo, Remorseful`), la forme que
     * la règle donne elle-même en exemple.
     */
    public function test_a_stat_reference_to_the_source_reads_the_current_might(): void
    {
        $derived = DerivedAmountShape::read(self::sourceMight(), allowsMight: true);

        self::assertSame(DerivedStat::Might, $derived->stat);
        self::assertNull($derived->population, 'une stat n’est pas un compte');
        self::assertSame('stat:might:source', $derived->describe());
    }

    /**
     * **359.3.e.13 — le coût d'une carte DÉFAUSSÉE se lit sur le rang qui l'a prise** (task-144,
     * {@see DerivedAmountShape} `#le-cout-de-la-defaussee`).
     *
     * `Get Excited!` (ogn-008-298) est l'unique occupant du corpus : « *Discard 1, then deal its
     * Energy cost as damage* ». La réponse de la 423.1.a fige la carte au rang de la défausse,
     * donc la liaison se résout comme une cible ; sans table de liaisons, elle est refusée par son
     * nom (`:unbound`, 359.3.e.14 ne regarde jamais en avant).
     */
    public function test_a_stat_reference_to_a_discarded_card_reads_the_rank_that_took_it(): void
    {
        $node = self::sourceMight();
        $node['stat'] = 'energy_cost';
        $node['of']['reference'] = ['role' => 'target_binding', 'targetBindingId' => 'discarded_card_1'];

        self::assertEquals(
            \App\Plugin\Riftbound\Game\Effect\DerivedAmount::ofBoundStat(0, DerivedStat::EnergyCost),
            DerivedAmountShape::read($node, allowsMight: true, bindings: ['discarded_card_1' => 0]),
        );
        $this->assertRefusal('stat_ref:energy_cost:unbound', $node, allowsMight: true);

        $node['of']['reference'] = ['role' => 'self'];
        $this->assertRefusal('stat_ref:energy_cost:self', $node, allowsMight: true);
    }

    /**
     * **355.9 — « *draw 1 for each of your Mighty units* »** (`Kadregrin the Infernal`) : le facteur
     * imprimé et la population, dont « *Mighty* » est une borne de Might (708).
     */
    public function test_a_counted_amount_reads_its_factor_and_its_population(): void
    {
        $derived = DerivedAmountShape::read(self::mightyUnits(1), allowsMight: true);

        self::assertSame(1, $derived->factor);
        self::assertNotNull($derived->population);
        self::assertNotNull($derived->population->mightBound);
        self::assertSame(['unit'], $derived->population->cardTypeIds);
        self::assertSame(TargetController::Friendly, $derived->population->controller);
        self::assertSame(MightComparison::AtLeast, $derived->population->mightBound->operator);
        self::assertSame(5, $derived->population->mightBound->constant, '708 — « *Mighty* » vaut 5');
    }

    /**
     * **478 — une population de PASSIVE ne lit AUCUNE Might** (`#le-drapeau-est-une-regle`), et le
     * refus le nomme plutôt que de compter à moitié.
     */
    public function test_a_passive_population_refuses_a_might_bound_by_its_name(): void
    {
        $this->assertRefusal('count:filter:might', self::mightyUnits(1), allowsMight: false);
    }

    /**
     * **704 — une population de passive peut lire un état STOCKÉ** (`Sett, Kingpin`), qui ne
     * traverse aucune couche : c'est la contrepartie du test précédent.
     */
    public function test_a_passive_population_reads_a_stored_state_and_a_here(): void
    {
        $node = self::mightyUnits(1);
        $node['right']['of']['filter']['namedConditions'] = ['is_buffed', 'is_at_my_battlefield'];

        $derived = DerivedAmountShape::read($node, allowsMight: false);

        self::assertNotNull($derived->population);
        self::assertSame(TargetState::Buffed, $derived->population->state);
        self::assertTrue($derived->population->atSourceLocation, '359.3.f.1 — « *here* »');
    }

    /** **Le mot-clef IMPRIMÉ d'une population** (`Petal Pixie`), lu sur la couche 0. */
    public function test_a_population_reads_a_printed_keyword(): void
    {
        $node = self::mightyUnits(1);
        $node['right']['of']['filter']['namedConditions'] = [];
        $node['right']['of']['filter']['hasKeywordIds'] = ['temporary'];

        $derived = DerivedAmountShape::read($node, allowsMight: false);

        self::assertNotNull($derived->population);
        self::assertSame(TriggeredKeyword::Temporary, $derived->population->keyword);
    }

    /**
     * **141.1.a.1 — un Battlefield est une CASE et non un objet posé dessus**, donc le balayage du
     * Board ne le trouverait pas : le compte vaudrait zéro en silence.
     *
     * `Right of Conquest` (unl-015-219, task-179) et `Seat of Power` (sfd-217-221) l'ont quittée
     * pour un fait du JOUEUR (`PlayerStat` `#tous-les-battlefields`) ; une population de lieux SANS
     * camp — « *each battlefield* » — garde le refus du type.
     */
    public function test_a_population_of_battlefields_is_refused_by_its_type(): void
    {
        $node = self::mightyUnits(1);
        $node['right']['of']['filter']['cardTypeIds'] = ['battlefield'];
        $node['right']['of']['filter']['namedConditions'] = [];
        $node['right']['of']['filter']['controller'] = null;

        $this->assertRefusal('count:filter:type:battlefield', $node, allowsMight: true);
    }

    /**
     * **`multiply` SEUL** ({@see \App\Plugin\Riftbound\Game\Effect\DerivedAmount}
     * `#toujours-multiply`) : les 15 nœuds `binary` du corpus l'écrivent tous, et un `add`
     * demanderait deux montants dérivés dans une même recette — forme sans occupant.
     */
    public function test_any_operation_other_than_multiply_is_refused_by_its_name(): void
    {
        $node = self::mightyUnits(1);
        $node['op'] = 'add';

        $this->assertRefusal('binary:add', $node, allowsMight: true);
    }

    /** Une sorte de montant que ce lecteur ne connaît pas garde son propre nom. */
    public function test_an_unknown_amount_kind_is_refused_by_its_kind(): void
    {
        $this->assertRefusal('chosen_amount', ['kind' => 'chosen_amount'], allowsMight: true);
    }

    /**
     * **Une passive ne lit AUCUNE stat de sa source** : ce serait la dépendance de la 480-481, que
     * `LayersResolver` `#snapshotting` déclare sans producteur.
     */
    public function test_a_passive_refuses_a_stat_reference_by_its_name(): void
    {
        $this->assertRefusal('stat_ref:passive', self::sourceMight(), allowsMight: false, allowsStat: false);
    }

    /**
     * **418 / 359.3.f.1 — sous un FRAPPEUR désigné, « *its* » le désigne** (task-121).
     *
     * La forme non marquée (`role: self`) est celle que `Last Breath` et `Strike Down` écrivent
     * pour « ***It** deals damage equal to **its** Might* ». La 359.3.f.1 met « *my* » et « *its* »
     * dans la même phrase et leur donne deux référents possibles — la source, **ou une cible** —,
     * donc c'est le frappeur qui décide ({@see DerivedAmountShape} `#deux-ecritures-un-referent`).
     */
    public function test_an_unmarked_stat_follows_the_damage_source_when_there_is_one(): void
    {
        $derived = DerivedAmountShape::read(
            self::sourceMight(),
            allowsMight: true,
            dealtBy: new DamageSource(3, 'binding_158'),
        );

        self::assertSame(DerivedStat::Might, $derived->stat);
        self::assertSame(3, $derived->subjectStep, 'le rang du pas qui a désigné le frappeur');
        self::assertSame('stat:might:bound:3', $derived->describe());
    }

    /**
     * **Le `target_binding` que 13 nœuds du corpus écrivent est lu quand il REDIT le frappeur** —
     * « *They deal damage equal to **their** Mights to each other* ».
     */
    public function test_a_binding_that_names_the_striker_reads_it(): void
    {
        $derived = DerivedAmountShape::read(
            self::boundMight('binding_50'),
            allowsMight: true,
            dealtBy: new DamageSource(0, 'binding_50'),
        );

        self::assertSame('stat:might:bound:0', $derived->describe());
    }

    /**
     * **Une liaison qui CONTREDIT le frappeur est refusée par son nom** : « *its* » et celui qui
     * frappe nommeraient deux objets, et en choisir un serait inventer le nombre.
     *
     * **Zéro occupant au corpus** — les 17 nœuds à `source` nomment tous la même liaison des deux
     * côtés —, et c'est la garde qui le tient fermé.
     */
    public function test_a_binding_that_contradicts_the_striker_is_refused_by_its_name(): void
    {
        try {
            DerivedAmountShape::read(
                self::boundMight('binding_51'),
                allowsMight: true,
                dealtBy: new DamageSource(0, 'binding_50'),
            );
        } catch (UnreadableDerivedAmount $refusal) {
            self::assertSame('stat_ref:might:dealt_by_other', $refusal->detail);

            return;
        }

        self::fail('une liaison qui contredit le frappeur aurait dû être refusée');
    }

    /**
     * **Sans frappeur, un `target_binding` se lit sur le rang qui l'a désigné — s'il en a un**
     * (task-157, `Stormbringer`, `DerivedAmountShape` `#la-might-dun-designe`) : une liaison
     * qu'aucun rang ne résout garde son refus, sous le nom qui dit ce qui manque.
     */
    public function test_a_binding_without_a_striker_is_still_refused_by_its_role(): void
    {
        $this->assertRefusal('stat_ref:might:target_binding:unbound', self::boundMight('binding_50'), allowsMight: true);

        $read = DerivedAmountShape::read(self::boundMight('binding_50'), allowsMight: true, bindings: ['binding_50' => 0]);
        self::assertSame(0, $read->subjectStep, 'rule 359.3.e.14');
    }

    /** @return array<string, mixed> */
    private static function boundMight(string $bindingId): array
    {
        return [
            'kind' => 'stat_ref',
            'stat' => 'might',
            'of' => [
                'determiner' => 'self',
                'filter' => [],
                'reference' => ['role' => 'target_binding', 'targetBindingId' => $bindingId],
            ],
            'aggregation' => null,
        ];
    }

    private function assertRefusal(
        string $detail,
        mixed $node,
        bool $allowsMight,
        bool $allowsStat = true,
    ): void {
        try {
            DerivedAmountShape::read($node, $allowsMight, $allowsStat);
        } catch (UnreadableDerivedAmount $refusal) {
            self::assertSame($detail, $refusal->detail);

            return;
        }

        self::fail(sprintf('la forme « %s » aurait dû être refusée', $detail));
    }

    /** @return array<string, mixed> */
    private static function sourceMight(): array
    {
        return [
            'kind' => 'stat_ref',
            'stat' => 'might',
            'of' => ['determiner' => 'self', 'filter' => [], 'reference' => ['role' => 'self']],
            'aggregation' => null,
        ];
    }

    /** @return array<string, mixed> */
    private static function mightyUnits(int $factor): array
    {
        return [
            'kind' => 'binary',
            'op' => 'multiply',
            'left' => ['kind' => 'constant', 'amount' => $factor],
            'right' => [
                'kind' => 'count',
                'of' => [
                    'bindingId' => null,
                    'determiner' => 'each',
                    'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'],
                        'tags' => [],
                        'lacksTags' => [],
                        'controller' => 'friendly',
                        'namedConditions' => ['is_mighty'],
                        'lacksNamedConditions' => [],
                        'hasKeywordIds' => [],
                        'excludes' => null,
                        'statComparisons' => [],
                        'hasNamedTag' => null,
                    ],
                    'zone' => null,
                    'reference' => null,
                ],
            ],
        ];
    }
}
