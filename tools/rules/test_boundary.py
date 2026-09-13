#!/usr/bin/env python3
"""LA FRONTIÈRE : un plugin ne partage aucun outil avec un autre — tenue DANS LES DEUX SENS.

C'est l'[ADR 0064] écrit en test plutôt qu'en phrase. Ce qui se partage vit au Core, par une
interface ; ici l'interface est le **contrat** `make rules-index GAME=…` / `make rules-check`, et
rien d'autre. Deux plugins qui partageraient une fonction en partageraient la dérive, et le premier
cadrage de la task-108 proposait exactement ça — un générateur Cyberpunk important celui de
Riftbound sous des cibles communes.

**Ce test vit à la RACINE de `tools/rules/` et pas dans un plugin**, parce qu'il n'appartient à
aucun des deux : c'est la garde du contrat. Le `Makefile` racine le lance AVANT de boucler sur les
recettes, donc un import fautif rougit même si les deux plugins sont verts chacun de leur côté.

La lecture est celle du garde qui tient `EffectExecutor` à l'écart de `Cleanup` : on lit le
**fichier source** plutôt qu'un module importé — un import indirect passerait sous le radar d'une
inspection de `sys.modules`.

**Ce qui est lu est le CODE et jamais la prose**, et la distinction a été payée en écrivant ce
test : le docstring du générateur Cyberpunk nomme `tools/rules/riftbound/` pour dire qu'il n'en
importe rien, et c'est exactement ce qu'on lui demande d'écrire. Un garde qui refuserait la phrase
forcerait à taire la frontière dans le fichier qui la tient. Sont donc examinés les **imports** et
les **chaînes non-docstring** d'un `.py` (`sys.path.insert(0, …)`, `__import__('…')` en sont), et
les lignes **non commentées** d'un `.mk` ou d'un `.mjs`.

    python3 tools/rules/test_boundary.py

[ADR 0064]: ../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import ast
import os
import unittest

HERE = os.path.dirname(os.path.abspath(__file__))

# Les extensions qui portent du CODE ou une RECETTE. Un `.md` est exclu : un README a le droit de
# nommer l'autre plugin pour dire qu'il n'en dépend pas, et c'est même ce qu'on lui demande.
CODE = ('.py', '.mk', '.mjs')


def plugins() -> list[str]:
    """Les dossiers d'outillage — lus, jamais énumérés : un `tools/rules/magic/` déposé demain
    entre ici sans qu'on écrive une ligne."""
    return sorted(
        name for name in os.listdir(HERE)
        if os.path.isdir(os.path.join(HERE, name)) and not name.startswith(('.', '__'))
    )


def sources(plugin: str) -> list[str]:
    out = []
    for root, directories, files in os.walk(os.path.join(HERE, plugin)):
        directories[:] = [d for d in directories if d not in ('__pycache__', 'node_modules')]
        out.extend(os.path.join(root, name) for name in files if name.endswith(CODE))

    return sorted(out)


def docstrings(tree: ast.AST) -> set[int]:
    """Les identités des nœuds de chaîne qui sont des DOCSTRINGS — la prose d'un fichier."""
    out = set()
    for node in ast.walk(tree):
        if isinstance(node, (ast.Module, ast.ClassDef, ast.FunctionDef, ast.AsyncFunctionDef)):
            body = getattr(node, 'body', [])
            if body and isinstance(body[0], ast.Expr) and isinstance(body[0].value, ast.Constant) \
                    and isinstance(body[0].value.value, str):
                out.add(id(body[0].value))

    return out


def code_of(path: str) -> str:
    """Ce qu'un fichier EXÉCUTE, la prose retirée."""
    with open(path, encoding='utf-8') as handle:
        content = handle.read()

    if not path.endswith('.py'):
        marker = '#' if path.endswith('.mk') else '//'

        return '\n'.join(line for line in content.split('\n')
                         if not line.strip().startswith(marker))

    tree = ast.parse(content)
    prose = docstrings(tree)
    pieces: list[str] = []
    for node in ast.walk(tree):
        if isinstance(node, ast.Import):
            pieces.extend(alias.name for alias in node.names)
        elif isinstance(node, ast.ImportFrom):
            pieces.append(node.module or '')
        elif isinstance(node, ast.Constant) and isinstance(node.value, str) \
                and id(node) not in prose:
            pieces.append(node.value)

    return '\n'.join(pieces)


class BoundaryTest(unittest.TestCase):
    """Aucun fichier de code d'un plugin ne nomme le dossier d'un autre."""

    def test_at_least_two_plugins_are_compared(self):
        """Sinon ce test serait vert par vacuité — la façon dont une garde cesse de garder."""
        self.assertGreaterEqual(len(plugins()), 2, plugins())

    def test_no_plugin_reaches_into_another(self):
        found = plugins()
        for plugin in found:
            others = [name for name in found if name != plugin]
            for path in sources(plugin):
                content = code_of(path)
                for other in others:
                    self.assertNotIn(
                        f'tools/rules/{other}', content,
                        f'{os.path.relpath(path, HERE)} nomme l\'outillage de « {other} » : '
                        'un plugin ne partage aucun outil avec un autre (ADR 0064).')
                    self.assertNotIn(
                        f'rules.{other}', content,
                        f'{os.path.relpath(path, HERE)} importe « {other} ».')

    def test_each_plugin_carries_its_own_recipe(self):
        """Le contrat que le `Makefile` racine résout : `tools/rules/$(GAME)/rules.mk`.

        Un dossier sans recette est invisible à `make rules-check`, donc un outillage qu'aucune
        garde ne vérifie — ce qui est pire qu'un outillage absent.
        """
        for plugin in plugins():
            self.assertTrue(
                os.path.isfile(os.path.join(HERE, plugin, 'rules.mk')),
                f'{plugin} n\'a pas de rules.mk — `make rules-check` ne le verrait pas.')

    def test_each_recipe_declares_the_two_contract_targets(self):
        for plugin in plugins():
            with open(os.path.join(HERE, plugin, 'rules.mk'), encoding='utf-8') as handle:
                content = handle.read()
            for target in ('rules-index:', 'rules-check:'):
                self.assertIn(target, content, f'{plugin}/rules.mk doit porter `{target}`.')


if __name__ == '__main__':
    # Verbosité PAR DÉFAUT, à la différence des tests d'un plugin : ce fichier est lancé
    # directement par `make rules-check`, et quatre lignes de titres y noieraient les deux
    # recettes qui suivent.
    unittest.main()
