<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Entity;

use App\Core\Session\Entity\GameSession;
use App\Plugin\CyberpunkTCG\Repository\CyberpunkDeclarationRowRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The declaration of a Cyberpunk game without a seed, persisted beside it — cyberpunk E8/4.5, ADR 0665: what its draws
 * and its CPU seats' answers are instead of chance and a policy, read by every process that plays the session.
 *
 * <a id="la-ligne"></a>
 * **One line at most per game** (`session_id` unique, deleted with the game), written once and never rewritten:
 *
 * - `declaration` — `Game\Declared\Declaration::toArray()`, as the game resumes it from its snapshot 0: whole for a
 *   game started at its origin, the answers already given taken off for a game copied at a point
 *   ([la reprise](../Service/GameSetup/CyberpunkRustDeclaredGame.php#reprise-au-point));
 * - `origin` — `null` when the snapshot 0 IS the origin (`setup/origin.rs`, ADR 0669); for a game copied at a point, the
 *   origin its declaration is judged against (`{schemaVersion, state}`), the snapshot 0 being the point.
 *
 * It holds no rank: the next draw is the state's `randomDraws`, a seat's next answer the count of its facts. The
 * plugin's own table: the Core never reads it, and no other game does (ADR 0064). No logic here.
 */
#[ORM\Entity(repositoryClass: CyberpunkDeclarationRowRepository::class)]
#[ORM\Table(name: 'cyberpunk_declaration')]
class CyberpunkDeclarationRow
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'session_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private GameSession $session;

    /** @var array<string, mixed> `Declaration::toArray()`, as written */
    #[ORM\Column(type: Types::JSON)]
    private array $declaration;

    /** @var array{schemaVersion: string, state: array<string, mixed>}|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $origin;

    /**
     * @param array<string, mixed>                                          $declaration
     * @param array{schemaVersion: string, state: array<string, mixed>}|null $origin
     */
    public function __construct(GameSession $session, array $declaration, ?array $origin = null)
    {
        $this->session = $session;
        $this->declaration = $declaration;
        $this->origin = $origin;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSession(): GameSession
    {
        return $this->session;
    }

    /** @return array<string, mixed> */
    public function getDeclaration(): array
    {
        return $this->declaration;
    }

    /** @return array{schemaVersion: string, state: array<string, mixed>}|null */
    public function getOrigin(): ?array
    {
        return $this->origin;
    }
}
