<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Card;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * One effect of a card as its CardAst artefact writes it (`Effect`, `document/ast/schema.md`): the card number, its
 * section (`text`, or `trigger` for the `[Trigger]`, 10.1.5) and the node itself, read through `Node`.
 *
 * Its identifier (`t1`, `g0`) is the artefact's: the executor names an effect by it, in a skip and in the state of a
 * resolution, never by a position of its own.
 */
#[Draft]
final readonly class CompiledEffect
{
    public const string TEXT = 'text';
    public const string TRIGGER = 'trigger';

    public function __construct(
        public string $number,
        public string $section,
        public Node $node,
    ) {
    }

    public function id(): string
    {
        return $this->node->id() ?? throw new \UnexpectedValueException(sprintf(
            'An effect of the %s artefact has no id.',
            $this->number,
        ));
    }

    /** @return list<string> the window keywords (`on_play`, `main`…), in the artefact's order */
    public function windows(): array
    {
        $windows = [];
        foreach ($this->node->nodes('windows') as $window) {
            $keyword = $window->string('keyword');
            if (null !== $keyword) {
                $windows[] = $keyword;
            }
        }

        return $windows;
    }

    public function opensOn(string $window): bool
    {
        return in_array($window, $this->windows(), true);
    }

    /** @return list<Node> the instructions, in printed order (2.8.3) */
    public function instructions(): array
    {
        return $this->node->nodes('instructions');
    }
}
