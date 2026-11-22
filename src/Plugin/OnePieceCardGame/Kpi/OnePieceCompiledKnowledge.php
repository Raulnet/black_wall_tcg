<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Kpi;

/**
 * What the compiler left on disk, read for one deck — one-piece E3/2.8, documented in
 * `document/deck-analyse/kpi-effect.md#lecture`.
 *
 * Three files, never a recompilation: the effect index (`Resources/Knowledge/EffectIndex.json`, gitignored, built by
 * `onepiece:index:build`), the artifacts it was built from (`Resources/Knowledge/CardAst/`, gitignored) and the
 * tracked card ledger of the compiler (`resources/ast-coverage/one_piece.cards.json`). **The index says which effect
 * belongs to which family** — this class writes no second classification of the effects; the artifact is opened only
 * to read the node an index entry names (its verb, its target, its amount, its condition).
 *
 * **Without the index or the artifact directory, nothing is measured** (a fresh checkout, `make db` before
 * `onepiece:ast:generate`): {@see OnePieceCompiledDeck::$reason} says so, and the KPI that read it publish « not
 * measured », never a zero. The files are read once per instance; the paths are relative to the project directory.
 */
final class OnePieceCompiledKnowledge
{
    public const INDEX = '/src/Plugin/OnePieceCardGame/Resources/Knowledge/EffectIndex.json';
    public const ARTIFACTS = '/src/Plugin/OnePieceCardGame/Resources/Knowledge/CardAst';
    public const AST_LEDGER = '/resources/ast-coverage/one_piece.cards.json';

    /** The states of the compiler's ledger that read a card whole: no remainder, or no text at all. */
    public const READ_STATES = ['treated', 'no_text'];

    /** @var array<string, list<array<string, mixed>>>|null family => entries of the index */
    private ?array $index = null;

    /** @var array<string, string>|null number => state of the compiler's ledger */
    private ?array $states = null;

    public function __construct(private readonly string $projectDir)
    {
    }

    public function of(OnePiecePopulation $population): OnePieceCompiledDeck
    {
        $numbers = [(string) $population->leader->getCardNumber()];
        foreach ($population->cards as $card) {
            $numbers[] = $card->number;
        }
        $reason = $this->missing();
        if (null !== $reason) {
            return OnePieceCompiledDeck::notMeasured($reason);
        }
        $states = $this->states();
        $artifacts = [];
        $unread = [];
        foreach (array_unique($numbers) as $number) {
            $state = $states[$number] ?? 'absent';
            $artifact = $this->artifact($number);
            if (!\in_array($state, self::READ_STATES, true) || null === $artifact) {
                $unread[$number] = null === $artifact && 'absent' !== $state ? 'no_artifact' : $state;
                continue;
            }
            $artifacts[$number] = $artifact;
        }
        ksort($unread, \SORT_STRING);

        return OnePieceCompiledDeck::measured($artifacts, $this->entries(array_keys($artifacts)), $unread);
    }

    /** Why nothing can be measured, or null when the index and the artifacts are on disk. */
    private function missing(): ?string
    {
        if (!is_dir($this->projectDir . self::ARTIFACTS)) {
            return 'artefacts absents : lancer make onepiece-ast-generate';
        }
        if (!is_file($this->projectDir . self::INDEX)) {
            return 'index des effets absent : lancer make onepiece-index-build';
        }
        if (!is_file($this->projectDir . self::AST_LEDGER)) {
            return 'registre du compilateur absent : resources/ast-coverage/one_piece.cards.json';
        }

        return null;
    }

    /**
     * The index entries of the cards read whole, by family, in the index's order.
     *
     * @param list<string> $numbers
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function entries(array $numbers): array
    {
        $kept = array_fill_keys($numbers, true);
        $entries = [];
        foreach ($this->index() as $family => $list) {
            $entries[$family] = array_values(array_filter(
                $list,
                static fn (array $entry): bool => isset($kept[(string) ($entry['card'] ?? '')]),
            ));
        }

        return $entries;
    }

    /** @return array<string, list<array<string, mixed>>> */
    private function index(): array
    {
        if (null === $this->index) {
            $document = $this->decode($this->projectDir . self::INDEX);
            $this->index = [];
            foreach ((array) ($document['index'] ?? []) as $family => $list) {
                $this->index[(string) $family] = array_values(array_filter((array) $list, 'is_array'));
            }
        }

        return $this->index;
    }

    /** @return array<string, string> */
    private function states(): array
    {
        if (null === $this->states) {
            $this->states = [];
            foreach ((array) ($this->decode($this->projectDir . self::AST_LEDGER)['cards'] ?? []) as $line) {
                if (\is_array($line) && isset($line['number'], $line['state'])) {
                    $this->states[(string) $line['number']] = (string) $line['state'];
                }
            }
        }

        return $this->states;
    }

    /** @return array<string, mixed>|null */
    private function artifact(string $number): ?array
    {
        $file = $this->projectDir . self::ARTIFACTS . '/' . $number . '.json';

        return is_file($file) ? $this->decode($file) : null;
    }

    /** @return array<string, mixed> */
    private function decode(string $file): array
    {
        $document = json_decode((string) file_get_contents($file), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($document) ? $document : [];
    }
}
