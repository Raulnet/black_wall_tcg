<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Effect\Condition\EventOccurredThisTurn;
use App\Plugin\Riftbound\Game\Layers\PrintedCharacteristics;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **Une condition `event_occurred` — « *If an enemy unit has died this turn* »** (`Spoils of War`,
 * task-151, ⚖️ n°3), lue en {@see EventOccurredThisTurn} ou refusée par son nom.
 *
 * <a id="une-valeur-par-occupant"></a>
 * ## Un événement, et les critères qui survivent
 *
 * **Seul `permanent_killed` est lu**, parce qu'il est le seul qu'un occupant écrive ici : un autre
 * événement garde son refus `event_occurred:{eventId}`, la ligne qui dira quel lecteur écrire. La
 * portée est le tour (`this_turn`, 383.1.b) ; un compte, une phase ou un type de SOURCE sont trois
 * questions de plus, chacune refusée par son nom.
 *
 * **Le filtre ne lit que ce qui SURVIT au changement de zone** — le contrôleur (189), les types et
 * les tags imprimés (150.2) —, la borne de la 150 (`RiftboundTriggerDetector`
 * `#le-nieme-objet-filtre`). Un état (`namedConditions`), un mot-clef ou une comparaison de stat
 * tombent avec la zone (124.1) : ils sont refusés par leur champ plutôt que lus sur un objet qui ne
 * les porte plus.
 *
 * <a id="un-autre-que-le-designe"></a>
 * ## « *an opponent has played ANOTHER spell* » (task-205)
 *
 * Deux lectures de plus, toutes deux d'un `card_played` (`EventOccurredThisTurn`
 * `#un-autre-que-le-designe`) : `controller: enemy` dit le fait d'un siège ADVERSE — la face ennemie
 * de `#un-fait-du-siege`, le siège d'un fait étant celui qui a joué (412.1) ; `excludes` lié à la
 * cible de l'instruction gardée (`target_binding`, 355.9.b) écarte le fait de l'objet désigné. Cette
 * liaison ne se lit que là où l'appelant connaît le rang lié (`$bindsTheExcluded`, la condition d'un
 * `conditional`) : ailleurs, elle garde le refus `event_occurred:filter:excludes`.
 */
final class EventOccurredConditionShape
{
    public const KIND = 'event_occurred';

    private const READ_EVENTS = [GameEvent::PermanentKilled, GameEvent::CardPlayed, GameEvent::Chosen];

    private const SURVIVING_FILTERS = ['cardTypeIds', 'controller', 'tags'];

    /** 185.1 — l'identifiant de l'état « jeton » du vocabulaire fermé de `namedConditions`. */
    private const TOKEN = 'is_token';

    private const AT_A_BATTLEFIELD = 'is_at_battlefield';

    /** `#non-jeton` — le filtre nie-t-il le jeton ? */
    private static function excludesTokens(mixed $filter): bool
    {
        return is_array($filter) && ($filter['lacksNamedConditions'] ?? null) === [self::TOKEN];
    }

    /** @param array<string, mixed>|null $condition */
    public static function reads(?array $condition): bool
    {
        return is_array($condition) && ($condition['kind'] ?? null) === self::KIND;
    }

    /**
     * @param array<string, mixed> $condition
     *
     * @throws UnreadableExistence
     */
    public static function read(
        array $condition,
        PrintedCharacteristics $printed,
        bool $bindsTheExcluded = false,
    ): BoardPredicate {
        $eventId = is_string($condition['eventId'] ?? null) ? $condition['eventId'] : 'none';
        $event = GameEvent::emitted($eventId);

        if ($event === null || !in_array($event, self::READ_EVENTS, true)) {
            throw new UnreadableExistence('event_occurred:' . $eventId);
        }

        if (($condition['scope'] ?? null) !== 'this_turn') {
            throw new UnreadableExistence('event_occurred:scope');
        }

        // 315 (task-180) — « *during your Beginning Phase* » : la phase notée au registre
        // (`EventOccurredThisTurn` `#pendant-votre-phase`). Une autre valeur garde son refus par son nom.
        $phase = $condition['phase'] ?? null;

        if ($phase !== null && $phase !== Phase::Beginning->value) {
            throw new UnreadableExistence('event_occurred:phase:' . (is_string($phase) ? $phase : 'malformed'));
        }

        // <a id="un-fait-du-siege"></a>
        // task-170 — « *you've played* » / « *you've chosen* » : un fait du SIÈGE qui demande
        // (`EventOccurredThisTurn` `#un-fait-du-siege`). Un `card_played` se lit sur sa FINALISATION
        // (420.4.b : « *Non-triggered abilities that check cards being played do so by means of
        // referencing whether said cards have been Finalized* ») ; un `chosen` se compte (« *twice* »)
        // et se borne à la sorte de l'item qui a choisi (355.6, « *with spells or unit abilities* »).
        // `#un-autre-que-le-designe` (task-205) — « *an OPPONENT has played* » : le siège du fait est un autre.
        $byOpponent = $event === GameEvent::CardPlayed
            && ($condition['filter']['controller'] ?? null) === TargetController::Enemy->value;
        $bySeat = $event !== GameEvent::PermanentKilled && !$byOpponent;
        $read = $event === GameEvent::CardPlayed ? GameEvent::CardFinalized : $event;
        $count = self::countOf($condition['count'] ?? null, $event);
        $causes = self::causesOf($condition['sourceCardTypeIds'] ?? null, $event);
        $excludesSubject = self::excludesTheDesignated($condition['filter'] ?? null, $bindsTheExcluded);
        // <a id="pose-a-un-battlefield"></a>
        // 355.2 / 383.1.b (task-212) — « *you've played a unit or gear TO A BATTLEFIELD this turn* » (`Hold 'Em`) :
        // OÙ la carte a été posée est le lieu que le fait `card_played` d'un permanent note à la pose
        // (`PlayCard` `#la-ou-le-permanent-est-joue`), relu dans le registre — jamais le plateau, où l'objet a pu
        // bouger depuis. C'est donc ce fait-là qui se lit, pas la finalisation (420.4.a : un permanent résout à sa
        // finalisation, les deux cris ont lieu au même passage).
        $atABattlefield = $event === GameEvent::CardPlayed && self::namesABattlefield($condition['filter'] ?? null);
        $read = $atABattlefield ? GameEvent::CardPlayed : $read;
        $filter = self::filterOf($condition['filter'] ?? null, $excludesSubject, $atABattlefield);

        return new EventOccurredThisTurn(
            $read,
            // Le siège dit déjà l'adversaire : le contrôleur de l'objet n'est pas relu (un sort joué
            // depuis le Trash d'un autre resterait joué par son joueur, 412.1).
            $byOpponent ? new TargetRequirement($filter->cardTypeIds, null, tags: $filter->tags) : $filter,
            $printed,
            $bySeat,
            $count,
            $causes,
            $phase === null ? null : Phase::Beginning,
            self::excludesTokens($condition['filter'] ?? null),
            $excludesSubject,
            $byOpponent,
            $atABattlefield,
        );
    }

