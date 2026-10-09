<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\ChosenReplacementShape;
use App\Plugin\Riftbound\Service\GameSetup\CostModifierShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\EmpoweredAbility;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **828 — l'Empowered Ability, mesurée sur le CORPUS** (task-41, tranche 3).
 *
 * ```
 * 828.1.b.1. [Empowered] > [Text] is functionally short for "While I have the Empowered status,
 *            this card gains '[Text]'."
 * 828.1.c.   As long as the source has the Empowered status, the Dependent Ability will be active.
 * 363.       Passive Abilities apply as long as their source is on the board.
 * ```
 *
 * <a id="rien-nest-fabrique"></a>
 * ## Aucun artefact n'est écrit à la main, et c'est ce qui rend la mesure vraie
 *
 * Les quarante-quatre Dependent Abilities du corpus sont lues telles que la grammaire les produit.
 * C'est la discipline de `RiftboundUseRestrictionTest` `#rien-nest-synthetique` : un `[Empowered] >`
 * est **déplié** par la grammaire depuis un chevron, donc un artefact retapé aurait éprouvé la
 * forme qu'on croit et non celle qui existe.
 *
 * Ce qui est **fabriqué** ici est le seul objet que le corpus ne porte pas : une carte dont le
 * `[Text]` est d'une forme que ce moteur refuse. Chaque refus est donc nommé par une carte réelle
 * quand il en existe une, et par un nœud minimal sinon.
 *
 * <a id="ce-que-ce-fichier-ne-tient-pas"></a>
 * ## Ce qu'il ne tient PAS, et où ça se tient
 *
 * L'**application** des accords vit dans `LayersResolverTest` et `KeywordsResolverTest` (sans base,
 * sur une source déclarée) ; l'**oreille conditionnelle** dans `RiftboundTriggerDetectorTest`
 * `#loreille-est-conditionnelle` ; le **cycle complet** sur le chemin HTTP dans
 * `GameSessionEmpowerTest`. Ici on tient ce que la **lecture** rend, et le fait que le compilateur
 * et la source d'imprimés en tirent la même chose.
 */
final class RiftboundEmpoweredAbilityTest extends TestCase
{
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** `Kinkou Lifeblade` — « *[Empowered] > I have +1 [M] and [Ganking]* », les DEUX couches. */
    private const BOTH_LAYERS = 'ven-093-166';

    /** `Punching Poro` — « *[Empowered] > I have +1 [M]* », la forme la plus fréquente (15 nœuds). */
    private const ARITHMETIC_ONLY = 'ven-007-166';

    /** `Shadow Fiend` — « *[Empowered] > I have [Assault 3]* », la couche Ability seule. */
    private const KEYWORD_ONLY = 'ven-014-166';

    /** `Covert Informant` — « *[Empowered] > When I move, draw 1* », un `[Text]` DÉCLENCHÉ. */
    private const TRIGGERED = 'ven-057-166';

    /**
     * **La mesure d'entrée, verrouillée** : 44 Dependent Abilities sur 40 cartes, toutes au Rules
     * Text et toutes de sujet `self`.
     *
     * <a id="la-mesure"></a>
     * Ces quatre nombres décident de tout ce que la tranche a écrit, et chacun est une décision
     * qu'un chiffre différent aurait renversée :
     *
     * | Ce qui est compté | Ce qu'il autorise |
     * |---|---|
     * | **44** capacités sur **40** cartes | une carte peut en porter deux, donc le rang reste une adresse |
     * | **44** au Rules Text, **0** en section 136 | `empoweredGrants()` peut ne lire que `abilities` (136.2.b) |
     * | **44** de sujet `self` | `isDependentAbility()` peut exiger la source sans rien écarter |
     * | **0** durée autre que `permanent` | 363 — une passive n'a pas de durée, et le refus ne coûte rien |
     */
    public function test_the_corpus_carries_exactly_these_dependent_abilities(): void
    {
        $this->skipWithoutCorpus();

        $abilities = 0;
        $cards = [];
        $sections = [];

        foreach ($this->corpusIds() as $cardId) {
            $artifact = $this->artifact($cardId);

            foreach (['abilities', 'effectTextAbilities'] as $section) {
                foreach (($artifact[$section] ?? []) as $ability) {
                    if (!is_array($ability) || !EmpoweredAbility::isDependentAbility($ability)) {
                        continue;
                    }

                    ++$abilities;
                    $cards[$cardId] = true;
                    $sections[$section] = ($sections[$section] ?? 0) + 1;
                }
            }
        }

        // **45 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        // **43 depuis la task-200 : « *While I'm [Empowered] three times* » (`Kayle, Justified` ×2) est un
        // COMPTE (441.1.c.1), plus le booléen `is_empowered` — la passive quitte la famille.**
        self::assertSame(43, $abilities, 'rule 828.1 : les Dependent Abilities du corpus');
        self::assertSame(39, count($cards), 'quatre cartes en portent deux');
        self::assertSame(['abilities' => 43], $sections, 'rule 136.2.b : aucune en section 136 (`#la-mesure`)');
    }

