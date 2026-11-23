<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * A VERIFIED answer (ADR 0301, ADR 0310): one entry of an offer that stands for every selection of cards in an order
 * the player may give, described instead of enumerated — the answer carries the selection and the complete order, and
 * the engine checks it.
 *
 * <a id="ce-qu-elle-decrit"></a>
 * **What it describes**: the kind of the answer (`place_in_order`, `choose_target`), the `candidates` (identities, in
 * the state's order), the `sizes` the selection may have (each at least one: choosing none stays the enumerated
 * « Ne rien choisir »), `sides` — each card goes to the top or the bottom of a deck (ADR 0277, 0280, 0308) —, and
 * `required` — the candidates every selection names: « place this card and 1 card from your hand … in any order »
 * orders the card itself with the one chosen (ADR 0348, ADR 0355).
 *
 * <a id="la-reponse"></a>
 * **The answer is an identifier of the one grammar** (`LegalAction::$id`): `{kind}:{id},{id},…` — the cards in the
 * order chosen —, and with `sides`, `={k}`: the first k go to the top, the first of them the top card, the others to
 * the bottom, the last of them the bottom card. A screen composes it from the panel (ADR 0301), a policy from its own
 * chance (`Policy/ArrangedAnswer`).
 *
 * <a id="le-jugement"></a>
 * **The judgement** (`judge()`): the kind, cards among the candidates, each once, the required ones among them, a
 * size allowed, a `k` from 0 to the size exactly when `sides` — else no value. Accepted, it is a `LegalAction` like
 * any other: it becomes the same fact (`ActionFact`), the fact keeps the identifier in `answers`, and a replay judges
 * it again against the arrangement of the state it was recorded on (`Referee::replay()`): the same bytes. The fact recorded is the final order.
 */
#[Draft]
final readonly class Arrangement
{
    /** @var list<string> */
    public array $candidates;

    /** @var list<int> */
    public array $sizes;

    /** @var list<string> */
    public array $required;

    /**
     * @param array<mixed> $candidates
     * @param list<int>    $sizes      each at least one, at most the number of candidates
     * @param list<string> $required   among the candidates, fewer than the smallest size allows
     */
    public function __construct(
        public ActionKind $kind,
        array $candidates,
        array $sizes,
        public bool $sides = false,
        array $required = [],
    ) {
        $this->candidates = Identities::check($candidates, sprintf('The arrangement "%s"', $kind->value));
        if ([] !== array_diff($required, $this->candidates)) {
            throw new \InvalidArgumentException('An arrangement requires only cards among its candidates.');
        }
        $this->required = $required;
        $sizes = array_values(array_unique($sizes));
        sort($sizes);
        foreach ($sizes as $size) {
            if ($size < 1 || $size > count($this->candidates)) {
                throw new \InvalidArgumentException(sprintf(
                    'An arrangement of %d cards selects from 1 to %d, not %d.',
                    count($this->candidates),
                    count($this->candidates),
                    $size,
                ));
            }
        }
        if ([] === $sizes) {
            throw new \InvalidArgumentException('An arrangement selects at least one card.');
        }
        $this->sizes = $sizes;
    }

    /** [Above](#le-jugement) — the action the identifier answers, or null when this arrangement does not allow it. */
    public function judge(string $actionId): ?LegalAction
    {
        $pattern = sprintf('/^%s:([^=]+)(?:=(\d+))?$/', preg_quote($this->kind->value, '/'));
        if (1 !== preg_match($pattern, $actionId, $match)) {
            return null;
        }
        $ids = explode(',', $match[1]);
        $value = isset($match[2]) ? (int) $match[2] : null;
        $distinct = count(array_unique($ids)) === count($ids) && [] === array_diff($ids, $this->candidates)
            && [] === array_diff($this->required, $ids);
        $placed = $this->sides ? null !== $value && $value <= count($ids) : null === $value;
        if (!$distinct || !$placed || !in_array(count($ids), $this->sizes, true)) {
            return null;
        }
        $action = new LegalAction($this->kind, $ids, $value);

        return $action->id === $actionId ? $action : null;
    }

    /**
     * The shape served to the screen beside the enumerated actions (`Offer::toArray()`), every key always present.
     *
     * @return array{kind: string, label: string, candidates: list<string>, sizes: list<int>, sides: bool,
     *     required: list<string>}
     */
    public function toArray(): array
    {
        return [
            'kind' => $this->kind->value,
            'label' => $this->kind->label(),
            'candidates' => $this->candidates,
            'sizes' => $this->sizes,
            'sides' => $this->sides,
            'required' => $this->required,
        ];
    }

    /** The option of the fact a `place_in_order` with sides records (`ActionFact`): `top{k}`, null without sides. */
    public static function option(?int $top): ?string
    {
        return null === $top ? null : sprintf('top%d', $top);
    }

    /** The k of an option `top{k}`, or null when the option is not one. */
    public static function top(?string $option): ?int
    {
        return 1 === preg_match('/^top(\d+)$/', (string) $option, $match) ? (int) $match[1] : null;
    }
}
