<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFact;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *if you spent [4] or more* », « *if you assigned 3 or more excess damage* »** — la seule
 * condition de ce dossier qui ne pose **aucune question au plateau** (task-98).
 *
 * ```
 * 445.1.    Paying a resource is the act of removing that resource from your Rune Pool.
 * 467.2.c.4 Units cannot have more damage assigned to them than the minimum required to constitute
 *           lethal damage unless no further units remain to have damage assigned to them.
 * ```
 *
 * <a id="pourquoi-pas-le-plateau"></a>
 * ## Ce qu'elle lit n'est nulle part sur le Board, et c'est pour ça qu'elle existe
 *
 * `BoardPredicate` `#pourquoi-une-interface` décrit un prédicat comme « une question posée au
 * PLATEAU » ; celui-ci est le premier à interroger le **fait** qui a fait partir la capacité. Les
 * deux nombres qu'il lit ne se relisent nulle part au moment où la résolution l'atteint :
 *
 * - l'**Energy payée** a quitté le Rune Pool (445.1) et la 358.2 fait bouger le prix, donc la
 *   recalculer répondrait autre chose ;
 * - l'**excédent assigné** vient d'un pas de moteur antérieur, et le Combat Cleanup a retiré les
 *   dégâts des unités mortes entre les deux (323.4).
 *
 * C'est la raison d'être de la charge utile : la question se pose à la RÉSOLUTION (359.3.e), le
 * fait, lui, est daté du pas qui l'a crié.
 *
 * <a id="absente-repond-non"></a>
 * ## Une clef ABSENTE répond `false`, et ce n'est pas une prudence
 *
 * « Personne n'a mesuré » ne prouve pas que le seuil soit atteint. Un Conquer **sans Combat**
 * (471.1, une unité qui entre sur un lieu vide) n'assigne aucun dégât : la clef est absente, et
 * « *if you assigned 3 or more* » ne fait rien — ce qui est la lettre. Un Combat sans excédent
 * porte `0`, un fait mesuré, et la même comparaison répond `false` pour une autre raison
 * ({@see EventFacts} `#absente`).
 */
final readonly class EventFactIs implements BoardPredicate
{
    public function __construct(
        private EventFact $fact,
        private StatComparison $comparison,
        private int $quantity,
    ) {
    }

    public function rule(): string
    {
        return $this->fact->rule();
    }

    public function label(): string
    {
        return 'event_fact:' . $this->fact->value;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        $measured = $facts->count($this->fact);

        // `#absente-repond-non` — et jamais un `0` par défaut, qui rendrait « *if you spent 0 or
        // more* » vrai sur un fait que personne n'a mesuré.
        if ($measured === null) {
            return false;
        }

        return $this->comparison->satisfiedBy($measured, $this->quantity);
    }
}
