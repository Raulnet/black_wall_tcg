# One Piece — E6 : Plateau

**Chantier :** one-piece · **Étape :** E6 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E6, [ADR 0364](../../../adr/0364-le-moteur-one-piece-sort-du-draft-par-les-contrats-du-core-un-snapshot-par-fait-e6-s-ouvre.md), [ADR 0184](../../../adr/0184-ink-panel-n-habille-que-le-plateau-one-piece-en-partie.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session existantes.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `docs/tasks/one-piece/VALIDATION.md` cochée par Raulnet ; `make js-e2e-full` vert.

*Recopié mot pour mot de la roadmap du chantier.*

## Tasks

Ouverte le 2026-11-23 ([ADR 0364](../../../adr/0364-le-moteur-one-piece-sort-du-draft-par-les-contrats-du-core-un-snapshot-par-fait-e6-s-ouvre.md)). **Une task par action, dans l'ordre d'une partie, cadrée une à une avec Raulnet** : seules les tasks cadrées ont une fiche et une ligne dans la table ; l'ordre prévu des suivantes est dit plus bas, sans compte promis.

| Task | Titre | Vague |
|---|---|---|
| [4.1](4.1-creer-une-partie-one-piece-a-l-ecran.md) | Créer une partie One Piece à l'écran : le joueur, les deux decks, le siège CPU | V4 |
| [4.2](4.2-le-demarrage-du-plateau.md) | Le démarrage du plateau : le design Ink Panel entre dans le dépôt, un état se rend zone par zone | V4 |
| [4.2.1](4.2.1-le-plateau-en-deux-langues.md) | Le plateau en deux langues : anglais et français | V4 |
| [4.3](4.3-la-mise-en-place-et-le-mulligan-a-l-ecran.md) | La mise en place et le mulligan à l'écran | V4 |
| [4.4](4.4-la-vie-le-debut-de-partie-et-le-debut-de-tour-a-l-ecran.md) | La Vie, le début de partie et le début de tour à l'écran | V4 |
| [4.5](4.5-finir-sa-phase-principale-et-la-fin-de-tour-a-l-ecran.md) | Finir sa phase Principale et la fin de tour à l'écran | V4 |
| [4.6](4.6-donner-des-don-a-l-ecran.md) | Donner des DON!! à l'écran | V4 |
| [4.6.1](4.6.1-le-glisser-deposer-branche-donner-des-don-au-glisser.md) | Le glisser-déposer branché : donner des DON!! au glisser | V4 |
| [4.6.2](4.6.2-le-journal-qui-defile.md) | Le journal qui défile | V4 |
| [4.7](4.7-jouer-un-personnage-a-l-ecran-et-le-tampon-de-paiement.md) | Jouer un Personnage à l'écran, et le tampon de paiement | V4 |
| [4.8](4.8-etre-attaque-a-l-ecran-l-attaque-adverse-bloquer-contrer.md) | Être attaqué à l'écran : l'attaque adverse, bloquer, contrer | V4 |
| [4.9](4.9-le-degat-le-ko-et-la-fin-du-combat-a-l-ecran.md) | Le dégât, le K.O. et la fin du combat à l'écran | V4 |
| [4.10](4.10-attaquer-a-l-ecran-l-attaquant-la-cible-la-validation.md) | Attaquer à l'écran : l'attaquant, la cible, la validation | V4 |
| [4.11](4.11-jouer-un-lieu-et-le-sixieme-personnage-a-l-ecran.md) | Jouer un Lieu et le sixième Personnage à l'écran | V4 |
| [4.12](4.12-l-effet-joue-a-l-ecran-la-carte-qui-agit-en-jeu-son-issue.md) | L'effet joué à l'écran : la carte qui agit, « En jeu », son issue | V4 |
| [4.13](4.13-les-cartes-deplacees-par-un-effet-a-l-ecran.md) | Les cartes déplacées par un effet, à l'écran | V4 |
| [4.14](4.14-les-valeurs-les-marques-et-les-durees-a-l-ecran.md) | Les valeurs, les marques et les durées, à l'écran | V4 |
| [4.15](4.15-les-don-par-effet-a-l-ecran.md) | Les DON!! par effet, à l'écran | V4 |
| [4.16](4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md) | Les demandes d'effet à l'écran : cibler, ne rien choisir, oui ou non, choisir une option | V4 |
| [4.17](4.17-la-fenetre-de-consultation-branchee-regarder-garder-ranger-defausser-ordonner-ses-effets.md) | La fenêtre de consultation branchée : regarder, garder, ranger, défausser, ordonner ses effets | V4 |
| [4.18](4.18-activer-un-effet-et-payer-son-cout-a-l-ecran.md) | Activer un effet et payer son coût, à l'écran | V4 |
| [4.19](4.19-jouer-un-evenement-et-contrer-par-un-evenement-a-l-ecran.md) | Jouer un Événement et contrer par un Événement, à l'écran | V4 |
| [4.20](4.20-le-declenchement-double-attaque-et-exil-a-l-ecran.md) | Le [Déclenchement], [Double attaque] et [Exil], à l'écran | V4 |
| [4.21](4.21-les-remplacements-et-la-protection-qui-joue-a-l-ecran.md) | Les remplacements et la protection qui joue, à l'écran | V4 |
| [4.22](4.22-la-fin-de-partie-et-conceder-a-l-ecran.md) | La fin de partie et concéder, à l'écran | V4 |
| [4.23](4.23-consulter-une-pile-le-trash-et-sa-propre-vie.md) | Consulter une pile : le Trash, et sa propre Vie | V4 |
| [4.24](4.24-passer-un-geste-sauter-a-la-fin-d-un-pas.md) | Passer un geste : sauter à la fin d'un pas | V4 |
| [4.25](4.25-les-gestes-d-affichage-agrandir-une-carte-masquer-les-mains-ranger-sa-main-et-ses-personnages.md) | Les gestes d'affichage : agrandir une carte, masquer les mains, ranger sa main et ses Personnages | V4 |
| [4.26](4.26-le-selecteur-de-langue-du-plateau.md) | Le sélecteur de langue du plateau | V4 |
| [4.27](4.27-reprendre-la-partie-le-retour-arriere-a-l-ecran.md) | Reprendre la partie : le retour arrière à l'écran | V4 |
| [4.28](4.28-les-touches-du-plateau-et-leur-liste.md) | Les touches du plateau et leur liste | V4 |
| [4.33](4.33-le-detail-d-une-carte-au-panneau-en-jeu.md) | Le détail d'une carte au panneau « En jeu » | V4 |
| [4.34](4.34-la-fenetre-du-mulligan-agrandie.md) | La fenêtre du mulligan agrandie | V4 |
| [4.35](4.35-le-lien-games-de-la-barre-d-outils-en-bouton.md) | Le lien « Games » de la barre d'outils, en bouton | V4 |
| [4.36](4.36-le-dos-des-cartes-sur-le-plateau.md) | Le dos des cartes sur le plateau | V4 |
| [4.36.1](4.36.1-trois-reprises-le-dos-allege-la-carte-du-mulligan-bornee-l-icone-de-sortie.md) | Trois reprises : le dos allégé, la carte du mulligan bornée, l'icône de sortie | V4 |
| [4.37](4.37-le-menu-contextuel-d-une-carte-et-son-detail-en-fenetre.md) | Le menu contextuel d'une carte, et son détail en fenêtre | V4 |
| [4.37.1](4.37.1-la-fenetre-de-detail-la-carte-a-gauche-le-texte-a-droite-un-menu-sans-contour-le-retour-en-premier.md) | La fenêtre de détail : la carte à gauche, le texte à droite ; un menu sans contour ; le retour en premier | V4 |
| [4.37.2](4.37.2-la-carte-de-la-fenetre-a-30-pour-cent-de-la-hauteur-le-texte-toujours-a-droite-le-menu-au-trait-fin.md) | La carte de la fenêtre à 30 % de la hauteur, le texte toujours à droite, le menu au trait fin | V4 |
| [4.37.3](4.37.3-le-texte-de-la-fenetre-de-detail-suit-la-hauteur-de-l-ecran.md) | Le texte de la fenêtre de détail suit la hauteur de l'écran | V4 |
| [4.37.4](4.37.4-la-fenetre-de-detail-grandit-de-moitie-son-en-tete-aussi.md) | La fenêtre de détail grandit de moitié, son en-tête aussi | V4 |
| [4.38](4.38-les-tours-passes-a-l-ecran-le-compte-le-bouton-qui-le-remet-a-zero-la-nulle.md) | Les tours passés à l'écran : le compte, le bouton qui le remet à zéro, la nulle | V4 |
| [5.1](5.1-la-cloture-une-partie-entiere-jouee-a-l-ecran-les-lignes-de-la-liste-rattachees.md) | La clôture : une partie entière jouée à l'écran, les lignes de la liste rattachées | V5 |

**Chaque fiche d'action porte quatre sections que Raulnet valide avant le lancement** : *Ce que le snapshot porte* (les clefs de l'état écrites par cette action), *Ce que la projection sert* (ce que chaque siège voit, ce qui est caché), *La ligne de journal*, *L'animation* (la ligne de `op-board-actions-animations.md` et la séquence du kit).

