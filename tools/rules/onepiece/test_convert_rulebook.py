#!/usr/bin/env python3
"""Tests du convertisseur des Règles complètes de One Piece Card Game.

Deux familles :

- des cas écrits à la main, qui tiennent chaque forme que le convertisseur sait lire — ils
  tournent partout, sans PDF ni `pdftotext` ;
- les MESURES du document suivi : chapitres, entrées, profondeurs, anomalies, mots. Ce ne sont
  pas des seuils choisis, ce sont des comptes du document 1.2.1 — une nouvelle révision les fait
  bouger, et ce mouvement est le résultat qu'on lit, pas un défaut. Elles demandent `pdftotext`
  (le PDF est la source suivie) et sont sautées sans lui, en le disant.

    python3 -m unittest discover -s tools/rules/onepiece -p 'test_*.py'
"""
import collections
import importlib.util
import os
import shutil
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))
DOCUMENT = os.path.join(ROOT, 'src', 'Plugin', 'OnePieceCardGame', 'document')
PDF = os.path.join(DOCUMENT, 'OnePiece_Regles_completes_fr_FR_1.2.1.pdf')
MARKDOWN = os.path.join(DOCUMENT, 'OnePiece_Regles_completes_fr_FR.md')

_spec = importlib.util.spec_from_file_location('onepiece_convert', os.path.join(HERE, 'convert-rulebook.py'))
convert = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(convert)

# Une page de garde, un sommaire et un corps minimal, dans la mise en page de `pdftotext -layout`.
SAMPLE = '\n'.join([
    '                ONE PIECE CARD GAME - Règles complètes',
    '                                   Version 9.9',
    '',
    'Dernière mise à jour : 01/01/2030',
    '',
    'Table des matières',
    'Contenu des Règles complètes ..........................................',
    '1. Présentation du jeu .................................................. 1',
    '2. Divers ............................................................... 2',
    '',
    'Contenu des Règles complètes',
    '1. Présentation du jeu',
    '   1-1. Nombre de joueurs',
    '      1-1-1. Ce jeu se joue à deux, et le texte de cette entrée est',
    '                replié sur deux lignes.',
    '      1-1-2. Une entrée coupée par une page',
    '',
    '                                                                   1',
    '\f             continue ici, puis renvoie à (voir 1-',
    '             1-1.) et à 1 carte du dessus.',
    '   1-2 Titre sans point final',
    '      1.2.1. Numéro à points',
    '              I.    Première étape.',
    '              II.   Seconde étape.',
    '2. Divers',
    '  2-1.     Des     espaces     de     justification.',
    '                                                                   2',
])


class FormsTest(unittest.TestCase):
    """Chaque forme lue, sur un document écrit à la main."""

    def setUp(self):
        self.document = convert.parse(SAMPLE)
        self.lines = {entry.number: entry.line() for entry in self.document.entries}

    def test_header_table_of_contents_and_page_numbers_are_split_off(self):
        self.assertEqual(['ONE PIECE CARD GAME - Règles complètes', 'Version 9.9',
                          'Dernière mise à jour : 01/01/2030'], self.document.header)
        self.assertEqual(4, len(self.document.table_of_contents))
        self.assertEqual([1, 2], self.document.page_numbers)

    def test_prose_before_the_first_chapter_is_kept(self):
        self.assertEqual(['Contenu des Règles complètes'], self.document.prose)

    def test_a_folded_entry_is_glued_on_one_line(self):
        self.assertEqual('1-1-1. Ce jeu se joue à deux, et le texte de cette entrée est replié sur deux lignes.',
                         self.lines['1-1-1'])

    def test_an_entry_split_by_a_page_keeps_its_text_and_loses_the_page_number(self):
        self.assertEqual('1-1-2. Une entrée coupée par une page continue ici, puis renvoie à (voir 1-1-1.) '
                         'et à 1 carte du dessus.', self.lines['1-1-2'])

    def test_a_number_that_starts_a_continuation_line_is_not_an_entry(self):
        """« 1 carte du dessus » et « 1-1.) » commencent une ligne sans commencer une entrée."""
        self.assertEqual(['1', '1-1', '1-1-1', '1-1-2', '1-2', '1-2-1', '2', '2-1'],
                         [entry.number for entry in self.document.entries])

    def test_non_canonical_numbers_are_read_and_copied_as_printed(self):
        self.assertEqual('1-2 Titre sans point final', self.lines['1-2'])
        self.assertEqual('1.2.1. Numéro à points I. Première étape. II. Seconde étape.', self.lines['1-2-1'])

    def test_justification_spaces_are_squashed(self):
        self.assertEqual('2-1. Des espaces de justification.', self.lines['2-1'])

    def test_every_departure_is_published(self):
        self.assertEqual([
            '(avant 1): prose hors numérotation — « Contenu des Règles complètes »',
            '1-1-2: référence coupée par la ligne, recollée — « 1-1-1.) »',
            '1-2: missing_final_dot — « 1-2 »',
            '1-2-1: dotted — « 1.2.1. »',
            '1-2-1: liste en chiffres romains — « I. »',
            '1-2-1: liste en chiffres romains — « II. »',
        ], self.document.anomalies)

    def test_render(self):
        markdown = convert.render(self.document)
        self.assertTrue(markdown.startswith('# ONE PIECE CARD GAME - Règles complètes\n\nVersion 9.9\n\n'
                                            'Dernière mise à jour : 01/01/2030\n\nContenu des Règles complètes\n\n'
                                            '## 1. Présentation du jeu\n\n1-1. Nombre de joueurs\n1-1-1. '))
        self.assertIn('\n1.2.1. Numéro à points I. Première étape. II. Seconde étape.\n\n## 2. Divers\n\n'
                      '2-1. Des espaces de justification.\n', markdown)
        self.assertFalse(markdown.endswith('\n\n'))

    def test_blank_lines_only_in_the_header_and_around_a_chapter(self):
        assert_spacing(self, convert.render(self.document), self.document)


