<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Effect\EachSeatKeepsInstruction;
use App\Plugin\Riftbound\Game\Effect\ExecutableEffect;
use App\Plugin\Riftbound\Game\Play\TargetController;
use App\Plugin\Riftbound\Game\Play\TargetRequirement;
use App\Plugin\Riftbound\Game\Play\TargetZone;

/**
 * **412.1 / 355.10.e — « *Each player chooses 2 units, 2 gear, 2 runes, and 2 cards in their hands.
 * Recycle the rest.* »** (`Divine Judgment`, task-162) — et « *Each player chooses a unit they
 * control. Kill the rest.* » (`Cataclysmic Duel`), la même forme à une population.
 *
 * La grammaire écrit un `for_each` sur `each_player` dont le corps est un ou plusieurs `choose`
 * liés, suivi d'autant d'actions `each` / `all` dont le filtre EXCLUT chacune de ces liaisons
 * (`excludes: target_binding`). Ce lecteur les fond en UN pas {@see EachSeatKeepsInstruction}
 * (`#garder-le-reste`) ; toute autre forme rend `null` et garde son chemin — et son refus,
 * `for_each:reference:each_player`.
 *
 * <a id="leurs-objets"></a>
 * ## Chaque siège choisit parmi SES objets
 *
 * « *Each player chooses a unit THEY CONTROL* » le dit (`controllerRef: each_player`) ; « *2 units,
 * 2 gear, 2 runes, and 2 cards in THEIR hands* » ne porte le possessif qu'au dernier membre dans
 * l'artefact (`controller: null` sur les trois premiers). **Ce lecteur lit les quatre comme les
 * objets du siège qui choisit, et c'est une LECTURE nommée** : garder l'unité d'un autre ne servirait
 * qu'à perdre la sienne, et « *the rest* » est alors le même ensemble. Un contrôleur écrit AUTRE que
 * celui du siège (`enemy`, `friendly` d'un autre rôle) refuse par son nom.
 */
final class EachSeatKeepsShape
{
    private const EACH_PLAYER = 'each_player';

    /**
     * L'instruction et le nombre de nœuds frères qu'elle consomme, ou `null` quand la forme n'y est pas.
     *
     * @param list<mixed> $siblings
     *
     * @return array{instruction: EachSeatKeepsInstruction, consumed: int}|null
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $siblings, int $at): ?array
    {
        $each = $siblings[$at] ?? null;

        if (!is_array($each) || ($each['kind'] ?? null) !== 'for_each'
            || ($each['each']['reference']['role'] ?? null) !== self::EACH_PLAYER
        ) {
            return null;
        }

        $chooses = self::chooses($each['effect'] ?? null);

        if ($chooses === null) {
            return null;
        }

        $populations = [];
        $rest = null;

        foreach ($chooses as $index => $choose) {
            $action = $siblings[$at + 1 + $index] ?? null;

            if (!self::excludes($action, $choose)) {
                return null;
            }

            $effect = ExecutableEffect::from((string) $action['effectId']);

            if ($rest !== null && $rest !== $effect) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedNode, 'for_each:each_player:rest:mixed');
            }

            $rest = $effect;
            $populations[] = self::population($choose);
        }

        if ($rest === null) {
            return null;
        }

        return [
            'instruction' => new EachSeatKeepsInstruction($populations, $rest),
            'consumed' => 1 + count($chooses),
        ];
    }

    /**
     * Les `choose` liés du corps — un seul, ou une séquence de `choose` et rien d'autre.
     *
     * @return list<array<string, mixed>>|null
     */
    private static function chooses(mixed $body): ?array
    {
        if (!is_array($body)) {
            return null;
        }

        $nodes = ($body['kind'] ?? null) === 'sequence'
            ? array_values(is_array($body['steps'] ?? null) ? $body['steps'] : [])
            : [$body];

        foreach ($nodes as $node) {
            if (!is_array($node) || ($node['kind'] ?? null) !== 'choose'
                || !is_string($node['target']['bindingId'] ?? null)
            ) {
                return null;
            }
        }

        return $nodes === [] ? null : $nodes;
    }

