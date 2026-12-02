<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Entity;

use App\Core\Session\Entity\GameSession;
use App\Plugin\OnePieceCardGame\Repository\OnePieceDeclarationRowRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The declaration of a One Piece game without a seed, persisted beside it (one-piece E5/5.6, ADR 0498) — what its
 * draws and its CPU answers are instead of chance, read by every process that plays the session.
 *
 * <a id="la-ligne"></a>
 * **One line at most per game** (`session_id` unique, deleted with the game), written ONCE by
 * `Service/GameSetup/OnePieceDeclaredGames::start()` and never rewritten: the declaration as
 * `Game\Declared\Declaration::toArray()` writes it (`declaration`). It holds no rank — the state does (`draws`,
 * `policyPicks`), so a rewind takes the declaration back at the right rank without touching this line. One line is
 * one suite per game: a branch after a point is another game.
 *
 * The plugin's own table: the Core never reads it, and no other game does (ADR 0064). No logic here.
 */
#[ORM\Entity(repositoryClass: OnePieceDeclarationRowRepository::class)]
#[ORM\Table(name: 'one_piece_declaration')]
class OnePieceDeclarationRow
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

    /** @param array<string, mixed> $declaration */
    public function __construct(GameSession $session, array $declaration)
    {
        $this->session = $session;
        $this->declaration = $declaration;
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
}
