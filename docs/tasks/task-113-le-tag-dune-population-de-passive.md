# Task 113 — le TAG d'une population de passive (363, 740.1.a) : « *Your Mechs have [Shield]* », « *Your Equipment each give [Assault]* »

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
