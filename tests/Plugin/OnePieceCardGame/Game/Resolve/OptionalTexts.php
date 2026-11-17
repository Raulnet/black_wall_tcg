<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;

/**
 * The real artefacts, with ONE instruction of one card read as « You may … » (`optional: true`): no `[On Play]` the
 * engine executes today prints a « vous pouvez » on an instruction, so the test of 8.1.2 marks one — on a real
 * artefact, everything else as the compiler wrote it.
 */
final readonly class OptionalTexts implements CompiledTexts
{
    public function __construct(
        private string $number,
        private string $instruction,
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

        return array_map(function (CompiledEffect $effect): CompiledEffect {
            $data = $effect->node->data;
            foreach ($data['instructions'] ?? [] as $index => $instruction) {
                if (is_array($instruction) && $this->instruction === ($instruction['id'] ?? null)) {
                    $data['instructions'][$index]['optional'] = true;
                }
            }

            return new CompiledEffect($effect->number, $effect->section, new Node($data));
        }, $effects);
    }
}
