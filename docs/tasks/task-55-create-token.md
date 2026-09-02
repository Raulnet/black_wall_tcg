# Task 55 — `create_token` (180-187), le premier Game Object créé EN PARTIE

**Cadrée le 2026-08-31, CINQUIÈME et dernière task du plan 4 — affectée à OPUS** (mécanisme
vraiment neuf : fabriquer un Game Object en cours de partie). **Discipline de contexte** : jamais
un fichier >400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` ; coverage par
`--format=json --output=fichier` + python filtré ; `make test` par `tail -5`. **Règle
transverse** : rejoue la mesure d'entrée ; contradiction de périmètre → arrêt et rapport.

## Le fait

```
185.    Tokens are not cards.        185.3.a. Tokens do not have costs.   185.3.b. … no domains.
186.    Tokens are Created on the board or the Chain and cannot exist elsewhere.
186.1.  If a token is put into any Non-Board Zone besides the chain, it CEASES TO EXIST.
187.    [la RÈGLE définit les tokens standard : Recruit 1M, Sprite 3M+Temporary, Sand Soldier 2M,
        Mech 3M, Gold gear ("[Reaction][>] Kill this, [E]: [Add] [A]"), Reflection 0M, Bird 1M+Deflect]
```

C'est le cas d'`[Accelerate]` un cran plus loin : **les caractéristiques sont écrites par la
règle** (187), pas par la carte — donc le moteur peut les porter sous `Game/` sans lire le corpus.
Et le corpus porte **10 cartes token** (`superTypes: token` : `unl-t01` Baron Pit, `unl-t02` Bird,
`unl-t03` Brush, `unl-t04` Buff, `sfd-t03`/`unl-t05` Gold, `ven-t04` Recruit, `unl-t06`
Reflection, `unl-t07` Sprite, `unl-t08` XP Tracker) — l'identité qu'une projection décrit.

## Mesure d'entrée (2026-08-31, `main` vert 2 256/41 400, coverage 22/155/1 003 — à REJOUER)

- **101 nœuds `create_token` / 99 cartes**, `unsupported_node: create_token` = **29** en premier
  obstacle. Le descripteur est INLINE (`{cardTypeIds, tags, might, entersReady,
  grantedKeywordIds}`) + `destination` (`base` owner controller ; `battlefield` à location LIÉE),
  parfois `bindingId` et `onlyIfAbsent`.
- **Par token** : Gold ×32, Recruit ×19, Sprite ×11 (dont 9 `entersReady: true` — la 184.1),
  Bird ×7 (`deflect`), Mech ×7, Sand Soldier ×7, Shadow Clone ×6, Reflection ×5, Tentacle ×3,
  Baron Pit (un BATTLEFIELD) ×3, `null` ×1.

## Références

`RiftboundGameSetup` (le compteur d'identifiants par (siège, carte) — la collision de la task-43
T2), `Boardgame`/`CardInstance` (`moveTo()`, la ligne 124.1), `Kill` (428 — le chemin qu'un token
tué NE suit PAS jusqu'au Trash, 186.1), `RiftboundCardLocator`/les décrivants de projection (une
instance doit porter un `cardId` que le corpus décrit), `Cleanup`, `AdditionalCost`
`#qui-ecrit-le-montant` (le précédent « la règle écrit »), `GameEvent` (`unit_buffed` : un
émetteur naît avec son geste — vérifier si un événement `token_created`/`card_played`-like est
écouté avant d'en crier un). Règles : 180-187, 359.2, 149.

## Spécification — une tranche moteur, des refus par leur nom

