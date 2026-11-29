<?php

declare(strict_types=1);

namespace App\Tests\Support\PhpUnit;

/**
 * Écrit le relevé de `MemoryRecorderExtension`, une ligne CSV par instant, dans l'ordre d'exécution.
 *
 * **Une ligne écrite et vidée à chaque classe**, jamais un tableau tenu jusqu'à la fin : un passage qui meurt sur
 * la limite de mémoire laisse ainsi son relevé jusqu'à la dernière classe finie — c'est précisément le passage
 * qu'on veut lire. Le relevé lui-même ne retient donc rien d'autre que quelques entiers.
 *
 * Colonnes : `order`, `kind` (`bootstrap`, `execution_started`, `class`), `class`, `tests`, `usage_mb` (après
 * `gc_collect_cycles()`), `delta_mb` (depuis la ligne précédente), `peak_mb` (le pic PENDANT cette classe),
 * `run_peak_mb` (le pic du passage jusque-là), `real_mb` (`memory_get_usage(true)`, ce que le processus a pris au
 * système), `real_peak_mb` (son pic sur le passage), `collected` (cycles rendus par ce `gc_collect_cycles()`),
 * `elapsed_s` (depuis l'amorçage).
 *
 * **`real_*` est ce que `memory_limit` compare** : le gestionnaire de mémoire de PHP la confronte aux blocs pris au
 * système, pas aux octets vivants, si bien qu'un passage meurt quand `real_peak_mb` l'atteint — fragmentation
 * comprise — alors que `usage_mb` en est encore loin.
 *
 * **Le pic se relève à chaque test, pas à la fin de la classe** : PHPUnit 12 appelle `memory_reset_peak_usage()`
 * à chaque `Test\Prepared` (`DispatchingEmitter::testPrepared()`), donc `memory_get_peak_usage()` lu en fin de
 * classe ne dirait que le pic du DERNIER test. `notePeak()` est appelé à la fin de chaque test et de chaque
 * `setUpBeforeClass`, avant la remise à zéro suivante.
 */
final class MemoryRecorder
{
    private const MB = 1048576;

    private const HEADER = 'order,kind,class,tests,usage_mb,delta_mb,peak_mb,run_peak_mb,'
        ."real_mb,real_peak_mb,collected,elapsed_s\n";

    /** @var resource */
    private $handle;

    private int $order = 0;

    private ?int $previous = null;

    private int $classPeak = 0;

    private int $runPeak = 0;

    private int $realPeak = 0;

    private readonly float $start;

    public function __construct(string $path)
    {
        $directory = \dirname($path);

        if (!is_dir($directory) && !mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new \RuntimeException(\sprintf('Impossible de créer « %s ».', $directory));
        }

        $handle = fopen($path, 'w');

        if ($handle === false) {
            throw new \RuntimeException(\sprintf('Impossible d\'écrire « %s ».', $path));
        }

        $this->handle = $handle;
        $this->start = microtime(true);
        fwrite($this->handle, self::HEADER);
    }

    public function notePeak(): void
    {
        $this->classPeak = max($this->classPeak, memory_get_peak_usage());
        $this->runPeak = max($this->runPeak, $this->classPeak);
        $this->realPeak = max($this->realPeak, memory_get_peak_usage(true));
    }

    public function record(string $kind, string $class, int $tests): void
    {
        $this->notePeak();
        $peak = $this->classPeak;
        $this->classPeak = 0;
        $collected = gc_collect_cycles();
        $usage = memory_get_usage();
        $delta = $this->previous === null ? 0 : $usage - $this->previous;
        $this->previous = $usage;

        fwrite($this->handle, \sprintf(
            "%d,%s,%s,%d,%.2f,%.2f,%.2f,%.2f,%.2f,%.2f,%d,%.1f\n",
            ++$this->order,
            $kind,
            $class,
            $tests,
            $usage / self::MB,
            $delta / self::MB,
            $peak / self::MB,
            $this->runPeak / self::MB,
            memory_get_usage(true) / self::MB,
            $this->realPeak / self::MB,
            $collected,
            microtime(true) - $this->start,
        ));
        fflush($this->handle);
    }
}
