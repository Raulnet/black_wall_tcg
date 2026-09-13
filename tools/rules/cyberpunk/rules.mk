# `tools/rules/cyberpunk/rules.mk` — la RECETTE du règlement Cyberpunk TCG
#
# Chargée par le `Makefile` racine (`make rules-index GAME=cyberpunk`, `make rules-check`), qui ne
# porte que le CONTRAT : il résout `tools/rules/$(GAME)/rules.mk` et ne nomme aucun jeu.
#
# **Elle ne ressemble PAS à celle de Riftbound, et c'est la raison du découpage**
# ([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) — DEUX
# dérivés et TROIS gardes, là où l'autre en a trois et cinq :
#
#   - **pas de recensement** (`cite-rulebook`) : rien dans `src/` ne cite un numéro Cyberpunk. Le
#     plugin est « Règlement seul » (`.agent/plugin.md`), aucune règle n'est implémentée, donc un
#     fichier suivi qui compterait les citations compterait zéro et se périmerait seul ;
#   - **pas de normalisation** (`normalize-rulebook`) : « une règle = une ligne » n'est pas la forme
#     de ce document — ses blocs `EXAMPLE:` tiennent sur trois lignes, entre deux règles. Le garde
#     de forme y est la table des **anomalies** que l'index publie, et non un refus ;
#   - **pas de `diff`, pas d'`impact`, pas de `convert`** : aucune seconde révision n'existe, donc
#     rien à comparer, et rien ne cite un numéro donc rien à croiser. Le jour où un PDF suivant
#     arrivera, ils s'écriront **ici** et n'importeront rien de l'autre plugin.
#
# Les chemins y sont relatifs à la RACINE du dépôt : `make -f` ne change pas de répertoire.
.PHONY: rules-index rules-check

CYBERPUNK_RULEBOOK ?= src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md
CYBERPUNK_RULES_INDEX ?= src/Plugin/CyberpunkTCG/document/RULES_INDEX.md
CYBERPUNK_RULES_INDEX_TITLE ?= Index du règlement Cyberpunk TCG
CYBERPUNK_RULES_SECTIONS ?= src/Plugin/CyberpunkTCG/document/sections

## rules-index: Regenerate the index and the per-chapter split
#
# Les deux dérivés sont sous la même cible parce qu'ils dérivent du MÊME document et se périment
# ensemble : un règlement installé sans régénérer l'un des deux laisse un fichier suivi décrire une
# révision qui n'existe plus.
rules-index:
	@python3 tools/rules/cyberpunk/index-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_INDEX) --title "$(CYBERPUNK_RULES_INDEX_TITLE)" --write
	@python3 tools/rules/cyberpunk/split-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_SECTIONS) --write

## rules-check: The three guards — index, chapters, and the tools' tests
#
#   index-rulebook --check  -> l'index correspond-il ENCORE au document ? Un index par numéro de
#                              règle ne se périme pas en silence, mais il se périme.
#   split-rulebook --check  -> le découpage aussi, et il pose UNE question de plus : un fichier EN
#                              TROP, qu'un chapitre retiré du document laisserait derrière lui.
#   unittest                -> la grammaire lit-elle toujours les mêmes comptes ? Ce sont des
#                              MESURES du document (11 chapitres, 603 règles, 63 renvois) et pas
#                              des seuils : elles bougeront à la révision suivante, et c'est
#                              exactement ce qu'un test doit faire remarquer.
#
# **`--strict` n'est PAS branché et ne le sera pas** : le document PORTE quatorze anomalies de
# conversion, publiées dans l'index. Les refuser rendrait cette garde rouge en permanence, pour un
# défaut que le générateur n'a pas le droit de corriger — il lit `document/`, il n'y écrit jamais.
rules-check:
	@python3 tools/rules/cyberpunk/index-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_INDEX) --title "$(CYBERPUNK_RULES_INDEX_TITLE)" --check
	@python3 tools/rules/cyberpunk/split-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_SECTIONS) --check
	@python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
