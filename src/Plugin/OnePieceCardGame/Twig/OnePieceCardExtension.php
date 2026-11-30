<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Twig;

use App\Plugin\OnePieceCardGame\Entity\CardOnePiece;
use App\Plugin\OnePieceCardGame\Entity\OnePieceAttribute;
use App\Plugin\OnePieceCardGame\Entity\OnePieceCardCategory;
use App\Plugin\OnePieceCardGame\Entity\OnePieceColor;
use App\Plugin\OnePieceCardGame\Query\OnePieceKeywordDictionary;
use App\Plugin\OnePieceCardGame\Query\OnePieceLabels;
use App\Plugin\OnePieceCardGame\Service\Keyword\OnePieceKeywordMarkup;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the card sheet of One Piece (`templates/card/one_piece/detail.html.twig`) needs and the entity does not carry:
 * the French label of a stored value, a keyword's printed form and defining rule (one-piece E1/5.1), and the language
 * of a card printed in another language than the game's reference one (5.1.3).
 *
 * The entity stores values (`rouge`, `personnage`) and keyword `id`s (`don_x`, without its value — ⚖️ E1-14); the
 * labels are `OnePieceLabels`', the printed forms and rule numbers the dictionary's — read here, never copied into
 * the template. None of the first three returns HTML: Twig escapes what they return.
 *
 * The fourth, `one_piece_keyword_markup`, is the game board's (one-piece E6/4.12.2, ADR 0458 point 2): a printed
 * text, escaped, its bracketed keywords drawn as pastilles — {@see OnePieceKeywordMarkup}, the one escaping boundary
 * of the text the board poses as is.
 */
final class OnePieceCardExtension extends AbstractExtension
{
    public function __construct(
        private readonly OnePieceKeywordDictionary $dictionary,
        private readonly OnePieceKeywordMarkup $markup,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('one_piece_label', $this->label(...)),
            new TwigFunction('one_piece_keywords', $this->keywords(...)),
            new TwigFunction('one_piece_foreign_language', $this->foreignLanguage(...)),
            new TwigFunction('one_piece_keyword_markup', $this->markup->markup(...)),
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
     * A card's keywords, in the order the card stores them, each with its form as THIS card prints it — the English
     * one on an English card, the French one when none is recorded (5.1.4) — and the number of the rule that defines
     * it. An `id` the dictionary does not know (none in the corpus, 2.4) is shown as itself, without a
     * rule: an unlinked keyword is said, never dropped.
     *
     * @return list<array{id: string, printed: string, rule: ?string}>
     */
    public function keywords(CardOnePiece $card): array
    {
        $entries = $this->dictionary->entries();

        return array_map(fn (string $id): array => [
            'id' => $id,
            'printed' => $this->dictionary->printedIn($id, $card->getLanguage()),
            'rule' => $entries[$id]['rule'] ?? null,
        ], $card->getKeywords());
    }

    /**
     * The label of the card's language when it is NOT the reference language of its game, `null` when it is — so the
     * sheet says « this card is printed in English » and nothing on a French one (5.1.3, ADR 0199).
     *
     * The reference is `Game::$rulesLocale` (`fr_FR`, ADR 0180), read by its language part; a game whose reference is
     * not written (`null`, a game created without its rules) has no reference to match, so the language is SAID
     * rather than presumed to be the reference.
     */
    public function foreignLanguage(CardOnePiece $card): ?string
    {
        $locale = $card->getGame()?->getRulesLocale();
        $reference = $locale === null ? null : strtolower(explode('_', $locale)[0]);

        return $card->getLanguage()->value === $reference ? null : OnePieceLabels::language($card->getLanguage());
    }
}
