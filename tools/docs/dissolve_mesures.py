#!/usr/bin/env python3
"""Dissout .agent/mesures.md dans les dossiers docs/tasks/task-NN-*.md.

Un bloc = tout le texte entre une balise <a id="..."></a> et la suivante
(ou la fin du fichier). L'attribution à une task suit, dans l'ordre :

1. le nom de l'ancre elle-même quand il porte un numéro (`duree-cpu-43-2`) ;
2. le premier « task-NN » du bloc accompagné d'une date à proximité
   (< 80 caractères) — une citation rétrospective (« que la task-04 a payé
   une fois ») n'a jamais de date collée, une annonce de mesure en a
   presque toujours une ;
3. la section `####`/`#####` qui précède le bloc, quand son titre nomme
   une task ;
4. à défaut, le bloc précédent (une remesure qui prolonge son bloc ne
   répète pas toujours le numéro de task).

Un bloc dont l'anchor existe DÉJÀ dans le dossier cible (un doublon —
le dossier de task portait déjà ce même constat) n'est PAS dupliqué : il
est compté à part et signalé, jamais deux copies du même texte.

Usage: tools/docs/dissolve_mesures.py [--apply]
"""
import re
import sys
import json
import glob
import os

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
SRC = os.path.join(ROOT, ".agent", "mesures.md")
MAP_PATH = os.path.join(ROOT, "docs", "tasks", "task-62-alleger-le-contexte-auto-charge",
                         "mesures-dissolve-map.json")

TASK_RE = re.compile(r"task-(\d+)")
DATE_RE = re.compile(r"202\d-\d\d-\d\d")
SECTION_RE = re.compile(r"^#{4,5}\s+(.*)$")
MESURES_HEADING_RE = re.compile(r"^## Mesures\s*$", re.MULTILINE)


def task_dossier_for(n):
    matches = glob.glob(os.path.join(ROOT, "docs", "tasks", f"task-{n}-*.md"))
    return matches[0] if matches else None


def dated_task_in(body):
    for m in TASK_RE.finditer(body):
        window = body[max(0, m.start() - 80): m.end() + 80]
        if DATE_RE.search(window):
            return m.group(1)
    return None


def section_tasks_by_line(lines):
    result = {}
    current = None
    for i, line in enumerate(lines, start=1):
        m = SECTION_RE.match(line)
        if m:
            tm = TASK_RE.search(m.group(1))
            if tm:
                current = tm.group(1)
        result[i] = current
    return result


def existing_anchors(path):
    if not os.path.exists(path):
        return set()
    with open(path, encoding="utf-8") as f:
        text = f.read()
    return set(re.findall(r'<a id="([^"]+)"></a>', text))


def main():
    apply = "--apply" in sys.argv
    with open(SRC, encoding="utf-8") as f:
        text = f.read()
    lines = text.splitlines(keepends=True)

    offsets = [0]
    for l in lines:
        offsets.append(offsets[-1] + len(l))

    def line_at(pos):
        lo, hi = 0, len(offsets) - 1
        while lo < hi:
            mid = (lo + hi) // 2
            if offsets[mid + 1] <= pos:
                lo = mid + 1
            else:
                hi = mid
        return lo + 1

    section_task = section_tasks_by_line(lines)

    anchor_re = re.compile(r'<a id="([^"]+)"></a>\n?', re.MULTILINE)
    matches = list(anchor_re.finditer(text))
    preamble = text[: matches[0].start()] if matches else text

    blocks = []
    for i, m in enumerate(matches):
        anchor = m.group(1)
        start = m.end()
        end = matches[i + 1].start() if i + 1 < len(matches) else len(text)
        body = text[start:end].rstrip("\n") + "\n"
        blocks.append({"anchor": anchor, "body": body, "line": line_at(m.start())})

    last_task = None
    anchor_task_re = re.compile(r"duree-cpu-(\d+)")
    for b in blocks:
        am = anchor_task_re.search(b["anchor"])
        dt = dated_task_in(b["body"])
        first_line = next((l for l in b["body"].splitlines() if l.strip()), "")
        b["title"] = first_line.strip()
        dm = re.search(r"(202\d-\d\d-\d\d)", b["body"])
        b["date"] = dm.group(1) if dm else None

        if am:
            b["task"], b["source"], last_task = am.group(1), "anchor", am.group(1)
        elif dt:
            b["task"], b["source"], last_task = dt, "dated", dt
        elif section_task.get(b["line"]):
            s = section_task[b["line"]]
            b["task"], b["source"], last_task = s, "section", s
        else:
            b["task"], b["source"] = last_task, "inherited"

    by_task = {}
    orphans = []
    for b in blocks:
        dossier = task_dossier_for(b["task"]) if b["task"] else None
        if dossier:
            by_task.setdefault(dossier, []).append(b)
        else:
            orphans.append(b)

    print(f"{len(blocks)} blocs, {len(by_task)} dossiers cibles, {len(orphans)} orphelins")
    for dossier, bs in sorted(by_task.items()):
        srcs = [b["source"][0] for b in bs]
        print(f"  {os.path.relpath(dossier, ROOT)}: {len(bs)} blocs ({''.join(srcs)}) -> {[b['anchor'] for b in bs]}")
    if orphans:
        print("  ORPHELINS:", [b["anchor"] for b in orphans])

    if not apply:
        return

    os.makedirs(os.path.dirname(MAP_PATH), exist_ok=True)
    index_map = []
    duplicates = []

    for dossier, bs in by_task.items():
        existing = existing_anchors(dossier)
        with open(dossier, encoding="utf-8") as f:
            content = f.read()
        has_heading = bool(MESURES_HEADING_RE.search(content))
        to_append = [b for b in bs if b["anchor"] not in existing]
        skipped = [b for b in bs if b["anchor"] in existing]
        duplicates.extend((dossier, b["anchor"]) for b in skipped)

        if to_append:
            if not has_heading:
                content = content.rstrip("\n") + "\n\n## Mesures\n\n" + (
                    "Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour\n"
                    "mot, ancres conservées.\n\n"
                )
            else:
                content = content.rstrip("\n") + "\n\n"
            for b in to_append:
                content += f'<a id="{b["anchor"]}"></a>\n' + b["body"].rstrip("\n") + "\n\n"
                index_map.append({
                    "anchor": b["anchor"], "file": os.path.relpath(dossier, ROOT),
                    "title": b["title"][:160], "date": b["date"],
                })
            with open(dossier, "w", encoding="utf-8") as f:
                f.write(content.rstrip("\n") + "\n")

        # les doublons restent référençables : ils pointent vers l'ancre déjà
        # présente dans le même dossier, jamais vers une seconde copie.
        for b in skipped:
            index_map.append({
                "anchor": b["anchor"], "file": os.path.relpath(dossier, ROOT),
                "title": b["title"][:160], "date": b["date"],
            })

    for b in orphans:
        index_map.append({
            "anchor": b["anchor"], "file": None,
            "title": b["title"][:160], "date": b["date"],
            "orphan_body": b["body"],
        })

    with open(MAP_PATH, "w", encoding="utf-8") as f:
        json.dump({"preamble": preamble, "blocks": index_map}, f, ensure_ascii=False, indent=2)

    print(f"Écrit {os.path.relpath(MAP_PATH, ROOT)} ({len(index_map)} entrées)")
    if duplicates:
        print(f"{len(duplicates)} doublons NON dupliqués (ancre déjà présente dans le dossier) :")
        for dossier, anchor in duplicates:
            print(f"  {os.path.relpath(dossier, ROOT)}#{anchor}")


if __name__ == "__main__":
    main()
