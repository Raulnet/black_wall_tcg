# Task 204 — Nommer ou choisir en résolution, mémorisé sur l'instance

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, plan 31. Le regroupement n°1 de la 201
([`#regroupements-transversaux`](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#regroupements-transversaux)) :
trois cartes sur deux Sets posent la même question — **une valeur choisie pendant une résolution, hors de toute cible,
qu'une capacité de la même carte relit plus tard**. Un nom de sort, un tag, une unité amie. Ce moteur sait suspendre pour
une cible, un mode, un paiement, une question de Replacement, un « you may » ; il ne sait pas suspendre pour **nommer**, et
il n'a aucun champ où garder ce qui a été nommé. Règles du plan inchangées : code générique (pour X vocabulaire, pour X
moment du choix), numéros relus au `grep`, relevé d'entrée refait, ADR 0065, zéro JS, playbooks rejoués.

## Le fait

| Carte | Set / rang | Refus | Laissé par | Le moment du choix | Le vocabulaire |
|---|---|---|---|---|---|
| Fallen Feline (`ven-132-166`) | VEN 132 | `unsupported_node: name_tag` | 199 (écart n°2) | « *When you play me* » — une déclenchée | les NOMS de sorts (762) |
| The List (`unl-138-219`) | UNL 138 | `unsupported_node: name_tag` | 192 (écart n°3) | « *As you play this* » — l'étape 2 du jeu (355.1) | les TAGS (763.1) |
| Shady Spectacles (`ven-137-166`) | VEN 137 | `unsupported_ability: static:choose` | 200 (écart n°3) | « *As this is attached to a unit* » — l'attache (718) | une autre unité amie |

> **Fallen Feline** — *When you play me, name a spell. / While I'm at a battlefield, opponents can't play spells with
> that name.*
>
> **The List** — *As you play this, name a tag. (For example, Miss Fortune, Demacia, and Poro are tags.) / [Exhaust]:
> Give a unit with the named tag -2 [M] this turn.*
>
> **Shady Spectacles** — *[Equip] [1][Order] / As this is attached to a unit, choose another friendly unit. The equipped
> unit becomes a copy of that unit for as long as this is attached to it.*

## Les pièces, écrites une fois

1. **Un arrêt de plus** — `SuspensionStage::Naming` (ou le nom que le code porte déjà pour ses arrêts) : la résolution
   s'arrête et demande une valeur dans un **vocabulaire fermé**, énuméré par le moteur, jamais saisi libre. Trois
   énumérateurs, un par vocabulaire : les noms de sorts **du corpus** (762 — la règle dit « *a card name* » : tout le
   corpus du jeu, pas la main ni le deck), les tags (`TagVocabulary`, 763.1), les unités amies sur le Board. Une
   **7ᵉ source** du genre d'attente `choice` (l'écran la reçoit comme une question à options — aucune ligne de JS :
   consigner dans `plateau.md` ce que l'écran devrait montrer d'un vocabulaire long).
2. **La valeur mémorisée** — un champ sur `CardInstance` (`$named`, clefé par capacité : une carte peut nommer deux
   fois), **un schéma d'état** avec son ADR : une version dit ce qu'un payload peut PORTER ; la relecture lève sur une
   valeur inconnue. Pour `The List` la valeur naît sur l'ITEM (355.1, étape 2) puis suit la carte sur le Board ; pour
   `Fallen Feline` elle naît à la résolution de la déclenchée ; pour `Shady Spectacles` à l'attache — trois moments,
   un seul champ.
3. **Les lecteurs** — (a) une restriction de jeu par nom (« *opponents can't play spells with that name* », 366.2.a,
   relue par l'offre : `RiftboundPlayableCards`, sous la condition de lieu de la source — « *While I'm at a
   battlefield* ») ; (b) un critère de cible « *with the named tag* » (`TargetRequirement`, lu sur `$named` de la source) ;
   (c) la copie **révocable** : « *becomes a copy of that unit for as long as this is attached* » — `CopyOf` (181) dérivé
   de la valeur nommée, tant que l'attache tient (477.1.b) ; le détachement rend l'unité imprimée.
