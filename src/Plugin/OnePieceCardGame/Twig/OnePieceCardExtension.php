<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Twig;

use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Query\OnePieceLabels;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the card sheet of One Piece (`templates/card/one_piece/detail.html.twig`) needs and the entity does not carry:
 * the French label of a stored value, and a keyword's printed form and defining rule (one-piece E1/5.1).
 *
 * The entity stores values (`rouge`, `personnage`) and keyword `id`s (`don_x`, without its value — ⚖️ E1-14); the
 * labels are `OnePieceLabels`', the printed forms and rule numbers the dictionary's — read here, never copied into
 * the template. Neither function returns HTML: Twig escapes what they return.
 */
final class OnePieceCardExtension extends AbstractExtension
{
    public function __construct(private readonly OnePieceKeywordDictionary $dictionary)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('one_piece_label', $this->label(...)),
            new TwigFunction('one_piece_keywords', $this->keywords(...)),
        ];
    }

    /**
     * The French label of a category, a colour or an attribute; `null` for anything else, so that the template
     * shows nothing rather than a guess.
     */
    public function label(mixed $value): ?string
    {
        return match (true) {
            $value instanceof OnePieceCardCategory => OnePieceLabels::category($value),
            $value instanceof OnePieceColor => OnePieceLabels::color($value),
            $value instanceof OnePieceAttribute => OnePieceLabels::attribute($value),
            default => null,
        };
    }

    /**
     * A card's keywords, in the order the card stores them, each with its printed form and the number of the rule
     * that defines it. An `id` the dictionary does not know (none in the corpus, 2.4) is shown as itself, without a
     * rule: an unlinked keyword is said, never dropped.
     *
     * @return list<array{id: string, printed: string, rule: ?string}>
     */
    public function keywords(CardOnePiece $card): array
    {
        $entries = $this->dictionary->entries();

        return array_map(static fn (string $id): array => [
            'id' => $id,
            'printed' => $entries[$id]['printed'] ?? $id,
            'rule' => $entries[$id]['rule'] ?? null,
        ], $card->getKeywords());
    }
}
