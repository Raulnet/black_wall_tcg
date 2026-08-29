<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\ContinuousGrant;
use App\Plugin\Riftbound\Game\Layers\FriendlyGrant;

/**
 * **363 — une capacité PASSIVE, lue une seule fois pour tous ceux qui la consultent.**
 *
 * ```
 * 363.       Passive Abilities are Abilities that apply as long as their source is on the board.
 * 477.3.     Arithmetic … the mathematics of increasing and decreasing the numeric values.
 * 740.1.a.   A "friendly" object is an object controlled by the same player.
 * 141.1.a.1. Units are at one of several Locations while on the Board: a Battlefield or their
 *            Base.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities …
 *            words like "here," "my," or "its."
 * ```
 *
 * <a id="un-seul-lecteur"></a>
 * ## Deux consommateurs, une lecture — le motif d'`EmpoweredAbility` mot pour mot
 *
 * | Qui | Ce qu'il en fait |
 * |---|---|
 * | `RiftboundEffectCompiler::assertStaticAbility()` | accepte la carte, ou refuse **par le nom** de ce que la passive demande |
 * | `RiftboundPrintedCharacteristics::friendlyGrants()` | rend les accords au `LayersResolver` à chaque lecture de Might |
 *
 * Le second **ne peut pas** appeler le compilateur : celui-ci dépend d'`UnitMight`, qu'implémente
 * `LayersResolver`, qui dépend de `PrintedCharacteristics` — le cycle se refermerait sur le
 * conteneur. Écrire la lecture deux fois est ce que `#jamais-deux-listes` refuse, donc elle vit
 * ici, sans aucune dépendance, et les deux l'appellent.
 *
 * <a id="ce-quelle-sert"></a>
 * ## UNE forme servie, et onze qui ne le sont pas — mesuré sur le corpus
 *
 * Les 167 cartes de `unsupported_ability: static` portent 284 capacités, et cette classe n'en
 * ouvre qu'une famille : le `modifier` **arithmétique** de Might, sans condition, visant **chaque
 * unité amie** (740.1.a), avec ou sans « *here* » (359.3.f.1). Tout le reste est refusé **par son
 * nom**, et chaque nom dit le travail qui l'ouvrirait — c'est le mouvement de la task-29
 * (`activated`, dix familles), de la task-35 (`conditional`, huit lignes) et de la task-41 tranche
 * 2 (`use_restriction`, trois lignes), pour la cinquième fois.
 *
 * <a id="pas-la-portee-self"></a>
 * ## ⚠️ La portée `self` n'est PAS ouverte, et le motif est mesuré plutôt que choisi
 *
 * « *I have +X [M]* » est la forme la plus fréquente du corpus — 14 nœuds à condition nulle — et
 * elle est refusée **en entier**, sous `static:target:self`. Trois mesures, et la troisième est
 * celle qui décide :
 *
 * - **treize des quatorze portent un montant DÉRIVÉ** (`stat_ref` sur les points, un `count` de
 *   Gear ou de tokens, un `binary` qui multiplie) : la 478-479 les refuserait de toute façon sous
 *   `static:amount:*`, et `LayersResolver` `#snapshotting` nomme déjà la dépendance comme sans
 *   producteur. Ouvrir la portée ne les ferait donc pas entrer ;
 * - **la quatorzième est `Crimson Pigeons`** (unl-154-219), dont le texte imprimé est « *I have +2
 *   [M] **while I'm attacking with another unit*** » et dont l'artefact ne porte **ni** condition
 *   **ni** durée conditionnelle : le `while` a été perdu au site que la tranche 1 tarife
 *   (`ModifierGrantParser::trailingClause`, 8 cartes après elle, `.agent/moteur.md#trailing-clause-tarife`
 *   la nomme). L'appliquer donnerait +2 **en permanence** à une unité que sa carte ne renforce
 *   qu'en attaquant accompagnée — c'est-à-dire appliquer **PLUS** que la carte, le sens NON SÛR que
 *   `#en-garde-incomplet` distingue depuis la task-23 et que la tranche 1 de cette task existait
 *   précisément pour éviter ;
 * - **et son artefact réparé serait refusé quand même** : le `while` deviendrait une condition que
 *   le ⚖️ n°1 n'accepte pas (`static:condition:*`). Refuser la forme aujourd'hui **anticipe** donc
 *   le refus juste, au lieu d'appliquer un bonus faux en attendant.
 *
 * Ce qui l'ouvrira n'est pas une ligne de moteur : c'est la grammaire du `while`, puis un prédicat
 * pour la condition qu'elle rendra lisible. `RiftboundPassiveAbilityTest` `#crimson-pigeons` tient
 * le refus **daté** — il rougit le jour où l'artefact change.
 *
 * <a id="lordre-des-refus"></a>
 * ## L'ORDRE des contrôles décide de ce qu'un rapport donne à LIRE
 *
 * Un refus se pose sur la **première** chose qui bloque, donc l'ordre choisit quelle ligne compte
 * une carte. Il est ici : la **sorte** du nœud, puis la **condition**, puis l'opération, la durée,
 * le montant, et enfin la cible.
 *
 * La sorte passe devant parce que les familles que la task-43 laisse hors périmètre sont des
 * **familles** et non des conditions : les 18 déclenchements que la grammaire range sous un
 * `static` (le `[Legion]` de `Darius, Executioner`) portent **tous** une condition
 * (`has_played_card_this_turn`), donc lire la condition d'abord les ferait disparaître dans une
 * ligne qui parle d'autre chose — et le dossier de la task demande de les **nommer**, pas de les
 * contourner. La cible passe en dernier pour la raison inverse : c'est la ligne la plus fine, et
 * elle ne doit compter que ce que rien d'autre n'explique.
 *
 * <a id="le-filtre"></a>
 * ## Le filtre est lu champ par champ, et un champ non lu REFUSE
 *
 * Le `filter` d'un `target` d'artefact porte onze champs ; trois sont servis (`FriendlyGrant`
 * `#trois-predicats-et-pas-un-filtre`) et tout autre champ non vide refuse la capacité sous
 * `static:target:filter:{champ}`. C'est la seule lecture sûre : un champ **ignoré** est un bonus
 * appliqué à des objets que la carte ne vise pas — `Soul Shepherd` (« *Your **token** units have
 * +1 [M]* ») renforcerait toutes les unités amies, et `Kinkou Temple` (« *Units here **with
 * [Tank]*** ») en ferait autant. Les deux sont mesurées et refusées.
 *
 * <a id="la-condition-na-aucun-occupant"></a>
 * ## ⚠️ Les trois prédicats du ⚖️ n°1 n'ont AUCUN occupant sur cette famille — mesuré
 *
 * Le ⚖️ n°1 (option A) autorisait `null`, `alone` (740.2.a), `ChampionZoneIsEmpty` (108.3) et
 * `is_at_battlefield` (141.1.a.1). Sur les **54** capacités `static` du corpus qui portent un
 * modificateur de Might hors Empowered, **aucune** ne porte l'un des trois : les vingt conditions
 * non nulles sont des `comparison` (l'XP d'un Legend, une ressource dépensée ce tour), des
 * `existence` (un compte de runes, une unité ennemie stunnée ici), des `logical` (attaquant ET
 * défenseur), un `is_buffed` et un `has_gained_xp_this_turn`.
 *
 * Ils ne sont donc **pas écrits**, et c'est ce que la task-04 a payé une fois en écrivant puis
 * retirant une machinerie sans entrée. `UnitIsAlone` ajoute une seconde raison, structurelle
 * celle-là : il demande `UnitMight::of()`, qu'implémente le `LayersResolver` — l'évaluer depuis une
 * passive ferait qu'un calcul de Might demanderait une Might, une fois par unité et par Cleanup.
 *
 * @see EmpoweredAbility     828 — l'autre famille de passives, conditionnée au statut
 * @see ContinuousGrantShape ce que les deux partagent : la forme du nœud
 * @see FriendlyGrant        ce qu'elle rend
 */
