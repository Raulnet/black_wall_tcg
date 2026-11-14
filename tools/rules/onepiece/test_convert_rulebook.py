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
import difflib
import importlib.util
import os
import re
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
        self.assertEqual('1.1.1. Ce jeu se joue à deux, et le texte de cette entrée est replié sur deux lignes.',
                         self.lines['1.1.1'])

    def test_an_entry_split_by_a_page_keeps_its_text_and_loses_the_page_number(self):
        self.assertEqual('1.1.2. Une entrée coupée par une page continue ici, puis renvoie à (voir 1.1.1.) '
                         'et à 1 carte du dessus.', self.lines['1.1.2'])

    def test_a_number_that_starts_a_continuation_line_is_not_an_entry(self):
        """« 1 carte du dessus » et « 1-1.) » commencent une ligne sans commencer une entrée."""
        self.assertEqual(['1', '1.1', '1.1.1', '1.1.2', '1.2', '1.2.1', '2', '2.1'],
                         [entry.number for entry in self.document.entries])

    def test_non_canonical_numbers_are_read_and_written_in_the_common_form(self):
        """ADR 0183 : imprimés hors forme dans le PDF, écrits à points et avec leur point final."""
        self.assertEqual('1.2. Titre sans point final', self.lines['1.2'])
        self.assertEqual('1.2.1. Numéro à points I. Première étape. II. Seconde étape.', self.lines['1.2.1'])
        self.assertEqual(('1-2', '1.2.1.'), (self.document.entries[4].printed, self.document.entries[5].printed))

    def test_justification_spaces_are_squashed(self):
        self.assertEqual('2.1. Des espaces de justification.', self.lines['2.1'])

    def test_every_departure_is_published(self):
        self.assertEqual([
            '(avant 1): prose hors numérotation — « Contenu des Règles complètes »',
            '1.1.2: référence coupée par la ligne, recollée — « 1-1-1.) »',
            '1.2: missing_final_dot — imprimé « 1-2 », écrit « 1.2. »',
            '1.2.1: dotted — imprimé « 1.2.1. », écrit « 1.2.1. »',
            '1.2.1: liste en chiffres romains — « I. »',
            '1.2.1: liste en chiffres romains — « II. »',
        ], self.document.anomalies)

    def test_render(self):
        markdown = convert.render(self.document)
        self.assertTrue(markdown.startswith('# ONE PIECE CARD GAME - Règles complètes\n\nVersion 9.9\n\n'
                                            'Dernière mise à jour : 01/01/2030\n\nContenu des Règles complètes\n\n'
                                            '## 1. Présentation du jeu\n\n1.1. Nombre de joueurs\n\n'))
        self.assertIn('\n\n## 2. Divers\n\n2.1. Des espaces de justification.\n', markdown)

    def test_the_markdown_reads_back_with_the_same_numbers(self):
        """`read_markdown` — la lecture que l'index importe — relit ce que `render` écrit."""
        previous, numbers = None, []
        for line in convert.render(self.document).split('\n\n')[4:]:
            if line.strip():
                previous = convert.read_markdown(line.strip().removeprefix('## '), previous).number
                numbers.append(previous)
        self.assertEqual([entry.number for entry in self.document.entries], numbers)


class ReferenceTest(unittest.TestCase):
    """Le seul jeton du texte que le convertisseur réécrit, et les faux amis qu'il ne touche pas."""

    def test_each_reference_form_of_the_document_is_written_with_dots(self):
        for printed, expected in (
            ('(Voir 6-5-3-1.)', '(Voir 6.5.3.1.)'),
            ('« 6-5-3. Jouer une carte »', '« 6.5.3. Jouer une carte »'),
            ('soit 7-1-4-1-1. soit 7-1-4-1-2., selon', 'soit 7.1.4.1.1. soit 7.1.4.1.2., selon'),
            ("si 4-10-1 n'est pas", "si 4.10.1 n'est pas"),
            ('consulter 10-2-13-5 pour', 'consulter 10.2.13.5 pour'),
            ('(4-6-2-1.) autant', '(4.6.2.1.) autant'),
        ):
            self.assertEqual(expected, convert.written(printed))

    def test_a_false_friend_is_kept_byte_for_byte(self):
        for text in ('[DON!! xX]', '« DON!! -X »', '+1000 de puissance', 'un symbole comme ①.',
                     "d'un deck de 50 cartes", 'égal à 0. Si X', 'Version 1.2.1', '28/08/2026',
                     '(Voir 9. Traitement des règles)', 'ONE PIECE CARD GAME - Règles complètes'):
            self.assertEqual(text, convert.written(text))


