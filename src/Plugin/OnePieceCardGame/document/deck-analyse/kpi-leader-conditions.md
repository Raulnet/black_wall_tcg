# Les conditions de Leader

Un KPI, `leader_conditions`, calculé par `Kpi/OnePieceLeaderConditionKpi` sur la lecture de
`Kpi/OnePieceLeaderConditions`. Il lit les artefacts comme les KPI de l'effet ([lecture](kpi-effect.md#lecture)) :
une carte que le compilateur ne lit pas en entier n'y entre pas et est listée dans `unread` ; sans artefacts, le
payload est « non mesuré ». Chaque règle est citée par son numéro dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="sites"></a>
## Ce qui est lu

Tous les effets des cartes lues en entier, **Leader compris**, dans leur texte et leur `[Déclenchement]` — les effets
eux-mêmes, pas une famille de l'index : une condition peut porter sur n'importe quel effet. Un **site** est la
`condition` d'un effet ou celle d'une de ses instructions (les options d'un choix comprises). Une **feuille de Leader**
est une feuille de condition dont le sujet est « your Leader » (propriétaire `your`, catégorie `leader`) ; le Leader
adverse et « this Leader » (une fenêtre d'attaque) n'en sont pas.

Le Leader du deck se lit dans la liste du deck (`OnePiecePopulation::$leader`), sur sa **face anglaise** — le
compilateur lit le texte anglais ([ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) :
nom anglais, types anglais, couleurs et attributs.

<a id="formes"></a>
## Les sept formes lues avec certitude

| Forme | Imprimé | Remplie quand | Règle |
|---|---|---|---|
| `type` | « your Leader has the {X} type » | X est un des types du Leader | 2.4.3 |
| `type_including` | « your Leader's type includes "X" » | un type du Leader contient X | 2.4.3.1 |
| `name` | « your Leader is [X] » | le nom du Leader est X | 2.1.2 |
| `name_including` | « your Leader's card name includes "X" » | le nom du Leader contient X | 2.1.2.1 |
| `multicolored` | « your Leader is multicolored » | le Leader a au moins deux couleurs | 2.3.6, 2.3.4 |
| `color` | « your Leader's colors include X » | X est une des couleurs du Leader | 2.3.5 |
| `attribute` | « your Leader has the <X> attribute » | X est un des attributs du Leader | 2.5.4 |

Une feuille niée (« does not have ») inverse le verdict. **Toute autre forme est `unread`**, nommée par sa forme dans
`unread_forms` et jamais supposée remplie ni fausse : la puissance ou l'état du Leader, qui dépendent de la partie
(`power`, `state`), une référence à alternatives, un filtre nié, une feuille non résolue (`unresolved`). Un Leader sans
face anglaise a ses formes de nom et de type `unread` ; un Leader dont le texte lui donne un autre nom (2.1.3, verbe
`treat_name_as`) a ses formes de nom `unread`.

<a id="evaluation"></a>
## Le verdict d'un site

L'arbre de condition se lit sur trois valeurs : une feuille de Leader est vraie, fausse ou inconnue (`unread`) ; toute
autre feuille est inconnue (elle dépend de la partie) ; `and` est faux dès qu'un opérande l'est, `or` vrai dès qu'un
opérande l'est. Le site reçoit :

| Verdict | Quand |
|---|---|
| `never` | l'arbre est **faux** quoi qu'il arrive : l'effet après ce « si » ne se résout jamais avec ce Leader (8.3.3) |
| `met` | chaque feuille de Leader est remplie |
| `other_branch` | une feuille de Leader échoue, mais une autre branche d'un `or` peut encore tenir |
| `unread` | une feuille de Leader n'est pas lue et rien ne rend l'arbre faux |

C'est ce verdict que les KPI de l'effet lisent pour leur drapeau `never` ([groupes](kpi-effect.md#groupes)).

<a id="leader-conditions"></a>
## `leader_conditions` — la forme du payload

**Mesure** : la part des effets qui portent au moins un site à feuille de Leader, en effets distincts (`effects`) et
pondérée par les exemplaires (`effect_copies`, le Leader compte 1) — `{share, total, with_leader_condition}`, `share`
nul quand le deck n'a aucun effet lu ; le compte des sites par verdict (`by_verdict`) ; chaque site (`sites` :
`{number, copies, effect, site, verdict, leaves: [{form, value, verdict}]}`) ; les sites qui ne tiennent jamais avec
ce Leader (`never`, `{number, effect, site}`) ; les feuilles non lues par forme (`unread_forms`) ; le Leader lu
(`leader` : numéro, nom, types, couleurs, attributs). **Règle** : 8.3.3, et la règle de chaque forme ci-dessus.
**Formule** : `share = with_leader_condition / total`. **Ne mesure pas** : un Leader dont le type ou le nom change en
cours de partie ; une condition portée par une fenêtre (« when your Leader attacks ») ; les conditions qui ne portent
pas sur le Leader (la Vie, la Défausse, les DON!!), qui restent « conditionnelles » sans verdict.
