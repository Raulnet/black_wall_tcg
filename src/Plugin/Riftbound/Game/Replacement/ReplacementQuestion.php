<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **371.2.a — la question qu'un Replacement OPTIONNEL pose à son contrôleur, au moment de
 * l'événement** (task-160, schéma 1.67, [ADR 0098](../../../../../docs/adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md)).
 *
 * Quatre champs : **quel** objet allait mourir — ou, depuis la task-209, quel jeton allait naître ({@see ReplacementSite}) —, **qui** décide (374 : le contrôleur de la source du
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
        /** 371.2.a (task-209, schéma 1.94) — l'événement qui attend : une mort, ou une création de jeton. */
        public ReplacementSite $site = ReplacementSite::Death,
        /**
         * 374 (task-209) — la source du Replacement, quand la clef ne la retrouve pas : une création de jeton n'a
         * pas d'objet sur le plateau d'où relire ses Replacements. `null` sur une mort, relue depuis l'objet.
         */
        public ?string $sourceInstanceId = null,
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
            // schéma 1.94 — ABSENTE sur une mort : un payload 1.93 se relit exactement (`ReplacementSite` `#deux-sites`).
            ...($this->site === ReplacementSite::Death ? [] : ['site' => $this->site->value]),
            ...($this->sourceInstanceId === null ? [] : ['sourceInstanceId' => $this->sourceInstanceId]),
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
            // Absente d'un état 1.93, et « une mort » en est la lecture EXACTE : la création d'un jeton n'avait
            // aucune question (`replacement:card_played` était refusé). La relecture LÈVE sur un site inconnu.
            ReplacementSite::from(is_string($data['site'] ?? null) ? $data['site'] : ReplacementSite::Death->value),
            is_string($data['sourceInstanceId'] ?? null) ? $data['sourceInstanceId'] : null,
        );
    }
}
