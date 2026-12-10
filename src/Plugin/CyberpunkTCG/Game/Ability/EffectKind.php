<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * What a node of `effects` is (CardAst `Node`) — cyberpunk E8/1.6: an instruction (a verb of the vocabulary, 10.2), a
 * choice (« Choose one effect », 10.31), a trigger an effect creates (`delayed`), or a node the compiler did not read.
 */
enum EffectKind: string
{
    case Instruction = 'instruction';
    case Choice = 'choice';
    case Delayed = 'delayed';
    case Unparsed = 'unparsed';
}
