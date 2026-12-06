<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Ast;

use App\Plugin\CyberpunkTCG\Ast\Grammar\ClauseReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\ConditionReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\EventReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\InstructionReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\ModifierReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\NounPhraseReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\SlotReader;
use App\Plugin\CyberpunkTCG\Ast\Grammar\TemplateMatcher;
use App\Plugin\CyberpunkTCG\Ast\Grammar\TriggerReader;

/**
 * **The compiler of the English card text of Cyberpunk TCG** (cyberpunk E2/2.1): one card → one CardAst artifact,
 * as `Resources/Schema/CardAst.schema.json` describes it. A pure function of the card's text and of the closed
 * vocabularies: the same corpus gives the same bytes, and no word is guessed — what the grammar does not read stays
 * an `unparsed` node with its exact text.
 *
 * It assembles the readers of `Grammar/` and links a `//` line to the « Choose one effect » the line above poses
 * (10.31): the options move into that choice, and the line keeps `ofLine`. On a Gear, each line says who bears it,
 * the Gear or the equipped card ({@see GearBearer}, cyberpunk E2/2.5) ; the forms the official FAQ fixes are read
 * next ({@see FaqForms}, cyberpunk E2/2.6, ADR 0562) ; each pronoun then takes its antecedent
 * ({@see PronounAntecedents}) and the target of an attack or a fight the side the rule gives it
 * ({@see AttackTargetSide}, cyberpunk E2/2.8, ADR 0603).
 */
final class CyberpunkCardAstCompiler
{
    public const SCHEMA_VERSION = '1.6';

    private readonly LineReader $lines;

    public function __construct(private readonly CyberpunkAstVocabulary $vocabulary, private readonly string $rulebook)
    {
        $phrases = new NounPhraseReader($vocabulary);
        $matcher = new TemplateMatcher($vocabulary);
        $slots = new SlotReader($vocabulary, $phrases);
        $modifiers = new ModifierReader($vocabulary, $phrases);
        $events = new EventReader($matcher, $slots, $modifiers);
        $conditions = new ConditionReader($matcher, $slots, $events);
        $instructions = new InstructionReader($matcher, $slots);
        $triggers = new TriggerReader($vocabulary, $events);
        $clauses = new ClauseReader(
            $vocabulary,
            $matcher,
            $instructions,
            $conditions,
            $modifiers,
            $phrases,
            $triggers,
        );
        $this->lines = new LineReader($vocabulary, $clauses, $triggers);
    }

    /** @return array<string, mixed> */
    public function compile(AstCard $card): array
    {
        $lines = [];
        foreach ($card->lines() as $index => $text) {
            $lines[] = $this->lines->read($index, $text, $card);
        }
        $lines = FaqForms::apply(GearBearer::bear(self::linkOptions($lines), $card, $this->vocabulary));
        $lines = AttackTargetSide::apply(PronounAntecedents::resolve($lines));

        return [
            'schemaVersion' => self::SCHEMA_VERSION,
            'computedFrom' => ['corpus' => 'Cards/cards.json', 'rulebook' => $this->rulebook]
                + $this->vocabulary->versions(),
            'card' => [
                'slug' => $card->slug, 'number' => $card->number, 'name' => $card->name, 'type' => $card->type,
                'sets' => $card->sets,
            ],
            'text' => $card->text,
            'status' => self::cardStatus($lines),
            'lines' => $lines,
        ];
    }

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return list<array<string, mixed>>
     */
    private static function linkOptions(array $lines): array
    {
        foreach ($lines as $i => $line) {
            if ($line['genre'] !== 'choice_options' || $i === 0 || !\is_array($lines[$i - 1]['ability'] ?? null)) {
                continue;
            }
            foreach ($lines[$i - 1]['ability']['effects'] as $e => $effect) {
                if (($effect['kind'] ?? null) === 'choice' && $effect['options'] === []) {
                    $lines[$i - 1]['ability']['effects'] = self::bothInstead(
                        $lines[$i - 1]['ability']['effects'],
                        $e,
                        $line['options'],
                    );
                    unset($lines[$i]['options']);
                    $lines[$i]['ofLine'] = $lines[$i - 1]['index'];
                    $lines[$i - 1]['status'] = LineReader::status($lines[$i - 1]['ability']);
                    break;
                }
            }
        }

        return $lines;
    }

    /**
     * The options fill the choice that awaits them, and « choose both instead » that follows it in the same effect
     * chooses among the same options (10.31): both choices carry them. « Give a friendly Unit these effects » before
     * that choice gives every option: the instruction carries them too, so that its default branch says which
     * effects it gives.
     *
     * @param list<array<string, mixed>> $effects
     * @param list<array<string, mixed>> $options
     *
     * @return list<array<string, mixed>>
     */
    private static function bothInstead(array $effects, int $at, array $options): array
    {
        $effects[$at]['options'] = $options;
        foreach ($effects as $e => $effect) {
            if ($e > $at && ($effect['kind'] ?? null) === 'choice' && $effect['mode'] === 'both'
                && $effect['options'] === []) {
                $effects[$e]['options'] = $options;
            }
            if ($e < $at && self::designatesTheOptions($effect)) {
                $text = $effect['text'];
                unset($effect['text']);
                $effects[$e] = $effect + ['options' => $options, 'text' => $text];
            }
        }

        return $effects;
    }

    /**
     * « these effects » : an instruction whose object is the effects the `//` line lists.
     *
     * @param array<string, mixed> $effect
     */
    private static function designatesTheOptions(array $effect): bool
    {
        return ($effect['kind'] ?? null) === 'instruction' && !isset($effect['options'])
            && ($effect['object']['ref'] ?? null) === 'this' && ($effect['object']['types'] ?? null) === ['effect'];
    }

    /** @param list<array<string, mixed>> $lines */
    private static function cardStatus(array $lines): string
    {
        $statuses = array_column($lines, 'status');
        if ($statuses === []) {
            return 'empty';
        }
        $unparsed = \count(array_keys($statuses, 'unparsed', true));
        $read = \count(array_keys($statuses, 'read', true));
        if ($unparsed === 0) {
            return 'complete';
        }

        return $read === 0 ? 'unparsed' : 'partial';
    }
}
