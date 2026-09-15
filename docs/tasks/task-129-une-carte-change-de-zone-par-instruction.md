# Task 129 — une carte CHANGE DE ZONE par instruction (108, 124, 127.1) : « *return a unit from your trash to your hand* », « *put it on the top or bottom of your Main Deck* » — neuf cartes, un handler

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les trois ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : une carte qui change de zone est ce que `ZoneTransfer` fait déjà (task-55, ⚖️ n°4 — le
point de passage unique de la 124.1), et ce qui manque est l'INSTRUCTION qui le demande.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

Deux familles, un même geste — une carte quitte une zone hors Board pour une autre :

### `unsupported_effect:return:from:trash` — 4 cartes, 4 à obstacle unique

| Carte | Le texte | Le nœud (`RiftboundEffectCompiler` `#return`) |
|---|---|---|
| `Annie, Stubborn` (ogs-010-024) | *When you play me, return a spell from your trash to your hand.* | `return`, `target {a, spell}`, `fromZone trash/controller`, `toZone hand/controller` |
| `Aspiring Engineer` (sfd-061-221) | *…return a gear from your trash to your hand.* | idem, `gear` |
| `Cemetery Attendant` (ogn-165-298) | *…return a unit from your trash to your hand.* | idem, `unit` |
| `Morbid Return` (ogn-170-298) | *[Action] Return a unit from your trash to your hand.* | idem — un SORT, la cible se désigne à la pose |

