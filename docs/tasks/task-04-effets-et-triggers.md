# Task 04 — Exécuteur d'effets et Triggered Abilities

**Dépend de : 03. Débloque : 05 (morts, triggers de mort), 06 (combat). La décision
d'architecture est tranchée — voir ci-dessous.**

## Objectif

Un Chain Item qui résout produit ses effets ; une condition remplie déclenche les
Triggered Abilities ; la résolution est atomique. À la fin : les Spells du corpus dont les
effets sont couverts se jouent réellement, et tout effet non couvert est **nommé**, jamais
sauté en silence.

## Références

- Guideline §50 (Triggered), §51 (Activated), §52 (Resolution atomique), RFT-GAME-011/012.
- Règles : 338 (Execute), 340 (Resolve), 382 (ordonner les déclenchements simultanés),
  408-444 (le vocabulaire des Game Actions : Draw 413, Exhaust 414, Ready 415, Recycle
  416, Deal 417, Heal 418… — la cible de tout mapping d'effets).
- `docs/PROJECT_GUIDELINES.md` : déterminisme, vocabulaires fermés, offline/runtime.
- `.agent/lua.md` (couche décrite, jamais implémentée) et `.agent/ai.md` (« l'optimiseur
  utilise des effets PHP pré-compilés, PAS les scripts Lua »).

## La décision : d'où viennent les effets exécutables — TRANCHÉE (Raulnet, 2026-08-12)

Trois conceptions coexistaient dans la documentation :

| Option | Pour | Contre |
|---|---|---|
| (a) Interpréter le **CardAst** à runtime | Déjà là : 100 % du corpus compilé, vocabulaire fermé (`EffectDictionary`), déterministe, une seule source de vérité | Le CardAst a été conçu pour l'analyse ; certains nœuds sont descriptifs plus qu'exécutables |
| (b) **Lua** par carte (`.agent/lua.md`) | Extension sans toucher au PHP | Zéro script écrit, sandbox à construire, et l'optimiseur ne l'utilisera de toute façon pas |
| (c) **PHP pré-compilé** par carte | Rapide, simple | Recopie à la main ce que le CardAst sait déjà — deux sources de vérité qui divergeront |

**La décision retenue** : (a) avec le squelette de (c) — un `EffectExecutor` qui mappe
chaque `effectId` du vocabulaire fermé (`draw`, `deal`, `heal`, `exhaust`, `ready`,
`recycle`, `burn`, `kill`…) vers une opération PHP sur le `Boardgame`, et qui **lit
l'arbre CardAst** de la carte pour savoir quoi appeler avec quels arguments. **Le CardAst
est la source unique** ; le PHP est le dictionnaire d'exécution, un handler par
`effectId`, jamais un handler par carte. Lua reste ce que `.agent/lua.md` annonce : le
mécanisme d'extension **futur** pour ce que le vocabulaire fermé n'exprime pas — rien à
construire tant qu'aucune carte ne l'exige. `RiftboundActivatedAdds` a déjà pris ce
chemin pour `add_resource` et sert de précédent.

## Existant

| Quoi | Verdict |
|---|---|
| Artefacts CardAst (`Resources/Knowledge/CardAst/*.json`, non suivis — `riftbound:ast:generate` d'abord) | **Conserver** : l'entrée de l'exécuteur si (a) est retenu. L'exécuteur ne parse jamais du texte. |
| `AbilityShapeClassifier` — classe déjà Static/Triggered/Activated/Replacement/SpellEffect | **Conserver** : la détection des Triggered (§50 : When/At/The first time) est un fait **compilé**, pas une regex runtime. |
| Tâches nommées vides : `BeginningEffects`, `EndingEffects` (« game effects take place ») | **Mettre à jour** : les brancher sur l'exécuteur — c'est exactement ce qu'elles attendaient. |
| `AwaitingKind::Target` (756), `Choice` (750), `OrderTriggers` (382) | **Mettre à jour** : gagnent leurs producteurs ici, chacun le jour où un effet du périmètre l'exige. |
| Journal `AstDiscardJournal` / discipline SILENT_DISCARD du pipeline | **Conserver le principe, le transposer** : voir « couverture » ci-dessous. |

## Spécification

### 0. La fenêtre de Reactions arrive ICI, avec les Spells (amendement 2026-08-13)

La task-03 a établi, règlement en main, qu'une Unit finalisée résout immédiatement (337.2,
359.2) : la fenêtre de Reactions n'existe qu'avant la résolution d'un **Spell** (359.3.c).
C'est donc cette tâche — le premier Spell jouable — qui donne son producteur à
`AwaitingKind::Reaction`, avec ses deux moitiés (contrat task-07) : le chemin humain
(`awaiting: reaction`, le Pass dans `legalActions`, chaque Pass = un pas consigné) et la
politique CPU `pass_always`. Le cycle FEPR de `ChainProcess` (task-02) l'attend.

### 1. Resolution atomique (§52, RFT-GAME-012)

`EffectExecutor::resolve(ChainItem)` termine **tout** l'effet avant que quoi que ce soit
d'autre ne soit traité. Les triggers levés pendant la résolution sont collectés, pas
résolus : ils deviennent des Outstanding Tasks (382) une fois la résolution finie. Un
effet en cours ne crée jamais de pas d'`advance` — sauf s'il exige une décision (cible,
mode) qui n'a pas pu être prise à la finalisation ; ces cas se recensent dans le corpus
avant d'être codés.

### 2. Triggered Abilities

- Le moteur émet des événements internes nommés (vocabulaire fermé, dérivé de ce que les
  triggers du corpus écoutent réellement — recenser d'abord). **Internes** : consommés par
  le détecteur de triggers dans le même pas, jamais persistés ni exposés — ce ne sont pas
  les `events[]` que §12.12 interdit.
- Détection : condition remplie → l'ability va sur la Chain comme Pending (même processus
  que jouer, §51) ; plusieurs simultanées → `order_triggers` si un choix existe.
- Le Front et l'IA ne déclenchent jamais rien (RFT — le moteur détecte, §50).

### 3. Couverture mesurée, jamais devinée

Le pendant runtime de `report-gaps` : chaque `effectId` du dictionnaire est `exécutable`
ou `écarté nommément`. Une commande (suggestion : `riftbound:effects:coverage`, même
famille que `riftbound:kpi:coverage`) croise le vocabulaire avec les handlers écrits et
publie le reste — jamais un handler silencieusement absent qui ferait d'une carte jouée
une carte à moitié résolue. Un Chain Item dont un effet n'est pas couvert **refuse de se
jouer** (code de refus dédié, ex. `effect_not_executable`) plutôt que de résoudre
partiellement : la carte reste injouable et le rapport dit pourquoi.

### 4. Ordre d'extension

1. Effets à cible unique évidente et opération déjà portée par `Boardgame`/actions
   existantes (draw, channel, recycle, exhaust, ready) ;
2. `deal`/`heal` — exigent le suivi des dégâts sur `CardInstance` (préalable posé ici,
   consommé par task-05 et 06) ;
3. cibles à choisir (756) → producteur `target` ; modes (750) → `choice` ;
4. triggers (When/At), puis 382.

Chaque palier élargit la liste des cartes jouables — mesurable par la commande de
couverture, corpus entier, à chaque palier.

## Décisions ouvertes ⚖️

- Le vocabulaire des événements internes : à dériver du recensement des triggers du corpus
  (les artefacts CardAst les portent) — montrer le recensement avant de figer l'enum.

## Critères d'acceptation

- Un Spell réel du corpus (choisi avec Raulnet dans le palier 1) se joue de bout en bout ;
  un Spell hors périmètre est refusé avec `effect_not_executable`, jamais résolu à moitié.
- Un trigger réel se déclenche par le moteur seul et passe par la Chain.
- La commande de couverture tourne sur tout le corpus et son chiffre figure dans la
  roadmap (« N cartes jouables / 1 180 artefacts »).
- Atomicité testée : un effet qui lève un trigger termine avant que le trigger n'entre en
  file.

## Hors périmètre

Les morts et le Victory Check (task-05 — le suivi des dégâts est posé ici, ses
conséquences non) ; le combat (task-06) ; les Replacement Effects et Passive/Static
continus (`LayersResolver` — les écarter nommément dans la roadmap avec ce qui les
débloque) ; toute exécution Lua.
