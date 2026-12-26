# Les values d'un deck — la couche générique

> État : **la théorie et le contrat sont écrits ; ce que chaque jeu en a codé est dit dans [son dossier](#jeux).** Né le 2026-12-26 avec la fiche
> [cyberpunk E16/0.1](tasks/cyberpunk/E16-values/0.1-les-documents-des-values.md), sur
> l'[ADR 0908](adr/0908-la-value-se-decompose-en-ressources-un-document-du-core-et-un-dossier-par-jeu.md) et
> l'[ADR 0909](adr/0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md).
>
> Ce document vaut pour **tout jeu**. Il ne nomme aucune ressource d'un jeu et ne cite aucune règle : tout cela vit
> dans le dossier `values/` de chaque jeu ([la table](#jeux)).

<a id="idee"></a>
## 1. L'idée

Un joueur dit d'une carte qu'elle « fait de la value ». Il veut dire qu'elle rapporte plus qu'elle ne coûte. Mais
rapporte *quoi* ? Des cartes en main, de quoi payer, une menace en jeu, un pas vers la victoire : ce sont des choses
différentes, et on ne les additionne pas telles quelles.

- **« Value » est un mot de coach.** Le moteur d'un jeu ne le connaît pas : il sait seulement ce que chaque joueur
  possède, et ce qui a bougé.
- **Il y a donc plusieurs values**, chacune avec un nom et une définition écrite.
- **Une value se mesure en jouant** : on joue beaucoup de parties (une *campagne*), on relève chaque value à chaque
  tour, et on fait la moyenne.
- **On lit une courbe, tour par tour**, d'abord toutes values réunies, puis value par value pour comprendre.

<a id="vocabulaire"></a>
## 2. Le vocabulaire

| Mot | Ce qu'il veut dire |
|---|---|
| **ressource** | tout ce qu'un joueur possède et échange pendant une partie |
| **ressource de paiement** | la ressource qu'on dépense pour jouer ses cartes |
| **piste de victoire** | la ressource qui décide de la partie : la remplir fait gagner, ou la perdre fait perdre |
| **value** | une mesure nommée (`value_…`) prise sur une ressource, un tour donné |
| **référence** | ce à quoi on compare une value ; elle vaut 100 % |
| **ligne de base des règles** | ce que le jeu donne à un joueur sans l'effet d'aucune carte, tour par tour |
| **conversion** | un échange d'une ressource contre une autre |
| **défaut** | ce que la règle dit quand aucune carte ne dit autre chose |
| **domaine adverse** | la famille du deck d'en face, telle que le jeu la nomme |
| **position** | jouer premier ou jouer second |

<a id="principes"></a>
## 3. Quatre principes

1. **Une ressource a une nature propre à chaque jeu.** Deux jeux peuvent avoir chacun une piste de victoire et la
   faire vivre autrement : dans l'un, y reculer ne rend rien ; dans l'autre, y reculer donne une carte. On ne recopie
   donc jamais la définition d'un jeu dans un autre.
2. **La règle pose un défaut, et les cartes le modulent.** Si la règle dit X, il y a sûrement une carte qui dit
   « avec moi, X devient Y ». Une règle se déclare comme un défaut, jamais comme une constante, et rien ne se déduit
   d'une ressource à l'autre : on relève ce qui s'est passé dans la partie.
3. **L'analyse doit se refaire seule.** Le règlement change tous les trois mois environ, et des cartes s'ajoutent.
   Ce qui est recopié à la main vieillit ; ce qui est dérivé se régénère.
4. **Une règle ne garde pas forcément son numéro.** Une règle est identifiée par **son texte**. Son numéro est une
   adresse, valable pour une révision du règlement. On cite donc le numéro *et* la révision lue.

<a id="declaration"></a>
## 4. Ce qu'une value déclare

| Champ | La question à laquelle il répond |
|---|---|
| **nom** | `value_…`, propre au jeu |
| **ressource** | sur quoi elle porte |
| **mesure** | ce qu'on compte exactement. Une value se relève **à la fin du tour**, jamais au début |
| **unité** | en quoi la valeur brute s'exprime |
| **référence** | ce qui vaut 100 %, avec ses règles et ses hypothèses |
| **portée** | à quels tours et à quelles positions elle se lit |
| **ce qu'elle ne dit pas** | l'erreur de lecture la plus probable |

**Une value sans son dernier champ n'est pas finie.**

<a id="references"></a>
## 5. Les références

Un nombre seul ne dit rien : « 7 au tour 4 », est-ce bien ? Il faut une référence, et il y a deux comparaisons.

<a id="ligne-de-base"></a>
### La ligne de base des règles, ou la moyenne du pool

- **Quand la règle donne quelque chose toute seule**, c'est la référence. Elle se calcule, sans jouer.
- **Quand elle ne donne rien toute seule**, la référence est la **moyenne du pool de decks du scénario**, celle du
  deck qu'on situe comprise : chacun reçoit sa note, puis se place face à la moyenne. Un scénario fait jouer un deck contre
  X decks, ou X decks contre X decks. Elle demande d'avoir joué ses campagnes ; avant, la value a une valeur brute et pas de pourcentage.
- **Une piste de victoire porte sa propre échelle**, que la règle donne : ce qu'il faut atteindre pour gagner. Cette
  échelle se lit dans le détail. **Dans la value agrégée, la piste entre contre le rythme que la règle lui donne**, comme
  toute autre ressource : mesurée contre son échelle de victoire, elle monterait à chaque tour pour tous les decks.

```text
value en % = valeur relevée à ce tour ÷ référence à ce tour × 100
```

*Exemple, nombres inventés.* Au tour 4, la règle donne 8 d'une ressource et le deck en a 10 : la value vaut 125 %.

**Une référence qui vaut zéro s'affiche 0 %**, et ce 0 % entre dans la moyenne agrégée comme les autres values. La ligne de base dépend de la position : celui qui joue premier et celui
qui joue second ne reçoivent pas toujours la même chose.

<a id="adversaire"></a>
### Le deck adverse

L'adversaire donne une **seconde courbe**, posée à côté de la première. Elle est calculée de la même façon, contre **la
même référence**. **On ne divise jamais la value d'un joueur par celle de son adversaire** : le même jeu du deck
donnerait un autre chiffre à chaque adversaire, et deux matchups ne se compareraient plus.

La première courbe dit ce que le deck fait. L'écart entre les deux dit comment se passe ce matchup.

<a id="niveaux"></a>
## 6. Ce qui se publie

Une value se publie à trois niveaux :

| Niveau | Ce qu'il dit |
|---|---|
| la moyenne de **tous les matchs** joués | le deck en général |
| la moyenne par **domaine adverse** | le deck contre une famille de decks |
| la découpe par **position** | le deck quand il commence, et quand il ne commence pas |

**Les values des deux joueurs se relèvent à la fin de chaque tour de la partie.** La courbe d'un joueur se trace sur les
points pris à la fin de son propre tour ; ceux pris à la fin du tour adverse montrent, dans le détail, ce que l'adversaire
a défait.

**Chaque point de courbe porte trois nombres à côté de sa valeur** :

- **son nombre de parties**. Les derniers tours ne sont atteints que par les parties longues : leurs points reposent
  sur peu de parties, et sur des parties d'un genre particulier ;
- **l'écart entre les parties**, c'est-à-dire de combien elles s'éloignent de la moyenne. Il dit si le deck est
  régulier, et ne change presque pas quand on joue plus de parties ;
- **la marge d'erreur sur la moyenne**. Elle rétrécit quand on joue plus de parties : c'est elle qui dit si la campagne
  est assez longue, et si une forme sort du bruit.

<a id="agregee"></a>
## 7. La value agrégée, et le comportement du deck

La value agrégée réunit toutes les autres en un seul nombre par tour : la **moyenne des pourcentages, à poids égal**.

```text
value agrégée au tour t = (value_1 en % + value_2 en % + … + value_n en %) ÷ n
```

- **Pourquoi des pourcentages** : on n'additionne pas des cartes et des points. La ressource qui compte par dizaines
  écraserait celle qui compte par unités.
- **Pourquoi à poids égal** : parce qu'aucun choix n'a été fait. Dire qu'une value compte double serait une opinion,
  tant qu'une mesure ne le montre pas.

**C'est la forme de la courbe qui parle** :

| Forme | Comportement |
|---|---|
| forte au départ, puis elle ralentit | **Aggro** |
| faible au départ, puis elle monte | **Late** |
| elle se maintient | **Contrôle** |
| la forme ne sort pas de la dispersion | **Midrange** |

**« Midrange » couvre deux cas** : un deck réellement au milieu, ou une campagne trop courte. Le nombre de parties et la
dispersion les séparent. La règle qui dit quand une forme « sort de la dispersion » ne se choisit pas d'avance : elle se
décidera sur la dispersion publiée des listes de référence.

**Une moyenne cache.** Une value très forte peut en couvrir une très faible. La courbe agrégée se publie donc toujours
avec les courbes nommées : elle est l'entrée, elles sont l'explication.

<a id="foi"></a>
### La courbe fait foi, la liste doit la confirmer

L'analyse d'une liste, sans jouer, laisse aussi attendre un comportement. La courbe vient de parties jouées : **c'est
elle la référence.** Si les deux ne s'accordent pas, il y a une **erreur à corriger**, et deux causes possibles :

1. la campagne est trop courte, ou manque d'échantillon ;
2. l'analyse de la liste est fausse.

Le désaccord se publie le temps de trouver laquelle.

<a id="combo"></a>
## 8. Pas de value pour un coup seul ; un combo a les siennes

**Un coup seul ne reçoit aucune value.** Hors de son contexte, le nombre n'a pas de sens ; ce que le coup apporte se voit
dans la moyenne. Aucune note de coup n'entre dans l'état d'une partie ni dans une synthèse.

**Un combo, lui, a ses values.** Il porte :

| Ce qu'on relève | Exemple de question |
|---|---|
| **ce qu'il consomme**, ressource par ressource | combien de cartes, combien de paiement ? |
| **ce qu'il apporte**, ressource par ressource | qu'est-ce qui reste, et pour combien de tours ? |
| **ce qui dépend du contexte**, avec sa condition | qu'est-ce qui n'arrive que si… ? |
| **le tour moyen où il se déclenche** | est-ce un combo de début ou de fin de partie ? |

Trois règles de lecture :

- **Le bilan reste une liste**, pas un nombre. « Moins une carte, plus deux de paiement » est un bilan complet.
- **Pour comparer deux ressources, on prend un taux que la règle fournit.** Si la règle permet d'échanger une carte
  contre une unité de paiement, ce taux existe et se cite. Quand la règle n'en fournit pas, on ne l'invente pas.
- **Une ressource qui se renouvelle se compte dans le temps.** Ce qu'on gagne une fois et ce qu'on gagne à chaque tour
  suivant sont deux lignes différentes du bilan. La ligne « par tour » reste telle quelle, **sans total** : son total
  jusqu'à la fin moyenne des parties se calcule à côté, quand une campagne existe, et il dépend du matchup.

Le bilan d'une carte seule peut s'écrire pour comprendre son texte. C'est un relevé, pas une value.

<a id="contrat"></a>
## 9. Le contrat d'un jeu

Un jeu qui veut des values fournit un dossier `src/Plugin/{Jeu}/document/values/`. Trois parts, qui ne vieillissent pas
de la même façon :

| Part | Qui l'écrit | Ce qu'elle contient |
|---|---|---|
| **déclarée** | à la main, petite | les ressources, les défauts avec leurs règles, les values nommées |
| **dérivée** | une commande | les cartes qui modulent chaque défaut, et les conversions de chaque carte |
| **vérifiée** | une garde | que les règles citées disent toujours la même chose, et que la part dérivée est à jour |

- **Les conversions d'une carte vivent dans un artefact dérivé, à côté du CardAst.** Le CardAst (le texte d'une carte
  compilé en données) dit ce qu'une carte *fait* ; l'artefact dit ce qu'elle *échange*. Le schéma du CardAst ne bouge
  pas.
- **La marque d'une carte ne dit pas quelle règle elle module** : une table écrite à la main le dit, une fois par marque et
  jamais par carte. Une carte qu'aucune ligne ne range est publiée comme telle.
- **Une règle citée porte** son numéro, la révision où elle a été lue et l'empreinte de son texte. La garde
  distingue alors deux cas : le même texte sous un autre numéro (on corrige l'adresse) et un autre texte sous le même
  numéro (on relit la déclaration).
- **Un défaut qu'aucune carte ne module se déclare quand même**, et le dit : la prochaine extension peut changer cela.
- **Ce que le règlement ne tranche pas se marque « à trancher »**, avec la question précise.
- **Un jeu ne reprend rien du dossier d'un autre**
  ([ADR 0064](adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

La dérivation des cartes, la garde des règles, le relevé des values en partie et leur lecture en courbes existent pour un
jeu, le premier de [la table](#jeux).

<a id="limites"></a>
## 10. Ce que les values ne disent pas

- **Elles décrivent un deck joué par quelqu'un.** Un joueur automatique qui joue mal une ressource lui donne une value
  basse. Une courbe se publie avec le nom du comportement qui l'a jouée.
- **Une value haute n'est pas une victoire.** Le lien entre les deux se mesure, il ne se suppose pas.
- **Les parties finies sortent de la moyenne.** Un deck qui gagne vite n'a, aux tours suivants, que ses parties les moins
  bonnes. Une courbe qui baisse peut venir de là.

<a id="a-trancher"></a>
## 11. Tranché, pour tout jeu

Trois questions étaient ouvertes à l'écriture de ce document. Raulnet les a tranchées le 2026-12-26
([ADR 0910](adr/0910-les-values-de-cyberpunk-se-relevent-a-la-fin-du-tour-quatre-entrent-dans-la-courbe-agregee.md)) ; le
texte ci-dessus les porte.

| | La question | La réponse |
|---|---|---|
| **V1** | Un 0 % dû à une référence nulle compte-t-il dans la moyenne ? | Oui ([les références](#ligne-de-base)) |
| **V2** | Quelle dispersion publier ? | Les deux : l'écart entre les parties et la marge d'erreur ([ce qui se publie](#niveaux)) |
| **V3** | Une piste de victoire entre-t-elle telle quelle dans la moyenne ? | Non : contre le rythme de la règle ; son échelle de victoire reste au détail ([les références](#ligne-de-base)) |

<a id="jeux"></a>
## 12. Les jeux

| Jeu | Son dossier de values |
|---|---|
| Cyberpunk TCG | [`src/Plugin/CyberpunkTCG/document/values/`](../src/Plugin/CyberpunkTCG/document/values/README.md) — première déclaration, à corriger ; règles citées gardées, [cartes dérivées](../src/Plugin/CyberpunkTCG/document/values/cards.md), relevés rendus par une campagne, courbes lues avec leur marge, [étude](../src/Plugin/CyberpunkTCG/document/study/values/README.md) de neuf listes |
| One Piece Card Game | pas encore |
| Riftbound | pas encore |
| Magic | pas encore |
