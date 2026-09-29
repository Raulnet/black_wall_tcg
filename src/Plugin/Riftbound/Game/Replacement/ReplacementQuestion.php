<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **371.2.a — la question qu'un Replacement OPTIONNEL pose à son contrôleur, au moment de
 * l'événement** (task-160, schéma 1.67, [ADR 0098](../../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md)).
 *
 * Trois champs : **quel** objet allait mourir, **qui** décide (374 : le contrôleur de la source du
 * Replacement, pas celui de l'objet), et — quand le pas qui a produit la mort était le GESTE d'un
 * siège — ce geste, à rejouer une fois la question tranchée ({@see ReplacementChoices}
 * `#rejouer-le-pas`).
 */
final readonly class ReplacementQuestion implements \JsonSerializable
{
    public function __construct(
        public string $instanceId,
        public int $seatIndex,
        public ?string $replayActionId = null,
        public ?int $replaySeatIndex = null,
    ) {
        if (($replayActionId === null) !== ($replaySeatIndex === null)) {
            throw new \LogicException('Rule 371.2.a: a replayed gesture names both its action and its seat.');
        }
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'instanceId' => $this->instanceId,
            'seatIndex' => $this->seatIndex,
            ...($this->replayActionId === null || $this->replaySeatIndex === null
                ? []
                : ['replay' => ['actionId' => $this->replayActionId, 'seatIndex' => $this->replaySeatIndex]]),
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data, int $seats): self
    {
        $seat = $data['seatIndex'] ?? null;
        $replay = $data['replay'] ?? null;

        if (!is_string($data['instanceId'] ?? null) || !is_int($seat) || $seat < 0 || $seat >= $seats
            || ($replay !== null && (!is_array($replay) || !is_string($replay['actionId'] ?? null)
                || !is_int($replay['seatIndex'] ?? null)))
        ) {
            throw new \UnexpectedValueException('Rule 371.2.a: a replacement question is malformed.');
        }

        return new self(
            $data['instanceId'],
            $seat,
            is_array($replay) ? $replay['actionId'] : null,
            is_array($replay) ? $replay['seatIndex'] : null,
        );
    }
}
