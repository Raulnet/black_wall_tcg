<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast\Grammar;

use App\Plugin\CyberpunkTCG\Ast\CyberpunkAstVocabulary;

/**
 * **The modifiers of a clause, read off before its template** (cyberpunk E2/2.1): its duration (a form of the
 * `durations` vocabulary, wherever it stands), « while fighting X », « for each X », « to a minimum of N €$ »,
 * « for free », « instead », « in a random order », « once », « after you play it », « if it can ». What remains is
 * the instruction itself, which {@see InstructionReader} reads. A modifier that does not read (« for each » followed
 * by no target) is left in place, so that the clause stays unread rather than read wrong.
 */
final class ModifierReader
{
    /** Suffixes with no slot: [pattern, field path, value]. */
    private const SUFFIXES = [
        ['/ for free$/i', 'free', true],
        ['/ instead$/i', 'link', 'instead'],
        ['/ in a random order$/i', 'order', 'random'],
        ['/ after you play it$/i', 'link', 'after'],
        ['/ if it can$/i', null, null],
    ];

    public function __construct(
        private readonly CyberpunkAstVocabulary $vocabulary,
        private readonly NounPhraseReader $phrases,
    ) {
    }

    /**
     * @return array{0: string, 1: array<string, mixed>} the clause without its modifiers, and the fields they fill
     */
    public function read(string $clause): array
    {
        $fields = [];
        $core = trim($clause);
        do {
            $before = $core;
            [$core, $fields] = $this->suffix($core, $fields);
            [$core, $fields] = $this->duration($core, $fields);
        } while ($core !== $before);

        return [trim($core, " ,\t"), $fields];
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function suffix(string $core, array $fields): array
    {
        foreach (self::SUFFIXES as [$pattern, $field, $value]) {
            if (preg_match($pattern, $core) === 1 && ($field === null || !isset($fields[$field]))) {
                $core = (string) preg_replace($pattern, '', $core);

                return [$core, $field === null ? $fields : $fields + [$field => $value]];
            }
        }
        if (!isset($fields['minimum']) && preg_match('/^(.+), to a minimum of (\d+) €\$$/i', $core, $m) === 1) {
            return [$m[1], $fields + ['minimum' => (int) $m[2]]];
        }
        if (!isset($fields['forEach']) && preg_match('/^(.+?) for (each .+)$/i', $core, $m) === 1) {
            $each = $this->phrases->read($m[2]);
            if ($each !== null) {
                return [$m[1], $fields + ['forEach' => $each]];
            }
        }

        return [$core, $fields];
    }

    /**
     * The duration, wherever it stands, longest form first ; « while fighting X » keeps what it fights as the
     * instruction's object.
     *
     * @param array<string, mixed> $fields
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function duration(string $core, array $fields): array
    {
        if (!isset($fields['while'])) {
            $while = $this->vocabulary->alternation('durations:while');
            if (preg_match('/^(.+) ('.$while.')(?: (.+))?$/i', $core, $m) === 1) {
                $object = isset($m[3]) ? $this->phrases->read($m[3]) : [];
                if ($object !== null) {
                    $id = $this->vocabulary->idFor('durations:while', $m[2]);

                    return [$m[1], $fields + ['while' => $id] + ($object === [] ? [] : ['object' => $object])];
                }
            }
        }
        foreach (['duration' => 'durations:duration', 'frequency' => 'durations:frequency'] as $field => $vocabulary) {
            if (isset($fields[$field])) {
                continue;
            }
            $forms = $this->vocabulary->alternation($vocabulary);
            if (preg_match('/(?:^|(?<=[ ,]))('.$forms.')(?=$|[ ,])/i', $core, $m, \PREG_OFFSET_CAPTURE) === 1) {
                $id = $this->vocabulary->idFor($vocabulary, $m[1][0]);
                $offset = $m[1][1];
                $core = substr($core, 0, $offset).substr($core, $offset + \strlen($m[1][0]));

                return [trim((string) preg_replace('/\s+/', ' ', $core), ' ,'), $fields + [$field => $id]];
            }
        }

        return [$core, $fields];
    }
}
