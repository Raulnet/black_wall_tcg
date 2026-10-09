# Task 156 — Back to Back, Cruel Patron / Commander Ledros / Meditation / Clockwork Keeper, Forge of the Future / Sigil of the Storm / Dr. Mundo, Hidden Blade

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 16 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-24 (plan 25, troisième task)** : les rangs `ogn-206` à `ogn-213`, avec les
**restes nommés** de coûts additionnels (`ogn-044`, `ogn-048`, `ogn-231`) et de recyclage (`ogn-109`,
`ogn-287`) tirés à leur mécanique — la 143 les avait nommés sans les écrire. Part au merge de la 155.

## Le fait — RELEVÉ (main `91f97800`, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Back to Back | 206 | `targeting_effect` | `modifier:determiner:exactly` |
| Cruel Patron | 208 | `unsupported_ability` | `additional_cost:mandatory:kill` |
| Commander Ledros | 231 | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` |
| Meditation | 048 | `unsupported_ability` | `additional_cost:optional:exhaust` |
| Clockwork Keeper | 044 | `unsupported_ability` | `additional_cost:optional:resource:action` |
| Forge of the Future / Sigil of the Storm | 212 / 287 | `unsupported_field` | `recycle.target` |
| Dr. Mundo, Expert | 109 | `unsupported_field` | `recycle.fromZone` |
| Hidden Blade | 213 | `unsupported_field` | `draw.source` |

## 1. Back to Back — « *two friendly units each* » : exactement N cibles (355.14, 355.11.b)

`TargetRequirement` sait « up to N » (`$maximum`, 132) ; il lui faut « exactly N » — deux cibles
distinctes obligatoires, et si une seule unité amie existe le sort n'est pas jouable (355.16, une
offre vraie). `[Reaction]` (813) est écrit.

## 2. Cruel Patron — un coût additionnel OBLIGATOIRE de carte : tuer une unité amie (204.2.a, 428, 356.2)

`CardAdditionalCost` (143) porte des coûts optionnels ; celui-ci est **obligatoire** : sans unité amie
à tuer, la carte n'est pas jouable (204.2.a, 416.3 par analogie — un coût qui ne peut pas être payé ne
l'est pas). La composante désignante (`spend_buff` en coût de la 151 : le joueur nomme l'objet) se
réutilise avec un `kill`.

## 3. Commander Ledros — « *any number* » tuées, et une REMISE par unité tuée (356.2.b, 356.4.f, 204.2)

Un coût additionnel optionnel à **cardinalité libre** (0..N unités amies, `$maximum` sans borne) dont
chaque paiement réduit le coût en Power d'un `[Order]` (356.4.f : une remise peut réduire un coût
additionnel, et ici elle réduit la Power de base). Le total se calcule **avant** le paiement
(357.2 : les coûts non standard se paient dans l'ordre du joueur, mais 356.1.b.3 les totalise au
step 3) — `#le-total-cost` (moteur 15) est le seul site. `[Deflect]` (809) et `[Ganking]` (810) écrits.

## 4. Meditation — « *you may exhaust a friendly unit. If you do, draw 2. Otherwise, draw 1* » (204.2, 414, 413)

Un coût additionnel optionnel dont la **résolution lit s'il a été payé** : deux branches. La 143 a
écrit « if you do » pour `[Accelerate]` (805.1.a, même grammaire) ; ce qui manque est la composante
`exhaust` d'une unité amie désignée, et le `otherwise`. `PendingOptionalCost` porte déjà la réponse.

## 5. Clockwork Keeper — « *you may pay [Calm] as an additional cost. If you do, draw 1* » (204.2, 444)

La forme la plus simple de la famille : une Power d'un domaine nommé en coût optionnel, lue à la
résolution. `RiftboundOptionalBaseCost` / `PendingOptionalCost` la portent presque : le refus
`resource:action` dit que le compilateur n'accepte pas une ressource **avec** une action conséquente.

## 6. Forge of the Future, Sigil of the Storm, Dr. Mundo — recycler DEPUIS et VERS (416, 161.2.b, 108.2)

