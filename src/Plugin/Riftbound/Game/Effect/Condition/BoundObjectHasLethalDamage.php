<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Cleanup\LethalDamage;
use App\Plugin\Riftbound\Game\Cleanup\UnitMight;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If this kills it* »** — l'objet qu'un pas ANTÉRIEUR a frappé porte-t-il des Lethal Damage ?
 * (323.4, 359.3.e.14, task-144)
 *
 * ```
 * 321.        A cleanup cannot occur during a Resolution.
 * 323.4.      3a. All Units that have Lethal Damage marked on them are killed …
 * 359.3.e.14. Some instructions may reference Game Objects affected by … other instructions …
 * ```
 *
 * <a id="la-mort-na-pas-encore-eu-lieu"></a>
 * ## La mort n'a pas encore eu lieu, et c'est ce qui décide de la lecture
 *
 * La 321 interdit le Cleanup pendant la résolution : au rang qui suit « *Deal 3 to a unit* », l'unité
 * est encore sur le Board avec ses dégâts marqués. « *Kills* » ne peut donc pas attendre la mort ; ce
 * qui se lit est la **condition** qui la fera avoir lieu au ménage suivant — des Lethal Damage
 * (142.4.b) —, par le **même** lecteur que le Cleanup ({@see LethalDamage} `#un-seul-lecteur`).
 *
 * <a id="un-replacement-ne-change-rien"></a>
 * **Un Replacement de mort (370) ne change rien à la lecture** : la 359.3.e.14.b dit qu'un
 * remplacement de l'action liée n'affecte pas l'instruction liée, et ce que le Cleanup fera de
 * l'unité — la tuer, ou la recaller à la place — arrive après la résolution entière.
 *
 * La grammaire l'écrit comme une existence NIÉE de l'objet lié (« *it no longer exists* ») ; c'est
 * le compilateur qui la lit ici ({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler}
 * `#si-ca-la-tue`).
 *
 * **Un sujet absent ou introuvable répond `false`**, la stance de {@see BoundObjectMatches}
 * `#un-sujet-absent-repond-non` — et une carte hors du Board n'a plus aucun dégât marqué (124.1).
 */
final readonly class BoundObjectHasLethalDamage implements BoardPredicate
{
    public function __construct(private UnitMight $might)
    {
    }

    /** 323.4 — la sous-étape du Cleanup dont cette condition anticipe le verdict. */
    public function rule(): string
    {
        return '323.5';
    }

    public function label(): string
    {
        return 'lethal_damage';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        $card = $subject === null ? null : $game->findCard($subject);

        return $card !== null && LethalDamage::isMarkedOn($this->might, $game, $card);
    }
}
