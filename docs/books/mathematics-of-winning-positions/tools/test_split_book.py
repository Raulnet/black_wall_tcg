#!/usr/bin/env python3
"""Tests de `split-book.py` : python3 -m unittest tools/test_split_book.py (depuis la racine)."""
import os
import sys
import tempfile
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
split_book = __import__('split-book')

SOURCE = """## 00. Front matter

<!-- p. 1 -->
Titre

## 01. Introduction

<!-- p. 2 -->
Texte A
### 1.1 Une section
Texte B
"""


class SplitBookTest(unittest.TestCase):
    def derive(self, text):
        with tempfile.TemporaryDirectory() as tmp:
            path = os.path.join(tmp, 'book.md')
            with open(path, 'w', encoding='utf-8') as handle:
                handle.write(text)
            return split_book.derive(path, 'cmd')

    def test_une_unite_par_titre_de_rang_2(self):
        _, files, orphans, units = self.derive(SOURCE)
        self.assertEqual(['00-front-matter.md', '01-introduction.md'], sorted(files))
        self.assertEqual([], orphans)

    def test_les_sections_restent_dans_leur_unite(self):
        _, files, _, _ = self.derive(SOURCE)
        self.assertIn('### 1.1 Une section', files['01-introduction.md'])

    def test_le_reassemblage_redonne_la_source(self):
        text, files, _, _ = self.derive(SOURCE)
        self.assertEqual(text, split_book.assemble(files))

    def test_un_texte_avant_la_premiere_unite_est_refuse(self):
        _, _, orphans, _ = self.derive('perdu\n\n' + SOURCE)
        self.assertEqual(1, len(orphans))


if __name__ == '__main__':
    unittest.main()
