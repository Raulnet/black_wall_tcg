"""Tests de tasks_index.py — le premier test de `tools/docs/` (task-235).

Lancement depuis la racine du dépôt : python3 -m unittest discover -s tools/docs
"""
import re
import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

import tasks_index  # noqa: E402

README = """# Chantier — E{n} : Nom

## Objectif

> **{n}. Nom** — l'objectif | avec une barre

## Critère de sortie

> critère

## Tasks

*Aucune.*

## Vagues

- **V0** décisions — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Aucun.

## Hors périmètre

Rien.
"""


def header(etape, statut="cadrée", deps="—", vague="V1", chantier="ch"):
    return (f"**Étape :** {chantier}/E{etape} · **Statut :** {statut} · **Dépend de :** {deps}"
            f" · **Vague :** {vague}")


class Fixture:
    def __init__(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.root = Path(self.tmp.name)
        for n in (0, 1, 2):
            d = self.root / "ch" / f"E{n}-nom"
            d.mkdir(parents=True)
            (d / "README.md").write_text(README.format(n=n), encoding="utf-8")

    def task(self, num, head=None, title="Titre", where=None):
        """Écrit la task là où l'ADR 0161 la range : le dossier de l'étape de son en-tête, à plat sans en-tête.

        `where` force un autre dossier (relatif à la racine, "" = à plat) ; l'ancien fichier du numéro est retiré.
        """
        for old in self.root.glob(f"**/task-{num}-slug.md"):
            old.unlink()
        if where is None:
            m = re.match(r"^\*\*Étape :\*\* ([^/ ]+)/E(\d+)", head or "")
            where = f"{m.group(1)}/E{m.group(2)}-nom" if m else ""
        folder = self.root / where
        folder.mkdir(parents=True, exist_ok=True)
        body = f"# Task {num} — {title}\n\n" + (head + "\n" if head else "Pas d'en-tête.\n") + "\nCorps.\n"
        (folder / f"task-{num}-slug.md").write_text(body, encoding="utf-8")

    def close(self):
        self.tmp.cleanup()


class TasksIndexTest(unittest.TestCase):
    def setUp(self):
        self.fx = Fixture()

    def tearDown(self):
        self.fx.close()

    def test_header_read_and_rendered(self):
        self.fx.task(10, header(1, "livrée", vague="V2"), "Une livrée")
        self.fx.task(11, header(1, "en cours", deps="task-10"), "Une en cours")
        self.fx.task(12, header(0, "abandonnée — doublon de la 10"), "Une abandonnée")
        text = tasks_index.build(self.fx.root)
        self.assertIn("- [x] [task-10](ch/E1-nom/task-10-slug.md) — Une livrée · V2", text)
        self.assertIn("- [ ] [task-11](ch/E1-nom/task-11-slug.md) — Une en cours · V1 *(en cours)*", text)
        self.assertIn("- [x] ~~[task-12](ch/E0-nom/task-12-slug.md) — Une abandonnée~~ · V1 — abandonnée : doublon de la 10",
                      text)
        self.assertIn("| E1 | **1. Nom** — l'objectif \\| avec une barre | 1/2 | [README](ch/E1-nom/README.md) |", text)
        self.assertIn("### Chantier — E2 : Nom\n\n*Aucune task cadrée.*", text)
        self.assertIn("Généré par `tasks_index.py`", "\n".join(text.split("\n")[:5]))

    def test_task_without_header_is_counted_not_listed(self):
        self.fx.task(1)
        self.fx.task(2)
        self.fx.task(3, header(0))
        text = tasks_index.build(self.fx.root)
        self.assertIn("**2 tasks sans en-tête**", text)
        self.assertNotIn("task-1-slug.md", text)
        self.assertIn("(ch/E0-nom/task-3-slug.md)", text)

    def test_malformed_header_fails(self):
        for bad in (header(1, "livree"), header(1, vague="W2"), header(1, "abandonnée"),
                    header(1).replace(" · ", " - ", 1), "**Étape :** ch/E1"):
            self.fx.task(5, bad)
            with self.assertRaisesRegex(tasks_index.IndexError_, "ch/E1-nom/task-5-slug.md : en-tête malformé"):
                tasks_index.build(self.fx.root)

    def test_backward_dependency_refused(self):
        self.fx.task(20, header(2))
        self.fx.task(21, header(1, deps="task-20"))
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"règle 2 .* task-21 \(ch/E1\) dépend de task-20 \(ch/E2\)"):
            tasks_index.build(self.fx.root)

    def test_forward_and_old_dependencies_accepted(self):
        self.fx.task(1)
        self.fx.task(20, header(1))
        self.fx.task(21, header(2, deps="task-20, task-1"))
        tasks_index.build(self.fx.root)

    def test_missing_dependency_and_missing_step_fail(self):
        self.fx.task(21, header(1, deps="task-99"))
        with self.assertRaisesRegex(tasks_index.IndexError_, "task-99, qui n'existe pas"):
            tasks_index.build(self.fx.root)
        self.fx.task(21, header(7))
        with self.assertRaisesRegex(tasks_index.IndexError_, "ch/E7 n'a pas de README.md"):
            tasks_index.build(self.fx.root)

    def test_readme_off_template_fails(self):
        (self.fx.root / "ch" / "E1-nom" / "README.md").write_text("# T\n\n## Objectif\n\nx\n", encoding="utf-8")
        with self.assertRaisesRegex(tasks_index.IndexError_, "gabarit"):
            tasks_index.build(self.fx.root)

    def test_idempotent_and_check(self):
        self.fx.task(10, header(1))
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root)]), 0)
        first = (self.fx.root / "INDEX.md").read_text(encoding="utf-8")
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root)]), 0)
        self.assertEqual((self.fx.root / "INDEX.md").read_text(encoding="utf-8"), first)
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 0)
        self.fx.task(11, header(1))
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 1)
        self.fx.task(11, header(1, "zzz"))
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 2)


