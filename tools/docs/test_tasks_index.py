"""Tests de tasks_index.py — le premier test de `tools/docs/` (task-235).

Lancement depuis la racine du dépôt : python3 -m unittest discover -s tools/docs
"""
import contextlib
import io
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


def new_header(etape, task, statut="cadrée", deps="—", chantier="ch"):
    return (f"**Étape :** {chantier}/E{etape} · **Task :** {task} · **Statut :** {statut}"
            f" · **Dépend de :** {deps}")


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

    def newtask(self, num, head=None, title="Titre", where="ch/E1-nom", slug="slug"):
        """Écrit une task de la forme de l'ADR 0167 : `{num}-{slug}.md` dans `where` ("" = à plat)."""
        folder = self.root / where
        folder.mkdir(parents=True, exist_ok=True)
        head = new_header(1, num) if head is None else head
        body = f"# {num} — {title}\n\n" + (head + "\n" if head else "Pas d'en-tête.\n") + "\nCorps.\n"
        (folder / f"{num}-{slug}.md").write_text(body, encoding="utf-8")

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


class WaveFormTest(unittest.TestCase):
    """T1 de E1/0.1 : la forme de l'ADR 0167, `{vague}.{position}[.{insertion}…]-{slug}.md`, à côté de `task-NNN`."""

    def setUp(self):
        self.fx = Fixture()

    def tearDown(self):
        self.fx.close()

    def test_new_form_read_and_rendered_with_its_wave(self):
        self.fx.newtask("0.1", new_header(1, "0.1", "livrée"), "L'outil")
        self.fx.newtask("2.4.1", new_header(1, "2.4.1", "en cours", deps="0.1"), "Insérée")
        self.fx.newtask("3.1", new_header(1, "3.1", "abandonnée — doublon de la 2.4.1"), "Abandonnée")
        text = tasks_index.build(self.fx.root)
        self.assertIn("- [x] [0.1](ch/E1-nom/0.1-slug.md) — L'outil · V0", text)
        self.assertIn("- [ ] [2.4.1](ch/E1-nom/2.4.1-slug.md) — Insérée · V2 *(en cours)*", text)
        self.assertIn("- [x] ~~[3.1](ch/E1-nom/3.1-slug.md) — Abandonnée~~ · V3 — abandonnée : doublon de la 2.4.1",
                      text)
        self.assertIn("**0 tasks sans en-tête**", text)

    def test_file_number_differs_from_task_field_refused(self):
        self.fx.newtask("1.1", new_header(1, "1.2"))
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"^ch/E1-nom/1.1-slug.md : le fichier porte le numéro 1.1, "
                                    r"l'en-tête dit \*\*Task :\*\* 1.2$"):
            tasks_index.build(self.fx.root)
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 2)

    def test_wave_out_of_range_refused(self):
        self.fx.newtask("6.1", new_header(1, "6.1"))
        with self.assertRaisesRegex(tasks_index.IndexError_, r"^ch/E1-nom/6.1-slug.md : vague 6 hors de 0-5"):
            tasks_index.build(self.fx.root)

    def test_same_number_twice_in_one_step_refused(self):
        self.fx.newtask("1.2", slug="a")
        self.fx.newtask("1.2", slug="b")
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"règle 7 — ch/E1/1.2 est portée par deux fichiers : "
                                    r"ch/E1-nom/1.2-a.md et ch/E1-nom/1.2-b.md"):
            tasks_index.build(self.fx.root)

    def test_same_number_in_two_steps_accepted(self):
        self.fx.newtask("1.2")
        self.fx.newtask("1.2", new_header(2, "1.2"), where="ch/E2-nom")
        text = tasks_index.build(self.fx.root)
        self.assertIn("(ch/E1-nom/1.2-slug.md)", text)
        self.assertIn("(ch/E2-nom/1.2-slug.md)", text)

    def test_malformed_line_3_refused(self):
        old_form = header(1)
        for bad in (old_form, new_header(1, "1.1", "livree"), new_header(1, "1.1", deps="task-20"),
                    new_header(1, "1.1", deps="E0/1"), new_header(1, "1.1") + " · **Vague :** V1",
                    new_header(1, "1.1").replace(" · ", " - ", 1), "**Étape :** ch/E1"):
            with self.subTest(line3=bad):
                self.fx.newtask("1.1", bad)
                with self.assertRaisesRegex(tasks_index.IndexError_, r"^ch/E1-nom/1.1-slug.md : en-tête malformé"):
                    tasks_index.build(self.fx.root)

    def test_new_header_on_an_old_file_refused(self):
        self.fx.task(40, new_header(1, "1.1"))
        with self.assertRaisesRegex(tasks_index.IndexError_, r"ch/E1-nom/task-40-slug.md : en-tête malformé"):
            tasks_index.build(self.fx.root)

    def test_new_form_without_header_refused(self):
        self.fx.newtask("1.1", "")
        with self.assertRaisesRegex(tasks_index.IndexError_, r"^ch/E1-nom/1.1-slug.md : .* porte son en-tête ligne 3"):
            tasks_index.build(self.fx.root)

    def test_new_form_left_flat_refused(self):
        self.fx.newtask("1.1", where="")
        with self.assertRaisesRegex(tasks_index.IndexError_, r"^1.1-slug.md : l'en-tête nomme l'étape ch/E1, mais"):
            tasks_index.build(self.fx.root)

    def test_new_form_in_the_wrong_step_folder_refused(self):
        self.fx.newtask("1.1", where="ch/E2-nom")
        with self.assertRaisesRegex(tasks_index.IndexError_, r"le dossier dit l'étape ch/E2, l'en-tête dit ch/E1"):
            tasks_index.build(self.fx.root)


