<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Ast\Census\Reader;

use App\Plugin\OnePieceCardGame\Ast\Census\CensusBrackets;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusCoverage;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusFamily;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusForm;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusLine;
use App\Plugin\OnePieceCardGame\Ast\Census\CensusTallies;

/**
 * **The families a fixed pattern reads** (one-piece E4/0.2): DON!! symbols, zones, durations, signed modifiers and
 * connectors. Each pattern below is the census's INSTRUMENT, not a dictionary entry: it says where to look, and the
 * form filed is what the card prints there, normalised ({@see CensusForm::normalize()}).
 *
 * Two families also say what they met without reading it — a word the pattern announces outside every match: a
 * `during` or `until` that is no duration of the pattern; a `hand`, `trash`, `deck`, `Life` or `field` after a
 * determiner (`your`, `the`, `their`, `owner's`, `opponent's`) outside every zone and every selector (read
 * before, `1 of your Life cards` is one). Their context (the next words)
 * is rejected, to be seen. A circled digit is always read. The connectors have no such witness: what a connector
 * pattern does not match is not a connector the census can tell from a word. The zones also file `in any order`,
 * read `ordre`: it says how cards are placed in one.
 */
final readonly class PhraseReader implements CensusReader
{
    private const OWNER = "(?:[Yy]our opponent's|[Yy]our|[Tt]heir|the owner's|its owner's|the)";

    /** @var array<string, array{family: CensusFamily, pattern: string, detail: string}> */
    private const PHRASES = [
        'circled' => ['family' => CensusFamily::DonSymbols, 'detail' => 'chiffre cerclé U+2460',
            'pattern' => '/[\x{2460}-\x{2473}]/u'],
        'dingbat' => ['family' => CensusFamily::DonSymbols, 'detail' => 'chiffre cerclé U+2780',
            'pattern' => '/[\x{2780}-\x{2789}]/u'],
        'don_minus' => ['family' => CensusFamily::DonSymbols, 'detail' => 'DON!! −N',
            'pattern' => '/DON!!\s*[\x{2212}\x{FF0D}\x{2013}-]\s*\d+/u'],
        'zone' => ['family' => CensusFamily::Zones, 'detail' => '',
            'pattern' => '/(?<![\w])(?:from|to|at the (?:top|bottom|top or bottom) of|on top of|into|in|on|under) '
                . '(?:the (?:top|bottom|top or bottom) of )?' . self::OWNER
                . ' (?:hand|trash|deck|Life cards|Life area|field|cost area|DON!! deck|DON!! cards?)(?![\w])/u'],
        'order' => ['family' => CensusFamily::Zones, 'detail' => 'ordre',
            'pattern' => '/(?<![\w])in any order(?![\w])/u'],
        'duration' => ['family' => CensusFamily::Durations, 'detail' => '',
            'pattern' => "/(?<![\\w])(?:during (?:this (?:turn|battle)|your (?:opponent's )?(?:next )?turn)"
                . "|until the (?:start|end) of (?:your|your opponent's|the) (?:next )?(?:turn|End Phase|battle)"
                . '|until the end of the turn)(?![\w])/u'],
        'modifier' => ['family' => CensusFamily::Modifiers, 'detail' => '',
            'pattern' => '/(?<![\w!])(?<!DON!! )[+\x{2212}\x{FF0D}\x{2013}-]\d+(?: (?:base )?(?:power|cost))?/u'],
        'then' => ['family' => CensusFamily::Connectors, 'detail' => 'phrase', 'pattern' => '/(?<![\w])Then, /u'],
        'then_inline' => ['family' => CensusFamily::Connectors, 'detail' => 'clause', 'pattern' => '/, then(?![\w])/u'],
        'if' => ['family' => CensusFamily::Connectors, 'detail' => 'condition',
            'pattern' => '/(?<![\w])[Ii]f(?![\w])/u'],
        'when' => ['family' => CensusFamily::Connectors, 'detail' => 'déclencheur',
            'pattern' => '/(?<![\w])[Ww]hen(?![\w])/u'],
        'instead' => ['family' => CensusFamily::Connectors, 'detail' => 'remplacement',
            'pattern' => '/(?<![\w])instead(?![\w])/u'],
        'may' => ['family' => CensusFamily::Connectors, 'detail' => 'option',
            'pattern' => '/(?<![\w])(?:[Yy]ou|[Yy]our opponent|they) may(?![\w])/u'],
        'cannot' => ['family' => CensusFamily::Connectors, 'detail' => 'interdiction',
            'pattern' => '/(?<![\w])cannot(?![\w])/u'],
        'choose' => ['family' => CensusFamily::Connectors, 'detail' => 'choix',
            'pattern' => '/(?<![\w])[Cc]hoose one:/u'],
        'bullet' => ['family' => CensusFamily::Connectors, 'detail' => 'choix', 'pattern' => '/•/u'],
    ];

    /** @var array<string, array{family: CensusFamily, pattern: string}> */
    private const WITNESSES = [
        'duration' => ['family' => CensusFamily::Durations, 'pattern' => '/(?<![\w])(?:during|until)(?![\w])/u'],
        'zone' => ['family' => CensusFamily::Zones,
            'pattern' => "/(?<=your |their |the |owner's |opponent's )(?:hand|trash|deck|Life|field)(?![\w])/u"],
    ];

    public function __construct(private CensusBrackets $brackets)
    {
    }

    public function read(CensusLine $line, CensusTallies $tallies, CensusCoverage $coverage): void
    {
        $matched = [];
        foreach (self::PHRASES as $key => $phrase) {
            preg_match_all($phrase['pattern'], $line->prose, $found, \PREG_OFFSET_CAPTURE, $line->bodyStart);
            foreach ($found[0] as [$text, $offset]) {
                if ($line->inSpan($offset)) {
                    continue;
                }
                $form = $phrase['family'] === CensusFamily::DonSymbols && $key !== 'don_minus'
                    ? $text
                    : CensusForm::normalize($text, $this->brackets);
                $tallies->file($phrase['family'], $form, $line->card, $phrase['detail']);
                $coverage->mark($offset, \strlen($text));
                $matched[$key][$offset] = $offset + \strlen($text);
            }
        }
        foreach (self::WITNESSES as $key => $witness) {
            preg_match_all($witness['pattern'], $line->prose, $found, \PREG_OFFSET_CAPTURE, $line->bodyStart);
            foreach ($found[0] as [, $offset]) {
                if (!$line->inSpan($offset) && !$coverage->isCovered($offset)
                    && !self::inside($matched[$key] ?? [], $offset)) {
                    $context = CensusForm::context($line->prose, $offset, 2, 4, $this->brackets);
                    $tallies->reject($witness['family'], $context, $line->card);
                }
            }
        }
    }

    /**
     * @param array<int, int> $spans start => end
     */
    private static function inside(array $spans, int $offset): bool
    {
        foreach ($spans as $start => $end) {
            if ($offset >= $start && $offset < $end) {
                return true;
            }
        }

        return false;
    }
}
