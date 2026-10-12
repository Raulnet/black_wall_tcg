# ADR 0151 — Schéma 1.104 et CardAst 2.190 — une troisième source de Bonus Damage, un coût « kill this », un compte noté et un type deviné

**Date** : 2026-10-12
**Statut** : acceptée
**Décideur** : la task-228 (deuxième du plan 33), sur quatre ⚖️ tranchés par Raulnet au lancement, tous en A — « *Tout
en A* » (numérotation RUP5).
**Task** : `docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md`

## Contexte

```
713.         Bonus Damage is an intrinsic property that can be granted to Deal actions …
808.1.d.3.   Before the card is moved to the Trash, note its location, its attributes, and any other details …
383.3.b.1.   The cost must be paid in order to finalize the Triggered Ability to the Chain.
428.3.       Cards and effects can refer to cards that were banished by the same object.
391.2.       Delayed Triggers are Triggered Abilities that can be recognized by describing a specific time of the turn …
359.3.e.11.  Instructions that can be partially followed are followed as much as possible and negated otherwise.
760.         Some Game Effects may instruct a player to name or guess a card, type, or tag.
103.3.       A Main Deck of at least 40 cards: A Chosen Champion Unit, as well as Units, Gear, and Spells
```

Cinq impressions de Radiance demandent quatre lectures : un Bonus Damage borné par la SOURCE de l'item (`Ziggs,
Short-Fused` ×2), un coût de base « *kill this to* » et la carte bannie par la source (`Dockside Lock-Up`), une retardée
de fin de tour qui joue autant de jetons que le pas précédent en a tués (`Hexplosive Minefield`), un type de carte deviné
par l'adversaire désigné (`Scrutinizing Scope`). Deux d'entre elles demandent qu'une donnée survive à la résolution : le
compte des tués et le type deviné.

## Décision

**CardAst 2.190** :

- `BonusDamageModifierNode.sources` gagne `abilities`, et le nœud gagne `sourceFilter` (optionnel, émis avec
  `abilities` seul) — le type et le camp de l'objet dont la capacité résout : « *Abilities of friendly gear* » ;
- « *the banished card* » est une cible de détermination `the`, `is_banished_with_me`, sans type : la carte que la source
  a bannie (428.3) ;
- « *friendly Bomb tokens* » lit `is_token` ; « *At end of turn, X* » en tête d'une phrase de séquence est un
  `delayed_ability` sur `ending_step_started` ; « *play that many Bomb tokens to a single battlefield* » est un `repeat`
  compté sur la liaison du pas précédent autour d'un `create_token`, le type du jeton lu dans `RuleTokens.json` (187.12) ;
- `NameTagEffectNode.names` gagne `card_type` et le nœud gagne `source` (optionnel) — le joueur qui devine ;
  `SelectorFilterNode.hasNamedType` (optionnel, émis à `true`) — « *if it has that type* ».

**Schéma d'état 1.104** : la valeur `card_type` de `NamingVocabulary` (`named[].vocabulary`). Un payload 1.103 se lit
« *aucun nommage ne portait un type* », lecture exacte. **Le compte de `Hexplosive Minefield` n'est pas une clef d'état** :
il voyage dans les `choices` de l'adresse de l'entrée retardée (`DelayedAbility::countKey()`), la table opaque que
l'entrée, sa capacité en attente et son Chain Item sérialisent déjà.

**Les quatre ⚖️ en A** : le `[Deathknell]` d'un Bomb mort est la capacité d'un gear ami (808.1.d.3) ; sans carte bannie
par la source, « *kill this* » est payé et le `play` nié (383.3.b.1, 359.3.e.11) ; « *that many* » compte les Bombs
effectivement tués (rejoints un Trash) ; le type deviné se choisit parmi unité, gear, sort (103.3).

## Conséquences

- Les cinq impressions entrent : 263 / 1 110 / 9 → la couverture publiée au dossier de la task, RAD 30 · 153 · 9 → idem.
- Un item retardé peut demander la case d'un token : l'arrêt se clefe par son identité (`ChainItem::waitingKey()`).
- La question de nommage peut être servie à un autre siège que le contrôleur (`PlayCard` `#nommer`).
- Plus aucun sort de Radiance n'est refusé : les témoins des tests de la couche `not_executable` sont remplacés.

## Corps

Voir le dossier de la task, sections `## Livrée` (`#ecarts-228`) et `## Mesures` : la décision y est écrite carte par
carte, avec le relevé d'entrée et de sortie.

## Origine

`docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md`, tranches T1 à T6.
