<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Declared;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * Everything a game without a seed is told instead of drawing it (one-piece E5/5.4, ADR 0493, ADR 0495): its draws,
 * by rank ({@see DeclaredDraws}), and the answers of each seat a policy would otherwise draw, by rank
 * (`Policy/DeclaredAnswers`). A value: it plays nothing, and it is held BESIDE the game, never in its state.
 *
 * <a id="les-rangs"></a>
 * **The ranks of the draws follow the game** (the relevé of fiche one-piece E5/5.4): 0 and 1 the decks of seat 0 and
 * seat 1 (5.2.1.2), 2 the seat asked first or second (5.2.1.4), then one shuffle per redraw (5.2.1.6.1), the first
 * player's first, then one per « shuffle your deck » of an effect, in the order they come. `setup()` writes the first
 * three; `thenShuffled()` appends the next.
 *
 * <a id="les-reponses"></a>
 * **The answers of a seat are identifiers of the offers it is asked**, in the order it is asked them — every
 * `choose()` of a CPU's answer counted, the `pay` of its payment and the reset of the turns passed at the limit
 * (ADR 0495, point 5) included. Never an index: an identifier reads in the offer, an index would depend on its order.
 *
 * <a id="la-forme"></a>
 * **Its serialised form is its two fields as they are** (one-piece E5/5.6, ADR 0498): `{"draws": [...], "answers":
 * [[...], [...]]}`, what `toArray()` writes and the plugin's table `one_piece_declaration` stores beside the session.
 * `fromArray()` THROWS on anything it would not write back identically — a key missing or extra, a rank that is
 * neither an order of numbers nor an integer, answers that are not two lists of strings.
 */
#[Draft]
final readonly class Declaration
{
    /**
     * @param list<list<string>|int>                 $draws   by rank
     * @param array{0: list<string>, 1: list<string>} $answers by seat, then by rank
     */
    public function __construct(
        public array $draws = [],
        public array $answers = [[], []],
    ) {
    }

    /**
     * 5.2.1.2, 5.2.1.4 — the three draws of the setup.
     *
     * @param list<string> $deck0 the order of seat 0's deck, top first (a top alone is one, `DeclaredDraws#un-rang`)
     * @param list<string> $deck1 the order of seat 1's deck, top first
     * @param int          $asked the seat asked first or second (5.2.1.5)
     */
    public static function setup(array $deck0, array $deck1, int $asked): self
    {
        return new self([$deck0, $deck1, $asked]);
    }

    /**
     * The next draw is a shuffle, giving this order — a redraw (5.2.1.6.1) or an effect's « shuffle your deck ».
     *
     * @param list<string> $order top first
     */
    public function thenShuffled(array $order): self
    {
        return new self([...$this->draws, $order], $this->answers);
    }

    /**
     * The answers seat `$seat` gives next, after those already declared.
     *
     * @param list<string> $answers
     */
    public function answering(int $seat, array $answers): self
    {
        $all = $this->answers;
        $all[0 === $seat ? 0 : 1] = [...$all[0 === $seat ? 0 : 1], ...$answers];

        return new self($this->draws, $all);
    }

    /**
     * [The serialised form](#la-forme).
     *
     * @return array{draws: list<list<string>|int>, answers: array{0: list<string>, 1: list<string>}}
     */
    public function toArray(): array
    {
        return ['draws' => $this->draws, 'answers' => $this->answers];
    }

    /**
     * [The serialised form](#la-forme), read back — or a throw naming what it would not write back.
     *
     * @param array<mixed> $data
     *
     * @throws \UnexpectedValueException
     */
    public static function fromArray(array $data): self
    {
        $keys = array_keys($data);
        sort($keys);
        if (['answers', 'draws'] !== $keys) {
            throw new \UnexpectedValueException(sprintf(
                'A declaration has the keys "answers" and "draws", not "%s".',
                implode('", "', array_map('strval', $keys)),
            ));
        }

        return new self(self::draws($data['draws']), self::answers($data['answers']));
    }

    /** @return list<list<string>|int> */
    private static function draws(mixed $draws): array
    {
        if (!is_array($draws) || !array_is_list($draws)) {
            throw new \UnexpectedValueException('The draws of a declaration are a list, by rank.');
        }
        foreach ($draws as $rank => $draw) {
            if (!is_int($draw) && !self::strings($draw)) {
                throw new \UnexpectedValueException(sprintf(
                    'Rank %d of a declaration is neither an order of numbers nor an integer.',
                    $rank,
                ));
            }
        }

        /** @var list<list<string>|int> $draws */
        return $draws;
    }

    /** @return array{0: list<string>, 1: list<string>} */
    private static function answers(mixed $answers): array
    {
        if (!is_array($answers) || 2 !== count($answers) || !array_is_list($answers)
            || !self::strings($answers[0]) || !self::strings($answers[1])) {
            throw new \UnexpectedValueException('The answers of a declaration are two lists of identifiers, by seat.');
        }

        /** @var array{0: list<string>, 1: list<string>} $answers */
        return $answers;
    }

    private static function strings(mixed $list): bool
    {
        return is_array($list) && array_is_list($list) && $list === array_filter($list, 'is_string');
    }
}
