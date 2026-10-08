# Task 204 — Nommer ou choisir en résolution, mémorisé sur l'instance

**Cadrée le 2026-10-08**, plan 31. Le regroupement n°1 de la 201
([`#regroupements-transversaux`](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#regroupements-transversaux)) :
trois cartes sur deux Sets posent la même question — **une valeur choisie pendant une résolution, hors de toute cible,
qu'une capacité de la même carte relit plus tard**. Un nom de sort, un tag, une unité amie. Ce moteur sait suspendre pour
une cible, un mode, un paiement, une question de Replacement, un « you may » ; il ne sait pas suspendre pour **nommer**, et
il n'a aucun champ où garder ce qui a été nommé. Règles du plan inchangées : code générique (pour X vocabulaire, pour X
moment du choix), numéros relus au `grep`, relevé d'entrée refait, ADR 0065, zéro JS, playbooks rejoués.

## Le fait

| Carte | Set / rang | Refus | Laissé par | Le moment du choix | Le vocabulaire |
|---|---|---|---|---|---|
| Fallen Feline (`ven-132-166`) | VEN 132 | `unsupported_node: name_tag` | 199 (écart n°2) | « *When you play me* » — une déclenchée | les NOMS de sorts (762) |
| The List (`unl-138-219`) | UNL 138 | `unsupported_node: name_tag` | 192 (écart n°3) | « *As you play this* » — l'étape 2 du jeu (355.1) | les TAGS (763.1) |
| Shady Spectacles (`ven-137-166`) | VEN 137 | `unsupported_ability: static:choose` | 200 (écart n°3) | « *As this is attached to a unit* » — l'attache (718) | une autre unité amie |

> **Fallen Feline** — *When you play me, name a spell. / While I'm at a battlefield, opponents can't play spells with
> that name.*
>
> **The List** — *As you play this, name a tag. (For example, Miss Fortune, Demacia, and Poro are tags.) / [Exhaust]:
> Give a unit with the named tag -2 [M] this turn.*
>
> **Shady Spectacles** — *[Equip] [1][Order] / As this is attached to a unit, choose another friendly unit. The equipped
> unit becomes a copy of that unit for as long as this is attached to it.*

## Les pièces, écrites une fois

1. **Un arrêt de plus** — `SuspensionStage::Naming` (ou le nom que le code porte déjà pour ses arrêts) : la résolution
   s'arrête et demande une valeur dans un **vocabulaire fermé**, énuméré par le moteur, jamais saisi libre. Trois
   énumérateurs, un par vocabulaire : les noms de sorts **du corpus** (762 — la règle dit « *a card name* » : tout le
   corpus du jeu, pas la main ni le deck), les tags (`TagVocabulary`, 763.1), les unités amies sur le Board. Une
   **7ᵉ source** du genre d'attente `choice` (l'écran la reçoit comme une question à options — aucune ligne de JS :
   consigner dans `plateau.md` ce que l'écran devrait montrer d'un vocabulaire long).
2. **La valeur mémorisée** — un champ sur `CardInstance` (`$named`, clefé par capacité : une carte peut nommer deux
   fois), **un schéma d'état** avec son ADR : une version dit ce qu'un payload peut PORTER ; la relecture lève sur une
   valeur inconnue. Pour `The List` la valeur naît sur l'ITEM (355.1, étape 2) puis suit la carte sur le Board ; pour
   `Fallen Feline` elle naît à la résolution de la déclenchée ; pour `Shady Spectacles` à l'attache — trois moments,
   un seul champ.
3. **Les lecteurs** — (a) une restriction de jeu par nom (« *opponents can't play spells with that name* », 366.2.a,
   relue par l'offre : `RiftboundPlayableCards`, sous la condition de lieu de la source — « *While I'm at a
   battlefield* ») ; (b) un critère de cible « *with the named tag* » (`TargetRequirement`, lu sur `$named` de la source) ;
   (c) la copie **révocable** : « *becomes a copy of that unit for as long as this is attached* » — `CopyOf` (181) dérivé
   de la valeur nommée, tant que l'attache tient (477.1.b) ; le détachement rend l'unité imprimée.
