<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\GameSnapshot;

/**
 * Ce qu'un plugin rend quand il a monté une partie : la session, son snapshot d'ouverture, et
 * **ce qu'il tient à dire du montage** sans que le Core le comprenne.
 *
 * `$summary` est la partie intéressante. Le montage d'une manche produit des faits qu'aucune
 * colonne ne portera jamais — pour Riftbound, qui a été tiré premier joueur, quel Battlefield
 * a été sélectionné et lesquels ont été écartés, devant quelle règle le montage s'est arrêté.
 * Le Core les recopie tels quels dans le `meta` de la réponse HTTP : il ne les lit pas, ne les
 * valide pas, ne les ordonne pas. Un jeu suivant y mettra autre chose sans qu'une ligne du
 * Core ne change.
 *
 * Ce n'est **pas** un fourre-tout pour éviter d'écrire un contrat : tout ce dont le Core a
 * besoin pour faire son travail (la session, le snapshot) est typé au-dessus. `$summary` porte
 * exactement ce que le Core n'a pas à savoir.
 */
final readonly class StartedSession
{
    /** @param array<string, mixed> $summary opaque au Core, recopié tel quel */
    public function __construct(
        public GameSession $session,
        public GameSnapshot $snapshot,
        public array $summary = [],
    ) {
    }
}
