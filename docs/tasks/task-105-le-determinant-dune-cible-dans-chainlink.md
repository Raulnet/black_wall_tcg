# Task 105 — le DÉTERMINANT d'une cible dans `ChainLink` (383.4.a) : un `kill` de soi-même ne déclenche personne d'autre — et les playbooks qui bougent (micro-task d'index)

**Cadrée le 2026-09-08, plan 15 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Deux ⚖️, recommandations = options A, À CONFIRMER par Raulnet
avant le lancement.** Zéro `src/Plugin/Riftbound/Game/`, zéro JS/CSS, **aucun schéma** : c'est une
lecture de plus dans l'index d'interactions, et ce qu'elle déplace est des **fichiers suivis**
(`Resources/Decks/*.playbook.json`) — ce qui est exactement ce que leur suivi existe pour montrer.

## Le fait — trouvé par l'intégration du 37e deck (2026-09-07, `8a44cd69`)

`Ornn Fire Below The Mountain` a reçu le 27e playbook du corpus, `chain_distance:event:
permanent_killed:d0`, lien `practical` (4 couples pratiques / 0 indéterminé / 2 nominaux) — **et ce
playbook est FAUX** (`document/deck-analyse/limits.md#derivation-contre-guide-ornn-faux`) :

| Rôle | Carte | Ce qu'elle fait | Copies au main deck |
|---|---|---|---|
| fournisseur | `Poro Snax` (sfd-046-221) | coût d'activation `kill` dont la cible est `{determiner: self, reference: {role: self}}` — il ne tue que **lui-même** | 3 |
| fournisseurs | `Disarming Rake` (sfd-032-221), `Pickpocket` (sfd-074-221) | `kill` d'« *a gear* » | **0** — au sideboard |
| écouteurs | `Scuttle Crab` (unl-053-219), `Sprite Fountain` (unl-078-219) | `triggered` sur `permanent_killed`, `subject.object: self` — chacune écoute **sa propre** mort (383.4.a) | 3 + 3 |

Poro Snax mourant ne fait mourir ni Scuttle Crab ni Sprite Fountain : le couple est **nominal** par
construction, et `ChainLink::onItself()` le dit `practical` parce qu'il ne lit que le **type** et le
**côté** de la cible du nœud producteur (`ChainLink.php:250-261`), tous deux vides ici. Le
**déterminant** (`self`) est dans l'artefact — `ChainYield` le lit déjà (`ChainYield.php:378-383`,
`SINGULAR_DETERMINERS`) — et `ChainLink` ne le regarde pas. Lu juste, il ne reste que les deux
couples du sideboard, à 0 exemplaire tirable : ce deck serait refusé `out_of_hand`, comme Azir.

```
383.4.a. If an ability's trigger condition refers to "I", "me", or "my", it refers to the object
         the ability is on. (le sujet `self` d'un écouteur)
```

**Pourquoi ça compte** : `deck_plan` est le comportement CPU par défaut, et un playbook faux fait
mulliganer un siège CPU vers une chaîne qui n'existe pas — la boucle « dérivation → confrontation →
l'écart corrige l'ÉTUDE » (`.agent/plan-de-deck.md`) a trouvé son premier écart dans l'index lui-même.

## Mesure d'entrée (à rejouer)

**8 des 27 playbooks** retiennent une chaîne `event:permanent_killed` (`grep -l permanent_killed
Resources/Decks/*.playbook.json`) ; `riftbound:playbook:derive --candidates` sur les 37 decks ;
`GET /api/decks/{id}/chains` de `Ornn Fire Below The Mountain` (le `link` servi) ; **Ornn Fire Below
The Mountain / Zed Champion Deck** (22-8, 15 116 pas — le siège Ornn suit aujourd'hui le plan faux ;
`session_decisions.decided_by` porte `keeps_for:…`, il portera `unplayable_first_turn`).

## Ce qui existe, `fichier:ligne`

- `Ast/Index/ChainLink.php` — `between()` :103 (par nœud producteur × sujet écouteur, résumé par
  `strongest()`), `confront()` :190, **`onItself()` :250-261** (le site), `onFiltered()` :273,
  `filterTypes()`/`controller()` :294-315 — les deux seules dimensions lues ;
- `Ast/Index/ChainCeiling.php` — `producingNodes()`, le repérage UNIQUE des nœuds producteurs
  (`ChainLink` `#une-derivation`) ; `Ast/Index/ChainYield.php:378-383` — la lecture du `determiner` ;
- `Service/DeckAnalyse/RiftboundDeckInteractions.php` — `linkFor()`, `byProvider`/`byConsumer`, le
  résumé « jamais une moyenne » (`.agent/routing.md`, `/api/decks/{id}/chains`) ;
- `Command/RiftboundDerivePlaybookCommand.php` — les quatre motifs de refus (`practically_inert`,
  `out_of_hand`, `degenerate`, nature) et « *il retire ce qu'il ne dérive plus* » ;
