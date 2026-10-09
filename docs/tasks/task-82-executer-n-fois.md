# Task 82 — exécuter N FOIS : le nœud `repeat` (« *play four tokens* ») et le mot-clef `[Repeat]` (820)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, QUATRIÈME et dernière task du plan 9 (après la 81) — affectée à OPUS**
(`opus-moteur`, effort medium, en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec
recommandation, un troisième tranché par la règle.** Zéro JS/CSS ; **aucun schéma** pour T1, **un
champ de `ChainItem`** pour T2 (le nombre de Repeat payés — schéma +1).

**⚖️ CONFIRMÉS par Raulnet le 2026-09-06 (les recommandations, option A partout où une option est nommée).** Chaîne validée : 74 → 75 → 76 → 79 → 80 → 81 → 82, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

Le plan 9 disait « `cost_gated` + `repeat` », et le relevé sépare **deux mécaniques sous un même
mot**, dont aucune n'est un coût :

| ligne (`main e57ca3c8`) | première | seul obstacle | ce que c'est |
|---|---|---|---|
| `unsupported_node: repeat` | 14 | 14 | **un nœud de GRAMMAIRE** : « *Play four 1 [M] Recruit unit tokens* » = `repeat {times: 4, effect: create_object}` — 19 nœuds (11 × 2, 3 × 3, 3 × 4, 1 « *for each Equipment* », 1 « *until you reveal a unit* ») |
| `unsupported_ability: additional_cost:repeat` | 19 | 6 | **le mot-clef `[Repeat] [coût]`** (820) : un Optional Additional Cost payé à l'annonce, qui fait exécuter l'effet une seconde fois à la résolution, avec **sa propre salve de choix** (820.2.a) |
| `unsupported_ability: additional_cost:repeat:instances` | 1 | 0 | plusieurs `[Repeat]` sur une carte (820.3) |

```
820.1.   Repeat is an Optional Additional Cost keyword.
820.1.b. … a player may pay to execute the effect of their spells and abilities a second time.
820.1.c.1. The Cost is an Additional Cost to be paid during the steps of playing the spell or ability.
820.1.c.3. Each Repeat Cost can be paid only a single time.
820.1.d. … "You may pay [Cost] as an additional cost as you play this. If you do, execute the
         instructions of this chain item one additional time during resolution."
820.2.   … choices must be made at the usual time during the Make Relevant Choices step.
820.2.a. Choices made for the additional execution do not have to be the same as the choices made
         for the initial execution. [Rocket Barrage : deux modes, deux cibles, dans l'ordre]
820.3.   Multiple instances of Repeat can be paid for separately.
```

**Ce que les deux ont en commun, et c'est le titre** : une instruction (ou un item entier)
s'exécute **N fois**, et `EffectExecutor` n'exécute chaque pas qu'une fois. Ce qui les sépare est
**qui décide de N** — la carte (T1, N est écrit) ou le joueur (T2, N est payé).

## Mesure d'entrée (à rejouer)

Coverage et backlog **après la 81** ; les 19 nœuds `repeat` par `times` et par effet enveloppé
(`create_object` pour presque tous — vérifier), les 14 cartes et leur motif suivant (`create_token:
no_corpus_card`, `create_token:destination:*` sont déjà des lignes du backlog) ; les 19 `[Repeat]`
par coût (énergie / Power / `discard` — Called Shot, Double Trouble, Blood Rush, Downstage
Dramatics, Hard Bargain…), et pour chacune si son effet **sans** Repeat compile aujourd'hui
(sinon le Repeat n'est pas l'obstacle) ; `game:measure` Lux/Garen et **une paire qui porte
`Recruit the Vanguard`, `Sprite Burst` ou `Blood Rush`**.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:3190` — « *Recruits sont un
  `repeat` autour d'UN nœud, `ExecutableEffect::CreateObject` `#pas-un-cas-de-plus`* » : le nœud est
  **déjà lu** quelque part pour les tokens — trouver où et pourquoi il refuse encore (probablement
  `times` non constant ou une destination) ; `:3901` la table des mots-clefs accordés (`:repeat`) ;
- `src/Plugin/Riftbound/Service/GameSetup/AdditionalCostShape.php:40-90` — `#deux-formes-avant-tout`
  : `[Repeat]` refusé **par son mot-clef** (« *le travail est la répétition, jamais le coût* »),
  `:repeat:instances` ; `Game/Play/AdditionalCost.php` — `[Accelerate]` (805) déclaré à l'annonce
  (task-42 T1 : `play:{instance}:{location}:accelerate`, `ChainItem::$choices`, `gestures.accelerate`
  par présence) — **le modèle exact d'un coût additionnel optionnel payé à l'annonce** ;
- `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php:203` `execute()` — la boucle sur `steps`,
  `fromStep` ; `CompiledEffect` ; `EffectStep` ;
- `src/Plugin/Riftbound/Game/Play/PlayCard.php` — les choix de l'étape 2 (`ChainItem::$choices`,
  355.15 : `location`, `mode:`, `target:{stepIndex}`), la résolution ; `RiftboundTargetChoice::
  requirementsOf()` — **les cibles sont indexées par rang de pas** : une seconde exécution demande
  des rangs **de plus** (820.2.a) ;
