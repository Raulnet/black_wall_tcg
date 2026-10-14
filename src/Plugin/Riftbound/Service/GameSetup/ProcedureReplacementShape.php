<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Game\Layers\ProcedureReplacement;
use App\Plugin\Riftbound\Game\Layers\ReplacedProcedure;

/**
 * **369.1 / 370.1.b — lire un Replacement sur une PROCÉDURE du jeu, ou refuser par son nom** (task-195).
 *
 * Deux formes du corpus, chacune une procédure dont le moteur possède le site
 * ({@see ProcedureReplacement} `#une-procedure-remplacee`) :
 *
 * | Forme | Procédure | Occupant |
 * |---|---|---|
 * | une passive (`static`, condition de source) dont le `modifier` remplace `channel_phase_started` par un `channel` de N | 315.3.b | `Sandstone Chimera` |
 * | un `replacement` sur `conquered` / `held` de tout joueur, remplacé par une pioche de N, `until_turn` | 470.1 / 473.2 | `Otterpus` |
 * | un `replacement` sur `draw_phase_started` du contrôleur, remplacé par `no_effect` (« *Skip your Draw Phase* ») | 315.4 / 444.2 | `Endless Riches` (task-202) |
 * | un `replacement` sur `channel` du contrôleur, remplacé par « *that many* » puis N runes épuisées (`#channeler-plus`) | 431 / 370.1.b | `Seraphic Wyvern` (task-232) |
 *
 * Le lecteur est PARTAGÉ par le compilateur (qui accepte la carte) et par
 * `RiftboundPrintedCharacteristics::procedureReplacements()` (qui la rend au site) — `#jamais-deux-listes`.
 * Toute autre forme rend `false` à `reads()` et garde le refus que son aiguillage lui donnait.
 */
final class ProcedureReplacementShape
{
    /** 315.3 — le début de la Channel Phase, l'instant où la tâche 315.3.b est accomplie. */
    private const CHANNEL_PHASE = 'channel_phase_started';

    /** 473.2.a / 473.2.b — les deux façons de scorer un Battlefield (471). */
    private const SCORES = ['conquered', 'held'];

    /** « *players* » / « *a player* » — la procédure de CHAQUE joueur. */
    private const EVERY_PLAYER = ['each_player', 'any_player'];

    /**
     * 444.1 (task-202) — « *Skip your [procedure]* » : l'événement de début de la procédure regardé sur le
     * contrôleur, remplacé par rien (`no_effect`). Une ligne par procédure dont le moteur possède le site.
     *
     * @var array<string, ReplacedProcedure>
     */
    private const SKIPPABLE = ['draw_phase_started' => ReplacedProcedure::DrawPhase];

    /** @param array<string, mixed> $ability */
    public static function reads(array $ability): bool
    {
        return self::procedureOf($ability) !== null;
    }

    /**
     * @param array<string, mixed> $ability
     *
     * @throws EffectNotCompilable
     */
    public static function read(array $ability): ProcedureReplacement
    {
        $procedure = self::procedureOf($ability) ?? throw self::refuse('shape');

        // 444.2 — sautée : remplacée par rien, pour le seul contrôleur de la source (« *your* »).
        if (self::skipped($ability) !== null) {
            if (($ability['condition'] ?? null) !== null || ($ability['useRestriction'] ?? null) !== null) {
                throw self::refuse('skip:condition');
            }

            return new ProcedureReplacement($procedure, 0, controllerOnly: true);
        }

        // 431 / 370.1.b (task-232) — `#channeler-plus` : N runes de plus, épuisées, au contrôleur de la source.
        if ($procedure === ReplacedProcedure::Channel) {
            if (($ability['condition'] ?? null) !== null || ($ability['useRestriction'] ?? null) !== null
                || ($ability['duration'] ?? null) !== null
            ) {
                throw self::refuse('channel:condition');
            }

            return new ProcedureReplacement($procedure, (int) self::channeledPlus($ability), controllerOnly: true);
        }

        $node = self::replacementNode($ability);
        $replacement = is_array($node['replacement'] ?? null) ? $node['replacement'] : [];
        $amount = $replacement['amount'] ?? null;

        if (!is_array($amount) || ($amount['kind'] ?? null) !== 'constant' || !is_int($amount['amount'] ?? null)) {
            throw self::refuse('amount');
        }

        if ($procedure === ReplacedProcedure::ChannelRunes) {
            // 131.4 — « *While I'm at a battlefield* » : l'état de la SOURCE, relu à la tâche.
            try {
                $condition = ($ability['condition'] ?? null) === null
                    ? null
                    : SourceConditionShape::read(is_array($ability['condition']) ? $ability['condition'] : []);
            } catch (UnreadableExistence $refusal) {
                throw self::refuse('condition:'.$refusal->detail);
            }

            return new ProcedureReplacement($procedure, $amount['amount'], $condition);
        }

        // 115.1.c — « *during their first or second turn* » : la grammaire écrit `until_turn` 3.
        $duration = $ability['duration'] ?? null;
        $until = is_array($duration) && ($duration['kind'] ?? null) === 'until_turn' && is_int($duration['ordinal'] ?? null)
            ? $duration['ordinal']
            : null;

        if ($duration !== null && $until === null) {
            throw self::refuse('duration');
        }

        return new ProcedureReplacement($procedure, $amount['amount'], untilOwnTurn: $until);
    }

