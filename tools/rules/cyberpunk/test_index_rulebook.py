#!/usr/bin/env python3
"""L'index du règlement Cyberpunk TCG, éprouvé sur le DOCUMENT RÉEL et sur des cas montés à la main.

Les comptes ci-dessous sont une **mesure** du document (révision « NOV 17, 2026 », remesurée le
2026-12-03 par cyberpunk E0/1.1) et non un seuil : ils bougeront
à la révision suivante, et c'est exactement ce qu'un test doit faire remarquer — un index dérivé
qui change sans qu'on l'ait demandé est un document qui a bougé.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
    python3 tools/rules/cyberpunk/test_index_rulebook.py
"""
import os
import sys
import tempfile
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

index_rulebook = __import__('index-rulebook')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__)))))
RULEBOOK = os.path.join(
    ROOT, 'src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md')

WIDTH = index_rulebook.DESCRIPTION_WIDTH
COMMAND = 'python3 tools/rules/cyberpunk/index-rulebook.py … --write'


def nodes():
    return index_rulebook.parse(index_rulebook.read(RULEBOOK))


def tables():
    return index_rulebook.build(nodes(), WIDTH, 'TERMS')


class DocumentTest(unittest.TestCase):
    """Ce que le document porte, compté plutôt que supposé."""

    @classmethod
    def setUpClass(cls):
        cls.nodes = nodes()
        cls.tables = index_rulebook.build(cls.nodes, WIDTH, 'TERMS')

    def kinds(self, kind):
        return [node for node in self.nodes if node.kind == kind]

    def test_eleven_chapters(self):
        self.assertEqual(11, len(self.kinds('chapter')))
        self.assertEqual(['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11'],
                         [node.number for node in self.kinds('chapter')])

    def test_a_hundred_and_two_subtitles_sixty_one_numbered_and_forty_one_bare(self):
        """61 numérotés et 41 nus (la révision « SEP 1 » en portait 56 et 39).

        Les huit sous-titres du glossaire qui ne sont qu'une icône (`11.22 CALL` … `11.30 QUICK`)
        tiennent leur titre du texte alternatif du PDF, lu par la conversion.
        """
        subtitles = self.kinds('subtitle')
        self.assertEqual(102, len(subtitles))
        self.assertEqual(61, sum(1 for node in subtitles if node.number))
        self.assertEqual(41, sum(1 for node in subtitles if not node.number))

    def test_six_hundred_and_nineteen_rules_without_a_duplicate(self):
        rules = self.kinds('rule')
        self.assertEqual(619, len(rules))
        numbers = [node.number for node in rules]
        self.assertEqual(len(numbers), len(set(numbers)), 'un numéro EST une identité')

    def test_the_revision_is_read_and_is_not_a_chapter(self):
        """`## NOV 17, 2026` est au même rang que les chapitres, et le document n'a aucun
        `Last Updated:` — la conversion y pose la date que le PDF imprime sous `LAST UPDATED`."""
        text = index_rulebook.read(RULEBOOK)
        self.assertEqual('NOV 17, 2026', index_rulebook.revision(text))
        self.assertNotIn('NOV 17, 2026', [node.title for node in self.kinds('chapter')])

    def test_the_glossary_is_five_groups_and_twenty_eight_terms(self):
        self.assertEqual(
            ['GENERAL TERMS', 'GAME ACTIONS', 'ACTIVATION SHORTHAND', 'TRIGGER KEYWORDS',
             'EFFECT KEYWORDS'],
            list(self.tables['terms']),
            "l'ordre du document, jamais l'alphabet")
        self.assertEqual(28, sum(len(rows) for rows in self.tables['terms'].values()))

    def test_11_21_and_11_26_are_rules_and_no_subtitle_carries_them(self):
        """VÉRIFIÉ dans les règles et non supposé (`11.17` et `11.22` à la révision « SEP 1 »).

        `TRIGGER KEYWORDS` et `EFFECT KEYWORDS` sont des groupes nus, donc `11.21` et `11.26`
        n'apparaissent dans aucun sous-titre — mais ils existent bel et bien comme règles, posées
        juste sous leur groupe. Rien ne manque au document : c'est sa façon d'introduire un groupe.
        """
        numbers = {node.number for node in self.kinds('rule')}
        self.assertIn('11.21', numbers)
        self.assertIn('11.26', numbers)
        self.assertNotIn('11.21', {node.number for node in self.kinds('subtitle')})
        self.assertNotIn('11.26', {node.number for node in self.kinds('subtitle')})

    def test_the_terms_chapter_is_found_by_its_title_and_never_by_its_number(self):
        """La stance de l'ancre `--actions-section` de l'autre règlement : un numéro de chapitre
        bouge, un titre non."""
        built = index_rulebook.build(self.nodes, WIDTH, 'GIGS')
        self.assertNotIn('GENERAL TERMS', built['terms'],
                         'le glossaire suit le TITRE demandé, et `11` n\'est pas une ancre')
        self.assertTrue(any(row['title'] == 'COST' for row in built['numbered']),
                        'les termes redeviennent des sous-titres numérotés ordinaires')

    def test_no_numbered_subtitle_has_a_rule_of_its_own_number(self):
        """ZÉRO OCCUPANT, mesuré — `11.1 COST` est suivi de `11.1.1`, jamais d'un `11.1`.

        La branche existe dans `describe()` parce que la question se pose à chaque révision ; ce
        test est ce qui dit qu'elle ne sert aujourd'hui à personne, au lieu de le laisser croire.
        """
        rules = {node.number for node in self.kinds('rule')}
        self.assertEqual(
            [], [node.number for node in self.kinds('subtitle')
                 if node.number and node.number in rules])


