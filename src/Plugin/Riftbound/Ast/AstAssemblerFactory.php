<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Ast;

use App\Plugin\Riftbound\Ast\Diagnostics\AstDiscardJournal;
use App\Plugin\Riftbound\Ast\Grammar\AbilityShapeClassifier;
use App\Plugin\Riftbound\Ast\Grammar\ActionEffectParser;
use App\Plugin\Riftbound\Ast\Grammar\AstAssembler;
use App\Plugin\Riftbound\Ast\Grammar\CostClauseParser;
use App\Plugin\Riftbound\Ast\Grammar\DynamicCostReductionParser;
use App\Plugin\Riftbound\Ast\Grammar\EffectSubjectParser;
use App\Plugin\Riftbound\Ast\Grammar\EffectVerbMap;
use App\Plugin\Riftbound\Ast\Grammar\EffectWrapperParser;
use App\Plugin\Riftbound\Ast\Grammar\FirstTimeTriggerParser;
use App\Plugin\Riftbound\Ast\Grammar\InEffectConditionParser;
use App\Plugin\Riftbound\Ast\Grammar\JsonTagDictionaryLookup;
use App\Plugin\Riftbound\Ast\Grammar\KeywordAbilityResolver;
use App\Plugin\Riftbound\Ast\Grammar\ModifierGrantParser;
use App\Plugin\Riftbound\Ast\Grammar\PermissionModifierParser;
use App\Plugin\Riftbound\Ast\Grammar\PhaseTriggerParser;
use App\Plugin\Riftbound\Ast\Grammar\PlayCostAbilityParser;
use App\Plugin\Riftbound\Ast\Grammar\ReplacementAbilityParser;
use App\Plugin\Riftbound\Ast\Grammar\SequenceEffectParser;
use App\Plugin\Riftbound\Ast\Grammar\StaticAbilityParser;
use App\Plugin\Riftbound\Ast\Grammar\StatRefValueParser;
use App\Plugin\Riftbound\Ast\Grammar\TargetPhraseParser;
use App\Plugin\Riftbound\Ast\Grammar\TriggerClauseParser;
use App\Plugin\Riftbound\Ast\Grammar\TriggerSubjectClassifier;
use App\Plugin\Riftbound\Ast\Grammar\TriggerSubjectParser;
use App\Plugin\Riftbound\Ast\Grammar\TriggerVerbMap;
use App\Plugin\Riftbound\Ast\Lexing\EventParameterIndex;
use App\Plugin\Riftbound\Ast\Lexing\Lexer;
use App\Plugin\Riftbound\Ast\Lexing\LexiconIndex;
use App\Plugin\Riftbound\Ast\Lexing\SymbolIndex;
use App\Plugin\Riftbound\Ast\Segmentation\AbilityGrouper;
use App\Plugin\Riftbound\Ast\Segmentation\AbilitySegmenter;
use App\Plugin\Riftbound\Ast\Segmentation\JsonKeywordDictionaryLookup;

/**
 * Single, authoritative hand-wiring of the ~20 CardAst pipeline parsers into a
 * ready-to-use AstAssembler, given the path to the Knowledge dictionaries
 * directory.
 *
 * Extracted from GenerateCardAstCommand::buildAssembler() so the SAME wiring
 * the real `riftbound:ast:generate` command uses is also available to tests
 * (which need to assemble a card's AST from its raw rules text and assert its
 * structure) without either duplicating the wiring or drifting from it. The
 * pipeline is deliberately NOT autowired (see the command's own docblock):
 * KeywordIdLookupInterface needs an explicit file path, and hand-wiring keeps
 * the plugin portable with zero service.yaml configuration. This class simply
 * relocates that hand-wiring; it adds no behavior of its own.
 */
