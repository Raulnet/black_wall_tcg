<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Coverage;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\Capability;
use App\Plugin\CyberpunkTCG\Game\Ability\Dimension;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;

/**
 * <a id="declarer"></a>
 * What the engine EXECUTES, declared by the code that executes it — cyberpunk E8/1.6, read by the register
 * ({@see EngineCoverage}) and nowhere typed by hand in it.
 *
 `declared()` is DERIVED from the handlers the executor registers (`Effect\Handlers::standard()`, E8/2.12): a fiche
 * of the palier C that makes a trigger, a verb or a condition executable registers its handler, and the register
 * moves with it (`make cyberpunk-engine-coverage`, whose guard reddens until the tracked file is rewritten).
 *
 * **A form the handlers do not read** is theirs to name (`unread()`, E8/2.13): with the handlers given, a line whose
 * capabilities are all declared but one form of which no handler reads stays skipped, its cause `form`.
 *
 * A dimension that is not one of {@see Dimension}, or a genre outside {@see LineGenre}, throws.
 */
final readonly class EngineCapabilities
{
    /** @var array<string, true> by capability name */
    private array $executed;

    /** @param array<string, list<string>> $executed by dimension */
    public function __construct(array $executed, private ?Handlers $reader = null)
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

    /** What the engine's code declares today: what its handlers execute. */
    public static function declared(): self
    {
        $handlers = Handlers::standard();

        return new self($handlers->capabilities(), $handlers);
    }

    /** What of the line no handler reads, `null` when every form is read — or when no handlers are given. */
    public function unread(AbilityLine $line): ?string
    {
        return $this->reader?->unread($line);
    }

    /** E8/2.20: a persistent line a reader consults — a cost change paid, a form read at each reading. */
    public function persistentLine(AbilityLine $line): bool
    {
        return $this->reader?->persistentLine($line) ?? false;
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
