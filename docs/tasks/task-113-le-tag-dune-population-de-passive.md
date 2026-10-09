# Task 113 — le TAG d'une population de passive (363, 740.1.a) : « *Your Mechs have [Shield]* », « *Your Equipment each give [Assault]* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 16 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-14
(options A, les recommandations — « on suit les recommandations en A et on peut les enchaîner »).** Zéro JS/CSS, **aucun schéma** : une passive se RELIT à chaque calcul (363,
`LayersResolver::friendlyGrants()` `#chaque-ami`) et n'est jamais posée en `ActiveEffect` ; un tag
est une caractéristique IMPRIMÉE (`PrintedCharacteristics::tagsOf()`), que le plateau porte déjà.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `3cc7b4ce`, 2026-09-14)

`unsupported_ability:static:target:filter:tags` — **12 cartes au PREMIER refus**, 5 à obstacle
unique, 7 partagées (la plus grande colonne « première » du backlog après les poches). Les cinq
uniques :

| Carte | Le texte | Ce qu'elle accorde, et à qui |
|---|---|---|
| `Mechanized Menace` (sfd-181-221, sfd-240-221) | *Your Mechs have [Shield].* | un mot-clef de Might (défenseur) aux unités amies **taguées Mech** |
| `Purifier` (sfd-183-221, sfd-241-221) | *Your Equipment each give [Assault].* | un mot-clef de Might (attaquant) — donné par chaque **gear tagué Equipment** à l'unité qu'il équipe (719, 137) |
| `Forecaster` (sfd-065-221) | *Your Mechs have [Vision].* | un mot-clef DÉCLENCHÉ (817) — hors de `GrantableKeywords`, refus RÉEL `unsupported_keyword: vision` (`PassiveAbility.php#treize-refus-neuf-visibles`) |

**Le refus est nommé au site, et le déblocage aussi** — `PassiveAbility.php:140-150` : « *un
sous-ensemble par étiquette, que la 363 permet et que le ⚖️ n°1 [de la task-43] n'a jamais couvert
… Ce que ça débloquerait est nommé et n'est pas écrit ici : un quatrième prédicat sur
`FriendlyGrant`, filtrant la collecte du `LayersResolver` par tag plutôt que par type* ». Les sept
partagées sont à relever une par une par l'agent (le backlog les liste sous d'autres familles :
`Rumble, Hotheaded` sfd-026-221 est nommé au même docblock).

```
363.    (Passive Abilities — actives tant que la source est sur le Board)
740.1.a "friendly" … relative to the controller of the source
137.    Might Bonus (d'un Equipment sur l'unité équipée)
719.    Attached (l'Equipment et son porteur)
```

## Ce qui existe, `fichier:ligne`

- `Game/Layers/FriendlyGrant.php:70-107` — `grant`, `unitsOnly` :75, `excludesSource` :77,
  `atSourceLocation` :79, `condition` :91 (task-84), `sourceOnly` :107 — **les prédicats existants ;
  le quatrième est `tags`** ;
- `Game/Layers/LayersResolver.php:729` `friendlyGrants()`, `:814` `boardObjectsOf()` — la collecte
  par siège (740.1.a) ; `Game/Layers/PrintedCharacteristics.php:376` `tagsOf(CardInstance)`,
  `DeclaredCharacteristics.php:338` — les tags imprimés, déjà lus par le ciblage (`TargetTag.php`,
  qui ne connaît que `Equipment` : « *il reste refusé pour tout autre tag* ») ;
- `Service/GameSetup/PassiveAbility.php:486,735,937` — les trois appels d'`assertNothingElseIsFiltered()`
  (:1077), qui refuse `tags` par son nom ; `ContinuousGrantShape.php` ;
- `Resources/Knowledge/TagDictionary.json` — le vocabulaire FERMÉ des tags (`Mech`, `Equipment`,
  `Yordle`, `Demacia`…) ; `GrantableKeywords` — les mots-clefs qu'un accord sait porter (assault,
  ganking, tank, deflect… — **`shield` : à vérifier**) ;
