<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\CardImport;

/**
 * The whole document is refused by {@see OnePieceCardImporter} BEFORE anything is written (one-piece E1/3.1): a schema
 * version it does not read, a `sets` or `cards` that is not a list of objects, a Set listed twice, or an option that
 * names nothing in the corpus (`--set`, `--card`). Never read « au mieux »: the message names what was expected.
 */
final class OnePieceCardImporterRefusedDocument extends \RuntimeException
{
}
