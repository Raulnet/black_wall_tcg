# 3.1 — Le relevé de la relecture indépendante du CardAst

Relecture faite le 2026-12-04 par un agent qui n'a pas écrit le compilateur, sur les 154 artefacts produits par
`make cyberpunk-ast-generate` au commit `fd114f01e` (154 compilés, 0 refusé par le schéma). Chaque carte a été lue
d'abord dans son texte (`official_rules_text_en`), puis comparée à son artefact. Le code du compilateur et ses tests
n'ont pas été lus. La fiche : [3.1](3.1-la-relecture-independante-du-cardast.md).

## Le compte

| | cartes |
|---|---|
| cartes à texte relues | **151** (3 sans texte : `david-martinez-built-different`, `rebecca-having-a-moment`, `guts-rebecca-s-carnage` — leurs images ne portent effectivement aucun texte de règle) |
| **justes** | **135** |
| **avec écart** | **14** |
| **en doute** | **2** |

| classe | écarts | cartes |
|---|---|---|
| faux | 4 | 003 Johnny Silverhand (Legend), 134 Nocturne OP55 N1, 037 Kerry Eurodyne (Legend), 073 Jackie Welles (Legend) |
| perdu | 1 | 002 Dexter DeShawn (Unit) |
| douteux | 2 | 032 Gunpoint Diplomacy, 067 Cyberpsychosis |
| de forme | 12 | 001 Viktor Vektor (Legend), 046 Hanako Arasaka (Unit), 054 Sketchy Ripper, 137 Three Mouths ×2, 044 Caliber, 051 Offduty Malfini, 135 Pyramid Song, 138 Towerfall, 108 Judy Álvarez (Legend), 032 Gunpoint Diplomacy, 067 Cyberpsychosis |

Une carte en doute porte aussi un écart de forme ; elle est comptée en doute. Les contrôles transverses ajoutent
**cinq écarts de forme** au dictionnaire, hors du compte par carte.

## Les écarts, par classe

### Faux

**F1 — un coût modifié rangé parmi les effets résolus.** Un coût se paie à l'activation ou au jeu (10.19.1, 11.1),
pas pendant la résolution (10.2).

- **003 Johnny Silverhand — Rocking Renegade** (Legend). Texte : « 2 €$, {Spend} A friendly Unit can attack spent
  rival Units the turn it's played. If it's a ROCKER Unit, also give it +2 power this turn. This effect costs -1 €$
  for each friendly Gig with 8+ value. » Artefact : `cost: {eddies: 2, spend: true}`, puis en troisième effet
  `{verb: cost, actor: {ref: this, types: [effect]}, costChange: {value: -1}, forEach: …}`. La réduction modifie le
  coût d'activation ; l'artefact la place après le paiement, dans ce qui se résout, et `cost.eddies` reste à 2.
- **134 Nocturne OP55 N1** (Program). Texte : « If your fixer area is empty, play this Program for 1 €$. Choose one
  effect. » Artefact : ligne `program_effect`, premier effet `{verb: play, target: {ref: this}, amount: {value: 1}}`
  avec la condition `empty`, puis le choix. Le coût alternatif s'applique quand on joue la carte depuis la main ;
  l'artefact le résout comme le premier geste du Program. La même phrase sur **104 We Gotta Live Together** (« If a
  Rival controls at least 2 more Gigs than you, play this Program for 3 €$. ») est une ligne `persistent` à part :
  deux formes identiques compilées différemment, parce que celle de Nocturne partage son paragraphe. Accessoirement,
  « your » de « your fixer area » n'est porté par aucun champ de la condition (`test: empty, zone: fixer_area`).

**F2 — un « may » perdu sur le second verbe d'une coordination.**

