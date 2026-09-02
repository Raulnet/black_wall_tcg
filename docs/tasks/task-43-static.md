# Task 43 — les capacités STATIC (363, 477, 479) : le plus gros motif de refus du corpus

**Cadrée le 2026-08-26, quatrième task du troisième plan.** `unsupported_ability: static` refuse
**146 cartes** — 284 capacités sur 251 cartes en portent une. Moteur **et grammaire** : la première
tranche est un correctif de pipeline que la task-27 a tarifé et laissé en l'état (le « *here* »
perdu), sans lequel une capacité continue appliquerait **plus** que sa carte. **Quatre tranches**,
zéro schéma attendu (une capacité continue se **dérive**, elle ne se stocke pas — la doctrine du
Might Bonus, `.agent/mesures.md#might-bonus`), zéro CSS, zéro JS.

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
- `.agent/mesures.md#might-bonus` (le régime « source recalculée, jamais un effet posé »),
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
- **le moteur la lit** depuis la task-40 tranche 3 (`.agent/mesures.md#ici-lit-une-location`), où la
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
artefacts incomplets que `.agent/mesures.md#trois-artefacts-incomplets` nomme depuis la task-41, le
`while … with exactly one other unit` de `Hand Hammer` et le rappel de `Gemhand Hunter`. Aucune n'est
un « here », donc aucune n'appartient à cette tranche ; deux d'entre elles sont déjà tenues par les
listes de ce même fichier de test. Et les deux `Lonely Poro`, ci-dessus.

### Tranche 2 — la source ARITHMETIC continue (477.3, 363) — **LIVRÉE (2026-08-30)**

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

#### Ce qui a été livré

La **SIXIÈME source** du résolveur (`LayersResolver` `#six-sources`) et la première dont la cause
vive sur une **autre carte** : les cinq précédentes se lisent sur l'objet dont on demande la Might,
ou sur ce qui lui est attaché ; celle-ci demande de balayer le Board du contrôleur
(`#chaque-ami`). C'est la seconde source à avoir besoin du plateau après le Might Bonus, et la
task-41 tranche 3 l'annonçait mot pour mot.

**ZÉRO SCHÉMA NE MONTE**, et c'est ce que la task promettait pour toutes les passives :
`Boardgame::SCHEMA_VERSION` reste à **1.26**. Un accord continu se **relit** à chaque calcul, jamais
posé — le ⚖️ n°1 de la task-30 (`ContinuousGrant` `#derive-jamais-stocke`) pour la seconde fois, et
c'est ce qu'un scénario rejouable vérifie sur une partie déroulée plutôt que sur un test unitaire.

Quatre pièces, et une seule est neuve dans son principe :

| Où | Ce qu'elle fait |
|---|---|
| `PassiveAbility` | lit le nœud **une fois pour deux consommateurs**, le motif d'`EmpoweredAbility` (`#un-seul-lecteur`) |
| `ContinuousGrantShape` | ce que les **deux** familles de passives partagent — extrait d'`EmpoweredAbility`, sans qu'un seul refus change de nom |
| `FriendlyGrant` | un `ContinuousGrant` **plus trois prédicats de plateau**, et jamais un filtre recopié |
| `Boardgame::locationOf()` | la Location d'un objet (141.1.a.1), la grammaire de `RiftboundCardLocator::at()` et pas une seconde |

**Le préfixe de refus est un ARGUMENT et non un littéral** (`ContinuousGrantShape` `#le-prefixe`) :
les six lignes `static:empowered:*` de la task-41 sont rendues **au caractère près** par le lecteur
partagé, ce que le diff `--format=json` confirme plutôt que la lecture.

#### ⚠️ ÉCART AU CADRAGE — la portée `self` n'est PAS ouverte, et le motif est mesuré

Le point 1 annonçait « *portée : `self` (38), `each friendly` …* ». **La portée `self` est refusée en
entier**, sous `static:target:self`, et trois mesures le fondent (`PassiveAbility`
`#pas-la-portee-self`) :

- le corpus porte **35** passives de portée `self` et non 38, dont **15** à condition nulle ;
- **quatorze des quinze portent un montant DÉRIVÉ** (`stat_ref`, `count`, `binary`) : la 478-479 les
  refuserait de toute façon, donc ouvrir la portée ne les ferait pas entrer ;