final class PassiveAbility
{
    /** Le préfixe de refus de cette famille (`ContinuousGrantShape` `#le-prefixe`). */
    private const PREFIX = 'static:';

    /** 740.1.a — « *a "friendly" object is an object controlled by the same player* ». */
    private const FRIENDLY = 'friendly';

    /** « *Other friendly units…* » — la portée que cette tranche sert, et la seule. */
    private const EACH = 'each';

    /** 141.1 — « *units* », le seul type que le corpus écrive sur cette famille. */
    private const UNIT = 'unit';

    /** 359.3.f.1 / 141.1.a.1 — « *here* » : la MÊME Location que la source de la capacité. */
    private const HERE = 'is_at_my_battlefield';

    /** 477.2 — la couche Ability d'une passive amie, bornée à la tranche 3 (`assertIsArithmetic`). */
    private const GRANT_KEYWORD = 'grant_keyword';

    /**
     * Les champs de `filter` que cette lecture SAIT honorer — tout autre champ non vide refuse
     * (`#le-filtre`).
     */
    private const READ_FILTERS = ['cardTypeIds', 'controller', 'excludes', 'namedConditions'];

    /**
     * **363 — ce que cette passive accorde aux AUTRES objets amis**, ou un refus qui nomme ce
     * qu'elle demanderait d'autre.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<FriendlyGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function friendlyGrantsIn(array $ability): array
    {
        $steps = ContinuousGrantShape::stepsOf($ability['modifier'] ?? null, self::PREFIX);

        // La SORTE d'abord (`#lordre-des-refus`) : `static:triggered`, `static:cost_modifier`,
        // `static:would_instead`… — les familles entières que la task-43 laisse hors périmètre, et
        // qui doivent se lire sous leur propre nom plutôt que sous la condition qu'elles portent
        // par ailleurs.
        foreach ($steps as $step) {
            ContinuousGrantShape::assertIsModifier($step, self::PREFIX);
        }

        // ⚖️ n°1 (option A) — la condition portée par la CAPACITÉ. `null` seul est servi, et les
        // vingt autres du corpus se lisent une par une dans le rapport
        // (`#la-condition-na-aucun-occupant`).
        $condition = $ability['condition'] ?? null;

        if ($condition !== null) {
            throw self::refuse('condition:'.self::conditionName($condition));
        }

        $grants = [];

        foreach ($steps as $step) {
            self::assertIsArithmetic($step);

            $grants[] = self::targetOf($step, ContinuousGrantShape::grantOf($step, self::PREFIX));
        }

        return $grants;
    }

    /**
     * **477.3 seulement — la couche ABILITY d'une passive amie est la tranche 3**, et elle est
     * refusée ici par son opération.
     *
     * ```
     * 477.2. Ability-Altering Effects … grant, remove, or replace the abilities of Game Objects.
     * 477.3. Arithmetic … the mathematics of increasing and decreasing the numeric values.
     * ```
     *
     * `ContinuousGrantShape` sait lire les **deux** couches — c'est ce que la famille de la 828 lui
     * demande depuis la task-41 —, donc sans ce refus « *Other friendly units here have [Assault]* »
     * (`Captain Farron`, ogn-015-298) entrerait **par accident** : le résolveur somme déjà les
     * accords de couche Ability (`LayersResolver` `#ability`), et la carte deviendrait exécutable
     * sans qu'aucune mesure ne l'ait annoncée.
     *
     * Ce n'est pas une limite de moteur mais une **borne de tranche**, et elle a un coût de règle :
     * un mot-clef accordé n'est pas qu'une Might. `[Ganking]` (810) est une permission de Move que
     * `KeywordsResolver` lit ailleurs, `[Tank]` (815) change l'assignation des dégâts et non le
     * Might (`MightKeyword` `#tank`), et le point fixe de la 476 devient observable dès qu'une
     * couche Ability dépend d'une Arithmetic. Les servir demande de mesurer les trois, ce qui est
     * exactement ce que la tranche 3 fait.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function assertIsArithmetic(array $step): void
    {
        if (($step['operation'] ?? null) === self::GRANT_KEYWORD) {
            throw self::refuse('operation:'.self::GRANT_KEYWORD);
        }
    }

    /**
     * **740.1.a / 359.3.f.1 — QUI cette passive vise**, réduit aux trois prédicats de
     * `FriendlyGrant`.
     *
     * @param array<string, mixed> $step
     *
     * @throws EffectNotCompilable
     */
    private static function targetOf(array $step, ContinuousGrant $grant): FriendlyGrant
    {
        $target = is_array($step['target'] ?? null) ? $step['target'] : [];
        $determiner = $target['determiner'] ?? null;

        // « *Other friendly units* » — la portée de cette tranche. `self` est refusé pour un motif
        // qui n'est pas une limite de moteur (`#pas-la-portee-self`), et tout autre déterminant
        // (`a`, `up_to`…) demanderait un choix, ce qu'une passive ne fait pas (363).
        if ($determiner !== self::EACH) {
            throw self::refuse('target:'.(is_string($determiner) ? $determiner : 'none'));
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $controller = $filter['controller'] ?? null;

        // 740.1.a — « *friendly* » est la seule portée que le résolveur sache collecter : il balaie
        // le Board du CONTRÔLEUR de l'objet visé (`LayersResolver` `#chaque-ami`). `null` veut dire
        // « les deux sièges » (`Trifarian War Camp`) et `enemy` vise d'en face — deux périmètres de
        // collecte que cette tranche n'écrit pas.
        if ($controller !== self::FRIENDLY) {
            throw self::refuse('target:each:'.(is_string($controller) ? $controller : 'any'));
        }

        // 355.9 — une zone, une référence ou une quantité sur le `target` d'une passive dirait
        // qu'elle DÉSIGNE, or la 363 la fait s'appliquer sans que personne choisisse.
        foreach (['zone', 'reference', 'quantity', 'bindingId'] as $field) {
            if (($target[$field] ?? null) !== null) {
                throw self::refuse('target:'.$field);
            }
        }

        self::assertNothingElseIsFiltered($filter);

        return new FriendlyGrant(
            $grant,
            self::unitsOnly($filter),
            self::excludesSource($filter),
            self::atSourceLocation($filter),
        );
    }

    /**
     * 141.1 — « *units* », ou rien : un type de plus refuse, parce qu'il vise autre chose que ce
     * que la couche 0 sait reconnaître (`PrintedCharacteristics` `#couche-zero`).
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function unitsOnly(array $filter): bool
    {
        $types = is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : [];

        if ($types === []) {
            return false;
        }

        if ($types === [self::UNIT]) {
            return true;
        }

        throw self::refuse('target:filter:cardTypeIds:'.implode('+', array_map(strval(...), $types)));
    }

    /**
     * « *Other* » — la 355.9 l'écrit `excludes.role: self`, et c'est la seule exclusion que le
     * corpus porte sur cette famille.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function excludesSource(array $filter): bool
    {
        $excludes = $filter['excludes'] ?? null;

        if ($excludes === null) {
            return false;
        }

        $role = is_array($excludes) ? ($excludes['role'] ?? null) : null;

        if ($role !== 'self') {
            throw self::refuse('target:filter:excludes:'.(is_string($role) ? $role : 'shape'));
        }

        return true;
    }

    /**
     * 359.3.f.1 / 141.1.a.1 — « *here* », que la grammaire écrit `is_at_my_battlefield` et que le
     * moteur lit comme une **Location** depuis la task-40 tranche 3
     * (`.agent/moteur.md#ici-lit-une-location`).
     *
     * Toute autre `namedCondition` refuse par son nom : `is_buffed`, `is_token`, `is_stunned` sont
     * des états que rien ne relit ici, et les servir à moitié renforcerait des unités que la carte
     * ne vise pas.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function atSourceLocation(array $filter): bool
    {
        $named = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];

        if ($named === []) {
            return false;
        }

        if ($named === [self::HERE]) {
            return true;
        }

        throw self::refuse('target:filter:namedConditions:'.implode('+', array_map(strval(...), $named)));
    }

    /**
     * **Un champ de filtre que cette lecture ne connaît pas REFUSE** (`#le-filtre`), et il est
     * cherché par son nom plutôt que par une liste de cas : un champ ajouté au schéma demain
     * refuserait tout seul, là où un `switch` l'aurait laissé passer en silence.
     *
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function assertNothingElseIsFiltered(array $filter): void
    {
        foreach ($filter as $field => $value) {
            if (in_array($field, self::READ_FILTERS, true)) {
                continue;
            }

            if ($value === null || $value === [] || $value === false) {
                continue;
            }

            throw self::refuse('target:filter:'.$field);
        }
    }

    /**
     * Comment le rapport NOMME une condition de capacité — sa sorte, et son identifiant quand elle
     * est nommée (740).
     *
     * @param mixed $condition
     */
    private static function conditionName(mixed $condition): string
    {
        if (!is_array($condition)) {
            return 'shape';
        }

        $kind = $condition['kind'] ?? null;

        if ($kind !== 'named') {
            return is_string($kind) ? $kind : 'shape';
        }

        $id = $condition['conditionId'] ?? null;

        return 'named:'.(is_string($id) ? $id : 'none');
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.$detail);
    }
}
