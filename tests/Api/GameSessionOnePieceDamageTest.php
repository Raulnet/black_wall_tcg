<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Plugin\OnePieceCardGame\Game\State\EffectDuration;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Translation\LocaleSwitcher;

/**
 * One-piece E5/4.16 — the Damage step and the End of a battle in `projection.step` and `projection.journal`, on the
 * CPU game played through the Core's routes (seed 7, the game of the measures) and read rank by rank. The imposed rank
 * that ends a battle serves `clash` — its two powers those served at the rank before —, then the Life card taken
 * (its identity to its owner and without a seat, its place in the hand to the other seat) or the Character K.O.'d,
 * then `expire` — the power served back without the « this battle » effects —, and one line in both languages.
 *
 * Since E5/4.32 the rank that starts at the Attack step, neither a block nor a counter offered, is one of them
 * (`DamageSteps#attaque`): seed 7 rank 272 (an attack that fails), seed 3 ranks 110, 156 and 309 (a Life card taken).
 * The final blow ends the game and is `GameSessionOnePieceEndTest`'s. Since E5/5.2.3 a battle whose K.O. opens an
 * effect ends over two ranks (`walk()`): seed 3, OP17-012 at ranks 167 and 169.
 */
final class GameSessionOnePieceDamageTest extends WebTestCase
{
    use OnePieceSessions {
        tearDown as private rollBackSessions;
    }
    use OnePieceBattleRanks;

    private const int SEED = 7;
    private const array DAMAGE = ['%s take 1 damage', '%s subit 1 dégât'];

    protected function tearDown(): void
    {
        $this->entityManager()->clear();
        $this->rollBackSessions();
    }

    public function test_every_end_of_battle_of_the_cpu_game_serves_its_moves_and_its_line(): void
    {
        [$seen, $fromAttack, $examples] = $this->walk(self::SEED);

        self::assertSame(['damage' => 8, 'ko' => 1, 'failed' => 8], array_slice($seen, 0, 3), 'seed 7');
        self::assertSame([272 => 'failed'], $fromAttack, 'seed 7: the battle from the Attack step');
        self::assertSame(['held' => 0, 'lifted' => 0], array_slice($seen, 4), 'seed 7: no battle over two ranks');
        $this->writeExample('damage-example.json', ['seen' => $seen, 'first' => $examples]);
    }

    /** E5/4.32 — a direct battle that does not end the game, from the Attack step: a Life card taken, served. */
    public function test_a_direct_battle_from_the_attack_step_serves_its_damage(): void
    {
        [$seen, $fromAttack] = $this->walk(3);

        self::assertSame([110 => 'damage', 156 => 'damage', 309 => 'damage'], $fromAttack, 'seed 3');
        self::assertGreaterThanOrEqual(3, $seen['damage']);
        self::assertSame(['held' => 1, 'lifted' => 1], array_slice($seen, 4), 'seed 3: OP17-012, ranks 167 and 169');
        $this->writeExample('damage-from-attack-example.json', ['rank' => 110, 'spectator' => $this->step(110, null),
            'seat0' => $this->step(110, 0), 'seat1' => $this->step(110, 1), 'journal' => $this->journalOf(110)]);
    }

    /**
     * The CPU game of `$seed` read rank by rank: every rank that starts with `clash` and does not end the game is a
     * battle ended (`ended()`). Since E5/5.2.3 (`BattleEffectSteps#fin-du-combat`) a battle may end over two ranks
     * served without `partial`: the rank whose K.O. opens an effect serves its `clash` behind that `effect` and keeps
     * the battle at its End step (`held()`), a later rank resolves the effect and lifts the battle without a `clash`
     * (`lifted()`). Every other rank that lifts a battle stays `partial`.
     *
     * @return array{array<string, int>, array<int, string>, array<string, mixed>} what was seen by kind, the kind of
     *                                                                              each rank from the Attack step, the
     *                                                                              first example of each kind
     */
    private function walk(int $seed): array
    {
        $last = $this->play($seed);
        $seen = ['damage' => 0, 'ko' => 0, 'failed' => 0, 'expire' => 0, 'held' => 0, 'lifted' => 0];
        $fromAttack = [];
        $examples = [];
        $held = null;
        $before = $this->state(0);
        for ($rank = 1; $rank <= $last; ++$rank) {
            $after = $this->state($rank);
            $step = $this->step($rank, null);
            $over = 'game_over' === (end($step['moves'])['kind'] ?? null);
            if ($this->held($rank, $step, $before, $after)) {
                ++$seen['held'];
                $held = $after->battle?->toArray();
            } elseif (null !== $held && null !== $before->battle && null === $after->battle
                && !($step['partial'] ?? false)) {
                $this->lifted($rank, $step, $held, $before, $after);
                ++$seen['lifted'];
                $held = null;
            } elseif ('clash' === ($step['moves'][0]['kind'] ?? null) && !$over) {
                $kind = $this->ended($rank, $step, $before, $after);
                ++$seen[$kind];
                $seen['expire'] += count(array_filter($step['moves'], static fn (array $move): bool
                    => 'expire' === $move['kind']));
                if ('attack' === $before->battle?->toArray()['step']) {
                    $fromAttack[$rank] = $kind;
                }
                $examples[$kind] ??= [$rank => [
                    'spectator' => $step,
                    'seat0' => $this->step($rank, 0),
                    'seat1' => $this->step($rank, 1),
                    'journal' => $this->journalOf($rank),
                ]];
            } elseif (null !== $before->battle && null === $after->battle) {
                self::assertTrue($step['partial'] ?? false, sprintf('rank %d: a battle lifted otherwise', $rank));
            }
            $before = $after;
            $this->entityManager()->clear();
        }

        return [$seen, $fromAttack, $examples];
    }