class WaveDependencyTest(unittest.TestCase):
    """T2 de E1/0.1 : `1.2`, `E0/0.3`, `E0/task-236` ; règle 2 par vague dans l'étape, par étape dans le chantier."""

    def setUp(self):
        self.fx = Fixture()

    def tearDown(self):
        self.fx.close()

    def test_every_notation_accepted_forward(self):
        self.fx.task(236, header(0))
        self.fx.newtask("0.3", new_header(0, "0.3"), where="ch/E0-nom")
        self.fx.newtask("1.1")
        self.fx.newtask("1.2", new_header(1, "1.2", deps="1.1"))
        self.fx.newtask("2.1", new_header(1, "2.1", deps="1.2, E0/0.3, E0/task-236, E1/1.1"))
        self.fx.newtask("1.1", new_header(2, "1.1", deps="E1/2.1, E0/task-236"), where="ch/E2-nom")
        tasks_index.build(self.fx.root)

    def test_same_wave_accepted(self):
        self.fx.newtask("1.1", new_header(1, "1.1", deps="1.2"))
        self.fx.newtask("1.2")
        tasks_index.build(self.fx.root)

    def test_missing_short_dependency_refused(self):
        self.fx.newtask("2.1", new_header(1, "2.1", deps="1.9"))
        with self.assertRaisesRegex(tasks_index.IndexError_, r"^ch/E1/2.1 dépend de 1.9, qui n'existe pas dans ch/E1$"):
            tasks_index.build(self.fx.root)

    def test_missing_qualified_dependencies_refused(self):
        self.fx.task(236, header(2))
        for deps, where in (("E0/0.3", "ch/E0"), ("E0/task-236", "ch/E0"), ("E0/task-999", "ch/E0")):
            with self.subTest(deps=deps):
                self.fx.newtask("2.1", new_header(1, "2.1", deps=deps))
                with self.assertRaisesRegex(tasks_index.IndexError_,
                                            rf"^ch/E1/2.1 dépend de {deps}, qui n'existe pas dans {where}$"):
                    tasks_index.build(self.fx.root)

    def test_backward_wave_in_the_step_refused(self):
        self.fx.newtask("2.1")
        self.fx.newtask("1.3", new_header(1, "1.3", deps="2.1"))
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"règle 2 — dépendance vers l'arrière : ch/E1/1.3 \(vague 1\) "
                                    r"dépend de ch/E1/2.1 \(vague 2\), dans l'étape ch/E1"):
            tasks_index.build(self.fx.root)

    def test_backward_step_in_the_chantier_refused(self):
        self.fx.newtask("0.1", new_header(2, "0.1"), where="ch/E2-nom")
        self.fx.newtask("3.1", new_header(1, "3.1", deps="E2/0.1"))
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"règle 2 — dépendance vers l'arrière : ch/E1/3.1 \(ch/E1\) "
                                    r"dépend de ch/E2/0.1 \(ch/E2\)"):
            tasks_index.build(self.fx.root)

    def test_backward_step_to_an_old_task_refused(self):
        self.fx.task(50, header(2))
        self.fx.newtask("1.1", new_header(1, "1.1", deps="E2/task-50"))
        with self.assertRaisesRegex(tasks_index.IndexError_,
                                    r"règle 2 — dépendance vers l'arrière : ch/E1/1.1 \(ch/E1\) "
                                    r"dépend de task-50 \(ch/E2\)"):
            tasks_index.build(self.fx.root)


