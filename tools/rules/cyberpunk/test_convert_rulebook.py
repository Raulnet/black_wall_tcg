#!/usr/bin/env python3
"""La conversion du PDF des Comprehensive Rules, éprouvée sur des pages montées à la main et sur le
PDF suivi.

Les pages montées imitent les deux lectures que la conversion fait du même PDF : la mise en page de
`pdftotext -layout` et l'arbre balisé de `pdfinfo -struct-text`. Le dernier test relit le PDF réel
et n'existe que là où poppler est installé.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
"""
import os
import shutil
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

convert_rulebook = __import__('convert-rulebook')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
PDF = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/RULECyberpunkTCG_EN_2026-11-17.pdf')
RULEBOOK = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md')

HEADER = '12/3/26, 10:21 PM                         Official Comprehensive Rules | Cyberpunk TCG'
FOOTER = 'https://cyberpunktcg.com/comprehensive-rules                                        {}/57'

LAYOUT = '\n'.join([
    HEADER,
    '   COMPREHENSIVE RULES                                          L A S T U P D AT E D',
    '                                                                NOV 17, 2026',
    '   TABLE OF CONTENTS',
    '   01        GAME OVERVIEW',
    '        §           Win Conditions',
    '   §         CREDITS',
    FOOTER.format(1),
    '\f' + HEADER,
    '         01         GAME OVERVIEW',
    '',
    '          WIN CONDITIONS',
    '',
    '   1.10             If you have seven (7) or more Gig dice in the friendly Gig area, you win the',
    '                    game. A value-',
    '                    pair counts.',
    '',
    '     1.10.1           A Rival plays a Unit with             , which allows it.',
    '',
    '                           EXAMPLE:    A card effect says “Draw 2.” You draw the',
    '                          first card.',
    '',
    '   Fig. 1 – Card Diagram',
    FOOTER.format(2),
    '\f' + HEADER,
    '   1.11',
    '',
    '                    NAME',
    '     1.11.1           A name.',
    '   1.12',
    '     1.12.1           The          trigger is shorthand.',
    '   1.13',
    '',
    '                    SELL FOR TURN',
    '                    As an action during your Main phase, you may sell.',
    '   stray words at the margin',
    '                    CREDITS',
    '   WEIRDCO STAFF',
    FOOTER.format(3),
])

STRUCT = '\n'.join([
    'Document',
    '  Art',
    '    "1.10.1"',
    '    P (block)',
    '      NonStruct',
    '        "A Rival plays a Unit with "',
    '      Figure ["ADRENALINE"]',
    '        ""',
    '      NonStruct',
    '        ", which allows it."',
    '  Art',
    '    "1.12"',
    '    H3 (block)',
    '      Figure ["CALL"]',
    '        ""',
    '  Art',
    '    "1.12.1"',
    '    P (block)',
    '      NonStruct',
    '        "The "',
    '      Figure ["CALL"]',
    '        ""',
    '      NonStruct',
    '        " trigger is shorthand."',
])


class ConversionTest(unittest.TestCase):
    """Une page montée à la main, ce qu'elle doit devenir, et ce que le rapport doit dire."""

    @classmethod
    def setUpClass(cls):
        cls.text, cls.report = convert_rulebook.convert(LAYOUT, STRUCT)
        cls.lines = cls.text.split('\n')

    def test_the_document_opens_on_its_title_and_the_revision_the_pdf_prints(self):
        self.assertEqual(['# COMPREHENSIVE RULES', '', '## NOV 17, 2026'], self.lines[:3])

    def test_the_table_of_contents_and_the_credits_are_dropped_and_counted(self):
        self.assertNotIn('Win Conditions', self.text)
        self.assertNotIn('WEIRDCO', self.text)
        self.assertNotIn('CREDITS', self.text)
        self.assertEqual(6, self.report.dropped['en-tête/pied de page'])
        self.assertEqual(2, self.report.dropped['crédits'], 'le titre CREDITS et ce qui le suit')

    def test_a_chapter_and_a_bare_subtitle_keep_the_shape_of_the_document(self):
        self.assertIn('## 01 GAME OVERVIEW', self.lines)
        self.assertIn('##### WIN CONDITIONS', self.lines)

    def test_a_rule_is_one_line_and_a_word_cut_after_its_hyphen_is_rejoined(self):
        self.assertIn('1.10 If you have seven (7) or more Gig dice in the friendly Gig area, you win '
                      'the game. A value-pair counts.', self.lines)
        self.assertEqual(['value-pair'], self.report.hyphen_joins)

    def test_an_example_is_one_line_and_starts_with_its_label(self):
        self.assertIn('EXAMPLE: A card effect says “Draw 2.” You draw the first card.', self.lines)

    def test_a_figure_caption_is_dropped_and_listed(self):
        self.assertNotIn('Card Diagram', self.text)
        self.assertEqual(['Fig. 1 – Card Diagram'], self.report.captions)

    def test_an_icon_takes_its_alternative_text_between_braces_and_the_tagged_spacing(self):
        self.assertIn('1.10.1 A Rival plays a Unit with {ADRENALINE}, which allows it.', self.lines)
        self.assertIn('1.12.1 The {CALL} trigger is shorthand.', self.lines)
        self.assertEqual(2, self.report.icons_placed)

    def test_a_numbered_subtitle_takes_the_title_on_the_line_after_its_number(self):
        self.assertIn('##### 1.11 NAME', self.lines)

    def test_a_numbered_subtitle_that_is_only_an_icon_takes_its_alternative_text(self):
        self.assertIn('##### 1.12 CALL', self.lines)
        self.assertEqual(['1.12 CALL'], self.report.heading_icons)

    def test_a_sentence_without_a_number_under_a_numbered_subtitle_is_kept_and_listed(self):
        self.assertIn('As an action during your Main phase, you may sell.', self.lines)
        self.assertEqual(1, len(self.report.heading_prose))

    def test_a_line_no_shape_reads_is_written_as_is_and_listed(self):
        self.assertIn('stray words at the margin', self.lines)
        self.assertEqual(1, len(self.report.unranged))

    def test_two_passes_give_the_same_bytes(self):
        self.assertEqual(self.text, convert_rulebook.convert(LAYOUT, STRUCT)[0])


