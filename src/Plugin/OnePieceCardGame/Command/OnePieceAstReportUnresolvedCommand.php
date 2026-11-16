<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompilerReport;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportRenderer;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;
use App\Plugin\OnePieceCardGame\Ast\Report\UnresolvedReport;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console onepiece:ast:report-unresolved` (one-piece E4/4.2) — see {@see UnresolvedReport} for what it counts
 * and what it cannot see, {@see AbstractOnePieceAstReportCommand} for its options. `make onepiece-ast-report` plays
 * the three reports.
 */
#[AsCommand(
    name: UnresolvedReport::COMMAND,
    description: 'Lists the One Piece CardAst nodes that could not be built (resolved: false), per Set',
)]
final class OnePieceAstReportUnresolvedCommand extends AbstractOnePieceAstReportCommand
{
    public function __construct(
        string $projectDir,
        CardSetIndex $sets,
        ReportRenderer $renderer,
        private readonly UnresolvedReport $builder,
    ) {
        parent::__construct($projectDir, $sets, $renderer);
    }

    protected function report(ArtifactShelf $shelf, ReportScope $scope): CompilerReport
    {
        return $this->builder->build($shelf, $scope);
    }
}
