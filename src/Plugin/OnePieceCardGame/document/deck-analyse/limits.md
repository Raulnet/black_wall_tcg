# Les limites de l'analyse de deck One Piece

L'analyse ne lit **aucun texte d'effet** : elle compte ce que le règlement impose à toute partie
([`game-model.md`](game-model.md#ce-qui-n-est-pas-compte)). Chaque ligne ci-dessous dit ce qui n'est pas mesuré et ce
qui le débloquerait. Les numéros sont ceux de `../OnePiece_Regles_completes_fr_FR.md`, à points.

**Tout ce qui dépend d'un effet attend E4** — le compilateur du texte de carte et son index des effets
([README de E4](../../../../../docs/tasks/one-piece/E4-compilateur/README.md)). Les lignes marquées « E4 » ci-dessous
ne se redisent pas.

<a id="effets"></a>
## Ce qu'un effet change

| Ce qui n'est pas mesuré | Règle | Ce qui le débloquerait |
|---|---|---|
| <a id="pioche-par-effet"></a>la pioche, la recherche et le retrait par effet : les cartes vues sont la main et les pioches de la phase de Pioche, rien d'autre | 6.3.1 | E4 : l'index des effets qui piochent, cherchent ou retirent |
| <a id="don-par-effet"></a>les DON!! gagnés, rendus ou donnés par un effet, et `[DON!! −X]` : la ressource est la table déterministe | 6.4.1, 10.2.10 | E4 : les effets qui ajoutent ou rendent des DON!!, et le coût `[DON!! −X]` d'une capacité |
| <a id="reduction-de-cout"></a>la réduction de coût : une carte est jouable sur son coût imprimé | 2.7.6 | E4 : les effets qui modifient un coût, et leur condition |
| <a id="leader"></a>la capacité du Leader : le Leader ne pèse que par sa Vie, sa puissance et ses couleurs | 2.9 | E4 : le texte compilé du Leader |
| <a id="synergies-de-type"></a>les synergies de type : `composition.by_type` dit combien d'exemplaires portent un type, pas quel type le Leader ou une carte récompense | 2.4 | E4 : les sélecteurs de type des effets compilés |
| <a id="valeurs-modifiees"></a>la Vie, le coût ou le Contre modifiés par un effet : chacun est lu tel qu'imprimé | 2.9.4, 2.7.6, 2.10.3 | E4 : les effets qui modifient ces valeurs |

<a id="partie"></a>
## Ce qui dépend de la partie

- <a id="vie-en-main"></a>**La Vie perdue qui rejoint la main** (7.1.4.1.1.2) n'agrandit pas les cartes vues : elle
  dépend de ce que l'adversaire inflige, pas du deck. *Débloquerait* : un modèle de la partie adverse (une simulation),
  qu'aucune task de l'analyse ne porte.
- <a id="vue-pas-en-main"></a>**« Vue » ne dit pas « encore en main »** : une carte vue au tour T peut avoir été jouée,
  défaussée pour un Contre (7.1.3.1.1) ou posée. `playability`, `counter_density` et `blocker_density` sont des
  probabilités d'avoir **vu**, jamais de **tenir**. *Débloquerait* : une simulation de partie, hors analyse.
- <a id="mulligan"></a>**Aucune politique de mulligan** : `mulligan_gain` dit ce que la repioche offre au mieux
  (5.2.1.6, 5.2.1.6.1), jamais quand repiocher. *Débloquerait* : une politique nommée, mesurée sur des parties — ce qui
  demande un moteur.

<a id="corpus"></a>
## Ce qui vient du corpus et de la ligne de base

- <a id="type-deux-langues"></a>**Un type s'écrit dans la langue de l'impression jouée** : le corpus fusionne les deux
  listes ([ADR 0203](../../../../../docs/adr/0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md)),
  donc un même type peut donner deux groupes `type:…` et deux chemins de ligne de base qui ne se comparent pas
  ([le constat](corpus-baseline.md#ce-qui-est-distribue)). *Débloquerait* : la face anglaise de chaque carte
  ([E4/1.1](../../../../../docs/tasks/one-piece/E4-compilateur/1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md)),
  qui donne un nom de type par carte quelle que soit l'impression.
- <a id="chemins-partiels"></a>**Des chemins de ligne de base partiels ou constants** : un chemin `type:…` n'existe que
  sur les decks qui jouent ce type, et une part des chemins ne distingue aucun deck par construction — tous deux
  nommés dans [`corpus-baseline.md`](corpus-baseline.md#bruit), leurs comptes dans sa task. *Débloquerait* : plus de
  listes dans `Resources/Decks/` pour les partiels ; rien pour les constants, qui sont la forme des payloads.

<a id="contrat"></a>
## Ce que le contrat refuse ou emprunte

- <a id="checklist"></a>**L'analyse dépend d'une classe de l'écran du constructeur** : `legality` nomme une carte
  accusée par son numéro au moyen de `OnePieceDeckChecklist::numbers()` (`Deck/Build/State/`), qui sert d'abord
  l'écran. *Débloquerait* : déplacer cette conversion hors de `Build/State/`, vers la légalité elle-même — un
  déplacement de code, sans changement de sortie.
- <a id="parametre-inconnu"></a>**Un paramètre inconnu est refusé**, jamais recopié : `parameters` ne porte que
  `onThePlay` ([utilisation](README.md#utilisation)). Les tours mesurés (1 à 10) et les deux sièges sont fixes (⚖️ E3-5,
  [ADR 0204](../../../../../docs/adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)).
  *Débloquerait* : un paramètre ancré dans une règle, ajouté avec sa task.
- <a id="ecran"></a>**Aucun écran d'analyse** (palier B) : les payloads se lisent en base ou par la commande.
  *Débloquerait* : le palier B du [cadrage de l'étape](../../../../../docs/tasks/one-piece/E3-analyse-de-deck/CADRAGE.md).