    /**
     * « *Recycle / Kill the rest* » — une action sur TOUT ce qui porte la classification et la zone
     * du `choose`, sauf ce qu'il a lié.
     *
     * @param array<string, mixed> $choose
     */
    private static function excludes(mixed $action, array $choose): bool
    {
        if (!is_array($action) || ($action['kind'] ?? null) !== 'action'
            || !in_array($action['effectId'] ?? null, [ExecutableEffect::Kill->value, ExecutableEffect::Recycle->value], true)
        ) {
            return false;
        }

        $target = is_array($action['target'] ?? null) ? $action['target'] : [];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];

        if (!in_array($target['determiner'] ?? null, ['each', 'all'], true)
            || ($filter['excludes'] ?? null) !== ['role' => 'target_binding', 'targetBindingId' => $choose['target']['bindingId']]
            || ($filter['cardTypeIds'] ?? []) !== ($choose['target']['filter']['cardTypeIds'] ?? [])
            || ($target['zone'] ?? null) !== ($choose['target']['zone'] ?? null)
        ) {
            return false;
        }

        foreach ($action as $field => $value) {
            if (!in_array($field, ['kind', 'effectId', 'target'], true) && $value !== null && $value !== []) {
                throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, 'for_each:each_player:rest.' . $field);
            }
        }

        unset($filter['excludes'], $filter['cardTypeIds']);
        self::assertBare($filter, 'rest');

        return true;
    }

    /**
     * @param array<string, mixed> $choose
     *
     * @return array{requirement: TargetRequirement, count: int}
     *
     * @throws EffectNotCompilable
     */
    private static function population(array $choose): array
    {
        $target = $choose['target'];
        $filter = is_array($target['filter'] ?? null) ? $target['filter'] : [];
        $types = array_values(array_map(strval(...), is_array($filter['cardTypeIds'] ?? null) ? $filter['cardTypeIds'] : []));
        $zone = $target['zone'] ?? null;
        $inHand = $zone === ['zoneId' => 'hand', 'owner' => ['role' => self::EACH_PLAYER]];

        if (($zone !== null && !$inHand) || ($types === [] && !$inHand) || ($target['reference'] ?? null) !== null) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, 'for_each:each_player:choose:zone');
        }

        // `#leurs-objets` — « *they control* » ou rien : les objets du siège qui choisit.
        if (($filter['controller'] ?? null) !== null
            || !in_array($filter['controllerRef'] ?? null, [null, ['role' => self::EACH_PLAYER]], true)
        ) {
            throw new EffectNotCompilable(EffectCompilationRefusal::UnsupportedField, 'for_each:each_player:choose:controller');
        }

        unset($filter['cardTypeIds'], $filter['controller'], $filter['controllerRef'], $filter['excludes']);
        self::assertBare($filter, 'choose');

        $determiner = $target['determiner'] ?? null;
        $quantity = $target['quantity'] ?? null;
        $count = match (true) {
            $determiner === 'a' && $quantity === null => 1,
            $determiner === 'exactly' && ($quantity['kind'] ?? null) === 'constant' => (int) $quantity['amount'],
            default => throw new EffectNotCompilable(
                EffectCompilationRefusal::UnsupportedField,
                'for_each:each_player:choose:' . (is_string($determiner) ? $determiner : 'shape'),
            ),
        };

        return [
            'requirement' => $inHand
                ? new TargetRequirement($types, zone: TargetZone::Hand, zoneOwner: TargetController::Friendly)
                : new TargetRequirement($types, TargetController::Friendly),
            'count' => $count,
        ];
    }

    /**
     * @param array<string, mixed> $filter
     *
     * @throws EffectNotCompilable
     */
    private static function assertBare(array $filter, string $where): void
    {
        foreach ($filter as $field => $value) {
            if ($value !== null && $value !== []) {
                throw new EffectNotCompilable(
                    EffectCompilationRefusal::UnsupportedField,
                    sprintf('for_each:each_player:%s:filter:%s', $where, $field),
                );
            }
        }
    }
}
