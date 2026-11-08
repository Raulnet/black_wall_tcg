<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Exception\InvalidPlay;

/**
 * **La ligne normale d'un Play** — `normalLine` de `Play.schema.json` (task 1.8, `06-4-4`) : ses tours clés, comptés
 * depuis le début de la partie (règle 302), un au moins, chacun ≥ 1, sans doublon. Qu'ils tiennent dans l'horizon
 * du Play est tenu par {@see Play}, qui seul connaît l'horizon.
 */
final readonly class NormalLine
{
    private const PATH = 'normalLine.keyTurns';

    /**
     * @param list<int> $keyTurns
     */
    public function __construct(public array $keyTurns)
    {
        if ($keyTurns === []) {
            throw InvalidPlay::empty(self::PATH);
        }
        PlayGuard::list($keyTurns, self::PATH, true);
        foreach ($keyTurns as $index => $turn) {
            PlayGuard::atLeast($turn, 1, sprintf('%s[%d]', self::PATH, $index));
        }
    }

    /** Le nombre de tours que la ligne couvre, du premier tour clé au dernier, bornes incluses. */
    public function span(): int
    {
        \assert($this->keyTurns !== [], 'a normal line has one key turn at least, by construction');

        return max($this->keyTurns) - min($this->keyTurns) + 1;
    }
}
