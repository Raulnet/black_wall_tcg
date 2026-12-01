<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Assert;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.21 — the values and the states an effect poses (`EffectValues`, `OncePerTurnMarks`, `EffectValueLines`)
 * and every duration that falls (`expire`), on the ranks of a game of the protocol, the engine's artefacts read
 * (`EffectValuesTest` keeps what no game plays):
 *
 * - each form the game plays, its line in English and in French, the same to every reader, pure;
 * - the `[Once Per Turn]` used, served beside its effect in every rank;
 * - the DON!! an effect moves (one-piece E5/4.22): the effect's seat's, the same to every reader, its line.
 *
 * Over the seventy games: the eight lines and the thirteen forms, the eight durations that fall, more than five hundred
 * `[Once Per Turn]` marks, some in a `partial` rank, the four routes of a DON!! and their three lines, the 20 244
 * ranks, the four durations their lines write (E5/4.21.1), and the measure `ONEPIECE_VALUES_MEASURE`.
 */
final class EffectValuesSurvey implements DraftSurvey
{
    /** The keys of the lines this fiche writes. */
    public const array KEYS = ['effect.rest', 'effect.ready', 'effect.power', 'effect.power_set', 'effect.cost',
        'effect.cost_set', 'effect.keyword', 'effect.cannot', 'effect.negate', 'effect.negate_player'];

