# Task 191 — Le reliquat d'UNL (1/3) : les liaisons entre pas, et les coûts

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, sur la section
[`#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert)
de la 187 (`main` `fff71b2e` : 208 / 909 / 221, **UNL 27 impressions refusées / 22 noms**, 43 / 218 / 27). Première
des trois tasks de reliquat, **regroupées par mécanique** et non par rang (décision Raulnet, 2026-10-06) ; part au
merge de la 187. Règles des plans 27 et 29 inchangées : code générique, numéros **relus dans le texte** au
`grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa
raison et son coût, ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5.

Cette task prend **les deux familles les moins chères** de la 187 — les liaisons entre pas que la grammaire perd
(groupe 3) et les coûts additionnels ou alternatifs (groupe 1), hors `Jhin` (une seconde forme de l'action de jeu,
écran compris : 193). La raison et le coût de chaque carte sont ceux que la task qui l'a laissée a nommés ; ils sont
**relus** ici, pas réécrits.

## Le fait — RELEVÉ (main `fff71b2e` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Square Up | 17 | `additional_cost:repeat:discard` | 179 | **une tranche** : joindre `CardAdditionalCost` à l'offre du `[Repeat]` |
| Forgotten Signpost | 45 | `activated_cost:exhaust:not_self` | 180 | une tranche de grammaire (la liaison du coût), une de moteur |
| Ivern, Nurturer ×2 | 51 | `conditional:event_occurred:reveal` | 180 | une tranche de grammaire (la condition liée à la carte révélée), une de moteur (« do this ») |
| Heedless Resurrection | 142 | `play:filter:…:than_the_designated` | 183 | borner la cible par les unités tuables, puis le Kill par la cible (355.16) |
| Undying Loyalty | 168 | `cost_modifier:condition:unrecorded` | 185 | une condition liée en avant (CardAst), une remise lisant la cible figée (356.4.b) |
| Death from Below | 186 | `conditional:comparison:stat:might:target_binding` | 186 | la Might du tué notée avant le Kill ; rejouer depuis le Trash un sort encore sur la Chain |
| Curtain Call | 182 | `additional_cost:repeat:instances` | 186 | une offre en combinaisons de N `[Repeat]` (820.1.c.2, 820.3) ; un mode par exécution contraint |
| Syndra, Transcendent | 146 | `grant_keyword:repeat` | 184 | capturer « [2][Chaos] » ; un `[Repeat]` accordé par une passive du Board à une carte en MAIN (366.2.a) |

Huit textes, neuf impressions. Aucune liste de référence ne joue l'une d'elles sauf `Forgotten Signpost` (aucune),
`Square Up` (Vi Champion Deck), `Syndra` (aucune) — relever au lancement.

## 1. Les liaisons entre pas (groupe 3 de la 187) — 355.16, 357.2, 387.1, 388.1, 359.3.f.4

Trois cartes butent sur **le même manque** : un pas qui doit lire ce qu'un pas antérieur a désigné ou produit —
l'unité épuisée pour payer (`Forgotten Signpost`), la carte révélée par cette résolution (`Ivern, Nurturer`), la Might
de l'unité tuée (`Death from Below`). Le CardAst écrit ces renvois comme un `choose` neuf, un fait du tour ou un rien ;
le moteur ne peut pas les deviner sans rendre la carte **fausse**. L'écrire une fois : **une liaison de pas dans
l'artefact** (le rang du pas source, ce qu'on lit de lui — la désignation, la carte, une stat notée avant l'action),
et un lecteur dans `EffectStep`. `Heedless Resurrection` et `Undying Loyalty` sont la liaison **en avant** (un pas lit
la cible d'un pas postérieur) : la 355.16 — « *a choice may be bounded by another* » à relire — borne le premier
choix par le second ; c'est ce que `boundRank()` de la 182 fait pour Repulse.

- **Square Up** (820, 356.2.b) : le chemin le plus court — un `[Repeat]` dont le coût est une défausse passe par
  `CardAdditionalCost`, et l'offre `#au-plus-un` apprend à joindre les deux ; la carte défaussée est choisie au
  paiement, « when you discard me » part (178).
- **Forgotten Signpost** (377.1, 414, 355.10.c) : le coût désigne (étape 4) ; l'effet déplace une **autre** unité vers
  le lieu de l'unité désignée — `TargetExclusion` (132) et la liaison.
- **Ivern, Nurturer** (424.1, 387.1, 388.1, 426.1.c) : la condition sur la carte révélée **par cette résolution**, puis
  « do this: » en Reflexive Trigger (162) — la 186 l'a laissé « exécuté au rang » pour Alpha Strike (écart n°3) ;
  l'écrire ici en Pending (388.1), pour les deux.
- **Heedless Resurrection** (356.2.a.1, 357.2.a, 206) : la cible du Trash bornée par les unités amies tuables, puis le
  Kill borné par la cible choisie (355.16, dans les deux sens).
- **Undying Loyalty** (356.4.b, 357) : la remise lit le tag de la cible figée à l'étape 3.
- **Death from Below** (355.9.b, 359.3.f.4, 390.3.a, 366.1) : la Might notée **avant** le Kill ; puis « *you may play
  this from your trash for [A]* » — le sort est encore sur la Chain quand l'offre se fait : relire 390.3.a (où va un
  sort en fin de résolution) et poser l'offre **après** son départ au Trash (la frame parquée, ADR 0070), ou refuser
  nommément si la règle ne le permet pas.

## 2. Les `[Repeat]` (groupe 1 de la 187) — 820.1.c.2, 820.1.c.3, 820.2.a, 820.3, 820.4, 366.2.a

- **Curtain Call** : trois instances payables séparément (820.1.c.2) → une **offre en combinaisons** (2³ − 1 formes
  payantes, chacune un identifiant d'action — relever ce que l'offre sait déjà de `[Repeat]` ×1, 42 / 171), une
  exécution de plus par instance payée (820.3), et des modes **contraints par exécution** (« *you haven't already
  chosen* » : `modeRestriction: unrecorded`, 355.3 — le compte des modes choisis par item, `RiftboundTargetChoice`
  de la 190 sait compter contre `TextCopies` ; ici contre les exécutions).
- **Syndra** : capturer le coût dans l'artefact (grammaire), puis un **mot-clef accordé à une carte en main** par une
  passive du Board sous condition (« *while I'm in a showdown* », 308.1) — l'offre et le paiement lisent une seconde
  source de `[Repeat]` (366.2.a : s'applique d'où la carte se joue ; 820.4 : avoir Repeat est une caractéristique).
  `Kennen` (VEN 198, `[Flow]` accordé à un sort au Trash) suit le même chemin : l'écrire pour X mot-clef à coût.

## Ce qui existe (fichiers)

- `EffectStep`, `TargetRequirement` (`boundRank()` 182, `TargetExclusion` 132, `$awayFromSource` 183) ;
- `CardAdditionalCost`, `AdditionalCost::Repeat` (42, 171), `RiftboundPlayableCard` `#au-plus-un` ;
- `ReflexiveTriggerInstruction` (162), `PoolSelection` (136), `RevealFromDeck` (189) ;
- `foldPaidCostCondition` (169), `PaidCostChoiceShape` (183), `CostModifier` (168) ;
- `RiftboundTargetChoice` (190), `modeRestriction` (CardAst 2.153), `AlternatePlayCost` (179), la frame parquée (ADR 0070) ;
- `KeywordsResolver`, `TextCopies` (190).

## Tranches

- **T1 — la liaison de pas** : Forgotten Signpost, Ivern (avec le « do this » en Pending), Death from Below (la
  Might notée) ; Square Up.
- **T2 — les liaisons en avant** : Heedless Resurrection, Undying Loyalty ; Death from Below (le rejeu).
- **T3 — les `[Repeat]`** : Curtain Call, Syndra.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » graine par graine
  (référence Lux Proving Grounds / Garen Proving Grounds : 12-18 / 21 614 / 1 284, série
  `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique attendu),
  `Vi Champion Deck` / Garen (Square Up) ; les textes qu'aucune liste ne joue ont une partie scénarisée ; 0 gel.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, playbooks ; le relevé d'UNL
  restant pour la 192.

## Sortie attendue

−8 textes UNL (9 impressions) : UNL 27 → ~18. Schéma possible (une stat notée avant une action, sur l'item) — un
numéro, un ADR (prochain : **0120**). Aucun ⚖️ : chaque carte suit une règle lue et un coût déjà nommé.

## Livrée

Worktree `agent-aff986676ee182915` (branche `worktree-agent-aff986676ee182915`), **opus-moteur**, 2026-10-08, sur `main`
`45277d65` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `45277d65` avant toute chose).
**Cinq impressions d'UNL entrent sur les neuf du cadrage (quatre textes sur huit) : UNL refusées 27 → 22**, et une carte
de RAD entre par le même code (`Invigorating Bloom`) ; couverture 208 / 909 / 221 → **210 / 913 / 215**
([`#couverture-191`](#couverture-191)). Schéma d'état **1.84** ([ADR 0120](../adr/0120-schema-1-84-la-liaison-de-pas.md)) ;
CardAst **2.169**, quatre artefacts réécrits par la grammaire (`Forgotten Signpost`, `Ivern, Nurturer` ×2, `Alpha Strike`).
Commits `85a8ef82` (T1-T2), puis T4-T5. **Quatre textes gardent un refus nommé** — `Death from Below`, `Undying Loyalty`,
`Curtain Call`, `Syndra, Transcendent` ([`#ecarts-191`](#ecarts-191)).

- **T1 — la liaison de pas.** `StepBinding` (`Game/Effect/`) porte le rang source et ce qu'on y lit, et se lit en un
  endroit : l'objet d'un COÛT a le rang `StepBinding::PAID_COST` (−1, avant le premier pas, `#le-rang-du-cout`), que la
  table des désignations d'une résolution porte — la destination d'un Move, une exclusion, un plafond de coût le lisent
  sans une ligne de plus ; la carte RÉVÉLÉE par un rang (`ChainItem` `#la-carte-revelee`) et la Might NOTÉE
  (`#la-might-notee`, 1.69) se lisent par le même lecteur. **`Forgotten Signpost`** : « *the unit you exhausted to pay for
  this ability* » est lié à l'objet du coût par la grammaire (`PaidCostBinding`, la liaison `paid_exhaust_1` posée sur la
  cible du coût, aucun `choose` neuf, « *a different unit* » l'exclut) ; l'Exhaust désignant d'une activée se lit (414.4) ;
  la cible exclut l'objet du coût À L'ENVERS — la population du coût exclut la cible du rang, et la clause de la cible
  porte celle du coût (355.16, `RiftboundEffectCompiler` `#la-cible-et-le-cout`) ; `PlayCard::exhaustForCost()` et
  `killForCost()` notent l'objet payé (`ChainItem` `#lobjet-du-cout`). **`Ivern, Nurturer` ×2** : « *if you revealed X* »
  qui suit le « *you may reveal … from among them* » de la même séquence devient un `matches_filter` sur la liaison du lot
  (CardAst 2.169), « *do this:* » est marqué `doThis` (387.1), et le corps devient un item Pending (388.1) dont la branche
  se choisit par les tags de la carte révélée (`ReflexiveTriggerInstruction` `#les-tags-du-revele`,
  `RiftboundEffectCompiler` `#do-this-sur-le-revele`) ; `PlayCard::takeRevealed()` note la carte. **`Square Up`** : un
  `[Repeat]` UNIQUE à coût non standard se déclare par la clef des coûts de carte (`additional`, la défausse posée au
  paiement), et le compilateur répète l'item quand elle est déclarée (`AdditionalCostShape` `#repeat-par-le-cout-de-carte`,
  `RiftboundEffectCompiler` `#repeat-paye`).
- **T2 — les liaisons en avant.** **`Heedless Resurrection`** : le plafond « *no more Energy and no more Power than the
  killed unit* » se lit sur l'objet du coût (`TargetRequirement` `#au-plus-le-cout-du-designe`), le Kill est borné en
  retour par la cible choisie (`#au-moins-le-cout-du-designe`), et la clause de la cible porte celle du Kill — la 355.16
  tenue dans les deux sens (`RiftboundEffectCompiler` `#la-cible-bornee-par-le-tue`), l'arrêt du coût lisant la table
  figée de l'item (`RiftboundActivationCostChoice::outstanding()`, `ChainItem::firstDesignationByRank()`).
- **T3 — les `[Repeat]`** : aucun code ; `Curtain Call` et `Syndra` gardent leur refus (écarts n°4 et n°5).
- **T4 — la mesure** ([`#cpu-191`](#cpu-191)).
- **T5 — la documentation**, et [le relevé d'UNL restant](#unl-restant-191) pour la 192.

<a id="ecarts-191"></a>
### Écarts au cadrage, nommés

1. **Un commit de code et non trois** : T1 et T2 partagent le compilateur, la vue des cibles et le fichier de test ; T3
   n'a pas de code. `85a8ef82` porte les deux tranches.
2. **`Death from Below` n'entre pas** (`conditional:comparison:stat:might:target_binding`, inchangé). La Might notée a son
   lecteur (`StepBinding::notedMight()`) mais n'est pas posée : le second chantier ne se résout pas par la règle. « *you
   may play this from your trash for [A]* » s'exécute PENDANT la résolution du sort (359.3.f.2 : vérifié à l'exécution),
   et le sort est alors sur la Chain — il n'est placé au Trash qu'une fois exécuté (351.2, 108.2.b). La 390.3.a, relue,
   parle des « *then recycle it / then banish it* » qu'une capacité liée pose sur un item, pas du moment où un sort
   rejoint le Trash : aucune règle ne laisse différer l'offre après son départ. La rendre jouable demanderait soit une
   lecture que le document ne porte pas, soit d'exécuter le texte comme un Kill seul — FAUX. Coût : une décision de
   lecture avant toute ligne.
3. **`Undying Loyalty` n'entre pas** (`cost_modifier:condition:unrecorded`, inchangé) : « *if you choose a Bird, Cat,
   Dog, or Poro* » porte sur la cible d'un pas POSTÉRIEUR — un nœud CardAst lié en avant (la grammaire la journalise et la
   perd, `DynamicCostReductionParser`), puis une remise que `CostResolver` évalue avec l'item à l'étape 3 (356.4.b) ; à
   l'offre (en main) aucune cible n'est choisie, donc le prix offert serait le nu. Non écrit dans cette task ; coût
   inchangé : une tranche de grammaire et une de moteur.
4. **`Curtain Call` n'entre pas** (`additional_cost:repeat:instances`, inchangé) : l'offre en combinaisons de N `[Repeat]`
   (820.1.c.2, 820.3 — sept formes payantes) et le mode par exécution que « *you haven't already chosen* » contraint
   (`modeRestriction: unrecorded`, 355.3) ne sont pas écrits. Coût inchangé.
5. **`Syndra, Transcendent` n'entre pas** (`grant_keyword:repeat`, inchangé) : la grammaire perd toujours « *[2][Chaos]* »
   (`grantedCost: null`), et l'offre ne lit `[Repeat]` que sur la carte jouée ou sur une fenêtre du tour (`CostResolver`
   `#un-repeat-accorde`) — une passive du Board qui accorde un mot-clef à coût à une carte en MAIN (366.2.a, sous « *while
   I'm in a showdown* », 308.1) demande que `Game/` lise une passive compilée, ce que `CostResolver` ne fait pas. Un sort
   qui imprime déjà un `[Repeat]` en recevrait une seconde instance : c'est l'offre en combinaisons de `Curtain Call`.
   `Kennen, Storm of Shuriken` (VEN, `grant_keyword:flow`) suit le même chemin.
6. **`Alpha Strike` : « *do this* » n'est PAS posé en Pending** (écart n°8 de la 186, maintenu) : la grammaire marque
   désormais `doThis` sur son `for_each` (2.169), et le moteur exécute toujours le gain au rang. Un Reflexive Trigger créé
   par un SORT demande une adresse d'item sur une capacité `spell_effect` — l'item survit au départ du sort au Trash —, que
   `reflexiveBranchAt()` (`compileAbility()`) et le poseur de branches ne connaissent que pour une capacité. Une réponse
   entre deux gains d'XP n'a pas de fenêtre : moins que la règle, aucune liste ne joue la carte.
7. **`Invigorating Bloom` (RAD) entre par le code générique** (« *Exhaust a friendly [Mighty] unit, [E]: Draw 1* », la
   composante de `Forgotten Signpost`) : RAD est un Set partiel non vérifié que cette task ne touche pas, et la carte n'est
   écrite exprès nulle part. RAD 6 / 42 / 100 → 6 / 43 / 99.
8. **Le « do this » d'`Ivern` relit le rang du pas qui révèle, pas une liaison inscrite** : le compilateur fond « *reveal a
   unit from among them and draw it* » dans un seul pas (`amongRequirement`, 424.4.a) sans inscrire la liaison du lot ; le
   rang lu est celui de ce pas, que `PlayCard::takeRevealed()` note.
9. **Les numéros relus** : la **355.16** (son exemple est la forme de `Heedless Resurrection`) ; la **357.2** et la
   **357.2.a** ; la **355.10.c** ; la **414.4** ; la **387.1**, **387.2** et **388.1** ; la **424.1** et la **424.4.a** ;
   la **820.1.c.1**, **820.1.c.2**, **820.3**, **820.4** ; la **366.2.a** ; la **351.2** et la **108.2.b**. La **377.1**
   citée pour `Forgotten Signpost` reconnaît une capacité activée et ne dit rien du coût : la règle qui décide est la
   357.2. La **390.3.a** ne dit pas où va un sort en fin de résolution (écart n°2). La **426.1.c** est tenue par le Buff
   existant. 42, 171, 132, 162, 136, 189, 169, 183, 168, 190, 179, 178, 182, 185, 186 et 187 sont des numéros de TASK.
10. **Le relevé des listes** corrige le cadrage (« *aucune sauf …* ») : `Square Up` (Vi Champion Deck), `Ivern, Nurturer`
    (Best Of Ivern Rqutrecht), `Heedless Resurrection` (Endless Jinx, Baron Do Mf Things), `Kennen, Storm of Shuriken`
    (deux listes VEN) ; aucune liste ne joue `Forgotten Signpost`, `Syndra`, `Undying Loyalty`, `Curtain Call` ni
    `Death from Below`.
11. **Un gel trouvé par la mesure, corrigé** : le Kill de `Heedless Resurrection` payé, la clause de la cible portait
    encore la population du coût (355.16) — l'unité tuée partie, la carte cessait d'être « jouable » à la relecture de
    l'item Pending (`RiftboundPlayableCards::pending()`), et rien ne l'achevait alors que le pool couvrait. La population
    d'un coût ne contraint plus une fois le coût payé (`TargetRequirement` `#la-population-dun-cout`) ; une assertion
    le tient dans `UnleashedRemainderBindingsAndCostsTest`.

<a id="mesures"></a>
## Mesures

<a id="releve-191"></a>
### Le relevé d'entrée — `main` `45277d65`, avant toute ligne de code

`make effects-coverage` : **208 / 909 / 221** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 100, SFD 45 / 243 / 0, **UNL 43 / 218 / 27**, VEN 21 / 122 / 94. Les neuf
impressions du cadrage sont refusées sous les noms du cadrage, à l'identique.

<a id="couverture-191"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`45277d65`) | 208 | 909 | 221 |
| après | **210** | **913** | **215** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 100 | **6 / 43 / 99** |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 43 / 218 / 27 | **45 / 221 / 22** |
| VEN | 21 / 122 / 94 | 21 / 122 / 94 |

Comparaison carte à carte des deux `var/set-coverage.json` : **6 lignes changent** — `Square Up` et `Heedless
Resurrection` (avec effet), `Forgotten Signpost` et `Ivern, Nurturer` ×2 (sans effet : une activée, une déclenchée),
`Invigorating Bloom` (RAD, sans effet). Aucune autre. Artefacts CardAst : **4** diffèrent de la base après canonisation
des liaisons (`unl-045-219`, `unl-051-219`, `unl-051a-219`, `unl-192-219`), aucun autre.

<a id="cpu-191"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code final (`85a8ef82` + le correctif de T4, écart n°11), « avant » REJOUÉ dans le worktree sur le code
de `45277d65` (`git checkout 45277d65 -- src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast
src/Plugin/Riftbound/Resources/Schema`, `cache:clear`, artefacts et index régénérés, puis `git checkout HEAD -- …` et
régénération), base de la stack du worktree. Graine par graine : la série des demi-tours (`Par graine`) ; les gestes
`play:` des cartes de la task relus dans `session_decisions` (les 150 parties « après »).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence | aucune carte de la task |
| Vi Champion Deck | 10-20, 18 661, 950 | **13-17, 18 750, 963** | 2, 7, 12, 18, 20, 21, 23, 27, 30 (neuf) | `Square Up` jouée sur 21 graines ; les neuf déplacées en sont toutes — la forme répétée (défausse) et l'Assault 4 changent des Combats |
| Best Of Ivern Rqutrecht | 5-25, 15 884, 947 | **9-21, 16 990, 1 019** | 2, 7, 8, 11, 13, 14, 17, 18, 19, 25, 30 (onze) | `Ivern, Nurturer` jouée sur 29 graines sur 30 ; le Buff Pending part quand la carte révélée est un Bird, Cat, Dog ou Poro |
| Baron Do Mf Things | 27-3, 21 184, 913 | **26-4, 21 772, 962** | 1, 14, 15, 16, 17, 20, 29 (sept), dont une victoire → défaite | `Heedless Resurrection` jouée sur 16 graines ; les sept déplacées en sont toutes |
| Endless Jinx | 10-20, 19 840, 1 012 | **10-20, 20 798, 1 096** | 5, 6, 15, 26, 28, 29 (six), bilan inchangé | `Heedless Resurrection` jouée sur 20 graines ; les six déplacées en sont toutes |

**0 gel sur 300 parties** du code final (150 avant, 150 après ; « Terminées 30/30 » et « sans gagnant : 0 » partout).
Une première passe « après » sur `85a8ef82` a GELÉ sur `Baron Do Mf Things` (graine 1) et `Endless Jinx` (graine 5) :
« *Rule 444: seat 0 is a CPU seat and left a Pending Chain Item nothing can pay* » — corrigé avant la mesure publiée
(écart n°11). `Forgotten Signpost`, `Syndra`, `Undying Loyalty`, `Curtain Call`, `Death from Below` et `Invigorating
Bloom` ne sont dans aucune paire de référence : `Forgotten Signpost` a sa partie scénarisée
(`UnleashedRemainderBindingsAndCostsTest`), comme `Ivern`, `Square Up` et `Heedless Resurrection`.

<a id="gardes-191"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 189 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 186 à l'entrée, +3 (`UnleashedRemainderBindingsAndCostsTest`, quatre parties scénarisées ; le test de `Heedless Resurrection` de la 183 devient une entrée) ; recensements tenus à jour (`RiftboundPlayableCardsTest` : listes jouables +`Forgotten Signpost`, +`Invigorating Bloom`, +`Square Up` avec une cible, famille composée 22 → 24 entrées ; `RiftboundActivationWindowsTest` +`Forgotten Signpost` ; `RiftboundAdditionalCostShapeTest` 3 → 2 ; `RiftboundRepeatKeywordTest`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 189 = somme des suites) |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; `MOTEUR_INDEX`, l'index des ADR (0120) et `.agent/mesures.md` régénérés |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e-full` | **99 passed** (24,0 min, `@long` compris), aucun rouge |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="unl-restant-191"></a>
## Ce qu'UNL laisse ouvert après la 191 — le cadrage d'entrée de la 192

**22 impressions refusées sur 288, 18 noms.** Celles de la 192 et de la 193 sont inchangées (leurs raisons et leurs coûts
sont ceux de [`#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert)) ;
les quatre de cette task qui n'entrent pas sont en tête, avec la raison relue ici ([`#ecarts-191`](#ecarts-191)).

| Carte | Refus | Task | Raison / coût |
|---|---|---|---|
| `Death from Below` (186) | `unsupported_node: conditional:comparison:stat:might:target_binding` | à trancher | le rejeu « *from your trash* » pendant la résolution, le sort étant sur la Chain (351.2) — une lecture à trancher avant toute ligne (écart n°2) |
| `Undying Loyalty` (168) | `unsupported_node: cost_modifier:condition:unrecorded` | 192 ou 193 | un nœud CardAst lié en avant, une remise lue avec l'item à l'étape 3 (écart n°3) |
| `Curtain Call` (182) | `unsupported_ability: additional_cost:repeat:instances` | 193 | l'offre en combinaisons, le mode par exécution (écart n°4) |
| `Syndra, Transcendent` (146) | `unsupported_keyword: grant_keyword:repeat` | 193 | le coût capturé, une passive du Board lue par l'offre, les combinaisons (écart n°5) |
| `Call to Battle` (101) | `unsupported_effect: move:to:battlefield:chosen` | 192 | inchangé |
| `Maduli the Gatekeeper` (144) | `unsupported_node: conditional:comparison:right:stat_ref` | 192 | inchangé |
| `Moonfall` (198) | `targeting_effect: choose:unrecorded_restriction` | 192 | inchangé |
| `Smoke and Mirrors` (83) | `targeting_effect: choose:unrecorded_restriction` | 192 | inchangé |
| `The List` (138) | `unsupported_node: name_tag` | 192 | inchangé |
| `Deceiver` ×3 (199, 235) | `unsupported_node: optional:discard:suspends` | 192 | inchangé |
| `Iascylla` (50) | `unsupported_node: delayed:applied:suspends:move` | 192 | inchangé |
| `Jhin, Meticulous Killer` ×2 (89) | `unsupported_ability: static:cost_gated` | 193 | inchangé |
| `Dancing Grenade` (20) | `unsupported_effect: play:source:controller_of_binding` | 193 | inchangé |
| `Bone Skewer` (139) | `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 193 | inchangé |
| `Cursed Sarcophagus` (148) | `unsupported_field: banish.fromZone` | 193 | inchangé |
| `Lotus Trap` (13) | `unsupported_effect: double:attribute:none` | 193 | inchangé |
| `Zilean, Time Mage` (86) | `unsupported_ability: replacement:card_played` | 193 | inchangé |
| `Elder Dragon` ×2 (118) | `unsupported_ability: static:lethal_damage_override` | 193 | inchangé |

Somme : 18 noms, 22 impressions (`Deceiver` ×3, `Jhin` ×2, `Elder Dragon` ×2). La 192 garde son cadrage ; ce qu'elle peut
réemployer est la liaison de pas — « *the destination of the first Move noted for the second* » (`Call to Battle`) et
« *at a different location* » (`Smoke and Mirrors`) lisent un rang antérieur comme `StepBinding` le fait.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — deux sections au présent : `#la-liaison-de-pas` (le rang source
  et ce qu'on y lit, l'objet d'un coût au rang `PAID_COST`) et `#la-cible-et-son-cout` (la 355.16 entre une cible et
  l'objet d'un coût) ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.84** de la table des versions (ADR 0120).
- `docs/adr/0120-schema-1-84-la-liaison-de-pas.md` — la décision du schéma ; l'index des ADR régénéré.
- `docs/rules-citations.md` — régénéré en dernière écriture.