4. **Une politique CPU par vocabulaire** — `Game/Decision/` lit une vue : nommer le sort le plus présent dans la main
   adverse révélée ou, sans information, dans le deck connu (`DeckKnowledge`) ; le tag le plus porté par le Board
   adverse ; l'unité amie de plus grande Might. Un aveu (`decided_by`) quand aucune vue ne tranche. **Mécanique et
   décision découplées** (ADR 0065) : la task livre le MÉCANISME et une politique nommée ; la bonne politique vient
   des simulations.

**Ce que la task ne fait PAS** : `Deceiver` ×3 et `Mirror Image` (UNL) — la 201 les nommait « la même mémoire d'un
choix ». Relu : `Mirror Image` est déjà exécutable (la copie à la création), et `Deceiver` tient à trois autres
chantiers (le coût composé en résolution, la défausse en `ResolutionCost`, la source de copie « *another unit there* »)
cadrés dans la task-208. Ici, seule la **mémoire** s'écrit ; si la task-208 peut la réutiliser pour la source de copie, c'est
cette task qui l'aura rendue possible — le nommer dans Livrée.

## Ce qui existe (fichiers)

- `SuspensionStage`, les genres d'attente (`choice`, `target`, `pay`, `replacement`, `optional`) et leurs politiques
  CPU dans `Game/Decision/` ; `session_decisions.kind` ;
- `TagVocabulary` (763.1), le filtre par tag (`$tags`, `$anyTags`, `$lacksTags` — 185, 199) ;
- `CopyOf` (181), `TextCopies` (190), l'attache et le détachement (`Equip`, 718) ;
- `RiftboundPlayableCards` et les restrictions de jeu (`UseRestrictionNode` 199, la permission de lieu 185) ;
- `CardInstance` et la table des versions d'état (`src/Plugin/Riftbound/.agent/database.md`) ; dernier schéma **1.89**
  (ADR 0127) ;
- les tests qui tiennent les refus par leur nom (`VendettaRanks…Test`, `UnleashedRemainder…Test`).

## Tranches

- **T1 — l'arrêt et la mémoire** : `SuspensionStage`, le champ sur `CardInstance`, **le schéma et son ADR**, la 7ᵉ
  source de `choice`, les trois énumérateurs, la politique CPU nommée. Aucune carte n'entre encore ; les tests du
  mécanisme (une suspension, une reprise, une relecture qui lève sur une version ancienne portant une valeur inconnue).
- **T2 — The List et Fallen Feline** : la grammaire de `name_tag` (deux moments), les lecteurs (a) et (b), leurs tests.
- **T3 — Shady Spectacles** : le choix à l'attache, la copie révocable, son test (attache, copie, détachement, retour).
- **T4 — la mesure** : couverture globale ET par Set ; les listes qui jouent ces cartes (`grep -l`, MainDeck — les trois
  sont surtout en Sideboard : `Kennen Miracle Yt` porte Fallen Feline ; relever) ; Lux / Garen identique ; une partie
  scénarisée par carte ; 0 gel.
- **T5 — la documentation** : Livrée, écarts, Mesures, Journal des .agent, la ligne de la table des versions,
  `plateau.md` (la question à vocabulaire long), playbooks rejoués, et le **relevé des 25 restantes** mis à jour.

## Sortie attendue

−3 (VEN 11 → 9, UNL → −1). **Un schéma d'état** et son ADR. ⚖️ : aucun — l'énumérateur des noms de sorts lit le corpus
entier (762), c'est la règle ; si le coût d'une question à ~400 options à l'écran paraît un problème, c'est une
remontée de plateau, pas une décision de moteur.

## Livrée