Trois `recycle` dont la source n'est pas la main : *Forge* « *up to 4 cards from trashes* » (les trashes
de **tous** les joueurs, 108.2.d publiques — une population multi-propriétaire, chaque carte retournant
au deck de son propriétaire), *Sigil* « *one of your runes* » (une rune sur le Board → Rune Deck,
161.2.b), *Dr. Mundo* « *recycle 3 from your trash* » (choix de 3 dans sa trash, ou moins si moins,
359.3.e.11). `recycle.target` / `recycle.fromZone` sont deux champs du même handler. *Forge* porte
aussi un token Recruit à l'entrée (187.1, écrit) et un coût `Kill this` (écrit). *Dr. Mundo* : « *My
Might is increased by the number of cards in your trash* » — un montant dérivé de zone, à vérifier
comme déjà porté par `DerivedAmountShape` (150) sinon nommé.

## 7. Hidden Blade — « *Its controller draws 2* » (413, 411.1, 188)

Le `draw` a pour **source** le contrôleur de la cible tuée, lu **avant** le kill (359.3.f.3 : dernières
informations connues, puisque l'unité a quitté le Board). `draw.source` = « le contrôleur de l'objet de
l'instruction précédente » — un lien entre instructions (359.3.e.14). `[Hidden]` (811) et `[Action]`
(806) écrits.

## Ce qui existe (fichiers)

- `Service/GameSetup/AdditionalCostShape.php`, `Game/Play/CardAdditionalCost.php` (143),
  `PendingOptionalCost.php`, `RiftboundOptionalBaseCost.php`, `RiftboundPaymentSources.php`,
  `#le-total-cost` (moteur 15), `Game/Play/PlayCard.php` ;
- `TargetRequirement::$maximum` (132), `RiftboundTargetChoice` ;
- `EffectExecutor` (`recycle`, `draw`), `Game/Action/Recycle` (à vérifier), `DerivedAmountShape.php` ;
- `Game/Effect/EffectStep` (liens entre instructions, `$onEventObject`).

## Tranches

- **T1** — Clockwork Keeper (n°5), Meditation (n°4), Cruel Patron (n°2) : la famille des coûts
  additionnels, du plus simple au plus contraint.
- **T2** — Commander Ledros (n°3), Back to Back (n°1).
- **T3** — Forge / Sigil / Dr. Mundo (n°6), Hidden Blade (n°7).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (Back to Back y est), `Viktor Champion
  Deck` / `Best Of Ivern Rqutrecht` (Cruel Patron, Hidden Blade, Cull the Weak), `Lux Infinite 1` /
  `Orn Power Nexus 9 Seals` (Forge, Sigil), `Ornn Fire Below The Mountain` / `Yi Proving Grounds`
  (Clockwork Keeper, Meditation — Yi n'était pas montable avant la 33 : le dire s'il ne l'est toujours
  pas), 30 parties chacune, 0 gel, le compte de coûts additionnels payés et déclinés ; `make db-e2e`,
  `make js-e2e`, indices régénérés.

## Sortie attendue

−9 textes OGN (9 impressions), aucun schéma ; la famille `additional_cost` d'OGN fermée
(`mechanics-backlog` le dit).

## Livrée

Worktree `agent-task-156`, commits `Task-156 T1` → `T5`, **opus-moteur**, 2026-09-24.

- **T1** — `Clockwork Keeper` : « *If you do, draw 1* » est une ligne du texte exécutée quand le
  PERMANENT résout (359.2.b, 356.4.f.1) — `CardAdditionalCost::$consequence`, compilée par le `flatten()`
  du compilateur, exécutée par `PlayCard::complete()` après l'entrée sur le Board. `Meditation` : un objet
  ami PRÊT désigné puis épuisé (`ActivationExhaust`, `PlayCard::exhaustForCost()`, 414.4 — l'exemple de la
  règle est ce texte). `Cruel Patron` : un Kill OBLIGATOIRE qui désigne (`ActivationKill` de la task-149) ;
  la carte n'est pas offerte sans unité amie (204.2.a, 402.3). Le namer du coût additionnel EMPRUNTE le
  lecteur de cibles et `flatten()` du compilateur (`AdditionalCostReaders`) : un namer, un lecteur.
- **T2** — `Commander Ledros` : un Kill « *any number* » (355.13, `ActivationKill::$anyNumber`) ; l'arrêt
  de la 1.44 s'ouvre sur une question par candidate, l'entrée `keep` de la 436.1.a arrête ; chaque mort est
  inscrite sur l'item (`additional_kill:{rang}`, schéma **1.64**, [ADR 0095](../adr/0095-schema-1-64-les-objets-tues-pour-payer.md))
  et le site unique du Total Cost multiplie la remise (356.4.f). `Back to Back` : `determiner: exactly` lu
  en plancher ET plafond (355.8), la carte n'est pas offerte à moins de deux candidates.
- **T3** — `Sigil of the Storm` (une rune amie désignée, sous son Rune Deck — `Recycle::runeToRuneDeck()`,
  416.1.b / 161.2.b), `Forge of the Future` (« *from trashes* » — `TargetRequirement::$everyOwner`, chaque
  carte chez son propriétaire, 416.1.c), `Dr. Mundo, Expert` (l'arrêt `trash_choice`, 416.6 — schéma 1.64
  complété ; tout le Trash sans question quand il en porte trois ou moins, 416.4), `Hidden Blade` (« *Its
  controller draws 2* » — `EffectStep::$controllerOfStep`, le contrôleur lu avant la mort et la pioche
  ignorée quand le Kill l'est, 359.3.e.14 / 359.3.e.14.a / 355.10.d).
- **T4** — la mesure, ci-dessous. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Un schéma est monté, et le cadrage n'en attendait aucun** : **1.64** ([ADR 0095](../adr/0095-schema-1-64-les-objets-tues-pour-payer.md))
   porte deux ajouts — les clefs `additional_kill:{rang}` des `choices` d'un item (Ledros : le nombre de
   morts n'est écrit nulle part quand le Total Cost se rechiffre, l'arrêt s'étant refermé avant) et la
   valeur `trash_choice` de `suspendedResolution.stage` (Mundo : aucun arrêt ne demandait une carte d'un
   Trash en résolution). Le schéma CardAst ne bouge pas : **aucun artefact ne change**.
2. **Numéros de règle corrigés** (relus au `grep`) : **355.14** (cité pour « *exactly N* ») est le
   *Splitting* — remplacé par **355.8** (un choix valide par cible) ; **355.11.b** et **355.16** n'en disent
   rien non plus ; **359.3.f.3** (cité pour Hidden Blade) parle des informations d'une DÉCLENCHÉE — la règle
   est **359.3.e.14 / 359.3.e.14.a**, dont l'exemple est `Hidden Blade` lui-même, et **355.10.d** dit que son
   contrôleur n'est pas une cible ; **416.3** (cité pour Cruel Patron « par analogie ») est le recyclage ; la
   règle d'un coût désignant qui ne cible pas est **355.10.c**, et le texte de `Meditation` est l'exemple
   de la **414.4** ; **416.6** (et non 359.3.e.11) est la règle de « *recycle 3 from your trash* » — son
   exemple est `Dr. Mundo` —, avec **416.4** pour « *as many as possible* » et **416.1.c** pour le deck du
   propriétaire. **188** (cité pour Hidden Blade) n'existe pas.
3. **Le compte de la sortie attendue** : « −9 textes OGN » — mesuré **−9** (OGN 61 → 52), et **−11 refusées**
   au total avec deux entrantes non annoncées : `Bonds of Strength` (sfd-151-221, « *two friendly units
   each* ») et `Detonate` (sfd-005-221, « *Kill a gear. Its controller draws 2* »).
4. **La famille `additional_cost` d'OGN n'est PAS fermée** : `Kraken Hunter` (ogn-150-298) reste refusé
   (`additional_cost:optional:spend_buff:cost_modifier`) — « *for each buff you spend* » que la grammaire
   écrit « *for each friendly* » ; le cadrage ne le nommait pas, la task-151 l'avait laissé.
   `mechanics-backlog` le dit.
5. **Deux cartes passent à un refus plus loin** : `Heedless Resurrection` (`play:filter:statComparisons:energy_cost`)
   et `Zaun Punk` (`conditional:then:kill`) — leur coût se lit.
6. **« *Up to 4* » et « *recycle 3* » recyclent un par un** : la 416.5 place les cartes recyclées ensemble dans
   un ordre aléatoire ; ici chacune arrive sous la précédente. Aucune carte ne relit cet ordre.
7. **La forme déclarée de Ledros se chiffre à l'offre au prix de la forme nue** (personne n'est encore mort) :
   une carte payable SEULEMENT en tuant n'est pas offerte — moins que la carte (ADR 0006).
8. **`Yi Proving Grounds` n'est toujours pas montable** (« *has no Champion Legend to place in the Legend
   Zone* ») : la paire `Ornn Fire Below The Mountain` / `Yi` est remplacée par **Ornn / `Lux Proving Grounds`**.
   `Meditation` n'est jouée par aucune liste montable.
