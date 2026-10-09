# Task 54 — `[Tank]` (815), l'assignation des dégâts de Combat

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-31, quatrième task du plan 4 — affectée à SONNET, revue serrée** (elle touche
qui meurt en Combat). ⚠️ **Discipline de contexte OBLIGATOIRE** (deux agents sont morts dessus au
plan 4) : jamais un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n`
ciblés ; `effects:coverage --format=json --output=fichier` puis python filtré ; `make test` par
`tail -5`. **Règle transverse** : rejoue la mesure d'entrée ; si elle contredit le cadrage sur un
point qui change le périmètre, arrête-toi et rapporte. Zéro schéma, zéro CSS, zéro JS.

## Le fait

```
815.1.b.   … "I must be assigned lethal damage before any other unit with the same controller as
           me that does not have [Tank] during the Combat Damage step."
815.1.c.2. If more than one unit with Tank is present with the same controller, damage may be
           assigned to any of them. Units without Tank are invalid assignments until all units
           with Tank have lethal damage assigned to them.
815.2.     Multiple instances of Tank are redundant.
815.3.     Tank … is a characteristic of the Unit and may be checked or referenced.
```

`MightKeyword` `#tank` le refuse nommément depuis la task-23 (« le faux frère : il change
l'ASSIGNATION, 465.2.c, et non le Might »), et `CombatProcess` `#ecarte` écartait la 465.2.c.2-c.10
avec « *ce qui le débloquera est un `LayersResolver`* » — **il existe depuis la task-23**. C'est en
tête des mots-clefs restants (`unsupported_keyword: tank` ~21 cartes, à re-mesurer).

## Mesure d'entrée (2026-08-31, sondes rejouables — à REJOUER)

- **24 cartes IMPRIMENT `[Tank]`** (23 en `abilities:keyword`, 1 en `effectTextAbilities`) ;
  **7 l'ACCORDENT** (`grant_keyword:tank` — 3 static, 2 activated, 1 triggered, 1 spell_effect).
