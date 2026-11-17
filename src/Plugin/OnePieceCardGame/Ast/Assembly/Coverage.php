<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Assembly;

use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\EffectSegment;

/**
 * **What a clause body prints that no node represents** (one-piece E4/3.1, diagnostic `consumed_unrepresented`): the
 * tokens of each clause body (`Clause::body()`, the options' clauses included) that lie neither inside the source of
 * an `Instruction` of the effect nor inside an `_unparsed` fragment, white space set aside — and a connector printed
 * between two instructions (`and`, a comma) is represented by the second one's `link`, so it is set aside too. Each
 * stretch of such tokens is one diagnostic, on the instruction that precedes it. A keyword read from its LONG FORM
 * (`longForm`, schema 1.6) represents its source: the card that carries it has no instruction left. So does a window
 * written without brackets whose source is a clause (`DeclaredWindow`: « This effect can be activated when … »).
 */
final class Coverage
{
    private const BLANK = [TokenKind::Space, TokenKind::Newline];

    /**
     * @param array<string, mixed> $effect
     *
     * @return list<array<string, mixed>>
     */
    public static function unrepresented(string $section, string $text, EffectSegment $segment, array $effect): array
    {
        $instructions = [];
        $fragments = [];
        self::collect($effect, $instructions, $fragments);
        usort($instructions, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        $found = [];
        foreach ($segment->allClauses() as $clause) {
            $run = [];
            foreach ($clause->body() as $token) {
                if (\in_array($token->kind, self::BLANK, true)) {
                    continue;
                }
                if (self::covered($token, $instructions, $fragments)) {
                    $found = [...$found, ...self::flush($run, $section, $text, $instructions)];
                    $run = [];
                    continue;
                }
                $run[] = $token;
            }
            $found = [...$found, ...self::flush($run, $section, $text, $instructions)];
        }

        return $found;
    }

    /**
     * @param list<array{start: int, end: int, link: ?string, id: string}> $instructions
     * @param list<array{int, int}>                                        $fragments
     */
    private static function covered(Token $token, array $instructions, array $fragments): bool
    {
        $spans = array_map(static fn (array $i): array => [$i['start'], $i['end']], $instructions);
        foreach ([...$spans, ...$fragments] as [$start, $end]) {
            if ($token->start >= $start && $token->end <= $end) {
                return true;
            }
        }
        for ($i = 1; $i < \count($instructions); ++$i) {
            if ($instructions[$i]['link'] !== null && $token->start >= $instructions[$i - 1]['end']
                && $token->end <= $instructions[$i]['start']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<Token>                                                  $run
     * @param list<array{start: int, end: int, link: ?string, id: string}> $instructions
     *
     * @return list<array<string, mixed>>
     */
    private static function flush(array $run, string $section, string $text, array $instructions): array
    {
        if ($run === []) {
            return [];
        }
        [$start, $end] = [$run[0]->start, $run[\count($run) - 1]->end];
        $node = $instructions[0]['id'] ?? null;
        foreach ($instructions as $instruction) {
            if ($instruction['end'] <= $start) {
                $node = $instruction['id'];
            }
        }
        $source = ['text' => mb_substr($text, $start, $end - $start), 'start' => $start, 'end' => $end];

        return [Diagnostics::make(Diagnostics::UNREPRESENTED, $section, $node, $source)];
    }

    /**
     * Every instruction's extent, every `_unparsed` fragment, every long-form keyword's source.
     *
     * @param list<array{start: int, end: int, link: ?string, id: string}> $instructions
     * @param list<array{int, int}>                                        $fragments
     */
    private static function collect(mixed $node, array &$instructions, array &$fragments): void
    {
        if (!\is_array($node)) {
            return;
        }
        if (\array_key_exists('verb', $node) && \array_key_exists('choices', $node)
            && \is_string($node['id'] ?? null)) {
            $instructions[] = [
                'start' => (int) $node['source']['start'], 'end' => (int) $node['source']['end'],
                'link' => \is_string($node['link'] ?? null) ? $node['link'] : null, 'id' => $node['id'],
            ];
        }
        if (($node['longForm'] ?? false) === true
            || (\array_key_exists('window', $node) && \array_key_exists('event', $node))) {
            // A keyword the card carries in its long form (schema 1.6) represents the words it was read from; so
            // does a window declared in a clause of its own (`DeclaredWindow`, E4/5.1.2).
            $fragments[] = [(int) $node['source']['start'], (int) $node['source']['end']];
        }
        foreach ((array) ($node['_unparsed'] ?? []) as $fragment) {
            $fragments[] = [(int) $fragment['start'], (int) $fragment['end']];
        }
        foreach ($node as $key => $value) {
            if ($key !== 'source' && $key !== '_unparsed') {
                self::collect($value, $instructions, $fragments);
            }
        }
    }
}