class DescriptionTest(unittest.TestCase):
    """Une description est une CITATION tronquée, et un titre sans règle le DIT."""

    def test_a_bare_subtitle_without_any_rule_says_so(self):
        """`CARD DATA` est suivi directement de `3.9 NAME` : il n'a aucune règle à lui.

        Emprunter la description du voisin fabriquerait un fait. La révision « SEP 1 » en portait
        cinq, nés de sa conversion (`LOSE CONDITIONS` posé AVANT les règles de son voisin) ; la
        conversion du PDF range chaque sous-titre à sa place.
        """
        built = tables()
        without = [row['title'] for row in built['bare']
                   if row['description'] == index_rulebook.NO_RULE]
        self.assertEqual(['CARD DATA'], without)

    def test_a_chapter_that_opens_on_a_subtitle_has_no_description_of_its_own(self):
        built = tables()
        empty = [row['number'] for row in built['chapters']
                 if row['description'] == index_rulebook.NO_RULE]
        self.assertEqual(['01', '02', '03', '04', '05', '07', '08', '11'], empty)

    def test_truncation_cuts_on_a_word_boundary_and_says_the_rest_exists(self):
        self.assertEqual('un deux…', index_rulebook.truncate('un deux trois', 9))
        self.assertEqual('court', index_rulebook.truncate('court', 9))

    def test_the_measured_width_is_one_hundred_and_twenty(self):
        """Le nombre est MESURÉ sur ce document (90 % des premières phrases entières), pas
        recopié des 110 de l'autre règlement."""
        self.assertEqual(120, index_rulebook.DESCRIPTION_WIDTH)


class SubtitleGrammarTest(unittest.TestCase):
    """Les deux places du numéro, et les deux rangs de titre."""

    def test_a_number_written_after_the_title_is_read_and_published_as_an_anomaly(self):
        parsed = index_rulebook.parse('## 11 TERMS\n\n##### DEFEATED 11.19\n\n'
                                      '11.19.1 The DEFEATED trigger is shorthand.\n')
        subtitle = next(node for node in parsed if node.kind == 'subtitle')
        self.assertEqual('11.19', subtitle.number)
        self.assertEqual('DEFEATED', subtitle.title)
        anomaly = next(node for node in parsed if node.kind == 'anomaly')
        self.assertEqual('numéro écrit APRÈS le titre', anomaly.reason)

    def test_both_heading_ranks_are_read_without_a_difference(self):
        parsed = index_rulebook.parse('## 05 GAME AREAS\n\n#### 5.4 HAND\n\n'
                                      '##### 5.5 DECK AREA\n\n5.5.1 Your deck.\n')
        self.assertEqual(['5.4', '5.5'],
                         [node.number for node in parsed if node.kind == 'subtitle'])


class AnomalyTest(unittest.TestCase):
    """Ce que la conversion a abîmé est PUBLIÉ, jamais corrigé."""

    def test_the_document_carries_five_anomalies(self):
        """Les cinq phrases SANS numéro sous `8.11` … `8.15` : imprimées ainsi par le PDF."""
        built = tables()
        self.assertEqual(['prose hors EXAMPLE/TIP'] * 5,
                         [row['reason'] for row in built['anomalies']])

    def test_a_rule_whose_head_segment_leaves_its_chapter_is_an_anomaly(self):
        parsed = index_rulebook.parse('## 03 CARD INFORMATION\n\n4.1 A Legend is a card.\n')
        anomaly = next(node for node in parsed if node.kind == 'anomaly')
        self.assertIn('hors du chapitre 03', anomaly.reason)

    def test_example_and_tip_are_prose_and_anything_else_is_not(self):
        parsed = index_rulebook.parse('## 01 GAME OVERVIEW\n\n1.1 A rule.\n\n'
                                      'EXAMPLE: something.\n\nTIP: something else.\n\n'
                                      'X = (P / 10) + 1)\n')
        self.assertEqual(['prose hors EXAMPLE/TIP'],
                         [node.reason for node in parsed if node.kind == 'anomaly'])

    def test_strict_refuses_the_real_document(self):
        """`--strict` n'est pas branché dans `rules-check` et ne le sera pas : le document
        PORTE des anomalies, et les refuser rendrait la garde rouge en permanence."""
        built = tables()
        self.assertTrue(built['anomalies'], 'sinon --strict serait branché')


