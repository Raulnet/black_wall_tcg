<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\GrantedPermission;
use App\Plugin\Riftbound\Game\Layers\PassiveGrant;
use App\Plugin\Riftbound\Game\Play\CardCost;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« *You may play me to an occupied enemy battlefield* »** (355.2.b) — la SECONDE grammaire d'une
 * permission accordée, et elle rend exactement le même fait que la première.
 *
 * ```
 * 355.2.b.  Some Game Effects may grant players permission to play Units to locations that are not
 *           normally Valid. Such locations become Valid for the purposes of Playing the Unit.
 * 170.11.a. Battlefields can be "occupied." This means they have a Unit present.
 * 170.11.c. Battlefields can be "open." This means they are unoccupied and uncontrolled.
 * 190.2.b.  A Battlefield is Controlled by a specific player or Controlled by no one.
 * ```
 *
 * <a id="deux-grammaires-un-fait"></a>
 * ## Deux écritures, un seul lecteur en aval
 *
 * `Miss Fortune, Buccaneer` (ogn-193-298) écrit les DEUX sur la même carte, et c'est la mesure qui
 * ferme la question :
 *
 * | Ce que la carte imprime | Ce que la grammaire écrit | Qui le lit |
 * |---|---|---|
 * | « *Friendly units may be played to open battlefields* » | un `modifier` `grant_permission`, `permissionId: play_to_open_battlefield` | {@see PassiveAbility::permissionGrantsIn()} |
 * | « *You may play me to an open battlefield* » | un `modifier` **`optional`** enveloppant une action `play` vers une Location **décrite** | cette classe |
 *
 * Le fait imprimé est le même (355.2.b), donc {@see GrantedPermission} ne se dédouble pas et
 * {@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} ne sait pas laquelle des deux portes a
 * servi — c'est la stance du schéma CardAst 2.161, « une représentation pour deux grammaires »,
 * appliquée ici au LECTEUR plutôt qu'à l'artefact : la grammaire n'a pas bougé, et rien ne
 * l'oblige à bouger pour qu'un seul vocabulaire arrive au moteur.
 *
 * <a id="la-location-est-decrite"></a>
 * ## Ce qui est lu est une LOCATION décrite, et le vocabulaire est fermé
 *
 * La seconde écriture ne nomme aucun droit : elle décrit la case par un filtre
 * (`cardTypeIds: ['battlefield']` plus un contrôle et un `is_open`), et c'est ce filtre qu'il faut
 * traduire. Deux formes seulement sont admises, chacune citant sa règle, et **toute autre refuse
 * par son nom** — traduire un filtre qu'on ne comprend qu'à moitié ouvrirait une case que la carte
 * n'a pas nommée, ce que la 054.1 ne rattraperait pas.
 *
 * <a id="rien-nest-stocke"></a>
 * **Rien n'est stocké** : ce qui est rendu est un {@see PassiveGrant} `sourceOnly`, relu de
 * l'artefact à chaque question (363, et la 002 pour une carte encore en MAIN — `PlayPermissions`
 * `#deux-origines`). Aucun schéma ne monte.
 */
final class OptionalPlayShape
{
    /** Le préfixe de refus de cette famille — celui que la couverture portait déjà d'un mot. */
    public const PREFIX = 'static:optional:';

    /** 170.11.c — le `namedConditions` par lequel la grammaire écrit « *open* ». */
    private const OPEN = 'is_open';

    /** 141.1.a.1 — le seul type qu'une Location décrite puisse porter. */
    private const BATTLEFIELD = 'battlefield';

    /**
     * Cette capacité est-elle un « *You may …* » statique ? — sinon, l'appelant garde sa route
     * habituelle (la passive amie, la restriction, l'accord nommé).
     *
     * Elle ne LÈVE pas, la stance d'{@see ExistenceConditionShape::reads()} : « ce lecteur a-t-il
     * quelque chose à dire » et « la forme est-elle lisible » sont deux questions.
     *
     * @param array<string, mixed> $ability
     */
    public static function isOptionalPlay(array $ability): bool
    {
        $modifier = $ability['modifier'] ?? null;

        return is_array($modifier) && ($modifier['kind'] ?? null) === 'optional';
    }

