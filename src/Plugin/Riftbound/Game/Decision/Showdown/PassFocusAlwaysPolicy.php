<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * **Passer le Focus, toujours** — la politique de Showdown d'un siège CPU.
 *
 * <a id="aveu"></a>
 * ## Un aveu nommé, pas une stratégie — exactement comme `PassAlwaysPolicy`
 *
 * « La machine ne sait pas quoi jouer dans un Showdown », et non « la machine a jugé qu'il valait
 * mieux ne rien faire ». Le nom explicite dans `session_decisions.decided_by` est ce qui empêche
 * une mesure future de comparer cette absence de stratégie à une vraie.
 *
 * Elle est écrite dans le commit qui ouvre la fenêtre (contrat des deux moitiés, task-07) parce
 * qu'une fenêtre sans répondeur **bloque la première partie CPU qui l'atteint** — et depuis la
 * task-06, un Combat CPU contre CPU l'atteindrait dès qu'une politique de Move existera.
 *
 * <a id="ce-quelle-coute"></a>
 * **Ce qu'elle fait perdre aujourd'hui : rien de mesurable, et c'est vérifiable.** Le seul geste
 * qu'un siège pourrait préférer est de jouer une carte à permission `[Action]`, et aucune des douze
 * cartes exécutables du corpus n'en porte — la fenêtre n'offre donc que le Pass, y compris à un
 * humain. Le jour où une `[Action]` deviendra exécutable, passer deviendra un vrai choix et cette
 * politique un vrai défaut discutable ; c'est aussi ce jour-là que le Smart Pass (task-12) devra
 * être étendu à cette fenêtre, pour la raison qui l'a fait naître dans l'autre.
 */
final readonly class PassFocusAlwaysPolicy implements ShowdownPolicy
{
    public const NAME = 'pass_focus_always';

    public function name(): string
    {
        return self::NAME;
    }

    /** Voir `#aveu` — 347.2, la seconde moitié de la fenêtre, et la seule qu'on sache prendre. */
    public function passes(): bool
    {
        return true;
    }
}
