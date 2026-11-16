<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Command;

use App\Plugin\OnePieceCardGame\Ast\Generation\CardSetIndex;
use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;
use App\Plugin\OnePieceCardGame\Ast\Report\CompilerReport;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportRenderer;
use App\Plugin\OnePieceCardGame\Ast\Report\ReportScope;
use App\Plugin\OnePieceCardGame\Ast\Report\UnparsedReport;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * `php bin/console onepiece:ast:report-unparsed` (one-piece E4/4.2) — see {@see UnparsedReport} for what it counts
 * and what it cannot see, {@see AbstractOnePieceAstReportCommand} for its options. `make onepiece-ast-report` plays
 * the three reports.
 */
#[AsCommand(
    name: UnparsedReport::COMMAND,
    description: 'Lists the text One Piece CardAst nodes were built without reading (_unparsed), per Set',
)]
final class OnePieceAstReportUnparsedCommand extends AbstractOnePieceAstReportCommand
{
    public function __construct(
        string $projectDir,
        CardSetIndex $sets,
        ReportRenderer $renderer,
        private readonly UnparsedReport $builder,
    ) {
        parent::__construct($projectDir, $sets, $renderer);
    }

    protected function report(ArtifactShelf $shelf, ReportScope $scope): CompilerReport
    {
        return $this->builder->build($shelf, $scope);
    }
}
