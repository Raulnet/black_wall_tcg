# ADR 0118 — Le Split se répartit en résolution, et le CPU tue dans l'ordre des cibles

**Date** : 2026-10-07
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-186, option A, tranché le 2026-10-07) ; la task-186 l'implémente.
**Task** : `docs/tasks/task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md`

## Contexte

```
355.14.b. The Targets are chosen when the spell or ability is finalized on the chain.
355.14.c. A number of Targets can only be chosen up to, and not exceeding, the initial amount of damage available
          when the spell is played.
355.14.e. The choice of how much damage is divided across the split is not decided until the resolution of the
          spell or ability.
355.14.g. Valid damage is a positive integer amount, greater than or equal to 1 damage.
355.14.h. If, at resolution of the spell or effect, there are more Targets than available damage to divide, then the
          player who controls the effect dealing damage determines which Targets cease being Targets.
355.14.h.1. That player cannot choose to have fewer Targets than they have damage to split …
```

`Alpha Strike` — « *Choose a friendly unit. It deals damage equal to its Might split among enemy units at
battlefields. Then for each unit this kills, do this: Gain 1 XP.* » — est la carte que la 355.14.h.1 cite. Le Split
existait depuis la task-145 pour `Volibear, Furious` (montant imprimé, arrêt `SuspensionStage::Split`, schéma 1.55,
ADR 0078) ; il refusait un montant DÉRIVÉ (`deal_damage.distribution`), et la 355.14.h y était tranchée sans question
(les premières cibles désignées étaient gardées). Le ⚖️ n°1 offrait A (une question de répartition en résolution, une
politique CPU nommée) ou B (un refus nommé, le Split confié à une task à part).

## Décision

**A.** `Alpha Strike` passe par le code de `Volibear` :

- la clause de cibles est « *any number* » à la compilation, et son maximum se chiffre à la QUESTION sur la Might
  courante de celui qui frappe (`TargetRequirement` `#au-plus-sa-might`, 355.14.c) ;
- le montant se relit en résolution (`EffectExecutor::splitTotal()`, 355.14.e) ;
- **la 355.14.h est la question de répartition elle-même** : quand il y a plus de cibles que de dégâts, chaque part
  offerte vaut 1 (`PlayCard::splitCeiling()`) et les cibles restées sans part quand le montant est épuisé ont cessé
  d'être des cibles — la lecture de `Volibear` (garder les premières) est remplacée, défaut antérieur nommé ;
- **la politique CPU par défaut devient `lethal_in_order`** (`ResolvedSeatProfile::$split`) : la plus petite part
  létale (142.4.b) à la première cible qu'une part peut tuer, sinon l'aveu `first_legal_target`. La mécanique vérifie
  chaque part ; la politique ne lit qu'une vue (`OfferedSplit::$lethal`), ADR 0065.

**Aucun schéma ne monte** : l'arrêt `Split` existe (1.55), le maximum se dérive, et les parts vivent dans les choix
opaques de l'item comme avant.

## Conséquences

- `Volibear, Furious` répartit désormais par `lethal_in_order` sur un siège CPU ; aucune paire de référence mesurée ne
  le joue (seule `voilbear_dragon_storm` le porte).
- « *For each unit this kills* » est la lecture de « *If this kills it* » (359.3.e.14) posée sur chaque désignée du
  rang (`DerivedAmount` `#les-tues-dun-rang`), sans nœud CardAst neuf.
- `Scorched Earth` (RAD, non vérifié) n'est pas touché.
