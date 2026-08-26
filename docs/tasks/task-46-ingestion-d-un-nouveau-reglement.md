# Task 46 — Ingérer un nouveau règlement : le chemin PDF → document → diff → base, répétable

**Cadrée le 2026-08-26.** Hors série, **préparatoire** : un nouveau Set Riftbound sort dans environ
deux mois (≈ fin octobre 2026) avec un nouveau PDF de règles. Aujourd'hui l'ingestion d'un règlement
est un savoir-faire **non écrit** : la conversion PDF → Markdown a été faite hors dépôt, la
normalisation existe (`normalize-rulebook.py`), l'import en base existe (`riftbound:rules:import`),
mais rien ne relie les trois, rien ne dit **ce qui a changé** entre deux versions, et rien ne dit
à quoi ressemble un règlement « accepté ». Cette task écrit le chemin **avant** le PDF, et le
prouve sur le règlement actuel rejoué contre lui-même puis contre sa version FR. Dépend de la
task-45 (l'index se régénère et se vérifie). Zéro moteur.

## Le fait

```
Aujourd'hui                          Ce que le nouveau PDF va demander
──────────────────────────────────   ─────────────────────────────────────────────────────
PDF (hors dépôt) ──?──▶ .md          la conversion : quel outil, quelles retouches manuelles ?
.md ──normalize──▶ .md               existe, --check
.md ──index (task-45)──▶ INDEX       existe après la 45
.md ──rules:import──▶ base           existe ; écrase — aucune trace de l'ancienne version
                                     le diff : quelles règles nouvelles / renumérotées / réécrites ?
                                     l'impact : qui, dans le code et la doc, cite une règle touchée ? (task-47)
```

Le risque n'est pas la conversion, c'est la **renumérotation**. Le projet cite ~centaines de numéros
de règles dans les docblocks du plugin, les `.agent/*.md`, les 44 tasks, `AwaitingKind`, les
dictionnaires `Resources/Knowledge/*.json`. Si le nouveau PDF insère une règle `431a` ou décale
`432 → 433`, chaque citation devient silencieusement fausse. Un diff **par numéro et par texte** est
la seule chose qui rende ce risque visible.

## Références

- `tools/rules/normalize-rulebook.py` (**conserver**, le style et le contrat « refus si le texte
  bouge » sont le modèle des scripts de cette task).
- `src/Core/Rule/Import/` : `NumberedMarkdownRulebookParser`, `RulebookImporter`,
  `AbstractImportRulesCommand` (**conserver** ; l'agent lit ce que l'import fait des 201 renvois
  `_See_ rule NNN_` — le diff doit savoir si un renvoi pointe vers un numéro qui n'existe plus).
- `src/Plugin/Riftbound/Command/RiftboundImportRulesCommand.php` : le docblock **mesure** l'écart
  FR/EN (« trails by a revision, 346 numbers ») — c'est le premier cas de test du diff.
- `src/Plugin/Riftbound/document/` : `RiftboundCoreRules_{en_EN,fr_FR}.{pdf,md}`,
  `RiftboundTournamentRules_en_EN.{pdf,md}`. Le PDF EN fait 43 Mo, le FR 38 Mo — **les PDF sont
  suivis dans git** ; l'agent le constate et le nomme (⚖️ n°2).
- `.junie/agent.riftbound.json` (« l'anglais fait foi, le français est traduction »).
- `src/Plugin/Riftbound/CLAUDE.md` § « Chercher une règle » (mettre à jour : un nouveau §
  « Mettre à jour le règlement »).

## Spécification — quatre tranches

### Tranche 1 — le diff `tools/rules/diff-rulebook.py`

1. Prend deux règlements au format numéroté et rend, **par numéro de règle** (la clé) :
   `added` (numéro absent de l'ancien), `removed` (absent du nouveau), `changed` (même numéro, texte
   différent — comparé sur les mots, comme `normalize-rulebook.py`, pour ignorer les retouches de
   ponctuation d'une conversion), `renamed` (même numéro, même texte de sous-règles, nom en gras
   différent), `unchanged`. Plus une détection de **décalage** : un bloc de N règles consécutives
   dont le texte se retrouve à `numéro + k` dans le nouveau — c'est LE cas dangereux, il est nommé
   à part avec son `k`.
2. Sortie double : un tableau lisible (`--format=md`, destiné à être collé dans la task qui
   accompagnera le Set) et un JSON (`--format=json`, consommé par la task-47).
3. Les renvois : chaque `_See_ rule NNN_` du nouveau document est résolu ; un renvoi vers un numéro
   absent est une **erreur de conversion** (pas une règle), listée à part.
4. **Preuve** : `diff-rulebook.py EN EN` → tout `unchanged`, zéro autre ligne. `diff-rulebook.py EN FR`
   → l'agent compare le résultat au docblock de la commande d'import (les 346 numéros) ; l'écart
   entre les deux mesures est un résultat à expliquer, pas à corriger.

### Tranche 2 — la conversion PDF → Markdown, écrite et rejouable

1. L'agent retrouve **comment** le `.md` actuel a été produit (Raulnet le sait ; l'historique git de
   `document/` aussi) et l'écrit dans `tools/rules/README.md` : outil, version, options, retouches
   manuelles connues (la conversion actuelle a produit trois conventions de nommage — titre `#`,
   nom en gras, titre nu — l'index en dépend ; une conversion différente en produirait d'autres).
2. Si l'outil est scriptable (`pdftotext`, `marker`, `pymupdf4llm`…), `make rules-convert
   PDF=… OUT=…` l'enchaîne avec `normalize-rulebook.py --write` puis `index-rulebook.py --check`.
   Si la conversion actuelle n'est pas reproductible, l'agent le **mesure** en reconvertissant le
   PDF EN actuel avec l'outil candidat et en passant le résultat dans `diff-rulebook.py` contre le
   `.md` suivi : le nombre de `changed` dit si l'outil est acceptable. **Critère** : zéro `added`
   / `removed` / décalage, et les `changed` restants tous expliqués par des artefacts de conversion
   (guillemets, tirets, gras).
3. Contrôle de forme **avant** tout diff : `normalize --check` vert, « 0 ligne de forme inattendue »
   (l'assertion de la task-45), tous les renvois résolus. Un règlement qui ne passe pas ces trois
   contrôles n'entre pas dans `document/`.

### Tranche 3 — l'import garde une trace

1. `riftbound:rules:import` écrase aujourd'hui `game_rules` sans mémoire. L'agent ajoute **la date
   `Last Updated` du document** à l'entité de jeu (ou à la table des règles — il lit le schéma et
   choisit le lieu le moins invasif, ⚖️ n°1) et l'expose dans `/rules` et `/api/rules/riftbound` :
   quelle version du règlement la base sert. Une migration.
2. `--dry-run` sur la commande d'import : le nombre de règles, de renvois résolus / non résolus, sans
   écrire. C'est ce que `make db` affichera après un nouveau règlement.

### Tranche 4 — le runbook, dans le `CLAUDE.md` du plugin

Un § « Mettre à jour le règlement », **court**, dans l'ordre :

```
1. Déposer le PDF dans document/ (nom daté), convertir : make rules-convert
2. Contrôles de forme : make rules-check (normalize + index + renvois) — rouge = on s'arrête
3. Diff contre la version suivie : make rules-diff OLD=… NEW=… > docs/rules-diff-YYYY-MM-DD.md
4. Impact (task-47) : make rules-impact → la liste des citations touchées, à traiter AVANT l'import
5. Import : make db (ou riftbound:rules:import), --dry-run d'abord
6. Régénérer l'index, commettre document + index + diff + impact ensemble
```

Chaque étape nomme sa commande et son critère de vert. Le nouveau PDF ne remplace **jamais**
l'ancien `.md` avant l'étape 4 : le diff a besoin des deux.

## Décisions ⚖️ — TRANCHÉES le 2026-08-26 (Raulnet)

**n°1 = A** (`rules_version` sur `Game`) ; **n°2 = les PDF RESTENT** (déjà dans l'historique, R&D local) — et ceux du prochain Set ne sont PAS déposés : le `.md` et un lien vers la source ; **n°3** : le diff EN/FR mesure, cette task ne branche pas l'import FR.

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — où vit la version du règlement en base ?** **A (recommandée)** — une colonne
`rules_version` (la date `Last Updated`) sur `Game`, remplie par l'import ; une seule information,
une seule migration. **B** — une table `rulebook_versions` avec historique : plus que le besoin
d'aujourd'hui, se rouvre si l'on veut servir deux versions (mode « règles du Set précédent »).

**⚖️ n°2 — les PDF (80 Mo) dans git.** À poser à Raulnet, pas à trancher par l'agent : les laisser
(ils sont déjà là), passer en LFS, ou les sortir et ne garder que le `.md` + un lien. La task ne
dépend pas de la réponse.

**⚖️ n°3 — le règlement FR.** L'import FR n'est pas branché (écart de révision). Quand le nouveau
Set arrive, le FR arrivera aussi, peut-être aligné. Le diff EN/FR de la tranche 1 est ce qui
permettra de **décider** de brancher l'import FR — ce n'est pas cette task qui le branche.

## Critères d'acceptation

- `diff-rulebook.py` : EN vs EN = tout `unchanged` ; un test avec deux fixtures synthétiques
  (une règle insérée en 431 → décalage `k=1` détecté sur 432–444).
- `make rules-convert` sur le PDF EN actuel reproduit le `.md` suivi à des artefacts de conversion
  près, tous listés dans `tools/rules/README.md`.
- `/api/rules/riftbound` répond avec la version du règlement servie.
- Le § « Mettre à jour le règlement » du `CLAUDE.md` est exécutable de bout en bout par un agent
  qui ne connaît pas le projet — l'agent le prouve en le rejouant sur le PDF actuel dans un
  worktree, sans autre instruction.

## Hors périmètre — nommé

La propagation du diff dans le code et la doc (task-47) ; le règlement de tournoi (même chemin,
pas de citation dans le code — à traiter si un jour il en a) ; brancher l'import FR ; servir deux
versions de règles à la fois ; toute règle nouvelle du Set (chaque règle nouvelle est **une task**,
tarifée par `effects:coverage` comme les 44 précédentes).
