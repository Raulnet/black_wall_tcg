#!/usr/bin/env python3
"""Ce que `index-rulebook.py` doit tenir — l'ÉQUIVALENCE d'abord.

Le générateur remplace cinq motifs `grep`/`awk` qui vivaient dans la section « Régénération »
de `RULES_INDEX.md`. Le porter en Python n'a d'intérêt que s'il indexe **exactement** les mêmes
règles : une entrée perdue en passant ferait un index plus court que personne ne saurait
relire, et c'est le genre d'écart qu'une relecture ne trouve pas.

La fixture est donc les **numéros et les noms de l'index du 2026-08-26**, recopiés dans
`fixtures/rules-index-numbers.json` plutôt que relus dans `RULES_INDEX.md` : la tranche 2
RÉÉCRIT ce fichier, et une preuve qui disparaît avec ce qu'elle comparait n'est pas une preuve.

    python3 -m unittest discover -s tools/rules -p 'test_*.py'
    python3 tools/rules/test_index_rulebook.py
"""
import json
import os
import sys
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

index_rulebook = __import__('index-rulebook')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
RIFTBOUND = os.path.join(ROOT, 'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md')
CYBERPUNK = os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/CyberpunkTCG_CoreRules_EN.md')
FIXTURE = os.path.join(os.path.dirname(os.path.abspath(__file__)),
                       'fixtures/rules-index-numbers.json')


WIDTH = index_rulebook.DESCRIPTION_WIDTH


def build(path: str, width: int = WIDTH) -> dict:
    entries, _prose, _anomalies = index_rulebook.parse(index_rulebook.read(path))

    return index_rulebook.build(entries, width, 'Game Actions', 'Keywords')


class EquivalenceTest(unittest.TestCase):
    """Table par table, entrée pour entrée — la promesse de la tranche 1."""

    @classmethod
    def setUpClass(cls):
        cls.expected = json.loads(index_rulebook.read(FIXTURE))
        cls.tables = build(RIFTBOUND)

    def assert_table(self, key: str):
        expected = self.expected[key]
        actual = self.tables[key]
        self.assertEqual([row['number'] for row in expected],
                         [row['number'] for row in actual],
                         f'les numéros de la table « {key} » ont bougé')
        self.assertEqual([row['name'] for row in expected],
                         [row['name'] for row in actual],
                         f'les noms de la table « {key} » ont bougé')

    def test_the_actions_table_is_the_same_list(self):
        self.assert_table('actions')

    def test_the_keywords_table_is_the_same_list(self):
        self.assert_table('keywords')

    def test_the_bare_subtitles_table_is_the_same_list(self):
        self.assert_table('bare')

    def test_the_named_concepts_table_is_the_same_list(self):
        self.assert_table('concepts')

    def test_the_sections_table_is_the_same_list(self):
        self.assert_table('sections')

    def test_the_three_traps_the_old_index_named_are_all_indexed(self):
        """`Quick-Draw`, `165 Rune Pools`, `363 Passive Abilities` — les trois pièges nommés.

        Le premier tombe sous un motif `[A-Za-z ]+` (le trait d'union), les deux autres sous
        tout motif qui ne connaît que les titres markdown et le gras. Ils sont ici parce que
        les rater est SILENCIEUX.
        """
        keywords = {row['number']: row['name'] for row in self.tables['keywords']}
        self.assertEqual('Quick-Draw', keywords['819'])

        bare = {row['number']: row['name'] for row in self.tables['bare']}
        self.assertEqual('Rune Pools', bare['165'])
        self.assertEqual('Passive Abilities', bare['363'])