def assert_spacing(test: unittest.TestCase, markdown: str, document) -> None:
    """La règle de la task E0/1.1.2 : une ligne vide sépare les lignes de l'en-tête et encadre un
    titre `## N. Titre`, et nulle part ailleurs — jamais entre deux entrées, jamais deux de suite.
    Hors en-tête, toute ligne non vide est un titre de chapitre ou une entrée entière."""
    lines = markdown.split('\n')[:-1]
    first_chapter = next(i for i, line in enumerate(lines) if line.startswith('## '))
    head = lines[:first_chapter]
    test.assertEqual(['' if i % 2 else line for i, line in enumerate(head)], head)
    test.assertEqual(len(document.header) + len(document.prose), len([line for line in head if line]))
    for index, line in enumerate(lines):
        if line == '':
            test.assertNotEqual('', lines[index - 1], f'deux lignes vides de suite, ligne {index + 1}')
            if index > first_chapter - 1:
                test.assertTrue(lines[index - 1].startswith('## ') or lines[index + 1].startswith('## '),
                                f'ligne vide entre deux entrées, ligne {index + 1}')
    body = [line for line in lines[first_chapter:] if line]
    test.assertEqual([('## ' if entry.depth == 1 else '') + entry.line() for entry in document.entries], body)


class SuccessorTest(unittest.TestCase):

    def test_first_child_sibling_and_ancestor_sibling(self):
        self.assertTrue(convert.is_successor('1-2', '1-2-1'))
        self.assertTrue(convert.is_successor('1-2-1', '1-2-2'))
        self.assertTrue(convert.is_successor('1-2-1-1', '1-3'))
        self.assertTrue(convert.is_successor('1-2-1-1', '2'))
        self.assertTrue(convert.is_successor(None, '1'))

    def test_anything_else_is_refused(self):
        self.assertFalse(convert.is_successor('4-6-2-2', '6-2-1'))
        self.assertFalse(convert.is_successor('1-2', '1-4'))
        self.assertFalse(convert.is_successor(None, '2'))


