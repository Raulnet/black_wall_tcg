<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

use App\Core\Deck\Entity\Deck;
use App\Core\Game\Entity\Game;
use App\Repository\GameSessionRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * One match, from setup to its end — the row every `GameSnapshot` hangs from.
 *
 * It holds what is true of the match as a whole and never changes during it (which game,
 * which mode, which seed, which two lists it was built from). Everything that changes is in
 * the snapshots, and the Core cannot read those: `.agent/architecture.md` forbids game logic
 * here, so this entity never opens `GameSnapshot::$state`.
 *
 * **The two deck references are traceability, not the source of truth**, and the difference
 * matters more here than anywhere else in this schema. `{game}:decks:import` rewrites every
 * imported deck's rows on each `make db` (`Deck::$imported` exists to mark exactly those), so
 * a session that reconstructed its state by re-reading `deck_one`/`deck_two` would silently
 * play a different match after a reset. The snapshot is self-contained by design — it stores
 * card ids, not deck ids — and answers "what was played". These two columns only answer
 * "which list was it built from", which is why they are nullable and survive their deck
 * being deleted.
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
     */
    #[ORM\Column]
    private int $rngSeed = 0;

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

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Deck $deckOne = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Deck $deckTwo = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @var Collection<int, GameSnapshot>
     */
    #[ORM\OneToMany(
        targetEntity: GameSnapshot::class,
        mappedBy: 'session',
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    #[ORM\OrderBy(['sequence' => 'ASC'])]
    private Collection $snapshots;

    public function __construct()
    {
        $this->snapshots = new ArrayCollection();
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

    public function getRngSeed(): int
    {
        return $this->rngSeed;
    }

    public function setRngSeed(int $rngSeed): static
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

    public function getDeckOne(): ?Deck
    {
        return $this->deckOne;
    }

    public function setDeckOne(?Deck $deck): static
    {
        $this->deckOne = $deck;

        return $this;
    }

    public function getDeckTwo(): ?Deck
    {
        return $this->deckTwo;
    }

    public function setDeckTwo(?Deck $deck): static
    {
        $this->deckTwo = $deck;

        return $this;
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