Worktree `agent-a9151dbd795f55ede` (branche `worktree-agent-a9151dbd795f55ede`), **opus-moteur**, 2026-10-08, sur `main`
`717d0ce7` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `717d0ce7` avant toute chose).
**Les trois cartes entrent : UNL refusées 12 → 11, VEN 11 → 9** ; couverture 234 / 983 / 121 → **234 / 986 / 118**
([`#couverture-204`](#couverture-204)). **Schéma d'état 1.90** et son **[ADR 0130](../adr/0130-schema-1-90-nommer-en-resolution-memorise-sur-l-instance.md)**
(le prochain ADR est **0131**, le prochain schéma **1.91**) ; CardAst inchangé (2.176). Aucun ⚖️.

- **T1 — l'arrêt et la mémoire** (`b04df8d9`). `SuspensionStage::Naming` (762, `#nommer`) : une résolution arrêtée
  pendant que son contrôleur nomme une valeur d'un vocabulaire FERMÉ (`NamingVocabulary` : `spell_name` 762, `tag` 763,
  `other_friendly_unit` 355.5), posé par `NameInstruction` (`EffectExecutor` `#nommer-sarrete`, `PlayCard` `#nommer`) ;
  la réponse (`PlayCard::name()`) écrit `NamedChoice` sur la SOURCE, clefé par la capacité qui nomme
  (`CardInstance` `#ce-qui-a-ete-nomme`, effacé au franchissement de la ligne Board, 124.1). La 7ᵉ source de `choice`
  (`name:{étape}:{k}`) : `RiftboundNamingChoice` porte les trois énumérateurs (les 257 noms distincts des sorts du corpus
  sans jeton, lus en base ; `TagVocabulary`, 117 tags ; `EffectExecutor::otherFriendlyUnits()`, le lecteur unique de
  l'arrêt, de la garde et de l'offre), la question servie aux deux sièges (`vocabulary`, `options`), la vue CPU ; le
  routeur, l'avance CPU et la projection la lisent à la profondeur d'une résolution suspendue. Politique
  `MostReadNamingPolicy` (`most_read_name`, `Game/Decision/Naming/`, ADR 0065) : le sort que l'adversaire montre le plus
  dans son Trash (108.2.d), le tag que portent le plus d'unités adverses, l'unité amie de plus grande Might ; l'aveu
  `first_offered_name` quand aucune lecture ne tranche. Schéma 1.90 : `suspended.stage: naming`, `named`,
  `copyOf.whileAttachedBy` (la relecture LÈVE). `NamingStageTest` (10 tests, effet monté à la main, aucune carte).
  Lux / Garen rejoué sur ce commit : identique graine par graine.
- **T2 — The List et Fallen Feline** (`38ff62b7`). `name_tag` compilé par `NameShape` (sans `names` → tag ; `card_name`
  → nom de sort ; autre → refus `name_tag:names:{x}`). « *a unit with the named tag* » : `TargetRequirement::$hasNamedTag`
  (`#du-tag-nomme`), lu au balayage de `RiftboundTargetView` sur la source. « *opponents can't play spells with that
  name* » : `PassivePermission::PlayNamedSpells` (`play_spells` + `permissionFilter: {hasNamedCard: true}`, sinon refus
  `permission:play_spells:unnamed`), relu par `PermissionRestrictions::forbidsTheNamedSpell()` (`#le-sort-nomme`) à
  l'offre (`RiftboundPlayableCards`, `play_forbidden` / `play_spells`) ET au Process of Play (`PlayCard::begin()`,
  054.1), sous la condition de lieu de la source (364.3.a). `NamedInResolutionCardsTest` (3 parties scénarisées).
- **T3 — Shady Spectacles** (`bbf33b81`). `AttachedChoiceShape` (`#le-choix-a-lattache`) : la passive « *As this is
  attached …* » est acceptée, et l'`[Equip]` de la carte ajoute après son `attach` de soi-même l'arrêt `naming`
  (`other_friendly_unit`, clef `rules_text:1`) puis `NamedCopyInstruction` : le porteur devient la copie de l'unité
  choisie, la copie TENUE par la source (`CopyOf` `#tant-que-attache`) ; le Cleanup la rend dès que la source ne lui est
  plus attachée (`Cleanup` `#la-copie-qui-ne-tient-plus`, 718.1, 477.1.b). `ChoiceAsAttachedCopyTest` (attache, choix,
  copie, détachement, retour ; aucune autre unité amie → aucune question).
