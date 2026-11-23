# La dépendance à la Défausse et à la Vie

Un KPI, `effect_trash_life`, calculé par `Kpi/OnePieceTrashLifeKpi`. Il lit les artefacts comme les KPI du premier lot
([lecture](kpi-effect.md#lecture), [groupes](kpi-effect.md#groupes)). Chaque règle est citée par son numéro dans
`../OnePiece_Regles_completes_fr_FR.md`.

<a id="conditions"></a>
## Les conditions

Chaque feuille d'une condition (d'un effet, d'une instruction, les options d'un choix comprises) qui **compte** les
cartes d'une Défausse (3.5) ou d'une Vie (3.10) : « if you have 10 or more cards in your trash », « if you have 2 or less
Life cards », « if your opponent has 3 or less Life cards ». Le nombre de cartes d'une zone est une information libre
(3.1.4), et un « si » ne se résout pas tant qu'il ne tient pas (8.3.3). Chaque feuille est lue avec sa zone (`trash`,
`life`), à qui elle est (`your`, `opponents`), son comparateur (`or_more`, `or_less`, `exactly`), son seuil (`value`) et
les filtres de ce qu'elle compte (`filters`). Un seuil qui n'est pas un nombre va dans `unread_conditions`
(`threshold_unread`). Une valeur **comptée** sur ces zones (« +1000 power for every 4 cards in your trash ») n'est pas
une condition : elle est listée à part (`counted`).

<a id="alimentation"></a>
## Ce qui les remplit et les vide

Chaque instruction, celles d'un **coût** comprises (8.3.1, `cost: true`) :

| Genre | L'instruction… |
|---|---|
| `trash_from_hand` | défausse des cartes de la main |
| `trash_from_deck` | défausse des cartes du deck, « le reste » d'un « regarder » compris |
| `trash_from_field` | défausse cette carte ou une de vos cartes du terrain |
| `leave_trash` | joue, ajoute ou place une carte depuis la Défausse |
| `life_add:your`, `life_add:opponents` | ajoute une carte à une Vie |
| `life_remove:your`, `life_remove:opponents` | retire une carte d'une Vie (vers la main) |

Une défausse qu'un acteur adverse accomplit n'est pas comptée ; un K.O. qui envoie un Personnage dans la Défausse de son
propriétaire (3.5.1) non plus — c'est un retrait, ou le choix de l'adversaire.

<a id="effect-trash-life"></a>
## `effect_trash_life` — la forme du payload

**Mesure** : les conditions lues (`conditions`, `[{number, copies, effect, site, section, zone, owner, comparator, value,
filters, reason}]`), celles non lues (`unread_conditions`), les valeurs comptées (`counted`) ; les alimentations par
genre dans les trois groupes (`feeds.by_kind`), et par carte (`feeds.cards`, chaque entrée avec `kind`, `cost`,
`quantity`), celles du Leader à part (`feeds.leader`). **Formule** : des sommes d'exemplaires. **Règle** : 3.5, 3.10,
3.1.4, 8.3.3, 8.3.1. **Ne mesure pas** : au tour où la condition tiendrait — combien de cartes la Défausse ou la Vie
portent en partie dépend de ce qui a été joué et subi ([limite](limits.md#defausse-en-partie)) ; la Vie perdue par un
dégât.
