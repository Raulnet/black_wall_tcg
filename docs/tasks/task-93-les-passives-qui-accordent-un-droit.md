# Task 93 — les passives qui ACCORDENT un droit (355.2.b, 144.4) : le miroir de la 89

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 12 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS, **aucun schéma** :
un droit accordé par une passive se RELIT (363, la stance de `FriendlyGrant` et de `CostModifier`
`#derive-jamais-stocke`), il ne se stocke pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

`unsupported_ability:static:operation:grant_permission` — **12 cartes** « première », 9 seul obstacle.
Le nœud est partout `static`, `modifier.operation: grant_permission`, `permissionId`, cible `self`
ou `each` ; le refus tombe au même site que celui de la 89 (`ContinuousGrantShape::abilityGrant()`,
« seul `grant_keyword` passe »). **Quatre familles de droit, et une seule est cadrée ici** :

| famille | `permissionId` | cartes | ce que la carte écrit |
|---|---|---|---|
| **(a) jouer à un Battlefield normalement interdit** (355.2.b) | `play_to_occupied_battlefield` (×2 : `self` et `each friendly`) | Arachnoid Horror `unl-117-219` | « *I can be played to an occupied battlefield if an enemy unit is alone there. Friendly units can be played to an occupied battlefield if an enemy unit is alone there.* » |
| (a) | `play_to_attacking_battlefield` | Rengar, Pouncing `sfd-025-221` (`[Reaction]`, `[Assault 2]`) | « *I can be played to a battlefield you're attacking* » |
| (a) | `play_to_battlefield_with_enemies` | Rengar, Trophy Hunter `unl-120-219`/`120a`/`ven-179-166` (`[Ambush]`) | « *I can be played to a battlefield where there are enemy units (even if you don't have units there)* » — la **822.1.d** cite cette carte mot pour mot |
| **(b) bouger vers un lieu** (144.4) | `move_here_from_anywhere` (cible `each unit`) | Baron Pit `unl-t01` (Battlefield token) | « *Units can move here from anywhere* » |
| (c) empiler des buffs (426.1.b.2) | `multiple_buffs` | Lee Sin, Ascetic `ogn-078-298`/`078a` | « *I can have any number of buffs* » |
| (d) cacher une carte de plus (811.1.c) | `hide_additional_card_here` | Bandle Tree `ogn-278-298` | « *You may hide an additional card here* » |
| (grammaire) | `play_units_to_base` sur `all_opponents` | Mageseeker Warden `ogn-070-298` | « *opponents can only play units to their base* » — une RESTRICTION rangée en accord ; sa seconde capacité est la 89 |
| (compteur) | `be_empowered_again` (amount 3) | Kayle, Justified `ven-134-166`/`ven-185-166` | « *I can be [Empowered] up to three times* » (441.1.c.1) ; second obstacle `static:amount:binary` |

```
355.2.   For Units, choose a valid Location where that Unit will enter upon being Played.
355.2.a. By default, Valid locations include the controller's Base or a Battlefield the controller controls.
355.2.b. Some Game Effects may grant players permission to play Units to locations that are not
         normally Valid. Such locations become Valid for the purposes of Playing the Unit.
170.11.a Battlefields can be "occupied." This means they have a Unit present.
740.2.a. A unit is alone when there are no other friendly units at the same location.
822.1.b. [Ambush] It is functionally short for "I may be played to a battlefield where you control Units" …
822.1.d. Rengar, Trophy Hunter reads in part "I can [Ambush] to a battlefield where there are enemy
         units, even if you don't have units there." This ability expands the normal permissions of
         the Ambush keyword to include battlefields where there are enemy units.
144.4.   The Destinations where Units can Move to with their Standard Move are restricted:
         144.4.a Base → Battlefield ; 144.4.b Battlefield → Base ; 144.4.c.1 Ganking : Battlefield → Battlefield.
810.1.c. [Ganking] It is a passive ability that adds permissions to the Unit's Standard Move.
002.     Card text supersedes rules text. Whenever a card fundamentally contradicts the rules, the
         card's indication is what is true.
```

**La 355.2.b est la règle**, et elle a déjà un occupant écrit : `[Ambush]` (822.1.b) ajoute une
Location à `RiftboundPlayableCards::locationsFor()` par `$this->ambush->locationsFor()`. Ce que la
task écrit est la **troisième source** de Locations valides après la 355.2.a et l'Ambush, lue sur les
passives de la carte jouée ET sur les passives amies du Board (Arachnoid Horror, « *Friendly units can
be played* » — 363, 740.1.a). La 89 retire un droit ; celle-ci en ajoute, **au même lecteur**.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement (la 89 sera passée : lire ce qu'elle a laissé) ;
`make mechanics-backlog` ; `game:measure` : **Renekton Draft** porte Rengar, Pouncing ×1 et Rengar,
Trophy Hunter ×2, **Renekton Nexus** Trophy Hunter ×1 — mesurer Renekton Draft contre Renekton Nexus,
30 parties, avant/après ; Lux/Garen doit rester identique graine par graine (aucune porteuse).
Arachnoid Horror, Baron Pit et Lee Sin ne sont dans aucune liste.

## Ce qui existe, `fichier:ligne`

- le refus : `Service/GameSetup/ContinuousGrantShape.php:151-183` (`grantOf()`, `abilityGrant()` `:174`
  — seul `GrantKeyword` passe), préfixe `static:` de `PassiveAbility::PREFIX` (`:232`), appelé par
  `RiftboundEffectCompiler::assertStaticAbility()` (`:1657`) → `PassiveAbility::friendlyGrantsIn()` (`:265`) ;
- **la 89 (à lire d'abord)** : `PermissionRestriction {permission, target, condition, sourceOnly}`,
  balayée côté adversaire, un lecteur par droit, vocabulaire `RestrictedPermission`
  (`Game/Layers/RestrictedPermission.php:45-57`, `move` seul avant elle) ;
- `Service/GameSetup/RiftboundPlayableCards.php:516-548` `locationsFor()` — Base (355.2.a), Battlefields
  contrôlés, plus Ambush (355.2.b) ; **aucune branche ne lit un `permissionId`** ;
- `Game/Action/StandardMove.php:161-207` `destinations()` (144.4), `gankingDestinations()` (`:464+`) —
  rien ne lit une permission portée par la DESTINATION ;
- `Game/CardInstance.php:441` `isBuffed(): bool` `#un-booleen` (702.3) — **il n'y a pas de compteur**
  où poser un second buff : la famille (c) est un schéma, pas un lecteur ;
- `.agent/moteur.md` : le Hide (811.1.c) n'a aucun handler — la famille (d) est un droit sur une
  action qui n'existe pas.

## Spécification — trois tranches, un commit chacune

### T1 — le vocabulaire et la lecture (355.2.b)

1. **⚖️ n°1 — le PÉRIMÈTRE** : **option A (recommandée)** — les familles **(a) et (b)** : six cartes
   de `play_to_*` (quatre textes) et Baron Pit ; (c) reste dehors parce que `isBuffed` est un
   booléen et que « *any number* » demande un compteur — un schéma, cadré à part avec Kayle
   (`be_empowered_again`, même forme) ; (d) parce que le Hide n'existe pas ; Mageseeker Warden parce
   que c'est une **restriction** que la grammaire a rangée à l'envers (grammaire, CardAst) ;
   **option B** — les quatre familles : (c) ferait monter un schéma pour deux cartes, (d) écrirait
   un droit sur rien.
2. **⚖️ n°2 — le VOCABULAIRE** : **option A (recommandée)** — un enum `GrantedPermission` miroir de
   `RestrictedPermission`, quatre valeurs (`play_to_occupied_battlefield`,
   `play_to_attacking_battlefield`, `play_to_battlefield_with_enemies`, `move_here_from_anywhere`),
   chacune citant sa règle, et une sorte `PermissionGrant {permission, target, condition, sourceOnly}`
   sur `PassiveAbility`, **relue** par le balayage de `friendlyGrantsIn()` (363, 740.1.a) — jamais un
   `ActiveEffect`, donc aucun schéma ; toute autre valeur de `permissionId` garde son refus **par son
   nom** (`static:permission:{id}`) ; **option B** — élargir `RestrictedPermission` avec un signe :
   un droit retiré et un droit accordé n'ont pas les mêmes lecteurs (la 89 lit « *can't* » sur l'offre
   ENTIÈRE, celle-ci ajoute une Location), et la 054 (« *Can't beats Can* ») a besoin que les deux
   restent distinguables pour être écrite un jour.
3. **La 054 est LUE dès maintenant** : une Location qu'une restriction de la 89 interdit ne redevient
   pas valide par un accord de la 93 — « *Can't beats Can* » (054.1), l'ordre de lecture est
   accord PUIS restriction dans `locationsFor()`, et un test le tient.

### T2 — les trois prédicats de Location (355.2.b) et la destination d'un Move (144.4)

4. **⚖️ n°3 — les CONDITIONS des trois `play_to_*`** : **option A (recommandée)** — trois
   `BoardPredicate` sur une Location, chacun citant sa règle : « *occupied … if an enemy unit is alone
   there* » = 170.11.a et 740.2.a (exactement une unité ennemie, aucune autre unité de son camp) ;
   « *you're attacking* » = un Battlefield où le siège a une unité désignée **attaquante**
   (464.2.c, une Combat en cours — `Battlefield::combatIsStaged()` et les désignations que la 323.2
   pose) ; « *where there are enemy units* » = au moins une unité ennemie, **sans** exiger d'unité
   amie (822.1.d, « *even if you don't have units there* ») ; **option B** — un prédicat unique
   paramétré : trois règles sous un nom, illisible au refus. La 144.4.a.1 (« *2 other players* »)
   n'a aucun occupant en Duel.
5. **Rengar, Trophy Hunter porte AUSSI `[Ambush]`** (822.1.b) : la 822.1.d dit que la passive
   « *expands* » l'Ambush — donc la Location s'ajoute à celles de `$this->ambush->locationsFor()`,
   et la carte reste une **Reaction** (822.1.a) ; le moment n'est pas touché, seule la liste grandit.
   Rengar, Pouncing est `[Reaction]` : « *a battlefield you're attacking* » n'a d'occupant que pendant
   une Combat, donc dans une fenêtre 338.1 — mesurer qu'un siège CPU `first_reaction` l'y joue.
6. **Baron Pit** : `StandardMove::destinations()` gagne une **quatrième** source — une Location dont
   une passive accorde `move_here_from_anywhere` est valide depuis n'importe quelle origine (Base ou
   Battlefield, sans `[Ganking]`), et la 810.1.c.1 reste vraie (rien n'est retiré). C'est une passive
   du **lieu** et non de l'unité : le balayage lit les cartes de Battlefield, ce que
   `RiftboundEffectCompiler::listeners()` fait déjà pour les déclenchées d'un lieu. **Un Battlefield
   token** (485.4 : « *You can't start the game with a token battlefield* ») n'a aucun producteur —
   la lecture est écrite, éprouvée sur un plateau monté à la main, et c'est dit.

### T3 — la mesure

7. Coverage avant/après, somme close des 12 (7 entrantes attendues : Arachnoid Horror, Rengar ×4,
   Baron Pit ; 5 refus suivants nommés — Lee Sin ×2 `static:permission:multiple_buffs`, Bandle Tree
   `static:permission:hide_additional_card_here`, Mageseeker Warden, Kayle ×2 hors « première ») ;
   **Renekton Draft / Renekton Nexus** avant/après ; Lux/Garen identique ; trois tests de plateau, un
   par prédicat, plus un pour la 054.
8. Documentation : ce dossier ; `.agent/moteur.md` (une phrase à côté de `#la-permission-retiree` :
   les droits accordés, relus, et leurs lecteurs) ; `.agent/routing.md` si `gestures.destination`
   sert une Location de plus (aucune clef ne change) ; `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 12, aucun schéma, Renekton Draft/Nexus publié tel quel.

## Hors périmètre — nommé

- **`multiple_buffs`** (Lee Sin, 426.1.b.2) et **`be_empowered_again`** (Kayle, 441.1.c.1) : deux
  droits qui demandent un **compteur** là où le plateau stocke un booléen — un schéma, cadré ensemble ;
- **`hide_additional_card_here`** (Bandle Tree) : le Hide (811.1.c) ;
- **Mageseeker Warden** : `play_units_to_base` est une restriction — grammaire ;
- **Miss Fortune, Spiderling, Guerilla Warfare, Scuttle Crab** : `grant_permission` niché dans un
  `optional`, un `spell_effect` ou une `triggered` — une autre famille de refus, un droit accordé
  par un EFFET et non par une passive, donc une durée, donc un `ActiveEffect` : un schéma ;
- **la 054 entre deux CARTES** (« *Can't beats Can* ») n'est lue qu'au point 3, sur les Locations —
  le reste attend un second couple ;
- tout JS/CSS (`#deplacer-une-unite` : aucune affordance de destination).

---

<a id="mesures"></a>
## Mesures — LIVRÉE le 2026-09-07 (worktree `agent-task-93`, base `561a9318`)

### Couverture des effets — six cartes entrantes, somme close des 12

| | avant | après | écart |
|---|---|---|---|
| jouables avec effet | 60 | **60** | 0 |
| exécutables sans effet | 347 | **353** | **+6** |
| refusées | 773 | **767** | **−6** |

`riftbound:effects:coverage`, corpus de 1 180 artefacts. `unsupported_ability:static:operation:
grant_permission` **disparaît** du backlog (12 cartes « première », 9 seul obstacle), et les douze
se répartissent sans reste :

| ce qu'elles deviennent | cartes | détail |
|---|---|---|
| **entrantes** | **6** | `Arachnoid Horror` (unl-117-219), `Rengar, Pouncing` (sfd-025-221), `Rengar, Trophy Hunter` (unl-120-219, unl-120a-219, ven-179-166), `Baron Pit` (unl-t01) |
| refusées sous un nouveau nom, « première » | 4 | `static:granted_permission:multiple_buffs` (Lee Sin ×2), `:hide_additional_card_here` (Bandle Tree), `:play_units_to_base` (Mageseeker Warden) |
| refusées sous un nouveau nom, PAS « première » | 2 | `static:granted_permission:be_empowered_again` (Kayle ×2, second obstacle `static:amount:binary`) |

**⚠️ Le cadrage annonçait « 7 entrantes » et en énumérait 6** — Arachnoid Horror + Rengar ×4 +
Baron Pit fait six, et six sont entrées. C'est une erreur d'addition du dossier, pas un écart de
livraison.

**Le refus porte un nom DISTINCT de celui d'une restriction** (`static:granted_permission:{id}` au
lieu du `static:permission:{id}` que le cadrage écrivait), et la mesure le justifie : le backlog
porte aujourd'hui **`static:permission:multiple_buffs` (1 carte, le token Buff, une restriction)**
et **`static:granted_permission:multiple_buffs` (2 cartes, Lee Sin, un accord)** — un nom commun
aurait compté deux chantiers sur une ligne.

### Les paires CPU contre CPU (30 parties, graines 1..30, `deck_plan` des deux côtés)

| paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 16-14, 15 239 pas | **16-14, 15 239 pas** — identique graine par graine |
| `Renekton Draft` / `Renekton Nexus` | 19-11, 17 858 pas, 543 cartes jouées, 1 359 résolutions | **20-10, 16 100 pas, 571 cartes jouées, 1 044 résolutions** |

La première est la référence sans porteuse, et elle ne bouge pas d'un pas. La seconde est la paire
que le dossier désigne — `Renekton Draft` porte `Rengar, Pouncing` ×1 et `Rengar, Trophy Hunter`
×2, `Renekton Nexus` `Trophy Hunter` ×1 — et **six graines changent** : les trois Rengar cessent
d'être refusés, donc ils sont joués (+28 cartes) et les parties raccourcissent.

### Ce qui n'a PAS de producteur, et c'est mesuré

`Baron Pit` est un **Battlefield token** (unl-t01) et la 485.4 dit « *You can't start the game with
a token battlefield* » : rien ne crée de Battlefield en cours de partie, donc la quatrième source
de destinations de `StandardMove` n'est atteinte par **aucun** plateau réel. La lecture est écrite
et éprouvée sur un plateau monté à la main (`RiftboundPassiveGrantTest`), et c'est dit là où le
code est (`StandardMove` `#pas-de-producteur`).

### Écarts au cadrage, nommés

1. **le nom du refus** — `static:granted_permission:{id}` et non `static:permission:{id}` (motif
   mesuré ci-dessus) ;
2. **les trois prédicats ne sont pas des `BoardPredicate`** (⚖️ n°3 disait « trois `BoardPredicate`
   sur une Location ») : cette interface répond sur une **source**
   (`isSatisfiedBy($game, $seatIndex, $sourceInstanceId)`), or la question porte ici sur une
   **Location** que personne ne contrôle nécessairement. Ce sont trois méthodes privées de
   `PlayPermissions`, une par règle, ce qui les garde à un seul lecteur ;
3. **la 054.1 est tenue sur le MOVE et non sur `locationsFor()`** : sur les Locations de jeu la
   règle n'a **aucun occupant** — `PassivePermission` (task-89) ne porte aucun droit de *jeu*, ses
   trois valeurs parlant de ciblage et de Move —, donc écrire un filtre pour une interdiction
   qu'aucune carte n'écrit aurait été un chemin que rien n'exerce. Elle est tenue **avec un
   occupant réel** du côté du Move : une unité qu'un effet interdit de bouger (144, task-76)
   n'obtient rien de ce qu'une Location ouvre, et un test le vérifie. L'ordre de lecture est écrit
   des deux côtés (accord PUIS restriction) ;
4. **aucune relecture à la finalisation** pour ces trois droits, là où `[Ambush]` en a une
   (822.3) : aucune règle n'écrit l'équivalent pour la 355.2.b, et l'inventer aurait refusé une
   carte que le règlement laisse passer ;
5. **`Rengar, Pouncing` n'a pas été observé joué dans une fenêtre 355.2.b en partie réelle** — le
   point 5 du cadrage demandait de mesurer qu'un siège `first_reaction` l'y joue, or la paire de
   mesure joue `deck_plan` des deux côtés, dont la politique de fenêtre est `pass_always`. La
   permission est éprouvée en unitaire (464.2.c.1) ; ce qui l'observerait en partie est un
   `--behaviour` nommé, pas une ligne de moteur.

### Aucun schéma

`Boardgame::SCHEMA_VERSION` reste à **1.40**, et c'est la propriété que ⚖️ n°2 (option A) achète :
un droit accordé par une passive se **relit** de l'artefact à chaque question (363), donc rien
n'est stocké et aucun snapshot ne devient illisible. Aucun ADR n'est écrit pour cette task.

### Commandes à rejouer

```bash
set -a; . ./.agentenv; set +a
docker compose exec -T php php bin/console riftbound:effects:coverage
docker compose exec -T php php bin/console app:mechanics:backlog --game=riftbound
make test ARGS=tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveGrantTest.php
make test && make stan && make cs-check
docker compose exec -T php rm -rf var/cache/prod
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=3G bin/console \
    riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=3G bin/console \
    riftbound:game:measure --deck1="Renekton Draft" --deck2="Renekton Nexus" --runs=30
```
