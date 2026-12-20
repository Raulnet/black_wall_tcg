<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\CardImport;

use App\Core\Game\Entity\CardSet;
use App\Core\Game\Entity\Game;
use App\Plugin\CyberpunkTCG\Entity\CardCyberpunk;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The tracked corpus → the `card_set`, `card` and `card_cyberpunk` rows of Cyberpunk TCG (cyberpunk E1/1.1).
 *
 * **One row per printing, every printing kept** (ADR 0502), keyed by the printing's id (`CardCyberpunk::$printingId`,
 * which also names its image), attached to the printing's Set. `Card::$originId` is the printing's Set code and
 * collection number (ADR 0509, ADR 0510), unique in the game: it is written, never looked up. **Idempotent**: a second run compares every field and writes nothing. A row of this game the
 * corpus no longer carries is REPORTED, never deleted — a deck could point at it.
 *
 * **It writes a closed list of fields**: the name, the Set, the image path, the characteristics and — by
 * `CyberpunkCardClassifications`, in this game's own vocabulary (cyberpunk E1/1.3, ADR 0511, ADR 0512) — the links to
 * its type and its classifications; a link that changes reports the printing as updated with `classifications`.
 * The ban flag, the foil flag and the per-format legality tables are curated by hand and are never touched; the
 * source's `legalities` are a characteristic of the card (`CardCyberpunk::$legalities`, cyberpunk E4/3.1), derived and
 * rewritten like the cost. The image is the mirrored file when it is on disk, `null` otherwise: an import never
 * downloads, and a missing image never fails it. {@see attachImages()} points the rows at the images a mirror
 * brought AFTER the import — the cards first, then their images (ADR 0881).
 *
 * **The characteristics include the card's AST facets** (`astKeywords`, `astGenres`, `astVerbs` — cyberpunk E2/5.1),
 * compiled from the corpus being imported by `CyberpunkCardFacets`: compared and rewritten like any other field, so a
 * facet a card no longer carries goes at the next import.
 */
