<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\End\IdleTurns;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyChance;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\Run\ProtocolPairs;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Game\State\OtherArtefacts;
use App\Plugin\OnePieceCardGame\Game\State\StatePolicy;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
use App\Tests\Plugin\OnePieceCardGame\Game\Turn\TurnGames;
use PHPUnit\Framework\TestCase;

/**
 * One-piece E5/1.4, ADR 0365 — the state contract 1.0: what a snapshot carries is `GameState::toArray()` as it is,
 * held by `Resources/Schema/GameState.schema.json`, its version written beside it and re-read strictly.
 *
 * The games are those of `make onepiece-draft-measure` with its defaults — the seven pairs of the protocol, seeds 1
 * to 10, 200 turns at most —, so that every state a snapshot would receive is checked: the origin (snapshot 0, before
 * the setup), the first request, then the state after each fact.
 */
final class GameStateContractTest extends TestCase
{
    private const string SCHEMA = __DIR__ . '/../../../../../src/Plugin/OnePieceCardGame/Resources/Schema/'
        . 'GameState.schema.json';

    public function test_the_schema_uses_only_the_keywords_the_validator_evaluates_and_names_the_version(): void
    {
        $schema = self::schema();

        self::assertSame([], JsonSchemaSubset::unsupportedKeywords($schema));
        self::assertStringStartsWith('Version ' . GameStateVersion::CURRENT . ' ', (string) $schema['$comment']);
    }

    /**
     * Every state of the seventy games holds the schema, re-reads at its version, and the re-read state is enough to
     * go on: the same offer is served from it, and the next fact applied to it gives the bytes it gave to the state
     * the game held.
     */
    public function test_the_state_after_each_fact_of_the_seventy_games_holds_the_schema_and_is_enough_to_go_on(): void
    {
        $schema = self::schema();
        $cards = SetupGames::corpus();
        $lists = new DeckLists();
        $draft = DraftGame::create($cards, new ArtefactFiles());
        $referee = DraftRules::referee($cards, new ArtefactFiles());
        $rules = $referee->rules();
        $policy = PolicyName::default();
        $faults = [];
        $checked = 0;
        foreach (ProtocolPairs::of($lists) as $pair) {
            for ($seed = 1; $seed <= 10; ++$seed) {
                $origin = DraftRules::origin($cards, $seed, $lists->text($pair[0]), $lists->text($pair[1]));
                $log = $draft->play($origin, [$policy->policy(), $policy->policy()], new GameLimits(200))->game->log;
                $state = $referee->start($log->origin)->state;
                $checked += 2;
                array_push($faults, ...self::faults($log->origin, $schema), ...self::faults($state, $schema));
                foreach ($log->facts as $position => $fact) {
                    $next = $rules->apply($state, $fact);
                    $reread = GameStateVersion::read(GameStateVersion::CURRENT, self::stored($state));
                    if (SetupGames::bytes($rules->apply($reread, $fact)) !== SetupGames::bytes($next)
                        || $referee->offer(new LiveGame($reread))?->toArray()
                        !== $referee->offer(new LiveGame($state))?->toArray()) {
                        $faults[] = sprintf('%s, graine %d, fait %d : relu, il ne suffit pas', $pair[0], $seed, $position);
                    }
                    $state = $next;
                    ++$checked;
                    array_push($faults, ...self::faults($state, $schema));
                    if ($state->artefacts !== $log->origin->artefacts) {
                        $faults[] = sprintf('%s, graine %d, fait %d : artefacts changés', $pair[0], $seed, $position);
                    }
                }
                GameStateVersion::resume(GameStateVersion::CURRENT, self::stored($state));
            }
        }

        self::assertGreaterThan(70 * 50, $checked);
        self::assertSame([], array_slice($faults, 0, 20));
    }

