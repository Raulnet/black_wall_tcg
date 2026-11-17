<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Card\Node;

/**
 * The real artefacts, with the CATEGORY of one effect of one card taken out (`category: null`, `resolved: false`):
 * since E4/5.1.2 no card of the decks has an effect in play whose category the compiler does not read (`OP12-081`
 * `t1`, « This effect can be activated when … », is automatic), so the gap `Resolve/Interference` names for such an
 * effect is proved on an artefact that loses it. Nothing else changes.
 */
final readonly class UncategorisedTexts implements CompiledTexts
{
    public function __construct(
        private string $number,
        private string $effect,
        private CompiledTexts $texts = new ArtefactFiles(),
    ) {
    }

    public function windows(string $number): array
    {
        return $this->texts->windows($number);
    }

    public function effects(string $number): array
    {
        return array_map(function (CompiledEffect $effect): CompiledEffect {
            if ($effect->number !== $this->number || $effect->id() !== $this->effect) {
                return $effect;
            }
            $data = $effect->node->data;
            $data['category'] = null;
            $data['resolved'] = false;

            return new CompiledEffect($effect->number, $effect->section, new Node($data));
        }, $this->texts->effects($number));
    }
}
