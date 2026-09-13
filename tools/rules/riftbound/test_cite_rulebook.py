#!/usr/bin/env python3
"""Ce que `cite-rulebook.py` doit tenir — la GRAMMAIRE d'abord, et surtout ses refus.

Un recenseur de citations se trompe de deux façons, et l'une des deux est silencieuse : rater
une citation (un numéro qui bougera sans que personne ne le sache) ou en inventer une (un compte
de cartes pris pour une règle, qui noie la vraie liste). Les deux se mesurent sur un dépôt de
FIXTURE dont chaque ligne est un cas — `fixtures/repo/`, six fichiers, un règlement minuscule
(`fixtures/rulebook-before.md`) déjà écrit pour le diff.

La raison de la fixture est celle du diff : les six faux amis du dépôt réel — un identifiant de
carte, un séparateur de milliers, un code HTTP, un flottant PHP, un pourcentage, une cellule de
tableau de mesure — ne se rassemblent nulle part, donc les éprouver demande de les rassembler.

Deux tests portent en plus sur le dépôt RÉEL, et ils ne disent pas la même chose que les autres :
que le rapport suivi correspond encore à ce que le dépôt cite, et que le recensement ne se lit
pas lui-même.

    python3 -m unittest discover -s tools/rules/riftbound -p 'test_*.py'
    python3 tools/rules/riftbound/test_cite_rulebook.py
"""
import importlib.util
import os
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(HERE)))
FIXTURE = os.path.join(HERE, 'fixtures/repo')
MINI_RULEBOOK = '../rulebook-before.md'


def load(name: str):
    spec = importlib.util.spec_from_file_location(
        name.replace('-', '_'), os.path.join(HERE, name + '.py'))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)

    return module


cite_rulebook = load('cite-rulebook')


def cited(result: dict, number: str) -> list[dict]:
    return [row for row in result['citations'] if row['number'] == number]


class GrammarTest(unittest.TestCase):
    """La grammaire des citations, cas par cas, sur le dépôt de fixture."""

    @classmethod
    def setUpClass(cls):
        cls.result = cite_rulebook.census(FIXTURE, MINI_RULEBOOK)

    def test_an_article_makes_a_bare_number_a_citation(self):
        """« la 430 » cite, « les 165 coûts » compte — et c'est le seul écart entre les deux."""
        self.assertTrue(cited(self.result, '430'))
        self.assertEqual([], cited(self.result, '165'))
        self.assertEqual([], cited(self.result, '106'))

    def test_a_card_identifier_is_never_a_rule(self):
        """`ogn-431-298` porte le numéro du SET en suffixe : quatre formes, zéro citation."""
        self.assertEqual(4, self.result['summary']['masked']['carte'])

        for row in self.result['citations']:
            self.assertNotIn('ogn-', row['text'].lower().split('`')[0])

    def test_the_named_rejects_are_counted_rather_than_believed(self):
        """Chaque famille écartée porte un nom et un compte — c'est ce qui rend le tri lisible."""
        rejects = self.result['summary']['rejects']

        self.assertEqual(2, rejects['millier'])
        self.assertEqual(1, rejects['pourcentage'])
        self.assertEqual(3, rejects['unite'])
        self.assertEqual(1, rejects['flottant'])
        self.assertEqual(1, rejects['code-http'])

    def test_an_http_status_is_not_the_rule_that_shares_its_number(self):
        """`assertStatusCodeSame(430)` — le seul faux ami qui porte un numéro RÉEL du règlement."""
        for row in cited(self.result, '430'):
            self.assertNotIn('assertStatusCodeSame', row['text'])

    def test_a_segment_is_one_or_two_digits_or_a_single_letter(self):
        """`042.lua` n'est pas un numéro : un `[0-9a-z]+` permissif en faisait une citation."""
        self.assertEqual([], cited(self.result, '042'))
        self.assertEqual([], [row for row in self.result['unknown'] if row['number'] == '042'])

    def test_a_parenthesis_cites_only_when_every_number_in_it_is_a_rule(self):
        """`(433/434)` cite deux règles, `(617/617)` est un rapport de mesure, `(280 pas)` un compte."""
        self.assertEqual(1, len([row for row in cited(self.result, '433')
                                 if row['evidence'] == 'parenthese']))
        self.assertEqual([], cited(self.result, '617'))
        self.assertEqual([], cited(self.result, '280'))

    def test_a_range_cites_its_two_ends_and_nothing_between(self):
        """`433-435` cite 433 et 435 ; inventer 434 ferait une citation que personne n'a écrite."""
        plage = [row for row in self.result['citations'] if row['evidence'] == 'plage']

        self.assertEqual({'433', '435'}, {row['number'] for row in plage})

    def test_a_measurement_table_row_is_not_a_list_of_rules(self):
        """Une ligne de tableau à trois nombres nus est une mesure, pas une table de règles."""
        self.assertEqual(4, self.result['summary']['masked']['tableau-de-mesure'])

    def test_a_comment_head_cites_only_when_a_separator_follows(self):
        """`// 434 —` annonce une règle, `* 576 parties` annonce un compte."""
        head = [row for row in self.result['citations']
                if row['evidence'] == 'tete-de-commentaire']

        self.assertEqual(['434'], [row['number'] for row in head])


