<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Card\ArtefactFiles;
use App\Plugin\OnePieceCardGame\Game\DraftRules;
use App\Plugin\OnePieceCardGame\Game\LiveGame;
use App\Plugin\OnePieceCardGame\Game\Policy\PolicyName;
use App\Plugin\OnePieceCardGame\Game\Run\DeckLists;
use App\Plugin\OnePieceCardGame\Game\Run\DraftGame;
use App\Plugin\OnePieceCardGame\Game\Run\GameLimits;
use App\Plugin\OnePieceCardGame\Game\Run\ProtocolPairs;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\GameStateVersion;
use App\Plugin\OnePieceCardGame\Schema\JsonSchemaSubset;
use App\Tests\Plugin\OnePieceCardGame\Game\Setup\SetupGames;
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
                }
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
            'a later version' => ['1.1', $payload],
            'no version' => ['', $payload],
            'a key the state does not read' => ['1.0', ['clock' => 12] + $payload],
            'a flag written false' => ['1.0', ['battle' => $battle + ['blocked' => false]] + $payload],
            'a card with a power' => ['1.0', self::withLeader($payload, $card + ['power' => 5000])],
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
