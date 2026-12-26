#!/usr/bin/env python3
"""La garde des règles citées par les values : renumérotée, réécrite, disparue, et rien d'autre.

    python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
"""
import contextlib
import io
import json
import os
import sys
import tempfile
import unittest
from unittest import mock

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

check_values = __import__('check-values')

READ = '\n'.join([
    '# COMPREHENSIVE RULES',
    '## SEP 1, 2026',
    '## 08 TURN ORDER',
    '##### DRAW STEP',
    '8.6.4 Draw 1. See 11.5 Draw.',
    '8.6.5 “Roll in” a Gig from your fixer area.',
    '##### 8.11 SELL FOR TURN',
    'As an action, reveal a card from your hand, then sell it.',
    '8.11.1 You may only take this action once per turn.',
    '##### 8.12 CALL A LEGEND',
    '8.12.1 Flip a Legend.',
])
DOCUMENT = 'On pioche (8.6.4), on pose un Gig (8.6.5), CardAst `1.6`, [E16/0.1](../E16/0.1-x.md), voir 8.11.\n'


def entries(*numbers: str) -> list[dict]:
    book = check_values.texts(READ)

    return [json.loads(check_values.entry(number, book, 'SEP 1, 2026')) for number in numbers]


def judged(before: str, after: str, *numbers: str) -> list[str]:
    assert before in READ

    return check_values.verdicts(entries(*numbers), check_values.texts(READ.replace(before, after)))


class Verdicts(unittest.TestCase):
    def test_le_reglement_relu_tel_quel_ne_dit_rien(self):
        self.assertEqual([], check_values.verdicts(entries('8.6.4', '8.6.5', '8.11'), check_values.texts(READ)))

    def test_une_regle_renumerotee_donne_sa_nouvelle_adresse(self):
        found = judged('8.6.5 “Roll', '8.6.6 “Roll', '8.6.4', '8.6.5')
        self.assertEqual(1, len(found))
        self.assertIn('8.6.5 RENUMÉROTÉE', found[0])
        self.assertIn('sous 8.6.6', found[0])
        self.assertIn('SEP 1, 2026', found[0])

    def test_une_regle_renumerotee_dont_le_numero_a_ete_repris_reste_renumerotee(self):
        found = judged('8.6.5 “Roll', '8.6.5 A new rule.\n8.6.6 “Roll', '8.6.5')
        self.assertEqual(1, len(found))
        self.assertIn('RENUMÉROTÉE', found[0])

    def test_une_regle_reecrite_montre_le_texte_d_aujourd_hui(self):
        found = judged('Draw 1.', 'Draw 2.', '8.6.4', '8.6.5')
        self.assertEqual(1, len(found))
        self.assertIn('8.6.4 RÉÉCRITE', found[0])
        self.assertIn('Draw 2.', found[0])

    def test_une_regle_retiree_a_son_message(self):
        found = judged('8.6.5 “Roll in” a Gig from your fixer area.\n', '', '8.6.5')
        self.assertEqual(1, len(found))
        self.assertIn('8.6.5 DISPARUE', found[0])

    def test_un_renvoi_renumerote_et_la_typographie_ne_changent_pas_une_regle(self):
        self.assertEqual([], judged('See 11.5 Draw', 'See 11.8 Draw', '8.6.4'))
        self.assertEqual([], judged('See 11.5 Draw', 'See Draw', '8.6.4'))
        self.assertEqual([], judged('“Roll in”', '"Roll  in"', '8.6.5'))
        self.assertIn('RÉÉCRITE', judged('See 11.5 Draw', 'See 11.5 Discard', '8.6.4')[0])

    def test_citer_un_sous_titre_c_est_citer_sa_section(self):
        for before, after in (('reveal a card', 'show a card'), ('once per turn', 'twice per turn')):
            self.assertIn('8.11 RÉÉCRITE', judged(before, after, '8.11')[0])
        self.assertEqual([], judged('Flip a Legend', 'Turn a Legend', '8.11'))


class Citations(unittest.TestCase):
    def test_les_numeros_du_dossier_se_lisent_sans_les_versions_ni_les_liens(self):
        self.assertEqual({'8.6.4', '8.6.5', '8.11'}, check_values.written(DOCUMENT))

    def test_un_numero_de_la_declaration_se_lit_dans_une_liste_comme_dans_une_phrase(self):
        values = {'version': '1.0', 'rates': [{'limit': 'une fois (8.11.1)', 'rules': ['8.6.4']}],
                  'rules': entries('8.6.5')}
        self.assertEqual({'8.11.1', '8.6.4'}, check_values.declared(values))

    def test_un_numero_sans_empreinte_et_une_empreinte_sans_citation_sont_refuses(self):
        found = check_values.orphans(entries('8.6.4', '8.6.5', '8.6.5'), {'le fichier': {'8.6.4', '8.11'}})
        self.assertEqual(3, len(found))
        self.assertIn('8.6.5 : deux empreintes', found[0])
        self.assertIn('8.11 SANS EMPREINTE : cité par le fichier', found[1])
        self.assertIn('8.6.5 SANS CITATION', found[2])


class Command(unittest.TestCase):
    def run_on(self, rulebook: str, *extra: str) -> tuple[int, str]:
        values = {'version': '1.0', 'defaults': [{'rules': ['8.6.4']}], 'rules': entries('8.6.4', '8.6.5', '8.11')}
        with tempfile.TemporaryDirectory() as folder:
            paths = []
            for name, text in (('r.md', rulebook), ('v.json', json.dumps(values)), ('d.md', DOCUMENT)):
                paths.append(os.path.join(folder, name))
                with open(paths[-1], 'w', encoding='utf-8') as handle:
                    handle.write(text)
            argv = ['check-values.py', paths[0], *(extra or ('--values', paths[1], '--document', paths[2]))]
            out = io.StringIO()
            with mock.patch.object(sys, 'argv', argv), contextlib.redirect_stdout(out), \
                    contextlib.redirect_stderr(out):
                code = check_values.main()

        return code, out.getvalue()

    def test_une_revision_nouvelle_dont_les_textes_n_ont_pas_bouge_reste_verte(self):
        code, out = self.run_on(READ.replace('SEP 1, 2026', 'DEC 1, 2026'))
        self.assertEqual(0, code, out)
        self.assertIn('DEC 1, 2026', out)

    def test_les_deux_cas_sortent_en_erreur_et_se_distinguent(self):
        code, out = self.run_on(READ.replace('8.6.5 “', '8.6.6 “').replace('Draw 1.', 'Draw 2.'))
        self.assertEqual(1, code)
        self.assertIn('8.6.4 RÉÉCRITE', out)
        self.assertIn('8.6.5 RENUMÉROTÉE', out)

    def test_print_rend_l_entree_a_recopier_et_refuse_un_numero_inconnu(self):
        code, out = self.run_on(READ, '--print', '8.6.5')
        self.assertEqual(0, code)
        self.assertIn(entries('8.6.5')[0]['fingerprint'], out)
        self.assertEqual(2, self.run_on(READ, '--print', '9.9.9')[0])


if __name__ == '__main__':
    unittest.main()
