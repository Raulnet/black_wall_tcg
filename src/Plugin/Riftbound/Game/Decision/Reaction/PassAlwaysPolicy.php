<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

/**
 * **Passer, toujours** — la politique de Reaction d'un siège CPU.
 *
 * <a id="aveu"></a>
 * ## Un aveu nommé, pas une stratégie
 *
 * Ce n'est pas « la machine a jugé qu'il valait mieux ne pas répondre », c'est « la machine ne sait
 * pas répondre ». Un nom explicite dans `session_decisions.decided_by` est ce qui empêche une
 * mesure future de comparer cette absence de stratégie à une vraie.
 *
 * **Elle avait un jumeau en Main Phase, `never_plays_a_card`, et il a disparu à la task-07** : une
 * politique nommée y répond désormais (`FirstPlayThenFirstMovePolicy`). Celle-ci reste, et la
 * différence est le critère — un aveu se retire quand ce qu'il avoue cesse d'être vrai, pas quand
 * il devient gênant. Une machine ne sait toujours pas *choisir* une Reaction ; elle sait, depuis la
 * task-12, qu'elle en avait (`alternatives` porte celles qu'elle a déclinées).
 *
 * Elle est écrite dans le commit qui ouvre la fenêtre, parce qu'une fenêtre sans répondeur bloque
 * la première partie CPU qui l'atteint — et un sort joué par un humain contre une machine
 * l'atteint immédiatement.
 *
 * **Ce qu'elle ne fait pas perdre** : rien, aujourd'hui. Le seul geste qu'un siège pourrait
 * préférer dans cette fenêtre est de jouer une carte `[Reaction]`, et les trois sorts jouables du
 * corpus n'ont aucun effet qui vaille la peine d'être joué en réponse plutôt qu'à son tour — ils
 * piochent. Le jour où un `counter` (351.2) sera exécutable, passer deviendra un vrai choix, et
 * cette politique deviendra un vrai défaut discutable.
 */
final readonly class PassAlwaysPolicy implements ReactionPolicy
{
    public const NAME = 'pass_always';

    public function name(): string
    {
        return self::NAME;
    }

    /** Voir `#aveu` — 338.1.b, la seconde moitié de l'étape Execute, et la seule qu'on sache prendre. */
    public function passes(): bool
    {
        return true;
    }
}
