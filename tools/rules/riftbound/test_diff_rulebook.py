#!/usr/bin/env python3
"""Ce que `diff-rulebook.py` doit tenir — le DÉCALAGE d'abord.

Un diff par numéro sait dire « ce texte a changé » sans effort. Ce qu'il doit savoir dire et
que personne d'autre ne dira, c'est « *ces quatre numéros portent désormais le texte de leurs
voisins* » : une renumérotation ne casse aucune ligne de ce dépôt, elle rend fausses des
centaines de citations **en silence**.

Les fixtures sont donc SYNTHÉTIQUES et non un extrait du règlement, pour une raison de
méthode : un décalage n'existe pas dans le corpus suivi — il arrivera avec le prochain PDF —,
donc l'éprouver demande de le fabriquer. `rulebook-before.md` et `rulebook-after.md` sont deux
révisions d'un même document minuscule où **chacun des cas est présent une fois**, et le
`README` de leur diff se lit dans les noms de test ci-dessous.

Les deux insertions sont à deux PROFONDEURS différentes, et c'est ce qui compte :

    431.3 inséré      →  431.3–431.5 glissent en 431.4–431.6   (le second segment)
    432 inséré        →  432–435 glissent en 433–436, SOUS-RÈGLES COMPRISES (le premier)

La seconde est le cas dangereux : une règle de tête insérée renumérote tout un sous-arbre, et
un diff qui ne décalerait que le dernier segment verrait la tête bouger en laissant ses
sous-règles passer pour « modifiées ».

    python3 -m unittest discover -s tools/rules/riftbound -p 'test_*.py'
    python3 tools/rules/riftbound/test_diff_rulebook.py
"""
import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

diff_rulebook = __import__('diff-rulebook')

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(HERE)))
BEFORE = os.path.join(HERE, 'fixtures/rulebook-before.md')
AFTER = os.path.join(HERE, 'fixtures/rulebook-after.md')
RIFTBOUND = os.path.join(ROOT, 'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md')


def compare(old_path: str, new_path: str) -> dict:
    return diff_rulebook.compare(
        diff_rulebook.read(old_path), diff_rulebook.read(new_path), old_path, new_path)


def block(result: dict, start: str) -> dict | None:
    return next((b for b in result['shifted'] if b['from'] == start), None)


