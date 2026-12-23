#!/usr/bin/env python3
"""Interface locale pour cocher les cases des fiches markdown (fiches de validation).

**Provenance** : rapatrié le 2026-11-01 du projet Galactic Citizen (`document/tasks/checklist.py`, commit `782543f`),
déposé par Raulnet dans `.local/galactic_citizen/` et adapté ici pour le ⚖️ n°3 de la task-235 (ADR 0160) —
`--root docs/tasks` par défaut, l'index généré exclu, le menu bâti sur les fiches `{chantier}/VALIDATION.md`, et le
rejeu d'un bloc de mise en place (`make validation STEP=`) retiré, ce dépôt ne l'ayant pas.

L'IDE ne permet pas de cocher les cases `- [ ]` des fiches `VALIDATION.md` ; ce script
sert une page minimale dans le navigateur qui les coche et écrit le résultat directement
dans le fichier markdown (seule la ligne visée est réécrite, le reste reste identique
octet pour octet). Il permet aussi d'ajouter une ligne datée à la section
« ## Écarts constatés ».

La page d'accueil est un menu : une entrée par fiche `{chantier}/VALIDATION.md` (chantier,
titre, compteur) avec la liste de ses sections `##` qui portent des cases, chacune liée à son
ancre ; les autres fiches à cases (les tasks…) sont repliées en dessous. La page d'une
fiche porte un sélecteur pour passer d'une fiche de validation à l'autre et une ligne de
navigation entre ses sections. Les fichiers générés par `tasks_index.py` (`docs/tasks/INDEX.md`
et celui de chaque chantier, repérés par « Généré par `tasks_index.py` » dans leurs 5 premières
lignes) sont exclus : on ne les coche pas à la main.

Lancement, depuis la racine du dépôt, sur la machine (pas dans un conteneur, comme tools/docs/) :

    python3 tools/docs/checklist.py [--port 8765] [--root docs/tasks] [--open]
    make checklist            # équivalent, puis ouvrir http://127.0.0.1:8765/
    make checklist CHECKLIST_OPEN=1   # ouvre aussi le navigateur

`--open` ouvre la page d'accueil avec le module standard `webbrowser` une demi-seconde
après le démarrage ; par défaut rien ne s'ouvre.

Le serveur n'écoute que sur 127.0.0.1. Bibliothèque standard uniquement.

Choix de repérage : une case est une ligne `- [ ]` ou `- [x]` (x insensible à la casse,
indentation autorisée) suivie d'un blanc ou de la fin de ligne ; `- [lien](x)` n'en est
pas une. Les lignes situées dans un bloc de code ``` sont ignorées : ce sont des exemples,
pas des cases à cocher.
"""

from __future__ import annotations

import argparse
import datetime
import html
import json
import os
import re
import sys
import tempfile
import threading
import unicodedata
import webbrowser
from dataclasses import dataclass
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path
from urllib.parse import parse_qs, quote, urlparse

CHECKBOX_RE = re.compile(r'^(?P<indent>[ \t]*)- \[(?P<mark>[ xX])\](?P<rest>(?:[ \t].*)?)$')
# Pas d'un scénario Gherkin : ligne de liste indentée (deux espaces ou une tabulation) sous une case.
STEP_RE = re.compile(r'^(?: {2,}|\t)[ \t]*- (?P<text>.*\S.*)$')
# Mot-clé Gherkin français en tête de pas, suivi d'un espace.
STEP_KEYWORD_RE = re.compile(r'^(?P<kw>Étant donné|Etant donné|Quand|Alors|Et|Mais) ', re.IGNORECASE)
FENCE_RE = re.compile(r'^[ \t]*```')
HEADING_RE = re.compile(r'^(?P<hashes>#{1,4})[ \t]+(?P<title>.*?)[ \t]*#*[ \t]*$')
NOTES_HEADING = '## Écarts constatés'
GENERATED_MARK = 'Généré par `tasks_index.py`'
VALIDATION_NAME = 'VALIDATION.md'


