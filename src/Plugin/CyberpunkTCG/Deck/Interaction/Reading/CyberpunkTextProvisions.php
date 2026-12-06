<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Deck\Interaction\Reading;

use App\Plugin\CyberpunkTCG\Deck\Interaction\CyberpunkInteractionProvision;

/**
 * What a card's TEXT provides — cyberpunk E5/2.9. A forbidden instruction (`cannot`) provides nothing; an
 * instruction done by, or to, the rival is kept with `toRival` and never feeds the deck:
 *
 * - `keyword:{id}`: a keyword line that prints it, a `give` or a `have` of it (11.26);
 * - `event:steal`: a `steal` neither forbidden nor reduced (« steals 1 fewer Gig »), by a friend (11.5; a `swap` is
 *   not a steal, FAQ Q114);
 * - `call:legend`: a `call` (11.14);
 * - `event:defeated` and `zone:trash`: a `defeat` whose target is not only a rival's (11.6.1);
 * - `event:discard` and `zone:trash`: a `discard` by a friend; `zone:trash`: a `trash` (11.10.2).
 *
 * A reference (« defeat it », « trash them ») is read as the controller's card: the instruction is the card's own,
 * and the CardAst says `rival` whenever it is not.
 */
final class CyberpunkTextProvisions
{
    /** @var array<string, list<string>> verb => the keys it provides */
    private const array KEYS = [
        'steal' => ['event:steal'],
        'call' => ['call:legend'],
        'defeat' => ['event:defeated', 'zone:trash'],
        'discard' => ['event:discard', 'zone:trash'],
        'trash' => ['zone:trash'],
    ];

    /** @return list<CyberpunkInteractionProvision> */
    public static function read(CyberpunkAstSpot $spot): array
    {
        $node = $spot->node;
        if ('line' === $spot->field) {
            return self::keywordLine($node);
        }
        if ('instruction' !== ($node['kind'] ?? null) || 'cannot' === ($node['modality'] ?? null)) {
            return [];
        }
        $verb = (string) ($node['verb'] ?? '');
        $printed = $spot->printed();
        if (\in_array($verb, ['give', 'have'], true) && \is_string($node['keyword'] ?? null)) {
            $rival = CyberpunkNodeSide::RIVAL === CyberpunkNodeSide::ofActor($node);

            return [self::text('keyword:'.$node['keyword'], $verb, $printed, $rival)];
        }
        if (!isset(self::KEYS[$verb]) || ('steal' === $verb && true === ($node['amount']['fewer'] ?? null))) {
            return [];
        }
        $rival = CyberpunkNodeSide::RIVAL === self::side($verb, $node);

        return array_map(static fn (string $key) => self::text($key, $verb, $printed, $rival), self::KEYS[$verb]);
    }

    /**
     * @param array<mixed> $line
     *
     * @return list<CyberpunkInteractionProvision>
     */
    private static function keywordLine(array $line): array
    {
        if ('keyword' !== ($line['genre'] ?? null)) {
            return [];
        }
        $printed = \is_string($line['text'] ?? null) ? $line['text'] : '';

        return array_values(array_map(
            static fn (mixed $keyword) => self::text('keyword:'.$keyword, 'printed', $printed, false),
            \is_array($line['keywords'] ?? null) ? $line['keywords'] : [],
        ));
    }

    /**
     * Whose card the verb moves: the target of a `defeat` or a `trash`, the actor of a `steal` or a `discard`.
     *
     * @param array<mixed> $node
     */
    private static function side(string $verb, array $node): string
    {
        $field = \in_array($verb, ['defeat', 'trash', 'call'], true) ? 'target' : 'actor';

        return \is_array($node[$field] ?? null) ? CyberpunkNodeSide::of($node[$field]) : CyberpunkNodeSide::ANY;
    }

    private static function text(
        string $key,
        string $form,
        string $printed,
        bool $toRival,
    ): CyberpunkInteractionProvision {
        return new CyberpunkInteractionProvision($key, CyberpunkInteractionProvision::TEXT, $form, $printed, $toRival);
    }
}
