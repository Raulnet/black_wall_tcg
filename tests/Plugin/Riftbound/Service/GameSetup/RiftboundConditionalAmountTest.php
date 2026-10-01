<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\CountMatches;
use App\Plugin\Riftbound\Game\Effect\Condition\PhaseIs;
use App\Plugin\Riftbound\Game\Effect\Condition\SubjectHasState;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\TestCase;

/**
 * **359.3.e / 359.3.f.4 — « *Deal 2. If it's attacking, deal 4 instead.* » est UN pas** (task-116).
 *
 * ```
 * 359.3.f.4. Some references are to information that is dependent on the game state at the time the
 *            instruction is being executed… This information is checked on execution of the
 *            referencing instruction.
 * ```
 *
 * <a id="ce-quil-tient"></a>
 * Ce fichier tient la FUSION — que deux nœuds du CardAst deviennent un pas, ce que sa recette
 * porte, et sous quel NOM le compilateur refuse ce qui n'est pas un simple nombre de rechange. Ce
 * que la recette **fait** au plateau est éprouvé chez `EffectExecutorTest`
 * `#le-montant-conditionnel`.
 *
 * <a id="sur-le-corpus"></a>
 * ## Il lit le CORPUS, à la différence de {@see RiftboundEffectCompilerTest}
 *
 * Les artefacts écrits à la main servent à produire un motif de refus qu'aucune carte ne
 * déclenche ; ici la question est l'inverse — **ces sept cartes-là** sont la raison d'être de la
 * tranche, et un artefact recopié à la main aurait éprouvé ma recopie plutôt que la carte. Les
 * deux fichiers sont donc complémentaires, et c'est la stance de `RiftboundPlayableCardsTest`
 * `#deux-listes` : ce qui porte sur le corpus se mesure sur le corpus.
 */
final class RiftboundConditionalAmountTest extends TestCase
{
    /**
     * **355.9 / 359.3.e — « *Deal 4. If you control 7 or more runes, deal 7 instead.* »**
     * (`Siphoning Strike`, ven-146-166).
     *
     * La condition ne parle d'AUCUN objet : c'est un compte de population (task-84), donc ni rang
     * lié ni source. Les deux nombres de la carte voyagent ensemble, et le rang du pas ne bouge
     * pas — la cible reste celle que la 355.15 fige au rang 0.
     */
    public function test_a_count_chooses_between_the_two_printed_numbers(): void
    {
        $steps = $this->stepsOf('ven-146-166');

        self::assertSame(ExecutableEffect::DealDamage, $steps[0]->effect);
        self::assertNull($steps[0]->amount, '359.3.f.4 — le nombre imprimé vit dans la recette');

        $derived = $steps[0]->derivedAmount;
        self::assertNotNull($derived);
        self::assertInstanceOf(CountMatches::class, $derived->condition);
        self::assertSame(7, $derived->ifTrue);
        self::assertSame(4, $derived->ifFalse);
        self::assertNull($derived->subjectStep, 'un compte ne parle d’aucun objet');
        self::assertFalse($derived->readsSource);
    }

    /**
     * **464.2.c.3 / 359.3.e.14 — « *Deal 2. If it's attacking, deal 4 instead.* »**
     * (`Sudden Storm`, sfd-017-221).
     *
     * Le « *it* » est la cible du pas lui-même (359.3.e.14), donc le sujet est le rang **0** — le
     * rang du pas fusionné, et c'est exactement ce que le ⚖️ n°1 protège : deux pas auraient
     * demandé deux fois la cible que la carte fait désigner une fois.
     */
    public function test_a_designation_reads_the_target_of_the_step_itself(): void
    {
        $steps = $this->stepsOf('sfd-017-221');

        self::assertCount(1, $steps, '359.3.e — un « instead » ne fait pas un pas de plus');

        $derived = $steps[0]->derivedAmount;
        self::assertNotNull($derived);
        self::assertInstanceOf(SubjectHasState::class, $derived->condition);
        self::assertSame(TargetState::Attacker, $derived->condition->state);
        self::assertSame(4, $derived->ifTrue);
        self::assertSame(2, $derived->ifFalse);
        self::assertSame(0, $derived->subjectStep, '359.3.e.14 — « *it* » est la cible du rang 0');
        self::assertNotNull($steps[0]->requirement, '355.8 — la cible se désigne toujours une fois');
    }

    /**
     * **441.2 — « *Give a unit +2 [M] this turn. If it's [Empowered], give it +4 instead.* »**
     * (`Guttural Roar`, ven-072-166) : la fusion vaut pour un MODIFICATEUR comme pour une Game
     * Action, le montant étant le même champ.
     */
    public function test_a_modifier_carries_a_conditional_amount_too(): void
    {
        $steps = $this->stepsOf('ven-072-166');

        self::assertCount(1, $steps);
        self::assertInstanceOf(ModifierInstruction::class, $steps[0]->effect);

        $derived = $steps[0]->derivedAmount;
        self::assertNotNull($derived);
        self::assertInstanceOf(SubjectHasState::class, $derived->condition);
        self::assertSame(TargetState::Empowered, $derived->condition->state);
        self::assertSame(4, $derived->ifTrue);
        self::assertSame(2, $derived->ifFalse);
        self::assertSame(0, $derived->subjectStep);
    }