    /**
     * **828.1.b.1 — le SUJET est vérifié, et pas seulement le nom de la condition.**
     *
     * `is_empowered` sur une **autre** unité est une condition de plateau que ce moteur ne sait pas
     * lire ; l'accepter ferait appliquer un bonus que rien n'a mesuré. Le test confronte les deux
     * bouts sur le corpus entier — ce que le lecteur a retenu, et ce que l'artefact écrit — plutôt
     * que de le promettre en prose, comme `RiftboundUseRestrictionTest` le fait pour la négation.
     */
    public function test_every_dependent_ability_of_the_corpus_names_its_own_source(): void
    {
        $this->skipWithoutCorpus();

        $subjects = [];

        foreach ($this->corpusIds() as $cardId) {
            foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
                if (!is_array($ability) || !EmpoweredAbility::isDependentAbility($ability)) {
                    continue;
                }

                $of = $ability['condition']['of'] ?? [];
                $subjects[($of['determiner'] ?? '?').'/'.($of['reference']['role'] ?? 'null')] = true;
            }
        }

        self::assertSame(['self/self'], array_keys($subjects), 'rule 828.1.b.1 : « *this card* »');
    }

    /**
     * **828.1.b.1 / 477.3 — « *I have +1 [M]* » devient un accord d'Arithmetic**, et rien d'autre.
     */
    public function test_an_arithmetic_text_yields_one_increase(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::ARITHMETIC_ONLY);

        self::assertCount(1, $grants);
        self::assertSame(EffectLayer::Arithmetic, $grants[0]->layer);
        self::assertSame(ModifierOperation::Increase, $grants[0]->operation);
        self::assertSame(1, $grants[0]->amount);
        self::assertNull($grants[0]->keyword);
    }

    /**
     * **828.1.b.1 / 477.2 — « *I have [Assault 3]* » devient un accord de la couche Ability**, avec
     * son X (807.1.a) et jamais l'implicite de la 807.1.b.3.
     */
    public function test_a_keyword_text_yields_one_grant_with_its_value(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::KEYWORD_ONLY);

        self::assertCount(1, $grants);
        self::assertSame(EffectLayer::Ability, $grants[0]->layer);
        self::assertSame(MightKeyword::Assault, $grants[0]->keyword);
        self::assertSame(3, $grants[0]->amount);
    }

    /**
     * **Les DEUX couches d'un même `[Empowered] >`** — la forme de sept cartes du corpus, et la
     * seule source du résolveur qui traverse la 477.2 et la 477.3 d'un coup (`LayersResolver`
     * `#cinq-sources`).
     *
     * **Le mot-clef redondant porte 0 et non 1** (810.2) : un X sur une famille que la 807.2 ne
     * somme pas entrerait dans un calcul de Might, ce que `ContinuousGrant` `#coherence` refuse à
     * la construction.
     */
    public function test_a_sequence_yields_one_grant_per_layer(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::BOTH_LAYERS);

        self::assertCount(2, $grants);
        self::assertSame(EffectLayer::Arithmetic, $grants[0]->layer);
        self::assertSame(1, $grants[0]->amount);
        self::assertSame(MoveKeyword::Ganking, $grants[1]->keyword);
        self::assertSame(0, $grants[1]->amount, 'rule 810.2 : un mot-clef redondant n’a pas de X');
    }

    /**
     * **828.1.d — un `[Text]` DÉCLENCHÉ n'accorde rien en continu**, il écoute.
     *
     * Les deux moitiés sont affirmées ensemble parce qu'elles se contredisent : `triggeredIn()`
     * rend le nœud, donc `empoweredGrants()` doit rendre `[]` — un accord tiré d'un déclenchement
     * appliquerait en permanence ce que la carte ne fait qu'à un moment.
     */
    public function test_a_triggered_text_grants_nothing_and_yields_its_node(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->dependentAbilityOf(self::TRIGGERED);

        self::assertNotNull(EmpoweredAbility::triggeredIn($ability), 'rule 828.1.d');
        self::assertSame([], $this->printed()->empoweredGrants($this->unit(self::TRIGGERED)));
    }

    /**
     * **La lecture du COMPILATEUR et celle de la SOURCE rendent la même chose** — le seul défaut
     * qu'une tranche comme celle-ci puisse produire.
     *
     * Une carte acceptée par le compilateur dont le résolveur n'appliquerait rien serait jouable en
     * promettant un texte muet ; l'inverse appliquerait un accord sur une carte refusée. Les deux
     * passent par `EmpoweredAbility` (`#un-seul-lecteur`), et ce test le **constate** sur le corpus
     * entier plutôt que de s'en remettre à la lecture.
     */
    public function test_the_compiler_and_the_printed_source_agree_on_the_whole_corpus(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $printed = $this->printed();
        $disagreements = [];

        foreach ($this->corpusIds() as $cardId) {
            $carries = false;
            foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
                $carries = $carries
                    || (is_array($ability)
                        && EmpoweredAbility::isDependentAbility($ability)
                        && EmpoweredAbility::triggeredIn($ability) === null
                        // task-195 — une remise sous `[Empowered] >` est lue par le coût, pas par les
                        // accords (`EmpoweredAbility` `#lenveloppe`).
                        && !CostModifierShape::isCostAbility($ability)
                        // task-197 — un Replacement « *that chooses me* » est lu à l'instruction, pas par les
                        // accords (`ChosenReplacementShape`, `EffectExecutor` `#remplacer-ce-qui-me-choisit`).
                        && !ChosenReplacementShape::reads($ability)
                        // task-199 — un `[Text]` qui vise une POPULATION est lu par la passive amie
                        // (`EmpoweredAbility` `#une-population-sous-lenveloppe`), pas par `empoweredGrants()`.
                        && !EmpoweredAbility::targetsAPopulation($ability)
                        // task-200 — une ACTIVÉE sous l'enveloppe est lue par l'offre
                        // (`EmpoweredAbility` `#une-activee-sous-lenveloppe`), pas par `empoweredGrants()`.
                        && EmpoweredAbility::activatedIn($ability) === null
                        // task-207 — des restrictions et des amplificateurs de population sont lus par `Counter` et
                        // l'exécuteur (`EmpoweredAbility` `#deux-populations-sous-lenveloppe`), pas par `empoweredGrants()`.
                        && !EmpoweredAbility::readsPopulations($ability));
            }

            if (!$carries || !$compiler->compile($cardId)->isExecutable) {
                continue;
            }

            // Une carte EXÉCUTABLE dont le `[Text]` accorde en continu doit accorder quelque chose :
            // le compilateur ne l'aurait pas acceptée autrement.
            if ($printed->empoweredGrants($this->unit($cardId)) === []) {
                $disagreements[] = $cardId;
            }
        }

        self::assertSame([], $disagreements, 'rule 828.1.b.1 : `#un-seul-lecteur`');
    }

    /**
     * **Chaque `[Text]` non servi est refusé PAR SON NOM**, et le préfixe `static:empowered:` le
     * range à part des 146 passives de la task-43.
     *
     * @param array<string, mixed> $text
     */
    #[DataProvider('unsupportedTexts')]
    public function test_an_unsupported_text_is_refused_by_its_name(array $text, string $detail): void
    {
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage($detail);

        EmpoweredAbility::grantsIn(['kind' => 'static', 'modifier' => $text]);
    }

    /**
     * Les formes que le corpus porte et que ce moteur n'applique pas, plus celles qu'il refuse
     * d'avance parce que la 363 les exclut.
     *
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unsupportedTexts(): iterable
    {
        // 828.1.b.1 — un `[Text]` peut être n'importe quelle capacité, et ce moteur en applique
        // deux couches. Les cinq sortes ci-dessous sont celles que les 44 du corpus portent.
        yield 'replacement' => [['kind' => 'replacement'], 'static:empowered:replacement'];
        yield 'cost_modifier' => [['kind' => 'cost_modifier'], 'static:empowered:cost_modifier'];
        yield 'activated' => [['kind' => 'activated'], 'static:empowered:activated'];

        // 828.1.b.1 — « *this card gains* » : un `each` demanderait de balayer le plateau à chaque
        // lecture de Might, ce qui est le chantier de la task-43.
        yield 'target:each' => [
            self::modifier(['target' => ['determiner' => 'each']]),
            'static:empowered:target:each',
        ];

        // 363 — une passive s'applique tant que sa source est là, ce qui n'est pas une durée.
        yield 'duration:this_turn' => [
            self::modifier(['duration' => ['kind' => 'this_turn', 'condition' => null]]),
            'static:empowered:duration:this_turn',
        ];

        // 477.3.a nomme trois attributs et ce résolveur n'en lit qu'un.
        yield 'attribute' => [
            self::modifier(['attribute' => 'bonus_damage']),
            'static:empowered:attribute:bonus_damage',
        ];

        // Un montant dérivé du plateau, refusé comme celui d'un `modifier` de résolution. Les DEUX
        // couches le refusent, et chacune sous SON nom : le X d'un mot-clef (807.1.a) et le montant
        // d'une hausse (477.3) ne se lisent pas au même endroit.
        yield 'amount:stat_ref' => [
            self::modifier(['attribute' => 'might', 'amount' => ['kind' => 'stat_ref']]),
            'static:empowered:amount:stat_ref',
        ];
        yield 'grant_keyword:amount:stat_ref' => [
            self::modifier(['amount' => ['kind' => 'stat_ref']]),
            'static:empowered:grant_keyword:amount:stat_ref',
        ];

        // 828.1.d — un déclenchement niché dans une `sequence` n'a aucun rang à lui
        // (`EmpoweredAbility` `#triggeredIn`).
        yield 'triggered dans une sequence' => [
            ['kind' => 'sequence', 'steps' => [['kind' => 'triggered']]],
            'static:empowered:triggered',
        ];
    }

    /**
     * **Un mot-clef qu'aucune famille n'applique garde SON refus** — `unsupported_keyword` et non
     * `static:empowered:*`.
     *
     * ⚠️ **IL PORTAIT SUR `[Deflect]` JUSQU'AU 2026-09-07** — huit nœuds du corpus l'accordent sous
     * un chevron —, et il est **tombé avec le lecteur du surcoût**, exactement comme ce docblock
     * l'annonçait : la task-91 en fait une famille (`AdditionalCostKeyword`, 809.3) que
     * `LayersResolver::deflectValueOf()` somme (809.2). Le mot-clef qui le remplace est `[Repeat]`
     * (820), sans fonction sur le Board (`AdditionalCost` `#pourquoi-pas-grantable`).
     */
    public function test_a_keyword_no_family_grants_keeps_its_own_refusal(): void
    {
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('grant_keyword:repeat');

        EmpoweredAbility::grantsIn([
            'kind' => 'static',
            'modifier' => self::modifier(['grantedKeywordId' => 'repeat', 'attribute' => null]),
        ]);
    }

    /**
     * **809.2 — et un `[Empowered] > I have [Deflect]` compile, avec sa VALEUR** (task-91).
     *
     * La vérification opposée de la ligne que `deflect` vient de quitter : un X omis vaut 1
     * (809.1.b.3), et ce 1 est un **montant** là où les quatre familles redondantes portent `0`
     * (`GrantableKeywords` `#un-x-ou-pas`).
     */
    public function test_a_granted_deflect_compiles_with_its_implicit_value(): void
    {
        $grants = EmpoweredAbility::grantsIn([
            'kind' => 'static',
            'modifier' => self::modifier(['grantedKeywordId' => 'deflect', 'attribute' => null, 'amount' => null]),
        ]);

        self::assertCount(1, $grants);
        self::assertSame(AdditionalCostKeyword::Deflect, $grants[0]->keyword);
        self::assertSame(1, $grants[0]->amount, 'rule 809.1.b.3 : « *If X is omitted, it is presumed to be 1* »');
    }

    /**
     * Un `modifier` de couche Ability qui accorde `[Assault]` à sa source, surchargé champ par
     * champ pour éprouver une forme à la fois.
     *
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private static function modifier(array $overrides = []): array
    {
        return [
            'kind' => 'modifier',
            'layer' => array_key_exists('attribute', $overrides) && $overrides['attribute'] !== null
                ? 'arithmetic'
                : 'ability',
            'operation' => array_key_exists('attribute', $overrides) && $overrides['attribute'] !== null
                ? 'increase'
                : 'grant_keyword',
            'target' => ['determiner' => 'self', 'filter' => [], 'zone' => null],
            'attribute' => null,
            'amount' => ['kind' => 'constant', 'amount' => 2],
            'grantedKeywordId' => 'assault',
            'duration' => ['kind' => 'permanent', 'condition' => null],
            ...$overrides,
        ];
    }

    /**
     * @return list<\App\Plugin\Riftbound\Game\Layers\ContinuousGrant>
     */
    private function grantsOf(string $cardId): array
    {
        return $this->printed()->empoweredGrants($this->unit($cardId));
    }

    /**
     * @return array<string, mixed>
     */
    private function dependentAbilityOf(string $cardId): array
    {
        foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
            if (is_array($ability) && EmpoweredAbility::isDependentAbility($ability)) {
                return $ability;
            }
        }

        self::fail(sprintf('%s ne porte aucune Dependent Ability.', $cardId));
    }

    /**
     * @return array<string, mixed>
     */
    private function artifact(string $cardId): array
    {
        $raw = json_decode((string) file_get_contents(self::CORPUS.'/'.$cardId.'.json'), true);

        return is_array($raw) ? $raw : [];
    }

    private function unit(string $cardId): CardInstance
    {
        return new CardInstance('p0:'.$cardId, $cardId, 0, 0, ZoneId::Base);
    }

    /**
     * La source d'imprimés du corpus, **sans base** : `empoweredGrants()` ne lit que l'artefact,
     * donc l'`EntityManager` n'est jamais interrogé pour cette question-là.
     */
    private function printed(): RiftboundPrintedCharacteristics
    {
        return new RiftboundPrintedCharacteristics(
            $this->createStub(EntityManagerInterface::class),
            new RiftboundCardAstReader(self::CORPUS),
        );
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(
            new RiftboundCardAstReader(self::CORPUS),
            new AmbushPermission(),
            new LayersResolver(new DeclaredCharacteristics()),
            new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'),
            new DeclaredCharacteristics(),
        );
    }

    /**
     * @return list<string>
     */
    private function corpusIds(): array
    {
        return array_map(
            static fn (string $path): string => basename($path, '.json'),
            glob(self::CORPUS.'/*.json') ?: [],
        );
    }

    private function skipWithoutCorpus(): void
    {
        if (!is_dir(self::CORPUS) || glob(self::CORPUS.'/*.json') === []) {
            self::markTestSkipped('Artefacts CardAst absents — `riftbound:ast:generate` d’abord.');
        }
    }
}
