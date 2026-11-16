# One Piece — E4 : cadrage proposé

**Statut :** validé par Raulnet le 2026-11-16 ([ADR 0207](../../../adr/0207-e4-one-piece-s-ouvre-le-compilateur-du-texte-anglais-palier-a.md)) ;
E4-1 et E4-2 tranchés par lui ([ADR 0206](../../../adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md) :
l'anglais est la langue de référence du compilateur, le français un plus ; une carte se compile une fois, par
numéro), E4-3 à E4-9 pris sur leur recommandation ; les dix-neuf fiches sont dans le [README](README.md).
**Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E4, [ADR 0204](../../../adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)
(E3 puis E4), [`docs/CARDAST.md`](../../../CARDAST.md) (ce que le pipeline de Riftbound a appris, **pour la méthode
seulement**), les chapitres 2, 4, 8 et 10 des Règles complètes, et le corpus tel qu'il est en base.

## Ce que le corpus donne à compiler — mesuré le 2026-11-16

Par numéro de carte (une carte, pas une impression — [ADR 0191](../../../adr/0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md)) :

| | Français | Anglais | Total |
|---|---|---|---|
| Cartes | 1 948 | 993 | 2 941 |
| Cartes avec un texte | 1 761 | 843 | 2 604 |
| Textes distincts | 1 698 | 803 | — |
| Cartes avec un `[Déclenchement]` | 326 | 206 | 532 |
| Longueur moyenne d'un texte (caractères) | 203 | 162 | — |
| Longueur maximale | 409 | 372 | — |
| Termes entre crochets distincts (occurrences) | 176 (3 056) | 106 (1 312) | — |

- 337 Personnages n'ont aucun texte ; tout Leader, Événement et Lieu en a un. 62 Sets.
- Les crochets portent **deux choses** : un mot-clef du dictionnaire (`[Jouée]` 751, `[Bloqueur]` 285,
  `[Activation : Principale]` 267, `[Une fois par tour]` 232, `[Principale]` 213, `[Contre]` 154…) et un **nom de
  carte** (`[Monkey D. Luffy]` 30, `[Sanji]` 20…) — `bracket-exclusions.json` les sépare déjà (E1).
- Formes relevées dans les textes français : « Puis, » dans 437 textes, une condition en « Si » dans 501, « à la
  place » dans 75, un type entre accolades (`{Marine}`) dans 573, un type entre guillemets (`«Équipage de Roger»`)
  dans 110, une parenthèse dans 258. Les textes anglais écrivent le coût en DON!! par un symbole cerclé (36 textes) ;
  aucun texte français ne le fait.
- **Deux langues, un seul jeu** : les 993 cartes anglaises sont celles des Sets que la liste française ne sert pas
  ([ADR 0199](../../../adr/0199-les-sets-absents-de-la-liste-francaise-viennent-de-la-liste-officielle-anglaise.md)) ;
  aucune carte n'a ses deux textes.

## Ce que le règlement dit d'un texte de carte

| Fait | Règle | Ce qu'il donne à la structure compilée |
|---|---|---|
| Le texte s'applique dans l'ordre, du haut vers le bas | 2.8.3 | une carte est une **liste ordonnée** d'effets |
| Une note explicative entre parenthèses n'influence pas le jeu, sauf exception | 2.8.4.1, 2.8.4.2 | une parenthèse est écartée **et comptée**, jamais lue en silence |
| Quatre catégories : automatique, d'activation, permanent, de remplacement | 8.1.3 | la catégorie de chaque effet, fermée |
| Les automatiques se nomment `[Jouée]`, `[En attaquant]`, `[En bloquant]`, `[En cas de KO]`, `[Fin de votre tour]`, `[Fin du tour adverse]`, ou « quand… » | 8.1.3.1.1 | la fenêtre d'activation |
| Les effets d'activation sont `[Activation : Principale]` ou `[Principale]` | 8.1.3.2.1 | idem |
| Un effet de remplacement contient « à la place » | 8.1.3.4 | ce qu'il remplace, et par quoi |
| Ponctuel ou continu, avec une durée | 8.1.4 | la durée (« pour tout le tour », « pour tout le combat ») |
| Ce qui précède les deux points est le coût d'activation | 8.3.1, 8.3.1.5, 8.3.1.6 | coût et effet sont deux champs ; le symbole DON!! et « DON!! −X » sont des coûts |
| « peut », « pouvez » : l'effet ou le coût est optionnel | 8.1.2, 8.3.1.4 | un drapeau d'option, sur l'effet ou sur le coût |
| « Jusqu'à X » : entre 0 et X, choisi à l'application | 4.8 | la borne d'un choix |
| « Si » lie la clause suivante ; « puis » ne la lie pas | 4.10.1, 4.10.2 | le lien entre deux clauses n'est pas le même |
| `[DON!! xX]`, `[Votre tour]`, `[Tour adverse]`, `[Une fois par tour]` | 10.2.9, 10.2.11 à 10.2.13 | des conditions de validité, pas des fenêtres |

