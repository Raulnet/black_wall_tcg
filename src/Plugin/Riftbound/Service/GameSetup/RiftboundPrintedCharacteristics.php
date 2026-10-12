<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Entity\CardRiftbound;
use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Damage\BonusDamageModifier;
use App\Plugin\Riftbound\Game\Layers\AdditionalCostKeyword;
use App\Plugin\Riftbound\Game\Layers\AlternateCostKeyword;
use App\Plugin\Riftbound\Game\Layers\AssignmentKeyword;
use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\EntryState;
use App\Plugin\Riftbound\Game\Layers\FriendlyEntryState;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;
use App\Plugin\Riftbound\Game\Layers\GrantableKeywords;
use App\Plugin\Riftbound\Game\Layers\LevelGrant;
use App\Plugin\Riftbound\Game\Layers\MightKeyword;
use App\Plugin\Riftbound\Game\Layers\MoveKeyword;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Layers\PassiveRestriction;
use App\Plugin\Riftbound\Game\Layers\PlayKeyword;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\PrintedOnlyKeyword;
use App\Plugin\Riftbound\Game\Layers\ReadsDeclaredCharacteristics;
use App\Plugin\Riftbound\Game\Layers\ResourceBonus;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacement;
use App\Plugin\Riftbound\Game\Trigger\TriggerAmplifier;
use App\Plugin\Riftbound\Service\DeckAnalyse\RiftboundCardAstReader;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Ce que la carte **imprime**, lu dans le corpus — la **couche 0** que le `LayersResolver`
 * interroge en partie réelle.
 *
 * <a id="imprime"></a>
 * ## Imprimé, et le mot était un aveu — il est devenu une description
 *
 * La 142.4.b compare les dégâts au Might **courant** de l'unité, celui que les couches 475-482
 * calculent ; ce que cette classe rend est celui que la carte porte. Elle a répondu aux **deux**
 * questions sous le même nom tant qu'aucun effet ne modifiait un Might, et son docblock le disait
 * ainsi : « le jour où l'un des deux arrive, c'est **cette classe** qu'un `LayersResolver`
 * remplace, sans qu'un appelant du Cleanup change ».
 *
 * **C'est fait (task-23, tranche 0, 2026-08-25), et ce n'est pas un remplacement mais un
 * enveloppement** : elle n'implémente plus `UnitMight` — `LayersResolver` est seul à le faire —
 * mais `PrintedCharacteristics`, l'entrée du calcul (`#couche-zero`). Aucun appelant du Cleanup ni
 * du Combat n'a changé, ce que la prédiction annonçait ; le seul changement visible est que la
 * question posée ici s'appelle enfin par son nom.
 *
 * <a id="renommee"></a>
 * ## Elle s'appelait `RiftboundPrintedMight`, et le nom est devenu faux à la tranche 1
 *
 * Elle rend désormais **deux** caractéristiques imprimées et non une : la Might, et la valeur des
 * mots-clefs qui en ajoutent (807, 814). Un nom qui annonce l'une des deux se lit comme une classe
 * qu'on peut interroger sur cette seule chose, et ce dépôt refuse ailleurs les noms faux
 * (`session_decisions`, renommée pour la même raison). Le renommage est payé **à la tranche qui le
 * rend faux**, pas plus tard.
 *
 * <a id="deux-sources"></a>
 * ## DEUX sources, et la frontière passe entre elles
 *
 * La Might vient de la **base** (`cards_riftbound.might`, une colonne du corpus importé) ; la
 * valeur d'un mot-clef vient de l'**artefact CardAst** (`abilities[].kind === 'keyword'`), parce
 * que c'est le seul endroit où « *cette carte porte `[Assault 2]`* » est une donnée structurée
 * plutôt qu'une phrase à relire. C'est la même frontière que `RiftboundEffectCompiler` tient
 * depuis la task-04 : le CardAst est la source unique de ce qu'une carte **fait**, la base celle
 * de ce qu'elle **est**.
 *
 * Ce n'est pas une source de plus par commodité : lire `[Assault 2]` dans `cards.text` demanderait
 * une expression régulière sur de la prose, exactement ce que `usage-bound.md#corpus` interdit —
 * elle avait manqué deux cartes de récursion sur huit la seule fois où on l'a essayée.
 *
 * <a id="cache"></a>
 * ## Un cache par `cardId`, et pourquoi il est sans risque
 *
 * Un Cleanup se produit des dizaines de fois par tour et parcourt le Board à chaque fois : sans
 * mémoire, une partie ferait une requête par unité et par Cleanup. La clef est le `cardId` — la
 * **définition** de carte, pas l'objet de jeu — donc ce qui est mémorisé est une donnée du corpus,
 * immuable pendant une requête. Rien de l'état de la partie n'y entre.
 *
 * **Une carte introuvable est mémorisée comme telle** (`null`), pour la même raison : un corpus qui
 * ne connaît pas un `cardId` ne le connaîtra pas davantage au Cleanup suivant. `null` veut dire
 * « ce n'est pas une Unit » (`UnitMight` `#null`), donc elle est hors de portée du 323.4 — ne pas
 * savoir décrire un objet n'autorise pas à le tuer.
 *
 * **Les mots-clefs ont leur propre mémoire**, et elle porte la table entière d'une carte plutôt
 * qu'une entrée par mot-clef : l'artefact est ouvert une fois et donne les deux réponses, donc
 * mémoriser par `(cardId, keywordId)` ferait deux entrées pour une seule lecture de fichier.
 * `RiftboundCardAstReader` mémorise déjà le décodage du JSON ; ce qui est gardé ici est le
 * **parcours** des capacités, qu'un Combat refait pour chaque unité et à chaque Step.
 */
final class RiftboundPrintedCharacteristics implements PrintedCharacteristics
{
    // 440.2 — un token qu'aucune carte du corpus ne décrit répond depuis son instance, et un seul
    // endroit le sait ({@see ReadsDeclaredCharacteristics} `#un-seul-lecteur`). La base reste la
    // réponse de tout le reste, `cardId` synthétique compris : elle ne le connaît pas, donc elle
    // rend `null` / `[]` / `false`, ce qui est juste.
    use ReadsDeclaredCharacteristics;

    /**
     * 150.2 — la catégorie que l'import de cartes pose sur une classification qui est un **tag**,
     * par opposition à `cardType` et `superType`. Une constante plutôt qu'un littéral parce que
     * c'est un mot de la donnée importée et non de ce moteur.
     */
    private const TAG_CATEGORY = 'tag';

    /** @var array<string, int|null> */
    private array $mightCache = [];

    /** @var array<string, int|null> `cardId => Might Bonus imprimé`, `null` quand il n'y en a pas (137.2) */
    private array $mightBonusCache = [];

    /** @var array<string, array<string, int>> `cardId => [keywordId => X]`, les mots-clefs portés */
    private array $keywordCache = [];

    /** @var array<string, list<ContinuousGrant>> 828.1.b.1 — ce que le `[Empowered] >` accorde */
    private array $empoweredCache = [];

    /** @var array<string, list<FriendlyGrant>> 363 / 740.1.a — ce que la passive accorde aux amis */
    private array $friendlyCache = [];

    /** @var array<string, list<\App\Plugin\Riftbound\Game\Layers\ProcedureReplacement>> 369.1 — les procédures remplacées */
    private array $procedureCache = [];

    /** @var array<string, list<\App\Plugin\Riftbound\Game\Layers\TrashReplacement>> 369.1 — le Trash remplacé */
    private array $trashCache = [];

    /** @var array<string, list<\App\Plugin\Riftbound\Game\Replacement\TokenCopyReplacement>> 370.1.b — la création remplacée */
    private array $tokenCopyCache = [];

