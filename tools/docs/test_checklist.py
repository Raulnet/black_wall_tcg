"""Tests de checklist.py (logique pure, sans serveur) — rapatriés avec lui le 2026-11-01 du projet
Galactic Citizen et adaptés (task-235, ADR 0160).

Lancement depuis la racine du dépôt : python3 -m unittest discover -s tools/docs
"""

import datetime
import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

import checklist  # noqa: E402

TODAY = datetime.date(2026, 10, 23)


class ParseLinesTest(unittest.TestCase):
    def test_finds_plain_indented_and_uppercase_boxes(self):
        text = '# Titre\n- [ ] a\n  - [x] b\n\t- [X] c\n- [ ]\n'
        boxes = checklist.parse_lines(text)
        self.assertEqual([b.line for b in boxes], [1, 2, 3, 4])
        self.assertEqual([b.checked for b in boxes], [False, True, True, False])
        self.assertEqual(boxes[1].indent, '  ')
        self.assertEqual(boxes[0].text, 'a')

    def test_ignores_look_alikes(self):
        text = '- [lien](x)\n- [x](y)\n-[ ] collé\n* texte [ ] crochets\n- [ ]suite collée\n'
        self.assertEqual(checklist.parse_lines(text), [])

    def test_ignores_boxes_in_code_fence(self):
        text = '- [ ] avant\n```text\n- [ ] dans le bloc\n```\n- [x] après\n'
        self.assertEqual([b.line for b in checklist.parse_lines(text)], [0, 4])

    def test_crlf_lines(self):
        boxes = checklist.parse_lines('- [ ] a\r\n- [x] b\r\n')
        self.assertEqual([(b.line, b.checked, b.text) for b in boxes], [(0, False, 'a'), (1, True, 'b')])

    def test_count(self):
        self.assertEqual(checklist.count_boxes('- [ ] a\n- [x] b\n- [X] c\n'), (2, 3))


class ToggleLineTest(unittest.TestCase):
    def test_only_target_line_changes(self):
        text = '# T\n\n- [ ] a\n  - [ ] b `x`\n- [x] c\n'
        result = checklist.toggle_line(text, 3, True)
        self.assertEqual(result, '# T\n\n- [ ] a\n  - [x] b `x`\n- [x] c\n')
        self.assertEqual(checklist.toggle_line(result, 3, False), text)

    def test_uncheck_uppercase(self):
        self.assertEqual(checklist.toggle_line('- [X] a\n', 0, False), '- [ ] a\n')

    def test_keeps_missing_final_newline(self):
        text = '- [ ] a\n- [ ] b'
        self.assertEqual(checklist.toggle_line(text, 1, True), '- [ ] a\n- [x] b')

    def test_keeps_crlf(self):
        text = '- [ ] a\r\n- [ ] b\r\n'
        self.assertEqual(checklist.toggle_line(text, 0, True), '- [x] a\r\n- [ ] b\r\n')

    def test_same_state_is_identity(self):
        text = '- [x] a\n'
        self.assertEqual(checklist.toggle_line(text, 0, True), text)

    def test_refuses_line_without_box(self):
        text = '# T\n- [ ] a\n```\n- [ ] code\n```\n'
        for line in (0, 3, 99, -1):
            with self.assertRaises(checklist.NotACheckbox):
                checklist.toggle_line(text, line, True)


class AppendNoteTest(unittest.TestCase):
    def test_section_in_middle(self):
        text = (
            '# Fiche\n\n## Écarts constatés\n\n_(vide)_\n- 2026-01-01 : ancien\n\n\n'
            '## Suite\n\ncontenu\n'
        )
        expected = (
            '# Fiche\n\n## Écarts constatés\n\n_(vide)_\n- 2026-01-01 : ancien\n'
            '- 2026-10-23 : nouvel écart\n\n'
            '## Suite\n\ncontenu\n'
        )
        self.assertEqual(checklist.append_note(text, 'nouvel écart', TODAY), expected)

    def test_section_at_end_of_file(self):
        text = '# Fiche\n\n## Écarts constatés\n\n_(vide)_\n\n'
        expected = '# Fiche\n\n## Écarts constatés\n\n_(vide)_\n- 2026-10-23 : écart\n'
        self.assertEqual(checklist.append_note(text, 'écart', TODAY), expected)

    def test_section_at_end_without_final_newline(self):
        text = '## Écarts constatés\n\n_(vide)_'
        self.assertEqual(
            checklist.append_note(text, 'e', TODAY),
            '## Écarts constatés\n\n_(vide)_\n- 2026-10-23 : e\n',
        )

    def test_empty_section_before_next_heading(self):
        text = '## Écarts constatés\n## Suite\n'
        self.assertEqual(
            checklist.append_note(text, 'e', TODAY),
            '## Écarts constatés\n\n- 2026-10-23 : e\n\n## Suite\n',
        )

    def test_subheading_stays_in_section(self):
        text = '## Écarts constatés\n\n### Détail\n\n- x\n\n## Suite\n'
        self.assertEqual(
            checklist.append_note(text, 'e', TODAY),
            '## Écarts constatés\n\n### Détail\n\n- x\n- 2026-10-23 : e\n\n## Suite\n',
        )

    def test_without_section(self):
        self.assertEqual(checklist.append_note('# T\n- [ ] a\n', 'e', TODAY), '# T\n- [ ] a\n- 2026-10-23 : e\n')
        self.assertEqual(checklist.append_note('# T', 'e', TODAY), '# T\n- 2026-10-23 : e\n')

    def test_crlf_and_multiline_note(self):
        text = '## Écarts constatés\r\n\r\n- a\r\n'
        self.assertEqual(
            checklist.append_note(text, 'ligne 1\nligne 2', TODAY),
            '## Écarts constatés\r\n\r\n- a\r\n- 2026-10-23 : ligne 1 ligne 2\r\n',
        )

    def test_empty_note_refused(self):
        with self.assertRaises(ValueError):
            checklist.append_note('# T\n', '   ', TODAY)


