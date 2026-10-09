# Task 123 — un token SANS carte de corpus (439.2, 187) : « *Play a 3 [M] Mech unit token* » — l'identité d'un objet que la carte DÉCRIT

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
   `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-token` (une phrase) ; `make adr-index` ;
   `make measures-index`.

## Hors périmètre — nommé

- **Replace (438)**, Green Father — remplacer un LIEU par un token : une Game Action à part ;
- **une carte token AJOUTÉE au corpus** — refusée par le ⚖️ n°1.

---

## Mesures

### T1 — l'identité déclarée (2026-09-15)

**Couverture `make effects-coverage`**, corpus de 1 180 cartes :

| | jouables avec effet | exécutables sans effet | refusées | déclencheurs inertes |
|---|---|---|---|---|
| avant (`92dc5457`) | 89 | 499 | 592 | 4 |
| après T1 | **93** | **505** | **582** | 4 |

**−10 refusées**, et la somme est CLOSE sur les **28 nœuds** des cinq familles que le corpus
n'illustre pas (7 Mech, 7 Sand Soldier, 6 Shadow Clone, 3 Tentacle, 5 Reflection — mesurés sur les
artefacts, là où le cadrage n'en nommait que trois familles) :

| Carte | Token décrit | Verdict |
|---|---|---|
| `Assembly Rig` (sfd-019-221) | Mech, 3 [M], Base | **entre** |
| `Ferrous Forerunner` (sfd-021-221) | Mech ×2, Base | **entre** |
| `Rumble, Scrapper` (sfd-089-221, -a) | Mech, Base — et sa passive le COMPTE | **entrent** |
| `Hextech Disc` (ven-087-166) | Mech, Base | **entre** |
| `Iterative Design` (ven-051-166) | Mech, Location à CHOISIR (96) | **entre** |
| `Desert's Call` (sfd-031-221) | Sand Soldier, 2 [M], Location à choisir | **entre** |
| `Royal Guard` (sfd-157-221) | Sand Soldier, « *here* » (359.3.f.1) | **entre** |
| `Emperor's Dais` (sfd-207-221) | Sand Soldier, « *here* » | descend d'une couche : `cost_gated:optional:composite` |
| `Up from the Deep` (ven-100-166) | Tentacle, 1 [M], tag `Bilgewater` | **entre** |
| `Death Mark` (ven-144-166) | Shadow Clone, 0 [M] — un `0` est un FAIT | **entre** |
| `Production Surge` (sfd-076-221) | Mech | descend d'une couche : `cost_modifier` |
| `Guards!` (sfd-154-221) | Sand Soldier | descend d'une couche : `targeting_effect:ready:determiner:self` |
| `Arise!` (sfd-198-221) | Sand Soldier | descend d'une couche : `repeat:times:for_each` |
| `Zed, Without a Sound` (ven-112-166, -a) | Shadow Clone | descendent d'une couche : `move:to:battlefield:ref:location_of_binding` |
| `Illaoi, Prophet…` (ven-109-166, ven-182-166) | Tentacle | descendent d'une couche : `static:amount:count:filter:named:is_token` |
| `Keeper of Masks` (unl-081-219), `Mirror Image` (unl-200-219) | Reflection, Might **non écrite** | **restent refusées**, sous un NOM NEUF : `create_token:undescribed_might:Reflection` |
| `Deceiver` (unl-199-219, unl-235-219, unl-235-star-219) | Reflection | restent refusées plus haut : `optional:discard:suspends` |
| `Ruination` (sfd-197-221), `Sivir's Legion` (sfd-247-221), les quatre `Shadow Clone` restants | — | **compilaient déjà** : leur `create_token` n'est pas atteint par le premier refus de la carte |

**DIX cartes quittent le backlog**, quatre y **descendent d'un cran** (leur `create_token` passe et
elles butent plus loin), et deux Reflection **changent de nom de refus** — l'absence de CARTE
devient l'absence de DESCRIPTION. Ce que le cadrage n'annonçait pas et que la mesure a trouvé :
le **Shadow Clone** (6 nœuds) et la **Tentacle** (3) entrent par le même chemin, la mécanique étant
structurelle et non nommée par famille.

