# Task 05 — Le Cleanup comme mécanique fondamentale

**Dépend de : 04 (les morts supposent les dégâts ; les Deathknell supposent les
triggers). Débloque : 06.**

## Objectif

Le Cleanup cesse d'être un traitement de fin de tour : il devient la routine centrale que
la guideline §53 décrit — déclenchée à tous les timings imposés, répétée jusqu'au point
fixe, portant le Victory Check en tête et le traitement des Lethal Damage. C'est lui qui
transforme « les effets s'appliquent » en « le Board est cohérent ».

## Références

- Guideline §53-56 (timings, récursion, victoire, Lethal Damage), RFT-GAME-013/014.
- Règles : **318** (Cleanups), **324** (Special Cleanups), 472 (victoire — déjà atteinte
  par le chemin Burn Out), **808** (Deathknell), 431.2.c (le point du Burn Out).
- `.agent/roadmap.md` : `winnerIndex`/`conclude` ne sont plus écartés ; 317.2.b/c/f
  (les trois quarts vides d'`ExpireTurn`) ; « `Cleanup` (318) n'est pas un `case` de
  `Phase` — à trancher dans le moteur ».

## Existant

| Quoi | Verdict |
|---|---|
| La vérification de victoire actuelle (chemin Burn Out → points → 472, `winnerIndex`, `SessionStatus::Finished`) | **Mettre à jour** : la conclusion ne change pas, son **siège** change — elle devient la première étape du Cleanup, appelée de partout au lieu d'être vérifiée là où on y pense. Aucune partie qui se concluait ne doit cesser de se conclure (tests existants = non-régression). |
| `ExpireTurn` (317.2.d fait ; b, c, f nommés vides) | **Mettre à jour** : c'est le Special Cleanup de fin de tour (324). Le brancher sur la routine générale, remplir b (heal — les dégâts existent depuis task-04) et c/f quand leurs producteurs existent. |
| Le point d'accroche vide posé par la task-03 après Resolve | **Remplacer** par l'appel réel. |
| `Phase` (6 cases) / `TurnPosition` (8 positions dérivées) | **Conserver** — voir ⚖️. |

## Spécification

### 1. La routine

`Cleanup::run(Boardgame)` (emplacement suggéré : `Game/Cleanup/`), fonction pure comme le
moteur de tour, exécutée jusqu'au point fixe (§54) :

```
répéter :
    1. Victory Check          (§55 : Points >= Victory Score ET > chaque adversaire → conclude)
    2. Lethal Damage          (dégâts >= Might → triggers de mort (Deathknell, 808) collectés,
                               puis Kill → Trash)
    3. constats de staging    (task-06 : Showdowns / Combats Staged — ici un point nommé vide)
tant que l'état a changé
```

Garde-fou : un compteur d'itérations avec un plafond large qui **lève** — une boucle infinie
de Cleanup est un bug de règle à voir bruyamment, pas un gel silencieux de la partie.

### 2. Les timings (§53)

L'appel est inséré à chaque timing que la 318 impose : transitions Open↔Closed et de
Phase, ajout/finalisation/suppression d'un Chain Item, entrée/sortie du Board, changement
de Status, Move. Concrètement : les sites existent déjà presque tous (moteur de tour,
task-02/03) — cette tâche les recense par grep et y insère l'appel, avec un test par
timing plutôt qu'une affirmation globale.

### 3. Ce que le Cleanup ne fait pas

Il ne prend **aucune décision**. Quand un constat exige un choix (ordonner des Deathknell
simultanés → 382 ; choisir un Staged Event → task-06), le Cleanup pose l'Outstanding Task
et rend la main — c'est l'orchestration (task-07) qui demandera. Un Cleanup n'est jamais
un pas d'`advance` à lui seul quand il ne change rien ; quand il tue ou conclut, il fait
partie du pas qui l'a provoqué (le critère de découpe de la task-02 : un Board avec une
Unit morte dessus n'est pas un état légal).

## Décisions ouvertes ⚖️

- **La 318 et l'enum `Phase` — recommandation : ne pas toucher à l'enum.** Le Cleanup de
  Riftbound est une mécanique transversale (il court à l'intérieur des phases), pas une
  position du tour ; l'épreuve du thème qui montre « sept phases » affiche autre chose que
  ce que la 314-317 structure. À trancher avec Raulnet **dans le moteur** comme la roadmap
  l'exige — et si la réponse est un jour d'insérer une position, `TurnPosition::sequence()`
  est dérivé précisément pour ça.
- **La place exacte du Victory Check pendant une résolution** : la 472 en cours d'effet ou
  seulement au Cleanup qui suit ? Lire la règle avant de coder, pas de mémoire.

## Critères d'acceptation

- Une partie CPU vs CPU complète (`riftbound:game:init` + `advance` en boucle) se conclut
  toujours — non-régression du chemin Burn Out, désormais via le Cleanup.
- Une Unit avec Lethal Damage après une résolution (task-04) est au Trash au retour du
  pas, son Deathknell résolu avant le Kill ; le test du point fixe : un Deathknell qui tue
  une autre Unit enchaîne un second Cleanup.
- Le plafond d'itérations lève sur un cas construit.
- Chaque timing de §53 a son test d'insertion.
- `make test`, `make stan`, roadmap : cocher 317.2.b, déplacer c/f avec leurs débloqueurs.

## Hors périmètre

Le staging Combat/Showdown (le point nommé vide appartient à la task-06) ; les effets
« this turn » (317.2.c — débloqué par la création d'effets à durée, task-04 palier
ultérieur) ; l'élagage des snapshots (task-08).
