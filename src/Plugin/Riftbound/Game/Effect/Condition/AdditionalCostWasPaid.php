<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If you paid the additional cost, …* »** — la SECONDE condition de ce dossier qui ne pose
 * aucune question au plateau (task-143).
 *
 * ```
 * 356.2.b.1. Some Optional Costs … must be paid only if the player made the choice to pay them in
 *            step 2.
 * 356.4.f.1. An optional additional cost was "paid" if the player made the decision to pay it. It
 *            doesn't matter how much the player actually paid.
 * ```
 *
 * <a id="pourquoi-un-fait"></a>
 * ## Ce qu'elle lit n'est nulle part sur le Board, et n'y est plus quand elle se pose
 *
 * {@see EventFactIs} `#pourquoi-pas-le-plateau` vaut mot pour mot, avec une raison de plus : la
 * déclaration vit dans `ChainItem::$choices` (355.15), et l'item a **quitté la Chain** quand la
 * déclenchée de pose résout (337.2 pour un permanent, 359.3.d pour un sort). Le fait est donc daté
 * du pas qui a crié `card_played`, et c'est lui qui le porte jusqu'ici (schéma 1.53).
 *
 * <a id="deux-lecteurs-un-fait"></a>
 * ## DEUX lecteurs, un seul fait — et c'est ce qui évite une seconde vérité
 *
 * La même phrase s'écrit à deux endroits du corpus : dans l'effet du SORT lui-même
 * (« *Deal 3. If you paid the additional cost, deal 5 instead* ») et dans une **déclenchée de
 * pose** (« *When you play me, if you paid …* »). Le premier pourrait relire l'item, le second ne
 * le peut pas — donc `PlayCard::begin()` pose le fait sur l'item ET sur le cri, et les deux
 * lecteurs lisent la même clef.
 *
 * <a id="absente-repond-non"></a>
 * ## Une clef ABSENTE répond `false`, et ce n'est pas une prudence
 *
 * Elle n'est posée que par une carte qui écrit un coût additionnel **optionnel**. Absente, la
 * question ne se posait pas ; `false`, le contrôleur a décliné. Les deux ne font rien, et c'est la
 * lettre — mais les distinguer est ce qui permet à une mesure de compter les déclarations.
 */
final readonly class AdditionalCostWasPaid implements BoardPredicate
{
    public function rule(): string
    {
        return EventFact::AdditionalCostPaid->rule();
    }

    public function label(): string
    {
        return 'event_fact:' . EventFact::AdditionalCostPaid->value;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return $facts->flag(EventFact::AdditionalCostPaid) === true;
    }
}
