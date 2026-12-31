<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Simulation;

use App\Plugin\CyberpunkTCG\Schema\CyberpunkJsonSchemaValidator;

/**
 * The guard of a synthesis (cyberpunk E14/1.2, E16/1.1, E16/3.1, E15/3.2, 3.3, E17/2.8, 2.1, 2.9, 2.2, 2.4, 2.10,
 * E18/2.1, 2.2, 2.5): its form, `Resources/Schema/CampaignSynthesis.schema.json`; the order of its rows
 * ({@see SynthesisRows}); its sums ({@see SynthesisSums}); and that it answers its configuration.
 * Its document is `document/engine/synthesis.md`.
 *
 * It counts nothing: what counts is the Rust engine (E14/2.2, 2.4), and what stores is the launcher (E14/3.3).
 */
final readonly class CyberpunkCampaignSynthesis
{
    public const string SCHEMA = __DIR__.'/../Resources/Schema/CampaignSynthesis.schema.json';

    /** The format before `values`: the engine no longer writes it, a stored synthesis may still carry it. */
    private const string WITHOUT_VALUES = '1.0';

    /** The format that carries `search`: the engine writes it when a seat searches, and only then. */
    private const string WITH_SEARCH = '1.2';

    /** The format of a campaign that asks what a chain brings in (cyberpunk E18/2.5), whatever else it asks. */
    public const string WITH_GAINS = '3.8';

    /** The format of a campaign that asks what follows a BREAK (cyberpunk E18/2.2) without what a chain brings in. */
    public const string WITH_AFTER = '3.7';

    /** The format of a campaign that asks the journeys of a seat (cyberpunk E18/2.1) without what follows a BREAK. */
    public const string WITH_JOURNEYS = '3.6';

    /** The format of a campaign that asks the Units and the possible steals (cyberpunk E17/2.10) without the journeys. */
    public const string WITH_UNITS = '3.5';

    /** The format of a campaign that named plays without them (cyberpunk E17/2.4): their marked lines, played or not. */
    public const string WITH_NAMED_PLAYS = '3.4';

    /** The format that carries what the rival played during each issue (cyberpunk E17/2.2), with the issues and the counters. */
    public const string WITH_RIVAL_PLAYS = '3.3';

    /** The format that carries the counters beside the chains (cyberpunk E17/2.9), with or without `starts`. */
    public const string WITH_COUNTERS = '3.2';

    /** The format that carries the issues of the starts beside the chains (cyberpunk E17/2.1): a minor one, `3.0` and them. */
    public const string WITH_STARTS = '3.1';

    /**
     * The format that carries `combos`: the engine writes it when the configuration asks them alone. A major one
     * (ADR 0911): the combos of `1.3` and `2.0`, that a stored synthesis may still carry, were linked on paper.
     */
    public const string WITH_COMBOS = '3.0';

    /** The formats of the combos linked on paper: a stored synthesis may carry them, no new one does. */
    private const array FORMER_COMBOS = ['1.3', '2.0', '2.1'];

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
        foreach (SynthesisUnits::unanswered($synthesis, $configuration) as $path => $message) {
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
        $valued = \in_array('values', $configuration['synthesis'], true);
        if ($valued && self::WITHOUT_VALUES === $synthesis['format']) {
            yield '$.format' => 'le format 1.0 n\'a pas `values`, que la configuration demande';
        }
        $combined = SynthesisCombos::isAsked($configuration);
        $followed = SynthesisStarts::isAsked($configuration);
        $countered = SynthesisCounters::isAsked($configuration);
        $contested = SynthesisRivalPlays::isAsked($configuration);
        $named = NamedPlays::isAsked($configuration);
        $counted = SynthesisUnits::isAsked($configuration);
        $told = SynthesisJourneys::isAsked($configuration);
        $sequel = SynthesisAfter::isAsked($configuration);
        $gained = SynthesisGains::isAsked($configuration);
        if ($gained !== (self::WITH_GAINS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.8 est celui d\'une campagne qui demande `gains`, et d\'elle seule';
        } elseif ($gained) {
            // Ce qu'elle demande d'autre se lit à ses clefs, que chaque garde tient.
        } elseif ($sequel !== (self::WITH_AFTER === $synthesis['format'])) {
            yield '$.format' => 'le format 3.7 est celui d\'une campagne qui demande `after` sans `gains`, '
                .'et d\'elle seule';
        } elseif ($sequel) {
            // Ce qu'elle demande d'autre se lit à ses clefs, que chaque garde tient.
        } elseif ($told !== (self::WITH_JOURNEYS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.6 est celui d\'une campagne qui demande `journeys` sans `after`, '
                .'et d\'elle seule';
        } elseif ($told) {
            // Ce qu'elle demande d'autre se lit à ses clefs, que chaque garde tient.
        } elseif ($counted !== (self::WITH_UNITS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.5 est celui d\'une campagne qui demande `units` sans `journeys`, '
                .'et d\'elle seule';
        } elseif ($counted) {
            // Ce qu'elle demande d'autre se lit à ses clefs, que chaque garde tient.
        } elseif ($named !== (self::WITH_NAMED_PLAYS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.4 est celui d\'une campagne qui nomme des plays sans demander `units`, '
                .'et d\'elle seule';
        } elseif ($named) {
            // Ce qu'elle demande d'autre se lit à ses clefs, que chaque garde tient.
        } elseif ($contested !== (self::WITH_RIVAL_PLAYS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.3 est celui d\'une campagne qui demande `rival_plays`, et d\'elle seule';
        } elseif (($countered && !$contested) !== (self::WITH_COUNTERS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.2 est celui d\'une campagne qui demande `counters` sans `rival_plays`, '
                .'et d\'elle seule';
        } elseif (($followed && !$countered) !== (self::WITH_STARTS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.1 est celui d\'une campagne qui demande `starts` sans `counters`, '
                .'et d\'elle seule';
        } elseif (($combined && !$followed && !$countered) !== (self::WITH_COMBOS === $synthesis['format'])) {
            yield '$.format' => 'le format 3.0 est celui d\'une campagne qui demande `combos` seule, et d\'elle seule';
        } elseif (!$combined
            && SynthesisSearch::isAsked($configuration) !== (self::WITH_SEARCH === $synthesis['format'])) {
            yield '$.format' => 'le format 1.2 est celui d\'une campagne où un siège cherche, et d\'elle seule';
        } elseif (\in_array($synthesis['format'], self::FORMER_COMBOS, true)) {
            yield '$.format' => 'un format d\'avant les chaînes, que rien n\'écrit plus';
        }
        foreach ($synthesis['opponents'] as $opponent) {
            $path = \sprintf('$.opponents[%s]', $opponent['signature']);
            foreach (['first', 'second'] as $position) {
                $at = \sprintf('%s.%s.search', $path, $position);
                yield from SynthesisSearch::unanswered($opponent[$position], $configuration, $at);
                $at = \sprintf('%s.%s.combos', $path, $position);
                yield from SynthesisCombos::unanswered($opponent[$position], $configuration, $at);
            }
            if ($valued !== isset($opponent['values'])) {
                yield $path.'.values' => $valued ? 'demandé, pas compté' : 'compté sans être demandé';
            }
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
                $at = $path.'.variants';
                yield from self::variants($opponent['variants'], $configuration['variants'], $starts, $at);
            }
            if (isset($opponent['values'])) {
                yield from self::played($opponent['values'], $configuration['variants'], $starts, $path.'.values');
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
        yield from self::played($variants['results'], $asked, $starts, $path.'.results');
        $compared = [];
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
        if ($compared != array_fill_keys($pairs, $starts)) {
            yield $path.'.gaps' => 'chaque paire de variantes n\'y est pas comparée une fois par départ';
        }
    }

    /**
     * Every variant of the configuration, once from every start, whatever position it was played at.
     *
     * @param list<array<string, mixed>> $rows the rows a variant names, each with its games
     * @param list<array<string, string|null>> $asked
     *
     * @return iterable<string, string>
     */
    private static function played(array $rows, array $asked, int $starts, string $path): iterable
    {
        $played = [];
        foreach ($rows as $row) {
            $name = self::imposed($row['variant']);
            $played[$name] = ($played[$name] ?? 0) + $row['games'];
        }
        if ($played != array_fill_keys(array_map(self::imposed(...), $asked), $starts)) {
            yield $path => 'chaque variante de la configuration n\'y est pas jouée une fois par départ';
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
