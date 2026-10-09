# ADR 0049 — Schéma Boardgame 1.36 — `permission`, le droit qu'un effet RETIRE (144)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-06
**Statut** : acceptée
**Décideur** : ⚖️ n°2 de la task-76 (option A) et sa forme stockée, tranchée par la règle, confirmés par Raulnet
**Task** : `docs/tasks/task-76-is-stunned-et-cant-move-it.md`

## Contexte

`Vex, Apathetic` (unl-150-219), le Chosen Champion de `Vex Champion Deck`, écrit :

> « *[Stun] it. **They can't move it this turn.*** »

La task-70 avait écrit le Stun (423.1.a, schéma 1.33) et nommé cette seconde phrase hors périmètre.
Le nœud que la grammaire en produit est `modifier: {layer: ability, operation: restrict_permission,
permissionId: move, duration: this_turn}`, et le compilateur le refusait par son nom
(`modifier:operation:restrict_permission`).

Deux règles décident de tout ce qui suit :

```
144.        Units have the Inherent Ability to perform a Standard Move.
810.1.c.1.  [Ganking] … It does not restrict or remove options from the Unit's Standard Move.
420.2.a.    [le Standard Move est une Discretionary Action d'un JOUEUR]
```

## Décision

### 1. Ce que « *can't move it* » interdit — le Standard Move SEUL (⚖️ n°2, option A)

La restriction est le **miroir** de la permission `[Ganking]`, et la 810.1.c.1 dit lequel : elle
prend la peine d'écrire qu'un Ganking ne *retire* rien de la liste du Standard Move. Les deux
parlent donc de la **144**, et se lisent au même endroit — `StandardMove::destinations()`.

**Un Move par EFFET (449) reste possible.** La carte dit « ***they*** can't move it » — le joueur —
et la 420.2.a fait du Standard Move une Discretionary Action *d'un joueur* ; un `move` écrit dans la
résolution d'une carte n'est pas ce joueur, c'est l'effet qui déplace (446.1).
`destinationsByInstruction()`, écrite par la task-73, ne lit donc pas cette restriction.

**L'option B — les deux — est refusée** : elle aurait contredit la task-73 sans qu'aucune carte le
demande.

### 2. La forme stockée — un `ActiveEffect` d'une TROISIÈME sorte

`ActiveEffect` portait deux sortes : l'arithmétique (477.3) et le mot-clef accordé (477.2). Il en
porte une troisième, `permission: move`, et c'est la seule qui **retire** un droit plutôt que d'en
ajouter un.

Trois conséquences, chacune tenue par le constructeur :

- **elle n'entre dans aucune somme.** Ni `signedAmount()` ni la 807.2 ne la lisent ; son `amount`
  vaut `0` et toute autre valeur **lève**, exactement comme pour un mot-clef redondant (810.2) —
  une permission n'est pas une grandeur ;
- **elle est exclusive du mot-clef.** `assertCoherent()` refuse un effet qui porterait les deux :
  ils décriraient deux choses sous une seule ;
- **les boucles de mot-clef l'ignorent par construction.** `LayersResolver::abilityLayer()` et
  `KeywordsResolver` comparent `$effect->keyword === $keyword` contre un enum non nul, donc un effet
  dont le `keyword` est `null` n'y correspond jamais. Aucune garde n'a eu à être ajoutée.

### 3. Elle expire à la 317.2.c, et JAMAIS au 3d de la 423.1.a.2

La même phrase de carte pose un Stun **et** cette restriction, et les deux durent le tour. Ce sont
pourtant **deux règles** : le Stun tombe au 3d du ménage de fin de tour (423.1.a.2), la restriction
avec les autres effets « *this turn* » (317.2.c). Les confondre — porter la restriction sur
`CardInstance` à côté de `stunned`, ou la faire tomber avec lui — ferait disparaître l'une avec
l'autre le jour où une carte n'écrirait que l'une des deux. C'est pourquoi la forme est un
`ActiveEffect` **à durée** et non un champ d'instance.

### 4. La version monte de UN

`activeEffects[]` gagne une clef, `permission`. Un payload **1.35** se lit donc « *aucune unité
n'est interdite de Move* », ce qui est la lecture **EXACTE** et non un défaut : le compilateur
refusait `modifier:operation:restrict_permission` par son nom, donc rien ne pouvait en poser une.

**La relecture LÈVE sur une valeur inconnue** (`RestrictedPermission::from()`), la stance des 1.30,
1.31 et 1.34 : un droit qu'un moteur plus récent sait retirer ne doit pas se relire comme aucun
droit retiré.

### 5. UNE valeur dans l'énumération, et six refus nommés à côté

Mesuré sur les 1 180 artefacts : **7 nœuds** `modifier: {operation: restrict_permission}` dans un
effet, dont `move` est **le seul** de son espèce. Les six autres — `play_cards`, `play_spells`,
`be_countered`, `activate_this_ability` (×2), `chosen_by_enemy_spells` — demandent chacun un lecteur
différent et gardent leur refus par leur nom (`modifier:permission:{id}`) plutôt que d'entrer dans
un enum qui promettrait de les lire.

Les **20 passives** `static: {operation: restrict_permission}` (« *can't be chosen by enemy
spells* », 756) restent hors périmètre : ce n'est ni la même règle, ni la même durée, ni le même
lecteur.

## Conséquences

- **`projection` ne sert rien de tout cela**, et c'est délibéré : la restriction est la **septième**
  ligne du tableau `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee` — la donnée existe, aucun pixel ne la rend. Ce
  que l'écran voit est l'**absence** du geste : une unité interdite de Move n'a aucun `move:` dans
  son offre, absent et jamais grisé (« *un geste sans verdict est absent* », `.agent/routing.md`) ;
- **aucune ligne de JS ni de CSS** n'a été écrite ;
- **l'unique occupant du corpus reste refusé plus haut**, et c'est mesuré : `Vex, Apathetic` bute
  sur `unsupported_trigger:condition` (un `is_at_battlefield` nommé sur une capacité **déclenchée**),
  au-dessus du `modifier`. Le mécanisme est donc écrit et sa carte n'entre pas — un écart nommé
  plutôt que corrigé en élargissant le périmètre, et ce qui le débloquerait est une famille de refus
  distincte (5 cartes en obstacle unique).