    /** `#pose-a-un-battlefield` — le filtre du fait porte-t-il `is_at_battlefield`, et lui seul ? */
    private static function namesABattlefield(mixed $filter): bool
    {
        return is_array($filter) && ($filter['namedConditions'] ?? null) === [self::AT_A_BATTLEFIELD];
    }

    /**
     * `#un-autre-que-le-designe` — `excludes` est-il la liaison de l'objet que l'instruction gardée
     * désigne ? Lue seulement quand l'appelant tient le rang lié ; toute autre forme est refusée par
     * `filterOf()` sous son nom.
     */
    private static function excludesTheDesignated(mixed $filter, bool $bindsTheExcluded): bool
    {
        $excludes = is_array($filter) ? ($filter['excludes'] ?? null) : null;

        return $bindsTheExcluded && is_array($excludes) && ($excludes['role'] ?? null) === 'target_binding'
            && is_string($excludes['targetBindingId'] ?? null);
    }

    /** « *twice* » — un compte constant, lu sur un `chosen` seulement (`#un-fait-du-siege`). */
    private static function countOf(mixed $count, GameEvent $event): int
    {
        if ($count === null) {
            return 1;
        }

        if ($event !== GameEvent::Chosen || !is_array($count) || ($count['kind'] ?? null) !== 'constant'
            || !is_int($count['amount'] ?? null) || $count['amount'] < 1
        ) {
            throw new UnreadableExistence('event_occurred:count');
        }

        return $count['amount'];
    }

    /**
     * « *with spells or unit abilities* » — la sorte de l'item qui a choisi (`#un-fait-du-siege`).
     *
     * @return list<'spell'|'unit'>
     */
    private static function causesOf(mixed $types, GameEvent $event): array
    {
        if ($types === null) {
            return [];
        }

        $causes = [];

        foreach (is_array($types) && $event === GameEvent::Chosen ? $types : [false] as $type) {
            $causes[] = match ($type) {
                'spell' => 'spell',
                'unit' => 'unit',
                default => throw new UnreadableExistence('event_occurred:sourceCardTypeIds'),
            };
        }

        return $causes;
    }

    /**
     * @throws UnreadableExistence
     */
    private static function filterOf(mixed $filter, bool $excludesTheDesignated = false, bool $atABattlefield = false): TargetRequirement
    {
        if (!is_array($filter)) {
            throw new UnreadableExistence('event_occurred:filter:none');
        }

        foreach ($filter as $field => $value) {
            // `#pose-a-un-battlefield` (task-212) — le lieu de pose, déjà lu.
            if ($field === 'namedConditions' && $atABattlefield) {
                continue;
            }

            // 185.1 (task-196) — « *non-token* » : l'identité de jeton survit (`EventOccurredThisTurn`
            // `#non-jeton`), et c'est le seul état nié qu'un fait passé sache relire.
            if ($field === 'lacksNamedConditions' && $value === [self::TOKEN]) {
                continue;
            }

            // `#un-autre-que-le-designe` (task-205) — l'exclusion de l'objet désigné, déjà lue.
            if ($field === 'excludes' && $excludesTheDesignated) {
                continue;
            }

            if (!in_array($field, self::SURVIVING_FILTERS, true) && $value !== null && $value !== []) {
                throw new UnreadableExistence('event_occurred:filter:' . $field);
            }
        }

        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));
        $tags = [];

        foreach (is_array($filter['tags'] ?? null) ? $filter['tags'] : [] as $label) {
            $tags[] = (is_string($label) ? TagVocabulary::originIdOf($label) : null)
                ?? throw new UnreadableExistence('event_occurred:filter:tag:' . (is_string($label) ? $label : 'shape'));
        }

        if ($types === [] && $tags === []) {
            throw new UnreadableExistence('event_occurred:filter:no_type');
        }

        $controller = $filter['controller'] ?? null;
        $side = is_string($controller) ? TargetController::tryFrom($controller) : null;

        if ($controller !== null && $side === null) {
            throw new UnreadableExistence('event_occurred:filter:controller');
        }

        return new TargetRequirement($types, $side, tags: $tags);
    }
}
