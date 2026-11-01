#!/usr/bin/env python3
"""Régénère `docs/tasks/INDEX.md` — jamais tenu à la main (la stance de
`tools/docs/adr_index.py` et de `tools/docs/measures_index.py`).

Balaie `docs/tasks/task-*.md` (les tasks d'avant la forme, à plat) et
`docs/tasks/{chantier}/E{n}-{slug}/task-*.md` (une task à en-tête vit dans le
dossier de son étape, ADR 0161), et n'en lit que deux lignes : le titre (ligne 1)
et l'EN-TÊTE d'une ligne (ligne 3), par regex et rien d'autre —

    **Étape :** phase-3/E1 · **Statut :** cadrée · **Dépend de :** task-236 · **Vague :** V2

puis les `docs/tasks/{chantier}/E{n}-{slug}/README.md`, dont il lit le titre,
les `##` (le gabarit de `.claude/DECOUPAGE.md`, dans l'ordre) et la première
ligne de `## Objectif`. Il écrit une table par chantier, une section par
étape avec une case par task, et COMPTE les tasks sans en-tête sans les
lister — celles d'avant la forme (ADR 0160, ⚖️ n°2) : le chiffre dit si
quelqu'un en rétro-tague.

La génération ÉCHOUE (code 2, message sur stderr) quand :

- une ligne 3 commence par `**Étape :**` sans respecter la forme ;
- un en-tête nomme une étape qui n'a pas de README ;
- une task à en-tête est restée à plat sous `docs/tasks/` (ADR 0161) ;
- le dossier d'une task et son en-tête nomment deux étapes différentes ;
- une task sans en-tête est posée dans un dossier d'étape ;
- deux fichiers portent le même numéro de task (règle 7) ;
- un README s'écarte du gabarit ;
- une dépendance nomme une task qui n'existe pas ;
- une dépendance va vers l'arrière (règle 2) : une task de `E1` qui dépend
  d'une task de `E2` du même chantier — le message nomme les deux tasks.

Usage: tools/docs/tasks_index.py [--check] [--root docs/tasks]
`--check` n'écrit rien et rend 1 si `INDEX.md` diffère de ce qu'il générerait
(la stance de `make rules-check`). Task-235 ; les dossiers d'étape, task-238.
"""
import argparse
import os
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent.parent
TASKS_DIR = ROOT / "docs" / "tasks"
INDEX_NAME = "INDEX.md"

HEADER_PREFIX = "**Étape :**"
HEADER_RE = re.compile(
    r"^\*\*Étape :\*\* (?P<chantier>[a-z0-9][a-z0-9-]*)/E(?P<etape>\d+)"
    r" · \*\*Statut :\*\* (?P<statut>cadrée|en cours|livrée|abandonnée — (?P<raison>\S.*?))"
    r" · \*\*Dépend de :\*\* (?P<deps>—|task-\d+(?:, task-\d+)*)"
    r" · \*\*Vague :\*\* (?P<vague>V[0-5])$"
)
TITLE_RE = re.compile(r"^#\s*Task\s+\d+\s*—\s*(?P<title>.+?)\s*$")
TASK_FILE_RE = re.compile(r"^task-(?P<num>\d+)-.*\.md$")
STEP_DIR_RE = re.compile(r"^E(?P<n>\d+)-[a-z0-9-]+$")
README_SECTIONS = [
    "Objectif",
    "Critère de sortie",
    "Tasks",
    "Vagues",
    "⚖️ à trancher au cadrage de l'étape",
    "Hors périmètre",
]


class IndexError_(Exception):
    """Une donnée que la génération refuse : le message dit laquelle et où."""


