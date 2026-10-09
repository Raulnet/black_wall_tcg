# Task 53 — `return` et le `move` D'EFFET (449), les deux handlers de zone

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-31, troisième task du plan 4 — affectée à SONNET** : les deux mécanismes
existent (`CardInstance::moveTo()` et la ligne Board/Non-Board de la 124.1 ; `StandardMove` et tout
ce que la 450-453 lui fait faire). **Règle transverse : rejoue la mesure d'entrée ; si elle
contredit ce cadrage sur un point qui change le périmètre, tu t'arrêtes et tu rapportes.**
Zéro schéma attendu, zéro CSS, zéro JS.

## Le fait

```
449.  Spells, Abilities, or other effects may cause a Move to occur.
450.  The Destination becomes Contested if it is an Uncontested Battlefield not controlled by …
451.  Units may cause a Non-Combat Showdown when they Move.
452.  Units may cause Combat when they Move.
453.  When a Move action is complete, perform a Cleanup.   [et move_completed est crié — task-37]
455.  A Recall is when a Permanent is relocated from anywhere to its Base WITHOUT it being a Move.
```

Deux motifs du rapport : `unsupported_effect: return` (**~21** cartes en premier obstacle) et
`unsupported_effect: move` (**~12**) — à re-mesurer en entrée, les chiffres datent d'avant la 52.

## Mesure d'entrée (2026-08-31, sondes rejouables — à REJOUER)

- **`return` : 40 nœuds / 38 cartes.** `toZone` = `hand` avec `owner` par rôle de binding
  (`owner_of_binding` — la 108.7 : la main du PROPRIÉTAIRE, jamais du contrôleur). Determiners :
  `a` ×24, `self` ×9, `each` ×3, `up_to` ×2, `any` ×1. Les `targetTypes` du dictionnaire incluent
  `spell` — un « return a spell » (depuis la Chain) n'est PAS un déplacement de Board, à refuser
  par son nom.
- **`move` : 81 nœuds / 69 cartes.** `toZone` = `battlefield` avec une `location` LIÉE (un binding,
  ou `reference role: self` — « to MY location ») ou `base` avec `owner`/`controller` d'un binding ;
  `fromZone` parfois. Determiners : `a` ×47, `self` ×22, `any` ×6, `up_to`/`each` ×4.
- **`returned` est dans les déclencheurs NEUTRALISÉS** (`inert.no_producer`) : des cartes sont
  jouables aujourd'hui PARCE QUE rien ne produit ce fait. Écrire le handler produit le fait.

## Références

