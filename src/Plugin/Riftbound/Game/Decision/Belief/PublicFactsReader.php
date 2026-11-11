<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Belief;

use App\Plugin\Riftbound\Exception\InvalidPublicHistory;

/**
 * **Le niveau 1 lu dans UN masque** — {@see PublicFacts} depuis le dernier pas d'un historique public (task 3.8). Le
 * masque est la seule définition du public (⚖️ D2, fiche 1.14) : ce lecteur n'en ajoute aucune, il recopie des clefs.
 *
 * <a id="clefs"></a>
 * ## Une clef du masque par champ
 *
 * | Champ | Clef lue |
 * |---|---|
 * | `handSize`, `mainDeckSize`, `runeDeckSize` | `seats[i].handCount`, `mainDeckCount`, `runeDeckCount` |
 * | `trash`, `banishment` | `seats[i].trash[]`, `seats[i].banishment[]` |
 * | `base` | `seats[i].permanents[]`, chacun suivi de ses `attachments[]` |
 * | `runes` | `seats[i].runes[]` |
 * | `championZone`, `legendZone` | `seats[i].champion`, `seats[i].legend` (une carte ou `null`) |
 * | `units` | `battlefields[b].units[]` dont `controller` = i, et leurs `attachments[]` par leur `controller` |
 * | `deployedGear` | les mêmes entrées dont `types` porte `gear` sans être attachées (830.1.b.1) |
 * | `hiddenAt` | `battlefields[b].facedown.count` > 0, au `controller` du lieu (811.1.b) |
 * | `mulliganed` | `seats[i].hasMulliganed` : `0` avant la 117, `null` après (`SeatPublicFacts.php#mulligan`) |
 * | `PublicFacts::$battlefields` | `battlefields[b].card.cardId`, dans l'ordre du masque |
 * | `PublicFacts::$chain` | `chain.items[]` : la carte de l'item, sinon celle qui porte la capacité, sinon son `kind` |
 * | `PublicFacts::$turn` | `turn.n`, `turn.player`, `turn.phase` (302, 304, 314) |
 * | `PublicFacts::$battlefieldHolders` | `battlefields[b].controller`, `null` compris (190.2.b, 471.2) |
 * | `points` | `seats[i].points` (194) |
 * | `unitMight` | `might` de chaque entrée d'unité, à sa clef `instanceId` : `battlefields[b].units[]` hors Gear, et
 *   `seats[i].permanents[]` dont `types` porte `unit` ; `null` quand l'entrée ne porte pas un entier |
 * | `unitBattlefields` | la position `b` de chacune des unités de `battlefields[b].units[]` |
 * | `runeStates` | `seats[i].runes[].exhausted` : `true` → `exhausted`, `false` → `ready`, absent → `null` |
 *
 * <a id="non-servi"></a>
 * ## Ce que le masque ne sert pas se lit `null`
 *
 * La Might et l'état des runes ne sont pas refusés quand ils manquent, à la différence de `turn` et `points` : un
 * masque plus ancien ne les portait pas, et sa lecture exacte est « non servi » (`SeatPublicFacts.php#might-et-runes`).
 * Une entrée sans `instanceId` reste comptée, sous une clef qui le dit (`?b.n`, `?base.n`, `?rune.n`) et une valeur
 * `null` : une unité présente dont on ne sait rien rend la somme de son lieu inconnue, jamais plus petite. Une carte
 * ATTACHÉE (718, 719) n'est pas une entrée d'unité : elle se range dans `units` par sa carte, sans Might propre ici.
 *
 * **La projection d'aujourd'hui sert ces trois clefs** — `instanceId`, `might` (la Might courante, celle du
 * résolveur) et `exhausted` — depuis `RiftboundBaseView::describe()` (la Base) et
 * `RiftboundBattlefieldView::describeUnits()` (les Battlefields) ; une carte CACHÉE (811.1.b) n'y est jamais une
 * unité : l'adversaire n'en reçoit que `facedown.count`, le contrôleur son instance sans Might
 * (`RiftboundBattlefieldView::describeFacedown()`), et elle ne compte que dans `hiddenAt` (task E3/3.1).
 *
 * <a id="refus"></a>
 * ## Deux absences refusées
 *
 * Une projection d'aujourd'hui sert toujours `turn` et, pour chaque siège, `points` : un masque qui en manque n'est
 * pas une question qui ne se pose pas, c'est un pas défectueux, refusé par {@see InvalidPublicHistory}
 * (`missing_turn`, `missing_points`) plutôt que lu comme un tour 1 ou un score nul.
 *
 * Une carte se nomme par son `cardId`, jamais par son instance : un fait public dit QUELLE carte, le compte des
 * copies est le niveau 2. **Ce que le masque ne sert pas, nommé** : aucun `owner` — une unité se range sous son
 * `controller`, et une carte cachée sous le contrôleur du Battlefield, la seule personne qui puisse l'y avoir posée.
 *
 * @phpstan-type Fields array{battlefields: list<string>, units: array<int, array<int, list<string>>>,
 *     gear: array<int, array<int, list<string>>>, hidden: array<int, list<int>>, holders: list<?int>,
 *     might: array<int, array<string, int|null>>, placed: array<int, array<string, int>>}
 */