class WaveRenderTest(unittest.TestCase):
    """T3 de E1/0.1 : l'ordre par tuple, les `task-NNN` après, le compte qui additionne les deux formes."""

    def setUp(self):
        self.fx = Fixture()

    def tearDown(self):
        self.fx.close()

    def test_order_is_by_tuple_then_old_tasks_by_number(self):
        self.fx.task(9, header(1, "livrée"))
        self.fx.task(10, header(1))
        for num in ("2.5", "2.4.1", "2.4", "0.1", "2.10"):
            self.fx.newtask(num, new_header(1, num))
        self.fx.newtask("2.4.1.1", new_header(1, "2.4.1.1", "livrée"))
        text = tasks_index.build(self.fx.root)
        section = text.split("### Chantier — E1 : Nom\n\n")[1].split("\n\n")[0]
        labels = [line.split("](")[0].split("[")[-1] for line in section.split("\n")]
        self.assertEqual(labels, ["0.1", "2.4", "2.4.1", "2.4.1.1", "2.5", "2.10", "task-9", "task-10"])

    def test_count_adds_both_forms(self):
        self.fx.task(9, header(1, "livrée"))
        self.fx.task(10, header(1))
        self.fx.newtask("0.1", new_header(1, "0.1", "livrée"))
        self.fx.newtask("1.1")
        text = tasks_index.build(self.fx.root)
        self.assertIn("| E1 | **1. Nom** — l'objectif \\| avec une barre | 2/4 | [README](ch/E1-nom/README.md) |", text)

    def test_idempotent_and_check_with_both_forms(self):
        self.fx.task(10, header(1))
        self.fx.newtask("1.1")
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root)]), 0)
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 0)
        self.fx.newtask("1.2")
        self.assertEqual(tasks_index.main(["--root", str(self.fx.root), "--check"]), 1)


