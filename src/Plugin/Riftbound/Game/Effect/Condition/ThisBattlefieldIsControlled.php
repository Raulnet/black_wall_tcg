<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect\Condition;

use App\Plugin\Riftbound\Game\Boardgame;
use App\Plugin\Riftbound\Game\Trigger\EventFacts;

/**
 * **« *While you control this battlefield* »** (190.6.a, 190.6.d) — la condition qu'un Battlefield
 * écrit sur ses propres capacités, et que la règle porte déjà (task-171).
 *
 * ```
 * 190.6.a. While a Battlefield is Controlled, its Controller controls its Abilities unless that
 *          ability indicates another player does.
 * 190.6.d. "You" in a battlefield's abilities refers to the battlefield's Controller … If the
 *          battlefield has no Controller, "you" refers to no one, and all such instructions are
 *          ignored.
 * ```
 *
 * <a id="la-condition-est-la-190-6"></a>
 * ## Pourquoi le siège reçu n'est PAS comparé
 *
 * « *you* » est le contrôleur du Battlefield (190.6.d) : la phrase ne demande donc pas « est-ce
 * CE siège qui contrôle ? » mais « le lieu a-t-il un contrôleur ? ». Le siège qu'un appelant passe
 * est le `controllerIndex()` de l'**instance** du carton, c'est-à-dire son PROPRIÉTAIRE (le joueur
 * qui l'a apporté, 103.3.a) — le comparer ferait taire la capacité dès qu'un adversaire conquiert le
 * lieu, ce qui est l'inverse de la 190.6.a. Le camp des populations (« *friendly* ») est lu par les
 * collecteurs relativement au contrôleur du LIEU (`LayersResolver` `#le-carton-du-lieu`,
 * `CostResolver` `#le-carton-dun-lieu`), jamais ici.
 *
 * <a id="la-case-de-la-source"></a>
 * ## Un objet POSÉ à un Battlefield : « *this battlefield* » est sa case (task-227)
 *
 * ```
 * 190.4.a. If a player controls Units at a Battlefield, outside of Combat, they maintain Control of that
 *          Battlefield for as long as they have Units at that Battlefield.
 * 190.5.   Control is a constant state.
 * ```
 *
 * Un gear déployé à un Battlefield (830, `Resource Extractor`, `Bushwhack Trap`) dit « *if you control this
 * battlefield* » de la case où il est : là, « *you* » est le contrôleur du GEAR, donc le siège reçu EST comparé — le
 * lieu doit être contrôlé par lui. **Ailleurs, la réponse est `false`** : un objet à sa Base ou attaché à une unité n'a
 * pas de « *this battlefield* », et la carte s'applique moins, jamais plus.
 */
final readonly class ThisBattlefieldIsControlled implements BoardPredicate
{
    public function rule(): string
    {
        return '190.6.d';
    }

    public function label(): string
    {
        return 'you_control_this_battlefield';
    }

    public function isSatisfiedBy(
        Boardgame $game,
        int $seatIndex,
        ?string $subject,
        EventFacts $facts = new EventFacts(),
    ): bool {
        if ($subject === null) {
            return false;
        }

        foreach ($game->battlefields() as $battlefield) {
            if ($battlefield->card->instanceId === $subject) {
                return $battlefield->controllerIndex() !== null;
            }

            // `#la-case-de-la-source` — un objet posé là, non attaché (718 : un attaché n'est pas à la case).
            $object = $battlefield->units->find($subject);

            if ($object !== null && $object->attachedToInstanceId() === null) {
                return $battlefield->controllerIndex() === $seatIndex;
            }
        }

        return false;
    }
}
