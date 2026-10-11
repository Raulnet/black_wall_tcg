<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Ast\Grammar\TriggerSubject;
use App\Plugin\Riftbound\Game\Battlefield;
use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Effect\CompiledInstruction;
use App\Plugin\Riftbound\Game\Effect\ConditionalInstruction;
use App\Plugin\Riftbound\Game\Effect\CostGatedInstruction;
use App\Plugin\Riftbound\Game\Effect\EffectStep;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Effect\ModifierInstruction;
use App\Plugin\Riftbound\Game\Effect\PlacementDestination;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Layers\DeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\EffectDuration;
use App\Plugin\Riftbound\Game\Layers\EffectLayer;
use App\Plugin\Riftbound\Game\Layers\LayersResolver;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\ModifierOperation;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\RestrictedPermission;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\ActivationCost;
use App\Plugin\Riftbound\Game\Play\AmbushPermission;
use App\Plugin\Riftbound\Game\Play\PlayLocation;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Play\TargetTag;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\Trigger\EventProducer;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;
use App\Plugin\Riftbound\Game\Trigger\SubjectCondition;
use App\Plugin\Riftbound\Game\Trigger\UnemittedEvent;
use App\Plugin\Riftbound\Game\ZoneId;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use App\Plugin\Riftbound\Service\GameSetup\EffectCompilationRefusal;
use App\Plugin\Riftbound\Service\GameSetup\PlacementShape;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler;
use App\Plugin\Riftbound\Service\GameSetup\RiftboundTokenIdentity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * **Ce que le compilateur refuse**, sur des artefacts écrits à la main plutôt que sur le corpus.
 *
 * Le corpus est mesuré ailleurs (`riftbound:effects:coverage`, et le test de la liste jouable), et
 * il ne peut pas répondre à la question posée ici : chaque motif de refus doit avoir un cas qui le
 * produit, y compris ceux qu'aucune carte d'aujourd'hui ne déclenche. Un motif sans cas est un
 * motif dont on ne sait pas s'il marche.
 *
 * Les artefacts sont écrits dans un répertoire temporaire au lieu d'être ajoutés aux fixtures :
 * ceux-ci portent de vraies cartes, et une carte inventée s'y confondrait avec le corpus.
 */
final class RiftboundEffectCompilerTest extends TestCase
{
    /** 357.2 — « *this* », la source qui paie avec elle-même ({@see ActivationCost} `#self`). */
    private const SELF_TARGET = [
        'bindingId' => null,
        'determiner' => 'self',
        'quantity' => null,
        'filter' => [],
        'zone' => null,
        'reference' => ['role' => 'self'],
    ];

    /** 355.12 — un objet que la carte NOMME ailleurs qu'elle-même, donc une cible du rang. */
    private const OTHER_TARGET = [
        'bindingId' => null,
        'determiner' => 'a',
        'quantity' => null,
        'filter' => ['cardTypeIds' => ['unit']],
        'zone' => null,
        'reference' => null,
    ];

    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/rb-effect-compiler-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.json') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** La forme même de `Progress Day` : un `spell_effect`, une `action`, un nombre constant. */
    public function test_a_plain_draw_spell_compiles_to_one_step(): void
    {
        $this->artifact('plain', [$this->spellEffect($this->action('draw', 4))]);

        $compilation = $this->compiler()->compile('plain');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertCount(1, $compilation->effect->steps);
        self::assertSame(ExecutableEffect::Draw, $compilation->effect->steps[0]->effect);
        self::assertSame(4, $compilation->effect->steps[0]->amount);
    }

