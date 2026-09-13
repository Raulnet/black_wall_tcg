#!/usr/bin/env python3
"""La RÉPÉTITION À BLANC d'un nouveau Set — le chemin complet, sur un règlement synthétique.

Un runbook qu'on n'a jamais rejoué est un runbook qu'on croit juste. Celui du règlement
(`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement ») a déjà été corrigé une fois
par son propre rejeu (task-46, l'étape 3 qui n'avait rien à taper) ; ce fichier rejoue l'étape
qui manquait — l'**impact** — et il le fait sur un règlement qu'on fabrique, parce qu'aucun Set
n'est sorti.

`synthesise()` produit la révision synthétique en appliquant au `.md` suivi les **quatre** gestes
qu'un Set fait réellement, et qui n'appellent pas le même travail :

    1. une règle INSÉRÉE       `431.6`, sous une règle de tête qui s'arrête à `431.5`
    2. un BLOC DÉCALÉ          `432 → 433` … et tout le reste de la section avec, sous-arbres compris
    3. un TEXTE RÉÉCRIT        `819. Quick-Draw`, cité de façon STRUCTURELLE par un dictionnaire
    4. une règle RETIRÉE       `829. Flow`, citée elle aussi par un dictionnaire

Le rapport d'impact doit nommer les quatre. C'est le seul test de ce dossier qui vérifie un
**enchaînement** plutôt qu'une fonction : `synthesise` → `diff-rulebook` → `cite-rulebook` →
`impact-rulebook`, c'est-à-dire les étapes 4 et 5 du runbook.

**La transformation est du code et non une fixture de 2 500 lignes**, et c'est une décision : un
règlement synthétique figé se périmerait au premier `make rules-convert`, alors que la
transformation, elle, se réapplique au document du jour. Ce que la fixture porte est le
**dépôt** (`fixtures/repo/`), qui n'a pas cette propriété.

    python3 -m unittest discover -s tools/rules/riftbound -p 'test_*.py'
    python3 tools/rules/riftbound/test_impact_rulebook.py

Pour rejouer le chemin à la main et lire le rapport :

    python3 -c "import sys; sys.path.insert(0, 'tools/rules/riftbound'); \\
        import test_impact_rulebook as t; open('var/rulebook-set.md', 'w').write( \\
        t.synthesise(open(t.RULEBOOK).read()))"
    make rules-diff NEW=var/rulebook-set.md
    make rules-impact NEW=var/rulebook-set.md DATE=2026-08-27 SET=Fixture
"""
import importlib.util
import os
import re
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(os.path.dirname(os.path.dirname(HERE)))
RULEBOOK = os.path.join(ROOT, 'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md')

# Le bloc décalé. La borne haute est la dernière règle de tête de la partie 400 : une insertion
# renumérote **tout ce qui suit**, et s'arrêter à 435 laisserait deux règles porter le numéro 436.
SHIFT_FROM = 432
SHIFT_TO = 489

INSERTED = '431.6. A player may not Burn Out more than once per instruction.'
REWRITTEN = ('819. **Quick-Draw** is a keyword that lets a card be played from the top of a '
             'deck, and this sentence is the one the synthetic revision rewrites.')

NUMBERED = re.compile(r'^(#{0,6}\s*)(\d{3})((?:\.[0-9a-z]+)*)\.(\s)')


def load(name: str):
    spec = importlib.util.spec_from_file_location(
        name.replace('-', '_'), os.path.join(HERE, name + '.py'))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)

    return module


diff_rulebook = load('diff-rulebook')
cite_rulebook = load('cite-rulebook')
impact_rulebook = load('impact-rulebook')


def synthesise(text: str) -> str:
    """Le règlement suivi, plus les quatre gestes d'un Set.

    Le décalage se fait **ligne à ligne** et chaque numéro n'est lu qu'une fois, donc l'ordre des
    lignes n'a aucune importance ici — à la différence du `sed` que le rapport PROPOSE, qui
    réécrit un fichier déjà réécrit et doit donc aller du numéro le plus haut au plus bas.
    """
    out = []

    for line in text.split('\n'):
        match = NUMBERED.match(line)

        if match is None:
            out.append(line)
            continue

        head, top, rest, space = match.groups()
        value = int(top)

        # 4. la règle retirée — `829. Flow` et tout son sous-arbre.
        if value == 829:
            continue

        # 3. le texte réécrit — la règle de tête seule, ses sous-règles ne bougent pas.
        if value == 819 and rest == '':
            out.append(REWRITTEN)
            continue

        # 2. le bloc décalé.
        if SHIFT_FROM <= value <= SHIFT_TO:
            out.append(f'{head}{value + 1:03d}{rest}.{space}{line[match.end():]}')
            continue

        out.append(line)

        # 1. la règle insérée, juste après la dernière sous-règle de la 431.
        if top == '431' and rest == '.5':
            out.append(INSERTED)

    return '\n'.join(out)


