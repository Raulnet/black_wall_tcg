# Le plateau n'est pas la partie : présence en base, présence sur champ de bataille — fiche d'étude

| | |
|---|---|
| **Concept** | Le plateau n'est pas la partie ; *board presence* (plateau entier) contre *battlefield presence* (lieux de score) ; conquérir contre tenir ; l'unité de sonde |
| **Source** | Unité `03`, §1.1 p. 11-12 — [`03-chapter-1-strategic-states.md`](../../books/mathematics-of-winning-positions/document/sections/03-chapter-1-strategic-states.md) |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : deux lectures d'état distinctes (présence en base, présence par champ de bataille) à la place de l'agrégat `on_board` ; conquérir et tenir sont deux options à coûts différents, jamais deux valeurs d'une même lecture** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

Deux joueurs expérimentés peuvent juger la même position de façon opposée sans que l'un se trompe : ils n'évaluent pas le même objet. Le livre sépare le **champ de bataille** (les lieux où l'on marque) du **plateau** (les deux bases, les deux champs de bataille, les unités qui s'y trouvent et les déplacements qu'elles rendent possibles). Occuper un champ de bataille est une **revendication sur un point** ; la présence de plateau est la **capacité totale** à contester, renforcer, punir, se replier et reconstruire. De là une tension propre à Riftbound : **conquérir** (entrer pour prendre ou refuser un point) et **tenir** (rester pour que l'adversaire n'entre pas librement) ne sont pas le même avantage. Tenir est souvent plus dur que conquérir, parce que celui qui tient a déjà posé du matériel à un endroit que l'adversaire peut planifier d'attaquer ; un maintien ne vaut que s'il est difficile ou coûteux à briser, ou s'il est adossé à une continuation qui punit la tentative. Certains decks envoient une petite unité remplaçable sur un champ de bataille non pour y investir, mais pour **poser une question** : ignorée, elle marque ; reprise à grands frais, l'adversaire gagne le combat local et perd la séquence autour.

## 2. La question qu'il pose pour le moteur

Notre vue de l'état distingue-t-elle la présence en base de la présence sur champ de bataille ? « Tenir » et « conquérir » sont-ils visibles pour l'évaluateur, ou se confondent-ils dans un compte d'unités sur le plateau ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | **public** : les zones Base et Battlefield et leur contenu sont publics (vérifié au `06-bilan`, règles 107.1.d, 109) |
| Portée | **plugin** : la base, le champ de bataille, la Might et le déplacement sont des notions de Riftbound ; l'idée « lieu de score ≠ réserve » est générique, mais aucun second jeu ne la demande encore |
| Nature | calcul (lectures d'état) ; interprétation en revue (« tu étais fort sur le champ, vide en base ») |
| Moment | partie et revue |
| Échelle | comptes et différences (échelle native : unités, Might) ; classes pour « tenable / fragile » |
| Coach | niveau 1 : les deux mots « plateau » et « champ de bataille » sont les premiers du parcours débutant ; niveau 2 : « ta base ne soutenait plus ton tour suivant » |
| Dépendances | `07-5-3` (valeur du point par `N(s)`), `07-5-4` (qualité de menace), `08-6-3` (conquête jugée sur la continuation, puissance remplaçable), `10-8-2` (mauvaise victoire) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Deux lectures d'état au lieu d'une.** Aujourd'hui `StateReading::OnBoard` agrège tout ce qui est « sur le plateau » au sens de la règle 106, base et champs de bataille confondus (vérifié le 2026-10-31 dans `Game/Decision/Scoring/StateReading.php`). C'est exactement la confusion que le chapitre nomme. On propose **présence en base** et **présence sur champ de bataille** (une lecture par lieu, agrégée au besoin), chacune en différence « moi moins lui » comme les quatre lectures actuelles. Les deux sont des **lectures** au sens du garde de `ActionFeature` (« une feature est une lecture, un poids est une opinion ») : la règle fait déjà lire ces zones au moteur, aucun seuil ni polarité n'est choisi. Le profil `uniform` reste à 1 partout.
2. **Conquérir et tenir sont deux options, pas deux valeurs d'une lecture.** Le gain d'une conquête est le point, lu par `N(s)` (`07-5-3`) ; le coût d'un maintien est le **matériel engagé** exposé au plan adverse, et il se juge par le **test de la menace** (`07-5-4`) : briser ce maintien est-il coûteux ou difficile, et une continuation punit-elle la tentative (`08-6-3`) ? Aucune lecture ne dit « ce maintien vaut X » ; c'est l'évaluateur qui compare les deux options sur l'état qu'elles créent (`03-1-3`).
3. **L'unité de sonde est un motif de Play**, pas un terme : « pression bon marché et remplaçable » est déjà `08-6-3` (puissance remplaçable). Le Playbook peut porter un Play « sonde » avec sa condition d'abandon (si l'adversaire reprend à grands frais, ne pas surenchérir).
4. **Vocabulaire du coach.** Le coach ne dit jamais « plateau » pour un champ de bataille ; « présence de plateau » et « présence sur champ de bataille » entrent au dictionnaire comme deux termes.

**Pourquoi :**
- Le chapitre fait de cette distinction le premier malentendu entre joueurs ; un moteur qui l'agrège reproduit le malentendu dans sa lecture.
- Séparer deux lectures n'ajoute aucune opinion ; pondérer base contre champ en ajouterait une, et cette pondération appartient aux classes d'importance de l'archétype (`11-9-4`), pas à la lecture.
- Un deck agressif et un deck de combo lisent la même séparation et la pèsent autrement : c'est ce que le chapitre 2 demandera.

**Alternatives considérées :**
- *Garder `on_board` seul* : refusé, c'est la confusion nommée par le livre.
- *Une lecture pondérée « présence utile »* : refusée, le poids serait une opinion déguisée en lecture.
- *Lire la Might engagée plutôt que les unités* : complémentaire, pas alternative ; voir Q40.

**Ce qui ferait changer la décision :** si, sur les scénarios mesurés, la séparation ne change jamais une décision sous aucun jeu de classes d'importance : on refusionnerait les deux lectures.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| présence en base (différence) | public (zone Base, 107.1.d) | condition |
| présence par champ de bataille (différence, par lieu) | public (zone Battlefield, 109) | condition |
| matériel engagé / conservé | public ; déjà candidat en `08-6-3` (ratio) | condition |

## 6. Ce que ça change au modèle

- **Confirme :** `08-6-3` (conquête jugée sur la continuation ; puissance remplaçable) ; `07-5-4` (le maintien se juge par la menace).
- **Précise :** le jeu des lectures d'état doit séparer base et champs de bataille ; `on_board` est un agrégat à scinder.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q2 (termes nommés : deux lectures), Q16 (Play « sonde »). **Nouvelle Q40** : la présence par champ de bataille se lit-elle par lieu (deux lectures en Duel, trois à trois joueurs) ou agrégée, et faut-il lire les unités ou la Might engagée ?

## 7. Suites

- Dictionnaire : « Présence de plateau / présence sur champ de bataille » (termes du projet, voisins §1.1), « Strategic State » (voir `03-1-2`).
- Variables : trois lignes reportées.
- À tester sur : une position où le joueur occupe les deux champs de bataille avec une base vide (exemple du livre), évaluée avant et après la séparation des lectures.
- Vérification faite : `StateReading` porte quatre lectures (`points`, `hand`, `might`, `on_board`), toutes en différence, aucune par zone.
- Fiches liées : `03-1-2`, `03-1-3`, `08-6-3`.

## 8. Réponse à Q40 (2026-10-31, Raulnet)

**Tranché :** la présence sur champ de bataille se lit **par lieu** (une lecture par champ de bataille : deux en Duel, trois à trois joueurs ; l'agrégat se recalcule au besoin, il n'est pas stocké), et chaque lieu porte **quatre lectures séparées**, jamais pondérées entre elles :

| Lecture (par lieu, en différence moi moins lui) | Ce qu'elle dit | Règle |
|---|---|---|
| unités présentes | la **revendication** : une sonde à 1 compte autant qu'un gardien | 109 |
| Might engagée | la **tenabilité** : ce qui décide d'un combat | 142.4.b |
| carte cachée (Hidden) | une carte face cachée posée à un champ que l'on contrôle, une au plus par lieu ; sa **présence** est publique, son identité ne l'est pas ; elle gagne Reaction le tour suivant et se joue en ignorant son coût | 811.1.b |
| équipement déployé (Deploy) | un Gear joué ou créé **au champ** lui-même ; il n'est pas rappelé au nettoyage et meurt si l'adversaire tient le lieu | 830.1.b |

**Pourquoi les deux dernières :** un compte d'unités ne les voit pas, et toutes deux sont de la présence au sens du chapitre : la carte cachée est une **continuation latente** attachée au lieu (ce qui adosse un maintien, `08-6-3`), le Gear déployé est du **matériel engagé** qui ne survit qu'au maintien (le coût de « tenir » du §1.1). Aucune des quatre n'est un terme dérivé : la règle fait déjà lire ces objets au moteur.

**Conséquence sur la décision proposée :** le point 1 passe de « deux lectures » à « présence en base » + « présence par champ de bataille, quatre lectures par lieu ». Le profil `uniform` reste à 1 partout ; c'est aux classes d'importance du deck (`11-9-4`) de dire si une carte cachée pèse pour cet archétype.