4. **Une politique CPU par vocabulaire** — `Game/Decision/` lit une vue : nommer le sort le plus présent dans la main
   adverse révélée ou, sans information, dans le deck connu (`DeckKnowledge`) ; le tag le plus porté par le Board
   adverse ; l'unité amie de plus grande Might. Un aveu (`decided_by`) quand aucune vue ne tranche. **Mécanique et
   décision découplées** (ADR 0065) : la task livre le MÉCANISME et une politique nommée ; la bonne politique vient
   des simulations.

**Ce que la task ne fait PAS** : `Deceiver` ×3 et `Mirror Image` (UNL) — la 201 les nommait « la même mémoire d'un
choix ». Relu : `Mirror Image` est déjà exécutable (la copie à la création), et `Deceiver` tient à trois autres
chantiers (le coût composé en résolution, la défausse en `ResolutionCost`, la source de copie « *another unit there* »)
cadrés dans la task-208. Ici, seule la **mémoire** s'écrit ; si la task-208 peut la réutiliser pour la source de copie, c'est
cette task qui l'aura rendue possible — le nommer dans Livrée.

## Ce qui existe (fichiers)

- `SuspensionStage`, les genres d'attente (`choice`, `target`, `pay`, `replacement`, `optional`) et leurs politiques
  CPU dans `Game/Decision/` ; `session_decisions.kind` ;
- `TagVocabulary` (763.1), le filtre par tag (`$tags`, `$anyTags`, `$lacksTags` — 185, 199) ;
- `CopyOf` (181), `TextCopies` (190), l'attache et le détachement (`Equip`, 718) ;
- `RiftboundPlayableCards` et les restrictions de jeu (`UseRestrictionNode` 199, la permission de lieu 185) ;
- `CardInstance` et la table des versions d'état (`src/Plugin/Riftbound/.agent/database.md`) ; dernier schéma **1.89**
  (ADR 0127) ;
- les tests qui tiennent les refus par leur nom (`VendettaRanks…Test`, `UnleashedRemainder…Test`).

## Tranches

- **T1 — l'arrêt et la mémoire** : `SuspensionStage`, le champ sur `CardInstance`, **le schéma et son ADR**, la 7ᵉ
  source de `choice`, les trois énumérateurs, la politique CPU nommée. Aucune carte n'entre encore ; les tests du
  mécanisme (une suspension, une reprise, une relecture qui lève sur une version ancienne portant une valeur inconnue).
- **T2 — The List et Fallen Feline** : la grammaire de `name_tag` (deux moments), les lecteurs (a) et (b), leurs tests.
- **T3 — Shady Spectacles** : le choix à l'attache, la copie révocable, son test (attache, copie, détachement, retour).
- **T4 — la mesure** : couverture globale ET par Set ; les listes qui jouent ces cartes (`grep -l`, MainDeck — les trois
  sont surtout en Sideboard : `Kennen Miracle Yt` porte Fallen Feline ; relever) ; Lux / Garen identique ; une partie
  scénarisée par carte ; 0 gel.
- **T5 — la documentation** : Livrée, écarts, Mesures, Journal des .agent, la ligne de la table des versions,
  `plateau.md` (la question à vocabulaire long), playbooks rejoués, et le **relevé des 25 restantes** mis à jour.

## Sortie attendue

−3 (VEN 11 → 9, UNL → −1). **Un schéma d'état** et son ADR. ⚖️ : aucun — l'énumérateur des noms de sorts lit le corpus
entier (762), c'est la règle ; si le coût d'une question à ~400 options à l'écran paraît un problème, c'est une
remontée de plateau, pas une décision de moteur.
