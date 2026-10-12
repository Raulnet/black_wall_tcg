<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Damage\BonusDamageModifier;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\Play\CostModifier;
use App\Plugin\Riftbound\Game\Replacement\DeathReplacement;
use App\Plugin\Riftbound\Game\Trigger\TriggerAmplifier;

/**
 * Les caractéristiques imprimées **déclarées par l'appelant**, par `cardId` — l'implémentation des
 * chemins qui n'ont pas de corpus sous la main.
 *
 * C'est exactement le geste que `GameScenarioRunner` `#cout-declare` fait déjà pour le Total Cost :
 * le simulateur tourne **sans base de données**, donc ce qui vient du corpus y est déclaré par le
 * scénario, et ce que le scénario éprouve est le *processus* et non la lecture du corpus (celle-là
 * est tenue par les tests de session, qui ont une base).
 *
 * **Une map vide est une déclaration, pas un défaut** : « ce plateau ne porte aucune Unit dont je
 * connaisse le Might », donc la 323.4 ne tue rien. Un chemin qui ne connaît le Might de personne
 * ne peut pas décider qu'une Unit meurt, et le faire quand même serait tuer sur une supposition.
 *
 * <a id="pluriel"></a>
 * ## Elle s'appelait `DeclaredMight`, et le pluriel est la décision du ⚖️ n°4 (Raulnet, 2026-08-25)
 *
 * Ce qu'un scénario déclare a cessé d'être une seule valeur le jour où le résolveur a existé : la
 * tranche 1 de la task-23 lit des **mots-clefs imprimés** à valeur (`[Assault X]` 807,
 * `[Shield X]` 814), donc un scénario qui éprouve un Combat devra pouvoir les déclarer comme il
 * déclare une Might. L'alternative — un second runner branché sur le corpus — est refusée d'avance
 * par `.agent/moteur.md` (« la seconde façon de jouer un pas que cette famille existe pour
 * éviter »).
 *
 * Le renommage est payé **ici et une seule fois**, à la tranche qui déplace déjà tous ses
 * appelants : le faire à la tranche 1 aurait rouvert les quinze mêmes fichiers de test pour une
 * raison qui n'aurait rien à voir avec ce qu'elle livre.
 *
 * **La map de mots-clefs est arrivée à la tranche 1, avec son lecteur** (`PrintedCharacteristics`
 * `#mots-clefs`) : le résolveur applique `[Assault X]` et `[Shield X]`, donc un scénario qui
 * éprouve un Combat les déclare comme il déclare une Might, et le résolveur ne sait toujours pas
 * d'où vient ce qu'il lit. **Un second argument par défaut** — une map vide reste une déclaration,
 * ici « aucune unité de ce plateau ne porte de mot-clef de Might », ce qui est vrai de tous les
 * scénarios écrits avant elle.
 */
