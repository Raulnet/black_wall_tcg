# ADR 0081 — Schéma 1.58 — plusieurs Buffs sur une unité (426.1.b.2, 703)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°5 de la task-148, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-148-backline-warden-party-favors-solari-shrine-lee-sin-ascetic-leona-et-mystic-reversal.md`

## Contexte

```
702.3.     There can only be one Buff on a Unit at a time.
426.1.b.2. Some effects may grant a Game Object permission to be Buffed multiple times. Such an
           effect ignores this restriction.
703.       Each Buff individually contributes +1 Might to a Unit.
```

`CardInstance::$buffed` était un BOOLÉEN depuis le schéma 1.17 ([ADR 0022](0022-schema-1-17-buffed.md)),
et son docblock le justifiait par la 702.3 en annonçant l'élargissement (`#un-booleen`) : « *le jour
où l'une [des cartes] le fera, c'est ce champ qui deviendra un compteur* ». `Lee Sin, Ascetic`
(ogn-078-298, « *[Exhaust]: Buff me. I can have any number of buffs.* ») est ce jour : aucune
relecture d'un booléen ne distingue un buff de N, et la permission restait refusée sous
`static:granted_permission:multiple_buffs`.

## Décision

**⚖️ n°5 (option A) — la clef change de FORME.** `buffed: bool` devient `buffs: int`, et
`Boardgame::SCHEMA_VERSION` passe de **1.57 à 1.58**. C'est la seconde ligne de la table des
versions, après la 1.49 ([ADR 0070](0070-schema-1-49-la-pile-de-continuations.md)), où une clef
change de forme plutôt que d'apparaître.

| Ce qui change | Où |
|---|---|
| `isBuffed()` = `buffs > 0`, `buffCount()` nouveau | `CardInstance` `#un-compteur` |
| `placeBuff(bool $mayHaveSeveral)` : au-delà de un SEULEMENT sous la permission | `CardInstance` |
| la permission est RELUE à chaque pose sur les passives du Board (363) | `Buff` `#plusieurs`, `GrantedPermission::MultipleBuffs` |
| `spendBuff()` décrémente d'UN (702.2.b, « *a single Buff counter* ») | `CardInstance` |
| la couche 703 compte `+1 [M]` par compteur | `LayersResolver::buffIncrease()` |

**Ce qui ne bouge pas** : `is_buffed` (task-76) et `FriendlyGrant::$state` (task-145) lisent
`isBuffed()`, dont la réponse est inchangée pour tout plateau de la règle 702.3. La projection sert
toujours `buffed` (un booléen) : le compte n'est servi nulle part, et c'est une remontée consignée
(`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`).

**L'option B — un second champ `extraBuffs` — est écartée** : deux vérités pour un compte.

## Ce qu'un payload 1.57 signifie

**« *`buffed: true` vaut UN compteur.* »** C'est la lecture **EXACTE** et non un défaut : la 702.3
bornait le compte à un et le compilateur refusait la seule carte qui accorde la permission, donc
aucun moteur 1.57 n'a porté plus d'un compteur. `false` ou une clef absente (antérieure à la 1.17)
valent zéro. Une clef `buffs` qui n'est pas un entier positif **LÈVE**.

## Conséquences

- `Lee Sin, Ascetic` ×2 entre ;
- le token Buff (`unl-t04`), qui écrit `multiple_buffs` en RESTRICTION, garde son refus
  (`static:permission:multiple_buffs`) ;
- `be_empowered_again` (441.1.c.1) demanderait la même montée sur `$empowered`, et reste nommé.

## Origine

Rédigé pour la task-148, ⚖️ n°5 (option A), confirmé d'avance par Raulnet le 2026-09-23.