**Les deux listes jouables gagnent les MÊMES sept lignes** (`RiftboundPlayableCardsTest`,
246 → 253 à plateau vide, 274 → 281 avec une unité) — `Assembly Rig`, `Rumble, Scrapper` ×2,
`Iterative Design`, `Desert's Call`, `Royal Guard`, `Up from the Deep` —, donc **l'écart ne bouge
pas** : un token créé n'est la cible de personne. Les autres entrantes de la couverture impriment un
Power que douze runes Mind ne paient pas (164.2.b). `RiftboundUseRestrictionTest` gagne
`ven-087-166` à sa liste d'exécutables, seule entrante qui le soit par son `[Empowered]`.

**Tests** : 3 304 → **3 322** (+18), `make stan` et `make cs-check` propres,
`make test-suites-check` vert (3 322 = 2 408 + 273 + 507 + 134).

<a id="cpu-123"></a>
### T2 — les deux paires CPU (2026-09-15)

`php -d memory_limit=4G bin/console riftbound:game:measure`, 30 parties, graines 1..30,
`deck_plan` des deux côtés.

| Paire | Score | Pas | Terminées | `create_object` résolus |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 226** | 30/30 | 218 |
| `Rumble Champion Deck` / `Rumble Mecha Zero Battering Ram` | **22-8** | **14 083** | 30/30 | 194 |

**La paire de référence est IDENTIQUE au caractère près** — 14-16 et 17 226 pas, la valeur d'avant
la tranche : aucune de ses deux listes ne porte l'une des dix entrantes, donc rien n'y a bougé et
c'est ce qu'un contrôle de non-régression doit rendre. **0 gel** des deux côtés (30/30 parties
conclues).

**Ce que la seconde paire produit, et qu'aucune partie ne produisait avant** :

| Mesure | Valeur |
|---|---|
| snapshots écrits | 14 113 |
| dont porteurs d'un `declared` | **6 830** (48 %) |
| tokens synthétiques distincts créés | **128** (`token:mech:unit:3`, tous) |
| dont vus au moins une fois sous un `Rumble, Scrapper` | **28** |
| Might lue, en (objet × snapshot) | **3** : 20 771 — **4** : 2 732 |

La Might **4** est la passive de la 113 appliquée au token : « *Your Mechs have +1 [M]* » le compte
parce que son `declared.tags` porte `mech`, l'`originId` du plateau. Le nombre ci-dessus est
**dérivé du payload** (un Mech dont le contrôleur tient un `Rumble, Scrapper` sur le Board) ; ce que
le `LayersResolver` en fait est tenu par
`DeclaredTokenCharacteristicsTest::test_a_friendly_passive_counts_the_created_object_by_its_tag`,
qui le vérifie dans les deux sens — un token ami monte, celui d'en face reste à 3.

**La paire de référence n'écrit AUCUN `declared`** : les 218 `create_object` qu'elle résout sont des
Recruits et des Golds, que le corpus décrit. C'est la lecture exacte de la 1.48 vérifiée en partie
plutôt que promise.

## Journal des .agent

- `.agent/database.md` — la ligne **1.48** de la table des versions de schéma, et
  « *La dernière est la 1.46* » devient « *La dernière est la 1.48* » (la 1.47 avait été livrée sans
  déplacer cette phrase) ;
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-token` — une phrase : un token n'a pas toujours une carte
  pour le décrire, son `cardId` peut être synthétique, et ses caractéristiques voyagent sur l'objet.

## Ce qui reste hors périmètre, nommé

- **Replace (438)**, `Green Father` — remplacer un LIEU par un token : une Game Action à part ;
- **une carte token AJOUTÉE au corpus** — refusée par le ⚖️ n°1 ;
- **la PROJECTION sert un token synthétique SANS NOM.** `RiftboundCardLocator` et
  `RiftboundBattlefieldView` résolvent un `cardId` contre la base, qui ne connaît pas celui-ci : ils
  rendent trois `null` et un objet décrit par ses seuls `{damage, might}`. C'est le motif que
  `RiftboundTokenIdentity` invoquait pour refuser (« *une instance sans carte serait servie vide à
  l'écran* »), et le ⚖️ n°1 l'a tranché en connaissance de cause. Le corriger demanderait de servir
  le nom que l'effet écrit — un champ de plus dont le seul lecteur serait un écran qui n'existe pas,
  et une remontée au design plutôt qu'une ligne de moteur (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee` pour la
  forme). **128 tokens sur 30 parties** sont concernés, donc l'écart est mesuré et non supposé.
