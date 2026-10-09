# ADR 0116 — Schéma 1.81 — un Battlefield ajouté en partie

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°1 de la task-184 tranché en **A** le 2026-10-06 — « *le Baron Pit est un Battlefield de
plus dans l'état (schéma, ADR 0116), ajouté UNE fois (« if it's not there already »), qui reste jusqu'à la fin de la
partie, sans contrôleur à l'entrée, avec sa permission « Units can move here from anywhere » (187.9 — elle lève la
144.4 pour cette destination) ; Baron y entre par Replacement d'entrée (369.3) ; l'écran a un lieu de plus à dessiner
— remontée dans `plateau.md`, zéro JS.* »
**Task** : `docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md`

## Contexte

```
187.9.  The Baron Pit battlefield token is a domainless battlefield token with "Units can move here from anywhere."
186.    Tokens are Created on the board or the Chain and cannot exist elsewhere.
170.2.b. Battlefields are established at the start of a game and remain in place for the duration of regular play.
190.2.b. A Battlefield is Controlled by a specific player or Controlled by no one.
369.3.  Replacement Effects that apply to a unit as it enters the Board can be identified by describing how the unit
        enters, or by describing a game action that occurs "as" a unit enters.
```

`Baron Nashor` — « *As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you
do, I enter there* » — ajoute un LIEU au Board en cours de partie. Le plateau de ce moteur porte les Battlefields que
la mise en place pose (485.4 : deux en Duel, `GameMode::battlefieldCount()`), et aucun chemin n'en créait d'autre : le
compilateur refusait `create_token:battlefield`. La permission du jeton (« *Units can move here from anywhere* ») était
déjà lue par le Standard Move (task-100, `StandardMove` `#ouverte`), sur un plateau monté à la main seulement.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.80 à 1.81**, un seul numéro pour la task :

- **`battlefields[]` peut porter PLUS de lieux que le Mode n'en place** — un Battlefield-jeton AJOUTÉ en partie
  (`Boardgame::addBattlefield()`, `#un-lieu-ajoute`), en queue de liste, à la position suivante, pour le reste de la
  partie. Il naît sans contrôleur (190.2.b), possédé par le siège qui le crée (127.1) ; sa carte est celle que le
  corpus donne au jeton (`unl-t01`).
- **Baron y entre par Replacement d'entrée** (369.3) : `PlayCard::enterTheBoard()` remplace la Location choisie à
  l'étape 2 par celle du jeton qu'elle vient d'ajouter (`PlayCard` `#le-lieu-ajoute`), et Contested (190.3.a.1)
  s'applique comme sur tout lieu où une unité est jouée. La grammaire écrit la capacité en Replacement d'entrée
  (`entered_board` / `self`) et non plus en Play Effect sur `card_played`.
- **« *If you do* » est lu à la lettre** : un jeton déjà sur le Board n'est pas ajouté, et l'unité entre alors là où
  son contrôleur l'a jouée (`EntryLocationTokenShape` `#si-tu-le-fais`).

Rien d'autre n'est stocké : la permission du jeton se relit de son artefact à chaque question (363), et « *if it's not
there already* » se relit sur le Board (`Boardgame::battlefieldIndexOfCard()`).

Un payload 1.80 se lit « ***aucun lieu n'a été ajouté*** », lecture EXACTE : le compilateur refusait
`create_token:battlefield`. La relecture **LÈVE** sur un lieu au-delà du compte du Mode qui n'est pas un jeton (170.2.b).

## Conséquences

- Une partie sans `Baron Nashor` a des payloads identiques à ceux d'un 1.80.
- Tout ce qui balaie `battlefields()` — la projection, le Showdown, le Combat, le score de la 469, le Cleanup, l'offre de
  Move et de Play — voit le lieu ajouté sans une ligne de plus : un `PlayLocation` le nomme `battlefield:2`.
- L'écran a un lieu de plus à dessiner, et la branche à TROIS lieux de l'ordre physique a son premier producteur réel —
  une remontée consignée dans `src/Plugin/Riftbound/.agent/plateau.md#le-lieu-ajoute`, zéro ligne de JS.
- L'autre lecture de « *If you do* » (l'unité entre au jeton même déjà présent) est nommée dans les écarts de la
  task-184 : la changer est une ligne de `PlayCard::addedEntryLocation()`.
