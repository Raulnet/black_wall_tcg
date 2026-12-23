#!/usr/bin/env python3
"""Régénère `docs/tasks/INDEX.md` et un `docs/tasks/{chantier}/INDEX.md` par
chantier (ADR 0899) — jamais tenus à la main (la stance de
`tools/docs/adr_index.py` et de `tools/docs/measures_index.py`).

Balaie `docs/tasks/task-*.md` (les tasks d'avant la forme, à plat) et les
dossiers d'étape `docs/tasks/{chantier}/E{n}-{slug}/` (une task à en-tête vit
dans le dossier de son étape, ADR 0161), où il lit DEUX formes de fichier :

- `task-NNN-{slug}.md`, numérotée dans tout le dépôt, titre `# Task NNN — …`,
  en-tête ligne 3 —

      **Étape :** phase-3/E0 · **Statut :** livrée · **Dépend de :** task-235 · **Vague :** V2

- `{vague}.{position}[.{insertion}…]-{slug}.md` (ADR 0167), numérotée dans son
  étape, titre `# 1.2 — …`, en-tête ligne 3 sans `Vague` (c'est le premier
  chiffre du numéro, 0 à 5) —

      **Étape :** phase-3/E1 · **Task :** 1.2 · **Statut :** cadrée · **Dépend de :** 1.1, E0/task-236

D'une task il ne lit que ces deux lignes, par regex et rien d'autre ; puis les
`docs/tasks/{chantier}/E{n}-{slug}/README.md`, dont il lit le titre, les `##`
(le gabarit de `.claude/DECOUPAGE.md`, dans l'ordre) et la première ligne de
`## Objectif`. Il écrit une table par chantier, une section par étape avec une
case par task — les numérotées par vague d'abord, triées comme des tuples
(`2.4` < `2.4.1` < `2.5`), les `task-NNN` ensuite — et COMPTE les tasks sans
en-tête sans les lister — celles d'avant la forme (ADR 0160, ⚖️ n°2).

L'index d'un chantier est la vue restreinte du général : la même table et les
mêmes sections, liens relatifs à son dossier, précédées d'un bilan par étape.
Un chantier est un dossier qui porte au moins une étape ; aucun n'est nommé ici.

Une dépendance s'écrit `task-NNN` sur l'ancienne forme ; sur la nouvelle,
`1.2` (même étape) ou `E0/0.3`, `E0/task-236` (une étape du même chantier).

La génération ÉCHOUE (code 2, message sur stderr) quand :

- une ligne 3 commence par `**Étape :**` sans respecter la forme de son fichier ;
- une task numérotée par vague n'a pas d'en-tête, ou sa vague est hors de 0-5,
  ou son numéro de fichier n'est pas celui de son champ `Task` ;
- un en-tête nomme une étape qui n'a pas de README ;
- une task à en-tête est restée à plat sous `docs/tasks/` (ADR 0161) ;
- le dossier d'une task et son en-tête nomment deux étapes différentes ;
- une task sans en-tête est posée dans un dossier d'étape ;
- deux fichiers portent le même numéro — `task-NNN` dans le dépôt, `1.2` dans
  une étape (règle 7) ;
- un README s'écarte du gabarit ;
- une dépendance nomme une task qui n'existe pas ;
- une dépendance va vers l'arrière (règle 2) : une étape ultérieure du même
  chantier, ou une vague ultérieure de la même étape — le message nomme les
  deux tasks.

Usage: tools/docs/tasks_index.py [--check] [--root docs/tasks]
`--check` n'écrit rien et rend 1 si l'un des index diffère de ce qu'il
générerait, manque, ou est posé dans un dossier qui n'est pas un chantier — le
message nomme chacun (la stance de `make rules-check`). Task-235 ; les dossiers d'étape, task-238 ;
la numérotation par vague, E1/0.1.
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
_STEP = r"^\*\*Étape :\*\* (?P<chantier>[a-z0-9][a-z0-9-]*)/E(?P<etape>\d+)"
_STATUT = r" · \*\*Statut :\*\* (?P<statut>cadrée|en cours|livrée|abandonnée — (?P<raison>\S.*?))"
_NUMBER = r"\d+(?:\.\d+)+"
_NEW_DEP = rf"(?:{_NUMBER}|E\d+/(?:{_NUMBER}|task-\d+))"
HEADER_RE = re.compile(
    _STEP + _STATUT
    + r" · \*\*Dépend de :\*\* (?P<deps>—|task-\d+(?:, task-\d+)*)"
    r" · \*\*Vague :\*\* (?P<vague>V[0-5])$"
)
NEW_HEADER_RE = re.compile(
    _STEP + rf" · \*\*Task :\*\* (?P<task>{_NUMBER})" + _STATUT
    + rf" · \*\*Dépend de :\*\* (?P<deps>—|{_NEW_DEP}(?:, {_NEW_DEP})*)$"
)
NEW_DEP_RE = re.compile(rf"^(?:E(?P<etape>\d+)/)?(?:task-(?P<old>\d+)|(?P<num>{_NUMBER}))$")
TITLE_RE = re.compile(r"^#\s*Task\s+\d+\s*—\s*(?P<title>.+?)\s*$")
NEW_TITLE_RE = re.compile(rf"^#\s*{_NUMBER}\s*—\s*(?P<title>.+?)\s*$")
TASK_FILE_RE = re.compile(r"^task-(?P<num>\d+)-.*\.md$")
NEW_FILE_RE = re.compile(rf"^(?P<num>{_NUMBER})-.+\.md$")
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
    """(numéro, titre, en-tête ou None) ; lève sur un en-tête malformé.

    Le numéro est un entier pour `task-NNN`, la chaîne `1.2` pour la forme par vague.
    """
    label = label or path.name
    lines = path.read_text(encoding="utf-8").split("\n")
    line3 = lines[2] if len(lines) > 2 else ""
    if NEW_FILE_RE.match(path.name):
        return parse_new_task(path, label, lines[0] if lines else "", line3)
    num = int(TASK_FILE_RE.match(path.name).group("num"))
    tm = TITLE_RE.match(lines[0]) if lines else None
    title = tm.group("title") if tm else path.stem
    if not line3.startswith(HEADER_PREFIX):
        return num, title, None
    hm = HEADER_RE.match(line3)
    if not hm:
        raise IndexError_(f"{label} : en-tête malformé ligne 3 — la forme est dans .claude/DECOUPAGE.md#en-tete")
    header = header_fields(hm)
    header["deps"] = [] if hm.group("deps") == "—" else [
        {"text": d, "etape": None, "old": int(d[5:]), "num": None, "global": True}
        for d in hm.group("deps").split(", ")]
    header["vague"] = hm.group("vague")
    return num, title, header


def parse_new_task(path, label, line1, line3):
    """La forme de l'ADR 0167 : `{vague}.{position}[.{insertion}…]-{slug}.md`, en-tête sans `Vague`."""
    num = NEW_FILE_RE.match(path.name).group("num")
    vague = int(num.split(".")[0])
    if vague > 5:
        raise IndexError_(f"{label} : vague {vague} hors de 0-5 — le premier chiffre du numéro est la vague "
                          "(ADR 0167)")
    tm = NEW_TITLE_RE.match(line1)
    title = tm.group("title") if tm else path.stem
    if not line3.startswith(HEADER_PREFIX):
        raise IndexError_(f"{label} : une task numérotée par vague porte son en-tête ligne 3 "
                          "(.claude/DECOUPAGE.md#en-tete)")
    hm = NEW_HEADER_RE.match(line3)
    if not hm:
        raise IndexError_(f"{label} : en-tête malformé ligne 3 — la forme est dans .claude/DECOUPAGE.md#en-tete")
    if hm.group("task") != num:
        raise IndexError_(f"{label} : le fichier porte le numéro {num}, "
                          f"l'en-tête dit **Task :** {hm.group('task')}")
    header = header_fields(hm)
    header["deps"] = [] if hm.group("deps") == "—" else [new_dep(d) for d in hm.group("deps").split(", ")]
    header["vague"] = f"V{vague}"
    return num, title, header


