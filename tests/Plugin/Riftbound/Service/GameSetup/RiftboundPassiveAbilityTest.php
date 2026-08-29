<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **363 — la passive AMIE, mesurée sur le CORPUS** (task-43, tranche 2).
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 477.3.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 740.1.a.   A "friendly" object is an object controlled by the same player.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities.
 * ```
 *
 * <a id="rien-nest-fabrique"></a>
 * ## Les formes SERVIES sont lues du corpus, les formes REFUSÉES sont nommées par une carte
 *
 * C'est la discipline de `RiftboundEmpoweredAbilityTest` `#rien-nest-fabrique` : un artefact
 * retapé éprouve la forme qu'on croit et non celle que la grammaire produit. Chaque refus de la
 * table ci-dessous cite donc la carte réelle qui le porte quand il en existe une, et n'emploie un
 * nœud minimal que pour les formes qu'aucune carte n'écrit.
 *
 * <a id="ce-que-ce-fichier-ne-tient-pas"></a>
 * ## Ce qu'il ne tient PAS, et où ça se tient
 *
 * L'**application** des accords vit dans `LayersResolverTest` (sans base, sur une source déclarée
 * et un vrai plateau) ; ce que la Might servie devient dans la **projection** est tenu par
 * `GameSessionFriendlyPassiveTest` ; et la **remesure** de couverture est le rapport lui-même.
 * Ici on tient ce que la **lecture** rend, et le fait que le compilateur et la source d'imprimés
 * en tirent la même chose.
 */
final class RiftboundPassiveAbilityTest extends TestCase
{
    private const CORPUS = __DIR__.'/../../../../../src/Plugin/Riftbound/Resources/Knowledge/CardAst';

    /** `Garen, Commander` — « *Other friendly units have +1 [M] **here*** », la carte qui entre. */
    private const HERE = 'ogs-013-024';

    /** `Rakan, Charmer` — « *Other friendly units have +2 [M]* », sans Location. */
    private const GLOBAL = 'unl-238-219';

    /** `Crimson Pigeons` — « *I have +2 [M] while I'm attacking with another unit* » (`#crimson-pigeons`). */
    private const SELF_SCOPE = 'unl-154-219';

    /** `Captain Farron` — « *Other friendly units have [Assault] here* », la couche Ability (tranche 3). */
    private const GRANT_KEYWORD = 'ogn-015-298';

    /** Une passive dont le filtre porte un TAG (« *Mech units* ») — un champ que rien ne lit. */
    private const TAGGED = 'sfd-089-221';

    /**
     * **La mesure d'entrée, verrouillée** : 57 passives portent un modificateur de Might, et la
     * forme que la tranche sert n'en est qu'une part.
     *
     * <a id="la-mesure"></a>
     * Ces quatre nombres décident de ce que la tranche a écrit, et chacun est une décision qu'un
     * chiffre différent aurait renversée :
     *
     * | Ce qui est compté | Ce qu'il autorise |
     * |---|---|
     * | **57** capacités, dont **54** au Rules Text | `friendlyGrants()` peut ne lire que `abilities` |
     * | **3** en section 136, toutes de portée `self` | et ce silence-là ne coûte RIEN aujourd'hui (`#la-136-ne-coute-rien`) |
     * | **17** de portée `each friendly` | la forme que la tranche ouvre existe pour de bon |
     * | **35** de portée `self` | la plus fréquente, et refusée en entier (`#crimson-pigeons`) |
     */
    public function test_the_corpus_carries_exactly_these_might_passives(): void
    {
        $this->skipWithoutCorpus();

        $sections = [];
        $scopes = [];

        foreach ($this->corpusIds() as $cardId) {
            $artifact = $this->artifact($cardId);

            foreach (['abilities', 'effectTextAbilities'] as $section) {
                foreach (($artifact[$section] ?? []) as $ability) {
                    foreach ($this->arithmeticMightSteps($ability) as $step) {
                        $sections[$section] = ($sections[$section] ?? 0) + 1;
                        $scope = $this->scopeOf($step);
                        $scopes[$scope] = ($scopes[$scope] ?? 0) + 1;

                        break; // Une capacité compte une fois, quel que soit le nombre de pas.
                    }
                }
            }
        }

        self::assertSame(['abilities' => 54, 'effectTextAbilities' => 3], $sections, 'rule 363 (`#la-mesure`)');
        self::assertSame(
            ['self' => 35, 'each:enemy' => 2, 'each:friendly' => 17, 'each:any' => 3],
            $scopes,
            'rule 740.1.a : les quatre portées du corpus',
        );
    }