    /** @var array<string, list<\App\Plugin\Riftbound\Game\Layers\ChosenReplacement>> 370.1.b — les instructions remplacées */
    private array $chosenCache = [];

    /** @var array<string, list<\App\Plugin\Riftbound\Game\Layers\MightReductionAmplifier>> 370.1.b — les -[M] amplifiés */
    private array $mightAmplifierCache = [];

    /** @var array<string, list<LevelGrant>> 824.1.b.1 — ce que le `[Level N]` accorde, et sous quel seuil */
    private array $levelCache = [];

    /** @var array<string, list<CostModifier>> 356.3 / 356.4 — ce que la passive change au coût */
    private array $costCache = [];

    /** @var array<string, list<PassiveRestriction>> les restrictions d'une passive, par `cardId`. */
    private array $restrictionCache = [];

    /** @var array<string, list<PassiveGrant>> 355.2.b / 144.4 — les accords d'une passive, par `cardId`. */
    private array $grantedPermissionCache = [];

    /** @var array<string, list<DeathReplacement>> 370 — ce que la passive met à la place d'une mort. */
    private array $deathReplacementCache = [];

    /** @var array<string, list<\App\Plugin\Riftbound\Game\Action\AppliedMoveCost>> 204.4 (task-229) */
    private array $appliedMoveCostCache = [];

    /** @var array<string, list<BonusDamageModifier>> 713 — `#ce-quelle-ajoute-a-un-deal` */
    private array $bonusDamageCache = [];

    /** @var array<string, list<BonusDamageModifier>> 136.2.b — le Bonus Damage de l'Effect Text (task-170) */
    private array $effectTextBonusDamageCache = [];

    /** @var array<string, list<ResourceBonus>> 430 — `resourceBonuses()` (task-170) */
    private array $resourceBonusCache = [];

    /** @var array<string, list<FriendlyGrant>> 136.2.b — les passives amies de l'Effect Text (task-170) */
    private array $effectTextFriendlyCache = [];

    /** @var array<string, list<TriggerAmplifier>> 383.1 — ce que la passive ajoute au compte des départs. */
    private array $amplifierCache = [];

    /** @var array<string, list<string>> 150 — les classifications imprimées */
    private array $typeCache = [];

    /** @var array<string, list<string>> 163 — les domaines imprimés, un accès par `cardId`. */
    private array $domainCache = [];

    /** @var array<string, string|null> 132.1 (task-194) — le nom imprimé par `cardId` (`#le-nom`). */
    private array $nameCache = [];

    /** @var array<string, CardCost> 356 — le coût imprimé, un accès par `cardId` et pas par instance. */
    private array $printedCostCache = [];

    /** @var array<string, list<string>> 150.2 — les tags imprimés, catégorie `tag` de la même table */
    private array $tagCache = [];

    /** @var array<string, EntryState|null> 359.2.c / 359.2.d — l'état d'entrée que la carte écrit */
    private array $entryStateCache = [];