    /**
     * **304 / 315 — « *[Deathknell] Draw 1. If it's your Beginning Phase, draw 2 instead.* »**
     * (`LeBlanc, Fragmented`, unl-172-219).
     *
     * Elle éprouve les deux choses que cette carte a coûtées : la condition ne parle d'aucun objet
     * — donc elle traverse le *look-back* d'un Deathknell (`RiftboundEffectCompiler`
     * `#look-back-porte-sur-un-objet`) — et « *your* » est dans le prédicat, pas à côté.
     */
    public function test_a_phase_is_readable_even_under_a_deathknell_look_back(): void
    {
        $compiled = $this->compiler()->compile('unl-172-219');

        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);

        $steps = $this->triggeredSteps('unl-172-219');
        self::assertCount(1, $steps);
        self::assertSame(ExecutableEffect::Draw, $steps[0]->effect);

        $derived = $steps[0]->derivedAmount;
        self::assertNotNull($derived);
        self::assertInstanceOf(PhaseIs::class, $derived->condition);
        self::assertSame(Phase::Beginning, $derived->condition->phase);
        self::assertSame(2, $derived->ifTrue);
        self::assertSame(1, $derived->ifFalse);
        self::assertNull($derived->subjectStep);
        self::assertFalse($derived->readsSource, '304 — la phase ne parle d’aucun objet');
    }

    /**
     * **429.1 / 429.2 — un `[Add]` garde son refus, et il le garde par SON nom.**
     *
     * `Platewyrm Egg` (ven-075-166) écrit « *[Add] [1]. If this is [Empowered], [Add] [2]
     * instead.* ». La capacité ne traverse pas la Chain (429.2) et son montant est recomposé
     * ailleurs à partir d'un ENTIER lu sur l'artefact ({@see
     * \App\Plugin\Riftbound\Service\GameSetup\RiftboundActivatedAdds}) : une recette n'y a nulle
     * part où vivre, et la compiler ferait diverger ce que l'offre annonce de ce que la résolution
     * crédite.
     */
    public function test_an_add_resource_keeps_its_refusal_under_its_own_name(): void
    {
        $this->assertRefusal('ven-075-166', EffectCompilationRefusal::UnsupportedEffect, 'add_resource:conditional');
    }

    /**
     * **811 — une carte CACHÉE n'a aucun producteur**, donc `Monster Harpoon` (unl-014-219) reste
     * refusée : « *Deal 2. If you control a facedown card, deal 4 instead.* »
     *
     * Le refus porte le NOM de la condition qui bute et la FAMILLE qui la demandait, ce qui le
     * garde compté par `riftbound:effects:coverage` — un Hide écrit rouvrirait cette ligne seule.
     */
    public function test_a_facedown_card_keeps_its_refusal(): void
    {
        $this->assertRefusal(
            'unl-014-219',
            EffectCompilationRefusal::UnsupportedNode,
            'conditional:replaces_previous:existence:named_conditions',
        );
    }

    /**
     * <a id="tools-of-empire"></a>
     * **`Tools of Empire` (ven-077-166) N'ENTRE PAS, et son obstacle n'est pas le « *instead* ».**
     *
     * C'est l'ÉCART au cadrage, mesuré : le dossier la comptait parmi les huit cartes « à obstacle
     * unique », et elle en porte un second — la cible de sa branche est écrite `determiner: "a"`
     * **avec** une `reference: target_binding`, c'est-à-dire « désigne une unité » et « c'est
     * celle-là » dans le même nœud. `Guttural Roar` écrit la même phrase en `determiner: "self"`,
     * et c'est cette forme-là que le lecteur de cibles admet.
     *
     * La différence est un fait de GRAMMAIRE et non de moteur : la rapprocher demanderait de
     * toucher au CardAst, ce que cette tranche ne fait pas. Le refus est donc celui du lecteur de
     * cibles, laissé tel quel et nommé ici pour qu'on ne le redécouvre pas.
     */
    public function test_tools_of_empire_stops_on_its_target_shape_and_not_on_the_instead(): void
    {
        // **Levé par la task-170** : le lecteur de cibles admet désormais une liaison dont le filtre
        // ne recopie QUE le type de son antécédent (`RiftboundEffectCompiler` `#le-type-qui-departage`),
        // donc la carte compile — et l'« *instead* » est bien un montant conditionnel 4/2.
        $compiled = $this->compiler()->compile('ven-077-166');

        self::assertTrue($compiled->isExecutable);
    }

    private function assertRefusal(string $cardId, EffectCompilationRefusal $refusal, string $detail): void
    {
        $compiled = $this->compiler()->compile($cardId);

        self::assertFalse($compiled->isExecutable);
        self::assertSame($refusal, $compiled->refusal);
        self::assertSame($detail, $compiled->detail);
    }

    /**
     * @return list<\App\Plugin\Riftbound\Game\Effect\EffectStep>
     */
    private function stepsOf(string $cardId): array
    {
        $compiled = $this->compiler()->compile($cardId);

        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);

        return $compiled->effect->steps;
    }

    /**
     * Les pas de la capacité DÉCLENCHÉE d'une carte — le Deathknell de LeBlanc n'est pas l'effet
     * que `compile()` rend, qui est celui de la carte jouée.
     *
     * @return list<\App\Plugin\Riftbound\Game\Effect\EffectStep>
     */
    private function triggeredSteps(string $cardId): array
    {
        $listeners = $this->compiler()->listeners($cardId);

        self::assertNotSame([], $listeners);

        $compiled = $this->compiler()->compileAbility($cardId, $listeners[0]->abilityIndex);

        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertNotNull($compiled->effect);

        return $compiled->effect->steps;
    }

    private function compiler(): RiftboundEffectCompiler
    {
        $knowledge = __DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader($knowledge),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }
}