    /**
     * <a id="la-136-ne-coute-rien"></a>
     * **136.2.b — `friendlyGrants()` ne lit que `abilities`, et ce silence ne coûte RIEN.**
     *
     * Les trois passives de Might que le corpus écrit en section 136 sont toutes de portée `self`,
     * c'est-à-dire la portée que cette tranche refuse de toute façon (`#crimson-pigeons`). Lire la
     * seconde liste demanderait de savoir **à qui** le gear est attaché au moment du calcul (718.3)
     * — ce que `RiftboundPrintedCharacteristics` n'a pas — pour zéro accord de plus.
     *
     * Le test est **daté** : il rougit le jour où le corpus écrit une passive amie sous un Effect
     * Text, et c'est ce jour-là qu'il faudra décider.
     */
    public function test_no_effect_text_passive_grants_anything_to_a_friend(): void
    {
        $this->skipWithoutCorpus();

        $friendly = [];

        foreach ($this->corpusIds() as $cardId) {
            foreach (($this->artifact($cardId)['effectTextAbilities'] ?? []) as $ability) {
                foreach ($this->arithmeticMightSteps($ability) as $step) {
                    if ($this->scopeOf($step) === 'each:friendly') {
                        $friendly[] = $cardId;
                    }
                }
            }
        }

        self::assertSame([], $friendly, 'rule 136.2.b : `#la-136-ne-coute-rien`');
    }

    /**
     * **363 / 740.1.a / 359.3.f.1 — « *Other friendly units have +1 [M] here* » rend UN accord**,
     * avec ses trois prédicats et rien d'autre.
     */
    public function test_here_yields_one_bounded_grant(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::HERE);

