<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Exception\DeclaredBehaviourOnSessionPath;
use App\Plugin\Riftbound\Game\Decision\Declared\DeclaredAnswers;

/**
 * <a id="jamais-sur-le-chemin-de-session"></a>
 * **Un `behaviour` déclaré n'entre jamais dans `game_sessions`** — task 3.6, RFT-IA-011 : le chemin de session
 * (`RiftboundStartGameSession`, donc `POST /api/sessions`, `riftbound:game:init` et `riftbound:game:measure`)
 * refuse en le nommant tout siège dont le comportement est une réponse déclarée, quel que soit l'environnement.
 *
 * Deux formes, celles que `resolve()` sait lire : `declared:…` (le nom de `DeclaredAnswers::nameFor()` et de
 * `DeclaredMulliganPolicy`) et `deck_plan:declared:…` (une politique déclarée derrière le préfixe du plan, que les
 * trois catalogues résolvent depuis la 2.5). `POST /api/sessions` les refusait déjà par la liste fermée de
 * `seatBehaviours()` (`422 INVALID_SEAT`) ; ce garde nomme le refus là où la liste ne passe pas — une ligne de
 * commande, une mesure.
 *
 * **Les positions de main nues (`0,2`) ne sont PAS refusées**, et c'est nommé dans la fiche 3.6 : elles
 * précèdent E1 (`riftbound:game:init --seat2=cpu:0,2`, documenté), ne sont pas une entrée de RFT-IA-011 (ni
 * source de pioche ni politique déclarée d'actions) et laissent la partie rejouable depuis sa graine — la
 * décision est écrite dans la colonne.
 */
final class DeclaredBehaviourGuard
{
    private const DECLARED = DeclaredAnswers::NAME.':';

    /**
     * @throws DeclaredBehaviourOnSessionPath
     */
    public static function assertNotDeclared(int $position, ?string $behaviour): void
    {
        if ($behaviour !== null && self::isDeclared($behaviour)) {
            throw DeclaredBehaviourOnSessionPath::forSeat($position, $behaviour);
        }
    }

    private static function isDeclared(string $behaviour): bool
    {
        $behaviour = trim($behaviour);

        return $behaviour === DeclaredAnswers::NAME
            || str_starts_with($behaviour, self::DECLARED)
            || str_starts_with($behaviour, RiftboundSeatPolicyResolver::PLAN.self::DECLARED);
    }
}
