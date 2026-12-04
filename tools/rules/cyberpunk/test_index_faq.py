#!/usr/bin/env python3
"""L'index de la FAQ : le rattachement d'une section à sa carte, sur un document monté à la main et
sur les fichiers suivis.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
"""
import json
import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

index_faq = __import__('index-faq')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
FAQ = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN.md')
INDEX = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/FAQ_INDEX.md')
CARDS = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/Cards/cards.json')

DOCUMENT = '\n'.join([
    '# RULES FAQ', '', '## NOVEMBER 9, 2026', '', '## GENERAL FAQS', '',
    'Q1 Can I use {Blocker} when my Rival attacks?', '', 'A1 Yes', '',
    'Q2 Can I use {Quick} during my turn?', '', 'A2 Yes, and {Spend} too.', '',
    'Q3 Can I adjust a Gig by 0?', '', 'A3 Yes', '',
    '## CARD FAQS', '',
    '### ADAM SMASHER: ENDER OF LEGENDS', '', 'Q4 Will it trigger?', '', 'A4 No.', '',
    'Q5 Is it removed?', '', 'A5 Yes.', '',
    "### OFFDUTY MALFINI", '', 'Q6 Does it?', '', 'A6 Yes.', '',
    '### JOHNNY SILVERHAND', '', 'Q7 Which one?', '', 'A7 Yes.', '',
    '### NOBODY AT ALL', '', 'Q8 Who?', '', 'A8 No.', '',
])

CARDS_JSON = json.dumps({'cards': [
    {'name': 'Adam Smasher', 'subname': 'Ender of Legends', 'slug': 'adam-smasher-ender-of-legends',
     'card_type': 'Legend', 'printings': [{'collector_number': '001', 'is_default': True}]},
    {'name': 'Off-Duty Malfini', 'subname': None, 'slug': 'off-duty-malfini', 'card_type': 'Unit',
     'print_number': '090', 'printings': []},
    {'name': 'Johnny Silverhand', 'subname': 'Rocking Renegade', 'slug': 'johnny-silverhand-rocking-renegade',
     'card_type': 'Legend', 'printings': []},
    {'name': 'Johnny Silverhand', 'subname': 'Never Stop Fighting', 'slug': 'johnny-silverhand-never-stop-fighting',
     'card_type': 'Legend', 'printings': []},
]})


class IndexTest(unittest.TestCase):

    @classmethod
    def setUpClass(cls):
        cls.text = index_faq.build(DOCUMENT, CARDS_JSON, 'Index')
        cls.lines = cls.text.split('\n')

    def test_a_section_whose_title_is_name_and_subtitle_is_attached_to_its_card(self):
        self.assertIn('| ADAM SMASHER: ENDER OF LEGENDS | Adam Smasher: Ender of Legends (001, Legend) '
                      '| `adam-smasher-ender-of-legends` | exact | Q4–Q5 |', self.lines)

    def test_an_attachment_that_ignored_punctuation_says_so(self):
        self.assertIn('| OFFDUTY MALFINI | Off-Duty Malfini (090, Unit) | `off-duty-malfini` '
                      '| ponctuation ignorée | Q6 |', self.lines)

    def test_a_name_without_its_subtitle_is_not_attached_and_its_namesakes_are_named(self):
        line = next(line for line in self.lines if line.startswith('| JOHNNY SILVERHAND |'))
        self.assertIn('aucune carte du corpus ne porte ce titre', line)
        self.assertIn('`johnny-silverhand-rocking-renegade`', line)
        self.assertIn('`johnny-silverhand-never-stop-fighting`', line)

    def test_a_section_no_card_carries_is_listed(self):
        self.assertIn('| NOBODY AT ALL | Q8 | aucune carte du corpus ne porte ce titre | — |', self.lines)

    def test_general_questions_are_indexed_by_the_icons_of_the_question_and_its_answer(self):
        self.assertIn('| `{Blocker}` | Q1 |', self.lines)
        self.assertIn('| `{Spend}` | Q2 |', self.lines)
        self.assertIn('| `{Quick}` | Q2 |', self.lines)
        self.assertIn('| (aucun) | Q3 |', self.lines)

    def test_the_counts(self):
        self.assertIn('| questions | **8** — 3 générales, 5 de carte |', self.lines)
        self.assertIn('| rattachées à une carte du corpus | **2** |', self.lines)
        self.assertIn('| non rattachées | **2** |', self.lines)

    def test_a_document_without_a_revision_is_refused(self):
        with self.assertRaises(ValueError):
            index_faq.build(DOCUMENT.replace('## NOVEMBER 9, 2026', ''), CARDS_JSON, 'Index')


class TrackedIndexTest(unittest.TestCase):
    """L'index suivi EST celui de la FAQ et du corpus suivis ; chaque section est rattachée."""

    @classmethod
    def setUpClass(cls):
        with open(FAQ, encoding='utf-8') as handle:
            cls.faq = handle.read()
        with open(CARDS, encoding='utf-8') as handle:
            cls.cards = handle.read()
        cls.text = index_faq.build(cls.faq, cls.cards, 'Index de la FAQ Cyberpunk TCG')

    def test_the_tracked_index_is_the_index_of_the_tracked_files(self):
        with open(INDEX, encoding='utf-8') as handle:
            self.assertEqual(handle.read(), self.text)

    def test_every_card_section_of_the_november_9_revision_is_attached(self):
        """Mesuré : 141 sections de carte, 141 rattachées par leur titre exact, 0 non rattachée."""
        self.assertIn('| rattachées à une carte du corpus | **141** |', self.text)
        self.assertIn('| non rattachées | **0** |', self.text)
        self.assertNotIn('ponctuation ignorée', self.text)


if __name__ == '__main__':
    unittest.main(verbosity=2)