        self::assertCount(1, $grants);
        self::assertSame(EffectLayer::Arithmetic, $grants[0]->grant->layer);
        self::assertSame(ModifierOperation::Increase, $grants[0]->grant->operation);
        self::assertSame(1, $grants[0]->grant->amount);
        self::assertNull($grants[0]->grant->keyword);
        self::assertTrue($grants[0]->unitsOnly, 'rule 141.1 : « *units* »');
        self::assertTrue($grants[0]->excludesSource, '355.9 : « *Other* »');
        self::assertTrue($grants[0]->atSourceLocation, 'rule 359.3.f.1 : « *here* »');
    }

    /**
     * **Sans « *here* », la passive porte partout** — et c'est le même accord, à un booléen près.
     *
     * La carte reste refusée par son AUTRE capacité (`static:operation:restrict_permission`), ce
     * qui est le `#tout-ou-rien` du compilateur : ce test lit donc la passive **seule**, ce que
     * `friendlyGrants()` fait aussi quand le résolveur l'interroge.
     */
    public function test_without_here_the_grant_is_global(): void
    {
        $this->skipWithoutCorpus();

        $grants = PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::GLOBAL, 1));

        self::assertCount(1, $grants);
        self::assertSame(2, $grants[0]->grant->amount);
        self::assertFalse($grants[0]->atSourceLocation, 'rule 363 : aucune Location n’est nommée');
    }

    /**
     * <a id="crimson-pigeons"></a>
     * **⚠️ LA PORTÉE `self` EST REFUSÉE, ET LA CARTE QUI LE JUSTIFIE EST DATÉE.**
     *
     * `Crimson Pigeons` imprime « *I have +2 [M] **while I'm attacking with another unit*** » et son
     * artefact ne porte **ni** condition **ni** durée conditionnelle : le `while` est perdu au site
     * que la tranche 1 tarife. L'appliquer donnerait +2 en permanence — **PLUS** que la carte, le
     * sens non sûr (`PassiveAbility` `#pas-la-portee-self`).
     *
     * Les deux moitiés sont affirmées ensemble parce que c'est leur conjonction qui fonde le
     * refus : la condition est bien **nulle** dans l'artefact, et la lecture refuse quand même.
     * Le jour où la grammaire rend le `while`, la première assertion rougit — et c'est ce jour-là
     * qu'il faudra rouvrir la question.
     */
    public function test_the_self_scope_is_refused_and_its_artifact_still_loses_its_while(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->staticAbilityAt(self::SELF_SCOPE, 0);

        self::assertNull($ability['condition'], '`#crimson-pigeons` : le `while` n’est pas dans l’artefact');

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:target:self');

        PassiveAbility::friendlyGrantsIn($ability);
    }

    /**
     * **477.2 — la couche ABILITY d'une passive amie est la tranche 3**, et elle est refusée ici
     * par son OPÉRATION plutôt que par une liste de mots-clefs.
     *
     * Sans ce refus, `Captain Farron` entrerait **par accident** : le résolveur somme déjà les
     * accords de couche Ability depuis la task-41 (`PassiveAbility::assertIsArithmetic()`).
     */
    public function test_a_granted_keyword_is_refused_by_its_operation(): void
    {
        $this->skipWithoutCorpus();

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:operation:grant_keyword');

        PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::GRANT_KEYWORD, 0));
    }

    /**
     * **Un champ de filtre que rien ne lit REFUSE** (`PassiveAbility` `#le-filtre`).
     *
     * « *Your **Mech** units have +1 [M]* » renforcerait TOUTES les unités amies si le tag était
     * ignoré — un bonus appliqué à des objets que la carte ne vise pas, donc le sens non sûr une
     * seconde fois.
     */
    public function test_a_filter_field_nothing_reads_refuses_by_its_name(): void
    {
        $this->skipWithoutCorpus();

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:target:filter:tags');

        PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::TAGGED, 0));
    }

    /**
     * **Chaque forme non servie est refusée PAR SON NOM**, et l'ordre des contrôles décide de
     * quelle ligne compte une carte (`PassiveAbility` `#lordre-des-refus`).
     *
     * @param array<string, mixed> $ability
     */
    #[DataProvider('unsupportedAbilities')]
    public function test_an_unsupported_passive_is_refused_by_its_name(array $ability, string $detail): void
    {
        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage($detail);

        PassiveAbility::friendlyGrantsIn($ability);
    }

    /**
     * Les formes que le corpus porte et que cette tranche n'applique pas.
     *
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unsupportedAbilities(): iterable
    {
        // ⚖️ n°1 — la condition de la CAPACITÉ. Vingt du corpus en portent une, et aucune n'est
        // l'un des trois prédicats que l'arbitrage autorisait (`#la-condition-na-aucun-occupant`).
        yield 'condition:comparison' => [
            self::passive(['condition' => ['kind' => 'comparison']]),
            'static:condition:comparison',
        ];
        yield 'condition nommée' => [
            self::passive(['condition' => ['kind' => 'named', 'conditionId' => 'is_buffed']]),
            'static:condition:named:is_buffed',
        ];

        // La SORTE du nœud passe AVANT la condition : les 18 déclenchements que la grammaire range
        // sous un `static` en portent tous une, donc l'ordre inverse les ferait disparaître.
        yield 'triggered sous un static' => [
            [
                'kind' => 'static',
                'condition' => ['kind' => 'named', 'conditionId' => 'has_played_card_this_turn'],
                'modifier' => ['kind' => 'triggered'],
            ],
            'static:triggered',
        ];

        // 363 — une passive n'a pas de durée : elle s'applique tant que sa source est là.
        yield 'duration:until_turn' => [
            self::passive([], ['duration' => ['kind' => 'until_turn', 'condition' => null]]),
            'static:duration:until_turn',
        ];

        // 477.3.a nomme trois attributs et ce résolveur n'en lit qu'un.
        yield 'attribute' => [
            self::passive([], ['attribute' => 'bonus_damage']),
            'static:attribute:bonus_damage',
        ];

        // 478-479 — un montant dérivé du plateau est la DÉPENDANCE, sans producteur.
        yield 'amount:stat_ref' => [
            self::passive([], ['amount' => ['kind' => 'stat_ref']]),
            'static:amount:stat_ref',
        ];

        // 740.1.a — `enemy` et `null` (les deux sièges) sont deux périmètres de collecte que le
        // résolveur n'écrit pas : il balaie le Board du CONTRÔLEUR de l'objet visé.
        yield 'each:enemy' => [
            self::passive([], ['target' => self::target(['controller' => 'enemy'])]),
            'static:target:each:enemy',
        ];
        yield 'each sans contrôleur' => [
            self::passive([], ['target' => self::target(['controller' => null])]),
            'static:target:each:any',
        ];

        // 355.9 — une zone sur le `target` d'une passive dirait qu'elle DÉSIGNE.
        yield 'target:zone' => [
            self::passive([], ['target' => [...self::target(), 'zone' => ['kind' => 'base']]]),
            'static:target:zone',
        ];

        // 141.1 — un type que la couche 0 ne sait pas reconnaître.
        yield 'filter:cardTypeIds' => [
            self::passive([], ['target' => self::target(['cardTypeIds' => ['gear']])]),
            'static:target:filter:cardTypeIds:gear',
        ];

        // 359.3.f.1 — « *here* » est la seule `namedCondition` que ce moteur relise.
        yield 'filter:namedConditions' => [
            self::passive([], ['target' => self::target(['namedConditions' => ['is_exhausted']])]),
            'static:target:filter:namedConditions:is_exhausted',
        ];
    }

    /**
     * **La lecture du COMPILATEUR et celle de la SOURCE rendent la même chose** — le seul défaut
     * qu'une tranche comme celle-ci puisse produire.
     *
     * Une carte acceptée par le compilateur dont le résolveur n'appliquerait rien serait jouable en
     * promettant un texte muet. Les deux passent par `PassiveAbility` (`#un-seul-lecteur`), et ce
     * test le **constate** sur le corpus entier.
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
                $carries = $carries || $this->arithmeticMightSteps($ability) !== [];
            }

            if (!$carries || !$compiler->compile($cardId)->isExecutable) {
                continue;
            }

            if ($printed->friendlyGrants($this->unit($cardId)) === []) {
                $disagreements[] = $cardId;
            }
        }

        self::assertSame([], $disagreements, 'rule 363 : `#un-seul-lecteur`');
    }

    /**
     * Une passive amie de Might, surchargée champ par champ pour éprouver une forme à la fois.
     *
     * @param array<string, mixed> $ability
     * @param array<string, mixed> $modifier
     *
     * @return array<string, mixed>
     */
    private static function passive(array $ability = [], array $modifier = []): array
    {
        return [
            'kind' => 'static',
            'condition' => null,
            'modifier' => [
                'kind' => 'modifier',
                'layer' => 'arithmetic',
                'operation' => 'increase',
                'target' => self::target(),
                'attribute' => 'might',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'grantedKeywordId' => null,
                'duration' => ['kind' => 'permanent', 'condition' => null],
                ...$modifier,
            ],
            ...$ability,
        ];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return array<string, mixed>
     */
    private static function target(array $filter = []): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'each',
            'quantity' => null,
            'filter' => [
                'cardTypeIds' => ['unit'],
                'tags' => [],
                'controller' => 'friendly',
                'namedConditions' => [],
                'excludes' => ['role' => 'self'],
                ...$filter,
            ],
            'zone' => null,
            'reference' => null,
        ];
    }

    /**
     * Les pas d'une capacité qui sont un modificateur **arithmétique** de Might — la population
     * que `#la-mesure` compte, et la seule dont cette tranche parle.
     *
     * @param mixed $ability
     *
     * @return list<array<string, mixed>>
     */
    private function arithmeticMightSteps(mixed $ability): array
    {
        if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
            return [];
        }

        $condition = $ability['condition'] ?? null;

        // 828 — les Dependent Abilities sont l'AUTRE famille de passives, mesurée à part.
        if (is_array($condition) && ($condition['conditionId'] ?? null) === 'is_empowered') {
            return [];
        }

        $modifier = $ability['modifier'] ?? null;
        $steps = is_array($modifier) && ($modifier['kind'] ?? null) === 'sequence'
            ? ($modifier['steps'] ?? [])
            : [$modifier];

        $mighty = [];

        foreach ($steps as $step) {
            if (!is_array($step) || ($step['kind'] ?? null) !== 'modifier') {
                continue;
            }

            if (($step['attribute'] ?? null) === 'might'
                && in_array($step['operation'] ?? null, ['increase', 'decrease'], true)) {
                $mighty[] = $step;
            }
        }

        return $mighty;
    }

    /**
     * @param array<string, mixed> $step
     */
    private function scopeOf(array $step): string
    {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $determiner = $target['determiner'] ?? null;

        if ($determiner !== 'each') {
            return is_string($determiner) ? $determiner : 'none';
        }

        $controller = (is_array($target['filter'] ?? null) ? $target['filter'] : [])['controller'] ?? null;

        return 'each:'.(is_string($controller) ? $controller : 'any');
    }

    /**
     * @return list<\App\Plugin\Riftbound\Game\Layers\FriendlyGrant>
     */
    private function grantsOf(string $cardId): array
    {
        return $this->printed()->friendlyGrants($this->unit($cardId));
    }

    /**
     * @return array<string, mixed>
     */
    private function staticAbilityAt(string $cardId, int $rank): array
    {
        $statics = [];

        foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'static') {
                $statics[] = $ability;
            }
        }

        return $statics[$rank] ?? self::fail(sprintf('%s ne porte pas %d capacité(s) static.', $cardId, $rank + 1));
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
