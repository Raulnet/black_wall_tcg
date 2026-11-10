<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Evaluation;

use App\Core\Evaluation\Term;
use App\Core\Evaluation\TermStatus;
use App\Plugin\Riftbound\Game\Decision\Evaluation\InevitabilityReader;
use App\Plugin\Riftbound\Game\Decision\Evaluation\PlanState;
use PHPUnit\Framework\TestCase;

/**
 * `InevitabilityReader` (task E3/2.7) : un vote de signes sans poids sur cinq indices publics, neutre sur partage ou
 * sous deux indices lisibles, chaque indice publié. Les termes sources sont posés à la main, sous leurs noms rendus.
 */
final class InevitabilityReaderTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../../../../../src/Plugin/Riftbound/Game/Decision/Evaluation/'
        . 'InevitabilityReader.php';

    private const INDICES = [
        'inevitability:expected_income', 'inevitability:cards_drawn', 'inevitability:point_tempo',
        'inevitability:base_might', 'inevitability:served_plays',
    ];

    public function testFavoursMeOnAStrictMajority(): void
    {
        $terms = $this->read($this->sources(income: [4, 2], drawn: ['accelerating', 'slowing'], tempo: 1, might: 3));

        self::assertSame(InevitabilityReader::FAVOURS_ME, $terms['inevitability']->value);
        self::assertSame('inevitability_class', $terms['inevitability']->scale);
        self::assertSame(4, $terms['inevitability:readable']->value);
    }

    public function testFavoursTheOpponentOnAStrictMajority(): void
    {
        $terms = $this->read($this->sources(income: [2, 3], drawn: ['slowing', 'stable'], tempo: -1, might: 2));

        self::assertSame(InevitabilityReader::FAVOURS_OPPONENT, $terms['inevitability']->value);
        self::assertSign('opponent', $terms['inevitability:expected_income']);
        self::assertSign('opponent', $terms['inevitability:cards_drawn']);
        self::assertSign('opponent', $terms['inevitability:point_tempo']);
        self::assertSign('me', $terms['inevitability:base_might']);
    }

    public function testNeutralWhenTheIndicesSplit(): void
    {
        $split = $this->read($this->sources(income: [3, 2], drawn: ['slowing', 'stable'], tempo: 0, might: 0));
        self::assertSame(InevitabilityReader::NEUTRAL, $split['inevitability']->value);

        // deux « me » et deux « even » sur quatre lisibles : pas une majorité stricte des lisibles
        $even = $this->read($this->sources(income: [3, 2], drawn: ['stable', 'stable'], tempo: 1, might: 0));
        self::assertSame(InevitabilityReader::NEUTRAL, $even['inevitability']->value);
        self::assertSign('even', $even['inevitability:cards_drawn']);
        self::assertSign('even', $even['inevitability:base_might']);
    }

    public function testNeutralUnderTwoReadableIndices(): void
    {
        $one = $this->read(['point_tempo' => Term::measured('point_tempo', 2, 'turns_difference')]);

        self::assertSame(InevitabilityReader::NEUTRAL, $one['inevitability']->value);
        self::assertSame(TermStatus::Measured, $one['inevitability']->status);
        self::assertSame(1, $one['inevitability:readable']->value);
        self::assertSign('me', $one['inevitability:point_tempo']);

        $none = $this->read([]);
        self::assertSame(InevitabilityReader::NEUTRAL, $none['inevitability']->value);
        self::assertSame(0, $none['inevitability:readable']->value);
        self::assertSame(InevitabilityReader::NOT_READ, $none['inevitability:expected_income']->reason);
    }

    public function testAnUnavailableIndexDoesNotVote(): void
    {
        $sources = $this->sources(income: [4, 2], drawn: ['accelerating', 'slowing'], tempo: -1, might: -1);
        $sources['cards_drawn:one_turn'] = Term::unavailable('cards_drawn:one_turn', 'no_previous_turn');
        $sources['might'] = Term::unavailable('might', 'might_not_served');
        $terms = $this->read($sources);

        // me (revenu) contre opponent (tempo) : deux lisibles, partagés
        self::assertSame(2, $terms['inevitability:readable']->value);
        self::assertSame(InevitabilityReader::NEUTRAL, $terms['inevitability']->value);
        self::assertSame('no_previous_turn', $terms['inevitability:cards_drawn']->reason);
        self::assertSame('might_not_served', $terms['inevitability:base_might']->reason);
    }

    public function testTheOpponentDrawFlowAbsentIsNotRead(): void
    {
        $sources = $this->sources(income: [2, 2], drawn: ['accelerating', 'slowing'], tempo: 0, might: 0);
        unset($sources['cards_drawn:one_turn:opponent']);

        $terms = $this->read($sources);
        self::assertSame(TermStatus::Unavailable, $terms['inevitability:cards_drawn']->status);
        self::assertSame(InevitabilityReader::NOT_READ, $terms['inevitability:cards_drawn']->reason);
    }

    public function testBaseMightIsTheTotalMinusEveryBattlefield(): void
    {
        $sources = $this->sources(income: [2, 2], drawn: ['stable', 'stable'], tempo: 0, might: 3);
        $sources['battlefield_might:0'] = Term::measured('battlefield_might:0', 2, 'difference');
        $sources['battlefield_might:1'] = Term::measured('battlefield_might:1', 2, 'difference');
        self::assertSign('opponent', $this->read($sources)['inevitability:base_might']);

        $sources['battlefield_might:1'] = Term::unavailable('battlefield_might:1', 'might_not_served');
        self::assertSame('might_not_served', $this->read($sources)['inevitability:base_might']->reason);
    }

    public function testServedPlaysVoteOnlyWhenServed(): void
    {
        $sources = $this->sources(income: [3, 2], drawn: ['slowing', 'accelerating'], tempo: 0, might: 0);

        foreach ([null, new DeclaredPlanState()] as $plans) {
            $terms = $this->read($sources, $plans);
            self::assertSame(TermStatus::Unavailable, $terms['inevitability:served_plays']->status);
            self::assertSame(PlanState::NO_PLAY_SERVED, $terms['inevitability:served_plays']->reason);
            self::assertSame(4, $terms['inevitability:readable']->value);
        }

        $terms = $this->read($sources, new DeclaredPlanState(['play-a' => [3]]));
        self::assertSign('me', $terms['inevitability:served_plays']);
        self::assertSame(5, $terms['inevitability:readable']->value);
    }

    public function testEveryIndexIsPublishedUnderItsName(): void
    {
        $terms = $this->read($this->sources(income: [3, 2], drawn: ['stable', 'slowing'], tempo: 1, might: 1));

        self::assertSame(['inevitability', 'inevitability:readable', ...self::INDICES], array_keys($terms));
        foreach ($terms as $name => $term) {
            self::assertSame($name, $term->name);
        }
        foreach (array_slice(self::INDICES, 0, 4) as $name) {
            self::assertSame(InevitabilityReader::SIGN_SCALE, $terms[$name]->scale, $name);
        }
        self::assertSame('count', $terms['inevitability:readable']->scale);
    }

    /** Aucun poids : quels que soient les indices qui penchent, seul leur compte fait la classe. */
    public function testTheVoteIsUnweighted(): void
    {
        $a = $this->read($this->sources(income: [3, 2], drawn: ['accelerating', 'stable'], tempo: -1, might: 1));
        $b = $this->read($this->sources(income: [2, 3], drawn: ['accelerating', 'stable'], tempo: 1, might: 1));

        self::assertSame(InevitabilityReader::FAVOURS_ME, $a['inevitability']->value);
        self::assertSame($a['inevitability']->value, $b['inevitability']->value);
    }

    /** Ni plateau, ni historique, ni politique : il ne peut pas simuler. */
    public function testTheSignatureReadsTermsAndAPlanStateOnly(): void
    {
        $method = new \ReflectionMethod(InevitabilityReader::class, 'read');
        $types = array_map(
            static fn (\ReflectionParameter $p): string => (string) $p->getType(),
            $method->getParameters(),
        );

        self::assertSame(['array', '?' . PlanState::class], $types);
        self::assertNull((new \ReflectionClass(InevitabilityReader::class))->getConstructor());
    }

    /** Rien de `Game\` hors `Game\Decision\` ; le Core d'évaluation. */
    public function testItImportsOnlyTheDecisionAndTheEvaluationCore(): void
    {
        $source = (string) file_get_contents(self::SOURCE);
        preg_match_all('/^use ([^;]+);/m', $source, $uses);
        self::assertNotEmpty($uses[1]);
        foreach ($uses[1] as $use) {
            self::assertMatchesRegularExpression(
                '/^App\\\\(Plugin\\\\Riftbound\\\\Game\\\\Decision\\\\|Core\\\\Evaluation\\\\)/',
                $use,
            );
        }
    }

    /** Un seul littéral numérique : le `2` de `MIN_READABLE`, le mot de la fiche (`#le-vote`). */
    public function testTheOnlyNumericLiteralIsTheNamedMinimum(): void
    {
        $source = str_replace('declare(strict_types=1);', '', (string) file_get_contents(self::SOURCE));
        $literals = [];
        foreach (token_get_all($source) as $token) {
            if (\is_array($token) && \in_array($token[0], [T_LNUMBER, T_DNUMBER], true)) {
                $literals[] = $token[1];
            }
        }
        self::assertSame(['2'], $literals);
        self::assertStringContainsString('public const MIN_READABLE = 2;', $source);
    }

    /**
     * @param array{int, int}       $income
     * @param array{string, string} $drawn
     *
     * @return array<string, Term>
     */
    private function sources(array $income, array $drawn, int $tempo, int $might): array
    {
        return [
            'expected_income' => Term::measured('expected_income', $income[0], 'runes'),
            'expected_income:opponent' => Term::measured('expected_income:opponent', $income[1], 'runes'),
            'cards_drawn:one_turn' => Term::measured('cards_drawn:one_turn', $drawn[0], 'flow_class'),
            'cards_drawn:one_turn:opponent' => Term::measured('cards_drawn:one_turn:opponent', $drawn[1], 'flow_class'),
            'point_tempo' => Term::measured('point_tempo', $tempo, 'turns_difference'),
            'might' => Term::measured('might', $might, 'difference'),
        ];
    }

    /**
     * @param array<string, Term> $sources
     *
     * @return array<string, Term>
     */
    private function read(array $sources, ?PlanState $plans = null): array
    {
        return (new InevitabilityReader())->read($sources, $plans);
    }

    private static function assertSign(string $sign, Term $term): void
    {
        self::assertSame(TermStatus::Measured, $term->status, $term->name);
        self::assertSame($sign, $term->value, $term->name);
    }
}
