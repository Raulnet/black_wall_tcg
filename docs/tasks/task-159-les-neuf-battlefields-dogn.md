# Task 159 — Les neuf battlefields d'OGN : Trifarian War Camp / Windswept Hillock, Aspirant's Climb, The Grand Plaza, Bandle Tree, Fortified Position, Hallowed Tomb, Reckoner's Arena, The Dreaming Tree

**Cadrée le 2026-09-25 (plan 26, première task)**, au merge de la 158 qui ferme le plan 25. La pile
OGN tient en 32 impressions et 22 textes ; celle-ci prend **tous les battlefields**, parce qu'un
battlefield est dans **une liste sur deux** du corpus (Aspirant's Climb dans six, Windswept Hillock
dans six, Trifarian War Camp dans cinq) : c'est la task du plan qui bouge le plus de parties, et la
paire de référence avec elle. Règles du plan 24 inchangées. **Les numéros de règle ci-dessous ont été
relus dans le texte du règlement, pas trouvés par mot-clef** ; l'agent les confirme quand même au
`grep` avant de les écrire (les tasks 154 à 158 en ont corrigé trente-cinq au total).

## Le fait — RELEVÉ par `var/set-coverage.php` (main `14439c8d`, 2026-09-25 : 160/667/353, OGN 32)

| Carte | Rang | Refus | Détail | Listes du corpus |
|---|---|---|---|---|
| Trifarian War Camp | 294 | `unsupported_ability` | `static:target:each:any` | Garen PG, Viktor CD, Azir, Rumble, Vex |
| Windswept Hillock | 297 | `unsupported_ability` | `static:target:each:any` | Renekton Nexus, Renekton Draft, Ambessa, LeBlanc, Rumble, Ornn Poro |
| Aspirant's Climb | 276 | `unsupported_ability` | `static:victory_score_modifier` | **Lux PG**, Voilbear, Annie PG, Baron, Lux Infinite Combo, Yi PG |
| The Grand Plaza | 293 | `unsupported_effect` | `win_game` | **Garen PG**, Viktor CD |
| Bandle Tree | 278 | `unsupported_ability` | `static:granted_permission:hide_additional_card_here` | Teemo Turbo Tempo, Vex |
| Fortified Position | 279 | `unsupported_node` | `modifier:duration:this_combat` | Yi PG |
| Hallowed Tomb | 281 | `unsupported_effect` | `optional:return:to:champion_zone` | aucune |
| Reckoner's Arena | 286 | `unsupported_node` | `activate_triggers` | aucune |
| The Dreaming Tree | 292 | `unsupported_trigger` | `ordinal:filtered_subject:location` | aucune |

## 1. Trifarian War Camp et Windswept Hillock — une passive de battlefield sur « *units here* » (199.1, 477.1, 477.2, 190.6)

« *Units here have +1 Might. (This includes attackers.)* » / « *Units here have [Ganking].* » Une
passive continue dont la population est **toute unité à cette Location, de tout contrôleur**
(« units here », sans « friendly »), qui suit les entrées et sorties sans rien stocker : la Might se
recalcule à chaque lecture (`LayersResolver`, couche 477.1 pour la Might, 477.2 pour le mot-clef), et
`FriendlyGrant` ne convient pas parce qu'il filtre le contrôleur. Le refus `static:target:each:any`
dit exactement ça : `each` sans restriction de camp. Un battlefield est un objet à sa propre Location
(199.1), donc « here » se lit comme la Location de la source. Son contrôle ne change rien à la
passive (190.6 ne parle que des capacités à choix ; une passive sans « you » s'applique
uncontrolled aussi). C'est la brique la plus rentable de la task : deux textes, onze listes.

## 2. Aspirant's Climb — « *Increase the points needed to win the game by 1* » (194.3, 194.3.a, 194.2)

Le Victory Score vaut 8 par défaut (194.3) et « card effects may alter » (194.3.a). `Boardgame` porte
déjà un `victoryScore` (lu par la projection et par `NearVictoryShape`) ; ce qu'il faut est une
passive de battlefield qui le **dérive** (jamais stocké : 8 + le nombre d'Aspirant's Climb sur le
Board) et un `LayersResolver` ou équivalent qui réponde « quel est le Victory Score maintenant ».
La 194.2 lit ce nombre au Cleanup ; la condition de fin de partie doit lire la valeur dérivée. **Elle
est dans Lux Proving Grounds : la référence Lux/Garen bouge**, et c'est attendu — dire de combien.

## 3. The Grand Plaza — « *When you hold here, if you have 7+ units here, you win the game* » (195, 383.4, 190.6.d)

195 : « *A player also wins the game if an effect instructs them to do so* ». Un déclencheur « hold »
(déjà émis pour les battlefields qui l'écoutent — vérifier que l'événement existe, sinon c'est
la première écriture), une condition de compte (7+ unités du contrôleur ici, un `DerivedAmount`
de zone), et une instruction `win_game` que `ExecutableEffect` n'a pas : elle conclut la partie
par le chemin de `conclude` (le monopole de la 472, `.agent/routing.md`) et **jamais** par une
écriture de statut à part. « You » est le contrôleur du battlefield (190.6.d). Dans Garen PG et
Viktor CD.

## 4. Bandle Tree — « *You may hide an additional card here* » (107.3.b, 107.3.b.1, 107.3.b.2, 421.1)

