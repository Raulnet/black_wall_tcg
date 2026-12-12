<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Effect\Persistent;

use App\Plugin\CyberpunkTCG\Game\Ability\Effect;
use App\Plugin\CyberpunkTCG\Game\Ability\EffectKind;

/**
 * <a id="les-formes"></a>
 * The forms of a persistent instruction the engine reads — cyberpunk E8/2.20, said before any game, so that a line
 * no reader consults stays skipped (cause `form`) rather than said executed. Two verbs, each with what it changes:
 *
 * - `have` `power` +N — for « this » or a class of friendly Units (`tags`, `other`), `while` attacking or fighting a
 *   Legend, `forEach` « its equipped Gear », `during_your_turn`: read by [`PersistentPower`](PersistentPower.php);
 * - `attack` `cannot` — « This Unit can't attack », « Rival Units can't attack the turn they're played »
 *   (`turn_played`): read by [`AttackPermits`](AttackPermits.php);
 * - `attack` `only` — « This Unit can only attack rival Units »: `AttackPermits`;
 * - `attack` `can` — « … can attack rival Units / their Gig area the turn it's played », « … can attack ready Units
 *   with {Blocker} »: `AttackPermits`.
 *
 * - `have` {Adrenaline}, `use` {Go Solo} for more: `Persistents` (E8/2.22);
 * - `win_fight` — « This Unit wins all fights against CORPO Units » (11.4.1.4), `block` `cannot` — « this Unit can't
 *   be blocked », `call` « for free » `during_your_turn`, `play` « your first CYBERWARE Gear each turn for -3 €$ »:
 *   read by [`Gestures`](Gestures.php#les-gestes) (E8/2.23.4).
 */
final class PersistentForms
{
    private const array HAVE = ['kind', 'verb', 'actor', 'power', 'while', 'object', 'forEach', 'duration', 'text',
        'condition'];
    private const array ATTACK = ['kind', 'verb', 'actor', 'target', 'modality', 'duration', 'text', 'condition'];

    public static function unread(Effect $effect): ?string
    {
        $unread = sprintf('« %s »: a persistent form not read', $effect->text);
        if (EffectKind::Instruction !== $effect->kind || null !== $effect->link) {
            return $unread;
        }
        $fields = $effect->fields;
        $read = match ($effect->verb) {
            'have' => isset($fields['keyword']) ? self::hasKeyword($fields)
                : [] === array_diff(array_keys($fields), self::HAVE) && self::have($fields),
            'use' => self::useCost($fields),
            'attack' => [] === array_diff(array_keys($fields), self::ATTACK) && self::attack($effect, $fields),
            'win_fight', 'block', 'call', 'play' => Gestures::reads($effect),
            default => false,
        };

        return $read ? null : $unread;
    }

    /**
     * E8/2.22: « this Unit has {Adrenaline} » — a keyword the piece has while the line applies, read by
     * `Persistents::hasKeyword()`.
     *
     * @param array<string, mixed> $fields
     */
    private static function hasKeyword(array $fields): bool
    {
        return [] === array_diff(array_keys($fields), ['kind', 'verb', 'actor', 'keyword', 'text', 'condition'])
            && 'adrenaline' === $fields['keyword'] && self::self($fields['actor'] ?? null);
    }

    /**
     * E8/2.22, 11.29: « Rivals must pay +2 €$ to use {Go Solo} » — read by `Persistents::useCost()`.
     *
     * @param array<string, mixed> $fields
     */
    private static function useCost(array $fields): bool
    {
        $actor = $fields['actor'] ?? null;

        return [] === array_diff(array_keys($fields), ['kind', 'verb', 'actor', 'costChange', 'keyword', 'text'])
            && 'go_solo' === ($fields['keyword'] ?? null) && \is_int($fields['costChange']['value'] ?? null)
            && \is_array($actor) && ['rival'] === ($actor['players'] ?? null);
    }

    /** @param array<string, mixed> $fields */
    private static function have(array $fields): bool
    {
        $while = $fields['while'] ?? null;
        $object = $fields['object'] ?? null;
        $forEach = $fields['forEach'] ?? null;

        return \is_int($fields['power']['value'] ?? null)
            && (self::self($fields['actor'] ?? null) || self::friendlyUnits($fields['actor'] ?? null))
            && \in_array($while, [null, 'while_attacking', 'while_fighting'], true)
            && (null === $object || ('while_fighting' === $while && ['legend'] === ($object['types'] ?? null)))
            && (null === $forEach || ('its' === ($forEach['ref'] ?? null) && ['gear'] === ($forEach['types'] ?? null)
                && ['equipped'] === ($forEach['states'] ?? null)))
            && \in_array($fields['duration'] ?? null, [null, 'during_your_turn'], true);
    }

    /** @param array<string, mixed> $fields */
    private static function attack(Effect $effect, array $fields): bool
    {
        $actor = $fields['actor'] ?? null;
        $target = $fields['target'] ?? null;
        $duration = $fields['duration'] ?? null;

        return match ($effect->modality) {
            'cannot' => null === $target && \in_array($duration, [null, 'turn_played'], true)
                && (self::self($actor) || self::rivalUnits($actor)),
            'only' => null === $duration && self::self($actor) && self::rivalUnits($target),
            'can' => self::self($actor) && null !== AttackPermits::granted($fields),
            default => false,
        };
    }

    /** « this Unit », « this Legend » — a Gear's « this Unit » its holder. */
    public static function self(mixed $actor): bool
    {
        return \is_array($actor) && 'this' === ($actor['ref'] ?? null)
            && [] === array_diff(array_keys($actor), ['ref', 'types', 'designates', 'text']);
    }

    /** « Friendly ARASAKA Units », « Other friendly Units ». */
    private static function friendlyUnits(mixed $actor): bool
    {
        return \is_array($actor) && 'friendly' === ($actor['allegiance'] ?? null)
            && ['unit'] === ($actor['types'] ?? null)
            && [] === array_diff(array_keys($actor), ['allegiance', 'types', 'tags', 'other', 'text']);
    }

    /** « Rival Units », « rival Units » as a target. */
    public static function rivalUnits(mixed $node): bool
    {
        return \is_array($node) && 'rival' === ($node['allegiance'] ?? null) && ['unit'] === ($node['types'] ?? null)
            && [] === array_diff(array_keys($node), ['allegiance', 'types', 'text']);
    }
}
