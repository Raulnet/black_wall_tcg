# ADR 0055 — Schéma Boardgame 1.40 — `deflect` est une valeur de `activeEffects[].keyword` (809.2, 809.3)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-91 (option A), tranché d'avance par Raulnet
**Task** : `docs/tasks/task-91-deflect-accorde.md`

## Contexte

```
809.1.b.2. The X is referred to as the Deflect Value.
809.1.b.3. If X is omitted, it is presumed to be 1.
809.1.d.   It is an effect that imposes a Mandatory Additional Cost on Spells and Abilities that
           choose the Game Object that has this ability.
809.2.     If a Game Object has Deflect, or has been granted Deflect, and is granted Deflect by an
           additional source, the Deflect Value of all granted Deflect keywords is summed.
809.3.     Deflect, and whether or not a Game Object has Deflect, is a characteristic of the
           permanent and may be checked or referenced by other Game Effects.
477.2.a.   This layer deals with non-Copy effects that grant, remove, or replace the abilities or
           rules text of Game Objects. Keywords …
```

`[Deflect]` n'était dans aucune des cinq familles de `GrantableKeywords`, et
`AdditionalCost` `#pourquoi-pas-grantable` donnait le motif : la 809 ne modifie pas ce qu'un objet
**fait** sur le plateau, elle impose un coût additionnel au moment du ciblage. Ce motif est celui
d'`[Accelerate]`, et il repose sur une phrase de règle qui n'appartient qu'à lui — la 805.3,
« *Accelerate has no function while on the board* ». **La 809 n'écrit aucune phrase de ce genre.**
Elle écrit deux fois l'inverse : la 809.2 parle d'un Deflect « *granted … by an additional source* »,
et la 809.3 en fait une **caractéristique du permanent**, mot pour mot ce que la 810.3 dit de
Ganking et la 816.3 de Temporary.

Onze cartes du corpus l'accordent, toutes par une passive **relue** (363 amie, 824 Level, 828
Empowered) — et le lecteur du surcoût lisait la carte **imprimée**
(`RiftboundEffectCompiler::deflectValueOf(cardId)`), dont le docblock avouait « *la Deflect accordée
n'est pas lue et ne peut pas l'être* ».

## Décision

`[Deflect]` devient une **sixième famille** de `GrantableKeyword` — `AdditionalCostKeyword`, une
seule valeur —, donc `activeEffects[].keyword` PEUT désormais porter `deflect` et
`Boardgame::SCHEMA_VERSION` passe à **1.40**.

## Conséquences

- **Un payload 1.39 se lit « *aucun effet actif n'accorde `[Deflect]`* »**, ce qui est la lecture
  EXACTE : le compilateur refusait `grant_keyword:deflect` par son nom, donc rien ne pouvait en
  poser un ;
- **une valeur de plus dans un champ existant fait monter la version comme une clef de plus** — la
  doctrine de l'[ADR 0033](0033-schema-1-20-ganking-accorde.md) mot pour mot, et pour la même
  mécanique : `ActiveEffect::fromArray()` relit ce champ par `GrantableKeywords::from()`, qui
  **lève** sur un identifiant qu'aucune famille ne connaît ;
- **elle monte alors qu'aucune carte du corpus ne pose un Deflect « *this turn* »**, et c'est
  assumé : « *une version dit ce qu'un payload peut PORTER*, pas ce que le moteur en fait ». C'est
  l'inverse exact de l'[ADR 0024](0024-la-task-30-ne-fait-pas-monter-la-version.md) — là-bas un
  champ était posé sans écrivain et la relecture ne changeait pas de sens ; ici la relecture change
  de sens et la version monte, même sans écrivain ;
- **elle est la SECONDE famille à porter un X**, après `MightKeyword` : la 809.2 somme dans les mots
  de la 807.2, là où la 810.2, la 815.2, la 816.2 et la 822.2 disent « *redundant* ». Les quatre
  gardes de cohérence du dossier (`ActiveEffect` `#coherence`, `ContinuousGrant` `#coherence`,
  `ContinuousGrantShape::grantedValue()`, `RiftboundEffectCompiler::grantedKeywordValue()`) posaient
  la question sous la forme `!$keyword instanceof MightKeyword`, c'est-à-dire quatre copies d'une
  réponse qui n'en avait qu'une : elle vit désormais au registre,
  `GrantableKeywords::carriesAValue()` `#un-x-ou-pas` ;
- **le résolveur de Might ne la voit pas et n'a pas eu une ligne à changer** — `abilityLayer()`
  boucle sur `MightKeyword::cases()` et compare par `===` : c'est le **type** qui l'interdit, pas un
  contrôle (⚖️ n°1 de la task-28, option B), pour la sixième fois ;
- **l'option B est écartée** — un vocabulaire à part, hors `GrantableKeywords`, relu par les seules
  passives et sans schéma : elle aurait fait deux façons de dire « mot-clef accordé », et la
  première carte « *give a unit [Deflect] this turn* » aurait demandé de tout refaire.
