#!/usr/bin/env python3
"""Ce que `split-rulebook.py` doit tenir — la PERTE ZÉRO d'abord.

Un découpage n'a d'intérêt que s'il ne perd rien : une règle tombée hors de tout fichier de
section serait une règle qu'un agent ne trouverait plus, et le répertoire aurait pourtant l'air
complet. Les trois premiers tests portent donc sur la couverture, la fidélité au caractère près,
et le refus quand la couverture est impossible.

Les autres tiennent ce qui rend un fichier dérivé sûr : un nom déterministe, un en-tête qui date
sa source, et le RETRAIT de ce que le document ne dérive plus.

    python3 -m unittest discover -s tools/rules -p 'test_*.py'
    python3 tools/rules/test_split_rulebook.py
"""
import os
import shutil
import sys
import tempfile
import unittest

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

split_rulebook = __import__('split-rulebook')
index_rulebook = __import__('index-rulebook')

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
RIFTBOUND = os.path.join(ROOT, 'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md')
# `CyberpunkTCG_CoreRules_EN.md` passait ici jusqu'au 2026-09-03 ; remplacé par les Comprehensive
# Rules officielles, documentation seule, que ni le découpage ni le parseur ne lisent (voir
# `test_index_rulebook.py`).
TOURNAMENT = os.path.join(ROOT,
                          'src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md')
SECTIONS = os.path.join(ROOT, 'src/Plugin/Riftbound/document/sections')

COMMAND = 'python3 tools/rules/split-rulebook.py … --write'


def lines_of(path: str) -> list[str]:
    return index_rulebook.read(path).split('\n')


class CoverageTest(unittest.TestCase):
    """Perte zéro : chaque ligne numérotée du document est dans exactement un fichier."""

    @classmethod
    def setUpClass(cls):
        cls.lines = lines_of(RIFTBOUND)
        cls.sections, cls.orphans = split_rulebook.cut(cls.lines)

    def test_every_numbered_line_lands_in_exactly_one_section(self):
        covered: dict[int, int] = {}
        for index, section in enumerate(self.sections):
            for offset in range(section.start, section.end):
                self.assertNotIn(offset, covered,
                                 f'ligne {offset + 1} couverte deux fois')
                covered[offset] = index

        numbered = [offset for offset, line in enumerate(self.lines)
                    if split_rulebook.RULE.match(line.strip())]

        self.assertEqual(2332, len(numbered), 'le document a changé de compte de règles')
        self.assertEqual([], [offset + 1 for offset in numbered if offset not in covered])
        self.assertEqual([], self.orphans)

    def test_what_stays_outside_is_only_the_title_the_revision_and_the_parts(self):
        """Ce qui n'appartient à aucune section est NOMMÉ plutôt que compté.

        Six lignes, et chacune est un titre que le découpage n'a pas à recopier : le titre du
        document, sa révision, et les quatre parties (`## 000.` … `## 700.`). Une septième
        signalerait une mise en page qui a changé.
        """
        covered = set()
        for section in self.sections:
            covered.update(range(section.start, section.end))

        outside = [line.strip() for offset, line in enumerate(self.lines)
                   if offset not in covered and line.strip()]

        self.assertEqual([
            '# Riftbound Core Rules',
            '#### Last Updated: 2026-07-16',
            '## 000. Golden and Silver Rules',
            '## 100. Game Concepts',
            '## 300. Playing the Game',
            '## 700. Additional Rules',
        ], outside)

    def test_a_section_body_is_the_document_verbatim(self):
        """Aucune ligne n'est réécrite — la convention « une règle = une ligne » est préservée.

        C'est ce qui garde `grep -nE "^431\\."` juste dans un fichier de section comme dans le
        document : le découpage CHOISIT un intervalle, il ne reformate rien.
        """
        for section in self.sections:
            body = split_rulebook.body(self.lines, section).split('\n')
            self.assertEqual(self.lines[section.start:section.start + len(body)], body,
                             f'la section {section.number} a été réécrite')

    def test_the_riftbound_rulebook_yields_forty_five_sections(self):
        """Le même compte que la table « Sections » de l'index, et ce n'est pas une coïncidence.

        Les deux dérivés lisent le MÊME critère (`level >= 3`), donc un index qui parlerait de
        quarante-cinq sections à côté d'un répertoire qui en porterait quarante-quatre serait
        deux vérités sur un même document.
        """
        entries, _prose, _anomalies = index_rulebook.parse(index_rulebook.read(RIFTBOUND))
        indexed = index_rulebook.build(entries, index_rulebook.DESCRIPTION_WIDTH,
                                       'Game Actions', 'Keywords')['sections']

        self.assertEqual(45, len(self.sections))
        self.assertEqual([row['number'] for row in indexed],
                         [section.number for section in self.sections])


