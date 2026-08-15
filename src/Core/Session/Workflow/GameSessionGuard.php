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
 *
 * <a id="quatre-gardes-deux-questions"></a>
 * **Quatre gardes, deux questions.** Les deux transitions du retour arrière (`rewind_to_setup`,
 * `rewind_to_play`) ne posent au plugin **aucune question neuve** : elles relisent `begin_play` et
 * `conclude` à l'envers. « Ce qui bloque la 118 » *est* la définition d'un état de montage, et
 * « rien ne bloque la 472 » celle d'un état gagné ; en écrire une seconde formulation ici en
 * donnerait deux qui divergeraient au premier changement de règle. C'est aussi ce qui permet au
 * retour arrière de n'avoir besoin d'aucune méthode d'interface de plus — il demande simplement au
 * workflow ce qu'il peut franchir, et le workflow demande ici.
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
     * **Le retour vers `setup` n'est légal que si l'état courant est vraiment un état de montage.**
     *
     * La question posée au plugin est celle de `begin_play`, lue à l'envers : ce qui bloque la 118
     * *est* la définition d'un état de montage, et la formuler autrement ici en donnerait une
     * seconde qui divergerait. Un retour arrière qui laisserait une session en `setup` sur un
     * plateau où plus personne ne doit son Mulligan produirait une partie que rien ne peut plus
     * faire commencer, puisque `begin_play` serait immédiatement franchissable et que personne ne
     * la franchirait.
     */
    #[AsEventListener('workflow.game_session.guard.rewind_to_setup')]
    public function guardRewindToSetup(GuardEvent $event): void
    {
        $this->block($event, static function (GameSessionLifecycleInterface $l, GameSession $s): array {
            return $l->blockersToBeginPlay($s) === []
                ? ['This session\'s latest state no longer blocks the start of play: it is not a setup state.']
                : [];
        });
    }

    /**
     * **Le retour vers `in_progress` n'est légal que si l'état courant est vraiment une partie en
     * cours** : le montage est fini, et personne n'a gagné.
     *
     * Les deux moitiés sont nécessaires et disent deux choses différentes. Sans la première, une
     * partie ramenée avant son Mulligan se retrouverait `in_progress` en attendant la 117 ; sans la
     * seconde, une partie ramenée sur un état déjà gagné serait rouverte alors qu'elle est finie —
     * et se reconclurait au pas suivant, ce qui ferait deux fins pour une victoire.
     */
    #[AsEventListener('workflow.game_session.guard.rewind_to_play')]
    public function guardRewindToPlay(GuardEvent $event): void
    {
        $this->block($event, static function (GameSessionLifecycleInterface $l, GameSession $s): array {
            $reasons = [];
            if ($l->blockersToBeginPlay($s) !== []) {
                $reasons[] = 'This session\'s latest state is still a setup state.';
            }
            if ($l->blockersToConclude($s) === []) {
                $reasons[] = 'This session\'s latest state is already won: it cannot be reopened.';
            }

            return $reasons;
        });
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