@unittest.skipIf(shutil.which('pdftotext') is None, 'pdftotext absent : les mesures du document suivi sont sautées')
class DocumentMeasuresTest(unittest.TestCase):
    """Les comptes du document 1.2.1 — des MESURES, pas des seuils."""

    @classmethod
    def setUpClass(cls):
        cls.raw = convert.extract(PDF)
        cls.document = convert.parse(cls.raw)
        cls.markdown = convert.render(cls.document)

    def test_the_tracked_markdown_is_reproduced_byte_for_byte(self):
        with open(MARKDOWN, encoding='utf-8') as handle:
            self.assertEqual(handle.read(), self.markdown)

    def test_header(self):
        self.assertEqual(['ONE PIECE CARD GAME - Règles complètes', 'Version 1.2.1',
                          'Dernière mise à jour : 28/08/2026'], self.document.header)

    def test_table_of_contents_and_page_numbers(self):
        self.assertEqual(13, len(self.document.table_of_contents))   # son titre, sa ligne d'en-tête, 11 chapitres
        self.assertEqual(list(range(1, 31)), self.document.page_numbers)

    def test_blank_lines_only_in_the_header_and_around_a_chapter(self):
        """25 lignes vides sur 514 : 3 dans l'en-tête, 2 par chapitre — contre 488 sur 977 avant la
        task E0/1.1.2, une après chaque entrée."""
        assert_spacing(self, self.markdown, self.document)
        lines = self.markdown.split('\n')[:-1]
        self.assertEqual((514, 25), (len(lines), lines.count('')))

    def test_eleven_chapters(self):
        chapters = [line for line in self.markdown.split('\n') if line.startswith('## ')]
        self.assertEqual(11, len(chapters))
        self.assertEqual('## 11. Divers', chapters[-1])

    def test_entries_and_depths(self):
        depths = collections.Counter(entry.depth for entry in self.document.entries)
        self.assertEqual(485, len(self.document.entries))
        self.assertEqual({1: 11, 2: 64, 3: 221, 4: 149, 5: 36, 6: 4}, dict(depths))

    def test_no_number_twice(self):
        numbers = [entry.number for entry in self.document.entries]
        self.assertEqual(len(numbers), len(set(numbers)))

    def test_every_entry_has_its_parent(self):
        seen = {entry.number for entry in self.document.entries}
        self.assertEqual([], [entry.number for entry in self.document.entries
                              if entry.parent is not None and entry.parent not in seen])

    def test_the_anomalies(self):
        self.assertEqual([
            '(avant 1): prose hors numérotation — « Contenu des Règles complètes »',
            '2-13: missing_final_dot — « 2-13 »',
            '3-1-3: missing_final_dot — « 3-1-3 »',
            '4-6-2-2: référence coupée par la ligne, recollée — « (4-6-2-1.) »',
            '7-1-4-1: référence coupée par la ligne, recollée — « 7-1-4-1-2., »',
            '8-1-3-3-5: liste en chiffres romains — « I. »',
            '8-1-3-3-5: liste en chiffres romains — « II. »',
            '8-1-3-3-5: liste en chiffres romains — « III. »',
            '8-1-3-4: missing_final_dot — « 8-1-3-4 »',
            '8-4: dotted — « 8.4. »',
            '8-6-3: dotted — « 8.6.3. »',
        ], self.document.anomalies)

    def test_no_character_is_lost_or_changed(self):
        """La suite des caractères non blancs du corps extrait — page de garde comprise, sommaire et
        numéros de page déduits — est celle du markdown, marques `#` déduites."""
        extracted = ''.join(''.join(line.split()) for line in self.document.header + self.document.body_lines)
        rendered = ''.join(''.join(line.lstrip('#').split()) for line in self.markdown.split('\n'))
        self.assertEqual(extracted, rendered)

    def test_no_word_is_lost(self):
        """Le même nombre de mots, aux deux références recollées près : `(4-` + `6-2-1.)` était un
        mot coupé par la ligne, pas deux mots."""
        extracted = sum(len(line.split()) for line in self.document.header + self.document.body_lines)
        rendered = sum(len([word for word in line.split() if word not in ('#', '##')])
                       for line in self.markdown.split('\n'))
        glued = sum('référence coupée' in anomaly for anomaly in self.document.anomalies)
        self.assertEqual(2, glued)
        self.assertEqual(extracted - glued, rendered)

    def test_the_raw_extraction_minus_layout_is_the_body(self):
        """Le corps compté ci-dessus est bien TOUT le texte extrait moins le sommaire et les pages."""
        raw = sum(len(line.split()) for line in self.raw.replace('\f', '\n').split('\n'))
        table = sum(len(line.split()) for line in self.document.table_of_contents)
        body = sum(len(line.split()) for line in self.document.header + self.document.body_lines)
        self.assertEqual(raw - table - len(self.document.page_numbers), body)


if __name__ == '__main__':
    unittest.main()
