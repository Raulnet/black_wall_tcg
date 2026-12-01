<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\OnePieceHiddenCards;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\CostSteps;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Assert;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.23 — the answer to an effect that asks (`AnswerSteps`, `AnswerLines`), on the ranks of a game of the
 * protocol (`AnswerStepsTest` keeps what no game plays):
 *
 * - every `respond_to_effect` whose rank changes nothing but the resolution is said in full — `choose` for the cards it
 *   designates, nothing for a refusal or an option, then its `effect` moves —, and every « Yes » to a « You may … : »
 *   cost whose cost's moves say the change (E5/4.24); any other stays `partial`;
 * - each answer writes its line in English and in French; a card chosen from a secret zone is its place to the seat
 *   that does not see it.
 *
 * Over the seventy games: more than a thousand answers said in full, at least one cost paid, at least one answer to a
 * replacement said in full (E5/4.27), the eight keys of their lines, at least one card chosen from a secret zone, and
 * the measure `ONEPIECE_ANSWER_MEASURE`.
 */
final class AnswerSurvey implements DraftSurvey
{
    public const array NAMES = ['Player 1', 'Player 2'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** The line of each answer, its card named `X` — English then French. */
    private const array TEXTS = [
        'effect.choose' => ['Player 1 choose X', 'Player 1 choisit X'],
        'effect.choose_count' => ['Player 1 choose %d cards', 'Player 1 choisit %d cartes'],
        'effect.choose_nothing' => ['Player 1 choose nothing', 'Player 1 ne choisit rien'],
        'effect.decline' => ['Player 1 decline the effect of X', 'Player 1 refuse l\'effet de X'],
        'effect.decline_cost' => ['Player 1 do not pay the cost of X', 'Player 1 ne paie pas le coût de X'],
        'effect.option' => ['Player 1 choose option %d', 'Player 1 choisit l\'option %d'],
        'effect.pay_cost' => ['Player 1 pay the cost of X', 'Player 1 paie le coût de X'],
        'effect.replace' => ['X: instead of %s', 'X : à la place %s'],
    ];

    /** The fact a replacement takes the place of, as `effect.replace` names it (E5/4.27.1) — English then French. */
    private const array INSTEAD = [
        'ko' => ['the K.O.', 'du K.O.'],
        'leave' => ['leaving the field', 'de quitter le terrain'],
        'damage' => ['the damage', 'des dégâts'],
    ];

    private int $ranks = 0;

    private int $partial = 0;

    private int $said = 0;

    private int $secret = 0;

    private int $paid = 0;

    private int $replaced = 0;

    private int $knocked = 0;

    /** @var array<string, true> */
    private array $keys = [];

    public function rank(DraftRank $rank): void
    {
        $moves = $rank->plain();
        [$this->ranks, $this->partial] = [$this->ranks + 1, $this->partial + ($moves->partial ? 1 : 0)];
        $fact = $rank->fact;
        if (null === $fact || !in_array($fact->kind, ['respond_to_effect', 'order_effects'], true)) {
            return;
        }
        $this->saidInFull($rank, $fact);
        $this->line($rank, $fact);
        $this->secret($rank, $fact);
    }

    public function record(): array
    {
        return ['ranks' => $this->ranks, 'partial' => $this->partial, 'said' => $this->said,
            'secret' => $this->secret, 'paid' => $this->paid,
            'replaced' => $this->replaced, 'knocked' => $this->knocked, 'keys' => array_keys($this->keys)];
    }

    public static function compare(array $records): void
    {
        $sum = static fn (string $key): int => array_sum(array_column($records, $key));
        Assert::assertGreaterThan(1000, $sum('said'));
        $keys = array_unique(array_merge(...array_column($records, 'keys')));
        sort($keys);
        Assert::assertSame(['effect.choose', 'effect.choose_count', 'effect.choose_nothing', 'effect.decline',
            'effect.decline_cost', 'effect.option', 'effect.pay_cost', 'effect.replace'], $keys);
        Assert::assertGreaterThan(0, $sum('replaced'), 'No answer to a replacement said in full.');
        Assert::assertGreaterThan(0, $sum('knocked'), 'No K.O. said after its replacement declined.');
        Assert::assertGreaterThan(0, $sum('paid'), 'No « You may … : » cost paid said in full.');
        Assert::assertGreaterThan(0, $sum('secret'), 'No card chosen from a secret zone.');
        if ('1' === getenv('ONEPIECE_ANSWER_MEASURE')) {
            $path = dirname(__DIR__, 6) . '/var/onepiece/answer-measure.json';
            file_put_contents($path, json_encode(['ranks' => $sum('ranks'), 'partial' => $sum('partial'),
                'replaced' => $sum('replaced'), 'knocked' => $sum('knocked')]) . "\n");
        }
        Assert::assertGreaterThan(0, $sum('ranks'));
    }

    /** An answer that changes only the resolution is said in full by what it chose; any other stays `partial`. */
    private function saidInFull(DraftRank $rank, StepFact $fact): void
    {
        $moves = $rank->plain();
        if (self::replacing($rank->before)) {
            $this->replacement($rank, $fact, $moves);

            return;
        }
        $cost = self::alone($rank->before, $rank->after) ? null : self::paid($rank, $fact);
        Assert::assertSame(!self::alone($rank->before, $rank->after) && null === $cost, $moves->partial, self::at(
            $rank,
            $fact,
        ));
        if ($moves->partial) {
            return;
        }
        if (null !== $cost) {
            ++$this->paid;
            $served = array_values(array_filter(
                $moves->served(new StepNames(null)),
                static fn (array $move): bool => !in_array($move['kind'], ['effect', 'mark'], true),
            ));
            Assert::assertSame($cost, $served, self::at($rank, $fact));
            // E5/4.24.1, ADR 0484 point 5 — the cost's moves first, then its `effect` (its `[Once Per Turn]` mark
            // after)
            $kinds = array_values(array_diff(array_column($moves->served(new StepNames(null)), 'kind'), ['mark']));
            Assert::assertSame([...array_column($cost, 'kind'), 'effect'], $kinds, self::at($rank, $fact));

            return;
        }
        ++$this->said;
        $served = $moves->served(new StepNames(null));
        $chooses = RequestKind::Target === $rank->before->pending?->kind && [] !== $fact->cards;
        $cards = array_map(static fn (string $card): array => ['card' => $card], $fact->cards);
        $expected = $chooses ? [['kind' => 'choose', 'seat' => $fact->seat, 'cards' => $cards,
            ...self::top($fact)]] : [];
        $others = array_values(array_filter($served, static fn (array $move): bool => !in_array(
            $move['kind'],
            ['effect', 'mark', 'rest', 'ready', 'power', 'cost'], // what an effect posed: E5/4.21
            true,
        )));
        Assert::assertSame($expected, $others, self::at($rank, $fact));
    }

    /**
     * E5/4.24 — the moves of a « You may … : » cost answered « Yes », when that is what changed the state: the cost's
     * own ([`CostSteps`](../../../../../../src/Plugin/OnePieceCardGame/Service/GameSetup/Step/CostSteps.php)) but its
     * marks, null for any other answer.
     *
     * @return list<array<string, mixed>>|null
     */
    private static function paid(DraftRank $rank, StepFact $fact): ?array
    {
        if ('apply' !== $fact->option || RequestKind::Choice !== $rank->before->pending?->kind) {
            return null;
        }
        $cost = CostSteps::of($rank->before, $rank->after);
        if (null === $cost) {
            return null;
        }
        $served = array_map(static fn (StepMove $move): array => $move->toArray(new StepNames(null)), $cost);

        return array_values(array_filter($served, static fn (array $move): bool => 'mark' !== $move['kind']));
    }

    /**
     * E5/4.27 — every answer to a replacement of the protocol is said in full: applied, its `replace` before the moves
     * of its action; declined or a card designated, no `replace`.
     */
    private function replacement(DraftRank $rank, StepFact $fact, StepMoves $moves): void
    {
        Assert::assertFalse($moves->partial, self::at($rank, $fact));
        ++$this->replaced;
        $served = array_values(array_filter(
            $moves->served(new StepNames(null)),
            static fn (array $move): bool => 'effect' !== $move['kind'] && 'mark' !== $move['kind'],
        ));
        $replace = array_values(array_filter($served, static fn (array $move): bool => 'replace' === $move['kind']));
        if (1 !== preg_match('/^t\d+$/', (string) $fact->option)) {
            Assert::assertSame([], $replace, self::at($rank, $fact));

            return;
        }
        $instead = null !== $rank->before->resolution->knockOut
            ? (null === $rank->before->resolution->knockOut->to ? 'ko' : 'leave') : 'damage';
        Assert::assertSame([['kind' => 'replace', 'seat' => $fact->seat, 'card' => $fact->cards[0],
            'effect' => $fact->option, 'instead' => $instead]], [$served[0]], self::at($rank, $fact));
    }

    /** Whether a K.O. or a damage waits for its replacement in `$state`. */
    private static function replacing(GameState $state): bool
    {
        return null !== $state->resolution->knockOut || 'asked' === $state->battle?->replacement;
    }

    /** Each answer writes its line in both languages. */
    private function line(DraftRank $rank, StepFact $fact): void
    {
        $moves = $rank->plain();
        $lines = RankLines::of(1, $rank->before, $moves, $fact, self::NAMES, $rank->after);
        $line = $lines[0];
        $this->knockedOut($rank, $fact, $lines);
        if ($moves->partial) {
            Assert::assertSame([$fact->kind, null], [$line->key, $line->params['cardname'] ?? null], $rank->at);

            return;
        }
        $this->keys[$line->key] = true;
        if (!isset(self::TEXTS[$line->key])) {
            Assert::assertContains($fact->option, ['apply', null], self::at($rank, $fact)); // no template: the admission

            return;
        }
        $count = $line->params['count'] ?? null;
        $texts = 'effect.choose_count' === $line->key && 1 === $count
            ? ['Player 1 choose 1 card', 'Player 1 choisit 1 carte'] : self::TEXTS[$line->key];
        $holes = 'effect.replace' === $line->key ? self::INSTEAD[(string) $line->params['instead']] : [$count, $count];
        Assert::assertSame(
            array_map(static fn (string $text, mixed $hole): string => sprintf($text, $hole), $texts, $holes),
            self::texts(self::first($line)),
            $rank->at,
        );
    }

    /**
     * E5/4.27.1, ADR 0486 point 4 — a replacement declined whose K.O. then happens in the rank writes two lines: the
     * refusal, then `battle.ko` (in battle) or `effect.ko` (by an effect), the Character K.O.'d its owner's.
     *
     * @param list<JournalEntry> $lines
     */
    private function knockedOut(DraftRank $rank, StepFact $fact, array $lines): void
    {
        $ko = $rank->before->resolution->knockOut;
        $happened = null !== $ko && null === $ko->to && 'decline' === $fact->option
            && !in_array($ko->card, $rank->after->seat($ko->seat)->zone(ZoneKind::Character)->ids(), true);
        if (!$happened) {
            Assert::assertNotContains('battle.ko', array_column($lines, 'key'), $rank->at);

            return;
        }
        ++$this->knocked;
        Assert::assertSame(
            ['effect.decline', null === $ko->byEffectOf ? 'battle.ko' : 'effect.ko'],
            array_column($lines, 'key'),
            $rank->at,
        );
        Assert::assertSame([$fact->seat, $ko->seat], array_column($lines, 'seat'), $rank->at);
    }

    /** A card chosen from a secret zone is its place to the seat that does not see it. */
    private function secret(DraftRank $rank, StepFact $fact): void
    {
        $moves = $rank->plain();
        $other = 1 - $fact->seat;
        $hidden = OnePieceHiddenCards::for($rank->before, $other);
        $secret = array_values(array_filter($fact->cards, $hidden->hides(...)));
        if ($moves->partial || [] === $secret) {
            return;
        }
        ++$this->secret;
        $mine = $moves->served(new StepNames($fact->seat));
        $theirs = $moves->served(new StepNames($other));
        Assert::assertCount(count($fact->cards), $mine[0]['cards'], $rank->at);
        $own = OnePieceHiddenCards::for($rank->before, $fact->seat);
        foreach ($fact->cards as $at => $card) {
            // a card the seat chooses without seeing it — its own face-down Life card — is its place to it too
            $placed = isset($mine[0]['cards'][$at]['hidden']);
            Assert::assertSame($placed ? $own->name($card) : $card, $mine[0]['cards'][$at]['card'], $rank->at);
            Assert::assertTrue(!$placed || $own->hides($card), $rank->at);
        }
        Assert::assertSame(
            array_map(static fn (string $card): array => $hidden->hides($card)
            ? ['card' => $hidden->name($card), 'hidden' => true] : ['card' => $card], $fact->cards),
            $theirs[0]['cards'],
            $rank->at,
        );
        Assert::assertSame($moves->served(new StepNames($other)), $theirs, 'pure');
    }

    /** The rank changes nothing but the resolution and the request, no replacement around it — read independently. */
    private static function alone(GameState $before, GameState $after): bool
    {
        $keys = ['resolution' => true, 'pending' => true, 'policyPicks' => true, 'effects' => true];
        $replacing = null !== $before->resolution->knockOut || null !== $after->resolution->knockOut
            || 'asked' === $before->battle?->replacement;
        $kept = $before->effects->toArray();
        $posed = $kept === array_slice($after->effects->toArray(), 0, count($kept)); // E5/4.21: effects posed

        return !$replacing && [] === $after->resolution->revealed && $posed
            && self::still(array_diff_key($before->toArray(), $keys))
            === self::still(array_diff_key($after->toArray(), $keys));
    }

    /**
     * E5/4.21 — `$state` without the side of the cards of the field, which `rest` and `ready` say.
     *
     * @param array<string, mixed> $state
     *
     * @return array<string, mixed>
     */
    private static function still(array $state): array
    {
        foreach ($state['seats'] as $index => $seat) {
            foreach (['leader', 'character', 'stage'] as $zone) {
                foreach ($seat['zones'][$zone] as $at => $card) {
                    unset($state['seats'][$index]['zones'][$zone][$at]['state']);
                }
            }
        }

        return $state;
    }

    /** @return array<string, int> */
    private static function top(StepFact $fact): array
    {
        return 1 === preg_match('/^top(\d+)$/', (string) $fact->option, $match) ? ['top' => (int) $match[1]] : [];
    }

    /** The line, its subject the first seat's: what `TEXTS` writes. */
    private static function first(JournalEntry $line): JournalEntry
    {
        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            'subject' => self::NAMES[0],
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
        ]);
    }

    /** @return list<string> the line in English then in French */
    private static function texts(JournalEntry $line): array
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

    private static function at(DraftRank $rank, StepFact $fact): string
    {
        $cards = implode(',', $fact->cards);

        return sprintf('%s: %s seat %d %s [%s]', $rank->at, $fact->kind, $fact->seat, $fact->option ?? '-', $cards);
    }
}