class IconTest(unittest.TestCase):
    """Une icône que son contexte ne retrouve pas est LISTÉE et jamais posée au hasard."""

    def test_an_icon_whose_context_is_not_in_the_text_is_listed(self):
        struct = STRUCT.replace('", which allows it."', '", which allows nothing."')
        _text, report = convert_rulebook.convert(LAYOUT, struct)
        self.assertEqual(1, len(report.icons_unplaced))
        self.assertIn('{ADRENALINE}', report.icons_unplaced[0])

    def test_two_contiguous_icons_stay_contiguous_and_in_order(self):
        tokens = [('break', 'P (block)'), ('text', 'reads "'), ('figure', 'PLAY'),
                  ('figure', 'ATTACK'), ('text', ' Adjust a Gig.')]
        inline, _headings = convert_rulebook.icons(tokens)
        entries = [convert_rulebook.Paragraph('prose', 1, None, 'EXAMPLE: reads "     Adjust a Gig.')]
        convert_rulebook.place_icons(entries, inline, convert_rulebook.Report())
        self.assertEqual('EXAMPLE: reads "{PLAY}{ATTACK} Adjust a Gig.', entries[0].text)

    def test_a_document_without_a_revision_is_refused(self):
        with self.assertRaises(ValueError):
            convert_rulebook.convert(LAYOUT.replace('NOV 17, 2026', ''), STRUCT)


@unittest.skipUnless(shutil.which('pdftotext') and shutil.which('pdfinfo'), 'poppler absent')
class TrackedDocumentTest(unittest.TestCase):
    """Le markdown suivi EST la conversion du PDF suivi — aucune retouche à la main."""

    @classmethod
    def setUpClass(cls):
        cls.text, cls.report = convert_rulebook.convert(*convert_rulebook.extract(PDF))

    def test_the_tracked_document_is_the_conversion_of_the_tracked_pdf(self):
        with open(RULEBOOK, encoding='utf-8') as handle:
            self.assertEqual(handle.read(), self.text)

    def test_nothing_is_left_unranged_and_every_icon_is_placed(self):
        """Mesuré sur la révision « NOV 17, 2026 » : 56 icônes posées dans le texte, 8 sous-titres
        qui n'en sont qu'une, aucune ligne non rangée."""
        self.assertEqual([], self.report.unranged)
        self.assertEqual([], self.report.icons_unplaced)
        self.assertEqual([], self.report.untitled)
        self.assertEqual(56, self.report.icons_placed)
        self.assertEqual(8, len(self.report.heading_icons))

    def test_the_eight_glossary_headings_that_are_only_an_icon_take_the_alt_read_in_the_pdf(self):
        self.assertEqual(['11.22 CALL', '11.23 DEFEATED', '11.24 PLAY', '11.25 ATTACK', '11.27 ADRENALINE',
                          '11.28 BLOCKER', '11.29 GO SOLO', '11.30 QUICK'], self.report.heading_icons)


if __name__ == '__main__':
    unittest.main(verbosity=2)
