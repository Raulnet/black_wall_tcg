<?php

declare(strict_types=1);

namespace App\Core\Session\Workflow;

use App\Core\Contract\GameSessionLifecycleInterface;
use App\Core\Session\Entity\GameSession;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Workflow\Event\GuardEvent;
use Symfony\Component\Workflow\TransitionBlocker;

/**
 * Le seul endroit où le cycle de vie générique demande une règle du jeu.
 *
 * Le workflow de `config/packages/workflow.yaml` sait qu'une partie va de `setup` à
 * `in_progress` puis à `finished` ; il ne sait pas **quand**. Cette classe pose la question au
 * plugin qui possède le jeu de la session — même forme que `GameSessionService` et
 * `DeckAnalyseService`, et pour la même raison : le Core itère sur des implémentations taguées et
 * ne nomme aucun jeu.
 *
 * **Une garde bloque, elle n'agit pas.** C'est ce qui distingue cet écouteur de celui que §12.12
 * interdit : il ne touche ni à la session, ni aux snapshots, ni au plateau. Il lit et il refuse.
 * Le jour où quelque chose ici distribuerait une carte, la mise en place cesserait d'être
 * rejouable — l'état d'une partie doit se reconstruire depuis ses snapshots seuls.
 *
 * **Un jeu sans implémentation bloque tout**, et c'est délibéré plutôt que permissif : deux des
 * trois jeux chargés n'ont qu'un règlement. Laisser passer une transition faute de garde ferait
 * commencer une partie d'un jeu dont personne ne sait monter le plateau, et le refus serait
 * découvert bien plus loin. Ici il porte le nom du jeu.
 */
final readonly class GameSessionGuard
{
    /**
     * @param iterable<GameSessionLifecycleInterface> $lifecycles un par jeu, tagué par
     *                                                            l'`AutoconfigureTag` de l'interface
     */
    public function __construct(
        #[AutowireIterator('app.game_session_lifecycle')]
        private iterable $lifecycles,
    ) {
    }

    #[AsEventListener('workflow.game_session.guard.begin_play')]
    public function guardBeginPlay(GuardEvent $event): void
    {
        $this->block($event, static fn (GameSessionLifecycleInterface $l, GameSession $s): array => $l->blockersToBeginPlay($s));
    }

    #[AsEventListener('workflow.game_session.guard.conclude')]
    public function guardConclude(GuardEvent $event): void
    {
        $this->block($event, static fn (GameSessionLifecycleInterface $l, GameSession $s): array => $l->blockersToConclude($s));
    }

    /**
     * @param callable(GameSessionLifecycleInterface, GameSession): list<string> $ask
     */
    private function block(GuardEvent $event, callable $ask): void
    {
        $session = $event->getSubject();
        if (!$session instanceof GameSession) {
            return;
        }

        $game = $session->getGame();
        if ($game === null) {
            $event->addTransitionBlocker(TransitionBlocker::createUnknown('This session is attached to no game.'));

            return;
        }

        foreach ($this->lifecycles as $lifecycle) {
            if (!$lifecycle->supports($game)) {
                continue;
            }

            foreach ($ask($lifecycle, $session) as $reason) {
                $event->addTransitionBlocker(TransitionBlocker::createUnknown($reason));
            }

            return;
        }

        $event->addTransitionBlocker(TransitionBlocker::createUnknown(sprintf(
            'No plugin knows the lifecycle of a "%s" game.',
            (string) $game->getSlug(),
        )));
    }
}