@dataclass(frozen=True)
class Checkbox:
    """Une case repérée : numéro de ligne (base 0), état, indentation et texte."""

    line: int
    checked: bool
    indent: str
    text: str


@dataclass(frozen=True)
class Section:
    """Une section `##` : ligne du titre (base 0), niveau, titre, ancre et cases qu'elle contient."""

    line: int
    level: int
    title: str
    anchor: str
    done: int
    total: int


# —— Logique pure ———————————————————————————————————————————————————————

def split_lines(text: str) -> list[str]:
    """Découpe sur '\\n' en conservant les fins de ligne ('\\n' ou '\\r\\n').

    Contrairement à str.splitlines, ne coupe que sur '\\n' : la jointure redonne le texte exact.
    """
    return [piece for piece in re.split(r'(?<=\n)', text) if piece != '']


def _strip_eol(line: str) -> str:
    return line.rstrip('\r\n')


def parse_lines(text: str) -> list[Checkbox]:
    """Repère les cases du texte, hors blocs de code ```."""
    boxes: list[Checkbox] = []
    in_fence = False
    for number, raw in enumerate(split_lines(text)):
        line = _strip_eol(raw)
        if FENCE_RE.match(line):
            in_fence = not in_fence
            continue
        if in_fence:
            continue
        match = CHECKBOX_RE.match(line)
        if match:
            boxes.append(Checkbox(
                line=number,
                checked=match.group('mark') in 'xX',
                indent=match.group('indent'),
                text=match.group('rest').strip(),
            ))
    return boxes


def count_boxes(text: str) -> tuple[int, int]:
    """Renvoie (cochées, total)."""
    boxes = parse_lines(text)
    return sum(1 for box in boxes if box.checked), len(boxes)


def slugify(title: str) -> str:
    """Slug ASCII : minuscules, chiffres et tirets, préfixé par `s-` (commence par une lettre)."""
    ascii_title = unicodedata.normalize('NFKD', title).encode('ascii', 'ignore').decode('ascii')
    slug = re.sub(r'[^a-z0-9]+', '-', ascii_title.lower()).strip('-')
    return 's-' + (slug or 'section')


def parse_sections(text: str) -> list[Section]:
    """Une Section par titre `##` (niveau 2 seulement) hors blocs ```.

    `done`/`total` comptent les cases entre ce titre et le `##` suivant ; les cases situées
    avant le premier `##` n'appartiennent à aucune section. Les ancres en collision reçoivent
    un suffixe `-2`, `-3`…
    """
    heads: list[tuple[int, str]] = []
    in_fence = False
    for number, raw in enumerate(split_lines(text)):
        line = _strip_eol(raw)
        if FENCE_RE.match(line):
            in_fence = not in_fence
            continue
        if in_fence:
            continue
        heading = HEADING_RE.match(line)
        if heading and len(heading.group('hashes')) == 2:
            heads.append((number, heading.group('title')))
    boxes = parse_lines(text)
    sections: list[Section] = []
    used: set[str] = set()
    for index, (number, title) in enumerate(heads):
        end = heads[index + 1][0] if index + 1 < len(heads) else float('inf')
        inside = [box for box in boxes if number < box.line < end]
        base = slugify(title)
        anchor = base
        suffix = 2
        while anchor in used:
            anchor = f'{base}-{suffix}'
            suffix += 1
        used.add(anchor)
        sections.append(Section(
            line=number,
            level=2,
            title=title,
            anchor=anchor,
            done=sum(1 for box in inside if box.checked),
            total=len(inside),
        ))
    return sections


def first_title(text: str) -> str:
    """Titre H1 du fichier (première ligne `# …` hors blocs de code), sans le `# ` ; '' sinon."""
    in_fence = False
    for raw in split_lines(text):
        line = _strip_eol(raw)
        if FENCE_RE.match(line):
            in_fence = not in_fence
            continue
        if in_fence:
            continue
        heading = HEADING_RE.match(line)
        if heading and len(heading.group('hashes')) == 1:
            return heading.group('title')
    return ''