def parse_task(path, label=None):
    """(numéro, titre, en-tête ou None) ; lève sur un en-tête malformé."""
    label = label or path.name
    num = int(TASK_FILE_RE.match(path.name).group("num"))
    lines = path.read_text(encoding="utf-8").split("\n")
    tm = TITLE_RE.match(lines[0]) if lines else None
    title = tm.group("title") if tm else path.stem
    line3 = lines[2] if len(lines) > 2 else ""
    if not line3.startswith(HEADER_PREFIX):
        return num, title, None
    hm = HEADER_RE.match(line3)
    if not hm:
        raise IndexError_(f"{label} : en-tête malformé ligne 3 — la forme est dans .claude/DECOUPAGE.md#en-tete")
    statut = hm.group("statut")
    header = {
        "chantier": hm.group("chantier"),
        "etape": int(hm.group("etape")),
        "statut": "abandonnée" if statut.startswith("abandonnée") else statut,
        "raison": hm.group("raison"),
        "deps": [] if hm.group("deps") == "—" else [int(d[5:]) for d in hm.group("deps").split(", ")],
        "vague": hm.group("vague"),
    }
    return num, title, header


def headings(text, level):
    """Les titres de niveau `level` hors blocs de code, dans l'ordre."""
    out, fence = [], False
    for line in text.split("\n"):
        if line.lstrip().startswith("```"):
            fence = not fence
            continue
        m = re.match(r"^(#+)\s+(.*?)\s*$", line)
        if not fence and m and len(m.group(1)) == level:
            out.append(m.group(2))
    return out


def parse_readme(path):
    """(titre, objectif sur une ligne) ; lève si le README s'écarte du gabarit."""
    text = path.read_text(encoding="utf-8")
    found = headings(text, 2)
    if found != README_SECTIONS:
        raise IndexError_(f"{path} : les ## ne suivent pas le gabarit ({' / '.join(README_SECTIONS)})")
    titles = headings(text, 1)
    lines = text.split("\n")
    start = lines.index("## Objectif") + 1
    objectif = next((ln for ln in lines[start:] if ln.strip()), "")
    objectif = re.sub(r"^>\s?", "", objectif).replace("|", "\\|")
    return (titles[0] if titles else path.parent.name), objectif


def collect(tasks_dir):
    """Lit tasks et README ; rend (étapes, tasks, sans_entete) ou lève."""
    tasks_dir = Path(tasks_dir)
    steps = {}
    for readme in sorted(tasks_dir.glob("*/E*/README.md")):
        sm = STEP_DIR_RE.match(readme.parent.name)
        if not sm:
            continue
        key = (readme.parent.parent.name, int(sm.group("n")))
        title, objectif = parse_readme(readme)
        steps[key] = {"title": title, "objectif": objectif,
                      "readme": readme.relative_to(tasks_dir).as_posix(), "tasks": []}
    tasks, without = {}, 0
    for path in task_files(tasks_dir):
        rel = path.relative_to(tasks_dir).as_posix()
        num, title, header = parse_task(path, rel)
        check_location(rel, path, header)
        if num in tasks:
            raise IndexError_(f"règle 7 — task-{num} est portée par deux fichiers : {tasks[num]['file']} et {rel}")
        tasks[num] = {"num": num, "title": title, "file": rel, "header": header}
        if header is None:
            without += 1
    for task in tasks.values():
        h = task["header"]
        if h is None:
            continue
        key = (h["chantier"], h["etape"])
        if key not in steps:
            raise IndexError_(f"{task['file']} : l'étape {h['chantier']}/E{h['etape']} n'a pas de README.md")
        steps[key]["tasks"].append(task)
        check_deps(task, tasks)
    return steps, without


def task_files(tasks_dir):
    """Les tasks à plat, puis celles des dossiers d'étape (`{chantier}/E{n}-{slug}/`)."""
    found = list(tasks_dir.glob("task-*.md"))
    found += [p for p in tasks_dir.glob("*/E*/task-*.md") if STEP_DIR_RE.match(p.parent.name)]
    return sorted((p for p in found if p.is_file() and TASK_FILE_RE.match(p.name)),
                  key=lambda p: p.relative_to(tasks_dir).as_posix())


