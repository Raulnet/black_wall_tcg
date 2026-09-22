# `tools/rules/riftbound/rules.mk` — la RECETTE du règlement Riftbound
#
# Chargée par le `Makefile` racine (`make rules-index GAME=riftbound`, `make rules-check`), qui
# ne porte que le CONTRAT : il résout `tools/rules/$(GAME)/rules.mk` et ne nomme aucun jeu.
# Ce que cette recette fait n'est PAS ce que fait celle d'un autre plugin, et c'est la raison
# du découpage ([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md))
# — ici trois dérivés et cinq gardes, ailleurs deux dérivés et trois gardes.
#
# Les chemins y sont relatifs à la RACINE du dépôt : `make -f` ne change pas de répertoire.
.PHONY: rules-index rules-check rules-diff rules-impact rules-convert moteur-index moteur-check

## rules-index: Regenerate the derived files of the rulebook (index + sections + citation census)
#
# ---- Les deux cibles du RÈGLEMENT tournent sur l'HÔTE, et c'est le seul endroit du Makefile
#      qui le fasse ------------------------------------------------------------------------
#
# `tools/rules/*.py` est du Python 3 de la bibliothèque standard : aucune dépendance, aucune
# base, aucun corpus. Le conteneur `php` n'a pas d'interpréteur Python et n'a aucune raison
# d'en avoir un — le règlement est un FICHIER, pas une donnée d'application. Ces deux cibles
# sont donc les seules à ne pas passer par `docker compose exec` ; tout ce qui touche à `src/`
# continue de tourner dans le conteneur, pour la raison écrite sur `make test`.
#
# L'index est DÉRIVÉ : il se régénère, il ne se corrige pas à la main. Son en-tête le dit et
# recopie la commande qui l'a produit, `--title` compris — une commande imprimée qui ne
# reproduirait pas le fichier ferait rougir `--check` chez qui la recopie.
RULEBOOK ?= src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md
RULES_INDEX ?= src/Plugin/Riftbound/document/RULES_INDEX.md
RULES_INDEX_TITLE ?= Index du règlement Riftbound
#
# ---- ELLE ÉCRIT TROIS DÉRIVÉS, et les deux autres ne sont pas des index -----------------
#
# `docs/rules-citations.md` est le RECENSEMENT (task-47) : quel numéro de règle ce dépôt
# cite, où, et de quelle nature. Il est suivi dans git pour la raison de
# `resources/deck-baseline/` — ce qui compte n'est pas son contenu mais qu'il BOUGE : une
# citation vers un numéro inexistant rougit au commit, pas au prochain Set.
#
# `document/sections/` est le règlement DÉCOUPÉ, une section par fichier (task-45, ⚖️ n°1
# rouvert le 2026-08-29). Il ne remplace pas le `grep` par numéro, qui reste le premier accès :
# il BORNE l'accident. Un `Read` du document entier coûte ~35 k tokens à un agent, un fichier de
# section ~700 — et il ouvre la lecture directe quand on connaît le chapitre sans le numéro.
# Le document d'origine ne bouge pas d'un caractère : le parseur PHP continue de lire le fichier
# unique.
#
# Les trois sont sous la même cible parce qu'ils dérivent du MÊME document et se périment
# ensemble : un règlement installé sans régénérer l'un des trois laisse un fichier suivi
# décrire une révision qui n'existe plus.
RULES_CITATIONS ?= docs/rules-citations.md
RULES_SECTIONS ?= src/Plugin/Riftbound/document/sections

rules-index: ## Regenerate the rule index, the sections and the citation census
	@python3 tools/rules/riftbound/index-rulebook.py $(RULEBOOK) --output $(RULES_INDEX) \
		--title "$(RULES_INDEX_TITLE)" --write
	@python3 tools/rules/riftbound/split-rulebook.py $(RULEBOOK) --output $(RULES_SECTIONS) --write
	@python3 tools/rules/riftbound/cite-rulebook.py --rulebook $(RULEBOOK) \
		--output $(RULES_CITATIONS) --write

