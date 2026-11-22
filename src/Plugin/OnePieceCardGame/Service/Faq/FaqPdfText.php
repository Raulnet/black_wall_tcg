<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

use Symfony\Component\Process\Exception\ExceptionInterface;
use Symfony\Component\Process\Process;

/**
 * **The `pdftotext -bbox-layout` XHTML of a FAQ PDF** (one-piece E4/5.4): the words with their boxes, which
 * {@see OnePieceFaqTableReader} reads. `pdftotext` is poppler's, installed in the PHP image (`poppler-utils` in the
 * `Dockerfile`); its absence is said, never taken for an empty PDF.
 */
class FaqPdfText
{
    private const TIMEOUT = 60;

    public function of(string $file): string
    {
        $process = new Process(['pdftotext', '-bbox-layout', '-enc', 'UTF-8', $file, '-']);
        $process->setTimeout(self::TIMEOUT);
        try {
            $process->run();
        } catch (ExceptionInterface $exception) {
            throw new FaqUnavailable($file, 'pdftotext : ' . $exception->getMessage());
        }
        if (!$process->isSuccessful()) {
            throw new FaqUnavailable($file, \sprintf(
                'pdftotext a échoué (%s) — poppler-utils est-il dans l\'image ? %s',
                (string) $process->getExitCode(),
                trim($process->getErrorOutput()),
            ));
        }

        return $process->getOutput();
    }
}