### Ce qui précède l'écran, en E5

Les contrats de siège sont du code de moteur et s'insèrent en E5, dont ils sont le critère de sortie :

- [E5/1.4](../E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md) — le contrat d'état 1.0 : ce qu'un snapshot porte ;
- [E5/4.3](../E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md) — créer une partie : `GameSessionSetupInterface` ;
- [E5/4.6](../E5-moteur/4.6-les-mouvements-d-un-pas-servis-a-cote-de-l-etat.md) — les mouvements d'un pas, servis dans la projection ; [E5/4.7](../E5-moteur/4.7-le-journal-leger-gabarits-et-lignes-servies.md) — le journal léger ;
- puis, à cadrer : jouer une action et écrire un snapshot par fait (`GameSessionPlayInterface`), la projection par siège, le tampon de paiement servi, le cycle de vie (`GameSessionLifecycleInterface`) et `onepiece:game:init`.

### La référence du plateau

Dit par Raulnet le 2026-11-24 : le plateau One Piece suit l'épreuve `.local/design/onepiece/op-anim-kit.html`. C'est une épreuve **générée** (`build-anim-kit.py`, depuis `op-board-kit.html`, la feuille et la liste des actions) : chaque task d'action reprend la séquence du kit qui lui correspond et l'écran livré se compare à elle. Ce qui entre dans le dépôt, ce sont ses sources — `theme-ink-panel.css`, `op-anim.css`, `op-anim.js`, `op-dnd.js`, `op-look.js`, les polices, et le balisage des composants de `op-board-kit.html` repris dans les gabarits Twig. Les pilotes animent la liste des mouvements que le serveur sert ; ils ne décident rien.