class ShiftTest(unittest.TestCase):
    """Le décalage — la seule sortie qui ne soit pas une classification."""

    @classmethod
    def setUpClass(cls):
        cls.result = compare(BEFORE, AFTER)

    def test_a_subrule_inserted_shifts_the_block_that_follows_it(self):
        """`431.3` inséré : les trois sous-règles suivantes glissent d'un rang, k = +1."""
        found = block(self.result, '431.3')
        self.assertIsNotNone(found, 'aucun bloc décalé ne commence à 431.3')
        self.assertEqual(1, found['k'])
        self.assertEqual('431.5', found['to'])
        self.assertEqual(3, found['count'])
        self.assertEqual(('431.4', '431.6'), (found['newFrom'], found['newTo']))

    def test_a_top_level_rule_inserted_shifts_the_whole_subtree(self):
        """`432` inséré : `432`–`435` glissent, ET leurs sous-règles avec elles.

        Le bloc va donc de `432` à `435.1` et compte NEUF numéros, pas quatre : c'est ce que
        « décaler n'importe quel segment » achète, et un diff qui ne bougerait que le dernier
        segment n'en verrait que les quatre têtes.
        """
        found = block(self.result, '432')
        self.assertIsNotNone(found, 'aucun bloc décalé ne commence à 432')
        self.assertEqual(1, found['k'])
        self.assertEqual('435.1', found['to'])
        self.assertEqual(9, found['count'])
        self.assertEqual(('433', '436.1'), (found['newFrom'], found['newTo']))
        for number in ('432', '432.1', '432.1.a', '433', '434', '435', '435.1'):
            self.assertIn(number, found['numbers'])

    def test_the_shift_blocks_overlay_the_classification_and_never_replace_it(self):
        """Un numéro décalé reste `changed`, `added` ou `removed` — les blocs sont une LECTURE.

        Effacer ces lignes ferait mentir le compte : `432` porte réellement un autre texte
        qu'avant, et un consommateur qui ne lirait que `shifted` ne saurait pas lequel.
        """
        changed = {row['number'] for row in self.result['changed']}
        self.assertIn('432', changed)
        self.assertIn('435.1', changed)

        added = {row['number'] for row in self.result['added']}
        self.assertIn('436', added, 'la queue du bloc décalé est un ajout')

        removed = {row['number'] for row in self.result['removed']}
        self.assertIn('432.1.a', removed, "la queue d'un sous-arbre décalé est un retrait")

    def test_every_number_of_the_union_falls_in_exactly_one_class(self):
        """La classification est EXHAUSTIVE et DISJOINTE — le contrôle qui tient tout le reste."""
        old, _ = diff_rulebook.parse(diff_rulebook.read(BEFORE))
        new, _ = diff_rulebook.parse(diff_rulebook.read(AFTER))
        summary = self.result['summary']

        total = sum(summary[key] for key in
                    ('added', 'removed', 'changed', 'renamed', 'unchanged'))
        self.assertEqual(len(set(old) | set(new)), total)

        classes = [
            [row['number'] for row in self.result['added']],
            [row['number'] for row in self.result['removed']],
            [row['number'] for row in self.result['changed']],
            [row['number'] for row in self.result['renamed']],
            self.result['unchanged'],
        ]
        flat = [number for group in classes for number in group]
        self.assertEqual(len(flat), len(set(flat)), 'un numéro est classé deux fois')


class RenameTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.result = compare(BEFORE, AFTER)

    def test_a_rule_whose_bold_name_alone_changed_is_renamed_and_not_changed(self):
        """`430. **Ready**` → `430. **Awaken**`, sous-règles identiques."""
        self.assertEqual(
            [{'number': '430', 'kind': 'rule', 'oldName': 'Ready', 'newName': 'Awaken'}],
            self.result['renamed'],
        )
        self.assertNotIn('430', [row['number'] for row in self.result['changed']])

    def test_a_rename_requires_the_subtree_to_be_word_for_word_identical(self):
        """Une sous-règle qui bouge fait retomber le renommage en `changed`.

        Le critère est strict exprès : `renamed` dit « la recherche par CONCEPT est cassée, le
        texte ne l'est pas », et l'affirmer d'une entrée dont une sous-règle a changé ferait
        manquer la moitié qui compte.
        """
        after = diff_rulebook.read(AFTER).replace(
            '430.2. Readying an object that is already ready does nothing.',
            '430.2. Readying an object that is already ready is a legal but empty action.',
        )
        result = diff_rulebook.compare(diff_rulebook.read(BEFORE), after, BEFORE, AFTER)

        self.assertEqual([], result['renamed'])
        self.assertIn('430', [row['number'] for row in result['changed']])


class ReferenceTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.result = compare(BEFORE, AFTER)

    def test_a_reference_to_a_number_the_new_document_does_not_carry_is_listed_apart(self):
        """`441.1` cite `rule 999` : une erreur de CONVERSION, jamais un changement de règle."""
        self.assertEqual([{'from': '441.1', 'to': '999'}], self.result['dangling'])

    def test_a_resolved_reference_is_counted_and_not_reported(self):
        """« 0 renvoi cassé sur 1 » et « 0 sur 0 » ne disent pas la même chose."""
        self.assertEqual(1, self.result['summary']['referencesResolved'])


