<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Coverage;

use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\Dimension;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;

/**
 * <a id="declarer"></a>
 * What the engine EXECUTES, declared by the code that executes it — cyberpunk E8/1.6, read by the register
 * ({@see EngineCoverage}) and nowhere typed by hand in it.
 *
 * `EXECUTED` lists, per {@see Dimension}, the values the engine knows how to execute: a fiche of the palier C that
 * makes a genre, a trigger, a verb (or an event, a keyword, a node, a condition, a duration) executable adds its
 * value here in the same commit as the code that executes it, and the register moves with it (`make
 * cyberpunk-engine-coverage`, whose guard reddens until the tracked file is rewritten). At E8/1.6 nothing is executed.
 *
 * A dimension that is not one of {@see Dimension}, or a genre outside {@see LineGenre}, throws.
 */
final readonly class EngineCapabilities
{
    /** @var array<string, list<string>> by dimension: what the engine executes */
    public const array EXECUTED = [];

    /** @var array<string, true> by capability name */
    private array $executed;

    /** @param array<string, list<string>> $executed by dimension */
    public function __construct(array $executed)
    {
        $names = [];
        foreach ($executed as $dimension => $values) {
            foreach ($values as $value) {
                $capability = Capability::of($dimension . ':' . $value);
                if (Dimension::Genre === $capability->dimension && null === LineGenre::tryFrom($value)) {
                    throw new \InvalidArgumentException(sprintf('« %s » is not a genre of a line.', $value));
                }
                $names[$capability->name()] = true;
            }
        }
        $this->executed = $names;
    }

    /** What the engine's code declares today. */
    public static function declared(): self
    {
        return new self(self::EXECUTED);
    }

    public function executes(Capability $capability): bool
    {
        return isset($this->executed[$capability->name()]);
    }

    /** @return list<string> every capability declared, sorted */
    public function names(): array
    {
        $names = array_keys($this->executed);
        sort($names);

        return $names;
    }
}