class NatureTest(unittest.TestCase):
    """Les trois natures — la seule chose que le rapport d'impact lit pour décider d'un travail."""

    @classmethod
    def setUpClass(cls):
        cls.result = cite_rulebook.census(FIXTURE, MINI_RULEBOOK)

    def test_a_php_docblock_is_documentary_and_php_code_is_structural(self):
        """Le même fichier porte les deux, et c'est la COLONNE qui décide, pas le fichier."""
        natures = {(row['line'], row['nature']) for row in self.result['citations']
                   if row['file'].endswith('Service/Exemple.php')}

        self.assertIn((8, 'documentaire'), natures)
        self.assertIn((16, 'structurelle'), natures)

    def test_a_dictionary_is_structural(self):
        """Un `Resources/Knowledge/*.json` est lu par le programme, pas par un humain."""
        for row in self.result['citations']:
            if 'Knowledge' in row['file']:
                self.assertEqual('structurelle', row['nature'])

    def test_a_task_is_historical(self):
        """Une task fermée cite la règle telle qu'elle était : on ne la réécrit pas."""
        self.assertEqual(['historique'],
                         [row['nature'] for row in cited(self.result, '435')
                          if row['file'].startswith('docs/tasks/')])

    def test_the_card_corpus_is_out_of_scope(self):
        """`Resources/Cards/cards.json` est de la DONNÉE : des largeurs d'image, pas des règles."""
        self.assertEqual([], [row for row in self.result['citations']
                              if 'Resources/Cards' in row['file']])

    def test_a_number_the_rulebook_does_not_carry_is_named_rather_than_dropped(self):
        """Une citation vers un numéro inexistant est une ERREUR, publiée avec sa ligne."""
        self.assertEqual(['999'], [row['number'] for row in self.result['unknown']])

    def test_the_root_claude_is_watched_apart(self):
        """Le `CLAUDE.md` racine ne doit citer aucun numéro — l'écart se publie, il ne se noie pas."""
        self.assertEqual(['430'], [row['number'] for row in self.result['rootClaude']])


class RepositoryTest(unittest.TestCase):
    """Deux contrôles sur le dépôt RÉEL, que la fixture ne peut pas poser."""

    def test_the_tracked_report_still_matches_the_repository(self):
        """C'est le `--check` de `make rules-check`, posé ici pour qu'il rougisse au plus tôt."""
        result = cite_rulebook.census(ROOT, cite_rulebook.RULEBOOK)
        expected = cite_rulebook.render(result, 'make rules-index', 25)

        with open(os.path.join(ROOT, cite_rulebook.OUTPUT), encoding='utf-8') as handle:
            self.assertEqual(handle.read(), expected,
                             'docs/rules-citations.md est périmé — `make rules-index`.')

    def test_the_census_never_reads_a_generated_file(self):
        """Un fichier SUIVI ne se dérive que de fichiers suivis.

        `Resources/Knowledge/` porte deux sorties gitignorées à côté de ses dictionnaires — les
        1 180 artefacts de `CardAst/` et `InteractionIndex.json`. Les compter rendrait
        `docs/rules-citations.md` vert ou rouge selon qu'on a lancé le pipeline, ce qui est la
        seule façon dont un garde de ce dossier peut devenir inutilisable.
        """
        scanned = {relative for relative, _ in cite_rulebook.scan(ROOT)}

        self.assertEqual([], [path for path in scanned if '/CardAst/' in path])
        for path in cite_rulebook.GENERATED:
            self.assertNotIn(path, scanned)

    def test_the_census_never_reads_its_own_reports(self):
        """`docs/` est dans le périmètre, donc le rapport DOIT en être exclu.

        Sans ça, une régénération compterait ses propres tableaux comme des citations et
        changerait le compte qu'elle vient d'écrire — un recensement qui ne converge pas ne dit
        plus rien.
        """
        scanned = {relative for relative, _ in cite_rulebook.scan(ROOT)}

        self.assertNotIn(cite_rulebook.OUTPUT, scanned)
        self.assertEqual([], [path for path in scanned
                              if path.startswith(cite_rulebook.IMPACT_PREFIX)])
        self.assertNotIn(cite_rulebook.RULEBOOK, scanned)

    def test_the_census_never_reads_the_rulebook_split_by_section(self):
        """`document/sections/` EST le règlement, recopié verbatim (task-45, ⚖️ n°1 rouvert).

        Mesuré : sans l'exclusion, le recensement passe de 17 113 à 19 111 citations et de
        1 152 à **2 234 règles citées** — il double presque, et 1 082 règles y seraient citées
        par elles-mêmes. C'est la règle de `SOURCES` appliquée à un répertoire, et le test
        porte sur le PRÉFIXE plutôt que sur les 45 noms du jour.
        """
        scanned = {relative for relative, _ in cite_rulebook.scan(ROOT)}

        self.assertEqual([], [path for path in scanned
                              if path.startswith(cite_rulebook.SOURCE_DIRS)])
        self.assertTrue(os.path.isdir(os.path.join(ROOT, cite_rulebook.SOURCE_DIRS[0])),
                        'le répertoire exclu doit exister, sinon le garde ne garde rien')


if __name__ == '__main__':
    unittest.main()