def is_generated(text: str) -> bool:
    """Vrai si l'une des 5 premières lignes contient « Généré par `tasks_index.py` »."""
    return any(GENERATED_MARK in line for line in text.splitlines()[:5])


def is_validation(relative_path: str) -> bool:
    return Path(relative_path).name == VALIDATION_NAME


def group_files(files: list[tuple[str, int, int]]) -> tuple[list[tuple[str, int, int]], list[tuple[str, int, int]]]:
    """Sépare (fiches VALIDATION.md, autres fiches), ordre d'entrée conservé."""
    return (
        [item for item in files if is_validation(item[0])],
        [item for item in files if not is_validation(item[0])],
    )


def chantier_of(relative_path: str) -> str:
    """Chantier d'une fiche : premier dossier du chemin (`phase-3/VALIDATION.md` → `phase-3`)."""
    parts = Path(relative_path).parts
    return parts[0] if len(parts) > 1 else relative_path


class NotACheckbox(ValueError):
    """La ligne demandée n'est pas une case."""


def toggle_line(text: str, line: int, checked: bool) -> str:
    """Coche ou décoche la case de la ligne `line` ; seule cette ligne change."""
    if line not in {box.line for box in parse_lines(text)}:
        raise NotACheckbox(f'la ligne {line} n\'est pas une case')
    lines = split_lines(text)
    raw = lines[line]
    body = _strip_eol(raw)
    eol = raw[len(body):]
    start = body.index('[')
    lines[line] = body[:start + 1] + ('x' if checked else ' ') + body[start + 2:] + eol
    return ''.join(lines)


def _detect_eol(text: str) -> str:
    return '\r\n' if '\r\n' in text else '\n'


def append_note(text: str, note: str, today: datetime.date) -> str:
    """Ajoute `- AAAA-MM-JJ : note` à la fin de la section « Écarts constatés ».

    Les lignes vides de fin de section sont retirées, la ligne est ajoutée, puis une ligne
    vide la sépare du titre suivant. Sans section, la ligne est ajoutée en fin de fichier.
    Les retours à la ligne du texte sont remplacés par des espaces (une note = une ligne).
    """
    note = ' '.join(note.split())
    if not note:
        raise ValueError('note vide')
    eol = _detect_eol(text)
    entry = f'- {today.isoformat()} : {note}{eol}'
    lines = split_lines(text)

    section = None
    end = len(lines)
    in_fence = False
    for number, raw in enumerate(lines):
        line = _strip_eol(raw)
        if FENCE_RE.match(line):
            in_fence = not in_fence
            continue
        if in_fence:
            continue
        if section is None:
            if line.rstrip() == NOTES_HEADING:
                section = number
        elif re.match(r'^#{1,2}[ \t]', line):
            end = number
            break

    if section is None:
        if text and not text.endswith('\n'):
            text += eol
        return text + entry

    head = lines[:section + 1]
    body = lines[section + 1:end]
    tail = lines[end:]
    while body and body[-1].strip() == '':
        body.pop()
    if not head[-1].endswith('\n'):
        head[-1] += eol
    if not body:
        body = [eol]
    elif not body[-1].endswith('\n'):
        body[-1] += eol
    body.append(entry)
    if tail:
        body.append(eol)
    return ''.join(head + body + tail)


def render_inline(text: str) -> str:
    """Échappe le HTML puis rend `code`, **gras** et [texte](lien) → texte.

    Les segments de code sont mis de côté avant le gras et les liens : un gras qui
    enjambe un `code` (`**voir `SHIP`**`) est ainsi rendu d'un seul tenant.
    """
    parts = html.escape(text, quote=True).split('`')
    codes: list[str] = []
    pieces = []
    for index, part in enumerate(parts):
        # Les segments impairs sont entre backticks ; un backtick non fermé reste tel quel.
        if index % 2 == 1 and index < len(parts) - 1:
            codes.append(f'<code>{part}</code>')
            pieces.append(f'\x00{len(codes) - 1}\x00')
            continue
        if index % 2 == 1:
            part = '`' + part
        pieces.append(part)
    joined = ''.join(pieces)
    joined = re.sub(r'\[([^\]]+)\]\([^)]*\)', r'\1', joined)
    joined = re.sub(r'\*\*(.+?)\*\*', r'<strong>\1</strong>', joined)
    return re.sub(r'\x00(\d+)\x00', lambda m: codes[int(m.group(1))], joined)