class RefusalTest(unittest.TestCase):
    """Le découpage REFUSE plutôt que de perdre — mesuré sur un document réel."""

    def test_the_tournament_rulebook_is_refused_and_that_is_the_point(self):
        """Ses règles pendent directement sous une PARTIE, sans section pour les porter.

        Vingt-quatre lignes numérotées y tomberaient hors de tout fichier. Un découpage qui les
        laisserait dehors rendrait quarante-neuf fichiers d'apparence complète pour un document
        amputé — c'est exactement le silence que ce refus existe pour empêcher, et c'est une
        troisième raison de laisser ce règlement dehors, à côté des deux que
        `.agent/roadmap.md` nomme déjà (aucun appelant, aucune ligne de révision).
        """
        _sections, orphans = split_rulebook.cut(lines_of(TOURNAMENT))

        self.assertEqual(24, len(orphans))

    def test_a_numbered_line_before_any_section_is_an_orphan(self):
        document = '# Titre\n\n001. Une règle sans section.\n\n#### 101. Une section\n\n101.1. Là.\n'
        sections, orphans = split_rulebook.cut(document.split('\n'))

        self.assertEqual(1, len(sections))
        self.assertEqual([(3, '001. Une règle sans section.')], orphans)


class NamingTest(unittest.TestCase):
    """Un nom de fichier est DÉTERMINISTE et stable — deux passages n'écrivent aucun diff."""

    @classmethod
    def setUpClass(cls):
        cls.files, cls.orphans, cls.sections = split_rulebook.derive(RIFTBOUND, COMMAND)

    def test_the_name_is_the_number_then_the_title_in_lowercase(self):
        names = list(self.files)

        self.assertIn('001-golden-rule.md', names)
        self.assertIn('407-game-actions.md', names)
        self.assertIn('741-counters.md', names)
        self.assertIn('759-naming-cards-types-and-tags.md', names)
        self.assertIn('800-keywords.md', names)

    def test_the_number_is_copied_and_never_padded(self):
        """`001` et `050` sont écrits ainsi DANS le document : c'est l'identité de la section.

        Un rembourrage inventé ici — ou retiré — produirait un nom que `grep` sur le document ne
        retrouve pas, ce qui est la seule façon dont un nom dérivé peut mentir.
        """
        for section in self.sections:
            self.assertTrue(split_rulebook.filename(section).startswith(f'{section.number}-'))

    def test_two_runs_produce_the_same_bytes(self):
        again, _orphans, _sections = split_rulebook.derive(RIFTBOUND, COMMAND)

        self.assertEqual(self.files, again)

    def test_the_header_carries_the_source_and_its_revision(self):
        head = self.files['001-golden-rule.md'].split('\n')[0]

        self.assertIn('ne pas éditer à la main', head)
        self.assertIn('RiftboundCoreRules_en_EN.md', head)
        self.assertIn('Last Updated: 2026-07-16', head)

    def test_the_heading_is_the_first_line_after_the_header(self):
        """Un `Read` doit tomber sur la règle, pas sur un préambule qui s'allonge."""
        for name, content in self.files.items():
            lines = content.split('\n')
            self.assertEqual('', lines[3], f'{name} : en-tête à quatre lignes')
            self.assertTrue(index_rulebook.HEADING.match(lines[4]),
                            f'{name} : la cinquième ligne doit être le titre de section')


