<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Showdown;

/**
 * Comment un siège CPU répond à la fenêtre d'un Showdown (347).
 *
 * Le pendant de `ReactionPolicy` pour l'autre fenêtre du moteur, et il est **séparé** plutôt que
 * fusionné avec elle parce que les deux répondent à des règles différentes : la 338.1 offre de
 * jouer une `[Reaction]` ou de passer **Priority**, la 347 offre de jouer une `[Action]` ou de
 * passer le **Focus**. Un siège pourrait vouloir se taire sur la Chain et agir en Showdown ; une
 * interface commune l'aurait interdit d'avance.
 *
 * <a id="deux-moities"></a>
 * **Le contrat des deux moitiés (task-07) est ce qui impose son existence** : une attente offerte à
 * un humain doit avoir un répondeur nommé **dans le même commit**, sinon la première partie CPU qui
 * atteint la fenêtre s'arrête pour toujours.
 */
interface ShowdownPolicy
{
    /** Le nom qu'on inscrit dans `session_decisions.decided_by`. */
    public function name(): string;

    /** 347.2 — ce siège passe-t-il le Focus ? */
    public function passes(): bool;
}