def render_step(text: str) -> str:
    """Rend un pas de scénario en `<li>`, le mot-clé Gherkin initial dans `<strong class="kw">`."""
    keyword = STEP_KEYWORD_RE.match(text)
    if keyword is None:
        return f'<li>{render_inline(text)}</li>'
    rest = text[keyword.end():]
    return f'<li><strong class="kw">{html.escape(keyword.group("kw"))}</strong> {render_inline(rest)}</li>'


PAGE_STYLE = """
:root { color-scheme: light dark; --fg: #1d1d1f; --bg: #fdfdfc; --dim: #6b6b70; --line: #ddd; --code: #f0f0ee; --accent: #2a6fdb; }
@media (prefers-color-scheme: dark) { :root { --fg: #e6e6e6; --bg: #1b1b1d; --dim: #8e8e94; --line: #333; --code: #2a2a2e; --accent: #7aa7ff; } }
body { font-family: system-ui, sans-serif; color: var(--fg); background: var(--bg); max-width: 52rem; margin: 2rem auto; padding: 0 1rem; line-height: 1.5; }
a { color: var(--accent); }
code, pre { font-family: inherit; background: var(--code); border-radius: 3px; }
code { padding: 0 .25em; }
pre { padding: .6em .8em; overflow-x: auto; white-space: pre-wrap; color: var(--dim); }
.dim { color: var(--dim); margin: .1em 0; }
.gap { height: .6em; }
label { display: block; padding: .3em 0; cursor: pointer; }
label input { margin-right: .5em; }
label.scenario { margin-top: .5em; padding-bottom: 0; }
ul.steps { list-style: none; padding: 0; margin-top: 0; margin-bottom: .4em; line-height: 1.35; }
ul.steps li { padding: .05em 0; }
strong.kw { color: var(--accent); font-weight: 600; display: inline-block; min-width: 6.5em; }
.top { border-bottom: 1px solid var(--line); padding-bottom: .5em; margin-bottom: 1em; }
.count { font-weight: bold; }
.error { color: #d33; }
ul.files { list-style: none; padding: 0; }
ul.files li { padding: .2em 0; }
form.note { border-top: 1px solid var(--line); margin-top: 1.5em; padding-top: 1em; display: flex; gap: .5em; }
form.note input[type=text] { flex: 1; font: inherit; padding: .3em; }
.top select { font: inherit; max-width: 100%; }
nav.sections { display: flex; flex-wrap: wrap; gap: .3em 1em; margin: -.5em 0 1em; font-size: .92em; }
nav.sections a { text-decoration: none; }
ul.menu { list-style: none; padding: 0; }
ul.menu > li { border: 1px solid var(--line); border-radius: 6px; margin: .8em 0; padding: .6em .9em; }
a.entry { display: flex; gap: .8em; align-items: baseline; font-size: 1.15em; text-decoration: none; }
a.entry .ms { font-weight: bold; min-width: 4.5em; }
a.entry .title { flex: 1; color: var(--fg); }
ul.sections { list-style: none; padding: 0 0 0 5.3em; margin: .3em 0 0; }
ul.sections li { display: flex; justify-content: space-between; gap: 1em; padding: .1em 0; }
.complete { color: #2a9d4b; }
details { margin-top: 1.5em; }
summary { cursor: pointer; font-weight: bold; }
"""