- **la quinzième est `Crimson Pigeons`** (unl-154-219), dont l'artefact a **perdu son « *while I'm
  attacking with another unit* »** au site que la tranche 1 tarife. L'appliquer donnerait +2 en
  permanence — **PLUS** que la carte, le sens **non sûr** que la tranche 1 existait précisément pour
  éviter. Et son artefact réparé serait refusé quand même, par sa condition.

`RiftboundPassiveAbilityTest` `#crimson-pigeons` tient le refus **daté** : il affirme les deux
moitiés ensemble — la condition est bien nulle dans l'artefact, et la lecture refuse quand même —,
donc il rougit le jour où la grammaire rend le `while`.

#### ⚠️ LES TROIS PRÉDICATS DU ⚖️ n°1 N'ONT AUCUN OCCUPANT — mesuré avant d'écrire une ligne

Le ⚖️ n°1 (option A) autorisait `null`, `alone` (740.2.a), `ChampionZoneIsEmpty` (108.3) et
`is_at_battlefield` (141.1.a.1). Sur les **57** capacités `static` du corpus qui portent un
modificateur arithmétique de Might hors Empowered, **aucune** ne porte l'un des trois : les vingt
conditions non nulles sont des `comparison` (8), des `existence` (3), des `logical` (3), un
`ordinal_occurrence` (2) et cinq conditions nommées dont **aucune** n'est `alone`.

Ils ne sont donc **pas écrits** — c'est ce que la task-04 a payé une fois en écrivant puis retirant
une machinerie sans entrée. `UnitIsAlone` ajoute une seconde raison, structurelle : il demande
`UnitMight::of()`, donc l'évaluer depuis une passive ferait qu'un calcul de Might demande une Might,
une fois par unité et par Cleanup.

L'option A **est** appliquée : `null` est servi, et les vingt autres se lisent une par une dans le
rapport (`static:condition:*`, cinq lignes nommées plus les sortes).

#### ⚠️ UNE COLLISION D'IDENTIFIANTS EST TOMBÉE AVEC — trouvée par la MESURE, et plus vieille que la task

`{jeu}:game:measure` sur la paire de référence s'est arrêté sur « *"base" is not a valid Destination
for this Standard Move* ». Le motif n'est ni la passive ni le résolveur : **deux Game Objects
portaient un même identifiant** (`RiftboundGameSetup` `#un-seul-compteur`).

```
119. Each physical copy of a card is a separate Game Object.
```

Le compteur de copies repartait de **zéro à chaque section** de la liste, donc une carte rangée à la
fois en Champion Zone et au Main Deck recevait deux fois `p{siège}:{carte}:0`. Le corpus en compte
**ONZE listes sur 36** (`Garen, Commander`, `Lux, Crownguard`, `Fiora, Peerless`, `Annie, Fiery`…),
et le défaut est aussi vieux que la méthode.

**Il était INATTEIGNABLE, et c'est ce qui l'a caché** : un Chosen Champion ne quitte sa zone que s'il
est **jouable** (419.1.a), et aucune des onze cartes ne compilait. Cette tranche en rend une
exécutable, et la collision est devenue une partie qui **plante** — `findCard()` rendait un
exemplaire quand le Move demandait l'autre, donc un Standard Move offert puis refusé (144.4).

**Le correctif est un compteur par `(siège, carte)` pour toute la mise en place**, et il est choisi
pour ce qu'il **préserve** : une carte qu'une seule section porte garde ses identifiants au caractère
près, donc 25 listes sur 36 ne bougent pas. Seul l'exemplaire de Main Deck d'une carte déjà placée
décale d'un — le Champion garde `:0`, la 111/112 le plaçant avant la 114.

**ET IL NE DÉPLACE AUCUNE PARTIE, mesuré et non supposé** : appliqué **SEUL** sur `main`, il rend
17 / 50 / 31,4 / σ8,7, 18-12, 13 856 pas et la **même suite graine par graine** que la mesure
d'avant. L'attribution est donc propre — tout ce que la remesure ci-dessous montre vient de
`Garen, Commander`, et rien du correctif.

C'est le motif de `.agent/mesures.md#un-invariant-est-tombe-avec` (task-42, tranche 2) pour la seconde
fois : un invariant du moteur trouvé par une **mesure** et jamais par une lecture.

#### Mesuré

`riftbound:effects:coverage` **19 / 123 / 1 038 → 19 / 124 / 1 037**, déclencheurs neutralisés **6**
inchangés. Le `--format=json` est **identique partout ailleurs** que dans les détails
d'`unsupported_ability` : `effects`, `playable`, `inert`, `inertCards` et les huit autres familles
de refus au byte.

