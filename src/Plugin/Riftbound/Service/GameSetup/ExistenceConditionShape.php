<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\AnOpenBattlefieldExists;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation;
use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\ControlsABattlefieldWithOccupants;
use App\Plugin\Riftbound\Game\Effect\Condition\ControlsAFacedownCard;
use App\Plugin\Riftbound\Game\Effect\Condition\CountComparison;
use App\Plugin\Riftbound\Game\Effect\Condition\CountMatches;
use App\Plugin\Riftbound\Game\Effect\Condition\Not;
use App\Plugin\Riftbound\Game\Effect\Condition\OpponentControlsABattlefield;
use App\Plugin\Riftbound\Game\Effect\Condition\UnitExists;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Layers\TriggeredKeyword;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\Play\TargetZone;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« *If you control two or more gear…* »** — la forme d'une condition d'EXISTENCE sur le Board,
 * lue une fois pour ses trois appelants.
 *
 * <a id="trois-appelants"></a>
 * ## Trois familles de refus, une seule grammaire
 *
 * | Appelant | Ce qu'il refuse sous | Carte du corpus |
 * |---|---|---|
 * | `RiftboundEffectCompiler::existencePredicate()` | `unsupported_node: conditional:existence:…` | `Dropboarder` |
 * | {@see PassiveAbility} | `unsupported_ability: static:condition:…` | `Trusty Ramhound` |
 * | {@see CostModifierShape} | `unsupported_ability: static:cost_modifier:condition:…` | `Keeper of Law` |
 *
 * Les trois posent **la même** question — « que contient le Board, et combien ? » — et la lire trois
 * fois aurait fait trois grammaires à tenir d'accord. Ce que le lecteur partagé ne sait pas est
 * **sous quel nom** refuser, d'où {@see UnreadableExistence} `#pourquoi-pas-effectnotcompilable`.
 *
 * <a id="deux-questions-un-lecteur"></a>
 * ## Il rend DEUX prédicats, et le déterminant décide lequel
 *
 * `determiner: a` est une **présence** ({@see UnitExists}), `at_least` / `exactly` / `at_most` un
 * **compte** ({@see CountMatches}). Les deux décrivent leur population par le même
 * {@see TargetRequirement} et la balaient par le même {@see BoardPopulation} — une existence est un
 * compte `≥ 1` —, donc le lecteur ne se dédouble qu'au dernier moment. C'est ce qui fait qu'un champ
 * ajouté à la contrainte profite aux deux sans qu'on y pense.
 *
 * **Le compte est arrivé par la task-84** ; jusque-là `at_least` était refusé sous
 * `existence:count`, et ce nom était exact : la forme demandait un NOMBRE que rien ne savait lire.
 *
 * <a id="borne"></a>
 * ## Ce qu'il accepte est BORNÉ par ce que le balayage sait réellement lire
 *
 * Un type, un contrôleur (740.1.a), un **état** (424.1.a / 415.1 / 416.2), le « *here* » de la
 * 359.3.f.1, l'exclusion du sujet (« *other* ») et un **nombre constant**. Tout le reste est refusé
 * **par son nom** plutôt qu'ignoré : un `tag` demande le corpus, une négation demande une absence
 * (740.2.a, que `UnitIsAlone` couvre seule), une zone nommée demande un balayage que le Board ne
 * fait pas, un `quantity` dérivé demande une lecture que la grammaire ne donne pas en constante.
 *
 * <a id="deux-facons-de-dire-ici"></a>
 * ## « *here* » s'écrit de DEUX façons dans le même nœud, et elles disent la même chose
 *
 * `Kennen, Keeper of Balance` porte `namedConditions: [is_stunned, is_at_my_battlefield]` **et**
 * `zone: {battlefield, location: self}` — la grammaire écrit la Location deux fois. Les deux sont
 * donc lues vers le **même** champ (`atSourceLocation`, 359.3.f.1), et une zone qui dirait autre
 * chose que « le Battlefield de la source » est refusée par son nom : accepter l'une en ignorant
 * l'autre laisserait passer un nœud dont les deux moitiés se contrediraient.
 *
 * <a id="la-zone-nest-pas-le-board"></a>
 * ## Une ZONE hors Board est refusée par son NOM, et lue avant tout le reste
 *
 * `Shadow Assassin` (ven-013-166, « *I enter ready if you have a card with my name in your trash* »)
 * décrit une population du **Trash**, que {@see BoardPopulation} ne balaie pas — il ne voit que les
 * deux Bases et les garnisons (141.1.a.1). Le refus porte donc `zone:trash` plutôt que le mot
 * `existence` d'une famille entière, et ce qui le débloquerait est un balayage de zone hors Board :
 * celui de `RiftboundTargetView` existe, mais une condition est lue depuis la **couche 0** et ne
 * peut pas en dépendre ({@see EntryStateShape} `#la-condition`) — ce serait la seconde dérivation
 * que ce dossier refuse partout. Un `sharesNameWithSource` reste par ailleurs un critère que rien
 * ne porte, et il refuse sous son propre nom.
 *
 * <a id="la-location-dun-evenement"></a>
 * ## ⚠️ Une Location peut venir d'un ÉVÉNEMENT, et celle-là est refusée
 *
 * `Might of Demacia` lit « *if you have 4+ units at **that** battlefield* » et sa zone porte
 * `reference.role: event_param` — le Battlefield que le déclenchement a nommé, pas celui de la
 * source. Le prédicat ne reçoit que le **sujet** (`BoardPredicate` `#le-sujet`), donc « *that* » n'a
 * ici aucun référent : le refus est `zone:role:event_param`, et ce qui le débloquerait est une
 * charge utile de Location dans `EmittedEvent` — la famille F de la task-71, pas une ligne ici.
 *
 * <a id="les-runes-passent-par-le-board"></a>
 * ## Les RUNES se comptent sans prédicat à part, et c'est mesuré
 *
 * « *if you control 7 or more runes* » (`Tomb-Raider Barbara`) est un `cardTypeIds: ['rune']`, et
 * une rune channelée vit **à la Base** (431.1) : le balayage du Board la trouve donc comme il trouve
 * une unité, sans qu'un `RuneCount` soit écrit. Le cadrage laissait la porte ouverte à un prédicat
 * de zone ; la mesure l'a refermée — `rune` est une classification du corpus au même titre que
 * `unit` (18 cartes), et le Rune Deck n'est pas le Board.
 */