    public function test_a_version_or_a_payload_the_contract_does_not_know_is_refused(): void
    {
        $payload = self::stored(SetupGames::started(3, 'koala_hand_cream_11_10_2026', 'robin_dalen_11_12_2026')->state);
        $card = $payload['seats'][0]['zones']['leader'][0];
        $battle = ['step' => 'attack', 'attacker' => $card['id'], 'target' => null];
        $refused = [
            'a later version' => ['1.3', $payload],
            'a 1.1 payload without a seed' => ['1.1', ['seed' => null] + $payload],
            'a 1.0 payload without a seed' => ['1.0', ['seed' => null] + self::previous($payload)],
            'no version' => ['', $payload],
            'a key the state does not read' => ['1.1', ['clock' => 12] + $payload],
            'a flag written false' => ['1.1', ['battle' => $battle + ['blocked' => false]] + $payload],
            'a card with a power' => ['1.1', self::withLeader($payload, $card + ['power' => 5000])],
            'a 1.0 payload that carries the key of the 1.1' => ['1.0', $payload],
            'a 1.0 payload with a key it does not read' => ['1.0', ['clock' => 12] + self::previous($payload)],
        ];
        foreach ($refused as $label => [$version, $data]) {
            try {
                GameStateVersion::read($version, $data);
                self::fail($label . ' was re-read.');
            } catch (\UnexpectedValueException) {
                $this->addToAssertionCount(1);
            }
        }
        self::assertNotSame([], JsonSchemaSubset::validate($refused['a flag written false'][1], self::schema()));
        self::assertNotSame([], JsonSchemaSubset::validate($refused['a card with a power'][1], self::schema()));

        $shuffledKeys = array_reverse($payload, true);
        $shuffledKeys['seats'][0] = array_reverse($shuffledKeys['seats'][0], true);
        $read = GameStateVersion::read(GameStateVersion::CURRENT, $shuffledKeys);
        self::assertSame(json_encode($payload), SetupGames::bytes($read));
    }

    /**
     * ADR 0372 (one-piece E5/4.5) — the counter of the policies' chance is a key of the 1.0: two counts, seat 0 then 1,
     * `[0, 0]` at the origin, carried by every rule unchanged; a payload without it, or with another shape, is refused
     * by the re-read and by the schema.
     */
    /**
     * One-piece E5/4.36 — a 1.0 payload has no `lastGestureTurn`: it re-reads with a count of turns passed at ZERO,
     * the turn in progress still open (`turn − 1`), and is written back as 1.1 with that one key more.
     */
    public function test_a_payload_of_the_version_before_reads_with_no_turn_passed(): void
    {
        $game = TurnGames::turns(TurnGames::setUp(5, TurnGames::ROBIN, TurnGames::KOALA), 4);
        self::assertSame(4, IdleTurns::passed($game->state), 'four turns passed in a row, on the 1.1 state');
        $previous = self::previous(self::stored($game->state));

        $read = GameStateVersion::read('1.0', $previous);

        self::assertSame(5, $read->turn);
        self::assertSame(4, $read->lastGestureTurn);
        self::assertSame(0, IdleTurns::passed($read));
        self::assertSame($previous, self::previous(self::stored($read)), 'every other key reads as written');
        self::assertSame(0, GameStateVersion::read('1.0', self::previous(self::stored(
            SetupGames::started(3, TurnGames::ROBIN, TurnGames::KOALA)->state,
        )))->lastGestureTurn, 'before the first turn, 0');
    }

    /**
     * One-piece E5/5.4, ADR 0495 — the 1.2 lets `seed` be null, a game whose draws are declared; a 1.1 payload carries
     * an integer and reads as written.
     */
    public function test_a_game_without_a_seed_is_a_1_2_payload_and_a_1_1_one_reads_as_written(): void
    {
        $payload = self::stored(SetupGames::started(3, TurnGames::ROBIN, TurnGames::KOALA)->state);
        $seedless = ['seed' => null] + $payload;

        self::assertSame('1.2', GameStateVersion::CURRENT);
        self::assertNull(GameStateVersion::read(GameStateVersion::CURRENT, $seedless)->seed);
        self::assertSame(json_encode($seedless), SetupGames::bytes(GameStateVersion::read('1.2', $seedless)));
        self::assertSame([], JsonSchemaSubset::validate($seedless, self::schema()));
        self::assertSame(3, GameStateVersion::read('1.1', $payload)->seed);
        self::assertSame(json_encode($payload), SetupGames::bytes(GameStateVersion::read('1.1', $payload)));
    }