class StepFolderTest(unittest.TestCase):
    """ADR 0161 : une task à en-tête vit dans le dossier de son étape, et le chemin concorde avec l'en-tête."""

    def setUp(self):
        self.fx = Fixture()

    def tearDown(self):
        self.fx.close()

    def test_task_in_step_folder_is_read_and_linked_from_the_index(self):
        self.fx.task(1)
        self.fx.task(30, header(2, deps="task-1"), "Rangée")
        text = tasks_index.build(self.fx.root)
        self.assertIn("- [ ] [task-30](ch/E2-nom/task-30-slug.md) — Rangée · V1", text)
        self.assertIn("**1 tasks sans en-tête**", text)

    def test_header_task_left_flat_is_refused(self):
        self.fx.task(31, header(1), where="")
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"^task-31-slug.md : l'en-tête nomme l'étape ch/E1, mais la task est à plat"):
            tasks_index.build(self.fx.root)

    def test_folder_and_header_naming_two_steps_is_refused(self):
        self.fx.task(32, header(1), where="ch/E2-nom")
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"^ch/E2-nom/task-32-slug.md : le dossier dit l'étape ch/E2, l'en-tête dit ch/E1"):
            tasks_index.build(self.fx.root)

    def test_task_without_header_in_step_folder_is_refused(self):
        self.fx.task(33, where="ch/E0-nom")
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"^ch/E0-nom/task-33-slug.md : posée dans le dossier de l'étape ch/E0, "
                                    r"mais sans en-tête"):
            tasks_index.build(self.fx.root)

    def test_same_number_in_two_files_is_refused(self):
        self.fx.task(34, header(1))
        (self.fx.root / "ch" / "E2-nom" / "task-34-autre.md").write_text(
            f"# Task 34 — Doublon\n\n{header(2)}\n", encoding="utf-8")
        with self.assertRaisesRegex(tasks_index.IndexError_, r"règle 7 — task-34 est portée par deux fichiers"):
            tasks_index.build(self.fx.root)

    def test_move_into_the_right_folder_is_idempotent(self):
        self.fx.task(1)
        self.fx.task(35, header(1), where="")
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root)]), 2)
        self.fx.task(35, header(1))
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root)]), 0)
        first = (self.fx.root / "INDEX.md").read_text(encoding="utf-8")
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root)]), 0)
        self.assertEqual((self.fx.root / "INDEX.md").read_text(encoding="utf-8"), first)
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 0)
        self.assertIn("(ch/E1-nom/task-35-slug.md)", first)


class RepositoryTest(unittest.TestCase):
    """Le dépôt tel qu'il est : ses README d'étape au gabarit, son INDEX.md à jour."""

    def test_every_step_readme_has_the_template_sections(self):
        readmes = sorted(tasks_index.TASKS_DIR.glob("*/E*/README.md"))
        self.assertGreaterEqual(len(readmes), 6)
        for readme in readmes:
            with self.subTest(readme=readme.relative_to(tasks_index.TASKS_DIR).as_posix()):
                self.assertEqual(tasks_index.headings(readme.read_text(encoding="utf-8"), 2),
                                 tasks_index.README_SECTIONS)

    def test_no_task_with_a_header_is_left_flat(self):
        for path in sorted(tasks_index.TASKS_DIR.glob("task-*.md")):
            with self.subTest(task=path.name):
                self.assertIsNone(tasks_index.parse_task(path)[2])

    def test_repository_index_is_up_to_date(self):
        current = (tasks_index.TASKS_DIR / "INDEX.md").read_text(encoding="utf-8")
        self.assertEqual(current, tasks_index.build(tasks_index.TASKS_DIR))


if __name__ == "__main__":
    unittest.main()