- `document/deck-analyse/limits.md#derivation-contre-guide-ornn-faux` — le constat, et les deux
  précédentes confrontations ;
- `tests/Plugin/Riftbound/Ast/Index/ChainLinkTest.php`, `tests/.../DeckChainsControllerTest.php`
  (15 tests qui lisent `InteractionIndex.json` — l'artefact d'un worktree neuf).

## Spécification — deux tranches, un commit chacune

### T1 — la lecture

1. **⚖️ n°1 — ce que le déterminant démontre** : **option A (recommandée)** — dans `confront()`, quand
   le sujet de l'écouteur est `self` (383.4.a) et que la cible du nœud producteur porte
   `determiner: self` (le producteur agit sur **lui-même**), le couple est **`nominal`** dès que
   fournisseur et écouteur sont deux cartes distinctes — c'est une démonstration au sens de
   `#trois-issues` (« *une restriction démontre que non* »), pas un doute. Un `determiner` **absent**
   ne réfute rien (« *un côté muet ne réfute rien* », la doctrine d'`onFiltered()`), et un
   `reference.role: self` sans déterminant reste ce qu'il est aujourd'hui ; **option B** — lire aussi
   les déterminants singuliers non-`self` (`a`, `target`) comme compatibles : ils le sont déjà par
   défaut, rien à écrire.
2. **Le même déterminant sert `onFiltered()`** : un producteur qui agit sur lui-même ne déclenche un
   écouteur `filtered` que si le producteur **lui-même** satisfait le filtre (types, côté) — c'est
   la lecture que `ChainCeiling` fait déjà de ses propres types, à réemployer et non à recopier.
3. Tests : `ChainLinkTest` — Poro Snax → Scuttle Crab est `nominal`, Disarming Rake → Sprite
   Fountain reste `practical`, un producteur sans déterminant reste ce qu'il était (le test existant
   ne bouge pas), et **un producteur `self` qui est aussi l'écouteur** (une carte qui écoute sa
   propre mort et se tue) est `degenerate` chez le dériveur avant d'atteindre ce site.

### T2 — ce qui bouge, publié

4. `riftbound:index:build`, puis `riftbound:playbook:derive` sur les 37 decks : **⚖️ n°2 — les
   playbooks qui bougent** : **option A (recommandée)** — ils sont **republiés tels quels** dans le
   même commit (un playbook refusé est retiré, « *il retire ce qu'il ne dérive plus* »), et le
   dossier liste chaque deck dont le plan, le lien ou le refus a changé, avec la cause ; **option B**
   — geler les playbooks et ne publier que la mesure : un fichier suivi qui ne bouge pas quand
   l'étude bouge ment sur ce qu'il est.
5. `app:deck:baseline` : les chaînes n'y sont pas, le fichier ne doit **pas** bouger — le vérifier
   est la mesure ; `make deck-remeasure` ; `make kpi-coverage`.
6. **Ornn Fire Below The Mountain / Zed Champion Deck** avant/après, 30 parties : le siège Ornn passe
   de `keeps_for:…` à `unplayable_first_turn` dans `session_decisions.decided_by`, et l'issue est
   publiée telle quelle ; Lux/Garen identique (ni Lux ni Garen n'a de chaîne `permanent_killed` —
   à vérifier, pas à supposer).
7. Documentation : ce dossier ; `limits.md#derivation-contre-guide-ornn-faux` gagne UNE ligne au
   présent qui renvoie ici (le récit reste) ; `.agent/plan-de-deck.md` : le compte « 27 sur 37 »
   remplacé par le compte du jour, et le motif `out_of_hand` gagne Ornn comme second occupant ;
   `CLAUDE.md` et `.agent/database.md` pour le même compte ; `make measures-index`.

### Mesures de fin

Le nombre de couples dont le niveau change sur les 37 decks (par deck, par clef), les playbooks
retirés / modifiés / inchangés, la baseline immobile, Ornn/Zed avant/après.

## Hors périmètre — nommé

- **`event:card_played` sans fournisseur dans le deck d'Ornn** (Pit Crew) : ce n'est pas un défaut
  de lien mais d'**inventaire** — un gear joué EST un `card_played`, or l'index ne range comme
  fournisseur que ce qui *déclenche* l'événement par un effet, jamais l'acte de jouer une carte
  (`limits.md#derivation-contre-guide-ornn-card-played`). Un chantier de l'étape 12, à part ;
- **`event:conquered` sans fournisseur au corpus entier** (Seat of Power, Veiled Temple) : même
  nature — conquérir est un acte, pas un effet ;
- **`cost_modifier` sans rôle d'index** (Ornn's Forge) et **`useRestriction` non typée** (la
  Legend) : deux chantiers d'index nommés par la confrontation, chacun à part ;
- **le critère de mulligan qui cherche le bout TIRABLE** d'une chaîne dont l'autre est garanti
  (`.agent/plan-de-deck.md`, « Ce qui reste à écrire ») ;
- tout JS/CSS (le graphe de `/decks/{id}/analyse` lit `link` et se recolore seul).
