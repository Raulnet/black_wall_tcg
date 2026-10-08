<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\Condition\AllOf;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\AccelerateGrantShape;
use App\Plugin\Riftbound\Service\GameSetup\ComparisonConditionShape;
use App\Plugin\Riftbound\Service\GameSetup\CostModifierShape;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\EffectNotCompilable;
use App\Plugin\Riftbound\Service\GameSetup\EmpoweredAbility;
use App\Plugin\Riftbound\Service\GameSetup\LevelAbility;
use App\Plugin\Riftbound\Service\GameSetup\PassiveAbility;
use App\Plugin\Riftbound\Service\GameSetup\QuickDrawGrantShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundPrintedCharacteristics;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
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

    /**
     * `Prepared Neophyte` (task-131) — « *If you've spent [4] or more to play a spell this turn, I
     * have +4 [M]* » (444.1, une SOMME sur le registre du tour).
     */
    private const SPENT_THIS_TURN = 'unl-004-219';

    /**
     * `Wielder of Water` (task-131) — « *While I'm attacking or defending alone, I have +2 [M]* »,
     * l'exemple que la 364.3.a cite mot pour mot.
     */
    private const ALONE_FIGHTER = 'ogn-055-298';

    /**
     * `Wuju Bladesman` (task-131) — « *While a friendly unit defends alone, **it** gets +2 [M]* » :
     * la condition porte sur l'objet VISÉ, jamais sur la source.
     */
    private const DEFENDER_LORD = 'ogs-019-024';

    /** `Rakan, Charmer` — « *Other friendly units have +2 [M]* », sans Location. */
    private const GLOBAL = 'unl-238-219';

    /** `Crimson Pigeons` — « *I have +2 [M] while I'm attacking with another unit* » (`#crimson-pigeons`). */
    private const SELF_SCOPE = 'unl-154-219';

    /** `Trusty Ramhound` — « *While you have another unit here, I have +1 [M]* » (`#self-sous-condition`). */
    private const CONDITIONAL_SELF = 'sfd-159-221';

    /** `Captain Farron` — « *Other friendly units have [Assault] here* », la couche Ability (tranche 3). */
    private const GRANT_KEYWORD = 'ogn-015-298';

    /** `Rumble, Scrapper` — « *Your **Mechs** have +1 [M]* », un tag sur la couche Arithmetic. */
    private const TAGGED = 'sfd-089-221';

    /** `Taric, Protector` — accorde `[Shield]` et compile, mais sa carte reste refusée ailleurs. */
    private const TARIC = 'ogn-074-298';

    /** `Spirit's Refuge` — accorde `[Deflect]`, hors du vocabulaire fermé d'un résolveur. */
    private const SPIRITS_REFUGE = 'ogn-063-298';

    /** `Ancient Warmonger` — « *I have [Assault]* », portée `self` et condition nulle. */
    private const DISCIPLE_OF_SHEN = 'ven-117-166';

    /** `Rumble, Hotheaded` — « *Your **Mechs** each have [Assault]* », le tag que la 113 a ouvert. */
    private const RUMBLE_HOTHEADED = 'sfd-026-221';

    /** `Purifier` — « *Your **Equipment** each give [Assault]* » (719, ⚖️ n°2 de la task-113). */
    private const PURIFIER = 'sfd-183-221';

    /** `Forecaster` — « *Your Mechs have [Vision]* », un mot-clef qu'aucun lecteur continu ne lit. */
    private const FORECASTER = 'sfd-065-221';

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

        // **61 le 2026-10-08 : une passive de Might parmi les 29 cartes Radiance révélées après la 188.**
        self::assertSame(['abilities' => 61, 'effectTextAbilities' => 3], $sections, 'rule 363 (`#la-mesure`)');
        self::assertSame(
            ['self' => 41, 'each:enemy' => 2, 'each:friendly' => 18, 'each:any' => 3], // self 35 → 41, task-188 ; each:friendly 17 → 18 le 2026-10-08 (Radiance, 29 cartes révélées après la 188)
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

        $grants = PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::GLOBAL, 1), new DeclaredCharacteristics());

        self::assertCount(1, $grants);
        self::assertSame(2, $grants[0]->grant->amount);
        self::assertFalse($grants[0]->atSourceLocation, 'rule 363 : aucune Location n’est nommée');
    }

    /**
     * <a id="crimson-pigeons"></a>
     * **LA PORTÉE `self` S'OUVRE POUR `Crimson Pigeons` PARCE QUE SON `while` EST ÉCRIT** (task-184).
     *
     * `Crimson Pigeons` imprime « *I have +2 [M] **while I'm attacking with another unit*** » : la
     * grammaire lit désormais le « *while* » placé après l'accord (364.3.a), et la portée `self`
     * entre sous une condition LUE — `#self-sous-condition`, la frontière que ce test tenait du
     * côté refusé tant que l'artefact perdait la condition.
     */
    public function test_the_self_scope_of_crimson_pigeons_enters_with_its_while(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->staticAbilityAt(self::SELF_SCOPE, 0);

        self::assertNotNull($ability['condition'], '`#crimson-pigeons` : le `while` est dans l’artefact');

        $grants = PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->sourceOnly, '« *I have* » — l’accord ne vise que sa source');
        self::assertNotNull($grants[0]->condition, 'rule 364.3.a : « *while* »');
    }

    /**
     * <a id="self-sous-condition"></a>
     * **⚖️ n°1 de la task-84 — LA PORTÉE `self` S'OUVRE, MAIS SEULEMENT SOUS UNE CONDITION LUE.**
     *
     * `Trusty Ramhound` (sfd-159-221) imprime « *While you have another unit here, I have +1 [M]* » :
     * l'accord ne vise que sa propre source, et il n'existe que tant que la condition est vraie.
     * C'est le régime de `[Level N]` (824.1.c) — le prédicat est **relu à chaque calcul** par
     * `LayersResolver` et n'est jamais posé en `ActiveEffect`.
     *
     * **Ce que ce test tient AVEC le précédent est la frontière** : `Crimson Pigeons` n'est entrée
     * (`#crimson-pigeons`) que le jour où son artefact a porté sa condition, et c'est exactement ce
     * qui distingue « la carte le dit » de « on l'applique en permanence ».
     */
    public function test_a_conditional_self_scope_yields_a_grant_aimed_at_its_own_source(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->staticAbilityAt(self::CONDITIONAL_SELF, 0);

        self::assertNotNull($ability['condition'], 'sa condition EST dans l’artefact');

        $grants = PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->sourceOnly, '« *I have* » — l’accord ne vise que sa source');
        self::assertFalse($grants[0]->excludesSource, 'l’inverse exact d’« *other* »');
        self::assertNotNull($grants[0]->condition, '363 — le « *While …* » est porté par l’accord');
        self::assertSame(1, $grants[0]->grant->amount);
    }

    /**
     * **477.2 — la couche ABILITY d'une passive amie, LEVÉE à la tranche 3.**
     *
     * `Captain Farron` (« *Other friendly units have [Assault] here* ») rend UN accord Ability,
     * avec les mêmes trois prédicats qu'un accord Arithmetic (`#here-yields-one-bounded-grant`) —
     * seuls `layer` et `keyword` changent de famille.
     */
    public function test_a_granted_keyword_compiles_as_an_ability_grant(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::GRANT_KEYWORD);

        self::assertCount(1, $grants);
        self::assertSame(EffectLayer::Ability, $grants[0]->grant->layer);
        self::assertSame(MightKeyword::Assault, $grants[0]->grant->keyword);
        self::assertSame(1, $grants[0]->grant->amount, 'rule 807.1.b.3 : X = 1 si omis');
        self::assertTrue($grants[0]->unitsOnly, 'rule 141.1 : « *units* »');
        self::assertTrue($grants[0]->excludesSource, '355.9 : « *Other* »');
        self::assertTrue($grants[0]->atSourceLocation, 'rule 359.3.f.1 : « *here* »');
    }

    /**
     * <a id="taric-est-deja-refusee-ailleurs"></a>
     * **⚠️ `Taric, Protector` COMPILE ICI, et pourtant sa carte n'entre pas — mesuré au
     * compilateur réel** (`PassiveAbility` `#taric-est-deja-refusee-ailleurs`).
     *
     * Sa troisième capacité (« *Other friendly units have [Shield] here* ») rend un accord
     * exactement comme `Captain Farron`. Ce que CE test ne peut pas voir — et qu'il ne doit pas
     * feindre de voir — est que la carte imprime `[Tank]` sur une AUTRE capacité, rencontrée
     * avant celle-ci dans `RiftboundEffectCompiler::compile()`, et que ce mot-clef est refusé par
     * son nom (815, `MightKeyword` `#tank`). C'est pourquoi ce test lit `PassiveAbility` seule :
     * le refus de la carte entière vit ailleurs, et `RiftboundEffectCompilerTest` le tient.
     */
    public function test_taric_protector_grants_shield_even_though_his_card_stays_refused(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::TARIC);

        self::assertCount(1, $grants);
        self::assertSame(EffectLayer::Ability, $grants[0]->grant->layer);
        self::assertSame(MightKeyword::Shield, $grants[0]->grant->keyword);
        self::assertTrue($grants[0]->atSourceLocation, 'rule 359.3.f.1 : « *here* »');
    }

    /**
     * **Un mot-clef que `GrantableKeywords` ne connaît pas refuse SOUS SON PROPRE NOM**, pas sous
     * celui de la passive qui l'accorde (`ContinuousGrantShape::abilityGrant()`).
     *
     * ⚠️ **CE TEST A CHANGÉ DE MOT-CLEF LE 2026-09-07 (task-91)** : il portait sur le `[Deflect]`
     * de `Spirit's Refuge`, qui est désormais une **famille** (`AdditionalCostKeyword`, 809.3) et
     * ne refuse donc plus rien. Le mot-clef qui l'a remplacé est `[Repeat]` (820), qui reste hors
     * du vocabulaire d'un accord pour la raison qu'`AdditionalCost` `#pourquoi-pas-grantable`
     * donne — il n'a aucune fonction sur le Board.
     *
     * La forme est celle de la carte, avec son seul mot-clef réécrit : ce qu'on éprouve ici est le
     * **chemin du refus** (le mot-clef avant la cible), pas la carte.
     */
    public function test_an_unknown_granted_keyword_refuses_by_its_own_name(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->staticAbilityAt(self::SPIRITS_REFUGE, 0);
        $ability['modifier']['grantedKeywordId'] = 'repeat';

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('grant_keyword:repeat');

        PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());
    }

    /**
     * **809.2 / 809.3 — le `[Deflect]` de `Spirit's Refuge` ne refuse PLUS le mot-clef** (task-91),
     * **et son FILTRE est lu depuis la task-145** (`FriendlyGrant` `#un-etat`). Le récit d'avant est
     * gardé ci-dessous : il dit ce qui l'arrêtait.
     *
     * La carte écrit « *Friendly buffed units have [Deflect] if they didn't already* », et deux
     * choses la tiennent dehors, mesurées plutôt que supposées : le filtre `is_buffed`, qu'aucune
     * passive de ce moteur ne lit (`atSourceLocation()` refuse toute `namedCondition` autre que le
     * « *here* » de la 359.3.f.1), et — au-dessus — la clause « *if they didn't already* » que
     * **la grammaire n'enregistre nulle part** : l'artefact ne porte qu'un `grant_keyword` nu.
     * C'est la mesure du ⚖️ n°3 de la task-91 : l'exception à la 809.2 que la carte écrit n'a
     * aucun occupant lisible, donc rien n'est écrit pour elle.
     */
    public function test_spirits_refuge_is_read_by_its_population_state(): void
    {
        $this->skipWithoutCorpus();

        // 704 (task-145) — la population bornée par un ÉTAT est lue (`FriendlyGrant` `#un-etat`) :
        // ni le mot-clef (task-91) ni le filtre ne refusent plus.
        $grants = PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::SPIRITS_REFUGE, 0), new DeclaredCharacteristics());

        self::assertCount(1, $grants);
        self::assertSame(TargetState::Buffed, $grants[0]->state);
        self::assertTrue($grants[0]->unitsOnly);
    }

    /**
     * **La portée `self` d'un mot-clef accordé s'ouvre sous une condition** — la stance du montant
     * (`PassiveAbility` `#pas-la-portee-self-non-plus-pour-un-mot-clef`).
     *
     * `Disciple of Shen` imprime « *I have [Shield 3] while I'm at a battlefield with exactly one other unit you
     * control* » ; la grammaire perdait le « *while* » (condition nulle, refusée `static:target:self`) jusqu'à la
     * task-199, qui lit la population exacte du lieu (CardAst 2.174). L'accord est désormais `sourceOnly` et
     * CONDITIONNEL — jamais permanent.
     */
    public function test_a_self_scoped_granted_keyword_is_read_under_its_condition(): void
    {
        $this->skipWithoutCorpus();

        $grants = PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::DISCIPLE_OF_SHEN, 0), new DeclaredCharacteristics());

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->sourceOnly);
        self::assertNotNull($grants[0]->condition, 'rule 364.3.a : « while »');
    }

    /**
     * **150.2 — un sous-ensemble par ÉTIQUETTE est LU depuis la task-113** (`PassiveAbility`
     * `#les-six-a-tags-un-gap-nomme`), et l'étiquette imprimée est traduite en `originId` du
     * corpus.
     *
     * La traduction est le point du test : l'artefact porte `"Mech"` tel que la carte l'imprime,
     * le plateau ne connaît que `mech`, et comparer l'un à l'autre aurait rendu une population
     * **vide** sur toutes les cartes — sans erreur et sans trace.
     */
    public function test_a_tag_restricted_grant_carries_the_corpus_origin_id(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::RUMBLE_HOTHEADED);

        self::assertCount(1, $grants);
        self::assertSame(['mech'], $grants[0]->tags, '150.2 — l’`originId`, jamais l’étiquette');
        self::assertFalse($grants[0]->givenByAttachment, 'un Mech PORTE son mot-clef (« *have* »)');
    }

    /**
     * **719 / 137.3 — « *Your Equipment each give [Assault]* » : la population DONNE** (⚖️ n°2 de
     * la task-113), et c'est le TAG qui le décide.
     *
     * La grammaire rend les deux formes byte pour byte identiques — « *your Mechs **have*** » et
     * « *your Equipment **each give*** » sont un `modifier` à `determiner: each` —, donc le test
     * vérifie la seule chose qui les sépare : `equipment` pose `givenByAttachment`, `mech` non
     * (assertion ci-dessus).
     */
    public function test_an_equipment_population_gives_to_what_it_equips(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::PURIFIER);

        self::assertCount(1, $grants);
        self::assertSame(['equipment'], $grants[0]->tags);
        self::assertTrue($grants[0]->givenByAttachment, 'rule 719 : le gear donne, le porteur reçoit');
        self::assertSame(MightKeyword::Assault, $grants[0]->grant->keyword);
    }

    /**
     * **Un tag hors du dictionnaire FERMÉ refuse** (⚖️ n°1 de la task-113), et il le fait par son
     * nom.
     *
     * Le slugifier quand même donnerait une population **vide** — une passive qui n'accorde rien à
     * personne, sans erreur et sans trace, ce que `#le-filtre` refuse pour un champ non lu. Aucune
     * carte du corpus n'y tombe (la grammaire valide déjà contre le même fichier), donc la forme
     * est celle d'une carte réelle avec son seul tag réécrit.
     */
    public function test_a_tag_outside_the_closed_dictionary_refuses_by_its_name(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->staticAbilityAt(self::RUMBLE_HOTHEADED, 0);
        $ability['modifier']['target']['filter']['tags'] = ['Mecha'];

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:target:filter:tags:Mecha');

        PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());
    }

    /**
     * <a id="un-accord-sans-lecteur"></a>
     * **Un mot-clef qu'AUCUN lecteur continu ne lit refuse par son nom** (`PassiveAbility`
     * `#un-accord-sans-lecteur`), et `Forecaster` en est l'occupant du corpus.
     *
     * `GrantableKeywords::tryFrom()` connaît `vision` depuis la task-61, donc l'ancien refus
     * (`unsupported_keyword`) ne s'applique plus ; ce qui reste vrai est que
     * `KeywordsResolver::has()` ne relit pas `friendlyGrants()` (`#pas-la-passive-amie`), donc
     * l'accord n'atteindrait personne. Le refus dit exactement ça.
     */
    /**
     * **477.2 — un `[Vision]` accordé à une POPULATION a un lecteur depuis la task-149**
     * (`KeywordsResolver` `#une-passive-de-soi`) : `Forecaster` rend son accord au lieu de refuser.
     */
    public function test_a_keyword_granted_to_a_population_is_read_by_the_keywords_resolver(): void
    {
        $this->skipWithoutCorpus();

        $grants = PassiveAbility::friendlyGrantsIn($this->staticAbilityAt(self::FORECASTER, 0), new DeclaredCharacteristics());

        self::assertCount(1, $grants);
        self::assertSame('vision', $grants[0]->grant->keyword?->value);
        self::assertFalse($grants[0]->sourceOnly);
    }

    /**
     * **Les trois familles que le `LayersResolver` lit en continu passent**, et le test les nomme
     * une par une plutôt que de se fier à celle qu'une carte du corpus porte.
     *
     * `MightKeyword` est lu par `abilityLayer()` (477.2), `AssignmentKeyword` par `hasTank()`
     * (815.3) et `AdditionalCostKeyword` par `deflectValueOf()` (809.2) — les trois depuis
     * `continuousGrants()`, qui inclut `friendlyGrants()`. Un quatrième qui entrerait dans le
     * registre sans lecteur ferait rougir ce test **et** son voisin ci-dessus.
     */
    public function test_the_three_continuously_read_families_are_granted(): void
    {
        $this->skipWithoutCorpus();

        foreach (['assault', 'shield', 'tank', 'deflect'] as $keywordId) {
            $ability = $this->staticAbilityAt(self::GRANT_KEYWORD, 0);
            $ability['modifier']['grantedKeywordId'] = $keywordId;

            $grants = PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());

            self::assertCount(1, $grants, $keywordId);
            self::assertSame($keywordId, $grants[0]->grant->keyword?->value, $keywordId);
        }
    }

    /**
     * <a id="la-population-exacte-de-grant-keyword"></a>
     * **La population EXACTE mesurée au corpus** (`PassiveAbility` `#une-seule-entre-mesure-au-compilateur-reel`),
     * verrouillée pour qu'un set qui en ajoute une le fasse savoir ici plutôt que dans un rapport.
     *
     * Cinquante-deux capacités `static` portent un pas `operation: grant_keyword` ; quatorze sont
     * des Dependent Abilities de la 828 (`EmpoweredAbility::isDependentAbility()`) ; parmi les
     * trente-huit restantes, douze portent une condition non nulle (`#la-condition-na-aucun-occupant`)
     * et vingt-six une condition nulle.
     */
    public function test_the_corpus_carries_exactly_this_grant_keyword_population(): void
    {
        $this->skipWithoutCorpus();

        $total = 0;
        $dependent = 0;
        $conditionNonNull = 0;
        $conditionNull = 0;

        foreach ($this->corpusIds() as $cardId) {
            foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
                if (!$this->carriesAGrantKeywordStep($ability)) {
                    continue;
                }

                ++$total;

                if (EmpoweredAbility::isDependentAbility($ability)) {
                    ++$dependent;

                    continue;
                }

                ($ability['condition'] ?? null) === null ? ++$conditionNull : ++$conditionNonNull;
            }
        }

        // **56 depuis la task-188 : Radiance (RAD, Set partiel) et les dix cartes VEN/SFD entrées le 2026-10-06.**
        // **57 le 2026-10-07 : `rad-063-167` (Kai'Sa), révélée après la 188 et entrée par le runbook.**
        self::assertSame(57, $total, 'rule 477.2 : la population totale');
        // **12 depuis la task-200 : « *While I'm [Empowered] three times* » (`Kayle` ×2) est un compte (441.1.c.1).**
        self::assertSame(12, $dependent, 'rule 828 : routées vers `EmpoweredAbility`');
        // **14 le 2026-10-07 : la passive conditionnelle de `Kai'Sa, Rebel` (« While I'm in a showdown, your
        // spells have [Reaction] »), rad-063-167.**
        // **15 et 28 le 2026-10-08 (task-199) : `Disciple of Shen` retrouve son « while » (CardAst 2.174).**
        // **17 depuis la task-200 : la passive de `Kayle` ×2 (« *While I'm [Empowered] three times* ») sort de
        // la famille Empowered et porte une comparaison.**
        self::assertSame(17, $conditionNonNull, '⚖️ n°1 : hors du prédicat `null` seul');
        self::assertSame(28, $conditionNull, 'ce que cette famille a réellement à lire');
    }

    /**
     * @param mixed $ability
     */
    private function carriesAGrantKeywordStep(mixed $ability): bool
    {
        if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
            return false;
        }

        $modifier = $ability['modifier'] ?? null;
        if (!is_array($modifier)) {
            return false;
        }

        $steps = ($modifier['kind'] ?? null) === 'sequence' ? ($modifier['steps'] ?? []) : [$modifier];
        if (!is_array($steps)) {
            return false;
        }

        foreach ($steps as $step) {
            if (is_array($step) && ($step['operation'] ?? null) === 'grant_keyword') {
                return true;
            }
        }

        return false;
    }

    /**
     * **Un champ de filtre que rien ne lit REFUSE** (`PassiveAbility` `#le-filtre`).
     *
     * « *Units here **with [Tank]*** » (`Kinkou Temple`) renforcerait TOUTES les unités de sa case
     * si le mot-clef exigé était ignoré — un bonus appliqué à des objets que la carte ne vise pas,
     * donc le sens non sûr une seconde fois.
     *
     * ⚠️ **CE TEST A CHANGÉ DE CHAMP LE 2026-09-14 (task-113)** : il portait sur `tags`, que la
     * tranche vient d'ouvrir (`#les-six-a-tags-un-gap-nomme`). `hasKeywordIds` l'a remplacé, et
     * c'est le même contrôle sur un champ qui, lui, n'a toujours aucun lecteur — ce qu'on éprouve
     * est la **garde**, pas le champ. La forme est celle d'une carte réelle avec ce seul champ
     * recopié dessus.
     *
     * ⚠️ **ET IL A CHANGÉ DE CHAMP UNE SECONDE FOIS LE 2026-10-07 (task-187)** : `hasKeywordIds` est lu
     * (`FriendlyGrant` `#avec-ce-mot-clef`, `Black Flame Altar`, `Kinkou Temple` entre avec lui) ;
     * `lacksNamedConditions` l'a remplacé, un champ qu'aucune passive ne lit.
     */
    public function test_a_filter_field_nothing_reads_refuses_by_its_name(): void
    {
        $this->skipWithoutCorpus();

        $ability = $this->staticAbilityAt(self::TAGGED, 0);
        $ability['modifier']['target']['filter']['lacksNamedConditions'] = ['is_token'];

        $this->expectException(EffectNotCompilable::class);
        $this->expectExceptionMessage('static:target:filter:lacksNamedConditions');

        PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());
    }

    /**
     * <a id="les-deux-conditions-de-la-131"></a>
     * **444.1 (task-131) — « *If you've spent [4] or more to play a spell this turn, I have +4
     * [M]* »** (`Prepared Neophyte`, unl-004-219).
     *
     * La condition est une COMPARAISON, que ce lecteur refusait en bloc jusqu'ici : ce qui l'ouvre
     * est une porte étroite ({@see ComparisonConditionShape} `#la-porte-etroite`) — une ressource
     * dépensée ne lit aucune Might, donc elle ne relance pas le point fixe de la 476.
     */
    public function test_a_resource_spent_this_turn_conditions_a_self_scoped_passive(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::SPENT_THIS_TURN);

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->sourceOnly, '« *I have +4 [M]* »');
        self::assertSame(4, $grants[0]->grant->amount);
        $condition = $grants[0]->condition;
        self::assertNotNull($condition, '363 : le « *if* » est porté par l’accord');
        self::assertSame('444.1', $condition->rule());
        self::assertSame('energy_spent_this_turn', $condition->label());
    }

    /**
     * **364.3.a / 740.2.a (task-131) — « *While I'm attacking **or** defending alone, I have +2
     * [M]* »** (`Wielder of Water`, ogn-055-298), l'exemple que le règlement cite mot pour mot.
     *
     * Les DEUX opérateurs sur une seule carte : un `and` dont le premier membre est un `or`. Le
     * libellé les porte tous — {@see AllOf} `#la-regle-est-celle-du-premier` —, donc il dit
     * exactement quels prédicats composés ont été lus.
     */
    public function test_a_conjunction_of_a_disjunction_and_alone_conditions_a_passive(): void
    {
        $this->skipWithoutCorpus();

        $grants = $this->grantsOf(self::ALONE_FIGHTER);

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->sourceOnly);
        self::assertFalse($grants[0]->conditionOnTarget, 'la condition parle de la SOURCE');
        self::assertSame(2, $grants[0]->grant->amount);
        $condition = $grants[0]->condition;
        self::assertNotNull($condition);
        self::assertSame('is_attacker|is_defender&alone', $condition->label());
    }

    /**
     * **363 (task-131) — « *While a friendly unit defends alone, **it** gets +2 [M]* »**
     * (`Wuju Bladesman`, ogs-019-024) : la condition porte sur l'objet VISÉ.
     *
     * Ce que ce test tient et qu'aucun autre ne verrait est la **population** : elle est lue sur
     * la DÉCLARATION de la liaison dans la condition (« *a friendly unit* ») et non sur le `target`
     * du modificateur, qui n'est qu'un renvoi ({@see PassiveAbility} `#la-population-dune-liaison`).
     */
    public function test_a_condition_bound_to_the_visited_object_yields_a_population_grant(): void
    {
        $this->skipWithoutCorpus();

        $grants = PassiveAbility::friendlyGrantsIn(
            $this->staticAbilityAt(self::DEFENDER_LORD, 0),
            new DeclaredCharacteristics(),
        );

        self::assertCount(1, $grants);
        self::assertTrue($grants[0]->conditionOnTarget, '363 : la question se pose par destinataire');
        self::assertFalse($grants[0]->sourceOnly, 'une Legend ne se renforce pas elle-même');
        self::assertTrue($grants[0]->unitsOnly, '« *a friendly **unit*** »');
        self::assertFalse($grants[0]->excludesSource, 'la carte n’écrit aucun « *other* »');
        self::assertSame(2, $grants[0]->grant->amount);
        $condition = $grants[0]->condition;
        self::assertNotNull($condition);
        self::assertSame('is_defender&alone', $condition->label());
    }

    /**
     * <a id="les-six-refus-de-la-131"></a>
     * **Les SIX cartes de la task-131 qui restent dehors, chacune sous SON nom** — et la carte
     * réelle, jamais un nœud retapé (`#rien-nest-fabrique`).
     *
     * | Carte | Refus | Ce qu'il faudrait |
     * |---|---|---|
     * | `Sivir, Mercenary` ×2 | `condition:resource_spent:power` | une clef `power_spent` de la 1.42 **et** une charge utile sur le cri d'un permanent (419.4.a) |
     *
     * **`Jhin, Meticulous Killer` ×2 n'est pas dans cette table** : sa condition est lue, et ce qui
     * la refuse est sa FORME — un coût alternatif conditionnel (829, dont `AlternatePlayCost` n'a
     * qu'une valeur et aucune condition), compté sous `static:cost_gated` avec trois autres cartes.
     * Le test ci-dessous l'y tient quand même, parce qu'un refus qui se déplacerait sans qu'on le
     * voie est ce que cette table existe pour empêcher.
     *
     * @param list<string> $cardIds
     */
    #[DataProvider('taskOneThirtyOneRefusals')]
    public function test_the_six_cards_left_out_are_refused_by_their_own_name(array $cardIds, string $detail): void
    {
        $this->skipWithoutCorpus();

        foreach ($cardIds as $cardId) {
            $compilation = $this->compiler()->compile($cardId);

            self::assertFalse($compilation->isExecutable, $cardId.' est refusée');
            self::assertSame(
                EffectCompilationRefusal::UnsupportedAbility,
                $compilation->refusal,
                $cardId,
            );
            self::assertSame($detail, $compilation->detail, $cardId);
        }
    }

    /**
     * @return iterable<string, array{list<string>, string}>
     */
    public static function taskOneThirtyOneRefusals(): iterable
    {
        // `Sivir, Mercenary` ×2 a QUITTÉ cette table le 2026-10-01 (task-168) : le Power dépensé ce
        // tour est tenu par le joueur (schéma 1.72, `PowerSpentThisTurn`).
        // `Forbidding Waste` a QUITTÉ cette table le 2026-10-07 (task-187) : « *alone* » se compte au siège
        // de l'unité visée (`UnitIsAlone` `#ami-du-sujet`).
        // `Symbol of the Solari` a QUITTÉ cette table le 2026-09-24 (task-157) : son égalité de
        // Combat est un remplacement du 3d (740.3.a, 466.1.a.2), lu par `CombatTieReplacementShape`
        // et vérifié par `tests/Plugin/Riftbound/Game/Cleanup/CombatTieReplacementTest.php`.
        yield 'un coût alternatif CONDITIONNEL' => [
            ['unl-089-219', 'unl-089a-219'],
            'static:cost_gated',
        ];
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

        PassiveAbility::friendlyGrantsIn($ability, new DeclaredCharacteristics());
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
        // **704 — « *while I'm buffed* » EST LUE depuis la task-118**, par le dictionnaire de
        // `TargetState` ({@see \App\Plugin\Riftbound\Service\GameSetup\SourceConditionShape}
        // `#letat-est-le-quatrieme`) : ce qui refuse ici est la PORTÉE, que la 359.3.f.1 exige.
        yield 'condition nommée sans portée' => [
            self::passive(['condition' => ['kind' => 'named', 'conditionId' => 'is_buffed']]),
            'static:condition:named:is_buffed:subject',
        ];
        yield 'condition nommée que le dictionnaire ignore' => [
            self::passive(['condition' => ['kind' => 'named', 'conditionId' => 'is_mighty']]),
            'static:condition:named:is_mighty',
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

        // 740.1.a — `enemy` est lu depuis la task-148 (`FriendlyGrant` `#un-camp-ennemi`), `null` (les
        // deux sièges) depuis la task-159 (`FriendlyGrant` `#les-deux-camps`, `BattlefieldPassivesTest`).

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
            self::passive([], ['target' => self::target(['namedConditions' => ['was_played_from_hand']])]),
            'static:target:filter:namedConditions:was_played_from_hand',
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
                // 824 — la SECONDE Dependent Ability, écartée du « carries » exactement comme la
                // 828 l'est du suivant : son accord est rendu par `levelGrants()` et jamais par
                // `friendlyGrants()`, donc le compter ici ferait rougir `#un-seul-lecteur` sur un
                // lecteur qui n'est pas le sien. Elle est écartée ICI et non dans
                // `arithmeticMightSteps()`, qui est un COMPTEUR de corpus (`#la-mesure`) : y
                // toucher ferait bouger une mesure publiée sans qu'aucune passive ait bougé.
                $carries = $carries
                    || (is_array($ability)
                        && !LevelAbility::isDependentAbility($ability)
                        && $this->arithmeticMightSteps($ability) !== []);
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
     * **`#un-seul-lecteur` une seconde fois, pour la couche ABILITY** — la précédente ne porte que
     * sur `arithmeticMightSteps()`, qui exclut par construction un `operation: grant_keyword`.
     * `Captain Farron` ne serait donc jamais vu par elle, et c'est exactement le trou que ce test
     * ferme.
     *
     * **Une Dependent Ability (828) est écartée du « carries »** : `readFriendlyGrants()` la
     * saute délibérément (elle a son propre lecteur, `EmpoweredAbility::grantsIn()`), donc une
     * carte dont le SEUL `grant_keyword` est une 828 — `Shadow Fiend`, `Brutal Hunter`,
     * `Kinkou Lifeblade` (task-41, tranche 3) — n'a rien à faire dire à `friendlyGrants()`.
     */
    public function test_the_compiler_and_the_printed_source_agree_on_grant_keyword_cards_too(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $printed = $this->printed();
        $disagreements = [];

        foreach ($this->corpusIds() as $cardId) {
            $carries = false;
            foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
                $carries = $carries
                    || ($this->carriesAGrantKeywordStep($ability)
                        && !EmpoweredAbility::isDependentAbility($ability)
                        && !LevelAbility::isDependentAbility($ability)
                        // 805 (task-164) — `[Accelerate]` accordé hors de la main n'est pas un accord
                        // de couche : `PermissionGrants` le lit (`AccelerateGrantShape`).
                        && !AccelerateGrantShape::isAccelerateGrant($ability)
                        // 819 (task-165) — `[Quick-Draw]` accordé en main, la même stance.
                        && !QuickDrawGrantShape::isQuickDrawGrant($ability));
            }

            if (!$carries || !$compiler->compile($cardId)->isExecutable) {
                continue;
            }

            if ($printed->friendlyGrants($this->unit($cardId)) === []) {
                $disagreements[] = $cardId;
            }
        }

        self::assertSame([], $disagreements, 'rule 477.2 : `#un-seul-lecteur`');
    }

    /**
     * <a id="un-seul-lecteur-du-niveau"></a>
     * **`#un-seul-lecteur` une TROISIÈME fois, pour la Level Ability (824)** — et c'est le seul
     * défaut que la task-64 tranche 2 puisse produire.
     *
     * Une carte que le compilateur accepte parce que son `[Level N]` est lisible, mais dont
     * `levelGrants()` ne rendrait rien, serait jouable en promettant une Might qui ne monterait
     * jamais : le silence exact que les deux tests précédents existent pour empêcher, sur la
     * troisième famille de passives.
     *
     * **Un `cost_modifier` de niveau est écarté du « carries »**, et pas par commodité : c'est une
     * passive de COÛT (356.4), lue par `CostModifierShape` et appliquée par `CostResolver`, qui ne
     * pèse sur aucune couche de la 477. `Concentrate` (unl-091-219) est exactement ce cas — elle
     * compile, et `levelGrants()` rend `[]` **à raison**.
     */
    public function test_the_compiler_and_the_printed_source_agree_on_level_cards(): void
    {
        $this->skipWithoutCorpus();

        $compiler = $this->compiler();
        $printed = $this->printed();
        $disagreements = [];

        foreach ($this->corpusIds() as $cardId) {
            $carries = false;
            foreach (($this->artifact($cardId)['abilities'] ?? []) as $ability) {
                // 054.1 (task-100) — et un `[Level N]` qui INTERDIT n'accorde rien non plus : il
                // est lu par `LevelAbility::restrictionsIn()` et appliqué par
                // `PermissionRestrictions`, exactement comme la passive de coût ci-dessus.
                // `Master Yi, Unstoppable` (unl-059-219) est ce cas — elle compile, et
                // `levelGrants()` rend `[]` **à raison**.
                // 824.1.b.1 (task-180) — ni un niveau qui GAGNE une déclenchée ou un `[Add]` (lus par
                // l'oreille et par le geste `add:`), ni celui d'un SORT, dont le `[Text]` est une
                // instruction de son effet (`LevelAbility` `#un-sort-lit-son-niveau`) : aucun n'accorde
                // rien à une couche, et `levelGrants()` rend `[]` **à raison**.
                $carries = $carries
                    || (is_array($ability)
                        && LevelAbility::isDependentAbility($ability)
                        && !CostModifierShape::isCostAbility($ability)
                        && !PassiveAbility::isRestriction($ability)
                        && LevelAbility::triggeredIn($ability) === null
                        && LevelAbility::activatedIn($ability) === null
                        // 363 (task-186) — un niveau qui accorde à une POPULATION amie est lu par
                        // `friendlyGrants()` (`LevelAbility` `#une-population-sous-un-niveau`).
                        && !LevelAbility::targetsAPopulation($ability)
                        && !self::isSpell($this->artifact($cardId)));
            }

            if (!$carries || !$compiler->compile($cardId)->isExecutable) {
                continue;
            }

            if ($printed->levelGrants($this->unit($cardId)) === []) {
                $disagreements[] = $cardId;
            }
        }

        self::assertSame([], $disagreements, 'rule 824.1.c : `#un-seul-lecteur-du-niveau`');
    }

    /**
     * **Et le MÊME balayage dans l'autre sens : les trois cartes de niveau que le corpus fait
     * réellement entrer**, nommées plutôt que comptées.
     *
     * `Gustwalker` porte les DEUX couches de la 477 dans un seul nœud (« *+1 [M] and [Ganking]* »),
     * ce qui est la forme la plus complète du corpus et la seule qui éprouve les deux résolveurs à
     * la fois.
     *
     * **SEPT depuis la task-91, quatre auparavant** : `Mosstomper` (unl-047-219) et les deux
     * tirages de `Master Yi, Tempered` (unl-113) accordent `[Deflect]` à un niveau, et la 809.3 en
     * fait une caractéristique accordable (`AdditionalCostKeyword`) — leur `[Level N]` se lit donc
     * en entier, là où le mot-clef inconnu refusait le nœud tout entier.
     *
     * **QUATRE ici et TROIS dans les listes de corpus, et l'écart est le fait à retenir** :
     * `Scorchclaw` (unl-016-219) accorde bel et bien son `[Level 3]`, et la carte reste **refusée**
     * — elle porte une seconde capacité que ce moteur ne sait pas exécuter. Une source PRÊTE sur une
     * carte qu'aucune main n'offre n'est pas une contradiction : la lecture est une propriété de
     * l'artefact, l'offre une propriété du moteur entier, et c'est justement ce que
     * `#un-seul-lecteur-du-niveau` mesure dans l'autre sens.
     */
    public function test_exactly_these_corpus_cards_grant_something_at_a_level(): void
    {
        $this->skipWithoutCorpus();

        $printed = $this->printed();
        $granting = [];

        foreach ($this->corpusIds() as $cardId) {
            if ($printed->levelGrants($this->unit($cardId)) !== []) {
                $granting[] = $cardId;
            }
        }

        self::assertSame([
            'unl-016-219',
            'unl-047-219',
            'unl-075-219',
            'unl-094-219',
            'unl-098-219',
            'unl-113-219',
            'unl-113a-219',
        ], $granting);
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

    /**
     * @param array<string, mixed> $artifact
     */
    private static function isSpell(array $artifact): bool
    {
        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (is_array($ability) && ($ability['kind'] ?? null) === 'spell_effect') {
                return true;
            }
        }

        return false;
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
