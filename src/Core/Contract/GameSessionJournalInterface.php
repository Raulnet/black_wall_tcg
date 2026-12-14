<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * **Servir le journal d'une partie à un siège** — un contrat de siège OPTIONNEL, à côté de
 * `GameSessionConcedeInterface`
 * ([ADR 0819](../../../docs/adr/0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md)).
 *
 * <a id="lecture"></a>
 * **Le Core décrit, le plugin sert** : `GET /api/sessions/{id}/journal` décrit chaque ligne de `session_decisions`
 * comme il l'a toujours fait, puis la donne au plugin du jeu avec le siège de l'utilisateur, `null` pour un compte qui
 * n'est aucun siège. Le plugin masque à la LECTURE ce que ce siège ne voit pas, peut retirer une ligne qui ne le
 * regarde pas et ajouter des clefs ; rien n'est réécrit en base, le journal stocké reste complet.
 *
 * <a id="deux-reponses"></a>
 * **Ne pas l'implémenter est une réponse** : « ce jeu n'a pas de fournisseur » n'est pas « il sert un journal vide ».
 * L'appelant demande `supports()` d'abord
 * ({@see \App\Core\Session\Service\GameSessionJournalService::supports()}) ; un jeu sans fournisseur sert son journal
 * tel que le Core le décrit, entier.
 *
 * **Le Core transporte, il ne lit pas** : la forme des lignes rendues, leurs clefs ajoutées et le vocabulaire de leur
 * masque sont ceux du plugin.
 */
#[AutoconfigureTag('app.game_session_journal')]
interface GameSessionJournalInterface
{
    /** Ce jeu sert-il son journal par siège ? Comparé sur `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Les lignes décrites par le Core, servies au siège `$forSeat`.
     *
     * **`$forSeat` vient du serveur**, déduit de l'utilisateur authentifié comme pour `/state` — un siège que le
     * client nommerait serait un siège dont il pourrait mentir ; `null` dit un compte qui n'est aucun siège.
     *
     * @param list<array<string, mixed>> $rows les lignes dans l'ordre du journal
     *
     * @return list<array<string, mixed>> les lignes servies à ce siège, dans l'ordre du journal — toutes, ou moins
     */
    public function serve(GameSession $session, array $rows, ?int $forSeat): array;
}
