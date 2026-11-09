<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\PlayReference;

/**
 * **Un Play que le Playbook épingle et qui ne sert pas** — une ligne de `unservable[]` de `DeckIndex.schema.json`
 * (task E2/3.4). La référence du Playbook telle qu'elle est écrite (identifiant, version épinglée, rôle), et le
 * statut que le magasin lui connaît à cette version : `candidate`, `discovered` ou `discarded` quand il l'a, `null`
 * quand il ne l'a pas (`PlayStore::servableFor()`, task 3.2).
 *
 * <a id="refus-de-play"></a>
 * **Un refus de Play, pas un refus de carte** : il n'a pas de `cardId`, donc il ne tient pas dans `refused[]`
 * (`$defs.Refusal.cardId` est requis, task 1.13) ; aucun usage du Play n'est compilé, et c'est ici qu'il se lit au
 * lieu de disparaître. Un statut qui sert (`validated`, `integrated`) est refusé (`serving_status`) : un tel Play
 * aurait été compilé.
 */
final readonly class UnservablePlay
{
    /** Les statuts qui servent en partie (guideline §5.4) — la seule liste, que `PlayStore::SERVING` reprend. */
    public const SERVING = [PlayStatus::Validated, PlayStatus::Integrated];

    public function __construct(
        public PlayReference $reference,
        public ?PlayStatus $status,
    ) {
        if (null !== $status && \in_array($status, self::SERVING, true)) {
            throw InvalidDeckIndex::servingStatus($reference->id, $reference->version, $status);
        }
    }

    /** La clef `id@version` du Play épinglé, celle que {@see DeckIndex} compare aux usages. */
    public function pin(): string
    {
        return $this->reference->id . '@' . $this->reference->version;
    }
}
