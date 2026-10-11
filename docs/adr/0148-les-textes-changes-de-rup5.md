# ADR 0148 — Les textes changés de RUP5 : la seconde voie du Combat crie, « ignored » se scinde, le sous-ensemble est maximal, `[Reaction]` le tour suivant

**Date** : 2026-10-11
**Statut** : acceptée
**Décideur** : Raulnet, trois ⚖️ tranchés en option A au lancement de la task-225 ; et la règle elle-même pour les deux
lectures que la révision 2026-10-09 (RUP5) impose sans alternative (423.4, 355.11.b.1).
**Task** : `docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`

## Contexte

La révision 2026-10-09 du règlement (installée par la task-216, sans une ligne de comportement) change le texte de règles
que le moteur cite. Cinq lectures que le code portait autrement :

```
466.1.        Combat will open in one of two ways: … or when the turn is in a Showdown Open State and a Combat is
              staged at the Battlefield where the current Showdown is ongoing.
359.3.e.6.    Instructions that can't be followed because of illegal targets, or because they reference information
              that is unavailable, are considered Ignored. Instructions that can't be followed for any other reason
              are Negated.
423.4.        … If they have no cards in hand, the entire discard instruction is negated. Regardless of how many
              cards they discard, they then draw 2.
355.11.b.1.   Any legal subset must include the maximum number of legal targets possible for that subset.
811.6.        A card that is Hidden gains Reaction the turn after it is hidden while facedown or played from facedown …
```

## Décision

- **466.1, seconde voie** : la promotion de la 323.13 désigne les joueurs (466.2.c.1) et crie le même `combat_opened` que
  `CombatProcess::open()`, par un émetteur partagé (`CombatOpening`) ; elle ne touche pas au Focus (466.2.c.1.b).
- **359.3.e.6 / 359.3.e.14** : une issue d'instruction à trois valeurs (`InstructionOutcome` : exécutée / ignorée /
  niée), portée par `EffectExecutor::execute()` le temps d'une résolution et lue par les instructions liées — après une
  ignorée, la liée est ignorée (14.a) ; après une niée, elle s'exécute (14.b). Rien n'est stocké.
- **423.4** : « *discard N, then …* » en tête d'une déclenchée est une SUITE d'instructions et non le coût de base de la
  383.3.b — une main vide nie la défausse, la suite s'exécute.
- **355.11.b.1** : le sous-ensemble rechoisi est MAXIMAL ; s'arrêter n'est offert que quand plus aucune cible d'origine
  ne peut le rejoindre, et une réponse en-deçà est refusée (`subset_not_maximal`). La 355.11.b se pose sur tout groupe
  (somme, même lieu, même contrôleur), plus seulement sur une somme de Might.
- **811.6** : `[Reaction]` d'une carte cachée se lit `hiddenAtTurn < turnNumber` — « *the turn after* » est le tour
  suivant du compteur de la partie, celui de l'adversaire compris.

## Conséquences

- Aucun schéma d'état, aucun CardAst : l'issue vit dans la boucle, le tour de la 811.6 est stocké depuis le schéma 1.50.
- Huit impressions (« *discard N, then draw M* » en tête d'une déclenchée : `Undercover Agent`, `Traveling Merchant`,
  `Zaun Warrens`, `Evershade Stalker`, `Ezreal` ×3, `The Good Stuff`) ne posent plus leur défausse à la finalisation mais
  à la résolution, après la fenêtre de Reactions ; `GameSessionBaseCostTest` devient `GameSessionDiscardThenDrawTest`.
- Le coût de base de la 383.3.b reste celui que la règle cite (« *Recycle me TO …* », « *exhaust me TO …* »).
- Un nouveau code de refus, `subset_not_maximal`.
- La relecture de la Location d'une cible restée sur le Board (359.3.e.2 : « *at a battlefield* » puis rappelée en
  Base) n'est PAS écrite — l'issue ignorée ne voit qu'une cible partie du Board ; nommé dans le dossier de la task.

## Corps

**⚖️ n°1 — le cri `combat_opened` à la promotion.** `open()` crie `CombatOpened` (466.1) ; la promotion ne crie rien.
La 466.1 nomme **deux** façons d'ouvrir et un seul fait. **Recommandation A** : la promotion crie le même
`combat_opened` (un émetteur partagé par les deux voies, la source et les participants relus au Battlefield), parce
qu'un « *when combat opens* » qui se tairait pour une voie sur deux serait un fait à moitié vrai. B : ne rien crier,
écart nommé.

**⚖️ n°2 — un mot ou deux dans le moteur.** **Recommandation A** : une issue d'instruction à trois valeurs
(exécutée / ignorée / niée), portée par l'exécuteur et lue par les lecteurs d'instructions liées, qui appliquent
14.a et 14.b ; aucun stockage (une issue vit le temps d'une résolution, 340.1). B : garder le mot unique et nommer
l'écart par règle.

**⚖️ n°3 — « le tour suivant » est celui du compteur de la partie.** **Recommandation A** : `turn > hiddenAtTurn` —
le tour de l'adversaire qui suit mon tour est « *the turn after* », la règle ne dit pas « *your next turn* ». B : le
prochain tour **du siège** qui a caché (deux tours de compteur plus loin).

**Les trois ⚖️ sont TRANCHÉS par Raulnet le 2026-10-11, au lancement, tous en option A** : la promotion crie
`combat_opened` par un émetteur partagé (n°1) ; une issue d'instruction à trois valeurs, exécutée / ignorée / niée, lue
par les lecteurs d'instructions liées (n°2) ; « *the turn after* » est le tour du compteur, `turn > hiddenAtTurn` (n°3).
Le découpage six + deux écartées est confirmé le même jour.

## Origine

`docs/tasks/task-225-les-textes-changes-de-rup5-six-relectures.md`, ancres `#t1-focus`, `#t2-ignoree-ou-niee`,
`#t6-reaction` et la section « Sortie attendue », au commit `3b600002` (le cadrage).
