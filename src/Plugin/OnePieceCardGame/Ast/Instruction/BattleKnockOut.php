<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Instruction;

use App\Plugin\OnePieceCardGame\Ast\Selector\AnaphoraKind;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use App\Plugin\OnePieceCardGame\Ast\Selector\ParsedSelector;
use App\Plugin\OnePieceCardGame\Ast\Selector\SelectorReading;

/**
 * **« X battles and K.O.'s Y » — ONE event: Y is K.O.'d by the battle X fights** (one-piece E4/5.1.22, ADR 0265):
 * « When this Character battles and K.O.'s your opponent's Character » is not two coordinated events (a battle,
 * then a K.O. by any means) but the K.O. that this battle causes. The leaf is the one « When your opponent's Character is
 * K.O.'d in battle by this Character » would give: its subject the K.O.'d card (the object of the active verb), the
 * predicate `is`, the verb `ko`, and the cause `battle` whose AUTHOR (`Cause.agent`, 10.2.1.3) is the subject of the
 * active form — the card that battles.
 *
 * The guard: the predicate `battles` of `predicates.json` right after the subject, the connector `and`, the verb `ko`
 * conjugated (never its participle), and a selection read whole after it. A K.O. by an effect during the battle is not
 * this event (ADR 0265). Anything else leaves the leaf to the reading it had. No word of a language is written here.
 */
final readonly class BattleKnockOut
{
    private const BATTLES = 'battles';
    private const AND = 'and';
    private const KO = 'ko';
    private const BE = 'is';
    private const BATTLE = 'battle';

    public function __construct(
        private OnePieceSelectorParser $selectors,
        private InstructionVocabulary $vocabulary,
        private ImperativeReader $imperatives,
        private string $language,
    ) {
    }

    /**
     * The leaf whose active subject was read from `$at` to `$last`: the node, the index after it, its anaphoras;
     * `null` when the form is not printed there.
     *
     * @return array{array<string, mixed>, int, array<string, AnaphoraKind>}|null
     */
    public function leaf(TokenSpan $stream, int $at, int $last, string $id, string $section): ?array
    {
        $predicate = $this->vocabulary->match('predicate', $stream, $stream->skipSpace($last));
        $and = $predicate === null || $predicate[1] !== self::BATTLES ? null
            : $this->vocabulary->match(self::AND, $stream, $stream->skipSpace($predicate[0]));
        $verb = $and === null ? null : $this->imperatives->verbAt($stream, $stream->skipSpace($and[0]), $id, $section);
        if ($verb === null || $verb[0] !== [self::KO] || $verb[2] !== null || $verb[4]) {
            return null;
        }
        $objectAt = $stream->skipSpace($verb[1]);
        $object = $this->parse($stream, $objectAt, $stream->count(), $id, 'subject', $section);
        $agent = $this->parse($stream, $at, $last, $id, 'cause', $section);
        if ($object->node === null || $object->reading !== SelectorReading::Selection || $agent->node === null) {
            return null;
        }
        $end = $objectAt + $object->consumed;
        $cause = ['cause' => self::BATTLE, 'owner' => null, 'agent' => $agent->node,
            'source' => $stream->source($at, $predicate[0])];
        $node = ['id' => $id, 'source' => $stream->source($at, $end), 'resolved' => $object->isFullyResolved()
            && $agent->isFullyResolved(), 'subject' => $object->node, 'predicate' => self::BE, 'verb' => self::KO,
            'negated' => false, 'object' => null, 'cause' => $cause, 'from' => null, 'to' => null, 'duration' => null];
        $anaphora = $object->anaphora === null ? [] : [(string) $object->node['id'] => $object->anaphora];

        return [$node, $end, $anaphora];
    }

    private function parse(
        TokenSpan $stream,
        int $from,
        int $to,
        string $id,
        string $role,
        string $section,
    ): ParsedSelector {
        return $this->selectors->parse($stream->slice($from, $to), $id, $role, $section, $this->language);
    }
}
