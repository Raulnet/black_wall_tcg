# Le moteur de One Piece Card Game — point d'entrée

Ce fichier dit ce qu'est le moteur, où vit son code, comment son état est fait et quelles règles le tiennent. Il ne
porte **aucun compte** : les mesures vivent dans les fiches qui les ont produites (voir [Les mesures](#mesures)).

## Le Draft

<a id="draft"></a>

Le moteur est **en Draft** ([ADR 0223](../../../../../docs/adr/0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md),
[ADR 0250](../../../../../docs/adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)) :
un moteur en mémoire, sur les decks en place, qui sert à apprendre et peut être réécrit ou jeté. « Draft » veut dire
**aucun contrat stable** — pas de table, pas de migration, pas de route, pas d'écran, rien dans `make db`, aucune
version d'état promise, aucune des trois interfaces de siège du Core. Il garde les gardes du dépôt (tests, `stan`,
conventions de taille) et n'importe aucune classe d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : le moteur de Riftbound
se lit pour la méthode, jamais pour le code. **En sortir est un ADR.**

## Où vit le code

<a id="code"></a>

Tout le moteur est sous [`Game/`](../../Game/), et **chaque classe y porte l'attribut `#[Draft]`**
([`Game/Draft.php`](../../Game/Draft.php)), qui vit lui-même dans `Game/` et se porte : il disparaîtra avec le Draft.
Le garde `tests/Plugin/OnePieceCardGame/Game/DraftGuardTest.php` tient les deux moitiés de la règle — toute classe de
`Game/` porte l'attribut ; rien hors de `Game/` (ni `Ast/`, ni `Command/`, ni le Core, ni un autre plugin) ne nomme
une classe qui le porte.

| où | quoi |
|---|---|
| `Game/State/` | l'état d'une partie et ses vocabulaires fermés : zones, phases, étapes du combat, états d'une DON!!, causes de fin — chaque valeur cite sa règle, vérifiée par le parseur du règlement |
| `Game/State/GameStateInvariants.php` | le vérificateur que les tests de chaque fiche appellent |
| `Game/LiveGame.php`, `Game/PaymentBuffer.php` | la partie en cours : l'état enregistré, et **à côté**, le tampon de paiement |

## Comment l'état est fait

<a id="etat"></a>

- **Immuable** : des objets `readonly` dont chaque `with…` rend un nouvel état ; aucune méthode ne vérifie une règle,
  aucune ne porte une préférence.
- **Sérialisable** en un tableau JSON stable (`toArray()` / `fromArray()`), relu à l'octet ; une relecture **lève**
  sur une clef manquante, un type faux ou une valeur inconnue.
- **Les neuf zones** de `3.1.1`, par leur règle (`3.2` → `3.10`). Sept tiennent des cartes, en **liste ordonnée dont
  l'indice 0 est le dessus** (le dessus du deck, de la Vie, de la Défausse) ; le deck DON!! et la zone de Coût sont
  **dérivés** des DON!! dont l'état le dit.
- **Une identité par carte et par DON!!**, attribuée par position dans la liste de deck (`s0-c00` le Leader, `s0-c01`
  → `s0-c50` le deck dans l'ordre de la liste, `s0-d01` → `s0-d10` les DON!!) : la même liste rend les mêmes
  identités, un mélange réordonne sans renommer. L'identité n'est **pas** secrète : la projection par siège (E6)
  renomme les cartes cachées.
- **Une DON!! a un état sur quatre** (au deck DON!!, redressée ou épuisée en zone de Coût, donnée) et, donnée, elle
  **pointe vers la carte qui la porte** ; la carte ne liste pas ses DON!!. Une seule source de vérité : une carte qui
  quitte le terrain laisse un porteur introuvable, que le vérificateur signale.
- **Complet** (E5-7) : l'identité et l'ordre des cartes cachées sont gardés, pour qu'une projection par siège soit une
  fonction de plus. Aucune projection ici.
- **Les places à remplir** sont posées vides et typées : les effets en cours (fiche 3.1), la demande en attente
  (fiche 1.3).

## Rien que ce que rien ne redérive

<a id="rien-de-derive"></a>

**Aucune puissance, aucun coût courant n'est stocké** (E5-5) : ils se recalculent à chaque lecture depuis la carte
imprimée, les DON!! données pendant le tour de leur propriétaire (`6.5.5.2`) et les effets en cours. Un test parcourt
l'état sérialisé et refuse toute clef qui en porterait un.

## Rien par carte

<a id="rien-par-carte"></a>

Le moteur **exécute ce que l'artefact `CardAst` dit** ([`document/ast/`](../ast/README.md)). Aucun numéro de carte,
aucun nom de carte n'est écrit sous `Game/` ; une carte qu'il ne sait pas exécuter est un manque nommé — de l'AST ou du
moteur —, jamais un cas particulier dans le code. `NothingPerCardTest` balaie le répertoire.

## La mécanique applique, la décision choisit

<a id="mecanique-et-decision"></a>

L'état et ses transitions ne contiennent aucune préférence ; une politique de siège ne contient aucune règle
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

## Le fait et le tampon

<a id="fait-et-tampon"></a>

**Un mouvement de DON!! qui paie n'est pas un fait**
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
le paiement en cours vit dans un **tampon** tenu par le serveur, visible des deux joueurs, jamais dans un état
sérialisé, un snapshot ou le journal. Le paiement effectué, le tampon est vidé et **un** fait s'écrit — le jeu avec
son paiement. **Donner une DON!! est une action**, enregistrée comme un fait. Dans le Draft, le tampon est un champ de
`LiveGame`, à côté de `GameState` et non dedans ; revenir à un état enregistré le perd, et c'est voulu.

## Les mesures

<a id="mesures"></a>

- ce que les decks en place demandent au moteur : [`decks.md`](decks.md) (fiche 0.1) ;
- la forme et la taille d'un état : la fiche [E5/1.1](../../../../../docs/tasks/one-piece/E5-moteur/1.1-le-vocabulaire-et-l-etat.md#mesures) ;
- l'avancement du moteur : le [README de l'étape](../../../../../docs/tasks/one-piece/E5-moteur/README.md), jamais ici.