    /**
     * E5/5.2.3, sous-cas 6 — the battle K.O.'s its target and an effect that K.O. opens waits at the End step: the
     * rank is served whole, its `effect` first (`EffectSteps#ordre`), then the `clash` read on the powers served
     * before and the K.O., and the battle stays at its End step.
     *
     * @param array<string, mixed> $step
     *
     * @return bool false for a rank that is not one
     */
    private function held(int $rank, array $step, GameState $before, GameState $after): bool
    {
        $kinds = array_column($step['moves'], 'kind');
        $at = array_search('clash', $kinds, true);
        if (!is_int($at) || in_array('game_over', $kinds, true)
            || 'end' !== ($after->battle?->toArray()['step'] ?? null)
            || 'end' === ($before->battle?->toArray()['step'] ?? null)) {
            return false;
        }
        $where = sprintf('rank %d', $rank);
        self::assertArrayNotHasKey('partial', $step, $where);
        self::assertSame('imposed', $step['kind'], $where);
        self::assertSame('effect', $kinds[0], $where . ': the effect the K.O. opens first');
        $clash = $step['moves'][$at];
        self::assertSame([$clash['attacker'], $clash['target']], [$after->battle?->attacker, $after->battle?->target]);
        $served = $this->projectionOf($rank - 1, null)['derived'];
        self::assertSame([$served[$clash['attacker']]['power'], $served[$clash['target']]['power']], [
            $clash['attack'], $clash['defense']], $where . ': the powers served before the damage');
        self::assertTrue($clash['won'], $where . ': only a K.O. holds the battle at its End step');
        self::assertSame(['kind' => 'ko', 'card' => $clash['target']], $step['moves'][$at + 1], $where);
        self::assertSame([$clash['target'], 'character', 'trash'], [$step['moves'][$at + 2]['card'],
            $step['moves'][$at + 2]['from']['zone'], $step['moves'][$at + 2]['to']['zone']], $where);
        self::assertNotContains('expire', $kinds, $where . ': the End is not over');
        $number = $before->seat(1 - (int) $before->activeSeat)->cardsById()[$clash['target']]->cardNumber;
        $journal = array_values(array_filter($this->journalOf($rank), static fn (array $line): bool
            => in_array($line['key'], ['battle.clash', 'battle.ko'], true)));
        self::assertSame([ // E5/5.2.3.1: the clash said behind the effect, then the K.O.
            ['battle.clash', ['attack' => $clash['attack'], 'defense' => $clash['defense']]],
            ['battle.ko', $number],
        ], array_map(static fn (array $line): array => [$line['key'], 'battle.ko' === $line['key']
            ? $line['params']['number'] : $line['params']], $journal), $where);

        return true;
    }

    /**
     * E5/5.2.3, sous-cas 7 — the effect held at the End step resolves and the battle is lifted: no second `clash`, no
     * K.O., the `expire` of the End as everywhere (`assertExpired()`).
     *
     * @param array<string, mixed> $step
     * @param array<string, mixed> $held the battle the rank before kept at its End step
     */
    private function lifted(int $rank, array $step, array $held, GameState $before, GameState $after): void
    {
        $where = sprintf('rank %d', $rank);
        self::assertSame('imposed', $step['kind'], $where);
        self::assertSame($held, $before->battle?->toArray(), $where . ': the battle held at its End step');
        self::assertNull($after->battle, $where);
        self::assertNull($after->toArray()['resolution'] ?? null, $where . ': the effect resolved');
        $kinds = array_column($step['moves'], 'kind');
        self::assertSame([], array_intersect($kinds, ['clash', 'ko', 'battle_step']), $where . ': the battle served');
        $this->assertExpired($rank, $step['moves'], $before);
    }

