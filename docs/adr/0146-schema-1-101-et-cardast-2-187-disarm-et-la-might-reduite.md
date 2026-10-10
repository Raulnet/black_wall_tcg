# ADR 0146 — Schéma 1.101 et CardAst 2.187 — `[Disarm]`, et la Might réduite comme fait

**Date** : 2026-10-11
**Statut** : acceptée
**Décideur** : la task-223 (la deuxième des trois tasks de mot-clef de la 217), sans ⚖️ ouvert — le cadrage annonçait
« *Schéma d'état 1.101 (`pendingTriggers[].keyword` / `chain.items[].sourceKeyword` gagnent `disarm`, et l'amount de la
capacité synthétisée), ADR 0146, CardAst 2.187 si un champ naît* » (numérotation RUP5).
**Task** : `docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md`

## Contexte

```
831.1.b.   Disarm is an Attack Trigger.
831.1.c.3. If X is omitted, it is presumed to be 1.
831.1.d.   Disarm is functionally short for "When I attack, give an enemy unit here -X [M] this turn."
831.1.d.1. Regardless of how many instances of the Disarm keyword a unit has, it will only trigger once using the
           total Disarm Value.
831.2.     If a Unit has Disarm, or has been granted Disarm, and is granted Disarm by an additional source, the Disarm
           Value of all granted Disarm keywords is summed.
359.3.f.2. Information referenced in an instruction in this way will be checked on execution of the instruction, unless
           specified otherwise by the effect.
479.4.a.   This layer deals with the mathematics of increasing and decreasing the numeric values of the traits of Game
           Objects.
```

`[Disarm]` est le premier mot-clef DÉCLENCHÉ dont la valeur se SOMME, imprimée comme accordée (831.2 : la 809.2 de
`[Deflect]` mot pour mot), et le premier de la famille synthétisée dont la capacité porte une valeur LUE sur sa source.
`Ahri, Confident` écoute un fait — « *When you reduce the Might of an enemy unit here by 1 or more* » — qu'aucun pas du
moteur ne criait : l'identifiant `might_reduced` n'existait que comme INSTRUCTION remplacée (`ChosenInstruction`, 370.1).

## Décision

**Schéma d'état 1.101**, ce qu'un payload peut désormais PORTER :

- `chain.items[].sourceKeyword` et son jumeau `pendingTriggers[].keyword` gagnent **`disarm`** ;
- le fait **`might_reduced`** (479.4, `GameEvent` `#une-might-reduite`), crié par `EffectExecutor::modify()` quand un
  effet pose un modificateur arithmétique négatif d'au moins 1 sur une unité du Board — siège : le contrôleur de
  l'effet ; objet : l'unité ; Location notée (`at`) ;
- sa clef de fait **`reduced_by`** (`EventFact` `#le-montant-de-la-reduction`), le montant posé.

**Le X de `[Disarm]` n'est PAS stocké dans l'item** — le cadrage le proposait (« *l'amount de la capacité synthétisée* »),
la 359.3.f.2 le tranche autrement : « *-X* » est une information de la SOURCE, relue à l'exécution. La capacité
synthétisée porte un `DerivedAmount::ofKeywordValue(Disarm)`, que `LayersResolver::disarmValueOf()` somme à l'instant où
l'instruction s'exécute ; une source qui a quitté le Board ne rend rien et l'instruction est ignorée (359.3.f.2.a).

**L'accord se somme par le MOT-CLEF et non par la famille** : `TriggeredKeyword::sumsItsGrants()` répond vrai pour la
seule 831.2, et `GrantableKeywords::carriesAValue()` le lit. `carriesAmount()` (une carte IMPRIME un X) ne le pouvait pas :
`[Hunt]` et `[Vision]` impriment un X sans qu'aucune règle ne somme leurs accords.

**CardAst 2.187** : la restriction de déclencheur **`reduced_by`** (`atLeast`, « *by N or more* ») et `might_reduced` lu
comme verbe de déclencheur (« *reduce the Might of* »). « *You control no other units* » (un compte `at_most 0`),
« *a facedown card here* » et le rappel fermé par « ). » ne font naître aucun champ.

## Conséquences

- Les 11 impressions `[Disarm]` entrent : RAD 27 · 129 · 21 → 27 · 140 · 10, les cinq Sets publiés restent à zéro refusée.
- Le même identifiant `might_reduced` a deux lectures, l'INSTRUCTION remplacée (370.1) et le FAIT ; aucune ne lit l'autre.
- Une baisse d'une PASSIVE (363) ne crie pas : ce n'est pas un effet qui réduit à un instant.
- `Clanging Sentry` n'est pas taguée `Mech` au corpus alors que l'exemple de la 831.2 la fait l'être : elle accorde
  `[Disarm]` à ses Mechs et pas à elle-même — un défaut du corpus nommé, non corrigé à la main.
