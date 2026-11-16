<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Guard;

/**
 * **What a guard compared the tracked file to, and how to regenerate it** (one-piece E4/4.3.2): the artifacts on disk
 * (the fast guards of the working loop) or the corpus recompiled in a temporary directory (the guard that holds before
 * a merge) — the two differ only in what their messages say.
 */
enum GuardSource: string
{
    case Disk = 'disk';
    case Recompiled = 'recompiled';

    /** « correspond aux artefacts » / « correspond au corpus recompilé » */
    public function against(): string
    {
        return $this === self::Disk ? 'aux artefacts' : 'au corpus recompilé';
    }

    /** The commands that rewrite the tracked file from what this source read. */
    public function regenerate(string $target): string
    {
        return $this === self::Disk ? "make {$target}" : "make onepiece-ast-generate, puis make {$target}";
    }
}