`unsupported_ability: static` comptait **167 cartes** sous un seul mot et en compte **ZÉRO**,
remplacé par **42** lignes nommées dont la somme est **166** — plus **une** entrante. La somme se
referme au chiffre près.

| Ligne | cartes | Ligne | cartes |
|---|---|---|---|
| `static:cost_modifier` | 26 | `static:condition:existence` | 3 |
| `static:operation:grant_keyword` | 21 | `static:condition:logical` | 3 |
| `static:operation:restrict_permission` | 18 | `static:condition:named:is_at_battlefield` | 3 |
| `static:condition:comparison` | 8 | `static:cost_gated` | 3 |
| `static:operation:grant_permission` | 8 | `static:target:each:any` | 3 |
| `static:triggered` | 8 | huit lignes de **2** | 16 |
| `static:optional` | 7 | onze lignes de **1** | 11 |
| `static:trigger_amplifier` | 5 | | |
| `static:would_instead` | 5 | | |
| `static:action` | 4 | | |
| `static:conditional` | 4 | | |

**L'entrante est `Garen, Commander`** (ogs-013-024, « *Other friendly units have +1 [M] here* »), et
elle entre dans la **seconde** colonne : une passive n'exécute rien, elle modifie une
caractéristique — le mouvement d'`[Assault X]` à la task-23 tranche 1. **Aucune carte ne sort.**

**Les deux listes de corpus ne bougent PAS — 70 / 77**, l'écart restant à **7** pour la onzième
fois. C'est exact et non étonnant : `Garen, Commander` coûte **6 Energy + 1 Power Order**, que les
runes **Mind** du balayage ne produisent pas (164.2.b) — le motif du paiement pour la douzième fois.

**Les 18 `triggered` rangés sous un `static` sont NOMMÉS et non contournés** — `static:triggered`
compte 8 cartes —, et c'est l'**ordre** des contrôles qui le permet : la sorte du nœud passe avant
la condition, parce que ces déclenchements portent **tous** un `has_played_card_this_turn` et
seraient sinon tombés dans une ligne qui parle d'autre chose (`PassiveAbility` `#lordre-des-refus`).

**136.2.b — `friendlyGrants()` ne lit que `abilities`, et ce silence ne coûte RIEN** : les **trois**
passives de Might que le corpus écrit en section 136 sont **toutes** de portée `self`, donc refusées
de toute façon. Un test daté le tient (`#la-136-ne-coute-rien`) et rougira le jour où le corpus
écrira une passive amie sous un Effect Text.

`make test` 2 174 → **2 210** (41 132 assertions), `test-suites-check` 2 210 = **1392** + 218 + 499
+ 101 ; `make stan` **[OK] No errors**, `phpstan-baseline.neon` **inchangée** ; `make cs` **0 fichier
sur 758** ; `make rules-check` vert aux **cinq** gardes après régénération (17 527 → **17 762**
citations, 1 165 → **1 169** règles, **94** numéros inexistants — INCHANGÉ) ;
`deck-remeasure --fail-on-drift` **429 valeurs / 0 écart** ; `make js-check` vert et `make js-test`
**234** (inchangé — aucune ligne de JS ne bouge).

**`make db-e2e` remonte les HUIT plateaux**, et **deux** ont bougé : `cible-attendue` 123 → **131**
pas et `move-et-showdown` 117 → **125**. Les deux sont la graine 26001 sur `Lux` / `Garen`, donc les
deux jouent la carte entrante — un checkpoint a rougi et il a été **re-dérivé** plutôt que
contourné : la liste de candidates de la 355.8 porte désormais `Garen, Commander` en tête et
`Vanguard Sergeant` n'y est plus. C'est ce qu'un checkpoint existe pour dire.

**⚠️ `make test` rend « OK, but there were issues! »** — 3 notices PHPUnit, toutes **antérieures** et
déjà nommées par les tranches 1 et 2 de la task-42.

**`make js-e2e` n'est PAS rejoué, et c'est une prédiction assumée** : aucune ligne de JS, de CSS, de
gabarit ni de projection ne bouge. Les huit plateaux se montent et leurs checkpoints passent, ce qui
est la moitié que `db-e2e` sait dire ; ce qu'un navigateur ajouterait est un rendu qu'aucun composant
ne fait bouger.

#### Les deux remesures CPU vs CPU