PAGE_SCRIPT = """
const path = document.body.dataset.path;
const counter = document.getElementById('count');
const error = document.getElementById('error');
async function post(url, payload) {
  const response = await fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(payload)});
  const data = await response.json().catch(() => ({}));
  if (!response.ok) { throw new Error(data.error || ('HTTP ' + response.status)); }
  return data;
}
const jump = document.getElementById('jump');
if (jump) { jump.addEventListener('change', () => { location.href = jump.value; }); }
function recountSection(anchor) {
  if (!anchor) { return; }
  const boxes = document.querySelectorAll('input[type=checkbox][data-section="' + anchor + '"]');
  const done = Array.from(boxes).filter((b) => b.checked).length;
  document.querySelectorAll('[data-count-for="' + anchor + '"]').forEach((el) => {
    el.textContent = done + '/' + boxes.length;
  });
}
document.querySelectorAll('input[type=checkbox][data-line]').forEach((box) => {
  box.addEventListener('change', async () => {
    const wanted = box.checked;
    error.textContent = '';
    try {
      const data = await post('/toggle', {path, line: Number(box.dataset.line), checked: wanted});
      box.checked = data.checked;
      counter.textContent = data.done + '/' + data.total;
      recountSection(box.dataset.section);
    } catch (e) {
      box.checked = !wanted;
      error.textContent = 'Échec : ' + e.message;
    }
  });
});
document.getElementById('note-form').addEventListener('submit', async (event) => {
  event.preventDefault();
  const field = document.getElementById('note-text');
  error.textContent = '';
  try {
    await post('/note', {path, text: field.value});
    location.reload();
  } catch (e) {
    error.textContent = 'Échec : ' + e.message;
  }
});
"""


def _page(title: str, body: str, data_path: str = '', script: str = '') -> str:
    attr = f' data-path="{html.escape(data_path, quote=True)}"' if data_path else ''
    script_tag = f'<script>{script}</script>' if script else ''
    return (
        '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
        f'<title>{html.escape(title)}</title><style>{PAGE_STYLE}</style></head>'
        f'<body{attr}>{body}{script_tag}</body></html>'
    )


def _file_url(relative_path: str, anchor: str = '') -> str:
    return f'/file?path={quote(relative_path)}' + (f'#{anchor}' if anchor else '')


def render_jump(relative_path: str, validations: list[tuple[str, str, int, int]]) -> str:
    """Sélecteur `#jump` : les fiches de validation, la fiche courante sélectionnée, puis « Autres fiches… »."""
    options = []
    if not any(rel == relative_path for rel, _, _, _ in validations):
        options.append(
            f'<option value="{html.escape(_file_url(relative_path), quote=True)}" selected>'
            f'{html.escape(relative_path)}</option>'
        )
    for rel, title, done, total in validations:
        selected = ' selected' if rel == relative_path else ''
        label = f'{chantier_of(rel)} — {title or rel} — {done}/{total}'
        options.append(
            f'<option value="{html.escape(_file_url(rel), quote=True)}"{selected}>{html.escape(label)}</option>'
        )
    options.append('<option value="/">Autres fiches…</option>')
    return f'<select id="jump" aria-label="Changer de fiche">{"".join(options)}</select>'


