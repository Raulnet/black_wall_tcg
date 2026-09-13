#!/usr/bin/env python3
"""Ce que `convert-rulebook.py` doit tenir — les quatre marques qu'un convertisseur laisse.

La fixture est SYNTHÉTIQUE et minuscule, pour la raison qui a fait celles du diff : ce qu'on
éprouve ici n'existe **pas** dans le document suivi — un humain l'en a retiré à la main en 2026,
et c'est cette retouche-là que ce script rend mécanique. Elle porte donc **chacune des quatre
marques une fois**, dans les deux formes que le PDF anglais produit réellement pour l'italique.

Aucun test n'ouvre le PDF : la conversion demande `node` et 43 Mo, ce qui n'a rien à faire dans
une suite qui tourne en trois dixièmes de seconde. Ce que ces tests éprouvent est le
**post-traitement** — la seule moitié qui soit du Python de ce dépôt, et la seule qui puisse
casser sans qu'on relance une conversion.

Le test qui compte est le dernier : après passage, le document ne contient **plus aucun numéro
de tête qui n'en soit pas un**. C'est la propriété que le critère de la tranche demande (zéro
`added`), et l'affirmer sur le résultat vaut mieux que de compter les lignes touchées.

    python3 -m unittest discover -s tools/rules/riftbound -p 'test_*.py'
    python3 tools/rules/riftbound/test_convert_rulebook.py
"""
import os
import re
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

convert_rulebook = __import__('convert-rulebook')
normalize_rulebook = __import__('normalize-rulebook')

HERE = os.path.dirname(os.path.abspath(__file__))
RAW = os.path.join(HERE, 'fixtures/converted-raw.md')


def convert(text: str):
    return convert_rulebook.convert(text)


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def numbers(text: str) -> list[str]:
    """Les numéros que le règlement porte en tête de ligne, après normalisation.

    C'est la lecture de `NumberedMarkdownRulebookParser` et de `diff-rulebook.py` : ce qui n'est
    pas en tête de ligne n'est pas une règle, et ce qui y est en est une.
    """
    found = []
    for line in normalize_rulebook.normalize(text).split('\n'):
        match = re.match(r'^(\d+(?:\.[0-9a-z]+)*)\.\s', line.strip())
        if match:
            found.append(match.group(1))

    return found


class MarksTest(unittest.TestCase):
    """Les quatre marques, une par une."""

    @classmethod
    def setUpClass(cls):
        cls.raw = read(RAW)
        cls.result, cls.journal = convert(cls.raw)

    def test_a_page_separator_is_removed_because_the_document_never_had_one(self):
        """`<!-- PAGE_BREAK -->` est codé en dur par `@opendocsg/pdf2md`, pas par le PDF."""
        self.assertIn('<!-- PAGE_BREAK -->', self.raw)
        self.assertNotIn('PAGE_BREAK', self.result)
        self.assertEqual(1, len(self.journal['page_break']))

    def test_a_rule_printed_entirely_in_italics_gets_its_number_back(self):
        """`_431.3. …_` : le `_` de tête cache le numéro de tous les lecteurs du dépôt."""
        self.assertIn('431.3', numbers(self.result))

    def test_a_rule_whose_NUMBER_alone_is_italicised_gets_it_back_too(self):
        """`_431.4._ texte` — la seconde forme, mesurée sur `829.1.b.2` du document réel.

        Les deux sont comptées ensemble parce que c'est la même perte : deux règles que
        `normalize` recollerait à leur voisine, donc deux règles qui disparaissent.
        """
        self.assertIn('431.4', numbers(self.result))
        self.assertEqual(2, len(self.journal['italic_rule']))

    def test_an_enumeration_inside_a_rule_is_not_three_new_rules(self):
        """`1. Identify…` / `2. Apply…` : le cas que le document FRANÇAIS porte encore.

        La task-46 tranche 1 a mesuré que `RiftboundCoreRules_fr_FR.md` publie trois
        pseudo-règles `1`, `2` et `3` — les étapes de sa 479.2 — et que l'import FR les range
        dans ses 346 numéros non appariés.
        """
        self.assertNotIn('1', numbers(self.result))
        self.assertNotIn('2', numbers(self.result))
        self.assertIn('Identify which effect', self.result)
        self.assertIn('Apply the effect that is depended on first', self.result)

    def test_a_sentence_that_resumes_on_a_digit_is_rejoined_and_not_lost(self):
        """« *…they'll still draw* / *2. If they had 1 card…* » — la coupure de la 359.3.e.11.

        Le texte doit REVENIR dans sa règle, et pas seulement cesser d'en être une : recoller
        au mauvais endroit se lirait comme un `changed` sur deux règles au lieu d'un `added`.
        """
        joined = [l for l in self.result.split('\n') if l.startswith('431.6.')]
        self.assertEqual(1, len(joined))
        self.assertIn("still draw 2. If they had 1 card in hand", joined[0])

    def test_the_text_itself_is_never_touched(self):
        """Ni les guillemets, ni les tirets, ni l'ellipse : ce script déplace, il ne corrige pas.

        Le seul mot que le résultat n'a plus est le marqueur de page, qui n'est pas du document.
        """
        before = [w for w in self.raw.split() if 'PAGE_BREAK' not in w and w != '<!--' and w != '-->']
        after = self.result.split()
        self.assertEqual(
            [w.strip('_') for w in before],
            [w.strip('_') for w in after],
        )


class ResultTest(unittest.TestCase):
    """La propriété que le critère de la tranche demande, affirmée sur le RÉSULTAT."""

    @classmethod
    def setUpClass(cls):
        cls.result, cls.journal = convert(read(RAW))

    def test_no_top_level_number_survives_that_is_not_one(self):
        """Après passage : toute règle de TÊTE porte exactement trois chiffres.

        C'est la mesure du document réel, sans exception — de `000.` à `829.` —, et c'est ce qui
        autorise le critère : un `1.` n'est pas une règle de ce règlement.
        """
        tops = {n.split('.')[0] for n in numbers(self.result)}
        self.assertTrue(tops, 'la fixture doit porter des règles')
        for top in tops:
            self.assertEqual(3, len(top), f'{top} n\'est pas un numéro de tête de ce règlement')

    def test_a_document_already_in_shape_is_left_alone_and_says_so(self):
        """Le point fixe : reconvertir un document converti ne le touche plus.

        Sans quoi `make rules-convert` ne serait pas rejouable, et c'est tout ce que la tranche
        promet.
        """
        again, journal = convert(self.result)
        self.assertEqual(self.result, again)
        self.assertEqual([], [k for k, v in journal.items() if v])

    def test_an_orphan_is_reported_rather_than_glued_to_a_heading(self):
        """Un faux numéro qui suit un TITRE n'a rien à qui se recoller.

        Le laisser passer ferait entrer dans `document/` une règle que personne n'a écrite —
        exactement le `added` que le critère interdit. Le script rend 1 dans ce cas.
        """
        _, journal = convert('## 400. Game Actions\n\n1. Identify which effect.\n')
        self.assertEqual(1, len(journal['orphan']))
        self.assertEqual([], journal['false_number'])


if __name__ == '__main__':
    unittest.main()
