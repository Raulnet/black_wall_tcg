<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

/**
 * <a id="l-accroche"></a>
 * How the tape hooks on the engine without changing a line of it (cyberpunk E12/2.9): in the process that tapes, and in
 * no other, the classes below are loaded from a COPY of their source, written under `var/`, where each method a gesture
 * goes through is wrapped by a call to {@see EngineTape}.
 *
 * An autoloader placed before Composer's serves the copies; the engine's own files, the tests and every other run are
 * untouched. The copy is made at each run from the source of the moment. A signature it does not find exactly once
 * stops the run: a change of the engine may break the tape, never silence it.
 */
final readonly class EngineCopies
{
    private const string ENGINE = 'App\\Plugin\\CyberpunkTCG\\Game\\';
    private const string TAPE = '\\' . EngineTape::class;
    private const string ORIGINS = '\\' . EngineOrigins::class;

    /** @var array<string, array<string, string>> by class, the method wrapped and the body that calls it */
    private const array WRAPPED = [
        'Engine\\Referee' => [
            'public function advance(GameState $state): ?StepTaken' => 'return ' . self::TAPE
                . '::advance($this, [$this->cards, $this->abilities], $state, fn () => $this->%s($state));',
            'public function offer(GameState $state): ?Offer' => 'return ' . self::TAPE
                . '::offer($this, [$this->cards, $this->abilities], $state, fn () => $this->%s($state));',
            'public function answer(GameState $state, int $seat, string $actionId): Answer' => 'return ' . self::TAPE
                . '::answer($this, [$this->cards, $this->abilities], $state, $seat, $actionId,'
                . ' fn () => $this->%s($state, $seat, $actionId));',
        ],
        'Engine\\Concession' => [
            'public static function of(GameState $state, int $seat): GameState' => 'return ' . self::TAPE
                . '::concede($state, $seat, static fn () => self::%s($state, $seat));',
        ],
        'Request\\LegalActions' => [
            "public static function offer(\n        GameState \$state,\n"
                . "        ?CharacteristicsReader \$cards = null,\n        ?Abilities \$abilities = null,\n    ): ?Offer" => 'return ' . self::TAPE
                . '::offer(null, [$cards, $abilities], $state, static fn () => self::%s($state, $cards, $abilities));',
        ],
        'Request\\Offer' => [
            'public function judge(int $seat, string $actionId): ActionVerdict' => 'return ' . self::TAPE
                . '::judge($this, $seat, $actionId, fn () => $this->%s($seat, $actionId));',
        ],
        'Ability\\ArtifactReader' => [
            'public static function card(array $artifact, string $card): CardAbilities' => 'return ' . self::ORIGINS
                . '::keep(self::%s($artifact, $card), $artifact);',
        ],
        'Ability\\ArtifactNodes' => [
            'public static function ability(array $ability): Ability' => 'return ' . self::ORIGINS
                . '::keep(self::%s($ability), $ability);',
        ],
    ];

    /** @var array<string, string> by class, what its constructor says first */
    private const array BUILT = [
        'Engine\\Referee' => self::ORIGINS . '::keep($this, $chance);',
        'Chance\\DeclaredChance' => self::ORIGINS . '::keep($this, $draws);',
        'Chance\\DrawList' => self::ORIGINS . '::keep($this, $draws);',
        'Declared\\DeclaredSetupDraws' => self::ORIGINS . '::keep($this, $declaration);',
    ];

    /** The engine of the effects called without a referee: no gesture, but the register says so. */
    private const string EFFECTS = 'Effect\\EffectEngine';

    public function __construct(private string $projectDir, private string $directory)
    {
    }

    /** Serves the copies to this process; refuses a class already loaded, whose calls would not be taped. */
    public function serve(): void
    {
        is_dir($this->directory) || mkdir($this->directory, 0o775, true);
        $files = [];
        foreach ([...array_keys(self::WRAPPED + self::BUILT), self::EFFECTS] as $class) {
            if (class_exists(self::ENGINE . $class, false)) {
                throw new \LogicException(sprintf('%s is already loaded: its calls would not be taped.', $class));
            }
            $file = $this->directory . '/' . str_replace('\\', '-', $class) . '.php';
            file_put_contents($file, $this->copy($class));
            $files[self::ENGINE . $class] = $file;
        }
        spl_autoload_register(static function (string $class) use ($files): void {
            if (isset($files[$class])) {
                require $files[$class];
            }
        }, true, true);
    }

    private function copy(string $class): string
    {
        $path = 'src/Plugin/CyberpunkTCG/Game/' . str_replace('\\', '/', $class) . '.php';
        $source = (string) file_get_contents($this->projectDir . '/' . $path);
        foreach (self::WRAPPED[$class] ?? [] as $signature => $body) {
            $source = self::wrapped($source, $signature, $body, $path);
        }
        if (isset(self::BUILT[$class])) {
            $source = self::opened($source, '/public function __construct\([^{]*\{/', self::BUILT[$class], $path, 1);
        }
        if (self::EFFECTS === $class) {
            $source = self::opened($source, '/public function (?!__)\w+\([^{]*\{/', self::TAPE . '::effects();', $path);
        }

        return $source;
    }

    /** The method renamed and private, and one of its signature that calls it through the tape. */
    private static function wrapped(string $source, string $signature, string $body, string $path): string
    {
        if (1 !== substr_count($source, $signature) || 1 !== preg_match('/function (\w+)\(/', $signature, $name)) {
            throw new \RuntimeException(sprintf(
                '%s: « %s » is not there once, the tape cannot hook.',
                $path,
                $signature,
            ));
        }
        $renamed = 'untaped' . ucfirst($name[1]);
        $private = str_replace(['public ', 'function ' . $name[1]], ['private ', 'function ' . $renamed], $signature);
        $taped = $signature . "\n    {\n        " . sprintf($body, $renamed) . "\n    }\n\n    " . $private;

        return str_replace($signature, $taped, $source);
    }

    /** The statement written first in the body of each method the pattern matches. */
    private static function opened(
        string $source,
        string $method,
        string $says,
        string $path,
        ?int $times = null,
    ): string {
        $add = static fn (array $found): string => $found[0] . "\n        " . $says;
        $opened = (string) preg_replace_callback($method, $add, $source, -1, $count);
        if (0 === $count || (null !== $times && $times !== $count)) {
            throw new \RuntimeException(sprintf('%s: no method matches %s, the tape cannot hook.', $path, $method));
        }

        return $opened;
    }
}