class DescriptionTest(unittest.TestCase):
    """La colonne qui remplace le numéro de ligne — mécanique, jamais curée."""

    @classmethod
    def setUpClass(cls):
        cls.tables = build(RIFTBOUND)
        cls.concepts = {row['number']: row for row in cls.tables['concepts']}

    def test_four_rules_named_units_stop_being_indistinguishable(self):
        """`143`, `144`, `145`, `146` portent tous le nom « Units » — c'est le fait qui a
        ouvert la task. Quatre descriptions différentes est ce qui les rend choisissables."""
        said = [self.concepts[number]['description'] for number in ('143', '144', '145', '146')]
        self.assertEqual(4, len(set(said)), f'deux de ces quatre disent la même chose : {said}')
        for description in said:
            self.assertTrue(description, 'une entrée sans description ne discrimine pas')

    def test_a_description_never_exceeds_its_width(self):
        """`WIDTH + 1` et non `WIDTH` : l'ellipse d'une troncature s'ajoute à la largeur."""
        for key, rows in self.tables.items():
            for row in rows:
                self.assertLessEqual(len(row['description']), WIDTH + 1,
                                     f"{key} {row['number']} : description trop longue")

    def test_the_measured_width_keeps_three_clauses_whole(self):
        """Les trois entrées que Raulnet a relues à 80, et sur lesquelles 110 est mesuré.

        `052` s'arrêtait à « Runes… » — avant de dire ce que les runes NE sont pas —, `131` à
        « front face… » — avant le renvoi qui dit où lire le coût —, et `164` après UN domaine
        sur six. Le test ne fige pas la longueur : il fige ce que la longueur doit laisser
        entrer, donc il rougirait si l'on revenait à 80 sans le dire.
        """
        self.assertIn('legends, and battlefields', self.concepts['052']['description'])
        self.assertIn('See rule', self.concepts['131']['description'])
        self.assertIn('Calm Rune', self.concepts['164']['description'])

    def test_a_title_borrows_the_first_rule_that_follows_it(self):
        """`165. Rune Pools` n'a même pas de `165.1.` — sa description vient du `166.`."""
        bare = {row['number']: row['description'] for row in self.tables['bare']}
        self.assertTrue(bare['165'].startswith('The Rune Pool is a conceptual collection'))

        sections = {row['number']: row['description'] for row in self.tables['sections']}
        self.assertTrue(sections['407'].startswith('Game Actions are actions players may perform'))

    def test_a_bold_name_alone_is_a_title_and_not_its_own_description(self):
        """`413. **Draw**` ne dit rien de plus que son nom : écrire « Draw » en face de
        « Draw » remplacerait une colonne vide par une colonne redondante."""
        actions = {row['number']: row['description'] for row in self.tables['actions']}
        self.assertTrue(actions['413'].startswith('Drawing a card takes a single card'))

    def test_markdown_emphasis_is_stripped_and_nothing_else(self):
        self.assertEqual('Awaken Phase', index_rulebook.plain('_Awaken Phase_'))
        self.assertEqual('Card, when written', index_rulebook.plain('**Card,** when written'))
        self.assertEqual('a snake_case name', index_rulebook.plain('a snake_case name'))

    def test_a_name_drops_the_punctuation_of_the_sentence_it_crosses(self):
        self.assertEqual('Card', index_rulebook.name_of('**Card,** when written in card effects'))
        self.assertEqual('Unit is', index_rulebook.name_of('**Unit is** :'))


class SectionTest(unittest.TestCase):
    """La section parente est le titre numéroté qui CONTIENT la règle, à tout niveau."""

    def test_a_three_hash_heading_is_a_section_like_any_other(self):
        """`### 741. Counters` en est une, donc ses règles n'appartiennent pas à
        `#### 739. Special Terms`. L'index d'origine ne regardait que les `####` — c'est le
        seul écart de contenu de la tranche, et il est du côté du parseur PHP, qui range les
        deux niveaux ensemble « *with no difference in meaning* »."""
        concepts = {row['number']: row['section'] for row in build(RIFTBOUND)['concepts']}
        for number in ('742', '743', '744', '745', '747', '748', '749'):
            self.assertEqual('Counters', concepts[number])
        self.assertEqual('Locations', concepts['198'])
        self.assertEqual('Costs', concepts['203'])


class SecondRulebookTest(unittest.TestCase):
    """Le générateur lit les DEUX règlements numérotés, comme le parseur PHP."""

    @classmethod
    def setUpClass(cls):
        cls.tables = build(CYBERPUNK)

    def test_it_indexes_the_cyberpunk_rulebook(self):
        self.assertGreater(len(self.tables['sections']), 30)
        self.assertGreater(len(self.tables['concepts']), 20)

    def test_the_two_anchor_sections_are_found_by_TITLE_and_not_by_number(self):
        """`407. Game Actions` chez Riftbound, `470. Game Actions` chez Cyberpunk ; et la
        section des mots-clés est un `####` chez l'un, un `##` — donc une PARTIE — chez
        l'autre."""
        self.assertTrue(self.tables['actions'], 'aucune action de jeu trouvée')
        self.assertTrue(self.tables['keywords'], 'aucun mot-clé trouvé')

    def test_its_last_updated_line_is_read(self):
        rendered, _total, _anomalies = index_rulebook.generate(
            CYBERPUNK, WIDTH, 'Game Actions', 'Keywords', 'Index', 'commande')
        self.assertIn('Last Updated: 2026-08-02', rendered)


