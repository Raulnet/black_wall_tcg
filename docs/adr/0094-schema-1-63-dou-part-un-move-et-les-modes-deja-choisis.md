# ADR 0094 — Schéma 1.63 — d'où part un Move, les modes déjà choisis, et la désignation par siège

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-24
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-154, option A, tranché au cadrage le 2026-09-24)
**Task** : `docs/tasks/task-154-sabotage-dragons-rage-udyr-warwick-dazzling-aurora-miss-fortune-stealthy-pursuer-et-cull-the-weak.md`

## Contexte

```
420.1.    Moving is the act of a Game Object moving between two Locations on The Board.
355.3.    For Spells and Abilities with a bulleted list of modes to choose from, make the
          appropriate choices now.
411.1.    Game Actions may be the responsibility of up to one player. … Example: Cull the Weak is a
          spell that reads "Each player kills one of their units." When the spell resolves, each
          player chooses a unit they control and kills it.
355.10.e. It is part of a set of objects chosen in whole or in part by other players. …
```

Trois cartes d'OGN demandaient chacune un fait que le plateau ne portait pas :

- `Back-Alley Bar` et `Stealthy Pursuer` (« *When a unit moves FROM here* ») lisent la Location QUITTÉE,
  et une fois l'unité arrivée rien sur le plateau ne la dit plus ;
- `Udyr, Wildman` (« *Choose one you've not chosen this turn* ») lit les modes que sa capacité a déjà pris
  ce tour, et le Chain Item qui portait le choix a quitté la Chain ;
- `Cull the Weak` et `Acceptable Losses` (« *Each player kills one of their units* ») font désigner CHAQUE
  siège en résolution, et aucun arrêt de résolution ne demandait à un autre siège que le contrôleur de
  désigner un objet du Board.

Le cadrage posait que « `moved.from` » serait « émis, jamais stocké » : c'est faux dans ce moteur — le
registre du tour (`TurnLedger`, 1.35) SÉRIALISE les `EmittedEvent` et leurs `facts` (1.42), donc une clef
de plus aux faits est une valeur de plus qu'un payload peut porter.

## Décision

**⚖️ n°1 (option A)** — la mémoire des modes vit dans `TurnLedger`, et `Boardgame::SCHEMA_VERSION` passe
de **1.62 à 1.63** pour les trois ajouts ensemble :

| Ce qui change | Où |
|---|---|
| `facts.moved_from` (`base:{siège}` / `battlefield:{rang}`) sur `move_completed`, posé AVANT le déplacement | `EventFact::MovedFrom`, `StandardMove::complete()` |
| `turnLedger` devient `{entries, chosenModes}` quand un mode a été retenu, et reste la LISTE de 1.62 sinon ; vidé au Cleanup de fin de tour avec le reste | `TurnLedger` `#les-modes-deja-choisis`, `#deux-formes` |
| `suspendedResolution.stage` gagne `each_seat_choice` : chaque siège désigne un objet qu'il contrôle, dans l'ordre du tour, et les objets meurent ensemble | `SuspensionStage::EachSeatChoice`, `EachSeatDesignation`, `PlayCard` `#chaque-siege-designe` |

**L'option B — un compteur de modes sur `CardInstance` — est écartée** : un mode pris est un fait du TOUR,
pas une caractéristique de l'objet, et il doit tomber au changement de tour sans qu'aucun chemin n'ait à le
retirer. Le registre du tour est déjà ce qui tombe là.

## Ce qu'un payload 1.62 signifie

**« *Aucun Move ne dit d'où il part, aucun mode n'a été retenu ce tour, aucun siège ne désigne pour
tous.* »** C'est la lecture **EXACTE** : le compilateur refusait `direction:from`,
`choice:restriction:unrecorded` et `kill.source`, donc rien ne pouvait écrire ces trois valeurs. La relecture
**LÈVE** sur une Location mal formée (`EventFact::accepts()`), un mode retenu qui n'est pas un rang
(`TurnLedger::fromArray()`) et un arrêt inconnu (`SuspensionStage::from()`).

## Conséquences

- `Back-Alley Bar`, `Stealthy Pursuer`, `Udyr, Wildman`, `Cull the Weak` et `Acceptable Losses` entrent ;
- une capacité MODALE est désormais filtrée mode par mode (355.8, 402.3) — `Udyr` en est le premier
  occupant, et l'activation n'est plus offerte quand aucun mode n'est ouvert ;
- `Aphelios, Exalted` écrit le même idiome du tour et reste refusée plus tôt (`unsupported_trigger_restriction:participant`).
