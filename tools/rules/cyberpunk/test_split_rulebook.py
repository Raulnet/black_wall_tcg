#!/usr/bin/env python3
"""Le découpage par CHAPITRE du règlement Cyberpunk TCG, et les trois propriétés qu'il doit tenir.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
    python3 tools/rules/cyberpunk/test_split_rulebook.py
"""
import os
import shutil
import sys
import tempfile
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

split_rulebook = __import__('split-rulebook')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
RULEBOOK = os.path.join(
    ROOT, 'src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md')
SECTIONS = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/sections')
COMMAND = 'python3 tools/rules/cyberpunk/split-rulebook.py … --write'


class DocumentTest(unittest.TestCase):
    """Onze chapitres, aucune règle perdue."""

    @classmethod
    def setUpClass(cls):
        cls.files, cls.orphans, cls.chapters = split_rulebook.derive(RULEBOOK, COMMAND)

    def test_eleven_chapters_named_by_number_and_title(self):
        self.assertEqual(11, len(self.chapters))
        self.assertEqual('01-game-overview.md', split_rulebook.filename(self.chapters[0]))
        self.assertEqual('11-terms.md', split_rulebook.filename(self.chapters[-1]))

    def test_no_numbered_line_falls_outside_a_chapter(self):
        """Le REFUS de ce script, vérifié sur le document réel : zéro orpheline."""
        self.assertEqual([], self.orphans)

    def test_every_rule_lands_in_exactly_one_file(self):
        """La perte est zéro, et elle est MESURÉE ligne par ligne plutôt qu'affirmée."""
        lines = split_rulebook.read(RULEBOOK).split('\n')
        numbered = [line.strip() for line in lines if split_rulebook.RULE.match(line.strip())]
        landed = [line for content in self.files.values()
                  for line in content.split('\n')
                  if split_rulebook.RULE.match(line.strip())]
        self.assertEqual(619, len(numbered))
        self.assertEqual(sorted(numbered), sorted(line.strip() for line in landed))

    def test_the_body_is_verbatim(self):
        """Le découpage choisit un intervalle de lignes et n'en réécrit aucune, donc
        `grep -nE "^1\\.10 "` est aussi juste dans un fichier de chapitre que dans le document."""
        content = self.files['01-game-overview.md']
        self.assertIn('1.10 If you have seven (7) or more Gig dice in the friendly Gig area at '
                      'the start of your turn, you win the game.', content)

    def test_the_header_is_four_lines_and_carries_the_revision(self):
        lines = self.files['01-game-overview.md'].split('\n')
        self.assertIn('révision `NOV 17, 2026`', lines[0])
        self.assertIn('Chapitre `01`', lines[1])
        self.assertIn(COMMAND, lines[2])
        self.assertEqual('', lines[3])
        self.assertTrue(split_rulebook.CHAPTER.match(lines[4]))


class GrammarTest(unittest.TestCase):
    """La ligne de révision est au même rang qu'un chapitre, et n'en est pas un."""

    def test_the_revision_line_does_not_open_a_chapter(self):
        self.assertIsNone(split_rulebook.CHAPTER.match('## SEP 1, 2026'))
        self.assertIsNotNone(split_rulebook.CHAPTER.match('## 01 GAME OVERVIEW'))

    def test_a_rule_outside_any_chapter_is_refused(self):
        """Une règle hors chapitre serait une règle que le découpage PERD, sous un répertoire
        d'apparence complète — donc un refus et pas un rapport."""
        text = '# COMPREHENSIVE RULES\n\n1.1 Une règle orpheline.\n\n## 01 GAME OVERVIEW\n\n' \
               '1.2 Une règle rangée.\n'
        _files, orphans, _chapters = split_rulebook.derive_text(text, COMMAND, 'fixture.md')
        self.assertEqual([(3, '1.1 Une règle orpheline.')], orphans)


class DirectoryTest(unittest.TestCase):
    """Ce qu'un répertoire dérivé doit tenir : la fraîcheur, et le RETRAIT."""

    def setUp(self):
        self.directory = tempfile.mkdtemp(prefix='cyberpunk-sections-')
        self.addCleanup(shutil.rmtree, self.directory, True)
        self.files, _orphans, _chapters = split_rulebook.derive(RULEBOOK, COMMAND)

    def test_check_refuses_a_file_the_document_no_longer_derives(self):
        split_rulebook.write(self.directory, self.files)
        self.assertEqual([], split_rulebook.check(self.directory, self.files))

        ghost = os.path.join(self.directory, '99-chapitre-fantome.md')
        with open(ghost, 'w', encoding='utf-8') as handle:
            handle.write('un chapitre que le document n\'écrit plus\n')

        problems = split_rulebook.check(self.directory, self.files)
        self.assertEqual(['en trop (plus dérivé) : 99-chapitre-fantome.md'], problems)

    def test_write_removes_what_it_no_longer_derives(self):
        split_rulebook.write(self.directory, self.files)
        ghost = os.path.join(self.directory, '99-chapitre-fantome.md')
        with open(ghost, 'w', encoding='utf-8') as handle:
            handle.write('périmé\n')

        _count, stale = split_rulebook.write(self.directory, self.files)
        self.assertEqual(['99-chapitre-fantome.md'], stale)
        self.assertFalse(os.path.exists(ghost))

    def test_check_refuses_a_stale_file(self):
        split_rulebook.write(self.directory, self.files)
        target = os.path.join(self.directory, '01-game-overview.md')
        with open(target, 'a', encoding='utf-8') as handle:
            handle.write('1.99 Une règle que le document n\'écrit pas.\n')

        self.assertEqual(['périmé : 01-game-overview.md'],
                         split_rulebook.check(self.directory, self.files))


class TrackedTest(unittest.TestCase):
    """Le répertoire suivi correspond-il au document ? C'est la garde de `make rules-check`."""

    def test_the_tracked_directory_is_up_to_date(self):
        files, _orphans, _chapters = split_rulebook.derive(
            RULEBOOK,
            f'python3 tools/rules/cyberpunk/split-rulebook.py '
            f'src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md '
            f'--output src/Plugin/CyberpunkTCG/document/sections --write')
        self.assertEqual([], split_rulebook.check(SECTIONS, files))


if __name__ == '__main__':
    unittest.main(verbosity=2)
