<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG;

/**
 * **Cyberpunk TCG's row in the `game` table** — its slug and its name, written once for the plugin (cyberpunk E1/1.1):
 * the rules import, the game creation and the cards import read them here, so the command that finds the row and the
 * one that creates it can never disagree on which row it is.
 */
final class CyberpunkGame
{
    public const SLUG = 'cyberpunk_tcg';

    public const NAME = 'Cyberpunk TCG';

    /** Where a printing's image is mirrored, under `public/` (gitignored: `/public/images/game/*\/cards/`). */
    public const IMAGE_PATH = '/images/game/cyberpunk_tcg/cards';

    /** The tracked corpus, relative to the project directory. */
    public const CORPUS_PATH = 'src/Plugin/CyberpunkTCG/Cards/cards.json';
}
