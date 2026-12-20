#!/usr/bin/env python3
"""Le texte alternatif des Figure lu dans le PDF : sur des PDF montés à la main, puis sur les deux
PDF suivis, et l'appariement à l'arbre de `pdfinfo -struct-text`, qui échoue plutôt que de décaler.

La lecture des PDF suivis ne demande pas poppler : elle n'ouvre que les octets du fichier.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
"""
import contextlib
import io
import os
import re
import sys
import unittest
from unittest import mock

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

import pdf_figures  # noqa: E402

convert_rulebook = __import__('convert-rulebook')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
RULEBOOK_PDF = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/RULECyberpunkTCG_EN_2026-11-17.pdf')
FAQ_PDF = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN_2026-11-09.pdf')


def pdf(objects: dict[int, bytes], root: int = 1, trailer_extra: bytes = b'') -> bytes:
    """Un PDF minimal : les objets donnés, une table `xref` classique, un trailer."""
    out = bytearray(b'%PDF-1.4\n')
    offsets = {}
    for number in sorted(objects):
        offsets[number] = len(out)
        out += b'%d 0 obj\n' % number + objects[number] + b'\nendobj\n'
    start = len(out)
    size = max(objects) + 1
    out += b'xref\n0 %d\n' % size + b'0000000000 65535 f \n'
    for number in range(1, size):
        out += (b'%010d 00000 n \n' % offsets[number]) if number in offsets else b'0000000000 65535 f \n'
    out += b'trailer\n<</Size %d /Root %d 0 R%s>>\nstartxref\n%d\n%%%%EOF\n' % (size, root, trailer_extra, start)

    return bytes(out)


def tree(*kids: bytes, nested: dict[int, bytes] | None = None) -> dict[int, bytes]:
    """Un catalogue, une racine balisée, un `Document` dont les enfants sont les objets 10, 11…,
    et `nested` : des objets que ces enfants référencent, à leurs numéros."""
    refs = b' '.join(b'%d 0 R' % (10 + index) for index in range(len(kids)))
    objects = {
        1: b'<</Type /Catalog /StructTreeRoot 2 0 R>>',
        2: b'<</Type /StructTreeRoot /K 3 0 R>>',
        3: b'<</Type /StructElem /S /Document /K [' + refs + b']>>',
    }
    for index, kid in enumerate(kids):
        objects[10 + index] = kid

    return objects | (nested or {})


class ReadingTest(unittest.TestCase):
    """Les formes de chaîne que les PDF suivis emploient, et l'ordre de l'arbre."""

    def test_literal_and_hexadecimal_alternative_texts_are_read_in_tree_order(self):
        data = pdf(tree(
            b'<</Type /StructElem /S /P /K [20 0 R 4 21 0 R]>>',
            b'<</Type /StructElem /S /Figure /Alt <FEFF0046006900670020201400200041> /K 1>>',
            nested={
                20: b'<</Type /StructElem /S /Figure /Alt (GO SOLO) /K 2>>',
                21: b'<</Type /StructElem /S /Figure /Alt (a \\(b\\) \\101\\\\) /K 3>>',
            },
        ))
        # L'ordre est celui de l'arbre (`P` puis ses enfants, puis le frère suivant), pas celui des
        # numéros d'objet : 20 et 21 sous 10, avant 11.
        self.assertEqual(['GO SOLO', 'a (b) A\\', 'Fig \u2014 A'], pdf_figures.figure_alts(data))

    def test_a_figure_without_alt_gives_none(self):
        data = pdf(tree(b'<</Type /StructElem /S /Figure /K 0>>'))
        self.assertEqual([None], pdf_figures.figure_alts(data))

    def test_a_missing_object_fails_and_names_it(self):
        data = pdf(tree(b'<</Type /StructElem /S /P /K 99 0 R>>'))
        with self.assertRaisesRegex(pdf_figures.FigureAltError, r'objet 99 introuvable'):
            pdf_figures.figure_alts(data)

    def test_a_non_ascii_alt_without_utf16_mark_fails_rather_than_guess(self):
        data = pdf(tree(b'<</Type /StructElem /S /Figure /Alt (caf\\351)>>'))
        with self.assertRaisesRegex(pdf_figures.FigureAltError, r'objet 10 : /Alt hors ASCII'):
            pdf_figures.figure_alts(data)

    def test_an_incremental_update_fails_rather_than_read_half_the_file(self):
        data = pdf(tree(b'<</Type /StructElem /S /Figure /Alt (X)>>'), trailer_extra=b' /Prev 9')
        with self.assertRaisesRegex(pdf_figures.FigureAltError, r'mise à jour incrémentale'):
            pdf_figures.figure_alts(data)

    def test_an_untagged_pdf_fails(self):
        data = pdf({1: b'<</Type /Catalog>>'})
        with self.assertRaisesRegex(pdf_figures.FigureAltError, r'pas balisé'):
            pdf_figures.figure_alts(data)


