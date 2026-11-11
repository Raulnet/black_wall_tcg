# ADR 0175 — Le fait enregistré est le jeu avec son paiement ; un geste de rune n'est une décision pour personne

**Date** : 2026-11-11
**Statut** : acceptée
**Décideur** : Raulnet (« *pas besoin de record les add des runes, on a juste besoin de record Player 1 play card X with
resource Y + Z* » ; « *ça va alléger les snapshots* ») — rédigé par Fable
**Tasks** : `docs/tasks/phase-3/E3-evaluateur/2.12.1-la-chaine-ne-decide-jamais-un-geste-de-rune.md` (E3, tout de
suite) ; le paiement en une étape du jeu et le plateau : une task de moteur **après la clôture de E3**, avec le Final
Point par Conquer (473.1.b.1), sur une nouvelle ligne de base de `game:measure`.

## Contexte

La 3.7 a fait jouer la chaîne sur une partie entière (`chain:uniform` Azir contre `deck_plan` Viktor) : sur 92 décisions
de la chaîne, **80 sont des gestes de runes** (`add:recycle` 35, `add:takeback` 18, `add:exhaust` 16, `add:ready` 11),
et le tirage a tranché 82 fois. La 2.12 avait posé « *`A(S)` est l'offre entière* » : les `add` (430.2) et `undo`
(430.1, 164.2.b) de l'offre de Main Phase deviennent des options, rien ne les domine, le profil `uniform` ne les note pas,
et chaque geste de rune coûte un `build()` complet avec ses balayages.

Raulnet a demandé si l'on devait enregistrer les mouvements de runes, ou seulement « *Player 1 joue la carte X avec les
ressources Y + Z* ». Deux faits de règle fondent la réponse :

- **un gain de ressource n'ouvre jamais de Chain** : une capacité qui **Add** se finalise et se résout aussitôt
  (430.2), ni la priorité ni le Focus ne passent (430.2.a) ; le moteur le tient (`RiftboundAddAbilityAction`,
  `AddAbilities`, doctrine `moteur/03#un-tap-nest-pas-un-play`) ;
- **les ressources se paient à l'étape Pay du Process of Play** (383.3.a) : une capacité de rune, qui porte le tag
  Reaction, s'active à tout moment où un paiement est requis (430.3). Taper d'avance est légal mais n'est jamais
  nécessaire : aucun Play du Playbook ne demande d'énergie flottante, et le jour où l'un en demandera, ce sera une
  étape du Play.

Aujourd'hui, les **deux** sièges paient par des taps `add:` **avant** le jeu — le CPU par `MostRunesReadyPolicy`, qui
émet un tap par rune avec `detail.paysFor`, l'humain par ses clics sur les runes —, et l'attente `pay` (`AwaitingKind::Pay`)
n'intervient que pour un surcoût né de la cible (809.1.c). Chaque tap est un pas : un snapshot complet et une ligne de
journal. Cinquante tapes et détapes d'un humain font cinquante snapshots. Le pool est public, donc tant que le tap
libre existe comme geste, son snapshot est nécessaire : l'écran adverse lit la projection du dernier snapshot.

## Décision

1. **Le fait enregistré est le jeu avec son paiement** : « le siège S joue X en payant Y + Z ». Le paiement est
   l'**étape Pay du jeu** (383.3.a), une seule décision de genre `pay` qui nomme les runes (ou l'option de paiement que
   `PaymentSolver` énumère), prise par la politique de paiement du siège ou par l'humain dans l'attente de paiement ;
   `detail` de la ligne de jeu porte les runes payées. Les activations à coût suivent le même chemin.
2. **Les gestes de rune libres sortent de l'offre de Main Phase** (`add:exhaust`, `add:recycle`, `add:ready`,
   `add:takeback`) : ni le CPU ni l'humain ne tapent d'avance. Un `add` reste ce que la règle en fait quand un **effet**
   le dirige (430.4.a : une capacité `[Add]`, un `activate:`), jamais un geste libre. Les snapshots s'allègent d'autant :
   un jeu payé de trois runes est un pas, pas quatre.
3. **Un geste de rune n'est une décision pour personne** : la chaîne n'en décide jamais, le journal n'en porte plus, le
   coach n'en lira pas. En attendant que l'offre change, la chaîne **écarte** `add` et `undo` de `A(S)` et le dit dans
   sa trace (`excluded: rune_gestures`) — c'est la 2.12.1, qui amende le « *`A(S)` est l'offre entière* » de la 2.12.
4. **L'ordre** : la 2.12.1 est dans E3, tout de suite, parce que la 4.1 mesure la chaîne et que 80 décisions sur 92
   fausseraient toute lecture. Le paiement en une étape et le retrait des taps libres **déplacent le nombre de pas**
   de `game:measure` (⚖️ E3-1 : identique graine par graine jusqu'à la clôture de E3) et touchent le plateau (les
   runes cliquables, le JS, les parcours e2e des runes ; règle du 2026-09-15 : un écart d'écran se consigne et se
   traite après le moteur) : c'est une task de moteur **après la clôture de E3**, dans la même tranche que le Final
   Point par Conquer (473.1.b.1, relevé de la 3.5), sur une **nouvelle ligne de base** mesurée et publiée.

## Conséquences

- 2.12 : « *`A(S)` est l'offre entière* » devient « *`A(S)` est l'offre entière moins les gestes de rune, écartés et
  dits* » ; `OptionGrouper` les exclut, `GroupingReport` les compte.
- Le CPU décide une dizaine de fois par partie au lieu de 92 : dix fois moins de `build()`, et une trace lisible.
- `detail.paysFor` (le tap qui paie un coup) disparaîtra avec les taps libres ; `detail.paid` sur la ligne de jeu le
  remplace. `src/Plugin/Riftbound/.agent/database.md` sera réécrit au présent par la task de moteur, pas avant.
- Remontée design consignée dans `src/Plugin/Riftbound/.agent/plateau.md` (`#payer-au-moment-du-jeu`) : les runes ne
  se cliquent plus d'avance ; jouer une carte ouvre le choix des runes.
- La 2.13 (`ResponseAudit`) compte les activations `repeatable` adverses comme réponses : une capacité qui ne fait
  qu'**Add** n'en est pas une (430.2) ; relevé pour la 4.1.

## Corps

Voir le dossier de la 2.12.1, section `## Mesures` (`#mesures-2-12-1`), et celui de la 3.7 pour la mesure qui a
révélé les 80 gestes (`#mesures-3-7`).

## Origine

Conversation du 2026-11-11, pendant la 3.5.1 : « *Nouvelle question, doit-on record le move des runes ?* », « *si je
tape et untape 50 fois une rune j'ai 50 records inutiles ?* », « *un gain de ressource ne déclenche jamais de chain* »,
« *on a juste besoin de record Player 1 play card X with resource Y + Z* », « *ça va alléger les snapshots* ».
