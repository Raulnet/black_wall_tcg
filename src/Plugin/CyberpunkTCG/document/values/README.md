# Les values de Cyberpunk TCG — première déclaration

> **Écrite pour être corrigée.** Née le 2026-12-26 avec la fiche
> [E16/0.1](../../../../../docs/tasks/cyberpunk/E16-values/0.1-les-documents-des-values.md). La théorie, le vocabulaire et
> la façon de lire une courbe sont dans [`docs/VALUES.md`](../../../../../docs/VALUES.md) ; à lire d'abord.
>
> Une campagne en rend [les relevés bruts](../engine/synthesis.md#values), additionnés ; [la lecture](#lecture) en tire les pourcentages et
> les courbes, et [l'étude de neuf listes](../study/values/README.md) les publie.

| Ce qui a été lu | Version |
|---|---|
| le règlement, [`RULE_Cyberpunk_TCG_EN_2026.md`](../RULE_Cyberpunk_TCG_EN_2026.md) | révision **« NOV 17, 2026 »** |
| la FAQ officielle, [`FAQ_Cyberpunk_TCG_EN.md`](../FAQ_Cyberpunk_TCG_EN.md) | « NOVEMBER 9, 2026 » |
| les cartes, `native/cyberpunk/data/cards.json` | celles du corpus suivi ; [la dérivation](#conversions) dit la version du CardAst lue |

**Chaque numéro ci-dessous est une adresse dans cette révision-là.** À la prochaine, c'est le texte de la règle qu'il
faudra retrouver, pas le numéro. `make rules-check GAME=cyberpunk` le fait : il rougit quand une règle citée ici a changé
de numéro, ou de texte ([la garde](../../../../../tools/rules/cyberpunk/README.md#values)).

**D'où viennent les tables.** Les ressources, les défauts, les taux et les values nommées sont aussi des données, dans
[`Resources/Values/values.json`](../../Resources/Values/values.json) ([son schéma](../../Resources/Schema/Values.schema.json)) :
les mêmes phrases, les mêmes règles, les mêmes nombres, plus les lignes de base en formule et l'empreinte de chaque règle.
Ce document et ce fichier se corrigent **ensemble** ; un test compare les deux ligne par ligne et recalcule chaque table
par tour depuis les formules. Les cartes, elles, sont [dérivées de leur CardAst](#conversions), jamais écrites ici.

Un **tour** est ici un tour du joueur mesuré (son 1er, son 2e…), noté `t`. Les choix de la synthèse d'une campagne,
eux, comptent les tours des deux joueurs ensemble : [la conversion](../engine/synthesis.md#le-tour).

<a id="ressources"></a>
## 1. Les ressources

| Ressource | Rôle | Comment elle se renouvelle | Qui la voit | Règles |
|---|---|---|---|---|
| **la main** | les cartes qu'on peut jouer ou vendre | 6 cartes au départ, puis 1 par tour ; pas de limite de taille | le contenu est caché, le nombre est public | 7.9.1, 8.6.4, 5.4.2, 5.4.4, 5.4.5 |
| **le deck** | la réserve de cartes | jamais : 40 à 50 cartes, qui ne font que descendre, sauf quand un effet en remet | l'ordre et le contenu sont cachés, le nombre est public | 7.3.2, 5.5.2, 5.5.5 |
| **les €$** | **la ressource de paiement** | tout se redresse au début de son tour | le nombre de cartes est public, leur face cachée ne l'est pas | 11.11.1, 8.6.3, 5.7.4, 5.7.4.1, 5.8.3, 5.8.3.1 |
| **la Power au field** | attaquer, voler, se battre | rien ne l'apporte sans carte ; une Unit reste jusqu'à ce que quelque chose l'enlève | publique | 3.17.1, 3.17.2, 5.6.3 |
| **les Gigs** | **la piste de victoire** : 7 font gagner | 1 par tour depuis la zone de fixer, qui en porte 6 | publics | 7.8.1, 8.6.5, 1.10, 5.11.2, 5.12.2 |

**Les €$ ont deux sources**, et elles ne se comportent pas pareil :

| Source | Ce qu'elle paie | Comment on en gagne | Comment on en perd |
|---|---|---|---|
| **une Legend** de la zone des Legends | 1 €$, face cachée ou face visible (5.7.2) | jamais : 3 au départ (7.3, 7.7.3) | elle part au field (5.7.5), ou elle est face visible **sans Sell Tag** (5.7.2.2) |
| **un Eddie** | 1 €$ (5.8.1.3) | on vend une carte (5.8.2) ; pas de maximum (5.8.2.1) | aucune règle n'en retire |

Une Legend n'est pas un Eddie et ne peut pas le devenir (5.7.2.1) : une carte qui redresse « 1 Eddie » ne redresse pas une
Legend.

**Pas retenus comme ressources** ([Q1](#q1), tranché : aucune des trois, le modèle évoluera au besoin) : la **Street Cred**, qui est la somme des valeurs des Gigs
(11.2.1) et sert de condition ; le **trash**, que des cartes savent rejouer ; les **Legends** elles-mêmes, qui ont aussi
des effets et un appel par tour.

<a id="defauts"></a>
## 2. Les défauts, et les cartes qui les modulent

Une règle est écrite ici comme un **défaut** : ce qui arrive quand aucune carte ne dit autre chose. Le règlement pose
lui-même ce principe : le texte d'une carte passe avant la règle (2.5), et « ne peut pas » passe avant « peut » (2.6).

La dernière colonne est le nom du défaut, stable quand un numéro de règle ne l'est pas. **Les cartes qui le modulent sont sous ce nom dans
[`cards.md`](cards.md), généré** : [comment elles y viennent](#conversions).

<a id="defauts-paiement"></a>
### Payer

| Le défaut | Règles | Son nom |
|---|---|---|
| **Vendre** : une fois par tour, une carte de la main **qui porte un Sell Tag** devient un Eddie, prêt tout de suite | 8.11, 8.11.1, 11.12.1.1, 11.12.2 | [`sell_for_turn`](cards.md#defauts) |
| **Une Legend paie 1 €$** par tour depuis sa zone | 5.7.2, 8.6.3 | [`legend_pays`](cards.md#defauts) |
| **Une Legend face visible sans Sell Tag ne paie plus** | 5.7.2.2, 3.12.2 | [`face_up_legend_without_sell_tag`](cards.md#defauts) |
| **Une Legend épuisée pour son effet n'a pas payé** : on l'épuise pour l'un ou pour l'autre | 11.19.1, 11.19.2 | [`legend_spent_for_its_effect`](cards.md#defauts) |
| **Un Eddie paie 1 €$** par tour | 5.8.1.3, 8.6.3 | [`eddie_pays`](cards.md#defauts) |
| **Le premier joueur** commence avec 2 Legends épuisées, qui ne se redressent pas à son premier tour | 7.7.4 | [`first_player_legends`](cards.md#defauts) |

**Le moment compte.** Un €$ redressé **à la fin** de son tour ne sert que pendant le tour adverse, pour une réaction : appeler une
Legend (9.8) ou utiliser un effet {Quick} (9.10). Au début du tour suivant, tout se serait redressé de toute façon (8.6.3). Un €$ redressé
**pendant** le tour, lui, paie tout de suite. L'artefact les sépare par leur déclencheur : `end_of_your_turn`, ou un autre.

**Une vente faite par un effet** n'est pas la vente du tour : elle ne compte pas dans la limite (5.8.2.3) et ne demande pas de Sell Tag
(11.12.2.1).

<a id="defauts-cartes"></a>
### Jouer une carte

| Le défaut | Règles | Son nom |
|---|---|---|
| **Jouer une carte coûte son coût** en €$ | 3.11.1, 11.7.1 | [`play_cost`](cards.md#defauts) |
| **Une réduction ne descend pas sous 1 €$** ; « for free » ne paie rien | 11.11.3, 11.11.4 | [`cost_reduction_floor`](cards.md#defauts) |
| **On joue depuis sa main** | 11.7.2 | [`play_from_hand`](cards.md#defauts) |
| **Un Program joué part au trash** | 4.14 | [`program_to_trash`](cards.md#defauts) |
| **Activer un effet coûte son coût d'activation** | 11.1.1.2, 10.19.2 | [`activation_cost`](cards.md#defauts) |
| **Appeler une Legend coûte 1 €$**, une fois par tour, y compris pendant le tour adverse | 11.14.1, 5.7.3, 8.12.2 | [`call_a_legend`](cards.md#defauts) |
| **Une Legend part au field en payant son coût** : elle devient une Unit et cesse de payer 1 €$. Quitter ensuite le field l'enlève de la partie, sauf vers la zone des Legends | 4.5, 5.7.5, 4.4, 4.4.1 | [`legend_to_field`](cards.md#defauts) |

Une Legend rejoint le field par {Go Solo}, prête et capable d'attaquer (11.29.1). Une Legend au coût nul ne le peut pas (4.5.3).

<a id="defauts-pioche"></a>
### La main et le deck

| Le défaut | Règles | Son nom |
|---|---|---|
| **Main de départ de 6 cartes**, un mulligan au plus | 7.9.1, 7.9.2 | [`opening_hand`](cards.md#defauts) |
| **Piocher 1 carte** au début de son tour | 8.6.4 | [`draw_for_turn`](cards.md#defauts) |
| **Rien ne fait défausser** : la main n'a pas de limite | 5.4.5 | [`no_hand_limit`](cards.md#defauts) |
| **Devoir piocher dans un deck vide fait perdre** | 1.14, 8.6.4.1, 11.8.2.3 | [`empty_deck_loses`](cards.md#defauts) |

Piocher en plus, ou ajouter une carte à la main, ne change pas la pioche du début du tour : cela s'y ajoute. De même, aucune carte ne change
la défaite sur un deck vide ; `cards.md` range sous ce défaut celles qui le vident plus vite.

<a id="defauts-field"></a>
### La Power, l'attaque et le combat

| Le défaut | Règles | Son nom |
|---|---|---|
| **La Power d'une Unit** est l'imprimée, plus celle de ses Gears, plus les effets en cours | 3.17.2, 3.17.3.1 | [`unit_power`](cards.md#defauts) |
| **Une Unit n'attaque pas le tour où elle entre** (Lag) | 4.7, 11.3.1.1, 11.3.2 | [`lag`](cards.md#defauts) |
| **Attaquer épuise l'Unit** ; elle se redresse au début de son tour | 9.3.3, 8.6.3 | [`attack_spends`](cards.md#defauts) |
| **On attaque une Unit épuisée ou la zone de Gigs** | 9.3.2.1, 9.3.2.2 | [`attack_targets`](cards.md#defauts) |
| **Attaquer est un choix** | 8.4.2, 9.2 | [`attack_is_optional`](cards.md#defauts) |
| **L'attaque touche la cible choisie** | 9.14 | [`attack_keeps_its_target`](cards.md#defauts) |
| **La Power la plus haute gagne le combat ; le perdant est vaincu**, les deux en cas d'égalité | 11.4.1.1, 11.4.1.3, 11.4.2.3 | [`fight`](cards.md#defauts) |
| **Une Unit reste au field**, sans nombre maximum | 5.6.5, 11.6.1 | [`unit_stays`](cards.md#defauts) |

Une carte change la cible d'une attaque par {Blocker} (11.28.1).

<a id="defauts-gigs"></a>
### Les Gigs et la victoire

| Le défaut | Règles | Son nom |
|---|---|---|
| **Un Gig entre à chaque début de tour**, tant que la zone de fixer en a ; elle en porte 6 | 7.8.1, 8.6.5, 5.10.5 | [`roll_in_a_gig`](cards.md#defauts) |
| **Voler** : une attaque sur la zone de Gigs, jusqu'au bout, prend ⌊Power ÷ 10⌋ + 1 Gigs ; 0 avec une Power de 0 | 9.20.1.1, 9.20.1.2, 11.5.1 | [`steal`](cards.md#defauts) |
| **Un Gig ne change de joueur que par un vol** | 6.8, 11.5.1 | [`gig_changes_player`](cards.md#defauts) |
| **La valeur d'un Gig est celle du dé lancé** ; elle ne compte ni pour la victoire, ni pour payer | 6.3, 8.6.5.2 | [`gig_value`](cards.md#defauts) |
| **7 Gigs au début de son tour** font gagner ; en overtime, à tout moment | 1.10, 1.11 | [`win`](cards.md#defauts) |

**Échanger un Gig contre un autre n'est pas un vol** (6.7, 6.7.2) : le compte de chacun ne bouge pas. Relancer un dé change sa valeur, pas le
compte. Et une carte pourrait écrire une autre façon de gagner ou de perdre (1.12, 1.15) : aucune ne le fait aujourd'hui.

**Le septième Gig vient forcément de l'adversaire.** Un joueur n'apporte que six dés (7.2), et aucune carte n'en ajoute.
La règle seule mène à 6 sur 7 ; il faut voler, et garder.

<a id="taux"></a>
## 3. Les taux que la règle fournit

Ce sont les seuls taux de change dont on dispose pour [lire un bilan](../../../../../docs/VALUES.md#combo). Chacun vaut
par défaut, et dans sa limite.

| On donne | On reçoit | Limite | Règles |
|---|---|---|---|
| 1 carte de la main | 1 Eddie, donc **1 €$ par tour**, dès ce tour | une fois par tour, Sell Tag demandé | 8.11.1, 11.12.1.1 |
| 1 Eddie ou 1 Legend épuisés | 1 €$ | redressés au tour suivant | 5.8.1.3, 5.7.2, 8.6.3 |
| 1 €$ | 1 Legend face visible | une fois par tour | 11.14.1, 11.14.2 |
| 1 attaque d'une Unit de Power 1 à 9 | 1 Gig | si l'attaque arrive au Steal Step | 9.20.1.2 |
| 1 attaque d'une Unit de Power 10 à 19 | 2 Gigs | la même, et si l'adversaire en a 2 | 9.20.1.2, 9.20.1.3 |

**La règle ne donne aucun taux entre une carte et un Gig, ni entre des €$ et de la Power.** On n'en invente pas.

<a id="values"></a>
## 4. Les premières values nommées

Six, dont trois pour les Gigs. **Quatre entrent dans la courbe agrégée**, deux restent au détail. Les noms sont une
proposition.

| Value | Elle répond à | Référence | Dans la courbe agrégée |
|---|---|---|---|
| [`value_resource`](#value-resource) | Combien puis-je payer ? | les règles | **oui** |
| [`value_card`](#value-card) | Combien de cartes ai-je eues ? | les règles | **oui** |
| [`value_power`](#value-power) | Quelle menace ai-je en jeu ? | la moyenne du [pool de son scénario](#scenario) | **oui** |
| [`value_gig`](#value-gig) | Ai-je plus ou moins de Gigs que la règle n'en donne ? | les règles | **oui** |
| [`value_gig_share`](#value-gig-share) | Comment les Gigs sont-ils répartis ? | le total des Gigs en jeu | non, détail |
| [`value_gig_victory`](#value-gig-victory) | À quelle distance suis-je de la victoire ? | 7 Gigs | non, détail |

**Leurs points dans une combo.** La [value d'une combo](../engine/combos.md#chiffrer) se compte dans les relevés des quatre premières : 5 points par €$, par carte et par Gig, 1 par Power
([ADR 0919](../../../../../docs/adr/0919-la-value-d-une-combo-se-compte-en-points-d-avance-l-adversaire-releve-apres-sa-reponse.md)). `values.json` les porte sous `points` ; une value sans `points` n'y entre pas. Ils ne changent
aucune courbe.

**Où lire dans le tour.** **À la fin du tour, jamais au début** ([Q2](#q2)) : on pose son Gig au début, et on voit à la
fin ce qu'on a volé ou perdu. Le moteur relèvera les values des **deux** joueurs à la fin de **chaque** tour de la partie.
La courbe d'un joueur se trace sur les points pris à la fin de son propre tour ; ceux pris à la fin du tour adverse
montrent ce que l'adversaire a défait.

<a id="value-resource"></a>
### `value_resource` — les €$

| | |
|---|---|
| **Mesure** | les €$ que le joueur a pu payer pendant son tour : ceux qu'il a payés, plus ceux qu'il peut encore payer à la fin, **ceux qu'une carte redresse en fin de tour compris** ([Q9](#q9)) |
| **Unité** | €$ |
| **Référence** | la ligne de base des règles, ci-dessous |
| **Hypothèses** | une carte vendue à chaque tour ; les 3 Legends restent dans leur zone et paient ; aucun appel décompté |
| **Portée** | tous les tours, une ligne par position |
| **Ce qu'elle ne dit pas** | si les €$ ont servi. Un deck qui vend toute sa main monte haut et ne joue rien |

La ligne de base, en formule :

```text
€$ de base au tour t = Legends qui paient + cartes vendues
premier joueur, t = 1 : 1 + 1 = 2          (7.7.4 : deux Legends épuisées)
premier joueur, t ≥ 2 : 3 + t
second joueur,  t ≥ 1 : 3 + t
```

| Tour `t` | 1 | 2 | 3 | 4 | 5 | 6 | 7 |
|---|---|---|---|---|---|---|---|
| premier | 2 | 5 | 6 | 7 | 8 | 9 | 10 |
| second | 4 | 5 | 6 | 7 | 8 | 9 | 10 |

C'est la table que [l'analyse de deck](../deck-analyse/game-model.md#budget) publie déjà. **La vente du tour est
comptée** ([Q3](#q3)). Au tour 1 du premier joueur, il a quatre sources de €$ — trois Legends et une carte vendue —, dont
deux épuisées : la ligne vaut **2**, ce qui peut payer.

Les €$ redressés **en fin de tour** font un pic sur la courbe. Ils ne paient que des réactions pendant le tour adverse
(9.8, 9.10) ; leur effet se lit ensuite sur la Power, la sienne ou celle de l'adversaire.

- **Elle passe sous 100 %** quand le joueur ne vend pas à chaque tour, ou envoie une Legend au field.
- **Elle passe au-dessus** quand une carte vend en plus (`sell`) ou redresse pendant le tour (`ready`). Les deux sont
  différents : le premier **reste** aux tours suivants, le second vaut **une fois**.
- **Vendre demande un Sell Tag.** 73 des 74 Units du corpus n'en ont pas ; tous les Programs et tous les Gears en ont
  un. Une main d'Units ne suit donc pas la ligne de base, et ce n'est pas une faute de jeu.

<a id="value-card"></a>
### `value_card` — les cartes

| | |
|---|---|
| **Mesure** | toutes les cartes arrivées en main depuis le début : la main de départ, les pioches, les cartes ajoutées |
| **Unité** | cartes |
| **Référence** | la ligne de base des règles : **6 + t**, aux deux positions |
| **Hypothèses** | le mulligan remplace la main, il n'ajoute rien (7.9.3) |
| **Portée** | tous les tours |
| **Ce qu'elle ne dit pas** | combien de cartes il reste. Elle ne voit pas les défausses |

| Tour `t` | 1 | 2 | 3 | 4 | 5 | 6 | 7 |
|---|---|---|---|---|---|---|---|
| cartes reçues (7.9.1, 8.6.4) | 7 | 8 | 9 | 10 | 11 | 12 | 13 |

Le premier joueur pioche aussi à son premier tour : le texte n'écrit aucune exception
([ADR 0593](../../../../../docs/adr/0593-le-premier-joueur-pioche-a-son-premier-tour.md)).

**Pourquoi pas les cartes en main ?** Parce qu'un joueur qui joue ses cartes vide sa main : la value baisserait quand le
deck fait ce qu'il doit faire. Avec les mêmes hypothèses, la règle seule donne une main de 6 + t − t = **6 cartes** à la
fin de chaque tour, puisqu'on en pioche une et qu'on en vend une. **La taille de la main est une courbe du détail**,
hors de la moyenne ([Q4](#q4)). **Le deck n'a pas de value** : l'indicateur est celle-ci ([Q8](#q8)).

<a id="value-power"></a>
### `value_power` — la Power au field

| | |
|---|---|
| **Mesure** | la somme de la Power (3.17.2) des Units du joueur **que rien n'empêchait d'attaquer pendant le tour**, qu'elles aient attaqué ou non, qu'elles aient eu une cible ou non : celle avec laquelle chacune attaque ou attaquerait, une fois par Unit, Gears compris, Legends au field comprises (4.2.1) ([Q5](#q5)) |
| **Unité** | Power |
| **Référence** | **la moyenne du [pool de son scénario](#scenario)**, celle du deck comprise, au même tour et à la même position |
| **Hypothèses** | **les bonus « this turn » sont comptés** : on prend la Power de l'Unit juste avant que la fin du tour les retire, ou celle qu'elle avait en quittant le field. Un bonus d'un tour fait un pic sur la courbe, et c'est voulu. Ce n'est pas une photo de fin de tour : le moteur note, pendant le tour, quelles Units pouvaient attaquer |
| **Portée** | tous les tours, **après qu'une campagne de référence a été jouée** |
| **Ce qu'elle ne dit pas** | combien de Gigs elle peut voler, ni la Power posée qui attend son tour : une Unit qui ne peut pas attaquer ne compte pas encore |

**Ce qui fait qu'une Unit peut attaquer.** « Prête » au sens de l'orientation ne suffit pas : une Unit entre prête
(5.6.2) et ne peut pas attaquer.

| Carte jouée ce tour | Compte ce tour ? | Règle |
|---|---|---|
| une Unit ordinaire | non : elle entre avec le Lag, qu'elle perd à la fin du tour | 4.7, 11.3.1.1, 11.3.2 |
| une Unit avec {Adrenaline} | oui | 11.27.1 |
| une Legend jouée par {Go Solo} | oui | 11.29.1 |
| les mêmes, face à `maxtac-suppression-team` | non | son texte : « Rival Units can't attack the turn they're played » |

**Ne rien avoir à attaquer n'empêche pas de compter.** L'absence de cible vient de l'adversaire, pas de la carte : au tour 1 du premier
joueur, il n'a ni Gig ni Unit, et une Legend jouée par {Go Solo} compte quand même. Une Unit qui n'attaque qu'un genre de cible, comme
`ruthless-lowlife`, compte de même quand il n'y en a pas.

C'est ce qui sépare deux decks qui posent la même Power : celui qui attaque tout de suite monte un tour plus tôt.

**Deux exemples de bonus, donnés par Raulnet** — deux Legends, dont l'effet se déclenche à leur appel ({Call}) :

| Carte | Son texte | Ce que la value voit |
|---|---|---|
| `dexter-deshawn-off-the-grid` | « Give a friendly Unit +2 power this turn. // Draw 1. » | +2 sur la Power du joueur ce tour-ci, si l'Unit visée peut attaquer : un pic |
| `wakako-okada-peace-and-harmony` | « Give a rival Unit -2 power this turn. // Draw 1. » | −2 sur la Power **de l'adversaire** ce tour-ci : un creux sur sa courbe |

**Un bonus « while attacking » (10.23) compte pour toute Unit qui peut attaquer**, qu'elle attaque ou non :

| Carte | Son texte | Ce que la value voit |
|---|---|---|
| `saburo-arasaka-stubborn-patriarch` | « Friendly ARASAKA Units have +1 power while attacking. » | +1 par Unit ARASAKA qui peut attaquer |
| `saul-bright-stormrider` | « Other friendly Units have +2 power while attacking. » | +2 par autre Unit qui peut attaquer, rien pour lui |

**Un bonus qu'une Unit se donne par son {Attack} compte tant que sa condition est remplie**, qu'elle attaque ou non :

| Carte | Son texte | Ce que la value voit |
|---|---|---|
| `goro-takemura-losing-his-way` | « {Attack} If all friendly Legends are face-up, this Unit has +5 power this turn. » | 4 ; toutes les Legends amies face visible, 9 ; la condition tombée, 4 de nouveau |
| `jackie-welles-ride-or-die-choom` | « {Attack} Give this Unit +2 power this turn for each friendly Gig with an even value. » | 8, et +2 par Gig ami de valeur paire à ce moment |

**La value s'écarte ici de la Power du jeu.** Une fois l'attaque déclarée, le jeu garde « this turn » le bonus reçu (FAQ A104, A130) et n'en ajoute
pas après coup (FAQ A103, A131). La value, elle, additionne et retire au fur et à mesure : Goro joué, 4 ; ses Legends toutes face visible, 9 ; il attaque et
Wakako lui retire 2, 7 ; sa dernière Legend quitte le jeu, 2.

**Deux cartes ne comptent leur bonus {Attack} qu'une fois reçu** : `el-sombrero-n-la-venganza-lenta` demande de payer, et
`sasha-yakovleva-won-t-let-you-down` révèle une carte du deck. Le moteur ne devine ni l'un ni l'autre.

**Il y a donc deux genres de bonus.** Un bonus **systémique** s'applique à toute Unit qu'il vise, ou que l'Unit se donne sous une condition lisible :
il compte. Un bonus **non systémique**, « while fighting » une cible d'un certain genre (`meredith-stout-stone-cold-corpo`, `synapse-burnout`), dépend
de l'Unit combattue : il ne compte pas.

**La Power d'une Unit est la somme de tout ce qu'elle a reçu pendant le tour.** Une Unit de 4 qui reçoit +2, puis −2
d'une réaction adverse, compte 4. Le bonus fait un pic face à un deck qui n'a pas la réponse, et s'annule face à un deck
qui l'a : c'est par domaine adverse que cela se lit.

Un bonus peut donc être négatif, et venir de l'autre joueur : une Legend s'appelle aussi pendant le tour adverse
(8.12.2). Les deux cartes offrent un **choix** entre la Power et une carte : la même carte monte `value_power` ou
`value_card`, selon ce que le joueur prend.

**La règle ne donne aucune Power sans carte** : une ligne de base des règles vaudrait zéro partout. D'où la moyenne.

**Une même somme peut voler plus ou moins.** Deux Units de Power 5 font 10 et volent 1 Gig par attaque, donc 2. Une seule
Unit de Power 10 fait 10 et en vole 2 en une attaque. Dix Units de Power 1 en voleraient 10 (9.20.1.2). Ce que la Power
convertit en Gigs dépend du nombre d'attaquants, pas seulement du total. [Deux relevés à côté](#units) le disent.

<a id="units"></a>
#### À côté d'elle : le nombre d'Units et les vols possibles

**Ce ne sont pas des values**, et aucune ne les lit ([ADR 0952](../../../../../docs/adr/0952-le-nombre-d-units-et-les-vols-possibles-se-relevent-a-cote-de-la-value-qui-ne-change-pas.md)). Une campagne les relève quand elle demande `units`, au même moment et sur les mêmes Units que la Power :

| Relevé | Ce qu'il dit |
|---|---|
| `attackUnits` | combien d'Units font cette Power, une Unit de Power 0 comprise |
| `possibleSteals` | les Gigs qu'elles peuvent voler en un tour : pour chacune, ⌊Power ÷ 10⌋ + 1 (9.20.1.2), et aucun à Power 0 (9.20.1.1) |

| Field qui peut attaquer | Power | Units | Vols possibles |
|---|---:|---:|---:|
| trois Units de 2 | 6 | 3 | 3 |
| une Unit de 9 | 9 | 1 | 1 |
| une Unit de 10 | 10 | 1 | 2 |
| une Unit de 4, une de 0 | 4 | 2 | 1 |

**`possibleSteals` est un plafond.** Il ne lit ni les blockers, ni les Gigs que l'adversaire a encore (9.20.1.3), ni les cartes qui font voler moins ou empêchent de voler. Six vols possibles face à deux Gigs en font deux au plus.

- **Une Unit sous Lag, inclinée depuis avant le tour ou retenue par une interdiction n'y est pas**, comme elle n'est pas dans la Power : le nombre d'Units n'est pas celui des Units posées.
- **La Power est celle du relevé**, bonus du tour compris : deux Power de plus sur une Unit de 8 font un vol possible de plus.
- **À la fin du tour adverse, les deux valent 0**, comme la Power.

<a id="value-gig"></a>
### `value_gig` — les Gigs contre le rythme de la règle

| | |
|---|---|
| **Mesure** | les Gigs du joueur, à la fin de son tour |
| **Unité** | Gigs |
| **Référence** | la ligne de base des règles : **min(t, 6) Gigs**, un par tour tant que la zone de fixer en a (8.6.5, 7.8.1) |
| **Hypothèses** | aucune : aucune carte ne change le nombre de Gigs qui entrent |
| **Portée** | tous les tours ; c'est **la** value des Gigs dans la courbe agrégée ([Q6](#q6)) |
| **Ce qu'elle ne dit pas** | qui tient les Gigs, ni à combien on est de la fin : les deux courbes du détail le disent |

| Tour `t` | 1 | 2 | 3 | 4 | 5 | 6 | 7 |
|---|---|---|---|---|---|---|---|
| Gigs de la règle seule | 1 | 2 | 3 | 4 | 5 | 6 | 6 |

100 % veut dire « ni volé ni voleur ». Au tour 3, la règle donne 3 Gigs : un joueur qui en a 4 est à 133 %, un joueur
qui s'en est fait voler un est à 67 %.

<a id="value-gig-share"></a>
### `value_gig_share` — la répartition des Gigs

| | |
|---|---|
| **Mesure** | les Gigs du joueur, divisés par tous les Gigs en jeu, chez les deux joueurs |
| **Unité** | part, en % |
| **Référence** | le total des Gigs en jeu |
| **Hypothèses** | aucune : il y a toujours au moins un Gig en jeu, puisqu'un tour commence par un Gig (8.6.5) |
| **Portée** | dès le premier tour de la partie |
| **Ce qu'elle ne dit pas** | si la partie est proche de la fin : 1 contre 1 et 6 contre 6 font tous deux 50 % |

**Une courbe du détail, hors de la moyenne.** Les deux joueurs font toujours 100 % ensemble. Un joueur sans Gig a 0 %, et l'autre 100 %.

**Ici, « normal » vaut environ 50 %, pas 100 %.** Et ce n'est pas tout à fait 50 % pour le premier joueur, qui a un tour
d'avance. Voici ce que la règle seule donne, sans aucun vol, à la fin du tour de chacun :

| Tour `t` | 1 | 2 | 3 | 4 | 5 | 6 | 7 |
|---|---|---|---|---|---|---|---|
| premier | 100 % | 67 % | 60 % | 57 % | 56 % | 55 % | 50 % |
| second | 50 % | 50 % | 50 % | 50 % | 50 % | 50 % | 50 % |

Au tour 1 du premier joueur, l'adversaire n'a pas encore joué : son 0 % vient de là, et non d'un vol.

<a id="value-gig-victory"></a>
### `value_gig_victory` — la distance à la victoire

| | |
|---|---|
| **Mesure** | les Gigs du joueur, divisés par 7 (1.10) |
| **Unité** | avancement, en % |
| **Référence** | 7 Gigs, l'échelle de la règle |
| **Hypothèses** | aucune ; plus de 7 Gigs reste une victoire |
| **Portée** | tous les tours |
| **Ce qu'elle ne dit pas** | si on gardera ses Gigs. Hors overtime, il faut encore en avoir 7 **au début** de son tour suivant (1.10.1) : l'adversaire a un tour pour en reprendre |

**Une courbe du détail, hors de la moyenne** : elle monte toute seule, pour tous les decks. Ce que la règle seule donne :

| Tour `t` | 1 | 2 | 3 | 4 | 5 | 6 | 7 |
|---|---|---|---|---|---|---|---|
| Gigs de la règle seule | 1 | 2 | 3 | 4 | 5 | 6 | 6 |
| avancement | 14 % | 29 % | 43 % | 57 % | 71 % | 86 % | 86 % |

**Les deux values des Gigs ne se remplacent pas.** Un vol monte les deux chez le voleur et les baisse chez l'autre. Mais
passé les premiers tours, un début de tour ordinaire rapproche de la victoire en changeant peu la répartition.

<a id="agregee"></a>
### La value agrégée de Cyberpunk

La moyenne se fait [à poids égal](../../../../../docs/VALUES.md#agregee), sur **quatre values** : `value_resource`,
`value_card`, `value_power` et `value_gig`.

- **Trois ont une ligne de base des règles**, calculable sans jouer. `value_power` a [le pool des neuf listes de son étude](../study/values/README.md).
- **La répartition et la distance à la victoire n'y entrent pas.** La distance passe de 14 % à 86 % en six tours pour
  n'importe quel deck : dans la moyenne, elle pousserait toute courbe vers la forme « Late ». Les deux restent dans le
  détail, où elles disent ce que `value_gig` ne dit pas.
- **Un 0 % dû à une référence nulle entre dans la moyenne.** Seule `value_power` peut en avoir un, au tout premier tour.

<a id="lecture"></a>
## 5. De la synthèse aux courbes

[`Simulation/Values/CyberpunkValuesReading`](../../Simulation/Values/CyberpunkValuesReading.php) lit la synthèse d'une campagne et rend tout ce qui
précède : chaque value en pourcentage, la courbe agrégée, et à côté de chaque point son échantillon. Elle ne joue rien, ne stocke rien et ne
conclut rien. Sa forme est [`ValuesReading.schema.json`](../../Resources/Schema/ValuesReading.schema.json), version `2.0`. Toute référence est lue de
[`values.json`](../../Resources/Values/values.json).

```php
$reading->read($synthesis);                  // value_power reste brute, rien n'est agrégé
$reading->read($synthesis, [$b, $c]);        // le pool : les decks étudiés de la campagne lue, de b et de c
$reading->read($synthesis, [], 'yyr');       // le pool : yyr, le deck étudié, et ses adversaires
```

| Clef | Ce qu'elle porte |
|---|---|
| `pool` | [de quoi le pool est fait](#scenario) (`kind`, `members`, `campaigns`), combien de campagnes ont été écartées faute de values, et les signatures qui l'empêchent |
| `references[]` | ce qui vaut 100 %, par value, position et tour ; `marks`, combien de notes l'ont fait, et `campaigns`, de combien de campagnes |
| `levels` | `all`, `byOpponent[]`, `byPosition[]`, `byVariant[]` : chacun additionne ce qu'il ne nomme pas |
| `levels.….deck`, `.opponent` | les deux courbes, contre les mêmes références. La `position` est celle du deck étudié |
| `.aggregated[]` | la value agrégée, à la fin de son propre tour |
| `.values[].points[]` | un point : `turn`, `games`, `repeats`, `raw` (dans l'unité du relevé), `percent` |
| `.ownTurnEnd[]`, `.rivalTurnEnd[]` | le détail, brut : la taille de la main ; les six relevés à la fin du tour adverse |

`raw` et `percent` portent chacun `mean`, `spread` (l'écart entre les parties) et `margin` ([la marge](#marge)).

**Cinq lectures à connaître** *(faites en écrivant ce code ; à corriger si elles ne sont pas les bonnes)* :

- **Le pourcentage se prend partie par partie**, chacune contre la référence de sa position, puis se moyenne. Un niveau qui mêle les deux
  positions mêle donc deux références. Diviser une moyenne par l'autre donnerait un autre nombre.
- **La référence du pool est une moyenne de notes** : chaque membre a une note, sa moyenne à ce tour et à cette position, toutes ses
  parties comprises, et toutes les notes pèsent pareil. Un membre qui n'atteint pas ce tour n'y a pas de note.
- **La référence est la même à tous les niveaux.** Le pourcentage contre un domaine se compare ainsi à celui contre un autre.
- **« Tous les matchs » compte toutes les variantes jouées**, mains imposées comprises. Le deck laissé libre se lit dans `byVariant`.
- **La fin du tour adverse reste brute** : aucune référence n'est déclarée pour ce moment.

**`percent` vaut `null`** quand la référence manque : pour `value_power` sans pool, ou à un tour qu'aucun membre du pool n'a atteint à cette
position. La value agrégée vaut alors `null` elle aussi : une moyenne de trois values ne se compare pas à une moyenne de quatre.

**Une référence presque nulle fait exploser un pourcentage.** Aux premiers tours, presque aucune Unit ne peut attaquer : un pool à 0,17 de Power de
moyenne met à 1 150 % celui qui en a 2. Dans l'exemple ci-dessous, `value_power` de l'adversaire vaut 0 % au tour 2, 377 % au tour 3 et 64 % au tour 4,
et tire la courbe agrégée avec elle. Le point se lit avec sa marge, qui y est énorme.

<a id="ecran"></a>
### À l'écran

La page d'une campagne (`/games/{id}/simulations/{campagne}`) dessine cette lecture sans rien y calculer : la value agrégée, les quatre values
qui la font, puis le détail, le deck étudié et son adversaire sur le même dessin. Le niveau se choisit, et se demande alors à la route. La page
de comparaison pose de même un siège de deux campagnes, contre leur moyenne commune.

- **Un trou reste un trou**, et un point de peu de parties garde sa place, plus petit, son nombre de parties sous l'axe.
- **La marge est une barre.** L'axe s'arrête au plus à moitié plus haut que la plus grande moyenne, ou à la graduation ronde qui suit : une barre
  qui le dépasse finit en flèche, et son nombre est dans la table.
- **`value_power` se montre deux fois**, brute et en pourcentage, avec ce que vaut 100 % sous l'axe à chaque position.
- **La page dit le scénario et les decks de son pool**, et, quand il n'y en a pas, pourquoi et ce qui manque alors. Elle ne nomme aucun comportement.

Le code est dans `public/js/simulation-cyberpunk/values*.js`, qui porte aussi les libellés anglais
([la fiche](../../../../../docs/tasks/cyberpunk/E16-values/5.1-l-ecran-des-values.md#livree)).

<a id="scenario"></a>
### Le scénario, et son pool de decks

**Un scénario est un pool de decks qu'on fait jouer pour en connaître les values** ([ADR 0910](../../../../../docs/adr/0910-les-values-de-cyberpunk-se-relevent-a-la-fin-du-tour-quatre-entrent-dans-la-courbe-agregee.md),
points 28 et 29). Il a un nom et les campagnes qui le portent ; une campagne sans nom est son propre scénario. Le nom se donne à la création,
[par la commande ou par l'API](../engine/campaign.md#scenario), et ne change plus. **La moyenne de Power se fait sur ce pool, et sur rien d'autre** : une
campagne hors du scénario ne la déplace pas.

| Ce que les campagnes du scénario étudient | Le pool | La note de chacun |
|---|---|---|
| plusieurs decks : « X decks contre X decks » | le deck étudié de chaque campagne | sa moyenne dans sa campagne ; chaque campagne pèse pareil |
| un seul deck : « un deck contre X decks » | ce deck et ses X adversaires | sa moyenne à son siège, dans les parties de ce scénario ; chaque deck pèse pareil |

- **La forme se lit des decks étudiés**, campagnes non finies comprises : c'est [`Simulation/Values/CampaignScenario`](../../Simulation/Values/CampaignScenario.php) qui la
  dit, et [`ValuesPool`](../../Simulation/Values/ValuesPool.php) qui range les notes. Seules les campagnes finies qui ont compté leurs values donnent une note.
- **Deux adversaires de même signature : pas de pool.** La synthèse range les relevés par signature et les additionne ; aucune des deux listes n'a sa
  note. `value_power` reste alors brute, et `sharedSignatures` dit laquelle. Parmi les dix listes suivies, c'est le cas de `bbg_meta_2026` et
  `hanako_control_bbg` (`bbg`), de `ola_rrg` et `ola_rrg_jackie` (`rrg`), et de `yyr` et `yyr_river` (`yyr`). Dans « X contre X », rien de tel : seul le deck étudié donne une note.
- **Un deck qui se rencontre lui-même compte une fois**, par son siège étudié *(lecture de l'agent)*.
- **Plusieurs campagnes d'un même deck**, seules dans leur scénario, additionnent leurs parties : un deck, une note. Dans « X contre X », deux campagnes du
  même deck pèsent deux fois.
- **Un pool d'un seul membre n'en est pas un** : il vaudrait 100 % par construction.

Côte à côte, le pool est au contraire **les decks étudiés des seules campagnes nommées**, choisies à la demande.

<a id="marge"></a>
### La marge d'erreur

**Proposition à valider par Raulnet** (⚖️ de [sa fiche](../../../../../docs/tasks/cyberpunk/E16-values/3.2-la-lecture-des-values.md)). Pour un point de `n` parties :

```text
écart  e = √( somme des carrés ÷ n − moyenne² )
graines  g = n ÷ repeats
marge  m = 1,96 × e ÷ √(g − 1)

value agrégée : écart = moyenne des quatre écarts ; marge = moyenne des quatre marges
```

La vraie moyenne est dans « moyenne ± marge » 95 fois sur 100. `repeats` est le nombre de parties qu'une même graine peut donner à ce point : une par
liste adverse et par variante.

**Pourquoi diviser par `repeats`.** [Les adversaires et les variantes d'une campagne partagent leurs graines](../engine/campaign.md#la-graine) : le deck
étudié a contre chacun les mêmes mains et les mêmes piles. Huit parties d'une même graine se ressemblent ; les compter comme huit tirages rendrait la
marge jusqu'à √8 fois trop petite, et du bruit passerait pour une forme.

**Pourquoi la moyenne des quatre marges.** Les quatre values viennent des mêmes parties et bougent ensemble, d'une façon que la synthèse ne dit pas. Leur
moyenne ne peut pas s'écarter plus que la moyenne de leurs écarts. La formule qui les suppose indépendantes donnerait une marge deux fois plus petite
quand les quatre sont égales, sans qu'on puisse le justifier.

**Ses hypothèses, et ce qu'elle ne dit pas :**

- **C'est un plafond.** Elle suppose le pire : que les parties d'une graine disent toutes la même chose, et que les quatre values montent ensemble. Ce qui
  en sort est sorti du bruit ; ce qui n'en sort pas n'est pas forcément du bruit.
- **Jouer contre plus d'adversaires, ou plus de variantes, ne la réduit pas.** Jouer plus de graines, si.
- **Elle demande assez de graines**, quelques dizaines : 1,96 vient de la loi normale. Avec très peu de graines, elle est trop petite.
- **Elle tient la référence pour exacte.** Celle du pool est elle-même mesurée, et contient la campagne lue : ce bruit-là n'est pas compté.
- **`null`** : pas d'écart avec une seule partie, pas de marge quand toutes les parties peuvent venir d'une seule graine.

<a id="exemple"></a>
### Un exemple joué

[`campaign-values-vector.json`](../../../../../native/cyberpunk/tests/campaign-values-vector.json) : `yyr` joué par `baseline` contre trois listes jouées par
`random`, 3 graines, 4 variantes, 36 parties. **Trois graines ne mesurent rien : l'exemple montre le calcul.** Au tour 5, tous les matchs, 34 parties du
deck l'ont atteint, `repeats` vaut 3 × 4 = 12, donc 2,8 graines :

| Value | Relevé moyen | Deck | Écart | Marge | Adversaire |
|---|---|---|---|---|---|
| `value_resource` | 7,44 €$ | 93,0 % | 6,2 | 9,0 | 75,0 % |
| `value_card` | 15,00 cartes | 136,4 % | 17,8 | 25,7 | 120,2 % |
| `value_power` | 8,47 Power | 100 % | 49,4 | 71,5 | 53,4 % |
| `value_gig` | 6,47 Gigs | 129,4 % | 23,9 | 34,6 | 80,6 % |
| **agrégée** | | **114,7 %** | 24,3 | 35,2 | **82,3 %** |

La ligne des €$, à la main : 7,44 ÷ 8 = 93,0 %, la référence valant 8 aux deux positions ; marge = 1,96 × 6,2066 ÷ √(34 ÷ 12 − 1) = 8,98.

**`value_power` y est à 100 % par construction** : l'exemple donne la campagne pour son propre pool. Sans pool, la lecture rend
8,47 de Power, et ni pourcentage ni value agrégée.

<a id="bootleg"></a>
## 6. Un exemple déroulé : Bootleg Black Sapphire Show

Un Program de coût 5, avec un Sell Tag :

> Sell the top card of your deck.
> If you control a Gig with an even value and a Gig with an odd value, draw 2.

C'est un **relevé** pour comprendre une carte, pas une value : [un coup seul n'en a pas](../../../../../docs/VALUES.md#combo).

| Ressource | Ce qu'elle consomme | Ce qu'elle apporte | Ce qui reste |
|---|---|---|---|
| **€$** | 5 (3.11.1) | 1 Eddie, prêt tout de suite (11.12.1.1) : il rend 1 €$ ce tour | **+1 €$ à chaque tour suivant** (8.6.3) |
| **main** | 1 carte : elle-même, au trash (4.14) | rien ; **2 cartes si la condition est vraie** | −1, ou **+1** |
| **deck** | 1 carte, vendue sans être regardée (FAQ Q50, Q51) | — | −1, ou −3 si elle fait piocher |
| **Power, Gigs** | rien | rien | rien |

**Dans le temps.** Ce tour-ci : −5 + 1 = **−4 €$**. Puis +1 par tour : les €$ sont remboursés au **quatrième tour
suivant**. Jouée tard, elle ne se rembourse pas en €$. Dans un bilan, l'Eddie reste sur sa ligne « +1 €$ par tour »,
**sans total** ([Q7](#q7)) ; son total jusqu'à la fin moyenne des parties se calculera à côté, quand une campagne existera.

**Au taux de la règle**, une carte vaut un Eddie ([les taux](#taux)). Bootleg perd une carte et gagne un Eddie : sans la
condition, le bilan en cartes est **nul**, pour 5 €$ et une carte du deck. Avec la condition, il est de **+2 cartes**.

**À quoi la comparer.** La vente du tour, elle, donne un Eddie contre une carte pour 0 €$ — y compris Bootleg elle-même,
qui a un Sell Tag. Ce que Bootleg achète est donc une vente **de plus** dans le tour (FAQ Q52, Q53), prise au deck et non
à la main. La carte vendue n'a pas besoin de Sell Tag (11.12.2.1).

**Ce qui dépend du contexte.** La condition porte sur **une autre ressource** : deux Gigs, un pair et un impair. Elle se
vérifie après la vente, quand la seconde ligne se résout (2.3, 10.3.3). Il faut donc au moins 2 Gigs. Tous les dés ont
autant de faces paires que d'impaires ; avec `n` dés simplement lancés, la chance est de 1 − 2 ÷ 2ⁿ *(calcul de cette
fiche, sans vol ni carte qui change un Gig)* :

| Gigs du joueur | 1 | 2 | 3 | 4 | 5 | 6 |
|---|---|---|---|---|---|---|
| chance que la condition soit vraie | 0 % | 50 % | 75 % | 88 % | 94 % | 97 % |

**Les values qu'elle touche** : `value_resource` monte, et reste montée ; `value_card` monte si la condition est vraie.
Une même carte peut donc faire monter deux values, dont une selon le contexte.

L'artefact dit la même chose, sans la phrase : `php bin/console cyberpunk:values:cards --card=bootleg-black-sapphire-show`. Un test le tient.

<a id="releve"></a>
<a id="conversions"></a>
## 7. Les cartes, dérivées de leur CardAst

`cyberpunk:values:cards` lit l'export suivi du CardAst et deux tables, et écrit deux fichiers suivis. Aucune carte n'est rangée à la main.

| Fichier | Ce qu'il est |
|---|---|
| [`marks.json`](../../Resources/Values/marks.json) ([son schéma](../../Resources/Schema/ValueMarks.schema.json)) | **la table écrite à la main** : quelle marque du CardAst module quel défaut, et quelles ressources elle déplace. Elle ne nomme aucune carte |
| [`resources/card-conversions/cyberpunk_tcg.json`](../../../../../resources/card-conversions/cyberpunk_tcg.json) ([son schéma](../../Resources/Schema/CardConversions.schema.json)) | **l'artefact** : les cartes de chaque défaut, puis les conversions de chaque carte |
| [`cards.md`](cards.md) | les mêmes, à lire : les défauts, les values que chaque texte fait bouger, et le reste |

```bash
make cyberpunk-values-cards          # après un changement du corpus, du compilateur ou de marks.json
make cyberpunk-values-cards-check    # la garde : rougit quand un fichier suivi n'est plus celui de la dérivation
php bin/console cyberpunk:values:cards --card=wakako-okada-peace-and-harmony
```

**Une conversion** dit ce qui la déclenche (`on`) et ce qu'elle déplace (`moves`) :

| Clef | Ce qu'elle dit |
|---|---|
| `on` | `played`, `sold`, `called`, `solo` : une façon d'utiliser la carte, lue de ses champs imprimés. Sinon une ligne de son texte, avec son déclencheur et son coût |
| `resource`, `who`, `direction` | la ressource, le joueur, et ce qu'il gagne ou perd. `counts`, `does_not_count` : la Power ne bouge pas, l'Unit entre dans `value_power` ou en sort |
| `amount` | un nombre, ou `null` quand le texte n'en donne pas ; `each`, `equalTo`, `of` disent alors lequel. Rien n'est estimé |
| `lasts` | une fois, à chaque tour, tant que la carte est en jeu, ou la durée écrite |
| `value`, `rate` | la value qui bouge, et [le taux](#taux) quand la règle en fournit un |
| `contingent` | ce dont la ligne dépend : une condition, un choix, un « may », l'instruction d'avant, ou un point que la règle ajoute (`if`) |

**Les règles sur lesquelles la lecture s'appuie**, en plus de celles des défauts :

| Ce qui est lu | Règle |
|---|---|
| « Draw » et « Trash », comme instructions, prennent la carte du dessus du deck | 11.8.1, 11.10.2 |
| Un {Defeated} se résout quand la carte est déjà au trash | 11.6.2 |
| Une carte mise sous le deck va sous celui de son propriétaire | 11.15.1.2 |
| Un Gear donne sa Power à la carte qui le porte ; ce peut être une Legend dans sa zone, qui n'attaque pas | 11.9.5, 4.10 |

**Ce qui la rend juste, et ce qui la limite :**

- **Rattacher une marque à un défaut reste un jugement.** Il est écrit une fois, dans `marks.json`, et vaut pour toutes les cartes à venir.
- **Ce qu'aucune ligne ne reconnaît est publié**, jamais deviné : les cartes non rangées, les instructions sans ligne, les passages que le
  compilateur ne lit pas ([le reste](cards.md#reste)). `[BREACH]` et `[CHROME X]` n'ont pas de règle : leur vol et leur attaque n'y sont pas.
- **`idleMarks`** nomme les lignes de `marks.json` qu'aucune carte ne rencontre plus : une carte retirée, ou un mot mal écrit.
- **Une vente du tour ne fait pas monter `value_resource`** : la ligne de base en compte déjà une par tour ([Q3](#q3)).
- **Un malus de Power sur l'adversaire ne bouge sa value que pendant son tour** : `value_power` se note là. Celui d'un Program sans {Quick}
  déplace donc de la Power, et aucune value.
- **Une protection n'a pas de conversion** : empêcher un vol ne déplace rien. Elle se lit sous son défaut.
- **Le {Spend} d'un effet ne coûte 1 €$ que sur une Legend.** Celui qu'un Gear donne n'est pas compté, puisque la carte équipée peut être une Unit.
- **Une instruction qui suit un « may »** sans le redire n'est pas marquée comme en dépendant : la mise sous le deck du Program que
  `lizzy-wizzy-delicate-weapon` fait jouer, l'attaque de l'Unit que `yorinobu-arasaka-steel-dragon` fait jouer.
- **Le coût d'un effet qu'une ligne change** se lit au prix imprimé : `johnny-silverhand-rocking-renegade`, rangée sous `activation_cost`.
- **Une carte qui se vainc elle-même à la place d'une autre** n'a pas de mouvement : `jackie-welles-mama-s-favorite`, rangée sous `fight`.
- **« Would be defeated » est rangé sous `fight`**, comme dans le premier relevé, alors que le texte de `deadman-transmitter` et de
  `jackie-welles-mama-s-favorite` ne se limite pas au combat. Rattachement douteux, publié comme tel.
- **Deux cartes ensemble** : chacune est lue seule, et une condition est citée, jamais pesée.

<a id="aujourd-hui"></a>
## 8. Ce qui existe déjà, et ce qui manque

- **[La synthèse d'une campagne](../engine/synthesis.md#values) porte leurs relevés** quand sa configuration les demande : la
  partie `values`, les deux sièges, tour par tour, en comptes. Ses quatre
  [mesures](../engine/synthesis.md#mesures) — Power jouée, €$ dépensés, Power adverse vaincue, Gigs volés — sont des totaux
  de partie, sans découpe par tour, et du deck étudié seul.
- **Elle est rangée par domaine adverse, par position et par variante.** [La lecture](#lecture) en tire
  les courbes, à quatre niveaux, et [deux routes](../engine/campaign.md#api-values) les servent ; [l'écran d'une campagne](#ecran)
  les dessine.
- **L'analyse d'une liste ne dit pas encore Aggro, Late, Contrôle ou Midrange.** Elle publie des nombres
  ([ses KPI](../deck-analyse/README.md#kpi)), et l'étiquette d'un deck est son code de domaines
  ([la signature](../engine/campaign.md#signature)). Il n'y a donc rien, aujourd'hui, que la courbe puisse contredire : ce
  que la liste doit confirmer reste à écrire.
- **Toute courbe décrira le comportement qui l'a jouée.** `baseline` ne bloque pas et ne réagit pas
  ([l'étude](../study/README.md#lire)) : les €$ redressés en fin de tour ne lui servent à rien.

<a id="a-trancher"></a>
## 9. Tranché

Neuf questions étaient ouvertes à l'écriture de ce document. Raulnet les a tranchées le 2026-12-26
([ADR 0910](../../../../../docs/adr/0910-les-values-de-cyberpunk-se-relevent-a-la-fin-du-tour-quatre-entrent-dans-la-courbe-agregee.md)) ;
le texte ci-dessus les porte. Les trois questions valables pour tout jeu sont dans
[`docs/VALUES.md`](../../../../../docs/VALUES.md#a-trancher).

| | La question | La réponse |
|---|---|---|
| <a id="q1"></a>**Q1** | La Street Cred, le trash et les Legends sont-ils des ressources, avec leur value ? | Aucune des trois ; le modèle évoluera au besoin |
| <a id="q2"></a>**Q2** | À quel moment du tour lire une value ? | À la fin du tour, jamais au début ; les deux joueurs, à la fin de chaque tour de la partie |
| <a id="q3"></a>**Q3** | La ligne de base des €$ compte-t-elle la vente du tour même ? | Oui : 3 + t ; 2 au tour 1 du premier joueur |
| <a id="q4"></a>**Q4** | `value_card` compte-t-elle les cartes reçues ou les cartes en main ? | Les cartes reçues ; la taille de la main est une courbe du détail |
| <a id="q5"></a>**Q5** | Quelle Power, et quelles Units, dans `value_power` ? | La somme de la Power des Units que rien n'empêchait d'attaquer pendant le tour, cible ou non, attaque ou non, bonus du tour, bonus « while attacking » et bonus de son propre {Attack} compris |
| <a id="q6"></a>**Q6** | Comment les Gigs entrent-ils dans la value agrégée ? | Par `value_gig` seule, contre le rythme de la règle ; la répartition et la distance restent au détail |
| <a id="q7"></a>**Q7** | Un Eddie se compte sur combien de tours dans le bilan d'un combo ? | Il reste sur sa ligne « par tour », sans total |
| <a id="q8"></a>**Q8** | Le deck est-il une value ? | Non : l'indicateur est `value_card` |
| <a id="q9"></a>**Q9** | Les €$ redressés en fin de tour comptent-ils dans `value_resource` ? | Oui : ils font un pic sur la courbe |

**Restent ouverts**
([ADR 0909](../../../../../docs/adr/0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md)) :
la règle qui dit quand une forme sort du bruit, dont [l'étude](../study/values/README.md#regle) porte une proposition ; ce qu'il faut faire d'une
référence presque nulle, dont elle publie [la taille tour par tour](../study/values/tables.md#power) ; ce qu'est un combo, pour lui donner ses values.

**Un point où le règlement se contredit, sans effet sur ces values** : 5.10.1 dit que les dés sont lancés pendant la Main
Phase, 8.6.5 pendant la Start Phase. Le [modèle de jeu](../deck-analyse/game-model.md#deux-lectures) suit déjà 8.6.5. Dans
les deux lectures, un Gig entre par tour, avant la fin du tour.