class RenderTest(unittest.TestCase):
    def test_escapes_html(self):
        text = '# <b>Titre</b>\n- [ ] <script>alert(1)</script> & `<i>`\ntexte <img src=x>\n```\n<pre>\n```\n'
        page = checklist.render_file('phase-3/x.md', text)
        self.assertNotIn('<script>alert', page)
        self.assertNotIn('<img', page)
        self.assertNotIn('<b>Titre', page)
        self.assertIn('&lt;script&gt;alert(1)&lt;/script&gt; &amp; <code>&lt;i&gt;</code>', page)
        self.assertIn('<h1>&lt;b&gt;Titre&lt;/b&gt;</h1>', page)
        self.assertIn('<pre>&lt;pre&gt;</pre>', page)

    def test_checkbox_and_inline(self):
        page = checklist.render_file('phase-3/x.md', '\n- [x] **gras** et [lien](http://a) `c`\n')
        self.assertIn('<input type="checkbox" data-line="1" checked>', page)
        self.assertIn('<strong>gras</strong> et lien <code>c</code>', page)
        self.assertIn('id="count">1/1<', page)

    def test_code_span_not_bolded(self):
        self.assertEqual(checklist.render_inline('`**a**`'), '<code>**a**</code>')

    def test_bold_spanning_code_span(self):
        self.assertEqual(
            checklist.render_inline('**porteur de `SHIP` déclaré**'),
            '<strong>porteur de <code>SHIP</code> déclaré</strong>',
        )

    SCENARIO = (
        '## 1\n'
        "- [ ] **Huit pas vers l'est**\n"
        "  - Étant donné l'onglet joueur 1 en zone 7, `Zones acquises = 0`\n"
        '  - quand j\'appuie huit fois sur `→`\n'
        '  - Et `Handovers = 0`\n'
        '  - observation libre\n'
        '  - Mais aucun handover\n'
        '\n'
        '- [ ] Suivante\n'
    )

    def test_steps_in_list_after_label(self):
        page = checklist.render_file('phase-3/x.md', self.SCENARIO)
        self.assertIn(
            '<label class="scenario" style="margin-left:0.0em"><input type="checkbox" data-line="1" data-section="s-1"> '
            "<strong>Huit pas vers l&#x27;est</strong></label>"
            '<ul class="steps" style="margin-left:2.0em"><li><strong class="kw">Étant donné</strong> ',
            page,
        )
        self.assertEqual(page.count('<li>'), 5)
        self.assertNotIn('<p class="dim">  -', page)
        # La case suivante, sans pas, n'a pas la classe scenario.
        self.assertIn('<label style="margin-left:0.0em"><input type="checkbox" data-line="8" data-section="s-1"> Suivante', page)

    def test_step_keywords(self):
        page = checklist.render_file('phase-3/x.md', self.SCENARIO)
        self.assertIn(
            '<li><strong class="kw">Étant donné</strong> l&#x27;onglet joueur 1 en zone 7, '
            '<code>Zones acquises = 0</code></li>',
            page,
        )
        self.assertIn('<li><strong class="kw">quand</strong> j&#x27;appuie huit fois sur <code>→</code></li>', page)
        self.assertIn('<li><strong class="kw">Et</strong> <code>Handovers = 0</code></li>', page)
        self.assertIn('<li><strong class="kw">Mais</strong> aucun handover</li>', page)
        self.assertEqual(checklist.render_step('Etant donné x'), '<li><strong class="kw">Etant donné</strong> x</li>')
        # Un mot-clé collé au mot suivant n'en est pas un.
        self.assertEqual(checklist.render_step('Ensuite x'), '<li>Ensuite x</li>')

    def test_step_without_keyword(self):
        page = checklist.render_file('phase-3/x.md', self.SCENARIO)
        self.assertIn('<li>observation libre</li>', page)

    def test_steps_close_on_blank_line_or_heading(self):
        page = checklist.render_file('phase-3/x.md', self.SCENARIO)
        self.assertIn('<li><strong class="kw">Mais</strong> aucun handover</li></ul><div class="gap"></div>', page)
        page = checklist.render_file('phase-3/x.md', '- [ ] **A**\n  - Alors b\n### Suite\n')
        self.assertIn('<li><strong class="kw">Alors</strong> b</li></ul><h3>Suite</h3>', page)
        page = checklist.render_file('phase-3/x.md', '- [ ] **A**\n\t- Alors b')
        self.assertIn('<li><strong class="kw">Alors</strong> b</li></ul><form', page)

    def test_indented_subbox_stays_box(self):
        text = '- [ ] **A**\n  - Alors b\n  - [x] sous-case\n  - Et c\n'
        page = checklist.render_file('phase-3/x.md', text)
        self.assertIn(
            '<li><strong class="kw">Alors</strong> b</li></ul>'
            '<label class="scenario" style="margin-left:1.2em"><input type="checkbox" data-line="2" checked> '
            'sous-case</label><ul class="steps" style="margin-left:3.2em">'
            '<li><strong class="kw">Et</strong> c</li></ul>',
            page,
        )
        self.assertEqual(checklist.count_boxes(text), (1, 2))
        self.assertEqual(checklist.count_boxes(self.SCENARIO), (0, 2))

    def test_step_without_box_stays_dim(self):
        page = checklist.render_file('phase-3/x.md', 'Intro\n  - Alors orphelin\n\n  - Et seul\n')
        self.assertIn('<p class="dim">  - Alors orphelin</p>', page)
        self.assertIn('<p class="dim">  - Et seul</p>', page)
        self.assertNotIn('class="steps"', page)


