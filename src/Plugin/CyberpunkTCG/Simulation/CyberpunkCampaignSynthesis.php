<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;

/**
 * The guard of a synthesis (cyberpunk E14/1.2): its form, `Resources/Schema/CampaignSynthesis.schema.json`; the
 * order of its rows ({@see SynthesisRows}); its sums ({@see SynthesisSums}); and that it answers its configuration.
 * Its document is `document/engine/synthesis.md`.
 *
 * It counts nothing: what counts is the Rust engine (E14/2.2, 2.4), and what stores is the launcher (E14/3.3).
 */
final readonly class CyberpunkCampaignSynthesis
{
    public const string SCHEMA = __DIR__.'/../Resources/Schema/CampaignSynthesis.schema.json';

    /** The key each part is written under, by the value the configuration asks it with. */
    private const array PARTS = [
        'actions' => 'actions',
        'measures' => 'measures',
        'opening_hand' => 'openingHand',
        'variants' => 'variants',
    ];

    public function __construct(private CyberpunkJsonSchemaValidator $validator)
    {
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param array<string, mixed> $configuration the valid configuration it answers
     *
     * @return list<array{path: string, schema: string, message: string, type?: string}> empty when it holds
     */
    public function violations(array $synthesis, array $configuration): array
    {
        $schema = self::schema();
        $refused = $this->validator->validate($synthesis, $schema);
        if ([] !== $refused) {
            return $refused;
        }
        $violations = [];
        $fault = static function (string $path, string $message) use (&$violations, $schema): void {
            $violations[] = ['path' => $path, 'schema' => (string) $schema['$id'], 'message' => $message];
        };
        foreach (SynthesisRows::misplaced($synthesis) as $path) {
            $fault('$.'.$path, 'cette ligne ne suit pas la précédente, ou y est deux fois');
        }
        foreach (SynthesisSums::violations($synthesis) as $path => $message) {
            $fault($path, $message);
        }
        foreach (self::unanswered($synthesis, $configuration) as $path => $message) {
            $fault($path, $message);
        }

        return $violations;
    }

    /** @return array<string, mixed> the schema, decoded */
    public static function schema(): array
    {
        /** @var array<string, mixed> $schema */
        $schema = json_decode((string) file_get_contents(self::SCHEMA), true, 512, \JSON_THROW_ON_ERROR);

        return $schema;
    }

    /**
     * @param array<string, mixed> $synthesis
     * @param array<string, mixed> $configuration
     *
     * @return iterable<string, string>
     */
    private static function unanswered(array $synthesis, array $configuration): iterable
    {
        $lists = array_merge(...array_column($synthesis['opponents'], 'lists'));
        sort($lists, \SORT_STRING);
        $asked = $configuration['opponents']['lists'] ?? $lists;
        sort($asked, \SORT_STRING);
        if ($lists !== $asked) {
            yield '$.opponents' => 'ses listes ne sont pas celles de la configuration';
        }
        $signature = $configuration['opponents']['signature'] ?? null;
        if (null !== $signature && [$signature] !== array_column($synthesis['opponents'], 'signature')) {
            yield '$.opponents' => \sprintf('la configuration ne demande que `%s`', $signature);
        }
        foreach ($synthesis['opponents'] as $opponent) {
            $path = \sprintf('$.opponents[%s]', $opponent['signature']);
            yield from self::parts($opponent, $configuration['synthesis'], $path);
            $sorted = $opponent['lists'];
            sort($sorted, \SORT_STRING);
            if ($sorted !== $opponent['lists']) {
                yield $path.'.lists' => 'pas dans l\'ordre des noms';
            }
            $starts = \count($opponent['lists']) * $configuration['seeds'];
            $games = $opponent['first']['games'] + $opponent['second']['games'];
            if ($games !== $starts * \count($configuration['variants'])) {
                yield $path => \sprintf('%d parties, pas une par liste, par graine et par variante', $games);
            }
            if (null !== $opponent['variants']) {
                $path .= '.variants';
                yield from self::variants($opponent['variants'], $configuration['variants'], $starts, $path);
            }
        }
    }

    /**
     * A part is written when it is asked, and only then.
     *
     * @param array<string, mixed> $opponent
     * @param list<string> $asked
     *
     * @return iterable<string, string>
     */
    private static function parts(array $opponent, array $asked, string $path): iterable
    {
        foreach (self::PARTS as $value => $key) {
            $holders = 'variants' === $value
                ? [$path => $opponent]
                : [$path.'.first' => $opponent['first'], $path.'.second' => $opponent['second']];
            foreach ($holders as $at => $holder) {
                if (\in_array($value, $asked, true) !== (null !== $holder[$key])) {
                    yield $at.'.'.$key => null === $holder[$key] ? 'demandé, pas compté' : 'compté sans être demandé';
                }
            }
        }
    }

    /**
     * Every variant played from every start, and every two variants compared on every start.
     *
     * @param array<string, mixed> $variants
     * @param list<array<string, string|null>> $asked
     *
     * @return iterable<string, string>
     */
    private static function variants(array $variants, array $asked, int $starts, string $path): iterable
    {
        $played = $compared = [];
        foreach ($variants['results'] as $result) {
            $played[self::imposed($result['variant'])] ??= 0;
            $played[self::imposed($result['variant'])] += $result['games'];
        }
        foreach ($variants['gaps'] as $gap) {
            $pair = self::imposed($gap['from']).' → '.self::imposed($gap['to']);
            $compared[$pair] = ($compared[$pair] ?? 0) + $gap['pairs'];
        }
        usort($asked, static fn (array $one, array $other): int => SynthesisRows::compare(
            SynthesisRows::name(['variant' => $one], ['variant']),
            SynthesisRows::name(['variant' => $other], ['variant']),
        ));
        $names = array_map(self::imposed(...), $asked);
        $pairs = [];
        foreach ($names as $rank => $from) {
            foreach (\array_slice($names, $rank + 1) as $to) {
                $pairs[] = $from.' → '.$to;
            }
        }
        if ($played != array_fill_keys($names, $starts)) {
            yield $path.'.results' => 'chaque variante de la configuration n\'y est pas jouée une fois par départ';
        }
        if ($compared != array_fill_keys($pairs, $starts)) {
            yield $path.'.gaps' => 'chaque paire de variantes n\'y est pas comparée une fois par départ';
        }
    }

    /** @param array<string, string|null> $variant */
    private static function imposed(array $variant): string
    {
        return implode('/', [
            $variant['deckHand'] ?? 'null',
            $variant['opponentHand'] ?? 'null',
            $variant['first'] ?? 'null',
        ]);
    }
}