`ExecutableEffect::Return` existe (task-53, `Game/Action/ReturnToHand` `#aucune-game-action` — le
*bounce* d'un objet du **Board** vers la main de son propriétaire, 124) et refuse par son nom toute
autre `fromZone`. Le Trash est balayé pour une cible depuis la 88 (`TargetRequirement::$zone`,
355.9.a — « *"Recycle a unit from your trash" targets a unit card in your trash* »), donc **la
désignation existe et le geste existe** : ce qui manque est l'aiguillage entre les deux.

### `unsupported_effect:place_in_zone` — 5 cartes à obstacle unique, 3 en partage, 12 nœuds

| Carte | Le texte | Le nœud |
|---|---|---|
| `Altar of Memories` (sfd-169-221) | *When a friendly unit dies, you may exhaust me to draw 1, then put a card from your hand on the top or bottom of your Main Deck.* | `place_in_zone`, `target {a}`, `fromZone hand/controller`, `toZone main_deck/controller, position: top_or_bottom` |
| `Keeper's Verdict` (unl-204-219) | *[Action] Choose an enemy unit at a battlefield. **Its owner** places it on the top or bottom of **their** Main Deck.* | `place_in_zone`, `target {self, ref target_binding}`, **`source {owner_of_binding}`**, `toZone main_deck/owner_of_binding, top_or_bottom` — depuis le **Board** |
| `Pakaa Protector` (ven-033-166) | *…If it's a unit, draw it. Otherwise, **put it in your trash** and give me +2 [M] this turn.* | `place_in_zone`, `target {self, ref reveal_target_1}`, `toZone trash/controller` — la carte RÉVÉLÉE (127) |
| `Ravenbloom Conservatory` (sfd-215-221) | *…If it's a spell, **put it in your hand**. Otherwise, recycle it.* | idem, `toZone hand/controller` |
| `Stacked Deck` (ogn-183-298) | *[Action] Look at the top 3 cards of your Main Deck. **Put 1 into your hand** and recycle the rest.* | `place_in_zone`, **`target null`**, `toZone hand/controller` — une carte parmi un LOT regardé (le régime de `#predire-au-navigateur`, 436) |

La 127 a mesuré que `place_in_zone` **n'est pas une défausse** (422.1, « *from their hand* » —
la carte de Pakaa n'a jamais été en main) : c'est le **quatrième chantier du backlog**, et c'est
bien un changement de zone au sens de la 124.

## Ce qui existe, `fichier:ligne`

- `Game/Action/ZoneTransfer.php` `#pourquoi-un-point-de-passage` — `moveTo()` puis l'insertion,
  UNE fois (124.1, 186.1) ; `Game/Action/ReturnToHand.php` (le bounce, 124) ; `Game/Action/Recycle.php`
  (416, vers le FOND du deck, l'ordre aléatoire de la 416.5) ; `Game/Action/Draw.php` (413) ;
- `ExecutableEffect::Return` (`:339`), `::Recycle` (`:653`), `::Reveal` (`:540`), `::Predict` (`:458`) ;
  `RiftboundEffectCompiler` `#return` (le refus `return:from:{zone}`), le refus générique
  `unsupported_effect:place_in_zone` (un `effectId` sans `case`) ;
- `TargetRequirement::$zone` (88 — la zone balayée, Trash public 108.2.d / main masquée 108.7),
  `RiftboundTargetView` ; la carte RÉVÉLÉE liée par `reveal_target_N` (127, `BoundObjectMatches`) ;
- `SuspensionStage::Mode` (355.3, `mode:{rang}:{k}`, `RiftboundModeChoice`, politique `first_mode`) —
  l'arrêt qu'un « top or bottom » réemploie ; `SuspensionStage::Predict` (436.1, le dessus du deck
  regardé) — ce que `Stacked Deck` réemploie ;
- `EffectStep::$actorStep` / `performerRole` (97, 107 — « *its owner* » = le propriétaire d'un objet
  lié, 127.1) ;
- `.agent/moteur.md#le-play-en-resolution` (la zone d'une cible), `#reveler-une-main-un-regard`.

## Spécification — deux tranches, un commit chacune

### T1 — le handler

1. **⚖️ n°1 — UN handler à vocabulaire FERMÉ de destinations** : **option A** —
   `ExecutableEffect::PlaceInZone` exécute `{carte, destination}` par `ZoneTransfer`, la destination
   étant un vocabulaire fermé `PlacementDestination` — `hand` (108.7), `trash` (108.2), `deck_top`,
   `deck_bottom` (108.2.a, le Main Deck est ORDONNÉ) —, dont la relecture d'une valeur inconnue
   LÈVE ; `Return` depuis le Trash entre par le **même** handler (« *return … to your hand* » est
   un `PlaceInZone(hand)` dont la carte est désignée dans le Trash — la 88 balaie, la 355.9.a
   désigne), donc `return:from:trash` n'est plus un refus mais une forme de `PlaceInZone`. Le
   propriétaire de la zone d'arrivée est le PROPRIÉTAIRE de la carte (127.1) — une carte ne va
   jamais dans la main ni le deck d'un autre. **Option B** — un handler par destination : quatre
   `case` pour un seul geste, et `ZoneTransfer` appelé quatre fois.
2. **⚖️ n°2 — « top or bottom » est un CHOIX DE MODE** : **option A** — la 355.3 s'applique à
   « *put it on the top or bottom* » : deux branches, `mode:{rang}:0` (top) et `mode:{rang}:1`
   (bottom), l'arrêt `Mode` réemployé avec un second énumérateur (la stance de la 88 pour
   `Location`), **aucun schéma** ; la politique CPU `first_mode` prend le dessus — un aveu, et la
   mesure le publie. Une question à réponse unique ne se pose pas : `deck_top` seul (aucun occupant
   au corpus, zéro « top of ») ne demande rien. **Option B** — un dixième `SuspensionStage`
   « placement » : redirait ce que `Mode` dit.
3. **⚖️ n°3 — « *its owner places it* » est le PROPRIÉTAIRE de l'objet lié** (Keeper's Verdict,
   127.1, 411.1) : **option A** — `source {owner_of_binding}` se lit comme le `owner` de la 107
   (`Retreat`, « *its owner channels* ») : l'acteur est le propriétaire de la cible liée, par un
   RANG qui voyage ; la carte quitte le **Board** (124 — les modifications temporaires tombent, un
   token cesse d'exister, 186.1) pour le deck de son propriétaire, et c'est le propriétaire qui
   choisit top/bottom (le mode est posé au siège acteur, comme la défausse de la 97 l'est).
   **Option B** — refuser `source:owner_of_binding` : une carte sur cinq pour un rôle que la 107
   lit déjà.
4. `Stacked Deck` : « *Look at the top 3 … Put 1 into your hand and recycle the rest* » est la
   COMPOSITION de la 99 (`#reveler-une-main-un-regard`, 424.4.a) avec `hand` au lieu de `draw` —
   si elle entre par la même composition (le regard est un `predict` sans question, le choix un
   `choice` sur les N cartes regardées, la carte choisie va en main, le reste est recyclé), le dire ;
   si son `target null` n'est pas lisible sans le lot regardé (`play:pool_selection`, le régime
   nommé de la 88), la refuser **par son nom** (`place_in_zone:pool_selection`). Mesurer, pas
   supposer.
5. Tests : Annie rend un sort du Trash en main (la cible désignée à la pose, Trash public — `detail`
   servi aux deux sièges) ; Morbid Return sur un Trash sans unité est injouable (355.8) ; Altar of
   Memories pose une carte de la main sur le dessus PUIS sur le dessous (les deux modes, l'ordre du
   deck vérifié) ; Keeper's Verdict : l'unité ennemie quitte le Board vers le deck de SON
   propriétaire, un token cesse d'exister (186.1), le mode est posé au propriétaire ; Pakaa
   Protector : une non-unité révélée va au Trash ET la source gagne +2 ; Ravenbloom Conservatory :
   un sort révélé va en main. Un CPU prend le premier mode.

### T2 — la mesure

6. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des neuf, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Cemetery Attendant, Morbid Return, Pakaa Protector
   ou Altar of Memories. 0 gel. Le compte de `place_in_zone` résolus par destination, et de modes
   posés. **`make db-e2e` dans la batterie** ; un plateau qui dérive se répare par un geste de plus
   (85, 86, 128).
7. Documentation : ce dossier ; `.agent/moteur.md` — une entrée `#une-carte-change-de-zone` (le
   handler, le vocabulaire, les deux refus), et `#reveler-une-main-un-regard` si Stacked Deck entre
   par la composition ; `make measures-index`.

## Hors périmètre — nommé

- **`Recall` (455) reste à la Base** — rien ici ne touche la Game Action, et le `recall` de COÛT mal
  nommé de la 126 (un retour en main écrit `recall`) est un chantier de grammaire à part ;
- **une carte qui irait dans la zone d'un AUTRE propriétaire** (127.1 l'interdit) — refusée par son
  nom si un nœud l'écrit ;
- **`Hidden` de Keeper's Verdict** : aucun ; **une politique CPU qui choisit le mode** — ADR 0065.