    /**
     * One rank that ends a battle: the `clash` read on the powers served before, what the battle did, the `expire`
     * and the power it leaves, the line in both languages.
     *
     * @param array<string, mixed> $step
     *
     * @return string `damage`, `ko` or `failed`
     */
    private function ended(int $rank, array $step, GameState $before, GameState $after): string
    {
        $at = sprintf('rank %d', $rank);
        self::assertArrayNotHasKey('partial', $step, $at);
        self::assertSame('imposed', $step['kind'], $at);
        self::assertNull($after->battle, $at);
        $clash = $step['moves'][0];
        $served = $this->projectionOf($rank - 1, null)['derived'];
        $attacker = $clash['attacker'];
        $target = $clash['target'];
        self::assertSame([$served[$attacker]['power'], $served[$target]['power']], [$clash['attack'],
            $clash['defense']], $at . ': the powers served before the damage');
        self::assertSame($clash['attack'] >= $clash['defense'], $clash['won'], $at);
        $this->assertExpired($rank, $step['moves'], $before);
        $active = (int) $before->activeSeat;
        $subject = sprintf('Player %d', 2 - $active);
        if (!$clash['won']) {
            foreach (array_slice($step['moves'], 1) as $move) {
                self::assertSame('expire', $move['kind'], $at . ': nothing else when the attack fails');
            }
            $this->assertLine($rank, 'battle.failed', ['attack' => $clash['attack'], 'defense' => $clash['defense']], [
                sprintf('The attack fails (%d against %d)', $clash['attack'], $clash['defense']),
                sprintf('L\'attaque échoue (%d contre %d)', $clash['attack'], $clash['defense']),
            ]);

            return 'failed';
        }
        $moved = $step['moves'][count(array_filter($step['moves'], static fn (array $move): bool
            => in_array($move['kind'], ['clash', 'ko', 'don'], true)))];
        if ('life' === $moved['from']['zone']) {
            $this->assertPrivate($rank, $moved, 1 - $active, $after);
            $this->assertOneLine($rank, 'battle.damage', ['subject' => $subject], self::DAMAGE);

            return 'damage';
        }
        self::assertSame([$target, 'character', 'trash'], [$moved['card'], $moved['from']['zone'],
            $moved['to']['zone']], $at);
        self::assertSame(['kind' => 'ko', 'card' => $target], $step['moves'][1], $at . ': its K.O. first (E5/4.20)');
        $number = $before->seat(1 - $active)->cardsById()[$target]->cardNumber;
        [$english, $french] = $this->names($number);
        $this->assertLine($rank, 'battle.ko', ['number' => $number, 'cardname' => $english], [
            $english . ' is K.O.\'d',
            $french . ' est mis K.O.',
        ]);

        return 'ko';
    }

    /**
     * The line of rank `$rank` after its `battle.clash` (E5/4.33), its key and params as served in English, its
     * sentence in each language.
     *
     * @param array<string, int|string> $params
     * @param array{string, string}     $texts
     */
    private function assertLine(int $rank, string $key, array $params, array $texts): void
    {
        $lines = $this->journalOf($rank);
        $switcher = static::getContainer()->get(LocaleSwitcher::class);
        \assert($switcher instanceof LocaleSwitcher);
        $french = $switcher->runWithLocale('fr', fn (): array => $this->journalOf($rank));
        $this->assertClash($rank);
        self::assertCount(2, $lines, sprintf('rank %d: the powers compared, then the result', $rank));
        self::assertSame([$key, $params, $texts[0]], [$lines[1]['key'], $lines[1]['params'], $lines[1]['text']]);
        self::assertSame($texts[1], $french[1]['text']);
    }

    /**
     * The Life card taken: by its identity to its owner and without a seat, by its place in the hand to the other.
     *
     * @param array<string, mixed> $moved
     */
    private function assertPrivate(int $rank, array $moved, int $owner, GameState $after): void
    {
        $card = $moved['card'];
        $mine = $this->step($rank, $owner)['moves'];
        self::assertContains($moved, $mine);
        $position = array_search($card, $after->seat($owner)->zone(ZoneKind::Hand)->ids(), true);
        self::assertIsInt($position);
        $theirs = array_values(array_filter(
            $this->step($rank, 1 - $owner)['moves'],
            static fn (array $move): bool => 'move' === $move['kind'],
        ))[0];
        self::assertSame(
            ['card' => sprintf('s%d-hand-%02d', $owner, $position), 'hidden' => true],
            ['card' => $theirs['card'], 'hidden' => $theirs['hidden'] ?? false],
            sprintf('rank %d', $rank),
        );
        self::assertStringNotContainsString($card, (string) json_encode($this->step($rank, 1 - $owner)));
    }

    /**
     * Each `expire`: the « this battle » effects of its seat on its cards, and the power served after, that of before
     * without them.
     *
     * @param list<array<string, mixed>> $moves
     */
    private function assertExpired(int $rank, array $moves, GameState $before): void
    {
        $was = $this->projectionOf($rank - 1, null)['derived'];
        $is = $this->projectionOf($rank, null)['derived'];
        foreach (array_filter($moves, static fn (array $move): bool => 'expire' === $move['kind']) as $move) {
            foreach ($move['cards'] as $card) {
                $dropped = 0;
                foreach ($before->effects->effects as $effect) {
                    if (EffectDuration::ThisBattle === $effect->duration && $move['seat'] === $effect->seat
                        && in_array($card, $effect->cards, true)
                        && ModifiedValue::Power === $effect->modification->modifies) {
                        $dropped += (int) $effect->modification->amount;
                    }
                }
                self::assertSame($was[$card]['power'] - $dropped, $is[$card]['power'], sprintf('rank %d', $rank));
            }
        }
    }
}
