<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * The tracked corpus `Cards/cards.json` → the cards the compiler reads (cyberpunk E2/2.1): one {@see AstCard} per
 * entry of `cards`, in the order of the file, with the Set codes of its printings (`printings[].set.code`). No
 * database, no network; a file that is not that corpus fails rather than compiling nothing.
 */
final class CyberpunkAstCorpus
{
    /** @return list<AstCard> */
    public function read(string $path): array
    {
        if (!is_file($path)) {
            throw new \RuntimeException(\sprintf('Corpus introuvable : %s', $path));
        }
        $corpus = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);
        if (!\is_array($corpus) || !\is_array($corpus['cards'] ?? null)) {
            throw new \RuntimeException(\sprintf('%s ne porte pas de liste `cards`.', $path));
        }
        $cards = [];
        foreach ($corpus['cards'] as $card) {
            if (!\is_array($card) || !\is_string($card['slug'] ?? null)) {
                throw new \RuntimeException(\sprintf('%s : une carte sans `slug`.', $path));
            }
            $cards[] = self::card($card);
        }

        return $cards;
    }

    /**
     * One entry of the corpus → the card the compiler reads. Public for the import, which compiles the corpus it is
     * given to write each card's facets (cyberpunk E2/5.1): the same card, so the same artifact.
     *
     * @param array<mixed> $card an entry of `cards`
     */
    public static function card(array $card): AstCard
    {
        $slug = \is_string($card['slug'] ?? null) ? $card['slug'] : '?';
        $text = $card['official_rules_text_en'] ?? null;

        return new AstCard(
            $slug,
            \is_string($card['print_number'] ?? null) ? $card['print_number'] : '?',
            \is_string($card['name'] ?? null) ? $card['name'] : $slug,
            \is_string($card['card_type'] ?? null) ? $card['card_type'] : '?',
            self::sets($card['printings'] ?? null),
            \is_string($text) ? $text : null,
        );
    }

    /** @return list<string> */
    private static function sets(mixed $printings): array
    {
        $sets = [];
        foreach (\is_array($printings) ? $printings : [] as $printing) {
            $set = \is_array($printing) ? ($printing['set'] ?? null) : null;
            $code = \is_array($set) ? ($set['code'] ?? null) : null;
            if (\is_string($code)) {
                $sets[$code] = true;
            }
        }
        $sets = array_keys($sets);
        sort($sets);

        return $sets;
    }
}
