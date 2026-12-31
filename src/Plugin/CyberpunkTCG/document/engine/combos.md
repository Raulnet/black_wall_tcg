# Les chaînes d'une campagne — le contrat de la partie `combos`

<a id="combos"></a>

Une chaîne est une **suite de cartes qui ont réellement agi l'une sur l'autre**, jouées dans une fenêtre de quatre tours : *River Ward*, puis *Zetatech Faceplate* posée sur lui, le même tour ou un, deux ou trois tours
plus tard. Que deux cartes **puissent** se servir ne suffit plus ([ADR 0936](../../../../../docs/adr/0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md)). Elle appartient à ses cartes, pas à un deck : **tout deck qui les a y a accès**
([ADR 0915](../../../../../docs/adr/0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md)).
Une [campagne](campaign.md) garde celles qui creusent le plus de [value](#value), sans qu'aucun seuil n'en fasse une
([ADR 0918](../../../../../docs/adr/0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md) ; avant lui,
[0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md),
[0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) points 9, 11 et 12,
[0916](../../../../../docs/adr/0916-l-ecart-entre-deux-cartes-ne-change-pas-une-combo.md) et
[0917](../../../../../docs/adr/0917-les-cinq-lectures-du-contrat-des-combos-sont-validees.md)). Ce document dit ce qui se compte, avec [un exemple entier](#exemple).

**Le moteur les compte depuis [E17/2.8](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#livree)**, au [format `3.0`](#demander) : il relève chaque lien au pas de la partie où il a lieu ([comment](#a-ecrire)). [Les lectures du contrat](../../../../../docs/tasks/cyberpunk/E17-playbook/1.4-le-contrat-d-une-chaine.md#lectures) sont validées
par l'[ADR 0938](../../../../../docs/adr/0938-les-quinze-lectures-du-contrat-d-une-chaine-sont-validees.md). Ce que comptaient les formats d'avant est [plus bas](#graphe).

La value est chiffrée depuis l'[ADR 0919](../../../../../docs/adr/0919-la-value-d-une-combo-se-compte-en-points-d-avance-l-adversaire-releve-apres-sa-reponse.md) : 5 points par €$, par carte et par Gig d'avance, 1 par Power, l'adversaire relevé après sa réponse.
Une campagne compte cette partie quand [sa configuration la demande](#demander) ; [comment](#a-ecrire). Elle se lit [par l'API](campaign.md#api-combos), une signature et une position à la fois, et sur la page de la campagne.

- **Le schéma** : [`CampaignSynthesis.schema.json`](../../Resources/Schema/CampaignSynthesis.schema.json), ses définitions `Chains` (`3.0`, `starts` en `3.1`, [les huit sommes](#gains) en `3.8`) et `Graph` (`2.0`).
- **Les exemples** : [`chains-example.json`](chains-example.json), les faits de trois vraies parties et leurs chaînes ; [`combos-example.json`](combos-example.json), les combos que le moteur comptait au format `2.0` dans deux d'entre elles ;
  [`chain-starts-example.json`](chain-starts-example.json), [ce que sont devenus les débuts de ces chaînes](#exemple-debuts) ; [`rival-plays-example.json`](rival-plays-example.json), [ce que l'adversaire a joué pendant ce temps](#exemple-contre) ; [`starts-example.json`](starts-example.json), [ce que l'étaient ceux de ces combos](#exemple-issues) ; [`gains-example.json`](gains-example.json), [ce que sept chaînes rapportent](#exemple-gains).

<a id="mots"></a>
**Ce qu'une carte prend ou interdit à l'adversaire est un counter**, une autre catégorie de play, qu'une chaîne peut porter aussi : [son contrat](counters.md) est à part, et ne change rien à celui-ci.

**Un mot par chose** :

| Mot | Ce qu'il dit |
|---|---|
| **chaîne** | la suite de 2 à 4 cartes liées par des faits : c'est ce qui se compte |
| **maillon** | une de ses cartes, à la place où elle a été jouée |
| **lien** | un fait de la partie par lequel une de ses cartes a agi sur une autre |
| **racine** | sa première carte |
| **arbre** | toutes les chaînes d'une même racine ; chacune en est une **branche** |
| **combo** | ce que comptent les formats `1.3` et `2.0`. Le mot reste dans des noms écrits, la clef `combos` et le réglage `combos.limit`, et ne désigne plus rien d'autre |

<a id="inchange"></a>
**Ce qui ne bouge pas** : [la value](#value) et ses points, [le classement et la coupe](#limite), [la fenêtre de quatre tours](#ecart), [la fois retenue](#depart), [l'index](#index) et ce qui
[s'additionne](#additionner) ; et ce que veulent dire un DRIFT, une chaîne qui change en route, subi ou choisi, et un BREAK, plus aucun chemin valide. **Ce qui change** : le lien, l'identité, et les suites hors du graphe, qui disparaissent.

<a id="suite"></a>
<a id="chaine"></a>
## Ce qu'est une chaîne

**Une chaîne est une liste de 2, 3 ou 4 cartes, dans l'ordre où elles ont été jouées, la dernière au plus trois tours après la première, où chaque carte après la première a [un lien réel](#lien) avec au moins une carte d'avant.**

<a id="identite"></a>
**Son identité est ses cartes, dans l'ordre, et tout ce qui les lie.** Ni deck, ni siège, ni tours, ni ce qui a été joué à côté. Les mêmes cartes liées autrement sont une autre chaîne. Dans la partie de rang 3 de [l'exemple](#exemple),
*River Ward* est appelé, puis activé, et son activation joue *Zetatech* sur lui-même :

| Chaîne | Lien | Ce qu'elle dit |
|---|---|---|
| `River Ward → Zetatech` | *Zetatech* **posée sur** *River Ward* | l'appeler, puis l'équiper |
| `River Ward → Zetatech` | *Zetatech* **jouée par** *River Ward* | l'activer pour la jouer gratuitement, sur n'importe quel porteur |

**Le porteur d'un Gear s'y lit donc** : c'est la carte où mène le lien « posée sur elle ». Quand il n'est pas dans la chaîne, elle ne le nomme pas.

| Joué | Chaîne | Pourquoi |
|---|---|---|
| *River Ward* appelé au tour 1, *Zetatech* équipée à lui au tour 4 | `River Ward → Zetatech` | posée sur lui |
| *6th Street Recruits*, puis *Royce* | aucune | `gig:street_cred` les lie sur le papier ; dans la partie, aucune n'a touché l'autre |
| *Royce* au tour 3, vaincu par *Live with the Aftermath* au tour 5 | `Royce → Live with the Aftermath` | ciblé par lui, alors que [le papier](#papier) ne les lie pas |
| *River Ward*, *Mantis Blades*, puis *Zetatech*, posées toutes deux sur lui | `River Ward → Mantis Blades → Zetatech` | *Zetatech* n'a rien fait à *Mantis Blades*, mais elle est posée sur la racine : une carte d'avant suffit |
| *Zetatech*, puis une seconde *Zetatech* | aucune | rien ne les fait agir l'une sur l'autre |

<a id="ordre"></a>
- **L'ordre est celui du jeu**, d'un tour à l'autre comme dans un même tour. Le moteur le connaît en jouant : une carte prend sa place quand son siège la joue, l'appelle ou
  l'active ; une carte qu'un effet fait jouer vient après celle dont l'effet la joue ; ce qu'il joue [pendant le tour adverse](#tour) vient avant ce qu'il joue à son tour suivant. La partie [`actions`](synthesis.md#actions) de la synthèse, elle, ne garde aucun ordre dans le tour.
- **Une carte compte autant de fois qu'elle a été jouée**, et chaque fois est un maillon à elle. La jouer ou l'activer de nouveau n'allonge une chaîne que si cette fois-là a agi : `River Ward → River Ward` n'en est plus une.
- **Une chaîne en contient d'autres** : toute partie de ses cartes, prise dans l'ordre et qui est elle-même une chaîne, est comptée aussi, avec les seuls liens de ses cartes à elle.
- **2 à 4 cartes et quatre tours restent**. Le lien borne déjà la suite : l'exemple passe de 703 combos à 17 chaînes. Mais une racine qui sert longtemps, *River Ward* ou *Jackie Welles*, en ferait une par sous-ensemble
  de ce qu'elle a porté ou entendu.

<a id="lien"></a>
## Le lien réel

**Un lien est un fait de la partie qui nomme deux cartes jouées par le même siège : l'une a agi, l'autre a reçu.** Un seul fait, deux cartes, jamais une déduction. La liste des formes est fermée ; `form` est leur nom dans la synthèse.

| Forme | `form` | De → vers | Ce que le moteur en voit |
|---|---|---|---|
| **posée sur elle** | `equipped` | le Gear → son porteur | le porteur choisi en jouant le Gear, ou `holder` quand un effet le joue |
| **jouée par son effet** | `played` | la source de l'effet → la carte jouée ou appelée | l'instruction résolue nomme sa source et la carte |
| **ciblée** | `targeted` | la source de l'effet → la carte touchée | les cartes vaincues, redressées, inclinées, déplacées du jeu, bonifiées ou interdites par une instruction exécutée |
| **déclenchée par elle** | `triggered` | la carte dont le play a fait l'événement → celle dont la capacité s'exerce | la capacité retient la carte de son événement, et une de ses instructions s'est exécutée |

**Chacune, dans une partie de l'exemple**, avec le pas de sa trace :

| Forme | Le fait | Laisse dehors |
|---|---|---|
| `equipped` | rang 1, tour 1, pas 15 : *Mantis Blades* est jouée sur *River Ward* | ce que le porteur fait ensuite avec : attaquer, voler, se battre |
| `played` | rang 3, tour 3, pas 141 : l'activation de *River Ward* joue *Zetatech* gratuitement, sur *Meredith Stout* | une carte **cherchée ou piochée** par un effet, puis jouée de la main : c'est [une ouverture](#ouvre). Une carte dont un effet baisse le coût (*Alt Cunningham*) |
| `targeted` | rang 1, tour 6, pas 404 : *Live with the Aftermath* vainc *Dexter DeShawn*, que son siège a choisi | une carte en main, dans le deck ou au trash ; un Gig ; une carte lue ou comptée sans être touchée ; le Gear parti avec l'Unit ciblée |
| `triggered` | rang 0, tour 3, pas 126 à 134 : jouer *Jacked-In Voodoo Boy*, une Unit bleue, déclenche *Jackie Welles* | une capacité déclenchée par un paiement, une attaque, un vol, une étape du tour ou l'adversaire |

<a id="a-qui"></a>
**À quelle fois d'une carte le lien va-t-il ?** Une carte appelée puis activée deux fois est trois maillons possibles. **Une activation ne porte que ce que sa ligne a fait et l'événement de s'incliner pour elle ; tout le reste, porter un Gear, être ciblée, une
capacité déclenchée, va à la fois où la carte est entrée en jeu.** Une Legend jouée du Legends area, en {Go Solo} ou non, entre au field avec les Gears qu'elle porte (4.12) : chacun est posé sur ce nouveau play-là aussi,
un lien `equipped` de plus.

<a id="grace-a-elle"></a>
### Où « grâce à elle » s'arrête

- **Un paiement ne lie rien.** Un €$ ne dit pas d'où il vient, et n'importe quelle carte du même coût aurait fait pareil. Au rang 0, tour 5, payer *Johnny Silverhand* incline *River Ward*, ce qui déclenche *Zetatech* : *Johnny* n'est lié ni à l'un ni à l'autre. Activer *River Ward*,
  qui s'incline pour sa propre ligne ({Spend}), déclenche *Zetatech* et les lie.
- **Une attaque, un vol ou un combat ne lient rien** : personne ne joue de carte. Les deux premières cartes sont déjà liées quand l'une porte l'autre ; *6th Street Recruits*, qui réagit au vol d'un d6, ne se liera donc à aucune Unit.
- **Un lien se fait au plus tard pendant le tour où la seconde des deux cartes est jouée.** Une chaîne ne change donc plus une fois sa dernière carte jouée, et [la value](#moments) couvre toujours ce qu'elle a fait. Au rang 1, *Pepe Najarro*, joué au tour 3,
  attaque au tour 5 et redresse *Jackie Welles* et *Alt Cunningham* : ces deux liens-là, trop tardifs, ne comptent pas. Une Unit, qui n'attaque presque jamais le tour où elle arrive, y perd ce que son {Attack} fait.
- **Une capacité a servi dès qu'une de ses instructions s'est exécutée**, même sans rien changer d'utile. Le moteur ne sait pas de combien elle a été meilleure : « de façon optimale » se lira en comparant la value de deux branches, avec et sans la carte. Si rien ne s'exécute, choix refusé
  ou condition fausse, il n'y a pas de lien.

<a id="adversaire"></a>
**L'adversaire n'est jamais un maillon.** *Royce* qui vainc une Unit adverse agit, mais sur une carte qui n'est pas de la chaîne ; ce que cela rapporte est dans la value. Ce qu'elle lui prend est [un counter](counters.md) ; ce que l'adversaire joue est [le contre](#contre).

<a id="papier"></a>
**Un lien réel que [l'index des interactions](../deck-analyse/interactions.md#lecture) ignore est gardé** : `Royce → Live with the Aftermath` n'y est pas. L'index dit le possible, la campagne ce qui s'est produit ; un tel lien est peut-être une clef qui manque à l'index. Il se retrouve en
relisant les chaînes écrites contre lui, sans rien stocker de plus.

<a id="retour"></a>
### Le lien qui revient en arrière

**Le lien d'une carte va à n'importe quelle carte d'avant, et c'est souvent elle qui sert la première.** Dans la synthèse, `from` est la carte qui a agi : `{"from": 3, "to": 0, "form": "triggered"}` dit que la quatrième a déclenché la racine.

Au rang 3, *Zetatech* est sur *River Ward* depuis le tour 1. Au tour 4, activer *River Ward* l'incline, ce qui la déclenche une fois de plus : le deck a maintenant trois Gigs de valeurs différentes, et elle fait piocher.
`Zetatech → River Ward → Zetatech → River Ward` finit donc par servir sa racine, trois tours après elle.

- **La chaîne finit à sa dernière carte jouée** : la capacité de la racine qui s'exerce à la fin n'est pas un maillon de plus, le lien suffit à le dire. A-B-C-D, jamais A-B-C-D-A.
- **Un effet déclenché n'est pas un maillon non plus** : personne ne le joue. Il est ce que le lien raconte. La reprise de *Meredith Stout*, que l'adversaire déclenche en touchant un Gig, ne fait donc aucun lien.

<a id="deux-parents"></a>
**Une carte peut avoir plusieurs liens, mais la chaîne reste une suite.** Deux cartes sans rapport qui se rejoignent sur une troisième font deux chaînes, qui ont cette carte en commun, et jamais une seule : la deuxième, à sa place, n'aurait agi sur
rien. Le rang 3 en a un cas :

<a id="meredith"></a>
### `Meredith Stout → River Ward → River Ward → River Ward`

**Ce n'est plus une chaîne, et ce ne peut plus en être une** : activer *River Ward* ne fait rien à *Meredith*, ni à *River Ward* lui-même. La partie de rang 3 l'a jouée, sous l'ancienne définition ; voici ce qui s'y est passé, et ce qui en reste :

| Joué | Ce que cela a fait | La chaîne |
|---|---|---|
| tour 2, *Meredith Stout* | rien à une autre carte | — |
| tour 3, *River Ward* activé | joue une *Zetatech* **sur *Meredith*** ; s'incline, ce qui déclenche celle qu'il porte | `River Ward → Zetatech` (jouée par lui) ; `Meredith → Zetatech` (posée sur elle) ; `Zetatech → River Ward` (déclenchée par lui) |
| tour 4, *River Ward* activé | aucun Gear à jouer ; déclenche la *Zetatech* qu'il porte, qui fait piocher | `Zetatech → River Ward → River Ward` |
| tour 5, *River Ward* activé | la déclenche encore | plus aucune avec les précédentes : elle a été jouée au tour 1, la fenêtre est fermée |

**Ce que cette lecture perd** : aucune ligne ne dit d'un trait « *River Ward* a équipé *Meredith* ». Lier *River Ward* à *Meredith* parce que le Gear qu'il joue va sur elle ferait `Meredith → River Ward → Zetatech`, mais rendrait aussi la suite ci-dessus à toute partie où les trois
activations l'équipent, sans dire de quoi.

<a id="arbre"></a>
## L'arbre d'une racine

**La racine est la première carte jouée. Toutes les chaînes qui commencent par elle font son arbre**, chacune en est une branche, et chaque branche a sa value et ses parties. Raulnet le dit ainsi : ABC vaut 50 ; ABCD, 200, où D déclenche A ; ABD, 10.
Le même arbre au rang 3, avec A = *Zetatech*, B et D = *River Ward* activé, C = la *Zetatech* que B joue. Une seule partie, gagnée :

```text
A  Zetatech, tour 1
└─ AB    River Ward activé, déclenche A             +19   (−3 s'il ne l'est qu'au tour 3)
   ├─ ABC   Zetatech, jouée par B, tour 3            −3
   │  └─ ABCD  River Ward activé, déclenche A       +19
   └─ ABD   River Ward activé, déclenche A          +19
```

- **La ligne est la branche qui creuse le plus**, par adversaire et par position ; la synthèse ne la nomme pas ([DRIFT et BREAK](#drift-break)).
- **Un DRIFT prolonge la ligne ou en sort.** Si la ligne est ABC, jouer D ensuite est un DRIFT qui la prolonge, de −3 à +19 ici ; jouer D à la place de C en est un qui en sort. Il peut valoir plus ou moins : ce n'est pas un échec.
- **Le tour adverse est un nœud de DRIFT comme un autre** ([ADR 0939](../../../../../docs/adr/0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)). *River Ward* y est activé en {Quick} et joue un Gear : posé sur une Unit, il la protège ; posé sur *Adam Smasher*, il prépare le {Go Solo} du tour suivant et ses deux Gigs. Avec deux
  Gears différents, ce sont deux branches de *River Ward*. **Avec le même Gear, la première est le début de la seconde** : `River Ward → Zetatech`, puis `River Ward → Zetatech → Adam Smasher`. L'Unit protégée, en place avant la racine, n'est [dans aucune des deux](#meredith).
- **La value est celle des tours**, donc ABCD et ABD, qui finissent au même tour, valent ici autant. Seules les parties où l'une est jouée sans l'autre les séparent.
- **L'ordre nomme toujours** : au rang 1, `River Ward → Mantis Blades → Zetatech` et `River Ward → Zetatech → Mantis Blades`, toutes deux jouées, sont deux branches.

<a id="ouvre"></a>
### Une chaîne qui en ouvre une autre : le DRIFT de racine

Raulnet : jouer C puis B fait piocher A, et l'arbre de A s'ouvre, B et C déjà en place. **La partie s'écrit en deux chaînes, chacune avec sa racine, et la première porte le passage**, dans `opens`. Au rang 1 :

| | Tour | |
|---|---|---|
| C, *River Ward* | 1 | |
| B, *Zetatech*, posée sur lui | 4 | son effet fait piocher *Dexter DeShawn* |
| A, *Dexter DeShawn* | 5 | sans lien avec C ni B |
| D, *Live with the Aftermath*, qui le cible | 6 | |

```text
River Ward → Zetatech        opens: [{"card": "dexter-deshawn-one-last-chance", "games": 1, "wins": 0}]
Dexter DeShawn → Live with the Aftermath
```

**Une chaîne ouvre A quand** :

1. un effet d'une de ses cartes met A en main, piochée, cherchée ou reprise du trash, au plus tard pendant le tour de sa dernière carte ; cette dernière carte est la source de l'effet, ou l'a déclenché ;
2. A est ensuite jouée, au plus trois tours après ;
3. **A n'est liée à aucune carte de la chaîne** ; sinon elle la prolonge, sous la même racine ;
4. A est la racine d'au moins une chaîne de cette partie. Sinon, c'est une carte piochée et jouée.

- **`opens` compte des parties**, une ligne par carte, une fois par partie. Il ne dit pas quelle branche de A a suivi.
- **Une carte seule n'ouvre rien** : *Viktor Vektor* cherche une *Zetatech*, mais n'est dans aucune chaîne.
- **Ce que cela ne voit pas** : que B et C, encore en place, servent l'arbre de A. Si l'une agit sur une carte de cet arbre, un lien le dit, dans une chaîne dont elle est la racine.

<a id="racine"></a>
**La racine peut se lire autrement** : la carte que les autres servent, même arrivée après elles. Sur le même exemple :

| | Racine = la première jouée, **ce contrat** | Racine = la carte servie |
|---|---|---|
| Rang 1 | `River Ward → Zetatech`, qui ouvre `Dexter → Live with the Aftermath` | l'arbre de *Dexter*, avec *Zetatech* et *River Ward* dedans |
| Ce que cela perd | que C et B **préparaient** A : il faut suivre `opens` pour le voir | l'ordre de jeu ne nomme plus la chaîne ; [un début](#derives) n'est plus la chaîne sans sa dernière carte ; et une chaîne à deux cartes servies aurait deux racines |

<a id="en-place"></a>
**Une carte déjà en place depuis plus de trois tours n'est pas un maillon.** La fenêtre vaut pour toutes les cartes de la chaîne. Au rang 1, les *Mantis Blades* du tour 5 vont sur *River Ward*, appelé au tour 1 : aucune chaîne. Une activation, elle, est un nouveau play et peut commencer
la sienne. **Reconnaître une chaîne possible depuis la main et le board est une lecture du livre par un siège**, pas un compte de campagne : E18 et E19.

<a id="ecart"></a>
### L'écart, et la fenêtre de quatre tours

**L'écart est le nombre de tours entre la première carte et la dernière** : 0 quand elles sont du même tour, 3 au plus. *River Ward* au tour 1 et *Zetatech* au tour 4 font
`River Ward → Zetatech`, écart 3 ; *Zetatech* au tour 5 n'en fait rien. Entre les deux, **un tour peut être sauté** : aucune carte de la chaîne n'y est, le siège y a joué autre chose, ou rien.

**La fenêtre d'une chaîne est faite de ses tours**, du tour de la première carte à celui de la dernière, tours sautés compris. Sa [value](#value), ses [mesures](#mesures) et sa
[façon](#facons) se lisent toutes sur cette même fenêtre.

<a id="depart"></a>
### La fois retenue

**Une partie compte une chaîne une fois par siège, là où elle a creusé le plus de value.** Quand ses cartes ont été jouées dans plusieurs fenêtres, on garde :

1. la fenêtre dont la [value](#value) est la plus grande ;
2. à value égale, celle qui commence le plus tôt, puis la plus courte.

`startTurn`, `gap`, la value, les mesures et la façon sont tous ceux de cette fenêtre. Seuls comptent son premier et son dernier tour : la place des cartes du milieu ne change aucun de ces nombres.

| Joué dans [l'exemple](#exemple) | Chaîne | Ses fenêtres, et leur value | Retenue |
|---|---|---|---|
| rang 1 : *River Ward* puis *Mantis Blades* au tour 1, *Mantis Blades* au tour 4 | `River Ward → Mantis Blades` | tour 1 seul : −10 ; tours 1 à 4 : +23 | tours 1 à 4, écart 3 : la plus longue |
| rang 3 : *Zetatech* au tour 1, *River Ward* activé aux tours 3 et 4 | `Zetatech → River Ward` | tours 1 à 3 : −3 ; 1 à 4 : +19 | tours 1 à 4 : **la seconde fois** |
| rang 0, l'adversaire : *Jackie Welles* au tour 3, *Maman Brigitte* aux tours 4 et 5 | `Jackie Welles → Maman Brigitte` | tours 3 à 4 : −26 ; 3 à 5 : −33 | tours 3 à 4 |

- **Une chaîne qui coûte est comptée aussi**, par sa fois la moins mauvaise ; [elle ne s'écrit pas](#limite).
- Pour les combos, dans [la mesure](#mesure), la fois retenue n'est pas la première dans 12 à 26 % des cas à deux cartes, et 2 à 14 % à quatre. Deux fenêtres à égalité : 0 à 3 %.

<a id="hors-definition"></a>
**Ce que la définition laisse dehors** : deux cartes qui ont agi l'une sur l'autre à plus de trois tours d'écart, ou [trop tard](#grace-a-elle), et tout ce que [les quatre formes](#lien) ne voient pas.

<a id="action"></a>
### Une action est une carte jouée, par son nom

| Compte comme jouée | Règle |
|---|---|
| une carte jouée : Unit, Gear, Program, Legend du Legends area, {Go Solo}, un Program {Quick} en réaction | 8.13, 11.7.1, 11.29.1, 9.10.1 |
| une carte qu'un effet de son propre siège fait jouer, payée ou « for free » | 11.7.2, 11.7.3 |
| une Legend appelée, par l'action, en réaction ou par un effet | 8.12, 11.14.1, 11.14.2.2 |
| une capacité activée, à son tour ou en réaction, sous la carte dont la ligne est activée | 8.14, 10.18, 9.10 |

- **Le nom seul** : jouer *River Ward* et l'activer s'écrivent pareil, et c'est [le lien](#identite) qui les distingue. Un choix fait pendant un effet ne
  s'écrit pas.
- **N'y entrent pas** : vendre (8.11), attaquer (8.15), bloquer (9.9), passer (8.9), et un effet déclenché, que personne ne joue.

<a id="tour"></a>
### Les tours qui comptent

- **Les propres tours du siège** (8.1), [numérotés](synthesis.md#le-tour) 1, 2, 3… La fenêtre se compte en eux.
- **Ce qu'il joue pendant le tour adverse compte aussi, et se range au propre tour suivant**, avant ce qu'il y joue ([ADR 0939](../../../../../docs/adr/0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)). En réaction (9.7) : une Legend appelée, un Program ou une ligne {Quick} ; ou la carte qu'un effet joue alors. Elle peut lier, être liée, et être la
  racine : *River Ward*, activé pendant le tour adverse, pose un Gear sur *Adam Smasher*, qui part en {Go Solo} au tour suivant. `River Ward → Zetatech → Adam Smasher` est une chaîne d'écart 0. **Les cartes de l'adversaire, elles, n'en sont jamais.**
- **Si la partie finit avant ce tour suivant**, la carte n'a pas de tour où se ranger : elle n'est d'aucune chaîne *(proposé)*.
- **Un tour existe si sa Main Phase s'est ouverte** (8.8). Une partie finie avant, au compte des sept Gigs (1.10.1) ou à la pioche (1.14), n'a
  pas joué ce tour. Une partie finie pendant la Main Phase, si.
- **Un tour sans carte compte dans l'écart** comme un autre : il peut être sauté, jamais être le premier ni le dernier d'une fenêtre.

<a id="value"></a>
## La value d'une chaîne

**Un seul nombre : l'écart qu'elle creuse.** C'est ce que gagne celui qui la joue, moins ce que gagne son adversaire, sur les tours de la chaîne
([ADR 0918](../../../../../docs/adr/0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md), point 3).
Retirer à l'adversaire et gagner pour soi montent donc le même nombre. Une value négative dit que l'adversaire a gagné plus.

<a id="chiffrer"></a>
### Comment elle se chiffre

Elle se lit dans les quatre relevés qui font [la value agrégée](../values/README.md#agregee), pris [à la fin du tour de chaque joueur](synthesis.md#values), et se compte en **points** :

| Relevé | [Ce que la règle donne](../values/README.md#values) à la fin du tour `t` | Points |
|---|---|---:|
| `eddies`, les €$ | 3 + t ; 2 au tour 1 du premier joueur | 5 par €$ |
| `cardsReceived`, les cartes reçues | 6 + t | 5 par carte |
| `gigs`, les Gigs | t, 6 au plus | 5 par Gig |
| `attackPower`, la Power | rien | 1 par Power |

```text
avance d'un joueur à un moment = 5 × (€$ + cartes + Gigs, chacun moins ce que la règle donne) + Power
gain d'un joueur               = son avance après la fenêtre − son avance avant
value de la chaîne             = gain de celui qui la joue − gain de son adversaire
```

**Pourquoi ces points.** À chaque tour, la règle donne 1 €$, 1 carte et 1 Gig de plus : en avoir un de plus que prévu, c'est **un tour d'avance**. Elle ne donne aucune Power ; un deck
moyen en gagne 4,4 à 4,7 par tour du tour 3 au tour 7 ([la table des neuf listes](../study/values/tables.md#power)), donc 5 de Power valent aussi un tour. **5 points sont un tour d'avance**
sur une ressource. Une value de +15 : trois tours d'avance pris, toutes ressources mêlées. Le 5 est un nombre écrit une fois, il ne suit aucun pool.

<a id="moments"></a>
**Les deux moments, pour une fenêtre du tour `a` au tour `b` de celui qui joue la chaîne** :

| Le joueur relevé | Avant la fenêtre | Après la fenêtre |
|---|---|---|
| celui qui la joue | fin de son tour `a − 1` | fin de son tour `b` |
| l'adversaire | fin de son dernier tour avant `a` | fin de son premier tour après `b` |

Chacun est relevé à la fin de **ses propres** tours, là où sa courbe se trace, et autant de tours sont lus chez l'un et chez l'autre. En numéros, pour l'adversaire : de `a − 1` à `b` si celui qui joue la chaîne
joue premier, de `a` à `b + 1` s'il joue second. L'adversaire est donc relevé **après sa réponse** : une Unit vaincue pendant le tour `b` ne manque à sa Power qu'à son tour
suivant, le seul où elle aurait attaqué. En contrepartie, ce qu'il reprend à ce tour-là est retiré à la chaîne.

| Cas | Ce qui se lit |
|---|---|
| **écart 0** | `a = b` : le même calcul, sur un seul tour |
| **la chaîne part pendant le tour adverse** | rien ne change : celui qui la joue part de la fin de son tour `a − 1`, donc d'avant ce tour adverse ([pourquoi](#depart-adverse)) |
| **la chaîne part au tour 1** | avant la partie, chacun est à ce que la règle donne : une avance de 0, sans Power |
| **la partie finit pendant un tour** dont la Main Phase était ouverte | ce tour existe : on le relève à la fin de la partie. C'est en overtime (1.11), 26 à 41 % des parties de [la mesure](#mesure) |
| **la partie finit avant le tour adverse suivant**, ou à son ouverture (1.10.1) | ce tour n'existe pas : la dernière avance connue de l'adversaire est répétée, il n'a rien gagné ni perdu. 7 à 17 % des fenêtres |
| **une référence nulle** | la question ne se pose pas : rien n'est divisé. La Power entre telle quelle |

<a id="depart-adverse"></a>
**Une chaîne commencée pendant le tour adverse garde ce qu'elle y a posé** *(proposé)*. Le relevé de départ de son siège est la fin de son propre tour d'avant, qui existe déjà : le Gear que *River Ward* pose ensuite est donc dans le gain. **On y perd ce qu'elle a retiré à l'adversaire pendant ce tour-là** : il est
relevé à la fin de ce même tour, une Unit déjà vaincue n'y est plus. Partir de son tour d'avant la garderait, mais lui compterait un tour de plus qu'à celui qui joue la chaîne. Et ce que l'adversaire a pris pendant ce tour adverse est retiré à la chaîne, comme il l'était déjà.

- **Entière, déterministe, additionnable** : que des entiers, aucune moyenne, aucun arrondi. Elle ne dépend ni du pool d'un scénario, ni des autres parties, ni du partage des fils.
- **Deux fenêtres qui se suivent s'additionnent** : la value des tours 2 à 5 est celle de 2 à 3 plus celle de 4 à 5.
- **Ce que la règle donne s'annule presque toujours** entre les deux joueurs ; le retirer ne sert qu'au premier tour du premier joueur, au plafond des six Gigs et aux tours répétés.
- **C'est la value des tours, pas des cartes**, comme les [mesures](#mesures) : ce que Viktor fait pendant `River Ward → Zetatech` y est. Seule la moyenne sur beaucoup de parties en dit plus.

**À la main**, `River Ward → Zetatech`, tours 1 à 4 du premier joueur ([les avances](#exemple)) : au rang 0, de 0 à 25 pour lui, de 0 à 10 pour l'adversaire, donc **+15** ; au rang 1, de 0 à 40 et de 0 à
17, donc **+23**. Total sur la campagne : 38.

<a id="echelles"></a>
### Les autres échelles, mesurées

La limite se coupe dans le moteur, à la fin d'une campagne ; les pourcentages d'E16 se calculent [à la lecture](../values/README.md#lecture), et celui de la Power demande la moyenne du pool d'un
scénario. « En commun » : combien des 100 suites gardées sont les mêmes que celles de la proposition, sur 2 000 parties par deck, quand la limite se comptait par famille et par longueur.

| Échelle | En commun | Ce qui la porte, ou l'écarte |
|---|---:|---|
| **5 points, 1 par Power** — retenue | — | le moteur la calcule seul ; on la lit en tours d'avance |
| 10 points, 1 par Power | 89 à 100 | 10 de Power est le pas de la règle du vol (9.20.1.2) : 1 Gig de plus par attaque. La Power y pèse moitié moins ; presque les mêmes chaînes |
| tout en brut, 1 point chacun | 47 à 100 | une Power vaut alors un Gig : on classe surtout la Power |
| **les pourcentages d'E16**, la Power contre [la table des neuf listes](../study/values/tables.md#power), figée | 33 à 99 | la plus proche de l'écran des values. Mais à une fin de tour, un point de Power y vaut de 5 à 340 % selon le tour, et la Power fait 51 à 58 % des écarts. La table est à envoyer au moteur, et son pool n'est pas celui du scénario |
| les mêmes, la Power contre la moyenne de la campagne | 33 à 99 | connue seulement à la fin, et deux campagnes ne s'additionnent plus |
| trois values en pourcentage et la Power en brut | — | ce sont deux unités : aucune somme n'en sort |
| **le moteur garde plus large, la lecture reclasse** | — | il faudrait presque tout garder : les 100 premières en pourcentage vont jusqu'au rang 13 392 de la proposition sur 13 447. Un pourcentage changeant de tour en tour, chaque ligne devrait aussi porter ses sommes par tour |

**Changer d'échelle change donc une bonne part des 100**, 65 en commun en moyenne avec les pourcentages. C'est à peu près ce que change le hasard : d'une moitié des parties à l'autre, 69 des 100 restent avec
la proposition, 75 avec les pourcentages. L'adversaire relevé **avant** sa réponse en garderait 49 à 99.

**`points` publie l'échelle** dans la synthèse : `{"eddies": 5, "cards": 5, "power": 1, "gigs": 5}`. Une autre s'écrirait au même endroit.

<a id="acces"></a>
## Quels decks y ont accès

**Un deck a accès à une chaîne quand sa liste, Legends et main deck, contient chacune de ses cartes. Un exemplaire de chaque suffit**, même pour une carte qui y est
deux fois. Le sideboard ne compte pas. Rien n'est stocké : la question se pose aux listes le jour où on la lit.

Un exemplaire suffit parce qu'il peut servir à plusieurs tours : une Legend s'active à chacun, un Program peut revenir. Demander autant d'exemplaires que d'apparitions
refuserait à *yyr_river* 609 des 6 144 combos qu'il a jouées [dans la mesure](#mesure), presque toutes par *River Ward*, qu'il a en un exemplaire. En contrepartie, une liste qui n'a qu'une *Zetatech* a accès à
`River Ward → Zetatech → Zetatech`, qu'elle jouera rarement.

`River Ward → Zetatech` est accessible aux listes qui ont *River Ward* en Legend et *Zetatech* au main deck, *yyr_river* par exemple.

<a id="graphe"></a>
## Ce que comptaient les formats `1.3` et `2.0` : les combos, liées sur le papier

**Avant [E17/2.8](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#livree), une campagne écrivait des combos** : les mêmes suites de 2 à 4 cartes, dans la même fenêtre, mais où **deux cartes étaient liées quand l'une fournit une clef que
l'autre demande**, au sens de [l'index des interactions](../deck-analyse/interactions.md#lecture). *6th Street Recruits* fournit `gig:street_cred`, que *Royce: Don't Call Me Simon* demande : jouer l'une puis l'autre était une combo, qu'elles se soient servies
ou non. Leur identité était leurs cartes seules. **Plus rien n'en écrit** ; une campagne stockée alors [se lit toujours](#demander), et ce qui suit dit ce qu'elle compte.

**Le lien se lisait sur les deux cartes seules, jamais dans [le graphe d'un deck](../deck-analyse/interactions.md#graphe)**, où une troisième carte peut élargir ce qu'une clef accepte : une combo ne changeait donc pas d'un deck à l'autre. Il n'avait pas de sens, et une carte
était liée à elle-même si elle fournit et demande la même clef : `Zetatech → Zetatech` était une combo. PHP envoyait ces paires avec la campagne.

Sur les 156 cartes du corpus, 1 646 paires étaient liées, dont 17 d'une carte avec elle-même, soit 13 % des paires possibles *(compté le 2026-12-28)*. Un lien disait que les cartes **peuvent**
se servir, pas qu'elles l'ont fait. C'est ce que [le lien réel](#lien) corrige.

<a id="hors-graphe"></a>
### Les suites hors du graphe, au format `2.0`

**Elles n'ont pas de suite au format `3.0`** : des cartes qu'aucun fait ne lie sont une suite d'événements, et une chaîne que l'index ignore est [une chaîne comme une autre](#papier). `outside` a disparu de la synthèse, et la configuration la refuse.

Une campagne en `2.0` qui le demandait, et toute campagne en `1.3`, porte aussi sous `outside` les suites **dont aucune carte n'est liée à une autre** : mêmes règles, même classement, autant de places à elles. C'étaient **des candidates, pas des combos** : une candidate qui creusait
autant qu'une combo était [peut-être un lien que le graphe ignore](#decouverte), ou peut-être rien, sa value étant celle de ses tours. Une suite qui mêlait les deux n'était comptée nulle part.

<a id="limite"></a>
## Les suites écrites, et leur limite

Par signature adverse et par position, pour chaque siège, la synthèse écrit ([ADR 0933](../../../../../docs/adr/0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md)) :

1. **les chaînes dont la value totale est la plus grande, toutes longueurs confondues**, au nombre de [`combos.limit`](native-config.md#clefs), un réglage de la machine que la campagne recopie en se lançant ;
2. le [début](#derives) de toute chaîne écrite, même au-delà de cette limite ;
3. pour le deck étudié, [les plays que la configuration nomme](#nommer), quelle que soit leur value, et leurs débuts.

- **Une chaîne sans value ne s'écrit pas** : nulle ou négative, elle ne prend aucune place, même s'il en reste. Seuls les points 2 et 3 peuvent l'écrire.
- **La value totale** est la somme, sur les parties de la campagne, de celle de [la fois retenue](#depart). Une chaîne monte si elle est forte et jouée souvent ; `value.total / games` est sa moyenne.
- **Le classement est décroissant, sans valeur absolue** : ce qu'une chaîne retire à l'adversaire est déjà dans l'écart creusé, en positif.
- **À value égale**, [l'ordre des lignes](#ligne) départage : la même graine rend la même synthèse à l'octet.
- **Aucun plancher de parties** : une chaîne jouée une fois peut entrer. Elle porte son nombre de parties.
- **`limit` publie la limite que la campagne a eue** : le réglage, ou 100 si ses réglages n'en portent pas.
- **Une limite plus haute ajoute des lignes et n'en change aucune** : chacune est comptée sur toute la campagne, quelle que soit la coupe. Seul `others` diminue de ce qui est écrit en plus.

**`others` publie ce qui a été joué et n'est pas écrit**, que la limite l'écarte ou que rien n'y soit gagné, une ligne par longueur, même à zéro : `distinct`, le nombre de suites différentes, `plays`, la somme de
leurs `games`, et `value`, la somme de leurs values totales. Un début écrit n'y est pas. Dans [l'exemple des combos](#exemple-combos), au format `2.0` et à la limite de 20, l'adversaire joue 442 combos de quatre cartes ; 8 sont écrites :

```json
{"length": 4, "distinct": 434, "plays": 447, "value": -2768}
```

**La coupe se fait une seule fois, sur le compte entier de la campagne**, après l'addition des fils. Un fil qui couperait le sien rendrait une
synthèse qui dépend du partage des parties.

**Les mesures qui suivent sont celles des combos du format `2.0`.** Les chaînes sont bien moins nombreuses, 17 contre 703 dans l'exemple ; combien une campagne entière en joue, et si la limite en écarte encore, n'est pas mesuré ([les commandes](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#mesurer)).

<a id="plafond"></a>
**Le réglage va de 1 à 200**, et le service refuse de démarrer au-delà, en le disant. Ce n'est pas le moteur qui borne, c'est PHP, qui relit une synthèse entière avec 512 Mo. Mesuré le 2026-12-28
([la fiche](../../../../../docs/tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md#mesures)) sur 5 600 parties de *yyr_river* en `baseline` contre sept listes de sept signatures, le nombre de signatures des dix listes suivies, toute la synthèse demandée :

| Limite | La synthèse | Décodée par PHP | PHP, au plus haut |
|---:|---:|---:|---:|
| 100 | 5,8 Mo | 54 Mo | 72 Mo |
| 100, suites hors du graphe demandées | 7,1 Mo | 68 Mo | 90 Mo |
| **200** | 9,7 Mo | 86 Mo | **108 Mo** |
| 200, suites hors du graphe demandées | 12,4 Mo | 116 Mo | 138 Mo |
| 400, au-delà du réglage | 16,6 Mo | 144 Mo | 182 Mo |

**200 laisse les trois quarts de la mémoire libres** ; 400 tiendrait aussi. Le plafond ne monte pas pour autant : ce qui reste est pour [les issues d'un début](#taille-issues), dont le poids n'est mesuré que sur un essai.

<a id="mesure"></a>
**Ce qu'elle garde à 100, son défaut, mesuré** sur 2 000 parties par deck contre *hanako_control_bbg*, `baseline` des deux côtés, graine 17, le deck étudié premier, pour le deck étudié. « Part de la value » : ce
que les 100 tiennent de la somme des values totales positives. « Aussi fréquentes » : combien des 100 seraient dans les 100 plus jouées. « La 100ᵉ » : sa value totale en points, et ses parties.

| Deck | Combos jouées | À value positive | Gardées, de 2, 3 et 4 cartes | Débuts ajoutés, dont sans value | Part de la value | Aussi fréquentes | La 100ᵉ |
|---|---:|---:|---|---:|---:|---:|---:|
| *yyr_river* | 6 289 | 3 482 | 27, 44, 29 | 12, dont 2 | 26 % | 52 | 568, 83 parties |
| *ola_rrg* | 2 392 | 1 389 | 20, 44, 36 | 20, dont 18 | 47 % | 71 | 742, 25 parties |
| *hanako_control_bbg* | 14 562 | 12 983 | 33, 44, 23 | 11, dont 1 | 12 % | 47 | 11 304, 658 parties |

Les suites hors du graphe, quand elles sont demandées :

| Deck | Jouées | À value positive | Gardées, de 2, 3 et 4 cartes | Débuts ajoutés, dont sans value | Part de la value | Aussi fréquentes | La 100ᵉ |
|---|---:|---:|---|---:|---:|---:|---:|
| *yyr_river* | 43 619 | 21 983 | 45, 37, 18 | 11, dont 6 | 11 % | 47 | 1 167, 75 parties |
| *ola_rrg* | 8 945 | 4 309 | 47, 38, 15 | 17, dont 16 | 33 % | 69 | 754, 21 parties |
| *hanako_control_bbg* | 19 639 | 18 310 | 54, 37, 9 | 1, dont 0 | 13 % | 65 | 9 364, 417 parties |

- **Classer par la value change les 100** : la moitié environ seulement seraient aussi parmi les plus jouées.
- <a id="longueurs"></a>**Les longueurs se mêlent, et les longues prennent plus de place dans une campagne courte.** En 2 000 parties, 23 à 36 des 100 ont quatre cartes, et aucune n'a été jouée une seule fois. En 104 parties de `mcts`,
  34 à 57 ont quatre cartes et 10 à 24 en ont deux ; 88 lignes sur 400 n'ont qu'une partie. Une combo longue y vaut souvent autant que celle qu'elle contient, parce qu'elle a [la même fenêtre](#mesures) : 38 des 400 ont exactement les
  mêmes nombres qu'une plus courte, gardée aussi. En 2 000 parties, 0 à 2 sur 100.
- **Un deck qui gagne creuse partout** : *hanako_control_bbg*, qui gagne le plus des trois, n'a que 11 % de combos sans value ; *yyr_river*, qui perd deux parties sur trois, 45 %.
- **Les suites mêlées**, comptées nulle part, sont plus nombreuses que les deux familles ensemble : 59 984 sur 109 495 chez *yyr_river* *(mesuré par une copie jetable du moteur, d'avant le comptage)*.
- **La taille** : 111 à 120 lignes par siège, 0,11 à 0,13 Mo avec [les façons](#facons) ; environ 0,25 Mo par signature et par position pour les deux sièges. Les suites hors du graphe y ajoutent 0,1 Mo.

<a id="decouverte"></a>
**Ce qui se découvre hors du graphe**, dans les mêmes parties : combien de candidates creusent plus que la 100ᵉ combo, et ce que donnerait une liste unique des 100 meilleures, combos et candidates mêlées :

| Deck | Au-dessus de la 100ᵉ combo | Au-dessus de la première | Dans une liste unique de 100 |
|---|---:|---:|---:|
| *yyr_river* | 336 | 11 | 84 |
| *ola_rrg* | 102 | 1 | 47 |
| *hanako_control_bbg* | 58 | 0 | 44 |

*yyr_river* est donc celui où le graphe en ignore le plus. Ses premières candidates de deux cartes contiennent presque toutes une Legend appelée à chaque partie : elles disent d'abord quand ce deck va bien. Les
départager demande de les comparer à ce que creuse n'importe quelle fenêtre du même deck, ce que cette partie ne compte pas.

<a id="liees"></a>
**Les cartes liées qui ne font aucune combo** : dans la fenêtre, aucune, puisque le même tour compte. Restent les paires jouées seulement à plus de trois tours l'une de l'autre, une par
partie : 2 613 chez *yyr_river*, 2 529 chez *ola_rrg* et 3 182 chez *hanako_control_bbg*, contre 21 595, 19 146 et 56 896 dans la fenêtre. Parmi celles-ci, 10 à 12 % ne le sont qu'au même tour. Ces nombres viennent
de la même copie jetable ; ils situent la définition et ne sont pas une référence.

<a id="nommer"></a>
### Les plays nommés

**Une chaîne sous la limite n'est pas dans la synthèse, et son poids reste inconnu.** Une campagne à qui on la nomme écrit toujours sa ligne, ses débuts et leurs issues ([E17/2.4](../../../../../docs/tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md#livree)). La configuration les porte sous `plays`, de 1 à 200, avec
[l'identité d'une chaîne](#identite) : ses cartes, et **tous** les liens entre elles.

```json
"synthesis": ["measures", "combos", "starts"],
"plays": [
  {"cards": ["river-ward-detective-on-the-hunt", "zetatech-faceplate"],
   "links": [{"from": 1, "to": 0, "form": "equipped"}]}
]
```

- **La ligne est comptée comme les autres.** Elle a les nombres qu'elle aurait eus sous une limite plus haute, et aucune autre ligne ne change. Elle porte en plus `"named": true`, qu'elle soit ou non parmi les `limit` premières. Ses débuts ne sont pas marqués.
- **Personne ne l'a jouée : elle est écrite, à zéro partie.** Tous ses nombres sont à zéro, `opponentLists` compris, `examples` et `ways.top` sont vides. Un de ses débuts peut être à zéro aussi. C'est un vrai zéro, là où une ligne absente ne dit rien.
- **Seul le deck étudié a des plays nommés**, sous ses deux positions et contre chaque signature. Rien ne dit que l'adversaire y a [accès](#acces).
- **`others` ne compte plus ce qui est écrit** : un play nommé et joué en sort, avec ses débuts.
- **Elle reçoit ce que la campagne demande déjà**, rien de plus : ses issues avec `starts`, [sa marque](counters.md#ligne) avec `counters`, [le contre](#contre) avec `rival_plays`.
- **Un counter d'une seule carte n'y a pas sa place** : une chaîne a deux à quatre cartes. Il se nomme [pour le parcours](#nommer-parcours).

**Le piège : un lien oublié rend zéro partie.** `River Ward → Mantis Blades`, nommée avec le seul lien `equipped`, est une autre chaîne que celle des parties où un second lien existe aussi. Les liens se recopient donc d'une ligne de synthèse, ils ne se devinent pas.

**La configuration est refusée** si `plays` est vide, demandé sans `combos`, porte deux fois la même chaîne, une carte que rien ne lie à une carte d'avant, ou un play auquel la liste étudiée n'a pas [accès](#acces). Sans ce dernier refus, son zéro se lirait « jamais joué » pour un deck qui ne peut pas le jouer.

<a id="nommer-parcours"></a>
**Des noms pour [le parcours](../playbook/README.md#parcours) seul.** Une campagne qui demande `journeys` reconnaît les plays de deux clefs ([E18/2.1](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md#livree)) : ceux de `plays`, et ceux de `journeyPlays`, **dont aucune ligne de chaîne n'est écrite pour eux**.

```json
"synthesis": ["measures", "combos", "starts", "counters", "journeys"],
"plays": [
  {"cards": ["river-ward-detective-on-the-hunt", "zetatech-faceplate"],
   "links": [{"from": 1, "to": 0, "form": "equipped"}],
   "intention": {"categories": ["chain"]}}
],
"journeyPlays": [
  {"cards": ["live-with-the-aftermath"], "links": [],
   "intention": {"categories": ["counter"], "counters": [{"form": "control", "targets": ["cards"]}]}}
]
```

- **Chaque play des deux clefs porte son [intention](../playbook/README.md#intention)**, celle de la bibliothèque, que le moteur ne connaît pas ; `null` pour un play dont personne ne l'a dite. Sans `journeys`, une intention est refusée : rien ne la lirait.
- **Un counter d'une seule carte** va dans `journeyPlays`, sans lien, avec `counter` pour seule catégorie. `counters` doit être demandé : c'est lui qui relève s'il a agi.
- **Aucune limite de nombre** : un nom de `journeyPlays` n'ajoute pas de ligne. Le même play dans les deux clefs est refusé, et l'accès de la liste se vérifie pour les deux.
- **`journeys` se demande avec `combos`**, et sans nom si l'on veut : `named` vaut alors 0, et `none` a toutes les parties.

<a id="demander-suite"></a>
**[La suite d'un BREAK](../playbook/README.md#suite-break) se demande par `after`**, avec `journeys` : le nouveau plan d'un siège est un pas de son parcours ([E18/2.2](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md#livree)). Elle s'écrit sous `interrupted`, sur les lignes du parcours, et sur [les débuts de chaîne](#ligne-issue) si `starts` est demandée aussi.

- **Aucune fenêtre** : le moteur relit la partie jusqu'à sa fin.
- **Tout est lu avec les plays nommés** : avec d'autres noms, c'est un autre nouveau plan. Sans aucun nom, il n'y a pas de parcours, et chaque début interrompu compte toutes ses parties dans `notOpened`.
- **Toutes les cartes d'un pont sont écrites** : il n'y en a jamais plus que de cartes différentes dans la liste. [Ce que cela pèse](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md#pese).

<a id="limite-nommes"></a>
**200 plays au plus**, comme [`combos.limit`](#plafond) : c'est PHP qui borne ici aussi, avec ses 512 Mo. `journeyPlays` n'est pas concernée ([ADR 0967](../../../../../docs/adr/0967-les-dix-lectures-du-contrat-du-parcours-sont-validees-un-counter-d-une-seule-carte-peut-etre-nomme-a-une-campagne.md)). Mesuré le 2026-12-29 sur 96 parties, douze graines et huit variantes, de *yyr_river* contre *hanako_control_bbg*, `baseline`, toute la synthèse demandée. Les sept signatures sont **cette synthèse copiée sept fois**, relue par la garde, pas une campagne jouée :

| Plays nommés | La clef `plays` | Synthèse, une signature | Sept signatures | Décodée par PHP | PHP, au plus haut |
|---:|---:|---:|---:|---:|---:|
| 0 | 0 | 0,41 Mo | 2,8 Mo | 32 Mo | 40 Mo |
| 59, tous joués | 10 Ko | 0,47 Mo | 3,3 Mo | 37 Mo | 46 Mo |
| 100 | 20 Ko | 0,66 Mo | 4,6 Mo | 54 Mo | 63 Mo |
| **200** | 45 Ko | 1,04 Mo | 7,3 Mo | 88 Mo | **100 Mo** |
| 400, au-delà | 95 Ko | 1,74 Mo | 12,2 Mo | 149 Mo | 167 Mo |
| 800, au-delà | 195 Ko | 2,91 Mo | 20,3 Mo | 249 Mo | 277 Mo |

**Ces lignes sont légères** : au-delà de 59, les plays nommés n'ont jamais été joués, faute de chaînes différentes dans une campagne aussi courte. Une ligne jouée pèse 1 Ko, un début avec son contre 2,2 Ko. Deux cents plays tous joués, contre sept signatures, ajouteraient environ 15 Mo et 180 Mo décodés ; quatre cents, le double, trop près des 512 Mo.
**C'est un calcul**. Le schéma tient les 200 ; le moteur n'en a pas.

<a id="ligne"></a>
## Ce qu'une ligne porte

`combos` est sous chaque position, `opponents[].first` et `.second`. **Les deux sièges y sont comptés, chacun dans sa part**, `deck` pour le deck étudié et `opponent` pour
l'adversaire, comme dans [`values`](synthesis.md#values). Au format `3.0` :

```text
{"limit": 100, "points": {"eddies": 5, "cards": 5, "power": 1, "gigs": 5},
 "deck":     {"chains": {"suites": […], "others": […]}},
 "opponent": {"chains": {"suites": […], "others": […]}}}
```

**`chains` prend la place de `graph` et d'`outside`** du format `2.0`, qui avaient tous deux cette forme : un lecteur des combos ne peut donc pas lire des chaînes par erreur.

La position est celle du **deck étudié** : sous `first`, l'adversaire joue second.

| Clef | Ce qu'elle compte | Se divise par |
|---|---|---|
| `cards` | la suite, dans l'ordre joué, la racine d'abord ; avec `links`, elle nomme la ligne | — |
| `links` | tous [les liens](#lien) entre ses cartes : `from` et `to`, leurs rangs dans `cards` comptés de 0, et `form` | — |
| `named` | `true` sur [un play nommé](#nommer), absente ailleurs | — |
| `games` | les parties où ce siège l'a jouée ; `0` pour un play nommé que personne n'a joué, ou un de ses débuts | `games` de la position |
| `wins` | celles que **ce siège** a gagnées | `games` de la ligne |
| `value` | [la value](#value) de la fois retenue, en points ; `total` n'est négatif ou nul que pour un [début](#limite) | `games` : **la value moyenne par partie** |
| `startTurn` | le tour propre du siège où cette fois commence ; celui qui suit, si elle commence [pendant le tour adverse](#tour) | `games` : **le tour moyen de départ** |
| `gap` | [l'écart](#ecart) : les tours entre sa première carte et sa dernière | `games` : **l'écart moyen** |
| `powerPlayed`, `eddiesSpent`, `rivalPowerDefeated`, `gigsStolen` | [les quatre mesures](#mesures) du siège | `games` |
| `unitsGained`, `rivalUnitsGained`, `stealsGained`, `rivalStealsGained` | [les Units et les vols possibles](#units) gagnés sur la fenêtre, par le siège et par l'autre ; absentes sans `units` | `games` |
| `eddiesGained`, `cardsGained`, `gigsGained`, `powerGained`, et les mêmes en `rival…` | [ce que la chaîne rapporte](#gains), relevé par relevé, pour le siège et pour l'autre ; absentes sans `gains` | `games` |
| `opponentLists` | dans les parties de combien de listes de cette signature adverse elle a été jouée | la longueur de `lists` |
| `examples` | [quelques rangs](#exemples) | — |
| `opens` | [les racines qu'elle a ouvertes](#ouvre) : `card`, `games`, `wins` ; `[]` quand il n'y en a pas | `games` de la ligne |
| `ways` | [les façons dont elle a été jouée](#facons) | — |

`value`, `startTurn`, `gap` et les mesures portent `total` et `inWins`, comme [`measures`](synthesis.md#mesures) : `inWins` se divise par `wins`. `value.inWins` peut dépasser `value.total`,
quand les défaites coûtent.

- **Les lignes sont dans l'ordre de `cards`**, carte par carte, par octets, la plus courte d'abord quand l'une commence l'autre ; à cartes égales, dans l'ordre de `links`. Les liens d'une ligne vont par carte la plus tardive des deux, puis par l'autre, puis dans l'ordre des [quatre formes](#lien). Le classement par value se refait en lisant `value.total`.
- **Un taux de victoire se compare entre suites de même longueur et d'écart moyen voisin** : une suite qui prend quatre tours n'existe que dans une partie qui en a quatre.
- **Rien ne s'additionne d'une ligne à l'autre** : une même partie est dans des dizaines de lignes.

<a id="ecart-publie"></a>
### L'écart publié

**`gap` est une somme, comme les autres comptes**, jamais une moyenne déjà divisée : elle s'additionne d'un fil et d'une campagne à l'autre. Un seul écart par ligne, de la première carte à la
dernière. Deux lectures en sortent :

| À calculer | Ce que c'est |
|---|---|
| `gap.total / games` | l'écart moyen, de 0 à 3 |
| `gap.total + games` | les tours des fenêtres retenues : `powerPlayed.total` divisé par eux est la Power jouée **par tour** |

Pour les combos, il est de 1,5 en moyenne pour deux cartes, 2,2 pour trois et 2,5 pour quatre dans [la mesure](#mesure), à peu près pareil dans les trois decks. À deux cartes, 13 à 17 % des fois retenues ont un écart de 0.

<a id="mesures"></a>
### Les quatre mesures

Ce sont celles de [`measures`](synthesis.md#mesures), prises pour le siège sur [la fenêtre retenue](#depart), **tours sautés compris** : pour chacun de ses
propres tours, de son début au début du tour adverse qui suit, effets de fin de tour compris. Les tours adverses n'y sont pas, alors que [la value](#moments) relève l'adversaire à la fin des siens : la Power d'un Gear joué [pendant l'un d'eux](#tour) est dans la value de sa chaîne, pas dans `powerPlayed` *(proposé)*.

- **Ce sont les mesures des tours entiers, pas des cartes** : ce que Viktor fait pendant `River Ward → Zetatech` y est. Elles disent ce que le siège a fait pendant qu'il
  jouait la chaîne, pas ce qu'elle a causé.
- **Plus l'écart est grand, plus les mesures le sont** : deux chaînes d'écarts différents se comparent [par tour](#ecart-publie), pas par partie. La value n'a pas ce défaut : elle retire ce que
  l'adversaire a gagné pendant les mêmes tours.
- **Deux chaînes qui ont la même fenêtre ont la même value et les mêmes mesures** pour cette partie, quel que soit leur nombre de cartes. Seules les parties où l'une est jouée sans l'autre les séparent.

<a id="units"></a>
### Les Units et les vols possibles

Demandés par `units`, à côté des mesures. **[Deux relevés](../values/README.md#units)** pris avec la Power, le nombre d'Units qui peuvent attaquer et les Gigs qu'elles peuvent voler, font quatre sommes :

| Clef | Ce qu'elle compte |
|---|---|
| `unitsGained`, `stealsGained` | ce que le siège en a gagné sur [la fenêtre retenue](#depart) |
| `rivalUnitsGained`, `rivalStealsGained` | ce que l'autre en a gagné pendant ce temps |

- **Un gain est une différence entre deux tours, comme [la value](#moments)**, prise aux mêmes moments : ce que le field a au dernier tour de la fenêtre, moins ce qu'il avait avant le premier. Il est négatif quand le field a fondu.
- **La value ne les lit pas.** Ni [la fois retenue](#depart), ni [les lignes gardées](#limite), ni leur classement n'en dépendent : une campagne rend les mêmes chaînes avec ou sans eux.
- **Ce qu'ils disent** : une chaîne qui pose trois petites Units et une qui en pose une grosse se séparent, à Power égale.
- **Ce qu'ils ne disent pas** : que ces Units viennent de la chaîne, ni que ces Gigs seront volés. Une Unit posée au dernier tour a le Lag et n'y est pas encore. `gigsStolen` compte les vols faits, sur tous les tours ; `stealsGained` ce que le field du dernier tour pourrait faire de plus qu'avant.

<a id="gains"></a>
### Ce qu'une chaîne rapporte : huit sommes

**La value fond quatre relevés en un nombre ; ces huit sommes les rendent** ([ADR 0966](../../../../../docs/adr/0966-ce-qu-une-chaine-rapporte-se-releve-en-huit-sommes-et-une-etiquette-pour-l-humain-dit-ce-qu-elle-apporte-et-ce-qu-elle-coute.md)). Une campagne les compte quand [sa configuration les demande](#demander-gains), par `gains` ([E18/2.5](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md#livree)).

| [Relevé](#chiffrer) | Ce que le siège gagne | Ce que l'autre gagne pendant ce temps | Un gain de 1 vaut |
|---|---|---|---:|
| les €$ | `eddiesGained` | `rivalEddiesGained` | 5 |
| les cartes reçues | `cardsGained` | `rivalCardsGained` | 5 |
| les Gigs | `gigsGained` | `rivalGigsGained` | 5 |
| la Power qui peut attaquer | `powerGained` | `rivalPowerGained` | 1 |

- **Aux moments de [la value](#moments), sur [la fenêtre retenue](#depart)** : avant, après, le tour adverse répété, la partie qui finit, tout est pareil.
- **Chacune porte `total` et `inWins`**, en €$, en cartes, en Gigs et en Power, pas en points. Elle est négative quand le joueur a reculé.
- **Un gain se compte au-dessus de [ce que la règle donne](#chiffrer)**, comme l'avance : un siège qui n'a eu que son €$, sa carte et son Gig de chaque tour a gagné 0. La règle ne donne aucune Power, qui entre telle quelle.
- **Elles s'écrivent ensemble ou pas du tout**, à zéro comprises, dans l'ordre de la table, de gauche à droite. Une ligne à zéro partie les porte toutes à zéro.
- **La value ne les lit pas** : ni la fois retenue, ni les lignes gardées, ni leur classement n'en dépendent.

<a id="gains-garde"></a>
**La garde : pesées par `points`, elles redonnent la value de la ligne**, exactement, une fois pour `total` et une fois pour `inWins` :

```text
value = 5 × (eddiesGained − rivalEddiesGained)
      + 5 × (cardsGained  − rivalCardsGained)
      + 5 × (gigsGained   − rivalGigsGained)
      + 1 × (powerGained  − rivalPowerGained)
```

<a id="gains-regle"></a>
**Elle n'est exacte que parce que la part de la règle est déjà retirée de chaque somme.** Cette part s'annule entre les deux joueurs, sauf dans trois cas : le premier tour du premier joueur, le plafond des six Gigs, et [un tour adverse répété](#moments). Sur des gains bruts, il manquerait un neuvième nombre. L'exemple en a un cas :
`Dexter DeShawn → Live with the Aftermath`, rang 1, tours 5 et 6. L'adversaire n'a pas de sixième tour, donc la règle donne deux tours au siège et un seul à l'autre. Les gains bruts feraient −17 ; la value est −32, et les 15 points d'écart sont l'€$, la carte et le Gig de ce tour.

**À ne pas confondre** : `eddiesSpent`, `powerPlayed` et `gigsStolen` sont [ce que le siège a fait](#mesures) pendant ces tours. `gigsGained` compte aussi les Gigs que l'adversaire lui a repris ; `powerGained`, la Power du dernier tour moins celle d'avant.

<a id="gains-ou"></a>
**Elles sont sur les lignes de `suites`, et nulle part ailleurs** *(proposé)* :

| Où | | Pourquoi, et ce que cela pèserait |
|---|---|---|
| une chaîne | oui | environ 0,32 Ko par ligne, qui en pèse 1. Cent lignes, deux sièges, deux positions, sept signatures : 0,9 Mo |
| un [début](#derives) de deux ou trois cartes | oui | c'est une chaîne, sa ligne est [toujours écrite](#limite) |
| une [issue](#issues) d'un début, `then` compris | non | sa value est prise à une autre fois, la première suivie. Dans [l'essai](#taille-issues), environ 40 Ko de plus par position, sur 23 |
| un [counter](counters.md#ligne) d'une seule carte | non | ce qu'il prend est déjà dit cible par cible, dans `reduced`. 32 Ko pour cent lignes |

**Ces poids sont des calculs**, faits sur l'exemple. Mesuré sur une campagne courte, une ligne de chaîne prend 317 à 321 octets de plus ([la mesure](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md#pese)).

<a id="demander-gains"></a>
**`gains` est un nom de plus dans `synthesis`**, qui se demande avec `combos` ; sans elle, la configuration est refusée au chemin `$.synthesis`, même avec `values`, qui porte déjà ces relevés tour par tour. Elle ne demande rien d'autre, `units` non plus. **La synthèse est alors au format `3.8`**, mineur, quoi que la campagne demande d'autre. Sans elle, rien ne change, à l'octet.

<a id="exemple-gains"></a>
#### L'exemple

[`gains-example.json`](gains-example.json) reprend [les deux parties](#exemple) de rangs 0 et 1. **Ce qui y est écrit à la main** : `games`, l'écart à la règle de chaque tour, recopié de [la table des avances](#avances). Les sommes et les étiquettes en sont calculées, par un script hors du dépôt, puis de nouveau par `GainsExampleTest` ; le moteur les relève sur ces deux parties, et `GainsPlayedTest` tient ses sept lignes à celles-ci. Le premier tient aussi ces écarts contre
ceux que le moteur a relevés. Les sept chaînes sont des plays de la bibliothèque :

| Chaîne | Tours | €$ | Cartes | Gigs | Power | Value |
|---|---|---:|---:|---:|---:|---:|
| `River Ward → Zetatech` | rangs 0 et 1, 1 à 4 | 0 / −3 | 6 / 7 | 3 / −1 | 20 / 12 | 38 |
| `River Ward → Mantis Blades` | rang 1, 1 à 4 | 0 / −2 | 4 / 3 | 2 / 0 | 10 / 12 | 23 |
| `Royce → Live with the Aftermath` | rang 1, 3 à 5 | 0 / 0 | 5 / 2 | 0 / 2 | 4 / 9 | 0 |
| `Zetatech → River Ward` | rang 1, 4 à 6 | −1 / 1 | 7 / 2 | −3 / 2 | −6 / 3 | −19 |
| `Dexter → Live with the Aftermath` | rang 1, 5 à 6 | −1 / 2 | 5 / 1 | −4 / 2 | −10 / −3 | −32 |
| `Jackie Welles → Jacked-In Voodoo Boy`, l'adversaire | rang 0, 3 | 0 / 0 | 3 / 0 | 0 / 2 | −2 / 10 | −7 |
| `Jackie Welles → Maman Brigitte`, l'adversaire | rangs 0 et 1, 3 à 4 | −2 / 0 | 5 / 6 | −2 / 3 | 10 / 7 | −37 |

*Chaque case : le siège / l'autre.* **À la main**, `Royce → Live with the Aftermath` : le siège passe de (0, 2, 0, 0) à (0, 7, 0, 4), l'autre de (0, 2, 0, 0) à (0, 4, 2, 9). Donc 5 × (0 + 5 + 0) + 4 = 29 d'un côté, 5 × (0 + 2 + 2) + 9 = 29 de l'autre, et une value de 0. **Ce zéro cache 29 points gagnés de chaque côté**, ce que la value seule ne dit pas.

- **`River Ward → Zetatech` et `Zetatech → River Ward` ont les mêmes cartes, donc [le même pool](../playbook/README.md#pool)**, où rien ne les sépare. La première finit avec des Gigs et de la Power de plus ; la seconde n'a que des cartes.
- **Cinq des sept ne seraient pas écrites par une campagne**, faute de value, sauf [nommées](#nommer) pour le deck étudié. L'exemple les prend pour leurs signes.
- [Leur étiquette](../playbook/README.md#exemple-etiquette) est à côté d'elles, dans le fichier.

<a id="derives"></a>
### Les dérives

**Le début d'une suite est cette suite sans sa dernière carte ; elle en est une dérive.** Une suite de deux cartes n'a pas de début : une seule carte n'est pas
une suite. Le début d'une chaîne est toujours une chaîne.

**Le lien est le préfixe, et aucun identifiant ne le répète** : le début de `[A, B, C]` est la ligne dont `cards` est `[A, B]` et dont `links` sont ceux d'entre eux qui ne touchent pas `C`. Il est
[toujours écrit](#limite), et l'ordre des lignes range les dérives juste après lui.

**Il en ajoute peu**, pour les combos : 94 lignes à côté de 400 dans une campagne de 96 parties, 114 dans une de 104, dont la moitié sans value ; 11 à 20 par siège en 2 000 parties.

**Il tient, quelle que soit la fois retenue** : dans une partie qui joue la dérive, ses premières cartes sont jouées dans la même fenêtre, donc le début l'est aussi. `games` d'un début est au moins celui de
chacune de ses dérives. **C'est tout ce qui se compare** :

- **la fois retenue peut différer** : le début ne part pas du même tour que sa dérive dans 7 à 9 % des cas chez les chaînes de trois cartes, 3 à 5 % chez celles de quatre. Les mesures d'une dérive ne sont donc pas toujours
  celles de son début plus quelques tours ;
- **un début peut valoir plus que sa dérive**, dans 25 à 48 % des cas : jouer la carte de plus a pris un tour où l'adversaire a gagné davantage ;
- **la somme des dérives ne fait pas le début** : une partie peut finir là, une dérive être écartée, et une même partie en porter plusieurs.

<a id="issues"></a>
### Les issues d'un début

**Ce qu'un début est devenu dans une partie** : quelle carte l'a suivi, ou pourquoi aucune, et ce que l'adversaire a joué avant. C'est là que se liront un DRIFT et un BREAK
([ADR 0927](../../../../../docs/adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md),
[0928](../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md),
[0929](../../../../../docs/adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md)).
**Le moteur les compte depuis [E17/2.1](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md#livree)**, sur [les chaînes](#chaine), quand [la configuration les demande](#demander-issues). [Le contre](#contre) l'est depuis [la 2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md#livree), quand il est demandé avec elles.

**Un début a une, deux ou trois cartes.** `A → B` et `A → N` ont `A` pour début commun. Une carte seule, la racine, n'est [pas une chaîne](#suite) et n'a pas de ligne dans `suites` ; elle a des issues. **Un début est nommé par ses cartes et ses liens**, comme [une chaîne](#identite) : `River Ward → Zetatech`
où *Zetatech* est posée sur lui, et `River Ward → Zetatech` où il l'a fait jouer, sont deux débuts, et chacun a ses parties. Il est lu [sans sa dernière carte ni ce qui la lie](#derives).

**Une partie donne à chaque début joué par un siège une issue, et une seule** :

| Issue | Clef | Quand |
|---|---|---|
| **suivi**, vers telle branche | `followed` | une carte qui a un [lien réel](#lien) avec une des siennes a été jouée après lui, dans la fenêtre ; **la première** nomme la branche, avec tous ses liens vers le début |
| **interrompu** | `interrupted` | la fenêtre s'est fermée sans elle, la partie continuant |
| **fini avec la partie** | `gameOver` | la partie s'est terminée avant que la fenêtre se ferme |

<a id="fermeture"></a>
**La fenêtre se ferme à la fin du troisième tour propre du siège après celui de la première carte**, quelle que soit la longueur du début : parti au tour 2, il a jusqu'à la fin du tour 5. C'est
[la fenêtre d'une combo](#ecart), vue d'avance : une carte jouée plus tard ne ferait pas une dérive. Le temps qui reste dépend donc du début : une carte du tour 2 a trois tours devant elle, `6th Street → Zetatech`,
des tours 2 à 4, n'en a qu'un. Si ce troisième tour n'a pas lieu, ou si la partie se termine pendant lui, le début est fini avec la partie.

- **Une carte jouée pendant le tour adverse appartient au propre tour qui suit** ([comment](#tour)) : celle du tour adverse qui vient après le troisième tour est hors de la fenêtre, et la partie qui finit là a laissé la fenêtre se fermer.
- **Une carte liée trop tard ne suit pas** ([grâce à elle](#grace-a-elle)) : le lien doit être fait au tour de la seconde carte.
- **Le même Gear posé sur une Unit en place arrête son début** : `River Ward → Zetatech`, où la seule carte touchée était en jeu avant la racine, se lit *interrompu* quand une autre partie le prolonge par une Legend ([lecture 19 de la 2.8](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#lectures)). [Le counter](counters.md#chaine) ne dira la différence que si une carte adverse a retiré un maillon.

<a id="noeud-adverse"></a>
**Le tour adverse est un embranchement** ([ADR 0939](../../../../../docs/adr/0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)). Une issue *suivie* dit donc combien de fois la carte qui suit y a été jouée, avec sa value : `rivalTurn`. Le reste de la ligne est joué pendant les propres tours. La clef manque quand il n'y en a aucune.

<a id="fois-suivie"></a>
**La fois lue est la première qui a une suite ; s'il n'y en a aucune, la première tout court.** Une partie peut jouer un début plusieurs fois ; ses fois se rangent par la place de sa première carte dans l'ordre de jeu,
puis de la deuxième, puis de la troisième. *Interrompu* et *fini avec la partie* disent donc qu'**aucune dérive de ce début n'a été jouée dans cette partie**. Entre les deux, c'est la première fois tout court qui tranche.

Ce n'est pas [la fois retenue](#depart), celle qui creuse le plus, parce qu'elle contredirait `suites`. Au rang 1 de [l'exemple](#exemple), `River Ward → Mantis Blades` a été joué au tour 1, puis fini de nouveau
par les *Mantis Blades* du tour 4 ; la fois retenue va jusqu'au tour 4, où plus rien ne suit. Le début se lirait *interrompu*, alors que sa dérive `River Ward → Mantis Blades → Zetatech` a une ligne pour cette même
partie.

<a id="value-issue"></a>
**Un suivi porte la value de sa dérive**, [chiffrée](#chiffrer) du tour de la première carte à celui de la carte qui suit, pour la fois lue. Elle se compare d'une dérive à l'autre du même début. Elle ne dépasse jamais, dans une
partie, celle de la ligne de la dérive dans `suites`, qui est prise à la meilleure fois. Les deux autres issues n'en portent pas : aucune dérive n'a été jouée.

<a id="ensuite"></a>
#### Ce qui est venu ensuite

**Être suivi d'abord par une carte n'empêche pas une autre de venir.** Chaque ligne de `followed` porte donc `then` : par autre branche du même début, celles de ses parties où cette branche a été jouée aussi ([ADR 0935](../../../../../docs/adr/0935-les-vingt-et-une-lectures-du-contrat-d-un-playbook-de-la-coupe-des-combos-et-de-leur-index-sont-validees.md), lecture 3).

- **À quelque fois du début que ce soit**, et non à la seule fois lue. C'est ce qui fait tomber les comptes juste : **une chaîne a dans `suites` les parties où sa dernière carte a suivi son début d'abord, plus celles où elle est venue ensuite**, sans une de plus ni de moins, victoires comprises.
- **Sa `value` est celle de la branche qui a suivi d'abord**, dans ces parties-là, et non la sienne : elle se soustrait de la ligne. Sa `rivalTurn` aussi.
- **Une partie peut être dans plusieurs lignes de `then`** : elles ne s'additionnent pas entre elles.
- **La même branche jouée deux fois n'y est pas** : elle est déjà la ligne.

**Un DRIFT se compte alors dérive par dérive** : sa ligne de `followed`, moins ce qu'elle a dans `then` pour la carte de la ligne. Si `A → B` est la ligne, le DRIFT vers `N` a `N.games − N.then[B].games` parties, et sa value totale est `N.value − N.then[B].value`.

<a id="contre"></a>
#### Le contre

**Compté depuis [E17/2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md#livree)** quand [`rival_plays`](#demander-contre) est demandée : une clef `counter` sur chaque issue.

**Le contre est ce que l'adversaire a [joué, appelé ou activé](#action) après la dernière carte du début**, jusqu'à la carte qui suit, la fermeture de la fenêtre ou la fin de la partie.

- **Ses réactions pendant le tour du siège y entrent** (9.7 à 9.10) : une Legend appelée, une Unit qui active son {Blocker} (11.28.2), un Program ou un effet {Quick}. Le {Blocker} est la seule qui n'est pas
  [un play](#action).
- **Par son nom, une fois par partie** : *Alt Cunningham* appelée puis activée dans l'intervalle compte une partie.
- **L'ordre de jeu fait foi** : ce qu'il joue en réponse à la dernière carte du début est dans le contre ; ce qu'il joue en réponse à la carte qui suit n'y est pas, mais dans celui du début d'une carte de plus.
- **`none` compte les parties où il n'a rien joué** dans l'intervalle : c'est une réponse, pas un relevé absent. Une issue qu'aucune partie n'a s'écrit `{"none": 0, "cards": []}`.
- **Il ne dit pas la cause.** Le même contre peut être là quand la ligne tient ; c'est en comparant `games` d'une carte d'une issue à l'autre qu'on verra si elle pèse.

- **Il se lit de la partie entière**, des deux côtés, et non de ce qu'un siège voyait.

```json
{"none": 0, "cards": [
  {"card": "alt-cunningham-soulkiller-architect", "games": 1},
  {"card": "chrome-reverie", "games": 1,
   "counters": [{"form": "control", "reduced": [{"target": "tempo", "total": 6}], "games": 1}]}]}
```

<a id="contre-marque"></a>
**Le contre n'est pas [le counter](counters.md#mots)** : il liste ce que l'adversaire a joué, que cela ait agi ou non. **Celles de ses cartes qui ont fait un counter y sont marquées** : `counters`, une ligne par forme et par cibles, avec la somme de ce qui a été réduit. La clef manque quand la carte n'en a fait aucun.

- **Ce sont les actes de [l'autre siège](counters.md#ligne)**, relevés une seule fois : les mêmes que ses `counters` comptent.
- **L'acte doit avoir lieu dans l'intervalle**, comme la carte. Un Gear posé avant, qui agit pendant, n'est pas dans la liste, donc pas marqué. Un {Blocker} posé avant et utilisé pendant y est : l'utiliser l'y met.
- **Un {Blocker} prêté par un Gear est au Gear**, dans la liste comme dans la marque.
- **Une marque n'est pas une cause** : *Chrome Reverie* a retenu 6 de Power pendant ce temps, rien ne dit que la dérive en vient.

**Toutes ses cartes sont gardées**, pas seulement les plus jouées comme [les façons](#facons). Trois cartes ne diraient que ce qu'il joue à chaque partie, ses Legends d'abord ; et une carte absente d'une issue
serait inconnue, pas à zéro, donc rien ne se comparerait ni ne s'additionnerait d'une campagne à l'autre. Leur nombre est borné par les noms de ses listes, jamais par les parties : 18 pour *hanako_control_bbg*, 22 pour *yyr_river*.
[Ce que cela pèse](#taille-issues).

<a id="ligne-issue"></a>
#### Ce qu'une ligne porte

`starts` est à côté de `suites` et de `others`, dans `chains` et pour chacun des deux sièges : **une ligne par début d'une chaîne écrite**, dans l'ordre de `cards`, puis de `links`.

```json
{"cards": ["river-ward-detective-on-the-hunt"], "links": [], "games": 2, "wins": 1,
 "followed": [
  {"card": "mantis-blades", "links": [{"from": 1, "to": 0, "form": "equipped"}],
   "games": 1, "wins": 0, "value": {"total": -10, "inWins": 0},
   "then": [{"card": "zetatech-faceplate", "links": [{"from": 1, "to": 0, "form": "equipped"}],
             "games": 1, "wins": 0, "value": {"total": -10, "inWins": 0}}]},
  {"card": "zetatech-faceplate", "links": [{"from": 1, "to": 0, "form": "equipped"}],
   "games": 1, "wins": 1, "value": {"total": 15, "inWins": 15}, "then": []}],
 "interrupted": {"games": 0, "wins": 0}, "gameOver": {"games": 0, "wins": 0}}
```

| Clef | Ce qu'elle compte |
|---|---|
| `cards`, `links` | le début, d'une à trois cartes, et ce qui les lie, `[]` pour une seule : ils nomment la ligne |
| `games`, `wins` | les parties où ce siège l'a joué, et celles qu'il a gagnées ; pour deux ou trois cartes, ce sont ceux de sa ligne dans `suites` |
| `followed[]` | une ligne par branche, nommée par `card`, la carte qui suit, et par `links`, ce qui la lie au début ; dans leur ordre, **que la chaîne soit écrite dans `suites` ou non** |
| `value` | la value de la branche, `total` et `inWins` |
| `rivalTurn` | celles de ces parties où la carte qui suit a été jouée [pendant le tour adverse](#noeud-adverse) : `games`, `wins`, `value` ; absente, aucune |
| `then[]` | [ce qui est venu ensuite](#ensuite), nommé pareil, dans le même ordre ; vide, rien |
| `counter` | sur chaque ligne de `followed`, sur `interrupted` et sur `gameOver`, [le contre](#contre), quand il est demandé ; ni dans `then`, ni dans `rivalTurn` |
| `interrupted`, `gameOver` | toujours écrites, même à zéro |
| `after` | sur `interrupted`, [la suite d'un BREAK](../playbook/README.md#suite-break), quand [elle est demandée](#demander-suite) et qu'une partie a été interrompue |

**Dans `links`, un bout est une place dans le début ; celle de la carte qui suit est le nombre de ses cartes.** Ajouter `card` et `links` à ceux du début donne donc la ligne de la chaîne dans `suites`.

- **Les issues s'additionnent aux parties** : `games` est la somme de ceux de `followed`, d'`interrupted` et de `gameOver` ; `wins` aussi.
- **La coupe ne choisit que les débuts** : chacun est lu sur toutes les cartes liées de ses parties, donc une dérive que la limite écarte de `suites` reste dans `followed` et dans `then`. Une carte qui n'y est pas compte zéro.
- **Une dérive a dans `suites` ses parties de `followed` et celles de `then`** : [exactement](#ensuite).
- **[D'une campagne à l'autre](#additionner)**, dans les mêmes conditions, tout s'additionne pour un début écrit des deux côtés.

<a id="drift-break"></a>
#### Où se lisent un DRIFT et un BREAK

**La synthèse compte des issues, elle ne nomme ni l'un ni l'autre** : il faut une ligne pour dire qu'on en est sorti, et elle n'en connaît pas. La dérivation du playbook la connaît, et c'est elle qui les nomme
([E17/3.2](../../../../../docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md)) : un *suivi* hors de la ligne est un DRIFT, un *interrompu* un BREAK, un *fini avec la partie* ni l'un ni l'autre. **Un
DRIFT n'est pas un échec** : il peut être subi ou choisi, et valoir plus que la ligne ; sa value et son contre se lisent à côté, sans dire lequel des deux il a été.

Deux précautions, que l'exemple montre :

- **Être suivi d'abord par une autre carte n'empêche pas de tenir la ligne.** `River Ward → Zetatech` est la combo de *River Ward* qui creuse le plus, et les deux parties l'ont jouée ; mais *Mantis Blades* ou *Meredith* a suivi
  *River Ward* avant *Zetatech*. Lu sur la seule première carte, ce sont deux DRIFT ; lu sur toute la fenêtre, la ligne est tenue deux fois. **Les deux comptes sont dans la synthèse** : les parties où la ligne est tenue
  sont `games` de la suite début + carte de la ligne, et les suivis qui ne la tiennent pas, le reste de `followed`, [dérive par dérive](#ensuite). Sur les débuts du deck étudié dont la ligne continue, 10 parties : la carte de la ligne suit la première dans 5, et est jouée dans la fenêtre dans 9.
  Chez l'adversaire, 2 et 6 sur 8.
- **Un début qui est toute la ligne n'a ni DRIFT ni BREAK** : si `A → B` creuse plus que `A → B → C`, le play finit à `B`, et rien n'est interrompu après lui.

<a id="exemple-debuts"></a>
#### L'exemple, sur les chaînes

[`chain-starts-example.json`](chain-starts-example.json) porte les cinq débuts des neuf chaînes que [les deux parties](#exemple-chaines) écrivent pour le deck étudié ; l'adversaire n'en écrit aucune. `ChainStartsExampleTest` les refait depuis les seuls faits de [`chains-example.json`](chains-example.json), et le moteur les compte à l'identique.

| Début | Rang 0 | Rang 1 |
|---|---|---|
| `River Ward`, la racine | suivi, *Zetatech* au tour 4, +15 | suivi, *Mantis Blades* le même tour, −10 ; *Zetatech* ensuite |
| `River Ward → Zetatech` | **interrompu** : rien ne suit jusqu'à la fin du tour 4, le troisième après celui de *River Ward* | suivi, la seconde *Zetatech*, +23 ; *Mantis Blades* ensuite |
| `River Ward → Mantis Blades` | — | suivi, *Zetatech*, +23 ; *Mantis Blades* ensuite |
| `River Ward → Mantis Blades → Zetatech` | — | suivi, *Zetatech*, +23 ; *Mantis Blades* ensuite |
| `River Ward → Zetatech → Zetatech` | — | suivi, *Mantis Blades*, +23 |

**La ligne de *River Ward* est `River Ward → Zetatech`**, qui creuse le plus au total, et les deux parties la tiennent : 1 dans `followed`, 1 dans le `then` de *Mantis Blades*, les 2 de sa ligne dans `suites`. Le DRIFT vers *Mantis Blades* a donc 1 − 1 = 0 partie, et sa value 0. Sans `then`, on y lirait un DRIFT à −10.

<a id="exemple-contre"></a>
**Son contre** est dans [`rival-plays-example.json`](rival-plays-example.json), écrit à la main avant d'être comparé au moteur, qui le retrouve. `RivalPlaysExampleTest` le refait depuis les faits de [`chains-example.json`](chains-example.json) et les actes de [`counters-example.json`](counters-example.json) :

| Début | Rang | Entre | Contre |
|---|---|---|---|
| `River Ward` | 0 | tour 1 et *Zetatech* au tour 4 | *Alt*, *Chrome Reverie* (contrôle, tempo 6), *Hanako*, *Jacked-In Voodoo Boy*, *Jackie*, *Peace Offering* |
| | 1 | *Mantis Blades*, le même tour | aucune |
| `River Ward → Mantis Blades` | 1 | tour 1 et *Zetatech* au tour 4 | *Alt*, *Hanako*, *Jackie*, *Pepe Najarro*, *Three Mouths*, *Trust No One* |
| `River Ward → Zetatech` | 0 | tour 4, jusqu'à sa fin | aucune : ce que l'adversaire joue ensuite est après la fenêtre |
| | 1 | la seconde *Zetatech*, le même tour | aucune |
| les deux débuts de trois cartes | 1 | le même tour | aucune |

**Ce que cet exemple n'a pas** : un début fini avec la partie, une carte jouée pendant le tour adverse, un {Blocker} utilisé. Les tests du moteur les déclarent (`campaign/combos/tests.rs`).

<a id="exemple-issues"></a>
#### L'exemple de la 1.1, sur les combos, à la main

**Ses cartes sont liées sur le papier, pas par des faits**, et ses contres ne marquent aucun counter : il n'est au format d'aucune synthèse qu'une campagne rende. Il reste parce qu'il a été écrit à la main avant le compte, et que [l'exemple des plays](../playbook/README.md#exemple) s'y appuie.
**L'exemple du playbook ne s'y appuie plus** depuis [la 3.2](../../../../../docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md) ; les plays de [`plays-example.json`](../playbook/plays-example.json), oui. [Le contre des chaînes](#exemple-contre) a déjà le sien.
**Le moteur le retrouve, contre compris** : les deux mêmes parties, liées par les paires d'alors, rendent ses 25 lignes et le contre de leurs issues sans un écart (`StartsExampleTest`). Seules ses marques, que l'exemple n'a pas, sont mises à part.

[`starts-example.json`](starts-example.json) porte les débuts des combos écrites dans [`combos-example.json`](combos-example.json), sur [les deux mêmes parties](#exemple) : 14 pour le deck étudié, dont 4 d'une carte, et 11 pour
l'adversaire, dont 2. Ce que *hanako_control_bbg* joue, à chacun de ses tours, qui suit le tour de même numéro de *yyr_river* :

| Tour | Rang 0 | Rang 1 |
|---|---|---|
| 1 | *Alt Cunningham* appelée, *Jacked-In Voodoo Boy*, *Alt* activée | *Alt* appelée, *Three Mouths*, *Trust No One* |
| 2 | *Hanako Arasaka* appelée, *Chrome Reverie*, *Alt* activée | *Hanako* appelée, *Pepe Najarro* |
| 3 | *Jackie Welles* appelé, *Jacked-In Voodoo Boy*, *Peace Offering*, *Alt* activée | *Jackie* appelé, *Pepe Najarro*, *Hanako* activée |
| 4 | *Maman Brigitte*, *Alt* activée | *Maman Brigitte*, *Alt* et *Hanako* activées |
| 5 | *Maman Brigitte*, *Alt* et *Hanako* activées | *Pyramid Song*, *Memory Relapse*, *Hanako* et *Alt* activées |

| Début | Partie | Issue | Value | Contre |
|---|---|---|---:|---|
| `River Ward`, une seule carte | rang 0, tour 1 | suivi, *Meredith* au tour 4 | (25 − 0) − (10 − 0) = +15 | six cartes, celles de ses tours 1 à 3 |
| | rang 1, tour 1 | suivi, *Mantis Blades* le même tour | (0 − 0) − (10 − 0) = −10 | aucune |
| `6th Street → Zetatech` | rang 0, tours 2 à 4 | **interrompu** : fermée à la fin du tour 5, où *Johnny* et *Bombus* ne sont liés à aucune des deux | — | *Alt*, *Maman Brigitte* |
| | rang 1, tours 2 à 4 | suivi, la seconde *Zetatech* | (40 − 0) − (17 − 10) = +33 | aucune |
| `Zetatech`, une seule carte | rang 0, tour 4 | **fini avec la partie** : fermée à la fin du tour 7, elle s'arrête à l'ouverture du sixième | — | *Alt*, *Hanako*, *Maman Brigitte* |
| | rang 1, tour 4 | suivi, la seconde *Zetatech* | (40 − 21) − (17 − 11) = +13 | aucune |

*River Ward* est donc suivi vers deux dérives, DRIFT mutuels, 25 points d'écart entre elles. Les 23 issues du deck étudié : 18 suivis, 3 interrompus, 2 finis avec la partie ; les 15 de l'adversaire : 14, 1 et 0.

**Ce que changeraient les autres lectures**, sur les 69 issues que ces deux parties donnaient quand quinze suites de chaque longueur étaient écrites :

| Au lieu de | Lire | Changent |
|---|---|---|
| la fenêtre depuis la première carte | trois tours après la **dernière** carte du début | 5 : tous les interrompus deviennent finis avec la partie. Et une carte de plus y ferait une suite de plus de quatre tours, qui n'est pas une combo |
| la première fois suivie | la fois retenue | 12 : 2 du deck étudié, dont `River Ward → Mantis Blades` ci-dessus, et 10 de l'adversaire, dont les Legends s'activent à chaque tour |
| | la toute première fois | 1 : `Mantis Blades` au rang 1, du tour 1, interrompu ; la seconde, du tour 4, est suivie de *River Ward* |

Aucune des deux parties n'a de réaction : ce cas du [contre](#contre) a ses propres tests (`campaign/combos/tests.rs`).

<a id="taille-issues"></a>
#### Ce que cela pèse

**Un essai, pas une mesure** : 64 parties de *yyr_river* contre *hanako_control_bbg*, `baseline` des deux côtés, limite 100. La vraie mesure est [à lancer](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md#mesurer).

| Par signature, par position | *yyr_river* | *hanako_control_bbg* |
|---|---:|---:|
| Débuts écrits, dont d'une seule carte | 27 à 30, dont 6 ou 7 | 9 à 14, dont 2 ou 3 |
| Lignes de `followed` | 66 à 68 | 22 à 35 |
| Lignes de `then` | 58 | 21 à 33 |
| Poids de `starts` | 0,023 Mo | 0,008 à 0,013 Mo |
| — dont `then` | un tiers | un tiers |
| Poids de `suites`, à côté | 0,05 à 0,06 Mo | 0,02 à 0,04 Mo |

- **Les issues ajoutent donc 30 à 45 % au poids des chaînes**, à ce volume.
- **`then` est ce qui peut grossir** : au plus une ligne par couple de branches d'un même début. Une racine qui aurait 30 branches, toutes croisées, en ferait 870, soit environ 0,1 Mo. Le nombre de parties n'y change rien au-delà : ce sont les cartes du deck et leurs liens qui bornent.

<a id="taille-contre"></a>
**Le contre, mesuré** sur une campagne courte : 96 parties, 48 par position, mêmes listes, `baseline` des deux côtés, limite 100.

| Par signature, par position | *yyr_river* | *hanako_control_bbg* |
|---|---:|---:|
| Débuts écrits | 28 à 35 | 15 à 20 |
| Issues écrites, `followed` compris | 138 à 151 | 65 à 91 |
| Cartes par issue, en moyenne ; au plus | 4 ; 17 ou 18 | 3 ; 21 ou 22 |
| Poids de `starts`, contre compris | 0,066 à 0,070 Mo | 0,026 à 0,032 Mo |
| **Poids du contre** | 0,036 à 0,041 Mo | 0,015 à 0,016 Mo |
| — dont les marques des counters | 5 à 7 Ko | 2 Ko |

- **Il double presque le poids des issues**, et ajoute un tiers à la synthèse entière : 439 Ko au lieu de 331. Soit 0,05 à 0,06 Mo par signature et par position, les deux sièges ensemble.
- **Il est borné par les noms des listes**, 18 et 22 ici, que l'issue la plus pleine atteint presque ou tout à fait. Les mêmes lignes toutes pleines, sans marque, pèseraient environ 0,2 Mo par signature et par position : quatre fois l'essai. C'est un calcul.
- **Le volume l'approche de ce plafond, et ajoute des débuts** : [à lancer](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md#mesurer).
- **Aucune limite n'est proposée** : sept signatures aux deux positions, au poids de l'essai, feraient 0,8 Mo ; toutes pleines, environ 3 Mo. L'estimation d'avant le compte, sur les combos, en craignait 13.

<a id="demander-issues"></a>
#### Les demander

**`starts` est un nom de plus dans `synthesis`**, à côté de [`combos`](#demander). Demandée sans elle, la configuration est refusée, au chemin `$.synthesis` : ses lignes sont les débuts des chaînes écrites. L'écran la propose, non cochée.

**La synthèse est alors au format `3.1`**, une version mineure : `starts` est une clef facultative de plus, tout le reste garde son sens. Une campagne qui ne la demande pas rend la même synthèse qu'avant, à l'octet, en `3.0` si elle demande `combos`. Le contenu HTTP est [en `3.1`](http.md#contrat) aussi.

<a id="demander-contre"></a>
**[Le contre](#contre) se demande par `rival_plays`**, avec `starts`, dont il lit les issues, et [`counters`](counters.md#demander), qui en marque les cartes ; sans l'une des deux, la configuration est refusée au même chemin. **La synthèse est au format `3.3`**, mineur : `counter` sur chaque issue, et rien d'autre ne bouge. L'écran la propose, non cochée.

<a id="facons"></a>
### Les façons dont une chaîne a été jouée

Une façon est **tout ce que le siège a joué pendant [la fenêtre retenue](#depart)**, tours sautés compris, les cartes liées
et les autres. Un tour s'y écrit comme la liste de ses cartes, une entrée par action, dans l'ordre de leurs clefs, comme [une main de départ](synthesis.md#main) :
l'ordre de jeu est perdu, une carte jouée deux fois y est deux fois.

**Une façon a donc `écart + 1` tours, d'un à quatre** ; un tour sauté où rien n'a été joué s'y écrit `[]`. La même chaîne jouée
à deux écarts différents a deux façons. Sa première carte est au premier tour, sa dernière au dernier.

`ways` porte `distinct`, le nombre de façons différentes, et `most`, **les trois plus jouées**, chacune avec ses parties et ses victoires, par `games` décroissant puis dans l'ordre
de `turns`. Une partie donne à une chaîne une façon. Les parties que `most` ne montre pas sont `games` moins la somme des siennes.

- **Une façon se répète peu** : parmi les 100 premières de chaque longueur, les trois premières tiennent 13 à 29 % des parties d'une chaîne de deux cartes selon le deck, et 3 à 40 % de
  quatre cartes. C'est un aperçu de la chaîne, pas son résumé.

<a id="exemples"></a>
### Les parties en exemple

`examples` porte **les trois plus petits [rangs](campaign.md#le-rang)** où la suite a été jouée par ce siège, croissants, ou moins s'il n'y en a pas trois. Deux fils
gardent chacun leurs trois plus petits, et les trois plus petits des deux sont les bons. Chaque rang se rejoue par `make cyberpunk-campaign-game`.
Ils ne sont choisis ni pour leur résultat ni pour leur value : une suite peut n'y montrer que des défaites.

<a id="additionner"></a>
## Additionner d'une campagne à l'autre

**La clef est `cards` et `links`, et elle est la même partout** : pour le deck étudié ou l'adversaire, dans toute campagne. Deux lignes de même clef s'additionnent quand
elles décrivent la même situation :

| Doit être pareil | Où cela se lit |
|---|---|
| la signature d'en face | `signature` pour la part `deck` ; celle du deck étudié pour la part `opponent` |
| la position du siège | celle de la ligne pour `deck`, **l'autre** pour `opponent` |
| les comportements des deux sièges, et les variantes imposées | la configuration de chaque campagne |
| [ce qui se compte](#mots) | `format` : une combo et une chaîne des mêmes cartes ne sont pas la même mesure |
| les cartes et le moteur | une campagne rejouée avant et après leur changement n'est pas la même mesure |
| l'échelle de la value | `points` |

Exemple : une chaîne de *hanako_control_bbg* comptée dans `opponent` sous `first`, quand *yyr_river* est étudié, s'ajoute à la même chaîne comptée dans `deck` sous `second`, quand
*hanako_control_bbg* est étudié contre la signature `yyr`. Ne comparer que des clefs, sans ces conditions, reste permis ; l'addition, elle, mélangerait des situations.

- **S'additionnent** : `games`, `wins`, `value`, `startTurn`, `gap`, les quatre mesures, [ce qu'elle rapporte](#gains) et `opens` ; et tout ce que porte [une issue](#ligne-issue), contre compris.
- **Ne s'additionnent pas** : `opponentLists`, une même liste pouvant être dans les deux ; `examples`, un rang n'ayant de sens que dans sa campagne ; `ways`, dont seules
  trois façons sont gardées.
- **Une ligne absente n'est pas un zéro** quand `others` compte des suites de sa longueur : sa value totale est au plus celle de la dernière gardée, ou elle est sans value, et son nombre de parties est inconnu, peut-être
  grand. Une chaîne gardée d'un côté et absente de l'autre ne s'additionne pas : la somme pencherait vers le haut.
- **Une ligne à zéro partie est un zéro** : la campagne avait [ce play nommé](#nommer), et personne ne l'a joué.
- **Deux campagnes qui ont la même graine, le même deck et la même liste adverse ont joué les mêmes parties** : elles ne s'additionnent pas.

<a id="index"></a>
## L'index : une chaîne, ses résultats par matchup

**Une chaîne a plusieurs performances, selon le matchup** ([ADR 0933](../../../../../docs/adr/0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md)). La synthèse les range par campagne ; la table
[`cyberpunk_combo_performances`](../../.agent/database.md#combos) les range par chaîne : une ligne par campagne, siège, signature adverse et position.

- **Tout est dit du côté de qui joue la chaîne.** Une ligne de la part `opponent`, écrite sous `first`, porte la signature de l'adversaire, celle du deck étudié en face, et la position `second`. Deux lignes de la même situation ont donc
  les mêmes colonnes, quel que soit le deck étudié.
- **Elle recopie [ce qui s'additionne](#additionner)**, dont la value qui classe. `opponentLists`, `examples`, `ways` et `others` se relisent dans la synthèse.
- **Y entrent les chaînes écrites, débuts compris** : un début sans value y est, parce qu'une dérive a besoin de lui. D'une synthèse d'avant, les combos écrites y entrent de même, et jamais les [suites hors du graphe](#hors-graphe).
- **Une ligne absente n'est pas un zéro**, ici non plus : la campagne ne l'a pas écrite, ou ne les a pas comptées. **Une ligne à zéro partie en est un** : un [play nommé](#nommer), ou l'un de ses débuts, que personne n'a joué. Rien ne dit dans la table qu'il était nommé.
- **Une position sans aucune partie n'y entre pas** : le zéro d'un play nommé y dirait « pas joué » d'un play que personne n'a pu jouer.
- **La signature du deck étudié est lue de sa liste**, la seule chose que la synthèse ne dit pas.

<a id="definitions"></a>
**Chaque ligne dit ce qu'elle compte** : `definition` vaut `chain` au format `3.0`, `combo` pour une synthèse en `1.3` ou `2.0`. **Une ligne de combos ne s'additionne jamais à une ligne de chaînes**, et **seules les lignes `chain` entrent dans un playbook** : une combo dit que des cartes pouvaient
se servir, pas qu'elles l'ont fait. Une base qui porte des campagnes des deux formats a donc un seul index, juste pour les deux.

<a id="clef"></a>
**La clef est la suite des cartes en un seul texte, une espace entre deux** : `6th-street-recruits zetatech-faceplate`. Une empreinte serait plus courte, mais ne se lirait pas et ne rendrait qu'une suite de cartes à la fois. L'espace n'est dans aucun nom de carte et se range avant tous leurs
caractères ; comparées par octets, les clefs sont donc dans [l'ordre des lignes](#ligne), et les dérives d'un début, ou toutes les chaînes d'une même racine, se suivent dans l'index : de la clef suivie d'une espace à la clef suivie de `!`.

**Les liens complètent la clef, dans leur propre colonne**, en un seul texte dans l'ordre de la ligne : `1>0:equipped 2>0:equipped`. La clef des cartes rend ainsi toutes les chaînes des mêmes cartes, et la colonne dit laquelle. Elle est vide pour une combo, qui n'en a pas.

<a id="format-1-3"></a>
**Une synthèse au format `1.3` est indexée, recoupée comme une `2.0`.** Elle gardait [`limit` suites de chaque longueur](synthesis.md#versions) : tout ce que [la coupe](#limite) garde y est, avec les mêmes nombres. L'index porte donc les lignes que le format `2.0`
aurait écrites, et deux campagnes de ces deux formats-là se lisent ensemble.

<a id="lire-l-index"></a>
### Lire une chaîne

`Simulation/Combos/ComboPerformances` rend les performances de cartes jouées dans un ordre, une par situation. **Une situation est [ce qui se compte](#definitions), les liens, une signature d'en face, une position et des conditions** : les comportements des deux sièges, les variantes imposées, le budget de recherche si l'un cherche, et
l'échelle de la value. Les conditions sont dites de qui joue (`own`, `rival`), et `conditions` en est l'empreinte, douze caractères.

- **Dans une situation, les lignes s'additionnent ; deux situations restent côte à côte.** `campaigns` nomme celles qui font la somme, et elles seules.
- **Les mêmes parties ne comptent qu'une fois.** Deux lignes en partagent quand elles ont le même siège, la même graine, le même deck étudié et une liste adverse en commun. La campagne qui a le plus de graines entre dans la somme, la première stockée à égalité ; l'autre est rendue
  dans `apart`, avec ses nombres et les campagnes qui ont les mêmes parties.
- **Ce que l'index ne voit pas** : une campagne ne dit pas [avec quelles cartes ni quel moteur](#additionner) elle a été jouée. Après un changement de l'un ou de l'autre, il additionne des mesures différentes ; il faut supprimer les campagnes d'avant.

<a id="reconstruire"></a>
### Le remplir, le reconstruire

**Une campagne remplit l'index dès qu'elle est stockée**, par la commande comme par l'API. Si cela échoue, la campagne reste, et le journal d'erreurs le dit.

```bash
make cyberpunk-combos-index                   # écrit les campagnes dont les lignes manquent ou diffèrent
make cyberpunk-combos-index ARGS=--dry-run    # dit lesquelles, n'écrit rien
make cyberpunk-combos-index ARGS=--check      # n'écrit rien, sort non nul s'il y en a
```

Une campagne dont la liste étudiée n'existe plus ne se dérive plus : la commande la nomme, laisse ses lignes et sort non nul.

<a id="index-des-issues"></a>
**Les [issues d'un début](#issues) n'ont pas de table** : elles sont comptées et se lisent de la synthèse, que [l'API](campaign.md#api-combos) sert avec les chaînes d'une position. [La dérivation d'un playbook](../playbook/README.md#playbook-derive) les y lit, campagne par campagne : relire 34 synthèses prend 1,3 à 2,4 s,
donc aucune table n'est proposée.

<a id="demander"></a>
## La demander

**`combos` est un nom de plus dans `synthesis`** de [la configuration](campaign.md#synthese), qui reste en `1.0` comme pour `values`. Elle se demande sous
tout comportement ; sous `baseline`, elle décrit `baseline`. Non demandée, la clef `combos` n'est pas écrite. Demandée, les deux sièges y sont toujours.

**La synthèse est alors au format `3.0`**, `3.1` si [`starts`](#demander-issues) est demandée aussi, `3.2` ou `3.3` avec [les counters](counters.md#demander) ou [le contre](#demander-contre), `3.4` dès qu'elle [nomme des plays](#nommer), `3.5` dès qu'elle demande [`units`](#units), `3.6` dès qu'elle demande [`journeys`](#nommer-parcours), `3.7` dès qu'elle demande [`after`](#demander-suite), et `3.8` dès qu'elle demande [`gains`](#demander-gains) ([les versions](synthesis.md#versions)), une version majeure
([ADR 0911](../../../../../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)) : ce qu'une ligne compte a changé de sens, `chains` a remplacé `graph` et `outside`, et une ligne porte ses `links` et ses `opens`. Une campagne qui ne la demande pas rend la même synthèse qu'avant, à l'octet.

**`outside` n'est plus un nom de cette liste** : une configuration qui la porte est refusée, celle d'une campagne stockée comprise, qui se lit mais ne se rejoue plus.

**Une synthèse stockée en `2.0` ou en `1.3` se lit toujours**, par l'API, la page de la campagne et [l'index](#definitions) ; elle ne se compare pas à une `3.0`, dont les lignes ne comptent pas la même chose. [La rejouer](campaign.md#lancer) en rend une en `3.0`, et la commande le dit. La `2.1`, que rien n'a jamais
écrite, ne le sera pas : [les issues d'un début](#demander-issues) sont en `3.1`.

<a id="exemple"></a>
## Un exemple entier

*yyr_river* contre *hanako_control_bbg* : deux graines, une variante, `baseline` des deux côtés, donc deux parties, de rangs 0 et
1. Ce sont de vraies parties, qui se rejouent. Une troisième, de rang 3, montre ce que ces deux-là n'ont pas ; elle n'entre [dans aucun compte](#rang-3) :

```json
{
  "format": "1.0", "deck": "yyr_river", "opponents": {"lists": ["hanako_control_bbg"]},
  "behaviours": {"deck": "baseline", "opponent": "baseline"}, "seeds": 2,
  "variants": [{"deckHand": null, "opponentHand": null, "first": "deck"}],
  "synthesis": ["measures"], "threads": 1
}
```

**La graine de la campagne est 819.** Ce que le deck étudié joue, et ce que mesure chacun de ses tours (P : Power jouée ; € : €$ dépensés ;
D : Power adverse vaincue ; G : Gigs volés) :

| Rang 0, **gagnée** | Cartes, dans l'ordre de jeu | P | € | D | G |
|---|---|---:|---:|---:|---:|
| tour 1 | *River Ward* appelé | 0 | 1 | 0 | 0 |
| tour 2 | *Viktor Vektor* appelé, *6th Street Recruits* | 6 | 5 | 0 | 0 |
| tour 3 | *Adam Smasher* appelé, *Royce* | 4 | 6 | 2 | 0 |
| tour 4 | *Meredith Stout*, *Zetatech Faceplate* | 7 | 6 | 0 | 2 |
| tour 5 | *Johnny Silverhand*, *Secondhand Bombus* | 8 | 8 | 0 | 2 |

Son sixième tour ne compte pas : les sept Gigs y sont constatés avant la Main Phase (1.10.1).

| Rang 1, **perdue** | Cartes, dans l'ordre de jeu | P | € | D | G |
|---|---|---:|---:|---:|---:|
| tour 1 | *River Ward* appelé, *Mantis Blades* | 2 | 2 | 0 | 0 |
| tour 2 | *Viktor Vektor* appelé, *6th Street Recruits* | 6 | 5 | 0 | 0 |
| tour 3 | *Adam Smasher* appelé, *Royce* | 4 | 6 | 0 | 1 |
| tour 4 | *Sketchy Ripper*, *Zetatech Faceplate* deux fois, *Mantis Blades* | 6 | 7 | 0 | 2 |
| tour 5 | *Dexter DeShawn*, *Live with the Aftermath*, *Mantis Blades* | 6 | 7 | 6 | 0 |
| tour 6 | *Live with the Aftermath* deux fois, *River Ward* activé | 0 | 6 | 9 | 0 |

<a id="avances"></a>
**Leurs avances**, en [points](#chiffrer), à la fin de chaque propre tour. Entre parenthèses, l'écart à la règle : €$, cartes, Gigs, puis la Power :

| Tour | Rang 0, *yyr_river* | Rang 0, adversaire | Rang 1, *yyr_river* | Rang 1, adversaire |
|---:|---|---|---|---|
| 1 | 0 (0, 0, 0, 0) | −5 (−1, 0, 0, 0) | 0 (0, 0, 0, 0) | 10 (0, 2, 0, 0) |
| 2 | 10 (0, 2, 0, 0) | 2 (−1, 0, 1, 2) | 10 (0, 2, 0, 0) | 10 (0, 2, 0, 0) |
| 3 | 5 (0, 2, −1, 0) | 15 (−1, 3, 1, 0) | 21 (0, 2, 1, 6) | 11 (−1, 2, 0, 6) |
| 4 | 25 (0, 2, 1, 10) | 10 (−1, 4, −1, 0) | 40 (0, 4, 2, 10) | 17 (−2, 3, 0, 12) |
| 5 | 39 (0, 3, 3, 9) | 3 (−2, 4, −2, 3) | 39 (0, 7, 0, 4) | 39 (0, 4, 2, 9) |
| 6 | — | — | 30 (−1, 9, −2, 0) | — : 39 répété |

<a id="exemple-units"></a>
**Leurs Units et leurs vols possibles**, lus à la main dans les traces, Units / vols à la fin de chaque propre tour ; le moteur relève les mêmes :

| Tour | Rang 0, *yyr_river* | Rang 0, adversaire | Rang 1, *yyr_river* | Rang 1, adversaire | Rang 3, *yyr_river* | Rang 3, adversaire |
|---:|---|---|---|---|---|---|
| 1 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| 2 | 0 / 0 | 1 / 1 | 0 / 0 | 0 / 0 | 0 / 0 | 1 / 1 |
| 3 | 0 / 0 | 0 / 0 | 1 / 1 | 1 / 1 | 1 / 1 | 0 / 0 |
| 4 | 2 / 2 | 0 / 0 | 2 / 2 | 2 / 2 | 1 / 1 | 1 / 1 |
| 5 | 2 / 2 | 1 / 1 | **2 / 1** | 2 / 2 | 2 / 2 | 2 / 2 |
| 6 | — | — | 0 / 0 | — | **3 / 4** | 2 / 2 |

*Sketchy Ripper*, Power 0, est la seconde Unit du 2 / 1 : elle peut attaquer et ne vole rien. *Meredith Stout*, montée à 10 par *Cyberpsychosis*, fait deux des 4 vols du rang 3, tous faits ce tour-là.

**Les neuf chaînes écrites vont du tour 1 au tour 4** : chacune gagne 2 Units et 2 vols possibles par partie, et l'adversaire 0 au rang 0, 2 au rang 1.

**La vérification** : les deux parties font 49 de Power jouée, 59 €$, 17 de Power vaincue et 7 Gigs, ce que `measures` de cette campagne rend.

<a id="exemple-chaines"></a>
### Ses chaînes

**Tous les liens du deck étudié**, avec le pas de la trace qui les fonde :

| Partie | Lien | Forme | Tours |
|---|---|---|---|
| rang 0 | *Zetatech* → *River Ward* | posée sur lui, pas 167 | 4, 1 |
| rang 1 | *Mantis Blades* → *River Ward* | posée sur lui, pas 15 | 1, 1 |
| | deux *Zetatech*, puis *Mantis Blades* → *River Ward* | posées sur lui, pas 159, 160 et 179 | 4, 1 |
| | *Live with the Aftermath* → *Royce* | ciblé, vaincu, pas 286 | 5, 3 |
| | *Mantis Blades* → *River Ward* | posée sur lui, pas 320 : [quatre tours d'écart](#en-place), aucune chaîne | 5, 1 |
| | *Live with the Aftermath* → *Dexter* | ciblé, vaincu, pas 404 | 6, 5 |
| | *River Ward* activé → les deux *Zetatech* | déclenchées par lui, pas 425 et 434 | 6, 4 |

**Elles font 1 chaîne au rang 0 et 12 au rang 1, dont 1 dans les deux, soit 12 lignes** : 5 de deux cartes, 4 de trois et 3 de quatre.

| Chaîne | Rang 0 | Rang 1 : fenêtre, value | Total | Était une combo |
|---|---|---|---:|---|
| `River Ward → Zetatech` | tours 1 à 4, +15 | tours 1 à 4, +23 | 38 | oui |
| `River Ward → Mantis Blades` | — | tours 1 à 4, +23 | 23 | oui |
| les sept branches de trois et quatre cartes de *River Ward* | — | tours 1 à 4, +23 chacune | 23 | oui |
| `Royce → Live with the Aftermath` | — | tours 3 à 5, 0 | 0 | **non** : l'index ne les lie pas |
| `Zetatech → River Ward` | — | tours 4 à 6, −19 | −19 | oui |
| `Dexter → Live with the Aftermath` | — | tours 5 à 6, −32 | −32 | oui ; la combo comptait le tour 5 seul, −23, où il vise *Royce* |

Les neuf premières sont écrites, toutes dans l'arbre de *River Ward* ; les trois dernières, sans value, vont dans `others`. **`River Ward → Zetatech` a ouvert [l'arbre de *Dexter*](#ouvre)**, comme les trois autres branches qui finissent par la seconde *Zetatech*.

**L'adversaire en a 5**, toutes dans l'arbre de *Jackie Welles*, que chaque première Unit bleue du tour déclenche. Aucune n'a de value, donc aucune n'est écrite :

```text
Jackie Welles, tour 3 du rang 0
├─ Jacked-In Voodoo Boy             −7
│  └─ Maman Brigitte               −26
│     └─ Maman Brigitte            −33
└─ Maman Brigitte                  −26, et −11 au rang 1
   └─ Maman Brigitte               −33
```

<a id="ce-qui-n-en-est-plus"></a>
**Ce que l'ancienne définition comptait, et qui n'en est plus** :

| | Combos jouées | Encore des chaînes, par leurs cartes | Combos écrites | Encore des chaînes |
|---|---:|---:|---:|---:|
| `deck` | 54 | 11 | 21 | 9 |
| `opponent` | 649 | 5 | 22 | 0 |

- **La première du classement, `6th Street → Zetatech`, disparaît**, avec tout ce qui commence par *6th Street Recruits* : la seule chose qu'elle fait est de réagir au vol d'un d6, qui n'est jamais venu.
- **Les 22 écrites de l'adversaire** sont *Alt Cunningham* et *Hanako* activées à chaque tour, à côté d'autres cartes.
- `River Ward → Meredith`, `Royce → Zetatech`, `Zetatech → Zetatech` : jouées à la suite, sans rien se faire.

<a id="rang-3"></a>
**La partie de rang 3** est la quatrième de la même campagne, avec `"seeds": 4` : ses rangs 0 et 1 sont les mêmes. Gagnée. Elle est dans [`chains-example.json`](chains-example.json) avec `"counted": false` : ses faits y sont, ses chaînes ne sont dans aucune ligne.
Ce que le deck étudié y joue, et ses liens :

| Tour | Cartes, dans l'ordre de jeu | Avance | Adversaire | Liens |
|---|---|---:|---:|---|
| 1 | *River Ward* appelé, *River Ward* activé, *Zetatech* | −5 | 0 | *Zetatech* jouée par l'activation, posée sur *River Ward* |
| 2 | *Viktor Vektor* appelé, *Meredith Stout* | 10 | 17 | |
| 3 | *Adam Smasher* appelé, *6th Street Recruits*, *River Ward* activé, *Zetatech* | 12 | 15 | la seconde *Zetatech* jouée par l'activation, posée sur *Meredith* ; la première déclenchée |
| 4 | *Royce*, *River Ward* activé, *Mandibular Upgrade* | 27 | 8 | *Zetatech* déclenchée ; *Mandibular Upgrade* posée sur *River Ward* |
| 5 | *Johnny Silverhand*, *River Ward* activé | 46 | 14 | *Zetatech* déclenchée, trop loin du tour 1 |
| 6 | *Secondhand Bombus*, *Dexter*, *River Ward* activé, *Cyberpsychosis* | 77 | −1 | trois, trop loin de l'autre carte |

**Le fichier** : `games` porte, pour chaque partie et chaque siège, ses tours (`lead`, l'avance ; les quatre mesures ; `plays`), ses liens (`from` et `to`, les rangs des cartes dans la partie ; `turn`, le tour du siège où le fait a lieu ; `step`, le pas de la trace) et
`brought`, les cartes qu'un effet a mises en main et qui ont été jouées. `combos` est la partie de la synthèse, pour une limite de 20. **Le moteur retrouve les deux** : chaque lien, au pas où il a lieu, et chaque ligne, sans un de plus ni de moins (`ChainsExampleTest`). Le même test refait `combos` depuis les faits seuls, et les combos d'avant par les paires que PHP envoyait.

<a id="exemple-combos"></a>
### Les combos que le moteur en comptait au format `2.0`

**Ses combos** : 7 dans le rang 0, 52 dans le rang 1, dont 5 dans les deux, soit 54 lignes : 14 de deux cartes, 20 de trois et 20 de quatre. Les 14 de deux cartes, dans l'ordre de leur value totale :

| Combo | Rang 0 : fenêtre, value | Rang 1 : fenêtre, value | Total | Un lien |
|---|---|---|---:|---|
| `6th Street → Zetatech` | tours 2 à 4, +10 | tours 2 à 4, +33 | 43 | `gig:different_values` |
| `River Ward → Zetatech` | tours 1 à 4, +15 | tours 1 à 4, +23 | 38 | `type:gear_equipped` |
| `Royce → Zetatech` | tours 3 à 4, +7 | tours 3 à 4, +23 | 30 | `gig:street_cred` |
| `River Ward → Mantis Blades` | — | tours 1 à 4, +23 | 23 | `type:gear_equipped` |
| `River Ward → Meredith` | tours 1 à 4, +15 | — | 15 | `zone:trash` |
| `Zetatech → Zetatech` | — | tour 4, +13 | 13 | `gig:different_values` |
| `6th Street → Dexter` | — | tours 2 à 5, +10 | 10 | `gig:street_cred` |
| `6th Street → Royce` | tours 2 à 3, −15 | tours 2 à 3, +20 | 5 | `gig:street_cred` |
| `Royce → Dexter` | — | tours 3 à 5, 0 | 0 | `gig:street_cred` |
| `Live with the Aftermath → River Ward` | — | tour 6, −9 | −9 | `event:defeated` |
| `Zetatech → Dexter` | — | tours 4 à 5, −10 | −10 | `gig:street_cred` |
| `Mantis Blades → River Ward` | — | tours 4 à 6, −19 | −19 | `type:gear_equipped` |
| `Zetatech → River Ward` | — | tours 4 à 6, −19 | −19 | `type:gear_equipped` |
| `Dexter → Live with the Aftermath` | — | tour 5, −23 | −23 | `event:defeated` |

- **`Zetatech → Zetatech` et `Dexter → Live with the Aftermath` tiennent en un tour**, écart 0. `Mantis Blades → Zetatech` n'est pas une combo : ces deux Gears ne sont pas liés.
- **`6th Street → Royce`** coûte dans la partie gagnée et rapporte dans la partie perdue : au rang 0, l'adversaire a gagné trois cartes et un Gig de plus que la règle pendant ses tours 2 et 3. Une value n'est pas une victoire.
- *Johnny Silverhand* et *Secondhand Bombus*, au tour 5 du rang 0, ne sont liés à rien de ce qui précède : ils ne sont dans aucune combo.

**`River Ward → Zetatech`** s'additionne ainsi :

| | Rang 0 | Rang 1 | `total` | `inWins` |
|---|---:|---:|---:|---:|
| `value` | (25 − 0) − (10 − 0) | (40 − 0) − (17 − 0) | 38 | 15 |
| `startTurn` | 1 | 1 | 2 | 1 |
| `gap` | 4 − 1 | 4 − 1 | 6 | 3 |
| `powerPlayed` | 0 + 6 + 4 + 7 | 2 + 6 + 4 + 6 | 35 | 17 |
| `eddiesSpent` | 1 + 5 + 6 + 6 | 2 + 5 + 6 + 7 | 38 | 18 |
| `rivalPowerDefeated` | 0 + 0 + 2 + 0 | 0 + 0 + 0 + 0 | 2 | 2 |
| `gigsStolen` | 0 + 0 + 0 + 2 | 0 + 0 + 1 + 2 | 5 | 2 |

```json
{"cards": ["river-ward-detective-on-the-hunt", "zetatech-faceplate"], "games": 2, "wins": 1, "value": {"total": 38, "inWins": 15},
 "startTurn": {"total": 2, "inWins": 1}, "gap": {"total": 6, "inWins": 3}, "powerPlayed": {"total": 35, "inWins": 17},
 "eddiesSpent": {"total": 38, "inWins": 18}, "rivalPowerDefeated": {"total": 2, "inWins": 2}, "gigsStolen": {"total": 5, "inWins": 2},
 "opponentLists": 1, "examples": [0, 1],
 "ways": {"distinct": 2, "most": [
   {"turns": [["mantis-blades", "river-ward-detective-on-the-hunt"], ["6th-street-recruits", "viktor-vektor-sit-down-and-relax"],
              ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"],
              ["mantis-blades", "sketchy-ripper", "zetatech-faceplate", "zetatech-faceplate"]], "games": 1, "wins": 0},
   {"turns": [["river-ward-detective-on-the-hunt"], ["6th-street-recruits", "viktor-vektor-sit-down-and-relax"],
              ["adam-smasher-ender-of-legends", "royce-don-t-call-me-simon"],
              ["meredith-stout-stone-cold-corpo", "zetatech-faceplate"]], "games": 1, "wins": 1}]}}
```

Value moyenne : 38 / 2 = +19, presque quatre tours d'avance. Écart moyen : 6 / 2 = 3 tours. Power jouée par tour : 35 / (6 + 2) = 4,4.

[`combos-example.json`](combos-example.json) porte la partie entière, pour les deux sièges, **avec une limite de 20 et non [celle d'une campagne](#limite)**, et les suites hors du graphe demandées, telle que `campaign-format-2-0.json` la garde sous `native/cyberpunk/tests/` :
le fichier reste lisible, à 56 Ko, et montre ce que la limite écarte et les débuts qu'elle fait ajouter. Les suites jouées, et celles qui sont écrites, débuts compris :

| | Combos jouées | Écrites | Hors du graphe, jouées | Écrites |
|---|---:|---:|---:|---:|
| `deck` | 54 | 21, dont 1 début | 372 | 25, dont 5 débuts |
| `opponent` | 649 | 22, dont 2 débuts | 86 | 21, dont 1 début |

Le début ajouté chez les combos du deck étudié est `6th Street → Royce`, à +5 : 27 combos ont une value positive, il n'est pas dans les vingt premières, et il est là pour `6th Street → Royce → Zetatech`. Hors du graphe, le début
ajouté chez l'adversaire est sans value : il ne serait pas écrit pour lui-même. L'adversaire gagne le rang 1, donc ses `wins` y sont. Aucune des deux
parties n'a de tour vide, de carte jouée par un effet, de réaction, ni de fin pendant un tour. `baseline` ne réagit jamais ([ADR 0693](../../../../../docs/adr/0693-baseline-joue-la-premiere-action-legale-dans-un-ordre-ecrit.md)) : ses campagnes n'ont aucun play du tour adverse.

<a id="a-ecrire"></a>
<a id="gardes"></a>
## Comment elle se compte, et ce qui la tient

- **Le moteur** : `native/cyberpunk/src/count/plays.rs` garde de chaque partie, pour chaque propre tour des deux sièges, ses cartes dans [l'ordre de jeu](#ordre), combien l'ont été pendant le tour adverse d'avant, ses quatre relevés et ses quatre mesures,
  [le tour coupé par la fin](#moments) compris ; `count/links.rs` y relève [les liens](#releve) ; `campaign/combos/` en fait les chaînes. La partie [`values`](synthesis.md#values) n'y gagne rien : le tour coupé n'y est pas.
- **PHP envoie ce que le service n'a pas** ([la requête](http.md#combos), `Simulation/Combos/CombosAsked`) : l'échelle, les points et ce que la règle donne à chaque tour, qui ne sont écrits que dans [`values.json`](../../Resources/Values/values.json). **Pas les liens** : ils viennent de la partie. Ce fichier entre donc
  dans ce qui peut faire [qu'une campagne se rejoue autrement](campaign.md#lancer), l'index des interactions non.
- **La limite est un paramètre de la requête** : [`combos.limit`](native-config.md#clefs), telle que la campagne l'a recopiée, 20 dans [l'exemple](#exemple). Le plafond est celui du réglage ; la requête n'en a pas.

<a id="releve"></a>
### Le relevé des liens

**Il observe la partie et ne décide rien** : aucun pas ni aucune réponse ne le lit, et une partie est la même à l'octet, regardée ou non. **Les tirages de `mcts` ne relèvent rien** : ils ne passent pas par lui, et il ne voit que les pas de la partie jouée.

Ce que le contrat ne disait pas, et que le moteur a dû trancher *(proposé, [à valider par Raulnet](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#lectures))* :

| Le cas | Ce que le moteur en fait |
|---|---|
| une instruction qui échoue ou ne trouve rien à toucher | elle ne s'est pas exécutée : elle ne lie rien. La suivante du même effet peut lier |
| un Gear déjà en jeu qu'un effet déplace sur un autre porteur | aucun lien `equipped` : la forme est celle d'un Gear joué |
| une Unit que l'effet autorise à attaquer ou à être utilisée | `targeted`, comme une carte bonifiée |
| une capacité déclenchée par une carte qu'un effet incline ou vainc | `triggered`, depuis la carte de cet effet |
| un vol, un jet ou un combat causé par un effet, un effet de remplacement | aucun lien `triggered` ; ce que la capacité touche ensuite reste `targeted` |
| un déclencheur créé (« à la fin de ce tour… ») | il agit au nom de la carte qui l'a créé, sans lien `triggered` |
| une carte rejouée, ou jouée en Go Solo | son nouveau play : ce qui suit va à lui |
| les Gears que porte une Legend jouée du Legends area | un lien `equipped` de chacun vers ce nouveau play |
| une carte jouée pendant le tour adverse | un play, [rangé au propre tour suivant](#tour) ([ADR 0939](../../../../../docs/adr/0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md)) ; aucun si la partie finit avant |
| un fait du tour adverse dont l'une des deux cartes y est jouée | au tour suivant du siège, où elle est rangée : à l'heure |
| un fait du tour adverse entre deux cartes jouées avant lui | au tour suivant du siège aussi, donc [trop tard](#grace-a-elle) pour une chaîne |
| un {Blocker} | aucun play : il ne joue rien et n'agit sur aucune carte du siège ; c'est [un counter](counters.md#blocker) |
| le même fait répété entre les deux mêmes plays | un seul lien, le premier |
| deux liens de même forme entre deux cartes, un dans chaque sens | les deux, celui de la première carte d'abord |

**Rejouer une partie les montre** : [`make cyberpunk-campaign-game`](campaign.md#le-rang) avec `TRACE=1` écrit `links` à côté du pas qui les fonde, et `brought` à côté de celui qui met une carte en main, que la campagne demande `combos` ou non. `late: true` dit un lien trop tardif pour une chaîne, `rival: true` une carte jouée pendant le tour adverse qui précède son `turn`. **Dans la synthèse, seules [les issues](#noeud-adverse) le disent** ; une ligne de `suites` compte ces plays au tour où ils se rangent.

**La garde** ([`SynthesisCombos`](../../Simulation/SynthesisCombos.php)) refuse une synthèse où :

- `combos` est écrite sans être demandée, demandée et pas écrite, ou écrite dans la forme d'un format d'avant ;
- une ligne n'est pas dans l'ordre de `cards` puis de `links`, a plus de victoires que de parties, ou plus de parties que la position ;
- une carte après la première n'a de lien avec aucune carte d'avant, un lien mène d'une carte à elle-même ou hors de la ligne, ou ses liens ne sont pas dans leur ordre ;
- un début, cherché par ses cartes et ses liens, manque ou a moins de parties qu'une de ses dérives ;
- `opens` compte plus de parties ou de victoires que la ligne ;
- une chaîne au-delà des `limit` premières, ou sans value, n'est le début d'aucune autre ; ou une value positive est écartée alors qu'il reste des places ;
- `gap.total` dépasse `3 × games`, ou `examples` n'est pas fait des trois premiers rangs, croissants ;
- les façons sont plus nombreuses que les parties, un tour vide en ouvre ou en ferme une, ou une façon ne contient pas les cartes de sa chaîne dans des tours qui se suivent.

<a id="gardes-issues"></a>
**Celle des issues** ([`SynthesisStarts`](../../Simulation/SynthesisStarts.php)) refuse une synthèse où :

- `starts` est écrite sans être demandée, ou demandée et pas écrite ;
- elle n'a pas une ligne par début d'une chaîne écrite, racine comprise, et aucune autre ;
- les issues d'un début ne font pas ses parties et ses victoires, ou celles-ci ne sont pas celles de sa ligne dans `suites` ;
- une chaîne écrite n'a pas les parties et les victoires de sa ligne de `followed` et de ses lignes de `then` [additionnées](#ensuite) ;
- `then` ou `rivalTurn` compte plus que sa ligne, ou `then` nomme la branche de sa propre ligne ;
- un lien d'une branche ne touche pas sa carte, ou ses liens ne sont pas dans leur ordre.

<a id="gardes-contre"></a>
**Celle du contre** ([`SynthesisRivalPlays`](../../Simulation/SynthesisRivalPlays.php)) refuse une synthèse où :

- `counter` manque à une issue alors qu'il est demandé, ou y est sans l'être ;
- `none` dépasse les parties de l'issue, ou ses cartes ne couvrent pas les autres : une issue sans carte adverse le dit ;
- une carte a plus de parties que celles où l'adversaire a joué, ou une marque plus que sa carte ;
- une marque a réduit moins de 1 par partie.

<a id="gardes-nommes"></a>
**Celle des plays nommés** ([`SynthesisNamedPlays`](../../Simulation/SynthesisNamedPlays.php)) refuse une synthèse où :

- un play nommé n'a pas sa ligne marquée du côté du deck étudié, à l'une des positions, ou une ligne est marquée sans être nommée ;
- une ligne ou un début est à zéro partie sans être un play nommé ni un de ses débuts ;
- une ligne à zéro partie compte quelque chose, ou n'a pas zéro liste adverse.

<a id="gardes-parcours"></a>
**Celle du parcours** ([`SynthesisJourneys`](../../Simulation/SynthesisJourneys.php)) refuse une synthèse où :

- `journeys` manque à un siège alors qu'il est demandé, ou est là sans l'être ;
- `named` n'est pas le nombre de plays nommés, ou un pas n'est le pool et l'intention d'aucun d'eux ;
- un parcours n'a pas la ligne de son début, en a plus de parties, ou répète un pas ;
- les trois issues d'une ligne ne font pas ses parties ;
- les lignes d'un pas et `none` font plus de parties que la position, ou moins quand rien n'est coupé.

<a id="gardes-suite"></a>
**Celle de la suite d'un BREAK** ([`SynthesisAfter`](../../Simulation/SynthesisAfter.php)) refuse une synthèse où :

- `after` manque à un `interrupted` d'au moins une partie alors qu'elle est demandée, ou est là sans l'être ;
- l'un des deux faits, avec les parties où il n'a pas eu lieu, ne fait pas à lui seul toutes les parties interrompues ;
- les écarts d'une ligne ne font pas ses parties et ses victoires ;
- un nouveau plan n'est le pas d'aucun play nommé, ou est un pas de l'ancien ;
- sur un parcours, `followed` et `opened` ensemble n'ont pas les parties de la ligne plus longue d'un pas, quand elle est écrite ;
- `card` manque à `left`, ou est là avec `start` ;
- un pont a plus de parties que son retour, ou `afterOpened` plus que celles où il n'est pas vide.

<a id="gardes-units"></a>
**Celle des Units** ([`SynthesisUnits`](../../Simulation/SynthesisUnits.php)) refuse une synthèse où :

- une de leurs clefs manque à une chaîne, à un tour des values ou à un counter alors que `units` est demandée, ou y est sans l'être ;
- les vols possibles d'un tour ne peuvent pas venir de cette Power et de ce nombre d'Units ;
- un counter a retiré plus de vols que de Power, ou une chaîne sans partie a gagné quelque chose.

<a id="gardes-gains"></a>
**Celle de ce qu'une chaîne rapporte** ([`SynthesisGains`](../../Simulation/SynthesisGains.php)) refuse une synthèse où :

- une chaîne n'a pas [les huit sommes](#gains) alors que `gains` est demandée, ou en a sans qu'elle le soit ;
- elle n'en a qu'une partie : les huit, ou aucune ;
- pesées par `points`, elles ne redonnent pas [sa value](#gains-garde), sur toutes les parties ou dans les victoires ;
- une chaîne sans partie a gagné quelque chose.

Elle ne relit pas les faits. **L'exemple tient le reste** : `ChainsExampleTest` compare ce que le moteur relève et ce qu'il compte à [`chains-example.json`](chains-example.json), et `CombosExampleTest` la requête à celle que PHP envoie.

<a id="memoire"></a>
### La mémoire : tout compter avant de couper

**Classer par value demande de tout compter avant de couper** : une suite peu jouée peut monter, donc rien ne s'écarte en route. Les façons, elles, seraient jusqu'à 719 000 par siège en 2 000 parties. Le moteur
passe donc deux fois sur les parties, une fois qu'elles sont toutes jouées :

1. **un premier passage** ne garde de chaque chaîne que sa value totale et ses parties, soit 32 octets ;
2. **la coupe**, une seule fois, sur le compte entier : les `limit` premières, sans trier les autres, puis leurs débuts ;
3. **un second passage** compte tout des seules chaînes gardées, dont leurs façons.

**[Les issues](#issues) ajoutent un passage entre les deux**, quand elles sont demandées : la coupe dit quels débuts lire, et chacun se lit sur toutes les cartes liées de chaque partie. Rien n'y est tenu par partie : ce qui grandit est le nombre de branches différentes, environ 100 octets par ligne de `followed` et 80 par ligne de `then`.

Seuls les tours joués, leurs liens et les cartes mises en main s'accumulent avec les parties, et rien ne les borne. Une partie y tient en 40 octets, plus 28 par tour, 2 par carte jouée, 6 par lien fait à temps et 10 par carte mise en main, à quoi [les counters](counters.md#memoire) demandés ajoutent 0,1 à 0,2 Ko, et [le contre](#contre) 0,2 à 0,3 Ko, 8 octets par play et par {Blocker} utilisé des deux sièges. [Les Units et les vols possibles](#units) demandés ajoutent 4 octets par tour, 40 à 50 par partie ; [ce qu'une chaîne rapporte](#gains), 8 octets par tour. **Ce que cela coûte n'est pas mesuré** ([les commandes](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#mesurer)). Les nombres qui suivent sont ceux du format `2.0`, où une partie gardait environ 3 Ko, à 8 fils, suites hors du graphe comptées, une signature et une position, *yyr_river* contre *hanako_control_bbg* en `baseline` :

| Parties | Sans `combos` | Avec | Mémoire la plus haute, avec |
|---:|---:|---:|---:|
| 2 000 | 1,8 s | 2,1 s | 29 Mo |
| 20 000 | 20,2 s | 23,0 s | 98 Mo |
| 200 000 | 196 s | 269 s | 638 Mo |

**Par le calcul, une partie de l'exemple tient en 0,4 à 0,5 Ko** depuis les chaînes, six fois moins : un million en demanderait environ 0,5 Go, le double le temps de réunir les fils. Les 4 octets par tour qu'ajoute la 2.1 y sont, 40 à 50 par partie. [À mesurer](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md#mesurer).

**Un million de parties demandaient environ 3 Go** au format `2.0`, par extrapolation ; le total compte, pas sa répartition en signatures. Dans PHP, c'est [la taille de la synthèse](speed.md#taille-combos) qui borne, et elle suit les signatures.

<a id="a-venir"></a>
## Lire une chaîne à travers les decks

« Quels decks y ont accès, lesquels l'ont jouée, avec quel résultat » est une lecture de plusieurs campagnes, pas une part de la synthèse. [L'API du livre](../playbook/README.md#a-travers) la sert pour les chaînes
qui sont au livre : une entrée par liste, avec ses Legends et l'une de quatre réponses, pesée, aucune ligne écrite, écartée, pas d'accès.
