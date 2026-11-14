#!/usr/bin/env python3
"""Tests de l'index par numéro des Règles complètes de One Piece Card Game.

Les comptes ci-dessous sont des MESURES du document 1.2.1 (tasks E0/1.1, 2.1, 2.2), pas des seuils
choisis : une révision suivante les fera bouger, et ce mouvement est le résultat qu'on lit. Ils
ne demandent ni PDF ni `pdftotext` — l'index se dérive du markdown suivi.

    python3 -m unittest discover -s tools/rules/onepiece -p 'test_*.py'
"""
import contextlib
import importlib.util
import io
import os
import re
import shutil
import tempfile
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))
DOCUMENT = os.path.join(ROOT, 'src', 'Plugin', 'OnePieceCardGame', 'document')
MARKDOWN = os.path.join(DOCUMENT, 'OnePiece_Regles_completes_fr_FR.md')
INDEX = os.path.join(DOCUMENT, 'RULES_INDEX.md')
TITLE = 'Index du règlement One Piece Card Game'

_spec = importlib.util.spec_from_file_location('onepiece_index', os.path.join(HERE, 'index-rulebook.py'))
index = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(index)


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def run(*argv: str) -> tuple[int, str]:
    out = io.StringIO()
    with contextlib.redirect_stdout(out):
        code = index.main(list(argv))

    return code, out.getvalue()


class MeasuresTest(unittest.TestCase):
    """Les comptes du document suivi — ceux de la 1.1, rejoués par le parseur de la 2.1."""

    @classmethod
    def setUpClass(cls):
        cls.book = index.parse(read(MARKDOWN))

    def test_revision(self):
        self.assertEqual(('1.2.1', '28/08/2026'), (self.book.version, self.book.updated))

    def test_entries_and_depths(self):
        self.assertEqual(485, len(self.book.entries))
        self.assertEqual({1: 11, 2: 64, 3: 221, 4: 149, 5: 36, 6: 4}, index.depth_counts(self.book))

    def test_eleven_chapters_and_their_entries(self):
        counts = {chapter.number: len(index.under(self.book, chapter.number)) for chapter in index.chapters(self.book)}
        self.assertEqual({'1': 33, '2': 88, '3': 56, '4': 50, '5': 21, '6': 37, '7': 29, '8': 79, '9': 7,
                          '10': 62, '11': 12}, counts)
        self.assertEqual(474, sum(counts.values()))

    def test_twenty_four_keywords(self):
        """7 mots-clés d'effet (10.1.1 → 10.1.7) et 17 mots-clés (10.2.1 → 10.2.17)."""
        found = {entry.number: entry.text for entry in index.keywords(self.book)}
        self.assertEqual([f'10.1.{n}' for n in range(1, 8)] + [f'10.2.{n}' for n in range(1, 18)], list(found))
        self.assertEqual('[Bloqueur]', found['10.1.4'])
        self.assertEqual('KO', found['10.2.1'])
        self.assertEqual('[DON !! xX]', found['10.2.9'])

    def test_five_numbers_printed_off_form(self):
        """Imprimés hors forme dans le PDF, écrits à la forme commune ici (ADR 0183)."""
        self.assertEqual([('2-13', '2.13.'), ('3-1-3', '3.1.3.'), ('8-1-3-4', '8.1.3.4.'), ('8.4.', '8.4.'),
                          ('8.6.3.', '8.6.3.')],
                         [(printed, entry.printed) for printed, entry in index.off_form(self.book)])
        self.assertEqual('Activation et résolution', self.book.entries['8.4'].text)

    def test_every_number_is_written_in_the_common_form(self):
        """Plus aucune forme imprimée hors forme dans le document : chaque entrée est `N.N….` et son point."""
        self.assertEqual([], [entry.number for entry in self.book.entries.values()
                              if entry.printed != entry.number + '.' or '-' in entry.number])

    @unittest.skipIf(shutil.which('pdftotext') is None, 'pdftotext absent : le relevé n\'est pas confronté au PDF')
    def test_the_off_form_table_is_what_the_converter_reads_in_the_pdf(self):
        """`OFF_FORM_IN_PDF` est un relevé recopié : il doit rester celui que le convertisseur lit."""
        pdf = os.path.join(DOCUMENT, 'OnePiece_Regles_completes_fr_FR_1.2.1.pdf')
        document = index.convert.parse(index.convert.extract(pdf))
        self.assertEqual({entry.number: entry.printed for entry in document.entries if entry.form != 'canonical'},
                         index.OFF_FORM_IN_PDF)

    def test_references_are_those_of_the_extractor(self):
        """48 renvois dédoublonnés par entrée, 45 à points, 3 chapitres, 36 entrées qui citent, tous résolus
        — les comptes de la 2.2, rejoués sur la forme à points (1.1.3)."""
        cited = [(entry.number, number) for entry in self.book.entries.values() for number in index.references(entry)]
        self.assertEqual(48, len(cited))
        self.assertEqual(45, sum('.' in number for _, number in cited))
        self.assertEqual(36, len({source for source, _ in cited}))
        self.assertEqual([], [number for _, number in cited if number not in self.book.entries])

    def test_cross_chapter_references(self):
        pairs = index.cross_chapter(self.book)
        self.assertEqual(16, len(pairs))
        self.assertEqual(22, sum(len(numbers) for numbers in pairs.values()))
        self.assertEqual(['9'], pairs[('1', '9')])

    def test_the_version_in_the_header_is_not_a_reference(self):
        """`Version 1.2.1` a la forme d'un numéro et l'entrée `1.2.1` existe : il ne cite rien."""
        self.assertIn('1.2.1', self.book.entries)
        self.assertEqual([], index.references(index.Entry('11.3.3', '', 'Version 1.2.1')))