`StandardMove` (`#ganking`, `relocate()` — 719.3.a les attachés suivent, l'émetteur
`move_completed`), `CardInstance::moveTo()` (la ligne 124.1 : dégâts, buff, statuts, attaches
tombent), `Kill`/`Discard` (le modèle d'un handler qui traverse `ExecutableEffect`),
`GameEvent`/`UnemittedEvent` (`#vacuite`), `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` (le compte des
neutralisés, « le seul chiffre dont une remontée est une bonne nouvelle »), la 359.3.e (cibles
invalides à la résolution — le mistargeting s'applique tel quel), `flattenInto()` `#liaisons`
(359.3.e.14 — les destinations par binding la consomment). Règles par `grep` : 449-455, 124.1,
108.7, 141.1.a.1.

## Spécification — une tranche, quatre ⚖️ tranchés

1. **Le handler `return`** (formes sûres : determiner `a`/`self`, cible sur le Board, `toZone:
   hand` du propriétaire). Il passe par `moveTo()` — la 124.1 fait tomber dégâts/buff/statuts/
   attaches sans une ligne de plus, et un test le constate. **⚖️ n°3 : l'émetteur naît AVEC le
   handler** (le précédent `buff`/`unit_buffed`, mot pour mot) : nommer l'événement selon le
   vocabulaire du corpus (`returned`), le crier sur le GESTE accompli, et re-mesurer les
   déclencheurs neutralisés — les écoutantes de `returned` REVIENNENT au refus, c'est le
   comportement voulu et il se publie comme tel.
2. **Le handler `move` d'effet** : **⚖️ n°1 — la MÊME machinerie que le Standard Move, jamais une
   seconde** : Contested (450), Showdown/Combat (451-452), le Cleanup (453), les attachés
   (719.3.a) et le cri `move_completed` sont GRATUITS si l'effet passe par `StandardMove`/sa
   relocalisation — une seconde implémentation les perdrait un par un en silence. Ce qui diffère
   est la PERMISSION : la 144.4 (destinations d'un geste discrétionnaire) ne borne PAS un Move
   d'effet — la 449 est l'autorité, la destination est celle que l'instruction écrit. Vérifier ce
   que `StandardMove` suppose de son appelant (Main Phase ? le siège actif ?) et nommer chaque
   garde qu'il faut contourner PAR LA RÈGLE plutôt que par un booléen anonyme.
3. **⚖️ n°2 — destinations ouvertes** : `hand` (return) et `base` ; un `battlefield` à Location
   LIÉE (binding ou `role: self`) s'ouvre SEULEMENT si la table de liaisons existante
   (`flattenInto()` `#liaisons`) la résout sans invention — sinon refus par nom
   (`move:to:battlefield:reference`). Les determiners `each`/`up_to`/`any` restent refusés (la
   forme de cible, `requirement()` — vérifier qu'ils tombent déjà là et n'écrivent rien).
4. **⚖️ n°4 — `recall` reste DEHORS** (455 : « without it being a Move » — pas de Contested, pas
   de Showdown, pas de `move_completed`) : un autre effet, une autre task. Le refus par nom si un
   nœud `recall` se présentait sur ce chemin.
5. **Scinder ce qui reste** : les formes refusées de `return` et `move` sortent sous des lignes
   nommées à somme close (le mouvement des six refus opaques précédents).

### Mesures de fin

Coverage avant/après (sommes closes, entrantes listées — attendu : plusieurs sorts, donc la
PREMIÈRE colonne peut bouger pour la première fois depuis la task-35 —, plus-profond comptés),
les deux listes de corpus, **les déclencheurs neutralisés re-mesurés** (la remontée attendue),
`game:measure` Lux/Garen graine par graine + une paire choisie sur ce que le deck JOUE (un bounce
change des issues : σ et victoires peuvent bouger — publier tel quel) ; `make test`/
`test-suites-check`/`stan` (baseline inchangée)/`cs`/`rules-check` ; documentation (dossier,
`.agent/moteur.md` `#duree-cpu-53` + `#grain-action` si le compte des neutralisés bouge, bloc
`effects:coverage` du `CLAUDE.md` racine, vocabulaire du rapport).

## Hors périmètre — nommé

`recall` (455) ; « return a spell » (la Chain n'est pas une zone de départ ici) ; les determiners
`each`/`up_to`/`any` ; `place_in_zone`/`play` depuis une zone ; toute politique CPU nouvelle (un
Move d'effet est résolu par l'instruction, pas choisi — et sa CIBLE passe par `first_legal_target`
comme les autres) ; le front (un Move d'effet se voit par la projection existante).

---

## Tranche LIVRÉE — 2026-08-31

**`riftbound:effects:coverage` rend 19 / 144 / 1 017 → 21 / 144 / 1 015**, déclencheurs neutralisés
**6 → 5**, listes de corpus **76 / 83 INCHANGÉES**. C'est la **première fois depuis la task-35** que
la PREMIÈRE colonne bouge, et le cadrage l'avait annoncé.

| | avant | après |
|---|---|---|
| jouables avec effet | 19 | **21** |
| exécutables sans effet | 144 | **144** |
| refusées | 1 017 | **1 015** |
| déclencheurs neutralisés | 6 | **5** (`returned` disparaît) |
| `unsupported_effect` | 111 | **91** (`return` 21 → 0, `move` 13 → 0) |
| `targeting_effect` | 54 | **67** |
| `unsupported_node` | 256 | **259** (`create_token` 26 → 29) |
| `unsupported_field` | 14 | **15** (`channel.target` 4 → 5) |
| `unsupported_trigger` | 74 | **75** (`role:none` 19 → 20) |
| listes de corpus | 76 / 83 | **76 / 83** |

### La mesure d'entrée est CONFIRMÉE au chiffre près

`return` **40 nœuds / 38 cartes**, `move` **81 nœuds / 69 cartes**, `returned` dans
`inert.no_producer` sur **une** carte. Rien du cadrage ne change de périmètre.

**Le motif `unsupported_effect: return` valait 21 cartes et `move` 13** — le cadrage disait « ~21 »
et « ~12 », donc un de plus pour le second. Un motif compte les cartes dont c'est le **premier**
obstacle, jamais les nœuds : 38 cartes portent un `return` et 21 seulement s'y arrêtent.

### Les deux sommes se referment au chiffre près

**`return`, 21 = 5 + 14 + 2** :

| | cartes | détail |
|---|---|---|
| refusées **par leur FORME**, nommément | **5** | `return:from:trash` 4, `return:to:hand:owner:foreign_binding` 1 |
| refusées **plus profond** | **14** | `targeting_effect: return:*` 10 (`determiner:each` 2, `:up_to` 2, `:any` 1, `filter:excludes` 2, `:tags` 1, `:hasKeywordIds` 1, `:statComparisons` 1), `unsupported_node: create_token` +3, `unsupported_field: channel.target` +1 |
| **entrent** | **2** | `Factory Recall` (sfd-135-221), `Rebuke` (ogn-172-298) |

**`move`, 13 = 9 + 3 + 1** :

| | cartes | détail |
|---|---|---|
| refusées **par leur FORME**, nommément | **9** | `move:to:none` 5, `move:from:battlefield` 2, `move:to:battlefield` 1, `move:to:base:owner:controller` 1 |
| refusées **plus profond** | **3** | `targeting_effect: move:determiner:any` 2, `:up_to` 1 |
| **entre** | **1** | `Sinister Poro` (unl-137-219), dans la SECONDE colonne |

### L'émetteur `returned` fait le mouvement inverse, et c'est le ⚖️ n°3 tenu

`ReturnToHand::perform()` crie `returned` sur le **geste accompli**, donc l'événement quitte
`UnemittedEvent` pour `GameEvent` (14 émetteurs → **15**, 20 verdicts → **19**) et l'unique
écoutante du corpus cesse d'être inerte : `Ripper's Bay` (unl-214-219) **RETOURNE au refus**, sous
`unsupported_trigger: role:none`. C'est le mouvement de `card_discarded`, d'`unit_buffed`, de
`became_mighty` et de `move_completed` pour la cinquième fois, et le compte des neutralisés remonte
comme `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` le demande — « le seul chiffre du dépôt dont une remontée soit
une bonne nouvelle ».

<a id="return-na-aucune-game-action"></a>
### ⚠️ ÉCART — `return` n'a AUCUNE Game Action, donc il cite le FAIT (124.1)

Le cadrage renvoie à la 449-455 pour le `move` et ne dit rien de la règle du `return`. Elle
**n'existe pas** : la 454-458 ne couvre que le **Recall** (toujours vers la Base, et la 456 dit
qu'un Recall n'est **pas** un Move), le corpus imprime « *return it to its owner's hand* », et
`EffectDictionary.json` écrit lui-même que cet effet n'a « *no dedicated rule section of its own* ».

`ExecutableEffect::Return->rule()` cite donc **124.1**, la règle du fait — le changement de zone qui
efface dégâts, compteur, statuts et attaches. Et `ExecutableEffectTest::
test_every_handler_cites_its_game_action()` gagne une **exception NOMMÉE** plutôt qu'un motif
relâché : un quinzième handler sans Game Action devra se justifier là, et ne pourra pas se glisser
dans un `/^\d/`.

<a id="la-meme-machinerie"></a>
### Le `move` d'effet passe par `StandardMove`, et TROIS gardes sont contournées PAR LEUR RÈGLE

`StandardMove::byInstruction()` appelle le **même** `complete()` que `perform()` — donc Contested
(450), Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri
`move_completed` sont **gratuits**, ce que le ⚖️ n°1 exige. Ce qui diffère est nommé une par une :

| Garde contournée | Ce que la règle dit |
|---|---|
| 144.1 (le moment) | un geste **discrétionnaire** est borné à la Main Phase ; la 449 ne borne rien |
| 144.2 / 420.3.a (le coût) | un Standard Move **épuise** l'unité ; un Move d'effet ne le fait pas |
| 144.4 (les destinations) | la 144.4 énumère ce qu'un **joueur** peut choisir ; la destination d'un effet est celle que l'instruction écrit |

**La seule garde CONSERVÉE est l'origine** : l'objet doit être sur le Board (141.1.a.1), sans quoi
il n'y a pas de Move à faire.

<a id="deux-formes-et-pas-une-de-plus"></a>
### ⚖️ n°2 — DEUX destinations, et le reste refusé par son nom

`assertZoneShape()` n'accepte que ce qui est une **fonction de l'objet déplacé**, donc rien à
stocker et **zéro schéma ne monte** :

- **`return`** : `toZone: hand` + `owner: owner_of_binding` dont le binding est **celui de la cible
  elle-même** (108.7 — la main du PROPRIÉTAIRE). Un binding **étranger** est refusé par son nom
  (`return:to:hand:owner:foreign_binding`, une carte) ;
- **`move`** : `toZone: base` + `controller_of_binding` de la cible, ou `owner: controller` quand le
  pas agit sur sa **source**.

**Un `battlefield` à Location liée n'est PAS ouvert**, et c'est le ⚖️ n°2 lu à la lettre : sa
destination n'est pas une fonction de l'objet mais un **binding à résoudre**, donc
`move:to:battlefield` (une carte) attend la table de liaisons. Un `fromZone` est refusé par son nom
(`:from:trash`, `:from:battlefield`) : la 449 ne fait pas d'une zone d'origine une condition.

<a id="namesitssource-resserre"></a>
### ⚠️ ÉCART — `namesItsSource()` a dû être RESSERRÉ, et il couvre deux `empower` au passage

`return`/`move` peuvent viser leur propre source (`determiner: self`, la forme de la 827.1.b.1 que
la task-41 avait écrite pour `empower`), mais le corpus écrit aussi `determiner: self` avec une
`reference: {role: target_binding}` — c'est-à-dire la **liaison** de la 359.3.e.14, « *it* », qui
désigne la cible d'un pas antérieur et **pas** la source.

`namesItsSource()` demande donc désormais `determiner === self` **ET** (aucune référence, ou
`role === 'self'`). Mesuré : sur les **64** nœuds `empower` à `determiner: self`, **62** portent une
référence nulle ou `self` et **2** un `target_binding` — donc ce resserrement couvre deux nœuds
`empower` au passage, un silence réparé. **Et zéro carte ne bouge** : le `--format=json` ne diffère
nulle part ailleurs que dans les lignes de `return` et de `move`.

### La remesure CPU contre CPU

**La paire de référence ne bouge pas d'un chiffre, et la ligne « avant » est la valeur PUBLIÉE** :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-52 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-53 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,
28,35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out.

**⚠️ ET AUCUNE PAIRE NE PEUT MESURER LES TROIS ENTRANTES, ce qui EST la mesure** : ni
`Factory Recall`, ni `Rebuke`, ni `Sinister Poro` n'est dans **aucune** des 36 listes du corpus.
C'est le cas de `Fae Dragon`/`buff_spent`, de `combat_won`, de `Captain Farron` et d'`Icevale
Archer` pour la **cinquième** fois : il n'y a pas de paire à choisir, et le dire est la mesure.

**La SECONDE paire mesure donc la SORTANTE**, la seule des quatre cartes déplacées qu'un deck du
corpus porte — `Ripper's Bay` est dans les Battlefields de `Lux Infinite Combo` et de
`Vex Champion Deck`. Le « avant » est pris par WIP-commit temporaire (`git checkout HEAD~1 -- src/`,
puis retour), jamais par un `git stash` nu :

| `Lux Infinite Combo` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | résolutions | pas |
|---|---|---|---|---|---|---|
| avant | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 210 | 906 | 94 | 7 458 |
| après | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 210 | 906 | 94 | 7 458 |

Identique **graine par graine**, `draw` 89 / `deal_damage` 5 des deux côtés — et c'est le résultat
attendu : `Ripper's Bay` est un **Battlefield** que le montage pose, son déclenchement était inerte
avant et ne compile pas après, donc son changement de camp ne touche aucun geste.

### Les deux listes de corpus ne bougent PAS — 76 / 83, l'écart restant à 7

Et les trois entrantes en sont absentes pour **deux** motifs différents, mesurés :

- **le paiement**, pour la quatorzième fois : `Rebuke` (2 Energy + 2 Power **Chaos**) et
  `Sinister Poro` (2 + 1 Chaos) ne se paient pas avec les runes **Mind** du balayage ;
- **la CIBLE**, et c'est un motif neuf pour ces deux listes : `Factory Recall` coûte 1 Energy et
  rien d'autre, mais il vise un **GEAR** (355.8) — or les deux plateaux du balayage ne portent
  qu'une **unité**. C'est la première fois qu'une carte manque à ces listes parce que le plateau
  qu'elles montent ne porte pas le bon TYPE d'objet.

### Écarté nommément

- **`recall` (455)** — ⚖️ n°4, hors périmètre et refusé par son nom s'il se présentait ;
- **« return a spell »** — le dictionnaire l'autorise dans ses `targetTypes` ; la Chain n'est pas
  une zone de départ de ce chemin, donc la forme n'entre pas ;
- **les determiners `each` / `up_to` / `any`** — ils tombent déjà sur `requirement()` (la FORME de
  la cible), et rien n'a été écrit pour eux : les treize lignes `targeting_effect:` ci-dessus le
  mesurent plutôt que de le promettre ;
- **`move:to:battlefield` à Location liée** (une carte) — voir `#deux-formes-et-pas-une-de-plus` ;
- **le front** : aucune ligne de JS, de CSS ni de gabarit. Un `return` et un `move` d'effet se
  voient par la projection existante — `seats[i].hand` et `battlefields[].units[]` — donc rien de ce
  qui est servi au navigateur ne change de forme.

### À vérifier au merge

`make db-e2e`, `make js-check`, `make js-test` et `make js-e2e` n'ont **pas** été rejoués : aucune
ligne de JS, de CSS, de gabarit ni de projection ne bouge, et les trois entrantes ne sont dans aucun
deck du corpus — donc aucun plateau pré-monté ne peut changer. C'est une **prédiction**, pas une
mesure.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="return-et-move-remesure"></a>
#### ET 21 ET 144 DEPUIS LE 2026-08-31 — task-53, `return` (124.1) et le `move` d'EFFET (449)

**C'est la PREMIÈRE fois depuis la task-35 que la colonne de GAUCHE bouge**, et le mouvement est
double : deux sorts entrent par un handler neuf, une unité entre par un second, et une carte
**revient au refus** parce que l'émetteur né avec le handler a cessé de la laisser inerte.

| | task-52 | task-53 |
|---|---|---|
| jouables avec effet | 19 | **21** |
| exécutables sans effet | 144 | **144** |
| refusées | 1 017 | **1 015** |
| déclencheurs neutralisés | 6 | **5** |
| `unsupported_effect` | 111 | **91** (`return` 21 → **0**, `move` 13 → **0**) |
| `targeting_effect` | 54 | **67** |
| `unsupported_node` | 256 | **259** (`create_token` 26 → 29) |
| `unsupported_field` | 14 | **15** (`channel.target` 4 → 5) |
| `unsupported_trigger` | 74 | **75** (`role:none` 19 → 20) |
| listes de corpus | 76 / 83 | **76 / 83** |

| Ce qui entre | Où | Ce qu'elle imprime |
|---|---|---|
| `Factory Recall` (sfd-135-221) | **jouable** | « *[Action] — Return a gear to its owner's hand* » |
| `Rebuke` (ogn-172-298) | **jouable** | « *Return a unit at a battlefield to its owner's hand* » |
| `Sinister Poro` (unl-137-219) | **exécutable** | « *When I attack, you may pay [1] to move an enemy unit here to its base* » — l'entrante du `move`, par le « you may » de la task-52 |

**Les deux sommes se referment au chiffre près** — `return` 21 = **5** refusées par leur FORME
(`:from:trash` 4, `:to:hand:owner:foreign_binding` 1) + **14** plus profond + **2** entrantes ;
`move` 13 = **9** par leur forme (`:to:none` 5, `:from:battlefield` 2, `:to:battlefield` 1,
`:to:base:owner:controller` 1) + **3** plus profond + **1** entrante.

<a id="returned-remesure"></a>
**ET LE QUINZIÈME ÉMETTEUR FAIT REMONTER LE COMPTE DES NEUTRALISÉS**, pour la cinquième fois après
`card_discarded`, `unit_buffed`, `became_mighty` et `move_completed` : `ReturnToHand::perform()`
crie `returned` sur le geste accompli, donc l'événement quitte `UnemittedEvent` pour `GameEvent`
(14 émetteurs → **15**, 20 verdicts → **19**) et l'unique écoutante du corpus cesse d'être inerte.

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Ripper's Bay` (unl-214-219) | `unsupported_trigger: role:none` |

C'est le **cas 1** de `#grain-action` lu à l'envers, et le compte descend de **6 à 5** — la seule
ligne de ce document dont une baisse du côté « neutralisés » soit une bonne nouvelle.

<a id="le-move-deffet-est-la-meme-machinerie"></a>
**LE `move` D'EFFET PASSE PAR `StandardMove`, ET TROIS GARDES SONT CONTOURNÉES PAR LEUR RÈGLE.**
`byInstruction()` appelle le **même** `complete()` que `perform()`, donc Contested (450),
Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed` sont
**gratuits** — une seconde implémentation les aurait perdus un par un en silence. Ce qui diffère est
nommé : la 144.1 (le moment — un geste **discrétionnaire** est borné à la Main Phase, la 449 ne
borne rien), la 144.2/420.3.a (le coût — un Standard Move **épuise**, un Move d'effet non) et la
144.4 (les destinations — elle énumère ce qu'un **joueur** choisit, pas ce qu'une instruction
écrit). **La seule garde CONSERVÉE est l'origine** : l'objet doit être sur le Board (141.1.a.1).

**ZÉRO SCHÉMA NE MONTE**, et c'est le ⚖️ n°2 qui l'assure : les deux destinations ouvertes sont des
**fonctions de l'objet déplacé** — la main de son propriétaire (108.7) et la Base de son contrôleur
—, donc il n'y a rien à stocker. Un `battlefield` à Location **liée** reste refusé par son nom : sa
destination est un binding à résoudre et non une propriété de la cible.

<a id="duree-cpu-53"></a>
#### Ce que `return` et le `move` d'effet y ont changé — remesuré le 2026-08-31 (task-53)

**La paire de référence ne bouge pas d'un chiffre, et la ligne « avant » est la valeur PUBLIÉE** —
un chiffre du dossier qui se reproduit au caractère près est ce qui rend le contrôle utile.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-52 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-53 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,
28,35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out.

**⚠️ ET AUCUNE PAIRE NE PEUT MESURER LES TROIS ENTRANTES, ce qui EST la mesure** : ni
`Factory Recall`, ni `Rebuke`, ni `Sinister Poro` n'est dans **aucune** des 36 listes du corpus.
C'est le cas de `Fae Dragon`/`buff_spent` (`#duree-cpu-26`), de `combat_won`, de `Captain Farron`
(`#duree-cpu-43-3`) et d'`Icevale Archer` (`#duree-cpu-52`) pour la **cinquième** fois.

**LA SECONDE PAIRE MESURE DONC LA SORTANTE**, la seule des quatre cartes déplacées qu'un deck du
corpus porte : `Ripper's Bay` est dans les Battlefields de `Lux Infinite Combo` et de
`Vex Champion Deck`. Le « avant » est pris par **WIP-commit temporaire** — `git checkout HEAD~1 --
src/`, mesure, puis retour — et jamais par un `git stash` nu.

| `Lux Infinite Combo` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | résolutions | pas |
|---|---|---|---|---|---|---|
| avant | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 210 | 906 | 94 | 7 458 |
| après | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 210 | 906 | 94 | 7 458 |

Identique **graine par graine**, `draw` 89 / `deal_damage` 5 des deux côtés. C'est le résultat
attendu et il vaut d'être écrit : `Ripper's Bay` est un **Battlefield** que le montage pose, son
déclenchement était inerte avant et ne compile pas après — son changement de camp ne touche donc
aucun geste, ce qui est exactement ce qu'un retour au refus doit produire quand la carte concernée
n'était jouée par personne.

<a id="le-type-de-lobjet-borne-aussi"></a>
**⚠️ ET LES DEUX LISTES DE CORPUS NE BOUGENT PAS — 76 / 83, l'écart restant à 7 pour la QUATORZIÈME
fois — avec un motif NEUF.** Deux des trois entrantes en sont absentes pour le **paiement**
(`Rebuke` 2 Energy + 2 Power **Chaos**, `Sinister Poro` 2 + 1 Chaos, que les runes **Mind** du
balayage ne produisent pas). La troisième ne l'est pas : `Factory Recall` coûte **1 Energy et rien
d'autre**, et il vise un **GEAR** (355.8) — or les deux plateaux du balayage ne portent qu'une
**unité**. C'est la première fois qu'une carte manque à ces listes parce que le plateau qu'elles
montent ne porte pas le bon **TYPE** d'objet, et non parce qu'il est vide ou impayable.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-six remesures précédentes : rien ici ne juge
une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et les cartes qu'il déplace
ne sont dans aucun deck.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### `returned` quitte l'exemple du cas 3 — déménagé de `.agent/moteur.md`

**⚠️ ET `returned` A QUITTÉ CET EXEMPLE LE 2026-08-31** (task-53) : le handler `return` et son
émetteur sont écrits dans le même commit, donc le fait a un producteur et l'unique écoutante du
corpus (`Ripper's Bay`, unl-214-219) **retourne au refus**. Le compte de cette ligne descend de
**6 à 5** et l'exemple est retiré de la parenthèse plutôt que gardé barré — un cas 1 se juge sur
l'existence d'un **émetteur**, donc un événement qui en gagne un n'y a plus rien à faire. Détail :
`#returned-remesure`.

**ET `conquered` (469.1) A SUIVI LE MÊME JOUR** (tranche 2) : les **trois** exemples que cette ligne
citait ont désormais deux émetteurs sur trois, et il ne lui reste que la **pioche** (413.2.a). Ce
n'est pas un affaiblissement du cas — c'est ce qu'un cas 3 devient quand on l'écrit : le fait se
produit toujours et personne ne peut décliner ce qui le produit, seulement il est enfin **crié**.
`unemitted_event` **80 → 34** (`#conquered-remesure`).
