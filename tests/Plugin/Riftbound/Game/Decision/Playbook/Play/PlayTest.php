<?php

declare(strict_types=1);

namespace App\Tests\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Ast\Index\Classification\Cadence;
use App\Plugin\Riftbound\Ast\Index\Classification\EffectFamily;
use App\Plugin\Riftbound\Ast\Index\Classification\Speed;
use App\Plugin\Riftbound\Exception\InvalidPlay;
use App\Plugin\Riftbound\Game\Decision\Information\InformationBox;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CardFilter;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\CostDimension;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryContext;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\DiscoveryOrigin;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\NormalLine;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Play;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayGuard;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayLink;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayLinkKind;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayOutcome;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayRevision;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayScope;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStatus;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PlayStep;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Precondition;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionOperator;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\PreconditionVariable;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Reservation;
use App\Plugin\Riftbound\Game\Decision\Playbook\Play\Responses;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * `Play` et ses parties (task E2/1.9) : un Play complet construit à la main — la « pression précoce » que la 1.10
 * écrira en JSON —, un test par refus de la liste fermée d'{@see InvalidPlay} (`#refus`), chacun vérifiant le refus
 * ET le chemin, et le compte des cas de chaque enum nouveau.
 */
final class PlayTest extends TestCase
{
    public function test_a_complete_play_built_by_hand_keeps_every_property(): void
    {
        $play = $this->play();

        self::assertSame('pression-precoce', $play->id);
        self::assertSame(1, $play->version);
        self::assertSame(PlayScope::Common, $play->scope);
        self::assertNull($play->deck);
        self::assertSame(PlayStatus::Candidate, $play->status);
        self::assertSame(3, $play->horizon);
        self::assertSame(['developper', 'attaquer'], $play->stepIds());
        self::assertSame(2, $play->steps[0]->reservation->of(CostDimension::Energy));
        self::assertSame([EffectFamily::BoardPresence], $play->steps[0]->cards->families);
        self::assertSame(2, $play->steps[0]->cards->maxEnergy);
        self::assertSame(PreconditionOperator::AtMost, $play->steps[0]->preconditions[0]->operator);
        self::assertSame([1, 2, 3], $play->normalLine->keyTurns);
        self::assertSame(3, $play->normalLine->span());
        self::assertSame('Le score avance avant que l\'adversaire se développe.', $play->responses->clean->text);
        self::assertSame(PlayLinkKind::Excludes, $play->links[0]->kind);
        self::assertSame(PreconditionVariable::OpponentPoints, $play->abandonWhen[0]->variable);
        self::assertSame(DiscoveryOrigin::Manual, $play->discovery?->origin);
        self::assertSame('2026-11-08', $play->revisions[0]->iso());
    }

    public function test_a_dedicated_play_names_its_deck_and_a_discarded_play_its_reason(): void
    {
        $dedicated = $this->play(scope: PlayScope::Dedicated, deck: 'Lux Proving Grounds');
        $discarded = $this->play(
            status: PlayStatus::Discarded,
            discovery: new DiscoveryContext(DiscoveryOrigin::Simulation, discardReason: 'Perd contre la riposte.'),
        );

        self::assertSame('Lux Proving Grounds', $dedicated->deck);
        self::assertSame('Perd contre la riposte.', $discarded->discovery?->discardReason);
    }