class FilesTest(unittest.TestCase):
    def test_find_and_resolve(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp).resolve()
            (root / 'set-xxx').mkdir()
            (root / 'A.md').write_text('- [ ] a\n')
            (root / 'set-xxx' / 'VALIDATION.md').write_text('- [x] a\n- [ ] b\n')
            (root / 'set-xxx' / 'B.md').write_text('rien\n```\n- [ ] code\n```\n')
            (root / 'set-xxx' / 'C.txt').write_text('- [ ] a\n')
            self.assertEqual(
                checklist.find_checkbox_files(root),
                [('set-xxx/VALIDATION.md', 1, 2), ('A.md', 0, 1)],
            )
            self.assertEqual(checklist.resolve_path(root, 'set-xxx/B.md'), root / 'set-xxx' / 'B.md')
            for bad in ('../x.md', 'set-xxx/C.txt', '', '/etc/passwd.md'):
                with self.assertRaises(checklist.BadPath):
                    checklist.resolve_path(root, bad)


class SectionsTest(unittest.TestCase):
    def test_level_two_only_and_counts(self):
        text = (
            '# Titre\n- [x] avant\n'
            '## 1. Référentiels (3.1)\n- [x] a\n### Sous-titre\n- [ ] b\n'
            '## Écarts constatés\n- 2026 : note\n'
        )
        sections = checklist.parse_sections(text)
        self.assertEqual([(s.line, s.level, s.title) for s in sections],
                         [(2, 2, '1. Référentiels (3.1)'), (6, 2, 'Écarts constatés')])
        self.assertEqual([(s.done, s.total) for s in sections], [(1, 2), (0, 0)])
        self.assertEqual(sections[0].anchor, 's-1-referentiels-3-1')
        self.assertEqual(sections[1].anchor, 's-ecarts-constates')

    def test_boxes_before_first_heading_belong_to_none(self):
        sections = checklist.parse_sections('- [ ] a\n- [x] b\n## S\n- [ ] c\n')
        self.assertEqual([(s.done, s.total) for s in sections], [(0, 1)])

    def test_code_fence_ignored(self):
        text = '## A\n```\n## pas un titre\n- [ ] pas une case\n```\n- [ ] c\n'
        sections = checklist.parse_sections(text)
        self.assertEqual([(s.title, s.total) for s in sections], [('A', 1)])

    def test_anchor_dedup_and_empty_slug(self):
        sections = checklist.parse_sections('## Même\n## Meme\n## même\n## ???\n')
        self.assertEqual([s.anchor for s in sections], ['s-meme', 's-meme-2', 's-meme-3', 's-section'])

    def test_is_generated(self):
        self.assertTrue(checklist.is_generated('# T\n\n[a](b) · Généré par `tasks_index.py` le 25/10/2026\n- [x] a\n'))
        self.assertFalse(checklist.is_generated('# T\n- [ ] a\n'))
        self.assertFalse(checklist.is_generated('1\n2\n3\n4\n5\nGénéré par `tasks_index.py`\n'))

    def test_repository_index_is_excluded(self):
        index = Path(__file__).resolve().parent.parent.parent / 'docs' / 'tasks' / 'INDEX.md'
        self.assertTrue(checklist.is_generated(index.read_text(encoding='utf-8')))

    def test_group_files(self):
        files = [('phase-3/VALIDATION.md', 1, 2), ('set-xxx/VALIDATION.md', 0, 1), ('set-xxx/x/scenario.md', 0, 3)]
        self.assertEqual(checklist.group_files(files),
                         (files[:2], [('set-xxx/x/scenario.md', 0, 3)]))


