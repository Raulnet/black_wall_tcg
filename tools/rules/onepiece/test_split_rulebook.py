#!/usr/bin/env python3
"""Tests du découpage par chapitre des Règles complètes de One Piece Card Game.

Les onze noms sont une MESURE du document 1.2.1, pas un seuil : une révision qui ajoute un chapitre
les fera bouger, et ce mouvement est le résultat qu'on lit. Aucun PDF n'est lu ; les tests qui
écrivent le font dans un répertoire temporaire du système.

    python3 -m unittest discover -s tools/rules/onepiece -p 'test_*.py'
"""
import contextlib
import importlib.util
import io
import os
import shutil
import tempfile
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))
DOCUMENT = os.path.join(ROOT, 'src', 'Plugin', 'OnePieceCardGame', 'document')
MARKDOWN = os.path.join(DOCUMENT, 'OnePiece_Regles_completes_fr_FR.md')
SECTIONS = os.path.join(DOCUMENT, 'sections')

_spec = importlib.util.spec_from_file_location('onepiece_split', os.path.join(HERE, 'split-rulebook.py'))
splitter = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(splitter)

NAMES = [
    '01-presentation-du-jeu.md',
    '02-informations-sur-les-cartes.md',
    '03-les-zones-de-jeu.md',
    '04-terminologie-de-base-du-jeu.md',
    '05-preparation-d-une-partie.md',
    '06-progression-de-la-partie.md',
    '07-attaques-de-carte-et-combats.md',
    '08-activer-et-resoudre-des-effets.md',
    '09-traitement-des-regles.md',
    '10-mots-cles-d-effet-et-mots-cles.md',
    '11-divers.md',
]


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def run(*argv: str) -> tuple[int, str]:
    out = io.StringIO()
    with contextlib.redirect_stdout(out):
        code = splitter.main(list(argv))

    return code, out.getvalue()


class TrackedSectionsTest(unittest.TestCase):
    """Le dossier SUIVI, lu tel qu'il est sur le disque."""

    def test_eleven_files_and_their_names(self):
        self.assertEqual(NAMES, sorted(os.listdir(SECTIONS)))

    def test_bodies_concatenated_are_the_document_byte_for_byte(self):
        document = read(MARKDOWN)
        body = document[document.index('\n## ') + 1:]
        joined = ''.join(splitter.strip_banner(read(os.path.join(SECTIONS, name))) for name in NAMES)
        self.assertEqual(body.encode('utf-8'), joined.encode('utf-8'))

    def test_each_file_opens_on_its_chapter_title(self):
        for rank, name in enumerate(NAMES, start=1):
            body = splitter.strip_banner(read(os.path.join(SECTIONS, name)))
            self.assertTrue(body.startswith(f'## {rank}. '), name)
            self.assertEqual(1, body.count('\n## ') + 1, f'{name} ne porte qu\'un chapitre')

    def test_the_document_header_is_in_every_banner(self):
        """L'en-tête (titre, version, date, « Contenu des Règles complètes ») précède le premier
        chapitre : il n'est dans aucun corps, donc chaque bandeau le recopie ligne pour ligne."""
        document = read(MARKDOWN)
        header = [line for line in document[:document.index('\n## ')].split('\n') if line.strip()]
        self.assertEqual(['# ONE PIECE CARD GAME - Règles complètes', 'Version 1.2.1',
                          'Dernière mise à jour : 28/08/2026', 'Contenu des Règles complètes'], header)
        for name in NAMES:
            content = read(os.path.join(SECTIONS, name))
            banner = content[:content.index('## ')]
            for line in header:
                self.assertIn(f'`{line}`', banner, name)
            self.assertIn('version `1.2.1`, mise à jour du `28/08/2026`', banner, name)

    def test_the_index_names_a_chapter_file_that_exists(self):
        """« Comment chercher » de `RULES_INDEX.md` cite un fichier de `sections/` en exemple."""
        self.assertIn(f'sections/{NAMES[6]}', read(os.path.join(DOCUMENT, 'RULES_INDEX.md')))

    def test_tracked_sections_are_up_to_date(self):
        code, out = run(MARKDOWN, '--output', SECTIONS, '--check')
        self.assertEqual(0, code, out)


