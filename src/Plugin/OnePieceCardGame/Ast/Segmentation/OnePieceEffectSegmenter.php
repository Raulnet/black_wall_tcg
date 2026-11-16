<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Segmentation;

use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Lexing\LexedText;
use App\Plugin\OnePieceCardGame\Ast\Lexing\TokenKind;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **The second stage of the One Piece text compiler: the tokens of a section → its effects, cut but not understood**
 * (one-piece E4/2.2, `document/ast/segmenter.md`). Pure: no database, no clock; the same tokens give the same
 * segments.
 *
 * **Where an effect starts** (2.8.3, the text applies from the top): at the first token of the section; after a line
 * break, unless the line opens on an option marker (`•`, an option of the list above) or on a parenthesis (the note
 * of the line above); and at a bracketed header keyword that follows the end of a sentence or of a note on the same
 * line (`…Characters.[On Your Opponent's Attack]`, `EB01-002`; `…attack.)[DON!! x2]`, `EB01-006`). Inside an effect
 * the cut is {@see EffectReader}'s.
 *
 * **It does not understand**: a clause's verb and selectors (E4/2.3, 2.4), a cost's actions (E4/2.5) and an effect's
 * category (E4/3.1) are read from the token spans it returns. **No word of a language is written here**: every form
 * comes from the lexicon of the language and its segmenter supplement ({@see SegmenterVocabulary}).
 */
final class OnePieceEffectSegmenter
{
    /** @var array<string, SegmenterVocabulary> */
    private array $vocabularies = [];

    public function __construct(
        private readonly OnePieceLexicon $lexicon,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private readonly string $directory,
    ) {
    }

    /**
     * @throws UnknownLexiconLanguage when the language has no lexicon
     */
    public function segment(LexedText $lexed): SegmentedSection
    {
        $vocabulary = $this->vocabulary($lexed->language);
        $stream = new TokenStream($lexed->tokens);
        $starts = $this->starts($stream, $vocabulary);
        $segments = [];
        $separators = [];
        $sink = new PartSink($stream);
        $sink->spaces(0, $starts[0] ?? $stream->count(), true);
        foreach ($starts as $number => $start) {
            $next = $starts[$number + 1] ?? $stream->count();
            $end = $next;
            while ($end > $start && \in_array($stream->kind($end - 1), [TokenKind::Space, TokenKind::Newline], true)) {
                --$end;
            }
            $segments[] = (new EffectReader($stream, $vocabulary, $start, $end))->read($number);
            $sink->spaces($end, $next, true);
        }
        array_push($separators, ...$sink->parts);

        return new SegmentedSection($lexed->language, $segments, $separators);
    }

    /** @return list<int> the index of the first token of each effect */
    private function starts(TokenStream $stream, SegmenterVocabulary $vocabulary): array
    {
        $starts = [];
        $lineStart = true;
        $previous = null;
        foreach ($stream->tokens as $index => $token) {
            if ($token->kind === TokenKind::Newline) {
                $lineStart = true;
                $previous = null;
                continue;
            }
            if ($token->kind === TokenKind::Space) {
                continue;
            }
            $continues = $vocabulary->optionMarker($token) || $token->kind === TokenKind::ParenOpen;
            $opens = $lineStart
                ? ($starts === [] || !$continues)
                : $this->opensMidLine($stream, $vocabulary, $index, $previous);
            if ($opens) {
                $starts[] = $index;
            }
            $lineStart = false;
            $previous = $index;
        }

        return $starts;
    }

    /** Whether a header keyword at `$index` follows, on its line, the end of a sentence or of a note. */
    private function opensMidLine(
        TokenStream $stream,
        SegmenterVocabulary $vocabulary,
        int $index,
        ?int $previous,
    ): bool {
        $token = $stream->tokens[$index];
        if ($previous === null || $token->kind !== TokenKind::Keyword
            || !\in_array($vocabulary->role($token->keyword), SegmenterVocabulary::HEADER_ROLES, true)) {
            return false;
        }
        $before = $stream->tokens[$previous];

        return $before->kind === TokenKind::ParenClose
            || ($before->kind === TokenKind::Period
                && !$vocabulary->abbreviates($stream->tokens[$previous - 1] ?? null, $before));
    }

    private function vocabulary(string $language): SegmenterVocabulary
    {
        if (!isset($this->vocabularies[$language])) {
            $table = $this->lexicon->table($language);
            $keywords = self::json("{$this->directory}/keywords.json");
            $roles = [];
            foreach (\is_array($keywords['keywords'] ?? null) ? $keywords['keywords'] : [] as $keyword) {
                $roles[(string) $keyword['id']] = (string) ($keyword['role'] ?? '');
            }
            $supplement = "{$this->directory}/lexicon.{$language}.segmenter.json";
            $this->vocabularies[$language] = SegmenterVocabulary::of(
                $table,
                $roles,
                is_file($supplement) ? self::json($supplement) : [],
            );
        }

        return $this->vocabularies[$language];
    }

    /** @return array<mixed> */
    private static function json(string $path): array
    {
        $decoded = json_decode((string) file_get_contents($path), true, 512, \JSON_THROW_ON_ERROR);

        return \is_array($decoded) ? $decoded : [];
    }
}
