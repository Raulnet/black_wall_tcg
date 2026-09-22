# Task 146 — la doctrine du moteur Riftbound DÉMÉNAGE dans son plugin : `.agent/moteur.md` (54 000 tokens, 1 227 règles) devient générique, le Riftbound se consulte par ancre — cinq fichiers, zéro `src/` de code, zéro schéma

> **⚖️ CONFIRMÉS par Raulnet le 2026-09-22 (« Ok, je confirme », options A)** —
> [ADR 0076](../adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md). La task
> s'INSÈRE dans le plan 23 au merge de la 143, **avant la 140** : la 143 tient une section de
> `.agent/moteur.md` non commitée, et toute task moteur suivante écrirait dans un fichier que
> celle-ci déplace.

**Cadrée le 2026-09-22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un seul
agent). **Documentation seule** : aucune ligne de code PHP/JS ne change, seuls des DOCBLOCKS
(les renvois `.agent/moteur.md#…` de `src/` et `tests/`) sont réécrits par script. Aucun schéma,
aucun ADR de plus que le 0076. **Aucune stack Docker n'est nécessaire** — les gardes de cette task
sont Python sur l'hôte (`make check-anchors`, `make rules-index`, `make context-size`,
`make adr-index`) — sauf pour rejouer `make test` en fin de task, qui vérifie qu'aucun test ne
lisait un chemin déplacé (grep montre 10 tests d'`Api/` citant `.agent/` en docblock seulement).

## Le fait — MESURÉ sur `main` `f41292dd` (2026-09-22, `make context-size`)

| Fichier importé | octets | tokens | citations de règles |
|---|---|---|---|
| `.agent/moteur.md` | 216 257 | 54 064 | 1 227 |
| `.agent/plateau.md` | 61 282 | 15 320 | 152 |
| `.agent/routing.md` | 59 203 | 14 801 | 223 |
| `.agent/database.md` | 53 157 | 13 289 | 134 |
| `.agent/plan-de-deck.md` | 16 012 | 4 003 | 6 |
| les huit autres + `CLAUDE.md` | 91 058 | 22 766 | 28 |
| **TOTAL importé** | **496 969** | **124 243** | **1 770** |

`docs/rules-citations.md` (généré par `make rules-index`) compte **1 440** citations sous la racine
`.agent` et **14** dans `CLAUDE.md` — ce dernier chiffre est déjà nommé comme une entorse à la règle
« ce fichier ne cite aucun numéro » du `CLAUDE.md` racine. `moteur.md` porte **85 ancres**
`<a id>`, citées par **102 fichiers** (dossiers de task, ADR, docblocks PHP de `src/` et `tests/`,
`.agent/*.md`). L'ADR 0001 (2026-09-01) l'avait ramené de 470 Ko à 216 Ko en sortant les
mesures ; il a repris **60 Ko** depuis, une section par task, et la 143 en ajoute une.

## La règle — celle que le dépôt écrit déjà

- `CLAUDE.md` racine, § « A game's rulebook is loaded only inside that game » : *« Each plugin owns
  its own rules document, its own index, and its own `CLAUDE.md` explaining how to search them —
  and a directory-scoped `CLAUDE.md` is loaded only when working inside that directory. »* et
  *« This file must not cite a rule number. The moment the root explains what some numbered rule
  does, a second game inherits a claim that is false for it. »*
- `.agent/conventions.md` § « Où va l'historique » : un fichier importé ne porte que la doctrine
  courante et des liens.
- [ADR 0001](../adr/0001-le-decoupage-de-moteur-md.md) : un déménagement se fait **mot pour mot**,
  aucune ancre ne bouge, les renvois sont redirigés.
- [ADR 0064](../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md) : l'outillage d'un
  plugin vit sous son nom ; ce qui se partage est le CONTRAT `make … GAME=…`.

## Ce qui s'écrit

1. **`src/Plugin/Riftbound/.agent/`** — un répertoire neuf, **non `@`-importé** : `moteur/`, UN
   FICHIER PAR MÉCANIQUE (précision Raulnet du 2026-09-22 : « *comme pour le document de règles,
   un `MOTEUR_INDEX.md` puis plusieurs fichiers pour différentes mécaniques* »), découpé sur les
   `###` et les ancres du fichier d'origine — le cycle de vie, le contrat d'état, les coûts (Total
   Cost, poches, universel, coûts additionnels), le ciblage, les conditions de plateau, les
   déclenchements, la charge utile d'un fait, la Chain, le play en résolution, les permissions, la
   structure du tour et le Cleanup, le masquage — quinze à vingt fichiers de 5 à 20 Ko, le grain
   de `document/sections/` ; puis `plateau.md`, `plan-de-deck.md` (entiers), `routing.md` et
   `database.md` (les blocs Riftbound seuls). Le corps est **recopié tel quel** : `git mv` pour les
   trois entiers, `tools/docs/move_blocks.py` (task-62) pour les blocs des deux mixtes. Seul
   l'en-tête de chaque fichier est composé (« ce fichier se consulte par ancre — voir
   `MOTEUR_INDEX.md` »). **Interdit** : résumer, reformuler, « améliorer », fusionner deux
   paragraphes, corriger un numéro de règle en passant — une entrée de ce fichier est une preuve.
