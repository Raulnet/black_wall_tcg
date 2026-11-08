<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook;

use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayGuard;
use InvalidArgumentException;
use JsonSerializable;

/**
 * **La référence épinglée à un Play** (guideline §5.2, `$defs.PlayReference` de
 * `Playbook.schema.json`, task E2/1.11) : un identifiant, une version et un rôle — de sorte qu'une
 * révision du Play ne change pas un Playbook sans que sa mise à niveau soit écrite.
 *
 * L'identifiant suit le motif `$defs.Slug` de `Play.schema.json` ({@see PlayGuard::SLUG_PATTERN}),
 * le nom du fichier `Resources/Plays/{id}.json` ; la version est celle du Play, ≥ 1.
 */
final readonly class PlayReference implements JsonSerializable
{
    public function __construct(
        public string $id,
        public int $version,
        public PlayRole $role,
    ) {
        if (preg_match(PlayGuard::SLUG_PATTERN, $id) !== 1) {
            throw new InvalidArgumentException(sprintf('Play reference "%s" is not a Play id (slug).', $id));
        }

        if ($version < 1) {
            throw new InvalidArgumentException(sprintf(
                'Play reference "%s" pins version %d: a Play version starts at 1.',
                $id,
                $version,
            ));
        }
    }

    /** @return array{id: string, version: int, role: string} */
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'version' => $this->version, 'role' => $this->role->value];
    }
}
