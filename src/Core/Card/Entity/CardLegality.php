<?php

declare(strict_types=1);

namespace App\Core\Card\Entity;

use App\Core\Game\Entity\Game;
use App\Repository\CardLegalityRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Whether one card is banned in one **named format** — the per-format answer `Card::$banned`
 * could never give.
 *
 * `Card::$banned` says "banned in the format this project cares about" and cannot name it,
 * which is fine while there is one format and wrong the moment there are two: a card banned
 * in one format is routinely legal in another, and a boolean has nowhere to put that. This
 * table is the model `.agent/database.md` described as the way out, and the Riftbound rules
 * asked for outright — 103.2.e makes a deck "subject to card legality of the **Format** being
 * played", so the format is part of the question, not a detail of the answer.
 *
 * **The flag stays as the fallback, and that is deliberate.** A row here is hand-entered; an
 * empty table is the ordinary state of a fresh database, not a claim that nothing is banned.
 * `CardLegalityResolver` therefore falls back to `Card::$banned` for a format this table says
 * nothing about, so removing the boolean is a later decision rather than a prerequisite.
 *
 * **Banned is the only state modelled, and that is a rules decision.** A "restricted" list —
 * a card legal in fewer copies than 103.2.b allows — would need a rule that fixes the number,
 * and the core rules define none. Inventing one is exactly what `PROJECT_GUIDELINES.md`
 * forbids; the column can gain a state the day a document defines it.
 *
 * `game` is carried rather than reached through the card, per the rule of `.agent/database.md`
 * that every game-scoped row holds its `game_id`: a format name belongs to one game, and two
 * games may both call a format "standard" without meaning the same thing.
 *
 * **No importer writes this table**, for the same reason none writes `Card::$banned`: the
 * card source carries no legality field at all, imports are idempotent and re-run routinely,
 * and an importer that touched these rows would silently reset every ban. A test pins it.
 */
#[ORM\Entity(repositoryClass: CardLegalityRepository::class)]
#[ORM\Table(name: 'card_legality')]
#[ORM\UniqueConstraint(name: 'uniq_card_legality_card_format', columns: ['card_id', 'format'])]
#[ORM\Index(name: 'idx_card_legality_game_format', columns: ['game_id', 'format'])]
class CardLegality
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Card $card = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Game $game = null;

    /**
     * The format slug, as the competition names it. A free string rather than a `format`
     * table: nothing in the project holds a format's own attributes yet, and a table with one
     * column would be a join for no information.
     */
    #[ORM\Column(length: 64)]
    private ?string $format = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $banned = false;

    /**
     * Why, in the words of whoever entered it — an announcement date, a ruling, a link. It is
     * the only part of a banlist a rule number cannot supply, and a ban nobody can justify is
     * a ban nobody dares lift.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $reason = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCard(): ?Card
    {
        return $this->card;
    }

    public function setCard(?Card $card): static
    {
        $this->card = $card;

        return $this;
    }

    public function getGame(): ?Game
    {
        return $this->game;
    }

    public function setGame(?Game $game): static
    {
        $this->game = $game;

        return $this;
    }

    public function getFormat(): ?string
    {
        return $this->format;
    }

    public function setFormat(?string $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function isBanned(): bool
    {
        return $this->banned;
    }

    public function setBanned(bool $banned): static
    {
        $this->banned = $banned;

        return $this;
    }

    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function setReason(?string $reason): static
    {
        $this->reason = $reason;

        return $this;
    }
}