2. **`tools/docs/anchor_index.py`** et la cible `make moteur-index GAME=riftbound` — le contrat de
   `make rules-index` : un fichier, une ligne par ancre `<a id>` et par titre `###` de CHAQUE
   fichier de `moteur/`, avec le fichier qui la porte, le premier membre de phrase en gras qui la
   suit (ce que chaque section annonce) et les numéros de règle cités dans son bloc. Écrit
   `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, généré, jamais tenu à la main — c'est le
   `RULES_INDEX.md` du moteur, le point d'entrée que le `CLAUDE.md` du plugin nomme ; `make moteur-check` régénère et compare (le `--check` de l'index du règlement).
   L'outil est générique (il lit n'importe quel Markdown) donc il vit sous `tools/docs/`, et la
   recette qui nomme le fichier Riftbound vit sous `tools/rules/riftbound/rules.mk` (ADR 0064).
3. **`src/Plugin/Riftbound/CLAUDE.md`** gagne une section « État du moteur » à côté de « Chercher
   une règle » : où sont les cinq fichiers, la règle **par ancre, jamais entier** (`grep -n
   '<a id=' …`, puis `sed -n`), l'index, et l'interdiction d'un `@`-import.
4. **`.agent/moteur.md` réécrit GÉNÉRIQUE**, ~100 lignes, **zéro numéro de règle** (garde :
   `grep -cE '\b[0-9]{3}(\.[0-9a-z]+)+' .agent/moteur.md` rend 0) : un pas = une chose qui se
   produit sans qu'on demande à personne, un snapshot par pas ; l'offre puis la validation, jamais
   une légalité dérivée ailleurs ; un refus nomme sa règle et son code fermé ([ADR 0009](../adr/0009-un-code-de-refus-en-vocabulaire-ferme.md)) ;
   absence ≠ vide ; jamais deux listes ; une question à réponse unique ne se pose pas ; mécanique
   et décision découplées ([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) ;
   écarter jamais en silence ; le masquage s'arrête à la projection. Chaque principe porte un lien
   vers l'ancre du plugin qui l'instancie. `.agent/plateau.md` et `.agent/plan-de-deck.md` de même,
   plus courts encore (le JS rend et envoie, [ADR 0014](../adr/0014-le-js-du-plateau-est-supprime-et-repris.md) ;
   le cycle du plan, [ADR 0037](../adr/0037-le-cycle-du-plan.md)).
5. **`.agent/routing.md` et `.agent/database.md` scindés** : le Core garde le contrat — `state` est
   un JSON opaque versionné par le plugin ; `awaiting.kind` est un vocabulaire fermé que le plugin
   possède et que le client imprime ; `session_decisions` stocke des identifiants qu'il ne lit
   pas — et un lien vers le fichier Riftbound pour chaque table déplacée (`awaiting.detail`,
   `projection`, `/api/decks/{id}/chains`, la table des versions de schéma 1.12 → 1.53, les valeurs
   de `decided_by`).
6. **Les renvois** : `tools/docs/redirect_anchors.py` avec une carte ancre → nouveau chemin
   (`src/Plugin/Riftbound/.agent/moteur.md`, etc.), sur `.md`, `.php`, `.js`, `.twig` ;
   `make check-anchors` VERT. Les trois lignes du `CLAUDE.md` racine et la table de
   `.agent/roadmap.md` § « Mis de côté » qui nomment `.agent/moteur.md` sont réécrites vers le
   nouveau chemin.
7. **La mesure** : `make context-size` avant/après, `make rules-index` (régénère
   `docs/rules-citations.md`, dont la racine `.agent`), `make check-anchors`, `make adr-index`,
   `make rules-check`, `make test`. Le dossier publie le tableau avant/après et le compte de
   citations restant sous `.agent/` — **la cible est zéro** sur les fichiers importés, et un reste
   se liste fichier par fichier plutôt que d'être corrigé en passant.

## ⚖️ — tous CONFIRMÉS en A par Raulnet le 2026-09-22

- **n°1, le grain** : **REVU le même jour par Raulnet** — la découpe par mécanique est dans la
  task, pas facultative (« *si c'est plus performant* » : oui, par la mesure du règlement — une
  section se `Read` pour ~760 tokens, le document entier pour ~87 000, et un fichier de 216 Ko
  sous le plugin resterait un piège pour qui le lit entier au lieu de `grep`). Le coût est nul :
  `redirect_anchors.py` prend déjà une carte ancre → chemin, donc chaque ancre pointe son
  fichier de mécanique dès la T1.
- **n°2, le périmètre** : A — les cinq fichiers, `moteur.md` en T1 pour que la task puisse
  s'ARRÊTER là. B — `moteur.md` seul.
- **n°3, les deux mixtes** : A — scindés, le Core garde le contrat et un lien. B — laissés.

## Ce qui existe, `fichier:ligne`

- `tools/docs/move_blocks.py` (déplacement par plages de lignes, retrait du seul préfixe
  d'indentation, ancres intactes — task-62), `tools/docs/redirect_anchors.py` (SPEC
  `{"source": "moteur.md", "moves": {"ancre": "chemin"}}`), `tools/docs/check_anchors.py`
  (`make check-anchors`, exclut `var`, `vendor`, `node_modules`, `.claude/worktrees`),
  `tools/docs/context_size.py` (`make context-size`) ;
- `tools/rules/riftbound/rules.mk` (la recette par plugin, chargée par `make rules-index GAME=`),
  `tools/rules/test_boundary.py` (aucun outil d'un plugin n'en importe un autre) ;
- `src/Plugin/Riftbound/CLAUDE.md:45-98` (« Chercher une règle » — le gabarit de la section à
  écrire), `document/RULES_INDEX.md` (le gabarit d'un index généré, avec sa commande en en-tête) ;
- `CLAUDE.md:134` (`@.agent/moteur.md`), `:264`, `:516` ; `.agent/roadmap.md:183-187` (la table) ;
- `docs/rules-citations.md` § « Par racine » (`.agent` 1 440, `CLAUDE.md` 14).

## Tranches

- **T1 — `moteur.md` → `moteur/`** : la découpe par mécanique avec `move_blocks.py` (une SPEC
  commitée dans le dossier, une plage de lignes par fichier, pour que le découpage soit rejouable
  et vérifiable : la concaténation des fichiers dans l'ordre de la SPEC rend l'original moins les
  en-têtes), la table ancre → fichier, `MOTEUR_INDEX.md` et sa recette, la section du `CLAUDE.md`
  du plugin, la réécriture générique de `.agent/moteur.md`, la redirection des 102 renvois,
  `check-anchors` VERT, `context-size` publié. **Commit à part** ; la task peut s'arrêter ici
  avec un dossier qui le dit.
- **T2 — `plateau.md` et `plan-de-deck.md`** : même geste, deux stubs génériques.
- **T3 — `routing.md` et `database.md`** : `move_blocks.py` sur les blocs Riftbound (une SPEC par
  fichier, commitée dans le dossier de task pour que le découpage soit rejouable), le Core garde
  le contrat et le lien.
- **T4 — la mesure** : le tableau avant/après, `rules-citations.md` régénéré, la liste des
  citations restantes sous `.agent/` (fichier, ligne), `make test` VERT, `## Journal des .agent`,
  le reporting.

