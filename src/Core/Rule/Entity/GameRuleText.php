<?php

declare(strict_types=1);

namespace App\Core\Rule\Entity;

use App\Repository\GameRuleTextRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * The wording of a `GameRule` in one language.
 *
 * Split from `GameRule` because a rulebook's structure and its translations do not move
 * together — see the class comment there.
 *
 * **The text is stored as the document writes it**, markdown emphasis included
 * (`**Main Deck,**`, `_Example:_`, `_See_ **_rule 197. Locations_**`). It is not
 * pre-rendered to HTML and not stripped of its marks, for two reasons that both cost
 * something to relearn: the emphasis *is* the meaning here (bold marks the 891 defined
 * terms, italic marks the examples and cross-references, and §12.5 renders the three
 * differently), and a rule quoted in a diagnostic, an API response or a test must be
 * comparable to the source document character for character.
 */
#[ORM\Entity(repositoryClass: GameRuleTextRepository::class)]
#[ORM\Table(name: 'game_rule_texts')]
#[ORM\UniqueConstraint(name: 'uniq_game_rule_text_locale', columns: ['rule_id', 'locale'])]
class GameRuleText
{
    /**
     * The locale the views fall back on when a game names no reference locale (`RuleLocaleResolver`, ADR 0180).
     *
     * English, and deliberately so: the rulebook is authoritative in English and this
     * project anchors itself to it **by exact number** (`PROJECT_GUIDELINES.md` §2.3). A
     * translation drifts at the first revision of the source document — Riftbound's own
     * French version already trails it by 346 numbers — and a drifting translation makes
     * the numbers unverifiable, which is the one property they exist for. `getdesign.md`
     * §12.5 draws the line in the same place: the rule text stays English, the chrome
     * around it is translated.
     */
    public const DEFAULT_LOCALE = 'en_EN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'texts')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?GameRule $rule = null;

    /**
     * The locale as the source document names itself — `en_EN`, `fr_FR` — so that a row
     * always points back at the file it was read from, unambiguously.
     */
    #[ORM\Column(length: 8)]
    private ?string $locale = null;

    /**
     * The rule body, **without** its leading number: the number is `GameRule::ruleIndex`,
     * and keeping it in both places would mean rendering it twice or trimming it in the
     * view. §12.5 moves it into a gutter precisely so it stops opening every sentence.
     */
    #[ORM\Column(type: 'text')]
    private ?string $text = null;

    /**
     * Heading label — `Deck Construction` for `#### 101.` — and null for a plain rule.
     *
     * Separate from `text` because headings are the only rows a table of contents may
     * render, and it must render *just* the label. Translated like everything else here:
     * the same heading reads « Construction du deck » in `fr_FR`.
     */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRule(): ?GameRule
    {
        return $this->rule;
    }

    public function setRule(GameRule $rule): static
    {
        $this->rule = $rule;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): static
    {
        $this->locale = $locale;

        return $this;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(string $text): static
    {
        $this->text = $text;

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): static
    {
        $this->title = $title;

        return $this;
    }

    /**
     * What to show when one line has to stand for the rule: the heading label if there is
     * one, the body otherwise. Used by the table of contents and the rule-path breadcrumb.
     */
    public function getLabel(): string
    {
        return $this->title ?? (string) $this->text;
    }
}
