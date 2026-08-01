# Comment c'est vérifié

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.


```bash
php bin/phpunit                                    # 95 tests, tous verts
php bin/console lint:container                     # OK
php bin/console debug:container --tag=app.deck_analyse
make db && docker compose exec php php bin/console doctrine:schema:validate
```

- **73 tests dédiés** (13 + 4 + 45 + 11) : `HypergeometricTest` (dont le cas de référence
  40 cartes / 3 copies / main de 4 ≈ 27,73 %), `DeckAnalyseServiceTest` (dispatch, upsert,
  échec bruyant), `RiftboundDeckAnalyseTest` (un test par KPI + la borne d'usage),
  `RiftboundRecursionProfilerTest` (lecture d'AST et matching). **Chaque valeur attendue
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

<a id="bugs-trouves"></a>
## Deux bugs trouvés par la vérification sur données réelles

Les tests unitaires passaient dans les deux cas ; c'est le passage sur le vrai corpus, puis
une remarque sur la Champion Zone, qui les ont révélés.

1. **KPI 6 sous-estimait les combos d'un facteur 3 à 10** en tirant au sort le champion
   alors qu'il est en Champion Zone. Au T1, Fiora est passée de 0,3843 à 0,7937 ; Jinx de
   0,0373 à 0,3452.
2. **KPI 8 ignorait le coup garanti du champion.** Il ne mesurait que la main.

