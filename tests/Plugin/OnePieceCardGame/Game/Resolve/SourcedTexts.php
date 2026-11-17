<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;

/**
 * The real artefacts, with the SOURCE of a `reveal` that follows a `look_at` written in: its selector gets
 * `refersTo` → the target of that `look_at`. No artefact of the decks writes it yet (`decks.md`, question 2 for the
 * AST: the cause `ast` « source d'un `reveal` après un `look_at` »), so a test of the SEARCH keeps the card's real
 * window, look, filters, `add` and `place` / `trash`, and gives the reveal the one field the compiler does not write.
 * Nothing else changes; every other card reads its artefact as it is.
 */
final readonly class SourcedTexts implements CompiledTexts
{
    /** @param list<string> $numbers the cards whose reveals get their source */
    public function __construct(private array $numbers, private CompiledTexts $texts = new ArtefactFiles())
    {
    }

    public function windows(string $number): array
    {
        return $this->texts->windows($number);
    }

    public function effects(string $number): array
    {
        $effects = $this->texts->effects($number);
        if (!in_array($number, $this->numbers, true)) {
            return $effects;
        }

        return array_map(static function (CompiledEffect $effect): CompiledEffect {
            $data = $effect->node->data;
            $looked = null;
            foreach ($data['instructions'] ?? [] as $index => $instruction) {
                if ('look_at' === ($instruction['verb'] ?? null)) {
                    $looked = $instruction['target']['id'];
                }
                if ('reveal' === ($instruction['verb'] ?? null) && null !== $looked) {
                    $data['instructions'][$index]['target']['refersTo'] = $looked;
                }
            }

            return new CompiledEffect($effect->number, $effect->section, new Node($data));
        }, $effects);
    }
}