    public function test_a_null_horizon_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::NULL_HORIZON, 'horizon', fn () => $this->play(horizon: 0));
    }

    public function test_a_play_without_step_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::NO_STEP, 'steps', fn () => $this->play(steps: []));
    }

    public function test_a_duplicated_step_is_refused(): void
    {
        $steps = [$this->step('developper'), $this->step('attaquer'), $this->step('developper')];

        $this->assertRefused(InvalidPlay::DUPLICATE_STEP, 'steps[2].id', fn () => $this->play(steps: $steps));
    }

    public function test_a_link_to_itself_is_refused(): void
    {
        $links = [
            new PlayLink('developpement', PlayLinkKind::Excludes),
            new PlayLink('pression-precoce', PlayLinkKind::Enables),
        ];

        $this->assertRefused(InvalidPlay::SELF_LINK, 'links[1].to', fn () => $this->play(links: $links));
    }

    public function test_a_link_to_an_unknown_play_is_not_a_refusal_without_a_store(): void
    {
        $play = $this->play(links: [new PlayLink('aucun-play-de-ce-nom', PlayLinkKind::Enables)]);

        self::assertSame('aucun-play-de-ce-nom', $play->links[0]->to);
    }

    public function test_a_dedicated_play_without_deck_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::DEDICATED_WITHOUT_DECK,
            'deck',
            fn () => $this->play(scope: PlayScope::Dedicated),
        );
    }

    public function test_a_common_play_with_a_deck_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::COMMON_WITH_DECK, 'deck', fn () => $this->play(deck: 'Zed Champion Deck'));
    }

    public function test_a_discarded_play_without_reason_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::DISCARDED_WITHOUT_REASON,
            'discovery.discardReason',
            fn () => $this->play(status: PlayStatus::Discarded),
        );
    }

    public function test_a_discarded_play_without_discovery_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::DISCARDED_WITHOUT_REASON,
            'discovery.discardReason',
            fn () => $this->play(status: PlayStatus::Discarded, discovery: null),
        );
    }

    public function test_a_reason_outside_discarded_is_refused(): void
    {
        $discovery = new DiscoveryContext(DiscoveryOrigin::Game, discardReason: 'Sans objet.');

        $this->assertRefused(
            InvalidPlay::REASON_OUTSIDE_DISCARDED,
            'discovery.discardReason',
            fn () => $this->play(status: PlayStatus::Validated, discovery: $discovery),
        );
    }

    /**
     * @return iterable<string, array{PreconditionVariable, PreconditionOperator}>
     */
    public static function incompatibleOperators(): iterable
    {
        yield 'at_least sur un ensemble' => [PreconditionVariable::OwnUnits, PreconditionOperator::AtLeast];
        yield 'at_most sur un ensemble' => [PreconditionVariable::Phase, PreconditionOperator::AtMost];
        yield 'contains sur un compte' => [PreconditionVariable::TurnNumber, PreconditionOperator::Contains];
        yield 'not_contains sur un compte' => [PreconditionVariable::OwnPoints, PreconditionOperator::NotContains];
    }

    #[DataProvider('incompatibleOperators')]
    public function test_an_operator_incompatible_with_the_variable_type_is_refused(
        PreconditionVariable $variable,
        PreconditionOperator $operator,
    ): void {
        $this->assertRefused(
            InvalidPlay::OPERATOR_TYPE,
            'abandonWhen[0].operator',
            static fn () => new Precondition($variable, $operator, 1, 'abandonWhen[0]'),
        );
    }

    /**
     * @return iterable<string, array{PreconditionVariable, PreconditionOperator, int|bool|string}>
     */
    public static function mistypedValues(): iterable
    {
        yield 'un texte pour un compte' => [PreconditionVariable::TurnNumber, PreconditionOperator::AtMost, 'deux'];
        yield 'un booléen pour un compte' => [PreconditionVariable::OwnHandSize, PreconditionOperator::Equals, true];
        yield 'un booléen pour un ensemble' => [PreconditionVariable::Phase, PreconditionOperator::Contains, false];
    }

    #[DataProvider('mistypedValues')]
    public function test_a_value_of_the_wrong_type_is_refused(
        PreconditionVariable $variable,
        PreconditionOperator $operator,
        int|bool|string $value,
    ): void {
        $this->assertRefused(
            InvalidPlay::VALUE_TYPE,
            'steps[0].preconditions[1].value',
            static fn () => new Precondition($variable, $operator, $value, 'steps[0].preconditions[1]'),
        );
    }

    public function test_a_set_element_is_a_text_or_an_integer_and_equals_compares_every_type(): void
    {
        $phase = new Precondition(PreconditionVariable::Phase, PreconditionOperator::Contains, 'action');
        $held = new Precondition(PreconditionVariable::BattlefieldHolders, PreconditionOperator::NotContains, 1);
        $count = new Precondition(PreconditionVariable::OwnRunes, PreconditionOperator::Equals, 'rune-1');

        self::assertSame('action', $phase->value);
        self::assertSame(1, $held->value);
        self::assertSame('rune-1', $count->value);
    }

    public function test_an_empty_card_filter_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::EMPTY_CARD_FILTER,
            'steps[0].cards',
            static fn () => new CardFilter(path: 'steps[0].cards'),
        );
    }

    public function test_a_card_filter_with_only_a_false_flag_is_not_empty(): void
    {
        self::assertFalse((new CardFilter(hasResourceSource: false))->hasResourceSource);
    }

    public function test_key_turns_spanning_more_than_the_horizon_are_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::KEY_TURNS_BEYOND_HORIZON,
            'normalLine.keyTurns',
            fn () => $this->play(normalLine: new NormalLine([1, 2, 4])),
        );
    }

    public function test_key_turns_counted_from_the_start_of_the_game_may_lie_after_the_horizon(): void
    {
        self::assertSame([4, 5, 6], $this->play(normalLine: new NormalLine([4, 5, 6]))->normalLine->keyTurns);
    }

    public function test_a_revision_number_that_does_not_grow_one_by_one_is_refused(): void
    {
        $revisions = [$this->revision(1), $this->revision(2), $this->revision(2)];

        $this->assertRefused(
            InvalidPlay::REVISION_ORDER,
            'revisions[2].number',
            fn () => $this->play(revisions: $revisions),
        );
    }

    public function test_a_first_revision_other_than_one_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::REVISION_ORDER,
            'revisions[0].number',
            fn () => $this->play(revisions: [$this->revision(2)]),
        );
    }

    public function test_a_play_without_revision_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::NO_REVISION, 'revisions', fn () => $this->play(revisions: []));
    }

    public function test_an_empty_text_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::EMPTY,
            'responses.punitive.condition',
            static fn () => new PlayOutcome('Rien.', '  ', 'responses.punitive'),
        );
    }

    public function test_an_empty_list_in_a_card_filter_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::EMPTY, 'steps[*].cards.speed', static fn () => new CardFilter(speed: []));
    }

    public function test_a_normal_line_without_key_turn_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::EMPTY, 'normalLine.keyTurns', static fn () => new NormalLine([]));
    }

    public function test_an_id_out_of_the_slug_pattern_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::PATTERN,
            'steps[*].id',
            fn () => $this->step('Développer'),
        );
    }

    public function test_a_value_below_its_minimum_is_refused(): void
    {
        $this->assertRefused(InvalidPlay::OUT_OF_RANGE, 'version', fn () => $this->play(version: 0));
        $this->assertRefused(InvalidPlay::OUT_OF_RANGE, 'normalLine.keyTurns[0]', static fn () => new NormalLine([0]));
        $this->assertRefused(
            InvalidPlay::OUT_OF_RANGE,
            'steps[*].cards.maxPower',
            static fn () => new CardFilter(maxPower: -1),
        );
    }

    public function test_a_list_that_is_not_a_list_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::NOT_A_LIST,
            'links',
            static fn () => PlayGuard::list([1 => new PlayLink('developpement', PlayLinkKind::Excludes)], 'links'),
        );
    }

    public function test_a_duplicated_value_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::DUPLICATE_VALUE,
            'normalLine.keyTurns[1]',
            static fn () => new NormalLine([2, 2]),
        );
        $this->assertRefused(
            InvalidPlay::DUPLICATE_VALUE,
            'discovery.boxes[1]',
            static fn () => new DiscoveryContext(
                DiscoveryOrigin::Simulation,
                boxes: [InformationBox::FullState, InformationBox::FullState],
            ),
        );
        $this->assertRefused(
            InvalidPlay::DUPLICATE_VALUE,
            'steps[*].cards.cadence[1]',
            static fn () => new CardFilter(cadence: [Cadence::OneShot, Cadence::OneShot]),
        );
    }

    public function test_an_invalid_date_is_refused(): void
    {
        $this->assertRefused(
            InvalidPlay::INVALID_DATE,
            'revisions[*].date',
            static fn () => PlayRevision::fromIso(1, '2026-02-30', 'Création.', 'Le Play.'),
        );
    }

    public function test_the_refusal_list_is_closed_and_each_value_distinct(): void
    {
        $refusals = (new \ReflectionClass(InvalidPlay::class))->getConstants();

        self::assertCount(28, $refusals); // les vingt de la 1.9, les sept du lecteur (2.4), celui du magasin (3.2)
        self::assertSame(array_values($refusals), array_values(array_unique($refusals)));
    }

    public function test_each_new_enum_counts_its_cases(): void
    {
        // Le motif de `PreconditionVariableTest` : un compte sur les valeurs distinctes, que PHPStan ne replie pas.
        self::assertCount(6, array_unique(array_column(PreconditionOperator::cases(), 'value')));
        self::assertCount(5, array_unique(array_column(PlayStatus::cases(), 'value')));
        self::assertCount(2, array_unique(array_column(PlayScope::cases(), 'value')));
        self::assertCount(2, array_unique(array_column(PlayLinkKind::cases(), 'value')));
        self::assertCount(4, array_unique(array_column(DiscoveryOrigin::cases(), 'value')));
    }

    public function test_each_operator_says_the_types_it_admits(): void
    {
        $admitted = [];
        foreach (PreconditionOperator::cases() as $operator) {
            $admitted[$operator->value] = array_column($operator->types(), 'value');
        }

        self::assertSame([
            'equals' => ['integer', 'boolean', 'set', 'named_class'],
            'not_equals' => ['integer', 'boolean', 'set', 'named_class'],
            'at_least' => ['integer'],
            'at_most' => ['integer'],
            'contains' => ['set'],
            'not_contains' => ['set'],
        ], $admitted);
    }

    /**
     * @param callable(): mixed $build
     */
    private function assertRefused(string $refusal, string $path, callable $build): void
    {
        try {
            $build();
        } catch (InvalidPlay $refused) {
            self::assertSame($refusal, $refused->refusal, $refused->getMessage());
            self::assertSame($path, $refused->path, $refused->getMessage());
            self::assertStringContainsString($path, $refused->getMessage());

            return;
        }

        self::fail(sprintf('Expected the refusal "%s" at "%s".', $refusal, $path));
    }

    /**
     * La « pression précoce » de `08-6-4`, construite à la main — la 1.10 l'écrira en JSON.
     *
     * @param list<PlayStep>|null $steps
     * @param list<PlayLink>|null $links
     * @param list<PlayRevision>|null $revisions
     */
    private function play(
        int $version = 1,
        PlayScope $scope = PlayScope::Common,
        ?string $deck = null,
        PlayStatus $status = PlayStatus::Candidate,
        int $horizon = 3,
        ?array $steps = null,
        ?NormalLine $normalLine = null,
        ?array $links = null,
        ?DiscoveryContext $discovery = new DiscoveryContext(DiscoveryOrigin::Manual),
        ?array $revisions = null,
    ): Play {
        return new Play(
            'pression-precoce',
            $version,
            $scope,
            $deck,
            $status,
            $horizon,
            $steps ?? [$this->step('developper'), $this->attackStep()],
            $normalLine ?? new NormalLine([1, 2, 3]),
            new Responses(
                new PlayOutcome(
                    'Le score avance avant que l\'adversaire se développe.',
                    'L\'adversaire ne bloque pas.',
                ),
                new PlayOutcome('Le score avance d\'un point de moins.', 'L\'adversaire bloque un champ.'),
                new PlayOutcome('Les unités sont perdues sans point.', 'L\'adversaire répond à vitesse Reaction.'),
            ),
            $links ?? [new PlayLink('developpement', PlayLinkKind::Excludes)],
            [new Precondition(
                PreconditionVariable::OpponentPoints,
                PreconditionOperator::AtLeast,
                5,
                'abandonWhen[0]',
            )],
            $discovery,
            $revisions ?? [$this->revision(1)],
        );
    }

    private function step(string $id): PlayStep
    {
        return new PlayStep(
            $id,
            [new Precondition(PreconditionVariable::TurnNumber, PreconditionOperator::AtMost, 2)],
            Reservation::fromArray(['energy' => 2]),
            new CardFilter(families: [EffectFamily::BoardPresence], maxEnergy: 2),
        );
    }

    private function attackStep(): PlayStep
    {
        return new PlayStep(
            'attaquer',
            [
                new Precondition(PreconditionVariable::OwnHandSize, PreconditionOperator::AtLeast, 1),
                new Precondition(PreconditionVariable::Phase, PreconditionOperator::Contains, 'action'),
            ],
            Reservation::zero(),
            new CardFilter(families: [EffectFamily::Movement, EffectFamily::Buff], speed: [Speed::Action]),
        );
    }

    private function revision(int $number): PlayRevision
    {
        return PlayRevision::fromIso($number, '2026-11-08', 'Création.', 'Le Play à la main (task 1.9).');
    }
}