1. **⚖️ n°1 (tranché) — un token créé EST une `CardInstance` dont le `cardId` est la carte token
   du CORPUS** qui correspond au descripteur (Recruit → `ven-t04`, Bird → `unl-t02`, Gold →
   `sfd-t03`/`unl-t05` — l'appariement descripteur ↔ carte se fait par type+tag+Might et se
   VÉRIFIE par un test sur le corpus, jamais par un nom en dur dans `Game/`). Un descripteur SANS
   carte token au corpus (Mech, Sand Soldier, Shadow Clone, Tentacle) est refusé
   `create_token:no_corpus_card:{tag}` : une instance que la projection ne peut pas décrire serait
   un carton invisible à l'écran. La règle 187 reste l'AUTORITÉ des caractéristiques — le corpus
   fournit l'identité, pas les stats (les deux se confrontent dans le test d'appariement).
2. **⚖️ n°2 (tranché) — l'identifiant d'instance vient d'un compteur DU PLATEAU**, sérialisé —
   probablement une montée de schéma Boardgame (1.28), dans la discipline habituelle (lecture
   ancienne exacte : « aucun token n'a jamais été créé ») : un compteur dérivé du nombre
   d'instances re-collisionnerait après une mort, le piège exact de la task-43 T2. Préfixe
   distinct des `p{siège}:{carte}:{n}` du montage.
3. **La 186.1 est la moitié qui ne se voit pas** : un token qui quitte le Board (tué, retourné,
   défaussé) CESSE D'EXISTER — il ne va ni au Trash ni en main. À poser au point de passage
   UNIQUE (`moveTo()` franchissant la ligne Board/Non-Board, où la 124.1 vit déjà), jamais dans
   chaque handler ; les événements du geste (permanent_killed…) partent AVANT, comme pour une
   carte (le look-back 808.1.d.3 doit encore trouver quoi ? — mesurer si un Deathknell de token
   existe ; sinon nommer). Un test le tient dans les deux sens (tué → disparu ; `return` sur un
   token → disparu, pas en main).
4. **Refus par leur nom, chacun mesuré** : `create_token:sprite:temporary` (le Sprite accorde
   `[Temporary]` (816) qu'AUCUN handler n'applique — le créer sans serait un token PERMANENT là
   où la carte le tue au prochain tour : le moteur appliquerait PLUS que la carte, le sens non
   sûr) ; `:reflection` (la copie, 185.3.a.2) ; `:battlefield` (Baron Pit — créer un lieu
   change `GameMode::battlefieldCount()` et le plateau servi, une task à part) ; `:onlyIfAbsent`
   si le prédicat n'est pas lisible ; le descripteur `null`. **Le périmètre qui ENTRE** :
   Recruit, Bird, Gold (et leurs destinations base/battlefield lié si la table de liaisons
   résout — sinon refus nommé). Note : le Gold porte sa propre capacité activée
   (« Kill this, [E]: [Add] [A] ») dont coût et effet ont des handlers depuis les tasks 29/51 —
   si son artefact token la compile, un Gold est un gear ACTIVABLE ; mesurer, ne pas supposer.
5. **La destination** suit la 184.2 et le type (359.2.d pour un gear) ; `entersReady` suit la
   184.1 quand le nœud le dit. Un token entre par le MÊME chemin d'arrivée sur le Board que le
   reste (Cleanup, désignations, écoute du détecteur — la garnison écoute depuis la task-39).

### Mesures de fin

Coverage avant/après (somme close : 29 = entrantes + refus nommés + plus profond), les deux
listes de corpus, les neutralisés, `game:measure` Lux/Garen graine par graine + une paire choisie
sur ce que le deck JOUE (des créateurs de tokens exécutables — des Recruits qui se battent
changent des issues : publier tel quel) ; `make test`/`test-suites-check`/`stan` (baseline
inchangée)/`cs`/`rules-check` après régénération du census. Documentation : dossier (« livrée »,
écarts mesurés), `.agent/moteur.md` (`#duree-cpu-55`), `.agent/database.md` si schéma 1.28, bloc
`effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

Sprite/`[Temporary]` (816 — la task voisine de la liste des mots-clefs), Reflection/la copie,
Baron Pit/le battlefield créé, Shadow Clone/Mech/Sand Soldier/Tentacle (pas de carte token au
corpus), le token `Buff`/`XP Tracker`/`Brush` (des marqueurs physiques, pas des Game Objects à
créer par effet — vérifier et nommer), tout JS/CSS (la projection décrit une instance comme une
autre — vérifier qu'un token à la Base/garnison est servi par les champs existants, et nommer ce
qui manquerait sans l'écrire).

---

## Tranche LIVRÉE (2026-08-31)

### La couverture, et la SOMME CLOSE des 29

`riftbound:effects:coverage` rend **22 / 155 / 1 003 → 23 / 165 / 992**, `inert` **7** inchangé.

Le motif opaque `unsupported_node: create_token` valait **29 cartes** et vaut **ZÉRO**. La somme se
referme au chiffre près — **29 = 12 + 6 + 11** :

| Ce qui leur arrive | Combien | Détail |
|---|---|---|
| refusées **par leur nom** | **12** | `create_token:battlefield` 3, `:destination:choice` 3, `:destination:battlefield` 2, `:no_corpus_card:Sand Soldier` 2, `:no_corpus_card:Shadow Clone` 2 |
| refusées **plus profond** | **6** | `targeting_effect: modifier:determiner:self` +2 (`sfd-020-221`, `sfd-020a-221`), `unsupported_keyword: temporary` +3 (`ogn-094-298`, `ogn-106-298`, `unl-048-219`), `unsupported_effect: recycle` +1 (`ogn-212-298`) |
| **entrent** | **11** | 1 jouable (`sfd-070-221`) + 10 exécutables |

Les onze entrantes : `ogn-275-298` (Altar to Unity, un Battlefield), `sfd-069-221` / `unl-222-219`
(Plundering Poro), `sfd-070-221` (Wages of Pain, **le seul sort**), `sfd-130-221` (Treasure Hunter),
`sfd-155-221` (Honest Broker), `sfd-220-221` (Treasure Hoard, un Battlefield), `unl-153-219`
(Carrion Dredger, le Bird), `unl-185-219` / `unl-228-219` / `unl-228-star-219` (Bloodharbor Ripper,
une Legend). Aucune ne sort.

**Le vocabulaire du rapport bouge d'une ligne** : `create_object` passe de « sans handler » à
« **exécutable** », règle **439**. Rien d'autre du `--format=json` ne diffère hors des lignes
ci-dessus.

### Les deux listes de corpus — et l'écart passe de 8 à 9

`RiftboundPlayableCardsTest` : **81 → 86** (plateau vide) et **89 → 95** (une unité au Battlefield).

**CINQ entrantes des deux côtés** — `sfd-069-221`, `sfd-130-221`, `sfd-155-221`, `unl-153-219`,
`unl-222-219`, des unités qui posent un Gold ou un Bird et ne ciblent rien — et **UNE dans la
seconde seule**, `Wages of Pain` : elle **cible** (« *Deal 3 to a unit at a battlefield* »), donc
elle grandit la seconde liste sans grandir la première. C'est le **TROISIÈME** mouvement de cet écart
en quinze mesures, après `En Garde` (task-35, 6 → 7) et `Block` (task-54, 7 → 8), et toujours pour la
même raison. `AT_A_BATTLEFIELD_SPELLS` passe de deux à **trois** avec elle (355.10.b).

### Les déclencheurs neutralisés — 7, inchangé, et le détail est publié

`inert` = **7** avant comme après : `unit_stunned` ×6, `card_seen_while_looking` ×1. Aucun émetteur
n'est né dans cette tranche, donc rien ne devait bouger.

### La remesure CPU contre CPU

**La paire de référence NE BOUGE PAS D'UN CHIFFRE**, et la ligne « avant » est la valeur **publiée**
par la task-54 :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-54 (publié) | 17 / 34 / **24,5** / σ5,2 | 20 / 10 | 497 | 2 326 | 57 | 335 | 12 443 |
| task-55 | 17 / 34 / **24,5** / σ5,2 | 20 / 10 | 497 | 2 326 | 57 | 335 | 12 443 |

Suite identique **graine par graine**, mêmes effets résolus (`draw` 190, `deal_damage` 93,
`kill` 52), 0 Burn Out. **⚠️ Et `Garen Proving Grounds` porte pourtant une entrante** — `Altar to
Unity` (ogn-275-298) —, donc ce zéro est mesuré et non attendu : la table des effets résolus ne
compte **aucun** `create_object`, ce qui est exact — la 485.4 ne place que **deux** Battlefields en
Duel, et celui-là n'est pas de la partie.

**LA SECONDE PAIRE EST CHOISIE SUR CE QUE LE DECK JOUE**, la leçon de
`.agent/mesures.md#la-densite-de-liste-nest-pas-une-densite-de-plateau` appliquée d'entrée : les
**36 listes** ont été balayées avant de choisir, et `Rumble Champion Deck` est la seule à porter
**trois** entrantes au MainDeck (3 `Plundering Poro`, 2 `Wages of Pain`, 1 `Treasure Hoard`).
L'adversaire est `Lux Proving Grounds`, qui n'en porte aucune, pour ne faire varier qu'une chose.
Son `.playbook.json` est **périmé** (`event:card_played` n'est plus apparié — un état antérieur du
dépôt, sans rapport avec cette task), donc les deux sièges tournent sous `unplayable_first_turn`,
exactement comme `Vex Champion Deck` à la task-54.

| `Rumble Champion Deck` / `Lux Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | `create_object` | pas |
|---|---|---|---|---|---|---|---|---|
| avant (WIP-commit, `git checkout HEAD~1 -- src/`) | 17 / 58 / **30,6** / σ11,6 | **0 / 30** | 485 | 2 062 | 49 | 452 | **0** | 13 707 |
| après | 18 / 58 / **29,4** / σ11,0 | **1 / 29** | 552 | 2 199 | 66 | 505 | **61** | 14 169 |

**Soixante et un tokens créés sur trente parties**, et un deck qui perdait ses trente parties en
gagne une. `deal_damage` 136 → 167 et les choix de cible 49 → 66 disent la seconde moitié : `Wages
of Pain` compile enfin, donc elle **vise** — le token n'est que la moitié de ce que la carte fait.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-huit remesures précédentes : rien ici ne juge
`unplayable_first_turn`. Ce qui est mesuré est le **nombre de cartes jouables** et les objets qu'elles
posent, jamais une stratégie — et personne ne **choisit** de créer un token, il vient avec la carte.

### Les écarts au cadrage, NOMMÉS et mesurés

1. **⚠️ LE CORPUS PORTE QUATORZE CARTES TOKEN ET NON DIX.** Le cadrage listait dix identifiants ;
   la mesure (`classification.superTypes` contient `token`) en rend **14** — les quatre oubliés sont
   les tirages multiples (`ogn-271-298`, `ogn-272-298`, `ogn-273-298` pour `Recruit`, `ogn-274-298`
   pour `Sprite`). C'est ce qui rend l'appariement **ambigu par construction** et ce qui a demandé un
   choix canonique.
2. **⚠️ L'ÉTAT D'ENTRÉE NE SE DÉRIVE PAS DU TYPE — le cadrage et le premier jet se trompaient.**
   L'arbitrage disait « *`entersReady` : zéro occupant dans le périmètre, pas de branche* », sur une
   mesure qui lisait `entersReady: false` comme un défaut de grammaire. Le compte réel : **30 des 32
   nœuds Gold** viennent d'une carte qui imprime « *play a Gold gear token **exhausted*** », c'est-à-
   dire une **184.1 en toutes lettres**. Dériver l'état du type (359.2.d — un gear entre PRÊT) aurait
   rendu ce Gold tapable le tour même, donc **plus que la carte**. Le descripteur est donc lu, et le
   refus `create_token:enters_ready` n'existe pas : `true` est honoré, et il n'a de toute façon aucun
   occupant atteignable (Sprite et Reflection butent plus tôt). `CreatedToken`
   `#le-descripteur-ecrit-letat`.
3. **⚠️ LA DISTRIBUTION DES REFUS PRÉVUE ÉTAIT UNE DISTRIBUTION DE NŒUDS, PAS DE CARTES.** Le plan
   annonçait onze Sprite sous `temporary`, cinq Reflection sous `no_corpus_card`, sept Mech, trois
   Tentacle… ; le rapport compte des **cartes**, et un refus se pose sur la **première** chose qui
   bloque. Résultat mesuré : `temporary` ne gagne que **3** cartes, et `no_corpus_card` n'apparaît que
   pour `Sand Soldier` (2) et `Shadow Clone` (2) — `Reflection`, `Mech` et `Tentacle` ne s'y montrent
   pas du tout, leurs cartes butant ailleurs. C'est le mouvement de Ganking, d'Ambush, d'Accelerate et
   de Deflect **relu à l'envers**, pour la sixième fois.
4. **⚠️ `TokenIdentity` (l'interface) A ÉTÉ ÉCRITE PUIS RETIRÉE.** Le premier jet posait une interface
   et une implémentation Doctrine ; la seconde n'a jamais existé, et les huit tests de compilateur
   sans base auraient demandé un double déclaré à la main — donc deux verdicts d'appariement, celui
   des tests et celui de `riftbound:effects:coverage`. `RiftboundTokenIdentity` lit le **fichier**
   `cards.normalized.json` (le précédent `Ast\Index\CardTypes`), il y a une implémentation et un
   verdict. C'est la machinerie sans entrée de la task-04, évitée avant d'être payée.
5. **⚠️ LE `21 / 155 / 1 003` DU `CLAUDE.md` RACINE ÉTAIT PÉRIMÉ D'UNE CARTE** : la mesure d'entrée
   rejouée rend **22 / 155 / 1 003**, et c'est le dossier qui avait raison. Corrigé dans une phrase
   datée.
6. **⚠️ ET UN ACCIDENT DE BASE A EU LIEU, nommé plutôt que tu** : la suppression de la base jetable a
   été tapée avec le `DATABASE_URL` placé **après** l'argument `sh -c`, donc il n'a jamais été
   appliqué et c'est `black_wall_tcg_test` — la base de **test** — qui a été supprimée. C'est
   exactement l'accident que le docblock de `riftbound:game:measure` annonce (« *une commande qu'un
   `DATABASE_URL` mal placé transforme en accident* »). Réparé par `make db-test` dans la minute, et
   la base jetable supprimée ensuite par la ligne correcte. Aucune donnée suivie n'est concernée : la
   base de test est **entièrement dérivée**.

### Ce qui n'a PAS été écrit, et pourquoi

- **aucun événement `token_created`** : mesuré, zéro capacité du corpus l'écoute. Un cri sans oreille
  est la machinerie sans entrée que ce dépôt refuse — et `EventProducer` `#vacuite` demande de le
  **re-mesurer** au prochain chantier plutôt que de le tenir pour acquis ;
- **aucune branche pour `onlyIfAbsent` ni pour la 184.1 « prête »** : les deux formes existent au
  corpus et sont refusées **par leur nom**, la première parce qu'elle demande une condition
  d'existence au rang de l'instruction, la seconde parce qu'elle n'a aucun occupant atteignable ;
- **aucune ligne de JS, de CSS ni de gabarit** : un token est une `CardInstance` de plus à la Base,
  donc `RiftboundBaseView` le décrit avec les champs existants — nom, illustration, `exhausted`. Le
  seul écart nommé est qu'un token **n'a pas de coût imprimé** (185.3.a), donc la vignette affichera
  un coût vide ; c'est une remontée au design et non un défaut de payload.