class GenericTest(unittest.TestCase):
    """Le découpage est générique (il a lu deux règlements numérotés jusqu'au 2026-09-03), mais
    un seul est câblé."""

    def test_cyberpunk_is_not_wired(self):
        """Seul Riftbound est CÂBLÉ, exactement comme `rules-index` aujourd'hui — et Cyberpunk
        n'est plus lu du tout, son document n'étant que de la documentation."""
        self.assertFalse(os.path.isdir(
            os.path.join(ROOT, 'src/Plugin/CyberpunkTCG/document/sections')))


class DirectoryTest(unittest.TestCase):
    """Ce qu'un répertoire dérivé doit tenir : la fraîcheur, et le RETRAIT."""

    def setUp(self):
        self.directory = tempfile.mkdtemp(prefix='rules-sections-')
        self.addCleanup(shutil.rmtree, self.directory, True)

    def test_check_refuses_a_file_the_document_no_longer_derives(self):
        """Un fichier qui survit à sa dérivation se lit comme une section courante.

        C'est le défaut que `riftbound:playbook:derive` a payé une fois : le lecteur ne saurait
        pas faire la différence entre une section retirée du règlement et une section courante.
        """
        files, _orphans, _sections = split_rulebook.derive(RIFTBOUND, COMMAND)
        split_rulebook.write(self.directory, files)

        self.assertEqual([], split_rulebook.check(self.directory, files))

        with open(os.path.join(self.directory, '999-section-fantome.md'), 'w',
                  encoding='utf-8') as handle:
            handle.write('> périmé\n')

        self.assertEqual(['en trop (plus dérivé) : 999-section-fantome.md'],
                         split_rulebook.check(self.directory, files))

    def test_write_removes_what_it_no_longer_derives(self):
        files, _orphans, _sections = split_rulebook.derive(RIFTBOUND, COMMAND)
        split_rulebook.write(self.directory, files)
        with open(os.path.join(self.directory, '999-section-fantome.md'), 'w',
                  encoding='utf-8') as handle:
            handle.write('> périmé\n')

        count, stale = split_rulebook.write(self.directory, files)

        self.assertEqual(45, count)
        self.assertEqual(['999-section-fantome.md'], stale)
        self.assertEqual([], split_rulebook.check(self.directory, files))

    def test_check_refuses_an_edited_file(self):
        files, _orphans, _sections = split_rulebook.derive(RIFTBOUND, COMMAND)
        split_rulebook.write(self.directory, files)
        target = os.path.join(self.directory, '001-golden-rule.md')
        with open(target, 'a', encoding='utf-8') as handle:
            handle.write('001.9. Une règle inventée à la main.\n')

        self.assertEqual(['périmé : 001-golden-rule.md'],
                         split_rulebook.check(self.directory, files))


class TrackedTest(unittest.TestCase):
    """Le répertoire SUIVI, contrôlé ici pour qu'il rougisse au plus tôt."""

    def test_the_tracked_sections_still_match_the_rulebook(self):
        """C'est le `--check` de `make rules-check`, posé aussi dans les tests.

        La commande de l'en-tête est celle que le `Makefile` lance, sinon le contrôle porterait
        sur un texte que personne ne produit.
        """
        command = ('python3 tools/rules/split-rulebook.py '
                   'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md '
                   '--output src/Plugin/Riftbound/document/sections --write')
        files, orphans, _sections = split_rulebook.derive(RIFTBOUND, command)

        self.assertEqual([], orphans)
        self.assertEqual([], split_rulebook.check(SECTIONS, files),
                         'document/sections/ est périmé — `make rules-index`.')


if __name__ == '__main__':
    unittest.main()
