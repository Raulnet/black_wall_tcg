# ADR 0070 — Schéma 1.49 — la PILE de continuations (419.3, 359.3, 340.1)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-15
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-124, option A, tranché le 2026-09-15)
**Task** : `docs/tasks/task-124-la-pile-de-continuations.md`

## Contexte

```
340.1.   The item resolves: execute its game effects in their entirety.
359.3.   (un sort finalisé reste sur la Chain jusqu'à sa résolution — il « lingers »)
359.3.c. (la fenêtre de Reactions qu'un sort ouvre)
419.3.   Game effects may result in cards being played as part of their resolution.
419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
         Limited Play Effect.
321.     A cleanup cannot occur during a Resolution.
```

Depuis le schéma 1.15 (task-19), le plateau porte **un enregistrement plat, un seul rang** :
`SuspendedResolution {instanceId, seatIndex, stepIndex, remaining, stage}`. Il a suffi à **neuf**
arrêts, et ce n'est pas un hasard — les neuf posent une question à *celui qui exécute*, il répond,
la résolution repart. Rien d'autre ne se produit entretemps : la 340.1 l'interdit, la 321 interdit
un Cleanup, et `Boardgame::suspendResolution()` refusait une seconde suspension plutôt que de
l'empiler.

**Deux familles cassent cette forme, et elles butent sur la même absence** — nommée depuis la
task-04 :

- un **SORT joué en résolution** (419.3) « *lingers on the Chain* » (359.3) et ouvre la fenêtre de
  la 359.3.c : la résolution extérieure doit rendre la parole à l'**autre** siège au milieu d'un
  pas, puis reprendre au rang suivant. Le ⚖️ n°1 de la task-88 l'avait laissé dehors sous le refus
  `play:spell` en nommant exactement ce qui manquait ;
- un **Replacement de mort OPTIONNEL** (370, 371.2) pose sa question au milieu d'un Cleanup, lequel
  est appelé synchroniquement depuis le milieu d'un pas du moteur. La task-120 T2 s'est **arrêtée**
  là, et son dossier montre pourquoi : il n'existe aucun endroit où écrire « où en était ce pas ».

## Décision

**⚖️ n°1 (option A) — `Boardgame::$continuations`, une PILE de frames, remplace l'enregistrement
plat.** Le schéma passe de **1.48 à 1.49**.

Une **frame** dit **où** un pas du moteur s'est interrompu et **quoi** reprendre. Elle porte sa
**sorte** (`ContinuationKind`, vocabulaire fermé dont la relecture LÈVE), parce que ce qu'il faut
pour reprendre n'est pas le même selon ce qui s'est interrompu : une résolution reprend au rang
SUIVANT d'un `CompiledEffect` recompilé, un Cleanup de Combat reprendrait à une sous-étape de la
466.1. Les deux ne partagent aucun champ — un enregistrement unique à champs optionnels ne dirait
plus lequel des deux pas attend.

**La TÊTE est la question ouverte, les frames dessous attendent.** C'est l'invariant qui tient tout
le reste : `Boardgame::suspendedResolution()` rend la tête quand c'est une résolution, donc les
**neuf arrêts, leurs énumérateurs, `awaiting.detail` et les identifiants d'action n'ont pas bougé
d'un caractère** — ils opèrent sur la tête, qui est ce qu'ils lisaient déjà. `advance()` ne change
pas de contrat : un pas, un snapshot.

**L'option B — un second champ à côté de `suspended` pour « ce qui attend »** — est refusée pour la
raison que ce dépôt applique partout ailleurs : deux vérités sur l'arrêt courant. Un lecteur
devrait décider laquelle des deux clefs nomme la question, et les deux pourraient se contredire.

