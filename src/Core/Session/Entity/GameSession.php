<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

use App\Core\Game\Entity\Game;
use App\Repository\GameSessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * One match, from setup to its end — the row every `GameSnapshot` hangs from.
 *
 * It holds what is true of the match as a whole and never changes during it (which game,
 * which mode, which seed, which seats it was built from). Everything that changes is in
 * the snapshots, and the Core cannot read those: `.agent/architecture.md` forbids game logic
 * here, so this entity never opens `GameSnapshot::$state`.
 *
 * **Les deux decks ne sont plus ici**, ils sont sur les sièges (`GameSessionSeat`) avec le
 * contrôleur qui les joue — un siège porte trois faits, et `deck_one` / `deck_two` décrivaient
 * un joueur par son numéro dans le nom de la colonne. La mise en garde qui accompagnait ces
 * colonnes vaut toujours et a suivi : une référence de deck trace d'où vient une liste, elle
 * ne reconstruit pas la partie.
 */
#[ORM\Entity(repositoryClass: GameSessionRepository::class)]
#[ORM\Table(name: 'game_sessions')]
#[ORM\Index(name: 'idx_game_session_game_status', columns: ['game_id', 'status'])]
class GameSession
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** `.agent/database.md`: every game-bound entity carries a `game_id`, and cross-game queries are forbidden. */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    /**
     * The Mode of Play, as an opaque string owned by the plugin — `1v1_duel` for Riftbound's
     * `GameMode::Duel1v1`.
     *
     * Same contract as `DeckCard::$section`: the plugin owns the closed list of values, the
     * Core stores the id without knowing what it means. A Core-side enum would have to
     * enumerate every mode of every game, which is precisely the knowledge that must not
     * live here.
     */
    #[ORM\Column(length: 32)]
    private ?string $mode = null;

    /**
     * The match seed, from which every random choice in the match derives.
     *
     * Duplicated from the snapshot payload on purpose: the payload holds it too (it must, to
     * be self-contained), but a column makes "replay this match" and "find the match that
     * used this seed" answerable without decoding a JSON blob per row.
     *
     * Constrained to a 32-bit **signed** value by the column type. That is not a limitation
     * of the generator but of what a plain `INTEGER` holds, and a seed that silently wrapped
     * on write would produce a match nobody could reproduce.
     *
     * **`null` is a match whose draws are not drawn but declared** (ADR 0495): its plugin holds them
     * beside it, and it has no seed to replay from. Which plugin may start one, and where, is the
     * plugin's own; a plugin that never declares its draws never writes `null` here.
     */
    #[ORM\Column(nullable: true)]
    private ?int $rngSeed = 0;

    #[ORM\Column(length: 16, enumType: SessionStatus::class)]
    private SessionStatus $status = SessionStatus::Setup;

    /**
     * The winner's index in the match's player list (0 or 1 for a Duel), null while the game
     * is unfinished — or drawn.
     *
     * An index and not a `User`, because a session's players are positions in a game state,
     * not necessarily accounts: an AI takes a seat with no row in `users`.
     */
    #[ORM\Column(nullable: true)]
    private ?int $winnerIndex = null;

    /**
     * Les sièges de la partie, dans l'ordre de leur position.
     *
     * @var Collection<int, GameSessionSeat>
     */
    #[ORM\OneToMany(
        targetEntity: GameSessionSeat::class,
        mappedBy: 'session',
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $seats;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * Tous les états de la partie, chacun avec son payload complet.
     *
     * **`EXTRA_LAZY` tient le coût d'un pas indépendant de son rang** (task-244) : `addSnapshot()` et `count()` ne
     * chargent aucun état. Parcourir la collection, ou demander `last()`, les charge **tous** : qui veut un état
     * le demande à `GameSnapshotRepository` (`findLatest()`, `findOneBySequence()`, `ranksOf()` sans payload).
     *
     * @var Collection<int, GameSnapshot>
     */
    #[ORM\OneToMany(
        targetEntity: GameSnapshot::class,
        mappedBy: 'session',
        cascade: ['persist'],
        fetch: 'EXTRA_LAZY',
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sequence' => 'ASC'])]
    private Collection $snapshots;

    public function __construct()
    {
        $this->snapshots = new ArrayCollection();
        $this->seats = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(Game $game): static
    {
        $this->game = $game;

        return $this;
    }

    public function getMode(): ?string
    {
        return $this->mode;
    }

    public function setMode(string $mode): static
    {
        $this->mode = $mode;

        return $this;
    }

    public function getRngSeed(): ?int
    {
        return $this->rngSeed;
    }

    public function setRngSeed(?int $rngSeed): static
    {
        $this->rngSeed = $rngSeed;

        return $this;
    }

    public function getStatus(): SessionStatus
    {
        return $this->status;
    }

    public function setStatus(SessionStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getWinnerIndex(): ?int
    {
        return $this->winnerIndex;
    }

    public function setWinnerIndex(?int $winnerIndex): static
    {
        $this->winnerIndex = $winnerIndex;

        return $this;
    }

    /**
     * @return Collection<int, GameSessionSeat>
     */
    public function getSeats(): Collection
    {
        return $this->seats;
    }

    public function addSeat(GameSessionSeat $seat): static
    {
        if (!$this->seats->contains($seat)) {
            $this->seats->add($seat);
            $seat->setSession($this);
        }

        return $this;
    }

    /**
     * Le siège d'une position, ou `null` s'il n'y en a pas.
     *
     * Une recherche linéaire sur deux entrées, et c'est délibéré : indexer la collection par
     * position obligerait chaque appelant à savoir qu'elle est indexée, pour gagner un
     * parcours de longueur 2.
     */
    public function getSeat(int $position): ?GameSessionSeat
    {
        foreach ($this->seats as $seat) {
            if ($seat->getPosition() === $position) {
                return $seat;
            }
        }

        return null;
    }

    /**
     * Vrai dès qu'un siège attend une décision humaine.
     *
     * C'est la question que pose l'écran de liste — « cette partie attend-elle quelqu'un ? » —
     * et le Core peut y répondre sans ouvrir un payload qu'il n'a pas le droit de lire.
     */
    public function hasHumanSeat(): bool
    {
        foreach ($this->seats as $seat) {
            if ($seat->isHuman()) {
                return true;
            }
        }

        return false;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return Collection<int, GameSnapshot>
     */
    public function getSnapshots(): Collection
    {
        return $this->snapshots;
    }

    public function addSnapshot(GameSnapshot $snapshot): static
    {
        if (!$this->snapshots->contains($snapshot)) {
            $this->snapshots->add($snapshot);
            $snapshot->setSession($this);
        }

        return $this;
    }

    public function removeSnapshot(GameSnapshot $snapshot): static
    {
        $this->snapshots->removeElement($snapshot);

        return $this;
    }
}