La paire de référence **BOUGE**, et c'est le résultat : `Garen Proving Grounds` porte
`Garen, Commander` en Chosen Champion **et** au Main Deck.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| avant | 17 / 50 / **31,4** / σ8,7 | **18 / 12** | 464 | 2 165 | 27 | 289 | 13 856 |
| après | 17 / 50 / **27,1** / σ7,8 | **16 / 14** | 448 | 2 173 | **36** | 269 | 12 648 |

`draw` 139 → **129**, `deal_damage` 96 → **92**, `kill` 54 → **48**.

**La SECONDE paire est choisie sur ce que le deck JOUE**, la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` — sauf qu'ici il n'y a **rien à choisir** :
`Garen, Commander` est dans **une seule** des 36 listes, et c'est celle de la paire de référence. La
seconde paire change donc d'**adversaire** plutôt que de porteur, pour montrer que le mouvement
n'est pas une propriété de `Lux`.

| `Garen Proving Grounds` / `Zed Champion Deck` | demi-tours | victoires | cartes | taps | choix 422.1.a | résolutions | pas |
|---|---|---|---|---|---|---|---|
| avant | 17 / 37 / **22,8** / σ5,5 | **29 / 1** | 207 | 682 | 45 | 58 | 8 597 |
| après | 17 / 22 / **19,5** / σ1,8 | **30 / 0** | 218 | 847 | 27 | 34 | 7 628 |

**L'écart-type s'effondre — σ5,5 → σ1,8 — et c'est la lecture la plus intéressante des deux** : les
parties longues disparaissent. Un camp dont la garnison vaut un point de Might de plus prend un
Battlefield plus tôt et le garde, donc les parties qui s'éternisaient cessent de le faire.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-deux remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est **une carte de plus que le corpus laisse jouer**,
et la Might qu'elle donne aux autres — jamais une stratégie.

#### Écarté nommément

La portée **`self`** (35 capacités, `#crimson-pigeons`) ; la couche **Ability** d'une passive amie
(`static:operation:grant_keyword`, 21 cartes — la tranche 3, et le refus est écrit **pour** elle) ;
les **trois prédicats du ⚖️ n°1**, sans occupant ; les **montants dérivés** (478-479, 5 cartes) ; la
**section 136** (3 passives, toutes `self`) ; et les 39 autres lignes du tableau, chacune sous son
nom.

### Tranche 3 — la couche ABILITY continue (477.2) — **LIVRÉE (2026-08-30)**

1. `grant_keyword` sur `self` (8) et `each friendly` (20), lus comme la tranche 2 pour la Might :
   `[Assault]`/`[Shield]` (sommés, 807.2), `[Ganking]` (redondant, 810.2), `[Tank]` refusé par son
   nom (`MightKeyword` `#tank`), `[Deflect]` accordé (task-42 le lit) — le type `GrantableKeyword`
   décide, comme la 1.20.
2. Le point fixe de la 476 avec une source continue : un test qui **borne**.

#### Ce qui a été livré

Un `assertIsArithmetic()` refusait ici **tout** pas dont l'opération était `grant_keyword`, avant
même de regarder sa cible — c'est ce qui empêchait `Captain Farron` (ogn-015-298, « *Other friendly
units have [Assault] here* ») d'entrer **par accident** tant que `ContinuousGrantShape` ne savait
lire que la couche Arithmetic pour la 828. Depuis que la tranche 2 lit les DEUX couches pour les
deux familles (`PassiveAbility` `#deux-familles-un-lecteur`), ce garde ne protégeait plus rien
qu'un refus de **forme** : la méthode gagne un ordre d'arguments et perd une ligne — `self::
targetOf($step, ContinuousGrantShape::grantOf($step, self::PREFIX))`, la cible et le mot-clef
refermant désormais le même travail, chacun sous son propre nom.