class RevisionTest(unittest.TestCase):
    """La ligne de révision se lit dans les DEUX langues et à N'IMPORTE QUEL rang de titre.

    Ce garde est né d'un défaut mesuré (task-46 tranche 2) : le motif exigeait
    `#### Last Updated:`, et il était le TROISIÈME lecteur de cette ligne — le seul étroit,
    `NumberedMarkdownRulebookParser::VERSION` et `diff-rulebook.py` acceptant déjà les deux
    formes. Conséquence : l'index de `RiftboundCoreRules_fr_FR.md` (`### Dernière mise à
    jour:`) perdait sa révision SANS UN MOT, et celui d'un règlement RECONVERTI l'aurait
    perdue aussi — la conversion ne porte pas les rangs de titre.
    """

    FRENCH = os.path.join(ROOT, 'src/Plugin/Riftbound/document/RiftboundCoreRules_fr_FR.md')

    def test_the_french_rulebook_declares_its_revision_at_a_third_level_heading(self):
        """`### Dernière mise à jour: 30/03/2026` — deux écarts d'un coup, le rang et la langue."""
        rendered, _total, _anomalies = index_rulebook.generate(
            self.FRENCH, WIDTH, 'Game Actions', 'Keywords', 'Index', 'commande')
        self.assertIn('30/03/2026', rendered)

    def test_a_reconverted_english_rulebook_keeps_its_revision_at_a_third_level_heading(self):
        """La conversion rend `###` là où le `.md` suivi écrit `####`, et le rang ne veut rien
        dire — `NumberedMarkdownRulebookParser` l'écrit : « *Sections come at two heading
        levels, `###` and `####`, with no difference in meaning* »."""
        text = index_rulebook.read(RIFTBOUND).replace('#### Last Updated:', '### Last Updated:', 1)
        self.assertTrue(
            any(index_rulebook.UPDATED.match(l.strip()) for l in text.split('\n')),
            'la révision doit se lire à un rang de titre quelconque')

    def test_a_document_that_declares_none_says_so_rather_than_guessing(self):
        """`null` reste une réponse : un document sans ligne de révision n'en invente pas une."""
        self.assertFalse(
            any(index_rulebook.UPDATED.match(l) for l in ['# Titre', '002. Une règle.']))


class ShapeTest(unittest.TestCase):
    """Le contrôle « 0 ligne de forme inattendue » devient une assertion."""

    def test_no_rulebook_line_falls_between_two_rules_without_a_form(self):
        """La prose d'un règlement vit sous un titre et avant sa première ligne numérotée —
        le préambule de Cyberpunk, son glossaire, ses deux annexes. De la prose ENTRE deux
        règles est la signature d'une mise en page qui a changé, et c'est la seule alarme que
        le compte brut de la section « Régénération » ne savait pas distinguer."""
        for path in (RIFTBOUND, CYBERPUNK):
            _entries, _prose, anomalies = index_rulebook.parse(index_rulebook.read(path))
            self.assertEqual([], anomalies, f'{os.path.basename(path)} : ligne(s) inattendue(s)')

    def test_no_cell_carries_a_pipe_that_would_split_a_column(self):
        for path in (RIFTBOUND, CYBERPUNK):
            rendered, _total, _anomalies = index_rulebook.generate(
                path, WIDTH, 'Game Actions', 'Keywords', 'Index', 'commande')
            for line in rendered.split('\n'):
                if line.startswith('| ') and not line.startswith('|---'):
                    self.assertIn(line.count('|') - line.count('\\|'), (4, 5),
                                  f'colonne coupée : {line[:80]}')


class CheckTest(unittest.TestCase):
    """`--check` doit rougir quand l'index ne correspond plus au document."""

    def test_the_generator_is_deterministic(self):
        first, _t, _a = index_rulebook.generate(RIFTBOUND, WIDTH, 'Game Actions', 'Keywords', 'I', 'c')
        second, _t, _a = index_rulebook.generate(RIFTBOUND, WIDTH, 'Game Actions', 'Keywords', 'I', 'c')
        self.assertEqual(first, second)

    def test_a_renamed_rule_changes_the_index(self):
        """Le contrôle que l'index d'origine n'avait pas : renommer une règle du document
        sans régénérer laissait l'index affirmer l'ancien nom, sans aucun signal."""
        text = index_rulebook.read(RIFTBOUND)
        before = build_from(text)
        after = build_from(text.replace('431. **Burn Out**', '431. **Burn Down**', 1))
        self.assertNotEqual(before, after)


def build_from(text: str) -> str:
    entries, _prose, _anomalies = index_rulebook.parse(text)
    tables = index_rulebook.build(entries, WIDTH, 'Game Actions', 'Keywords')

    return index_rulebook.render(tables, 'source.md', None, 'Index', 'commande')


if __name__ == '__main__':
    unittest.main()
