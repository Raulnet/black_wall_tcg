<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use App\Core\Simulation\CampaignProgress;
use App\Core\Simulation\PlayedCampaign;
use Symfony\Component\Console\Helper\Helper;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * The progress bar of a campaign, **under `-v` only**: without it the engine is asked for no progress and counts none.
 *
 * It opens at the first word of the engine, which says how many games there are. Written to a file, it is a plain line
 * every tenth of the campaign, and every minute when a tenth takes longer, never a control character. It
 * goes to the error output: the results, on the other one, are the same with or without it.
 */
final class CampaignProgressBar
{
    /** One second between two words of the engine. */
    private const int EVERY = 1;

    private const int FILE_LINE_EVERY = 60;

    private const string FORMAT = ' %current%/%max% parties [%bar%] %percent:3s%% %elapsed% écoulé, reste %left%';

    private ?ProgressBar $bar = null;

    private readonly SymfonyStyle $io;

    public function __construct(SymfonyStyle $io)
    {
        $this->io = $io->getErrorStyle();
    }

    /** @param \Closure(?CampaignProgress): PlayedCampaign $play */
    public function during(\Closure $play): PlayedCampaign
    {
        if (!$this->io->isVerbose()) {
            return $play(null);
        }
        try {
            $played = $play(new CampaignProgress(self::EVERY, $this->show(...)));
            $this->bar?->finish();

            return $played;
        } finally {
            if (null !== $this->bar) {
                $this->io->newLine(2);
                $this->bar = null;
            }
        }
    }

    private function show(int $done, int $total): void
    {
        if (null === $this->bar) {
            $this->bar = $this->io->createProgressBar($total);
            $this->bar->setFormat(self::FORMAT);
            // Symfony estimates nothing left as long as nothing is done.
            $this->bar->setPlaceholderFormatter('left', static fn (ProgressBar $bar): string => match (true) {
                0 === $bar->getProgress() => 'inconnu',
                $bar->getRemaining() < 1 => '< 1 s',
                default => Helper::formatTime($bar->getRemaining(), 2),
            });
            $this->io->isDecorated() || $this->bar->maxSecondsBetweenRedraws(self::FILE_LINE_EVERY);
            $this->bar->start();
        }
        $this->bar->setProgress($done);
        // The count may stand still for a while: the clock does not.
        $this->io->isDecorated() && $this->bar->display();
    }
}