final class ExistenceConditionShape
{
    /** 359.3.f.1 — « *here* », le seul `namedConditions` de Location que la grammaire écrive. */
    private const HERE = 'is_at_my_battlefield';

    /** Les déterminants qui demandent un COMPTE, dans l'ordre où le corpus les écrit. */
    private const COUNTS = ['at_least', 'exactly', 'at_most'];

    /** 141.1.a.1 — une **case** du Board, et non un objet posé dessus (`#un-battlefield-nest-pas-un-objet`). */
    private const BATTLEFIELD = 'battlefield';

    /** 107.3.c — une carte dans une Facedown Zone (`#une-carte-face-cachee`). */
    private const FACEDOWN = 'is_hidden_facedown';

    /**
     * Ce lecteur a-t-il quelque chose à dire de cette condition ? — sinon, l'appelant garde son
     * refus habituel.
     *
     * Elle ne LÈVE pas : « ce lecteur a-t-il quelque chose à dire » et « la forme est-elle valide »
     * sont deux questions, et les confondre ferait refuser sous ce nom des conditions qui ont déjà
     * le leur (`existence:tags`, `existence:reference`, la 740.2.a d'`UnitIsAlone`).
     *
     * **Trois portes, et la négation les ferme toutes** : une existence NIÉE est une absence, que
     * `UnitIsAlone` et `ChampionZoneIsEmpty` couvrent chacune sous leur propre forme — la lire ici
     * demanderait de dire ce qu'un `at_most` nié vaut, ce qu'aucune carte n'écrit.
     *
     * @param array<string, mixed>|null $condition
     */
    public static function reads(?array $condition): bool
    {
        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'existence') {
            return false;
        }

        // 170.11.c (task-227) — « *if there are no open battlefields* » : `#aucune-case-ouverte`.
        if (self::isNoOpenBattlefield($condition)) {
            return true;
        }

        if (($condition['negated'] ?? null) === true || ($condition['target']['reference'] ?? null) !== null) {
            return false;
        }

        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $filter = self::filterOf($condition);

        if (in_array($target['determiner'] ?? null, self::COUNTS, true)) {
            return true;
        }

        if (($target['determiner'] ?? null) !== 'a') {
            return false;
        }

