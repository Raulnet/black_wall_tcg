# ADR 0041 — L'ordre d'affichage des Battlefields est l'ordre PHYSIQUE

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-29
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `aucun dossier de task — décision de plateau`

## Contexte

`board.js` rendait les lieux dans l'ordre SERVI, donc à trois lieux le lieu disputé se retrouvait tout à droite, à côté de celui d'un seul des deux sièges.

## Décision

Le troisième lieu est dessiné au CENTRE — l'ordre de la table, et non celui de la liste.

## Conséquences

- C'est la VUE qui le porte et jamais le serveur : où l'on place les cases est une question de géométrie d'écran.
- Aucun identifiant ne bouge — `battlefield:{index}` reste l'index servi partout, et deux positions cohabitent qu'il ne faut jamais confondre.
- La règle est une PERMUTATION et pas un tri, isolée dans une fonction pure et éprouvée dans les deux sens.
- ⚠️ Aucun plateau ne l'atteint aujourd'hui : la 485.4 ne place que DEUX Battlefields en Duel.

## Corps

<a id="ordre-physique-des-battlefields"></a>
### L'ordre d'affichage des Battlefields est l'ordre PHYSIQUE — BF0 · BF2 · BF1 (2026-08-29)

**Décision Raulnet.** À trois lieux, le troisième est dessiné **au CENTRE**, entre celui de chaque
joueur — l'ordre de la table, et non celui de la liste. `board.js` les rendait dans l'ordre servi
(BF0 · BF1 · BF2), donc le lieu disputé se retrouvait tout à droite, à côté de celui d'un seul des
deux sièges, avec en prime le style « optionnel » qui le désignait là où il n'avait rien à faire.

**C'EST LA VUE QUI LE PORTE, et jamais le serveur** — c'est le seul point de doctrine de ce
correctif. La projection **nomme** les cases (`{index, card, controller, contestedBy, units}`,
`.agent/routing.md`) ; où on les **place** est une question de géométrie d'écran, et la faire
décider par le moteur y mettrait une décision d'affichage que rien d'autre ne lirait. Le champ
`battlefields` ne bouge donc pas d'une clef, `src/` pas d'une ligne, et le CSS non plus : la grille
du thème (`repeat(3, 1fr)`) place dans l'ordre du **DOM**, donc il suit tout seul.

**AUCUN IDENTIFIANT NE BOUGE, et c'est ce qui rend le correctif petit.** `battlefield:{index}` reste
l'index **servi** partout — dans `data-battlefield`, dans les `move:` et `play:` que le navigateur
compose, et dans les libellés (« *Ionia* (Battlefield 1) » garde son rang servi). Deux positions
cohabitent donc désormais et il ne faut jamais les confondre : le bout extérieur (`--start` /
`--end`) suit la position **dessinée**, l'index et la marque `--optional` suivent l'index **servi**.
La règle est isolée dans une fonction pure et nommée (`board.js` `#ordre-physique`), donc elle est
éprouvée sans navigateur — c'est une **permutation** et pas un tri, ce qu'un test tient dans les
deux sens.

**⚠️ ET AUCUN PLATEAU NE L'ATTEINT AUJOURD'HUI, mesuré avant d'écrire une ligne** : la **485.4**
ne place que **DEUX** Battlefields en Duel (`GameMode::battlefieldCount()` rend 2, alors que la
485.4.a en fait fournir trois à chaque joueur au deckbuilding), donc la branche à trois n'est prise
par aucune partie réelle ni par aucun plateau pré-monté — `session-skeleton.spec.js` mesure
`data-battlefields="2"`. Le thème, lui, l'anticipe depuis toujours : sa grille est à **trois**
colonnes par défaut et c'est le Duel qui la ramène à deux, `--optional` étant pointillé pour ce
troisième lieu-là. Le correctif est donc écrit pour la table et **inerte jusqu'au premier mode qui
en pose trois** — ce qui le débloquera est un `GameMode`, pas une ligne de JS.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les cinq états d'une unité
(`#unite-blessee`) sont inchangés, et aucune remontée n'est ouverte — zéro ligne de CSS.

## Origine

`.agent/plateau.md` (lignes 579–613), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
