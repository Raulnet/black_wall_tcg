<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\Native;

use App\Plugin\CyberpunkTCG\Ast\AstCard;
use App\Plugin\CyberpunkTCG\Ast\NativeCards;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;

/**
 * <a id="le-vecteur"></a>
 * What the PHP engine reads of the cards the Rust engine reads — cyberpunk E11/1.4, written by
 * `cyberpunk:cards:vector`. A check apart from the export ({@see NativeCards}): it reads the engine by definition, and
 * leaves with it (E12/5.3).
 *
 * {@see VECTOR} is the expected answer of the Rust test: the blind census of the artifacts ({@see CardAstCensus}) and,
 * per card, the displayed name, the RAM and the {@see Characteristics} a game reads (`AbilityCharacteristics`), or the
 * message the PHP engine throws for a card it cannot describe.
 */
final class NativeCardsVector
{
    public const string VECTOR = 'native/cyberpunk/tests/cards-vector.json';

    /**
     * @param array<mixed>                                                               $corpus   `Cards/cards.json`
     * @param list<array{card: AstCard, artifact: array<string, mixed>, errors: list<string>}> $compiled
     *
     * @return string the content of {@see VECTOR}
     */
    public static function vector(array $corpus, array $compiled): string
    {
        $artifacts = NativeCards::artifacts($compiled);
        $characteristics = new AbilityCharacteristics(
            TrackedPrintedCorpus::fromArray($corpus),
            new ArtifactAbilities($artifacts),
        );
        $read = [];
        foreach (array_keys($artifacts) as $slug) {
            $read[] = self::read($characteristics, $slug);
        }

        return NativeCards::document([
            'writtenBy' => 'php bin/console cyberpunk:cards:vector',
            'export' => NativeCards::EXPORT,
            'count' => \count($read),
            'census' => CardAstCensus::count(array_values($artifacts)),
        ], $read);
    }

    /** @return array<string, mixed> what the PHP engine reads of one card */
    private static function read(AbilityCharacteristics $characteristics, string $slug): array
    {
        $card = $characteristics->corpus()->card($slug);
        $ram = $card->ram();
        $read = [
            'slug' => $slug,
            'displayName' => $card->displayName(),
            'isLegend' => $card->isLegend(),
            'ram' => null === $ram ? null : ['color' => $ram->color->value, 'amount' => $ram->amount],
        ];
        try {
            $one = $characteristics->characteristics($slug);
        } catch (\InvalidArgumentException $refused) {
            return $read + ['refused' => $refused->getMessage()];
        }

        return $read + ['characteristics' => [
            'type' => $one->type->value, 'cost' => $one->cost, 'sellTag' => $one->sellTag, 'power' => $one->power,
            'effectText' => $one->effectText, 'call' => $one->call, 'play' => $one->play,
            'triggers' => array_map(static fn (Trigger $trigger): string => $trigger->value, $one->triggers),
            'tags' => $one->tags, 'name' => $one->name, 'color' => $one->color,
        ]];
    }
}
