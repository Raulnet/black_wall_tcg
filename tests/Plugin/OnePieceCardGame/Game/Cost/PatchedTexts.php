<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Cost;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;

/**
 * The real artefacts, with the INSTRUCTIONS of one effect of one card replaced by `draw 1`: several cost forms the
 * decks print sit on effects whose other instructions the engine does not execute yet (`ko`, `play`, `rest`), so a
 * test of the COST keeps the card's real cost node, window and restrictions, and gives it an instruction the engine
 * knows. With `$alone`, the effect is marked read (`resolved: true`) and the card's other effects are left out — a
 * card on the field whose own text the compiler did not read keeps every effect of its seat from executing
 * (`Resolve/Interference`).
 */
final readonly class PatchedTexts implements CompiledTexts
{
    public function __construct(
        private string $number,
        private string $effect,
        private bool $alone = false,
        private CompiledTexts $texts = new ArtefactFiles(),
    ) {
    }

    public function windows(string $number): array
    {
        return $this->texts->windows($number);
    }

    public function effects(string $number): array
    {
        $effects = $this->texts->effects($number);
        if ($number !== $this->number) {
            return $effects;
        }

        if ($this->alone) {
            $effects = array_values(array_filter(
                $effects,
                fn (CompiledEffect $effect): bool => $effect->id() === $this->effect,
            ));
        }

        return array_map(function (CompiledEffect $effect): CompiledEffect {
            if ($effect->id() !== $this->effect) {
                return $effect;
            }
            $data = $effect->node->data;
            $data['instructions'] = [self::drawOne($this->effect . '.i0')];
            if ($this->alone) {
                $data['resolved'] = true;
            }

            return new CompiledEffect($effect->number, $effect->section, new Node($data));
        }, $effects);
    }

    /** @return array<string, mixed> « Draw 1 card. », as the compiler writes it */
    private static function drawOne(string $id): array
    {
        return ['id' => $id, 'source' => ['text' => 'Draw 1 card', 'start' => 0, 'end' => 11], 'resolved' => true,
            'link' => null, 'optional' => false, 'verb' => 'draw', 'target' => ['id' => $id . '.target',
                'resolved' => true, 'quantity' => ['quantity' => 'exactly_n', 'value' => 1], 'categories' => ['card']]];
    }
}