- `Game/Layers/` — le porteur d'un Equipment et son `mightBonus` (434.1.b, 719.3, task-30/43) : le
  chemin par lequel un gear attaché contribue à l'unité, là où « *each give* » de Purifier doit
  passer.

## Spécification — deux tranches, un commit chacune

### T1 — le prédicat

1. **⚖️ n°1 — la forme du prédicat** : **option A (recommandée)** — `FriendlyGrant` gagne
   `tags: list<string>` (vide = pas de filtre), lu dans la collecte du `LayersResolver` comme
   `unitsOnly` l'est, contre `tagsOf($card)` ; la valeur vient du `TagDictionary` fermé et un tag
   inconnu **lève** à la compilation. `TargetTag` (le ciblage) garde son propre vocabulaire d'un mot —
   deux lecteurs d'un même fait imprimé, pas un vocabulaire partagé, parce que le ciblage lit un
   tag pour DÉSIGNER et la passive pour PEUPLER. **Option B** — élargir `TargetTag` et le réemployer :
   un enum de ciblage qui grandirait pour une passive.
2. **Purifier est une AUTRE forme, et c'est le second ⚖️** : **⚖️ n°2 — « *Your Equipment each give
   [Assault]* »** : **option A (recommandée)** — une passive de la SOURCE (Purifier) dont la
   population est « *les gears amis tagués Equipment* » et dont l'accord porte sur **l'unité qu'ils
   équipent** (719) : le résolveur, pour chaque Equipment de la population, accorde au PORTEUR. C'est
   ce que « *each give* » écrit — le gear donne, l'unité reçoit —, et c'est le chemin du
   `mightBonus` (137) lu à l'envers. Un Equipment non attaché ne donne rien. **Option B** — refuser
   Purifier par son nom (`static:target:tags:equipment:give`) et ne livrer que Mechanized Menace :
   deux cartes sur cinq, la moitié du chantier laissée sous un mot.
3. `Forecaster` (`[Vision]` accordé) **reste refusée par son nom** : `GrantableKeywords` ne porte
   que ce qu'un résolveur sait faire d'un mot-clef continu, et un mot-clef DÉCLENCHÉ accordé
   demanderait un écouteur synthétisé sur chaque Mech — hors périmètre, nommé (le refus RÉEL est
   déjà `unsupported_keyword: vision`, `#treize-refus-neuf-visibles`).
4. `[Shield]` : vérifier qu'il est dans `GrantableKeywords` (un mot-clef de Might « *while
   defender* », la forme d'`[Assault]` inversée) ; s'il n'y est pas, c'est la 807/815 à lire et un
   cas de plus dans la famille de Might — dans cette task si c'est une valeur, cadré à part si
   c'est une machinerie.
5. Tests : une unité Mech amie a Shield, une unité non-Mech ne l'a pas, une unité Mech ENNEMIE ne
   l'a pas (740.1.a) ; la source qui quitte le Board retire l'accord sans rien à défaire (363) ;
   Purifier — l'unité équipée d'un Equipment ami a Assault, une unité sans gear non, un gear
   détaché ne donne plus ; un tag hors dictionnaire lève à la compilation.

### T2 — la mesure