class HeadingTest(unittest.TestCase):
    """L'heuristique des intitulés : des enfants, et un texte qui ne finit pas comme une phrase."""

    @classmethod
    def setUpClass(cls):
        cls.book = index.parse(read(MARKDOWN))

    def heading(self, number: str) -> bool:
        return index.is_heading(self.book.entries[number])

    def test_measured_on_the_document(self):
        headings = [e for e in self.book.entries.values() if e.depth in (2, 3) and index.is_heading(e)]
        self.assertEqual(97, len(headings))
        self.assertEqual(63, sum(entry.depth == 2 for entry in headings))
        self.assertEqual(['7.1'], [e.number for e in self.book.entries.values()
                                   if e.depth == 2 and not index.is_heading(e)])

    def test_titles_are_headings(self):
        for number in ('1.1', '3.3', '6.4', '4.8', '4.10', '8.4', '7.1.3', '6.5.3', '10.2.9'):
            self.assertTrue(self.heading(number), number)

    def test_paragraphs_are_not(self):
        # `7.1` : un paragraphe ; `1.2.2` et `4.6.3` : une phrase suivie d'un renvoi entre parenthèses ;
        # `8.4.1` : une phrase qui annonce ses enfants par `:` ; `1.1.1` : aucun enfant.
        for number in ('7.1', '1.2.2', '4.6.3', '8.4.1', '1.1.1'):
            self.assertFalse(self.heading(number), number)

    def test_no_heading_is_missed_at_depth_four_nor_without_children(self):
        """Ce que l'index n'a pas besoin d'aller chercher plus bas : sur la 1.2.1, aucune entrée de
        profondeur 4 n'est un intitulé, et aucune entrée sans enfant n'a un texte d'intitulé."""
        end = lambda e: index.SENTENCE_END.search(index.FINAL_PARENTHESIS.sub('', e.text))
        self.assertEqual([], [e.number for e in self.book.entries.values() if e.depth == 4 and index.is_heading(e)])
        self.assertEqual([], [e.number for e in self.book.entries.values()
                              if 1 < e.depth <= 3 and not e.children and not end(e)])


class TrackedIndexTest(unittest.TestCase):
    """Le fichier suivi, et la garde `--check`."""

    def setUp(self):
        self.directory = tempfile.mkdtemp()
        self.addCleanup(shutil.rmtree, self.directory)

    def copy(self, content: str) -> str:
        path = os.path.join(self.directory, os.path.basename(MARKDOWN))
        with open(path, 'w', encoding='utf-8') as handle:
            handle.write(content)

        return path

    def check_after(self, change) -> tuple[int, str]:
        """Un index écrit depuis une copie INTACTE, puis la copie modifiée, puis `--check`. Le contrôle
        — la copie intacte passe — est fait d'abord : sans lui, un échec prouverait seulement que deux
        chemins diffèrent."""
        source, target = self.copy(read(MARKDOWN)), os.path.join(self.directory, 'RULES_INDEX.md')
        arguments = (source, '--output', target, '--title', TITLE)
        self.assertEqual(0, run(*arguments, '--write')[0])
        self.assertEqual(0, run(*arguments, '--check')[0])
        self.copy(change(read(MARKDOWN)))

        return run(*arguments, '--check')

    def test_tracked_index_is_up_to_date(self):
        code, out = run(MARKDOWN, '--output', INDEX, '--title', TITLE, '--check')
        self.assertEqual(0, code, out)

    def test_check_fails_when_an_entry_is_added(self):
        code, out = self.check_after(lambda markdown: markdown.rstrip('\n') + '\n\n11.3.4. Une entrée de plus.\n')
        self.assertEqual(1, code)
        self.assertIn('ne correspond plus', out)
        self.assertIn('486', out)

    def test_check_fails_when_an_entry_is_removed(self):
        code, out = self.check_after(lambda markdown: re.sub(r'\n11\.3\.3\. [^\n]*\n', '\n', markdown))
        self.assertEqual(1, code)
        self.assertIn('484', out)

    def test_an_entry_that_cannot_follow_is_refused(self):
        with self.assertRaises(index.MalformedDocument):
            index.parse(read(MARKDOWN).replace('\n1.1.1. ', '\n1.1.3. ', 1))

    def test_a_dashed_entry_is_refused(self):
        """La forme du PDF n'est plus une forme du document : une ligne `1-1-1.` n'est pas une entrée."""
        with self.assertRaises(index.MalformedDocument):
            index.parse(read(MARKDOWN).replace('\n1.1.1. ', '\n1-1-1. ', 1))

    def test_no_line_number(self):
        """Aucune adresse par ligne : ni `l. 42`, ni `ligne 42`, ni `:42:`, ni `#L42`."""
        content = read(INDEX)
        self.assertIsNone(re.search(r'\b(?:l\.|lignes?|lines?)\s*\d', content, re.IGNORECASE))
        self.assertIsNone(re.search(r':\d+:|#L\d', content))

    def test_index_does_not_move_when_lines_move(self):
        """La preuve par l'invariance : des lignes vides ajoutées partout déplacent chaque entrée, et
        l'index n'en voit rien."""
        shifted = read(MARKDOWN).replace('\n\n', '\n\n\n\n')
        self.assertEqual(index.render(index.parse(read(MARKDOWN)), TITLE, 'a', 'b'),
                         index.render(index.parse(shifted), TITLE, 'a', 'b'))

    def test_every_keyword_is_in_the_tracked_table(self):
        content = read(INDEX)
        for entry in index.keywords(index.parse(read(MARKDOWN))):
            self.assertIn(f'| {entry.text} | `{entry.number}` |', content)


if __name__ == '__main__':
    unittest.main()