final class AstAssemblerFactory
{
    public static function create(
        string $dictionariesDir,
        /**
         * Threaded to the parsers that consume a clause on purpose without representing it.
         * Null — every caller but the generator — records nothing and changes no output.
         */
        ?AstDiscardJournal $discardJournal = null,
    ): AstAssembler {
        $keywordLookup = new JsonKeywordDictionaryLookup($dictionariesDir . '/KeywordDictionary.json');

        $lexer = new Lexer(
            new LexiconIndex($dictionariesDir . '/Lexicon.json'),
            new SymbolIndex($dictionariesDir . '/SymbolDictionary.json'),
        );

        $segmenter = new AbilitySegmenter($keywordLookup);
        $grouper = new AbilityGrouper($keywordLookup);
        $shapeClassifier = new AbilityShapeClassifier();

        $tagLookup = new JsonTagDictionaryLookup($dictionariesDir . '/TagDictionary.json');
        $targetPhraseParser = new TargetPhraseParser(
            $keywordLookup,
            $tagLookup,
            $discardJournal,
        );
        $triggerSubjectParser = new TriggerSubjectParser($targetPhraseParser);
        $triggerVerbMap = new TriggerVerbMap();
        $triggerSubjectClassifier = new TriggerSubjectClassifier($targetPhraseParser, $discardJournal);
        $triggerParser = new TriggerClauseParser(
            $triggerSubjectParser,
            $triggerVerbMap,
            $triggerSubjectClassifier,
            new EventParameterIndex($dictionariesDir . '/EventDictionary.json'),
        );

        $costParser = new CostClauseParser($targetPhraseParser);

        $actionEffectParser = new ActionEffectParser(
            new EffectVerbMap(),
            $targetPhraseParser,
            $keywordLookup,
            $discardJournal,
            $tagLookup,
            self::ruleTokenTypes($dictionariesDir . '/RuleTokens.json'),
        );
        $modifierGrantParser = new ModifierGrantParser($keywordLookup, $targetPhraseParser, $discardJournal);
        // Built before the cost-reduction parser, which now takes it: a reduction can carry a
        // TRAILING "if <condition>" that only this class can read. No cycle - it depends on
        // the target parser alone.
        $conditionParser = new InEffectConditionParser($targetPhraseParser, $discardJournal);
        $costReductionParser = new DynamicCostReductionParser($targetPhraseParser, $discardJournal, $conditionParser);
        $statRefValueParser = new StatRefValueParser($targetPhraseParser);
        $effectSubjectParser = new EffectSubjectParser();
        // Constructed before EffectWrapperParser, which now takes it (see that
        // class's tryObjectSubjectPermission). It has no dependencies of its
        // own, so ordering it earlier is free and creates no cycle.
        $permissionParser = new PermissionModifierParser($discardJournal);

        $effectWrapperParser = new EffectWrapperParser(
            $actionEffectParser,
            $costParser,
            $targetPhraseParser,
            $modifierGrantParser,
            $costReductionParser,
            $statRefValueParser,
            $conditionParser,
            $effectSubjectParser,
            $triggerParser,
            $permissionParser,
        );

        $sequenceParser = new SequenceEffectParser(
            $effectWrapperParser,
            $costParser,
            $effectSubjectParser,
            $permissionParser,
            $conditionParser,
            $targetPhraseParser,
            $keywordLookup,
            $discardJournal,
        );

        $phaseTriggerParser = new PhaseTriggerParser($sequenceParser);
        $playCostParser = new PlayCostAbilityParser(
            $costParser,
            $targetPhraseParser,
            $sequenceParser,
            $costReductionParser,
        );
        $staticParser = new StaticAbilityParser(
            $targetPhraseParser,
            $modifierGrantParser,
            $permissionParser,
            $costReductionParser,
            $conditionParser,
            $costParser,
            $sequenceParser,
            $statRefValueParser,
            $phaseTriggerParser,
            $keywordLookup,
            $playCostParser,
        );
        $replacementParser = new ReplacementAbilityParser($targetPhraseParser, $conditionParser);
        $keywordResolver = new KeywordAbilityResolver(
            $lexer,
            $sequenceParser,
            $costParser,
            $shapeClassifier,
            $triggerParser,
            $phaseTriggerParser,
            $replacementParser,
            $staticParser,
            $costReductionParser,
            $conditionParser,
        );

        return new AstAssembler(
            $segmenter,
            $grouper,
            $lexer,
            $shapeClassifier,
            $triggerParser,
            $costParser,
            $sequenceParser,
            $keywordResolver,
            $staticParser,
            $replacementParser,
            $phaseTriggerParser,
            $playCostParser,
            $keywordLookup,
            new FirstTimeTriggerParser($triggerSubjectParser, $triggerVerbMap, $sequenceParser),
            $conditionParser,
            $costReductionParser,
        );
    }

    /**
     * Task-228 — rule 187: the card types of each token the rulebook names, keyed by its lowercased name
     * (`ActionEffectParser::$ruleTokenTypes`). A missing or unreadable file yields none: the phrase then stays
     * unresolved, never typed by a guess.
     *
     * @return array<string, list<string>>
     */
    private static function ruleTokenTypes(string $path): array
    {
        $data = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $types = [];

        foreach (is_array($data['tokens'] ?? null) ? $data['tokens'] : [] as $token) {
            if (is_array($token) && is_string($token['name'] ?? null) && is_array($token['cardTypeIds'] ?? null)) {
                $types[mb_strtolower($token['name'])] = array_values(array_filter($token['cardTypeIds'], 'is_string'));
            }
        }

        return $types;
    }
}
