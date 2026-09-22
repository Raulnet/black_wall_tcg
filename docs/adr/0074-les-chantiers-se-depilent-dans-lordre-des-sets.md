# ADR 0074 — Les chantiers du moteur se DÉPILENT dans l'ordre des Sets, carte par carte, sans en écarter une

**Date** : 2026-09-22
**Statut** : acceptée
**Décideur** : Raulnet (décision du 2026-09-22, précisée deux fois le même jour)
**Task** : le plan 23 (`docs/tasks/task-142-*.md` et suivants) ; le relevé par Set est dans `.local/last_task_reporting.md` § « Plan 23 »

## Contexte

Depuis le plan 14, l'ordre des chantiers du moteur est celui du backlog des mécaniques
(`app:mechanics:backlog`) : la mécanique qui **fermerait le plus de cartes** passe d'abord, et un
motif à une seule carte attend. Vingt-deux plans ont été livrés ainsi (task-99 → task-138), et le
backlog est devenu **plat** : 514 refus pour environ 400 motifs distincts, le plus gros en couvre
sept.

Mesuré le 2026-09-22 sur `main` (`0d3fdd32`, l'état post-138 — 109 jouables / 557 exécutables /
514 refusées), **par Set** :

| Set | Cartes | Jouables | Exécutables | Refusées |
|---|---|---|---|---|
| OGS Proving Grounds | 24 | 8 | 12 | 4 |
| OGN Origins | 353 | 42 | 169 | 142 |
| SFD Spiritforged | 287 | 22 | 148 | 117 |
| UNL Unleashed | 288 | 20 | 131 | 137 |
| VEN Vendetta | 228 | 17 | 97 | 114 |

Les 146 refus d'OGS + OGN (125 textes distincts) tiennent sur **107 motifs**, dont 76 n'ont qu'une
carte OGS/OGN ; ces 107 motifs ferment **209 cartes** du corpus entier, soit 63 dans les trois Sets
suivants par ricochet.

Raulnet veut **tester le jeu Set par Set**, dans l'ordre de parution : OGS, OGN, SFD, UNL, VEN.

## Décision

1. **L'ordre des chantiers est celui des Sets, puis du numéro de collection dans le Set.** La pile
   est la liste des cartes refusées d'OGS puis d'OGN (puis SFD, UNL, VEN), triée par identifiant, et
   une task prend **la tranche suivante** de cette pile — cinq à huit textes distincts, quelle que
   soit la parenté de leurs motifs. Une réimpression (`-star`, `a`) suit son texte.
2. **Aucune carte n'est écartée parce qu'elle rapporte moins de travail.** Ce n'est PAS une priorité
   aux cartes « noyaux » (Raulnet, précision du même jour) : beaucoup de cartes ont des synergies, une
   carte isolée peut être celle dont vingt autres dépendent, et « régler vingt cartes d'un coup »
   n'est pas plus important que régler une seule. Chaque carte de la pile y passe à son rang, y
   compris celles qu'un chantier structurel nommé retenait (Highlander est troisième).
3. **Le code reste générique, et une carte emmène ses compagnes de motif.** Le Set est un ORDRE et
   jamais un périmètre de code : quand la résolution d'une carte OGS/OGN vaut pour des cartes d'un
   autre Set (le même motif de refus, la même règle), ces cartes entrent dans la **même task**
   (Raulnet, seconde précision : « *si la résolution d'une carte OGS ou OGN s'applique sur des
   cartes d'autres Sets, il faut aussi couvrir les autres Sets en même temps* »).
4. **Chaque livraison publie la couverture PAR SET** — jouables / exécutables / refusées par Set, à
   côté des trois chiffres globaux — dans la section `## Mesures` de son dossier, et la ligne du
   reporting la reprend. Le relevé se produit par `var/set-coverage.php` (un script de mesure, non
   suivi, à promouvoir en commande si l'ordre tient trois plans).
5. **Les portes navigateur qu'un deck du palier atteint** (`.agent/plateau.md`) entrent dans le
   palier comme ses **dernières tasks**, après le moteur du palier et avant d'ouvrir le Set suivant —
   ce qui respecte la décision du 2026-09-15 (les remontées au design se traitent après le moteur)
   en la bornant au palier.

## Conséquences

- Les dossiers 139 et 141, cadrés le 2026-09-16 par le plan 22 et confirmés, ne sont **pas
  perdus** : ils sont **différés** à la position de leurs cartes dans la pile (139 : `ogn-294` et
  `ogn-297`, la fin d'OGN ; 141 : UNL). Le dossier 140 est **conservé tel quel** : ses cartes
  (`ogn-014`, `ogn-047`) sont dans la première tranche d'OGN.
- Une task porte désormais **plusieurs motifs sans parenté**, chacun avec sa règle, son refus nommé
  et ses tests. Le coût par carte monte, et c'est assumé : le prix fixe d'un motif ne se partage
  plus entre vingt cartes. Les ⚖️ d'une task sont donc **par carte** et non par mécanique.
- La règle de mesure des plans 14 à 22 tient toujours : une paire CPU qui joue une entrante, une
  offre qui dépend d'un choix se chiffre au pire cas, ADR 0065 tenu, tout schéma monte AVEC son
  ADR, `make db-e2e` dans la batterie.
- Ce qui n'a pas changé : le vocabulaire des refus, `make effects-coverage` et le backlog. La pile
  est **dérivée** de la couverture à chaque cadrage, jamais tenue à la main.