- **L'assignation vit dans `CombatProcess::assign()`** (465.2.c.4, le létal minimal, le dernier
  prend le reste) : l'ordre entre unités y est « libre, déterministe et arbitraire » — l'ordre de
  la liste. Aucun joueur ne choisit l'assignation aujourd'hui (c'est une Task du moteur).

## Références

`CombatProcess` (`dealCombatDamage()`, `totalMight()`, `assign()`, le docblock `#ecarte` à
REPRENDRE), `LayersResolver` (`abilityLayer()`, les accords continus), `GrantableKeyword` /
`MightKeyword` `#tank` / `MoveKeyword` (le ⚖️ n°1 de la task-28, option B : des familles
type-séparées), `GrantableKeywords::from()` (la relecture qui LÈVE), `RiftboundEffectCompiler`
(`IGNORED_KEYWORDS` — Tank n'y entre PAS, il entre parce qu'un lecteur existe : le mouvement
d'Assault/Shield), `UnitMight`. Règles par `grep` : 815, 465.2, 142.4.b, 136.2.b.

## Spécification — une tranche, trois ⚖️ tranchés

1. **⚖️ n°1 — Tank est une TROISIÈME famille de `GrantableKeyword`** (assignation), type-séparée
   comme `MoveKeyword` l'est de `MightKeyword` : un `[Tank]` accordé ne peut pas entrer dans une
   somme de Might PAR CONSTRUCTION (le `===` contre `MightKeyword::cases()`), et 815.2 en fait un
   redondant (`amount: 0`, le régime de Ganking). Le prédicat `hasTank()` lit l'IMPRIMÉ + les
   accords continus de la couche Ability — les six sources du résolveur, rien de neuf.
2. **⚖️ n°2 — l'ordre d'assignation reste AUTOMATIQUE, aucune attente nouvelle.** La 815.1.b est
   une CONTRAINTE sur un ordre que ce moteur tire déjà seul : `assign()` trie ses cibles Tank
   d'abord (l'ordre reste déterministe à l'intérieur de chaque groupe), et la 815.1.c.2 est
   satisfaite par n'importe quel ordre entre Tanks. Offrir le CHOIX d'assignation à un humain est
   une autre task (et un autre ⚖️ de design) — le docblock `#ecarte` se reprend pour le dire.
3. **Le compilateur cesse de refuser** `tank` imprimé et `grant_keyword:tank` accordé — PAS via
   `IGNORED_KEYWORDS` (Tank n'est pas permissif, il change qui meurt) : parce que le lecteur
   existe, le mouvement d'Assault/Shield mot pour mot. Ce que les ~21 cartes deviennent se mesure
   (entrantes / plus profond — le mouvement de Ganking attendu).
4. **⚖️ n°3 — l'`effectTextAbilities` n'est PAS lu** (1 occurrence : un Tank de gear actif sous
   attachement, 136.2.b — le précédent Deflect `#sept-executables-sur-quarante-et-une`) : nommé,
   compté, pas écrit. Et `Backline` (la règle voisine de l'ordre) n'existe pas dans cette task.
5. **Un test d'assignation dans les DEUX sens** : un Tank blessé/létal libère les non-Tank
   (815.1.c.1 : le létal AVANT de passer à la suivante — déjà écrit, constater qu'il s'applique au
   groupe Tank d'abord), et un plateau SANS Tank rend l'assignation d'avant au chiffre près (la
   non-régression qui compte, `dealCombatDamage()` étant au cœur de toutes les parties).

### Mesures de fin

Coverage avant/après (sommes closes, entrantes/plus profond), les deux listes de corpus, les
neutralisés (attendu inchangés), `game:measure` Lux/Garen graine par graine — **l'issue PEUT
bouger si un deck de la paire porte un Tank : vérifier d'abord, publier tel quel** — + une paire
choisie sur ce que le deck JOUE (des Tanks qui se battent) ; `make test`/`test-suites-check`/
`stan` (baseline inchangée)/`cs`/`rules-check` après régénération du census. Documentation :
dossier (« livrée », écarts mesurés), `.agent/moteur.md` (`#duree-cpu-54`), `CombatProcess`
`#ecarte` repris, `MightKeyword` `#tank` repris (il n'est plus « à ne pas laisser entrer », il est
entré par sa propre famille), bloc `effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

Le choix HUMAIN de l'assignation (une attente de design) ; `Backline` ; les replacement effects de
l'ordre (465.2.c.5+) ; l'Effect Text (136) ; `[Temporary]` (816, le voisin de la liste) ; toute
politique CPU nouvelle.

## Tranche — LIVRÉE (2026-08-31)

**Les trois ⚖️ tiennent tels que cadrés.** `AssignmentKeyword` (une seule valeur, `Tank`) est
enregistrée dans `GrantableKeywords::FAMILIES` à côté de `MightKeyword`, `MoveKeyword` et
`PlayKeyword` — une QUATRIÈME famille depuis la task-28, pas une troisième : le compte du cadrage
oubliait que `PlayKeyword` (Ambush, 822) existe déjà. `hasTank()` est une seconde question posée
sur `UnitMight`, à côté d'`of()` — jamais une seconde interface — parce que les deux questions
partagent l'appareil des « six sources » (`PrintedCharacteristics`, `activeEffectsOn()`, et
`continuousGrants()` pour la passive amie de la task-43) ; elle ne touche NI `abilityLayer()` NI
`arithmetic()`, qui restent spécifiques au Might. `CombatProcess::assign()` appelle `tankFirst()`
avant sa boucle — une partition STABLE (les Tank d'abord dans leur ordre, puis les autres dans le
leur), jamais un tri : la 815.1.c.2 laisse l'ordre libre ENTRE deux Tanks, donc rien ne le
départage. Le compilateur ne gagne aucune ligne dans `IGNORED_KEYWORDS` : Tank entre parce qu'un
LECTEUR existe, le mouvement d'Assault/Shield mot pour mot.

**Mesure d'entrée REJOUÉE et CONFIRMÉE au chiffre près** : **24** cartes portent
`keywordId: "tank"`, **7** portent `grantedKeywordId: "tank"`. ⚠️ **Un écart mesuré sur ce second
chiffre, nommé et non corrigé** : sur les 7, `ven-004-166` porte l'identifiant sous une opération
`ignore_keyword` et non `grant_keyword` — le champ nomme le mot-clef IGNORÉ, pas un accord. Les
accords RÉELS sont donc **6**, pas 7 ; le cadrage comptait un grep de champ, pas une opération.
Aucune ligne n'a été écrite pour ce cas : `ven-004-166` reste refusée par sa propre condition, sans
rapport avec cette task.

### Coverage — `riftbound:effects:coverage`

`19 / 142 / 1 019` ne bouge pas (les trois colonnes appartiennent à la task-52) ; ce qui bouge est
`unsupported_keyword`, dont `tank` (21) et `grant_keyword:tank` (3) disparaissent EN ENTIER —
**101 → 77**. La somme des 24 se referme au chiffre près : **12** cartes quittent le refus
(1 `playable`, 11 `effectFree`), et **12** occurrences de refus se reposent PLUS PROFOND sous six
motifs déjà nommés (`unsupported_ability` +6, `unsupported_node` +1, `unsupported_trigger` +2,
`trigger_subject_unknown` +1, `unsupported_effect` +1, `unsupported_field` +1).

| | avant | après |
|---|---|---|
| jouables avec effet | 21 | **22** |
| exécutables sans effet | 144 | **155** |
| refusées | 1 015 | **1 003** |
| déclencheurs neutralisés (`unit_stunned`) | 5 | **7** |

**UNE SEULE carte entre dans la première colonne — `Block`** (ogn-057-298, « Give a unit
[Shield 3] and [Tank] this turn »), et c'est le mouvement de Cleave (task-23, tranche 4) répété à
l'identique : un `grant_keyword` sur une cible compile désormais. **ONZE cartes entrent dans la
seconde** : `Sunlit Guardian` (ogn-054-298), `Taric, Protector` (ogn-074-298 — la carte que la
task-43 tranche 3 avait déjà nommée, « *il imprime [Tank] sur une AUTRE de ses capacités, donc
`unsupported_keyword: tank` reste son motif réel* » : le mouvement de Ganking/Ambush/Accelerate/
Deflect relu à l'endroit cette fois), `Lecturing Yordle` (ogn-087-298), `Shen, Kinkou`
(ogn-241-298), `Mutated Mouser` (unl-036-219), `Vex, Mocking` (unl-055-219, unl-055a-219),
`Towering Combatant` (unl-099-219), `Horns of the Dragon` (ven-118-166), `Eye of Twilight`
(ven-147-166, ven-193-166).

**⚠️ DEUX de ces onze gagnent un déclencheur INERTE** (`Vex, Mocking` ×2) — cas 1 de
`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` sur `unit_stunned`, qui n'a toujours aucun émetteur : les
déclencheurs neutralisés montent de **5 à 7**, ce qui n'était pas dans le cadrage et n'est pas un
défaut — c'est la conséquence normale d'une carte qui entre avec DEUX capacités, dont une écoute un
fait que rien ne crie.

**Et UNE carte se repose plus profond dans une ligne DÉJÀ nommée** — `Rell, Magnetic`
(sfd-024-221) : refusée hier sous `unsupported_keyword: tank` (son `[Tank]` imprimé), elle tombe
aujourd'hui sur `unsupported_node: optional:play` (383.3.a, task-52) — sa SECONDE capacité, « *When
I attack, you may play an Equipment…* ». `optional:play` passe de **7 à 8**, et la somme de la
famille (task-52, tranche 2) reste close : **32 → 33**.

### Les deux listes de corpus — `RiftboundPlayableCardsTest`

**L'ÉCART BOUGE POUR LA PREMIÈRE FOIS EN QUATORZE MESURES** : il valait **7** depuis la task-40
tranche 3 (dix mouvements consécutifs sans le déplacer) ; il vaut **8** depuis cette tranche.

| | avant | après |
|---|---|---|
| liste jouable, plateau vide | 76 | **81** |
| liste jouable, une unité au Battlefield | 83 | **89** |
| écart | 7 | **8** |

**Les CINQ mêmes cartes entrent des deux côtés** — `Sunlit Guardian`, `Lecturing Yordle`,
`Mutated Mouser`, `Towering Combatant`, `Horns of the Dragon` (des unités/gear qui ne ciblent
rien) — et **`Block` entre SEUL dans la seconde**, parce que son `grant_keyword` vise une unité
(355.8). `Taric, Protector`, `Vex, Mocking` ×2 et `Eye of Twilight` ×2 n'entrent dans AUCUNE des
deux listes : `Taric` reste refusé par le `[Tank]` d'une autre de ses capacités (le motif qui
persiste, voir plus haut), les quatre autres pour le motif du PAIEMENT — grep sur leur coût :
`Vex, Mocking` demande un Power **Chaos**, `Eye of Twilight` un Power **Fury**, que les runes
**Mind** du balayage ne produisent pas (164.2.a), le motif de paiement pour la quinzième fois.

C'est la DEUXIÈME fois que l'écart bouge dans ce dossier, après le passage de 6 à 7 le 2026-08-25
(task-35, `En Garde`) — et pour la MÊME raison : une entrante qui CIBLE (355.8) grandit la seconde
liste sans grandir la première, quand toutes les précédentes entraient des deux côtés ou d'aucun.

### `riftbound:game:measure` — la paire de référence BOUGE

**Vérifié d'abord** : `Lux Proving Grounds` porte **3 `Lecturing Yordle`** au MainDeck — une des
onze entrantes de la seconde colonne. L'issue PEUT bouger, et elle bouge.

| `Lux Proving Grounds` / `Garen Proving Grounds`, `deck_plan` / `deck_plan` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| avant (`main`, reproduit au chiffre près — task-53 publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| après (task-54) | 17 / 34 / **24,5** / σ5,2 | **20 / 10** | **497** | **2 326** | **57** | **335** | 12 443 |

`draw` 129 → **190** (+61 — trois `Lecturing Yordle` piochent « draw 1 » à l'entrée, un Play Effect
que le trigger `card_played` émet depuis la task-04), `deal_damage` 92 → **93**, `kill` 48 → **52**.
Les parties RACCOURCISSENT (σ7,8 → σ5,2, max 50 → 34) et Lux GAGNE quatre parties de plus (16-14 →
20-10) : trois unités de plus par partie en moyenne développent le plateau de Lux plus vite, sans
qu'aucune politique n'ait changé — c'est le nombre de cartes jouables qui bouge, jamais une
stratégie.

**Une seconde paire, choisie sur ce que le deck JOUE et non sur la densité de sa liste**
(`.agent/mesures.md#la-densite-de-liste-nest-pas-une-densite-de-plateau`) : `Vex Champion Deck`
porte 2 `Mutated Mouser` + 2 `Vex, Mocking` — quatre Tanks au MainDeck —, et son `.playbook.json`
est PÉRIMÉ (`event:unit_stunned` n'est plus apparié), donc les deux sièges tournent sous
`unplayable_first_turn` plutôt que `deck_plan`, pour la même raison de mesure que
`riftbound:game:measure` refuse un critère qu'un deck ne peut pas courir. L'adversaire est
`Lux Proving Grounds`, qui porte le retrait (`deal_damage`, `kill`) :

| `Vex Champion Deck` / `Lux Proving Grounds`, `unplayable_first_turn` / `unplayable_first_turn` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant (`main`) | 17 / 72 / **37,7** / σ17,5 | **0 / 30** | 376 | 1 737 | 13 | 306 | 14 185 | **10** |
| après (task-54) | 17 / 49 / **26,5** / σ8,9 | **5 / 25** | 400 | 1 759 | **29** | 297 | 11 608 | **1** |

**C'est le plus gros déplacement d'issue de tout ce dossier après Assault/Shield**
(`.agent/mesures.md#duree-cpu-23`) : un deck qui perdait ses **trente** parties en gagne **cinq**, et
le mécanisme se lit dans les Burn Out — **10 → 1**. Sans Tank, les Mutated Mouser et Vex Mocking de
Vex mouraient au premier coup porté (le retrait de Lux les assignait librement), leur plateau ne
développait jamais, et le deck s'épuisait avant d'avoir pu se battre ; avec Tank, ils absorbent les
dégâts en premier (815.1.b) et le reste de la garnison survit, donc Vex tient ses Battlefields,
conteste, et les parties se terminent par les points au lieu du Burn Out — exactement ce que la
815 est écrite pour faire. Les choix de cible plus que doublent (13 → 29) : Block, Mutated Mouser et
Vex Mocking compilent désormais et ciblent une unité amie pour lui donner Shield/Tank.

**Ce que ça ne dit PAS** : rien ici ne juge `unplayable_first_turn` ni `first_legal_target`. Ce qui
est mesuré est le nombre de cartes jouables et l'effet mécanique de la 815 sur l'assignation des
dégâts, jamais une stratégie.

### `make test` / `test-suites-check` / `stan` / `cs`

`db-test` reconstruite à neuf (schéma, fixtures, corpus, règlement, profils IA). `make test` :
**2 255 tests, 41 233 assertions, 18 échecs** — les 18 échecs sont **tous** dans
`DeckChainsControllerTest` (« *La chaîne event:card_played n'est plus appariée par ce deck* », sur
`Zed Lex 1` / `event:card_played`) et **PRÉ-EXISTANTS** : reproduits À L'IDENTIQUE sur `main`
(`git stash`, même `db-test`, même passage), sans rapport avec cette task — aucun fichier de ce
domaine (`InteractionIndex`, `DeckChainsController`, `RiftboundDeckInteractions`) n'a été touché.
`test-suites-check` : **1 435 + 218 + 499 + 103 = 2 255**, chaque test dans exactement une suite.
`make stan` : **[OK] No errors**, `phpstan-baseline.neon` INCHANGÉE. `make cs` : **0 fichier sur
774**.

### Documentation

`.agent/mesures.md#duree-cpu-54` (la remesure des deux paires), le bloc `effects:coverage` du
`CLAUDE.md` racine (narrative de mouvement + ligne « Aujourd'hui »), `CombatProcess::assign()` et
son `#ecarte` (déjà repris dans le code : la 465.2.c.2 n'est plus écartée, la 815.1.c.5+ et
`Backline` le restent, nommément), `MightKeyword::TANK` (déjà repris : « n'est plus le faux frère
… il est entré par sa propre famille »), `GrantableKeyword`/`GrantableKeywords` (déjà repris : la
quatrième famille, le tableau des trois lecteurs), `GrantableKeywordsTest` (l'assertion positive
sur `AssignmentKeyword::Tank`, et `backline` qui remplace `tank` comme exemple d'identifiant
inconnu). `make rules-index` régénéré (le census suit les citations de code neuves — 815,
465.2.c.2 à c.10, 815.1.c.2, 815.2, 815.3, 142.4.b).

### Écarté nommément, tel que cadré

Le choix HUMAIN de l'assignation (815.1.c.2 laisse l'ordre libre ENTRE Tanks, mais aucune attente
ne l'offre) ; `Backline` (465.2.c.6) ; les replacement effects de l'ordre (465.2.c.5 à c.10) ;
l'Effect Text (136 — 1 occurrence mesurée, un `[Tank]` de gear actif sous attachement, non lue) ;
`[Temporary]` (816) ; toute politique CPU nouvelle. **À VÉRIFIER AU MERGE** : `make js-check`,
`make js-test`, `make js-e2e` n'ont pas été rejoués — aucune ligne de JS, de CSS, de gabarit ni de
projection ne bouge (zéro schéma, la 815 est une règle de Combat interne au moteur), et les deux
listes de corpus qui alimentent les plateaux pré-montés BOUGENT (76/83 → 81/89) : c'est une
prédiction et non une mesure.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-54"></a>
#### Ce que `[Tank]` (815) y a changé — remesuré le 2026-08-31 (task-54)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la troisième fois de ce dossier** (après `Garen, Commander`
task-43 tranche 2, et `Garen Proving Grounds` / `Zed Champion Deck` en seconde paire de la même
tranche). `Lux Proving Grounds` porte **3 `Lecturing Yordle`** au MainDeck — un `[Tank]` imprimé qui
pioche « draw 1 » à l'entrée —, vérifié AVANT de mesurer, comme le cadrage l'exigeait.

| `Lux Proving Grounds` / `Garen Proving Grounds`, `deck_plan` / `deck_plan` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-53 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-54 | 17 / 34 / **24,5** / σ5,2 | **20 / 10** | **497** | **2 326** | **57** | **335** | 12 443 |

Suite « avant » reproduite au chiffre près sur `main` (`git stash`, même base) avant de mesurer
« après ». `draw` 129 → **190** (+61 — trois `Lecturing Yordle` piochent chacun à l'entrée),
`deal_damage` 92 → **93**, `kill` 48 → **52**. Les parties raccourcissent (σ7,8 → σ5,2, max 50 → 34)
et Lux **gagne quatre parties de plus** (16-14 → 20-10) : trois unités de plus par partie en
moyenne développent son plateau plus vite, sans qu'aucune politique n'ait changé — c'est le
**nombre de cartes jouables** qui bouge, jamais une stratégie.

<a id="la-densite-de-liste-nest-pas-une-densite-de-plateau-54"></a>
**La SECONDE PAIRE est choisie sur ce que le deck JOUE**, la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` une fois de plus : `Vex Champion Deck` porte
2 `Mutated Mouser` + 2 `Vex, Mocking`, quatre Tanks au MainDeck. Son `.playbook.json` est
**périmé** (`event:unit_stunned` n'est plus apparié — un état antérieur du dépôt, sans rapport avec
cette task), donc les deux sièges tournent sous `unplayable_first_turn` plutôt que `deck_plan`,
exactement comme `riftbound:game:measure` refuse un critère qu'un deck ne peut plus courir.
L'adversaire est `Lux Proving Grounds`, qui porte le retrait (`deal_damage`, `kill`).

| `Vex Champion Deck` / `Lux Proving Grounds`, `unplayable_first_turn` / `unplayable_first_turn` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant (`main`) | 17 / 72 / **37,7** / σ17,5 | **0 / 30** | 376 | 1 737 | 13 | 306 | 14 185 | **10** |
| après (task-54) | 17 / 49 / **26,5** / σ8,9 | **5 / 25** | 400 | 1 759 | **29** | 297 | 11 608 | **1** |

**C'est le plus gros déplacement d'issue du dossier après Assault/Shield** (`#duree-cpu-23`) : un
deck qui perdait ses **trente** parties en gagne **cinq**, et le mécanisme se lit dans les Burn Out
— **10 → 1**. Sans Tank, les `Mutated Mouser` et `Vex, Mocking` de Vex mouraient au premier coup
porté par le retrait de Lux (l'assignation était libre entre toutes les unités), leur plateau ne
développait jamais, et le deck s'épuisait avant d'avoir pu se battre ; avec Tank, ils absorbent les
dégâts en premier (815.1.b) et le reste de la garnison survit assez pour contester des Battlefields
— les parties se terminent désormais par les points au lieu du Burn Out, exactement ce que la 815
existe pour produire. Les choix de cible plus que doublent (13 → 29) : `Block`, `Mutated Mouser` et
`Vex, Mocking` compilent désormais et ciblent une unité amie pour lui donner Shield/Tank.