class PairingTest(unittest.TestCase):
    """La n-ième Figure de l'arbre imprimé reçoit la n-ième du PDF — ou la conversion s'arrête."""

    BARE = '\n'.join(['Document', '  P (block)', '    Figure', '      ""', '    Figure', '      ""'])

    def test_a_bare_figure_takes_the_alt_read_in_the_pdf(self):
        self.assertEqual('\n'.join(['Document', '  P (block)', '    Figure ["CALL"]', '      ""',
                                    '    Figure ["PLAY"]', '      ""']),
                         pdf_figures.with_alts(self.BARE, ['CALL', 'PLAY']))

    def test_a_figure_without_alt_stays_bare(self):
        self.assertEqual(self.BARE, pdf_figures.with_alts(self.BARE, [None, None]))

    def test_an_alt_poppler_still_prints_is_kept_when_it_agrees(self):
        printed = self.BARE.replace('    Figure\n', '    Figure ["CALL"]\n', 1)
        self.assertIn('Figure ["PLAY"]', pdf_figures.with_alts(printed, ['CALL', 'PLAY']))

    def test_a_different_count_fails_and_says_both(self):
        with self.assertRaisesRegex(pdf_figures.FigureAltError,
                                    r"2 Figure dans l'arbre de pdfinfo, 3 dans le PDF"):
            pdf_figures.with_alts(self.BARE, ['CALL', 'PLAY', 'QUICK'])

    def test_an_alt_poppler_prints_differently_fails_and_names_the_figure(self):
        printed = self.BARE.replace('    Figure\n', '    Figure ["ATTACK"]\n', 1)
        with self.assertRaisesRegex(pdf_figures.FigureAltError, r'Figure n° 1 : pdfinfo imprime « ATTACK »'):
            pdf_figures.with_alts(printed, ['CALL', 'PLAY'])

    def test_the_converter_stops_on_a_pairing_failure_and_writes_nothing(self):
        error = pdf_figures.FigureAltError('2 Figure dans l\'arbre de pdfinfo, 3 dans le PDF')
        stderr = io.StringIO()
        with mock.patch.object(convert_rulebook, 'extract', side_effect=error), \
                mock.patch.object(sys, 'argv', ['convert-rulebook.py', 'x.pdf', '--output', 'x.md', '--write']), \
                contextlib.redirect_stderr(stderr):
            self.assertEqual(2, convert_rulebook.main())
        self.assertIn('ÉCHEC : x.pdf — 2 Figure', stderr.getvalue())
        self.assertFalse(os.path.exists('x.md'))


class TrackedPdfTest(unittest.TestCase):
    """Mesuré sur les deux PDF suivis : chaque Figure a son `/Alt`, dans des objets hors flux."""

    @classmethod
    def setUpClass(cls):
        with open(RULEBOOK_PDF, 'rb') as handle:
            cls.rulebook = pdf_figures.figure_alts(handle.read())
        with open(FAQ_PDF, 'rb') as handle:
            cls.faq = pdf_figures.figure_alts(handle.read())

    def test_the_rulebook_has_seventy_figures_each_with_its_alt(self):
        """70 Figure : 66 `/Alt` littéraux et 4 en UTF-16BE hexadécimal, les quatre schémas."""
        self.assertEqual(70, len(self.rulebook))
        self.assertNotIn(None, self.rulebook)
        self.assertEqual(['Figure 1 — Card Diagram', 'Figure 2 — Rarity Chart',
                          'Figure 3 — RAM Color Symbols', 'Figure 4 — Game Area Layout'],
                         [alt for alt in self.rulebook if alt.startswith('Figure ')])

    def test_the_rulebook_figures_at_known_positions(self):
        self.assertEqual('ADRENALINE', self.rulebook[0])
        self.assertEqual('Figure 1 — Card Diagram', self.rulebook[1])
        self.assertEqual('Spend Icon', self.rulebook[5])
        self.assertEqual('BLOCKER', self.rulebook[7])
        self.assertEqual('Star', self.rulebook[21])
        self.assertEqual('QUICK', self.rulebook[-1])

    def test_the_faq_has_its_figures_each_with_its_alt(self):
        self.assertEqual(166, len(self.faq))
        self.assertNotIn(None, self.faq)
        self.assertEqual(['Adrenaline', 'Spend', 'Blocker'], self.faq[:3])


class PopplerIndependenceTest(unittest.TestCase):
    """Un arbre où poppler imprime `Figure` nu donne, une fois apparié, la conversion d'un arbre où
    il imprimait `Figure ["ALT"]`."""

    def test_bare_and_printed_figures_convert_to_the_same_bytes(self):
        test_convert = __import__('test_convert_rulebook')
        printed = test_convert.STRUCT
        bare = re.sub(r'(?m)^(\s*)Figure \[".*"\]$', r'\1Figure', printed)
        self.assertNotIn('Figure [', bare)
        paired = pdf_figures.with_alts(bare, ['ADRENALINE', 'CALL', 'CALL'])
        self.assertEqual(convert_rulebook.convert(test_convert.LAYOUT, printed)[0],
                         convert_rulebook.convert(test_convert.LAYOUT, paired)[0])


if __name__ == '__main__':
    unittest.main(verbosity=2)