**Ce que la mesure dit de la difficulté** : les textes sont courts (deux à trois phrases), très formulaires, et leur
ossature — `[fenêtre] [restriction] condition, coût : instruction. Puis, instruction.` — est celle que le règlement
décrit. La variété est dans les **sélecteurs** (« jusqu'à 1 Personnage adverse épuisé ayant un coût de 4 ou moins »,
« de type {Marine} », « incluant «…» dans son type », « vos [Baggy] ») et dans le vocabulaire des verbes, pas dans la
syntaxe.

## Ce que l'étape construit

Un pipeline hors ligne, déterministe, sous `src/Plugin/OnePieceCardGame/Ast/`, écrit pour ce jeu :

```
texte de la carte ─► lexeur ─► segmenteur ─► grammaire ─► assembleur ─► artefact JSON validé
   (text, triggerText)  jetons     effets,       clauses →      + diagnostics      + journal de run
                                   coût : effet   nœuds
```

- **Un artefact par numéro de carte**, à deux sections (`text`, `trigger`), validé par
  `Resources/Schema/CardAst.schema.json`, version `1.0`.
- **Des dictionnaires fermés** dans `Resources/Dictionary/` : verbes d'instruction, fenêtres, restrictions, durées,
  zones, états, comparateurs. Chaque entrée cite sa règle quand le règlement la définit.
- **Trois rapports**, comptés **par Set** : non résolu (un nœud n'a pas pu être construit), non parsé (un nœud a été
  construit en jetant du texte), écarts (carte abandonnée, référence pendante, parenthèse écartée, clause consommée
  sans être représentée).
- **Aucune classe de `Plugin/Riftbound/Ast/`** n'est importée (⚖️ OP-8, ADR 0064). Ce qui se reprend est la
  discipline de `docs/CARDAST.md` : un état se demande à une commande, il ne se recopie pas ; un rapport dit ce qu'il
  ne peut pas voir ; une perte de sens sans échec de parsing doit avoir son rapport.

## ⚖️ à trancher

- **E4-1 — Les deux langues. Tranché par Raulnet** ([ADR 0206](../../../adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)) :
  **l'anglais est la langue de référence**, comme pour les autres jeux ; le français est un plus. La structure
  compilée ne contient aucun mot d'une langue ; le lexeur et les tables de formes sont paramétrés par la langue. Le
  **palier A** compile le texte anglais de chaque carte ; le **palier B** ajoute le lexique français sur la même
  grammaire. **Conséquence en amont** : le corpus ne porte l'anglais que pour 993 cartes sur 2 941 — la liste
  officielle anglaise sert tous les Sets, 25 de ses pages sont en cache. Il faut donc récolter le reste et faire
  porter au corpus la **face anglaise** de chaque carte (nom, types, texte, `[Trigger]`) à côté de la française ;
  l'affichage garde « le français gagne » (ADR 0203). Une carte que la liste anglaise ne sert pas est rapportée,
  jamais traduite.
- **E4-2 — Le grain. Tranché par Raulnet** (même ADR) : une carte se compile **une fois, par numéro**. Le corpus
  compte 4 661 impressions pour 2 941 numéros : les 1 720 doubles (illustrations alternatives, réimpressions) ne
  donnent lieu à aucun second travail. Une réimpression au texte divergent est déjà rapportée par la E1/2.1.4 et
  n'est pas compilée à part.
- **E4-3 — Où vivent les artefacts.** Recommandation : **générés, non suivis** (`Resources/Knowledge/CardAst/`,
  ignoré par git, comme Riftbound) ; ce qui est **suivi** est un fichier de couverture par Set
  (`resources/ast-coverage/one_piece.json` : cartes, résolues, non parsées, écarts), que la régénération fait bouger
  par un diff — le même garde que la ligne de base de deck.
- **E4-4 — L'ordre d'avancée.** Recommandation : un **Set témoin** d'abord, `OP-01` (le premier Set, déjà
  en cache en anglais : la grammaire peut commencer pendant que la récolte se complète), mené de bout en bout — lexeur, segmenteur, grammaire, rapports — jusqu'à ce que ses trois rapports soient à
  zéro ou que chaque reste soit nommé ; puis les Sets **dans l'ordre du sélecteur**, un Set par task,
  couverture publiée à chaque livraison. Aucune carte n'est écartée parce qu'elle est moins rentable.
- **E4-5 — Les parenthèses.** Recommandation : une note explicative est **écartée et comptée** dans le rapport des
  écarts, par carte (2.8.4.1) ; une parenthèse qui n'est pas la note d'un mot-clef du dictionnaire est un **écart
  nommé** à relire, pas un texte jeté (2.8.4.2).
