# Task 29 — les capacités activées (376-381, 398, 338.1.a, 347.1)

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Moteur, **trois tranches**, un schéma
probable (un item de Chain de sorte `ability` posé par un joueur, avec son coût pendant), un ⚖️ de
plateau à part (le geste « activer »). Sixième des huit suites, et la plus grosse : **170 cartes**
refusées sous `unsupported_ability: activated`, le premier motif du corpus. C'est elle qui peut
doubler — les coûts non standard (357.2) ouvrent trois motifs à la fois (`activated`,
`additional_cost` ×50, `accelerate` ×39).

## Le fait

```
377.     Activated Abilities are repeatable effects with a cost. They follow a process of going
         onto the chain and resolving, similar to Playing a Card.
377.1.   Cost before ":", effect after.
377.3.a.1. The ability goes on the Chain without a card to represent it.
381.     Activable only on its controller's turn, in Open State — sauf [Reaction] (338.1.a, 347.1).
145.2 / 151.2. Not during a Showdown for Units and Gear.
398.     Playing or Activating Abilities — le Process of Play parallèle.
357.2.   Non-standard costs, paid in any order.
358.     A cost not paid undoes the activation.
```
*(À citer mot pour mot au démarrage.)*

## Références

- `Game/Chain/ChainItem.php` (`kind: ability`, `sourceAbilityIndex`, `origin` — schéma 1.10/1.14),
  `ChainProcess` (la FEPR d'une capacité déclenchée : finalisation, fenêtre, résolution).
- `Game/Play/PlayCard.php` — le Process of Play, la 444, la reprise 444.2.a (`#undo`).
- `Game/Action/AddAbilities.php` — les deux capacités `[Add]` de la 164.2, hors Chain (429.2) :
  les **seules** capacités activées du moteur aujourd'hui, et l'exception à ne pas généraliser.
- `RiftboundSeatOffer` (l'énumérateur unique des trois fenêtres), `RiftboundPlayableCards`.
- `AwaitingKind::Pay`, `awaiting.detail` `{energy, power}` (la 5.1.3 annonçait « *un `discard` ou
  un `kill` de coût additionnel à côté* »).
- `Game/Effect/EffectExecutor.php` — les handlers existants (`discard`, `kill`, `exhaust`,
  `spend_buff` après la task-26) : chaque coût non standard est un geste déjà écrit **comme effet**.
- `.agent/moteur.md` entrée `reaction` (« *les capacités activées de la 338.1.a, faute d'une carte
  dont l'artefact en porte une d'exécutable* ») et task-24 (« *`showdownPlays()` les offrira* »).

## Existant

- Un item de Chain de sorte `ability` existe et sait finaliser, ouvrir une fenêtre et résoudre —
  posé **par le détecteur** (383), jamais par un joueur.
- Le paiement de la 444 sur un item Pending, en Energy/Power, avec sa reprise.
- Ce qui n'existe pas : `activate:{instance}:{index}` dans une offre, un coût non standard, une
  politique CPU pour ce genre de décision.

## Spécification

### Tranche 1 — le processus et le coût standard

1. `activate:{instance}:{index}` dans l'offre de Main Phase (381, 145.2, 151.2), pour une capacité
   dont le coût est **standard** (Energy/Power) et l'effet déjà compilable.
2. La 398 comme **le même** Process of Play (⚖️ n°1) : un item `ability` Pending, la 444, la
   fenêtre de la 359.3.c, la résolution par `EffectExecutor`, aucune carte ne bouge (377.3.a.1).
3. Le compilateur accepte une capacité activée à coût standard et effet compilable ; **le compte
   des entrantes se fait sur les artefacts AVANT d'écrire** (combien des 170 ont un coût standard
   ET un effet compilable — c'est la mesure d'entrée de la task).
4. Politique CPU `never_activates` (un aveu, alternatives consignées) ; chemin humain par
   `POST /action`. Le geste d'écran est un ⚖️ de plateau **hors de cette task**.

### Tranche 2 — les coûts non standard (357.2)

Exhaust-self (le plus fréquent), `discard`, `spend_buff` (task-26), `kill a friendly unit`. Ce que
la 357.2 ajoute est « *in any order* » et la 358 (un coût non payé défait l'activation).
`awaiting.detail` de la 444 gagne les clefs annoncées. Le même mécanisme sert `additional_cost`
(×50) et `accelerate` (×39) pour les **cartes** — à mesurer, pas promis.

### Tranche 3 — les fenêtres

Une capacité `[Reaction]` offerte dans la 338.1.a et la 347.1 ; `RiftboundSeatOffer` la filtre par
le **même** énumérateur ; les deux Smart Pass relisent `reactionActions()` / `showdownPlays()` sans
changer. `Grand Duelist` (task-25, `cost_gated: exhaust:self`) devient le cas canonique d'une
**déclenchée** à coût — la 383.3.b fait de ce coût le coût de base, donc la tranche 2 la rouvre.

## Décisions ⚖️

### ⚖️ n°1 — un seul Process of Play ou deux ?

**Option A** : `PlayCard` prend une source de sorte `ability` (même Chain, même 444, même reprise,
mêmes fenêtres). **Option B** : un `ActivateAbility` parallèle. **Recommandation : A** — la task-12
a payé une fois pour un seul énumérateur ; deux Process divergeraient exactement sur les fenêtres.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — la reprise (444.2.a) d'une activation

Rendre une activation annulée ne rend **aucune carte** mais doit rendre les runes. La garde par
ressource d'`AddAbilities` `#undo` s'applique-t-elle telle quelle ? **Recommandation : oui, et le
vérifier par un test** — sinon la 358 pour une capacité est un cas à part, nommé.

**Tranché (Raulnet, 2026-08-25) : A — même garde, vérifiée par un test.**

### ⚖️ n°3 — le geste d'écran (hors task, à poser avec le front)

Clic droit sur la carte (déjà pris par la reprise, 5.3), un bouton sur la carte, ou une lettre
(convention `.agent/plateau.md#touches` : une lettre désigne un geste sur la carte survolée). À
trancher dans une task de plateau, pas ici — la tranche 1 se recette par `POST /action`.

**Tranché (Raulnet, 2026-08-25) : hors task, confirmé — aucun geste d'écran ici.**

## Mesure de fin

`activated` 170 → mesuré, cartes entrantes nommées par tranche, Lux/Garen remesurée à chaque
tranche, une paire choisie pour une capacité activée, `js-e2e` en non-régression.

## Hors périmètre — nommé

Le geste d'écran (⚖️ n°3), `deflect` (356.2.a.2 — un surcoût **de cible**, à brancher sur la
tranche 2 mais nommé ici), `[Equip]` (818 — task-30, une capacité activée du gear qui suppose
cette task), choisir **laquelle** activer (task-31).
