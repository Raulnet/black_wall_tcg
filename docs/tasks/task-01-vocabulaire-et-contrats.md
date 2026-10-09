# Task 01 — Vocabulaire, Command et codes de refus

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Dépend de : rien. Débloque : le langage de toutes les autres tâches.**

## Objectif

Fixer le vocabulaire que le moteur, l'API, les tests et les logs emploieront pendant tout
le chantier — et donner aux refus un identifiant stable. Aucun comportement de jeu nouveau :
cette tâche rend le reste **nommable sans ambiguïté**.

## Références

- Guideline §2 (termes officiels), §36-37 (Command et sa validation), §42-43 (`Action` et
  `Reaction` sont des keywords Riftbound), §79 (réponse métier), RFT-GAME-008.
- Règles : 408 (Game Actions), 800-829 (keywords, dont Action et Reaction).
- `.agent/roadmap.md` § « Ce qu'une relecture externe du tour a ajouté » — le code de refus
  en vocabulaire fermé y est déjà un chantier nommé.

## Existant

| Quoi | Verdict |
|---|---|
| `POST /action` `{seq, actionId}`, `409` sur `seq` périmé | **Conserver.** C'est la Command de la guideline ; `seq` est `gameVersion`. |
| `TurnRuleViolationException`, `SessionActionRefusedException` — message + numéro de règle, `422` | **Mettre à jour** : ajouter le code fermé, garder message et règle. |
| `session_decisions.outcome` + `refused_reason` (le message mot pour mot) | **Mettre à jour** : consigner aussi le code. |
| `AwaitingKind` (9 valeurs, `producers()` asserté) | **Conserver tel quel.** C'est le Decision Request. |

## Spécification

### 1. Le lexique, écrit une fois

Quatre termes que RFT-GAME-008 interdit de confondre, à consigner dans un docblock central
(`Game/` — par exemple sur l'exception de refus ou un fichier de package) et à respecter
dans tout nouveau nom de classe, de test et de log :

| Terme | Sens | Interdit |
|---|---|---|
| **Command** | L'intention d'un joueur transmise au moteur : `{seq, actionId}` ou un pas de mulligan. Terme logiciel. | La nommer « action » dans un nouveau code moteur |
| **Game Action** | Catégorie des règles 408+ : Discretionary ou Limited. | S'en servir pour une notion HTTP |
| **Action** (keyword) | Permission imprimée sur une carte (800+), ouvre les Open States des Showdowns. | Tout usage logiciel générique |
| **Reaction** (keyword) | Permission incluant Action + jouer en Closed State. | Synonyme de « réponse du serveur » |

Les routes et champs existants (`/action`, `actionId`, `legalActions`) **ne sont pas
renommés** : le churn coûterait plus que l'ambiguïté qu'il corrige, et `legalActions`
désigne bien des Game Actions. Le lexique gouverne le code *nouveau*.

### 2. Les codes de refus — vocabulaire fermé

Un enum backé (suggestion : `Game/RefusalCode.php`), **dérivé des refus qui existent**,
jamais inventé d'avance — même discipline que tout vocabulaire fermé du projet. Recenser
par grep les `throw` de `TurnRuleViolationException` et `SessionActionRefusedException`,
donner un code à chaque site (ex. `stale_sequence`, `not_your_seat`, `unknown_action`,
`mulligan_already_taken`, `too_many_cards_set_aside`…), et faire porter le code par
l'exception à côté du message et du `rule`.

Contrat :

- le `422` JSON expose `error.code` (le code fermé) — le format d'erreur de
  `.agent/conventions.md` le prévoit déjà ;
- `session_decisions` consigne le code avec `refused_reason` ;
- un test s'accroche au **code**, plus jamais à une phrase ;
- chaque nouvelle tranche de 02→06 **ajoute ses codes au moment où elle crée le refus**,
  dans le même commit.

### 3. La réponse métier (§79)

La réponse d'`advance`/`action` porte déjà l'essentiel (`step`, `state`, `projection` avec
`awaiting` et `legalActions`). Les champs de §79 qui n'existent pas encore
(`turnState`, `priorityPlayer`, `focusPlayer`, `chain`, `combat`, `showdown`) arrivent
**chacun avec son producteur** (tasks 02, 06) — jamais en `null` d'avance : un champ que
rien ne remplit est un mensonge d'API, même contrat que les `AwaitingKind` sans producteur.

## Décisions ouvertes ⚖️

Aucune — cette tâche est entièrement dérivable de l'existant. Si le recensement des refus
révèle deux sites qui devraient porter le même code ou un site ambigu, montrer la liste à
Raulnet avant de figer l'enum.

## Critères d'acceptation

- Un test énumère `RefusalCode::cases()` et vérifie que chaque `throw` recensé en porte un
  (pas de refus anonyme) ; un test API vérifie `error.code` sur un `422` réel.
- Les tests existants qui s'accrochaient à un message de refus sont réécrits sur le code.
- `make test` et `make stan` muets ; la ligne correspondante de `.agent/roadmap.md`
  (« un code de refus en vocabulaire fermé ») est cochée.

## Hors périmètre

Tout comportement de jeu ; le renommage de routes ; les codes des refus **futurs** (ils
naissent avec leurs tranches).
