<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * <a id="les-options"></a>
 * `awaiting.options` — what each option of a `choose_option` request says — cyberpunk E9/5.35, line 6.8 of the board
 * kit: the offers designate an option by its printed index (`o0`, `o1`…, `Designation::option()`) or a card type by
 * its name (`unit`), and nothing served said what that option does.
 *
 * Served beside the request, to both seats as `awaiting` is (the text of the card whose effect asks is already its
 * `effect.text`), each `{option, text}` in the order the engine offers them: for a choice (« Choose one effect »), the
 * English of the option as its CardAst carries it (`options[].text`, the printed text between two `//`); for « choose
 * a card type », the type as printed (`Unit`). Read from the stored state and the CardAst on every read, never stored;
 * every other request is served unchanged. No class of an engine is read (E12/4.3).
 */
final class CyberpunkOptionTexts
{
    /** The request whose options are said, and the kind of a node that prints them: any other lists the card types. */
    private const string ASKED = 'choose_option';
    private const string CHOICE = 'choice';

    /** The four card types (4.1), as printed, in the order the engine offers them. */
    private const array TYPES = ['Legend', 'Unit', 'Gear', 'Program'];

    /**
     * @param array<string, mixed>|null $awaiting the request open, as the seat is served it
     *
     * @return array<string, mixed>|null
     */
    public static function of(?array $awaiting, CyberpunkStatePayload $state, CyberpunkPrintedCards $cards): ?array
    {
        return self::ASKED !== ($awaiting['kind'] ?? null)
            ? $awaiting
            : [...$awaiting, 'options' => self::resolving($state, $cards)];
    }

    /** @return list<array{option: string, text: string|null}> the options of the effect resolving, in their order */
    public static function resolving(CyberpunkStatePayload $state, CyberpunkPrintedCards $cards): array
    {
        $resolving = $state->payload['effects']['resolving'] ?? null;

        return null === $resolving ? [] : self::at(
            $resolving['effect']['source']['card'],
            $resolving['effect']['line'],
            $resolving['next'],
            $cards,
        );
    }

    /**
     * The options of the node at `$at` of the line `$line` of `$card`: what a state or a stored line names of the
     * effect asking.
     *
     * @return list<array{option: string, text: string|null}>
     */
    public static function at(string $card, int $line, string $at, CyberpunkPrintedCards $cards): array
    {
        $ability = $cards->line($card, $line)['ability'] ?? null;

        return null === $ability ? [] : self::options(self::node($ability, $at));
    }

    /** The card type an option names by its name (`unit`), as printed. */
    public static function typeOf(string $piece): ?string
    {
        foreach (self::TYPES as $type) {
            if (strtolower($type) === $piece) {
                return $type;
            }
        }

        return null;
    }

    /**
     * The node of the ability at a place, `effects.0.options.1.effects.0`, as the CardAst and the state write it; a
     * place that names none throws: the two disagree.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>
     */
    private static function node(array $ability, string $at): array
    {
        $node = $ability;
        foreach (explode('.', $at) as $key) {
            $node = \is_array($node) ? ($node[$key] ?? null) : null;
        }

        return \is_array($node)
            ? $node
            : throw new \LogicException(sprintf('The place "%s" names no node of the ability.', $at));
    }

    /**
     * @param array<string, mixed> $node
     *
     * @return list<array{option: string, text: string|null}>
     */
    private static function options(array $node): array
    {
        if (self::CHOICE !== $node['kind']) {
            return array_map(
                static fn (string $type): array => ['option' => strtolower($type), 'text' => $type],
                self::TYPES,
            );
        }
        $options = [];
        foreach (array_values($node['options'] ?? []) as $index => $option) {
            $options[] = ['option' => 'o' . $index, 'text' => $option['text'] ?? null];
        }

        return $options;
    }
}
