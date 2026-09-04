#!/usr/bin/env python3
"""Réduit le bloc `## Commands` de CLAUDE.md : chaque commande garde une ligne
de propos et un lien, le reste (les paragraphes de commentaires `#` qui
narrent une task) part dans le dossier `docs/tasks/task-NN-*.md` qui l'a
livré, sous une section `## Journal des .agent`, mot pour mot.

Un GROUPE = un bloc de lignes `#...` (commentaires bash) directement suivi de
lignes de commande (`php bin/console ...`, `make ...`), jusqu'à la ligne
vide qui le sépare du groupe suivant. Pour chaque groupe :
  - si son texte de commentaire cite un `task-NN` dont le dossier existe,
    tout le commentaire part dans ce dossier et CLAUDE.md ne garde que
    LA PREMIÈRE PHRASE du premier commentaire (bornée à ~140 caractères) +
    un lien vers le dossier ;
  - sinon, le groupe reste TEL QUEL (c'est de la doctrine, pas un récit de
    task) — compté et publié dans le rapport, jamais deviné.

Usage: tools/docs/shrink_commands_block.py [--apply]
"""
import re
import sys
import os
import glob

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CLAUDE_MD = os.path.join(ROOT, "CLAUDE.md")

TASK_RE = re.compile(r"task-(\d+)")


def task_dossier_for(n):
    matches = glob.glob(os.path.join(ROOT, "docs", "tasks", f"task-{n}-*.md"))
    return matches[0] if matches else None


def first_sentence(comment_lines):
    text = " ".join(l.lstrip("#").strip() for l in comment_lines if l.strip())
    text = re.sub(r"\s+", " ", text).strip()
    # coupe à la première fin de phrase ou à 140 caractères
    m = re.search(r"^(.{20,140}?[.:—])", text)
    if m:
        return m.group(1).rstrip("—").strip()
    return text[:140].strip()


def main():
    apply = "--apply" in sys.argv
    with open(CLAUDE_MD, encoding="utf-8") as f:
        lines = f.readlines()

    fence_start = next(i for i, l in enumerate(lines) if l.strip() == "```bash")
    fence_end = next(i for i in range(fence_start + 1, len(lines)) if lines[i].strip() == "```")

    body = lines[fence_start + 1: fence_end]

    # découpe en groupes séparés par lignes vides
    groups = []
    current = []
    for l in body:
        if l.strip() == "":
            if current:
                groups.append(current)
                current = []
            groups.append(None)  # marque une ligne vide
        else:
            current.append(l)
    if current:
        groups.append(current)

    stats = {"total_groups": 0, "moved": 0, "kept": 0, "kept_no_task": []}
    out_body = []
    appendices = {}  # dossier -> [text blocks]

    for g in groups:
        if g is None:
            out_body.append("\n")
            continue
        stats["total_groups"] += 1
        comment_lines = [l for l in g if l.lstrip().startswith("#")]
        command_lines = [l for l in g if not l.lstrip().startswith("#") and l.strip()]
        if not comment_lines or not command_lines:
            out_body.extend(g)
            stats["kept"] += 1
            continue
        # task le plus fréquent / dernier mentionné dans les commentaires
        text = "".join(comment_lines)
        matches = TASK_RE.findall(text)
        dossier = None
        for n in matches:
            d = task_dossier_for(n)
            if d:
                dossier = d
                break
        if dossier is None:
            out_body.extend(g)
            stats["kept"] += 1
            stats["kept_no_task"].append(comment_lines[0].strip()[:80])
            continue

        stats["moved"] += 1
        summary = first_sentence(comment_lines)
        rel = os.path.relpath(dossier, ROOT)
        out_body.append(f"# {summary} — voir {rel}\n")
        out_body.extend(command_lines)
        appendices.setdefault(dossier, []).append("".join(comment_lines).rstrip("\n"))

    print(f"{stats['total_groups']} groupes de commande, {stats['moved']} déménagés, "
          f"{stats['kept']} conservés (dont {len(stats['kept_no_task'])} sans task-NN identifiable)")

    if not apply:
        return

    new_lines = lines[:fence_start + 1] + out_body + lines[fence_end:]
    with open(CLAUDE_MD, "w", encoding="utf-8") as f:
        f.writelines(new_lines)

    for dossier, blocks in appendices.items():
        with open(dossier, encoding="utf-8") as f:
            content = f.read()
        if "## Journal des .agent" not in content:
            content = content.rstrip("\n") + "\n\n## Journal des .agent\n\n" + (
                "Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le "
                "2026-09-04 (task-62), mot pour mot.\n\n"
            )
        else:
            content = content.rstrip("\n") + "\n\n"
        content += "\n\n---\n\n".join(blocks) + "\n"
        with open(dossier, "w", encoding="utf-8") as f:
            f.write(content.rstrip("\n") + "\n")

    print(f"Écrit dans {len(appendices)} dossiers")


if __name__ == "__main__":
    main()
