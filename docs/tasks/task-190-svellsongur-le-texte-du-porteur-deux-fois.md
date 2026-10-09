# Task 190 — Svellsongur : le texte du porteur, deux fois

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06**, hors plan 29 : la seconde des deux tasks qui mettent **SFD à zéro
refusée** (décision Raulnet, 2026-10-06 ; la première est la 189). Règles des plans 27 et 29
inchangées : code générique, numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée
refait au lancement, ADR 0065 tenu, zéro ligne de JS. Le refus et son coût ont été nommés par la 171
([`#sfd-laisse-ouvert`](task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#sfd-laisse-ouvert)) ;
le ⚖️ n°2 de la 165 l'avait laissé en B, cette task le rouvre par décision.

## Le fait

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Svellsongur (`sfd-059-221`) | 59 | gear (Equipment), 3 Energy + 1 Power, Might Bonus 0 | `unsupported_ability` | `copy_text:effect_text` | Orn Power Nexus 9 Seals |

« *[Equip] [1][Calm]. — As this is attached to a unit, copy that unit's text to this Equipment's
effect text for as long as this is attached to it.* »

## La règle (136.2.b, 136.2.c, 136.2.d, 718.2, 718.3, 477.1.b, 477.2.c, 476, 720)

Tant que Svellsongur est attaché, son **Effect Text** est une copie du texte de l'unité ; et
l'Effect Text d'un Equipment attaché est **appendu au Rules Text du Top-Most** (136.2.c, 718.3). Le
porteur a donc son texte **deux fois** : chaque capacité qu'il porte existe en deux exemplaires.

- **La copie se dérive, rien ne se stocke** : le texte copié est celui du porteur, relu à chaque
  lecture — détaché, l'Effect Text redevient vide (« *for as long as* »). Aucun schéma attendu.
- **Les couches** : une copie s'applique en couche 1 (477.1.b), l'ajout de l'Effect Text en couche
  2 (477.2.c), et les couches se réappliquent jusqu'à stabilité (476). **Ce que la copie prend est à
  établir par ces règles** : le texte *imprimé* du porteur, ou son texte *courant* (avec ce qu'un
  autre Equipment ou une passive lui a déjà donné) ? Et la copie se copie-t-elle elle-même au
  passage suivant ? La 476 dit que non (« *applied once* ») — le relire et l'écrire dans le dossier
  avant la première ligne de code.
- **« this » dans un Effect Text** désigne l'Equipment et non le Top-Most (136.2.d), alors que le
  texte du porteur dit « me » / « I » : relever si un texte copiable du corpus écrit « this », et ce
  que la règle en fait.
- **Le Rules Text imprimé de Svellsongur est inactif une fois attaché** (718.2) : son `[Equip]` ne
  se double pas.

## Ce qui manque : le nombre de lecteurs

Le doublement n'est pas une mécanique, c'est une **multiplicité** que chaque lecteur du texte d'un
objet doit voir. La 171 les a comptés — à **relever de nouveau au lancement**, la liste est une
mesure :

| Lecteur | Ce que « deux fois » y veut dire |
|---|---|
| `RiftboundTriggerDetector` | une déclenchée part **deux fois** (deux items sur la Chain) |
| `LayersResolver` — passives de Might, amies et de niveau | un « +1 Might » vaut +2 ; une passive qui en donne aux autres aussi |
| `KeywordsResolver` | un mot-clef à valeur se **somme** (807.2 pour Assault ; relire la règle de chaque mot-clef à valeur — Shield, Hunt 823.2, Deflect) ; un mot-clef binaire reste binaire |
| `RiftboundActivations` | une activée existe en deux exemplaires, chacun avec son coût et sa limite d'usage |
| `CostResolver` | une remise ou un surcoût s'applique deux fois |
| permissions accordées et retirées | une permission doublée reste une permission ; une restriction aussi |
| Bonus Damage | deux sources (relire 713-715 pour la somme) |
| Prevent | deux remplacements — donc la 372 |
| Replacements d'entrée | sans objet : l'unité est déjà sur le Board quand on l'équipe — le nommer |

`EffectTextPassive` (170) lit déjà l'Effect Text imprimé d'un Equipment pour trois familles
(Rabadon, Shurelya). Le chemin générique est **une seule source** — « les capacités de cet objet,
avec leur multiplicité » — que tous les lecteurs consultent, plutôt qu'un doublement écrit neuf
fois : un lecteur qui lirait encore le texte imprimé directement est exactement le défaut que cette
task doit rendre impossible.

**Un doublement partiel ferait une carte jouable fausse** : si un lecteur ne peut pas être doublé
proprement, la carte garde un refus qui nomme ce lecteur.

## ⚖️ n°1 — le texte copié : imprimé ou courant

- **A** : ce que les règles disent à la relecture (477.1.b, 477.2.c, 476), écrit tel quel ; si elles
  ne tranchent pas, le texte **imprimé** du porteur, écart nommé — c'est la lecture qui ne dépend
  d'aucun ordre d'application.
- **B** : refus nommé tant qu'une clarification officielle ne tranche pas.

**A — tranché par Raulnet le 2026-10-06.**

## Ce qui existe (fichiers)

- `Service/GameSetup/EffectTextPassive.php`, `RiftboundPrintedCharacteristics.php`,
  `Game/Damage/BonusDamage.php` (les lecteurs de l'Effect Text, 170) ;
- le handler `attach` / `detach` (164), `[Unique]` et l'Equip (169, 170) ;
- `LayersResolver` (couches 477, la couche Trait de la 149), `KeywordsResolver` ;
- `RiftboundTriggerDetector`, `RiftboundActivations`, `CostResolver` ;
- `RiftboundEffectCompiler` : le refus `copy_text:effect_text`.

## Tranches

- **T1 — la source unique** : « les capacités d'un objet, avec leur multiplicité », consultée par
  chaque lecteur relevé ; multiplicité 1 partout — aucun comportement ne change (mêmes parties,
  Lux/Garen identique graine par graine).
- **T2 — Svellsongur** : la copie dérivée (⚖️ n°1), `copy_text:effect_text` compilé ; un test **par
  lecteur**, sur une unité réelle du corpus pour chacun (une déclenchée, une passive de Might, un
  mot-clef à valeur, une activée, une remise).
- **T3 — la mesure** : couverture (SFD → 0 si la 189 est mergée) ; paires CPU 30 parties, « avant »
  rejoué : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Orn Power Nexus 9
  Seals` / Garen (la liste qui la joue — combien de fois elle est attachée, à quelle unité, et ce
  que le doublement a produit, lu au journal) ; 0 gel ; `make db-e2e`, `make js-e2e-full`.
- **T4 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le **bilan de
  SFD à zéro** ; l'affichage d'un texte doublé consigné dans `plateau.md`.

## Sortie attendue

−1 SFD : **le troisième Set à zéro refusée**. Aucun schéma attendu.

## Livrée

Worktree `agent-a94d833a5269150ba` (branche `worktree-agent-a94d833a5269150ba`), **opus-moteur**, 2026-10-06, sur
`main` `4c857d6f`. **`Svellsongur` entre : SFD refusées 1 → 0, le troisième Set à zéro** ; couverture 191 / 804 / 185 →
**191 / 805 / 184** ([`#couverture-190`](#couverture-190)). Aucun schéma d'état (1.78), aucun ADR, CardAst inchangé
(2.168). Commits `5d9422f1` (T1), `9f5d2c4a` (T2), `4151519f` (T2, complément trouvé par le relevé de T3), puis T3-T4.

- **T1 — la source unique.** `Game/Layers/TextCopies` rend combien de fois le Rules Text d'un objet est présent : `1 +`
  le nombre de cartes attachées dont l'Effect Text copie le texte de leur porteur (`PrintedCharacteristics`
  `#ce-quelle-copie`, lu par `CopyTextShape`). Chaque lecteur relevé ([`#releve-des-lecteurs`](#releve-des-lecteurs))
  la consulte, et `TextCopies::READERS` porte son verdict — `multiplied`, `redundant`, `not_on_a_unit` — que
  `TextCopiesReadersTest` confronte au code : un lecteur ajouté sans verdict rougit. Une mort (et un `left_board`) note
  les attaches AVANT la 719.5 (`EmittedEvent` `#les-attaches-notees`, transitoire, jamais sérialisé). Multiplicité 1
  partout : Lux / Garen **12-18 / 21 614 / 1 284**, identique graine par graine.
- **T2 — Svellsongur.** `copy_text:effect_text` compile (`RiftboundEffectCompiler` `#copier-le-texte-du-porteur`) : la
  forme est lue au nœud près puis jetée, le nombre se dérive. **⚖️ n°1 en A, tranché par la règle** : le texte copié
  est le texte IMPRIMÉ du porteur (477.1.b.1.b, « *By default, those are the printed traits* ») — la copie s'applique en
  couche 1, l'Effect Text d'un autre attaché n'est appendu qu'en couche 2 (477.2.c), et la 476 n'applique chaque effet
  qu'une fois : la copie ne se copie pas. Un test par lecteur, chacun sur une unité réelle (`SvellsongurTextTwiceTest`,
  12 tests) : une déclenchée (`Watchful Sentry`, deux Deathknell relus après la 719.5), une passive de Might donnée aux
  autres (`Garen, Commander`, +2), un mot-clef à valeur (`Chemtech Enforcer`, `[Assault 4]`), une Hunt Value
  (`Arachnoid Horror`, 4 XP en une capacité, 823.2), une activée « *once per turn* » (`Azir, Ascendant`, deux usages),
  un mode « *haven't chosen this turn* » (`Udyr, Wildman`), une remise (`Eager Apprentice`, deux fois, au plancher), un
  Bonus Damage (`Annie, Fiery`, 2, et `Rabadon's Deathcrown` attaché n'est pas copié : 5 et non 8), deux regards avant
  de révéler (`Void Hatchling`, le second marqué par la copie), un Replacement de mort qui ne demande rien (`Soraka,
  Wanderer`).
- **T3 — la mesure** ([`#cpu-190`](#cpu-190)) : Lux / Garen identique graine par graine sur T1 et T2 ; `Orn Power Nexus 9
  Seals` / Garen 16-14 → **15-15**, Svellsongur jouée et attachée 46 fois dans 20 parties sur 30 ; 0 gel.
- **T4 — la documentation** ci-dessous, le [bilan de SFD à zéro](#sfd-a-zero), et l'écran consigné
  (`plateau.md` `#un-texte-double-a-lecran`).

### Écarts au cadrage, nommés

1. **Le relevé des lecteurs n'est pas la table de la 171** ([`#releve-des-lecteurs`](#releve-des-lecteurs)) : vingt et un
   fichiers lisent le texte d'un objet du Board. Trois que la table ne nommait pas — le regard avant de révéler
   (`RevealFromDeck`, 189), la borne « *once per turn* » (`ActivationRestriction`) et la borne « *haven't chosen this
   turn* » (`RiftboundTargetChoice`, trouvée APRÈS T2 par le relevé des mots-clefs à mémoire : `Udyr, Wildman`, d'où le
   commit de complément) ; deux qu'elle nommait n'en sont pas — le **Prevent** n'a aucune passive d'unité (il vit sur des
   effets actifs et des entrées retardées), et les **Replacements d'entrée** sont sans objet comme le cadrage le disait.
   `EffectTextPassive` (170) n'est pas un lecteur du porteur : il lit l'Effect Text d'un AUTRE attaché, et celui de
   `Svellsongur` est vide dans l'artefact — la copie ne passe pas par lui.
2. **La 720 est un titre** (« *#### 720. Inactive* ») ; la règle est la **721** (721.1, 721.2). Relu au `grep -nE`.
3. **La phrase de copie est imprimée dans le RULES Text**, que la 718.2 rend inactif sous attachement : elle est lue
   comme la DÉFINITION de l'Effect Text de la carte (« *to this Equipment's effect text for as long as this is
   attached* »), jamais comme une passive qui agirait depuis l'attaché (`CopyTextShape` `#dans-le-rules-text`).
4. **« *this* » (136.2.d) n'a aucun occupant** : aucune unité exécutable du corpus n'écrit « *this* » pour se désigner
   (trois « *this battlefield* » / « *this Energy* » relevés) ; « *I* » / « *me* » d'un Effect Text est le porteur
   (exemple de la 136.2.d, `Guardian Angel`), donc la copie se lit exactement comme le texte du porteur.
5. **Les exemplaires d'une déclenchée posent la question d'ordre** (383.3.d) que les départs d'un amplificateur posaient
   déjà : les items sont identiques, et ce détecteur ne la supprimait pas pour eux — le comportement est hérité, pas
   introduit (`RiftboundTriggerDetector` `#le-texte-deux-fois`).
6. **Une activée doublée reste UNE offre** : les exemplaires ont le même coût et le même effet, donc offrir les deux
   serait deux gestes indiscernables. Seules les bornes par capacité comptent les exemplaires (`RiftboundActivation`
   `#les-exemplaires`, `RiftboundTargetChoice` `#un-mode-par-exemplaire`) ; le registre du tour garde son format (une
   liste, comptée).
7. **Trois lectures `redundant` tranchées par le texte et non par une règle de doublement** : `Gearhead` (« *gives
   double its BASE Might bonus* » — deux instances doublent la même base), un Replacement de mort (370.1.b : le premier
   exemplaire remplace la mort, le second n'a plus d'événement à remplacer — `Soraka, Wanderer`, testé), les mots-clefs
   binaires (810.2, 815.2, 816.2, 822.2, 826.5).
8. **`[Vision]` et `[Weaponmaster]` sont `not_on_a_unit`** : ils partent au jeu de la carte (817.1.c, 821.1.b), avant
   qu'aucun Equipment ne puisse lui être attaché.
9. **718.5.e** — un `Svellsongur` contrôlé par l'adversaire du porteur appendrait le texte au porteur, donc au contrôleur
   du porteur : c'est ce que `TextCopies` compte (le nombre est lu sur le porteur, quel que soit le contrôleur de la
   copie). Aucune carte du corpus n'attache un Equipment adverse.
10. **Le compte de tests de la base est 4 087** (le cadrage disait 4 086) ; la task en ajoute 14 (4 101).

<a id="mesures"></a>
## Mesures

<a id="releve-190"></a>
### Le relevé d'entrée — `main` `4c857d6f`, avant toute ligne de code

`make effects-coverage` : **191 / 804 / 185** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, **SFD 45 / 241 / 1** (`Svellsongur` `copy_text:effect_text`), UNL 32 / 165 / 91, VEN 21 / 114 /
93. 534 unités exécutables, dont les capacités de Rules Text se répartissent : 338 déclenchées, 64 activées, 115
passives, 23 Replacements, et des mots-clefs à valeur (`[Deflect]` 39, `[Assault]` 27, `[Shield]` 22, `[Hunt]` 15).

<a id="releve-des-lecteurs"></a>
### Les lecteurs du texte d'un objet — `grep` des lectures de texte de `PrintedCharacteristics`, des capacités compilées et des mémoires par capacité du registre du tour

| Fichier | Ce qu'il lit | Verdict | Ce que « N fois » y veut dire |
|---|---|---|---|
| `RiftboundTriggerDetector` | `listeners`, `triggerAmplifiers` | `multiplied` | N items par déclenchée (808.2, 817.2), un amplificateur ajoute N fois ses départs (383.1) |
| `LayersResolver` | `friendlyGrants`, `empoweredGrants`, `levelGrants`, `keywordValue` | `multiplied` | N hausses (477.3) ; `[Assault]`, `[Shield]`, `[Deflect]` sommés (807.2, 814.2, 809.2) ; `attachedMightBonusFactor` idempotent (écart n°7) |
| `RiftboundEffectCompiler` | `[Hunt]` à la résolution | `multiplied` | une capacité, la Hunt Value sommée (823.2) |
| `RiftboundActivations` / `ActivationRestriction` | `activations`, « *once per turn* » | `multiplied` | une offre, N usages (377.2.b) |
| `RiftboundTargetChoice` | « *haven't chosen this turn* » | `multiplied` | N choix d'un même mode (355.3) |
| `CostResolver` | `costModifiers` des sources | `multiplied` | N remises ou surcoûts (356.4.a) |
| `BonusDamage` | `bonusDamageModifiers` | `multiplied` | sommé (714) |
| `EffectExecutor` | `resourceBonuses` | `multiplied` | N suppléments d'`[Add]` (429) |
| `RevealFromDeck` | `looksBeforeRevealing` | `multiplied` | N regards, un par Replacement (370.2) |
| `KeywordsResolver`, `PoolCandidates`, `BoardPopulation`, `RiftboundTargetView` | `hasKeyword`, accords de mot-clef | `redundant` | binaires (810.2, 815.2, 816.2, 822.2, 826.5) |
| `PermissionGrants`, `PermissionRestrictions`, `PlayPermissions` | permissions et restrictions | `redundant` | une permission doublée reste une permission |
| `EntryStateResolver` | `entryStateOf`, `entryStateGrants` | `redundant` | « *enter ready* » ; l'entrée du porteur est passée (sans objet) |
| `DeathReplacements` | `deathReplacements` | `redundant` | le premier exemplaire remplace la mort (370.1.b) |
| `Cleanup` | `recallsAllUnitsOnATie` | `redundant` | binaire |
| `VictoryScore` | `victoryScoreIncrease` | `not_on_a_unit` | un Battlefield |

Les familles présentes sur les unités exécutables (sonde du relevé) : 7 remises données aux autres (`Eager Apprentice`,
`Herald of Scales`, `Irelia, Graceful`, `Ezreal, Prodigy` ×3, `Vex, Cheerless`), 5 amplificateurs (`Blue Sentinel` ×2,
`Karthus, Eternal`, `Red Brambleback` ×2), 3 Replacements de mort (`Soraka, Wanderer` ×3), 1 Bonus Damage (`Annie,
Fiery`), 1 facteur (`Gearhead`), 1 regard (`Void Hatchling`), 1 activée « *once per turn* » (`Azir, Ascendant`), 1 mode
« *haven't chosen this turn* » (`Udyr, Wildman`), 17 permissions, 19 restrictions, 3 accords d'entrée.

<a id="couverture-190"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`4c857d6f`) | 191 | 804 | 185 |
| après | 191 | **805** | **184** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| SFD | 45 / 241 / 1 | **45 / 242 / 0** |
| UNL | 32 / 165 / 91 | 32 / 165 / 91 |
| VEN | 21 / 114 / 93 | 21 / 114 / 93 |

Comparaison carte à carte des deux `var/set-coverage.json` : **une seule carte change**, `Svellsongur` (sans effet — la
copie est une passive). Aucun autre refus ne change de nom. CardAst : aucune grammaire touchée, aucun artefact ne change.

<a id="cpu-190"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `4c857d6f` (`git checkout 4c857d6f -- src` sur un arbre propre, `cache:clear --no-debug`),
T1 sur `5d9422f1`, « après » sur `9f5d2c4a` (le complément `4151519f` est identique à multiplicité 1, et aucune liste de
référence ne joue `Udyr` sous une copie).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** (T1 : identique) | aucune — identique graine par graine |
| Orn Power Nexus 9 Seals / Garen Proving Grounds | 16-14, 21 227, 886 | **15-15, 21 879, 922** | 10 (graines 3, 5, 9, 10, 11, 12, 13, 15, 18, 26) |

**0 gel sur 120 parties** (30/30 terminées partout). Avant, `Svellsongur` est refusée : le siège ne la joue jamais, et le
déplacement des dix graines est l'entrée de la carte, pas une dérive.

**Ce que le journal dit de `Svellsongur`** (sonde des snapshots des 30 parties `Orn`) : jouée **34 fois** (instances
posées sur le Board), dans **20 parties sur 30** ; **46 attaches distinctes** (un Equipment peut changer de porteur) :
`Blue Sentinel` 15, `Ahri, Alluring` 13, `Vilemaw` 13, `Ornn, Forge God` 5. Ce que le doublement a produit, par porteur :
`Blue Sentinel` — `[Shield 4]`, et chaque « *When I hold, [Add]* » part deux fois, chacun amplifié deux fois (six
départs par Hold au lieu de deux) ; les `add_resource` résolus passent de 40 à **52** ; `Ahri, Alluring` — deux « *When
I hold, you score 1 point* » ; `Vilemaw` — deux « *When I hold, draw 1* » (`draw` 150 résolus) ; `Ornn, Forge God` —
`[Deflect 4]` et deux « *+1 [M] for each friendly gear* ». Les `attach` résolus passent de 852 à **907**.

**Les gardes** : `make test` 4 101 verts (3 notices PHPUnit, les mêmes sur T1), `make test-suites-check` 4 101,
`make stan`, `make cs-check`, `make moteur-check`, `make docs-check`, `make js-check`, `make js-test`, `make db-e2e` et
`make js-e2e-full` (**99 passés**, 23,3 min) — `db-e2e` rouge une première fois sur un cache `dev` compilé avant le
cinquième argument de `RiftboundTargetChoice`, vert après `cache:clear`.

<a id="sfd-a-zero"></a>
### Le bilan de SFD à zéro — du plan 27 à la task-190

| Étape | Couverture (avec / sans effet / refusées) | SFD refusées |
|---|---|---|
| entrée du plan 27 (task-164, `main` `423f66d7`) | 168 / 696 / 316 | 95 |
| task-164 | 172 / 712 / 296 | 79 |
| task-165 | 173 / 726 / 281 | 65 |
| task-166 | 173 / 735 / 272 | 58 |
| task-167 | 175 / 739 / 266 | 52 |
| task-168 | 179 / 751 / 250 | 39 |
| task-169 | 182 / 763 / 235 | 25 |
| task-170 | 185 / 784 / 211 | 10 |
| task-171 | 185 / 792 / 203 | 2 |
| task-189 (après les plans 28-29) | 191 / 804 / 185 | 1 |
| **task-190** | **191 / 805 / 184** | **0** |

**SFD : 287 impressions, 45 avec effet, 242 sans effet, 0 refusée** — le troisième Set à zéro après OGN et OGS. Les
95 refus d'entrée sont tombés par dix tasks, aucun écarté en silence ; les deux derniers ont demandé chacun une task
entière parce que la carte touchait TOUS les sites d'une mécanique (les révélations depuis un deck pour la 189, les
lecteurs du texte d'un objet pour la 190) — un doublement ou un crochet partiel aurait fait une carte jouable fausse.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` — `#le-texte-deux-fois`, au présent, à
  côté de `#effect-text-applique` ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-texte-double-a-lecran` : un texte présent deux fois ne se voit pas ;
  zéro ligne de JS ;
- `src/Plugin/Riftbound/.agent/database.md` — **rien** : aucun schéma ne monte (la note des attaches est transitoire, le
  registre du tour garde son format) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés ;
  `docs/adr/` : **rien** (aucune décision nouvelle — le ⚖️ n°1 est tranché par la règle) ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