    /**
     * La procédure que cette capacité remplace, ou `null` quand ce n'est pas une forme de ce lecteur.
     *
     * @param array<string, mixed> $ability
     */
    private static function procedureOf(array $ability): ?ReplacedProcedure
    {
        $node = self::replacementNode($ability);

        if ($node === null) {
            return null;
        }

        $skipped = self::skipped($ability);

        if ($skipped !== null) {
            return $skipped;
        }

        if (self::channeledPlus($ability) !== null) {
            return ReplacedProcedure::Channel;
        }

        $watched = is_array($node['watchedEvent'] ?? null) ? $node['watchedEvent'] : [];
        $events = is_array($watched['events'] ?? null) ? array_values($watched['events']) : [];
        $role = is_array($watched['reference'] ?? null) ? ($watched['reference']['role'] ?? null) : null;
        $replacement = is_array($node['replacement'] ?? null) ? $node['replacement'] : [];
        $by = is_array($replacement['source'] ?? null) ? ($replacement['source']['role'] ?? null) : null;

        if (!in_array($role, self::EVERY_PLAYER, true) || $by !== $role || ($replacement['kind'] ?? null) !== 'action') {
            return null;
        }

        $effect = $replacement['effectId'] ?? null;

        if (($ability['kind'] ?? null) === 'static' && $events === [self::CHANNEL_PHASE] && $effect === 'channel') {
            return ReplacedProcedure::ChannelRunes;
        }

        $sorted = $events;
        sort($sorted);

        return ($ability['kind'] ?? null) === 'replacement' && $sorted === self::SCORES && $effect === 'draw'
            ? ReplacedProcedure::ScoreFromConquerOrHold
            : null;
    }

    /**
     * 444.1 / 444.4 — « *Skip your [procedure]* » : un `replacement` sur le début d'une procédure du contrôleur,
     * remplacé par `no_effect`. `null` pour toute autre forme.
     *
     * @param array<string, mixed> $ability
     */
    private static function skipped(array $ability): ?ReplacedProcedure
    {
        if (($ability['kind'] ?? null) !== 'replacement') {
            return null;
        }

        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $events = is_array($watched['events'] ?? null) ? array_values($watched['events']) : [];
        $role = is_array($watched['reference'] ?? null) ? ($watched['reference']['role'] ?? null) : null;
        $replacement = is_array($ability['replacement'] ?? null) ? $ability['replacement'] : [];

        if (count($events) !== 1 || !is_string($events[0]) || $role !== 'controller'
            || ($replacement['kind'] ?? null) !== 'no_effect'
        ) {
            return null;
        }

        return self::SKIPPABLE[$events[0]] ?? null;
    }

    /**
     * <a id="channeler-plus"></a>
     * **431 / 370.1.b — « *If you would channel runes, channel that many runes plus N exhausted rune(s) instead* »**
     * (`Seraphic Wyvern`, task-232) : un `replacement` sur `channel` du contrôleur, remplacé par une séquence de deux
     * `channel` — `replaced_amount` dans l'état que l'instruction remplacée stipule (431.2), PUIS N runes épuisées. Rend
     * N, ou `null` pour toute autre forme.
     *
     * @param array<string, mixed> $ability
     */
    private static function channeledPlus(array $ability): ?int
    {
        if (($ability['kind'] ?? null) !== 'replacement') {
            return null;
        }

        $watched = is_array($ability['watchedEvent'] ?? null) ? $ability['watchedEvent'] : [];
        $replacement = is_array($ability['replacement'] ?? null) ? $ability['replacement'] : [];
        $steps = ($replacement['kind'] ?? null) === 'sequence' && is_array($replacement['steps'] ?? null)
            ? array_values($replacement['steps'])
            : [];

        if (($watched['events'] ?? null) !== ['channel'] || ($watched['reference']['role'] ?? null) !== 'controller'
            || count($steps) !== 2
        ) {
            return null;
        }

        [$same, $more] = $steps;

        if (!is_array($same) || !is_array($more) || ($same['effectId'] ?? null) !== 'channel' || ($more['effectId'] ?? null) !== 'channel'
            || ($same['amount']['kind'] ?? null) !== 'replaced_amount' || ($same['enterExhausted'] ?? null) !== null
            || ($more['enterExhausted'] ?? null) !== true || ($more['amount']['kind'] ?? null) !== 'constant'
            || !is_int($more['amount']['amount'] ?? null) || $more['amount']['amount'] < 1
        ) {
            return null;
        }

        return $more['amount']['amount'];
    }

    /**
     * Le nœud `replacement` : la capacité elle-même, ou le `modifier` d'une passive.
     *
     * @param array<string, mixed> $ability
     *
     * @return array<string, mixed>|null
     */
    private static function replacementNode(array $ability): ?array
    {
        if (($ability['kind'] ?? null) === 'replacement') {
            return $ability;
        }

        $modifier = $ability['modifier'] ?? null;

        return ($ability['kind'] ?? null) === 'static' && is_array($modifier) && ($modifier['kind'] ?? null) === 'replacement'
            ? $modifier
            : null;
    }

    private static function refuse(string $detail): EffectNotCompilable
    {
        return new EffectNotCompilable(EffectCompilationRefusal::UnsupportedAbility, 'replacement:procedure:'.$detail);
    }
}
