<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Phase;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *If it's YOUR Beginning Phase…* »** (304, 315) — le premier prédicat de ce moteur qui
 * interroge la STRUCTURE DU TOUR et non les objets posés dessus.
 *
 * ```
 * 304.   The player whose turn it is is called the Turn Player.
 * 315.   The Beginning Phase …
 * ```
 *
 * <a id="deux-questions-un-predicat"></a>
 * ## « *your* » est la SECONDE moitié de la question, et elle n'est pas facultative
 *
 * `LeBlanc, Fragmented` (unl-172-219) écrit « *[Deathknell] Draw 1. If it's **your** Beginning
 * Phase, draw 2 instead.* » : un Deathknell part au Cleanup, et un Cleanup arrive aussi bien
 * pendant la Beginning Phase de l'adversaire. La phase seule répondrait donc `true` une fois sur
 * deux de trop, et c'est la 304 qui tranche — le possessif désigne le **Turn Player**.
 *
 * Les deux questions vivent dans un prédicat unique parce qu'aucune carte du corpus n'en pose
 * une sans l'autre : un `AllOf` de deux prédicats aurait demandé d'écrire un `IsTurnPlayer` que
 * rien n'interrogerait seul. Le jour où une carte écrit « *during a Beginning Phase* » sans
 * possessif, c'est un champ de plus ici, pas une classe de plus.
 *
 * <a id="le-siege-est-le-controleur"></a>
 * **Le siège comparé est le CONTRÔLEUR de ce qui résout** (740.1.a), que {@see BoardPredicate}
 * passe déjà à tous les autres : c'est exactement ce que « *your* » désigne sur une capacité, et
 * c'est pourquoi la portée `controller` de l'artefact est la seule que le compilateur accepte.
 *
 * <a id="rien-nest-stocke"></a>
 * **La phase se RELIT** (`Boardgame::currentPhase()`) et n'est stockée nulle part de plus : la
 * structure du tour est dérivée de `Phase::cases()`, et la 359.3.f.4 fait justement lire cette
 * information « *on execution of the referencing instruction* ».
 */
final readonly class PhaseIs implements BoardPredicate
{
    public function __construct(public Phase $phase)
    {
    }

    /** 304 — c'est le possessif qui décide, donc c'est la règle du Turn Player qui est citée. */
    public function rule(): string
    {
        return '304';
    }

    /** `phase:beginning` — l'identifiant de la phase, jamais une phrase. */
    public function label(): string
    {
        return 'phase:' . $this->phase->value;
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        // 304 — `#deux-questions-un-predicat` : la phase ET le siège, jamais l'une sans l'autre.
        return $game->currentPhase() === $this->phase && $game->turnPlayerIndex() === $seatIndex;
    }
}
