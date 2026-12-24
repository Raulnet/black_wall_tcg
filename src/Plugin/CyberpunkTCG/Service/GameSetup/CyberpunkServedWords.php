<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

/**
 * The words the sentence of a journal line says for each `piece` the Rust engine returns
 * ([the pieces](../../document/engine/http.md#journal-pieces)) — cyberpunk E12/4.2, what
 * [`CyberpunkJournalSight::words()`](CyberpunkJournalSight.php#une-ligne) reads in two states of the PHP engine. No state
 * is opened: `hidden`, `card`, `seat`, `zone` and `die` say it all, but for the text of an option, which the stored line
 * names (`detail.effect`), its source hidden or not.
 */
final readonly class CyberpunkServedWords
{
    /** @param array<int, string> $seats the name of each seat */
    public function __construct(private CyberpunkCards $cards, private array $seats)
    {
    }

    /**
     * @param array<string, mixed>      $piece
     * @param array<string, mixed>|null $effect the request of the effect, as the line stored writes it
     */
    public function of(array $piece, ?array $effect): string
    {
        $id = (string) $piece['id'];
        if (null !== $piece['die']) {
            return CyberpunkPieceWords::die(
                $piece['die']['shape'],
                $piece['die']['value'],
                $this->seats[$piece['seat']] ?? '',
            );
        }
        if (1 === preg_match('/^s([01])-gig$/', $id, $match)) {
            return 'le ' . CyberpunkPieceWords::gigArea($this->seats[(int) $match[1]]);
        }
        $inEffect = 1 === preg_match('/^(?:n-?|[eolr])\d+$/', $id);
        if ($inEffect && \in_array($id[0], ['n', 'o', 'l'], true)) {
            return $this->named($id[0], (int) substr($id, 1), $piece, $effect);
        }
        if ($piece['hidden']) {
            $hidden = CyberpunkPieceWords::hiddenIn($piece['zone'], $this->seats[$piece['seat']]);

            return $inEffect ? $hidden : 'une ' . lcfirst($hidden);
        }

        return null !== $piece['card']
            ? $this->cards->corpus()->card($piece['card'])->name
            : CyberpunkOptionTexts::typeOf($id) ?? $id;
    }

    /**
     * A number, an option or a line.
     *
     * @param array<string, mixed>      $piece
     * @param array<string, mixed>|null $effect
     */
    private function named(string $letter, int $index, array $piece, ?array $effect): string
    {
        return match ($letter) {
            'n' => CyberpunkPieceWords::signed($index),
            'o' => $this->option($index, $effect) ?? CyberpunkPieceWords::option($index),
            default => match (true) {
                $piece['hidden'] => CyberpunkPieceWords::HIDDEN_LINE,
                null === $piece['card'] => $piece['id'],
                default => $this->cards->lineText($piece['card'], $index) ?? $piece['id'],
            },
        };
    }

    /** @param array<string, mixed>|null $effect */
    private function option(int $index, ?array $effect): ?string
    {
        return null === $effect ? null : CyberpunkOptionTexts::at(
            $effect['card'],
            $effect['line'],
            $effect['at'],
            $this->cards->abilities(),
        )[$index]['text'] ?? null;
    }
}