    public function test_the_counter_of_the_policies_is_two_counts_written_at_the_origin(): void
    {
        $state = SetupGames::started(3, 'koala_hand_cream_11_10_2026', 'robin_dalen_11_12_2026')->state;
        self::assertSame([0, 0], $state->policyPicks);
        $payload = self::stored(StatePolicy::picked($state, new PolicyChance($state->seed, 1, 4)));
        self::assertSame([0, 4], $payload['policyPicks']);
        self::assertSame([0, 4], GameStateVersion::read(GameStateVersion::CURRENT, $payload)->policyPicks);
        self::assertSame([], JsonSchemaSubset::validate($payload, self::schema()));
        self::assertSame(4, StatePolicy::chance(GameState::fromArray($payload), 1)->picks);

        $without = $payload;
        unset($without['policyPicks']);
        foreach (['no counter' => $without, 'one count' => ['policyPicks' => [4]] + $payload,
            'a negative count' => ['policyPicks' => [0, -1]] + $payload,
            'a map' => ['policyPicks' => ['0' => 0, 'one' => 4]] + $payload] as $label => $data) {
            self::assertNotSame([], JsonSchemaSubset::validate($data, self::schema()), $label);
            try {
                GameStateVersion::read(GameStateVersion::CURRENT, $data);
                self::fail($label . ' was re-read.');
            } catch (\InvalidArgumentException|\UnexpectedValueException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /**
     * ADR 0366 — the origin names the version of the artefacts of the cards of its two lists; every state carries it,
     * and a state re-read against other artefacts says so instead of mis-reading: one byte changed in one artefact of
     * the game, and `resume()` refuses where `read()` still reads.
     */
    public function test_a_state_names_its_artefacts_and_resumes_only_on_them(): void
    {
        $state = SetupGames::started(3, 'koala_hand_cream_11_10_2026', 'robin_dalen_11_12_2026')->state;
        $payload = self::stored($state);
        self::assertMatchesRegularExpression('/^\d+\.\d+$/', $state->artefacts);
        self::assertSame($state->artefacts, GameStateVersion::resume(GameStateVersion::CURRENT, $payload)->artefacts);

        $directory = sys_get_temp_dir() . '/onepiece-artefacts-' . getmypid();
        @mkdir($directory);
        $numbers = array_values(array_map(
            static fn ($card): string => $card->cardNumber,
            [...$state->seats[0]->cardsById(), ...$state->seats[1]->cardsById()],
        ));
        foreach (array_unique($numbers) as $number) {
            copy(ArtefactFiles::DIRECTORY . '/' . $number . '.json', $directory . '/' . $number . '.json');
        }
        self::assertSame($state->artefacts, (new ArtefactFiles($directory))->version($numbers));
        // ADR 0369: a byte that does not move the schema number does not move the version — the accepted limit.
        file_put_contents($directory . '/' . $numbers[0] . '.json', ' ', FILE_APPEND);
        self::assertSame($state->artefacts, (new ArtefactFiles($directory))->version($numbers));
        foreach (array_unique($numbers) as $number) {
            $path = $directory . '/' . $number . '.json';
            $artefact = (array) json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $artefact['schemaVersion'] = $number === $numbers[0] ? '1.8' : '1.9';
            file_put_contents($path, json_encode($artefact, JSON_THROW_ON_ERROR));
        }
        try {
            (new ArtefactFiles($directory))->version($numbers);
            self::fail('Two schema numbers were read as one version.');
        } catch (\UnexpectedValueException $two) {
            self::assertStringContainsString('1.8 (' . $numbers[0], $two->getMessage());
        }
        $first = $directory . '/' . $numbers[0] . '.json';
        file_put_contents($first, str_replace('"1.8"', '"1.9"', (string) file_get_contents($first)));
        try {
            GameStateVersion::resume(GameStateVersion::CURRENT, $payload, new ArtefactFiles($directory));
            self::fail('A state was resumed on other artefacts.');
        } catch (OtherArtefacts $other) {
            self::assertSame($state->artefacts, $other->played);
            self::assertNotSame($state->artefacts, $other->served);
        } finally {
            array_map('unlink', glob($directory . '/*.json') ?: []);
            rmdir($directory);
        }
        self::assertSame($payload, self::stored(GameStateVersion::read(GameStateVersion::CURRENT, $payload)));
    }

    /**
     * @param array<mixed> $schema
     *
     * @return list<string>
     */
    private static function faults(GameState $state, array $schema): array
    {
        return JsonSchemaSubset::validate(self::stored($state), $schema);
    }

    /** @return array<mixed> the state as a snapshot stores it: encoded, then decoded */
    private static function stored(GameState $state): array
    {
        return (array) json_decode(SetupGames::bytes($state), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * A payload as the version before wrote it: without `lastGestureTurn`.
     *
     * @param array<mixed> $payload
     *
     * @return array<mixed>
     */
    private static function previous(array $payload): array
    {
        unset($payload['lastGestureTurn']);

        return $payload;
    }

    /**
     * @param array<mixed> $payload
     * @param array<mixed> $leader
     *
     * @return array<mixed>
     */
    private static function withLeader(array $payload, array $leader): array
    {
        $payload['seats'][0]['zones']['leader'][0] = $leader;

        return $payload;
    }

    /** @return array<mixed> */
    private static function schema(): array
    {
        return (array) json_decode((string) file_get_contents(self::SCHEMA), true, flags: JSON_THROW_ON_ERROR);
    }
}
