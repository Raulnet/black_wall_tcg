<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Index;

use App\Plugin\OnePieceCardGame\Ast\Report\ArtifactShelf;

/**
 * **The effect index by family** (one-piece E4/5.2, ⚖️ E4-8), built from the artifacts `onepiece:ast:generate` left:
 * for each family of {@see EffectFamilies}, the entries ({@see CardFamilies}) of the card numbers that carry it, and
 * its count per Set and in total. What the second wave of deck KPI of E3 will read.
 *
 * **A card with one effect not resolved is listed apart (`apart`), whole, and appears in no family** — the grain is the
 * CARD, as the task card writes it: an effect half read may be the one that changes what the others do (a cost, a
 * condition, an alternative), so nothing of the card is ranged by default. What the EFFECT grain would range instead
 * is published beside it, per family (`cardsAtEffectGrain`): the cards with at least one resolved effect of that
 * family, whatever their other effects — a measure, never what the index ranges. A number without an artifact (a refusal of
 * the validator) is apart too, with no effect named.
 *
 * Deterministic: no clock, no path; the Sets in the corpus' order, the numbers in number order, the effects in printed
 * order, so the same artifacts give the same bytes.
 */
final class EffectIndexBuilder
{
    public const VERSION = '1.0';
    public const GAME = 'one_piece';

    public function __construct(private readonly EffectFamilies $families)
    {
    }

    /**
     * @param array<string, list<string>> $sets the Sets by label, their numbers in order ({@see CardSetIndex::bySet()})
     *
     * @return array<string, mixed> the document, in the order it is written
     */
    public function build(ArtifactShelf $shelf, array $sets): array
    {
        $ids = array_map(static fn (EffectFamily $f): string => $f->id, $this->families->families());
        $tally = new EffectIndexTally($ids);
        foreach ($sets as $set => $numbers) {
            $tally->openSet((string) $set);
            foreach ($numbers as $number) {
                $artifact = $shelf->artifact($number);
                $tally->add((string) $set, $number, $artifact === null ? null
                    : CardFamilies::read($artifact, $this->families->families()));
            }
        }

        return [
            'game' => self::GAME,
            'version' => self::VERSION,
            'families' => $this->families->version(),
            'source' => 'onepiece:index:build — les artefacts de onepiece:ast:generate, rangés par'
                . ' Resources/Dictionary/effect-families.json',
            ...$tally->document(),
        ];
    }

    /** @param array<string, mixed> $document */
    public static function encode(array $document): string
    {
        return json_encode($document, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE
            | \JSON_THROW_ON_ERROR) . "\n";
    }
}