def render_file(
    relative_path: str,
    text: str,
    validations: list[tuple[str, str, int, int]] | None = None,
) -> str:
    """Rend un fichier markdown en page HTML avec ses cases cliquables.

    `validations` liste les fiches de validation (chemin relatif, titre H1, cochées, total)
    proposées dans le sélecteur de la barre du haut.
    """
    done, total = count_boxes(text)
    boxes = {box.line: box for box in parse_lines(text)}
    sections = parse_sections(text)
    anchors = {section.line: section.anchor for section in sections}
    box_section: dict[int, str] = {}
    for index, section in enumerate(sections):
        end = sections[index + 1].line if index + 1 < len(sections) else float('inf')
        for number in boxes:
            if section.line < number < end:
                box_section[number] = section.anchor
    parts = [
        f'<div class="top">{render_jump(relative_path, validations or [])} · '
        f'<strong>{html.escape(relative_path)}</strong> · '
        f'<span class="count" id="count">{done}/{total}</span> '
        '<span class="error" id="error"></span></div>'
    ]
    links = ''.join(
        f'<a href="#{section.anchor}">{render_inline(section.title)} '
        f'<span class="dim" data-count-for="{section.anchor}">{section.done}/{section.total}</span></a>'
        for section in sections if section.total
    )
    if links:
        parts.append(f'<nav class="sections">{links}</nav>')
    fence: list[str] | None = None
    lines = [_strip_eol(raw) for raw in split_lines(text)]

    def is_step(index: int) -> bool:
        # Un pas n'est jamais une case (les cases hors bloc de code sont dans `boxes`).
        return (
            0 <= index < len(lines)
            and index not in boxes
            and not CHECKBOX_RE.match(lines[index])
            and STEP_RE.match(lines[index]) is not None
        )

    in_steps = False
    for number, line in enumerate(lines):
        if in_steps:
            if is_step(number):
                parts.append(render_step(STEP_RE.match(line).group('text')))
                continue
            parts.append('</ul>')
            in_steps = False
        if FENCE_RE.match(line):
            if fence is None:
                fence = []
            else:
                parts.append(f'<pre>{html.escape(chr(10).join(fence))}</pre>')
                fence = None
            continue
        if fence is not None:
            fence.append(line)
            continue
        if number in boxes:
            box = boxes[number]
            depth = len(box.indent.expandtabs(4)) // 2
            checked = ' checked' if box.checked else ''
            if number in box_section:
                checked += f' data-section="{box_section[number]}"'
            has_steps = is_step(number + 1)
            css = ' class="scenario"' if has_steps else ''
            parts.append(
                f'<label{css} style="margin-left:{depth * 1.2:.1f}em">'
                f'<input type="checkbox" data-line="{number}"{checked}> '
                f'{render_inline(box.text)}</label>'
            )
            if has_steps:
                # Les pas s'alignent sous le texte de la case (après la case à cocher).
                parts.append(f'<ul class="steps" style="margin-left:{depth * 1.2 + 2:.1f}em">')
                in_steps = True
            continue
        heading = HEADING_RE.match(line)
        if heading:
            level = len(heading.group('hashes'))
            anchor = f' id="{anchors[number]}"' if number in anchors else ''
            parts.append(f'<h{level}{anchor}>{render_inline(heading.group("title"))}</h{level}>')
            continue
        if line.strip() == '':
            parts.append('<div class="gap"></div>')
            continue
        parts.append(f'<p class="dim">{render_inline(line)}</p>')
    if in_steps:
        parts.append('</ul>')
    if fence is not None:
        parts.append(f'<pre>{html.escape(chr(10).join(fence))}</pre>')
    parts.append(
        '<form class="note" id="note-form">'
        '<input type="text" id="note-text" placeholder="Ajouter un écart (onglet ou commande, attendu, observé)">'
        '<button type="submit">Ajouter un écart</button></form>'
    )
    return _page(relative_path, ''.join(parts), data_path=relative_path, script=PAGE_SCRIPT)


def find_checkbox_files(root: Path) -> list[tuple[str, int, int]]:
    """Liste (chemin relatif, cochées, total) des .md contenant au moins une case.

    Les VALIDATION.md viennent en tête, puis les autres ; tri par chemin dans chaque groupe.
    Le fichier généré par tasks_index.py (voir is_generated) est exclu.
    """
    found = []
    for path in root.rglob('*.md'):
        if not path.is_file():
            continue
        text = path.read_bytes().decode('utf-8', errors='replace')
        if is_generated(text):
            continue
        done, total = count_boxes(text)
        if total:
            found.append((path.relative_to(root).as_posix(), done, total))
    found.sort(key=lambda item: (Path(item[0]).name != 'VALIDATION.md', item[0]))
    return found


def _count_span(done: int, total: int, extra: str = '') -> str:
    css = 'dim complete' if total and done == total else 'dim'
    return f'<span class="{css}"{extra}>{done}/{total}</span>'


