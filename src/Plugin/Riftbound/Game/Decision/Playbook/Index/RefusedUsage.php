<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Index;

use App\Plugin\Riftbound\Exception\InvalidDeckIndex;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;

/**
 * **Un usage que la compilation a refusé** — `$defs.Refusal` de `DeckIndex.schema.json` (tasks E2/1.13, 1.14) : la
 * carte, le Play (son identifiant, la forme du schéma) et l'étape qu'elle aurait servis, la variable et la case qui
 * l'ont fait refuser, et le motif nommé.
 *
 * **`variable` et `box` sont nuls quand le motif n'en porte pas** ({@see RefusalReason::carriesVariable()},
 * {@see RefusalReason::carriesBox()}) : `card_unclassified` ne porte sur aucune variable ni aucune case ; seul
 * `hidden_at_level` porte les deux. Un Play épinglé qui ne sert pas n'est pas un refus d'usage : il n'a pas de carte,
 * et s'écrit dans `unservable` ({@see UnservablePlay}, task 3.4). Un refus dont la forme ne suit pas son motif est
 * refusé ({@see InvalidDeckIndex::REFUSAL_SHAPE}).
 */
final readonly class RefusedUsage
{
    public string $cardId;
    public string $play;
    public string $step;

    public function __construct(
        string $cardId,
        string $play,
        string $step,
        public ?PreconditionVariable $variable,
        public ?InformationBox $box,
        public RefusalReason $reason,
    ) {
        $this->cardId = DeckIndexGuard::cardId($cardId);
        $this->play = DeckIndexGuard::slug($play, 'play id');
        $this->step = DeckIndexGuard::slug($step, 'step id');

        if ($reason->carriesVariable() !== (null !== $variable)) {
            throw InvalidDeckIndex::refusalShape($reason, 'variable', $reason->carriesVariable());
        }
        if ($reason->carriesBox() !== (null !== $box)) {
            throw InvalidDeckIndex::refusalShape($reason, 'box', $reason->carriesBox());
        }
    }
}
