<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * One node of the `effects` of an ability, in printed order (10.2) — cyberpunk E8/1.6.
 *
 * What the engine walks is typed: the `$kind`, the `$verb` of an instruction, its `$modality` (`may`, `can`, …) and its
 * `$link` to the instruction before (`then`, `if_you_do`, `otherwise`, `instead`, …), the `$effects` and `$trigger` of
 * a `delayed`, the `$options` of a choice (each option its list of effects). Everything else the CardAst node carries
 * — its target and filters, its amount, its duration, its condition — stays in `$fields`, the node as is: the fiche
 * that executes a verb reads what that verb needs, and types it then.
 */
final readonly class Effect
{
    /**
     * @param list<Effect>         $effects the effects of a `delayed`
     * @param list<list<Effect>>   $options the effects of each option of a choice, or of the effects given (E8/2.23.2)
     * @param array<string, mixed> $fields  the CardAst node as is
     */
    public function __construct(
        public EffectKind $kind,
        public string $text,
        public ?string $verb = null,
        public ?string $modality = null,
        public ?string $link = null,
        public array $effects = [],
        public array $options = [],
        public ?AbilityTrigger $trigger = null,
        public array $fields = [],
    ) {
    }
}
