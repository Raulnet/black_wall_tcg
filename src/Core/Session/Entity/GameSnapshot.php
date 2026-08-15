<?php

declare(strict_types=1);

namespace App\Core\Session\Entity;

use App\Repository\GameSnapshotRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * The complete state of a match at one point, serialized.
 *
 * `.agent/database.md` states the contract this entity has to hold up: the payload must be
 * complete enough to reconstitute the game from this point **with no other data**. That is
 * why nothing here is a foreign key into the corpus — the state names cards by their stable
 * `Card::$originId`, so a snapshot survives a reimport that renumbers every row, and why the
 * seed and the RNG's own state travel inside the payload rather than being read back off the
 * session.
 *
 * **The Core never opens `$state`.** It is `array` here and nothing more; only the plugin
 * that wrote it can read it (`App\Plugin\Riftbound\Game\Boardgame::fromArray()`). Every
 * other column on this row exists so that the questions a replay asks — which turn, which
 * phase, which schema — can be answered by a query instead of by decoding a blob per row.
 * They are denormalized *from* the payload and the payload stays authoritative: a
 * disagreement means the writer is wrong, not the columns.
 */
#[ORM\Entity(repositoryClass: GameSnapshotRepository::class)]
#[ORM\Table(name: 'game_snapshots')]
#[ORM\UniqueConstraint(name: 'uniq_game_snapshot_sequence', columns: ['session_id', 'sequence'])]
class GameSnapshot
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'snapshots')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?GameSession $session = null;

    /**
     * Position in the match's history, starting at 0 for the state setup produced.
     *
     * The order of a replay, and not a timestamp: two snapshots written in the same second
     * still have an order, and `createdAt` cannot say which came first. Guarded by a unique
     * constraint with the session.
     */
    #[ORM\Column]
    private int $sequence = 0;

    /**
     * The serialized game state — opaque to the Core, see the class docblock.
     *
     * @var array<string, mixed>
     */
    #[ORM\Column(type: 'json')]
    private array $state = [];

    /**
     * The payload's own schema version, lifted out of it (`Boardgame::SCHEMA_VERSION`).
     *
     * The one column here that is not for replay navigation: it is for the day a payload
     * shape changes. Finding every snapshot written under a superseded version has to be a
     * `WHERE`, not a full-table decode — the same argument that put the resolved
     * cross-references of `game_rules` in columns.
     */
    #[ORM\Column(length: 16)]
    private string $schemaVersion = '';

    /**
     * Le rang de l'état que celui-ci **recopie**, quand il en recopie un — `null` partout ailleurs.
     *
     * <a id="rollback"></a>
     * **Un retour en arrière n'efface rien : il ajoute.** `.agent/database.md` fait de
     * l'immuabilité d'un snapshot un contrat absolu (task-08 : « ne rien élaguer »), donc
     * « reprendre la partie au début du tour 4 » ne peut pas être une suppression des états 5 à 12 :
     * c'est un état de plus, dont le contenu est la copie de l'état 4. Les pas annulés restent
     * lisibles par `?sequence=N`, et le replay les rejouera comme il rejouera le retour lui-même.
     *
     * **C'est ici et pas dans `session_decisions`**, et ce n'est pas un choix de commodité. Un
     * retour en arrière n'est la décision d'aucun siège : `alternatives` serait vide, `seat_index`
     * désignerait quelqu'un qui n'a rien choisi et `controller` mentirait dans une partie CPU contre
     * CPU — exactement les trois raisons pour lesquelles cette table refuse déjà les tâches
     * imposées. Ce n'est pas non plus un fait du jeu : aucune règle ne le produit, donc il n'a rien
     * à faire dans `$state`, que le Core ne doit ni lire ni écrire. Reste ce qu'il est réellement —
     * la **provenance** d'un état, de la même nature que `sequence`, `turnNumber` et
     * `schemaVersion` : une colonne que le Core possède sans ouvrir le payload.
     *
     * Et ça garde vraie la phrase dont tout le reste dépend — « la suite des snapshots EST le
     * flux » : le retour est un état de plus dans la même suite, et cette colonne en est l'étiquette
     * plutôt qu'une seconde structure posée à côté (`docs/getdesign.md` §12.12).
     */
    #[ORM\Column(nullable: true)]
    private ?int $rolledBackFrom = null;

    #[ORM\Column]
    private int $turnNumber = 1;

    /**
     * The current phase, as the plugin's own opaque id (`awaken`, `main`…) — the same
     * contract as `GameSession::$mode`, for the same reason.
     */
    #[ORM\Column(length: 32)]
    private ?string $phase = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSession(): ?GameSession
    {
        return $this->session;
    }

    public function setSession(GameSession $session): static
    {
        $this->session = $session;

        return $this;
    }

    public function getSequence(): int
    {
        return $this->sequence;
    }

    public function setSequence(int $sequence): static
    {
        $this->sequence = $sequence;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getState(): array
    {
        return $this->state;
    }

    /**
     * @param array<string, mixed> $state
     */
    public function setState(array $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function getSchemaVersion(): string
    {
        return $this->schemaVersion;
    }

    public function setSchemaVersion(string $schemaVersion): static
    {
        $this->schemaVersion = $schemaVersion;

        return $this;
    }

    public function getRolledBackFrom(): ?int
    {
        return $this->rolledBackFrom;
    }

    public function setRolledBackFrom(?int $rolledBackFrom): static
    {
        $this->rolledBackFrom = $rolledBackFrom;

        return $this;
    }

    public function getTurnNumber(): int
    {
        return $this->turnNumber;
    }

    public function setTurnNumber(int $turnNumber): static
    {
        $this->turnNumber = $turnNumber;

        return $this;
    }

    public function getPhase(): ?string
    {
        return $this->phase;
    }

    public function setPhase(string $phase): static
    {
        $this->phase = $phase;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
