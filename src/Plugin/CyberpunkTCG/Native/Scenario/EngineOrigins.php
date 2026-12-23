<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

/**
 * What an object of the engine was built from, kept beside it while the tests of the engine are taped (cyberpunk
 * E12/2.9): a reader returns a `CardAbilities`, a case writes the CardAst it was read from; a referee draws from a
 * chance, a case writes its declaration.
 *
 * Filled by the taped copies of the engine only ({@see EngineCopies}); empty in every other run. Weak: an object the
 * test forgets is forgotten here.
 */
final class EngineOrigins
{
    /** @var \WeakMap<object, mixed>|null */
    private static ?\WeakMap $origins = null;

    /**
     * @template T of object
     *
     * @param T $built
     *
     * @return T
     */
    public static function keep(object $built, mixed $from): object
    {
        self::$origins ??= new \WeakMap();
        self::$origins[$built] = $from;

        return $built;
    }

    /** What the object was built from; `null` when no taped copy built it. */
    public static function of(object $built): mixed
    {
        return self::$origins[$built] ?? null;
    }
}
