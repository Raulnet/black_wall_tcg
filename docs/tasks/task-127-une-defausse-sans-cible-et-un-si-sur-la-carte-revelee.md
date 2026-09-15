# Task 127 — une DÉFAUSSE sans cible (422, 411.1) et un « *if it's a gear* » sur la carte révélée (424, 359.3.e) : deux petits lecteurs, dix cartes

**Cadrée le 2026-09-15, plan 19 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-15,
« on cadre sur cette base »).** Zéro JS/CSS, **aucun schéma** : une défausse sans cible est celle
du contrôleur (411.1), et un « *if it's a X* » se lit sur la carte que le pas précédent a révélée
(359.3.f.4).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `a0087442`, 2026-09-15)

### `unsupported_field:discard.target:none` — 5 cartes

| Carte | Le texte | Qui défausse |
|---|---|---|
| `Jinx, Demolitionist` (ogn-030-298, -a, ven-168-166) | *When you play me, discard 2.* | le CONTRÔLEUR (411.1), deux cartes de sa main (422.1.a, `remaining: 2`) |
| `Lunar Boon` (unl-125-219) | *Discard 1, then draw 2.* | idem — la forme de la 135.2.b (une suite, pas un coût) |
| `Invert Timelines` (ogn-201-298) | *Each player discards their hand, then draws 4.* | CHAQUE joueur (`byEachSeat`, 107), la main ENTIÈRE — aucun choix (422.1.a n'a rien à choisir) |

Le refus (`RiftboundEffectCompiler.php:8263,8990,9241` — `{effet}.target:none`) dit qu'un
`discard` sans `target` n'a pas de lecteur ; or la 422 lit déjà « *discard X* » comme le choix du
contrôleur (`RiftboundDiscardChoice`, 19/114). Un `target` absent EST « le contrôleur », comme un
`source` absent est la carte (117).

### `unsupported_node:conditional:matches_filter` — 5 cartes

| Carte | Le texte | Ce qu'il faut lire |
|---|---|---|
| `Apprentice Smith` (sfd-041-221) | *When I move, reveal the top card of your Main Deck. If it's a gear, draw it. Otherwise, recycle it.* | le TYPE de la carte révélée par le pas précédent (424, 99) + un `else` |
| `Pakaa Protector` (ven-033-166) | *…If it's a unit, draw it. Otherwise, put it in your trash and give me +2 [M] this turn.* | idem (`place_in_zone` trash = une défausse depuis le deck — à mesurer) |
| `Ravenbloom Conservatory` (sfd-215-221) | *…If it's a spell, put it in your hand. Otherwise, recycle it.* | idem |
| `Blood Money` (sfd-162-221) | *Kill a unit… If it was an enemy unit, play a Gold token. If it was a friendly unit, play two.* | le CONTRÔLEUR de la cible TUÉE — un look-back (189 : le contrôleur survit au changement de zone, la 80 le lit) |
| `Veiled Temple` (sfd-221-221) | *…you may ready a friendly gear. If it's an Equipment, you may detach it.* | le TAG de la cible liée (`TargetTag` `Equipment`, 113) + `detach` (435, `effect:detach` 4 nœuds — écrit ?) |

Le refus `conditional:matches_filter` : un `conditional` dont la condition est un FILTRE sur un
objet lié (« *it* ») — la 84 lit des existences, des comptes, des états, la 116 des montants ; pas
encore « *l'objet lié satisfait-il ce filtre* ». `TargetRequirement` sait déjà dire si un objet
satisfait un filtre (`RiftboundTargetView::admits()`) — c'est ce lecteur qu'il faut brancher.

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler.php:8263,8990,9241` — les trois refus `.target:none` ; `EffectStep::
  $performerRole` / `$byEachSeat` (97/107) ; `RiftboundDiscardChoice` (422.1.a, masqué) ;
  `Game/Action/Discard.php` ;
- le `conditional` (35/84/116), `ConditionalAmountShape` (116) ; `RiftboundTargetView::admits()`
  (le filtre d'une cible) ; `EmittedEvent.facts` et le look-back (80 : `filter.controller` survit,
  189) ; `Reveal` (424, 72/99), `TargetTag` (113) ; `Game/Action/` `Detach` (435) — à vérifier ;
- `.agent/moteur.md#compter-comparer-exister` ; `#reveler-une-main-un-regard` (99).

## Spécification — deux tranches, un commit chacune

### T1 — les deux lecteurs

1. **⚖️ n°1 — un `discard` sans cible est celui du contrôleur** : **option A** — `target: none` sur
   un `discard` compile en une défausse par le siège qui accomplit le pas (411.1 — le contrôleur,
   ou CHAQUE joueur sous `byEachSeat`), `remaining` = le montant (422.5), l'arrêt `Resolution`
   masqué (422.1.a) — la forme exacte de « *They discard 1* » (97) sans joueur désigné ; « *discards
   their hand* » = toutes les cartes, aucune question (une question à réponse unique ne se pose
   pas). **Option B** — refuser par son nom : trois cartes sous un mot pour une valeur par défaut.
2. **⚖️ n°2 — « *if it's a X* » est un filtre sur l'objet lié** : **option A** — un `BoardPredicate`
   `BoundObjectMatches(rang, TargetRequirement)` lu par `RiftboundTargetView::admits()` (le même
   lecteur qu'une cible — `#jamais-deux-listes`), avec sa branche `else` (359.3.e — deux pas
   dont l'un s'exécute) ; l'objet lié peut être la carte RÉVÉLÉE (99, le dessus du deck — hors
   Board, donc `admits()` sur ses caractéristiques imprimées) ou une cible tuée (Blood Money — le
   contrôleur lu au look-back, 189, la 80). **Option B** — un `conditional` par type de filtre.
3. Tests : Jinx défausse deux cartes de la main du contrôleur (question masquée) ; Invert Timelines
   vide les deux mains sans question et chacun pioche 4 ; Apprentice Smith révèle un gear → pioché,
   une unité → recyclée ; Blood Money sur une ennemie → un Gold, sur une amie → deux ; Veiled
   Temple sur une Equipment → `detach` offert (si écrit), sinon refusée par son nom.

### T2 — la mesure

4. `make effects-coverage` avant/après (référence **93/505/582**), la somme close des dix, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Jinx Demolitionist, Blood Money ou Apprentice
   Smith. 0 gel. Le compte de défausses et de branches vraies/fausses.
5. Documentation : ce dossier ; `.agent/moteur.md#compter-comparer-exister` (la ligne « un objet
   lié satisfait un filtre ») ; `make measures-index`.

## Hors périmètre — nommé

- **`detach` (435)** s'il n'a pas de handler — nommé, pas écrit ici ;
- **`place_in_zone`** (Pakaa Protector, « *put it in your trash* » depuis le deck) — si ce n'est
  pas une défausse au sens de la 422, refusé par son nom.
