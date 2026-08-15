<?php

declare(strict_types=1);

namespace App\Core\Session\Service;

use App\Core\Session\Entity\GameSession;
use App\Core\Session\Entity\SessionStatus;
use App\Core\Session\Exception\SessionTransitionRefusedException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Faire avancer une partie dans son **cycle de vie** — et le seul chemin autorisé pour le faire.
 *
 * `GameSession::setStatus()` existe encore parce que Doctrine et le marking store en ont besoin,
 * mais plus personne d'autre ne doit l'appeler : un statut posé à la main saute la garde, donc la
 * seule chose qui empêche une partie de commencer avant que ses sièges aient décidé. C'est
 * exactement ce que la déclaration du workflow achète — la transition illégale devient une
 * exception au lieu d'une affectation silencieuse.
 *
 * **Il persiste, et c'est délibéré.** Une transition non écrite est une transition perdue : la
 * partie recommencerait sa 118 au prochain chargement. Le `flush()` ne porte que la session, le
 * plateau étant écrit par ailleurs sous forme de snapshot — ce service ne connaît rien du jeu.
 *
 * **Il ne franchit pas les transitions tout seul.** `beginPlay()` est appelé par le service du
 * plugin qui vient de résoudre la dernière décision de la mise en place ; la garde revérifie
 * derrière lui, ce qui n'est pas une redondance mais la différence entre « l'appelant croit que »
 * et « la règle dit que ».
 */
final readonly class GameSessionLifecycle
{
    /** Règle 118 — la partie commence. */
    public const BEGIN_PLAY = 'begin_play';

    /** Règle 472 — la partie est gagnée. Le moteur de tour est son premier appelant. */
    public const CONCLUDE = 'conclude';

    /** Le retour arrière a ramené la partie sur un état de montage (avant la 117). */
    public const REWIND_TO_SETUP = 'rewind_to_setup';

    /** Le retour arrière a ramené une partie finie sur un état où elle ne l'était pas encore. */
    public const REWIND_TO_PLAY = 'rewind_to_play';

    public function __construct(
        #[Target('game_session')]
        private WorkflowInterface $workflow,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function canBeginPlay(GameSession $session): bool
    {
        return $this->workflow->can($session, self::BEGIN_PLAY);
    }

    /**
     * Posée avant `conclude()` par un appelant qui vient d'écrire un état gagné, exactement comme
     * `canBeginPlay()` l'est après la dernière décision du montage : la garde relit le snapshot
     * depuis la base et peut donc répondre non là où l'appelant croyait oui.
     */
    public function canConclude(GameSession $session): bool
    {
        return $this->workflow->can($session, self::CONCLUDE);
    }

    /**
     * @throws SessionTransitionRefusedException
     */
    public function beginPlay(GameSession $session): void
    {
        $this->apply($session, self::BEGIN_PLAY);
    }

    /**
     * @throws SessionTransitionRefusedException
     */
    public function conclude(GameSession $session, ?int $winnerIndex = null): void
    {
        $this->apply($session, self::CONCLUDE);
        $session->setWinnerIndex($winnerIndex);
        $this->entityManager->flush();
    }

    /**
     * **Réaligne le statut sur l'état que la partie vient de reprendre** — et rend celui qu'elle a.
     *
     * <a id="rewind"></a>
     * Appelée après qu'un retour arrière a écrit son snapshot, donc quand le **dernier** état de la
     * partie est la copie d'un état ancien. Elle ne décide de rien : elle demande au workflow ce
     * qu'il peut franchir, et les gardes répondent en relisant ce dernier état
     * (`GameSessionGuard` `#quatre-gardes-deux-questions`). Trois issues, et la troisième compte
     * autant que les deux autres :
     *
     * | Ce que l'état recopié est | Ce qui se passe |
     * |---|---|
     * | un état de montage (la 117 est due) | `rewind_to_setup` |
     * | une partie en cours, et la session était finie | `rewind_to_play` |
     * | ni l'un ni l'autre — un retour à l'intérieur d'une partie en cours | **rien**, et c'est juste |
     *
     * **Le sens avant reste interdit ici.** Un retour arrière ne fait jamais commencer ni finir une
     * partie ; `beginPlay()` et `conclude()` gardent le monopole des règles 118 et 472, et le pas
     * suivant les franchira si l'état le justifie. Une méthode qui saurait aller dans les deux sens
     * serait un second chemin vers `finished`, donc une seconde façon de gagner.
     *
     * **`winnerIndex` tombe avec le statut**, et le laisser serait le vrai défaut : une partie
     * rouverte qui garderait le nom de son vainqueur afficherait un gagnant sur un plateau où
     * personne n'a encore gagné, et `/sessions` la listerait comme gagnée. Il est effacé **ici** et
     * pas par l'appelant, parce que c'est la même écriture — la colonne n'a de sens que sous
     * `finished`, et `conclude()` la pose déjà dans le même geste.
     *
     * @throws SessionTransitionRefusedException
     */
    public function rewind(GameSession $session): SessionStatus
    {
        foreach ([self::REWIND_TO_SETUP, self::REWIND_TO_PLAY] as $transition) {
            if (!$this->workflow->can($session, $transition)) {
                continue;
            }

            $this->apply($session, $transition);
            $session->setWinnerIndex(null);
            $this->entityManager->flush();

            break;
        }

        return $session->getStatus();
    }

    /**
     * Pourquoi cette transition est refusée — la question que pose une interface, et à laquelle
     * un booléen ne répond pas.
     *
     * @return list<string>
     */
    public function blockers(GameSession $session, string $transition): array
    {
        $reasons = [];
        foreach ($this->workflow->buildTransitionBlockerList($session, $transition) as $blocker) {
            $reasons[] = $blocker->getMessage();
        }

        return $reasons;
    }

    /**
     * Les transitions franchissables depuis l'état courant, pour un écran qui affiche des
     * boutons plutôt que d'en deviner la disponibilité.
     *
     * @return list<string>
     */
    public function enabledTransitions(GameSession $session): array
    {
        return array_values(array_map(
            static fn ($transition): string => $transition->getName(),
            $this->workflow->getEnabledTransitions($session),
        ));
    }

    /**
     * @throws SessionTransitionRefusedException
     */
    private function apply(GameSession $session, string $transition): void
    {
        $blockers = $this->blockers($session, $transition);
        if ($blockers !== []) {
            throw new SessionTransitionRefusedException($transition, $session->getStatus(), $blockers);
        }

        $this->workflow->apply($session, $transition);
        $this->entityManager->flush();
    }

    /**
     * L'état courant, lu depuis l'entité et non depuis le marking store.
     *
     * Les deux disent la même chose — c'est un `state_machine` sur une seule propriété — et c'est
     * précisément pourquoi passer par la colonne est plus honnête : le marking n'est pas une
     * source parallèle, c'est une lecture de celle-ci.
     */
    public function statusOf(GameSession $session): SessionStatus
    {
        return $session->getStatus();
    }
}