## rules-check: The five guards — index, sections, census, document shape, and the tests
#
# Cinq questions, et aucune n'est celle des quatre autres :
#   index-rulebook --check     -> l'index correspond-il ENCORE au règlement ? C'est le contrôle
#                                 que l'index d'avant la task-45 n'avait pas : il indexait par
#                                 numéro de LIGNE, donc il se périmait sans aucun signal.
#   split-rulebook --check     -> le découpage par section correspond-il encore ? Il pose DEUX
#                                 questions que les autres ne posent pas : un fichier périmé, et
#                                 un fichier EN TROP — une section retirée du règlement laisse
#                                 derrière elle un fichier qui se lit comme une section courante.
#   normalize-rulebook --check -> le document est-il UNE RÈGLE = UNE LIGNE ? Un règlement coupé
#                                 au saut de page rend des règles tronquées à `grep` comme au
#                                 parseur PHP, et c'est ce que l'index promet qu'un numéro
#                                 ramène en entier.
#   cite-rulebook --check      -> le RECENSEMENT correspond-il encore au dépôt ? C'est le
#                                 seul des cinq qui porte sur ce que le dépôt ÉCRIT et non sur
#                                 `document/` : une citation ajoutée, retirée ou déplacée
#                                 change le fichier suivi, et un numéro cité qui n'existe
#                                 pas s'y publie avec son fichier et sa ligne.
#   unittest                   -> le générateur indexe-t-il toujours les mêmes entrées, et le
#                                 diff voit-il toujours un décalage ? La fixture de l'index est
#                                 une COPIE de l'index d'avant, pas une relecture de celui-ci ;
#                                 celles du diff sont deux règlements SYNTHÉTIQUES, parce qu'une
#                                 renumérotation n'existe pas dans le corpus suivi et qu'il faut
#                                 donc la fabriquer pour l'éprouver.
#
# ⚠️ ELLE NE REJOINT AUCUN AGRÉGAT, et c'est nommé plutôt que subi : ce Makefile n'a que DEUX
# cibles d'agrégat, et aucune ne convient. `make js` enchaîne `js-check` et `js-test`, donc les
# deux étages gratuits du JAVASCRIPT — y ajouter le règlement rendrait son propre nom faux.
# `make ast-report` écrit en toutes lettres « *this is a report, not a gate* » et n'échoue sur
# rien ; y poser un contrôle qui SORT en erreur changerait le contrat de la cible pour tous ses
# autres appelants. `rules-check` est donc au règlement ce que `make js` est au JavaScript :
# l'agrégat gratuit d'un domaine, à lancer avant un merge qui touche `document/` — ou, depuis
# la task-47, avant un merge qui ajoute une citation de règle, c'est-à-dire presque tous.
rules-check: ## Check the index, the sections, the census, the shape, and the tools' tests
	@python3 tools/rules/riftbound/index-rulebook.py $(RULEBOOK) --output $(RULES_INDEX) \
		--title "$(RULES_INDEX_TITLE)" --check
	@python3 tools/rules/riftbound/split-rulebook.py $(RULEBOOK) --output $(RULES_SECTIONS) --check
	@python3 tools/rules/riftbound/normalize-rulebook.py $(RULEBOOK) --check
	@python3 tools/rules/riftbound/cite-rulebook.py --rulebook $(RULEBOOK) \
		--output $(RULES_CITATIONS) --check
	@python3 -m unittest discover -s tools/rules/riftbound -p 'test_*.py'

## rules-diff: Compare two numbered rulebooks by rule NUMBER (usage: make rules-diff OLD=… NEW=…)
#
# La question qu'aucun autre outil ne pose : **quels numéros ont changé de sens ?** Ce dépôt cite
# des centaines de numéros de règles dans les docblocks du plugin, les `.agent/*.md` et les
# dossiers de task ; une révision qui insère une règle et décale `432 → 433` rend chaque citation
# fausse **sans qu'une ligne ne plante** — `grep -nE "^432\."` rend toujours du texte.
#
# Sur l'HÔTE comme `rules-index` et `rules-check`, et pour la même raison : un règlement est un
# FICHIER, pas une donnée d'application.
#
#   --format=md    un tableau à coller dans la task qui accompagnera le Set (le défaut)
#   --format=json  la même chose pour un consommateur — la task-47 y lira les numéros touchés
#
# `OLD` par défaut est le règlement suivi, donc `make rules-diff NEW=candidat.md` répond à la
# seule question qui compte à l'arrivée d'un PDF : qu'est-ce qui a bougé depuis ce qu'on cite ?
RULES_DIFF_OLD ?= $(RULEBOOK)
rules-diff: ## Diff two rulebooks by rule number (usage: make rules-diff NEW=candidat.md [OLD=…])
	@test -n "$(NEW)" || { echo "ECHEC : make rules-diff NEW=chemin.md [OLD=chemin.md]"; exit 2; }
	@python3 tools/rules/riftbound/diff-rulebook.py $(if $(OLD),$(OLD),$(RULES_DIFF_OLD)) $(NEW) \
		$(if $(FORMAT),--format=$(FORMAT)) $(if $(OUTPUT),--output=$(OUTPUT))

