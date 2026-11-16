<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Cost;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Lexing\Token;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\SegmentCost;
use App\Plugin\OnePieceCardGame\Ast\Selector\OnePieceSelectorParser;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The activation cost of an effect → the `Cost` node of `CardAst.schema.json` 1.1** (one-piece E4/2.5,
 * `document/ast/cost.md`). Pure: no database, no clock; the same cost gives the same node, to the byte.
 *
 * It reads the actions the segmenter cut before the colon (8.3.1), in printed order (8.3.1.1), each its own node:
 * the circled DON!! symbol and its digit (8.3.1.5), `DON!! −X` and its value (8.3.1.6, 10.2.10), and a cost written
 * out, an `Instruction` read by the {@see ImperativeReader}. Actions are joined by a comma or by `and` (`link: and`);
 * `you may` inside the cost makes the instruction it opens optional, `You may` opening it makes the cost optional
 * (8.3.1.4, the segmenter's flag). Nothing is guessed: an action with no verb is an unresolved instruction carrying
 * its text in `_unparsed`, an action read with text left keeps that text in its `_unparsed`.
 *
 * Identifiers: the cost is `{prefix}.k`, its n-th action's instruction `{prefix}.k.i{n}` (n counts every action,
 * symbols included), a selector under it `{prefix}.k.i{n}.target`. No word of a language is written here.
 */
final class OnePieceCostParser
{
    private const SECTIONS = ['text' => 't', 'trigger' => 'g'];

    /** @var array<string, CostVocabulary> */
    private array $vocabularies = [];

    public function __construct(
        private readonly OnePieceLexicon $lexicon,
        private readonly OnePieceSelectorParser $selectors,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private readonly string $directory,
    ) {
    }

    /**
     * Reads the cost the segmenter cut.
     *
     * @param string $prefix  the effect's identifier (`t1`), which the cost's is composed from
     * @param string $section `text` or `trigger`, which the prefix must open with
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function parse(SegmentCost $cost, string $prefix, string $section, string $language): ParsedCost
    {
        $span = [];
        foreach ([...($cost->optionalMarker === null ? [] : [$cost->optionalMarker]), ...$cost->parts] as $part) {
            foreach ($part->tokens as $token) {
                if ($token->start >= $cost->start() && $token->end <= $cost->end()) {
                    $span[$token->start] = $token;
                }
            }
        }
        ksort($span);

        return $this->read(array_values($span), $cost->actions(), $cost->optional, $prefix, $section, $language);
    }

    /**
     * Reads a cost given as its tokens: from its first token to its last, colon and dropped notes excluded. When
     * `$optional`, a `you may` that opens the tokens is the marker (in the source, not an action).
     *
     * @param list<Token> $tokens
     *
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function parseTokens(
        array $tokens,
        bool $optional,
        string $prefix,
        string $section,
        string $language,
    ): ParsedCost {
        $actions = $tokens;
        if ($optional) {
            $stream = new CostStream($tokens);
            $after = $this->vocabulary($language)->optional($stream, $stream->skipSpace(0));
            $actions = $after === null ? $tokens : $stream->slice($after, $stream->count());
        }

        return $this->read($tokens, $actions, $optional, $prefix, $section, $language);
    }

    /**
     * @param list<Token> $span    the tokens of `Cost.source`
     * @param list<Token> $actions the tokens of the actions
     */
    private function read(
        array $span,
        array $actions,
        bool $optional,
        string $prefix,
        string $section,
        string $language,
    ): ParsedCost {
        if (!isset(self::SECTIONS[$section]) || !str_starts_with($prefix, self::SECTIONS[$section])) {
            throw new \InvalidArgumentException("The prefix \"{$prefix}\" is not one of the section \"{$section}\".");
        }
        $whole = new CostStream($span);
        $source = $whole->source($whole->skipSpace(0), $whole->trimEnd(0, $whole->count()));
        $reading = new CostReading(
            new CostStream($actions),
            $this->vocabulary($language),
            new ImperativeReader($this->selectors, $this->vocabulary($language), $language),
            "{$prefix}.k",
            $section,
        );
        [$nodes, $anaphora] = $reading->actions($source);
        $resolved = true;
        foreach ($nodes as $node) {
            $instruction = $node['instruction'] ?? null;
            $resolved = $resolved && ($instruction === null
                || ($instruction['resolved'] === true && !isset($instruction['_unparsed'])));
        }

        return new ParsedCost(
            ['id' => "{$prefix}.k", 'source' => $source, 'resolved' => $resolved, 'optional' => $optional,
                'actions' => $nodes],
            $anaphora,
        );
    }

    private function vocabulary(string $language): CostVocabulary
    {
        if (isset($this->vocabularies[$language])) {
            return $this->vocabularies[$language];
        }
        $roles = [];
        foreach ($this->json('keywords.json')['keywords'] ?? [] as $keyword) {
            $roles[(string) $keyword['id']] = (string) $keyword['role'];
        }
        $kinds = [];
        foreach ($this->json('zones.json')['zones'] ?? [] as $zone) {
            $kinds[(string) $zone['id']] = (string) $zone['kind'];
        }
        $supplement = "{$this->directory}/lexicon.{$language}.segmenter.json";

        return $this->vocabularies[$language] = CostVocabulary::of(
            $this->lexicon->table($language),
            $roles,
            $kinds,
            is_file($supplement) ? $this->json(basename($supplement)) : [],
        );
    }

    /** @return array<mixed> */
    private function json(string $file): array
    {
        $decoded = json_decode((string) file_get_contents($this->directory . '/' . $file), true);

        return \is_array($decoded) ? $decoded : [];
    }
}
