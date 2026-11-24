# One Piece — E5 : Moteur

**Chantier :** one-piece · **Étape :** E5 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E5, [ADR 0250](../../../adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md), [ADR 0223](../../../adr/0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md), [ADR 0224](../../../adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> une partie de One Piece Card Game à deux joueurs se joue CPU contre CPU du Setup à la victoire, par les trois contrats de siège du Core, avec un état sérialisé et versionné.

*Recopié mot pour mot de la roadmap du chantier.*

## Critère de sortie

> `onepiece:game:init` et `onepiece:game:measure` existent ; la mesure CPU contre CPU est reproductible par graine ; `MechanicsBacklogInterface` publie ce que le moteur ne sait pas faire, par Set ; le comportement par défaut du plugin est un aveu nommé (une politique simple), jamais un seuil choisi.

*Recopié mot pour mot de la roadmap du chantier.* **Ce critère est celui de l'étape, pas du Draft** : le Draft ne porte ni
contrat de siège ni version d'état, et se mesure par sa fiche `5.1`.

## Tasks

Dix-neuf tasks cadrées par Fable le 2026-11-17 ([ADR 0250](../../../adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)) : le **Draft** de [`CADRAGE.md`](CADRAGE.md) — un
moteur en mémoire sous `src/Plugin/OnePieceCardGame/Game/`, chaque classe portant `#[Draft]`, sur les quatre decks en
place. Il joue une partie entière sans effet de carte (vague 2) avant d'en exécuter un seul (vague 3). Le nombre des
tasks de la vague 3 n'est pas promis : la `3.6` se scinde. **Cinq tranches insérées le 2026-11-17** après sa première tranche (`3.6.1` → `3.6.5`), par poids mesuré ; la `3.6.1` suit l'[ADR 0252](../../../adr/0252-une-carte-one-piece-jouee-par-un-effet-ne-paie-pas-son-cout.md). La `3.4.1`, insérée le même jour, applique l'[ADR 0251](../../../adr/0251-l-effet-automatique-one-piece-a-cout-don-x-est-facultatif-son-cout-ne-l-est-pas.md).

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-les-quatre-decks-demandent.md) | Ce que les quatre decks demandent | V0 |
| [1.1](1.1-le-vocabulaire-et-l-etat.md) | Le vocabulaire et l'état | V1 |
| [1.2](1.2-le-fait-enregistre-et-le-tampon-de-paiement.md) | Le fait enregistré et le tampon de paiement | V1 |
| [1.3](1.3-les-demandes-et-les-actions-legales.md) | Les demandes et les actions légales | V1 |
| [2.1](2.1-la-mise-en-place.md) | La mise en place | V2 |
| [2.2](2.2-le-tour.md) | Le tour | V2 |
| [2.3](2.3-jouer-une-carte-en-la-payant.md) | Jouer une carte en la payant | V2 |
| [2.4](2.4-donner-des-don.md) | Donner des DON!! | V2 |
| [2.5](2.5-le-combat-en-cinq-etapes.md) | Le combat en cinq étapes | V2 |
| [2.6](2.6-le-traitement-des-regles-et-les-deux-defaites.md) | Le traitement des règles et les deux défaites | V2 |
| [3.1](3.1-la-puissance-derivee-et-les-effets-en-cours.md) | La puissance dérivée et les effets en cours | V3 |
| [3.1.1](3.1.1-le-tiret-vaut-zero.md) | Le tiret vaut zéro | V3 |
| [3.2](3.2-l-executeur-d-effets.md) | L'exécuteur d'effets | V3 |
| [3.3](3.3-les-mots-clefs-d-effet-des-decks.md) | Les mots-clefs d'effet des decks | V3 |
| [3.4](3.4-les-couts-d-effet-et-l-activation.md) | Les coûts d'effet et l'activation | V3 |
| [3.4.1](3.4.1-l-action-facultative-a-cout-don-x.md) | L'action facultative à coût `DON!! −X` | V3 |
| [3.5](3.5-l-etape-de-contre.md) | L'étape de Contre | V3 |
| [3.6](3.6-les-verbes-restants-des-decks.md) | Les verbes restants des decks | V3 |
| [3.6.1](3.6.1-jouer-une-carte-par-un-effet.md) | Jouer une carte par un effet | V3 |
| [3.6.2](3.6.2-les-couts-d-effet-restants.md) | Les coûts d'effet restants | V3 |
| [3.6.3](3.6.3-activer-un-effet-et-chercher-dans-le-deck.md) | Activer un effet et chercher dans le deck | V3 |
| [3.6.4](3.6.4-en-cas-de-ko-et-le-don-par-effet.md) | `[On K.O.]` et le don par effet | V3 |
| [3.6.5](3.6.5-annuler-interdire-remplacer.md) | Annuler, interdire, remplacer | V3 |
| [3.6.6](3.6.6-l-evenement-joue-par-un-effet-et-le-cout-de-son-main.md) | L'Événement joué par un effet et le coût de son `[Main]` | V3 |
| [3.6.7](3.6.7-les-conditions-restantes.md) | Les conditions restantes | V3 |
| [3.6.8](3.6.8-ce-que-l-ast-des-decks-a-demasque.md) | Ce que l'AST des decks a démasqué | V3 |
| [3.6.9](3.6.9-le-nom-seul-sur-le-terrain-et-ce-que-la-seconde-tranche-de-l-ast-a-demasque.md) | Le nom seul sur le terrain et ce que la seconde tranche de l'AST a démasqué | V3 |
| [3.6.10](3.6.10-l-effet-qui-peut-etre-active-et-les-permanents-hors-du-terrain.md) | L'effet qui « peut être activé » et les permanents hors du terrain | V3 |
| [3.6.11](3.6.11-le-moteur-lit-le-schema-1-7.md) | Le moteur lit le schéma 1.7 | V3 |
| [3.6.12](3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md) | Le compte de noms et la clause en deux parties | V3 |
| [3.6.13](3.6.13-un-effet-dont-le-si-est-faux-n-est-pas-propose.md) | Un effet dont le « si » est faux n'est pas proposé | V3 |
| [3.6.14](3.6.14-le-cout-avant-le-si.md) | Le coût avant le « si » | V3 |
| [3.6.15](3.6.15-le-moteur-lit-le-schema-1-8.md) | Le moteur lit le schéma 1.8 | V3 |
| [3.6.16](3.6.16-les-reponses-du-22-novembre-couts-durees-fins.md) | Les réponses du 22 novembre : coûts, « si » faux, durées, défausse, double défaite | V3 |
| [3.6.17](3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md) | Les demandes d'ordre, et le combat de Zoro | V3 |
| [3.6.18](3.6.18-le-corpus-entier-premier-lot-return-fin-de-tour-blocage.md) | Le corpus entier, premier lot : `return`, la fin de son tour, le blocage, l'attaque interdite sur une cible | V3 |
| [3.6.19](3.6.19-le-corpus-entier-deuxieme-lot.md) | Le corpus entier, deuxième lot : l'acteur, l'anaphore sur `place`, la Vie comme coût, `includes`, la défausse du deck, `choose` | V3 |
| [3.6.20](3.6.20-le-corpus-entier-troisieme-lot-permanents-et-protections.md) | Le corpus entier, troisième lot : les effets permanents et les protections | V3 |
| [3.6.21](3.6.21-le-corpus-entier-quatrieme-lot.md) | Le corpus entier, quatrième lot : la Vie retournée, révéler du deck, activer un effet, les événements de fenêtre, « Choose a cost » | V3 |
| [4.1](4.1-onepiece-game-draft.md) | `onepiece:game:draft` | V4 |
| [4.2](4.2-ce-qu-une-partie-n-a-pas-execute.md) | Ce qu'une partie n'a pas exécuté | V4 |
| [4.6](4.6-les-mouvements-d-un-pas-servis-a-cote-de-l-etat.md) | Les mouvements d'un pas, servis à côté de l'état | V4 |
| [4.7](4.7-le-journal-leger-gabarits-et-lignes-servies.md) | Le journal léger : les gabarits, leurs deux langues, les lignes servies | V4 |
| [4.8](4.8-le-debut-de-tour-ses-mouvements-et-ses-lignes.md) | Le début de tour : ses mouvements et ses lignes de journal | V4 |
| [4.9](4.9-la-fin-de-la-phase-principale-et-la-fin-de-tour-ses-mouvements-et-sa-ligne.md) | La fin de la phase Principale et la fin de tour : ses mouvements et sa ligne de journal | V4 |
| [4.10](4.10-donner-des-don-son-mouvement-et-sa-ligne.md) | Donner des DON!! : son mouvement et sa ligne de journal | V4 |
| [4.11](4.11-le-tampon-de-paiement-d-un-humain.md) | Le tampon de paiement d'un humain : sa ligne en base, ses gestes, ce que la projection en sert | V4 |
| [4.12](4.12-jouer-un-personnage-ses-mouvements-et-sa-ligne.md) | Jouer un Personnage : ses mouvements et sa ligne de journal | V4 |
| [4.13](4.13-l-attaque-declaree-et-sa-cible-leurs-mouvements-et-leurs-lignes.md) | L'attaque déclarée et sa cible : leurs mouvements et leurs lignes de journal | V4 |
| [4.13.1](4.13.1-les-cibles-d-un-attaquant-servies-avec-l-offre.md) | Les cibles d'un attaquant, servies avec l'offre | V4 |
| [4.14](4.14-bloquer-et-ne-pas-bloquer-leurs-mouvements-et-leurs-lignes.md) | Bloquer et ne pas bloquer : leurs mouvements et leurs lignes de journal | V4 |
| [4.15](4.15-contrer-avec-un-personnage-et-ne-pas-contrer-leurs-mouvements-et-leurs-lignes.md) | Contrer avec un Personnage et ne pas contrer : leurs mouvements et leurs lignes de journal | V4 |
| [4.16](4.16-le-degat-et-la-fin-du-combat-leurs-mouvements-et-leurs-lignes.md) | Le dégât et la fin du combat : leurs mouvements et leurs lignes de journal | V4 |
| [4.17](4.17-jouer-un-lieu-et-le-remplacer-ses-mouvements-et-sa-ligne-de-journal.md) | Jouer un Lieu et le remplacer : ses mouvements et sa ligne de journal | V4 |
| [4.18](4.18-le-sixieme-personnage-sa-defausse-son-mouvement-et-sa-ligne-de-journal.md) | Le sixième Personnage : sa défausse, son mouvement et sa ligne de journal | V4 |
| [4.19](4.19-l-effet-qui-s-ouvre-et-se-resout-sa-carte-sa-fenetre-son-issue.md) | L'effet qui s'ouvre et se résout : sa carte, sa fenêtre, son issue | V4 |
| [4.20](4.20-les-cartes-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes-de-journal.md) | Les cartes déplacées par un effet : leurs mouvements et leurs lignes de journal | V4 |
| [4.21](4.21-les-etats-et-les-valeurs-poses-par-un-effet-leurs-mouvements-et-leurs-lignes.md) | Les états et les valeurs posés par un effet : leurs mouvements et leurs lignes | V4 |
| [4.22](4.22-les-don-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes.md) | Les DON!! déplacées par un effet : leurs mouvements et leurs lignes | V4 |
| [4.23](4.23-les-demandes-d-effet-servies-ce-que-l-ecran-doit-pouvoir-dire-et-leurs-reponses.md) | Les demandes d'effet servies : ce que l'écran doit pouvoir dire, et leurs réponses | V4 |
| [4.24](4.24-le-cout-d-un-effet-paye-par-un-humain-et-l-activation-gestes-mouvements-ligne.md) | Le coût d'un effet payé par un humain, et l'activation : gestes, mouvements, ligne | V4 |
| [4.25](4.25-jouer-un-evenement-contrer-par-un-evenement-leurs-mouvements-et-leurs-lignes.md) | Jouer un Événement, contrer par un Événement : leurs mouvements et leurs lignes | V4 |
| [4.26](4.26-le-declenchement-double-attaque-et-exil-leurs-mouvements-et-leurs-lignes.md) | Le [Déclenchement], [Double attaque] et [Exil] : leurs mouvements et leurs lignes | V4 |
| [4.27](4.27-les-remplacements-et-la-protection-qui-joue-leurs-mouvements-et-leurs-lignes.md) | Les remplacements et la protection qui joue : leurs mouvements et leurs lignes | V4 |
| [4.28](4.28-la-fin-de-partie-et-la-concession-leurs-mouvements-et-leurs-lignes.md) | La fin de partie et la concession : leurs mouvements et leurs lignes | V4 |
| [5.1](5.1-la-mesure-du-draft.md) | La mesure du Draft | V5 |
| [5.2](5.2-la-mesure-de-cloture-aucun-rang-partial-aucune-ligne-sans-gabarit.md) | La mesure de clôture : aucun rang `partial`, aucune ligne sans gabarit | V5 |

