#!/usr/bin/env python3
"""Vérifie que toute référence `chemin/fichier.md#ancre` du dépôt résout.

Cherche, dans tous les fichiers texte du dépôt (Markdown, PHP, JS/TS ;
`node_modules`, `var`, `.git`, les symlinks d'environnement exclus), les
références de la forme `.../x.md#ancre` — en Markdown (`[texte](chemin#a)`
ou en prose `chemin/fichier.md#ancre`), ou en docblock PHP citant le même
motif. Pour chaque référence dont le chemin cible est un fichier `.md` DU
DÉPÔT (relatif ou reconnaissable), vérifie que l'ancre existe dans ce
fichier — comme balise `<a id="ancre"></a>` explicite, ou comme titre dont
le slug GitHub (minuscule, espaces -> tirets, ponctuation retirée) égale
l'ancre.

Une référence dont le chemin ne pointe vers aucun fichier du dépôt (une URL,
un chemin hors racine) est ignorée : ce script vérifie une PROMESSE interne,
pas un lien externe.

Usage: tools/docs/check_anchors.py [--format=text|json]
Code de sortie : 0 si tout résout, 1 sinon (liste les references cassées).

Correctif du 2026-09-04 (task-62, correctifs d'outillage) : la version d'origine
faisait DEUX choses non bornées, dont la conjonction fait segfaulter (exit 139)
sur un dépôt réel une fois les symlinks d'environnement en place —
`Resources/Knowledge/CardAst` et `tests/js/node_modules` :

1. `should_skip()` comparait un chemin EXCLU À PLUSIEURS SEGMENTS
   (`"Resources/Knowledge/CardAst"`) à un SEUL composant de chemin
   (`path.split(os.sep)`) — cette égalité ne peut jamais être vraie, donc
   l'exclusion documentée pour ce symlink n'excluait RIEN : `os.walk` listait
   ses contenus comme n'importe quel autre dossier ;
2. `resolve_target()` retombait, pour CHAQUE référence non résolue par le
   chemin rapide, sur un `glob.glob(ROOT + "/**/" + base, recursive=True)` —
   un balayage récursif de **tout le dépôt** relancé À CHAQUE référence cassée
   plutôt qu'une fois. Avec le symlink de (1) non exclu et un corpus qui cite
   des dizaines de références ne résolvant à rien de connu (des faux amis de
   la regex : un chemin de fichier suivi d'un `#` sans rapport), ce balayage
   pouvait entrer dans le dossier symlinké et — selon comment `glob` explore
   récursivement une arborescence profonde et redondante à chaque appel —
   épuiser la pile C avant de rendre la main.

Le correctif retire l'ambiguïté des DEUX côtés plutôt que de deviner lequel
segfaultait : l'index des noms de base est calculé UNE SEULE FOIS (`os.walk`
déjà exécuté pour lister les fichiers texte), et l'exclusion compare des
SUITES de composants et non un composant isolé contre une chaîne à plusieurs
segments.
"""
import json
import os
import re
import sys
import unicodedata

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

# Chaque entrée est un chemin relatif à ROOT, un ou plusieurs segments
# (séparés par "/") : "node_modules" exclut CE composant partout,
# "src/Plugin/Riftbound/Resources/Knowledge/CardAst" exclut ce sous-arbre
# précis et seulement lui.
EXCLUDE_PATHS = {
    ".git",
    "node_modules",
    "var",
    "vendor",
    "src/Plugin/Riftbound/Resources/Knowledge/CardAst",  # symlink d'environnement
    "tests/js/node_modules",  # symlink d'environnement
    # Les worktrees d'agent (`.claude/worktrees/agent-task-NNN`) sont des COPIES du dépôt à une
    # autre révision : les balayer compte chaque référence deux fois et rapporte comme cassé sur
    # `main` ce qu'une branche n'a pas encore corrigé (constaté le 2026-09-13, 4 cassées lues 8).
    ".claude/worktrees",
}
EXCLUDE_COMPONENTS = {p for p in EXCLUDE_PATHS if "/" not in p}
EXCLUDE_SEQUENCES = [tuple(p.split("/")) for p in EXCLUDE_PATHS if "/" in p]

TEXT_EXTS = {".md", ".php", ".js", ".ts", ".twig"}

REF_RE = re.compile(
    r'(?<![\w./-])'
    r'((?:[\w./-]*\.md))'
    r'#([\wÀ-ſ-]+)',
    re.UNICODE,
)

ANCHOR_TAG_RE = re.compile(r'<a id="([^"]+)"></a>')
HEADING_RE = re.compile(r'^(#{1,6})\s+(.+?)\s*$', re.MULTILINE)


def should_skip(relpath):
    """relpath EXCLU si un de ses composants (seul ou en SUITE) est dans les listes ci-dessus.

    Une entrée à un seul composant ("node_modules") exclut ce nom partout où il
    apparaît ; une entrée à plusieurs composants n'exclut QUE la suite exacte —
    ce qui manquait à la version d'origine, qui ne comparait jamais qu'un
    composant isolé à une chaîne qui n'en tient qu'un seul.
    """
    parts = tuple(p for p in relpath.split(os.sep) if p)
    for p in parts:
        if p in EXCLUDE_COMPONENTS:
            return True
    for seq in EXCLUDE_SEQUENCES:
        n = len(seq)
        for i in range(len(parts) - n + 1):
            if parts[i:i + n] == seq:
                return True
    return False