class MenuTest(unittest.TestCase):
    VALIDATION = '# Validation manuelle — phase 3\n\n## 1. Référentiels\n- [x] a\n- [ ] b\n## Écarts constatés\n'

    def test_render_index(self):
        files = [('phase-3/VALIDATION.md', 1, 2), ('phase-3/s/scenario.md', 0, 1)]
        page = checklist.render_index(files, {'phase-3/VALIDATION.md': self.VALIDATION})
        self.assertIn('Validation manuelle', page)
        self.assertIn('Fiches de validation', page)
        self.assertIn('<span class="ms">phase-3</span>', page)
        self.assertIn('Validation manuelle — phase 3', page)
        self.assertIn('href="/file?path=phase-3/VALIDATION.md#s-1-referentiels"', page)
        self.assertNotIn('s-ecarts-constates', page)
        self.assertIn('<details><summary>Autres fiches à cases (1)</summary>', page)
        self.assertIn('phase-3/s/scenario.md', page)

    def test_render_index_without_generated_file(self):
        with tempfile.TemporaryDirectory() as tmp:
            root = Path(tmp).resolve()
            (root / 'phase-3').mkdir()
            (root / 'phase-3' / 'VALIDATION.md').write_text(self.VALIDATION)
            (root / 'phase-3' / 'INDEX.md').write_text('# Suivi\n\nGénéré par `tasks_index.py` le 25/10/2026\n- [x] t\n')
            files = checklist.find_checkbox_files(root)
            self.assertEqual(files, [('phase-3/VALIDATION.md', 1, 2)])
            page = checklist.render_index(files, {'phase-3/VALIDATION.md': self.VALIDATION})
            self.assertNotIn('INDEX.md', page)
            page = checklist.index_page(root)
            self.assertIn('href="/file?path=phase-3/VALIDATION.md#s-1-referentiels"', page)
            self.assertNotIn('INDEX.md', page)
            self.assertEqual(checklist.validation_entries(root, files),
                             [('phase-3/VALIDATION.md', 'Validation manuelle — phase 3', 1, 2)])

    def test_render_file_select_and_anchors(self):
        validations = [('set-xxx/VALIDATION.md', 'Validation set-xxx', 0, 3), ('phase-3/VALIDATION.md', 'Validation phase 3', 1, 2)]
        page = checklist.render_file('phase-3/VALIDATION.md', self.VALIDATION, validations)
        self.assertIn('<select id="jump"', page)
        self.assertIn('<option value="/file?path=phase-3/VALIDATION.md" selected>phase-3 — Validation phase 3 — 1/2</option>', page)
        self.assertIn('<option value="/file?path=set-xxx/VALIDATION.md">set-xxx — Validation set-xxx — 0/3</option>', page)
        self.assertIn('<option value="/">Autres fiches…</option>', page)
        self.assertIn('<h2 id="s-1-referentiels">1. Référentiels</h2>', page)
        self.assertIn('<h2 id="s-ecarts-constates">', page)
        self.assertIn('<a href="#s-1-referentiels">', page)
        self.assertNotIn('href="#s-ecarts-constates"', page)
        self.assertIn('data-section="s-1-referentiels"', page)
        self.assertIn('id="count">1/2<', page)
        self.assertNotIn('← fiches', page)

    def test_render_file_other_file_selected(self):
        validations = [('phase-3/VALIDATION.md', 'Validation phase 3', 1, 2)]
        page = checklist.render_file('phase-3/s/scenario.md', '- [ ] a\n', validations)
        self.assertIn('<option value="/file?path=phase-3/s/scenario.md" selected>phase-3/s/scenario.md</option>', page)
        self.assertIn('<option value="/file?path=phase-3/VALIDATION.md">phase-3', page)


if __name__ == '__main__':
    unittest.main()