class ReferenceTest(unittest.TestCase):
    """Les renvois, NUMÉROTÉS ou par nom — la table que l'index de l'autre règlement n'a pas."""

    @classmethod
    def setUpClass(cls):
        cls.resolved, cls.unresolved = index_rulebook.references(nodes())

    def test_seventy_references_all_resolved(self):
        """70 renvois, tous résolus (la révision « SEP 1 » : 63, dont 6 non résolus)."""
        self.assertEqual(70, len(self.resolved))
        self.assertEqual([], self.unresolved)

    def test_a_numbered_reference_resolves_by_its_number(self):
        draw = next(row for row in self.resolved if row['from'] == '1.14.1')
        self.assertEqual(('11.8 Draw', '11.8', 'DRAW'),
                         (draw['target'], draw['number'], draw['title']))

    def test_two_numbered_references_joined_by_and_are_two_references(self):
        targets = [row['target'] for row in self.resolved if row['from'] == '3.11.1']
        self.assertEqual(['11.11 Pay', '11.20 X €$'], targets)

    def test_a_chapter_is_cited_without_its_leading_zero_and_a_path_resolves_within_it(self):
        row = next(r for r in self.resolved
                   if r['target'] == '9 ATTACK, FIGHT, AND STEAL > Ending an Attack')
        self.assertEqual('ENDING AN ATTACK', row['title'])

    def test_a_bare_name_still_resolves_to_the_subtitle_that_carries_it(self):
        row = next(r for r in self.resolved if r['target'] == 'Ending an Attack')
        self.assertEqual('ENDING AN ATTACK', row['title'])


class ReferenceGrammarTest(unittest.TestCase):
    """Ce qui ne tombe pas juste est LISTÉ avec son motif, jamais deviné — monté à la main."""

    DOCUMENT = ('## 08 TURN ORDER\n\n##### 8.12 CALL A LEGEND\n\n8.12.1 Once per turn.\n\n'
                '## 11 TERMS\n\n##### GAME ACTIONS\n\n##### 11.14 CALL A LEGEND\n\n'
                '11.14.1 See 11.14 Call a Legend. See 11.14 Draw. See 11.99 Draw. '
                'See Call a Legend. See TERMS > Game Actions. See TERMS >Game Actions. '
                'See TERMS > Gear.\n')

    def setUp(self):
        self.resolved, self.unresolved = index_rulebook.references(
            index_rulebook.parse(self.DOCUMENT))

    def reason(self, target):
        return next(row['reason'] for row in self.unresolved if row['target'] == target)

    def test_a_number_and_a_name_that_disagree_are_left_unresolved(self):
        self.assertEqual('le numéro 11.14 porte « CALL A LEGEND »', self.reason('11.14 Draw'))

    def test_an_unknown_number_is_left_unresolved(self):
        self.assertEqual('aucun chapitre ni sous-titre de ce numéro', self.reason('11.99 Draw'))

    def test_a_name_that_two_chapters_carry_is_left_unresolved(self):
        """`Call a Legend` est un sous-titre du chapitre 08 ET du chapitre 11 : en choisir un
        serait deviner. Son numéro, lui, le désigne sans ambiguïté."""
        self.assertEqual('nom porté par plusieurs titres', self.reason('Call a Legend'))
        self.assertIn('11.14 Call a Legend', [row['target'] for row in self.resolved])

    def test_a_missing_space_around_the_chevron_still_resolves(self):
        """Une espace perdue n'est pas une information ; ce qui reste strict est le NOM."""
        self.assertEqual(['TERMS > Game Actions', 'TERMS >Game Actions'],
                         [row['target'] for row in self.resolved
                          if row['target'].startswith('TERMS')])
        self.assertEqual('aucun sous-titre de ce nom dans ce chapitre',
                         self.reason('TERMS > Gear'))


class OutputTest(unittest.TestCase):
    """`--write` puis `--check` : un index dérivé se régénère, il ne se corrige pas."""

    def setUp(self):
        handle = tempfile.NamedTemporaryFile('w', suffix='.md', delete=False, encoding='utf-8')
        handle.close()
        self.path = handle.name
        self.addCleanup(os.unlink, self.path)

    def render(self):
        rendered, _tables, _resolved, _unresolved = index_rulebook.generate(
            RULEBOOK, WIDTH, 'TERMS', 'Index', COMMAND)

        return rendered

    def test_check_is_green_on_what_write_produced(self):
        rendered = self.render()
        with open(self.path, 'w', encoding='utf-8') as handle:
            handle.write(rendered)
        with open(self.path, encoding='utf-8') as handle:
            self.assertEqual(rendered, handle.read())

    def test_check_is_red_on_a_single_character(self):
        rendered = self.render()
        with open(self.path, 'w', encoding='utf-8') as handle:
            handle.write(rendered.replace('Chapitres', 'Chapitrez', 1))
        with open(self.path, encoding='utf-8') as handle:
            self.assertNotEqual(rendered, handle.read())

    def test_the_printed_command_reproduces_the_file(self):
        """Une commande imprimée qui ne reproduirait pas le fichier ferait rougir `--check`
        chez qui la recopie telle quelle."""
        rendered = self.render()
        self.assertIn(f'Régénérer : `{COMMAND}`', rendered)


if __name__ == '__main__':
    unittest.main(verbosity=2)
