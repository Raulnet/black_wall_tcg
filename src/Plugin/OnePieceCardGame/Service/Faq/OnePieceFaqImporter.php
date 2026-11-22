<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\Faq;

/**
 * **One FAQ PDF, from its URL to its entries, without keeping it** (one-piece E4/5.4, Raulnet 2026-11-22: « On ne
 * sauvegarde pas les PDF uniquement le parsing »): the PDF is downloaded into a temporary file, read by `pdftotext`,
 * and the file is deleted whatever happens — a transfer cut, an unreadable table. Only the entries leave this class.
 */
final readonly class OnePieceFaqImporter
{
    public function __construct(
        private OnePieceFaqClient $client,
        private FaqPdfText $pdfText,
        private OnePieceFaqTableReader $reader,
    ) {
    }

    /**
     * @return array{kind: string, entries: list<FaqEntry>, emptyRows: list<array<string, string|int>>}
     */
    public function import(FaqDocument $document): array
    {
        $file = tempnam(sys_get_temp_dir(), 'onepiece-faq-');
        if ($file === false) {
            throw new \RuntimeException('Impossible de créer un fichier temporaire.');
        }
        try {
            $this->client->download($document->url, $file);
            $xhtml = $this->pdfText->of($file);
        } finally {
            @unlink($file);
        }

        return $this->reader->read($xhtml, $document->name . '.pdf');
    }
}