    /** 359.3.d — un `sequence` s'aplatit dans l'ordre du texte, jamais en ensemble. */
    public function test_a_sequence_flattens_in_order(): void
    {
        $this->artifact('seq', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [$this->action('channel', 1), $this->action('draw', 2)],
        ])]);

        $compilation = $this->compiler()->compile('seq');

        self::assertNotNull($compilation->effect);
        self::assertSame(
            [ExecutableEffect::Channel, ExecutableEffect::Draw],
            array_map(static fn (object $s): CompiledInstruction => $s->effect, $compilation->effect->steps),
        );
    }

    /**
     * Une carte sans capacité est **exécutable et n'exécute rien** — les deux réponses que `null`
     * seul ne saurait pas distinguer (`EffectCompilation`).
     */
    public function test_a_card_with_no_ability_is_executable_with_nothing_to_execute(): void
    {
        $this->artifact('vanilla', []);

        $compilation = $this->compiler()->compile('vanilla');

        self::assertTrue($compilation->isExecutable);
        self::assertNull($compilation->effect);
    }

    /**
     * Les trois mots-clefs **purement permissifs** sont ignorés — voir `RiftboundEffectCompiler`
     * `#permissifs`, et 811.3 pour le seul que le règlement n'appelle pas Permissive.
     */
    public function test_the_three_permissive_keywords_do_not_block_a_card(): void
    {
        foreach (['action', 'reaction', 'hidden'] as $keywordId) {
            $this->artifact($keywordId, [
                ['kind' => 'keyword', 'keywordId' => $keywordId, 'value' => null],
                $this->spellEffect($this->action('draw', 1)),
            ]);

            self::assertTrue($this->compiler()->compile($keywordId)->isExecutable, $keywordId);
        }
    }

    /**
     * **813.1.c.1 — la permission que la compilation ignore et que le timing lit.**
     *
     * Les deux lectures portent sur le même mot-clef et ne servent pas à la même chose : `compile()`
     * l'ignore parce qu'il n'ajoute rien à la résolution (813.3), `isReaction()` le demande parce
     * qu'il décide de *quand* la carte peut être jouée. Le test les tient ensemble, ce qui est le
     * seul endroit où la cohabitation est vérifiable — les séparer laisserait un jour l'un des deux
     * lire une autre chaîne.
     */
    public function test_the_reaction_keyword_is_ignored_by_compilation_and_read_by_timing(): void
    {
        $this->artifact('react', [
            ['kind' => 'keyword', 'keywordId' => 'reaction', 'value' => null],
            $this->spellEffect($this->action('draw', 1)),
        ]);
        // La même carte sans le mot-clef : le seul écart est la permission.
        $this->artifact('plain-spell', [$this->spellEffect($this->action('draw', 1))]);

        $compiler = $this->compiler();

        self::assertTrue($compiler->isReaction('react'), '813.1.c.1');
        self::assertFalse($compiler->isReaction('plain-spell'), 'aucun mot-clef, aucune permission');

        // 813.3 — « It is only Permission » : la compilation rend exactement les mêmes PAS.
        // La comparaison porte sur `steps` et non sur le `CompiledEffect` entier depuis la task-86 :
        // celui-ci porte désormais son ADRESSE (391, {@see EffectAddress} `#pourquoi`), qui nomme la
        // carte par construction — deux cartes ne peuvent donc jamais rendre le même objet, et ce
        // n'est pas ce que la 813.3 promet.
        self::assertEquals(
            $compiler->compile('plain-spell')->effect?->steps,
            $compiler->compile('react')->effect?->steps,
            '813.3 : la permission ne change rien à ce qui s’exécute',
        );
    }

    /**
     * **⚖️ n°2 de la task-28 (option A) — le MÊME lecteur répond aux deux moitiés de la 338.1.a.2.**
     *
     * ```
     * 338.1.a.2. …or one that will have Reaction when played under appropriate circumstances.
     * 822.1.b.   …"I have [Reaction] as long as I'm being played to a battlefield where you control
     *            Units."
     * ```
     *
     * Le test tient les **quatre** cases de la table de vérité sur **un seul plateau**, ce qui est
     * ce qui rend la condition observable — deux montages différents auraient laissé un doute sur ce
     * qui a changé :
     *
     * | | à la Base | au Battlefield où le siège a une unité |
     * |---|---|---|
     * | imprime `[Reaction]` | **oui** (813.1.c.1 ne connaît aucune condition) | **oui** |
     * | porte `[Ambush]` | **non** — la 822.1.b dit « *a battlefield* » | **oui** |
     *
     * La ligne du haut est celle qu'on casserait en écrivant la condition à la place de la lecture
     * nue plutôt qu'après elle ; celle du bas à droite est ce que la tranche ajoute.
     */
    public function test_ambush_grants_reaction_only_at_the_location_that_earns_it(): void
    {
        $this->artifact('ambusher', [['kind' => 'keyword', 'keywordId' => 'ambush', 'value' => null]]);
        $this->artifact('react', [['kind' => 'keyword', 'keywordId' => 'reaction', 'value' => null]]);

        $game = Boardgame::newDuel('m-amb', 'Alice', 'Bo', rngSeed: 2);
        $game->setBattlefields([
            new Battlefield(new CardInstance('bf:0', 'a-battlefield', 0, 0, ZoneId::Battlefield)),
        ]);
        $game->battlefieldAt(0)->units->add(new CardInstance('p0:u', 'a-unit', 0, 0, ZoneId::Battlefield));

        $compiler = $this->compiler();
        $here = PlayLocation::battlefield(0);

        self::assertTrue($compiler->wouldHaveReaction('ambusher', $game, 0, $here), '822.1.b');
        self::assertFalse(
            $compiler->wouldHaveReaction('ambusher', $game, 0, PlayLocation::base()),
            '822.1.b — « a battlefield », donc pas chez soi',
        );
        self::assertFalse(
            $compiler->wouldHaveReaction('ambusher', $game, 1, $here),
            '822.1.b — « where YOU control Units » : le siège 1 n’en a aucune là',
        );

        // 813.1.c.1 — un `[Reaction]` imprimé n'a aucune condition, et la surcharge ne le rogne pas.
        self::assertTrue($compiler->wouldHaveReaction('react', $game, 0, PlayLocation::base()));
        self::assertTrue($compiler->wouldHaveReaction('react', $game, 0, null), 'un sort n’a aucune Location');
    }

    /**
     * **Un autre mot-clef permissif ne donne PAS la permission de la 813.**
     *
     * `[Action]` (806.1) est lui aussi ignoré par la compilation et autorise à jouer « *during
     * showdowns on any player's turn* » — ce qui n'est pas un Closed State. Les confondre reviendrait
     * à ouvrir la fenêtre de la 359.3.c à des cartes que la 338.1.a.2 refuse, et c'est exactement le
     * genre de rapprochement que le tableau `#permissifs` existe pour empêcher.
     */
    public function test_another_permissive_keyword_does_not_grant_reaction(): void
    {
        $this->artifact('act', [
            ['kind' => 'keyword', 'keywordId' => 'action', 'value' => null],
            $this->spellEffect($this->action('draw', 1)),
        ]);

        self::assertTrue($this->compiler()->compile('act')->isExecutable, '806.1 : ignoré, donc jouable');
        self::assertFalse($this->compiler()->isReaction('act'), '806.1 n’est pas 813.1.c.1');
    }

    /**
     * Un artefact absent ne donne aucune permission — même stance que partout (`#reaction`).
     *
     * Le cas est réel et pas théorique : les artefacts sont gitignorés, donc une copie fraîche du
     * dépôt n'en a aucun. Répondre `true` par défaut ferait jouer n'importe quoi en état Closed.
     */
    public function test_a_missing_artifact_grants_no_reaction(): void
    {
        self::assertFalse($this->compiler()->isReaction('nothing-on-disk'));
    }

    /**
     * **`quick_draw` est le contre-exemple qui a fixé le critère, et il a changé de côté**
     * (task-61 T2). La 819.1 en fait un mot-clef Permissive *et* un Triggered Ability keyword :
     * « marqué Permissive » restait le mauvais critère — il n'est plus **ignoré**, il est
     * **APPLIQUÉ**, par la cinquième famille de `GrantableKeywords` (task-57).
     *
     * ```
     * 819.1.b. Cards with Quick-Draw have Reaction inherently.
     * 819.1.c. It allows cards to be played and Attached using Reaction timing.
     * ```
     *
     * Deux réponses dans un seul test parce que c'est un seul fait : la carte compile, ET elle
     * porte la permission de la 813.1.c.1 sans l'imprimer (`#reaction`).
     */
    public function test_a_permissive_keyword_that_also_triggers_is_applied_and_grants_reaction(): void
    {
        $this->artifact('qd', [
            ['kind' => 'keyword', 'keywordId' => 'quick_draw', 'value' => null],
            $this->spellEffect($this->action('draw', 1)),
        ]);

        self::assertTrue($this->compiler()->compile('qd')->isExecutable, 'rule 819.1');
        self::assertTrue($this->compiler()->isReaction('qd'), 'rule 819.1.b');
    }

    /**
     * **819.2 — « *no effect beyond the first instance* » : redondant, donc sans X.** Un
     * `[Quick-Draw 2]` imprimé dirait quelque chose que rien n'applique, exactement comme un
     * `[Ganking 2]` (810.2) — et c'est `TriggeredKeyword::carriesAmount()` qui range la famille du
     * bon côté, jamais un littéral tenu par le compilateur.
     */
    public function test_a_valued_quick_draw_is_refused(): void
    {
        $this->artifact('qd2', [
            ['kind' => 'keyword', 'keywordId' => 'quick_draw', 'value' => 2],
            $this->spellEffect($this->action('draw', 1)),
        ]);

        $this->assertRefused('qd2', EffectCompilationRefusal::UnsupportedKeyword, 'quick_draw:valued');
    }

    /**
     * **819.1.c — la capacité synthétisée est une ATTACHE dont le porteur est une cible.**
     *
     * La carte attachée est la SOURCE (818.1.b), donc le pas ne la nomme pas ; ce qui se désigne
     * est le porteur (818.1.b.1 : « *Equip's choice is a Target* »), une unité que vous contrôlez.
     * Sans `requirement`, l'attache se ferait sur le premier objet venu — ou sur rien.
     */
    public function test_a_synthesized_quick_draw_attaches_to_a_chosen_friendly_unit(): void
    {
        $compilation = $this->compiler()->compileKeywordAbility(TriggeredKeyword::QuickDraw, 'peu-importe');

        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];

        self::assertSame(ExecutableEffect::Attach, $step->effect, 'rule 819.1.c');
        self::assertFalse($step->onSource, 'rule 818.1.b : la source est ce qu’on attache');
        self::assertNotNull($step->requirement);
        self::assertSame(['unit'], $step->requirement->cardTypeIds, 'rule 818.1.b.1');
        self::assertSame(TargetController::Friendly, $step->requirement->controller);
    }

    /**
     * **821.1.c — la capacité que `[Weaponmaster]` écrit, et sa POLARITÉ est l'inverse de la 819.**
     *
     * Chez Quick-Draw la source EST ce qui s'attache et le porteur se désigne ; ici la source est
     * l'unité (« *attach it to **this unit*** ») et ce qui se désigne est l'Equipment. Les deux
     * pas portent le MÊME `ExecutableEffect::Attach` : ce qui les sépare est `attachesChosen`, et
     * le confondre attacherait l'unité à son propre équipement.
     */
    public function test_a_synthesized_weaponmaster_attaches_a_chosen_equipment_to_its_source(): void
    {
        $compilation = $this->compiler()->compileKeywordAbility(TriggeredKeyword::Weaponmaster, 'peu-importe');

        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];

        self::assertSame(ExecutableEffect::Attach, $step->effect, 'rule 821.1.c');
        self::assertTrue($step->attachesChosen, 'rule 821.1.c : la SOURCE est le Top-Most');
        self::assertFalse($step->onSource, '821.1.c : l’objet désigné reste une cible de la 355.8');
        self::assertNotNull($step->requirement);
        self::assertSame(['gear'], $step->requirement->cardTypeIds, '40 Equipment du corpus, 40 gear');
        self::assertSame(TargetController::Friendly, $step->requirement->controller);
        self::assertSame(TargetTag::Equipment, $step->requirement->tag, 'rule 821.1.c : le tag');
    }

    /**
     * **821 n'est PLUS un motif de refus par son nom** — le pendant de la 819 : dès qu'une famille
     * connaît le mot, `assertIgnorableKeyword()` cesse de refuser la carte, et ce qui décide
     * ensuite est le reste de son texte.
     */
    public function test_a_printed_weaponmaster_no_longer_refuses_its_card(): void
    {
        $this->artifact('wm', [
            ['kind' => 'keyword', 'keywordId' => 'weaponmaster', 'value' => null],
        ]);

        self::assertTrue($this->compiler()->compile('wm')->isExecutable, 'rule 821');
    }

    /**
     * **`[Weaponmaster 2]` n'existe pas** : la 821 ne compte rien — elle désigne un Equipment et
     * en paie l'`[Equip]`. Un montant imprimé est donc un artefact malformé, pas une variante.
     */
    public function test_a_valued_weaponmaster_is_refused(): void
    {
        $this->artifact('wm2', [
            ['kind' => 'keyword', 'keywordId' => 'weaponmaster', 'value' => 2],
        ]);

        $this->assertRefused('wm2', EffectCompilationRefusal::UnsupportedKeyword, 'weaponmaster:valued');
    }

    /** Un mot-clef paramétré ne peut pas être « seulement une permission » : sa valeur dit quelque chose. */
    public function test_a_valued_permissive_keyword_is_refused(): void
    {
        $this->artifact('valued', [
            ['kind' => 'keyword', 'keywordId' => 'reaction', 'value' => 2],
            $this->spellEffect($this->action('draw', 1)),
        ]);

        $this->assertRefused('valued', EffectCompilationRefusal::UnsupportedKeyword, 'reaction:valued');
    }

    /**
     * **807 / 814 — les deux mots-clefs APPLIQUÉS ne refusent plus une carte** (task-23, tranche 1).
     *
     * Ils ne sont **pas** entrés dans `IGNORED_KEYWORDS` et ce test le dit par sa forme : il les
     * passe avec ET sans valeur, ce qu'aucun mot-clef ignoré ne peut faire — le test voisin
     * (`test_a_valued_permissive_keyword_is_refused`) montre qu'une valeur y refuse la carte. Ce
     * qui les autorise ici n'est pas leur innocuité, c'est l'existence de leur lecteur
     * (`RiftboundEffectCompiler` `#appliques`, `LayersResolver` `#assault-et-shield`).
     */
    public function test_the_two_might_keywords_are_applied_rather_than_refused(): void
    {
        foreach (MightKeyword::cases() as $keyword) {
            foreach ([null, 2] as $value) {
                $cardId = $keyword->value . '-' . var_export($value, true);
                $this->artifact($cardId, [
                    ['kind' => 'keyword', 'keywordId' => $keyword->value, 'value' => $value],
                    $this->spellEffect($this->action('draw', 1)),
                ]);

                self::assertTrue($this->compiler()->compile($cardId)->isExecutable, $cardId);
            }
        }
    }

    /**
     * **Une valeur qui n'est pas un entier reste un refus**, et ce n'est pas de la prudence de
     * style : le résolveur lirait `null` et appliquerait la valeur implicite de la 807.1.b.3,
     * c'est-à-dire **1**, sur une carte dont l'artefact ne dit pas ça. Aucun cas au corpus, et le
     * contrôle est ce qui le vérifie plutôt que de le supposer.
     */
    public function test_a_might_keyword_with_a_malformed_value_is_refused(): void
    {
        $this->artifact('bad-assault', [
            ['kind' => 'keyword', 'keywordId' => 'assault', 'value' => 'deux'],
            $this->spellEffect($this->action('draw', 1)),
        ]);

        $this->assertRefused('bad-assault', EffectCompilationRefusal::UnsupportedKeyword, 'assault:malformed_value');
    }

    /**
     * **`[Tank]` (815) ÉTAIT le faux frère, et il a désormais son applicateur — ce test est la
     * vérification OPPOSÉE de celui qu'il remplace (task-54, 2026-08-31).**
     *
     * Il s'appelait `test_the_neighbouring_combat_keyword_is_still_refused` et disait : « *il porte
     * lui aussi sur un Combat, mais il change l'**assignation** des dégâts (467.2.c) et non le
     * Might … les laisser entrer par ressemblance aurait été le mensonge que la tranche évite
     * précisément en fermant la liste sur `MightKeyword`* ». **Les deux moitiés de cette phrase
     * restent vraies** — ce qui a changé est qu'un lecteur existe : `CombatProcess::assign()` trie
     * les cibles à Tank en tête (815.1.b, 815.1.c.2), donc le mot-clef n'est plus refusé.
     *
     * **Il n'entre PAS par ressemblance, et c'est exactement ce que le garde protégeait** : il
     * entre sous une **quatrième famille**, `AssignmentKeyword`, et jamais sous `MightKeyword`.
     * C'est le mouvement d'`[Assault X]` (task-23) et de `[Ganking]` (task-28) pour la troisième
     * fois — un mot-clef entre le jour où quelque chose l'applique, jamais parce qu'il ressemble à
     * un voisin.
     *
     * **Ce que ce test affirme est ce que SEUL le compilateur peut dire** : une carte qui imprime
     * `[Tank]` et rien d'autre est exécutable. La séparation des familles, elle, est tenue par le
     * TYPE et vérifiée là où elle vit (`GrantableKeywordsTest` — `tryFrom('tank')` rend
     * `AssignmentKeyword::Tank`), donc le résolveur ne peut pas l'additionner à une Might : il
     * compare par `===` contre `MightKeyword::cases()`.
     */
    public function test_the_neighbouring_combat_keyword_is_applied_rather_than_refused(): void
    {
        $this->artifact('tanky', [
            ['kind' => 'keyword', 'keywordId' => 'tank', 'value' => null],
            $this->spellEffect($this->action('draw', 1)),
        ]);

        self::assertTrue($this->compiler()->compile('tanky')->isExecutable, '815 — Tank est appliqué depuis la task-54');
    }

    /**
     * **377 / 404.1.a — une capacité activée à coût STANDARD ne refuse plus sa carte** (task-29).
     *
     * <a id="activee-acceptee"></a>
     * Ce test s'appelait `test_an_ability_kind_out_of_scope_is_refused_by_its_kind` et affirmait
     * l'inverse : « *une capacité **activée** reste hors périmètre : elle demande qu'un joueur
     * l'active* ». C'est exactement ce que la task-29 écrit — un joueur peut l'activer (378) — donc
     * la sentinelle a rougi le jour prévu et dit maintenant ce qui reste vrai.
     *
     * **Ce qui est vérifié ici est la JOUABILITÉ de la carte et pas ce que la capacité fait** : ses
     * pas ne rejoignent jamais ceux de la carte (377, elle est répétable et se déclare quand son
     * contrôleur veut), donc `compile()` rend un effet **nul** sur une carte qui n'a qu'elle. Les
     * additionner ferait piocher `Renata Glasc` en entrant sur le plateau.
     */
    public function test_an_activated_ability_with_a_standard_cost_no_longer_refuses_its_card(): void
    {
        $this->artifact('act', [$this->activated([$this->resourceCost('energy', 1)], $this->action('draw', 1))]);

        $compilation = $this->compiler()->compile('act');

        self::assertTrue($compilation->isExecutable);
        self::assertNull($compilation->effect, 'ses pas ne sont pas ceux de la carte (377)');
    }

    /**
     * **356.7 / 357.2 — un coût NON STANDARD refuse par sa famille**, et c'est ce qui rend chaque
     * ligne du rapport de couverture actionnable (`RiftboundEffectCompiler` `#cout-standard`).
     *
     * Le `detail` nomme la famille et jamais la carte : `riftbound:effects:coverage` groupe par lui,
     * donc `activated_cost:exhaust` dit « 58 cartes attendent le même travail » là où un
     * `activated` opaque n'en disait aucune.
     *
     * @param array<string, mixed> $cost
     */
    #[DataProvider('nonStandardCosts')]
    public function test_an_activated_ability_with_a_non_standard_cost_is_refused_by_its_family(
        array $cost,
        string $detail,
    ): void {
        $this->artifact('act', [$this->activated([$cost], $this->action('draw', 1))]);

        $this->assertRefused('act', EffectCompilationRefusal::UnsupportedAbility, $detail);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function nonStandardCosts(): iterable
    {
        // 423.5 (task-114) — la DÉFAUSSE est payée depuis la task-114, donc ce qui reste refusé
        // est ce que sa lecture ne sait pas faire : un montant que le plateau dérive. Un montant
        // constant ferait varier ce qu'il faut désigner pendant qu'on désigne
        // ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
        // `#la-defausse-est-un-cout`).
        yield 'une défausse dont le montant est dérivé (423.5)' => [
            [
                'kind' => 'discard',
                'amount' => ['kind' => 'count', 'amount' => null],
                'target' => null,
            ],
            'activated_cost:discard:amount:count',
        ];
        // **Une famille ÉCRITE, mais qui vise ailleurs que la source** — et c'est le refus qu'il
        // ne faut pas confondre avec le précédent (`RiftboundEffectCompiler` `#cout-non-standard`) :
        // le geste existe, ce qui manque est de DEMANDER QUOI.
        yield 'exhaust d’une AUTRE unité (357.2)' => [
            ['kind' => 'exhaust', 'target' => self::filteredTarget()],
            'activated_cost:exhaust:not_self',
        ];

        // 729 — `xp` N'EST PLUS un refus depuis la task-64 : c'est une ressource du JOUEUR que la
        // 730.2 fait dépenser, comptée dans `ActivationCosts::$xp` et jamais dans le Rune Pool.
        // Une ressource inconnue, elle, reste nommée — le refus n'a plus d'occupant au corpus, et
        // il est éprouvé sur une forme inventée plutôt que supprimé.
        yield 'une ressource que la 163 et la 729 ne connaissent pas' => [
            ['kind' => 'resource', 'resource' => 'glory', 'amount' => 3, 'domain' => null],
            'activated_cost:glory',
        ];
        // 417.6 — un recyclage depuis une AUTRE zone que le Trash. La zone est nommée dans le
        // motif, donc le rapport dit ce qu'il faudrait écrire.
        yield 'un recyclage depuis une zone que la 417.6 ne sait pas payer' => [
            [
                'kind' => 'recycle',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => [
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => [],
                    'zone' => ['zoneId' => 'hand', 'owner' => ['role' => 'controller']],
                ],
            ],
            'activated_cost:recycle:zone:hand',
        ];
        // 417.1.c — « *each player recycles to their own decks* » : recycler depuis le Trash d'un
        // AUTRE joueur est un geste distinct, sans occupant au corpus.
        yield 'un recyclage depuis le Trash d’un autre joueur' => [
            [
                'kind' => 'recycle',
                'amount' => ['kind' => 'constant', 'amount' => 1],
                'target' => [
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => [],
                    'zone' => ['zoneId' => 'trash', 'owner' => ['role' => 'opponent']],
                ],
            ],
            'activated_cost:recycle:owner:opponent',
        ];
    }

    /**
     * **135.2.e.5.a — un Power SANS DOMAINE dans un coût d'activation est le symbole `[A]`**, et il
     * compile depuis la task-102.
     *
     * ```
     * 135.2.e.5.  Power of any Domain is represented by a swirling rainbow symbol. Its shorthand
     *             is [A].
     * 135.2.e.5.a When required as a cost, [A] can be paid by Power of any Domain.
     * ```
     *
     * Il entre dans le champ que le surcoût de la 809.1.c.1 avait ouvert — un seul champ, un seul
     * chemin de paiement ({@see \App\Plugin\Riftbound\Game\Play\CardCost} `#any-power`) —, et
     * **il ne nomme aucun domaine** : `powerDomain()` reste `null`, ce qui est ce qui le distingue
     * d'un Power de couleur.
     */
    public function test_a_power_without_a_domain_is_the_any_domain_symbol(): void
    {
        $this->artifact('act', [$this->activated(
            [
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null],
            ],
            $this->action('draw', 1),
        )]);

        $activations = $this->compiler()->activations('act', 'p0:base-1:0');

        self::assertCount(1, $activations);
        self::assertSame(2, $activations[0]->cost()->anyPower, '135.2.e.5 — deux [A]');
        self::assertSame(0, $activations[0]->cost()->power, 'aucun Power de couleur');
        self::assertNull($activations[0]->cost()->powerDomain(), '[A] ne nomme aucun domaine');
    }

    /**
     * **417.3 / 417.6 — « *Recycle N from your trash* » est un coût, avec son montant et sa
     * population** (task-102).
     *
     * Il ne voyage pas dans `nonStandardCosts()` — cette liste-là est fermée par « la source paie
     * avec elle-même » ({@see ActivationCost} `#le-recyclage-nest-pas-ici`) — mais dans un champ à
     * lui, comme l'XP. Ce que `paidWith()` en dit porte le **montant**, parce que « *Recycle 3* »
     * et « *Recycle 1* » ne coûtent pas la même chose.
     */
    public function test_a_recycle_from_the_trash_is_a_cost_with_its_amount(): void
    {
        $this->artifact('act', [$this->activated(
            [[
                'kind' => 'recycle',
                'amount' => ['kind' => 'constant', 'amount' => 3],
                'target' => [
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => [],
                    'zone' => ['zoneId' => 'trash', 'owner' => ['role' => 'controller']],
                ],
            ]],
            $this->action('draw', 1),
        )]);

        $activations = $this->compiler()->activations('act', 'p0:base-1:0');

        self::assertCount(1, $activations);
        self::assertSame([], $activations[0]->nonStandardCosts(), '`nonStandard` reste la liste du `#self`');

        $recycle = $activations[0]->costs->recycle;
        self::assertNotNull($recycle);
        self::assertSame(3, $recycle->amount);
        self::assertSame(TargetZone::Trash, $recycle->requirement->zone);
        self::assertSame(['recycle:3'], $activations[0]->costs->paidWith(), '357.2 — l’identifiant porte le montant');
    }

    /**
     * **357.2 — les trois coûts que la SOURCE paie avec elle-même sont acceptés** (task-29,
     * tranche 2).
     *
     * <a id="couts-self"></a>
     * Le critère n'est pas la famille mais **qui paie** : `exhaust`, `kill` et `spend_buff` visant
     * `self` ne posent aucune question, donc l'étape 4 les paie sans rien demander
     * (`ActivationCost` `#self`). Les trois sont portés par la même capacité ici, ce qui vérifie
     * aussi le « *in any order* » de la 357.2 — l'ordre du texte est gardé et ne décide de rien.
     */
    public function test_the_three_self_costs_are_accepted_in_the_order_of_the_text(): void
    {
        $this->artifact('act', [$this->activated([
            $this->resourceCost('energy', 1),
            ['kind' => 'exhaust', 'target' => self::selfTarget()],
            ['kind' => 'spend_buff', 'target' => self::selfTarget()],
            ['kind' => 'kill', 'target' => self::selfTarget()],
        ], $this->action('draw', 1))]);

        $activations = $this->compiler()->activations('act', 'p0:base-1:0');

        self::assertCount(1, $activations);
        self::assertSame(1, $activations[0]->cost()->energy, '357.1 — la part du Rune Pool');
        self::assertSame(
            [ActivationCost::Exhaust, ActivationCost::SpendBuff, ActivationCost::Kill],
            $activations[0]->nonStandardCosts(),
            '357.2 — dans l’ordre du texte',
        );
    }

    /**
     * **Un coût `self` d'une famille SANS ACTION refuse quand même**, et le détail le dit.
     *
     * Ce test s'éprouvait sur `disempower` jusqu'à la task-102, qui lui a donné son geste (443) :
     * il s'éprouvait sur `banish` jusqu'à la task-170 (`The Zero Drive`, `ActivationCost::Banish`) et
     * s'éprouve désormais sur `recall`, une famille qu'aucun coût ne sait payer. Ce qui est vérifié n'a pas bougé d'un mot — un coût qui vise bien `self` passe le
     * contrôle de FORME et refuse quand même, sans `:not_self` —, et c'est ce qui empêche les deux
     * moitiés du contrôle de se confondre.
     *
     * **`banish` a pourtant sa Game Action depuis la task-94**, et c'est ce qui rend la ligne
     * intéressante : la 428.1 fait quitter sa zone à la carte bannie, donc « *Banish me* » comme
     * coût d'une capacité activée n'est pas le geste que la 94 a écrit. Il reste refusé par son
     * nom, avec un seul occupant au corpus refusé plus haut.
     */
    public function test_a_self_cost_of_a_family_with_no_action_is_still_refused(): void
    {
        $this->artifact('act', [$this->activated(
            [['kind' => 'recall', 'target' => self::selfTarget()]],
            $this->action('draw', 1),
        )]);

        $this->assertRefused('act', EffectCompilationRefusal::UnsupportedAbility, 'activated_cost:recall');
    }

    /**
     * **443 — « *Disempower me* » est un coût que ce moteur paie depuis la task-102.**
     *
     * Le miroir du test ci-dessus, et c'est le couple qui dit ce qui a changé : la famille avait un
     * `case` refusé « par vacuité d'action », elle a désormais son geste
     * ({@see \App\Plugin\Riftbound\Game\Action\Disempower}). Elle reste du `#self` au sens
     * strict, donc elle voyage bien dans `nonStandardCosts()`.
     */
    public function test_a_disempower_cost_compiles_and_travels_with_the_self_costs(): void
    {
        $this->artifact('act', [$this->activated(
            [['kind' => 'disempower', 'target' => self::selfTarget()]],
            $this->action('draw', 1),
        )]);

        $activations = $this->compiler()->activations('act', 'p0:base-1:0');

        self::assertCount(1, $activations);
        self::assertSame([ActivationCost::Disempower], $activations[0]->nonStandardCosts());
        self::assertSame(['disempower'], $activations[0]->costs->paidWith());
        self::assertSame('443.1.a.1', ActivationCost::Disempower->rule());
    }

    /**
     * **383.3.e — une restriction de FRÉQUENCE refuse**, et depuis la task-41 elle le fait **sous
     * son propre nom**.
     *
     * Ce test disait `activated:use_restriction` tout court : la tranche 2 de la task-41 lit la
     * forme que le mot-clef `[Empower]` déplie (827.1.c.1) et laisse les quatre autres refuser
     * **chacune par son nom** (`RiftboundEffectCompiler` `#restriction-lue`), donc le motif
     * s'allonge de la fréquence qu'il refuse. Ce qui est éprouvé n'a pas bougé — « *once each
     * turn* » demande une mémoire de tour que le plateau ne porte pas — mais le rapport de
     * couverture dit désormais laquelle des cinq formes retient la carte.
     */
    public function test_an_activated_ability_with_an_unread_frequency_restriction_is_refused(): void
    {
        // 377.2.b (task-165) — `once_per_turn` se lit (`ActivationRestriction` `#une-fois-par-tour`) ;
        // une fréquence que le vocabulaire ne connaît pas garde son refus nommé.
        $ability = $this->activated([$this->resourceCost('energy', 1)], $this->action('draw', 1));
        $ability['useRestriction'] = ['kind' => 'use_restriction', 'frequency' => 'twice_per_turn'];
        $this->artifact('act', [$ability]);

        $this->assertRefused('act', EffectCompilationRefusal::UnsupportedAbility, 'activated:use_restriction:twice_per_turn');
    }

    /** **404.2 / 404.3** — une remise sur le coût d'activation refuse, comme la 356.4 le fait déjà. */
    public function test_an_activated_ability_with_an_unreadable_cost_modifier_is_refused(): void
    {
        $ability = $this->activated([$this->resourceCost('energy', 1)], $this->action('draw', 1));
        // 356.4.b — une remise porte un MONTANT ; un nœud qui n'en écrit aucun ne dit pas de
        // combien le coût baisse, donc il est refusé sous le nom de sa forme et jamais ignoré
        // (task-106, {@see \App\Plugin\Riftbound\Service\GameSetup\ActivationDiscountShape}).
        $ability['costModifiers'] = [[
            'kind' => 'cost_modifier',
            'appliesTo' => 'ability_activation_cost',
            'direction' => 'decrease',
        ]];
        $this->artifact('act', [$ability]);

        $this->assertRefused(
            'act',
            EffectCompilationRefusal::UnsupportedAbility,
            'activated:cost_modifier:amount:shape',
        );
    }

    /**
     * **404 — la seule portée qu'un modificateur écrit sur une capacité puisse avoir.** Une remise
     * qui viserait le coût d'une CARTE est une passive de la 356.4.a, lue ailleurs et refusée ici
     * sous le nom de ce qu'elle vise.
     */
    public function test_an_activated_cost_modifier_of_another_scope_is_refused(): void
    {
        $ability = $this->activated([$this->resourceCost('energy', 1)], $this->action('draw', 1));
        $ability['costModifiers'] = [['kind' => 'cost_modifier', 'appliesTo' => 'own_play_cost']];
        $this->artifact('act', [$ability]);

        $this->assertRefused(
            'act',
            EffectCompilationRefusal::UnsupportedAbility,
            'activated:cost_modifier:appliesTo:own_play_cost',
        );
    }

    /**
     * **Deux symboles de Power de domaines DIFFÉRENTS ne sont pas portables par `CardCost`.**
     *
     * L'artefact nomme le domaine de chaque symbole, donc l'ambiguïté des 41 cartes bi-domaine de
     * `CardCost` `#domaine` ne se pose pas ici — celle-ci est réelle, et le refus la nomme plutôt
     * que d'en choisir un.
     */
    public function test_an_activated_ability_paid_in_two_domains_is_refused(): void
    {
        $this->artifact('act', [$this->activated(
            [$this->resourceCost('power', 1, 'mind'), $this->resourceCost('power', 1, 'fury')],
            $this->action('draw', 1),
        )]);

        $this->assertRefused('act', EffectCompilationRefusal::UnsupportedAbility, 'activated_cost:two_domains');
    }

    /**
     * **407.5 — ce qu'UNE capacité activée exécute**, la question que `compile()` ne pose pas.
     *
     * `compileAbility()` la portait pour les seules **déclenchées** (383.3) ; la 402.1 lui donne un
     * second sujet. La branche activée n'appelle PAS `assertNoTarget()`, et c'est la seule ligne où
     * les deux diffèrent : la 355.5.b vise une déclenchée, dont les cibles seraient choisies par un
     * moment qui n'a pas de producteur — une activée les choisit à l'étape 2 de son propre process
     * (403.2), par le même producteur qu'une carte.
     */
    public function test_an_activated_ability_compiles_what_it_executes(): void
    {
        $this->artifact('act', [$this->activated([$this->resourceCost('energy', 1)], $this->action('draw', 2))]);

        $compilation = $this->compiler()->compileAbility('act', 0);

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertCount(1, $compilation->effect->steps);
    }

    /**
     * **378 — les capacités qu'un siège peut DÉCLARER, dans l'ordre de l'artefact.**
     *
     * `Renata Glasc, Mastermind` (sfd-088-221) est la carte du corpus qui fonde cette méthode : elle
     * écrit deux « : » et ses deux capacités font des choses opposées. L'index rendu est celui de
     * l'artefact, jamais un rang re-numéroté (`RiftboundTurnActions` `#activate`).
     */
    public function test_activations_are_listed_with_their_artifact_index(): void
    {
        $this->artifact('two', [
            $this->activated([$this->resourceCost('energy', 1)], $this->action('draw', 1)),
            ['kind' => 'keyword', 'keywordId' => 'action', 'value' => null],
            $this->activated([$this->resourceCost('energy', 4)], $this->action('draw', 3)),
        ]);

        $activations = $this->compiler()->activations('two', 'p0:base-1:0');

        self::assertCount(2, $activations);
        self::assertSame(0, $activations[0]->abilityIndex);
        self::assertSame(2, $activations[1]->abilityIndex, 'le rang de l’artefact, pas un compteur');
        self::assertSame(1, $activations[0]->cost()->energy);
        self::assertSame(4, $activations[1]->cost()->energy);
        self::assertSame('p0:base-1:0', $activations[0]->instanceId);
    }

    /**
     * **Une capacité que ce moteur ne saurait pas activer est SAUTÉE, jamais refusée**
     * (`RiftboundEffectCompiler` `#activations`).
     *
     * `fromAbilities()` a déjà refusé la carte entière dans ce cas, donc une carte qui atteint ce
     * lecteur les a toutes bonnes ; le `try` est ce qui garde les deux lectures d'accord sans les
     * faire s'appeler l'une l'autre.
     */
    public function test_an_unactivatable_ability_is_skipped_rather_than_refused(): void
    {
        $this->artifact('mix', [
            // `recall` n'a aucun coût qui sache le payer : la capacité est sautée, pas refusée.
            // (Elle s'éprouvait sur `disempower` avant la task-102, sur `banish` avant la task-170.)
            $this->activated([['kind' => 'recall', 'target' => self::selfTarget()]], $this->action('draw', 1)),
            $this->activated([$this->resourceCost('energy', 2)], $this->action('draw', 1)),
        ]);

        $activations = $this->compiler()->activations('mix', 'p0:base-1:0');

        self::assertCount(1, $activations);
        self::assertSame(1, $activations[0]->abilityIndex);
    }

    /**
     * **Le test sentinelle de la tranche, reformulé parce que son nom mentait désormais.**
     *
     * Il s'appelait `..._while_the_artifact_does_not_carry_its_subject` et attendait un refus sur
     * un déclenchement parfaitement formé : c'était le blocage de la tranche 2, et
     * `docs/tasks/task-04` annonçait qu'il rougirait le jour où la grammaire porterait le sujet.
     * Il a rougi le 2026-08-13 (schéma CardAst 2.150), et ce qu'il vérifie maintenant est ce qui
     * reste vrai : **un artefact d'avant ce champ est refusé**, parce qu'on ne peut pas distinguer
     * « aucune restriction » d'« une restriction que le parseur n'a pas enregistrée ».
     *
     * Le détail change avec lui — `no_subject` et non plus la liste des événements — et c'est le
     * point : le motif ne dit plus « aucun déclenchement n'est lisible », il dit « celui-ci vient
     * d'un artefact périmé ».
     */
    public function test_a_trigger_from_an_artifact_older_than_the_subject_field_is_refused(): void
    {
        $this->artifact('trig', [$this->triggered('card_played', $this->action('draw', 1))]);

        $this->assertRefused('trig', EffectCompilationRefusal::TriggerSubjectUnknown, 'no_subject');
    }

    /**
     * **383.4.a — « when you play *me* » compile, et c'est ce qui débloque `Cloud Drake`.**
     *
     * L'assertion qui compte n'est pas qu'il compile mais **ce qu'il rend** : un `TriggerListener`
     * qui exige la source (`requiresTheSource()`), sans quoi le détecteur le ferait partir à chaque
     * carte jouée par son contrôleur — le défaut exact que le champ `subject` existe pour empêcher.
     */
    public function test_a_self_subject_yields_a_listener_that_requires_its_own_source(): void
    {
        $this->artifact('self', [$this->triggeredOn(
            'card_played',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        self::assertTrue($this->compiler()->compile('self')->isExecutable);

        $listeners = $this->compiler()->listeners('self');
        self::assertCount(1, $listeners);
        self::assertSame(0, $listeners[0]->abilityIndex);
        self::assertSame([GameEvent::CardPlayed], $listeners[0]->events);
        self::assertTrue($listeners[0]->requiresTheSource(), 'rule 383.4.a');
        self::assertFalse($listeners[0]->filtersTheObject());
    }

    /**
     * **359.3.f.1 — « here » exige lui aussi que le fait soit arrivé à cette source.**
     *
     * C'est ce qui a corrigé `Grove of the God-Willow`, qui partait deux fois : une par battlefield
     * tenu, faute que le nœud porte sa localité.
     */
    public function test_a_here_location_yields_a_listener_that_requires_its_own_source(): void
    {
        $this->artifact('here', [$this->triggeredOn(
            'held',
            ['object' => 'any', 'filter' => null, 'location' => 'here'],
            $this->action('draw', 1),
        )]);

        $listeners = $this->compiler()->listeners('here');
        self::assertCount(1, $listeners);
        self::assertTrue($listeners[0]->requiresTheSource(), 'rule 359.3.f.1');
    }

    /** Aucune restriction, et l'artefact le dit explicitement : la capacité part sur tout. */
    public function test_an_unrestricted_subject_yields_a_listener_that_requires_nothing(): void
    {
        $this->artifact('any', [$this->triggeredOn(
            'held',
            ['object' => 'any', 'filter' => null, 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        $listeners = $this->compiler()->listeners('any');
        self::assertCount(1, $listeners);
        self::assertFalse($listeners[0]->requiresTheSource());
        self::assertFalse($listeners[0]->filtersTheObject());
    }

    /**
     * **`unrecorded` est le refus qui n'est pas une limite de ce moteur** : la grammaire a consommé
     * une restriction sans la représenter, et elle est tarifée dans `report-gaps`.
     *
     * Les deux axes le disent séparément, et le détail les nomme tous les deux : un objet perdu et
     * un lieu perdu ne se corrigent pas au même endroit du parseur.
     */
    public function test_an_unrecorded_subject_is_refused_on_either_axis(): void
    {
        $this->artifact('unrecObj', [$this->triggeredOn(
            'card_played',
            ['object' => 'unrecorded', 'filter' => null, 'location' => 'unrecorded'],
            $this->action('draw', 1),
        )]);
        $this->assertRefused('unrecObj', EffectCompilationRefusal::TriggerSubjectUnknown, 'unrecorded/unrecorded');

        $this->artifact('unrecLoc', [$this->triggeredOn(
            'card_played',
            ['object' => 'any', 'filter' => null, 'location' => 'unrecorded'],
            $this->action('draw', 1),
        )]);
        $this->assertRefused('unrecLoc', EffectCompilationRefusal::TriggerSubjectUnknown, 'any/unrecorded');
    }

    /**
     * **Le filtre de `Lady of Luminosity - Starter`, évaluable et donc accepté** : « a spell with
     * Energy cost 5 or more ».
     *
     * Deux champs, et ils reviennent dans le `TriggerListener` sous une forme que le détecteur peut
     * comparer sans relire un artefact (`TriggerListener` `#pourquoi-typé`).
     */
    public function test_an_evaluable_filter_yields_its_types_and_its_floors(): void
    {
        $this->artifact('filtered', [$this->triggeredOn(
            'card_played',
            $this->filteredSubject(['spell'], ['energy_cost' => 5]),
            $this->action('draw', 1),
        )]);

        $listeners = $this->compiler()->listeners('filtered');
        self::assertCount(1, $listeners);
        self::assertTrue($listeners[0]->filtersTheObject());
        self::assertSame(['spell'], $listeners[0]->cardTypeIds);
        self::assertSame(['energy_cost' => 5], $listeners[0]->statFloors);
    }

    /**
     * **Un champ de filtre que ce moteur n'évalue pas fait refuser la carte, en le nommant.**
     *
     * C'est la discipline d'`UNREPRESENTED_FIELDS` appliquée au sujet (`#filtre`) : `is_mighty` est
     * une Might **courante** (709) que la task-25 a bornée au Cleanup, et l'ignorer ferait partir la
     * capacité sur n'importe quelle unité. Trois cartes du corpus en portent un.
     *
     * **Le refus nomme le PRÉDICAT depuis la task-80**, et pas seulement le champ : trois des cinq
     * du corpus sont évalués (`#etats-nommes`), donc « `namedConditions` » tout court ne dirait plus
     * lequel bloque.
     */
    public function test_a_filter_field_this_engine_does_not_evaluate_refuses_the_card(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        // `is_mighty` est ÉVALUÉ depuis la task-158 (`SubjectCondition` `#mighty`) : `is_at_my_battlefield`
        // reste le prédicat nommé non écrit (`RiftboundEffectCompiler` `#etats-nommes`).
        $subject['filter']['filter']['namedConditions'] = ['is_at_my_battlefield'];

        // task-187 — sur `card_played` et `returned`, le prédicat EST le « *here* » de la source
        // (`RiftboundEffectCompiler` `#ici-ecrit-en-predicat`), et sur une mort depuis la task-196 (la mort
        // note sa Location) ; sur un Ready, il garde son refus.
        $this->artifact('here', [$this->triggeredOn('unit_readied', $subject, $this->action('draw', 1))]);

        $this->assertRefused(
            'here',
            EffectCompilationRefusal::UnsupportedTrigger,
            'filter.namedConditions:is_at_my_battlefield',
        );
    }

    /**
     * **`is_token` est ÉVALUÉ, et il voyage jusqu'au listener** (⚖️ n°2 de la task-80, option A).
     *
     * 185.1 en fait une **identité** et non un état : rien ne la fait tomber, donc elle se lit
     * partout, y compris au look-back. Deux nœuds du corpus, tous deux sur `card_played`.
     */
    public function test_an_is_token_condition_compiles_and_travels_to_the_listener(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $subject['filter']['filter']['namedConditions'] = ['is_token'];

        $this->artifact('jeton', [$this->triggeredOn('card_played', $subject, $this->action('draw', 1))]);

        $listeners = $this->compiler()->listeners('jeton');

        self::assertCount(1, $listeners);
        self::assertSame([SubjectCondition::Token], $listeners[0]->conditions);
    }

    /**
     * <a id="letat-tombe-au-look-back"></a>
     * **UN ÉTAT QUE LE CHANGEMENT DE ZONE FAIT TOMBER EST REFUSÉ SUR UN FAIT DE LOOK-BACK**
     * (`RiftboundEffectCompiler` `#un-etat-qui-tombe`).
     *
     * `is_stunned` et `is_buffed` sont lisibles — la 76 a écrit le premier, la 704 le second — et
     * **le couple (prédicat, événement) décide** : `CardInstance::moveTo()` les remet à zéro
     * (124.1, 705), donc sur un `permanent_killed` (808.1.d.3, l'objet est déjà au Trash quand le
     * détecteur regarde) le prédicat répondrait `false` par construction et la capacité ne
     * partirait jamais.
     *
     * **C'est la mesure du corpus qui rend ce refus décisif** : les deux occurrences n'écoutent
     * QUE `permanent_killed` (`Solari Shrine`, `Vanguard Helm`), donc l'évaluation écrite à côté
     * n'a aujourd'hui aucun occupant — et c'est ce que ce test dit dans les deux sens.
     */
    public function test_a_state_that_falls_with_the_zone_is_refused_on_a_look_back_event(): void
    {
        // `is_stunned` a quitté cette liste avec la task-148 : le Kill NOTE l'état avant le
        // déplacement (schéma 1.57, `SubjectCondition` `#note-par-le-fait`) — voir le test suivant.
        // `is_buffed` le suit sur une MORT depuis la task-157 (705, schéma 1.65) ; le fait de
        // look-back qui ne note rien reste la sortie du Board (319.6, `left_board`).
        foreach (['is_buffed', 'is_stunned'] as $named) {
            $subject = $this->filteredSubject(['unit'], []);
            $subject['filter']['filter']['namedConditions'] = [$named];

            // Un fait de look-back (429, `GameEvent::looksBack()`) : refusé, en nommant le prédicat.
            $this->artifact('mort-' . $named, [
                $this->triggeredOn('left_board', $subject, $this->action('draw', 1)),
            ]);
            $this->assertRefused(
                'mort-' . $named,
                EffectCompilationRefusal::UnsupportedTrigger,
                'filter.namedConditions:' . $named . ':looks_back',
            );

            // Le même prédicat sur un fait qui ne regarde pas en arrière : il compile.
            $this->artifact('joue-' . $named, [
                $this->triggeredOn('card_played', $subject, $this->action('draw', 1)),
            ]);
            $listeners = $this->compiler()->listeners('joue-' . $named);

            self::assertCount(1, $listeners, $named);
            self::assertSame([SubjectCondition::from($named)], $listeners[0]->conditions, $named);
        }
    }

    /**
     * **424.1.a / 359.3.e.13 — `is_stunned` sur une mort COMPILE** (schéma 1.57, task-148) : le
     * fait note l'état avant que le changement de zone ne le fasse tomber.
     */
    public function test_a_state_the_kill_records_compiles_on_a_look_back_event(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $subject['filter']['filter']['namedConditions'] = ['is_stunned'];

        $this->artifact('mort-stunned', [$this->triggeredOn('permanent_killed', $subject, $this->action('draw', 1))]);
        $listeners = $this->compiler()->listeners('mort-stunned');

        self::assertCount(1, $listeners);
        self::assertSame([SubjectCondition::Stunned], $listeners[0]->conditions);
    }

    /**
     * **740.1.a — « *another* » est une ligne, et toute autre exclusion est refusée par son nom.**
     *
     * Les 10 nœuds du corpus disent `{role: self}` ; une exclusion qui viserait autre chose
     * désignerait un objet que le sujet ne nomme pas.
     */
    public function test_an_excludes_self_compiles_and_anything_else_is_refused(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $subject['filter']['filter']['excludes'] = ['role' => 'self'];

        $this->artifact('autre', [$this->triggeredOn('permanent_killed', $subject, $this->action('draw', 1))]);

        $listeners = $this->compiler()->listeners('autre');

        self::assertCount(1, $listeners);
        self::assertTrue($listeners[0]->excludesSelf);
        self::assertTrue($listeners[0]->admitsObject('moi', 'un-autre'));
        self::assertFalse($listeners[0]->admitsObject('moi', 'moi'));

        $other = $this->filteredSubject(['unit'], []);
        $other['filter']['filter']['excludes'] = ['role' => 'controller'];

        $this->artifact('excl-autre', [$this->triggeredOn('permanent_killed', $other, $this->action('draw', 1))]);

        $this->assertRefused(
            'excl-autre',
            EffectCompilationRefusal::UnsupportedTrigger,
            'filter.excludes:controller',
        );
    }

    /**
     * **Un `matches_filter` sur `event_param: card` est un filtre de SUJET écrit à l'ancienne**
     * (`RiftboundEffectCompiler` `#matches-filter`), donc il compile — et l'égalité au sujet est
     * **contrôlée**, jamais supposée.
     */
    public function test_a_matches_filter_that_restates_the_subject_compiles(): void
    {
        $subject = $this->filteredSubject(['spell'], []);
        $ability = $this->triggeredOn('card_played', $subject, $this->action('draw', 1));
        $ability['trigger']['filters'] = [[
            'kind' => 'matches_filter',
            'of' => ['role' => 'event_param', 'eventParam' => 'card'],
            'filter' => $subject['filter']['filter'],
        ]];

        $this->artifact('redit', [$ability]);

        $listeners = $this->compiler()->listeners('redit');

        self::assertCount(1, $listeners);
        self::assertSame(['spell'], $listeners[0]->cardTypeIds);
    }

    /**
     * **Le sujet PEUT être nul et le `matches_filter` porter seul la restriction** — la forme
     * d'`unl-215-219`, la seule du corpus. Elle est ADOPTÉE comme filtre de sujet, ce qui est la
     * même lecture prise par l'autre bout.
     */
    public function test_a_matches_filter_is_adopted_when_the_subject_carries_none(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $inner = $subject['filter']['filter'];
        $subject['filter'] = null;

        $ability = $this->triggeredOn('card_played', $subject, $this->action('draw', 1));
        $ability['trigger']['filters'] = [[
            'kind' => 'matches_filter',
            'of' => ['role' => 'event_param', 'eventParam' => 'card'],
            'filter' => $inner,
        ]];

        $this->artifact('adopte', [$ability]);

        $listeners = $this->compiler()->listeners('adopte');

        self::assertCount(1, $listeners);
        self::assertSame(['unit'], $listeners[0]->cardTypeIds);
    }

    /**
     * Les trois formes de `matches_filter` que ce moteur refuse, **chacune par son nom** : une
     * liaison vers un pas d'effet, une charge utile qu'`EmittedEvent` ne porte pas, et un filtre
     * qui contredit le sujet.
     */
    public function test_the_matches_filter_forms_out_of_scope_are_refused_by_name(): void
    {
        $subject = $this->filteredSubject(['spell'], []);

        $cases = [
            'liaison' => [['role' => 'target_binding'], $subject['filter']['filter'], 'filters:matches_filter:of:target_binding'],
            'charge' => [['role' => 'event_param', 'eventParam' => 'player'], $subject['filter']['filter'], 'filters:matches_filter:param:player'],
            'contredit' => [['role' => 'event_param', 'eventParam' => 'card'], ['cardTypeIds' => ['unit']], 'filters:matches_filter:differs'],
        ];

        foreach ($cases as $id => [$of, $filter, $detail]) {
            $ability = $this->triggeredOn('card_played', $subject, $this->action('draw', 1));
            $ability['trigger']['filters'] = [['kind' => 'matches_filter', 'of' => $of, 'filter' => $filter]];

            $this->artifact('mf-' . $id, [$ability]);

            $this->assertRefused('mf-' . $id, EffectCompilationRefusal::UnsupportedTrigger, $detail);
        }
    }

    /** Un opérateur autre que `>=` dirait autre chose du seuil, et rien ne le devine. */
    public function test_a_comparison_operator_out_of_scope_is_refused(): void
    {
        $subject = $this->filteredSubject(['spell'], ['energy_cost' => 5]);
        $subject['filter']['filter']['statComparisons'][0]['operator'] = 'less_than';

        $this->artifact('lt', [$this->triggeredOn('card_played', $subject, $this->action('draw', 1))]);

        $this->assertRefused('lt', EffectCompilationRefusal::UnsupportedTrigger, 'operator:less_than');
    }

    /**
     * Une statistique qui n'est pas un coût **imprimé** demanderait de lire le plateau, pas le
     * corpus — `might` bouge en jeu (`#filtre`).
     */
    public function test_a_stat_this_engine_cannot_read_from_the_corpus_is_refused(): void
    {
        $subject = $this->filteredSubject(['unit'], ['might' => 3]);

        $this->artifact('might', [$this->triggeredOn('card_played', $subject, $this->action('draw', 1))]);

        $this->assertRefused('might', EffectCompilationRefusal::UnsupportedTrigger, 'stat:might');
    }

    /**
     * **`listeners()` ne liste que ce qui est intégralement exécutable** — voir `#ecoute`.
     *
     * C'est le contrôle qui compte pour un **battlefield** : il n'est jamais joué depuis une main,
     * donc rien d'autre ne le filtrerait. `Hallowed Tomb` est le cas réel — un déclenchement `held`
     * parfaitement lisible, sur un effet `conditional` dont la CONDITION reste hors de portée.
     *
     * Le détail nomme cette condition depuis la task-35 (`RiftboundEffectCompiler` `#conditional`) :
     * le nœud n'est plus refusé en bloc, et `Hallowed Tomb` compte l'existence d'une carte en
     * Champion Zone, que le prédicat `alone` ne sait pas dire.
     */
    public function test_a_listener_whose_effect_does_not_compile_is_not_listed(): void
    {
        $this->artifact('halfway', [$this->triggeredOn(
            'held',
            ['object' => 'any', 'filter' => null, 'location' => 'here'],
            ['kind' => 'conditional', 'condition' => ['kind' => 'existence'], 'then' => null, 'else' => null],
        )]);

        self::assertSame([], $this->compiler()->listeners('halfway'));
        $this->assertRefused('halfway', EffectCompilationRefusal::UnsupportedNode, 'conditional:existence:shape');
    }

    /**
     * **Une carte à moitié comprise n'écoute pas non plus** — le second contrôle de `#ecoute`.
     *
     * Le déclenchement est impeccable ; c'est sa **voisine** qui bloque. `Mel, Newly Awakened` est
     * le cas réel : « when you play me, draw 1 » à côté d'une capacité activée et d'une **static**
     * que ce moteur ne lit pas. Faire partir la première en ignorant la troisième reviendrait à
     * affirmer que la static ne la modifie pas, ce que rien ici ne sait.
     */
    public function test_a_listener_on_a_card_whose_other_ability_is_not_understood_is_not_listed(): void
    {
        $trigger = $this->triggeredOn(
            'card_played',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            $this->action('draw', 1),
        );

        $this->artifact('alone', [$trigger]);
        self::assertCount(1, $this->compiler()->listeners('alone'), 'seule, elle écoute');

        $this->artifact('mel', [$trigger, ['kind' => 'static', 'effect' => null]]);
        self::assertSame([], $this->compiler()->listeners('mel'), 'accompagnée d’une static, elle se tait');
    }

    /**
     * **383.3 / `compileAbility()` `#une-capacite`** — les pas d'une capacité déclenchée ne sont
     * PAS ceux de sa carte.
     *
     * `Cloud Drake` piocherait deux fois si on les additionnait : une en entrant sur le plateau,
     * une en tant que capacité. `compile()` rend donc « exécutable, rien à exécuter », et
     * `compileAbility()` rend le `draw`.
     */
    public function test_a_triggered_ability_compiles_apart_from_its_card(): void
    {
        $this->artifact('drake', [$this->triggeredOn(
            'card_played',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        $card = $this->compiler()->compile('drake');
        self::assertTrue($card->isExecutable);
        self::assertNull($card->effect, 'la carte n’exécute rien en résolvant');

        $ability = $this->compiler()->compileAbility('drake', 0);
        self::assertTrue($ability->isExecutable);
        self::assertNotNull($ability->effect);
        self::assertSame(
            [ExecutableEffect::Draw],
            array_map(static fn (object $s): CompiledInstruction => $s->effect, $ability->effect->steps),
        );
    }

    /** Un rang qui ne désigne aucune capacité déclenchée est un refus nommé, jamais un effet vide. */
    public function test_compiling_an_ability_that_is_not_a_trigger_is_refused(): void
    {
        $this->artifact('spell', [$this->spellEffect($this->action('draw', 1))]);

        $compilation = $this->compiler()->compileAbility('spell', 0);

        self::assertFalse($compilation->isExecutable);
        self::assertSame(EffectCompilationRefusal::UnsupportedAbility, $compilation->refusal);
        self::assertSame('spell#0', $compilation->detail);
    }

    /**
     * **Le refus le plus important de la tranche 2** : un événement que ce moteur n'émet pas.
     *
     * L'accepter serait le pire des comportements — la carte jouable, son texte promis, et la
     * capacité qui ne part **jamais**, sans erreur ni trace.
     *
     * **Il n'a pas cédé le 2026-08-16** : la décision qui pose le refus sur l'action plutôt que sur
     * la carte (`EventProducer` `#grain`) ne s'applique qu'aux faits que ce moteur ne produit
     * **pas**. Une pioche de tour se produit vraiment (414.2.a), et personne ne peut décliner ce
     * qui la fait arriver — le refus est donc toujours le seul comportement honnête.
     *
     * <a id="exemple-remplace-deux-fois"></a>
     * **L'exemple ÉTAIT `conquered`, et il a cessé d'en être un le 2026-08-26** (task-40,
     * tranche 2) : `CombatProcess::conquer()` le crie désormais (471.1). C'est le second
     * remplacement de cette famille de tests après celui de `kill` à la task-16, et il dit la même
     * chose — **un test qui garde un exemple périmé mesure la mauvaise chose sans le dire**.
     * **ET `draw` A CÉDÉ À SON TOUR le 2026-09-06** (task-87, tranche 2), qui lui a donné son cri
     * (414.1) : troisième remplacement de cette famille, même raison à chaque fois.
     * `ability_activated` (400) a pris la place à la task-155, qui a donné son cri à `left_board`, et
     * l'a rendue à la task-171 (377.2.a) : c'était le dernier `EngineFact` de la table. L'exemple est
     * désormais `cleanup_started`, un identifiant du dictionnaire qu'aucune des deux tables ne
     * connaît — le refus historique (`UnemittedEvent` `#cleanup-started-est-parti`), la même réponse.
     */
    public function test_a_trigger_on_an_event_this_engine_never_emits_is_refused(): void
    {
        $this->artifact('sortie', [$this->triggered('cleanup_started', $this->action('draw', 1))]);

        $this->assertRefused('sortie', EffectCompilationRefusal::UnemittedEvent, 'cleanup_started');
    }

    /**
     * **Cas 1 — l'inertie par vacuité** : rien ne produit le fait, donc la carte redevient jouable.
     *
     * `card_seen_while_looking` est le cas réel depuis la task-134 : **aucune règle ne nomme ce
     * moment** — le dictionnaire d'événements le dit lui-même — et rien de ce moteur ne crie qu'une
     * carte a été vue en regardant le dessus d'un deck, donc la capacité ne peut pas partir, et une
     * capacité qui ne part jamais ne ment sur rien.
     *
     * **L'exemple a été remplacé CINQ fois, et chaque fois pour la même raison.** Il était
     * `card_discarded` jusqu'au 2026-08-24 (la tranche 7b a écrit `Discard`, 423), `unit_stunned`
     * jusqu'au 2026-09-05 (la task-70 a écrit `Stun`, 424), `reveal` le même jour (la task-72 a
     * écrit `Reveal`, 425), `banish` jusqu'au 2026-09-07 (la task-94 a écrit `Banish`, 428) puis
     * `card_hidden` jusqu'au 2026-09-16 (la task-134 a écrit `Hide`, 422) —
     * c'est exactement ce que
     * `EventProducer` `#vacuite` annonce : « un `NoProducer` est un constat daté, et une capacité
     * inerte redevient bloquante le jour où un émetteur ou un handler naît ». Remplacer l'exemple
     * est le geste que la doctrine prévoit ; le garder aurait fait échouer le test pour la bonne
     * raison. **Cinq remplacements en vingt-trois jours** : c'est la vitesse à laquelle cette table
     * se vide, pas un accident de rédaction.
     *
     * **Il n'en reste que DEUX à prendre** (`card_seen_while_looking`, `might_changed`), et le jour
     * où le second partira il faudra écrire ce test autrement plutôt que de choisir un exemple :
     * une table vide est ce vers quoi ce dossier va.
     *
     * **L'effet n'est PAS examiné**, et c'est le point : celui de `Traveling Merchant` est un
     * `cost_gated` que ce moteur ne sait pas porter. Le refuser là-dessus refuserait une carte pour
     * un texte qui ne sera jamais lu.
     */
    public function test_a_trigger_on_an_event_nothing_produces_is_inert_rather_than_refused(): void
    {
        $this->artifact('vacuous', [$this->triggeredOn(
            'card_seen_while_looking',
            ['object' => 'self', 'location' => 'any'],
            ['kind' => 'cost_gated', 'cost' => ['kind' => 'discard'], 'then' => $this->action('draw', 1)],
        )]);

        $compilation = $this->compiler()->compile('vacuous');

        self::assertTrue($compilation->isExecutable, 'jouer la carte ne ment sur rien (359.2.c)');
        self::assertNull($compilation->effect, 'un déclenchement ne s’exécute pas en résolvant (383.3)');
        self::assertCount(1, $compilation->inertTriggers);
        self::assertSame(UnemittedEvent::CardSeenWhileLooking, $compilation->inertTriggers[0]->event);
        self::assertSame(EventProducer::NoProducer, $compilation->inertTriggers[0]->producer);
    }

    /**
     * **Une capacité inerte n'écoute RIEN**, et c'est la moitié qui rend l'inertie vraie.
     *
     * Inscrire l'écouteur serait inoffensif aujourd'hui — l'événement n'arrive pas — et faux le jour
     * où l'émetteur naîtrait : la carte se mettrait à agir sans que rien ne l'ait décidé.
     */
    public function test_an_inert_trigger_registers_no_listener(): void
    {
        $this->artifact('vacuous', [$this->triggeredOn(
            'card_seen_while_looking',
            ['object' => 'self', 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        self::assertSame([], $this->compiler()->listeners('vacuous'));
    }

    /**
     * **Le CAS 2 A DISPARU le 2026-08-25 — un déclenchement sur son propre Move n'est plus inerte,
     * il PART** (task-37).
     *
     * Ce test remplace `test_a_trigger_on_its_own_move_makes_the_card_playable_and_withholds_its_move`,
     * qui disait ceci :
     *
     * > **Cas 2 — le fait ne peut venir que du Move de l'unité elle-même**, donc la carte est
     * > jouable et son Move est retenu. C'est le cas motivant (`Traveling Merchant`, ogn-185-298)
     * > et le seul du corpus où l'inertie se **paie** : sans le refus de
     * > `RiftboundMoveAction::assertMovable()`, l'unité bougerait et sa capacité ne partirait pas —
     * > exactement le silence que le motif `unemitted_event` existe pour empêcher.
     *
     * `StandardMove` crie `move_completed` (455), donc l'événement est **émis** : la capacité n'est
     * plus inerte du tout, `inertTriggers` est vide, et elle est enregistrée comme écouteur. C'est
     * le mouvement que `EventProducer` `#vacuite` annonce pour un `NoProducer` — un émetteur qui
     * naît **referme** une inertie —, appliqué ici au dernier verdict qui restait.
     *
     * **La carte du corpus, elle, ne compile toujours pas**, et c'est mesuré plutôt que supposé :
     * `Traveling Merchant` est refusée sur son `reference.role` (nesté dans l'artefact) puis sur son
     * effet `cost_gated`. Cet artefact-ci est monté à la main avec la forme plate et un `draw`,
     * donc il éprouve **le moteur** et pas le corpus — ce que le fichier fait déjà partout ailleurs.
     */
    public function test_a_trigger_on_its_own_move_now_listens_instead_of_being_inert(): void
    {
        $this->artifact('merchant', [$this->triggeredOn(
            'move_completed',
            ['object' => 'self', 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        $compilation = $this->compiler()->compile('merchant');

        self::assertTrue($compilation->isExecutable);
        self::assertSame([], $compilation->inertTriggers, '455 est crié : plus rien à neutraliser');

        $listeners = $this->compiler()->listeners('merchant');
        self::assertCount(1, $listeners, 'la capacité écoute pour de bon');
        self::assertTrue($listeners[0]->listensTo(GameEvent::MoveCompleted));
    }

    /**
     * **Le Move d'une AUTRE unité fait partir la capacité aussi**, et c'est le renversement le plus
     * net de cette tranche.
     *
     * Ce test s'appelait `test_a_trigger_on_anyone_else_s_move_is_still_refused` et disait ceci :
     *
     * > **Le sujet décide du cas 2** — retenir un Move ne retient que CELUI de cette unité. Une
     * > capacité qui écoute le Move de n'importe quelle unité partirait quand l'unité d'en face
     * > bouge, et la retenue ne garantirait plus rien : le refus reste sur la carte.
     *
     * Le raisonnement était juste et **n'a plus d'objet** : il n'y a plus de retenue, donc plus rien
     * à garantir. Un sujet `any` n'est plus un motif de refus mais une **portée** — la capacité
     * s'enregistre, et c'est `RiftboundTriggerDetector` qui confronte le sujet à l'événement drainé
     * (383.2).
     *
     * C'est le cas 2 lu à l'envers : **ce qui interdisait la carte l'autorise**.
     *
     * **Le corpus n'en profite pas**, et c'est mesuré : ses 44 écoutantes de `move_completed` sont
     * toutes refusées ailleurs (`.agent/mesures.md#move-completed-remesure`). Cet artefact-ci est
     * monté à la main, donc il éprouve le **moteur** — ce que ce fichier fait partout.
     */
    public function test_a_trigger_on_anyone_else_s_move_now_compiles_and_listens(): void
    {
        $this->artifact('watcher', [$this->triggeredOn(
            'move_completed',
            ['object' => 'any', 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        $compilation = $this->compiler()->compile('watcher');

        self::assertTrue($compilation->isExecutable);
        self::assertSame([], $compilation->inertTriggers);
        self::assertCount(1, $this->compiler()->listeners('watcher'));
    }

    /**
     * **Un déclenchement qui écoute AUSSI un événement émis n'est pas inerte** — il peut partir.
     *
     * Le contrôle est écrit avant d'avoir un cas dans le corpus, parce que l'inverse serait
     * silencieux : la capacité partirait sur le `card_played` et sa moitié `reveal` serait
     * ignorée sans que rien ne le dise.
     *
     * L'exemple a suivi celui du test ci-dessus, pour la même raison et aux mêmes dates :
     * `card_discarded` jusqu'au 2026-08-24, `unit_stunned` puis `reveal` le 2026-09-05, `banish`
     * jusqu'au 2026-09-07 (task-94), `card_hidden` jusqu'au 2026-09-16 (task-134).
     */
    public function test_a_trigger_that_also_listens_for_an_emitted_event_is_refused(): void
    {
        $ability = $this->triggeredOn(
            'card_seen_while_looking',
            ['object' => 'self', 'location' => 'any'],
            $this->action('draw', 1),
        );
        $ability['trigger']['events'] = ['card_seen_while_looking', 'card_played'];

        $this->artifact('mixed', [$ability]);

        $this->assertRefused('mixed', EffectCompilationRefusal::UnemittedEvent, 'card_seen_while_looking');
    }

    /**
     * **Un événement que la table ne connaît pas fait refuser la carte** — le repli conservateur.
     *
     * On ignore alors tout de son producteur, et le pire comportement possible reste d'accepter
     * (`EventProducer` `#conservateur`). C'est aussi ce qui rend sûr l'arrivée d'un set : un
     * événement neuf refuse, il ne se faufile pas.
     */
    public function test_an_event_absent_from_the_table_is_refused(): void
    {
        $this->artifact('newset', [$this->triggeredOn(
            'a_brand_new_event',
            ['object' => 'self', 'location' => 'any'],
            $this->action('draw', 1),
        )]);

        $this->assertRefused('newset', EffectCompilationRefusal::UnemittedEvent, 'a_brand_new_event');
    }

    /**
     * 383.2.a — la clause conditionnelle qui suit la condition en fait partie (« *if I'm at a
     * battlefield* »), et depuis la task-118 ce moteur en LIT une partie : ce qui reste dehors est
     * refusé **par son nom** et jamais sous le mot `condition`
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\TriggerConditionShape} `#ce-qui-reste-refuse`).
     */
    public function test_a_trigger_with_an_extra_condition_is_refused_by_its_form(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['condition'] = ['kind' => 'existence'];

        $this->artifact('cond2', [$ability]);

        $this->assertRefused(
            'cond2',
            EffectCompilationRefusal::UnsupportedTrigger,
            'condition:existence:determiner:none',
        );
    }

    /**
     * **383.2.a — « *While I'm at a battlefield, …* » fait PARTIR ou NON la capacité**, et le
     * prédicat descend jusqu'au détecteur.
     *
     * C'est le ⚖️ n°1 de la task-118 (option A) lu à la compilation : la condition n'est pas
     * refusée, elle est **portée** — ce que le détecteur relit à chaque fait
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\TriggerListener} `#la-condition`).
     */
    public function test_a_trigger_condition_on_the_source_is_read_and_carried(): void
    {
        $ability = $this->triggeredOn(
            'card_played',
            ['object' => 'self', 'location' => 'any'],
            $this->action('draw', 1),
        );
        $ability['condition'] = [
            'kind' => 'named',
            'conditionId' => 'is_at_battlefield',
            'of' => ['reference' => ['role' => 'self']],
        ];

        $this->artifact('cond-lue', [$ability]);

        $listeners = $this->compiler()->listeners('cond-lue');

        self::assertCount(1, $listeners);
        self::assertNotNull($listeners[0]->condition);
        self::assertSame('is_at_battlefield', $listeners[0]->condition->label());
    }

    /**
     * **383.2.a — la condition porte sur la Condition ENTIÈRE**, clauses comprises : une carte à
     * deux clauses (383.3.a.3) n'en porte qu'UNE, et l'alternative n'en reçoit aucune.
     */
    public function test_a_trigger_condition_is_not_copied_into_an_alternative_clause(): void
    {
        $ability = $this->triggeredOn(
            'card_played',
            ['object' => 'self', 'location' => 'any'],
            $this->action('draw', 1),
        );
        $ability['condition'] = [
            'kind' => 'named',
            'conditionId' => 'is_at_battlefield',
            'of' => ['reference' => ['role' => 'self']],
        ];
        $ability['trigger']['alternatives'] = [[
            'events' => ['card_discarded'],
            'reference' => ['role' => 'controller'],
            'subject' => ['object' => 'any', 'location' => 'any', 'restrictions' => []],
        ]];

        $this->artifact('cond-alt', [$ability]);

        $listeners = $this->compiler()->listeners('cond-alt');

        self::assertCount(1, $listeners);
        self::assertNotNull($listeners[0]->condition);
        self::assertCount(1, $listeners[0]->alternatives);
        self::assertNull($listeners[0]->alternatives[0]->condition);
    }

    /**
     * 383 — un `reference.role` que ce moteur ne sait pas comparer n'est pas deviné.
     *
     * **`opponent` n'en fait plus partie depuis la task-80** (`RiftboundEffectCompiler`
     * `#role-opponent`) : en Duel il n'y a qu'un adversaire, donc c'est la comparaison de
     * `controller` inversée, une ligne.
     *
     * **`any_player` n'en fait plus partie depuis la task-138** (`#role-any-player`) : il ne
     * demande pas QUI est allié — il ne compare rien du tout —, et ce qui lui manquait était le
     * siège du FAIT sur l'item, que le schéma 1.52 porte
     * ({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity}). Les DEUX qui restent dehors
     * demandent tous deux de savoir qui est allié, ou un lot par siège que rien ne produit.
     */
    public function test_a_trigger_referencing_something_other_than_the_controller_is_refused(): void
    {
        // `self_or_teammate` compile depuis la task-170 (`RiftboundEffectCompiler` `#toi-ou-un-allie`).
        foreach (['each_player'] as $role) {
            $ability = $this->triggered('card_played', $this->action('draw', 1));
            $ability['trigger']['reference'] = ['role' => $role];

            $this->artifact('role-' . $role, [$ability]);

            $this->assertRefused('role-' . $role, EffectCompilationRefusal::UnsupportedTrigger, 'role:' . $role);
        }
    }

    /**
     * <a id="any-player-compile"></a>
     * **383.4 — `any_player` COMPILE depuis la task-138, et il ne compare AUCUN siège.**
     *
     * « *When **a player** plays a spell …* » part que le fait vienne du contrôleur ou d'en face,
     * ce qui est `none` sans comparaison pour une autre raison — l'un ne nomme aucun joueur, l'autre
     * les nomme tous ({@see RiftboundEffectCompiler} `#role-any-player`). Ce qui lui manquait
     * n'était pas la comparaison mais le **siège du fait** sur l'item, que le schéma 1.52 porte.
     */
    public function test_a_trigger_referencing_any_player_compiles(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['reference'] = ['role' => 'any_player'];

        $this->artifact('role-any-player-ok', [$ability]);

        $compilation = $this->compiler()->compile('role-any-player-ok');

        // Le rôle ne fait plus refuser : ce qui reste, s'il reste quelque chose, porte le nom d'un
        // AUTRE chantier — jamais `role:any_player`.
        self::assertNotSame('role:any_player', $compilation->detail, '383.4 : le rôle est comparable');
        self::assertContains(
            'any_player',
            RiftboundEffectCompiler::MATCHABLE_ROLES,
            'le détecteur doit savoir le lire, sinon `seatMatches()` lèverait',
        );
    }

    /**
     * **740.1.a — `opponent` COMPILE depuis la task-80, et il compare le siège à l'envers.**
     *
     * La moitié détecteur vit dans {@see TriggerListener::seatMatches()} ; ce test tient la moitié
     * compilation — la capacité n'est plus refusée, et le rôle voyage tel quel jusqu'au listener.
     */
    public function test_an_opponent_role_compiles_and_travels_to_the_listener(): void
    {
        $ability = $this->triggeredOn('card_played', TriggerSubject::any(), $this->action('draw', 1));
        $ability['trigger']['reference'] = ['role' => 'opponent'];

        $this->artifact('opp', [$ability]);

        $listeners = $this->compiler()->listeners('opp');

        self::assertCount(1, $listeners);
        self::assertSame('opponent', $listeners[0]->role);
        // Le fait est arrivé au siège 1, la source appartient au siège 0 : c'est bien l'adversaire.
        self::assertTrue($listeners[0]->seatMatches(0, 1));
        self::assertFalse($listeners[0]->seatMatches(0, 0));
    }

    /**
     * **383.4.a — AUCUN rôle : l'acteur est l'objet, et le sujet le décrit** (task-80,
     * `RiftboundEffectCompiler` `#role-none`).
     *
     * « *When a friendly unit dies* » ne nomme aucun joueur. La grammaire pose dans `reference` une
     * `TargetPhrase` qui **redit le sujet**, et le compilateur la lisait comme `role:none`, un
     * refus. Ce test tient les deux moitiés : la capacité compile, et son listener ne compare
     * **aucun** siège — le fait vaut qu'il vienne du siège 0 ou du siège 1.
     */
    public function test_a_trigger_without_a_role_reads_the_subject_as_its_actor(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $ability = $this->triggeredOn('permanent_killed', $subject, $this->action('draw', 1));
        $ability['trigger']['reference'] = [
            'bindingId' => 'trigger_subject',
            'determiner' => 'a',
            'quantity' => null,
            'zone' => null,
            'reference' => null,
            'filter' => $subject['filter']['filter'],
        ];

        $this->artifact('sans-role', [$ability]);

        $listeners = $this->compiler()->listeners('sans-role');

        self::assertCount(1, $listeners);
        self::assertSame('none', $listeners[0]->role);
        self::assertTrue($listeners[0]->seatMatches(0, 0));
        self::assertTrue($listeners[0]->seatMatches(0, 1));
    }

    /**
     * **La référence sans rôle doit RE-DIRE le sujet, jamais dire plus** — voir
     * `#reference-redit-le-sujet`. Une enveloppe qui porte une zone, une quantité ou un autre
     * filtre est une restriction, et l'aplatir la jetterait en silence.
     */
    public function test_a_reference_that_says_more_than_the_subject_is_refused(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $ability = $this->triggeredOn('permanent_killed', $subject, $this->action('draw', 1));
        $ability['trigger']['reference'] = [
            'bindingId' => 'trigger_subject',
            'determiner' => 'a',
            'quantity' => null,
            // Une zone que le sujet ne porte pas : la référence dit quelque chose de plus.
            'zone' => 'trash',
            'reference' => null,
            'filter' => $subject['filter']['filter'],
        ];

        $this->artifact('ref-differe', [$ability]);

        $this->assertRefused(
            'ref-differe',
            EffectCompilationRefusal::UnsupportedTrigger,
            'role:none:reference_differs',
        );
    }

    /**
     * **740.1.a — `filter.controller` voyage jusqu'au listener sous la forme d'un prédicat de
     * cible** ({@see TargetController}), et non d'une seconde comparaison écrite au détecteur.
     *
     * C'est le champ que la 189 fait lire sur l'OBJET du fait : une unité amie peut mourir de
     * l'action d'un adversaire, donc le siège de l'événement n'y répond pas.
     */
    public function test_a_subject_filter_carries_its_controller(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $subject['filter']['filter']['controller'] = 'enemy';

        $ability = $this->triggeredOn('permanent_killed', $subject, $this->action('draw', 1));
        $ability['trigger']['reference'] = ['role' => 'controller'];

        $this->artifact('ctrl', [$ability]);

        $listeners = $this->compiler()->listeners('ctrl');

        self::assertCount(1, $listeners);
        self::assertSame(TargetController::Enemy, $listeners[0]->controller);
        // La source est au siège 0 : une unité du siège 1 est « enemy », la sienne ne l'est pas.
        self::assertTrue($listeners[0]->admitsController(0, 1));
        self::assertFalse($listeners[0]->admitsController(0, 0));
    }

    /** Une troisième valeur de `controller` fait refuser la carte par son nom, jamais par défaut. */
    public function test_an_unknown_subject_controller_is_refused_by_name(): void
    {
        $subject = $this->filteredSubject(['unit'], []);
        $subject['filter']['filter']['controller'] = 'teammate';

        $ability = $this->triggeredOn('permanent_killed', $subject, $this->action('draw', 1));

        $this->artifact('ctrl-inconnu', [$ability]);

        $this->assertRefused(
            'ctrl-inconnu',
            EffectCompilationRefusal::UnsupportedTrigger,
            'filter.controller:teammate',
        );
    }

    /**
     * Un filtre sur ce qui a déclenché est une restriction que rien n'appliquerait — **et il est
     * refusé PAR SON GENRE** depuis la task-75. Deux genres sont lisibles aujourd'hui : l'ordinal
     * de la 383.1 (task-75) et le `matches_filter` de la task-80, qui redit le sujet. Un filtre qui
     * ne nomme même pas son genre est `filters:unnamed`.
     */
    public function test_a_trigger_with_filters_is_refused(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['filters'] = [['cardTypeIds' => ['unit']]];

        $this->artifact('filt', [$ability]);

        $this->assertRefused('filt', EffectCompilationRefusal::UnsupportedTrigger, 'filters:unnamed');

        // Un `matches_filter` dont le `of` est nul ne dit de QUOI il parle : refusé par son rôle.
        $named = $this->triggered('card_played', $this->action('draw', 1));
        $named['trigger']['filters'] = [['kind' => 'matches_filter', 'of' => null, 'filter' => null]];

        $this->artifact('filt-nomme', [$named]);

        $this->assertRefused(
            'filt-nomme',
            EffectCompilationRefusal::UnsupportedTrigger,
            'filters:matches_filter:of:none',
        );
    }

    /**
     * **383.1 — « *the [Nth] time … each turn* » COMPILE depuis la task-75** (schéma 1.35).
     *
     * Le rang voyage sur le `TriggerListener` et le COMPTE vit dans le détecteur, qui interroge le
     * registre du tour. Ce test tient la moitié compilation : la capacité n'est plus refusée, et le
     * rang lu est bien celui de l'artefact.
     */
    public function test_an_ordinal_filter_compiles_and_carries_its_rank(): void
    {
        $ability = $this->triggered('move_completed', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => [],
        ];
        $ability['trigger']['filters'] = [[
            'kind' => 'ordinal_occurrence', 'ordinal' => 3, 'scope' => 'this_turn', 'eventId' => null, 'phase' => null,
        ]];

        $this->artifact('yasuo', [$ability]);

        $listeners = $this->compiler()->listeners('yasuo');

        self::assertCount(1, $listeners);
        self::assertTrue($listeners[0]->countsOccurrences());
        self::assertSame(3, $listeners[0]->ordinal);
    }

    /**
     * **La MÊME question sous la clef de la task-71** — `subject.restrictions[]: {kind: ordinal}`,
     * la famille B, refusée jusque-là sous « *un compteur par tour, que rien ne porte* ».
     */
    public function test_an_ordinal_restriction_compiles_and_carries_its_rank(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'any', 'filter' => null, 'location' => 'any', 'direction' => null,
            'restrictions' => [['kind' => 'ordinal', 'n' => 2, 'scope' => 'turn']],
        ];

        $this->artifact('darius', [$ability]);

        $listeners = $this->compiler()->listeners('darius');

        self::assertCount(1, $listeners);
        self::assertSame(2, $listeners[0]->ordinal);
    }

    /**
     * **Les quatre champs d'un ordinal que ce moteur n'honore PAS**, chacun sous son nom — voir
     * `RiftboundEffectCompiler` `#ordinal`.
     *
     * @param array<string, mixed> $filter
     */
    #[DataProvider('refusedOrdinals')]
    public function test_an_ordinal_this_engine_cannot_count_is_refused_by_name(array $filter, string $detail): void
    {
        $ability = $this->triggered('move_completed', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => [],
        ];
        $ability['trigger']['filters'] = [$filter];

        $this->artifact('ord', [$ability]);

        $this->assertRefused('ord', EffectCompilationRefusal::UnsupportedTrigger, $detail);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function refusedOrdinals(): iterable
    {
        yield 'la partie entière n’a pas de registre' => [
            ['kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_game', 'eventId' => null, 'phase' => null],
            'filters:ordinal_occurrence:scope:this_game',
        ];
        // task-185 — `beginning` se lit (`TriggerListener` `#pendant-ta-phase`) ; une phase que ce moteur
        // ne nomme pas garde son refus.
        yield 'une phase que ce moteur ne nomme pas' => [
            ['kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn', 'eventId' => null, 'phase' => 'cleanup'],
            'filters:ordinal_occurrence:phase:cleanup',
        ];
        yield 'un autre fait que celui qui déclenche' => [
            ['kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn', 'eventId' => 'card_played', 'phase' => null],
            'filters:ordinal_occurrence:event:card_played',
        ];
        yield 'un rang qui n’en est pas un' => [
            ['kind' => 'ordinal_occurrence', 'ordinal' => 0, 'scope' => 'this_turn', 'eventId' => null, 'phase' => null],
            'filters:ordinal_occurrence:ordinal:none',
        ];
    }

    /**
     * **Un `eventId` qui NOMME le fait écouté ne dit rien de plus** — la grammaire écrit la même
     * question deux fois, et la redire n'est pas une seconde condition.
     */
    public function test_an_ordinal_naming_the_listened_event_is_accepted(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => [],
        ];
        $ability['trigger']['filters'] = [[
            'kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn',
            'eventId' => 'card_played', 'phase' => null,
        ]];

        $this->artifact('heron', [$ability]);

        self::assertSame(1, $this->compiler()->listeners('heron')[0]->ordinal);
    }

    /**
     * **Deux rangs DIFFÉRENTS sur une même capacité sont refusés** — voir
     * `RiftboundEffectCompiler` `#deux-ordinaux`. Aucune carte du corpus n'y tombe : `Astral Heron`
     * porte les deux clefs et elles s'accordent sur `1`.
     */
    public function test_two_disagreeing_ranks_are_refused(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null,
            'restrictions' => [['kind' => 'ordinal', 'n' => 2, 'scope' => 'turn']],
        ];
        $ability['trigger']['filters'] = [[
            'kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn', 'eventId' => null, 'phase' => null,
        ]];

        $this->artifact('discord', [$ability]);

        $this->assertRefused('discord', EffectCompilationRefusal::UnsupportedTrigger, 'ordinal:conflict');
    }

    /**
     * <a id="ton-nieme-objet"></a>
     * **« *your SECOND card each turn* » NE FILTRE AUCUN OBJET** — voir `RiftboundEffectCompiler`
     * `#ton-nieme-objet` et `#le-siege-redit` (task-137, ⚖️ n°2 option A).
     *
     * Le sujet que la grammaire écrit pour `Darius, Trifarian` (ogn-027-298, ogn-027a-298) et
     * `Frigid Jewel` (unl-074-219) est `filtered` / `determiner: each`, et son filtre ne dit
     * **que** `controller: friendly` — c'est-à-dire exactement le siège que `role: controller`
     * nomme déjà. Il entre donc par la branche `any`, et le rang se compte par SIÈGE.
     */
    public function test_your_nth_card_each_turn_is_not_a_filtered_subject(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['subject'] = $this->yourNthCard(2);

        $this->artifact('darius', [$ability]);

        $listener = $this->compiler()->listeners('darius')[0];

        self::assertSame(2, $listener->ordinal, 'rule 383.1');
        self::assertFalse($listener->filtersTheObject(), 'un sujet qui ne décrit rien n’est pas filtré');
        self::assertFalse($listener->requiresTheSource(), 'la portée du compte est le SIÈGE, pas l’objet');
    }

    /**
     * **Ce qui n'est pas cette forme reste refusé PAR SON NOM** — `#le-siege-redit`.
     *
     * Les quatre refus ont **zéro occupant** au corpus, et c'est le point : les quatre cartes à
     * `determiner: each` sont la forme exacte, donc une grammaire qui écrirait autre chose demain
     * buterait sur un nom plutôt que d'être lue de travers. Le quatrième est le plus important —
     * une unité AMIE peut mourir de l'action d'un adversaire (`#le-sujet-est-un-objet`), donc
     * `permanent_killed` ne fait **pas** du filtre `friendly` un synonyme du siège du fait.
     *
     * @param array<string, mixed> $tweak ce qu'on change à la forme lisible
     */
    #[DataProvider('nearMissesOfYourNthCard')]
    public function test_a_near_miss_of_your_nth_card_is_refused_by_name(array $tweak, string $detail): void
    {
        $ability = $this->triggered($tweak['event'] ?? 'card_played', $this->action('draw', 1));
        $ability['trigger']['subject'] = $this->yourNthCard(2);

        if (array_key_exists('controller', $tweak)) {
            $ability['trigger']['subject']['filter']['filter']['controller'] = $tweak['controller'];
        }

        if (array_key_exists('cardTypeIds', $tweak)) {
            $ability['trigger']['subject']['filter']['filter']['cardTypeIds'] = $tweak['cardTypeIds'];
        }

        if (array_key_exists('role', $tweak)) {
            $ability['trigger']['reference'] = ['role' => $tweak['role']];
        }

        $this->artifact('presque', [$ability]);

        $this->assertRefused('presque', EffectCompilationRefusal::UnsupportedTrigger, $detail);
    }

    /**
     * @return iterable<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function nearMissesOfYourNthCard(): iterable
    {
        yield 'un objet réellement décrit' => [['cardTypeIds' => ['unit']], 'determiner:each:describes:cardTypeIds'];
        yield 'un contrôleur ennemi' => [['controller' => 'enemy'], 'determiner:each:controller:enemy'];
        yield 'aucun contrôleur' => [['controller' => null], 'determiner:each:controller:none'];
        yield 'un rôle qui ne dit pas ce siège' => [['role' => 'opponent'], 'determiner:each:role:opponent'];
        yield 'un fait dont l’objet n’est pas au siège' => [
            ['event' => 'permanent_killed'],
            'determiner:each:event:permanent_killed',
        ];
    }

    /**
     * Le sujet de « *your [Nth] card each turn* », tel que la grammaire l'écrit sur les quatre
     * cartes du corpus — `#ton-nieme-objet`.
     *
     * @return array<string, mixed>
     */
    private function yourNthCard(int $rank): array
    {
        return [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null, 'determiner' => 'each', 'quantity' => null,
                'filter' => ['cardTypeIds' => [], 'controller' => 'friendly', 'statComparisons' => []],
                'zone' => null, 'reference' => null,
            ],
            'location' => 'any',
            'direction' => null,
            'restrictions' => [['kind' => 'ordinal', 'n' => $rank, 'scope' => 'turn']],
        ];
    }

    /**
     * **Un rang posé sur un sujet FILTRÉ est ADMIS depuis la task-150 — sauf sur un LIEU** (voir
     * `RiftboundEffectCompiler` `#ordinal-et-filtre`) : une unité « *here* » passée peut avoir bougé
     * depuis, donc le rang ne se relit pas sans supposer. `The Dreaming Tree` en est l'occupant.
     */
    public function test_a_rank_on_a_filtered_subject_is_refused_at_a_location(): void
    {
        // task-187 — `card_played` ADMET le rang ici (`TriggerListener` `#un-jeu-ici`, le fait note où la
        // carte est jouée) ; task-215 — une mort aussi (`Kill::announce()` note la Location depuis la task-196,
        // `Black Rose Sanctum`). Un épuisement ne note aucun lieu, donc il garde le refus.
        $ability = $this->triggered('unit_exhausted', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null, 'determiner' => 'a', 'quantity' => null,
                'filter' => ['cardTypeIds' => ['unit'], 'statComparisons' => []],
                'zone' => null, 'reference' => null,
            ],
            'location' => 'here', 'direction' => null, 'restrictions' => [],
        ];
        $ability['trigger']['filters'] = [[
            'kind' => 'ordinal_occurrence', 'ordinal' => 1, 'scope' => 'this_turn', 'eventId' => null, 'phase' => null,
        ]];

        $this->artifact('wraith', [$ability]);

        $this->assertRefused('wraith', EffectCompilationRefusal::UnsupportedTrigger, 'ordinal:filtered_subject:location');
    }

    /** La portée d'une restriction `ordinal` est le TOUR, et toute autre est refusée par son nom. */
    public function test_an_ordinal_restriction_of_another_scope_is_refused(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['subject'] = [
            'object' => 'any', 'filter' => null, 'location' => 'any', 'direction' => null,
            'restrictions' => [['kind' => 'ordinal', 'n' => 1, 'scope' => 'game']],
        ];

        $this->artifact('ordgame', [$ability]);

        $this->assertRefused(
            'ordgame',
            EffectCompilationRefusal::UnsupportedTriggerRestriction,
            'ordinal:scope:game',
        );
    }

    /**
     * **383.2.a — un `or` sur des ÉVÉNEMENTS est ACCEPTÉ depuis le 2026-08-26** (task-40, tranche 1).
     *
     * « *When I attack **or** defend* » nomme deux faits dont l'un ou l'autre fait partir la même
     * capacité, ce que `TriggerListener::listensTo()` fait déjà par un `in_array` — donc le refus
     * qui barrait cette forme refusait une lecture que le moteur savait faire
     * (`RiftboundEffectCompiler::assertEventLogic()` `#or-nest-pas-une-logique`).
     *
     * **Le test regarde les DEUX événements et pas seulement l'acceptation** : un `or` accepté qui
     * n'aurait gardé que le premier serait vert sur « la carte compile » et muet sur la moitié qui
     * compte.
     */
    public function test_a_trigger_that_ors_two_events_listens_to_both(): void
    {
        $ability = $this->triggeredOn(
            'card_played',
            ['object' => 'any', 'filter' => null, 'location' => 'any'],
            $this->action('draw', 1),
        );
        $ability['trigger']['events'] = ['card_played', 'card_discarded'];
        $ability['trigger']['logic'] = 'or';

        $this->artifact('ou', [$ability]);

        $listeners = $this->compiler()->listeners('ou');

        self::assertCount(1, $listeners);
        self::assertTrue($listeners[0]->listensTo(GameEvent::CardPlayed));
        self::assertTrue($listeners[0]->listensTo(GameEvent::CardDiscarded));
    }

    /**
     * **`and` est refusé PAR SON NOM**, et ce n'est pas une précaution
     * (`assertEventLogic()` `#et-est-refuse`).
     *
     * Le schéma CardAst l'autorise et **aucune carte du corpus ne le porte** — les 38 nœuds `logic`
     * mesurés le 2026-08-26 disent tous `"or"`. Il dirait « *les deux faits se sont produits* », ce
     * qu'une liste ne sait pas exprimer : `listensTo()` répondrait vrai au premier des deux, donc un
     * `and` accepté serait un `or` joué sous un autre nom — la capacité partirait deux fois trop
     * tôt, sans erreur et sans trace.
     */
    public function test_a_trigger_that_ands_two_events_is_refused_by_name(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['events'] = ['card_played', 'card_discarded'];
        $ability['trigger']['logic'] = 'and';

        $this->artifact('et', [$ability]);

        $this->assertRefused('et', EffectCompilationRefusal::UnsupportedTrigger, 'logic:and');
    }

    /**
     * **Un `or` qui porterait sur autre chose que des événements reste refusé**, et c'est l'ORDRE
     * des gardes qui le tient plutôt qu'une seconde lecture (`assertEventLogic()`).
     *
     * La forme du ⚖️ était « accepté uniquement quand il ne porte que sur `events` » : `filters`
     * (383, ce qui a déclenché) et `condition` (383.2.a.1) sont refusés **avant**, donc un `or` qui
     * atteint la garde ne relie que la clef `events`. Ce test le vérifie par les **détails** rendus
     * — `filters` et `condition`, jamais `logic:or` — parce que c'est la seule façon de constater
     * qu'aucune des deux restrictions n'a été perdue en route.
     */
    public function test_an_or_that_carries_more_than_events_is_still_refused(): void
    {
        $filtered = $this->triggered('card_played', $this->action('draw', 1));
        $filtered['trigger']['events'] = ['card_played', 'card_discarded'];
        $filtered['trigger']['logic'] = 'or';
        $filtered['trigger']['filters'] = [['cardTypeIds' => ['unit']]];
        $this->artifact('ou-filtre', [$filtered]);

        $conditioned = $this->triggered('card_played', $this->action('draw', 1));
        $conditioned['trigger']['events'] = ['card_played', 'card_discarded'];
        $conditioned['trigger']['logic'] = 'or';
        $conditioned['condition'] = ['kind' => 'existence'];
        $this->artifact('ou-condition', [$conditioned]);

        $this->assertRefused('ou-filtre', EffectCompilationRefusal::UnsupportedTrigger, 'filters:unnamed');
        $this->assertRefused(
            'ou-condition',
            EffectCompilationRefusal::UnsupportedTrigger,
            'condition:existence:determiner:none',
        );
    }

    /**
     * **Un `or` dont UN des événements n'a pas d'émetteur retombe sur le refus de l'événement**, et
     * c'est ce qui déplace le gros du corpus (`.agent/mesures.md#designations-remesure`).
     *
     * `inertOrRefused()` le dit déjà pour un événement seul — « *un déclencheur qui écoute AUSSI un
     * événement émis n'est jamais inerte* » —, et l'acceptation du `or` rend cette branche
     * atteignable pour de bon.
     *
     * **L'exemple ÉTAIT `conquered|held`, et il a cessé d'en être un le 2026-08-26** : c'était la
     * forme des **onze** capacités du corpus qui écoutent « *conquer ou hold* », et la tranche 2
     * de la task-40 leur a donné leur émetteur — les onze ne sont donc plus refusées ici du tout
     * (`.agent/mesures.md#conquered-remesure`). Le couple retenu à sa place garde exactement la
     * propriété que ce test mesure — un émetteur d'un côté, aucun de l'autre — et le refus doit
     * nommer **le muet**, jamais celui qui parle.
     *
     * **Le muet était `draw` jusqu'au 2026-09-06** (task-87, tranche 2), qui lui a donné son cri
     * (414.1) : `left_board` l'a remplacé, puis `ability_activated` (400) quand la task-155 a donné
     * son cri à `left_board`, puis `cleanup_started` quand la task-171 a donné le sien à
     * `ability_activated`.
     * Ce couple-là est par ailleurs celui des cinq `Irelia, Fervent`, que la tranche 1 a fait
     * entrer en donnant un émetteur aux DEUX moitiés d'un `or`.
     */
    public function test_an_or_with_one_unemitted_event_is_refused_on_that_event(): void
    {
        $ability = $this->triggered('card_played', $this->action('draw', 1));
        $ability['trigger']['events'] = ['cleanup_started', 'card_played'];
        $ability['trigger']['logic'] = 'or';

        $this->artifact('ou-muet', [$ability]);

        $this->assertRefused('ou-muet', EffectCompilationRefusal::UnemittedEvent, 'cleanup_started');
    }

    /**
     * 41 entrées au dictionnaire, quatorze handlers : la différence est ce motif.
     *
     * L'exemple était `kill` jusqu'à la task-16, qui lui a donné son handler (429.1.a.1) ; `return`
     * l'a remplacé, puis la **task-53** lui en a donné un à son tour, puis `banish` jusqu'à la
     * **task-94** (428), puis `gain_control` jusqu'à la **task-130** (189), puis `detach` (436)
     * jusqu'à la **task-164**, puis `disempower` (443) jusqu'à la **task-195**, et c'est `burn_out`
     * qui prend la place. Le remplacer est nécessaire plutôt que cosmétique — un test qui garde un
     * exemple périmé mesure la mauvaise chose sans le dire, et c'est la **sixième** fois que ce
     * fichier le paie.
     */
    public function test_an_effect_without_a_handler_is_refused_by_its_effect_id(): void
    {
        $this->artifact('dtc', [$this->spellEffect($this->action('burn_out', null))]);

        $this->assertRefused('dtc', EffectCompilationRefusal::UnsupportedEffect, 'burn_out');
    }

    /**
     * **355.9** — la forme de cible que la task-16 sait compiler : « a unit », éventuellement
     * restreinte au contrôleur (355.9.b) et à un battlefield (355.10.b).
     *
     * C'est le pendant positif de `test_an_unsupported_target_shape_is_refused_by_its_shape()` : ce
     * qui passe et ce qui ne passe pas se lisent l'un à côté de l'autre, sans quoi élargir la
     * contrainte plus tard reviendrait à deviner ce qui était déjà couvert.
     */
    public function test_a_supported_target_shape_compiles_into_a_requirement(): void
    {
        $this->artifact('dmg', [$this->spellEffect($this->targeting(
            $this->action('deal_damage', 3),
            controller: 'enemy',
            zoneId: 'battlefield',
        ))]);

        $compilation = $this->compiler()->compile('dmg');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $requirements = $compilation->effect->targetRequirements();

        self::assertSame([0], array_keys($requirements));
        self::assertSame(['unit'], $requirements[0]->cardTypeIds);
        self::assertSame(TargetController::Enemy, $requirements[0]->controller);
        self::assertTrue($requirements[0]->atBattlefield, '355.10.b');
    }

    /**
     * **424 / 355.5.a — le handler `stun` compile la même forme de cible que les autres.**
     *
     * ```
     * 355.5.a. […] Example: "Stun a unit at a battlefield" is a Choice.
     * ```
     *
     * C'est la seule entrée du vocabulaire dont le règlement écrive l'exemple **avec son verbe**,
     * donc le montage reprend la phrase de la règle au mot près : une unité, un contrôleur, un
     * battlefield. Ce que le test ajoute au précédent est qu'aucun **second** champ n'a été inventé
     * pour lui — un `stun` est une désignation ordinaire de la 355.8, comme un `kill`.
     */
    public function test_a_stun_compiles_into_the_same_requirement_as_any_other_target(): void
    {
        $this->artifact('stun', [$this->spellEffect($this->targeting(
            $this->action('stun', null),
            controller: 'enemy',
            zoneId: 'battlefield',
        ))]);

        $compilation = $this->compiler()->compile('stun');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $requirements = $compilation->effect->targetRequirements();

        self::assertSame([0], array_keys($requirements));
        self::assertSame(['unit'], $requirements[0]->cardTypeIds, 'rule 424.1 : « *Units* »');
        self::assertSame(TargetController::Enemy, $requirements[0]->controller, 'rule 355.9.b');
        self::assertTrue($requirements[0]->atBattlefield, 'rule 355.10.b');
    }

    /**
     * **424.1 / 355.8 — un `stun` SANS cible ne compile pas**, et le refus vient de la forme.
     *
     * La 424.1 stunne « *one or more Units* » : il n'existe pas de Stun sans objet. Un nœud nu
     * atteindrait `EffectStep::assertCoherent()`, qui LÈVE — une `LogicException`, du code moteur
     * qui s'est trompé et jamais un joueur qui a mal cliqué —, donc le compilateur doit refuser
     * **avant**, par le nom de la forme qui a bloqué. C'est ce que ce test tient : un refus lisible
     * plutôt qu'une exception dans un balayage de corpus.
     */
    public function test_a_stun_without_a_target_is_refused_rather_than_reaching_the_step(): void
    {
        $this->artifact('nu', [$this->spellEffect($this->action('stun', null))]);

        self::assertFalse($this->compiler()->compile('nu')->isExecutable);
    }

    /**
     * **427 — le handler `buff` compile la même forme de cible que les autres**, et rien de plus.
     *
     * ```
     * 427.3. This action is formatted as "Buff [one or more units]." e.g., "Buff a unit."
     * ```
     *
     * Aucun champ de plus n'était à écrire pour lui : `buff` a rejoint `ExecutableEffect`, donc
     * `step()` lui applique le contrôle de cible existant. Le test le dit dans les deux sens — la
     * contrainte est bien construite, et **aucun montant** n'est accepté (702.3 borne à un ce
     * qu'une unité porte, donc « *Buff 2* » n'existe pas).
     */
    public function test_a_buff_compiles_on_the_supported_target_shape(): void
    {
        $this->artifact('buffer', [$this->spellEffect($this->targeting(
            $this->action('buff', null),
            controller: 'friendly',
        ))]);

        $compilation = $this->compiler()->compile('buffer');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertSame(['unit'], $compilation->effect->targetRequirements()[0]->cardTypeIds);
        self::assertSame(TargetController::Friendly, $compilation->effect->targetRequirements()[0]->controller);
        self::assertNull($compilation->effect->steps[0]->amount, '702.3 — un Buff n’a pas de quantité');
    }

    /**
     * **355.10.d — « *buff me* » n'est pas une cible**, et c'est la ligne que la task-56 a retirée
     * de la table ci-dessous.
     *
     * ```
     * 355.10.d.   It is programmatically selected based on its characteristics rather than chosen
     *             by the spell or ability's controller.
     * 355.10.d.1. This exception applies solely to objects for which no choice is ever possible.
     * ```
     *
     * C'est la forme d'`#empower-self` sur un autre effet, et les deux assertions ne disent pas la
     * même chose : la première dit que la carte entre, la seconde que **personne n'a de question à
     * poser** — un pas qui porterait une `requirement` demanderait au joueur de désigner ce que la
     * règle lui refuse de choisir. `ExecutableEffect::mayNameItsSource()` répond `true` pour `Buff`
     * parce que **18 nœuds du corpus l'écrivent**, jamais parce que la 355.10.d le distinguerait
     * d'un autre : elle ne nomme aucun effet.
     */
    public function test_a_buff_that_names_its_own_source_compiles_without_a_target(): void
    {
        $this->artifact('self-buffer', [$this->spellEffect(
            array_merge($this->action('buff', null), ['target' => $this->selfTargetNode()]),
        )]);

        $compilation = $this->compiler()->compile('self-buffer');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertTrue($compilation->effect->steps[0]->onSource);
        self::assertNull($compilation->effect->steps[0]->requirement, '355.10.d : ce n’est pas une cible');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune question de la 355.8');
    }

    /**
     * **359.3.e.14 — et le resserrement de la task-53 ne se défait PAS avec elle.**
     *
     * Un `determiner: self` dont la `reference` nomme une **liaison** n'est pas la source : c'est
     * la cible qu'un pas antérieur a déjà choisie. Les deux formes portent le même déterminant,
     * donc les confondre ferait buffer la carte qui parle plutôt que celle dont elle parle — sans
     * erreur et sans trace. Le test le dit sur `buff`, l'effet que la task-56 vient d'ajouter à la
     * famille : ce qu'elle élargit est la LISTE des effets, jamais le prédicat
     * (`RiftboundEffectCompiler::namesItsSource()` `#nomme-sa-source`).
     *
     * **La ligne `buff:determiner:self` n'a donc pas disparu du vocabulaire** — elle a cessé de
     * décrire la forme que le corpus écrit. C'est ce que ce test constate, et c'est pourquoi il
     * assère le détail plutôt que le seul refus.
     */
    public function test_a_buff_whose_self_names_a_binding_is_not_its_source(): void
    {
        $target = $this->selfTargetNode();
        $target['reference'] = ['role' => 'target_binding'];
        $this->artifact('bound-buffer', [$this->spellEffect(
            array_merge($this->action('buff', null), ['target' => $target]),
        )]);

        $this->assertRefused('bound-buffer', EffectCompilationRefusal::TargetingEffect, 'buff:determiner:self');
    }

    /**
     * <a id="buff-sans-carte"></a>
     * **Les formes de cible qu'un `buff` du corpus prend et que ce moteur REFUSE, datées.**
     *
     * Elles sont refusées par la **forme de leur cible** et non par leur effet, ce qui est le
     * comportement voulu — un refus plus profond est un refus plus juste. Mesuré le 2026-08-25 puis
     * **re-mesuré le 2026-08-27**, carte par carte :
     *
     * | Carte | Détail du refus | Ce que la règle demande |
     * |---|---|---|
     * | `Fae Dragon`, `Kinkou Monk` | `buff:determiner:up_to` | 355.13 — zéro à N cibles |
     * | `Pit Rookie` | `buff:filter:excludes` | « *another* friendly unit », 355.9.b |
     * | `Showstopper` | `buff:zone:base` | « *in your base* », une seconde zone de candidats |
         * | `Stand United` | `modifier:determiner:each` | son **second** pas, pas son Buff |
     *
     * `Stand United` est la plus proche : son `buff` compile, et seule la phrase suivante
     * (« *Buffs give an additional +1 [M] to friendly units this turn* ») la retient.
     *
     * **⚠️ ET LE PRODUCTEUR A CESSÉ D'ÊTRE INATTEIGNABLE LE 2026-08-27 (task-40, tranche 3)** :
     * `Navori Fighting Pit` (ogn-283-298) portait `buff:filter:namedConditions` pour son « *a unit
     * **here*** », et le « here » est désormais une restriction de cible (359.3.f.1) — la carte
     * entre. `Spirit's Refuge` (ogn-063-298) entre avec elle, sous `triggered:buff`, qui n'existe
     * plus : une capacité déclenchée qui cible compile. **Deux lignes ont donc quitté cette table
     * en gagnant leur producteur**, et c'est ce que ce test existe pour rendre visible.
     *
     * **⚠️ ET UNE TROISIÈME L'A QUITTÉE LE 2026-09-02 (task-56)** : « *buff **me*** » n'est pas une
     * cible (355.10.d — « *for which no choice is ever possible* »), donc son pas nomme sa source
     * et la ligne `buff:determiner:self` a **cessé d'exister**. Elle est remplacée par sa
     * vérification OPPOSÉE, {@see self::test_a_buff_that_names_its_own_source_compiles_without_a_target()} —
     * la stance des tasks 28 et 54 : un garde « refusé » devient un garde « appliqué », il ne
     * s'efface pas. `Peak Guardian` (ogn-223-298), la carte qui portait cette ligne, reste refusée
     * et **plus profond** — « *buff me. **Then, if I am at a battlefield**, buff all other friendly
     * units there* » : son premier pas compile, et c'est la condition du second qui la retient
     * (`unsupported_node: conditional:named:is_at_battlefield`).
     *
     * **⚠️ ET UNE QUATRIÈME L'A QUITTÉE LE 2026-09-06 (task-76)** : `Arena Bar` portait
     * `buff:filter:namedConditions:is_exhausted`, et un ÉTAT binaire du plateau (415.1, 424.1.a) se
     * lit maintenant sur la candidate. Même mouvement que les trois précédentes — la ligne est
     * remplacée par sa vérification opposée, jamais effacée.
     *
     * @param array<string, mixed> $overrides
     */
    #[DataProvider('unsupportedBuffShapes')]
    public function test_the_corpus_buff_shapes_are_all_refused_today(array $overrides, string $detail): void
    {
        $target = array_merge($this->targetNode(), $overrides);
        $this->artifact('buffer', [$this->spellEffect(
            array_merge($this->action('buff', null), ['target' => $target]),
        )]);

        $this->assertRefused('buffer', EffectCompilationRefusal::TargetingEffect, $detail);
    }

    /**
     * Les formes que les huit porteuses du corpus prennent réellement, relevées sur les artefacts.
     *
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unsupportedBuffShapes(): iterable
    {
        // `Fae Dragon` (sfd-101-221) et `Kinkou Monk` (ogn-141-298) ont QUITTÉ cette table le
        // 2026-09-16 (task-132) : « *up to N* » est un maximum sur la contrainte (355.13), et sa
        // vérification opposée vit dans {@see \App\Tests\Plugin\Riftbound\Service\GameSetup\TwoShapesOfTargetingTest}.

        // `Peak Guardian` (ogn-223-298) — « buff me » : la cible est la source, pas un choix.
        //
        // `Arena Bar` (ogn-124-298) a QUITTÉ cette table le 2026-09-06 (task-76) : « *an exhausted
        // friendly unit* » se lit désormais sur la candidate (415.1, `TargetState`), et sa
        // vérification opposée est {@see
        // RiftboundEffectCompilerTest::test_a_state_predicate_on_a_candidate_now_compiles()}.

        // `Pit Rookie` (ogn-136-298) a QUITTÉ cette table au même commit : « *another friendly
        // unit* » est une EXCLUSION de la source (355.9.b, 740.1.a lue à l'envers).

        // `Showstopper` (ogn-270-298) a QUITTÉ cette table le 2026-09-24 (task-157) : « *in your
        // base* » borne la population à la Base du choisisseur (198.1, `TargetRequirement`
        // `#dans-une-base`), et sa vérification opposée est
        // {@see RiftboundEffectCompilerTest::test_a_buff_in_your_base_is_bounded_to_that_base()}.
        // Ce qui reste est une Base dont le propriétaire n'est ni « *your* » ni personne — aucune
        // carte du corpus, et le lecteur la refuse par son nom.
        yield 'in a base owned by a bound object' => [
            ['zone' => ['zoneId' => 'base', 'owner' => ['role' => 'owner_of_binding', 'targetBindingId' => 'x'], 'location' => null]],
            'buff:zone:base',
        ];
    }

    /** 198.1 (task-157) — « *Buff a friendly unit in your base* » : la Base du choisisseur. */
    public function test_a_buff_in_your_base_is_bounded_to_that_base(): void
    {
        $this->artifact('showstopper', [$this->spellEffect(array_merge($this->action('buff', null), [
            'target' => array_merge($this->targetNode(), [
                'zone' => ['zoneId' => 'base', 'owner' => ['role' => 'controller'], 'location' => null],
            ]),
        ]))]);

        $requirement = $this->compiler()->compile('showstopper')->effect?->targetRequirements()[0] ?? null;

        self::assertNotNull($requirement);
        self::assertTrue($requirement->atBase, 'rule 198.1');
        self::assertSame(TargetController::Friendly, $requirement->baseOwner, 'rule 740.1.a');
        self::assertFalse($requirement->atBattlefield);
    }

    /**
     * Le filtre « *a unit* » nu, celui de `targetNode()`, réutilisable dans un provider statique.
     *
     * @return array<string, mixed>
     */
    private static function plainFilter(): array
    {
        return [
            'cardTypeIds' => ['unit'],
            'tags' => [],
            'lacksTags' => [],
            'controller' => null,
            'namedConditions' => [],
            'lacksNamedConditions' => [],
            'hasKeywordIds' => [],
            'excludes' => null,
            'statComparisons' => [],
            'hasNamedTag' => null,
        ];
    }

    /**
     * **355.8** — tout ce que la contrainte ne représente pas reste refusé, et le détail **nomme la
     * forme** plutôt que l'effet.
     *
     * C'est ce qui rend le refus actionnable : `determiner:up_to` (355.13) et `filter:excludes`
     * (355.9.b) ne se ferment pas par le même travail, là où un détail `deal_damage` disait
     * seulement « une cible », ce que le motif dit déjà.
     *
     * **⚠️ `determiner:each` A QUITTÉ CETTE LISTE LE 2026-09-02 (task-56)** et n'y est pas remplacé
     * par un synonyme : la 355.10.d en fait un **ensemble** et non une cible, donc il compile —
     * {@see self::test_a_deal_damage_on_each_object_describes_a_set()} est sa vérification opposée.
     * Ce qui prend sa place ici est un `determiner:any` qui porterait un nombre : « *any number* »
     * nu est lu depuis la task-161 (`TargetRequirement` `#nimporte-quel-nombre`).
     *
     * @param array<string, mixed> $overrides
     */
    #[DataProvider('unsupportedTargetShapes')]
    public function test_an_unsupported_target_shape_is_refused_by_its_shape(array $overrides, string $detail): void
    {
        $target = array_merge($this->targetNode(), $overrides);
        $this->artifact('dmg', [$this->spellEffect(
            array_merge($this->action('deal_damage', 3), ['target' => $target]),
        )]);

        $this->assertRefused('dmg', EffectCompilationRefusal::TargetingEffect, $detail);
    }

    /**
     * <a id="un-each-decrit-un-ensemble"></a>
     * **355.10.d — « *deal 1 to each enemy unit* » DÉCRIT un ensemble et ne demande rien.**
     *
     * ```
     * 355.10.d.   It is programmatically selected based on its characteristics rather than chosen
     *             by the spell or ability's controller. e.g., "Kill all units at battlefields"
     *             doesn't target anything.
     * ```
     *
     * Les trois assertions ne disent pas la même chose, et c'est le point : la contrainte est
     * **construite** (c'est la même description, 355.9.b, lue par la même méthode), elle est portée
     * par le champ qui ne produit **aucune question** (`EffectStep` `#pourquoi-pas-le-meme-champ`),
     * et `targetRequirements()` — la lecture dont l'attente `target` sort — ne la voit pas. Une
     * seule des trois manquerait et le moteur demanderait à un joueur de désigner ce que la
     * 355.10.d lui refuse de choisir.
     */
    public function test_a_deal_damage_on_each_object_describes_a_set(): void
    {
        $target = array_merge($this->targetNode(), ['determiner' => 'each']);
        $this->artifact('sweeper', [$this->spellEffect(
            array_merge($this->action('deal_damage', 1), ['target' => $target]),
        )]);

        $compilation = $this->compiler()->compile('sweeper');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertNotNull($compilation->effect->steps[0]->eachRequirement, '355.10.d — l’ensemble est décrit');
        self::assertSame(['unit'], $compilation->effect->steps[0]->eachRequirement->cardTypeIds);
        self::assertNull($compilation->effect->steps[0]->requirement, 'aucune cible');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune question de la 355.8');
    }

    /**
     * **433 — un DOUBLE compile en un `+X [M]` dont le X se lit à l'application**, jamais en une
     * Game Action de plus (⚖️ n°1 de la task-119, option A).
     *
     * ```
     * 433.1.a. This creates an effect that modulates that attribute by that specific amount for the
     *          duration specified by the Game Effect that instructed the player to perform this
     *          action.
     * ```
     *
     * Ce que le pas porte est donc une `ModifierInstruction` de la 479.4 — la **même** que « *+2 [M]
     * this turn* » — plus la RECETTE du montant ; le nombre lui-même n'est nulle part, parce que la
     * 433.1 le lit sur l'objet modifié au moment d'appliquer. C'est `Vi, Hotheaded` (unl-030-219,
     * « *Double my Might this turn* »), dont la cible est sa propre source (355.10.d).
     */
    public function test_a_double_compiles_into_an_increase_read_on_the_modified_object(): void
    {
        $this->artifact('doubler', [$this->spellEffect($this->double([
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'self'],
        ]))]);

        $compilation = $this->compiler()->compile('doubler');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];
        self::assertSame('modifier:might:increase:this_turn', $step->effect->label());
        self::assertNull($step->amount, '433.1 — la carte ne chiffre rien');
        self::assertNotNull($step->derivedAmount);
        self::assertSame('stat:might:modified', $step->derivedAmount->describe());
        self::assertTrue($step->onSource, '355.10.d — « *my* Might » n’offre aucun choix');
    }

    /** 433 / 355.9 — et la forme à cible DÉCRITE (`Last Stand`, ogn-069-298) ouvre la question. */
    public function test_a_double_on_a_described_target_asks_the_355_8_question(): void
    {
        $this->artifact('doubler-target', [$this->spellEffect($this->double($this->targetNode()))]);

        $compilation = $this->compiler()->compile('doubler-target');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertCount(1, $compilation->effect->targetRequirements(), '355.8 — une cible à désigner');
        self::assertNotNull($compilation->effect->steps[0]->derivedAmount);
    }

    /**
     * **433 / 479.4.a — doubler autre chose qu'une Might reste refusé, par son nom.**
     *
     * Un `double` sans attribut ne dit pas ce qu'il double. `Lotus Trap` (unl-013-219), qui double « *all
     * damage that would be dealt* », écrit `attribute: incoming_damage` depuis CardAst 2.171 (task-193) et
     * entre comme un Replacement de dégâts (370.1.b) ; un nœud nu garde le refus.
     */
    public function test_doubling_something_other_than_might_is_refused_by_its_name(): void
    {
        $node = $this->double($this->targetNode());
        $node['attribute'] = null;
        $this->artifact('doubler-damage', [$this->spellEffect($node)]);

        $this->assertRefused(
            'doubler-damage',
            EffectCompilationRefusal::UnsupportedEffect,
            'double:attribute:none',
        );
    }

    /** 433.1 — et un montant IMPRIMÉ est refusé : le X EST la valeur courante de l'attribut. */
    public function test_a_double_with_a_printed_amount_is_refused(): void
    {
        $node = $this->double($this->targetNode());
        $node['amount'] = ['kind' => 'constant', 'amount' => 2];
        $this->artifact('doubler-two', [$this->spellEffect($node)]);

        $this->assertRefused(
            'doubler-two',
            EffectCompilationRefusal::UnsupportedEffect,
            'double:amount:printed',
        );
    }

    /**
     * 433 — « *Double a unit's Might this turn* » (`kind: action`, `effectId: double`).
     *
     * @param array<string, mixed> $target
     *
     * @return array<string, mixed>
     */
    private function double(array $target): array
    {
        return array_merge($this->action('double', null), [
            'target' => $target,
            'attribute' => 'might',
            'duration' => ['kind' => 'this_turn', 'condition' => null],
        ]);
    }

    /**
     * **355.10.d — « *at battlefields* » balaie TOUS les lieux, et la grammaire le DIT désormais.**
     *
     * ```
     * 355.10.d. e.g., "Kill all units at battlefields" doesn't target anything.
     * ```
     *
     * Ce qui refusait cette carte n'était pas le moteur mais l'artefact : la forme plurielle et la
     * forme singulière s'écrivaient au même octet, donc accepter l'une appliquait l'autre au
     * plateau entier. Le schéma CardAst 2.162 écrit la différence (`allLocations`), et la
     * contrainte redevient un `atBattlefield` ordinaire — le MÊME champ que `RiftboundTargetView`
     * et `BoardPopulation` lisent déjà. **Aucune question n'est posée** : la règle dit « *doesn't
     * target anything* ».
     */
    public function test_a_set_at_every_battlefield_sweeps_them_all_without_asking(): void
    {
        $target = array_merge($this->targetNode(), [
            'determiner' => 'each',
            'zone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => null, 'allLocations' => true],
        ]);
        $this->artifact('sweeper-everywhere', [$this->spellEffect(
            array_merge($this->action('deal_damage', 1), ['target' => $target]),
        )]);

        $compilation = $this->compiler()->compile('sweeper-everywhere');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];
        self::assertNotNull($step->eachRequirement, '355.10.d — l’ensemble est décrit');
        self::assertTrue($step->eachRequirement->atBattlefield, '141.1.a.1 — borné aux Battlefields');
        self::assertFalse($step->choosesLocation, '355.10.d — « doesn’t target anything »');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune question de la 355.8');
    }

    /**
     * **355.10.b — « *at **a** battlefield* » fait NOMMER le lieu, par l'arrêt de la 451.1.**
     *
     * ```
     * 355.10.b. e.g., "Kill all units at a battlefield" TARGETS a battlefield, but not any units.
     * ```
     *
     * Le jumeau du test ci-dessus sur la forme que la grammaire ne marque **pas** : l'absence
     * d'`allLocations` est la réponse « un seul ». La carte ne cible aucune unité — il n'y a donc
     * toujours aucune question de la 355.8 — et ce qu'elle cible est une **case**, que le pas
     * s'arrête pour faire nommer (`EffectStep` `#la-troisieme-raison`).
     */
    public function test_a_set_at_one_battlefield_asks_which_one(): void
    {
        $target = array_merge($this->targetNode(), [
            'determiner' => 'each',
            'zone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => null],
        ]);
        $this->artifact('sweeper-there', [$this->spellEffect(
            array_merge($this->action('deal_damage', 1), ['target' => $target]),
        )]);

        $compilation = $this->compiler()->compile('sweeper-there');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];
        self::assertNotNull($step->eachRequirement);
        self::assertTrue($step->eachRequirement->atBattlefield);
        self::assertTrue($step->choosesLocation, '355.10.b — le lieu est CIBLÉ');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune unité n’est ciblée');
    }

    /**
     * **355.10.b — et un `modifier` borné à UN Battlefield reste refusé par son nom.**
     *
     * L'arrêt de la 451.1 est posé par le pas d'une **Game Action** ; un effet de couche (479.4) ne
     * le porte pas, donc la forme singulière y garde son refus — le moteur applique **moins** que
     * la carte plutôt que davantage. Zéro occupant au corpus, et c'est ce qui le laisse dehors.
     */
    public function test_a_modifier_bounded_to_one_battlefield_stays_refused(): void
    {
        $target = array_merge($this->targetNode(), [
            'determiner' => 'each',
            'zone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => null],
        ]);
        $this->artifact('buffer-there', [$this->spellEffect([
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => 'increase',
            'attribute' => 'might',
            'amount' => ['kind' => 'constant', 'amount' => 1],
            'target' => $target,
            'duration' => ['kind' => 'this_turn', 'condition' => null],
        ])]);

        $this->assertRefused(
            'buffer-there',
            EffectCompilationRefusal::TargetingEffect,
            'modifier:each:zone:battlefield',
        );
    }

    /**
     * **Et un `each` dont le FILTRE n'est pas lisible reste refusé sur son filtre**, jamais accepté
     * à moitié.
     *
     * C'est la moitié de `#un-each-decrit-un-ensemble` qui garantit qu'aucun assouplissement n'a eu
     * lieu : la description d'un ensemble et celle d'une cible passent par la **même** méthode,
     * donc tout ce qu'elle refuse d'une cible, elle le refuse d'un ensemble — avec le détail qui
     * nomme la forme. Un `each` accepté sur un filtre qu'on ne sait pas évaluer appliquerait
     * l'instruction à des objets que la carte exclut.
     */
    public function test_a_set_whose_filter_is_unreadable_is_refused_on_its_filter(): void
    {
        // 349 — `was_played_from_hand` n'a aucun lecteur de ciblage (`is_attached` en a un depuis la
        // task-170, `TargetState::Attached`). Ce test portait `excludes` jusqu'au
        // 2026-09-16 (task-132), puis `is_token` jusqu'à la task-145, qui l'a fait entrer dans
        // `TargetState` (185.1) : la propriété affirmée n'a pas changé, seule la forme illisible a
        // dû l'être.
        $target = array_merge($this->targetNode(), [
            'determiner' => 'each',
            'filter' => [...self::plainFilter(), 'namedConditions' => ['was_played_from_hand']],
        ]);
        $this->artifact('sweeper-but-me', [$this->spellEffect(
            array_merge($this->action('deal_damage', 1), ['target' => $target]),
        )]);

        $this->assertRefused(
            'sweeper-but-me',
            EffectCompilationRefusal::TargetingEffect,
            'deal_damage:filter:namedConditions:was_played_from_hand',
        );
    }

    /**
     * Les formes mesurées sur le corpus, une par ligne de la table de
     * `RiftboundEffectCompiler::requirement()` `#cible`.
     *
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unsupportedTargetShapes(): iterable
    {
        // 355.13 — « any number of » est LU depuis la task-161 (`TargetRequirement::ANY_NUMBER`,
        // `FoxFireAndGuerillaWarfareTest`). Ce qui reste refusé est un `any` qui porterait un NOMBRE,
        // forme qu'aucune phrase n'écrit : « any N » ne se lit ni comme un plafond ni comme un compte.
        yield 'any with a quantity' => [
            ['determiner' => 'any', 'quantity' => ['kind' => 'constant', 'amount' => 2]],
            'deal_damage:determiner:any',
        ];

        // 355.13 — « up to 2 » a QUITTÉ cette table le 2026-09-16 (task-132) : c'est un maximum
        // sur la contrainte, et sa vérification opposée vit dans
        // {@see \App\Tests\Plugin\Riftbound\Service\GameSetup\TwoShapesOfTargetingTest}.

        // 355.15 — une cible DÉJÀ choisie, rejouée plus loin dans le texte.
        yield 'reference' => [['reference' => ['role' => 'self']], 'deal_damage:reference'];

        // 355.9.b — « *another* » a quitté cette table au même commit, et sur un SORT il garde un
        // refus qui nomme le trou de GRAMMAIRE plutôt que la forme
        // ({@see \App\Tests\Plugin\Riftbound\Service\GameSetup\TwoShapesOfTargetingTest} `#un-other-sur-un-sort`).

        // Sans type, la clause ne dit pas QUOI viser.
        yield 'no type' => [['filter' => ['cardTypeIds' => []]], 'deal_damage:filter:no_type'];

        // 355.9.a — une autre zone publique demanderait une seconde source de candidats.
        yield 'another zone' => [
            ['zone' => ['zoneId' => 'trash', 'owner' => null, 'location' => null]],
            'deal_damage:zone:trash',
        ];
    }

    /**
     * **359.3.f.1 — « *here* » est une CONTRAINTE et non un refus** (task-40, tranche 3).
     *
     * L'artefact l'écrit `namedConditions: ["is_at_my_battlefield"]`, et `targetTypes()` refusait
     * tout `namedConditions` non vide sous un seul mot. Le prédicat est désormais lu et porté par
     * `TargetRequirement::$atSourceLocation` — c'est-à-dire une **relation** à la source (141.1.a.1)
     * et jamais une propriété de la candidate, ce qui est la raison pour laquelle il a fallu changer
     * la signature de `RiftboundTargetView::legalFor()` plutôt qu'ajouter un `if` dans `admits()`.
     */
    public function test_here_compiles_into_a_source_location_requirement(): void
    {
        $this->artifact('corsair', [$this->spellEffect(array_merge($this->action('deal_damage', 1), [
            'target' => array_merge($this->targetNode(), [
                'filter' => [...self::plainFilter(), 'namedConditions' => ['is_at_my_battlefield']],
            ]),
        ]))]);

        $compilation = $this->compiler()->compile('corsair');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $requirement = $compilation->effect->targetRequirements()[0];
        self::assertTrue($requirement->atSourceLocation, '359.3.f.1 — « here »');
        self::assertFalse($requirement->atBattlefield, '355.10.b — ce n’est PAS « at a battlefield »');
        self::assertSame(['unit'], $requirement->cardTypeIds, 'le reste du filtre est intact');
    }

    /**
     * <a id="ici-nomme"></a>
     * **Les SEIZE autres prédicats sont refusés PAR LEUR NOM**, et c'est le second mouvement de la
     * tranche — celui qui ne fait entrer aucune carte.
     *
     * `filter:namedConditions` disait dix-sept travaux différents sous une ligne, sans jamais dire
     * lequel rouvrirait quelle carte. Il dit désormais `…:is_buffed`, `…:is_token`,
     * `…:is_attacker` — le mouvement que la task-29 a fait pour `unsupported_ability: activated` et
     * la task-35 pour `conditional`, appliqué au dernier refus opaque du ciblage.
     *
     * Mesuré sur les artefacts : `is_at_my_battlefield` porte **92** nœuds de cible sur 90 cartes,
     * les dix-sept autres **44** occurrences réunies. C'est ce qui a décidé lequel entre.
     *
     * **⚠️ DEUX ONT CESSÉ D'ÊTRE REFUSÉS LE 2026-09-06 (task-76)** — `is_exhausted` (415.1) et
     * `is_stunned` (424.1.a), les deux ÉTATS binaires que le plateau **stocke**. La liste refusée
     * n'a donc plus rien d'un fourre-tout : ce qui y reste demande le corpus (`is_token`) ou une
     * désignation de Combat (`is_attacker`, 466.2.c) — deux lectures que ce prédicat ne sait pas
     * faire. Le témoin de ce test change donc de prédicat, il ne disparaît pas.
     *
     * **⚠️ ET UN TROISIÈME A CESSÉ DE L'ÊTRE LE 2026-09-07 (task-101)** — `is_buffed` (704), pour
     * la raison exacte des deux premiers : un compteur de Buff est **posé** sur la carte (427.1) et
     * le plateau l'écrit (schéma 1.17), donc aucune couche de la 479 ne le recalcule. Il entre parce
     * qu'une population le DEMANDE (`Sett, Kingpin`), et le témoin passe à `is_token`, qui demande
     * le corpus.
     *
     * **⚠️ ET `is_token` A CESSÉ DE L'ÊTRE AVEC LA TASK-145** (185.1) : la nature de token est
     * stockée sur l'instance (schéma 1.28), et `TargetState` la porte depuis qu'une population de
     * passive la DEMANDE (`Lillia`). Le témoin est passé à `is_attached`, puis à `was_played_from_hand`
     * quand la task-170 a fait lire l'Attachement (`TargetState::Attached`) : une origine que ce
     * prédicat ne sait pas lire.
     */
    public function test_the_other_named_conditions_are_refused_by_their_own_name(): void
    {
        $this->artifact('token', [$this->spellEffect(array_merge($this->action('deal_damage', 1), [
            'target' => array_merge($this->targetNode(), [
                'filter' => [...self::plainFilter(), 'namedConditions' => ['was_played_from_hand']],
            ]),
        ]))]);

        $this->assertRefused(
            'token',
            EffectCompilationRefusal::TargetingEffect,
            'deal_damage:filter:namedConditions:was_played_from_hand',
        );
    }

    /**
     * <a id="letat-dune-candidate"></a>
     * **424.1.a / 415.1 — un ÉTAT binaire du plateau se lit sur la candidate**, et c'est la
     * vérification OPPOSÉE de la ligne que `Arena Bar` occupait dans `#buff-sans-carte`.
     *
     * Ce que le test tient et qui n'allait pas de soi : l'état voyage dans le `TargetRequirement`
     * **à côté** du reste du filtre, il ne le remplace pas. Un `is_exhausted` posé sur « *a friendly
     * unit* » doit rendre les deux — sinon un moteur qui lirait l'état oublierait le contrôleur.
     *
     * @param non-empty-string $named
     */
    #[DataProvider('readableStates')]
    public function test_a_state_predicate_on_a_candidate_now_compiles(string $named, TargetState $state): void
    {
        $this->artifact('stateful', [$this->spellEffect(array_merge($this->action('buff', null), [
            'target' => array_merge($this->targetNode(), [
                'filter' => [...self::plainFilter(), 'namedConditions' => [$named]],
            ]),
        ]))]);

        $compilation = $this->compiler()->compile('stateful');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $requirement = $compilation->effect->targetRequirements()[0];
        self::assertSame($state, $requirement->state, 'l’état est LU');
        self::assertSame(['unit'], $requirement->cardTypeIds, 'le reste du filtre est intact');
        self::assertFalse($requirement->atSourceLocation, '359.3.f.1 — ce n’est PAS « here »');
    }

    /**
     * Les deux seuls prédicats d'état que le plateau stocke ({@see TargetState} `#ce-quil-ny-a-pas`).
     *
     * @return iterable<string, array{string, TargetState}>
     */
    public static function readableStates(): iterable
    {
        // `Arena Bar` (ogn-124-298), `Voidreaver` (unl-201-219) — les 4 porteuses du corpus.
        yield 'exhausted' => ['is_exhausted', TargetState::Exhausted];

        // AUCUNE carte du corpus ne pose `is_stunned` sur un filtre de cible : la ligne est écrite
        // parce que c'est le MÊME prédicat, et un entrant ne doit pas redécouvrir qu'il manque.
        yield 'stunned' => ['is_stunned', TargetState::Stunned];
    }

    /**
     * **Un SECOND état sur le même filtre reste refusé, par son nom.**
     *
     * Deux prédicats demanderaient de dire si le « et » conjoint ou alterne, ce que le corpus
     * n'écrit nulle part — donc le second est refusé comme un prédicat inconnu, jamais fusionné
     * dans le premier ({@see RiftboundEffectCompiler} `#letat-dune-cible`).
     */
    public function test_two_states_on_one_filter_are_refused(): void
    {
        $this->artifact('two-states', [$this->spellEffect(array_merge($this->action('buff', null), [
            'target' => array_merge($this->targetNode(), [
                'filter' => [...self::plainFilter(), 'namedConditions' => ['is_exhausted', 'is_stunned']],
            ]),
        ]))]);

        $this->assertRefused(
            'two-states',
            EffectCompilationRefusal::TargetingEffect,
            'buff:filter:namedConditions:is_stunned',
        );
    }

    /**
     * **Un `namedConditions` VIDE n'est pas un refus**, et c'est ce qui distingue ce champ des
     * autres du filtre.
     *
     * La grammaire écrit `namedConditions: []` sur **tous** les nœuds de cible, donc le tester
     * « non vide » comme `tags` ou `excludes` aurait été exact — et c'est bien ce que la boucle
     * appelante fait pour eux. Ce test tient l'autre bord : la forme la plus courante du corpus
     * continue de passer.
     */
    public function test_an_empty_named_conditions_list_changes_nothing(): void
    {
        $this->artifact('plain', [$this->spellEffect($this->targeting($this->action('deal_damage', 3)))]);

        $compilation = $this->compiler()->compile('plain');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertFalse($compilation->effect->targetRequirements()[0]->atSourceLocation);
    }

    /**
     * **355.8** — un effet qui cible dont l'artefact ne porte aucun nœud de cible.
     *
     * Offert, il viserait n'importe quoi : c'est le seul cas de cette famille qui soit un trou de
     * pipeline et non une limite de moteur.
     */
    public function test_a_targeting_effect_without_a_target_node_is_refused(): void
    {
        $this->artifact('dmg', [$this->spellEffect($this->action('deal_damage', 3))]);

        $this->assertRefused('dmg', EffectCompilationRefusal::TargetingEffect, 'deal_damage:no_target');
    }

    /**
     * **355.5.b — une capacité DÉCLENCHÉE qui cible COMPILE depuis la task-40 (tranche 3)**, et ce
     * test disait l'inverse jusqu'au 2026-08-27.
     *
     * Il s'appelait `test_a_triggered_ability_that_targets_refuses_the_whole_card` et affirmait un
     * refus dont le motif était exact — « *le moment que la 355.5.b nomme n'a pas de producteur* ».
     * Ce moment en a un (`SuspensionStage::Target`), donc le refus a disparu **avec sa cause**
     * plutôt qu'en étant assoupli : `requirement()` n'a pas changé d'une ligne, et une forme qu'elle
     * refuse refuse toujours la carte entière — ce que le cas voisin vérifie juste en dessous.
     *
     * **Les deux assertions comptent, et la seconde plus que la première** : la carte est jouable,
     * *et* sa capacité porte une `TargetRequirement`. Sans la seconde, une compilation qui aurait
     * silencieusement jeté la contrainte passerait pour un succès — c'est-à-dire résoudrait en
     * visant `null` (359.3.e.6), le silence exact que l'ancien refus existait pour empêcher.
     */
    public function test_a_triggered_ability_that_targets_now_compiles_with_its_requirement(): void
    {
        $this->artifact('drake', [$this->triggeredOn(
            'card_played',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            $this->targeting($this->action('deal_damage', 1)),
        )]);

        $card = $this->compiler()->compile('drake');
        self::assertTrue($card->isExecutable, 'la carte n’est plus refusée par sa capacité qui cible');

        $ability = $this->compiler()->compileAbility('drake', 0);
        self::assertTrue($ability->isExecutable);
        self::assertNotNull($ability->effect);
        self::assertCount(1, $ability->effect->targetRequirements(), '355.8 — la contrainte est portée');
    }

    /**
     * **Et la FORME reste refusée, elle, à l'identique** — c'est ce qui distingue « le producteur
     * existe » de « le ciblage est assoupli ».
     *
     * Un `determiner: up_to` (355.13) n'est pas une cible unique : « *up to 2* » veut dire zéro à
     * deux, donc un min/max que l'attente ne sait pas porter. Le refus vaut au niveau de la
     * **carte** et pas seulement de l'écoute, pour la raison que `fromAbilities()` écrit — une
     * unité jouable dont la capacité ne partirait jamais promettrait un texte qui ne s'exécute pas.
     *
     * **⚠️ LA FORME CITÉE A CHANGÉ LE 2026-09-02 (task-56)** : ce test s'appuyait sur
     * `determiner: each`, que la 355.10.d fait compiler depuis — voir sa vérification opposée,
     * {@see self::test_a_triggered_ability_that_affects_a_set_compiles()}. Ce qu'il tient n'a pas
     * bougé d'un mot : une forme que le ciblage ne porte pas refuse la carte entière, et non
     * seulement sa capacité.
     */
    public function test_a_triggered_ability_whose_target_form_is_refused_still_refuses_the_card(): void
    {
        $this->artifact('drake', [$this->triggeredOn(
            'card_played',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            array_merge($this->action('deal_damage', 1), [
                // 355.15 — une cible DÉJÀ choisie. Ce test portait `up_to` jusqu'au 2026-09-16
                // (task-132), qui l'a rendu lisible : ce qu'il affirme est l'ENDROIT du refus, et
                // il fallait donc une forme encore refusée pour continuer à l'affirmer.
                'target' => array_merge($this->targetNode(), ['reference' => ['role' => 'self']]),
            ]),
        )]);

        $this->assertRefused('drake', EffectCompilationRefusal::TargetingEffect, 'deal_damage:reference');
    }

    /**
     * **355.10.d — et une capacité déclenchée qui affecte un ENSEMBLE compile**, elle.
     *
     * C'est la vérification opposée du test ci-dessus, et la moitié qui dit que la task-56 n'a rien
     * assoupli du chemin des capacités : ce qui change est **la forme lue**, jamais l'endroit où le
     * refus se pose. Une capacité qui balaie ne pose aucune attente — donc rien à demander à un
     * siège, humain ou CPU, et aucune ligne de front.
     */
    public function test_a_triggered_ability_that_affects_a_set_compiles(): void
    {
        $this->artifact('sweeping-drake', [$this->triggeredOn(
            'card_played',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            array_merge($this->action('deal_damage', 1), [
                'target' => array_merge($this->targetNode(), ['determiner' => 'each']),
            ]),
        )]);

        $ability = $this->compiler()->compileAbility('sweeping-drake', 0);

        self::assertTrue($ability->isExecutable);
        self::assertNotNull($ability->effect);
        self::assertNotNull($ability->effect->steps[0]->eachRequirement);
        self::assertSame([], $ability->effect->targetRequirements(), '355.10.d — rien à désigner');
    }

    /**
     * **Le garde-fou central** (`EffectStep` `#pauvre`) : un champ du nœud `action` que le pas ne
     * porte pas fait refuser la carte, sans quoi le moteur exécuterait l'instruction en prétendant
     * avoir suivi un texte qu'il n'a pas lu.
     *
     * **`enterExhausted` a quitté cette liste pour le seul `channel`** (task-107) : la 431.2 en
     * fait une stipulation de CETTE action, et le pas la porte désormais — le test voisin
     * `test_channel_compiles_the_entry_state_the_card_stipulates()` le tient. Sur tout autre
     * effet il reste refusé, et c'est ce que ce fixture vérifie.
     */
    public function test_a_field_the_step_cannot_carry_refuses_the_card(): void
    {
        $this->artifact('mobilize', [$this->spellEffect(
            array_merge($this->action('draw', 1), ['enterExhausted' => true]),
        )]);

        $this->assertRefused('mobilize', EffectCompilationRefusal::UnsupportedField, 'draw.enterExhausted');
    }

    /**
     * **431.2 — « *Channel 1 rune exhausted* » entre, et la rune entre ÉPUISÉE** (task-107).
     *
     * ```
     * 431.2.   The Game Effect that instructs a player to channel 1 or more runes may specify the
     *          conditions or circumstances under which those runes enter the board.
     * 431.2.a. By default, runes are channeled readied.
     * ```
     *
     * Les deux champs consommés sont lus ensemble : la clause « *a rune* » redit l'objet que la
     * 431.1 nomme (`RiftboundEffectCompiler` `#une-rune-nest-pas-une-cible`) et n'est donc pas une
     * cible, et la stipulation d'entrée voyage sur le pas.
     */
    public function test_channel_compiles_the_entry_state_the_card_stipulates(): void
    {
        $this->artifact('stormclaw-ursine', [$this->spellEffect(array_merge(
            $this->action('channel', 1),
            ['target' => $this->runeClause(), 'enterExhausted' => true],
        ))]);

        $compilation = $this->compiler()->compile('stormclaw-ursine');

        self::assertTrue($compilation->isExecutable, 'rule 431.2');
        self::assertNotNull($compilation->effect);
        self::assertTrue($compilation->effect->steps[0]->entersExhausted, 'rule 431.2');
        self::assertSame([], $compilation->effect->targetRequirements(), '431.1 — rien à désigner');
    }

    /** 431.2.a — sans stipulation, la rune entre PRÊTE : l'absence est la règle, pas un aveu. */
    public function test_channel_without_a_stipulation_enters_readied(): void
    {
        $this->artifact('travelling-merchant', [$this->spellEffect(array_merge(
            $this->action('channel', 1),
            ['target' => $this->runeClause()],
        ))]);

        $compilation = $this->compiler()->compile('travelling-merchant');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertFalse($compilation->effect->steps[0]->entersExhausted, 'rule 431.2.a');
    }

    /**
     * 431.1 — une clause de `channel` qui dit PLUS que « *a rune* » est une restriction que rien
     * n'appliquerait, et le refus nomme le champ qui a bloqué.
     */
    public function test_a_channel_clause_that_restricts_more_than_the_action_refuses_the_card(): void
    {
        $this->artifact('filtered-rune', [$this->spellEffect(array_merge(
            $this->action('channel', 1),
            ['target' => array_merge(
                $this->runeClause(),
                ['filter' => ['cardTypeIds' => ['rune'], 'controller' => 'friendly']],
            )],
        ))]);

        $this->assertRefused(
            'filtered-rune',
            EffectCompilationRefusal::UnsupportedField,
            'channel.target:filter:controller',
        );
    }

    /** 431.1 — une clause muette ne redit rien : elle décrirait un objet que la règle ne nomme pas. */
    public function test_a_channel_clause_without_a_classification_refuses_the_card(): void
    {
        $this->artifact('mute-rune', [$this->spellEffect(array_merge(
            $this->action('channel', 1),
            ['target' => ['determiner' => 'a']],
        ))]);

        $this->assertRefused(
            'mute-rune',
            EffectCompilationRefusal::UnsupportedField,
            'channel.target:filter:cardTypeIds',
        );
    }

    /**
     * **412.1 — « *Its owner* channels 1 rune exhausted » fait channeler le PROPRIÉTAIRE**
     * (task-107, `Retreat`).
     *
     * ```
     * 412.1. Game Actions may be the responsibility of up to one player.
     * ```
     *
     * Ce qui voyage est le RANG du pas qui a visé l'unité, jamais un siège : le propriétaire se
     * relit sur la `CardInstance` à l'exécution (127.1), donc le pas qui vient de la rendre à la
     * main ne l'a pas perdue.
     */
    public function test_channel_can_be_performed_by_the_owner_of_a_bound_target(): void
    {
        $return = $this->action('return', null);
        $return['target'] = [
            'bindingId' => 'return_target_1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['unit'], 'controller' => 'friendly'],
            'zone' => null,
            'reference' => null,
        ];
        $return['toZone'] = [
            'zoneId' => 'hand',
            'owner' => ['role' => 'owner_of_binding', 'targetBindingId' => 'return_target_1'],
        ];

        $channel = array_merge($this->action('channel', 1), [
            'target' => $this->runeClause(),
            'enterExhausted' => true,
            'source' => ['role' => 'owner_of_binding', 'targetBindingId' => 'return_target_1'],
        ]);

        $this->artifact('retreat', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [$return, $channel],
        ])]);

        $compilation = $this->compiler()->compile('retreat');

        self::assertTrue($compilation->isExecutable, 'rule 412.1');
        self::assertNotNull($compilation->effect);
        self::assertSame(0, $compilation->effect->steps[1]->ownerOfStep, 'rule 412.1');
        self::assertFalse($compilation->effect->steps[1]->byEachSeat);
    }

    /** 412.1 / 303.2.a — « *each player* channels 1 rune exhausted » (`The Papertree`). */
    public function test_channel_can_be_performed_by_each_seat(): void
    {
        $this->artifact('papertree', [$this->spellEffect(array_merge(
            $this->action('channel', 1),
            [
                'target' => $this->runeClause(),
                'enterExhausted' => true,
                'source' => ['role' => 'each_player'],
            ],
        ))]);

        $compilation = $this->compiler()->compile('papertree');

        self::assertTrue($compilation->isExecutable, 'rule 412.1');
        self::assertNotNull($compilation->effect);
        self::assertTrue($compilation->effect->steps[0]->byEachSeat, 'rule 303.2.a');
        self::assertNull($compilation->effect->steps[0]->ownerOfStep);
    }

    /** 412.1 — tout autre rôle est refusé PAR SON NOM, et la ligne de couverture dit lequel. */
    public function test_a_channel_performer_this_engine_cannot_resolve_refuses_the_card(): void
    {
        $this->artifact('party-favors', [$this->spellEffect(array_merge(
            $this->action('channel', 1),
            [
                'target' => $this->runeClause(),
                'enterExhausted' => true,
                'source' => ['role' => 'chosen_player', 'targetBindingId' => 'party_favors_choice'],
            ],
        ))]);

        $this->assertRefused(
            'party-favors',
            EffectCompilationRefusal::UnsupportedField,
            'channel.source:chosen_player',
        );
    }

    /**
     * 431.1 — la clause acceptée, celle des trente-six nœuds `channel` du corpus.
     *
     * @return array<string, mixed>
     */
    private function runeClause(): array
    {
        return ['determiner' => 'a', 'filter' => ['cardTypeIds' => ['rune']]];
    }

    /**
     * **194.1.c — les DEUX formes que le corpus écrit pour « le contrôleur » compilent.**
     *
     * `{role: controller}` (16 nœuds) et l’absence de `source` (7) disent la même chose, et la
     * 194.1.c ne connaît aucun autre bénéficiaire par défaut : le pas ne porte donc pas de siège,
     * comme `draw` et `gain_xp` (`RiftboundEffectCompiler` `#qui-gagne-le-point`).
     */
    public function test_gain_point_compiles_for_the_controller_with_or_without_a_source(): void
    {
        $this->artifact('scores', [$this->spellEffect(
            array_merge($this->action('gain_point', 1), ['source' => ['role' => 'controller']]),
        )]);
        $this->artifact('scores_bare', [$this->spellEffect($this->action('gain_point', 1))]);

        self::assertTrue($this->compiler()->compile('scores')->isExecutable, '194.1.c');
        self::assertTrue($this->compiler()->compile('scores_bare')->isExecutable, '194.1.c, sans sujet');
    }

    /**
     * **Un point qui va à QUELQU’UN D’AUTRE est refusé en le nommant** (`#pas-un-joueur-designe`).
     *
     * Les deux formes existent au corpus — « *choose an opponent. They score 1 point* » (Draven,
     * un `target_binding`) et « *that player gains 1 point* » (`The Arena’s Greatest`, un
     * `event_param`) — et aucune n’a de quoi nommer le joueur : le `choose` de la première porte
     * un `filter` VIDE, et l’événement de la seconde ne transporte aucun siège. Les accepter
     * donnerait le point au contrôleur, c’est-à-dire au mauvais joueur, sans une erreur.
     */
    public function test_gain_point_refuses_a_beneficiary_it_cannot_name(): void
    {
        $this->artifact('draven', [$this->spellEffect(array_merge(
            $this->action('gain_point', 1),
            ['source' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1']],
        ))]);
        $this->artifact('arena', [$this->spellEffect(array_merge(
            $this->action('gain_point', 1),
            ['source' => ['role' => 'event_param', 'eventParam' => 'player']],
        ))]);

        $this->assertRefused('draven', EffectCompilationRefusal::UnsupportedField, 'gain_point.source:target_binding');
        // task-155 — « *that player gains 1 point* » (`The Arena's Greatest`) se lit : le siège du
        // FAIT (`#le-siege-du-fait-accomplit-ce-pas`), le contrôleur quand aucun fait n'a fait
        // partir l'item (`EffectStep::actingSeat()`).
        self::assertTrue($this->compiler()->compile('arena')->isExecutable);
    }

    /**
     * **425.3 — la SEULE forme de `reveal` que ce moteur compile**, et les quatre qu'il nomme.
     *
     * Les 15 nœuds acceptés du corpus écrivent tous « *reveal the top N cards of your Main Deck* » :
     * le nombre vit dans `target.quantity` et la zone dans `target.zone`, le paramètre `amount` du
     * dictionnaire restant vide (`RiftboundEffectCompiler` `#combien-de-cartes-revelees`).
     */
    public function test_reveal_compiles_the_top_of_the_controllers_main_deck(): void
    {
        $this->artifact('scry', [$this->spellEffect($this->revealAction(2))]);

        $compilation = $this->compiler()->compile('scry');

        self::assertTrue($compilation->isExecutable, 'rule 425.3');
        self::assertSame(2, $compilation->effect?->steps[0]->amount, 'le nombre vient de la cible');
    }

    /**
     * **Les quatre autres formes sont refusées EN LES NOMMANT.**
     *
     * Chacune existe au corpus, et chacune demanderait autre chose que ce que le handler fait :
     * révéler la main d'en face au nom de quelqu'un d'autre que son propriétaire (`chosen_opponent` est un
     * rôle, que `Bone Skewer` lit depuis la task-208 quand c'est AUSSI le rôle de celui qui révèle —
     * `#la-main-de-ladversaire`), choisir parmi ce qu'on vient de révéler (une
     * question de plus), regarder un autre deck que le sien, ou re-révéler une carte prédite.
     *
     * La main d'un joueur DÉSIGNÉ, elle, compile depuis la task-99 (425.3.a) — c'est le test
     * voisin, et le nom du refus ici dit exactement ce qui manque à celle-ci.
     */
    public function test_reveal_refuses_every_other_shape_by_name(): void
    {
        $hand = $this->revealAction(1);
        $hand['target'] = null;
        $hand['fromZone'] = ['zoneId' => 'hand', 'owner' => ['role' => 'chosen_opponent']];
        $this->artifact('peek', [$this->spellEffect($hand)]);

        $among = $this->revealAction(1);
        $among['target']['fromAmong'] = ['role' => 'target_binding', 'targetBindingId' => 'reveal_target_1'];
        $this->artifact('among', [$this->spellEffect($among)]);

        $runes = $this->revealAction(1);
        $runes['target']['zone']['zoneId'] = 'rune_deck';
        $this->artifact('runes', [$this->spellEffect($runes)]);

        $again = $this->revealAction(1);
        $again['target']['reference'] = ['role' => 'target_binding', 'targetBindingId' => 'predicted_card'];
        $this->artifact('again', [$this->spellEffect($again)]);

        // 127.1 (task-144) — le Main Deck d'un AUTRE joueur (`Blind Fury`), sous le rôle écrit.
        $theirs = $this->revealAction(1);
        $theirs['target']['zone']['owner'] = ['role' => 'target_binding', 'targetBindingId' => 'binding_32'];
        $this->artifact('theirs', [$this->spellEffect($theirs)]);

        $this->assertRefused('peek', EffectCompilationRefusal::UnsupportedField, 'reveal.from:hand:source');
        $this->assertRefused('among', EffectCompilationRefusal::UnsupportedField, 'reveal.target:from_among');
        // 108.4 (task-144, ⚖️ n°4) — la Rune Deck garde son refus, sous le nom de SA zone.
        $this->assertRefused('runes', EffectCompilationRefusal::UnsupportedField, 'reveal.target:zone:rune_deck');
        $this->assertRefused(
            'theirs',
            EffectCompilationRefusal::UnsupportedField,
            'reveal.target:zone:owner:target_binding',
        );
        $this->assertRefused('again', EffectCompilationRefusal::UnsupportedField, 'reveal.target:reference');
    }

    /**
     * **426 / 355.9.a.2 — « *Counter a spell* » compile, et sa contrainte vise la CHAIN.**
     *
     * ```
     * 355.9.a.2. "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
     * ```
     *
     * Six des onze nœuds `counter` du corpus portent cette forme nue ; les cinq autres ajoutent une
     * clause que ce moteur refuse ailleurs (une comparaison de statistique, un `includesAbilities`,
     * une référence à une cible déjà choisie). Ce que ce test tient est l'axe : `onChain` est le
     * seul champ de `TargetRequirement` qui change la **zone balayée**, et c'est l'EFFET qui le
     * décide (`ExecutableEffect::targetsTheChain()`), jamais le type écrit sur le nœud.
     */
    public function test_counter_compiles_a_requirement_that_looks_at_the_chain(): void
    {
        $node = $this->action('counter', null);
        $node['target'] = [
            'bindingId' => 'binding_1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['spell']],
            'zone' => null,
            'reference' => null,
        ];
        $this->artifact('wall', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('wall');

        self::assertTrue($compilation->isExecutable, 'rule 426');

        $requirement = $compilation->effect?->steps[0]->requirement;
        self::assertNotNull($requirement);
        self::assertTrue($requirement->onChain, 'rule 355.9.a.2');
        self::assertSame(['spell'], $requirement->cardTypeIds);
    }

    /**
     * Un filtre de cible sur un effet qui ne cible pas est une restriction que rien n'appliquerait.
     *
     * **Le fixture a changé d'effet à la task-107** : `channel` consomme désormais sa clause, qui
     * redit l'objet que la 431.1 nomme. Un `draw` n'en a aucune à redire, donc il porte encore le
     * refus générique — et c'est ce que ce test tient.
     */
    public function test_a_target_filter_on_a_non_targeting_effect_refuses_the_card(): void
    {
        $this->artifact('filtered', [$this->spellEffect(
            array_merge($this->action('draw', 1), ['target' => ['determiner' => 'a']]),
        )]);

        $this->assertRefused('filtered', EffectCompilationRefusal::UnsupportedField, 'draw.target');
    }

    /**
     * **359.3.f.4 — un montant DÉRIVÉ est LU depuis la task-101**, donc ce qui est refusé ici n'est
     * plus la forme mais ce qu'elle porte : un `binary` dont le facteur gauche n'est pas une
     * constante ne dit aucun nombre, et le refus le NOMME
     * ({@see \App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape} `#deux-appelants`).
     */
    public function test_an_amount_that_is_not_a_constant_refuses_the_card(): void
    {
        $this->artifact('derived', [$this->spellEffect([
            'kind' => 'action',
            'effectId' => 'draw',
            'amount' => ['kind' => 'binary', 'op' => 'multiply'],
        ])]);

        $this->assertRefused('derived', EffectCompilationRefusal::UnsupportedNode, 'binary:left:malformed');
    }

    /**
     * La logique de carte que rien n'évalue — `for_each` — est hors périmètre et refusée par son
     * `kind`.
     *
     * **`conditional` n'en fait plus partie depuis la task-35**, et c'est ce que ce test dit en
     * creux : il est refusé par sa **condition** et non par sa sorte (`#conditional-par-forme`).
     * **`shortfall` non plus depuis la task-150** (431.5, `#un-manque-est-deux-pas`) : il est
     * refusé par ce qu'il compare, quand ce n'est pas un Channel.
     */
    public function test_a_structural_node_out_of_scope_is_refused_by_its_kind(): void
    {
        $this->artifact('cond', [$this->spellEffect([
            'kind' => 'for_each',
            'then' => $this->action('draw', 1),
        ])]);

        // task-151 — `for_each` se lit sous une forme (`#pour-chaque-membre`) ; un nœud sans
        // population garde son refus, au nom de ce qui manque.
        $this->assertRefused('cond', EffectCompilationRefusal::UnsupportedNode, 'for_each:each:none');
    }

    /** **431.5 — un manque ne lit qu'un Channel** (`#un-seul-ecrivain`), toute autre action par son nom. */
    public function test_a_shortfall_on_another_action_is_refused_by_that_action(): void
    {
        $this->artifact('short', [$this->spellEffect([
            'kind' => 'shortfall',
            'action' => $this->action('draw', 1),
            'ifShort' => $this->action('draw', 1),
        ])]);

        $this->assertRefused('short', EffectCompilationRefusal::UnsupportedNode, 'shortfall:action:draw');
    }

    /**
     * 356/357 — un coût additionnel change ce qu'il faut payer, et rien ne sait le demander.
     *
     * **Le détail nomme sa FORME depuis la tranche 3 de la task-42** (2026-08-29) : le nœud
     * recopié ici est celui de `Ruthless Strike` (ven-008-166), l'un des **huit** que le corpus
     * écrit dans le champ `additionalCost` d'un `spell_effect` plutôt qu'en capacité à part. Les
     * deux sites rendent le même mot parce qu'ils appellent le même namer
     * (`AdditionalCostShape` `#pourquoi-une-classe`) ; les seize lignes du corpus et leur somme
     * sont tenues par `RiftboundAdditionalCostShapeTest`.
     */
    public function test_an_additional_cost_refuses_the_card_and_names_its_shape(): void
    {
        $ability = $this->spellEffect($this->action('draw', 1));
        $ability['additionalCost'] = [
            'kind' => 'additional_cost',
            'optional' => true,
            'keywordId' => null,
            // 429 / 357.2 — un `kill` qui DÉSIGNE : sa population se décrit par une clause, donc
            // elle demande le lecteur de cibles du compilateur et non le namer statique
            // ({@see AdditionalCostShape} `#la-defausse-se-lit-ici`). La défausse, elle, se lit
            // depuis la task-143 — c'est l'unique composante non standard de la 356.2 qui n'écrive
            // aucune clause au corpus.
            'costChoices' => [['kind' => 'kill', 'target' => ['determiner' => 'a', 'filter' => []]]],
            'consequence' => null,
        ];

        $this->artifact('addcost', [$ability]);

        $this->assertRefused(
            'addcost',
            EffectCompilationRefusal::UnsupportedAbility,
            'additional_cost:optional:kill',
        );
    }

    /**
     * Le champ s'appelle « permissive » et porte aussi `legion` (812.1), qui est **Dependent** :
     * refuser tout ce qui n'est pas vide est le choix mesuré plutôt que de croire le nom.
     */
    public function test_a_permissive_keyword_id_on_the_effect_node_refuses_the_card(): void
    {
        $ability = $this->spellEffect($this->action('draw', 1));
        $ability['permissiveKeywordIds'] = ['legion'];

        $this->artifact('legion', [$ability]);

        $this->assertRefused('legion', EffectCompilationRefusal::UnsupportedKeyword, 'legion');
    }

    /**
     * `report-unparsed` est à zéro sur tout le corpus, donc ce motif ne devrait jamais apparaître —
     * et c'est exactement pourquoi il est vérifié : s'il remonte, artefact et rapport ont divergé.
     */
    public function test_an_unparsed_context_refuses_the_card(): void
    {
        $this->artifact('unparsed', [$this->spellEffect(
            array_merge($this->action('draw', 1), ['_unparsedContext' => ['unless you control a Poro']]),
        )]);

        $this->assertRefused('unparsed', EffectCompilationRefusal::UnparsedContext, 'draw');
    }

    /**
     * Une carte dont on ignore ce qu'elle fait n'est pas une carte qui ne fait rien.
     *
     * Les artefacts sont gitignorés : une copie fraîche du dépôt n'en a aucun, et ce refus est ce
     * qui empêche « rien de généré » de se lire comme « tout est jouable ».
     */
    public function test_a_missing_artifact_refuses_the_card(): void
    {
        $this->assertRefused('jamais-genere', EffectCompilationRefusal::NoArtifact, 'jamais-genere');
    }

    /**
     * **479.4 — la forme acceptée d'un `modifier`**, et elle produit un pas qui cible comme un
     * autre.
     *
     * Ce que ce test tient et qu'aucun autre ne peut : un `modifier` n'est pas une Game Action
     * (`CompiledInstruction` `#pourquoi-deux`), donc son pas porte une `ModifierInstruction` et non
     * une `ExecutableEffect` — et il porte quand même son nombre et sa `TargetRequirement`, parce
     * que la 355 ne fait aucune différence entre les deux natures d'instruction.
     */
    public function test_an_arithmetic_modifier_compiles_into_a_layered_instruction(): void
    {
        $this->artifact('buffspell', [$this->spellEffect($this->modifier(2))]);

        $compilation = $this->compiler()->compile('buffspell');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $step = $compilation->effect->steps[0];

        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        // La couche n'est pas affirmée : `EffectLayer` n'a qu'un `case` (479.4), donc l'assertion
        // serait vraie de n'importe quel `modifier` compilé. Elle reviendra avec la seconde couche.
        self::assertSame(ModifierOperation::Increase, $step->effect->operation);
        self::assertSame(EffectDuration::ThisTurn, $step->effect->duration);
        self::assertSame(2, $step->amount, '479.4 — le montant vit sur le pas, comme celui d’un Draw');
        self::assertSame('479.4', $step->effect->rule(), 'une couche, jamais une Game Action');
        self::assertSame('modifier:might:increase:this_turn', $step->effect->label());

        // 355.8 — la cible est demandée exactement comme celle d'un `deal_damage`.
        self::assertSame([0], array_keys($compilation->effect->targetRequirements()));
    }

    /**
     * **479.4.b — une LIMITATION est COMPILÉE depuis la task-92, et elle voyage en deux nombres.**
     *
     * ```
     * 479.4.b. When an arithmetic effect … has a limitation that applies, it is limited at the time
     *          of its application, and is "remembered" at that limited level for the duration of its
     *          effect. This process is called "snapshotting." Example: If an effect gives a unit
     *          "-4 [M] to a min of 1 this turn" choosing a unit with 2 [M], then the effect will
     *          generate -1 [M] this turn.
     * ```
     *
     * Ce test verrouille exactement ce que la compilation a le droit de faire : porter le X **non
     * borné** sur le pas et la borne sur l'instruction, sans jamais les combiner. Les combiner ici
     * figerait un montant pour toutes les cibles d'un `each` (⚖️ n°3), et surtout le calculerait
     * ailleurs qu'« *at the time of its application* » — c'est-à-dire ailleurs qu'à l'exécution
     * ({@see \App\Plugin\Riftbound\Game\Effect\EffectExecutor} `#snapshot`).
     */
    public function test_a_limited_modifier_carries_its_bound_to_the_executor(): void
    {
        $limited = array_merge($this->modifier(4), [
            'operation' => 'decrease',
            'amount' => [
                'kind' => 'range',
                'amount' => ['kind' => 'constant', 'amount' => 4],
                'minimum' => ['kind' => 'constant', 'amount' => 1],
                'maximum' => null,
            ],
        ]);
        $this->artifact('mindecrease', [$this->spellEffect($limited)]);

        $compilation = $this->compiler()->compile('mindecrease');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $step = $compilation->effect->steps[0];

        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        self::assertSame(ModifierOperation::Decrease, $step->effect->operation);
        self::assertSame(4, $step->amount, '479.4.b — le X imprimé, JAMAIS le montant limité');
        self::assertSame(1, $step->effect->minimum, '479.4.b — la borne voyage sur l’instruction');
    }

    /**
     * **Ce que la 479.4.b ne sait toujours PAS lire, refusé par son nom** — et les trois formes ont
     * **zéro occupant** au corpus, mesuré : les seize nœuds `range` sont tous des baisses à
     * `minimum: 1` constant et `maximum: null`.
     *
     * @param array<string, mixed> $amount
     */
    #[DataProvider('unsupportedLimitations')]
    public function test_an_unsupported_limitation_is_refused_by_its_shape(array $amount, string $detail): void
    {
        $limited = array_merge($this->modifier(4), ['operation' => 'decrease', 'amount' => $amount]);
        $this->artifact('mindecrease', [$this->spellEffect($limited)]);

        $this->assertRefused('mindecrease', EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unsupportedLimitations(): iterable
    {
        // 479.4.e.1.b — une hausse PLAFONNÉE : même mécanisme, autre sous-couche, aucun occupant.
        yield 'un maximum' => [[
            'kind' => 'range',
            'amount' => ['kind' => 'constant', 'amount' => 4],
            'minimum' => ['kind' => 'constant', 'amount' => 1],
            'maximum' => ['kind' => 'constant', 'amount' => 6],
        ], 'modifier:limited:maximum'];

        // Une borne DÉRIVÉE du plateau — la 480-481, refusée comme tout montant dérivé.
        yield 'une borne comptée' => [[
            'kind' => 'range',
            'amount' => ['kind' => 'constant', 'amount' => 4],
            'minimum' => ['kind' => 'count', 'of' => 'units'],
            'maximum' => null,
        ], 'modifier:limited:minimum:count'];

        // Un X dérivé, du même refus et par la même lecture (`limitedBound()`).
        yield 'un X compté' => [[
            'kind' => 'range',
            'amount' => ['kind' => 'stat_ref', 'stat' => 'might'],
            'minimum' => ['kind' => 'constant', 'amount' => 1],
            'maximum' => null,
        ], 'modifier:limited:amount:stat_ref'];
    }

    /**
     * **479.4.b — « *from a source that is not a passive ability* », donc une HAUSSE limitée reste
     * dehors** : `min(X, Might − minimum)` est la formule d'une baisse, et l'appliquer à une hausse
     * rendrait un nombre que la règle n'écrit nulle part. Aucun occupant au corpus.
     */
    public function test_a_limitation_on_an_increase_is_refused(): void
    {
        $limited = array_merge($this->modifier(4), ['amount' => [
            'kind' => 'range',
            'amount' => ['kind' => 'constant', 'amount' => 4],
            'minimum' => ['kind' => 'constant', 'amount' => 1],
            'maximum' => null,
        ]]);
        $this->artifact('minincrease', [$this->spellEffect($limited)]);

        $this->assertRefused('minincrease', EffectCompilationRefusal::UnsupportedNode, 'modifier:limited:increase');
    }

    /**
     * **Tout ce que le résolveur ne sait pas appliquer est refusé PAR SON NOM**, jamais par un
     * `default` silencieux.
     *
     * L'ordre des contrôles porte du sens et ce test le mesure : un `grant_keyword` sur la couche
     * Ability se lit « il manque la 479.3 » et non « il manque un attribut ». Un refus plus profond
     * est un refus plus juste, ce que la tranche 7b avait établi.
     *
     * @param array<string, mixed> $overrides
     */
    #[DataProvider('unsupportedModifierShapes')]
    public function test_an_unsupported_modifier_is_refused_by_its_shape(
        array $overrides,
        string $detail,
        EffectCompilationRefusal $refusal = EffectCompilationRefusal::UnsupportedNode,
    ): void {
        $this->artifact('mod', [$this->spellEffect(array_merge($this->modifier(2), $overrides))]);

        $this->assertRefused('mod', $refusal, $detail);
    }

    /**
     * Les formes réellement présentes au corpus, une par ligne de la table de
     * `RiftboundEffectCompiler::modifierStep()` `#modifier`.
     *
     * @return iterable<string, array{array<string, mixed>, string, 2?: EffectCompilationRefusal}>
     */
    public static function unsupportedModifierShapes(): iterable
    {
        // 479.3 — la couche Ability est ÉCRITE (tranche 4), et ce qu'elle refuse est ce qu'elle
        // accorderait sans savoir l'appliquer : un nœud sans `grantedKeywordId` n'accorde rien.
        yield 'couche ability sans mot-clef' => [
            ['layer' => 'ability', 'operation' => 'grant_keyword', 'attribute' => null],
            'grant_keyword:none',
            EffectCompilationRefusal::UnsupportedKeyword,
        ];

        // 479.3 / 479.4 — accorder un mot-clef n'est pas une arithmétique : le refus dit la COUCHE,
        // parce que c'est elle qui est fausse, et pas le mot-clef qui serait par ailleurs connu.
        yield 'grant_keyword sur la couche arithmétique' => [
            ['operation' => 'grant_keyword', 'grantedKeywordId' => 'assault'],
            'modifier:operation:grant_keyword',
        ];

        // 479.2 — la couche Trait : `become_copy_of`, `set_trait`, hors périmètre de la task.
        // 479.2 (task-149) — la couche Trait est LUE pour `set_trait`. La copie (479.1) se lit depuis la
        // task-181 sous UNE forme (`#devenir-une-copie`) : un nœud sans `copySource` est refusé par son nom.
        yield 'couche trait' => [['layer' => 'trait', 'operation' => 'become_copy_of'], 'become_copy_of:source'];

        // 713 — le Bonus Damage est une propriété d'une action Deal, pas une caractéristique : depuis la task-194,
        // celui que le sort s'accorde SUR SON DEAL est lu (`#le-bonus-du-sort`) ; un nœud sans la forme garde son refus.
        yield 'attribut bonus_damage' => [['attribute' => 'bonus_damage'], 'modifier:attribute:bonus_damage:shape'];

        // 479.4.a nomme le Might, l'Energy Cost et le Power Cost ; ce moteur n'en lit qu'un.
        yield 'attribut absent' => [['attribute' => null], 'modifier:attribute:none'];

        // Un montant dérivé du plateau ou d'un autre objet — même refus que celui d'un `draw`.
        // 479.4.b (task-167) — un `stat_ref` est LU depuis `Kato the Arm` (« *+[M] equal to my
        // Might* ») ; celui-ci n'écrit pas de `stat`, et le lecteur le refuse sous ce nom.
        yield 'montant stat_ref' => [
            ['amount' => ['kind' => 'stat_ref', 'attribute' => 'might']],
            'modifier:amount:stat_ref:malformed',
        ];

        // 479 — une durée qui se réévalue, donc une relecture à chaque lecture de la Might.
        yield 'durée conditionnelle' => [
            ['duration' => ['kind' => 'while_condition', 'condition' => null]],
            'modifier:duration:while_condition',
        ];

        // Un tour nommé (« until turn 3 »), donc un compteur que rien ne porte.
        yield 'durée until_turn' => [
            ['duration' => ['kind' => 'until_turn', 'condition' => null, 'ordinal' => 3]],
            'modifier:duration:until_turn',
        ];

        // 136 / 479.4.d — le Might Bonus d'un Equipment, derrière le handler `attach`.
        yield 'durée while_attached' => [
            ['duration' => ['kind' => 'while_attached', 'condition' => null]],
            'modifier:duration:while_attached',
        ];

        // Une durée connue mais conditionnée : la 479 n'écrit pas de « ce tour, si … ».
        yield 'durée this_turn conditionnée' => [
            ['duration' => ['kind' => 'this_turn', 'condition' => ['kind' => 'named']]],
            'modifier:duration:conditional',
        ];

        // 479.3 — un mot-clef accordé, même posé sur la couche arithmétique : rien ne l'applique.
        yield 'mot-clef accordé' => [['grantedKeywordId' => 'assault'], 'modifier:grantedKeywordId'];
    }

    /**
     * **355.10.d** — un `modifier` qui vise « *each friendly unit* » décrit un ENSEMBLE, et son pas
     * ne cible rien.
     *
     * **Ce test disait le contraire jusqu'au 2026-09-02**, et son ancien commentaire nommait
     * exactement le travail que la task-56 a fait : « *le travail qui l'ouvrirait est un pas
     * **sans** cible qui balaie une zone, pas une couche de plus* ». C'est ce pas-là qui existe —
     * `EffectStep::$eachRequirement` (`#la-cinquieme`), énuméré à la résolution — et la couche, elle,
     * n'a pas bougé d'une ligne.
     */
    public function test_a_modifier_that_affects_everyone_describes_a_set(): void
    {
        $node = $this->modifier(2);
        $node['target']['determiner'] = 'each';
        $this->artifact('sweep', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('sweep');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertNotNull($compilation->effect->steps[0]->eachRequirement, '355.10.d');
        self::assertNull($compilation->effect->steps[0]->requirement, 'aucune cible');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune question de la 355.8');
    }

    /**
     * **355.10.d — et un `modifier` qui nomme sa propre SOURCE compile aussi** (« *I get +2 [M]
     * this turn* »).
     *
     * `ModifierInstruction::mayNameItsSource()` répondait `false` et son docblock disait « *seule
     * une Game Action peut nommer sa source* » : c'était une description du corpus atteignable de la
     * task-41, jamais une règle. La règle générale est la 355.10.d, celle-là même qui a fait entrer
     * `Return` et `Move` à la task-53. Mesuré : **103 nœuds `modifier:increase`** et **49
     * `grant_keyword`** du corpus écrivent cette forme.
     *
     * **Ce n'est PAS la portée `self` d'une PASSIVE** — une passive ne s'exécute jamais, elle se
     * relit (363, `PassiveAbility`), et son refus est daté par la task-43 (`#pas-la-portee-self`).
     * Ce test porte sur un `spell_effect`, c'est-à-dire une instruction EXÉCUTÉE.
     */
    public function test_a_modifier_that_names_its_own_source_compiles_without_a_target(): void
    {
        $node = $this->modifier(2);
        $node['target'] = $this->selfTargetNode();
        $this->artifact('self-buff', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('self-buff');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertTrue($compilation->effect->steps[0]->onSource);
        self::assertNull($compilation->effect->steps[0]->requirement, '355.10.d : ce n’est pas une cible');
        self::assertSame([], $compilation->effect->targetRequirements());
    }

    /**
     * **479.3 — la forme acceptée d'un `grant_keyword`**, et elle produit le même genre de pas que
     * son voisin arithmétique.
     *
     * Ce que ce test tient et qu'aucun autre ne peut : le mot-clef accordé arrive **sur
     * l'instruction** (donc dans le `label()` et dans l'`ActiveEffect` que l'exécution posera) et
     * son X arrive **sur le pas**, à la place exacte où un `+2` met son montant. Les deux couches
     * partagent la forme du pas, et c'est ce qui rend la seconde gratuite (`ModifierInstruction`
     * `#deux-couches`).
     */
    public function test_a_granted_keyword_compiles_into_an_ability_layer_instruction(): void
    {
        $this->artifact('give-assault', [$this->spellEffect($this->grantKeyword('assault', 2))]);

        $compilation = $this->compiler()->compile('give-assault');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $step = $compilation->effect->steps[0];

        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        self::assertSame(EffectLayer::Ability, $step->effect->layer);
        self::assertSame(ModifierOperation::GrantKeyword, $step->effect->operation);
        self::assertSame(MightKeyword::Assault, $step->effect->keyword);
        self::assertSame(EffectDuration::ThisTurn, $step->effect->duration);
        self::assertSame(2, $step->amount, '807.1.a — le X vit sur le pas, comme le montant d’un +2');
        self::assertSame('479.3', $step->effect->rule(), 'la couche Ability, jamais la 479.4');
        self::assertSame('modifier:grant_keyword:assault:this_turn', $step->effect->label());

        // 355.8 — la cible est demandée exactement comme celle d'un `deal_damage`.
        self::assertSame([0], array_keys($compilation->effect->targetRequirements()));
    }

    /**
     * **807.1.b.3 / 814.1.b.3 — « *If no value is given for X, X is 1* »**, et l'implicite est
     * résolu par le compilateur.
     *
     * Quinze des trente-six nœuds `grant_keyword` de Might du corpus écrivent le mot-clef **nu** :
     * ce n'est pas un cas de bord mais la moitié la plus fréquente de la lecture, et le laisser
     * tomber à 0 rendrait ces cartes jouables avec un mot-clef inerte. L'implicite est résolu à la
     * même place que celui d'un mot-clef **imprimé**, pour que le résolveur ne connaisse que des
     * entiers.
     */
    public function test_a_granted_keyword_without_a_value_is_worth_one(): void
    {
        $node = $this->grantKeyword('shield', null);
        $this->artifact('give-shield', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('give-shield');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertSame(MightKeyword::IMPLICIT_VALUE, $compilation->effect->steps[0]->amount);
    }

    /**
     * **Un mot-clef que le résolveur n'applique pas est refusé PAR SON NOM — et ce test est DATÉ
     * (2026-08-25).**
     *
     * Ils sont réellement au corpus (110 nœuds `grant_keyword`, dont 74 hors des deux de Might)
     * et chacun est une autre task : `flow` est une permission de jeu depuis une zone, `deflect` un
     * surcoût (356.2.a.2), `tank` une règle d'assignation (467.2.c), `temporary` un Kill de fin de
     * tour (816), `repeat` une seconde résolution. Les accepter ferait entrer leurs cartes en
     * promettant un mot-clef que rien n'appliquerait, et **le jour où l'un d'eux gagnera son
     * lecteur, cette ligne rougira** — c'est son objet.
     *
     * **⚠️ ET C'EST ARRIVÉ, le 2026-08-25 : `ganking` a quitté cette liste** (task-28, tranche 1).
     * Il y figurait sous le motif « une permission de Move », et cette permission a désormais son
     * lecteur — `KeywordsResolver` la lit, `StandardMove` l'applique à la 144.4.c.1. Le garde a donc
     * fait exactement ce que son docblock annonçait, un jour après avoir été écrit, et la ligne
     * suivante le remplace par la vérification opposée.
     *
     * **⚠️ ET UNE SECONDE FOIS, le 2026-08-31 : `tank` a quitté cette liste** (task-54). Il y
     * figurait sous le motif « une règle d'assignation (467.2.c) », et cette règle a désormais son
     * lecteur — `CombatProcess::assign()` trie les cibles à Tank en tête (815.1.b). Deux des cinq
     * motifs de ce docblock sont donc consommés, chacun par la task qu'il annonçait, et
     * `test_a_granted_assignment_keyword_compiles_without_a_value()` est sa vérification opposée.
     *
     * **⚠️ ET UNE TROISIÈME FOIS, le 2026-09-03 : `temporary` a quitté cette liste** (task-57). Il y
     * figurait sous le motif « un Kill de fin de tour (816) », et ce Kill a désormais son
     * producteur — la 315.2 est criée (`GameEvent::BeginningPhaseStarted`), le détecteur synthétise
     * la capacité que la 816.1.b écrit, et `KeywordsResolver` lit la caractéristique de la 816.3.
     * Trois des cinq motifs de ce docblock sont donc consommés, chacun par la task qu'il annonçait.
     * **⚠️ ET UNE QUATRIÈME FOIS, le 2026-09-07 : `deflect` a quitté cette liste** (task-91). Il y
     * figurait sous le motif « un surcoût (356.2.a.2) », et ce surcoût a désormais son lecteur —
     * `AdditionalCostKeyword` est la sixième famille (809.3), `LayersResolver::deflectValueOf()`
     * somme l'imprimé et les accords (809.2), et `RiftboundDeflectCost` chiffre la 809.1.c sur la
     * valeur résolue. Quatre des cinq motifs de ce docblock sont donc consommés, chacun par la task
     * qu'il annonçait. Il en reste **un et demi** — `repeat` est un coût additionnel sans fonction
     * sur le Board (820, `AdditionalCost` `#pourquoi-pas-grantable`) et `flow` une permission de
     * zone (829).
     */
    #[DataProvider('grantableKeywordsWithoutAReader')]
    public function test_a_granted_keyword_nothing_applies_is_refused_by_its_name(string $keywordId): void
    {
        $this->artifact('grant', [$this->spellEffect($this->grantKeyword($keywordId, 1))]);

        $this->assertRefused('grant', EffectCompilationRefusal::UnsupportedKeyword, 'grant_keyword:' . $keywordId);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function grantableKeywordsWithoutAReader(): iterable
    {
        foreach (['repeat'] as $keywordId) {
            yield $keywordId => [$keywordId];
        }
    }

    /**
     * **829 / 479.3 (task-198) — `flow` a quitté la liste ci-dessus** : `AlternateCostKeyword` est sa famille et
     * l'offre du Trash son lecteur (`Kennen, Storm of Shuriken`). Un accord qui ne dit pas « *equal to its cost* »
     * (le coût IMPRIMÉ de la carte, CardAst 2.173 `grantedCost`) n'a rien à jouer et garde un refus nommé.
     */
    public function test_a_granted_flow_without_its_cost_is_refused_by_its_name(): void
    {
        $this->artifact('grant', [$this->spellEffect($this->grantKeyword('flow', null))]);

        $this->assertRefused('grant', EffectCompilationRefusal::UnsupportedNode, 'grant_keyword:flow:cost');
    }

    /**
     * **815 / 479.3 — un `[Tank]` ACCORDÉ compile, et il ne porte aucun X** (task-54, 2026-08-31).
     *
     * C'est la vérification **opposée** de la ligne que `tank` vient de quitter au provider
     * ci-dessus, et elle est écrite pour la raison qui a fait écrire celle de `[Ganking]` : un
     * mot-clef retiré d'une liste de refus laisse un trou si rien n'affirme ce qu'il fait
     * désormais — le provider ne couvrait la forme accordée que **par accident**, en la refusant.
     *
     * Trois assertions, et chacune est une façon de se tromper :
     *
     * - le mot-clef est un **`AssignmentKeyword`** et pas une chaîne, donc
     *   `LayersResolver::abilityLayer()` ne peut pas l'additionner à une Might — il compare par
     *   `===` contre `MightKeyword::cases()`, et c'est ce que le « faux frère » de la task-23
     *   protégeait ;
     * - le montant est **0** et non `MightKeyword::IMPLICIT_VALUE` : la 815.2 dit « *redundant* »
     *   mot pour mot comme la 810.2 pour Ganking, donc il n'y a pas de X à impliquer, et un `1`
     *   s'y lirait comme celui de la 807.1.b.3 ;
     * - le libellé nomme la famille dans l'identifiant du pas, comme celui d'un `[Assault]`.
     */
    public function test_a_granted_assignment_keyword_compiles_without_a_value(): void
    {
        $this->artifact('give-tank', [$this->spellEffect($this->grantKeyword('tank', null))]);

        $compilation = $this->compiler()->compile('give-tank');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];
        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        self::assertSame(AssignmentKeyword::Tank, $step->effect->keyword);
        self::assertSame(EffectLayer::Ability, $step->effect->layer);
        self::assertSame(0, $step->amount, '815.2 — un mot-clef redondant n’a pas de X');
        self::assertSame('modifier:grant_keyword:tank:this_turn', $step->effect->label());
    }

    /**
     * **815.2 — un `[Tank X]` accordé est refusé, et le refus dit la famille.**
     *
     * « *Multiple instances of Tank are redundant* » : deux sources n'en contraignent pas l'ordre
     * deux fois plus fort, donc un montant est une forme que rien ne lit. C'est le pendant exact
     * du `:valued` de `[Ganking]` (810.2), et c'est aussi ce que le provider ci-dessus rendait
     * **par hasard** quand `tank` y figurait — il passait un `1` et récoltait ce refus-ci sous un
     * autre nom. Le garder nommé est ce qui distingue « refusé parce que rien ne l'applique » de
     * « refusé parce que la règle ne lui donne pas de X ».
     */
    public function test_a_granted_assignment_keyword_with_a_value_is_refused(): void
    {
        $this->artifact('give-tank-2', [$this->spellEffect($this->grantKeyword('tank', 2))]);

        $this->assertRefused('give-tank-2', EffectCompilationRefusal::UnsupportedNode, 'grant_keyword:tank:valued');
    }

    /**
     * **810 / 479.3 — un `[Ganking]` ACCORDÉ compile, et il ne porte aucun X.**
     *
     * C'est la seconde moitié de la tranche 1 de la task-28, et la seule qui fasse entrer des
     * cartes : `Vault Breaker` (unl-010-219) et `Gem Jammer` (sfd-007-221) portent exactement ce
     * nœud, et rien d'autre ne les retenait.
     *
     * Trois assertions, et chacune est une façon de se tromper :
     *
     * - le mot-clef est un **`MoveKeyword`** et pas une chaîne, donc `LayersResolver::abilityLayer()`
     *   ne peut pas l'additionner à une Might — il compare par `===` contre `MightKeyword::cases()` ;
     * - le montant est **0** et non `MightKeyword::IMPLICIT_VALUE` : la 810.2 dit « *redundant* »,
     *   donc il n'y a pas de X à impliquer, et un `1` s'y lirait comme celui de la 807.1.b.3 ;
     * - le libellé nomme la famille dans l'identifiant du pas, comme celui d'un `[Assault]`.
     */
    public function test_a_granted_move_keyword_compiles_without_a_value(): void
    {
        $this->artifact('give-ganking', [$this->spellEffect($this->grantKeyword('ganking', null))]);

        $compilation = $this->compiler()->compile('give-ganking');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        $step = $compilation->effect->steps[0];
        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        self::assertSame(MoveKeyword::Ganking, $step->effect->keyword);
        self::assertSame(EffectLayer::Ability, $step->effect->layer);
        self::assertSame(0, $step->amount, '810.2 — un mot-clef redondant n’a pas de X');
        self::assertSame('modifier:grant_keyword:ganking:this_turn', $step->effect->label());
    }

    /**
     * **810.2 — un `[Ganking X]` accordé est refusé, et le refus dit la famille.**
     *
     * « *Multiple instances of Ganking are redundant* » : deux sources n'en donnent pas deux fois la
     * permission, donc un montant est une forme que rien ne lit. **Aucun des 29 nœuds
     * `grant_keyword:ganking` du corpus n'en porte** — le contrôle garde la règle plutôt qu'un cas,
     * et il est le pendant exact du `:valued` que la 807.1.b.3 impose de l'autre côté.
     */
    public function test_a_granted_move_keyword_with_a_value_is_refused(): void
    {
        $this->artifact('give-ganking-2', [$this->spellEffect($this->grantKeyword('ganking', 2))]);

        $this->assertRefused(
            'give-ganking-2',
            EffectCompilationRefusal::UnsupportedNode,
            'grant_keyword:ganking:valued',
        );
    }

    /**
     * **810 — un `[Ganking]` IMPRIMÉ ne refuse plus la carte**, et c'est ce qui fait entrer les
     * seize du corpus que ce mot-clef retenait.
     *
     * Il n'entre **pas** dans `IGNORED_KEYWORDS` et la distinction est celle d'`#appliques` : un
     * mot-clef ignoré est un mot-clef dont ne rien faire ne rend aucune résolution fausse ; celui-ci
     * est **appliqué** — `StandardMove` en tire une destination de plus (144.4.c.1). Ce qui
     * l'autorise ici n'est pas son innocuité, c'est l'existence de son lecteur.
     */
    public function test_a_printed_move_keyword_no_longer_refuses_the_card(): void
    {
        $this->artifact('ganker', [['kind' => 'keyword', 'keywordId' => 'ganking', 'value' => null]]);

        $compilation = $this->compiler()->compile('ganker');

        self::assertTrue($compilation->isExecutable);
        self::assertNull($compilation->effect, '810.1.c — une permission n’exécute rien');
    }

    /**
     * **822 — un `[Ambush]` IMPRIMÉ ne refuse plus la carte**, et il n'exécute toujours rien.
     *
     * Il entre par la même porte que Ganking (`#appliques`) et pour la même raison : ce qui
     * l'autorise n'est pas son innocuité mais l'existence de son lecteur — `AmbushPermission`, que
     * l'offre, le Process of Play et la fenêtre de la 338.1 interrogent tous les trois.
     */
    public function test_a_printed_play_keyword_no_longer_refuses_the_card(): void
    {
        $this->artifact('ambusher', [['kind' => 'keyword', 'keywordId' => 'ambush', 'value' => null]]);

        $compilation = $this->compiler()->compile('ambusher');

        self::assertTrue($compilation->isExecutable);
        self::assertNull($compilation->effect, '822.1.c — une permission n’exécute rien');
        self::assertTrue($this->compiler()->carriesAmbush('ambusher'));
    }

    /**
     * **822.2 — un `[Ambush 2]` imprimé est refusé**, comme un `[Ganking 2]`.
     *
     * « *Multiple instances of Ambush are redundant* » : il n'y a pas de X à porter, donc une valeur
     * dit quelque chose que rien n'applique. Aucune des 23 cartes du corpus qui l'impriment n'en
     * porte — mesuré, et le contrôle garde la règle plutôt que le corpus du jour.
     */
    public function test_a_printed_play_keyword_with_a_value_is_refused(): void
    {
        $this->artifact('ambusher-2', [['kind' => 'keyword', 'keywordId' => 'ambush', 'value' => 2]]);

        $this->assertRefused('ambusher-2', EffectCompilationRefusal::UnsupportedKeyword, 'ambush:valued');
    }

    /**
     * **810.2 — un `[Ganking 2]` IMPRIMÉ est refusé**, comme son pendant accordé.
     *
     * Aucune des 26 cartes du corpus qui l'impriment n'en porte, et le contrôle est ce qui le
     * vérifie plutôt que de le supposer : une valeur sur un mot-clef redondant dit quelque chose que
     * personne n'applique, ce qui est exactement ce que le `:valued` des mots-clefs ignorés refuse.
     */
    public function test_a_printed_move_keyword_with_a_value_is_refused(): void
    {
        $this->artifact('ganker-2', [['kind' => 'keyword', 'keywordId' => 'ganking', 'value' => 2]]);

        $this->assertRefused('ganker-2', EffectCompilationRefusal::UnsupportedKeyword, 'ganking:valued');
    }

    /**
     * **355.10.d** — un `grant_keyword` qui vise « *each friendly unit* » décrit un ENSEMBLE, comme
     * son voisin arithmétique.
     *
     * **Ce test refusait cette forme jusqu'au 2026-09-02**, et ce qu'il constate maintenant est ce
     * qui a rendu la task-56 petite : les deux couches lisent leur cible par la **même** méthode
     * (`RiftboundEffectCompiler::modifierOn()`), donc la seconde est gratuite — exactement comme la
     * task-23 tranche 4 l'avait été pour le pas lui-même (`ModifierInstruction` `#deux-couches`).
     *
     * **Le mot-clef accordé, lui, reste vérifié par `GrantableKeywords`** : un `each` sur un mot
     * qu'aucune famille ne connaît est refusé par le NOM du mot-clef et non par sa cible — le
     * mouvement de la task-43 tranche 3, que
     * {@see self::test_a_granted_keyword_on_a_set_still_checks_the_keyword()} tient.
     */
    public function test_a_granted_keyword_that_affects_everyone_describes_a_set(): void
    {
        $node = $this->grantKeyword('assault', 2);
        $node['target']['determiner'] = 'each';
        $this->artifact('grant-sweep', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('grant-sweep');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertNotNull($compilation->effect->steps[0]->eachRequirement, '355.10.d');
        self::assertNull($compilation->effect->steps[0]->requirement, 'aucune cible');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune question de la 355.8');
    }

    /**
     * **Et un mot-clef qu'aucune famille de `GrantableKeywords` ne connaît reste refusé par SON
     * nom**, que la cible soit un ensemble ou pas.
     *
     * C'est ce qui empêche la task-56 d'ouvrir par la bande ce que la task-43 tranche 3 avait
     * mesuré : neuf cartes du corpus sont refusées sous `unsupported_keyword` pour un mot-clef
     * accordé que rien n'applique, et un `determiner: each` ne les fait pas entrer — le contrôle du
     * mot-clef passe **avant** celui de la cible.
     */
    public function test_a_granted_keyword_on_a_set_still_checks_the_keyword(): void
    {
        // `deflect` tenait ce rôle jusqu'à la task-91, qui lui a donné sa famille (809.3) ;
        // `repeat` le tient depuis, pour le motif d'`AdditionalCost` `#pourquoi-pas-grantable`.
        $node = $this->grantKeyword('repeat', 2);
        $node['target']['determiner'] = 'each';
        $this->artifact('grant-sweep-unknown', [$this->spellEffect($node)]);

        $this->assertRefused(
            'grant-sweep-unknown',
            EffectCompilationRefusal::UnsupportedKeyword,
            'grant_keyword:repeat',
        );
    }

    /**
     * **809.1.b.3 / 809.2 — un `[Deflect]` ACCORDÉ compile, et il porte sa valeur** (task-91).
     *
     * La vérification **opposée** de la ligne que `deflect` vient de quitter au provider
     * ci-dessus, et la seconde famille du dossier à porter un X : la 809.2 somme les Deflect Values
     * dans les mots mêmes de la 807.2, là où les quatre familles redondantes portent `0`
     * (`GrantableKeywords` `#un-x-ou-pas`). Un X omis vaut 1.
     */
    public function test_a_granted_deflect_compiles_with_its_value(): void
    {
        $this->artifact('grant-deflect', [$this->spellEffect($this->grantKeyword('deflect', null))]);
        $compilation = $this->compiler()->compile('grant-deflect');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertSame(1, $compilation->effect->steps[0]->amount, 'rule 809.1.b.3');

        $this->artifact('grant-deflect-2', [$this->spellEffect($this->grantKeyword('deflect', 2))]);
        $valued = $this->compiler()->compile('grant-deflect-2');

        self::assertNotNull($valued->effect);
        self::assertSame(2, $valued->effect->steps[0]->amount, 'rule 809.1.b.2');
    }

    /**
     * **479.3 — un `grantedCost` accompagne 101 des 110 nœuds `grant_keyword` du corpus**, et
     * aucune des deux couches ne le représente.
     *
     * Il dit ce que la capacité accordée **coûte** (« *gains "[Add] : …"* »), donc l'accepter
     * accorderait un mot-clef payant en oubliant qu'il se paie. Le contrôle est le même que celui
     * de la couche arithmétique, sur une liste à laquelle `grantedKeywordId` ne figure pas — c'est
     * la seule différence entre les deux, et elle est la charge utile de la couche.
     */
    public function test_a_granted_keyword_with_a_cost_is_refused(): void
    {
        $node = $this->grantKeyword('assault', 2);
        $node['grantedCost'] = ['energy' => 1, 'power' => null];
        $this->artifact('grant-cost', [$this->spellEffect($node)]);

        $this->assertRefused('grant-cost', EffectCompilationRefusal::UnsupportedNode, 'modifier:grantedCost');
    }

    /**
     * <a id="restreindre"></a>
     * **144 — « *They can't move it this turn* » COMPILE**, et pose la troisième sorte d'effet
     * actif (`Vex, Apathetic`, unl-150-219).
     *
     * Ce que le test tient : la permission est LUE, aucun montant n'est fabriqué, et la durée est
     * celle que la carte écrit. Un `amount` non nul serait refusé par `ActiveEffect` `#coherence` —
     * une permission n'est pas une grandeur.
     */
    public function test_a_move_restriction_compiles_into_the_third_sort_of_effect(): void
    {
        $this->artifact('restrict', [$this->spellEffect($this->restrictPermission('move'))]);

        $compilation = $this->compiler()->compile('restrict');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $step = $compilation->effect->steps[0];

        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        self::assertSame(EffectLayer::Ability, $step->effect->layer);
        self::assertSame(ModifierOperation::RestrictPermission, $step->effect->operation);
        self::assertSame(RestrictedPermission::Move, $step->effect->permission);
        self::assertNull($step->effect->keyword, 'une permission n’accorde aucun mot-clef');
        self::assertSame(EffectDuration::ThisTurn, $step->effect->duration);
        self::assertSame(0, $step->amount, 'une permission n’a pas de grandeur');
    }

    /**
     * **Les QUATRE autres `permissionId` du corpus restent refusées PAR LEUR NOM**, mesurées sur les
     * artefacts — c'est le mouvement que la task-40 a fait pour `filter:namedConditions` et la
     * task-29 pour `unsupported_ability: activated`, appliqué à `restrict_permission`.
     *
     * Le refus disait `modifier:operation:restrict_permission` pour les sept nœuds à la fois, sans
     * jamais dire lequel rouvrirait quelle carte.
     *
     * @param non-empty-string $permissionId
     */
    #[DataProvider('unreadablePermissions')]
    public function test_the_other_permissions_are_refused_by_their_own_name(string $permissionId): void
    {
        $this->artifact('other', [$this->spellEffect($this->restrictPermission($permissionId))]);

        $this->assertRefused(
            'other',
            EffectCompilationRefusal::UnsupportedNode,
            'modifier:permission:' . $permissionId,
        );
    }

    /**
     * Les quatre autres, relevées une par une sur les 1 180 artefacts. Elles étaient six avant la
     * task-100, qui a écrit `be_countered` (426.1) et `chosen_by_enemy_spells` (757) — les deux
     * dont le lecteur existait déjà pour la passive qui dit la même chose. Les deux droits retirés
     * à un **JOUEUR** (`play_cards`, `play_spells`) sont entrés avec la task-145 (schéma 1.54,
     * `PlayerRestrictionTest`) ; ce qui reste demande un lecteur d'activation.
     *
     * @return iterable<string, array{string}>
     */
    public static function unreadablePermissions(): iterable
    {
        yield 'activate' => ['activate_this_ability']; // `Hungry Wolf`, `Xerath, Freed`
        yield 'unknown' => ['none'];                   // un identifiant qu'aucune carte n’écrit
    }

    /**
     * **Les deux droits que la task-100 fait entrer COMPILENT**, et par le même chemin que `move` :
     * ce qui manquait était la valeur, pas la machinerie (schéma 1.43).
     *
     * @param non-empty-string $permissionId
     */
    #[DataProvider('readablePermissions')]
    public function test_the_two_rights_of_the_second_half_compile(
        string $permissionId,
        RestrictedPermission $permission,
    ): void {
        $this->artifact('restrict-2', [$this->spellEffect($this->restrictPermission($permissionId))]);

        $compilation = $this->compiler()->compile('restrict-2');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);

        $step = $compilation->effect->steps[0];

        self::assertInstanceOf(ModifierInstruction::class, $step->effect);
        self::assertSame($permission, $step->effect->permission);
        self::assertSame(0, $step->amount, 'une permission n’a pas de grandeur');
    }

    /**
     * @return iterable<string, array{string, RestrictedPermission}>
     */
    public static function readablePermissions(): iterable
    {
        // `Decree of Rage` (ven-015-166) — 426.1, lu par `Counter::perform()`.
        yield 'be countered' => ['be_countered', RestrictedPermission::BeCountered];
        // `Twilight Shroud` (ven-031-166) — 757, lu par le MÊME `forbid()` que la passive.
        yield 'be chosen' => ['chosen_by_enemy_spells', RestrictedPermission::ChosenByEnemySpells];
    }

    /**
     * **Une restriction ne porte NI montant NI mot-clef NI attribut**, et chacun est refusé à part.
     *
     * Un nœud qui porterait l'un des trois décrirait deux choses sous une seule — la stance de
     * `grant_keyword:attribute:` une branche plus loin.
     *
     * @param non-empty-string $field
     */
    #[DataProvider('fieldsARestrictionCannotCarry')]
    public function test_a_restriction_carrying_another_field_is_refused(string $field, mixed $value): void
    {
        $node = $this->restrictPermission('move');
        $node[$field] = $value;
        $this->artifact('loaded', [$this->spellEffect($node)]);

        $this->assertRefused('loaded', EffectCompilationRefusal::UnsupportedNode, 'restrict_permission:' . $field);
    }

    /**
     * @return iterable<string, array{string, mixed}>
     */
    public static function fieldsARestrictionCannotCarry(): iterable
    {
        yield 'an amount' => ['amount', ['kind' => 'constant', 'amount' => 2]];
        yield 'a keyword' => ['grantedKeywordId', 'assault'];
        yield 'an attribute' => ['attribute', 'might'];
    }

    /**
     * @return array<string, mixed>
     */
    private function restrictPermission(string $permissionId): array
    {
        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'restrict_permission',
            'attribute' => null,
            'amount' => null,
            'duration' => ['kind' => 'this_turn', 'condition' => null],
            'grantedKeywordId' => null,
            'permissionId' => $permissionId,
            'target' => $this->targetNode(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function grantKeyword(string $keywordId, ?int $value): array
    {
        return [
            'kind' => 'modifier',
            'layer' => 'ability',
            'operation' => 'grant_keyword',
            'attribute' => null,
            'amount' => $value === null ? null : ['kind' => 'constant', 'amount' => $value],
            'duration' => ['kind' => 'this_turn', 'condition' => null],
            'grantedKeywordId' => $keywordId,
            'grantedCost' => null,
            'target' => $this->targetNode(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function modifier(int $amount): array
    {
        return [
            'kind' => 'modifier',
            'layer' => 'arithmetic',
            'operation' => 'increase',
            'attribute' => 'might',
            'amount' => ['kind' => 'constant', 'amount' => $amount],
            'duration' => ['kind' => 'this_turn', 'condition' => null],
            'grantedKeywordId' => null,
            'target' => $this->targetNode(),
        ];
    }

    /**
     * <a id="role-niche"></a>
     * **383 — le rôle sous ses DEUX formes d'artefact**, et la seconde est ce qui a tenu
     * `Traveling Merchant` dehors (task-37, `#le-role-est-niche`).
     *
     * Mesuré au corpus le 2026-08-25 : **363 déclenchements portent la forme plate, 179 la forme
     * nichée**, et les 179 sont uniformes. Ce test tient les deux sur le **même** événement et le
     * même effet, donc la seule chose qui les distingue est la profondeur du rôle.
     */
    public function test_a_trigger_role_is_read_flat_or_nested(): void
    {
        $flat = $this->triggeredOn('card_played', TriggerSubject::self(), $this->action('draw', 1));

        $nested = $flat;
        $nested['trigger']['reference'] = [
            'bindingId' => 'trigger_subject',
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'self'],
        ];

        $this->artifact('plat', [$flat]);
        $this->artifact('niche', [$nested]);

        self::assertCount(1, $this->compiler()->listeners('plat'));
        self::assertCount(1, $this->compiler()->listeners('niche'));
    }

    /**
     * **L'enveloppe nichée doit ne RIEN restreindre**, sinon l'aplatir jetterait une restriction en
     * silence — le défaut exact que `TriggerNode.subject` a coûté à la task-04.
     *
     * DATÉ : les 167 formes nichées du corpus portent toutes `determiner: self`, un filtre vide et
     * `zone: null`. Le jour où l'une porterait autre chose, ce test dit ce qui se passe — elle
     * retombe sur `role:nested`, un refus à elle depuis la task-80, plutôt que d'être lue de
     * travers. Elle ne peut plus retomber sur `role:none` : `none` y est un rôle à part entière
     * (« l'acteur est l'objet »), et confondre les deux ferait ENTRER une enveloppe qui restreint.
     */
    public function test_a_nested_role_that_restricts_is_not_flattened(): void
    {
        $ability = $this->triggeredOn('card_played', TriggerSubject::self(), $this->action('draw', 1));
        $ability['trigger']['reference'] = [
            'bindingId' => 'trigger_subject',
            // `a` et non `self` : l'enveloppe désigne « une » carte et pas « moi ».
            'determiner' => 'a',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'self'],
        ];

        $this->artifact('niche-restreint', [$ability]);

        $this->assertRefused('niche-restreint', EffectCompilationRefusal::UnsupportedTrigger, 'role:nested');
    }

    /**
     * <a id="cout-de-base"></a>
     * **423.4 / 359.3.e.11 (task-225, RUP5) — « *discard 1, then draw 1* » en tête n'est PAS un coût de base.**
     *
     * La forme exacte de `Traveling Merchant` (ogn-185-298), « *When I move, discard 1, then draw 1* » : un
     * `cost_gated` **non optionnel** dont le coût est une défausse. Jusqu'à RUP5 la défausse était lue comme le coût
     * de base de la 383.3.b, séparé de l'effet ; la 423.4 prend `Undercover Agent` (« *Discard 2, then draw 2* ») pour
     * exemple d'une défausse NIÉE dont la suite s'exécute quand même — une instruction, donc deux pas dans l'effet
     * (`RiftboundEffectCompiler` `#defausser-puis-est-une-suite`).
     */
    public function test_a_mandatory_discard_then_draw_trigger_is_two_instructions(): void
    {
        $this->artifact('marchand', [$this->triggeredOn(
            'move_completed',
            TriggerSubject::self(),
            $this->costGated($this->discardCost(1), $this->action('draw', 1), optional: false),
        )]);

        $ability = $this->compiler()->compileAbility('marchand', 0);

        self::assertTrue($ability->isExecutable);
        self::assertNull($ability->baseCost, 'rule 423.4 : la défausse est une instruction, pas un coût de base');
        self::assertNotNull($ability->effect);
        self::assertSame(
            [ExecutableEffect::Discard, ExecutableEffect::Draw],
            array_map(static fn (EffectStep $step): mixed => $step->effect, $ability->effect->steps),
        );
        self::assertSame(1, $ability->effect->steps[0]->amount);
    }

    /** 423.5 — « *Discard X* » : le nombre vient de l'instruction. `Undercover Agent` en défausse 2. */
    public function test_a_discard_instruction_carries_the_number_the_card_prints(): void
    {
        $this->artifact('agent', [$this->triggeredOn(
            'permanent_killed',
            TriggerSubject::self(),
            $this->costGated($this->discardCost(2), $this->action('draw', 2), optional: false),
        )]);

        $ability = $this->compiler()->compileAbility('agent', 0);

        self::assertNull($ability->baseCost);
        self::assertSame(2, $ability->effect?->steps[0]->amount);
    }

    /**
     * **383.3.a — un « *you may* » en RESSOURCES compile depuis la task-52**, et c'est ce que le
     * ⚖️ n°1 de la task-39 (option B) laissait explicitement pour plus tard.
     *
     * Le champ `optional` du schéma CardAst **2.152** est ce qui rend le cas distinguable : avant
     * lui, `Grand Duelist` (« *you may exhaust me to channel 1* ») et `Traveling Merchant`
     * (« *discard 1, then draw 1* ») produisaient le **même** nœud, donc les traiter autrement
     * était impossible.
     *
     * **Le coût est porté À CÔTÉ de l'effet et jamais dedans** : `$optionalBaseCost` est un
     * `CardCost` que rien n'exécute — la 383.3.a le fait payer *pour finaliser*, comme la 383.3.b.1
     * le fait du coût obligatoire, et l'effet qui suit reste ce que la résolution exécutera.
     */
    public function test_an_optional_base_cost_in_resources_compiles_beside_the_effect(): void
    {
        $this->artifact('clockwork', [$this->triggeredOn(
            'card_played',
            TriggerSubject::self(),
            $this->costGated($this->resourceCost('energy', 1), $this->action('draw', 1), optional: true),
        )]);

        $ability = $this->compiler()->compileAbility('clockwork', 0);

        self::assertNotNull($ability->optionalBaseCost, 'la 383.3.a porte un coût à décider');
        self::assertSame(1, $ability->optionalBaseCost->resources->energy);
        self::assertSame(0, $ability->optionalBaseCost->resources->power);
        self::assertNull($ability->baseCost, "la 383.3.b n'est PAS le même coût : celui-ci se décline");
        self::assertNotNull($ability->effect, "et l'effet reste ce que la résolution exécutera");
    }

    /**
     * **357.2 — un coût de base optionnel NON STANDARD entre, quand la source le paie elle-même**
     * (task-81, T1).
     *
     * ```
     * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
     * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
     * ```
     *
     * La task-52 les refusait tous par leur nom, faute d'attente qui portât un oui/non nu ; l'arrêt
     * de la 383.3.a la porte, et ce qui manquait était de brancher des moyens de paiement qui
     * existaient depuis la task-29. **Les trois `case` d'`ActivationCost` entrent, et eux seuls.**
     *
     * @param 'exhaust'|'kill'|'spend_buff' $kind
     */
    #[DataProvider('provideSelfPaidOptionalCosts')]
    public function test_a_non_standard_optional_base_cost_paid_by_the_source_compiles(
        string $cardId,
        string $kind,
        ActivationCost $expected,
    ): void {
        $this->artifact($cardId, [$this->triggeredOn(
            'card_played',
            TriggerSubject::self(),
            $this->costGated(
                ['kind' => $kind, 'target' => $this->selfTargetNode()],
                $this->action('draw', 1),
                optional: true,
            ),
        )]);

        $ability = $this->compiler()->compileAbility($cardId, 0);

        self::assertNotNull($ability->optionalBaseCost, 'la 383.3.a porte un coût à décider');
        self::assertSame([$expected], $ability->optionalBaseCost->nonStandard);
        // 357.1 — la colonne des ressources reste VIDE : un coût non standard ne se paie pas au
        // Rune Pool, et y écrire un zéro ferait croire à un reste-à-payer.
        self::assertSame(0, $ability->optionalBaseCost->resources->energy);
        self::assertSame(0, $ability->optionalBaseCost->resources->power);
        self::assertSame(0, $ability->optionalBaseCost->xp);
    }

    /**
     * @return iterable<string, array{string, string, ActivationCost}>
     */
    public static function provideSelfPaidOptionalCosts(): iterable
    {
        // 415.4 / 415.5 — « *you may exhaust me to …* », les 8 cartes de cette famille au corpus.
        yield 'un exhaust sur la source' => ['duelliste', 'exhaust', ActivationCost::Exhaust];
        // 429.1.a.1 — `Overzealous Fan` (sfd-128-221), la SEULE des 7 `kill` qui vise la source.
        yield 'un kill sur la source' => ['fan', 'kill', ActivationCost::Kill];
        // 702.2.b — aucune carte du corpus ne l'écrit sur la source, et le `case` existe : c'est
        // la stance des `match` qui lèvent, écrite du côté qui accepte.
        yield 'un compteur de Buff dépensé' => ['buffe', 'spend_buff', ActivationCost::SpendBuff];
    }

    /**
     * **730.2 — l'XP se dépense, et c'est la QUATRIÈME forme de la 357.2** (task-81, T1).
     *
     * Elle ne descend pas dans `ActivationCost` — l'XP est marqué sur le JOUEUR (729.1) et n'est pas
     * un Game Object (731) — et porte un **montant**, que les trois autres n'ont pas. Les 3 cartes
     * du corpus sont les trois `Kha'Zix, Evolving Hunter`, à `Spend 3 XP`.
     */
    public function test_an_optional_base_cost_in_xp_compiles_with_its_amount(): void
    {
        $this->artifact('khazix', [$this->triggeredOn(
            'card_played',
            TriggerSubject::self(),
            $this->costGated($this->resourceCost('xp', 3), $this->action('draw', 1), optional: true),
        )]);

        $ability = $this->compiler()->compileAbility('khazix', 0);

        self::assertNotNull($ability->optionalBaseCost);
        self::assertSame(3, $ability->optionalBaseCost->xp);
        self::assertSame([], $ability->optionalBaseCost->nonStandard);
        self::assertSame(0, $ability->optionalBaseCost->resources->energy);
    }

    /**
     * **355.12 — un coût qui DÉSIGNE est une CIBLE du pas, et plus un coût de base** (task-117,
     * ⚖️ n°1).
     *
     * ```
     * 355.12. If a spell specifies that a player may perform a Game Action on some number of Game
     *         Objects, then all choices are considered targeted and chosen independently of the
     *         decision to perform the Game Action.
     * ```
     *
     * `Adaptatron` (ogn-056-298, « *When I conquer, you may kill a gear. If you do, buff me* ») :
     * le gear est désigné à l'étape 2 avec les autres cibles de l'item, donc la capacité n'a
     * **aucun** coût de base — ce qui reste est un pas qui pose son oui/non en résolution.
     */
    public function test_an_optional_cost_that_designates_becomes_a_target_of_its_step(): void
    {
        $this->artifact('adaptatron', [$this->triggeredOn(
            'conquered',
            TriggerSubject::self(),
            $this->costGated(
                ['kind' => 'kill', 'target' => [
                    'bindingId' => null,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => ['cardTypeIds' => ['gear']],
                    'zone' => null,
                    'reference' => null,
                ]],
                // 827.1.b.1 — « *buff me* » : la source, qui n'est pas une cible du pas.
                [
                    'kind' => 'action',
                    'effectId' => 'buff',
                    'amount' => null,
                    'target' => [
                        'bindingId' => null,
                        'determiner' => 'self',
                        'quantity' => null,
                        'filter' => [],
                        'zone' => null,
                        'reference' => ['role' => 'self'],
                    ],
                ],
                optional: true,
            ),
        )]);

        $ability = $this->compiler()->compileAbility('adaptatron', 0);

        self::assertTrue($ability->isExecutable);
        // 383.3.a — plus rien n'est payé à la finalisation : la 355.12 a déplacé la question.
        self::assertNull($ability->optionalBaseCost);
        self::assertNull($ability->baseCost);

        $effect = $ability->effect;
        self::assertNotNull($effect);
        self::assertCount(1, $effect->steps);

        $step = $effect->steps[0];
        $gate = $step->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        // 355.12 — rien à payer au Rune Pool ; l'objet a été choisi.
        self::assertNull($gate->cost);
        self::assertSame(ExecutableEffect::Kill, $gate->designates);
        self::assertCount(1, $gate->then);

        // 355.15 — la cible vit au RANG du pas, comme toutes les autres.
        self::assertNotNull($step->requirement);
        self::assertSame(['gear'], $step->requirement->cardTypeIds);
        self::assertSame([0 => $step->requirement], $effect->targetRequirements());
    }

    /**
     * **359.3.f.1 — « *a unit you control here* » se lit comme partout ailleurs** :
     * `Dusk Rose Lab` (unl-209-219) désigne à la Location de sa source, et c'est le même champ que
     * n'importe quelle cible d'effet.
     */
    public function test_a_designating_cost_reads_here_and_the_controller(): void
    {
        $this->artifact('dusk-rose', [$this->triggeredOn(
            'beginning_phase_started',
            TriggerSubject::any(),
            $this->costGated(
                ['kind' => 'kill', 'target' => [
                    'bindingId' => null,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => [
                        'cardTypeIds' => ['unit'],
                        'controller' => 'friendly',
                        'namedConditions' => ['is_at_my_battlefield'],
                    ],
                    'zone' => null,
                    'reference' => null,
                ]],
                $this->action('draw', 1),
                optional: true,
            ),
        )]);

        $ability = $this->compiler()->compileAbility('dusk-rose', 0);
        $step = $ability->effect?->steps[0] ?? null;

        self::assertNotNull($step);
        self::assertNotNull($step->requirement);
        self::assertTrue($step->requirement->atSourceLocation);
        self::assertSame(TargetController::Friendly, $step->requirement->controller);
    }

    /**
     * **702.2.b — un `spend_buff` qui désigne se lit depuis la task-151** (la troisième famille de
     * `designatedFamily()`), et sa population est celle de la RÈGLE : une clause qui écrit un
     * filtre de plus est refusée par son champ plutôt que lue à moitié.
     */
    public function test_a_designating_spend_buff_with_a_written_filter_is_refused_by_the_field(): void
    {
        $this->artifact('buffeur', [$this->triggeredOn(
            'became_mighty',
            TriggerSubject::self(),
            $this->costGated(
                ['kind' => 'spend_buff', 'target' => [
                    'bindingId' => null,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => ['cardTypeIds' => ['unit']],
                    'zone' => null,
                    'reference' => null,
                ]],
                $this->action('draw', 1),
                optional: true,
            ),
        )]);

        $this->assertRefused(
            'buffeur',
            EffectCompilationRefusal::UnsupportedNode,
            'cost_gated:resolution:spend_buff:filter:cardTypeIds',
        );
    }

    /**
     * <a id="le-composite"></a>
     * **356.7 / 357.2 — un coût COMPOSÉ est la SOMME de ses parts** (task-126, ⚖️ n°1 option A).
     *
     * ```
     * 356.7. Costs may be Energy costs, Power costs, or non-standard costs.
     * 357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
     * ```
     *
     * `Mistfall` (ogn-152-298, « *you may pay [Body] and exhaust this to ready it* ») et
     * `Spirit Wheel` (sfd-144-221, « *pay [1] and exhaust this* ») écrivent leur coût en LISTE, et
     * les trois motifs qui les refusaient sont tombés un par un — le Power universel (112), les
     * composantes non standard (102) et le coût qui désigne (117).
     *
     * @param list<array<string, mixed>> $cost
     * @param list<ActivationCost>       $nonStandard
     */
    #[DataProvider('provideCompositeOptionalCosts')]
    public function test_a_composite_optional_base_cost_sums_its_parts(
        string $cardId,
        array $cost,
        int $energy,
        int $power,
        ?string $domain,
        int $anyPower,
        array $nonStandard,
    ): void {
        $this->artifact($cardId, [$this->triggeredOn(
            'card_played',
            TriggerSubject::self(),
            $this->costGated($cost, $this->action('draw', 1), optional: true),
        )]);

        $ability = $this->compiler()->compileAbility($cardId, 0);

        self::assertNotNull($ability->optionalBaseCost, 'la 383.3.a porte un coût à décider');
        self::assertSame($energy, $ability->optionalBaseCost->resources->energy);
        self::assertSame($power, $ability->optionalBaseCost->resources->power);
        self::assertSame($domain, $ability->optionalBaseCost->resources->powerDomain());
        self::assertSame($anyPower, $ability->optionalBaseCost->resources->anyPower);
        self::assertSame($nonStandard, $ability->optionalBaseCost->nonStandard);
    }

    /**
     * @return iterable<string, array{string, list<array<string, mixed>>, int, int, ?string, int, list<ActivationCost>}>
     */
    public static function provideCompositeOptionalCosts(): iterable
    {
        // `Mistfall` (ogn-152-298) — un Power de domaine plus l'épuisement de la source.
        yield 'un Power de domaine et un exhaust (Mistfall)' => [
            'mistfall',
            [
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'body'],
                ['kind' => 'exhaust', 'target' => self::SELF_TARGET],
            ],
            0, 1, 'body', 0, [ActivationCost::Exhaust],
        ];

        // `Spirit Wheel` (sfd-144-221) — une Energy plus l'épuisement.
        yield 'une Energy et un exhaust (Spirit Wheel)' => [
            'roue',
            [
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                ['kind' => 'exhaust', 'target' => self::SELF_TARGET],
            ],
            1, 0, null, 0, [ActivationCost::Exhaust],
        ];

        // 135.2.e.5 — `Power Nexus` (sfd-214-221) imprime QUATRE `[A]`, qui s'additionnent dans la
        // colonne `anyPower` de {@see \App\Plugin\Riftbound\Game\Play\CardCost} et jamais dans une
        // couleur que la carte ne nomme pas.
        yield 'quatre [A] qui font quatre (Power Nexus)' => [
            'nexus',
            array_fill(0, 4, ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => null]),
            0, 0, null, 4, [],
        ];

        // `Immortal Phoenix` (ogn-037-298) — une Energy et un Power de domaine, deux colonnes de la
        // 357.1 dans un seul coût.
        yield 'une Energy et un Power de domaine (Immortal Phoenix)' => [
            'phenix',
            [
                ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'fury'],
            ],
            1, 1, 'fury', 0, [],
        ];
    }

    /**
     * **355.12 — une composante qui DÉSIGNE cohabite avec une part de RESSOURCES** (task-126).
     *
     * `Emperor's Dais` (sfd-207-221, « *you may pay [1] and return a unit you control here to its
     * owner's hand. If you do, play a Sand Soldier token* ») : l'Energy se paie au Rune Pool
     * (445.1) et le retour se choisit à l'étape 2 — donc le pas porte les DEUX colonnes, ce que
     * {@see CostGatedInstruction} `#les-deux-colonnes-cohabitent` a ouvert.
     *
     * **`recall` est exécuté comme un `Return`**, et le nom du nœud ment sur sa règle : voir
     * {@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
     * `#deux-familles-et-un-nom-qui-ment`.
     */
    public function test_a_designating_component_travels_beside_a_resource_part(): void
    {
        $this->artifact('dais', [$this->triggeredOn(
            'conquered',
            TriggerSubject::any(),
            $this->costGated(
                [
                    ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => null],
                    ['kind' => 'recall', 'target' => [
                        'bindingId' => null,
                        'determiner' => 'a',
                        'quantity' => null,
                        'filter' => ['cardTypeIds' => ['unit'], 'controller' => 'friendly'],
                        'zone' => null,
                        'reference' => null,
                    ]],
                ],
                $this->action('draw', 1),
                optional: true,
            ),
        )]);

        $ability = $this->compiler()->compileAbility('dais', 0);

        self::assertTrue($ability->isExecutable);
        // 355.12 — la question a été déplacée en résolution, donc aucun coût de base ne reste.
        self::assertNull($ability->optionalBaseCost);

        $effect = $ability->effect;
        self::assertNotNull($effect);
        $gate = $effect->steps[0]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertSame(ExecutableEffect::Return, $gate->designates);
        self::assertNotNull($gate->cost, 'la part de ressources voyage à côté de la désignation');
        self::assertSame(1, $gate->cost->resources->energy);
        // 355.15 — l'objet désigné vit au RANG du pas, comme toute autre cible.
        self::assertNotNull($effect->steps[0]->requirement);
        self::assertSame(['unit'], $effect->steps[0]->requirement->cardTypeIds);
    }

    /**
     * **Et une COLLISION de somme est refusée par son nom** — zéro occupant au corpus, écrit quand
     * même : c'est la stance des `match` qui lèvent.
     *
     * @param list<array<string, mixed>> $cost
     */
    #[DataProvider('provideRefusedCompositeCosts')]
    public function test_a_composite_collision_is_refused_by_its_own_name(
        string $cardId,
        array $cost,
        string $detail,
    ): void {
        $this->artifact($cardId, [$this->triggeredOn(
            'card_played',
            TriggerSubject::self(),
            $this->costGated($cost, $this->action('draw', 1), optional: true),
        )]);

        $this->assertRefused($cardId, EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * @return iterable<string, array{string, list<array<string, mixed>>, string}>
     */
    public static function provideRefusedCompositeCosts(): iterable
    {
        // 163.2.a / `CardCost` `#domaine` — deux couleurs dans un coût, dont rien ne dit la
        // répartition.
        yield 'deux domaines de Power' => [
            'bicolore',
            [
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'fury'],
                ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => 'body'],
            ],
            'cost_gated:optional:composite:two_domains',
        ];

        // 415.4 — on n'épuise pas une source deux fois.
        yield 'deux fois le meme exhaust' => [
            'double-exhaust',
            [
                ['kind' => 'exhaust', 'target' => self::SELF_TARGET],
                ['kind' => 'exhaust', 'target' => self::SELF_TARGET],
            ],
            'cost_gated:optional:composite:twice:exhaust',
        ];

        // 730.2 — deux montants d'XP dans un même coût.
        yield "deux montants d'XP" => [
            'double-xp',
            [
                ['kind' => 'resource', 'resource' => 'xp', 'amount' => 1, 'domain' => null],
                ['kind' => 'resource', 'resource' => 'xp', 'amount' => 2, 'domain' => null],
            ],
            'cost_gated:optional:composite:twice:xp',
        ];

        // 355.15 — une cible par RANG, et une porte de coût est un rang.
        yield 'deux composantes qui designent' => [
            'deux-designations',
            [
                ['kind' => 'kill', 'target' => self::OTHER_TARGET],
                ['kind' => 'recall', 'target' => self::OTHER_TARGET],
            ],
            'cost_gated:optional:composite:two_designations',
        ];

        // Une liste vide est un coût de zéro, donc une question dont les deux réponses sont la même.
        yield 'une liste vide' => ['vide', [], 'cost_gated:optional:composite:empty'];
    }

    /**
     * **Et TOUTE autre forme est refusée PAR SON NOM** — le livrable de lisibilité de la tranche.
     *
     * `cost_gated:optional` comptait ses cartes sous un seul mot et ne disait jamais quel travail
     * les rouvrirait. Chaque famille porte désormais le sien, exactement comme la task-29 l'a fait
     * d'`unsupported_ability: activated` et la task-35 de `conditional`.
     *
     * @param array<string, mixed> $cost
     */
    #[DataProvider('provideRefusedOptionalCosts')]
    public function test_every_other_optional_base_cost_is_refused_by_its_own_name(
        string $cardId,
        array $cost,
        string $detail,
    ): void {
        $this->artifact($cardId, [$this->triggeredOn(
            'became_mighty',
            TriggerSubject::self(),
            $this->costGated($cost, $this->action('draw', 1), optional: true),
        )]);

        $this->assertRefused($cardId, EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * Les formes que le corpus écrit, plus les deux que ce moteur refuse **par leur nom** sans
     * qu'aucune carte ne les porte (la stance des `match` qui lèvent) : l'Energy à domaine et le
     * Power sans domaine (163.2.b, le Power Universal qu'aucune source ne produit).
     *
     * @return iterable<string, array{string, array<string, mixed>, string}>
     */
    public static function provideRefusedOptionalCosts(): iterable
    {
        // 383.3.a + 383.3.b — « *you may discard 1 to …* » est LU depuis la task-158
        // (`RiftboundEffectCompiler` `#you-may-discard`) : ce qui reste refusé est un montant DÉRIVÉ.
        yield 'une défausse dont le montant n’est pas écrit' => [
            'grand-duelist',
            ['kind' => 'discard', 'amount' => ['kind' => 'chosen_amount']],
            'cost_gated:discard:amount:chosen_amount',
        ];

        yield "un exhaust NU, qui ne dit pas SUR QUOI il porte" => [
            'exhausteur',
            ['kind' => 'exhaust'],
            'cost_gated:optional:exhaust:other',
        ];

        // 355.15 — ⚖️ n°2 de la task-117 : `Bottled Constellation` (ven-067-166) désigne TROIS
        // objets, et la table des choix figés porte une cible par rang. Le `kill` à UN objet, lui,
        // n'est plus refusé du tout depuis cette task (`#le-cout-qui-designe-est-une-cible`).
        // task-196 — EXACTEMENT N entre (`#n-objets-pour-un-cout`, `Bottled Constellation`) ; « *up to N* » reste
        // refusé par ce nom.
        yield 'un kill qui désigne JUSQU’À plusieurs objets' => [
            'bouteille',
            ['kind' => 'kill', 'target' => [
                'bindingId' => null,
                'determiner' => 'up_to',
                'quantity' => ['kind' => 'constant', 'amount' => 3],
                'filter' => ['cardTypeIds' => ['unit', 'gear']],
                'zone' => null,
                'reference' => null,
            ]],
            'cost_gated:optional:kill:several',
        ];

        yield "un recall, une famille qu'aucune action ne paie" => [
            'banisseur',
            ['kind' => 'recall', 'target' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'self'],
            ]],
            'cost_gated:optional:recall',
        ];

        yield "de l'XP à laquelle un domaine est accolé (729.1)" => [
            'xp-colore',
            ['kind' => 'resource', 'resource' => 'xp', 'amount' => 2, 'domain' => 'fury'],
            'cost_gated:optional:resource:xp_with_domain',
        ];

        // Un nœud qui n'est ni un objet à `kind` lisible ni une LISTE : le composite EST lu depuis
        // la task-126, donc ce qui tombe ici est une forme malformée et rien d'autre.
        yield 'un cout dont la forme ne se lit pas' => [
            'composite',
            ['kind' => []],
            'cost_gated:optional:composite',
        ];

        // 163.2.a — un domaine écrit VIDE est une couleur que la grammaire a perdue. Le `[A]`
        // (`domain: null`) est lu depuis la task-126 et n'est plus refusé.
        yield 'un Power dont le domaine est écrit VIDE' => [
            'sans-couleur',
            ['kind' => 'resource', 'resource' => 'power', 'amount' => 1, 'domain' => ''],
            'cost_gated:optional:power_domain_empty',
        ];

        yield "de l'Energy a laquelle un domaine est accole (163.1)" => [
            'colore',
            ['kind' => 'resource', 'resource' => 'energy', 'amount' => 1, 'domain' => 'fury'],
            'cost_gated:optional:resource:energy_with_domain',
        ];
    }

    /**
     * 359.3.d — les instructions d'un sort, dans l'ordre du texte.
     *
     * @param list<array<string, mixed>> $steps
     *
     * @return array<string, mixed>
     */
    private function steps(array $steps): array
    {
        return ['kind' => 'sequence', 'steps' => $steps];
    }

    /**
     * **383.3.a.3 — un `cost_gated` NICHÉ dans un sort compile une PORTE DE COÛT** (task-81, T2).
     *
     * ```
     * 383.3.a.3. If "you may" … appears in any later part of the Effect of a triggered ability,
     *            it is decided on resolution.
     * ```
     *
     * Le `then` vit **dans** le pas et non aux rangs d'après, sans quoi décliner reprendrait sur ce
     * qu'on vient de refuser de payer ({@see CostGatedInstruction} `#pourquoi-un-pas`).
     */
    public function test_a_nested_optional_cost_gate_compiles_a_gate_with_what_it_pays_for(): void
    {
        $this->artifact('grenade', [$this->spellEffect($this->steps([
            $this->action('draw', 1),
            $this->costGated($this->resourceCost('power', 1, 'chaos'), $this->action('draw', 2), optional: true),
        ]))]);

        $compilation = $this->compiler()->compile('grenade');

        self::assertTrue($compilation->isExecutable, 'grenade');
        self::assertNotNull($compilation->effect);
        self::assertCount(2, $compilation->effect->steps, 'la porte est UN rang, `then` compris');

        $gate = $compilation->effect->steps[1]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertNotNull($gate->cost, '355.12 — ce coût-ci se PAIE, il ne désigne rien');
        self::assertSame(1, $gate->cost->resources->power);
        self::assertCount(1, $gate->then);
        // 383.3.a.3 — la règle du pas est celle de sa règle, pas celle de ce qu'il paie.
        self::assertSame('383.3.a.3', $gate->rule());
        self::assertSame('cost_gated', $gate->label());
    }

    /**
     * **135.2.b — un `cost_gated` niché OBLIGATOIRE est lu comme une SÉQUENCE** (task-81, T3).
     *
     * ```
     * 135.2.b. Instructions are a type of text that appears on spells and within abilities.
     * ```
     *
     * « *Kill a friendly unit, then draw 2* » a la FORME d'un coût et n'en est pas un : ce sont deux
     * instructions, exécutées dans l'ordre du texte (359.3.d). Le `kind` du coût **est**
     * l'`effectId` de l'action qu'il décrit, donc la relecture renomme et ne devine rien
     * ({@see RiftboundEffectCompiler} `#un-cout-nest-pas-un-effectid`).
     *
     * **Deux rangs PLATS et aucun `conditional`** : la 359.3.e.6 fait ignorer une instruction qui
     * échoue et laisse la suivante courir, donc le lien entre les deux moitiés est l'ORDRE et
     * jamais une garde — ce qui est aussi pourquoi « *If you do* » n'apparaît dans aucun de ces
     * textes (`#pourquoi-pas-un-if-you-do`).
     */
    public function test_a_nested_mandatory_cost_gate_is_read_as_two_plain_instructions(): void
    {
        $this->artifact('deathgrip', [$this->spellEffect($this->steps([
            $this->costGated(
                ['kind' => 'kill', 'target' => $this->targetNode()],
                $this->action('draw', 2),
                optional: false,
            ),
        ]))]);

        $compilation = $this->compiler()->compile('deathgrip');

        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNotNull($compilation->effect);
        self::assertCount(2, $compilation->effect->steps, 'le coût est un rang, ce qu\'il paie en est un autre');
        self::assertSame(ExecutableEffect::Kill, $compilation->effect->steps[0]->effect);
        self::assertSame(ExecutableEffect::Draw, $compilation->effect->steps[1]->effect);
        self::assertSame(2, $compilation->effect->steps[1]->amount);
    }

    /**
     * **Une RESSOURCE ne devient PAS une instruction — elle devient une QUESTION** (task-212, 445.2).
     *
     * Payer de l'Energy n'est pas une Game Action (409-445), aucun `effectId` ne la nomme. Mais la 445.2 dit
     * « *that player MAY remove that resource … If they choose not to, the instruction is ignored* » : un coût de
     * ressource dans l'instruction n'est jamais imposé, et la porte est celle d'un « *you may pay X to* »
     * (`RiftboundEffectCompiler` `#payer-est-deja-un-choix`, `Reckless Innovator`).
     */
    public function test_a_nested_mandatory_resource_cost_is_a_question(): void
    {
        $this->artifact('henge', [$this->spellEffect($this->steps([
            $this->costGated($this->resourceCost('energy', 1), $this->action('draw', 1), optional: false),
        ]))]);

        $compilation = $this->compiler()->compile('henge');
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNotNull($compilation->effect);
        $gate = $compilation->effect->steps[0]->effect;
        self::assertInstanceOf(CostGatedInstruction::class, $gate);
        self::assertFalse($gate->mandatory, 'rule 445.2 : payer est un choix');
        self::assertSame(1, $gate->cost?->resources->energy);
    }

    /**
     * **Le `then` d'une porte est BORNÉ comme une branche de condition**, et pour la même raison de
     * structure : la table des cibles est clefée par le **rang** du pas, et un pas niché n'en a pas
     * ({@see CostGatedInstruction} `#ce-que-le-then-ne-peut-pas`).
     *
     * Le refus nomme la porte, la branche et l'instruction — trois niveaux, pour qu'un compte dise
     * où il faudrait aller.
     */
    public function test_a_cost_gate_whose_then_needs_a_fresh_target_is_refused_by_its_own_name(): void
    {
        $then = $this->modifier(1);
        $then['target'] = $this->targetNode();

        $this->artifact('impossible', [$this->spellEffect($this->steps([
            $this->action('draw', 1),
            $this->costGated($this->resourceCost('energy', 1), $then, optional: true),
        ]))]);

        $this->assertRefused(
            'impossible',
            EffectCompilationRefusal::TargetingEffect,
            'cost_gated:resolution:then:modifier:might:increase:this_turn',
        );
    }

    /**
     * **Le MÊME lecteur de coût qu'en tête, et un préfixe qui dit lequel des deux moments**
     * ({@see RiftboundEffectCompiler} `#un-lecteur-deux-prefixes`).
     *
     * Les deux n'ouvrent pas le même chantier — l'un se paie à la finalisation, l'autre en
     * résolution —, donc les compter ensemble ferait croire qu'une tranche les débloquerait tous.
     */
    public function test_a_nested_cost_that_designates_is_refused_with_the_resolution_prefix(): void
    {
        $this->artifact('wildclaw', [$this->spellEffect($this->steps([
            $this->action('draw', 1),
            $this->costGated(
                ['kind' => 'spend_buff', 'target' => [
                    'bindingId' => null,
                    'determiner' => 'a',
                    'quantity' => null,
                    'filter' => [],
                    'zone' => null,
                    'reference' => null,
                ]],
                $this->action('draw', 1),
                optional: true,
            ),
        ]))]);

        // task-151 — le coût niché qui désigne un buff SE LIT (702.2.b) : la porte porte la cible
        // à son rang (355.12), au préfixe `cost_gated:resolution` de ses refus éventuels.
        $compilation = $this->compiler()->compile('wildclaw');
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNotNull($compilation->effect);
        $gate = $compilation->effect->steps[1]->effect;
        self::assertInstanceOf(\App\Plugin\Riftbound\Game\Effect\CostGatedInstruction::class, $gate);
        self::assertSame(ExecutableEffect::SpendBuff, $gate->designates);
    }

    /**
     * **Un artefact d'avant la 2.152 n'écrit pas le champ**, et « absent » n'est PAS
     * « obligatoire » : le refuser distinctement évite qu'un corpus non régénéré fasse payer un
     * coût que la carte laissait décliner.
     */
    public function test_a_cost_gated_without_the_optional_field_is_refused_as_unrecorded(): void
    {
        $effect = $this->costGated($this->discardCost(1), $this->action('draw', 1), optional: false);
        unset($effect['optional']);

        $this->artifact('vieux', [$this->triggeredOn('move_completed', TriggerSubject::self(), $effect)]);

        $this->assertRefused('vieux', EffectCompilationRefusal::UnsupportedNode, 'cost_gated:unrecorded');
    }

    /**
     * <a id="couts-refuses"></a>
     * **Les autres genres de coût sont refusés PAR LEUR NOM**, et c'est mesuré plutôt que choisi :
     * des 9 `cost_gated` obligatoires du corpus, **8 sont un `discard`** et le neuvième est le
     * `recycle` d'`Ekko, Recurrent` — l'exemple que la 383.3.b donne elle-même.
     *
     * Les coûts que {@see ActivationCost} sait payer (`exhaust`, `kill`, `spend_buff`) n'y
     * apparaissent que sur des capacités **optionnelles**, donc les câbler serait du code sans
     * entrée. DATÉ : le jour où le ⚖️ n°1 s'ouvre, ces lignes deviennent des branches.
     *
     * @param string $kind le `kind` du nœud de coût, tel que l'artefact l'écrit
     */
    #[DataProvider('provideUnsupportedBaseCosts')]
    public function test_a_base_cost_this_engine_cannot_pay_is_refused_by_its_name(string $kind): void
    {
        $this->artifact('cout-' . $kind, [$this->triggeredOn(
            'move_completed',
            TriggerSubject::self(),
            $this->costGated(['kind' => $kind], $this->action('draw', 1), optional: false),
        )]);

        $this->assertRefused('cout-' . $kind, EffectCompilationRefusal::UnsupportedNode, 'cost_gated:' . $kind);
    }

    /**
     * <a id="recycle-me"></a>
     * **383.3.b — « *Recycle me* » est LU** (`Ekko, Recurrent`, task-149) : le coût de base est un
     * recyclage de la SOURCE, payé à la finalisation. Tout autre recyclage garde un refus par son
     * nom — « *Recycle X from your trash* » laisserait CHOISIR les cartes (417.6).
     */
    public function test_a_recycle_me_base_cost_compiles_and_any_other_recycle_is_named(): void
    {
        $self = ['bindingId' => null, 'determiner' => 'self', 'quantity' => null, 'filter' => [], 'zone' => null, 'reference' => ['role' => 'self']];
        $recycle = ['kind' => 'recycle', 'amount' => ['kind' => 'constant', 'amount' => 1], 'target' => $self];

        $this->artifact('recycle-me', [$this->triggeredOn('move_completed', TriggerSubject::self(), $this->costGated($recycle, $this->action('draw', 1), optional: false))]);
        $compilation = $this->compiler()->compile('recycle-me');
        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);

        $other = ['kind' => 'recycle', 'amount' => ['kind' => 'constant', 'amount' => 3], 'target' => null];
        $this->artifact('recycle-trois', [$this->triggeredOn('move_completed', TriggerSubject::self(), $this->costGated($other, $this->action('draw', 1), optional: false))]);
        $this->assertRefused('recycle-trois', EffectCompilationRefusal::UnsupportedNode, 'cost_gated:recycle:not_self');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideUnsupportedBaseCosts(): iterable
    {
        yield 'resource — « pay [E]1 to … », 30 noeuds, tous optionnels' => ['resource'];
        yield 'exhaust — payé par ActivationCost pour une ACTIVÉE, jamais ici' => ['exhaust'];
        yield 'kill' => ['kill'];
        yield 'spend_buff' => ['spend_buff'];
        yield 'banish — aucune action ne l\'écrit' => ['banish'];
        yield 'disempower — idem' => ['disempower'];
        yield 'burn' => ['burn'];
    }

    /**
     * 356.7 — un coût **composite** (« *pay [E]1 AND exhaust me* ») demanderait de payer deux
     * gestes dans un ordre que la 357.2 laisse libre. Aucun coût obligatoire du corpus n'en est un.
     */
    public function test_a_composite_base_cost_is_refused(): void
    {
        $this->artifact('composite', [$this->triggeredOn(
            'move_completed',
            TriggerSubject::self(),
            $this->costGated(
                [['kind' => 'resource'], ['kind' => 'exhaust']],
                $this->action('draw', 1),
                optional: false,
            ),
        )]);

        $this->assertRefused('composite', EffectCompilationRefusal::UnsupportedNode, 'cost_gated:composite');
    }

    /** « *<cost>. If you do, X. **Otherwise**, Y* » — une seconde branche que la 383.3.b ne décrit pas. */
    public function test_a_base_cost_with_an_otherwise_branch_is_refused(): void
    {
        $effect = $this->costGated($this->discardCost(1), $this->action('draw', 1), optional: false);
        $effect['else'] = $this->action('draw', 2);

        $this->artifact('sinon', [$this->triggeredOn('move_completed', TriggerSubject::self(), $effect)]);

        $this->assertRefused('sinon', EffectCompilationRefusal::UnsupportedNode, 'cost_gated:else');
    }

    /**
     * Un montant qui n'est pas une constante — la défausse ne saurait pas combien demander. Depuis RUP5 (task-225) la
     * défausse de tête est une instruction, et c'est le lecteur de montants des instructions qui refuse.
     */
    public function test_a_discard_instruction_with_a_derived_amount_is_refused(): void
    {
        $this->artifact('derive', [$this->triggeredOn(
            'move_completed',
            TriggerSubject::self(),
            $this->costGated(
                ['kind' => 'discard', 'amount' => ['kind' => 'stat_ref', 'stat' => 'might']],
                $this->action('draw', 1),
                optional: false,
            ),
        )]);

        $this->assertRefused(
            'derive',
            EffectCompilationRefusal::UnsupportedNode,
            'stat_ref:might:none',
        );
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $cost
     * @param array<string, mixed>                            $then
     *
     * @return array<string, mixed>
     */
    private function costGated(array $cost, array $then, bool $optional): array
    {
        return ['kind' => 'cost_gated', 'cost' => $cost, 'then' => $then, 'optional' => $optional];
    }

    /**
     * 423.5 — la forme qu'un nœud de COÛT écrit pour une défausse : un nombre, et **aucune clause
     * de sélection** (`RiftboundEffectCompiler` `#cout-de-base-sans-selecteur`).
     *
     * @return array<string, mixed>
     */
    private function discardCost(int $amount): array
    {
        return ['kind' => 'discard', 'amount' => ['kind' => 'constant', 'amount' => $amount]];
    }

    /**
     * **827.1.b.1 — un `empower` qui nomme sa propre SOURCE compile, et son pas ne CIBLE pas.**
     *
     * <a id="empower-self"></a>
     * C'est la forme du mot-clef (827.1.c.1, « *[Cost]: Empower **this*** »), et **64 des 68 nœuds
     * `empower` du corpus** l'écrivent au byte près : `determiner: self`, `filter` vide, aucune
     * zone, et une `reference` `{role: self}` que le compilateur consomme avec le reste du champ.
     *
     * Les deux assertions ne disent PAS la même chose, et c'est le point du test : la première dit
     * que la carte entre, la seconde que **personne n'a de question à poser** — un pas qui porterait
     * une `requirement` demanderait au joueur de désigner ce que la 827.1.b.1 lui refuse de choisir.
     */
    public function test_an_empower_that_names_its_own_source_compiles_without_a_target(): void
    {
        $this->artifact('empowerer', [$this->spellEffect(
            array_merge($this->action('empower', null), ['target' => $this->selfTargetNode()]),
        )]);

        $compilation = $this->compiler()->compile('empowerer');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertCount(1, $compilation->effect->steps);
        self::assertTrue($compilation->effect->steps[0]->onSource);
        self::assertNull($compilation->effect->steps[0]->requirement, 'rule 827.1.b.1 : ce n’est pas une cible');
        self::assertSame([], $compilation->effect->targetRequirements(), 'aucune question de la 355.8');
    }

    /**
     * **442.1 — un `empower` qui nomme un AUTRE objet reste un ciblage ordinaire.**
     *
     * `assertAttachesSelf()` **lève** sur autre chose que `self`, parce que la 818.1.b ne connaît
     * qu'une forme. Celui-ci ne lève pas : la 442.1 empowere « *one or more Game Objects* », donc
     * un nœud qui en nomme un autre est une cible de la 355.8 comme les autres — et c'est le
     * **filtre** qui décide s'il compile (`#nomme-sa-source`).
     *
     * Mesuré : quatre nœuds du corpus prennent cette forme, sur quatre cartes, et **aucune
     * n'entre** — leur refus vient d'ailleurs.
     */
    public function test_an_empower_that_names_another_object_is_targeted_like_any_other(): void
    {
        $this->artifact('empowers-another', [$this->spellEffect(
            array_merge($this->action('empower', null), ['target' => $this->targetNode()]),
        )]);

        $compilation = $this->compiler()->compile('empowers-another');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertFalse($compilation->effect->steps[0]->onSource);
        self::assertNotNull($compilation->effect->steps[0]->requirement, 'rule 355.8 : une cible à choisir');
    }

    /**
     * **355.8 — un `empower` sans nœud de cible est refusé, et il ne devient PAS sa source.**
     *
     * Le cas que `#nomme-sa-source` nomme comme le seul piège de ce prédicat : une instruction qui
     * ne désigne rien retombe sur `requirement()`, qui la refuse — répondre `true` ici ferait
     * Empowerer la source d'un nœud qui ne l'a jamais nommée.
     */
    public function test_an_empower_without_a_target_node_is_refused_rather_than_read_as_its_source(): void
    {
        $this->artifact('empowers-nothing', [$this->spellEffect($this->action('empower', null))]);

        $this->assertRefused('empowers-nothing', EffectCompilationRefusal::TargetingEffect, 'empower:no_target');
    }

    /**
     * **823.1.c.1 — le X d'un `[Hunt]` synthétisé est celui de l'IMPRIMÉ, relu à la compilation.**
     *
     * ```
     * 823.1.c.1. "When I Conquer or Hold, my controller gains X XP."
     * 437.3.a.   If omitted, X is presumed to be 1.
     * ```
     *
     * Une valeur de mot-clef est une **caractéristique** (823.2) : elle se relit, elle ne se pose
     * pas — ce qui garde `PendingTrigger` et `ChainItem` à leur schéma
     * (`RiftboundEffectCompiler` `#le-x-dun-mot-clef-synthetise`).
     */
    public function test_a_synthesized_hunt_carries_the_printed_x(): void
    {
        $this->artifact('gromp', [['kind' => 'keyword', 'keywordId' => 'hunt', 'value' => 3]]);

        $compilation = $this->compiler()->compileKeywordAbility(TriggeredKeyword::Hunt, 'gromp');

        self::assertTrue($compilation->isExecutable);
        self::assertNotNull($compilation->effect);
        self::assertSame(3, $compilation->effect->steps[0]->amount, 'rule 823.1.c.1');
    }

    /**
     * **Un X omis vaut 1** (437.3.a, et le rappel de `[Hunt]` dit « *gain 1 XP* »), et c'est la
     * même réponse pour un `[Hunt]` **accordé** : un `grant_keyword` de cette famille porte un
     * `amount` de 0, donc rien à lire sur l'artefact du porteur — le défaut répond sans une
     * branche. `false` ne veut jamais dire « son X vaut 1 » ailleurs
     * (`TriggeredKeyword` `#le-x-de-la-famille`).
     */
    public function test_a_hunt_without_a_printed_value_gains_one(): void
    {
        $this->artifact('nu', [['kind' => 'keyword', 'keywordId' => 'hunt', 'value' => null]]);
        $this->artifact('accorde', []);

        foreach (['nu', 'accorde'] as $cardId) {
            $compilation = $this->compiler()->compileKeywordAbility(TriggeredKeyword::Hunt, $cardId);

            self::assertNotNull($compilation->effect, $cardId);
            self::assertSame(1, $compilation->effect->steps[0]->amount, 'rule 437.3.a: ' . $cardId);
        }
    }

    /**
     * 827.1.b.1 — la forme que **64 des 68 nœuds `empower` du corpus** écrivent, relevée sur
     * `ven-001-166` et recopiée telle quelle.
     *
     * @return array<string, mixed>
     */
    private function selfTargetNode(): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'self'],
        ];
    }

    /**
     * **359.3.f.1 — « *move an enemy unit to here* » : la destination est la Location de la
     * SOURCE** (task-83 T2), et le pas dit qu'il faudra la relire.
     */
    public function test_a_move_to_here_derives_its_destination_from_the_source(): void
    {
        $move = $this->action('move', null);
        $move['target'] = self::filteredTarget();
        $move['toZone'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'self'],
            ],
        ];

        $this->artifact('movehere', [$this->spellEffect($move)]);

        $effect = $this->compiler()->compile('movehere')->effect;

        self::assertNotNull($effect);
        self::assertTrue($effect->steps[0]->derivesDestinationFromSource(), '359.3.f.1 — « ici »');
        self::assertFalse($effect->steps[0]->choosesLocation, '451.1 — personne n’est interrogé');
    }

    /**
     * **740.1.a — « *move a friendly unit … to base* » se dérive**, le contrôleur de l'unité amie
     * et celui de la capacité étant le même siège (task-83 T2, `#a-base-est-la-sienne`).
     *
     * **Et une cible qui n'est PAS amie va à la Base du LANCEUR** (task-169, `Akshan, Mischievous`) :
     * le corpus écrit `controller_of_binding` quand il veut nommer celle de l'objet déplacé, donc
     * `controller` n'a plus qu'une lecture, « *your base* » (`#vers-ta-base`).
     */
    public function test_a_move_to_base_derives_only_when_the_moved_unit_is_friendly(): void
    {
        $friendly = $this->action('move', null);
        $friendly['target'] = self::filteredTarget();
        $friendly['target']['filter'] = ['cardTypeIds' => ['unit'], 'controller' => 'friendly'];
        $friendly['toZone'] = ['zoneId' => 'base', 'owner' => ['role' => 'controller']];

        $this->artifact('movebase', [$this->spellEffect($friendly)]);

        $effect = $this->compiler()->compile('movebase')->effect;

        self::assertNotNull($effect, '740.1.a — une seule lecture de « base »');
        self::assertFalse($effect->steps[0]->derivesDestinationFromSource());

        $enemy = $friendly;
        $enemy['target']['filter'] = ['cardTypeIds' => ['unit'], 'controller' => 'enemy'];

        $this->artifact('movebaseenemy', [$this->spellEffect($enemy)]);

        $effect = $this->compiler()->compile('movebaseenemy')->effect;
        self::assertNotNull($effect, '451.1 — « *to your base* »');
        self::assertTrue($effect->steps[0]->movesToControllersBase);
    }

    /**
     * **383.3.a.3 — un « *you may* » NU compile en pas MARQUÉ** (task-83), au rang qu'il occupe.
     *
     * Ce que le test tient est la **structure** : un rang, pas deux, et le drapeau posé sur lui.
     * C'est ce qui rend vraie la 355.12 — la cible du pas reste choisie à la finalisation, avec les
     * autres — et ce qui permet à une suspension, qui porte UN rang, de savoir où reprendre.
     */
    public function test_a_bare_you_may_compiles_into_one_marked_step(): void
    {
        $this->artifact('youmay', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [
                $this->action('draw', 1),
                ['kind' => 'optional', 'effect' => $this->action('draw', 2)],
            ],
        ])]);

        $effect = $this->compiler()->compile('youmay')->effect;

        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps, 'une enveloppe ne produit AUCUN rang à elle');
        self::assertFalse($effect->steps[0]->isOptional());
        self::assertTrue($effect->steps[1]->isOptional(), '383.3.a.3 — le pas porte la question');
    }

    /**
     * **Une enveloppe qui produit PLUSIEURS rangs est refusée**, et par sa structure : une
     * suspension porte UN rang (schéma 1.15), donc décliner ne saurait pas combien de pas sauter.
     */
    public function test_a_you_may_over_several_instructions_is_refused_by_name(): void
    {
        $this->artifact('youmayseq', [$this->spellEffect([
            'kind' => 'optional',
            'effect' => [
                'kind' => 'sequence',
                'steps' => [$this->action('draw', 1), $this->action('draw', 1)],
            ],
        ])]);

        $this->assertRefused('youmayseq', EffectCompilationRefusal::UnsupportedNode, 'optional:sequence:sequence');
    }

    /**
     * **Une enveloppe dont le pas s'arrête DÉJÀ est refusée** — un arrêt niché dans un arrêt n'a
     * nulle part où s'écrire, le plateau n'en portant qu'un.
     */
    public function test_a_you_may_over_a_step_that_already_suspends_is_refused_by_name(): void
    {
        $discard = $this->action('discard', 1);
        // 423.1.a — la forme que le corpus écrit : `Discard 1` désigne une carte de la main, donc
        // le pas s'arrête pour la demander.
        $discard['target'] = [
            'bindingId' => null,
            'determiner' => 'exactly',
            'quantity' => ['kind' => 'constant', 'amount' => 1],
            'filter' => [
                'cardTypeIds' => [], 'tags' => [], 'lacksTags' => [], 'controller' => null,
                'namedConditions' => [], 'lacksNamedConditions' => [], 'hasKeywordIds' => [],
                'excludes' => null,
            ],
            'zone' => null,
            'reference' => null,
        ];

        $this->artifact('youmaydiscard', [$this->spellEffect([
            'kind' => 'optional',
            'effect' => $discard,
        ])]);

        $this->assertRefused(
            'youmaydiscard',
            EffectCompilationRefusal::UnsupportedNode,
            'optional:discard:suspends',
        );
    }

    /**
     * **Ce qui ne compile PAS garde le nom de l'effet interne**, et depuis la task-83 la FAMILLE
     * de ce refus est celle de l'interne : un `play` refusé est un `unsupported_effect`, et non un
     * `unsupported_node` qui aurait nommé l'enveloppe.
     *
     * **Depuis la task-88 l'enveloppe PRÉFIXE le détail au lieu de le remplacer**
     * ({@see RiftboundEffectCompiler} `#le-detail-de-linterieur`) : un `play` dit désormais QUELLE
     * forme a bloqué, et un `optional:play` nu mélangeait douze cartes sous un mot.
     */
    public function test_a_you_may_over_an_uncompilable_effect_keeps_the_inner_name(): void
    {
        $this->artifact('youmayplay', [$this->spellEffect([
            'kind' => 'optional',
            'effect' => $this->action('play', null),
        ])]);

        $this->assertRefused(
            'youmayplay',
            EffectCompilationRefusal::UnsupportedEffect,
            'optional:play:from:unrecorded',
        );
    }

    /**
     * <a id="une-carte-change-de-zone"></a>
     * **124 / 355.9.a — « *return a spell from your trash to your hand* » est un `place_in_zone`.**
     *
     * L'aiguillage se lit sur la FORME et jamais sur le verbe ({@see PlacementShape}
     * `#deux-verbes-un-geste`) : un `fromZone` hors Board fait de ce `return` une carte DÉSIGNÉE
     * dans une zone (355.9.a) et non le *bounce* d'un objet du Board.
     */
    public function test_a_return_from_the_trash_is_a_placement_that_targets_in_that_zone(): void
    {
        $this->artifact('annie', [$this->spellEffect($this->placement('return', 'spell', 'trash', ['zoneId' => 'hand', 'owner' => ['role' => 'controller']]))]);

        $compilation = $this->compiler()->compile('annie');

        self::assertTrue($compilation->isExecutable, 'rule 124');
        self::assertNotNull($compilation->effect);

        $step = $compilation->effect->steps[0];
        $placement = $step->placement ?? self::fail('rule 124: the step carries a destination');
        self::assertSame(ExecutableEffect::PlaceInZone, $step->effect, 'rule 124');
        self::assertSame(PlacementDestination::Hand, $placement->destination, 'rule 108.7');
        self::assertFalse($placement->fromTopOfMainDeck);
        // 355.9.a — la zone balayée est le Trash, ce que la task-88 avait déjà écrit pour un `play`.
        $requirement = $step->requirement ?? self::fail('rule 355.9.a: the card is designated');
        self::assertSame(TargetZone::Trash, $requirement->zone, 'rule 355.9.a');
        self::assertSame(['spell'], $requirement->cardTypeIds);
        self::assertSame('place_in_zone:hand', $step->label());
    }

    /**
     * **355.9.a — « *put **a card** from your hand* » : la ZONE est la population.**
     *
     * `Altar of Memories` ne nomme aucune classification, et c'est ce que la carte imprime plutôt
     * qu'un trou de grammaire ({@see TargetRequirement} `#une-main-est-une-population`). Les
     * candidates restent MASQUÉES : la main est celle du choisisseur (108.7, 740.1.a).
     */
    public function test_a_placement_from_the_hand_is_bounded_by_its_zone_and_stays_private(): void
    {
        $node = $this->placement('place_in_zone', null, 'hand', ['zoneId' => 'trash', 'owner' => ['role' => 'controller']]);

        $this->artifact('altar', [$this->spellEffect($node)]);

        $compilation = $this->compiler()->compile('altar');

        self::assertTrue($compilation->isExecutable, 'rule 355.9.a');
        self::assertNotNull($compilation->effect);

        $requirement = $compilation->effect->steps[0]->requirement
            ?? self::fail('rule 355.9.a: the step designates a card');
        self::assertSame(TargetZone::Hand, $requirement->zone);
        self::assertSame([], $requirement->cardTypeIds, 'rule 355.9.a');
        self::assertTrue($requirement->hidesItsCandidates(), 'rule 108.7');
    }

    /**
     * **355.3 / 108.2 — « *on the top or bottom* » compile DEUX modes, et un seul à la fois.**
     *
     * Le rang 0 est le DESSUS ({@see PlacementShape} `#le-dessus-ou-le-dessous-est-un-mode`), et
     * les labels portent la destination : deux options étiquetées `place_in_zone` seraient un choix
     * dont rien ne dirait ce qu'il tranche.
     */
    public function test_the_top_or_bottom_of_the_main_deck_is_a_modal_choice(): void
    {
        $node = $this->placement('place_in_zone', null, 'hand', [
            'zoneId' => 'main_deck',
            'owner' => ['role' => 'controller'],
            'position' => PlacementShape::BOTH_ENDS,
        ]);

        $this->artifact('memories', [$this->spellEffect($node)]);

        $open = $this->compiler()->compile('memories');

        self::assertTrue($open->isExecutable, 'rule 355.3');
        self::assertNull($open->effect, 'rule 355.3: nothing resolves before the mode is chosen');
        self::assertSame(
            [['place_in_zone:deck_top'], ['place_in_zone:deck_bottom']],
            $open->mode?->modes,
            'rule 108.2',
        );

        foreach ([0 => PlacementDestination::DeckTop, 1 => PlacementDestination::DeckBottom] as $rank => $expected) {
            $chosen = $this->compiler()->compile('memories', ['mode:0' => $rank]);

            self::assertNull($chosen->mode, 'rule 355.15');
            $branch = $chosen->effect ?? self::fail('rule 355.3: a chosen mode compiles');
            self::assertSame($expected, $branch->steps[0]->placement?->destination);
        }
    }

    /**
     * **127.1 / 412.1 — « *Its **owner** places it* » lit le propriétaire d'un objet LIÉ.**
     *
     * Le MÊME lecteur que « *Its owner channels* » (task-107) : ce qui change est la liste des
     * effets qui acceptent d'être accomplis par un autre, pas la façon de le dire.
     */
    public function test_a_placement_can_be_performed_by_the_owner_of_a_bound_target(): void
    {
        $choose = [
            'kind' => 'choose',
            'target' => [
                'bindingId' => 'binding_1',
                'determiner' => 'a',
                'quantity' => null,
                'filter' => ['cardTypeIds' => ['unit'], 'controller' => 'enemy'],
                'zone' => null,
                'reference' => null,
            ],
        ];

        $place = array_merge($this->action('place_in_zone', null), [
            'target' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1'],
            ],
            'source' => ['role' => 'owner_of_binding', 'targetBindingId' => 'binding_1'],
            'toZone' => [
                'zoneId' => 'main_deck',
                'owner' => ['role' => 'owner_of_binding', 'targetBindingId' => 'binding_1'],
                'position' => 'top',
            ],
        ]);

        $this->artifact('verdict', [$this->spellEffect(['kind' => 'sequence', 'steps' => [$choose, $place]])]);

        $compilation = $this->compiler()->compile('verdict');

        self::assertTrue($compilation->isExecutable, 'rule 412.1');
        $effect = $compilation->effect ?? self::fail('verdict should compile');
        $step = $effect->steps[1];
        self::assertSame(0, $step->ownerOfStep, 'rule 127.1');
        self::assertSame(0, $step->boundToStep, 'rule 359.3.e.14');
        self::assertSame(PlacementDestination::DeckTop, $step->placement?->destination);
    }

    /**
     * **425.1.a.2 — « *Otherwise, put **it** in your trash* » redit la carte RÉVÉLÉE.**
     *
     * Le TROISIÈME geste du corpus sur cette clause après `draw` et `recycle` (task-127) : le pas
     * ne porte ni cible ni nombre, et l'exécution relit le dessus du Main Deck.
     */
    public function test_a_placement_can_redescribe_the_revealed_card(): void
    {
        $place = array_merge($this->action('place_in_zone', null), [
            'target' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'target_binding', 'targetBindingId' => 'reveal_target_1'],
            ],
            'toZone' => ['zoneId' => 'trash', 'owner' => ['role' => 'controller']],
        ]);

        $this->artifact('pakaa', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [$this->revealAction(1), $place],
        ])]);

        $compilation = $this->compiler()->compile('pakaa');

        self::assertTrue($compilation->isExecutable, 'rule 425.1.a.2');
        $effect = $compilation->effect ?? self::fail('pakaa should compile');
        $step = $effect->steps[1];
        self::assertTrue($step->placement?->fromTopOfMainDeck, 'rule 425.1.a.2');
        self::assertNull($step->requirement);
        self::assertNull($step->boundToStep);
        // 414.1 — UNE carte, celle du dessus : le nombre est la règle et non la carte.
        self::assertSame(1, $step->amount, 'rule 425.1.a.2');
        self::assertSame('place_in_zone:trash', $step->label());
    }

    /**
     * **Ce qui reste refusé porte son nom** — les cinq formes que la task-129 n'écrit pas.
     */
    public function test_a_placement_refuses_every_other_shape_by_name(): void
    {
        // 425.4.a — « *Put 1 into your hand* » ne désigne RIEN : rien ne dit que la carte vient du
        // lot que le `predict` a fait regarder (`PlacementShape::read()`).
        $pool = array_merge($this->action('place_in_zone', 1), [
            'toZone' => ['zoneId' => 'hand', 'owner' => ['role' => 'controller']],
        ]);
        $this->artifact('stacked', [$this->spellEffect($pool)]);
        $this->assertRefused('stacked', EffectCompilationRefusal::UnsupportedEffect, 'place_in_zone:pool_selection');

        // 108 — une zone d'arrivée que le vocabulaire fermé ne porte pas.
        $this->artifact('banished', [$this->spellEffect(
            $this->placement('place_in_zone', 'unit', null, ['zoneId' => 'banishment', 'owner' => ['role' => 'controller']]),
        )]);
        $this->assertRefused('banished', EffectCompilationRefusal::UnsupportedEffect, 'place_in_zone:to:banishment');

        // 108.2 — un Main Deck sans bout nommé ne dit pas où la carte va.
        $this->artifact('nowhere', [$this->spellEffect(
            $this->placement('place_in_zone', 'unit', null, ['zoneId' => 'main_deck', 'owner' => ['role' => 'controller']]),
        )]);
        $this->assertRefused('nowhere', EffectCompilationRefusal::UnsupportedEffect, 'place_in_zone:to:main_deck:position:none');

        // 740.1.a — une zone d'origine dont le propriétaire n'est ni le contrôleur ni celui d'un
        // objet lié. « *from trashes* » (`Shadows of the Past`) est lue depuis la task-198 (108.2.a,
        // `PlacementShape` `#tous-les-trashes`) ; une MAIN sans propriétaire garde le refus.
        $this->artifact('shadows', [$this->spellEffect(array_merge(
            $this->placement('return', 'unit', 'hand', ['zoneId' => 'hand', 'owner' => ['role' => 'controller']]),
            ['fromZone' => ['zoneId' => 'hand', 'owner' => null]],
        ))]);
        $this->assertRefused('shadows', EffectCompilationRefusal::UnsupportedEffect, 'return:from:hand:owner:none');

        // 355.3 — deux « top or bottom » sur un même effet : rien ne dirait si les deux cartes vont
        // au même bout, et un mode tranche l'effet ENTIER.
        $both = $this->placement('place_in_zone', 'unit', null, [
            'zoneId' => 'main_deck',
            'owner' => ['role' => 'controller'],
            'position' => PlacementShape::BOTH_ENDS,
        ]);
        $this->artifact('twice', [$this->spellEffect(['kind' => 'sequence', 'steps' => [$both, $both]])]);
        $this->assertRefused('twice', EffectCompilationRefusal::UnsupportedEffect, 'place_in_zone:position:several');
    }

    /**
     * Un nœud de changement de zone, avec sa classification, son origine et sa destination.
     *
     * @param array<string, mixed> $toZone
     *
     * @return array<string, mixed>
     */
    private function placement(string $effectId, ?string $cardTypeId, ?string $fromZoneId, array $toZone): array
    {
        return array_merge($this->action($effectId, null), [
            'target' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => ['cardTypeIds' => $cardTypeId === null ? [] : [$cardTypeId]],
                'zone' => null,
                'reference' => null,
            ],
            'fromZone' => $fromZoneId === null ? null : ['zoneId' => $fromZoneId, 'owner' => ['role' => 'controller']],
            'toZone' => $toZone,
        ]);
    }

    /**
     * **189 — « *Take control of it and recall it* » compile en deux pas** (`Possession`, task-130),
     * et le second vise le MÊME objet par la liaison de l'étape 2 (355.15).
     */
    public function test_taking_control_then_recalling_compiles_two_bound_steps(): void
    {
        $choose = ['kind' => 'choose', 'target' => [
            'bindingId' => 'b1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['unit'], 'controller' => 'enemy'],
            'zone' => ['zoneId' => 'battlefield', 'owner' => null, 'location' => null],
            'reference' => null,
        ]];

        $this->artifact('possession', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [$choose, $this->boundAction('gain_control', 'b1'), $this->boundAction('recall', 'b1')],
        ])]);

        $compilation = $this->compiler()->compile('possession');

        self::assertTrue($compilation->isExecutable, 'rules 189 et 457');
        self::assertNotNull($compilation->effect);

        $steps = $compilation->effect->steps;
        self::assertCount(3, $steps);
        self::assertSame(ExecutableEffect::GainControl, $steps[1]->effect);
        self::assertSame(0, $steps[1]->boundToStep, '355.15 — l\'objet désigné au rang 0');
        self::assertSame(ExecutableEffect::Recall, $steps[2]->effect);
        self::assertSame(0, $steps[2]->boundToStep, '457 — le même objet');
    }

    /**
     * **355.9.a.2 / 191.3 — gagner le contrôle d'un SORT est écrit depuis la task-162** (`Mystic
     * Reversal`), et la cible est cherchée sur la Chain ; une CAPACITÉ (191.5.b) et la perte de
     * contrôle d'un sort gardent leur refus ({@see RiftboundEffectCompiler} `#le-controle-dun-item-de-chain`).
     */
    public function test_gaining_control_of_a_spell_targets_the_chain_and_an_ability_is_refused(): void
    {
        $node = $this->action('gain_control', null);
        $node['target'] = [
            'bindingId' => 'b1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['spell']],
            'zone' => null,
            'reference' => null,
        ];

        $this->artifact('reversal', [$this->spellEffect($node)]);
        $compiled = $this->compiler()->compile('reversal');
        self::assertTrue($compiled->isExecutable, (string) $compiled->detail);
        self::assertTrue($compiled->effect?->steps[0]->requirement?->onChain);

        $node['target']['filter']['cardTypeIds'] = ['ability'];
        $this->artifact('usurp', [$this->spellEffect($node)]);

        $this->assertRefused('usurp', EffectCompilationRefusal::UnsupportedEffect, 'gain_control:on_chain');
    }

    /**
     * **359.3.e.14 — « *Lose control of **that unit*** » REDIT la liaison**, et la clause qui la
     * redit ne dit rien de plus ({@see RiftboundEffectCompiler} `#redit-lobjet-lie`).
     */
    public function test_losing_control_reads_a_clause_that_redescribes_its_binding(): void
    {
        $choose = ['kind' => 'choose', 'target' => [
            'bindingId' => 'b1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['unit'], 'controller' => 'enemy'],
            'zone' => null,
            'reference' => null,
        ]];

        $lose = $this->boundAction('lose_control', 'b1');
        $lose['target']['determiner'] = 'a';
        $lose['target']['filter'] = ['cardTypeIds' => ['unit']];

        $this->artifact('takeover', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [$choose, $lose],
        ])]);

        $compilation = $this->compiler()->compile('takeover');

        self::assertTrue($compilation->isExecutable, 'rule 189');
        self::assertNotNull($compilation->effect);
        self::assertSame(0, $compilation->effect->steps[1]->boundToStep, '355.15');
    }

    /**
     * **La redescription n'a pas le droit de RESSERRER** : une clause qui dit plus que la liaison
     * poserait un filtre sur un objet déjà figé (355.15), donc personne ne le vérifierait
     * ({@see RiftboundEffectCompiler} `#jamais-plus-que-la-liaison`).
     */
    public function test_a_redescription_that_narrows_its_binding_is_refused(): void
    {
        $choose = ['kind' => 'choose', 'target' => [
            'bindingId' => 'b1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['unit']],
            'zone' => null,
            'reference' => null,
        ]];

        $lose = $this->boundAction('lose_control', 'b1');
        $lose['target']['determiner'] = 'a';
        $lose['target']['filter'] = ['cardTypeIds' => ['gear']];

        $this->artifact('narrow', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => [$choose, $lose],
        ])]);

        $this->assertRefused('narrow', EffectCompilationRefusal::TargetingEffect, 'lose_control:redescribes:narrows');
    }

    /**
     * **391.2 — une liaison écrite dans l'effet EXTÉRIEUR est refusée par son nom**
     * (`Hostile Takeover`, sfd-202-221) : une capacité retardée se recompile seule, donc ses
     * `bindings` partent vides ({@see RiftboundEffectCompiler} `#la-liaison-vit-dehors`).
     */
    public function test_a_binding_written_outside_this_effect_is_refused_by_its_name(): void
    {
        $lose = $this->boundAction('lose_control', 'outer');
        $lose['target']['determiner'] = 'a';
        $lose['target']['filter'] = ['cardTypeIds' => ['unit']];

        $this->artifact('outerbind', [$this->spellEffect($lose)]);

        $this->assertRefused('outerbind', EffectCompilationRefusal::UnsupportedField, 'lose_control:binding:outer');
    }

    /**
     * @return array<string, mixed>
     */
    private function boundAction(string $effectId, string $binding): array
    {
        $node = $this->action($effectId, null);
        $node['target'] = [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => $binding],
        ];

        return $node;
    }

    private function assertRefused(string $cardId, EffectCompilationRefusal $refusal, string $detail): void
    {
        $compilation = $this->compiler()->compile($cardId);

        self::assertFalse($compilation->isExecutable, $cardId);
        self::assertNull($compilation->effect);
        self::assertSame($refusal, $compilation->refusal, $cardId);
        self::assertSame($detail, $compilation->detail, $cardId);
    }

    private function compiler(): RiftboundEffectCompiler
    {
        return new RiftboundEffectCompiler(new RiftboundCardAstReader($this->dir), new AmbushPermission(), new LayersResolver(new DeclaredCharacteristics()), new RiftboundTokenIdentity(__DIR__ . '/../../../../../src/Plugin/Riftbound/Resources/Cards/cards.normalized.json'), new DeclaredCharacteristics());
    }

    /**
     * @param list<array<string, mixed>> $abilities
     */
    private function artifact(string $cardId, array $abilities): void
    {
        file_put_contents(
            $this->dir . '/' . $cardId . '.json',
            (string) json_encode(['schemaVersion' => '2.149', 'cardId' => $cardId, 'abilities' => $abilities]),
        );
    }

    /**
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function spellEffect(array $effect): array
    {
        return [
            'kind' => 'spell_effect',
            'permissiveKeywordIds' => [],
            'effect' => $effect,
            'additionalCost' => null,
        ];
    }

    /**
     * 377.1 — un coût, un « : », un effet. La forme que l'artefact écrit pour une capacité activée.
     *
     * @param list<array<string, mixed>> $costs
     * @param array<string, mixed>       $effect
     *
     * @return array<string, mixed>
     */
    private function activated(array $costs, array $effect): array
    {
        return [
            'kind' => 'activated',
            'costs' => $costs,
            'costModifiers' => [],
            'permissiveKeywordIds' => [],
            'effect' => $effect,
            'useRestriction' => null,
        ];
    }

    /**
     * 355.15 / 415.5 — la cible qui désigne **l'objet dont on lit le texte** (`ActivationCost`
     * `#self`).
     *
     * @return array<string, mixed>
     */
    private static function selfTarget(): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
        ];
    }

    /**
     * Une cible qui désigne **autre chose que la source** — donc une question que l'étape 4 ne sait
     * pas poser (`RiftboundEffectCompiler` `#cout-non-standard`).
     *
     * @return array<string, mixed>
     */
    private static function filteredTarget(): array
    {
        return [
            'bindingId' => null,
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => ['unit']],
            'zone' => null,
        ];
    }

    /**
     * 404.1.a — **un nœud par symbole**, avec son domaine : c'est ce qui rend le coût d'une capacité
     * plus précis que celui d'une carte (`RiftboundActivation` `#le-cout-est-lu-du-texte`).
     *
     * @return array<string, mixed>
     */
    private function resourceCost(string $resource, int $amount, ?string $domain = null): array
    {
        return [
            'kind' => 'resource',
            'resource' => $resource,
            'amount' => $amount,
            'domain' => $domain,
        ];
    }

    /**
     * Un déclenchement **sans** `subject` — la forme d'un artefact antérieur au schéma 2.150.
     *
     * Elle reste la forme par défaut des tests qui éprouvent les autres contrôles (événement, rôle,
     * filtres, condition), tous posés **avant** celui du sujet : ils continuent donc de mesurer ce
     * qu'ils annoncent. Un déclenchement complet s'écrit avec `triggeredOn()`.
     *
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function triggered(string $event, array $effect): array
    {
        return [
            'kind' => 'triggered',
            'permissiveKeywordIds' => [],
            'trigger' => [
                'events' => [$event],
                'logic' => null,
                'reference' => ['role' => 'controller'],
                'filters' => [],
            ],
            'condition' => null,
            'effect' => $effect,
        ];
    }

    /**
     * Un déclenchement de la forme que le corpus écrit **depuis le schéma 2.150** : avec son sujet.
     *
     * @param array<string, mixed> $subject
     * @param array<string, mixed> $effect
     *
     * @return array<string, mixed>
     */
    private function triggeredOn(string $event, array $subject, array $effect): array
    {
        $ability = $this->triggered($event, $effect);
        $ability['trigger']['subject'] = $subject;

        return $ability;
    }

    /**
     * Le sujet filtré tel que `TriggerSubject::filtered()` l'écrit — un `TargetNode` complet, parce
     * que le compilateur contrôle aussi ce qui doit y être **nul**.
     *
     * @param list<string>       $cardTypeIds
     * @param array<string, int> $statFloors  `stat => seuil`, comparés en `>=` sur le coût imprimé
     *
     * @return array<string, mixed>
     */
    private function filteredSubject(array $cardTypeIds, array $statFloors): array
    {
        $comparisons = [];
        foreach ($statFloors as $stat => $floor) {
            $comparisons[] = [
                'kind' => 'comparison',
                'operator' => 'greater_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref',
                    'stat' => $stat,
                    'of' => ['determiner' => 'self', 'filter' => [], 'reference' => ['role' => 'filtered_object']],
                    'aggregation' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => $floor],
            ];
        }

        return [
            'object' => 'filtered',
            'filter' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'zone' => null,
                'reference' => null,
                'filter' => [
                    'cardTypeIds' => $cardTypeIds,
                    'tags' => [],
                    'lacksTags' => [],
                    'controller' => null,
                    'namedConditions' => [],
                    'lacksNamedConditions' => [],
                    'hasKeywordIds' => [],
                    'excludes' => null,
                    'statComparisons' => $comparisons,
                    'hasNamedTag' => null,
                ],
            ],
            'location' => 'any',
        ];
    }

    /**
     * Le même nœud `action`, muni d'une cible de la forme que la task-16 compile (355.9).
     *
     * @param array<string, mixed> $action
     *
     * @return array<string, mixed>
     */
    private function targeting(array $action, ?string $controller = null, ?string $zoneId = null): array
    {
        $target = $this->targetNode();
        $target['filter']['controller'] = $controller;
        $target['zone'] = $zoneId === null ? null : ['zoneId' => $zoneId, 'owner' => null, 'location' => null];

        return array_merge($action, ['target' => $target]);
    }

    /**
     * Un `TargetNode` complet et **supporté** — « a unit », sans restriction.
     *
     * Complet parce que le compilateur contrôle aussi ce qui doit y être nul : un nœud partiel
     * passerait des contrôles que le corpus, lui, doit franchir.
     *
     * @return array<string, mixed>
     */
    /**
     * **740.2.a — la forme `alone` compile, et c'est celle d'`En Garde`.**
     *
     * <a id="alone-compile"></a>
     * L'artefact est reproduit dans sa forme réelle (task-27) : un `modifier` qui pose la liaison
     * `binding_1`, puis un `conditional` dont la condition **et** la branche la citent. Les deux pas
     * sortent dans l'ordre du texte (359.3.d), le second ne demande **aucune** cible neuve — c'est
     * la 359.3.e.14 —, et la condition sait de quel rang elle parle.
     */
    public function test_the_alone_condition_compiles_and_links_to_the_first_step(): void
    {
        $this->artifact('alone', [$this->spellEffect($this->enGardeShape())]);

        $effect = $this->compiler()->compile('alone')->effect;

        self::assertNotNull($effect);
        self::assertCount(2, $effect->steps);

        // 355.8 — une seule question, celle du premier pas. Le second est LIÉ, pas ciblé.
        self::assertSame([0], array_keys($effect->targetRequirements()));

        $conditional = $effect->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertSame('conditional:alone', $conditional->label());
        self::assertSame('740.2.a', $conditional->condition->rule());
        self::assertSame(0, $conditional->subjectStep, '359.3.e.14 — le sujet est la cible du rang 0');
        self::assertSame([], $conditional->else);
        self::assertSame(0, $conditional->then[0]->boundToStep, '359.3.e.14 — et la branche aussi');
    }

    /**
     * **Les formes de condition que le corpus écrit et que rien n'évalue — un refus par NOM, et ce
     * test est DATÉ.**
     *
     * <a id="conditional-par-forme"></a>
     * Le nœud `conditional` était refusé en bloc, ce qui comptait 32 cartes sans jamais dire quel
     * travail les rouvrirait. Chaque ligne ci-dessous est une forme réelle du corpus, mesurée le
     * 2026-08-26, avec ce qu'elle demanderait :
     *
     * | Forme | Cartes | Ce qu'elle demanderait |
     * |---|---|---|
     * | `existence` autre qu'`alone` | 18 | les autres comptes de la 740.1.a — « *another* », « *a unit* », une zone |
     * | `replaces_previous` | 6 | la 158.2 — défaire un pas déjà exécuté |
     * | `comparison` | 2 | une lecture de statistique pendant la résolution |
     * | `named:is_mighty` | 1 | 708 — le résolveur, qui répond déjà |
     * | `event_occurred:*` | 2 | un fait du tour que le plateau ne stocke pas |
     * | `logical` / `within_range` | 2 | une composition de prédicats |
     *
     * Le jour où l'une s'ouvre, la ligne correspondante rougit ici.
     *
     * <a id="trois-lignes-ont-rougi"></a>
     * **⚠️ ET TROIS LIGNES ONT ROUGI LE 2026-09-06 (task-84), ce qui était leur rôle** :
     * `existence` sait compter (355.9), `comparison` sait lire deux statistiques (108.7, 142.4.b),
     * `logical` **compose** (`AllOf` / `AnyOf`) et `within_range` lit les points contre le Victory
     * Score (471.1). Ce qui reste refusé sous ces noms est ce que chacun ne sait **toujours** pas
     * faire, et le détail le dit maintenant en entier — `comparison:resource_spent`,
     * `comparison:stat:might:target_binding`, `logical:empty`. Le tableau ci-dessus est daté du
     * 2026-08-26 et n'est pas réécrit : c'est un relevé, pas une doctrine.
     *
     * @param array<string, mixed> $condition
     */
    #[DataProvider('unevaluableConditions')]
    public function test_a_condition_this_engine_cannot_evaluate_is_refused_by_its_form(
        array $condition,
        string $detail,
    ): void {
        $shape = $this->enGardeShape();
        $shape['steps'][1]['condition'] = $condition;

        $this->artifact('cond-' . md5($detail), [$this->spellEffect($shape)]);

        $this->assertRefused('cond-' . md5($detail), EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * **⚠️ LES DEUX FAITS NUMÉRIQUES SONT LUS DEPUIS LA TASK-98**, et ce qui reste ici est ce que
     * leur lecteur refuse **par son nom** — ce qui était le rôle de ce test.
     *
     * Le ⚖️ n°2 de la task-84 les mettait tous deux hors périmètre sous un `conditional:comparison`
     * muet ; `EmittedEvent` porte maintenant une charge utile (schéma 1.42), donc « *if you spent
     * [4] or more* » et « *if you assigned 3 or more excess damage* » compilent. Ce que ces lignes
     * tiennent est la **forme** : une portée que rien ne mesure (`scope: this_turn`, un cumul sans
     * occupant exécutable) et une population d'assignation que la 467.2.c ne redit pas
     * ({@see ComparisonConditionShape} `#la-portee`, `#a-des-unites-ennemies`) — et depuis la
     * task-131 c'est l'**ACTIVITÉ** du cumul, non plus la portée : `scope: this_turn` est lu, un
     * `activityCardTypeIds: null` ne l'est pas.
     *
     * @param array<string, mixed> $condition
     */
    #[DataProvider('conditionsOutOfScope')]
    public function test_a_numeric_fact_of_an_event_is_refused_by_its_own_name(
        array $condition,
        string $detail,
    ): void {
        $shape = $this->enGardeShape();
        $shape['steps'][1]['condition'] = $condition;

        $this->artifact('out-' . md5($detail), [$this->spellEffect($shape)]);

        $this->assertRefused('out-' . md5($detail), EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function conditionsOutOfScope(): iterable
    {
        // ⚠️ **Le CUMUL sur le tour est LU depuis la task-131** ({@see ResourceSpentThisTurn}) :
        // ce que cette ligne tient est ce qu'il refuse encore, l'ACTIVITÉ. Seul le cri d'un SORT
        // porte l'Energy payée (420.4.a), donc un `activityCardTypeIds: null` compterait tout ce
        // qui a été payé, permanents compris, et la somme du registre répondrait **moins** que la
        // carte sans que rien ne le dise — `Sivir, Mercenary` est dans ce cas et reste refusée.
        yield 'l’Energy dépensée sur tout le TOUR, toutes activités confondues' => [
            [
                'kind' => 'comparison',
                'operator' => 'greater_than_or_equal',
                'left' => [
                    'kind' => 'resource_spent',
                    'resource' => 'energy',
                    'domain' => null,
                    'of' => ['role' => 'controller'],
                    'scope' => 'this_turn',
                    'activityCardTypeIds' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => 4],
            ],
            'conditional:comparison:resource_spent:this_turn:activity:any',
        ];
        // 467.2.c fait assigner « *among the OTHER's Units* » : une population qui ne redit PAS
        // cette phrase demanderait une assignation ventilée par cible, que rien ne porte.
        yield 'les dégâts en excès assignés à une population que la 467.2.c ne redit pas' => [
            [
                'kind' => 'comparison',
                'operator' => 'greater_than_or_equal',
                'left' => [
                    'kind' => 'excess_damage_assigned',
                    'by' => ['role' => 'controller'],
                    'to' => [
                        'determiner' => 'a',
                        'filter' => ['cardTypeIds' => ['unit'], 'controller' => 'enemy'],
                        'zone' => null,
                    ],
                ],
                'right' => ['kind' => 'constant', 'amount' => 3],
            ],
            'conditional:comparison:excess_damage_assigned:to',
        ];
        // `lastObservedMight` ne peut PAS y répondre : il est remis à `null` au changement de zone
        // (124.1 / 709), c'est-à-dire sur la transition même que ces nœuds lisent
        // (`ComparisonConditionShape` `#le-look-back-na-pas-de-memoire`).
        yield 'la Might qu’un objet AVAIT' => [
            [
                'kind' => 'comparison',
                'operator' => 'less_than_or_equal',
                'left' => [
                    'kind' => 'stat_ref',
                    'stat' => 'might',
                    'of' => ['determiner' => 'self', 'reference' => ['role' => 'target_binding']],
                    'aggregation' => null,
                ],
                'right' => ['kind' => 'constant', 'amount' => 3],
            ],
            'conditional:comparison:stat:might:target_binding',
        ];
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function unevaluableConditions(): iterable
    {
        yield '708 — « is Mighty », que le résolveur saurait pourtant dire' => [
            ['kind' => 'named', 'conditionId' => 'is_mighty'],
            'conditional:named:is_mighty',
        ];
        // **442.2 — « is Empowered » EST LUE depuis la task-118**, par le dictionnaire que
        // `TargetState` tient déjà ({@see \App\Plugin\Riftbound\Service\GameSetup\
        // SourceConditionShape} `#letat-est-le-quatrieme`). Ce qui la refuse ici n'est plus son NOM
        // mais sa PORTÉE : la 359.3.f.1 demande « *I* », et un nœud qui ne le dit pas poserait la
        // question sur un objet que ce lecteur ne sait pas nommer.
        yield '442.2 — « is Empowered » sans portée : le nom est lu, le sujet non' => [
            ['kind' => 'named', 'conditionId' => 'is_empowered'],
            'conditional:subject',
        ];
        yield 'une comparaison de statistique' => [
            ['kind' => 'comparison', 'operator' => 'greater_than_or_equal'],
            'conditional:comparison',
        ];
        yield 'un fait du tour que le plateau ne stocke pas' => [
            ['kind' => 'event_occurred', 'eventId' => 'card_played'],
            'conditional:event_occurred:card_played',
        ];
        // Task-84 : une composition SE LIT désormais (`AllOf` / `AnyOf`), donc ce qui reste refusé
        // est la forme VIDE — une conjonction sans membre serait vraie pour toujours, une
        // disjonction fausse pour toujours, et les deux sont des conditions qui n'en sont pas.
        yield 'une composition sans membre' => [['kind' => 'logical'], 'conditional:logical:empty'];
        yield 'une composition dont l’opérateur n’est ni « et » ni « ou »' => [
            ['kind' => 'logical', 'op' => 'xor', 'conditions' => []],
            'conditional:logical:empty',
        ];
        yield 'une existence qui n’est pas la 740.2.a' => [
            ['kind' => 'existence', 'negated' => false],
            'conditional:existence:shape',
        ];
    }

    /**
     * <a id="instead-fusionne"></a>
     * **359.3.e / 359.3.f.4 — une branche qui REMPLACE le pas d'avant le FUSIONNE** (task-116).
     *
     * « *X. If <cond>, X' **instead**.* » : la branche ne s'ajoute pas, elle remplace le NOMBRE.
     * Le pas reste **un**, et son montant devient la recette que la 359.3.f.4 fait lire « *on
     * execution* » ({@see \App\Plugin\Riftbound\Game\Effect\DerivedAmount}
     * `#le-instead-nest-pas-un-replacement`).
     *
     * Ce que la fusion fait sur les sept cartes du corpus est éprouvé chez
     * {@see RiftboundConditionalAmountTest} ; ce fichier tient ce qu'elle REFUSE.
     */
    public function test_a_branch_that_replaces_the_previous_step_is_fused_into_it(): void
    {
        $this->artifact('instead', [$this->spellEffect($this->insteadShape())]);

        $compilation = $this->compiler()->compile('instead');

        self::assertTrue($compilation->isExecutable, (string) $compilation->detail);
        self::assertNotNull($compilation->effect);
        self::assertCount(1, $compilation->effect->steps, '359.3.e — un « instead » ne fait pas un pas de plus');

        $derived = $compilation->effect->steps[0]->derivedAmount;
        self::assertNotNull($derived);
        self::assertSame(4, $derived->ifTrue);
        self::assertSame(2, $derived->ifFalse);
        self::assertTrue($derived->readsSource, '359.3.f.1 — « *this* » est la source');
    }

    /**
     * **`#tout-doit-coincider` — tout écart entre la branche et le pas qu'elle remplace est refusé
     * par son nom.**
     *
     * Ce qui est vérifié n'est pas « la branche ressemble » mais « la branche est le **même** pas à
     * un nombre près » : une branche qui ferait autre chose n'est pas un montant de rechange, et
     * l'accepter exécuterait une instruction que la carte n'écrit pas.
     *
     * @param callable(array<string, mixed>): array<string, mixed> $mutate ce qu'on change au nœud
     *                                                                      `conditional`
     */
    #[DataProvider('insteadRefusals')]
    public function test_a_replacing_branch_is_refused_when_it_is_not_just_another_number(
        callable $mutate,
        string $detail,
    ): void {
        $shape = $this->insteadShape();
        $shape = $mutate($shape);

        $this->artifact('instead-ko', [$this->spellEffect($shape)]);

        $this->assertRefused('instead-ko', EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * @return iterable<string, array{callable(array<string, mixed>): array<string, mixed>, string}>
     */
    public static function insteadRefusals(): iterable
    {
        yield 'un « instead » sans instruction devant' => [
            static function (array $shape): array {
                $shape['steps'] = [$shape['steps'][1]];

                return $shape;
            },
            'conditional:replaces_previous:no_previous',
        ];

        yield 'un `else`, qui décrirait un TROISIÈME nombre' => [
            static function (array $shape): array {
                $shape['steps'][1]['else'] = $shape['steps'][1]['then'];

                return $shape;
            },
            'conditional:replaces_previous:else',
        ];

        yield 'une branche à plusieurs instructions' => [
            static function (array $shape): array {
                $shape['steps'][1]['then'] = [
                    'kind' => 'sequence',
                    'steps' => [$shape['steps'][1]['then'], $shape['steps'][1]['then']],
                ];

                return $shape;
            },
            'conditional:replaces_previous:then:sequence',
        ];

        yield 'une branche qui fait AUTRE chose' => [
            static function (array $shape): array {
                $shape['steps'][1]['then'] = [
                    'kind' => 'modifier',
                    'layer' => 'arithmetic',
                    'operation' => 'decrease',
                    'attribute' => 'might',
                    'amount' => ['kind' => 'constant', 'amount' => 4],
                    'duration' => ['kind' => 'this_turn', 'condition' => null],
                    'grantedKeywordId' => null,
                    'target' => $shape['steps'][1]['then']['target'],
                ];

                return $shape;
            },
            'conditional:replaces_previous:then:differs',
        ];

        yield 'une branche qui demande une cible NEUVE' => [
            static function (array $shape): array {
                $shape['steps'][1]['then']['target'] = [
                    'bindingId' => null,
                    'determiner' => 'self',
                    'quantity' => null,
                    'filter' => [],
                    'zone' => null,
                    'reference' => ['role' => 'self'],
                ];

                return $shape;
            },
            'conditional:replaces_previous:then:target',
        ];

        yield 'une branche identique, sans aucun nombre à remplacer' => [
            static function (array $shape): array {
                $target = $shape['steps'][0]['target'];
                $bound = $shape['steps'][1]['then']['target'];

                $shape['steps'][0] = self::stunNode($target);
                $shape['steps'][1]['then'] = self::stunNode($bound);

                return $shape;
            },
            'conditional:replaces_previous:amount',
        ];

        yield 'une condition que le dictionnaire ne connaît pas' => [
            static function (array $shape): array {
                $shape['steps'][1]['condition']['conditionId'] = 'is_wearing_a_hat';

                return $shape;
            },
            'conditional:replaces_previous:named:is_wearing_a_hat',
        ];

        yield 'une portée que ce lecteur ne sait pas nommer' => [
            static function (array $shape): array {
                $shape['steps'][1]['condition']['of']['reference'] = ['role' => 'all_opponents'];

                return $shape;
            },
            'conditional:replaces_previous:named:is_empowered:subject',
        ];

        yield 'une liaison que l’aplatissement n’a pas vue passer' => [
            static function (array $shape): array {
                $shape['steps'][1]['condition']['of']['reference'] = [
                    'role' => 'target_binding',
                    'targetBindingId' => 'binding_inconnu',
                ];

                return $shape;
            },
            'conditional:replaces_previous:named:is_empowered:binding',
        ];

        yield 'une grammaire de condition que ce chemin n’ouvre pas' => [
            static function (array $shape): array {
                $shape['steps'][1]['condition'] = ['kind' => 'comparison'];

                return $shape;
            },
            'conditional:replaces_previous:comparison',
        ];
    }

    /**
     * **359.3.e.13 / 808.1.d.3 — un *look-back* refuse une condition qui parle d'un OBJET, et
     * seulement celle-là** (`RiftboundEffectCompiler` `#look-back-porte-sur-un-objet`).
     *
     * La 124.1 a effacé ce que l'objet portait quand un Deathknell part, donc « *if THIS is
     * [Empowered]* » ne se lit plus ; une condition qui n'interroge aucun objet, elle, est aussi
     * vraie après la mort qu'avant — c'est ce qui fait entrer `LeBlanc, Fragmented`.
     */
    public function test_a_replacing_condition_about_an_object_is_refused_under_a_look_back(): void
    {
        $shape = $this->insteadShape();

        $this->artifact('instead-deathknell', [$this->triggeredOn(
            'permanent_killed',
            ['object' => 'self', 'filter' => null, 'location' => 'any', 'direction' => null, 'restrictions' => []],
            $shape,
        )]);

        $this->assertRefused(
            'instead-deathknell',
            EffectCompilationRefusal::UnsupportedNode,
            'conditional:replaces_previous:look_back:is_empowered',
        );
    }

    /**
     * Un `stun` (424) sur la cible donnée — une instruction SANS nombre, pour le seul refus que
     * seule une telle instruction produit.
     *
     * @param array<string, mixed> $target
     *
     * @return array<string, mixed>
     */
    private static function stunNode(array $target): array
    {
        return [
            'kind' => 'action',
            'effectId' => 'stun',
            'amount' => null,
            'target' => $target,
            'source' => null,
            'fromZone' => null,
            'toZone' => null,
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => null,
            'ignoresCost' => null,
            'costReduction' => null,
        ];
    }

    /**
     * La forme d'un « *instead* » : une instruction, puis un `conditional` qui la redit avec un
     * autre nombre — `Tools of Empire` réduit à ce qu'il a d'essentiel.
     *
     * @return array<string, mixed>
     */
    private function insteadShape(): array
    {
        $bound = [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1'],
        ];

        $replacement = $this->modifier(4);
        $replacement['target'] = $bound;

        return [
            'kind' => 'sequence',
            'steps' => [
                $this->modifier(2),
                [
                    'kind' => 'conditional',
                    'condition' => [
                        'kind' => 'named',
                        'conditionId' => 'is_empowered',
                        'of' => [
                            'bindingId' => null,
                            'determiner' => 'self',
                            'quantity' => null,
                            'filter' => [],
                            'zone' => null,
                            'reference' => ['role' => 'self'],
                        ],
                    ],
                    'then' => $replacement,
                    'else' => null,
                    'replacesPrevious' => true,
                ],
            ],
        ];
    }

    /**
     * **355.8 — un pas de branche qui demanderait une cible NEUVE est refusé.**
     *
     * La table des cibles est clefée par le **rang** du pas (`CompiledEffect` `#par-rang`) et un pas
     * niché n'en a pas : l'offrir demanderait une clef composite, donc un chantier à part. Le refus
     * nomme la branche et l'instruction, pour qu'un compte dise où il faudrait aller.
     */
    public function test_a_branch_that_needs_a_fresh_target_is_refused(): void
    {
        $shape = $this->enGardeShape();
        $shape['steps'][1]['then']['target'] = $this->targetNode();

        $this->artifact('freshtarget', [$this->spellEffect($shape)]);

        $this->assertRefused(
            'freshtarget',
            EffectCompilationRefusal::TargetingEffect,
            'conditional:then:modifier:might:increase:this_turn',
        );
    }

    /**
     * **108.3 — « *your Champion Zone is empty* » compile**, la seconde `existence` que ce plateau
     * lise.
     *
     * `Hallowed Tomb` (ogn-281-298) est la seule carte du corpus à la porter, et elle reste refusée
     * **plus profond** — sur son `optional`. C'est le comportement voulu : un refus plus profond est
     * un refus plus juste.
     */
    public function test_an_empty_champion_zone_compiles(): void
    {
        $shape = $this->enGardeShape();
        $shape['steps'][1]['condition'] = [
            'kind' => 'existence',
            'negated' => true,
            'target' => [
                'bindingId' => null,
                'determiner' => 'a',
                'quantity' => null,
                'filter' => [],
                'zone' => ['zoneId' => 'champion_zone', 'owner' => ['role' => 'controller']],
                'reference' => null,
            ],
        ];

        $this->artifact('emptyzone', [$this->spellEffect($shape)]);

        $effect = $this->compiler()->compile('emptyzone')->effect;

        self::assertNotNull($effect);
        $conditional = $effect->steps[1]->effect;
        self::assertInstanceOf(ConditionalInstruction::class, $conditional);
        self::assertSame('conditional:champion_zone_empty', $conditional->label());
        self::assertSame('108.3', $conditional->condition->rule());
        // `#pas-de-sujet` — la zone est celle du contrôleur, donc aucune liaison n'est réclamée.
        self::assertNull($conditional->subjectStep);
    }

    /**
     * **Les formes d'`existence` que le plateau ne peut PAS compter — un refus par NOM, DATÉ.**
     *
     * <a id="existence-par-forme"></a>
     * `conditional:existence` comptait 18 cartes sous un seul mot. Chaque ligne est une forme réelle
     * du corpus, mesurée le 2026-08-26, et dit ce qui la rouvrirait :
     *
     * | Forme | Cartes | Ce qu'elle demanderait |
     * |---|---|---|
     * | `named_conditions` | 7 | un état nommé sans producteur (`is_at_my_battlefield`, `is_empowered`…) |
     * | `count` | 3 | un **nombre** d'objets (`at_least`, `exactly`), jamais une présence |
     * | `tags` | 2 | un tag du corpus (`Poro`, `Mech`), que `Game/` ne lit pas |
     * | `reference` | 2 | « *if this kills it* » — la Game Action elle-même (359.3.e.14.b) |
     *
     * @param array<string, mixed> $overrides ce que la condition porte en plus de la forme `alone`
     */
    #[DataProvider('uncountableExistences')]
    public function test_an_existence_the_board_cannot_count_is_refused_by_its_form(
        array $overrides,
        string $detail,
    ): void {
        $shape = $this->enGardeShape();
        $target = $shape['steps'][1]['condition']['target'];

        foreach ($overrides as $path => $value) {
            if (str_starts_with($path, 'filter.')) {
                $target['filter'][substr($path, 7)] = $value;

                continue;
            }

            $target[$path] = $value;
        }

        $shape['steps'][1]['condition']['target'] = $target;
        $this->artifact('exist-' . md5($detail), [$this->spellEffect($shape)]);

        $this->assertRefused('exist-' . md5($detail), EffectCompilationRefusal::UnsupportedNode, $detail);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function uncountableExistences(): iterable
    {
        yield '355.11 — un nombre et pas une présence' => [
            ['determiner' => 'at_least'],
            'conditional:existence:count',
        ];
        yield 'un état nommé que rien ne pose' => [
            ['filter.namedConditions' => ['is_empowered']],
            'conditional:existence:named_conditions',
        ];
        yield 'un tag du corpus, que le plateau ne lit pas' => [
            ['filter.tags' => ['Poro']],
            'conditional:existence:tags',
        ];
        yield '359.3.e.14.b — la Game Action elle-même' => [
            ['reference' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1']],
            'conditional:existence:reference',
        ];
    }

    /**
     * **808.1.d.3 / 359.3.e.12 — la condition d'un Deathknell parle du PASSÉ, et elle est refusée
     * pour ça d'abord.** Test DATÉ.
     *
     * Quand la capacité résout, sa source est **déjà au Trash** : `alone` compterait des unités à
     * une Location que la carte a quittée, et `is_mighty` répondrait toujours faux (711). Le refus
     * est donc posé **avant** la forme — c'est le ⚖️ n°1 de la task-35, option A.
     *
     * Quatre capacités du corpus y tombent : `Unsung Hero`, les deux `Lonely Poro` et `Loyal Poro`.
     */
    public function test_a_deathknell_condition_is_refused_as_a_look_back(): void
    {
        $ability = $this->triggeredOn(
            'permanent_killed',
            ['object' => 'self', 'filter' => null, 'location' => 'any'],
            [
                'kind' => 'conditional',
                // La forme est celle qui COMPILE ailleurs — c'est le regard en arrière qui refuse,
                // et rien d'autre.
                'condition' => ['kind' => 'named', 'conditionId' => 'is_mighty'],
                'then' => $this->action('draw', 1),
                'else' => null,
            ],
        );
        // 808.1.c — « *When I die* » : le rôle et le sujet disent tous deux la source, la seule
        // combinaison que le détecteur sache comparer (`#role-self`).
        $ability['trigger']['reference'] = ['role' => 'self'];

        $this->artifact('lookback', [$ability]);

        $this->assertRefused('lookback', EffectCompilationRefusal::UnsupportedNode, 'conditional:look_back');
    }

    /**
     * L'artefact d'`En Garde` (ogn-046-298), dans la forme que la task-27 a fait produire à la
     * grammaire — « *Give a friendly unit +1 [M] this turn, then an additional +1 [M] this turn if
     * it is the only unit you control there* ».
     *
     * @return array<string, mixed>
     */
    private function enGardeShape(): array
    {
        $bound = [
            'bindingId' => null,
            'determiner' => 'self',
            'quantity' => null,
            'filter' => [],
            'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => 'binding_1'],
        ];

        $grant = $this->modifier(1);
        $grant['target'] = $bound;

        $counted = $this->targetNode();
        $counted['bindingId'] = null;
        $counted['determiner'] = 'each';
        $counted['filter']['controller'] = 'friendly';
        $counted['filter']['excludes'] = ['role' => 'target_binding', 'targetBindingId' => 'binding_1'];
        $counted['zone'] = [
            'zoneId' => 'battlefield',
            'owner' => null,
            'location' => [
                'bindingId' => null,
                'determiner' => 'self',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'reference' => ['role' => 'location_of_binding', 'targetBindingId' => 'binding_1'],
            ],
        ];

        $first = $this->modifier(1);
        $first['target']['filter']['controller'] = 'friendly';

        return [
            'kind' => 'sequence',
            'steps' => [
                $first,
                [
                    'kind' => 'conditional',
                    'condition' => ['kind' => 'existence', 'negated' => true, 'target' => $counted],
                    'then' => $grant,
                    'else' => null,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function targetNode(): array
    {
        return [
            'bindingId' => 'binding_1',
            'determiner' => 'a',
            'quantity' => null,
            'filter' => [
                'cardTypeIds' => ['unit'],
                'tags' => [],
                'lacksTags' => [],
                'controller' => null,
                'namedConditions' => [],
                'lacksNamedConditions' => [],
                'hasKeywordIds' => [],
                'excludes' => null,
                'statComparisons' => [],
                'hasNamedTag' => null,
            ],
            'zone' => null,
            'reference' => null,
        ];
    }

    /**
     * La forme que les 15 nœuds acceptés du corpus écrivent pour « *reveal the top N cards* ».
     *
     * @return array<string, mixed>
     */
    /**
     * <a id="la-main-dun-autre"></a>
     * **425.3.a — la MAIN d'un joueur désigné se révèle, et la carte s'y choisit** (task-99).
     *
     * La forme mesurée de `Mindsplitter` (ogn-192-298), quatre pas : désigner un adversaire
     * (355.9.a), révéler sa main, y choisir une carte, la lui faire défausser (412.1).
     *
     * Ce que ce test tient, et qui ne se lit nulle part ailleurs :
     *
     * - le pas de révélation ne porte **AUCUN nombre** — une main n'en a pas ({@see
     *   \App\Plugin\Riftbound\Game\Effect\EffectStep} `#deux-formes-un-nombre`) — et son
     *   `actorStep` nomme le pas qui a désigné le joueur ;
     * - la désignation qui suit cherche dans une **zone**, dont le propriétaire est l'ADVERSAIRE ;
     * - et elle n'exige **aucune classification** : « *Choose a card from it* » n'en nomme pas, et
     *   c'est la zone qui borne la population ({@see TargetRequirement} `#une-main-est-une-population`).
     */
    public function test_a_designated_players_hand_is_revealed_then_chosen_from(): void
    {
        $this->artifact('mindsplitter', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => $this->revealedHandSteps('discard'),
        ])]);

        $compilation = $this->compiler()->compile('mindsplitter');

        self::assertTrue($compilation->isExecutable, 'rule 425.3.a');

        self::assertNotNull($compilation->effect);
        $steps = $compilation->effect->steps;
        self::assertCount(4, $steps);

        self::assertTrue($steps[0]->requirement?->isPlayer(), '355.9.a — on désigne un joueur');

        self::assertSame(ExecutableEffect::Reveal, $steps[1]->effect);
        self::assertNull($steps[1]->amount, '425.3.a — une main n\'a pas de nombre');
        self::assertSame(0, $steps[1]->actorStep, '412.1 — le joueur désigné révèle');

        self::assertNotNull($steps[2]->requirement);
        self::assertSame(TargetZone::Hand, $steps[2]->requirement->zone);
        self::assertSame(TargetController::Enemy, $steps[2]->requirement->zoneOwner);
        self::assertSame([], $steps[2]->requirement->cardTypeIds, '425.3.a — « a card », sans type');

        self::assertSame(ExecutableEffect::Discard, $steps[3]->effect);
        self::assertSame(2, $steps[3]->boundToStep, '355.15 — la carte désignée au rang 2');
        self::assertFalse($steps[3]->choosesFromHand(), 'la carte est désignée, rien n\'est demandé');
        self::assertSame(0, $steps[3]->actorStep, '412.1 — c\'est LUI qui défausse');
    }

    /**
     * **Le même texte avec un `recycle` reste refusé, et il le reste PAR SA FORME** : la 417 a un
     * mot du vocabulaire depuis la T2, mais il n'entre que pour « *recycle the rest* »
     * ({@see \App\Plugin\Riftbound\Game\Effect\ExecutableEffect} `#recycle-une-seule-forme`).
     * `Decree of Strength` et `Sabotage` ne bougent donc pas d'un cran — ce que la task-99 mesure
     * plutôt que de le promettre.
     */
    public function test_the_same_shape_with_a_recycle_is_performed_by_the_chosen_player(): void
    {
        $this->artifact('decree', [$this->spellEffect([
            'kind' => 'sequence',
            'steps' => $this->revealedHandSteps('recycle'),
        ])]);

        // 412.1 / 417 (task-197) — le texte fait recycler par le joueur DÉSIGNÉ, et `performedByChosenSeat()`
        // l'admet désormais (`Decree of Strength` entre) : la carte désignée part sous le Main Deck de son
        // propriétaire, et c'est LUI qui accomplit le recyclage.
        $steps = $this->compiler()->compile('decree')->effect->steps ?? [];
        self::assertSame(ExecutableEffect::Recycle, $steps[3]->effect ?? null);
        self::assertSame(2, $steps[3]->boundToStep, '355.15 — la carte désignée au rang 2');
        self::assertSame(0, $steps[3]->actorStep, '412.1 — c\'est LUI qui recycle');
    }

    /**
     * Les quatre pas de la 425.3.a, avec la Game Action finale en paramètre.
     *
     * @return list<array<string, mixed>>
     */
    private function revealedHandSteps(string $effectId): array
    {
        $binding = ['role' => 'target_binding', 'targetBindingId' => 'player_1'];

        $reveal = $this->action('reveal', null);
        $reveal['fromZone'] = ['zoneId' => 'hand', 'owner' => $binding];
        $reveal['source'] = $binding;

        $acts = $this->action($effectId, null);
        $acts['source'] = $binding;
        $acts['target'] = [
            'bindingId' => null,
            'determiner' => 'a',
            'quantity' => null,
            'filter' => ['cardTypeIds' => [], 'tags' => [], 'excludes' => null],
            'zone' => null,
            'reference' => ['role' => 'target_binding', 'targetBindingId' => 'card_1'],
        ];

        return [
            ['kind' => 'choose', 'target' => [
                'bindingId' => 'player_1',
                'determiner' => 'a',
                'quantity' => null,
                'filter' => [],
                'zone' => null,
                'playerRole' => 'opponent',
            ]],
            $reveal,
            ['kind' => 'choose', 'target' => [
                'bindingId' => 'card_1',
                'determiner' => 'a',
                'quantity' => null,
                'filter' => ['cardTypeIds' => [], 'tags' => [], 'excludes' => null],
                'zone' => ['zoneId' => 'hand', 'owner' => $binding],
                'reference' => null,
            ]],
            $acts,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function revealAction(int $count): array
    {
        return array_merge($this->action('reveal', null), ['target' => [
            'bindingId' => 'reveal_target_1',
            'determiner' => 'exactly',
            'quantity' => ['kind' => 'constant', 'amount' => $count],
            'filter' => [],
            'zone' => ['zoneId' => 'main_deck', 'owner' => ['role' => 'controller'], 'position' => 'top'],
            'reference' => null,
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function action(string $effectId, ?int $amount): array
    {
        return [
            'kind' => 'action',
            'effectId' => $effectId,
            'amount' => $amount === null ? null : ['kind' => 'constant', 'amount' => $amount],
            'target' => null,
            'source' => null,
            'fromZone' => null,
            'toZone' => null,
            'resource' => null,
            'domain' => null,
            'attribute' => null,
            'attributeB' => null,
            'enterExhausted' => null,
            'ignoresCost' => null,
            'costReduction' => null,
            '_unparsedContext' => [],
        ];
    }
}