### Le journal, dès les premiers pas

Demande de Raulnet du 2026-11-23 : le design fournit une vue de journal légère (`.op-side__sec--log`, `.op-log` — les derniers coups, « tour · qui · quoi », le plus récent en bas et en gras), donc les premières lignes doivent s'y lire dès la mise en place : « Joueur X commence », « Joueur Y fait un mulligan », etc.

- Chaque fait accepté écrit une ligne `session_decisions`, et la route existante `GET /api/sessions/{id}/journal` la sert : c'est la source du journal, à écrire avec la task de `GameSessionPlayInterface`.
- Le panneau `.op-log` entre avec le démarrage du plateau, et chaque task d'action dit, à côté de ce que le snapshot porte, **la ligne de journal** que son action écrit.
- **La langue du journal** : une phrase à gabarit façon Cucumber, un gabarit par genre d'action et des trous nommés — `{subject} play {cardname} on base` ([ADR 0371](../../../adr/0371-le-journal-leger-one-piece-s-ecrit-en-phrases-a-gabarit-facon-cucumber.md)). Chaque fiche d'action donne son gabarit, en anglais et en français : un pool de gabarits par jeu, dans le plugin, par le composant de traduction de Symfony (`onepiece_journal+intl-icu.{en,fr}.yaml`).
- Un pas imposé par les règles (le mélange, le tirage de qui choisit, la pioche de la main de départ) n'est pas une décision d'un siège : à sa task de dire d'où le journal tire sa ligne. Le « journal complet » du design reste « à venir ».