def header_fields(hm):
    statut = hm.group("statut")
    return {
        "chantier": hm.group("chantier"),
        "etape": int(hm.group("etape")),
        "statut": "abandonnée" if statut.startswith("abandonnée") else statut,
        "raison": hm.group("raison"),
    }


def new_dep(text):
    """`1.2` (même étape), `E0/0.3` ou `E0/task-236` (une étape du chantier)."""
    m = NEW_DEP_RE.match(text)
    return {"text": text, "etape": int(m.group("etape")) if m.group("etape") else None,
            "old": int(m.group("old")) if m.group("old") else None,
            "num": m.group("num"), "global": False}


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
    """Lit tasks et README ; rend (étapes, sans_entete) ou lève."""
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
    olds, news, without = {}, {}, 0
    for path in task_files(tasks_dir):
        rel = path.relative_to(tasks_dir).as_posix()
        num, title, header = parse_task(path, rel)
        check_location(rel, path, header)
        task = {"num": num, "title": title, "file": rel, "header": header}
        register(task, olds, news)
        if header is None:
            without += 1
    for task in list(olds.values()) + list(news.values()):
        h = task["header"]
        if h is None:
            continue
        key = (h["chantier"], h["etape"])
        if key not in steps:
            raise IndexError_(f"{task['file']} : l'étape {h['chantier']}/E{h['etape']} n'a pas de README.md")
        steps[key]["tasks"].append(task)
        check_deps(task, olds, news)
    return steps, without


