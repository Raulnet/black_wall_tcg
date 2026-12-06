<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

/**
 * **Who bears each line of a Gear** (cyberpunk E2/2.5): the Gear itself, or the Unit or Legend it is equipped to,
 * which inherits the text and reads it as if printed on it (3.18.3, 4.11.3). A form, never a list of cards — the
 * rule is Raulnet's:
 *
 * - a line that names « this Gear » is borne by the Gear (4.11.2, ADR 0555): Zetatech Berserk's cost condition;
 * - a line that says « this Unit » or « this Unit or Legend » is inherited by the equipped card (ADR 0556);
 * - a line that opens on a keyword ({Attack}, {Blocker}, {Quick}, {Spend}…) is inherited too: the Gear is attached
 *   to the Unit, so when the Unit acts the Gear's trigger plays (ADR 0558), and `{Spend}` spends the equipped card,
 *   with its Gear (ADR 0559) — Mandibular Upgrade's and Riot Shield's `{Blocker}` are the equipped Unit's (ADR 0572);
 * - a persistent line (10.22) — a passive effect that applies while its source is there — is inherited too: Riot
 *   Shield's « Rivals must pay +2 €$ to use {Go Solo}. » is a passive effect of the equipped Unit (ADR 0572);
 * - any other line is left unsaid — the artifact does not choose, and carries the recorded question when there is
 *   one (`questions.json`, `about: bearer`).
 *
 * A reminder and a flavour line (`not_ability`) are borne by no one: they are ignored (ADR 0554, ADR 0557). On an
 * inherited line, « this Unit » and « this Unit or Legend » designate the equipped card, and never the Gear: when The
 * Relic's {Defeated} bottom-decks « this Unit », the Unit goes alone, the Relic — no longer equipped in the trash,
 * 4.12.1 — stays there (ADR 0551 amended by ADR 0561).
 */
final class GearBearer
{
    public const BY_GEAR = 'gear';
    public const BY_EQUIPPED = 'equipped_card';
    public const UNSAID = 'unsaid';

    /** What a target « this Unit » of an inherited line designates. */
    public const EQUIPPED_CARD = 'equipped_card';

    /** What `{Spend}` spends on an inherited line (ADR 0559). */
    public const SPENDS = 'equipped_card_and_gear';

    private const GEAR = 'Gear';

    /** The types « this X » may name for the equipped card. */
    private const EQUIPPED_TYPES = ['unit', 'legend'];

    /**
     * @param list<array<string, mixed>> $lines the compiled lines of the card
     *
     * @return list<array<string, mixed>>
     */
    public static function bear(array $lines, AstCard $card, CyberpunkAstVocabulary $vocabulary): array
    {
        if ($card->type !== self::GEAR) {
            return $lines;
        }
        foreach ($lines as $i => $line) {
            if (($line['status'] ?? null) === 'not_ability') {
                continue;
            }
            $bearer = self::bearer($line, $vocabulary->bearerQuestion($card->slug, (string) $line['text']));
            if ($bearer['by'] === self::BY_EQUIPPED && \is_array($line['ability'] ?? null)) {
                $line['ability'] = self::designate($line['ability']);
            }
            $head = array_intersect_key($line, array_flip(['index', 'text', 'genre', 'rule', 'status']));
            $lines[$i] = $head + ['bearer' => $bearer] + $line;
        }

        return $lines;
    }

    /**
     * @param array<string, mixed> $line
     *
     * @return array<string, mixed>
     */
    private static function bearer(array $line, ?string $question): array
    {
        $printed = self::printed((string) $line['text']);
        $because = match (true) {
            preg_match('/\bthis Gear\b/i', $printed) === 1 => 'this_gear',
            preg_match('/\bthis Unit\b/i', $printed) === 1 => 'this_unit',
            self::opensOnKeyword($line) => 'head_keyword',
            ($line['genre'] ?? null) === 'persistent' => 'passive',
            default => null,
        };
        if ($because === null) {
            return ['by' => self::UNSAID, 'rule' => null] + ($question === null ? [] : ['question' => $question]);
        }
        $gear = $because === 'this_gear';

        return ['by' => $gear ? self::BY_GEAR : self::BY_EQUIPPED, 'rule' => $gear ? '4.11.2' : '4.11.3',
            'because' => $because];
    }

    /** The line as printed, its reminders taken out (ADR 0554): a reminder says nothing of who bears the line. */
    private static function printed(string $text): string
    {
        return (string) preg_replace('/\([^()]*\)/', '', $text);
    }

    /**
     * A keyword at the head of the line: a lone effect keyword, a trigger keyword, `{Quick}` or `{Spend}`.
     *
     * @param array<string, mixed> $line
     */
    private static function opensOnKeyword(array $line): bool
    {
        $ability = \is_array($line['ability'] ?? null) ? $line['ability'] : [];
        $triggers = \is_array($ability['triggers'] ?? null) ? $ability['triggers'] : [];
        $cost = \is_array($ability['cost'] ?? null) ? $ability['cost'] : [];

        return ($line['keywords'] ?? []) !== []
            || \in_array('keyword', array_column($triggers, 'kind'), true)
            || ($ability['quick'] ?? false) === true
            || ($cost['spend'] ?? false) === true;
    }

    /**
     * Every « this Unit » / « this Unit or Legend » of an inherited ability designates the equipped card, and
     * `{Spend}` spends it with its Gear.
     *
     * @param array<mixed> $node
     *
     * @return array<mixed>
     */
    private static function designate(array $node): array
    {
        if (($node['ref'] ?? null) === 'this' && \is_array($node['types'] ?? null) && $node['types'] !== []
            && array_diff($node['types'], self::EQUIPPED_TYPES) === []) {
            $text = $node['text'];
            unset($node['text']);
            $node += ['designates' => self::EQUIPPED_CARD, 'text' => $text];
        }
        if (\is_array($node['cost'] ?? null) && ($node['cost']['spend'] ?? false) === true) {
            $text = $node['cost']['text'];
            unset($node['cost']['text']);
            $node['cost'] += ['spends' => self::SPENDS, 'text' => $text];
        }
        foreach ($node as $key => $child) {
            if (\is_array($child) && $key !== 'cost') {
                $node[$key] = self::designate($child);
            }
        }

        return $node;
    }
}