**Ordre de lancement** : 0.1 ; 1.1 ; 1.2 ‖ 1.3 ; 2.1 → 2.6 ; **jalon : une partie sans effets se termine** ; 4.1 ; 3.1 ;
3.2 ; 3.3 ‖ 3.4 ; 3.5 ; 3.6 ; 4.2 ; 5.1.

## Vagues

- **V0** questions ouvertes et décisions — 0.1 ; les ⚖️ sont tranchés par les ADR 0223, 0224 et 0250
- **V1** contrats — 1.1, 1.2, 1.3, 1.4
- **V2** services logiques — 2.1, 2.2, 2.3, 2.4, 2.5, 2.6
- **V3** services métier — 3.1, 3.1.1, 3.2, 3.3, 3.4, 3.4.1, 3.5, 3.6, 3.6.1, 3.6.2, 3.6.3, 3.6.4, 3.6.5, 3.6.6, 3.6.7, 3.6.8, 3.6.9, 3.6.10, 3.6.11, 3.6.12, 3.6.13, 3.6.14, 3.6.15, 3.6.16, 3.6.17, 3.6.18, 3.6.19, 3.6.20, 3.6.21
- **V4** exposants — 4.1, 4.2, 4.3, 4.4, 4.5, 4.6, 4.7, 4.8, 4.9, 4.10, 4.11, 4.12, 4.13, 4.13.1, 4.14, 4.15, 4.16, 4.17, 4.18, 4.19, 4.20, 4.21, 4.22, 4.23, 4.24, 4.25, 4.26, 4.27, 4.28
- **V5** consommateurs — 5.1, 5.2

## ⚖️ à trancher au cadrage de l'étape

Le moteur commence en Draft sur les decks en place ([ADR 0223](../../../adr/0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md)) ; un mouvement de DON!! qui paie n'est pas enregistré, le tampon est au
serveur et visible des deux joueurs, donner une DON!! est une action enregistrée ([ADR 0224](../../../adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) — tranchés par Raulnet.
**E5-1** à **E5-11** pris le 2026-11-17 sur les recommandations de [`CADRAGE.md`](CADRAGE.md#a-trancher), corrigées par Raulnet sur
le tampon et la demande `pay` ([ADR 0250](../../../adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)).

## Hors périmètre

La base, les routes, le plateau (E6) ; toute décision au-delà de `random_legal` (E7) ; la projection par siège ; le
match en plusieurs manches ; les cartes hors des quatre decks ; les trois contrats de siège du Core, qui sont la sortie
du Draft ; toute classe de `src/Plugin/Riftbound/`.