    public const array NAMES = ['Player 1', 'Player 2'];
    private const array POSED = ['rest', 'ready', 'power', 'cost', 'mark'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** @var array<string, int> */
    private array $counts = ['ranks' => 0, 'partial' => 0, 'posed' => 0, 'dons' => 0, 'marks' => 0,
        'marksPartial' => 0, 'ends' => 0];

    /** @var array<string, int> */
    private array $forms = [];

    /** @var array<string, list<string>> */
    private array $lines = [];

    /** @var array<string, int> the lines of this fiche, by key and duration (E5/4.21.1) — `effect.power/this_turn` */
    private array $untils = [];

    /** @var array<string, list<string>> the first line of each duration, in English then in French (E5/4.21.1) */
    private array $untilLines = [];

    /** @var array<string, string> each duration that falls, by what it modifies, and the first rank of it */
    private array $ended = [];

    /** @var array<string, array<string, mixed>> the first move of each route of a DON!! */
    private array $routes = [];

    /** @var array<string, list<string>> */
    private array $donLines = [];

    public function rank(DraftRank $rank): void
    {
        $moves = $rank->read();
        ++$this->counts['ranks'];
        $this->counts['partial'] += $moves->partial ? 1 : 0;
        $posed = false;
        foreach ($moves->moves as $move) {
            $form = self::form($move->kind->value, $move->verb, $move->fields);
            if (null !== $form) {
                $this->forms[$form] = ($this->forms[$form] ?? 0) + 1;
                $posed = true;
            }
            if ('expire' === $move->kind->value && !$moves->partial) {
                ++$this->counts['ends'];
                $this->ended[$move->fields['modifies'] . (isset($move->fields['player']) ? '/player' : '')] ??= $rank->at;
            }
        }
        if ($posed && !$moves->partial) {
            ++$this->counts['posed'];
            $this->posedRank($rank);
        }
        if (!$moves->partial && [] !== self::dons($moves, null)) {
            ++$this->counts['dons'];
            $this->donRank($rank);
        }
        $fields = array_map(static fn (StepMove $move): array => $move->fields, $moves->moves);
        if (in_array('once_per_turn', array_column($fields, 'modifies'), true)) {
            ++$this->counts['marks'];
            // E5/5.2.3: no rank read with the artefacts is `partial` AND marks any more; the same rank read without
            // them (an effect's rank is then `partial`) still serves its mark — the admission keeps it
            $plain = array_map(static fn (StepMove $move): array => $move->fields, $rank->plain()->moves);
            $this->counts['marksPartial'] += $rank->plain()->partial
                && in_array('once_per_turn', array_column($plain, 'modifies'), true) ? 1 : 0;
            self::marks($rank->at, $moves->served(new StepNames(null)));
        }
    }

    public function record(): array
    {
        return [...$this->counts, 'forms' => $this->forms, 'lines' => $this->lines, 'ended' => $this->ended,
            'routes' => $this->routes, 'donLines' => $this->donLines, 'untils' => $this->untils,
            'untilLines' => $this->untilLines];
    }

    public static function compare(array $records): void
    {
        $sum = static fn (string $key): int => array_sum(array_column($records, $key));
        $first = static function (string $key) use ($records): array {
            $merged = [];
            foreach ($records as $record) {
                $merged += $record[$key];
            }
            ksort($merged);

            return $merged;
        };
        Assert::assertSame([
            'effect.cannot' => ['X cannot attack until the end of the turn',
                'X ne peut pas attaquer jusqu\'à la fin du tour'],
            'effect.cost' => ['X: -N cost until the end of the turn', 'X : -N de coût jusqu\'à la fin du tour'],
            // the first keyword the seventy games pose — [Rush] until one-piece E5/4.24.1 moved the CPU's draws
            'effect.keyword' => ['X gains [Unblockable] until the end of the turn',
                'X gagne [Imblocable] jusqu\'à la fin du tour'],
            'effect.negate' => ['X: effects negated until the end of the turn',
                'X : effets annulés jusqu\'à la fin du tour'],
            'effect.negate_player' => ['Player 1: [On Play] effects negated until the end of Player 2\'s next turn',
                'Player 1 : effets [Jouée] annulés jusqu\'à la fin du prochain tour de Player 2'],
            'effect.power' => ['X: +N power until the end of the battle',
                'X : +N de puissance jusqu\'à la fin du combat'],
            // E5/5.2.2: an `[Attaque adverse]` that sets a base power, resolved at the Block step it crosses
            'effect.power_set' => ['X: power becomes 7N until the end of the turn',
                'X : la puissance devient 7N jusqu\'à la fin du tour'],
            'effect.ready' => ['X is set active', 'X est redressé'],
            'effect.rest' => ['X is rested', 'X est épuisé'],
        ], $first('lines'));
        Assert::assertSame([
            '-' => ['X is rested', 'X est épuisé'],
            'this_battle' => ['X: +N power until the end of the battle',
                'X : +N de puissance jusqu\'à la fin du combat'],
            // the first line of each duration the seventy games write, since one-piece E5/4.24.1 moved the CPU's draws
            'this_turn' => ['X gains [Unblockable] until the end of the turn',
                'X gagne [Imblocable] jusqu\'à la fin du tour'],
            'until_end_of_opponents_next_end_phase' => [
                'X cannot be rested until the end of Player 1\'s next End Phase',
                'X ne peut pas être épuisé jusqu\'à la fin de la prochaine phase de Fin de Player 1'],
            'until_end_of_opponents_next_turn' => [
                'Player 1: [On Play] effects negated until the end of Player 2\'s next turn',
                'Player 1 : effets [Jouée] annulés jusqu\'à la fin du prochain tour de Player 2'],
        ], $first('untilLines'), 'E5/4.21.1: the four durations the games write, and the lines without one');
        $forms = [];
        foreach (array_column($records, 'forms') as $one) {
            foreach ($one as $form => $count) {
                $forms[$form] = ($forms[$form] ?? 0) + $count;
            }
        }
        $names = array_keys($forms);
        sort($names);
        // one-piece E5/4.24.1: « cannot attack until … next End Phase » no longer posed, [Unblockable] now is
        Assert::assertSame([
            'cost', 'mark:cannot:attack/this_turn',
            'mark:cannot:rest/until_end_of_opponents_next_end_phase', 'mark:deferred:at_end_of_turn/this_turn',
            'mark:keyword:double_attack/this_turn', 'mark:keyword:rush/this_turn', 'mark:keyword:unblockable/this_turn',
            'mark:negate:all/this_turn',
            'mark:negate:on_play/until_end_of_opponents_next_turn', 'power/this_battle', 'power/this_turn', 'ready',
            'rest',
        ], $names);
        Assert::assertSame(['base_power', 'cannot', 'cost', 'deferred/player', 'keyword', 'negate', 'negate/player',
            'once_per_turn', 'power'], array_keys($first('ended')));
        Assert::assertGreaterThan(500, $sum('marks'));
        Assert::assertGreaterThan(0, $sum('marksPartial'), 'served in partial ranks too');
        $routes = $first('routes');
        Assert::assertSame(['don_deck>active', 'don_deck>rested', 'rested>active', 'rested>given'], array_keys($routes));
        Assert::assertNull($routes['don_deck>active']['card']);
        Assert::assertMatchesRegularExpression('/^s[01]-c\d\d$/', (string) $routes['rested>given']['card']);
        Assert::assertSame([
            'effect.don_add' => ['Player 1 add N DON!!', 'Player 1 ajoute N DON!!'],
            'effect.don_give' => ['Player 1 give N rested DON!! to X', 'Player 1 donne N DON!! épuisée(s) à X'],
            'effect.don_ready' => ['Player 1 set N DON!! active', 'Player 1 redresse N DON!!'],
        ], $first('donLines'));
        if ('1' === getenv('ONEPIECE_VALUES_MEASURE')) {
            $path = dirname(__DIR__, 6) . '/var/onepiece/effect-values-measure.json';
            $measure = ['ranks' => $sum('ranks'), 'partial' => $sum('partial'), 'posed' => $sum('posed'),
                'dons' => $sum('dons'), 'marks' => $sum('marks'), 'ends' => $sum('ends'), 'forms' => $forms,
                'untils' => self::untils($records), 'untilLines' => $first('untilLines')];
            file_put_contents($path, json_encode($measure) . "\n");
        }
        Assert::assertSame(20244, $sum('ranks'));
    }

    /**
     * The form of a move this fiche poses — `power/this_turn`, `mark:keyword:rush/this_turn`, `rest` —, null for any
     * other (a `rest` of an attack, the Counter's `power`, an `[Once Per Turn]`).
     *
     * @param array<string, mixed> $fields
     */
    public static function form(string $kind, ?string $verb, array $fields): ?string
    {
        $used = 'once_per_turn' === ($fields['modifies'] ?? null);
        if (null === $verb || !in_array($kind, self::POSED, true) || $used) {
            return null;
        }

        return match ($kind) {
            'mark' => 'mark:' . $fields['modifies'] . ':' . $fields['name'] . '/' . $fields['until'],
            'power' => 'power/' . $fields['until'],
            default => $kind,
        };
    }

    /** Whether the rank poses a form of this fiche — `form()` of one of its moves. */
    public static function poses(StepMoves $moves): bool
    {
        foreach ($moves->moves as $move) {
            if (null !== self::form($move->kind->value, $move->verb, $move->fields)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array<string, mixed>> the moves this fiche poses, as `$viewer` is served them */
    public static function posed(StepMoves $moves, ?int $viewer): array
    {
        return array_values(array_filter(
            $moves->served(new StepNames($viewer)),
            static fn (array $move): bool => in_array($move['kind'], self::POSED, true)
                && 'once_per_turn' !== ($move['modifies'] ?? null),
        ));
    }

    /**
     * @return list<array<string, mixed>> the `don` moves of the DON!! an effect moves (E5/4.22), as `$viewer` is
     *     served them — not those of a card that leaves the field
     */
    public static function dons(StepMoves $moves, ?int $viewer): array
    {
        $served = $moves->served(new StepNames($viewer));
        $dons = [];
        foreach ($moves->moves as $index => $move) {
            if (StepMoveKind::Don === $move->kind && str_starts_with((string) $move->verb, 'don_')) {
                $dons[] = $served[$index];
            }
        }

        return $dons;
    }

    /** The line, its subject the first seat's, its card `X`, an amount `N` unless kept. */
    public static function first(JournalEntry $line, bool $amount = true): JournalEntry
    {
        $value = (string) ($line->params['amount'] ?? '');

        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            ...isset($line->params['subject']) ? ['subject' => self::NAMES[0]] : [],
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
            ...$amount && isset($line->params['amount']) ? ['amount' => $value[0] . 'N'] : [],
        ]);
    }

    /** @return list<string> the line in English then in French */
    public static function texts(JournalEntry $line): array
    {
        return array_map(static function (string $locale) use ($line): string {
            $translator = new Translator($locale);
            $translator->addLoader('yaml', new YamlFileLoader());
            foreach (['en', 'fr'] as $one) {
                $translator->addResource('yaml', sprintf(self::POOL, $one), $one, JournalText::DOMAIN . '+intl-icu');
            }

            return (string) (new JournalText($translator))->text($line);
        }, ['en', 'fr']);
    }

    /** Each form said in full with its line; the moves the same to the three readers, pure, a player's mark empty. */
    private function posedRank(DraftRank $rank): void
    {
        [$at, $moves] = [$rank->at, $rank->read()];
        Assert::assertFalse($moves->partial, $at);
        foreach (RankLines::of(1, $rank->before, $moves, $rank->fact, self::NAMES, $rank->after) as $line) {
            if (!in_array($line->key, self::KEYS, true)) {
                continue;
            }
            $this->lines[$line->key] ??= self::texts(self::first($line));
            // E5/4.21.2: a duration written as it ends this turn is counted apart, `until>label`
            $until = (string) ($line->params['until'] ?? '-')
                . (isset($line->params['until_label']) ? '>' . $line->params['until_label'] : '');
            $this->untils[$line->key . '/' . $until] = ($this->untils[$line->key . '/' . $until] ?? 0) + 1;
            $this->untilLines[$until] ??= self::texts(self::first($line));
        }
        $served = array_map(static fn (?int $viewer): array => self::posed($moves, $viewer), [null, 0, 1]);
        Assert::assertSame($served[0], self::posed($moves, null), $at . ': pure');
        Assert::assertSame($served[0], $served[1], $at);
        Assert::assertSame($served[0], $served[2], $at);
        foreach ($served[0] as $move) {
            if ('mark' === $move['kind'] && isset($move['player'])) {
                Assert::assertSame([], $move['cards'], $at);
            }
            if (in_array($move['kind'], ['power', 'cost'], true)) {
                Assert::assertArrayHasKey('until', $move, $at);
            }
        }
    }

    /** E5/4.22 — each route of a DON!! the game plays, its line, the same to every reader. */
    private function donRank(DraftRank $rank): void
    {
        [$at, $before, $after, $fact, $moves] = [$rank->at, $rank->before, $rank->after, $rank->fact, $rank->read()];
        Assert::assertNull($fact, $at);
        $served = array_map(static fn (?int $viewer): array => self::dons($moves, $viewer), [null, 0, 1]);
        Assert::assertSame($served[0], self::dons($moves, null), $at . ': pure');
        Assert::assertSame($served[0], $served[1], $at);
        Assert::assertSame($served[0], $served[2], $at);
        $effect = $before->resolution->current?->effect->seat ?? $after->resolution->current?->effect->seat;
        foreach ($served[0] as $move) {
            Assert::assertSame($effect, $move['seat'], $at . ': the DON!! are the effect\'s seat\'s');
            $this->routes[$move['from'] . '>' . $move['to']] ??= $move;
        }
        foreach (RankLines::of(1, $before, $moves, $fact, self::NAMES, $after) as $line) {
            if (str_starts_with($line->key, 'effect.don_') && !isset($this->donLines[$line->key])) {
                $this->donLines[$line->key] = self::texts(self::counted($line));
            }
        }
    }

    /**
     * 10.2.13 — an `[Once Per Turn]` used, served beside its effect.
     *
     * @param list<array<string, mixed>> $served
     */
    private static function marks(string $at, array $served): void
    {
        foreach ($served as $index => $move) {
            // E5/5.2.7: a rank may serve another effect's `mark` beside it (a `cannot`, EB05-010's rank of the K.O.)
            if ('mark' !== $move['kind'] || 'once_per_turn' !== $move['modifies']) {
                continue;
            }
            Assert::assertSame('this_turn', $move['until'], $at);
            $effect = $served[$index - 1] ?? null;
            if ('effect' === ($effect['kind'] ?? null) && $effect['card'] === $move['cards'][0]['card']) {
                Assert::assertSame($effect['effect'], $move['name'], $at);
            }
        }
    }

    /**
     * E5/4.21.1 — the lines of this fiche by key and duration, summed over `$records` (`-` a line without one).
     *
     * @param array<string, array<string, mixed>> $records
     *
     * @return array<string, int>
     */
    public static function untils(array $records): array
    {
        $untils = [];
        foreach (array_column($records, 'untils') as $one) {
            foreach ($one as $form => $count) {
                $untils[$form] = ($untils[$form] ?? 0) + $count;
            }
        }
        ksort($untils);

        return $untils;
    }

    /** The line, its subject the first seat's, its card `X`, its count `N`. */
    private static function counted(JournalEntry $line): JournalEntry
    {
        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            'subject' => self::NAMES[0],
            'count' => 'N',
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
        ]);
    }
}
