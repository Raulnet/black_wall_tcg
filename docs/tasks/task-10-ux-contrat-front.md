# Task 10 — UX : le contrat front (Decision Request, Game View, feedback)

**Volet UX, dérivé de `.local/design/boardgame_ux.md` (hors dépôt — ces specs recopient ce
qui engage). Dépend de : 01. Démarre : maintenant. Les tasks 11-13 s'appuient dessus.**

## Objectif

Le front sait toujours répondre à « quelle décision maintenant, et comment la montrer » —
sans jamais recalculer une règle. Cette tâche fixe la traduction du contrat conceptuel du
document UX (`DecisionRequest`, `PlayerGameView`, `LegalGameAction`) vers ce que le dépôt
possède déjà, et le cycle de feedback d'une Command (pending → accepted/rejected).

## Références

- UX : §3-11 (Server Authority, Decision Request, Game View), §77-81 (feedback,
  synchronisation, reconnexion), §98 (RFT-UX-001/002/012), §100 (flow principal).
- Design : `docs/getdesign.md` §12.12 (le contrat d'état, `awaiting.kind` et ses neuf
  composants). Repo : `.agent/routing.md` (advance un-pas, `seq`), task-09 (projections).

## Arbitrages rendus — la traduction, pas une nouvelle structure

| Concept UX | Réalisation dans le dépôt | Verdict |
|---|---|---|
| `DecisionRequest` | `projection.awaiting` (`AwaitingKind` + `seat` + `rule`) + `legalActions` | **Aucune structure nouvelle.** Les champs `id`/`gameId`/`gameVersion`/`playerId`/`type` existent sous d'autres noms (`seq`, `awaiting.seat`, `awaiting.kind`) |
| `type` (MAJUSCULES, 14 valeurs) | Le vocabulaire reste `AwaitingKind` (9 valeurs fermées). Mapping : MULLIGAN→`mulligan`, DISCRETIONARY_ACTION→`discretionary`, CHOOSE_TARGET→`target`, CHOOSE_PAYMENT→`pay`, CHOOSE_OPTION→`choice`, REACTION/PASS_PRIORITY→`reaction`, SHOWDOWN_ACTION→`showdown`. **PLAY_CARD, END_TURN, CHOOSE_LOCATION ne sont pas des kinds** : les deux premiers sont des entrées de `legalActions` sous `discretionary`, la Location est un choix du Process of Play (task-03) | La liste UX est une cible de *présentation* ; le vocabulaire moteur ne s'étend que par conversation |
| `gameVersion` | `seq` — déjà porté par `POST /action`, `409` sur périmé | Rien à créer |
| `constraints` / `context` / `uiHints` | Extensions **de `legalActions`** (`minSelections`, `validTargets`, `preferredInteraction`…), ajoutées **avec leurs producteurs** par les tranches 03-06 — jamais en `null` d'avance | Même règle que tout champ de projection |
| `PlayerGameView` | `projection` (task-09). « Un champ peut être `null` quand le concept est inactif » se lit : le champ **existe quand son producteur existe**, et vaut alors `null`/`[]` quand rien n'est actif | Compatible |
| `expiresAt` | **Écarté, nommé** : aucune décision n'a de limite temporelle, aucun producteur | Le jour d'un mode chronométré |
| Reconnexion (§81) | **Déjà satisfaite** : thin shell — le premier geste du JS est `GET /state`, à chaque chargement | Rien à créer |

## Existant

| Quoi | Verdict |
|---|---|
| `session-play.js` (1 164 l.), `session-mulligan.js`, `session-turn.js`, `hand.js` | **Mettre à jour** : c'est ici que le cycle de feedback se structure. La migration `state`→`projection` (task-09 §4) se poursuit à chaque passage. |
| `RiftboundSessionProjection` | **Étendre** au rythme des producteurs, jamais avant. |
| `error.code` fermé sur les `422` (task-01) | **Consommer** : c'est lui qui alimente le message de rejet lisible. |

## Spécification

### 1. Le cycle d'une Command côté front (§77-79)

```
interaction → Command envoyée → état UX WAITING_SERVER (double envoi impossible)
   → 2xx : appliquer la nouvelle projection, animer la transition
   → 422 : revenir à la dernière projection autoritaire + message dérivé de error.code
   → 409 : re-fetch silencieux de l'état puis re-présenter (le seq a bougé)
```

- Le message d'un `422` est **dérivé du code fermé** (une table code → phrase française
  côté front, complétée à chaque nouveau code) — jamais du message serveur brut, qui est
  un texte de règle en anglais destiné au journal. Un code inconnu du front s'affiche tel
  quel avec sa règle : bruyant, jamais silencieux (même principe qu'un `kind` inconnu).
- Un rejet issu d'une interaction annulable (drop raté) ne produit **pas** de dialogue —
  retour visuel simple (UX §22).

### 2. L'état UX (§86) — présentation, jamais règle

Une petite machine d'états **de présentation** dans `session-play.js` (IDLE,
CARD_SELECTED, CHOOSING_*, WAITING_SERVER, ANIMATING…). Elle ne décide d'aucune légalité :
elle traduit `awaiting.kind` + `legalActions` en mode d'interaction. Un `kind` sans
composant écrit = erreur bruyante à l'écran (le contrat §12.12 du design l'exige déjà).

### 3. Ce que cette tâche livre concrètement

La refonte de la boucle existante de `session-play.js` autour de ces deux contrats (cycle
de Command + machine UX), à producteurs constants — mulligan et discretionary. C'est une
tranche de **consolidation** : aucun pixel nouveau, mais le socle sur lequel les tasks
11-13 poseront leurs composants sans réécrire la boucle à chaque fois.

## Décisions ouvertes ⚖️

Aucune propre à cette tâche — les arbitrages sont rendus ci-dessus ; s'ils grincent à
l'implémentation, remonter plutôt que contourner.

## Critères d'acceptation

- Double-clic sur une action = une seule Command (test manuel + garde dans le code).
- Un `422` réel affiche la phrase du code ; un code retiré de la table s'affiche en forme
  brute code+règle (testable en en simulant un).
- Un `409` re-synchronise sans dialogue d'erreur.
- `git grep "data.state" public/js/session-play.js` ne progresse pas (aucune nouvelle
  lecture de `state`).
- Les règles de `.agent/frontend.md` tiennent : pas de `style=""` inline, pas de
  librairie nouvelle, tokens `--rb-*` uniquement.

## Hors périmètre

Tout composant visuel nouveau (tasks 11-13) ; toute extension de `legalActions` sans
producteur ; WebSocket/SSE (le rythme reste le polling d'`advance`, décision §12.12).
