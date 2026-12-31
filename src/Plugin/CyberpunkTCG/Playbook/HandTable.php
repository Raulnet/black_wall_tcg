<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook;

use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The opening hands of one position as a person first reads them (cyberpunk E18/3.2,
 * `document/playbook/README.md#lire`): its cards from the heaviest to the lightest, each with its sample. It computes no weight and judges no card.
 */
final class HandTable
{
    public const array HEADERS = [
        'Carte', 'Exemplaires', 'Poids', 'Mains', 'Parties', 'Victoires', 'Plans', 'Autre play', 'Sell Tag',
    ];

    /**
     * @param array<string, mixed>       $answer that of a position, in `hands`, weighed
     * @param list<array<string, mixed>> $main   `hands.cards`
     *
     * @return list<list<string>> the rows of {@see HEADERS}; a card without a weight comes last
     */
    public static function of(array $answer, array $main): array
    {
        $printed = array_column($main, null, 'card');

        return array_map(static fn (array $card): array => [
            $card['card'],
            (string) $printed[$card['card']]['copies'],
            Markdown::number($card['weight'], DeckDraws::VALUE),
            (string) $card['hands'],
            (string) $card['games'],
            (string) $card['wins'],
            (string) \count($card['plans']),
            $card['otherPlay'] ? 'oui' : 'non',
            $printed[$card['card']]['sellTag'] ? 'oui' : 'non',
        ], self::ranked($answer));
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return list<array<string, mixed>> its cards, the heaviest first, then in their order
     */
    public static function ranked(array $answer): array
    {
        $cards = $answer['cards'];
        usort($cards, static fn (array $one, array $other): int
            => ($other['weight'] ?? -\INF) <=> ($one['weight'] ?? -\INF));

        return $cards;
    }

    /**
     * @param array<string, mixed> $answer
     *
     * @return list<string> the cards that no kept hand held, or that all of them did
     */
    public static function unweighed(array $answer): array
    {
        return array_keys(array_column($answer['cards'], 'weight', 'card'), null, true);
    }

    /**
     * What a redraw is worth, or which cards leave it without a value.
     *
     * @param array<string, mixed> $answer
     */
    public static function redraw(array $answer): string
    {
        return null === $answer['redraw']
            ? 'Une repioche n\'a pas de valeur, faute de poids pour '.implode(', ', self::unweighed($answer))
            : 'Une repioche vaut '.Markdown::number($answer['redraw'], DeckDraws::VALUE);
    }

    /**
     * The ultimate hand of the first plan, as one line; `null` when no plan is written there.
     *
     * @param array<string, mixed> $answer
     */
    public static function ultimate(array $answer): ?string
    {
        $first = $answer['ultimate'][0] ?? null;

        return match (true) {
            null === $first => null,
            null === $first['cards'] => 'inconnue, une de ses pièces n\'a pas de poids',
            [] === $first['cards'] => 'vide, toutes ses pièces sont des Legends',
            default => \sprintf(
                '%s (%s %%)',
                implode(' + ', $first['cards']),
                Markdown::number(100 * $first['chance']),
            ),
        };
    }
}
