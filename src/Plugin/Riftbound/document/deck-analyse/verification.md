# Comment c'est vérifié

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.


```bash
php bin/phpunit                                    # 149 tests, tous verts
php bin/console lint:container                     # OK
php bin/console debug:container --tag=app.deck_analyse
make db && docker compose exec php php bin/console doctrine:schema:validate
docker compose exec php php bin/console app:deck:analyse --game=riftbound
```

- **124 tests dédiés** (13 + 7 + 93 + 11) : `HypergeometricTest` (dont le cas de référence
  40 cartes / 3 copies / main de 4 ≈ 27,73 %), `DeckAnalyseServiceTest` (dispatch,
  versionnage, échec bruyant), `RiftboundDeckAnalyseTest` (un test par KPI, la borne d'usage
  et le snapshot de composition), `RiftboundRecursionProfilerTest` (lecture d'AST et
  matching). **Chaque valeur attendue
  est écrite à la main en coefficients binomiaux dans le commentaire du test** — asserter
  contre une valeur produite par le code ne prouverait que sa cohérence avec lui-même.
- Les KPI probabilistes sont testés sur des **fixtures AST contrôlées**
  (`tests/Plugin/Riftbound/Fixtures/CardAst/`) et non sur le corpus réel, pour que le
  résultat ne dépende pas de l'état des artefacts générés. **Ces fixtures doivent avoir la
  forme des vrais artefacts** : celle de la carte Flow modélisait le mot-clé en
  `keyword_grant`, une forme que le pipeline ne produit nulle part, et faisait donc passer
  au vert un chemin que le corpus réel n'empruntait pas — le même angle mort que celui
  décrit en [« État des données »](usage-bound.md#flow). Elle est alignée sur `alternate_play_cost`, et une fixture d'octroi
  (`grantedKeywordId`) vérifie en négatif que donner Flow à une autre carte n'est pas
  l'avoir.
- Un test fait exception et vise
  volontairement les **vrais** artefacts : celui qui fige les 9 cartes de récursion ([« État des données »](usage-bound.md#flow)).
  Il ne se contente plus de les énumérer — il **balaie tout le corpus** par le profileur et
  compare la liste complète. L'énumération seule est un garde-fou à sens unique : elle
  détecte une carte qui disparaît, jamais une qui apparaît, et c'est exactement ce qui
  s'est produit à l'arrivée de Vendetta ([« État des données »](usage-bound.md#flow)).
- `doctrine:schema:validate` : base en phase avec le mapping ⇒ la migration écrite à la
  main est correcte, `make db-diff` ne produirait rien.
- Les 16 decks ont été analysés sans erreur, et **aucun ne s'épuise aux paramètres par
  défaut** (KPI 12) : la borne de validité couvre toute la fenêtre partout, ce qui est la
  vérification que ce KPI ne se déclenche pas tout seul. Il ne bouge qu'en lui donnant le
  profil de pioche d'un deck qui creuse ([les boucles de ressources](limits.md#boucles-de-ressources)).
- **Le KPI 11 est le premier à vraiment séparer les decks du corpus.** Là où
  `requiredCopies` donne le même chiffre partout et `medianTurn` le même T4, `keepable`
  s'étale de 0,50 à 0,94 :

  | Deck | Copies payables au T1 | `keepable` | Gain d'un mulligan de 2 |
  |---|---|---|---|
  | Annie Proving Grounds | 19,00 | 0,9411 | +0,0470 |
  | Shen Champion Deck | 15,55 | 0,8819 | +0,0819 |
  | Rumble Champion Deck | 14,00 | 0,8462 | +0,0995 |
  | Zed / Fiora / Viktor | 12,00 | 0,7866 | +0,1226 |
  | Lux Proving Grounds | 9,00 | 0,6668 | +0,1512 |
  | Garen Proving Grounds | 6,00 | **0,5025** | **+0,1580** |

  Les deux colonnes varient **en sens inverse**, ce qui est la vérification de bon sens du
  modèle : plus la courbe basse d'un deck est faible, plus le mulligan lui rapporte. Garen
  garde sa main une fois sur deux et gagne trois fois plus à mulligan qu'Annie.
- **`keepableWithChampion` égale `keepable` sur les 13 decks** : aucun Chosen Champion du
  corpus n'est payable avec 2 runes. Le champ n'est pas mort pour autant — c'est le même
  écart que le KPI 8 mesure à partir du tour où le champion devient abordable — mais au T1 il
  ne sauve personne, et le dire évite de croire que la Champion Zone rattrape une main morte
  dès le premier tour.
- **Le découpage en familles ([les décisions de conception](limits.md#decisions)) est un déplacement, pas une réécriture — et c'est la suite
  de tests qui le prouve.** Sur les 86 tests, seuls 2 ont bougé, tous deux à cause du
  changement de seuil ([le seuil de consistance](limits.md#seuil-de-consistance)) et non du déplacement ; les 84 autres, qui asservissent chaque
  nombre à un calcul écrit à la main, sont passés au vert sans être touchés.
- **La loi multivariée est vérifiée contre la loi marginale qu'elle généralise** : la somme
  des répartitions où un groupe donné apporte au moins 1 doit égaler `atLeast(..., 1)` sur
  ce groupe. Si les deux divergent un jour, c'est l'énumération jointe qui est fausse, pas
  la marginale — et c'est elle que le KPI 8 utilise.

**La suite est entièrement verte.** L'échec préexistant `OpenAiSchemaCompatibilityTest`,
signalé par ce document depuis sa création, a été **supprimé** (2026-08-02) : il vérifiait
que `CardAst.schema.json` respecte les contraintes des Structured Outputs d'OpenAI (ni
`const`, ni `oneOf`, `additionalProperties: false` partout). Plus rien n'envoie ce schéma à
un LLM — `OpenAiClient` n'a aucun appelant — et le `const` qu'il refusait est délibéré :
c'est ainsi que le schéma épingle le `kind` de chaque nœud. Le test contraignait donc la
conception du schéma au nom d'un consommateur qui n'existe plus.

<a id="permissions"></a>
## Ce que la vérification des KPI 20-22 a donné

Les trois KPI de mots-clés ont été mesurés sur les 16 decks importés
(`make db` puis lecture directe des payloads). Quatre résultats méritent d'être notés,
dont deux sont des vérifications *négatives* — celles qui prouvent qu'un mécanisme ne se
déclenche pas tout seul.

- **`astCoverage` sort à 156/156 sur les unités du corpus** ([KPI 21](kpi-board.md#kpi-21)).
  C'est la garantie que la sous-estimation structurelle du profileur — une carte sans AST lit
  comme sans mot-clé — ne joue nulle part ici. Le champ reste rapporté : le jour où un set
  arrive avant ses artefacts, le chiffre le dira au lieu de laisser croire à un deck sans
  Assault.
- **`offIdentityCopies` vaut 0 et `unusedDomains` est vide sur les 15 decks complets**
  ([KPI 22](kpi-permission.md#kpi-22)). Le corpus respecte donc intégralement 103.1.b et
  103.3.a.1, ce qui est la vérification que le test d'inclusion ne produit pas de faux
  positif. Un mécanisme de conformité qui signalerait quelque chose partout ne mesurerait que
  lui-même.
- **Le seizième deck, `Yi Proving Grounds`, ressort à `runesInIdentity: 0` et
  `offIdentityCopies: 36`** — parce qu'il n'a **pas de Legend** : 4 lignes de sa liste ne
  correspondent à aucune carte importée, ce que `riftbound:decks:import` signale depuis
  toujours. Le KPI retrouve la lacune par un chemin entièrement indépendant, sans lire le
  rapport d'import. C'est le même genre de convergence que les trois KPI qui tombent d'accord
  sur Jayce ([KPI 18](kpi-board.md#kpi-18)).
- **Le KPI 20 sépare le corpus là où « en main » seul ne le séparait pas.** `Lux Proving
  Grounds` tient autant d'interaction qu'`Annie` (14 copies, 0,908 d'en avoir une au T1) et
  n'en paie que 0,345, son coût moyen étant de 4,36 runes ; `Zed` tombe à **0,000** payable au
  T1. Les deux lectures ne se contentent pas de différer d'un peu — elles changent le
  classement.

Un cas particulier vaut d'être écrit parce qu'il n'était pas cherché : **Zed est le seul deck
sans aucune copie `[Reaction]` et sans réponse payable au T1, et son Legend porte pourtant une
ability `[Action]` à coût nul disponible dès le tour 1.** Les deux KPI répondent sur le même
deck et aucun ne le voit seul — c'est précisément pour ça qu'ils sont dans la même famille
([`kpi-permission.md`](kpi-permission.md)).

<a id="effets"></a>
## Ce que la vérification des KPI 23-25 a donné

Les trois KPI d'effets ont été mesurés sur les 16 decks, en relisant les lignes
`deck_analyse` écrites par `app:deck:analyse` — donc en vérifiant le chemin de persistance
en même temps que le calcul.

**Le résultat le plus important est arrivé avant le code.** L'ensemble d'effets du
[KPI 23](kpi-board.md#kpi-23) devait contenir `banish`, qui a l'air d'être le retrait le plus
fort du jeu. Un dépouillement des 13 cartes concernées a montré qu'**une seule** retire un
corps adverse : les autres se bannissent elles-mêmes, creusent leur propre deck ou vident leur
propre trash. Aucun test unitaire ne l'aurait attrapé — l'arithmétique aurait été juste sur un
modèle faux, exactement comme pour `getConvertedCost()`. C'est la lecture du corpus qui l'a
évité, et c'est la troisième fois que cette méthode paie.

Ensuite, sur les nombres :

- **Vex ne joue que du `stun`** — 11 copies sur 6 cartes, pas un `kill` ni un `deal_damage`.
  Le KPI retrouve une signature d'archétype sans qu'on la lui donne.
- **Garen a 3 copies de réponse et 0 inconditionnelle**, seul deck du corpus dans ce cas : il
  *a l'air* d'avoir des réponses, aucune ne part en jouant la carte. C'est ce que la colonne
  `unconditionalCopies` existe pour montrer.
- **Lux Infinite Combo tient 1 copie de réponse sur 39** (0,026). Le deck combo ne prétend pas
  interagir et le chiffre le dit sans détour.
- **Le [KPI 24](kpi-board.md#kpi-24) contredit un diagnostic antérieur, et c'est le premier à
  le faire.** Trois KPI convergeaient pour dire que Jayce ne dispute pas les battlefields ;
  il fabrique en réalité **+35,7 % de Might** en tokens, dont 3 entrant prêts. Le diagnostic
  reste sévère, il était surestimé.
- `astCoverage` sort à **100 % sur les 16 decks**, donc rien n'est sous-compté faute
  d'artefact.
- **Les 16 decks sont légaux** ([KPI 25](kpi-permission.md#kpi-25)) : `bannedCopies` vaut 0
  partout, ce qui est la vérification négative que le contrôle ne se déclenche pas tout seul.

Un effet de bord vaut d'être noté : les analyses de version 1 portent `algorithm_version = 1.0`
et celles de version 2 `1.1`. La colonne fait exactement ce pour quoi elle a été ajoutée —
dire qu'un écart entre deux versions vient du code et non du deck — dès le premier lot qui la
suit.

<a id="versionnage"></a>
## Le versionnage, vérifié en base

Les tests unitaires couvrent l'ajout, le remplacement et le premier `--replace` sur un deck
sans historique. Le comportement a aussi été rejoué sur la vraie base, parce que le
numérotage `max + 1` et la contrainte d'unicité ne s'observent qu'en SQL :

| Commande | Résultat en base |
|---|---|
| `app:deck:analyse --deck="Shen Champion Deck"` | v1 |
| la même, relancée | v2 — la v1 est intacte |
| `… --replace --on-the-draw` | **toujours v2**, `parameters.onThePlay` passé à `false` |

`doctrine:schema:validate` a d'ailleurs trouvé une erreur que la migration écrite à la main
avait : passer de `OneToOne` à `ManyToOne` ne supprime pas seulement l'index unique sur
`deck_id`, il faut aussi **créer l'index simple** que Doctrine attend sur une colonne de
jointure. La migration remplaçait l'un sans créer l'autre, et seul `schema:validate` le
disait — les tests passaient, la commande tournait.

<a id="bugs-trouves"></a>
## Quatre défauts trouvés par la vérification sur données réelles

Les tests unitaires passaient dans les quatre cas — ils vérifiaient une arithmétique correcte
sur un modèle faux. Ce sont le passage sur le vrai corpus et **deux relectures des règles par
le propriétaire du projet** qui les ont révélés.

0. **Le coût d'une carte était lu `énergie + power` au lieu de `max(énergie, power)`** —
   l'erreur la plus coûteuse de cette couche, présente depuis `getConvertedCost()` et
   propagée dans **cinq KPI** (8, 10, 11, 14, 16). Recycler une rune pour du Power n'est pas
   l'épuiser : les mêmes runes paient les deux moitiés du coût
   ([le coût en runes](kpi-resources.md#cout-en-runes)). Conséquences mesurées : le sommet du
   corpus passe d'un fantôme à 16 à un réel à 12, plus aucune carte n'est structurellement
   impayable (`beyondRuneDeck` tombe de 3 cartes à 0), et `affordable` avance d'un tour sur
   toutes les cartes qui portent du Power.

   **Ce que ça dit de la méthode** : aucun test, aucune mesure de corpus et aucune relecture
   de code ne l'aurait attrapé, parce que tout était cohérent avec la définition posée au
   départ. Seule la confrontation à la règle elle-même — 164.2.b n'a pas de symbole `[E]`,
   et 414.1.b n'interdit que d'épuiser deux fois — pouvait le faire. Les KPI dérivés d'une
   règle doivent citer la règle **et** son mécanisme, pas seulement son numéro : le docblock
   fautif citait bien « 164.2 » tout en en tirant la mauvaise conclusion.

3. **Le KPI 16 était, dans sa première version, `costCurve.mean` déguisé.** Il comparait les
   runes cumulées au coût cumulé tiré ; or la demande vaut `moyenne × cardsSeen(T)` et le
   budget ne dépend pas du deck, donc le classement des 16 decks se reproduisait **à partir
   des seules moyennes, sans le corpus**. Trouvé en rejouant le classement dans un script de
   trois lignes, pas en relisant le code — un KPI redondant passe tous les tests unitaires.
   Refait sur la queue de la distribution ([`kpi-resources.md#kpi-16`](kpi-resources.md#kpi-16)),
   où Viktor (moyenne la plus basse du corpus) déverrouille deux tours après Shen.

1. **KPI 6 sous-estimait les combos d'un facteur 3 à 10** en tirant au sort le champion
   alors qu'il est en Champion Zone. Au T1, Fiora est passée de 0,3843 à 0,7937 ; Jinx de
   0,0373 à 0,3452.
2. **KPI 8 ignorait le coup garanti du champion.** Il ne mesurait que la main.

