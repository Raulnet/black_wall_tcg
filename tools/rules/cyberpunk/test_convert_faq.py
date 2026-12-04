#!/usr/bin/env python3
"""La conversion du PDF de la FAQ officielle, éprouvée sur une page montée à la main et sur le PDF
suivi.

La page montée imite les deux lectures que la conversion fait du même PDF : la mise en page de
`pdftotext -layout` (les espaces, un blanc à la place d'une icône) et l'arbre balisé de
`pdfinfo -struct-text` (la structure, les icônes, des lignes collées sans espace). Le dernier test
relit le PDF réel et n'existe que là où poppler est installé.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
"""
import os
import shutil
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

convert_faq = __import__('convert-faq')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
PDF = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN_2026-11-09.pdf')
FAQ = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN.md')

HEADER = '12/5/26, 12:09 AM                              Rules FAQ | Cyberpunk TCG'
FOOTER = 'https://cyberpunktcg.com/rules-faq                                       {}/51'

LAYOUT = '\n'.join([
    HEADER,
    '   RULES FAQ                                            L A S T U P D AT E D',
    '   Official FAQs for Cyberpunk Trading Card Game.       NOVEMBER 9, 2026',
    '   GENERAL FAQS',
    '   Keyword and general answers that apply to every game.',
    '      If a Unit has            , can I use its      the turn',
    '      it\'s played?',
    '',
    '      No',
    FOOTER.format(1),
    '\f' + HEADER,
    '   CARD FAQS',
    '               ADAM SMASHER: ENDER OF LEGENDS',
    '      Can you resolve the now-',
    '      pending effect?',
    '',
    '      Yes.',
    FOOTER.format(2),
])

STRUCT = '\n'.join([
    'Document',
    '  NonStruct',
    '    H1 (block)',
    '      NonStruct',
    '        "RULES FAQ"',
    '    P (block)',
    '      NonStruct',
    '        "Official FAQs for Cyberpunk Trading Card Game."',
    '    NonStruct',
    '      "LAST UPDATED"',
    '    NonStruct',
    '      "NOVEMBER 9, 2026"',
    '    H2 (block)',
    '      NonStruct',
    '        "GENERAL FAQS"',
    '    P (block)',
    '      NonStruct',
    '        "Keyword and general answers that apply to every game."',
    '    L (block)',
    '      LI (block)',
    '        ""',
    '        P (block)',
    '          NonStruct',
    '            "If a Unit has "',
    '          Figure ["Adrenaline"]',
    '            ""',
    '          NonStruct',
    '            ", can I use its "',
    '          Figure ["Spend"]',
    '            ""',
    '          NonStruct',
    '            " the turnit\'s played?"',
    '        NonStruct',
    '          NonStruct',
    '            "No"',
    '    H2 (block)',
    '      NonStruct',
    '        "CARD FAQS"',
    '    H3 (block)',
    '      ""',
    '      Link (inline)',
    '        NonStruct',
    '          "ADAM SMASHER: ENDER OF LEGENDS"',
    '        Object 17 0',
    '    L (block)',
    '      LI (block)',
    '        ""',
    '        P (block)',
    '          NonStruct',
    '            "Can you resolve the now-pending effect?"',
    '        NonStruct',
    '          NonStruct',
    '            "Yes."',
])


class ConversionTest(unittest.TestCase):
    """Une page montée à la main, ce qu'elle doit devenir, et ce que le rapport doit dire."""

    @classmethod
    def setUpClass(cls):
        cls.text, cls.report = convert_faq.convert(LAYOUT, STRUCT)
        cls.lines = cls.text.split('\n')

    def test_the_document_opens_on_its_title_and_carries_the_revision_the_pdf_prints(self):
        self.assertEqual('# RULES FAQ', self.lines[0])
        self.assertIn('## NOVEMBER 9, 2026', self.lines)

    def test_a_section_is_a_level_two_heading_and_a_card_a_level_three(self):
        self.assertIn('## GENERAL FAQS', self.lines)
        self.assertIn('## CARD FAQS', self.lines)
        self.assertIn('### ADAM SMASHER: ENDER OF LEGENDS', self.lines)
        self.assertEqual((2, 1), (self.report.sections, self.report.cards))

    def test_an_icon_takes_its_alternative_text_between_braces_with_the_tagged_spacing(self):
        self.assertIn("Q1 If a Unit has {Adrenaline}, can I use its {Spend} the turn it's played?", self.lines)
        self.assertEqual({'Adrenaline': 1, 'Spend': 1}, self.report.icons)

    def test_a_line_break_the_tree_glued_takes_back_its_space(self):
        self.assertNotIn('turnit', self.text)
        self.assertEqual(1, self.report.line_breaks)

    def test_a_word_cut_after_its_hyphen_is_kept_whole_and_listed(self):
        self.assertIn('Q2 Can you resolve the now-pending effect?', self.lines)
        self.assertEqual(['now-pending'], self.report.hyphen_joins)

    def test_the_answer_carries_the_number_of_its_question(self):
        self.assertIn('A1 No', self.lines)
        self.assertIn('A2 Yes.', self.lines)
        self.assertEqual(2, self.report.questions)

    def test_page_headers_and_footers_are_dropped_and_counted(self):
        self.assertNotIn('cyberpunktcg.com', self.text)
        self.assertEqual(4, self.report.dropped_page_lines)

    def test_nothing_is_unranged_nor_unmatched(self):
        self.assertEqual([], self.report.unranged)
        self.assertEqual([], self.report.unmatched)

    def test_two_passes_give_the_same_bytes(self):
        self.assertEqual(self.text, convert_faq.convert(LAYOUT, STRUCT)[0])


