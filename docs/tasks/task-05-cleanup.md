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

### 1. La routine — l'ordre est celui de la 323, pas un résumé

`Cleanup::run(Boardgame)` (emplacement suggéré : `Game/Cleanup/`), fonction pure comme le
moteur de tour, exécutée jusqu'au point fixe (322 : un événement pendant un Cleanup qui en
qualifie un autre → un nouveau Cleanup immédiatement après, jusqu'à un Cleanup sans
changement).

Le contenu d'un Cleanup est la liste **ordonnée des 14 sous-étapes de la 323** — la
routine suit cette numérotation telle quelle, chaque sous-étape étant une méthode nommée,
y compris celles qui restent vides jusqu'à la task-06 (nommées, jamais absentes — un
Cleanup qui sauterait de 323.1 à 323.5 aurait l'air complet) :

```
323.1   Victory Check (Points >= Victory Score ET > chaque adversaire → conclude)
323.2   désignations Attacker/Defender                     (vide jusqu'à task-06)
323.3-5 board state : triggers de mort (Deathknell, 808) AVANT le Kill,
        puis Lethal Damage → Kill → Trash (142.4)
323.6   perte de contrôle des Battlefields sans Unit       (vide jusqu'à task-06)
323.7   Recall des Gear/Runes/Permanents mal placés, cartes Hidden
323.8-13 staging des Showdowns puis des Combats, statut Contested,
        choix du Turn Player en Neutral Open               (vide jusqu'à task-06)
```

Deux exclusions mutuelles à encoder dans la structure, pas en garde-fous épars :
**pendant un Cleanup**, rien ne se finalise ni ne résout et Priority/Focus ne circulent
pas (320 — de nouveaux Pending peuvent s'ajouter) ; **pendant une Resolution**, aucun
Cleanup ne court — il devient Outstanding (321).

Garde-fou : un compteur d'itérations avec un plafond large qui **lève** — une boucle infinie
de Cleanup est un bug de règle à voir bruyamment, pas un gel silencieux de la partie.

### 2. Les timings — la liste fermée de la 319

L'appel est inséré aux huit timings que la 319 énumère : transitions Open↔Closed (319.1)
et de Phase (319.2, sauf mention contraire), ajout d'un Pending (319.3), finalisation
(319.4), retrait d'un Chain Item (319.5), entrée/sortie du Board (319.6), changement de
Status (319.7), Move complété (319.8). Concrètement : les sites existent déjà presque
tous (moteur de tour, task-02/03) — cette tâche les recense par grep et y insère l'appel,
avec un test par timing plutôt qu'une affirmation globale. Un Cleanup dont aucune
sous-étape ne constate rien est un no-op — imposé mais invisible, et ce n'est pas un pas
d'`advance` (le critère de découpe : aucune fenêtre ne s'y ouvre, 320).

### 3. Ce que le Cleanup ne fait pas

Il ne prend **aucune décision**. Quand un constat exige un choix (ordonner des Deathknell
simultanés → 382 ; choisir un Staged Event → task-06), le Cleanup pose l'Outstanding Task
et rend la main — c'est l'orchestration (task-07) qui demandera. Un Cleanup n'est jamais
un pas d'`advance` à lui seul quand il ne change rien ; quand il tue ou conclut, il fait
partie du pas qui l'a provoqué (le critère de découpe de la task-02 : un Board avec une
Unit morte dessus n'est pas un état légal).

## La 318 et l'enum `Phase` — TRANCHÉE (Raulnet, 2026-08-12, sur relecture de la règle)

**L'enum ne bouge pas.** La relecture de la 318-324 (faite le 2026-08-12) confirme que le
Cleanup n'est pas une position du tour : c'est une Task rendue Outstanding après chaque
Move, résolution ou transition (319), répétée au point fixe (322) — elle court à
l'intérieur des phases, potentiellement des dizaines de fois par tour. Le septième
emplacement de la maquette du thème est donc une **erreur de spec de design**, à remonter
à la source (`docs/getdesign.md`) comme `.agent/frontend.md` le prescrit — jamais à
absorber dans le moteur.

## Décisions ouvertes ⚖️

- **La place exacte du Victory Check pendant une résolution** : la 321 dit qu'aucun
  Cleanup ne court pendant une Resolution — donc la 472 ne peut être constatée qu'au
  Cleanup qui suit (323.1, première sous-étape). Vérifier à l'implémentation qu'aucune
  autre règle ne crée d'exception ; lire, pas supposer.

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
