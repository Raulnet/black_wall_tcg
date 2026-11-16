<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompilerReport;
use App\Plugin\OnePieceCardGame\Ast\Report\GapsReport;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportRenderer;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console onepiece:ast:report-gaps` (one-piece E4/4.2) — see {@see GapsReport} for its categories and what
 * it cannot see, {@see AbstractOnePieceAstReportCommand} for its options. `make onepiece-ast-report` plays the three
 * reports.
 */
#[AsCommand(
    name: GapsReport::COMMAND,
    description: 'Lists what the One Piece compiler lost or set aside (refused, dangling, parentheses), per Set',
)]
final class OnePieceAstReportGapsCommand extends AbstractOnePieceAstReportCommand
{
    public function __construct(
        string $projectDir,
        CardSetIndex $sets,
        ReportRenderer $renderer,
        private readonly GapsReport $builder,
    ) {
        parent::__construct($projectDir, $sets, $renderer);
    }

    protected function report(ArtifactShelf $shelf, ReportScope $scope): CompilerReport
    {
        return $this->builder->build($shelf, $scope);
    }
}