def render_index(files: list[tuple[str, int, int]], texts: dict[str, str] | None = None) -> str:
    """Menu : fiches de validation par chantier avec leurs sections, autres fiches repliées.

    `texts` donne le contenu de chaque fiche (chemin relatif → texte) pour le titre H1 et
    les sections ; une fiche absente de `texts` est listée sans sections.
    """
    texts = texts or {}
    validations, others = group_files(files)
    entries = []
    for rel, done, total in validations:
        text = texts.get(rel, '')
        title = first_title(text) or rel
        sections = ''.join(
            f'<li><a href="{html.escape(_file_url(rel, section.anchor), quote=True)}">'
            f'{render_inline(section.title)}</a>{_count_span(section.done, section.total)}</li>'
            for section in parse_sections(text) if section.total
        )
        entries.append(
            f'<li><a class="entry" href="{html.escape(_file_url(rel), quote=True)}">'
            f'<span class="ms">{html.escape(chantier_of(rel))}</span>'
            f'<span class="title">{render_inline(title)}</span>{_count_span(done, total)}</a>'
            + (f'<ul class="sections">{sections}</ul>' if sections else '')
            + '</li>'
        )
    others_items = ''.join(
        f'<li><a href="{html.escape(_file_url(rel), quote=True)}">{html.escape(rel)}</a> '
        f'{_count_span(done, total)}</li>'
        for rel, done, total in others
    )
    body = (
        '<div class="top"><strong>Validation manuelle</strong></div>'
        '<h2>Fiches de validation</h2>'
        + (f'<ul class="menu">{"".join(entries)}</ul>' if entries else '<p class="dim">Aucune fiche VALIDATION.md.</p>')
        + f'<details><summary>Autres fiches à cases ({len(others)})</summary>'
        f'<ul class="files">{others_items}</ul></details>'
    )
    return _page('Validation manuelle', body)


def index_page(root: Path) -> str:
    """Page d'accueil (menu) pour la racine `root`."""
    files = find_checkbox_files(root)
    texts = {rel: read_text(root / rel) for rel, _, _ in group_files(files)[0]}
    return render_index(files, texts)


def validation_entries(root: Path, files: list[tuple[str, int, int]]) -> list[tuple[str, str, int, int]]:
    """(chemin relatif, titre H1, cochées, total) des fiches de validation, pour le sélecteur."""
    entries = []
    for rel, done, total in group_files(files)[0]:
        entries.append((rel, first_title(read_text(root / rel)), done, total))
    return entries


# —— I/O ————————————————————————————————————————————————————————————————

class BadPath(ValueError):
    """Chemin hors racine ou sans extension .md."""


def resolve_path(root: Path, relative: str) -> Path:
    """Résout `relative` sous `root` ; refuse les sorties de racine et les non-.md."""
    if not relative:
        raise BadPath('path manquant')
    candidate = (root / relative).resolve()
    if not candidate.is_relative_to(root) or candidate.suffix != '.md':
        raise BadPath('path refusé')
    return candidate


def read_text(path: Path) -> str:
    return path.read_bytes().decode('utf-8')


def write_atomic(path: Path, text: str) -> None:
    """Écrit via un fichier temporaire du même dossier puis os.replace (droits conservés)."""
    mode = path.stat().st_mode & 0o777 if path.exists() else None
    fd, tmp = tempfile.mkstemp(dir=path.parent, prefix=f'.{path.name}.', suffix='.tmp')
    try:
        with os.fdopen(fd, 'wb') as handle:
            handle.write(text.encode('utf-8'))
        if mode is not None:
            os.chmod(tmp, mode)
        os.replace(tmp, path)
    except BaseException:
        if os.path.exists(tmp):
            os.unlink(tmp)
        raise


