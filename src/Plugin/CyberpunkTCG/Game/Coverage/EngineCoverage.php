<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Coverage;

use App\Plugin\CyberpunkTCG\Game\Ability\AbilityLine;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactReader;
use App\Plugin\CyberpunkTCG\Game\Ability\CardAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\Dimension;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;

/**
 * <a id="le-registre"></a>
 * **The register of the engine** — cyberpunk E8/1.6, tracked in `resources/engine-coverage/cyberpunk_tcg.json`: one
 * entry per card and per printed line, its state ({@see LineVerdict}), and a total per Set — a card counts in every Set
 * of its printings, as the coverage of the compiler.
 *
 * It is DERIVED: from the lines the CardAst carries ({@see AbilityLine::$carries}) and from what the code declares it
 * executes ({@see EngineCapabilities}); a line is `executed` only when everything it carries is, in every form its
 * handlers read (cause `form` otherwise, E8/2.13). Nothing in it is
 * typed by hand, and its guard (`cyberpunk:engine:coverage --check`) reddens when the file no longer is what the code
 * gives.
 */
final class EngineCoverage
{
    public const string PATH = 'resources/engine-coverage/cyberpunk_tcg.json';

    public function __construct(private readonly EngineCapabilities $capabilities)
    {
    }

    public function verdict(AbilityLine $line): LineVerdict
    {
        if (!$line->isAbility()) {
            return new LineVerdict($line->index, $line->genre->value, 'not_ability');
        }
        $causes = [];
        $missing = [];
        if ($line->unparsed) {
            $causes[] = SkipCause::Unparsed;
        }
        if (null !== $line->bearer && $line->bearer->isUnsaid()) {
            $causes[] = SkipCause::BearerUnsaid;
        }
        $persistent = $this->capabilities->persistentLine($line);
        foreach ($line->carries as $capability) {
            if ($persistent && \in_array($capability->dimension, [Dimension::Verb, Dimension::Duration], true)) {
                continue; // E8/2.17, E8/2.20: a cost's verbs and a persistent form's are read by their reader
            }
            if (LineGenre::Replacement === $line->genre && 'condition:event' === $capability->name()) {
                continue; // E8/2.21: its « would » event is the action it replaces, read by `Effect\Replacement`
            }
            if (!$this->capabilities->executes($capability)) {
                $causes[] = SkipCause::of($capability->dimension);
                $missing[] = $capability->name();
            }
        }
        $form = [] === $causes ? $this->capabilities->unread($line) : null;
        if (null !== $form) {
            return new LineVerdict($line->index, $line->genre->value, 'skipped', SkipCause::Form, [$form]);
        }
        if ([] === $causes) {
            return new LineVerdict($line->index, $line->genre->value, 'executed');
        }
        usort($causes, static fn (SkipCause $one, SkipCause $other): int => $one->rank() <=> $other->rank());

        return new LineVerdict($line->index, $line->genre->value, 'skipped', $causes[0], $missing);
    }

    /**
     * @param list<CardAbilities> $cards in corpus order
     *
     * @return array<string, mixed> the register, as it is written
     */
    public function register(array $cards): array
    {
        $entries = [];
        $total = self::empty();
        $sets = [];
        foreach ($cards as $card) {
            $verdicts = self::options(array_map($this->verdict(...), $card->lines), $card->lines);
            $entries[] = [
                'card' => $card->card,
                'sets' => $card->sets,
                'lines' => array_map(static fn (LineVerdict $one): array => $one->toArray(), $verdicts),
            ];
            $total = self::add($total, $verdicts);
            foreach ($card->sets as $set) {
                $sets[$set] = self::add($sets[$set] ?? self::empty(), $verdicts);
            }
        }
        ksort($sets);

        return [
            'game' => 'cyberpunk_tcg',
            'cardAst' => ArtifactReader::SCHEMAS,
            'causes' => array_column(SkipCause::cases(), 'value'),
            'executes' => $this->capabilities->names(),
            'total' => $total,
            'sets' => $sets,
            'cards' => $entries,
        ];
    }

    /**
     * Reads every entry of a register back — a state or a cause outside the vocabulary throws, naming it.
     *
     * @param array<mixed> $register
     */
    public static function verify(array $register): void
    {
        foreach ((array) ($register['cards'] ?? []) as $card) {
            foreach ((array) (\is_array($card) ? ($card['lines'] ?? []) : []) as $line) {
                LineVerdict::fromArray((array) $line);
            }
        }
    }

    /**
     * E8/2.17, 10.31: the options of a choice (`choice_options`) are executed or skipped with the line whose choice
     * they fill (`ofLine`), its cause and what it misses theirs.
     *
     * @param list<LineVerdict> $verdicts
     * @param list<AbilityLine> $lines
     *
     * @return list<LineVerdict>
     */
    private static function options(array $verdicts, array $lines): array
    {
        $byIndex = [];
        foreach ($verdicts as $verdict) {
            $byIndex[$verdict->index] = $verdict;
        }
        foreach ($lines as $rank => $line) {
            $of = null === $line->ofLine ? null : ($byIndex[$line->ofLine] ?? null);
            if (LineGenre::ChoiceOptions === $line->genre && null !== $of) {
                $genre = $line->genre->value;
                $verdicts[$rank] = new LineVerdict($line->index, $genre, $of->state, $of->cause, $of->missing);
            }
        }

        return array_values($verdicts);
    }

    /** @return array<string, mixed> */
    private static function empty(): array
    {
        return [
            'cards' => 0, 'cardsExecuted' => 0, 'cardsWithoutAbility' => 0,
            'lines' => 0, 'executed' => 0, 'skipped' => 0, 'notAbility' => 0,
            'byCause' => array_fill_keys(array_column(SkipCause::cases(), 'value'), 0),
        ];
    }

    /**
     * @param array<string, mixed> $counts
     * @param list<LineVerdict>    $verdicts
     *
     * @return array<string, mixed>
     */
    private static function add(array $counts, array $verdicts): array
    {
        $states = array_count_values(array_map(static fn (LineVerdict $one): string => $one->state, $verdicts));
        $abilities = ($states['executed'] ?? 0) + ($states['skipped'] ?? 0);
        ++$counts['cards'];
        $counts['cardsWithoutAbility'] += 0 === $abilities ? 1 : 0;
        $counts['cardsExecuted'] += $abilities > 0 && 0 === ($states['skipped'] ?? 0) ? 1 : 0;
        $counts['lines'] += $abilities;
        $counts['executed'] += $states['executed'] ?? 0;
        $counts['skipped'] += $states['skipped'] ?? 0;
        $counts['notAbility'] += $states['not_ability'] ?? 0;
        foreach ($verdicts as $verdict) {
            if (null !== $verdict->cause) {
                ++$counts['byCause'][$verdict->cause->value];
            }
        }

        return $counts;
    }
}