9. **Aucune politique CPU ne déclare** un coût optionnel (ADR 0065) : 71 formes `additional` offertes à
   `Clockwork Keeper`, zéro déclarée ; `Ledros` n'est dans aucune liste.

### Hors périmètre, et qui le reste

- `Kraken Hunter`, `Atakhan` (deux remises liées), `Sacrifice` (« *[Mighty]* »), les trois `Bard, Mercurial`
  (« *your legend* »), `Stalking Wolf` (conséquence d'un obligatoire) ;
- `Wild Claw` (« *recycle the rest* » d'un lot banni, `recycle.target` inchangé) ;
- ce qu'un siège CPU DÉCIDE d'un coût optionnel ou d'un « *any number* » (ADR 0065) ;
- deux remontées plateau consignées, zéro JS : `plateau.md#arreter-de-tuer-au-navigateur`,
  `plateau.md#designer-dans-son-trash-au-navigateur`.

<a id="mesures"></a>
## Mesures

<a id="couverture-156"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`758dcd31`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 144 / 643 / 393 | **149 / 649 / 382** |
| refusées OGN / SFD / UNL / VEN | 61 / 107 / 121 / 104 | **52 / 105 / 121 / 104** |

| Carte | avant | après |
|---|---|---|
| `Clockwork Keeper` (ogn-044-298) | `additional_cost:optional:resource:action` | **entre** (T1) |
| `Meditation` (ogn-048-298) | `additional_cost:optional:exhaust` | **entre** (T1) |
| `Cruel Patron` (ogn-208-298) | `additional_cost:mandatory:kill` | **entre** (T1) |
| `Commander Ledros` (ogn-231-298) | `additional_cost:optional:kill:cost_modifier` | **entre** (T2) |
| `Back to Back` (ogn-206-298) | `modifier:determiner:exactly` | **entre** (T2) |
| `Bonds of Strength` (sfd-151-221) | `modifier:determiner:exactly` | **entre**, non annoncée (T2) |
| `Forge of the Future` (ogn-212-298) | `recycle.target` | **entre** (T3) |
| `Sigil of the Storm` (ogn-287-298) | `recycle.target` | **entre** (T3) |
| `Dr. Mundo, Expert` (ogn-109-298) | `recycle.fromZone` | **entre** (T3) |
| `Hidden Blade` (ogn-213-298) | `draw.source` | **entre** (T3) |
| `Detonate` (sfd-005-221) | `draw.source` | **entre**, non annoncée (T3) |
| `Heedless Resurrection` (unl-142-219) | `additional_cost:mandatory:kill` | reste, `play:filter:statComparisons:energy_cost` |
| `Zaun Punk` (sfd-160-221) | `additional_cost:optional:kill` | reste, `conditional:then:kill` |

Aucun artefact CardAst ne change (le code de grammaire n'est pas touché). `mechanics-backlog` : la famille
`additional_cost` garde **Kraken Hunter** pour OGN (`:optional:spend_buff:cost_modifier`), et hors OGN
`Atakhan`, `Sacrifice`, `Stalking Wolf`, les trois `Bard`, `Dragon Roost`, `Square Up`, `Curtain Call`.

<a id="cpu-156"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : rejoué sur le code de `758dcd31` dans ce worktree (les sources seules recopiées, même base).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les entrantes y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 10-20 / 18 622 / 0 | **14-16 / 20 309 / 0** (+1 687 pas) | les DEUX listes jouent `Back to Back` : `modifier:might:increase:this_turn` 196 résolus, une Reaction de plus par fenêtre |
| `Viktor Champion Deck` / `Best Of Ivern Rqutrecht` | 11-19 / 16 809 / 0 | **18-12 / 19 250 / 0** (+2 441 pas) | `Cruel Patron`, `Hidden Blade` (les deux listes) et `Back to Back` : `kill` 78 → **179**, `draw` 106 → **207**, 714 → **1 090** cartes jouées |
| `Lux Infinite 1` / `Orn Power Nexus 9 Seals` | 9-21 / 30 132 / 0 | **17-13 / 31 656 / 0** (+1 524 pas) | `Forge of the Future`, `Sigil of the Storm` (les deux listes) : `recycle` **184** résolus (0 avant) |
| `Ornn Fire Below The Mountain` / `Lux Proving Grounds` | 5-25 / 19 900 / 0 | **6-24 / 22 145 / 0** (+2 245 pas) | `Clockwork Keeper` : **71** formes `additional` offertes, **0** déclarée (écart n°9) ; `Back to Back` côté Lux |

**0 gel sur 120 parties.** La paire du cadrage `Ornn` / `Yi Proving Grounds` ne se monte pas (écart n°8).
Trois basculements (Lux/Garen, Viktor/Ivern, Lux Infinite/Orn) sont le résultat et non un défaut : chacun
tient à des cartes que les deux sièges jouent désormais.

<a id="e2e-156"></a>
### Le plateau pré-monté que le changement a périmé — `attaque-cible`

`make db-e2e` a refusé `attaque-cible` (graine 4, `Garen` / `Lux`) au pas 51 : le siège CPU joue
désormais `Back to Back` en Reaction, donc une Chain attend la Priority du siège humain. La réparation
est des **gestes de plus**, jamais une re-dérivation : la graine reste 4, le script gagne **cinq**
`chain:pass_priority`, et le checkpoint passe de trois candidates à **deux** (`p1:ogn-087-298:0`,
`p1:ogn-210-298:1`) — le parcours n'exige que « plus d'une » (355.10.d.2). Les sept autres scénarios
passent sans bouger. Le scénario monte **371** pas (431 avant, chiffre du docblock de `session-attack-target.spec.js` remesuré).

<a id="batteries-156-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 768 tests, OK** (3 notices PHPUnit préexistantes) — 3 753 avant ; `make test-suites-check` vert |
| `make stan`, `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed**, après la réparation d'`attaque-cible` |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound`, `make check-anchors` | verts ; `make moteur-index`, `make rules-index GAME=riftbound` (144 citations vers un numéro inexistant, inchangé), `make adr-index`, `make measures-index` régénérés |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#dans-son-trash` (neuve) ;
- `…/10-ciblage.md` — `#exactement-n`, `#recycler-une-cible` (neuves) ;
- `…/14-couts-additionnels.md` — `#tuer-ou-epuiser`, `#la-consequence-dun-permanent`, `#tuer-autant-quon-veut` (neuves) ; « Ce qui reste refusé porte son nom », réécrit au présent ;
- `…/16-grain-du-refus-et-declenchements.md` — `#le-controleur-de-lobjet-tue` (neuve) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.64** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — deux remontées consignées : `#arreter-de-tuer-au-navigateur`, `#designer-dans-son-trash-au-navigateur` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