- **037 Kerry Eurodyne — Axe, Attitude, Audience** (Legend). Texte : « When you roll in a Gig from your fixer area,
  you may ignore the result and reroll it once. » Artefact : `{verb: ignore, modality: may}` puis
  `{verb: reroll, target: {ref: it}, frequency: once}` — sans `modality`, sans `link`. Lu tel quel, la relance est
  impérative et ne dépend pas d'avoir ignoré le résultat ; la carte dit que les deux gestes forment un seul choix
  facultatif (ADR 0522, ADR 0523 : on garde le résultat, ou on l'ignore et on relance). Sur 119 Misty Olszewski, la
  coordination « add it to your hand and ready 1 Eddie » propage bien sa condition au second verbe : le « may »
  ici ne l'est pas.

**F3 — un « instead » mal attaché, un paiement dont rien ne dépend.**

- **073 Jackie Welles — Mama's Favorite** (Legend). Texte : « If a friendly Unit would be defeated, you may pay 1 €$
  to defeat this Legend instead. » Artefact : `{verb: pay, amount: 1, modality: may}` puis
  `{verb: defeat, target: {ref: this, types: [legend]}, link: instead}`, chacun avec la condition `would` défaite.
  `link: instead` dit (README du compilateur) que l'instruction remplace **la précédente**, ici le paiement ; et
  défaire la Legend n'est lié au paiement par aucun `if_you_do`. La carte dit : si tu paies, la Legend est défaite
  **à la place de l'Unit**. Comparer avec 042 Alt Cunningham — Mother of Daemons, où le remplacement facultatif payé
  est bien lié (`modality: may` puis `link: if_you_do`).

### Perdu

**P1 — la marque « + » d'un seuil.**

- **002 Dexter DeShawn — One Last Chance** (Unit). Texte : « {Defeated} If your ☆ (Street Cred) differs from a
  Rival's by 10+, draw 2. » Artefact : `{test: compare, comparison: differs, value: 10, left: …, right: …}`.
  `N+` veut dire « N ou plus » (ADR 0541) ; ailleurs il est lu `ge` (« 8+ value », « power 5+ »). Ici aucun champ ne
  dit « 10 ou plus » : `differs` est une entrée `defined: false` du dictionnaire, et un consommateur ne distingue pas
  « d'exactement 10 » de « d'au moins 10 ».

### Douteux

Les deux lectures sont écrites ; rien n'est tranché. Elles sont reprises en questions dans la fiche.

- **032 Gunpoint Diplomacy** (Program), option « The next time this Unit attacks this turn, it may attack ready
  Units. » Artefact : un nœud `delayed` (`next_time_this_turn`, événement `attack`) dont l'effet est
  `{verb: attack, target: ready Units, modality: may}`.
  - Lecture A : une **permission** valable pour sa prochaine attaque de ce tour, qui s'applique au choix de la cible
    (9.3.2.3) ; l'Unit peut alors déclarer une attaque contre une Unit ready.
  - Lecture B : un **déclencheur différé**, comme l'artefact l'écrit ; mais un effet déclenché par l'attaque devient
    pending après la déclaration (9.5, 11.25.2), donc après le choix de la cible, et la permission arriverait trop
    tard pour servir.
- **067 Cyberpsychosis** (Program). Texte : « If that Unit steals or fights, defeat it at the end of this turn. »
  Artefact : `{verb: defeat, target: {ref: it}, duration: end_of_this_turn}` avec la condition
  `event: {verbs: [steal, fight], actor: that Unit}`, sans durée sur l'événement.
  - Lecture A : à la fin du tour, on défait l'Unit si elle a volé ou combattu **à n'importe quel moment de ce tour**,
    y compris avant le Program (il est `{Quick}` : joué pendant le React Step d'une attaque déjà déclarée).
  - Lecture B : seuls un vol ou un combat **postérieurs** à la résolution du Program comptent.

### De forme

La lecture est juste, mais dite d'une façon qui trompera un consommateur.

- **D1 — le choix parmi les cartes cherchées ne nomme pas sa source.** River Ward (039) porte, pour « search the top
  2 cards of your deck and trash 1 », un `source` qui désigne les cartes cherchées (ADR 0537). Les autres
  « Search … Reveal / Add … » n'en portent pas : la cible de `reveal` ou `add` est une carte quelconque.
  - 001 Viktor Vektor — Sit Down and Relax : « Reveal up to 2 Gears with cost 2 or less » → `reveal` sans `source`.
  - 046 Hanako Arasaka — In a Gilded Cage : « Reveal any number of cards with cost equal to any friendly Gig values ».
  - 054 Sketchy Ripper : « Reveal a Gear and add it to your hand ».
  - 137 Three Mouths, One Desire : « Add 1 to your hand ».
- **D2 — un nombre de cartes porté tantôt par `target.count`, tantôt par `amount`.**
  - 044 Caliber : « A Rival discards 1 » → `target: {count: 1}` ; « that Rival discards 1 more » →
    `amount: {value: 1, more: true}`, sans `target`. De plus « the card's cost » y est `{quantifier: the, types:
    [card]}`, quand 093 Overwatch dit la même chose (« the discarded card's cost ») avec `verb: discard`.
  - 137 Three Mouths, One Desire : « Add 1 » → `target: {count: 1}` ; « You may add 1 more » → `amount`.
- **D3 — une seconde cible coordonnée rangée dans `object`.** 051 Offduty Malfini : « Spend this Unit and a rival
  Unit. » → `target: this Unit`, `object: a rival Unit`. Ailleurs `object` est l'autre terme d'un verbe à deux
  places (swap, set, equip … to, move … to, while fighting X) ; ici les deux Units subissent le même `spend`.
- **D4 — « choose both instead » sans options.** 135 Pyramid Song, 138 Towerfall : le second nœud `choice`
  (`mode: both`, `link: instead`) porte `options: []` ; les options n'existent que sur le choix `one` qui précède.
- **D5 — l'action Trash 1 encodée comme le trash au choix.** 108 Judy Álvarez — Braindance Maestro : « Trash the top
  card of your deck. » → `{verb: trash, target: {quantifier: the, count: 1, zone: deck, position: top}}`. Le README
  réserve `trash` + `amount` à l'action Trash N (11.10.2.1) et `trash` + `target` au choix parmi des cartes
  cherchées ; cette ligne est l'action (une carte, celle du dessus), dite dans la seconde forme et sans `source`.
- **D6 — « these effects » ne pointe pas vers les effets.** 032 Gunpoint Diplomacy : « Give a friendly Unit these
  effects. » → `{verb: give, object: {ref: this, types: [effect]}}`. Les deux effets donnés n'existent dans l'artefact
  qu'à l'intérieur du choix `instead` (« they instead choose one effect for you ») : sur la branche par défaut, un
  consommateur ne sait pas quels effets donner.
- **D7 — un effet différé dit par une durée.** 067 Cyberpsychosis : « defeat it at the end of this turn » →
  `duration: end_of_this_turn` sur une instruction résolue à la lecture du Program. 128 Dying Night dit la même chose
  (« At the end of your turn, … ») par un nœud `delayed`, et `durations.json` range `end_of_this_turn` en
  `duration` et `end_of_your_turn` en `timing`, sous la même règle 8.16.1.

## Les contrôles transverses

### Les phrases identiques

Toutes les instructions, conditions et déclencheurs dont le texte se répète mot pour mot sur deux cartes ou plus
ont été comparés (39 groupes ; 8 lignes entières identiques). **Le cœur de chaque phrase est compilé de la même
façon partout** : les différences relevées viennent toutes du contexte (une condition de tête, un `then`, un
`if_you_do`, un `otherwise` portés par la phrase voisine) ou des options propres à chaque carte derrière
« Choose one effect. ». Exemples vérifiés : « Draw 1 » (29 cartes), « A Rival discards 1 » (5), « This Unit can't
attack » (3), « You may Call a Legend for free » (3), « Ready 1 Eddie » (3), « Reveal the top card of your deck » (3).

Deux formes **quasi identiques** ne le sont pas : « If …, play this Program for N €$. » (104 en ligne `persistent`,
134 dans les effets du Program — écart F1), et « Search … then choose among them » (039 avec `source`, quatre cartes
sans — écart D1).

### Un seul sens par entrée de dictionnaire

Cinq écarts **de forme** dans `Resources/Dictionary/` :

1. **`comparisons.json` : `le` et `le_ref` disent le même sens (≤).** `le_ref` n'existe que pour la forme imprimée
   « equal to or less than » suivie d'une référence (034 Over the Edge, 093 Overwatch), alors que `lt`, `gt` et `eq`
   servent à la fois avec un nombre et avec une référence (030 Carnage at the Colosseum : `lt` + `reference`).
2. **`comparisons.json` : `fewer`, `up_to` et `minimum` ne sont jamais employés comme comparaison.** Aucun artefact
   ne porte `comparison: fewer|up_to|minimum` ; ces sens sont portés par `amount.fewer` (103 Take Control),
   `amount.upTo` et le champ `minimum`. Trois entrées décrivent un sens que le CardAst dit ailleurs.
3. **`durations.json` : le témoin de `next_turn` est faux.** `printed: "next turn", card: "chrome-fang"` — mais Chrome
   Fang imprime « Until your next turn », compilé `until_your_next_turn`. Les deux cartes qui portent `next_turn`
   sont 107 Evelyn Parker — Beautiful Enigma et 122 Mox Inciters (« must attack next turn »).
4. **`durations.json` : `end_of_this_turn` (catégorie `duration`) et `end_of_your_turn` (`timing`) citent la même
   règle 8.16.1** pour un même moment ; le premier n'est employé qu'une fois (067, écart D7).
5. **`verbs.json` : `trash` a deux sens** — l'action Trash N (11.10.2.1, `amount`) et « mettre au trash une carte
   désignée » (`target` : 039 River Ward, 099 Fool on the Hill « trash them », 119 Misty « trash it », 130
   Tetratronic Rippler « trash it »). Le second est voulu par l'ADR 0537 et le README le dit ; il est relevé parce
   que 108 Judy tombe entre les deux (D5).

Remarques sans écart compté, parce que chaque carte se lit juste prise seule :

- la puissance d'une Unit se modifie par quatre verbes (`give` cible en `target`, `have`, `gain_power`, `lose_power`
  en `actor`) — chacun suit le verbe imprimé ;
- la carte dont le coût change est en `target` (« Play this Unit for -1 €$ … ») sauf sur 106 Alt Cunningham —
  Soulkiller Architect (« Your next Program … plays for … »), en `actor` ;
- une Unit qui « can't ready » (084 Pacifica Netrunner, 100 Memory Relapse) est en `actor`, quand « can't be
  defeated » (038) ou « isn't stolen » (042) mettent ce qui subit en `target` avec `passive: true` ;
- « your » est porté par `owner: you` pour le deck (« the top N cards of your deck ») mais pas pour le trash
  (056 Trauma Team Operatives, « each Unit in your trash »), le Legends area (086) ni le fixer area (134) : un
  consommateur doit savoir que l'absence vaut « toi ».

### Chaque décision retrouvée sur une carte témoin

| ADR | témoin | retrouvée |
|---|---|---|
| [0503](../../../adr/0503-les-mots-clefs-d-une-carte-cyberpunk-se-lisent-dans-son-texte-anglais-le-champ-keywords-de-la-source-est-vide.md), [0504](../../../adr/0504-tout-terme-entre-accolades-d-une-carte-cyberpunk-est-un-mot-clef.md) | 021 Valentino Guerrera — `filters: [{keyword: blocker}]` lu du texte | oui |
| [0507](../../../adr/0507-quatre-reponses-sur-le-corpus-cyberpunk-spend-nom-francais-absent-rarete-sets-beta.md) | 012 Kerry Eurodyne — The Last Rockerboy : `{Spend}` → `cost.spend: true` | oui |
| [0518](../../../adr/0518-play-et-attack-entre-accolades-sont-des-declencheurs.md) | 002 Dexter DeShawn — One Last Chance, 123 Placide : `triggers: [play, attack]` | oui |
| [0519](../../../adr/0519-spend-avec-ou-sans-deux-points-est-le-meme-terme.md) | 002 Dexter DeShawn — Off the Grid, 110 Wakako Okada : `{Spend}:` → `cost.spend` | oui |
| [0520](../../../adr/0520-defeat-et-discard-envoient-au-trash-defeat-depuis-le-board-discard-depuis-la-main.md) | 001 Adam Smasher (`defeat`), 001 Yorinobu Arasaka (`discard`) | oui, par la définition du verbe |
| [0521](../../../adr/0521-can-t-be-blocked-l-adversaire-ne-peut-pas-utiliser-blocker.md) | 015 MT0D12 Flathead : `block`, `cannot`, `passive` | oui |
| [0522](../../../adr/0522-gagner-un-gig-c-est-lancer-un-de-du-fixer-vers-sa-zone-de-gigs-en-start-phase-et-le-reroll-le-relance.md) | 037 Kerry Eurodyne — Axe, Attitude, Audience : `roll_in`, `reroll` | **en partie** : la relance perd son « may » (F2) |
| [0523](../../../adr/0523-un-jet-ignore-par-la-relance-ne-declenche-rien.md) | 037 Kerry Eurodyne : `ignore` | **en partie** : `ignore` et `reroll` ne sont pas liés (F2) |
| [0524](../../../adr/0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md) | 012 V — Corporate Exile : « When it leaves the field » gardé en `reminders`, `go_solo` | oui |
| [0525](../../../adr/0525-une-unit-ou-une-legend-arrive-toujours-ready-sur-le-field-et-n-attaque-pas-ce-tour-sauf-go-solo.md) | 050 MaxTac Suppression Team, 083 Nadia, 088 Sandayu Oda : `duration: turn_played` | oui |
| [0526](../../../adr/0526-une-vente-par-effet-ne-consomme-pas-la-vente-du-tour.md) | 066 Bootleg Black Sapphire Show : verbe `sell` d'un effet | oui, par la définition du verbe |
| [0527](../../../adr/0527-une-carte-vaincue-va-dans-le-trash-de-son-proprietaire.md) | 001 Adam Smasher — Ender of Legends : `defeat` d'une Unit adverse | oui, par la définition du verbe |
| [0528](../../../adr/0528-une-protection-contre-le-vol-annule-le-deplacement-du-de-au-moment-ou-il-bougerait.md) | 042 Alt Cunningham — Mother of Daemons : ligne `replacement`, `would` | oui |
| [0529](../../../adr/0529-le-deux-points-apres-call-est-retire-a-l-affichage.md) | 004a Lucyna Kushinada : `{Call}:` → déclencheur `call` | oui |
| [0532](../../../adr/0532-le-rappel-de-blocker-est-une-explication-du-mot-clef-pas-un-texte-a-part.md) | 013 La Llorona, 062 Mandibular Upgrade : rappel en `reminders` | oui |
| [0533](../../../adr/0533-le-symbole-street-cred-entre-au-dictionnaire.md) | 003 Minotaur : `property: street_cred` | oui |
| [0534](../../../adr/0534-le-cardast-cyberpunk-se-lance-le-set-welcome-to-night-city-retail-d-abord.md) | les 154 cartes, tous Sets | oui (le Set prioritaire n'exclut rien) |
| [0536](../../../adr/0536-search-regarde-le-dessus-du-deck-trash-x-revele-x-cartes-et-les-pose-au-trash.md) | 005a V — Streetkid (« Trash 3 » → `amount`), 130 Tetratronic Rippler (`search` puis « may trash it ») | oui |
| [0537](../../../adr/0537-river-ward-on-regarde-deux-cartes-on-en-trash-une-on-repose-l-autre.md) | 039 River Ward : `trash` `target: {count: 1}`, `source` = les cartes cherchées | oui |
| [0538](../../../adr/0538-shattered-memories-compte-les-cartes-defaussees-par-les-deux-joueurs.md) | 035 Shattered Memories : `count` d'une cible `quantifier: all` sans joueur | oui |
| [0539](../../../adr/0539-dying-night-la-fin-de-tour-fait-partie-de-l-effet-d-attaque.md) | 128 Dying Night : nœud `delayed` dans l'effet `{Attack}` | oui |
| [0540](../../../adr/0540-le-symbole-des-eddies-entre-au-dictionnaire.md) | 003 Johnny Silverhand — Rocking Renegade : `cost.eddies: 2` | oui |
| [0541](../../../adr/0541-plus-n-donne-un-bonus-n-plus-veut-dire-a-partir-de-n.md) | `+N` : 002 Dexter — Off the Grid (`power: 2`) ; `N+` : 030 Carnage (`ge 8`), 019 Swordwise Huscle (`ge 5`) | **en partie** : 002 Dexter — One Last Chance « by 10+ » (P1) |

Les ADR 0530, 0531, 0535 et 0542 portent sur le règlement et son index, pas sur le texte des cartes : aucun témoin
n'est attendu dans un CardAst.

## Ce que la relecture n'a pas pu vérifier

- Le texte de la source contre l'image de chaque carte : seules les trois cartes sans texte ont été regardées (elles
  n'en portent pas). Une carte dont la source aurait mal recopié l'imprimé n'est pas vue ici.
- Sur un Gear, le CardAst ne distingue pas la zone de texte du haut de celle du bas (limite déclarée par le README) :
  063 The Relic n'imprime pas de rappel d'équipement, et l'artefact ne dit pas si son `{Defeated}` est celui du Gear
  ou de l'Unit qui l'hérite (11.23.3). Non compté.
- Les renvois (`it`, `them`, `that Unit`) ne sont pas résolus par conception ; la relecture a vérifié qu'ils pouvaient
  l'être d'après le texte, pas qu'un consommateur les résoudra bien.

## Les 151 cartes

| n° | nom | slug | type | verdict | écart |
|---|---|---|---|---|---|
| 001 | Adam Smasher | `adam-smasher-ender-of-legends` | Legend | juste |  |
| 001 | Viktor Vektor | `viktor-vektor-sit-down-and-relax` | Legend | écart | de forme — `reveal` sans `source` : les cartes cherchées ne sont pas nommées (D1) |
| 001 | Yorinobu Arasaka | `yorinobu-arasaka-embracing-destruction` | Legend | juste |  |
| 002 | Dexter DeShawn | `dexter-deshawn-off-the-grid` | Legend | juste |  |
| 002 | Dexter DeShawn | `dexter-deshawn-one-last-chance` | Unit | écart | perdu — « 10+ » (ADR 0541) : seul `value: 10` sous `differs`, le « ou plus » ne se lit pas (P1) |
| 003 | Johnny Silverhand | `johnny-silverhand-rocking-renegade` | Legend | écart | faux — « This effect costs -1 €$ … » rangé parmi les effets résolus après paiement (F1) |
| 003 | Minotaur | `minotaur` | Unit | juste |  |
| 004 | Royce | `royce-psycho-on-the-edge` | Legend | juste |  |
| 004a | Lucyna Kushinada | `lucyna-kushinada-fresh-beginnings` | Legend | juste |  |
| 005a | V | `v-streetkid` | Legend | juste |  |
| 006 | 6th Street Recruits | `6th-street-recruits` | Unit | juste |  |
| 007 | Animals Wrecker | `animals-wrecker` | Unit | juste |  |
| 008 | Chrome Fang | `chrome-fang` | Unit | juste |  |
| 009 | El Sombrerón | `el-sombrero-n-la-venganza-lenta` | Unit | juste |  |
| 010 | Japantown Jonin | `japantown-jonin` | Unit | juste |  |
| 011 | Jackie Welles | `jackie-welles-pour-one-out-for-me` | Legend | juste |  |
| 011 | Johnny Silverhand | `johnny-silverhand-never-stop-fighting` | Unit | juste |  |
| 012 | Goro Takemura | `goro-takemura-hands-unclean` | Legend | juste |  |
| 012 | Kerry Eurodyne | `kerry-eurodyne-the-last-rockerboy` | Unit | juste |  |
| 012 | V | `v-corporate-exile` | Legend | juste |  |
| 013 | La Llorona | `la-llorona-ghost-of-the-past` | Unit | juste |  |
| 013 | Saburo Arasaka | `saburo-arasaka-stubborn-patriarch` | Legend | juste |  |
| 014 | Meredith Stout | `meredith-stout-stone-cold-corpo` | Unit | juste |  |
| 015 | MT0D12 Flathead | `mt0d12-flathead` | Unit | juste |  |
| 015 | Octant | `octant` | Unit | juste |  |
| 016 | Royce | `royce-don-t-call-me-simon` | Unit | juste |  |
| 017 | Goro Takemura | `goro-takemura-losing-his-way` | Unit | juste |  |
| 017 | Ruthless Lowlife | `ruthless-lowlife` | Unit | juste |  |
| 018 | Screw | `screw-lovelorn-fool` | Unit | juste |  |
| 019 | Swordwise Huscle | `swordwise-huscle` | Unit | juste |  |
| 020 | V | `v-roamer-of-the-badlands` | Unit | juste |  |
| 021 | Valentino Guerrera | `valentino-guerrera` | Unit | juste |  |
| 022 | Yorinobu Arasaka | `yorinobu-arasaka-steel-dragon` | Unit | juste |  |
| 023 | Arasaka Emergency Radioport | `arasaka-emergency-radioport` | Gear | juste |  |
| 024 | Deadman Transmitter | `deadman-transmitter` | Gear | juste |  |
| 025 | Mantis Blades | `mantis-blades` | Gear | juste |  |
| 026 | Satori | `satori-sword-of-saburo` | Gear | juste |  |
| 027 | All is Lost | `all-is-lost` | Program | juste |  |
| 028 | Appetite for Destruction | `appetite-for-destruction` | Program | juste |  |
| 029 | Bonnie and Clyde | `bonnie-and-clyde` | Program | juste |  |
| 030 | Carnage at the Colosseum | `carnage-at-the-colosseum` | Program | juste |  |
| 031 | Detonate | `detonate` | Program | juste |  |
| 032 | Gunpoint Diplomacy | `gunpoint-diplomacy` | Program | doute | douteux — une permission d'attaque compilée en déclencheur différé (Q1) ; de forme — « these effects » ne pointe pas vers les options (D6) |
| 033 | Industrial Assembly | `industrial-assembly` | Program | juste |  |
| 034 | Over the Edge | `over-the-edge` | Program | juste |  |
| 035 | Shattered Memories | `shattered-memories` | Program | juste |  |
| 036 | Dum Dum | `dum-dum-maelstrom-triggerman` | Legend | juste |  |
| 037 | Kerry Eurodyne | `kerry-eurodyne-axe-attitude-audience` | Legend | écart | faux — « you may ignore the result and reroll it once » : `reroll` sans `may` ni lien à `ignore` (F2) |
| 038 | Muamar Reyes | `muamar-reyes-el-capita-n` | Legend | juste |  |
| 039 | River Ward | `river-ward-detective-on-the-hunt` | Legend | juste |  |
| 040 | Rogue Amendiares | `rogue-amendiares-preem-solo` | Legend | juste |  |
| 041 | Adam Smasher | `adam-smasher-metal-over-meat` | Unit | juste |  |
| 042 | Alt Cunningham | `alt-cunningham-mother-of-daemons` | Unit | juste |  |
| 043 | Augmented Negotiators | `augmented-negotiators` | Unit | juste |  |
| 044 | Caliber | `caliber-totentanz-s-top-dog` | Unit | écart | de forme — « discards 1 » en `target.count`, « discards 1 more » en `amount` (D2) ; « the card » sans `verb: discard`, à l'inverse de 093 |
| 045 | Gilded Matón | `gilded-mato-n` | Unit | juste |  |
| 046 | Hanako Arasaka | `hanako-arasaka-in-a-gilded-cage` | Unit | écart | de forme — `reveal` sans `source` (D1) |
| 047 | Heywood Ripperdoc | `heywood-ripperdoc` | Unit | juste |  |
| 048 | Jackie Welles | `jackie-welles-ride-or-die-choom` | Unit | juste |  |
| 049 | Maelstrom Goons | `maelstrom-goons` | Unit | juste |  |
| 050 | MaxTac Suppression Team | `maxtac-suppression-team` | Unit | juste |  |
| 051 | Offduty Malfini | `offduty-malfini` | Unit | écart | de forme — la seconde cible de « Spend this Unit and a rival Unit » rangée dans `object` (D3) |
| 052 | Rockn' Rockerboy | `rockn-rockerboy` | Unit | juste |  |
| 053 | Secondhand Bombus | `secondhand-bombus` | Unit | juste |  |
| 054 | Sketchy Ripper | `sketchy-ripper` | Unit | écart | de forme — `reveal` sans `source` (D1) |
| 055 | T-Bug | `t-bug-amateur-philosopher` | Unit | juste |  |
| 056 | Trauma Team Operatives | `trauma-team-operatives` | Unit | juste |  |
| 057 | Viktor Vektor | `viktor-vektor-drop-your-illusions` | Unit | juste |  |
| 058 | Viktor Vektor | `viktor-vektor-you-might-feel-a-little-pinch` | Unit | juste |  |
| 059 | Adrenaline Converter | `adrenaline-converter` | Gear | juste |  |
| 060 | Gorilla Arms | `gorilla-arms` | Gear | juste |  |
| 061 | Kiroshi Optics | `kiroshi-optics` | Gear | juste |  |
| 062 | Mandibular Upgrade | `mandibular-upgrade` | Gear | juste |  |
| 063 | The Relic | `the-relic-experimental-biochip` | Gear | juste |  |
| 064 | Zetatech Faceplate | `zetatech-faceplate` | Gear | juste |  |
| 065 | Afterparty at Lizzie's | `afterparty-at-lizzie-s` | Program | juste |  |
| 066 | Bootleg Black Sapphire Show | `bootleg-black-sapphire-show` | Program | juste |  |
| 067 | Cyberpsychosis | `cyberpsychosis` | Program | doute | douteux — la fenêtre de « If that Unit steals or fights » (Q2) ; de forme — un effet différé dit par `duration: end_of_this_turn` (D7) |
| 068 | Live with the Aftermath | `live-with-the-aftermath` | Program | juste |  |
| 069 | Safety Override | `safety-override` | Program | juste |  |
| 070 | The Heist | `the-heist` | Program | juste |  |
| 071 | Goro Takemura | `goro-takemura-vengeful-bodyguard` | Legend | juste |  |
| 072 | Hanako Arasaka | `hanako-arasaka-daughter-of-the-emperor` | Legend | juste |  |
| 073 | Jackie Welles | `jackie-welles-mama-s-favorite` | Legend | écart | faux — `instead` attaché au paiement ; défaire la Legend ne dépend pas d'avoir payé (F3) |
| 074 | Padre | `padre-man-of-the-cross` | Legend | juste |  |
| 075 | Panam Palmer | `panam-palmer-nomad-cavalry` | Legend | juste |  |
| 076 | Corpo Security | `corpo-security` | Unit | juste |  |
| 077 | Emergency Atlus | `emergency-atlus` | Unit | juste |  |
| 078 | Field Operator | `field-operator` | Unit | juste |  |
| 079 | Maelstrom Zealots | `maelstrom-zealots` | Unit | juste |  |
| 080 | MaxTac AV | `maxtac-av` | Unit | juste |  |
| 081 | MaxTac Heavy | `maxtac-heavy` | Unit | juste |  |
| 082 | MaxTac Squadron | `maxtac-squadron` | Unit | juste |  |
| 083 | Nadia | `nadia-fighting-through-grief` | Unit | juste |  |
| 084 | Pacifica Netrunner | `pacifica-netrunner` | Unit | juste |  |
| 085 | Panam Palmer | `panam-palmer-strength-through-family` | Unit | juste |  |
| 086 | Pepe Najarro | `pepe-najarro-working-doubles` | Unit | juste |  |
| 087 | Riding Nomad | `riding-nomad` | Unit | juste |  |
| 088 | Sandayu Oda | `sandayu-oda-hanako-s-guardian` | Unit | juste |  |
| 089 | Saul Bright | `saul-bright-stormrider` | Unit | juste |  |
| 090 | Tyger's Whisper | `tyger-s-whisper` | Unit | juste |  |
| 091 | Valentino Street Racer | `valentino-street-racer` | Unit | juste |  |
| 092 | Wraith Marauders | `wraith-marauders` | Unit | juste |  |
| 093 | Overwatch | `overwatch-panam-s-gift` | Gear | juste |  |
| 094 | Riot Shield | `riot-shield` | Gear | juste |  |
| 095 | Sandevistan | `sandevistan` | Gear | juste |  |
| 096 | Zetatech Berserk | `zetatech-berserk` | Gear | juste |  |
| 097 | Corporate Surveillance | `corporate-surveillance` | Program | juste |  |
| 098 | (Don't Fear) The Reaper | `don-t-fear-the-reaper` | Program | juste |  |
| 099 | Fool on the Hill | `fool-on-the-hill` | Program | juste |  |
| 100 | Memory Relapse | `memory-relapse` | Program | juste |  |
| 101 | Peace Offering | `peace-offering` | Program | juste |  |
| 102 | Synapse Burnout | `synapse-burnout` | Program | juste |  |
| 103 | Take Control | `take-control` | Program | juste |  |
| 104 | We Gotta Live Together | `we-gotta-live-together` | Program | juste |  |
| 105 | Wild in the Streets | `wild-in-the-streets` | Program | juste |  |
| 106 | Alt Cunningham | `alt-cunningham-soulkiller-architect` | Legend | juste |  |
| 107 | Evelyn Parker | `evelyn-parker-beautiful-enigma` | Legend | juste |  |
| 108 | Judy Álvarez | `judy-a-lvarez-braindance-maestro` | Legend | écart | de forme — « Trash the top card of your deck » (l'action Trash 1) en `target`, la forme du trash au choix après un search (D5) |
| 109 | Sasha Yakovleva | `sasha-yakovleva-won-t-let-you-down` | Legend | juste |  |
| 110 | Wakako Okada | `wakako-okada-peace-and-harmony` | Legend | juste |  |
| 111 | Delamain | `delamain-rideshare-ai` | Unit | juste |  |
| 112 | Delamain Cab | `delamain-cab` | Unit | juste |  |
| 113 | Evelyn Parker | `evelyn-parker-scheming-siren` | Unit | juste |  |
| 114 | Hacked Corpo | `hacked-corpo` | Unit | juste |  |
| 115 | Jacked-In Voodoo Boy | `jacked-in-voodoo-boy` | Unit | juste |  |
| 116 | Judy Álvarez | `judy-a-lvarez-nothing-to-doubt` | Unit | juste |  |
| 117 | Lizzy Wizzy | `lizzy-wizzy-delicate-weapon` | Unit | juste |  |
| 118 | Maman Brigitte | `maman-brigitte-spirit-of-death` | Unit | juste |  |
| 119 | Misty Olszewski | `misty-olszewski-mender-of-broken-spirits` | Unit | juste |  |
| 120 | Modded Kusanagi | `modded-kusanagi` | Unit | juste |  |
| 121 | Modded Muramasa | `modded-muramasa` | Unit | juste |  |
| 122 | Mox Inciters | `mox-inciters` | Unit | juste |  |
| 123 | Placide | `placide-voodoo-sentinel` | Unit | juste |  |
| 124 | Psycho Squad | `psycho-squad` | Unit | juste |  |
| 125 | Rita Wheeler | `rita-wheeler-no-stupid-questions` | Unit | juste |  |
| 126 | Rogue Amendiares | `rogue-amendiares-queen-of-the-afterlife` | Unit | juste |  |
| 127 | Westbrook Netrunner | `westbrook-netrunner` | Unit | juste |  |
| 128 | Dying Night | `dying-night-v-s-pistol` | Gear | juste |  |
| 129 | NetWatch Netdriver | `netwatch-netdriver` | Gear | juste |  |
| 130 | Tetratronic Rippler | `tetratronic-rippler` | Gear | juste |  |
| 131 | Chrome Reverie | `chrome-reverie` | Program | juste |  |
| 132 | Floor It | `floor-it` | Program | juste |  |
| 133 | Les Élémens | `les-e-le-mens` | Program | juste |  |
| 134 | Nocturne OP55 N1 | `nocturne-op55-n1` | Program | écart | faux — le coût alternatif « play this Program for 1 €$ » rangé dans les effets du Program, à l'inverse de 104 (F1) |
| 135 | Pyramid Song | `pyramid-song` | Program | écart | de forme — le choix `both` porte `options: []` (D4) |
| 136 | Reboot Optics | `reboot-optics` | Program | juste |  |
| 137 | Three Mouths, One Desire | `three-mouths-one-desire` | Program | écart | de forme — `add` sans `source` (D1) ; « Add 1 » en `target.count`, « add 1 more » en `amount` (D2) |
| 138 | Towerfall | `towerfall` | Program | écart | de forme — le choix `both` porte `options: []` (D4) |
| 139 | Trust No One | `trust-no-one` | Program | juste |  |
| 140 | Unlikely Bond | `unlikely-bond` | Program | juste |  |
