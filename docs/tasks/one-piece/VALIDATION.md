# Validation manuelle — One Piece Card Game

> **Les identifiants de jeu dans les URL** — sur une base recréée par `make db` : Riftbound `game=1`, One Piece
> `game=2`, Magic `game=3` (`make db` crée One Piece avant d'importer le règlement de Magic). Les URL de cette fiche
> sont écrites pour cette base-là. Sur une base **migrée sans être recréée** (celle de dev au 2026-11-15), One Piece
> est `game=3` et Magic `game=2` : `SELECT id, slug FROM game` le dit, et le sélecteur de jeu de la barre de
> navigation évite d'avoir à le savoir.

Fiche du chantier `one-piece`, cochée par Raulnet : dans le navigateur par `make checklist`, ou dans l'éditeur. Gabarit :
[`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md#gabarit-validation). Une section par scénario, numérotée, avec
l'étape qui le livre ; **une observation par ligne**. Les scénarios de E1 et E2 arrivent avec les tasks qui les
livrent.

Préalable commun à toute la fiche, sur une base fraîche (les identifiants de jeu sont alors `riftbound` = 1,
`magic` = 2, `one_piece` = 3 ; sur une autre base, prendre celui que le sélecteur de jeu affiche) :

```console
make start
make db
```

## 1. Le règlement One Piece s'ouvre dans `/rules` (E0)

Référence : E0/4.1, E0/5.1 ; `src/Controller/RuleController.php` (le jeu se choisit par `?game=<id>`)

- [ ] **La page du règlement sert le jeu**
  - Étant donné la base chargée par `make db`
  - Quand j'ouvre `/rules?game=2`
  - Alors le titre de la page est « One Piece Card Game rules »
  - Et la révision affichée est `28/08/2026`
  - Et la table des matières liste onze chapitres, de « 1 Présentation du jeu » à « 11 Divers »
- [ ] **Le jeu se choisit aussi par le sélecteur**
  - Étant donné la page `/rules?game=1` (Riftbound)
  - Quand je choisis One Piece Card Game dans le sélecteur de jeu
  - Alors la page affiche le règlement One Piece

## 2. Une règle se trouve par son numéro (E0)

Référence : E0/1.1.3 (numéros à points, ADR 0183), E0/5.1

- [ ] **Un numéro saisi ouvre sa fiche**
  - Étant donné la page `/rules?game=2`
  - Quand je saisis `7.1.3` dans le champ de recherche et valide
  - Alors j'arrive sur `/rules/7.1.3?game=2`
  - Et la fiche affiche « Étape de Contre »
  - Et sa sous-règle `7.1.3.1` est listée sous « Précisions »
- [ ] **Un mot-clef se trouve par la recherche**
  - Quand je saisis `Bloqueur` dans le champ de recherche et valide
  - Alors les résultats contiennent `10.1.4` « [Bloqueur] »
- [ ] **Le numéro à tirets du PDF n'est pas une adresse**
  - Quand j'ouvre `/rules/7-1-3?game=2`
  - Alors la page n'affiche pas la règle `7.1.3`

## 3. Une règle de profondeur 6 et son fil d'Ariane (E0)

Référence : E0/5.1.2 (fil d'Ariane, retrait de profondeur 6), ⚖️ E0-9

- [ ] **La règle la plus profonde se lit**
  - Quand j'ouvre `/rules/7.1.4.1.1.1?game=2`
  - Alors le texte commence par « Si l'adversaire n'a plus de Vie »
- [ ] **Le fil d'Ariane montre chaque ancêtre une fois**
  - Alors le fil d'Ariane commence par « 7 Attaques de carte et combats »
  - Et ce chapitre n'y apparaît qu'une fois
  - Et il se poursuit par `7.1`, `7.1.4`, `7.1.4.1`, `7.1.4.1.1`, puis `7.1.4.1.1.1`
- [ ] **Le retrait suit la profondeur**
  - Quand j'ouvre `/rules?game=2&section=7`
  - Alors `7.1.4.1.1.1` est plus en retrait que `7.1.4.1.1`

## 4. Un renvoi se suit d'un clic (E0)

Référence : E0/2.2 (les renvois du document), E0/5.1.2 (les liens)

- [ ] **Un renvoi du texte est un lien**
  - Quand j'ouvre `/rules/7.1.1.4?game=2`
  - Alors « 7.1.2 » et « 7.1.5 » sont des liens dans le texte de la règle
- [ ] **Le lien mène à la règle citée**
  - Quand je clique sur « 7.1.2 »
  - Alors j'arrive sur `/rules/7.1.2?game=2`
  - Et la fiche affiche « Étape de Blocage »
- [ ] **La règle citée sait qui la cite**
  - Alors le bloc « Voir aussi » de `7.1.2` indique que `7.1.1.4` cite cette règle

## 5. Le texte est en français (E0)

Référence : E0/1.2 (ADR 0180), E0/5.1, E0/5.1.2

- [ ] **La page sert la langue de référence du jeu**
  - Quand j'ouvre `/rules/1.2.1?game=2`
  - Alors le texte est « La partie se termine lorsque l'un des deux joueurs perd la partie. … »
  - Et aucun « Pas de texte pour la locale » n'apparaît
- [ ] **L'API dit la même langue**
  - Quand j'ouvre `/api/rules/one_piece/1.2.1`
  - Alors `meta.locale` vaut `fr_FR`
  - Et `data.text` est le texte français de la règle

## 6. Riftbound et Magic sont comme avant (E0)

Référence : E0/5.1 (22 URL identiques), E0/5.1.2 (⚖️ E0-8 : seule l'entrée répétée du fil d'Ariane de Magic disparaît)

- [ ] **Riftbound n'a pas bougé**
  - Quand j'ouvre `/rules/103.2.b?game=1`
  - Alors le texte de la règle est en anglais
  - Et la révision affichée est `2026-10-09`
- [ ] **Magic n'a perdu que son doublon de fil d'Ariane**
  - Quand j'ouvre `/rules/100.1?game=3`
  - Alors le texte de la règle est en anglais
  - Et « 100 General » n'apparaît qu'une fois dans le fil d'Ariane
- [ ] **Les renvois de Riftbound restent des liens**
  - Quand j'ouvre une règle Riftbound qui cite « rule N »
  - Alors le renvoi est un lien, comme avant

## 7. Le garde des règlements est vert (E0)

Référence : E0/1.1.1, E0/2.3, E0/2.4 (`tools/rules/onepiece/rules.mk`)

- [ ] **Les quatre gardes de One Piece passent**
  - Quand je lance `make rules-check GAME=onepiece` sur l'hôte
  - Alors la sortie dit `OnePiece_Regles_completes_fr_FR.md : à jour.`
  - Et elle dit `RULES_INDEX.md : à jour.`
  - Et elle dit que les 11 chapitres de `sections/` sont à jour
  - Et les tests de l'outillage finissent sur `OK`
- [ ] **Le garde d'avant-merge passe pour tous les jeux**
  - Quand je lance `make rules-check`
  - Alors la sortie finit sans erreur

## 8. Les cartes One Piece s'importent (E1)

Référence : E1/4.4 (`onepiece:cards:import`), E1/4.5 ; tant que la 4.2 n'est pas livrée, `make db` n'importe aucune
carte One Piece

- [ ] **Le corpus entre en base sans réseau**
  - Étant donné la base chargée par `make db`
  - Quand je lance `make onepiece-cards-import ARGS="--no-images"`
  - Alors la sortie finit sur `[OK] Import terminé.`
  - Et elle dit `Cartes refusées : 0`
- [ ] **La liste One Piece s'ouvre**
  - Quand j'ouvre `/cards?game=2`
  - Alors le compteur d'en-tête affiche `4661` — une ligne par impression, 2 941 numéros (E1/3.1.1, E1/2.1.6)
  - Et la plage affiche « 1–36 of 4661 · page 1 of 130 »
  - Et la grille montre 36 cartes One Piece, et aucune carte Riftbound
  - Et les cartes sont rangées par numéro, `EB01-001` en premier, les impressions d'un numéro à la suite
- [ ] **Les Sets sont ceux du sélecteur, rangés par famille**
  - Étant donné la page `/cards?game=2`
  - Quand j'ouvre la liste des Sets de « Filters »
  - Alors elle commence par « BOOSTER PACK -ROMANCE DAWN- [OP-01] » (un Set de la liste anglaise, E1/2.1.6) et finit par « Carte promo » puis « Carte
    d'autres produits »
  - Et l'ordre est `OP-01 … OP-18` (`OP14-EB04`, `OP15-EB04` entre `OP-13` et `OP-16`), `EB-01`, `EB-02`, `EB-03`,
    `EB-05`, `PRB-01`, `PRB-02`, `ST-01 … ST-36`
  - Et « BOOSTER -AVENTURE SUR L'ÎLE DE DIEU- [OP15-EB04] » affiche 196 cartes
  - Et leurs images viennent du site officiel (`--no-images` garde l'adresse distante : le navigateur la charge)

## 9. La barre de filtres de One Piece (E1)

Référence : E1/5.1 (`templates/card/one_piece/_filters.html.twig`), E1/2.4 (les paramètres), E1/3.2 (les comptes)

- [ ] **La barre propose les critères du jeu, pas ceux de Riftbound**
  - Étant donné la page `/cards?game=2`
  - Quand j'ouvre « Filters »
  - Alors la barre montre Texte, Set, [Déclenchement], Coût, Puissance, Catégorie, Couleur, Attribut, Contre, Bloc,
    Rareté et Mot-clef
  - Et elle ne montre ni « Domain », ni « Type / tag », ni « Legality », ni « Deck »
  - Et chaque option affiche son nombre de cartes (Couleur : Rouge 867, Vert 784, Bleu 817, Violet 796, Noir 766,
    Jaune 775)
  - Et les mots-clefs sont écrits par leur forme imprimée (`[Bloqueur]`, `[Jouée]`), du plus au moins fréquent
  - Et `[Fin du tour adverse]`, qu'aucune carte ne porte, n'apparaît pas ; `Défausser` y est, porté par les 10 cartes
    anglaises qui impriment `Trash` (E1/2.1.6)
- [ ] **Filtrer par couleur**
  - Quand je coche « Rouge » et clique « Apply filters »
  - Alors l'URL porte `color[]=rouge`
  - Et le compteur affiche « 867 of 4661 »
  - Et une puce « Couleur Rouge » est affichée
- [ ] **Filtrer par mot-clef**
  - Étant donné la page `/cards?game=2`
  - Quand je coche « [Bloqueur] » et applique
  - Alors le compteur affiche « 663 of 4661 »
- [ ] **Filtrer par plage de coût**
  - Étant donné la page `/cards?game=2`
  - Quand je choisis Coût « de 2 » « à 4 » et applique
  - Alors l'URL porte `cost_min=2&cost_max=4`
  - Et une puce « Coût 2–4 » est affichée
- [ ] **Combiner deux filtres**
  - Quand j'ouvre `/cards?game=2&color[]=rouge&keyword[]=blocker&cost_min=2&cost_max=4`
  - Alors le compteur affiche « 79 of 4661 »
  - Et trois puces sont affichées : Couleur Rouge, Coût 2–4, Mot-clef [Bloqueur]
  - Et la barre ouverte montre « Rouge » et « [Bloqueur] » cochés, Coût 2 à 4 choisi
- [ ] **Une puce se retire, « Clear all » garde le jeu**
  - Quand je clique la croix de la puce « Couleur Rouge »
  - Alors les deux autres puces restent
  - Quand je clique « Clear all »
  - Alors j'arrive sur `/cards?game=2`, la liste One Piece sans filtre
- [ ] **Paginer garde les critères**
  - Étant donné la page `/cards?game=2&color[]=noir`
  - Quand je clique la page 2
  - Alors la plage affiche « 37–72 of 766 · page 2 of 22 »
  - Et « Noir » reste coché, la puce « Couleur Noir » reste affichée
- [ ] **Une valeur inconnue est dite, pas appliquée**
  - Quand j'ouvre `/cards?game=2&color[]=zzz`
  - Alors la page s'affiche, sans erreur
  - Et elle dit « Ignoré : Couleur « zzz » »
  - Et le compteur affiche `4661`, sans puce

## 10. La fiche d'une carte One Piece (E1)

Référence : E1/5.1 (`templates/card/one_piece/detail.html.twig`)

- [ ] **Une fiche montre la carte entière**
  - Étant donné la page `/cards?game=2&q=OP16-001`
  - Quand j'ouvre la carte « Portgas D. Ace »
  - Alors la fiche affiche le numéro `OP16-001` et la rareté `L`
  - Et elle affiche Vie 5 et Puissance 5000, et aucun coût (un Leader n'en a pas)
  - Et elle affiche Catégorie Leader, Couleur Rouge, Type Équipage de Barbe Blanche, Attribut Spécial, Contre —,
    Bloc 5 et le Set « BOOSTER -L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16] »
  - Et le texte de la carte est affiché tel qu'imprimé
- [ ] **Le [Déclenchement] est un bloc à part**
  - Quand j'ouvre la carte `OP16-019` (« On va leur montrer de quoi on est capables !! », un Événement)
  - Alors un bloc « Déclenchement » suit le texte, avec « Votre Leader gagne +1000 de puissance pour tout le tour. »
  - Et la puissance et le Contre affichent « — »
- [ ] **Un mot-clef mène à sa règle**
  - Étant donné la fiche de `OP16-001`
  - Alors ses mots-clefs sont `[Activation : Principale]`, `[Une fois par tour]` et `[Initiative]`, chacun suivi de son
    numéro de règle
  - Quand je clique `10.1.1` à côté de `[Initiative]`
  - Alors j'arrive sur `/rules/10.1.1?game=2`, la règle qui définit [Initiative]
- [ ] **Un mot-clef à valeur est écrit générique**
  - Quand j'ouvre la carte `OP16-034` (« Monkey D. Luffy », un Personnage)
  - Alors le mot-clef s'écrit `[DON !! xX]`, et sa valeur `x1` se lit dans le texte (⚖️ E1-14)

## 11. Riftbound est comme avant, et son compteur est juste (E1)

Référence : E1/4.5 (11 URL identiques à l'octet, hors compteur)

- [ ] **La liste Riftbound n'a pas bougé**
  - Quand j'ouvre `/cards?game=1`
  - Alors la barre de filtres montre Domain, Type / tag, Legality, Order by, Per page, comme avant
- [ ] **Son compteur ne compte que ses cartes**
  - Étant donné les cartes One Piece importées (scénario 8)
  - Quand j'ouvre `/cards?game=1`
  - Alors le compteur affiche « 1409 of 1409 », et non « of 3056 »
  - Quand je coche le domaine Fury et applique
  - Alors le compteur affiche « 249 of 1409 »

## 11.1. La langue d'une carte One Piece (E1)

Référence : E1/5.1.3 (critère `language[]`, mention sur la fiche)

- [ ] **La barre compte les cartes par langue**
  - Quand j'ouvre `/cards?game=2` et déplie les filtres
  - Alors le groupe « Langue » propose « Français 3385 » et « Anglais 1276 »
- [ ] **Filtrer par langue**
  - Quand je coche « Anglais » et applique
  - Alors le compteur affiche « 1276 of 4661 » et une puce « Langue Anglais »
  - Quand je retire la puce
  - Alors le compteur revient à `4661`
- [ ] **Une langue inconnue est dite, pas appliquée**
  - Quand j'ouvre `/cards?game=2&language[]=de`
  - Alors la page dit « Ignoré : Langue « de » » et le compteur affiche `4661`, sans puce
- [ ] **La fiche d'une carte anglaise le dit**
  - Quand j'ouvre la carte `OP01-001` (« Roronoa Zoro », un Leader)
  - Alors la fiche affiche « Anglais » à côté de la rareté, et une ligne Langue Anglais
  - Et le Set est « BOOSTER PACK -ROMANCE DAWN- [OP-01] », le Type « Supernovas / Straw Hat Crew »
- [ ] **La fiche d'une carte française ne dit rien**
  - Quand j'ouvre la carte `OP16-001`
  - Alors la fiche n'affiche aucune langue

## 12. `/decks` liste les decks One Piece (E2)

Référence : E2/4.1 (les deux listes de démonstration), E2/5.1 (`templates/deck/index.html.twig`)

- [ ] **La liste du jeu montre ses deux decks de démonstration**
  - Étant donné la base chargée par `make db`
  - Quand j'ouvre `/decks?game=2`
  - Alors le compteur affiche `2`
  - Et la liste montre « Démonstration — Monkey D. Luffy, vert et bleu » et « Démonstration — Portgas D. Ace, rouge »
  - Et chacun affiche `leader 1` et `main 50` dans la colonne Composition, et `51` cartes
- [ ] **La liste d'un jeu sans constructeur n'offre pas « New deck »**
  - Étant donné que je suis connecté
  - Quand j'ouvre `/decks?game=2`
  - Alors aucun bouton « New deck » n'est affiché
  - Quand j'ouvre `/decks?game=1`
  - Alors le bouton « New deck » est affiché, comme avant
- [ ] **L'état vide nomme la commande du jeu**
  - Quand j'ouvre `/decks?game=3` (Magic, aucun deck)
  - Alors l'état vide dit « No deck imported », et non « No deck matches »
  - Et il ne nomme aucune commande (Magic n'importe pas de deck), en particulier pas `riftbound:decks:import`

## 13. La page d'un deck One Piece (E2)

Référence : E2/3.1 (les huit contrôles), E2/5.1 (`templates/deck/one_piece/cards.html.twig`)

- [ ] **Le Leader d'abord, puis le deck par catégorie**
  - Étant donné la page `/decks?game=2`
  - Quand j'ouvre « Démonstration — Portgas D. Ace, rouge »
  - Alors l'en-tête affiche « 51 cards » et « 16 distinct »
  - Et le premier groupe est « Leader 1 / 1 rule 5.1.2 », avec « Portgas D. Ace », `OP16-001`, Rouge, life 5, power 5000
  - Et le second est « Deck 50 / 50 rule 5.1.2 », découpé en Personnage (42), Événement (6) et Lieu (2)
  - Et chaque ligne affiche la quantité, le numéro, le nom, les couleurs, le coût, la puissance et le contre (`—`
    quand la carte n'en porte pas, jamais `0`)
- [ ] **La checklist dit le deck légal, contrôle par contrôle**
  - Alors le panneau de droite s'intitule « Legality », sans « Duel »
  - Et il porte huit lignes, chacune avec son numéro : Carte Leader 1 (5.1.2), Deck 50 cartes (5.1.2), seulement des
    Personnages, des Événements et des Lieux (5.1.2.1), Couleurs toutes du Leader (rouge) (5.1.2.2), au plus 4 cartes
    par numéro (5.1.2.3), Deck DON!! 10 cartes (5.1.2), aucune carte qui modifie la construction (5.1.2.4)
  - Et la ligne du format est en `!`, avec `§20` à la place d'un numéro : aucun format saisi, aucune règle des Règles
    complètes ne la fonde
  - Et aucune ligne n'est en `✕`
- [ ] **Le second deck aussi**
  - Quand j'ouvre « Démonstration — Monkey D. Luffy, vert et bleu »
  - Alors l'en-tête affiche « 51 cards » et « 15 distinct »
  - Et le Leader est « Monkey D. Luffy », `OP16-022`, Vert / Bleu, life 4, power 5000
  - Et le deck est « 50 / 50 », Personnage (44) et Événement (6), sans groupe Lieu
  - Et la ligne des couleurs dit « Couleurs : toutes du Leader (vert, bleu) » en `✓`, et aucune ligne n'est en `✕`
- [ ] **Ce que le jeu ne sait pas faire ne s'affiche pas**
  - Alors l'en-tête n'offre ni « Analyse complète » ni « Browse this deck's cards » (le catalogue One Piece ne lit pas
    le critère `deck` : le lien listerait les 4 661 cartes)
  - Et le panneau Analysis dit « No analysis for this game », et non « Never analysed »
- [ ] **La vue Texte est le format d'import**
  - Quand je clique `text`
  - Alors le bloc commence par `1xOP16-001 Portgas D. Ace`, suivi des cinquante cartes au format `4xOP17-012 Blenheim`
- [ ] **La vue Grille montre les cartes**
  - Quand je clique `grid`
  - Alors le Leader reste en tête, et chaque catégorie est une grille d'illustrations avec sa quantité (les images
    s'affichent si `make db` les a téléchargées)

## 14. Les decks Riftbound sont comme avant (E2)

Référence : E2/5.1

- [ ] **La page d'un deck Riftbound n'a pas bougé**
  - Quand j'ouvre `/decks?game=1` puis un deck, par exemple « Lux Proving Grounds »
  - Alors l'en-tête offre « Analyse complète » et « Browse this deck's cards »
  - Et la checklist s'intitule « Legality — Duel »
  - Et la composition suit Champion Legend, Chosen Champion, Battlefields, Rune deck, Main deck, comme avant

## 15. Le constructeur One Piece commence par le Leader (E2)

Référence : E2/5.2 (`templates/deck/one_piece/build.html.twig`, `public/js/deckbuilder-onepiece/`)

- [ ] **Un nouveau deck s'ouvre sur l'étape zéro**
  - Étant donné que je suis connecté
  - Quand j'ouvre `/decks?game=2` et que je clique « New deck »
  - Alors l'écran « Building New deck » s'ouvre, en Neon Rift (pas de couche Ink Panel)
  - Et le verdict sous l'en-tête est en `✕` « Not legal — … », rail rouge, sans fond teinté
  - Et le panneau Deck dit « Choose a Leader first », avec la puce `5.1.2.2`
  - Et le compteur dit `0 / 50` et « Leader 0 / 1 »
  - Et le catalogue ne propose que des Leaders (« 71 Leaders »), chacun avec un bouton « Choose »
  - Et la ligne sous les filtres dit « 1 576 cards hidden: not Leaders — choose a Leader first. »
  - Et les filtres Category, Cost, Counter et « Leader's colours only » ne sont pas affichés
- [ ] **Poser un Leader ouvre le catalogue à ses couleurs**
  - Quand je clique « Choose » sous « Portgas D. Ace » (`OP16-001`, rouge — le chercher par `OP16-001`)
  - Alors le Leader occupe la tête du panneau Deck : nom, hexagone et « Red », Life 5, Power 5000, `OP16-001`
  - Et l'en-tête montre « Red » et « Leader OP16-001 », puis « ✓ saved »
  - Et « Leader's colours only » est coché ; les boutons de couleur autres que Red sont désactivés
  - Et la ligne dit « N cards hidden: not in the Leader's colours, or not deck cards. »
  - Et chaque vignette porte son numéro et son pas `− 0 / 4 +` sous l'image, rien sur l'illustration
  - Et les catégories et couleurs s'affichent en anglais (Character, Event, Stage ; Red…), les noms et textes des
    cartes en français
- [ ] **Décocher montre tout**
  - Quand je décoche « Leader's colours only »
  - Alors les six couleurs deviennent cliquables et la ligne des cartes cachées ne compte plus que les cartes qui ne
    sont pas des cartes de deck

## 16. Composer jusqu'à 50, et le verdict suit (E2)

Référence : E2/5.2

- [ ] **Le pas s'arrête à la limite servie**
  - Quand je clique quatre fois le « + » d'une vignette
  - Alors elle dit `4 / 4`, le nombre passe en jaune, le « + » est désactivé et son infobulle dit « 4 copies per card
    number — rule 5.1.2.3 »
  - Et la ligne du deck porte le même pas, son coût, son nom et son numéro, son contre (`—` s'il n'en a pas)
- [ ] **Le deck se remplit et le verdict change de lui-même**
  - Quand je pose douze numéros à 4 et un treizième à 2
  - Alors le compteur dit `50 / 50` et « Nothing to add · DON!! deck 10 »
  - Et le verdict passe en `!` « Construction holds — N point(s) to check by hand », rail orange
  - Et sa ligne nomme « Format legality », et une carte qui modifie la construction quand il y en a une
- [ ] **Le tiroir « Deck status »**
  - Quand je clique « Deck status »
  - Alors un tiroir s'ouvre à droite avec la checklist, dans l'ordre : Leader, 50 cartes, catégories, couleurs,
    4 par numéro, DON!!, Format legality, cartes qui modifient la construction
  - Et chaque ligne porte sa puce de règle ; « Format legality » porte `§20`
- [ ] **Les trois vues du deck**
  - Quand je clique `Grid`, puis `Text`
  - Alors Grid montre les vignettes du deck avec leur pas ; Text montre `# <nom>`, `1xOP16-001 Portgas D. Ace` puis
    les lignes au format `4xOP16-002 Izo`
- [ ] **Les deux comptes ne sont pas des mesures**
  - Alors « Counts » montre Cost (0 … 9, 10+) et Counter (none, +1000, +2000), une seule teinte, sans seuil

## 17. Un deck en échec dit pourquoi (E2)

Référence : E2/5.2

- [ ] **Changer de Leader garde les cartes, et elles échouent**
  - Quand je clique « Change Leader », puis « Choose » sous un Leader d'une autre couleur
  - Alors les cartes posées restent dans le deck
  - Et le verdict passe en `✕` et nomme « Every card shares a colour with the Leader » et ses coupables
  - Et les lignes de ces cartes portent un rail rouge
- [ ] **Un coupable mène à sa ligne**
  - Quand je clique le numéro d'un coupable dans le verdict (ou dans la checklist du tiroir)
  - Alors le panneau Deck défile jusqu'à sa ligne, qui prend le focus (la vue List s'affiche si une autre l'était)
- [ ] **Le « − » répare**
  - Quand je retire ces cartes une à une
  - Alors le verdict revient à « Construction holds » dès que la dernière est retirée

## 18. Renommer, « Done », et un deck importé (E2)

Référence : E2/5.2

- [ ] **Renommer en place**
  - Quand je clique le nom du deck, tape un autre nom et appuie sur Entrée
  - Alors le titre change et « ✓ saved » s'affiche ; Échap annule
- [ ] **« Done » mène à la page du deck, illégal ou non**
  - Quand je clique « Done »
  - Alors la page du deck s'ouvre, avec la même checklist
- [ ] **Un deck importé s'ouvre en lecture seule**
  - Quand j'ouvre `/decks/{id}/build` d'un des deux decks de démonstration (l'URL à la main : la liste n'offre pas
    « Build » sur un deck importé)
  - Alors l'écran dit « Imported deck — rebuilt on every import, read-only. »
  - Et aucun pas, aucun « Choose », aucun « Change Leader » n'est actif, le nom n'est pas éditable
  - Et le verdict, la checklist et le deck se lisent comme pour un deck à soi

## 19. Importer une liste dans le constructeur (E2)

Référence : E2/5.3

- [ ] **La zone prévient avant d'écrire**
  - Quand je clique « Import a list » sur un deck à moi
  - Alors un tiroir s'ouvre à droite : un avertissement `!` dit que la liste **remplace** le deck en cours, son Leader
    et toutes ses cartes, et que rien n'est écrit avant « Apply »
  - Et le champ est en police mono, avec une gouttière de numéros de ligne ; « Apply » est désactivé
  - Et sur un deck importé, le bouton « Import a list » n'existe pas
- [ ] **Une liste réelle se revoit puis s'applique**
  - Quand je colle le contenu de `koala_hand_cream_11_10_2026.txt` (un tableau JSON sur une ligne) et clique « Review »
  - Alors la revue dit `✓ The list applies`, la prévisualisation dit « Leader OP12-081 · 50 cards · N card numbers »
    et liste chaque numéro avec sa quantité
  - Et « Apply » s'active ; si je modifie le texte, il se désactive et demande une nouvelle revue
  - Quand je clique « Apply »
  - Alors le tiroir se ferme, le Leader est `OP12-081`, le compteur dit `50 / 50` et le verdict suit
- [ ] **Une liste fautive dit où, et n'écrit rien**
  - Quand je colle `["faulty","OP12-081","OP16-001_p1","OP99-999"]` et clique « Review »
  - Alors la revue dit `✕ The list does not apply — 2 blocking diagnostics`
  - Et une ligne `element 3` `✕ Blocking` dit que `OP16-001_p1` nomme une impression, une ligne `element 4` que
    `OP99-999` n'est pas dans la liste de cartes — le signe et le mot distinguent un bloquant d'un avertissement,
    pas la couleur seule
  - Et « Apply » reste désactivé, et le deck n'a pas changé
- [ ] **Le format à lignes est lu aussi**
  - Quand je colle `1xOP12-081` puis `4xOP16-001_p1` sur deux lignes et clique « Review »
  - Alors le diagnostic dit `line 2`, et la gouttière numérote les deux lignes

## 20. Le constructeur sous 1200 px (E2)

Référence : E2/5.3

- [ ] **Deux onglets, le verdict toujours visible**
  - Quand je réduis la fenêtre sous 1200 px de large (1000 px)
  - Alors deux onglets « Catalogue N » / « Deck N » apparaissent sous le verdict, et un seul panneau est montré
  - Et le verdict reste visible sur les deux onglets
  - Et les flèches gauche/droite passent d'un onglet à l'autre
- [ ] **Un coupable mène à l'onglet Deck**
  - Quand, sur l'onglet Catalogue, je clique le numéro d'un coupable dans le verdict
  - Alors l'onglet Deck s'ouvre et sa ligne prend le focus
- [ ] **Au-dessus de 1200 px, les deux colonnes reviennent**
  - Quand j'élargis la fenêtre
  - Alors les onglets disparaissent et le catalogue et le deck sont côte à côte

## 21. Les decks One Piece s'analysent (E3)

Référence : E3/3.1, E3/4.1, [`deck-analyse/README.md`](../../../src/Plugin/OnePieceCardGame/document/deck-analyse/README.md)

- [ ] **L'analyse se lance pour le jeu**
  - Étant donné une base où les decks One Piece sont importés
  - Quand je lance `make deck-analyse GAME=one_piece`
  - Alors six decks sont analysés, en version d'algorithme `1.0`
  - Et aucun n'est refusé
- [ ] **Un paramètre que le jeu ne lit pas est refusé**
  - Quand je lance `php bin/console app:deck:analyse --game=one_piece --turns=1-3`
  - Alors chaque deck est signalé comme refusé
  - Et la commande sort en erreur
- [ ] **Les decks Riftbound s'analysent comme avant**
  - Quand je lance `make deck-analyse GAME=riftbound`
  - Alors chaque deck Riftbound reçoit une version de plus
  - Et aucun n'est refusé

## 22. Un deck One Piece analysé ne montre rien de faux (E3)

Référence : E3/4.1

- [ ] **La page du deck dit qu'il n'y a pas d'écran d'analyse**
  - Étant donné un deck One Piece analysé
  - Quand j'ouvre sa page depuis `/decks`
  - Alors le panneau de droite dit « No analysis for this game »
  - Et aucun lien « Analyse complète » n'est offert
  - Et aucune « Rune consistency » n'est affichée
- [ ] **L'adresse de l'analyse répond qu'elle n'existe pas**
  - Quand j'ouvre `/decks/{id}/analyse` pour ce deck
  - Alors la réponse est une page 404
- [ ] **La page d'analyse d'un deck Riftbound est comme avant**
  - Quand j'ouvre la page d'un deck Riftbound puis « Analyse complète »
  - Alors les KPI de Riftbound s'affichent

## 23. Un deck One Piece se situe dans son corpus (E3)

Référence : E3/4.2, [`corpus-baseline.md`](../../../src/Plugin/OnePieceCardGame/document/deck-analyse/corpus-baseline.md)

- [ ] **La position est un rang et son dénominateur**
  - Quand je lance `make deck-position DECK="Démonstration — Portgas D. Ace, rouge" ARGS="--extremes"`
  - Alors chaque ligne donne une valeur, un rang « sur n » et les cinq statistiques du corpus
  - Et aucune ligne ne donne de note ni de couleur
- [ ] **La ligne de base se régénère sans bouger**
  - Quand je lance `make deck-baseline GAME=one_piece` puis `git diff resources/deck-baseline/one_piece.json`
  - Alors seule la ligne `generatedAt` a changé

## Limites connues, qui ne sont pas des écarts

- Le fil d'Ariane d'une entrée-intitulé sans titre (`1.2` « Fin de la partie », `7.1.4` « Étape de Dégâts ») n'y
  montre que son numéro ; l'intitulé se lit dans le bloc « Contexte » (⚖️ E0-9, ouvert).
- La barre de navigation reste en anglais (« Home, Games, Cards, Decks, Rules ») et `<html lang="en">` aussi : seul le
  texte des règles porte `lang="fr"` (E0/5.1.2).
- Le règlement de tournoi et les FAQ ne sont pas intégrés ; aucune seconde langue n'est chargée.
- L'analyse de deck n'a pas d'écran : ses KPI se lisent en base et par `app:deck:position` (palier A de E3). Elle ne
  lit aucun texte d'effet : la pioche, la recherche et le retrait par effet ne sont pas mesurés avant E4.

## Écarts constatés
