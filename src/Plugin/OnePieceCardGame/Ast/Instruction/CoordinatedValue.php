<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

/**
 * **A value fixed once for two groups coordinated by `and`** (ADR 0268, one-piece E4/5.1.23,
 * `document/ast/instruction.md#valeur-coordonnee`): « All of your [Shura] cards' base power **and** this Character's
 * base power become 6000 » — each group's characteristic printed, the predicate and the value once; « Your Leader
 * **and** this Character's base power becomes 7000 during this turn » — the possessive and the characteristic printed
 * once, after the second group. Each group has its value fixed: two `becomes` instructions (schema 1.7, 4.12.1), the
 * second read as printed, the first its copy over the first group — the characteristic it prints, or the second's when
 * it prints none — with the second's complements (a duration). No word of a language is written here.
 */
final class CoordinatedValue
{
    private const BECOMES = 'becomes';

    /**
     * The first instruction: the second's fixed value over `$subject`, under the identifier `$id`; `null` when the
     * second is not a value fixed and read whole, or prints another characteristic than the one the first names.
     *
     * @param array<string, mixed> $second  the instruction read as printed
     * @param array<string, mixed> $subject the first group
     * @param string|null          $named   the characteristic the first group prints, `null` when it prints none
     *
     * @return array<string, mixed>|null
     */
    public static function first(
        TokenSpan $stream,
        array $second,
        array $subject,
        string $id,
        ?string $named,
        ?string $link,
    ): ?array {
        $value = $second['value'] ?? null;
        if (($second['predicate'] ?? null) !== self::BECOMES || !\is_array($value) || $second['resolved'] !== true
            || isset($second['_unparsed']) || ($named !== null && $named !== $value['characteristic'])) {
            return null;
        }
        $node = InstructionNode::rehomed($second, (string) $second['id'], $id);
        $node['target'] = InstructionNode::rehomed($subject, (string) $subject['id'], "{$id}.target");
        $node['link'] = $link;
        $node['source'] = $stream->between((int) $subject['source']['start'], (int) $second['source']['end']);

        return InstructionNode::ordered($node);
    }
}
