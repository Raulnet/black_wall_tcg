<?php

declare(strict_types=1);

namespace App\Core\Rule\Entity;

use App\Core\Game\Entity\Game;
use App\Repository\GameRuleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * One numbered entry of a game's rulebook — a rule line or one of the headings that group
 * them (see `RuleKind`).
 *
 * Lives in `Core/` because every TCG ships a numbered rulebook, in the same sense that
 * every TCG has a banlist (`.agent/database.md`). Nothing here knows what a domain, a rune
 * or a battlefield is: the parsing of a *particular* rulebook belongs to its plugin
 * (`Plugin/Riftbound/Service/RuleImport/`), only the shape of the result is shared.
 *
 * **This entity carries structure, never text.** The text is in `GameRuleText`, one row per
 * locale, because the two do not have the same lifetime: Riftbound's `fr_FR` document is a
 * translation of an *older* revision (2 045 rules against 2 332, last updated four months
 * earlier), so a locale can be missing entries the structure has. Putting the text here
 * with a `locale` column would duplicate the hierarchy per language and let the two copies
 * disagree about which rule is whose parent — the one thing the numbering must not do.
 *
 * **The corpus is derived and rebuilt wholesale**, never edited: `riftbound:rules:import`
 * truncates and re-imports from the markdown document. That is what makes the two
 * cross-reference lists safe to denormalise as JSON rather than model as a join table —
 * nothing but the importer can ever write them, so they cannot drift out of sync with the
 * text they were extracted from.
 */