## Sortie attendue

124 243 → **~30 000 tokens** importés ; racine `.agent` du recensement 1 440 → **0** sur les
fichiers importés (un reste est listé, pas corrigé) ; `check-anchors` VERT ; les 85 ancres
intactes ; `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` généré. Publié dans `## Mesures` : le
tableau, le compte de renvois redirigés par extension, et ce que la réécriture générique a laissé
dehors (un principe qu'on ne savait pas dire sans citer une règle est un principe Riftbound, et il
reste dans le plugin).

## Lancement — la recette, pour une session qui reprend après le merge de la 143

1. **Préalable** : la 143 est mergée sur `main` (sa section `#le-cout-additionnel-dune-carte` de
   `.agent/moteur.md` est donc commitée et fait partie de ce qui déménage), son worktree et sa
   stack `t143agent` retirés. `git status` sur `main` propre hormis les fichiers de Raulnet
   (`yi_proving_grounds.txt`, Cyberpunk `Cards/`), qu'on ne commite pas.
2. **Worktree** : `git worktree add .claude/worktrees/agent-task-146 -b worktree-agent-task-146 main`.
   **Pas de `.agentenv`, pas de `compose.agent.yaml`, pas de `docker compose up`** : tout tourne
   en Python sur l'hôte. Le seul geste qui demande le conteneur est `make test` en T4 ; s'il faut
   le rejouer, Fable le fait sur `main` après le merge plutôt que de monter une stack pour un
   déménagement de Markdown.
3. **Agent** : `opus-moteur`, effort medium, un seul agent, avec pour consigne CE dossier — les
   ⚖️ sont tranchés, la découpe par mécanique est obligatoire, le corps déménage mot pour mot,
   la seule partie éditoriale est la réécriture générique des trois fichiers `.agent/` et des
   contrats gardés dans `routing.md` / `database.md`. Commit par tranche, chemins explicites.
4. **Au rapport** : `make check-anchors`, `make context-size`, `make rules-check`,
   `make adr-index`, `make moteur-check GAME=riftbound` sur le worktree ; merge `--no-ff` sur
   `main` ; `make test` sur `main` (la batterie complète, `db-e2e` compris, puisque des docblocks
   de `src/` et `tests/` ont bougé) ; reporting ; retrait du worktree et de la branche. Puis la
   **140** part, sur une base où `.agent/moteur.md` est générique — son `## Journal des .agent`
   écrit donc dans `src/Plugin/Riftbound/.agent/moteur/…`, et c'est la première task à le faire.
