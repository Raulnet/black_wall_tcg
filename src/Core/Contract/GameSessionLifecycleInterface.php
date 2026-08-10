<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Game\Entity\Game;
use App\Core\Session\Entity\GameSession;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Le côté « par jeu » du **cycle de vie** d'une partie : ce qu'il faut avoir accompli pour qu'une
 * partie commence, et pour qu'elle soit finie.
 *
 * Le Core possède les trois états (`SessionStatus`) et la machine qui les relie
 * (`config/packages/workflow.yaml`) parce que tout TCG a un montage, une partie en cours et une
 * partie finie. Il ne possède **aucune des deux conditions** : « tous les sièges ont résolu leur
 * mulligan » cite une règle Riftbound, et un jeu sans mulligan ne la reconnaîtrait pas. La même
 * frontière que `GameSessionSetupInterface`, appliquée à la transition plutôt qu'au montage.
 *
 * **Une garde répond, elle n'agit pas.** Une implémentation lit la session et ses snapshots et
 * rend des motifs ; elle n'écrit rien, ne distribue aucune carte et ne pose aucun snapshot. Un
 * écouteur de workflow qui jouerait la partie rendrait la mise en place non rejouable, la seule
 * source de vérité d'un état étant la suite de snapshots — `docs/getdesign.md` §12.12.
 *
 * **Des motifs, pas un booléen**, et c'est le seul choix de forme de cette interface. Un refus
 * qui ne dit pas pourquoi laisse une partie bloquée sans que rien ne l'explique, ce que ce
 * projet refuse partout ailleurs (le vocabulaire fermé qui lève, le `SILENT_DISCARD` instrumenté
 * plutôt que supprimé). Une liste vide vaut « rien ne s'y oppose » — c'est aussi ce que
 * `GuardEvent::addTransitionBlocker()` attend.
 */
#[AutoconfigureTag('app.game_session_lifecycle')]
interface GameSessionLifecycleInterface
{
    /** Whether this plugin owns the given game — matched on `Game::getSlug()`. */
    public function supports(Game $game): bool;

    /**
     * Ce qui empêche encore cette partie de commencer (règle 118 pour Riftbound).
     *
     * @return list<string> un message par obstacle, vide quand la transition est franchissable
     */
    public function blockersToBeginPlay(GameSession $session): array;

    /**
     * Ce qui empêche encore cette partie d'être déclarée finie.
     *
     * Aucune implémentation ne peut répondre autre chose qu'« il n'y a pas encore de vainqueur »
     * tant que le moteur de tour n'existe pas, et c'est la réponse juste : refuser est ce qu'il
     * faut faire d'une transition que rien ne sait franchir.
     *
     * @return list<string>
     */
    public function blockersToConclude(GameSession $session): array;
}
