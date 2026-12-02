<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Twig;

use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * What the card sheet of Cyberpunk TCG (`templates/card/cyberpunk_tcg/detail.html.twig`) needs and the row does not
 * carry: the OTHER printings of the same card, and the name of a printing's language (cyberpunk E1/1.2).
 *
 * The Core's card controller hands the template one `Card` and nothing else; the variants are read here, in the
 * plugin, the way One Piece reads its keywords (`OnePieceCardExtension`) — the Core is not changed for them.
 *
 * A variant is another row of the same game with the same `sourceCardId` (ADR 0502, ADR 0509): the default printing
 * first, then English before French, then by Set and collection number — an order that does not depend on the
 * database's ids.
 */
final class CyberpunkCardExtension extends AbstractExtension
{
    private const LANGUAGES = ['en' => 'Anglais', 'fr' => 'Français'];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cyberpunk_variants', $this->variants(...)),
            new TwigFunction('cyberpunk_language', $this->language(...)),
        ];
    }

    /**
     * Every printing of the card but this one, in the order the class docblock gives.
     *
     * @return list<CardCyberpunk>
     */
    public function variants(CardCyberpunk $card): array
    {
        if ($card->getSourceCardId() === null || $card->getGame() === null) {
            return [];
        }
        $printings = $this->entityManager->getRepository(CardCyberpunk::class)->findBy([
            'game' => $card->getGame(),
            'sourceCardId' => $card->getSourceCardId(),
        ]);
        $variants = array_values(array_filter(
            $printings,
            static fn (CardCyberpunk $printing): bool => $printing->getPrintingId() !== $card->getPrintingId(),
        ));
        usort($variants, static fn (CardCyberpunk $a, CardCyberpunk $b): int => [
            $b->isDefaultPrinting(),
            array_search($a->getLanguage(), array_keys(self::LANGUAGES), true),
            (string) $a->getCardSet()?->getName(),
            (string) $a->getCollectorNumber(),
            (string) $a->getPrintingId(),
        ] <=> [
            $a->isDefaultPrinting(),
            array_search($b->getLanguage(), array_keys(self::LANGUAGES), true),
            (string) $b->getCardSet()?->getName(),
            (string) $b->getCollectorNumber(),
            (string) $b->getPrintingId(),
        ]);

        return $variants;
    }

    /** The French name of a printing's language; the code itself for a language the corpus does not serve. */
    public function language(?string $code): string
    {
        return self::LANGUAGES[$code ?? ''] ?? (string) $code;
    }
}