def check_location(rel, path, header):
    """ADR 0161 : le dossier d'une task et son en-tête disent la même étape — ou aucune."""
    folder = None
    if "/" in rel:
        folder = f"{path.parent.parent.name}/E{int(STEP_DIR_RE.match(path.parent.name).group('n'))}"
    named = f"{header['chantier']}/E{header['etape']}" if header else None
    if named == folder:
        return
    if folder is None:
        raise IndexError_(f"{rel} : l'en-tête nomme l'étape {named}, mais la task est à plat (aucune étape) — "
                          f"sa place est le dossier de {named} (ADR 0161)")
    if named is None:
        raise IndexError_(f"{rel} : posée dans le dossier de l'étape {folder}, mais sans en-tête (aucune étape) — "
                          "une task d'étape porte un en-tête (.claude/DECOUPAGE.md#en-tete)")
    raise IndexError_(f"{rel} : le dossier dit l'étape {folder}, l'en-tête dit {named} (ADR 0161)")


def check_deps(task, tasks):
    """Règle 2 : une dépendance existe, et ne va jamais vers une étape ultérieure du même chantier."""
    h = task["header"]
    for dep in h["deps"]:
        if dep not in tasks:
            raise IndexError_(f"task-{task['num']} dépend de task-{dep}, qui n'existe pas")
        dh = tasks[dep]["header"]
        if dh and dh["chantier"] == h["chantier"] and dh["etape"] > h["etape"]:
            raise IndexError_(
                f"règle 2 — dépendance vers l'arrière : task-{task['num']} ({h['chantier']}/E{h['etape']}) "
                f"dépend de task-{dep} ({dh['chantier']}/E{dh['etape']})"
            )


def task_line(task):
    h = task["header"]
    link = f"[task-{task['num']}]({task['file']}) — {task['title']}"
    if h["statut"] == "livrée":
        return f"- [x] {link} · {h['vague']}"
    if h["statut"] == "abandonnée":
        return f"- [x] ~~{link}~~ · {h['vague']} — abandonnée : {h['raison']}"
    suffix = " *(en cours)*" if h["statut"] == "en cours" else ""
    return f"- [ ] {link} · {h['vague']}{suffix}"


def render(steps, without):
    lines = [
        "# Index des tasks — par chantier et par étape",
        "",
        "Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans "
        "`make docs-check`. La forme est dans [`.claude/DECOUPAGE.md`](../../.claude/DECOUPAGE.md) : d'une task, seul "
        "son en-tête d'une ligne est lu.",
    ]
    for chantier in sorted({c for c, _ in steps}):
        keys = sorted(k for k in steps if k[0] == chantier)
        lines += ["", f"## {chantier}", "", "| Étape | Objectif | Tasks | README |", "|---|---|---|---|"]
        for key in keys:
            s = steps[key]
            done = sum(1 for t in s["tasks"] if t["header"]["statut"] == "livrée")
            lines.append(f"| E{key[1]} | {s['objectif']} | {done}/{len(s['tasks'])} | [README]({s['readme']}) |")
        for key in keys:
            s = steps[key]
            lines += ["", f"### {s['title']}", ""]
            items = sorted(s["tasks"], key=lambda t: t["num"])
            lines += [task_line(t) for t in items] or ["*Aucune task cadrée.*"]
    lines += ["", "---", "",
              f"**{without} tasks sans en-tête** — celles d'avant la forme, comptées sans être listées "
              "([ADR 0160](../adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), ⚖️ n°2)."]
    return "\n".join(lines) + "\n"


def build(tasks_dir):
    return render(*collect(tasks_dir))


def main(argv=None):
    parser = argparse.ArgumentParser(description="Régénère docs/tasks/INDEX.md.")
    parser.add_argument("--check", action="store_true", help="n'écrit rien ; 1 si INDEX.md diffère")
    parser.add_argument("--root", default=str(TASKS_DIR))
    args = parser.parse_args(argv)
    root = Path(args.root)
    try:
        text = build(root)
    except IndexError_ as error:
        print(f"tasks-index : {error}", file=sys.stderr)
        return 2
    target = root / INDEX_NAME
    if args.check:
        current = target.read_text(encoding="utf-8") if target.exists() else ""
        if current != text:
            print(f"tasks-check : {target} diffère de ce que tasks_index.py génère — lancer make tasks-index",
                  file=sys.stderr)
            return 1
        print("tasks-check : INDEX.md à jour")
        return 0
    target.write_text(text, encoding="utf-8")
    print(f"Écrit {os.path.relpath(target, ROOT)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