**Une CINQUIÈME clef parque une frame**, et elle est ce que la pile ajoute réellement :
`awaitsChainItem` nomme le Chain Item dont une résolution attend la **sortie** — un sort qu'elle
vient de jouer (419.3) et qui *lingers*. Une frame parquée **n'attend personne** (`awaitedSeat()`
rend `null`, `remaining` vaut `0`), et ce qui la rouvrira n'est pas une réponse mais un fait de la
Chain. Elle est **ABSENTE** partout ailleurs, la stance des `facts` (1.42) et des `pockets` (1.45).

**Un payload 1.48 se lit donc « *une pile d'UNE frame* »**, ce qui est la lecture **EXACTE** et non
un défaut : `suspendResolution()` refusait alors la seconde (340.1, 321), et le seul chemin qui en
demanderait deux était refusé à la compilation sous `play:spell`. Aucun plateau antérieur ne peut
porter plus d'une frame, ni une frame parquée.

## Conséquences

- **la clef change de FORME plutôt que d'exister ou non**, et c'est la seule fois de la table des
  versions : `suspended` (un objet ou `null`) devient `continuations` (une liste, **toujours
  présente**, `[]` compris). Un `[]` dit « rien ne s'est interrompu », qui est une réponse ; 1.49
  n'écrit **pas** les deux clefs, sans quoi le dépôt porterait les deux vérités que l'option B
  proposait ;
- **le refus de `suspendResolution()` ne disparaît pas, il se resserre sur ce qu'il a toujours
  voulu dire** (`Boardgame` `#le-refus-a-retreci`) : deux questions ouvertes **au même moment**
  restent une `LogicException`, parce que 340.1 et 321 les rendent impossibles. Ce qui devient licite
  est une frame de plus **au-dessus d'une frame parquée** — c'est la pile, et c'est la 419.3 ;
- **`clearSuspendedResolution()` dépile, et un second geste ne dépile pas n'importe quoi.**
  `PlayCard::resolveTopItem()` effaçait la suspension sur **toute** résolution menée à terme, pour
  que « une suspension ne survit jamais à l'item qui l'a posée » soit vraie par construction. Sur une
  pile, cette phrase se lit autrement : la tête peut être la frame d'un **autre** item — c'est même
  ce qu'une frame parquée est —, donc `clearFinishedResolution()` ne dépile que ce qui n'est pas
  parqué. La dépiler ferait perdre la résolution extérieure d'un `play:spell`, qui ne reprendrait
  jamais ;
- **`RiftboundTurnEngine::awaitedSeat()` ne lit plus la suspension en deux lignes** : la question
  « *qui attend cette frame ?* » vit sur la frame (`Continuation::awaitedSeat()`), parce qu'une
  frame d'une autre sorte y répondrait autrement. Le rang de lecture ne bouge pas — une résolution
  arrêtée passe toujours **avant** le lot de déclenchements et avant la Chain (340.1) ;
- **la PROFONDEUR n'est bornée par rien**, et c'est délibéré : la 419.3 n'écrit aucune borne, et la
  borne réelle est le corpus. La task-124 publie la profondeur **mesurée** sur deux paires CPU
  plutôt qu'un plafond choisi — la stance de `MAX_ORDERED` lue à l'envers, où c'est la 383.3.d qui
  borne ;
- **la projection ne change pas d'une clef.** `projection.chain.items[].suspended` reste dérivé de
  `Boardgame::suspendedResolution()`, c'est-à-dire de la tête ; `awaiting` garde ses neuf genres et
  ses formes de `detail`. Le navigateur ne lit pas `state` (`.agent/moteur.md` § « Le masquage
  s'arrête à `projection` ») et n'a donc **aucune ligne** à écrire ;
- **`combat_cleanup` est écrite et n'a AUCUN producteur** (`ContinuationKind` `#une-seule-est-ecrite`).
  Elle existe parce qu'un `kind` à une seule valeur ne se distinguerait pas d'un champ absent, et
  parce que la frame qu'il faudrait poser est **montrée** dans le dossier de la task ; sa relecture
  LÈVE, faute de lecteur.

## Origine

Rédigé pour la task-124 (tranche 1), d'après son ⚖️ n°1.
