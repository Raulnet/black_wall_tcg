<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\UnitExists;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetState;
use App\Plugin\Riftbound\Game\ZoneId;

/**
 * **« *If an opponent controls a stunned unit…* »** — la forme d'une condition d'EXISTENCE dont le
 * filtre porte un **état** du plateau, lue une fois pour ses trois appelants.
 *
 * <a id="trois-appelants"></a>
 * ## Trois familles de refus, une seule grammaire
 *
 * | Appelant | Ce qu'il refuse sous | Carte du corpus |
 * |---|---|---|
 * | `RiftboundEffectCompiler::existencePredicate()` | `unsupported_node: conditional:existence:…` | — |
 * | {@see PassiveAbility} | `unsupported_ability: static:condition:…` | `Kennen, Keeper of Balance` |
 * | {@see CostModifierShape} | `unsupported_ability: static:cost_modifier:condition:…` | `Monch` |
 *
 * Les trois posent **la même** question — « existe-t-il, sur le Board, un objet qui satisfait cette
 * contrainte ? » — et la lire trois fois aurait fait trois grammaires à tenir d'accord. Ce que le
 * lecteur partagé ne sait pas est **sous quel nom** refuser, d'où {@see UnreadableExistence}
 * `#pourquoi-pas-effectnotcompilable`.
 *
 * <a id="borne"></a>
 * ## Ce qu'elle accepte est BORNÉ par ce qu'`UnitExists` sait réellement lire
 *
 * Un type, un contrôleur (740.1.a), un **état** (423.1.a / 414.1) et le « *here* » de la 359.3.f.1.
 * Tout le reste est refusé **par son nom** plutôt qu'ignoré — la discipline d'`#tout-ou-rien` : un
 * `tag` demande le corpus, un `each` demande un NOMBRE (355.13), une négation demande une absence
 * (740.2.a), une zone nommée demande un balayage que ce prédicat ne fait pas.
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
 * <a id="zero-occupant"></a>
 * ## ⚠️ AUCUNE carte du corpus n'entre par ce lecteur aujourd'hui, et c'est MESURÉ
 *
 * Les deux seules conditions d'existence à état sont `Monch` (unl-035-219) et `Kennen`
 * (ven-135-166), et **chacune porte un second obstacle** — une capacité `replacement` (« *enter
 * ready* ») pour la première, un `trigger_subject_unknown` pour la seconde. Les six cartes dont une
 * condition d'existence est le SEUL obstacle ne portent, elles, aucun état : quatre sont un
 * `determiner: self`, une un `is_at_my_battlefield` seul, une un `at_least` sur des runes.
 *
 * Le lecteur est écrit quand même parce que c'est le **même** prédicat que la cible et l'effet
 * (task-76 T1) : un entrant ne doit pas redécouvrir qu'il manque à un appelant sur trois.
 */
final class ExistenceConditionShape
{
    /** 359.3.f.1 — « *here* », le seul `namedConditions` de Location que la grammaire écrive. */
    private const HERE = 'is_at_my_battlefield';

    /**
     * La condition porte-t-elle un **état** ? — sinon, l'appelant garde son refus habituel.
     *
     * Elle ne LÈVE pas : « ce lecteur a-t-il quelque chose à dire » et « la forme est-elle valide »
     * sont deux questions, et les confondre ferait refuser sous ce nom des conditions qui ont déjà
     * le leur (`condition:existence:count`, `:tags`, `:reference`).
     *
     * @param array<string, mixed>|null $condition
     */
    public static function carriesAState(?array $condition): bool
    {
        if (!is_array($condition) || ($condition['kind'] ?? null) !== 'existence') {
            return false;
        }

        return self::stateIn(self::filterOf($condition)) !== null;
    }

    /**
     * Le prédicat, ou un {@see UnreadableExistence} qui nomme la forme (`#borne`).
     *
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(array $condition, PrintedCharacteristics $printed): UnitExists
    {
        $target = is_array($condition['target'] ?? null) ? $condition['target'] : [];
        $filter = self::filterOf($condition);

        if (($condition['negated'] ?? null) === true) {
            // 740.2.a — « *no stunned unit* » est une ABSENCE, que `UnitIsAlone` compte pour la
            // seule forme qu'une carte écrive. Nier celle-ci demanderait de dire ce qu'un `false`
            // vaut quand le Board est vide, ce qu'aucune carte du corpus ne pose.
            throw new UnreadableExistence('state:negated');
        }

        if (($target['determiner'] ?? null) !== 'a') {
            // 355.13 — `each`, `at_least`, `exactly` demandent un NOMBRE et non une présence.
            throw new UnreadableExistence('state:count');
        }

        if (($target['reference'] ?? null) !== null) {
            // 359.3.e.14.b — « *if this kills it* » parle du GESTE, pas d'une population.
            throw new UnreadableExistence('state:reference');
        }

        return new UnitExists(
            new TargetRequirement(
                self::typesIn($filter),
                self::controllerIn($filter),
                atSourceLocation: self::hereIn($target, $filter),
                state: self::stateIn($filter) ?? throw new UnreadableExistence('state:none'),
            ),
            $printed,
        );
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
     * L'unique état du filtre, ou `null` — et **deux** états sont un refus, jamais une fusion.
     *
     * @param array<string, mixed> $filter
     *
     * @throws UnreadableExistence
     */
    private static function stateIn(array $filter): ?TargetState
    {
        $found = null;

        foreach (is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [] as $named) {
            $state = is_string($named) ? TargetState::tryFrom($named) : null;

            if ($state === null) {
                continue;
            }

            if ($found !== null) {
                throw new UnreadableExistence('state:' . $named);
            }

            $found = $state;
        }

        return $found;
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
        $conditions = is_array($filter['namedConditions'] ?? null) ? $filter['namedConditions'] : [];
        $here = false;

        foreach ($conditions as $named) {
            if (is_string($named) && TargetState::tryFrom($named) !== null) {
                continue;
            }

            if ($named === self::HERE) {
                $here = true;

                continue;
            }

            throw new UnreadableExistence('state:' . (is_string($named) ? $named : 'malformed'));
        }

        foreach (['tags', 'lacksTags', 'lacksNamedConditions', 'hasKeywordIds', 'statComparisons', 'excludes'] as $f) {
            $value = $filter[$f] ?? null;

            if ($value !== null && $value !== []) {
                throw new UnreadableExistence('state:filter:' . $f);
            }
        }

        return self::zoneSaysHere($target) || $here;
    }

    /**
     * La zone dit-elle « le Battlefield de la source », ou refuse-t-elle ?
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
        $location = is_array($zone) ? ($zone['location'] ?? null) : null;
        $role = is_array($location) ? (($location['reference'] ?? [])['role'] ?? null) : null;

        if ($zoneId !== ZoneId::Battlefield->value || $role !== 'self') {
            throw new UnreadableExistence('state:zone:' . (is_string($zoneId) ? $zoneId : 'malformed'));
        }

        return true;
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @return non-empty-list<string>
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
            // Seule une Unit peut porter l'un des deux états (423.1.a, 414.1), donc le supposer
            // serait l'écrire — et un filtre sans type ne dit pas QUOI chercher.
            throw new UnreadableExistence('state:filter:no_type');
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
            ?? throw new UnreadableExistence('state:controller:' . (is_string($raw) ? $raw : 'malformed'));
    }
}
