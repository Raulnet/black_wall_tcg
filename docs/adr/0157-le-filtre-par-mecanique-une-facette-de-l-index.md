# ADR 0157 — Le filtre par mécanique : une facette de l'index, des dimensions fermées, le deck builder seul

**Date** : 2026-10-15
**Statut** : acceptée
**Décideur** : Raulnet — demande du 2026-10-14 (« *si je cherche des cartes qui fournissent de la DRAW, je devrais
pouvoir avoir un filtre* ») et consigne « *reliées à Riftbound, aucun intérêt pour Cyberpunk ou autre* » ; les trois ⚖️
de la task-234 tranchés d'avance au merge de la 233 sur les recommandations du dossier (n°1 A, n°2 B, n°3 A).
**Task** : `docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md`

## Contexte

Le relevé de la 233, fait en parcourant les artefacts à la main, comptait 10 remises en main amies là où l'index en
range 17 : six sont payées en **coût additionnel**, et un parcours des seuls nœuds `action` ne les voit pas. Toute
recherche d'une mécanique qui ne passe pas par l'index perd des cartes — et la clef de l'index (`fills:return:self`)
écrase ce que le nœud porte : unité ou gear, effet ou coût, depuis où, vers où.

## Décision

**Une facette de mécanique se DÉRIVE de l'AST au passage de l'index** (`InteractionIndex.json` **1.2**, section
`mechanics`, à côté de `provides` / `requires` / `selfReplays` qui ne bougent pas) : une entrée par nœud porteur d'un
verbe, d'un déclencheur ou d'un mot-clef, en dimensions fermées (`verb` · `as` · `whose` · `what` · `from` / `to`), et
**un index inversé par dimension et par valeur** ; un filtre est une intersection, une valeur par dimension, tranchée
sur l'entrée (⚖️ n°1 A). Elle est servie par `GET /api/riftbound/cards` et le deck builder **seuls** — le Core ne gagne
ni enum, ni table, ni vocabulaire, ni contrat (⚖️ n°2 B, ADR 0064). `as: cost` couvre coût additionnel, d'activation et
d'un « *pay X to do Y* », le sous-type restant dans l'entrée (`costOf`), jamais dans un index inversé (⚖️ n°3 A).

## Conséquences

- Le deck builder gagne un sélecteur « Mechanic » libellé par `EffectDictionary.json`, `EventDictionary.json` et
  `KeywordDictionary.json`, et quatre affinements ; aucun module JS neuf.
- Aucune colonne en base, aucune catégorie saisie : la facette se reconstruit à chaque `riftbound:index:build`.
- Aucun score, aucun rang, aucun synonyme : une mécanique que le dictionnaire ne nomme pas n'a pas de facette.
- `/cards` (Core, tous jeux) ne filtre pas par mécanique ; la forme du contrat (`CardMechanicsInterface`) reste écrite
  dans le dossier pour le jour où le ⚖️ n°2 serait rouvert.

## Corps

<a id="facettes-234"></a>
## La facette — une entrée par NŒUD, des dimensions fermées, un index inversé par dimension

Le builder émet, pour chaque nœud porteur d'un verbe, une **entrée de mécanique** aux dimensions fermées :

