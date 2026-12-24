<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Parity;

use App\Plugin\CyberpunkTCG\Game\Declared\DeclaredAnswers;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectStep;
use App\Plugin\CyberpunkTCG\Game\Effect\Handlers;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyAnswer;
use App\Plugin\CyberpunkTCG\Game\Policy\PolicyName;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Setup\SetupStep;
use App\Plugin\CyberpunkTCG\Game\Turn\TurnStep;

/**
 * <a id="le-registre"></a>
 * The register of parity of the Rust engine — cyberpunk E11/1.6, tracked in
 * `resources/engine-parity/cyberpunk_tcg.json` and rewritten by `make cyberpunk-rust-parity`: what the migration has
 * proven, line by line.
 *
 * **Its lines are a closed catalogue, written before any game is played**, so that a line no game reaches still shows,
 * at zero — the families in this order, each line in the order of its enum:
 *
 * | Family | Lines | An occurrence is | Route |
 * |---|---|---|---|
 * | `setup_step` | `SetupStep` | an imposed step of the setup taken | `advance` |
 * | `turn_step` | `TurnStep` | an imposed step of the turn taken | `advance` |
 * | `effect_step` | `EffectStep` | an imposed step of the effects taken | `advance` |
 * | `verb` | the verbs of `Handlers::standard()`, sorted | a `resolve_instruction` whose handler ran | `advance` |
 * | `request` | `RequestKind` | a request open, its offer asked | `legal-actions` |
 * | `action` | `ActionKind` | an answer accepted | `answer` |
 * | `decision` | the policies (`PolicyName`), `random_legal_action`, `only_legal_action`, `declared`, `none` | what a seat asked decides, by who decided it — `none`, a declaration without an answer left (cyberpunk E12/2.2) | `decide` |
 * | `game` | `play` | a measured game or a game of `random` played whole | `play` |
 * | `game` | `origin` | the origin of a game made of two lists (cyberpunk E12/2.1) | `origin` |
 * | `concession` | `asked`, `not_asked` | a concession of the seat asked, of the other one, at each state at rest (cyberpunk E12/3.4) | `concede` |
 * | `rest` | `advance` | an `advance` on a state at rest (fiche 4.1) | `advance` |
 *
 * **The PHP side attributes an occurrence**: it knows which step it has just taken and which answer it has just given,
 * and the contract carries none of that. A `resolve_instruction` that ran a verb counts on two lines, its step and its
 * verb; the sums of two families are therefore not a count of requests — `requests` is.
 *
 * Per line: `occurrences` (requests sent for it), `compared` (the service answered `200` or `422`: bytes compared),
 * `notMigrated` (`501`), `gaps` (compared and different, or an error of the service). Its `state` follows:
 * `migrated` when every occurrence was compared, `partial` when some were, `not_migrated` otherwise — a line no game
 * reaches is never `migrated`: nothing proved it. Deterministic: no date, no duration, the same games in the same
 * order.
 */
final class ParityRegister
{
    public const string PATH = 'resources/engine-parity/cyberpunk_tcg.json';

    public const array ROUTES = ['advance', 'legal-actions', 'answer', 'play', 'origin', 'decide', 'concede'];

    /** The line of the family `decision` when nothing is declared any more: the decision is `null`. */
    public const string NOTHING_DECLARED = 'none';

    /** @var array<string, array<string, array{occurrences: int, compared: int, notMigrated: int, gaps: int}>> */
    private array $lines = [];

    /** @var array<string, array{occurrences: int, compared: int, notMigrated: int, gaps: int}> */
    private array $requests = [];

    /** @var array<string, int> */
    private array $games = ['measured' => 0, 'random' => 0, 'fixtures' => 0, 'declared' => 0];

    /** @var list<array<string, mixed>> */
    private array $gaps = [];

