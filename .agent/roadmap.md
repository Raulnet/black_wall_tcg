# Roadmap de développement

## Jeu de démarrage

Seul **Riftbound** est implémenté dans un premier temps.
L'architecture multi-jeux est en place dès le départ, mais les autres plugins (Magic, Flesh & Blood, Cyberpunk TCG...)
sont des placeholders vides jusqu'à leur développement effectif.

---

## Phase 1 — Fondations (Core + Riftbound)

**Écrite, sous d'autres formes que la liste d'origine** : `Game`, `CardSet`, `Card` (CTI) et l'entité carte du
plugin, `Deck`/`DeckCard`/`DeckAnalyse` (l'analyse passe par `DeckAnalyseInterface`, pas par un `DeckProfile`), `User`
et l'authentification, le navigateur de cartes (`/cards`, critères en query string) — `.agent/architecture.md`,
`.agent/database.md`, `.agent/routing.md`. `CardEffect`, `CardCombo` et `DeckProfile` n'existent pas. Liste
d'origine : [task-152](../docs/tasks/task-152-second-allegement-du-contexte-auto-charge.md#journal-des-agent).

---

## Phase 2 — Moteur de jeu Riftbound

**Écrite** : sessions, sièges, snapshots versionnés, `POST /api/sessions`, `/state`, `/action`, `/advance` et le
moteur de tour du plugin ; les trois contrats de siège (`GameSessionSetupInterface`, `GameSessionLifecycleInterface`,
`GameSessionPlayInterface`) tiennent lieu de `GameRulesInterface` — `.agent/routing.md`, `.agent/moteur.md`. Liste
d'origine : [task-152](../docs/tasks/task-152-second-allegement-du-contexte-auto-charge.md#journal-des-agent).

---

## Phase 3 — IA Riftbound

**Suit la guideline `docs/guideline-ia-coach.md`** (2026-11-01, [ADR 0159](../docs/adr/0159-la-phase-3-suit-la-guideline-ia-et-coach.md)) : le
`BehaviorTree`, l'`AiEngine` et le scripting Lua de la liste d'origine ne sont **pas construits** ; la décision est une
chaîne à quatre étages (guideline §7) et le coach est le même code que la décision (§0). Ce qui existe — `AiProfile`,
`HeuristicWeight` et leur provenance, le scorer linéaire, le journal des décisions, le dériveur de playbook v1 —
**reste** et devient l'étage 4 de la comparaison et le `formatVersion: 1` que la v2 englobe (§13). Liste d'origine :
[task-152](../docs/tasks/task-152-second-allegement-du-contexte-auto-charge.md#journal-des-agent).

Six étapes, dans l'ordre des dépendances (§14) ; chaque étape se cadre en tasks avec Raulnet au moment de la démarrer,
et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul.

- [x] **0. Préalables** (fermée le 2026-11-02) — le convertisseur riftbound.gg → format du dépôt et l'import des huit listes d'Utrecht
      (§9.4 ; ⚖️ champion choisi, ⚖️ `Resources/Decks/` ou dossier de test) ; les trois ADR de §11.2 et la réécriture au
      présent de `.agent/ai.md` et de `docs/PROJECT_GUIDELINES.md` §6-8
      → [README de l'étape](../docs/tasks/phase-3/E0-prealables/README.md)
- [x] **1. Étage information** (fermée le 2026-11-08 sur D, Utrecht en pause — ADR 0166) — `PlayGame` / `AnalyseGame`, les cases, le service de croyance et ses trois familles
      génériques, la source de pioche et la politique déclarée d'actions (graine `null`, tests seulement), le test
      d'invariance, Utrecht-A et Utrecht-B en scénarios (§2, §3.1, §9)
      → [README de l'étape](../docs/tasks/phase-3/E1-etage-information/README.md)
- [x] **2. Chaîne offline** (fermée le 2026-11-09 — 34/34, `game:measure` nul graine par graine ; 484 cartes non classées sur 1 409 à instruire côté dictionnaire) — l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck suivi dans
      git, les versions de classification (§4, §5)
      → [README de l'étape](../docs/tasks/phase-3/E2-chaine-offline/README.md)
- [ ] **3. Évaluateur** — lectures par lieu (scission d'`on_board`), flux, termes de système, horloge du mode et
      paramètres du mode, phase ; portes et `D(S)` ; comparaison en cinq étages et tirage à graine (§6, §7).
      **Q17** se tranche ici, avant le test d'accord sur les bandes : les positions de référence au-delà d'Utrecht
      → [README de l'étape](../docs/tasks/phase-3/E3-evaluateur/README.md)
- [ ] **4. Plans** — portefeuille, réservations, liens et horizon, frein à l'oscillation, composition du tour (§3.3, §5)
      → [README de l'étape](../docs/tasks/phase-3/E4-plans/README.md)
- [ ] **5. Snapshot de l'IA et coach** — Projection conservée, modèle adverse, bluff en deux formes, gabarit de sortie
      et profil de qualité, revue, cas d'étude ; magasin des Plays et découverte ; mémoire du deck en dernier (§3, §8).
      **Q12** se tranche ici : durée de conservation du modèle d'un adversaire humain et données personnelles
      → [README de l'étape](../docs/tasks/phase-3/E5-snapshot-et-coach/README.md)

**Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation
délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

---

## Phase 4 — Replay et analyse

**Partiellement écrite** : relire un état (`?sequence=N`), reprendre plus tôt (`/rollback`) et lire le journal des
décisions (`/journal`) existent — `.agent/routing.md` ; `ReplayEngine` et le what-if n'existent pas. La **revue du
coach** n'est pas une phase à part : c'est l'étape 5 de la phase 3, le même code relisant les snapshots
(`docs/guideline-ia-coach.md` §8). Liste
d'origine : [task-152](../docs/tasks/task-152-second-allegement-du-contexte-auto-charge.md#journal-des-agent).

---

## Phase 5 — Optimiseur génétique

- [x] Entité `OptimizerRun`, `HeuristicSnapshot` — **task-36 (2026-08-26)**, avec leur migration.
      Les deux seules tables du schéma qui ne soient **pas dérivées d'un fichier de code** : un run
      est une mesure, donc il ne se reconstruit pas à chaque `make db` — il se **refait**, en
      rejouant la commande avec la même graine
- [x] `GameSimulator` — **task-36**, `GameSimulatorInterface` au Core et `RiftboundGameSimulator`
      au plugin. Il ne fait pas jouer « deux instances IA » l'une contre l'autre mais un vecteur
      contre le **profil par défaut du plugin**, et l'écart au texte est nommé dans `.agent/ai.md` ;
      il traverse le **même** `advance()` que `POST /api/sessions/{id}/advance` et rend
      **1,51 partie/s** contre 0,284 pour `{jeu}:game:measure`
- [x] `GeneticOptimizer` — **task-36**. Taux de victoire **seul** (⚖️ n°3), croisement uniforme,
      mutation gaussienne signée, élitisme. Déterministe par graine, ce qu'un test tient dans les
      deux sens — sans quoi un poids `measured` serait un nombre que personne ne sait refaire
- [x] `WeightUpdater` — **task-36**, le premier écrivain de `provenance: measured` du dépôt
- [ ] `RunOptimizerMessage` + `RunOptimizerHandler` (Symfony Messenger) — **écarté par le ⚖️ n°2 de
      la task-36 (option A)** et non oublié : un run par défaut coûte 576 parties, soit ~3,5 min,
      c'est-à-dire une commande qu'on lance et qu'on regarde. Ce qui le débloque est un **chiffre** —
      le jour où un run dépassera une session de travail
- [x] Commande Symfony pour lancer manuellement un run d'optimisation — **task-36**,
      `riftbound:ai:optimize`, plus `riftbound:game:simulate` pour le débit du simulateur

**Résultat** : le vecteur mesuré égale la politique d'aveu (task-36) puis la bat sur les deux paires (task-44), et
**le défaut ne change pas** — un défaut ne peut pas nommer un profil `measured`, qu'aucune base fraîche ne porte
([ADR 0090](../docs/adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md)) ; le débloquer est un ⚖️ à part.

---

## Phase 6 — Ajout des jeux suivants

> À commencer uniquement quand Riftbound est stable et testé.

- [ ] Plugin Magic (entité `CardMagic`, règles pile/priorité, IA dédiée)
- [ ] Plugin Flesh & Blood (entité `CardFleshAndBlood`, système de pitch, chaîne d'actions)
- [ ] Plugin Cyberpunk TCG
- [ ] Autres jeux selon priorité

---

## Mis de côté — nommé, pas oublié

Ce que la conception a décrit et que le code **n'implémente délibérément pas**, parce que rien ne
le produirait encore. Écarter est permis, écarter en silence ne l'est pas : c'est la règle que
`document/deck-analyse/limits.md#mecaniques-ecartees` applique aux mécaniques et que cette section
applique au moteur de partie. Chaque ligne porte **ce qui la débloquerait**, pour qu'on sache la
reprendre plutôt qu'avoir à la redécouvrir.

**Cette section a été DÉCOUPÉE le 2026-08-20 (décision Raulnet), et c'est un déménagement sans
réécriture** : pas une phrase n'a été résumée, reformulée ni « améliorée » en passant. Elle était
devenue le gros du fichier ; elle vit désormais dans trois fichiers dont la doctrine ci-dessus
reste le préambule commun. Une référence historique qui dit « `.agent/roadmap.md`, Mis de côté »
se relit par cette table :

| Où c'est parti | Ce qui s'y lit |
|---|---|
| `src/Plugin/Riftbound/.agent/moteur/` (par ancre, depuis `MOTEUR_INDEX.md` — ADR 0076 ; `.agent/moteur.md` n'en garde que la doctrine commune) | le cycle de vie de partie, le contrat d'état pour le front (`awaiting`, `legalActions`), le grain d'un refus, les déclenchements, la structure du tour, le Cleanup, les mesures CPU vs CPU, le masquage `projection`/`state` |
| `src/Plugin/Riftbound/.agent/plan-de-deck.md` (par ancre — ADR 0076 ; `.agent/plan-de-deck.md` n'en garde que la doctrine commune) | le plan d'un deck (`deck_plan`), le cycle du plan, les confrontations « dérivation contre guide », les études externes |
| `src/Plugin/Riftbound/.agent/plateau.md` (par ancre — ADR 0076 ; `.agent/plateau.md` n'en garde que la doctrine commune) | la suppression du JS du plateau, l'indicateur de tour, et toutes les remontées au design |

**Ingérer un nouveau Set de cartes** a son runbook, écrit en ingérant Radiance —
[task-188](../docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md#runbook-ingestion-set).

**Les citations vers un numéro que le règlement ne porte pas** (et celles, justes en apparence, qui citent un numéro
existant mais faux) sont listées et non corrigées : ce qui le débloque est une relecture citation par citation —
`docs/rules-citations.md`, [task-47](../docs/tasks/task-47-impact-d-un-diff-de-regles.md#journal-des-agent).

**Le règlement de TOURNOI n'est pas indexé** : rien ne le cite, et le découpage par section le refuse (des règles
sans section) — [task-45](../docs/tasks/task-45-index-par-numero-de-regle.md#journal-des-agent).

---

## Conventions de suivi

- Une phase n'est démarrée que quand la précédente est testée
- Chaque entité a sa migration Doctrine avant tout développement de service
- Chaque service a ses tests unitaires avant d'être intégré dans un controller