#[ORM\Entity(repositoryClass: GameRuleRepository::class)]
#[ORM\Table(name: 'game_rules')]
#[ORM\UniqueConstraint(name: 'uniq_game_rule_index', columns: ['game_id', 'rule_index'])]
#[ORM\Index(name: 'idx_game_rule_order', columns: ['game_id', 'position'])]
#[ORM\Index(name: 'idx_game_rule_parent', columns: ['game_id', 'parent_index'])]
#[ORM\Index(name: 'idx_game_rule_section', columns: ['game_id', 'section_index'])]
class GameRule
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Game $game = null;

    /**
     * The rule number exactly as the document prints it, dots included and leading zeros
     * kept — `051`, `103.2.b.1`, `135.2.b.5.a`.
     *
     * A string, not a number: `051` and `51` are the same integer but only one of them is
     * how the rulebook, the card corpus and every citation in this project spell it. The
     * project's own principle is that a rule is cited by its *exact* number.
     */
    #[ORM\Column(length: 32)]
    private ?string $ruleIndex = null;

    #[ORM\Column(length: 16, enumType: RuleKind::class)]
    private RuleKind $kind = RuleKind::Rule;

    /**
     * Number of dot-separated segments: `051` is 1, `053.1` is 2, `135.2.b.5.a` is 5.
     *
     * Denormalised rather than recomputed in the view because the browser indents on it for
     * every one of the 2 332 rows, and because §12.5 caps the indent at 4 steps — a cap
     * needs the real depth to know it is capping.
     */
    #[ORM\Column(type: 'smallint')]
    private int $depth = 1;

    /**
     * Rank in the source document, 0-based. **This is the only ordering.**
     *
     * A rulebook is a linear document whose order carries meaning, and its numbering does
     * not sort: `103.2.b` sits between `103.2.a.3` and `103.2.b.1`, mixing digits and
     * letters at the same level. Deriving a sortable key from the number is possible and
     * fragile; keeping the line order is neither.
     */
    #[ORM\Column]
    private int $position = 0;

    /**
     * The index this one hangs under, or null at the top of a section — `103.2.b.1` has
     * `103.2.b`, `103` has none (its section heading covers it, see `sectionIndex`).
     *
     * Stored as the index rather than as a self-referencing association: the import writes
     * the whole corpus in one pass, and a parent may be read before it is created.
     */
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $parentIndex = null;

    /** Index of the enclosing `#### NNN. Title` heading — the unit of page in §12.5. */
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $sectionIndex = null;

    /** Index of the enclosing `## NNN. Title` part — the table of contents groups on it. */
    #[ORM\Column(length: 32, nullable: true)]
    private ?string $partIndex = null;

    /**
     * The unnumbered table-of-contents title this entry is printed under, as the document writes it — null when the
     * document prints none above it (ADR 0531).
     *
     * Not a parent: `parentIndex` and `sectionIndex` name printed numbers, and a heading has none. Stored on the
     * rule rather than as a row of its own, so nothing is numbered that the document does not number — a heading
     * with no rule directly under it, and one heading nested in another, are therefore not carried.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $heading = null;

    /**
     * Indexes this rule cites, in reading order — extracted from the `_See_ **_rule NNN.
     * Title_**` form, which the document uses 201 times with no exception.
     *
     * @var list<string>
     */
    #[ORM\Column(type: 'json')]
    private array $outgoingRefs = [];

    /**
     * Indexes that cite this rule. The reverse of `outgoingRefs`, computed at import.
     *
     * This is the one thing a PDF rulebook cannot answer — « what depends on this
     * constraint? » — and it costs nothing once the forward links are parsed, so §12.6
     * shows it as a distinct block rather than mixing it into the outgoing ones.
     *
     * @var list<string>
     */
    #[ORM\Column(type: 'json')]
    private array $incomingRefs = [];

    /**
     * The unnumbered table-of-contents titles this rule cites, in reading order — each the pair (section, title)
     * the rows under it carry, with the citation as printed (ADR 0535). Only what the importer resolved.
     *
     * Nullable, and null rather than an empty list when the rule cites none: every rulebook whose titles are all
     * numbered keeps the column empty.
     *
     * @var list<array{section: string, heading: string, citation: string}>|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $headingRefs = null;

    /**
     * @var Collection<int, GameRuleText>
     */
    #[ORM\OneToMany(targetEntity: GameRuleText::class, mappedBy: 'rule', cascade: ['persist'], orphanRemoval: true)]
    private Collection $texts;

    public function __construct()
    {
        $this->texts = new ArrayCollection();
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

    /**
     * @return list<array{section: string, heading: string, citation: string}>
     */
    public function getHeadingRefs(): array
    {
        return $this->headingRefs ?? [];
    }

    /**
     * @param list<array{section: string, heading: string, citation: string}> $headingRefs
     */
    public function setHeadingRefs(array $headingRefs): static
    {
        $this->headingRefs = $headingRefs === [] ? null : $headingRefs;

        return $this;
    }

    public function getRuleIndex(): ?string
    {
        return $this->ruleIndex;
    }

    public function setRuleIndex(string $ruleIndex): static
    {
        $this->ruleIndex = $ruleIndex;

        return $this;
    }

    public function getKind(): RuleKind
    {
        return $this->kind;
    }

    public function setKind(RuleKind $kind): static
    {
        $this->kind = $kind;

        return $this;
    }

    public function getDepth(): int
    {
        return $this->depth;
    }

    public function setDepth(int $depth): static
    {
        $this->depth = $depth;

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

    public function getParentIndex(): ?string
    {
        return $this->parentIndex;
    }

    public function setParentIndex(?string $parentIndex): static
    {
        $this->parentIndex = $parentIndex;

        return $this;
    }

    public function getSectionIndex(): ?string
    {
        return $this->sectionIndex;
    }

    public function setSectionIndex(?string $sectionIndex): static
    {
        $this->sectionIndex = $sectionIndex;

        return $this;
    }

    public function getPartIndex(): ?string
    {
        return $this->partIndex;
    }

    public function setPartIndex(?string $partIndex): static
    {
        $this->partIndex = $partIndex;

        return $this;
    }

    public function getHeading(): ?string
    {
        return $this->heading;
    }

    public function setHeading(?string $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getOutgoingRefs(): array
    {
        return $this->outgoingRefs;
    }

    /**
     * @param list<string> $outgoingRefs
     */
    public function setOutgoingRefs(array $outgoingRefs): static
    {
        $this->outgoingRefs = $outgoingRefs;

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getIncomingRefs(): array
    {
        return $this->incomingRefs;
    }

    /**
     * @param list<string> $incomingRefs
     */
    public function setIncomingRefs(array $incomingRefs): static
    {
        $this->incomingRefs = $incomingRefs;

        return $this;
    }

    /**
     * @return Collection<int, GameRuleText>
     */
    public function getTexts(): Collection
    {
        return $this->texts;
    }

    public function addText(GameRuleText $text): static
    {
        if (!$this->texts->contains($text)) {
            $this->texts->add($text);
            $text->setRule($this);
        }

        return $this;
    }

    /**
     * The text in `$locale`, or null when this rule has not been translated into it.
     *
     * Null is a nominal answer, not an error: the `fr_FR` document trails the `en_EN` one
     * by a revision (2 045 rule lines against 2 332), so some rules exist in one language
     * and not in the other — in both directions. A view that falls back to
     * another language silently would show the reader a rule in a language they did not
     * ask for, with no way to tell — the caller decides, explicitly.
     */
    public function getText(string $locale): ?GameRuleText
    {
        foreach ($this->texts as $text) {
            if ($text->getLocale() === $locale) {
                return $text;
            }
        }

        return null;
    }
}