- `docs/tasks/task-42-couts-additionnels.md` (T3) — `[Repeat]` mesuré : « *bloqué par 820.1.d.1 +
  820.2.a, sa propre salve de choix* », 6 `[Repeat]` sur 16 cartes écrivables ;
- `src/Plugin/Riftbound/Game/Action/CreateToken.php` — jouer un token, `nextTokenOrdinal()`.

## Spécification — trois tranches, un commit chacune

### T1 — le nœud `repeat` à N constant : dérouler à la compilation

1. **Tranché par la règle (135.2.b)** : « *Play four Recruit tokens* » est quatre instructions
   « *Play a Recruit token* » — le compilateur **déroule** un `repeat {times: constant N}` en N
   copies du pas enveloppé, **à la compilation** ; l'exécuteur ne gagne aucune boucle. Chaque copie
   est un pas à part entière : une cible par copie si l'effet cible (820.2.a par analogie, et la
   355.2 pour la Location d'un token — quatre tokens, quatre Locations, ou une seule ? **⚖️ n°1** :
   **option A (recommandée)** — une Location **par token** (la 355.2 est par unité jouée, et
   `Recruit the Vanguard` dit « *to your base or to battlefields you control* » au pluriel) ;
   **option B** — une seule Location pour tous : refusée, elle offrirait moins que la carte ; si
   l'arrêt `Location` de la 73 s'y prête, quatre questions successives, sinon **la Base** pour tous
   et le dire (le refus `create_token:destination:choice` existe déjà : le laisser si c'est ça).
2. `times: for_each` (Arise! « *for each Equipment you control* ») et `until` (Dazzling Aurora
   « *until you reveal a unit* ») : **refusés par leur nom** (`repeat:times:for_each`,
   `repeat:times:until`) — un N lu au plateau et une boucle à condition, deux chantiers.
3. Coverage : `repeat` 14 → N, somme close carte par carte (beaucoup tomberont sur
   `create_token:*`, le dire — le backlog les distingue déjà).

### T2 — `[Repeat]` (820) : payé à l'annonce, exécuté deux fois à la résolution

4. **Le modèle est `[Accelerate]` mot pour mot** (task-42 T1) : `play:{instance}[:{location}]
   :repeat` déclare le coût (820.1.c.1, à l'annonce) ; l'offre porte la seconde forme **seulement
   si le pool peut payer le total** (805.1.a.1 lue pour la 820) ; `gestures.repeat: true` par
   présence ; `AdditionalCost` gagne la sorte `repeat` avec le coût **écrit sur la carte** (à la
   différence d'Accelerate, écrit par la règle — c'est l'écart que la 42 T3 nommait « *par QUI
   écrit le montant* ») ; `ChainItem::$choices['repeat']` porte le **nombre** payé (0 ou 1 pour
   une instance ; `:instances` reste refusé, 820.3 : une carte, 1 → hors périmètre). Schéma **+1**
   si `choices` ne suffit pas (il devrait suffire : « *la déclaration dans `ChainItem::$choices` →
   aucun schéma* », 42 T1 — **vérifier**, et ne monter que si un champ naît).
5. **⚖️ n°2 — la seconde exécution et SES choix (820.2, 820.2.a)** : **option A (recommandée)** —
   à la compilation d'un item dont `repeat` vaut 1, le `CompiledEffect` est la **concaténation**
   `steps ++ steps` (les rangs sont dédoublés, donc `target:{stepIndex}` demande naturellement une
   seconde cible pour les rangs de la seconde moitié, et un `mode:` un second mode — c'est
   exactement la salve de la 820.2.a, sans une ligne de plus dans `RiftboundTargetChoice`) ;
   **option B** — une boucle dans l'exécuteur avec relecture des choix : refusée, elle demanderait
   de stocker deux jeux de choix sous une clef de rang. Les choix « *do not have to be the same* » :
   ils **peuvent** l'être (Rocket Barrage : « *may choose the same target* ») — ne pas exclure la
   cible déjà prise.
6. Politique CPU : **aucune** ne déclare (`declines_optional_costs` vaut ici aussi, et le siège CPU
   « *prend la forme nue offerte en tête* », task-44) — l'occupant est le chemin HTTP, et la
   mesure dira **0 Repeat payé**, ce qui est l'aveu. Test de scénario rejouable : `Blood Rush` avec
   Repeat payé donne `[Assault]` à **deux** unités (ou deux fois à la même).

### T3 — la mesure

7. Lux/Garen graine par graine (attendu : identique) ; la paire de la mesure d'entrée : tokens
   joués par `repeat` déroulé (Recruit the Vanguard : 4 par sort), Locations choisies (la Base
   sous `first_location`), `[Repeat]` offerts / payés (0 attendu côté CPU, le dire).
8. Documentation : ce dossier ; `.agent/moteur.md` (§ « Ce que l'OFFRE porte » : `repeat` déroulé ;
   la table des mots-clefs : `[Repeat]` écrit) ; `.agent/routing.md` (`gestures.repeat`,
   `play:…:repeat`) ; `.agent/plateau.md` (le menu contextuel offre-t-il la forme `:repeat` comme
   il offre `:accelerate` ? — **zéro JS** : si le menu compose déjà à partir de `gestures`, dire
   qu'il l'affiche, sinon nommer la remontée) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, sommes closes 14 et 19, `AdditionalCost` +1 sorte, schéma **+0 ou +1** (dit),
listes de corpus, `make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make db-e2e`,
`make js-test` (zéro JS attendu), backlog.

## Hors périmètre — nommé

- **`times: for_each` / `until`** (2 cartes) ;
- **plusieurs `[Repeat]`** sur une carte (820.3, 1 carte) ;
- **`[Repeat]` sur une CAPACITÉ** (« *My abilities have [Repeat] — Discard 1* », l'exemple de la
  820.1.d.1) — un coût additionnel sur une déclenchée, que `AdditionalCost` ne porte que pour une
  carte jouée ;
- une politique CPU qui déclare un coût optionnel (Accelerate, Empower, Repeat — le même aveu, une
  task à part) ;
- tout JS/CSS.

---

## Livrée — 2026-09-06, trois tranches, trois commits

<a id="mesures"></a>

## Mesures

### ⚠️ Le tableau « Le fait » ci-dessus est DÉDUIT, et le relevé le corrige sur deux lignes

Le cadrage annonçait `unsupported_node: repeat` **14 / 14** et
`unsupported_ability: additional_cost:repeat` **19 / 6**. Le relevé d'entrée
(`make mechanics-backlog GAME=riftbound`, sur `69d853ad`) donne **exactement** ces quatre nombres :
le tableau était juste. Ce qu'il ne disait pas, et que seul le relevé dit :

- **19 nœuds `repeat` sur 19 CARTES et non 14**, et la répartition annoncée est exacte au nœud près
  (11 × 2, 3 × 3, 3 × 4, un `for each`, un `until`). Les cinq cartes de l'écart butent plus haut :
  quatre ne sont donc pas « au plafond », et la cinquième (`Flurry of Feathers`, unl-044-219) porte
  son `repeat` **niché dans un mode**, ce que le backlog compte sur une ligne à part
  (`unsupported_node:choice:mode:1:unsupported_node:repeat`) ;
- **les 17 `repeat` à N constant enveloppent tous un `create_token`**, sans exception — ce que le
  cadrage demandait de « vérifier ». Le déroulé ne rencontre donc aucun effet qui cible ni qui
  s'arrête, et la propriété est celle du corpus d'aujourd'hui, pas du mécanisme.

Couverture d'entrée : **46 / 262 / 872**, la valeur attendue.

### T1 — le nœud `repeat` (135.2.b)

`unsupported_node: repeat` **14 → 0**, et la somme est close carte par carte :

| Issue | Cartes |
|---|---|
| **compilent** | `Eminent Benefactor` (sfd-152-221), `Machine Evangel` (ogn-239-298), `Noxian Emissary` (ven-128-166), `Trove Golem` (sfd-174-221) |
| `create_token:destination:choice` (439.2.b.1) | `Recruit the Vanguard` (ogs-015-024), `Sprite Burst` (unl-069-219), `Ultrasoft Poro` (unl-160-219), `Vanguard Armory` (sfd-168-221) |
| `create_token:no_corpus_card:{nom}` (187) | `Ferrous Forerunner` (Mech), `Keeper of Masks` (Reflection), `Up from the Deep` (Tentacle) |
| `create_token:destination:battlefield` | `Corina Veraza` (sfd-179-221) |
| `repeat:times:for_each` | `Arise!` (sfd-198-221) |
| `repeat:times:until` | `Dazzling Aurora` (ogn-160-298) |

**Beaucoup tombent sur `create_token:*`, et le cadrage le disait** : 8 des 14. La ligne nichée
d'`unl-044-219` suit le même mouvement — `choice:mode:1:…:repeat` devient
`choice:mode:1:…:create_token:destination:choice`.

**⚖️ n°1 (option A, une Location par token) — la condition que le cadrage y posait n'est PAS
remplie, et le refus reste.** L'arrêt `Location` de la 73 ne s'y prête pas, mesuré en lisant son
code : `EffectExecutor::destinationsForStep()` dérive ses cases d'un **objet du Board** (elle
demande l'unité à `objectOfStep()` puis ses destinations à `StandardMove`) et le geste de la réponse
est un **Move**. Un token n'existe pas encore, et la 439.2.b.1 énumère « *any location on the Board
that they can be **played** to* » — donc il faudrait un second énumérateur et un second geste.
Forcer la Base pour tous aurait offert **moins** que la carte, ce que l'option B du cadrage refusait
déjà ; le refus `create_token:destination:choice` reste donc en place, et il vaut **8 cartes**.

Couverture : **46 / 262 / 872 → 46 / 266 / 868**.

### T2 — le mot-clef `[Repeat]` (820)

`additional_cost:repeat` **19 → 0**, et la somme des vingt nœuds du corpus est close :

| Issue | Cartes |
|---|---|
| **compilent** (5) | `Blood Rush` (sfd-003-221), `Feral Strength` (sfd-034-221), `Frigid Touch` (sfd-066-221), `Upstage Comedy` (unl-009-219), `Downstage Dramatics` (unl-061-219) |
| refusées **au-dessus** de leur coût (13) | `Called Shot`, `Explosive Entrance`, `Sand Soldier`, `Rocket Barrage`… — leur `[Repeat]` se lit, un autre nœud bloque |
| `additional_cost:repeat:discard` (357.2) | `Square Up` (unl-017-219) |
| `additional_cost:repeat:instances` (820.3) | `Curtain Call` (unl-182-219) |

**Le cadrage demandait « pour chacune, si son effet SANS Repeat compile aujourd'hui » : la réponse
est 5 sur 18.** Les 13 autres ne sont pas ouvertes par cette tranche et ne le prétendent pas — ce
qui a changé pour elles est le **motif** de leur refus, jamais leur jouabilité.

**Schéma : +0.** `ChainItem::$choices['repeat']` suffit, exactement comme le cadrage l'espérait —
`choices` est opaque par contrat et la task-16 y avait ajouté les `target:{n}` sans monter la
version. Aucun champ ne naît.

`AdditionalCost` gagne **une** sorte (`Repeat`) et **deux** prédicats qui n'existaient pas :
`writtenOnTheCard()` (l'écart nommé par la task-42 T3) et `unitsOnly()` (la 805.1, qui était une
règle de la famille et devient une règle du coût).

Couverture : **46 / 266 / 868 → 51 / 266 / 863**. La somme des `additional_cost:*` passe de **55 à
37** sur **seize lignes inchangées** ; la liste jouable gagne **+1** sur un plateau vide
(`Downstage Dramatics`, qui ne cible pas) et **+5** avec une unité au Battlefield ; la somme close
des « you may » monte de 50 à **51** (`Explosive Entrance` retombe sur son `optional:reveal`) ; la
dixième carte à `[Empowered]` exécutable entre (`Noxian Emissary`, par la T1).

### T3 — les remesures CPU contre CPU

Jouées **avant** (`69d853ad`, l'arbre remis à l'entrée) et **après**, dans le même conteneur, sur la
même base jetable :

| Paire | Victoires | Pas | Cartes jouées | Résolutions | Écart |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 24-6 | 13 230 | 600 | 390 | **aucun**, graine par graine |
| `Rumble Mecha Zero Battering Ram` / `Ambessa Fox And Wolf` | 0-30 avant **et** après | 8 834 → **9 435** | 260 → **331** | 225 → **297** | **la paire bouge** |

**Le zéro de la première était attendu et il est expliqué** : `Garen Proving Grounds` porte bien
`Recruit the Vanguard`, la carte à `repeat` que le cadrage nommait — et elle reste refusée sur
`create_token:destination:choice`. La paire de référence ne porte aucune des dix cartes que cette
task déplace.

**La seconde paire est la mesure**, et elle porte `Blood Rush` (T2) et `Noxian Emissary` (T1) :
71 cartes jouées de plus, 72 résolutions de plus, et une ligne d'effet **neuve** —
`modifier:grant_keyword:assault:permanent`, **35 fois**, qui est `Blood Rush`. L'issue ne bouge pas
(0-30 des deux côtés) et la longueur non plus (20,4 → 20,3 demi-tours) : ce que la task ajoute est
ce qu'un siège **fait**, pas qui gagne.

<a id="repeat-offert-jamais-declare"></a>
#### `[Repeat]` est OFFERT 41 fois et DÉCLARÉ zéro — le premier coût additionnel qu'une partie réelle propose

Compté sur les `session_decisions` des 60 parties (les deux paires) :

| | Offert (`alternatives`) | Déclaré (`action_id`) |
|---|---|---|
| `[Repeat]` (820) | **41** | **0** |
| `[Accelerate]` (805) | 0 | 0 |

**Le zéro déclaré est l'aveu que le cadrage annonçait**, et il est structurel : l'offre énumère la
forme **nue en tête** (`RiftboundTurnActions` `#une-action-par-forme`) et `first_play_*` prend la
première. Aucune politique de ce dépôt ne déclare un coût optionnel — c'est une task à part, nommée
hors périmètre ici comme dans la 42 et la 81.

**Le 41 offert, lui, est neuf.** `.agent/plateau.md` mesurait « *0 `[Accelerate]` offert, 0 joué,
0 `[Empower]`* » sur 360 parties : c'est la **première** fois qu'une seconde forme de `play:`
apparaît dans les `alternatives` d'une partie réelle. Elle y apparaît sous une forme que le
navigateur n'a jamais rencontrée — `play:{instance}:repeat`, **sans destination**, la 820 ne
réservant rien aux unités.

**Tokens joués par un `repeat` déroulé : ZÉRO sur les deux paires**, et c'est mesurable dans la même
sortie — aucune ligne `create_object` n'y figure. Les trois cartes que la T1 fait compiler et qui en
créent (`Machine Evangel`, `Trove Golem`, `Eminent Benefactor`) ne sont dans aucune des quatre
listes ; `Noxian Emissary` y est, mais son `repeat` vit dans son **Empowered Ability** (828), une
passive qui ne résout pas. **Locations choisies : zéro aussi**, et pour la raison du ⚖️ n°1 — la
question ne se pose jamais, le refus tenant.

### Ce qui reste hors périmètre, inchangé

`times: for_each` et `times: until` (2 cartes), plusieurs `[Repeat]` sur une carte (820.3, 1),
un `[Repeat]` à coût non standard (357.2, 1), `[Repeat]` sur une **capacité** (820.1.d.1, aucun
occupant lisible), une politique CPU qui déclare, et tout JS/CSS.

## Journal des .agent

- `.agent/moteur.md` — `#executer-n-fois` : les deux mécaniques, ce que N vaut et qui le décide, la
  concaténation et pourquoi elle rend la 820.2.a gratuite, le schéma à +0, et les quatre refus
  nommés. La ligne « coûts non standard sur une CARTE » perd sa moitié « montant » et garde sa
  moitié « conséquence » ; une ligne neuve porte `create_token:destination:choice` avec ce que
  l'arrêt de la 73 ne sait pas faire.
- `.agent/routing.md` — `play:{instance}[:{location}][:{coût additionnel}]`, la seconde entrée qui
  peut n'avoir **aucune** `destination`, et la clef de `gestures` par coût.
- `.agent/plateau.md` — la remontée « déclarer un coût optionnel » remesurée (41 offerts / 0
  déclarés), et **une remontée neuve** : `context-menu.js` lit `gesture.accelerate` par un littéral
  en deux endroits, donc `gestures.repeat` est **servi et non affiché**. Zéro ligne de JS écrite.
