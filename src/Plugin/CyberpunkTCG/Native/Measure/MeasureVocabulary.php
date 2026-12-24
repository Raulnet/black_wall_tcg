<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Native\Measure;

/**
 * The closed lists the report of the measure prints a line for, met in a game or not (cyberpunk E12/4.5): the actions,
 * the ends and the genres of a skipped effect, in the order the engine declares them, with the rule the report cites.
 *
 * <a id="les-listes"></a>
 * No route gives them, so they are written here, and `MeasureVocabularyTest` holds them to the enums of the PHP engine
 * as long as it stands. **A name the engine answers and no list declares is refused** ({@see known()}): the report has
 * no line for it, its count would vanish in silence.
 */
final class MeasureVocabulary
{
    /** @var list<string> every action a seat may give (`ActionKind`) */
    public const array ACTIONS = ['go_first', 'go_second', 'keep_hand', 'use_mulligan', 'roll_gig', 'sell_for_turn',
        'call_legend', 'play_unit', 'play_gear', 'play_program', 'play_legend', 'attack', 'pass_turn', 'activate',
        'go_solo', 'react_call_legend', 'end_react_step', 'block', 'react_play_program', 'react_activate', 'steal_gig',
        'apply_effect', 'decline_effect', 'choose_targets', 'choose_no_target', 'choose_option', 'choose_number',
        'resolve_effect', 'apply_replacement'];

    /** @var array<string, string> how a game ends (`GameEnd`), and its rule */
    public const array ENDS = [
        'seven_gigs' => '1.10',
        'overtime' => '1.11',
        'empty_deck' => '1.14',
        'concession' => '1.16',
    ];

    /** @var array<string, string> why an effect is skipped (`SkippedGenre`), and its rule */
    public const array SKIPPED = [
        'call' => '11.14.1.4',
        'play' => '11.24.1',
        'program' => '4.14',
        'equip' => '11.9.4',
        'attack' => '11.25.2',
        'fight' => '11.4.2.2.1',
        'defeated' => '11.23.2',
        'steal' => '11.5.1.7',
        'spend' => '3.6',
        'adjust' => '6.4',
        'use' => '11.28.3',
        'start_of_turn' => '8.6.2.2',
        'end_of_turn' => '8.16.1',
    ];

    /** @var list<string> the steps of an attack and of the overtime, worth a line of their own */
    public const array STEPS = ['open_react_step', 'fight', 'open_steal_step', 'steal', 'begin_overtime'];

    /**
     * @param list<string> $declared one of the lists above, its names
     *
     * @throws NativeGameFailed the engine named something the report has no line for
     */
    public static function known(string $name, array $declared): string
    {
        return \in_array($name, $declared, true) ? $name : throw new NativeGameFailed(sprintf(
            'Le moteur natif rend « %s », que le rapport ne sait pas ranger : l\'ajouter à %s.',
            $name,
            self::class,
        ));
    }
}