| Dimension | Valeurs | D'où ça vient |
|---|---|---|
| `verb` | un `effectId` du dictionnaire (`draw`, `return`, `kill`, `recycle`, `play`…), ou `listen:{eventId}` pour un déclencheur, ou `keyword:{id}` pour un mot-clef porté ou accordé | `effectId`, `trigger.events` (+ `alternatives`), `kind: keyword`, `grantedKeywordId` |
| `as` | `effect` · `cost` (coût additionnel, coût d'activation, « *as an additional cost* ») · `trigger` · `keyword` | la position du nœud dans l'artefact |
| `whose` | `friendly` · `enemy` · `any` · `self` (la carte elle-même) | `target.filter.controller`, `subject.object` |
| `what` | `unit` · `gear` · `spell` · `rune` · `battlefield` · `card` · `any` | `target.filter.cardTypeIds` |
| `from` / `to` | une zone du vocabulaire (`hand`, `trash`, `main_deck`, `board`, `banishment`…) ou `null` | `fromZone`, `toZone`, la table des zones sinon |

Puis **un index inversé par dimension et par valeur** (`mechanics.byVerb[draw] = [cartes]`, `byAs[cost]`, `byWhose[friendly]`,
`byWhat[unit]`, `byFrom[trash]`, `byTo[hand]`), dans la section `mechanics` d'`InteractionIndex.json` **1.2**, **à côté** des
clefs `provides` / `requires` et de `selfReplays`, qui ne bougent pas d'une ligne (les chaînes les lisent). Un filtre est une **intersection** de
valeurs, une par dimension : « remet en main une unité amie » = `verb:return ∧ whose:friendly ∧ what:unit ∧ to:hand` ;
« fournit de la pioche » = `verb:draw`. Deux verbes ne se composent pas en une clef : « remet en main ET pioche » est deux
critères posés à la suite, l'intersection des deux listes — jamais une mécanique composée inventée.

**Ce qui est interdit, nommé :** aucun score, aucun rang, aucune « force » d'une mécanique ; une carte est dans la liste ou
n'y est pas. Pas de synonymes libres : `verb` est le vocabulaire fermé du dictionnaire d'effets, et une mécanique que le
dictionnaire ne nomme pas n'a pas de facette — c'est `riftbound:keywords:discover` qui garde l'entrée, pas ce filtre.

<a id="arbitrages-234"></a>
## ⚖️ — tranchés d'AVANCE au lancement (2026-10-15, au merge de la 233)

**Tranchés sur les recommandations du dossier, Raulnet n'étant pas là au lancement** (règle d'enchaînement : la
suivante part au merge de la précédente) : **n°1 A**, **n°2 B** (le deck builder et l'API Riftbound seuls ; T3 ne se joue
pas, le Core ne gagne rien), **n°3 A**. Raulnet peut rouvrir l'un des trois au retour de l'agent ; un ⚖️ rouvert se
rejoue en tranche, il ne se devine pas en cours de route.

**⚖️ n°1 — des DIMENSIONS ou une clef composée.** **A** — cinq dimensions fermées et un index inversé par valeur,
l'intersection faite à la requête (ci-dessus). **B** — une clef composée par nœud (`return:cost:friendly:unit:to:hand`) et
une liste par clef. **Recommandation A** : B rend le sélecteur impossible (une clef par combinaison, des centaines
d'options) et retombe sur le tag plat que §5.2 refuse ; A est ce que `domain[]` fait déjà avec un tableau.

**⚖️ n°2 — les deux écrans, ou le deck builder seul.** **A** — les deux, le deck builder d'abord (T2 puis T3), `/cards`
par un contrat de passage opaque (`supports(Game)`, des chaînes que le Core ne lit pas — `DeckChainsInterface` recopié).
**B** — le deck builder et l'API Riftbound seuls ; `/cards` en task à part, ou jamais. **Recommandation B, depuis la
consigne de Raulnet du 2026-10-14** (« *reliées à Riftbound, aucun intérêt pour Cyberpunk ou autre* ») : le deck builder
est l'écran qui construit, et c'est l'API Riftbound que Fable interrogera pour un relevé ; T3 ne se joue que si Raulnet le
demande au lancement, et alors sans un mot de vocabulaire côté Core.

**⚖️ n°3 — la dimension `as` distingue-t-elle coût ADDITIONNEL et coût d'ACTIVATION ?** **A** — non : `cost` couvre les
deux, le lecteur veut « cette carte me demande de rendre une unité » (Raulnet construit un deck, pas un moteur). **B** —
deux valeurs, `additional_cost` et `activation_cost`. **Recommandation A**, en gardant le sous-type dans l'entrée (pas dans
l'index inversé) pour que la 233 puisse le lire si elle en a besoin.

## Origine

`docs/tasks/task-234-le-filtre-par-mecanique-l-index-servi-au-navigateur-et-au-deck-builder.md`, sections
`#facettes-234` et `#arbitrages-234` (commit `b2b88518`), tranches T1, T2 et T4.
