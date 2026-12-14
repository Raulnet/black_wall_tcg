<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;
use App\Plugin\CyberpunkTCG\Game\Card\CardType;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\State\GameState;

/**
 * <a id="les-options"></a>
 * `awaiting.options` — what each option of a `choose_option` request says — cyberpunk E9/5.35, line 6.8 of the board
 * kit: the offers designate an option by its printed index (`o0`, `o1`…, `Designation::option()`) or a card type by
 * its name (`unit`), and nothing served said what that option does.
 *
 * Served beside the request, to both seats as `awaiting` is (the text of the card whose effect asks is already its
 * `effect.text`), each `{option, text}` in the order the engine offers them: for a choice (« Choose one effect »), the
 * English of the option as its CardAst carries it (`options[].text`, the printed text between two `//`); for « choose
 * a card type », the type as printed (`Unit`). Read from the state and the CardAst on every read, never stored; every
 * other request is served unchanged.
 */
final class CyberpunkOptionTexts
{
    /**
     * @param array<string, mixed>|null $awaiting `CyberpunkAwaiting::of()`
     *
     * @return array<string, mixed>|null
     */
    public static function of(?array $awaiting, GameState $state, Abilities $abilities): ?array
    {
        if (null === $awaiting || RequestKind::ChooseOption->value !== ($awaiting['kind'] ?? null)) {
            return $awaiting;
        }
        $node = Asked::of($state, $abilities)->node;
        if (EffectKind::Choice !== $node->kind) {
            return [...$awaiting, 'options' => array_map(
                static fn (CardType $type): array => ['option' => strtolower($type->value), 'text' => $type->value],
                CardType::cases(),
            )];
        }
        $options = [];
        foreach (array_values((array) ($node->fields['options'] ?? [])) as $index => $option) {
            $text = \is_array($option) ? ($option['text'] ?? null) : null;
            $options[] = ['option' => Designation::option($index), 'text' => \is_string($text) ? $text : null];
        }

        return [...$awaiting, 'options' => $options];
    }
}
