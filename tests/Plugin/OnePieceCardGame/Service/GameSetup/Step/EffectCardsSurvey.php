<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalEntry;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\JournalText;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Journal\RankLines;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\EffectVerbs;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepNames;
use PHPUnit\Framework\Assert;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

/**
 * One-piece E5/4.20 — the cards an effect moves (`EffectCards`, `EffectCardLines`), on the ranks of a game of the
 * protocol, the engine's artefacts read (`EffectCardsTest` keeps the verbs no game plays):
 *
 * - every imposed rank of an effect that changes nothing but card places (and the resolution) is said in full, each
 *   card by its reason — a K.O. before its move, the DON!! of a Character K.O.'d rested between the two —, and no rank
 *   said in full before is `partial` now;
 * - each move is served as each reader may see it, each line written in English and in French;
 * - a card a search reveals is shown to both seats before its move (E5/4.20.1); « up to 1 » with no card chosen, and a
 *   search without reveal, serve no `reveal`.
 *
 * Over the seventy games: no rank regressed and fewer `partial`, the nine routes, the eleven lines, each case seen at
 * least once, and the measures `ONEPIECE_CARDS_MEASURE`.
 */
final class EffectCardsSurvey implements DraftSurvey
{
    public const array NAMES = ['Player 1', 'Player 2'];
    private const string POOL = __DIR__
        . '/../../../../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_journal+intl-icu.%s.yaml';

    /** @var array<string, int> */
    private array $counts = ['ranks' => 0, 'before' => 0, 'after' => 0, 'regressed' => 0, 'said' => 0, 'koDon' => 0,
        'reveals' => 0, 'none' => 0, 'unrevealed' => 0];

    /** @var array<string, true> */
    private array $routes = [];

    /** @var array<string, true> */
    private array $checked = [];

    /** @var array<string, list<string>> the first line of each key, English then French */
    private array $lines = [];

    public function rank(DraftRank $rank): void
    {
        [$old, $new] = [$rank->plain(), $rank->read()];
        $this->counts['ranks'] += 1;
        $this->counts['before'] += $old->partial ? 1 : 0;
        $this->counts['after'] += $new->partial ? 1 : 0;
        $this->counts['regressed'] += !$old->partial && $new->partial ? 1 : 0;
        if (!self::said($old, $new)) {
            return;
        }
        ++$this->counts['said'];
        $this->inFull($rank);
        $this->koDon($rank);
        $this->readers($rank);
        $this->lines($rank);
        $this->reveal($rank);
        $this->noReveal($rank);
    }

    public function record(): array
    {
        return [...$this->counts, 'routes' => array_keys($this->routes), 'checked' => array_keys($this->checked),
            'lines' => $this->lines];
    }

    public static function compare(array $records): void
    {
        $sum = static fn (string $key): int => array_sum(array_column($records, $key));
        Assert::assertSame(0, $sum('regressed'), 'a rank said in full before stays so');
        Assert::assertLessThan($sum('before'), $sum('after'));
        $routes = array_unique(array_merge(...array_column($records, 'routes')));
        sort($routes);
        // E5/5.2.3: `deck>life@bottom` — EB05-010's Life card added to a Life left empty (ZoneOrder#bloc)
        // E5/5.2.6: `outside>character@` — a [Déclenchement] « Play this card »; `outside>trash@` — its card once done
        Assert::assertSame(['character>trash@', 'deck>deck@bottom', 'deck>hand@', 'deck>life@bottom', 'deck>life@top',
            'deck>trash@', 'hand>character@', 'hand>trash@', 'life>hand@', 'outside>character@', 'outside>trash@',
            'trash>character@'], $routes);
        Assert::assertGreaterThan(0, $sum('koDon'), 'No Character K.O.\'d by an effect with DON!!.');
        $checked = array_flip(array_merge(...array_column($records, 'checked')));
        Assert::assertArrayHasKey('deck>hand hidden', $checked);
        Assert::assertArrayHasKey('deck>trash', $checked);
        self::compareLines($records);
        Assert::assertGreaterThan(0, $sum('reveals'));
        Assert::assertGreaterThan(0, $sum('none'));
        Assert::assertGreaterThan(0, $sum('unrevealed'));
        if ('1' === getenv('ONEPIECE_CARDS_MEASURE')) {
            $directory = dirname(__DIR__, 6) . '/var/onepiece/';
            file_put_contents($directory . 'search-reveal-measure.json', json_encode(['ranks' => $sum('reveals')])
                . "\n");
            file_put_contents($directory . 'search-unrevealed-measure.json', json_encode([
                'nothingChosen' => $sum('none'), 'searchedWithoutReveal' => $sum('unrevealed'),
            ]) . "\n");
            file_put_contents($directory . 'effect-cards-measure.json', json_encode(['ranks' => $sum('ranks'),
                'partialBefore' => $sum('before'), 'partialAfter' => $sum('after'), 'said' => $sum('said')]) . "\n");
        }
        Assert::assertGreaterThan(0, $sum('ranks'));
    }