class SynthesisTest(unittest.TestCase):
    """La révision synthétique fait bien les quatre gestes — sinon le reste ne prouve rien."""

    @classmethod
    def setUpClass(cls):
        with open(RULEBOOK, encoding='utf-8') as handle:
            cls.before = handle.read()
        cls.after = synthesise(cls.before)
        cls.result = diff_rulebook.compare(cls.before, cls.after, 'avant.md', 'après.md')

    def test_the_inserted_rule_is_added(self):
        self.assertIn('431.6', [row['number'] for row in self.result['added']])

    def test_the_block_shift_covers_432_to_435(self):
        """Les quatre numéros que le cadrage nomme sont dans un bloc décalé de +1."""
        shifted = {number for block in self.result['shifted'] for number in block['numbers']}

        for number in ('432', '433', '434', '435'):
            self.assertIn(number, shifted)

        self.assertTrue(all(block['k'] == 1 for block in self.result['shifted']))

    def test_the_shift_carries_the_whole_subtree(self):
        """`432 → 433` emporte `432.1` et `432.1.a` : c'est le cas dangereux d'une insertion."""
        shifted = {number for block in self.result['shifted'] for number in block['numbers']}

        self.assertTrue([number for number in shifted if number.startswith('434.')],
                        'Aucune sous-règle dans le bloc décalé.')

    def test_the_rewritten_rule_is_changed(self):
        self.assertIn('819', [row['number'] for row in self.result['changed']])

    def test_the_removed_rule_is_removed_with_its_subtree(self):
        removed = {row['number'] for row in self.result['removed']}

        self.assertIn('829', removed)
        self.assertTrue([number for number in removed if number.startswith('829.')])


class ImpactTest(unittest.TestCase):
    """Le rapport d'impact nomme les QUATRE familles — c'est le critère d'acceptation."""

    @classmethod
    def setUpClass(cls):
        with open(RULEBOOK, encoding='utf-8') as handle:
            before = handle.read()
        cls.result = diff_rulebook.compare(
            before, synthesise(before), 'avant.md', 'après.md')
        cls.result['date'] = '2026-08-27'
        cls.census = cite_rulebook.census(ROOT, cite_rulebook.RULEBOOK)
        cls.report = impact_rulebook.render(cls.result, cls.census, 'Fixture', 40)

    def test_it_proposes_the_rename_of_the_shifted_citations(self):
        """Les couples exacts, bornés des deux côtés, et le point ÉCHAPPÉ."""
        self.assertIn('## 1. Décalages', self.report)
        self.assertIn("sed -E -i '", self.report)

        block = next(b for b in self.result['shifted'] if '432' in b['numbers'])
        script = impact_rulebook.sed_script(impact_rulebook.rename_couples(block))

        self.assertIn(r's/(^|[^0-9.])435([^0-9]|$)/\1436\2/g', script)
        self.assertIn(r's/(^|[^0-9.])432([^0-9]|$)/\1433\2/g', script)
        self.assertIn(r's/(^|[^0-9.])434\.1\.g([^0-9]|$)/\1435.1.g\2/g', script)

        for line in script:
            self.assertNotEqual('s/432/433/g', line,
                                'Une regex large renommerait un compte de cartes.')

    def test_the_rename_goes_from_the_highest_number_to_the_lowest(self):
        """L'ordre inverse renommerait deux fois les mêmes lignes, et le bloc finirait plus haut."""
        block = next(b for b in self.result['shifted'] if '432' in b['numbers'])
        couples = impact_rulebook.rename_couples(block)
        heads = [int(old.split('.')[0]) for old, _ in couples]

        self.assertEqual(sorted(heads, reverse=True), heads)

    def test_it_opens_a_line_for_the_structurally_cited_keyword(self):
        """`819. Quick-Draw` est cité par `KeywordDictionary.json` : c'est une task, pas un `sed`.

        La section 2 ne porte que les règles dont le TEXTE change, et c'est ce qui la rend
        lisible : mêlée aux 364 numéros décalés, la seule règle réellement réécrite tombait hors
        de la table tronquée — mesuré sur ce rejeu.
        """
        self.assertIn('## 2. Règles dont le TEXTE change et que le code cite', self.report)

        structural = [hit for hit in impact_rulebook.citations_of(self.census, {'819'})
                      if hit['nature'] == 'structurelle']

        self.assertTrue(structural, 'La 819 devrait être citée structurellement.')
        self.assertIn('KeywordDictionary.json',
                      ' '.join(hit['file'] for hit in structural))

        section = self.report.split('## 2.')[1].split('## 3.')[0]
        self.assertIn('| 819 |', section)

    def test_the_structural_citations_of_a_shifted_block_are_kept_out_of_the_sed(self):
        """Un numéro dans un `match` ou dans un dictionnaire fermé se relit, il ne se `sed` pas."""
        self.assertIn('### Les citations STRUCTURELLES du bloc — jamais par `sed`', self.report)

    def test_it_names_the_removed_rule_that_is_still_cited(self):
        """`829. Flow` disparaît et le dictionnaire la cite toujours."""
        self.assertIn('## 4. Règles RETIRÉES et encore citées', self.report)

        removed = impact_rulebook.citations_of(self.census, {'829'})
        self.assertTrue(removed, 'La 829 devrait être citée.')

    def test_it_names_the_inserted_rule_in_the_task_skeleton(self):
        """Une règle nouvelle n'a aucune citation à corriger : elle a un comportement à écrire."""
        self.assertIn('## 5. La task d\'accompagnement du Set', self.report)
        self.assertIn('431.6', self.report)

    def test_the_historical_note_is_proposed_and_the_text_never_rewritten(self):
        """Une task fermée reçoit une note datée en tête, jamais un renommage."""
        self.assertIn('## 3. Citations HISTORIQUES', self.report)
        self.assertIn('Numéros renumérotés le 2026-08-27', self.report)

        for line in self.report.split('\n'):
            if line.startswith('sed -E -i'):
                self.assertNotIn('docs/tasks/', line,
                                 'Une task fermée ne se renomme pas.')


if __name__ == '__main__':
    unittest.main()