final readonly class CyberpunkCardImporter
{
    private const BATCH = 200;

    public function __construct(
        private EntityManagerInterface $entityManager,
        private CyberpunkCardImporterSets $sets,
        private CyberpunkCardImages $images,
        private CyberpunkCardClassifications $classifications,
        private CyberpunkCardFacets $facets,
    ) {
    }

    /**
     * @param array<string, mixed> $corpus
     * @param (callable(int): void)|null $onProgress called once per printing read, with their count, for the CLI
     */
    public function import(
        Game $game,
        array $corpus,
        bool $dryRun,
        ?callable $onProgress = null,
    ): CyberpunkCardImportReport {
        $report = new CyberpunkCardImportReport($dryRun);
        $rows = self::rows($corpus, $this->facets->of($corpus));
        $wanted = [];
        foreach ($rows as $row) {
            $wanted[$row->setCode] ??= $row->setName;
        }
        $synced = $this->sets->sync($game, $wanted, !$dryRun);
        $report->sets = [
            'created' => $synced['created'],
            'updated' => $synced['updated'],
            'unchanged' => $synced['unchanged'],
        ];
        $existing = $this->existing($game);
        $this->classifications->prime($game);
        $pending = 0;
        foreach ($rows as $row) {
            if ($this->write($game, $row, $existing[$row->printing] ?? null, $synced['sets'][$row->setCode], $report)
                && !$dryRun && ++$pending % self::BATCH === 0) {
                $this->entityManager->flush();
            }
            if ($onProgress !== null) {
                $onProgress(\count($rows));
            }
        }
        if (!$dryRun) {
            $this->entityManager->flush();
        }
        $report->classificationsCreated = $this->classifications->created;
        $report->absent = array_values(array_diff(array_map('strval', array_keys($existing)), array_keys($rows)));

        return $report;
    }

    /**
     * The images brought after the import: each printing's row pointed at its file, the report's counts following.
     *
     * @param array<string, string> $files printing id => the file now on disk
     */
    public function attachImages(Game $game, array $files, CyberpunkCardImportReport $report): void
    {
        if ($files === []) {
            return;
        }
        foreach ($this->existing($game) as $printing => $card) {
            $file = $files[$printing] ?? null;
            if ($file === null) {
                continue;
            }
            $card->setImgUrl(CyberpunkCardImages::webPath($file));
            $language = (string) $card->getLanguage();
            $report->imagesLocal[$language] = ($report->imagesLocal[$language] ?? 0) + 1;
            $report->imagesMissing[$language] = array_values(
                array_diff($report->imagesMissing[$language] ?? [], [$printing]),
            );
        }
        ksort($report->imagesLocal);
        $this->entityManager->flush();
    }

    /** Creates or updates one row; true when something is to be written. */
    private function write(
        Game $game,
        CyberpunkCardRow $row,
        ?CardCyberpunk $card,
        CardSet $set,
        CyberpunkCardImportReport $report,
    ): bool {
        $imgUrl = $this->image($row, $report);
        if ($card === null) {
            $report->created[] = $row->printing;
            if (!$report->dryRun) {
                $card = (new CardCyberpunk())->setGame($game)->setOriginId($row->originId);
                $card->setName($row->name)->setCardSet($set)->setImgUrl($imgUrl);
                $this->entityManager->persist($card->setCharacteristics($row->characteristics));
                $this->classifications->sync($card, $row, true);
            }

            return true;
        }
        $changed = array_keys(array_filter(
            $row->characteristics,
            static fn (mixed $value, string $field): bool => $card->characteristics()[$field] !== $value,
            \ARRAY_FILTER_USE_BOTH,
        ));
        $changed = array_merge($changed, array_keys(array_filter([
            'originId' => $card->getOriginId() !== $row->originId,
            'name' => $card->getName() !== $row->name,
            'cardSet' => $card->getCardSet() !== $set,
            'imgUrl' => $card->getImgUrl() !== $imgUrl,
            'classifications' => $this->classifications->sync($card, $row, !$report->dryRun),
        ])));
        if ($changed === []) {
            $report->unchanged[] = $row->printing;

            return false;
        }
        $report->updated[$row->printing] = $changed;
        if (!$report->dryRun) {
            $card->setOriginId($row->originId)->setName($row->name)->setCardSet($set)->setImgUrl($imgUrl);
            $card->setCharacteristics($row->characteristics);
        }

        return true;
    }

    private function image(CyberpunkCardRow $row, CyberpunkCardImportReport $report): ?string
    {
        $language = (string) $row->characteristics['language'];
        if ($this->images->has($row->image)) {
            $report->imagesLocal[$language] = ($report->imagesLocal[$language] ?? 0) + 1;

            return CyberpunkCardImages::webPath($row->image);
        }
        $report->imagesMissing[$language][] = $row->printing;

        return null;
    }

    /**
     * @param array<string, mixed> $corpus
     * @param array<string, array{astKeywords: list<string>, astGenres: list<string>, astVerbs: list<string>}> $facets
     * @return array<string, CyberpunkCardRow> printing => row
     */
    private static function rows(array $corpus, array $facets): array
    {
        $none = ['astKeywords' => [], 'astGenres' => [], 'astVerbs' => []];
        $rows = [];
        foreach (\is_array($corpus['cards'] ?? null) ? $corpus['cards'] : [] as $card) {
            $card = \is_array($card) ? $card : [];
            $cardFacets = $facets[\is_string($card['id'] ?? null) ? $card['id'] : ''] ?? $none;
            foreach (\is_array($card['printings'] ?? null) ? $card['printings'] : [] as $printing) {
                $row = CyberpunkCardRow::from($card, \is_array($printing) ? $printing : [])->withFacets($cardFacets);
                if (isset($rows[$row->printing])) {
                    throw new \InvalidArgumentException(\sprintf('Impression en double : %s.', $row->printing));
                }
                $rows[$row->printing] = $row;
            }
        }
        if ($rows === []) {
            throw new \InvalidArgumentException('Le corpus ne porte aucune impression.');
        }

        return $rows;
    }

    /** @return array<string, CardCyberpunk> printing => row, for this game only */
    private function existing(Game $game): array
    {
        if ($game->getId() === null) {
            return [];
        }
        $indexed = [];
        foreach ($this->entityManager->getRepository(CardCyberpunk::class)->findBy(['game' => $game]) as $card) {
            $indexed[(string) $card->getPrintingId()] = $card;
        }

        return $indexed;
    }
}
