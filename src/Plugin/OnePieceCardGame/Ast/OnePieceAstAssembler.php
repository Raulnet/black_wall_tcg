<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast;

use App\Plugin\OnePieceCardGame\Ast\Assembly\AssemblyVocabulary;
use App\Plugin\OnePieceCardGame\Ast\Assembly\CardFace;
use App\Plugin\OnePieceCardGame\Ast\Assembly\Diagnostics;
use App\Plugin\OnePieceCardGame\Ast\Assembly\EffectAssembler;
use App\Plugin\OnePieceCardGame\Ast\Assembly\ReferenceCorpus;
use App\Plugin\OnePieceCardGame\Ast\Assembly\ReferenceResolver;
use App\Plugin\OnePieceCardGame\Ast\Cost\OnePieceCostParser;
use App\Plugin\OnePieceCardGame\Ast\Instruction\OnePieceInstructionParser;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\OnePieceLexicon;
use App\Plugin\OnePieceCardGame\Ast\Lexicon\UnknownLexiconLanguage;
use App\Plugin\OnePieceCardGame\Ast\Lexing\OnePieceTextLexer;
use App\Plugin\OnePieceCardGame\Ast\Segmentation\OnePieceEffectSegmenter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * **One card number → its compiled artifact** (one-piece E4/3.1, `document/ast/assembler.md`): the stage that
 * composes the others — the lexer, the segmenter, then, effect by effect in the order of the text (2.8.3), the cost
 * parser and the instruction parser — and decides what they left to it: the CATEGORY of each effect (8.1.3,
 * {@see Assembly\EffectCategory}), where an effect's header condition goes, the TARGET of every name and type
 * reference (⚖️ E4-6, through the {@see ReferenceCorpus} port), the form of an anaphora left without a referent, and
 * the DIAGNOSTICS ({@see Diagnostics}).
 *
 * Pure: no database, no clock, no file but the dictionaries; the same face gives the same artifact, to the byte. It
 * takes a NUMBER and its face, never a printing — a card is compiled once whatever its printings (ADR 0206). It
 * validates nothing: {@see OnePieceAstValidator} does, and an artifact it returns that the validator refuses is a
 * defect of the assembler.
 */
final class OnePieceAstAssembler
{
    public const SCHEMA_VERSION = '1.10';

    private const SECTIONS = ['text' => 'text', 'trigger' => 'triggerText'];

    /** @var array<string, AssemblyVocabulary> */
    private array $vocabularies = [];

    private readonly EffectAssembler $effects;

    public function __construct(
        private readonly OnePieceLexicon $lexicon,
        private readonly OnePieceTextLexer $lexer,
        private readonly OnePieceEffectSegmenter $segmenter,
        OnePieceInstructionParser $instructions,
        OnePieceCostParser $costs,
        ReferenceCorpus $corpus,
        #[Autowire('%kernel.project_dir%/src/Plugin/OnePieceCardGame/Resources/Dictionary')]
        private readonly string $directory,
    ) {
        $this->effects = new EffectAssembler($instructions, $costs, new ReferenceResolver($corpus));
    }

    /**
     * The artifact of a card number (`CardAst.schema.json` 1.5). A `null` face — the corpus has the number without a
     * face in the reference language — gives an artifact with no effect and one diagnostic `no_face` (1.5) that says
     * so; a face with no text gives an artifact with no effect and no diagnostic (2.8.5).
     *
     * @return array<string, mixed>
     *
     * @throws UnknownLexiconLanguage when the face's language has no lexicon
     */
    public function assemble(string $number, ?CardFace $face): array
    {
        $artifact = [
            'schemaVersion' => self::SCHEMA_VERSION, 'card' => $number, 'language' => $face->language ?? 'en',
            'text' => [], 'trigger' => [], 'diagnostics' => [],
        ];
        if ($face === null) {
            $artifact['diagnostics'][] = Diagnostics::make(Diagnostics::NO_FACE, 'text', null, null);

            return $artifact;
        }
        foreach (self::SECTIONS as $section => $field) {
            $text = $field === 'text' ? $face->text : $face->triggerText;
            if ($text === null || trim($text) === '') {
                continue;
            }
            [$effects, $diagnostics] = $this->section($section, $text, $face->language);
            $artifact[$section] = $effects;
            array_push($artifact['diagnostics'], ...$diagnostics);
        }

        return $artifact;
    }

    /** @return array{list<array<string, mixed>>, list<array<string, mixed>>} */
    private function section(string $section, string $text, string $language): array
    {
        $segmented = $this->segmenter->segment($this->lexer->lex($text, $language));
        $vocabulary = $this->vocabularies[$language] ??= AssemblyVocabulary::of(
            $this->lexicon->table($language),
            $this->directory,
        );
        $effects = [];
        $diagnostics = [];
        foreach ($segmented->segments as $segment) {
            [$effect, $found] = $this->effects->assemble($segment, $section, $text, $language, $vocabulary, $effects);
            $effects[] = $effect;
            array_push($diagnostics, ...$found);
        }

        return [$effects, $diagnostics];
    }
}
