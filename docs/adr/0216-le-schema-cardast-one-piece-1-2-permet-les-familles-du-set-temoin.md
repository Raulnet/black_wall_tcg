# ADR 0216 — Le schéma `CardAst` de One Piece 1.2 permet les familles du Set témoin, avant qu'un parseur les produise

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/1.2.1, sur les ⚖️ E4-10 à E4-19 tranchés par l'[ADR 0214](0214-le-schema-cardast-one-piece-monte-en-1-2-une-seule-montee-dix-familles.md) — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/1.2.1-cardast-schema-json-1-2.md`

## Contexte

Le Set témoin `OP-01` n'a laissé aucun reste qui tienne à un parseur : chacun tient à une forme que le schéma 1.1 ne
sait pas écrire (`src/Plugin/OnePieceCardGame/document/ast/op-01.md#montee`). L'ADR 0214 a décidé une seule montée,
dont les noms de champ restaient des propositions, et la règle 3 du découpage veut qu'un contrat livré ne change que
par version et ADR.

## Décision

`CardAst.schema.json` monte en **1.2**, et un artefact 1.1 est refusé (`schemaVersion`). La 1.2 **permet** ces nœuds ;
aucun parseur ne les produit encore, et le compilateur écrit chaque champ nouveau à `null` ou `false` :

- **`Instruction.actor`** (E4-11) — un sélecteur, qui accomplit le verbe ou que l'interdiction vise ; `null` à
  l'impératif (8.4.4.3) et quand le sujet subit le verbe. `target` subit toujours le verbe.
- **`Cause`** (E4-12) — `cause` (`causes.json` 1.0 : `battle` 7.1.4.1.2, `card_effect` 8.1.1), `owner` de l'effet,
  `agent` (un sélecteur), `source` ; sur `Instruction.cause` et sur `ConditionLeaf.cause`. **Écart au cadrage** :
  `ConditionLeaf` gagne aussi `verb`, l'événement d'une fenêtre nommé par un verbe d'`instructions.json` (subi avec le
  prédicat `is`, accompli sans prédicat) — sans lui, la cause d'« is K.O.'d by your opponent's effect » n'a pas de
  verbe auquel se rattacher ; c'est aussi la famille `passive_event` du registre (`OP01-061`).
- **`Instruction.zone`** (E4-13) — un `ZoneRef`, la zone objet (« shuffle your deck »), distincte de `from` / `to`.
- **L'anaphore par participe** (E4-14) — **aucun champ** : « the revealed card » est un sélecteur au déterminant
  `definite` dont `refersTo` reprend la cible du verbe du participe. `refersTo` n'est plus exigé que d'une anaphore
  `resolved: true`.
- **Le fait passé** (E4-15) — le filtre **`past_event`** (et non `event`, identifiant déjà pris par la catégorie
  Événement de `selector.json`) et sa valeur `EventValue` : `verb`, `object` (présent quand le qualifié a accompli le
  verbe), `cause`, `duration`.
- **L'alternative** (E4-16) — `FilterAny` (`any`, au moins deux filtres) entre deux caractéristiques d'un groupe ; entre
  deux actions, une instruction sans verbe ni prédicat dont `choices` porte au moins deux options, la deuxième et les
  suivantes ouvertes par le lien **`or`**, qui entre dans `Link` (8.4.4).
- **Le pluriel nu** (E4-17) — `Quantity.implicit` : `all`, `value` et `comparator` `null`, `source` `null`. **Aucun
  parseur n'est touché** : écrire `all` implicite demande de savoir qu'un nom est au pluriel, plus qu'une ligne de
  `Ast/Selector/` ; la E4/2.3.2 le fera.
- **Les valeurs calculées** (E4-18) — `Count` (`counted` un sélecteur, `divisor` ≥ 1, `multiplier` signé, `source`),
  valeur possible d'un `Modifier`, d'une `Quantity` et d'un `Filter` ; `Modifier.additional` ; `CardValue` (`of` un
  sélecteur) pour la relation entre deux cartes et l'exclusion possédée.
- **E4-19** — le verbe `treat_name_as` (2.1.3) et `Instruction.name`, une `Reference` de nom ; `CardEffect` (`of` la
  carte, `window` la fenêtre qui désigne l'effet) comme cible.

Les dictionnaires touchés montent : `instructions.json` 1.1 (`treat_name_as`), `selector.json` 1.3 (`past_event`, et
`stage_card` redéfinie « où qu'elle soit », `rule: null`, comme `character_card` en 1.1 — `OP10-057` l'imprime pour un
Lieu sur le terrain), `connectors.json` 1.1 (`or` coordonne aussi deux actions), `effect-families.json` 1.1
(`treat_name_as` écarté), `lexicon.en.json` 1.4 (`treat_name_as` et `past_event` déclarés sans forme jusqu'à la
E4/1.4.3) ; `causes.json` 1.0 est créé.

## Conséquences

- Les 2 941 artefacts régénérés sont ceux de la 1.1 aux champs nouveaux près ; aucun compte de couverture, aucun banc,
  aucun compte de l'index des effets ne bouge.
- Seize fixtures **du contrat** (`tests/Plugin/OnePieceCardGame/Fixtures/CardAst/contract/`) montrent chaque famille
  sur une carte réelle ; aucun test ne les compare à l'assembleur, et la task nommée par leur `producedBy` (2.3.2,
  2.4.1, 2.4.2) les déplace vers `valid/` ou un test d'or quand son parseur les produit. Sept fixtures fautives tiennent
  les contraintes nouvelles.
- Restent dehors, nommés dans `document/ast/schema.md#dehors` : la règle de construction de deck (`OP01-075`), la
  fenêtre imprimée dans une clause, l'action « attack » d'une interdiction ou d'une permission (le choix entre un
  verbe nouveau et l'événement `attacks` n'est pas donné), une condition de validité dans une option (`OP15-092`), les
  comparaisons strictes et l'existence, une alternative entre deux zones.
- L'assembleur garde sa réécriture des anaphores ouvertes (`OpenAnaphora`) jusqu'à la E4/3.1.1.

## Origine

Fiche 1.2.1 de l'étape E4 du chantier One Piece, livrée le 2026-11-16.