    /**
     * **355.2.b — le droit que ce « *you may play me* » accorde**, ou un refus qui nomme le
     * chantier.
     *
     * L'ordre des refus est celui de {@see PassiveAbility} : la **forme** d'abord (ce n'est pas un
     * `play`, il vient d'une autre zone, il porte un coût alternatif), la **Location** ensuite.
     * Un coût alternatif est lu AVANT la zone dont il vient, parce que c'est lui le chantier :
     * `Undying Legion` (unl-025-219) joue depuis le Trash comme un `[Flow]` (829) mais sous la
     * condition d'un `[Legion]` (111, 812.1.c), et {@see \App\Plugin\Riftbound\Game\Play\AlternatePlayCost}
     * ne porte aujourd'hui aucune condition — nommer sa zone enverrait chercher le mauvais travail.
     *
     * @param array<string, mixed> $ability
     *
     * @return list<PassiveGrant>
     *
     * @throws EffectNotCompilable
     */
    public static function permissionGrantsIn(array $ability): array
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $effect = is_array($modifier['effect'] ?? null) ? $modifier['effect'] : [];

        if (($effect['kind'] ?? null) !== 'action' || ($effect['effectId'] ?? null) !== 'play') {
            throw self::refuse('effect:'.(is_string($effect['effectId'] ?? null) ? $effect['effectId'] : 'shape'));
        }

        // 366.1 / 812.1.c (task-179) — la forme LUE de `Undying Legion` n'accorde aucun droit de
        // Location : c'est une ORIGINE et un coût, que l'offre du Trash relit par
        // `legionTrashCostOf()`. Elle ne rend donc rien ici.
        if (self::legionTrashCostOf($ability) !== null) {
            return [];
        }

        // 420.1.a / 366.1 (task-202) — « *You may play cards from your trash* » : une ORIGINE ouverte à toutes
        // les cartes du Trash du contrôleur, que l'offre du Trash relit (`#le-trash-ouvert`). Aucun droit de
        // Location, donc rien ici.
        if (self::opensTrashToPlay($ability)) {
            return [];
        }

        if (($effect['alternateCost'] ?? null) !== null) {
            // 829.1.c.1 / 812.1.c — un coût qui REMPLACE l'imprimé, sous la condition d'un
            // `[Legion]`. `AlternatePlayCost` n'a qu'une valeur et aucune condition, donc la lire
            // ici offrirait la carte sans son « *if you've played another card this turn* ».
            throw self::refuse('alternate_cost:'.self::costName($ability));
        }

        $from = is_array($effect['fromZone'] ?? null) ? ($effect['fromZone']['zoneId'] ?? null) : null;

        if ($from !== null) {
            // 420.1.a — « *By default* » : une zone d'origine autre que la main est ouverte par
            // l'offre ou par une clause, jamais par une permission de Location
            // (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#la-troisieme-origine`).
            throw self::refuse('from:'.(is_string($from) ? $from : 'shape'));
        }

        // 363 — un « *While …* » sur cette capacité conditionnerait la permission. Zéro occupant
        // une fois le coût alternatif écarté, et l'ignorer accorderait en permanence.
        if (($ability['condition'] ?? null) !== null) {
            $id = is_array($ability['condition']) ? ($ability['condition']['conditionId'] ?? null) : null;

            throw self::refuse('condition:'.(is_string($id) ? $id : 'shape'));
        }

        self::assertTargetsItself($effect);

