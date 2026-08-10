<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

use App\Core\Deck\Entity\Deck;
use App\User\Entity\User;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un siège de la partie : sa position, qui le contrôle, avec quelle liste.
 *
 * **Il remplace les colonnes `deck_one`/`deck_two`** qu'il généralise, et la raison de la
 * table plutôt que de deux colonnes de plus tient en une phrase : un siège porte maintenant
 * trois faits (position, contrôleur, deck) et une quatrième colonne suffixée `_one` aurait
 * commencé à décrire un joueur par son numéro dans le nom de la colonne.
 *
 * La traçabilité, elle, ne change pas et vaut d'être redite ici puisque c'est là qu'elle vit
 * désormais : **le deck n'est pas la source de vérité de la partie**. `{jeu}:decks:import`
 * réécrit chaque deck importé à chaque `make db`, donc une partie qui se reconstruirait en
 * relisant cette référence jouerait une autre manche après une remise à zéro. Le snapshot est
 * autonome par construction — il stocke des identifiants de cartes, pas de deck — et répond à
 * « qu'est-ce qui a été joué ». Cette colonne ne répond qu'à « de quelle liste ça vient »,
 * d'où le `SET NULL` : elle survit à la suppression de son deck.
 */
#[ORM\Entity]
#[ORM\Table(name: 'game_session_seats')]
#[ORM\UniqueConstraint(name: 'uniq_seat_position', columns: ['session_id', 'position'])]
class GameSessionSeat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'seats')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?GameSession $session = null;

    /**
     * L'index du siège dans l'état de la partie — 0 ou 1 pour un duel.
     *
     * `position` et non `index` : c'est un mot réservé en SQL, et le nom dit de toute façon
     * la même chose que dans `game_rules`, où `position` porte déjà l'ordre.
     */
    #[ORM\Column]
    private int $position = 0;

    #[ORM\Column(length: 16, enumType: SeatController::class)]
    private SeatController $controller = SeatController::Human;

    /**
     * Le comportement d'un siège CPU, **nommé par le plugin** et opaque ici.
     *
     * Même contrat que `GameSession::$mode` et `DeckCard::$section` : le plugin possède la
     * liste fermée des valeurs, le Core stocke la chaîne sans savoir ce qu'elle veut dire. Un
     * enum côté Core devrait énumérer les comportements de tous les jeux, ce qui est
     * exactement la connaissance qui ne doit pas vivre ici.
     *
     * Toujours `null` pour un siège humain : ce n'est pas un défaut manquant mais l'absence de
     * la question.
     */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $behaviour = null;

    /**
     * Le nom affiché du siège, quand il ne vient pas du deck.
     *
     * `RiftboundGameSetup` nomme les joueurs d'après leur liste faute de mieux, ce qui donne
     * deux « Zed Champion Deck » dans un miroir. Un nom saisi ici a la priorité.
     */
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $displayName = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Deck $deck = null;

    /**
     * **Qui** tient ce siège, quand c'est quelqu'un de connu.
     *
     * `$controller` dit qu'un humain décide ; cette colonne dit **lequel**, et les deux sont
     * nécessaires : `GameSession::$winnerIndex` est déjà un index et non un `User` parce qu'un
     * siège CPU n'a aucune ligne dans `user`. La question « quelles sont mes parties ? » ne se
     * répond donc pas depuis la session, seulement depuis ses sièges.
     *
     * **Nullable, et pas seulement par prudence.** Trois cas la laissent vide, tous légitimes :
     * un siège CPU (la question ne se pose pas), une partie montée par `{jeu}:game:init` (une
     * ligne de commande n'a personne d'authentifié), et une partie dont le joueur a été supprimé
     * — d'où le `SET NULL`, même contrat que `$deck` : une partie survit à ce qui l'a produite.
     *
     * Ce que le Core n'impose pas ici : qu'un siège humain **ait** un utilisateur. La contrainte
     * existe, mais elle appartient au chemin HTTP (`Api\GameSessionController`), qui est le seul
     * à disposer d'une identité — l'écrire en `NOT NULL` interdirait la commande.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSession(): ?GameSession
    {
        return $this->session;
    }

    public function setSession(?GameSession $session): static
    {
        $this->session = $session;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getController(): SeatController
    {
        return $this->controller;
    }

    public function setController(SeatController $controller): static
    {
        $this->controller = $controller;

        return $this;
    }

    public function getBehaviour(): ?string
    {
        return $this->behaviour;
    }

    public function setBehaviour(?string $behaviour): static
    {
        $this->behaviour = $behaviour;

        return $this;
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }

    public function setDisplayName(?string $displayName): static
    {
        $this->displayName = $displayName;

        return $this;
    }

    public function getDeck(): ?Deck
    {
        return $this->deck;
    }

    public function setDeck(?Deck $deck): static
    {
        $this->deck = $deck;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function isHuman(): bool
    {
        return $this->controller === SeatController::Human;
    }

    /**
     * Le nom à afficher pour ce siège, dans l'ordre où il devient informatif.
     *
     * Un nom saisi l'emporte, puis le joueur connecté, puis le deck. Ce dernier est le pire des
     * trois et c'est pour cela qu'il est en dernier : un miroir donne deux fois le même libellé.
     * Aucun repli n'invente de nom — un siège CPU anonyme reste `null`, ce que la vue rend comme
     * l'absence qu'il est.
     */
    public function label(): ?string
    {
        return $this->displayName
            ?? $this->user?->getUsername()
            ?? $this->user?->getEmail()
            ?? $this->deck?->getName();
    }
}
