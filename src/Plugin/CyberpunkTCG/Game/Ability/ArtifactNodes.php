<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Ability;

/**
 * The nodes of a CardAst ability → {@see Ability}, {@see AbilityTrigger}, {@see Effect} — cyberpunk E8/1.6, for
 * {@see ArtifactReader}. A node kind outside the schema throws (`\ValueError`), which the reader names.
 */
final class ArtifactNodes
{
    /** @param array<mixed> $ability */
    public static function ability(array $ability): Ability
    {
        $cost = $ability['cost'] ?? null;
        $condition = $ability['condition'] ?? null;

        return new Ability(
            array_map(self::trigger(...), array_values((array) ($ability['triggers'] ?? []))),
            true === ($ability['quick'] ?? false),
            \is_array($cost) ? self::fields($cost) : null,
            self::effects($ability['costChanges'] ?? []),
            \is_array($condition) ? self::fields($condition) : null,
            self::effects($ability['effects'] ?? []),
        );
    }

    public static function trigger(mixed $node): AbilityTrigger
    {
        $node = \is_array($node) ? $node : [];
        $text = \is_string($node['text'] ?? null) ? $node['text'] : null;

        return match ($node['kind'] ?? null) {
            'keyword' => new AbilityTrigger((string) ($node['keyword'] ?? ''), text: $text),
            'text' => new AbilityTrigger(
                null,
                (string) ($node['timing'] ?? ''),
                \is_array($node['event'] ?? null) ? self::fields($node['event']) : null,
                $text,
            ),
            'unparsed' => new AbilityTrigger(null, text: $text, unparsed: true),
            default => throw new \InvalidArgumentException('a trigger is a keyword, a text or unparsed'),
        };
    }

    /** @return list<Effect> */
    private static function effects(mixed $nodes): array
    {
        return array_map(self::effect(...), array_values(\is_array($nodes) ? $nodes : []));
    }

    private static function effect(mixed $node): Effect
    {
        $node = \is_array($node) ? self::fields($node) : [];
        $kind = EffectKind::from((string) ($node['kind'] ?? ''));
        $string = static fn (string $key): ?string => \is_string($node[$key] ?? null) ? $node[$key] : null;
        $trigger = $node['trigger'] ?? null;
        $options = [];
        // a choice's options, and the effects an instruction gives (« Give a friendly Unit these effects », E8/2.23.2)
        foreach (EffectKind::Delayed !== $kind ? (array) ($node['options'] ?? []) : [] as $option) {
            $options[] = self::effects(\is_array($option) ? ($option['effects'] ?? []) : []);
        }

        return new Effect(
            $kind,
            $string('text') ?? '',
            $string('verb'),
            $string('modality'),
            $string('link'),
            EffectKind::Delayed === $kind ? self::effects($node['effects'] ?? []) : [],
            $options,
            EffectKind::Delayed === $kind && \is_array($trigger) ? self::trigger($trigger) : null,
            $node,
        );
    }

    /**
     * @param array<mixed> $node
     *
     * @return array<string, mixed>
     */
    private static function fields(array $node): array
    {
        $fields = [];
        foreach ($node as $key => $value) {
            $fields[(string) $key] = $value;
        }

        return $fields;
    }
}