class Handler(BaseHTTPRequestHandler):
    root: Path = Path('.')

    def _send(self, status: int, body: str, content_type: str) -> None:
        data = body.encode('utf-8')
        self.send_response(status)
        self.send_header('Content-Type', f'{content_type}; charset=utf-8')
        self.send_header('Content-Length', str(len(data)))
        self.send_header('Cache-Control', 'no-store')
        self.end_headers()
        self.wfile.write(data)

    def _json(self, status: int, payload: dict) -> None:
        self._send(status, json.dumps(payload, ensure_ascii=False), 'application/json')

    def _error(self, status: int, message: str) -> None:
        self._json(status, {'error': message})

    def do_GET(self) -> None:  # noqa: N802 (nom imposé par http.server)
        url = urlparse(self.path)
        if url.path == '/':
            self._send(200, index_page(self.root), 'text/html')
            return
        if url.path == '/file':
            relative = parse_qs(url.query).get('path', [''])[0]
            try:
                path = resolve_path(self.root, relative)
            except BadPath as error:
                self._error(400, str(error))
                return
            if not path.is_file():
                self._error(404, 'fichier introuvable')
                return
            rel = path.relative_to(self.root).as_posix()
            validations = validation_entries(self.root, find_checkbox_files(self.root))
            self._send(200, render_file(rel, read_text(path), validations), 'text/html')
            return
        self._error(404, 'route inconnue')

    def do_POST(self) -> None:  # noqa: N802
        url = urlparse(self.path)
        if url.path not in ('/toggle', '/note'):
            self._error(404, 'route inconnue')
            return
        try:
            length = int(self.headers.get('Content-Length') or 0)
            payload = json.loads(self.rfile.read(length).decode('utf-8'))
            if not isinstance(payload, dict):
                raise ValueError
            path = resolve_path(self.root, str(payload.get('path', '')))
        except BadPath as error:
            self._error(400, str(error))
            return
        except (ValueError, UnicodeDecodeError):
            self._error(400, 'corps JSON invalide')
            return
        if not path.is_file():
            self._error(404, 'fichier introuvable')
            return
        text = read_text(path)

        if url.path == '/toggle':
            line = payload.get('line')
            checked = payload.get('checked')
            if not isinstance(line, int) or isinstance(line, bool) or not isinstance(checked, bool):
                self._error(400, 'line (entier) et checked (booléen) attendus')
                return
            try:
                updated = toggle_line(text, line, checked)
            except NotACheckbox as error:
                self._error(409, str(error))
                return
            if updated != text:
                write_atomic(path, updated)
            done, total = count_boxes(updated)
            self._json(200, {'checked': checked, 'done': done, 'total': total})
            return

        note = payload.get('text')
        if not isinstance(note, str) or not note.strip():
            self._error(400, 'texte vide')
            return
        write_atomic(path, append_note(text, note, datetime.date.today()))
        done, total = count_boxes(read_text(path))
        self._json(200, {'done': done, 'total': total})

    def log_message(self, format: str, *args) -> None:  # noqa: A002
        sys.stderr.write(f'{self.address_string()} {format % args}\n')


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description='Interface locale pour cocher les fiches markdown.')
    parser.add_argument('--port', type=int, default=8765)
    parser.add_argument('--root', default=str(Path(__file__).resolve().parent.parent.parent / 'docs' / 'tasks'))
    parser.add_argument('--open', action='store_true', help='ouvre la page d\'accueil dans le navigateur')
    args = parser.parse_args(argv)
    root = Path(args.root).resolve()
    if not root.is_dir():
        parser.error(f'racine introuvable : {root}')
    Handler.root = root
    server = HTTPServer(('127.0.0.1', args.port), Handler)
    print(f'Fiches de {root}', flush=True)
    url = f'http://127.0.0.1:{args.port}/'
    print(f'Ouvrir {url} (Ctrl-C pour arrêter)', flush=True)
    if args.open:
        # Laisse le serveur commencer à écouter avant d'ouvrir le navigateur.
        threading.Timer(0.5, webbrowser.open, args=(url,)).start()
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()
    return 0


if __name__ == '__main__':
    sys.exit(main())