final readonly class PublicFactsReader
{
    private const GEAR = 'gear';
    private const UNIT = 'unit';

    /**
     * @param array<string, mixed> $projection
     *
     * @throws InvalidPublicHistory un masque sans `turn` ou un siège sans `points` (`#refus`)
     */
    public function read(array $projection): PublicFacts
    {
        $fields = [
            'battlefields' => [], 'units' => [], 'gear' => [], 'hidden' => [], 'holders' => [], 'might' => [],
            'placed' => [],
        ];
        foreach (self::listOf($projection['battlefields'] ?? null) as $position => $battlefield) {
            $fields = self::battlefield($fields, $position, $battlefield);
        }

        $seats = [];
        foreach (self::listOf($projection['seats'] ?? null) as $seat) {
            $index = \is_int($seat['index'] ?? null) ? $seat['index'] : \count($seats);
            $seats[$index] = new SeatPublicFacts(
                (int) ($seat['handCount'] ?? 0),
                (int) ($seat['mainDeckCount'] ?? 0),
                (int) ($seat['runeDeckCount'] ?? 0),
                self::ids($seat['trash'] ?? null),
                self::ids($seat['banishment'] ?? null),
                self::base($seat['permanents'] ?? null),
                self::ids($seat['runes'] ?? null),
                self::ids([$seat['champion'] ?? null]),
                self::ids([$seat['legend'] ?? null]),
                $fields['units'][$index] ?? [],
                $fields['hidden'][$index] ?? [],
                $fields['gear'][$index] ?? [],
                true === ($seat['hasMulliganed'] ?? null) ? null : 0,
                \is_int($seat['points'] ?? null) ? $seat['points'] : throw InvalidPublicHistory::missingPoints($index),
                [...($fields['might'][$index] ?? []), ...self::baseMight($seat['permanents'] ?? null)],
                self::runeStates($seat['runes'] ?? null),
                $fields['placed'][$index] ?? [],
            );
        }

        return new PublicFacts(
            $seats,
            $fields['battlefields'],
            self::chain($projection['chain'] ?? null),
            self::turn($projection['turn'] ?? null),
            $fields['holders'],
        );
    }

    /** `turn.n`, `turn.player`, `turn.phase` — refusé quand le masque ne les sert pas (`#refus`). */
    private static function turn(mixed $turn): PublicTurn
    {
        if (!\is_array($turn) || !\is_int($turn['n'] ?? null) || !\is_int($turn['player'] ?? null)
            || !\is_string($turn['phase'] ?? null)) {
            throw InvalidPublicHistory::missingTurn();
        }

        return new PublicTurn($turn['n'], $turn['player'], $turn['phase']);
    }

    /**
     * @param Fields       $fields
     * @param array<mixed> $battlefield
     *
     * @return Fields
     */
    private static function battlefield(array $fields, int $position, array $battlefield): array
    {
        $card = $battlefield['card'] ?? null;
        $fields['battlefields'][] = \is_array($card) ? (string) ($card['cardId'] ?? '') : '';
        // 190.2.b — `null` est un état légal, « contrôlé par personne » (`PublicFacts.php#tenant`).
        $fields['holders'][] = \is_int($battlefield['controller'] ?? null) ? $battlefield['controller'] : null;
        foreach (self::listOf($battlefield['units'] ?? null) as $n => $unit) {
            $controller = $unit['controller'] ?? null;
            $id = $unit['cardId'] ?? null;
            if (\is_int($controller) && \is_string($id)) {
                $kind = \in_array(self::GEAR, (array) ($unit['types'] ?? []), true) ? 'gear' : 'units';
                $fields[$kind][$controller][$position][] = $id;
                if ('units' === $kind) {
                    $instance = self::instanceOf($unit, sprintf('?%d.%d', $position, $n));
                    $fields['might'][$controller][$instance] = self::might($unit);
                    $fields['placed'][$controller][$instance] = $position;
                }
            }
            foreach (self::listOf($unit['attachments'] ?? null) as $attached) {
                $by = $attached['controller'] ?? null;
                if (\is_int($by) && \is_string($attached['cardId'] ?? null)) {
                    $fields['units'][$by][$position][] = $attached['cardId'];
                }
            }
        }
        $facedown = $battlefield['facedown'] ?? null;
        $controller = $battlefield['controller'] ?? null;
        if (\is_int($controller) && \is_array($facedown) && (int) ($facedown['count'] ?? 0) > 0) {
            $fields['hidden'][$controller][] = $position;
        }

        return $fields;
    }

    /**
     * 143.2.a.1, 109.2 — la Might courante des unités de la Base, `null` quand le masque ne la sert pas.
     *
     * @return array<string, int|null>
     */
    private static function baseMight(mixed $permanents): array
    {
        $might = [];
        foreach (self::listOf($permanents) as $n => $permanent) {
            if (\in_array(self::UNIT, (array) ($permanent['types'] ?? []), true)) {
                $might[self::instanceOf($permanent, sprintf('?base.%d', $n))] = self::might($permanent);
            }
        }

        return $might;
    }

    /**
     * 107.1.d, 415.2, 416.2 — l'état de chaque rune de la Base, `null` quand le masque ne le sert pas.
     *
     * @return array<string, 'ready'|'exhausted'|null>
     */
    private static function runeStates(mixed $runes): array
    {
        $states = [];
        foreach (self::listOf($runes) as $n => $rune) {
            $exhausted = $rune['exhausted'] ?? null;
            $states[self::instanceOf($rune, sprintf('?rune.%d', $n))] = \is_bool($exhausted)
                ? ($exhausted ? 'exhausted' : 'ready')
                : null;
        }

        return $states;
    }

    /** @param array<mixed> $card */
    private static function instanceOf(array $card, string $unnamed): string
    {
        return \is_string($card['instanceId'] ?? null) && '' !== $card['instanceId'] ? $card['instanceId'] : $unnamed;
    }

    /** @param array<mixed> $card */
    private static function might(array $card): ?int
    {
        return \is_int($card['might'] ?? null) ? $card['might'] : null;
    }

    /** @return list<string> */
    private static function base(mixed $permanents): array
    {
        $ids = [];
        foreach (self::listOf($permanents) as $permanent) {
            $ids = [...$ids, ...self::ids([$permanent]), ...self::ids($permanent['attachments'] ?? null)];
        }

        return $ids;
    }

    /** @return list<string> */
    private static function chain(mixed $chain): array
    {
        $out = [];
        foreach (self::listOf(\is_array($chain) ? ($chain['items'] ?? null) : null) as $item) {
            $card = \is_array($item['card'] ?? null) ? $item['card'] : [];
            $source = \is_array($item['source'] ?? null) ? $item['source'] : [];
            $out[] = (string) ($card['cardId'] ?? $source['cardId'] ?? $item['kind'] ?? '');
        }

        return $out;
    }

    /** @return list<string> */
    private static function ids(mixed $cards): array
    {
        $ids = [];
        foreach (self::listOf($cards) as $card) {
            if (\is_string($card['cardId'] ?? null) && '' !== $card['cardId']) {
                $ids[] = $card['cardId'];
            }
        }

        return $ids;
    }

    /** @return list<array<mixed>> */
    private static function listOf(mixed $value): array
    {
        return \is_array($value) ? array_values(array_filter($value, '\is_array')) : [];
    }
}
