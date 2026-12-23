<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Scenario;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\ArtifactAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\CardAbilities;
use App\Plugin\CyberpunkTCG\Game\Ability\UnreadableAbilities;
use App\Plugin\CyberpunkTCG\Game\Card\AbilityCharacteristics;
use App\Plugin\CyberpunkTCG\Game\Card\Characteristics;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Card\TrackedPrintedCorpus;
use App\Plugin\CyberpunkTCG\Game\Card\Trigger;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCapabilities;
use App\Plugin\CyberpunkTCG\Game\Coverage\EngineCoverage;
use App\Plugin\CyberpunkTCG\Service\Native\NativeCards;

/**
 * A card as a book of `document/engine/scenario.md#cartes` writes it, from what the readers of a test say of it
 * (cyberpunk E12/2.9): its printed fields — the corpus's when the test reads the corpus, those of its characteristics
 * otherwise —, its CardAst, its verdicts, and its characteristics where they do not follow from the first two.
 */
final readonly class TapedCards
{
    /** @var array<string, array<string, mixed>> by slug, the printed fields of the tracked corpus */
    private array $printed;

    private EngineCoverage $coverage;

    /** @param array<mixed> $corpus `Cards/cards.json`, decoded */
    public function __construct(array $corpus)
    {
        $printed = [];
        foreach ((array) ($corpus['cards'] ?? []) as $entry) {
            foreach (NativeCards::PRINTED as $key) {
                $printed[(string) $entry['slug']][$key] = $entry[$key] ?? null;
            }
        }
        $this->printed = $printed;
        $this->coverage = new EngineCoverage(EngineCapabilities::declared());
    }

    /** @return array<string, mixed>|null `null` when the reader has no such card */
    public function card(string $slug, CharacteristicsReader $reader, ?Abilities $abilities): ?array
    {
        try {
            $read = $reader->characteristics($slug);
        } catch (\InvalidArgumentException|UnreadableAbilities) {
            return null;
        }
        $lines = self::lines($slug, $abilities);
        $ast = null === $lines ? null : TapedCardAst::of($lines, $read->type->value);
        $printed = $this->printed($slug, $read);

        return [
            'printed' => $printed,
            'ast' => $ast,
            'characteristics' => self::follows($read, $printed, $ast) ? null : self::characteristics($read),
            'verdicts' => array_map(
                fn ($line): array => $this->coverage->verdict($line)->toArray(),
                $lines->lines ?? [],
            ),
        ];
    }

    private static function lines(string $slug, ?Abilities $abilities): ?CardAbilities
    {
        try {
            return $abilities?->abilities($slug);
        } catch (UnreadableAbilities) {
            return null;
        }
    }

    /** @return array<string, mixed> */
    private function printed(string $slug, Characteristics $read): array
    {
        $corpus = $this->printed[$slug] ?? null;
        if (null !== $corpus && [$corpus['card_type'], $corpus['cost'], $corpus['power']]
            === [$read->type->value, $read->cost, $read->power]) {
            return $corpus;
        }

        return [
            'slug' => $slug,
            'name' => $read->name ?? $slug,
            'subname' => null,
            'card_type' => $read->type->value,
            'color' => $read->color,
            'ram' => null,
            'cost' => $read->cost,
            'power' => $read->power,
            'is_eddiable' => $read->sellTag,
            'classifications' => $read->tags,
        ];
    }

    /**
     * Whether a game would read these characteristics from the printed fields and the CardAst alone.
     *
     * @param array<string, mixed>      $printed
     * @param array<string, mixed>|null $ast
     */
    private static function follows(Characteristics $read, array $printed, ?array $ast): bool
    {
        if (null === $ast) {
            return false;
        }
        $slug = (string) $printed['slug'];
        $game = new AbilityCharacteristics(
            TrackedPrintedCorpus::fromArray(['cards' => [$printed]]),
            new ArtifactAbilities([$slug => $ast]),
        );
        try {
            return self::characteristics($game->characteristics($slug)) === self::characteristics($read);
        } catch (\InvalidArgumentException) {
            return false; // a Unit without Power, a Gear without cost: a test may read what the corpus refuses
        }
    }

    /** @return array<string, mixed> */
    private static function characteristics(Characteristics $read): array
    {
        return [
            'type' => $read->type->value,
            'cost' => $read->cost,
            'sellTag' => $read->sellTag,
            'power' => $read->power,
            'effectText' => $read->effectText,
            'call' => $read->call,
            'play' => $read->play,
            'triggers' => array_map(static fn (Trigger $trigger): string => $trigger->value, $read->triggers),
            'tags' => $read->tags,
            'name' => $read->name,
            'color' => $read->color,
        ];
    }
}