    /**
     * Whether the artefacts say the rank in full where it was `partial` without them — and it says nothing an effect
     * poses (E5/4.21) nor a DON!! it moves (E5/4.22), which are `EffectValuesSurvey`'s.
     */
    public static function said(StepMoves $old, StepMoves $new): bool
    {
        return $old->partial && !$new->partial && !self::poses($new);
    }

    public static function line(GameState $before, GameState $after, StepMoves $moves, string $key): JournalEntry
    {
        foreach (RankLines::of(1, $before, $moves, null, self::NAMES, $after) as $line) {
            if ($key === $line->key) {
                return $line;
            }
        }
        Assert::fail('No line ' . $key);
    }

    /** The line, its subject the first seat's, its card `X`, its window `W`: what the expected texts write. */
    public static function first(JournalEntry $line): JournalEntry
    {
        return new JournalEntry($line->sequence, $line->turn, $line->seat, $line->key, [
            ...$line->params,
            ...isset($line->params['subject']) ? ['subject' => self::NAMES[0]] : [],
            ...isset($line->params['number']) ? ['cardname' => 'X'] : [],
            ...isset($line->params['window']) ? ['window' => 'W'] : [],
            ...isset($line->params['count']) ? ['count' => 1] : [],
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

    /** Said in full by an imposed rank; a Character trashed from the field after its K.O. */
    private function inFull(DraftRank $rank): void
    {
        Assert::assertNull($rank->fact, $rank->at);
        $served = $rank->read()->served(new StepNames(null));
        $kinds = array_column($served, 'kind');
        foreach ($served as $index => $move) {
            if ('move' === $move['kind']) {
                $route = $move['from']['zone'] . '>' . $move['to']['zone'] . '@' . ($move['position'] ?? '');
                $this->routes[$route] = true;
                if ('character' === $move['from']['zone'] && 'trash' === $move['to']['zone']) {
                    Assert::assertContains('ko', array_slice($kinds, 0, $index), $rank->at . ': ko before its move');
                }
            }
        }
    }

    /** The DON!! of a Character K.O.'d by an effect rest between its K.O. and its move. */
    private function koDon(DraftRank $rank): void
    {
        $served = $rank->read()->served(new StepNames(null));
        // the `effect` and the `[Once Per Turn]` mark of its card beside it (one-piece E5/4.24.1: the one rank of the
        // seventy games that plays it since the CPU's draws moved is an effect of a card that marks)
        $kinds = array_values(array_filter(array_column($served, 'kind'), static fn (string $kind): bool => !in_array(
            $kind,
            ['effect', 'mark'],
            true,
        )));
        if (['ko', 'don', 'move'] !== $kinds) {
            return;
        }
        ++$this->counts['koDon'];
        $don = array_values(array_filter($served, static fn (array $move): bool => 'don' === $move['kind']))[0];
        Assert::assertSame(['given', 'rested'], [$don['from'], $don['to']], $rank->at);
    }

    /** Each move served as each reader may see it. */
    private function readers(DraftRank $rank): void
    {
        [$at, $moves] = [$rank->at, $rank->read()];
        foreach ([0, 1] as $viewer) {
            $served = $moves->served(new StepNames($viewer));
            Assert::assertSame($served, $moves->served(new StepNames($viewer)), $at . ': pure');
            foreach ($served as $move) {
                if ('move' !== $move['kind']) {
                    continue;
                }
                $route = $move['from']['zone'] . '>' . $move['to']['zone'];
                $secret = in_array($move['to']['zone'], ['hand', 'deck', 'life'], true);
                if ($viewer === $move['to']['seat'] && $secret && 'hand' !== $move['to']['zone']) {
                    continue; // a card placed face down: whether its owner sees it is OnePieceHiddenCards'
                }
                $hidden = $viewer !== $move['to']['seat'] && $secret;
                Assert::assertSame($hidden, true === ($move['hidden'] ?? false), $at . ' ' . $route);
                if ($hidden) {
                    Assert::assertMatchesRegularExpression('/^s\d-(hand|deck|life)-\d\d$/', $move['card'], $at);
                }
                if ('deck>trash' === $route && $viewer !== $move['to']['seat']) {
                    Assert::assertMatchesRegularExpression('/^s\d-deck-\d\d$/', (string) $move['revealed'], $at);
                }
                $this->checked[$route . ($hidden ? ' hidden' : '')] = true;
            }
        }
    }

    /** The first line of each key, in both languages, none of a draw naming its card. */
    private function lines(DraftRank $rank): void
    {
        foreach (RankLines::of(1, $rank->before, $rank->read(), null, self::NAMES, $rank->after) as $line) {
            if (!str_starts_with($line->key, 'effect.') || isset($this->lines[$line->key])) {
                continue;
            }
            $this->lines[$line->key] = self::texts(self::first($line));
            if (isset($line->params['number'])) {
                Assert::assertNotSame('effect.draw', $line->key, $rank->at);
            }
        }
    }

    /**
     * One-piece E5/4.20.1 — « reveal up to 1 … and add it to your hand » (`OP17-089`, `OP09-095`): on every real rank
     * that adds such a card, its `reveal` stands before its move, its number served to both seats, and each reader
     * names it as the move that follows does — by identity, or by its place in the hand for the other seat.
     */
    private function reveal(DraftRank $rank): void
    {
        [$at, $moves] = [$rank->at, $rank->read()];
        $whole = $moves->served(new StepNames(null));
        $reveals = array_values(array_filter($whole, static fn (array $move): bool => 'reveal' === $move['kind']
            && 'deck' === $move['from']['zone']));
        if ([] === $reveals) {
            return;
        }
        ++$this->counts['reveals'];
        $owner = $reveals[0]['seat'];
        foreach ([null, 0, 1] as $viewer) {
            $served = $moves->served(new StepNames($viewer));
            $index = (int) array_search('reveal', array_column($served, 'kind'), true);
            $reveal = $served[$index];
            Assert::assertSame(['seat' => $owner, 'zone' => 'deck'], $reveal['from'], $at);
            Assert::assertSame(array_column($reveals[0]['cards'], 'number'), array_column($reveal['cards'], 'number'));
            foreach ($reveal['cards'] as $card) {
                $move = self::following($served, $index, $card['card']);
                Assert::assertSame(['deck', 'hand'], [$move['from']['zone'], $move['to']['zone']], $at);
                $other = null !== $viewer && $viewer !== $owner;
                Assert::assertSame($other, true === ($move['hidden'] ?? false), $at);
                if ($other) {
                    Assert::assertMatchesRegularExpression('/^s\d-hand-\d\d$/', $card['card'], $at);
                }
            }
        }
        $line = self::line($rank->before, $rank->after, $moves, 'effect.reveal');
        Assert::assertSame($reveals[0]['cards'][0]['number'], $line->params['number'], $at);
        Assert::assertSame(['Player 1 reveal X', 'Player 1 révèle X'], self::texts(self::first($line)));
        self::line($rank->before, $rank->after, $moves, 'effect.search');
    }

    /**
     * « Up to 1 » with no card chosen reveals nothing; a card the effect adds from the deck that no `reveal` designated
     * (« look at 5 … add up to 1 card to your hand », a draw) is served as before, hidden from the other seat.
     */
    private function noReveal(DraftRank $rank): void
    {
        [$at, $before, $moves] = [$rank->at, $rank->before, $rank->read()];
        $kinds = array_column($moves->served(new StepNames(null)), 'kind');
        $verbs = self::instructionVerbs($rank->texts, $before);
        foreach ($before->resolution->current->designated ?? [] as $node => $ids) {
            $reveal = 'reveal' === ($verbs[substr($node, 0, (int) strrpos($node, '.'))] ?? null);
            if ($reveal && [] === $ids && !in_array('move', $kinds, true)) {
                Assert::assertNotContains('reveal', $kinds, $at);
                ++$this->counts['none'];
            }
        }
        foreach ($moves->moves as $move) {
            $revealing = EffectVerbs::of($rank->texts, $before, $rank->after)->revealing((string) $move->card);
            if ('search' !== $move->verb || $revealing) {
                continue;
            }
            Assert::assertNotContains('reveal', $kinds, $at);
            $theirs = $move->toArray(new StepNames(1 - (int) $move->fields['to']['seat']));
            Assert::assertTrue($theirs['hidden'], $at);
            ++$this->counts['unrevealed'];
        }
    }

    /**
     * The first text of each key over the seventy games, in the order they are played, and the eleven expected.
     *
     * @param array<string, array<string, mixed>> $records
     */
    private static function compareLines(array $records): void
    {
        $keys = [];
        foreach ($records as $record) {
            $keys += $record['lines'];
        }
        ksort($keys);
        Assert::assertSame([
            'effect.discard' => ['Player 1 trash 1 card from hand', 'Player 1 défausse 1 carte de sa main'],
            'effect.draw' => ['Player 1 draw 1 card', 'Player 1 pioche 1 carte'],
            'effect.ko' => ['X is K.O.\'d', 'X est mis K.O.'],
            'effect.life_add' => ['Player 1 add 1 card to Life', 'Player 1 ajoute 1 carte à sa Vie'],
            'effect.life_take' => ['Player 1 take 1 Life card', 'Player 1 prend 1 carte de Vie'],
            'effect.mill' => ['Player 1 trash 1 card from the deck', 'Player 1 défausse 1 carte du deck'],
            'effect.play' => ['Player 1 play X by an effect', 'Player 1 joue X par un effet'],
            'effect.resolve' => ['X: W', 'X : W'],
            'effect.reveal' => ['Player 1 reveal X', 'Player 1 révèle X'],
            'effect.search' => ['Player 1 add 1 card from the deck to hand',
                'Player 1 ajoute 1 carte du deck à sa main'],
            'effect.to_deck_count' => ['Player 1 place 1 card in the deck', 'Player 1 place 1 carte dans le deck'],
        ], $keys);
    }

    /**
     * @param list<array<string, mixed>> $served
     *
     * @return array<string, mixed> the first move of `$card` after `$index`
     */
    private static function following(array $served, int $index, string $card): array
    {
        foreach (array_slice($served, $index + 1) as $move) {
            if ('move' === $move['kind'] && $card === $move['card']) {
                return $move;
            }
        }
        Assert::fail('No move of ' . $card . ' after its reveal.');
    }

    /** @return array<string, string> the instructions of the effect current in `$state`, by id, and their verb */
    private static function instructionVerbs(CompiledTexts $texts, GameState $state): array
    {
        $current = $state->resolution->current;
        $verbs = [];
        foreach (null === $current ? [] : $texts->effects($current->effect->number) as $effect) {
            $walk = static function (array $data) use (&$walk, &$verbs): void {
                if (is_string($data['id'] ?? null) && is_string($data['verb'] ?? null)) {
                    $verbs[$data['id']] = $data['verb'];
                }
                foreach ($data as $value) {
                    if (is_array($value)) {
                        $walk($value);
                    }
                }
            };
            $walk($effect->node->data);
        }

        return $verbs;
    }

    /** Whether the rank also says what an effect poses (E5/4.21) or the DON!! it moves (E5/4.22). */
    private static function poses(StepMoves $moves): bool
    {
        foreach ($moves->moves as $move) {
            $mark = StepMoveKind::Mark === $move->kind && 'once_per_turn' !== $move->fields['modifies'];
            $dons = ['don_add', 'don_return', 'don_give', 'don_ready', 'don_rest'];
            if ($mark || in_array($move->verb, ['rest', 'ready', 'power', 'cost', 'count', ...$dons], true)) {
                return true;
            }
        }

        return false;
    }
}
