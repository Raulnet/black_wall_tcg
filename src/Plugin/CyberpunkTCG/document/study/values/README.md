# Les values des neuf listes, jouées par `baseline`

<a id="etude"></a>

**Elle porte sur les neuf listes suivies ce jour-là** : `gig_control_ggy`, `hanako_control_bbg`, `ideal_blue_mono_bbb`, `ola_rrg`, `ola_rrg_jackie`, `ola_rry`, `relic_smasher_yyy`, `yyr` et `yyr_river`. Une liste venue après, comme
`bbg_meta_2026`, n'est ni dans ses campagnes ni dans son pool : [les configurations](campaigns/) nomment les leurs.

Ces neuf listes de [`Resources/Decks/`](../../../Resources/Decks/), chacune étudiée contre les neuf, la sienne comprise : leurs neuf campagnes sont
un [scénario](../../values/README.md#scenario), `nine-lists-values`, et leurs neuf decks le pool où `value_power` se situe. Née avec la fiche
[cyberpunk E16/5.2](../../../../../../docs/tasks/cyberpunk/E16-values/5.2-l-etude-des-values-des-neuf-listes.md), jouée le 2026-12-26 sur le contenu
`1.8` du moteur.

| Où | Ce qu'on y trouve |
|---|---|
| **[`tables.md`](tables.md)** | les neuf listes côte à côte : value agrégée, values nommées, référence de `value_power`, règle proposée |
| une page par liste, `gig_control_ggy.md` à `yyr_river.md` | toutes ses courbes : tous les matchs, par position, par domaine adverse, par variante |
| ce fichier | comment lire, ce qui ressort, la règle proposée, ce que l'étude ne dit pas |

Les tables sont générées. **Ce fichier n'en recopie aucun chiffre** : il dit où regarder.

<a id="lire"></a>
## Avant de lire un chiffre

- **Un point se lit « moyenne ± marge (écart) »**, en pourcentage de sa référence. Ce que chaque value mesure est dans [le dossier des
  values](../../values/README.md#values), la marge et ses hypothèses [au même endroit](../../values/README.md#marge).
- **C'est `baseline` qui joue, des deux côtés**, avec [ses limites](../README.md#lire) : il ne bloque pas et ne réagit pas.
- **« Tous les matchs » compte les huit variantes**, mains changées de force comprises.
- **L'échantillon est la graine** : 300 par liste, soit 21 600 parties. Une seule graine de campagne, la 11 : rien ici ne dit ce qu'une autre ferait bouger.
- **Les derniers tours ne parlent que des parties longues** ([combien il en reste](tables.md#parties)). Passé le tour 7, il ne reste presque rien, et la
  marge n'y vaut plus : elle demande quelques dizaines de graines (colonne « Graines » des pages).

<a id="ressort"></a>
## Ce qui ressort

- **Toutes les courbes agrégées montent, et c'est d'abord un effet de la référence.** Aux tours où aucune Unit ne peut attaquer, `value_power` vaut 0 %
  pour tout le monde, et retire environ un quart de la value agrégée. Dès que la référence existe, la moyenne du pool vaut 100 % par construction. Lue seule, une courbe
  dirait donc « Late » pour presque chaque liste ([la colonne « Seule »](tables.md#regle)).
- **La référence de `value_power` est petite aux tours 2 et 3** ([sa taille, tour par tour](tables.md#power)). Au tour 2 du second joueur elle vaut moins d'un demi-point de Power : une seule
  Unit y donne plusieurs centaines de pour cent. Pour le premier joueur, elle est nulle aux tours 1 et 2.
- **Ce zéro du tour 2 vient de `baseline`, pas du relevé.** Elle vend, appelle une Legend, et ne joue qu'ensuite : des 2 €$ du premier joueur à son tour 1, l'appel en
  laisse 1, et aucune Unit des neuf listes ne coûte moins de 2. Sa première Unit arrive donc au tour 2, avec Lag. Le second joueur a 4 €$, donc 3 après l'appel : seules ses Units
  de coût 2 ou 3 peuvent attaquer à son tour 2. Les `ola_*` n'en ont pas, d'où leur zéro ; celles de coût 2 ont 0 de Power ou un texte qui les empêche d'attaquer, toujours
  (`corpo-security`) ou sans Program joué ce tour (`jacked-in-voodoo-boy`). Un joueur qui n'appellerait pas à son tour 1 aurait une autre référence.
  *(Vérifié sur la trace de 28 parties.)*
- **`value_gig` dépasse 100 % en moyenne pour toutes les listes, aux tours 3 à 7.** Elle se lit à la fin de son propre tour, après ses vols et avant ceux de l'adversaire. *(Lecture de l'agent.)*
- **`value_card` reste à 100 % ou au-dessus, `value_resource` presque toujours à 100 % ou au-dessous** ([values nommées](tables.md#nommees)). Dans la value agrégée, les deux se compensent en partie.
- **Une value haute n'est pas une victoire.** `hanako_control_bbg` gagne le plus ([taux](../tables.md#victoires)) avec la `value_power` la plus basse des neuf aux tours 5 à 7 ; `yyr` gagne le moins, avec une
  value agrégée dans la moyenne.
- **`ola_rrg` et `ola_rrg_jackie` ont les mêmes courbes jusqu'au tour 3**, à leur marge près : elles ne diffèrent que par un Gear et une Legend et reçoivent les mêmes mains.

<a id="regle"></a>
## La règle proposée

**Proposition, à décider par Raulnet. Aucune liste ne reçoit d'étiquette.** Ce que la règle donnerait est [à côté des chiffres](tables.md#regle).

1. **Les tours lus** sont ceux qu'au moins la moitié des parties atteint, dans chaque campagne et aux deux positions. Leur première moitié est le **début**, la seconde la **fin**.
2. **À chaque tour, on retire la moyenne des neuf listes**, à la même position. Reste ce que la liste fait de plus ou de moins que le pool ; la montée commune à toutes disparaît.
3. **Changement** = moyenne de la fin − moyenne du début. **Niveau** = moyenne de tous ces tours.
4. **Leurs marges s'additionnent**, sans jamais se réduire l'une l'autre : les points viennent des mêmes parties, et les neuf campagnes ont les mêmes graines. La marge du pool y est comptée.
5. **Le nom** :

| Ce qu'on lit | Forme de [`docs/VALUES.md`](../../../../../../docs/VALUES.md#agregee) |
|---|---|
| le changement est négatif et dépasse sa marge | Aggro |
| le changement est positif et dépasse sa marge | Late |
| le changement reste dans sa marge, le niveau est au-dessus du pool et dépasse la sienne | Contrôle |
| rien ne sort de sa marge | Midrange |
| le changement reste dans sa marge, le niveau est **sous** le pool et dépasse la sienne | *aucune : à nommer* |

**Ce qu'elle donnerait aujourd'hui** : aucun changement ne sort de sa marge, pour aucune liste ni à aucune position. Ni « Aggro » ni « Late », donc. Quelques niveaux sortent, surtout à une seule position ;
`relic_smasher_yyy` est la seule liste sous le pool aux deux.

**Pourquoi si peu.** Une marge de changement additionne deux plafonds, eux-mêmes des moyennes de plafonds. Deux façons de la réduire, aucune faite ici :

- **jouer plus de graines** : la colonne [« Graines »](tables.md#regle) dit combien, liste par liste, si le changement mesuré est réel ;
- **mesurer au lieu de majorer** : un relevé de plus dans la synthèse, la value agrégée de chaque partie et son changement, donnerait la vraie marge sur les mêmes parties. C'est à faire dans le moteur.

**La même table montre trois autres lectures** : sans le pool, sans les premiers tours, sans la Power. Un nom qui change de l'une à l'autre dépend du choix de lecture, pas du deck.

**À décider par Raulnet :**

- lire la courbe contre le pool, ou seule ;
- que faire des tours où la référence de `value_power` est nulle ou presque : les garder, commencer plus tard, ou laisser la Power hors de la moyenne à ces tours ;
- le nom d'une liste stable et sous le pool ;
- un nom par position, ou un seul pour les deux.

<a id="ne-dit-pas"></a>
## Ce que l'étude ne dit pas

- **Ce que valent les decks** : elle décrit neuf listes jouées par `baseline`.
- **Ce qu'un autre pool donnerait.** Neuf listes, dont deux presque jumelles : une liste ajoutée déplace la référence de `value_power`, et toute la règle proposée.
- **Le bonus {Attack} compté sans attaquer** : une seule carte des neuf listes en porte un, dans `relic_smasher_yyy`.
- **Une position contre un domaine** : [la lecture](../../values/README.md#lecture) ne croise pas ses niveaux.

<a id="rejouer"></a>
## La rejouer

Neuf campagnes, une par liste, une seule graine : **194 400 parties**. Leurs [configurations](campaigns/) sont celles de la première étude, plus `values`.

```bash
make cyberpunk-values-study-play                    # les neuf campagnes, sous leur scénario, dans la base de la pile : dix minutes, presque toutes de repos
make cyberpunk-values-study-tables ARGS=--check     # rendent-elles les pages suivies ? sans --check, les réécrit
make cyberpunk-values-study-replay ARGS="--limit=1" # rejoue une campagne et la compare à l'octet ; sans --limit, les neuf
```

**`-play` ne reconnaît que les campagnes qui portent le scénario** ; `-tables` et `-replay` les prennent aussi sans lui. Une base où l'étude a été jouée avant que les scénarios existent garde
donc ses tables, mais ses neuf campagnes y sont neuf scénarios d'un deck, sans pool.

Il faut la pile démarrée et le jeu en base (`cyberpunk:game:create --no-images` suffit). Une carte, une liste ou une règle du moteur changée donne d'autres tables.

<a id="premiere-etude"></a>
## La première étude reste telle quelle

[Ses tables](../tables.md) (victoires, valeur de commencer, mains de départ) reposent sur 41 campagnes et cinq graines ; ces neuf-ci n'en portent qu'une et ne peuvent pas les régénérer. **Elles restent justes** : sans leurs values et au format
`1.0`, les neuf synthèses jouées ici ont, à l'octet, l'empreinte des neuf campagnes de graine 11 de la première étude ([les deux empreintes](tables.md#empreintes), qu'un test compare).

Rejouer les 41 campagnes rendrait les mêmes comptes, mais pas les mêmes empreintes : le moteur écrit aujourd'hui le format `1.1`. `make cyberpunk-study-tables ARGS=--check` dirait donc une différence, dans la seule section des
empreintes *(déduit, non joué)*.