- **E4-6 — Un nom de carte entre crochets.** Recommandation : `[Monkey D. Luffy]` est un sélecteur par **nom**,
  distinct d'un mot-clef ; il se résout contre les noms du corpus, et un nom que le corpus ne porte pas est une
  **référence pendante** rapportée. Un type entre accolades ou entre guillemets suit la même règle contre les types.
- **E4-7 — Le vocabulaire des verbes.** Recommandation : il se **relève avant de s'écrire** — une task de V0 recense
  sur le corpus anglais les formes de verbe, de sélecteur, de durée et de coût, avec leur compte, et c'est ce
  recensement qui fixe la première version des dictionnaires. Aucun verbe n'entre sans au moins une carte qui
  l'imprime.
- **E4-8 — Ce qui consomme l'artefact.** Rien avant E5. Recommandation : pour qu'une structure sans lecteur ne perde
  pas de sens en silence, chaque Set livré porte des **tests d'or** — une vingtaine de cartes par Set, l'artefact
  attendu relu à la main — et un index des effets par famille (`onepiece:index:build`), qui est ce que la seconde
  vague de KPI de E3 lira (pioche, recherche, retrait par effet).
- **E4-9 — La fermeture.** Le critère de la roadmap est « `onepiece:ast:generate` couvre le corpus ».
  Recommandation : l'étape se ferme en deux temps, comme E2 — palier A fermé quand le texte anglais de chaque Set est couvert
  et les comptes publiés ; le palier B (le lexique français) se décide après.

## Découpage proposé (palier A)

| Task (grain d'un contrat ou d'un service) | Vague |
|---|---|
| La récolte anglaise complète : les pages de la liste officielle anglaise que le cache n'a pas, reprises sur le cache, et ce qu'elle ne sert pas | V0 |
| Le recensement des formes du corpus anglais : fenêtres, restrictions, verbes, sélecteurs, durées, coûts, avec leur compte et les textes qui n'entrent dans aucune | V0 |
| Le corpus porte la face anglaise de chaque carte : brut et normalisé montés de version, `card_one_piece`, l'import (ADR) | V1 |
| `CardAst.schema.json` 1.0 : la carte, ses deux sections, l'effet (catégorie, fenêtre, restrictions, condition, coût, instructions, durée), le sélecteur | V1 |
| Les dictionnaires fermés et leurs schémas, issus du recensement | V1 |
| Le lexique anglais : les formes imprimées de chaque entrée de dictionnaire | V1 |
| `OnePieceTextLexer` : crochets, accolades, guillemets, nombres, symboles de DON!!, ponctuation, parenthèses | V2 |
| `OnePieceEffectSegmenter` : une carte → ses effets ; en-tête, condition, coût avant les deux points, clauses liées par « then » et « if » | V2 |
| `OnePieceSelectorParser` : « up to X », le propriétaire, la catégorie, les filtres (coût, puissance, type, nom, état) | V2 |
| `OnePieceInstructionParser` : une clause → un nœud d'instruction du dictionnaire | V2 |
| `OnePieceCostParser` : le coût d'activation, DON!! compris | V2 |
| `OnePieceAstAssembler` : assemble, résout les références de nom et de type, pose les diagnostics | V3 |
| `OnePieceAstValidator` : l'artefact contre son schéma | V3 |
| `onepiece:ast:generate` et son journal de run | V4 |
| Les trois rapports, comptés par Set, et `make onepiece-ast-report` | V4 |
| Le fichier de couverture suivi et son garde | V4 |
| `OP-01`, le Set témoin, mené à zéro ou à des restes nommés, avec ses tests d'or | V5 |
| Un Set par task, dans l'ordre du sélecteur (tasks insérées au fil des livraisons) | V5 |
| `onepiece:index:build`, l'index des effets par famille | V5 |
| La documentation du pipeline (`document/ast/`) et le `CLAUDE.md` du plugin | V5 |

Dix-sept tasks jusqu'au Set témoin, puis une par Set. Le nombre de tasks de Set n'est pas promis : il dépend de ce
que le recensement trouve.

## Ordre de grandeur, dit franchement

C'est la plus grosse étape du chantier. Le pipeline de Riftbound a demandé plusieurs dizaines de sessions pour 1 409
cartes d'un texte plus long et moins formulaire ; celui-ci aura environ 2 600 textes anglais courts et réguliers (843 sont en
base, le reste vient de la récolte), mais part de zéro. Le recensement de V0 est ce qui transforme cet ordre de grandeur en nombre : il dit combien de
formes distinctes couvrent quelle part du corpus.

## Hors périmètre proposé

L'exécution des effets (E5) ; la seconde vague de KPI de deck (elle se cadre dans E3 quand l'index existe) ; le
lexique français (palier B) ; les FAQ et les errata hors du texte imprimé ; les cartes DON!! (la source n'en liste
aucune) ; toute traduction.
