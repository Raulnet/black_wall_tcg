# ADR 0046 — Schéma Boardgame 1.34 — `suspended.stage` gagne `location`, l'arrêt de la 449.1

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-05
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-73, option A, confirmé par Raulnet
**Task** : `docs/tasks/task-73-move-vers-une-location-choisie.md`

## Contexte

La task-73 ouvre `move` aux destinations que la carte n'écrit pas — « *Move a friendly unit* »,
5 cartes du corpus, refusées jusque-là sous `unsupported_effect: move:to:none` parce qu'« *un nœud
sans destination ne dit pas où, donc l'honorer serait choisir à la place de la carte* ». La question
est **où** ce choix se pose.

```
446.1. A Permanent changing its position from any space on the Board to another space on the
       Board is a Move …
449.   Spells, Abilities, or other effects may cause a Move to occur.
449.1. The source of the Move will provide details on any restrictions on legality for Destination.
```

Deux sièges existaient. **À l'annonce** : la 355.2 fait choisir la Location d'une unité **jouée** à
l'étape 2, et ce choix vit déjà dans `ChainItem::$choices` sous la clef `location`. **En
résolution** : un `SuspensionStage` de plus, à côté des six que le plateau porte depuis la 1.31.

## Décision

`SuspensionStage` gagne une septième valeur, `Location` (`'location'`, règle 449.1), rendue par
`EffectExecutor::execute()` au rang du `move` comme `Target` l'est au rang d'une cible. Le schéma
monte en **1.34**.

## Conséquences

- **L'option B — choisir à l'annonce — est refusée pour DEUX raisons, et la première suffit** :
  l'objet déplacé est une **cible** (355.8) que la 359.3.e.5 autorise à avoir bougé ou disparu entre
  l'annonce et la résolution, alors que la 449.1 fait porter la légalité de la destination par
  « *the source of the Move* », c'est-à-dire au moment où le Move a lieu. Choisir à l'annonce
  nommerait une case légale pour une unité qui n'y sera plus.
- **La seconde raison est la CLEF** : `choices['location']` porte déjà la 355.2 d'une unité jouée, et
  un sort n'en a pas. Réemployer la clef ferait porter à `Ride the Wind` le choix d'entrée d'une
  unité qu'il n'est pas ; en ajouter une seconde (`location:{rang}`) reviendrait à stocker ce que le
  Board redonne — ce que la doctrine « *on ne stocke que ce que rien ne redérive* » refuse.
- **Une valeur de plus dans un champ existant fait monter la version comme une clef de plus** — la
  règle des ADR 0023, 0027, 0029 et 0033. C'est ce `stage` qui décide **quel énumérateur** répond, et
  un moteur 1.33 relisant `"location"` lèverait au lieu de servir des cases.
- **Un payload 1.33 se lit « tout arrêt est une résolution, un coût de base, une cible, un coût
  optionnel, un mode ou une prédiction »**, ce qui est la lecture EXACTE : le compilateur refusait par
  son nom tout `move` sans destination écrite, donc aucune résolution ne pouvait s'arrêter là.
- **Rien de la destination n'est stocké**, la stance de la 1.31 : les cases légales se relisent du
  Board depuis l'**origine courante** de l'unité (446.1) à chaque question, et la réponse **exécute**
  le Move plutôt que de se ranger. C'est exact et ne peut pas vieillir — la 340.1 interdit que quoi
  que ce soit d'autre se produise pendant une résolution, donc l'unité n'a pas pu bouger entre la
  question et la réponse.
- **La relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), comme aux 1.30 et 1.31 :
  un septième arrêt ne doit pas se relire comme un sixième.
- **`remaining` y vaut 1 et n'est pas un compte de cartes** : le `remaining` des deux autres arrêts de
  résolution vient d'un « *Discard X* » (422.5) que la 449 n'écrit pas. Une instruction déplace un
  objet, une fois — d'où l'absence de `remaining` dans le `detail` servi.

## Corps

**Il se lit APRÈS `Target` et non avant**, et l'ordre n'est pas une commodité : la 355.8 fige la
cible à l'étape 2 (355.15), donc l'objet déplacé est **déjà** désigné quand la résolution atteint le
rang du `move`. L'inverse ferait nommer une case avant de savoir qui y va.

**Les trois arrêts de résolution ne peuvent pas coexister**, et c'est structurel plutôt que gardé :
une résolution porte UN arrêt (schéma 1.15), son `stage` en nomme la sorte, et la 321 interdit qu'un
Cleanup coure pendant une résolution. Le discriminant vit donc sur l'arrêt et jamais dans un
énumérateur — sans quoi la défausse décrirait une main devant une question qui porte sur une case, et
`POST /action` refuserait ce que l'écran vient d'offrir.

**Ce que le ⚖️ n°3 tranche PAR LA RÈGLE, et qui n'est pas un choix** : les cases légales sont toutes
les Locations du Board sauf l'origine (446.1, « *from any space … to another* ») — la Base du
contrôleur et **chaque** Battlefield, Battlefield vers Battlefield compris et **sans** `[Ganking]`,
la 810.1.c.1 ne parlant que du Standard Move. La 144.4 borne le Standard Move (420.2.b, 448), pas un
Move par effet, et lui faire dire l'inverse aurait refusé un déplacement que la carte autorise. Les
deux bornes qui vaudraient pour tous les Moves — 447.2.a, 447.2.b et 449.2 — sont **vides en Duel**,
et `isValidDestination()` les porte déjà pour que le jour où un `GameMode` en ouvre une, les deux
listes l'héritent ensemble.

**En Duel la question a donc toujours au moins deux réponses** — depuis la Base, les deux
Battlefields ; depuis un Battlefield, la Base et l'autre —, ce qui fait que la 355.10.d.2 (« une
question à réponse unique ne se pose pas ») n'a ici **aucun occupant**. La borne est écrite quand
même, pour le jour où un filtre de destination (T2) ne laissera qu'une case.

## Origine

Rédigé pour la task-73, tranche 1 ; le ⚖️ n°1 est celui du dossier de cadrage, confirmé par Raulnet
le 2026-09-05.
