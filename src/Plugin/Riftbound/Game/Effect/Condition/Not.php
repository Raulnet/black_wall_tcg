<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **La NÉGATION d'une condition de plateau** — ce qu'une carte écrit « *unless X* » et que la
 * grammaire pose en `logical: not` ([ADR 0052](../../../../../docs/adr/0052-unless-est-une-condition-niee.md)).
 *
 * ```
 * 363. Passive Abilities are Abilities that apply as long as their source is on the board.
 * ```
 *
 * <a id="pourquoi-une-classe"></a>
 * ## Pourquoi une classe plutôt qu'un booléen sur chaque prédicat
 *
 * `AllOf` et `AnyOf` sont déjà des **compositions** et pas des lectures : la négation en est la
 * troisième, et elle a la même propriété — elle ne touche à aucun plateau, elle inverse la réponse
 * d'un membre. Un drapeau `negated` sur chacun des quinze prédicats aurait demandé quinze fois la
 * même ligne, et aurait laissé les compositions elles-mêmes hors de portée : « *unless you control
 * a stunned unit and a gear* » se nie **en bloc**.
 *
 * <a id="son-sujet-est-celui-du-membre"></a>
 * ## Elle ne décide de rien sur le sujet, et c'est ce qui la garde honnête
 *
 * `BoardPredicate` `#le-sujet` fait répondre `false` à un prédicat dont le sujet manque
 * (359.3.e.14.a). Nier ce `false` rendrait `true` — c'est-à-dire ferait exister une restriction
 * parce qu'une liaison a échoué. Aucune des conditions que cette classe enveloppe aujourd'hui n'a
 * de sujet lié (les trois prédicats de source lisent `self`), donc le cas n'a **aucun occupant** ;
 * il est nommé ici plutôt que gardé par une ligne qu'aucune carte n'exercerait.
 */
final readonly class Not implements BoardPredicate
{
    public function __construct(private BoardPredicate $member)
    {
    }

    public function rule(): string
    {
        // La règle est celle du membre : c'est elle que la carte cite, et « ne pas » n'en a aucune.
        return $this->member->rule();
    }

    public function label(): string
    {
        return '!'.$this->member->label();
    }

    public function isSatisfiedBy(Boardgame $game, int $seatIndex, ?string $subject, EventFacts $facts = new EventFacts()): bool
    {
        return !$this->member->isSatisfiedBy($game, $seatIndex, $subject, $facts);
    }
}
