# Task 43 — les capacités STATIC (363, 477, 479) : le plus gros motif de refus du corpus

**Cadrée le 2026-08-26, quatrième task du troisième plan.** `unsupported_ability: static` refuse
**146 cartes** — 284 capacités sur 251 cartes en portent une. Moteur **et grammaire** : la première
tranche est un correctif de pipeline que la task-27 a tarifé et laissé en l'état (le « *here* »
perdu), sans lequel une capacité continue appliquerait **plus** que sa carte. **Quatre tranches**,
zéro schéma attendu (une capacité continue se **dérive**, elle ne se stocke pas — la doctrine du
Might Bonus, `.agent/moteur.md#might-bonus`), zéro CSS, zéro JS.

## Le fait

```
363.       Passive Abilities … (363.x : apply as long as the source is on the board and the
           ability is active — l'agent cite les sous-règles exactes)
477.       Layers (477.1 Trait, 477.2 Ability, 477.3 Arithmetic).
478-479.   Dependency — an effect that depends on another applies after it.
480.       Timestamps.
476.       [le point fixe] — LayersResolver `#point-fixe`.
```

Le `LayersResolver` applique aujourd'hui **quatre sources** — l'imprimé, les mots-clefs de Might
(807/814), les `ActiveEffect` à durée (477.3, 1.16), le Buff (703), le Might Bonus d'un attaché
(137) — et **aucune n'est une capacité continue**. La 479 en fait pourtant l'exemple de la
dépendance, et `.agent/moteur.md` l'écrit sous 315.2.a.1 : « *un effet continu attend une passive
exécutable* ».

## Mesure d'entrée (2026-08-26, `main`) — les 284 capacités `static`, par forme

| Forme | capacités | Ce qu'elle dit | Tranche |
|---|---|---|---|
| `modifier: increase might, self, permanent` | **38** | « *I have +X [M]* » (avec ou sans `condition` sur la capacité — l'agent scinde) | 2 |
| `modifier: increase might, each friendly, permanent` | **17** | « *Other friendly units have +1 [M] **here*** » — **5 ont perdu leur `here`** (`Darius, Executioner` ×4, `Garen, Commander`, `#trailing-clause-tarife`) | 1 puis 2 |
| `modifier: grant_keyword, each friendly` | 20 | « *Friendly units have [Assault]* » | 3 |
| `modifier: grant_keyword, self` | 8 | « *I have [Tank] while…* » | 3 |
| `cost_modifier` | 27 | « *spells you play cost 1 less* » (356.4.a, `Eager Apprentice`) | hors périmètre (356.4, task-42 l'a nommé) |
| `restrict_permission` self / each | 23 + 7 | « *I can't be chosen* », « *enemy units can't move here* » | hors périmètre, nommé |
| `grant_permission` self / each | 12 + 3 | « *I may move to…* » | hors périmètre, nommé |
| `sequence` | 27 | plusieurs des formes ci-dessus — l'agent aplatit et compte | selon le contenu |
| `triggered` rangé en static | 18 | un artefact qui range un déclenchement sous `static` (grammaire) | à nommer |
| `replacement` / `would_instead` | 7 + 7 | la 158 | hors périmètre |
| `trigger_amplifier` / `trigger_suppressor` | 5 + 2 | `Red Brambleback` | hors périmètre |
| le reste (`optional`, `conditional`, `activated`, `bonus_damage_modifier`…) | ~30 | — | nommé |

**Les conditions** portées par la capacité (`condition` sur le nœud `static`) : l'agent compte les
formes — `is_at_battlefield`, `resource_spent … this_turn`, `is_empowered` (task-41), `alone`
(740.2.a, déjà un `BoardPredicate`), et ce qu'il ne sait pas nommer.

## Références

- `Game/Layers/LayersResolver.php` (`#buff`, `#ability`, `#point-fixe`, `#snapshotting`),
  `Game/Layers/ActiveEffect.php` `#coherence`, `Boardgame::attachedTo()` (la seule source qui lit
  le plateau — la nouvelle en sera la seconde), `Game/Predicate/BoardPredicate` et `Alone` (task-35 :
  une condition de plateau évaluée à un rang), `RiftboundPrintedMight`, `UnitMight`.
- `Ast/…/TargetPhraseParser` et `ModifierGrantParser::trailingClause` (le site qui tarife le
  « *here* » : 13 cartes / 10 idiomes), `docs/CARDAST.md` (la discipline : les trois rapports, la
  mesure du corpus entier, `report-gaps` qui doit **descendre**), `docs/tasks/task-27-…`.
- `.agent/moteur.md#might-bonus` (le régime « source recalculée, jamais un effet posé »),
  `#trailing-clause-tarife`, `#le-here-des-poros`, `RiftboundMightModifierFidelityTest`.
- 363, 477.3, 478-480, 141.1.a.1 (« *here* » = la Location), 740.2.a.

## Spécification — quatre tranches

### Tranche 1 — GRAMMAIRE : le « *here* » d'un grant continu (task-27, dette tarifée) — **LIVRÉE (2026-08-29)**

1. `« Other friendly units have +1 [M] here »` produit un `modifier` dont le `target.zone` porte
   la Location de la source (`location_of_binding`, l'idiome d'`Heroic Charge` et d'`En Garde`)
   au lieu de `zone: null`. Les cinq cartes nommées, plus les deux `Lonely Poro`
   (`#le-here-des-poros`) si c'est le même site — l'agent mesure le corpus entier.
2. `report-gaps` : le site `ModifierGrantParser::trailingClause` **descend** (13 → N), aucun site
   supprimé ; `report-unresolved` / `report-unparsed` à zéro sur le Rules Text ; `deck-remeasure`
   et la baseline suivie : un diff est un résultat à expliquer (le profileur lit `zone`).
3. Aucun moteur ne bouge : `effects:coverage` **identique**, et c'est l'assertion.

#### Ce qui a été livré

| | avant | après |
|---|---|---|
| `ModifierGrantParser::trailingClause` | **13** cartes / 13 occ. | **8** cartes / 8 occ. |
| les trois autres sites de `report-gaps` | 94 / 6 / 1 | **94 / 6 / 1**, tête pour tête |
| `report-unresolved` | 6, **toutes** `section: effect_text` | **6**, les mêmes |
| `report-unparsed` | 0 | **0** |
| artefacts qui diffèrent | — | **5 sur 1 180**, une ligne chacun, purement additive |
| `riftbound:effects:coverage` | 19 / 123 / 1 038 | **19 / 123 / 1 038**, `--format=json` **identique au byte** |
| `deck-remeasure` | — | **429 valeurs / 0 écart** |
| `make test` | 2 173 | **2 174** (41 023 assertions) |

**LES CINQ CARTES SONT EXACTEMENT LES CINQ NOMMÉES**, et ce n'est pas une liste reprise du dossier
de la task-27 : c'est une **sonde jetable** qui l'a mesurée. Le journal de run agrège ses échantillons
par site et les plafonne à cinq ; le temps d'un run, `AstDiscardJournal::record()` a préfixé chaque
phrase de son `cardId` et relevé le plafond, ce qui donne les treize queues **une par une** —
`ogn-243-298`, `ogn-243a-298`, `sfd-236-221`, `sfd-236-star-221` (les quatre `Darius, Executioner`)
et `ogs-013-024` (`Garen, Commander`) portent « *here* », les huit autres portent huit idiomes qui
n'ont rien à voir. La sonde a été **retirée** ; c'est le motif du rôle niché de la task-37 et de la
famille des coûts additionnels de la task-42 tranche 3, pour la troisième fois.

<a id="t43-1-la-forme-nest-pas-celle-du-cadrage"></a>
#### ⚠️ ÉCART AU CADRAGE — la forme est `is_at_my_battlefield`, pas un `zone`

Le point 1 ci-dessus annonce `target.zone` portant un `location_of_binding`. **Ce n'est pas ce qui a
été écrit, et l'écart est mesuré plutôt que choisi.**

`location_of_binding` dit « *là où **cet objet-là** se trouve* » : c'est une `reference` vers un
**binding**, et c'est pour ça qu'elle sert `Heroic Charge` (« *at its location* ») et `En Garde`
(« *there* ») — les deux désignent un objet que la phrase a déjà nommé. Ici « here » ne désigne
aucun objet de la phrase : il désigne la **source de la capacité**, qu'une `static` ne nomme nulle
part et qui n'a donc aucun binding. Le lui en frapper un aurait été une seconde façon d'écrire « là
où je suis ».

Le schéma en a déjà une, et son propre `$comment` en est la définition mot pour mot :
`is_at_my_battlefield` — « *checks whether the object shares the SAME battlefield location as the
ability's own source* ». Trois choses la retiennent, toutes vérifiables :

- **`TargetPhraseParser` la produit déjà** pour tout « here » **postnominal** (« *an enemy unit
  here* »), et le corpus la porte sur **102** artefacts. Un second idiome pour le même mot aurait
  été deux vérités à tenir d'accord ;
- **le moteur la lit** depuis la task-40 tranche 3 (`.agent/moteur.md#ici-lit-une-location`), où la
  141.1.a.1 lui fait lire une **Location** — Battlefield **ou Base** — plutôt que le seul
  battlefield que son nom dit. La forme écrite est donc celle qu'un lecteur existe pour honorer ;
- **elle est dans l'enum depuis les huit cartes « *at my battlefield* »**, donc **zéro schéma ne
  monte** — `AstAssembler::SCHEMA_VERSION` et `CardAst.schema.json` restent à **2.152**, ensemble.

**Ce qui restait réellement ouvert n'était pas la forme mais la POSITION du mot.** « *units **here**
have +1 [M]* » est lu depuis toujours ; « *units have +1 [M] **here*** » tombe **après** la cible
déjà consommée, donc dans la queue du grant, là où `tryParseArithmetic` n'a aucun concept de queue.
Le correctif est un **pont** entre les deux parseurs, et il n'invente rien.

**Le dossier de la task-27 se trompait donc d'un cran, et c'est noté** : il écrivait que « *corriger
le « here » de cinq cartes est un chantier de ciblage (`TargetPhraseParser`) et non de grant* ».
C'est l'inverse — ce parseur avait fini son travail quand le mot arrive.

<a id="t43-1-les-poros-ne-sont-pas-le-meme-site"></a>
#### ⚠️ LES DEUX `Lonely Poro` NE SONT PAS LE MÊME SITE — mesuré, et non touchés

Le point 1 demandait de trancher. **Non**, et de deux façons : leur « here » vit dans un **rappel**
entre parenthèses (« *(I'm alone if there are no other friendly units here.)* ») et non dans une
instruction, et ce qu'il qualifie est une condition d'**existence** — le prédicat `alone` de la
740.2.a — et non la cible d'un grant arithmétique. Aucun Poro ne figure parmi les treize cartes de
`ModifierGrantParser::trailingClause`.

**Et cette perte-là n'est même pas TARIFÉE**, ce qui est le renseignement : le site qui la porterait
(`InEffectConditionParser::existenceQualifier`) nomme six cartes et aucune n'est un Poro. Ce qu'il
faudra poser en premier le jour où on la reprend est donc un **site**, avant une ligne de correctif.

#### Ce que la tranche NE fait pas bouger, et pourquoi c'est exact

**`effects:coverage` est identique au byte, et c'est l'assertion du point 3 — mesurée, pas déduite.**
La commande a été rejouée **sur les artefacts d'avant** puis sur ceux d'après (le dossier échangé,
la couverture relue, l'état restauré), et les deux payloads JSON sont identiques. C'est exact plutôt
qu'étonnant : les cinq cartes sont refusées sous `unsupported_ability: static`, donc le compilateur
ne lit jamais ce qu'elles portent. **Une grammaire plus juste ne fait pas jouer une carte de plus —
elle cesse de promettre au moteur quelque chose que la carte ne dit pas**, et c'est la tranche 2 qui
lira ce que celle-ci vient de rendre lisible.

**La ligne de base suivie ne bouge que d'un `generatedAt`** : `app:deck:baseline` a été rejouée et
comparée au fichier suivi — chaque quantile au chiffre près, seul l'horodatage diffère. `Le profileur
lit zone` disait le point 2 ; ce qui a été écrit n'est pas un `zone` mais une `namedCondition`, et
`deck-remeasure` le confirme à **0 écart sur 429 valeurs**.

**⚠️ ET LES PLAYBOOKS ANNONCENT « 26 écrit(s) » QUI NE SONT PAS LES MIENS.**
`riftbound:playbook:derive --dry-run` rend `26 écrit(s), 0 inchangé(s)` — donc 26 fichiers suivis
bougeraient. Le contrôle a été fait dans les deux sens plutôt que supposé : la même commande rend
**exactement le même compte sur les artefacts d'AVANT**, et `--candidates --dry-run` rend **171
lignes identiques** de part et d'autre. Le même passage sur `main` rend lui aussi `26 écrit(s)`.
C'est donc un état **antérieur** du dépôt, sans rapport avec cette tranche, et il n'est **pas
corrigé ici** : re-dériver 26 plans pour une raison étrangère à la task est exactement ce que
`.agent/plan-de-deck.md` refuse.

#### Le test, et il rougit sans le correctif

`RiftboundMightModifierFidelityTest` gagne un cinquième cas — le fichier qui tient déjà les
modificateurs de Might dont le texte imprimé porte ce que l'artefact ne porte pas, et où `En Garde`
figure déjà comme la carte qui en est **sortie**.

**Les deux bouts sont affirmés séparément**, et c'est ce qui rend le garde utile : la population est
dérivée du **texte** (le motif `/:rb_might:\s*here\b/i`, qui rend exactement cinq cartes là où
« here » nu en remonte **67**), et la valeur est lue dans l'**artefact** de chacune. Une extension
qui ajoute une sixième carte fait rougir la première moitié ; une grammaire qui reperd le mot fait
rougir la seconde. Vérifié dans les deux sens : sur les artefacts d'avant, le test échoue sur
`ogn-243-298` avec son propre message (« *le bonus redevient GLOBAL* »).

#### Mesuré

`make test` 2 173 → **2 174** (41 023 assertions), `test-suites-check` 2 174 = 1356 + **218** + 499
+ 101 (la suite `cardast` passe de 217 à 218, là où le test vit) ; `make stan` **[OK] No errors**,
`phpstan-baseline.neon` **inchangée** ; `make cs` **0 fichier sur 754** ; `make rules-check` vert
aux **cinq** gardes après régénération de `docs/rules-citations.md` (le recensement bouge parce que
deux citations neuves entrent — une dans `src/`, une dans `tests/` — et c'est le garde qui l'a dit
avant qu'on y pense).

**⚠️ `make test` rend « OK, but there were issues! »** — 3 notices PHPUnit, toutes **antérieures** et
déjà nommées par les tranches 1 et 2 de la task-42.

**`db-e2e`, `js-check`, `js-test` et `js-e2e` ne sont PAS rejoués, et c'est une prédiction assumée** :
aucune ligne de JS, de CSS, de gabarit ni de projection ne bouge, et rien de ce qui est **servi** au
navigateur ne change — les cinq cartes ne sont pas jouables et leur artefact n'atteint aucun payload.
La seule chose qui a bougé est un champ d'artefact que le compilateur refuse de lire.

#### Écarté nommément

Les **huit** cartes qui restent au site, chacune sous son idiome — le `instead` d'une seconde
statique (`Combat Experience`), le `while` d'une condition (`Crimson Pigeons`), le `for each` d'une
échelle (`Friendship`), le « *and can't be dealt damage…* » et le « *and [Deflect 2]* » des trois
artefacts incomplets que `.agent/moteur.md#trois-artefacts-incomplets` nomme depuis la task-41, le
`while … with exactly one other unit` de `Hand Hammer` et le rappel de `Gemhand Hunter`. Aucune n'est
un « here », donc aucune n'appartient à cette tranche ; deux d'entre elles sont déjà tenues par les
listes de ce même fichier de test. Et les deux `Lonely Poro`, ci-dessus.

### Tranche 2 — la source ARITHMETIC continue (477.3, 363)

1. **`LayersResolver` gagne une cinquième source** : les capacités `static` à `modifier:
   increase/decrease might` des objets **sur le Board**, lues à chaque calcul (le régime du Might
   Bonus : jamais posées, jamais retirées — 363 : elles s'appliquent tant que la source est là).
   Portée : `self` (38), `each friendly` **avec** Location (17 après la tranche 1 : « *here* » = la
   Location de la source, 141.1.a.1), `each friendly` sans Location (global, vrai de la carte).
2. **La condition sur la capacité** : `null` d'abord ; puis les prédicats de plateau que la task-35
   a écrits (`alone`) et `is_at_battlefield` (⚖️ n°1) — chaque forme acceptée est nommée, le reste
   refusé par son nom, sous `static:condition:*`.
3. **La 479 (dépendance)** : une passive « *+1 for each unit here* » dépend du compte, donc de ce
   que d'autres passives changent — **hors périmètre**, montant constant seulement (`#snapshotting`
   nomme déjà ce que le résolveur ne fait pas).
4. **`became_mighty`** : une passive qui pousse une unité à 5 crie déjà au Cleanup (task-25, le
   détecteur de transition) — un test le tient.
5. **Le compilateur** : une carte dont le seul `static` est de cette forme devient exécutable ; ce
   qui entre est nommé, et **une remesure par deck porteur** (`Garen, Commander` est dans un deck
   de la paire de référence ? l'agent mesure : si oui, Lux/Garen **bouge** et c'est le résultat).

### Tranche 3 — la couche ABILITY continue (477.2)

1. `grant_keyword` sur `self` (8) et `each friendly` (20), lus comme la tranche 2 pour la Might :
   `[Assault]`/`[Shield]` (sommés, 807.2), `[Ganking]` (redondant, 810.2), `[Tank]` refusé par son
   nom (`MightKeyword` `#tank`), `[Deflect]` accordé (task-42 le lit) — le type `GrantableKeyword`
   décide, comme la 1.20.
2. Le point fixe de la 476 avec une source continue : un test qui **borne**.

### Tranche 4 — la mesure et le corpus

1. `effects:coverage` : `static` 146 → N, chaque famille restante nommée avec son travail
   (`restrict_permission`, `grant_permission`, `cost_modifier`, `replacement`…).
2. `RiftboundPlayableCardsTest` : les deux listes de corpus **bougent** (des unités à passive
   entrent), écart nommé.
3. La projection sert déjà la Might **courante** partout : rien à écrire, un test le constate sur
   une unité sous passive amie (Base et garnison).

## Décisions ⚖️ — TRANCHÉS

**TRANCHÉS le 2026-08-26 (Raulnet) : n°1 = A (`null`, `alone`, `ChampionZoneIsEmpty`, `is_at_battlefield` — tout autre refusé par son nom), n°2 = A (la grammaire du « here » est un PRÉREQUIS de cette task).**

Le texte des options est gardé pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — les conditions qu'une passive peut porter (tranche 2).** **A (recommandée)** — `null`,
puis **les seuls prédicats de plateau déjà écrits** (`alone`, `ChampionZoneIsEmpty`) plus
`is_at_battlefield` (141.1.a.1, une lecture de zone, aucune opinion) ; tout autre refusé par son
nom. **B** — aucune condition à cette task : moins de cartes, plus simple, et la même liste à
rouvrir la task suivante. **C** — un évaluateur général de `condition` : la seconde famille de
prédicats que la task-35 a refusée nommément.

**⚖️ n°2 — la tranche 1 (grammaire) est-elle un prérequis ou une task à part ?** **A
(recommandée)** — prérequis dans cette task, parce que sans elle la tranche 2 appliquerait **plus**
que cinq cartes (un bonus global au lieu d'un bonus local), le sens **non sûr** que `#en-garde-incomplet`
avait déjà distingué. **B** — refuser ces cinq cartes par leur nom dans le compilateur (« zone
absente sur un `each` ») et livrer la grammaire à part : un refus par nom dans le compilateur, ce
que ce dépôt refuse partout.

## Mesure de fin

`report-gaps` : le site `trailingClause` **descend** ; `unsupported_ability: static` 146 → N, chaque
reste nommé ; les colonnes de `effects:coverage` par tranche ; `make test` +N, stan, cs, suites,
`deck-remeasure` et baseline (un diff expliqué) ; `db-e2e` sept plateaux (une Might servie peut
changer sur `equipement-offert` — un checkpoint qui rougit se dit) ; Lux/Garen : **attendu que ça
bouge** si `Garen Proving Grounds` porte `Garen, Commander` — mesuré avant/après ; `js-e2e`.

## Hors périmètre — nommé

`restrict_permission` (30 : « *can't be chosen* », « *can't move* » — une garde d'offre ET une garde
de cible, task à part), `grant_permission` (15), `cost_modifier` (27, la 356.4 depuis un autre
objet), `replacement` / `would_instead` (14, la 158), les amplificateurs de déclenchement (7), les
montants dérivés (« *for each* », 479), le snapshotting (477.3.b), la couche Trait (477.1), les
18 `triggered` rangés en `static` (un défaut d'artefact à tarifer, pas à contourner).
