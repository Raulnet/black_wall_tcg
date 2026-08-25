# Task 38 — jouer un Gear depuis la main (149, 359.2.d)

**Cadrée le 2026-08-25, sur `main` à `2ae73a4`, sur un trou trouvé par la task-32.** Moteur, **une
tranche**, zéro schéma (un Gear est une `CardInstance` sur le Board comme une autre), zéro CSS,
zéro JS (le glissé main → Base de la 5.2 et le menu de la 32 composent `play:{instance}:{location}`
sans rien savoir du type). Insérée **après la 37**, avant la 33.

## Le fait

```
149.1.  Gear enter play Ready.
149.2.  Gear can only be played to a player's Base unless an effect specifies otherwise.
149.3.  An unattached non-Unit Gear at a Battlefield during a cleanup is recalled to its
        controller's Base as a corrective action (454).
359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
359.2.d. If it is a Non-Unit Gear, it enters the Board Ready at the player's Base.
337.2.   (un Unit OU un Gear résout dès sa finalisation — déjà écrit)
```

`RiftboundPlayableCards::kindOf()` ne classe que `unit` (→ `Permanent`) et `spell` (→ `Spell`) ;
un **Gear** rend `null` et n'est jamais offert depuis la main. Conséquence mesurée par la 32 :
**équiper est impossible en partie réelle** — les 25 Equipment que la task-30 a fait entrer dans la
couverture (« exécutables sans effet ») ne peuvent pas atteindre le Board autrement que par un
montage à la main. `riftbound:effects:coverage` compte des **compilations**, pas des poses : ce
chiffre était vrai et trompeur, ce qui est le piège que `#liste-jouable-plateau` décrit.

**Corpus** : 115 Gear, dont 40 Equipment. Ce qui change avec le Move (task-06) et le Cleanup
(task-05) : la 149.3 est une sous-étape de la 323.7 (`recallMisplaced()`) qui existe déjà — à
vérifier qu'elle recalle un Gear et pas seulement une unité.

## Références

- `RiftboundPlayableCards::kindOf()` (`UNIT_TYPE`, `SPELL_TYPE`, `TOKEN_TYPE`),
  `RiftboundPlayableCard::location()` (355.2.a — une unité choisit ; un Gear ne choisit pas),
  `PlayLocation`, `PlayCard::complete()` / la catégorie de Play (359.2), `ChainProcess::finalize()`
  (337.2), `Cleanup::recallMisplaced()` (323.7 / 149.3), `RiftboundTargetActions` (355.9 : un
  Gear est-il une cible légale ? la 355.9.a énumère — vérifier), `RiftboundSeatGestures` (task-32 :
  les gestes d'une carte de main selon sa nature).
- `docs/tasks/task-30-…` (les 25 Equipment, `[Equip]`), `task-32-…` tranche 2 (« le mur de la 7b
  avant `Chemtech Enforcer` »), `.agent/moteur.md#liste-jouable-plateau`.

## Spécification — une tranche

1. `kindOf()` : `gear` → `ChainItemKind::Permanent` (337.2, 359.2.d) ; `location()` : la **Base
   seule** pour un Gear (149.2), donc `play:{instance}:base:{seat}` — pas de choix, pas d'attente
   (même arbitrage que la 444 à solution unique) ; entre **Ready** (149.1, 359.2.d) là où une unité
   entre épuisée (359.2.c).
2. Les mots-clefs d'un Gear : `[Equip]` est une capacité activée (task-29/30, déjà lue) ;
   `[Quick-Draw]` (819) reste refusé par son nom ; un Gear à `[Reaction]` entre dans les fenêtres
   par le même énumérateur (813.3.a) — un test.
3. La 149.3 vérifiée : un Gear non attaché à un Battlefield (par un effet — aucun n'existe ;
   monté à la main dans le test) est recallé au Cleanup.
4. **Le compte des Gear jouables** : `effects:coverage` ne bouge pas (il compte des compilations) ;
   `RiftboundPlayableCardsTest` mesure la liste de bout de plateau — elle **gagne** les Gear
   payables du balayage (nommés). Un test daté par famille de Gear refusée.
5. **Le plateau pré-monté `equipement-offert`** que la 32 n'a pas pu monter : un deck qui porte un
   Equipment payable (la task-30 en nomme 25), le siège humain le tient en main, une unité amie sur
   le Board ; parcours Playwright : glissé main → Base (ou menu) → le Gear entre Ready → clic droit
   → `[Equip]` → viser → `attachments`. C'est la moitié « équiper » de la recette de la 32, tenue ici.
6. Politique CPU : `first_play_then_first_move` jouera des Gear — Lux/Garen à remesurer (les deux
   decks en portent-ils ? à dire), une paire choisie pour un Equipment ; l'issue peut bouger et
   c'est le résultat.

## Décisions ⚖️

Aucun : la règle est écrite à la lettre (149.1, 149.2, 359.2.d). Un point à **vérifier** : un Gear
peut-il être ciblé par les sorts qui « kill a unit » — non (355.9, `unit`) ; par « kill a gear »
(les `kill` du corpus le disent) — la `TargetRequirement` doit lire le type, ce qu'elle fait déjà
pour `unit` : à confirmer sur une carte réelle.

## Mesure de fin

Liste jouable de bout de plateau : +N Gear nommés ; un plateau pré-monté et un parcours de plus ;
`make test` +N ; Lux/Garen publié ; `db-e2e` six → sept plateaux ; `effects:coverage` inchangée
(et le dossier dit pourquoi c'est exact).

## Hors périmètre — nommé

`[Quick-Draw]` (819), un effet qui pose un Gear à un Battlefield (149.2 « *unless an effect
specifies otherwise* »), les Gear-Units (149.3 dit « *non-Unit Gear* » — vérifier si le corpus en a).