        // Une présence n'entre que si elle porte un critère que le Board sache trancher : un état
        // (424.1.a, 415.1, 416.2), le « *here* » de la 359.3.f.1, un **TAG** du corpus (150.2,
        // task-122) ou un type de **Battlefield** (190.2, la seule population de cette famille qui
        // ne soit pas un objet posé sur le Board). Une présence NUE — « *a friendly Poro* » — n'en
        // porte aucun et garde le refus de son type.
        //
        // **Une zone NOMMÉE ouvre aussi la porte**, et c'est ce qui rend son refus lisible : sans
        // elle, « *a card with my name in your trash* » retomberait sur le mot `existence` d'une
        // famille entière au lieu de nommer le balayage qui lui manque (`#la-zone-nest-pas-le-board`).
        // 107.3.a (task-179) — « *if you control a facedown card* » (`Monster Harpoon`) : une carte
        // face cachée ne vit que dans une Facedown Zone, donc le critère suffit à borner la
        // population, zone écrite ou non (`#une-carte-face-cachee`).
        return self::stateIn($filter) !== null
            || in_array(self::FACEDOWN, self::namedConditionsIn($filter), true)
            || in_array(self::HERE, self::namedConditionsIn($filter), true)
            || self::printedTagsIn($filter) !== []
            || ($filter['cardTypeIds'] ?? null) === [self::BATTLEFIELD]
            || ($target['zone'] ?? null) !== null;
    }

    /**
     * Le prédicat, ou un {@see UnreadableExistence} qui nomme la forme (`#borne`).
     *
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(
        array $condition,
        PrintedCharacteristics $printed,
        bool $readsTheEventsLocation = false,
    ): BoardPredicate {
        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $filter = self::filterOf($condition);

        if (self::isNoOpenBattlefield($condition)) {
            return new Not(new AnOpenBattlefieldExists());
        }

        if (($condition['negated'] ?? null) === true) {
            // 740.2.a — « *no stunned unit* » est une ABSENCE, que `UnitIsAlone` compte pour la
            // seule forme qu'une carte écrive. Nier celle-ci demanderait de dire ce qu'un `false`
            // vaut quand le Board est vide, ce qu'aucune carte du corpus ne pose.
            throw new UnreadableExistence('negated');
        }

        if (($target['reference'] ?? null) !== null) {
            // 359.3.e.14.b — « *if this kills it* » parle du GESTE, pas d'une population.
            // <a id="ce-battlefield-nest-pas-une-existence"></a>
            // 190.4.a / 190.5 (task-227) — « *if you control THIS BATTLEFIELD* » n'arrive plus ici : la grammaire le
            // lisait « *s'il y a moi* » (une existence de la source, `reference: self`), ce qui perdait le CONTRÔLE en
            // silence et refusait la carte sur `reference`. Le contrôle est un état d'un JOUEUR sur une case (190.5),
            // jamais une population : c'est la condition nommée `controls_my_battlefield`, sur la case de la source
            // ({@see ControlledBattlefieldShape} `#le-battlefield-de-la-source`).
            throw new UnreadableExistence('reference');
        }

        // 107.3.c — « *if you control a facedown card at a battlefield* » : une Facedown Zone n'est
        // pas une Location (107.3.e), donc elle se lit AVANT `hereIn()`, qui refuserait sa zone
        // (`#une-carte-face-cachee`).
        if (in_array(self::FACEDOWN, self::namedConditionsIn($filter), true)) {
            return self::facedownCard($target, $filter);
        }

        // `#ton-trash` (task-194) — « *if you have a card with my name in your trash* » : le Trash du
        // contrôleur, balayé par `BoardPopulation` (`TargetZone::Trash`), lu avant tout le reste.
        $trash = self::trashPopulation($target, $filter);

        if ($trash !== null) {
            return ($target['determiner'] ?? null) === 'a'
                ? new UnitExists($trash, $printed, false)
                : throw new UnreadableExistence('zone:trash:determiner');
        }

        // `#la-zone-nest-pas-le-board` — la ZONE avant tout le reste : elle décide de ce qui est
        // balayé, donc un balayage qui n'existe pas doit se nommer avant le contenu qu'il aurait eu.
        // 383.2.a — « *that battlefield* » n'est lisible qu'à la DÉTECTION, et son appelant le dit
        // (`#la-location-dun-evenement`). Partout ailleurs le refus est inchangé.
        $atEventLocation = $readsTheEventsLocation && self::zoneNamesTheEvent($target);
        // `#dans-ta-base` (task-169) — la Base nommée se lit AVANT `hereIn()`, qui refuse toute zone
        // autre qu'un Battlefield ; elle est retirée de la cible une fois lue.
        $base = self::baseIn($target);

        if ($base !== null) {
            unset($target['zone']);
        }

        // 141.1.a.1 (task-182) — « *4 units AT BATTLEFIELDS* » (`Gutter Palace`) : tout Battlefield, la
        // Base exclue. La zone est retirée de la cible une fois lue, comme `#dans-ta-base`.
        $atBattlefields = self::atEveryBattlefield($target);

        if ($atBattlefields) {
            unset($target['zone']);
        }

        $here = $atEventLocation ? false : self::hereIn($target, $filter);
        $determiner = $target['determiner'] ?? null;

        // 190.2 — « *if an opponent controls a battlefield* » : une CASE et non un objet
        // (`#un-battlefield-nest-pas-un-objet`).
        if (($filter['cardTypeIds'] ?? null) === [self::BATTLEFIELD]) {
            return self::battlefieldControl($filter, $determiner, $here, $printed);
        }

        $requirement = new TargetRequirement(
            self::typesIn($filter),
            self::controllerIn($filter),
            atSourceLocation: $here,
            state: self::stateIn($filter),
            tags: self::tagsIn($filter),
            atBattlefield: $atBattlefields,
            atBase: $base !== null,
            baseOwner: $base === null ? null : $base[0],
            keyword: self::keywordIn($filter),
        );

        $excludes = self::excludesSubjectIn($filter);

        if ($determiner === 'a') {
            if ($atEventLocation) {
                // 355.9 — une PRÉSENCE bornée au lieu du fait n'a **aucun occupant** au corpus, et
                // l'écrire demanderait le même champ sur `UnitExists`. Refusée par son nom plutôt
                // qu'ignorée : une population non bornée dirait PLUS que la carte.
                throw new UnreadableExistence('zone:role:event_param:presence');
            }

            return new UnitExists($requirement, $printed, $excludes);
        }

        $comparison = is_string($determiner) ? CountComparison::tryFrom($determiner) : null;

        if ($comparison === null) {
            // 355.13 — un `each` ou un déterminant absent ne dit pas COMBIEN, et le nommer
            // « compte » enverrait chercher le mauvais travail.
            throw new UnreadableExistence('determiner:' . (is_string($determiner) ? $determiner : 'none'));
        }

        return new CountMatches(
            $requirement,
            $comparison,
            self::quantityIn($target),
            $excludes,
            new BoardPopulation($printed),
            // 383.2.a — la population est bornée au Battlefield du FAIT, dont la Location arrive à
            // la détection ({@see \App\Plugin\Riftbound\Game\Effect\Condition\EventLocatedPredicate}).
            $atEventLocation,
        );
    }

    /**
     * <a id="ton-trash"></a>
     * **108.2.d / 132.1 — « *if you have a card with my name in your trash* »** (`Shadow Assassin`, task-194) : une
     * PRÉSENCE dans le Trash du contrôleur (740.1.a — « *your* »), la seule zone hors Board qu'une existence balaie.
     * Rend `null` quand la zone n'est pas un Trash. Seuls trois critères se lisent sur une carte au Trash — une
     * classification, le camp AMI (la zone le dit déjà, 108.2.d : personne ne contrôle une carte au Trash) et le
     * nom de la source ({@see TargetRequirement} `#du-nom-de-la-source`) ; tout autre critère, un autre
     * propriétaire ou un autre déterminant refusent par leur nom (`zone:trash:…`).
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function trashPopulation(array $target, array $filter): ?TargetRequirement
    {
        $zone = $target['zone'] ?? null;

        if (!is_array($zone) || ($zone['zoneId'] ?? null) !== TargetZone::Trash->value) {
            return null;
        }

        if ((is_array($zone['owner'] ?? null) ? ($zone['owner']['role'] ?? null) : null) !== 'controller') {
            throw new UnreadableExistence('zone:trash:owner');
        }

        foreach ($filter as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'controller', 'sharesNameWithSource'], true)
                && $value !== null && $value !== [] && $value !== false
            ) {
                throw new UnreadableExistence('zone:trash:filter:' . $field);
            }
        }

        if (!in_array($filter['controller'] ?? null, [null, 'friendly'], true)) {
            throw new UnreadableExistence('zone:trash:filter:controller');
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));

        return new TargetRequirement(
            $types,
            zone: TargetZone::Trash,
            sharesNameWithSource: ($filter['sharesNameWithSource'] ?? false) === true,
        );
    }

    /**
     * <a id="une-carte-face-cachee"></a>
     * **107.3.c — « *if you control a facedown card at a battlefield* »** (`Mushroom Pouch`,
     * task-149), lu par {@see ControlsAFacedownCard} : une Facedown Zone n'est pas une Location
     * (107.3.e), donc {@see BoardPopulation} ne la balaie pas.
     *
     * **La seule forme lue est celle que le corpus écrit** — « *a* », le camp AMI, la zone
     * `battlefield` sans lieu nommé, et rien d'autre dans le filtre. Tout le reste refuse par son
     * nom (`facedown:{champ}`), zéro occupant chacun : un camp ennemi demanderait de lire une carte
     * PRIVÉE de l'adversaire (107.3.f), un compte ou un type une caractéristique d'une carte que
     * seul son contrôleur connaît.
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function facedownCard(array $target, array $filter): BoardPredicate
    {
        if (($target['determiner'] ?? null) !== 'a') {
            throw new UnreadableExistence('facedown:determiner');
        }

        if (self::controllerIn($filter) !== TargetController::Friendly) {
            throw new UnreadableExistence('facedown:controller');
        }

        $zone = $target['zone'] ?? null;

        // 107.3.a — sans zone écrite (« *a facedown card* », `Monster Harpoon`, task-179), la
        // population est la même : une carte face cachée n'est que dans une Facedown Zone, et toute
        // Facedown Zone est celle d'un Battlefield.
        if ($zone !== null
            && (!is_array($zone) || ($zone['zoneId'] ?? null) !== ZoneId::Battlefield->value || ($zone['location'] ?? null) !== null)
        ) {
            throw new UnreadableExistence('facedown:zone');
        }

        // 359.3.f.1 (task-223) — « *if you control a facedown card HERE* » (`Evelynn, In Control`) : la Facedown Zone
        // du Battlefield de la source, et elle seule ; « *here* » EST le lieu, donc une zone écrite en plus dirait deux
        // lieux (`ControlsAFacedownCard` `#ici`).
        $here = self::namedConditionsIn($filter) === [self::FACEDOWN, self::HERE];

        if ($here && $zone !== null) {
            throw new UnreadableExistence('facedown:zone');
        }

        if ((!$here && self::namedConditionsIn($filter) !== [self::FACEDOWN]) || ($filter['cardTypeIds'] ?? []) !== []
            || self::printedTagsIn($filter) !== []
        ) {
            throw new UnreadableExistence('facedown:filter');
        }

        foreach (['lacksTags', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons'] as $f) {
            $value = $filter[$f] ?? null;

            if ($value !== null && $value !== [] && $value !== false) {
                throw new UnreadableExistence('facedown:filter');
            }
        }

        return new ControlsAFacedownCard(here: $here);
    }

    /**
     * <a id="aucune-case-ouverte"></a>
     * **170.11.c — « *if there are no open battlefields* »** (`Demon Shade` rad-102-167, task-227) : la SEULE absence
     * que ce lecteur sache nier hors de la 740.2.a, parce que sa population est une liste de CASES que le Board énumère
     * toutes — un `false` y a donc un sens sur tout Board, y compris celui où aucune case n'est ouverte, ce qui est
     * exactement le cas que la carte nomme ({@see AnOpenBattlefieldExists} `#la-lecture-de-la-destination`). Tout
     * autre critère sur la case refuse comme avant.
     *
     * @param array<string, mixed>|null $condition
     */
    private static function isNoOpenBattlefield(?array $condition): bool
    {
        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $rest = array_filter(
            $filter,
            static fn (mixed $value, string $key): bool => !in_array($key, ['cardTypeIds', 'namedConditions'], true)
                && $value !== null && $value !== [],
            \ARRAY_FILTER_USE_BOTH,
        );

        return ($condition['negated'] ?? null) === true && ($target['determiner'] ?? null) === 'a'
            && ($target['reference'] ?? null) === null && ($target['zone'] ?? null) === null
            && ($filter['cardTypeIds'] ?? null) === [self::BATTLEFIELD]
            && ($filter['namedConditions'] ?? null) === ['is_open'] && $rest === [];
    }

    /**
     * <a id="un-battlefield-nest-pas-un-objet"></a>
     * **190.2 — « *if an opponent controls a battlefield* »**, la seule population de cette famille
     * qui ne soit pas un objet posé sur le Board.
     *
     * Un Battlefield est une **case** (141.1.a.1), donc {@see BoardPopulation} ne le trouve jamais :
     * un `cardTypeIds: ['battlefield']` balayé là rendrait **toujours zéro**, sans erreur et sans
     * trace. Ce qui répond est un prédicat à lui ({@see OpponentControlsABattlefield}), et tout ce
     * que ce lecteur ne sait pas y porter refuse par son nom — le camp AMI (aucun occupant, et ce
     * serait « *you control a battlefield* », que 190.4 rend vrai autrement), un COMPTE, un
     * « *here* », et le seul état qu'une case puisse porter.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function battlefieldControl(
        array $filter,
        mixed $determiner,
        bool $here,
        PrintedCharacteristics $printed,
    ): BoardPredicate {
        if ($determiner !== 'a') {
            throw new UnreadableExistence(
                'battlefield:determiner:' . (is_string($determiner) ? $determiner : 'none'),
            );
        }

        // 170.11.a (task-199) — « *a battlefield with exactly two units there* » : la case est bornée par ce
        // qui l'OCCUPE (`containsFilter` + `containsCount`, CardAst 2.174), lu pour les deux camps
        // ({@see ControlsABattlefieldWithOccupants} `#une-case-et-ses-occupants`).
        if (is_array($filter['containsFilter'] ?? null)) {
            return self::battlefieldWithOccupants($filter, $here, $printed);
        }

        if (self::controllerIn($filter) !== TargetController::Enemy) {
            // 190.2.b — le corpus n'écrit que « *an opponent controls* ». Un camp ami se lirait sur
            // le contrôle d'une case qu'on tient déjà, ce qu'aucune carte ne demande.
            throw new UnreadableExistence(
                'battlefield:controller:' . (is_string($filter['controller'] ?? null) ? $filter['controller'] : 'none'),
            );
        }

        if ($here || self::stateIn($filter) !== null || self::printedTagsIn($filter) !== []) {
            throw new UnreadableExistence('battlefield:filter');
        }

        return new OpponentControlsABattlefield();
    }

    /**
     * **190.2 / 170.11.a — un Battlefield d'un camp, borné par le COMPTE de ses occupants** (task-199).
     *
     * Le camp doit être nommé (190.2.b : une case sans contrôleur n'est d'aucun camp), le compte doit
     * être écrit (`containsCount`), et la population des occupants se lit par les mêmes lecteurs
     * qu'une existence — type, contrôleur. Tout autre critère, sur la case ou sur ses occupants,
     * refuse par son nom (`battlefield:occupants:…`) : l'ignorer compterait PLUS que la carte.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function battlefieldWithOccupants(
        array $filter,
        bool $here,
        PrintedCharacteristics $printed,
    ): BoardPredicate {
        $camp = self::controllerIn($filter)
            ?? throw new UnreadableExistence('battlefield:occupants:controller:none');
        $count = is_array($filter['containsCount'] ?? null) ? $filter['containsCount'] : null;
        $comparison = $count === null || !is_string($count['determiner'] ?? null)
            ? null
            : CountComparison::tryFrom($count['determiner']);

        if ($comparison === null || !is_int($count['amount'] ?? null)) {
            // « *a battlefield where you have units* » sans compte : une présence, qu'aucune
            // condition du corpus n'écrit (le Move de `Shadow Dash` la lit comme destination).
            throw new UnreadableExistence('battlefield:occupants:count');
        }

        if ($here || self::stateIn($filter) !== null || self::printedTagsIn($filter) !== []) {
            throw new UnreadableExistence('battlefield:filter');
        }

        $contains = is_array($filter['containsFilter']) ? $filter['containsFilter'] : [];

        foreach ($contains as $field => $value) {
            if (!in_array($field, ['cardTypeIds', 'controller'], true)
                && $value !== null && $value !== [] && $value !== false
            ) {
                throw new UnreadableExistence('battlefield:occupants:filter:' . $field);
            }
        }

        return new ControlsABattlefieldWithOccupants(
            $camp,
            new TargetRequirement(self::typesIn($contains), self::controllerIn($contains)),
            $comparison,
            $count['amount'],
            new BoardPopulation($printed),
        );
    }

    /**
     * **150.2 — les TAGS que la population exige**, traduits en `originId` une fois, à la
     * compilation ({@see TagVocabulary} `#deux-ecritures-dun-meme-tag`).
     *
     * **Un tag hors du dictionnaire fermé REFUSE**, la stance de la task-113 mot pour mot : le
     * slugifier quand même donnerait une population **vide** — une condition toujours fausse, sans
     * erreur et sans trace.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws UnreadableExistence
     */
    private static function tagsIn(array $filter): array
    {
        $tags = [];

        foreach (self::printedTagsIn($filter) as $printed) {
            $originId = TagVocabulary::originIdOf($printed);

            if ($originId === null) {
                throw new UnreadableExistence('filter:tags:' . $printed);
            }

            $tags[] = $originId;
        }

        return $tags;
    }

    /**
     * Les étiquettes telles que la carte les IMPRIME, avant toute traduction — la lecture que
     * `reads()` fait pour décider si elle a quelque chose à dire.
     *
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private static function printedTagsIn(array $filter): array
    {
        $tags = is_array($filter['tags'] ?? null) ? $filter['tags'] : [];

        return array_values(array_filter($tags, is_string(...)));
    }

    /**
     * Le nombre que la carte IMPRIME — une constante, jamais une valeur dérivée.
     *
     * Un `quantity` dont le `kind` n'est pas `constant` (un `stat_ref`, un `count`) demanderait une
     * seconde lecture du plateau **dans** la condition, c'est-à-dire une comparaison de deux
     * populations : c'est `conditional:comparison` et sa propre famille de refus, pas un compte.
     *
     * @param array<string, mixed> $target
     *
     * @throws UnreadableExistence
     */
    private static function quantityIn(array $target): int
    {
        $quantity = is_array($target['quantity'] ?? null) ? $target['quantity'] : null;
        $kind = $quantity === null ? null : ($quantity['kind'] ?? null);

        if ($kind !== 'constant' || !is_int($quantity['amount'] ?? null)) {
            throw new UnreadableExistence('quantity:' . (is_string($kind) ? $kind : 'none'));
        }

        return $quantity['amount'];
    }

    /**
     * « *other* » — la 355.9 l'écrit `excludes.role: self`, et c'est la seule exclusion que le
     * corpus porte sur une condition d'existence ({@see CountMatches} `#other`).
     *
     * ⚠️ **Un `excludes` qui cite une LIAISON n'est pas celui-là** : c'est la forme de la 740.2.a
     * (« *alone* »), que `RiftboundEffectCompiler::aloneOrRefuse()` lit avec sa seconde référence.
     * La confondre avec « *other* » exclurait la source là où la carte exclut une cible déjà choisie.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function excludesSubjectIn(array $filter): bool
    {
        $excludes = $filter['excludes'] ?? null;

        if ($excludes === null) {
            return false;
        }

        $role = is_array($excludes) ? ($excludes['role'] ?? null) : null;

        if ($role !== 'self') {
            throw new UnreadableExistence('excludes:' . (is_string($role) ? $role : 'shape'));
        }

        return true;
    }

    /**
     * @param array<string, mixed> $condition
     *
     * @return array<string, mixed>
     */
    private static function filterOf(array $condition): array
    {
        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];

        return is_array($target['filter'] ?? null) ? $target['filter'] : [];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private static function namedConditionsIn(array $filter): array
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        return array_values(array_filter($named, is_string(...)));
    }

    /**
     * L'unique état du filtre, ou `null` — et **deux** états sont un refus, jamais une fusion.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function stateIn(array $filter): ?TargetState
    {
        $found = null;

        foreach (self::namedConditionsIn($filter) as $named) {
            $state = TargetState::tryFrom($named);

            if ($state === null) {
                continue;
            }

            if ($found !== null) {
                // Deux états sur une même population (« *ready et stunned* ») décriraient une
                // conjonction que `TargetRequirement` ne porte pas : un champ, un état.
                throw new UnreadableExistence('state:' . $named);
            }

            $found = $state;
        }

        return $found;
    }

    /**
     * <a id="un-mot-clef-de-la-population"></a>
     * **830.3 — « *a friendly gear WITH [DEPLOY]* »** (task-222, `Overloaded Traveler`, `Jarvan IV`) : UN mot-clef de la
     * famille déclenchée, une caractéristique que `BoardPopulation` relit à travers les couches (`KeywordsResolver`).
     * Plusieurs, ou un mot-clef d'une autre famille, refusent par leur nom (`filter:hasKeywordIds`).
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function keywordIn(array $filter): ?TriggeredKeyword
    {
        $ids = $filter['hasKeywordIds'] ?? null;

        if ($ids === null || $ids === []) {
            return null;
        }

        $keyword = is_array($ids) && count($ids) === 1 && is_string($ids[array_key_first($ids)] ?? null)
            ? TriggeredKeyword::tryFrom($ids[array_key_first($ids)])
            : null;

        return $keyword ?? throw new UnreadableExistence('filter:hasKeywordIds');
    }

    /**
     * **359.3.f.1** — la population est-elle bornée à la Location de la source (`#deux-facons-de-dire-ici`) ?
     *
     * @param array<string, mixed> $target
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function hereIn(array $target, array $filter): bool
    {
        // `#la-zone-nest-pas-le-board` — lue en PREMIER : ce qu'une zone hors Board coûte est un
        // balayage entier, donc elle se nomme avant les champs du filtre qu'elle rend illisibles.
        $zoneSaysHere = self::zoneSaysHere($target);
        $here = false;

        foreach (self::namedConditionsIn($filter) as $named) {
            if (TargetState::tryFrom($named) !== null) {
                continue;
            }

            if ($named === self::HERE) {
                $here = true;

                continue;
            }

            throw new UnreadableExistence('named:' . $named);
        }

        // `tags` a quitté cette liste avec la task-122 : {@see BoardPopulation} les lit désormais
        // (150.2). Les cinq autres décrivent une population que rien ne sait balayer, et
        // `sharesNameWithSource` compare deux NOMS de carte, ce qu'aucun champ ne porte.
        foreach (['lacksTags', 'lacksNamedConditions', 'statComparisons', 'sharesNameWithSource'] as $f) {
            $value = $filter[$f] ?? null;

            if ($value !== null && $value !== [] && $value !== false) {
                throw new UnreadableExistence('filter:' . $f);
            }
        }

        // 830.3 (task-222) — `#un-mot-clef-de-la-population` : lu par `keywordIn()`, qui refuse ce qu'il ne sait pas lire.
        self::keywordIn($filter);

        return $zoneSaysHere || $here;
    }

    /**
     * <a id="dans-ta-base"></a>
     * **141.1.a.1 / 198.1 — « *two or more other units IN YOUR BASE* »** (`Xin Zhao, Vigilant`,
     * task-169) : la population est bornée aux Bases, la seconde Location d'une unité
     * ({@see TargetRequirement} `#dans-une-base`), et « *your* » nomme celle du contrôleur de la
     * capacité (740.1.a). Rend `null` quand la zone n'est pas une Base, `[null]` pour « *a base* »,
     * `[Friendly]` pour « *your base* » ; un autre possesseur LÈVE par son nom — aucune carte ne
     * l'écrit, et le lire comme « n'importe laquelle » compterait des unités que la carte ne nomme pas.
     *
     * @param array<string, mixed> $target
     *
     * @return array{0: TargetController|null}|null
     *
     * @throws UnreadableExistence
     */
    private static function baseIn(array $target): ?array
    {
        $zone = $target['zone'] ?? null;

        if (!is_array($zone) || ($zone['zoneId'] ?? null) !== ZoneId::Base->value) {
            return null;
        }

        $owner = $zone['owner'] ?? null;

        if ($owner === null) {
            return [null];
        }

        $role = is_array($owner) ? ($owner['role'] ?? null) : null;

        if ($role !== 'controller' || ($zone['location'] ?? null) !== null) {
            throw new UnreadableExistence('zone:base:owner:' . (is_string($role) ? $role : 'shape'));
        }

        return [TargetController::Friendly];
    }

    /**
     * **141.1.a.1 — la zone dit-elle « *at battlefields* », tous et aucun en particulier ?** (task-182)
     *
     * La grammaire l'écrit `zoneId: battlefield`, sans `location` et `allLocations: true`. Elle ne LÈVE
     * pas : toute autre forme garde la lecture de `zoneSaysHere()` et ses refus.
     *
     * @param array<string, mixed> $target
     */
    private static function atEveryBattlefield(array $target): bool
    {
        $zone = $target['zone'] ?? null;

        return is_array($zone) && ($zone['zoneId'] ?? null) === ZoneId::Battlefield->value
            && ($zone['location'] ?? null) === null && ($zone['allLocations'] ?? null) === true
            && ($zone['owner'] ?? null) === null;
    }

    /**
     * **383.2.a — la zone nomme-t-elle le Battlefield du FAIT ?** (« *that battlefield* »)
     *
     * Elle ne LÈVE pas, la stance de `reads()` : c'est l'appelant qui décide s'il a le droit de la
     * lire, et `zoneSaysHere()` garde son refus pour tous les autres.
     *
     * @param array<string, mixed> $target
     */
    private static function zoneNamesTheEvent(array $target): bool
    {
        $zone = $target['zone'] ?? null;
        $location = is_array($zone) ? ($zone['location'] ?? null) : null;
        $reference = is_array($location) ? ($location['reference'] ?? null) : null;

        return is_array($zone) && ($zone['zoneId'] ?? null) === ZoneId::Battlefield->value
            && is_array($reference) && ($reference['role'] ?? null) === 'event_param';
    }

    /**
     * La zone dit-elle « le Battlefield de la source », ou refuse-t-elle (`#la-location-dun-evenement`) ?
     *
     * @param array<string, mixed> $target
     *
     * @throws UnreadableExistence
     */
    private static function zoneSaysHere(array $target): bool
    {
        $zone = $target['zone'] ?? null;

        if ($zone === null) {
            return false;
        }

        $zoneId = is_array($zone) ? ($zone['zoneId'] ?? null) : null;

        if ($zoneId !== ZoneId::Battlefield->value) {
            throw new UnreadableExistence('zone:' . (is_string($zoneId) ? $zoneId : 'malformed'));
        }

        // `$zone` est nécessairement un tableau ici : un `zoneId` lisible l'implique.
        $location = $zone['location'] ?? null;
        $role = is_array($location) ? (($location['reference'] ?? [])['role'] ?? null) : null;

        if ($role !== 'self') {
            // Le ZONE est lisible et c'est le RÔLE qui ne l'est pas — un `event_param` nomme un
            // Battlefield que ce prédicat ne reçoit pas (`#la-location-dun-evenement`).
            throw new UnreadableExistence('zone:role:' . (is_string($role) ? $role : 'none'));
        }

        return true;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     *
     * @throws UnreadableExistence
     */
    private static function typesIn(array $filter): array
    {
        $types = array_values(array_map(
            strval(...),
            is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [],
        ));

        if ($types === []) {
            // 150.2 (task-122) — un **TAG** dit QUOI chercher aussi bien qu'un type : « *another
            // Dragon* » décrit sa population par étiquette, et le corpus ne lui donne aucun type.
            if (self::printedTagsIn($filter) !== []) {
                return [];
            }

            // <a id="quelque-chose-dans-un-etat"></a>
            // 442.2 (task-196) — « *if you control something that's [Empowered]* » (`Shock Blast`) : un
            // ÉTAT du Board dit QUOI chercher aussi bien qu'un type — tout Game Object qui le porte,
            // Legend comprise ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation}
            // `#quelque-chose`).
            if (self::stateIn($filter) !== null) {
                return [];
            }

            // Un filtre sans type ni tag ne dit pas QUOI chercher, et le supposer l'écrirait.
            throw new UnreadableExistence('filter:no_type');
        }

        return $types;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function controllerIn(array $filter): ?TargetController
    {
        $raw = $filter['controller'] ?? null;

        if ($raw === null) {
            return null;
        }

        return (is_string($raw) ? TargetController::tryFrom($raw) : null)
            ?? throw new UnreadableExistence('controller:' . (is_string($raw) ? $raw : 'malformed'));
    }
}
