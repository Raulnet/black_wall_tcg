<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The outcome of one image download (one-piece E1/2.3).
 *
 * `publicPath` is the web path `Card::$imgUrl` will carry (`/images/game/one_piece/cards/OP16-001.webp`), set only
 * when the mirror HOLDS the file — downloaded or skipped. On a failure or a refusal it is null and `reason` says
 * why, so the caller keeps the remote URL: an import never stops for an image.
 */
final readonly class OnePieceImageDownload
{
    private function __construct(
        public OnePieceImageDownloadStatus $status,
        public ?string $publicPath,
        public ?string $reason,
    ) {
    }

    public static function downloaded(string $publicPath): self
    {
        return new self(OnePieceImageDownloadStatus::Downloaded, $publicPath, null);
    }

    public static function skipped(string $publicPath): self
    {
        return new self(OnePieceImageDownloadStatus::Skipped, $publicPath, null);
    }

    public static function failed(string $reason): self
    {
        return new self(OnePieceImageDownloadStatus::Failed, null, $reason);
    }

    public static function refused(string $reason): self
    {
        return new self(OnePieceImageDownloadStatus::Refused, null, $reason);
    }

    /** True when the mirror holds the image, so `publicPath` can replace the remote URL. */
    public function isLocal(): bool
    {
        return $this->publicPath !== null;
    }
}