**LayersResolver n'a demandé AUCUN changement** : `abilityLayer()` sommait déjà les
`ContinuousGrant` de couche Ability depuis la task-41 tranche 3 (l'Empowered Ability), et une
passive amie de cette couche traverse le **même** code que le Dependent Ability `[Empowered]` —
c'est ce que « deux familles, un lecteur » voulait dire. Aucun `SCHEMA_VERSION` ne monte, pour la
même raison qu'à la tranche 2 : un accord continu se relit, il ne se pose jamais.

#### ⚠️ ÉCART AU CADRAGE — HUIT entrantes annoncées, la MESURE en retient UNE

Une première sonde, posée sur `PassiveAbility::friendlyGrantsIn()` **en isolation**, avait laissé
croire à huit cartes gagnées. Le compte qui compte est celui de
`RiftboundEffectCompiler::compile()` — le **même** appelé par `riftbound:effects:coverage` — et il
ne bouge que d'**UNE** : `effectFree` 124 → **125**, refusées 1 037 → **1 036**, `playable`
inchangé à 19. `--format=json` diffère à un seul endroit du côté `effectFree` : `ogn-015-298`
(`Captain Farron`) et rien d'autre.

**Mesuré au compilateur RÉEL et non en isolation** (sonde jetable appelant
`EmpoweredAbility::isDependentAbility()` puis `PassiveAbility::friendlyGrantsIn()` sur les
1 180 artefacts, puis `RiftboundEffectCompiler::compile()` sur les candidates) : sur les **52**
capacités `static` non-Empowered qui portent un pas `operation: grant_keyword`, **14** sont des
Dependent Abilities de la 828 (routées ailleurs), et sur les **38** qui restent, **12** ont une
condition non nulle (`static:condition:*`, hors du ⚖️ n°1). Des **26** à condition nulle, **DEUX**
compilent en isolation — `Captain Farron` (`assault`, `here`) et `Taric, Protector` (ogn-074-298,
`shield`, `here`, sa **troisième** capacité) — et **une seule** de ces deux cartes entre réellement.

**`Taric, Protector` ne bouge PAS, et ce n'est pas cette capacité qui la refuse.** Le compilateur
affirme `unsupported_keyword: tank` — pas `grant_keyword:tank`, la forme qu'`abilityGrant()`
écrirait — parce que Taric imprime `[Tank]` **directement** sur une AUTRE de ses capacités (815, un
« faux frère » refusé par son nom depuis la task-23 parce qu'il change l'assignation des dégâts et
non le Might), rencontrée **avant** la passive amie dans la liste. C'est le mouvement de Ganking,
d'Ambush, d'Accelerate et de Deflect **relu à l'envers** : un mot-clef qui refuse une carte n'est
pas toujours son seul obstacle, et ici c'est un AUTRE obstacle qui reste seul en poste.

#### ⚠️ SIX CARTES REFUSENT SOUS UN CHAMP QUE LE ⚖️ n°1 NE COUVRAIT PAS — `tags`

`Rumble, Hotheaded` (sfd-026-221, `-a`), `Mechanized Menace` (sfd-181-221, sfd-240-221) et
`Purifier` (sfd-183-221, sfd-241-221) visent « *each friendly unit with the **Mech** tag* » ou
« *… with the **Equipment** tag* » — un sous-ensemble **par étiquette**, que la 363 permet et que
le ⚖️ n°1 n'a jamais couvert (« *each friendly unit* » sans restriction). `static:target:filter:tags`
est le refus RÉEL des six cartes, mesuré au compilateur, aucune n'étant masquée par une autre
capacité. Ce qui le débloquerait est nommé et hors périmètre : un quatrième prédicat sur
`FriendlyGrant`, filtrant par tag plutôt que par type.

#### ⚠️ TREIZE REFUS `unsupported_keyword`, et NEUF SEULEMENT changent le verdict de leur carte

Les autres retombent sur un mot-clef que `GrantableKeywords` ne connaît pas — `deflect`, `vision`,
`accelerate`, `quick_draw`, `weaponmaster`, `tank` — treize occurrences sur onze cartes. **Mesuré
au compilateur réel** : trois sont MASQUÉES par une capacité plus ancienne de la même carte.

| Carte | Cette capacité dirait | Le compilateur dit RÉELLEMENT |
|---|---|---|
| `Gemcraft Seer` (ogn-100-298) | `grant_keyword:vision` | `unsupported_keyword: vision` — un `[Vision]` imprimé, plus tôt |
| `Petricite Monument` (sfd-104-221) | `grant_keyword:deflect` | `unsupported_keyword: temporary` — un `[Temporary]` (816) accordé ailleurs |
| `Lillia, Protector of Dreams` (unl-058-219, `-a`) | `grant_keyword:tank` | `unsupported_trigger: filter.namedConditions` — une capacité déclenchée, plus tôt |

Les **neuf** qui restent sont le refus réel de leur carte, sans masquage : `Spirit's Refuge`
(ogn-063-298, `deflect`), `Breakneck Mech` (sfd-071-221, `deflect`), `Forecaster` (sfd-065-221,
`vision`), `Rek'Sai, Breacher` (sfd-029-221, `-a`, `accelerate`), `Jax, Unmatched` (sfd-054-221,
`-a`, `quick_draw`), `Emperor of the Sands` (sfd-197-221, sfd-247-221, `weaponmaster`). Ce qui les
débloquerait est nommé et hors périmètre : `GrantableKeywords` ne connaît que les quatre familles
de Might/Move dont un résolveur sait faire quelque chose.

#### Mesuré

`riftbound:effects:coverage` **19 / 124 / 1 037 → 19 / 125 / 1 036**, déclencheurs neutralisés
**6** inchangés. `static:operation:grant_keyword` (21 cartes) **disparaît en entier**, et
l'addition se referme au chiffre près sur les EFFETS RÉELS de la levée du garde :

| Ligne | avant | après |
|---|---|---|
| `unsupported_ability: static:operation:grant_keyword` | 21 | **0** |
| `unsupported_ability: static:target:filter:tags` | 2 | **8** |
| `unsupported_ability: static:target:each:any` | 3 | **5** |
| `unsupported_ability: static:target:self` | 1 | **4** |
| `unsupported_keyword: grant_keyword:accelerate` | 0 | **2** |
| `unsupported_keyword: grant_keyword:deflect` | 1 | **3** |
| `unsupported_keyword: grant_keyword:quick_draw` | 0 | **2** |
| `unsupported_keyword: grant_keyword:vision` | 0 | **1** |
| `unsupported_keyword: grant_keyword:weaponmaster` | 0 | **2** |
| `effectFree` (compilée) | — | **+1** (`Captain Farron`) |

`unsupported_ability` **318 → 308** (−21 + 6 + 2 + 3 = −10) et `unsupported_keyword` **92 → 101**
(+9) : les deux mouvements ferment sur le seul `effectFree` gagné — 21 = 6 + 2 + 3 + 9 + 1.

**Les deux listes de corpus ne bougent PAS — 70 / 77**, écart à **7** pour la **douzième** fois :
`Captain Farron` coûte **4 Energy + 1 Power Fury**, que les runes **Mind** du balayage ne
produisent pas.

`make test` **2 210 → 2 216** ; `make stan` **[OK] No errors**, baseline inchangée ; `make cs`
**0 fichier sur 758** (aucun fichier neuf à cette tranche) ; `make rules-check` vert aux cinq
gardes après régénération (17 762 → **17 847** citations, 1 169 règles, **94** numéros inexistants
— INCHANGÉ) ;
`deck-remeasure --fail-on-drift` **429 valeurs / 0 écart**.

#### La remesure CPU vs CPU

**RIEN, et le motif est structurel** : `Captain Farron` n'est dans **aucune** des 36 listes du
corpus (grep sur `Resources/Decks/*.txt`), donc il n'y a pas de paire à choisir — le cas de
`Fae Dragon`/`buff_spent` et de `combat_won` reproduit à l'identique. La paire de référence
(`Lux Proving Grounds` / `Garen Proving Grounds`) rend **17 / 50 / 27,1 / σ7,8, 16-14, 448 cartes,
2 173 taps, 36 cibles, 269 résolutions, 12 648 pas**, suite graine par graine **identique** avant
et après (stash sur `src/`), au chiffre près déjà publié sous `#duree-cpu-43-2` — la preuve que la
tranche ne déplace aucune partie.

#### Écarté nommément

La portée `tags` (six cartes, `static:target:filter:tags`) ; les cinq mots-clefs que
`GrantableKeywords` ne connaît pas (`deflect`, `vision`, `accelerate`, `quick_draw`,
`weaponmaster` — treize occurrences, neuf visibles) ; `[Tank]` accordé, refusé par son nom comme le
`[Tank]` imprimé (`MightKeyword` `#tank`).

### Tranche 4 — la mesure et le corpus — **LIVRÉE (2026-08-30)**

1. `effects:coverage` : `static` 146 → N, chaque famille restante nommée avec son travail
   (`restrict_permission`, `grant_permission`, `cost_modifier`, `replacement`…).
2. `RiftboundPlayableCardsTest` : les deux listes de corpus **bougent** (des unités à passive
   entrent), écart nommé.
3. La projection sert déjà la Might **courante** partout : rien à écrire, un test le constate sur
   une unité sous passive amie (Base et garnison).

#### Ce qui a été livré

**Les deux listes de corpus NE BOUGENT PAS**, contrairement à ce que le point 2 annonçait —
`Captain Farron` coûte 1 Power **Fury**, que les runes Mind du balayage ne produisent pas, le motif
du paiement pour la **douzième** fois de ce dossier
(`.agent/moteur.md#liste-jouable-plateau`). `RiftboundPlayableCardsTest` (26 tests) reste vert au
chiffre près.

**Le point 3 était déjà vrai, et un test le rend vérifiable plutôt que supposé** :
`tests/Api/GameSessionFriendlyPassiveTest.php`, quatre tests, exerce ce que
`RiftboundPassiveAbilityTest` `#ce-que-ce-fichier-ne-tient-pas` réservait — la Might **servie par
la projection** pour un objet sous une passive de couche Ability, aux DEUX Locations et dans les
DEUX états de désignation :

- **au Battlefield, SANS la désignation Attaquant** : la Might servie reste l'imprimée — le mot-clef
  accordé existe déjà dans `abilityLayer()`, mais `keywordIncreases()` ne le somme que si
  `CardInstance::statusMarkers()` porte `Showdown::ATTACKER` (807.1.d.1) ;
- **au Battlefield, AVEC la désignation** (posée directement sur l'instance — la même discipline de
  montage que `LayersResolverTest` `#chaque-ami` pour la même raison) : la Might servie monte de
  **+1** (807.1.b.3, X = 1 si omis) ;
- **à la Base** : la Might servie reste l'imprimée quel que soit ce que le commandant accorde à
  côté, parce qu'**aucune unité de Base ne porte jamais l'attacker designation** (464.2.c est un
  fait de Combat, donc de Battlefield) ;
- **355.9 — « *Other* »** : le commandant ne se renforce jamais lui-même, même désigné attaquant —
  le pendant exact, côté Ability, du test que `GameSessionBattlefieldsTest` tient déjà pour la
  couche Arithmetic.

**Ce n'est PAS un doublon de `GameSessionBattlefieldsTest::
test_a_friendly_passive_raises_the_served_might_at_both_locations`** (déjà livré à la tranche 2,
`Garen, Commander`) : ce test-là éprouve la couche **Arithmetic**, dont le grant ne dépend d'aucun
état de l'objet visé ; celui-ci éprouve la couche **Ability**, dont le grant ne pèse sur la Might
servie **que si l'objet porte la désignation** — une question que la couche Arithmetic ne pose pas.

#### Mesuré

`make test` **2 216 → 2 220** (26 tests / 119 assertions pour `RiftboundPlayableCardsTest`, 4 tests
/ 10 assertions pour `GameSessionFriendlyPassiveTest`) ; `make stan` **[OK] No errors** ; `make cs`
**0 fichier sur 759** ; `test-suites-check` **2 220 = 1 402 (engine) + 218 (cardast) + 499 (deck) +
101 (core)** ; `make rules-check` vert aux cinq gardes ; `deck-remeasure --fail-on-drift` **429
valeurs / 0 écart**.

**Quinze échecs PRÉ-EXISTANTS et SANS RAPPORT** — `tests/Api/DeckChainsControllerTest.php`,
identiques au caractère près sur `main` (3ac293b) et sur cette tranche, vérifiés dans les deux sens
par `git stash` : le fichier ne touche ni `PassiveAbility`, ni `KeywordsResolver`, ni la projection
de Battlefield/Base. **3 notices PHPUnit**, toutes antérieures, déjà nommées par les tranches 1 et
2 de la task-42.

**`make db-e2e` / `make js-e2e` n'ont pas été rejoués** — la même prédiction que la tranche 2 :
aucune ligne de JS, de CSS, de gabarit ni de champ de projection ne bouge (`might` était déjà servi
correctement pour toute source Ability depuis la task-41 tranche 3, qui applique déjà l'Empowered
Ability par le même code). Ce que cette tranche ajoute est un **test**, pas un rendu — à vérifier
au merge, comme documenté depuis la task-42.

#### Écarté nommément

Rien de neuf : les deux listes de corpus ne bougeant pas, l'écart de la tranche 3 (portée `tags`,
cinq mots-clefs non connus, `[Tank]` accordé) reste le même.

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

## Mesure de fin — BILAN DE LA TASK ENTIÈRE (2026-08-30, quatre tranches livrées)

`riftbound:effects:coverage` **19 / 123 / 1 038 (avant la task) → 19 / 125 / 1 036** (`inert` 6
inchangé) — deux entrantes sur toute la task, `Garen, Commander` (tranche 2, couche Arithmetic) et
`Captain Farron` (tranche 3, couche Ability), et **aucune sortante**. `unsupported_ability: static`
comptait **167 cartes** sous un seul mot avant la task et en compte **ZÉRO** : remplacé par **44**
lignes nommées, chacune disant le travail qui la rouvrirait (`cost_modifier` 26,
`restrict_permission` 18, `grant_permission` 8, `comparison` 8, `triggered` 8, `target:filter:tags`
8, `optional` 7, `trigger_amplifier` 5, `would_instead` 5, `target:each:any` 5, `target:self` 4,
`action` 4, `conditional` 4, et vingt-cinq lignes de un à trois).

**Le résolveur de couches gagne SA SIXIÈME source**, et c'est la seule de ce dossier qui ne se lise
ni sur l'objet demandé, ni sur ce qui lui est attaché, ni sur son propre statut : elle balaie le
**plateau** du contrôleur (`LayersResolver` `#chaque-ami`). **ZÉRO schéma ne monte sur toute la
task** — `Boardgame::SCHEMA_VERSION` reste à **1.26** du premier au dernier commit — parce qu'un
accord continu se relit à chaque calcul et ne se pose jamais (le régime du Might Bonus, task-30,
appliqué une troisième fois après l'Empowered Ability de la task-41).

**Le namer est UN pour les DEUX familles de passives continues** (828 et 363) depuis la tranche 2,
et la tranche 3 en tire la conséquence prévue : ouvrir la couche Ability pour l'une ouvre le même
code pour l'autre, sans une ligne de `LayersResolver`. C'est la troisième fois que ce dossier
vérifie « deux lecteurs pour un même nœud finiraient par diverger », après `ContinuousGrantShape`
et `AdditionalCostShape`.

**Chaque tranche a MESURÉ avant d'écrire, et chaque fois la mesure a contredit un chiffre du
cadrage** : la tranche 2 a trouvé et réparé une collision d'identifiants plus vieille que la task
(`#un-invariant-est-tombe-avec`) ; la tranche 3 a trouvé que huit entrantes annoncées se réduisaient
à une, les sept autres étant refusées par un obstacle plus profond que celui visé. Les deux paires
CPU vs CPU mesurées le confirment : `Garen, Commander` (dans une seule liste sur 36) déplace la
paire de référence et la seconde paire choisie sur ce que le deck adverse JOUE ; `Captain Farron`
(dans AUCUNE liste) ne déplace rien, ce qui est la mesure et non une absence de résultat.

`make test` **2 173 (avant la task) → 2 220** ; `make stan` **[OK] No errors** aux quatre tranches,
`phpstan-baseline.neon` inchangée du premier au dernier commit ; `make cs` **0 fichier** à chaque
tranche ; `make rules-check` vert aux cinq gardes à chaque régénération, **94 numéros inexistants —
INCHANGÉ** sur toute la task ; `deck-remeasure --fail-on-drift` **429 valeurs / 0 écart** aux quatre
tranches ; `test-suites-check` **2 220 = 1 402 + 218 + 499 + 101**.

**⚠️ À VÉRIFIER AU MERGE — `make db-e2e` et `make js-e2e` n'ont pas été rejoués depuis la
tranche 1** : aucune ligne de JS, de CSS, de gabarit ni de champ de projection ne bouge sur les
tranches 2 à 4 (`might` était déjà servi correctement pour toute source du résolveur), donc la
prédiction reste que les huit plateaux pré-montés passent inchangés — sauf ceux qui jouent
`Garen, Commander` (task-42 tranche 3 avait déjà déplacé `cible-attendue` et `move-et-showdown` de
six pas chacun ; la tranche 2 de cette task les a re-mesurés à 123/117 puis 131/125). C'est une
prédiction et non une mesure.

## Hors périmètre — nommé, et RE-MESURÉ à la fin (le cadrage se trompait sur les quatre comptes)

`restrict_permission` (**18**, pas 30 : « *can't be chosen* », « *can't move* » — une garde d'offre
ET une garde de cible, task à part), `grant_permission` (**8**, pas 15), `cost_modifier` (**26**,
pas 27, la 356.4 depuis un autre objet), `replacement` **et** `would_instead` (**2 + 5 = 7**, pas
14, la 158), les amplificateurs de déclenchement (**5**, pas 7), la portée `tags` (**8**, ouverte
par le ⚖️ n°1 sans être couverte), les cinq mots-clefs que `GrantableKeywords` ne connaît pas
(**13** occurrences), les montants dérivés (« *for each* », 479), le snapshotting (477.3.b), la
couche Trait (477.1), les `triggered` rangés en `static` — **18 déclenchements sur 8 cartes**
(`static:triggered`, la ligne du rapport compte les cartes), un défaut d'artefact à tarifer plutôt
qu'à contourner.
