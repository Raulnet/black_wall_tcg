<?php

declare(strict_types=1);

namespace App\Core\Session;

use App\Core\Deck\Entity\Deck;
use App\Core\Session\Entity\SeatController;
use App\User\Entity\User;

/**
 * Un siège **demandé**, avant qu'une partie n'existe.
 *
 * Le pendant en entrée de `GameSessionSeat` : ce qu'un appelant déclare (l'écran de création,
 * la commande, le simulateur) par opposition à ce qui finit en base. Les deux existent parce
 * qu'un siège demandé peut être refusé — un siège CPU sans comportement, un siège sans deck —
 * et qu'une entité Doctrine à moitié valide est le mauvais endroit où porter ce refus.
 *
 * Il vit dans le Core parce qu'un siège n'a rien de spécifique à un jeu : une position, qui
 * décide, avec quelle liste. Ce que le Core ne sait pas, et ne cherche pas à savoir, c'est ce
 * que `$behaviour` veut dire — le plugin possède cette liste fermée.
 */
final readonly class SeatRequest
{
    /**
     * @param ?User $user qui tiendra ce siège, quand l'appelant le sait. Seul le chemin HTTP le
     *                    sait : `{jeu}:game:init` n'a personne d'authentifié, et un siège CPU
     *                    n'a pas la question
     */
    public function __construct(
        public int $position,
        public SeatController $controller,
        public ?Deck $deck = null,
        public ?string $behaviour = null,
        public ?string $displayName = null,
        public ?User $user = null,
    ) {
    }

    public static function human(
        int $position,
        ?Deck $deck = null,
        ?string $displayName = null,
        ?User $user = null,
    ): self {
        return new self($position, SeatController::Human, $deck, null, $displayName, $user);
    }

    public static function cpu(int $position, string $behaviour, ?Deck $deck = null, ?string $displayName = null): self
    {
        return new self($position, SeatController::Cpu, $deck, $behaviour, $displayName);
    }

    /**
     * Le même siège, avec le comportement que le plugin donne par défaut — et **seulement** si
     * l'appelant n'en a nommé aucun.
     *
     * Elle existe pour un ordre imposé : le comportement par défaut appartient au jeu, et le jeu
     * se déduit des decks des sièges, donc il n'est connu qu'une fois les sièges lus. Remplir la
     * valeur ici plutôt que de la laisser vide est ce qui permet à l'écran de création de ne plus
     * poser la question sans que la colonne devienne nulle : `.agent/database.md` veut qu'une
     * partie mesurée nomme la stratégie qui l'a jouée, ce qu'un défaut nommé fait très bien et ce
     * qu'un `NULL` ne fait pas.
     *
     * Un siège humain la traverse sans rien recevoir : l'absence de comportement n'y est pas un
     * défaut manquant, c'est l'absence de la question.
     */
    public function withDefaultBehaviour(string $behaviour): self
    {
        if ($this->controller !== SeatController::Cpu || $this->behaviour !== null) {
            return $this;
        }

        return new self($this->position, $this->controller, $this->deck, $behaviour, $this->displayName, $this->user);
    }
}
