# `tools/rules/cyberpunk/rules.mk` — la RECETTE du règlement Cyberpunk TCG
#
# Chargée par le `Makefile` racine (`make rules-index GAME=cyberpunk`, `make rules-check`), qui ne
# porte que le CONTRAT : il résout `tools/rules/$(GAME)/rules.mk` et ne nomme aucun jeu.
#
# **Elle ne ressemble PAS à celle de Riftbound, et c'est la raison du découpage**
# ([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) — TROIS
# dérivés (le markdown converti du PDF, l'index, les chapitres), leurs gardes, et celle des values :
#
#   - **pas de recensement** (`cite-rulebook`) : rien dans `src/` ne cite un numéro Cyberpunk. Le
#     plugin est « Règlement seul » (`.agent/plugin.md`), aucune règle n'est implémentée, donc un
#     fichier suivi qui compterait les citations compterait zéro et se périmerait seul ;
#   - **pas de normalisation** (`normalize-rulebook`) : « une règle = une ligne » n'est pas la forme
#     de ce document — ses blocs `EXAMPLE:` tiennent sur trois lignes, entre deux règles. Le garde
#     de forme y est la table des **anomalies** que l'index publie, et non un refus ;
#   - **pas d'`impact`** : rien ne cite un numéro, donc rien à croiser avec un diff ;
#   - **une conversion** (`convert-rulebook.py`, depuis la révision « NOV 17, 2026 ») : le PDF suivi
#     est la source, le markdown en DÉRIVE. Elle lit le PDF par `pdftotext` et `pdfinfo` (poppler,
#     sur l'hôte) ; sans eux, elle est sautée et le dit, les deux autres dérivés restant vérifiés.
#     Le texte alternatif des icônes est lu dans le PDF lui-même (`pdf_figures.py`), jamais dans la
#     forme que `pdfinfo` donne à une `Figure` : un désaccord arrête la conversion (ADR 0882) ;
#   - **la FAQ officielle** (`convert-faq.py`, `index-faq.py`, cyberpunk E0/1.2) : son PDF suivi est
#     converti par la même voie, et son index rattache chaque section de carte au corpus suivi
#     (`Cards/cards.json`) — un corpus qui change de nom de carte fait donc rougir l'index ;
#   - **les règles que les values citent** (`check-values.py`, cyberpunk E16/1.2) : la déclaration
#     suivie (`Resources/Values/values.json`) porte l'empreinte du texte de chacune. La garde relit
#     le règlement et n'écrit rien : une règle qui a bougé se relit avant que son empreinte change.
#
# Les chemins y sont relatifs à la RACINE du dépôt : `make -f` ne change pas de répertoire.
.PHONY: rules-index rules-check

CYBERPUNK_RULEBOOK_PDF ?= src/Plugin/CyberpunkTCG/document/RULECyberpunkTCG_EN_2026-11-17.pdf
CYBERPUNK_RULEBOOK ?= src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md
CYBERPUNK_RULES_INDEX ?= src/Plugin/CyberpunkTCG/document/RULES_INDEX.md
CYBERPUNK_RULES_INDEX_TITLE ?= Index du règlement Cyberpunk TCG
CYBERPUNK_RULES_SECTIONS ?= src/Plugin/CyberpunkTCG/document/sections
CYBERPUNK_FAQ_PDF ?= src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN_2026-11-09.pdf
CYBERPUNK_FAQ ?= src/Plugin/CyberpunkTCG/document/FAQ_Cyberpunk_TCG_EN.md
CYBERPUNK_FAQ_INDEX ?= src/Plugin/CyberpunkTCG/document/FAQ_INDEX.md
CYBERPUNK_CARDS ?= src/Plugin/CyberpunkTCG/Cards/cards.json
CYBERPUNK_VALUES ?= src/Plugin/CyberpunkTCG/Resources/Values/values.json
CYBERPUNK_VALUES_DOCUMENT ?= src/Plugin/CyberpunkTCG/document/values/README.md
CYBERPUNK_POPPLER := $(and $(shell command -v pdftotext 2>/dev/null),$(shell command -v pdfinfo 2>/dev/null))