### L'ordre prévu des tasks suivantes

Cadrées une à une ; l'ordre est celui d'une partie.

1. Le design Ink Panel entre dans le dépôt (feuille, polices, kit d'animation, les trois règles de non-interférence).
2. Le démarrage du plateau : le gabarit de partie One Piece et le rendu d'un état, zone par zone, sans aucune action.
3. La mise en place : les Leaders, le mélange, qui commence, la main de départ.
4. Le mulligan. 5. Les cartes de Vie et le deck DON!!, le début de partie.
6. Le début de tour et la Recharge. 7. La Pioche. 8. La phase DON!!.
9. Jouer un Personnage, et le tampon de paiement. 10. Jouer un Lieu. 11. Jouer un Événement.
12. Donner une DON!!. 13. Activer un effet. 14. Finir sa phase Principale, la fin de tour.
15. Déclarer une attaque et sa cible. 16. Bloquer. 17. Contrer. 18. Le dégât, la Vie, le `[Déclenchement]`. 19. Le K.O.
20. Les demandes d'effet : désigner, ordonner, choisir, regarder (la fenêtre `OpLook`).
21. La fin de partie et l'abandon.

### La clôture

<a id="cloture"></a>

**`make js-e2e-full`**, joué une fois le 2026-12-03 par la [5.1](5.1-la-cloture-une-partie-entiere-jouee-a-l-ecran-les-lignes-de-la-liste-rattachees.md#mesures),
Riftbound compris : **262 tests, 261 verts, 1 rouge** (1,4 h). Toute la suite One Piece est verte, dont la seule partie
entière (`session-onepiece-board.spec.js`, graine 4242, victoire au tour 10). Le rouge est Riftbound,
`session-drag.spec.js:305` (« taper puis poser sur sa Base joue la carte, et les marques retombent »), reproduit au
rejeu de son fichier seul : il n'est pas intermittent, il n'est pas corrigé ici, et c'est le rouge que la clôture de
l'[E2](../E2-construction-de-deck/README.md#tasks) nommait déjà. Sa sortie est dans la fiche. La table qui rattache
chaque ligne de la liste du designer à sa fiche et à son test est
[dans la 5.1](5.1-la-cloture-une-partie-entiere-jouee-a-l-ecran-les-lignes-de-la-liste-rattachees.md#table-de-rattachement) :
132 lignes, 89 vues dans un navigateur, 34 tenues par leurs seuls tests unitaires, 9 non jouées.

## Vagues

- **V4** exposants — 4.1, 4.2, 4.2.1, 4.3, 4.4, 4.5, 4.6, 4.6.1, 4.6.2, 4.7, 4.8, 4.9, 4.10, 4.11, 4.12, 4.13, 4.14, 4.15, 4.16, 4.17, 4.18, 4.19, 4.20, 4.21, 4.22, 4.23, 4.24, 4.25, 4.26, 4.27, 4.28
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Tranchés par l'ADR 0364 : un snapshot par fait, les routes génériques du Core, humain contre CPU, une task par action. Restent, chacun à la task qui en a besoin : le tampon de paiement à la sortie du Draft, la version d'état, le comportement par défaut du siège CPU, `#[Draft]` et son garde.

## Hors périmètre

L'IA d'un siège CPU au-delà de la politique d'aveu (E7) ; le match en plusieurs manches ; deux humains sur deux écrans ; la densité sous 1 280 px.