class SuccessorTest(unittest.TestCase):

    def test_first_child_sibling_and_ancestor_sibling(self):
        self.assertTrue(convert.is_successor('1.2', '1.2.1'))
        self.assertTrue(convert.is_successor('1.2.1', '1.2.2'))
        self.assertTrue(convert.is_successor('1.2.1.1', '1.3'))
        self.assertTrue(convert.is_successor('1.2.1.1', '2'))
        self.assertTrue(convert.is_successor(None, '1'))

    def test_anything_else_is_refused(self):
        self.assertFalse(convert.is_successor('4.6.2.2', '6.2.1'))
        self.assertFalse(convert.is_successor('1.2', '1.4'))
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
            '2.13: missing_final_dot — imprimé « 2-13 », écrit « 2.13. »',
            '3.1.3: missing_final_dot — imprimé « 3-1-3 », écrit « 3.1.3. »',
            '4.6.2.2: référence coupée par la ligne, recollée — « (4-6-2-1.) »',
            '7.1.4.1: référence coupée par la ligne, recollée — « 7-1-4-1-2., »',
            '8.1.3.3.5: liste en chiffres romains — « I. »',
            '8.1.3.3.5: liste en chiffres romains — « II. »',
            '8.1.3.3.5: liste en chiffres romains — « III. »',
            '8.1.3.4: missing_final_dot — imprimé « 8-1-3-4 », écrit « 8.1.3.4. »',
            '8.4: dotted — imprimé « 8.4. », écrit « 8.4. »',
            '8.6.3: dotted — imprimé « 8.6.3. », écrit « 8.6.3. »',
        ], self.document.anomalies)

    def test_every_entry_starts_with_a_dotted_number(self):
        """ADR 0183 : 11 chapitres `## N.`, 474 entrées `N.N….`, aucune ligne à tirets."""
        lines = [line for line in self.markdown.split('\n') if line]
        self.assertEqual(11, sum(re.match(r'^## \d+\. ', line) is not None for line in lines))
        self.assertEqual(474, sum(re.match(r'^\d+(?:\.\d+)+\. ', line) is not None for line in lines))
        self.assertEqual([], [line for line in lines if re.match(r'^\d+(?:-\d+)+', line)])
        self.assertEqual(4 + 485, len(lines))

    def test_no_character_is_lost_or_changed_once_numbers_share_one_form(self):
        """La suite des caractères non blancs du corps extrait — page de garde comprise, sommaire et
        numéros de page déduits — est celle du markdown, marques `#` déduites, une fois les numéros
        ramenés à la même forme : un `-` ou un `.` qui suit un chiffre est ôté des deux côtés. Le test
        qui suit dit lesquels ont changé."""
        same_form = lambda text: re.sub(r'(?<=\d)[-.]', '', text)
        extracted = ''.join(''.join(line.split()) for line in self.document.header + self.document.body_lines)
        rendered = ''.join(''.join(line.lstrip('#').split()) for line in self.markdown.split('\n'))
        self.assertEqual(same_form(extracted), same_form(rendered))
        self.assertNotEqual(extracted, rendered)

    def test_nothing_but_a_number_has_changed(self):
        """Le rendu à tirets de la 1.1 (numéro imprimé, texte imprimé) contre le rendu à points, ligne
        à ligne : les seules différences sont des `-` devenus `.` entre deux chiffres, et un point final
        ajouté après le numéro de tête des trois entrées que le PDF imprime sans lui."""
        title, *details = self.document.header
        dashed = [f'# {title}', *details, *self.document.prose]
        dashed += [('## ' if entry.depth == 1 else '') + f'{entry.printed} {entry.text}'
                   for entry in self.document.entries]
        dotted = self.markdown.rstrip('\n').split('\n\n')
        self.assertEqual(len(dashed), len(dotted))

        changes = collections.Counter()
        for before, after in zip(dashed, dotted):
            for tag, i1, i2, j1, j2 in difflib.SequenceMatcher(None, before, after, autojunk=False).get_opcodes():
                if tag == 'equal':
                    continue
                if tag == 'replace' and (before[i1:i2], after[j1:j2]) == ('-', '.'):
                    self.assertTrue(before[i1 - 1].isdigit() and before[i2].isdigit(), before)
                elif tag == 'insert' and after[j1:j2] == '.':
                    self.assertRegex(after[:j2 + 1], r'^\d+(?:\.\d+)+\. $', before)
                else:
                    self.fail(f'{tag} {before[i1:i2]!r} → {after[j1:j2]!r} : {before}')
                changes[tag] += 1
        self.assertEqual({'replace': 1222, 'insert': 3}, dict(changes))

    def test_forty_five_references_are_rewritten_and_the_false_friends_are_intact(self):
        """Les 45 renvois à tirets de la 2.2 deviennent à points ; chaque faux ami garde son compte."""
        printed = ' '.join(entry.text for entry in self.document.entries)
        source = ' '.join(self.document.header + self.document.body_lines)   # une ligne repliée se recolle
        self.assertEqual(45, len(convert.PDF_REFERENCE.findall(printed)))
        self.assertEqual(0, len(convert.PDF_REFERENCE.findall(self.markdown)))
        for friend in ('[DON!! xX]', 'DON!! -X', '+1000', '①', '0. Si', 'Version 1.2.1', '28/08/2026'):
            self.assertEqual(source.count(friend), self.markdown.count(friend), friend)
            self.assertGreater(self.markdown.count(friend), 0, friend)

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