## rules-index: Convert the PDF, then regenerate the index and the per-chapter split
#
# Les trois dérivés sont sous la même cible parce qu'ils dérivent du MÊME document et se périment
# ensemble : un règlement installé sans régénérer l'un d'eux laisse un fichier suivi décrire une
# révision qui n'existe plus. La conversion passe la première : l'index lit ce qu'elle écrit.
rules-index:
ifeq ($(CYBERPUNK_POPPLER),)
	@echo "cyberpunk : pdftotext/pdfinfo absents — la conversion du PDF n'est pas rejouée."
else
	@python3 tools/rules/cyberpunk/convert-rulebook.py $(CYBERPUNK_RULEBOOK_PDF) \
		--output $(CYBERPUNK_RULEBOOK) --write
	@python3 tools/rules/cyberpunk/convert-faq.py $(CYBERPUNK_FAQ_PDF) --output $(CYBERPUNK_FAQ) --write
endif
	@python3 tools/rules/cyberpunk/index-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_INDEX) --title "$(CYBERPUNK_RULES_INDEX_TITLE)" --write
	@python3 tools/rules/cyberpunk/split-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_SECTIONS) --write
	@python3 tools/rules/cyberpunk/index-faq.py $(CYBERPUNK_FAQ) --cards $(CYBERPUNK_CARDS) \
		--output $(CYBERPUNK_FAQ_INDEX) --write

## rules-check: The guards — conversion, index, chapters, the rules the values cite, and the tools' tests
#
#   convert-rulebook --check -> le markdown est-il ENCORE la conversion du PDF suivi ? Une retouche
#                              à la main du document le fait rougir : elle se fait dans le
#                              convertisseur, nommée, ou pas du tout.
#   index-rulebook --check  -> l'index correspond-il ENCORE au document ? Un index par numéro de
#                              règle ne se périme pas en silence, mais il se périme.
#   split-rulebook --check  -> le découpage aussi, et il pose UNE question de plus : un fichier EN
#                              TROP, qu'un chapitre retiré du document laisserait derrière lui.
#   check-values            -> chaque règle que les values citent dit-elle ENCORE la même chose, sous
#                              le même numéro ? Renumérotée, réécrite et disparue ont chacune leur
#                              message.
#   unittest                -> la grammaire lit-elle toujours les mêmes comptes ? Ce sont des
#                              MESURES du document (11 chapitres, 619 règles, 70 renvois) et pas
#                              des seuils : elles bougeront à la révision suivante, et c'est
#                              exactement ce qu'un test doit faire remarquer.
#
# **`--strict` n'est PAS branché et ne le sera pas** : le document PORTE des anomalies (cinq
# phrases sans numéro sous les sous-titres de la phase principale), publiées dans l'index. Les refuser rendrait cette garde rouge en permanence, pour un
# défaut que le générateur n'a pas le droit de corriger — il lit `document/`, il n'y écrit jamais.
rules-check:
ifeq ($(CYBERPUNK_POPPLER),)
	@echo "cyberpunk : pdftotext/pdfinfo absents — la conversion n'est pas vérifiée (--check sauté)."
else
	@python3 tools/rules/cyberpunk/convert-rulebook.py $(CYBERPUNK_RULEBOOK_PDF) \
		--output $(CYBERPUNK_RULEBOOK) --check
	@python3 tools/rules/cyberpunk/convert-faq.py $(CYBERPUNK_FAQ_PDF) --output $(CYBERPUNK_FAQ) --check
endif
	@python3 tools/rules/cyberpunk/index-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_INDEX) --title "$(CYBERPUNK_RULES_INDEX_TITLE)" --check
	@python3 tools/rules/cyberpunk/split-rulebook.py $(CYBERPUNK_RULEBOOK) \
		--output $(CYBERPUNK_RULES_SECTIONS) --check
	@python3 tools/rules/cyberpunk/index-faq.py $(CYBERPUNK_FAQ) --cards $(CYBERPUNK_CARDS) \
		--output $(CYBERPUNK_FAQ_INDEX) --check
	@python3 tools/rules/cyberpunk/check-values.py $(CYBERPUNK_RULEBOOK) \
		--values $(CYBERPUNK_VALUES) --document $(CYBERPUNK_VALUES_DOCUMENT)
	@python3 -m unittest discover -s tools/rules/cyberpunk -p 'test_*.py'
