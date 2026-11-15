<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * What {@see OnePieceCardImageDownloader::download()} did with one card's image (one-piece E1/2.3).
 *
 * Four answers and not two, because the caller's report counts them apart (fiche 2.3 : « le nombre d'images
 * téléchargées, sautées et en échec est rendu au rapport de l'appelant ») and because a REFUSAL is not a
 * failure: a refused input never reached the network, a failed one did and the source answered badly.
 */
enum OnePieceImageDownloadStatus: string
{
    /** The file was fetched and written to the mirror. */
    case Downloaded = 'downloaded';

    /** The file was already in the mirror and `force` was not asked: nothing was requested. */
    case Skipped = 'skipped';

    /** The source answered, or the transfer broke, and nothing was written: the card keeps its remote URL. */
    case Failed = 'failed';

    /** The card number or the URL was not one this service accepts: no request was made. */
    case Refused = 'refused';
}
