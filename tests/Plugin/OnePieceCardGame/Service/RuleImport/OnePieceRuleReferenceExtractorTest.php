<?php

declare(strict_types=1);

namespace App\Tests\Plugin\OnePieceCardGame\Service\RuleImport;

use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRulebookParser;
use App\Plugin\OnePieceCardGame\Service\RuleImport\OnePieceRuleReferenceExtractor;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every citation form of the « Règles complètes » 1.2.1, then every false friend, each on a
 * sentence copied from the document (the entry number in the provider key is where it is printed).
 *
 * **The counts of the last test are MEASUREMENTS of the document** (tasks one-piece/E0/2.2 and
 * 1.1.3, the numbers written with dots since ADR 0183), not thresholds: a revision of the rules
 * moves them, and that is the result to read.
 */
final class OnePieceRuleReferenceExtractorTest extends TestCase
{
    private const DOCUMENT = '/src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md';

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function citations(): iterable
    {
        yield '1.3.9.1 — (Voir N.N.N.N.)' => [
            "Le coût d'une carte correspond au nombre inscrit dans son coin supérieur gauche. (Voir 6.5.3.1.)",
            ['6.5.3.1'],
        ];
        yield '1.3.9.2 — (Voir N.N.), two segments' => [
            "Le coût d'activation fait référence à un paiement nécessaire pour activer l'effet d'une carte. "
            . '(Voir 8.3.)',
            ['8.3'],
        ];
        yield '7.1 — three (voir …) in one entry' => [
            'Quand une attaque est effectuée, la partie progresse à Combat (voir 6.5.6.) et se poursuit dans '
            . "l'ordre, de l'étape d'Attaque (voir 7.1.1.) jusqu'à l'étape de Dégâts (voir 7.1.4.).",
            ['6.5.6', '7.1.1', '7.1.4'],
        ];
        yield '6.5.2 — « N.N.N. Titre », four times' => [
            'Pendant la phase Principale, vous pouvez effectuer les actions de phase Principale suivantes : '
            . "« 6.5.3. Jouer une carte », « 6.5.4. Activer l'effet d'une carte », « 6.5.5. Donner des cartes "
            . 'DON!! » et « 6.5.6. Combat ».',
            ['6.5.3', '6.5.4', '6.5.5', '6.5.6'],
        ];
        yield '7.1.4.1 — two bare numbers in the sentence' => [
            'le combat est gagné et le résultat sera soit 7.1.4.1.1. soit 7.1.4.1.2., selon la catégorie de '
            . 'la carte attaquée.',
            ['7.1.4.1.1', '7.1.4.1.2'],
        ];
        yield '4.10.2 — no final dot' => [
            'Cependant, si 4.10.1 n\'est pas résolu, la clause suivante ne peut pas être appliquée.',
            ['4.10.1'],
        ];
        yield '8.3.1.3.1 — no final dot, after « consulter »' => [
            'De plus, veuillez consulter 10.2.13.5 pour le traitement de [Une fois par tour] dans ce cas.',
            ['10.2.13.5'],
        ];
        yield '1.2.2 — (Voir N. Titre), a chapter' => [
            'il perd la partie conformément au traitement des règles lors du prochain traitement des règles. '
            . '(Voir 9. Traitement des règles)',
            ['9'],
        ];
        yield '6.5.6.2 — « N. Titre », a chapter' => [
            "Pour plus d'informations sur les combats, veuillez vous référer à « 7. Attaques de carte et "
            . 'combats » un peu plus bas.',
            ['7'],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('citations')]
    public function test_it_reads_each_citation_form_of_the_document(string $text, array $expected): void
    {
        self::assertSame($expected, (new OnePieceRuleReferenceExtractor())->extract($text));
    }

    public function test_a_number_in_the_pdf_dashed_form_is_not_read(): void
    {
        // ADR 0183: the document writes dots, so a dashed number is no longer one of its citations.
        self::assertSame([], (new OnePieceRuleReferenceExtractor())->extract('(Voir 6-5-3-1.)'));
    }

    public function test_a_number_cited_twice_is_returned_once(): void
    {
        self::assertSame(
            ['7.1.5', '7.1.2'],
            (new OnePieceRuleReferenceExtractor())->extract('(voir 7.1.5.) puis (voir 7.1.2.), (voir 7.1.5.)'),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function falseFriends(): iterable
    {
        yield 'header — the version, dotted like entry 1.2.1, which exists' => ['Version 1.2.1'];
        yield 'header — the date' => ['Dernière mise à jour : 28/08/2026'];
        yield '4.5.3 — « 0. Si », a number, a dot and a capital' => [
            'Quand il est indiqué de « piocher X cartes », rien ne se passe si X est égal à 0. Si X est égal à 1 '
            . 'ou plus, répétez la séquence « Piocher une carte. » autant de fois que X.',
        ];
        yield '5.1.2 — quantities' => [
            "Chaque joueur a besoin d'exactement 1 carte Leader, d'un deck de 50 cartes et d'un deck DON!! de 10 "
            . 'cartes pour jouer.',
        ];
        yield '6.5.5.2 — a signed power' => [
            'Les cartes Leader et les cartes Personnage gagnent +1000 de puissance pendant votre tour pour chaque '
            . 'carte DON!! qui leur est donnée.',
        ];
        yield '8.3.1.5 — a circled cost' => [
            "Les coûts d'activation peuvent être désignés par l'utilisation d'un symbole comme ①.",
        ];
        yield '8.3.1.6 — DON!! -X' => [
            "Les coûts d'activation peuvent être indiqués par l'utilisation d'un symbole tel que « DON!! -X ».",
        ];
        yield '8.3.2 — [DON!! xX]' => [
            "Un texte d'effet peut inclure des éléments tels que [DON!! xX], [Votre tour] et [Tour adverse].",
        ];
        yield '2.14.2 — « avoir plus de 4 » is not « voir »' => [
            'il ne doit pas y avoir plus de 4 cartes ayant le même numéro de carte dans votre deck.',
        ];
    }

    #[DataProvider('falseFriends')]
    public function test_a_false_friend_of_the_document_cites_nothing(string $text): void
    {
        self::assertSame([], (new OnePieceRuleReferenceExtractor())->extract($text));
    }

    public function test_it_measures_the_citations_of_the_real_rulebook(): void
    {
        $contents = file_get_contents(dirname(__DIR__, 5) . self::DOCUMENT);
        self::assertIsString($contents);
        $rules = (new OnePieceRulebookParser())->parse($contents)->rules;
        $extractor = new OnePieceRuleReferenceExtractor();

        $known = [];
        foreach ($rules as $entry) {
            $known[$entry->ruleIndex] = true;
        }

        $extracted = 0;
        $resolved = 0;
        $self = 0;
        $dangling = [];
        $citing = 0;
        foreach ($rules as $entry) {
            $targets = $extractor->extract($entry->text);
            $citing += $targets === [] ? 0 : 1;
            foreach ($targets as $target) {
                ++$extracted;
                if ($target === $entry->ruleIndex) {
                    ++$self;
                } elseif (isset($known[$target])) {
                    ++$resolved;
                } else {
                    $dangling[] = $entry->ruleIndex . ' -> ' . $target;
                }
            }
        }

        // Measured on the 1.2.1: 48 citations (45 dotted, 3 chapters) in 36 entries, all resolved.
        self::assertSame(48, $extracted);
        self::assertSame(36, $citing);
        self::assertSame(48, $resolved);
        self::assertSame(0, $self);
        self::assertSame([], $dangling);
    }
}