final readonly class DeclaredCharacteristics implements PrintedCharacteristics
{
    // 440.2 — un token qu'aucune carte ne décrit répond depuis son instance, et un seul endroit
    // le sait ({@see ReadsDeclaredCharacteristics} `#un-seul-lecteur`). La map du scénario reste
    // la réponse de tout le reste.
    use ReadsDeclaredCharacteristics;

    /**
     * @param array<string, int>                $mightByCardId    le Might imprimé, par `cardId` — la
     *                                                            clef est le `cardId` et non
     *                                                            l'`instanceId` parce que deux copies
     *                                                            d'une carte ont le même Might
     *                                                            imprimé (119 : deux Game Objects,
     *                                                            une définition)
     * @param array<string, array<string, int>> $keywordsByCardId `cardId => [keywordId => X]`, la
     *                                                            valeur des mots-clefs imprimés
     *                                                            (807, 814). Même clef et même
     *                                                            raison : ce qui est imprimé
     *                                                            appartient à la définition de
     *                                                            carte. Une carte absente de la map
     *                                                            n'en porte aucun, ce qui est
     *                                                            exactement `null`
     * @param array<string, int>                $mightBonusByCardId le Might Bonus imprimé (137), par
     *                                                            `cardId`. **Une TROISIÈME map et
     *                                                            non une clef de la première** :
     *                                                            `mightByCardId` répond « combien de
     *                                                            Might a cette carte » et une carte
     *                                                            à Might Bonus n'en a le plus
     *                                                            souvent aucune (un Equipment est un
     *                                                            Gear, 150.4), donc les ranger
     *                                                            ensemble demanderait de déclarer
     *                                                            `null` pour dire « pas une Unit »
     *                                                            à côté d'un bonus réel. Une carte
     *                                                            absente n'a pas de Might Bonus, ce
     *                                                            qui est exactement `null` — et le
     *                                                            `+0` de la 137.2 se déclare `0`
     * @param array<string, list<ContinuousGrant>> $empoweredGrantsByCardId 828.1.b.1 — ce que le
     *                                                            `[Empowered] >` de cette carte
     *                                                            accorde. **Une QUATRIÈME map**, et
     *                                                            elle est la seule dont la valeur ne
     *                                                            soit pas un nombre : ce qu'une
     *                                                            Dependent Ability porte est une
     *                                                            liste d'accords (`ContinuousGrant`
     *                                                            `#derive-jamais-stocke`), pas une
     *                                                            grandeur. Une carte absente n'en
     *                                                            accorde aucun, ce qui est
     *                                                            exactement `[]` — et le scénario ne
     *                                                            déclare **jamais** le statut ici :
     *                                                            il vit sur l'objet
     *                                                            (`CardInstance::isEmpowered()`),
     *                                                            que le résolveur lit lui-même
     * @param array<string, list<FriendlyGrant>> $friendlyGrantsByCardId 363 / 740.1.a — ce que la
     *                                                            passive de cette carte accorde aux
     *                                                            AUTRES objets amis. **Une CINQUIÈME
     *                                                            map**, et la seule dont la valeur
     *                                                            ne décrive pas la carte qui la
     *                                                            porte : un scénario qui déclare
     *                                                            « *Other friendly units have +1
     *                                                            [M] here* » sur `commander` ne dit
     *                                                            rien de la Might du commandant
     *                                                            lui-même. À **qui** cet accord va
     *                                                            n'est jamais déclaré ici — il
     *                                                            dépend du plateau, que le
     *                                                            résolveur lit (`LayersResolver`
     *                                                            `#chaque-ami`). Une carte absente
     *                                                            n'accorde rien, ce qui est
     *                                                            exactement `[]`
     * @param array<string, list<LevelGrant>> $levelGrantsByCardId 824.1.b.1 — ce que le
     *                                                            `[Level N]` de cette carte lui
     *                                                            accorde, et sous quel SEUIL. Une
     *                                                            SEPTIÈME map, et la seule dont
     *                                                            la valeur porte sa propre
     *                                                            condition : le seuil est écrit
     *                                                            sur la carte et une même carte en
     *                                                            porte plusieurs (`LevelGrant`
     *                                                            `#pourquoi-pas-sur-la-carte`)
     * @param array<string, list<CostModifier>> $costModifiersByCardId 356.3 / 356.4 — ce que la
     *                                                                 passive de cette carte change
     *                                                                 au COÛT d'une carte jouée. Une
     *                                                                 SIXIÈME map, et la seule dont
     *                                                                 la valeur ne décrive ni une
     *                                                                 Might ni un mot-clef
     * @param array<string, list<string>>       $typesByCardId         150 — les classifications
     *                                                                 imprimées, lues par le seul
     *                                                                 `CostResolver` : une passive
     *                                                                 décrit *quelles* cartes elle
     *                                                                 touche (356.4.a), et un
     *                                                                 scénario qui n'en déclare
     *                                                                 aucune ne remise rien
     * @param array<string, list<string>>       $tagsByCardId          150.2 — les TAGS imprimés,
     *                                                                 lus par la seule
     *                                                                 désignation de la 821.1.c.
     *                                                                 Une HUITIÈME map, séparée
     *                                                                 des types pour la raison que
     *                                                                 `PrintedCharacteristics`
     *                                                                 `#les-tags` donne
     * @param array<string, EntryState>         $entryStatesByCardId   359.2.c / 359.2.d — l'état
     *                                                                 d'entrée qu'une carte écrit
     *                                                                 sur elle-même. Une NEUVIÈME
     *                                                                 map, et l'absence y garde le
     *                                                                 sens de la règle : une carte
     *                                                                 que le scénario n'y nomme
     *                                                                 pas entre sous le défaut de
     *                                                                 la 359.2.c/d
     * @param array<string, CardCost>           $printedCostsByCardId  356 — le coût imprimé, par
     *                                                                 `cardId` ; absent = gratuit
     * @param array<string, list<FriendlyEntryState>> $entryStateGrantsByCardId 363 / 740.1.a — ce
     *                                                                 que la passive de cette carte
     *                                                                 dit de l'état d'entrée des
     *                                                                 AUTRES. Une DIXIÈME map, et
     *                                                                 elle est à la neuvième ce que
     *                                                                 `friendlyGrants` est à
     *                                                                 `empoweredGrants`
     */
    public function __construct(
        private array $mightByCardId = [],
        private array $keywordsByCardId = [],
        private array $mightBonusByCardId = [],
        private array $empoweredGrantsByCardId = [],
        private array $friendlyGrantsByCardId = [],
        private array $levelGrantsByCardId = [],
        private array $costModifiersByCardId = [],
        private array $typesByCardId = [],
        private array $tagsByCardId = [],
        private array $entryStatesByCardId = [],
        private array $entryStateGrantsByCardId = [],
        private array $printedCostsByCardId = [],
        /**
         * 363 / 054.1 — ce que la passive de cette carte INTERDIT, par `cardId`. **Une TREIZIÈME
         * map**, et la seule qu'aucun scénario JSON ne remplisse : le format de scénario ne la
         * porte pas, donc un plateau pré-monté n'en déclare aucune et le résolveur répond « rien
         * n'est interdit » — ce qui est le côté sûr. Elle existe pour qu'un TEST puisse monter une
         * interdiction sans passer par le corpus, comme les douze autres.
         *
         * @var array<string, list<PassiveRestriction>>
         */
        private array $restrictionsByCardId = [],
        /**
         * 363 / 355.2.b — ce que la passive de cette carte ACCORDE, par `cardId`. La
         * **QUATORZIÈME** map, et la seconde qu'aucun scénario JSON ne remplisse : un plateau
         * pré-monté n'accorde donc aucune permission et le résolveur offre *moins* que la carte —
         * le côté sûr. Elle existe pour qu'un TEST puisse monter un accord sans passer par le
         * corpus.
         *
         * @var array<string, list<PassiveGrant>>
         */
        private array $grantsByCardId = [],
        /**
         * 370 — ce que la passive de cette carte met à la place d'une MORT, par `cardId`. La
         * **QUINZIÈME** map, et la troisième qu'aucun scénario JSON ne remplisse : un plateau
         * pré-monté ne remplace donc aucune mort et le point d'interception laisse la 429 faire son
         * geste — le côté sûr, et le défaut de la règle. Elle existe pour qu'un TEST puisse monter
         * un Replacement sans passer par le corpus.
         *
         * @var array<string, list<DeathReplacement>>
         */
        private array $deathReplacementsByCardId = [],
        /**
         * 383.1 — ce que la passive de cette carte ajoute au compte des départs, par `cardId`. La
         * **SEIZIÈME** map, et la quatrième qu'aucun scénario JSON ne remplisse : un plateau
         * pré-monté n'amplifie donc rien et chaque capacité part une fois — le côté sûr, et le
         * défaut de la règle. Elle existe pour qu'un TEST puisse monter un amplificateur sans
         * passer par le corpus.
         *
         * @var array<string, list<TriggerAmplifier>>
         */
        private array $amplifiersByCardId = [],
        /**
         * 713 — ce que la passive de cette carte AJOUTE à un Deal, par `cardId`. La
         * **DIX-SEPTIÈME** map, et la cinquième qu'aucun scénario JSON ne remplisse : un plateau
         * pré-monté n'ajoute donc aucun Bonus Damage et un Deal inflige ce que l'instruction
         * imprime — le côté sûr, et le défaut de la 418. Elle existe pour qu'un TEST puisse monter
         * un Bonus sans passer par le corpus.
         *
         * @var array<string, list<BonusDamageModifier>>
         */
        private array $bonusDamageByCardId = [],
        /**
         * 740.3.a (task-157) — les cartes dont la passive rappelle toutes les unités d'un Combat à
         * égalité. La **DIX-HUITIÈME** map, qu'aucun scénario JSON ne remplit : un plateau pré-monté
         * rappelle les seuls Attackers au 3d, le défaut de la 468.1.a.2.
         *
         * @var list<string>
         */
        private array $tieReplacementCardIds = [],
        /**
         * 163 (task-162) — les domaines imprimés, par `cardId`. La **DIX-NEUVIÈME** map : une carte
         * que le scénario ne nomme pas n'a aucun domaine, et une branche de la 388.1.b ne part pas.
         *
         * @var array<string, list<string>>
         */
        private array $domainsByCardId = [],
    ) {
    }

    /** `PrintedCharacteristics` `#les-domaines`. */
    public function domainsOf(CardInstance $card): array
    {
        return $this->domainsByCardId[$card->cardId] ?? [];
    }

    /** 132.1 (task-194) — un scénario JSON ne déclare aucun nom : personne ne partage celui de personne. */
    public function nameOf(CardInstance $card): ?string
    {
        return null;
    }

    /** 194.3.a (task-159) — aucun scénario JSON ne pose une telle passive : le score du Mode. */
    public function victoryScoreIncrease(string $cardId): int
    {
        return 0;
    }

    /** 137.3 (task-166) — aucun scénario JSON ne pose une telle passive : le Might Bonus imprimé. */
    public function attachedMightBonusFactor(string $cardId): int
    {
        return 1;
    }

    /** 740.3.a — `PrintedCharacteristics` `#ce-quelle-remplace-sur-une-egalite`. */
    public function recallsAllUnitsOnATie(string $cardId): bool
    {
        return in_array($cardId, $this->tieReplacementCardIds, true);
    }

    /** 370.1.b (task-189) — aucun scénario JSON ne pose une telle passive : la révélation a lieu telle quelle. */
    public function looksBeforeRevealing(string $cardId): bool
    {
        return false;
    }

    /** 479.1 (task-190) — aucun scénario JSON ne pose une copie de texte : chaque texte est présent une fois. */
    public function copiesTheTopMostText(string $cardId): bool
    {
        return false;
    }

    /** 142.4.c (task-193) — aucun scénario JSON ne pose une telle passive : le létal est celui de la 142.4.b. */
    public function killsEnemiesWithAnyDamage(string $cardId): bool
    {
        return false;
    }

    /** 815.1.c (task-194) — aucun scénario JSON ne pose une telle passive : l'ordre de la 467.2.c.6 tient. */
    public function ignoredAssignmentKeywords(string $cardId): array
    {
        return [];
    }

    /** 438.1.b (task-194) — aucun scénario JSON ne pose un Prevent permanent : le dégât passe. */
    public function spellDamagePreventions(string $cardId): array
    {
        return [];
    }

    protected function printedMightOf(CardInstance $card): ?int
    {
        return $this->mightByCardId[$card->cardId] ?? null;
    }

    public function keywordValue(CardInstance $card, MightKeyword|AdditionalCostKeyword|TriggeredKeyword $keyword): ?int
    {
        return $this->keywordsByCardId[$card->cardId][$keyword->value] ?? null;
    }

    /**
     * 137 — le Might Bonus déclaré, `null` pour une carte que le scénario n'a pas nommée.
     *
     * La distinction `null` / `0` de `PrintedCharacteristics` `#bonus` est portée par la **présence
     * de la clef** et non par sa valeur, comme partout dans cette classe : un scénario qui écrit
     * `['gear' => 0]` déclare le `+0` que la 137.2 autorise, un scénario qui n'écrit rien déclare
     * une carte sans Might Bonus.
     */
    public function mightBonusOf(CardInstance $card): ?int
    {
        return $this->mightBonusByCardId[$card->cardId] ?? null;
    }

    /**
     * **La MÊME map, lue par la présence de sa clef** (`PrintedCharacteristics` `#presence`).
     *
     * Un mot-clef redondant (810.2) n'a pas de X, donc la valeur rangée sous sa clef ne veut rien
     * dire et n'est jamais lue — seule sa **présence** est la déclaration. Un scénario écrit donc
     * `['ganking' => 1]` comme il écrirait `['ganking' => 0]`, et les deux disent « cette carte
     * porte Ganking ».
     *
     * **Une seconde map aurait été le piège** : deux endroits où déclarer un mot-clef imprimé, donc
     * un scénario qui en remplit un et pas l'autre, et une permission qui apparaît d'un côté du
     * moteur sans l'autre. Une map, deux lectures — la même discipline que `ActiveEffect`
     * `#deux-couches` applique à une liste d'effets.
     */
    public function hasKeyword(CardInstance $card, MoveKeyword|PlayKeyword|AssignmentKeyword|TriggeredKeyword|PrintedOnlyKeyword|AlternateCostKeyword $keyword): bool
    {
        return array_key_exists($keyword->value, $this->keywordsByCardId[$card->cardId] ?? []);
    }

    /**
     * 828.1.b.1 — les accords déclarés, `[]` pour une carte que le scénario n'a pas nommée.
     *
     * Rien à distinguer ici entre l'absence et le vide, à la différence des trois autres lectures :
     * `PrintedCharacteristics` `#pourquoi-une-liste` dit pourquoi les deux mènent au même endroit —
     * ne rien accorder est toujours le côté sûr.
     */
    public function empoweredGrants(CardInstance $card): array
    {
        return $this->empoweredGrantsByCardId[$card->cardId] ?? [];
    }

    /**
     * 363 / 740.1.a — les accords amis déclarés, `[]` pour une carte que le scénario n'a pas
     * nommée (`PrintedCharacteristics` `#la-sixieme`).
     */
    public function friendlyGrants(CardInstance $card): array
    {
        return $this->friendlyGrantsByCardId[$card->cardId] ?? [];
    }

    /**
     * **363 / 054.1 — les restrictions d'une passive : `[]`, toujours, et c'est un ÉCART NOMMÉ.**
     *
     * Ce décrivant sert les plateaux **déclarés**, et la map qui répond ici est la seule des treize
     * qu'aucun **scénario** ne remplisse : le format JSON ne la porte pas, donc un plateau
     * pré-monté par `app:e2e:stage` n'interdit rien — le côté sûr, et un écart nommé plutôt que
     * caché. Un TEST, lui, la remplit comme les douze autres.
     *
     * Les parties réelles ne sont PAS concernées : elles lisent
     * `RiftboundPrintedCharacteristics`, qui répond depuis l'artefact.
     *
     * @return list<PassiveRestriction>
     */
    public function permissionRestrictions(string $cardId): array
    {
        return $this->restrictionsByCardId[$cardId] ?? [];
    }

    /** 370.1.b — un scénario déclaré ne remplace aucune instruction (`PrintedCharacteristics::chosenReplacements()`). */
    public function chosenReplacements(string $cardId): array
    {
        return [];
    }

    /** 370.1.b (task-207) — un scénario déclaré n'amplifie aucun -[M]. */
    public function mightReductionAmplifiers(string $cardId): array
    {
        return [];
    }

    /** 369.1 (task-202) — un scénario déclaré ne remplace aucune arrivée au Trash. */
    public function trashReplacements(string $cardId): array
    {
        return [];
    }

    /** 370.1.b (task-209) — un scénario déclaré ne remplace aucune création de jeton. */
    public function tokenCopyReplacements(string $cardId): array
    {
        return [];
    }

    /** 369.1 — un scénario déclaré ne remplace aucune procédure (`PrintedCharacteristics::procedureReplacements()`). */
    public function procedureReplacements(string $cardId): array
    {
        return [];
    }

    /**
     * 363 / 355.2.b — les accords déclarés, `[]` pour une carte que le scénario n'a pas nommée
     * (`PrintedCharacteristics` `#ce-quelle-accorde`).
     */
    public function permissionGrants(string $cardId): array
    {
        return $this->grantsByCardId[$cardId] ?? [];
    }

    /**
     * 370 — les Replacements de mort déclarés, `[]` pour une carte que le scénario n'a pas nommée
     * (`PrintedCharacteristics` `#ce-quelle-remplace`).
     */
    public function deathReplacements(string $cardId): array
    {
        return $this->deathReplacementsByCardId[$cardId] ?? [];
    }

    /** 204.4 (task-229) — un scénario déclaré ne taxe aucun Move : il n'en nomme aucune source. */
    public function appliedMoveCosts(string $cardId): array
    {
        return [];
    }

    /**
     * 713 — les Bonus Damage déclarés, `[]` pour une carte que le scénario n'a pas nommée
     * (`PrintedCharacteristics` `#ce-quelle-ajoute-a-un-deal`).
     */
    /** 430 (task-170) — aucun scénario ne déclare de bonus d'`[Add]`. */
    public function resourceBonuses(string $cardId): array
    {
        return [];
    }

    public function bonusDamageModifiers(string $cardId, bool $effectText = false): array
    {
        return $effectText ? [] : $this->bonusDamageByCardId[$cardId] ?? [];
    }

    /**
     * 383.1 — les amplificateurs déclarés, `[]` pour une carte que le scénario n'a pas nommée
     * (`PrintedCharacteristics` `#ce-quelle-amplifie`).
     */
    public function triggerAmplifiers(string $cardId): array
    {
        return $this->amplifiersByCardId[$cardId] ?? [];
    }

    /**
     * 824.1.b.1 — les accords de niveau déclarés, `[]` pour une carte que le scénario n'a pas
     * nommée (`PrintedCharacteristics` `#la-huitieme`).
     *
     * Chacun porte **son** seuil (`LevelGrant` `#pourquoi-pas-sur-la-carte`), donc un scénario qui
     * déclare deux niveaux sur une même carte les déclare avec deux prédicats distincts — c'est ce
     * qui rend un test de bande écrivable sans plateau.
     *
     * @return list<LevelGrant>
     */
    public function levelGrants(CardInstance $card): array
    {
        return $this->levelGrantsByCardId[$card->cardId] ?? [];
    }

    /**
     * 356.3 / 356.4 — les modificateurs déclarés, `[]` pour une carte que le scénario n'a pas
     * nommée (`PrintedCharacteristics` `#la-septieme`).
     *
     * @return list<CostModifier>
     */
    public function costModifiers(CardInstance $card): array
    {
        return $this->costModifiersByCardId[$card->cardId] ?? [];
    }

    /**
     * 150 — les classifications déclarées, `[]` pour une carte que le scénario n'a pas nommée.
     *
     * `[]` ne se lit pas « aucun type » mais « je ne sais pas », et les deux mènent au même
     * endroit : un modificateur de coût qui décrit un type ne trouve rien à quoi l'appliquer
     * (`PrintedCharacteristics` `#les-types`).
     *
     * @return list<string>
     */
    protected function printedCardTypesOf(CardInstance $card): array
    {
        return $this->typesByCardId[$card->cardId] ?? [];
    }

    /**
     * 356 — le coût déclaré, GRATUIT pour une carte que le scénario n'a pas nommée.
     *
     * Le vide y dit la même chose que partout dans cette classe — « le scénario ne l'a pas
     * déclaré » — et il est inoffensif : la 358.2 vérifie de toute façon ce que le pool couvre.
     */
    public function printedCostOf(CardInstance $card): CardCost
    {
        return $this->printedCostsByCardId[$card->cardId] ?? CardCost::printed(null, null);
    }

    /**
     * 150.2 — les tags déclarés, `[]` pour une carte que le scénario n'a pas nommée.
     *
     * Même lecture que `cardTypesOf()` ci-dessus, et même sens du vide : « je ne sais pas », dont
     * une contrainte de tag tire une non-correspondance (`PrintedCharacteristics` `#les-tags`).
     *
     * @return list<string>
     */
    protected function printedTagsOf(CardInstance $card): array
    {
        return $this->tagsByCardId[$card->cardId] ?? [];
    }

    /**
     * 359.2.c / 359.2.d — l'état d'entrée déclaré, `null` pour une carte que le scénario n'a pas
     * nommée.
     *
     * Le vide y dit **le défaut de la règle** et non « je ne sais pas », à la différence des deux
     * lectures ci-dessus : un scénario qui ne déclare rien décrit un plateau dont les unités
     * entrent épuisées, ce qui est exactement ce que la 359.2.c écrit
     * (`PrintedCharacteristics` `#letat-dentree`).
     */
    /** 187.9 — aucun montage à la main ne déclare de Battlefield-jeton (`PrintedCharacteristics` `#le-lieu-dentree`). */
    public function entryLocationTokenOf(CardInstance $card): ?string
    {
        return null;
    }

    public function entryStateOf(CardInstance $card): ?EntryState
    {
        return $this->entryStatesByCardId[$card->cardId] ?? null;
    }

    /**
     * 363 / 740.1.a — les accords d'entrée déclarés, `[]` pour une carte que le scénario n'a pas
     * nommée (`PrintedCharacteristics` `#les-accords-dentree`).
     *
     * @return list<FriendlyEntryState>
     */
    public function entryStateGrants(CardInstance $card): array
    {
        return $this->entryStateGrantsByCardId[$card->cardId] ?? [];
    }
}