6. `make effects-coverage` avant/après (référence **77/446/657**), la somme close des **douze**
   (les 5 uniques + les 7 partagées, chacune avec son verdict d'après), le backlog ; **deux paires
   CPU**, 30 parties : Lux/Garen (**14-16, 17 270 pas**) et une paire qui porte Mechanized Menace ou
   Purifier (à mesurer sur les 37 listes ; si aucune, le dire et prendre la paire qui porte une
   des sept partagées entrantes). Le `LayersResolver` étant relu à chaque `might`, publier le coût
   en pas et en temps de la remesure (le point fixe de la 476 ne doit pas se relancer : un tag
   n'est pas une Might).
7. Documentation : ce dossier ; `.agent/moteur.md` — la liste des sources du `LayersResolver`
   (« *Ses sept sources écrites* ») ne gagne PAS une source (c'est un prédicat de plus sur une
   source existante), une phrase le dit ; `make measures-index`.

## Hors périmètre — nommé

- **`[Vision]` accordé** (Forecaster) et tout mot-clef DÉCLENCHÉ accordé par une passive ;
- **un tag comme critère de CIBLE** autre qu'`Equipment` (`choose:filter:tags`, `TargetTag`) — un
  autre lecteur, un autre chantier ;
- **`static:target:filter:namedConditions:is_token`** (3) et les autres filtres de population que
  la même garde refuse — chacun par son nom.

<a id="mesures"></a>
## Mesures

Toutes reproduites dans le worktree `agent-task-113` (stack `t113agent`), base `fd3b6dc7`.

### Couverture — `make effects-coverage`

| | avant | après | écart |
|---|---|---|---|
| jouables avec effet | 77 | **77** | 0 |
| exécutables sans effet | 459 | **462** | **+3** |
| refusées | 644 | **641** | **−3** |
| déclencheurs neutralisés (`no_producer`) | 4 | **4** | 0 |

**Le cadrage annonçait 77/446/657 — c'était le relevé d'un `main` plus ancien.** La référence
mesurée sur `fd3b6dc7` avant la première ligne de code est **77/459/644**, et c'est celle que ce
tableau compare.

**+3 et non +4** : quatre cartes entrent, une sort (`#la-sortante`).

`unsupported_ability` descend de **215 à 208**, et `static:target:filter:tags` **quitte la tête du
backlog** — c'était la plus grande colonne « première » après les poches.

<a id="la-somme-close-des-douze"></a>
### La somme close des DOUZE — chacune avec son verdict d'APRÈS

Les douze sont celles dont `RiftboundEffectCompiler::compile()` rendait
`unsupported_ability: static:target:filter:tags`, **mesurées au compilateur réel** et non au
backlog (qui compte un verdict par CAPACITÉ et n'en listait que cinq).

| Carte | Ce qu'elle écrit | Verdict APRÈS |
|---|---|---|
| `Mechanized Menace` sfd-181-221 | *Your Mechs have [Shield]* | **ENTRE** (`effectFree`) |
| `Mechanized Menace` sfd-240-221 | le même tirage | **ENTRE** |
| `Purifier` sfd-183-221 | *Your Equipment each give [Assault]* | **ENTRE** (719, `givenByAttachment`) |
| `Purifier` sfd-241-221 | le même tirage | **ENTRE** |
| `Forecaster` sfd-065-221 | *Your Mechs have [Vision]* | `static:grant_keyword:vision:no_continuous_reader` |
| `Breakneck Mech` sfd-071-221 | *[Deflect]* **et** *[Ganking]* aux Mechs | `static:grant_keyword:ganking:no_continuous_reader` — le `deflect` PASSE (809.2 est lu en continu), c'est le second pas qui refuse |
| `Emperor of the Sands` sfd-197-221 | *Your Sand Soldiers have [Weaponmaster]* | `static:grant_keyword:weaponmaster:no_continuous_reader` |
| `Emperor of the Sands` sfd-247-221 | le même tirage | idem |
| `Rumble, Hotheaded` sfd-026-221 | *Your Mechs each have [Assault]* | la passive COMPILE ; la carte refuse plus loin, sur `unsupported_node: cost_gated:optional:recycle` |
| `Rumble, Hotheaded` sfd-026a-221 | le même tirage | idem |
| `Rumble, Scrapper` sfd-089-221 | *Your Mechs have +1 [M]* | la passive COMPILE ; la carte refuse sur `unsupported_node: create_token:no_corpus_card:Mech` |
| `Rumble, Scrapper` sfd-089a-221 | le même tirage | idem |

**Quatre entrent, quatre restent refusées sur leur mot-clef, quatre passent la passive et butent
ailleurs.** Les quatre dernières sont le gain **invisible** de la tranche : leur passive est
désormais lue et appliquée en partie (`#ce-que-le-tag-fait-en-partie`), alors que le rapport de
couverture continue de les compter refusées — c'est `#grain-action` lu à l'endroit, le refus se
pose sur la plus petite action qui mentirait, pas sur la carte.

**Deux cartes à tag NE SONT PAS dans les douze**, et leur refus n'a pas bougé d'un caractère :
`Jax, Unmatched` (sfd-054-221 et `-a`) sous `static:target:zone`, `Gearhead` (sfd-068-221) sous
`static:operation:double_attribute`, `Brush` (unl-t03) sous `static:target:each:any`.

<a id="la-sortante"></a>
### ⚠️ LA SORTANTE — `Gemcraft Seer` (ogn-100-298), un refus RETROUVÉ

**C'est l'écart au cadrage qui compte, et il est publié tel quel.** Le dossier annonçait
`Forecaster` refusée par `unsupported_keyword: vision` ; cette phrase a cessé d'être vraie quand la
**task-61** a mis `vision` dans `TriggeredKeyword`, donc dans `GrantableKeywords`. Conséquence
mesurée sur `fd3b6dc7`, avant toute ligne de cette tranche : `Gemcraft Seer` (« *Other friendly
units have [Vision]* », **sans aucun tag**) était **exécutable**, et son accord n'atteignait
personne — `KeywordsResolver::has()` ne relit pas `friendlyGrants()`
(`KeywordsResolver` `#pas-la-passive-amie`, qui le dit depuis la task-43 et que la task-61 a rendu
occupé sans le voir).

Le refus est donc **recréé sous un nom qui dit la vérité d'aujourd'hui** —
`static:grant_keyword:{id}:no_continuous_reader` — et il porte l'intention du dossier (« *Forecaster
reste refusée par son nom* ») avec son motif réel : seules **trois familles** sont lues depuis un
accord ami (`MightKeyword` par `abilityLayer()`, `AssignmentKeyword` par `hasTank()`,
`AdditionalCostKeyword` par `deflectValueOf()`), toutes les autres passant par
`KeywordsResolver::has()`.

**Ce qui la ferait revenir est nommé** : la boucle manquante de `KeywordsResolver`, pas un
élargissement du registre. C'est un chantier à part — un `[Vision]` accordé demanderait au détecteur
de synthétiser une capacité sur chaque Mech, ce que le dossier met hors périmètre.

<a id="ce-que-le-tag-fait-en-partie"></a>
### Ce que le tag fait sur des cartes RÉELLES — sonde jetable, corpus en base

| Objet | Tags lus (`originId`) | Might au repos | Might en défense |
|---|---|---|---|
| `Bubble Bot` (sfd-062-221), sous `Rumble, Mechanized Menace` | `mech, yordle, bandle_city` | 3 | **4** |
| une unité sans tag `mech` (ogn-001-298), même plateau | `noxus, dragon` | 5 | **5** |

**La traduction est le point** : l'artefact écrit `"Mech"`, le plateau porte `mech`, et comparer
l'un à l'autre aurait rendu une population **vide** sur toutes les cartes — sans erreur et sans
trace.

Et le chemin de la 719, sur `Purifier` (sfd-183-221) plus `B.F. Sword` (sfd-161-221, `+3`) :

| Plateau | Might de l'attaquant |
|---|---|
| nu | 5 |
| un Equipment attaché | **9** (= 5 + 3 de Might Bonus + 1 d'Assault) |
| deux Equipment attachés | **13** (+3 +1) |

C'est la 807.2 (« *the values are summed* ») et la 137.3 lues ensemble : « *each give* » est un
**compte**, pas un booléen.

<a id="cpu-113"></a>
### Les deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | avant | après | pas avant | pas après | temps | gels |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 | **14-16** | 17 270 | **17 270** | 3 min 24 s | **0** |
| `Rumble Mecha Zero Battering Ram` / `Rumble Champion Deck` | 20-10 | **21-9** | 12 479 | **12 386** | 130,4 s (132,5 s avant) | **0** |

**La paire de référence est identique GRAINE PAR GRAINE** — la suite des 30 longueurs est celle que
la task-107 publie, au caractère près. Aucune des deux listes ne porte une des douze cartes, donc
c'est le résultat attendu et c'est ce qui rend la seconde paire lisible.

**La seconde paire est celle qui JOUE une entrante** : les deux listes portent
`Rumble, Mechanized Menace` en **Legend**, donc sa passive s'applique dès le montage (107.4.c, 363)
et sur toute la partie — c'est le cas le plus favorable qu'une paire puisse offrir, et non un
tirage. Aucune liste du corpus ne porte `Purifier` ; c'est dit plutôt que contourné, et c'est
pourquoi la 719 est mesurée par la sonde ci-dessus.

**Ce qui bouge, et ce que ça ne prouve pas** : l'issue passe de 20-10 à 21-9 et la partie raccourcit
de **93 pas** (le maximum de demi-tours tombe de 42 à 34, σ de 5,5 à 4,3). Une unité `mech` qui
défend avec +1 [M] meurt moins et tue plus, donc les Showdowns se referment plus tôt. Une partie sur
trente est **dans le bruit** et ne décide de rien : ce que la mesure établit est que le plateau a
changé, pas qu'il a changé en bien.

**Le coût en temps est NUL à la mesure** : 130,4 s après contre 132,5 s avant sur la même paire,
c'est-à-dire l'écart de deux exécutions. C'était la question du cadrage — le `LayersResolver` est
relu à chaque `might`, et `tagsOf()` est mémorisé par `cardId`
(`RiftboundPrintedCharacteristics` `#cache`), donc un tag lu ne coûte pas une requête par lecture.

**Le point fixe de la 476 ne se relance pas**, et c'est tenu par l'ESPION plutôt que par le temps :
`test_a_tagged_passive_does_not_add_a_pass()` compte **2 passes**, comme toutes les autres sources
continues. Un tag est une caractéristique de la couche 0 et une attache un lien du plateau — aucun
des deux n'est une Might.

### Tests, analyse statique

| | avant | après |
|---|---|---|
| `make test` | 3 116 tests, 59 159 assertions | **3 126 tests, 59 232 assertions** |
| `make test-suites-check` | vert | **vert** (3 126 = 2 212 + 273 + 507 + 134) |
| `make stan` | `[OK] No errors` | **`[OK] No errors`** |
| `make cs-check` | 0 fichier | **0 fichier** |

Les **dix** tests ajoutés : six dans `LayersResolverTest` (le tag peuple, un Mech ennemi n'est pas
atteint, l'accord tombe avec sa source, chaque Equipment attaché donne — trois moitiés de la 719 en
un test —, un Equipment adverse ne donne rien, et l'espion du point fixe) et quatre dans
`RiftboundPassiveAbilityTest` (l'`originId` et non l'étiquette, la population d'Equipment qui donne,
le tag hors dictionnaire qui lève, les trois familles lues en continu). **Deux tests existants ont
changé de sujet** et le disent en toutes lettres :
`test_a_tag_restricted_keyword_grant_refuses_by_the_unread_field` devient
`test_a_tag_restricted_grant_carries_the_corpus_origin_id`, et
`test_a_filter_field_nothing_reads_refuses_by_its_name` change de champ (`tags` → `hasKeywordIds`,
qui n'a toujours aucun lecteur) — ce qu'il éprouve est la **garde**, pas le champ.

## Journal des .agent

- **`.agent/moteur.md`** — une entrée `#le-tag-dune-population` sous `#la-permission-accordee` : la
  liste des **sources** du `LayersResolver` ne gagne PAS une source (c'est un prédicat de plus sur
  une source existante, la sixième), le tag lu en `originId`, la 719 de `Purifier`, et le refus
  `no_continuous_reader` avec ce qui le retirerait ;
- **aucune ligne de `.agent/database.md`** : rien n'est stocké, aucun schéma ne monte — une passive
  se relit à chaque calcul (363) ;
- **aucune ligne de `.agent/routing.md` ni de `.agent/plateau.md`** : la `might` servie était déjà
  celle du résolveur (`.agent/routing.md`, `battlefields[].units[]`), donc un Mech qui gagne son
  Shield arrive à l'écran sans qu'un champ bouge ;
- **aucune ligne de `.agent/ai.md`** : aucune politique n'a gagné une ligne, et
  `MechanicsAndDecisionAreDecoupledTest` (ADR 0065) le vérifie plutôt que de l'affirmer — cette
  tranche est de la mécanique pure (`Game/Layers/`, `Service/GameSetup/`).
