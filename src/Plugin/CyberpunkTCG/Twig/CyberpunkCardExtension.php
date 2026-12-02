<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Twig;

use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use App\Plugin\CyberpunkTCG\Service\CyberpunkKeywordMarkup;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the card sheet of Cyberpunk TCG (`templates/card/cyberpunk_tcg/detail.html.twig`) needs and the row does not
 * carry: the printings of the same card, the name of a printing's language (cyberpunk E1/1.2), and the card's text
 * with its keywords drawn as glyphs (cyberpunk E1/1.4, {@see CyberpunkKeywordMarkup} — the one escaping boundary of
 * that text, hence `is_safe`).
 *
 * The Core's card controller hands the template one `Card` and nothing else; the variants are read here, in the
 * plugin, the way One Piece reads its keywords (`OnePieceCardExtension`) — the Core is not changed for them.
 *
 * A printing is a row of the same game with the same `sourceCardId` (ADR 0502, ADR 0509), and a variant is a printing
 * other than the one shown: the default printing first, then English before French, then by Set and collection
 * number — an order that does not depend on the database's ids, and one comparator for both lists.
 */
final class CyberpunkCardExtension extends AbstractExtension
{
    private const LANGUAGES = ['en' => 'Anglais', 'fr' => 'Français'];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CyberpunkKeywordMarkup $markup,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cyberpunk_variants', $this->variants(...)),
            new TwigFunction('cyberpunk_language', $this->language(...)),
            new TwigFunction('cyberpunk_printings', $this->printings(...)),
            new TwigFunction('cyberpunk_rules_markup', $this->markup->markup(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * Every printing of the card, this one included, in the order the class docblock gives; the card alone when it
     * has no source card to group by.
     *
     * @return list<CardCyberpunk>
     */
    public function printings(CardCyberpunk $card): array
    {
        if ($card->getSourceCardId() === null || $card->getGame() === null) {
            return [$card];
        }
        $printings = $this->entityManager->getRepository(CardCyberpunk::class)->findBy([
            'game' => $card->getGame(),
            'sourceCardId' => $card->getSourceCardId(),
        ]);
        usort($printings, static fn (CardCyberpunk $a, CardCyberpunk $b): int => self::rank($a) <=> self::rank($b));

        return $printings;
    }

    /**
     * Every printing of the card but this one, in the same order.
     *
     * @return list<CardCyberpunk>
     */
    public function variants(CardCyberpunk $card): array
    {
        return array_values(array_filter(
            $this->printings($card),
            static fn (CardCyberpunk $printing): bool => $printing->getPrintingId() !== $card->getPrintingId(),
        ));
    }

    /** The French name of a printing's language; the code itself for a language the corpus does not serve. */
    public function language(?string $code): string
    {
        return self::LANGUAGES[$code ?? ''] ?? (string) $code;
    }

    /**
     * The sort key of a printing: default first, then language, Set, collection number.
     *
     * @return array{bool, int|string|false, string, string, string}
     */
    private static function rank(CardCyberpunk $printing): array
    {
        return [
            !$printing->isDefaultPrinting(),
            array_search($printing->getLanguage(), array_keys(self::LANGUAGES), true),
            (string) $printing->getCardSet()?->getName(),
            (string) $printing->getCollectorNumber(),
            (string) $printing->getPrintingId(),
        ];
    }
}
