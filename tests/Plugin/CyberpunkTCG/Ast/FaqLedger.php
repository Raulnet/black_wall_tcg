<?php

declare(strict_types=1);

namespace App\Tests\Plugin\CyberpunkTCG\Ast;

/**
 * **The entries of the official FAQ the compiled reading carries** (cyberpunk E2/2.6), one per line of
 * `docs/tasks/cyberpunk/E2-compilateur/faq-contre-cardast.md` whose verdict is « confirme » or « corrigé ici »: the
 * question, the witness card, the dotted path in its `lines`, and the value there (`∅ key`: the field is absent, which
 * is what the entry says). Read by {@see CardAstFaqFormsTest}.
 */
final class FaqLedger
{
    /** @var list<array{0: string, 1: string, 2: string, 3: mixed}> */
    public const ENTRIES = [
        // Corrigé ici — the six gaps of E0/1.2.
        ['Q42', 'appetite-for-destruction', '0.ability.effects.0.trigger.event.actor.chosenAt', 'resolution'],
        ['Q237', 'safety-override', '0.ability.effects.0.trigger.event.actor.chosenAt', 'resolution'],
        ['Q95', 'field-operator', '0.ability.condition.comparison', 'even'],
        ['Q106', 'goro-takemura-losing-his-way', '0.ability.condition.whenNone', false],
        ['Q217', 'riot-shield', '2.ability.effects.0.modality', '∅ modality'],
        ['Q250', 'sketchy-ripper', '0.ability.effects.1.modality', 'may'],
        ['Q250', 'sketchy-ripper', '0.ability.effects.3.order', 'random'],
        // Corrigé ici — the three rules.
        ['Q41', 'alt-cunningham-soulkiller-architect', '0.ability.effects.0.countedAt', 'resolution'],
        ['Q86', 'dum-dum-maelstrom-triggerman', '1.ability.effects.0.countedAt', 'resolution'],
        ['Q90', 'el-sombrero-n-la-venganza-lenta', '0.ability.effects.1.countedAt', 'resolution'],
        ['Q130', 'jackie-welles-ride-or-die-choom', '0.ability.effects.0.countedAt', 'resolution'],
        ['Q131', 'jackie-welles-ride-or-die-choom', '0.ability.effects.0.countedAt', 'resolution'],
        ['Q127', 'jackie-welles-pour-one-out-for-me', '0.ability.triggers.0.timing', 'first_time_each_turn'],
        ['Q227', 'rogue-amendiares-queen-of-the-afterlife', '0.ability.triggers.0.timing', 'first_time_each_turn'],
        ['Q229', 'rogue-amendiares-queen-of-the-afterlife', '0.ability.triggers.0.timing', 'first_time_each_turn'],
        ['Q299', 'yorinobu-arasaka-embracing-destruction', '0.ability.triggers.0.timing', 'first_time_each_turn'],
        ['Q303', 'yorinobu-arasaka-steel-dragon', '1.ability.triggers.0.timing', 'first_time_each_turn'],
        ['Q87', 'dying-night-v-s-pistol', '1.ability.effects.1.effects.0.condition.checkedAt', 'resolution'],
    ];
}
