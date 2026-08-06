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
| La politique est du **niveau jeu** | elle voit une main de `CardInstance`, pas une composition |
| `CardInstance` ne porte **qu'un `cardId`** | ni coût, ni domaine, ni texte — voir `CardInstance:27-36` |
| Donc la politique **demande** la donnée carte | un service de résolution, exactement comme le ferait un composant du moteur |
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
| [2](#t2) | La politique de mulligan comme objet nommé | à faire |
| [3](#t3) | Le Recycle, et son ordre aléatoire (416.1 + 416.5) | à faire |
| [4](#t4) | Déplacer la borne : 116 → 117 | à faire |
| [5](#t5) | La commande, et le message qui annonce l'arrêt | à faire |
| [6](#t6) | La mesure, sur son propre axe | à faire |
| [7](#t7) | Les gardes | à faire |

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
## 2. La politique de mulligan comme objet nommé — à faire

Une politique est une fonction **pure et déterministe** : *(main, contexte)* → indices écartés,
avec 0 ≤ nombre ≤ 2 (117.1). Elle porte un **nom**, et ce nom voyage avec le résultat — une valeur
simulée dont on ne peut pas nommer la stratégie n'est comparable à rien.

Elle est du **niveau jeu** ([contrainte iso](#iso)) : sa main est une liste de `CardInstance`,
celle que `Player::$hand` porte réellement, et pas une composition de deck.

- [ ] Le contrat, et où il vit. La contrainte iso le tranche à moitié : la politique consomme des
      objets de `Game/`, donc son interface y appartient. Reste à décider où vivent les
      *implémentations*, qui ont besoin de données de carte que `Game/` ne connaît pas.
- [ ] **Le service de résolution `cardId` → carte.** `CardInstance` ne porte qu'un identifiant
      (`CardInstance:27-36`) : toute politique plus fine que « garder » doit demander le coût et
      le domaine à quelqu'un. C'est la première dépendance que le moteur réclame, et elle sortira
      de cette étape même si le mulligan n'en avait pas besoin.
- [ ] **Politique « KPI 11 »** — écarter ce qui n'est pas jouable au tour 1, précisément celle que
      le [KPI 11](kpi-resources.md#kpi-11) suppose, pour que l'écart mesuré porte sur *elle*.
- [ ] **Politique « entrée déclarée »** — la liste d'indices vient de l'appelant, comme
      `extraDrawsByTurn`. C'est la configuration IA vs Humain : une entrée, jamais une invite
      interactive, sans quoi la simulation ne rejoue pas à l'identique.
- [ ] **Politique « garder »** — écarter zéro. Le témoin, et le seul comportement qui reproduit
      l'état actuel.

**La subtilité à trancher, et elle est réelle :** « jouable au tour 1 » dépend des runes
channelées, or **au moment de la 117 aucune rune ne l'est** — le channel appartient à un tour, et
le tour commence à la 118. La politique KPI 11 fait donc une **prédiction**, pas une observation.
Deux issues possibles, à décider avant d'écrire :

- la politique lit le rune deck comme le KPI 11 le fait (espérance sur les splits) — cohérent avec
  ce qu'on veut mesurer, mais elle voit alors une information qu'un joueur n'a pas ;
- la politique ne lit que la main et le coût imprimé — plus honnête vis-à-vis de l'information
  disponible, mais elle ne mesure plus tout à fait l'hypothèse du KPI 11.

Ce choix **est** le résultat de l'étape autant que le chiffre qui en sortira. Il doit être écrit,
pas subi.

---

<a id="t3"></a>
## 3. Le Recycle, et son ordre aléatoire — à faire

- [ ] Vérifier ce que `Zone` sait faire : `Zone::add` empile en **fin** de liste, et
      `RiftboundGameSetup::drawOpeningHand` pioche depuis la fin (« from the top »). Le fond du
      deck est donc le **début** du tableau, et il n'est pas certain qu'une méthode l'atteigne.
- [ ] 416.1 — les cartes écartées vont au fond du **Main Deck** (416.1.a), du deck de leur propre
      propriétaire (416.1.c).
- [ ] **416.5** — deux cartes ou plus recyclées simultanément y sont placées **dans un ordre
      aléatoire**. Un flux nommé de plus (`recycle:mulligan:{siège}`), pour la raison habituelle :
      un hasard non nommé ne se rejoue pas.
- [ ] 117.2 — le joueur pioche autant qu'il a écarté, **avant** le recycle (117.3 dit « Finally »).
      L'ordre des trois sous-règles compte : écarter, piocher, recycler. Piocher après avoir
      recyclé rendrait une carte écartée immédiatement repiochable si le deck était court.

---

<a id="t4"></a>
## 4. Déplacer la borne : 116 → 117 — à faire

- [ ] `RiftboundGameSetup::setUp()` accepte une politique par joueur.
- [ ] Le mulligan s'exécute **dans l'ordre du tour** (117), à partir de `firstPlayerIndex`.
- [ ] Réécrire le docblock l. 24-29, qui annonce toujours l'arrêt avant la 117.
- [ ] `RiftboundSetupResult` porte le compte-rendu : par joueur, le nom de la politique, le nombre
      de cartes écartées, lesquelles. Sans cela le résultat n'est pas comparable.
- [ ] `SessionStatus::Setup` reste l'état final : la 118 est toujours dehors.

---

<a id="t5"></a>
## 5. La commande, et le message qui annonce l'arrêt — à faire

- [ ] `riftbound:game:init` reçoit le choix de la politique (une option par joueur).
- [ ] Le message *« Stopped before rule 117 (Mulligan): a player decision, with no decision layer
      to make it »* devient un arrêt avant la **118**, et dit quelle politique a décidé.
- [ ] Le snapshot 0 reste rejouable à l'identique depuis la graine seule.

---

<a id="t6"></a>
## 6. La mesure, sur son propre axe — à faire

C'est le livrable de l'étape, et la tâche 0 en a changé l'objet : ce n'est plus « valider
`afterMulligan` », c'est **produire la quantité que la forme close ne produit pas**.

- [ ] **Mesurer le coût d'une mise en place avant de choisir N.** La [contrainte iso](#iso) fait
      de chaque manche une mise en place complète — build de composition, deux mélanges, tirage de
      battlefield. N se déduit de ce coût et de l'intervalle de confiance voulu ; le choisir
      d'abord reviendrait à inventer un chiffre, ce que cette étape reproche au reste.
- [ ] Sur N graines, la politique décidant m elle-même : que tient un joueur à l'issue de la 117 ?
      **Un** nombre, plus trois.
- [ ] La distribution de m — 0, 1, 2 — qu'aucun KPI ne donne, puisqu'il les impose.
- [ ] En regard, la forme close, **pour montrer l'écart et non pour être validée par lui**.
- [ ] Étiquetée, avec sa politique et son nombre de tirages. Jamais écrite dans un champ de KPI
      ([interdit 5](roadmap.md#etape-6-interdits)) — elle vit sur son propre axe, comme `maxUses`.

---

<a id="t7"></a>
## 7. Les gardes — à faire

- [ ] La population reste à **39** après n'importe quel mulligan — les cartes écartées sont au
      fond, pas retirées.
- [ ] Les cartes écartées sont bien **au fond**, et hors d'atteinte des pioches de la fenêtre.
- [ ] Même graine, mêmes decks, mêmes politiques → état **identique octet pour octet**, mulligan
      compris.
- [ ] Un résultat simulé porte toujours le nom d'une politique — l'anonymat échoue.
- [ ] Aucun champ de KPI ne reçoit de valeur simulée.
- [ ] La politique « garder » (0 écart) reproduit exactement l'état que produisait l'arrêt à la
      116 : la non-régression de tout ce qui existait avant.