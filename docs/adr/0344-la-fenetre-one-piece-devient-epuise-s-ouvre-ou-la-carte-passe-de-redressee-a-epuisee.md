# ADR 0344 — La fenêtre One Piece « devient épuisé » s'ouvre où la carte passe de redressée à épuisée

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0342 → 0345), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md`

## Contexte

Huit cartes impriment « When this Character becomes rested ». Aucune règle ne nomme cet événement : il se lit par
`8.1.3.1.1` (« quand … ») et par l'orientation (`4.4.1`, une carte épuisée est tournée de côté). Un Personnage
s'épuise à quatre endroits du moteur en Draft — la déclaration d'attaque (`7.1.1.1`), un `[Bloqueur]` (`10.1.4.1`), un
coût, une instruction — et seuls les deux derniers passaient déjà par une comparaison d'avant et d'après
(`Resolve/ZoneEvents`). À la déclaration, l'attaquant s'épuise au moment où son `[En attaquant]` s'ouvre.

## Décision

- L'événement est **le passage de redressée à épuisée** d'une carte présente sur le terrain avant et après le pas ;
  une carte qui arrive épuisée (« play … rested ») ne le devient pas.
- Il s'ouvre à la déclaration d'attaque **avec** l'`[En attaquant]` de l'attaquant, et au `[Bloqueur]` avec son
  `[En bloquant]` : un seul groupe, que son joueur ordonne par la demande d'ordre (`8.6.1.1`, ADR 0296, 0310, 0311) —
  ce n'est pas un doute de règle.
- Après un coût ou une instruction, la comparaison de `ZoneEvents` l'ouvre aussi, dans le même groupe que les cartes
  qui ont quitté une zone au même pas.
- Rien n'est ajouté à l'état.

## Conséquences

- La cause « by your opponent's Character's effect » se juge sur la catégorie imprimée de la carte de l'effet ; une
  attaque ou un blocage n'est pas un effet.
- Les autres sujets (« one of your Characters becomes rested ») restent un manque nommé.

## Corps

« Devient épuisé » est le passage de redressée à épuisée sur le terrain, ouvert à la déclaration d'attaque et au
blocage avec les effets de ces moments, et après un coût ou une instruction par la comparaison d'avant et d'après.

## Origine

Rédigé pour la fiche 3.6.25 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#devient-epuise`) et dans le docblock de `Game/Resolve/RestedEvents.php`.
