<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Ledger;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The numbers that have a golden test** (one-piece E4/4.3.1): one `{Set}/{number}.json` under the golden fixtures,
 * read from the directory itself. A tracked list beside it would be a second copy of the same fact, free to drift from
 * the tests that actually run; the directory is what `WitnessSetGoldenTest` compares, so it is what the ledger says.
 *
 * A missing directory is refused, never read as « no golden test »: the column would turn false for every card.
 */
final class GoldenCards
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/tests/Plugin/OnePieceCardGame/Fixtures/CardAst/golden')]
        private readonly string $directory,
    ) {
    }

    /**
     * @return array<string, true> number => true
     *
     * @throws \InvalidArgumentException when the directory does not exist
     */
    public function numbers(): array
    {
        if (!is_dir($this->directory)) {
            throw new \InvalidArgumentException("Aucun dossier de tests d'or ({$this->directory}) : la colonne `golden`"
                . ' ne peut pas être lue.');
        }
        $numbers = [];
        foreach (glob($this->directory . '/*/*.json') ?: [] as $file) {
            $numbers[basename($file, '.json')] = true;
        }

        return $numbers;
    }
}
