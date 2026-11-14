# `tools/rules/onepiece/rules.mk` — la RECETTE du règlement One Piece Card Game
#
# Chargée par le `Makefile` racine (`make rules-index GAME=onepiece`, `make rules-check`), qui ne
# porte que le CONTRAT : il résout `tools/rules/$(GAME)/rules.mk` et ne nomme aucun jeu. Elle
# n'importe rien de l'outillage d'un autre plugin
# ([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
#
# **Elle est née avec le premier outil et a grandi avec les suivants.** TROIS dérivés — le markdown
# converti du PDF officiel, `OnePiece_Regles_completes_fr_FR.md`, l'index par numéro qui en dérive,
# `RULES_INDEX.md` (task E0/2.3), et le découpage par chapitre, `sections/` (task E0/2.4) — et
# quatre gardes.
#
# Ce qu'elle ne portera pas tant que rien ne le demande : `diff` et `impact` (aucune seconde
# révision n'existe), le recensement des citations (rien dans `src/` ne cite encore un numéro de
# ce règlement).
#
# **La conversion lit le PDF, donc demande `pdftotext`** (poppler). Sans lui, la conversion n'est
# ni rejouée ni vérifiée — et la recette le DIT plutôt que de passer en silence. Les tests du
# dossier tournent quand même : ceux qui lisent le PDF se sautent eux-mêmes en le disant.
#
# Les chemins y sont relatifs à la RACINE du dépôt : `make -f` ne change pas de répertoire.
.PHONY: rules-index rules-check

ONEPIECE_RULEBOOK_PDF ?= src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR_1.2.1.pdf
ONEPIECE_RULEBOOK ?= src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md
ONEPIECE_RULES_INDEX ?= src/Plugin/OnePieceCardGame/document/RULES_INDEX.md
ONEPIECE_RULES_INDEX_TITLE ?= Index du règlement One Piece Card Game
ONEPIECE_SECTIONS ?= src/Plugin/OnePieceCardGame/document/sections
ONEPIECE_PDFTOTEXT := $(shell command -v pdftotext 2>/dev/null)

## rules-index: Re-run the PDF → markdown conversion, then the index and the chapters derived from the markdown
#
# L'index et les chapitres se régénèrent même sans `pdftotext` : ils dérivent du markdown SUIVI, pas du PDF.
rules-index:
ifeq ($(ONEPIECE_PDFTOTEXT),)
	@echo "onepiece : pdftotext absent — la conversion du PDF n'est pas rejouée."
else
	@python3 tools/rules/onepiece/convert-rulebook.py $(ONEPIECE_RULEBOOK_PDF) \
		--output $(ONEPIECE_RULEBOOK) --write
endif
	@python3 tools/rules/onepiece/index-rulebook.py $(ONEPIECE_RULEBOOK) \
		--output $(ONEPIECE_RULES_INDEX) --title "$(ONEPIECE_RULES_INDEX_TITLE)" --write
	@python3 tools/rules/onepiece/split-rulebook.py $(ONEPIECE_RULEBOOK) \
		--output $(ONEPIECE_SECTIONS) --write

## rules-check: The four guards — the conversion, the index, the chapters, and the tools' tests
#
#   convert-rulebook --check -> le markdown suivi est-il ENCORE ce que le PDF rend, octet pour
#                               octet ? Plus rien ne lit le PDF après la conversion : c'est la
#                               seule garde qui relie la source officielle au fichier qu'on lit.
#   index-rulebook --check   -> l'index suivi est-il ENCORE ce que le markdown rend ? Une entrée
#                               gagnée ou perdue le fait rougir, et il dit ce qui a bougé.
#   split-rulebook --check   -> chaque chapitre de `sections/` est-il ENCORE la copie mot pour mot
#                               du sien ? Il nomme un fichier périmé, manquant ou en trop.
#   unittest                 -> les MESURES du document (11 chapitres, 485 entrées, 5 numéros hors
#                               forme publiés) et pas des seuils : elles bougeront à la révision
#                               suivante, et c'est ce qu'un test doit faire remarquer.
rules-check:
ifeq ($(ONEPIECE_PDFTOTEXT),)
	@echo "onepiece : pdftotext absent — la conversion n'est pas vérifiée (--check sauté)."
else
	@python3 tools/rules/onepiece/convert-rulebook.py $(ONEPIECE_RULEBOOK_PDF) \
		--output $(ONEPIECE_RULEBOOK) --check
endif
	@python3 tools/rules/onepiece/index-rulebook.py $(ONEPIECE_RULEBOOK) \
		--output $(ONEPIECE_RULES_INDEX) --title "$(ONEPIECE_RULES_INDEX_TITLE)" --check
	@python3 tools/rules/onepiece/split-rulebook.py $(ONEPIECE_RULEBOOK) \
		--output $(ONEPIECE_SECTIONS) --check
	@python3 -m unittest discover -s tools/rules/onepiece -p 'test_*.py'
