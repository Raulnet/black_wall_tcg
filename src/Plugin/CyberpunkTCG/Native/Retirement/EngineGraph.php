<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Retirement;

/**
 * Who reaches the PHP engine, and by which chain, over every class of `src/` (cyberpunk E12/0.1).
 *
 * <a id="le-graphe"></a>
 * An edge goes from a class to each class it names ([what a name is](PhpNames.php#ce-qui-est-un-nom)). The search
 * walks the edges backwards from the classes that name the engine, **to the fixed point: no depth bounds it**, and
 * keeps the shortest chain. A command of the Core never names a plugin: it reaches the engine through a contract the
 * container resolves. That second edge — a `Core` interface to the class of THIS plugin that implements it — is
 * followed only when `$contracts` is true, and only commands no plain chain reaches are read from it.
 */
final readonly class EngineGraph
{
    public const string ENGINE = 'App\\Plugin\\CyberpunkTCG\\Game\\';
    public const string ENGINE_TESTS = 'App\\Tests\\Plugin\\CyberpunkTCG\\Game\\';

    private const string PLUGIN = 'App\\Plugin\\CyberpunkTCG\\';

    /** @param array<string, PhpNames> $classes the names each class refers to, by class */
    public function __construct(private array $classes)
    {
    }

    public static function of(RepositoryFiles $files): self
    {
        $classes = [];
        foreach ($files->under('src', ['php']) as $path) {
            $classes[self::classOf($path)] = PhpNames::of($files->read($path));
        }

        return new self($classes);
    }

    /** The class a path of `src/` declares (PSR-4). */
    public static function classOf(string $path): string
    {
        return 'App\\' . str_replace('/', '\\', substr($path, \strlen('src/'), -\strlen('.php')));
    }

    /**
     * @return array<string, list<string>> each class outside the engine that reaches it → its shortest chain, itself
     *                                     first, the class that names the engine last
     */
    public function chains(bool $contracts = false): array
    {
        $readers = $this->readers($contracts);
        $chains = [];
        foreach ($this->classes as $class => $names) {
            if (!str_starts_with($class, self::ENGINE) && [] !== $names->under(self::ENGINE)) {
                $chains[$class] = [$class];
            }
        }
        $queue = array_keys($chains);
        while (null !== $class = array_shift($queue)) {
            foreach ($readers[$class] ?? [] as $reader) {
                if (!isset($chains[$reader]) && !str_starts_with($reader, self::ENGINE)) {
                    $chains[$reader] = [$reader, ...$chains[$class]];
                    $queue[] = $reader;
                }
            }
        }

        return $chains;
    }

    /** @return array<string, list<string>> each class → the classes that name it */
    private function readers(bool $contracts): array
    {
        $readers = [];
        foreach ($this->classes as $class => $names) {
            foreach ($names->names as $name) {
                if (isset($this->classes[$name])) {
                    $readers[$name][] = $class;
                }
            }
            if (!$contracts || !str_starts_with($class, self::PLUGIN)) {
                continue;
            }
            foreach ($names->implements as $interface) {
                if (str_starts_with($interface, 'App\\Core\\')) {
                    $readers[$class][] = $interface;
                }
            }
        }

        return $readers;
    }
}