- **T4 — la mesure** ([`#cpu-204`](#cpu-204)) et **T5 — la documentation** (ce dossier, la ligne 1.90 de la table des
  versions, `#nommer-en-resolution`, `plateau.md` `#nommer-dans-un-long-vocabulaire`, le [relevé des 20
  restantes](#releve-204)), en un commit.

**`Deceiver`** : la mémoire de T1 (`named`, `other_friendly_unit`, `NamedCopyInstruction`) est ce que la task-208 pourra
réemployer pour « *a copy of another unit there* » — pas écrit ici.

<a id="ecarts-204"></a>
### Écarts au cadrage, nommés

1. **`The List` nomme à la RÉSOLUTION de sa déclenchée de pose, pas sur l'item à l'étape 2.** Le cadrage dit « *la valeur
   naît sur l'ITEM (355.1, étape 2) puis suit la carte sur le Board* ». La grammaire écrit « *As you play this* » comme
   une déclenchée `card_played` sur soi (le même nœud qu'`Ivern, Friend to All`, que la 185 exécute ainsi —
   `OptionChoiceShape` `#le-moment`), et un permanent résout à sa finalisation (419.4.a) : la valeur naît donc sur
   l'instance déjà au Board, et un seul arrêt (de résolution) sert les trois moments. Ce qui change est un MOMENT : entre
   la pose et la résolution de la déclenchée, une fenêtre de Reactions voit `The List` sans tag nommé — son seul lecteur
   (la cible de l'activée) n'y trouve alors personne. Écrire la 355.1 sur l'item demanderait un second arrêt sur un item
   Pending et un transfert item → instance ; aucune carte du corpus ne le distingue aujourd'hui.
2. **« *As this is attached* » est posé par l'`[Equip]` de la CARTE, pas par toute attache.** `AttachedChoiceShape`
   ajoute les deux pas à une activée qui attache la source elle-même ; une attache par une autre carte (`[Weaponmaster]`
   821, « *attach it* ») ne pose pas la question. Une ré-attache au même porteur (434.1.g, rien ne bouge) repose aussi la
   question. Aucune liste ne joue `Shady Spectacles`.
3. **La copie est STOCKÉE puis rendue, pas dérivée à chaque lecture.** Le cadrage dit « *`CopyOf` dérivé de la valeur
   nommée, tant que l'attache tient* » : tout lecteur des caractéristiques lit le `cardId` (`CopyOf`
   `#la-copie-est-une-caracteristique-derivee`), donc la copie se pose par `becomingACopyOf()` avec la marque
   `whileAttachedBy`, et le Cleanup la rend (`revertingTheCopy()`). Une unité déjà copie (une `Reflection`) revient à son
   imprimé, pas à sa copie précédente : la marque ne garde qu'une origine (477.1.b.1.b) — aucune liste ne combine les deux.
4. **Les noms de sorts se lisent EN BASE et incluent Radiance** (257 noms) : le corpus importé est tout le corpus (762 :
   « *legal in the Format* »), Set partiel compris. Une base sans corpus n'aurait aucun nom à offrir — l'arrêt ne
   s'ouvrirait pas sans valeur (`outstanding()` rend `null`).
5. **La lecture de la politique CPU est PUBLIQUE et ne lit pas `DeckKnowledge`.** Le cadrage dit « *le sort le plus
   présent dans la main adverse révélée ou, sans information, dans le deck connu* » : aucune main révélée ne se mémorise
   et lire la liste adverse serait une information cachée ; la vue compte les sorts du Trash adverse (108.2.d). Une
   politique nommée, jamais la bonne (ADR 0065).
6. **Le numéro du cadrage pour l'interdiction est faux** : « *366.2.a* » parle des passives qui altèrent un COÛT depuis la
   zone d'où la carte se joue ; l'interdiction est la 054.1 (« *Cards that forbid … supersede …* ») sous la condition de
   la 364.3.a. Relus aussi : 107.1.d, 108.2.d, 124.1, 132.1, 355.1, 355.5, 355.10.d.2, 359.3.e.6, 364.3.a, 419.4.a,
   477.1.b, 477.1.b.1, 477.1.b.1.b, 710, 718, 718.1, 740.1.a, 762, 762.1, 762.2, 763, 763.1, 821.1.c.
7. **Les trois cartes sont « exécutables sans effet »** (983 → 986) et pas « avec effet » : une unité et deux gear n'ont
   pas d'effet de JEU — leurs textes sont une déclenchée, une passive et une activée.
8. **Le plafond `RiftboundPlayableCardsTest` bouge de deux** (`The List`, `Shady Spectacles`, jouables sur le plateau de
   mesure) ; `Fallen Feline` n'y entre pas — elle demande un Power Order que les runes Mind du test ne produisent pas.
   `GameSessionUnplayableHandTest` change de témoin refusé (`Mel, Newly Awakened` remplace `Fallen Feline`).
9. **L'« avant » CPU a été rejoué sans régénérer les artefacts** : `Ast/` est identique entre `717d0ce7` et `HEAD`
   (`git diff 717d0ce7 HEAD -- src/Plugin/Riftbound/Ast` vide), la stance de l'écart n°8 de la 203 ; les fichiers
   nouveaux de `Game/` et `Service/` ont été retirés pour la passe « avant » puis restaurés par `git checkout HEAD --`.
10. **Une seule liste porte une des cartes, au Sideboard** (`Kennen Miracle Yt`, `Fallen Feline`) : aucune paire autre que
    la référence ne se mesure ; trois fichiers de parties scénarisées en tiennent lieu.
11. **Le relevé d'entrée annonçait « 25 restantes » à mettre à jour** (Sortie T5) ; le plan en comptait 23 après la 203 —
    le relevé de sortie compte **20** ([`#releve-204`](#releve-204)).

<a id="mesures"></a>
## Mesures

<a id="releve-entree-204"></a>
### Le relevé d'entrée — `main` `717d0ce7`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **234 / 983 / 121** (dont 4 déclencheurs inertes, 2 instructions
inertes) ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 51 · 225 · 12**, **VEN 38 · 188 · 11**, RAD 7 · 43 · 98
(Set partiel, non touché). **23 impressions refusées sur les cinq Sets publiés** — les trois de la task sous leur nom :

| Carte | Refus d'entrée (carte) | Refus par capacité |
|---|---|---|
| `unl-138-219` The List | `unsupported_node` · `name_tag` | #0 `name_tag` ; #1 `targeting_effect` · `modifier:filter:hasNamedTag` |
| `ven-132-166` Fallen Feline | `unsupported_node` · `name_tag` | #0 `name_tag` ; #1 `unsupported_ability` · `static:permission:play_spells` |
| `ven-137-166` Shady Spectacles | `unsupported_ability` · `static:choose` | #0 (l'`[Equip]`) aucun ; #1 `static:choose` |

Les 20 autres sont celles du [relevé de sortie](#releve-204), inchangées.

<a id="couverture-204"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`717d0ce7`) | après T2 (`38ff62b7`) | après (`bbf33b81`) |
|---|---|---|---|
| global (avec effet / sans effet / refusées) | 234 / 983 / 121 | 234 / 985 / 119 | **234 / 986 / 118** |
| dont déclencheur inerte · instruction inerte | 4 · 2 | 4 · 2 | 4 · 2 |
| UNL (288) | 51 · 225 · 12 | 51 · 226 · 11 | **51 · 226 · 11** |
| VEN (237) | 38 · 188 · 11 | 38 · 189 · 10 | **38 · 190 · 9** |
| OGS · OGN · SFD | 0 · 0 · 0 refusées | idem | 0 · 0 · 0 refusées |
| RAD (148, non touché) | 7 · 43 · 98 | idem | 7 · 43 · 98 |

<a id="cpu-204"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Listes qui jouent les trois cartes (`grep -il` sur les 37 `Resources/Decks/*.txt`) : **`Kennen Miracle Yt` porte `1 Fallen
Feline` au Sideboard** ; aucune ne joue `The List` ni `Shady Spectacles`, aucune MainDeck n'en porte. Seule la référence
se mesure. « Avant » rejoué dans le worktree sur le code de `717d0ce7` (écart n°9), « après » sur `bbf33b81` ; la même
paire avait aussi été rejouée sur le commit T1 (`b04df8d9`), identique.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence, avant, après T1 et après |

**0 gel sur 90 parties** (« Terminées 30/30 », « sans gagnant : 0 » aux trois passes). Les cartes que la task fait
entrer, qu'aucune MainDeck ne joue, sont tenues par des parties scénarisées : `NamedInResolutionCardsTest` (`The List`
nomme `ivern` et ne vise plus que l'unité qui le porte ; `Fallen Feline` nomme `Hextech Ray`, le sort est refusé à l'offre
et au Process of Play adverses tant qu'elle est à un Battlefield, et plus quand elle rentre à la Base),
`ChoiceAsAttachedCopyTest` (attache, choix, copie, détachement, retour), `NamingStageTest` (le mécanisme).

<a id="gardes-204"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 306 tests, OK** (3 notices PHPUnit, les mêmes qu’à la base) — 4 290 à l’entrée, +16 (`NamingStageTest` 10, `NamedInResolutionCardsTest` 3, `ChoiceAsAttachedCopyTest` 3) ; les refus nommés des trois cartes retirés de quatre recensements, `RefusalCodeTest` et `RiftboundPlayableCardsTest` mis à jour, `GameSessionUnplayableHandTest` change de témoin |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 306) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 131 (ADR 0130) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(`-d memory_limit=2G`) sur la base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-204"></a>
## Le relevé des 20 restantes — ce sur quoi la 205 se cadre (`main` + task-204)

**20 impressions refusées sur les cinq Sets publiés (15 noms)** : OGS, OGN, SFD à zéro ; UNL 11 (8 noms) ; VEN 9 (6 noms).
Chacune garde son refus ; le plan 31 (205 → 209) les prend par regroupement.

| Carte | Nom | Refus | Détail | Task du plan 31 |
|---|---|---|---|---|
| `unl-050-219` | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | 209 |
| `unl-086-219` | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | 209 |
| `unl-089-219` | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | 206 |
| `unl-089a-219` | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | 206 |
| `unl-139-219` | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | 208 |
| `unl-146-219` | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` | 206 |
| `unl-168-219` | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` | 205 |
| `unl-182-219` | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` | 206 |
| `unl-199-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-star-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `ven-039-166` | Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | 205 |
| `ven-040-166` | Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | 208 |
| `ven-069-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | 207 |
| `ven-069a-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | 207 |
| `ven-089-166` | Wild Claw | `targeting_effect` | `empower:determiner:self` | 207 |
| `ven-145-166` | Curator of the Sands | `unsupported_trigger` | `filter:none` | 205 |
| `ven-157-166` | Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | 206 |
| `ven-192-166` | Curator of the Sands | `unsupported_trigger` | `filter:none` | 205 |
| `ven-192-star-166` | Curator of the Sands | `unsupported_trigger` | `filter:none` | 205 |

La 205 (les faits du tour que la grammaire perd) se cadre sur `Crumbling Sands`, `Curator of the Sands` ×3 et `Undying
Loyalty` ; la colonne « Task » reprend le [cadrage du plan 31](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets).

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.90** de la table des versions (« *rien n'a été nommé, toute
  copie est permanente* », ADR 0130), « La dernière est la 1.90 », `NamingVocabulary::from()` ajouté aux relectures qui
  lèvent.
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#nommer-en-resolution` (un seul arrêt pour
  nommer un sort, un tag ou une autre unité amie ; ses trois lecteurs).
- `src/Plugin/Riftbound/.agent/plateau.md` — `#nommer-dans-un-long-vocabulaire` (la septième forme de `choice` à
  l'écran : une liste filtrable, la valeur nommée lisible sur la carte ; remontée, zéro JS).
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
