<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * Who carries a line of a Gear (CardAst `Line.bearer`, cyberpunk E2/2.5) — cyberpunk E8/1.6.
 *
 * - `gear` — the Gear itself, the line names « this Gear » (4.11.2);
 * - `equipped_card` — the Unit or Legend equipped inherits it and reads it as printed on itself (3.18.3, 4.11.3);
 * - `unsaid` — neither: the artifact does not choose and carries the question recorded (`$question`).
 *
 * Only a line of ability of a Gear has one.
 */
final readonly class Bearer
{
    public const array BY = ['gear', 'equipped_card', 'unsaid'];

    public function __construct(
        public string $by,
        public ?string $rule,
        public ?string $because = null,
        public ?string $question = null,
    ) {
        if (!\in_array($by, self::BY, true)) {
            throw new \InvalidArgumentException(sprintf('A bearer is %s, not « %s ».', implode(', ', self::BY), $by));
        }
    }

    public function isUnsaid(): bool
    {
        return 'unsaid' === $this->by;
    }
}