    /** @var array<string, list<FriendlyEntryState>> 363 — ce que sa passive dit de l'entrée des autres */
    private array $entryGrantCache = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RiftboundCardAstReader $cardAst,
        // 187.5 (task-170) — « *your Gold* » nomme un token (`ResourceBonusShape`) ; `null` dans
        // les montages à la main, où un tel filtre ne se lit pas (rien n'est ajouté).
        private readonly ?RiftboundTokenIdentity $tokens = null,
    ) {
    }

    /**
     * **363 / 430 — ce que la passive de cette carte ajoute à l'`[Add]` d'autres objets** (task-170),
     * lu par le MÊME lecteur que le compilateur ({@see ResourceBonusShape}) ; une passive illisible
     * n'ajoute rien.
     *
     * @return list<ResourceBonus>
     */
    public function resourceBonuses(string $cardId): array
    {
        if (array_key_exists($cardId, $this->resourceBonusCache)) {
            return $this->resourceBonusCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $bonuses = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static' || !ResourceBonusShape::isResourceBonus($ability)) {
                continue;
            }

            try {
                $bonuses[] = ResourceBonusShape::read($ability, $this, $this->tokens);
            } catch (EffectNotCompilable) {
                return $this->resourceBonusCache[$cardId] = [];
            }
        }

        return $this->resourceBonusCache[$cardId] = $bonuses;
    }

    protected function printedMightOf(CardInstance $card): ?int
    {
        if (!array_key_exists($card->cardId, $this->mightCache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $this->mightCache[$card->cardId] = $found?->getMight();
        }

        return $this->mightCache[$card->cardId];
    }

    /**
     * 137 — le Might Bonus imprimé, lu sur la MÊME entité que la Might et mémorisé à part.
     *
     * Un second cache plutôt qu'un tuple dans le premier, et c'est le motif de `keywordCache` :
     * les deux questions n'ont pas les mêmes appelants — le Cleanup lit une Might à chaque passage,
     * un Might Bonus n'est lu que pour les objets attachés — donc les mémoriser ensemble ferait
     * porter à `mightOf()` une valeur que presque personne ne demande.
     *
     * **`null` couvre les deux absences et la 137.2 dit pourquoi c'est sans risque** : une carte
     * introuvable et une carte sans Might Bonus rendent toutes deux `null`, et aucune des deux ne
     * doit moduler quoi que ce soit. Seul `0` — le `+0` que la 137.2 autorise — se distingue, et il
     * est stocké tel quel.
     */
    public function mightBonusOf(CardInstance $card): ?int
    {
        if (!array_key_exists($card->cardId, $this->mightBonusCache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $this->mightBonusCache[$card->cardId] = $found?->getMightBonus();
        }

        return $this->mightBonusCache[$card->cardId];
    }

    public function keywordValue(CardInstance $card, MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): ?int
    {
        return ($this->keywordCache[$card->cardId] ??= $this->readKeywords($card->cardId))[$keyword->value]
            ?? null;
    }

    /**
     * **Le même cache, interrogé par la présence** (`PrintedCharacteristics` `#presence`) — un
     * mot-clef redondant (810.2) n'a pas de X, donc la valeur rangée sous sa clef n'est jamais lue.
     *
     * Une seule lecture d'artefact pour les deux questions, et c'est ce qui les empêche de
     * diverger : un `[Ganking]` que `readKeywords()` retiendrait sans que celle-ci le voie serait
     * une permission perdue en silence.
     */
    public function hasKeyword(CardInstance $card, MoveKeyword|PlayKeyword|AssignmentKeyword|TriggeredKeyword|PrintedOnlyKeyword|AlternateCostKeyword $keyword): bool
    {
        return array_key_exists(
            $keyword->value,
            $this->keywordCache[$card->cardId] ??= $this->readKeywords($card->cardId),
        );
    }

    /**
     * **828.1.b.1 — ce que le `[Empowered] >` de cette carte accorde**, lu dans l'artefact.
     *
     * <a id="un-seul-lecteur-de-la-828"></a>
     * ## Elle ne lit pas la forme elle-même, et c'est ce qui l'empêche de mentir
     *
     * La lecture vit dans `EmpoweredAbility`, que `RiftboundEffectCompiler` appelle aussi pour
     * décider si la carte est jouable. Les deux ne peuvent donc pas diverger — et c'était le
     * risque : une carte acceptée par le compilateur dont le résolveur n'appliquerait rien serait
     * jouable en promettant un texte muet, le silence exact que `#tout-ou-rien` refuse.
     *
     * **Le passage par le compilateur était impossible**, et c'est ce qui a fait naître cette
     * classe-là : il dépend d'`UnitMight`, qu'implémente `LayersResolver`, qui dépend de cette
     * source — le conteneur refuserait le cycle. La lecture est donc **sans dépendance**, et les
     * deux l'appellent (`EmpoweredAbility` `#un-seul-lecteur`).
     *
     * <a id="un-refus-nacorde-rien"></a>
     * ## Un `[Text]` que ce moteur ne sait pas appliquer rend `[]`, et jamais la moitié
     *
     * `grantsIn()` **lève** sur une forme non servie, et l'exception est rattrapée ici pour rendre
     * une liste vide. Ce n'est pas un silence : la même lecture a déjà fait refuser la carte à la
     * compilation, donc rien ne l'offre — et un objet posé sur le Board par un montage garde un
     * texte que ce moteur n'applique pas plutôt qu'un texte appliqué **à moitié**. C'est la stance
     * du `false` de `hasKeyword()` sur une carte inconnue : ne pas savoir décrire n'autorise pas à
     * accorder.
     *
     * **Mémorisée par `cardId`** comme les deux autres lectures, et pour la raison de `#cache` :
     * ce qui est lu est du corpus, immuable pendant une requête. La **condition**, elle, n'est
     * jamais mémorisée — elle vit sur l'objet et le résolveur la relit à chaque fois.
     *
     * @return list<ContinuousGrant>
     */
    public function empoweredGrants(CardInstance $card): array
    {
        return $this->empoweredCache[$card->cardId] ??= $this->readEmpoweredGrants($card->cardId);
    }

    /**
     * 828 — les accords de la Dependent Ability, ou `[]` (`#un-refus-nacorde-rien`).
     *
     * `abilities` seul, et c'est la 136.2.b comme pour `readKeywords()` : une capacité de la
     * section 136 appartient à la carte **attachée** et son « *I* » désigne le porteur (718.3),
     * donc le statut à lire ne serait pas celui de cette carte-ci. **Mesuré** : les 44 Dependent
     * Abilities du corpus sont toutes au Rules Text, donc cette borne n'écarte rien aujourd'hui.
     *
     * @return list<ContinuousGrant>
     */
    private function readEmpoweredGrants(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $grants = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || !EmpoweredAbility::isDependentAbility($ability)) {
                continue;
            }

            // 828.1.d — un `[Text]` déclenché n'accorde rien en continu : il écoute, et c'est
            // `listenersIn()` qui l'inscrit. Le lire ici rendrait `[]` par le refus ci-dessous, ce
            // qui est exact — et le sauter le dit plutôt que de le laisser deviner.
            if (EmpoweredAbility::triggeredIn($ability) !== null) {
                continue;
            }

            // 828.1.b.1 (task-200) — une ACTIVÉE sous l'enveloppe n'accorde rien en continu : l'offre la lit
            // ({@see EmpoweredAbility} `#une-activee-sous-lenveloppe`).
            if (EmpoweredAbility::activatedIn($ability) !== null) {
                continue;
            }

            // 828.1.b.1 + 363 (task-199) — un `[Text]` qui vise une POPULATION est lu par `friendlyGrants()`
            // ({@see EmpoweredAbility} `#une-population-sous-lenveloppe`).
            if (EmpoweredAbility::targetsAPopulation($ability)) {
                continue;
            }

            // 370.1.b (task-197) — un Replacement « *that chooses me* » n'accorde rien en continu : il est lu à
            // l'instruction par `chosenReplacements()`.
            if (ChosenReplacementShape::reads($ability)) {
                continue;
            }

            try {
                $grants = [...$grants, ...EmpoweredAbility::grantsIn($ability)];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $grants;
    }

    /**
     * **363 / 740.1.a — ce que la passive de cette carte accorde aux AUTRES objets amis**, lu dans
     * l'artefact.
     *
     * Elle suit `empoweredGrants()` mot pour mot — même lecteur partagé avec le compilateur
     * (`PassiveAbility` `#un-seul-lecteur`, le cycle du conteneur y est décrit), même mémoire par
     * `cardId` (`#cache`), et même stance sur un refus (`#un-refus-nacorde-rien`) : une carte dont
     * **une** passive n'est pas lisible n'en accorde **aucune**.
     *
     * <a id="tout-ou-rien-par-carte"></a>
     * ## Le tout-ou-rien porte sur la CARTE, et c'est ce qui garde les deux lecteurs d'accord
     *
     * `Baron Nashor` (unl-147-219) porte « *Other friendly units have +2 [M]* » **et** « *I can't be
     * chosen by enemy spells and abilities* » — une `restrict_permission` que ce moteur n'applique
     * pas (hors périmètre, task à part). Appliquer la première sans la seconde donnerait un plateau
     * où le Baron renforce sa garnison **et** se laisse cibler, c'est-à-dire une carte jouée à
     * moitié — le silence exact que `RiftboundEffectCompiler` `#tout-ou-rien` refuse. Et le
     * compilateur refuse déjà la carte pour cette même `restrict_permission`, donc rendre `[]` ici
     * est ce qui fait dire aux deux la même chose.
     *
     * **Ce que ça coûte est mesuré et nommé** : les quatre `Darius, Executioner` du corpus portent
     * leur `[Legion]` sous un nœud `static` (l'un des 18 déclenchements que la grammaire y range),
     * donc leur « *Other friendly units have +1 [M] here* » n'est pas appliqué non plus. Ce qui
     * l'ouvrira est un correctif d'artefact et non une ligne de moteur.
     *
     * @return list<FriendlyGrant>
     */
    public function friendlyGrants(CardInstance $card): array
    {
        $grants = $this->friendlyCache[$card->cardId] ??= $this->readFriendlyGrants($card->cardId);

        // 136.2.b / 718.3 (task-170) — l'Effect Text d'un objet ATTACHÉ porte ses passives amies pour
        // le porteur, lues depuis l'attaché qui partage sa Location (435.4) — `EffectTextPassive`
        // `#lue-depuis-lattache`. Hors attachement la section est inactive et rien n'est rendu.
        if ($card->attachedToInstanceId() === null) {
            return $grants;
        }

        $artifact = $this->cardAst->read($card->cardId);
        $effectText = $this->effectTextFriendlyCache[$card->cardId] ??= EffectTextPassive::friendlyGrantsIn(
            is_array($artifact['effectTextAbilities'] ?? null) ? array_values($artifact['effectTextAbilities']) : [],
            $this,
        );

        return [...$grants, ...$effectText];
    }

    /**
     * **363 / 054.1 — ce que la passive de cette carte INTERDIT**, lu dans l'artefact.
     *
     * Elle suit `friendlyGrants()` mot pour mot — même lecteur partagé avec le compilateur
     * ({@see PassiveAbility::restrictionsIn()}), même mémoire par `cardId`, et même stance sur un
     * refus : une carte dont **une** passive n'est pas lisible n'interdit **rien**. Ce côté-là est
     * le sûr ici comme ailleurs, et il l'est doublement — une carte que le compilateur refuse
     * n'atteint jamais le Board.
     *
     * @return list<PassiveRestriction>
     */
    public function permissionRestrictions(string $cardId): array
    {
        return $this->restrictionCache[$cardId] ??= $this->readRestrictions($cardId);
    }

    /**
     * 369.1 / 370.1.b (task-195) — {@see ProcedureReplacementShape}, le lecteur du compilateur ; `[]` pour une
     * forme qu'il refuse (la carte n'est alors pas jouable).
     */
    /**
     * **370.1.b — les Replacements « *that chooses me* » de cette carte**, lus par le lecteur du compilateur
     * ({@see ChosenReplacementShape}), même mémoire par `cardId` ; une forme illisible ne remplace rien.
     */
    public function chosenReplacements(string $cardId): array
    {
        if (isset($this->chosenCache[$cardId])) {
            return $this->chosenCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $replacements = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !ChosenReplacementShape::reads($ability)) {
                continue;
            }

            try {
                $replacements[] = ChosenReplacementShape::read($ability);
            } catch (EffectNotCompilable) {
                $replacements = [];

                break;
            }
        }

        return $this->chosenCache[$cardId] = $replacements;
    }

    /**
     * **370.1.b — les amplificateurs de -[M] de cette carte** (task-207), lus par le lecteur du compilateur
     * ({@see EmpoweredAbility} `#deux-populations-sous-lenveloppe`), même mémoire par `cardId` ; une forme
     * illisible n'amplifie rien.
     */
    public function mightReductionAmplifiers(string $cardId): array
    {
        if (isset($this->mightAmplifierCache[$cardId])) {
            return $this->mightAmplifierCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $amplifiers = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !EmpoweredAbility::readsPopulations($ability)) {
                continue;
            }

            try {
                $amplifiers = [...$amplifiers, ...EmpoweredAbility::amplifiersIn($ability)];
            } catch (EffectNotCompilable) {
                $amplifiers = [];

                break;
            }
        }

        return $this->mightAmplifierCache[$cardId] = $amplifiers;
    }

    /**
     * 369.1 / 370.1.b (task-202) — {@see TrashReplacementShape}, le lecteur du compilateur ; `[]` pour une forme
     * qu'il refuse (la carte n'est alors pas jouable).
     */
    public function trashReplacements(string $cardId): array
    {
        if (isset($this->trashCache[$cardId])) {
            return $this->trashCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $replacements = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !TrashReplacementShape::reads($ability)) {
                continue;
            }

            try {
                $replacements[] = TrashReplacementShape::read($ability);
            } catch (EffectNotCompilable) {
                $replacements = [];

                break;
            }
        }

        return $this->trashCache[$cardId] = $replacements;
    }

    /**
     * 370.1.b / 371 (task-209) — {@see TokenCopyReplacementShape}, le lecteur du compilateur ; `[]` pour une forme
     * qu'il refuse (la carte n'est alors pas jouable). Le rang est celui du Rules Text, la clef du registre du tour.
     */
    public function tokenCopyReplacements(string $cardId): array
    {
        if (isset($this->tokenCopyCache[$cardId])) {
            return $this->tokenCopyCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $replacements = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $index => $ability) {
            if (!is_array($ability) || !TokenCopyReplacementShape::reads($ability)) {
                continue;
            }

            try {
                $replacement = TokenCopyReplacementShape::read($ability, (int) $index);

                if ($replacement->insteadName !== null) {
                    // `TokenCopyReplacement` `#un-autre-jeton` (task-213) — le jeton de remplacement, en identité ; un
                    // jeton que le corpus ne sait pas décrire n'est pas posé (moins que la carte, jamais deviné).
                    $instead = $this->tokens?->createdToken($replacement->insteadName, ['unit'], $replacement->insteadMight);

                    if ($instead === null) {
                        continue;
                    }

                    $replacement = $replacement->withInsteadToken($instead);
                }

                $replacements[] = $replacement;
            } catch (EffectNotCompilable) {
                $replacements = [];

                break;
            }
        }

        return $this->tokenCopyCache[$cardId] = $replacements;
    }

    public function procedureReplacements(string $cardId): array
    {
        if (isset($this->procedureCache[$cardId])) {
            return $this->procedureCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $replacements = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !ProcedureReplacementShape::reads($ability)) {
                continue;
            }

            try {
                $replacements[] = ProcedureReplacementShape::read($ability);
            } catch (EffectNotCompilable) {
                $replacements = [];

                break;
            }
        }

        return $this->procedureCache[$cardId] = $replacements;
    }

    /**
     * **363 / 355.2.b / 144.4 — ce que la passive de cette carte ACCORDE**, lu dans l'artefact.
     *
     * Elle suit `permissionRestrictions()` mot pour mot — même lecteur partagé avec le compilateur
     * ({@see PassiveAbility::permissionGrantsIn()}), même mémoire par `cardId`, et même stance sur
     * un refus : une carte dont **une** passive n'est pas lisible n'accorde **rien**. C'est le côté
     * sûr ici aussi, et il l'est doublement — une carte que le compilateur refuse n'atteint jamais
     * le Board ni une main jouable.
     *
     * @return list<PassiveGrant>
     */
    public function permissionGrants(string $cardId): array
    {
        return $this->grantedPermissionCache[$cardId] ??= $this->readGrantedPermissions($cardId);
    }

    /**
     * **370 — ce que la passive de cette carte met à la place d'une MORT**, lu dans l'artefact.
     *
     * Elle suit `permissionRestrictions()` mot pour mot — même lecteur partagé avec le compilateur
     * ({@see DeathReplacementShape} `#deux-consommateurs`), même mémoire par `cardId`, et même
     * stance sur un refus : une carte dont **une** passive n'est pas lisible ne remplace **rien**.
     * C'est le côté sûr ici aussi — ne rien remplacer laisse la mort avoir lieu, ce qui est le
     * défaut de la 429.
     *
     * @return list<DeathReplacement>
     */
    public function deathReplacements(string $cardId): array
    {
        return $this->deathReplacementCache[$cardId] ??= $this->readDeathReplacements($cardId);
    }

    /**
     * 204.4 (task-229) — les coûts appliqués au Move que cette carte imprime, lus par le MÊME lecteur que le
     * compilateur ({@see AppliedCostShape} `#deux-consommateurs`) ; `[]` pour un refus, le côté de la 429 : une carte
     * que le compilateur refuse n'atteint jamais le Board.
     *
     * @return list<\App\Plugin\Riftbound\Game\Action\AppliedMoveCost>
     */
    public function appliedMoveCosts(string $cardId): array
    {
        if (array_key_exists($cardId, $this->appliedMoveCostCache)) {
            return $this->appliedMoveCostCache[$cardId];
        }

        $artifact = $this->cardAst->read($cardId);
        $costs = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static' || !AppliedCostShape::isAppliedCost($ability)) {
                continue;
            }

            try {
                $read = AppliedCostShape::read($ability);
            } catch (EffectNotCompilable) {
                $costs = [];

                break;
            }

            if ($read !== null) {
                $costs[] = $read;
            }
        }

        return $this->appliedMoveCostCache[$cardId] = $costs;
    }

    /**
     * **713 — ce que la passive de cette carte AJOUTE à un Deal**, lu dans l'artefact.
     *
     * Elle suit `deathReplacements()` mot pour mot — même lecteur partagé avec le compilateur
     * ({@see BonusDamageShape} `#deux-consommateurs`), même mémoire par `cardId`, et même stance
     * sur un refus : une carte dont **une** passive n'est pas lisible n'ajoute **rien**. C'est le
     * côté sûr ici aussi — un Deal inflige alors ce que l'instruction imprime.
     *
     * @return list<BonusDamageModifier>
     */
    public function bonusDamageModifiers(string $cardId, bool $effectText = false): array
    {
        if ($effectText) {
            return $this->effectTextBonusDamageCache[$cardId] ??= $this->readBonusDamage($cardId, 'effectTextAbilities');
        }

        return $this->bonusDamageCache[$cardId] ??= $this->readBonusDamage($cardId);
    }

    /**
     * @param 'abilities'|'effectTextAbilities' $section 136 — la liste lue (`EffectTextPassive`)
     *
     * @return list<BonusDamageModifier>
     */
    private function readBonusDamage(string $cardId, string $section = 'abilities'): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact[$section] ?? null) ? $artifact[$section] : [];

        $modifiers = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            // 828 / 824 — une Dependent Ability a son propre lecteur, la discipline des trois
            // familles voisines : la lire ici appliquerait sans condition ce qu'un `[Empowered] >`
            // ou un `[Level N]` conditionne. **Zéro occupant** sur cette famille.
            if (EmpoweredAbility::isDependentAbility($ability)
                || LevelAbility::isDependentAbility($ability)
                || !BonusDamageShape::isBonusDamage($ability)
            ) {
                continue;
            }

            try {
                $modifiers = [...$modifiers, ...BonusDamageShape::modifiersIn($ability)];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $modifiers;
    }

    /**
     * 740.3.a / 468.1.a.2 (task-157) — `PrintedCharacteristics` `#ce-quelle-remplace-sur-une-egalite`,
     * lu par le MÊME lecteur que le compilateur ({@see CombatTieReplacementShape}) : une forme qui
     * compile est une forme que le 3d applique, et un refus n'applique rien (le côté sûr — la 468.1.a.2).
     */
    /**
     * 370.1.b (task-189) — `PrintedCharacteristics` `#ce-quelle-regarde-avant-de-reveler`, lu par le MÊME
     * lecteur que le compilateur ({@see LookBeforeRevealShape}) : une forme qui compile est une forme que
     * le passage obligé applique.
     */
    public function looksBeforeRevealing(string $cardId): bool
    {
        $artifact = $this->cardAst->read($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !LookBeforeRevealShape::isLookBeforeReveal($ability)) {
                continue;
            }

            try {
                LookBeforeRevealShape::assertReadable($ability);
            } catch (EffectNotCompilable) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * `PrintedCharacteristics` `#ce-quelle-copie` — la forme de {@see CopyTextShape}, lue par le même
     * lecteur que le compilateur : une forme qui compile est une forme que {@see \App\Plugin\Riftbound\Game\Layers\TextCopies}
     * compte.
     */
    public function copiesTheTopMostText(string $cardId): bool
    {
        $artifact = $this->cardAst->read($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !CopyTextShape::isCopyText($ability)) {
                continue;
            }

            try {
                CopyTextShape::assertReadable($ability);
            } catch (EffectNotCompilable) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * 142.4.c (task-193) — `PrintedCharacteristics` `#tout-degat-de-son-controleur`, lu par le MÊME lecteur
     * que le compilateur ({@see LethalDamageOverrideShape}) : une forme qui compile est une forme appliquée.
     */
    public function killsEnemiesWithAnyDamage(string $cardId): bool
    {
        $artifact = $this->cardAst->read($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !LethalDamageOverrideShape::isLethalDamageOverride($ability)) {
                continue;
            }

            try {
                LethalDamageOverrideShape::assertReadable($ability);
            } catch (EffectNotCompilable) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * 815.1.c / 826.4 (task-194) — `PrintedCharacteristics` `#les-mots-clefs-dassignation-ignores`, lu par le
     * MÊME lecteur que le compilateur ({@see IgnoreAssignmentKeywordShape}).
     */
    public function ignoredAssignmentKeywords(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $ignored = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !IgnoreAssignmentKeywordShape::isIgnoredAssignmentKeyword($ability)) {
                continue;
            }

            try {
                $ignored[] = IgnoreAssignmentKeywordShape::read($ability);
            } catch (EffectNotCompilable) {
                continue;
            }
        }

        return $ignored;
    }

    /**
     * 438.1.b / 364.3.a (task-194) — `PrintedCharacteristics` `#le-prevent-permanent-imprime`, lu par le MÊME
     * lecteur que le compilateur ({@see SpellDamagePreventionShape}).
     */
    public function spellDamagePreventions(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $preventions = [];

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !SpellDamagePreventionShape::isSpellDamagePrevention($ability)) {
                continue;
            }

            try {
                $preventions[] = SpellDamagePreventionShape::read($ability, $this);
            } catch (EffectNotCompilable) {
                continue;
            }
        }

        return $preventions;
    }

    public function recallsAllUnitsOnATie(string $cardId): bool
    {
        $artifact = $this->cardAst->read($cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || EmpoweredAbility::isDependentAbility($ability)
                || LevelAbility::isDependentAbility($ability)
                || !CombatTieReplacementShape::isTieReplacement($ability)
            ) {
                continue;
            }

            try {
                CombatTieReplacementShape::assertReadable($ability);
            } catch (EffectNotCompilable) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * 194.3.a (task-159) — `PrintedCharacteristics` `#ce-quelle-ajoute-au-victory-score`, lu par le
     * MÊME lecteur que le compilateur ({@see VictoryScoreShape}) : une forme refusée n'ajoute rien.
     */
    public function victoryScoreIncrease(string $cardId): int
    {
        $artifact = $this->cardAst->read($cardId);
        $increase = 0;

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !VictoryScoreShape::isVictoryScoreModifier($ability)) {
                continue;
            }

            try {
                $increase += VictoryScoreShape::increaseIn($ability);
            } catch (EffectNotCompilable) {
                return 0;
            }
        }

        return $increase;
    }

    /**
     * 137.3 (task-166) — `PrintedCharacteristics` `#le-facteur-des-attaches`, lu par le MÊME lecteur
     * que le compilateur ({@see AttachedMightBonusShape}) : une forme refusée ne multiplie rien.
     */
    public function attachedMightBonusFactor(string $cardId): int
    {
        $artifact = $this->cardAst->read($cardId);
        $factor = 1;

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !AttachedMightBonusShape::isAttachedMightBonus($ability)) {
                continue;
            }

            try {
                $factor *= AttachedMightBonusShape::factorIn($ability);
            } catch (EffectNotCompilable) {
                return 1;
            }
        }

        return $factor;
    }

    /**
     * @return list<DeathReplacement>
     */
    private function readDeathReplacements(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $replacements = [];
        foreach ($abilities as $abilityIndex => $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            // 828 / 824 — une Dependent Ability a son propre lecteur, comme pour les accords et les
            // restrictions : la lire ici appliquerait sans condition ce qu'un `[Empowered] >` ou un
            // `[Level N]` conditionne.
            if (EmpoweredAbility::isDependentAbility($ability)
                || LevelAbility::isDependentAbility($ability)
                || !DeathReplacementShape::isDeathReplacement($ability)
            ) {
                continue;
            }

            try {
                $replacements = [...$replacements, ...DeathReplacementShape::replacementsIn($ability, (int) $abilityIndex)];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $replacements;
    }

    /**
     * 383.1 — les amplificateurs de cette carte, relus de l'artefact
     * (`PrintedCharacteristics` `#ce-quelle-amplifie`).
     *
     * @return list<TriggerAmplifier>
     */
    public function triggerAmplifiers(string $cardId): array
    {
        return $this->amplifierCache[$cardId] ??= $this->readAmplifiers($cardId);
    }

    /**
     * @return list<TriggerAmplifier>
     */
    private function readAmplifiers(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $amplifiers = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            // 828 — une Dependent Ability a son propre lecteur, comme pour les accords : la lire
            // ici amplifierait sans condition ce que le `[Empowered] >` conditionne.
            if (EmpoweredAbility::isDependentAbility($ability) || !TriggerAmplifierShape::isAmplifier($ability)) {
                continue;
            }

            try {
                $amplifiers = [...$amplifiers, ...TriggerAmplifierShape::amplifiersIn($ability)];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $amplifiers;
    }

    /**
     * @return list<PassiveGrant>
     */
    private function readGrantedPermissions(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $grants = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            // 828 — une Dependent Ability a son propre lecteur : la lire ici appliquerait sans
            // condition ce que le `[Empowered] >` conditionne.
            if (EmpoweredAbility::isDependentAbility($ability)) {
                continue;
            }

            // 355.2.b — deux grammaires pour un même droit, et le même aiguillage que le
            // compilateur fait, dans le même ordre ({@see OptionalPlayShape} `#deux-grammaires-un-fait`).
            $isNamed = PassiveAbility::isPermissionGrant($ability);
            // 805 (task-164) — la TROISIÈME grammaire d'un accord ({@see AccelerateGrantShape}).
            $accelerates = AccelerateGrantShape::isAccelerateGrant($ability);
            // 819 (task-165) — la QUATRIÈME ({@see QuickDrawGrantShape}).
            $quickDraws = QuickDrawGrantShape::isQuickDrawGrant($ability);
            // 806.4 (task-222) — la CINQUIÈME ({@see ActionGrantShape}).
            $actions = ActionGrantShape::isActionGrant($ability);
            // 813.4 (task-223) — la SIXIÈME ({@see ReactionGrantShape}).
            $reactions = ReactionGrantShape::isReactionGrant($ability);

            if (!$isNamed && !$accelerates && !$quickDraws && !$actions && !$reactions && !OptionalPlayShape::isOptionalPlay($ability)) {
                continue;
            }

            try {
                $grants = [...$grants, ...match (true) {
                    $isNamed => PassiveAbility::permissionGrantsIn($ability, $this),
                    $accelerates => AccelerateGrantShape::permissionGrantsIn($ability),
                    $quickDraws => QuickDrawGrantShape::permissionGrantsIn($ability),
                    $actions => ActionGrantShape::permissionGrantsIn($ability),
                    $reactions => ReactionGrantShape::permissionGrantsIn($ability),
                    default => OptionalPlayShape::permissionGrantsIn($ability),
                }];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $grants;
    }

    /**
     * @return list<PassiveRestriction>
     */
    private function readRestrictions(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $restrictions = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            // 828.1.b.1 (task-207) — une population sous l'enveloppe : les restrictions, sous la condition de
            // la 828.1.c ({@see EmpoweredAbility} `#deux-populations-sous-lenveloppe`).
            if (EmpoweredAbility::readsPopulations($ability)) {
                try {
                    $restrictions = [...$restrictions, ...EmpoweredAbility::restrictionsIn($ability, $this)];
                } catch (EffectNotCompilable) {
                    return [];
                }

                continue;
            }

            // 828 — une Dependent Ability a son propre lecteur, comme pour les accords : la lire
            // ici appliquerait sans condition ce que le `[Empowered] >` conditionne.
            if (EmpoweredAbility::isDependentAbility($ability) || !PassiveAbility::isRestriction($ability)) {
                continue;
            }

            // 377.2.b — « *Use my abilities only while I'm at a battlefield* » n'interdit rien à
            // personne : c'est la condition d'usage des activées de la carte, posée à leur offre
            // ({@see UseMyAbilitiesShape} `#toutes-mes-capacites`), le même aiguillage que le
            // compilateur.
            if (UseMyAbilitiesShape::isUseRestriction($ability)) {
                continue;
            }

            try {
                // 824 — un `[Level N]` qui interdit porte sa condition d'XP, que `conditionOf()`
                // refuserait : c'est {@see LevelAbility::restrictionsIn()} qui la lit, et le même
                // aiguillage que le compilateur fait, dans le même ordre. Ce qu'il rend est un
                // `PassiveRestriction` conditionné, donc rien en aval ne distingue les deux
                // familles — la condition est relue à chaque question dans les deux cas.
                $restrictions = [...$restrictions, ...(LevelAbility::isDependentAbility($ability)
                    ? LevelAbility::restrictionsIn($ability)
                    : PassiveAbility::restrictionsIn($ability, $this))];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $restrictions;
    }

    public function costModifiers(CardInstance $card): array
    {
        return $this->costCache[$card->cardId] ??= $this->readCostModifiers($card->cardId);
    }

    /**
     * **824.1.b.1 — ce que le `[Level N]` de cette carte lui accorde**, lu dans l'artefact.
     *
     * Elle suit `empoweredGrants()` mot pour mot (`#un-seul-lecteur-de-la-828`,
     * `#un-refus-nacorde-rien`, `#cache`), et pour les mêmes raisons — la lecture vit dans
     * `LevelAbility`, que le compilateur appelle aussi, donc les deux ne peuvent pas diverger.
     *
     * @return list<LevelGrant>
     */
    public function levelGrants(CardInstance $card): array
    {
        return $this->levelCache[$card->cardId] ??= $this->readLevelGrants($card->cardId);
    }

    /**
     * 824 — les accords de la Level Ability, ou `[]` (`#un-refus-nacorde-rien`).
     *
     * `abilities` seul, et c'est la 136.2.b comme pour les trois autres lectures : une capacité de
     * la section 136 appartient à la carte **attachée** et son « *this card* » désignerait le
     * porteur (718.3). **Mesuré** : une carte du corpus porte son `[Level 3]` en
     * `effectTextAbilities` (`Soul Sword`, unl-039-219), donc cette borne écarte **un** nœud — et
     * elle l'écarte du même geste que les trois autres familles, plutôt que d'ouvrir ici seule une
     * section dont personne d'autre ne lit les passives.
     *
     * @return list<LevelGrant>
     */
    private function readLevelGrants(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $grants = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || !LevelAbility::isDependentAbility($ability)) {
                continue;
            }

            // 356.4 — un `cost_modifier` de niveau est une passive de COÛT : elle a son lecteur,
            // ses refus et son résolveur, et ne pèse sur aucune couche de la 479. C'est le même
            // aiguillage que le compilateur fait, dans le même ordre.
            if (CostModifierShape::isCostAbility($ability)) {
                continue;
            }

            // 054.1 — et un niveau qui INTERDIT n'accorde rien : il a son lecteur
            // (`permissionRestrictions()`), même aiguillage que le compilateur.
            if (PassiveAbility::isRestriction($ability)) {
                continue;
            }

            // 824.1.b.1 (task-180) — un niveau qui GAGNE une capacité déclenchée ou un `[Add]`
            // n'accorde rien à une couche : ses lecteurs sont l'oreille et le geste `add:`
            // (`LevelAbility` `#une-declenchee-sous-un-niveau`, `RiftboundActivatedAdds`
            // `#un-add-de-niveau`). Le lire ici ferait lever `grantsIn()` et vider les accords de la carte.
            if (LevelAbility::triggeredIn($ability) !== null || LevelAbility::activatedIn($ability) !== null) {
                continue;
            }

            // 824.1.b.1 + 363 (task-186) — un niveau qui accorde à une POPULATION amie est lu par
            // `friendlyGrants()` (`LevelAbility` `#une-population-sous-un-niveau`).
            if (LevelAbility::targetsAPopulation($ability)) {
                continue;
            }

            try {
                $grants = [...$grants, ...LevelAbility::grantsIn($ability)];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $grants;
    }

    protected function printedCardTypesOf(CardInstance $card): array
    {
        if (!array_key_exists($card->cardId, $this->typeCache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $types = [];
            foreach ($found?->getClassifications() ?? [] as $classification) {
                $originId = $classification->getOriginId();

                if ($originId !== null) {
                    $types[] = $originId;
                }
            }

            $this->typeCache[$card->cardId] = $types;
        }

        return $this->typeCache[$card->cardId];
    }

    /** `PrintedCharacteristics` `#les-domaines` — la table `card_domains`, en `originId`. */
    /** 132.1 (task-194) — `PrintedCharacteristics` `#le-nom`, lu sur l'entité de la carte. */
    public function nameOf(CardInstance $card): ?string
    {
        if (!array_key_exists($card->cardId, $this->nameCache)) {
            $this->nameCache[$card->cardId] = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId])?->getName();
        }

        return $this->nameCache[$card->cardId];
    }

    public function domainsOf(CardInstance $card): array
    {
        if (!array_key_exists($card->cardId, $this->domainCache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $domains = [];
            foreach ($found?->getDomains() ?? [] as $domain) {
                $originId = $domain->getOriginId();

                if ($originId !== null) {
                    $domains[] = $originId;
                }
            }

            $this->domainCache[$card->cardId] = $domains;
        }

        return $this->domainCache[$card->cardId];
    }

    public function printedCostOf(CardInstance $card): CardCost
    {
        if (!array_key_exists($card->cardId, $this->printedCostCache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $domains = [];
            foreach ($found?->getDomains() ?? [] as $domain) {
                $originId = $domain->getOriginId();

                if ($originId !== null) {
                    $domains[] = $originId;
                }
            }

            // 356 — la MÊME lecture que `RiftboundPlayableCards::costOf()` fait sur une ligne
            // décrite, sur l'entité cette fois : les deux composent un `CardCost::printed()` des
            // deux mêmes colonnes et des mêmes domaines, donc elles ne peuvent pas diverger sur le
            // prix d'une carte.
            $this->printedCostCache[$card->cardId] = CardCost::printed(
                $found?->getEnergy(),
                $found?->getPower(),
                $domains,
            );
        }

        return $this->printedCostCache[$card->cardId];
    }

    /**
     * **150.2** — les tags de cette carte, et eux seuls.
     *
     * La MÊME table que `cardTypesOf()` juste au-dessus, filtrée par sa colonne `category` :
     * `unit` y est de catégorie `cardType`, `equipment` de catégorie `tag`. Le filtre est la seule
     * différence entre les deux lectures, et il vaut d'être écrit plutôt que d'être supposé — la
     * lecture des types, elle, ne filtre pas, ce qui est une imprécision antérieure à cette
     * tranche et que la 821 n'a pas à corriger en passant.
     */
    protected function printedTagsOf(CardInstance $card): array
    {
        if (!array_key_exists($card->cardId, $this->tagCache)) {
            $found = $this->entityManager->getRepository(CardRiftbound::class)
                ->findOneBy(['originId' => $card->cardId]);

            $tags = [];
            foreach ($found?->getClassifications() ?? [] as $classification) {
                $originId = $classification->getOriginId();

                if ($originId !== null && $classification->getCategory() === self::TAG_CATEGORY) {
                    $tags[] = $originId;
                }
            }

            $this->tagCache[$card->cardId] = $tags;
        }

        return $this->tagCache[$card->cardId];
    }

    /**
     * **359.2.c / 359.2.d — l'état d'entrée que cette carte écrit sur elle-même**, lu dans
     * l'artefact.
     *
     * Elle suit `friendlyGrants()` mot pour mot — même lecteur partagé avec le compilateur
     * ({@see EntryStateShape} `#un-seul-lecteur`), même mémoire par `cardId` (`#cache`), même
     * stance sur un refus (`#un-refus-nacorde-rien`) : une carte dont la forme n'est pas lisible
     * n'a **aucun** état d'entrée et entre donc sous le défaut de la règle — et le compilateur l'a
     * déjà refusée sur la même forme, donc rien ne l'offre.
     *
     * `abilities` seul, et c'est la 136.2.b comme partout ici : une capacité de la section 136
     * appartient à la carte **attachée**, donc son « *I enter ready* » parlerait du porteur (718.3).
     * **Mesuré** : le corpus ne porte aucun `replacement` dans `effectTextAbilities`.
     *
     * **La PREMIÈRE trouvée, et jamais une somme** : deux états d'entrée sur une même carte se
     * contrediraient ou se répéteraient, et aucune carte du corpus n'en porte deux — la 370.2
     * (un remplacement par événement) demanderait alors un choix du contrôleur, ce que
     * `PlayCard` `#un-seul-etat` nomme plutôt que de trancher sans occupant.
     */
    /**
     * **187.9 / 369.3 — le Battlefield-jeton que cette unité ajoute en entrant** (task-184), lu par le
     * lecteur de la compilation ({@see EntryLocationTokenShape} `#un-lieu-ajoute`) et résolu en
     * carte du corpus par l'identité des jetons ; `null` pour une forme illisible ou un nom que le
     * corpus ne décrit pas — rien n'est ajouté (`PrintedCharacteristics` `#le-lieu-dentree`).
     */
    public function entryLocationTokenOf(CardInstance $card): ?string
    {
        $artifact = $this->cardAst->read($card->cardId);

        foreach (is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [] as $ability) {
            if (!is_array($ability) || !EntryLocationTokenShape::isEntryLocationToken($ability)) {
                continue;
            }

            try {
                return $this->tokens?->cardIdFor(EntryLocationTokenShape::tokenNameOf($ability), ['battlefield'], null);
            } catch (EffectNotCompilable) {
                return null;
            }
        }

        return null;
    }

    public function entryStateOf(CardInstance $card): ?EntryState
    {
        if (!array_key_exists($card->cardId, $this->entryStateCache)) {
            $this->entryStateCache[$card->cardId] = $this->readEntryState($card->cardId);
        }

        return $this->entryStateCache[$card->cardId];
    }

    /**
     * **363 / 740.1.a — ce que la passive de cette carte dit de l'état d'entrée des AUTRES**, lue
     * dans l'artefact (`PrintedCharacteristics` `#les-accords-dentree`).
     *
     * Même mémoire, même lecteur partagé et même stance sur un refus que `entryStateOf()` juste
     * au-dessus. La liste est **cumulative** là où l'état de soi est le premier trouvé : deux
     * passives d'une même carte visent deux populations, elles ne se contredisent pas.
     *
     * @return list<FriendlyEntryState>
     */
    public function entryStateGrants(CardInstance $card): array
    {
        return $this->entryGrantCache[$card->cardId] ??= $this->readEntryStateGrants($card->cardId);
    }

    /**
     * 363 — les accords d'entrée de cette carte, ou `[]` (`#un-refus-nacorde-rien`).
     *
     * @return list<FriendlyEntryState>
     */
    private function readEntryStateGrants(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $grants = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || !EntryStateShape::reads($ability) || !EntryStateShape::targetsOthers($ability)) {
                continue;
            }

            try {
                $grants[] = EntryStateShape::readFriendly($ability);
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $grants;
    }

    /**
     * 359.2.c / 359.2.d — l'état d'entrée écrit par la carte, ou `null` (`#un-refus-nacorde-rien`).
     */
    private function readEntryState(string $cardId): ?EntryState
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        foreach ($abilities as $ability) {
            if (!is_array($ability) || !EntryStateShape::reads($ability) || EntryStateShape::targetsOthers($ability)) {
                continue;
            }

            try {
                return EntryStateShape::read($ability, $this);
            } catch (EffectNotCompilable) {
                return null;
            }
        }

        return null;
    }

    /**
     * 356.3 / 356.4 — les modificateurs de coût de cette carte, ou `[]` (`#tout-ou-rien-par-carte`).
     *
     * `abilities` seul, et c'est la 136.2.b comme pour `readFriendlyGrants()` : une capacité de la
     * section 136 appartient à la carte **attachée**, donc son coût ne serait pas celui de
     * celle-ci. **Mesuré** : le corpus ne porte aucun `cost_modifier` dans `effectTextAbilities`.
     *
     * @return list<CostModifier>
     */
    private function readCostModifiers(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $modifiers = [];
        foreach ($abilities as $index => $ability) {
            // 356.4.a — « *the card being played* » écrit dans le TEXTE d'un sort (task-140,
            // {@see CostModifierShape} `#la-carte-jouee`) : le même lecteur que le compilateur, qui
            // retire ce pas de ce qui résout — donc les deux ne peuvent pas diverger.
            if (is_array($ability) && ($ability['kind'] ?? null) === 'spell_effect') {
                try {
                    $modifiers = [...$modifiers, ...$this->ownCostsInSpell($ability['effect'] ?? null)];
                } catch (EffectNotCompilable) {
                    return [];
                }

                continue;
            }

            // 204.2 / 356.4.f (task-219) — la remise qu'un coût additionnel OFFERT à d'autres cartes déclenche
            // (`AdditionalCostShape` `#une-remise-qui-se-paie`).
            $offered = is_array($ability) && ($ability['kind'] ?? null) === 'additional_cost' && is_int($index)
                ? AdditionalCostShape::offeredDiscountOf($ability, $index)
                : null;

            if ($offered !== null) {
                $modifiers[] = $offered;

                continue;
            }

            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            if (!CostModifierShape::isCostAbility($ability)) {
                continue;
            }

            try {
                // 828.1.b.1 (task-195) — une remise sous `[Empowered] >` est lue par l'enveloppe, qui
                // pose la condition de la 828.1.c sur la remise ({@see EmpoweredAbility} `#lenveloppe`).
                $modifiers = [...$modifiers, ...(EmpoweredAbility::isDependentAbility($ability)
                    ? EmpoweredAbility::costModifiersIn($ability, $this)
                    : CostModifierShape::modifiersIn($ability, $this, is_int($index) ? $index : null))];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $modifiers;
    }

    /**
     * `CostModifierShape` `#la-carte-jouee` — les remises qu'un sort écrit sur lui-même, à sa racine.
     *
     * @return list<CostModifier>
     *
     * @throws EffectNotCompilable
     */
    private function ownCostsInSpell(mixed $effect): array
    {
        if (!is_array($effect)) {
            return [];
        }

        $steps = ($effect['kind'] ?? null) === 'sequence' && is_array($effect['steps'] ?? null)
            ? $effect['steps']
            : [$effect];
        $modifiers = [];
        // `CostModifierShape` `#la-condition-liee-en-avant` (task-205).
        $forwardRanks = CostModifierShape::forwardRanks($effect);

        foreach ($steps as $step) {
            if (is_array($step) && CostModifierShape::isOwnCostStep($step)) {
                $modifiers[] = CostModifierShape::ownCostOf($step, $this, $forwardRanks);
            }
        }

        return $modifiers;
    }

    /**
     * 363 — les accords amis de cette carte, ou `[]` (`#tout-ou-rien-par-carte`).
     *
     * `abilities` seul, et c'est la 136.2.b comme pour `readEmpoweredGrants()` : une capacité de la
     * section 136 appartient à la carte **attachée** et son « *I* » désigne le porteur (718.3), donc
     * le contrôleur et la Location à lire ne seraient pas ceux de cette carte-ci. **Mesuré** : le
     * corpus ne porte **aucune** capacité `static` à modificateur de Might dans
     * `effectTextAbilities`, donc cette borne n'écarte rien aujourd'hui.
     *
     * @return list<FriendlyGrant>
     */
    private function readFriendlyGrants(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $grants = [];
        foreach ($abilities as $ability) {
            if (!is_array($ability) || ($ability['kind'] ?? null) !== 'static') {
                continue;
            }

            // 828 — la Dependent Ability a son propre lecteur et sa propre condition, et elle
            // s'applique à sa SOURCE : la lire ici accorderait à toute la garnison ce que le
            // `[Empowered] >` ne donne qu'à lui-même.
            // 363 / 054.1 — une passive qui INTERDIT n'accorde rien : elle a son lecteur
            // (`permissionRestrictions()`), et la faire passer ici ferait refuser toute la carte
            // sous `static:operation:restrict_permission`, donc perdre les accords qu'une autre
            // de ses capacités porte peut-être.
            // 812 — la TROISIÈME Dependent Ability, et elle est écartée pour une raison MESURÉE :
            // les quatre `Darius, Executioner` portent un `[Legion]` déclenché **et** une passive
            // amie indépendante (« *Other friendly units have +1 [M] here* »). Sans cette ligne,
            // `friendlyGrantsIn()` refuse le premier sous `static:triggered`, le `catch` rend `[]`
            // et la seconde devient MUETTE sur une carte que le compilateur accepte désormais — le
            // défaut exact que `RiftboundPassiveAbilityTest` `#un-seul-lecteur` existe pour voir.
            if ((EmpoweredAbility::isDependentAbility($ability) && !EmpoweredAbility::targetsAPopulation($ability))
                || LegionAbility::isDependentAbility($ability)
                || PassiveAbility::isRestriction($ability)
                || PassiveAbility::isPermissionGrant($ability)
            ) {
                continue;
            }

            try {
                // 824.1.b.1 + 363 (task-186) — « *[Level 6][>] Your units have +1 [M]* » : la même
                // passive amie, sous le seuil (`LevelAbility` `#une-population-sous-un-niveau`).
                $grants = [...$grants, ...(LevelAbility::targetsAPopulation($ability)
                    ? LevelAbility::friendlyGrantsIn($ability, $this)
                    : PassiveAbility::friendlyGrantsIn($ability, $this))];
            } catch (EffectNotCompilable) {
                return [];
            }
        }

        return $grants;
    }

    /**
     * Les mots-clefs **accordables** imprimés sur cette carte, avec leur valeur quand elle en a une
     * — **807.2 : sommés** pour la famille de Might, **810.2 : redondants** pour les autres, dont
     * seule la présence de la clef est lue (`hasKeyword()`).
     *
     * Trois lectures, chacune imposée par la règle et non par la forme de l'artefact :
     *
     * - seules les capacités `kind: keyword` comptent. Un `grant_keyword` (un `modifier` qui
     *   accorde `[Assault 2]`) n'est **pas** imprimé — c'est la couche Ability de la 479.3, elle
     *   arrive à la tranche 4, et la confondre avec l'imprimée ici appliquerait un bonus que rien
     *   n'a encore accordé ;
     * - un `value` absent vaut `MightKeyword::IMPLICIT_VALUE` (807.1.b.3), jamais 0 ;
     * - `effectTextAbilities` est **écarté**, et c'est la 136.2.b/136.2.c : ces capacités
     *   appartiennent à la carte **attachée** et sont inactives autrement. Un `[Shield 2]` d'Effect
     *   Text protégerait donc le porteur et pas le gear, ce qu'aucun handler `attach` ne sait
     *   encore poser. Même choix que `RiftboundEffectCompiler`, qui lit `abilities` **exprès**.
     *
     * @return array<string, int>
     */
    private function readKeywords(string $cardId): array
    {
        $artifact = $this->cardAst->read($cardId);
        $abilities = is_array($artifact['abilities'] ?? null) ? $artifact['abilities'] : [];

        $values = [];
        foreach ($abilities as $ability) {
            // 829.1.c (task-201) — `[Flow] [Cost]` s'écrit `alternate_play_cost` : le MÊME mot-clef imprimé, que
            // « *Spells with [Flow]* » (`Stargazer`) lit par `hasKeyword()`.
            if (!is_array($ability) || !in_array($ability['kind'] ?? null, ['keyword', 'alternate_play_cost'], true)) {
                continue;
            }

            // Toutes les familles, et pas la seule de Might : la 810.3 fait de Ganking une
            // **caractéristique** au même titre (`PrintedCharacteristics` `#810-3`), donc il se lit
            // à la même couche 0 et depuis la même boucle. `hasKeyword()` n'en regarde que la
            // clef ; `keywordValue()` n'est appelée qu'avec une famille à X — `MightKeyword`
            // (807.2) ou `AdditionalCostKeyword` (809.2, depuis la task-91) —, donc la valeur
            // rangée pour une famille redondante n'a aucun lecteur.
            $id = is_string($ability['keywordId'] ?? null) ? $ability['keywordId'] : '';
            // 811.5 (task-149) — un mot-clef lu IMPRIMÉ et jamais accordé (`PrintedOnlyKeyword`
            // `#pas-un-grantable`) : rangé dans la même table, sa valeur n'a aucun lecteur.
            $keyword = GrantableKeywords::tryFrom($id) ?? PrintedOnlyKeyword::tryFrom($id);
            if ($keyword === null) {
                continue;
            }

            $value = $ability['value'] ?? null;
            $values[$keyword->value] = ($values[$keyword->value] ?? 0)
                + (is_int($value) ? $value : MightKeyword::IMPLICIT_VALUE);
        }

        return $values;
    }
}
