# Task 123 — un token SANS carte de corpus (439.2, 187) : « *Play a 3 [M] Mech unit token* » — l'identité d'un objet que la carte DÉCRIT

**Cadrée le 2026-09-14, plan 18 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS. **Un schéma de partie monte, 1.49** (ou 1.48
si la 120 n'a pas monté le sien) : une `CardInstance` peut porter un `cardId` qu'aucune carte du
corpus ne porte, et sa relecture doit savoir d'où viennent ses caractéristiques.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `f716d8de`, 2026-09-14)

`unsupported_node:create_token:no_corpus_card:Mech` — **6 cartes à obstacle unique**, plus les
voisines de la même famille sous d'autres noms (`Sand Soldier` 3, `Reflection` 1) :

| Carte | Le texte | Le token |
|---|---|---|
| `Assembly Rig` (sfd-019-221) | *[1][Fury], Recycle a unit from your trash, [Exhaust]: Play a 3 [M] Mech unit token to your base.* | 3 [M], unit, tag Mech, à la Base |
| `Ferrous Forerunner` (sfd-021-221) | *[Deathknell] — Play two 3 [M] Mech unit tokens to your base.* | idem, ×2 |
| `Hextech Disc` (ven-087-166) | *Disempower this, [1], [Exhaust]: Play a 3 [M] Mech unit token to your base.* | idem |
| `Iterative Design` (ven-051-166) | *Play a 3 [M] Mech unit token. / [Flow] [2][Mind]* | idem, Location à choisir (96) |
| `Rumble, Scrapper` (sfd-089-221, -a) | *Your Mechs have +1 [M] (including me). / When I hold, play a 3 [M] Mech unit token to your base.* | idem — et la passive de la 113 lit le tag |

```
187.   (les tokens — des Game Objects sans carte imprimée)
439.2. Created objects have the characteristics specified by the Game Effect that created them.
439.4. (le propriétaire d'un token)
```

**Le refus est nommé au site et il dit ce qu'il faudrait** — `RiftboundTokenIdentity.php:91-99`
(« *une identité que le compilateur ne peut pas confirmer* ») et `RiftboundEffectCompiler.php:5213`
(« *aucune carte du corpus (187) → `create_token:no_corpus_card:{nom}` — une carte token, pas une
ligne de code* »). La 96 a écrit `CreateToken::forSeat()` pour les tokens qui ONT une carte de
corpus (Recruit, Gold, Sprite…) ; le Mech, le Sand Soldier et la Reflection n'en ont pas : leur
identité est **dans le nœud** — types, Might, tag —, c'est-à-dire exactement ce que la 439.2 écrit.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/RiftboundTokenIdentity.php:82-99` — `cardIdFor(name, cardTypeIds, might)` :
  le corpus d'abord, `null` sinon ; `Game/Action/CreateToken.php:64,110` `forSeat()` (96, 439) ;
  `CardInstance::$isToken` (1.28), `Boardgame::$tokensCreated` ;
- `Game/Layers/DeclaredCharacteristics.php:45,154` — les caractéristiques par `cardId`
  (`mightByCardId`, `tagsByCardId`, types…), construites depuis le corpus ; `PrintedCharacteristics`
  (l'interface) ; `LayersResolver` (477) ;
- `Boardgame::SCHEMA_VERSION` (1.47 ; 1.48 si la 120 monte) — le docblock et la table de
  `.agent/database.md` ; `docs/adr/0067` — le modèle ;
- `EntryStateResolver` (85, « *Your tokens enter ready* ») ; `PlayDestinations::forToken()` (96).

## Spécification — deux tranches, un commit chacune

### T1 — l'identité déclarée

1. **⚖️ n°1 — un `cardId` SYNTHÉTIQUE, dérivé du nœud** : **option A** — `RiftboundTokenIdentity`
   rend, faute de carte de corpus, un identifiant **fermé et déterministe** de la forme
   `token:{slug du nom}:{types}:{might}` (`token:mech:unit:3`), et le compilateur porte les
   caractéristiques déclarées par le nœud (types, Might, tags, domaine s'il est écrit) dans
   l'instruction `create_token`. Deux cartes qui décrivent le même token produisent le même id —
   c'est la 439.2, et c'est ce qui permet à « *Your Mechs have +1* » (113) de le compter. **Option B**
   — une carte token synthétique ajoutée au corpus (`cards.json`) : une donnée inventée dans un
   fichier que l'importeur rejoue, la stance que `banned` refuse.
2. **⚖️ n°2 — d'où la relecture tire les caractéristiques** : **option A** — le snapshot porte,
   pour un token sans carte, ses **caractéristiques déclarées** sur la `CardInstance`
   (`declared: {types, might, tags}`) — **schéma 1.49** (ADR 0070) : un payload antérieur signifie
   « *aucun token sans carte de corpus n'a jamais été créé* », et la relecture d'un `cardId`
   `token:` sans `declared` LÈVE. `DeclaredCharacteristics` répond alors depuis l'instance et non
   depuis le corpus pour ces objets-là (`PrintedCharacteristics::mightOf/tagsOf/typesOf` — un
   seul lecteur, qui regarde l'instance avant le corpus). **Option B** — reconstruire les
   caractéristiques depuis le nœud de la carte créatrice à la relecture : une seconde dérivation,
   et un snapshot qui ne serait plus complet par contrat (`.agent/database.md`).
3. Le token entre par `CreateToken::forSeat()` (439, état d'entrée 85, Location 96 pour Iterative
   Design), est propriété de son créateur (439.4), et `Rumble, Scrapper` le voit comme Mech (113).
   Les `Sand Soldier` (Azir, 3 cartes) et `Reflection` (1) entrent par le même chemin si leur
   nœud décrit leurs caractéristiques — à mesurer, nommés sinon.
4. Tests : Assembly Rig crée un `token:mech:unit:3` à la Base, Might 3, tag Mech, `isToken` ;
   Ferrous Forerunner en crée deux avec deux instances ; Rumble, Scrapper le compte à +1 ;
   relecture 1.47/1.48 → aucun token déclaré ; un `token:` sans `declared` lève ; deux créateurs
   différents, le même id.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **85/481/614**), la somme close des six (+ Sand
   Soldier, Reflection), le backlog ; **deux paires CPU**, 30 parties, graines 1..30,
   `php -d memory_limit=4G` : Lux/Garen (**14-16, 17 226 pas**) et une paire qui porte Rumble
   Scrapper, Assembly Rig ou Ferrous Forerunner (les listes Rumble en portent). 0 gel. Le compte de
   tokens créés et leur Might sous Rumble.
6. Documentation : ce dossier ; ADR ; `.agent/database.md` (la ligne de version) ;
   `.agent/moteur.md#la-destination-dun-token` (une phrase) ; `make adr-index` ;
   `make measures-index`.

## Hors périmètre — nommé

- **Replace (438)**, Green Father — remplacer un LIEU par un token : une Game Action à part ;
- **une carte token AJOUTÉE au corpus** — refusée par le ⚖️ n°1.
