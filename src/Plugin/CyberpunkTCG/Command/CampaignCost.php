<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Command;

use Symfony\Component\Console\Helper\Helper;

/**
 * What a campaign took, as its command prints it (cyberpunk E17/2.7, ADR 0934): the memory of the engine and of this
 * PHP process, each at its highest, and the time waited. What each number counts is
 * `document/engine/campaign.md#memoire`.
 *
 * In Mio, the unit of `docker stats`, so that the two compare as they are read.
 */
final class CampaignCost
{
    /**
     * @param int|null $engine in bytes; `null`, the engine did not say it
     * @param int      $php    in bytes
     *
     * @return list<string>
     */
    public static function lines(?int $engine, int $php, float $seconds): array
    {
        return [
            sprintf(
                'Mémoire au plus haut : moteur %s, PHP %s',
                null === $engine ? 'non mesurée' : self::mebibytes($engine),
                self::mebibytes($php),
            ),
            'Durée : ' . ($seconds < 1 ? '< 1 s' : Helper::formatTime(round($seconds), 2)),
        ];
    }

    private static function mebibytes(int $bytes): string
    {
        return number_format($bytes / 1024 ** 2, 1, ',', '') . ' Mio';
    }
}