    public function __construct(private string $contract, private string $content)
    {
        $catalogue = [
            'setup_step' => array_column(SetupStep::cases(), 'value'),
            'turn_step' => array_column(TurnStep::cases(), 'value'),
            'effect_step' => array_column(EffectStep::cases(), 'value'),
            'verb' => Handlers::standard()->capabilities()['verb'] ?? [],
            'request' => array_column(RequestKind::cases(), 'value'),
            'action' => array_column(ActionKind::cases(), 'value'),
            'decision' => [
                ...array_column(PolicyName::cases(), 'value'),
                PolicyAnswer::RANDOM_LEGAL_ACTION,
                PolicyAnswer::ONLY_LEGAL_ACTION,
                DeclaredAnswers::DECIDED_BY,
                self::NOTHING_DECLARED,
            ],
            'game' => ['play', 'origin'],
            'concession' => ['asked', 'not_asked'],
            // Fiche 4.1 : un `advance` sur un état au repos, que le harnais compare depuis cette fiche.
            'rest' => ['advance'],
        ];
        foreach ($catalogue as $family => $names) {
            foreach ($names as $name) {
                $this->lines[$family][(string) $name] = self::zero();
            }
        }
        foreach (self::ROUTES as $route) {
            $this->requests[$route] = self::zero();
        }
    }

    /**
     * One request answered, counted on its route and on each of its lines.
     *
     * @param list<array{0: string, 1: string}> $lines family, line
     */
    public function count(string $route, array $lines, ParityOutcome $outcome): void
    {
        $this->requests[$route] = self::add($this->requests[$route], $outcome);
        foreach ($lines as [$family, $name]) {
            if (!isset($this->lines[$family][$name])) {
                throw new \LogicException(sprintf(
                    '« %s » n\'est pas une ligne de la famille %s du registre.',
                    $name,
                    $family,
                ));
            }
            $this->lines[$family][$name] = self::add($this->lines[$family][$name], $outcome);
        }
    }

    /** One game replayed: `measured`, `random`, `fixtures` or `declared`. */
    public function game(string $kind): void
    {
        ++$this->games[$kind];
    }

    /** @param array<string, mixed> $gap the first gap of one game */
    public function gap(array $gap): void
    {
        $this->gaps[] = $gap;
    }

    /** @return list<array<string, mixed>> */
    public function gaps(): array
    {
        return $this->gaps;
    }

    /** @return array<string, array{occurrences: int, compared: int, notMigrated: int, gaps: int}> by route */
    public function requests(): array
    {
        return $this->requests;
    }

    /** @return array<string, mixed> the tracked document */
    public function toArray(): array
    {
        $lines = [];
        foreach ($this->lines as $family => $names) {
            foreach ($names as $name => $counts) {
                $lines[$family][] = ['line' => $name, 'state' => self::state($counts), ...$counts];
            }
        }

        return [
            'game' => 'cyberpunk_tcg',
            'contract' => $this->contract,
            'content' => $this->content,
            'games' => $this->games,
            'requests' => $this->requests,
            'states' => $this->states(),
            'lines' => $lines,
            'gaps' => $this->gaps,
        ];
    }

    /** @return array<string, int> how many lines in each state */
    private function states(): array
    {
        $states = ['migrated' => 0, 'partial' => 0, 'not_migrated' => 0];
        foreach ($this->lines as $names) {
            foreach ($names as $counts) {
                ++$states[self::state($counts)];
            }
        }

        return $states;
    }

    /** @param array{occurrences: int, compared: int, notMigrated: int, gaps: int} $counts */
    private static function state(array $counts): string
    {
        return match (true) {
            $counts['occurrences'] > 0 && 0 === $counts['notMigrated'] => 'migrated',
            $counts['compared'] > 0 => 'partial',
            default => 'not_migrated',
        };
    }

    /**
     * @param array{occurrences: int, compared: int, notMigrated: int, gaps: int} $counts
     *
     * @return array{occurrences: int, compared: int, notMigrated: int, gaps: int}
     */
    private static function add(array $counts, ParityOutcome $outcome): array
    {
        ++$counts['occurrences'];
        ParityOutcome::NotMigrated === $outcome ? ++$counts['notMigrated'] : ++$counts['compared'];
        ParityOutcome::Gap === $outcome && ++$counts['gaps'];

        return $counts;
    }

    /** @return array{occurrences: int, compared: int, notMigrated: int, gaps: int} */
    private static function zero(): array
    {
        return ['occurrences' => 0, 'compared' => 0, 'notMigrated' => 0, 'gaps' => 0];
    }
}