## rules-impact: Cross a rulebook diff with the citation census (usage: make rules-impact NEW=… DATE=…)
#
# L'étape 5 du runbook (`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement »), et la
# seule qui réponde à « qu'est-ce qu'il faut relire AVANT d'importer ». `rules-diff` dit ce qui a
# changé dans le règlement, `docs/rules-citations.md` dit qui cite quoi ; ce croisement dit ce que
# la révision touche, par NATURE — un `sed` proposé pour le documentaire, une ligne de task pour le
# structurel, une note datée pour l'historique.
#
# **`DATE` est obligatoire et jamais implicite** : le rapport s'appelle
# `docs/rules-impact-AAAA-MM-JJ.md` et il est destiné à être suivi. Un `date.today()` ferait qu'un
# même rejeu produise deux fichiers à deux jours d'écart — la discipline de `derivedAt` dans les
# `.playbook.json`, appliquée à un rapport.
#
# Sur l'HÔTE comme les trois autres cibles du règlement, et pour la même raison.
rules-impact: ## Cross a rulebook diff with the citation census (NEW=… DATE=… [SET=…] [OLD=…])
	@test -n "$(NEW)" || { echo "ECHEC : make rules-impact NEW=chemin.md DATE=AAAA-MM-JJ"; exit 2; }
	@test -n "$(DATE)" || { echo "ECHEC : DATE=AAAA-MM-JJ est obligatoire (jamais implicite)"; exit 2; }
	@python3 tools/rules/riftbound/impact-rulebook.py $(if $(OLD),$(OLD),$(RULES_DIFF_OLD)) $(NEW) \
		--date $(DATE) --set "$(if $(SET),$(SET),sans nom)" \
		--output $(if $(OUTPUT),$(OUTPUT),docs/rules-impact-$(DATE).md)

## rules-convert: Convert a rulebook PDF to the Markdown shape this repo reads (usage: make rules-convert PDF=…)
#
# ---- LA SEULE CIBLE DU RÈGLEMENT QUI ENTRE DANS UN CONTENEUR, et le motif est nommé --------
#
# `rules-index`, `rules-check` et `rules-diff` tournent sur l'HÔTE parce qu'un règlement est un
# FICHIER et que Python 3 standard suffit à le lire. Lire un **PDF** ne s'en déduit pas : la
# bibliothèque standard n'a aucun lecteur, et l'hôte n'a pas de quoi en installer un sans qu'on
# le lui demande. La conversion passe donc par le conteneur `node`, celui de `make js-*` — et
# elle est la seule étape de ce domaine à le faire, les quatre suivantes revenant sur l'hôte.
#
# `@opendocsg/pdf2md` est le fork npm de `jzillmann/pdf-to-markdown`, c'est-à-dire la
# bibliothèque QUI A PRODUIT le `.md` suivi (par son site https://pdf2md.morethan.io/) — le
# choix n'est donc pas un pari : c'est le même outil, rendu scriptable. Ce qu'il rend est mesuré
# dans `tools/rules/riftbound/README.md`, artefact par artefact.
#
# `npm ci` À CHAQUE PASSAGE, et c'est délibéré : cette commande tourne deux fois par an, le lock
# est SUIVI (5 paquets), et une installation systématique est ce qui garantit que deux
# conversions à six mois d'écart emploient la même version. `tools/rules/riftbound/package.json` est un
# SECOND point npm et non une ligne de plus dans `tests/js/` : ce dernier se décrit lui-même
# comme « Playwright et rien d'autre », et un lecteur de PDF n'a rien à faire dans l'installation
# de l'outillage de test.
#
# LES CINQ ÉTAPES, dans l'ordre, et chacune peut refuser :
#   1. pdf2md               le PDF -> markdown brut (`$(OUT).raw.md`, gardé pour être relu)
#   2. convert-rulebook     les marques du convertisseur retirées, chacune COMPTÉE
#   3. normalize --write    une règle = une ligne (les coupures de page recollées)
#   4. normalize --check    le point fixe : le document est-il DÉJÀ en forme ? (rouge = on s'arrête)
#   5. index-rulebook       l'index de PRÉVISUALISATION, `--strict` : 0 ligne de forme inattendue
#
# ⚠️ ELLE REFUSE D'ÉCRIRE DANS `document/`, et c'est le runbook tenu par la commande plutôt que
# par une phrase : le diff de l'étape suivante a besoin des DEUX documents, donc un candidat qui
# écraserait le `.md` suivi détruirait la moitié « avant » de la seule mesure qui compte.
#
# L'UID est LU ICI et non emprunté au bloc JS : cette recette est chargée par `make -f` depuis
# la racine (task-108), donc les variables du `Makefile` racine ne lui sont pas visibles. `id -u`
# n'est pas une décision, c'est une lecture — la recopier ne crée aucune seconde vérité.
RULES_CONVERT_OUT ?= var/rules-convert/candidate.md
RULES_CONVERT_RUN := HOST_UID=$(shell id -u) HOST_GID=$(shell id -g) docker compose run --rm \
	-e HOME=/tmp -w /app/tools/rules/riftbound node