L'occupation maximale d'une Facedown Zone est 1 (107.3.b) et « can increase or decrease »
(107.3.b.1). `Battlefield` porte déjà `occupancy` et `Hide` la lit ; `GrantedPermission` a déjà
l'identifiant `hide_additional_card_here`. Il manque la lecture : l'occupation d'un battlefield est
**dérivée** (1 + les permissions actives sur cette Location), jamais stockée. 107.3.b.2 : si elle
redescend sous le nombre de cartes présentes, le contrôleur en met la différence à la trash — à
écrire, puisque Bandle Tree peut quitter le Board (un Cleanup le fait).

## 5. Fortified Position — « *It gains [Shield 2] this combat* » (466.7.c, 814.1.c, 814.2, 383.4.f)

Un Defend Trigger (383.4.f : « *When you defend here* », première prise de la désignation Defender)
qui accorde un mot-clef à valeur (814.1.b) pour une durée **this combat** : « *All "this combat"
effects expire simultaneously* » à la fin du combat (466.7.c). `DelayedWindow` sait `ThisTurn` ; il
lui faut `ThisCombat`, dont l'expiration est un pas du Combat Cleanup. Shield se **somme** (814.2) si
l'unité en a déjà. « choose a unit » : n'importe laquelle (les deux camps).

## 6. Hallowed Tomb — « *return your Chosen Champion from your trash to your Champion Zone if it is empty* » (108.3.c, 108.3.c.1, 705.1)

108.3.c.1 : le retour n'est possible que si la zone est vide — c'est la condition écrite sur la
carte, et la règle la rend obligatoire même sans elle. `PlacementDestination` connaît la Champion
Zone (14 fichiers) ; le refus `optional:return:to:champion_zone` dit que le `return` n'a pas cette
destination. 705.1 : les buffs ne suivent pas. « When you hold here » : même déclencheur que la Plaza.

## 7. Reckoner's Arena — « *activate the conquer effects of units here* » (383.4.g, 383.4.g.1, 383.4.c)

La 383.4.g.1 cite la carte elle-même : pour chaque unité ici, on vérifie la condition de ses Conquer
Effects **comme si** la partie « conquer » était remplie, et on pose les déclenchées qui passent. Ce
n'est pas un `for_each` d'instructions : c'est une **émission synthétique** d'événements conquer
pour ces unités (avec les conditions restantes évaluées normalement — 383.4.g.1, seconde moitié).
`activate_triggers` n'existe qu'à la grammaire (`EffectWrapperParser`, `ChainYield`).

## 8. The Dreaming Tree — « *When a player chooses a friendly unit here with a spell for the first time each turn, they draw 1* » (383.3.e, 383.3.e.1, 355)

La 150 l'a nommée `ordinal:filtered_subject:location`. Trois choses : un événement « une unité a
été choisie (ciblée) par un sort » — à émettre au moment où les cibles sont figées (355), s'il ne
l'est pas encore ; un filtre de sujet « friendly [du contrôleur du battlefield] et here » ; et « for
the first time each turn » par **joueur** (383.3.e.1 : déjà accompli ce tour → ne déclenche pas),
un compte dans `TurnLedger` clefé (source, joueur). « They » = le joueur qui a choisi.

## Ce qui existe (fichiers ; lignes relues sur `main` au lancement)

- `Game/Layers/LayersResolver.php`, `FriendlyGrant.php`, `ActiveEffect.php`, `PassiveAbility.php`,
  `ContinuousGrantShape.php` ; `Game/Boardgame.php` (`victoryScore`), `NearVictoryShape.php`,
  `RiftboundSessionProjection.php` ; `Game/Battlefield.php` (`occupancy`), `Game/Action/Hide.php`,
  `RiftboundHideView.php`, `Game/Layers/GrantedPermission.php` ;
- `Game/Effect/DelayedWindow.php`, `Game/Cleanup/*` (Combat Cleanup, la 157 y a écrit
  `CombatTieReplacementShape`), `Game/Turn/RiftboundTurnEngine.php` ;
- `PlacementShape.php`, `PlacementDestination.php`, `RiftboundCardLocator.php` (Champion Zone) ;
- `Game/Trigger/*` (émission de `conquer`, `hold`), `TurnLedger.php`, `RiftboundTriggerDetector.php`
  (`#le-nieme-objet-filtre`) ; `Ast/Grammar/EffectWrapperParser.php` (`activate_triggers`).

## Tranches

- **T1** — n°1 (les deux passives « units here »), n°2 (Aspirant's Climb), n°4 (Bandle Tree) : trois
  lectures dérivées, aucun stockage.
- **T2** — n°3 (Grand Plaza, `win_game` par `conclude`), n°6 (Hallowed Tomb), n°5 (Fortified Position,
  `ThisCombat`).
- **T3** — n°7 (Reckoner's Arena), n°8 (The Dreaming Tree).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen (**14-16 / 20 309** — les deux
  listes portent un battlefield de cette task, l'écart est attendu, le dire par quoi), `Renekton
  Nexus` / `Garen Proving Grounds` (Windswept, Trifarian, Plaza), `Teemo Turbo Tempo` / `Voilbear
  Dragon Storm` (Bandle Tree, Aspirant's Climb), 30 parties chacune, 0 gel ; le nombre de parties
  gagnées par la Plaza et le Victory Score effectif dans les parties à Aspirant's Climb ; Hallowed
  Tomb, Reckoner's Arena, Dreaming Tree : tests de moteur ; `make db-e2e`, `make js-e2e`, indices.

## Sortie attendue

−9 textes OGN (9 impressions) : OGN 32 → 23 ; un schéma possible pour `ThisCombat` (si la fenêtre
doit survivre à un snapshot pris en plein combat : 1.66 avec l'ADR 0097, à dire), aucun pour le
Victory Score ni l'occupation (dérivés).
