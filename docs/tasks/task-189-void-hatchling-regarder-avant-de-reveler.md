# Task 189 — Void Hatchling : regarder avant de révéler

**Cadrée le 2026-10-06**, hors plan 29 : la première des deux tasks qui mettent **SFD à zéro
refusée** (décision Raulnet, 2026-10-06 ; la seconde est la 190). Règles des plans 27 et 29
inchangées : code générique, numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée
refait au lancement, ADR 0065 tenu, zéro ligne de JS. Le refus et son coût ont été nommés par la 171
([`#sfd-laisse-ouvert`](task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#sfd-laisse-ouvert)).

## Le fait

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Void Hatchling (`sfd-018-221`) | 18 | unité, 2 Energy, 2 Might | `unsupported_ability` | `replacement:reveal` | — |

« *If you would reveal cards from a deck, look at the top card first. You may recycle it. Then
reveal those cards.* »

## La règle (369.1, 370.1.a.1, 370.1.b, 370.1.b.1, 370.2, 371.2, 372, 424.1, 424.1.a.2, 436.1, 416)

Un **Replacement Effect** (369.1, « would ») sur l'événement « ce joueur révèle des cartes d'un
deck » : l'événement est remplacé par *le même événement précédé d'un regard* (370.1.b.1) — regarder
la carte du dessus, pouvoir la recycler, **puis** révéler. Ce regard a la forme d'un Predict (436.1)
sans en porter le nom : la carte ne dit pas `[Predict]`, donc rien de ce qui écoute un Predict ne
part. Trois lectures à tenir :

- **« you »** est le contrôleur de Void Hatchling, quel que soit le **deck** révélé : « *a deck* »
  couvre le sien, son Rune Deck et celui d'un adversaire, dès lors que c'est LUI qui révèle. Une
  révélation faite par l'adversaire n'est pas remplacée. « *the top card* » se lit sur le deck d'où
  l'on révèle.
- **Le recyclage change ce qui est révélé** : la carte recyclée part sous le deck (416), et la
  révélation prend ensuite les cartes du dessus telles qu'elles sont devenues. C'est tout l'intérêt
  de la carte, et c'est ce que chaque test doit montrer.
- **Une seule fois par événement** (370.2) : une révélation de N cartes est UN événement — un
  regard, pas N. Une révélation « jusqu'à » (`revealUntil`) est-elle un événement ou une suite ? À
  établir par le texte des cartes qui l'écrivent et par la 370.2, et à nommer dans les écarts.

**Révéler une MAIN n'est pas concerné** (`revealHand`) : la carte dit « from a deck ». **Regarder**
n'est pas révéler (424.1 : présenter à *tous* les joueurs) : un lot seulement regardé (`look at the
top 3`) n'ouvre pas le remplacement, même si une carte en est ensuite révélée « from among them » —
relire ce cas contre la 424.1.a.2 et le trancher par la règle, pas par le nœud du CardAst.

## Ce qui manque : un crochet, pas une question

La question existe (l'arrêt `predict`, 136). Ce qui manque est le **point d'interception** : ce
moteur révèle depuis un deck en plusieurs endroits, relevés par la 171 —

1. `EffectExecutor::reveal()` — l'instruction `reveal` ;
2. `PlayCard::revealThePool()` — le lot regardé puis révélé de `PoolSelection` ;
3. `PlayCard::revealUntil()` — la révélation jusqu'à une condition ;
4. la rune révélée d'un Reflexive Trigger ;
5. le lot compté (`Teemo`).

**Refaire ce relevé au lancement** (`grep` de tout ce qui pose l'état Revealed sur une carte d'un
deck) : la liste est une mesure, et un site oublié ferait une carte jouable fausse. Le chemin
générique est **un seul passage obligé** — toute révélation depuis un deck traverse une même
fonction, qui demande s'il existe un remplacement applicable — plutôt que cinq appels ajoutés à la
main : c'est ce passage qui rend le sixième site, le jour où il s'écrit, couvert sans y penser.

À chaque site, la résolution doit **s'arrêter avant de révéler**, poser la question au contrôleur
(garder / recycler), puis **reprendre au même pas** sans redemander : une marque par item et par rang
de pas, sur le modèle des clefs d'item existantes (`eachseat:`, `rescost:`). Le pas est rejoué, pas
une valeur neuve de `SuspensionStage` — la stance de la 160 pour le remplacement optionnel.

## ⚖️ n°1 — deux Void Hatchlings (372, 373.1)

Deux remplacements s'appliquent au même événement : la 372 fait ordonner par le joueur concerné, et
chacun ne s'applique qu'une fois (370.2) — donc deux regards successifs, le second sur la carte
devenue celle du dessus. La 175 a écrit la 372 pour un autre événement.

- **A** : l'écrire — deux regards, dans l'ordre que la 372 donne (un seul contrôleur ici, donc
  l'ordre est sans effet observable et aucune question d'ordre n'est posée ; le nommer).
- **B** : un seul regard quel que soit le nombre de Hatchlings, écart nommé.

**A — tranché par Raulnet le 2026-10-06.**

## Ce qui existe (fichiers)

- `Game/Effect/EffectExecutor.php` (`reveal`, `revealHand`), `Game/Play/PlayCard.php`
  (`revealUntil`, `revealThePool`), `Game/Effect/PoolSelection.php` ;
- `Service/GameSetup/RiftboundPredictChoice.php` (l'arrêt `predict`, la question garder / recycler) ;
- le remplacement optionnel et le pas rejoué (160), la 372 (175), les clefs d'item (171) ;
- `RiftboundEffectCompiler` : le refus `replacement:reveal`.

## Tranches

- **T1 — le passage obligé** : toute révélation depuis un deck traverse une fonction ; aucun
  comportement ne change (mêmes artefacts, mêmes parties — Lux/Garen identique graine par graine).
- **T2 — le remplacement** : `replacement:reveal` compilé, l'arrêt, la reprise, la marque ; un test
  **par site**, chacun montrant que le recyclage change la carte révélée ; ⚖️ n°1.
- **T3 — la mesure** : couverture (SFD 2 → 1) ; aucune liste de référence ne joue la carte, donc
  les paires CPU sont **identiques attendues** — Lux Proving Grounds / Garen Proving Grounds, et
  une paire qui révèle depuis un deck (`Teemo Turbo Tempo` / `Voilbear Dragon Storm`) ; une partie
  scénarisée où un siège joue Void Hatchling puis révèle ; `make db-e2e`, `make js-e2e-full`.
- **T4 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; l'écran de la
  question consigné dans `plateau.md` si elle ne s'affiche pas déjà.

## Sortie attendue

−1 SFD. Un schéma probable (la marque de reprise) — un numéro, un ADR.