rules-convert: ## Convert a rulebook PDF into this repo's Markdown shape (PDF=… [OUT=…])
	@test -n "$(PDF)" || { echo "ECHEC : make rules-convert PDF=chemin.pdf [OUT=chemin.md]"; exit 2; }
	@case "$(if $(OUT),$(OUT),$(RULES_CONVERT_OUT))" in \
		*/document/*) echo "REFUS : OUT ne peut pas viser document/ — le diff a besoin des DEUX"; \
			echo "         documents, donc le candidat vit dans var/ jusqu'à l'étape 4."; exit 2;; \
	esac
	@mkdir -p $(dir $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)))
	$(RULES_CONVERT_RUN) sh -c 'npm ci --no-audit --no-fund --silent \
		&& node convert.mjs /app/$(PDF) /app/$(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)).raw.md'
	@python3 tools/rules/riftbound/convert-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)).raw.md \
		--output $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT))
	@python3 tools/rules/riftbound/normalize-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)) --write
	@python3 tools/rules/riftbound/normalize-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)) --check
	@python3 tools/rules/riftbound/index-rulebook.py $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)) \
		--output $(if $(OUT),$(OUT),$(RULES_CONVERT_OUT)).index.md \
		--title "$(RULES_INDEX_TITLE)" --write --strict
	@echo ""
	@echo "Forme OK. Étape suivante — le DIFF, qui a besoin des deux documents :"
	@echo "  make rules-diff NEW=$(if $(OUT),$(OUT),$(RULES_CONVERT_OUT))"

## moteur-index: Regenerate the ANCHOR index of the Riftbound engine doctrine (task-146, ADR 0076)
#
# La doctrine du moteur Riftbound vit sous `src/Plugin/Riftbound/.agent/moteur/`, UN FICHIER PAR
# MÉCANIQUE, et n'est `@`-importée par personne : elle se consulte PAR ANCRE, jamais entière — le
# mécanisme du règlement appliqué à la doctrine. `MOTEUR_INDEX.md` en est le point d'entrée, et il
# est DÉRIVÉ comme `RULES_INDEX.md` : une ligne par ancre et par titre `###`, le fichier qui la porte,
# ce que la section annonce et les numéros de règle cités dans son bloc — filtrés par le règlement
# (`--numbered`), donc un compte (« 461 offerts ») n'y passe pas pour une règle.
#
# L'OUTIL est générique (`tools/docs/anchor_index.py`, il lit n'importe quel Markdown) ; CETTE
# recette est Riftbound parce qu'elle nomme le répertoire, le titre et le règlement (ADR 0064).
# Sur l'HÔTE, pour la raison des cibles du règlement : c'est un fichier, pas une donnée.
MOTEUR_DIR ?= src/Plugin/Riftbound/.agent/moteur
MOTEUR_INDEX ?= src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md
MOTEUR_INDEX_TITLE ?= Index du moteur Riftbound
MOTEUR_INDEX_RUN = python3 tools/docs/anchor_index.py $(MOTEUR_DIR) --output $(MOTEUR_INDEX) \
	--title "$(MOTEUR_INDEX_TITLE)" --numbered $(RULEBOOK)
moteur-index: ## Regenerate src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md
	@$(MOTEUR_INDEX_RUN) --write

## moteur-check: Fail when MOTEUR_INDEX.md no longer matches the files of moteur/
moteur-check: ## Check that the engine anchor index matches its files
	@$(MOTEUR_INDEX_RUN) --check
