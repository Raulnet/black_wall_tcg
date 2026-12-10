<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\State\Effect;

/**
 * The shared checks of the effect keys (contract 1.5, E8/1.7). A place inside the ability of one line of a CardAst is
 * written as the CardAst writes the `at` of an `antecedent`: `effects.0.target`, `triggers.0.event.actor`, `effects.1`
 * (a `delayed` node), `options.0.effects.0`. The state checks its SHAPE only — keys and indexes joined by dots, a key
 * first —: what it points at is read from the CardAst by `Ability\Abilities`, which the state never imports.
 */
final class AbilityPath
{
    private const string SHAPE = '/^[a-z][A-Za-z]*(\.([a-z][A-Za-z]*|0|[1-9]\d*))*$/';

    public static function check(string $path, string $what): string
    {
        if (1 !== preg_match(self::SHAPE, $path)) {
            throw new \InvalidArgumentException(sprintf(
                'The %s "%s" is not a place in an ability (`effects.0.target`).',
                $what,
                $path,
            ));
        }

        return $path;
    }

    public static function seat(int $seat, string $what): int
    {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('The %s is seat 0 or 1, not %d.', $what, $seat));
        }

        return $seat;
    }

    /** `AbilityLine::$index`: a line of a CardAst, stable for a given corpus (E8/1.6). */
    public static function line(int $line): int
    {
        if ($line < 0) {
            throw new \InvalidArgumentException(sprintf('A line of a CardAst is indexed from 0, not %d.', $line));
        }

        return $line;
    }

    /**
     * @param array<mixed> $data
     *
     * @return list<string>
     */
    public static function identities(array $data, string $key): array
    {
        $list = $data[$key] ?? null;
        if (!is_array($list) || !array_is_list($list)) {
            throw new \InvalidArgumentException(sprintf('State key "%s" must be a list.', $key));
        }

        return array_map(static function (mixed $id) use ($key): string {
            if (!is_string($id) || '' === $id) {
                throw new \InvalidArgumentException(sprintf('State key "%s" lists card identities.', $key));
            }

            return $id;
        }, $list);
    }
}