def register(task, olds, news):
    """Règle 7 : un `task-NNN` est unique dans le dépôt, un `1.2` dans son étape."""
    num, h = task["num"], task["header"]
    if isinstance(num, int):
        if num in olds:
            raise IndexError_(f"règle 7 — task-{num} est portée par deux fichiers : "
                              f"{olds[num]['file']} et {task['file']}")
        olds[num] = task
        return
    key = (h["chantier"], h["etape"], number_tuple(num))
    if key in news:
        raise IndexError_(f"règle 7 — {task_id(task)} est portée par deux fichiers : "
                          f"{news[key]['file']} et {task['file']}")
    news[key] = task


def number_tuple(num):
    return tuple(int(part) for part in num.split("."))


def task_id(task):
    """`task-236`, ou l'identifiant complet de l'ADR 0167 : `phase-3/E1/1.2`."""
    if isinstance(task["num"], int):
        return f"task-{task['num']}"
    h = task["header"]
    return f"{h['chantier']}/E{h['etape']}/{task['num']}"


def task_files(tasks_dir):
    """Les tasks à plat, puis celles des dossiers d'étape (`{chantier}/E{n}-{slug}/`), sous les deux formes."""
    def is_task(p):
        return TASK_FILE_RE.match(p.name) or NEW_FILE_RE.match(p.name)
    found = list(tasks_dir.glob("*.md"))
    found += [p for p in tasks_dir.glob("*/E*/*.md") if STEP_DIR_RE.match(p.parent.name)]
    return sorted((p for p in found if p.is_file() and is_task(p)),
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


def resolve(task, dep, olds, news):
    """La task que nomme `dep`, ou None : une notation qualifiée ne cherche que dans son étape."""
    h = task["header"]
    if dep["global"]:
        return olds.get(dep["old"])
    etape = h["etape"] if dep["etape"] is None else dep["etape"]
    if dep["num"] is not None:
        return news.get((h["chantier"], etape, number_tuple(dep["num"])))
    found = olds.get(dep["old"])
    fh = found["header"] if found else None
    return found if fh and fh["chantier"] == h["chantier"] and fh["etape"] == etape else None


def check_deps(task, olds, news):
    """Règle 2 : une dépendance existe, et ne va jamais vers une étape ni une vague ultérieure."""
    h, me = task["header"], task_id(task)
    for dep in h["deps"]:
        target = resolve(task, dep, olds, news)
        if target is None:
            etape = h["etape"] if dep["etape"] is None else dep["etape"]
            where = "" if dep["global"] else f" dans {h['chantier']}/E{etape}"
            raise IndexError_(f"{me} dépend de {dep['text']}, qui n'existe pas{where}")
        dh, other = target["header"], task_id(target)
        if not dh or dh["chantier"] != h["chantier"]:
            continue
        if dh["etape"] > h["etape"]:
            raise IndexError_(
                f"règle 2 — dépendance vers l'arrière : {me} ({h['chantier']}/E{h['etape']}) "
                f"dépend de {other} ({dh['chantier']}/E{dh['etape']})"
            )
        if wave_backward(task, target):
            raise IndexError_(
                f"règle 2 — dépendance vers l'arrière : {me} (vague {h['vague'][1:]}) "
                f"dépend de {other} (vague {dh['vague'][1:]}), dans l'étape {h['chantier']}/E{h['etape']}"
            )


def wave_backward(task, target):
    """Dans une étape, une task numérotée par vague ne dépend que d'une vague inférieure ou égale.

    Les `task-NNN` en sont exemptées : leur champ `Vague` n'a jamais porté d'ordre, et elles ne changent plus.
    """
    h, dh = task["header"], target["header"]
    if isinstance(task["num"], int) or dh["etape"] != h["etape"]:
        return False
    return int(dh["vague"][1:]) > int(h["vague"][1:])


def task_line(task, base=""):
    """`base` est le dossier de l'index (`cyberpunk/`), retiré du lien ; vide pour l'index général."""
    h = task["header"]
    label = f"task-{task['num']}" if isinstance(task["num"], int) else task["num"]
    link = f"[{label}]({task['file'].removeprefix(base)}) — {task['title']}"
    if h["statut"] == "livrée":
        return f"- [x] {link} · {h['vague']}"
    if h["statut"] == "abandonnée":
        return f"- [x] ~~{link}~~ · {h['vague']} — abandonnée : {h['raison']}"
    suffix = " *(en cours)*" if h["statut"] == "en cours" else ""
    return f"- [ ] {link} · {h['vague']}{suffix}"


def order(task):
    """Les numérotées par vague d'abord, comme des tuples ; les `task-NNN` ensuite, par numéro."""
    if isinstance(task["num"], int):
        return (1, (task["num"],))
    return (0, number_tuple(task["num"]))


def count(tasks, statut):
    return sum(1 for t in tasks if t["header"]["statut"] == statut)


def chantier_keys(steps, chantier):
    return sorted(k for k in steps if k[0] == chantier)


def chantier_lines(steps, chantier, base=""):
    """La table du chantier et ses sections d'étape, liens relatifs à `base`."""
    keys = chantier_keys(steps, chantier)
    lines = ["", f"## {chantier}", "", "| Étape | Objectif | Tasks | README |", "|---|---|---|---|"]
    for key in keys:
        s = steps[key]
        lines.append(f"| E{key[1]} | {s['objectif']} | {count(s['tasks'], 'livrée')}/{len(s['tasks'])} "
                     f"| [README]({s['readme'].removeprefix(base)}) |")
    for key in keys:
        s = steps[key]
        lines += ["", f"### {s['title']}", ""]
        items = sorted(s["tasks"], key=order)
        lines += [task_line(t, base) for t in items] or ["*Aucune task cadrée.*"]
    return lines


def render(steps, without):
    lines = [
        "# Index des tasks — par chantier et par étape",
        "",
        "Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans "
        "`make docs-check`. La forme est dans [`.claude/DECOUPAGE.md`](../../.claude/DECOUPAGE.md) : d'une task, seul "
        "son en-tête d'une ligne est lu.",
    ]
    for chantier in sorted({c for c, _ in steps}):
        lines += chantier_lines(steps, chantier)
    lines += ["", "---", "",
              f"**{without} tasks sans en-tête** — celles d'avant la forme, comptées sans être listées "
              "([ADR 0160](../adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), ⚖️ n°2)."]
    return "\n".join(lines) + "\n"


def render_chantier(steps, chantier, roadmap):
    """L'index d'un seul chantier (ADR 0899) : son bilan, puis ce que l'index général en montre."""
    see = "L'index de tous les chantiers est [`docs/tasks/INDEX.md`](../INDEX.md)"
    see += " ; la feuille de route de celui-ci, [`ROADMAP.md`](ROADMAP.md)." if roadmap else "."
    lines = [
        f"# Index des tasks — {chantier}",
        "",
        "Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans "
        f"`make docs-check`. {see}",
        "",
        "## Bilan",
        "",
        "| Étape | Livrées | En cours |",
        "|---|---|---|",
    ]
    every = []
    for key in chantier_keys(steps, chantier):
        tasks = steps[key]["tasks"]
        every += tasks
        lines.append(f"| {steps[key]['title']} | {count(tasks, 'livrée')}/{len(tasks)} | {count(tasks, 'en cours')} |")
    lines.append(f"| **Total** | **{count(every, 'livrée')}/{len(every)}** | **{count(every, 'en cours')}** |")
    return "\n".join(lines + chantier_lines(steps, chantier, f"{chantier}/")) + "\n"


def build(tasks_dir):
    return render(*collect(tasks_dir))


def build_all(tasks_dir):
    """{chemin relatif: texte} — l'index général, puis celui de chaque chantier."""
    steps, without = collect(tasks_dir)
    texts = {INDEX_NAME: render(steps, without)}
    for chantier in sorted({c for c, _ in steps}):
        roadmap = (Path(tasks_dir) / chantier / "ROADMAP.md").is_file()
        texts[f"{chantier}/{INDEX_NAME}"] = render_chantier(steps, chantier, roadmap)
    return texts


def check(root, texts):
    """Un message par index périmé, manquant, ou posé là où aucun n'est généré."""
    problems = []
    for rel, text in texts.items():
        target = root / rel
        if not target.is_file():
            problems.append(f"{target} manque — lancer make tasks-index")
        elif target.read_text(encoding="utf-8") != text:
            problems.append(f"{target} diffère de ce que tasks_index.py génère — lancer make tasks-index")
    for path in sorted(root.rglob(INDEX_NAME)):
        if path.relative_to(root).as_posix() not in texts:
            problems.append(f"{path} est posé dans un dossier qui n'est pas un chantier — le retirer")
    return problems


def main(argv=None):
    parser = argparse.ArgumentParser(description="Régénère docs/tasks/INDEX.md et celui de chaque chantier.")
    parser.add_argument("--check", action="store_true", help="n'écrit rien ; 1 si un index diffère, manque ou est de trop")
    parser.add_argument("--root", default=str(TASKS_DIR))
    args = parser.parse_args(argv)
    root = Path(args.root)
    try:
        texts = build_all(root)
    except IndexError_ as error:
        print(f"tasks-index : {error}", file=sys.stderr)
        return 2
    if args.check:
        problems = check(root, texts)
        for problem in problems:
            print(f"tasks-check : {problem}", file=sys.stderr)
        if problems:
            return 1
        print(f"tasks-check : {len(texts)} INDEX.md à jour ({', '.join(texts)})")
        return 0
    for rel, text in texts.items():
        (root / rel).write_text(text, encoding="utf-8")
        print(f"Écrit {os.path.relpath(root / rel, ROOT)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