class RefusalTest(unittest.TestCase):
    """Ce que la conversion ne sait pas ranger est LISTÉ, jamais deviné."""

    def test_a_text_the_layout_does_not_carry_is_written_as_is_and_listed(self):
        text, report = convert_faq.convert(LAYOUT, STRUCT.replace('"Yes."', '"Maybe."'))
        self.assertIn('A2 Maybe.', text)
        self.assertEqual(['Maybe.'], report.unmatched)

    def test_a_stray_text_leaf_is_written_as_is_and_listed(self):
        struct = STRUCT.replace('    H2 (block)\n      NonStruct\n        "CARD FAQS"',
                                '    NonStruct\n      "stray words"\n    H2 (block)\n      NonStruct\n'
                                '        "CARD FAQS"')
        text, report = convert_faq.convert(LAYOUT, struct)
        self.assertIn('stray words', text)
        self.assertEqual(['stray words'], report.unranged)

    def test_an_entry_without_its_answer_is_listed(self):
        struct = STRUCT.replace('        NonStruct\n          NonStruct\n            "Yes."', '')
        _text, report = convert_faq.convert(LAYOUT, struct)
        self.assertEqual(1, len(report.unranged))
        self.assertEqual(1, report.questions)

    def test_a_document_without_a_revision_is_refused(self):
        with self.assertRaises(ValueError):
            convert_faq.convert(LAYOUT, STRUCT.replace('"LAST UPDATED"', '"UPDATED"'))

    def test_an_icon_glued_to_its_text_on_a_line_break_stays_glued_and_is_listed(self):
        """Un navigateur peut couper une ligne contre une image sans espace : rien ne dit si la page
        en portait une, donc l'icône reste collée, comme l'arbre la donne, et le rapport le dit."""
        layout = LAYOUT.replace("      If a Unit has            , can I use its      the turn",
                                "      If a Unit has            , can I use the\n             effect, the turn")
        struct = STRUCT.replace('"If a Unit has "', '"If a Unit has "').replace(
            '", can I use its "', '", can I use the"').replace('" the turnit\'s played?"', '" effect, the turn"')
        layout = layout.replace("      it's played?", '')
        text, report = convert_faq.convert(layout, struct)
        self.assertIn('Q1 If a Unit has {Adrenaline}, can I use the{Spend} effect, the turn', text)
        self.assertEqual(1, len(report.icon_line_breaks))


@unittest.skipUnless(shutil.which('pdftotext') and shutil.which('pdfinfo'), 'poppler absent')
class TrackedDocumentTest(unittest.TestCase):
    """Le markdown suivi EST la conversion du PDF suivi — aucune retouche à la main."""

    @classmethod
    def setUpClass(cls):
        cls.text, cls.report = convert_faq.convert(*convert_faq.extract(PDF))

    def test_the_tracked_document_is_the_conversion_of_the_tracked_pdf(self):
        with open(FAQ, encoding='utf-8') as handle:
            self.assertEqual(handle.read(), self.text)

    def test_the_counts_of_the_november_9_revision(self):
        """Mesuré sur la révision « NOVEMBER 9, 2026 » : 2 sections, 141 cartes, 310 questions, 166
        icônes, rien de non rangé ni de non retrouvé. Des MESURES, pas des seuils : elles bougeront à
        la révision suivante, et c'est ce qu'un test doit faire remarquer."""
        self.assertEqual((2, 141, 310), (self.report.sections, self.report.cards, self.report.questions))
        self.assertEqual(166, sum(self.report.icons.values()))
        self.assertEqual([], self.report.unranged)
        self.assertEqual([], self.report.unmatched)
        self.assertEqual([], self.report.hyphen_joins)
        self.assertEqual([], self.report.layout_only_spaces)
        self.assertEqual(5, len(self.report.icon_line_breaks), 'Q21, Q57, Q80, Q231, Q279')


if __name__ == '__main__':
    unittest.main(verbosity=2)