class ChantierIndexTest(unittest.TestCase):
    """ADR 0899 : un index par chantier, vue restreinte de l'index général."""

    def setUp(self):
        self.fx = Fixture()
        other = self.fx.root / "autre" / "E1-nom"
        other.mkdir(parents=True)
        (other / "README.md").write_text(README.format(n=1), encoding="utf-8")
        (self.fx.root / "ch" / "ROADMAP.md").write_text("# Feuille de route\n", encoding="utf-8")
        self.fx.task(1)
        self.fx.task(10, header(1, "livrée"), "Une livrée")
        self.fx.newtask("1.1", new_header(1, "1.1", "en cours"), "Une en cours")
        self.fx.newtask("1.2", new_header(1, "1.2", "abandonnée — doublon"), "Une abandonnée")
        self.fx.newtask("0.1", new_header(1, "0.1", chantier="autre"), "D'un autre chantier", where="autre/E1-nom")

    def tearDown(self):
        self.fx.close()

    def run_main(self, *args):
        """(code, stderr)."""
        err = io.StringIO()
        with contextlib.redirect_stdout(io.StringIO()), contextlib.redirect_stderr(err):
            code = tasks_index.main(["--root", str(self.fx.root), *args])
        return code, err.getvalue()

    def read(self, rel):
        return (self.fx.root / rel).read_text(encoding="utf-8")

    def test_one_index_per_chantier_with_only_its_tasks(self):
        self.assertEqual(self.run_main()[0], 0)
        found = sorted(p.relative_to(self.fx.root).as_posix() for p in self.fx.root.rglob("INDEX.md"))
        self.assertEqual(found, ["INDEX.md", "autre/INDEX.md", "ch/INDEX.md"])
        self.assertNotIn("D'un autre chantier", self.read("ch/INDEX.md"))
        self.assertIn("- [ ] [0.1](E1-nom/0.1-slug.md) — D'un autre chantier · V0", self.read("autre/INDEX.md"))
        self.assertIn("Généré par `tasks_index.py`", "\n".join(self.read("ch/INDEX.md").split("\n")[:5]))

    def test_links_are_relative_to_the_chantier_and_resolve(self):
        self.run_main()
        text = self.read("ch/INDEX.md")
        self.assertIn("- [x] ~~[1.2](E1-nom/1.2-slug.md) — Une abandonnée~~ · V1 — abandonnée : doublon", text)
        self.assertIn("| [README](E1-nom/README.md) |", text)
        links = re.findall(r"\]\(([^)]+)\)", text)
        self.assertIn("../INDEX.md", links)
        for link in links:
            with self.subTest(link=link):
                self.assertTrue((self.fx.root / "ch" / link).is_file())

    def test_roadmap_is_linked_only_when_it_exists(self):
        self.run_main()
        self.assertIn("(ROADMAP.md)", self.read("ch/INDEX.md"))
        self.assertNotIn("ROADMAP.md", self.read("autre/INDEX.md"))

    def test_summary_counts_delivered_and_in_progress_per_step(self):
        self.run_main()
        summary = self.read("ch/INDEX.md").split("## Bilan\n\n")[1].split("\n\n")[0].split("\n")
        self.assertEqual(summary[2:], ["| Chantier — E0 : Nom | 0/0 | 0 |", "| Chantier — E1 : Nom | 1/3 | 1 |",
                                       "| Chantier — E2 : Nom | 0/0 | 0 |", "| **Total** | **1/3** | **1** |"])

    def test_general_index_is_unchanged_by_the_chantier_ones(self):
        before = tasks_index.build(self.fx.root)
        self.run_main()
        self.assertEqual(self.read("INDEX.md"), before)
        self.assertEqual(tasks_index.build(self.fx.root), before)
        self.assertIn("**1 tasks sans en-tête**", before)
        self.assertIn("[1.1](ch/E1-nom/1.1-slug.md)", before)

    def test_check_names_a_stale_or_missing_chantier_index(self):
        self.run_main()
        self.assertEqual(self.run_main("--check"), (0, ""))
        target = self.fx.root / "ch" / "INDEX.md"
        target.write_text("périmé\n", encoding="utf-8")
        code, err = self.run_main("--check")
        self.assertEqual(code, 1)
        self.assertIn("ch/INDEX.md diffère", err)
        self.assertNotIn("autre/INDEX.md", err)
        target.unlink()
        code, err = self.run_main("--check")
        self.assertEqual(code, 1)
        self.assertIn("ch/INDEX.md manque", err)

    def test_check_refuses_an_index_outside_a_chantier(self):
        self.run_main()
        for where in ("notes", "ch/E1-nom"):
            stray = self.fx.root / where / "INDEX.md"
            stray.parent.mkdir(exist_ok=True)
            stray.write_text("x\n", encoding="utf-8")
            code, err = self.run_main("--check")
            self.assertEqual(code, 1)
            self.assertIn(f"{where}/INDEX.md est posé dans un dossier qui n'est pas un chantier", err)
            stray.unlink()


class RepositoryTest(unittest.TestCase):
    """Le dépôt tel qu'il est : ses README d'étape au gabarit, ses INDEX.md à jour."""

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

    def test_wave_tasks_of_e1_are_listed_first_in_tuple_order(self):
        text = tasks_index.build(tasks_index.TASKS_DIR)
        section = text.split("### Phase 3 — E1 : Étage information\n\n")[1].split("\n\n")[0]
        labels = [line.split("](")[0].split("[")[-1] for line in section.split("\n")]
        self.assertEqual(labels[0], "0.1")
        self.assertEqual(labels, sorted(labels, key=tasks_index.number_tuple))
        self.assertGreaterEqual(len(labels), 14)

    def test_repository_indexes_are_up_to_date(self):
        self.assertEqual(tasks_index.check(tasks_index.TASKS_DIR, tasks_index.build_all(tasks_index.TASKS_DIR)), [])


if __name__ == "__main__":
    unittest.main()