        return [new PassiveGrant(
            self::permissionOf($effect),
            unitsOnly: false,
            friendlyOnly: null,
            atSourceLocation: false,
            excludesSource: false,
            // « *play ME* » — la carte parle d'elle-même, depuis la MAIN (002, `PlayPermissions`
            // `#deux-origines`). C'est ce booléen que l'offre filtre.
            sourceOnly: true,
        )];
    }

    /**
     * **355.2.b — la Location décrite, traduite en droit**, ou un refus qui nomme le filtre.
     *
     * @param array<string, mixed> $effect
     *
     * @throws EffectNotCompilable
     */
    private static function permissionOf(array $effect): GrantedPermission
    {
        $zone = is_array($effect['toZone'] ?? null) ? $effect['toZone'] : [];
        $zoneId = $zone['zoneId'] ?? null;

        if ($zoneId !== ZoneId::Battlefield->value) {
            // 355.2.a — la Base est déjà offerte sans condition, donc une permission qui la
            // nommerait n'ajouterait rien ; toute autre zone n'est pas une Location (141.1.a.1).
            throw self::refuse('to:'.(is_string($zoneId) ? $zoneId : 'none'));
        }

        $location = is_array($zone['location'] ?? null) ? $zone['location'] : [];

        if (($location['determiner'] ?? null) !== 'a' || ($location['reference'] ?? null) !== null) {
            // « *a battlefield* » décrit une case, « *that battlefield* » en cite une que ce
            // lecteur ne reçoit pas — la stance d'`ExistenceConditionShape` `#la-location-dun-evenement`.
            throw self::refuse('to:determiner:'
                .(is_string($location['determiner'] ?? null) ? $location['determiner'] : 'none'));
        }

        $filter = is_array($location['filter'] ?? null) ? $location['filter'] : [];

        if (($filter['cardTypeIds'] ?? null) !== [self::BATTLEFIELD]) {
            throw self::refuse('to:filter:type');
        }

        foreach (['tags', 'lacksTags', 'hasKeywordIds', 'excludes'] as $field) {
            $value = $filter[$field] ?? null;

            if ($value !== null && $value !== []) {
                throw self::refuse('to:filter:'.$field);
            }
        }

        $named = self::namesIn($filter, 'namedConditions');
        $lacks = self::namesIn($filter, 'lacksNamedConditions');
        $controller = $filter['controller'] ?? null;

        // 170.11.c — « *an open battlefield* » : la grammaire l'écrit d'un seul mot, et le
        // règlement le définit en deux moitiés que le prédicat lit toutes les deux.
        if ($named === [self::OPEN] && $lacks === [] && $controller === null) {
            return GrantedPermission::PlayToOpenBattlefield;
        }

        // 170.11.a / 190.2 — « *an occupied enemy battlefield* » : la grammaire écrit « occupé »
        // par la négation d'« ouvert », et le contrôle par `enemy` (740.1.a).
        // CardAst 2.170 (task-192) : « occupé » s'écrit par ce qui OCCUPE la case (`containsFilter:
        // {cardTypeIds: [unit]}`) — la négation d'« ouvert » d'avant admettait une case vide contrôlée.
        $contains = is_array($filter['containsFilter'] ?? null) ? $filter['containsFilter'] : null;
        $occupied = $contains !== null && ($contains['cardTypeIds'] ?? null) === ['unit']
            && array_filter($contains, static fn (mixed $v, string $k): bool => $k !== 'cardTypeIds'
                && $v !== null && $v !== [], \ARRAY_FILTER_USE_BOTH) === [];

        if ($named === [] && $lacks === [] && $occupied && $controller === 'enemy') {
            return GrantedPermission::PlayToOccupiedEnemyBattlefield;
        }

        throw self::refuse('to:filter:'.implode(',', array_merge(
            $named === [] ? [] : ['is:'.implode('+', $named)],
            $lacks === [] ? [] : ['not:'.implode('+', $lacks)],
            [is_string($controller) ? 'controller:'.$controller : 'controller:none'],
        )));
    }

    /**
     * « *play ME* » — la source elle-même, et rien d'autre.
     *
     * @param array<string, mixed> $effect
     *
     * @throws EffectNotCompilable
     */
    private static function assertTargetsItself(array $effect): void
    {
        $target = is_array($effect['target'] ?? null) ? $effect['target'] : [];
        $role = is_array($target['reference'] ?? null) ? ($target['reference']['role'] ?? null) : null;

        if (($target['determiner'] ?? null) !== 'self' || $role !== 'self') {
            // « *You may play CARDS from your trash* » (`Endless Riches`) ne parle pas de la
            // source : c'est une permission de JOUEUR, qu'aucun `PassiveGrant` ne porte.
            throw self::refuse('target:'.(is_string($role) ? $role : 'none'));
        }

        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== []) {
                throw self::refuse('target:self:filter:'.(is_string($field) ? $field : 'shape'));
            }
        }
    }

    /**
     * <a id="le-trash-ouvert"></a>
     * **420.1.a / 366.1 — « *You may play cards from your trash* »** (`Endless Riches`, task-202) : une permission
     * de JOUEUR, portée par un objet du Board, qui ouvre le Trash de son contrôleur à TOUTES ses cartes, pour leur
     * coût imprimé. La forme est exacte : un « *you may* » statique, un `play` depuis le Trash du contrôleur, une
     * population `each` sans filtre ni référence, ni coût alternatif, ni destination, ni condition. Toute autre
     * forme rend `false` et garde sa route (un refus `static:optional:` sous son nom).
     *
     * ```
     * 420.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
     * ```
     *
     * @param array<string, mixed> $ability
     */
    public static function opensTrashToPlay(array $ability): bool
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $effect = is_array($modifier['effect'] ?? null) ? $modifier['effect'] : [];
        $from = is_array($effect['fromZone'] ?? null) ? $effect['fromZone'] : [];
        $target = is_array($effect['target'] ?? null) ? $effect['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (($ability['kind'] ?? null) !== 'static' || ($modifier['kind'] ?? null) !== 'optional'
            || ($ability['condition'] ?? null) !== null || ($effect['effectId'] ?? null) !== 'play'
            || ($from['zoneId'] ?? null) !== ZoneId::Trash->value || ($from['owner'] ?? null) !== ['role' => 'controller']
            || ($target['determiner'] ?? null) !== 'each' || ($target['reference'] ?? null) !== null
            || ($target['quantity'] ?? null) !== null || ($target['zone'] ?? null) !== null
        ) {
            return false;
        }

        foreach (['alternateCost', 'toZone', 'ignoresCost', 'costReduction', 'source'] as $field) {
            if (($effect[$field] ?? null) !== null && ($effect[$field] ?? null) !== []) {
                return false;
            }
        }

        foreach ($filter as $value) {
            if ($value !== null && $value !== []) {
                return false;
            }
        }

        return true;
    }

    /**
     * <a id="legion-depuis-le-trash"></a>
     * **366.1 / 812.1.c — « *[Legion][>] You may play me from your trash for [X]* »**
     * (`Undying Legion`, task-179) : le coût qui REMPLACE l'imprimé quand la carte est au Trash, ou
     * `null` quand la capacité n'a pas exactement cette forme.
     *
     * ```
     * 366.1.   Passive Abilities of cards in zones that are outside of the Board will self-describe
     *          their context. … Undying Legion … only applies while that card is in the trash.
     * 812.1.c. As long as a card different than the one with the Legion ability has been Finalized
     *          by you on the same turn then the Dependent Ability is Active on the card with Legion.
     * ```
     *
     * La forme est exacte : la Legion Ability ({@see LegionAbility::isDependentAbility()}), un
     * « *you may play ME* », depuis le Trash de son contrôleur, et un coût fait de ressources seules.
     * La CONDITION n'est pas lue ici : elle se relit au registre du tour, à l'offre
     * ({@see \App\Plugin\Riftbound\Game\Effect\Condition\AnotherCardFinalizedThisTurn}).
     *
     * @param array<string, mixed> $ability
     */
    public static function legionTrashCostOf(array $ability): ?CardCost
    {
        $modifier = is_array($ability['modifier'] ?? null) ? $ability['modifier'] : [];
        $effect = is_array($modifier['effect'] ?? null) ? $modifier['effect'] : [];
        $from = is_array($effect['fromZone'] ?? null) ? $effect['fromZone'] : [];
        $target = is_array($effect['target'] ?? null) ? $effect['target'] : [];
        $reference = is_array($target['reference'] ?? null) ? $target['reference'] : [];
        $costs = $effect['alternateCost'] ?? null;

        if (!LegionAbility::isDependentAbility($ability) || ($modifier['kind'] ?? null) !== 'optional'
            || ($effect['effectId'] ?? null) !== 'play' || ($from['zoneId'] ?? null) !== ZoneId::Trash->value
            || ($from['owner'] ?? null) !== ['role' => 'controller'] || !is_array($costs) || $costs === []
            || ($reference['role'] ?? null) !== 'self' || ($effect['toZone'] ?? null) !== null
        ) {
            return null;
        }

        $energy = 0;
        $power = 0;
        $domains = [];

        foreach ($costs as $cost) {
            $amount = is_array($cost) ? ($cost['amount'] ?? null) : null;
            $domain = is_array($cost) ? ($cost['domain'] ?? null) : null;

            if (!is_array($cost) || ($cost['kind'] ?? null) !== 'resource' || !is_int($amount)) {
                return null;
            }

            if (($cost['resource'] ?? null) === 'energy' && $domain === null) {
                $energy += $amount;
            } elseif (($cost['resource'] ?? null) === 'power' && is_string($domain)) {
                $power += $amount;
                $domains[$domain] = true;
            } else {
                return null;
            }
        }

        return new CardCost($energy, $power, array_keys($domains));
    }

    /**
     * Le nom du coût alternatif — celui de la CONDITION qui le porte quand la carte en écrit une,
     * parce que c'est elle le chantier (`[Legion]`, 111) et non le coût lui-même.
     *
     * @param array<string, mixed> $ability
     */
    private static function costName(array $ability): string
    {
        $condition = is_array($ability['condition'] ?? null) ? $ability['condition'] : null;
        $id = $condition === null ? null : ($condition['conditionId'] ?? null);

        return $id === 'has_played_card_this_turn' ? 'legion' : (is_string($id) ? $id : 'none');
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return list<string>
     */
    private static function namesIn(array $filter, string $field): array
    {
        $values = is_array($filter[$field] ?? null) ? $filter[$field] : [];

        return array_values(array_filter($values, is_string(...)));
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, self::PREFIX.$detail);
    }
}