class SlugTest(unittest.TestCase):

    def test_accents_apostrophes_and_hyphens(self):
        self.assertEqual('mots-cles-d-effet-et-mots-cles', splitter.slug('Mots-clés d\'effet et mots-clés'))
        self.assertEqual('preparation-d-une-partie', splitter.slug('Préparation d\'une partie'))


class CheckAndWriteTest(unittest.TestCase):
    """`--check` et `--write` sur une copie, dans un répertoire temporaire."""

    def setUp(self):
        self.directory = tempfile.mkdtemp(prefix='onepiece-sections-')
        self.sections = os.path.join(self.directory, 'sections')
        shutil.copytree(SECTIONS, self.sections)

    def tearDown(self):
        shutil.rmtree(self.directory)

    def _check(self) -> tuple[int, str]:
        return run(MARKDOWN, '--output', self.sections, '--check')

    def test_a_modified_file_fails(self):
        path = os.path.join(self.sections, NAMES[6])
        with open(path, 'a', encoding='utf-8') as handle:
            handle.write('7-9. Une entrée ajoutée à la main.\n')
        code, out = self._check()
        self.assertEqual(1, code)
        self.assertIn(f'PÉRIMÉ : {NAMES[6]}', out)

    def test_a_missing_file_fails(self):
        os.remove(os.path.join(self.sections, NAMES[0]))
        code, out = self._check()
        self.assertEqual(1, code)
        self.assertIn(f'MANQUANT : {NAMES[0]}', out)

    def test_a_file_in_excess_fails(self):
        with open(os.path.join(self.sections, '12-un-chapitre-retire.md'), 'w', encoding='utf-8') as handle:
            handle.write('## 12. Un chapitre retiré\n')
        code, out = self._check()
        self.assertEqual(1, code)
        self.assertIn('EN TROP : 12-un-chapitre-retire.md', out)

    def test_write_removes_only_what_it_produced(self):
        """Un ancien chapitre (forme `NN-slug.md`) est retiré ; un fichier d'une autre forme reste —
        et `--check` continue de le dire en trop."""
        for name in ('12-un-chapitre-retire.md', 'NOTES.txt'):
            with open(os.path.join(self.sections, name), 'w', encoding='utf-8') as handle:
                handle.write('x\n')
        with open(os.path.join(self.sections, NAMES[1]), 'w', encoding='utf-8') as handle:
            handle.write('périmé\n')
        code, out = run(MARKDOWN, '--output', self.sections, '--write')
        self.assertEqual(0, code, out)
        self.assertIn('retirés : 12-un-chapitre-retire.md', out)
        self.assertEqual(sorted(NAMES + ['NOTES.txt']), sorted(os.listdir(self.sections)))
        code, out = self._check()
        self.assertEqual(1, code)
        self.assertEqual(['EN TROP : NOTES.txt (aucun chapitre du document ne le produit)'],
                         [line for line in out.split('\n')[1:] if line])

    def test_write_into_an_empty_directory_then_check_is_green(self):
        target = os.path.join(self.directory, 'fresh')
        self.assertEqual(0, run(MARKDOWN, '--output', target, '--write')[0])
        self.assertEqual(NAMES, sorted(os.listdir(target)))
        self.assertEqual(0, run(MARKDOWN, '--output', target, '--check')[0])


class MalformedTest(unittest.TestCase):

    def test_no_chapter_is_refused(self):
        with self.assertRaises(splitter.MalformedDocument):
            splitter.split('# Titre\n\nVersion 1\n')

    def test_a_skipped_chapter_is_refused(self):
        with self.assertRaises(splitter.MalformedDocument):
            splitter.split('# T\n\n## 1. Un\n\n1-1. a\n\n## 3. Trois\n')


if __name__ == '__main__':
    unittest.main(verbosity=2)