class NumberTest(unittest.TestCase):
    """`shifted_number()` — la brique dont tout le décalage dépend."""

    def test_it_keeps_the_width_of_a_zero_padded_segment(self):
        """`009` décalé de 1 rend `010` : le règlement numérote ses têtes sur trois chiffres."""
        self.assertEqual('010', diff_rulebook.shifted_number('009', 1, 0))
        self.assertEqual('432', diff_rulebook.shifted_number('431', 1, 0))

    def test_it_shifts_a_letter_inside_its_own_alphabet(self):
        self.assertEqual('431.2.b', diff_rulebook.shifted_number('431.2.a', 1, 2))
        self.assertIsNone(diff_rulebook.shifted_number('431.2.z', 1, 2))

    def test_it_refuses_a_segment_that_does_not_exist(self):
        self.assertIsNone(diff_rulebook.shifted_number('431', 1, 1))
        self.assertIsNone(diff_rulebook.shifted_number('431.1', -2, 1))


class DuplicateTest(unittest.TestCase):
    def test_a_number_printed_twice_is_reported_rather_than_silently_overwritten(self):
        """L'import clefe sur le numéro : une seconde occurrence écrase la première sans un mot."""
        text = diff_rulebook.read(BEFORE)
        doubled = text + '\n430.1. A second line claiming a number that already exists.\n'

        _entries, duplicates = diff_rulebook.parse(doubled)
        self.assertEqual(['430.1'], duplicates)


class RealDocumentTest(unittest.TestCase):
    """Le règlement suivi contre lui-même — la preuve que la task-46 demande en premier."""

    @classmethod
    def setUpClass(cls):
        cls.result = compare(RIFTBOUND, RIFTBOUND)

    def test_the_rulebook_against_itself_is_entirely_unchanged(self):
        summary = self.result['summary']
        self.assertEqual(
            {'added': 0, 'removed': 0, 'changed': 0, 'renamed': 0,
             'shiftedBlocks': 0, 'duplicates': 0},
            {key: summary[key] for key in
             ('added', 'removed', 'changed', 'renamed', 'shiftedBlocks', 'duplicates')},
        )
        self.assertEqual(summary['unchanged'], self.result['old']['entries'])

    def test_every_cross_reference_of_the_tracked_rulebook_resolves(self):
        """Aucun renvoi mort hors du seul que le document OFFICIEL porte — la moitié « contrôle de forme ».

        Le compte n'est pas figé ici : ce qui compte est qu'aucun autre ne pende, et le nombre bougera
        avec le prochain document. Il est borné par le bas pour que le motif ne puisse pas
        cesser de trouver quoi que ce soit en silence. Depuis la révision 2026-10-09, la 133.7.b
        cite la 103.2.d, devenue 103.3.d : un défaut du document officiel, nommé et non corrigé
        (task-216, écart n°5).
        """
        self.assertEqual([{'from': '133.7.b', 'to': '103.2.d'}], self.result['dangling'])
        self.assertGreater(self.result['summary']['referencesResolved'], 150)

    def test_the_document_declares_the_version_the_index_cites(self):
        self.assertEqual('2026-10-09', self.result['new']['version'])


class RenderTest(unittest.TestCase):
    def test_the_markdown_report_names_the_shift_before_anything_else(self):
        """Un décalage se lit en premier : c'est la seule ligne qui invalide des citations."""
        rendered = diff_rulebook.render(compare(BEFORE, AFTER), limit=200)

        self.assertIn('## ⚠️ Décalages', rendered)
        self.assertLess(rendered.index('Décalages'), rendered.index('## Ajoutés'))
        self.assertIn('432 → 435.1', rendered)

    def test_an_identical_pair_says_so_instead_of_rendering_empty_tables(self):
        rendered = diff_rulebook.render(compare(RIFTBOUND, RIFTBOUND), limit=200)

        self.assertIn('**Aucun écart**', rendered)
        self.assertNotIn('## Ajoutés', rendered)

    def test_a_pipe_inside_a_rule_cannot_split_a_column(self):
        self.assertEqual('a \\| b', diff_rulebook.cell('a | b'))


if __name__ == '__main__':
    unittest.main()