def slugify(title):
    # slug GitHub simplifié : minuscule, retire markdown emphase/backticks,
    # remplace tout ce qui n'est pas [a-z0-9_ -] par rien, espaces -> tirets
    t = re.sub(r'[`*_]', '', title)
    t = unicodedata.normalize('NFKD', t)
    t = ''.join(c for c in t if not unicodedata.combining(c))
    t = t.lower()
    t = re.sub(r'[^a-z0-9 _-]', '', t)
    t = t.strip().replace(' ', '-')
    return t


def anchors_of(md_path):
    if not os.path.exists(md_path):
        return None
    with open(md_path, encoding="utf-8", errors="replace") as f:
        text = f.read()
    tags = set(ANCHOR_TAG_RE.findall(text))
    slugs = set()
    seen_count = {}
    for m in HEADING_RE.finditer(text):
        s = slugify(m.group(2))
        if s in seen_count:
            seen_count[s] += 1
            s2 = f"{s}-{seen_count[s]}"
            slugs.add(s2)
        else:
            seen_count[s] = 0
        slugs.add(s)
    return tags | slugs


def all_repo_files():
    """Fichiers texte du dépôt, et l'ensemble COMPLET des chemins relatifs
    rencontrés (fichiers ET dossiers non exclus) — ce second ensemble sert
    d'index pour `resolve_target()`, calculé ici une fois pour toutes plutôt
    que par un `glob.glob(recursive=True)` relancé à chaque référence cassée.
    """
    text_files = []
    basename_index = {}
    for dirpath, dirnames, filenames in os.walk(ROOT):
        rel = os.path.relpath(dirpath, ROOT)
        dirnames[:] = sorted(
            d for d in dirnames if not should_skip(os.path.normpath(os.path.join(rel, d)))
        )
        for fn in filenames:
            full = os.path.join(dirpath, fn)
            relp = os.path.relpath(full, ROOT)
            if should_skip(relp):
                continue
            basename_index.setdefault(fn, []).append(relp)
            _, ext = os.path.splitext(fn)
            if ext in TEXT_EXTS:
                text_files.append(relp)
    return text_files, basename_index


def resolve_target(referencing_file, raw_path, basename_index):
    """Essaie de résoudre raw_path (issu de la regex) vers un fichier du dépôt.

    Le dernier repli (chercher par nom de base) consulte l'index déjà
    construit — aucun appel filesystem supplémentaire ici, jamais un balayage
    récursif de plus par référence non résolue.
    """
    if raw_path.startswith("http://") or raw_path.startswith("https://"):
        return None
    candidates = []
    if raw_path.startswith("/"):
        candidates.append(raw_path.lstrip("/"))
    else:
        base_dir = os.path.dirname(referencing_file)
        candidates.append(os.path.normpath(os.path.join(base_dir, raw_path)))
        candidates.append(os.path.normpath(raw_path))
    for c in candidates:
        full = os.path.join(ROOT, c)
        if os.path.isfile(full):
            return c
    base = os.path.basename(raw_path)
    if base and "/" not in raw_path:
        matches = basename_index.get(base, [])
        if len(matches) == 1:
            return matches[0]
    return None


def check(root_files=None, basename_index=None):
    """Rejoue le contrôle et rend `(total_refs, broken)`. `root_files` et
    `basename_index` sont injectables pour les tests (sur un dépôt jouet)."""
    if root_files is None or basename_index is None:
        root_files, basename_index = all_repo_files()

    anchor_cache = {}
    broken = []
    total_refs = 0

    for relp in root_files:
        full = os.path.join(ROOT, relp)
        try:
            with open(full, encoding="utf-8", errors="replace") as f:
                text = f.read()
        except OSError:
            continue
        for m in REF_RE.finditer(text):
            raw_path, anchor = m.group(1), m.group(2)
            if not raw_path:
                continue
            total_refs += 1
            target = resolve_target(relp, raw_path, basename_index)
            if target is None:
                continue  # hors dépôt ou introuvable par nom : pas notre périmètre
            if target not in anchor_cache:
                anchor_cache[target] = anchors_of(os.path.join(ROOT, target))
            anchors = anchor_cache[target]
            if anchors is None or anchor not in anchors:
                broken.append({
                    "from": relp, "raw": f"{raw_path}#{anchor}",
                    "target": target, "anchor": anchor,
                })

    return total_refs, broken


def main():
    fmt = "json" if "--format=json" in sys.argv else "text"
    total_refs, broken = check()

    if fmt == "json":
        print(json.dumps({"total_refs": total_refs, "broken": broken}, ensure_ascii=False, indent=2))
    else:
        print(f"{total_refs} références .md#ancre trouvées, {len(broken)} cassées")
        for b in broken:
            print(f"  {b['from']}: {b['raw']} (cible {b['target']} n'a pas l'ancre '{b['anchor']}')")

    sys.exit(1 if broken else 0)


if __name__ == "__main__":
    main()
