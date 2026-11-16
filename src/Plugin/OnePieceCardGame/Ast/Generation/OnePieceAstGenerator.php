<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Generation;

use App\Plugin\OnePieceCardGame\Ast\Assembly\TrackedCardCorpus;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstAssembler;
use App\Plugin\OnePieceCardGame\Ast\OnePieceAstValidator;

/**
 * **Compiles the tracked corpus into one artifact per card number** (one-piece E4/4.1, ⚖️ E4-3): each number of
 * `Cards/cards.normalized.json` assembled once from its English face (ADR 0206, ADR 0208), validated, and written only
 * when the validator accepts it. No database, no network.
 *
 * A refused artifact is not written, and an artifact a previous run left for that number is removed — it would read as
 * the current one. A FULL run (no `--card-number`, no `--set`) also removes the artifact of a number that is no longer
 * in the corpus; a partial run removes nothing else.
 */
final class OnePieceAstGenerator
{
    /** @var (callable(string, array<mixed>): void)|null */
    private $onCompiled = null;

    public function __construct(
        private readonly TrackedCardCorpus $corpus,
        private readonly CardSetIndex $sets,
        private readonly OnePieceAstAssembler $assembler,
        private readonly OnePieceAstValidator $validator,
    ) {
    }

    /** @param callable(string, array<mixed>): void $listener called with each compiled artifact, written or not */
    public function onCompiled(callable $listener): void
    {
        $this->onCompiled = $listener;
    }

    /**
     * The numbers a scope names, in number order — the whole corpus when both lists are empty.
     *
     * @param list<string> $cardNumbers
     * @param list<string> $sets
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException naming a number or a Set the corpus does not have
     */
    public function scope(array $cardNumbers, array $sets): array
    {
        $all = $this->corpus->numbers();
        if ($cardNumbers === [] && $sets === []) {
            return $all;
        }
        $unknown = array_values(array_diff($cardNumbers, $all));
        if ($unknown !== []) {
            throw new \InvalidArgumentException('Numéro(s) absent(s) du corpus : ' . implode(', ', $unknown));
        }
        $numbers = $cardNumbers;
        foreach ($sets as $set) {
            $numbers = [...$numbers, ...($this->sets->numbersOf($set)
                ?? throw new \InvalidArgumentException("Aucun Set « {$set} » au corpus (code ou seriesId)."))];
        }
        $numbers = array_values(array_unique($numbers));
        sort($numbers, \SORT_STRING);

        return $numbers;
    }

    /** @param list<string> $numbers what {@see scope()} gave */
    public function generate(array $numbers, ArtifactDirectory $directory, OnePieceAstRunLog $log): OnePieceAstRunLog
    {
        $started = hrtime(true);
        foreach ($numbers as $number) {
            $this->compile($number, $directory, $log);
        }
        if ($log->full) {
            foreach (array_diff($directory->numbers(), $numbers) as $orphan) {
                $log->removed[] = $orphan;
                $log->dryRun || $directory->remove($orphan);
            }
        }
        $log->durationMs = intdiv(hrtime(true) - $started, 1_000_000);
        $log->dryRun || $directory->writeLog($log->toArray());

        return $log;
    }

    private function compile(string $number, ArtifactDirectory $directory, OnePieceAstRunLog $log): void
    {
        ++$log->seen;
        $face = $this->corpus->face($number);
        $artifact = $this->assembler->assemble($number, $face);
        ++$log->compiled;
        if ($face === null) {
            $log->withoutEnglishFace[] = $number;
        } elseif (trim((string) $face->text) === '' && trim((string) $face->triggerText) === '') {
            $log->withoutText[] = $number;
        }
        $this->onCompiled !== null && ($this->onCompiled)($number, $artifact);
        $validation = $this->validator->validate($artifact, $face?->text, $face?->triggerText);
        if (!$validation->valid) {
            $log->refused[$number] = $validation->violations;
            $log->dryRun || $directory->remove($number);

            return;
        }
        $changed = $log->dryRun
            ? !is_file($directory->path($number)) || file_get_contents($directory->path($number))
                !== ArtifactDirectory::encode($artifact)
            : $directory->write($number, $artifact);
        $changed ? ++$log->written : ++$log->unchanged;
    }
}
