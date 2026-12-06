<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Deck\Build\Interaction;

use App\Plugin\OnePieceCardGame\Deck\Interaction\OnePieceInteractionVocabulary;

/**
 * The English screen label of a composed key, COMPOSED for the screen — one-piece E8/3.1.
 *
 * The graph of 2.3 fills the `{value}` of the dictionary's label with the index's raw value (« type:Elbaph type »);
 * the label served reads instead, from the composed key itself (ADR 0612):
 * - a key of a description (`type:card|type:Elbaph`) is the description written out
 *   ({@see OnePieceDescriptionPhrase}), « {Elbaph} type card »; on the opponent's side it is preceded by « Your
 *   opponent's » (ADR 0615);
 * - a Leader condition (`leader_condition:type:Kid Pirates`) fills `Leader: {value}` with its leaf written out,
 *   « Leader: {Kid Pirates} type »;
 * - any other key fills `{value}` with its bound as it is (`life_low:2` → « 2 Life cards or less ») or is the
 *   dictionary's label alone (`don_field` → « DON!! on your field »).
 */
final readonly class OnePieceKeyLabel
{
    public function __construct(
        private OnePieceInteractionVocabulary $vocabulary,
        private OnePieceDescriptionPhrase $phrase,
    ) {
    }

    public function of(string $form, string $key): string
    {
        $template = $this->vocabulary->label($form) ?? $form;
        $value = str_starts_with($key, $form . ':') ? substr($key, \strlen($form) + 1) : '';
        if ('leader_condition' === $form) {
            return self::fill($template, $this->phrase->token($value));
        }
        if (str_contains($value, '|')) {
            $phrase = $this->phrase->description($value);

            return 'opponent' === $this->vocabulary->family($form) ? "Your opponent's " . $phrase : ucfirst($phrase);
        }

        return self::fill($template, $value);
    }

    private static function fill(string $template, string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', str_replace('{value}', $value, $template)));
    }
}
