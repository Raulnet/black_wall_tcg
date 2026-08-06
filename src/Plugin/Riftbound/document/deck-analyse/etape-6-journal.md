# Étape 6 — journal de chantier

> **L'état officiel de l'étape est dans [`roadmap.md`](roadmap.md#etape-6)**, qui reste le seul
> endroit du dossier disant ce qui n'existe pas encore. Ce fichier ne le duplique pas : il porte
> le **chemin** — le découpage en tâches, ce que chacune vérifie, et ce qu'elle a trouvé. Il
> disparaît le jour où l'étape est livrée ; la roadmap, elle, ne dira jamais que « livrée ».
>
> Les interdits de l'étape sont dans [`roadmap.md`](roadmap.md#etape-6-interdits) et ne sont pas
> recopiés ici. Le premier — *ne pas simuler ce qui se calcule* — est celui que la tâche 0 a
> invoqué contre le cadrage lui-même.

**Périmètre : mains et mulligan. Pas un tour de jeu.** La 118 reste dehors.

<a id="iso"></a>
## La contrainte qui gouverne tout le reste : **iso avec une vraie partie**

> Décision prise le 2026-08-06, avant toute ligne de code.

**La simulation emprunte les services du jeu. Elle n'en réimplémente aucun.** Une manche simulée
est montée exactement comme une manche jouée : un plateau vide, deux joueurs, un deck chacun ;
on place le Legend et le Champion, on constitue Main Deck et Rune Deck, on mélange, on pioche —
dans l'ordre que le règlement déploie, pas dans un ordre commode.

C'est-à-dire : **`RiftboundGameSetup::setUp()`**, qui fait déjà tout cela de la 110 à la 116, et
`Boardgame` / `Player` / `Zone` / `CardInstance` pour l'état. Une simulation de N mains est N
appels à ce service avec N graines, pas une boucle d'échantillonnage écrite à côté.

### Pourquoi c'est la bonne contrainte

Un raccourci était disponible et il est maintenant **fermé** : tirer les mains directement dans
les tableaux d'une `RiftboundDeckComposition`. Il aurait été plus rapide, et il aurait produit
une seconde implémentation du mulligan — celle qu'on mesure — à côté de celle que le moteur
jouera. Les deux auraient divergé, et l'écart mesuré serait devenu un écart entre deux codes au
lieu d'un écart entre un modèle et le jeu.

Ici, **le mulligan qu'on mesure est le mulligan qu'on jouera.** C'est aussi ce qui fait que
l'étape 6 livre un morceau de moteur et pas seulement un chiffre.

### Ce que ça impose, concrètement

| Conséquence | Détail |
|---|---|
| La politique est du **niveau jeu** | mais elle ne voit ni `Player` ni `CardInstance` : une [vue masquée](#t2-vue) de scalaires |
| `CardInstance` ne porte **qu'un `cardId`** | ni coût, ni domaine, ni texte — voir `CardInstance:27-36` |
| Donc la donnée carte se **résout** | et pas par un service : `RiftboundDeckComposition::$mainCards` est déjà clefé par `originId`, et c'est la deck list du joueur ([tâche 2](#t2)) |
| N manches = **N mises en place complètes** | build de composition, deux mélanges, tirage de battlefield, à chaque fois |
| Le coût doit être **mesuré avant de choisir N** | et non estimé — c'est une tâche, pas une remarque |
| Le deck vient de la **base**, comme en partie | `setUp()` prend des entités `Deck` |

**Interdit ajouté à ceux de l'étape** ([les cinq autres](roadmap.md#etape-6-interdits)) :
*aucune boucle d'échantillonnage parallèle au moteur*. Si mesurer demande un raccourci que le
jeu ne prend pas, c'est la mesure qui change, pas le chemin.

| # | Tâche | État |
|---|---|---|
| [0](#t0) | Relecture à froid du cadrage | **faite** (2026-08-06) |
| [1](#t1) | Le cadrage refait dans `roadmap.md` | **faite** (2026-08-06) |
| [2](#t2) | La politique de mulligan comme objet nommé | **faite** (2026-08-06) |
| [3](#t3) | Le Recycle, et son ordre aléatoire (416.1 + 416.5) | **faite** (2026-08-06) |
| [4](#t4) | Déplacer la borne : 116 → 117 | **faite** (2026-08-06) |
| [5](#t5) | La commande, et le message qui annonce l'arrêt | **faite** (2026-08-06) |
| [6](#t6) | La mesure, sur son propre axe | **faite** (2026-08-06) |
| [7](#t7) | Les gardes | **faite** (2026-08-06) |
| [8](#t8) | Le contrefactuel apparié, et le **coût de ne pas savoir** | **faite** (2026-08-06) |

---

<a id="t0"></a>
## 0. Relecture à froid du cadrage — **faite**

Demandée avant d'écrire une ligne, et elle a bien fait : **elle dément le cadrage**, comme
l'étape 9 avant elle. Le périmètre reste bon, sa justification est fausse.

### Ce qui tient

Les cinq numéros de règle sont exacts — 116, 117, 117.1, 117.2, 117.3 → 416.1, 118 — et vérifiés
un par un contre `document/RiftboundCoreRules_en_EN.md` (l. 154-159, 1305-1316). La borne est
bien dans le code (`RiftboundGameSetup`, docblock l. 24-29). Le déterminisme est bien déjà acquis :
`Boardgame::randomizerFor()` (l. 319) dérive un flux par opération **et par occurrence**, donc un
mulligan tire sans déplacer le hasard d'un shuffle.

### Ce que la mesure dément

Le cadrage affirme que `mulliganGain` et `openingHandKeep.afterMulligan` reposent « non pas sur de
l'arithmétique mais sur une **hypothèse de modélisation** » qu'il s'agit de mettre à l'épreuve.
C'est faux : **la forme close est algébriquement identique à « voir m cartes de plus »**.

`RiftboundDrawKpi:136` calcule `base + (1 − base) × dug`. Mesuré pour tout nombre de copies et
tout m, à la précision machine :

```
after[m]  ==  atLeastOne(39, copies, 4 + m)
```

| copies | m | `after[m]` | `atLeastOne(39, k, 4+m)` | écart |
|---|---|---|---|---|
| 1 | 1 | 0,1282051282 | 0,1282051282 | 0,00e+0 |
| 2 | 2 | 0,2874493927 | 0,2874493927 | 5,55e-17 |
| 3 | 1 | **0,3452237663** | **0,3452237663** | 0,00e+0 |
| 3 | 2 | 0,4029981398 | 0,4029981398 | 0,00e+0 |

Écart maximal sur les neuf combinaisons : **5,55e-17**, c'est-à-dire zéro.

Ce `0,3452` n'est pas un nombre nouveau : c'est **exactement** la valeur que
[`usage-bound.md`](usage-bound.md#burn) publie déjà comme `inHand` d'un 3-of au T1. Le « gain du
mulligan » est la pioche du tour 1, réécrite.

### Les trois conséquences

1. **Simuler cela tomberait sous le premier interdit de l'étape elle-même.** Ce n'est pas une
   hypothèse bruitée à valider, c'est une loi hypergéométrique exacte déguisée. Un échantillonnage
   la reproduirait au bruit près et n'apprendrait rien.
2. **Le « piège du périmètre » ne piège rien.** Le cadrage consacre son plus long paragraphe à
   416.1 — ne pas retirer les cartes écartées, la population reste à 39. Mais le fond du deck
   **n'entre jamais dans le calcul** : le modèle traite le mulligan comme des pioches gratuites.
   Le garde-fou protège une arithmétique qui ne le sollicite pas. *(Il reste juste pour la
   simulation, qui elle manipulera un vrai deck — mais il n'est pas le piège annoncé.)*
3. **Ce que le modèle suppose n'est pas ce que le docblock dit.** Il ne suppose pas seulement que
   les cartes écartées ne sont pas la bonne : il suppose que le joueur **écarte toujours m
   cartes**, m imposé de l'extérieur. `after[0]`, `after[1]`, `after[2]` sont trois réponses à
   mulligan forcé, et aucune n'est la question qu'on pose à une partie.

### Ce qu'une simulation mesurerait vraiment

**Le choix est endogène.** Un joueur décide m *en regardant sa main*. La quantité intéressante —
« que tient un joueur qui suit la politique P » — est **un** nombre, pas trois, et aucune forme
close ne la produit, puisque m est une fonction de la main tirée. C'est cela, et seulement cela,
qui échappe à l'hypergéométrique.

S'y ajoute une incohérence que seule une main partagée peut lever : le [KPI 3](kpi-draw.md) est
**par carte**, chaque ligne supposant que l'écart n'a pas touché *cette* carte-là. Deux lignes du
même tableau supposent donc deux mulligans contradictoires. Une décision réelle est unique et doit
servir tous les critères à la fois.

### Deux points de règle à corriger dans le cadrage

- **416.5 manque au tableau**, qui s'arrête à 416.1 : deux cartes recyclées simultanément vont au
  fond **dans un ordre aléatoire**. Inobservable dans une fenêtre de 4 cartes, mais c'est une
  opération aléatoire de plus — et non nommée, c'est exactement ce qui rend un snapshot non
  rejouable.
- **« L'ordre du tour est un paramètre, pas un détail » est surestimé.** En duel, chacun pioche
  dans son propre deck : l'ordre n'est observable que si une politique lit le compte de mulligan de
  l'adversaire. À écrire comme une condition, pas comme une affirmation.

---

<a id="t1"></a>
## 1. Le cadrage refait dans `roadmap.md` — **faite** (2026-08-06)

Ce que la tâche 0 imposait de réécrire dans la section [étape 6](roadmap.md#etape-6) :

- [x] Justification remplacée : « mettre à l'épreuve une hypothèse de modélisation » devient
      « mesurer une décision que la forme close ne peut pas prendre » — l'endogénéité de m.
- [x] L'identité mesurée `after[m] == atLeastOne(39, k, 4+m)` y est écrite, avec son écart max.
      C'est elle qui interdit de valider ces champs par échantillonnage, et elle doit rester
      lisible pour la prochaine relecture.
- [x] **416.5** ajoutée à la table des règles, avec sa conséquence (`recycle:mulligan:{siège}`).
- [x] 117.2 gagne au passage l'ordre que la table taisait : **on pioche avant de recycler**,
      117.3 disant « Finally ». Trouvé en tâche 0 mais pas dans sa liste de corrections.
- [x] L'ordre du tour ramené à une condition : observable seulement si une politique lit
      l'adversaire.
- [x] Le paragraphe sur 416.1 **change de rôle** plutôt que de contenu — le garde reste juste
      pour la simulation, qui manipule un vrai deck, mais il ne protège pas la comparaison,
      que la forme close mène sans jamais toucher le fond du deck.
- [x] Les cinq interdits sont conservés, et le premier est annoté : la relecture a dû l'invoquer
      **contre le cadrage lui-même**.
- [x] Un **sixième** interdit s'ajoute, issu de la [contrainte iso](#iso) : aucune boucle
      d'échantillonnage parallèle au moteur.
- [x] La contrainte iso elle-même est résumée dans le livrable, avec renvoi ici.
- [x] La section renvoie à ce journal, et le tableau d'état aussi — il n'est plus orphelin.

**Rien de tout cela n'a changé le périmètre** : mains et mulligan, toujours.

---

<a id="t2"></a>
## 2. La politique de mulligan comme objet nommé — **faite** (2026-08-06)

Une politique est une fonction **pure et déterministe** : *(main, contexte)* → indices écartés,
avec 0 ≤ nombre ≤ 2 (117.1). Elle porte un **nom**, et ce nom voyage avec le résultat — une valeur
simulée dont on ne peut pas nommer la stratégie n'est comparable à rien.

Elle est du **niveau jeu** ([contrainte iso](#iso)) : sa main est une liste de `CardInstance`,
celle que `Player::$hand` porte réellement, et pas une composition de deck.

<a id="t2-vue"></a>
### La règle d'information — tranchée le 2026-08-06

> **Est consultable ce qu'un joueur peut voir.** Sa main au moment du mulligan, et la
> **composition** de ses propres piles — puisque chacun connaît sa deck list. **Jamais l'ordre.**

C'est la contrainte iso qui rend cette règle nécessaire plutôt que théorique : sous le montage
réel, une politique qui reçoit un `Player` peut appeler `Zone::cards()`, qui rend **la liste
ordonnée** du main deck comme du rune deck. Elle connaîtrait la partie entière. Rien dans le
code ne l'en empêche aujourd'hui, et rien ne signalerait qu'elle l'a fait.

La frontière tombe entre deux lectures de la même pile, et c'est la seule distinction qui
compte :

| Lecture | Autorisée ? | Pourquoi |
|---|---|---|
| composition du rune deck (12 runes, tel split) | **oui** | c'est sa deck list |
| composition du main deck (39 cartes, telles copies) | **oui** | idem |
| **ordre** de l'une ou l'autre | **non** | c'est le mélange, personne ne le connaît |
| main de l'adversaire | **non** | privée |

**Le mécanisme n'est pas un second modèle de données — c'est le masquage que la couche HTTP
devra faire de toute façon.** L'objet PHP de la partie reste **complet** : toutes les cartes,
tous les decks, tout l'ordre. C'est au moment de répondre au navigateur que le privé est masqué,
et le joueur en session ne reçoit que le public. La politique consomme **cette même projection**,
pour son siège, plus la composition non ordonnée de ses propres piles.

> **La simulation est l'arbitre — elle voit tout. La politique est un joueur — elle voit le
> masqué.**

Une seule définition de « ce que le joueur X peut voir », donc, consommée par l'API et par l'IA.
Deux définitions dériveraient, et **la dérive serait invisible** : le jour où le masquage HTTP se
resserre sans que la politique suive, l'IA tricherait sans que rien ne le signale.

C'est aussi ce qui sauve la mesure de la [tâche 8](#t8) : si oracle et politique lisent la même
chose, l'écart « coût de ne pas savoir » vaut zéro par construction et on croit la politique
parfaite.

**État des lieux : cette couche n'existe pas.** `Boardgame::jsonSerialize()` dump tout, sans
notion de destinataire — les deux joueurs, toutes les zones dans l'ordre, et :

```php
'rngSeed' => $this->rngSeed,
'rngOperationCounts' => $this->rngOperationCounts,
```

La graine sérialisée est une fuite à elle seule : `Boardgame::deriveSeed()` étant `public
static`, un joueur qui la reçoit **rejoue tous les mélanges à venir**. L'étape 6 est le premier
client de ce masquage, pas son propriétaire — mais elle est ce qui le rend nécessaire.

Cette frontière survit très largement au mulligan : toute décision d'IA future s'y heurtera. La
construire sous la plus petite décision du jeu — 0, 1 ou 2 cartes — est le meilleur moment
qu'on aura.

**Ce que ça règle au passage :** la politique du KPI 11 (« écarter ce qui n'est pas jouable au
tour 1 ») devient légitime sans réserve. Aucune rune n'est channelée à la 117 — le channel est
en Channel Phase (315.3.b), donc après la 118, et il prend du **dessus** du Rune Deck (430.1).
La politique ne peut donc pas savoir *quelles* runes elle aura ; elle connaît la distribution de
son propre split, ce que le KPI 11 moyenne déjà. C'est la même information, et l'écart mesuré
porte bien sur l'hypothèse du KPI 11.

### Ce qui a été écrit

- [x] **Le contrat** — `Game/Decision/Mulligan/MulliganPolicy` : `name()` et `decide(MulliganView)`,
      qui rend un `MulliganDecision`. Les implémentations vivent à côté, ce que
      la vue a rendu possible : ne portant que des scalaires, elle n'entraîne aucune entité
      Doctrine dans `Game/`.
- [x] **La vue masquée** — `Game/Decision/Mulligan/MulliganView` + `MulliganCardView`, construites par
      `Service/GameSetup/MulliganViewFactory`, seule classe à voir les deux côtés.
- [x] **`MulliganDecision`** — la décision **et le nom de ce qui l'a décidée**, en un seul objet,
      pour que l'oublier soit impossible plutôt que déconseillé. Il fait respecter la 117.1 (deux
      cartes au plus, jamais deux fois la même) plutôt que de lui faire confiance, avec son
      exception propre — `MulliganPolicyViolationException`, distincte de
      `GameSetupFailedException`, qui parle d'un **deck** qui ne peut pas entrer en jeu : ici le
      deck va bien et c'est la décision qui est fausse.
- [x] **Politique « garder »** (`keep`) — écarter zéro. Témoin **et** garde de non-régression : la
      seule décision qui reproduit l'état que la 116 laissait.
- [x] **Politique « entrée déclarée »** (`declared`) — clefée par siège ; un siège sans consigne
      garde sa main, l'absence d'instruction n'étant jamais « décide pour moi ».
- [x] **Politique « KPI 11 »** (`unplayable_first_turn`) — les deux clauses d'`isPayable()`, à
      l'identique.

**Le service de résolution `cardId` → carte n'a pas eu lieu d'être**, et c'est le bon résultat :
une main de la 117 ne contient que des cartes du Main Deck, et
`RiftboundDeckComposition::$mainCards` est **déjà** clefé par `originId`. La résolution est donc un
lookup dans exactement le document qu'un joueur a le droit de connaître par cœur — sa liste. Aucun
accès plus large n'est offert, parce qu'aucun ne serait légitime.

<a id="t2-prediction"></a>
### La subtilité, tranchée : la politique prédit, et on nomme l'écart

« Jouable au tour 1 » dépend des runes channelées, or **au moment de la 117 aucune ne l'est** — le
channel est en Channel Phase (315.3.b), donc après la 118, et il prend du **dessus** du Rune Deck
(430.1). La politique ne peut pas savoir *quelles* runes elle aura. Elle prédit, à partir de deux
choses qu'un joueur connaît réellement :

- combien de runes il channelera : **2** (315.3.b), **+1** pour le siège qui commence second
  (485.7) — deux nombres adossés à une règle, aucune constante de réglage ;
- si son propre Rune Deck peut fournir les Domaines d'une carte, ce qui est un fait de deck list.

**Et là où elle diverge nécessairement du KPI 11, c'est écrit dans son docblock plutôt que caché.**
Le KPI 11 moyenne sur les splits de runes que le tour 1 peut produire, parce qu'il répond une
probabilité. Une politique doit **choisir**, et il n'y a rien à moyenner à la 117 : elle teste donc
le **plafond** de fourniture du deck — ces Domaines sont-ils payables un jour — là où le KPI pondère
des issues. Les deux prédicats ne sont pas le même, et la différence fait partie de ce que la
mesure montrera au lieu d'être quelque chose qu'elle doive dissimuler.

**Le départage est déclaré, pas dérivé.** La 117.1 autorise deux cartes et une main de quatre peut
en compter trois ou quatre d'injouables ; ni les règles ni le KPI 11 ne disent lesquelles garder.
Celle-ci écarte les plus chères d'abord — les plus loin d'être jouables — et départage les coûts
égaux par la position en main : arbitraire, mais déterministe. Ce choix est une propriété de *cette*
politique, et pouvoir le dire est exactement pourquoi une politique porte un nom.

### Ce que les tests tiennent

24 tests, dont deux qui ne portent pas sur un comportement mais sur la **structure** :
`decide()` ne peut recevoir qu'un `MulliganView`, et `MulliganView` n'expose que cinq propriétés —
une sixième qui apparaîtrait sans qu'on y pense fait rougir le test. Et sur un vrai montage, deux
graines différentes donnent le **même** `runeSupply` : si un ordre fuyait dans la vue, les deux
différeraient.

---

<a id="t3"></a>
## 3. Le Recycle, et son ordre aléatoire — **faite** (2026-08-06)

- [x] **`Zone` savait déjà faire.** Le docblock de `Zone::add` le disait : *« callers needing
      "bottom" use insertAt(0, ...) instead »*. Aucune méthode à ajouter.
- [x] **416 est écrite comme l'action générale qu'elle est**, `Game/Action/Recycle`, et non comme
      une étape du mulligan : 117.3 y renvoie par son numéro, et le corpus l'appelle ailleurs
      (`Vi, Destructive` en coût, `Garbage Grabber`, `Dr. Mundo, Expert`). Un mulligan en est le
      premier appelant, pas le propriétaire.
- [x] 416.1 — au fond du **Main Deck** (416.1.a), de son **propre** propriétaire (416.1.c), d'où
      un argument `Player` qui est l'owner et jamais l'agissant.
- [x] **416.5** — deux cartes ou plus y vont dans un **ordre aléatoire**, tiré du flux nommé
      `recycle:mulligan:{siège}`.
- [x] 117.1 → 117.2 → 117.3 dans cet ordre, dans `Game/Action/PerformMulligan`.
- [x] `Game/Action/Draw` extrait la pioche « depuis le dessus », que la 116 faisait déjà en ligne
      dans le setup et que la 117.2 refait à l'identique.
- [x] `MulliganOutcome` porte le compte-rendu : le siège, le nom de la politique, les cartes
      écartées et les cartes piochées — par `originId`, pas par `instanceId`, un identifiant
      d'instance étant un artefact de cette manche.

**416.5.a n'est pas 416.5, et seule la seconde est implémentée.** Vers le Rune Deck, l'ordre est
« of their owner's choosing » — une décision, et ce moteur n'a qu'une couche de décision, celle
du mulligan. `toRuneDeck()` est donc **absente plutôt que devinée**, exactement la posture que la
117 elle-même a reçue tant que rien ne pouvait la décider.

<a id="t3-rng"></a>
### Le hasard n'est demandé que lorsque 416.5 s'applique

`Recycle` demande son randomizer au `Boardgame` au lieu de le recevoir, et **seulement à partir
de deux cartes**. `randomizerFor()` incrémente un compteur d'occurrence que le snapshot stocke :
tirer un flux pour une carte seule — qui n'a aucun ordre à randomiser — y inscrirait un recyclage
aléatoire qui n'a pas eu lieu. Le compteur est fait pour être lu.

<a id="t3-ordre"></a>
### Le test de l'ordre, et pourquoi douze tests ne le voyaient pas

Avec 35 cartes en pile, **piocher-puis-recycler et recycler-puis-piocher donnent le même état** :
les écartées vont au fond, les pioches viennent du dessus, les deux ne se croisent jamais. Le
premier test écrit prétendait vérifier l'ordre et serait passé dans les deux cas.

L'ordre n'est observable que sur une pile **trop courte pour la repioche** : recycler d'abord et
les cartes écartées reviennent aussitôt en main. Le test utilise donc un main deck de 4 cartes,
que la main d'ouverture vide entièrement — un deck illégal au sens de la 103.2, ce qui est sans
importance puisque le setup rapporte au lieu d'imposer, et c'est le plus petit qu'il accepte.

**Vérifié en inversant les deux appels** : ce test échoue, et c'est le **seul** des treize.

---

<a id="t4"></a>
## 4. Déplacer la borne : 116 → 117 — **faite** (2026-08-06)

- [x] `setUp()` reçoit `$mulliganPolicies`, clefé par siège.
- [x] **Dette de la [tâche 3](#t3) remboursée** : `drawOpeningHand()` a disparu au profit de
      `Game/Action/Draw`, le constructeur changeant de toute façon.
- [x] Le mulligan s'exécute **dans l'ordre du tour** (117), à partir de `firstPlayerIndex`.
- [x] Le docblock est réécrit ; celui du test aussi (« 110 à 117, et délibérément pas 118 »).
- [x] `RiftboundSetupResult` porte `mulliganOutcomes`, un `MulliganOutcome` par siège.
- [x] `SessionStatus::Setup` reste l'état final : la 118 est toujours dehors.

<a id="t4-defaut"></a>
### Aucune politique par défaut, et c'est l'ancien docblock qui l'exige

La borne est **conditionnelle** : avec une politique par siège, le setup va jusqu'à la 117 ;
sans, il s'arrête à 116 comme avant. Ce n'est pas de la compatibilité ascendante, c'est
l'argument que l'ancien docblock donnait pour s'arrêter :

> Running it with an invented "I keep my hand" would produce a state indistinguishable from one
> where both players were consulted and declined.

Il tient toujours, donc **rien n'est défaulté**. Un appelant qui veut que les deux gardent le dit
en nommant `KeepHandPolicy`, et le résultat enregistre alors qu'une politique nommée `keep` en a
décidé. Aucune politique reste ce que c'était : personne n'a été consulté.

`wentThroughMulligan()` est la question qui distingue les deux — un test vérifie que garder sous
politique laisse **exactement les mêmes cartes** que ne pas être consulté, et un enregistrement
différent. Compter `mulliganOutcomes` ne dirait pas cela.

Une politique pour un seul siège est **refusée** (117 fait perform *aux joueurs*, au pluriel) :
un appelant qui n'en nomme qu'un a oublié l'autre, il n'a pas demandé une partie à moitié.

<a id="t4-ordre"></a>
### L'ordre du tour est respecté, et reste inobservable — le dire vaut mieux que le sous-entendre

La boucle part du First Player parce que la 117 le dit, mais **rien ne peut encore le constater**
et l'écrire est plus utile que de laisser croire l'inverse. Chaque siège pioche dans son propre
deck, donc l'ordre ne peut pas changer une issue ; la seule valeur inter-sièges qu'une politique
voit est `MulliganView::$opponentHandCount`, que la 117.2 ramène à quatre.

Il deviendra observable le jour où une vue portera le **compte de mulligan** de l'adversaire —
information publique à une table — et la boucle est déjà dans le bon ordre pour ce jour-là.
Ajouter ce champ aujourd'hui serait spéculatif : aucune politique ne le lirait.

**Ce que la tâche laisse faux, et que la [tâche 5](#t5) doit corriger tout de suite** :
`riftbound:game:init` affiche encore *« Stopped before rule 117 (Mulligan): a player decision,
with no decision layer to make it »*. La seconde moitié est désormais mensongère — la couche de
décision existe, la commande ne sait simplement pas encore la demander.

---

<a id="t5"></a>
## 5. La commande, et le message qui annonce l'arrêt — **faite** (2026-08-06)

- [x] `--mulligan1` / `--mulligan2` : un **nom** de politique ou des positions en main (`0,2`).
- [x] Le message dit désormais la bonne règle et la bonne raison.
- [x] Le compte-rendu par siège est affiché : politique, cartes écartées, cartes piochées.
- [x] Le snapshot d'un état post-mulligan **se restaure à l'identique** — et ce test n'existait
      nulle part.

<a id="t5-catalogue"></a>
### Résoudre une politique depuis son nom n'est pas un besoin de la CLI

`MulliganPolicyCatalog` vit dans `Game/Decision/Mulligan/` et non dans `Command/`, parce que c'est
le **pendant de `name()`** : chaque valeur simulée stocke le nom de la stratégie qui l'a produite,
donc relire ce nom est la même opération que parser une option. Un seul endroit décide ce qu'un nom
signifie, sinon un résultat stocké et une ligne de commande pourraient ne pas être d'accord.

**Aucun alias.** `unplayable_first_turn` est long pour une ligne de commande et le reste : une
seconde orthographe ferait deux noms pour une seule stratégie, alors que tout l'intérêt du nom est
qu'une mesure remonte à exactement un comportement. Un test vérifie l'aller-retour — ce qu'une
politique s'appelle est ce qui résout vers elle — et un autre refuse `unplayable` tout court.

<a id="t5-message"></a>
### Le message ne s'excuse plus, il dit ce qui s'est passé

L'ancien — *« Stopped before rule 117 (Mulligan): a player decision, with no decision layer to make
it »* — était vrai jusqu'à ce qu'il y en ait une, et la [tâche 4](#t4) l'avait laissé mensonger. Il
y en a maintenant deux, selon le chemin :

| Situation | Message |
|---|---|
| aucune politique | *arrêt avant la 117 : aucune politique donnée, donc personne n'a été consulté* |
| deux politiques | *arrêt avant la 118 : le mulligan est fait, un tour demande le reste du moteur* |

**Omettre les options n'est pas « garder ».** C'est le [choix de la tâche 4](#t4-defaut) porté
jusqu'à la CLI, et le docblock de la commande le dit : `keep` est la façon d'écrire « on m'a
demandé et j'ai décliné ».

<a id="t5-snapshot"></a>
### Le snapshot rejouable, enfin vérifié

Le dernier point de la liste était le seul que rien ne testait — y compris avant cette étape.
`Boardgame::fromArray()` existait sans qu'aucun test ne prouve qu'un état sérialisé se restaure à
l'identique.

Il compte davantage depuis la 416.5 : un recyclage à deux cartes **consomme du hasard**, donc
`rngOperationCounts` doit survivre à l'aller-retour, faute de quoi une manche reprise retirerait
d'un flux déjà utilisé et redistribuerait un ordre déjà distribué. Le test l'assert nommément.
Cela referme aussi la moitié de ce que la [tâche 8](#t8) avait noté comme non prouvé.

---

<a id="t6"></a>
## 6. La mesure, sur son propre axe — **faite** (2026-08-06)

`riftbound:mulligan:measure` monte N manches et rapporte ce que chaque politique a fait.

<a id="t6-cout"></a>
### Le coût, mesuré — et la commande l'affiche à chaque passage

**~7 000 mises en place par seconde** sur le corpus réel (20 000 manches en 2,9 s), chacune étant
une mise en place *complète* : deux compositions, quatre mélanges, deux tirages de battlefield,
deux mulligans. La contrainte iso ne coûte donc rien à l'échelle qui nous intéresse, et le doute
qui justifiait de mesurer d'abord est levé.

La commande imprime son propre débit à chaque exécution, pour que le prochain `--runs` reste un
argument et non un chiffre inventé.

<a id="t6-critere"></a>
### Le critère : un seul prédicat, deux fournitures

`TurnOnePlayability` est extrait pour que la politique et la mesure posent **la même question** :

| Qui | Fourniture de runes | Ce que ça vaut |
|---|---|---|
| `UnplayableFirstTurnPolicy` | la **composition** du deck | un plafond — tout ce qu'on peut savoir à la 117 |
| la mesure | les runes **sur le dessus** du Rune Deck mélangé | réalisé au lieu de prédit |

Si la mesure avait noté un prédicat à elle, l'écart aurait été un écart entre deux définitions au
lieu d'un écart entre une prévision et une issue. Peler les runes est une projection, pas un
channel : rien ne bouge, aucune phase ne commence.

<a id="t6-onlheplay"></a>
### Ce que la première mesure a trouvé, et qui n'était pas le sujet

Avec `keep` — qui n'écarte **rien**, donc le mulligan n'explique aucune part de l'écart — les deux
sièges affichaient +0,1223 et +0,0549 contre la forme close, stables à 20 000 manches. Ce n'était
pas du bruit : **c'était la 485.7**, la rune supplémentaire du siège qui joue second, qu'un
`onThePlay: true` ne peut pas accorder aux deux.

<a id="t6-cote"></a>
### La conséquence : le côté **clefe** une mesure, il n'est pas moyenné dedans

Première version : un bloc par siège, chacun mélangeant ses manches sur le play et sur le draw.
C'était faux, et pas seulement au sens du résultat — `UnplayableFirstTurnPolicy` lit
`runesAtTurnOne` pour juger ce qui est injouable, donc **la position change la décision elle-même**.
Un même deck y fait face à deux problèmes différents.

La mesure rend donc **quatre** blocs, deux sièges × deux positions, chacun comparé à la forme close
calculée avec le **même** `onThePlay`. Les quatre écarts en `keep` tombent alors à −0,0018, +0,0026,
−0,0018 et +0,0009 : à entrées égales, le critère simulé et celui du KPI 11 sont bien le même — ce
qui valide la mesure, jamais le KPI.

Deux chiffres que la moyenne cachait, sur 40 000 manches :

| Deck | `keepable` play → draw | m moyen play → draw |
|---|---|---|
| Lux Proving Grounds | 0,6650 → 0,9137 (**+0,25**) | 1,967 → 1,762 |
| Zed Champion Deck | 0,8571 → 0,9751 | 1,833 → **1,444** |

Une seule rune vaut vingt-cinq points de jouabilité au tour 1 sur une des deux listes, et la même
liste mulligane franchement moins quand elle l'a.

**Corollaire sur la forme close, et il est mesurable désormais** : `Lux` sur le play est à la
limite de la 117.1 dans 96,9 % des manches, donc son résultat endogène (0,8209) rejoint presque
l'`after[2]` imposé (0,8180) — le KPI y est bon *parce que la politique n'a pas le choix*. `Zed`
sur le draw répartit m sur 10,8 / 33,9 / 55,2 %, et aucune des trois réponses du KPI n'y décrit ce
qui se passe. **La forme close est d'autant meilleure que la décision est contrainte.**

Tout cela est consigné dans [`limits.md`](limits.md#on-the-play-deux-decks). Rien n'est corrigé côté
KPI : `onThePlay` est une hypothèse d'appelant, et lui faire deviner le siège reviendrait à
modéliser un match là où il analyse une liste.

<a id="t6-fait"></a>
### Ce qui est livré

- [x] Le coût mesuré **avant** de fixer un `--runs` par défaut.
- [x] Un nombre par siège pour « que tient un joueur sous la politique P », et non trois.
- [x] La **distribution de m** — 0, 1, 2 — qu'aucun KPI ne donne puisque tous l'imposent.
- [x] La forme close en regard, pour l'écart et non pour être validée par lui.
- [x] Étiquetée : politique, nombre de manches, graine de départ.
- [x] Un résultat **par siège**, jamais une moyenne des deux.
- [x] Jamais écrite dans un champ de KPI.
- [x] Les tests sont **déterministes** et non statistiques : les decks de fixture sont construits
      pour que le critère ait une seule réponse (tout jouable, ou rien). Un test qui vérifie qu'un
      taux échantillonné tombe près d'une valeur calculée échoue un mardi sur dix.

---

<a id="t7"></a>
## 7. Les gardes — **faite** (2026-08-06)

- [x] La population reste à **39** après n'importe quel mulligan.
- [x] Les cartes écartées sont bien **au fond**, hors d'atteinte des pioches de la fenêtre.
- [x] Même graine, mêmes decks, mêmes politiques → état identique octet pour octet.
- [x] Un résultat simulé porte toujours le nom d'une politique — l'anonymat échoue.
- [x] La politique « garder » reproduit l'état que produisait l'arrêt à la 116.
- [x] Le hasard reste dérivé par opération nommée : un mulligan à deux cartes ne déplace que
      `recycle:mulligan:{siège}`.
- [x] **Une politique ne peut pas lire un ordre** — réécrit en balayage, voir ci-dessous.
- [x] **Aucun champ de KPI ne reçoit de valeur simulée** — n'existait pas, voir ci-dessous.

<a id="t7-balayage"></a>
### Deux gardes réécrits en **balayage**, pas en liste

Les six premiers existaient déjà, écrits en même temps que ce qu'ils protègent. Les deux derniers
manquaient, et tous deux gardent une propriété dont la violation rendrait la mesure **flatteuse**
plutôt que fausse — donc invisible.

`MulliganInformationRuleTest` découvre les politiques en balayant `Game/Decision/Mulligan/`, sur le
modèle de `RiftboundDrawablePopulationTest` : **une quatrième politique est couverte dès que son
fichier existe**. Une liste figée n'aurait couvert que les politiques dont quelqu'un se souvient,
ce qui n'est pas le mode de défaillance. Il vérifie la signature de `decide()`, les cinq propriétés
de la vue, l'absence de toute mention de `Boardgame`/`Player`/`Zone`/`CardInstance`/`composition`
dans le **code** de la politique — un `Boardgame` gardé en constructeur passerait la signature — et
l'aller-retour du nom par le catalogue.

`SimulatedValueStaysOffTheKpiAxisTest` garde une **direction de dépendance** plutôt qu'une valeur :
rien sous `Kpi/`, `Service/DeckAnalyse/`, `Query/Kpi/` ni `Core/Deck/` ne peut nommer
`Service\Simulation`. Un contrôle de valeur n'attraperait que la fuite à laquelle on a pensé ;
celui-ci ferme le chemin. 49 fichiers balayés, plus deux cas sur l'entité `DeckAnalyse` et sur
l'inertie de `MulliganMeasurement` (aucun attribut de mapping, `readonly`).

**Les deux sont vérifiés par mutation** : ajouter un `use` de la simulation dans `RiftboundDrawKpi`
fait rougir le second, et c'est le seul test qui bouge.

<a id="t7-declared"></a>
### Ce que le garde a trouvé du premier coup

`DeclaredMulliganPolicy` s'appelait **`declared`**, un nom que le catalogue ne savait pas relire —
donc une mesure stockée sous ce nom n'était comparable à rien, ce que la doctrine interdit
explicitement. Pire : deux instructions différentes, `0,2` et `1,3`, portaient le **même** nom
alors que ce sont deux stratégies distinctes.

La cause était une généralité inutile. La politique était clefée par siège
(`array<int, list<int>>`) alors que **tous** ses appelants la construisent pour un seul siège — le
setup clefe déjà les politiques par siège — et un test la construisait même pour les deux avant de
l'assigner à un seul, moitié de sa configuration morte. Sans le siège, le nom peut porter ce qui
fait la stratégie : `declared:0,2`, et `declared:none` pour une garde déclarée.

Le catalogue accepte les deux orthographes, et elles ne sont pas redondantes : `0,2` est ce qu'un
appelant tape, `declared:0,2` est ce qu'une mesure enregistre. C'est cette seconde forme qui rend
l'aller-retour possible.

---

<a id="t8"></a>
## 8. Le contrefactuel apparié, et le coût de ne pas savoir — **faite** (2026-08-06)

> Idée entrée le 2026-08-06, hors découpage d'origine : *« si je ne mulligan pas, est-ce que les
> cartes suivantes donnent un avantage ? Dans ce cas la règle du mulligan peut-elle être
> améliorée ? »*

**La réponse est mesurée, et elle est non — pas contre ce critère-là.**

<a id="t8-branches"></a>
### Onze branches, pas trois

Le cadrage disait « m=0, m=1, m=2 ». C'est faux : écarter une carte, c'est choisir **laquelle**, et
en écarter deux, **lesquelles**. Sur une main de quatre cela fait 1 + 4 + 6 = **onze** décisions
distinctes, et l'oracle est la meilleure des onze jugée après coup.

**Une mise en place par manche, onze restaurations.** L'état partagé est sérialisé une fois et
chaque branche repart de ce payload — ce qui rend la comparaison appariée, chaque branche lisant le
*même* deck. Cela rend aussi les branches presque gratuites à côté de la mise en place, et
**exerce `Boardgame::fromArray()` à chaque manche** : un snapshot non reprenable se verrait
immédiatement. Restaurer remet aussi les compteurs RNG, donc l'ordre aléatoire de la 416.5 est
identique pour toutes les branches qui recyclent deux cartes — impossible sans les flux par
opération nommée ([tâche 8-rng](#t8-rng)).

<a id="t8-rng"></a>
### Ce qui rend l'appariement exact, et qu'il ne faut pas « simplifier »

`Boardgame::randomizerFor()` dérive un flux par **opération nommée et par occurrence**
(`crc32("{graine}:{opération}:{occurrence}")`). Appliqué aux trois branches :

| Flux | m=0 | m=1 | m=2 |
|---|---|---|---|
| `shuffle:main_deck:{siège}` | tiré au setup, **avant** le mulligan | identique | identique |
| `recycle:mulligan:{siège}` (416.5) | jamais appelé | inutile (une carte) | appelé une fois |

Les trois partagent donc le **même deck mélangé**, et le tirage supplémentaire de m=2 ne décale
**rien** ailleurs.

**L'ancien mécanisme aurait rendu cette tâche impossible.** La 1.1 a remplacé `rngDrawCount` — un
compteur **unique** — par `rngOperationCounts`. Avec un compteur unique, m=2 consomme du hasard
que m=0 ne consomme pas, donc toute opération aléatoire suivante serait décalée différemment
selon la branche : les trois divergeraient par comptabilité RNG et non par la décision, et
l'écart mesuré serait un artefact pur.

C'est une propriété à protéger explicitement, parce qu'un retour au compteur unique casserait la
mesure **sans casser un seul test** — voir les [gardes](#t7).

### Deux façons de forker les branches

- **Rejouer le setup trois fois** à la même graine : le setup étant une fonction pure de
  (graine, decks), les trois montages sont identiques. Simple, mais **3N mises en place**, ce qui
  pèse directement sur le choix de N ([tâche 6](#t6)).
- **Monter une fois, snapshoter, restaurer trois fois.** Moins cher, et surtout cela **exerce
  `Boardgame::fromArray()` pour de vrai** : rien ne prouve aujourd'hui qu'un snapshot est
  réellement reprenable, alors que c'est la seule chose pour laquelle un snapshot existe.

La mesure de coût tranche entre les deux ; elle n'est pas à deviner.

**Et la graine se stocke avec le résultat.** C'est elle qui rend une mesure ré-explorable : un
écart surprenant se rouvre sur la manche exacte qui l'a produit, au lieu de se re-échantillonner
en espérant le revoir.

### Le piège : l'oracle n'est pas une politique

Choisir m **en regardant ce qui vient ensuite** ne produit pas une stratégie mais un tricheur.
Son chiffre est un **plafond**, que personne ne peut jouer — et il doit porter ce nom partout,
sur son propre axe, jamais présenté comme atteignable.

Ce plafond est pourtant exactement la question posée, quantifiée :

```
oracle (le meilleur m, futur connu)  −  politique (le meilleur m, visible seul)
                              = le coût de ne pas savoir
```

Écart faible → la politique du KPI 11 est déjà quasi optimale, il n'y a rien à améliorer.
Écart large → il y a de la place, et on sait combien. C'est la seule forme sous laquelle
« améliorer la règle du mulligan » soit une mesure et non une opinion.

Il n'a de sens que si la [règle d'information](#t2-vue) est **structurellement** tenue : oracle
et politique lisant la même chose, l'écart vaudrait zéro par construction et on croirait la
politique parfaite.

<a id="t8-resultat"></a>
### Ce que ça donne sur le corpus

Coût de ne pas savoir au tour 1, sur 600 manches :

| Politique | Lux, play | Lux, draw | Zed, play | Zed, draw |
|---|---|---|---|---|
| `keep` | **+0,1404** | +0,0390 | +0,0487 | +0,0103 |
| `unplayable_first_turn` | **0,0000** | 0,0000 | 0,0000 | 0,0000 |

La première ligne prouve que la mesure mesure : garder aveuglément coûte quatorze points de
jouabilité au tour 1 sur une des listes. La seconde est le résultat de l'étape — **la politique du
KPI 11 est optimale a posteriori sur 100 % des mains**, alors qu'elle choisit sans voir le futur
quand l'oracle le voit.

Ce n'est pas une tautologie : la politique juge sur le **plafond de fourniture** de son deck, le
critère sur les runes **réellement** au-dessus. Les deux tombent d'accord parce que le critère est
monotone dans « écarter l'injouable et voir plus de cartes » — ce que la politique fait déjà au
maximum que la 117.1 autorise.

<a id="t8-critere"></a>
### Et ce que le zéro dit vraiment : le critère est saturé

Dès le **tour 2**, les quatre blocs sont à 1,0000 ou presque, et le coût tombe à +0,0103 puis à
zéro. Un critère qu'une main sur cent manque ne peut pas départager deux stratégies.

Le coût des cartes envoyées au fond — celui que la forme close ne facture **jamais** — est donc
mesuré et vaut **environ un point au tour 2, zéro ensuite**. Réel, et petit.

**La marge n'est pas dans la politique, elle est dans le critère.** C'est l'argument le plus fort
qu'on ait pour l'[étape 10](roadmap.md#etape-10) : « tenir au moins une carte jouable au tour 1 »
est une question à laquelle presque toutes les mains répondent oui, alors que « tenir les pièces du
plan de *ce* deck » ne l'est pas.

<a id="t8-oracle"></a>
### L'oracle porte son nom partout

Il choisit en regardant ce que le deck contient ensuite, ce qu'aucun joueur ne peut faire. Son
chiffre est un **plafond**, et la commande l'écrit en avertissement à chaque exécution : le lire
comme une cible serait la pire sorte d'erreur, celle qui a l'air atteignable.

`policy was optimal` est la seule chose qu'un plafond peut honnêtement dire d'une stratégie — la
part des mains où le choix pris valait le meilleur disponible.

<a id="t8-garde"></a>
### Le garde du zéro

Une machine qui répond toujours zéro et une machine qui répond correctement zéro se ressemblent
vues de l'extérieur. Un cas de test est donc **construit pour que l'écart soit réel** — six cartes
jouables sur trente-neuf, politique `keep` — et vérifie qu'il l'est. Deux autres vérifient les deux
zéros légitimes : un deck que rien n'améliore, et un deck que rien ne sauve.

Le test a aussi attrapé un vrai défaut de typage : en PHP `20/20` rend un **int**, donc un tableau
promis en `float` recevait des entiers.

<a id="t8-trancher"></a>
### « Avantage » se mesure sur quoi — **tranché : la projection** (2026-08-06)

Deux lectures, qui ne répondent pas à la même question.

- **Au strict — la main à la frontière de la 117.** Comparer trois mains de 4 : garder ; garder 3
  + la suivante ; garder 2 + les deux suivantes. « Les cartes suivantes » y sont déjà, puisque
  c'est la repioche du mulligan. Aucune règle nouvelle, aucun risque.
- **En projection — peler les T cartes du dessus, sans jouer.** C'est ce que `cardsSeen` signifie
  déjà dans la couche statique, et ce n'est pas un tour : ni phase, ni priorité, ni channel. Mais
  ça effleure l'[interdit 2](roadmap.md#etape-6-interdits), donc ça se décide explicitement.

**Retenue : la projection.** Bornée à la fenêtre d'analyse existante (T1–T6), nommée
« projection » et jamais « partie ». L'interdit 2 est **précisé plutôt qu'assoupli** : peler le
dessus d'un deck mélangé n'est ni une phase, ni une priorité, ni un channel, ni une décision — mais
la ligne est écrite dans l'interdit lui-même, pour que personne ne la franchisse en croyant l'avoir
déjà franchie.
