<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Combat;

/**
 * Les **Outstanding Tasks d'un Combat** — vocabulaire fermé, une valeur par chose que le moteur
 * fait sans que personne ne le lui demande.
 *
 * <a id="pas-un-turntaskid"></a>
 * ## Pourquoi une enum à part de `TurnTaskId`
 *
 * `TurnTaskId` est « un `case` par **position du tour** » et son `at()` associe une phase et un
 * step à une tâche. Un Combat n'est pas une position : il court **dans** une phase, déclenché par
 * un Move (452), et la spec de la task-06 insiste — « la structure du Combat ne dépend pas de sa
 * source ». L'y mettre aurait cassé l'invariant de `phase()`/`step()`/`at()` pour trois valeurs qui
 * n'ont pas de place fixe.
 *
 * C'est le même partage que la Chain, dont les pas (`chain:resolve`, `chain:finalize_ability`) sont
 * déjà des branches distinctes de `RiftboundAdvanceSession`, lues **avant** les tâches du tour.
 *
 * <a id="qui-manque"></a>
 * ## Ce qui n'est PAS ici, et c'est délibéré
 *
 * Les passes de Focus (347.2) n'y figurent pas : ce sont des **décisions**, pas des tâches. Un
 * siège les prend, elles laissent une ligne de `session_decisions`, et c'est la différence que
 * `.agent/database.md` demande de tenir — « une tâche imposée par les règles n'y figure pas ».
 */
enum CombatTaskId: string
{
    /**
     * 323.12 / 323.13 — un Showdown ou un Combat Staged commence à un Battlefield.
     *
     * Cette tâche n'existe que **quand un seul Battlefield est candidat** : plusieurs font une
     * Decision Request au Turn Player (`AwaitingKind::Showdown`), parce que la règle lui donne
     * explicitement le choix. Un choix à réponse unique obligatoire n'est pas une décision, même
     * arbitrage que la 444 (`PlayCard` `#un-pas`).
     */
    case Open = 'combat:open';

    /**
     * 348.2 — un **Non-Combat** Showdown se ferme : le camp resté seul établit le contrôle, ce qui
     * est un Conquer (348.2.a.1) si la 470 l'autorise.
     *
     * C'est aujourd'hui **le chemin le plus court vers un point** de ce moteur : une unité qui
     * marche seule sur un Battlefield inoccupé le conteste (450), un Showdown s'y met en Staged
     * (323.8), il s'ouvre, les deux sièges passent, et le contrôle s'établit.
     */
    case Close = 'combat:close';

    /** 465 — le Combat Damage Step : les Might s'additionnent, les dégâts sont assignés puis infligés. */
    case Damage = 'combat:damage';

    /** 466 — le Resolution Step : Combat Cleanup, résultat, contrôle, Conquer, fin du Combat. */
    case Resolve = 'combat:resolve';

    /** La règle qui rend cette tâche Outstanding — ce que l'écran affiche en `.rb-ruleref`. */
    public function rule(): string
    {
        return match ($this) {
            self::Open => '323.13',
            self::Close => '348.2',
            self::Damage => '465',
            self::Resolve => '466',
        };
    }
}
